@extends('layouts.website')
@section('title', 'Notifications')
@section('content')
@php
    $iconFor = function ($key) {
        return match ($key) {
            'new_message'      => 'bi-chat-dots',
            'payment_success'  => 'bi-credit-card',
            'payment_failed'   => 'bi-credit-card-2-front',
            'subscription_*'   => 'bi-stars',
            'job_*', 'application_*' => 'bi-briefcase',
            'interview_*'      => 'bi-camera-video',
            'offer_*'          => 'bi-file-earmark-text',
            'alert_*', 'job_alert_*' => 'bi-bell',
            'system', 'announcement' => 'bi-megaphone',
            default            => 'bi-bell',
        };
    };
@endphp
<section class="page-hero">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h1 class="page-hero-title mb-1">Notifications</h1>
                <p class="page-hero-subtitle mb-0">{{ $notifications->total() }} total · {{ auth()->user()->unreadNotifications()->count() }} unread</p>
            </div>
            @if(auth()->user()->unreadNotifications()->count())
            <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-light btn-sm"><i class="bi bi-check2-all me-1"></i>Mark all read</button></form>
            @endif
        </div>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:760px">
        <div class="card">
            <div class="list-group list-group-flush">
                @forelse($notifications as $n)
                @php $key = $n->data['key'] ?? null; $unread = is_null($n->read_at); @endphp
                <div class="list-group-item {{ $unread ? 'bg-light' : '' }}">
                    <div class="d-flex gap-3 align-items-start">
                        <div class="notif-icon {{ $unread ? '' : 'opacity-50' }}"><i class="bi {{ $iconFor($key) }}"></i></div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-semibold {{ $unread ? '' : 'text-muted' }}">
                                    {{ $n->data['title'] ?? 'Notification' }}
                                    @if($unread)<span class="badge bg-primary ms-1" style="font-size:.65rem">New</span>@endif
                                </div>
                                <div class="text-muted xsmall text-nowrap">{{ $n->created_at->diffForHumans() }}</div>
                            </div>
                            @if(!empty($n->data['message']))<div class="text-muted small mt-1">{{ $n->data['message'] }}</div>@endif
                            <div class="d-flex gap-2 mt-2 flex-wrap">
                                @if(!empty($n->data['action_url']))
                                <a href="{{ $n->data['action_url'] }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-right me-1"></i>View</a>
                                @endif
                                @if($unread)
                                <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf<button class="btn btn-sm btn-link text-muted p-0 text-decoration-none"><i class="bi bi-check2 me-1"></i>Mark read</button></form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="empty-state py-5">
                    <i class="bi bi-bell-slash display-4 text-muted"></i>
                    <h5 class="mt-3">No notifications yet</h5>
                    <p class="text-muted">When there's activity on your account — applications, messages, payments — it'll show up here.</p>
                    <a href="{{ route('jobs.index') }}" class="btn btn-outline-primary">Browse jobs</a>
                </div>
                @endforelse
            </div>
        </div>
        @if($notifications->hasPages())
        <div class="mt-4 d-flex justify-content-center">{{ $notifications->links() }}</div>
        @endif
    </div>
</section>
@endsection
