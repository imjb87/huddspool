<?php

namespace App\Domain\Competition\Queries;

use App\Models\Result;
use App\Models\Section;
use App\Models\Team;

final class GetLiveSectionStandings
{
    /**
     * Use one result snapshot for both tables, so confirming a match cannot count it twice.
     *
     * @return array{official: \Illuminate\Support\Collection, live: \Illuminate\Support\Collection, hasLiveScores: bool}
     */
    public function get(Section $section): array
    {
        $section->loadMissing([
            'season.expulsions',
            'teams' => fn ($query) => $query->withTrashed(),
        ]);

        $results = $section->results()->get();
        $confirmed = $results->filter(fn (Result $result): bool => $result->is_confirmed);
        $official = $section->calculateStandings($confirmed);

        $teamIds = $section->teams->reject(fn (Team $team): bool => $team->isBye())->pluck('id')->flip();

        $inProgress = $section->season?->is_open
            ? $results->filter(fn (Result $result): bool => ! $result->is_confirmed
                && ($result->home_score > 0 || $result->away_score > 0)
                && $teamIds->has($result->home_team_id)
                && $teamIds->has($result->away_team_id))
            : collect();

        return [
            'official' => $official,
            'live' => $inProgress->isEmpty() ? $official : $section->calculateStandings($confirmed->concat($inProgress)),
            'hasLiveScores' => $inProgress->isNotEmpty(),
        ];
    }
}
