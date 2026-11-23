<?php
require '../includes/auth.php';
require '../config/db.php';
require '../includes/csrf.php';
wajib_login('jurulatih');

$id_jl = (int) $_SESSION['id'];
$senarai_umur = ['U8', 'U10', 'U12', 'U15'];


$umur = $_GET['umur'] ?? 'U8';
if (!in_array($umur, $senarai_umur)) $umur = 'U8';


$stmt = $conn->prepare("SELECT id_jadual, tarikh, masa_mula, nama_padang FROM tbl_jadual_latihan
    WHERE id_jurulatih = ? AND kumpulan_umur = ? AND tarikh <= CURDATE() AND status <> 'Cancelled'
    ORDER BY tarikh DESC, masa_mula DESC LIMIT 15");
$stmt->bind_param("is", $id_jl, $umur);
$stmt->execute();
$sesi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$ids_sah = array_column($sesi, 'id_jadual');
$diminta = (int) ($_GET['jadual'] ?? 0);
$sesi_sah = in_array($diminta, $ids_sah);
if ($sesi_sah) {
    $id_jadual = $diminta;
} else {
    $id_jadual = ($_SERVER['REQUEST_METHOD'] === 'POST' || !$sesi) ? 0 : (int) $sesi[0]['id_jadual'];
}
$tarikh_sesi = '';
foreach ($sesi as $x) {
    if ((int) $x['id_jadual'] === $id_jadual) $tarikh_sesi = $x['tarikh'];
}


$stmt = $conn->prepare("SELECT id_pemain, nama, posisi, no_jersi FROM tbl_pemain
    WHERE kumpulan_umur = ? AND status = 'Active' ORDER BY no_jersi, nama");
$stmt->bind_param("s", $umur);
$stmt->execute();
$skuad = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);


$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_semak()) {
        $error = 'Sesi tamat. Sila muat semula halaman dan cuba lagi.';
    } elseif (!$id_jadual) {
        $error = 'Sesi latihan tidak sah.';
    } else {
        $conn->begin_transaction();
        try {
            $del = $conn->prepare("DELETE FROM tbl_kehadiran WHERE id_jadual = ? AND id_pemain = ?");
            $ins = $conn->prepare("INSERT INTO tbl_kehadiran (id_pemain, id_jadual, id_jurulatih, tarikh, status, nota) VALUES (?, ?, ?, ?, ?, ?)");

            foreach ($skuad as $pm) {
                $idp    = (int) $pm['id_pemain'];
                $status = (($_POST['status'][$idp] ?? '') === 'Present') ? 'Present' : 'Absent';
                $nota   = trim($_POST['nota'][$idp] ?? '');
                $nota   = preg_match('/^.{0,255}/su', $nota, $m) ? $m[0] : '';   

                $del->bind_param("ii", $id_jadual, $idp);
                $del->execute();
                $ins->bind_param("iiisss", $idp, $id_jadual, $id_jl, $tarikh_sesi, $status, $nota);
                $ins->execute();
            }
            $conn->commit();
            header("Location: attendance.php?umur=" . urlencode($umur) . "&jadual=" . $id_jadual . "&simpan=ok");
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            $error = 'Gagal menyimpan kehadiran. Sila cuba lagi.';
        }
    }
}
$simpan_ok = (($_GET['simpan'] ?? '') === 'ok');


$sedia = [];
if ($id_jadual) {
    $stmt = $conn->prepare("SELECT id_pemain, status, nota FROM tbl_kehadiran WHERE id_jadual = ?");
    $stmt->bind_param("i", $id_jadual);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
        $sedia[(int) $row['id_pemain']] = $row;
    }
}


$jumlah_skuad = count($skuad);
$bil_hadir = 0;
foreach ($skuad as $pm) {
    $st = $sedia[(int) $pm['id_pemain']]['status'] ?? 'Present';
    if ($st === 'Present') $bil_hadir++;
}
$bil_tidak = $jumlah_skuad - $bil_hadir;
?>

<!DOCTYPE html>

