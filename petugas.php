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
$edit_petugas = null;
$form = ['id_petugas' => '', 'nama_petugas' => '', 'username' => '', 'password' => '', 'no_hp' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $form = [
        'id_petugas'   => trim((string)($_POST['id_petugas'] ?? '')),
        'nama_petugas' => trim((string)($_POST['nama_petugas'] ?? '')),
        'username'     => trim((string)($_POST['username'] ?? '')),
        'password'     => trim((string)($_POST['password'] ?? '')),
        'no_hp'        => trim((string)($_POST['no_hp'] ?? '')),
    ];

    if ($aksi === 'hapus') {
        if ($form['id_petugas'] === '') {
            $message = 'ID petugas tidak valid.';
        } else {
            $stmt = $koneksi->prepare('DELETE FROM tbl_petugas_1115 WHERE id_petugas = ?');
            $stmt->bind_param('s', $form['id_petugas']);
            if ($stmt->execute()) {
                header('Location: petugas.php?success=hapus');
                exit;
            }
            $message = 'Gagal menghapus data. Periksa apakah data digunakan tabel lain.';
            $stmt->close();
        }
        $form = ['id_petugas' => '', 'nama_petugas' => '', 'username' => '', 'password' => '', 'no_hp' => ''];

    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        if (in_array('', $form, true)) {
            $message = 'Semua data petugas wajib diisi!';
        } elseif (strlen($form['id_petugas']) > 10 || strlen($form['nama_petugas']) > 50 ||
                  strlen($form['username']) > 10 || strlen($form['no_hp']) > 13) {
            $message = 'Panjang salah satu data melebihi batas kolom database.';
        } elseif (!ctype_digit($form['password']) || strlen($form['password']) > 11) {
            $message = 'Password harus berupa angka maksimal 11 digit (sesuai tipe data int).';
        } elseif (!preg_match('/^[0-9]{10,13}$/', $form['no_hp'])) {
            $message = 'Nomor HP harus terdiri dari 10 sampai 13 digit angka.';
        } else {
            $id       = $form['id_petugas'];
            $nama     = $form['nama_petugas'];
            $username = $form['username'];
            $password = (int)$form['password'];
            $hp       = $form['no_hp'];

            if ($aksi === 'tambah') {
                $cek = $koneksi->prepare('SELECT id_petugas FROM tbl_petugas_1115 WHERE id_petugas = ?');
                $cek->bind_param('s', $id);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'ID petugas sudah terdaftar!';
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO tbl_petugas_1115 (id_petugas, nama_petugas, username, password, no_hp) VALUES (?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssis', $id, $nama, $username, $password, $hp);
                    if ($stmt->execute()) {
                        header('Location: petugas.php?success=tambah');
                        exit;
                    }
                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $stmt = $koneksi->prepare('UPDATE tbl_petugas_1115 SET nama_petugas = ?, username = ?, password = ?, no_hp = ? WHERE id_petugas = ?');
                $stmt->bind_param('ssiss', $nama, $username, $password, $hp, $id);
                if ($stmt->execute()) {
                    header('Location: petugas.php?success=ubah');
                    exit;
                }
                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }
        if ($aksi === 'ubah') {
            $edit_petugas = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id_edit = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare('SELECT * FROM tbl_petugas_1115 WHERE id_petugas = ?');
    $stmt->bind_param('s', $id_edit);
    $stmt->execute();
    $edit_petugas = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($edit_petugas) {
        $form = $edit_petugas;
    } else {
        $message = 'Data petugas tidak ditemukan!';
    }
}

$result = $koneksi->query('SELECT * FROM tbl_petugas_1115 ORDER BY id_petugas ASC');
if (!$result) {
    $message = 'Gagal menampilkan data petugas: ' . $koneksi->error;
}

$pesan_sukses = [
    'tambah' => 'Data petugas berhasil ditambahkan.',
    'ubah'   => 'Data petugas berhasil diperbarui.',
    'hapus'  => 'Data petugas berhasil dihapus.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Petugas - Bank Sampah</title>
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
        <a href="petugas.php" class="active">Data Petugas</a>
    </div>
    <div class="container">
        <h2>Data Petugas</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$_GET['success']]) ?></div>
        <?php endif; ?>
        <form method="POST" action="petugas.php">
            <h3><?= $edit_petugas ? 'Edit Petugas' : 'Tambah Petugas' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit_petugas ? 'ubah' : 'tambah' ?>">
            <label for="id_petugas">ID Petugas:</label>
            <input type="text" id="id_petugas" name="id_petugas" maxlength="10"
                   value="<?= aman($form['id_petugas']) ?>"
                   placeholder="Contoh: PTG001" <?= $edit_petugas ? 'readonly' : '' ?> required>
            <label for="nama_petugas">Nama Petugas:</label>
            <input type="text" id="nama_petugas" name="nama_petugas" maxlength="50"
                   value="<?= aman($form['nama_petugas']) ?>" placeholder="Nama petugas" required>
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" maxlength="10"
                   value="<?= aman($form['username']) ?>" placeholder="Username (maks 10 karakter)" required>
            <label for="password">Password:</label>
            <input type="text" id="password" name="password" maxlength="11"
                   pattern="[0-9]{1,11}" value="<?= aman($form['password']) ?>"
                   placeholder="Password angka (maks 11 digit)" required>
            <label for="no_hp">Nomor HP:</label>
            <input type="tel" id="no_hp" name="no_hp" maxlength="13" minlength="10"
                   pattern="[0-9]{10,13}" value="<?= aman($form['no_hp']) ?>"
                   placeholder="Contoh: 081234567890" required>
            <button type="submit"><?= $edit_petugas ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit_petugas): ?>
                <a href="petugas.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Petugas</th>
                        <th>Nama Petugas</th>
                        <th>Username</th>
                        <th>Password</th>
                        <th>No. HP</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= aman($row['id_petugas']) ?></td>
                                <td><?= aman($row['nama_petugas']) ?></td>
                                <td><?= aman($row['username']) ?></td>
                                <td><?= aman($row['password']) ?></td>
                                <td><?= aman($row['no_hp']) ?></td>
                                <td>
                                    <a href="petugas.php?edit=<?= urlencode($row['id_petugas']) ?>" class="btn-edit">Edit</a>
                                    <form method="POST" action="petugas.php" style="display:inline; padding:0; margin:0; border:0; box-shadow:none; background:transparent;"
                                          onsubmit="return confirm('Yakin ingin menghapus data petugas ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="id_petugas" value="<?= aman($row['id_petugas']) ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">Belum ada data petugas.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
    </div>
</body>
</html>
<?php $koneksi->close(); 
?>
