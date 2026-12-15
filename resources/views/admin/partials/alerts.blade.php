@if (session('success'))
    <div class="alert alert--success" role="status">
        <x-icon name="check-circle" :size="18" />
        <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="alert alert--error" role="alert">
        <x-icon name="alert-circle" :size="18" />
        <span>{{ session('error') }}</span>
    </div>
@endif