@extends('layouts.app')

@section('content')
    <div class="ui-page-shell" data-home-page
        x-data="homeRoundFilter()" data-round-filters="{{ $roundSections->flatMap(fn ($section) => ['ruleset-'.$section->ruleset_id, 'section-'.$section->id])->unique()->values()->toJson() }}">
        @include('home.partials.hero')
        @include('home.partials.live-scores')
        @include('home.partials.fixture-round', [
            'fixtures' => $latestResults,
            'confirmed' => true,
        ])
        @include('home.partials.fixture-round', [
            'fixtures' => $upcomingFixtures,
            'confirmed' => false,
        ])
        @include('home.partials.news')

        <x-logo-clouds />
    </div>
@endsection
