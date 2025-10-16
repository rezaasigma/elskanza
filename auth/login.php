<?php
session_start();

// Cek jika user sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    header("location: ../index.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$identifier = $password = "";
$identifier_err = $password_err = $login_err = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validasi identifier (NIS atau Email)
    if (empty(trim($_POST['identifier']))) {
        $identifier_err = "Mohon masukkan NIS atau Email.";
    } else {
        $identifier = trim($_POST['identifier']);
    }

    // Validasi password
    if (empty(trim($_POST['password']))) {
        $password_err = "Mohon masukkan password.";
    } else {
        $password = trim($_POST['password']);
    }

    // Jika tidak ada error validasi, coba login
    if (empty($identifier_err) && empty($password_err)) {
        $is_nis = is_numeric($identifier) && (int)$identifier >= 1 && (int)$identifier <= 500;

        if ($is_nis) {
            // Login sebagai siswa menggunakan NIS
            $email_for_nis = $identifier . "@student.com";
            $sql = "SELECT id, name, email, password, role FROM users WHERE email = ? AND role = 'student'";
            if ($stmt = $mysqli->prepare($sql)) {
                $stmt->bind_param("s", $email_for_nis);
                if ($stmt->execute()) {
                    $stmt->store_result();
                    if ($stmt->num_rows == 1) {
                        $stmt->bind_result($id, $name, $email, $hashed_password, $role);
                        if ($stmt->fetch()) {
                            // Password siswa default adalah 'superior'
                            if ($password === "superior") {
                                // Password benar, mulai session
                                $_SESSION['user_id'] = $id;
                                $_SESSION['user_name'] = $name;
                                $_SESSION['user_email'] = $email;
                                $_SESSION['role'] = $role;

                                header("location: ../index.php");
                                exit();
                            } else {
                                $login_err = "NIS atau password salah.";
                            }
                        }
                    } else {
                        $login_err = "NIS atau password salah.";
                    }
                } else {
                    echo "Ada yang salah. Silakan coba lagi nanti.";
                }
                $stmt->close();
            }
        } else {
            // Login sebagai guru menggunakan email
            $sql = "SELECT id, name, email, password, role FROM users WHERE email = ? AND role = 'teacher'";
            if ($stmt = $mysqli->prepare($sql)) {
                $stmt->bind_param("s", $identifier);
                if ($stmt->execute()) {
                    $stmt->store_result();
                    if ($stmt->num_rows == 1) {
                        $stmt->bind_result($id, $name, $email, $hashed_password, $role);
                        if ($stmt->fetch()) {
                            if (password_verify($password, $hashed_password)) {
                                // Password benar, mulai session
                                $_SESSION['user_id'] = $id;
                                $_SESSION['user_name'] = $name;
                                $_SESSION['user_email'] = $email;
                                $_SESSION['role'] = $role;

                                header("location: ../index.php");
                                exit();
                            } else {
                                $login_err = "Email atau password salah.";
                            }
                        }
                    } else {
                        $login_err = "Email atau password salah.";
                    }
                } else {
                    echo "Ada yang salah. Silakan coba lagi nanti.";
                }
                $stmt->close();
            }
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
                <h2>Login</h2>
            </div>
            <div class="card-body">
                <?php
                if (!empty($login_err)) {
                    echo '<div class="alert alert-danger">' . $login_err . '</div>';
                }
                if (isset($_SESSION['success_message'])) {
                    echo '<div class="alert alert-success">' . $_SESSION['success_message'] . '</div>';
                    unset($_SESSION['success_message']);
                }
                ?>
                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="mb-3">
                        <label for="identifier" class="form-label">NIS / Email</label>
                        <input type="text" name="identifier" class="form-control <?php echo (!empty($identifier_err)) ? 'is-invalid' : ''; ?>" value="<?php echo $identifier; ?>">
                        <span class="invalid-feedback"><?php echo $identifier_err; ?></span>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" class="form-control <?php echo (!empty($password_err)) ? 'is-invalid' : ''; ?>">
                        <span class="invalid-feedback"><?php echo $password_err; ?></span>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-sign-in-alt me-2"></i>Login</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../templates/footer.php'; ?>
