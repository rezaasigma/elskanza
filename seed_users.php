<?php
require_once __DIR__ . '/config/database.php';

echo "<h1>Seeding Users and Announcements...</h1>";

// Hapus semua siswa yang ada untuk menghindari duplikasi saat re-seeding
$mysqli->query("DELETE FROM users WHERE role = 'student'");

// Password default untuk siswa
$default_student_password_hash = password_hash("superior", PASSWORD_DEFAULT);

// Tambahkan 500 siswa
$stmt_student = $mysqli->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
for ($i = 1; $i <= 500; $i++) {
    $name = "Siswa " . $i;
    $email = $i . "@student.com"; // Menggunakan NIS sebagai bagian dari email unik
    $role = "student";
    $stmt_student->bind_param("ssss", $name, $email, $default_student_password_hash, $role);
    $stmt_student->execute();
}
$stmt_student->close();
echo "<p>500 akun siswa (NIS 1-500, password: superior) telah ditambahkan.</p>";

// Tambahkan akun guru default jika belum ada
$teacher_email = "guru@elskanza.com";
$teacher_password = "passwordguru"; // Password default untuk guru
$teacher_password_hash = password_hash($teacher_password, PASSWORD_DEFAULT);

$check_teacher = $mysqli->query("SELECT id FROM users WHERE email = '" . $teacher_email . "' AND role = 'teacher'");
if ($check_teacher->num_rows == 0) {
    $stmt_teacher = $mysqli->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
    $name = "Guru Elskanza";
    $role = "teacher";
    $stmt_teacher->bind_param("ssss", $name, $teacher_email, $teacher_password_hash, $role);
    $stmt_teacher->execute();
    $stmt_teacher->close();
    echo "<p>Akun guru default (Email: " . $teacher_email . ", Password: " . $teacher_password . ") telah ditambahkan.</p>";
} else {
    echo "<p>Akun guru default sudah ada.</p>";
}

// Hapus pengumuman umum yang ada untuk menghindari duplikasi saat re-seeding
$mysqli->query("TRUNCATE TABLE general_announcements");

// Tambahkan beberapa pengumuman umum contoh
$announcements = [
    ["Selamat Datang di Elskanza!", "Kami sangat senang Anda bergabung dengan platform pembelajaran online kami. Jelajahi kelas-kelas Anda dan mulai belajar hari ini."],
    ["Pembaruan Fitur Baru", "Kami telah meluncurkan beberapa fitur baru untuk meningkatkan pengalaman belajar Anda. Periksa halaman bantuan untuk detail lebih lanjut."],
    ["Jadwal Ujian Akhir Semester", "Informasi mengenai jadwal ujian akhir semester akan segera diumumkan. Tetap pantau pengumuman ini."],
    ["Workshop Coding Gratis", "Ikuti workshop coding gratis kami minggu depan! Daftar sekarang untuk mengamankan tempat Anda."]
];

$stmt_announcement = $mysqli->prepare("INSERT INTO general_announcements (title, content) VALUES (?, ?)");
foreach ($announcements as $announcement) {
    $stmt_announcement->bind_param("ss", $announcement[0], $announcement[1]);
    $stmt_announcement->execute();
}
$stmt_announcement->close();
echo "<p>Pengumuman umum contoh telah ditambahkan.</p>";

$mysqli->close();

echo "<p>Proses seeding selesai. Anda bisa menghapus file ini setelah selesai.</p>";
?>