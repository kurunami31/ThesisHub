@extends('layouts.app')

@section('eyebrow', 'Administration / System')
@section('title', 'System health')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <article class="card stat">
        <div class="stat__icon warn" aria-hidden="true"><x-icon name="alert-triangle" /></div>
        <div>
            <p class="stat__label">Failed jobs</p>
            <p class="stat__value">{{ $failedJobs }}</p>
        </div>
    </article>

    <article class="card stat">
        <div class="stat__icon info" aria-hidden="true"><x-icon name="database" /></div>
        <div>
            <p class="stat__label">Database size</p>
            <p class="stat__value">{{ number_format($dbSize, 2) }} MB</p>
        </div>
    </article>

    <article class="card stat">
        <div class="stat__icon" aria-hidden="true"><x-icon name="server" /></div>
        <div>
            <p class="stat__label">PHP</p>
            <p class="stat__value">{{ $phpVersion }}</p>
        </div>
    </article>

    <article class="card stat">
        <div class="stat__icon" aria-hidden="true"><x-icon name="layers" /></div>
        <div>
            <p class="stat__label">Laravel</p>
            <p class="stat__value">{{ $laravelVersion }}</p>
        </div>
    </article>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Table row counts</h2>
        </header>
        <div class="card__body p-0">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Table</th>
                            <th scope="col" class="text-right">Rows</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tableCounts as $table => $count)
                            <tr>
                                <td><code>{{ $table }}</code></td>
                                <td class="text-right">{{ number_format($count) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Backups</h2>
            <form method="POST" action="{{ route('admin.system.backup') }}" class="inline">
                @csrf
                <button type="submit" class="btn btn--primary btn--sm">Run backup now</button>
            </form>
        </header>
        <div class="card__body">
            @if ($lastBackup)
                <dl class="dl">
                    <div><dt>Latest file</dt><dd><code>{{ $lastBackup['name'] }}</code></dd></div>
                    <div><dt>Size</dt><dd>{{ number_format($lastBackup['size'] / 1024 / 1024, 2) }} MB</dd></div>
                    <div><dt>Created</dt><dd>{{ $lastBackup['modified'] }}</dd></div>
                    <div><dt>Total backups</dt><dd>{{ $backupCount }}</dd></div>
                </dl>
            @else
                <p class="text-muted">No backup files found in storage/app/backups.</p>
            @endif
        </div>
    </section>
</div>

<section class="card">
    <header class="card__header">
        <h2 class="card__title">Migration history</h2>
    </header>
    <div class="card__body p-0">
        @if ($migrations->isNotEmpty())
            <div class="migration-ledger">
                @foreach ($migrations as $m)
                    <article class="migration-entry">
                        <div class="migration-entry__meta">
                            <span class="migration-entry__batch">Batch {{ $m->batch }}</span>
                            <time class="migration-entry__time" datetime="{{ \Carbon\Carbon::parse($m->created_at)->toIso8601String() }}">
                                {{ \Carbon\Carbon::parse($m->created_at)->format('M j, Y H:i') }}
                            </time>
                        </div>
                        <div class="migration-entry__name">
                            <code>{{ $m->migration }}</code>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p class="text-muted p-4">No migrations recorded.</p>
        @endif
    </div>
</section>
@endsection