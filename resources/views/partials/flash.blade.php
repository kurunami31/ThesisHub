@if (session('status') || $errors->any())
    <div class="toasts" data-toasts aria-live="polite" aria-atomic="false">
        @if (session('status'))
            <div class="toast toast--success" data-toast data-autodismiss="6500" role="status">
                <span class="toast__icon" aria-hidden="true"><x-icon name="check" :size="15" /></span>
                <div class="toast__body">
                    <div class="toast__title">Saved</div>
                    <div class="toast__text">{{ session('status') }}</div>
                </div>
                <button type="button" class="toast__close" data-dismiss aria-label="Dismiss notification">&times;</button>
            </div>
        @endif

        @if ($errors->any())
            <div class="toast toast--danger" data-toast role="alert">
                <span class="toast__icon" aria-hidden="true"><x-icon name="alert" :size="15" /></span>
                <div class="toast__body">
                    <div class="toast__title">Please check the following</div>
                    <div class="toast__text">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
                <button type="button" class="toast__close" data-dismiss aria-label="Dismiss notification">&times;</button>
            </div>
        @endif
    </div>
@endif
