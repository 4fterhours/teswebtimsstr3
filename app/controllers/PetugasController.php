<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Helper.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/ReportModel.php';
require_once __DIR__ . '/../models/FacilityItemModel.php';
require_once __DIR__ . '/../models/MasterDataModel.php';

/**
 * Handler aksi POST Modul Petugas untuk verifikasi laporan & manajemen barang.
 *
 * Empat aksi:
 * - verify_report   : Menunggu → Diverifikasi (catatan opsional).
 * - reject_report   : Menunggu → Ditolak (alasan wajib, sesuai PRD §6.6).
 * - deactivate_item : nonaktifkan barang (PRD §6.4 — tanpa hapus permanen).
 * - activate_item   : aktifkan kembali barang nonaktif (soft, idempoten).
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

    private ?FacilityItemModel $items;

    private string $redirectTarget = '/pages/petugas/daftar-laporan.php';

    public function __construct(?ReportModel $reports = null, ?FacilityItemModel $items = null)
    {
        $this->reports = $reports ?? new ReportModel();
        // Nullable: model barang dibuat lazy agar tidak membuka koneksi
        // saat hanya aksi laporan yang dipakai (mis. pada harness uji CLI).
        $this->items = $items;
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
     * Data halaman Data Barang Petugas (PRD §6.4) — siap tampil untuk view.
     *
     * Pemisahan MVC: pembacaan parameter (q/kategori/status/page), validasi,
     * pengambilan model, dan perhitungan pagination sepenuhnya di sini;
     * view `pages/petugas/data-barang.php` hanya menampilkan. Default
     * menampilkan **seluruh barang** (aktif maupun nonaktif); filter `status`
     * menyaring ke `status_aktif` 1/0 mengikuti pilihan pengguna (pola
     * halaman Admin). Penonaktifan bersifat soft — barang tidak pernah dihapus
     * permanen. Pencarian, filter kategori, dan filter status saling
     * menggabung; tautan pager membawa ketiganya saat berpindah halaman.
     *
     * Parameter model opsional hanya sebagai seam injeksi untuk harness
     * uji CLI (tanpa koneksi MySQL); production memakai default.
     *
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     categories: array<int, array<string, mixed>>,
     *     search: string,
     *     kategori_id: int,
     *     status: string,
     *     page: int,
     *     total: int,
     *     total_pages: int
     * }
     */
    public static function getDataBarang(
        ?FacilityItemModel $itemModel = null,
        ?MasterDataModel $masterModel = null
    ): array {
        $rawSearch = $_GET['search'] ?? '';
        $search = is_string($rawSearch) ? trim($rawSearch) : '';

        $masterModel = $masterModel ?? new MasterDataModel();
        $categories = $masterModel->allCategories(true);

        $rawKategori = $_GET['kategori'] ?? '';
        $kategoriId = 0;
        if (is_string($rawKategori) && ctype_digit($rawKategori) && (int) $rawKategori > 0) {
            $candidate = (int) $rawKategori;
            foreach ($categories as $category) {
                if ((int) ($category['id_kategori'] ?? 0) === $candidate) {
                    $kategoriId = $candidate;
                    break;
                }
            }
        }

        $rawKondisi = $_GET['kondisi'] ?? '';
        $kondisi = is_string($rawKondisi) && in_array($rawKondisi, KONDISI_LIST, true)
            ? $rawKondisi
            : '';

        $itemModel = $itemModel ?? new FacilityItemModel();
        $limit = 10;

        $rawStatus = $_GET['status'] ?? '';
        $selectedStatus = is_string($rawStatus) && in_array($rawStatus, ['', '0', '1'], true)
            ? $rawStatus
            : '';

        $filters = [];
        if ($selectedStatus === '1') {
            $filters['status_aktif'] = 1;
        } elseif ($selectedStatus === '0') {
            $filters['status_aktif'] = 0;
        }
        if ($search !== '') {
            $filters['search'] = $search;
        }
        if ($kategoriId > 0) {
            $filters['id_kategori'] = $kategoriId;
        }
        if ($kondisi !== '') {
            $filters['kondisi'] = $kondisi;
        }

        $total = $itemModel->countAll($filters);
        $totalPages = max(1, (int) ceil($total / $limit));

        $pageRaw = $_GET['page'] ?? '1';
        $page = 1;
        if (is_string($pageRaw) && preg_match('/^[1-9][0-9]*$/', $pageRaw)) {
            $page = (int) $pageRaw;
        }
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $list = $itemModel->all(array_merge($filters, [
            'limit'  => $limit,
            'offset' => ($page - 1) * $limit,
        ]));

        return [
            'items'        => $list,
            'categories'   => $categories,
            'search'       => $search,
            'kategori_id'  => $kategoriId,
            'kondisi'      => $kondisi,
            'status'       => $selectedStatus,
            'page'         => $page,
            'total'        => $total,
            'total_pages'  => $totalPages,
        ];
    }

    /**
     * Dispatch aksi POST Modul Petugas (verifikasi laporan & manajemen barang).
     */
    public function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('/pages/petugas/daftar-laporan.php');
        }

        Auth::guard([ROLE_PETUGAS]);

        // Tujuan redirect ditentukan lebih dulu dari aksi sehingga kegagalan
        // sebelum dispatch (post_max_size / CSRF) tetap kembali ke halaman
        // asal permintaan — aksi barang berakhir di data-barang.php.
        $action = (string) ($_POST['action'] ?? '');

        // Allowlist untuk return_to (mencegah open redirect)
        $allowed = [
            '/pages/petugas/daftar-laporan.php',
            '/pages/petugas/detail-laporan.php',
            '/pages/petugas/data-barang.php',
            '/pages/petugas/dashboard.php',
        ];

        // Baca return_to dari POST jika dalam allowlist
        $returnTo = $_POST['return_to'] ?? '';
        if (is_string($returnTo) && in_array($returnTo, $allowed, true)) {
            $this->redirectTarget = $returnTo;
        } else {
            // Fallback ke target default berdasarkan aksi
            $this->redirectTarget = in_array($action, ['deactivate_item', 'activate_item'], true)
                ? '/pages/petugas/data-barang.php'
                : '/pages/petugas/daftar-laporan.php';
        }

        // post_max_size terlampaui: PHP mengosongkan $_POST.
        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($_POST === [] && $contentLength > 0) {
            Helper::flash(
                'error',
                'Ukuran data yang dikirim melebihi batas server. Silakan coba lagi.',
                'error'
            );
            Helper::redirect($this->redirectTarget);
        }

        $csrfToken = $_POST['csrf_token'] ?? null;
        if (!is_string($csrfToken) || !Helper::verifyCsrf($csrfToken)) {
            Helper::flash('error', 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.', 'error');
            Helper::redirect($this->redirectTarget);
        }

        try {
            $user = Auth::user() ?? throw new RuntimeException('Sesi Anda tidak valid. Silakan masuk kembali.');

            match ($action) {
                'verify_report' => $this->verifyReport($user),
                'reject_report' => $this->rejectReport($user),
                'deactivate_item' => $this->deactivateItem(),
                'activate_item' => $this->activateItem(),
                'assign_petugas' => $this->assignPetugas($idLaporan = (int) ($_POST['id_laporan'] ?? 0), $user),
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
     * Menonaktifkan barang (PRD §6.4): status_aktif → 0 tanpa penghapusan
     * permanen agar riwayat laporan tetap terjaga. Barang yang sudah
     * nonaktif ditangani idempoten (info, tanpa perubahan).
     *
     * @throws InvalidArgumentException|RuntimeException
     */
    private function deactivateItem(): void
    {
        $item = $this->loadTargetItem();
        $idBarang = (int) $item['id_barang'];
        $kode = (string) ($item['kode_barang'] ?? '');

        // Idempoten: barang sudah nonaktif tidak diubah lagi.
        if ((int) ($item['status_aktif'] ?? 1) === 0) {
            Helper::flash('info', 'Barang ' . $kode . ' sudah nonaktif.', 'info');
            return;
        }

        $items = $this->items ?? new FacilityItemModel();
        if (!$items->setStatus($idBarang, false)) {
            throw new RuntimeException('Status barang gagal diperbarui.');
        }

        Helper::flash('success', 'Barang ' . $kode . ' berhasil dinonaktifkan.', 'success');
    }

    /**
     * Aktifkan kembali barang nonaktif (soft — tanpa perubahan skema).
     * Idempoten: barang sudah aktif tidak diubah lagi.
     *
     * @throws InvalidArgumentException|RuntimeException
     */
    private function activateItem(): void
    {
        $item = $this->loadTargetItem();
        $idBarang = (int) $item['id_barang'];
        $kode = (string) ($item['kode_barang'] ?? '');

        if ((int) ($item['status_aktif'] ?? 1) === 1) {
            Helper::flash('info', 'Barang ' . $kode . ' sudah aktif.', 'info');
            return;
        }

        $items = $this->items ?? new FacilityItemModel();
        if (!$items->setStatus($idBarang, true)) {
            throw new RuntimeException('Status barang gagal diperbarui.');
        }

        Helper::flash('success', 'Barang ' . $kode . ' berhasil diaktifkan.', 'success');
    }

    /**
     * Tugaskan petugas ke laporan (petugas dapat mengubah penugasan
     * hanya untuk laporan yang belum ditugaskan atau sudah ditugas kepada dirinya).
     *
     * @param array<string, mixed> $user
     * @throws InvalidArgumentException|RuntimeException
     */
    private function assignPetugas(int $idLaporan, array $user): void
    {
        if ($idLaporan < 1) {
            Helper::flash('error', 'ID laporan tidak valid.', 'error');
            return;
        }

        $report = $this->reports->find($idLaporan);
        if ($report === null) {
            $this->redirectTarget = '/pages/petugas/daftar-laporan.php';
            Helper::flash('error', 'Laporan tidak ditemukan.', 'error');
            return;
        }

        $statusSaatIni = (string) ($report['status_laporan'] ?? '');
        $currentPetugas = $report['id_petugas'] ?? null;
        $idUser = (int) ($user['id_user'] ?? 0);

        // Hak akses penugasan: hanya laporan Menunggu yang dapat ditugaskan ulang
        if ($statusSaatIni !== STATUS_LAPORAN_MENUNGGU) {
            Helper::flash('error', 'Hanya laporan berstatus Menunggu yang dapat ditugaskan kepada petugas.', 'error');
            return;
        }

        // Petugas hanya dapat mengubah penugasan pada laporan yang ditugas kepadanya
        if ($currentPetugas !== null && (int) $currentPetugas !== $idUser) {
            Helper::flash('error', 'Anda hanya dapat mengubah penugasan pada laporan yang sudah ditugas kepada Anda.', 'error');
            return;
        }

        $idPetugasRaw = $_POST['id_petugas'] ?? null;
        $idPetugas = null;

        if ($idPetugasRaw !== null && $idPetugasRaw !== '' && $idPetugasRaw !== '0') {
            $idPetugas = filter_var($idPetugasRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($idPetugas === false || $idPetugas === null) {
                Helper::flash('error', 'ID petugas tidak valid.', 'error');
                return;
            }
            if ($idPetugas === $idUser) {
                Helper::flash('info', 'Laporan sudah ditugaskan ke Anda.', 'info');
                return;
            }
        }

        $this->redirectTarget = '/pages/petugas/detail-laporan.php?id=' . $idLaporan;
        $this->reports->assignPetugas($idLaporan, $idPetugas);

        $msg = $idPetugas !== null
            ? 'Petugas ditugaskan ke laporan ' . (string) ($report['kode_laporan'] ?? "ID $idLaporan") . '.'
            : 'Penugasan petugas dihapus dari laporan ' . (string) ($report['kode_laporan'] ?? "ID $idLaporan") . '.';
        Helper::flash('success', $msg);
    }

    /**
     * Validasi umum aksi status barang: id_barang integer ≥1 dan barang
     * harus ada (soft deactivation/activation tidak menghapus data).
     *
     * @return array<string, mixed> Data barang dari FacilityItemModel::find().
     * @throws InvalidArgumentException|RuntimeException
     */
    private function loadTargetItem(): array
    {
        $rawId = $_POST['id_barang'] ?? '';
        $idBarang = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($idBarang === false || $idBarang === null) {
            throw new InvalidArgumentException('ID barang tidak valid.');
        }

        $items = $this->items ?? new FacilityItemModel();
        $item = $items->find((int) $idBarang);

        if ($item === null) {
            throw new RuntimeException('Barang tidak ditemukan.');
        }

        return $item;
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
