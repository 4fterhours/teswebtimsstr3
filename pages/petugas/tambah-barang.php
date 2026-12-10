<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/core/Auth.php';

$currentUser = Auth::guard(['Petugas']);
$pageTitle = 'Tambah Barang';
$activeMenu = 'data-barang';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $pageTitle ?> | <?= APP_NAME ?></title>
<meta name="description" content="<?= APP_NAME ?>: portal pelaporan kerusakan fasilitas kampus.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css?v=2">
</head>
<body data-page="form-barang" data-base="../../">
<div class="app">
<?php require __DIR__ . '/../../app/views/layouts/sidebar.php'; ?>
<div class="main">
  <?php require __DIR__ . '/../../app/views/layouts/topbar.php'; ?>
  <main class="content">
    <div class="page-head">
      <div class="titles"><h1 class="t-display-m">Tambah Barang</h1><p class="secondary">Daftarkan barang baru agar dapat dipilih mahasiswa saat membuat laporan.</p></div>
    </div>
<div class="split">
<form class="card" id="item-form" data-done="Barang baru berhasil disimpan." novalidate style="gap:18px;padding:28px">
  <div class="field"><label for="f-jenis">Jenis Fasilitas</label><select class="select" id="f-jenis" name="jenis"><option value="">Pilih jenis fasilitas (AC, Proyektor, Komputer...)</option><option value="AC">AC</option><option value="Proyektor">Proyektor</option><option value="Komputer">Komputer</option><option value="Meja dan Kursi">Meja dan Kursi</option><option value="Kran Air">Kran Air</option><option value="Access Point">Access Point</option></select></div>
  <div class="field"><label for="f-lokasi">Lokasi Penempatan</label><select class="select" id="f-lokasi" name="lokasi"><option value="">Pilih gedung, lantai, dan ruangan</option><option value="Gedung A, Ruang 101">Gedung A, Ruang 101</option><option value="Gedung A, Ruang 201">Gedung A, Ruang 201</option><option value="Gedung B, Ruang Seminar">Gedung B, Ruang Seminar</option><option value="Gedung B, Lantai 2">Gedung B, Lantai 2</option><option value="Gedung C, Lantai 1">Gedung C, Lantai 1</option><option value="Laboratorium Komputer">Laboratorium Komputer</option></select></div>
  <div class="form-row"><div class="field"><label for="f-kode">Kode Inventaris</label>
<input class="input" id="f-kode" name="kode" type="text" placeholder="mis. AC-003" value=""></div><div class="field"><label for="f-nama">Nama / Identitas Barang</label>
<input class="input" id="f-nama" name="nama" type="text" placeholder="mis. AC Split 2 PK" value=""></div></div>
  <div class="field"><label for="f-kondisi">Kondisi Barang</label><select class="select" id="f-kondisi" name="kondisi"><option value="">Pilih kondisi (Sangat Baik, Baik, Cukup, Buruk)</option><option value="sangat-baik">Sangat Baik</option><option value="baik">Baik</option><option value="cukup">Cukup</option><option value="buruk">Buruk</option></select></div>
  <div class="form-actions"><a class="btn btn-secondary" href="data-barang.php">Batal</a><button class="btn btn-primary" type="submit"><span class="material-symbols-rounded" aria-hidden="true">save</span>Simpan Barang</button></div>
</form>
<aside class="card"><h2 class="t-headline-sm">Alur Pendataan Barang</h2><div class="hint-list"><div class="hint-item"><span class="num">1</span><span>Pilih jenis fasilitas yang tersedia.</span></div><div class="hint-item"><span class="num">2</span><span>Tentukan lokasi penempatan barang.</span></div><div class="hint-item"><span class="num">3</span><span>Masukkan kode inventaris dan identitas barang.</span></div><div class="hint-item"><span class="num">4</span><span>Simpan. Barang langsung dapat dipilih mahasiswa.</span></div></div></aside>
</div>
  </main>
</div>
</div>
<?= Auth::userScript() ?>
<script src="../../assets/js/app.js"></script>
</body>
</html>
