@extends('layouts.app')

@section('eyebrow', 'Notifications')
@section('title', 'All notifications')

@section('content')
<div class="page-head">
    <div class="page-head__text">
        <h1>All notifications</h1>
        <p class="page-head__lede">Updates about your groups, proposals and reviews.</p>
    </div>
</div>

<div class="card">
    <header class="card__header">
        <h2 class="card__title">Notifications</h2>
        @if (auth()->user()->unreadNotifications->count() > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}" class="inline">
                @csrf
                <button type="submit" class="btn btn--secondary btn--sm">Mark all read</button>
            </form>
        @endif
    </header>

    <div class="card__body p-0">
        @if ($notifications->isNotEmpty())
            @foreach ($notifications as $notification)
                <article class="notification-item {{ ! $notification->read_at ? 'unread' : '' }}"
                    data-notification-id="{{ $notification->id }}">
                    <div class="notification-item__icon" aria-hidden="true">
                        @if (str_contains($notification->type, 'StatusChanged'))
                            <x-icon name="bell" />
                        @elseif (str_contains($notification->type, 'CommentPosted'))
                            <x-icon name="message-square" />
                        @elseif (str_contains($notification->type, 'Assigned'))
                            <x-icon name="user-plus" />
                        @elseif (str_contains($notification->type, 'RevisionRequested'))
                            <x-icon name="alert-triangle" />
                        @else
                            <x-icon name="bell" />
                        @endif
                    </div>
                    <div class="notification-item__content">
                        <div class="notification-item__header">
                            <h3 class="notification-item__title">{!! $notification->data['title'] !!}</h3>
                            @if (! $notification->read_at)
                                <span class="badge success badge--sm">New</span>
                            @endif
                        </div>
                        <p class="notification-item__body">{!! $notification->data['body'] !!}</p>
                        <div class="notification-item__meta">
                            <time class="text-muted text-sm">{{ $notification->created_at->diffForHumans() }}</time>
                            @if ($notification->data['url'] && ! $notification->read_at)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn btn--ghost btn--sm">View</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach

            <div class="p-4 border-t">
                {{ $notifications->links('pagination.thesishub') }}
            </div>
        @else
            <p class="text-muted p-8 text-center">No notifications.</p>
        @endif
    </div>
</div>
@endsection
