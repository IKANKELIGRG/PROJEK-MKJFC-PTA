<?php
require '../includes/auth.php';
require '../config/db.php';
require '../includes/csrf.php';
wajib_login('pengurusan');
date_default_timezone_set('Asia/Kuala_Lumpur');

// ---- Tetapan kalendar ----
const JAM_MULA   = 8;      // grid bermula 08:00
const JAM_TAMAT  = 21;     // dan berakhir 21:00
const TINGGI_JAM = 80;     // tinggi satu jam dalam piksel (sepadan dengan h-20)
$senarai_umur = ['U8', 'U10', 'U12', 'U15'];

// ---- Fungsi bantuan ----
function tarikh_sah($s) {
    $d = DateTime::createFromFormat('!Y-m-d', (string) $s);
    return ($d && $d->format('Y-m-d') === $s) ? $d : null;
}
function masa_sah($s) {
    $d = DateTime::createFromFormat('!H:i', (string) $s);
    return ($d && $d->format('H:i') === $s) ? $d : null;
}
function minit($hhmm) {                      // '17:30' atau '17:30:00' menjadi 1050
    [$h, $m] = array_map('intval', explode(':', substr($hhmm, 0, 5)));
    return $h * 60 + $m;
}
function isnin_minggu(DateTime $d) { return (clone $d)->modify('monday this week'); }

