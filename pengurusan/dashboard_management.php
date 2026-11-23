<?php
require '../includes/auth.php';
require '../config/db.php';
wajib_login('pengurusan');

date_default_timezone_set('Asia/Kuala_Lumpur');   // supaya date() sepadan dengan CURDATE() dalam MySQL

// ---- 1. Enam kad ringkasan ----
$bulan_ini = "tarikh >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
              AND tarikh < DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 1 MONTH";

$jumlah_pemain    = (int) $conn->query("SELECT COUNT(*) FROM tbl_pemain")->fetch_row()[0];
$pemain_baru      = (int) $conn->query("SELECT COUNT(*) FROM tbl_pemain WHERE tarikh_daftar >= CURDATE() - INTERVAL 7 DAY")->fetch_row()[0];
$jumlah_jurulatih = (int) $conn->query("SELECT COUNT(*) FROM tbl_jurulatih WHERE status = 'Active'")->fetch_row()[0];

$kh = $conn->query("SELECT COUNT(*) AS jumlah, SUM(status = 'Present') AS hadir FROM tbl_kehadiran WHERE $bulan_ini")->fetch_assoc();
$peratus_hadir = $kh['jumlah'] ? (int) round(100 * $kh['hadir'] / $kh['jumlah']) : 0;

$pendapatan = 0; $belanja = 0;
$r = $conn->query("SELECT jenis, COALESCE(SUM(jumlah), 0) AS jumlah FROM tbl_kewangan WHERE $bulan_ini GROUP BY jenis");
while ($row = $r->fetch_assoc()) {
    if ($row['jenis'] === 'Income')  $pendapatan = (float) $row['jumlah'];
    if ($row['jenis'] === 'Expense') $belanja    = (float) $row['jumlah'];
}

$bil_sesi = (int) $conn->query("SELECT COUNT(*) FROM tbl_jadual_latihan WHERE $bulan_ini AND status <> 'Cancelled'")->fetch_row()[0];

// ---- 2. Sesi akan datang (semua jurulatih) ----
$sesi = $conn->query("SELECT j.tarikh, j.masa_mula, j.masa_tamat, j.nama_padang, j.kumpulan_umur, jl.nama AS nama_jurulatih,
        (SELECT GROUP_CONCAT(m.nama_modul SEPARATOR ', ') FROM tbl_modul_latihan m WHERE m.id_jadual = j.id_jadual) AS modul
    FROM tbl_jadual_latihan j
    JOIN tbl_jurulatih jl ON jl.id_jurulatih = j.id_jurulatih
    WHERE j.tarikh >= CURDATE() AND j.status <> 'Cancelled'
    ORDER BY j.tarikh, j.masa_mula LIMIT 5")->fetch_all(MYSQLI_ASSOC);

// ---- 3. Kalendar (URL: ?bulan=2026-12) ----
$bulan = $_GET['bulan'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) $bulan = date('Y-m');

$mula        = new DateTime($bulan . '-01');
$bil_hari    = (int) $mula->format('t');                      // bilangan hari dalam bulan
$ofset       = (int) $mula->format('w');                      // 0 = Ahad: bilangan petak kosong sebelum hari 1
$bulan_lepas = (clone $mula)->modify('-1 month')->format('Y-m');
$bulan_depan = (clone $mula)->modify('+1 month')->format('Y-m');
$tarikh_awal = $mula->format('Y-m-d');
$tarikh_akhir = (clone $mula)->modify('+1 month')->format('Y-m-d');

$stmt = $conn->prepare("SELECT DISTINCT DAY(tarikh) AS hari FROM tbl_jadual_latihan
    WHERE tarikh >= ? AND tarikh < ? AND status <> 'Cancelled'");
$stmt->bind_param("ss", $tarikh_awal, $tarikh_akhir);
$stmt->execute();
$hari_sesi = array_flip(array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'hari')));
$hari_ini = ($bulan === date('Y-m')) ? (int) date('j') : 0;

