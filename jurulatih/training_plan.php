<?php
require '../includes/auth.php';
require '../config/db.php';
require '../includes/csrf.php';
wajib_login('jurulatih');

$id_jl = (int) $_SESSION['id'];


$katalog = [
    ['Physical Fitness',      'Agility, Sprinting, Plyometrics',        'fitness_center'],
    ['Dynamic Warm-up',       'Mobility, Light cardio, Activation',     'hot_tub'],
    ['Ball Control',          'Dribbling, Close touch, Juggling',       'sports_soccer'],
    ['Passing Drill',         'One-touch, Accuracy, Long passing',      'swap_horiz'],
    ['Shooting & Finishing',  'Volleys, Penalties, Clinical finishing', 'track_changes'],
    ['Tactical Small Sided',  '5v5 Positional focus, Scrimmage',        'grid_view'],
];

$stmt = $conn->prepare("SELECT * FROM tbl_jadual_latihan
    WHERE id_jurulatih = ? AND tarikh >= CURDATE() AND status <> 'Cancelled'
    ORDER BY tarikh, masa_mula");
$stmt->bind_param("i", $id_jl);
$stmt->execute();
$jadual = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);


$ids = array_column($jadual, 'id_jadual');
$dipilih_id = (int) ($_GET['id'] ?? 0);
if (!in_array($dipilih_id, $ids)) {
    $dipilih_id = ($_SERVER['REQUEST_METHOD'] === 'POST' || !$ids) ? 0 : (int) $ids[0];
}
$dipilih = null;
foreach ($jadual as $j) {
    if ((int) $j['id_jadual'] === $dipilih_id) $dipilih = $j;
}


$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_semak()) {
        $error = 'Sesi tamat. Sila muat semula halaman dan cuba lagi.';
    } elseif (!$dipilih) {
        $error = 'Sesi latihan tidak sah.';
    } else {

        $dipilih_modul = [];
        foreach ((array) ($_POST['modul'] ?? []) as $idx) {
            if (isset($katalog[(int) $idx])) $dipilih_modul[(int) $idx] = $katalog[(int) $idx];
        }
        $nota = trim($_POST['nota'] ?? '');
        $nota = preg_match('/^.{0,2000}/su', $nota, $m) ? $m[0] : '';

        $conn->begin_transaction();
        try {
            $del = $conn->prepare("DELETE FROM tbl_modul_latihan WHERE id_jadual = ?");
            $del->bind_param("i", $dipilih_id);
            $del->execute();

            $ins = $conn->prepare("INSERT INTO tbl_modul_latihan (id_jadual, nama_modul, penerangan) VALUES (?, ?, ?)");
            foreach ($dipilih_modul as $mod) {
                $ins->bind_param("iss", $dipilih_id, $mod[0], $mod[1]);
                $ins->execute();
            }

            $upd = $conn->prepare("UPDATE tbl_jadual_latihan SET nota = ? WHERE id_jadual = ? AND id_jurulatih = ?");
            $upd->bind_param("sii", $nota, $dipilih_id, $id_jl);
            $upd->execute();

            $conn->commit();
            header("Location: training_plan.php?id=" . $dipilih_id . "&simpan=ok");
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            $error = 'Gagal menyimpan rancangan latihan. Sila cuba lagi.';
        }
    }
}
$simpan_ok = (($_GET['simpan'] ?? '') === 'ok');

    
$modul_sedia = [];
if ($dipilih) {
    $stmt = $conn->prepare("SELECT nama_modul FROM tbl_modul_latihan WHERE id_jadual = ?");
    $stmt->bind_param("i", $dipilih_id);
    $stmt->execute();
    $modul_sedia = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'nama_modul');
}
$nota_sedia = $dipilih['nota'] ?? '';
$warna_tepi = ['border-l-primary', 'border-l-secondary', 'border-l-outline'];
?>

