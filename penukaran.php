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
$edit_penukaran = null;
$form = [
    'id_tukar'     => '',
    'id_nasabah'   => '',
    'id_petugas'   => '',
    'kode_hadiah'  => '',
    'tgl_tukar'    => '',
    'jumlah_tukar' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $form = [
        'id_tukar'     => trim((string)($_POST['id_tukar'] ?? '')),
        'id_nasabah'   => trim((string)($_POST['id_nasabah'] ?? '')),
        'id_petugas'   => trim((string)($_POST['id_petugas'] ?? '')),
        'kode_hadiah'  => trim((string)($_POST['kode_hadiah'] ?? '')),
        'tgl_tukar'    => trim((string)($_POST['tgl_tukar'] ?? '')),
        'jumlah_tukar' => trim((string)($_POST['jumlah_tukar'] ?? '')),
    ];

    if ($aksi === 'hapus') {
        if ($form['id_tukar'] === '') {
            $message = 'ID tukar tidak valid.';
        } else {
            $stmt = $koneksi->prepare('DELETE FROM tbl_penukaran_1115 WHERE id_tukar = ?');
            $stmt->bind_param('s', $form['id_tukar']);
            if ($stmt->execute()) {
                header('Location: penukaran.php?success=hapus');
                exit;
            }
            $message = 'Gagal menghapus data. Periksa apakah data digunakan tabel lain.';
            $stmt->close();
        }
        $form = ['id_tukar' => '', 'id_nasabah' => '', 'id_petugas' => '', 'kode_hadiah' => '', 'tgl_tukar' => '', 'jumlah_tukar' => ''];

    } elseif ($aksi === 'tambah' || $aksi === 'ubah') {
        $tgl_normalized = str_replace('T', ' ', $form['tgl_tukar']);
        if (strlen($tgl_normalized) === 16) {
            $tgl_normalized .= ':00';
        }
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $tgl_normalized);
        $valid_dt = $dt && $dt->format('Y-m-d H:i:s') === $tgl_normalized;

        if (in_array('', $form, true)) {
            $message = 'Semua data penukaran wajib diisi!';
        } elseif (strlen($form['id_tukar']) > 10 || strlen($form['id_nasabah']) > 10 ||
                  strlen($form['id_petugas']) > 10 || strlen($form['kode_hadiah']) > 10) {
            $message = 'Panjang ID/Kode melebihi batas maksimal 10 karakter.';
        } elseif (!$valid_dt) {
            $message = 'Tanggal & waktu tukar tidak valid.';
        } elseif (!ctype_digit($form['jumlah_tukar']) || (int)$form['jumlah_tukar'] <= 0 || strlen($form['jumlah_tukar']) > 11) {
            $message = 'Jumlah tukar harus berupa angka bulat lebih dari 0.';
        } else {
            $id_tukar     = $form['id_tukar'];
            $id_nasabah   = $form['id_nasabah'];
            $id_petugas   = $form['id_petugas'];
            $kode_hadiah  = $form['kode_hadiah'];
            $tgl_mysql    = $dt->format('Y-m-d H:i:s');
            $jumlah_tukar = (int)$form['jumlah_tukar'];

            if ($aksi === 'tambah') {
                $cek = $koneksi->prepare('SELECT id_tukar FROM tbl_penukaran_1115 WHERE id_tukar = ?');
                $cek->bind_param('s', $id_tukar);
                $cek->execute();
                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $message = 'ID tukar sudah terdaftar!';
                } else {
                    $stmt = $koneksi->prepare('INSERT INTO tbl_penukaran_1115 (id_tukar, id_nasabah, id_petugas, kode_hadiah, tgl_tukar, jumlah_tukar) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('sssssi', $id_tukar, $id_nasabah, $id_petugas, $kode_hadiah, $tgl_mysql, $jumlah_tukar);
                    if ($stmt->execute()) {
                        header('Location: penukaran.php?success=tambah');
                        exit;
                    }
                    $message = 'Gagal menambahkan data: ' . $stmt->error;
                    $stmt->close();
                }
            } else {
                $stmt = $koneksi->prepare('UPDATE tbl_penukaran_1115 SET id_nasabah = ?, id_petugas = ?, kode_hadiah = ?, tgl_tukar = ?, jumlah_tukar = ? WHERE id_tukar = ?');
                $stmt->bind_param('ssssis', $id_nasabah, $id_petugas, $kode_hadiah, $tgl_mysql, $jumlah_tukar, $id_tukar);
                if ($stmt->execute()) {
                    header('Location: penukaran.php?success=ubah');
                    exit;
                }
                $message = 'Gagal memperbarui data: ' . $stmt->error;
                $stmt->close();
            }
        }
        if ($aksi === 'ubah') {
            $edit_penukaran = $form;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $id_edit = trim((string)$_GET['edit']);
    $stmt = $koneksi->prepare('SELECT * FROM tbl_penukaran_1115 WHERE id_tukar = ?');
    $stmt->bind_param('s', $id_edit);
    $stmt->execute();
    $edit_penukaran = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($edit_penukaran) {
        $form = $edit_penukaran;
        $form['tgl_tukar'] = date('Y-m-d\TH:i', strtotime($edit_penukaran['tgl_tukar']));
    } else {
        $message = 'Data penukaran tidak ditemukan!';
    }
}

// Ambil data dropdown Nasabah, Petugas, dan Hadiah
$list_nasabah = $koneksi->query('SELECT id_nasabah, nama_nasabah FROM tbl_nasabah_1115 ORDER BY nama_nasabah ASC');
$list_petugas = $koneksi->query('SELECT id_petugas, nama_petugas FROM tbl_petugas_1115 ORDER BY nama_petugas ASC');
$list_hadiah  = $koneksi->query('SELECT kode_hadiah, nama_hadiah, poin_tukar FROM tbl_hadiah_1115 ORDER BY nama_hadiah ASC');

// Ambil data Penukaran digabung nama nasabah, petugas, dan hadiah
$query_penukaran = 'SELECT pk.*, n.nama_nasabah, p.nama_petugas, h.nama_hadiah 
                    FROM tbl_penukaran_1115 pk
                    LEFT JOIN tbl_nasabah_1115 n ON pk.id_nasabah = n.id_nasabah
                    LEFT JOIN tbl_petugas_1115 p ON pk.id_petugas = p.id_petugas
                    LEFT JOIN tbl_hadiah_1115 h ON pk.kode_hadiah = h.kode_hadiah
                    ORDER BY pk.id_tukar ASC';
$result = $koneksi->query($query_penukaran);
if (!$result) {
    $message = 'Gagal menampilkan data penukaran: ' . $koneksi->error;
}

$pesan_sukses = [
    'tambah' => 'Data penukaran berhasil ditambahkan.',
    'ubah'   => 'Data penukaran berhasil diperbarui.',
    'hapus'  => 'Data penukaran berhasil dihapus.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penukaran - Bank Sampah</title>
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
        <a href="penukaran.php" class="active">Data Penukaran</a>
    </div>
    <div class="container">
        <h2>Data Penukaran</h2>
        <?php if ($message !== ''): ?>
            <div class="alert error"><?= aman($message) ?></div>
        <?php elseif (isset($pesan_sukses[$_GET['success'] ?? ''])): ?>
            <div class="alert success"><?= aman($pesan_sukses[$_GET['success']]) ?></div>
        <?php endif; ?>
        <form method="POST" action="penukaran.php">
            <h3><?= $edit_penukaran ? 'Edit Penukaran' : 'Tambah Penukaran' ?></h3>
            <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="aksi" value="<?= $edit_penukaran ? 'ubah' : 'tambah' ?>">

            <label for="id_tukar">ID Tukar:</label>
            <input type="text" id="id_tukar" name="id_tukar" maxlength="10"
                   value="<?= aman($form['id_tukar']) ?>"
                   placeholder="Contoh: TKR001" <?= $edit_penukaran ? 'readonly' : '' ?> required>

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

            <label for="kode_hadiah">Hadiah:</label>
            <select id="kode_hadiah" name="kode_hadiah" required>
                <option value="">-- Pilih Hadiah --</option>
                <?php if ($list_hadiah): ?>
                    <?php while ($h = $list_hadiah->fetch_assoc()): ?>
                        <option value="<?= aman($h['kode_hadiah']) ?>" <?= $form['kode_hadiah'] === $h['kode_hadiah'] ? 'selected' : '' ?>>
                            <?= aman($h['kode_hadiah'] . ' - ' . $h['nama_hadiah'] . ' (' . $h['poin_tukar'] . ' poin)') ?>
                        </option>
                    <?php endwhile; ?>
                <?php endif; ?>
            </select>

            <label for="tgl_tukar">Tanggal & Waktu Tukar:</label>
            <input type="datetime-local" id="tgl_tukar" name="tgl_tukar"
                   value="<?= aman($form['tgl_tukar']) ?>" required>

            <label for="jumlah_tukar">Jumlah Tukar:</label>
            <input type="number" id="jumlah_tukar" name="jumlah_tukar" min="1"
                   value="<?= aman($form['jumlah_tukar']) ?>" placeholder="Contoh: 1" required>

            <button type="submit"><?= $edit_penukaran ? 'Update' : 'Tambah' ?></button>
            <?php if ($edit_penukaran): ?>
                <a href="penukaran.php" class="btn-cancel">Batal</a>
            <?php endif; ?>
        </form>
        <div style="overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID Tukar</th>
                        <th>Nasabah</th>
                        <th>Petugas</th>
                        <th>Hadiah</th>
                        <th>Tanggal & Waktu Tukar</th>
                        <th>Jumlah Tukar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= aman($row['id_tukar']) ?></td>
                                <td><?= aman($row['id_nasabah'] . ($row['nama_nasabah'] ? ' - ' . $row['nama_nasabah'] : '')) ?></td>
                                <td><?= aman($row['id_petugas'] . ($row['nama_petugas'] ? ' - ' . $row['nama_petugas'] : '')) ?></td>
                                <td><?= aman($row['kode_hadiah'] . ($row['nama_hadiah'] ? ' - ' . $row['nama_hadiah'] : '')) ?></td>
                                <td><?= aman(date('d-m-Y H:i', strtotime($row['tgl_tukar']))) ?></td>
                                <td><?= aman($row['jumlah_tukar']) ?></td>
                                <td>
                                    <a href="penukaran.php?edit=<?= urlencode($row['id_tukar']) ?>" class="btn-edit">Edit</a>
                                    <form method="POST" action="penukaran.php" style="display:inline; padding:0; margin:0; border:0; box-shadow:none; background:transparent;"
                                          onsubmit="return confirm('Yakin ingin menghapus data penukaran ini?');">
                                        <input type="hidden" name="csrf_token" value="<?= aman($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id_tukar" value="<?= aman($row['id_tukar']) ?>">
                                        <button type="submit" class="btn-delete">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center;">Belum ada data penukaran.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <a href="index.php" class="btn-back">Kembali ke Dashboard</a>
    </div>
</body>
</html>
<?php $koneksi->close(); ?>
