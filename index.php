<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
define('APP_BOOTSTRAPPED', true);
include('./connection.php');
include('./function.php');

handle_request($con);

$page = (string) ($_GET['page'] ?? '');
$publicPages = ['login', 'register'];
$privatePages = ['dashboard', 'daily-streak', 'calendar', 'todo-list', 'settings', 'add-frs'];
if ($page === '') {
    $page = empty($_SESSION['user_id']) ? 'login' : 'dashboard';
}
if (!in_array($page, array_merge($publicPages, $privatePages), true)) {
    http_response_code(404);
    $page = '404';
}

$user = null;
$courses = [];
$todoItems = [];
if (in_array($page, $privatePages, true)) {
    if (empty($_SESSION['user_id'])) {
        redirect_to('login');
    }

    $userId = (int) $_SESSION['user_id'];
    $userQuery = mysqli_prepare($con, 'SELECT * FROM users WHERE id = ? LIMIT 1');
    mysqli_stmt_bind_param($userQuery, 'i', $userId);
    mysqli_stmt_execute($userQuery);
    $user = mysqli_stmt_get_result($userQuery)->fetch_assoc();
    mysqli_stmt_close($userQuery);
    if (!$user) {
        $_SESSION = [];
        redirect_to('login');
    }

    if ($page === 'dashboard') {
        $courseCheck = mysqli_prepare($con, 'SELECT id FROM courses WHERE user_id = ? LIMIT 1');
        mysqli_stmt_bind_param($courseCheck, 'i', $userId);
        mysqli_stmt_execute($courseCheck);
        $hasCourses = mysqli_stmt_get_result($courseCheck)->num_rows > 0;
        mysqli_stmt_close($courseCheck);
        if (!$hasCourses) {
            redirect_to('add-frs');
        }
    }

    $courseQuery = mysqli_prepare($con, 'SELECT * FROM courses WHERE user_id = ? ORDER BY id');
    mysqli_stmt_bind_param($courseQuery, 'i', $userId);
    mysqli_stmt_execute($courseQuery);
    $courses = mysqli_stmt_get_result($courseQuery)->fetch_all(MYSQLI_ASSOC);
    mysqli_stmt_close($courseQuery);

    $todoQuery = mysqli_prepare($con, 'SELECT * FROM todo_items WHERE user_id = ? ORDER BY (deadline IS NULL), deadline, created_at DESC');
    mysqli_stmt_bind_param($todoQuery, 'i', $userId);
    mysqli_stmt_execute($todoQuery);
    $todoItems = mysqli_stmt_get_result($todoQuery)->fetch_all(MYSQLI_ASSOC);
    mysqli_stmt_close($todoQuery);

    $hasPendingToday = false;
    $hasStudyToday = false;
    $hasTaskCompletedToday = false;
    $today = date('Y-m-d');
    foreach ($todoItems as $todo) {
        if (
            ($todo['type'] ?? '') === 'task'
            && empty($todo['completed_at'])
            && !empty($todo['deadline'])
            && substr($todo['deadline'], 0, 10) === $today
        ) {
            $hasPendingToday = true;
        }
        if (
            ($todo['type'] ?? '') === 'study'
            && !empty($todo['completed_at'])
            && substr($todo['completed_at'], 0, 10) === $today
        ) {
            $hasStudyToday = true;
        }
        if (
            ($todo['type'] ?? '') === 'task'
            && !empty($todo['completed_at'])
            && substr($todo['completed_at'], 0, 10) === $today
        ) {
            $hasTaskCompletedToday = true;
        }
    }
    $hasCompletedActivityToday = $hasStudyToday || $hasTaskCompletedToday;
    $streakActiveToday = $hasPendingToday || $hasCompletedActivityToday;

    $requestedMonth = (string) ($_GET['month'] ?? date('Y-m'));
    $calendarMonth = preg_match('/^\d{4}-\d{2}$/', $requestedMonth)
        ? new DateTimeImmutable($requestedMonth . '-01')
        : new DateTimeImmutable('first day of this month');
}