<!DOCTYPE html><html class="light" lang="ms"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Training Plan | MKJFC Coach Portal</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<style>
        body { font-family: 'Inter', sans-serif; }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            display: inline-block;
            line-height: 1;
            text-transform: none;
            letter-spacing: normal;
            word-wrap: normal;
            white-space: nowrap;
            direction: ltr;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #e1e3e4;
            border-radius: 10px;
        }
        .activity-card:hover .checkbox-marker {
            border-color: #003527;
        }
    </style>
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
</head>
<body class="bg-background text-on-surface">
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
<a href="attendance.php" class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 font-label-md text-label-md hover:bg-primary-container/50 transition-colors duration-200">
<span class="material-symbols-outlined">fact_check</span>
<span>Attendance</span>
</a>
</li>
<li>
<a href="training_plan.php" class="flex items-center gap-4 py-3 text-secondary-fixed font-bold border-l-4 border-secondary-fixed pl-4 font-label-md text-label-md transition-colors duration-200">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">fitness_center</span>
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
<main class="ml-[280px] pt-header-height min-h-screen">
<h1 class="font-headline-md text-headline-md text-on-surface">Training Plan</h1>
<div class="p-margin-desktop grid grid-cols-12 gap-gutter">
<!-- Left Panel: Read-only Training Schedule -->
<div class="col-span-12 lg:col-span-4 space-y-gutter">
<div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-stack-lg">
<div class="flex items-center justify-between mb-stack-lg">
<h3 class="font-headline-md text-headline-md text-on-surface">Schedule</h3>
<span class="bg-primary-fixed text-on-primary-fixed px-3 py-1 rounded-full font-label-sm text-label-sm"><?= date('F Y') ?></span>
</div>
<div class="space-y-stack-md max-h-[calc(100vh-320px)] overflow-y-auto pr-2 custom-scrollbar">
<?php if (!$jadual): ?>
<p class="text-outline text-body-md p-4">Tiada sesi latihan akan datang. Sesi dijadualkan oleh Pengurusan.</p>
<?php endif; ?>
<?php foreach ($jadual as $n => $j): $aktif = ((int) $j['id_jadual'] === $dipilih_id); ?>
<a href="training_plan.php?id=<?= (int) $j['id_jadual'] ?>" class="block">
<?php if ($aktif): ?>
<div class="p-4 border-2 border-primary rounded-lg bg-primary-container/5 transition-colors cursor-default relative overflow-hidden">
<div class="absolute top-0 right-0 bg-primary text-white px-2 py-1 text-[10px] font-bold uppercase">Active Selection</div>
<div class="flex justify-between items-start mb-2">
<span class="font-label-md text-label-md text-primary font-bold"><?= strtoupper(date('D, M d', strtotime($j['tarikh']))) ?></span>
<span class="material-symbols-outlined text-primary" data-icon="check_circle" style="font-variation-settings: 'FILL' 1;">check_circle</span>
</div>
<?php else: ?>
<div class="p-4 border border-outline-variant rounded-lg bg-surface hover:bg-surface-container-low transition-colors cursor-pointer group border-l-4 <?= $warna_tepi[$n % 3] ?>">
<div class="flex justify-between items-start mb-2">
<span class="font-label-md text-label-md text-on-surface font-bold"><?= strtoupper(date('D, M d', strtotime($j['tarikh']))) ?></span>
<span class="material-symbols-outlined text-outline group-hover:text-primary transition-colors" data-icon="event">event</span>
</div>
<?php endif; ?>
<p class="font-body-md text-body-md text-on-surface-variant font-medium">Latihan <?= htmlspecialchars($j['kumpulan_umur']) ?></p>
<div class="mt-3 flex items-center space-x-4 text-outline font-label-sm text-label-sm">
<div class="flex items-center">
<span class="material-symbols-outlined text-[16px] mr-1" data-icon="schedule">schedule</span>
<?= date('H:i', strtotime($j['masa_mula'])) ?> - <?= date('H:i', strtotime($j['masa_tamat'])) ?>
</div>
<div class="flex items-center">
<span class="material-symbols-outlined text-[16px] mr-1" data-icon="location_on">location_on</span>
<?= htmlspecialchars($j['nama_padang']) ?>
</div>
</div>
</div>
</a>
<?php endforeach; ?>
</div>
</div>
<!-- Session Context Card -->
<div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-stack-lg">
<div class="flex items-center gap-2 mb-stack-lg">
<span class="material-symbols-outlined text-primary" data-icon="sports_soccer">sports_soccer</span>
<h3 class="font-headline-md text-headline-md text-on-surface">Perlawanan Akan Datang (Friendly)</h3>
</div>
<form class="space-y-4" id="friendlyMatchForm">
<div>
<label class="block font-label-sm text-label-sm text-outline uppercase mb-2 tracking-wider" for="friendlyMatchName">Nama Perlawanan</label>
<input class="w-full p-3 bg-surface border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-body-md" id="friendlyMatchName" placeholder="cth: MKJFC vs Elite United" required="" type="text"/>
</div>
<div class="grid grid-cols-2 gap-4">
<div>
<label class="block font-label-sm text-label-sm text-outline uppercase mb-2 tracking-wider" for="friendlyDate">Tarikh</label>
<input class="w-full p-3 bg-surface border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-body-md" id="friendlyDate" required="" type="date"/>
</div>
<div>
<label class="block font-label-sm text-label-sm text-outline uppercase mb-2 tracking-wider">Hari</label>
<div class="w-full p-3 bg-surface-container rounded-lg text-body-md text-on-surface-variant font-medium" id="friendlyDayDisplay">—</div>
</div>
</div>
<div>
<label class="block font-label-sm text-label-sm text-outline uppercase mb-2 tracking-wider" for="friendlyTime">Masa</label>
<input class="w-full p-3 bg-surface border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-body-md" id="friendlyTime" required="" type="time"/>
</div>
<div>
<label class="block font-label-sm text-label-sm text-outline uppercase mb-2 tracking-wider" for="friendlyVenue">Tempat</label>
<input class="w-full p-3 bg-surface border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-body-md" id="friendlyVenue" placeholder="cth: Main Stadium" required="" type="text"/>
</div>
<button class="w-full py-3 bg-primary text-white font-label-md text-label-md rounded-lg shadow-sm hover:opacity-90 transition-all active:scale-95 flex items-center justify-center gap-2" type="submit">
<span class="material-symbols-outlined" data-icon="sports">sports</span>
                            Buat Lineup &amp; Taktik
                        </button>
