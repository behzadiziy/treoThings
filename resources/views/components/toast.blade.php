<div
    x-data="{
        toasts: [],
        add(detail) {
            const payload = Array.isArray(detail) ? detail[0] : detail;
            const id = Date.now() + Math.random();
            const message = payload?.message ?? 'Done';
            const type = payload?.type ?? 'success';
            this.toasts.push({ id, message, type });
            setTimeout(() => {
                this.toasts = this.toasts.filter(t => t.id !== id);
            }, 3500);
        },
        dismiss(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-on:toast.window="add($event.detail)"
    class="fixed bottom-4 end-4 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none px-4 sm:px-0"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-2"
            class="pointer-events-auto flex items-center justify-between gap-3 rounded-xl px-4 py-3 text-sm font-medium shadow-lg ring-1 backdrop-blur-sm"
            :class="{
                'bg-emerald-600 text-white ring-emerald-500/40': toast.type === 'success',
                'bg-rose-600 text-white ring-rose-500/40': toast.type === 'error',
                'bg-slate-800 text-slate-100 ring-slate-700 dark:bg-slate-700': toast.type === 'info'
            }"
            role="status"
        >
            <span x-text="toast.message"></span>
            <button type="button" @click="dismiss(toast.id)" class="opacity-75 hover:opacity-100 transition">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="size-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </template>
</div>
