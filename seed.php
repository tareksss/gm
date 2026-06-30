<?php

declare(strict_types=1);

/**
 * بيانات تجريبية (Demo) — تشغيل: http://localhost/xweb/seed.php
 * يملأ قاعدة البيانات بحسابات وطلبات ومشاريع ومدفوعات وغيرها للاختبار.
 */

$config = require __DIR__ . '/config/database.php';
$appConfig = require __DIR__ . '/config/app.php';

$accounts = [
    'admin' => [
        'name'     => 'مدير النظام',
        'email'    => 'admin@webtmith.site',
        'password' => 'admin123',
        'url'      => rtrim($appConfig['url'], '/') . '/admin',
    ],
    'clients' => [
        ['name' => 'أحمد محمد',       'email' => 'client1@webtmith.site'],
        ['name' => 'سارة علي',        'email' => 'client2@webtmith.site'],
        ['name' => 'محمد حسن',        'email' => 'client3@webtmith.site'],
        ['name' => 'فاطمة الزهراء',   'email' => 'client4@webtmith.site'],
        ['name' => 'خالد إبراهيم',    'email' => 'client5@webtmith.site'],
        ['name' => 'نور الدين محمود', 'email' => 'client6@webtmith.site'],
        ['name' => 'ياسمين فاروق',    'email' => 'client7@webtmith.site'],
        ['name' => 'عمر سعيد',        'email' => 'client8@webtmith.site'],
        ['name' => 'ليلى أحمد',       'email' => 'client9@webtmith.site'],
        ['name' => 'حسام الدين',      'email' => 'client10@webtmith.site'],
        ['name' => 'رانيا كريم',      'email' => 'client11@webtmith.site'],
        ['name' => 'كريم عبدالله',    'email' => 'client12@webtmith.site'],
        ['name' => 'مريم سامي',       'email' => 'client13@webtmith.site'],
        ['name' => 'طارق فؤاد',       'email' => 'client14@webtmith.site'],
        ['name' => 'دينا محمود',      'email' => 'client15@webtmith.site'],
        ['name' => 'إبراهيم ناصر',    'email' => 'client16@webtmith.site'],
        ['name' => 'هبة العلي',       'email' => 'client17@webtmith.site'],
        ['name' => 'سامي رشيد',       'email' => 'client18@webtmith.site'],
        ['name' => 'نادين خالد',       'email' => 'client19@webtmith.site'],
        ['name' => 'وليد منصور',      'email' => 'client20@webtmith.site'],
    ],
];

function writeCredentialsFile(string $path, array $accounts, string $clientUrl): void
{
    $lines = [
        '========================================',
        '       WebTMith - بيانات الدخول',
        '========================================',
        '',
        '--- المدير (Admin) ---',
        'URL      : ' . $accounts['admin']['url'],
        'Email    : ' . $accounts['admin']['email'],
        'Password : ' . $accounts['admin']['password'],
        '',
        '--- العملاء (Clients) — كلمة المرور: client123 ---',
        'URL      : ' . $clientUrl,
        '',
    ];

    foreach ($accounts['clients'] as $i => $client) {
        $lines[] = 'عميل ' . ($i + 1) . ': ' . $client['name'];
        $lines[] = '  Email    : ' . $client['email'];
        $lines[] = '  Password : client123';
        $lines[] = '';
    }

    $lines[] = '--- بيانات تجريبية ---';
    $lines[] = 'تشغيل seed.php لإعادة ملء البيانات التجريبية';
    $lines[] = '========================================';
    file_put_contents($path, implode("\r\n", $lines));
}

function daysAgo(int $days): string
{
    return date('Y-m-d H:i:s', strtotime("-{$days} days"));
}