</form>
</div>
</div>
<!-- Right Panel: Session Planning -->
<div class="col-span-12 lg:col-span-8 space-y-gutter">
<div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-stack-lg h-full flex flex-col">
<div class="flex flex-col md:flex-row md:items-center justify-between mb-stack-lg gap-4">
<div>
<h3 class="font-headline-md text-headline-md text-on-surface">Plan Session Activities</h3>
<p class="text-on-surface-variant font-body-md text-body-md"><?= $dipilih ? date('D, M d', strtotime($dipilih['tarikh'])) . ' • ' . date('H:i', strtotime($dipilih['masa_mula'])) . ' • ' . htmlspecialchars($dipilih['nama_padang']) . ' • ' . htmlspecialchars($dipilih['kumpulan_umur']) : 'Tiada sesi dipilih' ?></p>
</div>

</div>
<?php if ($error): ?>
<div class="mb-stack-lg bg-error-container text-on-error-container px-6 py-4 rounded-xl"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (!$dipilih): ?>
<div class="p-10 text-center text-outline">Pilih satu sesi latihan di sebelah kiri untuk merancang aktiviti.</div>
<?php else: ?>
<form method="post" action="" class="flex-1 flex flex-col" id="planForm">
<?= csrf_field() ?>
<!-- Activities Checklist Section -->
<div class="mb-stack-lg">
<label class="block font-label-sm text-label-sm text-outline uppercase mb-stack-md tracking-wider">Select Training Modules</label>
<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
<?php foreach ($katalog as $idx => $mod): $ditanda = in_array($mod[0], $modul_sedia); ?>
<label class="activity-card group cursor-pointer flex items-center p-4 border rounded-lg hover:border-primary hover:bg-primary/5 transition-all <?= $ditanda ? 'border-primary bg-primary/5' : 'border-outline-variant' ?>">
<input class="hidden peer" type="checkbox" name="modul[]" value="<?= $idx ?>" <?= $ditanda ? 'checked' : '' ?>>
<div class="checkbox-marker w-6 h-6 border-2 border-outline-variant rounded flex items-center justify-center mr-4 peer-checked:bg-primary peer-checked:border-primary transition-colors">
<span class="material-symbols-outlined text-white text-[16px] hidden peer-checked:block" data-icon="check" style="font-variation-settings: 'FILL' 1;">check</span>
</div>
<div class="flex-1">
<p class="font-label-md text-label-md text-on-surface group-hover:text-primary"><?= htmlspecialchars($mod[0]) ?></p>
<p class="text-[11px] text-outline"><?= htmlspecialchars($mod[1]) ?></p>
</div>
<span class="material-symbols-outlined text-outline group-hover:text-primary transition-colors" data-icon="<?= $mod[2] ?>"><?= $mod[2] ?></span>
</label>
<?php endforeach; ?>
</div>
</div>
<!-- Training Notes -->
<div class="flex-1 flex flex-col mb-stack-lg">
<label class="block font-label-sm text-label-sm text-outline uppercase mb-stack-md tracking-wider" for="training-notes">Coach's Training Notes</label>
<textarea class="w-full flex-1 p-4 bg-surface border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary text-body-md resize-none" id="training-notes" name="nota" maxlength="2000" placeholder="Enter specific instructions, individual player focuses, or logistical requirements..." rows="6"><?= htmlspecialchars($nota_sedia) ?></textarea>
</div>
<!-- Save Action -->
<div class="flex items-center justify-between pt-stack-lg border-t border-outline-variant">
<div class="flex items-center text-outline">
<span class="material-symbols-outlined mr-2" data-icon="cloud_done">cloud_done</span>
<span class="font-label-sm text-label-sm">Perubahan disimpan dalam pangkalan data kelab</span>
</div>
<div class="flex space-x-4">
<a href="training_plan.php?id=<?= $dipilih_id ?>" class="px-6 py-3 border border-primary text-primary font-label-md text-label-md rounded-lg hover:bg-primary/5 transition-all active:scale-95">
Reset Changes
</a>
<button type="submit" class="px-8 py-3 bg-primary text-white font-label-md text-label-md rounded-lg shadow-sm hover:opacity-90 transition-all active:scale-95 flex items-center" id="save-btn">
<span class="material-symbols-outlined mr-2" data-icon="save">save</span>
Save Training Plan
</button>
</div>
</div>
</form>
<?php endif; ?>
</div>
</div>
</div>
</main>
<!-- Success Toast (Hidden by default) -->
<div class="fixed bottom-margin-desktop right-margin-desktop bg-primary text-white px-6 py-4 rounded-xl shadow-2xl flex items-center space-x-3 transform translate-y-24 opacity-0 transition-all duration-500 z-[100]" id="success-toast">
<span class="material-symbols-outlined bg-white/20 rounded-full p-1" data-icon="check_circle" style="font-variation-settings: &quot;FILL&quot; 1;">check_circle</span>
<div>
<p class="font-bold text-label-md">Plan Saved Successfully</p>
<p class="text-[12px] opacity-80">Rancangan latihan <?= $dipilih ? htmlspecialchars(date('d M', strtotime($dipilih['tarikh']))) : '' ?> telah dikemas kini.</p>
</div>
</div>
<script>
        const toast = document.getElementById('success-toast');
        <?php if ($simpan_ok): ?>
        toast.classList.remove('translate-y-24', 'opacity-0');
        setTimeout(() => toast.classList.add('translate-y-24', 'opacity-0'), 3000);
        <?php endif; ?>

        // Animasi butang semasa menyimpan
        const planForm = document.getElementById('planForm');
        if (planForm) {
            planForm.addEventListener('submit', () => {
                document.getElementById('save-btn').innerHTML = '<span class="material-symbols-outlined mr-2 animate-spin">sync</span> Saving...';
            });
        }

        // Simple checkbox visual state persistence
        document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const parent = this.closest('.activity-card');
                if (this.checked) {
                    parent.classList.add('border-primary', 'bg-primary/5');
                    parent.classList.remove('border-outline-variant');
                } else {
                    parent.classList.remove('border-primary', 'bg-primary/5');
                    parent.classList.add('border-outline-variant');
                }
            });
        });
        // Friendly Match Form -> redirects to Line-up & Tactical with the match
        // details carried over as URL params, so the coach lands straight on the
        // pitch builder for that specific fixture.
        const dayNamesMY = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu'];
        const friendlyDateInput = document.getElementById('friendlyDate');
        const friendlyDayDisplay = document.getElementById('friendlyDayDisplay');

        if (friendlyDateInput) {
            friendlyDateInput.addEventListener('change', () => {
                if (!friendlyDateInput.value) {
                    friendlyDayDisplay.textContent = '—';
                    return;
                }
                const d = new Date(friendlyDateInput.value + 'T00:00:00');
                friendlyDayDisplay.textContent = dayNamesMY[d.getDay()];
            });
        }

        const friendlyMatchForm = document.getElementById('friendlyMatchForm');
        if (friendlyMatchForm) {
            friendlyMatchForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const match = document.getElementById('friendlyMatchName').value.trim();
                const date = friendlyDateInput.value;
                const time = document.getElementById('friendlyTime').value;
                const venue = document.getElementById('friendlyVenue').value.trim();
                const day = friendlyDayDisplay.textContent !== '—' ? friendlyDayDisplay.textContent : '';

                if (!match || !date || !time || !venue) return;

                const params = new URLSearchParams({ match, date, day, time, venue });
                window.location.href = `lineup_tactical.php?${params.toString()}`;
            });
        }
    </script>

</body></html>