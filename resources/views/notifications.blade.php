@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
    <div class="card notif-page">
        <div class="page-head">
            <div><h1>Notifications</h1><p class="muted">All your alerts and messages.</p></div>
            <form method="POST" action="{{ route('notifications.readall') }}">@csrf<button class="btn-pill" type="submit"><i class="bi bi-check2-all"></i> Mark all as read</button></form>
        </div>
        <div class="tabs">
            <a class="tab {{ $filter === 'all' ? 'active' : '' }}" href="{{ route('notifications') }}">All</a>
            <a class="tab {{ $filter === 'unread' ? 'active' : '' }}" href="{{ route('notifications', ['filter' => 'unread']) }}">Unread ({{ $unread }})</a>
        </div>
        @forelse ($items as $n)
            @include('partials.notif-row', ['n' => $n])
        @empty
            <div class="empty">{{ $filter === 'unread' ? 'You are all caught up.' : 'You have no notifications yet.' }}</div>
        @endforelse
        {{ $items->links('pagination.fresh') }}
    </div>
@endsection
