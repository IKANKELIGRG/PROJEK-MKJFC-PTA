<?php
require '../includes/auth.php';
require '../config/db.php';
require '../includes/csrf.php';
wajib_login('pengurusan');

function inisial($nama) {   // 'Padhli Bin Mat' menjadi 'PB'
    preg_match_all('/(?<=^|\s)\p{L}/u', $nama, $m);
    return strtoupper(implode('', array_slice($m[0], 0, 2)));
}

// Adakah pengenal (username atau emel) ini sudah digunakan oleh orang lain?
// Semak jurulatih lain DAN admin, kerana login membandingkan ID dengan emel admin dahulu.
function id_digunakan($conn, $nilai, $kecuali_id) {
    $s = $conn->prepare("SELECT 1 FROM tbl_jurulatih WHERE id_jurulatih <> ? AND (username = ? OR email = ?) LIMIT 1");
    $s->bind_param("iss", $kecuali_id, $nilai, $nilai);
    $s->execute();
    if ($s->get_result()->fetch_row()) return true;
    $s = $conn->prepare("SELECT 1 FROM tbl_pengurusan WHERE email = ? LIMIT 1");
    $s->bind_param("s", $nilai);
    $s->execute();
    return (bool) $s->get_result()->fetch_row();
}

// ---- Tetapan ----
$senarai_peranan = ['Head Coach', 'Assistant Coach', 'Goalkeeper Coach', 'Youth Scout'];
foreach ($conn->query("SELECT DISTINCT peranan FROM tbl_jurulatih WHERE peranan IS NOT NULL AND peranan <> '' ORDER BY peranan") as $r) {
    if (!in_array($r['peranan'], $senarai_peranan, true)) $senarai_peranan[] = $r['peranan'];   // peranan sedia ada dalam database
}
$mesej_ok = [
    'baru'   => 'Jurulatih berjaya didaftarkan.',
    'kemas'  => 'Maklumat jurulatih berjaya dikemas kini.',
    'status' => 'Status jurulatih berjaya dikemas kini.',
    'padam'  => 'Jurulatih berjaya dipadam.',
];
$ok = $_GET['ok'] ?? '';
$error_halaman = '';
$ralat = [];
$buka_modal = false;
$borang = ['id' => 0, 'nama' => '', 'peranan' => $senarai_peranan[0], 'email' => '', 'no_telefon' => '', 'username' => '', 'lesen' => ''];

// ---- Tindakan POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if (!csrf_semak()) {
        $error_halaman = 'Sesi tamat. Sila muat semula halaman dan cuba lagi.';

    } elseif ($aksi === 'simpan') {
        $id = (int) ($_POST['id_jurulatih'] ?? 0);
        $borang = [
            'id'         => $id,
            'nama'       => trim($_POST['nama'] ?? ''),
            'peranan'    => trim($_POST['peranan'] ?? ''),
            'email'      => trim($_POST['email'] ?? ''),
            'no_telefon' => trim($_POST['no_telefon'] ?? ''),
            'username'   => trim($_POST['username'] ?? ''),
            'lesen'      => trim($_POST['lesen'] ?? ''),
        ];
        $kata   = $_POST['kata_laluan'] ?? '';
        $sahkan = $_POST['sahkan_kata_laluan'] ?? '';

        if ($id > 0) {
            $s = $conn->prepare("SELECT 1 FROM tbl_jurulatih WHERE id_jurulatih = ?");
            $s->bind_param("i", $id);
            $s->execute();
            if (!$s->get_result()->fetch_row()) $ralat[] = 'Jurulatih tidak dijumpai.';
        }
        if (!preg_match('/^.{1,100}$/su', $borang['nama'])) $ralat[] = 'Nama diperlukan (maksimum 100 aksara).';
        if (!in_array($borang['peranan'], $senarai_peranan, true)) $ralat[] = 'Peranan tidak sah.';
        if (!filter_var($borang['email'], FILTER_VALIDATE_EMAIL) || strlen($borang['email']) > 100) {
            $ralat[] = 'Alamat emel tidak sah.';
        } elseif (id_digunakan($conn, $borang['email'], $id)) {
            $ralat[] = 'Emel ini sudah digunakan.';
        }
        if ($borang['no_telefon'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $borang['no_telefon'])) {
            $ralat[] = 'Nombor telefon tidak sah.';
        }
        if (!preg_match('/^[A-Za-z0-9_.@-]{3,50}$/', $borang['username'])) {
            $ralat[] = 'Username mesti 3 hingga 50 aksara (huruf, nombor, _ . @ -).';
        } elseif (id_digunakan($conn, $borang['username'], $id)) {
            $ralat[] = 'Username ini sudah digunakan.';
        }
        if (strlen($borang['lesen']) > 50) $ralat[] = 'Lesen terlalu panjang (maksimum 50 aksara).';

        // Kata laluan: wajib untuk jurulatih baru; semasa edit hanya jika diisi
        if ($id === 0 || $kata !== '' || $sahkan !== '') {
            if (strlen($kata) < 8)        $ralat[] = 'Kata laluan mesti sekurang-kurangnya 8 aksara.';
            elseif (strlen($kata) > 72)   $ralat[] = 'Kata laluan terlalu panjang (maksimum 72 aksara).';
            elseif ($kata !== $sahkan)    $ralat[] = 'Kata laluan tidak sepadan.';
        }

        if (!$ralat) {
            try {
                if ($id === 0) {
                    $hash = password_hash($kata, PASSWORD_DEFAULT);
                    $s = $conn->prepare("INSERT INTO tbl_jurulatih (nama, username, email, kata_laluan, peranan, no_telefon, lesen, status, tarikh_daftar)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'Active', CURDATE())");
                    $s->bind_param("sssssss", $borang['nama'], $borang['username'], $borang['email'], $hash,
                        $borang['peranan'], $borang['no_telefon'], $borang['lesen']);
                    $s->execute();
                    header("Location: coach_management.php?ok=baru");
                } else {
                    if ($kata !== '') {
                        $hash = password_hash($kata, PASSWORD_DEFAULT);
                        $s = $conn->prepare("UPDATE tbl_jurulatih SET nama = ?, username = ?, email = ?, kata_laluan = ?, peranan = ?, no_telefon = ?, lesen = ? WHERE id_jurulatih = ?");
                        $s->bind_param("sssssssi", $borang['nama'], $borang['username'], $borang['email'], $hash,
                            $borang['peranan'], $borang['no_telefon'], $borang['lesen'], $id);
                    } else {
                        $s = $conn->prepare("UPDATE tbl_jurulatih SET nama = ?, username = ?, email = ?, peranan = ?, no_telefon = ?, lesen = ? WHERE id_jurulatih = ?");
                        $s->bind_param("ssssssi", $borang['nama'], $borang['username'], $borang['email'],
                            $borang['peranan'], $borang['no_telefon'], $borang['lesen'], $id);
                    }
                    $s->execute();
                    header("Location: coach_management.php?ok=kemas");
                }
                exit;
            } catch (mysqli_sql_exception $e) {
                $ralat[] = ($e->getCode() == 1062) ? 'Username atau emel ini sudah digunakan.' : 'Gagal menyimpan. Sila cuba lagi.';
            }
        }
        $buka_modal = true;

    } elseif ($aksi === 'tukar_status') {
        $id = (int) ($_POST['id_jurulatih'] ?? 0);
        $baru = (($_POST['status_baru'] ?? '') === 'Active') ? 'Active' : 'Inactive';
        $s = $conn->prepare("UPDATE tbl_jurulatih SET status = ? WHERE id_jurulatih = ?");
        $s->bind_param("si", $baru, $id);
        $s->execute();
        header("Location: coach_management.php?ok=status");
        exit;

    } elseif ($aksi === 'padam') {
        $id = (int) ($_POST['id_jurulatih'] ?? 0);
        // Jangan padam jurulatih yang ada rekod (jadual, kehadiran, statistik, taktikal)
        $bil = 0;
        foreach (['tbl_jadual_latihan', 'tbl_kehadiran', 'tbl_statistik', 'tbl_taktikal'] as $jadual) {
            $s = $conn->prepare("SELECT COUNT(*) FROM $jadual WHERE id_jurulatih = ?");
            $s->bind_param("i", $id);
            $s->execute();
            $bil += (int) $s->get_result()->fetch_row()[0];
        }
        if ($bil > 0) {
            $error_halaman = "Jurulatih ini mempunyai $bil rekod (sesi latihan, kehadiran, statistik atau taktikal) dan tidak boleh dipadam. Nyahaktifkan sahaja supaya sejarah kekal.";
        } else {
            $s = $conn->prepare("DELETE FROM tbl_jurulatih WHERE id_jurulatih = ?");
            $s->bind_param("i", $id);
            $s->execute();
            header("Location: coach_management.php?ok=padam");
            exit;
        }
    }
}

// ---- Buka borang edit (URL: ?edit=3) ----
if (!$buka_modal && isset($_GET['edit'])) {
    $eid = (int) $_GET['edit'];
    $s = $conn->prepare("SELECT id_jurulatih, nama, peranan, email, no_telefon, username, lesen FROM tbl_jurulatih WHERE id_jurulatih = ?");
    $s->bind_param("i", $eid);
    $s->execute();
    if ($row = $s->get_result()->fetch_assoc()) {
        $borang = [
            'id'         => (int) $row['id_jurulatih'],
            'nama'       => $row['nama'],
            'peranan'    => $row['peranan'] ?? $senarai_peranan[0],
            'email'      => $row['email'],
            'no_telefon' => $row['no_telefon'] ?? '',
            'username'   => $row['username'],
            'lesen'      => $row['lesen'] ?? '',
        ];
        $buka_modal = true;
    }
}

// ---- Penapis senarai (URL: ?q=...&peranan=...&status=...) ----
$q = trim($_GET['q'] ?? '');
$f_peranan = $_GET['peranan'] ?? '';
$f_status  = $_GET['status'] ?? '';
if (!in_array($f_peranan, $senarai_peranan, true)) $f_peranan = '';
if (!in_array($f_status, ['Active', 'Inactive'], true)) $f_status = '';

$syarat = []; $jenis = ''; $param = [];
if ($q !== '') {
    $kad = '%' . addcslashes($q, '\\%_') . '%';
    $syarat[] = "(nama LIKE ? OR username LIKE ? OR email LIKE ?)";
    $jenis .= 'sss'; array_push($param, $kad, $kad, $kad);
}
if ($f_peranan !== '') { $syarat[] = "peranan = ?"; $jenis .= 's'; $param[] = $f_peranan; }
if ($f_status !== '')  { $syarat[] = "status = ?";  $jenis .= 's'; $param[] = $f_status; }

$sql = "SELECT * FROM tbl_jurulatih" . ($syarat ? " WHERE " . implode(' AND ', $syarat) : '') . " ORDER BY nama";
$stmt = $conn->prepare($sql);
if ($jenis !== '') $stmt->bind_param($jenis, ...$param);
$stmt->execute();
$jurulatih = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ---- Kad statistik (semua jurulatih, tidak terkesan dengan penapis) ----
$st = $conn->query("SELECT COUNT(*) AS jumlah, COALESCE(SUM(status = 'Active'), 0) AS aktif,
        COALESCE(SUM(lesen IS NOT NULL AND lesen <> ''), 0) AS berlesen FROM tbl_jurulatih")->fetch_assoc();
$jumlah    = (int) $st['jumlah'];
$bil_aktif = (int) $st['aktif'];
$peratus_lesen = $jumlah ? (int) round(100 * $st['berlesen'] / $jumlah) : 0;

$warna_avatar = ['bg-tertiary-fixed text-on-tertiary-fixed', 'bg-primary-fixed text-on-primary-fixed', 'bg-secondary-fixed text-on-secondary-fixed'];
$warna_peranan = ['text-tertiary border-tertiary/20', 'text-secondary border-secondary/20', 'text-on-surface-variant border-outline-variant'];
$kelas_input = 'w-full px-4 py-3 bg-surface-container-lowest border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary transition-all text-body-md outline-none';
?>

<!DOCTYPE html><html class="light" lang="ms"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Coach Management | MKJFC</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&amp;display=swap" rel="stylesheet">
<!-- Tailwind Configuration -->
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
          }
        }
      }
    </script>
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }
        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #bfc9c3; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #707974; }
    </style>
</head>
<body class="bg-background text-on-background antialiased overflow-hidden">
<!-- Sidebar Navigation -->
<?php require __DIR__ . '/_sidebar.php'; ?>
<!-- Top Navigation Bar -->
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
<!-- Main Content Canvas -->
<main class="ml-[280px] mt-[72px] h-[calc(100vh-72px)] overflow-y-auto p-margin-desktop">
<?php if (isset($mesej_ok[$ok])): ?>
<div class="mb-stack-lg bg-primary-fixed text-on-primary-fixed px-6 py-4 rounded-xl font-bold"><?= htmlspecialchars($mesej_ok[$ok]) ?></div>
<?php endif; ?>
<?php if ($error_halaman): ?>
<div class="mb-stack-lg bg-error-container text-on-error-container px-6 py-4 rounded-xl"><?= htmlspecialchars($error_halaman) ?></div>
<?php endif; ?>
<!-- Header Actions -->
<section class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-stack-lg">
<div>
<h3 class="text-headline-md font-headline-md text-primary">Coaching Staff</h3>
</div>
<button type="button" class="bg-primary text-on-primary px-6 py-3 rounded-lg font-label-md flex items-center gap-2 hover:bg-primary-container hover:text-primary-fixed transition-all active:scale-95" onclick="bukaBaru()">
<span class="material-symbols-outlined">person_add</span>
Register New Coach
</button>
</section>
<!-- Stats Overview (Bento Grid Style) -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-gutter mb-stack-lg">
<div class="bg-surface p-6 rounded-xl border border-outline-variant hover:shadow-md transition-all group">
<div class="flex justify-between items-start">
<span class="material-symbols-outlined text-primary bg-primary-container p-2 rounded-lg">sports_soccer</span>
<span class="text-on-secondary-container text-label-sm font-bold bg-secondary-container px-2 py-1 rounded">Staff</span>
</div>
<div class="mt-4">
<h4 class="text-display-lg font-display-lg text-primary"><?= $jumlah ?></h4>
<p class="text-label-md text-on-surface-variant">Total Coaches</p>
</div>
</div>
<div class="bg-surface p-6 rounded-xl border border-outline-variant hover:shadow-md transition-all">
<div class="flex justify-between items-start">
<span class="material-symbols-outlined text-primary bg-primary-container p-2 rounded-lg">check_circle</span>
</div>
<div class="mt-4">
<h4 class="text-display-lg font-display-lg text-primary"><?= $bil_aktif ?></h4>
<p class="text-label-md text-on-surface-variant">Active Now</p>
</div>
</div>
<div class="bg-surface p-6 rounded-xl border border-outline-variant hover:shadow-md transition-all">
<div class="flex justify-between items-start">
<span class="material-symbols-outlined text-primary bg-primary-container p-2 rounded-lg">verified</span>
</div>
<div class="mt-4">
<h4 class="text-display-lg font-display-lg text-primary"><?= $peratus_lesen ?>%</h4>
<p class="text-label-md text-on-surface-variant">Licensed Coaches</p>
</div>
</div>
</div>
<!-- Search and Filters -->
<form method="get" class="bg-surface p-4 rounded-t-xl border-x border-t border-outline-variant flex flex-wrap gap-4 items-center bg-surface-container-lowest">
<div class="relative flex-grow max-w-md">
<span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-sm">search</span>
<input name="q" value="<?= htmlspecialchars($q) ?>" class="w-full pl-10 pr-4 py-2 border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary focus:border-primary transition-all text-body-md outline-none" placeholder="Filter by name, username or email..." type="text">
</div>
<select name="peranan" class="px-4 py-2 border border-outline-variant rounded-lg text-label-md outline-none focus:ring-2 focus:ring-primary">
<option value="">All Roles</option>
<?php foreach ($senarai_peranan as $pr): ?>
<option value="<?= htmlspecialchars($pr) ?>" <?= $pr === $f_peranan ? 'selected' : '' ?>><?= htmlspecialchars($pr) ?></option>
<?php endforeach; ?>
</select>
<select name="status" class="px-4 py-2 border border-outline-variant rounded-lg text-label-md outline-none focus:ring-2 focus:ring-primary">
<option value="">Status: All</option>
<option value="Active" <?= $f_status === 'Active' ? 'selected' : '' ?>>Active</option>
<option value="Inactive" <?= $f_status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
</select>
<button type="submit" class="bg-primary text-on-primary w-56 px-8 py-3.5 rounded-lg font-label-md flex items-center justify-center gap-2 hover:bg-primary-container hover:text-on-primary-container transition-all">
<span class="material-symbols-outlined">search</span>
Search
</button>
</form>
<!-- Main Data Table -->
<div class="bg-surface rounded-b-xl border border-outline-variant overflow-hidden">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-low">
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider font-bold">Coach ID</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider font-bold">Name</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider font-bold">Username</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider font-bold">Phone</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider font-bold">Role</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider font-bold">Status</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant uppercase tracking-wider font-bold text-right">Actions</th>
</tr>
</thead>
<tbody class="divide-y divide-outline-variant/30">
<?php if (!$jurulatih): ?>
<tr><td colspan="7" class="px-6 py-8 text-center text-outline">Tiada jurulatih dijumpai.</td></tr>
<?php endif; ?>
<?php foreach ($jurulatih as $j):
    $aktif = ($j['status'] === 'Active');
    $idx_peranan = array_search($j['peranan'], $senarai_peranan, true); ?>
<tr class="hover:bg-primary-fixed/5 transition-colors group">
<td class="px-6 py-4 text-label-md font-mono text-on-surface-variant">#C-<?= str_pad($j['id_jurulatih'], 4, '0', STR_PAD_LEFT) ?></td>
<td class="px-6 py-4">
<div class="flex items-center gap-3">
<div class="w-8 h-8 rounded-full <?= $warna_avatar[$j['id_jurulatih'] % 3] ?> flex items-center justify-center font-bold text-xs"><?= htmlspecialchars(inisial($j['nama'])) ?></div>
<span class="text-body-md font-bold text-on-surface"><?= htmlspecialchars($j['nama']) ?></span>
</div>
</td>
<td class="px-6 py-4 text-body-md text-on-surface-variant"><?= htmlspecialchars($j['username']) ?></td>
<td class="px-6 py-4 text-body-md text-on-surface-variant"><?= htmlspecialchars($j['no_telefon'] ?: '-') ?></td>
<td class="px-6 py-4">
<span class="text-label-sm font-bold <?= $warna_peranan[($idx_peranan === false ? 2 : $idx_peranan) % 3] ?> border px-2 py-1 rounded"><?= htmlspecialchars($j['peranan'] ?: '-') ?></span>
</td>
<td class="px-6 py-4">
<?php if ($aktif): ?>
<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-on-primary-container text-primary-container">
<span class="w-1.5 h-1.5 rounded-full bg-primary-container mr-1.5"></span>
Active
</span>
<?php else: ?>
<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-surface-container-high text-on-surface-variant">
<span class="w-1.5 h-1.5 rounded-full bg-on-surface-variant mr-1.5"></span>
Inactive
</span>
<?php endif; ?>
</td>
<td class="px-6 py-4 text-right">
<div class="flex justify-end gap-2">
<a href="coach_management.php?edit=<?= (int) $j['id_jurulatih'] ?>" class="p-1.5 text-on-surface-variant hover:text-primary transition-colors" title="Edit"><span class="material-symbols-outlined text-lg">edit</span></a>
<form method="post" class="inline" onsubmit="return confirm('<?= $aktif ? 'Nyahaktifkan' : 'Aktifkan' ?> jurulatih ini?')">
<?= csrf_field() ?>
<input type="hidden" name="aksi" value="tukar_status">
<input type="hidden" name="id_jurulatih" value="<?= (int) $j['id_jurulatih'] ?>">
<input type="hidden" name="status_baru" value="<?= $aktif ? 'Inactive' : 'Active' ?>">
<button type="submit" class="p-1.5 text-on-surface-variant <?= $aktif ? 'hover:text-secondary' : 'hover:text-primary' ?> transition-colors" title="<?= $aktif ? 'Deactivate' : 'Activate' ?>"><span class="material-symbols-outlined text-lg"><?= $aktif ? 'block' : 'check_circle' ?></span></button>
</form>
<form method="post" class="inline" onsubmit="return confirm('Padam jurulatih ini secara kekal? Tindakan ini tidak boleh dibatalkan.')">
<?= csrf_field() ?>
<input type="hidden" name="aksi" value="padam">
<input type="hidden" name="id_jurulatih" value="<?= (int) $j['id_jurulatih'] ?>">
<button type="submit" class="p-1.5 text-on-surface-variant hover:text-error transition-colors" title="Delete"><span class="material-symbols-outlined text-lg">delete</span></button>
</form>
</div>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<div class="px-6 py-4 bg-surface-container-lowest flex justify-between items-center border-t border-outline-variant">
<p class="text-label-sm text-on-surface-variant">Showing <?= count($jurulatih) ?> of <?= $jumlah ?> coaches</p>
</div>
</div>
</main>
<!-- Registration / Edit Modal -->
<div class="<?= $buka_modal ? '' : 'hidden ' ?>fixed inset-0 z-[100] flex items-center justify-center bg-primary/40 backdrop-blur-sm p-4 overflow-y-auto" id="registration_modal">
<div class="bg-surface w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden border border-outline-variant my-8">
<div class="bg-primary p-6 flex justify-between items-center">
<div class="text-on-primary">
<h3 class="text-headline-md font-bold"><?= $borang['id'] ? 'Edit Coach' : 'Register New Coach' ?></h3>
<p class="text-label-sm opacity-80"><?= $borang['id'] ? 'Kemas kini maklumat jurulatih' : 'Add a professional to the MKJFC technical team' ?></p>
</div>
<button type="button" class="text-on-primary/60 hover:text-on-primary transition-colors" onclick="tutupModal()">
<span class="material-symbols-outlined text-3xl">close</span>
</button>
</div>
<form method="post" action="coach_management.php" class="p-8 space-y-6" autocomplete="off">
<?= csrf_field() ?>
<input type="hidden" name="aksi" value="simpan">
<input type="hidden" name="id_jurulatih" value="<?= (int) $borang['id'] ?>">
<?php if ($ralat): ?>
<div class="bg-error-container text-on-error-container px-4 py-3 rounded-lg text-body-md space-y-1">
<?php foreach ($ralat as $r): ?><p><?= htmlspecialchars($r) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<!-- Full Name -->
<div class="space-y-1">
<label class="text-label-sm text-on-surface-variant uppercase tracking-wider block">Full Name</label>
<input name="nama" required maxlength="100" value="<?= htmlspecialchars($borang['nama']) ?>" class="<?= $kelas_input ?>" placeholder="e.g. Padhli Bin Mat Husin" type="text">
</div>
<!-- Role -->
<div class="space-y-1">
<label class="text-label-sm text-on-surface-variant uppercase tracking-wider block">Role</label>
<select name="peranan" class="<?= $kelas_input ?>">
<?php foreach ($senarai_peranan as $pr): ?>
<option value="<?= htmlspecialchars($pr) ?>" <?= $pr === $borang['peranan'] ? 'selected' : '' ?>><?= htmlspecialchars($pr) ?></option>
<?php endforeach; ?>
</select>
</div>
<!-- Email -->
<div class="space-y-1">
<label class="text-label-sm text-on-surface-variant uppercase tracking-wider block">Email Address</label>
<input name="email" required maxlength="100" value="<?= htmlspecialchars($borang['email']) ?>" class="<?= $kelas_input ?>" placeholder="coach@mkjfc.com" type="email">
</div>
<!-- Phone -->
<div class="space-y-1">
<label class="text-label-sm text-on-surface-variant uppercase tracking-wider block">Phone Number</label>
<input name="no_telefon" maxlength="20" value="<?= htmlspecialchars($borang['no_telefon']) ?>" class="<?= $kelas_input ?>" placeholder="019-123-4567" type="tel">
</div>
<!-- Username -->
<div class="space-y-1">
<label class="text-label-sm text-on-surface-variant uppercase tracking-wider block">Username</label>
<input name="username" required maxlength="50" value="<?= htmlspecialchars($borang['username']) ?>" class="<?= $kelas_input ?>" placeholder="Unique username" type="text">
</div>
<!-- Licence -->
<div class="space-y-1">
<label class="text-label-sm text-on-surface-variant uppercase tracking-wider block">Coaching Licence</label>
<input name="lesen" maxlength="50" value="<?= htmlspecialchars($borang['lesen']) ?>" class="<?= $kelas_input ?>" placeholder="e.g. AFC C Licence" type="text">
</div>
<!-- Password -->
<div class="space-y-1">
<label class="text-label-sm text-on-surface-variant uppercase tracking-wider block">Password</label>
<input name="kata_laluan" <?= $borang['id'] ? '' : 'required' ?> minlength="8" maxlength="72" class="<?= $kelas_input ?>" placeholder="<?= $borang['id'] ? 'Kosongkan jika tidak mahu tukar' : 'Minimum 8 aksara' ?>" type="password" autocomplete="new-password">
</div>
<!-- Confirm Password -->
<div class="space-y-1">
<label class="text-label-sm text-on-surface-variant uppercase tracking-wider block">Confirm Password</label>
<input name="sahkan_kata_laluan" <?= $borang['id'] ? '' : 'required' ?> minlength="8" maxlength="72" class="<?= $kelas_input ?>" placeholder="••••••••" type="password" autocomplete="new-password">
</div>
</div>
<div class="pt-4 flex gap-4">
<button class="flex-1 py-3 px-6 border border-outline-variant rounded-lg text-label-md font-bold text-on-surface-variant hover:bg-surface-container transition-all" onclick="tutupModal()" type="button">
Cancel
</button>
<button class="flex-[2] py-3 px-6 bg-primary text-on-primary rounded-lg text-label-md font-bold hover:bg-primary-container hover:text-primary-fixed shadow-lg hover:shadow-primary/20 transition-all" type="submit">
<?= $borang['id'] ? 'Save Changes' : 'Save Registration' ?>
</button>
</div>
</form>
</div>
</div>
<script>
        const MODAL_DARI_SERVER = <?= $buka_modal ? 'true' : 'false' ?>;
        const modal = document.getElementById('registration_modal');

        // Borang kosong untuk jurulatih baru: muat semula tanpa ?edit supaya medan bersih
        function bukaBaru() {
            if (MODAL_DARI_SERVER) { location.href = 'coach_management.php?baru=1#baru'; return; }
            modal.classList.remove('hidden');
        }
        function tutupModal() {
            if (MODAL_DARI_SERVER) { location.href = 'coach_management.php'; return; }
            modal.classList.add('hidden');
        }
        if (location.hash === '#baru' && !MODAL_DARI_SERVER) modal.classList.remove('hidden');
        window.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutupModal(); });
    </script>
</body></html>