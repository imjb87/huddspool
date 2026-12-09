<?php

namespace App\Domain\Fixtures\Queries;

use App\Models\Fixture;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class GetHomeFixtureRounds
{
    public function get(): array
    {
        $today = now()->startOfDay();

        $latestResults = $this->round(
            $this->fixtures()
                ->where('fixture_date', '<', $today->copy()->addDay())
                ->whereHas('result', fn (Builder $query) => $query->confirmed()),
            latest: true,
        );

        $upcomingFixtures = $this->round(
            $this->fixtures()
                ->where('fixture_date', '>=', $today)
                ->whereDoesntHave('result'),
            latest: false,
        );

        $roundSections = $latestResults->concat($upcomingFixtures)
            ->pluck('section')
            ->unique('id')
            ->sortBy([['ruleset.name', 'asc'], ['name', 'asc']])
            ->values();

        return compact('latestResults', 'upcomingFixtures', 'roundSections');
    }

    private function fixtures(): Builder
    {
        return Fixture::query()
            ->inOpenSeason()
            ->whereHas('section.ruleset')
            ->whereHas('homeTeam', fn (Builder $query) => $query->notBye())
            ->whereHas('awayTeam', fn (Builder $query) => $query->notBye());
    }

    private function round(Builder $query, bool $latest): Collection
    {
        $date = $latest
            ? (clone $query)->max('fixture_date')
            : (clone $query)->min('fixture_date');

        if ($date === null) {
            return collect();
        }

        $start = Carbon::parse($date)->startOfDay();

        return $query
            ->where('fixture_date', '>=', $start)
            ->where('fixture_date', '<', $start->copy()->addDay())
            ->with(['section.ruleset', 'homeTeam:id,name,shortname', 'awayTeam:id,name,shortname', 'result'])
            ->orderBy('id')
            ->get()
            ->sortBy([
                ['section.ruleset.name', 'asc'],
                ['section.name', 'asc'],
                ['homeTeam.name', 'asc'],
            ])
            ->values();
    }
}