// Gaya bergilir untuk senarai sesi
$gaya_sesi = [
    ['border-l-primary',   'bg-primary-fixed/30',          'text-primary'],
    ['border-l-secondary', 'bg-secondary-fixed/30',        'text-on-secondary-fixed-variant'],
    ['border-l-outline',   'bg-surface-container-highest', 'text-on-surface-variant'],
];
?>

<!DOCTYPE html><html class="light" lang="ms"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>MKJFC Management Dashboard</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .sidebar-active {
            border-right: 4px solid #ffe088; /* secondary-fixed from config */
            color: #ffe088;
            font-weight: 700;
        }
    </style>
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
</head>
<body class="bg-background text-on-surface">
<!-- SideNavBar -->
<?php require __DIR__ . '/_sidebar.php'; ?>
<!-- Main Shell -->
<div class="ml-[280px] min-h-screen flex flex-col">
<!-- TopNavBar -->
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-[72px] bg-surface flex justify-between items-center px-margin-desktop border-b border-outline-variant z-40">
<div class="flex-1 max-w-xl"></div>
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
<!-- Main Canvas -->
<main class="mt-[72px] p-10 space-y-8 flex-1 max-w-[1600px] mx-auto w-full">
<!-- Page Header -->
<div class="flex justify-between items-end">
<div>
<h2 class="text-headline-lg font-headline-lg text-on-surface">Dashboard</h2>
</div>
</div>
<!-- Bento Grid Summary Cards -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter max-w-5xl mx-auto">
<!-- Total Registered Players -->
<div class="bg-white p-6 border border-outline-variant rounded-lg group hover:border-secondary transition-colors">
<div class="flex justify-between items-start mb-4">
<span class="p-2 bg-primary-fixed/30 text-primary rounded-lg">
<span class="material-symbols-outlined">groups</span>
</span>
<span class="text-green-600 text-label-sm font-bold">+<?= $pemain_baru ?> minggu ini</span>
</div>
<p class="text-label-md text-on-surface-variant">Total Players</p>
<p class="text-headline-md font-headline-md mt-1"><?= $jumlah_pemain ?></p>
</div>
<!-- Total Coaches -->
<div class="bg-white p-6 border border-outline-variant rounded-lg group hover:border-secondary transition-colors">
<div class="flex justify-between items-start mb-4">
<span class="p-2 bg-secondary-fixed/30 text-on-secondary-fixed-variant rounded-lg">
<span class="material-symbols-outlined">sports</span>
</span>
<span class="text-on-surface-variant text-label-sm font-bold">Aktif</span>
</div>
<p class="text-label-md text-on-surface-variant">Total Coaches</p>
<p class="text-headline-md font-headline-md mt-1"><?= $jumlah_jurulatih ?></p>
</div>
<!-- Attendance -->
<div class="bg-white p-6 border border-outline-variant rounded-lg group hover:border-secondary transition-colors">
<div class="flex justify-between items-start mb-4">
<span class="p-2 bg-tertiary-fixed/30 text-tertiary rounded-lg">
<span class="material-symbols-outlined">fact_check</span>
</span>
<span class="text-on-surface-variant text-label-sm font-bold">Bulan ini</span>
</div>
<p class="text-label-md text-on-surface-variant">Attendance</p>
<p class="text-headline-md font-headline-md mt-1"><?= $peratus_hadir ?>%</p>
</div>
<!-- Monthly Income -->
<div class="bg-white p-6 border border-outline-variant rounded-lg group hover:border-secondary transition-colors">
<div class="flex justify-between items-start mb-4">
<span class="p-2 bg-primary-fixed/30 text-primary rounded-lg">
<span class="material-symbols-outlined">trending_up</span>
</span>
<span class="text-on-surface-variant text-label-sm font-bold"><?= date('F Y') ?></span>
</div>
<p class="text-label-md text-on-surface-variant">Monthly Income</p>
<p class="text-headline-md font-headline-md mt-1">RM <?= number_format($pendapatan, 2) ?></p>
</div>
<!-- Monthly Expenses -->
<div class="bg-white p-6 border border-outline-variant rounded-lg group hover:border-secondary transition-colors">
<div class="flex justify-between items-start mb-4">
<span class="p-2 bg-error-container/30 text-error rounded-lg">
<span class="material-symbols-outlined">trending_down</span>
</span>
<span class="text-on-surface-variant text-label-sm font-bold"><?= date('F Y') ?></span>
</div>
<p class="text-label-md text-on-surface-variant">Monthly Expenses</p>
<p class="text-headline-md font-headline-md mt-1">RM <?= number_format($belanja, 2) ?></p>
</div>
<!-- Training Sessions This Month -->
<div class="bg-white p-6 border border-outline-variant rounded-lg group hover:border-secondary transition-colors">
<div class="flex justify-between items-start mb-4">
<span class="p-2 bg-primary-fixed/30 text-primary rounded-lg">
<span class="material-symbols-outlined">fitness_center</span>
</span>
<span class="text-on-surface-variant text-label-sm font-bold"><?= date('F Y') ?></span>
</div>
<p class="text-label-md text-on-surface-variant">Training Sessions</p>
<p class="text-headline-md font-headline-md mt-1"><?= $bil_sesi ?></p>
</div>
</div>
<!-- Calendar + Upcoming Sessions Row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter">
<!-- Compact Calendar Widget -->
<div class="lg:col-span-1 bg-white border border-outline-variant rounded-lg p-5 h-fit">
<div class="flex items-center justify-between mb-4">
<h3 class="text-label-md font-headline-md font-bold text-on-surface"><?= $mula->format('F Y') ?></h3>
<div class="flex items-center gap-1">
<a href="?bulan=<?= $bulan_lepas ?>" class="p-1 rounded-full hover:bg-surface-container-highest transition-colors text-on-surface-variant" id="calPrevBtn">
<span class="material-symbols-outlined text-[18px]">chevron_left</span>
</a>
<a href="?bulan=<?= $bulan_depan ?>" class="p-1 rounded-full hover:bg-surface-container-highest transition-colors text-on-surface-variant" id="calNextBtn">
<span class="material-symbols-outlined text-[18px]">chevron_right</span>
</a>
</div>
</div>
<div class="grid grid-cols-7 gap-1 mb-2">
<span class="text-center text-[10px] font-bold text-outline uppercase">S</span>
<span class="text-center text-[10px] font-bold text-outline uppercase">M</span>
<span class="text-center text-[10px] font-bold text-outline uppercase">T</span>
<span class="text-center text-[10px] font-bold text-outline uppercase">W</span>
<span class="text-center text-[10px] font-bold text-outline uppercase">T</span>
<span class="text-center text-[10px] font-bold text-outline uppercase">F</span>
<span class="text-center text-[10px] font-bold text-outline uppercase">S</span>
</div>
<div class="grid grid-cols-7 gap-1">
<?php for ($i = 0; $i < $ofset; $i++): ?><span></span><?php endfor; ?>
<?php for ($d = 1; $d <= $bil_hari; $d++):
    $ada_sesi = isset($hari_sesi[$d]);
    $hari_kini = ($d === $hari_ini);
    if ($hari_kini) {
        $kelas_hari = 'relative flex items-center justify-center h-8 w-8 rounded-full text-label-sm font-bold text-white bg-primary cursor-pointer';
        $kelas_titik = 'bg-white';
    } elseif ($ada_sesi) {
        $kelas_hari = 'relative flex items-center justify-center h-8 w-8 rounded-full text-label-sm font-bold text-primary bg-primary-fixed/40 cursor-pointer';
        $kelas_titik = 'bg-primary';
    } else {
        $kelas_hari = 'flex items-center justify-center h-8 w-8 rounded-full text-label-sm text-on-surface hover:bg-surface-container-highest cursor-pointer';
        $kelas_titik = '';
    } ?>
