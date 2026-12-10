<?php

namespace App\Filament\Resources\FixtureResource\Pages;

use App\Events\SectionStandingsChanged;
use App\Filament\Resources\FixtureResource;
use App\Models\Fixture;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\DB;

class EditFixture extends EditRecord
{
    protected static string $resource = FixtureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('enterOrEditResult')
                ->label(fn () => $this->record->result ? 'Edit Result' : 'Enter Result')
                ->icon(fn () => $this->record->result ? 'heroicon-o-pencil' : 'heroicon-o-pencil-square')
                ->modalHeading('Result & Frames')
                ->modalSubmitActionLabel(fn () => $this->record->result ? 'Update Result' : 'Save Result')
                ->form([
                    Section::make('Result Totals')
                        ->columnSpanFull()
                        ->columns(2)
                        ->schema([
                            Forms\Components\TextInput::make('home_score')
                                ->label('Home Total')
                                ->numeric()
                                ->maxValue(10)
                                ->required(),

                            Forms\Components\TextInput::make('away_score')
                                ->label('Away Total')
                                ->numeric()
                                ->maxValue(10)
                                ->required(),
                        ]),

                    Section::make('Frames')
                        ->columnSpanFull()
                        ->schema([
                            Forms\Components\Repeater::make('frames')
                                ->label('Frames')
                                ->defaultItems(0)
                                ->maxItems(10)
                                ->columns(4)
                                ->columnSpanFull()
                                ->schema([
                                    Forms\Components\Select::make('home_player_id')
                                        ->label('Home Player')
                                        ->options(
                                            fn () => [0 => 'Awarded']
                                                + User::where('team_id', $this->record->home_team_id)
                                                    ->orderBy('name')
                                                    ->pluck('name', 'id')
                                                    ->toArray()
                                        )
                                        ->searchable()
                                        ->required(),

                                    Forms\Components\TextInput::make('home_score')
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(1)
                                        ->default(0)
                                        ->required(),

                                    Forms\Components\TextInput::make('away_score')
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue(1)
                                        ->default(0)
                                        ->required(),

                                    Forms\Components\Select::make('away_player_id')
                                        ->label('Away Player')
                                        ->options(
                                            fn () => [0 => 'Awarded']
                                                + User::where('team_id', $this->record->away_team_id)
                                                    ->orderBy('name')
                                                    ->pluck('name', 'id')
                                                    ->toArray()
                                        )
                                        ->searchable()
                                        ->required(),
                                ]),
                        ]),
                ])
                ->fillForm(function (): array {
                    $result = $this->record->result;

                    if (! $result) {
                        return []; // new entry
                    }

                    return [
                        'home_score' => $result->home_score,
                        'away_score' => $result->away_score,
                        'frames' => $result->frames()->orderBy('id')->get()
                            ->map(fn ($f) => [
                                'home_player_id' => $f->home_player_id ?? 0,
                                'home_score' => $f->home_score,
                                'away_score' => $f->away_score,
                                'away_player_id' => $f->away_player_id ?? 0,
                            ])
                            ->values()
                            ->all(),
                    ];
                })
                ->action(function (array $data): void {
                    $updated = DB::transaction(function () use ($data): bool {
                        $fixture = Fixture::query()
                            ->whereKey($this->record->getKey())
                            ->lockForUpdate()
                            ->firstOrFail();

                        $result = $fixture->result()->first();
                        $updated = $result !== null;
                        $attributes = [
                            'home_score' => $data['home_score'],
                            'away_score' => $data['away_score'],
                            'submitted_by' => auth()->id(),
                            'submitted_at' => now(),
                            'is_confirmed' => true,
                        ];

                        if ($result) {
                            $result->update($attributes);
                            $result->frames()->delete();
                        } else {
                            $result = $fixture->result()->create($attributes + [
                                'home_team_id' => $fixture->home_team_id,
                                'away_team_id' => $fixture->away_team_id,
                                'section_id' => $fixture->section_id,
                                'home_team_name' => $fixture->homeTeam->name,
                                'away_team_name' => $fixture->awayTeam->name,
                                'is_overridden' => false,
                            ]);
                        }

                        foreach ($data['frames'] ?? [] as $frame) {
                            $result->frames()->create([
                                'home_player_id' => (int) ($frame['home_player_id'] ?? 0) ?: null,
                                'away_player_id' => (int) ($frame['away_player_id'] ?? 0) ?: null,
                                'home_score' => $frame['home_score'],
                                'away_score' => $frame['away_score'],
                            ]);
                        }

                        return $updated;
                    });

                    rescue(fn () => event(new SectionStandingsChanged((int) $this->record->section_id)));

                    $this->record->unsetRelation('result');

                    Notification::make()
                        ->title($updated ? 'Result & frames updated' : 'Result & frames saved')
                        ->success()
                        ->send();
                })
                ->modalWidth('6xl'),
        ];
    }
}
