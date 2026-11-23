<?php
require '../includes/auth.php'; require '../config/db.php'; require '../includes/csrf.php'; wajib_login('pengurusan');
date_default_timezone_set('Asia/Kuala_Lumpur');
$bulan=$_GET['bulan']??date('Y-m'); if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$bulan)) $bulan=date('Y-m');
$mula=$bulan.'-01'; $akhir=date('Y-m-d',strtotime($mula.' +1 month'));
$st=$conn->prepare("SELECT COALESCE(SUM(CASE WHEN jenis='Income' THEN jumlah ELSE 0 END),0) income,COALESCE(SUM(CASE WHEN jenis='Expense' THEN jumlah ELSE 0 END),0) expense FROM tbl_kewangan WHERE tarikh>=? AND tarikh<?"); $st->bind_param('ss',$mula,$akhir); $st->execute(); $sum=$st->get_result()->fetch_assoc();
$total_income=(float)$sum['income']; $total_expense=(float)$sum['expense'];
$all=$conn->query("SELECT COALESCE(SUM(CASE WHEN jenis='Income' THEN jumlah ELSE 0 END),0) AS income,COALESCE(SUM(CASE WHEN jenis='Expense' THEN jumlah ELSE 0 END),0) AS expense FROM tbl_kewangan")->fetch_assoc(); $balance=(float)$all['income']-(float)$all['expense'];
$filter_jenis=$_GET['jenis']??''; if(!in_array($filter_jenis,['','Income','Expense'],true)) $filter_jenis='';
$sql='SELECT id_kewangan,tarikh,penerangan,kategori,jenis,jumlah,cara_bayaran FROM tbl_kewangan WHERE tarikh>=? AND tarikh<?'; $params=[$mula,$akhir]; $types='ss';
if($filter_jenis!==''){ $sql.=' AND jenis=?'; $types.='s'; $params[]=$filter_jenis; } $sql.=' ORDER BY tarikh DESC,id_kewangan DESC LIMIT 100';
$st=$conn->prepare($sql); $st->bind_param($types,...$params); $st->execute(); $transaksi=$st->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html><html class="light" lang="en" style="width: 1292px; height: 1250px; overflow: hidden; position: relative;"><head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>MKJFC | Financial Management</title>
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
<!-- Material Symbols -->
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">
<!-- Tailwind CSS -->
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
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
        body { font-family: 'Inter', sans-serif; }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        
        /* Tactical Grid Background */
        .pitch-grid {
            background-image: radial-gradient(circle at 2px 2px, rgba(0, 53, 39, 0.05) 1px, transparent 0);
            background-size: 24px 24px;
        }
    </style>
</head>
<body class="bg-background text-on-surface">
<!-- SideNavBar Shell (The Anchor) -->
<?php require __DIR__ . '/_sidebar.php'; ?>
<!-- Main Content Area -->
<main class="ml-[280px] min-h-screen flex flex-col">
<!-- TopNavBar Shell -->
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-[72px] bg-surface flex justify-between items-center px-margin-desktop z-40 border-b border-outline-variant">
<div class="flex items-center gap-4">
</div>
<div class="flex items-center gap-6">
<!-- Search Bar -->
<!-- Global Actions -->


<div class="flex items-center gap-3 pl-6 border-l border-outline-variant">
<a href="user_profile.php" class="flex items-center gap-3 cursor-pointer hover:opacity-80 transition-opacity">
<div class="text-right">
<p class="text-label-md font-bold text-on-surface">Admin User</p>
<p class="text-label-sm text-on-surface-variant opacity-70">Club Administrator</p>
</div>
<div class="w-10 h-10 rounded-full bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed font-bold border border-outline-variant">
AU
</div>
</a>
</div>

   </div>
