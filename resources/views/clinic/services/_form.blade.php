@php
    $currency = strtoupper($tenant->currency ?: 'IDR');
    $zeroDecimalCurrencies = ['IDR', 'JPY', 'KRW', 'VND'];
    $priceStep = in_array($currency, $zeroDecimalCurrencies, true) ? '1' : '0.01';
    $priceValue = old(
        'price',
        $service->exists
            ? (in_array($currency, $zeroDecimalCurrencies, true) ? (int) round((float) $service->price) : $service->price)
            : 0
    );
@endphp

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-2xl border border-red-300 bg-red-50 px-5 py-4 text-sm text-red-900">
        <p class="font-semibold">Please review the highlighted fields before saving:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-xs">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <section class="dentra-card p-6">
        <h2 class="text-base font-semibold text-dentra-ink">Service Details</h2>
        <p class="mt-0.5 text-xs text-dentra-secondary">
            Default duration fills appointment end times automatically; price provides the baseline rate.
        </p>

        <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="code" class="block text-sm font-medium text-dentra-ink">
                    Service code <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="code"
                    name="code"
                    type="text"
                    required
                    maxlength="32"
                    pattern="[A-Za-z0-9][A-Za-z0-9_-]*"
                    placeholder="e.g. SCALING-01"
                    value="{{ old('code', $service->code) }}"
                    aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                    aria-describedby="service-code-help"
                    class="dentra-input mt-1.5 uppercase @error('code') border-red-500 @enderror"
                >
                <p id="service-code-help" class="mt-1 text-xs text-dentra-secondary">
                    Stored in uppercase. Letters, numbers, hyphens, and underscores only.
                </p>
                @error('code')
                    <p role="alert" class="mt-1 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="name" class="block text-sm font-medium text-dentra-ink">
                    Service name <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    required
                    maxlength="150"
                    placeholder="e.g. Ultrasonic Scaling"
                    value="{{ old('name', $service->name) }}"
                    aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 @error('name') border-red-500 @enderror"
                >
                @error('name')
                    <p role="alert" class="mt-1 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="category" class="block text-sm font-medium text-dentra-ink">Category</label>
                <input
                    id="category"
                    name="category"
                    type="text"
                    maxlength="80"
                    list="service-categories"
                    placeholder="e.g. Preventive, Restorative"
                    value="{{ old('category', $service->category) }}"
                    class="dentra-input mt-1.5 @error('category') border-red-500 @enderror"
                >
                @if (! empty($categories))
                    <datalist id="service-categories">
                        @foreach ($categories as $category)
                            <option value="{{ $category }}"></option>
                        @endforeach
                    </datalist>
                @endif
                @error('category')
                    <p role="alert" class="mt-1 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-dentra-ink">
                    Status <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <select id="status" name="status" required class="dentra-input mt-1.5 @error('status') border-red-500 @enderror">
                    <option value="active" @selected(old('status', $service->status ?? 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $service->status ?? 'active') === 'inactive')>Inactive</option>
                </select>
                @error('status')
                    <p role="alert" class="mt-1 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="duration_minutes" class="block text-sm font-medium text-dentra-ink">
                    Default duration (minutes) <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="duration_minutes"
                    name="duration_minutes"
                    type="number"
                    inputmode="numeric"
                    min="5"
                    max="480"
                    step="1"
                    required
                    value="{{ old('duration_minutes', $service->duration_minutes ?? 30) }}"
                    aria-invalid="{{ $errors->has('duration_minutes') ? 'true' : 'false' }}"
                    aria-describedby="service-duration-help"
                    class="dentra-input mt-1.5 tabular-nums @error('duration_minutes') border-red-500 @enderror"
                >
                <p id="service-duration-help" class="mt-1 text-xs text-dentra-secondary">Between 5 and 480 minutes.</p>
                @error('duration_minutes')
                    <p role="alert" class="mt-1 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="price" class="block text-sm font-medium text-dentra-ink">
                    Price ({{ $currency }}) <span class="text-red-700" aria-hidden="true">*</span>
                </label>
                <input
                    id="price"
                    name="price"
                    type="number"
                    inputmode="decimal"
                    min="0"
                    max="9999999999"
                    step="{{ $priceStep }}"
                    required
                    value="{{ $priceValue }}"
                    aria-invalid="{{ $errors->has('price') ? 'true' : 'false' }}"
                    class="dentra-input mt-1.5 tabular-nums @error('price') border-red-500 @enderror"
                >
                @error('price')
                    <p role="alert" class="mt-1 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>

            <div class="md:col-span-2">
                <label for="description" class="block text-sm font-medium text-dentra-ink">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    maxlength="2000"
                    placeholder="Short clinical summary or patient preparation note"
                    class="dentra-input mt-1.5 @error('description') border-red-500 @enderror"
                >{{ old('description', $service->description) }}</textarea>
                @error('description')
                    <p role="alert" class="mt-1 text-xs font-medium text-red-800">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ route('clinic.services.index') }}" class="dentra-btn-secondary w-full sm:w-auto">
            Cancel
        </a>
        <button type="submit" class="dentra-btn-primary w-full sm:w-auto">
            {{ $submitLabel }}
        </button>
    </div>
</form>
