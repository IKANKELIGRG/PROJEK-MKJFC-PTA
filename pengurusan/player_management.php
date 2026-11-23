<?php
require '../includes/auth.php';
require '../config/db.php';
require '../includes/csrf.php';
wajib_login('pengurusan');

$mesej = '';
$ralat = '';
$kumpulan_dibenarkan = ['U8', 'U10', 'U12', 'U15'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_semak()) {
        $ralat = 'Sesi tamat. Sila muat semula halaman.';
    } else {
        $aksi = $_POST['aksi'] ?? 'tambah';
        if ($aksi === 'padam_kekal') {
            $id_padam = (int) ($_POST['id_pemain'] ?? 0);
            $berjaya_padam = false;
            if ($id_padam > 0) {
                $conn->begin_transaction();
                try {
                    // Bersihkan semua rekod yang merujuk pemain sebelum memadam profilnya.
                    foreach (['tbl_kehadiran', 'tbl_statistik', 'tbl_lineup'] as $jadual_berkait) {
                        $stmt = $conn->prepare("DELETE FROM {$jadual_berkait} WHERE id_pemain = ?");
                        $stmt->bind_param('i', $id_padam);
                        $stmt->execute();
                    }
                    $stmt = $conn->prepare('DELETE FROM tbl_pemain WHERE id_pemain = ?');
                    $stmt->bind_param('i', $id_padam);
                    $stmt->execute();
                    $berjaya_padam = $stmt->affected_rows === 1;
                    if ($berjaya_padam) $conn->commit();
                    else $conn->rollback();
                } catch (Throwable $e) {
                    $conn->rollback();
                }
            }
            header('Location: player_management.php?mesej=' . ($berjaya_padam ? 'padam_kekal' : 'gagal'));
            exit;
        }
        if ($aksi === 'edit' && (int) ($_POST['id_pemain'] ?? 0) < 1) {
            $ralat = 'Rekod pemain tidak sah untuk dikemas kini.';
        }
        $nama = trim($_POST['nama'] ?? '');
        $no_ic = trim($_POST['no_ic'] ?? '');
        $tarikh_lahir = trim($_POST['tarikh_lahir'] ?? '');
        $umur_baru = $_POST['kumpulan_umur'] ?? '';
        $posisi = trim($_POST['posisi'] ?? '');
        $no_jersi = trim($_POST['no_jersi'] ?? '');
        $penjaga = trim($_POST['nama_penjaga'] ?? '');
        $telefon = trim($_POST['no_telefon_penjaga'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $nota = trim($_POST['nota_perubatan'] ?? '');
        $dob = $tarikh_lahir === '' ? null : DateTime::createFromFormat('Y-m-d', $tarikh_lahir);
        if ($ralat !== '') {
            // Kekalkan mesej ralat pengesahan ID pemain.
        } elseif ($nama === '' || !in_array($umur_baru, $kumpulan_dibenarkan, true) || ($tarikh_lahir !== '' && (!$dob || $dob->format('Y-m-d') !== $tarikh_lahir)) || ($no_jersi !== '' && ((int)$no_jersi < 1 || (int)$no_jersi > 99))) {
            $ralat = 'Sila semak nama, tarikh lahir, kumpulan umur dan nombor jersi.';
        } else {
            $id_pengurusan = (int) $_SESSION['id'];
            $tarikh_db = $tarikh_lahir === '' ? null : $tarikh_lahir;
            $jersi_db = $no_jersi === '' ? null : (int) $no_jersi;
            if ($aksi === 'edit') {
                $id_kemaskini = (int) ($_POST['id_pemain'] ?? 0);
                $stmt = $conn->prepare("UPDATE tbl_pemain SET nama=?, no_ic=NULLIF(?, ''), tarikh_lahir=?, kumpulan_umur=?, posisi=NULLIF(?, ''), no_jersi=?, nama_penjaga=NULLIF(?, ''), no_telefon_penjaga=NULLIF(?, ''), alamat=NULLIF(?, ''), nota_perubatan=NULLIF(?, '') WHERE id_pemain=?");
                $stmt->bind_param('sssssissssi', $nama, $no_ic, $tarikh_db, $umur_baru, $posisi, $jersi_db, $penjaga, $telefon, $alamat, $nota, $id_kemaskini);
                if ($stmt->execute()) { header('Location: player_management.php?umur=' . urlencode($umur_baru) . '&mesej=kemaskini'); exit; }
                $ralat = 'Maklumat pemain tidak berjaya dikemas kini.';
            } elseif ($aksi === 'tambah') {
                $stmt = $conn->prepare("INSERT INTO tbl_pemain (id_pengurusan, nama, no_ic, tarikh_lahir, kumpulan_umur, posisi, no_jersi, nama_penjaga, no_telefon_penjaga, alamat, nota_perubatan, status, tarikh_daftar) VALUES (?, ?, NULLIF(?, ''), ?, ?, NULLIF(?, ''), ?, NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), NULLIF(?, ''), 'Active', CURDATE())");
                $stmt->bind_param('isssssissss', $id_pengurusan, $nama, $no_ic, $tarikh_db, $umur_baru, $posisi, $jersi_db, $penjaga, $telefon, $alamat, $nota);
                if ($stmt->execute()) { header('Location: player_management.php?umur=' . urlencode($umur_baru) . '&mesej=tambah'); exit; }
                $ralat = 'Pendaftaran pemain tidak berjaya. Sila semak nombor IC dan cuba lagi.';
            } else {
                $ralat = 'Tindakan pemain tidak sah.';
            }
        }
    }
}
$mesej = ['tambah'=>'Pemain berjaya didaftarkan.','kemaskini'=>'Maklumat pemain berjaya dikemas kini.','padam_kekal'=>'Pemain dan semua rekod berkaitan telah dipadam secara kekal.','gagal'=>'Pemain tidak berjaya dipadam.'][$_GET['mesej'] ?? ''] ?? '';

function inisial($nama) {   // 'Adam Mikail' menjadi 'AM'
    preg_match_all('/(?<=^|\s)\p{L}/u', $nama, $m);
    return strtoupper(implode('', array_slice($m[0], 0, 2)));
}

$umur = $_GET['umur'] ?? 'All';
$senarai_umur = ['U8', 'U10', 'U12', 'U15'];

if (in_array($umur, $senarai_umur, true)) {
    $stmt = $conn->prepare("SELECT * FROM tbl_pemain WHERE kumpulan_umur = ? ORDER BY nama");
    $stmt->bind_param('s', $umur);
} else {
    $umur = 'All';
    $stmt = $conn->prepare("SELECT * FROM tbl_pemain ORDER BY nama");
}
$stmt->execute();
$pemain = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Kad statistik dikira daripada senarai yang sama
$jumlah        = count($pemain);
$bil_aktif     = count(array_filter($pemain, fn($p) => $p['status'] === 'Active'));
$peratus_aktif = $jumlah ? (int) round(100 * $bil_aktif / $jumlah) : 0;

// Warna status: [warna teks, warna titik]
$kelas_status = [
    'Active'    => ['text-green-600', 'bg-green-500'],
    'Injured'   => ['text-red-600',   'bg-red-500'],
    'Suspended' => ['text-secondary', 'bg-secondary'],
    'Inactive'  => ['text-outline',   'bg-outline'],
];

// Warna lencana umur: satu rentetan kelas penuh
$kelas_umur = [
    'U8'  => 'bg-tertiary-fixed text-on-tertiary-fixed',
    'U10' => 'bg-primary-fixed text-on-primary-fixed',
    'U12' => 'bg-secondary-fixed text-on-secondary-fixed',
    'U15' => 'bg-surface-container-highest text-on-surface-variant',
];

// Kelas butang penapis
$kelas_tapis_biasa = 'bg-surface border border-outline-variant px-4 py-2 rounded-lg text-label-md hover:bg-surface-container-low transition-colors';
$kelas_tapis_aktif = 'bg-primary text-on-primary border border-primary px-4 py-2 rounded-lg text-label-md font-bold';
?>

<!DOCTYPE html><html class="light" lang="ms"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>MKJFC | Player Management</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "on-secondary-fixed": "#241a00",
                    "tertiary": "#272e3e",
                    "tertiary-fixed": "#dce2f7",
                    "surface-container-low": "#f3f4f5",
                    "on-tertiary-fixed": "#141b2b",
                    "on-background": "#191c1d",
                    "on-secondary": "#ffffff",
                    "surface-container-lowest": "#ffffff",
                    "on-secondary-container": "#745c00",
                    "secondary-container": "#fed65b",
                    "surface-dim": "#d9dadb",
                    "inverse-on-surface": "#f0f1f2",
                    "on-primary-container": "#80bea6",
                    "surface": "#f8f9fa",
                    "error-container": "#ffdad6",
                    "outline": "#707974",
                    "surface-container": "#edeeef",
                    "on-primary-fixed": "#002117",
                    "on-error-container": "#93000a",
                    "on-tertiary-container": "#aab1c5",
                    "on-primary-fixed-variant": "#0b513d",
                    "outline-variant": "#bfc9c3",
                    "secondary": "#735c00",
                    "inverse-surface": "#2e3132",
                    "error": "#ba1a1a",
                    "primary-fixed": "#b0f0d6",
                    "inverse-primary": "#95d3ba",
                    "primary-container": "#064e3b",
                    "on-error": "#ffffff",
                    "on-tertiary": "#ffffff",
                    "surface-tint": "#2b6954",
                    "primary": "#003527",
                    "surface-container-high": "#e7e8e9",
                    "tertiary-container": "#3d4455",
                    "primary-fixed-dim": "#95d3ba",
                    "secondary-fixed": "#ffe088",
                    "on-primary": "#ffffff",
                    "secondary-fixed-dim": "#e9c349",
                    "on-surface": "#191c1d",
                    "on-tertiary-fixed-variant": "#404758",
                    "surface-variant": "#e1e3e4",
                    "tertiary-fixed-dim": "#c0c6db",
                    "surface-bright": "#f8f9fa",
                    "on-secondary-fixed-variant": "#574500",
                    "background": "#f8f9fa",
                    "surface-container-highest": "#e1e3e4",
                    "on-surface-variant": "#404944"
            },
            "borderRadius": {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem"
            },
            "spacing": {
                    "margin-desktop": "40px",
                    "stack-lg": "32px",
                    "stack-sm": "8px",
                    "sidebar-width": "280px",
                    "header-height": "72px",
                    "stack-md": "16px",
                    "margin-mobile": "16px",
                    "gutter": "24px"
            },
            "fontFamily": {
                    "headline-md": ["Inter"],
                    "headline-lg": ["Inter"],
                    "label-md": ["Inter"],
                    "display-lg": ["Inter"],
                    "body-lg": ["Inter"],
                    "body-md": ["Inter"],
                    "label-sm": ["Inter"]
            },
            "fontSize": {
                    "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "600"}],
                    "headline-lg": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                    "label-md": ["14px", {"lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "500"}],
                    "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                    "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                    "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                    "label-sm": ["12px", {"lineHeight": "16px", "fontWeight": "600"}]
            }
          },
        },
      }
    </script>
