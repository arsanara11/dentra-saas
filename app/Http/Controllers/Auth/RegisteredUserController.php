<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DentraRbacSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request with automatic clinic workspace provisioning.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'clinic_name' => ['required', 'string', 'max:150'],
            'timezone' => ['nullable', 'string', Rule::in([
                'Asia/Jakarta',
                'Asia/Makassar',
                'Asia/Jayapura',
                'Asia/Singapore',
                'Asia/Kuala_Lumpur',
                'UTC',
            ])],
            'currency' => ['nullable', 'string', Rule::in(['IDR', 'USD', 'SGD', 'MYR'])],
        ]);

        // Ensure baseline RBAC roles & permissions exist on fresh deployments.
        if (! Role::query()->where('slug', 'owner')->exists()) {
            (new DentraRbacSeeder())->run();
        }

        $ownerRole = Role::query()->where('slug', 'owner')->firstOrFail();

        [$user, $tenant] = DB::transaction(function () use ($validated, $ownerRole) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $timezone = $validated['timezone'] ?: 'Asia/Jakarta';
            $currency = $validated['currency'] ?: 'IDR';

            $tenant = Tenant::create([
                'name' => trim($validated['clinic_name']),
                'slug' => $this->generateUniqueSlug($validated['clinic_name']),
                'email' => $validated['email'],
                'timezone' => $timezone,
                'currency' => $currency,
                'status' => 'active',
            ]);

            Branch::create([
                'tenant_id' => $tenant->id,
                'name' => trim($validated['clinic_name']) . ' - Main',
                'code' => 'MAIN-01',
                'email' => $validated['email'],
                'timezone' => $timezone,
                'is_main' => true,
                'status' => 'active',
            ]);

            $user->tenants()->attach($tenant->id, [
                'role_id' => $ownerRole->id,
                'is_active' => true,
            ]);

            return [$user, $tenant];
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->put('active_tenant_id', $tenant->id);

        return redirect(route('dashboard', absolute: false));
    }

    protected function generateUniqueSlug(string $clinicName): string
    {
        $base = Str::slug($clinicName) ?: 'dental-clinic';
        $slug = $base;
        $counter = 2;

        while (Tenant::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
