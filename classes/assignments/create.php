<?php
session_start();

// Cek jika user belum login atau bukan guru, redirect
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';

$class_id = $_GET['class_id'] ?? null;

// Pastikan class_id ada dan guru adalah pengajar kelas tersebut
if (!$class_id) {
    header("location: ../../index.php");
    exit;
}

$class_name = "";
$sql_check_class = "SELECT class_name FROM classes WHERE id = ? AND teacher_id = ?";
if ($stmt_check = $mysqli->prepare($sql_check_class)) {
    $stmt_check->bind_param("ii", $class_id, $_SESSION['user_id']);
    $stmt_check->execute();
    $stmt_check->store_result();
    if ($stmt_check->num_rows == 0) {
        header("location: ../../index.php"); // Bukan kelas guru ini
        exit;
    }
    $stmt_check->bind_result($class_name);
    $stmt_check->fetch();
    $stmt_check->close();
} else {
    echo "Error: " . $mysqli->error;
    exit;
}

$title = $description = $due_date = "";
$title_err = $due_date_err = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validasi judul
    if (empty(trim($_POST['title']))) {
        $title_err = "Mohon masukkan judul tugas.";
    } else {
        $title = trim($_POST['title']);
    }

    // Validasi deskripsi
    $description = trim($_POST['description']);

    // Validasi batas waktu
    if (empty(trim($_POST['due_date']))) {
        $due_date_err = "Mohon masukkan batas waktu.";
    } else {
        $due_date = trim($_POST['due_date']);
        // Tambahkan validasi format tanggal/waktu jika diperlukan
    }

    // Jika tidak ada error, masukkan tugas ke database
    if (empty($title_err) && empty($due_date_err)) {
        $sql = "INSERT INTO assignments (class_id, teacher_id, title, description, due_date) VALUES (?, ?, ?, ?, ?)";
        if ($stmt = $mysqli->prepare($sql)) {
            $stmt->bind_param("iisss", $class_id, $_SESSION['user_id'], $title, $description, $due_date);

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Tugas '" . htmlspecialchars($title) . "' berhasil dibuat.";
                header("location: ../show.php?id=" . $class_id);
                exit();
            } else {
                echo "Ada yang salah. Silakan coba lagi nanti.";
            }
            $stmt->close();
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
                <h2><i class="fas fa-plus-square me-2"></i>Buat Tugas Baru untuk Kelas: <?php echo htmlspecialchars($class_name); ?></h2>
            </div>
            <div class="card-body">
                <?php
                if (!empty($title_err)) {
                    echo '<div class="alert alert-danger fade-in-section" style="animation-delay: 0.2s;">' . $title_err . '</div>';
                }
                if (!empty($due_date_err)) {
                    echo '<div class="alert alert-danger fade-in-section" style="animation-delay: 0.2s;">' . $due_date_err . '</div>';
                }
                ?>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?class_id=' . $class_id; ?>" method="post">
                    <div class="mb-3">
                        <label for="title" class="form-label">Judul Tugas</label>
                        <input type="text" name="title" class="form-control <?php echo (!empty($title_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $title; ?>" required>
                        <span class="invalid-feedback"><?php echo $title_err; ?></span>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Deskripsi Tugas</label>
                        <textarea name="description" class="form-control" rows="5"><?php echo $description; ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="due_date" class="form-label">Batas Waktu</label>
                        <input type="datetime-local" name="due_date" class="form-control <?php echo (!empty($due_date_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $due_date; ?>" required>
                        <span class="invalid-feedback"><?php echo $due_date_err; ?></span>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Simpan Tugas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../templates/footer.php'; ?>
