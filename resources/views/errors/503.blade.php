@extends('errors.layout')

@section('title', 'Sedang Maintenance')
@section('code', '503')
@section('heading', 'Sedang maintenance singkat')
@section('description', 'Kami lagi update sistem biar Zasha makin cepat & smooth. Coba lagi dalam beberapa menit ya, tidak akan lama.')

@section('content')
  <div class="bg-navy-50 border border-navy-100 rounded-xl p-4 max-w-sm mx-auto text-left text-xs text-navy-900">
    <p class="font-semibold mb-1">⚙️ Yang sedang kami kerjakan:</p>
    <ul class="list-disc list-inside space-y-0.5 text-navy-800">
      <li>Update fitur baru</li>
      <li>Optimasi performa</li>
      <li>Patch keamanan rutin</li>
    </ul>
    <p class="mt-3 text-slate-600">
      Update kondisi langsung di IG
      <a href="https://instagram.com/zasha.online" target="_blank" rel="noopener" class="text-navy-700 font-semibold hover:text-gold-600 transition">@zasha.online</a>.
    </p>
  </div>
@endsection
