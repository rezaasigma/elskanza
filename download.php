<?php
session_start();

// Cek jika user belum login
if (!isset($_SESSION['user_id'])) {
    header("location: auth/login.php");
    exit;
}

require_once __DIR__ . '/config/database.php';

$submission_id = $_GET['submission_id'] ?? null;

if (!$submission_id) {
    die("ID Pengumpulan tidak ditemukan.");
}

$file_path_from_db = null;
$allowed_to_download = false;

// Ambil detail pengumpulan dan cek izin akses
$sql = "SELECT s.file_path, s.student_id, a.teacher_id, a.class_id FROM submissions s JOIN assignments a ON s.assignment_id = a.id WHERE s.id = ?";
if ($stmt = $mysqli->prepare($sql)) {
    $stmt->bind_param("i", $submission_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $submission_data = $result->fetch_assoc();
        $file_path_from_db = $submission_data['file_path'];

        // Cek izin: Guru kelas atau siswa yang mengumpulkan
        if ($_SESSION['role'] == 'teacher' && $_SESSION['user_id'] == $submission_data['teacher_id']) {
            $allowed_to_download = true;
        } elseif ($_SESSION['role'] == 'student' && $_SESSION['user_id'] == $submission_data['student_id']) {
            $allowed_to_download = true;
        }
    }
    $stmt->close();
}
$mysqli->close();

if (!$allowed_to_download) {
    die("Anda tidak memiliki izin untuk mengunduh file ini.");
}

if ($file_path_from_db) {
    // Konstruksi path absolut ke file
    // Pastikan path yang disimpan di DB adalah /elskanza/uploads/namafile.ext
    $base_dir = realpath(__DIR__); // C:\xampp\htdocs\elskanza
    $full_file_path = $base_dir . str_replace('/elskanza', '', $file_path_from_db); // C:\xampp\htdocs\elskanza\uploads\namafile.ext

    // Pastikan file ada dan berada di dalam direktori uploads yang sah
    $uploads_dir = realpath(__DIR__ . '/uploads');
    if (file_exists($full_file_path) && strpos($full_file_path, $uploads_dir) === 0) {
        $file_name = basename($full_file_path);
        $file_size = filesize($full_file_path);
        $file_type = mime_content_type($full_file_path);

        header("Content-Description: File Transfer");
        header("Content-Type: " . $file_type);
        header("Content-Disposition: attachment; filename=\"" . $file_name . "\"");
        header("Content-Transfer-Encoding: binary");
        header("Expires: 0");
        header("Cache-Control: must-revalidate");
        header("Pragma: public");
        header("Content-Length: " . $file_size);
        ob_clean();
        flush();
        readfile($full_file_path);
        exit;
    } else {
        die("File tidak ditemukan atau tidak dapat diakses.");
    }
} else {
    die("Path file tidak valid.");
}
?>
