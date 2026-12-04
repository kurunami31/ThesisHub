@extends('layouts.app')

@section('eyebrow', 'Administration / Audit trail')
@section('title', 'Audit trail')

@section('content')
<div class="card mb-6">
    <header class="card__header">
        <h2 class="card__title">All audit events</h2>
        <a href="{{ route('admin.audit.export') }}" class="btn btn--secondary">Export CSV</a>
    </header>

    <div class="card__body p-0">
        <form method="GET" class="p-4 border-b space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="action" class="sr-only">Action</label>
                    <select id="action" name="action" class="input">
                        <option value="">All actions</option>
                        @foreach ($actions as $action)
                            <option value="{{ $action }}" {{ request('action') === $action ? 'selected' : '' }}>
                                {{ $action }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="entity_type" class="sr-only">Entity type</label>
                    <select id="entity_type" name="entity_type" class="input">
                        <option value="">All entities</option>
                        @foreach ($entityTypes as $type)
                            <option value="{{ $type }}" {{ request('entity_type') === $type ? 'selected' : '' }}>
                                {{ $type }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="entity_id" class="sr-only">Entity ID</label>
                    <input type="number" id="entity_id" name="entity_id" class="input" placeholder="Entity ID" value="{{ request('entity_id') }}">
                </div>
                <div>
                    <label for="user_id" class="sr-only">Actor</label>
                    <input type="number" id="user_id" name="user_id" class="input" placeholder="User ID" value="{{ request('user_id') }}">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="date_from" class="label">From</label>
                    <input type="date" id="date_from" name="date_from" class="input" value="{{ request('date_from') }}">
                </div>
                <div>
                    <label for="date_to" class="label">To</label>
                    <input type="date" id="date_to" name="date_to" class="input" value="{{ request('date_to') }}">
                </div>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn btn--primary">Filter</button>
                <a href="{{ route('admin.audit.index') }}" class="btn btn--secondary">Clear</a>
            </div>
        </form>

        @if ($logs->isNotEmpty())
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Time</th>
                        <th scope="col">Actor</th>
                        <th scope="col">Action</th>
                        <th scope="col">Entity</th>
                        <th scope="col">Changes</th>
                        <th scope="col">IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td class="text-muted whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td><code class="text-sm">{{ $log->action }}</code></td>
                            <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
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

            <div class="p-4 border-t">
                {{ $logs->links('pagination.thesishub') }}
            </div>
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
<script>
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
<style>
.diff-block {
    background: var(--bg-2);
    border: 1px solid var(--border);
    border-radius: 4px;
    padding: 12px;
    max-height: 400px;
    overflow: auto;
    font-size: 0.8rem;
    line-height: 1.5;
    white-space: pre-wrap;
    word-break: break-word;
}
</style>
@endpush