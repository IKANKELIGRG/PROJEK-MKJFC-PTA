<?php
require '../includes/auth.php';
require '../config/db.php';
wajib_login('pengurusan');

date_default_timezone_set('Asia/Kuala_Lumpur');
$kumpulan = ['U8', 'U10', 'U12', 'U15'];
$carian = trim($_GET['q'] ?? '');
$umur = $_GET['umur'] ?? '';
$bulan = $_GET['bulan'] ?? date('Y-m');
if (!in_array($umur, $kumpulan, true)) $umur = '';
if ($bulan !== 'all' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) $bulan = date('Y-m');
$mula_bulan = $bulan === 'all' ? null : $bulan . '-01';
$akhir_bulan = $mula_bulan ? date('Y-m-d', strtotime($mula_bulan . ' +1 month')) : null;

$stats = $conn->query("SELECT COUNT(*) AS jumlah, COALESCE(SUM(status='Present'),0) AS hadir FROM tbl_kehadiran")->fetch_assoc();
$kadar_keseluruhan = (int) ($stats['jumlah'] ? round(100 * $stats['hadir'] / $stats['jumlah']) : 0);
$hari_ini = $conn->query("SELECT COUNT(*) AS jumlah, COALESCE(SUM(status='Present'),0) AS hadir, COALESCE(SUM(status='Absent'),0) AS tidak_hadir FROM tbl_kehadiran WHERE tarikh=CURDATE()")->fetch_assoc();
$jumlah_hari_ini = (int) $hari_ini['jumlah'];
$hadir_hari_ini = (int) $hari_ini['hadir'];
$tidak_hadir_hari_ini = (int) $hari_ini['tidak_hadir'];
$peratus_hari_ini = $jumlah_hari_ini ? (int) round(100 * $hadir_hari_ini / $jumlah_hari_ini) : 0;

$sql = "SELECT p.id_pemain,p.nama,p.no_jersi,p.kumpulan_umur,COUNT(k.id_kehadiran) AS jumlah_sesi,
        COALESCE(SUM(k.status='Present'),0) AS hadir,COALESCE(SUM(k.status='Absent'),0) AS tidak_hadir,
        CASE WHEN COUNT(k.id_kehadiran)>0 THEN ROUND(100*SUM(k.status='Present')/COUNT(k.id_kehadiran)) ELSE 0 END AS peratus
        FROM tbl_pemain p LEFT JOIN tbl_kehadiran k ON k.id_pemain=p.id_pemain";