<span class="<?= $kelas_hari ?>"><?= $d ?><?php if ($ada_sesi): ?><span class="absolute bottom-0.5 h-1 w-1 rounded-full <?= $kelas_titik ?>"></span><?php endif; ?></span>
<?php endfor; ?>
</div>
<div class="flex items-center gap-4 mt-4 pt-3 border-t border-outline-variant">
<div class="flex items-center gap-1.5">
<span class="h-1.5 w-1.5 rounded-full bg-primary"></span>
<span class="text-[11px] text-on-surface-variant">Training Session</span>
</div>
<div class="flex items-center gap-1.5">
<span class="h-2.5 w-2.5 rounded-full bg-primary"></span>
<span class="text-[11px] text-on-surface-variant">Today</span>
</div>
</div>
</div>
<!-- Upcoming Sessions Panel -->
<div class="lg:col-span-2 bg-white border border-outline-variant rounded-lg p-5 h-fit">
<div class="flex items-center justify-between mb-4">
<h3 class="text-label-md font-headline-md font-bold text-on-surface">Upcoming Sessions</h3>
<a href="training_schedule.php" class="text-label-sm font-bold text-primary hover:underline">View All</a>
</div>
<div class="space-y-3">
<?php if (!$sesi): ?>
<p class="text-outline text-body-md p-3">Tiada sesi latihan akan datang.</p>
<?php endif; ?>
<?php foreach ($sesi as $n => $x):
    $hari_ini_sesi = ($x['tarikh'] === date('Y-m-d'));
    $g = $gaya_sesi[$n % 3];
    $tajuk = $x['modul'] ?: 'Latihan ' . $x['kumpulan_umur']; ?>
