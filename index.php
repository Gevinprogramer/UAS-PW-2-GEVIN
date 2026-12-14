<?php
session_start();
require_once 'Dompet.php';

// Function biasa: format angka ke Rupiah
function formatRupiah(float $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Function biasa: kelas css badge sesuai jenis
function kelasJenis(string $jenis): string
{
    return $jenis === 'pemasukan' ? 'badge-pemasukan' : 'badge-pengeluaran';
}

// Buat objek Dompet dari data session
$dompet = new Dompet($_SESSION['transaksi'] ?? []);

// ===== PROSES FORM (POST) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        switch ($aksi) {
            case 'tambah':
                $t = new Transaksi(
                    $_POST['jenis'] ?? '',
                    $_POST['kategori'] ?? '',
                    $_POST['keterangan'] ?? '',
                    (float) ($_POST['jumlah'] ?? 0),
                    $_POST['tanggal'] ?? ''
                );
                $dompet->tambah($t);
                $_SESSION['pesan'] = ['success', 'Transaksi berhasil ditambahkan.'];
                break;

            case 'hapus':
                $dompet->hapus((int) ($_POST['index'] ?? -1));
                $_SESSION['pesan'] = ['success', 'Transaksi berhasil dihapus.'];
                break;

            case 'reset':
                $dompet = new Dompet();
                $_SESSION['pesan'] = ['warning', 'Semua data direset.'];
                break;
        }
        // Simpan kembali ke session
        $_SESSION['transaksi'] = $dompet->toArray();
    } catch (Exception $e) {
        $_SESSION['pesan'] = ['danger', $e->getMessage()];
    }

    // Post-Redirect-Get: mencegah submit ulang saat refresh
    header('Location: index.php');
    exit;
}

// Ambil pesan flash (sekali tampil)
$pesan = $_SESSION['pesan'] ?? null;
unset($_SESSION['pesan']);
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manajemen Keuangan Pribadi</title>

    <!-- Font -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap (grid, form, tabel) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- CSS buatan sendiri (dimuat setelah Bootstrap agar bisa menimpa) -->
    <link href="style.css" rel="stylesheet">
</head>
<body>
<div class="container py-5" style="max-width: 1000px;">

    <div class="text-center mb-5">
        <h1 class="app-title display-6">Manajemen Keuangan Pribadi</h1>
        <p class="app-subtitle mb-0">Catat pemasukan dan pengeluaran, pantau saldo kamu.</p>
    </div>

    <?php if ($pesan): ?>
        <div class="pesan pesan-<?= $pesan[0] ?>"><?= htmlspecialchars($pesan[1]) ?></div>
    <?php endif; ?>

    <!-- OUTPUT: ringkasan -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="glass stat stat-in">
                <div class="stat-label">Total Pemasukan</div>
                <div class="stat-value"><?= formatRupiah($dompet->hitungTotal('pemasukan')) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass stat stat-out">
                <div class="stat-label">Total Pengeluaran</div>
                <div class="stat-value"><?= formatRupiah($dompet->hitungTotal('pengeluaran')) ?></div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="glass stat stat-saldo">
                <div class="stat-label">Saldo</div>
                <div class="stat-value"><?= formatRupiah($dompet->hitungSaldo()) ?></div>
            </div>
        </div>
    </div>

    <!-- INPUT: form transaksi -->
    <div class="glass mb-4">
        <div class="glass-header">Tambah Transaksi</div>
        <div class="p-4">
            <form method="post" class="row g-3">
                <input type="hidden" name="aksi" value="tambah">

                <div class="col-md-3">
                    <label class="form-label">Jenis</label>
                    <select name="jenis" class="form-select" required>
                        <option value="pemasukan">Pemasukan</option>
                        <option value="pengeluaran">Pengeluaran</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-select" required>
                        <option value="gaji">Gaji</option>
                        <option value="bonus">Bonus</option>
                        <option value="makanan">Makanan & Minuman</option>
                        <option value="transport">Transportasi</option>
                        <option value="belanja">Belanja</option>
                        <option value="tagihan">Tagihan</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jumlah (Rp)</label>
                    <input type="number" name="jumlah" class="form-control" min="1" step="any" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-9">
                    <label class="form-label">Keterangan</label>
                    <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Makan siang" required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-premium w-100">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- OUTPUT: tabel riwayat -->
    <div class="glass overflow-hidden">
        <div class="glass-header d-flex justify-content-between align-items-center">
            <span>Riwayat Transaksi</span>
            <form method="post" onsubmit="return confirm('Hapus semua data?')">
                <input type="hidden" name="aksi" value="reset">
                <button class="btn btn-soft-danger btn-sm">Reset Data</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>No</th><th>Tanggal</th><th>Jenis</th><th>Kategori</th>
                        <th>Keterangan</th><th class="text-end">Jumlah</th><th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($dompet->getDaftar()) === 0): ?>
                    <tr><td colspan="7" class="text-center empty">Belum ada transaksi.</td></tr>
                <?php endif; ?>

                <?php
                // PERULANGAN: foreach menampilkan setiap transaksi
                foreach ($dompet->getDaftar() as $i => $t): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= $t->getTanggal() ?></td>
                        <td><span class="badge-jenis <?= kelasJenis($t->getJenis()) ?>"><?= ucfirst($t->getJenis()) ?></span></td>
                        <td><?= $t->getLabelKategori() ?></td>
                        <td><?= $t->getKeterangan() ?></td>
                        <td class="text-end fw-semibold"><?= formatRupiah($t->getJumlah()) ?></td>
                        <td class="text-end">
                            <form method="post" onsubmit="return confirm('Hapus transaksi ini?')">
                                <input type="hidden" name="aksi" value="hapus">
                                <input type="hidden" name="index" value="<?= $i ?>">
                                <button class="btn btn-soft-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>