<style>
        body { font-family: 'Inter', sans-serif; }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .modal-overlay {
            background-color: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(4px);
        }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #003527 !important;
            box-shadow: 0 0 0 1px #003527;
        }
    </style>
</head>
<body class="bg-background text-on-background">
<!-- SideNavBar -->
<?php require __DIR__ . '/_sidebar.php'; ?>
<!-- Main Content Wrapper -->
<div class="ml-[280px] min-h-screen flex flex-col">
<!-- TopNavBar -->
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-[72px] bg-surface border-b border-outline-variant flex justify-between items-center px-margin-desktop z-40">
<div class="flex items-center gap-4"></div>
<div class="flex items-center gap-6">
<div class="flex items-center gap-3 pl-6 border-l border-outline-variant">
<a href="user_profile.php" class="flex items-center gap-3 cursor-pointer hover:opacity-80 transition-opacity">
<div class="text-right">
<p class="text-label-md font-bold text-on-surface"><?= htmlspecialchars($_SESSION['nama']) ?></p>
<p class="text-label-sm text-on-surface-variant opacity-70"><?= htmlspecialchars($_SESSION['jawatan'] ?? 'Club Administrator') ?></p>
</div>
<div class="w-10 h-10 rounded-full bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed font-bold border border-outline-variant">
<?= htmlspecialchars(strtoupper(substr($_SESSION['nama'], 0, 1))) ?>
</div>
</a>
</div>
</div>
</header>
<!-- Page Canvas -->
<main class="mt-[72px] p-margin-desktop bg-background flex-grow">
<!-- Top Action Bar -->
<div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-stack-lg">
<div class="flex gap-2">
<div class="flex items-center gap-2">
<a href="player_management.php" class="<?= $umur === 'All' ? $kelas_tapis_aktif : $kelas_tapis_biasa ?>">All</a>
<?php foreach ($senarai_umur as $u): ?>
<a href="player_management.php?umur=<?= urlencode($u) ?>" class="<?= $u === $umur ? $kelas_tapis_aktif : $kelas_tapis_biasa ?>"><?= htmlspecialchars($u) ?></a>
<?php endforeach; ?>
</div>
<button class="bg-surface border border-outline-variant px-4 py-2 rounded-lg text-label-md flex items-center gap-2 hover:bg-surface-container-low transition-colors">
<span class="material-symbols-outlined text-[20px]" data-icon="download">download</span>
Export CSV
</button>
</div>
<button class="bg-primary text-on-primary px-6 py-2.5 rounded-lg text-label-md font-bold flex items-center gap-2 hover:bg-primary-container transition-all" onclick="bukaDaftarPemain()">
<span class="material-symbols-outlined" data-icon="person_add">person_add</span>
Register New Player
</button>
</div>
<!-- Bento Stats Grid (Micro-Dashboard) -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-stack-lg">
<div class="bg-surface border border-outline-variant p-6 rounded-xl">
<p class="text-label-sm text-on-surface-variant mb-1">Total Registered</p>
<h3 class="text-headline-md text-primary"><?= $jumlah ?></h3>
</div>
<div class="bg-surface border border-outline-variant p-6 rounded-xl">
<p class="text-label-sm text-on-surface-variant mb-1">Active Players</p>
<h3 class="text-headline-md text-primary"><?= $bil_aktif ?></h3>
<div class="mt-2 w-full bg-surface-container-low h-1 rounded-full overflow-hidden">
<div class="bg-primary h-full" style="width: <?= $peratus_aktif ?>%"></div>
</div>
</div>
</div>
<!-- Main Data Table Container -->
<div class="bg-surface border border-outline-variant rounded-xl overflow-hidden">
<?php if ($mesej || $ralat): ?><p class="px-6 py-3 <?= $ralat ? 'text-error' : 'text-primary' ?>"><?= htmlspecialchars($ralat ?: $mesej) ?></p><?php endif; ?>
<div class="px-6 py-4 border-b border-outline-variant flex justify-between items-center bg-surface-container-lowest">
<h3 class="text-label-md font-bold text-primary uppercase tracking-wider">Player Roster</h3>
<div class="text-label-sm text-on-surface-variant">Showing <?= $jumlah ?> players<?= $umur !== 'All' ? ' (' . htmlspecialchars($umur) . ')' : '' ?></div>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead class="bg-surface-container-low text-label-sm text-on-surface-variant">
<tr>
<th class="px-6 py-4 font-semibold uppercase tracking-tight">Player ID</th>
<th class="px-6 py-4 font-semibold uppercase tracking-tight">Name</th>
<th class="px-6 py-4 font-semibold uppercase tracking-tight">Age Group</th>
<th class="px-6 py-4 font-semibold uppercase tracking-tight">Position</th>
<th class="px-6 py-4 font-semibold uppercase tracking-tight">Contact Number</th>
<th class="px-6 py-4 font-semibold uppercase tracking-tight">Status</th>
<th class="px-6 py-4 font-semibold uppercase tracking-tight text-right">Actions</th>
</tr>
</thead>
<tbody class="divide-y divide-outline-variant/30">

