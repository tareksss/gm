<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'سلة التسوق';
$activeNav = 'cart';

if (cart_sync_with_database()) {
    flash_set('error', 'تم تحديث السلة وفق الكميات المتاحة حالياً.');
}

$items = cart_session_items();
$total = cart_grand_total();

$loggedCustomer = null;
$cu = current_user();
if ($cu && ($cu['role'] ?? '') === 'customer') {
    $loggedCustomer = $cu;
}
$customerPhonePrefill = $loggedCustomer ? (string) ($loggedCustomer['phone'] ?? '') : '';
$customerNameDisplay = $loggedCustomer ? (string) ($loggedCustomer['username'] ?? '') : '';

require INCLUDES_PATH . '/header.php';

$flashOk = flash_get('ok');
$flashErr = flash_get('error');
?>

<?php if ($flashOk): ?>
    <div class="max-w-2xl mx-auto px-4 pt-4">
        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 px-4 py-3 text-sm font-medium"><?= e($flashOk) ?></div>
    </div>
<?php endif; ?>
<?php if ($flashErr): ?>
    <div class="max-w-2xl mx-auto px-4 pt-4">
        <div class="rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900 text-red-800 dark:text-red-200 px-4 py-3 text-sm font-medium"><?= e($flashErr) ?></div>
    </div>
<?php endif; ?>

<section class="max-w-2xl mx-auto px-3 sm:px-4 py-6 sm:py-10 pb-36 md:pb-10">
    <h1 class="text-2xl font-extrabold text-frost-900 dark:text-white mb-4">سلة التسوق</h1>

    <?php if (!$items): ?>
        <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-8 text-center shadow-card">
            <p class="text-slate-600 dark:text-slate-300 text-sm mb-6">السلة فارغة. تصفّح المتاجر وأضف منتجاتك.</p>
            <a href="<?= e(u('browse')) ?>" class="inline-flex justify-center px-6 py-3 rounded-xl bg-gradient-to-l from-ice-500 to-cyan-600 text-white text-sm font-bold shadow-md">تصفح المتاجر</a>
        </div>
    <?php else: ?>
        <?php if ($loggedCustomer): ?>
            <div class="mb-4 rounded-xl border border-ice-200 dark:border-ice-800 bg-ice-50/80 dark:bg-ice-950/30 px-3 py-2.5 text-xs sm:text-sm text-slate-700 dark:text-slate-300">
                مرحباً <strong><?= e($customerNameDisplay) ?></strong>
                <span class="mx-1">·</span>
                <span dir="ltr"><?= e($customerPhonePrefill) ?></span>
            </div>
        <?php endif; ?>

        <div class="flex items-center justify-between gap-3 mb-3 px-1">
            <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                <input type="checkbox" id="cart-select-all" checked class="rounded border-slate-300 text-ice-600 focus:ring-ice-500 w-4 h-4">
                <span>تحديد الكل</span>
            </label>
            <p class="text-xs text-slate-500 dark:text-slate-400"><span id="cart-selected-count"><?= count($items) ?></span> / <?= count($items) ?> منتج</p>
        </div>

            <ul class="space-y-3" id="cart-items-list">
                <?php foreach ($items as $i => $it):
                    $img = product_image_url($it['image'] ?? null, 'thumb');
                    $line = cart_line_total($it);
                    $linePrice = (float) ($it['price'] ?? 0);
                    ?>
                    <li class="cart-line rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-3 sm:p-4 shadow-card flex gap-3 transition"
                        data-line-price="<?= e((string) $line) ?>">
                        <label class="shrink-0 flex items-start pt-1 cursor-pointer">
                            <input type="checkbox" form="cart-checkout-form" name="lines[]" value="<?= (int) $i ?>" checked
                                class="cart-line-check rounded border-slate-300 text-ice-600 focus:ring-ice-500 w-4 h-4 mt-0.5">
                        </label>
                        <div class="w-16 h-16 sm:w-20 sm:h-20 shrink-0 rounded-xl bg-slate-100 dark:bg-slate-800 overflow-hidden">
                            <?php if ($img !== ''): ?>
                                <img src="<?= e($img) ?>" alt="" class="w-full h-full object-cover" loading="lazy" decoding="async">
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-[10px] sm:text-xs text-ice-600 dark:text-ice-400 font-medium"><?= e((string) ($it['store_name'] ?? '')) ?></p>
                            <a href="<?= e(store_public_url((string) ($it['store_slug'] ?? ''))) ?>" class="font-bold text-frost-900 dark:text-white text-sm hover:text-ice-600 line-clamp-2"><?= e((string) ($it['name'] ?? '')) ?></a>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">الكمية: <?= (int) ($it['qty'] ?? 1) ?> × <?= e(format_price_egp($linePrice)) ?></p>
                            <?php if (!empty($it['max_stock'])): ?>
                                <p class="text-[10px] text-slate-400 dark:text-slate-500">المتاح: <?= (int) $it['max_stock'] ?></p>
                            <?php endif; ?>
                            <p class="text-sm sm:text-base font-extrabold text-ice-600 dark:text-ice-400 mt-1"><?= e(format_price_egp($line)) ?></p>
                        </div>
                        <form method="post" action="<?= e(u('actions/cart-remove')) ?>" class="shrink-0 self-start">
                            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="line" value="<?= (int) $i ?>">
                            <button type="submit" class="text-xs font-semibold text-red-600 dark:text-red-400 hover:underline px-1">حذف</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>

            <form method="post" action="<?= e(u('actions/cart-checkout')) ?>" id="cart-checkout-form" class="mt-6 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-4 sm:p-6 shadow-card space-y-4">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <div class="flex justify-between items-center text-base sm:text-lg font-bold text-frost-900 dark:text-white">
                    <span>إجمالي المحدد</span>
                    <span id="cart-selected-total" dir="ltr"><?= e(format_price_egp($total)) ?></span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                    يُرسل طلب منفصل لكل منتج إلى <strong>تاجر ذلك المنتج</strong>. اختر ما تريد شراءه ثم أدخل بياناتك مرة واحدة.
                </p>
                <div>
                    <label for="cart-customer-phone" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">رقم الجوال للتواصل</label>
                    <input type="tel" name="customer_phone" id="cart-customer-phone" required placeholder="01xxxxxxxxx" dir="ltr"
                        value="<?= e($customerPhonePrefill) ?>"
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 px-3 py-2.5 text-sm focus:border-ice-500 focus:ring-2 focus:ring-ice-500/20 outline-none">
                </div>
                <label class="flex items-start gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                    <input type="checkbox" name="agree_terms" value="1" required class="mt-0.5 rounded border-slate-300 text-ice-600 focus:ring-ice-500 shrink-0">
                    <span>أوافق على الشروط وسياسات التجار المعنيين</span>
                </label>
                <button type="submit" id="cart-checkout-btn" class="hidden sm:block w-full py-3.5 rounded-xl bg-gradient-to-l from-ice-500 to-cyan-600 text-white text-sm font-bold shadow-md hover:opacity-95 transition disabled:opacity-50 disabled:cursor-not-allowed">
                    إرسال الطلب للتجار
                </button>
            </form>

        <div class="fixed bottom-[3.75rem] inset-x-0 z-[55] sm:hidden border-t border-slate-200 dark:border-slate-700 bg-white/95 dark:bg-slate-900/95 backdrop-blur-lg px-3 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            <div class="max-w-2xl mx-auto flex items-center gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-[10px] text-slate-500 dark:text-slate-400">المحدد</p>
                    <p id="cart-selected-total-mobile" class="text-base font-extrabold text-ice-600 dark:text-ice-400 dir-ltr"><?= e(format_price_egp($total)) ?></p>
                </div>
                <button type="submit" form="cart-checkout-form" id="cart-checkout-btn-mobile" class="shrink-0 px-5 py-3 rounded-xl bg-gradient-to-l from-ice-500 to-cyan-600 text-white text-sm font-bold shadow-lg disabled:opacity-50">
                    إرسال للتجار
                </button>
            </div>
        </div>

        <a href="<?= e(u('browse')) ?>" class="mt-6 inline-flex w-full sm:w-auto justify-center px-6 py-3 rounded-xl border border-slate-200 dark:border-slate-600 text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">متابعة التسوق</a>
    <?php endif; ?>
