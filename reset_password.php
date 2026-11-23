<?php
session_start();
require 'config/db.php';
require 'includes/csrf.php';
require 'includes/reset_table.php';
pastikan_jadual_reset($conn);

// Peranan -> jadual & kolum ID. Senarai tetap (whitelist), bukan diambil dari input pengguna.
$JADUAL = [
    'pengurusan' => ['tbl_pengurusan', 'id_pengurusan'],
    'jurulatih'  => ['tbl_jurulatih',  'id_jurulatih'],
];

$token = $_POST['token'] ?? $_GET['token'] ?? '';
$rekod = null;

// Semak token: format betul, hash wujud dalam DB, belum tamat tempoh
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $hash = hash('sha256', $token);
    $stmt = $conn->prepare("SELECT id_reset, peranan, id_pengguna FROM tbl_reset_kata_laluan WHERE token_hash = ? AND tamat_tempoh > NOW()");
    $stmt->bind_param("s", $hash);
    $stmt->execute();
    $rekod = $stmt->get_result()->fetch_assoc();
}

$error = '';

if ($rekod && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $baru    = $_POST['kata_laluan_baru'] ?? '';
    $sahkan  = $_POST['sahkan_kata_laluan'] ?? '';

    if (!csrf_semak()) {
        $error = 'Sesi tamat. Sila muat semula halaman.';
    } elseif (strlen($baru) < 8) {
        $error = 'Kata laluan mesti sekurang-kurangnya 8 aksara.';
    } elseif ($baru !== $sahkan) {
        $error = 'Kata laluan tidak sepadan.';
    } elseif (!isset($JADUAL[$rekod['peranan']])) {
        $error = 'Permintaan tidak sah.';
    } else {
        [$jadual, $pk] = $JADUAL[$rekod['peranan']];
        $hashBaru = password_hash($baru, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE $jadual SET kata_laluan = ? WHERE $pk = ?");
        $stmt->bind_param("si", $hashBaru, $rekod['id_pengguna']);
        $stmt->execute();

        // Token sekali guna: buang semua token pengguna ini
        $stmt = $conn->prepare("DELETE FROM tbl_reset_kata_laluan WHERE peranan = ? AND id_pengguna = ?");
        $stmt->bind_param("si", $rekod['peranan'], $rekod['id_pengguna']);
        $stmt->execute();

        header("Location: index.php?reset=ok");
        exit;
    }
}

$judul = 'Reset Kata Laluan';
$subtajuk = 'Tetapkan Kata Laluan Baharu';
include 'includes/auth_top.php';

if (!$rekod): ?>
<div class="w-full space-y-6 text-center">
<p class="text-error text-sm">Pautan ini tidak sah atau sudah tamat tempoh.</p>
<a class="inline-block font-label-bold text-label-bold text-secondary-fixed hover:underline" href="forgot_password.php">Minta pautan baharu</a>
</div>
<?php else: ?>
<form action="" method="post" class="w-full space-y-6" autocomplete="off">
<?= csrf_field() ?>
<input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
<div class="space-y-4">
<div class="relative">
<span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg">lock</span>
<input id="baru" name="kata_laluan_baru" type="password" required minlength="8" class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg py-4 pl-12 pr-12 text-on-surface focus:outline-none focus:border-secondary-fixed focus:ring-1 focus:ring-secondary-fixed transition-all placeholder:text-outline/60" placeholder="Kata laluan baharu (min. 8 aksara)"/>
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
</form>
<?php endif;
include 'includes/auth_bottom.php'; ?>
