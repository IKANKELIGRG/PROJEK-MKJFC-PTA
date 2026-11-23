<?php
require '../includes/auth.php';
require '../config/db.php';
require '../includes/csrf.php';
wajib_login('jurulatih');

$id_jl = (int) $_SESSION['id'];
$senarai_umur = ['U8', 'U10', 'U12', 'U15'];

// Lima kemahiran: nama lajur dalam tbl_statistik => label paparan
$kemahiran = [
    'shooting'     => 'Shooting Precision',
    'passing'      => 'Passing Range',
    'ball_control' => 'Ball Control & Dribbling',
    'tactical'     => 'Tactical Awareness',
    'stamina'      => 'Stamina & Agility',
];

// Had nilai antara $min dan $max (untuk input daripada borang)
function klip($v, $min, $max) { return max($min, min($max, (int) $v)); }

// Gred keseluruhan daripada purata lima kemahiran
function gred($purata) {
    if ($purata <= 0)   return ['-',  'Belum dinilai'];
    if ($purata >= 4.6) return ['A+', 'Top Tier Prospect (Elite Squad)'];
    if ($purata >= 4.2) return ['A',  'Top Tier Prospect (Elite Squad)'];
    if ($purata >= 3.8) return ['A-', 'Top Tier Prospect (Elite Squad)'];
    if ($purata >= 3.4) return ['B+', 'Strong Contributor (First Team)'];
    if ($purata >= 3.0) return ['B',  'Solid Contributor (First Team)'];
    if ($purata >= 2.6) return ['B-', 'Developing Player (Rotation Squad)'];
    if ($purata >= 2.2) return ['C+', 'Developing Talent (Academy Focus)'];
    if ($purata >= 1.8) return ['C',  'Developing Talent (Academy Focus)'];
    return ['D', 'Needs Improvement (Academy Focus)'];
}

// ---- 1. Penapis skuad (URL: ?umur=U12) ----
$umur = $_GET['umur'] ?? 'ALL';
if (!in_array($umur, $senarai_umur)) $umur = 'ALL';

