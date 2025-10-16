<?php
session_start();

// Cek jika user belum login, redirect
if (!isset($_SESSION['user_id'])) {
    header("location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . '/../config/database.php';

$class_id = $_GET['id'] ?? null;
$class = null;
$posts = [];
$is_teacher_of_class = false;
$is_student_in_class = false;

if ($class_id) {
    // Ambil detail kelas
    $sql_class = "SELECT c.id, c.class_name, c.class_code, u.name as teacher_name, c.teacher_id FROM classes c JOIN users u ON c.teacher_id = u.id WHERE c.id = ?";
    if ($stmt_class = $mysqli->prepare($sql_class)) {
        $stmt_class->bind_param("i", $class_id);
        $stmt_class->execute();
        $result_class = $stmt_class->get_result();
        if ($result_class->num_rows == 0) {
            header("location: ../../index.php"); // Kelas tidak ditemukan
            exit();
        }
        $class = $result_class->fetch_assoc();
        $stmt_class->close();
    } else {
        echo "Error: " . $mysqli->error;
        exit;
    }

    // Cek apakah user adalah guru dari kelas ini
    if ($_SESSION['role'] == 'teacher' && $_SESSION['user_id'] == $class['teacher_id']) {
        $is_teacher_of_class = true;
    }
    // Cek apakah user adalah siswa di kelas ini
    if ($_SESSION['role'] == 'student') {
        $sql_check_enrollment = "SELECT id FROM enrollments WHERE user_id = ? AND class_id = ?";
        if ($stmt_check = $mysqli->prepare($sql_check_enrollment)) {
            $stmt_check->bind_param("ii", $_SESSION['user_id'], $class_id);
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                $is_student_in_class = true;
            }
            $stmt_check->close();
        }
    }

    // Jika user bukan guru kelas dan bukan siswa di kelas ini, redirect
    if (!$is_teacher_of_class && !$is_student_in_class) {
        header("location: ../../index.php");
        exit;
    }

    // Ambil post untuk kelas ini
    $sql_posts = "SELECT p.content, p.created_at, u.name as author_name FROM posts p JOIN users u ON p.user_id = u.id WHERE p.class_id = ? ORDER BY p.created_at DESC";
    if ($stmt_posts = $mysqli->prepare($sql_posts)) {
        $stmt_posts->bind_param("i", $class_id);
        $stmt_posts->execute();
        $result_posts = $stmt_posts->get_result();
        while ($row = $result_posts->fetch_assoc()) {
            $posts[] = $row;
        }
        $stmt_posts->close();
    }
}

// Handle post baru
$post_content = "";
$post_content_err = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $is_teacher_of_class) {
    if (empty(trim($_POST['post_content']))) {
        $post_content_err = "Konten post tidak boleh kosong.";
    } else {
        $post_content = trim($_POST['post_content']);
    }

    if (empty($post_content_err)) {
        $sql_insert_post = "INSERT INTO posts (class_id, user_id, content) VALUES (?, ?, ?)";
        if ($stmt_insert = $mysqli->prepare($sql_insert)) {
            $stmt_insert->bind_param("iis", $class_id, $_SESSION['user_id'], $post_content);
            if ($stmt_insert->execute()) {
                $_SESSION['success_message'] = "Post berhasil ditambahkan.";
                header("location: show.php?id=" . $class_id); // Refresh halaman
                exit();
            } else {
                echo "Ada yang salah saat menambahkan post. Silakan coba lagi nanti.";
            }
            $stmt_insert->close();
        }
    }
}

require_once __DIR__ . '/../templates/header.php';
?>

