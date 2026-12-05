<?php

namespace App\Domain\Teams\Queries;

use App\Models\Frame;
use App\Models\Section;
use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GetTeamPlayers
{
    public function __construct(
        protected Team $team,
        protected ?Section $section,
    ) {}

    public function __invoke(): Collection
    {
        $home = $this->framesFor('frames.home_player_id')
            ->selectRaw(<<<'SQL'
                frames.home_player_id AS player_id,
                COUNT(*) AS frames_played,
                SUM(CASE WHEN frames.home_score > frames.away_score
                    OR (frames.home_player_id = frames.away_player_id AND frames.home_score < frames.away_score)
                    THEN 1 ELSE 0 END) AS frames_won,
                SUM(CASE WHEN frames.home_score < frames.away_score
                    OR (frames.home_player_id = frames.away_player_id AND frames.home_score > frames.away_score)
                    THEN 1 ELSE 0 END) AS frames_lost
                SQL)
            ->groupBy('frames.home_player_id');

        $away = $this->framesFor('frames.away_player_id')
            ->where(fn (Builder $query) => $query->whereNull('frames.home_player_id')
                ->orWhereColumn('frames.home_player_id', '<>', 'frames.away_player_id'))
            ->selectRaw(<<<'SQL'
                frames.away_player_id AS player_id,
                COUNT(*) AS frames_played,
                SUM(CASE WHEN frames.away_score > frames.home_score THEN 1 ELSE 0 END) AS frames_won,
                SUM(CASE WHEN frames.away_score < frames.home_score THEN 1 ELSE 0 END) AS frames_lost
                SQL)
            ->groupBy('frames.away_player_id');

        $stats = DB::query()
            ->fromSub($home->unionAll($away), 'appearances')
            ->selectRaw('player_id, SUM(frames_played) AS frames_played, SUM(frames_won) AS frames_won, SUM(frames_lost) AS frames_lost')
            ->groupBy('player_id');

        return $this->team->players()
            ->with(['roles', 'media'])
            ->select('users.id', 'users.name', 'users.avatar_path')
            ->leftJoinSub($stats, 'player_stats', 'player_stats.player_id', '=', 'users.id')
            ->selectRaw(<<<'SQL'
                COALESCE(player_stats.frames_played, 0) AS frames_played,
                COALESCE(player_stats.frames_won, 0) AS frames_won,
                COALESCE(player_stats.frames_lost, 0) AS frames_lost
                SQL)
            ->orderByDesc('frames_won')
            ->orderBy('frames_lost')
            ->orderByRaw('CASE WHEN users.id = ? THEN 1 ELSE 0 END', [$this->team->captain_id])
            ->orderByDesc('users.name')
            ->get();
    }

    /**
     * @return Builder<Frame>
     */
    private function framesFor(string $playerColumn): Builder
    {
        return Frame::query()
            ->whereIn($playerColumn, $this->team->players()->select('users.id')->toBase())
            ->join('results', 'results.id', '=', 'frames.result_id')
            ->whereNull('results.deleted_at')
            ->where('results.is_confirmed', true)
            ->when($this->section, fn (Builder $query, Section $section) => $query->where('results.section_id', $section->id));
    }
}
