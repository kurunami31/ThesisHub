@extends('layouts.app')

@section('eyebrow', 'Administration / Users')
@section('title', 'User management')

@section('content')
<div class="card mb-6">
    <header class="card__header">
        <h2 class="card__title">All users</h2>
        <a href="{{ route('admin.users.create') }}" class="btn btn--primary">Add user</a>
    </header>

    <div class="card__body p-0">
        <form method="GET" class="p-4 border-b">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="search" class="sr-only">Search</label>
                    <input type="search" id="search" name="search" class="input" placeholder="Name or email" value="{{ request('search') }}">
                </div>
                <div>
                    <label for="role" class="sr-only">Role</label>
                    <select id="role" name="role" class="input">
                        <option value="">All roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" {{ request('role') === $role->value ? 'selected' : '' }}>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="is_active" class="sr-only">Status</label>
                    <select id="is_active" name="is_active" class="input">
                        <option value="">All statuses</option>
                        <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn btn--primary">Filter</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn--secondary">Clear</a>
                </div>
            </div>
        </form>

        @if ($users->isNotEmpty())
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">User</th>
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
                            <td><span class="badge neutral">{{ $user->role->label() }}</span></td>
                            <td>
                                @if ($user->is_active)
                                    <span class="badge success">Active</span>
                                @else
                                    <span class="badge danger">Inactive</span>
                                @endif
                            </td>
                            <td>
                                @if ($user->isStudent() && $user->studentProfile)
                                    {{ $user->studentProfile->program->code ?? '—' }}
                                @elseif (($user->isAdviser() || $user->isChair()) && $user->facultyProfile)
                                    {{ $user->facultyProfile->department->code ?? '—' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-muted">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn--ghost btn--sm" title="Edit">Edit</a>

                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--ghost btn--sm btn--danger" title="Deactivate"
                                            onclick="return confirm('Deactivate this user? Their sessions will be revoked.')">
                                            Deactivate
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('admin.users.password', $user) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="btn btn--ghost btn--sm" title="Reset password"
                                            onclick="return confirm('Reset password? A temporary password will be shown once.')">
                                            Reset pwd
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="p-4 border-t">
                {{ $users->links('pagination.thesishub') }}
            </div>
        @else
            <p class="text-muted p-8 text-center">No users found.</p>
        @endif
    </div>
</div>
@endsection