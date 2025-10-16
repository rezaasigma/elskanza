<?php
session_start();

// Cek jika user belum login atau bukan guru, redirect
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$assignment_id = $_GET['assignment_id'] ?? null;
$class_id = $_GET['class_id'] ?? null;

if (!$assignment_id || !$class_id) {
    $_SESSION['error_message'] = "ID Tugas atau ID Kelas tidak valid.";
    header("location: ../../index.php");
    exit;
}

// Pastikan guru adalah pengajar kelas dari tugas ini
$sql_check_teacher = "SELECT teacher_id FROM classes WHERE id = ?";
if ($stmt_check = $mysqli->prepare($sql_check_teacher)) {
    $stmt_check->bind_param("i", $class_id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    if ($result_check->num_rows == 0 || $result_check->fetch_assoc()['teacher_id'] != $_SESSION['user_id']) {
        $_SESSION['error_message'] = "Anda tidak memiliki izin untuk menghapus tugas ini.";
        header("location: ../show.php?id=" . $class_id);
        exit;
    }
    $stmt_check->close();
}

// Ambil path file yang terkait dengan tugas ini sebelum menghapus submission
$file_paths = [];
$sql_get_files = "SELECT file_path FROM submissions WHERE assignment_id = ?";
if ($stmt_get_files = $mysqli->prepare($sql_get_files)) {
    $stmt_get_files->bind_param("i", $assignment_id);
    $stmt_get_files->execute();
    $result_get_files = $stmt_get_files->get_result();
    while ($row = $result_get_files->fetch_assoc()) {
        $file_paths[] = $row['file_path'];
    }
    $stmt_get_files->close();
}

// Hapus tugas dari database (submissions akan terhapus otomatis karena ON DELETE CASCADE)
$sql_delete_assignment = "DELETE FROM assignments WHERE id = ?";
if ($stmt_delete = $mysqli->prepare($sql_delete_assignment)) {
    $stmt_delete->bind_param("i", $assignment_id);
    if ($stmt_delete->execute()) {
        // Hapus file fisik dari server
        $base_dir = realpath(__DIR__ . '/../../'); // C:\xampp\htdocs\elskanza\ 
        foreach ($file_paths as $file_path_db) {
            $full_file_path = $base_dir . str_replace('/elskanza', '', $file_path_db);
            if (file_exists($full_file_path)) {
                unlink($full_file_path);
            }
        }
        $_SESSION['success_message'] = "Tugas berhasil dihapus.";
    } else {
        $_SESSION['error_message'] = "Gagal menghapus tugas.";
    }
    $stmt_delete->close();
}

$mysqli->close();

header("location: ../show.php?id=" . $class_id);
exit;
?>
