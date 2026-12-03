<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip pengingat hanya dapat dijalankan melalui CLI.');
}

date_default_timezone_set('Asia/Jakarta');
require __DIR__ . DIRECTORY_SEPARATOR . 'connection.php';

$lockResult = mysqli_query($con, "SELECT GET_LOCK('streaky_reminder_sender', 0) AS acquired");
$lock = mysqli_fetch_assoc($lockResult);
if ((int) ($lock['acquired'] ?? 0) !== 1) {
    fwrite(STDOUT, "Pengirim pengingat lain sedang berjalan.\n");
    exit(0);
}

$today = date('Y-m-d');
$currentTime = date('H:i:s');
$query = mysqli_prepare(
    $con,
    'SELECT id, name, email FROM users
     WHERE reminder_enabled = 1
       AND reminder_time IS NOT NULL
       AND reminder_time <= ?
       AND (reminder_sent_on IS NULL OR reminder_sent_on < ?)
     ORDER BY id'
);
mysqli_stmt_bind_param($query, 'ss', $currentTime, $today);
mysqli_stmt_execute($query);
$users = mysqli_stmt_get_result($query)->fetch_all(MYSQLI_ASSOC);
mysqli_stmt_close($query);

$update = mysqli_prepare(
    $con,
    'UPDATE users SET reminder_sent_on = ?
     WHERE id = ? AND (reminder_sent_on IS NULL OR reminder_sent_on < ?)'
);
$sent = 0;
$failed = false;
foreach ($users as $user) {
    if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        fwrite(STDERR, 'Alamat email pengguna ' . (int) $user['id'] . " tidak valid.\n");
        $failed = true;
        continue;
    }

    $subject = 'Pengingat harian Streaky';
    $body = 'Halo ' . $user['name'] . ",\n\n"
        . "Ini pengingat harianmu untuk mengecek tugas dan menjaga streak di Streaky.\n";
    $headers = "Content-Type: text/plain; charset=UTF-8\r\n"
        . "From: Streaky <no-reply@localhost>";

    if (!mail($user['email'], $subject, $body, $headers)) {
        fwrite(STDERR, 'Email pengingat gagal dikirim ke pengguna ' . (int) $user['id'] . ".\n");
        $failed = true;
        continue;
    }

    $userId = (int) $user['id'];
    mysqli_stmt_bind_param($update, 'sis', $today, $userId, $today);
    mysqli_stmt_execute($update);
    if (mysqli_stmt_affected_rows($update) !== 1) {
        fwrite(STDERR, 'Status pengingat gagal disimpan untuk pengguna ' . $userId . ".\n");
        $failed = true;
        continue;
    }
    $sent++;
}

mysqli_stmt_close($update);
mysqli_query($con, "SELECT RELEASE_LOCK('streaky_reminder_sender')");
fwrite(STDOUT, $sent . " email pengingat berhasil dikirim.\n");
exit($failed ? 1 : 0);
