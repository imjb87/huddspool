<?php

namespace App\Domain\Fixtures\Queries;

use App\Models\Fixture;
use App\Models\Result;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class GetHomeFixtureRounds
{
    public function get(): array
    {
        $today = now()->startOfDay();

        $latestResults = $this->latestResults();

        $upcomingFixtures = $this->round(
            $this->fixtures()
                ->where('fixture_date', '>=', $today)
                ->whereDoesntHave('result'),
        );

        $roundSections = $upcomingFixtures
            ->pluck('section')
            ->unique('id')
            ->sortBy([['ruleset.name', 'asc'], ['name', 'asc']])
            ->values();

        return compact('latestResults', 'upcomingFixtures', 'roundSections');
    }

    private function latestResults(): Collection
    {
        return Result::query()
            ->confirmed()
            ->whereHas('fixture', fn (Builder $query) => $this->constrainFixtures($query))
            ->with(['fixture.section.ruleset', 'fixture.homeTeam:id,name,shortname', 'fixture.awayTeam:id,name,shortname'])
            ->orderByRaw('submitted_at IS NULL')
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (Result $result): Fixture => $result->fixture->setRelation('result', $result));
    }

    private function fixtures(): Builder
    {
        return $this->constrainFixtures(Fixture::query());
    }

    private function constrainFixtures(Builder $query): Builder
    {
        return $query
            ->inOpenSeason()
            ->whereHas('section.ruleset')
            ->whereHas('homeTeam', fn (Builder $query) => $query->notBye())
            ->whereHas('awayTeam', fn (Builder $query) => $query->notBye());
    }

    private function round(Builder $query): Collection
    {
        $date = (clone $query)->min('fixture_date');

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