<html class="light" lang="ms"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>MKJFC Coach Portal - Attendance Marking</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "surface-variant": "#e1e3e4",
                    "surface-container-high": "#e7e8e9",
                    "on-tertiary-container": "#aab1c5",
                    "on-error-container": "#93000a",
                    "on-primary-container": "#80bea6",
                    "secondary": "#735c00",
                    "on-background": "#191c1d",
                    "inverse-primary": "#95d3ba",
                    "on-surface": "#191c1d",
                    "surface-container-highest": "#e1e3e4",
                    "primary-container": "#064e3b",
                    "on-secondary": "#ffffff",
                    "background": "#f8f9fa",
                    "primary-fixed": "#b0f0d6",
                    "primary": "#003527",
                    "on-secondary-fixed": "#241a00",
                    "on-primary-fixed-variant": "#0b513d",
                    "surface-container": "#edeeef",
                    "error-container": "#ffdad6",
                    "outline-variant": "#bfc9c3",
                    "inverse-surface": "#2e3132",
                    "secondary-container": "#fed65b",
                    "on-tertiary-fixed": "#141b2b",
                    "on-tertiary-fixed-variant": "#404758",
                    "surface-container-lowest": "#ffffff",
                    "on-error": "#ffffff",
                    "on-tertiary": "#ffffff",
                    "tertiary-fixed": "#dce2f7",
                    "tertiary": "#272e3e",
                    "surface-tint": "#2b6954",
                    "on-primary": "#ffffff",
                    "on-surface-variant": "#404944",
                    "surface-bright": "#f8f9fa",
                    "surface-dim": "#d9dadb",
                    "on-primary-fixed": "#002117",
                    "primary-fixed-dim": "#95d3ba",
                    "inverse-on-surface": "#f0f1f2",
                    "outline": "#707974",
                    "surface": "#f8f9fa",
                    "on-secondary-fixed-variant": "#574500",
                    "surface-container-low": "#f3f4f5",
                    "secondary-fixed-dim": "#e9c349",
                    "on-secondary-container": "#745c00",
                    "tertiary-fixed-dim": "#c0c6db",
                    "secondary-fixed": "#ffe088",
                    "error": "#ba1a1a",
                    "tertiary-container": "#3d4455"
            },
            "borderRadius": {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem"
            },
            "spacing": {
                    "gutter": "24px",
                    "header-height": "72px",
                    "margin-desktop": "40px",
                    "sidebar-width": "280px",
                    "margin-mobile": "16px",
                    "stack-sm": "8px",
                    "stack-md": "16px",
                    "stack-lg": "32px"
            },
            "fontFamily": {
                    "label-md": ["Inter"],
                    "headline-lg": ["Inter"],
                    "display-lg": ["Inter"],
                    "label-sm": ["Inter"],
                    "body-md": ["Inter"],
                    "body-lg": ["Inter"],
                    "headline-md": ["Inter"]
            },
            "fontSize": {
                    "label-md": ["14px", {"lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "500"}],
                    "headline-lg": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                    "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                    "label-sm": ["12px", {"lineHeight": "16px", "fontWeight": "600"}],
                    "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                    "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                    "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "600"}]
            }
          },
        },
      }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            display: inline-block;
            vertical-align: middle;
        }
        ::-webkit-scrollbar {
            width: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: #003527;
            border-radius: 4px;
        }
        .attendance-toggle:checked + label {
            background-color: #003527;
            color: white;
        }
        .absent-toggle:checked + label {
            background-color: #ba1a1a;
            color: white;
        }
    </style>
