@extends('layouts.app')

@section('title', 'Reports')
@section('eyebrow', 'Chair')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>Reports</h1>
            <p class="page-head__lede">
                Download the same numbers you see on the dashboard. Every report is
                generated from the canonical database views, so the figures on screen
                and in the file are identical.
            </p>
        </div>
    </div>

    <div class="grid grid--3">
        <section class="card" data-reveal>
            <div class="card__head">
                <h2>Adviser load</h2>
            </div>
            <div class="card__body">
                <p class="small mb-2">
                    Current utilisation for every faculty member against their declared
                    capacity. Shows who is full and who has room.
                </p>
                <form method="GET" action="{{ route('chair.reports.adviser-load') }}" class="row" style="gap: 10px; flex-wrap: wrap;">
                    <label class="visually-hidden" for="term_id">Term</label>
                    <select class="select" id="term_id" name="term_id" style="max-width: 260px;">
                        @foreach ($terms as $t)
                            <option value="{{ $t->id }}" @selected($currentTerm && $currentTerm->id === $t->id)>
                                {{ $t->label() }}
                            </option>
                        @endforeach
                    </select>
                    <select class="select" name="format" style="max-width: 140px;">
                        <option value="csv">CSV</option>
                        <option value="pdf">PDF</option>
                    </select>
                    <button class="btn btn--sm" type="submit">Download</button>
                </form>
            </div>
        </section>

        <section class="card" data-reveal style="--reveal-delay: 80ms">
            <div class="card__head">
                <h2>Proposal summary</h2>
            </div>
            <div class="card__body">
                <p class="small mb-2">
                    Every proposal in the selected term with status, similarity score,
                    submission and decision dates, and the chair who decided it.
                </p>
                <form method="GET" action="{{ route('chair.reports.proposal-summary') }}" class="row" style="gap: 10px; flex-wrap: wrap;">
                    <label class="visually-hidden" for="term_id">Term</label>
                    <select class="select" id="term_id" name="term_id" style="max-width: 260px;">
                        @foreach ($terms as $t)
                            <option value="{{ $t->id }}" @selected($currentTerm && $currentTerm->id === $t->id)>
                                {{ $t->label() }}
                            </option>
                        @endforeach
                    </select>
                    <select class="select" name="format" style="max-width: 140px;">
                        <option value="csv">CSV</option>
                        <option value="pdf">PDF</option>
                    </select>
                    <button class="btn btn--sm" type="submit">Download</button>
                </form>
            </div>
        </section>

        <section class="card" data-reveal style="--reveal-delay: 160ms">
            <div class="card__head">
                <h2>Similarity report</h2>
            </div>
            <div class="card__body">
                <p class="small mb-2">
                    All recorded archive matches at or above 30% for the selected term,
                    with the algorithm, blocking/warning flag, and the proposals involved.
                </p>
                <form method="GET" action="{{ route('chair.reports.similarity') }}" class="row" style="gap: 10px; flex-wrap: wrap;">
                    <label class="visually-hidden" for="term_id">Term</label>
                    <select class="select" id="term_id" name="term_id" style="max-width: 260px;">
                        @foreach ($terms as $t)
                            <option value="{{ $t->id }}" @selected($currentTerm && $currentTerm->id === $t->id)>
                                {{ $t->label() }}
                            </option>
                        @endforeach
                    </select>
                    <select class="select" name="format" style="max-width: 140px;">
                        <option value="csv">CSV</option>
                        <option value="pdf">PDF</option>
                    </select>
                    <button class="btn btn--sm" type="submit">Download</button>
                </form>
            </div>
        </section>
    </div>
@endsection