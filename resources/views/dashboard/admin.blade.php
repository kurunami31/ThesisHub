@extends('layouts.app')

@section('eyebrow', 'Administration')
@section('title', 'System overview')

@section('content')
<div class="page-head">
    <div class="page-head__text">
        <h1>System overview</h1>
        <p class="page-head__lede">
            Accounts, the active term and the operational signals that keep the platform healthy.
            Academic decisions stay with the chair.
        </p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--ghost" href="{{ route('admin.system') }}">System health</a>
        <a class="btn" href="{{ route('admin.users.index') }}">
            Manage users
            <x-icon name="arrow-right" :size="15" />
        </a>
    </div>
</div>

<div class="grid grid--4 mb-2">
    <article class="card stat">
        <div class="stat__icon" aria-hidden="true"><x-icon name="users" /></div>
        <div>
            <p class="stat__label">Active users</p>
            <p class="stat__value">
                {{ ($usersByRole['student']['active'] ?? 0) +
                   ($usersByRole['adviser']['active'] ?? 0) +
                   ($usersByRole['chair']['active'] ?? 0) +
                   ($usersByRole['admin']['active'] ?? 0) }}
            </p>
        </div>
    </article>

    <article class="card stat">
        <div class="stat__icon" aria-hidden="true"><x-icon name="user-plus" /></div>
        <div>
            <p class="stat__label">Inactive users</p>
            <p class="stat__value">
                {{ ($usersByRole['student']['inactive'] ?? 0) +
                   ($usersByRole['adviser']['inactive'] ?? 0) +
                   ($usersByRole['chair']['inactive'] ?? 0) +
                   ($usersByRole['admin']['inactive'] ?? 0) }}
            </p>
        </div>
    </article>

    <article class="card stat">
        <div class="stat__icon warn" aria-hidden="true"><x-icon name="alert-triangle" /></div>
        <div>
            <p class="stat__label">Failed jobs</p>
            <p class="stat__value">{{ $failedJobs }}</p>
        </div>
    </article>

    <article class="card stat">
        <div class="stat__icon info" aria-hidden="true"><x-icon name="document" /></div>
        <div>
            <p class="stat__label">Pending proposals</p>
            <p class="stat__value">{{ $pendingProposals }}</p>
        </div>
    </article>
</div>

<div class="grid grid--2">
    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Active term</h2>
        </header>
        <div class="card__body">
            @if ($term)
                <div class="term-grid">
                    <div class="term-grid__row">
                        <div class="term-grid__item">
                            <dt class="term-grid__label">School year</dt>
                            <dd class="term-grid__value">{{ $term->school_year }}</dd>
                        </div>
                        <div class="term-grid__item">
                            <dt class="term-grid__label">Semester</dt>
                            <dd class="term-grid__value">{{ $term->semester === '1st' ? '1st Semester' : ($term->semester === '2nd' ? '2nd Semester' : ucfirst($term->semester) . ' Semester') }}</dd>
                        </div>
                    </div>
                    <div class="term-grid__row">
                        <div class="term-grid__item">
                            <dt class="term-grid__label">Starts</dt>
                            <dd class="term-grid__value">{{ $term->starts_on->format('M j, Y') }}</dd>
                        </div>
                        <div class="term-grid__item">
                            <dt class="term-grid__label">Ends</dt>
                            <dd class="term-grid__value">{{ $term->ends_on->format('M j, Y') }}</dd>
                        </div>
                    </div>
                    <div class="term-grid__row term-grid__row--full">
                        <div class="term-grid__item">
                            <dt class="term-grid__label">Submission window</dt>
                            <dd class="term-grid__value">
                                @if ($term->submission_opens_at && $term->submission_closes_at)
                                    {{ $term->submission_opens_at->format('M j, Y') }} – {{ $term->submission_closes_at->format('M j, Y') }}
                                    @if ($term->submission_opens_at->isPast() && $term->submission_closes_at->isFuture())
                                        <span class="badge success">Open</span>
                                    @elseif ($term->submission_closes_at->isPast())
                                        <span class="badge danger">Closed</span>
                                    @else
                                        <span class="text-muted">Not yet open</span>
                                    @endif
                                @else
                                    <span class="text-muted">Not configured</span>
                                @endif
                            </dd>
                        </div>
                    </div>
                </div>
            @else
                <p class="text-muted">No active term set.</p>
            @endif
        </div>
        <footer class="card__footer">
            <a href="{{ route('admin.terms.index') }}" class="btn btn--secondary">Manage terms</a>
        </footer>
    </section>

    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Last backup</h2>
        </header>
        <div class="card__body">
            @if ($lastBackup)
                <dl class="dl">
                    <div class="dl__row">
                        <dt>File</dt>
                        <dd>{{ basename($lastBackup) }}</dd>
                    </div>
                    <div class="dl__row">
                        <dt>Size</dt>
                        <dd>{{ number_format(\Illuminate\Support\Facades\Storage::disk('backups')->size($lastBackup) / 1024 / 1024, 2) }} MB</dd>
                    </div>
                    <div class="dl__row">
                        <dt>Modified</dt>
                        <dd>{{ \Carbon\Carbon::parse(\Illuminate\Support\Facades\Storage::disk('backups')->lastModified($lastBackup))->format('M j, Y g:i A') }}</dd>
                    </div>
                    <div class="dl__row">
                        <dt>Total backups</dt>
                        <dd>{{ $backupCount }}</dd>
                    </div>
                </dl>
            @else
                <p class="text-muted">No backup files found.</p>
            @endif
        </div>
        <footer class="card__footer">
            <a href="{{ route('admin.system') }}" class="btn btn--secondary">System health</a>
        </footer>
    </section>
</div>

<div class="grid grid--2 mt-3">
    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Users by role</h2>
        </header>
        <div class="card__body p-0">
            <div class="table-wrap">
<table class="table">
                <thead>
                    <tr>
                        <th scope="col">Role</th>
                        <th scope="col" class="text-center">Active</th>
                        <th scope="col" class="text-center">Inactive</th>
                        <th scope="col" class="text-center">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (['student', 'adviser', 'chair', 'admin'] as $roleKey)
                        <tr>
                            <td><span class="badge neutral">{{ ucfirst($roleKey) }}</span></td>
                            <td class="text-center">{{ $usersByRole[$roleKey]['active'] ?? 0 }}</td>
                            <td class="text-center">{{ $usersByRole[$roleKey]['inactive'] ?? 0 }}</td>
                            <td class="text-center">{{ ($usersByRole[$roleKey]['active'] ?? 0) + ($usersByRole[$roleKey]['inactive'] ?? 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
</table>
            </div>
        </div>
        <footer class="card__footer">
            <a href="{{ route('admin.users.index') }}" class="btn btn--secondary">Manage users</a>
        </footer>
    </section>

    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Recent audit events</h2>
        </header>
        <div class="card__body p-0">
            @if ($recentAudit->isNotEmpty())
                <div class="table-wrap">
<table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Action</th>
                            <th scope="col">Entity</th>
                            <th scope="col">Actor</th>
                            <th scope="col" class="text-right">When</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentAudit as $log)
                            <tr>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                                <td>{{ $log->user?->name ?? 'System' }}</td>
                                <td class="text-right text-muted">{{ $log->created_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
</table>
                </div>
            @else
                <p class="text-muted p-4">No audit events yet.</p>
            @endif
        </div>
        <footer class="card__footer">
            <a href="{{ route('admin.audit.index') }}" class="btn btn--secondary">View all</a>
        </footer>
    </section>
</div>
@endsection
