<x-app-layout title="Clinic Branches">
    <div class="space-y-6">
        <section class="dentra-hero-card p-6 sm:p-8">
            <div class="pointer-events-none absolute inset-y-0 right-0 w-[34%] overflow-hidden" aria-hidden="true">
                <div class="absolute -right-20 -top-24 h-72 w-72 rounded-full bg-[#EAF4FF]/80"></div>
                <div class="absolute right-8 top-10 h-44 w-44 rounded-full bg-[#F2F8FF]"></div>
            </div>

            <div class="relative z-10 flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Clinic Locations</p>
                    <h1 class="mt-1.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink sm:text-[36px]">Branches</h1>
                    <p class="mt-1.5 max-w-xl text-sm text-dentra-secondary">
                        Manage clinic locations, branch codes, operating timezones, and your main branch assignment.
                    </p>
                </div>

                @canDent('branches.manage')
                    <a href="{{ route('clinic.branches.create') }}" class="dentra-btn-primary w-full px-6 sm:w-auto">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                        </svg>
                        <span>Add Branch</span>
                    </a>
                @endcanDent
            </div>
        </section>

        @if ($errors->any())
            <div role="alert" class="rounded-[20px] border border-[#F3CFD8] bg-dentra-dangerSoft px-5 py-4 text-sm text-[#A62E44]">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($branches as $branch)
                <article class="dentra-card flex flex-col justify-between p-6">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-bold text-dentra-ink">{{ $branch->name }}</h2>
                                    @if ($branch->is_main)
                                        <span class="rounded-full bg-dentra-pale px-2.5 py-0.5 text-[11px] font-bold text-dentra-blueDark">Main</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-xs font-semibold text-dentra-muted tabular-nums">{{ $branch->code }} · {{ $branch->timezone }}</p>
                            </div>
                            <x-status-badge :status="$branch->status" />
                        </div>

                        <dl class="mt-4 space-y-2 text-xs text-dentra-secondary">
                            @if ($branch->address || $branch->city)
                                <div>
                                    <dt class="sr-only">Address</dt>
                                    <dd>{{ collect([$branch->address, $branch->city, $branch->province])->filter()->implode(', ') }}</dd>
                                </div>
                            @endif
                            @if ($branch->phone)
                                <div class="tabular-nums">Phone: {{ $branch->phone }}</div>
                            @endif
                            @if ($branch->email)
                                <div>Email: {{ $branch->email }}</div>
                            @endif
                        </dl>
                    </div>

                    @canDent('branches.manage')
                        <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-dentra-border pt-4">
                            <a href="{{ route('clinic.branches.edit', $branch) }}" class="dentra-btn-soft">Edit Branch</a>

                            @if (! $branch->is_main && $branches->count() > 1)
                                <form
                                    method="POST"
                                    action="{{ route('clinic.branches.destroy', $branch) }}"
                                    data-confirm-title="Delete {{ $branch->name }}?"
                                    data-confirm-message="This archives the branch from active clinic selection."
                                    data-confirm-warning="Historical appointments and tickets remain preserved."
                                    data-confirm-button="Delete Branch"
                                    data-confirm-tone="danger"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-[40px] items-center rounded-[12px] border border-[#F3CFD8] bg-white px-3.5 py-2 text-xs font-semibold text-[#C23B53] hover:bg-dentra-dangerSoft">
                                        Delete
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endcanDent
                </article>
            @endforeach
        </div>
    </div>
</x-app-layout>
