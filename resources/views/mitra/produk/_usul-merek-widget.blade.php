{{--
| Partial: form ringkas "usul merek baru" — dipakai merek-index.blade.php
| (sub-tugas 3.5). BEDA dari widget picker merek di master-usul.blade.php
| (dropdown pilih + opsi usul inline, punya Alpine.data('usulMerekPicker')
| sendiri) — partial ini standalone, cuma nama + submit, dipakai di
| halaman yang memang fokus ke Merek. Sengaja TIDAK di-merge jadi 1
| komponen karena UX beda konteks (satu bagian dari form produk, satu
| berdiri sendiri).
|
| Wajib: $usulMerekUrl (route produk.master.usul-merek, domain-aware).
--}}
<div x-data="{
        nama: '',
        loading: false,
        pesan: '',
        sukses: false,
        async kirim() {
            const nama = this.nama.trim();
            if (nama === '') return;
            this.loading = true;
            try {
                const res = await fetch('{{ $usulMerekUrl }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content ?? '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ nama }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.pesan = data.message ?? 'Gagal mengirim usulan.';
                    this.sukses = false;
                    return;
                }
                this.pesan = data.message;
                this.sukses = true;
                this.nama = '';
                setTimeout(() => window.location.reload(), 1200);
            } catch (e) {
                this.pesan = 'Gagal mengirim usulan, coba lagi.';
                this.sukses = false;
            } finally {
                this.loading = false;
            }
        },
     }"
     class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
    <h3 class="text-sm font-bold text-navy-800 mb-1">Usul Merek Baru</h3>
    <p class="text-xs text-slate-500 mb-3">Belum ketemu merek yang kamu cari? Usulkan di sini, admin akan review dulu.</p>

    <div class="flex gap-2">
        <input type="text" x-model="nama" @keydown.enter.prevent="kirim()" maxlength="100"
               placeholder="Nama merek, mis. Sabun Giv"
               class="flex-1 px-3 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition">
        <button type="button" @click="kirim()" :disabled="loading"
                class="shrink-0 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-sm font-semibold px-5 rounded-xl transition">
            <span x-show="!loading">Kirim</span>
            <span x-show="loading">...</span>
        </button>
    </div>

    <p x-show="pesan" x-cloak class="text-xs mt-2" :class="sukses ? 'text-emerald-700' : 'text-red-600'" x-text="pesan"></p>
</div>
