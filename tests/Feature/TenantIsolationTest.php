<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\DentalRecord;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Queue;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Database\Seeders\DentraRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DentraRbacSeeder::class);
    }

    private function createClinicWithOwner(string $name, string $slug, string $email): array
    {
        $ownerRole = Role::where('slug', 'owner')->firstOrFail();

        $tenant = Tenant::create([
            'name' => $name,
            'slug' => $slug,
            'email' => $email,
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'tenant_id' => $tenant->id,
            'name' => "{$name} Main",
            'code' => strtoupper(substr($slug, 0, 4)) . '-01',
            'timezone' => 'Asia/Jakarta',
            'is_main' => true,
            'status' => 'active',
        ]);

        $user = User::factory()->create(['email' => $email]);
        $user->tenants()->attach($tenant->id, [
            'role_id' => $ownerRole->id,
            'is_active' => true,
        ]);

        return [$tenant, $branch, $user];
    }

    public function test_global_tenant_scope_isolates_queries_automatically(): void
    {
        [$tenantA] = $this->createClinicWithOwner('Clinic Alpha', 'clinic-alpha', 'a@clinic.test');
        [$tenantB] = $this->createClinicWithOwner('Clinic Beta', 'clinic-beta', 'b@clinic.test');

        Patient::create([
            'tenant_id' => $tenantA->id,
            'patient_number' => 'PAT-000001',
            'first_name' => 'Alpha',
            'last_name' => 'Patient',
            'status' => 'active',
        ]);

        Patient::create([
            'tenant_id' => $tenantB->id,
            'patient_number' => 'PAT-000001',
            'first_name' => 'Beta',
            'last_name' => 'Patient',
            'status' => 'active',
        ]);

        app(TenantContext::class)->set($tenantA);

        $scopedPatients = Patient::all();
        $this->assertCount(1, $scopedPatients);
        $this->assertSame('Alpha', $scopedPatients->first()->first_name);

        app(TenantContext::class)->clear();
    }

    public function test_user_cannot_access_another_tenants_records_via_http(): void
    {
        [$tenantA, $branchA, $ownerA] = $this->createClinicWithOwner('Clinic Alpha', 'clinic-alpha', 'alpha@clinic.test');
        [$tenantB, $branchB, $ownerB] = $this->createClinicWithOwner('Clinic Beta', 'clinic-beta', 'beta@clinic.test');

        $patientB = Patient::create([
            'tenant_id' => $tenantB->id,
            'patient_number' => 'PAT-000001',
            'first_name' => 'Secret',
            'last_name' => 'PatientB',
            'status' => 'active',
        ]);

        $doctorB = Doctor::create([
            'tenant_id' => $tenantB->id,
            'branch_id' => $branchB->id,
            'doctor_code' => 'DOC-B01',
            'name' => 'drg. Beta',
            'status' => 'active',
        ]);

        $serviceB = Service::create([
            'tenant_id' => $tenantB->id,
            'code' => 'SRV-B01',
            'name' => 'Beta Scaling',
            'category' => 'Preventive',
            'duration_minutes' => 30,
            'price' => 250000,
            'status' => Service::STATUS_ACTIVE,
        ]);

        $appointmentB = Appointment::create([
            'tenant_id' => $tenantB->id,
            'branch_id' => $branchB->id,
            'patient_id' => $patientB->id,
            'doctor_id' => $doctorB->id,
            'service_id' => $serviceB->id,
            'appointment_number' => 'APT-B-001',
            'appointment_date' => now()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => Appointment::STATUS_SCHEDULED,
            'created_by' => $ownerB->id,
        ]);

        $queueB = Queue::create([
            'tenant_id' => $tenantB->id,
            'branch_id' => $branchB->id,
            'doctor_id' => $doctorB->id,
            'patient_id' => $patientB->id,
            'queue_date' => now()->toDateString(),
            'prefix' => 'A',
            'queue_number' => 1,
            'priority' => Queue::PRIORITY_NORMAL,
            'status' => Queue::STATUS_WAITING,
            'created_by' => $ownerB->id,
            'updated_by' => $ownerB->id,
        ]);

        $recordB = DentalRecord::create([
            'tenant_id' => $tenantB->id,
            'patient_id' => $patientB->id,
            'doctor_id' => $doctorB->id,
            'examined_at' => now(),
            'status' => DentalRecord::STATUS_COMPLETED,
            'diagnosis' => 'Confidential diagnosis',
            'created_by' => $ownerB->id,
        ]);

        $invoiceB = Invoice::create([
            'tenant_id' => $tenantB->id,
            'branch_id' => $branchB->id,
            'patient_id' => $patientB->id,
            'invoice_number' => 'INV-20261225-0001',
            'issued_at' => now()->toDateString(),
            'status' => Invoice::STATUS_UNPAID,
            'subtotal' => 250000,
            'discount' => 0,
            'total_amount' => 250000,
            'paid_amount' => 0,
            'created_by' => $ownerB->id,
        ]);

        $session = ['active_tenant_id' => $tenantA->id];

        $this->actingAs($ownerA)->withSession($session)->get(route('clinic.patients.show', $patientB))->assertNotFound();
        $this->actingAs($ownerA)->withSession($session)->get(route('clinic.doctors.show', $doctorB))->assertNotFound();
        $this->actingAs($ownerA)->withSession($session)->get(route('clinic.services.edit', $serviceB))->assertNotFound();
        $this->actingAs($ownerA)->withSession($session)->get(route('clinic.appointments.show', $appointmentB))->assertNotFound();
        $this->actingAs($ownerA)->withSession($session)->get(route('clinic.queues.show', $queueB))->assertNotFound();
        $this->actingAs($ownerA)->withSession($session)->get(route('clinic.dental-records.show', $recordB))->assertNotFound();
        $this->actingAs($ownerA)->withSession($session)->get(route('clinic.invoices.show', $invoiceB))->assertNotFound();
        $this->actingAs($ownerA)->withSession($session)->get(route('clinic.branches.edit', $branchB))->assertNotFound();

        $searchRes = $this->actingAs($ownerA)
            ->withSession($session)
            ->getJson(route('clinic.patients.search', ['q' => 'Secret']));

        $searchRes->assertOk()->assertExactJson(['data' => []]);
    }
}
