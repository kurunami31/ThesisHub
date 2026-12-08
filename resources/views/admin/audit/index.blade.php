@extends('layouts.app')

@section('eyebrow', 'Administration / Audit trail')
@section('title', 'Audit trail')

@section('content')
<div class="page-head">
    <div class="page-head__text">
        <h1>Audit trail</h1>
        <p class="page-head__lede">Every decision and administrative change, attributed and timestamped.</p>
    </div>
</div>
<div class="card">
    <header class="card__header">
        <h2 class="card__title">All audit events</h2>
        <a href="{{ route('admin.audit.export') }}" class="btn btn--secondary">Export CSV</a>
    </header>

    <div class="card__body p-0">
        @include('partials.table-filters', [
            'filters' => [
                'action' => [
                    'type' => 'select',
                    'label' => 'Action',
                    'id' => 'action',
                    'name' => 'action',
                    'options' => $actions->mapWithKeys(fn($a) => [$a => $a])->toArray(),
                    'placeholder' => 'All actions',
                    'col' => '',
                ],
                'entity_type' => [
                    'type' => 'select',
                    'label' => 'Entity type',
                    'id' => 'entity_type',
                    'name' => 'entity_type',
                    'options' => $entityTypes->mapWithKeys(fn($t) => [$t => $t])->toArray(),
                    'placeholder' => 'All entities',
                    'col' => '',
                ],
            ],
            'searchPlaceholder' => 'Search by entity ID, user ID, or IP...',
            'searchValue' => request('search'),
            'columns' => [
                'search' => [
                    'id' => 'search',
                    'name' => 'search',
                    'label' => 'Search',
                    'col' => 'lg:col-span-2',
                ],
                'advanced' => [
                    'date_from' => [
                        'type' => 'date',
                        'label' => 'From date',
                        'id' => 'date_from',
                        'name' => 'date_from',
                        'col' => '',
                    ],
                    'date_to' => [
                        'type' => 'date',
                        'label' => 'To date',
                        'id' => 'date_to',
                        'name' => 'date_to',
                        'col' => '',
                    ],
                ],
            ],
            'showAdvanced' => true,
        ])

        @if ($logs->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Time</th>
                            <th scope="col">Actor</th>
                            <th scope="col">Action</th>
                            <th scope="col">Entity</th>
                            <th scope="col">Changes</th>
                            <th scope="col">IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="text-muted whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                                <td>
                                    <div class="user-cell">
                                        <span class="avatar avatar--sm">{{ ($log->user?->name ?? 'S')[0] }}</span>
                                        <div>
                                            <div class="font-medium">{{ $log->user?->name ?? 'System' }}</div>
                                            @if ($log->user)
                                                <div class="text-sm text-muted">#{{ $log->user_id }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge--plain {{ $log->action === 'deleted' ? 'danger' : ($log->action === 'created' ? 'success' : ($log->action === 'updated' ? 'info' : 'neutral')) }}">
                                        {{ ucfirst($log->action) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="font-mono text-sm">{{ $log->entity_type }} #{{ $log->entity_id }}</span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn--ghost btn--sm"
                                        data-diff='{{ json_encode(["old" => $log->old_values, "new" => $log->new_values]) }}'
                                        data-action="{{ $log->action }}">
                                        View diff
                                    </button>
                                </td>
                                <td class="text-muted font-mono text-xs">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.table-pagination', [
                'paginator' => $logs,
                'perPageOptions' => [10, 20, 50, 100],
            ])
        @else
            <p class="text-muted p-8 text-center">No audit events found.</p>
        @endif
    </div>
</div>

<!-- Diff Modal -->
<div id="diff-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="diff-modal-title">
    <div class="modal__overlay" data-modal-close></div>
    <div class="modal__panel modal__panel--lg">
        <header class="modal__header">
            <h3 id="diff-modal-title" class="modal__title">Change details</h3>
            <button type="button" class="modal__close" data-modal-close aria-label="Close"><x-icon name="x" :size="20" /></button>
        </header>
        <div class="modal__body">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <h4 class="font-medium mb-2">Before</h4>
                    <pre id="diff-old" class="diff-block"></pre>
                </div>
                <div>
                    <h4 class="font-medium mb-2">After</h4>
                    <pre id="diff-new" class="diff-block"></pre>
                </div>
            </div>
        </div>
        <footer class="modal__footer">
            <button type="button" class="btn btn--secondary" data-modal-close>Close</button>
        </footer>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
document.querySelectorAll('[data-diff]').forEach(btn => {
    btn.addEventListener('click', () => {
        const diff = JSON.parse(btn.dataset.diff);
        document.getElementById('diff-modal-title').textContent = btn.dataset.action;
        document.getElementById('diff-old').textContent = diff.old ? JSON.stringify(diff.old, null, 2) : '(no previous values)';
        document.getElementById('diff-new').textContent = diff.new ? JSON.stringify(diff.new, null, 2) : '(no new values)';
        document.getElementById('diff-modal').classList.add('open');
        document.body.style.overflow = 'hidden';
    });
});

document.querySelectorAll('#diff-modal [data-modal-close]').forEach(el => {
    el.addEventListener('click', () => {
        document.getElementById('diff-modal').classList.remove('open');
        document.body.style.overflow = '';
    });
});
</script>
@endpush