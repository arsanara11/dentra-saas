<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\DentalRecord;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Queue;
use App\Models\Service;
use App\Services\DentalRecord\DentalRecordService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class DentalRecordController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected DentalRecordService $dentalRecordService
    ) {}

    /**
     * Display all dental records for the active tenant.
     */
    public function index(Request $request): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless(
            $request->user()->hasPermission('dental_records.view', $tenant),
            403
        );

        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $query = DentalRecord::query()
            ->where('tenant_id', $tenant->id)
            ->with(['patient', 'doctor', 'creator', 'queue', 'invoice'])
            ->withCount('items');

        if ($search !== '') {
            $terms = preg_split('/\s+/', $search) ?: [];

            $query->where(function ($q) use ($search, $terms) {
                $q->whereHas('patient', function ($patientQuery) use ($search, $terms) {
                    $patientQuery->where(function ($nameQuery) use ($search, $terms) {
                        $nameQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('patient_number', 'like', "%{$search}%");

                        if (count($terms) >= 2) {
                            $nameQuery->orWhere(function ($pairQuery) use ($terms) {
                                $pairQuery->where('first_name', 'like', "%{$terms[0]}%")
                                    ->where('last_name', 'like', "%{$terms[1]}%");
                            });
                        }
                    });
                })
                ->orWhereHas('doctor', function ($doctorQuery) use ($search) {
                    $doctorQuery->where('name', 'like', "%{$search}%");
                })
                ->orWhere('diagnosis', 'like', "%{$search}%")
                ->orWhere('chief_complaint', 'like', "%{$search}%");
            });
        }

        if (is_string($status) && in_array($status, DentalRecord::STATUSES, true)) {
            $query->where('status', $status);
        }

        if (! empty($dateFrom)) {
            $query->whereDate('examined_at', '>=', $dateFrom);
        }

        if (! empty($dateTo)) {
            $query->whereDate('examined_at', '<=', $dateTo);
        }

        $records = $query
            ->latest('examined_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $summary = DentalRecord::query()
            ->where('tenant_id', $tenant->id)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
            ")
            ->first();

        return view('clinic.dental-records.index', [
            'records' => $records,
            'summary' => $summary,
            'status' => $status,
        ]);
    }

    /**
     * Show the form for creating a dental record.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $user = $request->user();

        abort_unless(
            $user->hasPermission('dental_records.create', $tenant),
            403
        );

        $linkedQueue = null;
        if ($request->filled('queue_id')) {
            $linkedQueue = Queue::query()
                ->where('tenant_id', $tenant->id)
                ->with(['patient', 'appointment.service', 'doctor', 'dentalRecord'])
                ->whereKey((int) $request->input('queue_id'))
                ->firstOrFail();

            if ($linkedQueue->dentalRecord) {
                if ($user->hasPermission('dental_records.update', $tenant)) {
                    return redirect()->route('clinic.dental-records.edit', $linkedQueue->dentalRecord);
                }

                return redirect()->route('clinic.dental-records.show', $linkedQueue->dentalRecord);
            }
        }

        $patients = Patient::query()
            ->where('tenant_id', $tenant->id)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $doctors = Doctor::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $appointments = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->with('patient')
            ->latest('appointment_date')
            ->limit(100)
            ->get();

        $services = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', Service::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'category', 'price']);

        $initialItems = [];
        if ($linkedQueue?->appointment?->service) {
            $svc = $linkedQueue->appointment->service;
            $initialItems[] = [
                'service_id' => $svc->id,
                'name' => $svc->name,
                'quantity' => 1,
                'unit_price' => (float) $svc->price,
                'tooth_number' => '',
                'notes' => '',
            ];
        }

        return view('clinic.dental-records.create', [
            'patients' => $patients,
            'doctors' => $doctors,
            'appointments' => $appointments,
            'services' => $services,
            'linkedQueue' => $linkedQueue,
            'initialItems' => $initialItems,
            'fdiToothNumbers' => DentalRecordService::validFdiToothNumbers(),
        ]);
    }

    /**
     * Store a new dental record.
     */
    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $user = $request->user();

        abort_unless(
            $user->hasPermission('dental_records.create', $tenant),
            403
        );

        $linkedQueue = null;
        if ($request->filled('queue_id')) {
            $linkedQueue = Queue::query()
                ->where('tenant_id', $tenant->id)
                ->with('dentalRecord')
                ->whereKey((int) $request->input('queue_id'))
                ->first();

            if (! $linkedQueue) {
                throw ValidationException::withMessages([
                    'queue_id' => 'The selected queue ticket was not found.',
                ]);
            }

            if ($linkedQueue->dentalRecord) {
                return redirect()
                    ->route('clinic.dental-records.edit', $linkedQueue->dentalRecord)
                    ->with('success', 'A dental record already exists for this queue ticket.');
            }

            // Lock patient and appointment to the queue ticket (FR-REC-6).
            $request->merge([
                'patient_id' => $linkedQueue->patient_id,
                'appointment_id' => $linkedQueue->appointment_id,
            ]);
        }

        $validated = $this->validateRecord($request, $tenant->id);
        $items = $validated['items'] ?? [];
        unset($validated['items'], $validated['amendment_reason']);

        $completeVisit = $request->boolean('complete_visit');
        if ($completeVisit && trim((string) ($validated['diagnosis'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'diagnosis' => 'Please fill in the diagnosis before completing this visit.',
            ]);
        }

        $record = DB::transaction(function () use ($tenant, $user, $validated, $linkedQueue, $items, $completeVisit) {
            $shouldStartInProgress = $linkedQueue !== null || $completeVisit || trim((string) ($validated['diagnosis'] ?? '')) === '';

            $record = DentalRecord::create([
                ...$validated,
                'tenant_id' => $tenant->id,
                'queue_id' => $linkedQueue?->id,
                'status' => $shouldStartInProgress
                    ? DentalRecord::STATUS_IN_PROGRESS
                    : DentalRecord::STATUS_COMPLETED,
                'completed_at' => $shouldStartInProgress ? null : now(),
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]);

            $this->dentalRecordService->syncItems($record, $items);

            if ($completeVisit) {
                $record = $this->dentalRecordService->completeVisit($record, $user);
            }

            return $record;
        });

        return redirect()
            ->route('clinic.dental-records.show', $record)
            ->with(
                'success',
                $completeVisit
                    ? 'Dental record saved and visit completed.'
                    : 'Dental record created successfully.'
            );
    }

    /**
     * Display a specific dental record.
     */
    public function show(Request $request, DentalRecord $dentalRecord): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless(
            $request->user()->hasPermission('dental_records.view', $tenant),
            403
        );

        abort_unless(
            (int) $dentalRecord->tenant_id === (int) $tenant->id,
            404
        );

        $record = $dentalRecord->load([
            'patient',
            'doctor',
            'appointment',
            'queue',
            'creator',
            'updater',
            'items.service',
            'revisions.editor',
            'invoice',
        ]);

        return view('clinic.dental-records.show', compact('record'));
    }

    /**
     * Show the form for editing a dental record.
     */
    public function edit(Request $request, DentalRecord $dentalRecord): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless(
            $request->user()->hasPermission('dental_records.update', $tenant),
            403
        );

        abort_unless(
            (int) $dentalRecord->tenant_id === (int) $tenant->id,
            404
        );

        $dentalRecord->load(['patient', 'doctor', 'appointment', 'queue', 'items']);

        $patients = Patient::query()
            ->where('tenant_id', $tenant->id)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $doctors = Doctor::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $appointments = Appointment::query()
            ->where('tenant_id', $tenant->id)
            ->with('patient')
            ->latest('appointment_date')
            ->limit(100)
            ->get();

        $services = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', Service::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'category', 'price']);

        $initialItems = $dentalRecord->items->map(fn ($item) => [
            'service_id' => $item->service_id,
            'name' => $item->name,
            'quantity' => (int) $item->quantity,
            'unit_price' => (float) $item->unit_price,
            'tooth_number' => (string) ($item->tooth_number ?? ''),
            'notes' => (string) ($item->notes ?? ''),
        ])->values()->all();

        return view('clinic.dental-records.edit', [
            'dentalRecord' => $dentalRecord,
            'patients' => $patients,
            'doctors' => $doctors,
            'appointments' => $appointments,
            'services' => $services,
            'initialItems' => $initialItems,
            'fdiToothNumbers' => DentalRecordService::validFdiToothNumbers(),
        ]);
    }

    /**
     * Update an existing dental record.
     */
    public function update(
        Request $request,
        DentalRecord $dentalRecord
    ): RedirectResponse {
        $tenant = $this->tenantContext->require();
        $user = $request->user();

        abort_unless(
            $user->hasPermission('dental_records.update', $tenant),
            403
        );

        abort_unless(
            (int) $dentalRecord->tenant_id === (int) $tenant->id,
            404
        );

        // Lock patient and appointment when linked to a queue ticket (FR-REC-6).
        if ($dentalRecord->isLockedToQueue()) {
            $request->merge([
                'patient_id' => $dentalRecord->patient_id,
                'appointment_id' => $dentalRecord->appointment_id,
            ]);
        }

        $validated = $this->validateRecord($request, $tenant->id);
        $items = $validated['items'] ?? [];
        $amendmentReason = $validated['amendment_reason'] ?? null;
        unset($validated['items'], $validated['amendment_reason']);

        $completeVisit = $request->boolean('complete_visit');
        if ($completeVisit && trim((string) ($validated['diagnosis'] ?? '')) === '') {
            throw ValidationException::withMessages([
                'diagnosis' => 'Please fill in the diagnosis before completing this visit.',
            ]);
        }

        $wasCompleted = $dentalRecord->isCompleted();
        $beforeSnapshot = $wasCompleted
            ? $this->dentalRecordService->snapshot($dentalRecord->load('items'))
            : null;

        DB::transaction(function () use (
            $dentalRecord,
            $validated,
            $items,
            $user,
            $wasCompleted,
            $beforeSnapshot,
            $amendmentReason,
            $completeVisit
        ) {
            $dentalRecord->update([
                ...$validated,
                'updated_by' => $user->id,
            ]);

            $this->dentalRecordService->syncItems($dentalRecord, $items);

            if ($wasCompleted && $beforeSnapshot !== null) {
                $this->dentalRecordService->recordAmendment(
                    $dentalRecord,
                    $beforeSnapshot,
                    $user,
                    $amendmentReason
                );
            }

            if ($completeVisit && $dentalRecord->isInProgress()) {
                $this->dentalRecordService->completeVisit($dentalRecord, $user);
            }
        });

        return redirect()
            ->route('clinic.dental-records.show', $dentalRecord)
            ->with(
                'success',
                $completeVisit
                    ? 'Dental record saved and visit completed.'
                    : ($wasCompleted
                        ? 'Dental record amended and revision logged.'
                        : 'Dental record updated successfully.')
            );
    }

    /**
     * Finalize an in-progress dental record and atomically complete its queue ticket & appointment.
     */
    public function complete(
        Request $request,
        DentalRecord $dentalRecord
    ): RedirectResponse {
        $tenant = $this->tenantContext->require();
        $user = $request->user();

        abort_unless(
            $user->hasPermission('dental_records.update', $tenant),
            403
        );

        abort_unless(
            (int) $dentalRecord->tenant_id === (int) $tenant->id,
            404
        );

        try {
            $this->dentalRecordService->completeVisit($dentalRecord, $user);
        } catch (InvalidArgumentException $exception) {
            return redirect()
                ->route('clinic.dental-records.edit', $dentalRecord)
                ->withErrors(['diagnosis' => $exception->getMessage()]);
        }

        return redirect()
            ->route('clinic.dental-records.show', $dentalRecord)
            ->with('success', 'Visit completed. Dental record and queue status have been finalized.');
    }

    /**
     * Deletion of dental records is prohibited.
     */
    public function destroy(DentalRecord $dentalRecord): never
    {
        $tenant = $this->tenantContext->require();

        abort_unless(
            (int) $dentalRecord->tenant_id === (int) $tenant->id,
            404
        );

        abort(403, 'Deleting dental records is not allowed.');
    }

    /**
     * Validate dental record input including FDI tooth numbers and treatment items.
     *
     * @return array<string, mixed>
     */
    private function validateRecord(
        Request $request,
        int $tenantId
    ): array {
        $validFdi = DentalRecordService::validFdiToothNumbers();

        $validated = $request->validate([
            'patient_id' => [
                'required',
                'integer',
                Rule::exists('patients', 'id')->where('tenant_id', $tenantId),
            ],
            'doctor_id' => [
                'required',
                'integer',
                Rule::exists('doctors', 'id')->where('tenant_id', $tenantId),
            ],
            'appointment_id' => [
                'nullable',
                'integer',
                Rule::exists('appointments', 'id')->where('tenant_id', $tenantId),
            ],
            'examined_at' => ['required', 'date'],
            'chief_complaint' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'treatment' => ['nullable', 'string', 'max:5000'],
            'prescription' => ['nullable', 'string', 'max:5000'],
            'clinical_notes' => ['nullable', 'string', 'max:10000'],
            'next_visit_at' => ['nullable', 'date'],
            'amendment_reason' => ['nullable', 'string', 'max:255'],

            'items' => ['nullable', 'array', 'max:50'],
            'items.*.service_id' => [
                'nullable',
                'integer',
                Rule::exists('services', 'id')->where('tenant_id', $tenantId),
            ],
            'items.*.name' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'items.*.tooth_number' => ['nullable', 'string', Rule::in($validFdi)],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ], [
            'items.*.tooth_number.in' => 'Tooth number must be a valid FDI code (11-48 for permanent, 51-85 for primary).',
        ]);

        // Ensure appointment belongs to the same patient (FR-REC-6).
        if (! empty($validated['appointment_id'])) {
            $appointmentBelongsToPatient = Appointment::query()
                ->where('tenant_id', $tenantId)
                ->whereKey((int) $validated['appointment_id'])
                ->where('patient_id', (int) $validated['patient_id'])
                ->exists();

            if (! $appointmentBelongsToPatient) {
                throw ValidationException::withMessages([
                    'appointment_id' => 'The selected appointment does not belong to the chosen patient.',
                ]);
            }
        }

        return $validated;
    }
}
