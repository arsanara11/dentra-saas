<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\DentalRecord;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DentraRbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DentalRecordAndBillingTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;
    protected Branch $branch;
    protected User $owner;
    protected Doctor $doctor;
    protected Patient $patient;
    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DentraRbacSeeder::class);

        $ownerRole = Role::where('slug', 'owner')->firstOrFail();

        $this->tenant = Tenant::create([
            'name' => 'Billing Test Clinic',
            'slug' => 'billing-test-clinic',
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
            'doctor_code' => 'DOC-01',
            'name' => 'drg. Nadia',
            'status' => 'active',
        ]);

        $this->patient = Patient::create([
            'tenant_id' => $this->tenant->id,
            'patient_number' => 'PAT-000001',
            'first_name' => 'Rina',
            'last_name' => 'Kusuma',
            'status' => 'active',
        ]);

        $this->service = Service::create([
            'tenant_id' => $this->tenant->id,
            'code' => 'FIL-01',
            'name' => 'Composite Filling',
            'category' => 'Restorative',
            'duration_minutes' => 45,
            'price' => 400000,
            'status' => Service::STATUS_ACTIVE,
        ]);
    }

    public function test_fdi_validation_non_deletable_records_and_amendment_audit_log(): void
    {
        $session = ['active_tenant_id' => $this->tenant->id];

        // Invalid FDI tooth number "99" must fail validation
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.dental-records.store'), [
                'patient_id' => $this->patient->id,
                'doctor_id' => $this->doctor->id,
                'examined_at' => now()->format('Y-m-d\TH:i'),
                'diagnosis' => 'Caries on molar',
                'items' => [
                    [
                        'service_id' => $this->service->id,
                        'name' => 'Composite Filling',
                        'quantity' => 1,
                        'unit_price' => 400000,
                        'tooth_number' => '99',
                    ],
                ],
            ])
            ->assertSessionHasErrors('items.0.tooth_number');

        // Valid FDI tooth number "46" succeeds
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.dental-records.store'), [
                'patient_id' => $this->patient->id,
                'doctor_id' => $this->doctor->id,
                'examined_at' => now()->format('Y-m-d\TH:i'),
                'diagnosis' => 'Class II caries on tooth 46',
                'items' => [
                    [
                        'service_id' => $this->service->id,
                        'name' => 'Composite Filling',
                        'quantity' => 1,
                        'unit_price' => 400000,
                        'tooth_number' => '46',
                    ],
                ],
            ])
            ->assertRedirect();

        $record = DentalRecord::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(DentalRecord::STATUS_COMPLETED, $record->status);

        // Deleting a dental record is always forbidden (403)
        $this->actingAs($this->owner)
            ->withSession($session)
            ->delete(route('clinic.dental-records.destroy', $record))
            ->assertForbidden();

        // Amending a completed dental record creates a revision log
        $this->actingAs($this->owner)
            ->withSession($session)
            ->put(route('clinic.dental-records.update', $record), [
                'patient_id' => $this->patient->id,
                'doctor_id' => $this->doctor->id,
                'examined_at' => $record->examined_at->format('Y-m-d\TH:i'),
                'diagnosis' => 'Class II caries on tooth 46 (confirmed radiograph)',
                'amendment_reason' => 'Added radiograph confirmation',
                'items' => [
                    [
                        'service_id' => $this->service->id,
                        'name' => 'Composite Filling',
                        'quantity' => 1,
                        'unit_price' => 400000,
                        'tooth_number' => '46',
                    ],
                ],
            ])
            ->assertRedirect(route('clinic.dental-records.show', $record));

        $this->assertDatabaseHas('dental_record_revisions', [
            'dental_record_id' => $record->id,
            'edited_by' => $this->owner->id,
            'reason' => 'Added radiograph confirmation',
        ]);
    }

    public function test_billing_invoice_generation_partial_and_full_payments_overpayment_guard_and_void(): void
    {
        $session = ['active_tenant_id' => $this->tenant->id];

        $record = DentalRecord::create([
            'tenant_id' => $this->tenant->id,
            'patient_id' => $this->patient->id,
            'doctor_id' => $this->doctor->id,
            'examined_at' => now(),
            'status' => DentalRecord::STATUS_COMPLETED,
            'diagnosis' => 'Restorative treatment',
            'created_by' => $this->owner->id,
        ]);

        // Create invoice with 50,000 discount (400,000 - 50,000 = 350,000)
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.invoices.store'), [
                'patient_id' => $this->patient->id,
                'branch_id' => $this->branch->id,
                'dental_record_id' => $record->id,
                'issued_at' => now()->toDateString(),
                'discount' => 50000,
                'items' => [
                    [
                        'service_id' => $this->service->id,
                        'name' => 'Composite Filling',
                        'quantity' => 1,
                        'unit_price' => 400000,
                        'tooth_number' => '46',
                    ],
                ],
            ])
            ->assertRedirect();

        $invoice = Invoice::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->status);
        $this->assertEquals(350000.0, (float) $invoice->total_amount);

        // Partial payment of 150,000
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.invoices.payments.store', $invoice), [
                'amount' => 150000,
                'method' => 'qris',
                'reference_number' => 'QRIS-001',
            ])
            ->assertRedirect(route('clinic.invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame(Invoice::STATUS_PARTIAL, $invoice->status);
        $this->assertEquals(200000.0, $invoice->balance_due);

        // Overpayment of 250,000 is rejected
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.invoices.payments.store', $invoice), [
                'amount' => 250000,
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('payment');

        // Voiding an invoice with payments is rejected
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.invoices.void', $invoice))
            ->assertSessionHasErrors('invoice');

        // Final payment of 200,000 marks invoice paid
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.invoices.payments.store', $invoice), [
                'amount' => 200000,
                'method' => 'transfer',
            ])
            ->assertRedirect(route('clinic.invoices.show', $invoice));

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);

        // Standalone unpaid invoice CAN be voided
        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.invoices.store'), [
                'patient_id' => $this->patient->id,
                'branch_id' => $this->branch->id,
                'issued_at' => now()->toDateString(),
                'items' => [
                    [
                        'name' => 'Consultation Fee',
                        'quantity' => 1,
                        'unit_price' => 100000,
                    ],
                ],
            ])
            ->assertRedirect();

        $unpaidInvoice = Invoice::withoutGlobalScopes()->whereKeyNot($invoice->id)->firstOrFail();

        $this->actingAs($this->owner)
            ->withSession($session)
            ->post(route('clinic.invoices.void', $unpaidInvoice))
            ->assertRedirect(route('clinic.invoices.show', $unpaidInvoice));

        $this->assertSame(Invoice::STATUS_VOID, $unpaidInvoice->fresh()->status);
    }
}
