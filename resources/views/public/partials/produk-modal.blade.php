{{--
  Modal rincian produk — dipakai bersama oleh home.blade.php (etalase
  utama) dan warung-detail.blade.php (halaman 1 warung, case-12
  lanjutan) supaya tidak ada 2 salinan yang bisa saling drift.

  Diisi via JS dari data-* kartu ".js-produk" yang diklik. Tombol
  "Beli Sekarang" -> ganti tampilan modal jadi pesan ajakan download
  (transaksi hanya lewat aplikasi). No-JS fallback: kartu tetap
  href="#download".
--}}
<div id="produk-modal" class="home-modal" hidden>
  <div class="home-modal__backdrop" data-modal-close></div>
  <div class="home-modal__box" role="dialog" aria-modal="true" aria-labelledby="pm-nama">

    <button type="button" class="home-modal__close" data-modal-close aria-label="Tutup">✕</button>

    {{-- State 1: rincian produk --}}
    <div id="pm-detail">
      <div class="home-modal__imgwrap">
        <img id="pm-foto" src="" alt="" hidden>
        <div id="pm-foto-placeholder" class="home-img-placeholder" hidden>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3 3h18M3 21h18"/></svg>
        </div>
      </div>
      <div class="home-modal__body">
        <p id="pm-harga" class="home-modal__harga"></p>
        <h3 id="pm-nama" class="home-modal__nama"></h3>
        <div class="home-modal__meta">
          <span id="pm-rating" class="home-modal__rating"></span>
          <span id="pm-terjual"></span>
          <span id="pm-toko" class="home-modal__toko"></span>
        </div>
        <p id="pm-deskripsi" class="home-modal__deskripsi"></p>
        {{-- Spesifikasi (case-11) — key-value, cuma tampil kalau produk
             punya data spek dari Produk Master terkait. --}}
        <div id="pm-spesifikasi" class="home-modal__spesifikasi" hidden>
          <p class="home-modal__spesifikasi-title">Spesifikasi</p>
          <dl id="pm-spesifikasi-list"></dl>
        </div>
        <button type="button" id="pm-beli" class="home-modal__beli">Beli Sekarang</button>
      </div>
    </div>

    {{-- State 2: ajakan download (muncul setelah klik Beli) --}}
    <div id="pm-download" class="home-modal__download" hidden>
      <div class="home-modal__download-icon">📱</div>
      <h3>Transaksi hanya bisa dilakukan di aplikasi</h3>
      <p>Silakan download aplikasi Zasha terlebih dahulu untuk melanjutkan pembelian.</p>
      <a href="https://zasha.online/downloads/pelanggan.apk" class="home-cta__btn">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
        Download Aplikasi
      </a>
      <button type="button" class="home-modal__back" data-modal-close>Nanti saja</button>
    </div>

  </div>
</div>

<script>
(function () {
  var modal       = document.getElementById('produk-modal');
  var detailPane  = document.getElementById('pm-detail');
  var downloadPane= document.getElementById('pm-download');
  var foto        = document.getElementById('pm-foto');
  var fotoPh      = document.getElementById('pm-foto-placeholder');

  function openModal(card) {
    var d = card.dataset;

    document.getElementById('pm-nama').textContent  = d.nama || '';
    document.getElementById('pm-harga').textContent = d.harga || '';
    document.getElementById('pm-toko').textContent  = d.toko || '';
    document.getElementById('pm-terjual').textContent = d.terjual || '';
    document.getElementById('pm-rating').textContent  = d.rating ? ('★ ' + d.rating) : '';
    document.getElementById('pm-deskripsi').textContent = d.deskripsi || 'Tidak ada deskripsi.';

    if (d.foto) {
      foto.src = d.foto;
      foto.alt = d.nama || '';
      foto.hidden = false;
      fotoPh.hidden = true;
    } else {
      foto.hidden = true;
      fotoPh.hidden = false;
    }

    // Spesifikasi (case-11) — parse JSON dari data-spesifikasi, render
    // sebagai daftar label:nilai. Kosong/gagal parse → section disembunyikan.
    var specWrap = document.getElementById('pm-spesifikasi');
    var specList = document.getElementById('pm-spesifikasi-list');
    specList.innerHTML = '';
    var specs = [];
    try { specs = JSON.parse(d.spesifikasi || '[]'); } catch (e) { specs = []; }
    if (specs.length) {
      specs.forEach(function (s) {
        var dt = document.createElement('dt');
        dt.textContent = s.label;
        var dd = document.createElement('dd');
        dd.textContent = s.nilai;
        specList.appendChild(dt);
        specList.appendChild(dd);
      });
      specWrap.hidden = false;
    } else {
      specWrap.hidden = true;
    }

    detailPane.hidden = false;
    downloadPane.hidden = true;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
  }

  function closeModal() {
    modal.hidden = true;
    document.body.style.overflow = '';
  }

  document.querySelectorAll('.js-produk').forEach(function (card) {
    card.addEventListener('click', function (e) {
      e.preventDefault();
      openModal(card);
    });
  });

  document.getElementById('pm-beli').addEventListener('click', function () {
    detailPane.hidden = true;
    downloadPane.hidden = false;
  });

  modal.querySelectorAll('[data-modal-close]').forEach(function (el) {
    el.addEventListener('click', closeModal);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !modal.hidden) closeModal();
  });
})();
</script>
