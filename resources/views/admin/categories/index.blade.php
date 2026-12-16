@extends('layouts.admin')

@section('title', 'Categories')
@section('subtitle', 'Add, rename, or remove the categories citizens can choose when filing a complaint.')

@section('content')
@include('admin.partials.as-base')

{{-- ===== New category ===== --}}
<section class="as-card">
    <h2>New category</h2>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="as-grid">
        @csrf
        <div class="as-field">
            <label for="n-code">Code (automatic)</label>
            <input id="n-code" type="text" class="as-in" value="{{ $nextCode }}" readonly>
        </div>
        <div class="as-field">
            <label for="n-name">Category name</label>
            <input id="n-name" type="text" name="category_Name" class="as-in" maxlength="32"
                   value="{{ old('category_Name') }}" required>
        </div>
        <div class="as-field"><button type="submit" class="as-btn">Add category</button></div>
    </form>
</section>

{{-- ===== Existing categories ===== --}}
<section class="as-card">
    <div class="as-head">
        <h2>All categories ({{ $categories->count() }})</h2>
        <span class="as-muted" style="font-size:.82rem">Changes appear in the citizen "File a complaint" dropdown right away.</span>
    </div>

    <div class="as-wrap">
        <table class="as-table">
            <thead>
                <tr><th>Code</th><th>Category name</th><th>Complaints</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($categories as $i => $c)
                @php $fid = 'cat-'.$i; $did = 'cat-del-'.$i; $used = (int) ($counts[$c->getKey()] ?? 0); @endphp
                <tr>
                    <td>
                        <form id="{{ $fid }}" method="POST" action="{{ route('admin.categories.update', $c->getKey()) }}">
                            @csrf @method('PUT')
                        </form>
                        <form id="{{ $did }}" method="POST" action="{{ route('admin.categories.destroy', $c->getKey()) }}"
                              onsubmit="return confirm('Delete this category? This cannot be undone.');">
                            @csrf @method('DELETE')
                        </form>
                        <strong>{{ $c->getKey() }}</strong>
                    </td>
                    <td>
                        <input type="text" name="category_Name" form="{{ $fid }}" class="as-in"
                               maxlength="32" value="{{ $c->category_Name }}" required aria-label="Category name for {{ $c->getKey() }}">
                    </td>
                    <td>
                        <span class="as-pill {{ $used ? 'as-pill--on' : 'as-pill--off' }}">{{ $used }}</span>
                    </td>
                    <td>
                        <button type="submit" form="{{ $fid }}" class="as-btn as-btn--sm">Save</button>
                        <button type="submit" form="{{ $did }}" class="as-btn as-btn--sm as-btn--ghost"
                                @disabled($used > 0)
                                title="{{ $used > 0 ? 'In use by complaints. Rename it instead.' : 'Delete category' }}">Delete</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="as-empty">No categories yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