$flashError = get_flash('error');
$flashSuccess = get_flash('success');
if ($page === 'login' || $page === 'register') {
    if (!empty($_SESSION['user_id'])) {
        redirect_to('dashboard');
    }
    include('./auth/' . $page . '.php');
    exit;
}
if ($page === '404') {
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Halaman tidak ditemukan</title><body><h1>404 - Halaman tidak ditemukan</h1><a href="' . e(app_url('dashboard')) . '">Kembali ke dashboard</a></body></html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="id" dir="ltr" data-color-theme="Blue_Theme" class="light selected" data-layout="vertical"
    data-boxed-layout="boxed" data-card="shadow">
<head>
    <?php include('./partials/head.php'); ?>
    <title><?= e(ucfirst(str_replace('-', ' ', $page))) ?> - Streaky</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="DEFAULT_THEME bg-[#F6F6FA] dark:bg-dark">
    <div id="main-wrapper" class="flex">
        <aside id="application-sidebar-brand"
            class="hs-overlay hs-overlay-open:translate-x-0 -translate-x-full xl:rtl:-translate-x-0 rtl:translate-x-full left-0 rtl:left-auto rtl:right-0 transform hidden xl:block xl:translate-x-0 xl:end-auto xl:bottom-0 fixed top-0 with-vertical left-sidebar transition-all duration-300 h-screen z-20 flex-shrink-0 border-r rtl:border-l rtl:border-r-0 w-[270px] border-border dark:border-darkborder bg-white dark:bg-dark">
            <?php include('./partials/sidebar.php'); ?>
        </aside>
        <div class="page-wrapper flex-1 xl:ms-[270px] overflow-x-hidden" role="main">
            <main class="max-w-full">
                <div class="container full-container py-5">
                    <?php if ($flashError): ?>
                        <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-800"><?= e($flashError) ?></div>
                    <?php endif; ?>
                    <?php if ($flashSuccess): ?>
                        <div role="status" class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-xs text-green-800"><?= e($flashSuccess) ?></div>
                    <?php endif; ?>
                    <?php include('./' . $page . '.php'); ?>
                </div>
            </main>
        </div>
    </div>
    <script src="assets/js/vendor.min.js"></script>
    <?php include('./partials/scripts.php'); ?>
    <?php if (in_array($page, ['dashboard', 'daily-streak'], true)): ?>
        <script>
            window.setTimeout(function () {
                window.location.reload();
            }, <?= max(1, ((new DateTimeImmutable('tomorrow'))->getTimestamp() - time()) * 1000 + 1000) ?>);
        </script>
    <?php endif; ?>
    <?php if (!empty($user['reminder_enabled']) && !empty($user['reminder_time'])): ?>
        <script>
            (function () {
                const reminderTime = <?= json_encode(substr((string) $user['reminder_time'], 0, 5)) ?>;
                function getJakartaParts() {
                    const parts = new Intl.DateTimeFormat('en-GB', {
                        timeZone: 'Asia/Jakarta',
                        year: 'numeric',
                        month: '2-digit',
                        day: '2-digit',
                        hour: '2-digit',
                        minute: '2-digit',
                        hourCycle: 'h23'
                    }).formatToParts(new Date());
                    return Object.fromEntries(parts.map(function (part) {
                        return [part.type, part.value];
                    }));
                }
                function checkReminder() {
                    const parts = getJakartaParts();
                    const today = `${parts.year}-${parts.month}-${parts.day}`;
                    if (`${parts.hour}:${parts.minute}` < reminderTime) return;
                    const dashboardReminder = document.getElementById('dashboard-reminder');
                    if (dashboardReminder) {
                        const dismissedKey = `streaky-reminder-dismissed-${today}-${reminderTime}`;
                        if (!localStorage.getItem(dismissedKey)) {
                            dashboardReminder.classList.remove('hidden');
                            dashboardReminder.classList.add('flex');
                        }
                    }
                    const notificationKey = `streaky-browser-reminder-v2-${today}-${reminderTime}`;
                    if (
                        'Notification' in window
                        && Notification.permission === 'granted'
                        && !localStorage.getItem(notificationKey)
                    ) {
                        new Notification('Waktunya cek aktivitasmu!', {
                            body: 'Jangan lupa cek tugas dan jaga streak harian di Streaky.'
                        });
                        localStorage.setItem(notificationKey, 'sent');
                    }
                }
                checkReminder();
                window.setInterval(checkReminder, 15000);
                const dashboardReminder = document.getElementById('dashboard-reminder');
                if (dashboardReminder) {
                    dashboardReminder.querySelector('a').addEventListener('click', function () {
                        const parts = getJakartaParts();
                        const today = `${parts.year}-${parts.month}-${parts.day}`;
                        localStorage.setItem(`streaky-reminder-dismissed-${today}-${reminderTime}`, 'dismissed');
                    });
                }
            })();
        </script>
    <?php endif; ?>
</body>
<style>
    .text-dark {
        color: #1E1B3A;
    }
</style>
</html>
