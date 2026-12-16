@extends('layouts.app')

@section('eyebrow', 'Department / Analytics')
@section('title', 'Department analytics')

@section('content')
<div class="page-head">
    <div class="page-head__text">
        <h1>Department analytics</h1>
        <p class="page-head__lede">Submission, decision and similarity signals for the selected term.</p>
    </div>
    <div class="page-head__actions">
        <form method="GET">
            <label for="term_id" class="sr-only">Term</label>
            <select id="term_id" name="term_id" class="input input--sm" data-autosubmit>
                @foreach ($terms as $t)
                    <option value="{{ $t->id }}" {{ $term && $term->id === $t->id ? 'selected' : '' }}>
                        {{ $t->label() }} @if ($t->is_active) <span class="badge success">Active</span> @endif
                    </option>
                @endforeach
            </select>
        </form>
    </div>
</div>

<div class="grid grid--4 mb-2">
    <article class="card stat">
        <div class="stat__icon info" aria-hidden="true"><x-icon name="document" /></div>
        <div>
            <p class="stat__label">Submitted</p>
            <p class="stat__value">{{ $funnelData['submitted'] + $funnelData['under_review'] }}</p>
        </div>
    </article>

    <article class="card stat">
        <div class="stat__icon success" aria-hidden="true"><x-icon name="check" /></div>
        <div>
            <p class="stat__label">Approved</p>
            <p class="stat__value">{{ $funnelData['approved'] }}</p>
        </div>
    </article>

    <article class="card stat">
        <div class="stat__icon danger" aria-hidden="true"><x-icon name="x" /></div>
        <div>
            <p class="stat__label">Rejected</p>
            <p class="stat__value">{{ $funnelData['rejected'] }}</p>
        </div>
    </article>

    <article class="card stat">
        <div class="stat__icon warn" aria-hidden="true"><x-icon name="rotate-ccw" /></div>
        <div>
            <p class="stat__label">Revision</p>
            <p class="stat__value">{{ $funnelData['revision'] }}</p>
        </div>
    </article>
</div>

<div class="grid grid--2 mb-6">
    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Approval funnel</h2>
        </header>
        <div class="card__body">
            @php
                $totalSubmitted = $funnelData['submitted'] + $funnelData['under_review'];
                $totalDecided = $funnelData['approved'] + $funnelData['rejected'] + $funnelData['revision'];
            @endphp
            <div class="funnel">
                <article class="chart-row chart-row--stacked">
                    <div class="chart-row__label">Submitted</div>
                    <div class="chart-row__value">{{ $totalSubmitted }}</div>
                    <div class="chart-row__track">
                        <div
                            class="chart-row__bar chart-row__bar--primary"
                            style="width: 100%"
                            role="progressbar"
                            aria-valuenow="100"
                            aria-valuemax="100"
                            aria-label="Submitted: {{ $totalSubmitted }} proposals"
                        ></div>
                    </div>
                </article>
                @if ($totalDecided > 0)
                    <article class="chart-row chart-row--stacked">
                        <div class="chart-row__label">Decided</div>
                        <div class="chart-row__value">{{ $totalDecided }}</div>
                        <div class="chart-row__track">
                            <div
                                class="chart-row__bar chart-row__bar--primary"
                                style="width: {{ $totalSubmitted > 0 ? ($totalDecided / $totalSubmitted * 100) : 0 }}%"
                                role="progressbar"
                                aria-valuenow="{{ $totalSubmitted > 0 ? min(100, (int) ($totalDecided / $totalSubmitted * 100)) : 0 }}"
                                aria-valuemax="100"
                                aria-label="Decided: {{ $totalDecided }} of {{ $totalSubmitted }} proposals"
                            ></div>
                        </div>
                    </article>
                    <article class="chart-row chart-row--stacked">
                        <div class="chart-row__label">Approved</div>
                        <div class="chart-row__value chart-row__bar--success">{{ $funnelData['approved'] }}</div>
                        <div class="chart-row__track">
                            <div
                                class="chart-row__bar chart-row__bar--success"
                                style="width: {{ $totalDecided > 0 ? ($funnelData['approved'] / $totalDecided * 100) : 0 }}%"
                                role="progressbar"
                                aria-valuenow="{{ $totalDecided > 0 ? min(100, (int) ($funnelData['approved'] / $totalDecided * 100)) : 0 }}"
                                aria-valuemax="100"
                                aria-label="Approved: {{ $funnelData['approved'] }} of {{ $totalDecided }} decided"
                            ></div>
                        </div>
                    </article>
                    <article class="chart-row chart-row--stacked">
                        <div class="chart-row__label">Rejected</div>
                        <div class="chart-row__value chart-row__bar--danger">{{ $funnelData['rejected'] }}</div>
                        <div class="chart-row__track">
                            <div
                                class="chart-row__bar chart-row__bar--danger"
                                style="width: {{ $totalDecided > 0 ? ($funnelData['rejected'] / $totalDecided * 100) : 0 }}%"
                                role="progressbar"
                                aria-valuenow="{{ $totalDecided > 0 ? min(100, (int) ($funnelData['rejected'] / $totalDecided * 100)) : 0 }}"
                                aria-valuemax="100"
                                aria-label="Rejected: {{ $funnelData['rejected'] }} of {{ $totalDecided }} decided"
                            ></div>
                        </div>
                    </article>
                    <article class="chart-row chart-row--stacked">
                        <div class="chart-row__label">Revision</div>
                        <div class="chart-row__value chart-row__bar--warning">{{ $funnelData['revision'] }}</div>
                        <div class="chart-row__track">
                            <div
                                class="chart-row__bar chart-row__bar--warning"
                                style="width: {{ $totalDecided > 0 ? ($funnelData['revision'] / $totalDecided * 100) : 0 }}%"
                                role="progressbar"
                                aria-valuenow="{{ $totalDecided > 0 ? min(100, (int) ($funnelData['revision'] / $totalDecided * 100)) : 0 }}"
                                aria-valuemax="100"
                                aria-label="Revision: {{ $funnelData['revision'] }} of {{ $totalDecided }} decided"
                            ></div>
                        </div>
                    </article>
                @else
                    <p class="text-muted text-center py-4">No decisions recorded yet.</p>
                @endif
            </div>
        </div>
    </section>

    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Median time to decision</h2>
        </header>
        <div class="card__body text-center">
            @if ($medianDays !== null)
                <div class="text-4xl font-bold text-primary">{{ number_format($medianDays, 1) }}</div>
                <div class="text-muted mt-1">days (submitted → decided)</div>
            @else
                <div class="text-muted">No decisions yet to calculate median.</div>
            @endif
        </div>
    </section>
