<?php
session_start();
require 'config/db.php';
require 'config/app.php';
require 'includes/csrf.php';
require 'includes/mail.php';
require 'includes/reset_table.php';
pastikan_jadual_reset($conn);

$mesej = '';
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
            $peranan = 'pengurusan'; $idPengguna = $row['id_pengurusan'];
        } else {
            $stmt = $conn->prepare("SELECT id_jurulatih FROM tbl_jurulatih WHERE email = ? AND status = 'Active'");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            if ($row = $stmt->get_result()->fetch_assoc()) {
                $peranan = 'jurulatih'; $idPengguna = $row['id_jurulatih'];
            }
        }

        if ($peranan !== null) {
            // Had kadar: jangan jana token baru kalau yang lama dibuat kurang 60 saat lalu
            $stmt = $conn->prepare("SELECT 1 FROM tbl_reset_kata_laluan WHERE peranan = ? AND id_pengguna = ? AND dicipta > (NOW() - INTERVAL 60 SECOND)");
            $stmt->bind_param("si", $peranan, $idPengguna);
            $stmt->execute();
            $terlalu_cepat = (bool) $stmt->get_result()->fetch_assoc();

            if (!$terlalu_cepat) {
                // Buang token lama pengguna ini
                $stmt = $conn->prepare("DELETE FROM tbl_reset_kata_laluan WHERE peranan = ? AND id_pengguna = ?");
                $stmt->bind_param("si", $peranan, $idPengguna);
                $stmt->execute();

                // Token rawak. Yang disimpan dalam DB hanya hash dia.
                $token = bin2hex(random_bytes(32));
                $hash  = hash('sha256', $token);
                $minit = RESET_MINIT;

                $stmt = $conn->prepare("INSERT INTO tbl_reset_kata_laluan (peranan, id_pengguna, token_hash, tamat_tempoh) VALUES (?, ?, ?, NOW() + INTERVAL $minit MINUTE)");
                $stmt->bind_param("sis", $peranan, $idPengguna, $hash);
                $stmt->execute();

                $pautan = BASE_URL . '/reset_password.php?token=' . $token;
                hantar_emel(
                    $email,
                    'Reset Kata Laluan MKJ FC',
                    "Kami menerima permintaan untuk menetapkan semula kata laluan anda.\n"
                    . "Klik pautan ini (sah $minit minit):\n$pautan\n\n"
                    . "Jika bukan anda yang membuat permintaan ini, abaikan emel ini."
                );
            }
        }

        // Mesej SAMA sama ada emel wujud atau tidak, supaya orang tak boleh meneka akaun
        $mesej = 'Jika emel itu berdaftar, pautan untuk menetapkan semula kata laluan telah dihantar.';
    }
}

$judul = 'Lupa Kata Laluan';
$subtajuk = 'Lupa Kata Laluan';
include 'includes/auth_top.php';
?>
<form action="" method="post" class="w-full space-y-6" autocomplete="off">
<?= csrf_field() ?>
<p class="text-sm text-on-surface-variant text-center">Masukkan emel akaun anda. Kami akan hantar pautan untuk menetapkan kata laluan baharu.</p>
<div class="relative">
<span class="absolute left-4 top-1/2 -translate-y-1/2 material-symbols-outlined text-outline text-lg">mail</span>
<input name="email" type="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" class="w-full bg-surface-container-lowest border border-outline-variant rounded-lg py-4 pl-12 pr-4 text-on-surface focus:outline-none focus:border-secondary-fixed focus:ring-1 focus:ring-secondary-fixed transition-all placeholder:text-outline/60" placeholder="Emel anda"/>
</div>

<?php if ($error): ?>
<p class="text-error text-sm text-center"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<?php if ($mesej): ?>
<p class="text-primary text-sm text-center"><?= htmlspecialchars($mesej) ?></p>
<?php endif; ?>

<button class="w-full bg-secondary-fixed text-on-secondary-fixed font-label-bold text-label-bold py-4 rounded-lg shadow-lg hover:bg-secondary-fixed-dim active:scale-[0.98] transition-all flex items-center justify-center gap-2" type="submit">
HANTAR PAUTAN
<span class="material-symbols-outlined text-lg">send</span>
</button>
<p class="text-center"><a class="font-label-sm text-label-sm text-secondary-fixed-dim hover:text-secondary-fixed" href="index.php">&larr; Kembali ke Log Masuk</a></p>
</form>
<?php include 'includes/auth_bottom.php'; ?>
