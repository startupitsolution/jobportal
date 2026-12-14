@extends('layouts.website')
@section('title', 'Messages')
@section('content')
@php
    $me = auth()->user();
    $convoLabel = function ($c) use ($me) {
        if ($c->subject) return $c->subject;
        $others = $c->members->where('id', '!=', $me->id);
        if ($others->count() > 1) return $others->count() . ' participants';
        return $others->first()?->name ?? 'Conversation';
    };
@endphp
<section class="section">
<div class="container">
    <div class="chat-container card">
        <div class="row g-0">
            {{-- Conversation list --}}
            <div class="col-md-4 chat-sidebar">
                <div class="chat-sidebar-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">Messages</h6>
                    <span class="badge bg-primary-subtle text-primary">{{ $conversations->count() }}</span>
                </div>
                <div class="p-2 border-bottom">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="search" id="chatSearch" class="form-control" placeholder="Search conversations…" aria-label="Search conversations">
                    </div>
                </div>
                <div class="chat-list" id="chatList">
                    @forelse($conversations as $c)
                    @php
                        $other = $c->members->first(fn($m) => $m->id !== $me->id);
                        $unread = $c->unreadCountFor($me);
                    @endphp
                    <a href="{{ route('messages.show', $c) }}" class="chat-item d-flex align-items-center gap-2 {{ $active && $active->id === $c->id ? 'active' : '' }}" data-chat-item data-name="{{ strtolower($convoLabel($c) . ' ' . ($other?->name ?? '')) }}">
                        <div class="chat-avatar position-relative">
                            @if($other?->avatar)<img src="{{ asset('storage/'.$other->avatar) }}" alt="{{ $other->name }}">@else{{ strtoupper(substr($other?->name ?? $convoLabel($c), 0, 1)) }}@endif
                            @if($unread)<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unread > 9 ? '9+' : $unread }}</span>@endif
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="fw-semibold text-truncate">{{ $convoLabel($c) }}</div>
                                @if($c->last_message_at)<div class="text-muted xsmall text-nowrap ms-2">{{ $c->last_message_at->diffForHumans(null, true) }}</div>@endif
                            </div>
                            <div class="text-muted small text-truncate">
                                @if($c->latestMessage && $c->latestMessage->sender_id === $me->id)You: @endif
                                {{ $c->latestMessage?->body ?: ($c->latestMessage?->type === 'file' ? 'Sent an attachment' : 'No messages yet') }}
                            </div>
                        </div>
                    </a>
                    @empty
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-chat-dots display-5 d-block mb-2"></i>
                        No conversations yet.
                    </div>
                    @endforelse
                </div>
            </div>

            {{-- Chat area --}}
            <div class="col-md-8 chat-main">
                @if($active)
                @php $otherUser = $active->members->first(fn($m) => $m->id !== $me->id); @endphp
                <div class="chat-header">
                    <div class="chat-avatar sm">@if($otherUser?->avatar)<img src="{{ asset('storage/'.$otherUser->avatar) }}" alt="">@else{{ strtoupper(substr($otherUser?->name ?? '?', 0, 1)) }}@endif</div>
                    <div>
                        <div class="fw-semibold">{{ $active->subject ?: ($otherUser?->name ?? 'Conversation') }}</div>
                        <div class="text-muted xsmall">{{ $otherUser?->user_type === 'employer' ? 'Employer' : ($otherUser?->user_type === 'candidate' ? 'Candidate' : 'User') }}</div>
                    </div>
                </div>

                <div class="chat-messages" id="chatMessages">
                    @forelse($active->messages->sortBy('created_at') as $m)
                    <div class="chat-bubble-wrap {{ $m->sender_id === $me->id ? 'mine' : 'theirs' }}">
                        <div class="chat-bubble">
                            @if($m->type === 'file' && $m->body)<div class="fw-semibold small mb-1"><i class="bi bi-paperclip me-1"></i>{{ $m->body }}</div>@endif
                            {{ $m->type === 'file' && !$m->body ? '' : $m->body }}
                            @if($m->attachments->count())
                                <div class="mt-1">
                                    @foreach($m->attachments as $a)
                                    <span class="chat-attachment"><i class="bi bi-paperclip"></i>{{ $a->file_name }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <div class="chat-time">{{ $m->created_at->format('h:i A') }}</div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center text-muted py-5">No messages yet — say hello!</div>
                    @endforelse
                </div>

                <div class="chat-input-area">
                    <form method="POST" action="{{ route('messages.send', $active) }}" enctype="multipart/form-data" id="chatForm">
                        @csrf
                        <div class="d-flex gap-2 align-items-end">
                            <label class="btn btn-outline-secondary btn-icon mb-0" title="Attach a file">
                                <i class="bi bi-paperclip"></i>
                                <input type="file" name="attachment" class="d-none" id="chatAttachment">
                            </label>
                            <label for="chatInput" class="visually-hidden">Message</label>
                            <textarea name="body" class="form-control" rows="1" placeholder="Type a message..." id="chatInput" maxlength="5000"></textarea>
                            <button type="submit" class="btn btn-primary btn-icon" title="Send"><i class="bi bi-send"></i></button>
                        </div>
                    </form>
                </div>
                @else
                <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                    <div class="text-center">
                        <i class="bi bi-chat-dots display-4"></i>
                        <p class="mt-3 mb-2">Select a conversation to start chatting</p>
                        @if($conversations->isEmpty())
                        <p class="small">You can start a conversation from a candidate or company profile.</p>
                        @endif
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
</section>
@endsection

@push('scripts')
<script>
const chatBox = document.getElementById('chatMessages');
if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;

document.getElementById('chatInput')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); this.closest('form').submit(); }
});

// Client-side conversation filter
document.getElementById('chatSearch')?.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('[data-chat-item]').forEach(function (el) {
        el.style.display = !q || el.dataset.name.includes(q) ? '' : 'none';
    });
});
</script>
@endpush
