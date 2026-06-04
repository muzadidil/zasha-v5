{{--
| Navbar mitra — semua link resolve ke mitra subdomain (route('mitra.*')).
| Accent emerald (vs gold di pelanggan side) supaya visual cue jelas.
|
| Branch state:
|   - Mitra logged-in → user dropdown emerald + bell notif badge
|   - Guest           → tombol Masuk/Daftar ke mitra login/register
|
| Realtime:
|   - Badge "Notifikasi" awal di-render dari unread count NotifikasiZasha
|     (query langsung di Blade php block — fresh per request, no composer)
|   - Echo subscribe ke private channel 'zasha.{id}.notifications' kalau
|     window.Echo terinisialisasi (lihat layouts.mitra)
|   - Event '.NotifikasiBaruZasha' naikkan count + toast preview
--}}

<nav class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-b border-slate-100">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-16">
      <a href="{{ route('mitra.home') }}" class="flex items-center" aria-label="Zasha Mitra — Beranda">
        <img src="{{ asset('images/logo.png') }}" alt="Zasha Mitra" class="h-11 w-auto" />
        <span class="ml-2 hidden sm:inline px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase tracking-wider">Mitra</span>
      </a>

      <div class="hidden md:flex items-center gap-7">
        <a href="{{ route('mitra.home') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition {{ request()->routeIs('mitra.home') ? 'text-emerald-700 font-semibold' : '' }}">Beranda</a>
        <a href="{{ route('faq') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition">FAQ</a>
        <a href="{{ route('contact') }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition">Kontak</a>
        <a href="{{ route('mitra.home') . '#download' }}" class="text-sm font-medium text-slate-600 hover:text-emerald-700 transition">Download App</a>
      </div>

      <div class="flex items-center gap-3">
        <a href="{{ route('mitra.home') . '#download' }}" class="text-sm font-semibold bg-emerald-700 text-white px-4 py-2 rounded-full hover:bg-emerald-800 transition shadow-md shadow-emerald-700/20">Download App</a>
      </div>
    </div>
  </div>
</nav>
