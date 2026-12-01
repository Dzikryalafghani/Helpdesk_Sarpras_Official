
<?php
session_start();

if (
    !isset($_SESSION["id_user"]) ||
    $_SESSION["role"] !== "teknisi"
) {
    header("Location: auth/login.php");
    exit;
}

require_once __DIR__ . "/koneksi.php";

$id_teknisi = (int) $_SESSION["id_user"];
$nama = htmlspecialchars($_SESSION["nama"]);

// Menghitung total tugas teknisi
$sql_total = "SELECT COUNT(*) AS total
              FROM penugasan
              WHERE id_teknisi = ?";

$stmt = mysqli_prepare($conn, $sql_total);
mysqli_stmt_bind_param($stmt, "i", $id_teknisi);
mysqli_stmt_execute($stmt);
$total = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))["total"];
mysqli_stmt_close($stmt);

// Menghitung tugas dalam proses
$sql_proses = "SELECT COUNT(*) AS total
               FROM penugasan p
               JOIN tiket t ON p.id_tiket = t.id_tiket
               WHERE p.id_teknisi = ?
               AND t.status = 'diproses'";

$stmt = mysqli_prepare($conn, $sql_proses);
mysqli_stmt_bind_param($stmt, "i", $id_teknisi);
mysqli_stmt_execute($stmt);
$diproses = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))["total"];
mysqli_stmt_close($stmt);

// Menghitung tugas selesai
$sql_selesai = "SELECT COUNT(*) AS total
                FROM penugasan p
                JOIN tiket t ON p.id_tiket = t.id_tiket
                WHERE p.id_teknisi = ?
                AND t.status = 'selesai'";

$stmt = mysqli_prepare($conn, $sql_selesai);
mysqli_stmt_bind_param($stmt, "i", $id_teknisi);
mysqli_stmt_execute($stmt);
$selesai = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))["total"];
mysqli_stmt_close($stmt);

// Mengambil daftar tugas teknisi
$sql_tugas = "SELECT
                t.id_tiket,
                t.judul,
                t.deskripsi,
                t.lokasi,
                t.status,
                t.tanggal_lapor,
                u.nama AS nama_pelapor,
                k.nama_kategori,
                p.catatan
              FROM penugasan p
              JOIN tiket t ON p.id_tiket = t.id_tiket
              JOIN users u ON t.id_pelapor = u.id_user
              JOIN kategori k ON t.id_kategori = k.id_kategori
              WHERE p.id_teknisi = ?
              ORDER BY p.tanggal_tugas DESC";

$stmt = mysqli_prepare($conn, $sql_tugas);
mysqli_stmt_bind_param($stmt, "i", $id_teknisi);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Teknisi - Helpdesk</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<div class="dashboard-layout">

    <aside class="sidebar">
        <h2>Helpdesk</h2>

        <p>MENU UTAMA</p>
        <a href="dashboard_teknisi.php" class="active">
            Dashboard
        </a>

        <p>AKUN</p>
        <a href="auth/logout.php">Keluar</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <h1>Dashboard Teknisi</h1>
            <span><?= $nama ?></span>
        </div>

        <div class="welcome-card">
            <h2>Selamat datang, <?= $nama ?>!</h2>
            <p>Berikut daftar tugas penanganan fasilitas sekolah yang diberikan kepada kamu.</p>
        </div>

        <div class="info-grid">

            <div class="info-card">
                <p>Total Tugas</p>
                <h2><?= $total ?></h2>
            </div>

            <div class="info-card">
                <p>Dalam Proses</p>
                <h2><?= $diproses ?></h2>
            </div>

            <div class="info-card">
                <p>Selesai</p>
                <h2><?= $selesai ?></h2>
            </div>

        </div>

        <div class="page-card">
            <h2>Daftar Tugas Saya</h2>
            <p>Tugas yang ditugaskan oleh admin sarpras.</p>

            <div class="table-wrapper">
                <table class="history-table">
                    <thead>
                        <th>Aksi</th>
                        <tr>
                            <th>ID</th>
                            <th>Judul</th>
                            <th>Pelapor</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Catatan</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php while ($tugas = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td>#<?= (int) $tugas["id_tiket"] ?></td>

                                <td>
                                    <?= htmlspecialchars($tugas["judul"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($tugas["nama_pelapor"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($tugas["nama_kategori"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($tugas["lokasi"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($tugas["catatan"] ?? "-") ?>
                                </td>

                                <td>
                                    <span class="status-label">
                                        <?= htmlspecialchars($tugas["status"]) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($tugas["status"] === "diajukan"): ?>
                                        <form action="proses_update_status.php" method="POST">
                                            <input type="hidden" name="id_tiket"
                                                value="<?= $tugas['id_tiket']; ?>">

                                            <input type="hidden" name="status" value="diproses">

                                            <input type="text" name="catatan"
                                                placeholder="Catatan pengerjaan">

                                            <button type="submit">Mulai Proses</button>
                                        </form>

                                    <?php elseif ($tugas["status"] === "diproses"): ?>
                                        <form action="proses_update_status.php" method="POST">
                                            <input type="hidden" name="id_tiket"
                                                value="<?= $tugas['id_tiket']; ?>">

                                            <input type="hidden" name="status" value="selesai">

                                            <input type="text" name="catatan"
                                                placeholder="Catatan penyelesaian">

                                            <button type="submit">Selesaikan</button>
                                        </form>

                                    <?php else: ?>
                                        <span>Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-data">
                                Belum ada tugas yang diberikan.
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
mysqli_stmt_close($stmt);
?>
