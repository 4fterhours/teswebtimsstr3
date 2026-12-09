<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Helper.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/ReportModel.php';
require_once __DIR__ . '/../models/FacilityItemModel.php';

/**
 * Handler aksi POST Modul Petugas untuk verifikasi laporan.
 *
 * Dua aksi:
 * - verify_report : Menunggu → Diverifikasi (catatan opsional).
 * - reject_report : Menunggu → Ditolak (alasan wajib, sesuai PRD §6.6).
 *
 * Ketentuan akses:
 * - Hanya role Petugas (Auth::guard).
 * - Hanya laporan berstatus Menunggu yang dapat diproses.
 * - Laporan yang sudah ditugaskan (id_petugas) hanya boleh diubah oleh
 *   petugas yang ditugaskan; laporan belum ditugaskan (NULL) dapat
 *   diproses oleh petugas mana pun (PRD §9.2 — belum ada penugasan awal).
 * - Perubahan status berjalan dalam transaksi model (updateStatus) beserta
 *   jaminan $expectedStatus agar transisi tidak basi (TOCTOU).
 *
 * Semua aksi berakhir dengan Post/Redirect/Get + flash message.
 */
final class PetugasController
{
    private ReportModel $reports;

    private string $redirectTarget = '/pages/petugas/daftar-laporan.php';

    public function __construct(?ReportModel $reports = null)
    {
        $this->reports = $reports ?? new ReportModel();
    }

    /**
     * Data Dashboard Petugas — pola sama dengan AdminController::getDashboardData().
     *
     * Statistik bersifat global (seluruh laporan masuk) sesuai visibilitas
     * PRD §4.2/§6.6; hak aksi Verifikasi/Tolak tidak memengaruhi angka.
     * Tiga query ringan: agregasi status (satu GROUP BY), laporan terbaru,
     * dan jumlah barang — tanpa query berulang di view.
     *
     * @return array{
     *     stats_summary: array<string, int>,
     *     latest_reports: array<int, array<string, mixed>>,
     *     barang_count: int
     * }
     */
    public static function getDashboardData(): array
    {
        $reportModel = new ReportModel();
        $itemModel = new FacilityItemModel();

        return [
            'stats_summary'  => $reportModel->statsSummary(),
            'latest_reports' => $reportModel->latest(5),
            'barang_count'   => $itemModel->countAll(),
        ];
    }