</section>

<?php if ($items): ?>
<script>
(function () {
    var form = document.getElementById('cart-checkout-form');
    var selectAll = document.getElementById('cart-select-all');
    var checks = document.querySelectorAll('.cart-line-check');
    var totalEl = document.getElementById('cart-selected-total');
    var totalMobile = document.getElementById('cart-selected-total-mobile');
    var countEl = document.getElementById('cart-selected-count');
    var submitBtn = document.getElementById('cart-checkout-btn');
    var submitMobile = document.getElementById('cart-checkout-btn-mobile');
    var currencySuffix = ' ج.م';

    function formatEgp(n) {
        return n.toLocaleString('ar-EG', { minimumFractionDigits: 0, maximumFractionDigits: 2 }) + currencySuffix;
    }

    function updateTotals() {
        var total = 0;
        var count = 0;
        checks.forEach(function (cb) {
            if (!cb.checked) return;
            count++;
            var li = cb.closest('.cart-line');
            if (li) total += parseFloat(li.getAttribute('data-line-price') || '0') || 0;
        });
        if (totalEl) totalEl.textContent = formatEgp(total);
        if (totalMobile) totalMobile.textContent = formatEgp(total);
        if (countEl) countEl.textContent = String(count);
        var disabled = count === 0;
        if (submitBtn) submitBtn.disabled = disabled;
        if (submitMobile) submitMobile.disabled = disabled;
        if (selectAll) {
            selectAll.checked = count > 0 && count === checks.length;
            selectAll.indeterminate = count > 0 && count < checks.length;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checks.forEach(function (cb) { cb.checked = selectAll.checked; });
            updateTotals();
        });
    }
    checks.forEach(function (cb) {
        cb.addEventListener('change', updateTotals);
    });

    if (form) {
        form.addEventListener('submit', function (e) {
            var any = false;
            checks.forEach(function (cb) { if (cb.checked) any = true; });
            if (!any) {
                e.preventDefault();
                alert('اختر منتجاً واحداً على الأقل.');
            }
        });
    }

    updateTotals();
})();
</script>
<?php endif; ?>

<?php require INCLUDES_PATH . '/footer.php'; ?>
