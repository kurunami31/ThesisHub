@extends('layouts.app')

@section('eyebrow', 'Administration / Reference data')
@section('title', 'Reference data')

@section('content')
<div class="page-head">
    <div class="page-head__text">
        <h1>Reference data</h1>
        <p class="page-head__lede">Departments, programs and specialization tracks used across the system.</p>
    </div>
</div>
<div class="grid grid--2">
    <!-- Departments -->
    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Departments</h2>
            <button type="button" class="btn btn--primary btn--sm" data-modal="#dept-modal">Add</button>
        </header>
        <div class="card__body p-0">
            @if ($departments->isNotEmpty())
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col" style="text-align: left;">Code</th>
                                <th scope="col" style="text-align: center;">Name</th>
                                <th scope="col" class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($departments as $dept)
                                <tr>
                                    <td><code>{{ $dept->code }}</code></td>
                                    <td style="text-align: center;">{{ $dept->name }}</td>
                                    <td>
                                        <div class="row-actions">
                                            <button type="button" class="btn btn--ghost btn--sm" data-edit-dept='{{ json_encode($dept) }}'>Edit</button>
                                            <form method="POST" action="{{ route('admin.reference.departments.destroy', $dept) }}" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--ghost btn--sm btn--danger"
                                                    data-confirm="Delete this department?">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted p-4">No departments.</p>
            @endif
        </div>
    </section>

    <!-- Programs -->
    <section class="card">
        <header class="card__header">
            <h2 class="card__title">Programs</h2>
            <button type="button" class="btn btn--primary btn--sm" data-modal="#prog-modal">Add</button>
        </header>
        <div class="card__body p-0">
            @if ($programs->isNotEmpty())
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col" style="text-align: left;">Code</th>
                                <th scope="col" style="text-align: center;">Name</th>
                                <th scope="col">Department</th>
                                <th scope="col" class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($programs as $prog)
                                <tr>
                                    <td><code>{{ $prog->code }}</code></td>
                                    <td style="text-align: center;">{{ $prog->name }}</td>
                                    <td>{{ $prog->department->code ?? '—' }}</td>
                                    <td>
                                        <div class="row-actions">
                                            <button type="button" class="btn btn--ghost btn--sm" data-edit-prog='{{ json_encode($prog->load('department')) }}'>Edit</button>
                                            <form method="POST" action="{{ route('admin.reference.programs.destroy', $prog) }}" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--ghost btn--sm btn--danger"
                                                    data-confirm="Delete this program?">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted p-4">No programs.</p>
            @endif
        </div>
    </section>
</div>

