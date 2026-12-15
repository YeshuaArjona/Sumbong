@extends('layouts.admin')

@section('title', 'Users')
@section('subtitle', 'View and manage the residents registered in SUMBONG.')

@section('content')
    @php
        $routeHas = fn ($name) => \Illuminate\Support\Facades\Route::has($name);
        $filtered = $term !== '' || $status !== null || $sort === 'oldest';
    @endphp

    {{-- Summary: one card only --}}
    <section class="gl-card adm-summary" style="--c: #1b5ab0">
        <div>
            <p class="adm-summary__label">Total Registered Users</p>
            <p class="adm-summary__value">{{ number_format($totalUsers) }}</p>
            <p class="adm-summary__note">Residents with an account</p>
        </div>
        <span class="gl-icon"><x-icon name="users" :size="24" /></span>
    </section>

    <div class="gl-bottom adm-one">
        <section class="gl-card">
            <div class="gl-head">
                <h3>Registered Users</h3>
                <p>{{ number_format($users->total()) }} {{ $users->total() === 1 ? 'resident' : 'residents' }}{{ $filtered ? ' match your filters' : '' }}</p>
            </div>

            {{-- Search + status filter + date sort (they all travel together in the URL) --}}
            <form method="GET" action="{{ route('admin.users.index') }}" class="toolbar adm-toolbar">
                <label class="toolbar__search">
                    <x-icon name="search" :size="18" />
                    <input type="search" name="q" value="{{ $term }}" placeholder="Search by name or email address">
                </label>

                <select name="status" class="picker" aria-label="Filter by account status" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    @foreach (['Active', 'Suspended'] as $s)
                        <option value="{{ $s }}" {{ $status === $s ? 'selected' : '' }}>{{ $s }}</option>
                    @endforeach
                </select>

                <select name="sort" class="picker" aria-label="Sort by date registered" onchange="this.form.submit()">
                    <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Newest to Oldest (Descending)</option>
                    <option value="oldest" {{ $sort === 'oldest' ? 'selected' : '' }}>Oldest to Newest (Ascending)</option>
                </select>

                <button type="submit" class="btn btn--primary">Search</button>

                @if ($filtered)
                    <a class="btn btn--ghost" href="{{ route('admin.users.index') }}">Clear</a>
                @endif
            </form>

            @if ($users->isEmpty())
                <div class="empty">
                    <x-icon name="users" :size="36" />
                    <h3>No users found</h3>
                    <p>{{ $filtered ? 'Try a different search or filter.' : 'No residents have registered yet.' }}</p>
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>User ID</th><th>Full Name</th><th>Email Address</th>
                                <th>Contact Number</th><th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $u)
                                @php
                                    $showUrl = $routeHas('admin.users.show') ? route('admin.users.show', $u->userID) : null;
                                    $editUrl = $routeHas('admin.users.edit') ? route('admin.users.edit', $u->userID) : null;
                                @endphp
                                <tr>
                                    <td><b>{{ $u->userID }}</b></td>
                                    <td>
                                        <div class="adm-person">
                                            <span class="avatar avatar--sm">{{ $u->initials() }}</span>
                                            <div>
                                                <strong>{{ $u->name }}</strong>
                                                @if ($u->isSuspended())
                                                    <span class="badge badge--suspended">Suspended</span>
                                                @endif
                                                <small>Registered {{ $u->date_registered ? $u->date_registered->format('M j, Y') : '-' }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $u->email }}</td>
                                    <td>{{ $u->contactNo }}</td>
                                    <td>
                                        <div class="adm-actions">
                                            @if ($showUrl)
                                                <a class="link-btn" href="{{ $showUrl }}">View Details</a>
                                            @else
                                                <span class="link-btn is-soon" title="Available soon">View Details</span>
                                            @endif

                                            @if ($editUrl)
                                                <a class="link-btn" href="{{ $editUrl }}">Edit User</a>
                                            @else
                                                <span class="link-btn is-soon" title="Available soon">Edit User</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="adm-count">Showing {{ $users->firstItem() }}&ndash;{{ $users->lastItem() }} of {{ number_format($users->total()) }} users</p>

                {{ $users->links('pagination.simple') }}
            @endif
        </section>
    </div>
@endsection