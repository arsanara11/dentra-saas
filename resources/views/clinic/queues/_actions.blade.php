{{--
    Queue action buttons for one ticket.

    Expects:
      $queue         App\Models\Queue
      $queueService  App\Services\Queue\QueueService

    The caller is responsible for checking the "queues.update" permission.
--}}
@php
    $actionLabels = [
        'call' => 'Call',
        'recall' => 'Recall',
        'serve' => 'Start Service',
        'complete' => 'Complete',
        'skip' => 'Skip',
        'no_show' => 'No-show',
        'cancel' => 'Cancel',
    ];

    $actionStyles = [
        'call' => 'bg-dentra-blue text-white shadow-sm hover:bg-dentra-blueDark',
        'serve' => 'bg-dentra-teal text-white shadow-sm hover:bg-[#238F84]',
        'complete' => 'bg-dentra-emerald text-white shadow-sm hover:bg-[#258552]',
        'recall' => 'bg-dentra-pale text-dentra-blueDark hover:bg-[#DCEEFF]',
        'skip' => 'bg-dentra-amberSoft text-[#B87414] hover:bg-[#FDE8C8]',
        'no_show' => 'border border-dentra-borderStrong bg-white text-dentra-secondary hover:bg-dentra-subtle',
        'cancel' => 'border border-[#F3CFD8] bg-white text-[#C23B53] hover:bg-dentra-dangerSoft',
    ];

    $actionsWithReason = ['skip', 'no_show', 'cancel'];
    $permanentActions = ['no_show', 'cancel'];
    $actionOrder = ['call', 'serve', 'complete', 'recall', 'skip', 'no_show', 'cancel'];

    $availableActions = array_values(array_intersect(
        $actionOrder,
        $queueService->availableActions($queue->status)
    ));

    $ticketPatientName = trim(($queue->patient->first_name ?? '') . ' ' . ($queue->patient->last_name ?? ''));
    $ticketContext = 'Ticket ' . $queue->ticket_number . ($ticketPatientName !== '' ? ' (' . $ticketPatientName . ')' : '');

    $activeTenantForActions = app(\App\Support\TenantContext::class)->get();
    $actorUser = auth()->user();
    $canCreateRecord = $actorUser && $actorUser->hasPermission('dental_records.create', $activeTenantForActions);
    $canUpdateRecord = $actorUser && $actorUser->hasPermission('dental_records.update', $activeTenantForActions);
    $canViewRecord = $actorUser && $actorUser->hasPermission('dental_records.view', $activeTenantForActions);
@endphp

@if ($queue->dentalRecord)
    @if ($canUpdateRecord && $queue->dentalRecord->isInProgress())
        <a
            href="{{ route('clinic.dental-records.edit', $queue->dentalRecord) }}"
            class="inline-flex min-h-[40px] items-center justify-center whitespace-nowrap rounded-[12px] bg-dentra-pale px-3.5 py-2 text-xs font-semibold text-dentra-blueDark transition-colors hover:bg-[#DCEEFF]"
        >
            Open Record
        </a>
    @elseif ($canViewRecord)
        <a
            href="{{ route('clinic.dental-records.show', $queue->dentalRecord) }}"
            class="inline-flex min-h-[40px] items-center justify-center whitespace-nowrap rounded-[12px] border border-dentra-borderStrong bg-white px-3.5 py-2 text-xs font-semibold text-dentra-ink transition-colors hover:bg-dentra-subtle"
        >
            View Record
        </a>
    @endif
@elseif ($queue->status === \App\Models\Queue::STATUS_SERVING && $canCreateRecord)
    <a
        href="{{ route('clinic.dental-records.create', ['queue_id' => $queue->id]) }}"
        class="inline-flex min-h-[40px] items-center justify-center whitespace-nowrap rounded-[12px] bg-dentra-blue px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-dentra-blueDark"
    >
        Write Record
    </a>
@endif

@forelse ($availableActions as $action)
    @php
        $needsDialog = in_array($action, $actionsWithReason, true);
        $isPermanent = in_array($action, $permanentActions, true);
    @endphp
    <form
        method="POST"
        action="{{ route('clinic.queues.action', ['queue' => $queue, 'action' => $action]) }}"
        @if ($needsDialog)
            data-confirm-title="{{ $actionLabels[$action] }} {{ $queue->ticket_number }}?"
            data-confirm-message="{{ $ticketContext }} will move to {{ strtolower($actionLabels[$action]) }}."
            data-confirm-warning="{{ $isPermanent ? 'This closes the ticket permanently. Cancelled appointment tickets return to their pre-check-in status.' : 'Skipped tickets can still be recalled later today.' }}"
            data-confirm-button="{{ $actionLabels[$action] }}"
            data-confirm-tone="{{ $isPermanent ? 'danger' : 'primary' }}"
            data-confirm-reason="true"
            data-confirm-reason-label="Reason for {{ strtolower($actionLabels[$action]) }} (optional)"
        @endif
    >
        @csrf
        <input type="hidden" name="reason" value="">

        <button
            type="submit"
            aria-label="{{ $actionLabels[$action] }} {{ $ticketContext }}"
            class="inline-flex min-h-[40px] items-center justify-center whitespace-nowrap rounded-[12px] px-3.5 py-2 text-xs font-semibold transition-colors {{ $actionStyles[$action] }}"
        >
            {{ $actionLabels[$action] }}
        </button>
    </form>
@empty
    <span class="text-xs font-medium text-dentra-muted">No actions</span>
@endforelse
