<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DentalRecord;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Service;
use App\Services\Billing\BillingService;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class InvoiceController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext,
        protected BillingService $billingService
    ) {}

    public function index(Request $request): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless(
            $request->user()->hasPermission('billing.view', $tenant),
            403
        );

        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $baseQuery = Invoice::query()
            ->where('tenant_id', $tenant->id)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('patient', function ($patientQuery) use ($search) {
                            $patientQuery->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('patient_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when(
                is_string($status) && in_array($status, Invoice::STATUSES, true),
                fn ($query) => $query->where('status', $status)
            )
            ->when(! empty($dateFrom), fn ($query) => $query->whereDate('issued_at', '>=', $dateFrom))
            ->when(! empty($dateTo), fn ($query) => $query->whereDate('issued_at', '<=', $dateTo));

        $summary = (clone $baseQuery)
            ->selectRaw("
                COUNT(*) as total_count,
                SUM(CASE WHEN status != 'void' THEN total_amount ELSE 0 END) as total_billed,
                SUM(CASE WHEN status != 'void' THEN paid_amount ELSE 0 END) as total_collected,
                SUM(CASE WHEN status IN ('unpaid', 'partial') THEN (total_amount - paid_amount) ELSE 0 END) as total_outstanding,
                SUM(CASE WHEN status IN ('unpaid', 'partial') THEN 1 ELSE 0 END) as open_count
            ")
            ->first();

        $invoices = (clone $baseQuery)
            ->with(['patient', 'branch', 'dentalRecord'])
            ->latest('issued_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('clinic.invoices.index', [
            'tenant' => $tenant,
            'invoices' => $invoices,
            'summary' => $summary,
            'search' => $search,
            'status' => $status,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        abort_unless(
            $request->user()->hasPermission('billing.manage', $tenant),
            403
        );

        $dentalRecord = null;
        $initialItems = [];

        if ($request->filled('dental_record_id')) {
            $dentalRecord = DentalRecord::query()
                ->where('tenant_id', $tenant->id)
                ->with(['patient', 'appointment', 'queue', 'items', 'invoice'])
                ->whereKey((int) $request->input('dental_record_id'))
                ->firstOrFail();

            $existingActive = Invoice::query()
                ->where('tenant_id', $tenant->id)
                ->where('dental_record_id', $dentalRecord->id)
                ->where('status', '!=', Invoice::STATUS_VOID)
                ->first();

            if ($existingActive) {
                return redirect()
                    ->route('clinic.invoices.show', $existingActive)
                    ->with('success', "Invoice {$existingActive->invoice_number} is already linked to this dental record.");
            }

            $initialItems = $this->billingService->itemsFromDentalRecord($dentalRecord);
        }

        $patients = Patient::query()
            ->where('tenant_id', $tenant->id)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'first_name', 'last_name', 'patient_number']);

        $branches = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_main']);

        $services = Service::query()
            ->where('tenant_id', $tenant->id)
            ->where('status', Service::STATUS_ACTIVE)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'category', 'price']);

        $today = Carbon::now($tenant->timezone ?: config('app.timezone'))->toDateString();

        return view('clinic.invoices.create', [
            'tenant' => $tenant,
            'dentalRecord' => $dentalRecord,
            'initialItems' => $initialItems,
            'patients' => $patients,
            'branches' => $branches,
            'services' => $services,
            'today' => $today,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $user = $request->user();

        abort_unless($user->hasPermission('billing.manage', $tenant), 403);

        $validated = $request->validate([
            'patient_id' => [
                'required',
                'integer',
                Rule::exists('patients', 'id')->where('tenant_id', $tenant->id),
            ],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('tenant_id', $tenant->id),
            ],
            'dental_record_id' => [
                'nullable',
                'integer',
                Rule::exists('dental_records', 'id')->where('tenant_id', $tenant->id),
            ],
            'appointment_id' => [
                'nullable',
                'integer',
                Rule::exists('appointments', 'id')->where('tenant_id', $tenant->id),
            ],
            'issued_at' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issued_at'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.dental_record_item_id' => ['nullable', 'integer'],
            'items.*.service_id' => [
                'nullable',
                'integer',
                Rule::exists('services', 'id')->where('tenant_id', $tenant->id),
            ],
            'items.*.name' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'items.*.tooth_number' => ['nullable', 'string', 'max:10'],
        ]);

        try {
            $invoice = $this->billingService->createInvoice(
                $tenant,
                $user,
                $validated,
                $validated['items']
            );
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->withErrors(['invoice' => $exception->getMessage()]);
        }

        return redirect()
            ->route('clinic.invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} created successfully.");
    }

    public function show(Request $request, Invoice $invoice): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless(
            $request->user()->hasPermission('billing.view', $tenant),
            403
        );

        abort_unless((int) $invoice->tenant_id === (int) $tenant->id, 404);

        $invoice->load([
            'patient',
            'branch',
            'dentalRecord.doctor',
            'appointment',
            'creator',
            'items',
            'payments.receiver',
        ]);

        return view('clinic.invoices.show', [
            'tenant' => $tenant,
            'invoice' => $invoice,
            'paymentMethods' => Payment::METHODS,
        ]);
    }

    public function recordPayment(Request $request, Invoice $invoice): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $user = $request->user();

        abort_unless($user->hasPermission('payments.process', $tenant), 403);
        abort_unless((int) $invoice->tenant_id === (int) $tenant->id, 404);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->billingService->recordPayment($invoice, $user, $validated);
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        $invoice->refresh();

        return redirect()
            ->route('clinic.invoices.show', $invoice)
            ->with(
                'success',
                $invoice->status === Invoice::STATUS_PAID
                    ? "Payment recorded. Invoice {$invoice->invoice_number} is now paid in full."
                    : 'Partial payment recorded successfully.'
            );
    }

    public function void(Request $request, Invoice $invoice): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $user = $request->user();

        abort_unless($user->hasPermission('billing.manage', $tenant), 403);
        abort_unless((int) $invoice->tenant_id === (int) $tenant->id, 404);

        try {
            $this->billingService->voidInvoice($invoice);
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['invoice' => $exception->getMessage()]);
        }

        return redirect()
            ->route('clinic.invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_number} has been voided.");
    }
}
