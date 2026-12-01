
<?php
session_start();

if (
    !isset($_SESSION["id_user"]) ||
    $_SESSION["role"] !== "sarpras"
) {
    header("Location: auth/login.php");
    exit;
}

require_once __DIR__ . "/koneksi.php";

// Mengambil daftar akun teknisi
$sql_teknisi = "SELECT id_user, nama
                FROM users
                WHERE role = 'teknisi'
                ORDER BY nama ASC";

$result_teknisi = mysqli_query($conn, $sql_teknisi);

$daftar_teknisi = [];

while ($teknisi = mysqli_fetch_assoc($result_teknisi)) {
    $daftar_teknisi[] = $teknisi;
}

$sql = "SELECT
            tiket.id_tiket,
            tiket.judul,
            tiket.lokasi,
            tiket.status,
            tiket.tanggal_lapor,
            users.nama AS nama_pelapor,
            kategori.nama_kategori,
            penugasan.id_teknisi,
            teknisi.nama AS nama_teknisi
        FROM tiket
        JOIN users
            ON tiket.id_pelapor = users.id_user
        JOIN kategori
            ON tiket.id_kategori = kategori.id_kategori
        LEFT JOIN penugasan
            ON tiket.id_tiket = penugasan.id_tiket
        LEFT JOIN users AS teknisi
            ON penugasan.id_teknisi = teknisi.id_user
        ORDER BY tiket.tanggal_lapor ASC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Query gagal: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengaduan - Helpdesk</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<div class="dashboard-layout">

    <aside class="sidebar">
        <h2>Helpdesk</h2>

        <p>MENU UTAMA</p>
        <a href="dashboard_sarpras.php">Dashboard</a>
        <a href="kategori.php">Data Kategori</a>
        <a href="pengaduan.php" class="active">Data Pengaduan</a>

        <p>AKUN</p>
        <a href="auth/logout.php">Keluar</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <h1>Data Pengaduan</h1>
            <span>
                <?= htmlspecialchars($_SESSION["nama"]) ?>
            </span>
        </div>

        <div class="page-card">
            <h2>Seluruh Pengaduan Siswa</h2>
            <p>Daftar laporan kerusakan yang masuk ke sistem.</p>

            <div class="table-wrapper">
                <table class="history-table">
                    <thead>
                        <th>Teknisi</th>
                        <th>Tindakan</th>
                        <tr>
                            <th>ID</th>
                            <th>Pelapor</th>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (mysqli_num_rows($result) > 0): ?>

                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td>#<?= (int) $row["id_tiket"] ?></td>

                                    <td>
                                        <?= htmlspecialchars($row["nama_pelapor"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row["judul"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row["nama_kategori"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row["lokasi"]) ?>
                                    </td>

                                    <td>
                                        <?= date(
                                            "d-m-Y H:i",
                                            strtotime($row["tanggal_lapor"])
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row["status"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($row["nama_teknisi"] ?? "Belum ditugaskan") ?>
                                    </td>

                                    <td>
                                        <?php if ($row["status"] !== "selesai"): ?>

                                            <form method="POST" action="proses_penugasan.php">

                                                <input
                                                    type="hidden"
                                                    name="id_tiket"
                                                    value="<?= (int) $row["id_tiket"] ?>"
                                                >

                                                <select name="id_teknisi" required>
                                                    <option value="">Pilih teknisi</option>

                                                    <?php foreach ($daftar_teknisi as $teknisi): ?>
                                                        <option
                                                            value="<?= (int) $teknisi["id_user"] ?>"
                                                            <?= ((int) ($row["id_teknisi"] ?? 0) === (int) $teknisi["id_user"]) ? "selected" : "" ?>
                                                        >
                                                            <?= htmlspecialchars($teknisi["nama"]) ?>
                                                        </option>
                                                    <?php endforeach; ?>

                                                </select>

                                                <input
                                                    type="text"
                                                    name="catatan"
                                                    placeholder="Catatan tugas"
                                                >

                                                <button type="submit">
                                                    Tugaskan
                                                </button>

                                            </form>

                                        <?php else: ?>
                                            <span>Tiket selesai</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="empty-data">
                                    Belum ada pengaduan masuk.
                                </td>
                            </tr>

                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

</div>

</body>
</html>

<?php
mysqli_free_result($result);
?>
