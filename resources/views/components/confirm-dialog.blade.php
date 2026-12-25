<div
    x-data="{
        open: false,
        title: '',
        message: '',
        warning: '',
        confirmLabel: 'Confirm',
        cancelLabel: 'Cancel',
        tone: 'danger',
        showReason: false,
        reasonLabel: 'Reason (optional)',
        reasonPlaceholder: 'Add a short note for the activity log...',
        reason: '',
        targetForm: null,
        opener: null,
        submitting: false,

        openDialog(detail) {
            this.opener = document.activeElement;
            this.title = detail.title || 'Confirm action';
            this.message = detail.message || '';
            this.warning = detail.warning || '';
            this.confirmLabel = detail.confirmLabel || 'Confirm';
            this.cancelLabel = detail.cancelLabel || 'Cancel';
            this.tone = detail.tone || 'danger';
            this.showReason = Boolean(detail.showReason);
            this.reasonLabel = detail.reasonLabel || 'Reason (optional)';
            this.reasonPlaceholder = detail.reasonPlaceholder || 'Add a short note for the activity log...';
            this.reason = '';
            this.targetForm = detail.form || null;
            this.submitting = false;
            this.open = true;
            document.body.classList.add('overflow-hidden');

            this.$nextTick(() => {
                if (this.showReason && this.$refs.reasonInput) {
                    this.$refs.reasonInput.focus();
                } else if (this.$refs.confirmButton) {
                    this.$refs.confirmButton.focus();
                }
            });
        },

        closeDialog() {
            if (this.submitting) return;
            this.open = false;
            document.body.classList.remove('overflow-hidden');
            this.$nextTick(() => {
                if (this.opener && typeof this.opener.focus === 'function') {
                    this.opener.focus();
                }
            });
        },

        confirmAction() {
            if (!this.targetForm || this.submitting) return;
            this.submitting = true;
            if (this.showReason) {
                const input = this.targetForm.querySelector('input[name=\'reason\']');
                if (input) {
                    input.value = this.reason.trim();
                }
            }
            this.targetForm.dataset.confirmed = 'true';
            this.targetForm.submit();
        }
    }"
    x-on:dentra:confirm.window="openDialog($event.detail)"
    x-on:keydown.escape.window="if (open) closeDialog()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="dentra-confirm-title"
    aria-describedby="dentra-confirm-desc"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-[#1B263B]/40 backdrop-blur-[2px]"
        x-on:click="closeDialog()"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2 scale-[0.98]"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-2 scale-[0.98]"
        class="relative z-10 w-full max-w-md rounded-[26px] border border-dentra-border bg-white p-6 shadow-soft"
        x-on:click.stop
    >
        <div class="flex items-start justify-between gap-4">
            <h2 id="dentra-confirm-title" class="text-lg font-semibold text-dentra-ink" x-text="title"></h2>
            <button
                type="button"
                x-on:click="closeDialog()"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-dentra-secondary hover:bg-dentra-subtle hover:text-dentra-ink"
                aria-label="Close dialog"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <p id="dentra-confirm-desc" class="mt-2 text-sm leading-6 text-dentra-secondary" x-text="message"></p>

        <template x-if="warning">
            <div class="mt-3 rounded-[14px] border border-[#F5DFC2] bg-[#FFF4E4] px-3.5 py-2.5 text-xs font-medium text-[#9A5E10]" x-text="warning"></div>
        </template>

        <template x-if="showReason">
            <div class="mt-4">
                <label for="dentra-confirm-reason" class="block text-sm font-medium text-dentra-ink" x-text="reasonLabel"></label>
                <textarea
                    id="dentra-confirm-reason"
                    x-ref="reasonInput"
                    x-model="reason"
                    rows="2"
                    maxlength="255"
                    :placeholder="reasonPlaceholder"
                    class="dentra-input mt-1.5"
                ></textarea>
                <div class="mt-1 flex justify-end text-xs text-dentra-muted">
                    <span x-text="`${reason.length}/255`"></span>
                </div>
            </div>
        </template>

        <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
            <button
                type="button"
                x-on:click="closeDialog()"
                :disabled="submitting"
                class="dentra-btn-secondary w-full sm:w-auto"
                x-text="cancelLabel"
            ></button>
            <button
                type="button"
                x-ref="confirmButton"
                x-on:click="confirmAction()"
                :disabled="submitting"
                :class="tone === 'danger' ? 'dentra-btn-danger w-full sm:w-auto' : 'dentra-btn-primary w-full sm:w-auto'"
            >
                <span x-text="submitting ? 'Processing...' : confirmLabel"></span>
            </button>
        </div>
    </div>
</div>
