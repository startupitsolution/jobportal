<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($qb) =>
                $qb->where('name', 'like', '%' . $request->q . '%')
                    ->orWhere('email', 'like', '%' . $request->q . '%')
                    ->orWhere('phone', 'like', '%' . $request->q . '%')))
            ->when($request->filled('type'), fn ($q) => $q->where('user_type', $request->type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('role'), fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $request->role)))
            ->withTrashed($request->boolean('trashed'))
            ->latest()->paginate(15)->withQueryString();

        $roles = Role::orderBy('display_name')->get();
        $typeCounts = User::selectRaw('user_type, COUNT(*) as aggregate')
            ->groupBy('user_type')->pluck('aggregate', 'user_type');

        return view('admin.users.index', compact('users', 'roles', 'typeCounts'));
    }

    public function create()
    {
        return view('admin.users.form', [
            'user' => new User(),
            'roles' => Role::orderBy('display_name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => ['required', Password::min(8)],
            'user_type' => ['required', Rule::in(['candidate', 'employer', 'admin'])],
            'status' => ['required', Rule::in(['active', 'suspended', 'banned'])],
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']), 'user_type' => $data['user_type'],
            'status' => $data['status'], 'email_verified_at' => now(),
        ]);
        $user->roles()->sync($data['roles'] ?? []);

        $this->audit('user.create', $user);
        return redirect()->route('admin.users.show', $user)->with('success', 'User created.');
    }

    public function show(User $user)
    {
        $user->load(['roles', 'candidateProfile', 'employerProfile.company', 'loginHistories' => fn ($q) => $q->latest()->take(10)]);
        $stats = [
            'applications' => $user->applications()->count(),
            'jobs_posted' => $user->employerProfile?->company?->jobs()->count() ?? 0,
            'payments' => $user->payments()->where('status', 'paid')->sum('amount'),
        ];
        return view('admin.users.show', compact('user', 'stats'));
    }

    public function edit(User $user)
    {
        return view('admin.users.form', [
            'user' => $user->load('roles'),
            'roles' => Role::orderBy('display_name')->get(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'phone' => 'nullable|string|max:20',
            'user_type' => ['required', Rule::in(['candidate', 'employer', 'admin'])],
            'status' => ['required', Rule::in(['active', 'suspended', 'banned', 'deleted'])],
            'password' => ['nullable', Password::min(8)],
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
        ]);

        $user->update([
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
            'user_type' => $data['user_type'], 'status' => $data['status'],
            ...(filled($data['password'] ?? null) ? ['password' => Hash::make($data['password'])] : []),
        ]);
        $user->roles()->sync($data['roles'] ?? []);

        $this->audit('user.update', $user);
        return redirect()->route('admin.users.show', $user)->with('success', 'User updated.');
    }

    public function updateStatus(Request $request, User $user)
    {
        $request->validate(['status' => ['required', Rule::in(['active', 'suspended', 'banned', 'deleted'])]]);
        abort_if($user->id === auth()->id(), 422, 'Cannot change your own status.');

        $user->update(['status' => $request->status]);
        $this->audit('user.status', $user, ['status' => $request->status]);
        return back()->with('success', 'User status updated to ' . $request->status . '.');
    }

    public function assignRoles(Request $request, User $user)
    {
        $request->validate(['roles' => 'array', 'roles.*' => 'exists:roles,id']);
        $user->roles()->sync($request->input('roles', []));
        $this->audit('user.roles', $user);
        return back()->with('success', 'Roles updated.');
    }

    public function suspend(User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'Cannot suspend yourself.');
        $user->update(['status' => 'suspended']);
        $this->audit('user.suspend', $user);
        return back()->with('success', 'User suspended.');
    }

    public function destroy(User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'Cannot delete yourself.');
        abort_if($user->hasRole('super-admin') && !auth()->user()->hasRole('super-admin'), 403);
        $user->delete();
        $this->audit('user.delete', $user);
        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }

    public function bulkAction(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:users,id',
            'action' => ['required', Rule::in(['suspend', 'activate', 'ban', 'delete'])],
        ]);

        $users = User::whereIn('id', $data['ids'])->where('id', '!=', auth()->id())->get();
        $count = 0;
        foreach ($users as $u) {
            match ($data['action']) {
                'suspend' => $u->update(['status' => 'suspended']),
                'activate' => $u->update(['status' => 'active']),
                'ban' => $u->update(['status' => 'banned']),
                'delete' => $u->delete(),
            };
            $count++;
        }

        return back()->with('success', "{$count} users updated.");
    }

    public function employers(Request $request)
    {
        $employers = User::where('user_type', 'employer')
            ->with('employerProfile.company')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%')
                ->orWhere('email', 'like', '%' . $request->q . '%'))
            ->when($request->filled('verification'), fn ($q) => $q->whereHas('employerProfile.company',
                fn ($c) => $c->where('verification_status', $request->verification)))
            ->latest()->paginate(15)->withQueryString();

        $verificationCounts = \App\Models\Company::selectRaw('verification_status, COUNT(*) as aggregate')
            ->groupBy('verification_status')->pluck('aggregate', 'verification_status');
        $totalEmployers = User::where('user_type', 'employer')->count();

        return view('admin.users.employers', compact('employers', 'verificationCounts', 'totalEmployers'));
    }

    public function showEmployer(User $user)
    {
        abort_unless($user->user_type === 'employer', 404);
        $user->load('employerProfile.company.documents', 'employerProfile.company.verification', 'employerProfile.company.jobs');
        return view('admin.users.employer-show', compact('user'));
    }

    public function export(Request $request)
    {
        $users = User::with('roles')->get();
        $csv = "Name,Email,Phone,Type,Status,Registered\n";
        foreach ($users as $u) {
            $csv .= implode(',', [
                '"' . str_replace('"', '""', $u->name) . '"',
                $u->email, $u->phone ?? '', $u->user_type, $u->status,
                $u->created_at->toDateString(),
            ]) . "\n";
        }
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="users-' . now()->format('Ymd') . '.csv"',
        ]);
    }

    private function audit(string $action, $subject, array $data = []): void
    {
        \App\Models\AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'auditable_type' => get_class($subject),
            'auditable_id' => $subject->id,
            'metadata' => json_encode($data),
            'ip_address' => request()->ip(),
        ]);
    }
}
