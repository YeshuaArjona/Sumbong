@extends('layouts.app')

@section('title', 'My Complaints')
@section('subtitle', 'Every complaint you have filed, with its current status.')

@section('actions')
    <a href="{{ route('complaints.create') }}" class="btn btn--primary"><x-icon name="file-plus" :size="18" /> File a complaint</a>
@endsection

@section('content')
    <section class="card">
        <form method="GET" action="{{ route('complaints.index') }}" class="toolbar">
            @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <label class="toolbar__search">
                <x-icon name="search" :size="18" />
                <input type="search" name="q" value="{{ $term }}" placeholder="Search by ID, description or location">
            </label>
            <button type="submit" class="btn btn--ghost">Search</button>
        </form>

        <div class="chips">
            <a class="chip {{ $status ? '' : 'is-active' }}" href="{{ route('complaints.index', array_filter(['q' => $term])) }}">All</a>
            @foreach ($statuses as $s)
                <a class="chip {{ $status === $s ? 'is-active' : '' }}" href="{{ route('complaints.index', array_filter(['status' => $s, 'q' => $term])) }}">{{ $s }}</a>
            @endforeach
        </div>

        @if ($complaints->count())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>ID</th><th>Category</th><th>Description</th><th>Location</th><th>Filed</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($complaints as $c)
                            <tr>
                                <td><a href="{{ route('complaints.show', $c->complaintID) }}">{{ $c->complaintID }}</a></td>
                                <td>{{ $c->category->category_Name ?? '-' }}</td>
                                <td>{{ str($c->description)->limit(50) }}</td>
                                <td>{{ $c->location }}</td>
                                <td>{{ $c->date_submit->format('M j, Y') }}</td>
                                <td><x-status-badge :status="$c->status" /></td>
                                <td>
    <a class="link-btn" href="{{ route('complaints.show', $c->complaintID) }}">View</a>
    @if ($c->status === 'Submitted')
        <form method="POST" action="{{ route('complaints.destroy', $c->complaintID) }}" style="display:inline"
              onsubmit="return confirm('Delete {{ $c->complaintID }}? This cannot be undone.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="link-btn" style="color:#dc2626">Delete</button>
        </form>
    @endif
</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $complaints->links('pagination.simple') }}
        @else
            <div class="empty">
                <x-icon name="list" :size="36" />
                <h3>No complaints found</h3>
                <p>{{ ($status || $term !== '') ? 'Try a different search or filter.' : 'You have not filed any complaint yet.' }}</p>
            </div>
        @endif
    </section>
@endsection
