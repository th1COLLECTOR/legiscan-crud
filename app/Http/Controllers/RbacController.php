<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RbacController extends Controller
{
    /**
     * Users & Roles (RBAC) management page (System Administrator only).
     */
    public function index(): View
    {
        $users = User::query()
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'secretariat' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        return view('records.rbac', [
            'users' => $users,
            'roleOptions' => User::ROLES,
            'permissionsMatrix' => RolePermission::matrix(),
        ]);
    }

    /**
     * Create a new user account with assigned RBAC role.
     */
    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_SECRETARIAT, User::ROLE_COUNCIL])],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        AuditLog::logEvent(
            'Created User',
            "Created account {$user->name} ({$user->email}) with role {$user->roleShortLabel()}."
        );

        return redirect()
            ->route('records.rbac')
            ->with('success', "User account {$user->name} created successfully.");
    }

    /**
     * Update an existing user's profile, password (optional), or role.
     */
    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_SECRETARIAT, User::ROLE_COUNCIL])],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($user->id === $request->user()?->id && $validated['role'] !== User::ROLE_ADMIN) {
            return redirect()
                ->route('records.rbac')
                ->with('error', 'You cannot remove your own System Administrator role while signed in.');
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        AuditLog::logEvent(
            'Updated User',
            "Updated user {$user->name} ({$user->email}) — Role: {$user->roleShortLabel()}."
        );

        return redirect()
            ->route('records.rbac')
            ->with('success', "Updated account for {$user->name}.");
    }

    /**
     * Activate or deactivate a user account.
     */
    public function toggleUserActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return redirect()
                ->route('records.rbac')
                ->with('error', 'You cannot deactivate your own active System Administrator account.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        $state = $user->is_active ? 'Activated' : 'Deactivated';

        AuditLog::logEvent(
            "{$state} User",
            "{$state} user account {$user->name} ({$user->email})."
        );

        return redirect()
            ->route('records.rbac')
            ->with('success', "{$user->name} has been ".strtolower($state).'.');
    }

    /**
     * Permanently delete a user account (excluding the active admin's own account).
     */
    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            return redirect()
                ->route('records.rbac')
                ->with('error', 'You cannot delete your own active System Administrator account.');
        }

        $name = $user->name;
        $email = $user->email;
        $user->delete();

        AuditLog::logEvent(
            'Deleted User',
            "Permanently deleted user account {$name} ({$email})."
        );

        return redirect()
            ->route('records.rbac')
            ->with('success', "Deleted user account for {$name}.");
    }

    /**
     * Save updated RBAC permissions matrix.
     */
    public function updatePermissions(Request $request): RedirectResponse
    {
        $submitted = $request->input('permissions', []);
        RolePermission::saveMatrix(is_array($submitted) ? $submitted : []);

        AuditLog::logEvent(
            'Updated RBAC Permissions',
            'System Administrator updated the role permissions matrix.'
        );

        return redirect()
            ->route('records.rbac')
            ->with('success', 'Role permissions matrix updated and applied across the system.');
    }

    /**
     * Restore default RBAC permissions matrix.
     */
    public function resetPermissions(): RedirectResponse
    {
        RolePermission::resetToDefaults();

        AuditLog::logEvent(
            'Reset RBAC Permissions',
            'System Administrator restored the default role permissions matrix.'
        );

        return redirect()
            ->route('records.rbac')
            ->with('success', 'Role permissions restored to system defaults.');
    }
}
