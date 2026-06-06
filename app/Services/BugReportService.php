<?php

namespace App\Services;

use App\Exceptions\BugReportException;
use App\Models\BugReport;

/**
 * BugReportService — operasi laporan dari pelanggan (Lapor Penyalahgunaan
 * + Lapor Bug, satu pintu via kolom `kategori`).
 *
 * Service Pattern STRICT: caller (LaporanApiController) tidak insert ke
 * tabel `bug_reports` langsung — selalu lewat method create() di sini.
 *
 * Schema reuse: pakai tabel existing `bug_reports` (lihat migration
 * 2026_05_14_124402). Kolom `kategori` di DB tipe string(30) → bebas isi
 * 'abuse'|'bug' tanpa migration baru.
 *
 * Anti-duplikat TIDAK diberlakukan (beda dengan ReportService) — user bisa
 * lapor masalah berbeda berkali-kali; throttle di route yang menahan abuse.
 */
class BugReportService
{
    /** Kategori valid untuk laporan pelanggan via endpoint /pelanggan/laporan. */
    public const KATEGORI_ABUSE = 'abuse';
    public const KATEGORI_BUG   = 'bug';

    public const KATEGORI_VALID = [
        self::KATEGORI_ABUSE,
        self::KATEGORI_BUG,
    ];

    public const TITLE_MIN  = 3;
    public const TITLE_MAX  = 200;
    public const DESKRIPSI_MIN = 10;
    public const DESKRIPSI_MAX = 5000;

    /**
     * Buat laporan baru dari pelanggan.
     *
     * Caller wajib supply:
     *  - reporter_id, reporter_name, reporter_contact (snapshot pelanggan
     *    saat lapor — nama/HP di-freeze supaya admin tetap bisa kontak
     *    walau user ganti profil/hapus akun)
     *  - title, deskripsi, kategori
     *  - severity (opsional, default 'low')
     *
     * @param  array{
     *     reporter_id: int,
     *     reporter_name: ?string,
     *     reporter_contact: ?string,
     *     title: string,
     *     deskripsi: string,
     *     kategori: string,
     *     severity?: ?string,
     * } $data
     *
     * @throws BugReportException
     */
    public function create(array $data): BugReport
    {
        $kategori  = (string) ($data['kategori']  ?? '');
        $title     = (string) ($data['title']     ?? '');
        $deskripsi = (string) ($data['deskripsi'] ?? '');

        if (! in_array($kategori, self::KATEGORI_VALID, true)) {
            throw BugReportException::kategoriTidakValid($kategori);
        }

        // mb_strlen — aman untuk multibyte (emoji, karakter non-ASCII).
        $titleLen = mb_strlen($title);
        if ($titleLen < self::TITLE_MIN || $titleLen > self::TITLE_MAX) {
            throw BugReportException::titlePanjangTidakValid();
        }

        $deskripsiLen = mb_strlen($deskripsi);
        if ($deskripsiLen < self::DESKRIPSI_MIN || $deskripsiLen > self::DESKRIPSI_MAX) {
            throw BugReportException::deskripsiPanjangTidakValid();
        }

        return BugReport::create([
            'reporter_type'    => $data['reporter_type'] ?? BugReport::REPORTER_PELANGGAN,
            'reporter_id'      => (int) $data['reporter_id'],
            'reporter_name'    => $data['reporter_name']    ?? null,
            'reporter_contact' => $data['reporter_contact'] ?? null,
            'title'            => $title,
            'deskripsi'        => $deskripsi,
            'kategori'         => $kategori,
            'severity'         => $data['severity'] ?? BugReport::SEVERITY_LOW,
            'status'           => BugReport::STATUS_OPEN,
        ]);
    }
}
