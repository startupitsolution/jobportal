<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

    public function index(Request $request)
    {
        // Sent notifications log (from notifications table)
        $notifications = \DB::table('notifications')
            ->latest('created_at')->paginate(20);
        return view('admin.notifications.index', compact('notifications'));
    }

    public function create()
    {
        $templates = NotificationTemplate::where('is_active', true)->get();
        return view('admin.notifications.create', compact('templates'));
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'message' => 'required|string|max:2000',
            'audience' => ['required', Rule::in(['all', 'candidates', 'employers', 'specific'])],
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'exists:users,id',
            'action_url' => 'nullable|string|max:500',
        ]);

        $query = match ($data['audience']) {
            'candidates' => User::where('user_type', 'candidate')->where('status', 'active'),
            'employers' => User::where('user_type', 'employer')->where('status', 'active'),
            'specific' => User::whereIn('id', $data['user_ids'] ?? []),
            default => User::where('status', 'active'),
        };

        $count = $this->notifications->sendToMany(
            $query->pluck('id'),
            'admin_broadcast',
            [
                'title' => $data['title'],
                'message' => $data['message'],
                'action_url' => $data['action_url'] ?? null,
            ]
        );

        return back()->with('success', "Notification sent to {$count} users.");
    }

    public function templates()
    {
        $templates = NotificationTemplate::orderBy('key')->get();
        return view('admin.notifications.templates', compact('templates'));
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'key' => 'required|string|max:80|unique:notification_templates,key',
            'name' => 'required|string|max:100',
            'channel' => 'required|in:email,push,sms,database',
            'subject' => 'nullable|string|max:200',
            'body' => 'required|string|max:5000',
        ]);
        NotificationTemplate::create($data + ['is_active' => true]);
        return back()->with('success', 'Template created.');
    }

    public function updateTemplate(Request $request, NotificationTemplate $template)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'subject' => 'nullable|string|max:200',
            'body' => 'required|string|max:5000',
            'is_active' => 'boolean',
        ]);
        $template->update($data);
        return back()->with('success', 'Template updated.');
    }
}
