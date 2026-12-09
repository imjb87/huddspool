@php
    $result = $confirmed ? $fixture->result : null;
    $homeName = $result?->home_team_name ?? $fixture->homeTeam->name;
    $awayName = $result?->away_team_name ?? $fixture->awayTeam->name;
    $url = $result ? route('result.show', $result) : route('fixture.show', $fixture);
@endphp

<a href="{{ $url }}" class="ui-fixture-item" @if ($confirmed) data-home-confirmed-result="{{ $result->id }}" @else data-home-upcoming-fixture="{{ $fixture->id }}" @endif data-slot="item" data-variant="muted" data-size="default">
    <div class="ui-fixture-item-content" data-slot="item-content">
        @if ($confirmed)
            <p class="ui-live-score-section-name line-clamp-2 text-left" data-slot="item-description">{{ $fixture->section->ruleset->name }} · {{ $fixture->section->name }}</p>
        @endif
        <div class="ui-fixture-team-matchup">
            <div class="ui-fixture-team-names">
                <p class="ui-fixture-team-name sm:hidden">{{ $fixture->homeTeam->shortname ?: $homeName }}</p>
                <p class="ui-fixture-team-name hidden sm:block">{{ $homeName }}</p>
                <p class="ui-fixture-team-name sm:hidden">{{ $fixture->awayTeam->shortname ?: $awayName }}</p>
                <p class="ui-fixture-team-name hidden sm:block">{{ $awayName }}</p>
            </div>
            @if ($result)
                @php
                    $homeScore = (int) $result->home_score;
                    $awayScore = (int) $result->away_score;
                    $homeBadge = $homeScore === $awayScore ? 'ui-live-score-badge-draw' : ($homeScore > $awayScore ? 'ui-live-score-badge-win' : 'ui-live-score-badge-loss');
                    $awayBadge = $homeScore === $awayScore ? 'ui-live-score-badge-draw' : ($awayScore > $homeScore ? 'ui-live-score-badge-win' : 'ui-live-score-badge-loss');
                @endphp
                <div class="ui-fixture-item-actions" data-slot="item-actions">
                    <div class="ui-fixture-badge-stack" role="group" aria-label="{{ $homeName }} {{ $homeScore }} to {{ $awayScore }} {{ $awayName }}">
                        <span class="ui-fixture-badge {{ $homeBadge }}" data-slot="badge">{{ $homeScore }}</span>
                        <span class="ui-fixture-badge {{ $awayBadge }}" data-slot="badge">{{ $awayScore }}</span>
                    </div>
                </div>
            @else
                <div class="ui-fixture-item-actions self-center">
                    <span class="text-xs font-medium text-neutral-500 dark:text-neutral-400">vs</span>
                </div>
            @endif
        </div>
    </div>
</a>
