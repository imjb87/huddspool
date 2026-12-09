<?php

namespace Tests\Feature;

use App\Domain\Competition\Queries\GetLiveSectionStandings;
use App\Livewire\RulesetSectionPage;
use App\Models\Fixture;
use App\Models\Result;
use App\Models\Ruleset;
use App\Models\Season;
use App\Models\Section;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LiveSectionStandingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_standings_update_all_statistics_without_polluting_official_standings(): void
    {
        [$section, $home, $away] = $this->makeSection();
        $this->makeResult($section, $home, $away, 6, 4, true);
        $draft = $this->makeResult($section, $home, $away, 0, 3, false);

        $official = $section->standings();
        $snapshot = app(GetLiveSectionStandings::class)->get($section);

        $this->assertTrue($snapshot['hasLiveScores']);
        $this->assertSame($home->id, $snapshot['official']->first()->id);
        $this->assertSame($away->id, $snapshot['live']->first()->id);
        $this->assertSame(2, $snapshot['live']->first()->played);
        $this->assertSame(1, $snapshot['live']->first()->wins);
        $this->assertSame(1, $snapshot['live']->first()->losses);
        $this->assertSame(7, $snapshot['live']->first()->points);
        $this->assertEquals($official, $section->standings());

        $draft->update(['home_score' => 3, 'away_score' => 3]);
        $snapshot = app(GetLiveSectionStandings::class)->get($section);
        $this->assertSame(1, $snapshot['live']->firstWhere('id', $home->id)->draws);
        $this->assertSame(1, $snapshot['live']->firstWhere('id', $away->id)->draws);

        $draft->update(['home_score' => 0, 'away_score' => 0]);
        $snapshot = app(GetLiveSectionStandings::class)->get($section);
        $this->assertFalse($snapshot['hasLiveScores']);
        $this->assertEquals($snapshot['official'], $snapshot['live']);

        $draft->update(['home_score' => 4, 'away_score' => 6, 'is_confirmed' => true]);
        $snapshot = app(GetLiveSectionStandings::class)->get($section);
        $this->assertFalse($snapshot['hasLiveScores']);
        $this->assertSame(2, $snapshot['official']->firstWhere('id', $home->id)->played);
        $this->assertSame(10, $snapshot['official']->firstWhere('id', $home->id)->points);
        $this->assertEquals($snapshot['official'], $snapshot['live']);
    }

    public function test_section_table_defaults_to_live_and_can_be_toggled_without_losing_user_preference(): void
    {
        [$section, $home, $away] = $this->makeSection();
        $this->makeResult($section, $home, $away, 6, 4, true);
        $draft = $this->makeResult($section, $home, $away, 0, 3, false);

        $component = Livewire::test(RulesetSectionPage::class, [
            'ruleset' => $section->ruleset,
            'section' => $section,
        ])
            ->assertSee('aria-checked="true"', false)
            ->assertSee('data-section-position-movement="up"', false)
            ->assertSee('data-section-position-movement="down"', false)
            ->assertSee('Includes matches in progress')
            ->call('toggleLiveScores')
            ->assertSet('includeLiveScores', false)
            ->assertSee('aria-checked="false"', false)
            ->assertDontSee('data-section-position-movement=', false)
            ->assertSee('Confirmed results only');

        $draft->update(['home_score' => 1]);

        $component->call('$refresh')
            ->assertSee('aria-checked="false"', false)
            ->call('toggleLiveScores')
            ->assertSee('aria-checked="true"', false);

        $draft->update(['is_confirmed' => true]);

        $component->call('$refresh')
            ->assertDontSee('data-section-live-toggle', false)
            ->assertDontSee('data-section-position-movement=', false);
    }

    public function test_empty_draft_does_not_enable_live_mode(): void
    {
        [$section, $home, $away] = $this->makeSection();
        $this->makeResult($section, $home, $away, 0, 0, false);

        Livewire::test(RulesetSectionPage::class, ['ruleset' => $section->ruleset, 'section' => $section])
            ->assertDontSee('data-section-live-toggle', false);
    }

    private function makeSection(): array
    {
        $season = Season::factory()->create(['is_open' => true, 'dates' => [now()->toDateString()]]);
        $ruleset = Ruleset::factory()->create();
        $section = Section::factory()->create(['season_id' => $season->id, 'ruleset_id' => $ruleset->id]);
        $home = Team::factory()->create();
        $away = Team::factory()->create();
        $section->teams()->attach($home->id, ['sort' => 1]);
        $section->teams()->attach($away->id, ['sort' => 2]);

        return [$section, $home, $away];
    }

    private function makeResult(Section $section, Team $home, Team $away, int $homeScore, int $awayScore, bool $confirmed): Result
    {
        $fixture = Fixture::factory()->create([
            'season_id' => $section->season_id,
            'section_id' => $section->id,
            'ruleset_id' => $section->ruleset_id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
        ]);

        return Result::factory()->create([
            'fixture_id' => $fixture->id,
            'home_team_id' => $home->id,
            'home_team_name' => $home->name,
            'home_score' => $homeScore,
            'away_team_id' => $away->id,
            'away_team_name' => $away->name,
            'away_score' => $awayScore,
            'section_id' => $section->id,
            'ruleset_id' => $section->ruleset_id,
            'is_confirmed' => $confirmed,
        ]);
    }
}
