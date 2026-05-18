{{-- Partial: field label + alamat + is_default (dipakai di form tambah) --}}
<div>
  <label class="block text-sm font-bold text-navy-800 mb-1.5">Label <span class="text-red-500">*</span></label>
  <input type="text" name="label" maxlength="50" required
         value="{{ old('label') }}"
         placeholder="Rumah, Kantor, Kos, dll."
         class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none text-sm">
</div>

<div>
  <label class="block text-sm font-bold text-navy-800 mb-1.5">Alamat <span class="text-red-500">*</span></label>
  <textarea name="alamat" rows="3" maxlength="500" required minlength="5"
            placeholder="Jl. Mawar no 12, Krajan, Bangsalsari, Jember"
            class="w-full px-4 py-3 rounded-xl border-2 border-slate-200 focus:border-navy-600 focus:ring-2 focus:ring-navy-100 transition outline-none resize-none text-sm">{{ old('alamat') }}</textarea>
</div>

<label class="flex items-center gap-2 cursor-pointer">
  <input type="checkbox" name="is_default" value="1" {{ old('is_default') ? 'checked' : '' }}
         class="w-4 h-4 rounded border-slate-300 text-navy-600 focus:ring-navy-200">
  <span class="text-sm text-slate-700">Jadikan alamat default</span>
</label>
