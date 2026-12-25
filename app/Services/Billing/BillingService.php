<?php

namespace App\Services\Billing;

use App\Models\Branch;
use App\Models\DentalRecord;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillingService
{
    /**
     * Generate a concurrency-safe invoice number per tenant per day: INV-YYYYMMDD-0001.
     */
    public function generateInvoiceNumber(Tenant $tenant, ?string $issuedDate = null): string
    {
        $datePart = Carbon::parse($issuedDate ?: now($tenant->timezone ?: config('app.timezone')))
            ->format('Ymd');
        $prefix = "INV-{$datePart}-";

        $last = Invoice::withTrashed()
            ->where('tenant_id', $tenant->id)
            ->where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('invoice_number')
            ->lockForUpdate()
            ->value('invoice_number');

        $nextSeq = 1;
        if (is_string($last) && str_starts_with($last, $prefix)) {
            $nextSeq = ((int) substr($last, strlen($prefix))) + 1;
        }

        return sprintf('%s%04d', $prefix, $nextSeq);
    }

    /**
     * Create an invoice and its line items atomically.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $rawItems
     */
    public function createInvoice(
        Tenant $tenant,
        User $actor,
        array $data,
        array $rawItems
    ): Invoice {
        return DB::transaction(function () use ($tenant, $actor, $data, $rawItems) {
            // Lock tenant row to serialize daily invoice number sequence even on empty table.
            Tenant::query()->whereKey($tenant->id)->lockForUpdate()->first();

            $dentalRecordId = ! empty($data['dental_record_id'])
                ? (int) $data['dental_record_id']
                : null;

            if ($dentalRecordId) {
                $existing = Invoice::query()
                    ->where('tenant_id', $tenant->id)
                    ->where('dental_record_id', $dentalRecordId)
                    ->where('status', '!=', Invoice::STATUS_VOID)
                    ->first();

                if ($existing) {
                    throw new InvalidArgumentException(
                        "An active invoice ({$existing->invoice_number}) already exists for this dental record."
                    );
                }
            }

            $cleanItems = $this->normaliseItems($tenant, $rawItems);
            if ($cleanItems === []) {
                throw new InvalidArgumentException('Add at least one billable line item to create an invoice.');
            }

            $subtotal = round(array_sum(array_column($cleanItems, 'total_price')), 2);
            $discount = max(0.0, round((float) ($data['discount'] ?? 0), 2));

            if ($discount > $subtotal) {
                throw new InvalidArgumentException('Discount cannot exceed the invoice subtotal.');
            }

            $totalAmount = round($subtotal - $discount, 2);
            $issuedAt = $data['issued_at'] ?? Carbon::now($tenant->timezone ?: config('app.timezone'))->toDateString();

            $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
            if (! $branchId) {
                $branchId = Branch::query()
                    ->where('tenant_id', $tenant->id)
                    ->orderByDesc('is_main')
                    ->orderBy('id')
                    ->value('id');
            }

            $invoice = Invoice::create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branchId,
                'patient_id' => (int) $data['patient_id'],
                'dental_record_id' => $dentalRecordId,
                'appointment_id' => ! empty($data['appointment_id']) ? (int) $data['appointment_id'] : null,
                'invoice_number' => $this->generateInvoiceNumber($tenant, $issuedAt),
                'issued_at' => $issuedAt,
                'due_date' => ! empty($data['due_date']) ? $data['due_date'] : null,
                'status' => $totalAmount <= 0 ? Invoice::STATUS_PAID : Invoice::STATUS_UNPAID,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
                'created_by' => $actor->id,
            ]);

            foreach ($cleanItems as $item) {
                InvoiceItem::create([
                    'tenant_id' => $tenant->id,
                    'invoice_id' => $invoice->id,
                    ...$item,
                ]);
            }

            return $invoice->fresh(['items', 'patient', 'branch', 'dentalRecord']);
        });
    }

    /**
     * Record a partial or full payment against an invoice atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(
        Invoice $invoice,
        User $actor,
        array $data
    ): Payment {
        return DB::transaction(function () use ($invoice, $actor, $data) {
            $locked = Invoice::query()
                ->where('tenant_id', $invoice->tenant_id)
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === Invoice::STATUS_VOID) {
                throw new InvalidArgumentException('Payments cannot be recorded on a voided invoice.');
            }

            if ($locked->status === Invoice::STATUS_PAID || $locked->balance_due <= 0) {
                throw new InvalidArgumentException('This invoice is already paid in full.');
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);
            if ($amount <= 0) {
                throw new InvalidArgumentException('Payment amount must be greater than zero.');
            }

            if ($amount > $locked->balance_due) {
                throw new InvalidArgumentException(sprintf(
                    'Payment amount cannot exceed the remaining balance (%s).',
                    number_format($locked->balance_due, 0, '.', ',')
                ));
            }

            $method = (string) ($data['method'] ?? 'cash');
            if (! array_key_exists($method, Payment::METHODS)) {
                throw new InvalidArgumentException('Invalid payment method.');
            }

            $payment = Payment::create([
                'tenant_id' => $locked->tenant_id,
                'invoice_id' => $locked->id,
                'amount' => $amount,
                'method' => $method,
                'reference_number' => ! empty($data['reference_number']) ? trim((string) $data['reference_number']) : null,
                'paid_at' => ! empty($data['paid_at']) ? Carbon::parse($data['paid_at']) : now(),
                'notes' => ! empty($data['notes']) ? trim((string) $data['notes']) : null,
                'received_by' => $actor->id,
            ]);

            $newPaidAmount = round((float) $locked->paid_amount + $amount, 2);
            $newStatus = $newPaidAmount >= (float) $locked->total_amount
                ? Invoice::STATUS_PAID
                : Invoice::STATUS_PARTIAL;

            $locked->update([
                'paid_amount' => $newPaidAmount,
                'status' => $newStatus,
            ]);

            return $payment;
        });
    }

    /**
     * Void an unpaid invoice.
     */
    public function voidInvoice(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice) {
            $locked = Invoice::query()
                ->where('tenant_id', $invoice->tenant_id)
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === Invoice::STATUS_VOID) {
                throw new InvalidArgumentException('This invoice is already voided.');
            }

            if ((float) $locked->paid_amount > 0) {
                throw new InvalidArgumentException('Invoices with recorded payments cannot be voided.');
            }

            $locked->update([
                'status' => Invoice::STATUS_VOID,
            ]);

            return $locked;
        });
    }

    /**
     * Build pre-filled line items from a DentalRecord.
     *
     * @return list<array<string, mixed>>
     */
    public function itemsFromDentalRecord(DentalRecord $record): array
    {
        $record->loadMissing('items');

        return $record->items->map(fn ($item) => [
            'dental_record_item_id' => $item->id,
            'service_id' => $item->service_id,
            'name' => $item->name,
            'quantity' => (int) $item->quantity,
            'unit_price' => (float) $item->unit_price,
            'tooth_number' => (string) ($item->tooth_number ?? ''),
        ])->values()->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return list<array<string, mixed>>
     */
    protected function normaliseItems(Tenant $tenant, array $rawItems): array
    {
        $clean = [];

        foreach ($rawItems as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['name'] ?? ''));
            $serviceId = ! empty($item['service_id']) ? (int) $item['service_id'] : null;

            if ($name === '' && $serviceId) {
                $service = Service::query()
                    ->where('tenant_id', $tenant->id)
                    ->whereKey($serviceId)
                    ->first();

                if ($service) {
                    $name = $service->name;
                    if (! isset($item['unit_price']) || $item['unit_price'] === '') {
                        $item['unit_price'] = $service->price;
                    }
                }
            }

            if ($name === '') {
                continue;
            }

            $quantity = max(1, min(99, (int) ($item['quantity'] ?? 1)));
            $unitPrice = max(0.0, round((float) ($item['unit_price'] ?? 0), 2));
            $toothNumber = trim((string) ($item['tooth_number'] ?? ''));

            $clean[] = [
                'dental_record_item_id' => ! empty($item['dental_record_item_id'])
                    ? (int) $item['dental_record_item_id']
                    : null,
                'service_id' => $serviceId,
                'name' => $name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_price' => round($quantity * $unitPrice, 2),
                'tooth_number' => $toothNumber !== '' ? $toothNumber : null,
            ];
        }

        return $clean;
    }
}