</div>

<div class="stack mb-6">
    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Similarity distribution</h2>
        </header>
        <div class="card__body">
            @php
                $totalMatches = $similarityDist->sum();
            @endphp
            @if ($totalMatches > 0)
                <div class="similarity-bars">
                    @foreach (['clear', 'warn', 'block'] as $verdict)
                        @php
                            $count = $similarityDist[$verdict] ?? 0;
                            $pct = $totalMatches > 0 ? ($count / $totalMatches * 100) : 0;
                        @endphp
                        <article class="chart-row chart-row--stacked">
                            <div class="chart-row__label">
                                <span class="badge {{ $verdict === 'block' ? 'danger' : ($verdict === 'warn' ? 'warn' : 'success') }}">
                                    {{ ucfirst($verdict) }}
                                </span>
                            </div>
                            <div class="chart-row__caption">{{ $count }} ({{ number_format($pct, 1) }}%)</div>
                            <div class="chart-row__track">
                                <div
                                    class="chart-row__bar {{ $verdict === 'block' ? 'chart-row__bar--danger' : ($verdict === 'warn' ? 'chart-row__bar--warning' : 'chart-row__bar--success') }}"
                                    style="width: {{ $pct }}%"
                                    role="progressbar"
                                    aria-valuenow="{{ min(100, (int) $pct) }}"
                                    aria-valuemax="100"
                                    aria-label="{{ ucfirst($verdict) }}: {{ $count }} matches ({{ number_format($pct, 1) }}%)"
                                ></div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="text-muted">No similarity matches recorded.</p>
            @endif
        </div>
    </section>

    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Adviser workload</h2>
        </header>
        <div class="card__body p-0">
            @if ($adviserLoad->isNotEmpty())
                <div class="table-wrap">
                    <table class="table">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">Adviser</th>
                            <th scope="col" class="text-center">Dept</th>
                            <th scope="col" class="text-center">Capacity</th>
                            <th scope="col" class="text-center">Current</th>
                            <th scope="col" class="text-center">Utilisation</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($adviserLoad as $row)
                            <tr>
                                <td>
                                    <div class="font-medium">{{ $row->adviser_name }}</div>
                                    <div class="text-sm text-muted">{{ $row->specializations }}</div>
                                </td>
                                <td class="text-center"><code>{{ $row->department_code }}</code></td>
                                <td class="text-center">{{ $row->max_advisees }}</td>
                                <td class="text-center">{{ $row->current_load }}</td>
                                <td class="text-center">
                                    <div class="progress-bar" style="width: 100px; margin: 0 auto;">
                                        <div class="progress-bar__fill {{ $row->utilisation_pct >= 100 ? 'danger' : ($row->utilisation_pct >= 80 ? 'warn' : 'success') }}"
                                             style="width: {{ min($row->utilisation_pct, 100) }}%;"></div>
                                    </div>
                                    <div class="text-sm text-muted">{{ number_format($row->utilisation_pct, 1) }}%</div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted p-4">No adviser data.</p>
            @endif
        </div>
    </section>
</div>
@endsection
