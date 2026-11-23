<?php
require '../includes/auth.php'; require '../config/db.php'; require '../includes/csrf.php'; wajib_login('pengurusan'); date_default_timezone_set('Asia/Kuala_Lumpur');
$ralat=''; $berjaya=(($_GET['ok']??'')==='1');
if($_SERVER['REQUEST_METHOD']==='POST'){
 $tarikh=trim($_POST['tarikh']??''); $kategori=trim($_POST['kategori']??''); $jumlah=filter_var($_POST['jumlah']??'',FILTER_VALIDATE_FLOAT); $cara=trim($_POST['cara_bayaran']??''); $penerangan=trim($_POST['penerangan']??'');
 $d=DateTime::createFromFormat('!Y-m-d',$tarikh); $kategori_sah=['Peralatan', 'Kemudahan', 'Yuran Pengadil', 'Gaji Staf', 'Lain-lain'];
 if(!csrf_semak()) $ralat='Sesi borang tamat. Muat semula halaman dan cuba lagi.';
 elseif(!$d||$d->format('Y-m-d')!==$tarikh) $ralat='Tarikh transaksi tidak sah.';
 elseif(!in_array($kategori,$kategori_sah,true)) $ralat='Sila pilih kategori yang sah.';
 elseif($jumlah===false||$jumlah<=0||$jumlah>99999999.99) $ralat='Jumlah mestilah lebih daripada RM0.';
 elseif(!in_array($cara,['Tunai','Bank Transfer'],true)) $ralat='Sila pilih cara bayaran.';
 elseif($penerangan==='') $ralat='Sila masukkan penerangan transaksi.';
 else {$id_pengurusan=(int)($_SESSION['id']??0); $jenis='Expense'; $st=$conn->prepare('INSERT INTO tbl_kewangan (id_pengurusan,jenis,kategori,jumlah,cara_bayaran,penerangan,tarikh) VALUES (?,?,?,?,?,?,?)'); $st->bind_param('issdsss',$id_pengurusan,$jenis,$kategori,$jumlah,$cara,$penerangan,$tarikh); if($st->execute()){header('Location: record_expense.php?ok=1');exit;} $ralat='Transaksi gagal disimpan.';}
}
$jenis='Expense'; $st=$conn->prepare('SELECT tarikh,kategori,penerangan,cara_bayaran,jumlah FROM tbl_kewangan WHERE jenis=? ORDER BY tarikh DESC,id_kewangan DESC LIMIT 10');$st->bind_param('s',$jenis);$st->execute();$rekod_terkini=$st->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html><html class="light" lang="en" style=""><head><meta charset="utf-8"><meta content="width=device-width, initial-scale=1.0" name="viewport"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet"><script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script><script id="tailwind-config">try{
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-surface": "#191c1d",
                        "surface-container-high": "#e7e8e9",
                        "primary-container": "#064e3b",
                        "background": "#f8f9fa",
                        "inverse-primary": "#95d3ba",
                        "surface": "#f8f9fa",
                        "on-secondary-fixed-variant": "#574500",
                        "on-primary-container": "#80bea6",
                        "outline": "#707974",
                        "surface-container-lowest": "#ffffff",
                        "on-primary-fixed": "#002117",
                        "surface-container-low": "#f3f4f5",
                        "secondary-fixed-dim": "#e9c349",
                        "secondary-container": "#fed65b",
                        "on-error": "#ffffff",
                        "tertiary-fixed-dim": "#c0c6db",
                        "secondary": "#735c00",
                        "on-background": "#191c1d",
                        "error-container": "#ffdad6",
                        "surface-container": "#edeeef",
                        "inverse-surface": "#2e3132",
                        "on-primary-fixed-variant": "#0b513d",
                        "on-tertiary": "#ffffff",
                        "on-secondary": "#ffffff",
                        "surface-variant": "#e1e3e4",
                        "surface-tint": "#2b6954",
                        "primary-fixed-dim": "#95d3ba",
                        "outline-variant": "#bfc9c3",
                        "error": "#ba1a1a",
                        "tertiary": "#272e3e",
                        "inverse-on-surface": "#f0f1f2",
                        "on-surface-variant": "#404944",
                        "primary-fixed": "#b0f0d6",
                        "on-tertiary-fixed-variant": "#404758",
                        "on-secondary-container": "#745c00",
                        "primary": "#003527",
                        "surface-bright": "#f8f9fa",
                        "on-primary": "#ffffff",
                        "on-tertiary-fixed": "#141b2b",
                        "on-error-container": "#93000a",
                        "tertiary-fixed": "#dce2f7",
                        "on-secondary-fixed": "#241a00",
                        "tertiary-container": "#3d4455",
                        "surface-dim": "#d9dadb",
                        "secondary-fixed": "#ffe088",
                        "on-tertiary-container": "#aab1c5",
                        "surface-container-highest": "#e1e3e4"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.125rem",
                        "lg": "0.25rem",
                        "xl": "0.5rem",
                        "full": "0.75rem"
                    },
                    "spacing": {
                        "margin-mobile": "16px",
                        "stack-sm": "8px",
                        "stack-lg": "32px",
                        "margin-desktop": "40px",
                        "gutter": "24px",
                        "header-height": "72px",
                        "stack-md": "16px",
                        "sidebar-width": "280px"
                    },
                    "fontFamily": {
                        "label-sm": ["Inter"],
                        "headline-lg": ["Inter"],
                        "body-md": ["Inter"],
                        "headline-md": ["Inter"],
                        "label-md": ["Inter"],
                        "display-lg": ["Inter"],
                        "body-lg": ["Inter"]
                    },
                    "fontSize": {
                        "label-sm": ["12px", {"lineHeight": "16px", "fontWeight": "600"}],
                        "headline-lg": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                        "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                        "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "600"}],
                        "label-md": ["14px", {"lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "500"}],
                        "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                        "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}]
                    }
                },
            },
        }
    }catch(_e){}</script></head><body class="bg-background text-on-surface">
