<?php

declare(strict_types=1);

$config = require __DIR__ . '/config/database.php';
$appConfig = require __DIR__ . '/config/app.php';

$accounts = [
    'admin' => [
        'name'     => 'مدير النظام',
        'email'    => 'admin@webtmith.site',
        'password' => 'admin123',
        'role'     => 'admin',
        'url'      => rtrim($appConfig['url'], '/') . '/admin',
    ],
    'clients' => [
        ['name' => 'أحمد محمد',       'email' => 'client1@webtmith.site',  'password' => 'client123'],
        ['name' => 'سارة علي',        'email' => 'client2@webtmith.site',  'password' => 'client123'],
        ['name' => 'محمد حسن',        'email' => 'client3@webtmith.site',  'password' => 'client123'],
        ['name' => 'فاطمة الزهراء',   'email' => 'client4@webtmith.site',  'password' => 'client123'],
        ['name' => 'خالد إبراهيم',    'email' => 'client5@webtmith.site',  'password' => 'client123'],
        ['name' => 'نور الدين محمود', 'email' => 'client6@webtmith.site',  'password' => 'client123'],
        ['name' => 'ياسمين فاروق',    'email' => 'client7@webtmith.site',  'password' => 'client123'],
        ['name' => 'عمر سعيد',        'email' => 'client8@webtmith.site',  'password' => 'client123'],
        ['name' => 'ليلى أحمد',       'email' => 'client9@webtmith.site',  'password' => 'client123'],
        ['name' => 'حسام الدين',      'email' => 'client10@webtmith.site', 'password' => 'client123'],
        ['name' => 'رانيا كريم',      'email' => 'client11@webtmith.site', 'password' => 'client123'],
        ['name' => 'كريم عبدالله',    'email' => 'client12@webtmith.site', 'password' => 'client123'],
    ],
];

function writeCredentialsFile(string $path, array $accounts, string $clientUrl): void
{
    $lines = [];
    $lines[] = '========================================';
    $lines[] = '       WebTMith - بيانات الدخول';
    $lines[] = '========================================';
    $lines[] = '';
    $lines[] = '--- المدير (Admin) ---';
    $lines[] = 'URL      : ' . $accounts['admin']['url'];
    $lines[] = 'Email    : ' . $accounts['admin']['email'];
    $lines[] = 'Password : ' . $accounts['admin']['password'];
    $lines[] = '';
    $lines[] = '--- العملاء (Clients) ---';
    $lines[] = 'URL      : ' . $clientUrl;
    $lines[] = '';

    foreach ($accounts['clients'] as $i => $client) {
        $lines[] = 'عميل ' . ($i + 1) . ': ' . $client['name'];
        $lines[] = '  Email    : ' . $client['email'];
        $lines[] = '  Password : ' . $client['password'];
        $lines[] = '';
    }

    $lines[] = '========================================';
    file_put_contents($path, implode("\r\n", $lines));
}

try {
    $mysqlPath = 'c:/xampp/mysql/bin/mysql.exe';
    $schemaPath = str_replace('\\', '/', __DIR__ . '/database/schema.sql');

    if (file_exists($mysqlPath)) {
        $cmd = sprintf(
            '"%s" -u %s %s -e "source %s" 2>&1',
            $mysqlPath,
            $config['username'],
            $config['password'] !== '' ? '-p' . $config['password'] : '',
            $schemaPath
        );
        exec($cmd, $output, $code);

        if ($code !== 0) {
            throw new RuntimeException(implode("\n", $output));
        }
    }

    $pdo = new PDO(
        "mysql:host={$config['host']};port={$config['port']};dbname={$config['dbname']};charset={$config['charset']}",
        $config['username'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $adminHash = password_hash($accounts['admin']['password'], PASSWORD_BCRYPT);
    $pdo->prepare('UPDATE users SET password = ? WHERE email = ?')->execute([$adminHash, $accounts['admin']['email']]);

    $clientHash = password_hash('client123', PASSWORD_BCRYPT);
    foreach ($accounts['clients'] as $client) {
        $pdo->prepare('UPDATE users SET password = ? WHERE email = ?')->execute([$clientHash, $client['email']]);
    }

    foreach (['cache', 'uploads'] as $dir) {
        $path = __DIR__ . '/' . $dir;
        if (!is_dir($path)) {
            mkdir($path, 0755, true);
        }
    }

    $clientUrl = rtrim($appConfig['url'], '/') . '/login';
    writeCredentialsFile(__DIR__ . '/username and passowrd.txt', $accounts, $clientUrl);

    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>تم التثبيت</title>';
    echo '<style>body{font-family:Tajawal,sans-serif;max-width:600px;margin:4rem auto;padding:2rem;background:#0a0a0f;color:#e4e4ef}';
    echo '.ok{background:#22c55e;color:#fff;padding:1rem;border-radius:8px;margin:1rem 0}code{background:#1a1a25;padding:.2rem .5rem;border-radius:4px}</style></head><body>';
    echo '<h1>تم تثبيت WebTMith بنجاح</h1>';
    echo '<div class="ok">تم إنشاء 12 عميل + المدير. البيانات في ملف <strong>username and passowrd.txt</strong></div>';
    echo '<p><strong>Admin URL:</strong> <code>' . htmlspecialchars($accounts['admin']['url']) . '</code></p>';
    echo '<p><a href="index.php" style="color:#6366f1">الذهاب للموقع</a></p>';
    echo '<p style="color:#888;margin-top:2rem">احذف install.php بعد التثبيت. لملء بيانات تجريبية: <a href="seed.php" style="color:#6366f1">seed.php</a></p>';
    echo '</body></html>';

} catch (Throwable $e) {
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>خطأ</title></head><body>';
    echo '<h1>فشل التثبيت</h1>';
    echo '<p style="color:red">' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '</body></html>';
}
