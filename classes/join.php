<?php
session_start();

// Cek jika user belum login atau bukan siswa, redirect
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$class_code = "";
$class_code_err = "";
$join_success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validasi kode kelas
    if (empty(trim($_POST['class_code']))) {
        $class_code_err = "Mohon masukkan kode kelas.";
    } else {
        $class_code = trim($_POST['class_code']);
    }

    // Jika tidak ada error validasi, coba gabung kelas
    if (empty($class_code_err)) {
        $user_id = $_SESSION['user_id'];

        // Cek apakah kode kelas valid
        $sql = "SELECT id FROM classes WHERE class_code = ?";
        if ($stmt = $mysqli->prepare($sql)) {
            $stmt->bind_param("s", $param_class_code);
            $param_class_code = $class_code;

            if ($stmt->execute()) {
                $stmt->store_result();
                if ($stmt->num_rows == 1) {
                    $stmt->bind_result($class_id);
                    $stmt->fetch();

                    // Cek apakah siswa sudah terdaftar di kelas ini
                    $sql_check_enrollment = "SELECT id FROM enrollments WHERE user_id = ? AND class_id = ?";
                    if ($stmt_check = $mysqli->prepare($sql_check_enrollment)) {
                        $stmt_check->bind_param("ii", $user_id, $class_id);
                        $stmt_check->execute();
                        $stmt_check->store_result();

                        if ($stmt_check->num_rows == 0) {
                            // Siswa belum terdaftar, masukkan ke tabel enrollments
                            $sql_insert_enrollment = "INSERT INTO enrollments (user_id, class_id) VALUES (?, ?)";
                            if ($stmt_insert = $mysqli->prepare($sql_insert_enrollment)) {
                                $stmt_insert->bind_param("ii", $user_id, $class_id);
                                if ($stmt_insert->execute()) {
                                    $_SESSION['success_message'] = "Berhasil bergabung dengan kelas!";
                                    header("location: ../index.php");
                                    exit();
                                } else {
                                    echo "Ada yang salah saat mendaftar kelas. Silakan coba lagi nanti.";
                                }
                                $stmt_insert->close();
                            }
                        } else {
                            $class_code_err = "Anda sudah terdaftar di kelas ini.";
                        }
                        $stmt_check->close();
                    }
                } else {
                    $class_code_err = "Kode kelas tidak valid.";
                }
            } else {
                echo "Ada yang salah. Silakan coba lagi nanti.";
            }
            $stmt->close();
        }
    }
    $mysqli->close();
}

require_once __DIR__ . '/../templates/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card auth-card fade-in-section">
            <div class="card-header text-center">
                <h2>Gabung Kelas</h2>
            </div>
            <div class="card-body">
                <?php
                if (!empty($class_code_err)) {
                    echo '<div class="alert alert-danger fade-in-section" style="animation-delay: 0.2s;">' . $class_code_err . '</div>';
                }
                if (!empty($join_success)) {
                    echo '<div class="alert alert-success fade-in-section" style="animation-delay: 0.2s;">' . $join_success . '</div>';
                }
                ?>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="mb-3">
                        <label for="class_code" class="form-label">Kode Kelas</label>
                        <input type="text" name="class_code" class="form-control <?php echo (!empty($class_code_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $class_code; ?>" required>
                        <span class="invalid-feedback"><?php echo $class_code_err; ?></span>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus me-2"></i>Gabung Kelas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
