<?php
require '../includes/auth.php';
require '../config/db.php';
wajib_login('jurulatih');

// ---- Tapis ikut kumpulan umur (daripada URL: ?umur=U12) ----
$umur = $_GET['umur'] ?? 'All';
$senarai_umur = ['U8', 'U10', 'U12', 'U15'];

if (in_array($umur, $senarai_umur)) {
    $stmt = $conn->prepare("SELECT * FROM tbl_pemain WHERE kumpulan_umur = ? ORDER BY nama");
    $stmt->bind_param("s", $umur);
} else {
    $umur = 'All';
    $stmt = $conn->prepare("SELECT * FROM tbl_pemain ORDER BY nama");
}
$stmt->execute();
$pemain = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ---- Kad statistik (ikut kumpulan umur yang dipilih) ----
$jumlah = 0; $bil_aktif = 0; $cedera = 0;
if ($umur === 'All') {
    $r = $conn->query("SELECT status, COUNT(*) AS n FROM tbl_pemain GROUP BY status");
} else {
    $st = $conn->prepare("SELECT status, COUNT(*) AS n FROM tbl_pemain WHERE kumpulan_umur = ? GROUP BY status");
    $st->bind_param("s", $umur);
    $st->execute();
    $r = $st->get_result();
}
while ($row = $r->fetch_assoc()) {
    $jumlah += (int) $row['n'];
    if ($row['status'] === 'Active')  $bil_aktif  = (int) $row['n'];
    if ($row['status'] === 'Injured') $cedera = (int) $row['n'];
}
$tiada = $jumlah - $bil_aktif - $cedera;   // Suspended, Inactive dan lain-lain

// ---- Warna label status ----
$kelas_status = [
    'Active'    => 'active-pill',
    'Injured'   => 'injured-pill',
    'Suspended' => 'away-pill',
];
?>


<!DOCTYPE html><html lang="ms" class="light"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet"><script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script><script id="tailwind-config">try{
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
    }catch(_e){}</script><meta charset="utf-8"></head><body class="bg-background text-on-surface antialiased overflow-x-hidden">
<!-- Side Navigation Shell -->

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
<a href="player_list.php" class="flex items-center gap-4 py-3 text-secondary-fixed font-bold border-l-4 border-secondary-fixed pl-4 font-label-md text-label-md transition-colors duration-200">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">group</span>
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
<!-- Main Content Canvas-->
<main class="ml-[280px] mt-[72px] p-8 min-h-[calc(100vh-72px)] bg-background">
<div class="max-w-7xl mx-auto space-y-8">
<!-- Page Header & Filters -->
<div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
<div class="space-y-1">
<h2 class="font-headline-lg text-headline-lg text-on-surface">Player List</h2>

</div>
<div class="flex items-center gap-2 bg-surface-container rounded-lg p-1">
<?php foreach (['All', 'U8', 'U10', 'U12', 'U15'] as $u):
    $kelas = ($u === $umur)
        ? 'px-4 py-2 font-label-md text-label-md bg-white text-primary font-bold rounded shadow-sm'
        : 'px-4 py-2 font-label-md text-label-md text-on-surface-variant hover:text-primary transition-colors';
    $href = ($u === 'All') ? 'player_list.php' : 'player_list.php?umur=' . $u; ?>
