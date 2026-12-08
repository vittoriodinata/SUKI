@extends('layouts.app')
@section('title', 'Notifications | SUKI')
@section('content')
<section class="page-hero"><div class="container"><p class="eyebrow">Updates</p><h1>Notifications</h1><p>{{ $unreadCount }} unread</p></div></section>
<section class="section-pad-sm"><div class="container narrow-container">@forelse ($notifications as $notification)<article class="dashboard-row"><div><p>{{ $notification->message }}</p><small>{{ $notification->created_at->format('M d, Y H:i') }}</small></div>@if (!$notification->read_at)<form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf @method('PATCH')<button class="small-button">Mark read</button></form>@elseif($notification->link)<a class="small-button" href="{{ $notification->link }}">Open</a>@endif</article>@empty<div class="empty-panel">No notifications yet.</div>@endforelse{{ $notifications->links() }}</div></section>
@endsection