</header>
<!-- Main Canvas Content -->
<section class="mt-[72px] p-margin-desktop pitch-grid flex-grow">
<!-- Bento Summary Section -->
<div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-12 gap-gutter mb-stack-lg">
<!-- Income Card -->
<div class="lg:col-span-4 bg-surface rounded-xl border border-outline-variant p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition-shadow">
<div>
<div class="flex items-center justify-between mb-4">
<span class="text-label-sm font-bold text-on-surface-variant uppercase tracking-wider">Total Income</span>
<div class="p-2 bg-primary-fixed rounded">
<span class="material-symbols-outlined text-on-primary-fixed">trending_up</span>
</div>
</div>
<h3 class="text-display-lg font-display-lg text-primary">RM <?= number_format($total_income,2) ?></h3>
</div>
<div class="mt-4 flex items-center gap-2 text-green-600">
<span class="material-symbols-outlined text-sm">arrow_upward</span>
<span class="text-label-md">Bulan <?= htmlspecialchars(date('F Y',strtotime($mula))) ?></span>
</div>
</div>
<!-- Expenses Card -->
<div class="lg:col-span-4 bg-surface rounded-xl border border-outline-variant p-6 flex flex-col justify-between shadow-sm hover:shadow-md transition-shadow">
<div>
<div class="flex items-center justify-between mb-4">
<span class="text-label-sm font-bold text-on-surface-variant uppercase tracking-wider">Total Expenses</span>
<div class="p-2 bg-error-container rounded">
<span class="material-symbols-outlined text-on-error-container">trending_down</span>
</div>
</div>
<h3 class="text-display-lg font-display-lg text-on-surface">RM <?= number_format($total_expense,2) ?></h3>
</div>
<div class="mt-4 flex items-center gap-2 text-error">
<span class="material-symbols-outlined text-sm">arrow_downward</span>
<span class="text-label-md">Bulan <?= htmlspecialchars(date('F Y',strtotime($mula))) ?></span>
</div>
</div>
<!-- Current Balance Card (Emphasis) -->
<div class="lg:col-span-4 bg-primary text-on-primary rounded-xl p-6 flex flex-col justify-between shadow-lg relative overflow-hidden group">
<!-- Subtle Shader Placeholder -->
<div class="absolute inset-0 opacity-10 pointer-events-none bg-[radial-gradient(circle_at_center,_var(--tw-gradient-stops))] from-primary-fixed to-transparent"></div>
<div class="relative z-10">
<div class="flex items-center justify-between mb-4">
<span class="text-label-sm font-bold text-primary-fixed uppercase tracking-wider">Current Balance</span>
<div class="p-2 bg-secondary-fixed rounded">
<span class="material-symbols-outlined text-primary" style="font-variation-settings: 'FILL' 1;">account_balance_wallet</span>
</div>
</div>
<h3 class="text-display-lg font-display-lg text-secondary-fixed">RM <?= number_format($balance,2) ?></h3>
</div>
<div class="mt-4 relative z-10 flex items-center justify-between">
<span class="text-label-md text-on-primary/60">Baki bulan dipilih</span>
</div>
</div>
</div>
<a href="record_income.php"
   class="flex items-center gap-2 px-6 py-2.5 bg-primary text-white font-bold rounded-lg hover:bg-primary-container hover:text-primary-fixed transition-all rounded-lg">
    <span class="material-symbols-outlined">add_circle</span>
    Record Income
</a>
<a href="record_expense.php"
   class="flex items-center gap-2 px-6 py-2.5 border-2 border-primary text-primary font-bold rounded-lg hover:bg-primary/5 transition-all">
    <span class="material-symbols-outlined">remove_circle</span>
    Record Expense
</a>
</div>
</div>
<!-- Transaction Table Section -->
<div class="bg-surface rounded-xl border border-outline-variant shadow-sm overflow-hidden">
<div class="px-6 py-4 border-b border-outline-variant flex justify-between items-center bg-surface-container-lowest">
<h4 class="text-headline-md font-headline-md text-primary">Transaction History</h4>
<form method="get" class="flex gap-2 items-center"><input type="month" name="bulan" value="<?= htmlspecialchars($bulan) ?>" class="border rounded px-2 py-1"><select name="jenis" class="border rounded px-2 py-1"><option value="">Semua jenis</option><option value="Income" <?= $filter_jenis==='Income'?'selected':'' ?>>Income</option><option value="Expense" <?= $filter_jenis==='Expense'?'selected':'' ?>>Expense</option></select><button class="px-3 py-2 bg-primary text-white rounded">Tapis</button></form></div><div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-low border-b border-outline-variant">
<th class="px-6 py-4 text-label-md text-on-surface-variant font-bold uppercase tracking-wider">Date</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant font-bold uppercase tracking-wider">Description</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant font-bold uppercase tracking-wider">Category</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant font-bold uppercase tracking-wider text-right">Income</th>
<th class="px-6 py-4 text-label-md text-on-surface-variant font-bold uppercase tracking-wider text-right">Expense</th>

