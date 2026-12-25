<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DentraRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacAndOnboardingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DentraRbacSeeder::class);
    }

    public function test_unverified_user_cannot_access_dashboard_and_headers_are_present(): void
    {
        $unverified = User::factory()->unverified()->create();

        $response = $this->actingAs($unverified)->get(route('dashboard'));
        $response->assertRedirect(route('verification.notice'));
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_multi_clinic_switcher_switches_active_tenant_and_blocks_unauthorized_tenant(): void
    {
        $ownerRole = Role::where('slug', 'owner')->firstOrFail();

        $clinicOne = Tenant::create([
            'name' => 'Clinic One',
            'slug' => 'clinic-one',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'status' => 'active',
        ]);
        $clinicTwo = Tenant::create([
            'name' => 'Clinic Two',
            'slug' => 'clinic-two',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'status' => 'active',
        ]);
        $clinicThree = Tenant::create([
            'name' => 'Clinic Three',
            'slug' => 'clinic-three',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'status' => 'active',
        ]);

        $user = User::factory()->create();
        $user->tenants()->attach($clinicOne->id, ['role_id' => $ownerRole->id, 'is_active' => true]);
        $user->tenants()->attach($clinicTwo->id, ['role_id' => $ownerRole->id, 'is_active' => true]);

        $this->actingAs($user)
            ->withSession(['active_tenant_id' => $clinicOne->id])
            ->post(route('clinic.switch'), ['tenant_id' => $clinicTwo->id])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('active_tenant_id', $clinicTwo->id);

        $this->actingAs($user)
            ->withSession(['active_tenant_id' => $clinicTwo->id])
            ->post(route('clinic.switch'), ['tenant_id' => $clinicThree->id])
            ->assertForbidden();
    }

    public function test_owner_can_manage_branches_and_staff_and_sole_owner_cannot_be_removed(): void
    {
        $ownerRole = Role::where('slug', 'owner')->firstOrFail();
        $dentistRole = Role::where('slug', 'dentist')->firstOrFail();

        $tenant = Tenant::create([
            'name' => 'Dentra Care',
            'slug' => 'dentra-care',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'status' => 'active',
        ]);

        $mainBranch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => 'Main Branch',
            'code' => 'MAIN-01',
            'timezone' => 'Asia/Jakarta',
            'is_main' => true,
            'status' => 'active',
        ]);

        $owner = User::factory()->create();
        $owner->tenants()->attach($tenant->id, ['role_id' => $ownerRole->id, 'is_active' => true]);
        $session = ['active_tenant_id' => $tenant->id];

        // Add second branch
        $this->actingAs($owner)
            ->withSession($session)
            ->post(route('clinic.branches.store'), [
                'name' => 'South Branch',
                'code' => 'STH-02',
                'status' => 'active',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect(route('clinic.branches.index'));

        $this->assertDatabaseHas('branches', [
            'tenant_id' => $tenant->id,
            'code' => 'STH-02',
            'is_main' => false,
        ]);

        // Cannot delete main branch while other branches exist
        $this->actingAs($owner)
            ->withSession($session)
            ->delete(route('clinic.branches.destroy', $mainBranch))
            ->assertSessionHasErrors('branch');

        // Add dentist staff member
        $this->actingAs($owner)
            ->withSession($session)
            ->post(route('clinic.staff.store'), [
                'email' => 'dentist@dentra.test',
                'role_id' => $dentistRole->id,
                'name' => 'drg. Raka',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('clinic.staff.index'));

        $dentist = User::where('email', 'dentist@dentra.test')->firstOrFail();

        // Dentist cannot manage staff or branches
        $this->actingAs($dentist)
            ->withSession($session)
            ->get(route('clinic.staff.index'))
            ->assertForbidden();

        // Sole owner cannot demote themselves
        $this->actingAs($owner)
            ->withSession($session)
            ->put(route('clinic.staff.update', $owner), [
                'role_id' => $dentistRole->id,
                'is_active' => true,
            ])
            ->assertSessionHasErrors('role_id');

        // Sole owner cannot delete their own account via profile
        $this->actingAs($owner)
            ->withSession($session)
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNotNull($owner->fresh());
    }
}