<?php if (!$pemain): ?>
<tr><td colspan="7" class="px-6 py-8 text-center text-outline">Tiada pemain dijumpai.</td></tr>
<?php endif; ?>

<?php foreach ($pemain as $p): ?>
<tr class="hover:bg-primary-fixed/5 transition-colors group">
<td class="px-6 py-4 text-label-md text-on-surface-variant font-mono">#MK-<?= str_pad($p['id_pemain'], 4, '0', STR_PAD_LEFT) ?></td>
<td class="px-6 py-4">
<div class="flex items-center gap-3">
<div class="w-8 h-8 rounded-full bg-primary-container/20 flex items-center justify-center text-primary font-bold text-xs"><?= htmlspecialchars(inisial($p['nama'])) ?></div>
<div>
<p class="text-body-md font-semibold text-on-surface"><?= htmlspecialchars($p['nama']) ?></p>
<p class="text-[11px] text-on-surface-variant">Joined <?= $p['tarikh_daftar'] ? date('M Y', strtotime($p['tarikh_daftar'])) : '-' ?></p>
</div>
</div>
</td>
<td class="px-6 py-4">
<span class="px-2.5 py-0.5 rounded-full <?= $kelas_umur[$p['kumpulan_umur']] ?? 'bg-surface-container text-on-surface-variant' ?> text-[11px] font-bold"><?= htmlspecialchars($p['kumpulan_umur']) ?></span>
</td>
<td class="px-6 py-4 text-label-md"><?= htmlspecialchars($p['posisi'] ?? '-') ?></td>
<td class="px-6 py-4 text-label-md"><?= htmlspecialchars($p['no_telefon_penjaga'] ?? '-') ?></td>
<td class="px-6 py-4">
<?php $ks = $kelas_status[$p['status']] ?? ['text-outline', 'bg-outline']; ?>
<span class="flex items-center gap-1.5 <?= $ks[0] ?> font-bold text-xs">
<span class="w-2 h-2 rounded-full <?= $ks[1] ?>"></span>
<?= htmlspecialchars($p['status']) ?>
</span>
</td>
<td class="px-6 py-4 text-right">
<div class="flex justify-end gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
<button type="button" onclick='bukaEditPemain(<?= htmlspecialchars(json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, "UTF-8") ?>)' class="p-1.5 rounded-lg hover:bg-surface-container-high text-on-surface-variant" title="Edit pemain"><span class="material-symbols-outlined text-[20px]" data-icon="edit">edit</span></button>
<form method="post" class="inline" onsubmit="return confirm('PADAM KEKAL pemain ini? Profil, rekod attendance, statistik dan lineup tidak boleh dipulihkan.')"><?= csrf_field() ?><input type="hidden" name="aksi" value="padam_kekal"><input type="hidden" name="id_pemain" value="<?= (int)$p['id_pemain'] ?>"><button type="submit" class="p-1.5 rounded-lg hover:bg-error-container text-error" title="Padam pemain dan semua rekod berkaitan secara kekal"><span class="material-symbols-outlined text-[20px]">delete_forever</span></button></form>
</div>
</td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>
</div>
</main>
</div>

