<?php
session_start();
require 'config/db.php';
require 'includes/csrf.php';

// Kalau dah login, terus hantar ke dashboard masing-masing
if (isset($_SESSION['peranan'])) {
    header("Location: " . ($_SESSION['peranan'] === 'pengurusan'
        ? "pengurusan/dashboard_management.php"
        : "jurulatih/dashboard_coach.php"));
    exit;
}

$error = '';
$berjaya = (isset($_GET['reset']) && $_GET['reset'] === 'ok')
    ? 'Kata laluan berjaya ditukar. Sila log masuk.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id   = trim($_POST['id_pengguna'] ?? '');
    $pass = $_POST['kata_laluan'] ?? '';

    if (!csrf_semak()) {
        $error = 'Sesi tamat. Sila cuba lagi.';
    } elseif ($id === '' || $pass === '') {
        $error = 'Sila isi ID pengguna dan kata laluan.';
    } else {
        // 1. Cuba sebagai Pengurusan (guna email)
        $stmt = $conn->prepare("SELECT id_pengurusan, nama, kata_laluan FROM tbl_pengurusan WHERE email = ?");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($pass, $user['kata_laluan'])) {
            session_regenerate_id(true);
            $_SESSION['peranan'] = 'pengurusan';
            $_SESSION['id']      = $user['id_pengurusan'];
            $_SESSION['nama']    = $user['nama'];
            header("Location: pengurusan/dashboard_management.php");
            exit;
        }

        // 2. Cuba sebagai Jurulatih (username atau email, akaun mesti Active)
        $stmt = $conn->prepare("SELECT id_jurulatih, nama, kata_laluan FROM tbl_jurulatih WHERE (username = ? OR email = ?) AND status = 'Active'");
        $stmt->bind_param("ss", $id, $id);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($pass, $user['kata_laluan'])) {
            session_regenerate_id(true);
            $_SESSION['peranan'] = 'jurulatih';
            $_SESSION['id']      = $user['id_jurulatih'];
            $_SESSION['nama']    = $user['nama'];
            header("Location: jurulatih/dashboard_coach.php");
            exit;
        }

        $error = 'ID atau kata laluan salah.';
    }
}

$judul = 'Log Masuk';
$subtajuk = 'Sistem Pengurusan Kelab';
include 'includes/auth_top.php';
?>
<form action="" method="post" class="w-full space-y-6" autocomplete="off">
<?= csrf_field() ?>
<div class="space-y-4">
<div class="relative">
<span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg">person</span>
<input name="id_pengguna" required value="<?= htmlspecialchars($_POST['id_pengguna'] ?? '') ?>" class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg py-4 pl-12 pr-4 text-on-surface focus:outline-none focus:border-secondary-fixed focus:ring-1 focus:ring-secondary-fixed transition-all placeholder:text-outline/60" placeholder="ID Pengguna (emel / username)" type="text"/>
</div>
<div class="relative">
<span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg">lock</span>
<input id="kata_laluan" name="kata_laluan" required class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg py-4 pl-12 pr-12 text-on-surface focus:outline-none focus:border-secondary-fixed focus:ring-1 focus:ring-secondary-fixed transition-all placeholder:text-outline/60" placeholder="Kata Laluan" type="password"/>
<button data-toggle-pass data-target="kata_laluan" class="absolute right-4 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface transition-colors" type="button">
<span class="material-symbols-outlined text-lg">visibility</span>
</button>
</div>
</div>

<div class="flex justify-end px-1">
<a class="font-label-sm text-label-sm text-secondary-fixed-dim hover:text-secondary-fixed transition-colors" href="forgot_password.php">Lupa Kata Laluan?</a>
</div>

<?php if ($error): ?>
<p class="text-error text-sm text-center"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<?php if ($berjaya): ?>
<p class="text-primary text-sm text-center"><?= htmlspecialchars($berjaya) ?></p>
<?php endif; ?>

<button class="w-full bg-secondary-fixed text-on-secondary-fixed font-label-bold text-label-bold py-4 rounded-lg shadow-lg hover:shadow-secondary-fixed/20 hover:bg-secondary-fixed-dim active:scale-[0.98] transition-all flex items-center justify-center gap-2" type="submit">
LOG MASUK
<span class="material-symbols-outlined text-lg">login</span>
</button>
</form>
<?php include 'includes/auth_bottom.php'; ?>
