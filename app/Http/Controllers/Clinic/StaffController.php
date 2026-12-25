<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    public function index(Request $request): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('staff.view', $tenant), 403);

        $members = DB::table('tenant_user')
            ->join('users', 'users.id', '=', 'tenant_user.user_id')
            ->join('roles', 'roles.id', '=', 'tenant_user.role_id')
            ->where('tenant_user.tenant_id', $tenant->id)
            ->select([
                'users.id',
                'users.name',
                'users.email',
                'users.email_verified_at',
                'roles.id as role_id',
                'roles.name as role_name',
                'roles.slug as role_slug',
                'tenant_user.is_active',
                'tenant_user.created_at as joined_at',
            ])
            ->orderByDesc('tenant_user.is_active')
            ->orderBy('users.name')
            ->get();

        return view('clinic.staff.index', [
            'tenant' => $tenant,
            'members' => $members,
        ]);
    }

    public function create(Request $request): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('staff.manage', $tenant), 403);

        return view('clinic.staff.create', [
            'tenant' => $tenant,
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('staff.manage', $tenant), 403);

        $assignableRoleIds = $this->assignableRoles()->pluck('id')->all();
        $email = strtolower(trim((string) $request->input('email', '')));
        $existingUser = $email !== '' ? User::query()->where('email', $email)->first() : null;

        $rules = [
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'role_id' => ['required', 'integer', Rule::in($assignableRoleIds)],
            'name' => [$existingUser ? 'nullable' : 'required', 'string', 'max:255'],
            'password' => [$existingUser ? 'nullable' : 'required', 'confirmed', Rules\Password::defaults()],
        ];

        $validated = $request->validate($rules);

        $alreadyMember = $existingUser && DB::table('tenant_user')
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $existingUser->id)
            ->exists();

        if ($alreadyMember) {
            return back()
                ->withInput()
                ->withErrors(['email' => 'This user is already a member of this clinic. Edit their role instead.']);
        }

        DB::transaction(function () use ($tenant, $validated, $existingUser) {
            $user = $existingUser;

            if (! $user) {
                $user = User::create([
                    'name' => trim($validated['name']),
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['password']),
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $user->tenants()->attach($tenant->id, [
                'role_id' => (int) $validated['role_id'],
                'is_active' => true,
            ]);
        });

        return redirect()
            ->route('clinic.staff.index')
            ->with(
                'success',
                $existingUser
                    ? "Added {$existingUser->name} to {$tenant->name}."
                    : "Staff account for {$validated['name']} created and assigned."
            );
    }

    public function edit(Request $request, User $staff): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('staff.manage', $tenant), 403);

        $membership = DB::table('tenant_user')
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $staff->id)
            ->first();

        abort_unless($membership !== null, 404);

        return view('clinic.staff.edit', [
            'tenant' => $tenant,
            'staff' => $staff,
            'membership' => $membership,
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('staff.manage', $tenant), 403);

        $membership = DB::table('tenant_user')
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $staff->id)
            ->first();

        abort_unless($membership !== null, 404);

        $assignableRoleIds = $this->assignableRoles()->pluck('id')->all();

        $validated = $request->validate([
            'role_id' => ['required', 'integer', Rule::in($assignableRoleIds)],
            'is_active' => ['required', 'boolean'],
        ]);

        $ownerRoleId = Role::query()->where('slug', 'owner')->value('id');
        $wasActiveOwner = $ownerRoleId
            && (int) $membership->role_id === (int) $ownerRoleId
            && (bool) $membership->is_active;

        $remainsActiveOwner = $ownerRoleId
            && (int) $validated['role_id'] === (int) $ownerRoleId
            && (bool) $validated['is_active'];

        if ($wasActiveOwner && ! $remainsActiveOwner) {
            $otherActiveOwners = DB::table('tenant_user')
                ->where('tenant_id', $tenant->id)
                ->where('role_id', $ownerRoleId)
                ->where('is_active', true)
                ->where('user_id', '!=', $staff->id)
                ->count();

            if ($otherActiveOwners === 0) {
                return back()
                    ->withInput()
                    ->withErrors(['role_id' => 'Each clinic must keep at least one active Owner.']);
            }
        }

        DB::table('tenant_user')
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $staff->id)
            ->update([
                'role_id' => (int) $validated['role_id'],
                'is_active' => (bool) $validated['is_active'],
                'updated_at' => now(),
            ]);

        $staff->flushAccessCache();

        return redirect()
            ->route('clinic.staff.index')
            ->with('success', "Updated access for {$staff->name}.");
    }

    protected function assignableRoles()
    {
        return Role::query()
            ->where('slug', '!=', 'super_admin')
            ->orderBy('id')
            ->get();
    }
}