<a href="<?= $href ?>" class="<?= $kelas ?>"><?= $u ?></a>
<?php endforeach; ?>
</div>
</div>
<!-- Stats Overview (Bento Style) -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-6">
<div class="bg-white p-6 rounded-xl border border-outline-variant flex items-center gap-4">
<div class="w-12 h-12 rounded-lg bg-primary-container/10 flex items-center justify-center text-primary">
<span class="material-symbols-outlined" style="font-variation-settings: &quot;FILL&quot; 1;">groups</span>
</div>
<div>
<p class="text-on-surface-variant font-label-sm text-label-sm uppercase">Total Players</p>
<p class="text-headline-md font-headline-md text-primary"><?= $jumlah ?></p>
</div>
</div>
<div class="bg-white p-6 rounded-xl border border-outline-variant flex items-center gap-4">
<div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center text-green-700">
<span class="material-symbols-outlined" style="font-variation-settings: &quot;FILL&quot; 1;">check_circle</span>
</div>
<div>
<p class="text-on-surface-variant font-label-sm text-label-sm uppercase">Active</p>
<p class="text-headline-md font-headline-md text-primary"><?= $bil_aktif ?></p>
</div>
</div>
<div class="bg-white p-6 rounded-xl border border-outline-variant flex items-center gap-4">
<div class="w-12 h-12 rounded-lg bg-red-100 flex items-center justify-center text-red-700">
<span class="material-symbols-outlined" style="font-variation-settings: &quot;FILL&quot; 1;">medical_services</span>
</div>
<div>
<p class="text-on-surface-variant font-label-sm text-label-sm uppercase">Injured</p>
<p class="text-headline-md font-headline-md text-primary"><?= $cedera ?></p>
</div>
</div>
<div class="bg-white p-6 rounded-xl border border-outline-variant flex items-center gap-4">
<div class="w-12 h-12 rounded-lg bg-amber-100 flex items-center justify-center text-amber-700">
<span class="material-symbols-outlined" style="font-variation-settings: &quot;FILL&quot; 1;">event_busy</span>
</div>
<div>
<p class="text-on-surface-variant font-label-sm text-label-sm uppercase">Unavailable</p>
<p class="text-headline-md font-headline-md text-primary"><?= $tiada ?></p>
</div>
</div>
</div>
<!-- Table Container -->
<div class="bg-white rounded-xl border border-outline-variant overflow-hidden shadow-sm">
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-low border-b border-outline-variant">
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Player ID</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Name</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Age Group</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Position</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider text-center">Jersey</th>
<th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Status</th>
</tr>
</thead>
<tbody class="divide-y divide-outline-variant/30">
<?php if (!$pemain): ?>
<tr><td colspan="6" class="px-6 py-8 text-center text-outline">Tiada pemain dijumpai.</td></tr>
<?php endif; ?>

<?php foreach ($pemain as $p): ?>
<tr class="hover:bg-primary/5 transition-colors group">
<td class="px-6 py-4 font-body-md text-body-md text-on-surface-variant">#MK-<?= str_pad($p['id_pemain'], 4, '0', STR_PAD_LEFT) ?></td>
<td class="px-6 py-4">
<div class="flex items-center gap-3">
<div class="w-10 h-10 rounded-full overflow-hidden bg-surface-container">
<img class="w-full h-full object-cover" src="https://ui-avatars.com/api/?background=e5e7eb&color=6b7280&name=<?= urlencode($p['nama']) ?>">
</div>
<div>
<p class="font-label-md text-label-md text-on-surface font-bold"><?= htmlspecialchars($p['nama']) ?></p>
</div>
</div>
</td>
<td class="px-6 py-4 font-body-md text-body-md"><?= htmlspecialchars($p['kumpulan_umur']) ?></td>
<td class="px-6 py-4">
<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-surface-container text-on-surface-variant"><?= htmlspecialchars($p['posisi']) ?></span>
</td>
<td class="px-6 py-4 font-bold text-headline-md text-primary text-center"><?= $p['no_jersi'] !== null ? str_pad((int) $p['no_jersi'], 2, '0', STR_PAD_LEFT) : '-' ?></td>
<td class="px-6 py-4">
<span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold <?= $kelas_status[$p['status']] ?? 'away-pill' ?>">
<span class="w-1.5 h-1.5 rounded-full bg-current"></span>
<?= htmlspecialchars($p['status']) ?>
</span>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<!-- Ringkasan bilangan -->
<div class="px-6 py-4 bg-surface-container-low flex items-center justify-between border-t border-outline-variant">
<p class="font-label-sm text-label-sm text-on-surface-variant">Menunjukkan <?= count($pemain) ?> pemain<?= $umur !== 'All' ? ' (' . htmlspecialchars($umur) . ')' : '' ?></p>
</div>
</div>
<!-- Additional Tactical Insight Card (Glassmorphism concept) -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-8">


</div>
</div>
</main>
<!-- Floating Action Button -->

<script>
        // Smooth scroll ke atas
function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });
}

// Smooth scroll ke bawah
function scrollToBottom() {
    window.scrollTo({
        top: document.documentElement.scrollHeight,
        behavior: "smooth"
    });
}
    </script>

</body></html>