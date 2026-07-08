@extends('layouts.mitra')

@section('title', 'Alamat Tersimpan — Mitra Zasha.online')

@section('content')

<section class="min-h-screen pb-12">
  <div class="max-w-2xl mx-auto px-4 sm:px-6 pt-6"
       x-data="mitraAlamatManager()">

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-extrabold text-navy-800">Alamat Tersimpan</h1>
        <p class="text-sm text-slate-500 mt-0.5">Home base atau pos mangkal kamu sebagai mitra.</p>
      </div>
      @if ($alamats->count() < 5)
        <button type="button" @click="openAdd()"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700 transition shadow-sm">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
          Tambah Alamat
        </button>
      @endif
    </div>

    {{-- Flash messages — banner inline (toast auto-fire via layouts.public juga) --}}
    @if (session('success'))
      <div class="bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 p-4 rounded-r-lg mb-5 text-sm font-medium">
        {{ session('success') }}
      </div>
    @endif
    @if (session('error'))
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">
        {{ session('error') }}
      </div>
    @endif
    @if ($errors->any())
      <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg mb-5 text-sm">
        <p class="font-bold mb-1">Periksa form:</p>
        <ul class="list-disc list-inside space-y-0.5">
          @foreach ($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    {{-- Empty state --}}
    @if ($alamats->isEmpty())
      <div class="bg-white rounded-3xl border-2 border-dashed border-slate-200 p-10 text-center">
        <div class="w-16 h-16 rounded-2xl bg-emerald-50 flex items-center justify-center mx-auto mb-4">
          <svg class="w-8 h-8 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <p class="text-navy-800 font-bold mb-1">Belum ada alamat tersimpan</p>
        <p class="text-slate-500 text-sm mb-5">Tambah alamat home base supaya nanti gampang waktu nentuin radius order.</p>
        <button type="button" @click="openAdd()"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold hover:bg-emerald-700 transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
          Tambah Alamat Pertama
        </button>
      </div>
    @else
      {{-- List alamat --}}
      <div class="space-y-3">
        @foreach ($alamats as $al)
          <div class="bg-white rounded-2xl shadow-sm border {{ $al->is_default ? 'border-emerald-300 ring-2 ring-emerald-100' : 'border-slate-100' }} p-4">
            <div class="flex items-start gap-3">
              {{-- Icon --}}
              <div class="w-10 h-10 rounded-xl {{ $al->is_default ? 'bg-emerald-700' : 'bg-slate-100' }} flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 {{ $al->is_default ? 'text-gold-400' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              </div>

              {{-- Content --}}
              <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <p class="font-bold text-navy-800 text-sm">{{ $al->label }}</p>
                  @if ($al->is_default)
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Default</span>
                  @endif
                </div>
                <p class="text-sm text-slate-600 mt-0.5 leading-snug">{{ $al->alamat }}</p>
                @if ($al->lokasi_lat && $al->lokasi_lng)
                  <p class="text-[10px] text-slate-400 mt-1">📍 {{ number_format($al->lokasi_lat, 5) }}, {{ number_format($al->lokasi_lng, 5) }}</p>
                @endif
              </div>

              {{-- Actions --}}
              <div class="flex gap-1.5 flex-shrink-0">
                @if (! $al->is_default)
                  <form method="POST" action="{{ route('mitra.alamat.default', $al->id) }}" class="inline">
                    @csrf
                    <button type="submit" title="Jadikan default"
                            class="w-8 h-8 rounded-lg hover:bg-gold-50 text-slate-400 hover:text-gold-600 inline-flex items-center justify-center transition">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3l14 9-14 9V3z"/></svg>
                    </button>
                  </form>
                @endif
                <button type="button" @click="openEdit({{ $al->id }}, '{{ addslashes($al->label) }}', '{{ addslashes($al->alamat) }}', {{ $al->lokasi_lat ?? 'null' }}, {{ $al->lokasi_lng ?? 'null' }})"
                        class="w-8 h-8 rounded-lg hover:bg-emerald-50 text-slate-400 hover:text-emerald-600 inline-flex items-center justify-center transition">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </button>
                @if ($alamats->count() > 1 || ! $al->is_default)
                  <form method="POST" action="{{ route('mitra.alamat.destroy', $al->id) }}" class="inline"
                        onsubmit="event.preventDefault(); window.confirmDialog('Hapus alamat &quot;{{ addslashes($al->label) }}&quot;? Tidak bisa di-undo.', { title: 'Hapus Alamat', type: 'danger', confirmText: 'Ya, Hapus', cancelText: 'Batal' }).then(ok => ok && event.target.submit());">
                    @csrf @method('DELETE')
                    <button type="submit" title="Hapus"
                            class="w-8 h-8 rounded-lg hover:bg-red-50 text-slate-400 hover:text-red-500 inline-flex items-center justify-center transition">
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M1 7h22M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3"/></svg>
                    </button>
                  </form>
                @endif
              </div>
            </div>
          </div>
        @endforeach

        @if ($alamats->count() >= 5)
          <p class="text-center text-xs text-slate-400 pt-1">Batas maksimal 5 alamat. Hapus yang tidak terpakai untuk menambah baru.</p>
        @endif
      </div>
    @endif

    {{-- Back link --}}
    <div class="mt-6 text-center">
      <a href="{{ route('mitra.profile') }}" class="text-sm text-emerald-700 hover:text-emerald-900 font-semibold">← Kembali ke Profil</a>
    </div>

    {{-- =====================================================================
         MODAL — Tambah / Edit Alamat
         ===================================================================== --}}
    <div x-show="showModal" x-cloak
         x-transition.opacity
         @keydown.escape.window="closeModal()"
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-0 sm:p-4">

      <div @click.outside="closeModal()"
           x-transition:enter="transition ease-out duration-200"
           x-transition:enter-start="opacity-0 translate-y-4"
           x-transition:enter-end="opacity-100 translate-y-0"
           class="bg-white w-full sm:max-w-lg rounded-t-3xl sm:rounded-3xl shadow-2xl max-h-[90vh] overflow-y-auto">

        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="font-extrabold text-navy-800" x-text="editId ? 'Edit Alamat' : 'Tambah Alamat'"></h3>
          <button type="button" @click="closeModal()"
                  class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center">
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
          </button>
        </div>

        {{-- Form Tambah --}}
        <form id="form-add" method="POST" action="{{ route('mitra.alamat.store') }}"
              x-show="!editId" class="px-5 py-5 space-y-4">
          @csrf
          @include('mitra.alamat._form_fields')
          <div class="pt-2">
            <button type="submit"
                    class="w-full px-4 py-3 rounded-xl bg-emerald-600 text-white font-bold text-sm hover:bg-emerald-700 transition">
              Simpan Alamat
            </button>
          </div>
        </form>

        {{-- Form Edit (submit ke route update dengan method PUT).
             x-alamat-input di-init sekali oleh Alpine untuk seluruh lifetime
             modal (bukan per row) — saat openEdit() dipanggil untuk row lain,
             parent sync ulang lewat $refs.editAlamatInput.setAddress(...). --}}
        <div x-show="editId" class="px-5 py-5 space-y-4">
          <div>
            <label class="block text-sm font-bold text-navy-800 mb-1.5">Label <span class="text-red-500">*</span></label>
            <input type="text" x-model="form.label" maxlength="50" required
                   placeholder="Rumah, Pos Mangkal, dll."
                   class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 transition outline-none text-sm">
          </div>

          <x-alamat-input
              x-ref="editAlamatInput"
              name="alamat_edit"
              label="Alamat"
              lat-name="lokasi_lat_edit"
              lng-name="lokasi_lng_edit"
              placeholder="Ketik nama jalan, kelurahan, atau tempat..."
              required
          />

          <label class="flex items-center gap-2 cursor-pointer">
            <input type="checkbox" x-model="form.isDefault" class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-200">
            <span class="text-sm text-slate-700">Jadikan alamat default</span>
          </label>
          <div class="pt-2">
            <button type="button" @click="submitEdit()"
                    class="w-full px-4 py-3 rounded-xl bg-emerald-600 text-white font-bold text-sm hover:bg-emerald-700 transition">
              Perbarui Alamat
            </button>
          </div>
          {{-- Hidden form for edit submission. Action di-set dinamis via JS
               supaya kompatibel single-domain (/mitra/profil/alamat/{id}) vs
               subdomain (/profil/alamat/{id}) — pakai placeholder string. --}}
          <form id="form-edit-submit" method="POST" class="hidden"
                data-action-template="{{ route('mitra.alamat.update', ['id' => '__ID__']) }}">
            @csrf @method('PUT')
            <input type="hidden" name="label" :value="form.label">
            <input type="hidden" name="alamat" :value="form.alamat">
            <input type="hidden" name="lokasi_lat">
            <input type="hidden" name="lokasi_lng">
            <input type="hidden" name="is_default" :value="form.isDefault ? '1' : '0'">
          </form>
        </div>

      </div>
    </div>

  </div>
</section>

<script>
  function mitraAlamatManager() {
    return {
      showModal: false,
      editId: null,
      form: { label: '', alamat: '', isDefault: false },

      openAdd() {
        this.editId = null;
        this.form = { label: '', alamat: '', isDefault: false };
        this.showModal = true;
      },

      openEdit(id, label, alamat, lat, lng) {
        this.editId = id;
        this.form = { label, alamat, isDefault: false };
        this.showModal = true;
        // x-alamat-input di-init sekali oleh Alpine (bukan per row) — sync
        // ulang address/lat/lng-nya lewat Alpine.$data supaya picker & peta
        // ikut menampilkan alamat row yang sedang di-edit. $refs mengembalikan
        // DOM node mentah, bukan data object, makanya perlu Alpine.$data().
        this.$nextTick(() => {
          const el = this.$refs.editAlamatInput;
          if (el) window.Alpine.$data(el).setAddress(alamat, lat, lng);
        });
      },

      closeModal() {
        this.showModal = false;
        this.editId = null;
      },

      submitEdit() {
        const el = this.$refs.editAlamatInput;
        const data = el ? window.Alpine.$data(el) : null;
        const alamat = data ? data.address : this.form.alamat;
        if (!this.form.label.trim() || !alamat || alamat.trim().length < 5) return;
        const f = document.getElementById('form-edit-submit');
        // Replace __ID__ placeholder dengan editId aktual (route helper-friendly)
        f.action = f.dataset.actionTemplate.replace('__ID__', this.editId);
        f.querySelector('[name="label"]').value = this.form.label;
        f.querySelector('[name="alamat"]').value = alamat;
        f.querySelector('[name="lokasi_lat"]').value = data?.lat ?? '';
        f.querySelector('[name="lokasi_lng"]').value = data?.lng ?? '';
        f.querySelector('[name="is_default"]').value = this.form.isDefault ? '1' : '0';
        f.submit();
      },
    };
  }
</script>

@endsection
