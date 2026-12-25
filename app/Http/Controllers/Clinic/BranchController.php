<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function __construct(
        protected TenantContext $tenantContext
    ) {}

    public function index(Request $request): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('branches.view', $tenant), 403);

        $branches = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get();

        return view('clinic.branches.index', [
            'tenant' => $tenant,
            'branches' => $branches,
        ]);
    }

    public function create(Request $request): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('branches.manage', $tenant), 403);

        return view('clinic.branches.create', [
            'tenant' => $tenant,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('branches.manage', $tenant), 403);

        $validated = $this->validateBranch($request, $tenant->id);
        $isMain = $request->boolean('is_main');

        DB::transaction(function () use ($tenant, $validated, $isMain) {
            $hasAny = Branch::query()->where('tenant_id', $tenant->id)->exists();
            $shouldBeMain = $isMain || ! $hasAny;

            if ($shouldBeMain) {
                Branch::query()
                    ->where('tenant_id', $tenant->id)
                    ->update(['is_main' => false]);
            }

            Branch::create([
                ...$validated,
                'tenant_id' => $tenant->id,
                'code' => strtoupper(trim($validated['code'])),
                'timezone' => $validated['timezone'] ?: ($tenant->timezone ?: 'Asia/Jakarta'),
                'is_main' => $shouldBeMain,
            ]);
        });

        return redirect()
            ->route('clinic.branches.index')
            ->with('success', 'Branch created successfully.');
    }

    public function edit(Request $request, Branch $branch): View
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('branches.manage', $tenant), 403);
        abort_unless((int) $branch->tenant_id === (int) $tenant->id, 404);

        return view('clinic.branches.edit', [
            'tenant' => $tenant,
            'branch' => $branch,
        ]);
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('branches.manage', $tenant), 403);
        abort_unless((int) $branch->tenant_id === (int) $tenant->id, 404);

        $validated = $this->validateBranch($request, $tenant->id, $branch->id);
        $wantsMain = $request->boolean('is_main');

        if ($branch->is_main && ! $wantsMain) {
            $hasAnotherMain = Branch::query()
                ->where('tenant_id', $tenant->id)
                ->whereKeyNot($branch->id)
                ->where('is_main', true)
                ->exists();

            if (! $hasAnotherMain) {
                return back()
                    ->withInput()
                    ->withErrors(['is_main' => 'Assign another branch as main before unsetting this main branch.']);
            }
        }

        if ($branch->is_main && ($validated['status'] ?? 'active') !== 'active') {
            return back()
                ->withInput()
                ->withErrors(['status' => 'The main branch must remain active.']);
        }

        DB::transaction(function () use ($tenant, $branch, $validated, $wantsMain) {
            if ($wantsMain) {
                Branch::query()
                    ->where('tenant_id', $tenant->id)
                    ->whereKeyNot($branch->id)
                    ->update(['is_main' => false]);
            }

            $branch->update([
                ...$validated,
                'code' => strtoupper(trim($validated['code'])),
                'timezone' => $validated['timezone'] ?: ($tenant->timezone ?: 'Asia/Jakarta'),
                'is_main' => $wantsMain,
            ]);
        });

        return redirect()
            ->route('clinic.branches.index')
            ->with('success', 'Branch updated successfully.');
    }

    public function destroy(Request $request, Branch $branch): RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        abort_unless($request->user()->hasPermission('branches.manage', $tenant), 403);
        abort_unless((int) $branch->tenant_id === (int) $tenant->id, 404);

        $branchCount = Branch::query()
            ->where('tenant_id', $tenant->id)
            ->count();

        if ($branchCount <= 1) {
            return back()->withErrors([
                'branch' => 'A clinic must have at least one branch.',
            ]);
        }

        if ($branch->is_main) {
            return back()->withErrors([
                'branch' => 'Set another branch as the main branch before deleting this one.',
            ]);
        }

        $branch->delete();

        return redirect()
            ->route('clinic.branches.index')
            ->with('success', 'Branch deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateBranch(Request $request, int $tenantId, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('branches', 'code')
                    ->where('tenant_id', $tenantId)
                    ->ignore($ignoreId),
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }
}