<?php if ($class): ?>
    <div class="fade-in-section">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-clipboard-list me-2"></i><?php echo htmlspecialchars($class['title'] ?? $class['class_name']); ?></h1>
            <a href="../../index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard</a>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                Detail Kelas
            </div>
            <div class="card-body">
                <p><strong>Nama Kelas:</strong> <?php echo htmlspecialchars($class['class_name']); ?></p>
                <p><strong>Kode Kelas:</strong> <span class="badge bg-secondary fs-5"><?php echo htmlspecialchars($class['class_code']); ?></span></p>
                <p><strong>Guru:</strong> <?php echo htmlspecialchars($class['teacher_name']); ?></p>
            </div>
        </div>

        <?php
        if (isset($_SESSION['success_message'])) {
            echo '<div class="alert alert-success fade-in-section" style="animation-delay: 0.2s;">' . $_SESSION['success_message'] . '</div>';
            unset($_SESSION['success_message']);
        }
        if (!empty($post_content_err)) {
            echo '<div class="alert alert-danger fade-in-section" style="animation-delay: 0.2s;">' . $post_content_err . '</div>';
        }
        ?>

        <?php if ($is_teacher_of_class): ?>
            <div class="card mb-4 fade-in-section" style="animation-delay: 0.4s;">
                <div class="card-header">Buat Post Baru</div>
                <div class="card-body">
                    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $class['id']; ?>" method="post">
                        <div class="mb-3">
                            <textarea name="post_content" class="form-control" rows="3" placeholder="Tulis pengumuman atau materi..." required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-2"></i>Posting</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <h3 class="mb-3 fade-in-section" style="animation-delay: 0.6s;">Postingan Kelas</h3>
        <?php if (empty($posts)): ?>
            <div class="alert alert-info fade-in-section" style="animation-delay: 0.8s;"><i class="fas fa-info-circle me-2"></i>Belum ada postingan di kelas ini.</div>
        <?php else: ?>
            <div class="row row-cols-1 g-4">
                <?php $delay = 0.8; foreach ($posts as $post): $delay += 0.1; ?>
                    <div class="col fade-in-section" style="animation-delay: <?php echo $delay; ?>s;">
                        <div class="card post-card h-100">
                            <div class="card-body">
                                <p class="card-text"><?php echo nl2br(htmlspecialchars($post['content'])); ?></p>
                                <footer class="blockquote-footer"><i class="fas fa-user-circle me-1"></i>Diposting oleh <?php echo htmlspecialchars($post['author_name']); ?> pada <i class="far fa-clock me-1"></i><?php echo date('d M Y H:i', strtotime($post['created_at'])); ?></footer>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <hr class="my-5 fade-in-section" style="animation-delay: 1.2s;">

        <div class="d-flex justify-content-between align-items-center mb-4 fade-in-section" style="animation-delay: 1.4s;">
            <h3 class="mb-0">Tugas Kelas</h3>
            <?php if ($is_teacher_of_class): ?>
                <a href="assignments/create.php?class_id=<?php echo $class['id']; ?>" class="btn btn-success"><i class="fas fa-plus-square me-2"></i>Buat Tugas Baru</a>
            <?php endif; ?>
        </div>

        <?php
        $assignments = [];
        $sql_assignments = "SELECT id, title, description, due_date, is_hidden FROM assignments WHERE class_id = ? ";
        if ($_SESSION['role'] == 'student') {
            $sql_assignments .= "AND is_hidden = FALSE "; // Siswa hanya melihat tugas yang tidak tersembunyi
        }
        $sql_assignments .= "ORDER BY created_at DESC";

        if ($stmt_assignments = $mysqli->prepare($sql_assignments)) {
            $stmt_assignments->bind_param("i", $class_id);
            $stmt_assignments->execute();
            $result_assignments = $stmt_assignments->get_result();
            while ($row = $result_assignments->fetch_assoc()) {
                $assignments[] = $row;
            }
            $stmt_assignments->close();
        }
        ?>

        <?php if (empty($assignments)): ?>
            <div class="alert alert-info fade-in-section" style="animation-delay: 1.6s;"><i class="fas fa-info-circle me-2"></i>Belum ada tugas di kelas ini.</div>
        <?php else: ?>
            <div class="row row-cols-1 g-4">
                <?php $delay = 1.6; foreach ($assignments as $assignment): $delay += 0.1; ?>
                    <div class="col fade-in-section" style="animation-delay: <?php echo $delay; ?>s;">
                        <div class="card assignment-card h-100 <?php echo ($assignment['is_hidden'] && $_SESSION['role'] == 'teacher') ? 'border-warning' : ''; ?>">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title text-primary">
                                    <?php echo htmlspecialchars($assignment['title']); ?>
                                    <?php if ($assignment['is_hidden'] && $_SESSION['role'] == 'teacher'): ?>
                                        <span class="badge bg-warning text-dark ms-2"><i class="fas fa-eye-slash"></i> Tersembunyi</span>
                                    <?php endif; ?>
                                </h5>
                                <p class="card-text flex-grow-1"><?php echo nl2br(htmlspecialchars($assignment['description'])); ?></p>
                                <p class="card-text"><small class="text-muted"><i class="far fa-calendar-alt me-1"></i>Batas Waktu: <?php echo date('d M Y H:i', strtotime($assignment['due_date'])); ?></small></p>
                                <div class="mt-auto d-flex justify-content-between align-items-center">
                                    <a href="assignments/view.php?assignment_id=<?php echo $assignment['id']; ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-eye me-2"></i>Lihat Tugas</a>
                                    <?php if ($is_teacher_of_class): ?>
                                        <div class="btn-group" role="group">
                                            <a href="assignments/toggle_visibility.php?assignment_id=<?php echo $assignment['id']; ?>&class_id=<?php echo $class['id']; ?>" class="btn btn-sm <?php echo $assignment['is_hidden'] ? 'btn-info' : 'btn-warning'; ?>" title="<?php echo $assignment['is_hidden'] ? 'Tampilkan Tugas' : 'Sembunyikan Tugas'; ?>">
                                                <i class="fas <?php echo $assignment['is_hidden'] ? 'fa-eye' : 'fa-eye-slash'; ?>"></i>
                                            </a>
                                            <a href="assignments/delete.php?assignment_id=<?php echo $assignment['id']; ?>&class_id=<?php echo $class['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus tugas ini? Semua pengumpulan juga akan terhapus.');" title="Hapus Tugas">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>

<?php else: ?>
    <div class="alert alert-danger fade-in-section"><i class="fas fa-exclamation-triangle me-2"></i>Kelas tidak ditemukan.</div>
<?php endif; ?>

<?php $mysqli->close(); ?>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
