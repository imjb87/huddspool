<?php

namespace App\Livewire;

use App\Domain\Competition\Queries\GetLiveSectionStandings;
use App\Models\Ruleset;
use App\Models\Section;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

class RulesetSectionPage extends BaseSectionPage
{
    public ?bool $includeLiveScores = null;

    #[Computed]
    public function standingsSnapshot(): array
    {
        return app(GetLiveSectionStandings::class)->get($this->section);
    }

    #[Computed]
    public function liveScoresAvailable(): bool
    {
        return $this->standingsSnapshot['hasLiveScores'];
    }

    #[Computed]
    public function liveScoresEnabled(): bool
    {
        return $this->liveScoresAvailable && ($this->includeLiveScores ?? true);
    }

    #[Computed]
    public function standings(): Collection
    {
        return $this->standingsSnapshot[$this->liveScoresEnabled ? 'live' : 'official'];
    }

    public function toggleLiveScores(): void
    {
        if (! $this->liveScoresAvailable) {
            return;
        }

        $this->includeLiveScores = ! $this->liveScoresEnabled;

        unset($this->liveScoresEnabled, $this->standings);
    }

    protected function standingsViewData(bool $isHistoryView): array
    {
        $data = parent::standingsViewData($isHistoryView);

        if ($this->liveScoresEnabled) {
            $positions = $this->standingsSnapshot['official']->values()
                ->mapWithKeys(fn ($team, $index) => [$team->id => $index + 1]);

            $data['standingRows']->each(function ($row) use ($positions): void {
                $row->movement = ($positions->get($row->id) ?? $row->position) - $row->position;
            });
        }

        return $data;
    }

    public function mount(Ruleset $ruleset, Section $section, string $initialTab = 'tables'): void
    {
        $this->initializeSectionPage($ruleset, $section, $initialTab);
    }

    #[Computed]
    public function relatedSections(): EloquentCollection
    {
        $this->ruleset->loadMissing('openSections.season');

        return $this->ruleset->openSections
            ->reject(fn (Section $section) => $section->is($this->section))
            ->values();
    }

    public function render(): View
    {
        return view('livewire.ruleset-section-page', $this->sectionPageViewData(false));
    }

    protected function baseRouteParameters(): array
    {
        return [
            'ruleset' => $this->ruleset,
        ];
    }

    protected function routeName(): string
    {
        return 'ruleset.section.show';
    }

    protected function fixturesQuery(): Builder
    {
        return $this->section->fixtures()->getQuery();
    }

    protected function defaultWeek(): int
    {
        return $this->section->season->currentOrPreviousScheduledWeek();
    }
}
