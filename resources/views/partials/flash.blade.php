@if (session('status'))
    <div class="alert alert--success" data-flash role="status">
        <x-icon name="check" />
        <div class="alert__body">{{ session('status') }}</div>
        <button type="button" class="alert__close" data-dismiss aria-label="Dismiss">&times;</button>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert--danger" data-flash role="alert">
        <x-icon name="alert" />
        <div class="alert__body">
            <div class="alert__title">Please check the following</div>
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
        <button type="button" class="alert__close" data-dismiss aria-label="Dismiss">&times;</button>
    </div>
@endif
