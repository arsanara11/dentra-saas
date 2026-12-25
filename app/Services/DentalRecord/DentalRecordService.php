<?php

namespace App\Services\DentalRecord;

use App\Models\Appointment;
use App\Models\DentalRecord;
use App\Models\DentalRecordItem;
use App\Models\DentalRecordRevision;
use App\Models\Queue;
use App\Models\QueueEvent;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DentalRecordService
{
    /**
     * Valid FDI two-digit tooth numbers (permanent 11-48, primary 51-85).
     *
     * @return list<string>
     */
    public static function validFdiToothNumbers(): array
    {
        $numbers = [];

        foreach ([1, 2, 3, 4] as $quadrant) {
            for ($tooth = 1; $tooth <= 8; $tooth++) {
                $numbers[] = $quadrant . $tooth;
            }
        }

        foreach ([5, 6, 7, 8] as $quadrant) {
            for ($tooth = 1; $tooth <= 5; $tooth++) {
                $numbers[] = $quadrant . $tooth;
            }
        }

        return $numbers;
    }

    /**
     * Idempotently open an in-progress dental record when a queue ticket enters service.
     */
    public function openFromQueue(Queue $queue, User $actor): DentalRecord
    {
        $existing = DentalRecord::query()
            ->where('tenant_id', $queue->tenant_id)
            ->where('queue_id', $queue->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        if (! $queue->doctor_id) {
            throw new InvalidArgumentException('A doctor must be assigned before opening a dental record from a queue ticket.');
        }

        $queue->loadMissing('appointment.service');

        $record = DentalRecord::create([
            'tenant_id' => $queue->tenant_id,
            'patient_id' => $queue->patient_id,
            'doctor_id' => $queue->doctor_id,
            'appointment_id' => $queue->appointment_id,
            'queue_id' => $queue->id,
            'examined_at' => now(),
            'status' => DentalRecord::STATUS_IN_PROGRESS,
            'chief_complaint' => $queue->appointment?->reason,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        $service = $queue->appointment?->service;
        if ($service) {
            DentalRecordItem::create([
                'tenant_id' => $queue->tenant_id,
                'dental_record_id' => $record->id,
                'service_id' => $service->id,
                'name' => $service->name,
                'quantity' => 1,
                'unit_price' => $service->price,
                'tooth_number' => null,
                'notes' => null,
            ]);
        }

        return $record;
    }

    /**
     * Replace all structured treatment items on a dental record.
     *
     * @param  array<int, array<string, mixed>>  $rawItems
     */
    public function syncItems(DentalRecord $record, array $rawItems): void
    {
        $cleanRows = [];

        foreach ($rawItems as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['name'] ?? ''));
            $serviceId = isset($item['service_id']) && $item['service_id'] !== ''
                ? (int) $item['service_id']
                : null;

            if ($name === '' && $serviceId) {
                $service = Service::query()
                    ->where('tenant_id', $record->tenant_id)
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
            $unitPrice = max(0, round((float) ($item['unit_price'] ?? 0), 2));
            $toothNumber = trim((string) ($item['tooth_number'] ?? ''));
            $notes = trim((string) ($item['notes'] ?? ''));

            $cleanRows[] = [
                'tenant_id' => $record->tenant_id,
                'dental_record_id' => $record->id,
                'service_id' => $serviceId,
                'name' => $name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'tooth_number' => $toothNumber !== '' ? $toothNumber : null,
                'notes' => $notes !== '' ? $notes : null,
            ];
        }

        $record->items()->delete();

        foreach ($cleanRows as $row) {
            DentalRecordItem::create($row);
        }
    }

    /**
     * Capture a comparable snapshot of a dental record for amendment audit logs.
     *
     * @return array<string, mixed>
     */
    public function snapshot(DentalRecord $record): array
    {
        $record->loadMissing('items');

        return [
            'doctor_id' => $record->doctor_id,
            'examined_at' => $record->examined_at?->toIso8601String(),
            'chief_complaint' => $record->chief_complaint,
            'diagnosis' => $record->diagnosis,
            'treatment' => $record->treatment,
            'prescription' => $record->prescription,
            'clinical_notes' => $record->clinical_notes,
            'next_visit_at' => $record->next_visit_at?->toDateString(),
            'items' => $record->items->map(fn (DentalRecordItem $item) => [
                'service_id' => $item->service_id,
                'name' => $item->name,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'tooth_number' => $item->tooth_number,
                'notes' => $item->notes,
            ])->values()->all(),
        ];
    }

    /**
     * Record an append-only revision whenever a completed record is amended.
     *
     * @param  array<string, mixed>  $beforeSnapshot
     */
    public function recordAmendment(
        DentalRecord $record,
        array $beforeSnapshot,
        User $actor,
        ?string $reason = null
    ): ?DentalRecordRevision {
        $afterSnapshot = $this->snapshot($record->fresh('items'));

        if ($beforeSnapshot === $afterSnapshot) {
            return null;
        }

        $cleanReason = trim((string) $reason);

        return DentalRecordRevision::create([
            'tenant_id' => $record->tenant_id,
            'dental_record_id' => $record->id,
            'edited_by' => $actor->id,
            'reason' => $cleanReason !== '' ? $cleanReason : null,
            'before_snapshot' => $beforeSnapshot,
            'after_snapshot' => $afterSnapshot,
        ]);
    }

    /**
     * Complete a visit atomically: finalize dental record, complete serving queue ticket,
     * and complete checked-in appointment.
     */
    public function completeVisit(DentalRecord $record, User $actor): DentalRecord
    {
        return DB::transaction(function () use ($record, $actor) {
            $locked = DentalRecord::query()
                ->where('tenant_id', $record->tenant_id)
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (trim((string) $locked->diagnosis) === '') {
                throw new InvalidArgumentException(
                    'Please fill in the diagnosis before completing this visit.'
                );
            }

            $now = now();

            $locked->update([
                'status' => DentalRecord::STATUS_COMPLETED,
                'completed_at' => $locked->completed_at ?? $now,
                'updated_by' => $actor->id,
            ]);

            $appointmentSynced = false;

            if ($locked->queue_id) {
                $queue = Queue::query()
                    ->where('tenant_id', $locked->tenant_id)
                    ->whereKey($locked->queue_id)
                    ->lockForUpdate()
                    ->first();

                if ($queue && $queue->status === Queue::STATUS_SERVING) {
                    $queue->update([
                        'status' => Queue::STATUS_COMPLETED,
                        'completed_at' => $now,
                        'updated_by' => $actor->id,
                    ]);

                    $appointmentStatus = null;
                    if ($queue->appointment_id) {
                        $appointment = Appointment::query()
                            ->where('tenant_id', $locked->tenant_id)
                            ->whereKey($queue->appointment_id)
                            ->lockForUpdate()
                            ->first();

                        if ($appointment && $appointment->status === Appointment::STATUS_CHECKED_IN) {
                            $appointment->update(['status' => Appointment::STATUS_COMPLETED]);
                            $appointmentStatus = Appointment::STATUS_COMPLETED;
                            $appointmentSynced = true;
                        }
                    }

                    $metadata = [
                        'action' => 'complete',
                        'ticket_number' => $queue->ticket_number,
                        'dental_record_id' => $locked->id,
                        'completed_from' => 'dental_record',
                    ];

                    if ($appointmentStatus !== null) {
                        $metadata['appointment_status'] = $appointmentStatus;
                    }

                    QueueEvent::create([
                        'tenant_id' => $queue->tenant_id,
                        'queue_id' => $queue->id,
                        'event_type' => QueueEvent::TYPE_COMPLETED,
                        'from_status' => Queue::STATUS_SERVING,
                        'to_status' => Queue::STATUS_COMPLETED,
                        'actor_id' => $actor->id,
                        'metadata' => $metadata,
                    ]);
                }
            }

            if (! $appointmentSynced && $locked->appointment_id) {
                $appointment = Appointment::query()
                    ->where('tenant_id', $locked->tenant_id)
                    ->whereKey($locked->appointment_id)
                    ->lockForUpdate()
                    ->first();

                if ($appointment && $appointment->status === Appointment::STATUS_CHECKED_IN) {
                    $appointment->update(['status' => Appointment::STATUS_COMPLETED]);
                }
            }

            return $locked->fresh(['items', 'queue', 'appointment']);
        });
    }
}