// ---- 2. Senarai pemain aktif untuk dropdown ----
if ($umur === 'ALL') {
    $senarai = $conn->query("SELECT id_pemain, nama, posisi, no_jersi, kumpulan_umur
        FROM tbl_pemain WHERE status = 'Active' ORDER BY kumpulan_umur, nama")->fetch_all(MYSQLI_ASSOC);
} else {
    $stmt = $conn->prepare("SELECT id_pemain, nama, posisi, no_jersi, kumpulan_umur
        FROM tbl_pemain WHERE status = 'Active' AND kumpulan_umur = ? ORDER BY nama");
    $stmt->bind_param("s", $umur);
    $stmt->execute();
    $senarai = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// ---- 3. Pemain yang dipilih (URL: ?pemain=6) ----
$ids = array_column($senarai, 'id_pemain');
$pin = (int) ($_GET['pemain'] ?? 0);
if (!in_array($pin, $ids)) {
    // semasa menyimpan (POST), pemain tak sah ditolak; semasa melihat, guna pemain pertama
    $pin = ($_SERVER['REQUEST_METHOD'] === 'POST' || !$ids) ? 0 : (int) $ids[0];
}
$pemain = null;
foreach ($senarai as $p) {
    if ((int) $p['id_pemain'] === $pin) $pemain = $p;
}

// ---- 4. Simpan statistik (borang POST) ----
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_semak()) {
        $error = 'Sesi tamat. Sila muat semula halaman dan cuba lagi.';
    } elseif (!$pemain) {
        $error = 'Pemain tidak sah.';
    } else {
        $perlawanan = klip($_POST['perlawanan'] ?? 0, 0, 9999);
        $gol        = klip($_POST['gol'] ?? 0, 0, 9999);
        $assist     = klip($_POST['assist'] ?? 0, 0, 9999);
        $nilai = [];
        foreach ($kemahiran as $k => $label) $nilai[$k] = klip($_POST[$k] ?? 0, 0, 5);

        $had = function ($nama) {   // teks, maksimum 1000 aksara
            $t = trim($_POST[$nama] ?? '');
            return preg_match('/^.{0,1000}/su', $t, $m) ? $m[0] : '';
        };
        $kekuatan = $had('kekuatan');
        $kelemahan = $had('kelemahan');
        $komen = $had('komen');

        try {
            // Satu baris untuk satu pemain: kalau dah ada UPDATE, kalau belum INSERT
            $stmt = $conn->prepare("SELECT id_statistik FROM tbl_statistik WHERE id_pemain = ? LIMIT 1");
            $stmt->bind_param("i", $pin);
            $stmt->execute();
            $ada = $stmt->get_result()->fetch_assoc();

            if ($ada) {
                $stmt = $conn->prepare("UPDATE tbl_statistik SET id_jurulatih = ?, perlawanan = ?, gol = ?, assist = ?,
                    shooting = ?, passing = ?, ball_control = ?, tactical = ?, stamina = ?,
                    kekuatan = ?, kelemahan = ?, komen_jurulatih = ?, tarikh_kemaskini = CURDATE()
                    WHERE id_statistik = ?");
                $stmt->bind_param("iiiiiiiiisssi", $id_jl, $perlawanan, $gol, $assist,
                    $nilai['shooting'], $nilai['passing'], $nilai['ball_control'], $nilai['tactical'], $nilai['stamina'],
                    $kekuatan, $kelemahan, $komen, $ada['id_statistik']);
            } else {
                $stmt = $conn->prepare("INSERT INTO tbl_statistik (id_pemain, id_jurulatih, perlawanan, gol, assist,
                    shooting, passing, ball_control, tactical, stamina, kekuatan, kelemahan, komen_jurulatih, tarikh_kemaskini)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())");
                $stmt->bind_param("iiiiiiiiiisss", $pin, $id_jl, $perlawanan, $gol, $assist,
                    $nilai['shooting'], $nilai['passing'], $nilai['ball_control'], $nilai['tactical'], $nilai['stamina'],
                    $kekuatan, $kelemahan, $komen);
            }
            $stmt->execute();
            header("Location: player_statistik.php?umur=" . urlencode($umur) . "&pemain=" . $pin . "&simpan=ok");
            exit;
        } catch (Throwable $e) {
            $error = 'Gagal menyimpan statistik. Sila cuba lagi.';
        }
    }
}
$simpan_ok = (($_GET['simpan'] ?? '') === 'ok');

// ---- 5. Statistik pemain tu (mungkin belum ada baris langsung) ----
$stat = [];
$peratus_hadir = 0;
if ($pemain) {
    $stmt = $conn->prepare("SELECT * FROM tbl_statistik WHERE id_pemain = ?");
    $stmt->bind_param("i", $pin);
    $stmt->execute();
    $stat = $stmt->get_result()->fetch_assoc() ?: [];

    // Kehadiran dikira daripada tbl_kehadiran
    $stmt = $conn->prepare("SELECT COUNT(*) AS jumlah, SUM(status = 'Present') AS hadir FROM tbl_kehadiran WHERE id_pemain = ?");
    $stmt->bind_param("i", $pin);
    $stmt->execute();
    $kh = $stmt->get_result()->fetch_assoc();
    $peratus_hadir = $kh['jumlah'] ? (int) round(100 * $kh['hadir'] / $kh['jumlah']) : 0;
}

// ---- 6. Nilai yang dikira ----
$jml_perlawanan = (int) ($stat['perlawanan'] ?? 0);
$jml_gol        = (int) ($stat['gol'] ?? 0);
$jml_assist     = (int) ($stat['assist'] ?? 0);
$gol_per_match  = $jml_perlawanan > 0 ? number_format($jml_gol / $jml_perlawanan, 2) : '0.00';

$jumlah_nilai = 0;
foreach ($kemahiran as $k => $label) $jumlah_nilai += (int) ($stat[$k] ?? 0);
[$gred, $tagline] = gred($jumlah_nilai / count($kemahiran));
$tarikh_kemaskini = !empty($stat['tarikh_kemaskini']) ? date('M d, Y', strtotime($stat['tarikh_kemaskini'])) : 'Belum dikemas kini';
?>

<!DOCTYPE html><html class="light" lang="ms"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>MKJFC | Player Statistics &amp; Development</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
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
        .active-pill {
            background: linear-gradient(90deg, rgba(255, 224, 136, 0.1) 0%, rgba(255, 224, 136, 0) 100%);
        }
        body { font-family: 'Inter', sans-serif; }
        .rating-segment {
            cursor: pointer;
            transition: background-color 0.2s ease, transform 0.15s ease;
        }
        .rating-segment:hover {
            transform: scaleY(1.15);
        }
        .squad-filter-btn {
            transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
        }
    </style>
</head>
<body class="bg-background text-on-background">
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
<a href="training_plan.php" class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 font-label-md text-label-md hover:bg-primary-container/50 transition-colors duration-200">
<span class="material-symbols-outlined">fitness_center</span>
<span>Training Plan</span>
</a>
</li>
<li>
<a href="player_statistik.php" class="flex items-center gap-4 py-3 text-secondary-fixed font-bold border-l-4 border-secondary-fixed pl-4 font-label-md text-label-md transition-colors duration-200">
<span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">leaderboard</span>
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
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-header-height bg-surface-container-lowest flex justify-between items-center px-gutter border-b border-outline-variant z-40">
<div class="flex items-center gap-2" id="squadFilterGroup">
<?php foreach (array_merge(['ALL'], $senarai_umur) as $u):
    $kelas_f = ($u === $umur)
        ? 'squad-filter-btn bg-primary text-white border border-primary px-4 py-2 rounded-lg text-label-md'
        : 'squad-filter-btn bg-surface border border-outline-variant px-4 py-2 rounded-lg text-label-md hover:bg-surface-container-low'; ?>
<a href="player_statistik.php<?= $u === 'ALL' ? '' : '?umur=' . $u ?>" class="<?= $kelas_f ?>"><?= $u ?></a>
<?php endforeach; ?>
</div>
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
</header>
<!-- Main Content Area -->
<main class="ml-[280px] min-h-screen">
<!-- Canvas Content -->
<div class="pt-[104px] px-gutter pb-stack-lg space-y-stack-lg">
<?php if ($error): ?>
<div class="bg-error-container text-on-error-container px-6 py-4 rounded-xl"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (!$pemain): ?>
<div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-10 text-center text-outline">
Tiada pemain aktif<?= $umur !== 'ALL' ? ' dalam kumpulan ' . htmlspecialchars($umur) : '' ?>.
</div>
<?php else: ?>
<form method="post" action="" id="statForm" class="space-y-stack-lg">
<?= csrf_field() ?>
<!-- Player Summary Bento Grid -->
<div class="grid grid-cols-12 gap-stack-md">
<!-- Profile Identity Card -->
<div class="col-span-4 bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col gap-4">
<div class="flex items-center gap-6">
<div class="w-32 h-32 rounded-xl overflow-hidden border-2 border-secondary-fixed shadow-sm">
<img class="w-full h-full object-cover" id="playerPhoto" src="https://ui-avatars.com/api/?background=e5e7eb&color=6b7280&name=<?= urlencode($pemain['nama']) ?>" alt="Player Photo">
</div>
<div class="space-y-1">
<h3 class="font-headline-md text-headline-md text-on-surface" id="playerName"><?= htmlspecialchars($pemain['nama']) ?></h3>
<p class="font-body-md text-body-md text-on-surface-variant" id="playerPosition"><?= htmlspecialchars($pemain['posisi']) ?> • #<?= (int) $pemain['no_jersi'] ?></p>
<div class="flex gap-2 mt-2">
<span class="px-3 py-1 bg-primary-fixed text-on-primary-fixed rounded-full text-label-sm"><?= htmlspecialchars($pemain['kumpulan_umur']) ?></span>
</div>
</div>
</div>
<!-- Player Selector -->
<div class="pt-4 border-t border-outline-variant">
<label class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-2 flex items-center gap-2">
<span class="material-symbols-outlined text-primary text-[18px]">person_search</span>
Select Player
</label>
<select id="playerSelect" class="w-full mt-2 bg-surface-container-low border-outline-variant rounded-lg font-label-md py-2 px-4 focus:ring-primary focus:border-primary" onchange="location.href='player_statistik.php?umur=<?= urlencode($umur) ?>&pemain=' + this.value">
<?php foreach ($senarai as $p): ?>
<option value="<?= (int) $p['id_pemain'] ?>" <?= (int) $p['id_pemain'] === $pin ? 'selected' : '' ?>><?= htmlspecialchars($p['nama']) ?> — <?= htmlspecialchars($p['posisi']) ?> #<?= (int) $p['no_jersi'] ?></option>
<?php endforeach; ?>
</select>
</div>
</div>
<!-- Stats Dashboard -->
<div class="col-span-8 grid grid-cols-4 gap-stack-md">
<div class="stat-card bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col justify-center items-center text-center" data-stat="perlawanan">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Matches</span>
<span class="font-display-lg text-display-lg text-primary mt-2 stat-display" id="statMatches"><?= $jml_perlawanan ?></span>
<input type="number" min="0" max="9999" name="perlawanan" value="<?= $jml_perlawanan ?>" class="stat-edit-input hidden w-20 text-center font-display-lg text-display-lg text-primary mt-2 border border-outline-variant rounded-lg bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary" id="statMatchesInput">
<button type="button" class="edit-stat-btn mt-3 w-full flex items-center justify-center gap-1 text-label-sm font-bold text-primary border border-outline-variant rounded-lg py-1.5 hover:bg-surface-variant/10 transition-colors" data-stat="perlawanan">
<span class="material-symbols-outlined text-[16px]">edit</span>
<span class="btn-label">Edit</span>
</button>
</div>
<div class="stat-card bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col justify-center items-center text-center" data-stat="gol">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Goals</span>
<span class="font-display-lg text-display-lg text-primary mt-2 stat-display" id="statGoals"><?= $jml_gol ?></span>
<input type="number" min="0" max="9999" name="gol" value="<?= $jml_gol ?>" class="stat-edit-input hidden w-20 text-center font-display-lg text-display-lg text-primary mt-2 border border-outline-variant rounded-lg bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary" id="statGoalsInput">
<div class="flex items-center gap-1 text-on-surface-variant mt-1">
<span class="material-symbols-outlined text-[16px]">sports_soccer</span>
<span class="font-label-sm text-label-sm" id="statGoalsPerMatch"><?= $gol_per_match ?> / match</span>
</div>
<button type="button" class="edit-stat-btn mt-3 w-full flex items-center justify-center gap-1 text-label-sm font-bold text-primary border border-outline-variant rounded-lg py-1.5 hover:bg-surface-variant/10 transition-colors" data-stat="gol">
<span class="material-symbols-outlined text-[16px]">edit</span>
<span class="btn-label">Edit</span>
</button>
</div>
<div class="stat-card bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col justify-center items-center text-center" data-stat="assist">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Assists</span>
<span class="font-display-lg text-display-lg text-primary mt-2 stat-display" id="statAssists"><?= $jml_assist ?></span>
<input type="number" min="0" max="9999" name="assist" value="<?= $jml_assist ?>" class="stat-edit-input hidden w-20 text-center font-display-lg text-display-lg text-primary mt-2 border border-outline-variant rounded-lg bg-surface-container-low focus:outline-none focus:ring-2 focus:ring-primary" id="statAssistsInput">
<button type="button" class="edit-stat-btn mt-3 w-full flex items-center justify-center gap-1 text-label-sm font-bold text-primary border border-outline-variant rounded-lg py-1.5 hover:bg-surface-variant/10 transition-colors" data-stat="assist">
<span class="material-symbols-outlined text-[16px]">edit</span>
<span class="btn-label">Edit</span>
</button>
</div>
<div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col justify-center items-center text-center">
<span class="font-label-sm text-label-sm text-outline uppercase tracking-wider">Attendance</span>
<span class="font-display-lg text-display-lg text-primary mt-2"><span id="statAttendance"><?= $peratus_hadir ?></span><span class="text-headline-md">%</span></span>
<div class="w-full bg-surface-container h-1 rounded-full mt-2 overflow-hidden">
<div class="bg-secondary-fixed h-full" id="attendanceBarFill" style="width: <?= $peratus_hadir ?>%;"></div>
</div>
</div>
</div>
</div>
<!-- Main Technical & Development Section -->
<div class="grid grid-cols-12 gap-stack-lg">
<!-- Left Column: Technical Skills -->
<div class="col-span-7 bg-surface-container-lowest border border-outline-variant rounded-xl p-stack-lg">
<div class="flex justify-between items-center mb-stack-lg">
<h4 class="font-headline-md text-headline-md text-on-surface">Technical Skill Progress</h4>
<div class="flex items-center gap-2 text-outline">
<span class="material-symbols-outlined text-[20px]">calendar_today</span>
<span class="font-label-md text-label-md">Last updated: <?= htmlspecialchars($tarikh_kemaskini) ?></span>
</div>
</div>
<div class="space-y-6">
<?php foreach ($kemahiran as $k => $label): $nilai_k = (int) ($stat[$k] ?? 0); ?>
<div class="space-y-2" data-skill="<?= $k ?>">
<input type="hidden" name="<?= $k ?>" value="<?= $nilai_k ?>" class="skill-input">
<div class="flex justify-between items-end">
<label class="font-label-md text-label-md text-on-surface"><?= htmlspecialchars($label) ?></label>
<span class="font-headline-md text-headline-md text-primary"><span class="rating-value"><?= $nilai_k ?></span><span class="text-label-md text-outline">/5</span></span>
</div>
<div class="flex gap-1 h-3 rating-bar">
<?php for ($i = 1; $i <= 5; $i++): ?>
<div class="flex-1 <?= $i <= $nilai_k ? 'bg-secondary-fixed' : 'bg-surface-container' ?> rounded-sm rating-segment" data-value="<?= $i ?>"></div>
<?php endfor; ?>
</div>
</div>
<?php endforeach; ?>
</div>
<div class="mt-stack-lg p-6 bg-primary-container/10 border border-primary/10 rounded-xl flex items-center justify-between">
<div>
<p class="font-label-sm text-label-sm text-primary uppercase font-bold">Overall Rating</p>
<p class="font-body-md text-body-md text-on-surface-variant" id="overallRatingLabel"><?= htmlspecialchars($tagline) ?></p>
</div>
<span class="text-display-lg font-bold text-primary" id="overallRatingGrade"><?= htmlspecialchars($gred) ?></span>
</div>
</div>
<!-- Right Column: Notes & Actions -->
<div class="col-span-5 space-y-stack-lg">
<!-- Development Notes -->
<div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-stack-lg space-y-6">
<h4 class="font-headline-md text-headline-md text-on-surface">Player Development</h4>
<div class="space-y-4">
<div>
<div class="flex items-center gap-2 mb-2">
<span class="material-symbols-outlined text-secondary-container bg-primary p-1 rounded-full text-[16px]" style="font-variation-settings: 'FILL' 1;">add_circle</span>
<h5 class="font-label-md text-label-md text-on-surface font-bold uppercase">Strengths</h5>
</div>
<textarea name="kekuatan" rows="2" maxlength="1000" placeholder="Kekuatan pemain..." class="w-full p-3 rounded-lg border border-outline-variant bg-surface text-on-surface resize-none focus:outline-none focus:ring-2 focus:ring-primary"><?= htmlspecialchars($stat['kekuatan'] ?? '') ?></textarea>
</div>
<div>
<div class="flex items-center gap-2 mb-2">
<span class="material-symbols-outlined text-error-container bg-error p-1 rounded-full text-[16px]" style="font-variation-settings: 'FILL' 1;">remove_circle</span>
<h5 class="font-label-md text-label-md text-on-surface font-bold uppercase">Areas for Growth</h5>
</div>
<textarea name="kelemahan" rows="2" maxlength="1000" placeholder="Bahagian yang perlu diperbaiki..." class="w-full p-3 rounded-lg border border-outline-variant bg-surface text-on-surface resize-none focus:outline-none focus:ring-2 focus:ring-primary"><?= htmlspecialchars($stat['kelemahan'] ?? '') ?></textarea>
</div>
<!-- Coach Comment -->
<div class="mt-4">
<label class="block text-label-md font-bold text-on-surface mb-2 uppercase">
Coach Comment
</label>
<textarea name="komen" rows="4" maxlength="1000" placeholder="Write your comments about the player's performance..." class="w-full p-3 rounded-lg border border-outline-variant bg-surface text-on-surface resize-none focus:outline-none focus:ring-2 focus:ring-primary"><?= htmlspecialchars($stat['komen_jurulatih'] ?? '') ?></textarea>
<div class="flex justify-end mt-3">
<button type="submit" class="flex items-center gap-2 px-5 py-2 bg-primary text-white rounded-lg hover:bg-primary-container hover:text-primary-fixed transition-all">
<span class="material-symbols-outlined">save</span>
Save Comment
</button>
</div>
</div>
</div>
</div>
<!-- Coaching Actions -->
<div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-stack-lg">
<h4 class="font-label-sm text-label-sm text-outline uppercase tracking-widest mb-4">Coach Actions</h4>
<div class="flex flex-col gap-3">
<button type="submit" id="updateBtn" class="w-full bg-primary text-white py-4 px-6 rounded-lg font-label-md text-label-md flex justify-center items-center gap-3 transition-opacity hover:opacity-90 active:scale-95 duration-200">
<span class="material-symbols-outlined">edit_square</span>
Update Statistics
</button>
</div>
</div>
</div>
</div>
</form>
<?php endif; ?>
</div>
</main>

<!-- Toast Notification -->
<div class="fixed bottom-10 right-10 translate-y-20 opacity-0 bg-primary text-white px-6 py-4 rounded-xl shadow-2xl flex items-center gap-3 transition-all duration-500 z-[100]" id="toast">
<span class="material-symbols-outlined text-secondary-fixed">check_circle</span>
<div>
<p class="font-bold">Statistics Saved</p>
<p class="text-xs opacity-80">Statistik <?= htmlspecialchars($pemain['nama'] ?? '') ?> telah dikemas kini.</p>
</div>
</div>

<script>
        // ----- Toast selepas simpan -----
        const toast = document.getElementById('toast');
        <?php if ($simpan_ok): ?>
        toast.classList.remove('translate-y-20', 'opacity-0');
        setTimeout(() => toast.classList.add('translate-y-20', 'opacity-0'), 4000);
        <?php endif; ?>

        // ----- Kemahiran: klik segmen untuk tetapkan nilai, hover untuk pratonton -----
        function nilaiSemasa(skill) {
            return Number(document.querySelector(`[data-skill="${skill}"] .skill-input`).value);
        }

        function paintSkill(skill) {
            const wrapper = document.querySelector(`[data-skill="${skill}"]`);
            const value = nilaiSemasa(skill);
            wrapper.querySelector('.rating-value').textContent = value;
            wrapper.querySelectorAll('.rating-segment').forEach(seg => {
                const on = Number(seg.dataset.value) <= value;
                seg.classList.toggle('bg-secondary-fixed', on);
                seg.classList.toggle('bg-surface-container', !on);
            });
        }

        // Gred keseluruhan: ambang sama seperti dalam PHP
        function kiraGred() {
            const kunci = [...document.querySelectorAll('[data-skill]')].map(w => w.dataset.skill);
            const avg = kunci.reduce((j, k) => j + nilaiSemasa(k), 0) / kunci.length;
            let g, t;
            if (avg <= 0)        { g = '-';  t = 'Belum dinilai'; }
            else if (avg >= 4.6) { g = 'A+'; t = 'Top Tier Prospect (Elite Squad)'; }
            else if (avg >= 4.2) { g = 'A';  t = 'Top Tier Prospect (Elite Squad)'; }
            else if (avg >= 3.8) { g = 'A-'; t = 'Top Tier Prospect (Elite Squad)'; }
            else if (avg >= 3.4) { g = 'B+'; t = 'Strong Contributor (First Team)'; }
            else if (avg >= 3.0) { g = 'B';  t = 'Solid Contributor (First Team)'; }
            else if (avg >= 2.6) { g = 'B-'; t = 'Developing Player (Rotation Squad)'; }
            else if (avg >= 2.2) { g = 'C+'; t = 'Developing Talent (Academy Focus)'; }
            else if (avg >= 1.8) { g = 'C';  t = 'Developing Talent (Academy Focus)'; }
            else                 { g = 'D';  t = 'Needs Improvement (Academy Focus)'; }
            document.getElementById('overallRatingGrade').textContent = g;
            document.getElementById('overallRatingLabel').textContent = t;
        }

        document.querySelectorAll('.rating-bar').forEach(bar => {
            const skill = bar.closest('[data-skill]').dataset.skill;
            bar.querySelectorAll('.rating-segment').forEach(seg => {
                seg.addEventListener('click', () => {
                    document.querySelector(`[data-skill="${skill}"] .skill-input`).value = seg.dataset.value;
                    paintSkill(skill);
                    kiraGred();
                });
                seg.addEventListener('mouseenter', () => {
                    const hoverVal = Number(seg.dataset.value);
                    bar.querySelectorAll('.rating-segment').forEach(s => {
                        const on = Number(s.dataset.value) <= hoverVal;
                        s.classList.toggle('bg-secondary-fixed', on);
                        s.classList.toggle('bg-surface-container', !on);
                    });
                });
            });
            bar.addEventListener('mouseleave', () => paintSkill(skill));
        });

        // ----- Matches / Goals / Assists boleh diedit -----
        function elemenStat(stat) {
            const card = document.querySelector(`.stat-card[data-stat="${stat}"]`);
            return {
                display: card.querySelector('.stat-display'),
                input: card.querySelector('.stat-edit-input'),
                icon: card.querySelector('.edit-stat-btn .material-symbols-outlined'),
                label: card.querySelector('.edit-stat-btn .btn-label')
            };
        }

        function kemaskiniGolPerMatch() {
            const m = Number(document.querySelector('[name="perlawanan"]').value) || 0;
            const g = Number(document.querySelector('[name="gol"]').value) || 0;
            document.getElementById('statGoalsPerMatch').textContent = (m > 0 ? (g / m).toFixed(2) : '0.00') + ' / match';
        }

        function bukaEdit(stat) {
            const { display, input, icon, label } = elemenStat(stat);
            display.classList.add('hidden');
            input.classList.remove('hidden');
            input.focus(); input.select();
            icon.textContent = 'check';
            label.textContent = 'Simpan';
        }

        function tutupEdit(stat, terima) {
            const { display, input, icon, label } = elemenStat(stat);
            if (terima) {
                input.value = Math.max(0, parseInt(input.value, 10) || 0);
                display.textContent = input.value;
                kemaskiniGolPerMatch();
            } else {
                input.value = display.textContent;
            }
            input.classList.add('hidden');
            display.classList.remove('hidden');
            icon.textContent = 'edit';
            label.textContent = 'Edit';
        }

        document.querySelectorAll('.edit-stat-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const { input } = elemenStat(btn.dataset.stat);
                input.classList.contains('hidden') ? bukaEdit(btn.dataset.stat) : tutupEdit(btn.dataset.stat, true);
            });
        });

        document.querySelectorAll('.stat-edit-input').forEach(input => {
            input.addEventListener('keydown', (e) => {
                const stat = input.closest('.stat-card').dataset.stat;
                if (e.key === 'Enter')  { e.preventDefault(); tutupEdit(stat, true); }   // Enter: terima, jangan hantar borang
                if (e.key === 'Escape') { tutupEdit(stat, false); }
            });
        });

        // ----- Animasi butang semasa menyimpan -----
        const statForm = document.getElementById('statForm');
        if (statForm) {
            statForm.addEventListener('submit', () => {
                document.getElementById('updateBtn').innerHTML = '<span class="material-symbols-outlined animate-spin">sync</span> Saving...';
            });
        }
    </script>
</body></html>