    /**
     * Dispatch aksi POST Modul Petugas (verifikasi laporan).
     */
    public function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('/pages/petugas/daftar-laporan.php');
        }

        Auth::guard([ROLE_PETUGAS]);

        // post_max_size terlampaui: PHP mengosongkan $_POST.
        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($_POST === [] && $contentLength > 0) {
            Helper::flash(
                'error',
                'Ukuran data yang dikirim melebihi batas server. Silakan coba lagi.',
                'error'
            );
            Helper::redirect('/pages/petugas/daftar-laporan.php');
        }

        $csrfToken = $_POST['csrf_token'] ?? null;
        if (!is_string($csrfToken) || !Helper::verifyCsrf($csrfToken)) {
            Helper::flash('error', 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.', 'error');
            Helper::redirect('/pages/petugas/daftar-laporan.php');
        }

        $action = (string) ($_POST['action'] ?? '');

        try {
            $user = Auth::user() ?? throw new RuntimeException('Sesi Anda tidak valid. Silakan masuk kembali.');

            match ($action) {
                'verify_report' => $this->verifyReport($user),
                'reject_report' => $this->rejectReport($user),
                default => throw new InvalidArgumentException('Aksi tidak dikenal.'),
            };
        } catch (PDOException $exception) {
            error_log('[PETUGAS] ' . $exception->getMessage());
            Helper::flash('error', 'Operasi gagal karena gangguan sistem. Silakan coba lagi.', 'error');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            Helper::flash('error', $exception->getMessage(), 'error');
        } catch (Throwable $exception) {
            error_log('[PETUGAS] ' . $exception->getMessage());
            Helper::flash('error', 'Terjadi kesalahan. Silakan coba lagi.', 'error');
        }

        Helper::redirect($this->redirectTarget);
    }

    /**
     * Menyetujui verifikasi: Menunggu → Diverifikasi.
     *
     * @param array<string, mixed> $user User aktif dari Auth.
     * @throws InvalidArgumentException|RuntimeException
     */
    private function verifyReport(array $user): void
    {
        $idUser = $this->actorId($user);
        $report = $this->loadActionableReport($idUser);

        $catatan = $this->postString('catatan');
        if ($catatan !== '') {
            $catatan = $this->assertValidCatatan($catatan);
        } else {
            $catatan = null;
        }

        $this->reports->updateStatus(
            (int) $report['id_laporan'],
            STATUS_LAPORAN_DIVERIFIKASI,
            $idUser,
            $catatan,
            null,
            STATUS_LAPORAN_MENUNGGU
        );

        Helper::flash(
            'success',
            'Laporan ' . (string) ($report['kode_laporan'] ?? '') . ' berhasil diverifikasi.',
            'success'
        );
    }

    /**
     * Menolak laporan: Menunggu → Ditolak. Alasan wajib (PRD §6.6/§9.2).
     *
     * @param array<string, mixed> $user User aktif dari Auth.
     * @throws InvalidArgumentException|RuntimeException
     */
    private function rejectReport(array $user): void
    {
        $idUser = $this->actorId($user);
        $report = $this->loadActionableReport($idUser);

        $catatan = $this->postString('catatan');
        if ($catatan === '') {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi.');
        }
        $catatan = $this->assertValidCatatan($catatan);

        $this->reports->updateStatus(
            (int) $report['id_laporan'],
            STATUS_LAPORAN_DITOLAK,
            $idUser,
            $catatan,
            null,
            STATUS_LAPORAN_MENUNGGU
        );

        Helper::flash(
            'success',
            'Laporan ' . (string) ($report['kode_laporan'] ?? '') . ' ditolak.',
            'success'
        );
    }

    /**
     * Validasi umum aksi verifikasi: ID, keberadaan, status Menunggu,
     * dan hak akses penugasan laporan.
     *
     * @return array<string, mixed> Data laporan dari ReportModel::find().
     * @throws InvalidArgumentException|RuntimeException
     */
    private function loadActionableReport(int $idUser): array
    {
        $rawId = $_POST['id_laporan'] ?? '';
        $idLaporan = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($idLaporan === false || $idLaporan === null) {
            $this->redirectTarget = '/pages/petugas/daftar-laporan.php';
            throw new InvalidArgumentException('ID laporan tidak valid.');
        }
        $idLaporan = (int) $idLaporan;

        // ID valid → kembali ke detail laporan baik berhasil maupun gagal.
        $this->redirectTarget = '/pages/petugas/detail-laporan.php?id=' . $idLaporan;

        $report = $this->reports->find($idLaporan);
        if ($report === null) {
            $this->redirectTarget = '/pages/petugas/daftar-laporan.php';
            throw new RuntimeException('Laporan tidak ditemukan.');
        }

        $statusSaatIni = (string) ($report['status_laporan'] ?? '');
        if ($statusSaatIni !== STATUS_LAPORAN_MENUNGGU) {
            throw new InvalidArgumentException(
                'Hanya laporan berstatus Menunggu yang dapat diverifikasi atau ditolak.'
            );
        }

        // Hak akses penugasan: laporan yang sudah ditugaskan kepada petugas
        // lain tidak boleh diubah oleh petugas ini (proteksi IDOR).
        $idPetugasRow = $report['id_petugas'] ?? null;
        if ($idPetugasRow !== null && (int) $idPetugasRow !== $idUser) {
            throw new RuntimeException('Laporan ini ditugaskan kepada petugas lain.');
        }

        return $report;
    }

    /**
     * @param array<string, mixed> $user
     * @throws RuntimeException
     */
    private function actorId(array $user): int
    {
        $idUser = (int) ($user['id_user'] ?? 0);
        if ($idUser < 1) {
            throw new RuntimeException('Sesi Anda tidak valid. Silakan masuk kembali.');
        }

        return $idUser;
    }

    /**
     * Baca input POST bertipe string; array/objek ditolak.
     *
     * @throws InvalidArgumentException
     */
    private function postString(string $key, string $default = ''): string
    {
        if (!isset($_POST[$key])) {
            return $default;
        }

        $value = $_POST[$key];

        if (!is_string($value)) {
            throw new InvalidArgumentException('Format input tidak valid.');
        }

        return trim($value);
    }

    /**
     * Validasi alasan/catatan: UTF-8 valid dan muat pada kolom TEXT (65.535 byte).
     *
     * @throws InvalidArgumentException
     */
    private function assertValidCatatan(string $catatan): string
    {
        if (preg_match('//u', $catatan) !== 1) {
            throw new InvalidArgumentException('Catatan harus teks UTF-8 yang valid.');
        }
        if (strlen($catatan) > 65535) {
            throw new InvalidArgumentException('Catatan maksimal 65.535 byte.');
        }

        return $catatan;
    }
}
