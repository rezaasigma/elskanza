<?php
session_start();

// Cek jika user belum login atau bukan siswa, redirect
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$assignment_id = $_GET['assignment_id'] ?? null;
$class_id = null;
$assignment = null;
$submission = null;

// Pastikan assignment_id ada
if (!$assignment_id) {
    header("location: ../../index.php");
    exit;
}

// Ambil detail tugas
$sql_assignment = "SELECT a.id, a.title, a.description, a.due_date, a.class_id, c.class_name FROM assignments a JOIN classes c ON a.class_id = c.id WHERE a.id = ?";
if ($stmt_assignment = $mysqli->prepare($sql_assignment)) {
    $stmt_assignment->bind_param("i", $assignment_id);
    $stmt_assignment->execute();
    $result_assignment = $stmt_assignment->get_result();
    if ($result_assignment->num_rows == 0) {
        header("location: ../../index.php"); // Tugas tidak ditemukan
        exit;
    }
    $assignment = $result_assignment->fetch_assoc();
    $class_id = $assignment['class_id'];
    $stmt_assignment->close();
} else {
    echo "Error: " . $mysqli->error;
    exit;
}

// Cek apakah siswa terdaftar di kelas ini
$sql_check_enrollment = "SELECT id FROM enrollments WHERE user_id = ? AND class_id = ?";
if ($stmt_check = $mysqli->prepare($sql_check_enrollment)) {
    $stmt_check->bind_param("ii", $_SESSION['user_id'], $class_id);
    $stmt_check->execute();
    $stmt_check->store_result();
    if ($stmt_check->num_rows == 0) {
        header("location: ../../index.php"); // Siswa tidak terdaftar di kelas ini
        exit;
    }
    $stmt_check->close();
}

// Cek apakah siswa sudah mengumpulkan tugas ini sebelumnya
$sql_check_submission = "SELECT id, file_path, grade, feedback FROM submissions WHERE assignment_id = ? AND student_id = ?";
if ($stmt_submission = $mysqli->prepare($sql_check_submission)) {
    $stmt_submission->bind_param("ii", $assignment_id, $_SESSION['user_id']);
    $stmt_submission->execute();
    $result_submission = $stmt_submission->get_result();
    if ($result_submission->num_rows > 0) {
        $submission = $result_submission->fetch_assoc();
    }
    $stmt_submission->close();
}

$file_err = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Cek apakah tugas sudah melewati batas waktu
    if (strtotime($assignment['due_date']) < time()) {
        $file_err = "Tugas sudah melewati batas waktu pengumpulan.";
    } else if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] == 0) {
        $target_dir = __DIR__ . "/../../uploads/";
        $file_extension = pathinfo($_FILES['submission_file']['name'], PATHINFO_EXTENSION);
        $new_file_name = "assignment_" . $assignment_id . "_student_" . $_SESSION['user_id'] . "." . $file_extension;
        $target_file = $target_dir . $new_file_name;
        $uploadOk = 1;
        $fileType = strtolower($file_extension);

        // Periksa ukuran file (maks 5MB)
        if ($_FILES['submission_file']['size'] > 5000000) {
            $file_err = "Ukuran file terlalu besar. Maksimal 5MB.";
            $uploadOk = 0;
        }

        // Izinkan format file tertentu (gambar dan dokumen umum)
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'txt'];
        if (!in_array($fileType, $allowed_types)) {
            $file_err = "Hanya file JPG, JPEG, PNG, GIF, PDF, DOC, DOCX, & TXT yang diizinkan.";
            $uploadOk = 0;
        }

        // Cek jika $uploadOk adalah 0 karena error
        if ($uploadOk == 0) {
            // Error sudah diatur di atas
        } else {
            if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $target_file)) {
                // File berhasil diupload, simpan path ke database
                $file_path_db = "/elskanza/uploads/" . $new_file_name;

                if ($submission) {
                    // Update submission yang sudah ada
                    $sql_update = "UPDATE submissions SET file_path = ?, submission_date = CURRENT_TIMESTAMP, grade = NULL, feedback = NULL, graded_at = NULL WHERE id = ?";
                    if ($stmt_update = $mysqli->prepare($sql_update)) {
                        $stmt_update->bind_param("si", $file_path_db, $submission['id']);
                        if ($stmt_update->execute()) {
                            $_SESSION['success_message'] = "Tugas berhasil diperbarui!";
                            header("location: view.php?assignment_id=" . $assignment_id);
                            exit();
                        } else {
                            $file_err = "Gagal memperbarui database.";
                        }
                        $stmt_update->close();
                    }
                } else {
                    // Insert submission baru
                    $sql_insert = "INSERT INTO submissions (assignment_id, student_id, file_path) VALUES (?, ?, ?)";
                    if ($stmt_insert = $mysqli->prepare($sql_insert)) {
                        $stmt_insert->bind_param("iis", $assignment_id, $_SESSION['user_id'], $file_path_db);
                        if ($stmt_insert->execute()) {
                            $_SESSION['success_message'] = "Tugas berhasil dikumpulkan!";
                            header("location: view.php?assignment_id=" . $assignment_id);
                            exit();
                        } else {
                            $file_err = "Gagal menyimpan ke database.";
                        }
                        $stmt_insert->close();
                    }
                }
            } else {
                $file_err = "Maaf, ada error saat mengupload file Anda.";
            }
        }
    } else {
        $file_err = "Mohon pilih file untuk diupload.";
    }
    $mysqli->close();
}

