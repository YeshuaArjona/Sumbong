{{-- Carries every current URL filter into a form as hidden fields, except the ones listed in $except. --}}
@foreach (collect(request()->query())->except($except ?? []) as $key => $value)
    @if (is_scalar($value))
        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
    @endif
@endforeach