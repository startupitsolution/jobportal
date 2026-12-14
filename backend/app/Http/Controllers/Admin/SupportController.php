<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MessageReport;
use App\Models\SupportTicket;
use App\Models\UserReport;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportController extends Controller
{
    public function tickets(Request $request)
    {
        $tickets = SupportTicket::with(['user', 'category', 'assignedTo'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->priority))
            ->latest()->paginate(15)->withQueryString();

        $counts = SupportTicket::selectRaw('status, COUNT(*) as cnt')->groupBy('status')->pluck('cnt', 'status');
        return view('admin.support.tickets', compact('tickets', 'counts'));
    }

    public function showTicket(SupportTicket $ticket)
    {
        $ticket->load(['user', 'category', 'messages.user', 'assignedTo']);
        return view('admin.support.ticket-show', compact('ticket'));
    }

    public function replyTicket(Request $request, SupportTicket $ticket)
    {
        $request->validate(['message' => 'required|string|max:5000']);

        $ticket->messages()->create([
            'user_id' => auth()->id(),
            'message' => $request->message,
            'is_internal' => false,
        ]);

        $ticket->update(['status' => 'in_progress', 'assigned_to' => $ticket->assigned_to ?? auth()->id()]);

        app(NotificationService::class)->send($ticket->user_id, 'support_reply', [
            'ticket_subject' => $ticket->subject,
            'ticket_number' => $ticket->ticket_number,
        ]);

        return back()->with('success', 'Reply sent.');
    }

    public function updateTicketStatus(Request $request, SupportTicket $ticket)
    {
        $request->validate(['status' => ['required', Rule::in(['open', 'in_progress', 'resolved', 'closed'])]]);
        $ticket->update([
            'status' => $request->status,
            'resolved_at' => $request->status === 'resolved' ? now() : null,
        ]);
        return back()->with('success', 'Ticket status updated.');
    }

    public function reportedUsers(Request $request)
    {
        $reports = UserReport::with(['reporter', 'reportedUser'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate(15);
        return view('admin.support.reported-users', compact('reports'));
    }

    public function resolveUserReport(Request $request, UserReport $report)
    {
        $request->validate([
            'action' => ['required', Rule::in(['dismiss', 'warn', 'suspend'])],
            'note' => 'nullable|string|max:500',
        ]);

        $statusMap = ['dismiss' => 'dismissed', 'warn' => 'reviewed', 'suspend' => 'action_taken'];
        $report->update([
            'status' => $statusMap[$request->action],
            'reviewed_by' => auth()->id(),
        ]);

        if ($request->action === 'suspend') {
            $report->reportedUser->update(['status' => 'suspended']);
        }

        return back()->with('success', 'Report resolved (' . $request->action . ').');
    }

    public function reportedMessages(Request $request)
    {
        $reports = MessageReport::with(['message.sender', 'reporter'])
            ->latest()->paginate(15);
        return view('admin.support.reported-messages', compact('reports'));
    }
}