<!-- Registration Modal -->
<div class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4 modal-overlay overflow-y-auto" id="registerModal">
<div class="bg-surface w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden transform transition-all my-8">
<div class="bg-primary p-6 text-on-primary flex justify-between items-center">
<div>
<h2 id="registerPlayerTitle" class="text-headline-md font-headline-md">Register New Player</h2>
<p class="text-label-sm opacity-80">Season 2024/2025 Membership</p>
</div>
<button class="material-symbols-outlined hover:bg-white/10 p-2 rounded-full" data-icon="close" onclick="document.getElementById('registerModal').classList.add('hidden')">close</button>
</div>
<form id="registerPlayerForm" method="post" class="p-8 space-y-8 max-h-[768px] overflow-y-auto">
<?= csrf_field() ?>
<input type="hidden" name="aksi" id="aksiPemain" value="tambah"><input type="hidden" name="id_pemain" id="idPemainEdit" value="">
<!-- Personal Info Section -->
<section>
<h3 class="text-label-md font-bold text-primary uppercase tracking-widest mb-6 flex items-center gap-2">
<span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                        Player Particulars
                    </h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<div class="space-y-1.5">
<label class="text-label-sm text-on-surface-variant">Full Name</label>
<input name="nama" required maxlength="100" class="w-full border-outline-variant rounded-lg bg-surface px-4 py-2.5 text-body-md transition-all" placeholder="Nama pemain" type="text">
</div>
<div class="space-y-1.5">
<label class="text-label-sm text-on-surface-variant">IC / Birth Cert Number</label>
<input name="no_ic" maxlength="20" class="w-full border-outline-variant rounded-lg bg-surface px-4 py-2.5 text-body-md transition-all" placeholder="YYMMDD-XX-XXXX" type="text">
</div>
<div class="space-y-1.5">
<label class="text-label-sm text-on-surface-variant">Date of Birth</label>
<input name="tarikh_lahir" class="w-full border-outline-variant rounded-lg bg-surface px-4 py-2.5 text-body-md transition-all" type="date">
</div>
<div class="space-y-1.5">
<label class="text-label-sm text-on-surface-variant">Age Group</label>
<select name="kumpulan_umur" required class="w-full border-outline-variant rounded-lg bg-surface px-4 py-2.5 text-body-md transition-all">
<?php foreach ($kumpulan_dibenarkan as $u): ?><option value="<?= $u ?>" <?= $umur===$u?'selected':'' ?>><?= $u ?> (Bawah <?= substr($u,1) ?>)</option><?php endforeach; ?>
</select>
</div>
<div class="space-y-1.5">
<label class="text-label-sm text-on-surface-variant">Preferred Position</label>
<select name="posisi" class="w-full border-outline-variant rounded-lg bg-surface px-4 py-2.5 text-body-md transition-all">
<option value="">Pilih posisi</option><option>Goalkeeper</option><option>Defender</option><option>Midfielder</option><option>Left Winger</option><option>Right Winger</option><option>Striker</option>
</select>
</div>
<div class="space-y-1.5">
<label class="text-label-sm text-on-surface-variant">Jersey Number</label>
<input name="no_jersi" min="1" max="99" class="w-full border-outline-variant rounded-lg bg-surface px-4 py-2.5 text-body-md transition-all" placeholder="1-99" type="number">
</div>
</div>
</section>
<!-- Parent Info Section -->
<section>
<h3 class="text-label-md font-bold text-primary uppercase tracking-widest mb-6 flex items-center gap-2">
<span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                        Guardian Details
                    </h3>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<div class="space-y-1.5">