require_once __DIR__ . '/../../templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card auth-card fade-in-section">
            <div class="card-header text-center">
                <h2><i class="fas fa-upload me-2"></i>Kumpulkan Tugas: <?php echo htmlspecialchars($assignment['title']); ?></h2>
                <p class="mb-0">Kelas: <?php echo htmlspecialchars($assignment['class_name']); ?></p>
            </div>
            <div class="card-body">
                <p><strong>Deskripsi:</strong> <?php echo nl2br(htmlspecialchars($assignment['description'])); ?></p>
                <p><strong>Batas Waktu:</strong> <?php echo date('d M Y H:i', strtotime($assignment['due_date'])); ?></p>
                <hr>

                <?php if (strtotime($assignment['due_date']) < time() && !$submission): ?>
                    <div class="alert alert-warning fade-in-section"><i class="fas fa-exclamation-triangle me-2"></i>Maaf, batas waktu pengumpulan tugas ini sudah berakhir.</div>
                <?php endif; ?>

                <?php
                if (!empty($file_err)) {
                    echo '<div class="alert alert-danger fade-in-section" style="animation-delay: 0.2s;">' . $file_err . '</div>';
                }
                if (isset($_SESSION['success_message'])) {
                    echo '<div class="alert alert-success fade-in-section" style="animation-delay: 0.2s;">' . $_SESSION['success_message'] . '</div>';
                    unset($_SESSION['success_message']);
                }
                ?>

                <?php if ($submission): ?>
                    <div class="alert alert-info fade-in-section mb-4">
                        <i class="fas fa-check-circle me-2"></i>Anda sudah mengumpulkan tugas ini pada <?php echo date('d M Y H:i', strtotime($submission['submission_date'])); ?>.
                    <p>File Anda: <a href="../../download.php?submission_id=<?php echo $submission['id']; ?>" target="_blank"><i class="fas fa-download me-1"></i>Unduh File</a></p>
                        <?php if ($submission['grade'] !== null): ?>
                            <br>Nilai: <strong><?php echo htmlspecialchars($submission['grade']); ?></strong>
                            <?php if (!empty($submission['feedback'])): ?>
                                <br>Feedback: <?php echo nl2br(htmlspecialchars($submission['feedback'])); ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php if (strtotime($assignment['due_date']) >= time()): ?>
                        <p>Anda dapat memperbarui pengumpulan Anda di bawah ini.</p>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (strtotime($assignment['due_date']) >= time()): ?>
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?assignment_id=' . $assignment_id; ?>" method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="submission_file" class="form-label">Pilih File untuk Dikumpulkan (Max 5MB)</label>
                            <input type="file" name="submission_file" id="submission_file" class="form-control" required>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-2"></i><?php echo ($submission) ? 'Perbarui Pengumpulan' : 'Kumpulkan Tugas'; ?></button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
