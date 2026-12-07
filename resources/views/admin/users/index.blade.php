@extends('layouts.app')

@section('eyebrow', 'Administration / Users')
@section('title', 'User management')

@section('content')
<div class="page-head">
    <div class="page-head__text">
        <h1>User management</h1>
        <p class="page-head__lede">Accounts, roles and access. Deactivating an account keeps its history.</p>
    </div>
</div>
<div class="card">
    <header class="card__header">
        <h2 class="card__title">All users</h2>
        <a href="{{ route('admin.users.create') }}" class="btn btn--primary">Add user</a>
    </header>

    <div class="card__body p-0">
        @include('partials.table-filters', [
            'filters' => [
                'role' => [
                    'type' => 'select',
                    'label' => 'Role',
                    'id' => 'role',
                    'name' => 'role',
                    'options' => collect($roles)->mapWithKeys(fn($r) => [$r->value => $r->label()])->toArray(),
                    'placeholder' => 'All roles',
                    'col' => '',
                ],
                'is_active' => [
                    'type' => 'select',
                    'label' => 'Status',
                    'id' => 'is_active',
                    'name' => 'is_active',
                    'options' => ['1' => 'Active', '0' => 'Inactive'],
                    'placeholder' => 'All statuses',
                    'col' => '',
                ],
            ],
            'searchPlaceholder' => 'Name or email',
            'searchValue' => request('search'),
            'columns' => [
                'search' => [
                    'id' => 'search',
                    'name' => 'search',
                    'label' => 'Search',
                    'col' => 'lg:col-span-2',
                ],
            ],
        ])

        @if ($users->isNotEmpty())
            <div class="term-ledger-head">
                <span class="small muted">
                    {{ $users->total() }} {{ Str::plural('user', $users->total()) }} matching this view · page {{ $users->currentPage() }} of {{ $users->lastPage() }}
                </span>
                <span class="term-ledger-head__hint">
                    <x-icon name="chevron-down" :size="13" />
                    Scroll to browse, paginate below
                </span>
            </div>

            <div class="table-wrap table-wrap--scroll" tabindex="0" role="region" aria-label="Users table, scrollable">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col" style="text-align: left !important; padding-left: 72px !important;">User</th>
                            <th scope="col">Role</th>
                            <th scope="col">Status</th>
                            <th scope="col">Program / Department</th>
                            <th scope="col">Last login</th>
                            <th scope="col" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>
                                    <div class="user-cell">
                                        <span class="avatar avatar--sm">{{ $user->initials() }}</span>
                                        <div>
                                            <div class="font-medium">{{ $user->name }}</div>
                                            <div class="text-sm text-muted">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge neutral badge--plain">{{ $user->role->label() }}</span></td>
                                <td>
                                    @if ($user->is_active)
                                        <span class="badge success badge--plain">Active</span>
                                    @else
                                        <span class="badge danger badge--plain">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($user->isStudent() && $user->studentProfile)
                                        <span class="chip">{{ $user->studentProfile->program->code ?? '—' }}</span>
                                    @elseif (($user->isAdviser() || $user->isChair()) && $user->facultyProfile)
                                        <span class="chip">{{ $user->facultyProfile->department->code ?? '—' }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn--ghost btn--sm" title="Edit">Edit</a>

                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--ghost btn--sm btn--danger" title="Deactivate"
                                                data-confirm="Deactivate this user? Their sessions will be revoked.">
                                                Deactivate
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('admin.users.password', $user) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn btn--ghost btn--sm" title="Reset password"
                                                data-confirm="Reset password? A temporary password will be shown once.">
                                                Reset pwd
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.table-pagination', [
                'paginator' => $users,
                'perPageOptions' => [10, 20, 50, 100],
            ])
        @else
            <p class="text-muted p-8 text-center">No users found.</p>
        @endif
    </div>
</div>
@endsection