<label class="text-label-sm text-on-surface-variant">Parent/Guardian Name</label>
<input name="nama_penjaga" maxlength="100" class="w-full border-outline-variant rounded-lg bg-surface px-4 py-2.5 text-body-md transition-all" placeholder="Nama penuh penjaga" type="text">
</div>
<div class="space-y-1.5">
<label class="text-label-sm text-on-surface-variant">Phone Number</label>
<input name="no_telefon_penjaga" maxlength="20" class="w-full border-outline-variant rounded-lg bg-surface px-4 py-2.5 text-body-md transition-all" placeholder="01X-XXX XXXX" type="tel">
</div>
<div class="md:col-span-2 space-y-1.5">
<label class="text-label-sm text-on-surface-variant">Residential Address</label>
<textarea name="alamat" maxlength="255" class="w-full border-outline-variant rounded-lg bg-surface px-4 py-2.5 text-body-md transition-all" placeholder="Alamat penuh" rows="3"></textarea>
</div>
</div>
</section>
<!-- Medical Info Section -->
<section>
<h3 class="text-label-md font-bold text-primary uppercase tracking-widest mb-6 flex items-center gap-2">
<span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                        Medical Notes
                    </h3>
<div class="space-y-1.5">
<label class="text-label-sm text-on-surface-variant">Allergies / Chronic Conditions / Injuries</label>
<textarea name="nota_perubatan" class="w-full border-outline-variant rounded-lg bg-surface px-4 py-2.5 text-body-md transition-all" placeholder="Alahan, keadaan kronik atau kecederaan" rows="3"></textarea>
</div>
</section>
</form>
<div class="bg-surface-container-low p-6 flex justify-end gap-3 border-t border-outline-variant">
<button class="px-6 py-2.5 text-label-md font-semibold text-on-surface-variant hover:bg-surface-variant rounded-lg transition-colors" onclick="document.getElementById('registerModal').classList.add('hidden')">Cancel</button>
<button id="playerSubmitButton" form="registerPlayerForm" type="submit" class="bg-primary text-on-primary px-10 py-2.5 rounded-lg text-label-md font-bold shadow-md hover:bg-primary-container hover:shadow-lg transition-all">Daftar Pemain</button>
</div>
</div>
</div>
<!-- Micro-interaction Scripts -->
<script>
        // Modal click-outside to close
        window.onclick = function(event) {
            const modal = document.getElementById('registerModal');
            if (event.target == modal) {
                modal.classList.add('hidden');
            }
        }

        // Escape key to close modal
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.getElementById('registerModal').classList.add('hidden');
            }
        });

        function bukaDaftarPemain() {
            const form = document.getElementById('registerPlayerForm');
            form.reset();
            document.getElementById('aksiPemain').value = 'tambah';
            document.getElementById('idPemainEdit').value = '';
            document.getElementById('registerPlayerTitle').textContent = 'Daftar Pemain Baharu';
            document.getElementById('playerSubmitButton').textContent = 'Daftar Pemain';
            document.getElementById('registerModal').classList.remove('hidden');
        }
        function bukaEditPemain(pemain) {
            const form = document.getElementById('registerPlayerForm');
            form.elements.nama.value = pemain.nama || '';
            form.elements.no_ic.value = pemain.no_ic || '';
            form.elements.tarikh_lahir.value = pemain.tarikh_lahir || '';
            form.elements.kumpulan_umur.value = pemain.kumpulan_umur || 'U8';
            form.elements.posisi.value = pemain.posisi || '';
            form.elements.no_jersi.value = pemain.no_jersi || '';
            form.elements.nama_penjaga.value = pemain.nama_penjaga || '';
            form.elements.no_telefon_penjaga.value = pemain.no_telefon_penjaga || '';
            form.elements.alamat.value = pemain.alamat || '';
            form.elements.nota_perubatan.value = pemain.nota_perubatan || '';
            document.getElementById('aksiPemain').value = 'edit';
            document.getElementById('idPemainEdit').value = pemain.id_pemain;
            document.getElementById('registerPlayerTitle').textContent = 'Kemaskini Maklumat Pemain';
            document.getElementById('playerSubmitButton').textContent = 'Simpan Perubahan';
            document.getElementById('registerModal').classList.remove('hidden');
        }
    </script>




</body></html>
