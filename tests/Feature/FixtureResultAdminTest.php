<?php

namespace Tests\Feature;

use App\Events\SectionStandingsChanged;
use App\Filament\Resources\FixtureResource\Pages\EditFixture;
use App\Models\Fixture;
use App\Models\Frame;
use App\Models\Result;
use App\Models\Section;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class FixtureResultAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_and_reopen_a_scorecard_with_awarded_frames(): void
    {
        Repeater::fake();
        Event::fake([SectionStandingsChanged::class]);

        $section = Section::factory()->create();
        $fixture = Fixture::factory()->for($section)->for($section->season)->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $awayPlayer = User::factory()->create(['team_id' => $fixture->away_team_id]);

        Filament::setCurrentPanel('admin');

        Livewire::actingAs($admin)
            ->test(EditFixture::class, ['record' => $fixture->getRouteKey(), 'parentRecord' => $section])
            ->callAction('enterOrEditResult', data: [
                'home_score' => 1,
                'away_score' => 1,
                'frames' => [
                    ['home_player_id' => '0', 'away_player_id' => '0', 'home_score' => 1, 'away_score' => 0],
                    ['home_player_id' => '0', 'away_player_id' => (string) $awayPlayer->id, 'home_score' => 0, 'away_score' => 1],
                ],
            ])
            ->assertHasNoActionErrors();

        Event::assertDispatched(SectionStandingsChanged::class, function (SectionStandingsChanged $event) use ($section): bool {
            return $event->sectionId === $section->id;
        });

        $result = $fixture->result()->firstOrFail();
        $frames = $result->frames()->orderBy('id')->get();
        $this->assertCount(2, $frames);
        $this->assertNull($frames[0]->home_player_id);
        $this->assertNull($frames[0]->away_player_id);
        $this->assertNull($frames[1]->home_player_id);
        $this->assertEquals($awayPlayer->id, $frames[1]->away_player_id);

        Livewire::test(EditFixture::class, ['record' => $fixture->getRouteKey(), 'parentRecord' => $section])
            ->mountAction('enterOrEditResult')
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame(1, $fixture->result()->count());
        $this->assertSame(2, $result->frames()->count());
        $this->assertSame(1, $result->frames()->whereNull('home_player_id')->whereNull('away_player_id')->count());
    }

    public function test_failed_frame_write_preserves_the_original_result_and_frames(): void
    {
        Repeater::fake();

        $section = Section::factory()->create();
        $fixture = Fixture::factory()->for($section)->for($section->season)->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $result = Result::factory()->for($fixture)->create(['home_score' => 0, 'away_score' => 1]);
        $originalFrame = $result->frames()->create(['home_score' => 0, 'away_score' => 1]);

        Filament::setCurrentPanel('admin');
        $this->withoutExceptionHandling();

        $writes = 0;
        Frame::creating(function () use (&$writes): void {
            if (++$writes === 2) {
                throw new RuntimeException('Frame write failed');
            }
        });

        try {
            Livewire::actingAs($admin)
                ->test(EditFixture::class, ['record' => $fixture->getRouteKey(), 'parentRecord' => $section])
                ->callAction('enterOrEditResult', data: [
                    'home_score' => 2,
                    'away_score' => 0,
                    'frames' => [
                        ['home_player_id' => '0', 'away_player_id' => '0', 'home_score' => 1, 'away_score' => 0],
                        ['home_player_id' => '0', 'away_player_id' => '0', 'home_score' => 1, 'away_score' => 0],
                    ],
                ]);

            $this->fail('Expected the second frame write to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Frame write failed', $exception->getMessage());
        }

        $this->assertDatabaseHas('results', [
            'id' => $result->id,
            'home_score' => 0,
            'away_score' => 1,
        ]);
        $this->assertSame([$originalFrame->id], $result->frames()->pluck('id')->all());
        $this->assertSame(1, $result->frames()->withTrashed()->count());
    }
}
