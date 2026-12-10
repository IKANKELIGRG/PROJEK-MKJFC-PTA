<?php
session_start();
require 'config/db.php';
require 'includes/csrf.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!csrf_semak()) {
        $error = 'Sesi tamat. Sila cuba lagi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Sila masukkan alamat emel yang sah.';
    } else {
        // Cari akaun: Pengurusan dulu, kemudian Jurulatih (mesti Active)
        $peranan = null; $idPengguna = null;

        $stmt = $conn->prepare("SELECT id_pengurusan FROM tbl_pengurusan WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($row = $stmt->get_result()->fetch_assoc()) {
            $peranan = 'pengurusan'; $idPengguna = (int) $row['id_pengurusan'];
        } else {
            $stmt = $conn->prepare("SELECT id_jurulatih FROM tbl_jurulatih WHERE email = ? AND status = 'Active'");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            if ($row = $stmt->get_result()->fetch_assoc()) {
                $peranan = 'jurulatih'; $idPengguna = (int) $row['id_jurulatih'];
            }
        }

        if ($peranan !== null) {
            // Emel dijumpai: simpan dalam session, terus ke borang kata laluan baharu
            session_regenerate_id(true);
            $_SESSION['reset_emel']    = $email;
            $_SESSION['reset_peranan'] = $peranan;
            $_SESSION['reset_id']      = $idPengguna;
            $_SESSION['reset_masa']    = time();
            header("Location: reset_password.php");
            exit;
        }
        $error = 'Emel tidak dijumpai dalam sistem.';
    }
}

$judul = 'Lupa Kata Laluan';
$subtajuk = 'Lupa Kata Laluan';
include 'includes/auth_top.php';
?>
<form action="" method="post" class="w-full space-y-6" autocomplete="off">
<?= csrf_field() ?>
<p class="text-sm text-on-surface-variant text-center">Masukkan emel akaun anda untuk menetapkan kata laluan baharu.</p>
<div class="relative">
<span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg">mail</span>
<input name="email" type="email" required autofocus value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg py-4 pl-12 pr-4 text-on-surface focus:outline-none focus:border-secondary-fixed focus:ring-1 focus:ring-secondary-fixed transition-all placeholder:text-outline/60" placeholder="Emel anda"/>
</div>

<?php if ($error): ?>
<p class="text-error text-sm text-center"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>

<button class="w-full bg-secondary-fixed text-on-secondary-fixed font-label-bold text-label-bold py-4 rounded-lg shadow-lg hover:bg-secondary-fixed-dim active:scale-[0.98] transition-all flex items-center justify-center gap-2" type="submit">
SETERUSNYA
<span class="material-symbols-outlined text-lg">arrow_forward</span>
</button>
<p class="text-center"><a class="font-label-sm text-label-sm text-secondary-fixed-dim hover:text-secondary-fixed" href="index.php">&larr; Kembali ke Log Masuk</a></p>
</form>
<?php include 'includes/auth_bottom.php'; ?>
