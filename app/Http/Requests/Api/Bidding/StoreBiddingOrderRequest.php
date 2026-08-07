<?php

namespace App\Http\Requests\Api\Bidding;

use App\Models\Kategori;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * FormRequest: pelanggan post order bidding via API.
 *
 * Validasi `harga_ajuan >= kategori.harga_minimum` di-check di service
 * sebagai safety net (BiddingException::hargaAjuanDibawahMinimum), tapi
 * juga di-validate di sini biar response 422 cleaner untuk Flutter.
 */
class StoreBiddingOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;  // auth:sanctum_pelanggan middleware sudah handle
    }

    public function rules(): array
    {
        return [
            'kategori_id'     => ['required', 'integer', 'exists:kategoris,id'],
            'deskripsi'       => ['nullable', 'string', 'max:2000'],
            'title'           => ['nullable', 'string', 'max:255'],
            // Jastip/kurir TIDAK ADA minimum (model inDrive — pasar yang
            // menentukan, komisi tetap dipotong dari nominal berapa pun).
            // Kategori umum & ojek tetap min Rp 10.000, tidak berubah.
            'harga_ajuan'     => ['required', 'integer', $this->hargaAjuanMinRule(), 'max:10000000'],
            'alamat'          => ['required', 'string', 'max:500'],
            'lokasi_lat'      => ['required', 'numeric', 'between:-90,90'],
            'lokasi_lng'      => ['required', 'numeric', 'between:-180,180'],
            'metode_bayar'    => ['nullable', 'string', 'in:cash,transfer,emoney'],
            'metode_bayar_detail' => ['nullable', 'array'],
            'timeout_seconds' => ['required', 'integer', 'min:30', 'max:2592000'],  // 30s - 30hari
            'rincian'         => ['nullable'],  // string JSON atau array
            // Jadwal pelaksanaan (kategori butuh_jadwal=true, mis. travel).
            'jadwal_mulai'    => ['nullable', 'date'],
            // Jastip/kurir — titik penjemputan/belanja (kategori dengan
            // butuh_alamat_pickup=true, data LAMA/legacy — kategori baru
            // pakai tipe_lokasi + field jemput_*/tujuan_*/antar_* di bawah).
            // Nullable: kategori biasa tidak kirim.
            'alamat_pickup'     => ['nullable', 'string', 'max:500'],
            'alamat_pickup_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'alamat_pickup_lng' => ['nullable', 'numeric', 'between:-180,180'],

            // Multi-titik jemput (opsional) — kategori butuh_alamat_pickup=true
            // bisa kirim >1 titik jemput sekaligus (mis. beli di 2 toko).
            // Kalau dikirim, MENGGANTIKAN alamat_pickup* tunggal di atas untuk
            // penyimpanan detail (lihat BiddingService::createOrder) — field
            // alamat_pickup* tunggal tetap diisi dari titik anchor untuk
            // kompatibilitas mundur (peta, dsb). Kosong/absent = perilaku lama
            // (1 titik dari alamat_pickup* saja), tidak ada baris child table.
            'pickups'            => ['nullable', 'array', 'max:10'],
            'pickups.*.alamat'   => ['required_with:pickups', 'string', 'max:500'],
            'pickups.*.lat'      => ['required_with:pickups', 'numeric', 'between:-90,90'],
            'pickups.*.lng'      => ['required_with:pickups', 'numeric', 'between:-180,180'],

            // Rincian item per titik pickup (opsional, boleh kosong per
            // titik — pelanggan boleh cuma isi alamat tanpa rincian).
            // 3 kolom: nama, qty, harga satuan. Total = qty × harga_satuan
            // (dihitung backend/Flutter, tidak dikirim/disimpan terpisah).
            'pickups.*.items'                => ['nullable', 'array', 'max:50'],
            'pickups.*.items.*.nama_item'    => ['required_with:pickups.*.items', 'string', 'max:255'],
            'pickups.*.items.*.qty'          => ['required_with:pickups.*.items', 'integer', 'min:1', 'max:9999'],
            'pickups.*.items.*.harga_satuan' => ['required_with:pickups.*.items', 'integer', 'min:0', 'max:100000000'],

            // Kategori tipe_lokasi='ojek'/'jastip'/'kurir' (3-titik terpisah
            // — lihat docs/rencana/refactor-3-titik-jastip-ojek.md §3).
            // Wajib kalau kategori.tipe_lokasi terisi (dicek di service,
            // bukan di sini — butuh lookup kategori dulu).
            'jemput_alamat'   => ['nullable', 'string', 'max:500'],
            'jemput_lat'      => ['nullable', 'numeric', 'between:-90,90'],
            'jemput_lng'      => ['nullable', 'numeric', 'between:-180,180'],
            // 'tujuan_*' dipakai Ojek, 'antar_*' dipakai Jastip/Kurir — beda
            // nama supaya label form Flutter jelas beda konteks, tapi
            // makna teknis sama (titik ke-2 setelah jemput).
            'tujuan_alamat'   => ['nullable', 'string', 'max:500'],
            'tujuan_lat'      => ['nullable', 'numeric', 'between:-90,90'],
            'tujuan_lng'      => ['nullable', 'numeric', 'between:-180,180'],
            'antar_alamat'    => ['nullable', 'string', 'max:500'],
            'antar_lat'       => ['nullable', 'numeric', 'between:-90,90'],
            'antar_lng'       => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'kategori_id.required' => 'Kategori wajib dipilih.',
            'kategori_id.exists'   => 'Kategori tidak ditemukan.',
            'harga_ajuan.required' => 'Harga ajuan wajib diisi.',
            'harga_ajuan.integer'  => 'Harga ajuan harus angka bulat.',
            'harga_ajuan.min'      => $this->hargaAjuanBolehNolMinimum()
                ? 'Harga ajuan tidak boleh negatif.'
                : 'Harga ajuan minimal Rp 10.000.',
            'alamat.required'      => 'Alamat wajib diisi.',
            'lokasi_lat.required'  => 'Koordinat alamat wajib (latitude).',
            'lokasi_lng.required'  => 'Koordinat alamat wajib (longitude).',
            'timeout_seconds.required' => 'Timeout wajib diisi.',
        ];
    }

    /**
     * Rule 'min' untuk harga_ajuan — dinamis dari tipe_lokasi kategori
     * tujuan. Jastip/kurir: min:0 (no floor, model inDrive). Selain itu
     * (umum/null, ojek): min:10000, tidak berubah.
     */
    protected function hargaAjuanMinRule(): string
    {
        return $this->hargaAjuanBolehNolMinimum() ? 'min:0' : 'min:10000';
    }

    protected function hargaAjuanBolehNolMinimum(): bool
    {
        $tipeLokasi = Kategori::find($this->input('kategori_id'))?->tipe_lokasi;

        return in_array($tipeLokasi, [Kategori::TIPE_LOKASI_JASTIP, Kategori::TIPE_LOKASI_KURIR], true);
    }

    /**
     * Override default failedValidation untuk return JSON 422 (bukan redirect).
     */
    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Validasi gagal',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
