<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\AdminDisplay;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = strtolower($request->string('q')->toString());
        $role = $request->string('role')->toString();
        $status = $request->string('status')->toString();

        $users = User::query()
            ->with('business')
            ->whereNotNull('business_id')
            ->when($q, fn ($query) => $query->where(function ($inner) use ($q) {
                $inner->whereRaw('LOWER(name) like ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(email) like ?', ["%{$q}%"])
                    ->orWhereHas('business', fn ($b) => $b->whereRaw('LOWER(name) like ?', ["%{$q}%"]));
            }))
            ->when($role && $role !== 'all', function ($query) use ($role) {
                $map = ['Business Owner' => 'owner', 'Accounting Staff' => 'staff'];
                $query->where('role', $map[$role] ?? $role);
            })
            ->when($status && $status !== 'all', function ($query) use ($status) {
                $query->where('status', strtolower($status));
            })
            ->orderBy('name')
            ->get();

        return view('superadmin.users.index', [
            'activeView' => 'adminUsers',
            'pageTitle' => 'User Management',
            'users' => $users,
            'filters' => [
                'q' => $request->get('q'),
                'role' => $role ?: 'all',
                'status' => $status ?: 'all',
            ],
        ]);
    }

    public function toggleStatus(User $user, AuditLogService $audit)
    {
        abort_if(! $user->business_id, 404);
        $user->status = $user->status === 'active' ? 'disabled' : 'active';
        $user->save();

        $audit->log(
            'User Management',
            'Set user '.$user->name.' status to '.ucfirst($user->status),
            auth('superadmin')->user(),
            $user->business_id,
            'Super Admin',
        );

        return back()->with('status', "{$user->name} is now ".ucfirst($user->status).'.');
    }

    public function cycleRole(User $user, AuditLogService $audit)
    {
        abort_if(! $user->business_id, 404);
        $user->role = $user->role === 'owner' ? 'staff' : 'owner';
        $user->permissions_summary = $user->role === 'owner'
            ? 'Full Ledger, Reconciliation, Settings'
            : 'Invoices, Payments, Reconciliation';
        $user->save();

        $roleLabel = AdminDisplay::userRoleLabel($user->role);
        $audit->log(
            'User Management',
            "Updated role for {$user->name} to {$roleLabel}",
            auth('superadmin')->user(),
            $user->business_id,
            'Super Admin',
        );

        return back()->with('status', "Role updated for {$user->name}.");
    }
}