$jenis = ''; $nilai = [];
if ($bulan !== 'all') { $sql .= ' AND k.tarikh>=? AND k.tarikh<?'; $jenis .= 'ss'; $nilai[] = $mula_bulan; $nilai[] = $akhir_bulan; }
$sql .= ' WHERE 1=1';
if ($umur !== '') { $sql .= ' AND p.kumpulan_umur=?'; $jenis .= 's'; $nilai[] = $umur; }
if ($carian !== '') { $sql .= ' AND (p.nama LIKE ? OR CAST(p.no_jersi AS CHAR) LIKE ?)'; $jenis .= 'ss'; $cari_like = '%' . $carian . '%'; $nilai[] = $cari_like; $nilai[] = $cari_like; }
$sql .= ' GROUP BY p.id_pemain,p.nama,p.no_jersi,p.kumpulan_umur ORDER BY p.nama';
$stmt = $conn->prepare($sql); if ($jenis !== '') $stmt->bind_param($jenis, ...$nilai); $stmt->execute();
$laporan = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$id_sejarah = (int) ($_GET['history'] ?? 0);
$pemain_sejarah = null; $sejarah = [];
if ($id_sejarah > 0) {
    $stmt = $conn->prepare('SELECT id_pemain,nama,kumpulan_umur,no_jersi FROM tbl_pemain WHERE id_pemain=?');
    $stmt->bind_param('i', $id_sejarah); $stmt->execute(); $pemain_sejarah = $stmt->get_result()->fetch_assoc();
    if ($pemain_sejarah) {
        $stmt = $conn->prepare('SELECT k.tarikh,k.status,k.nota,j.kumpulan_umur,j.nama_padang,j.masa_mula,j.masa_tamat,c.nama AS nama_jurulatih FROM tbl_kehadiran k JOIN tbl_jadual_latihan j ON j.id_jadual=k.id_jadual LEFT JOIN tbl_jurulatih c ON c.id_jurulatih=k.id_jurulatih WHERE k.id_pemain=? ORDER BY k.tarikh DESC,j.masa_mula DESC');
        $stmt->bind_param('i', $id_sejarah); $stmt->execute(); $sejarah = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

$minggu = $_GET['week'] ?? date('Y-m-d', strtotime('monday this week'));
$obj_minggu = DateTime::createFromFormat('Y-m-d', $minggu);
if (!$obj_minggu || $obj_minggu->format('Y-m-d') !== $minggu) $obj_minggu = new DateTime('monday this week');
$obj_minggu->modify('monday this week');
$minggu_semasa_obj = new DateTime('monday this week');
if ($obj_minggu > $minggu_semasa_obj) $obj_minggu = clone $minggu_semasa_obj;
$minggu = $obj_minggu->format('Y-m-d');
$akhir_minggu = (clone $obj_minggu)->modify('+7 days')->format('Y-m-d');
$stmt = $conn->prepare("SELECT tarikh,COUNT(*) AS jumlah,SUM(status='Present') AS hadir FROM tbl_kehadiran WHERE tarikh>=? AND tarikh<? GROUP BY tarikh ORDER BY tarikh");
$stmt->bind_param('ss', $minggu, $akhir_minggu); $stmt->execute();
$trend_harian = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $x) $trend_harian[$x['tarikh']] = $x;
$label_trend = []; $nilai_trend = [];
for ($i=0; $i<7; $i++) { $hari = (clone $obj_minggu)->modify("+$i days"); $key = $hari->format('Y-m-d'); $label_trend[] = $hari->format('D d M'); $nilai_trend[] = isset($trend_harian[$key]) && (int)$trend_harian[$key]['jumlah'] ? round(100 * $trend_harian[$key]['hadir'] / $trend_harian[$key]['jumlah'], 1) : null; }
$minggu_sebelum = (clone $obj_minggu)->modify('-7 days')->format('Y-m-d');
$minggu_seterusnya_obj = (clone $obj_minggu)->modify('+7 days');
if ($minggu_seterusnya_obj > $minggu_semasa_obj) $minggu_seterusnya_obj = clone $minggu_semasa_obj;
$minggu_seterusnya = $minggu_seterusnya_obj->format('Y-m-d');
$week_title = $obj_minggu->format('d M Y') . ' – ' . (clone $obj_minggu)->modify('+6 days')->format('d M Y');
?>

<!DOCTYPE html><html class="light" lang="en" style=""><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>MKJFC | Attendance Monitoring</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<!-- Tailwind Theme Configuration -->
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
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .sidebar-active {
            color: #ffe088 !important;
            font-weight: 700;
            border-right: 4px solid #ffe088;
        }
        /* Custom scrollbar for data tables */
        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #bfc9c3; border-radius: 10px; }
    </style>
</head>
<body class="text-on-surface bg-background overflow-hidden">
<!-- Sidebar Navigation -->
<?php require __DIR__ . '/_sidebar.php'; ?>
<!-- Top Navigation Bar -->
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-[72px] bg-surface flex justify-between items-center px-margin-desktop border-b border-outline-variant z-40">
<div class="flex items-center">
</div>

<!-- user profile -->
<div class="flex items-center gap-3 pl-6 border-l border-outline-variant">
<a href="user_profile.html" class="flex items-center gap-3 cursor-pointer hover:opacity-80 transition-opacity">
<div class="text-right">
<p class="text-label-md font-bold text-on-surface">Admin User</p>
<p class="text-label-sm text-on-surface-variant opacity-70">Club Administrator</p>
</div>
<div class="w-10 h-10 rounded-full bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed font-bold border border-outline-variant">
AU
</div>
</a>
</div>
</header>
<!-- Main Content Canvas -->
<main class="ml-[280px] mt-[72px] h-[calc(100vh-72px)] overflow-y-auto p-margin-desktop space-y-stack-lg custom-scrollbar">
<!-- Summary Cards (Bento Grid Style) -->
<div class="grid grid-cols-12 gap-gutter">
<div class="col-span-12 md:col-span-4 bg-surface-container-lowest border border-outline-variant rounded-xl p-6 relative overflow-hidden group">
<div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
<span class="material-symbols-outlined text-[80px]" style="font-variation-settings: 'FILL' 1;">analytics</span>
</div>
<div class="relative z-10">
<p class="text-label-md text-on-surface-variant mb-1">Overall Attendance Rate</p>
<div class="flex items-end gap-3">
<h3 class="text-display-lg font-display-lg text-primary"><?= $kadar_keseluruhan ?>%</h3>
<span class="flex items-center text-primary-container bg-primary-fixed px-2 py-0.5 rounded text-label-sm mb-2">
<span class="material-symbols-outlined text-sm mr-1">insights</span><?= (int)$stats['hadir'] ?> / <?= (int)$stats['jumlah'] ?> rekod
                        </span>
</div>
</div>
</div>
<div class="col-span-12 md:col-span-4 bg-surface-container-lowest border border-outline-variant rounded-xl p-6 relative overflow-hidden group">
<div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
<span class="material-symbols-outlined text-[80px]" style="font-variation-settings: 'FILL' 1;">check_circle</span>
</div>
<div class="relative z-10">
<p class="text-label-md text-on-surface-variant mb-1">Total Attendance Today</p>
<div class="flex items-end gap-3">
<h3 class="text-display-lg font-display-lg text-secondary"><?= $hadir_hari_ini ?></h3>
<span class="text-label-md text-on-surface-variant mb-2">/ <?= $jumlah_hari_ini ?> rekod hari ini</span>
</div>
<div class="w-full bg-surface-container h-1.5 rounded-full mt-4">
<div class="bg-secondary h-1.5 rounded-full" style="width: <?= $peratus_hari_ini ?>%"></div>
</div>
</div>
</div>
<div class="col-span-12 md:col-span-4 bg-surface-container-lowest border border-outline-variant rounded-xl p-6 relative overflow-hidden group">
<div class="absolute top-0 right-0 p-4 opacity-10 group-hover:opacity-20 transition-opacity">
<span class="material-symbols-outlined text-[80px]" style="font-variation-settings: 'FILL' 1;">error</span>
</div>
<div class="relative z-10">
<p class="text-label-md text-on-surface-variant mb-1">Absent Players</p>
<div class="flex items-end gap-3">
<h3 class="text-display-lg font-display-lg text-error"><?= $tidak_hadir_hari_ini ?></h3>
<span class="text-label-sm text-error bg-error-container px-2 py-0.5 rounded mb-2">Needs attention</span>
</div>
</div>
</div>
</div>
<!-- Filters Section -->
<section class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6">
<form method="get" class="flex flex-col md:flex-row gap-gutter items-end">
<div class="flex-1 space-y-2">
<label class="text-label-sm text-on-surface-variant block">Search Player</label>
<div class="relative">
<input name="q" value="<?= htmlspecialchars($carian) ?>" class="w-full border border-outline-variant rounded-lg py-3 px-10 text-body-md focus:border-primary focus:ring-0 transition-colors" placeholder="Nama atau nombor jersi..." type="search">
<span class="material-symbols-outlined absolute left-3 top-3 text-on-surface-variant">person_search</span>
</div>
</div>
<div class="w-full md:w-56 space-y-2">
<label class="text-label-sm text-on-surface-variant block">Age Group</label>
<select name="umur" class="w-full border border-outline-variant rounded-lg py-3 px-4 text-body-md focus:border-primary focus:ring-0 transition-colors">
<option value="">Semua kumpulan</option>
<?php foreach ($kumpulan as $u): ?><option value="<?= $u ?>" <?= $umur===$u?'selected':'' ?>><?= $u ?></option><?php endforeach; ?>
</select>
</div>
<div class="w-full md:w-56 space-y-2">
<label class="text-label-sm text-on-surface-variant block">Month</label>
<select name="bulan" class="w-full border border-outline-variant rounded-lg py-3 px-4 text-body-md focus:border-primary focus:ring-0 transition-colors">
<option value="all" <?= $bulan==='all'?'selected':'' ?>>Semua bulan</option>
<?php for ($i=0; $i<12; $i++): $b=(new DateTime('first day of this month'))->modify("-$i months"); $val=$b->format('Y-m'); ?><option value="<?= $val ?>" <?= $bulan===$val?'selected':'' ?>><?= $b->format('F Y') ?></option><?php endfor; ?>
</select>
</div>
<button type="submit" class="bg-primary text-on-primary px-8 py-3.5 rounded-lg font-label-md flex items-center justify-center gap-2 hover:bg-primary-container hover:text-on-primary-container transition-all">
<span class="material-symbols-outlined">Search</span>
                    Search History
                </button>
</form>
</section>
<!-- Attendance Table Section -->
<section class="bg-surface-container-lowest border border-outline-variant rounded-xl overflow-hidden">
<div class="px-6 py-4 border-b border-outline-variant flex justify-between items-center">
<h4 class="text-headline-md font-headline-md text-on-surface">Player Attendance Detailed Report</h4>
<div class="flex gap-2">
<button class="flex items-center gap-2 px-4 py-2 border border-outline-variant rounded-lg text-label-md hover:bg-surface-container transition-colors">
<span class="material-symbols-outlined text-[20px]">download</span>
                        Export CSV
                    </button>
<button class="flex items-center gap-2 px-4 py-2 border border-outline-variant rounded-lg text-label-md hover:bg-surface-container transition-colors">
<span class="material-symbols-outlined text-[20px]">print</span>
                        Print
                    </button>
</div>
</div>
<div class="overflow-x-auto custom-scrollbar">
<table class="w-full text-left border-collapse">
<thead class="bg-surface-container-low">
<tr>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider">Player Name</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider">Age Group</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider text-center">Percentage</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider text-center">Present</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider text-center">Absent</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider text-right">Actions</th>
</tr>
</thead>
<tbody class="hidden">
<tr class="hover:bg-primary-fixed/5 transition-colors group">
<td class="px-6 py-4">
<div class="flex items-center gap-3">
<div class="w-10 h-10 bg-tertiary-fixed rounded-full flex items-center justify-center text-primary font-bold">AM</div>
<div>
<p class="text-body-md font-bold text-on-surface">Adam Mikail</p>
<p class="text-label-sm text-on-surface-variant">Squad #07</p>
</div>
</div>
</td>
<td class="px-6 py-4">
<span class="bg-surface-container px-3 py-1 rounded-full text-label-sm border border-outline-variant">Under 8s</span>
</td>
<td class="px-6 py-4 text-center">
<div class="flex items-center justify-center gap-2">
<span class="text-body-md font-bold text-primary">98%</span>
<div class="w-16 h-2 bg-surface-container rounded-full hidden lg:block">
<div class="bg-primary h-full rounded-full" style="width: 98%"></div>
</div>
</div>
</td>
<td class="px-6 py-4 text-center">
<span class="text-body-md font-medium">42</span>
</td>
<td class="px-6 py-4 text-center">
<span class="text-body-md font-medium text-on-surface-variant">1</span>
</td>
<td class="px-6 py-4 text-right">
<button class="text-primary hover:underline text-label-md font-bold">View History</button>
</td>
</tr>
<tr class="hover:bg-primary-fixed/5 transition-colors group">
<td class="px-6 py-4">
<div class="flex items-center gap-3">
<div class="w-10 h-10 bg-secondary-fixed rounded-full flex items-center justify-center text-on-secondary-fixed font-bold">ZR</div>
<div>
<p class="text-body-md font-bold text-on-surface">Zaid Ridzuan</p>
<p class="text-label-sm text-on-surface-variant">Squad #12</p>
</div>
</div>
</td>
<td class="px-6 py-4">
<span class="bg-surface-container px-3 py-1 rounded-full text-label-sm border border-outline-variant">Under 8s</span>
</td>
<td class="px-6 py-4 text-center">
<div class="flex items-center justify-center gap-2">
<span class="text-body-md font-bold text-secondary">85%</span>
<div class="w-16 h-2 bg-surface-container rounded-full hidden lg:block">
<div class="bg-secondary h-full rounded-full" style="width: 85%"></div>
</div>
</div>
</td>
<td class="px-6 py-4 text-center">
<span class="text-body-md font-medium">36</span>
</td>
<td class="px-6 py-4 text-center">
<span class="text-body-md font-medium text-error">7</span>
</td>
<td class="px-6 py-4 text-right">
<button class="text-primary hover:underline text-label-md font-bold">View History</button>
</td>
</tr>
<tr class="hover:bg-primary-fixed/5 transition-colors group">
<td class="px-6 py-4">
<div class="flex items-center gap-3">
<div class="w-10 h-10 bg-tertiary-fixed-dim rounded-full flex items-center justify-center text-on-tertiary-fixed font-bold">SY</div>
<div>
<p class="text-body-md font-bold text-on-surface">Syafiq Yusof</p>
<p class="text-label-sm text-on-surface-variant">Squad #04</p>
</div>
</div>
</td>
<td class="px-6 py-4">
<span class="bg-surface-container px-3 py-1 rounded-full text-label-sm border border-outline-variant">Under 8s</span>
</td>
<td class="px-6 py-4 text-center">
<div class="flex items-center justify-center gap-2">
<span class="text-body-md font-bold text-primary">93%</span>
<div class="w-16 h-2 bg-surface-container rounded-full hidden lg:block">
<div class="bg-primary h-full rounded-full" style="width: 93%"></div>
</div>
</div>
</td>
<td class="px-6 py-4 text-center">
<span class="text-body-md font-medium">40</span>
</td>
<td class="px-6 py-4 text-center">
<span class="text-body-md font-medium text-on-surface-variant">3</span>
</td>
<td class="px-6 py-4 text-right">
<button class="text-primary hover:underline text-label-md font-bold">View History</button>
</td>
</tr>
<tr class="hover:bg-primary-fixed/5 transition-colors group">
<td class="px-6 py-4">
<div class="flex items-center gap-3">
<div class="w-10 h-10 bg-error-container rounded-full flex items-center justify-center text-on-error-container font-bold">WH</div>
<div>
<p class="text-body-md font-bold text-on-surface">Wafiy Hamizan</p>
<p class="text-label-sm text-on-surface-variant">Squad #21</p>
</div>
</div>
</td>
<td class="px-6 py-4">
<span class="bg-surface-container px-3 py-1 rounded-full text-label-sm border border-outline-variant">Under 8s</span>
</td>
<td class="px-6 py-4 text-center">
<div class="flex items-center justify-center gap-2">
<span class="text-body-md font-bold text-error">64%</span>
<div class="w-16 h-2 bg-surface-container rounded-full hidden lg:block">
<div class="bg-error h-full rounded-full" style="width: 64%"></div>
</div>
</div>
</td>
<td class="px-6 py-4 text-center">
<span class="text-body-md font-medium">27</span>
</td>
<td class="px-6 py-4 text-center">
<span class="text-body-md font-medium text-error">16</span>
</td>
<td class="px-6 py-4 text-right">
<button class="text-primary hover:underline text-label-md font-bold">View History</button>
</td>
</tr>
<tr class="hover:bg-primary-fixed/5 transition-colors group">
<td class="px-6 py-4">
<div class="flex items-center gap-3">
<div class="w-10 h-10 bg-primary-fixed rounded-full flex items-center justify-center text-on-primary-fixed font-bold">AI</div>
<div>
<p class="text-body-md font-bold text-on-surface">Aidy Ilham</p>
<p class="text-label-sm text-on-surface-variant">Squad #09</p>
</div>
</div>
</td>
<td class="px-6 py-4">
<span class="bg-surface-container px-3 py-1 rounded-full text-label-sm border border-outline-variant">Under 8s</span>
</td>
<td class="px-6 py-4 text-center">
<div class="flex items-center justify-center gap-2">
<span class="text-body-md font-bold text-primary">100%</span>
<div class="w-16 h-2 bg-surface-container rounded-full hidden lg:block">
<div class="bg-primary h-full rounded-full" style="width: 100%"></div>
</div>
</div>
</td>
<td class="px-6 py-4 text-center">
<span class="text-body-md font-medium">43</span>
</td>
<td class="px-6 py-4 text-center">
<span class="text-body-md font-medium text-on-surface-variant">0</span>
</td>
<td class="px-6 py-4 text-right">
<button class="text-primary hover:underline text-label-md font-bold">View History</button>
</td>
</tr>
 </tbody>
<tbody class="divide-y divide-outline-variant/30">
<?php if (!$laporan): ?><tr><td colspan="6" class="px-6 py-10 text-center text-on-surface-variant">Tiada rekod pemain untuk carian ini.</td></tr><?php endif; ?>
<?php foreach ($laporan as $p): $pct=(int)$p['peratus']; $warna=$pct>=80?'text-primary':($pct>=60?'text-secondary':'text-error'); $url_sejarah='?'.http_build_query(['q'=>$carian,'umur'=>$umur,'bulan'=>$bulan,'history'=>(int)$p['id_pemain']]).'#history-modal'; ?>
<tr class="hover:bg-primary-fixed/5 transition-colors">
<td class="px-6 py-4"><div class="flex items-center gap-3"><div class="w-10 h-10 bg-tertiary-fixed rounded-full flex items-center justify-center text-primary font-bold"><?= htmlspecialchars(strtoupper(substr($p['nama'],0,1))) ?></div><div><p class="text-body-md font-bold text-on-surface"><?= htmlspecialchars($p['nama']) ?></p><p class="text-label-sm text-on-surface-variant">Jersi #<?= htmlspecialchars($p['no_jersi'] === null ? '-' : (string)$p['no_jersi']) ?></p></div></div></td>
<td class="px-6 py-4"><span class="bg-surface-container px-3 py-1 rounded-full text-label-sm border border-outline-variant"><?= htmlspecialchars($p['kumpulan_umur']) ?></span></td>
<td class="px-6 py-4 text-center"><div class="flex items-center justify-center gap-2"><span class="text-body-md font-bold <?= $warna ?>"><?= $pct ?>%</span><div class="w-16 h-2 bg-surface-container rounded-full hidden lg:block"><div class="bg-primary h-full rounded-full" style="width:<?= $pct ?>%"></div></div></div></td>
<td class="px-6 py-4 text-center"><?= (int)$p['hadir'] ?></td><td class="px-6 py-4 text-center text-error"><?= (int)$p['tidak_hadir'] ?></td>
<td class="px-6 py-4 text-right"><a href="<?= htmlspecialchars($url_sejarah, ENT_QUOTES, 'UTF-8') ?>" class="text-primary hover:underline text-label-md font-bold">Lihat Sejarah</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<div class="px-6 py-4 bg-surface-container-low border-t border-outline-variant flex justify-between items-center">
<p class="text-label-sm text-on-surface-variant">Menunjukkan <?= count($laporan) ?> pemain<?= $umur !== '' ? ' dalam ' . htmlspecialchars($umur) : '' ?>.</p>
</div>
</section>
<?php if ($pemain_sejarah): $tutup_sejarah='?'.http_build_query(['q'=>$carian,'umur'=>$umur,'bulan'=>$bulan]); ?>
<div id="history-modal" class="fixed inset-0 z-[100] flex items-center justify-center bg-primary/40 backdrop-blur-sm p-4">
<div class="bg-surface-container-lowest w-full max-w-4xl max-h-[85vh] overflow-hidden rounded-2xl shadow-2xl">
<div class="bg-primary p-5 text-on-primary flex items-center justify-between"><div><h3 class="text-headline-md font-bold">Sejarah Kehadiran: <?= htmlspecialchars($pemain_sejarah['nama']) ?></h3><p class="text-label-sm opacity-80"><?= htmlspecialchars($pemain_sejarah['kumpulan_umur']) ?> • Jersi #<?= htmlspecialchars($pemain_sejarah['no_jersi'] === null ? '-' : (string)$pemain_sejarah['no_jersi']) ?></p></div><a href="<?= htmlspecialchars($tutup_sejarah, ENT_QUOTES, 'UTF-8') ?>" class="p-2 rounded-full hover:bg-white/10" aria-label="Tutup">✕</a></div>
<div class="overflow-auto max-h-[65vh] p-5"><table class="w-full text-left"><thead class="sticky top-0 bg-surface-container-low"><tr><th class="p-3">Tarikh</th><th class="p-3">Sesi</th><th class="p-3">Jurulatih</th><th class="p-3">Status</th><th class="p-3">Nota</th></tr></thead><tbody class="divide-y divide-outline-variant/30">
<?php if (!$sejarah): ?><tr><td colspan="5" class="p-6 text-center text-on-surface-variant">Tiada sejarah kehadiran direkodkan.</td></tr><?php endif; ?>
<?php foreach ($sejarah as $h): ?><tr><td class="p-3 whitespace-nowrap"><?= $h['tarikh'] ? date('d M Y', strtotime($h['tarikh'])) : '-' ?></td><td class="p-3"><?= htmlspecialchars($h['kumpulan_umur'] ?? '-') ?> • <?= htmlspecialchars($h['nama_padang'] ?? '-') ?><br><span class="text-label-sm text-on-surface-variant"><?= $h['masa_mula'] ? date('H:i', strtotime($h['masa_mula'])) : '' ?><?= $h['masa_tamat'] ? '–' . date('H:i', strtotime($h['masa_tamat'])) : '' ?></span></td><td class="p-3"><?= htmlspecialchars($h['nama_jurulatih'] ?? '-') ?></td><td class="p-3"><span class="font-bold <?= $h['status']==='Present'?'text-primary':'text-error' ?>"><?= htmlspecialchars($h['status'] ?? '-') ?></span></td><td class="p-3"><?= htmlspecialchars($h['nota'] ?? '') ?: '-' ?></td></tr><?php endforeach; ?>
</tbody></table></div></div></div>
<?php endif; ?>
<!-- graf chart -->
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<div class="bg-white rounded-xl shadow p-6">

    <div class="flex justify-between items-center mb-4">

        <div>
            <h2 class="text-xl font-bold text-gray-800">
                Overall Attendance Trend
            </h2>

            <p id="weekTitle" class="text-sm text-gray-500 mt-1"></p>
        </div>


        <div class="flex gap-2">

            <button onclick="changeWeek(-1)"
                class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">
                <span>←</span>
            </button>


            <button onclick="changeWeek(1)"
                class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">
                <span>→</span>
            </button>

        </div>

    </div>


    <canvas id="attendanceTrend"></canvas>

</div>



<script>


/*
=================================
DUMMY DATA ATTENDANCE
NANTI BOLEH GANTI DENGAN PHP
=================================
*/


const attendanceData = [


{
    week:"Week 1 (22 July - 28 July 2026)",

    records:[

        {
            day:"Monday",
            date:"22 July",
            percentage:92
        },

        {
            day:"Tuesday",
            date:"23 July",
            percentage:88
        },

        {
            day:"Wednesday",
            date:"24 July",
            percentage:95
        },

        {
            day:"Thursday",
            date:"25 July",
            percentage:80
        },

        {
            day:"Friday",
            date:"26 July",
            percentage:90
        },

        {
            day:"Saturday",
            date:"27 July",
            percentage:75
        },

        {
            day:"Sunday",
            date:"28 July",
            percentage:85
        }

    ]

},



{
    week:"Week 2 (29 July - 4 August 2026)",

    records:[

        {
            day:"Monday",
            date:"29 July",
            percentage:85
        },

        {
            day:"Tuesday",
            date:"30 July",
            percentage:90
        },

        {
            day:"Wednesday",
            date:"31 July",
            percentage:78
        },

        {
            day:"Thursday",
            date:"1 August",
            percentage:95
        },

        {
            day:"Friday",
            date:"2 August",
            percentage:88
        },

        {
            day:"Saturday",
            date:"3 August",
            percentage:92
        },

        {
            day:"Sunday",
            date:"4 August",
            percentage:80
        }

    ]

}

];



attendanceData.splice(0, attendanceData.length, {
    week: <?= json_encode($week_title, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
    records: [
        <?php for ($i=0; $i<7; $i++): $hari=(clone $obj_minggu)->modify("+$i days"); $kunci=$hari->format('Y-m-d'); $pct_hari=isset($trend_harian[$kunci]) && (int)$trend_harian[$kunci]['jumlah'] ? round(100*$trend_harian[$kunci]['hadir']/$trend_harian[$kunci]['jumlah'],1) : 'null'; ?>
        {day: <?= json_encode($hari->format('l')) ?>, date: <?= json_encode($hari->format('d M')) ?>, percentage: <?= $pct_hari ?>}<?= $i < 6 ? ',' : '' ?>
        <?php endfor; ?>
    ]
});
let currentWeek = 0;



const ctx = document
.getElementById("attendanceTrend")
.getContext("2d");



let chart = new Chart(ctx, {


type:"line",


data:{


labels:[],


datasets:[

{

label:"Attendance (%)",

data:[],


borderWidth:3,

pointRadius:5,

tension:0.4


}

]


},



options:{


responsive:true,


scales:{


y:{


min:0,

max:100,


ticks:{


callback:function(value){

return value + "%";

}


}


},



x:{


ticks:{

maxRotation:0

}

}


},



plugins:{


legend:{


display:true


}


}


}



});





function loadAttendance(){



let week = attendanceData[currentWeek];



document.getElementById("weekTitle").innerHTML =
week.week;



let labels = [];

let values = [];



week.records.forEach(record=>{


labels.push(
record.day.substring(0,3)
+" "+record.date
);



values.push(record.percentage);



});




chart.data.labels = labels;


chart.data.datasets[0].data = values;


chart.update();



}





function changeWeek(direction){
    const targetWeek = direction < 0
        ? <?= json_encode($minggu_sebelum) ?>
        : <?= json_encode($minggu_seterusnya) ?>;
    const url = new URL(window.location.href);
    url.searchParams.set('week', targetWeek);
    window.location.href = url.toString();
}





loadAttendance();


</script>

</main>

<script>
        // Micro-interactions and effects
        document.querySelectorAll('tr').forEach(row => {
            row.addEventListener('mouseenter', () => {
                row.style.transform = 'translateX(4px)';
                row.style.transition = 'transform 0.2s ease-out';
            });
            row.addEventListener('mouseleave', () => {
                row.style.transform = 'translateX(0)';
            });
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>




</body></html>
