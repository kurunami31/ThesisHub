@extends('layouts.app')

@section('title', 'Advisers & load')
@section('eyebrow', $term?->label() ?? 'All terms')

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>Adviser load</h1>
            <p class="page-head__lede">
                A group can only be assigned to an adviser with a free slot. The database
                refuses the assignment as well, so the limit holds even if this screen is
                bypassed.
            </p>
        </div>
    </div>

    @php($loadById = $load->keyBy('faculty_profile_id'))

    <div class="stack">
        <section class="card">
            <div class="card__head">
                <h2>Groups awaiting an adviser</h2>
                <div class="spacer"></div>
                <span class="badge badge--plain badge--neutral">{{ $unassigned->count() }}</span>
            </div>

            @if ($unassigned->isEmpty())
                <div class="empty">
                    <h3>Nothing to assign</h3>
                    <p>Every forming or active group already has an adviser for this term.</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Group</th>
                                <th>Proposal</th>
                                <th>Assign to</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($unassigned as $group)
                                <tr>
                                    <td>
                                        <div class="mono">{{ $group->code }}</div>
                                        <div class="muted">
                                            {{ $group->leader?->user?->name ?? 'No leader' }}
                                            · {{ $group->program?->code }}
                                        </div>
                                    </td>
                                    <td class="title-cell">
                                        {{ $group->latestProposal?->title ?? 'No proposal yet' }}
                                        @if ($group->latestProposal)
                                            <div class="mt-1">
                                                <x-status :status="$group->latestProposal->status" />
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('chair.groups.assign', $group) }}">
                                            @csrf
                                            <div class="row" style="gap: 6px; flex-wrap: nowrap;">
                                                <select class="select" name="faculty_profile_id" required style="min-width: 190px;">
                                                    <option value="">Choose an adviser…</option>
                                                    @foreach ($faculty as $profile)
                                                        @php($row = $loadById->get($profile->id))
                                                        <option value="{{ $profile->id }}" @disabled(($row->slots_remaining ?? 0) <= 0)>
                                                            {{ $profile->user->name }}
                                                            ({{ $row->active_groups ?? 0 }}/{{ $row->max_advisees ?? $profile->max_advisees }})
                                                            @if (($row->slots_remaining ?? 0) <= 0) — full @endif
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <button class="btn btn--sm" type="submit">Assign</button>
                                            </div>
                                            <label class="checkbox mt-1" style="font-size: 11.5px;">
                                                <input type="checkbox" name="is_override" value="1">
                                                <span>Override the cap (recorded as an exception)</span>
                                            </label>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <div class="card__head">
                <h2>Capacity by adviser</h2>
            </div>
            <div class="card__body">
                <div class="grid grid--3">
                @foreach ($load as $row)
                    @php($pct = min(100, (float) $row->utilisation_pct))
                    <article class="chart-row chart-row--stacked">
                        <div class="chart-row__label">{{ $row->adviser_name }}</div>
                        <div class="chart-row__caption">{{ $row->department_code }} · {{ $row->active_groups }}/{{ $row->max_advisees }}</div>
                        <div class="chart-row__value mono {{ (int) $row->slots_remaining <= 0 ? 'text-danger' : 'muted' }}">{{ (int) $row->slots_remaining }} left</div>
                        <div class="chart-row__track">
                            <div
                                class="chart-row__bar {{ (int) $row->slots_remaining <= 0 ? 'chart-row__bar--danger' : ($pct >= 80 ? 'chart-row__bar--warning' : 'chart-row__bar--primary') }}"
                                style="width: {{ $pct }}%"
                                role="progressbar"
                                aria-valuenow="{{ min(100, (int) $pct) }}"
                                aria-valuemax="100"
                                aria-label="{{ $row->adviser_name }}: {{ $row->active_groups }} of {{ $row->max_advisees }} groups"
                            ></div>
                        </div>
                    </article>
                @endforeach
                </div>
            </div>
        </section>
    </div>

    <section class="card mt-3">
        <div class="card__head">
            <h2>Faculty roster</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Adviser</th>
                        <th>Employee no.</th>
                        <th>Tracks</th>
                        <th class="num">Load</th>
                        <th class="num">Slots left</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($faculty as $profile)
                        @php($row = $loadById->get($profile->id))
                        <tr>
                            <td>
                                <strong>{{ $profile->user->name }}</strong>
                                <div class="muted">{{ $profile->academic_rank ?? 'Faculty' }}</div>
                            </td>
                            <td class="mono">{{ $profile->employee_number }}</td>
                            <td class="small">
                                {{ $profile->specializations->map(fn ($track) => $track->name)->join(', ') ?: '—' }}
                            </td>
                            <td class="num">{{ $row->active_groups ?? 0 }} / {{ $row->max_advisees ?? $profile->max_advisees }}</td>
                            <td class="num {{ (int) ($row->slots_remaining ?? 0) <= 0 ? 'text-danger' : '' }}">
                                {{ (int) ($row->slots_remaining ?? 0) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
