@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'py-1 bg-white dark:bg-slate-800', 'fixed' => false])

@php
$alignmentClasses = match ($align) {
    'left' => 'ltr:origin-top-left rtl:origin-top-right start-0',
    'top' => 'origin-top',
    default => 'ltr:origin-top-right rtl:origin-top-left end-0',
};

$widthClass = match ($width) {
    '48' => 'w-48',
    '56' => 'w-56',
    default => $width,
};
@endphp

<div
    class="relative"
    x-data="{
        open: false,
        fixedMode: @js((bool) $fixed),
        alignDir: @js($align),
        top: 0,
        left: 0,
        init() {
            if (!this.fixedMode) return;
            const onScroll = (e) => {
                if (this.open && this.$refs.panel && !this.$refs.panel.contains(e.target)) {
                    this.open = false;
                }
            };
            window.addEventListener('scroll', onScroll, { capture: true, passive: true });
        },
        toggle() {
            this.open = !this.open;
            if (this.open && this.fixedMode) {
                this.$nextTick(() => this.position());
            }
        },
        position() {
            if (!this.$refs.trigger || !this.$refs.panel) return;
            const rect = this.$refs.trigger.getBoundingClientRect();
            const panel = this.$refs.panel;
            const panelW = panel.offsetWidth || 224;
            const panelH = panel.offsetHeight || 280;
            const isRtl = document.documentElement.dir === 'rtl';

            let x = isRtl ? rect.left : (rect.right - panelW);
            if (this.alignDir === 'left') {
                x = isRtl ? (rect.right - panelW) : rect.left;
            }
            x = Math.max(8, Math.min(x, window.innerWidth - panelW - 8));

            let y = rect.bottom + 6;
            if (y + panelH > window.innerHeight - 12 && rect.top - panelH - 6 > 12) {
                y = rect.top - panelH - 6;
            }
            y = Math.max(8, Math.min(y, window.innerHeight - panelH - 8));

            this.left = x;
            this.top = y;
        }
    }"
    @click.outside="open = false"
    @close.stop="open = false"
    @resize.window="open = false"
>
    <div x-ref="trigger" @click="toggle()">
        {{ $trigger }}
    </div>

    <div x-ref="panel"
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        @if ($fixed)
            :style="`top: ${top}px; left: ${left}px;`"
            class="fixed z-[60] {{ $widthClass }} max-h-[70vh] overflow-y-auto kanban-scroll rounded-xl shadow-xl"
        @else
            class="absolute z-50 mt-2 {{ $widthClass }} rounded-xl shadow-lg {{ $alignmentClasses }}"
        @endif
        style="display: none;"
        @click="open = false"
    >
        <div class="rounded-xl ring-1 ring-black/5 dark:ring-slate-700 {{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</div>
