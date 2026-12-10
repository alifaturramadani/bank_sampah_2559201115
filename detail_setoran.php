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
$edit_detail = null;
$form = [
    'id_detail'   => '',
    'id_storan'   => '',
    'kode_sampah' => '',
    'berat_kg'    => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $form = [
        'id_detail'   => trim((string)($_POST['id_detail'] ?? '')),
        'id_storan'   => trim((string)($_POST['id_storan'] ?? '')),
        'kode_sampah' => trim((string)($_POST['kode_sampah'] ?? '')),
        'berat_kg'    => trim((string)($_POST['berat_kg'] ?? '')),
    ];

    if ($aksi === 'hapus') {
        if ($form['id_detail'] === '') {
            $message = 'ID detail tidak valid.';
        } else {
            $stmt = $koneksi->prepare('DELETE FROM tbl_detail_storan_1115 WHERE id_detail = ?');
            $stmt->bind_param('s', $form['id_detail']);
            if ($stmt->execute()) {
                header('Location: detail_setoran.php?success=hapus');
                exit;
            }
            $message = 'Gagal menghapus data: ' . $stmt->error;
            $stmt->close();
        }
        $form = ['id_detail' => '', 'id_storan' => '', 'kode_sampah' => '', 'berat_kg' => ''];

    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        if (in_array('', $form, true)) {
            $message = 'Semua data detail setoran wajib diisi!';
        } elseif (strlen($form['id_detail']) > 10 || strlen($form['id_storan']) > 10 || strlen($form['kode_sampah']) > 10) {
            $message = 'Panjang ID/Kode melebihi batas maksimal 10 karakter.';
        } elseif (!ctype_digit($form['berat_kg']) || (int)$form['berat_kg'] <= 0 || strlen($form['berat_kg']) > 11) {
            $message = 'Berat (kg) harus berupa angka bulat lebih dari 0 (sesuai tipe data int).';
        } else {
            $id_detail   = $form['id_detail'];
            $id_storan   = $form['id_storan'];
            $kode_sampah = $form['kode_sampah'];
            $berat_kg    = (int)$form['berat_kg'];

            if ($aksi === 'tambah') {
                $cek = $koneksi->prepare('SELECT id_detail FROM tbl_detail_storan_1115 WHERE id_detail = ?');
                $cek->bind_param('s', $id_detail);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'ID detail sudah terdaftar!';
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO tbl_detail_storan_1115 (id_detail, id_storan, kode_sampah, berat_kg) VALUES (?, ?, ?, ?)');
                    $stmt->bind_param('sssi', $id_detail, $id_storan, $kode_sampah, $berat_kg);
                    if ($stmt->execute()) {
                        header('Location: detail_setoran.php?success=tambah');
                        exit;
                    }
                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $stmt = $koneksi->prepare('UPDATE tbl_detail_storan_1115 SET id_storan = ?, kode_sampah = ?, berat_kg = ? WHERE id_detail = ?');
                $stmt->bind_param('ssis', $id_storan, $kode_sampah, $berat_kg, $id_detail);
                if ($stmt->execute()) {
                    header('Location: detail_setoran.php?success=ubah');
                    exit;
                }
                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }
        if ($aksi === 'ubah') {
            $edit_detail = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id_edit = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare('SELECT * FROM tbl_detail_storan_1115 WHERE id_detail = ?');
    $stmt->bind_param('s', $id_edit);
    $stmt->execute();
    $edit_detail = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($edit_detail) {
        $form = $edit_detail;
    } else {
        $message = 'Data detail setoran tidak ditemukan!';
    }
}

// Ambil data dropdown Setoran (beserta nama nasabah) dan Jenis Sampah
$list_storan = $koneksi->query('SELECT s.id_storan, s.tgl_storan, n.nama_nasabah 
                                FROM tbl_setoran_1115 s 
                                LEFT JOIN tbl_nasabah_1115 n ON s.id_nasabah = n.id_nasabah 
                                ORDER BY s.id_storan ASC');
$list_sampah = $koneksi->query('SELECT kode_sampah, nama_sampah, poin_per_kg FROM tbl_jenis_sampah_1115 ORDER BY nama_sampah ASC');

// Ambil data Detail Setoran digabung info setoran, nasabah, dan jenis sampah
$query_detail = 'SELECT d.*, s.tgl_storan, n.nama_nasabah, j.nama_sampah, j.poin_per_kg 
                 FROM tbl_detail_storan_1115 d
                 LEFT JOIN tbl_setoran_1115 s ON d.id_storan = s.id_storan
                 LEFT JOIN tbl_nasabah_1115 n ON s.id_nasabah = n.id_nasabah
                 LEFT JOIN tbl_jenis_sampah_1115 j ON d.kode_sampah = j.kode_sampah
                 ORDER BY d.id_detail ASC';
$result = $koneksi->query($query_detail);
if (!$result) {
    $message = 'Gagal menampilkan data detail setoran: ' . $koneksi->error;
}

$pesan_sukses = [
    'tambah' => 'Data detail setoran berhasil ditambahkan.',
    'ubah'   => 'Data detail setoran berhasil diperbarui.',
    'hapus'  => 'Data detail setoran berhasil dihapus.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Setoran - Bank Sampah</title>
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
        <a href="detail_setoran.php" class="active">Detail Setoran</a>
    </div>
    <div class="container">
        <h2>Detail Setoran</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$_GET['success']]) ?></div>
        <?php endif; ?>
        <form method="POST" action="detail_setoran.php">
            <h3><?= $edit_detail ? 'Edit Detail Setoran' : 'Tambah Detail Setoran' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit_detail ? 'ubah' : 'tambah' ?>">

            <label for="id_detail">ID Detail:</label>
            <input type="text" id="id_detail" name="id_detail" maxlength="10"
                   value="<?= aman($form['id_detail']) ?>"
                   placeholder="Contoh: DTL001" <?= $edit_detail ? 'readonly' : '' ?> required>

            <label for="id_storan">ID Setoran:</label>
            <select id="id_storan" name="id_storan" required>
                <option value="">-- Pilih Setoran --</option>
                <?php if ($list_storan): ?>
                    <?php while ($s = $list_storan->fetch_assoc()): ?>
                        <option value="<?= aman($s['id_storan']) ?>" <?= $form['id_storan'] === $s['id_storan'] ? 'selected' : '' ?>>
                            <?= aman($s['id_storan'] . ($s['nama_nasabah'] ? ' - ' . $s['nama_nasabah'] : '') . ' (' . date('d-m-Y', strtotime($s['tgl_storan'])) . ')') ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label for="kode_sampah">Jenis Sampah:</label>
            <select id="kode_sampah" name="kode_sampah" required>
                <option value="">-- Pilih Jenis Sampah --</option>
                <?php if ($list_sampah): ?>
                    <?php while ($j = $list_sampah->fetch_assoc()): ?>
                        <option value="<?= aman($j['kode_sampah']) ?>" <?= $form['kode_sampah'] === $j['kode_sampah'] ? 'selected' : '' ?>>
                            <?= aman($j['kode_sampah'] . ' - ' . $j['nama_sampah'] . ' (' . $j['poin_per_kg'] . ' poin/kg)') ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label for="berat_kg">Berat (Kg):</label>
            <input type="number" id="berat_kg" name="berat_kg" min="1"
                   value="<?= aman($form['berat_kg']) ?>" placeholder="Contoh: 5" required>

            <button type="submit"><?= $edit_detail ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit_detail): ?>
                <a href="detail_setoran.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Detail</th>
                        <th>ID Setoran (Nasabah)</th>
                        <th>Jenis Sampah</th>
                        <th>Berat (Kg)</th>
                        <th>Total Poin</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <?php $total_poin = (int)$row['berat_kg'] * (int)($row['poin_per_kg'] ?? 0); ?>
                            <tr>
                                <td><?= aman($row['id_detail']) ?></td>
                                <td><?= aman($row['id_storan'] . ($row['nama_nasabah'] ? ' - ' . $row['nama_nasabah'] : '')) ?></td>
                                <td><?= aman($row['kode_sampah'] . ($row['nama_sampah'] ? ' - ' . $row['nama_sampah'] : '')) ?></td>
                                <td><?= aman($row['berat_kg']) ?> kg</td>
                                <td><?= aman(number_format($total_poin, 0, ',', '.')) ?> poin</td>
                                <td>
                                    <a href="detail_setoran.php?edit=<?= urlencode($row['id_detail']) ?>" class="btn-edit">Edit</a>
                                    <form method="POST" action="detail_setoran.php" style="display:inline; padding:0; margin:0; border:0; box-shadow:none; background:transparent;"
                                          onsubmit="return confirm('Yakin ingin menghapus data detail setoran ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_detail" value="<?= aman($row['id_detail']) ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">Belum ada data detail setoran.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
    </div>
</body>
</html>
<?php $koneksi->close(); ?>