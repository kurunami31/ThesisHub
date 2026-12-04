@extends('layouts.app')

@section('eyebrow', 'Department / Analytics')
@section('title', 'Department analytics')

@section('content')
<div class="card mb-6">
    <header class="card__header">
        <h2 class="card__title">Analytics</h2>
        <form method="GET" class="inline">
            <label for="term_id" class="sr-only">Term</label>
            <select id="term_id" name="term_id" class="input input--sm" data-autosubmit>
                @foreach ($terms as $t)
                    <option value="{{ $t->id }}" {{ $term && $term->id === $t->id ? 'selected' : '' }}>
                        {{ $t->label() }} @if ($t->is_active) <span class="badge success">Active</span> @endif
                    </option>
                @endforeach
            </select>
        </form>
    </header>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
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

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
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
                <div class="funnel__stage">
                    <div class="funnel__label">Submitted <span class="funnel__count">{{ $totalSubmitted }}</span></div>
                    <div class="funnel__track"><div class="funnel__bar" style="width: 100%;"></div></div>
                </div>
                @if ($totalDecided > 0)
                    <div class="funnel__stage">
                    <div class="funnel__label">Decided <span class="funnel__count">{{ $totalDecided }}</span></div>
                    <div class="funnel__track"><div class="funnel__bar" style="width: {{ $totalSubmitted > 0 ? ($totalDecided / $totalSubmitted * 100) : 0 }}%;"></div></div>
                </div>
                    <div class="funnel__stage">
                    <div class="funnel__label">Approved <span class="funnel__count">{{ $funnelData['approved'] }}</span></div>
                    <div class="funnel__track"><div class="funnel__bar" style="width: {{ $totalDecided > 0 ? ($funnelData['approved'] / $totalDecided * 100) : 0 }}%;"></div></div>
                </div>
                    <div class="funnel__stage">
                    <div class="funnel__label">Rejected <span class="funnel__count">{{ $funnelData['rejected'] }}</span></div>
                    <div class="funnel__track"><div class="funnel__bar" style="width: {{ $totalDecided > 0 ? ($funnelData['rejected'] / $totalDecided * 100) : 0 }}%;"></div></div>
                </div>
                    <div class="funnel__stage">
                    <div class="funnel__label">Revision <span class="funnel__count">{{ $funnelData['revision'] }}</span></div>
                    <div class="funnel__track"><div class="funnel__bar" style="width: {{ $totalDecided > 0 ? ($funnelData['revision'] / $totalDecided * 100) : 0 }}%;"></div></div>
                </div>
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

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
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
                        <div class="similarity-bar mb-3">
                            <div class="similarity-bar__header">
                                <span class="similarity-bar__label">
                                    <span class="badge {{ $verdict === 'block' ? 'danger' : ($verdict === 'warn' ? 'warn' : 'success') }}">
                                        {{ ucfirst($verdict) }}
                                    </span>
                                </span>
                                <span class="similarity-bar__count">{{ $count }} ({{ number_format($pct, 1) }}%)</span>
                            </div>
                            <div class="similarity-bar__track">
                                <div class="similarity-bar__fill {{ $verdict === 'block' ? 'danger' : ($verdict === 'warn' ? 'warn' : 'success') }}"
                                     style="width: {{ $pct }}%;"></div>
                            </div>
                        </div>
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
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Adviser</th>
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
            @else
                <p class="text-muted p-4">No adviser data.</p>
            @endif
        </div>
    </section>
</div>
@endsection

@push('styles')
<style>
.funnel {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.funnel__stage {
    display: grid;
    grid-template-columns: 132px minmax(0, 1fr);
    align-items: center;
    gap: 14px;
}
.funnel__track {
    height: 26px;
    background: var(--neutral-bg);
    border-radius: 2px;
    overflow: hidden;
}
.funnel__bar {
    height: 100%;
    background: var(--navy-900);
    border-radius: 2px;
    min-width: 2px;
}
.funnel__label {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    font-size: 0.85rem;
    color: var(--ink-2);
}
.funnel__count {
    font-weight: 600;
    color: var(--navy-950);
    font-variant-numeric: tabular-nums;
}

.similarity-bar__header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 4px;
    font-size: 0.85rem;
}
.similarity-bar__track {
    height: 8px;
    background: var(--neutral-bg);
    border-radius: 4px;
    overflow: hidden;
}
.similarity-bar__fill {
    height: 100%;
    transition: width 0.3s ease;
}
.similarity-bar__fill.success { background: var(--success); }
.similarity-bar__fill.warn { background: var(--warning); }
.similarity-bar__fill.danger { background: var(--danger); }

.progress-bar {
    height: 8px;
    background: var(--neutral-bg);
    border-radius: 4px;
    overflow: hidden;
}
.progress-bar__fill {
    height: 100%;
    transition: width 0.3s ease;
}
.progress-bar__fill.success { background: var(--success); }
.progress-bar__fill.warn { background: var(--warning); }
.progress-bar__fill.danger { background: var(--danger); }
</style>
@endpush