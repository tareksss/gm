<?php
/**
 * صفحة تحميل تطبيق أندروid (APK / AAB)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'حمّل التطبيق';
$activeNav = 'get-app';

$packages = app_download_packages();
$hasApk = $packages['apk'] !== null;
$hasAab = $packages['aab'] !== null;

require INCLUDES_PATH . '/header.php';
?>

<section class="saas-mesh min-h-[calc(100vh-8rem)]">
    <div class="max-w-lg mx-auto px-4 sm:px-6 py-8 sm:py-14 pb-28 md:pb-14">
        <div class="text-center mb-8 animate-fade-up">
            <div class="inline-flex items-center justify-center w-24 h-24 sm:w-28 sm:h-28 rounded-3xl bg-white dark:bg-slate-900 shadow-card border border-slate-200/80 dark:border-slate-700 mb-5 overflow-hidden">
                <img src="<?= e(site_logo_url()) ?>" alt="<?= e(site_name()) ?>" width="112" height="112" class="w-full h-full object-contain p-2">
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-frost-900 dark:text-white"><?= e(site_name()) ?></h1>
            <p class="text-sm text-slate-600 dark:text-slate-300 mt-2 max-w-sm mx-auto"><?= e(site_tagline()) ?></p>
            <p class="inline-flex mt-3 px-3 py-1 rounded-full bg-ice-100 dark:bg-ice-950/50 text-ice-700 dark:text-ice-300 text-xs font-bold">
                إصدار <?= e($packages['version']) ?>
            </p>
        </div>

        <div class="space-y-4 animate-fade-up" style="animation-delay:0.06s">
            <?php if ($hasApk): ?>
                <a href="<?= e($packages['apk']['url']) ?>" download
                    class="flex items-center gap-4 w-full p-4 sm:p-5 rounded-2xl bg-gradient-to-l from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-500/25 hover:opacity-95 active:scale-[0.99] transition">
                    <span class="flex items-center justify-center w-12 h-12 rounded-xl bg-white/20 shrink-0" aria-hidden="true">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </span>
                    <span class="flex-1 text-right min-w-0">
                        <span class="block font-bold text-base sm:text-lg">تحميل APK — أندروid</span>
                        <span class="block text-xs sm:text-sm text-white/90 mt-0.5">تثبيت مباشر على الهاتف · <?= e($packages['apk']['size_label']) ?></span>
                    </span>
                </a>
            <?php else: ?>
                <div class="rounded-2xl border border-amber-200 dark:border-amber-800 bg-amber-50/80 dark:bg-amber-950/30 p-5 text-center">
                    <p class="font-bold text-amber-900 dark:text-amber-200 text-sm">ملف APK غير متوفر حالياً</p>
                    <p class="text-xs text-amber-800/80 dark:text-amber-300/80 mt-2">سيُرفع قريباً. يمكنك استخدام الموقع من المتصفح حتى ذلك الحين.</p>
                </div>
            <?php endif; ?>

            <?php if ($hasAab): ?>
                <a href="<?= e($packages['aab']['url']) ?>" download
                    class="flex items-center gap-4 w-full p-4 rounded-2xl border-2 border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 hover:border-ice-400 dark:hover:border-ice-600 transition active:scale-[0.99]">
                    <span class="flex items-center justify-center w-11 h-11 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 shrink-0" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <span class="flex-1 text-right min-w-0">
                        <span class="block font-bold text-sm sm:text-base text-frost-900 dark:text-white">تحميل AAB</span>
                        <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">لرفع Google Play · <?= e($packages['aab']['size_label']) ?></span>
                    </span>
                </a>
            <?php endif; ?>

            <a href="<?= e(u('browse')) ?>"
                class="flex items-center justify-center gap-2 w-full py-3.5 rounded-2xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                أو تابع من المتصفح — تصفح المتاجر
            </a>
        </div>

        <?php if ($hasApk): ?>
            <div class="mt-10 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white/80 dark:bg-slate-900/80 p-5 sm:p-6 animate-fade-up" style="animation-delay:0.1s">
                <h2 class="font-bold text-frost-900 dark:text-white text-sm mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-ice-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    طريقة التثبيت (أندروid)
                </h2>
                <ol class="space-y-3 text-xs sm:text-sm text-slate-600 dark:text-slate-300 list-decimal list-inside leading-relaxed">
                    <li>اضغط «تحميل APK» وانتظر اكتمال التحميل.</li>
                    <li>افتح الملف من «التنزيلات» أو شريط الإشعارات.</li>
                    <li>إذا طُلب منك: فعّل «السماح من هذا المصدر» في إعدادات الأمان.</li>
                    <li>اضغط «تثبيت» ثم «فتح» — استمتع بتطبيق <?= e(site_name()) ?>!</li>
                </ol>
            </div>
        <?php endif; ?>

        <p class="text-center text-[10px] sm:text-xs text-slate-400 dark:text-slate-500 mt-8 leading-relaxed">
            APK للتثبيت المباشر · AAB لمتجر Google Play فقط<br>
            iPhone: استخدم الموقع من Safari أو أضفه للشاشة الرئيسية
        </p>
    </div>
</section>

<?php require INCLUDES_PATH . '/footer.php'; ?>
