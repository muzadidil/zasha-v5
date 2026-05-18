@props([
    'variant' => 'pelanggan',
])

{{--
| Shared footer untuk pelanggan & mitra side.
|
| variant='pelanggan' → link standar ke domain pelanggan (route('landing'), 'about', dst).
| variant='mitra'     → kolom "Layanan" diganti "Mitra" dengan link mitra-specific.
|                       Link legal (terms/privacy/contact) tetap share — berlaku
|                       untuk kedua domain.
--}}

<footer class="bg-navy-900 text-slate-300 py-12 sm:py-16">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-8 mb-10">
      <div>
        <div class="inline-flex items-center bg-white rounded-xl px-3 py-2 mb-4 shadow-md">
          <img src="{{ asset('images/logo.png') }}" alt="Zasha.Online" class="h-10 w-auto" />
        </div>
        <p class="text-sm text-slate-400 leading-relaxed mb-4">Platform agregator jasa lokal Jember. Butuh apa aja, Zasha aja.</p>
        <p class="text-xs text-slate-500">© {{ date('Y') }} Zasha.online</p>
      </div>

      @if ($variant === 'mitra')
        <div>
          <h4 class="font-bold text-white mb-3 text-sm">Mitra</h4>
          <ul class="space-y-2 text-sm">
            <li><a href="{{ route('mitra.home') }}" class="hover:text-emerald-400 transition">Beranda Mitra</a></li>
            @auth('zasha')
              <li><a href="{{ route('mitra.dashboard') }}" class="hover:text-emerald-400 transition">Dashboard</a></li>
              <li><a href="{{ route('mitra.board') }}" class="hover:text-emerald-400 transition">Board Order</a></li>
              <li><a href="{{ route('mitra.topup') }}" class="hover:text-emerald-400 transition">Topup Saldo</a></li>
            @else
              <li><a href="{{ route('mitra.register') }}" class="hover:text-emerald-400 transition">Daftar Mitra</a></li>
              <li><a href="{{ route('mitra.login') }}" class="hover:text-emerald-400 transition">Masuk Mitra</a></li>
            @endauth
          </ul>
        </div>
      @else
        <div>
          <h4 class="font-bold text-white mb-3 text-sm">Layanan</h4>
          <ul class="space-y-2 text-sm">
            <li><a href="{{ route('landing') }}#cara-kerja" class="hover:text-gold-400 transition">Cara Kerja</a></li>
            <li><a href="{{ route('landing') }}#kategori" class="hover:text-gold-400 transition">Kategori</a></li>
            <li><a href="{{ route('mitra.home') }}" class="hover:text-gold-400 transition">Jadi Zasha</a></li>
            <li><a href="{{ route('faq') }}" class="hover:text-gold-400 transition">FAQ</a></li>
          </ul>
        </div>
      @endif

      <div>
        <h4 class="font-bold text-white mb-3 text-sm">Legal</h4>
        <ul class="space-y-2 text-sm">
          <li><a href="{{ route('about') }}" class="hover:{{ $variant === 'mitra' ? 'text-emerald-400' : 'text-gold-400' }} transition">Tentang Kami</a></li>
          <li><a href="{{ route('terms') }}" class="hover:{{ $variant === 'mitra' ? 'text-emerald-400' : 'text-gold-400' }} transition">Syarat & Ketentuan</a></li>
          <li><a href="{{ route('privacy') }}" class="hover:{{ $variant === 'mitra' ? 'text-emerald-400' : 'text-gold-400' }} transition">Kebijakan Privasi</a></li>
          <li><a href="{{ route('contact') }}" class="hover:{{ $variant === 'mitra' ? 'text-emerald-400' : 'text-gold-400' }} transition">Kontak</a></li>
        </ul>
      </div>

      <div>
        <h4 class="font-bold text-white mb-3 text-sm">Hubungi Kami</h4>
        <ul class="space-y-2 text-sm text-slate-400">
          <li class="flex items-start gap-2"><span>📧</span><a href="mailto:cs@zasha.online" class="hover:{{ $variant === 'mitra' ? 'text-emerald-400' : 'text-gold-400' }} transition">cs@zasha.online</a></li>
          <li class="flex items-start gap-2"><span>📱</span><a href="https://wa.me/6282232458226" class="hover:{{ $variant === 'mitra' ? 'text-emerald-400' : 'text-gold-400' }} transition">+62 822-3245-8226</a></li>
          <li class="flex items-start gap-2"><span>📍</span><span>Jl. Soekarno Hatta, Dusun Krajan, Desa Karangsono, Kec. Bangsalsari, Kab. Jember</span></li>
        </ul>
      </div>
    </div>

    <div class="pt-8 border-t border-navy-800 flex flex-col sm:flex-row justify-between items-center gap-4">
      <p class="text-sm text-slate-500">All rights reserved · Made with ❤️ in Jember</p>
      <div class="flex gap-4 text-sm">
        <a href="{{ route('terms') }}" class="text-slate-500 hover:{{ $variant === 'mitra' ? 'text-emerald-400' : 'text-gold-400' }} transition">Terms</a>
        <a href="{{ route('privacy') }}" class="text-slate-500 hover:{{ $variant === 'mitra' ? 'text-emerald-400' : 'text-gold-400' }} transition">Privacy</a>
        <a href="{{ route('contact') }}" class="text-slate-500 hover:{{ $variant === 'mitra' ? 'text-emerald-400' : 'text-gold-400' }} transition">Contact</a>
      </div>
    </div>
  </div>
</footer>
