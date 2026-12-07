<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit;
use App\Support\Permissions;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index()
    {
        return view('admin.staff', [
            'team' => User::whereIn('role', ['super_admin', 'admin', 'staff'])->orderByRaw("CASE role WHEN 'super_admin' THEN 0 WHEN 'admin' THEN 1 ELSE 2 END")->orderBy('name')->get(),
            'groups' => Permissions::grouped(),
        ]);
    }

    private function perms(Request $r, string $role): ?array
    {
        if ($role !== 'staff') {
            return null; // admins can open everything
        }

        return array_values(array_intersect(array_keys(Permissions::ALL), (array) $r->input('permissions', [])));
    }

    public function store(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'role' => 'required|in:staff,admin', 'permissions' => 'nullable|array']);
        $user = User::where('email', $d['email'])->first();
        if (! $user) {
            return back()->withErrors(['email' => 'No account with this email. Ask them to register first.'])->withInput();
        }
        if ($user->role === 'super_admin' || $user->id === $r->user()->id) {
            return back()->withErrors(['email' => 'This account cannot be changed here.']);
        }
        $user->role = $d['role'];
        $user->permissions = $this->perms($r, $d['role']);
        $user->save();
        Audit::log('staff.grant', 'user', $user->id, ['role' => $user->role, 'permissions' => $user->permissions]);

        return back()->with('status', $user->name.' now has '.$d['role'].' access.');
    }

    public function update(Request $r, User $user)
    {
        $d = $r->validate(['role' => 'required|in:staff,admin', 'status' => 'required|in:active,suspended', 'permissions' => 'nullable|array']);
        abort_if($user->role === 'super_admin' || $user->id === $r->user()->id, 403);
        $user->role = $d['role'];
        $user->status = $d['status'];
        $user->permissions = $this->perms($r, $d['role']);
        $user->save();
        Audit::log('staff.update', 'user', $user->id, ['role' => $d['role'], 'status' => $d['status'], 'permissions' => $user->permissions]);

        return back()->with('status', 'Access updated for '.$user->name.'.');
    }

    public function destroy(Request $r, User $user)
    {
        abort_if($user->role === 'super_admin' || $user->id === $r->user()->id, 403);
        $user->role = 'client';
        $user->permissions = null;
        $user->save();
        Audit::log('staff.revoke', 'user', $user->id);

        return back()->with('status', 'Team access removed. The account is a normal client again.');
    }
}
