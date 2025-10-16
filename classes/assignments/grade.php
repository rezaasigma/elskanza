<?php
session_start();

// Cek jika user belum login atau bukan guru, redirect
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$submission_id = $_GET['submission_id'] ?? null;
$submission = null;
$assignment = null;
$student = null;

// Pastikan submission_id ada
if (!$submission_id) {
    header("location: ../../index.php");
    exit;
}

// Ambil detail submission
$sql_submission = "SELECT s.id, s.assignment_id, s.student_id, s.file_path, s.submission_date, s.grade, s.feedback, u.name as student_name, u.email as student_email, a.title as assignment_title, a.class_id FROM submissions s JOIN users u ON s.student_id = u.id JOIN assignments a ON s.assignment_id = a.id WHERE s.id = ?";
if ($stmt_submission = $mysqli->prepare($sql_submission)) {
    $stmt_submission->bind_param("i", $submission_id);
    $stmt_submission->execute();
    $result_submission = $stmt_submission->get_result();
    if ($result_submission->num_rows == 0) {
        header("location: ../../index.php"); // Submission tidak ditemukan
        exit;
    }
    $submission = $result_submission->fetch_assoc();
    $stmt_submission->close();
} else {
    echo "Error: " . $mysqli->error;
    exit;
}

// Pastikan guru adalah pengajar kelas dari tugas ini
$sql_check_teacher = "SELECT id FROM classes WHERE id = ? AND teacher_id = ?";
if ($stmt_check = $mysqli->prepare($sql_check_teacher)) {
    $stmt_check->bind_param("ii", $submission['class_id'], $_SESSION['user_id']);
    $stmt_check->execute();
    $stmt_check->store_result();
    if ($stmt_check->num_rows == 0) {
        header("location: ../../index.php"); // Bukan kelas guru ini
        exit;
    }
    $stmt_check->close();
}

$grade = $submission['grade'] ?? '';
$feedback = $submission['feedback'] ?? '';
$grade_err = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validasi nilai
    if (empty(trim($_POST['grade']))) {
        $grade_err = "Mohon masukkan nilai.";
    } elseif (!is_numeric($_POST['grade']) || $_POST['grade'] < 0 || $_POST['grade'] > 100) {
        $grade_err = "Nilai harus angka antara 0 dan 100.";
    } else {
        $grade = trim($_POST['grade']);
    }

    // Ambil feedback
    $feedback = trim($_POST['feedback']);

    // Jika tidak ada error, update submission
    if (empty($grade_err)) {
        $sql_update = "UPDATE submissions SET grade = ?, feedback = ?, graded_at = CURRENT_TIMESTAMP WHERE id = ?";
        if ($stmt_update = $mysqli->prepare($sql_update)) {
            $stmt_update->bind_param("isi", $grade, $feedback, $submission_id);
            if ($stmt_update->execute()) {
                $_SESSION['success_message'] = "Nilai dan feedback berhasil disimpan.";
                header("location: view.php?assignment_id=" . $submission['assignment_id']);
                exit();
            } else {
                echo "Ada yang salah. Silakan coba lagi nanti.";
            }
            $stmt_update->close();
        }
    }
    $mysqli->close();
}

require_once __DIR__ . '/../../templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card auth-card fade-in-section">
            <div class="card-header text-center">
                <h2><i class="fas fa-marker me-2"></i>Nilai Tugas: <?php echo htmlspecialchars($submission['assignment_title']); ?></h2>
                <p class="mb-0">Siswa: <?php echo htmlspecialchars($submission['student_name']); ?> (<?php echo htmlspecialchars($submission['student_email']); ?>)</p>
            </div>
            <div class="card-body">
                <?php
                if (!empty($grade_err)) {
                    echo '<div class="alert alert-danger fade-in-section" style="animation-delay: 0.2s;">' . $grade_err . '</div>';
                }
                ?>
                <p>File yang dikumpulkan: <a href="<?php echo htmlspecialchars($submission['file_path']); ?>" target="_blank"><i class="fas fa-file-alt me-1"></i>Lihat File</a></p>
                <p>Dikumpulkan pada: <?php echo date('d M Y H:i', strtotime($submission['submission_date'])); ?></p>
                <hr>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?submission_id=' . $submission_id; ?>" method="post">
                    <div class="mb-3">
                        <label for="grade" class="form-label">Nilai (0-100)</label>
                        <input type="number" name="grade" class="form-control <?php echo (!empty($grade_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $grade; ?>" min="0" max="100" required>
                        <span class="invalid-feedback"><?php echo $grade_err; ?></span>
                    </div>
                    <div class="mb-3">
                        <label for="feedback" class="form-label">Feedback Guru</label>
                        <textarea name="feedback" class="form-control" rows="5"><?php echo htmlspecialchars($feedback); ?></textarea>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Simpan Nilai</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
