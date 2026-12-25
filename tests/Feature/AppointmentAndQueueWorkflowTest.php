<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\DentalRecord;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Queue;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DentraRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentAndQueueWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected User $owner;
    protected Doctor $doctor;
    protected Patient $patientA;
    protected Patient $patientB;
    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DentraRbacSeeder::class);

        $ownerRole = Role::where('slug', 'owner')->firstOrFail();

        $this->tenant = Tenant::create([
            'name' => 'Smile Dental Clinic',
            'slug' => 'smile-dental',
            'timezone' => 'Asia/Jakarta',
            'currency' => 'IDR',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Main Branch',
            'code' => 'MAIN-01',
            'timezone' => 'Asia/Jakarta',
            'is_main' => true,
            'status' => 'active',
        ]);

        $this->owner = User::factory()->create();
        $this->owner->tenants()->attach($this->tenant->id, [
            'role_id' => $ownerRole->id,
            'is_active' => true,
        ]);

        $this->doctor = Doctor::create([
            'tenant_id' => $this->tenant->id,
            'branch_id' => $this->branch->id,
            'doctor_code' => 'DOC-001',
            'name' => 'drg. Clara',
            'status' => 'active',
        ]);

        $this->patientA = Patient::create([
            'tenant_id' => $this->tenant->id,
            'patient_number' => 'PAT-000001',
            'first_name' => 'Arsa',
            'last_name' => 'Nara',
            'status' => 'active',
        ]);

        $this->patientB = Patient::create([
            'tenant_id' => $this->tenant->id,
            'patient_number' => 'PAT-000002',
            'first_name' => 'Nara',
            'last_name' => 'Gavin',
            'status' => 'active',
        ]);

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'SCL-01',
            'name' => 'Ultrasonic Scaling',
            'category' => 'Preventive',
            'duration_minutes' => 45,
            'price' => 300000,
            'status' => Service::STATUS_ACTIVE,
        ]);
    }

    public function test_appointment_overlap_guard_and_end_to_end_check_in_serve_record_complete_flow(): void
    {
        $session = ['active_tenant_id' => $this->tenant->id];
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // 1. Create appointment with service duration (09:00 -> 09:45)
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.appointments.store'), [
                'patient_id' => $this->patientA->id,
                'branch_id' => $this->branch->id,
                'doctor_id' => $this->doctor->id,
                'service_id' => $this->service->id,
                'appointment_date' => $today,
                'start_time' => '09:00',
                'reason' => 'Routine scaling and checkup',
            ])
            ->assertRedirect();

        $appointment = Appointment::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('09:45', substr((string) $appointment->end_time, 0, 5));

        // 2. Doctor overlap at 09:30 is rejected
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.appointments.store'), [
                'patient_id' => $this->patientB->id,
                'branch_id' => $this->branch->id,
                'doctor_id' => $this->doctor->id,
                'service_id' => $this->service->id,
                'appointment_date' => $today,
                'start_time' => '09:30',
            ])
            ->assertSessionHasErrors('doctor_id');

        // 3. Check-in creates A-001 queue ticket and marks appointment checked_in
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.appointments.check-in', $appointment))
            ->assertRedirect();

        $appointment->refresh();
        $this->assertSame(Appointment::STATUS_CHECKED_IN, $appointment->status);

        $ticketA = Queue::withoutGlobalScopes()->where('appointment_id', $appointment->id)->firstOrFail();
        $this->assertSame('A-001', $ticketA->ticket_number);

        // 4. Add walk-in emergency patient -> Call Next must call emergency first!
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.queues.store'), [
                'patient_id' => $this->patientB->id,
                'branch_id' => $this->branch->id,
                'doctor_id' => $this->doctor->id,
                'queue_date' => $today,
                'priority' => Queue::PRIORITY_EMERGENCY,
            ])
            ->assertRedirect();

        $ticketEmergency = Queue::withoutGlobalScopes()->where('patient_id', $this->patientB->id)->firstOrFail();
        $this->assertSame('A-002', $ticketEmergency->ticket_number);

        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.queues.call-next'), ['date' => $today])
            ->assertRedirect();

        $this->assertSame(Queue::STATUS_CALLED, $ticketEmergency->fresh()->status);
        $this->assertSame(Queue::STATUS_WAITING, $ticketA->fresh()->status);

        // 5. Call ticketA, then Start Service -> auto-opens in_progress Dental Record with service item snapshot!
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.queues.action', ['queue' => $ticketA, 'action' => 'call']))
            ->assertRedirect();

        $serveResponse = $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.queues.action', ['queue' => $ticketA, 'action' => 'serve']));

        $record = DentalRecord::withoutGlobalScopes()->where('queue_id', $ticketA->id)->firstOrFail();
        $serveResponse->assertRedirect(route('clinic.dental-records.edit', $record));

        $this->assertSame(DentalRecord::STATUS_IN_PROGRESS, $record->status);
        $this->assertSame('Routine scaling and checkup', $record->chief_complaint);
        $this->assertCount(1, $record->items);
        $this->assertSame('Ultrasonic Scaling', $record->items->first()->name);

        // 6. Completing queue ticket BEFORE diagnosis is filled must be blocked (FR-REC-4)
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.queues.action', ['queue' => $ticketA, 'action' => 'complete']))
            ->assertSessionHasErrors('queue');

        $this->assertSame(Queue::STATUS_SERVING, $ticketA->fresh()->status);

        // 7. Fill diagnosis & click Save & Complete Visit -> atomically completes Record, Queue, and Appointment (FR-REC-5)
        $this->actingAs($this->owner)
            ->withSession($session)
            ->put(route('clinic.dental-records.update', $record), [
                'patient_id' => $this->patientA->id,
                'doctor_id' => $this->doctor->id,
                'examined_at' => now()->format('Y-m-d\TH:i'),
                'diagnosis' => 'Mild supragingival calculus',
                'treatment' => 'Full mouth scaling completed',
                'complete_visit' => '1',
                'items' => [
                    [
                        'service_id' => $this->service->id,
                        'name' => 'Ultrasonic Scaling',
                        'quantity' => 1,
                        'unit_price' => 300000,
                        'tooth_number' => '16',
                    ],
                ],
            ])
            ->assertRedirect(route('clinic.dental-records.show', $record));

        $this->assertSame(DentalRecord::STATUS_COMPLETED, $record->fresh()->status);
        $this->assertNotNull($record->fresh()->completed_at);
        $this->assertSame(Queue::STATUS_COMPLETED, $ticketA->fresh()->status);
        $this->assertSame(Appointment::STATUS_COMPLETED, $appointment->fresh()->status);
    }
}
