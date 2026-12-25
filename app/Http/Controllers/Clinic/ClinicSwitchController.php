<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClinicSwitchController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tenant_id' => ['required', 'integer'],
        ]);

        $user = $request->user();

        $target = $user->activeTenants()
            ->where('tenants.id', (int) $validated['tenant_id'])
            ->first();

        abort_unless($target !== null, 403, 'You do not have active access to that clinic.');

        $request->session()->put('active_tenant_id', $target->id);
        $this->tenantContext->set($target);
        $user->flushAccessCache();

        return redirect()
            ->route('dashboard')
            ->with('success', "Switched active clinic to {$target->name}.");
    }
}
