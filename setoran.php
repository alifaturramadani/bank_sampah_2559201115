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
$edit_setoran = null;
$form = ['id_storan' => '', 'id_nasabah' => '', 'id_petugas' => '', 'tgl_storan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $form = [
        'id_storan'  => trim((string)($_POST['id_storan'] ?? '')),
        'id_nasabah' => trim((string)($_POST['id_nasabah'] ?? '')),
        'id_petugas' => trim((string)($_POST['id_petugas'] ?? '')),
        'tgl_storan' => trim((string)($_POST['tgl_storan'] ?? '')),
    ];

    if ($aksi === 'hapus') {
        if ($form['id_storan'] === '') {
            $message = 'ID setoran tidak valid.';
        } else {
            $stmt = $koneksi->prepare('DELETE FROM tbl_setoran_1115 WHERE id_storan = ?');
            $stmt->bind_param('s', $form['id_storan']);
            if ($stmt->execute()) {
                header('Location: setoran.php?success=hapus');
                exit;
            }
            $message = 'Gagal menghapus data. Periksa apakah data digunakan di detail setoran.';
            $stmt->close();
        }
        $form = ['id_storan' => '', 'id_nasabah' => '', 'id_petugas' => '', 'tgl_storan' => ''];

    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        $tgl_normalized = str_replace('T', ' ', $form['tgl_storan']);
        if (strlen($tgl_normalized) === 16) {
            $tgl_normalized .= ':00';
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $tgl_normalized);
        $valid_dt = $dt && $dt->format('Y-m-d H:i:s') === $tgl_normalized;

        if (in_array('', $form, true)) {
            $message = 'Semua data setoran wajib diisi!';
        } elseif (strlen($form['id_storan']) > 10 || strlen($form['id_nasabah']) > 10 || strlen($form['id_petugas']) > 10) {
            $message = 'Panjang ID melebihi batas maksimal 10 karakter.';
        } elseif (!$valid_dt) {
            $message = 'Tanggal & waktu setoran tidak valid.';
        } else {
            $id_storan  = $form['id_storan'];
            $id_nasabah = $form['id_nasabah'];
            $id_petugas = $form['id_petugas'];
            $tgl_mysql  = $dt->format('Y-m-d H:i:s');

            if ($aksi === 'tambah') {
                $cek = $koneksi->prepare('SELECT id_storan FROM tbl_setoran_1115 WHERE id_storan = ?');
                $cek->bind_param('s', $id_storan);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'ID setoran sudah terdaftar!';
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO tbl_setoran_1115 (id_storan, id_nasabah, id_petugas, tgl_storan) VALUES (?, ?, ?, ?)');
                    $stmt->bind_param('ssss', $id_storan, $id_nasabah, $id_petugas, $tgl_mysql);
                    if ($stmt->execute()) {
                        header('Location: setoran.php?success=tambah');
                        exit;
                    }
                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $stmt = $koneksi->prepare('UPDATE tbl_setoran_1115 SET id_nasabah = ?, id_petugas = ?, tgl_storan = ? WHERE id_storan = ?');
                $stmt->bind_param('ssss', $id_nasabah, $id_petugas, $tgl_mysql, $id_storan);
                if ($stmt->execute()) {
                    header('Location: setoran.php?success=ubah');
                    exit;
                }
                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }
        if ($aksi === 'ubah') {
            $edit_setoran = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id_edit = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare('SELECT * FROM tbl_setoran_1115 WHERE id_storan = ?');
    $stmt->bind_param('s', $id_edit);
    $stmt->execute();
    $edit_setoran = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($edit_setoran) {
        $form = $edit_setoran;
        $form['tgl_storan'] = date('Y-m-d\TH:i', strtotime($edit_setoran['tgl_storan']));
    } else {
        $message = 'Data setoran tidak ditemukan!';
    }
}

$list_nasabah = $koneksi->query('SELECT id_nasabah, nama_nasabah FROM tbl_nasabah_1115 ORDER BY nama_nasabah ASC');
$list_petugas = $koneksi->query('SELECT id_petugas, nama_petugas FROM tbl_petugas_1115 ORDER BY nama_petugas ASC');

$query_setoran = 'SELECT s.*, n.nama_nasabah, p.nama_petugas 
                  FROM tbl_setoran_1115 s
                  LEFT JOIN tbl_nasabah_1115 n ON s.id_nasabah = n.id_nasabah
                  LEFT JOIN tbl_petugas_1115 p ON s.id_petugas = p.id_petugas
                  ORDER BY s.id_storan ASC';
$result = $koneksi->query($query_setoran);
if (!$result) {
    $message = 'Gagal menampilkan data setoran: ' . $koneksi->error;
}

$pesan_sukses = [
    'tambah' => 'Data setoran berhasil ditambahkan.',
    'ubah'   => 'Data setoran berhasil diperbarui.',
    'hapus'  => 'Data setoran berhasil dihapus.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Setoran - Bank Sampah</title>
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
                <li><a href="setoran.php">Data Setoran</a></li>
                <li><a href="penukaran.php">Data Penukaran</a></li>
                <li><a href="detail_setoran.php">Detail Setoran</a></li>
            </ul>
        </nav>
    </header>
    <div class="sidebar">
        <h2>Bank Sampah</h2>
        <a href="index.php">Dashboard</a>
        <a href="setoran.php" class="active">Data Setoran</a>
    </div>
    <div class="container">
        <h2>Data Setoran</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$_GET['success']]) ?></div>
        <?php endif; ?>
        <form method="POST" action="setoran.php">
            <h3><?= $edit_setoran ? 'Edit Setoran' : 'Tambah Setoran' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit_setoran ? 'ubah' : 'tambah' ?>">
            
            <label for="id_storan">ID Setoran:</label>
            <input type="text" id="id_storan" name="id_storan" maxlength="10"
                   value="<?= aman($form['id_storan']) ?>"
                   placeholder="Contoh: STR001" <?= $edit_setoran ? 'readonly' : '' ?> required>

            <label for="id_nasabah">Nasabah:</label>
            <select id="id_nasabah" name="id_nasabah" required>
                <option value="">-- Pilih Nasabah --</option>
                <?php if ($list_nasabah): ?>
                    <?php while ($n = $list_nasabah->fetch_assoc()): ?>
                        <option value="<?= aman($n['id_nasabah']) ?>" <?= $form['id_nasabah'] === $n['id_nasabah'] ? 'selected' : '' ?>>
                            <?= aman($n['id_nasabah'] . ' - ' . $n['nama_nasabah']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label for="id_petugas">Petugas:</label>
            <select id="id_petugas" name="id_petugas" required>
                <option value="">-- Pilih Petugas --</option>
                <?php if ($list_petugas): ?>
                    <?php while ($p = $list_petugas->fetch_assoc()): ?>
                        <option value="<?= aman($p['id_petugas']) ?>" <?= $form['id_petugas'] === $p['id_petugas'] ? 'selected' : '' ?>>
                            <?= aman($p['id_petugas'] . ' - ' . $p['nama_petugas']) ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label for="tgl_storan">Tanggal & Waktu Setoran:</label>
            <input type="datetime-local" id="tgl_storan" name="tgl_storan"
                   value="<?= aman($form['tgl_storan']) ?>" required>

            <button type="submit"><?= $edit_setoran ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit_setoran): ?>
                <a href="setoran.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Setoran</th>
                        <th>Nasabah</th>
                        <th>Petugas</th>
                        <th>Tanggal & Waktu Setoran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= aman($row['id_storan']) ?></td>
                                <td><?= aman($row['id_nasabah'] . ($row['nama_nasabah'] ? ' - ' . $row['nama_nasabah'] : '')) ?></td>
                                <td><?= aman($row['id_petugas'] . ($row['nama_petugas'] ? ' - ' . $row['nama_petugas'] : '')) ?></td>
                                <td><?= aman(date('d-m-Y H:i', strtotime($row['tgl_storan']))) ?></td>
                                <td>
                                    <a href="setoran.php?edit=<?= urlencode($row['id_storan']) ?>" class="btn-edit">Edit</a>
                                    <form method="POST" action="setoran.php" style="display:inline; padding:0; margin:0; border:0; box-shadow:none; background:transparent;"
                                          onsubmit="return confirm('Yakin ingin menghapus data setoran ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_storan" value="<?= aman($row['id_storan']) ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;">Belum ada data setoran.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
    </div>
</body>
</html>
<?php $koneksi->close(); ?>