function pilih($conn, $sql, $jenis, $param) {   // SELECT dengan parameter dinamik
    $s = $conn->prepare($sql);
    if ($jenis !== '') $s->bind_param($jenis, ...$param);
    $s->execute();
    return $s->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Cari sesi lain yang bertindih (padang yang sama ATAU jurulatih yang sama)
function cari_konflik($conn, $tarikh, $mula, $tamat, $padang, $id_jurulatih, $kecuali_id) {
    $rows = pilih($conn, "SELECT nama_padang, id_jurulatih, masa_mula, masa_tamat FROM tbl_jadual_latihan
        WHERE tarikh = ? AND status <> 'Cancelled' AND id_jadual <> ?
          AND masa_mula < ? AND masa_tamat > ? AND (nama_padang = ? OR id_jurulatih = ?) LIMIT 1",
        "sissii", [$tarikh, $kecuali_id, $tamat . ':00', $mula . ':00', $padang, $id_jurulatih]);
    if (!$rows) return null;
    $r = $rows[0];
    $waktu = substr($r['masa_mula'], 0, 5) . ' - ' . substr($r['masa_tamat'], 0, 5);
    return ($r['nama_padang'] === $padang)
        ? "$padang sudah digunakan pada $waktu."
        : "Jurulatih ini sudah ada sesi lain pada $waktu.";
}

// ---- Senarai rujukan ----
$senarai_padang = ['Padang 1', 'Padang 2'];
foreach ($conn->query("SELECT DISTINCT nama_padang FROM tbl_jadual_latihan WHERE nama_padang IS NOT NULL AND nama_padang <> '' ORDER BY nama_padang") as $r) {
    if (!in_array($r['nama_padang'], $senarai_padang, true)) $senarai_padang[] = $r['nama_padang'];
}
$semua_jurulatih = $conn->query("SELECT id_jurulatih, nama, status FROM tbl_jurulatih ORDER BY nama")->fetch_all(MYSQLI_ASSOC);
$jurulatih_aktif = array_values(array_filter($semua_jurulatih, fn($j) => $j['status'] === 'Active'));
$id_jurulatih_sah = array_map('intval', array_column($semua_jurulatih, 'id_jurulatih'));   // int, supaya in_array ketat berfungsi
$id_jurulatih_aktif = array_map('intval', array_column($jurulatih_aktif, 'id_jurulatih'));

$mesej_ok = [
    'baru'   => 'Sesi latihan berjaya dijadualkan.',
    'kemas'  => 'Sesi latihan berjaya dikemas kini.',
    'batal'  => 'Status sesi berjaya dikemas kini.',
    'padam'  => 'Sesi latihan berjaya dipadam.',
];
$ok = $_GET['ok'] ?? '';
$error_halaman = '';
$ralat = [];
$buka_modal = false;
$borang = ['id' => 0, 'tarikh' => '', 'mula' => '17:00', 'tamat' => '18:30', 'padang' => '', 'umur' => '', 'jurulatih' => 0, 'nota' => ''];
$hari_ini = date('Y-m-d');

// ---- Tindakan POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id_jadual'] ?? 0);

    if (!csrf_semak()) {
        $error_halaman = 'Sesi tamat. Sila muat semula halaman dan cuba lagi.';

    } elseif ($aksi === 'simpan') {
        $borang = [
            'id'        => $id,
            'tarikh'    => trim($_POST['tarikh'] ?? ''),
            'mula'      => trim($_POST['masa_mula'] ?? ''),
            'tamat'     => trim($_POST['masa_tamat'] ?? ''),
            'padang'    => trim($_POST['nama_padang'] ?? ''),
            'umur'      => trim($_POST['kumpulan_umur'] ?? ''),
            'jurulatih' => (int) ($_POST['id_jurulatih'] ?? 0),
            'nota'      => trim($_POST['nota'] ?? ''),
        ];
        $asal = null;
        if ($id > 0) {
            $rows = pilih($conn, "SELECT * FROM tbl_jadual_latihan WHERE id_jadual = ?", "i", [$id]);
            $asal = $rows[0] ?? null;
            if (!$asal) $ralat[] = 'Sesi latihan tidak dijumpai.';
        }

        $d_tarikh = tarikh_sah($borang['tarikh']);
        if (!$d_tarikh) {
            $ralat[] = 'Tarikh tidak sah.';
        } elseif ($borang['tarikh'] < $hari_ini && (!$asal || $asal['tarikh'] !== $borang['tarikh'])) {
            $ralat[] = 'Tarikh sesi tidak boleh pada masa lepas.';
        }

        $mula_ok = masa_sah($borang['mula']);
        $tamat_ok = masa_sah($borang['tamat']);
        if (!$mula_ok || !$tamat_ok) {
            $ralat[] = 'Masa mula dan masa tamat tidak sah.';
        } elseif (minit($borang['mula']) >= minit($borang['tamat'])) {
            $ralat[] = 'Masa tamat mesti selepas masa mula.';
        } elseif (minit($borang['mula']) < JAM_MULA * 60 || minit($borang['tamat']) > JAM_TAMAT * 60) {
            $ralat[] = 'Sesi mesti antara ' . sprintf('%02d:00', JAM_MULA) . ' dan ' . sprintf('%02d:00', JAM_TAMAT) . '.';
        }

        if (!in_array($borang['padang'], $senarai_padang, true)) $ralat[] = 'Sila pilih padang.';
        if (!in_array($borang['umur'], $senarai_umur, true))     $ralat[] = 'Sila pilih kumpulan umur.';
        $jurulatih_dibenarkan = in_array($borang['jurulatih'], $id_jurulatih_aktif, true)
            || ($asal && (int) $asal['id_jurulatih'] === $borang['jurulatih']);
        if (!$jurulatih_dibenarkan) $ralat[] = 'Sila pilih jurulatih yang aktif.';
        if (strlen($borang['nota']) > 1000) $borang['nota'] = preg_match('/^.{0,1000}/su', $borang['nota'], $m) ? $m[0] : '';

        if (!$ralat) {
            $konflik = cari_konflik($conn, $borang['tarikh'], $borang['mula'], $borang['tamat'], $borang['padang'], $borang['jurulatih'], $id);
            if ($konflik) $ralat[] = $konflik;
        }

        if (!$ralat) {
            $mula_db = $borang['mula'] . ':00';
            $tamat_db = $borang['tamat'] . ':00';
            try {
                if ($id === 0) {
                    $id_admin = (int) $_SESSION['id'];
                    $s = $conn->prepare("INSERT INTO tbl_jadual_latihan (id_pengurusan, id_jurulatih, tarikh, masa_mula, masa_tamat, nama_padang, kumpulan_umur, nota, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Scheduled')");
                    $s->bind_param("iissssss", $id_admin, $borang['jurulatih'], $borang['tarikh'], $mula_db, $tamat_db,
                        $borang['padang'], $borang['umur'], $borang['nota']);
                    $kod = 'baru';
                } else {
                    $s = $conn->prepare("UPDATE tbl_jadual_latihan SET id_jurulatih = ?, tarikh = ?, masa_mula = ?, masa_tamat = ?,
                        nama_padang = ?, kumpulan_umur = ?, nota = ? WHERE id_jadual = ?");
                    $s->bind_param("issssssi", $borang['jurulatih'], $borang['tarikh'], $mula_db, $tamat_db,
                        $borang['padang'], $borang['umur'], $borang['nota'], $id);
                    $kod = 'kemas';
                }
                $s->execute();
                header("Location: training_schedule.php?minggu=" . isnin_minggu($d_tarikh)->format('Y-m-d') . "&ok=$kod");
                exit;
            } catch (mysqli_sql_exception $e) {
                $ralat[] = 'Gagal menyimpan sesi. Sila cuba lagi.';
            }
        }
        $buka_modal = true;

    } elseif ($aksi === 'batal') {
        $rows = pilih($conn, "SELECT * FROM tbl_jadual_latihan WHERE id_jadual = ?", "i", [$id]);
        $sesi = $rows[0] ?? null;
        if (!$sesi) {
            $error_halaman = 'Sesi latihan tidak dijumpai.';
        } else {
            $baru = ($sesi['status'] === 'Cancelled') ? 'Scheduled' : 'Cancelled';
            $konflik = null;
            if ($baru === 'Scheduled') {   // memulihkan sesi: pastikan tiada pertindihan baru
                $konflik = cari_konflik($conn, $sesi['tarikh'], substr($sesi['masa_mula'], 0, 5), substr($sesi['masa_tamat'], 0, 5),
                    $sesi['nama_padang'], (int) $sesi['id_jurulatih'], $id);
            }
            if ($konflik) {
                $error_halaman = 'Sesi tidak boleh dipulihkan: ' . $konflik;
            } else {
                $s = $conn->prepare("UPDATE tbl_jadual_latihan SET status = ? WHERE id_jadual = ?");
                $s->bind_param("si", $baru, $id);
                $s->execute();
                header("Location: training_schedule.php?minggu=" . isnin_minggu(tarikh_sah($sesi['tarikh']))->format('Y-m-d') . "&ok=batal");
                exit;
            }
        }

    } elseif ($aksi === 'padam') {
        $rows = pilih($conn, "SELECT tarikh FROM tbl_jadual_latihan WHERE id_jadual = ?", "i", [$id]);
        $sesi = $rows[0] ?? null;
        $bil = (int) (pilih($conn, "SELECT COUNT(*) AS n FROM tbl_kehadiran WHERE id_jadual = ?", "i", [$id])[0]['n']);
        if (!$sesi) {
            $error_halaman = 'Sesi latihan tidak dijumpai.';
        } elseif ($bil > 0) {
            $error_halaman = "Sesi ini mempunyai $bil rekod kehadiran dan tidak boleh dipadam. Batalkan sesi sahaja supaya sejarah kekal.";
        } else {
            $conn->begin_transaction();
            try {
                $s = $conn->prepare("DELETE FROM tbl_modul_latihan WHERE id_jadual = ?");
                $s->bind_param("i", $id);
                $s->execute();
                $s = $conn->prepare("DELETE FROM tbl_jadual_latihan WHERE id_jadual = ?");
                $s->bind_param("i", $id);
                $s->execute();
                $conn->commit();
                header("Location: training_schedule.php?minggu=" . isnin_minggu(tarikh_sah($sesi['tarikh']))->format('Y-m-d') . "&ok=padam");
                exit;
            } catch (mysqli_sql_exception $e) {
                $conn->rollback();
                $error_halaman = 'Gagal memadam sesi. Sila cuba lagi.';
            }
        }
    }
}

// ---- Penapis (URL: ?umur=U12&padang=Padang 1&jurulatih=2) ----
$f_umur = $_GET['umur'] ?? 'All';
if (!in_array($f_umur, $senarai_umur, true)) $f_umur = 'All';
$f_padang = $_GET['padang'] ?? 'All';
if (!in_array($f_padang, $senarai_padang, true)) $f_padang = 'All';
$f_jurulatih = (int) ($_GET['jurulatih'] ?? 0);
if (!in_array($f_jurulatih, $id_jurulatih_sah, true)) $f_jurulatih = 0;

$tapis_sql = ''; $tapis_jenis = ''; $tapis_param = [];
if ($f_umur !== 'All')   { $tapis_sql .= " AND j.kumpulan_umur = ?"; $tapis_jenis .= 's'; $tapis_param[] = $f_umur; }
if ($f_padang !== 'All') { $tapis_sql .= " AND j.nama_padang = ?";   $tapis_jenis .= 's'; $tapis_param[] = $f_padang; }
if ($f_jurulatih > 0)    { $tapis_sql .= " AND j.id_jurulatih = ?";  $tapis_jenis .= 'i'; $tapis_param[] = $f_jurulatih; }

// URL halaman semasa dengan penapis dikekalkan
function url_halaman($tambah = []) {
    global $f_umur, $f_padang, $f_jurulatih;
    $p = [];
    if ($f_umur !== 'All')   $p['umur'] = $f_umur;
    if ($f_padang !== 'All') $p['padang'] = $f_padang;
    if ($f_jurulatih > 0)    $p['jurulatih'] = $f_jurulatih;
    $p = array_merge($p, $tambah);
    return 'training_schedule.php' . ($p ? '?' . http_build_query($p) : '');
}

// ---- Minggu yang dipaparkan (URL: ?minggu=2026-11-02) ----
$ref = tarikh_sah($_GET['minggu'] ?? '') ?: new DateTime('today');
$isnin = isnin_minggu($ref);
$ahad = (clone $isnin)->modify('+6 days');
$mula_minggu = $isnin->format('Y-m-d');
$akhir_minggu = (clone $isnin)->modify('+7 days')->format('Y-m-d');   // eksklusif
if ($isnin->format('Y') !== $ahad->format('Y'))        $tajuk_minggu = $isnin->format('M j, Y') . ' - ' . $ahad->format('M j, Y');
elseif ($isnin->format('m') !== $ahad->format('m'))    $tajuk_minggu = $isnin->format('M j') . ' - ' . $ahad->format('M j, Y');
else                                                    $tajuk_minggu = $isnin->format('F j') . ' - ' . $ahad->format('j, Y');
$minggu_lepas = (clone $isnin)->modify('-7 days')->format('Y-m-d');
$minggu_depan = (clone $isnin)->modify('+7 days')->format('Y-m-d');

// ---- Sesi dalam minggu ini ----
$sesi_minggu = pilih($conn, "SELECT j.*, jl.nama AS nama_jurulatih,
        (SELECT GROUP_CONCAT(m.nama_modul SEPARATOR ', ') FROM tbl_modul_latihan m WHERE m.id_jadual = j.id_jadual) AS modul
    FROM tbl_jadual_latihan j JOIN tbl_jurulatih jl ON jl.id_jurulatih = j.id_jurulatih
    WHERE j.tarikh >= ? AND j.tarikh < ?" . $tapis_sql . " ORDER BY j.tarikh, j.masa_mula",
    'ss' . $tapis_jenis, array_merge([$mula_minggu, $akhir_minggu], $tapis_param));

// Susun mengikut hari, dan tetapkan "lorong" supaya sesi bertindih duduk bersebelahan
$per_hari = array_fill(0, 7, []);
$data_sesi = [];
foreach ($sesi_minggu as $x) {
    $idx = (int) round((strtotime($x['tarikh']) - strtotime($mula_minggu)) / 86400);
    if ($idx < 0 || $idx > 6) continue;
    $per_hari[$idx][] = $x;
    $data_sesi[(int) $x['id_jadual']] = [
        'id'        => (int) $x['id_jadual'],
        'tarikh'    => $x['tarikh'],
        'mula'      => substr($x['masa_mula'], 0, 5),
        'tamat'     => substr($x['masa_tamat'], 0, 5),
        'padang'    => $x['nama_padang'],
        'umur'      => $x['kumpulan_umur'],
        'jurulatih' => (int) $x['id_jurulatih'],
        'nota'      => $x['nota'] ?? '',
        'status'    => $x['status'],
    ];
}
foreach ($per_hari as $i => $senarai) {
    $lorong_tamat = [];
    foreach ($senarai as $k => $x) {
        $m = minit($x['masa_mula']); $t = minit($x['masa_tamat']);
        $l = null;
        foreach ($lorong_tamat as $no => $akhir) { if ($akhir <= $m) { $l = $no; break; } }
        if ($l === null) $l = count($lorong_tamat);
        $lorong_tamat[$l] = $t;
        $per_hari[$i][$k]['_lorong'] = $l;
    }
    foreach ($senarai as $k => $x) $per_hari[$i][$k]['_bil'] = max(1, count($lorong_tamat));
}

// ---- Sejarah latihan (sesi lepas yang sepadan dengan penapis) ----
$sejarah = pilih($conn, "SELECT j.tarikh, j.kumpulan_umur, j.nama_padang,
        (SELECT GROUP_CONCAT(m.nama_modul SEPARATOR ', ') FROM tbl_modul_latihan m WHERE m.id_jadual = j.id_jadual) AS modul
    FROM tbl_jadual_latihan j WHERE j.tarikh < CURDATE()" . $tapis_sql . " ORDER BY j.tarikh DESC, j.masa_mula DESC LIMIT 8",
    $tapis_jenis, $tapis_param);

// Warna kad sesi ikut kumpulan umur
$warna_umur = [
    'U15' => 'bg-primary text-on-primary',
    'U12' => 'bg-secondary text-on-secondary-fixed',
    'U10' => 'bg-primary-container text-on-primary',
    'U8'  => 'bg-tertiary text-on-tertiary',
];
$nama_hari = ['MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT', 'SUN'];
$kelas_input = 'w-full border-outline-variant rounded-lg focus:ring-primary focus:border-primary';
$json_flag = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>

<!DOCTYPE html><html class="light" lang="ms"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>MKJFC | Training Schedule Management</title>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        ::-webkit-scrollbar {
            width: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        ::-webkit-scrollbar-thumb {
            background: #003527;
            border-radius: 10px;
        }
        .calendar-day-active {
            box-shadow: inset 0 0 0 2px #ffe088;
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
                        "headline-md": ["24px", { "lineHeight": "32px", "fontWeight": "600" }],
                        "headline-lg": ["32px", { "lineHeight": "40px", "letterSpacing": "-0.01em", "fontWeight": "600" }],
                        "label-md": ["14px", { "lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "500" }],
                        "display-lg": ["48px", { "lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700" }],
                        "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }],
                        "body-md": ["16px", { "lineHeight": "24px", "fontWeight": "400" }],
                        "label-sm": ["12px", { "lineHeight": "16px", "fontWeight": "600" }]
                    }
                },
            },
        }
    </script>
</head>
<body class="bg-background text-on-background font-body-md">
<!-- Sidebar Navigation -->
<?php require __DIR__ . '/_sidebar.php'; ?>
<!-- Top Navigation Bar -->
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-[72px] bg-surface flex justify-between items-center px-margin-desktop border-b border-outline-variant z-40">
<div class="flex items-center gap-4 flex-grow max-w-xl"></div>
<div class="flex items-center gap-4">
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
<main class="ml-[280px] pt-[72px] min-h-screen p-margin-desktop">
<?php if (isset($mesej_ok[$ok])): ?>
<div class="mb-stack-lg bg-primary-fixed text-on-primary-fixed px-6 py-4 rounded-xl font-bold"><?= htmlspecialchars($mesej_ok[$ok]) ?></div>
<?php endif; ?>
<?php if ($error_halaman): ?>
<div class="mb-stack-lg bg-error-container text-on-error-container px-6 py-4 rounded-xl"><?= htmlspecialchars($error_halaman) ?></div>
<?php endif; ?>
<!-- Header Section -->
<div class="flex justify-between items-end mb-stack-lg">
<div>
<h2 class="text-headline-lg font-headline-lg text-primary">Training Schedule</h2>
</div>
<button type="button" class="bg-primary text-on-primary px-6 py-3 rounded-lg font-bold flex items-center gap-2 hover:bg-primary-container hover:text-on-primary-container transition-all shadow-sm" onclick="bukaModal(null)">
<span class="material-symbols-outlined">add</span>
Create Training Schedule
</button>
</div>
<!-- Bento Grid Layout -->
<div class="flex flex-col lg:flex-row gap-gutter h-full">
<!-- Filter Sidebar -->
<aside class="w-full lg:w-72 flex-shrink-0 space-y-6">
<div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6">
<h4 class="text-label-md font-bold text-on-surface mb-4 uppercase tracking-wider">Filters</h4>
<form method="get" class="space-y-4">
<?php if (isset($_GET['minggu'])): ?><input type="hidden" name="minggu" value="<?= htmlspecialchars($mula_minggu) ?>"><?php endif; ?>
<div class="space-y-2">
<label class="text-label-sm text-on-surface-variant">Age Group</label>
<select name="umur" onchange="this.form.submit()" class="w-full border-outline-variant rounded-lg text-body-md focus:ring-primary">
<option value="All">All Groups</option>
<?php foreach ($senarai_umur as $u): ?>
<option value="<?= $u ?>" <?= $u === $f_umur ? 'selected' : '' ?>><?= $u ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="space-y-2">
<label class="text-label-sm text-on-surface-variant">Field / Pitch</label>
<select name="padang" onchange="this.form.submit()" class="w-full border-outline-variant rounded-lg text-body-md focus:ring-primary">
<option value="All">All Fields</option>
<?php foreach ($senarai_padang as $pd): ?>
<option value="<?= htmlspecialchars($pd) ?>" <?= $pd === $f_padang ? 'selected' : '' ?>><?= htmlspecialchars($pd) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="space-y-2">
<label class="text-label-sm text-on-surface-variant">Coach</label>
<select name="jurulatih" onchange="this.form.submit()" class="w-full border-outline-variant rounded-lg text-body-md focus:ring-primary">
<option value="0">All Coaches</option>
<?php foreach ($semua_jurulatih as $jl): ?>
<option value="<?= (int) $jl['id_jurulatih'] ?>" <?= (int) $jl['id_jurulatih'] === $f_jurulatih ? 'selected' : '' ?>><?= htmlspecialchars($jl['nama']) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="flex items-center gap-3">
<button type="submit" class="flex items-center gap-2 px-6 py-2.5 bg-primary text-white font-bold rounded-lg hover:bg-primary-container hover:text-primary-fixed transition-all">
<span class="material-symbols-outlined">refresh</span>
Refresh
</button>
</div>
</form>
</div>
<div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6">
<h4 class="text-label-md font-bold text-on-surface mb-4 uppercase tracking-wider">
Training History
</h4>
<!-- Search -->
<div class="mb-4">
<input id="carianSejarah" type="text" placeholder="Search training..." class="w-full px-3 py-2 border border-outline-variant rounded-lg bg-surface text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:ring-2 focus:ring-primary">
</div>
<!-- History List -->
<div class="space-y-3 max-h-48 overflow-y-auto" id="senaraiSejarah">
<?php if (!$sejarah): ?>
<p class="text-label-sm text-on-surface-variant">Belum ada sesi yang lepas.</p>
<?php endif; ?>
<?php foreach ($sejarah as $h): ?>
<a href="<?= htmlspecialchars(url_halaman(['minggu' => isnin_minggu(tarikh_sah($h['tarikh']))->format('Y-m-d')])) ?>" class="sejarah-item block p-3 border border-outline-variant rounded-lg hover:bg-surface-container transition">
<p class="font-semibold text-on-surface"><?= htmlspecialchars($h['modul'] ?: 'Latihan ' . $h['kumpulan_umur']) ?></p>
<p class="text-label-sm text-on-surface-variant"><?= date('j F Y', strtotime($h['tarikh'])) ?> • <?= htmlspecialchars($h['kumpulan_umur']) ?> • <?= htmlspecialchars($h['nama_padang']) ?></p>
</a>
<?php endforeach; ?>
</div>
</div>
</aside>
<!-- Interactive Calendar Grid -->
<div class="flex-grow bg-surface-container-lowest border border-outline-variant rounded-xl overflow-hidden flex flex-col">
<div class="p-4 border-b border-outline-variant flex justify-between items-center bg-surface-container-low">
<div class="flex items-center gap-4">
<h3 class="text-headline-md font-headline-md text-on-surface"><?= htmlspecialchars($tajuk_minggu) ?></h3>
<div class="flex border border-outline-variant rounded-lg overflow-hidden">
<a href="<?= htmlspecialchars(url_halaman(['minggu' => $minggu_lepas])) ?>" class="px-3 py-1 hover:bg-surface-container border-r border-outline-variant"><span class="material-symbols-outlined">chevron_left</span></a>
<a href="<?= htmlspecialchars(url_halaman(['minggu' => $minggu_depan])) ?>" class="px-3 py-1 hover:bg-surface-container"><span class="material-symbols-outlined">chevron_right</span></a>
</div>
<a href="<?= htmlspecialchars(url_halaman()) ?>" class="px-4 py-1 border border-outline-variant rounded-lg text-label-md hover:bg-surface-container">Today</a>
</div>
<div class="flex bg-surface-container-high p-1 rounded-lg">
<span class="px-4 py-1 text-label-md bg-surface-container-lowest shadow-sm rounded-md font-bold">Week</span>
</div>
</div>
<div class="flex-grow overflow-auto">
<div class="grid grid-cols-8 border-b border-outline-variant sticky top-0 bg-surface-container-low z-30">
<div class="p-2 border-r border-outline-variant"></div>
<?php for ($i = 0; $i < 7; $i++):
    $hari = (clone $isnin)->modify("+$i days");
    $ini = ($hari->format('Y-m-d') === $hari_ini); ?>
<div class="p-2 text-center <?= $i < 6 ? 'border-r border-outline-variant' : '' ?> <?= $ini ? 'bg-primary-container/10' : '' ?>">
<p class="text-label-sm <?= $ini ? 'text-primary font-bold' : 'text-on-surface-variant' ?>"><?= $nama_hari[$i] ?></p>
<p class="text-headline-md <?= $ini ? 'text-primary' : '' ?>"><?= $hari->format('j') ?></p>
</div>
<?php endfor; ?>
</div>
<div class="grid grid-cols-8 relative">
<!-- Time Labels -->
<div class="col-span-1 divide-y divide-outline-variant/30">
<?php for ($j = JAM_MULA; $j < JAM_TAMAT; $j++): ?>
<div class="h-20 p-2 text-right text-label-sm text-on-surface-variant"><?= sprintf('%02d:00', $j) ?></div>
<?php endfor; ?>
</div>
<!-- Grid Columns -->
<div class="col-span-7 grid grid-cols-7 divide-x divide-outline-variant/30 relative">
<?php for ($i = 0; $i < 7; $i++):
    $hari = (clone $isnin)->modify("+$i days");
    $tarikh_hari = $hari->format('Y-m-d');
    $ini = ($tarikh_hari === $hari_ini); ?>
<div class="lajur-hari relative min-h-[<?= (JAM_TAMAT - JAM_MULA) * TINGGI_JAM ?>px] <?= $ini ? 'bg-primary-container/5' : '' ?> hover:bg-surface-container/20 cursor-pointer transition-colors" data-tarikh="<?= $tarikh_hari ?>">
<?php foreach ($per_hari[$i] as $x):
    $m = minit($x['masa_mula']); $t = minit($x['masa_tamat']);
    $atas = max(0, ($m - JAM_MULA * 60) / 60 * TINGGI_JAM);
    $tinggi = max(36, min(($t - JAM_MULA * 60) / 60 * TINGGI_JAM, (JAM_TAMAT - JAM_MULA) * TINGGI_JAM) - $atas - 2);
    $kiri = $x['_lorong'] * 100 / $x['_bil']; $lebar = 100 / $x['_bil'];
    $batal = ($x['status'] === 'Cancelled');
    $kelas_kad = $batal ? 'bg-error/10 border-2 border-error text-error' : (($warna_umur[$x['kumpulan_umur']] ?? 'bg-primary text-on-primary') . ' shadow-md' . ($x['status'] === 'Completed' ? ' opacity-70' : '')); ?>
<div class="kad-sesi absolute <?= $kelas_kad ?> p-2 rounded-lg z-20 overflow-hidden cursor-pointer hover:brightness-110" data-id="<?= (int) $x['id_jadual'] ?>"
     style="top: <?= round($atas) ?>px; height: <?= round($tinggi) ?>px; left: calc(<?= round($kiri, 2) ?>% + 2px); width: calc(<?= round($lebar, 2) ?>% - 4px);">
<p class="text-[10px] font-bold uppercase opacity-80"><?= substr($x['masa_mula'], 0, 5) ?> - <?= substr($x['masa_tamat'], 0, 5) ?><?= $batal ? ' • CANCELLED' : '' ?></p>
<p class="text-label-sm font-bold truncate"><?= htmlspecialchars($x['kumpulan_umur']) ?> Squad</p>
<p class="text-[10px] truncate"><?= htmlspecialchars($x['nama_padang']) ?> • <?= htmlspecialchars($x['nama_jurulatih']) ?></p>
</div>
<?php endforeach; ?>
</div>
<?php endfor; ?>
<!-- Horizontal Hour Lines -->
<div class="absolute inset-0 pointer-events-none">
<?php for ($j = JAM_MULA; $j < JAM_TAMAT; $j++): ?>
<div class="h-20 border-b border-outline-variant/20"></div>
<?php endfor; ?>
</div>
</div>
</div>
</div>
</div>
</div>
</main>
<!-- Create / Edit Schedule Modal -->
<div class="<?= $buka_modal ? '' : 'hidden ' ?>fixed inset-0 z-[100] flex items-center justify-center bg-primary/40 backdrop-blur-sm p-margin-mobile overflow-y-auto" id="schedule-modal">
<div class="bg-surface-container-lowest w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden my-8">
<div class="bg-primary p-6 flex justify-between items-center text-on-primary">
<h3 class="text-headline-md font-headline-md" id="tajukModal">Create Training Schedule</h3>
<button type="button" class="hover:bg-primary-container/20 rounded-full p-1 transition-colors" onclick="tutupModal()">
<span class="material-symbols-outlined">close</span>
</button>
</div>
<form method="post" action="<?= htmlspecialchars(url_halaman(isset($_GET['minggu']) ? ['minggu' => $mula_minggu] : [])) ?>" class="p-8 space-y-6" id="borangSesi">
<?= csrf_field() ?>
<input type="hidden" name="aksi" value="simpan">
<input type="hidden" name="id_jadual" id="fId" value="<?= (int) $borang['id'] ?>">
<?php if ($ralat): ?>
<div class="bg-error-container text-on-error-container px-4 py-3 rounded-lg text-body-md space-y-1">
<?php foreach ($ralat as $r): ?><p><?= htmlspecialchars($r) ?></p><?php endforeach; ?>
</div>
<?php endif; ?>
<div class="grid grid-cols-2 gap-6">
<div class="space-y-2">
<label class="text-label-sm text-on-surface-variant font-bold block">Training Date</label>
<input name="tarikh" id="fTarikh" required class="<?= $kelas_input ?>" type="date">
</div>
<div class="space-y-2">
<label class="text-label-sm text-on-surface-variant font-bold block">Time Slot</label>
<div class="grid grid-cols-2 gap-2">
<input name="masa_mula" id="fMula" required min="<?= sprintf('%02d:00', JAM_MULA) ?>" max="<?= sprintf('%02d:00', JAM_TAMAT) ?>" class="<?= $kelas_input ?>" type="time">
<input name="masa_tamat" id="fTamat" required min="<?= sprintf('%02d:00', JAM_MULA) ?>" max="<?= sprintf('%02d:00', JAM_TAMAT) ?>" class="<?= $kelas_input ?>" type="time">
</div>
</div>
</div>
<div class="grid grid-cols-2 gap-6">
<div class="space-y-2">
<label class="text-label-sm text-on-surface-variant font-bold block">Field Name</label>
<select name="nama_padang" id="fPadang" required class="<?= $kelas_input ?>">
<option value="">Select pitch...</option>
<?php foreach ($senarai_padang as $pd): ?>
<option value="<?= htmlspecialchars($pd) ?>"><?= htmlspecialchars($pd) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="space-y-2">
<label class="text-label-sm text-on-surface-variant font-bold block">Age Group</label>
<select name="kumpulan_umur" id="fUmur" required class="<?= $kelas_input ?>">
<option value="">Select age group...</option>
<?php foreach ($senarai_umur as $u): ?>
<option value="<?= $u ?>"><?= $u ?> Squad</option>
<?php endforeach; ?>
</select>
</div>
</div>
<div class="space-y-2">
<label class="text-label-sm text-on-surface-variant font-bold block">Assigned Coach</label>
<select name="id_jurulatih" id="fJurulatih" required class="<?= $kelas_input ?>">
<option value="">Assign a lead coach...</option>
<?php foreach ($semua_jurulatih as $jl): ?>
<option value="<?= (int) $jl['id_jurulatih'] ?>" data-aktif="<?= $jl['status'] === 'Active' ? '1' : '0' ?>"><?= htmlspecialchars($jl['nama']) ?><?= $jl['status'] === 'Active' ? '' : ' (Inactive)' ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="space-y-2">
<label class="text-label-sm text-on-surface-variant font-bold block">Notes &amp; Objectives</label>
<textarea name="nota" id="fNota" maxlength="1000" class="<?= $kelas_input ?>" placeholder="Enter session goals or specific requirements..." rows="3"></textarea>
</div>
<div class="pt-4 flex gap-4">
<button class="flex-1 py-3 border border-outline-variant rounded-lg font-bold text-on-surface hover:bg-surface-container transition-colors" onclick="tutupModal()" type="button">Discard</button>
<button class="flex-1 py-3 bg-primary text-on-primary rounded-lg font-bold hover:bg-primary-container transition-all" type="submit" id="btnSimpan">Publish Schedule</button>
</div>
<!-- Tindakan tambahan (hanya semasa edit) -->
<div class="hidden pt-4 border-t border-outline-variant flex gap-4" id="tindakanEdit">
<button type="submit" form="formBatal" id="btnBatal" class="flex-1 py-2.5 border border-secondary text-secondary rounded-lg font-bold hover:bg-secondary-fixed/30 transition-colors" onclick="return confirm('Tukar status sesi ini?')">Cancel Session</button>
<button type="submit" form="formPadam" class="flex-1 py-2.5 border border-error text-error rounded-lg font-bold hover:bg-error-container transition-colors" onclick="return confirm('Padam sesi ini secara kekal?')">Delete</button>
</div>
</form>
<form method="post" id="formBatal" action="<?= htmlspecialchars(url_halaman()) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id_jadual" class="idTindakan" value="0"></form>
<form method="post" id="formPadam" action="<?= htmlspecialchars(url_halaman()) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="padam"><input type="hidden" name="id_jadual" class="idTindakan" value="0"></form>
</div>
</div>
<!-- Micro-interactions Script -->
<script>
        const SESI = <?= json_encode($data_sesi, $json_flag) ?>;
        const modal = document.getElementById('schedule-modal');
        const HARI_INI = <?= json_encode($hari_ini) ?>;
        const JAM_MULA = <?= JAM_MULA ?>, JAM_TAMAT = <?= JAM_TAMAT ?>, TINGGI_JAM = <?= TINGGI_JAM ?>;
        const $ = (id) => document.getElementById(id);
        const dua = (n) => String(n).padStart(2, '0');

        // Buka modal: sesi = objek (edit), atau null (baru, dengan nilai awal pilihan)
        function bukaModal(sesi, tarikh, mula, tamat) {
            const edit = !!sesi;
            $('tajukModal').textContent = edit ? 'Edit Training Schedule' : 'Create Training Schedule';
            $('btnSimpan').textContent = edit ? 'Save Changes' : 'Publish Schedule';
            $('fId').value = edit ? sesi.id : 0;
            $('fTarikh').value = edit ? sesi.tarikh : (tarikh || HARI_INI);
            $('fMula').value = edit ? sesi.mula : (mula || '17:00');
            $('fTamat').value = edit ? sesi.tamat : (tamat || '18:30');
            $('fPadang').value = edit ? sesi.padang : '';
            $('fUmur').value = edit ? sesi.umur : '';
            $('fJurulatih').value = edit ? sesi.jurulatih : '';
            $('fNota').value = edit ? sesi.nota : '';
            // Jurulatih tidak aktif hanya boleh dipilih jika memang sudah ditugaskan pada sesi ini
            [...$('fJurulatih').options].forEach(o => { if (o.value) o.disabled = (o.dataset.aktif === '0' && !(edit && String(sesi.jurulatih) === o.value)); });
            $('tindakanEdit').classList.toggle('hidden', !edit);
            document.querySelectorAll('.idTindakan').forEach(i => i.value = edit ? sesi.id : 0);
            if (edit) $('btnBatal').textContent = sesi.status === 'Cancelled' ? 'Restore Session' : 'Cancel Session';
            modal.classList.remove('hidden');
        }
        function tutupModal() { modal.classList.add('hidden'); if (RALAT_DARI_SERVER) location.href = location.pathname + location.search.replace(/[?&]ok=[^&]*/, ''); }

        // Klik kad sesi = edit
        document.querySelectorAll('.kad-sesi').forEach(k => {
            k.addEventListener('click', (e) => { e.stopPropagation(); bukaModal(SESI[k.dataset.id]); });
        });
        // Klik ruang kosong dalam hari = sesi baru pada tarikh dan jam yang diklik
        document.querySelectorAll('.lajur-hari').forEach(l => {
            l.addEventListener('click', (e) => {
                const y = e.clientY - l.getBoundingClientRect().top;
                const jam = Math.min(JAM_TAMAT - 1, JAM_MULA + Math.floor(y / TINGGI_JAM));
                const tamat = Math.min(JAM_TAMAT * 60, jam * 60 + 90);
                bukaModal(null, l.dataset.tarikh, dua(jam) + ':00', dua(Math.floor(tamat / 60)) + ':' + dua(tamat % 60));
            });
        });

        // Carian dalam senarai sejarah
        $('carianSejarah').addEventListener('input', (e) => {
            const q = e.target.value.toLowerCase();
            document.querySelectorAll('.sejarah-item').forEach(i => { i.style.display = i.textContent.toLowerCase().includes(q) ? '' : 'none'; });
        });

        // Tutup modal: klik luar dan Escape
        window.onclick = (e) => { if (e.target === modal) tutupModal(); };
        window.addEventListener('keydown', (e) => { if (e.key === 'Escape') tutupModal(); });

        // Jika borang gagal di pelayan, isi semula dengan nilai yang dihantar
        const RALAT_DARI_SERVER = <?= $buka_modal ? 'true' : 'false' ?>;
        <?php if ($buka_modal): ?>
        (function () {
            const b = <?= json_encode($borang, $json_flag) ?>;
            bukaModal({ id: b.id, tarikh: b.tarikh, mula: b.mula, tamat: b.tamat, padang: b.padang, umur: b.umur, jurulatih: b.jurulatih || '', nota: b.nota, status: (SESI[b.id] || {}).status || 'Scheduled' });
            if (!b.id) { $('tindakanEdit').classList.add('hidden'); $('tajukModal').textContent = 'Create Training Schedule'; $('btnSimpan').textContent = 'Publish Schedule'; }
        })();
        <?php endif; ?>
    </script>
</body></html>`q