<!-- SideNavBar (Authority: Updated to match SCREEN_29) -->
<?php require __DIR__ . '/_sidebar.php'; ?>

<!-- TopNavBar -->
<header class="fixed top-0 right-0 w-[calc(100%-280px)] h-[72px] bg-surface flex justify-between items-center px-gutter z-40 border-b border-outline-variant">
    <div class="flex items-center flex-1">
        
    </div>
    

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
            
 </header>

<!-- Main Content Canvas -->
<main class="ml-[280px] pt-[72px] min-h-screen p-10">
<?php if($ralat): ?><div class="m-6 p-4 rounded bg-error-container text-on-error-container"><?= htmlspecialchars($ralat) ?></div><?php elseif($berjaya): ?><div class="m-6 p-4 rounded bg-primary-fixed text-primary">Transaksi berjaya direkodkan.</div><?php endif; ?>
    <div class="max-w-4xl mx-auto">
        <!-- Header Section -->
        <div class="mb-10 flex items-center justify-between">
            <div>
                <h2 class="font-headline-lg text-headline-lg text-on-surface">Record New Expense</h2>
                <p class="font-body-md text-body-md text-on-surface-variant mt-2">Log and categorize club expenditures for financial auditing.</p>
            </div>
            <div class="flex gap-4">
                <a href="finance_management.php" class="px-6 py-2 border border-primary text-primary rounded-lg">Cancel</a><button form="expenseForm" type="submit" class="px-6 py-2 bg-primary-container text-white rounded-lg">Save Expense</button>
            </div>
        </div>

        <!-- Bento-style Card Layout -->
        <div class="grid grid-cols-12 gap-6">
            <!-- Main Form Card -->
            <div class="col-span-8 bg-white border border-outline-variant rounded-xl p-8 shadow-sm">
                <form id="expenseForm" method="post" class="space-y-6"><?= csrf_field() ?>
                    <div class="grid grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="font-label-sm text-label-sm text-on-surface-variant uppercase">Date of Expense</label>
                            <input name="tarikh" required value="<?= htmlspecialchars($_POST['tarikh']??date('Y-m-d')) ?>" class="w-full p-3 bg-white border border-outline-variant rounded-lg" type="date">
                        </div>
                        <div class="space-y-2">
                            <label class="font-label-sm text-label-sm text-on-surface-variant uppercase">Category</label>
                            <select name="kategori" required class="w-full p-3 bg-white border border-outline-variant rounded-lg"><option value="">Pilih kategori</option><?php foreach (['Peralatan','Kemudahan','Yuran Pengadil','Gaji Staf','Lain-lain'] as $k): ?><option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($k) ?></option><?php endforeach; ?></select>
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="font-label-sm text-label-sm text-on-surface-variant uppercase">Amount (RM)</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-on-surface-variant">RM</span>
                            <input class="w-full p-3 pl-12 bg-white border border-outline-variant rounded-lg focus:ring-2 focus:ring-primary-container/20 focus:border-primary-container transition-all text-body-md outline-none" name="jumlah" required min="0.01" step="0.01" value="<?= htmlspecialchars($_POST['jumlah']??'') ?>" placeholder="0.00" type="number">
                        </div>
                    </div>
                    <div class="space-y-2">
                        <label class="font-label-sm text-label-sm text-on-surface-variant uppercase">Cara Bayaran</label>
                        <select name="cara_bayaran" required class="w-full p-3 bg-white border border-outline-variant rounded-lg">
                            <option value="">Pilih cara bayaran</option>
                            <option value="Tunai">Tunai</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="font-label-sm text-label-sm text-on-surface-variant uppercase">Description</label>
                        <textarea name="penerangan" required maxlength="1000" class="w-full p-3 bg-white border border-outline-variant rounded-lg" placeholder="Enter detailed description of the expense..." rows="4"><?= htmlspecialchars($_POST['penerangan']??'') ?></textarea>
                    </div>
                    <p class="text-sm text-on-surface-variant">Maklumat resit boleh ditulis dalam penerangan transaksi.</p></form>
            </div>

</main>

</body></html>