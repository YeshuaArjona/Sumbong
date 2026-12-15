@extends('layouts.admin')

@section('title', 'Departments')
@section('subtitle', 'Add, rename, or remove the departments that responders belong to.')

@section('content')
<style>
    .as-card{background:rgba(255,255,255,.62);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);
        border:1px solid rgba(255,255,255,.85);border-radius:28px;padding:22px 24px;margin-bottom:20px;
        box-shadow:0 10px 30px rgba(30,50,120,.08)}
    .as-card h2{margin:0 0 14px;font-size:1.05rem;color:#12205a}
    .as-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;align-items:end}
    .as-field label{display:block;font-size:.72rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#5b6a8f;margin-bottom:6px}
    .as-in{width:100%;padding:10px 14px;border-radius:14px;border:1px solid rgba(18,32,90,.14);
        background:rgba(255,255,255,.8);color:#12205a;font:inherit;font-size:.88rem;outline:none}
    .as-in:focus{border-color:#f2653f;box-shadow:0 0 0 3px rgba(242,101,63,.18)}
    .as-in[readonly]{background:rgba(18,32,90,.06);color:#5b6a8f}
    .as-btn{padding:10px 20px;border:0;border-radius:999px;background:#f2653f;color:#fff;font:inherit;
        font-weight:600;font-size:.88rem;cursor:pointer;transition:.15s}
    .as-btn:hover{background:#e0522d}
    .as-btn--sm{padding:8px 16px;font-size:.8rem}
    .as-btn--ghost{background:rgba(18,32,90,.08);color:#12205a}
    .as-btn--ghost:hover{background:rgba(220,60,60,.15);color:#a32626}
    .as-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
    .as-head h2{margin:0}
    .as-wrap{overflow-x:auto}
    .as-table{width:100%;border-collapse:separate;border-spacing:0 8px;min-width:640px}
    .as-table th{text-align:left;font-size:.7rem;letter-spacing:.07em;text-transform:uppercase;color:#5b6a8f;padding:0 8px 4px;font-weight:600}
    .as-table td{padding:6px 8px;background:rgba(255,255,255,.5);vertical-align:middle}
    .as-table td:first-child{border-radius:16px 0 0 16px;padding-left:12px}
    .as-table td:last-child{border-radius:0 16px 16px 0;padding-right:12px;white-space:nowrap}
    .as-table .as-in{padding:8px 10px;border-radius:12px;font-size:.82rem}
    .as-pill{display:inline-block;padding:4px 12px;border-radius:999px;font-size:.74rem;font-weight:600}
    .as-pill--on{background:rgba(242,101,63,.15);color:#c8431f}
    .as-pill--off{background:rgba(18,32,90,.08);color:#5b6a8f}
    .as-alert{border-radius:18px;padding:12px 18px;margin-bottom:16px;font-size:.88rem;font-weight:500}
    .as-alert--ok{background:rgba(34,160,107,.14);color:#12724b}
    .as-alert--err{background:rgba(220,60,60,.12);color:#a32626}
    .as-alert ul{margin:0;padding-left:18px}
    .as-empty{text-align:center;color:#5b6a8f;padding:26px 0}
</style>

@foreach (['ok' => 'as-alert--ok', 'fail' => 'as-alert--err'] as $key => $cls)
    @if (session($key))
        <div class="as-alert {{ $cls }}">{{ session($key) }}</div>
    @endif
@endforeach

@if ($errors->store->any() || $errors->update->any())
    <div class="as-alert as-alert--err">
        <ul>
            @foreach (array_merge($errors->store->all(), $errors->update->all()) as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- ===== New department ===== --}}
<section class="as-card">
    <h2>New department</h2>
    <form method="POST" action="{{ route('admin.departments.store') }}" class="as-grid">
        @csrf
        <div class="as-field">
            <label for="n-code">Code (automatic)</label>
            <input id="n-code" type="text" class="as-in" value="{{ $nextCode }}" readonly>
        </div>
        <div class="as-field">
            <label for="n-name">Department name</label>
            <input id="n-name" type="text" name="department_Name" class="as-in" maxlength="64"
                   value="{{ old('department_Name') }}" required>
        </div>
        <div class="as-field"><button type="submit" class="as-btn">Add department</button></div>
    </form>
</section>

{{-- ===== Existing departments ===== --}}
<section class="as-card">
    <div class="as-head">
        <h2>All departments ({{ $departments->count() }})</h2>
    </div>

    <div class="as-wrap">
        <table class="as-table">
            <thead>
                <tr><th>Code</th><th>Department name</th><th>Responders</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($departments as $i => $d)
                @php $fid = 'dept-'.$i; $did = 'del-'.$i; @endphp
                <tr>
                    <td>
                        <form id="{{ $fid }}" method="POST"
                              action="{{ route('admin.departments.update', $d->department_Code) }}">
                            @csrf @method('PUT')
                        </form>
                        <form id="{{ $did }}" method="POST"
                              action="{{ route('admin.departments.destroy', $d->department_Code) }}"
                              onsubmit="return confirm('Delete {{ $d->department_Code }}? Its {{ $d->responders_count }} responder(s) will have no department.');">
                            @csrf @method('DELETE')
                        </form>
                        <strong>{{ $d->department_Code }}</strong>
                    </td>
                    <td>
                        <input type="text" name="department_Name" form="{{ $fid }}" class="as-in"
                               maxlength="64" value="{{ $d->department_Name }}" required>
                    </td>
                    <td>
                        <span class="as-pill {{ $d->responders_count ? 'as-pill--on' : 'as-pill--off' }}">
                            {{ $d->responders_count }}
                        </span>
                    </td>
                    <td>
                        <button type="submit" form="{{ $fid }}" class="as-btn as-btn--sm">Save</button>
                        <button type="submit" form="{{ $did }}" class="as-btn as-btn--sm as-btn--ghost">Delete</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="as-empty">No departments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection