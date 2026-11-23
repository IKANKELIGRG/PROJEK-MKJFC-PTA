<?php
require '../includes/auth.php';
require '../config/db.php';
wajib_login('jurulatih');

$id_jl = (int) $_SESSION['id'];
$senarai_umur = ['U15', 'U12', 'U10', 'U8'];

$umur = $_GET['umur'] ?? 'U15';

$stmt = $conn->prepare("SELECT p.id_pemain, p.nama, p.posisi,
        ROUND(COALESCE((s.shooting + s.passing + s.ball_control + s.tactical + s.stamina) / 5, 0) *20 ) AS rating
        FROM tbl_pemain p
        LEFT JOIN tbl_statistik s ON s.id_pemain = p.id_pemain
        WHERE p.kumpulan_umur = ? AND p.status = 'Active'
        ORDER BY p.nama");

$stmt->bind_param("s", $umur);
$stmt->execute();
$pemain_skuad = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pangkalan = [];
foreach ($pemain_skuad as $p) {
    $posisi_asal = trim((string) ($p['posisi'] ?? ''));
    $posisi_norm = strtolower($posisi_asal);
    $tag_posisi = [];
    if (preg_match('/\(([A-Z]+)\)/i', $posisi_asal, $m)) {
        $tag_posisi[] = strtoupper($m[1]);
    } elseif (str_contains($posisi_norm, 'goalkeeper') || $posisi_norm === 'gk') {
        $tag_posisi[] = 'GK';
    } elseif (str_contains($posisi_norm, 'right back')) {
        $tag_posisi[] = str_contains($posisi_norm, 'wing') ? 'RWB' : 'RB';
    } elseif (str_contains($posisi_norm, 'left back')) {
        $tag_posisi[] = str_contains($posisi_norm, 'wing') ? 'LWB' : 'LB';
    } elseif (str_contains($posisi_norm, 'center back') || str_contains($posisi_norm, 'centre back')) {
        $tag_posisi[] = 'CB';
    } elseif (str_contains($posisi_norm, 'left winger') || str_contains($posisi_norm, 'left wing')) {
        $tag_posisi[] = 'LW';
    } elseif (str_contains($posisi_norm, 'right winger') || str_contains($posisi_norm, 'right wing')) {
        $tag_posisi[] = 'RW';
    } elseif (str_contains($posisi_norm, 'winger')) {
        $tag_posisi = ['LW', 'RW'];
    } elseif (str_contains($posisi_norm, 'defender')) {
        $tag_posisi[] = 'DEF';
    } elseif (str_contains($posisi_norm, 'midfielder')) {
        $tag_posisi[] = 'MID';
    } elseif (str_contains($posisi_norm, 'striker') || $posisi_norm === 'st') {
        $tag_posisi[] = 'ST';
    }
    $pangkalan[] = [
        'id'     => (int) $p['id_pemain'],
        'name'   => $p['nama'],
        'pos'    => $tag_posisi,
        'rating' => (int) $p['rating'],
    ];
}
?>

<!DOCTYPE html>

<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>MKJFC | Line-up &amp; Tactics</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&amp;display=swap" rel="stylesheet"/>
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
        }
        .pitch-pattern {
            background-color: #003527;
            background-image: repeating-linear-gradient(90deg, rgba(255,255,255,0.03) 0px, rgba(255,255,255,0.03) 50px, transparent 50px, transparent 100px);
        }
        .pitch-line {
            border: 2px solid rgba(255,255,255,0.4);
        }
        .player-node:hover .dropdown-menu {
            display: block;
        }
        .active-nav-border {
            border-left: 4px solid #ffe088;
        }
    </style>
</head>
<body class="bg-background text-on-surface font-body-md overflow-hidden">
<!-- Side Navigation -->
<aside class="fixed left-0 top-0 h-screen w-[280px] bg-primary flex flex-col py-stack-lg z-50">
<div class="px-gutter mb-stack-lg flex flex-col gap-2">
<span class="font-headline-md text-headline-md font-bold text-white">MKJFC</span>
<span class="font-label-sm text-label-sm text-white/60 tracking-widest uppercase">COACHING Management</span>
</div>
<nav class="flex-grow flex flex-col space-y-1">
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="dashboard_coach.php">
<span class="material-symbols-outlined" data-icon="dashboard">dashboard</span>
<span class="font-label-md text-label-md">Dashboard</span>
</a>
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="player_list.php">
<span class="material-symbols-outlined" data-icon="group">group</span>
<span class="font-label-md text-label-md">Player List</span>
</a>
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="attendance.php">
<span class="material-symbols-outlined" data-icon="fact_check">fact_check</span>
<span class="font-label-md text-label-md">Attendance</span>
</a>
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="training_plan.php">
<span class="material-symbols-outlined" data-icon="fitness_center">fitness_center</span>
<span class="font-label-md text-label-md">Training Plan</span>
</a>
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="player_statistik.php">
<span class="material-symbols-outlined" data-icon="leaderboard">leaderboard</span>
<span class="font-label-md text-label-md">Player Statistics</span>
</a>
<a class="flex items-center gap-4 py-3 text-secondary-fixed font-bold active-nav-border pl-4 bg-primary-container/50 transition-colors duration-200" href="lineup_tactical.php">
<span class="material-symbols-outlined" data-icon="tactic">tactic</span>
<span class="font-label-md text-label-md">Line-up &amp; Tactics</span>
</a>
</nav>
<div class="mt-auto px-gutter pt-stack-lg border-t border-white/10">
<a class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 hover:bg-primary-container/50 transition-colors duration-200" href="../logout.php">
<span class="material-symbols-outlined" data-icon="logout">logout</span>
<span class="font-label-md text-label-md">Logout</span>
</a>
</div>
</aside>
<!-- Top Navigation -->
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-header-height bg-surface-container-lowest border-b border-outline-variant flex justify-between items-center px-gutter z-40">
<div class="flex items-center gap-6">
</div>
<div class="flex items-center gap-4">
<button class="p-2 hover:bg-surface-variant/20 rounded-full transition-transform active:scale-95">
</button>
<button class="p-2 hover:bg-surface-variant/20 rounded-full transition-transform active:scale-95">
</button>
<div class="h-8 w-[1px] bg-outline-variant mx-2"></div>
<div class="flex items-center gap-3 cursor-pointer group">

<a href="user_profile.php" class="flex items-center gap-2 cursor-pointer hover:opacity-80 transition-opacity">
<div class="text-right">
<p class="font-label-md text-label-md text-on-surface">Coach Padhli</p>
<p class="text-[10px] uppercase font-bold text-outline">Head Coach</p>
</div>
<div class="w-10 h-10 rounded-full overflow-hidden border border-outline-variant ml-2">
<img class="w-full h-full object-cover" src="https://ui-avatars.com/api/?background=e5e7eb&color=6b7280&name=User">
</div>
</a>


</div>
</header>
<!-- Main Content Canvas -->
<main class="ml-[280px] mt-header-height h-[calc(100vh-72px)] p-8 overflow-y-auto">
<div class="grid grid-cols-12 gap-8 h-full">

<!-- Left Column: Formation & Pitch -->
<div class="col-span-12 lg:col-span-8 flex flex-col gap-6">

    
<!-- Formation Selector -->
<div class="bg-surface-container-lowest border border-outline-variant p-4 rounded-xl flex flex-col gap-4">
<div class="flex items-center justify-between flex-wrap gap-4">
<div class="flex items-center gap-4">
<span class="font-label-md text-label-md text-outline">Age Group:</span>
<div class="flex gap-2">
<?php foreach ($senarai_umur as $u): ?>
<a href="lineup_tactical.php?umur=<?= $u ?>" class="px-4 py-2 rounded-lg <?= $u === $umur ? 'bg-primary text-white font-bold' : 'bg-surface-container text-on-surface-variant hover:bg-surface-variant/40' ?> text-label-md"><?= $u ?></a>
<?php endforeach; ?>
</div>
</div>
<div class="flex items-center gap-4">
<span class="font-label-md text-label-md text-outline">Formation:</span>
<select id="formationSelect" class="bg-surface-container-low border-outline-variant rounded-lg font-label-md py-2 px-4 focus:ring-primary focus:border-primary">
<option value="4-3-3">4-3-3 Attack</option>
<option value="4-4-2">4-4-2 Classic</option>
<option value="3-5-2">3-5-2 Wing-back</option>
<option value="4-2-3-1">4-2-3-1 Modern</option>
</select>
<button id="autoLineupBtn" type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary text-white font-bold hover:bg-primary-container transition-colors">
<span class="material-symbols-outlined" data-icon="auto_awesome">auto_awesome</span> Jana Line-up Automatik
</button>
</div>
</div>
<div class="flex items-center gap-3 pt-3 border-t border-outline-variant">
<span class="material-symbols-outlined text-primary" data-icon="sports_soccer">sports_soccer</span>
<span class="font-label-md text-label-md text-outline shrink-0">Nama Perlawanan:</span>
<input id="matchNameInput" type="text" placeholder="cth: MKJFC vs Elite United - Perlawanan Persahabatan (18 Mei 2026)" class="flex-1 bg-surface-container-low border-outline-variant rounded-lg font-body-md text-body-md py-2 px-4 focus:ring-primary focus:border-primary"/>
</div>
<p id="autoLineupMessage" role="status" aria-live="polite" class="text-label-sm text-outline"></p>
</div>
<!-- Interactive Pitch Area -->
<div class="flex-1 min-h-[600px] pitch-pattern rounded-2xl relative overflow-hidden shadow-xl border-4 border-primary">
<!-- Pitch Markings -->
<div class="absolute inset-x-0 top-0 h-1/2 pitch-line border-t-0 border-x-0"></div>
<div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-48 h-48 rounded-full pitch-line"></div>
<div class="absolute top-0 left-1/2 -translate-x-1/2 w-96 h-48 pitch-line border-t-0"></div>
<div class="absolute top-0 left-1/2 -translate-x-1/2 w-48 h-20 pitch-line border-t-0"></div>
<!-- Player Positions (rendered dynamically by JS based on selected formation) -->
<div class="absolute inset-0 p-4" id="pitch-positions"></div>
</div>
<!-- AI Line-up Assistant (below the pitch) -->
<div class="bg-white border border-outline-variant rounded-xl p-5 shadow-sm">
<div class="flex items-center gap-2 mb-1">
<span class="material-symbols-outlined text-primary" data-icon="smart_toy">smart_toy</span>
<h3 class="font-headline-md text-headline-md text-on-surface">AI Line-up Assistant</h3>
</div>
<p class="text-label-sm text-outline mb-3">Klik kanan (right-click) pada mana-mana posisi pemain di padang untuk tandakan cedera atau minta AI cadangkan pengganti.</p>
<div id="ai-status-list" class="flex flex-wrap gap-2"></div>
</div>
</div>
<!-- Right Column: Subs & Notes -->
<div class="col-span-12 lg:col-span-4 flex flex-col gap-8 overflow-y-auto pb-8">
<!-- Substitutes Card -->
<div class="bg-white border border-outline-variant rounded-xl p-6 shadow-sm">
<div class="flex items-center justify-between mb-6">
<h3 class="font-headline-md text-headline-md text-on-surface">Substitutes</h3>
<span id="benchCount" class="bg-surface-container px-3 py-1 rounded-full text-label-sm font-bold text-primary">Bench (0)</span>
</div>
<label class="block text-label-sm text-outline mb-2" for="benchAddPlayer">Tambah pemain ke bangku simpanan</label>
<div class="flex gap-2 mb-4">
<select id="benchAddPlayer" class="min-w-0 flex-1 bg-surface-container-low border-outline-variant rounded-lg py-2 px-3 text-body-md focus:ring-primary"><option value="">Pilih pemain...</option></select>
<button id="addBenchPlayerBtn" type="button" class="shrink-0 px-4 py-2 bg-primary text-white font-bold rounded-lg hover:bg-primary-container transition-colors">Tambah</button>
</div>
<label class="block text-label-sm text-outline mb-2" for="benchTargetSlot">Pilih posisi untuk pemain simpanan</label>
<select id="benchTargetSlot" class="w-full mb-4 bg-surface-container-low border-outline-variant rounded-lg py-2 px-3 text-body-md focus:ring-primary"></select>
<div id="bench-player-list" class="space-y-3"></div>
<p id="benchMessage" role="status" aria-live="polite" class="text-label-sm text-outline mt-3">Pilih pemain dan tekan Tambah untuk masukkan ke senarai simpanan.</p>
</div>
<!-- Tactical Notes Panel -->
<div class="bg-white border border-outline-variant rounded-xl p-6 shadow-sm flex-1">
<div class="flex items-center gap-2 mb-4">
<span class="material-symbols-outlined text-primary" data-icon="edit_note">edit_note</span>
<h3 class="font-headline-md text-headline-md text-on-surface">Tactical Notes</h3>
</div>
<textarea class="w-full h-40 bg-surface-container-low border-outline-variant rounded-xl p-4 text-body-md focus:ring-primary focus:border-primary resize-none" placeholder="Enter instructions for corner routines, defensive line depth, or individual player roles..."></textarea>
<div class="mt-6 space-y-3">
<div class="flex items-center gap-3 p-3 bg-secondary-container/20 rounded-lg">
<span class="material-symbols-outlined text-secondary" data-icon="info">info</span>
<p class="text-label-sm text-on-secondary-container">High press strategy enabled for first 20 minutes.</p>
</div>
</div>
</div>
<!-- Tactical History Panel -->
<div class="bg-white border border-outline-variant rounded-xl p-6 shadow-sm">
<div class="flex items-center gap-2 mb-1">
<span class="material-symbols-outlined text-primary" data-icon="history">history</span>
<h3 class="font-headline-md text-headline-md text-on-surface">Sejarah Taktikal</h3>
</div>
<p class="text-label-sm text-outline mb-4">Taktik dari perlawanan lepas untuk jurulatih kaji semula. Klik "Lihat" untuk papar semula formasi tersebut di padang.</p>
<div id="tactical-history-list" class="space-y-3"></div>
</div>
<!-- Action Bar -->
<div class="flex gap-4">
<button class="flex-1 py-4 bg-white border border-primary text-primary font-bold rounded-xl hover:bg-primary-container/10 transition-colors">
                        Discard Changes
                    </button>
<button id="saveLineupBtn" class="flex-[2] py-4 bg-primary text-white font-bold rounded-xl shadow-lg hover:shadow-primary-container/30 transition-all active:scale-[0.98]">
                        Save Line-up
                    </button>
</div>
</div>
</div>
</main>
<!-- Right-click Context Menu: Injury / Swap Player -->
<div id="context-menu" class="hidden fixed z-50 bg-white border border-outline-variant rounded-xl shadow-2xl w-64 py-2"></div>
<!-- Formation & Player Dropdown Scripts -->
<script>
        // Pool of players available for selection, now with position tags + rating
        // so the AI assistant can score replacements for any empty/injured slot.
        const PLAYER_DB = <?= json_encode($pangkalan, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const ALL_PLAYERS = PLAYER_DB.map(p => p.name);
        const playerInfo = name => PLAYER_DB.find(p => p.name === name);

        // Which player-DB position tags are considered a good fit for each pitch slot label
        const SLOT_COMPAT = {
            GK:  ['GK'],
            LB:  ['LB', 'LWB', 'CB', 'DEF'],
            RB:  ['RB', 'RWB', 'CB', 'DEF'],
            CB:  ['CB', 'DEF'],
            LWB: ['LWB', 'LB', 'DEF'],
            RWB: ['RWB', 'RB', 'DEF'],
            LM:  ['LM', 'LW', 'CM', 'MID'],
            RM:  ['RM', 'RW', 'CM', 'MID'],
            CM:  ['CM', 'DM', 'CAM', 'MID'],
            DM:  ['DM', 'CM', 'CB', 'MID'],
            LAM: ['CAM', 'LW', 'MID'],
            CAM: ['CAM', 'CM', 'MID'],
            RAM: ['CAM', 'RW', 'MID'],
            LW:  ['LW', 'LM'],
            RW:  ['RW', 'RM'],
            ST:  ['ST']
        };

        // Players currently marked as injured / unavailable by the coach
        const injuredPlayers = new Set();

        // AI SUGGESTION ENGINE
        // Scores every free (non-injured, not-already-on-pitch) player against a slot label,
        // rewarding a position match heavily and using rating as the tiebreaker.
        function suggestReplacement(slotLabel, currentFormationKey, excludeIndex) {
            const compatTags = SLOT_COMPAT[slotLabel] || [slotLabel];
            const assigned = formationAssignments[currentFormationKey] || [];
            const takenNames = assigned.filter((n, i) => i !== excludeIndex && n);

            const candidates = PLAYER_DB
                .filter(p => !injuredPlayers.has(p.name) && !takenNames.includes(p.name))
                .filter(p => p.pos.some(tag => compatTags.includes(tag)))
                .sort((a, b) => b.rating - a.rating);
            const best = candidates[0];
            return best ? { name: best.name, rating: best.rating, isMatch: true } : null;
        }


        // Current starting XI, in "GK, defenders, midfielders, forwards" order.
        // This order is reused to slot the same 11 players into any formation.
        const STARTING_XI = [];

        // Formation layouts: top/left are % coordinates on the pitch for each position box
        const FORMATIONS = {
            '4-3-3': [
                { label: 'GK', top: 90, left: 50, gk: true },
                { label: 'LB', top: 72, left: 14 },
                { label: 'CB', top: 75, left: 36 },
                { label: 'CB', top: 75, left: 64 },
                { label: 'RB', top: 72, left: 86 },
                { label: 'CM', top: 47, left: 26 },
                { label: 'CM', top: 44, left: 50 },
                { label: 'CM', top: 47, left: 74 },
                { label: 'LW', top: 14, left: 16 },
                { label: 'ST', top: 9, left: 50 },
                { label: 'RW', top: 14, left: 84 }
            ],
            '4-4-2': [
                { label: 'GK', top: 90, left: 50, gk: true },
                { label: 'LB', top: 72, left: 14 },
                { label: 'CB', top: 75, left: 36 },
                { label: 'CB', top: 75, left: 64 },
                { label: 'RB', top: 72, left: 86 },
                { label: 'LM', top: 47, left: 12 },
                { label: 'CM', top: 49, left: 38 },
                { label: 'CM', top: 49, left: 62 },
                { label: 'RM', top: 47, left: 88 },
                { label: 'ST', top: 11, left: 38 },
                { label: 'ST', top: 11, left: 62 }
            ],
            '3-5-2': [
                { label: 'GK', top: 90, left: 50, gk: true },
                { label: 'CB', top: 74, left: 26 },
                { label: 'CB', top: 77, left: 50 },
                { label: 'CB', top: 74, left: 74 },
                { label: 'LWB', top: 48, left: 8 },
                { label: 'CM', top: 47, left: 32 },
                { label: 'CM', top: 44, left: 50 },
                { label: 'CM', top: 47, left: 68 },
                { label: 'RWB', top: 48, left: 92 },
                { label: 'ST', top: 11, left: 38 },
                { label: 'ST', top: 11, left: 62 }
            ],
            '4-2-3-1': [
                { label: 'GK', top: 90, left: 50, gk: true },
                { label: 'LB', top: 74, left: 14 },
                { label: 'CB', top: 77, left: 36 },
                { label: 'CB', top: 77, left: 64 },
                { label: 'RB', top: 74, left: 86 },
                { label: 'DM', top: 57, left: 36 },
                { label: 'DM', top: 57, left: 64 },
                { label: 'LAM', top: 30, left: 16 },
                { label: 'CAM', top: 26, left: 50 },
                { label: 'RAM', top: 30, left: 84 },
                { label: 'ST', top: 9, left: 50 }
            ]
        };

        let currentFormation = document.getElementById('formationSelect').value || '4-3-3';
        const formationAssignments = {};
        const benchPlayerNames = new Set();

        function replacePlayerAtSlot(slotIndex, incomingName) {
            const assignments = formationAssignments[currentFormation];
            const outgoingName = assignments[slotIndex];
            if (outgoingName === incomingName) return;
            if (incomingName) benchPlayerNames.delete(incomingName);
            assignments[slotIndex] = incomingName || '';
            if (outgoingName && !injuredPlayers.has(outgoingName) && !assignments.includes(outgoingName)) {
                benchPlayerNames.add(outgoingName);
            }
        }

        // Fill a formation's slots with the current starting XI, in order, the first time it's used
        function initAssignments(key) {
            const slots = FORMATIONS[key];
            formationAssignments[key] = slots.map((slot, i) => STARTING_XI[i] || '');
        }

        // Choose one available player per slot, preferring positional fit before rating.
        function generateAutomaticLineup() {
            const slots = FORMATIONS[currentFormation];
            const usedIds = new Set();
            let selectedCount = 0;
            const nextAssignments = slots.map(slot => {
                const compatTags = SLOT_COMPAT[slot.label] || [slot.label];
                const candidates = PLAYER_DB
                    .filter(p => !usedIds.has(Number(p.id)) && !injuredPlayers.has(p.name))
                    .filter(p => p.pos.some(tag => compatTags.includes(tag)))
                    .sort((a, b) => b.rating - a.rating);

                if (!candidates.length) return '';
                const chosen = candidates[0];
                usedIds.add(Number(chosen.id));
                selectedCount++;
                return chosen.name;
            });

            formationAssignments[currentFormation] = nextAssignments;
            renderPitch(currentFormation);

            const message = document.getElementById('autoLineupMessage');
            if (message) {
                message.textContent = selectedCount === slots.length
                    ? `Line-up ${currentFormation} dijana dengan ${selectedCount} pemain aktif mengikut kesesuaian posisi dan rating.`
                    : `Line-up dijana dengan ${selectedCount} pemain. ${slots.length - selectedCount} posisi dibiarkan kosong kerana pemain yang cukup tiada atau sudah ditandakan cedera.`;
                message.className = `text-label-sm ${selectedCount === slots.length ? 'text-primary' : 'text-secondary'}`;
            }
        }

        function buildPlayerOptions(slotLabel, selectedName, formationKey, slotIndex) {
            const compatTags = SLOT_COMPAT[slotLabel] || [slotLabel];
            const assigned = formationAssignments[formationKey] || [];
            const alreadyUsed = new Set(assigned.filter((name, index) => index !== slotIndex && name));
            const candidates = PLAYER_DB.filter(player =>
                !alreadyUsed.has(player.name) && !injuredPlayers.has(player.name) &&
                player.pos.some(tag => compatTags.includes(tag))
            );
            const selectedPlayer = selectedName ? playerInfo(selectedName) : null;
            if (selectedPlayer && !candidates.some(player => player.id === selectedPlayer.id)) {
                candidates.unshift(selectedPlayer);
            }

            let opts = `<option value="" class="text-black" ${selectedName === '' ? 'selected' : ''}>Kosong</option>`;
            candidates.forEach(player => {
                const label = player.name === selectedName && !player.pos.some(tag => compatTags.includes(tag))
                    ? `${player.name} (pilihan semasa)` : player.name;
                opts += `<option value="${player.name}" class="text-black" ${player.name === selectedName ? 'selected' : ''}>${label}</option>`;
            });
            return opts;
        }

        function renderPitch(key) {
            if (!formationAssignments[key]) initAssignments(key);
            const slots = FORMATIONS[key];
            const assigned = formationAssignments[key];
            const container = document.getElementById('pitch-positions');
            container.innerHTML = '';

            slots.forEach((slot, i) => {
                const playerName = assigned[i] || '';
                const filled = playerName !== '';
                const isGk = !!slot.gk;
                const isInjured = filled && injuredPlayers.has(playerName);

                const avatarBg = isInjured ? 'bg-error-container' : (isGk ? 'bg-on-tertiary-container' : (filled ? 'bg-secondary-fixed' : 'bg-white'));
                const avatarBorder = isInjured ? 'border-4 border-error' : ((filled || isGk) ? 'border-4 border-white' : 'border-4 border-outline-variant');
                const iconColor = isInjured ? 'text-error' : ((filled || isGk) ? 'text-primary' : 'text-outline');
                const icon = isInjured ? 'medical_services' : (isGk ? 'pan_tool' : (filled ? 'person' : 'add'));
                const labelStyle = filled ? 'text-white' : 'text-white/50 italic';

                const node = document.createElement('div');
                node.className = 'player-node absolute flex flex-col items-center gap-1 group cursor-pointer';
                node.style.top = slot.top + '%';
                node.style.left = slot.left + '%';
                node.style.transform = 'translate(-50%, -50%)';
                node.title = slot.label;
                node.dataset.slotIndex = i;
                node.dataset.slotLabel = slot.label;
                node.dataset.playerName = playerName;
                node.dataset.injured = isInjured ? '1' : '0';

                let aiChip = '';
                if (isInjured) {
                    const suggestion = suggestReplacement(slot.label, key, i);
                    if (suggestion) {
                        aiChip = `
                        <div class="absolute top-full mt-1 w-max max-w-[10.5rem] bg-primary text-white rounded-lg px-2 py-1.5 shadow-xl z-10 flex flex-col items-center gap-1">
                            <span class="text-[9px] uppercase tracking-wide text-secondary-fixed font-bold flex items-center gap-1">
                                <span class="material-symbols-outlined text-[12px]" data-icon="smart_toy">smart_toy</span> AI Suggests
                            </span>
                            <span class="text-label-sm font-bold leading-tight text-center">${suggestion.name} (${suggestion.rating})</span>
                            <button type="button" class="ai-apply-btn bg-secondary-fixed text-on-secondary-fixed text-[10px] font-bold px-2 py-0.5 rounded-full hover:brightness-95" data-slot-index="${i}" data-suggested-name="${suggestion.name}">
                                Ganti Sekarang
                            </button>
                        </div>`;
                    }
                }

                node.innerHTML = `
                    <div class="avatar relative w-14 h-14 rounded-full ${avatarBg} ${avatarBorder} flex items-center justify-center shadow-lg group-hover:scale-110 transition-transform">
                        <span class="material-symbols-outlined ${iconColor} font-bold" data-icon="${icon}">${icon}</span>
                        ${isInjured ? '<span class="absolute -top-1 -right-1 w-4 h-4 bg-error rounded-full flex items-center justify-center text-white text-[10px] font-bold border-2 border-white">!</span>' : ''}
                    </div>
                    <select class="player-select bg-white/10 backdrop-blur-md px-2 py-1 rounded ${labelStyle} font-bold text-label-sm border border-white/20 text-center appearance-none cursor-pointer focus:outline-none focus:ring-2 focus:ring-secondary-container max-w-[8.5rem]" data-slot-index="${i}">
                        ${buildPlayerOptions(slot.label, playerName, key, i)}
                    </select>
                    ${aiChip}
                `;
                container.appendChild(node);
            });
            renderBench();
        }

        // The bench is the active squad not currently assigned to the pitch.
        function renderBench() {
            const list = document.getElementById('bench-player-list');
            const countLabel = document.getElementById('benchCount');
            const slotSelect = document.getElementById('benchTargetSlot');
            const addSelect = document.getElementById('benchAddPlayer');
            const addButton = document.getElementById('addBenchPlayerBtn');
            if (!list || !countLabel || !slotSelect || !addSelect || !addButton) return;

            const assignedNames = new Set((formationAssignments[currentFormation] || []).filter(Boolean));
            const eligibleByName = new Map();
            PLAYER_DB.forEach(player => {
                if (!assignedNames.has(player.name) && !injuredPlayers.has(player.name) && !eligibleByName.has(player.name)) {
                    eligibleByName.set(player.name, player);
                }
            });
            benchPlayerNames.forEach(name => { if (!eligibleByName.has(name)) benchPlayerNames.delete(name); });
            const substitutes = [...benchPlayerNames].map(name => eligibleByName.get(name)).filter(Boolean);
            const available = [...eligibleByName.values()].filter(player => !benchPlayerNames.has(player.name));

            const oldSlot = slotSelect.value;
            slotSelect.innerHTML = FORMATIONS[currentFormation].map((slot, index) => {
                const playerName = formationAssignments[currentFormation][index] || '';
                const suffix = playerName ? ` — ${playerName}` : ' — kosong';
                return `<option value="${index}">${slot.label}${suffix}</option>`;
            }).join('');
            if (oldSlot && Number(oldSlot) < FORMATIONS[currentFormation].length) slotSelect.value = oldSlot;

            const oldAddName = addSelect.value;
            addSelect.innerHTML = '<option value="">Pilih pemain...</option>' + available.map(player =>
                `<option value="${player.name}">${player.name} — ${player.pos.length ? player.pos.join('/') : 'Posisi umum'} (Rating ${player.rating})</option>`
            ).join('');
            if (oldAddName && available.some(player => player.name === oldAddName)) addSelect.value = oldAddName;
            addButton.disabled = available.length === 0;
            addButton.classList.toggle('opacity-50', addButton.disabled);

            countLabel.textContent = `Bench (${substitutes.length})`;
            list.innerHTML = '';
            const message = document.getElementById('benchMessage');
            if (!available.length && !substitutes.length) {
                list.innerHTML = '<p class="text-label-sm text-outline italic">Tiada pemain yang boleh ditambah ke bangku simpanan.</p>';
            } else if (!substitutes.length) {
                list.innerHTML = '<p class="text-label-sm text-outline italic">Belum ada pemain simpanan. Pilih pemain di atas dan tekan Tambah.</p>';
            }

            if (message) message.textContent = available.length
                ? 'Tambah pemain secara manual. Pilih posisi dan tekan Ganti untuk membuat pertukaran.'
                : 'Semua pemain aktif sudah berada dalam lineup atau senarai simpanan.';
            substitutes.forEach(player => {
                const row = document.createElement('div');
                row.className = 'flex items-center justify-between gap-3 p-3 bg-surface-container-low rounded-lg border border-transparent hover:border-primary-container transition-all';
                const name = document.createElement('p');
                name.className = 'font-bold text-label-md text-on-surface';
                name.textContent = player.name;
                const role = document.createElement('p');
                role.className = 'text-label-sm text-outline';
                role.textContent = `${player.pos.length ? player.pos.join(' / ') : 'Posisi umum'} • Rating ${player.rating}`;
                const details = document.createElement('div');
                details.className = 'min-w-0';
                details.append(name, role);
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'bench-substitute-btn shrink-0 px-3 py-2 bg-primary text-white text-label-sm font-bold rounded-lg hover:bg-primary-container transition-colors';
                button.textContent = 'Ganti';
                button.dataset.playerId = player.id;
                row.append(details, button);
                list.appendChild(row);
            });
        }

        document.getElementById('addBenchPlayerBtn').addEventListener('click', () => {
            const playerName = document.getElementById('benchAddPlayer').value;
            if (!playerName || benchPlayerNames.has(playerName)) return;
            benchPlayerNames.add(playerName);
            renderBench();
            document.getElementById('benchMessage').textContent = `${playerName} ditambah ke senarai substitutes.`;
        });

        document.getElementById('bench-player-list').addEventListener('click', (e) => {
            const button = e.target.closest('.bench-substitute-btn');
            if (!button) return;
            const player = PLAYER_DB.find(p => Number(p.id) === Number(button.dataset.playerId));
            const slotIndex = Number(document.getElementById('benchTargetSlot').value);
            if (!player || !Number.isInteger(slotIndex) || !FORMATIONS[currentFormation][slotIndex]) return;
            const slot = FORMATIONS[currentFormation][slotIndex];
            replacePlayerAtSlot(slotIndex, player.name);
            renderPitch(currentFormation);
            const message = document.getElementById('benchMessage');
            if (message) message.textContent = `${player.name} dimasukkan ke posisi ${slot.label}. Pemain yang diganti kini berada dalam senarai simpanan.`;
        });

        // AI CHIP: apply the suggested replacement directly onto the pitch
        document.getElementById('pitch-positions').addEventListener('click', (e) => {
            const btn = e.target.closest('.ai-apply-btn');
            if (!btn) return;
            e.stopPropagation();
            const idx = Number(btn.dataset.slotIndex);
            replacePlayerAtSlot(idx, btn.dataset.suggestedName);
            renderPitch(currentFormation);
        });

        // AI STATUS STRIP (below the pitch) — shows a chip for every currently-injured
        // starter, with a quick "Sedia" button to clear the status without right-clicking.
        function renderAIStatusList() {
            const list = document.getElementById('ai-status-list');
            if (!list) return;
            list.innerHTML = '';
            if (injuredPlayers.size === 0) {
                list.innerHTML = '<p class="text-label-sm text-outline italic">Semua pemain starting sedia bermain.</p>';
                return;
            }
            injuredPlayers.forEach(name => {
                const chip = document.createElement('div');
                chip.className = 'flex items-center gap-2 bg-error-container/40 border border-error/30 text-error rounded-full pl-3 pr-1.5 py-1';
                chip.innerHTML = `
                    <span class="material-symbols-outlined text-[16px]" data-icon="medical_services">medical_services</span>
                    <span class="text-label-sm font-bold">${name}</span>
                    <button type="button" class="clear-injury-btn bg-white text-error text-[10px] font-bold px-2 py-1 rounded-full hover:bg-error hover:text-white transition-colors" data-player-name="${name}">
                        Sedia
                    </button>
                `;
                list.appendChild(chip);
            });
        }

        document.getElementById('ai-status-list').addEventListener('click', (e) => {
            const btn = e.target.closest('.clear-injury-btn');
            if (!btn) return;
            injuredPlayers.delete(btn.dataset.playerName);
            renderAIStatusList();
            renderPitch(currentFormation);
        });

        // RIGHT-CLICK CONTEXT MENU on any pitch position:
        // -> Tandakan Cedera / Tandakan Sedia
        // -> Tukar Pemain (top 3 AI-ranked suggestions for that slot)
        // -> Kosongkan Posisi
        const contextMenuEl = document.getElementById('context-menu');

        function closeContextMenu() {
            contextMenuEl.classList.add('hidden');
            contextMenuEl.innerHTML = '';
        }

        function openContextMenu(x, y, node) {
            const idx = Number(node.dataset.slotIndex);
            const slotLabel = node.dataset.slotLabel;
            const playerName = node.dataset.playerName;
            const isInjured = node.dataset.injured === '1';
            const filled = playerName !== '';

            // Top 3 AI-ranked candidates for this slot (excludes players already on the pitch elsewhere)
            const compatTags = SLOT_COMPAT[slotLabel] || [slotLabel];
            const assigned = formationAssignments[currentFormation] || [];
            const takenNames = assigned.filter((n, i) => i !== idx && n);
            const ranked = PLAYER_DB
                .filter(p => !takenNames.includes(p.name) && p.name !== playerName && !injuredPlayers.has(p.name))
                .filter(p => p.pos.some(tag => compatTags.includes(tag)))
                .sort((a, b) => b.rating - a.rating)
                .slice(0, 3)
                .map(p => ({ ...p, isMatch: true }));

            let html = `<div class="px-4 py-2 border-b border-outline-variant">
                <p class="text-label-sm font-bold text-on-surface">${slotLabel}</p>
                <p class="text-[11px] text-outline">${filled ? playerName : 'Posisi kosong'}</p>
            </div>`;

            if (filled) {
                html += `<button type="button" class="ctx-toggle-injury w-full text-left px-4 py-2.5 text-label-sm font-medium hover:bg-surface-container-low flex items-center gap-2 ${isInjured ? 'text-primary' : 'text-error'}">
                    <span class="material-symbols-outlined text-[18px]" data-icon="${isInjured ? 'check_circle' : 'medical_services'}">${isInjured ? 'check_circle' : 'medical_services'}</span>
                    ${isInjured ? 'Tandakan Sedia' : 'Tandakan Cedera'}
                </button>`;
            }

            html += `<div class="px-4 pt-2 pb-1 text-[11px] font-bold text-outline uppercase tracking-wide flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px]" data-icon="smart_toy">smart_toy</span> Tukar Pemain — Cadangan AI
            </div>`;

            if (ranked.length === 0) {
                html += `<p class="px-4 py-2 text-label-sm text-outline italic">Tiada pemain lain tersedia.</p>`;
            } else {
                ranked.forEach(p => {
                    html += `<button type="button" class="ctx-swap-player w-full text-left px-4 py-2 text-label-sm hover:bg-surface-container-low flex items-center justify-between" data-suggested-name="${p.name}">
                        <span class="flex items-center gap-2">${p.name} ${p.isMatch ? '<span class=\"text-[10px] bg-primary-fixed/40 text-primary font-bold px-1.5 py-0.5 rounded-full\">FIT</span>' : ''}</span>
                        <span class="text-outline font-bold">${p.rating}</span>
                    </button>`;
                });
            }

            if (filled) {
                html += `<div class="border-t border-outline-variant mt-1 pt-1">
                    <button type="button" class="ctx-clear-slot w-full text-left px-4 py-2.5 text-label-sm font-medium text-outline hover:bg-surface-container-low flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]" data-icon="close">close</span> Kosongkan Posisi
                    </button>
                </div>`;
            }

            contextMenuEl.innerHTML = html;
            contextMenuEl.dataset.slotIndex = idx;

            // Position within viewport bounds
            contextMenuEl.classList.remove('hidden');
            const menuRect = contextMenuEl.getBoundingClientRect();
            const maxX = window.innerWidth - menuRect.width - 8;
            const maxY = window.innerHeight - menuRect.height - 8;
            contextMenuEl.style.left = Math.min(x, maxX) + 'px';
            contextMenuEl.style.top = Math.min(y, maxY) + 'px';
        }

        document.getElementById('pitch-positions').addEventListener('contextmenu', (e) => {
            const node = e.target.closest('.player-node');
            if (!node) return;
            e.preventDefault();
            openContextMenu(e.clientX, e.clientY, node);
        });

        contextMenuEl.addEventListener('click', (e) => {
            const idx = Number(contextMenuEl.dataset.slotIndex);
            const toggleBtn = e.target.closest('.ctx-toggle-injury');
            const swapBtn = e.target.closest('.ctx-swap-player');
            const clearBtn = e.target.closest('.ctx-clear-slot');

            if (toggleBtn) {
                const name = formationAssignments[currentFormation][idx];
                if (injuredPlayers.has(name)) {
                    injuredPlayers.delete(name);
                } else {
                    injuredPlayers.add(name);
                }
                renderAIStatusList();
                renderPitch(currentFormation);
            } else if (swapBtn) {
                replacePlayerAtSlot(idx, swapBtn.dataset.suggestedName);
                renderPitch(currentFormation);
            } else if (clearBtn) {
                formationAssignments[currentFormation][idx] = '';
                renderPitch(currentFormation);
            }
            closeContextMenu();
        });

        document.addEventListener('click', (e) => {
            if (!contextMenuEl.contains(e.target)) closeContextMenu();
        });
        document.addEventListener('contextmenu', (e) => {
            if (!e.target.closest('.player-node')) closeContextMenu();
        });
        window.addEventListener('scroll', closeContextMenu, true);

        // TACTICAL HISTORY — past matches with the formation & starting XI used,
        // so the coach can review previous tactical setups.
        const TACTICAL_HISTORY = [];

        function renderTacticalHistory() {
            const list = document.getElementById('tactical-history-list');
            if (!list) return;
            list.innerHTML = '';
            TACTICAL_HISTORY.forEach((entry, idx) => {
                const row = document.createElement('div');
                row.className = 'p-3 border border-outline-variant rounded-lg hover:border-primary-container transition-all';
                row.innerHTML = `
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-bold text-label-sm text-on-surface leading-tight">${entry.matchName}</p>
                            <p class="text-[11px] text-outline mt-0.5">${entry.date}</p>
                        </div>
                        <span class="shrink-0 text-[10px] font-bold px-2 py-1 rounded-full ${entry.result.startsWith('W') ? 'bg-primary-fixed/40 text-primary' : entry.result.startsWith('D') ? 'bg-secondary-fixed/40 text-on-secondary-fixed-variant' : 'bg-error-container text-error'}">${entry.result}</span>
                    </div>
                    <div class="flex items-center justify-between mt-2">
                        <span class="text-[11px] font-bold text-outline bg-surface-container-low px-2 py-1 rounded-full">${entry.formation}</span>
                        <button type="button" class="view-history-btn text-label-sm font-bold text-primary hover:underline" data-history-index="${idx}">
                            Lihat Taktik
                        </button>
                    </div>
                `;
                list.appendChild(row);
            });
        }

        document.getElementById('tactical-history-list').addEventListener('click', (e) => {
            const btn = e.target.closest('.view-history-btn');
            if (!btn) return;
            const entry = TACTICAL_HISTORY[Number(btn.dataset.historyIndex)];
            if (!entry) return;

            currentFormation = entry.formation;
            document.getElementById('formationSelect').value = entry.formation;
            formationAssignments[entry.formation] = FORMATIONS[entry.formation].map((slot, i) => entry.assignments[i] || '');
            document.getElementById('matchNameInput').value = `${entry.matchName} — ${entry.date} (${entry.result})`;
            renderPitch(currentFormation);
        });

        // SAVE LINE-UP — pushes the current setup into tactical history for future review
        const saveLineupBtn = document.getElementById('saveLineupBtn');
        if (saveLineupBtn) {
            saveLineupBtn.addEventListener('click', () => {
                const matchNameValue = document.getElementById('matchNameInput').value.trim() || 'Perlawanan Tanpa Nama';
                TACTICAL_HISTORY.unshift({
                    matchName: matchNameValue,
                    date: new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }),
                    formation: currentFormation,
                    result: 'Belum Dimainkan',
                    assignments: [...formationAssignments[currentFormation]]
                });
                renderTacticalHistory();
                const originalText = saveLineupBtn.textContent;
                saveLineupBtn.textContent = 'Line-up Disimpan ✓';
                setTimeout(() => { saveLineupBtn.textContent = originalText; }, 1800);
            });
        }

        // Formation dropdown: rebuild the whole pitch layout when changed
        document.getElementById('formationSelect').addEventListener('change', (e) => {
            currentFormation = e.target.value;
            renderPitch(currentFormation);
        });

        document.getElementById('autoLineupBtn').addEventListener('click', generateAutomaticLineup);

        // Player dropdown: update the assigned player for that position box
        document.getElementById('pitch-positions').addEventListener('change', (e) => {
            if (!e.target.classList.contains('player-select')) return;
            e.stopPropagation();
            const idx = Number(e.target.dataset.slotIndex);
            replacePlayerAtSlot(idx, e.target.value);
            renderPitch(currentFormation);
        });

        // Click on an avatar (not the dropdown) gives temporary focus feedback
        document.getElementById('pitch-positions').addEventListener('click', (e) => {
            const avatar = e.target.closest('.avatar');
            if (!avatar) return;
            e.stopPropagation();
            avatar.classList.toggle('ring-4');
            avatar.classList.toggle('ring-secondary-container');
        });

        document.addEventListener('click', () => {
            document.querySelectorAll('#pitch-positions .avatar').forEach(a => {
                a.classList.remove('ring-4', 'ring-secondary-container');
            });
        });

        // Prefill "Nama Perlawanan" when arriving from the Training Plan's
        // Friendly Match form (?match=&date=&day=&time=&venue=)
        (function prefillFromFriendlyMatchForm() {
            const params = new URLSearchParams(window.location.search);
            const match = params.get('match');
            if (!match) return;

            const date = params.get('date');
            const day = params.get('day');
            const time = params.get('time');
            const venue = params.get('venue');

            const monthNamesMY = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
            let dateLabel = '';
            if (date) {
                const [y, m, d] = date.split('-').map(Number);
                if (y && m && d) dateLabel = `${d} ${monthNamesMY[m - 1]} ${y}`;
            }

            const metaParts = [day, dateLabel, time, venue].filter(Boolean).join(' • ');
            const input = document.getElementById('matchNameInput');
            if (input) input.value = metaParts ? `${match} — ${metaParts}` : match;
        })();

        // Initial render
        renderPitch(currentFormation);
        renderAIStatusList();
        renderTacticalHistory();
    </script>
</body></html>
