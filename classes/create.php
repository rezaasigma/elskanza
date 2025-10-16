<?php
session_start();

// Cek jika user belum login atau bukan guru, redirect
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("location: ../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$class_name = "";
$class_name_err = "";

// Fungsi untuk menghasilkan kode kelas unik
function generateUniqueClassCode($mysqli) {
    $code = '';
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    do {
        $code = '';
        for ($i = 0; $i < 6; $i++) { // Kode 6 karakter
            $code .= $characters[rand(0, $charactersLength - 1)];
        }
        // Cek apakah kode sudah ada di database
        $stmt = $mysqli->prepare("SELECT id FROM classes WHERE class_code = ?");
        $stmt->bind_param("s", $code);
        $stmt->execute();
        $stmt->store_result();
        $is_unique = ($stmt->num_rows == 0);
        $stmt->close();
    } while (!$is_unique);
    return $code;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validasi nama kelas
    if (empty(trim($_POST['class_name']))) {
        $class_name_err = "Mohon masukkan nama kelas.";
    } else {
        $class_name = trim($_POST['class_name']);
    }

    // Jika tidak ada error, masukkan kelas ke database
    if (empty($class_name_err)) {
        $class_code = generateUniqueClassCode($mysqli);
        $teacher_id = $_SESSION['user_id'];

        $sql = "INSERT INTO classes (class_name, class_code, teacher_id) VALUES (?, ?, ?)";
        if ($stmt = $mysqli->prepare($sql)) {
            $stmt->bind_param("ssi", $param_class_name, $param_class_code, $param_teacher_id);

            $param_class_name = $class_name;
            $param_class_code = $class_code;
            $param_teacher_id = $teacher_id;

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Kelas '" . htmlspecialchars($class_name) . "' berhasil dibuat dengan kode: " . htmlspecialchars($class_code);
                header("location: ../index.php");
                exit();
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
    <div class="col-md-6">
        <div class="card auth-card fade-in-section">
            <div class="card-header text-center">
                <h2>Buat Kelas Baru</h2>
            </div>
            <div class="card-body">
                <?php
                if (!empty($class_name_err)) {
                    echo '<div class="alert alert-danger">' . $class_name_err . '</div>';
                }
                ?>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="mb-3">
                        <label for="class_name" class="form-label">Nama Kelas</label>
                        <input type="text" name="class_name" class="form-control <?php echo (!empty($class_name_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $class_name; ?>" required>
                        <span class="invalid-feedback"><?php echo $class_name_err; ?></span>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-plus-circle me-2"></i>Buat Kelas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
