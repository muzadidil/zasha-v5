{{-- Partial: field label + alamat + is_default (dipakai di form tambah mitra).
     Form edit ada inline di index.blade.php pakai Alpine alamatManager. --}}

<div>
  <label class="block text-sm font-bold text-navy-800 mb-1.5">Label <span class="text-red-500">*</span></label>
  <input type="text" name="label" maxlength="50" required
         value="{{ old('label') }}"
         placeholder="Rumah, Pos Mangkal, Bengkel, dll."
         class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 transition outline-none text-sm">
</div>

<x-alamat-input
    name="alamat"
    label="Alamat Lengkap"
    lat-name="lokasi_lat"
    lng-name="lokasi_lng"
    :value="old('alamat')"
    :lat="old('lokasi_lat')"
    :lng="old('lokasi_lng')"
    placeholder="Ketik nama jalan, kelurahan, atau tempat..."
    required
/>

<label class="flex items-center gap-2 cursor-pointer">
  <input type="checkbox" name="is_default" value="1" {{ old('is_default') ? 'checked' : '' }}
         class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-200">
  <span class="text-sm text-slate-700">Jadikan alamat default</span>
</label>
