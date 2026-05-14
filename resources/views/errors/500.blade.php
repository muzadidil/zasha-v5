@extends('errors.layout')

@section('title', 'Ada Masalah di Server')
@section('code', '500')
@section('heading', 'Maaf, ada masalah di server')
@section('description', 'Sesuatu meledak di sisi kami, bukan dari kamu. Tim teknis sudah otomatis di-notifikasi. Coba lagi dalam beberapa menit.')

@section('content')
  <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 max-w-sm mx-auto text-left text-xs text-slate-700">
    <p class="font-semibold mb-1 text-navy-800">Masih bermasalah?</p>
    <p class="text-slate-600">Kontak admin di
      <a href="https://wa.me/6282232458226" target="_blank" rel="noopener" class="text-navy-700 font-semibold hover:text-gold-600 transition">+62 822-3245-8226</a>
      atau email
      <a href="mailto:cs@zasha.online" class="text-navy-700 font-semibold hover:text-gold-600 transition">cs@zasha.online</a>.
    </p>
  </div>
@endsection
