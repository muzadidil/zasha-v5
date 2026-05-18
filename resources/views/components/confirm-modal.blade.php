{{--
  Confirm dialog modal — promise-based replacement untuk native confirm().

  Pakai dari mana saja:
    const ok = await window.confirmDialog('Hapus alamat ini?', {
        title: 'Hapus Alamat',
        type: 'danger',
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
    });
    if (ok) { ... }

  Type: 'danger' (merah, untuk delete/cancel), 'warning' (amber), 'info' (navy, default).

  Bukan blocking — caller harus await Promise. Untuk pengganti onsubmit="return confirm()"
  pattern: ganti dengan @click yang panggil confirmDialog lalu form.submit() manual.
--}}
<div x-data="confirmModal()"
     @@confirm.window="open($event.detail)"
     x-show="visible"
     x-transition.opacity
     @@keydown.escape.window="visible && cancel()"
     class="fixed inset-0 z-[55] bg-black/60 flex items-center justify-center p-4"
     style="display: none;">
    <div @@click.outside="cancel"
         x-show="visible"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <div class="flex items-start gap-4 mb-5">
            <div :class="{
                    'bg-red-50 text-red-600': type === 'danger',
                    'bg-amber-50 text-amber-600': type === 'warning',
                    'bg-navy-50 text-navy-600': type === 'info',
                 }"
                 class="w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0">
                <template x-if="type === 'danger'">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01M5.07 19h13.86a2 2 0 001.74-3L13.74 4a2 2 0 00-3.48 0L3.34 16a2 2 0 001.73 3z"/>
                    </svg>
                </template>
                <template x-if="type === 'warning'">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01M5.07 19h13.86a2 2 0 001.74-3L13.74 4a2 2 0 00-3.48 0L3.34 16a2 2 0 001.73 3z"/>
                    </svg>
                </template>
                <template x-if="type === 'info'">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </template>
            </div>
            <div class="flex-1 min-w-0">
                <h3 x-text="title" class="font-bold text-navy-800 text-lg mb-1"></h3>
                <p x-text="message" class="text-slate-600 text-sm leading-relaxed"></p>
            </div>
        </div>

        <div class="flex gap-2 justify-end">
            <button type="button" @@click="cancel"
                    class="px-4 py-2.5 border border-slate-200 rounded-xl font-semibold text-slate-600 hover:bg-slate-50 transition">
                <span x-text="cancelText"></span>
            </button>
            <button type="button" @@click="confirm"
                    :class="{
                        'bg-red-600 hover:bg-red-700': type === 'danger',
                        'bg-amber-600 hover:bg-amber-700': type === 'warning',
                        'bg-navy-700 hover:bg-navy-800': type === 'info',
                    }"
                    class="px-4 py-2.5 text-white rounded-xl font-semibold transition">
                <span x-text="confirmText"></span>
            </button>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
window.confirmModal = function () {
    return {
        visible: false,
        type: 'info',
        title: '',
        message: '',
        confirmText: 'OK',
        cancelText: 'Batal',
        _resolve: null,

        open(detail) {
            this.type = detail.type || 'info';
            this.title = detail.title || 'Konfirmasi';
            this.message = detail.message || '';
            this.confirmText = detail.confirmText || 'OK';
            this.cancelText = detail.cancelText || 'Batal';
            this._resolve = detail.resolve;
            this.visible = true;
        },
        confirm() {
            this.visible = false;
            if (this._resolve) {
                const r = this._resolve;
                this._resolve = null;
                r(true);
            }
        },
        cancel() {
            this.visible = false;
            if (this._resolve) {
                const r = this._resolve;
                this._resolve = null;
                r(false);
            }
        },
    };
};

// Promise-based global helper — Pengganti native confirm().
//   const ok = await window.confirmDialog('Yakin?', { type: 'danger' });
window.confirmDialog = function (message, options = {}) {
    return new Promise((resolve) => {
        window.dispatchEvent(new CustomEvent('confirm', {
            detail: {
                message,
                title: options.title || 'Konfirmasi',
                type: options.type || 'info',
                confirmText: options.confirmText || 'OK',
                cancelText: options.cancelText || 'Batal',
                resolve,
            },
        }));
    });
};
</script>
@endpush
@endonce
