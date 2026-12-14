<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\SupportCategory;
use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SupportController extends BaseApiController
{
    public function categories()
    {
        return $this->ok(SupportCategory::where('is_active', true)->get(['id', 'name', 'slug']));
    }

    public function tickets(Request $request)
    {
        $tickets = $request->user()->supportTickets()->with('category:id,name')->latest()->paginate(15);
        return $this->paginated($tickets);
    }

    public function storeTicket(Request $request)
    {
        $data = $request->validate([
            'support_category_id' => 'nullable|exists:support_categories,id',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:5000',
            'priority' => 'nullable|in:low,medium,high,urgent',
        ]);

        $ticket = $request->user()->supportTickets()->create([
            'support_category_id' => $data['support_category_id'] ?? null,
            'subject' => $data['subject'],
            'priority' => $data['priority'] ?? 'medium',
            'status' => 'open',
            'ticket_number' => 'TKT-' . now()->format('Ym') . '-' . strtoupper(Str::random(6)),
        ]);

        $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'message' => $data['message'],
            'is_staff' => false,
        ]);

        return $this->ok(['ticket' => $ticket->load('messages')], 'Ticket created.', 201);
    }

    public function ticketShow(Request $request, SupportTicket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        $ticket->load('messages.user:id,name,avatar', 'category');
        return $this->ok(['ticket' => $ticket]);
    }

    public function replyTicket(Request $request, SupportTicket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        $request->validate(['message' => 'required|string|max:5000']);

        $message = $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'message' => $request->message,
            'is_staff' => $request->user()->isAdmin(),
        ]);

        if ($ticket->status === 'resolved' || $ticket->status === 'closed') {
            $ticket->update(['status' => 'open']);
        }

        return $this->ok(['message' => $message], 'Reply sent.', 201);
    }

    public function closeTicket(Request $request, SupportTicket $ticket)
    {
        abort_unless($ticket->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
        $ticket->update(['status' => 'closed']);
        return $this->ok(['ticket' => $ticket->fresh()], 'Ticket closed.');
    }
}
