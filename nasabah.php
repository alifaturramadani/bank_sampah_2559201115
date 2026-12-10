<?php
session_start();
require_once 'koneksi.php';
function aman($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, 'UTF-8');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$message = '';
$edit_nasabah = null;
$form = ['id_nasabah'=>'', 'nama_nasabah'=>'', 'alamat'=>'', 'no_hp'=>'', 'tgl_daftar'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
    $aksi = $_POST['aksi'] ?? '';
    $form = [
        'id_nasabah' => trim((string)($_POST['id_nasabah'] ?? '')),
        'nama_nasabah' => trim((string)($_POST['nama_nasabah'] ?? '')),
        'alamat' => trim((string)($_POST['alamat'] ?? '')),
        'no_hp' => trim((string)($_POST['no_hp'] ?? '')),
        'tgl_daftar' => trim((string)($_POST['tgl_daftar'] ?? '')),
    ];

    if ($aksi === 'hapus') {
        if ($form['id_nasabah'] === '') {
            $message = 'ID nasabah tidak valid.';
        } else {
            $stmt = $koneksi->prepare('DELETE FROM tbl_nasabah_1115 WHERE id_nasabah = ?');
            $stmt->bind_param('s', $form['id_nasabah']);
            if ($stmt->execute()) {
                header('Location: nasabah.php?success=hapus');
                exit;
            }
            $message = 'Gagal menghapus data. Periksa apakah data digunakan tabel lain.';
            $stmt->close();
        }
        $form = ['id_nasabah'=>'', 'nama_nasabah'=>'', 'alamat'=>'', 'no_hp'=>'', 'tgl_daftar'=>''];
    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        $tanggal = DateTimeImmutable::createFromFormat('!Y-m-d', $form['tgl_daftar']);
        $valid_tanggal = $tanggal && $tanggal->format('Y-m-d') === $form['tgl_daftar'];

        if (in_array('', $form, true)) {
            $message = 'Semua data nasabah wajib diisi!';
        } elseif (strlen($form['id_nasabah']) > 10 || strlen($form['nama_nasabah']) > 50 ||
                  strlen($form['alamat']) > 100 || strlen($form['no_hp']) > 13) {
            $message = 'Panjang salah satu data melebihi batas kolom database.';
        } elseif (!preg_match('/^[0-9]{10,13}$/', $form['no_hp'])) {
            $message = 'Nomor HP harus terdiri dari 10 sampai 13 digit angka.';
        } elseif (!$valid_tanggal) {
            $message = 'Tanggal daftar tidak valid.';
        } else {
            $id = $form['id_nasabah'];
            $nama = $form['nama_nasabah'];
            $alamat = $form['alamat'];
            $hp = $form['no_hp'];
            $tgl = $form['tgl_daftar'];

            if ($aksi === 'tambah') {
                $cek = $koneksi->prepare('SELECT id_nasabah FROM tbl_nasabah_1115 WHERE id_nasabah = ?');
                $cek->bind_param('s', $id);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'ID nasabah sudah terdaftar!';
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO tbl_nasabah_1115 (id_nasabah, nama_nasabah, alamat, no_hp, tgl_daftar) VALUES (?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssss', $id, $nama, $alamat, $hp, $tgl);
                    if ($stmt->execute()) {
                        header('Location: nasabah.php?success=tambah');
                        exit;
                    }
                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $stmt = $koneksi->prepare('UPDATE tbl_nasabah_1115 SET nama_nasabah = ?, alamat = ?, no_hp = ?, tgl_daftar = ? WHERE id_nasabah = ?');
                $stmt->bind_param('sssss', $nama, $alamat, $hp, $tgl, $id);
                if ($stmt->execute()) {
                    header('Location: nasabah.php?success=ubah');
                    exit;
                }
                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }
        if ($aksi === 'ubah') {
            $edit_nasabah = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id_edit = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare('SELECT * FROM tbl_nasabah_1115 WHERE id_nasabah = ?');
    $stmt->bind_param('s', $id_edit);
    $stmt->execute();
    $edit_nasabah = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($edit_nasabah) {
        $form = $edit_nasabah;
    } else {
        $message = 'Data nasabah tidak ditemukan!';
    }
}
$result = $koneksi->query('SELECT * FROM tbl_nasabah_1115 ORDER BY id_nasabah ASC');
if (!$result) {
    $message = 'Gagal menampilkan data nasabah: ' . $koneksi->error;
}
$pesan_sukses = [
    'tambah' => 'Data nasabah berhasil ditambahkan.',
    'ubah' => 'Data nasabah berhasil diperbarui.',
    'hapus' => 'Data nasabah berhasil dihapus.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Nasabah - Bank Sampah</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header>
        <h1>Bank Sampah</h1>
        <nav>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="nasabah.php">Data Nasabah</a></li>
                <li><a href="petugas.php">Data Petugas</a></li>
                <li><a href="hadiah.php">Data Hadiah</a></li>
                <li><a href="jenis_sampah.php">Data Jenis Sampah</a></li>
                <li><a href="Setoran.php">Data Setoran</a></li>
                <li><a href="penukaran.php">Data Penukaran</a></li>
                <li><a href="detail_setoran.php">Detail Setoran </a></li>
            </ul>
        </nav>
    </header>
    <div class="sidebar">
        <h2>Bank Sampah</h2>
        <a href="index.php">Dashboard</a>
        <a href="nasabah.php" class="active">Data Nasabah</a>
    </div>
    <div class="container">
        <h2>Data Nasabah</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$_GET['success']]) ?></div>
        <?php endif; ?>
        <form method="POST" action="nasabah.php">
            <h3><?= $edit_nasabah ? 'Edit Nasabah' : 'Tambah Nasabah' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit_nasabah ? 'ubah' : 'tambah' ?>">
            <label for="id_nasabah">ID Nasabah:</label>
            <input type="text" id="id_nasabah" name="id_nasabah" maxlength="10"
                   value="<?= aman($form['id_nasabah']) ?>"
                   placeholder="Contoh: NS001" <?= $edit_nasabah ? 'readonly' : '' ?> required>
            <label for="nama_nasabah">Nama Nasabah:</label>
            <input type="text" id="nama_nasabah" name="nama_nasabah" maxlength="50"
                   value="<?= aman($form['nama_nasabah']) ?>" placeholder="Nama nasabah" required>
            <label for="alamat">Alamat:</label>
            <input type="text" id="alamat" name="alamat" maxlength="100"
                   value="<?= aman($form['alamat']) ?>" placeholder="Alamat nasabah" required>
            <label for="no_hp">Nomor HP:</label>
            <input type="tel" id="no_hp" name="no_hp" maxlength="13" minlength="10"
                   pattern="[0-9]{10,13}" value="<?= aman($form['no_hp']) ?>"
                   placeholder="Contoh: 081234567890" required>
            <label for="tgl_daftar">Tanggal Daftar:</label>
            <input type="date" id="tgl_daftar" name="tgl_daftar"
                   value="<?= aman($form['tgl_daftar']) ?>" required>
            <button type="submit"><?= $edit_nasabah ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit_nasabah): ?>
                <a href="nasabah.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Nasabah</th>
                        <th>Nama Nasabah</th>
                        <th>Alamat</th>
                        <th>No. HP</th>
                        <th>Tanggal Daftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= aman($row['id_nasabah']) ?></td>
                                <td><?= aman($row['nama_nasabah']) ?></td>
                                <td><?= aman($row['alamat']) ?></td>
                                <td><?= aman($row['no_hp']) ?></td>
                                <td><?= aman(date('d-m-Y', strtotime($row['tgl_daftar']))) ?></td>
                                <td>
                                    <a href="nasabah.php?edit=<?= urlencode($row['id_nasabah']) ?>" class="btn-edit">Edit</a>
                                    <form method="POST" action="nasabah.php" style="display:inline; padding:0; margin:0; border:0; box-shadow:none; background:transparent;"
                                          onsubmit="return confirm('Yakin ingin menghapus data nasabah ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_nasabah" value="<?= aman($row['id_nasabah']) ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">Belum ada data nasabah.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
    </div>
</body>
</html>
<?php $koneksi->close(); ?>

?>