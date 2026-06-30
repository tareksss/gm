<?php
/**
 * صفحة المتجر العامة (ميني موقع)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once INCLUDES_PATH . '/vendor-policies.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$id = (int) ($_GET['id'] ?? 0);

$pdo = db();
if ($slug !== '') {
    $st = $pdo->prepare('SELECT * FROM stores WHERE slug = ? AND is_active = 1 LIMIT 1');
    $st->execute([$slug]);
} elseif ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM stores WHERE id = ? AND is_active = 1 LIMIT 1');
    $st->execute([$id]);
} else {
    flash_set('error', 'متجر غير موجود.');
    redirect(u(''));
}

$store = $st->fetch();
if (!$store) {
    flash_set('error', 'متجر غير موجود.');
    redirect(u(''));
}

$storeId = (int) $store['id'];
$productsPerPage = 16;
$productsPage = max(1, (int) ($_GET['page'] ?? 1));
$countSt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE store_id = ?');
$countSt->execute([$storeId]);
$totalProducts = (int) $countSt->fetchColumn();
$productsPagination = paginate_params($totalProducts, $productsPage, $productsPerPage);

$pSt = $pdo->prepare('SELECT * FROM products WHERE store_id = ? ORDER BY category, name LIMIT ? OFFSET ?');
$pSt->bindValue(1, $storeId, PDO::PARAM_INT);
$pSt->bindValue(2, $productsPagination['perPage'], PDO::PARAM_INT);
$pSt->bindValue(3, $productsPagination['offset'], PDO::PARAM_INT);
$pSt->execute();
$products = $pSt->fetchAll();

$pageTitle = $store['name'];
$activeNav = '';
$coverUrl = store_cover_url($store['cover_image'] ?? null, 'hero');
$storePageBase = store_public_url($store['slug']);
$storePageUrl = $productsPagination['page'] > 1
    ? url_with_query($storePageBase, ['page' => $productsPagination['page']])
    : $storePageBase;
$waLink = whatsapp_url_from_egypt_phone((string) $store['phone']);
$govLabel = governorate_label($store['governorate'] ?? '');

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
    <div class="max-w-6xl mx-auto px-3 sm:px-6 pt-4">
        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 px-4 py-3 text-sm font-medium"><?= e($flashOk) ?></div>
    </div>
<?php endif; ?>
<?php if ($flashErr): ?>
    <div class="max-w-6xl mx-auto px-3 sm:px-6 pt-4">
        <div class="rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900 text-red-800 dark:text-red-200 px-4 py-3 text-sm font-medium"><?= e($flashErr) ?></div>
    </div>
<?php endif; ?>

<article class="max-w-6xl mx-auto px-3 sm:px-6 pb-20">
    <div class="rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-card bg-white dark:bg-slate-900 mt-6 animate-fade-up">
        <div class="h-48 sm:h-64 bg-gradient-to-br from-ice-400/40 via-cyan-300/30 to-slate-200 relative">
            <?php if ($coverUrl): ?>
                <img src="<?= e($coverUrl) ?>" alt="" loading="eager" decoding="async" fetchpriority="high" width="640" height="256" class="absolute inset-0 w-full h-full object-cover">
            <?php endif; ?>
            <div class="absolute inset-0 bg-gradient-to-t from-black/50 to-transparent"></div>
            <div class="absolute bottom-0 right-0 left-0 p-6 sm:p-8 text-white">
                <h1 class="text-2xl sm:text-3xl font-extrabold drop-shadow-md"><?= e($store['name']) ?></h1>
                <?php if ($govLabel !== ''): ?>
                    <p class="text-sm text-white/95 mt-2 font-medium">المحافظة: <?= e($govLabel) ?></p>
                <?php endif; ?>
                <?php if (!empty($store['address'])): ?>
                    <p class="text-sm text-white/90 mt-1 flex items-start gap-2">
                        <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>العنوان: <?= e((string) $store['address']) ?></span>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        <div class="p-6 sm:p-8">
            <?php if ($store['description']): ?>
                <p class="text-slate-600 dark:text-slate-300 leading-relaxed mb-6"><?= nl2br(e($store['description'])) ?></p>
            <?php endif; ?>
            <div class="flex flex-wrap gap-3">
                <a href="tel:<?= e(preg_replace('/\D/', '', (string) $store['phone'])) ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-800 text-white text-sm font-semibold hover:bg-slate-700 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    <?= e($store['phone']) ?>
                </a>
                <?php if ($waLink !== ''): ?>
                    <a href="<?= e($waLink) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-500 text-white text-sm font-semibold hover:bg-emerald-600 transition shadow-md shadow-emerald-500/25">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                        واتساب
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <h2 class="text-xl font-bold text-frost-900 dark:text-white mt-12 mb-4">
        المنتجات
        <?php if ($totalProducts > 0): ?>
            <span class="text-sm font-normal text-slate-500 dark:text-slate-400">(<?= $totalProducts ?>)</span>
        <?php endif; ?>
    </h2>

    <?php if ($loggedCustomer): ?>
        <div class="mb-4 rounded-xl border border-ice-200 dark:border-ice-800 bg-ice-50/80 dark:bg-ice-950/30 px-3 py-2.5 sm:px-4 sm:py-3 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
            <p class="text-frost-900 dark:text-slate-100">
                مرحباً، <strong><?= e($customerNameDisplay) ?></strong>
            </p>
            <p class="text-slate-600 dark:text-slate-300 dir-ltr" dir="ltr">
                <span class="text-slate-500 dark:text-slate-400">جوالك:</span>
                <strong class="text-frost-900 dark:text-white"><?= e($customerPhonePrefill) ?></strong>
            </p>
        </div>
    <?php endif; ?>

    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4 sm:hidden">اضغط على المنتج لإضافته للسلة أو الطلب</p>

    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2.5 sm:gap-4">
        <?php foreach ($products as $p):
            $img = product_image_url($p['image'] ?? null, 'card');
            $canBuy = product_can_purchase($p);
            $stock = product_stock_quantity($p);
            $stockLabel = product_stock_status_label($p);
            $priceLabel = format_price_egp((float) $p['price']);
            ?>
            <?php if ($canBuy): ?>
                <button type="button"
                    class="product-open-btn group text-right rounded-xl sm:rounded-2xl border border-slate-100 dark:border-slate-700 bg-white dark:bg-slate-900 p-2 sm:p-3 shadow-card hover:shadow-lg hover:border-ice-300 dark:hover:border-ice-700 transition duration-200 flex flex-col h-full w-full"
                    data-id="<?= (int) $p['id'] ?>"
                    data-name="<?= e($p['name']) ?>"
                    data-category="<?= e(category_label($p['category'])) ?>"
                    data-price="<?= e($priceLabel) ?>"
                    data-img="<?= e($img) ?>"
                    data-stock="<?= $stock ?>"
                    data-stock-label="<?= e($stockLabel) ?>">
                    <div class="aspect-square w-full rounded-lg sm:rounded-xl bg-gradient-to-br from-ice-100 to-slate-100 dark:from-slate-800 dark:to-slate-800 overflow-hidden mb-2">
                        <?php if ($img): ?>
                            <img src="<?= e($img) ?>" alt="" loading="lazy" decoding="async" width="200" height="200" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                        <?php endif; ?>
                    </div>
                    <span class="text-[10px] sm:text-xs font-medium text-ice-600 dark:text-ice-400 line-clamp-1"><?= e(category_label($p['category'])) ?></span>
                    <h3 class="font-bold text-xs sm:text-sm text-frost-900 dark:text-white mt-0.5 line-clamp-2 leading-snug"><?= e($p['name']) ?></h3>
                    <p class="text-sm sm:text-base font-extrabold text-ice-600 dark:text-ice-400 mt-auto pt-1"><?= e($priceLabel) ?></p>
                    <p class="text-[10px] sm:text-xs font-medium text-emerald-600 dark:text-emerald-400"><?= e($stockLabel) ?></p>
                </button>
            <?php else: ?>
                <div class="rounded-xl sm:rounded-2xl border border-slate-100 dark:border-slate-700 bg-white dark:bg-slate-900 p-2 sm:p-3 shadow-card opacity-75 flex flex-col h-full">
                    <div class="aspect-square w-full rounded-lg sm:rounded-xl bg-gradient-to-br from-ice-100 to-slate-100 dark:from-slate-800 dark:to-slate-800 overflow-hidden mb-2">
                        <?php if ($img): ?>
                            <img src="<?= e($img) ?>" alt="" loading="lazy" decoding="async" width="200" height="200" class="w-full h-full object-cover grayscale">
                        <?php endif; ?>
                    </div>
                    <span class="text-[10px] sm:text-xs font-medium text-ice-600 dark:text-ice-400 line-clamp-1"><?= e(category_label($p['category'])) ?></span>
                    <h3 class="font-bold text-xs sm:text-sm text-frost-900 dark:text-white mt-0.5 line-clamp-2"><?= e($p['name']) ?></h3>
                    <p class="text-sm sm:text-base font-extrabold text-slate-400 mt-auto pt-1"><?= e($priceLabel) ?></p>
                    <p class="text-[10px] sm:text-xs font-medium text-red-500 dark:text-red-400"><?= e($stockLabel) ?></p>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php if (!$products && $totalProducts === 0): ?>
        <p class="text-center text-slate-500 dark:text-slate-400 py-12">لا توجد منتجات بعد.</p>
    <?php endif; ?>
    <?php
    require_once INCLUDES_PATH . '/pagination.php';
    render_pagination(
        $productsPagination['page'],
        $productsPagination['totalPages'],
        $storePageBase,
        ['slug' => $store['slug']]
    );
    ?>

    <section id="store-policies" class="mt-14 rounded-2xl border border-amber-200/80 dark:border-amber-900/50 bg-amber-50/50 dark:bg-amber-950/20 overflow-hidden">
        <button type="button" id="policies-toggle" class="w-full flex items-center justify-between gap-3 px-5 sm:px-8 py-4 text-right hover:bg-amber-100/50 dark:hover:bg-amber-950/40 transition" aria-expanded="false" aria-controls="policies-panel">
            <span class="font-bold text-slate-900 dark:text-white">سياسة التاجر والشروط والأحكام</span>
            <svg class="w-5 h-5 shrink-0 text-amber-700 dark:text-amber-400 policies-chevron transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div id="policies-panel" class="hidden border-t border-amber-200/80 dark:border-amber-900/50 px-5 sm:px-8 py-6">
            <?= render_vendor_policies_html((string) $store['name'], site_name()) ?>
        </div>
    </section>
</article>

<div id="product-modal" class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-labelledby="product-modal-title" aria-hidden="true">
    <button type="button" id="product-modal-backdrop" class="absolute inset-0 bg-black/45 backdrop-blur-[1px]" aria-label="إغلاق"></button>
    <div class="absolute bottom-0 inset-x-0 sm:inset-x-auto sm:left-1/2 sm:-translate-x-1/2 sm:bottom-auto sm:top-1/2 sm:-translate-y-1/2 sm:w-full sm:max-w-md flex flex-col max-h-[92dvh] sm:max-h-[90vh] rounded-t-2xl sm:rounded-2xl bg-white dark:bg-slate-900 shadow-2xl border border-slate-200 dark:border-slate-700">
        <div class="flex items-start justify-between gap-3 px-4 py-3 border-b border-slate-100 dark:border-slate-800 shrink-0 bg-white dark:bg-slate-900 rounded-t-2xl sm:rounded-t-2xl">
            <div class="min-w-0 flex-1">
                <p id="product-modal-category" class="text-xs font-medium text-ice-600 dark:text-ice-400"></p>
                <h2 id="product-modal-title" class="font-bold text-base sm:text-lg text-frost-900 dark:text-white line-clamp-2"></h2>
                <p id="product-modal-price" class="text-lg font-extrabold text-ice-600 dark:text-ice-400 mt-1"></p>
                <p id="product-modal-stock" class="text-xs font-medium text-emerald-600 dark:text-emerald-400 mt-0.5"></p>
            </div>
            <button type="button" id="product-modal-close" class="w-9 h-9 shrink-0 flex items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xl leading-none" aria-label="إغلاق">×</button>
        </div>
        <div class="flex-1 overflow-y-auto overscroll-contain min-h-0 px-4 pt-3 pb-2">
            <div id="product-modal-img-wrap" class="aspect-video w-full max-h-36 rounded-xl bg-slate-100 dark:bg-slate-800 overflow-hidden mb-3 hidden">
                <img id="product-modal-img" src="" alt="" class="w-full h-full object-cover">
            </div>
            <?php if ($loggedCustomer): ?>
                <div class="mb-3 rounded-lg bg-ice-50 dark:bg-ice-950/30 border border-ice-100 dark:border-ice-900 px-3 py-2 text-xs text-slate-700 dark:text-slate-300">
                    <span>طلب باسم <strong><?= e($customerNameDisplay) ?></strong></span>
                    <span class="mx-1">·</span>
                    <span dir="ltr"><?= e($customerPhonePrefill) ?></span>
                </div>
            <?php endif; ?>
            <label for="product-modal-qty" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">الكمية</label>
            <div class="flex items-center gap-2 mb-4">
                <button type="button" id="product-qty-minus" class="w-10 h-10 shrink-0 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 text-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition" aria-label="تقليل">−</button>
                <input type="number" id="product-modal-qty" min="1" max="99" value="1" step="1" dir="ltr"
                    class="flex-1 text-center rounded-xl border border-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 px-3 py-2.5 text-base font-bold focus:border-ice-500 focus:ring-2 focus:ring-ice-500/20 outline-none">
                <button type="button" id="product-qty-plus" class="w-10 h-10 shrink-0 rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 text-lg font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition" aria-label="زيادة">+</button>
            </div>
            <form method="post" action="<?= e(u('actions/add-to-cart')) ?>" id="product-cart-form" class="mb-4">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="product_id" id="cart-product-id" value="">
                <input type="hidden" name="qty" id="cart-qty-hidden" value="1">
                <input type="hidden" name="redirect" value="<?= e($storePageUrl) ?>">
                <button type="submit" class="w-full py-3 rounded-xl border-2 border-ice-500 text-ice-600 dark:text-ice-400 text-sm font-bold hover:bg-ice-50 dark:hover:bg-slate-800 transition">أضف للسلة</button>
            </form>
            <form method="post" action="<?= e(u('actions/order-request')) ?>" id="product-order-form" class="space-y-3 pb-2">
                <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="product_id" id="order-product-id" value="">
                <input type="hidden" name="qty" id="order-qty-hidden" value="1">
                <input type="hidden" name="redirect" value="<?= e($storePageUrl) ?>">
                <div>
                    <label for="product-modal-phone" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">رقم الجوال</label>
                    <input type="tel" name="customer_phone" id="product-modal-phone" required placeholder="01xxxxxxxxx" dir="ltr"
                        value="<?= e($customerPhonePrefill) ?>"
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 px-3 py-2.5 text-sm focus:border-ice-500 focus:ring-2 focus:ring-ice-500/20 outline-none">
                </div>
                <label class="flex items-start gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                    <input type="checkbox" name="agree_terms" value="1" required class="mt-0.5 rounded border-slate-300 text-ice-600 focus:ring-ice-500 shrink-0">
                    <span>أوافق على <a href="#store-policies" id="product-modal-terms-link" class="text-ice-600 dark:text-ice-400 font-semibold underline">الشروط</a></span>
                </label>
                <button type="submit" id="product-order-submit-inline" class="hidden sm:block w-full py-3 rounded-xl bg-gradient-to-l from-ice-500 to-cyan-600 text-white text-sm font-bold hover:opacity-95 transition shadow-md">أريد الشراء</button>
            </form>
        </div>
        <div class="shrink-0 border-t border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] sm:hidden">
            <button type="submit" form="product-order-form" id="product-order-submit-sticky" class="w-full py-3.5 rounded-xl bg-gradient-to-l from-ice-500 to-cyan-600 text-white text-sm font-bold shadow-lg shadow-ice-500/25 active:scale-[0.98] transition">أريد الشراء</button>
        </div>
    </div>
</div>
<style>
body.product-modal-open nav[aria-label="التنقل السفلي"] { visibility: hidden; pointer-events: none; }
</style>

<script>
(function () {
    var modal = document.getElementById('product-modal');
    var backdrop = document.getElementById('product-modal-backdrop');
    var closeBtn = document.getElementById('product-modal-close');
    var qtyInput = document.getElementById('product-modal-qty');
    var qtyMinus = document.getElementById('product-qty-minus');
    var qtyPlus = document.getElementById('product-qty-plus');
    var cartForm = document.getElementById('product-cart-form');
    var orderForm = document.getElementById('product-order-form');
    var currentMax = 1;

    if (!modal || !qtyInput) return;

    function syncQtyHidden() {
        var v = parseInt(qtyInput.value, 10) || 1;
        v = Math.max(1, Math.min(currentMax, v));
        qtyInput.value = String(v);
        var cartQty = document.getElementById('cart-qty-hidden');
        var orderQty = document.getElementById('order-qty-hidden');
        if (cartQty) cartQty.value = String(v);
        if (orderQty) orderQty.value = String(v);
    }

    function setQty(delta) {
        var v = (parseInt(qtyInput.value, 10) || 1) + delta;
        qtyInput.value = String(Math.max(1, Math.min(currentMax, v)));
        syncQtyHidden();
    }

    function openModal(btn) {
        var id = btn.getAttribute('data-id') || '';
        var name = btn.getAttribute('data-name') || '';
        var category = btn.getAttribute('data-category') || '';
        var price = btn.getAttribute('data-price') || '';
        var img = btn.getAttribute('data-img') || '';
        var stock = parseInt(btn.getAttribute('data-stock') || '1', 10);
        var stockLabel = btn.getAttribute('data-stock-label') || '';

        currentMax = Math.max(1, stock);
        document.getElementById('product-modal-title').textContent = name;
        document.getElementById('product-modal-category').textContent = category;
        document.getElementById('product-modal-price').textContent = price;
        document.getElementById('product-modal-stock').textContent = stockLabel;
        document.getElementById('cart-product-id').value = id;
        document.getElementById('order-product-id').value = id;

        var imgWrap = document.getElementById('product-modal-img-wrap');
        var imgEl = document.getElementById('product-modal-img');
        if (img && imgWrap && imgEl) {
            imgEl.src = img;
            imgWrap.classList.remove('hidden');
        } else if (imgWrap) {
            imgWrap.classList.add('hidden');
        }

        qtyInput.min = '1';
        qtyInput.max = String(currentMax);
        qtyInput.value = '1';
        syncQtyHidden();

        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('product-modal-open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('product-modal-open');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.product-open-btn').forEach(function (btn) {
        btn.addEventListener('click', function () { openModal(btn); });
    });

    if (backdrop) backdrop.addEventListener('click', closeModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (qtyMinus) qtyMinus.addEventListener('click', function () { setQty(-1); });
    if (qtyPlus) qtyPlus.addEventListener('click', function () { setQty(1); });
    qtyInput.addEventListener('input', syncQtyHidden);
    qtyInput.addEventListener('change', syncQtyHidden);

    if (cartForm) cartForm.addEventListener('submit', syncQtyHidden);
    if (orderForm) orderForm.addEventListener('submit', syncQtyHidden);

    var termsLink = document.getElementById('product-modal-terms-link');
    if (termsLink) {
        termsLink.addEventListener('click', function () {
            closeModal();
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });
})();
</script>
<script>
(function () {
    var btn = document.getElementById('policies-toggle');
    var panel = document.getElementById('policies-panel');
    if (!btn || !panel) return;
    btn.addEventListener('click', function () {
        var open = panel.classList.toggle('hidden') === false;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        var ch = btn.querySelector('.policies-chevron');
        if (ch) ch.classList.toggle('rotate-180', open);
    });
})();
</script>

<?php require INCLUDES_PATH . '/footer.php'; ?>
