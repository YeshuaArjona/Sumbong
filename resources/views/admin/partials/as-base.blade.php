{{-- Shared styles + flash/validation alerts for the admin Complaints, Responders and Categories pages.
     Same look as admin/department.blade.php. --}}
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
    .as-btn{display:inline-block;padding:10px 20px;border:0;border-radius:999px;background:#f2653f;color:#fff;font:inherit;
        font-weight:600;font-size:.88rem;cursor:pointer;transition:.15s;text-decoration:none}
    .as-btn:hover{background:#e0522d;color:#fff}
    .as-btn:disabled{opacity:.5;cursor:not-allowed}
    .as-btn--sm{padding:8px 16px;font-size:.8rem}
    .as-btn--ghost{background:rgba(18,32,90,.08);color:#12205a}
    .as-btn--ghost:hover{background:rgba(220,60,60,.15);color:#a32626}
    .as-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
    .as-head h2{margin:0}
    .as-wrap{overflow-x:auto}
    .as-table{width:100%;border-collapse:separate;border-spacing:0 8px;min-width:640px}
    .as-table th{text-align:left;font-size:.7rem;letter-spacing:.07em;text-transform:uppercase;color:#5b6a8f;padding:0 8px 4px;font-weight:600}
    .as-table td{padding:6px 8px;background:rgba(255,255,255,.5);vertical-align:middle;color:#12205a;font-size:.88rem}
    .as-table td:first-child{border-radius:16px 0 0 16px;padding-left:12px}
    .as-table td:last-child{border-radius:0 16px 16px 0;padding-right:12px;white-space:nowrap}
    .as-table .as-in{padding:8px 10px;border-radius:12px;font-size:.82rem}
    .as-pill{display:inline-block;padding:4px 12px;border-radius:999px;font-size:.74rem;font-weight:600}
    .as-pill--on{background:rgba(242,101,63,.15);color:#c8431f}
    .as-pill--off{background:rgba(18,32,90,.08);color:#5b6a8f}
    .as-pill--ok{background:rgba(34,160,107,.15);color:#12724b}
    .as-alert{border-radius:18px;padding:12px 18px;margin-bottom:16px;font-size:.88rem;font-weight:500}
    .as-alert--ok{background:rgba(34,160,107,.14);color:#12724b}
    .as-alert--err{background:rgba(220,60,60,.12);color:#a32626}
    .as-alert--info{background:rgba(31,111,208,.1);color:#17519f}
    .as-alert ul{margin:0;padding-left:18px}
    .as-empty{text-align:center;color:#5b6a8f;padding:26px 0}
    .as-muted{color:#5b6a8f}

    /* filter pills (same idea as the citizen "My Complaints" pills) */
    .as-pills{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 6px}
    .as-pill-link{padding:6px 14px;border-radius:999px;font-size:.78rem;font-weight:600;text-decoration:none;
        background:rgba(255,255,255,.7);border:1px solid rgba(18,32,90,.1);color:#12205a;transition:.15s}
    .as-pill-link:hover{background:#fff;color:#12205a}
    .as-pill-link.is-active{background:linear-gradient(135deg,#3a8ef0,#1f6fd0);color:#fff;border-color:transparent}
    .as-pill-link small{opacity:.7;margin-left:4px;font-weight:600}

    /* online / offline switch */
    .as-switch{position:relative;width:46px;height:26px;border:0;border-radius:999px;background:rgba(18,32,90,.22);
        cursor:pointer;transition:.2s;padding:0;vertical-align:middle}
    .as-switch::after{content:"";position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;
        background:#fff;transition:.2s;box-shadow:0 1px 3px rgba(0,0,0,.25)}
    .as-switch.is-on{background:#22a06b}
    .as-switch.is-on::after{left:23px}
    .as-switch:focus-visible{outline:3px solid rgba(31,111,208,.35);outline-offset:2px}

    /* summary cards */
    .as-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:20px}
    .as-stat{background:rgba(255,255,255,.62);border:1px solid rgba(255,255,255,.85);border-radius:24px;padding:16px 20px;
        box-shadow:0 10px 30px rgba(30,50,120,.08)}
    .as-stat p{margin:0;font-size:.74rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#5b6a8f}
    .as-stat strong{display:block;margin-top:4px;font-size:1.8rem;color:#12205a}

    /* complaint detail */
    .as-detail{display:grid;grid-template-columns:minmax(0,2fr) minmax(260px,1fr);gap:20px;align-items:start}
    @media (max-width:991px){.as-detail{grid-template-columns:1fr}}
    .as-ticket{font-size:.72rem;letter-spacing:.08em;color:#5b6a8f;font-weight:600}
    .as-title{margin:2px 0 10px;font-size:1.15rem;color:#12205a;font-weight:700}
    .as-meta{display:grid;grid-template-columns:1fr 1fr;gap:14px 18px;background:rgba(255,255,255,.55);border-radius:20px;padding:16px 18px;margin:14px 0}
    .as-meta small{display:block;font-size:.68rem;letter-spacing:.06em;text-transform:uppercase;color:#5b6a8f}
    .as-meta b{color:#12205a;font-size:.9rem;font-weight:600}
    .as-steps{display:flex;justify-content:space-between;position:relative;margin:24px 0 6px}
    .as-steps::before{content:"";position:absolute;top:13px;left:10%;right:10%;height:2px;background:#cfe0f5}
    .as-step{flex:1;text-align:center;position:relative;font-size:.72rem;color:#5b6a8f}
    .as-step i{display:flex;margin:0 auto 8px;width:28px;height:28px;border-radius:50%;align-items:center;justify-content:center;
        background:#fff;border:2px solid #cfe0f5;font-style:normal;font-weight:700;font-size:.74rem;position:relative;z-index:1}
    .as-step.is-done i{background:#1f6fd0;border-color:#1f6fd0;color:#fff}
    .as-step.is-current i{border-color:#1f6fd0;color:#1f6fd0;box-shadow:0 0 0 4px rgba(31,111,208,.18)}
    .as-step.is-current{color:#12205a;font-weight:700}
    .as-list{list-style:none;margin:0;padding:0;display:grid;gap:10px}
    .as-list li{background:rgba(255,255,255,.55);border-radius:16px;padding:10px 14px;font-size:.86rem;color:#12205a}
    .as-list small{display:block;color:#5b6a8f}
</style>

@foreach (['ok' => 'as-alert--ok', 'fail' => 'as-alert--err'] as $key => $cls)
    @if (session($key))
        <div class="as-alert {{ $cls }}" role="status">{{ session($key) }}</div>
    @endif
@endforeach

@php
    $bagMessages = collect(['default', 'store', 'update'])
        ->flatMap(fn ($bag) => $errors->hasBag($bag) ? $errors->getBag($bag)->all() : [])
        ->all();
@endphp
@if (count($bagMessages))
    <div class="as-alert as-alert--err">
        <ul>@foreach ($bagMessages as $message)<li>{{ $message }}</li>@endforeach</ul>
    </div>
@endif
