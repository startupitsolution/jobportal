<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MessagingController extends Controller
{
    public function index()
    {
        $conversations = $this->conversations();
        return view('website.messages.index', [
            'conversations' => $conversations,
            'active' => $conversations->first(),
        ]);
    }

    public function show(Conversation $conversation)
    {
        abort_unless($this->isMember($conversation), 403);

        $conversation->members()->updateExistingPivot(auth()->id(), ['last_read_at' => now()]);

        return view('website.messages.index', [
            'conversations' => $this->conversations(),
            'active' => $conversation->load('messages.sender', 'members:id,name,avatar,user_type'),
        ]);
    }

    public function send(Request $request, Conversation $conversation)
    {
        abort_unless($this->isMember($conversation), 403);

        $data = $request->validate([
            'body' => 'nullable|string|max:5000',
            'attachment' => 'nullable|file|max:10240',
        ]);

        abort_unless($data['body'] || $request->hasFile('attachment'), 422, 'Message cannot be empty.');

        $message = $conversation->messages()->create([
            'sender_id' => auth()->id(),
            'body' => $data['body'] ?? '',
            'type' => $request->hasFile('attachment') ? 'file' : 'text',
        ]);

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $path = $file->store('messages/' . $conversation->id, 'private');
            $message->attachments()->create([
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }

        $conversation->update(['last_message_at' => now()]);

        // Notify other members (members() returns User models directly)
        $other = $conversation->members()
            ->where('conversation_members.user_id', '!=', auth()->id())
            ->first();
        if ($other) {
            app(\App\Services\NotificationService::class)->send($other, 'new_message', [
                'sender_name' => auth()->user()->name,
                'preview' => \Illuminate\Support\Str::limit($message->body ?: 'Attachment', 80),
                'action_url' => route('messages.show', $conversation),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $message->id,
                    'body' => $message->body,
                    'sender_id' => $message->sender_id,
                    'time' => $message->created_at->format('h:i A'),
                ],
            ]);
        }
        return back();
    }

    public function start(User $user)
    {
        $me = auth()->user();
        abort_if($user->id === $me->id, 422, 'Cannot message yourself.');

        // Find existing 1:1 conversation containing both users
        $existing = Conversation::whereHas('members', fn ($q) => $q->where('users.id', $me->id))
            ->whereHas('members', fn ($q) => $q->where('users.id', $user->id))
            ->withCount('members')
            ->get()
            ->first(fn ($c) => $c->members_count === 2);

        if ($existing) {
            return redirect()->route('messages.show', $existing);
        }

        $conversation = Conversation::create(['last_message_at' => now()]);
        $conversation->members()->attach([$me->id, $user->id]);

        return redirect()->route('messages.show', $conversation);
    }

    private function conversations()
    {
        return auth()->user()->conversations()
            ->with(['members:id,name,avatar,user_type', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->get();
    }

    private function isMember(Conversation $conversation): bool
    {
        return $conversation->members()->where('conversation_members.user_id', auth()->id())->exists();
    }
}
