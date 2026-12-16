@extends('layouts.admin')

@section('title', 'Complaint Responder')
@section('subtitle', 'Assign responders to complaints and keep each assignment up to date.')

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
    .as-btn{padding:10px 20px;border:0;border-radius:999px;background:#f2653f;color:#fff;font:inherit;
        font-weight:600;font-size:.88rem;cursor:pointer;transition:.15s}
    .as-btn:hover{background:#e0522d}
    .as-btn--sm{padding:8px 16px;font-size:.8rem}
    .as-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
    .as-head h2{margin:0}
    .as-wrap{overflow-x:auto}
    .as-table{width:100%;border-collapse:separate;border-spacing:0 8px;min-width:980px}
    .as-table th{text-align:left;font-size:.7rem;letter-spacing:.07em;text-transform:uppercase;color:#5b6a8f;padding:0 8px 4px;font-weight:600}
    .as-table td{padding:6px 8px;background:rgba(255,255,255,.5);vertical-align:middle}
    .as-table td:first-child{border-radius:16px 0 0 16px;padding-left:12px}
    .as-table td:last-child{border-radius:0 16px 16px 0;padding-right:12px}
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

{{-- ===== New assignment ===== --}}
<section class="as-card">
    <h2>New assignment</h2>
    <form method="POST" action="{{ route('admin.assignments.store') }}" class="as-grid">
        @csrf
        <div class="as-field">
            <label for="n-complaint">Complaint</label>
            <select id="n-complaint" name="complaintID" class="as-in" required>
                <option value="">Select complaint</option>
                @foreach ($openComplaints as $c)
                    <option value="{{ $c->complaintID }}" @selected(old('complaintID') === $c->complaintID)>
                        {{ $c->complaintID }} · {{ $c->status }} · {{ $c->location }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="as-field">
            <label for="n-responder">Responder</label>
            <select id="n-responder" name="responderID" class="as-in" required>
                <option value="">Select responder</option>
                @foreach ($responders->where('is_active', 1) as $r)
                    <option value="{{ $r->responderID }}" @selected(old('responderID') === $r->responderID)>
                        {{ $r->responderID }} · {{ $r->responder_Name }} ({{ $r->position }})
                    </option>
                @endforeach
            </select>
        </div>
        <div class="as-field">
            <label for="n-role">Role</label>
            <select id="n-role" name="role" class="as-in" required>
                @foreach ($roles as $role)
                    <option value="{{ $role }}" @selected(old('role') === $role)>{{ $role }}</option>
                @endforeach
            </select>
        </div>
        <div class="as-field">
            <label for="n-at">Assigned at</label>
            <input id="n-at" type="datetime-local" name="assigned_at" class="as-in"
                   value="{{ old('assigned_at', now()->format('Y-m-d\TH:i')) }}">
        </div>
        <div class="as-field">
            <label for="n-status">Status</label>
            <select id="n-status" name="assignment_status" class="as-in" required>
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected(old('assignment_status', 'Assigned') === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <div class="as-field"><button type="submit" class="as-btn">Assign</button></div>
    </form>
</section>

{{-- ===== Existing assignments ===== --}}
<section class="as-card">
    <div class="as-head">
        <h2>All assignments ({{ $assignments->count() }})</h2>
        <form method="GET" action="{{ route('admin.assignments.index') }}">
            <select name="status" class="as-in" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" @selected($statusFilter === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="as-wrap">
        <table class="as-table">
            <thead>
                <tr>
                    <th>Complaint</th><th>Responder</th><th>Role</th>
                    <th>Assigned at</th><th>Status</th><th>Active lock</th><th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($assignments as $i => $row)
                @php $fid = 'row-'.$i; @endphp
                <tr>
                    <td>
                        <form id="{{ $fid }}" method="POST"
                              action="{{ route('admin.assignments.update', [$row->complaintID, $row->responderID]) }}">
                            @csrf @method('PUT')
                        </form>
                        <select name="complaintID" form="{{ $fid }}" class="as-in">
                            @foreach ($complaints as $c)
                                <option value="{{ $c->complaintID }}" @selected($c->complaintID === $row->complaintID)>
                                    {{ $c->complaintID }} · {{ $c->status }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <select name="responderID" form="{{ $fid }}" class="as-in">
                            @foreach ($responders as $r)
                                <option value="{{ $r->responderID }}"
                                        @selected($r->responderID === $row->responderID)
                                        @disabled(! $r->is_active && $r->responderID !== $row->responderID)>
                                    {{ $r->responderID }} · {{ $r->responder_Name }}{{ $r->is_active ? '' : ' (inactive)' }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <select name="role" form="{{ $fid }}" class="as-in">
                            @foreach ($roles as $role)
                                <option value="{{ $role }}" @selected($row->role === $role)>{{ $role }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <input type="datetime-local" name="assigned_at" form="{{ $fid }}" class="as-in"
                               value="{{ optional($row->assigned_at)->format('Y-m-d\TH:i') }}">
                    </td>
                    <td>
                        <select name="assignment_status" form="{{ $fid }}" class="as-in" data-status>
                            @foreach ($statuses as $s)
                                <option value="{{ $s }}" @selected($row->assignment_status === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <span class="as-pill {{ $row->active_lock ? 'as-pill--on' : 'as-pill--off' }}" data-lock>
                            {{ $row->active_lock ? '1 · Active' : '0 · Released' }}
                        </span>
                    </td>
                    <td><button type="submit" form="{{ $fid }}" class="as-btn as-btn--sm">Save</button></td>
                </tr>
            @empty
                <tr><td colspan="7" class="as-empty">No assignments found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script>
    // Preview of active_lock when the status changes (the server sets the real value on save).
    document.querySelectorAll('[data-status]').forEach(function (select) {
        select.addEventListener('change', function () {
            var pill = select.closest('tr').querySelector('[data-lock]');
            var active = ['Assigned', 'Accepted'].indexOf(select.value) !== -1;
            pill.textContent = active ? '1 · Active' : '0 · Released';
            pill.className = 'as-pill ' + (active ? 'as-pill--on' : 'as-pill--off');
        });
    });
</script>
@endpush