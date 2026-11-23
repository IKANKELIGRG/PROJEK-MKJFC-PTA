<?php
require '../includes/auth.php'; require '../config/db.php'; require '../includes/csrf.php'; wajib_login('pengurusan'); date_default_timezone_set('Asia/Kuala_Lumpur');
$ralat=''; $berjaya=(($_GET['ok']??'')==='1');
if($_SERVER['REQUEST_METHOD']==='POST'){
 $tarikh=trim($_POST['tarikh']??''); $kategori=trim($_POST['kategori']??''); $jumlah=filter_var($_POST['jumlah']??'',FILTER_VALIDATE_FLOAT); $cara=trim($_POST['cara_bayaran']??''); $penerangan=trim($_POST['penerangan']??'');
 $d=DateTime::createFromFormat('!Y-m-d',$tarikh); $kategori_sah=['Yuran', 'Penajaan', 'Derma', 'Lain-lain'];
 if(!csrf_semak()) $ralat='Sesi borang tamat. Muat semula halaman dan cuba lagi.';
 elseif(!$d||$d->format('Y-m-d')!==$tarikh) $ralat='Tarikh transaksi tidak sah.';
 elseif(!in_array($kategori,$kategori_sah,true)) $ralat='Sila pilih kategori yang sah.';
 elseif($jumlah===false||$jumlah<=0||$jumlah>99999999.99) $ralat='Jumlah mestilah lebih daripada RM0.';
 elseif(!in_array($cara,['Tunai','Bank Transfer'],true)) $ralat='Sila pilih cara bayaran.';
 elseif($penerangan==='') $ralat='Sila masukkan penerangan transaksi.';
 else {$id_pengurusan=(int)($_SESSION['id']??0); $jenis='Income'; $st=$conn->prepare('INSERT INTO tbl_kewangan (id_pengurusan,jenis,kategori,jumlah,cara_bayaran,penerangan,tarikh) VALUES (?,?,?,?,?,?,?)'); $st->bind_param('issdsss',$id_pengurusan,$jenis,$kategori,$jumlah,$cara,$penerangan,$tarikh); if($st->execute()){header('Location: record_income.php?ok=1');exit;} $ralat='Transaksi gagal disimpan.';}
}
$jenis='Income'; $st=$conn->prepare('SELECT tarikh,kategori,penerangan,cara_bayaran,jumlah FROM tbl_kewangan WHERE jenis=? ORDER BY tarikh DESC,id_kewangan DESC LIMIT 10');$st->bind_param('s',$jenis);$st->execute();$rekod_terkini=$st->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html><html class="light" lang="en" style=""><head><meta charset="utf-8"><meta content="width=device-width, initial-scale=1.0" name="viewport"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=block" rel="stylesheet"><script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script><script id="tailwind-config">try{
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "tertiary-fixed": "#dce2f7",
                        "surface-container-lowest": "#ffffff",
                        "surface-container-highest": "#e1e3e4",
                        "surface": "#f8f9fa",
                        "outline": "#707974",
                        "on-secondary": "#ffffff",
                        "tertiary": "#272e3e",
                        "outline-variant": "#bfc9c3",
                        "error-container": "#ffdad6",
                        "surface-variant": "#e1e3e4",
                        "on-secondary-fixed-variant": "#574500",
                        "surface-container": "#edeeef",
                        "on-secondary-fixed": "#241a00",
                        "error": "#ba1a1a",
                        "primary-fixed-dim": "#95d3ba",
                        "on-error-container": "#93000a",
                        "tertiary-container": "#3d4455",
                        "secondary-fixed-dim": "#e9c349",
                        "surface-dim": "#d9dadb",
                        "primary-fixed": "#b0f0d6",
                        "on-surface": "#191c1d",
                        "on-surface-variant": "#404944",
                        "primary": "#003527",
                        "on-primary-container": "#80bea6",
                        "on-tertiary": "#ffffff",
                        "on-primary-fixed-variant": "#0b513d",
                        "on-primary-fixed": "#002117",
                        "secondary-fixed": "#ffe088",
                        "surface-container-low": "#f3f4f5",
                        "on-background": "#191c1d",
                        "inverse-on-surface": "#f0f1f2",
                        "on-tertiary-fixed-variant": "#404758",
                        "on-error": "#ffffff",
                        "secondary": "#735c00",
                        "tertiary-fixed-dim": "#c0c6db",
                        "surface-bright": "#f8f9fa",
                        "surface-tint": "#2b6954",
                        "surface-container-high": "#e7e8e9",
                        "background": "#f8f9fa",
                        "inverse-primary": "#95d3ba",
                        "on-secondary-container": "#745c00",
                        "secondary-container": "#fed65b",
                        "on-primary": "#ffffff",
                        "on-tertiary-fixed": "#141b2b",
                        "on-tertiary-container": "#aab1c5",
                        "inverse-surface": "#2e3132",
                        "primary-container": "#064e3b"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.125rem",
                        "lg": "0.25rem",
                        "xl": "0.5rem",
                        "full": "0.75rem"
                    },
                    "spacing": {
                        "header-height": "72px",
                        "sidebar-width": "280px",
                        "gutter": "24px",
                        "stack-sm": "8px",
                        "margin-desktop": "40px",
                        "stack-lg": "32px",
                        "stack-md": "16px",
                        "margin-mobile": "16px"
                    },
                    "fontFamily": {
                        "headline-md": ["Inter"],
                        "headline-lg": ["Inter"],
                        "label-sm": ["Inter"],
                        "body-lg": ["Inter"],
                        "display-lg": ["Inter"],
                        "label-md": ["Inter"],
                        "body-md": ["Inter"]
                    },
                    "fontSize": {
                        "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "600"}],
                        "headline-lg": ["32px", {"lineHeight": "40px", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                        "label-sm": ["12px", {"lineHeight": "16px", "fontWeight": "600"}],
                        "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                        "display-lg": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                        "label-md": ["14px", {"lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "500"}],
                        "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}]
                    }
                },
            },
        }
    }catch(_e){}</script></head><body class="bg-surface">
    <!-- SideNavBar -->
    <?php require __DIR__ . '/_sidebar.php'; ?>

    <!-- TopNavBar -->
    <header class="fixed top-0 right-0 w-[calc(100%-280px)] h-[72px] bg-surface dark:bg-on-surface flex justify-between items-center px-gutter z-40 border-b border-outline-variant dark:border-outline">
        <div class="flex items-center gap-4 flex-1">
    
        </div>
        <div class="flex items-center gap-6">
            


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

    <!-- Main Content -->
    <main class="ml-[280px] pt-[72px] min-h-screen">
