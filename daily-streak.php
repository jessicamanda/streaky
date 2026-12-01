<?php
require __DIR__ . '/partials/route-guard.php';

$streak = streak_metrics($todoItems ?? []);
$completed = array_values(array_filter($todoItems ?? [], static function ($todo) {
    return !empty($todo['completed_at']);
}));
usort($completed, static function ($a, $b) {
    return strcmp($b['completed_at'], $a['completed_at']);
});
$lastActivity = $completed[0]['completed_at'] ?? null;
$completedDates = [];
foreach ($todoItems ?? [] as $todo) {
    if (!empty($todo['completed_at'])) {
        $completedDates[substr($todo['completed_at'], 0, 10)] = true;
    }
}
$streakActiveToday = isset($completedDates[date('Y-m-d')]);
$hasCompletedActivityToday = $streakActiveToday;
?>
<div class="page-name mb-3">
    <h1 class="text-[22px] sm:text-2xl font-bold tracking-tight text-[#1E1B3A]">Streak harian</h1>
    <p class="text-xs text-[#77758d]">Task dan Study yang selesai menambah streak; hari tanpa aktivitas membekukan angka.</p>
</div>
<div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
    <div class="space-y-3">
        <section class="rounded-xl p-3 <?= $streakActiveToday ? 'border border-[#f1d0c8] bg-[#fff0eb] text-[#7c2d12]' : 'border border-[#bfdbfe] bg-[#eff6ff] text-[#1e3a8a]' ?>">
            <h2 class="text-xs font-semibold <?= $streakActiveToday ? 'text-[#7c2d12]' : 'text-[#1e3a8a]' ?>">Status streak</h2>
            <div class="mt-1 flex items-center gap-0">
                <svg class="h-10 w-10 shrink-0 <?= $streakActiveToday ? 'text-[#c2410c]' : 'text-[#2563eb]' ?>" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12.6 2.2c.4 2.7-.7 4.2-2 5.8C9.2 9.7 8 11.2 8 13.5a4 4 0 0 0 8 0c0-1.1-.4-2.1-1.2-3.1 2.6 1.2 4.2 3.8 4.2 6.6A7 7 0 0 1 5 17c0-3.4 1.5-5.8 3.2-7.9 1.5-1.8 3.2-3.5 4.4-6.9Z" />
                </svg>
                <p class="text-[30px] font-bold leading-none"><?= $streak['current'] ?> hari</p>
            </div>
            <p class="mt-2 text-xs">Rekor terbaikmu: <?= $streak['best'] ?> hari</p>
            <div class="mt-2 flex flex-wrap gap-1.5 text-xs">
                <span class="rounded-full bg-white px-2 py-1 text-dark font-semibold"><?= $hasPendingToday ? ($hasCompletedActivityToday ? 'Aktivitas selesai · tugas masih menunggu' : 'Masih ada tugas hari ini') : ($hasCompletedActivityToday ? 'Aktivitas selesai · streak bertambah' : 'Streak dijeda sampai ada aktivitas') ?></span>
                <span class="rounded-full bg-white px-2 py-1 text-dark font-semibold">Diperbarui setiap tengah malam</span>
            </div>
            <p class="mt-4 text-xs font-semibold">Riwayat 7 hari terakhir</p>
            <div class="mt-1.5 grid grid-cols-7 gap-1 text-center">
                <?php for ($offset = 6; $offset >= 0; $offset--):
                    $date = date('Y-m-d', strtotime('-' . $offset . ' days'));
                    $active = isset($completedDates[$date]);
                ?>
                    <div>
                        <span class="mx-auto flex h-6 w-6 items-center justify-center rounded-full <?= $active ? 'bg-[#8c3414] text-white' : 'bg-white text-[#8c3414]' ?> text-xs font-semibold"><?= $active ? '✓' : date('j', strtotime($date)) ?></span>
                        <span class="mt-0.5 block text-xs"><?= e(date('D', strtotime($date))) ?></span>
                    </div>
                <?php endfor; ?>
            </div>
            <a href="<?= e(app_url('todo-list')) ?>" class="mt-3 flex w-full items-center justify-center rounded-md px-3 py-2 text-xs font-semibold text-white <?= $streakActiveToday ? 'bg-[#843112]' : 'bg-[#2563eb]' ?>"><?= $hasPendingToday ? 'Kerjakan tugas' : ($hasCompletedActivityToday ? 'Lihat aktivitas' : 'Mulai aktivitas') ?></a>
        </section>
        <section class="rounded-xl border border-[#e5e5f0] bg-white p-3">
            <h2 class="border-b border-[#efeff6] pb-2 text-[13px] font-semibold text-[#7c2d12]">Riwayat aktivitas</h2>
            <ul class="divide-y divide-[#efeff6]">
                <?php if ($completed): foreach (array_slice($completed, 0, 6) as $todo): ?>
                        <li class="flex items-center justify-between gap-2 py-2">
                            <div>
                                <p class="text-xs font-medium text-[#302d45] capitalize"><?= e($todo['title']) ?></p>
                                <p class="text-[11px] text-[#77758d]"><?= e(indonesian_date($todo['completed_at'], true)) ?></p>
                            </div>
                            <span class="rounded-full bg-[#efeffb] px-2 py-0.5 text-xs font-semibold text-[#39308e]"><?= e(ucfirst($todo['type'])) ?></span>
                        </li>
                    <?php endforeach;
                else: ?>
                    <li class="py-2 text-xs text-[#77758d]">Belum ada aktivitas selesai.</li>
                <?php endif; ?>
            </ul>
        </section>
    </div>
    <div class="space-y-3">
        <section class="rounded-xl border border-[#e5e5f0] bg-white p-3">
            <h2 class="text-[13px] font-semibold text-[#7c2d12]">Cara kerja streak</h2>
            <p class="mt-1 border-b border-[#efeff6] pb-2 text-xs leading-relaxed text-[#77758d]">
                Task atau Study yang selesai menambah satu hari streak. Hari tanpa aktivitas membekukan angka. Task jenis Tasks yang belum selesai pada deadline mereset streak menjadi 0 setelah hari berganti.
            </p>
            <div class="flex gap-2 border-b border-[#efeff6] py-2">
                <span class="text-[#c2410c]" aria-hidden="true">●</span>
                <div>
                    <h3 class="text-xs font-semibold text-[#302d45]">Aktivitas selesai</h3>
                    <p class="text-xs text-[#77758d]">Setiap tanggal Task atau Study selesai menambah satu hari streak.</p>
                </div>
            </div>
            <div class="flex gap-2 pt-2">
                <span class="text-[#8b879b]" aria-hidden="true">○</span>
                <div>
                    <h3 class="text-xs font-semibold text-[#302d45]">Jeda atau reset</h3>
                    <p class="text-xs text-[#77758d]">Hari tanpa aktivitas membekukan angka. Task yang terlewat deadline meresetnya.</p>
                </div>
            </div>
        </section>
        <section class="rounded-xl border border-[#cbdcf5] bg-[#e8f2ff] p-3 text-[#1d4f91]">
            <h2 class="text-xs font-semibold">Tip</h2>
            <p class="mt-1 text-xs leading-relaxed">Selesaikan Task atau Study untuk menambah streak. Task yang melewati deadline tanpa selesai akan mereset streak.</p>
        </section>
    </div>
</div>