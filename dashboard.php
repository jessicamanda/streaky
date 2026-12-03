<?php
include('./partials/route-guard.php');

$today = date('Y-m-d');
$weekStart = date('Y-m-d', strtotime('monday this week'));
$weekEnd = date('Y-m-d', strtotime('sunday this week'));
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');
$activeTodos = array_values(array_filter($todoItems ?? [], static function ($todo) {
    return empty($todo['completed_at']);
}));
$weekTodos = array_values(array_filter($activeTodos, static function ($todo) use ($weekStart, $weekEnd) {
    $date = $todo['deadline'] ? substr($todo['deadline'], 0, 10) : '';
    return $date >= $weekStart && $date <= $weekEnd;
}));
$monthTodos = array_values(array_filter($activeTodos, static function ($todo) use ($monthStart, $monthEnd) {
    $date = $todo['deadline'] ? substr($todo['deadline'], 0, 10) : '';
    return $date >= $monthStart && $date <= $monthEnd;
}));
$recentTodos = array_slice($activeTodos, 0, 5);
$streak = streak_metrics($todoItems ?? []);
$completedDates = [];
foreach ($todoItems ?? [] as $todo) {
    if (!empty($todo['completed_at'])) {
        $completedDates[substr($todo['completed_at'], 0, 10)] = true;
    }
}
$streakActiveToday = isset($completedDates[date('Y-m-d')]);
$hasCompletedActivityToday = $streakActiveToday;

?>
<div class="page-name mb-4">
    <h1 class="text-[22px] sm:text-2xl font-bold tracking-tight text-[#1E1B3A]">Halo, <?= e($user['name'] ?? '') ?></h1>
    <p class="text-sm text-bodytext dark:text-darklink"><?= e(indonesian_date('today')) ?></p>
</div>
<?php if (!empty($user['reminder_enabled']) && !empty($user['reminder_time'])): ?>
    <div id="dashboard-reminder" role="status" class="mb-4 hidden items-center justify-between gap-3 rounded-xl border border-[#c7c9e8] bg-white p-4 text-[#312e81] shadow-sm">
        <div>
            <p class="text-sm font-bold">Waktunya cek aktivitasmu!</p>
            <p class="mt-1 text-xs">Jangan lupa cek tugas dan jaga streak harian di Streaky.</p>
        </div>
        <a href="<?= e(app_url('todo-list')) ?>" class="shrink-0 rounded-md bg-[#39308e] px-3 py-2 text-xs font-semibold text-white">Lihat tugas</a>
    </div>
