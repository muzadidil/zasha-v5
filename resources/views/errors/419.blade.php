@extends('errors.layout')

@section('title', 'Sesi Kadaluarsa')
@section('code', '419')
@section('heading', 'Sesi sudah kadaluarsa')
@section('description', 'Tab ini terlalu lama dibiarkan terbuka, jadi tokennya hangus. Tidak ada data yang hilang — cukup refresh halaman dan coba lagi.')

@section('content')
  <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 max-w-sm mx-auto text-left text-xs text-amber-900">
    <p class="font-semibold mb-1">💡 Tips:</p>
    <ul class="list-disc list-inside space-y-0.5 text-amber-800">
      <li>Refresh halaman (F5 atau Ctrl+R)</li>
      <li>Pastikan kamu masih login</li>
      <li>Kalau dari form, isi ulang & submit lagi</li>
    </ul>
  </div>
@endsection
