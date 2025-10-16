<?php
session_start();

// Cek jika user belum login, redirect ke halaman login
if (!isset($_SESSION['user_id'])) {
    header("location: auth/login.php");
    exit;
}

require_once __DIR__ . '/config/database.php';

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

$classes = [];
$general_announcements = [];

// Ambil kelas yang relevan
if ($user_role == 'teacher') {
    $sql = "SELECT id, class_name, class_code FROM classes WHERE teacher_id = ? ORDER BY created_at DESC";
    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $classes[] = $row;
        }
        $stmt->close();
    }
} else { // student
    $sql = "SELECT c.id, c.class_name, c.class_code FROM classes c JOIN enrollments e ON c.id = e.class_id WHERE e.user_id = ? ORDER BY c.created_at DESC";
    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $classes[] = $row;
        }
        $stmt->close();
    }
}

// Ambil pengumuman umum
$sql_announcements = "SELECT title, content, created_at FROM general_announcements ORDER BY created_at DESC LIMIT 3";
if ($result_announcements = $mysqli->query($sql_announcements)) {
    while ($row = $result_announcements->fetch_assoc()) {
        $general_announcements[] = $row;
    }
}

$mysqli->close();

require_once __DIR__ . '/templates/header.php';
?>

<div class="hero-section fade-in-section">
    <h1 class="animated-text">Selamat Datang, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h1>
    <p>Anda login sebagai: <strong><?php echo ucfirst($_SESSION['role']); ?></strong></p>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success fade-in-section" style="animation-delay: 0.2s;">
        <?php echo $_SESSION['success_message']; ?>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <!-- Bagian Kelas -->
        <?php if ($user_role == 'teacher'): ?>
            <div class="d-flex justify-content-between align-items-center mb-4 fade-in-section" style="animation-delay: 0.3s;">
                <h2><i class="fas fa-chalkboard-teacher me-2"></i>Kelas yang Anda Ajar</h2>
                <a href="classes/create.php" class="btn btn-success btn-lg"><i class="fas fa-plus-circle me-2"></i>Buat Kelas Baru</a>
            </div>
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-4 fade-in-section" style="animation-delay: 0.3s;">
                <h2><i class="fas fa-user-graduate me-2"></i>Kelas yang Anda Ikuti</h2>
                <a href="classes/join.php" class="btn btn-primary btn-lg"><i class="fas fa-user-plus me-2"></i>Gabung Kelas</a>
            </div>
        <?php endif; ?>

        <?php if (empty($classes)): ?>
            <div class="alert alert-info fade-in-section" role="alert" style="animation-delay: 0.5s;">
                <?php if ($user_role == 'teacher'): ?>
                    Anda belum membuat kelas apapun. Silakan <a href="classes/create.php">buat kelas baru</a>.
                <?php else: ?>
                    Anda belum bergabung dengan kelas apapun. Silakan <a href="classes/join.php">gabung kelas</a>.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 g-4 mb-5">
                <?php $delay = 0.5; foreach ($classes as $class): $delay += 0.1; ?>
                    <div class="col fade-in-section" style="animation-delay: <?php echo $delay; ?>s;">
                        <div class="card card-class h-100">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title text-primary"><?php echo htmlspecialchars($class['class_name']); ?></h5>
                                <p class="card-text flex-grow-1">Kode Kelas: <strong class="text-success"><?php echo htmlspecialchars($class['class_code']); ?></strong></p>
                                <a href="classes/show.php?id=<?php echo $class['id']; ?>" class="btn btn-outline-primary mt-auto"><i class="fas fa-eye me-2"></i>Lihat Kelas</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Bagian Artikel & Informasi -->
        <div class="mb-5 fade-in-section" style="animation-delay: 0.8s;">
            <h2><i class="fas fa-newspaper me-2"></i>Artikel & Informasi</h2>
            <div class="row row-cols-1 row-cols-md-2 g-4">
                <div class="col">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">Tips Belajar Efektif</h5>
                            <p class="card-text">Pelajari strategi terbaik untuk memaksimalkan sesi belajar Anda dan mencapai hasil yang lebih baik.</p>
                            <a href="#" class="btn btn-sm btn-outline-secondary">Baca Selengkapnya</a>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title">Panduan Penggunaan Platform</h5>
                            <p class="card-text">Temukan semua yang perlu Anda ketahui tentang fitur-fitur Elskanza dan cara menggunakannya secara optimal.</p>
                            <a href="#" class="btn btn-sm btn-outline-secondary">Baca Selengkapnya</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Bagian Pengumuman Umum -->
        <div class="mb-5 fade-in-section" style="animation-delay: 0.4s;">
            <h2><i class="fas fa-bullhorn me-2"></i>Pengumuman Umum</h2>
            <?php if (empty($general_announcements)): ?>
                <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Belum ada pengumuman umum saat ini.</div>
            <?php else: ?>
                <?php $delay = 0.4; foreach ($general_announcements as $announcement): $delay += 0.1; ?>
                    <div class="card mb-3 post-card fade-in-section" style="animation-delay: <?php echo $delay; ?>s;">
                        <div class="card-body">
                            <h5 class="card-title text-primary"><?php echo htmlspecialchars($announcement['title']); ?></h5>
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                            <footer class="blockquote-footer"><i class="far fa-clock me-1"></i><?php echo date('d M Y H:i', strtotime($announcement['created_at'])); ?></footer>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Bagian Kontak -->
        <div class="mb-5 fade-in-section" style="animation-delay: 0.9s;">
            <h2><i class="fas fa-headset me-2"></i>Kontak Kami</h2>
            <div class="card">
                <div class="card-body">
                    <p><i class="fas fa-envelope me-2"></i>Email: support@elskanza.com</p>
                    <p><i class="fas fa-phone me-2"></i>Telepon: (021) 123-4567</p>
                    <p><i class="fas fa-map-marker-alt me-2"></i>Alamat: Jl. Pendidikan No. 10, Jakarta</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/templates/footer.php'; ?>
