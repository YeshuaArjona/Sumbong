@if (session('success'))
    <div class="alert alert--success" role="status">
        <x-icon name="check-circle" :size="18" />
        <span>{{ session('success') }}</span>
    </div>
@endif
