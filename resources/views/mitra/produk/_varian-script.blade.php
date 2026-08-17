<script>
(function () {
    let groupIndex = 0;

    function varianRow(groupIdx, varIdx, nama, tambahHarga, subopsi) {
        const subopsiText = Array.isArray(subopsi) ? subopsi.join(', ') : '';
        const wrap = document.createElement('div');
        wrap.className = 'mt-2 varian-row';
        wrap.innerHTML = `
            <div class="flex items-center gap-2">
                <input type="text" name="varian_groups[${groupIdx}][varians][${varIdx}][nama]"
                       value="${nama ?? ''}"
                       placeholder="Keju"
                       class="flex-1 px-3 py-2 rounded-lg border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition">
                <div class="relative w-32">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400 font-medium pointer-events-none">+Rp</span>
                    <input type="number" name="varian_groups[${groupIdx}][varians][${varIdx}][tambah_harga]"
                           value="${tambahHarga ?? 0}"
                           placeholder="0"
                           min="0"
                           step="500"
                           class="w-full pl-9 pr-2 py-2 rounded-lg border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition">
                </div>
                <button type="button" class="text-red-500 hover:text-red-700 text-xs font-semibold px-2" onclick="this.closest('.varian-row').remove()">
                    Hapus
                </button>
            </div>
            <input type="text" name="varian_groups[${groupIdx}][varians][${varIdx}][subopsi_text]"
                   value="${subopsiText.replace(/"/g, '&quot;')}"
                   placeholder="Sub-opsi (pisah koma), harga opsional pakai =, mis: 1 sendok, Extra cabe=5000"
                   class="mt-1.5 w-full px-3 py-1.5 rounded-lg border border-dashed border-slate-200 text-xs text-slate-600 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition">
        `;
        return wrap;
    }

    function groupBlock(groupIdx, data) {
        data = data || {};
        const box = document.createElement('div');
        box.className = 'border border-slate-200 rounded-xl p-4 mb-4';
        box.dataset.groupIdx = groupIdx;

        box.innerHTML = `
            <div class="flex items-start gap-3 mb-3">
                <div class="flex-1">
                    <input type="text" name="varian_groups[${groupIdx}][nama]"
                           value="${data.nama ?? ''}"
                           placeholder="Topping"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm font-semibold focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition">
                </div>
                <button type="button" class="text-red-500 hover:text-red-700 text-xs font-semibold px-2 py-2" onclick="this.closest('[data-group-idx]').remove()">
                    Hapus Grup
                </button>
            </div>

            <div class="flex items-center gap-4 mb-3">
                <label class="flex items-center gap-1.5 text-xs text-slate-600">
                    <input type="checkbox" name="varian_groups[${groupIdx}][wajib]" value="1" ${data.wajib ? 'checked' : ''}
                           class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    Wajib pilih
                </label>
                <label class="flex items-center gap-1.5 text-xs text-slate-600">
                    Maks pilih
                    <input type="number" name="varian_groups[${groupIdx}][maks_pilih]" value="${data.maks_pilih ?? 1}" min="1"
                           class="w-16 px-2 py-1 rounded-lg border border-slate-200 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100 outline-none transition">
                </label>
            </div>

            <div class="mb-3">
                <p class="text-xs text-slate-500 mb-1.5">Cara hitung harga varian di grup ini</p>
                <div class="flex items-center gap-2">
                    <label class="flex-1 flex items-center justify-center gap-1 text-xs font-medium px-3 py-1.5 rounded-lg border cursor-pointer transition
                                   ${(data.tipe_harga ?? 'tambahan') === 'tambahan' ? 'bg-emerald-600 border-emerald-600 text-white' : 'bg-white border-slate-200 text-slate-600'}">
                        <input type="radio" name="varian_groups[${groupIdx}][tipe_harga]" value="tambahan"
                               ${(data.tipe_harga ?? 'tambahan') === 'tambahan' ? 'checked' : ''}
                               class="sr-only" onchange="window.setTipeHarga(this)">
                        Tambahan (mis. topping)
                    </label>
                    <label class="flex-1 flex items-center justify-center gap-1 text-xs font-medium px-3 py-1.5 rounded-lg border cursor-pointer transition
                                   ${data.tipe_harga === 'ganti' ? 'bg-emerald-600 border-emerald-600 text-white' : 'bg-white border-slate-200 text-slate-600'}">
                        <input type="radio" name="varian_groups[${groupIdx}][tipe_harga]" value="ganti"
                               ${data.tipe_harga === 'ganti' ? 'checked' : ''}
                               class="sr-only" onchange="window.setTipeHarga(this)">
                        Timpa harga asli (mis. ukuran)
                    </label>
                </div>
                <p class="mt-1 text-[11px] text-slate-400">"Timpa harga asli" mengganti harga dasar produk dengan harga varian yang dipilih, bukan menambahkannya.</p>
            </div>

            <div class="varian-rows"></div>

            <button type="button" class="text-xs font-semibold text-emerald-700 mt-1" onclick="window.tambahVarian(this)">
                + Tambah Varian
            </button>
        `;

        const rowsContainer = box.querySelector('.varian-rows');
        let varIdx = 0;
        (data.varians || []).forEach((v) => {
            rowsContainer.appendChild(varianRow(groupIdx, varIdx, v.nama, v.tambah_harga, v.subopsi));
            varIdx++;
        });
        box.dataset.varIdx = varIdx;

        return box;
    }

    window.tambahGrupVarian = function (data) {
        const container = document.getElementById('varian-groups');
        container.appendChild(groupBlock(groupIndex, data));
        groupIndex++;
    };

    window.setTipeHarga = function (radio) {
        const group = radio.closest('[data-group-idx]');
        group.querySelectorAll('input[type="radio"][name$="[tipe_harga]"]').forEach((r) => {
            const label = r.closest('label');
            if (r.checked) {
                label.classList.add('bg-emerald-600', 'border-emerald-600', 'text-white');
                label.classList.remove('bg-white', 'border-slate-200', 'text-slate-600');
            } else {
                label.classList.remove('bg-emerald-600', 'border-emerald-600', 'text-white');
                label.classList.add('bg-white', 'border-slate-200', 'text-slate-600');
            }
        });
    };

    window.tambahVarian = function (btn) {
        const box = btn.closest('[data-group-idx]');
        const groupIdx = box.dataset.groupIdx;
        let varIdx = parseInt(box.dataset.varIdx, 10) || 0;
        box.querySelector('.varian-rows').appendChild(varianRow(groupIdx, varIdx));
        box.dataset.varIdx = varIdx + 1;
    };

    // Prefill (edit.blade.php mengisi window.__varianGroupsExisting sebelum partial ini di-include)
    if (Array.isArray(window.__varianGroupsExisting)) {
        window.__varianGroupsExisting.forEach((g) => window.tambahGrupVarian(g));
    }
})();
</script>