</head>
<body class="bg-background text-on-surface font-body-md">
<!-- Side Navigation Shell -->
<aside class="fixed left-0 top-0 h-screen w-[280px] bg-primary flex flex-col py-stack-lg z-50">
<div class="px-gutter mb-stack-lg">
<h1 class="font-headline-md text-headline-md font-bold text-white tracking-tight">MKJFC</h1>
<p class="text-white/60 font-label-sm text-label-sm uppercase tracking-widest">COACHING Management</p>
</div>
<nav class="flex-grow">
<ul class="space-y-1">
<li>
<a href="dashboard_coach.php" class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 font-label-md text-label-md hover:bg-primary-container/50 transition-colors duration-200">
<span class="material-symbols-outlined">dashboard</span>
<span>Dashboard</span>
</a>
</li>
<li>
<a href="player_list.php" class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 font-label-md text-label-md hover:bg-primary-container/50 transition-colors duration-200">
<span class="material-symbols-outlined">group</span>
<span>Player List</span>
</a>
</li>
<li>
<a href="attendance.php" class="flex items-center gap-4 py-3 text-secondary-fixed font-bold border-l-4 border-secondary-fixed pl-4 font-label-md text-label-md transition-colors duration-200">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">fact_check</span>
<span>Attendance</span>
</a>
</li>
<li>
<a href="training_plan.php" class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 font-label-md text-label-md hover:bg-primary-container/50 transition-colors duration-200">
<span class="material-symbols-outlined">fitness_center</span>
<span>Training Plan</span>
</a>
</li>
<li>
<a href="player_statistik.php" class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 font-label-md text-label-md hover:bg-primary-container/50 transition-colors duration-200">
<span class="material-symbols-outlined">leaderboard</span>
<span>Player Statistics</span>
</a>
</li>
<li>
<a href="lineup_tactical.php" class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 font-label-md text-label-md hover:bg-primary-container/50 transition-colors duration-200">
<span class="material-symbols-outlined">tactic</span>
<span>Line-up &amp; Tactics</span>
</a>
</li>
</ul>
</nav>
<div class="px-gutter mt-auto pt-6 border-t border-white/10">
<a href="../logout.php" class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 font-label-md text-label-md hover:bg-primary-container/50 transition-colors duration-200">
<span class="material-symbols-outlined">logout</span>
<span>Logout</span>
</a>
</div>
</aside>
<!-- Top Navigation Bar -->
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-header-height bg-surface-container-lowest flex justify-between items-center px-gutter z-40 border-b border-outline-variant">
<div class="flex items-center gap-4"></div>
<div class="flex items-center gap-6">
<div class="flex items-center gap-3 pl-6 border-l border-outline-variant">
<a href="user_profile.php" class="flex items-center gap-2 cursor-pointer hover:opacity-80 transition-opacity">
<div class="text-right">
<p class="font-label-md text-label-md text-on-surface"><?= htmlspecialchars($_SESSION['nama']) ?></p>
<p class="text-[10px] uppercase font-bold text-outline"><?= htmlspecialchars($_SESSION['jawatan'] ?? 'Coach') ?></p>
</div>
<div class="w-10 h-10 rounded-full overflow-hidden border border-outline-variant ml-2">
<img class="w-full h-full object-cover" src="https://ui-avatars.com/api/?background=e5e7eb&color=6b7280&name=<?= urlencode($_SESSION['nama']) ?>">
</div>
</a>
</div>
</div>
</header>

<!-- Main Content Canvas -->
<main class="ml-[280px] mt-header-height p-gutter min-h-[calc(100vh-72px)]">
<!-- Header Section + pilihan skuad & sesi -->
<form method="get" class="mb-stack-lg flex flex-col md:flex-row md:items-end justify-between gap-6">
<div>
<h2 class="font-headline-lg text-headline-lg text-primary">Attendance Marking</h2>
</div>
<div class="flex flex-col md:flex-row gap-4 w-full md:w-auto">
<div class="w-full md:w-48">
<label class="font-label-sm text-label-sm text-outline mb-2 block">Select Squad Category</label>
<div class="relative">
<select name="umur" onchange="this.form.submit()" class="w-full bg-white border border-outline-variant rounded-lg px-4 py-3 text-label-md focus:ring-primary focus:border-primary appearance-none cursor-pointer">
<?php foreach ($senarai_umur as $u): ?>
<option value="<?= $u ?>" <?= $u === $umur ? 'selected' : '' ?>><?= $u ?></option>
<?php endforeach; ?>
</select>
<span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-outline">expand_more</span>
</div>
</div>
<div class="w-full md:w-80">
<label class="font-label-sm text-label-sm text-outline mb-2 block">Training Session</label>
<div class="relative">
<select name="jadual" onchange="this.form.submit()" class="w-full bg-white border border-outline-variant rounded-lg px-4 py-3 text-label-md focus:ring-primary focus:border-primary appearance-none cursor-pointer">
<?php if (!$sesi): ?>
<option value="">Tiada sesi</option>
<?php endif; ?>
<?php foreach ($sesi as $x): ?>
<option value="<?= (int) $x['id_jadual'] ?>" <?= (int) $x['id_jadual'] === $id_jadual ? 'selected' : '' ?>><?= date('d M Y', strtotime($x['tarikh'])) ?>, <?= date('h:i A', strtotime($x['masa_mula'])) ?> • <?= htmlspecialchars($x['nama_padang']) ?></option>
<?php endforeach; ?>
</select>
<span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-outline">expand_more</span>
</div>
</div>
</div>
</form>

