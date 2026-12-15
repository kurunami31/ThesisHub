@extends('layouts.app')

@section('eyebrow', 'Administration / Faculty')
@section('title', 'Faculty profiles')

@section('content')
<div class="page-head">
    <div class="page-head__text">
        <h1>Faculty profiles</h1>
        <p class="page-head__lede">Adviser capacity, specialization and account links.</p>
    </div>
</div>
<div class="card">
    <header class="card__header">
        <h2 class="card__title">All faculty</h2>
        <a href="{{ route('admin.faculty.create') }}" class="btn btn--primary">Add faculty</a>
    </header>

    <div class="card__body p-0">
        @include('partials.table-filters', [
            'filters' => [
                'department_id' => [
                    'type' => 'select',
                    'label' => 'Department',
                    'id' => 'department_id',
                    'name' => 'department_id',
                    'options' => $departments->mapWithKeys(fn($d) => [$d->id => $d->code . ' — ' . $d->name])->toArray(),
                    'placeholder' => 'All departments',
                    'col' => '',
                ],
                'role' => [
                    'type' => 'select',
                    'label' => 'Role',
                    'id' => 'role',
                    'name' => 'role',
                    'options' => ['adviser' => 'Adviser', 'chair' => 'Chair'],
                    'placeholder' => 'All roles',
                    'col' => '',
                ],
            ],
            'searchPlaceholder' => 'Name or employee number',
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

        @if ($faculty->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Faculty</th>
                            <th scope="col">Role</th>
                            <th scope="col">Department</th>
                            <th scope="col">Rank</th>
                            <th scope="col" class="text-center">Capacity</th>
                            <th scope="col" style="text-align: center;">Specializations</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($faculty as $f)
                            <tr>
                                <td>
                                    <div class="user-cell">
                                        <span class="avatar avatar--sm">{{ $f->user->initials() }}</span>
                                        <div>
                                            <div class="font-medium">{{ $f->user->name }}</div>
                                            <div class="text-sm text-muted">{{ $f->employee_number }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge neutral badge--plain">{{ $f->user->role->label() }}</span></td>
                                <td>{{ $f->department->code ?? '—' }}</td>
                                <td>{{ $f->academic_rank }}</td>
                                <td class="text-center">
                                    <span class="badge neutral badge--plain">{{ $f->max_advisees }} max</span>
                                </td>
                                <td style="text-align: center;">
                                    @if ($f->specializations->isNotEmpty())
                                        <div class="flex flex-wrap gap-2 justify-center" style="justify-content: center;">
                                            @foreach ($f->specializations as $spec)
                                                <span class="chip">{{ $spec->name }} <span class="text-muted">{{ $spec->pivot->proficiency }}</span></span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="row-actions">
                                        <a href="{{ route('admin.faculty.edit', $f) }}" class="btn btn--ghost btn--sm">Edit</a>
                                        <form method="POST" action="{{ route('admin.faculty.destroy', $f) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--ghost btn--sm btn--danger"
                                                data-confirm="Delete this faculty profile?">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('partials.table-pagination', [
                'paginator' => $faculty,
                'perPageOptions' => [10, 20, 50, 100],
            ])
        @else
            <p class="text-muted p-8 text-center">No faculty profiles.</p>
        @endif
    </div>
</div>
@endsection