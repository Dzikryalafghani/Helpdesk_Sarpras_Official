
<?php
session_start();

require_once __DIR__ . "/koneksi.php";

// Pastikan hanya admin sarpras yang bisa menugaskan
if (
    !isset($_SESSION["id_user"]) ||
    $_SESSION["role"] !== "sarpras"
) {
    header("Location: auth/login.php");
    exit;
}

// Proses hanya menerima POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: pengaduan.php");
    exit;
}

$id_tiket = (int) ($_POST["id_tiket"] ?? 0);
$id_teknisi = (int) ($_POST["id_teknisi"] ?? 0);
$catatan = trim($_POST["catatan"] ?? "");

if ($id_tiket <= 0 || $id_teknisi <= 0) {
    header("Location: pengaduan.php?pesan=input_tidak_valid");
    exit;
}

// Pastikan tiket tersedia dan belum selesai
$stmt = mysqli_prepare(
    $conn,
    "SELECT status FROM tiket WHERE id_tiket = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_tiket);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$tiket = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$tiket || $tiket["status"] === "selesai") {
    header("Location: pengaduan.php?pesan=tiket_tidak_valid");
    exit;
}

// Pastikan akun yang dipilih benar-benar teknisi
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_user FROM users
     WHERE id_user = ? AND role = 'teknisi'"
);

mysqli_stmt_bind_param($stmt, "i", $id_teknisi);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$teknisi = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$teknisi) {
    header("Location: pengaduan.php?pesan=teknisi_tidak_valid");
    exit;
}

// Cek apakah tiket sudah pernah ditugaskan
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_penugasan FROM penugasan
     WHERE id_tiket = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_tiket);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$penugasan = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Jika sudah ada, ubah teknisinya.
// Jika belum ada, buat penugasan baru.
if ($penugasan) {

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE penugasan
         SET id_teknisi = ?, catatan = ?
         WHERE id_tiket = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "isi",
        $id_teknisi,
        $catatan,
        $id_tiket
    );

} else {

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO penugasan
         (id_tiket, id_teknisi, catatan)
         VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "iis",
        $id_tiket,
        $id_teknisi,
        $catatan
    );
}

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);

    header("Location: pengaduan.php?pesan=penugasan_berhasil");
    exit;
}

mysqli_stmt_close($stmt);

header("Location: pengaduan.php?pesan=penugasan_gagal");
exit;
