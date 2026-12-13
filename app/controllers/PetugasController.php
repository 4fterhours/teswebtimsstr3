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
 * Handler aksi POST Modul Petugas untuk penanganan laporan & manajemen barang.
 *
 * Enam aksi:
 * - verify_report    : Menunggu → Diverifikasi (catatan opsional).
 * - reject_report    : Menunggu → Ditolak (alasan wajib, sesuai PRD §6.6).
 * - start_processing : Diverifikasi → Diproses (catatan perkembangan opsional).
 * - complete_report  : Diproses → Selesai (catatan penyelesaian + kondisi
 *                      barang setelah perbaikan wajib, PRD §6.6/§7).
 * - deactivate_item  : nonaktifkan barang (PRD §6.4 — tanpa hapus permanen).
 * - activate_item    : aktifkan kembali barang nonaktif (soft, idempoten).
 *
 * Ketentuan akses:
 * - Hanya role Petugas (Auth::guard).
 * - Setiap aksi laporan hanya menerima status asal yang sesuai alur PRD §7
 *   (Menunggu → Diverifikasi → Diproses → Selesai); status terminal
 *   (Selesai/Ditolak) tidak dapat diproses ulang.
 * - Laporan yang sudah ditugaskan (id_petugas) hanya boleh diubah oleh
 *   petugas yang ditugaskan; laporan belum ditugaskan (NULL) dapat
 *   diproses oleh petugas mana pun (PRD §9.2 — belum ada penugasan awal).
 *   Penugasan tidak pernah dibuat otomatis di sini (Assign Petugas terpisah).
 * - Perubahan status berjalan dalam transaksi model (updateStatus) beserta
 *   jaminan $expectedStatus agar transisi tidak basi (TOCTOU) — termasuk
 *   mencegah penyelesaian ganda akibat halaman lama / double submit.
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
            $this->redirectTarget = in_array($action, ['deactivate_item', 'activate_item', 'create_item', 'update_item'], true)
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
                'start_processing' => $this->startProcessing($user),
                'complete_report' => $this->completeReport($user),
                'deactivate_item' => $this->deactivateItem(),
                'activate_item' => $this->activateItem(),
                'create_item' => $this->createItem(),
                'update_item' => $this->updateItem(),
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
        $report = $this->loadActionableReport(
            $idUser,
            [STATUS_LAPORAN_MENUNGGU],
            'Hanya laporan berstatus Menunggu yang dapat diverifikasi atau ditolak.'
        );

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
        $report = $this->loadActionableReport(
            $idUser,
            [STATUS_LAPORAN_MENUNGGU],
            'Hanya laporan berstatus Menunggu yang dapat diverifikasi atau ditolak.'
        );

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
     * Tindak lanjut penanganan: Diverifikasi → Diproses (PRD §6.6/§7).
     *
     * Catatan perkembangan opsional; status asal wajib Diverifikasi baik saat
     * pembacaan (loadActionableReport) maupun di dalam transaksi
     * ($expectedStatus) sehingga halaman lama tidak dapat melompati alur.
     *
     * @param array<string, mixed> $user User aktif dari Auth.
     * @throws InvalidArgumentException|RuntimeException
     */
    private function startProcessing(array $user): void
    {
        $idUser = $this->actorId($user);
        $report = $this->loadActionableReport(
            $idUser,
            [STATUS_LAPORAN_DIVERIFIKASI],
            'Hanya laporan berstatus Diverifikasi yang dapat mulai diproses.'
        );

        $catatan = $this->postString('catatan');
        if ($catatan !== '') {
            $catatan = $this->assertValidCatatan($catatan);
        } else {
            $catatan = null;
        }

        $this->reports->updateStatus(
            (int) $report['id_laporan'],
            STATUS_LAPORAN_DIPROSES,
            $idUser,
            $catatan,
            null,
            STATUS_LAPORAN_DIVERIFIKASI
        );

        Helper::flash(
            'success',
            'Laporan ' . (string) ($report['kode_laporan'] ?? '') . ' mulai diproses.',
            'success'
        );
    }

    /**
     * Penyelesaian penanganan: Diproses → Selesai (PRD §6.6/§7).
     *
     * Catatan penyelesaian dan kondisi barang setelah perbaikan wajib serta
     * divalidasi ulang di server (nilai hanya dari KONDISI_LIST). Status,
     * selesai_at, kondisi barang, dan riwayat disimpan dalam satu transaksi
     * model; $expectedStatus mencegah penyelesaian berulang akibat halaman
     * lama atau double submit.
     *
     * @param array<string, mixed> $user User aktif dari Auth.
     * @throws InvalidArgumentException|RuntimeException
     */
    private function completeReport(array $user): void
    {
        $idUser = $this->actorId($user);
        $report = $this->loadActionableReport(
            $idUser,
            [STATUS_LAPORAN_DIPROSES],
            'Hanya laporan berstatus Diproses yang dapat diselesaikan.'
        );

        $catatan = $this->postString('catatan');
        if ($catatan === '') {
            throw new InvalidArgumentException('Catatan penyelesaian wajib diisi.');
        }
        $catatan = $this->assertValidCatatan($catatan);

        $kondisi = $this->postString('kondisi');
        if ($kondisi === '') {
            throw new InvalidArgumentException('Kondisi barang setelah perbaikan wajib dipilih.');
        }
        if (!in_array($kondisi, KONDISI_LIST, true)) {
            throw new InvalidArgumentException('Kondisi barang setelah perbaikan tidak valid.');
        }

        $this->reports->updateStatus(
            (int) $report['id_laporan'],
            STATUS_LAPORAN_SELESAI,
            $idUser,
            $catatan,
            null,
            STATUS_LAPORAN_DIPROSES,
            $kondisi
        );

        Helper::flash(
            'success',
            'Laporan ' . (string) ($report['kode_laporan'] ?? '') . ' berhasil diselesaikan.',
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
     * Validasi umum aksi laporan: ID, keberadaan, status asal yang diizinkan,
     * dan hak akses penugasan laporan.
     *
     * @param int                $idUser           Petugas yang beraksi.
     * @param array<int, string> $allowedStatuses  Status asal yang boleh diproses aksi ini.
     * @param string             $statusMessage    Pesan bila status saat ini tidak diizinkan.
     * @return array<string, mixed> Data laporan dari ReportModel::find().
     * @throws InvalidArgumentException|RuntimeException
     */
    private function loadActionableReport(int $idUser, array $allowedStatuses, string $statusMessage): array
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
        if (!in_array($statusSaatIni, $allowedStatuses, true)) {
            throw new InvalidArgumentException($statusMessage);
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

    /**
     * Buat item baru (create_item).
     *
     * @throws InvalidArgumentException|RuntimeException
     */
    private function createItem(): void
    {
        $user = Auth::user() ?? throw new RuntimeException('Sesi Anda tidak valid. Silakan masuk kembali.');
        $idUser = (int) ($user['id_user'] ?? 0);

        if ($idUser < 1) {
            throw new RuntimeException('Sesi Anda tidak valid. Silakan masuk kembali.');
        }

        $rawIdJenis = $_POST['id_jenis'] ?? '';
        $idJenis = filter_var($rawIdJenis, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idJenis === false || $idJenis === null) {
            throw new InvalidArgumentException('Jenis fasilitas tidak valid.');
        }

        $rawIdLokasi = $_POST['id_lokasi'] ?? '';
        $idLokasi = filter_var($rawIdLokasi, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idLokasi === false || $idLokasi === null) {
            throw new InvalidArgumentException('Lokasi tidak valid.');
        }

        $kodeBarang = trim((string) ($_POST['kode_barang'] ?? ''));
        if ($kodeBarang === '' || strlen($kodeBarang) > 20) {
            throw new InvalidArgumentException('Kode inventaris wajib diisi dan maksimal 20 karakter.');
        }

        $namaLabel = trim((string) ($_POST['nama_label'] ?? ''));
        if ($namaLabel === '' || strlen($namaLabel) > 120) {
            throw new InvalidArgumentException('Nama / identitas barang wajib diisi dan maksimal 120 karakter.');
        }

        $kondisi = (string) ($_POST['kondisi'] ?? KONDISI_BAIK);
        if (!in_array($kondisi, KONDISI_LIST, true)) {
            throw new InvalidArgumentException('Kondisi barang tidak valid.');
        }

        $items = $this->items ?? new FacilityItemModel();

        if ($items->kodeExists($kodeBarang)) {
            throw new RuntimeException('Kode barang sudah digunakan.');
        }

        $items->create([
            'id_jenis'    => (int) $idJenis,
            'id_lokasi'   => (int) $idLokasi,
            'kode_barang' => $kodeBarang,
            'nama_label'  => $namaLabel,
            'kondisi'     => $kondisi,
            'created_by'  => $idUser,
        ]);

        Helper::flash('success', 'Barang ' . $kodeBarang . ' berhasil ditambahkan.', 'success');
    }

    /**
     * Update data barang (update_item).
     *
     * @throws InvalidArgumentException|RuntimeException
     */
    private function updateItem(): void
    {
        $rawIdBarang = $_POST['id_barang'] ?? '';
        $idBarang = filter_var($rawIdBarang, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($idBarang === false || $idBarang === null) {
            throw new InvalidArgumentException('ID barang tidak valid.');
        }
        $idBarang = (int) $idBarang;

        $items = $this->items ?? new FacilityItemModel();
        $item = $items->find($idBarang);

        if ($item === null) {
            throw new RuntimeException('Barang tidak ditemukan.');
        }

        $rawIdJenis = $_POST['id_jenis'] ?? '';
        $idJenis = filter_var($rawIdJenis, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idJenis === false || $idJenis === null) {
            throw new InvalidArgumentException('Jenis fasilitas tidak valid.');
        }

        $rawIdLokasi = $_POST['id_lokasi'] ?? '';
        $idLokasi = filter_var($rawIdLokasi, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idLokasi === false || $idLokasi === null) {
            throw new InvalidArgumentException('Lokasi tidak valid.');
        }

        $kodeBarang = trim((string) ($_POST['kode_barang'] ?? ''));
        if ($kodeBarang === '' || strlen($kodeBarang) > 20) {
            throw new InvalidArgumentException('Kode inventaris wajib diisi dan maksimal 20 karakter.');
        }

        $namaLabel = trim((string) ($_POST['nama_label'] ?? ''));
        if ($namaLabel === '' || strlen($namaLabel) > 120) {
            throw new InvalidArgumentException('Nama / identitas barang wajib diisi dan maksimal 120 karakter.');
        }

        $kondisi = (string) ($_POST['kondisi'] ?? KONDISI_BAIK);
        if (!in_array($kondisi, KONDISI_LIST, true)) {
            throw new InvalidArgumentException('Kondisi barang tidak valid.');
        }

        if ($items->kodeExists($kodeBarang, $idBarang)) {
            throw new RuntimeException('Kode barang sudah digunakan.');
        }

        $items->update($idBarang, [
            'id_jenis'    => (int) $idJenis,
            'id_lokasi'   => (int) $idLokasi,
            'kode_barang' => $kodeBarang,
            'nama_label'  => $namaLabel,
            'kondisi'     => $kondisi,
        ]);

        Helper::flash('success', 'Barang ' . $kodeBarang . ' berhasil diperbarui.', 'success');
    }
}
