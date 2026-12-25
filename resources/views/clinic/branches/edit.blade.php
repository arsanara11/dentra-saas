<x-app-layout title="Edit Branch">
    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-dentra-blue">Clinic Locations</p>
            <h1 class="mt-1.5 text-3xl font-bold tracking-[-0.035em] text-dentra-ink">Edit {{ $branch->name }}</h1>
            <p class="mt-1 text-sm text-dentra-secondary">Update branch address, code, timezone, and status.</p>
        </div>

        <form method="POST" action="{{ route('clinic.branches.update', $branch) }}">
            @csrf
            @method('PUT')
            @include('clinic.branches._form')
        </form>
    </div>
</x-app-layout>
