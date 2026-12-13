<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../core/Helper.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/MasterDataModel.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/ReportModel.php';
require_once __DIR__ . '/../models/FacilityItemModel.php';

/**
 * Handler aksi POST modul Admin.
 *
 * Entry point tunggal handle(): setiap permintaan melewati
 * Auth::guard([Admin]) dan verifikasi CSRF sebelum dispatch ke
 * aksi berdasarkan $_POST['action']. Semua operasi tulis berakhir
 * dengan flash + redirect (Post/Redirect/Get).
 *
 * Validasi bisnis (panjang, duplikasi) dilakukan oleh model melalui
 * InvalidArgumentException / RuntimeException, sehingga aksi di
 * controller cukup meneruskan input dan menangkap pengecualiannya.
 */
final class AdminController
{
    private MasterDataModel $master;

    private UserModel $users;

    private ReportModel $reports;

    private FacilityItemModel $items;

    private ?string $redirectTarget = null;

    public function __construct(
        ?MasterDataModel $master = null,
        ?UserModel $users = null,
        ?ReportModel $reports = null,
        ?FacilityItemModel $items = null
    ) {
        $this->master = $master ?? new MasterDataModel();
        $this->users = $users ?? new UserModel();
        $this->reports = $reports ?? new ReportModel();
        $this->items = $items ?? new FacilityItemModel();
    }

