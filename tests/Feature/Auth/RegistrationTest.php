<?php

namespace Tests\Feature\Auth;

use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_and_provision_clinic_workspace(): void
    {
        $response = $this->post('/register', [
            'clinic_name' => 'Bright Smile Dental',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'name' => 'Test Owner',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $tenant = Tenant::query()->where('name', 'Bright Smile Dental')->first();
        $this->assertNotNull($tenant);
        $this->assertTrue(
            Branch::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_main', true)
                ->exists()
        );
    }
}
