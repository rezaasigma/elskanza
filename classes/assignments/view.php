<?php
session_start();

// Cek jika user belum login, redirect
if (!isset($_SESSION['user_id'])) {
    header("location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$assignment_id = $_GET['assignment_id'] ?? null;
$assignment = null;
$submissions = [];
$user_submission = null;

// Pastikan assignment_id ada
if (!$assignment_id) {
    header("location: ../../index.php");
    exit;
}

// Ambil detail tugas
$sql_assignment = "SELECT a.id, a.title, a.description, a.due_date, a.class_id, c.class_name, c.teacher_id, a.is_hidden FROM assignments a JOIN classes c ON a.class_id = c.id WHERE a.id = ?";
if ($stmt_assignment = $mysqli->prepare($sql_assignment)) {
    $stmt_assignment->bind_param("i", $assignment_id);
    $stmt_assignment->execute();
    $result_assignment = $stmt_assignment->get_result();
    if ($result_assignment->num_rows == 0) {
        header("location: ../../index.php"); // Tugas tidak ditemukan
        exit;
    }
    $assignment = $result_assignment->fetch_assoc();
    $stmt_assignment->close();
} else {
    echo "Error: " . $mysqli->error;
    exit;
}

$is_teacher_of_class = ($_SESSION['role'] == 'teacher' && $_SESSION['user_id'] == $assignment['teacher_id']);
$is_student_in_class = false;

// Cek apakah siswa terdaftar di kelas ini (jika user adalah siswa)
if ($_SESSION['role'] == 'student') {
    $sql_check_enrollment = "SELECT id FROM enrollments WHERE user_id = ? AND class_id = ?";
    if ($stmt_check = $mysqli->prepare($sql_check_enrollment)) {
        $stmt_check->bind_param("ii", $_SESSION['user_id'], $assignment['class_id']);
        $stmt_check->execute();
        $stmt_check->store_result();
        if ($stmt_check->num_rows > 0) {
            $is_student_in_class = true;
        }
        $stmt_check->close();
    }
}

// Jika user bukan guru kelas dan bukan siswa di kelas ini, redirect
// Juga, jika tugas tersembunyi dan user adalah siswa, redirect
if (!$is_teacher_of_class && !$is_student_in_class) {
    header("location: ../../index.php");
    exit;
}

if ($assignment['is_hidden'] && $_SESSION['role'] == 'student') {
    $_SESSION['error_message'] = "Tugas ini sedang disembunyikan oleh guru.";
    header("location: ../show.php?id=" . $assignment['class_id']);
    exit;
}

// Ambil pengumpulan tugas
if ($is_teacher_of_class) {
    // Guru melihat semua pengumpulan
    $sql_submissions = "SELECT s.id, s.file_path, s.submission_date, s.grade, s.feedback, u.name as student_name, u.email as student_email FROM submissions s JOIN users u ON s.student_id = u.id WHERE s.assignment_id = ? ORDER BY s.submission_date DESC";
    if ($stmt_submissions = $mysqli->prepare($sql_submissions)) {
        $stmt_submissions->bind_param("i", $assignment_id);
        $stmt_submissions->execute();
        $result_submissions = $stmt_submissions->get_result();
        while ($row = $result_submissions->fetch_assoc()) {
            $submissions[] = $row;
        }
        $stmt_submissions->close();
    }
} else { // Siswa melihat pengumpulannya sendiri
    $sql_user_submission = "SELECT id, file_path, submission_date, grade, feedback FROM submissions WHERE assignment_id = ? AND student_id = ?";
    if ($stmt_user_submission = $mysqli->prepare($sql_user_submission)) {
        $stmt_user_submission->bind_param("ii", $assignment_id, $_SESSION['user_id']);
        $stmt_user_submission->execute();
        $result_user_submission = $stmt_user_submission->get_result();
        if ($result_user_submission->num_rows > 0) {
            $user_submission = $result_user_submission->fetch_assoc();
        }
        $stmt_user_submission->close();
    }
}

$mysqli->close();

require_once __DIR__ . '/../../templates/header.php';
?>

<div class="fade-in-section">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-clipboard-list me-2"></i><?php echo htmlspecialchars($assignment['title']); ?></h1>
        <div class="btn-group" role="group">
            <a href="../show.php?id=<?php echo $assignment['class_id']; ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Kembali ke Kelas</a>
            <?php if ($is_teacher_of_class): ?>
                <a href="toggle_visibility.php?assignment_id=<?php echo $assignment['id']; ?>&class_id=<?php echo $assignment['class_id']; ?>" class="btn <?php echo $assignment['is_hidden'] ? 'btn-info' : 'btn-warning'; ?>" title="<?php echo $assignment['is_hidden'] ? 'Tampilkan Tugas' : 'Sembunyikan Tugas'; ?>">
                    <i class="fas <?php echo $assignment['is_hidden'] ? 'fa-eye' : 'fa-eye-slash'; ?>"></i> <?php echo $assignment['is_hidden'] ? 'Tampilkan' : 'Sembunyikan'; ?>
                </a>
                <a href="delete.php?assignment_id=<?php echo $assignment['id']; ?>&class_id=<?php echo $assignment['class_id']; ?>" class="btn btn-danger" onclick="return confirm('Apakah Anda yakin ingin menghapus tugas ini? Semua pengumpulan juga akan terhapus.');" title="Hapus Tugas">
                    <i class="fas fa-trash-alt"></i> Hapus
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            Detail Tugas
            <?php if ($assignment['is_hidden'] && $_SESSION['role'] == 'teacher'): ?>
                <span class="badge bg-warning text-dark ms-2"><i class="fas fa-eye-slash"></i> Tersembunyi</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <p><strong>Kelas:</strong> <?php echo htmlspecialchars($assignment['class_name']); ?></p>
            <p><strong>Deskripsi:</strong> <?php echo nl2br(htmlspecialchars($assignment['description'])); ?></p>
            <p><strong>Batas Waktu:</strong> <?php echo date('d M Y H:i', strtotime($assignment['due_date'])); ?></p>
            <?php if (strtotime($assignment['due_date']) < time()): ?>
                <span class="badge bg-danger"><i class="fas fa-clock me-1"></i>Batas waktu telah berakhir</span>
            <?php else: ?>
                <span class="badge bg-success"><i class="fas fa-clock me-1"></i>Batas waktu masih berlaku</span>
            <?php endif; ?>
        </div>
    </div>

    <?php
    if (isset($_SESSION['success_message'])) {
        echo '<div class="alert alert-success fade-in-section" style="animation-delay: 0.2s;">' . $_SESSION['success_message'] . '</div>';
        unset($_SESSION['success_message']);
    }
    if (isset($_SESSION['error_message'])) {
        echo '<div class="alert alert-danger fade-in-section" style="animation-delay: 0.2s;">' . $_SESSION['error_message'] . '</div>';
        unset($_SESSION['error_message']);
    }
    ?>

    <?php if ($is_teacher_of_class): ?>
        <h3 class="mt-5 mb-3"><i class="fas fa-users me-2"></i>Pengumpulan Siswa</h3>
        <?php if (empty($submissions)): ?>
            <div class="alert alert-info fade-in-section"><i class="fas fa-info-circle me-2"></i>Belum ada siswa yang mengumpulkan tugas ini.</div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 g-4">
                <?php $delay = 0; foreach ($submissions as $submission): $delay += 0.1; ?>
                    <div class="col fade-in-section" style="animation-delay: <?php echo $delay; ?>s;">
                        <div class="card h-100 submission-card">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo htmlspecialchars($submission['student_name']); ?></h5>
                                <p class="card-text">Email: <?php echo htmlspecialchars($submission['student_email']); ?></p>
                                <p class="card-text">Dikumpulkan: <?php echo date('d M Y H:i', strtotime($submission['submission_date'])); ?></p>
                                <p class="card-text">File: <a href="../../download.php?submission_id=<?php echo $submission['id']; ?>" target="_blank"><i class="fas fa-download me-1"></i>Unduh File</a></p>
                                <?php if ($submission['grade'] !== null): ?>
                                    <p class="card-text">Nilai: <strong class="text-success"><?php echo htmlspecialchars($submission['grade']); ?></strong></p>
                                    <p class="card-text">Feedback: <?php echo nl2br(htmlspecialchars($submission['feedback'])); ?></p>
                                <?php else: ?>
                                    <p class="card-text text-warning">Belum Dinilai</p>
                                <?php endif; ?>
                                <div class="mt-auto">
                                    <a href="grade.php?submission_id=<?php echo $submission['id']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-marker me-2"></i><?php echo ($submission['grade'] !== null) ? 'Edit Nilai' : 'Nilai Tugas'; ?></a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php else: // Siswa melihat pengumpulannya sendiri ?>
        <h3 class="mt-5 mb-3"><i class="fas fa-file-upload me-2"></i>Status Pengumpulan Anda</h3>
        <?php if ($user_submission): ?>
            <div class="card submission-card fade-in-section">
                <div class="card-body">
                    <p>Anda telah mengumpulkan tugas ini pada: <strong><?php echo date('d M Y H:i', strtotime($user_submission['submission_date'])); ?></strong></p>
                    <p>File Anda: <a href="<?php echo htmlspecialchars($user_submission['file_path']); ?>" target="_blank"><i class="fas fa-file-alt me-1"></i>Lihat File</a></p>
                    <?php if ($user_submission['grade'] !== null): ?>
                        <p>Nilai Anda: <strong class="text-success fs-4"><?php echo htmlspecialchars($user_submission['grade']); ?></strong></p>
                        <?php if (!empty($user_submission['feedback'])): ?>
                            <p>Feedback Guru: <?php echo nl2br(htmlspecialchars($user_submission['feedback'])); ?></p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-warning">Tugas Anda belum dinilai.</p>
                    <?php endif; ?>
                    <a href="submit.php?assignment_id=<?php echo $assignment['id']; ?>" class="btn btn-primary mt-3"><i class="fas fa-edit me-2"></i>Perbarui Pengumpulan</a>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning fade-in-section">
                <i class="fas fa-exclamation-circle me-2"></i>Anda belum mengumpulkan tugas ini.
                <?php if (strtotime($assignment['due_date']) >= time()): ?>
                    <a href="submit.php?assignment_id=<?php echo $assignment['id']; ?>" class="btn btn-primary btn-sm ms-3"><i class="fas fa-upload me-2"></i>Kumpulkan Sekarang</a>
                <?php else: ?>
                    <span class="ms-3">Batas waktu pengumpulan sudah berakhir.</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
