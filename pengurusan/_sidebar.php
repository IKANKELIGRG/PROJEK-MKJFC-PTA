<?php
$halaman_semasa = basename($_SERVER['PHP_SELF'] ?? '');
$halaman_aktif = match ($halaman_semasa) {
    'dashboard_management.php' => 'dashboard',
    'player_management.php' => 'players',
    'coach_management.php' => 'coaches',
    'training_schedule.php' => 'schedule',
    'attendance_monitoring.php' => 'attendance',
    'finance_management.php', 'record_income.php', 'record_expense.php' => 'finance',
    default => '',
};
$pautan_pengurusan = [
    ['id'=>'dashboard','url'=>'dashboard_management.php','icon'=>'dashboard','label'=>'Dashboard'],
    ['id'=>'players','url'=>'player_management.php','icon'=>'group','label'=>'Player Management'],
    ['id'=>'coaches','url'=>'coach_management.php','icon'=>'sports_and_outdoors','label'=>'Coach Management'],
    ['id'=>'schedule','url'=>'training_schedule.php','icon'=>'calendar_today','label'=>'Training Schedule'],
    ['id'=>'attendance','url'=>'attendance_monitoring.php','icon'=>'fact_check','label'=>'Attendance Monitoring'],
    ['id'=>'finance','url'=>'finance_management.php','icon'=>'payments','label'=>'Financial Management'],
];
?>
<!-- Management sidebar styled consistently with the coach portal -->
<aside class="fixed left-0 top-0 h-screen w-[280px] bg-primary flex flex-col py-8 z-50">
    <div class="px-6 mb-8">
        <h1 class="text-2xl font-bold text-white tracking-tight">MKJFC</h1>
        <p class="text-xs text-white/60 uppercase tracking-widest mt-1">Club Management</p>
    </div>
    <nav class="flex-grow overflow-y-auto">
        <ul class="space-y-1">
            <?php foreach ($pautan_pengurusan as $p): $aktif = $halaman_aktif === $p['id']; ?>
            <li>
                <a href="<?= htmlspecialchars($p['url'], ENT_QUOTES, 'UTF-8') ?>" class="flex items-center gap-4 py-3 <?= $aktif ? 'text-secondary-fixed font-bold border-l-4 border-secondary-fixed pl-4' : 'text-white/70 hover:text-white pl-5 hover:bg-primary-container/50' ?> font-label-md text-label-md transition-colors duration-200">
                    <span class="material-symbols-outlined" <?= $aktif ? 'style="font-variation-settings: \'FILL\' 1;"' : '' ?>><?= htmlspecialchars($p['icon'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($p['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <div class="px-6 mt-auto pt-6 border-t border-white/10">
        <p class="px-5 mb-1 text-xs text-white/50"><?= htmlspecialchars($_SESSION['nama'] ?? 'Pengurusan', ENT_QUOTES, 'UTF-8') ?></p>
        <a href="../logout.php" class="flex items-center gap-4 py-3 text-white/70 hover:text-white pl-5 font-label-md text-label-md hover:bg-primary-container/50 transition-colors duration-200">
            <span class="material-symbols-outlined">logout</span><span>Logout</span>
        </a>
    </div>
</aside>