<?php endif; ?>
<div class="grid grid-cols-12 gap-6">
    <div class="col-span-12">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card mb-0 border border-border shadow-none rounded-xl">
                <div class="card-body p-4">
                    <p class="text-bodytext">Tugas Aktif</p>
                    <p class="text-2xl text-dark font-bold"><?= count($activeTodos) ?></p>
                </div>
            </div>
            <div class="card mb-0 border border-border shadow-none rounded-xl">
                <div class="card-body p-4">
                    <p class="text-bodytext">Deadline Minggu Ini</p>
                    <p class="text-2xl text-dark font-bold"><?= count($weekTodos) ?></p>
                </div>
            </div>
            <div class="card mb-0 border border-border shadow-none rounded-xl">
                <div class="card-body p-4">
                    <p class="text-bodytext">Agenda Bulan Ini</p>
                    <p class="text-2xl text-dark font-bold"><?= count($monthTodos) ?></p>
                </div>
            </div>
            <div class="card mb-0 shadow-none rounded-xl <?= $streakActiveToday ? 'border border-[#f1d0c8] bg-[#fff1ed]' : 'border border-[#bfdbfe] bg-[#eff6ff]' ?>">
                <div class="card-body p-4 <?= $streakActiveToday ? 'text-[#7c2d12]' : 'text-[#1e3a8a]' ?>">
                    <p class="text-xs">Streak Harian</p>
                    <div class="mt-1 flex items-center">
                        <svg class="h-7 w-7 shrink-0 <?= $streakActiveToday ? 'text-[#c2410c]' : 'text-[#2563eb]' ?>" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M12.6 2.2c.4 2.7-.7 4.2-2 5.8C9.2 9.7 8 11.2 8 13.5a4 4 0 0 0 8 0c0-1.1-.4-2.1-1.2-3.1 2.6 1.2 4.2 3.8 4.2 6.6A7 7 0 0 1 5 17c0-3.4 1.5-5.8 3.2-7.9 1.5-1.8 3.2-3.5 4.4-6.9Z" />
                        </svg>
                        <p class="text-2xl font-bold"><?= $streak['current'] ?> hari</p>
                    </div>

                    <p class="text-[10px]">Rekor terbaikmu: <?= $streak['best'] ?> hari</p>
                </div>
            </div>
        </div>
    </div>
    <div class="lg:col-span-8 col-span-12">
        <div class="card rounded-xl">
            <div class="card-body p-4">
                <h2 class="mb-4 text-sm font-bold text-[#312e81]">To-do list</h2>
                <ul class="space-y-3" aria-label="Daftar tugas">
                    <?php if ($recentTodos): foreach ($recentTodos as $todo): ?>
                            <li class="flex items-start gap-2">
                                <form action="index.php" method="post">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="action" value="toggle_todo">
                                    <input type="hidden" name="todo_id" value="<?= (int) $todo['id'] ?>">
                                    <input type="hidden" name="return_page" value="dashboard">
                                    <button type="submit" class="mt-0.5 h-4 w-4 rounded border border-[#bdbce0] capitalize" aria-label="Selesaikan <?= e($todo['title']) ?>"></button>
                                </form>
                                <div class="min-w-0 flex-1">
                                    <span class="block font-medium capitalize"><?= e($todo['title']) ?></span>
                                    <span class="block text-[10px] text-bodytext"><?= e($todo['course_name']) ?><?= $todo['deadline'] ? ' · ' . e(date('d M', strtotime($todo['deadline']))) : '' ?></span>
                                </div>
                                <?php if ($todo['priority']): ?><span class="shrink-0 rounded-full bg-[#fff1ed] px-2 py-1 text-[9px] text-[#c2410c]"><?= e($todo['priority']) ?></span><?php endif; ?>
                            </li>
                        <?php endforeach;
                    else: ?>
                        <li class="text-bodytext">Belum ada tugas aktif.</li>
                    <?php endif; ?>
                </ul>
                <a href="<?= e(app_url('todo-list')) ?>" class="mt-4 flex w-full items-center justify-center rounded-md border border-[#c7c9e8] px-3 py-2 font-medium text-[#312e81]">Lihat semua tugas</a>
            </div>
        </div>
    </div>
    <div class="lg:col-span-4 col-span-12">
        <div class="card">
            <div class="card-body rounded-xl p-4 <?= $streakActiveToday ? 'border border-[#f1d0c8] bg-[#fff1ed] text-[#7c2d12]' : 'border border-[#bfdbfe] bg-[#eff6ff] text-[#1e3a8a]' ?>">
                <p class="font-bold">Streak harian</p>
                <div class="mt-1 flex items-center">
                <svg class="h-10 w-10 shrink-0 <?= $streakActiveToday ? 'text-[#c2410c]' : 'text-[#2563eb]' ?>" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M12.6 2.2c.4 2.7-.7 4.2-2 5.8C9.2 9.7 8 11.2 8 13.5a4 4 0 0 0 8 0c0-1.1-.4-2.1-1.2-3.1 2.6 1.2 4.2 3.8 4.2 6.6A7 7 0 0 1 5 17c0-3.4 1.5-5.8 3.2-7.9 1.5-1.8 3.2-3.5 4.4-6.9Z" />
                    </svg>
                    <p class="text-3xl font-bold"><?= $streak['current'] ?></p>
                </div>

                <p class="mt-2 text-[12px] font-medium">Rekor terbaikmu: <?= $streak['best'] ?> hari</p>
                <div class="mt-2 inline-flex rounded-full bg-white px-2 py-1 text-[10px] font-medium">
                    <?= $hasPendingToday ? ($hasCompletedActivityToday ? 'Aktivitas selesai · tugas masih menunggu' : 'Masih ada tugas hari ini') : ($hasCompletedActivityToday ? 'Aktivitas selesai · streak bertambah' : 'Streak dijeda sampai ada aktivitas') ?>
                </div>
                <a href="<?= e(app_url('todo-list')) ?>" class="mt-3 flex w-full justify-center rounded-md px-3 py-2 font-semibold text-white <?= $streakActiveToday ? 'bg-[#7c2d12]' : 'bg-[#2563eb]' ?>"><?= $hasPendingToday ? 'Kerjakan tugas' : ($hasCompletedActivityToday ? 'Lihat aktivitas' : 'Mulai aktivitas') ?></a>
            </div>
        </div>
        <div class="card mt-5">
            <div class="card-body rounded-xl p-4">
                <h2 class="mb-2 text-sm font-bold text-[#312e81]">Agenda terdekat</h2>
                <ul class="space-y-3">
                    <?php if ($recentTodos): foreach (array_slice($recentTodos, 0, 4) as $todo): ?>
                            <li>
                                <p class="font-semibold"><?= e($todo['deadline'] ? indonesian_date($todo['deadline']) : 'Tanpa deadline') ?></p>
                                <p class="text-bodytext capitalize"><?= e($todo['title']) ?></p>
                                <p class="text-[10px] text-bodytext">Mata Kuliah: <?= e($todo['course_name']) ?></p>
                            </li>
                        <?php endforeach;
                    else: ?>
                        <li class="text-bodytext">Belum ada agenda terdekat.</li>
                    <?php endif; ?>
                </ul>
                <a href="<?= e(app_url('calendar')) ?>" class="mt-4 flex w-full justify-center rounded-md border border-[#c7c9e8] px-3 py-2 font-semibold text-[#312e81]">Buka kalender</a>
            </div>
        </div>
    </div>
</div>