<?php if ($hari_ini_sesi): ?>
<div class="flex items-center gap-4 p-3 border-2 border-primary rounded-lg bg-primary-container/5 relative overflow-hidden">
<div class="flex flex-col items-center justify-center w-12 h-12 bg-primary rounded-lg shrink-0">
<span class="text-[10px] font-bold text-white uppercase leading-none"><?= date('M', strtotime($x['tarikh'])) ?></span>
<span class="text-headline-md font-headline-md text-white leading-none"><?= date('j', strtotime($x['tarikh'])) ?></span>
</div>
<?php else: ?>
<div class="flex items-center gap-4 p-3 border border-outline-variant rounded-lg border-l-4 <?= $g[0] ?> hover:bg-surface-container-low transition-colors">
<div class="flex flex-col items-center justify-center w-12 h-12 <?= $g[1] ?> rounded-lg shrink-0">
<span class="text-[10px] font-bold <?= $g[2] ?> uppercase leading-none"><?= date('M', strtotime($x['tarikh'])) ?></span>
<span class="text-headline-md font-headline-md <?= $g[2] ?> leading-none"><?= date('j', strtotime($x['tarikh'])) ?></span>
</div>
<?php endif; ?>
<div class="flex-1 min-w-0">
<p class="font-body-md text-body-md text-on-surface font-medium"><?= htmlspecialchars($tajuk) ?></p>
<p class="text-label-sm text-on-surface-variant"><?= date('H:i', strtotime($x['masa_mula'])) ?> - <?= date('H:i', strtotime($x['masa_tamat'])) ?> • <?= htmlspecialchars($x['nama_padang']) ?> • <?= htmlspecialchars($x['kumpulan_umur']) ?> • <?= htmlspecialchars($x['nama_jurulatih']) ?></p>
</div>
<?php if ($hari_ini_sesi): ?>
<span class="bg-primary text-white px-2 py-1 rounded-full text-[10px] font-bold uppercase shrink-0">Today</span>
<?php else: ?>
<span class="material-symbols-outlined text-outline shrink-0">chevron_right</span>
<?php endif; ?>
</div>
<?php endforeach; ?>
</div>
</div>
</div>
</main>
</div>
<!-- Micro-interactions Script -->
<script>
        document.querySelectorAll('button, a').forEach(el => {
            el.addEventListener('mousedown', () => {
                el.style.transform = 'scale(0.98)';
            });
            el.addEventListener('mouseup', () => {
                el.style.transform = 'scale(1)';
            });
            el.addEventListener('mouseleave', () => {
                el.style.transform = 'scale(1)';
            });
        });
    </script>
</body></html>