try {
    $pdo = new PDO(
        "mysql:host={$config['host']};port={$config['port']};dbname={$config['dbname']};charset={$config['charset']}",
        $config['username'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['ai_builds', 'messages', 'requests', 'payments', 'orders', 'projects', 'users'] as $table) {
        $pdo->exec("TRUNCATE TABLE {$table}");
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $adminHash = password_hash($accounts['admin']['password'], PASSWORD_BCRYPT);
    $clientHash = password_hash('client123', PASSWORD_BCRYPT);

    $userStmt = $pdo->prepare(
        'INSERT INTO users (name, email, password, role, phone, status, lang, created_at) VALUES (?,?,?,?,?,?,?,?)'
    );

    $userStmt->execute([
        $accounts['admin']['name'], $accounts['admin']['email'], $adminHash,
        'admin', '+201000000000', 'active', 'ar', daysAgo(120),
    ]);
    $adminId = (int) $pdo->lastInsertId();

    $clientIds = [];
    $statuses = array_merge(
        array_fill(0, 17, 'active'),
        ['pending', 'pending', 'suspended']
    );

    foreach ($accounts['clients'] as $i => $client) {
        $userStmt->execute([
            $client['name'],
            $client['email'],
            $clientHash,
            'client',
            '+2012' . str_pad((string) ($i + 1), 8, '0', STR_PAD_LEFT),
            $statuses[$i],
            'ar',
            daysAgo(rand(5, 90)),
        ]);
        $clientIds[] = (int) $pdo->lastInsertId();
    }

    $projectNames = [
        'موقع شركة التقنية', 'متجر إلكتروني للملابس', 'معرض أعمال مصور', 'موقع عيادة أسنان',
        'موقع مطعم', 'متجر إلكترونيات', 'موقع شخصي', 'موقع شركة استشارات', 'منصة تعليمية',
        'موقع عقارات', 'متجر مجوهرات', 'موقع صالة رياضية', 'موقع محاماة', 'موقع سياحة',
        'متجر عطور', 'موقع مدرسة', 'موقع مقاولات', 'موقع تجميل', 'موقع صيدلية',
        'منصة حجز فندقي', 'موقع مكتبة', 'موقع NGO', 'موقع فعاليات', 'موقع SaaS',
        'موقع وكالة إعلان', 'موقع كافيه', 'موقع عيادة بيطرية', 'موقع أثاث',
        'موقع سيارات', 'موقع زفاف', 'موقع مدونة تقنية', 'موقع HR', 'موقع لوجستيات',
        'موقع اشتراكات', 'موقع NFT', 'موقع Podcast',
    ];
    $types = ['business', 'ecommerce', 'portfolio', 'clinic'];
    $projStatuses = ['planning', 'in_progress', 'testing', 'delivered'];

    $projStmt = $pdo->prepare(
        'INSERT INTO projects (user_id, name, type, status, timeline_days, budget, currency, features, notes, developer_id, progress, created_at)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
    );

    $projectIds = [];
    foreach ($projectNames as $i => $name) {
        $userId = $clientIds[$i % count($clientIds)];
        $status = $projStatuses[$i % 4];
        $progress = match ($status) {
            'planning'    => rand(5, 20),
            'in_progress' => rand(25, 75),
            'testing'     => rand(80, 95),
            'delivered'   => 100,
        };
        $projStmt->execute([
            $userId, $name, $types[$i % 4], $status,
            rand(7, 30), [150, 350, 500, 750, 1000][$i % 5], 'USD',
            json_encode(['CMS', 'نموذج تواصل', 'واتساب'], JSON_UNESCAPED_UNICODE),
            'مشروع تجريبي — ' . $name,
            ($i % 3 === 0) ? $adminId : null,
            $progress,
            daysAgo(rand(1, 60)),
        ]);
        $projectIds[] = (int) $pdo->lastInsertId();
    }

    $packages = ['basic', 'standard', 'premium', 'app_website'];
    $payStatuses = ['pending', 'partial', 'paid'];
    $progStatuses = ['pending', 'active', 'completed'];

    $orderStmt = $pdo->prepare(
        'INSERT INTO orders (user_id, project_id, order_number, project_type, package_type, base_price, addons_price, discount, total_price, currency, payment_status, delivery_days, progress_status, notes, created_at)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );

    $orderIds = [];
    for ($i = 0; $i < 40; $i++) {
        $userId = $clientIds[$i % count($clientIds)];
        $projectId = $projectIds[$i % count($projectIds)];
        $base = [150, 500, 750, 1000, 1500][$i % 5];
        $addons = ($i % 4 === 0) ? 1000.00 : 0.00;
        $discount = ($i % 5 === 0) ? 50.00 : 0.00;
        $total = $base + $addons - $discount;
        $orderStmt->execute([
            $userId, $projectId, sprintf('WT-2025-%03d', $i + 1),
            $types[$i % 4], $packages[$i % 4],
            $base, $addons, $discount, $total, 'USD',
            $payStatuses[$i % 3], rand(7, 30),
            $progStatuses[$i % 3],
            'طلب تجريبي رقم ' . ($i + 1),
            daysAgo(rand(1, 45)),
        ]);
        $orderIds[] = (int) $pdo->lastInsertId();
    }

    $payStmt = $pdo->prepare(
        'INSERT INTO payments (order_id, user_id, amount, currency, method, status, transaction_id, notes, created_at)
         VALUES (?,?,?,?,?,?,?,?,?)'
    );

    $payMethods = ['bank_transfer', 'paypal', 'stripe', 'manual'];
    $payStatList = ['completed', 'completed', 'completed', 'pending', 'failed', 'refunded'];

    for ($i = 0; $i < 30; $i++) {
        $orderIdx = $i % count($orderIds);
        $orderId = $orderIds[$orderIdx];
        $userId = $clientIds[$orderIdx % count($clientIds)];
        $payStmt->execute([
            $orderId, $userId,
            [75, 150, 250, 500, 900, 1000][$i % 6],
            'USD', $payMethods[$i % 4], $payStatList[$i % 6],
            'TXN-DEMO-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
            'دفعة تجريبية',
            daysAgo(rand(1, 30)),
        ]);
    }

    $reqTitles = [
        'تغيير اللون الرئيسي', 'إضافة قسم خدمات', 'تحديث الشعار', 'إضافة صفحة أسعار',
        'تعديل القائمة', 'إصلاح خطأ في النموذج', 'إضافة لغة إنجليزية', 'تحسين السرعة',
        'إضافة معرض صور', 'تغيير الخط', 'إضافة زر واتساب', 'تعديل الفooter',
        'إضافة مدونة', 'تحديث البanner', 'إضافة نموذج حجز', 'تغيير صور الهيرو',
        'إضافة خريطة', 'تعديل صفحة من نحن', 'إضافة شهادات عملاء', 'إصلاح responsive',
        'إضافة dark mode', 'تحديث SEO', 'إضافة popup', 'تعديل الألوان الثانوية', 'إضافة FAQ',
    ];
    $reqStatuses = ['pending', 'pending', 'pending', 'pending', 'pending', 'pending', 'pending', 'pending',
        'approved', 'approved', 'rejected', 'in_progress', 'in_progress', 'completed', 'completed'];

    $reqStmt = $pdo->prepare(
        'INSERT INTO requests (user_id, project_id, order_id, title, description, base_cost, adjusted_cost, status, admin_notes, created_at)
         VALUES (?,?,?,?,?,?,?,?,?,?)'
    );

    foreach ($reqTitles as $i => $title) {
        $userId = $clientIds[$i % count($clientIds)];
        $projIdx = $i % count($projectIds);
        $status = $reqStatuses[$i % count($reqStatuses)];
        $reqStmt->execute([
            $userId, $projectIds[$projIdx], $orderIds[$projIdx],
            $title,
            'وصف تجريبي: نريد ' . $title . ' في أقرب وقت ممكن.',
            50.00,
            ($status === 'approved' || $status === 'completed') ? 45.00 : null,
            $status,
            ($status !== 'pending') ? 'ملاحظة إدارية تجريبية' : null,
            daysAgo(rand(1, 20)),
        ]);
    }

    $msgSubjects = [
        'تم استلام طلبك', 'تحديث حالة المشروع', 'تم الدفع بنجاح', 'طلب تعديل جديد',
        'مشروعك قيد التنفيذ', 'تذكير بالدفع', 'تم تسليم المشروع', 'رسالة ترحيب',
        'تحديث الجدول الزمني', 'تم تعيين مطور', 'مراجعة التصميم', 'طلب معلومات إضافية',
    ];

    $msgStmt = $pdo->prepare(
        'INSERT INTO messages (user_id, subject, body, is_read, type, created_at) VALUES (?,?,?,?,?,?)'
    );

    for ($i = 0; $i < 50; $i++) {
        $userId = $clientIds[$i % count($clientIds)];
        $msgStmt->execute([
            $userId,
            $msgSubjects[$i % count($msgSubjects)],
            'هذه رسالة تجريبية رقم ' . ($i + 1) . ' لاختبار الإشعارات في لوحة التحكم.',
            ($i % 3 === 0) ? 0 : 1,
            ['info', 'success', 'warning', 'order', 'request'][$i % 5],
            daysAgo(rand(0, 15)),
        ]);
    }

    $aiStmt = $pdo->prepare(
        'INSERT INTO ai_builds (user_id, form_data, generated_prompt, status, created_at) VALUES (?,?,?,?,?)'
    );

    $aiStatuses = ['draft', 'submitted', 'processing', 'completed'];
    for ($i = 0; $i < 20; $i++) {
        $userId = $clientIds[$i % count($clientIds)];
        $formData = json_encode([
            'website_type' => $types[$i % 4],
            'colors'       => ['blue', 'dark'],
            'features'     => ['feat_login', 'feat_whatsapp'],
            'pages'        => ['page_home', 'page_contact'],
            'budget_range' => '$500 - $1000',
            'description'  => 'موقع تجريبي للاختبار',
        ], JSON_UNESCAPED_UNICODE);

        $prompt = "خطة مشروع تجريبية #{$i}\n"
            . "النوع: {$types[$i % 4]}\n"
            . "الصفحات: الرئيسية، من نحن، اتصل بنا\n"
            . "المميزات: CMS، واتساب، نموذج تواصل\n"
            . "الميزانية: 500-1000 دولار";

        $aiStmt->execute([
            $userId, $formData, $prompt,
            $aiStatuses[$i % 4],
            daysAgo(rand(1, 25)),
        ]);
    }

    foreach (glob(__DIR__ . '/cache/*.cache') as $file) {
        unlink($file);
    }

    $clientUrl = rtrim($appConfig['url'], '/') . '/login';
    writeCredentialsFile(__DIR__ . '/username and passowrd.txt', $accounts, $clientUrl);

    $stats = [
        'users'    => count($clientIds) + 1,
        'projects' => count($projectIds),
        'orders'   => count($orderIds),
        'payments' => 30,
        'requests' => count($reqTitles),
        'messages' => 50,
        'ai_builds'=> 20,
    ];

    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>تم ملء البيانات</title>';
    echo '<style>body{font-family:Tajawal,sans-serif;max-width:700px;margin:3rem auto;padding:2rem;background:#0a0a0f;color:#e4e4ef;line-height:1.8}';
    echo '.ok{background:#22c55e;color:#fff;padding:1rem;border-radius:8px;margin:1rem 0}';
    echo '.stats{display:grid;grid-template-columns:1fr 1fr;gap:.5rem;margin:1rem 0}';
    echo '.stat{background:#12121a;border:1px solid #2a2a3a;padding:.8rem;border-radius:8px}';
    echo 'code{background:#1a1a25;padding:.2rem .5rem;border-radius:4px;direction:ltr;display:inline-block}';
    echo 'a{color:#818cf8}</style></head><body>';
    echo '<h1>✅ تم ملء البيانات التجريبية بنجاح</h1>';
    echo '<div class="ok">يمكنك الآن اختبار لوحة التحكم كاملة — العميل والإدارة</div>';
    echo '<div class="stats">';
    foreach ($stats as $k => $v) {
        $labels = [
            'users' => 'المستخدمين', 'projects' => 'المشاريع', 'orders' => 'الطلبات',
            'payments' => 'المدفوعات', 'requests' => 'طلبات التعديل', 'messages' => 'الرسائل', 'ai_builds' => 'منشئ AI',
        ];
        echo '<div class="stat"><strong>' . $v . '</strong> ' . ($labels[$k] ?? $k) . '</div>';
    }
    echo '</div>';
    echo '<h3>🔐 بيانات الدخول</h3>';
    echo '<p><strong>المدير:</strong><br><code>' . htmlspecialchars($accounts['admin']['email']) . '</code> / <code>admin123</code><br>';
    echo '<a href="' . htmlspecialchars($accounts['admin']['url']) . '">لوحة الإدارة</a></p>';
    echo '<p><strong>عميل (بيانات كثيرة):</strong><br><code>client1@webtmith.site</code> / <code>client123</code><br>';
    echo '<a href="' . htmlspecialchars($clientUrl) . '">تسجيل دخول العميل</a></p>';
    echo '<p style="color:#888;margin-top:2rem">البيانات محفوظة في <strong>username and passowrd.txt</strong></p>';
    echo '<p><a href="index.php">الصفحة الرئيسية</a> · <a href="admin/dashboard">لوحة الإدارة</a> · <a href="dashboard">لوحة العميل</a></p>';
    echo '</body></html>';

} catch (Throwable $e) {
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8"><title>خطأ</title></head><body style="font-family:Tajawal,sans-serif;padding:2rem;background:#0a0a0f;color:#e4e4ef">';
    echo '<h1>فشل ملء البيانات</h1>';
    echo '<p style="color:#ef4444">' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p>تأكد من تشغيل <a href="install.php" style="color:#818cf8">install.php</a> أولاً لإنشاء قاعدة البيانات.</p>';
    echo '</body></html>';
}
