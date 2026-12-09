@php
    $heading = $confirmed ? 'Latest confirmed results' : 'Upcoming fixtures';
    $sectionId = $confirmed ? 'latest-confirmed-results' : 'upcoming-fixtures';
    $groups = $confirmed ? collect() : $fixtures->groupBy('section_id');
    $availableFilters = $fixtures->flatMap(fn ($fixture) => [
        'ruleset-'.$fixture->section->ruleset_id,
        'section-'.$fixture->section_id,
    ])->unique()->values();
@endphp

<section id="{{ $sectionId }}" class="ui-section" data-home-fixture-round>
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-6">
        <div class="ui-shell-grid">
            <div class="ui-section-intro gap-2">
                <span class="flex size-6 shrink-0 items-center justify-center" aria-hidden="true">
                    @if ($confirmed)
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5 text-neutral-700 dark:text-neutral-200">
                            <circle cx="12" cy="12" r="9" /><path d="m8 12 3 3 5-6" />
                        </svg>
                    @else
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5 text-neutral-700 dark:text-neutral-200">
                            <rect x="4" y="5" width="16" height="15" rx="2" /><path d="M16 3v4M8 3v4M4 10h16M8 14h2m4 0h2" />
                        </svg>
                    @endif
                </span>
                <div class="ui-section-intro-copy grid auto-rows-min items-start gap-1.5">
                    <h2 class="font-heading text-base leading-6 font-medium text-neutral-900 dark:text-neutral-50">{{ $heading }}</h2>
                    <p class="m-0 text-sm leading-5 text-neutral-500 dark:text-neutral-400">
                        {{ $confirmed ? 'Catch up on the most recent confirmed league results.' : 'Find out who is playing in the next scheduled league round.' }}
                    </p>
                </div>
            </div>
            <div class="lg:col-span-2">
                <div class="ui-card ui-fixtures-card">
                    @if ($fixtures->isEmpty())
                        <x-ui-empty-state
                            :title="$confirmed ? 'No confirmed results yet.' : 'No upcoming fixtures scheduled.'"
                            :description="$confirmed ? 'Confirmed results will appear here once matches have been submitted.' : 'Check back when the next league fixtures are published.'"
                        />
                    @elseif ($confirmed)
                        <div class="ui-fixtures-item-group max-h-80 overflow-y-auto overscroll-contain" tabindex="0" aria-label="{{ $heading }}" data-home-confirmed-results-list>
                            @foreach ($fixtures as $fixture)
                                @include('home.partials.fixture-round-row', ['fixture' => $fixture, 'confirmed' => true])
                            @endforeach
                        </div>
                    @else
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4">
                            <p class="m-0 text-sm font-medium text-neutral-700 dark:text-neutral-200">{{ $fixtures->first()->fixture_date->format('l j F Y') }}</p>
                            <label class="flex min-w-0 items-center gap-2 text-sm text-neutral-600 dark:text-neutral-400">
                                <span class="sr-only">Filter {{ strtolower($heading) }}</span>
                                <select x-model="roundFilter" class="max-w-full rounded-md border border-border bg-transparent px-3 py-2 text-sm text-neutral-900 dark:bg-neutral-900 dark:text-neutral-100">
                                    <option value="all">All sections</option>
                                    @foreach ($roundSections->groupBy('ruleset_id') as $sections)
                                        <optgroup label="{{ $sections->first()->ruleset->name }}">
                                            <option value="ruleset-{{ $sections->first()->ruleset_id }}">All {{ $sections->first()->ruleset->name }}</option>
                                            @foreach ($sections as $section)
                                                <option value="section-{{ $section->id }}">{{ $section->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </label>
                        </div>

                        <div class="ui-fixtures-item-group max-h-80 overflow-y-auto overscroll-contain" tabindex="0" aria-label="{{ $heading }}">
                            @foreach ($groups as $sectionFixtures)
                                @php
                                    $section = $sectionFixtures->first()->section;
                                @endphp
                                <div x-show="roundFilter === 'all' || roundFilter === 'ruleset-{{ $section->ruleset_id }}' || roundFilter === 'section-{{ $section->id }}'">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border px-5 py-3">
                                        <p class="m-0 text-xs font-medium text-neutral-600 dark:text-neutral-300">{{ $section->ruleset->name }} · {{ $section->name }}</p>
                                        <a href="{{ route('ruleset.section.show', ['ruleset' => $section->ruleset, 'section' => $section, 'tab' => 'fixtures-results', 'week' => $sectionFixtures->first()->week]) }}"
                                            class="text-xs font-medium text-neutral-600 underline underline-offset-2 dark:text-neutral-300">
                                            View full round<span class="sr-only"> for {{ $section->name }}</span>
                                        </a>
                                    </div>
                                    @foreach ($sectionFixtures as $fixture)
                                        @include('home.partials.fixture-round-row', ['fixture' => $fixture, 'confirmed' => $confirmed])
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                        <div x-cloak x-show="roundFilter !== 'all' && !(@js($availableFilters)).includes(roundFilter)">
                            <x-ui-empty-state title="Nothing to show for this selection." description="Choose another section or view all sections." />
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