<?php if ($error): ?>
<div class="mb-stack-lg bg-error-container text-on-error-container px-6 py-4 rounded-xl"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Attendance Stats Overview (Bento Style) -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-stack-lg">
<div class="bg-white border border-outline-variant p-6 rounded-xl flex items-center gap-4">
<div class="w-12 h-12 bg-primary-fixed flex items-center justify-center rounded-lg text-primary">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">group</span>
</div>
<div>
<p class="text-label-sm text-outline uppercase">Total Squad</p>
<p class="font-headline-md text-headline-md text-primary"><?= $jumlah_skuad ?></p>
</div>
</div>
<div class="bg-white border border-outline-variant p-6 rounded-xl flex items-center gap-4">
<div class="w-12 h-12 bg-green-100 flex items-center justify-center rounded-lg text-green-800">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">check_circle</span>
</div>
<div>
<p class="text-label-sm text-outline uppercase">Present</p>
<p id="cntPresent" class="font-headline-md text-headline-md text-green-800"><?= $bil_hadir ?></p>
</div>
</div>
<div class="bg-white border border-outline-variant p-6 rounded-xl flex items-center gap-4">
<div class="w-12 h-12 bg-red-100 flex items-center justify-center rounded-lg text-red-800">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">cancel</span>
</div>
<div>
<p class="text-label-sm text-outline uppercase">Absent</p>
<p id="cntAbsent" class="font-headline-md text-headline-md text-red-800"><?= $bil_tidak ?></p>
</div>
</div>
</div>

<?php if (!$id_jadual): ?>
<div class="bg-white border border-outline-variant rounded-xl p-10 text-center text-outline">
Tiada sesi latihan <?= htmlspecialchars($umur) ?> untuk anda setakat hari ini. Sesi dijadualkan oleh Pengurusan.
</div>
<?php elseif (!$skuad): ?>
<div class="bg-white border border-outline-variant rounded-xl p-10 text-center text-outline">
Tiada pemain aktif dalam kumpulan <?= htmlspecialchars($umur) ?>.
</div>
<?php else: ?>
<form method="post" action="" id="attForm">
<?= csrf_field() ?>
<!-- Player Attendance Table -->
<div class="bg-white border border-outline-variant rounded-xl overflow-hidden mb-stack-lg">
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead class="bg-surface-container-low text-label-md text-outline uppercase tracking-wider">
<tr>
<th class="px-6 py-4 font-semibold">Player</th>
<th class="px-6 py-4 font-semibold">Position</th>
<th class="px-6 py-4 font-semibold">Attendance</th>
<th class="px-6 py-4 font-semibold">Reason</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container">
<?php foreach ($skuad as $pm):
    $idp = (int) $pm['id_pemain'];
    $st  = $sedia[$idp]['status'] ?? 'Present';
    $nt  = $sedia[$idp]['nota'] ?? ''; ?>