<?php if($ralat): ?><div class="m-6 p-4 rounded bg-error-container text-on-error-container"><?= htmlspecialchars($ralat) ?></div><?php elseif($berjaya): ?><div class="m-6 p-4 rounded bg-primary-fixed text-primary">Transaksi berjaya direkodkan.</div><?php endif; ?>
        <div class="p-gutter max-w-6xl mx-auto">
            <!-- Breadcrumbs & Header -->
            <div class="mb-8">
                <div class="flex items-center gap-2 text-on-surface-variant font-label-sm text-label-sm uppercase tracking-wider mb-2">
                    <span class="">Financial Management</span>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="text-primary font-bold">Record Income</span>
                </div>
                <h2 class="font-headline-lg text-headline-lg text-primary">Record New Income</h2>
                <p class="text-on-surface-variant font-body-md text-body-md mt-1">Log registration fees, sponsorships, and other club revenue streams.</p>
            </div>
            
            <!-- Form Card -->
            <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-8 transition-all duration-300">
                <form method="post" class="space-y-8"><?= csrf_field() ?>
                    <!-- Section: Core Details -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <!-- Date -->
                        <div class="space-y-2">
                            <label class="block font-label-md text-label-md text-on-surface-variant" for="date">Transaction Date</label>
                            <div class="relative">
                                <input class="w-full px-4 py-3 bg-surface rounded border border-outline-variant focus:border-primary-container focus:ring-1 focus:ring-primary-container outline-none transition-all font-body-md text-body-md" id="date" name="tarikh" required value="<?= htmlspecialchars($_POST['tarikh']??date('Y-m-d')) ?>" type="date">
                            </div>
                        </div>
                        <!-- Category -->
                        <div class="space-y-2">
                            <label class="block font-label-md text-label-md text-on-surface-variant" for="category">Income Category</label>
                            <select class="w-full px-4 py-3 bg-surface rounded border border-outline-variant focus:border-primary-container focus:ring-1 focus:ring-primary-container outline-none transition-all font-body-md text-body-md appearance-none" id="category" name="kategori" required>
                                <option value="">Select Category</option><?php foreach (['Yuran','Penajaan','Derma','Lain-lain'] as $k): ?><option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($k) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <!-- Amount -->
                        <div class="space-y-2">
                            <label class="block font-label-md text-label-md text-on-surface-variant" for="amount">Amount (RM)</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-on-surface-variant">RM</span>
                                <input class="w-full pl-12 pr-4 py-3 bg-surface rounded border border-outline-variant focus:border-primary-container focus:ring-1 focus:ring-primary-container outline-none transition-all font-body-md text-body-md" id="amount" name="jumlah" required min="0.01" step="0.01" value="<?= htmlspecialchars($_POST['jumlah']??'') ?>" placeholder="0.00" type="number">
                            </div>
                        </div>
                        <!-- Payment Method -->
                        <div class="space-y-2">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-3">Payment Method</label>
                            <div class="flex flex-wrap gap-3">
                                <label class="flex-1 min-w-[120px] cursor-pointer group">
                                    <input class="sr-only peer" name="cara_bayaran" required value="Bank Transfer" type="radio">
                                    <div class="flex flex-col items-center justify-center p-3 border border-outline-variant rounded-lg peer-checked:bg-primary-fixed peer-checked:border-primary-container peer-checked:text-primary-container transition-all group-hover:bg-surface-container">
                                        <span class="material-symbols-outlined mb-1">account_balance</span>
                                        <span class="font-label-sm text-label-sm">Bank Transfer</span>
                                    </div>
                                </label>
                                <label class="flex-1 min-w-[120px] cursor-pointer group">
                                    <input class="sr-only peer" name="cara_bayaran" required value="Tunai" type="radio">
                                    <div class="flex flex-col items-center justify-center p-3 border border-outline-variant rounded-lg peer-checked:bg-primary-fixed peer-checked:border-primary-container peer-checked:text-primary-container transition-all group-hover:bg-surface-container">
                                        <span class="material-symbols-outlined mb-1">payments</span>
                                        <span class="font-label-sm text-label-sm">Cash</span>
                                    </div>
                                </label>
                               
                            </div>
                        </div>
                    </div>
                    <!-- Description -->
                    <div class="space-y-2">
                        <label class="block font-label-md text-label-md text-on-surface-variant" for="description">Description / Notes</label>
                        <textarea class="w-full px-4 py-3 bg-surface rounded border border-outline-variant focus:border-primary-container focus:ring-1 focus:ring-primary-container outline-none transition-all font-body-md text-body-md" id="description" name="penerangan" required maxlength="1000" placeholder="Enter transaction details, payer name, or reference numbers..." rows="4"><?= htmlspecialchars($_POST['penerangan']??'') ?></textarea>
                    </div>
                    <!-- Actions -->
                    <div class="pt-6 flex items-center justify-end gap-4 border-t border-outline-variant">
                        <a href="finance_management.php" class="px-8 py-3 rounded text-primary-container border border-primary-container">Discard</a>
                        <button class="px-10 py-3 bg-primary-container text-white rounded font-label-md text-label-md font-bold hover:shadow-lg transition-all flex items-center gap-2" type="submit">
                            <span class="material-symbols-outlined text-[20px]">save</span>
                            Record Transaction
                        </button>
                    </div>
                </form>
            </div>

            <!-- Recent Activity Mini Table-->
            <div class="mt-12">
                <h3 class="font-headline-md text-headline-md text-primary mb-6">Recent Income Logs</h3>
                <div class="bg-surface-container-lowest border border-outline-variant rounded-xl overflow-hidden">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-surface-container-low border-b border-outline-variant">
                                <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Date</th>
                                <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Category</th>
                                <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Description</th>
                                <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Method</th>
                                <th class="px-6 py-4 font-label-md text-label-md text-on-surface-variant uppercase tracking-wider text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-variant"><?php if(!$rekod_terkini): ?><tr><td colspan="5" class="p-6 text-center">Belum ada rekod.</td></tr><?php endif; ?><?php foreach($rekod_terkini as $r): ?><tr><td class="px-6 py-4"><?= htmlspecialchars(date('d M Y',strtotime($r['tarikh']))) ?></td><td class="px-6 py-4"><?= htmlspecialchars($r['kategori']) ?></td><td class="px-6 py-4"><?= htmlspecialchars($r['penerangan']) ?></td><td class="px-6 py-4"><?= htmlspecialchars($r['cara_bayaran']) ?></td><td class="px-6 py-4 text-right font-bold">RM <?= number_format((float)$r['jumlah'],2) ?></td></tr><?php endforeach; ?></tbody>
                    </table>
                    <div class="px-6 py-4 bg-surface-container-low text-center">
                        <a class="text-primary font-label-md text-label-md font-bold hover:underline" href="#">View All Transactions</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    </body></html>