<!-- Specializations -->
<section class="card mt-6">
    <header class="card__header">
        <h2 class="card__title">Specializations</h2>
        <button type="button" class="btn btn--primary btn--sm" data-modal="#spec-modal">Add</button>
    </header>
    <div class="card__body p-0">
        @if ($specializations->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col" style="text-align: left;">Name</th>
                            <th scope="col">Description</th>
                            <th scope="col" class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($specializations as $spec)
                            <tr>
                                <td class="font-medium">{{ $spec->name }}</td>
                                <td class="text-muted table__prose">{{ $spec->description ?? '—' }}</td>
                                <td>
                                    <div class="row-actions">
                                        <button type="button" class="btn btn--ghost btn--sm" data-edit-spec='{{ json_encode($spec) }}'>Edit</button>
                                        <form method="POST" action="{{ route('admin.reference.specializations.destroy', $spec) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--ghost btn--sm btn--danger"
                                                data-confirm="Delete this specialization?">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted p-4">No specializations.</p>
        @endif
    </div>
</section>

<!-- Department Modal -->
<div id="dept-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="dept-modal-title">
    <div class="modal__overlay" data-modal-close></div>
    <div class="modal__panel">
        <header class="modal__header">
            <h3 id="dept-modal-title" class="modal__title">Add department</h3>
            <button type="button" class="modal__close" data-modal-close aria-label="Close"><x-icon name="x" :size="20" /></button>
        </header>
        <form method="POST" action="{{ route('admin.reference.departments.store') }}" class="modal__body space-y-4" id="dept-form">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="id" id="dept-id">

            @include('partials.form-field', [
                'name' => 'code',
                'id' => 'dept-code',
                'label' => 'Code',
                'required' => true,
                'placeholder' => 'e.g., CCS',
                'maxlength' => 10,
                'help' => 'Short code (letters, numbers, underscore, hyphen only)',
            ])

            @include('partials.form-field', [
                'name' => 'name',
                'id' => 'dept-name',
                'label' => 'Name',
                'required' => true,
                'placeholder' => 'e.g., College of Computer Studies',
                'maxlength' => 120,
            ])

            <footer class="modal__footer">
                <button type="button" class="btn btn--secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn--primary">Save</button>
            </footer>
        </form>
    </div>
</div>

<!-- Program Modal -->
<div id="prog-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="prog-modal-title">
    <div class="modal__overlay" data-modal-close></div>
    <div class="modal__panel">
        <header class="modal__header">
            <h3 id="prog-modal-title" class="modal__title">Add program</h3>
            <button type="button" class="modal__close" data-modal-close aria-label="Close"><x-icon name="x" :size="20" /></button>
        </header>
        <form method="POST" action="{{ route('admin.reference.programs.store') }}" class="modal__body space-y-4" id="prog-form">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="id" id="prog-id">

            @include('partials.form-field', [
                'name' => 'code',
                'id' => 'prog-code',
                'label' => 'Code',
                'required' => true,
                'placeholder' => 'e.g., BSIT',
                'maxlength' => 10,
                'help' => 'Short code (letters, numbers, underscore, hyphen only)',
            ])

            @include('partials.form-field', [
                'name' => 'name',
                'id' => 'prog-name',
                'label' => 'Name',
                'required' => true,
                'placeholder' => 'e.g., Bachelor of Science in Information Technology',
                'maxlength' => 120,
            ])

            @include('partials.form-field', [
                'name' => 'department_id',
                'id' => 'prog-department',
                'type' => 'select',
                'label' => 'Department',
                'required' => true,
                'options' => $departments->mapWithKeys(fn($d) => [$d->id => $d->code . ' — ' . $d->name])->toArray(),
                'emptyOption' => 'Select department',
            ])

            <footer class="modal__footer">
                <button type="button" class="btn btn--secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn--primary">Save</button>
            </footer>
        </form>
    </div>
</div>

<!-- Specialization Modal -->
<div id="spec-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="spec-modal-title">
    <div class="modal__overlay" data-modal-close></div>
    <div class="modal__panel">
        <header class="modal__header">
            <h3 id="spec-modal-title" class="modal__title">Add specialization</h3>
            <button type="button" class="modal__close" data-modal-close aria-label="Close"><x-icon name="x" :size="20" /></button>
        </header>
        <form method="POST" action="{{ route('admin.reference.specializations.store') }}" class="modal__body space-y-4" id="spec-form">
            @csrf
            <input type="hidden" name="_method" value="POST">
            <input type="hidden" name="id" id="spec-id">

            @include('partials.form-field', [
                'name' => 'name',
                'id' => 'spec-name',
                'label' => 'Name',
                'required' => true,
                'placeholder' => 'e.g., Web & Mobile Systems',
                'maxlength' => 80,
            ])

            @include('partials.form-field', [
                'name' => 'description',
                'id' => 'spec-description',
                'type' => 'textarea',
                'label' => 'Description',
                'placeholder' => 'Brief description of this specialization track',
                'maxlength' => 255,
                'rows' => 3,
            ])

            @include('partials.form-field', [
                'name' => 'department_id',
                'id' => 'spec-department_id',
                'type' => 'select',
                'label' => 'Department',
                'required' => true,
                'options' => $departments->mapWithKeys(fn($d) => [$d->id => $d->code . ' — ' . $d->name])->toArray(),
                'emptyOption' => 'Select department',
            ])

            <footer class="modal__footer">
                <button type="button" class="btn btn--secondary" data-modal-close>Cancel</button>
                <button type="submit" class="btn btn--primary">Save</button>
            </footer>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
// Generic modal handler
document.querySelectorAll('[data-modal]').forEach(btn => {
    btn.addEventListener('click', () => {
        const modal = document.querySelector(btn.dataset.modal);
        if (modal) openModal(modal);
    });
});

document.querySelectorAll('[data-modal-close]').forEach(el => {
    el.addEventListener('click', () => closeModal(el.closest('.modal')));
});

function openModal(modal) {
    modal.classList.add('open');
    modal.querySelector('input, select, textarea')?.focus();
    document.body.style.overflow = 'hidden';
}

function closeModal(modal) {
    modal.classList.remove('open');
    document.body.style.overflow = '';
    modal.querySelector('form')?.reset();
}

// Department edit
document.querySelectorAll('[data-edit-dept]').forEach(btn => {
    btn.addEventListener('click', () => {
        const dept = JSON.parse(btn.dataset.editDept);
        document.getElementById('dept-modal-title').textContent = 'Edit department';
        document.getElementById('dept-id').value = dept.id;
        document.getElementById('dept-code').value = dept.code;
        document.getElementById('dept-name').value = dept.name;
        document.querySelector('#dept-form').action = '{{ route('admin.reference.departments.update', ':id') }}'.replace(':id', dept.id);
        document.querySelector('#dept-form [name="_method"]').value = 'PUT';
        openModal(document.getElementById('dept-modal'));
    });
});

// Program edit
document.querySelectorAll('[data-edit-prog]').forEach(btn => {
    btn.addEventListener('click', () => {
        const prog = JSON.parse(btn.dataset.editProg);
        document.getElementById('prog-modal-title').textContent = 'Edit program';
        document.getElementById('prog-id').value = prog.id;
        document.getElementById('prog-code').value = prog.code;
        document.getElementById('prog-name').value = prog.name;
        document.getElementById('prog-department').value = prog.department_id;
        document.querySelector('#prog-form').action = '{{ route('admin.reference.programs.update', ':id') }}'.replace(':id', prog.id);
        document.querySelector('#prog-form [name="_method"]').value = 'PUT';
        openModal(document.getElementById('prog-modal'));
    });
});

// Specialization edit
document.querySelectorAll('[data-edit-spec]').forEach(btn => {
    btn.addEventListener('click', () => {
        const spec = JSON.parse(btn.dataset.editSpec);
        document.getElementById('spec-modal-title').textContent = 'Edit specialization';
        document.getElementById('spec-id').value = spec.id;
        document.getElementById('spec-name').value = spec.name;
        document.getElementById('spec-description').value = spec.description ?? '';
        document.getElementById('spec-department_id').value = spec.department_id ?? '';
        document.querySelector('#spec-form').action = '{{ route('admin.reference.specializations.update', ':id') }}'.replace(':id', spec.id);
        document.querySelector('#spec-form [name="_method"]').value = 'PUT';
        openModal(document.getElementById('spec-modal'));
    });
});

// Reset forms on close
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('transitionend', e => {
        if (!modal.classList.contains('open') && e.target === modal) {
            modal.querySelector('form')?.reset();
            // Reset form action/method for add mode
            if (modal.id === 'dept-modal') {
                document.getElementById('dept-modal-title').textContent = 'Add department';
                document.querySelector('#dept-form').action = '{{ route('admin.reference.departments.store') }}';
                document.querySelector('#dept-form [name="_method"]').value = 'POST';
            }
            if (modal.id === 'prog-modal') {
                document.getElementById('prog-modal-title').textContent = 'Add program';
                document.querySelector('#prog-form').action = '{{ route('admin.reference.programs.store') }}';
                document.querySelector('#prog-form [name="_method"]').value = 'POST';
            }
            if (modal.id === 'spec-modal') {
                document.getElementById('spec-modal-title').textContent = 'Add specialization';
                document.getElementById('spec-department_id').value = '';
                document.querySelector('#spec-form').action = '{{ route('admin.reference.specializations.store') }}';
                document.querySelector('#spec-form [name="_method"]').value = 'POST';
            }
        }
    });
});
</script>
@endpush