    /**
     * Dispatch seluruh aksi POST modul Admin.
     */
    public function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Helper::redirect('/pages/admin/dashboard.php');
        }

        Auth::guard([ROLE_ADMIN]);

        // Validasi redirectTarget aman (Allowlist)
        // Hanya gunakan return_to dari POST jika redirectTarget belum ditetapkan
        // oleh action handler (untuk mencegah open redirect dan preserving
        // tujuan detail-laporan.php setelah aksi).
        $allowed = [
            '/pages/admin/data-mahasiswa.php',
            '/pages/admin/data-petugas.php',
            '/pages/admin/lokasi.php',
            '/pages/admin/form-lokasi.php',
            '/pages/admin/kategori.php',
            '/pages/admin/data-barang.php',
            '/pages/admin/tambah-barang.php',
            '/pages/admin/form-kategori.php',
            '/pages/admin/form-jenis.php',
            '/pages/admin/form-mahasiswa.php',
            '/pages/admin/form-petugas.php',
            '/pages/admin/dashboard.php',
            '/pages/admin/manajemen-laporan.php',
            '/pages/admin/detail-laporan.php',
        ];
        $returnTo = $_POST['return_to'] ?? '';
        if (is_string($returnTo) && !isset($this->redirectTarget) && in_array($returnTo, $allowed, true)) {
            $this->redirectTarget = $returnTo;
        }

        $action = (string) ($_POST['action'] ?? '');

        try {
            // Validasi CSRF sebelum dispatch action
            $csrfToken = $_POST['csrf_token'] ?? null;
            if (!is_string($csrfToken)) {
                throw new RuntimeException('Token CSRF tidak valid.');
            }
            Helper::requireCsrf($csrfToken);

            match ($action) {
                'store_category'      => $this->storeCategory(),
                'update_category'     => $this->updateCategory(),
                'deactivate_category' => $this->setCategoryStatus(false),
                'activate_category'   => $this->setCategoryStatus(true),
                'delete_category'     => $this->deleteCategory(),
                'store_location'      => $this->storeLocation(),
                'update_location'     => $this->updateLocation(),
                'deactivate_location' => $this->setLocationStatus(false),
                'activate_location'   => $this->setLocationStatus(true),
                'delete_location'     => $this->deleteLocation(),
                'store_facility_type'      => $this->storeFacilityType(),
                'update_facility_type'     => $this->updateFacilityType(),
                'deactivate_facility_type' => $this->setFacilityTypeStatus(false),
                'activate_facility_type'   => $this->setFacilityTypeStatus(true),
                'delete_facility_type'     => $this->deleteFacilityType(),
                'store_item'               => $this->storeItem(),
                'update_item'              => $this->updateItem(),
                'deactivate_user'          => $this->setUserStatus(false),
                'activate_user'            => $this->setUserStatus(true),
                'store_mahasiswa'          => $this->storeUser(ROLE_MAHASISWA),
                'update_mahasiswa'         => $this->updateUser(ROLE_MAHASISWA),
                'store_petugas'            => $this->storeUser(ROLE_PETUGAS),
                'update_petugas'           => $this->updateUser(ROLE_PETUGAS),
                'update_report_status'     => $this->updateReportStatus(),
                'assign_petugas'           => $this->assignPetugas(),
                default               => throw new InvalidArgumentException('Aksi tidak dikenal.'),
            };
        } catch (PDOException $exception) {
            error_log('[ADMIN] ' . $exception->getMessage());
            Helper::flash('error', 'Operasi gagal karena gangguan sistem. Silakan coba lagi.');
        } catch (InvalidArgumentException | RuntimeException $exception) {
            Helper::flash('error', $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('[ADMIN] ' . $exception->getMessage());
            Helper::flash('error', 'Terjadi kesalahan. Silakan coba lagi.');
        }

        Helper::redirect($this->redirectTarget ?? $this->redirectFor($action));
    }

    // =================================================================
    // Kategori fasilitas
    // =================================================================

    private function storeCategory(): void
    {
        $data = [
            'nama_kategori' => (string) ($_POST['nama'] ?? ''),
            'deskripsi'     => (string) ($_POST['deskripsi'] ?? ''),
            'status_aktif'  => (string) ($_POST['status'] ?? 'Aktif'),
        ];

        $_SESSION['admin_category_old'] = [
            'nama'      => $data['nama_kategori'],
            'deskripsi' => $data['deskripsi'],
            'status'    => $data['status_aktif'],
        ];
        $this->redirectTarget = '/pages/admin/form-kategori.php';

        $this->master->createCategory($data);

        unset($_SESSION['admin_category_old']);
        $this->redirectTarget = '/pages/admin/kategori.php';

        Helper::flash('success', 'Kategori baru disimpan.');
    }

    private function updateCategory(): void
    {
        $id = $this->categoryId();

        if ($this->master->findCategory($id) === null) {
            throw new InvalidArgumentException('Kategori tidak ditemukan.');
        }

        $data = [
            'nama_kategori' => (string) ($_POST['nama'] ?? ''),
            'deskripsi'     => (string) ($_POST['deskripsi'] ?? ''),
            'status_aktif'  => (string) ($_POST['status'] ?? 'Aktif'),
        ];

        $this->redirectTarget = '/pages/admin/form-kategori.php?id=' . $id;
        $_SESSION['admin_category_edit_old'] = [
            'nama'      => $data['nama_kategori'],
            'deskripsi' => $data['deskripsi'],
            'status'    => $data['status_aktif'],
        ];

        $this->master->updateCategory($id, $data);

        unset($_SESSION['admin_category_edit_old']);
        $this->redirectTarget = '/pages/admin/kategori.php';

        Helper::flash('success', 'Kategori berhasil diperbarui.');
    }

    private function setCategoryStatus(bool $active): void
    {
        $id = $this->categoryId();
        $category = $this->master->findCategory($id);

        if ($category === null) {
            throw new InvalidArgumentException('Kategori tidak ditemukan.');
        }

        $this->master->setCategoryStatus($id, $active);

        $label = (string) ($category['nama_kategori'] ?? '');
        Helper::flash('success', $active
            ? 'Kategori ' . $label . ' diaktifkan.'
            : 'Kategori ' . $label . ' dinonaktifkan.');
    }

    private function deleteCategory(): void
    {
        $id = $this->categoryId();

        if ($this->master->findCategory($id) === null) {
            throw new InvalidArgumentException('Kategori tidak ditemukan.');
        }

        $this->master->deleteCategory($id);

        Helper::flash('success', 'Kategori dihapus secara permanen.');
    }

    private function storeLocation(): void
    {
        $gedung = $this->postString('gedung');
        $lantai = $this->postString('lantai');
        $namaRuangan = $this->postString('nama_ruangan');
        $keterangan = $this->postString('keterangan');
        $status = $this->postString('status');

        $_SESSION['admin_location_old'] = [
            'gedung'       => $gedung,
            'lantai'       => $lantai,
            'nama_ruangan' => $namaRuangan,
            'keterangan'   => $keterangan,
            'status'       => $status,
        ];
        $this->redirectTarget = '/pages/admin/form-lokasi.php';

        $this->master->createLocation([
            'gedung'       => $gedung,
            'lantai'       => $lantai,
            'nama_ruangan' => $namaRuangan,
            'keterangan'   => $keterangan,
            'status_aktif' => $status,
        ]);

        unset($_SESSION['admin_location_old']);
        $this->redirectTarget = '/pages/admin/lokasi.php';

        Helper::flash('success', 'Lokasi baru disimpan.');
    }

    private function updateLocation(): void
    {
        $id = $this->locationId();

        if ($this->master->findLocation($id) === null) {
            throw new InvalidArgumentException('Lokasi tidak ditemukan.');
        }

        $gedung = $this->postString('gedung');
        $lantai = $this->postString('lantai');
        $namaRuangan = $this->postString('nama_ruangan');
        $keterangan = $this->postString('keterangan');
        $status = $this->postString('status');

        $this->redirectTarget = '/pages/admin/form-lokasi.php?id=' . $id;
        $_SESSION['admin_location_edit_old'] = [
            'gedung'       => $gedung,
            'lantai'       => $lantai,
            'nama_ruangan' => $namaRuangan,
            'keterangan'   => $keterangan,
            'status'       => $status,
        ];

        $this->master->updateLocation($id, [
            'gedung'       => $gedung,
            'lantai'       => $lantai,
            'nama_ruangan' => $namaRuangan,
            'keterangan'   => $keterangan,
            'status_aktif' => $status,
        ]);

        unset($_SESSION['admin_location_edit_old']);
        $this->redirectTarget = '/pages/admin/lokasi.php';

        Helper::flash('success', 'Lokasi berhasil diperbarui.');
    }

    private function setLocationStatus(bool $active): void
    {
        $id = $this->locationId();
        $loc = $this->master->findLocation($id);

        if ($loc === null) {
            throw new InvalidArgumentException('Lokasi tidak ditemukan.');
        }

        $this->master->setLocationStatus($id, $active);

        $label = $loc['gedung'] . ' - ' . $loc['nama_ruangan'];
        Helper::flash('success', 'Lokasi ' . $label . ($active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    private function deleteLocation(): void
    {
        $id = $this->locationId();

        if ($this->master->findLocation($id) === null) {
            throw new InvalidArgumentException('Lokasi tidak ditemukan.');
        }

        $this->master->deleteLocation($id);

        Helper::flash('success', 'Lokasi dihapus secara permanen.');
    }

    /**
     * Membaca dan memvalidasi input string POST secara ketat (menolak array, objek, non-scalar).
     */
    private function postString(string $key, string $default = '', bool $trim = true): string
    {
        if (!isset($_POST[$key])) {
            return $default;
        }

        $value = $_POST[$key];

        if (is_array($value) || is_object($value) || is_resource($value)) {
            throw new InvalidArgumentException('Format input tidak valid.');
        }

        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        if (!is_scalar($value)) {
            throw new InvalidArgumentException('Format input tidak valid.');
        }

        $str = (string) $value;
        return $trim ? trim($str) : $str;
    }
    private function locationId(): int
    {
        $raw = $_POST['id_lokasi'] ?? '';
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false || $id === null) {
            throw new InvalidArgumentException('ID lokasi tidak valid.');
        }

        return $id;
    }

    /**
     * Validasi ID dari POST: wajib angka positif.
     */
    private function categoryId(): int
    {
        $id = (int) ($_POST['id_kategori'] ?? 0);

        if ($id <= 0) {
            throw new InvalidArgumentException('ID kategori tidak valid.');
        }

        return $id;
    }

    private function storeFacilityType(): void
    {
        $data = [
            'id_kategori'  => (int) ($_POST['id_kategori'] ?? 0),
            'nama_fasilitas' => (string) ($_POST['nama'] ?? ''),
            'deskripsi'    => (string) ($_POST['deskripsi'] ?? ''),
            'icon'         => (string) ($_POST['icon'] ?? 'build'),
            'status_aktif' => (string) ($_POST['status'] ?? 'Aktif'),
        ];

        $_SESSION['admin_jenis_old'] = [
            'id_kategori' => $data['id_kategori'],
            'nama'        => $data['nama_fasilitas'],
            'deskripsi'   => $data['deskripsi'],
            'status'      => $data['status_aktif'],
        ];
        $this->redirectTarget = '/pages/admin/form-jenis.php';

        $this->master->createFacilityType($data);

        unset($_SESSION['admin_jenis_old']);
        $this->redirectTarget = '/pages/admin/kategori.php';

        Helper::flash('success', 'Jenis fasilitas baru disimpan.');
    }

    private function updateFacilityType(): void
    {
        $id = $this->facilityTypeId();

        if ($this->master->findFacilityType($id) === null) {
            throw new InvalidArgumentException('Jenis fasilitas tidak ditemukan.');
        }

        $data = [
            'id_kategori'  => (int) ($_POST['id_kategori'] ?? 0),
            'nama_fasilitas' => (string) ($_POST['nama'] ?? ''),
            'deskripsi'    => (string) ($_POST['deskripsi'] ?? ''),
            'icon'         => (string) ($_POST['icon'] ?? 'build'),
            'status_aktif' => (string) ($_POST['status'] ?? 'Aktif'),
        ];

        $this->redirectTarget = '/pages/admin/form-jenis.php?id=' . $id;
        $_SESSION['admin_jenis_edit_old'] = [
            'id_kategori' => $data['id_kategori'],
            'nama'        => $data['nama_fasilitas'],
            'deskripsi'   => $data['deskripsi'],
            'status'      => $data['status_aktif'],
        ];

        $this->master->updateFacilityType($id, $data);

        unset($_SESSION['admin_jenis_edit_old']);
        $this->redirectTarget = '/pages/admin/kategori.php';

        Helper::flash('success', 'Jenis fasilitas berhasil diperbarui.');
    }

    private function setFacilityTypeStatus(bool $active): void
    {
        $id = $this->facilityTypeId();
        $type = $this->master->findFacilityType($id);

        if ($type === null) {
            throw new InvalidArgumentException('Jenis fasilitas tidak ditemukan.');
        }

        $this->master->setFacilityTypeStatus($id, $active);

        $label = (string) ($type['nama_fasilitas'] ?? '');
        Helper::flash('success', $active
            ? 'Jenis ' . $label . ' diaktifkan.'
            : 'Jenis ' . $label . ' dinonaktifkan.');
    }

    private function facilityTypeId(): int
    {
        $id = (int) ($_POST['id_jenis'] ?? 0);

        if ($id <= 0) {
            throw new InvalidArgumentException('ID jenis fasilitas tidak valid.');
        }

        return $id;
    }

    private function deleteFacilityType(): void
    {
        $id = $this->facilityTypeId();

        if ($this->master->findFacilityType($id) === null) {
            throw new InvalidArgumentException('Jenis fasilitas tidak ditemukan.');
        }

        $this->master->deleteFacilityType($id);

        Helper::flash('success', 'Jenis fasilitas dihapus secara permanen.');
    }

    // =================================================================
    // Barang fasilitas (Create / Update)
    // =================================================================

    private function storeItem(): void
    {
        $idKategori = (int) ($_POST['id_kategori'] ?? 0);
        $idJenis = (int) ($_POST['id_jenis'] ?? 0);
        $idLokasi = (int) ($_POST['id_lokasi'] ?? 0);
        $kodeBarang = trim((string) ($_POST['kode_barang'] ?? ''));
        $namaLabel = trim((string) ($_POST['nama_label'] ?? ''));
        $kondisi = (string) ($_POST['kondisi'] ?? KONDISI_BAIK);

        $_SESSION['admin_item_old'] = [
            'id_kategori' => $idKategori,
            'id_jenis'    => $idJenis,
            'id_lokasi'   => $idLokasi,
            'kode_barang' => $kodeBarang,
            'nama_label'  => $namaLabel,
            'kondisi'     => $kondisi,
        ];

        if ($idKategori <= 0 || $idJenis <= 0 || $idLokasi <= 0) {
            throw new InvalidArgumentException('Kategori, jenis fasilitas, dan lokasi wajib dipilih.');
        }

        $item = $this->master->findFacilityType($idJenis);
        if ($item === null || (int) ($item['id_kategori'] ?? 0) !== $idKategori) {
            throw new InvalidArgumentException('Jenis fasilitas tidak valid untuk kategori yang dipilih.');
        }

        if ($kodeBarang === '' || $namaLabel === '') {
            throw new InvalidArgumentException('Kode barang dan nama label wajib diisi.');
        }

        if (strlen($kodeBarang) > 20) {
            throw new InvalidArgumentException('Kode barang maksimal 20 karakter.');
        }

        if (strlen($namaLabel) > 120) {
            throw new InvalidArgumentException('Nama label maksimal 120 karakter.');
        }

        if (!in_array($kondisi, KONDISI_LIST, true)) {
            throw new InvalidArgumentException('Kondisi fasilitas tidak valid.');
        }

        if ($this->items->kodeExists($kodeBarang)) {
            throw new InvalidArgumentException('Kode barang sudah digunakan.');
        }

        $createdBy = Auth::id();
        if ($createdBy === null) {
            throw new RuntimeException('User admin tidak valid.');
        }

        $this->items->create([
            'id_kategori'  => $idKategori,
            'id_jenis'     => $idJenis,
            'id_lokasi'    => $idLokasi,
            'kode_barang'  => $kodeBarang,
            'nama_label'   => $namaLabel,
            'kondisi'      => $kondisi,
            'status_aktif' => 1,
            'created_by'   => $createdBy,
        ]);

        unset($_SESSION['admin_item_old']);
        $this->redirectTarget = '/pages/admin/data-barang.php';

        Helper::flash('success', 'Barang berhasil ditambahkan.');
    }

    private function updateItem(): void
    {
        $id = $this->itemItemId();

        $item = $this->items->find($id);
        if ($item === null) {
            throw new InvalidArgumentException('Barang tidak ditemukan.');
        }

        $idKategori = (int) ($_POST['id_kategori'] ?? 0);
        $idJenis = (int) ($_POST['id_jenis'] ?? 0);
        $idLokasi = (int) ($_POST['id_lokasi'] ?? 0);
        $kodeBarang = trim((string) ($_POST['kode_barang'] ?? ''));
        $namaLabel = trim((string) ($_POST['nama_label'] ?? ''));
        $kondisi = (string) ($_POST['kondisi'] ?? KONDISI_BAIK);

        // Gagal validasi: tetap di halaman edit dengan isian dipertahankan.
        $this->redirectTarget = '/pages/admin/edit-barang.php?id=' . $id;
        $_SESSION['admin_item_edit_old'] = [
            'id_kategori' => $idKategori,
            'id_jenis'    => $idJenis,
            'id_lokasi'   => $idLokasi,
            'kode_barang' => $kodeBarang,
            'nama_label'  => $namaLabel,
            'kondisi'     => $kondisi,
        ];

        if ($idKategori <= 0 || $idJenis <= 0 || $idLokasi <= 0) {
            throw new InvalidArgumentException('Kategori, jenis fasilitas, dan lokasi wajib dipilih.');
        }

        $jenis = $this->master->findFacilityType($idJenis);
        if ($jenis === null || (int) ($jenis['id_kategori'] ?? 0) !== $idKategori) {
            throw new InvalidArgumentException('Jenis fasilitas tidak valid untuk kategori yang dipilih.');
        }

        if ($kodeBarang === '' || $namaLabel === '') {
            throw new InvalidArgumentException('Kode barang dan nama label wajib diisi.');
        }

        if (strlen($kodeBarang) > 20) {
            throw new InvalidArgumentException('Kode barang maksimal 20 karakter.');
        }

        if (strlen($namaLabel) > 120) {
            throw new InvalidArgumentException('Nama label maksimal 120 karakter.');
        }

        if (!in_array($kondisi, KONDISI_LIST, true)) {
            throw new InvalidArgumentException('Kondisi fasilitas tidak valid.');
        }

        if ($this->items->kodeExists($kodeBarang, $id)) {
            throw new InvalidArgumentException('Kode barang sudah digunakan.');
        }

        $this->items->update($id, [
            'id_jenis'   => $idJenis,
            'id_lokasi'  => $idLokasi,
            'kode_barang' => $kodeBarang,
            'nama_label'  => $namaLabel,
            'kondisi'     => $kondisi,
        ]);

        unset($_SESSION['admin_item_edit_old']);
        $this->redirectTarget = '/pages/admin/data-barang.php';

        Helper::flash('success', 'Barang berhasil diperbarui.');
    }

    private function itemItemId(): int
    {
        $raw = $_POST['id_barang'] ?? '';
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false || $id === null) {
            throw new InvalidArgumentException('ID barang tidak valid.');
        }

        return $id;
    }

    // =================================================================
    // Manajemen pengguna (aktivasi / penonaktifan akun)
    // =================================================================

    /**
     * Nonaktifkan/aktifkan akun Mahasiswa atau Petugas.
     *
     * Operasi target dibatasi pada role Mahasiswa dan Petugas (PRD 4.3).
     * Admin tidak dapat menonaktifkan akunnya sendiri, dan target role
     * Admin ditolak sekalipun POST dimanipulasi manual.
     */
    private function setUserStatus(bool $active): void
    {
        $targetId = $this->userId();
        $target = $this->users->findById($targetId);

        if ($target === null) {
            throw new InvalidArgumentException('Akun tidak ditemukan.');
        }

        $targetRole = (string) ($target['nama_role'] ?? '');
        if (!in_array($targetRole, [ROLE_MAHASISWA, ROLE_PETUGAS], true)) {
            throw new InvalidArgumentException('Hanya akun Mahasiswa atau Petugas yang dapat dikelola.');
        }

        if (!$active && Auth::id() === $targetId) {
            throw new InvalidArgumentException('Anda tidak dapat menonaktifkan akun sendiri.');
        }

        // Tentukan halaman redirect berdasarkan role target yang sudah divalidasi
        $this->redirectTarget = ($targetRole === ROLE_PETUGAS)
            ? '/pages/admin/data-petugas.php'
            : '/pages/admin/data-mahasiswa.php';

        $desiredStatus = $active ? STATUS_AKUN_AKTIF : STATUS_AKUN_NONAKTIF;
        $currentStatus = (string) ($target['status_akun'] ?? '');

        if ($currentStatus === $desiredStatus) {
            $label = (string) ($target['nama'] ?? '');
            Helper::flash('info', 'Akun ' . $label . ' sudah ' . ($active ? 'aktif' : 'nonaktif') . '.');
            return;
        }

        $updated = $this->users->updateStatus($targetId, $desiredStatus);

        if (!$updated) {
            throw new RuntimeException('Gagal memperbarui status akun.');
        }

        $label = (string) ($target['nama'] ?? '');
        Helper::flash('success', $active
            ? 'Akun ' . $label . ' diaktifkan.'
            : 'Akun ' . $label . ' dinonaktifkan.');
    }

    private function userId(): int
    {
        $raw = $_POST['id_user'] ?? '';
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false || $id === null) {
            throw new InvalidArgumentException('ID pengguna tidak valid.');
        }

        return $id;
    }

    /**
     * Path form dan daftar untuk role pengguna yang dikelola.
     *
     * @return array{0:string,1:string}
     */
    private function userPaths(string $roleName): array
    {
        return $roleName === ROLE_PETUGAS
            ? ['/pages/admin/form-petugas.php', '/pages/admin/data-petugas.php']
            : ['/pages/admin/form-mahasiswa.php', '/pages/admin/data-mahasiswa.php'];
    }

    private function storeUser(string $roleName): void
    {
        [$formPath, $listPath] = $this->userPaths($roleName);
        $oldKey = $roleName === ROLE_PETUGAS ? 'admin_petugas_old' : 'admin_mahasiswa_old';

        // Role ditentukan server; kegagalan kembali ke form dengan isian lama.
        $this->redirectTarget = $formPath;

        $nama = $this->postString('nama');
        $email = strtolower($this->postString('email'));
        $nimNip = $this->postString('nim_nip');
        $noHp = $this->postString('no_hp');
        $password = $this->postString('password', '', false);

        // Password tidak pernah disimpan ke session.
        $_SESSION[$oldKey] = [
            'nama'    => $nama,
            'email'   => $email,
            'nim_nip' => $nimNip,
            'no_hp'   => $noHp,
        ];

        if ($nama === '' || $email === '' || $nimNip === '' || $password === '') {
            throw new InvalidArgumentException('Nama, email, NIM/NIP, dan password wajib diisi.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        $roles = $this->users->roles();
        $idRole = 0;
        foreach ($roles as $r) {
            if (($r['nama_role'] ?? '') === $roleName) {
                $idRole = (int) ($r['id_role'] ?? 0);
                break;
            }
        }

        if ($idRole <= 0) {
            throw new InvalidArgumentException('Role akun tidak valid.');
        }

        if ($this->users->emailExists($email)) {
            throw new RuntimeException('Email sudah terdaftar.');
        }

        if ($this->users->nimNipExists($nimNip)) {
            throw new RuntimeException('NIM/NIP sudah terdaftar.');
        }

        $this->users->create([
            'id_role'     => $idRole,
            'nama'        => $nama,
            'email'       => $email,
            'password'    => $password,
            'nim_nip'     => $nimNip,
            'no_hp'       => $noHp,
            'status_akun' => STATUS_AKUN_AKTIF,
        ]);

        unset($_SESSION[$oldKey]);
        $this->redirectTarget = $listPath;
        Helper::flash('success', 'Akun ' . $nama . ' berhasil ditambahkan.');
    }

    private function updateUser(string $roleName): void
    {
        [$formPath, $listPath] = $this->userPaths($roleName);
        $oldKey = $roleName === ROLE_PETUGAS ? 'admin_petugas_edit_old' : 'admin_mahasiswa_edit_old';

        $this->redirectTarget = $listPath;

        $targetId = $this->userId();
        $target = $this->users->findById($targetId);

        if ($target === null) {
            throw new InvalidArgumentException('Akun tidak ditemukan.');
        }

        // ID milik role lain ditolak.
        if ((string) ($target['nama_role'] ?? '') !== $roleName) {
            throw new InvalidArgumentException('Akun tidak sesuai dengan jenis pengguna yang dikelola.');
        }

        $this->redirectTarget = $formPath . '?id=' . $targetId;

        $nama = $this->postString('nama');
        $email = strtolower($this->postString('email'));
        $nimNip = $this->postString('nim_nip');
        $noHp = $this->postString('no_hp');
        $password = $this->postString('password', '', false);

        // Password tidak pernah disimpan ke session.
        $_SESSION[$oldKey] = [
            'nama'    => $nama,
            'email'   => $email,
            'nim_nip' => $nimNip,
            'no_hp'   => $noHp,
        ];

        if ($nama === '' || $email === '' || $nimNip === '') {
            throw new InvalidArgumentException('Nama, email, dan NIM/NIP wajib diisi.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        if ($password !== '' && strlen($password) < 8) {
            throw new InvalidArgumentException('Password minimal 8 karakter.');
        }

        $updated = $this->users->updateManagedProfile($targetId, [
            'nama'    => $nama,
            'email'   => $email,
            'nim_nip' => $nimNip,
            'no_hp'   => $noHp,
        ]);

        if (!$updated) {
            Helper::flash('error', 'Gagal memperbarui data akun.');
            return;
        }

        // Password kosong berarti tidak diubah.
        if ($password !== '') {
            $this->users->updatePassword($targetId, password_hash($password, PASSWORD_DEFAULT));
        }

        unset($_SESSION[$oldKey]);
        $this->redirectTarget = $listPath;
        Helper::flash('success', 'Data akun ' . $nama . ' berhasil diperbarui.');
    }

    /**
     * Halaman asal aksi untuk redirect Post/Redirect/Get.
     *
     * Diperluas seiring bertambahnya modul Admin (menghindari
     * hardcode satu halaman di banyak titik).
     */
    // =================================================================
    // Manajemen Laporan: Update Status & Assign Petugas
    // =================================================================

    /**
     * Update status laporan oleh Admin.
     *
     * Validasi:
     * - ID laporan wajib integer positif
     * - Status baru harus sesuai STATUS_LAPORAN_LIST
     * - Admin berwenang memilih status apa pun dari STATUS_LAPORAN_LIST
     *   (override manual sesuai kewenangan Admin, bukan transisi flow).
     * - Catatan wajib untuk status Ditolak
     * - Opsional: assign/reassign petugas
     */
    private function updateReportStatus(): void
    {
        $idLaporan = $this->reportId();

        // Cek apakah laporan ada di database
        $current = $this->reports->find($idLaporan);
        if ($current === null) {
            // ID tidak valid atau laporan tidak ditemukan → fallback aman
            $this->redirectTarget = '/pages/admin/manajemen-laporan.php';
            throw new RuntimeException('Laporan tidak ditemukan.');
        }

        // ID laporan sudah tervalidasi dan ada di DB; kembali ke detail laporan
        // yang sama baik aksi berhasil maupun gagal (flash error tetap tampil).
        $this->redirectTarget = '/pages/admin/detail-laporan.php?id=' . $idLaporan;

        $statusBaru = $this->postString('status');
        $catatan = $this->postString('catatan');
        $idPetugasRaw = $_POST['id_petugas'] ?? '';

        // Validasi status baru
        if (!in_array($statusBaru, STATUS_LAPORAN_LIST, true)) {
            throw new InvalidArgumentException('Status laporan tidak valid.');
        }

        // Ambil status saat ini untuk validasi flow
        $current = $this->reports->find($idLaporan);
        if ($current === null) {
            throw new RuntimeException('Laporan tidak ditemukan.');
        }

        $statusSaatIni = (string) $current['status_laporan'];

        // Admin override: jangan buat riwayat baru jika status dipilih sama dengan status saat ini
        if ($statusBaru === $statusSaatIni) {
            $label = $current['kode_laporan'] ?? ("ID $idLaporan");
            Helper::flash('info', "Laporan sudah berstatus $statusSaatIni, perubahan tidak dilakukan.");
            $this->redirectTarget = '/pages/admin/detail-laporan.php?id=' . $idLaporan;
            return;
        }

        // Catatan wajib untuk status Ditolak
        if ($statusBaru === STATUS_LAPORAN_DITOLAK && trim($catatan) === '') {
            throw new InvalidArgumentException('Catatan penolakan wajib diisi.');
        }

        // Validasi petugas jika disertakan
        $idPetugas = null;
        if ($idPetugasRaw !== '' && $idPetugasRaw !== '0') {
            $idPetugas = filter_var($idPetugasRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($idPetugas === false || $idPetugas === null) {
                throw new InvalidArgumentException('ID petugas tidak valid.');
            }
            // assertPetugas akan dipanggil di model (validasi role Petugas & aktif)
        }

        $idUser = Auth::id();
        if ($idUser === null) {
            throw new RuntimeException('User admin tidak valid.');
        }

        $this->reports->updateStatus($idLaporan, $statusBaru, $idUser, $catatan !== '' ? $catatan : null, $idPetugas);

        $label = $current['kode_laporan'] ?? ("ID $idLaporan");
        Helper::flash('success', "Status laporan $label diperbarui menjadi $statusBaru.");

        $this->redirectTarget = '/pages/admin/detail-laporan.php?id=' . $idLaporan;
    }

    /**
     * Assign atau reassign petugas ke laporan (tanpa mengubah status).
     */
    private function assignPetugas(): void
    {
        $idLaporan = $this->reportId();

        // Validasi laporan ada terlebih dahulu
        $current = $this->reports->find($idLaporan);
        if ($current === null) {
            // Laporan tidak ditemukan → fallback ke manajemen-laporan.php
            $this->redirectTarget = '/pages/admin/manajemen-laporan.php';
            throw new RuntimeException('Laporan tidak ditemukan.');
        }

        // ID laporan valid dan ada di DB → set redirect ke detail laporan
        $this->redirectTarget = '/pages/admin/detail-laporan.php?id=' . $idLaporan;

        $idPetugasRaw = $_POST['id_petugas'] ?? '';

        // Izinkan pengosongan penugasan (null) atau set petugas baru
        $idPetugas = null;
        if ($idPetugasRaw !== '' && $idPetugasRaw !== '0') {
            $idPetugas = filter_var($idPetugasRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($idPetugas === false || $idPetugas === null) {
                throw new InvalidArgumentException('ID petugas tidak valid.');
            }
            // assertPetugas dipanggil di model
        }

        $this->reports->assignPetugas($idLaporan, $idPetugas);

        $label = $current['kode_laporan'] ?? ("ID $idLaporan");
        $msg = $idPetugas !== null
            ? "Petugas ditugaskan ke laporan $label."
            : "Penugasan petugas dihapus dari laporan $label.";
        Helper::flash('success', $msg);
    }

    /**
     * Validasi ID laporan dari POST: wajib angka positif.
     */
    private function reportId(): int
    {
        $raw = $_POST['id_laporan'] ?? '';
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($id === false || $id === null) {
            throw new InvalidArgumentException('ID laporan tidak valid.');
        }

        return $id;
    }

    private function redirectFor(string $action): string
    {
        if ($this->redirectTarget !== null) {
            return $this->redirectTarget;
        }

        if (str_contains($action, 'location')) {
            return '/pages/admin/lokasi.php';
        }

        if (str_contains($action, 'report')) {
            return '/pages/admin/manajemen-laporan.php';
        }

        if (str_contains($action, 'item')) {
            return '/pages/admin/data-barang.php';
        }

        return str_contains($action, 'category') || str_contains($action, 'facility_type')
            ? '/pages/admin/kategori.php'
            : '/pages/admin/dashboard.php';
    }

    public static function getDashboardData(): array
    {
        $reportModel = new ReportModel();
        $userModel = new UserModel();

        return [
            'stats_summary'   => $reportModel->statsSummary(),
            'stats_by_category' => $reportModel->statsByCategory(),
            'latest_reports'    => $reportModel->latest(5),
            'mahasiswa_count'   => $userModel->countByRole(ROLE_MAHASISWA),
            'petugas_count'     => $userModel->countByRole(ROLE_PETUGAS),
        ];
    }

    public static function listItems(array $filters = []): array
    {
        $itemsModel = new FacilityItemModel();

        $limit = 10;
        $offset = 0;

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        if ($page < 1) {
            $page = 1;
        }
        $offset = ($page - 1) * $limit;

        $items = $itemsModel->all(array_merge($filters, [
            'limit' => $limit,
            'offset' => $offset,
        ]));

        $total = $itemsModel->countAll($filters);

        return [
            'items' => $items,
            'page' => $page,
            'total' => $total,
            'total_pages' => (int) ceil($total / $limit),
            'filters' => $filters,
        ];
    }
}
