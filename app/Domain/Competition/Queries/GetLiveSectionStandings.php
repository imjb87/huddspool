<?php

namespace App\Domain\Competition\Queries;

use App\Models\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class GetLiveSectionStandings
{
    /**
     * Use one result snapshot for both tables, so confirming a match cannot count it twice.
     *
     * @return array{official: Collection, live: Collection, hasLiveScores: bool}
     */
    public function get(Section $section): array
    {
        $section->loadMissing([
            'season.expulsions',
            'teams' => fn ($query) => $query->withTrashed(),
        ]);

        $official = $section->standings();
        $inProgress = collect();

        if ($section->season?->is_open) {
            $teamIds = $section->teams
                ->reject(fn ($team): bool => $team->isBye())
                ->modelKeys();

            if ($teamIds !== []) {
                $inProgress = $section->results()
                    ->where('is_confirmed', false)
                    ->where(function (Builder $query): void {
                        $query
                            ->where('results.home_score', '>', 0)
                            ->orWhere('results.away_score', '>', 0);
                    })
                    ->whereIn('results.home_team_id', $teamIds)
                    ->whereIn('results.away_team_id', $teamIds)
                    ->get();
            }
        }

        if ($inProgress->isEmpty()) {
            return [
                'official' => $official,
                'live' => $official,
                'hasLiveScores' => false,
            ];
        }

        $confirmed = $section->relationLoaded('results')
            ? $section->results->where('is_confirmed', true)->values()
            : $section->results()->confirmed()->get();

        return [
            'official' => $official,
            'live' => $section->calculateStandings($confirmed->concat($inProgress)),
            'hasLiveScores' => true,
        ];
    }
}
