<?php
session_start();
require 'config/db.php';
require 'includes/csrf.php';

// Peranan -> jadual & kolum ID. Senarai tetap (whitelist), bukan diambil dari input pengguna.
$JADUAL = [
    'pengurusan' => ['tbl_pengurusan', 'id_pengurusan'],
    'jurulatih'  => ['tbl_jurulatih',  'id_jurulatih'],
];

function buang_sesi_reset() {
    unset($_SESSION['reset_emel'], $_SESSION['reset_peranan'], $_SESSION['reset_id'], $_SESSION['reset_masa']);
}

// Mesti datang dari forgot_password.php (emel sudah disemak) dan tidak lebih 10 minit
if (empty($_SESSION['reset_emel']) || empty($_SESSION['reset_peranan']) || empty($_SESSION['reset_id'])
    || !isset($JADUAL[$_SESSION['reset_peranan']])
    || time() - (int) ($_SESSION['reset_masa'] ?? 0) > 600) {
    buang_sesi_reset();
    header("Location: forgot_password.php");
    exit;
}

$emel  = $_SESSION['reset_emel'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baru   = $_POST['kata_laluan_baru'] ?? '';
    $sahkan = $_POST['sahkan_kata_laluan'] ?? '';

    if (!csrf_semak()) {
        $error = 'Sesi tamat. Sila muat semula halaman.';
    } elseif (strlen($baru) < 8) {
        $error = 'Kata laluan mesti sekurang-kurangnya 8 aksara.';
    } elseif ($baru !== $sahkan) {
        $error = 'Kata laluan tidak sepadan.';
    } else {
        [$jadual, $pk] = $JADUAL[$_SESSION['reset_peranan']];
        $hashBaru = password_hash($baru, PASSWORD_DEFAULT);
        $id = (int) $_SESSION['reset_id'];

        $stmt = $conn->prepare("UPDATE $jadual SET kata_laluan = ? WHERE $pk = ?");
        $stmt->bind_param("si", $hashBaru, $id);
        $stmt->execute();

        buang_sesi_reset();
        header("Location: index.php?reset=ok");
        exit;
    }
}

$judul = 'Reset Kata Laluan';
$subtajuk = 'Tetapkan Kata Laluan Baharu';
include 'includes/auth_top.php';
?>
<form action="" method="post" class="w-full space-y-6" autocomplete="off">
<?= csrf_field() ?>
<p class="text-sm text-on-surface-variant text-center">Akaun: <b class="text-on-surface"><?= htmlspecialchars($emel) ?></b></p>
<div class="space-y-4">
<div class="relative">
<span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg">lock</span>
<input id="baru" name="kata_laluan_baru" type="password" required minlength="8" autofocus class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg py-4 pl-12 pr-12 text-on-surface focus:outline-none focus:border-secondary-fixed focus:ring-1 focus:ring-secondary-fixed transition-all placeholder:text-outline/60" placeholder="Kata laluan baharu (min. 8 aksara)"/>
<button data-toggle-pass data-target="baru" class="absolute right-4 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface" type="button"><span class="material-symbols-outlined text-lg">visibility</span></button>
</div>
<div class="relative">
<span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg">lock_reset</span>
<input id="sahkan" name="sahkan_kata_laluan" type="password" required minlength="8" class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg py-4 pl-12 pr-12 text-on-surface focus:outline-none focus:border-secondary-fixed focus:ring-1 focus:ring-secondary-fixed transition-all placeholder:text-outline/60" placeholder="Sahkan kata laluan baharu"/>
<button data-toggle-pass data-target="sahkan" class="absolute right-4 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface" type="button"><span class="material-symbols-outlined text-lg">visibility</span></button>
</div>
</div>

<?php if ($error): ?>
<p class="text-error text-sm text-center"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<button class="w-full bg-secondary-fixed text-on-secondary-fixed font-label-bold text-label-bold py-4 rounded-lg shadow-lg hover:bg-secondary-fixed-dim active:scale-[0.98] transition-all flex items-center justify-center gap-2" type="submit">
TUKAR KATA LALUAN
<span class="material-symbols-outlined text-lg">check</span>
</button>
<p class="text-center"><a class="font-label-sm text-label-sm text-secondary-fixed-dim hover:text-secondary-fixed" href="forgot_password.php">&larr; Guna emel lain</a></p>
</form>
<?php include 'includes/auth_bottom.php'; ?>
