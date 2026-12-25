<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        $ownerRoleId = Role::query()->where('slug', 'owner')->value('id');
        if ($ownerRoleId) {
            $ownedTenantIds = DB::table('tenant_user')
                ->join('tenants', 'tenants.id', '=', 'tenant_user.tenant_id')
                ->where('tenant_user.user_id', $user->id)
                ->where('tenant_user.role_id', $ownerRoleId)
                ->where('tenant_user.is_active', true)
                ->where('tenants.status', 'active')
                ->whereNull('tenants.deleted_at')
                ->pluck('tenant_user.tenant_id');

            foreach ($ownedTenantIds as $tenantId) {
                $otherOwners = DB::table('tenant_user')
                    ->where('tenant_id', $tenantId)
                    ->where('role_id', $ownerRoleId)
                    ->where('is_active', true)
                    ->where('user_id', '!=', $user->id)
                    ->count();

                if ($otherOwners === 0) {
                    return Redirect::route('profile.edit')->withErrors([
                        'password' => 'You are the sole active Owner of a clinic. Assign another Owner in Staff settings before deleting your account.',
                    ], 'userDeletion');
                }
            }
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
