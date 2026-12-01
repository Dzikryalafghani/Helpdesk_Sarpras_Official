
<?php
session_start();
require_once "koneksi.php";

// Pastikan yang mengakses adalah teknisi
if (!isset($_SESSION["id_user"]) || $_SESSION["role"] !== "teknisi") {
    header("Location: auth/login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: dashboard_teknisi.php");
    exit;
}

$id_tiket = (int) ($_POST["id_tiket"] ?? 0);
$status_baru = $_POST["status"] ?? "";
$catatan = trim($_POST["catatan"] ?? "");
$id_teknisi = (int) $_SESSION["id_user"];

// Status yang boleh dipilih teknisi
if (!in_array($status_baru, ["diproses", "selesai"], true)) {
    header("Location: dashboard_teknisi.php?pesan=status_tidak_valid");
    exit;
}

// Pastikan tiket memang ditugaskan kepada teknisi ini
$stmt = mysqli_prepare($conn, "
    SELECT t.status
    FROM tiket t
    INNER JOIN penugasan p ON t.id_tiket = p.id_tiket
    WHERE t.id_tiket = ? AND p.id_teknisi = ?
");

mysqli_stmt_bind_param($stmt, "ii", $id_tiket, $id_teknisi);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    header("Location: dashboard_teknisi.php?pesan=tugas_tidak_ditemukan");
    exit;
}

$status_lama = $data["status"];

// Batasi alur perubahan status
$transisi_valid =
    ($status_lama === "diajukan" && $status_baru === "diproses") ||
    ($status_lama === "diproses" && $status_baru === "selesai");

if (!$transisi_valid) {
    header("Location: dashboard_teknisi.php?pesan=transisi_tidak_valid");
    exit;
}

// Simpan status dan riwayat dalam satu transaksi
mysqli_begin_transaction($conn);

try {
    $stmt = mysqli_prepare($conn, "
        UPDATE tiket
        SET status = ?
        WHERE id_tiket = ?
    ");
    mysqli_stmt_bind_param($stmt, "si", $status_baru, $id_tiket);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "
        INSERT INTO riwayat_status
        (id_tiket, id_user, status_sebelumnya, status_baru, catatan)
        VALUES (?, ?, ?, ?, ?)
    ");
    mysqli_stmt_bind_param(
        $stmt,
        "iisss",
        $id_tiket,
        $id_teknisi,
        $status_lama,
        $status_baru,
        $catatan
    );
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: dashboard_teknisi.php?pesan=status_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    header("Location: dashboard_teknisi.php?pesan=status_gagal");
    exit;
}
