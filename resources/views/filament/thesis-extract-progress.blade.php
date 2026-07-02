<div
    x-data="{
        active: false,
        steps: [
            { label: 'Reading PDF file', done: false },
            { label: 'Extracting title', done: false },
            { label: 'Extracting authors', done: false },
            { label: 'Extracting supervisor', done: false },
            { label: 'Detecting academic year', done: false },
            { label: 'Finalising metadata', done: false },
        ],
        _timer: null,
        _safety: null,
        start() {
            this.active = true;
            this.steps.forEach((s) => (s.done = false));
            let i = 0;
            clearInterval(this._timer);
            this._timer = setInterval(() => {
                // Tick steps one by one; leave the last for the real finish.
                if (i < this.steps.length - 1) {
                    this.steps[i].done = true;
                    i++;
                } else {
                    clearInterval(this._timer);
                }
            }, 700);
            // Safety net: if the server never reports back within 45s, recover
            // by dispatching the finish event (so the form reappears too).
            clearTimeout(this._safety);
            this._safety = setTimeout(() => {
                window.dispatchEvent(new CustomEvent('thesis-extract-finished'));
            }, 45000);
        },
        finish() {
            clearInterval(this._timer);
            clearTimeout(this._safety);
            this.steps.forEach((s) => (s.done = true));
            // Brief pause so the user sees every tick, then hide the checklist.
            setTimeout(() => { this.active = false; }, 650);
        },
    }"
    x-on:livewire-upload-start.window="start()"
    x-on:livewire:upload-start.window="start()"
    x-on:thesis-extract-finished.window="finish()"
    x-on:livewire-upload-cancel.window="active = false"
    x-on:livewire-upload-error.window="active = false"
    x-show="active"
    x-cloak
    class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
>
    <div class="mb-5 flex items-center gap-3">
        <svg class="h-6 w-6 animate-spin text-primary-500" viewBox="0 0 24 24" fill="none">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
        <div>
            <p class="text-base font-semibold text-gray-950 dark:text-white">Reading the PDF with AI…</p>
            <p class="text-sm text-gray-500 dark:text-gray-400">Fields will fill in automatically when this finishes.</p>
        </div>
    </div>

    <ul class="space-y-3">
        <template x-for="step in steps" :key="step.label">
            <li class="flex items-center gap-3">
                {{-- Done: green check --}}
                <span
                    x-show="step.done"
                    class="flex h-6 w-6 items-center justify-center rounded-full bg-success-500/15 text-success-600 dark:text-success-400"
                >
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 010 1.42l-7.5 7.5a1 1 0 01-1.42 0l-3.5-3.5a1 1 0 111.42-1.42l2.79 2.79 6.79-6.79a1 1 0 011.42 0z" clip-rule="evenodd"></path>
                    </svg>
                </span>
                {{-- Pending: small spinner --}}
                <span
                    x-show="!step.done"
                    class="flex h-6 w-6 items-center justify-center"
                >
                    <svg class="h-4 w-4 animate-spin text-gray-300 dark:text-gray-600" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                </span>
                <span
                    class="text-sm transition-colors"
                    :class="step.done ? 'font-medium text-gray-950 dark:text-white' : 'text-gray-400 dark:text-gray-500'"
                    x-text="step.label"
                ></span>
            </li>
        </template>
    </ul>
</div>

<style>[x-cloak]{display:none !important;}</style>
