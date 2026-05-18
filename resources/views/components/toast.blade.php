{{--
  Toast notification — sticky pojok kanan atas, auto-dismiss.

  Dispatch dari mana saja via window helper:
    window.toast.success('Order tersimpan')
    window.toast.error('Gagal load peta', { title: 'Peta error' })
    window.toast.warning('Saldo tipis', { duration: 8000 })
    window.toast.info('Mitra baru join')

  Atau via custom event langsung:
    window.dispatchEvent(new CustomEvent('toast', { detail: { message, type, title } }))

  Multiple toast stack vertical, auto-remove setelah duration (default 4 detik).
--}}
<div x-data="toastManager()"
     @@toast.window="add($event.detail)"
     class="fixed top-4 right-4 z-[60] flex flex-col gap-2 pointer-events-none">
    <template x-for="t in toasts" :key="t.id">
        <div x-show="true"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-x-4"
             x-transition:enter-end="opacity-100 translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0 translate-x-4"
             :class="{
                 'bg-emerald-50 border-emerald-200 text-emerald-800': t.type === 'success',
                 'bg-red-50 border-red-200 text-red-800': t.type === 'error',
                 'bg-amber-50 border-amber-200 text-amber-800': t.type === 'warning',
                 'bg-navy-50 border-navy-200 text-navy-800': t.type === 'info',
             }"
             class="min-w-[280px] max-w-md pointer-events-auto rounded-xl border shadow-lg p-4 flex items-start gap-3">

            <div class="flex-shrink-0 mt-0.5">
                <template x-if="t.type === 'success'">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </template>
                <template x-if="t.type === 'error'">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </template>
                <template x-if="t.type === 'warning'">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86a2 2 0 001.74-3L13.74 4a2 2 0 00-3.48 0L3.34 16a2 2 0 001.73 3z"/>
                    </svg>
                </template>
                <template x-if="t.type === 'info'">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </template>
            </div>

            <div class="flex-1 min-w-0">
                <p x-show="t.title" x-text="t.title" class="font-bold text-sm"></p>
                <p x-text="t.message" class="text-sm" :class="{ 'mt-0.5': t.title }"></p>
            </div>

            <button type="button" @@click="remove(t.id)"
                    class="flex-shrink-0 hover:opacity-70 transition"
                    aria-label="Tutup notifikasi">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </template>
</div>

@once
@push('scripts')
<script>
window.toastManager = function () {
    return {
        toasts: [],
        add(detail) {
            const id = Date.now() + Math.random();
            const toast = {
                id,
                type: detail.type || 'info',
                title: detail.title || '',
                message: detail.message || '',
                duration: detail.duration ?? 4000,
            };
            this.toasts.push(toast);
            if (toast.duration > 0) {
                setTimeout(() => this.remove(id), toast.duration);
            }
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        },
    };
};

// Global helper — dispatch via window event supaya bisa dipanggil dari mana
// saja (JS file lain, inline script, Alpine component, dll).
window.toast = function (message, options = {}) {
    window.dispatchEvent(new CustomEvent('toast', {
        detail: {
            message,
            type: options.type || 'info',
            title: options.title,
            duration: options.duration,
        },
    }));
};

window.toast.success = (msg, opts = {}) => window.toast(msg, { ...opts, type: 'success' });
window.toast.error   = (msg, opts = {}) => window.toast(msg, { ...opts, type: 'error' });
window.toast.warning = (msg, opts = {}) => window.toast(msg, { ...opts, type: 'warning' });
window.toast.info    = (msg, opts = {}) => window.toast(msg, { ...opts, type: 'info' });
</script>
@endpush
@endonce
