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
        $_SESSION['error_message'] = "Anda tidak memiliki izin untuk mengubah visibilitas tugas ini.";
        header("location: ../show.php?id=" . $class_id);
        exit;
    }
    $stmt_check->close();
}

// Ambil status is_hidden saat ini
$current_is_hidden = false;
$sql_get_status = "SELECT is_hidden FROM assignments WHERE id = ?";
if ($stmt_get_status = $mysqli->prepare($sql_get_status)) {
    $stmt_get_status->bind_param("i", $assignment_id);
    $stmt_get_status->execute();
    $stmt_get_status->bind_result($current_is_hidden);
    $stmt_get_status->fetch();
    $stmt_get_status->close();
}

// Toggle status is_hidden
$new_is_hidden = !$current_is_hidden;
$sql_update_status = "UPDATE assignments SET is_hidden = ? WHERE id = ?";
if ($stmt_update = $mysqli->prepare($sql_update_status)) {
    $stmt_update->bind_param("ii", $new_is_hidden, $assignment_id);
    if ($stmt_update->execute()) {
        $_SESSION['success_message'] = "Visibilitas tugas berhasil diubah menjadi " . ($new_is_hidden ? 'Tersembunyi' : 'Ditampilkan') . ".";
    } else {
        $_SESSION['error_message'] = "Gagal mengubah visibilitas tugas.";
    }
    $stmt_update->close();
}

$mysqli->close();

header("location: ../show.php?id=" . $class_id);
exit;
?>