<tr class="hover:bg-primary/5 transition-colors group <?= $st === 'Absent' ? 'bg-red-50/30' : 'bg-green-50/30' ?>">
<td class="px-6 py-4">
<div class="flex items-center gap-3">
<img class="w-10 h-10 rounded-full object-cover" src="https://ui-avatars.com/api/?background=e5e7eb&color=6b7280&name=<?= urlencode($pm['nama']) ?>"/>
<div>
<p class="font-bold text-on-surface"><?= htmlspecialchars($pm['nama']) ?></p>
<p class="text-label-sm text-outline">#<?= $pm['no_jersi'] !== null ? str_pad((int) $pm['no_jersi'], 2, '0', STR_PAD_LEFT) : '-' ?></p>
</div>
</div>
</td>
<td class="px-6 py-4">
<span class="px-2 py-1 bg-surface-variant text-[10px] font-bold rounded uppercase"><?= htmlspecialchars($pm['posisi']) ?></span>
</td>
<td class="px-6 py-4">
<div class="flex bg-surface-container-high p-1 rounded-lg w-fit">
<input class="hidden attendance-toggle" id="p<?= $idp ?>_pres" name="status[<?= $idp ?>]" value="Present" type="radio" <?= $st === 'Present' ? 'checked' : '' ?>/>
<label class="px-4 py-1.5 rounded-md text-label-sm cursor-pointer transition-all hover:bg-white/50" for="p<?= $idp ?>_pres">Present</label>
<input class="hidden absent-toggle" id="p<?= $idp ?>_abs" name="status[<?= $idp ?>]" value="Absent" type="radio" <?= $st === 'Absent' ? 'checked' : '' ?>/>
<label class="px-4 py-1.5 rounded-md text-label-sm cursor-pointer transition-all hover:bg-white/50" for="p<?= $idp ?>_abs">Absent</label>
</div>
</td>
<td class="px-6 py-4">
<input class="w-full bg-transparent border-b border-outline-variant focus:border-primary focus:ring-0 text-body-md transition-all py-1" name="nota[<?= $idp ?>]" value="<?= htmlspecialchars($nt) ?>" maxlength="255" placeholder="Add performance note..." type="text"/>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<!-- Action Footer -->
<div class="flex items-center justify-between bg-white border border-outline-variant p-6 rounded-xl">
<div class="flex items-center gap-2 text-outline">
<span class="material-symbols-outlined text-green-600">info</span>
<span class="text-label-md">Changes will be logged in the club's central database.</span>
</div>
<div class="flex gap-4">
<a href="attendance.php?umur=<?= urlencode($umur) ?>&jadual=<?= $id_jadual ?>" class="px-6 py-3 border border-primary text-primary font-bold rounded-lg hover:bg-primary-container/10 transition-colors">
Discard Changes
</a>
<button type="submit" class="px-8 py-3 bg-primary text-white font-bold rounded-lg hover:opacity-90 active:scale-95 transition-all flex items-center gap-2" id="saveAttendanceBtn">
<span class="material-symbols-outlined">save</span>
Save Attendance Record
</button>
</div>
</div>
</form>
<?php endif; ?>
</main>

<!-- Toast Notification -->
<div class="fixed bottom-10 right-10 translate-y-20 opacity-0 bg-primary text-white px-6 py-4 rounded-xl shadow-2xl flex items-center gap-3 transition-all duration-500 z-[100]" id="toast">
<span class="material-symbols-outlined text-secondary-fixed">check_circle</span>
<div>
<p class="font-bold">Attendance Saved</p>
<p class="text-xs opacity-80">Rekod kehadiran <?= htmlspecialchars($umur) ?> telah disimpan.</p>
</div>
</div>
<script>
        const toast = document.getElementById('toast');
        <?php if ($simpan_ok): ?>
        toast.classList.remove('translate-y-20', 'opacity-0');
        setTimeout(() => toast.classList.add('translate-y-20', 'opacity-0'), 4000);
        <?php endif; ?>

        // Kemas kini kiraan Present/Absent dan warna baris setiap kali pilihan berubah
        function kiraKehadiran() {
            const hadir = document.querySelectorAll('input.attendance-toggle:checked').length;
            const tidak = document.querySelectorAll('input.absent-toggle:checked').length;
            document.getElementById('cntPresent').textContent = hadir;
            document.getElementById('cntAbsent').textContent = tidak;
        }
        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', (e) => {
                const row = e.target.closest('tr');
                if (e.target.classList.contains('absent-toggle')) {
                    row.classList.add('bg-red-50/30');
                    row.classList.remove('bg-green-50/30');
                } else {
                    row.classList.add('bg-green-50/30');
                    row.classList.remove('bg-red-50/30');
                }
                kiraKehadiran();
            });
        });

        // Animasi butang semasa menyimpan
        const attForm = document.getElementById('attForm');
        if (attForm) {
            attForm.addEventListener('submit', () => {
                document.getElementById('saveAttendanceBtn').innerHTML = '<span class="material-symbols-outlined animate-spin">sync</span> Saving...';
            });
        }
    </script>
</body></html>