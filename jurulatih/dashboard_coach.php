<?php
require '../includes/auth.php';
require '../config/db.php';
wajib_login('jurulatih');
?>
<?php
$id_jl = (int) $_SESSION['id'];
$skuad = ['U8', 'U10', 'U12', 'U15'];

// Bilangan pemain berdaftar ikut kumpulan umur (sama seperti Player List)
$kira = array_fill_keys($skuad, 0);
$jumlah_pemain = 0;
$r = $conn->query("SELECT kumpulan_umur, COUNT(*) AS n FROM tbl_pemain GROUP BY kumpulan_umur");
while ($row = $r->fetch_assoc()) {
    $jumlah_pemain += (int) $row['n'];
    if (isset($kira[$row['kumpulan_umur']])) $kira[$row['kumpulan_umur']] = (int) $row['n'];
}
$pemain_baru = (int) $conn->query("SELECT COUNT(*) FROM tbl_pemain WHERE tarikh_daftar >= CURDATE() - INTERVAL 7 DAY")->fetch_row()[0];

// 5 sesi latihan akan datang untuk jurulatih ini
$stmt = $conn->prepare("SELECT j.tarikh, j.masa_mula, j.nama_padang, j.kumpulan_umur,
        (SELECT GROUP_CONCAT(m.nama_modul SEPARATOR ', ') FROM tbl_modul_latihan m WHERE m.id_jadual = j.id_jadual) AS modul
    FROM tbl_jadual_latihan j
    WHERE j.id_jurulatih = ? AND j.tarikh >= CURDATE() AND j.status <> 'Cancelled'
    ORDER BY j.tarikh, j.masa_mula LIMIT 5");
$stmt->bind_param("i", $id_jl);
$stmt->execute();
$sesi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$seterusnya = $sesi[0] ?? null;

// Kehadiran 30 hari lepas ikut kumpulan umur (peratus Present)
$hadir = array_fill_keys($skuad, null);
$r = $conn->query("SELECT p.kumpulan_umur, ROUND(100 * SUM(k.status = 'Present') / COUNT(*)) AS peratus
    FROM tbl_kehadiran k JOIN tbl_pemain p ON p.id_pemain = k.id_pemain
    WHERE k.tarikh >= CURDATE() - INTERVAL 30 DAY GROUP BY p.kumpulan_umur");
while ($row = $r->fetch_assoc()) {
    if (array_key_exists($row['kumpulan_umur'], $hadir)) $hadir[$row['kumpulan_umur']] = (int) $row['peratus'];
}
// Kumpulan dengan kehadiran paling rendah (jika bawah 80%)
$terendah = null;
foreach ($hadir as $k => $p) {
    if ($p !== null && $p < 80 && ($terendah === null || $p < $hadir[$terendah])) $terendah = $k;
}

function tarikh_ms($d) { return date('d M Y', strtotime($d)); }
function masa_ms($t)   { return date('h:i A', strtotime($t)); }
?>

<!DOCTYPE html><html class="light" lang="en" style=""><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>MKJFC Coach Portal - Elite Management</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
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
        }
        body {
            background-color: #f8f9fa;
            font-family: 'Inter', sans-serif;
        }
        .bento-grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 24px;
        }
        .stats-carousel {
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .stats-carousel::-webkit-scrollbar {
            display: none;
        }
    </style>
</head>
<body class="overflow-x-hidden">
<!-- Side Navigation Shell -->
<aside class="fixed left-0 top-0 h-screen w-[280px] bg-primary flex flex-col py-stack-lg z-50">
<div class="px-gutter mb-stack-lg">
<h1 class="font-headline-md text-headline-md font-bold text-white tracking-tight">MKJFC</h1>
<p class="text-white/60 font-label-sm text-label-sm uppercase tracking-widest">COACHING Management</p>
</div>
<nav class="flex-grow">
<ul class="space-y-1">
<li>
<a href="dashboard_coach.php" class="flex items-center gap-4 py-3 text-secondary-fixed font-bold border-l-4 border-secondary-fixed pl-4 font-label-md text-label-md transition-colors duration-200">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">dashboard</span>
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
<a href="attendance.php" class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 font-label-md text-label-md hover:bg-primary-container/50 transition-colors duration-200">
<span class="material-symbols-outlined">fact_check</span>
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
<!-- Main Content -->
<main class="ml-[280px] pt-[72px] p-gutter min-h-screen">
<!-- Dashboard Header -->
<div class="mb-stack-lg flex flex-col md:flex-row md:items-end justify-between gap-4">
<div>
<p class="text-primary font-bold text-label-md uppercase tracking-widest mb-1">ELITE COACH</p>
<h2 class="font-headline-lg text-headline-lg text-on-surface">Coach Dashboard</h2>
</div>
<div class="bg-secondary-container/20 border border-secondary p-4 rounded-lg flex items-center gap-4">
<div class="bg-secondary rounded p-2">
<span class="material-symbols-outlined text-white" data-icon="event">event</span>
</div>
<div>
<p class="text-label-sm text-secondary font-bold uppercase">Next Training Session</p>
<p class="font-headline-md text-label-md text-on-secondary-container"><?php
if ($seterusnya) {
    $hari = ($seterusnya['tarikh'] === date('Y-m-d')) ? 'Hari ini' : tarikh_ms($seterusnya['tarikh']);
    echo htmlspecialchars($hari . ', ' . masa_ms($seterusnya['masa_mula']) . ' • ' . $seterusnya['nama_padang']);
} else { echo 'Tiada sesi dijadualkan'; } ?></p>
</div>
</div>
</div>
<!-- Summary Cards -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-stack-md mb-stack-lg">
<div class="bg-surface-container-lowest border border-outline-variant p-6 rounded-lg hover:shadow-md transition-shadow">
<p class="text-outline text-label-sm font-bold uppercase mb-2">Total Players</p>
<div class="flex items-end justify-between">
<h3 class="font-display-lg text-headline-lg text-primary"><?= $jumlah_pemain ?></h3>
<span class="text-on-primary-container font-bold text-label-sm">+<?= $pemain_baru ?> minggu ini</span>
</div>
</div>
<div class="bg-surface-container-lowest border border-outline-variant p-6 rounded-lg">
<p class="text-outline text-label-sm font-bold uppercase mb-2">U8 Squad</p>
<div class="flex items-end justify-between">
<h3 class="font-display-lg text-headline-lg text-on-surface"><?= $kira['U8'] ?></h3>
<span class="material-symbols-outlined text-primary-fixed-dim" data-icon="stadium">stadium</span>
</div>
</div>
<div class="bg-surface-container-lowest border border-outline-variant p-6 rounded-lg">
<p class="text-outline text-label-sm font-bold uppercase mb-2">U10 Squad</p>
<div class="flex items-end justify-between">
<h3 class="font-display-lg text-headline-lg text-on-surface"><?= $kira['U10'] ?></h3>
<span class="material-symbols-outlined text-primary-fixed-dim" data-icon="stadium">stadium</span>
</div>
</div>
<div class="bg-surface-container-lowest border border-outline-variant p-6 rounded-lg">
<p class="text-outline text-label-sm font-bold uppercase mb-2">U12 Squad</p>
<div class="flex items-end justify-between">
<h3 class="font-display-lg text-headline-lg text-on-surface"><?= $kira['U12'] ?></h3>
<span class="material-symbols-outlined text-primary-fixed-dim" data-icon="stadium">stadium</span>
</div>
</div>
<div class="bg-surface-container-lowest border border-outline-variant p-6 rounded-lg">
<p class="text-outline text-label-sm font-bold uppercase mb-2">U15 Squad</p>
<div class="flex items-end justify-between">
<h3 class="font-display-lg text-headline-lg text-on-surface"><?= $kira['U15'] ?></h3>
<span class="material-symbols-outlined text-primary-fixed-dim" data-icon="stadium">stadium</span>
</div>
</div>
</div>
<div class="bento-grid">
<!-- Upcoming Training Schedule -->
<div class="col-span-12 lg:col-span-8 bg-surface-container-lowest border border-outline-variant rounded-lg p-6">
<div class="flex items-center justify-between mb-6">
<h4 class="font-headline-md text-headline-md text-on-surface">Upcoming Training Schedule</h4>
<a href="training_plan.php" class="text-primary font-label-md text-label-md hover:underline">View All</a>
</div>
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container text-outline">
<th class="px-4 py-3 font-label-md text-label-md first:rounded-l-lg">Date</th>
<th class="px-4 py-3 font-label-md text-label-md">Time</th>
<th class="px-4 py-3 font-label-md text-label-md">Activity Name</th>
<th class="px-4 py-3 font-label-md text-label-md last:rounded-r-lg">Age Group</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container">
<?php if (!$sesi): ?>
<tr><td colspan="4" class="px-4 py-6 text-center text-outline">Tiada sesi latihan akan datang.</td></tr>
<?php endif; ?>
<?php foreach ($sesi as $i => $x): ?>
<tr class="hover:bg-primary-fixed/5 transition-colors group">
<td class="px-4 py-4 font-body-md text-on-surface"><?= tarikh_ms($x['tarikh']) ?></td>
<td class="px-4 py-4 font-body-md text-on-surface-variant"><?= masa_ms($x['masa_mula']) ?></td>
<td class="px-4 py-4">
<div class="flex items-center gap-2">
<div class="w-2 h-2 rounded-full <?= $i % 2 ? 'bg-on-primary-container' : 'bg-secondary' ?>"></div>
<span class="font-body-md font-bold text-on-surface"><?= htmlspecialchars($x['modul'] ?: 'Sesi Latihan') ?></span>
</div>
</td>
<td class="px-4 py-4">
<span class="px-3 py-1 bg-surface-container text-on-surface-variant text-label-sm rounded-pill border border-outline-variant"><?= htmlspecialchars($x['kumpulan_umur']) ?> Squad</span>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<!-- Recent Attendance Summary -->
<div class="col-span-12 lg:col-span-4 flex flex-col gap-6">
<div class="bg-surface-container-lowest border border-outline-variant rounded-lg p-6 flex-1">
<h4 class="font-headline-md text-headline-md text-on-surface mb-6">Recent Attendance Summary</h4>
<div class="space-y-6">
<?php foreach (array_reverse($skuad) as $i => $k): $p = $hadir[$k]; ?>
<div>
<div class="flex justify-between items-center mb-2">
<span class="font-label-md text-on-surface"><?= $k ?> Squad</span>
<span class="font-label-md text-primary font-bold"><?= $p === null ? '-' : $p . '%' ?></span>
</div>
<div class="w-full bg-surface-container-high h-2 rounded-full overflow-hidden">
<div class="<?= ['bg-primary','bg-on-primary-container','bg-secondary','bg-outline'][$i] ?> h-full" style="width: <?= (int) $p ?>%"></div>
</div>
</div>
<?php endforeach; ?>
</div>
<div class="mt-8 pt-6 border-t border-outline-variant">
<div class="flex items-center gap-3">
<div class="w-10 h-10 rounded-full bg-error-container/20 flex items-center justify-center">
<span class="material-symbols-outlined text-error" data-icon="report_problem">report_problem</span>
</div>
<div>
<p class="text-label-sm font-bold text-on-surface"><?= $terendah ? "Amaran Kehadiran Rendah" : "Kehadiran Stabil" ?></p>
<p class="text-label-sm text-outline"><?= $terendah ? htmlspecialchars($terendah) . " Squad: kehadiran " . $hadir[$terendah] . "% (30 hari lepas)" : "Kehadiran semua kumpulan baik" ?></p>
</div>
</div>
</div>
</div>
<!-- Quick Access Buttons -->

</div>
</div>
</div>
<!-- Team News / Activity Feed -->
<div class="mt-stack-lg">


</div>
</main>
<script>
        // Simple micro-interaction for active states
        document.querySelectorAll('nav a, button').forEach(el => {
            el.addEventListener('mousedown', () => {
                el.classList.add('active:opacity-90', 'active:scale-95', 'transition-all');
            });
        });

        // Search bar focus effect
        const searchInput = document.querySelector('input[type="text"]');
        if (searchInput) searchInput.addEventListener('focus', () => {
            searchInput.parentElement.classList.add('ring-2', 'ring-primary/20');
        });
        if (searchInput) searchInput.addEventListener('blur', () => {
            searchInput.parentElement.classList.remove('ring-2', 'ring-primary/20');
        });
    </script>


</body></html>