</tr>
</thead>
<thead class="bg-surface-container-low">
    <tr>
        <th class="px-6 py-4 text-left text-label-md font-bold text-on-surface uppercase tracking-wider">Date</th>
        <th class="px-6 py-4 text-left text-label-md font-bold text-on-surface uppercase tracking-wider">Description</th>
        <th class="px-6 py-4 text-left text-label-md font-bold text-on-surface uppercase tracking-wider">Category</th>
        <th class="px-6 py-4 text-right text-label-md font-bold text-on-surface uppercase tracking-wider">Income</th>
        <th class="px-6 py-4 text-right text-label-md font-bold text-on-surface uppercase tracking-wider">Expense</th>
    </tr>
</thead>
<tbody class="divide-y divide-outline-variant/30"><?php if(!$transaksi): ?><tr><td colspan="5" class="px-6 py-10 text-center">Tiada transaksi untuk bulan ini.</td></tr><?php endif; ?><?php foreach($transaksi as $t): ?><tr><td class="px-6 py-4"><?= htmlspecialchars(date('d M Y',strtotime($t['tarikh']))) ?></td><td class="px-6 py-4 font-semibold"><?= htmlspecialchars($t['penerangan']?:'-') ?></td><td class="px-6 py-4"><?= htmlspecialchars($t['kategori']?:'-') ?></td><td class="px-6 py-4 text-right text-green-700 font-bold"><?= $t['jenis']==='Income'?'RM '.number_format((float)$t['jumlah'],2):'-' ?></td><td class="px-6 py-4 text-right text-error font-bold"><?= $t['jenis']==='Expense'?'RM '.number_format((float)$t['jumlah'],2):'-' ?></td></tr><?php endforeach; ?><tr class="bg-surface-container-high font-bold"><td colspan="3" class="px-6 py-4 text-right">Jumlah bulan dipilih</td><td class="px-6 py-4 text-right">RM <?= number_format($total_income,2) ?></td><td class="px-6 py-4 text-right">RM <?= number_format($total_expense,2) ?></td></tr></tbody>

</table>
</div>
</div></div></section>
<!-- Footer Context -->
<footer class="p-8 border-t border-outline-variant bg-surface-container-low">
</footer>
</main>
<!-- FAB (Suppressed on Financial Task View per logic, but here for interaction demonstration) -->
<!-- Determined suppression is required for task-focused page, but we will leave a hidden/minimal utility -->
<script>
        // Micro-interaction for sidebar links
        document.querySelectorAll('nav a').forEach(link => {
            link.addEventListener('mouseenter', () => {
                link.querySelector('.material-symbols-outlined').style.fontVariationSettings = "'FILL' 1";
            });
            link.addEventListener('mouseleave', () => {
                if (!link.classList.contains('bg-primary-container')) {
                    link.querySelector('.material-symbols-outlined').style.fontVariationSettings = "'FILL' 0";
                }
            });
        });

        // Simple tab/period switching logic
        const toggleButtons = document.querySelectorAll('.flex.items-center.gap-4.bg-surface-container-high button');
        toggleButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                toggleButtons.forEach(b => {
                    b.classList.remove('bg-surface', 'shadow-sm', 'text-primary', 'font-bold');
                    b.classList.add('text-on-surface-variant');
                });
                btn.classList.remove('text-on-surface-variant');
                btn.classList.add('bg-surface', 'shadow-sm', 'text-primary', 'font-bold');
            });
        });

        document.documentElement.style.overflowY = "auto";
document.documentElement.style.overflowX = "hidden";

document.body.style.overflowY = "auto";
document.body.style.overflowX = "hidden";
    </script>




</body></html>