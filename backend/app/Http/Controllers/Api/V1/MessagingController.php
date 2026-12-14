<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\BlockedUser;
use App\Models\Conversation;
use App\Models\DeviceToken;
use App\Models\Message;
use App\Models\MessageReport;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MessagingController extends BaseApiController
{
    public function conversations(Request $request)
    {
        $conversations = $request->user()->conversations()
            ->with(['members.user:id,name,avatar', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->paginate(20);

        return $this->paginated($conversations, fn ($c) => [
            'id' => $c->id,
            'type' => $c->type,
            'other' => $c->members->firstWhere('user_id', '!=', $request->user()->id)?->user?->only('id', 'name', 'avatar'),
            'last_message' => $c->latestMessage?->only('body', 'created_at', 'sender_id'),
            'unread' => $c->messages()->where('sender_id', '!=', $request->user()->id)
                ->where('created_at', '>', $c->members->firstWhere('user_id', $request->user()->id)?->last_read_at ?? '1970-01-01')
                ->count(),
        ]);
    }

    public function startConversation(Request $request)
    {
        $data = $request->validate(['user_id' => 'required|exists:users,id']);
        $me = $request->user();
        if ((int) $data['user_id'] === $me->id) return $this->fail('Cannot message yourself.', 422);

        $other = User::findOrFail($data['user_id']);
        if ($other->status !== 'active') return $this->fail('This user is not available.', 403);
        if ($this->areBlocked($me, $other)) return $this->fail('Messaging is unavailable for this user.', 403);

        $existing = Conversation::where('type', 'direct')
            ->whereHas('members', fn ($q) => $q->where('user_id', $me->id))
            ->whereHas('members', fn ($q) => $q->where('user_id', $data['user_id']))
            ->first();

        if ($existing) return $this->ok(['conversation' => ['id' => $existing->id]]);

        $conversation = Conversation::create(['type' => 'direct', 'created_by' => $me->id]);
        $conversation->members()->attach([
            $me->id => ['joined_at' => now()],
            $data['user_id'] => ['joined_at' => now()],
        ]);

        return $this->ok(['conversation' => ['id' => $conversation->id]], 'Conversation started.', 201);
    }

    public function messages(Request $request, Conversation $conversation)
    {
        abort_unless($this->isMember($conversation, $request), 403);

        $messages = $conversation->messages()
            ->with('sender:id,name,avatar', 'attachments')
            ->orderByDesc('created_at')
            ->paginate(30);

        return $this->paginated($messages, fn ($m) => [
            'id' => $m->id,
            'sender_id' => $m->sender_id,
            'body' => $m->body,
            'type' => $m->type,
            'attachments' => $m->attachments,
            'created_at' => $m->created_at?->toIso8601String(),
            'is_mine' => $m->sender_id === $request->user()->id,
        ]);
    }

    public function sendMessage(Request $request, Conversation $conversation)
    {
        abort_unless($this->isMember($conversation, $request), 403);

        $data = $request->validate([
            'body' => 'nullable|string|max:5000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,txt,zip|max:10240',
        ]);
        abort_unless(!empty($data['body']) || $request->hasFile('attachment'), 422, 'Empty message.');

        $otherMember = $conversation->members()->where('user_id', '!=', $request->user()->id)->first()?->user;
        if ($otherMember && $this->areBlocked($request->user(), $otherMember)) {
            return $this->fail('You can no longer message this user.', 403);
        }

        $message = $conversation->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $data['body'] ?? '',
            'type' => $request->hasFile('attachment') ? 'file' : 'text',
        ]);

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $message->attachments()->create([
                'file_path' => $file->store('messages/' . $conversation->id, 'private'),
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }

        $conversation->update(['last_message_at' => now()]);

        $other = $conversation->members()->where('user_id', '!=', $request->user()->id)->first()?->user;
        if ($other) {
            app(NotificationService::class)->send($other, 'new_message', [
                'sender_name' => $request->user()->name,
                'preview' => \Illuminate\Support\Str::limit($message->body ?: 'Attachment', 80),
            ]);
        }

        return $this->ok(['message' => $message->load('attachments')], 'Sent.', 201);
    }

    public function downloadAttachment(Request $request, Message $message, \App\Models\MessageAttachment $attachment)
    {
        abort_unless($attachment->message_id === $message->id, 404);
        abort_unless($this->isMember($message->conversation, $request), 403);
        abort_unless(Storage::disk('private')->exists($attachment->file_path), 404);

        return Storage::disk('private')->download($attachment->file_path, $attachment->file_name);
    }

    public function markRead(Request $request, Conversation $conversation)
    {
        abort_unless($this->isMember($conversation, $request), 403);
        $conversation->members()->updateExistingPivot($request->user()->id, ['last_read_at' => now()]);
        return $this->ok(null, 'Marked read.');
    }

    // ── Notifications ───────────────────────────────────────────────
    public function notifications(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(30);
        return $this->paginated($notifications, fn ($n) => [
            'id' => $n->id,
            'title' => $n->data['title'] ?? 'Notification',
            'message' => $n->data['message'] ?? '',
            'action_url' => $n->data['action_url'] ?? null,
            'read' => $n->read_at !== null,
            'created_at' => $n->created_at?->diffForHumans(),
        ]);
    }

    public function markNotificationRead(Request $request, string $id)
    {
        $request->user()->notifications()->where('id', $id)->firstOrFail()->markAsRead();
        return $this->ok(null, 'Marked read.');
    }

    public function markAllNotificationsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        return $this->ok(null, 'All marked read.');
    }

    // ── Device tokens ───────────────────────────────────────────────
    public function registerDeviceToken(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string|max:500',
            'platform' => 'required|in:android,ios,web',
            'device_name' => 'nullable|string|max:100',
        ]);

        DeviceToken::updateOrCreate(
            ['user_id' => $request->user()->id, 'token' => $data['token']],
            ['platform' => $data['platform'], 'device_name' => $data['device_name'] ?? null, 'is_active' => true, 'last_used_at' => now()]
        );

        return $this->ok(null, 'Device registered.');
    }

    public function removeDeviceToken(Request $request)
    {
        $request->validate(['token' => 'required|string']);
        $request->user()->deviceTokens()->where('token', $request->token)->update(['is_active' => false]);
        return $this->ok(null, 'Device removed.');
    }

    public function reportMessage(Request $request, Message $message)
    {
        $data = $request->validate([
            'reason' => 'required|in:spam,harassment,abuse,inappropriate,other',
            'details' => 'nullable|string|max:1000',
        ]);

        $isMember = $message->conversation->members()->where('user_id', $request->user()->id)->exists();
        abort_unless($isMember, 403);

        MessageReport::create([
            'message_id' => $message->id,
            'reporter_id' => $request->user()->id,
            'reason' => $data['reason'],
            'details' => $data['details'] ?? null,
            'status' => 'open',
        ]);

        return $this->ok(null, 'Report submitted.');
    }

    public function blockUser(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'You cannot block yourself.');
        BlockedUser::firstOrCreate(
            ['blocker_id' => $request->user()->id, 'blocked_id' => $user->id],
            ['reason' => $request->input('reason')]
        );
        return $this->ok(['blocked' => true], 'User blocked.');
    }

    public function unblockUser(Request $request, User $user)
    {
        BlockedUser::where('blocker_id', $request->user()->id)->where('blocked_id', $user->id)->delete();
        return $this->ok(['blocked' => false], 'User unblocked.');
    }

    public function blockStatus(Request $request, User $user)
    {
        return $this->ok(['blocked' => $this->areBlocked($request->user(), $user)]);
    }

    private function isMember(Conversation $conversation, Request $request): bool
    {
        return $conversation->members()->where('user_id', $request->user()->id)->exists();
    }

    private function areBlocked(User $a, User $b): bool
    {
        return BlockedUser::where(function ($q) use ($a, $b) {
            $q->where('blocker_id', $a->id)->where('blocked_id', $b->id)
              ->orWhere('blocker_id', $b->id)->where('blocked_id', $a->id);
        })->exists();
    }
}
