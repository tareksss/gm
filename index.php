<?php
/**
 * الصفحة الرئيسية — بحث وموقع تجريبي
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$cu = current_user();
if ($cu && ($cu['role'] ?? '') === 'vendor') {
    vendor_post_login_redirect();
}
if ($cu && ($cu['role'] ?? '') === 'customer') {
    customer_post_login_redirect();
}

$pageTitle = 'اكتشف الأطعمة المجمدة بالقرب منك';
$activeNav = 'home';

$demoLocs = demo_locations();
$currentLocKey = $_SESSION['sim_location'] ?? 'all';
if (!isset($demoLocs[$currentLocKey])) {
    $currentLocKey = 'all';
}

// إحصائيات للزائر
$pdo = db();
$statStores = (int) $pdo->query('SELECT COUNT(*) FROM stores WHERE is_active = 1')->fetchColumn();
$statProducts = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

// متاجر مميزة (صفحات)
$homePerPage = 6;
$homePage = max(1, (int) ($_GET['page'] ?? 1));
$homePagination = paginate_params($statStores, $homePage, $homePerPage);
$featuredSt = $pdo->prepare(
    'SELECT s.*, (SELECT COUNT(*) FROM products p WHERE p.store_id = s.id) AS product_count
     FROM stores s WHERE s.is_active = 1 ORDER BY product_count DESC, s.id ASC LIMIT ? OFFSET ?'
);
$featuredSt->bindValue(1, $homePagination['perPage'], PDO::PARAM_INT);
$featuredSt->bindValue(2, $homePagination['offset'], PDO::PARAM_INT);
$featuredSt->execute();
$featured = $featuredSt->fetchAll();

require INCLUDES_PATH . '/header.php';

$flashOk = flash_get('ok');
$flashErr = flash_get('error');
?>

<?php if ($flashOk): ?>
    <div class="max-w-6xl mx-auto px-4 pt-4 animate-fade-up">
        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 px-4 py-3 text-sm font-medium"><?= e($flashOk) ?></div>
    </div>
<?php endif; ?>
<?php if ($flashErr): ?>
    <div class="max-w-6xl mx-auto px-4 pt-4 animate-fade-up">
        <div class="rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-900 text-red-800 dark:text-red-200 px-4 py-3 text-sm font-medium"><?= e($flashErr) ?></div>
    </div>
<?php endif; ?>

<section class="relative overflow-hidden saas-mesh">
    <div class="absolute top-10 left-10 w-72 h-72 bg-cyan-400/30 dark:bg-cyan-600/15 rounded-full blur-3xl saas-glow pointer-events-none"></div>
    <div class="absolute bottom-10 right-10 w-96 h-96 bg-ice-400/25 dark:bg-ice-600/10 rounded-full blur-3xl saas-glow pointer-events-none"></div>
    <div class="absolute top-1/3 left-1/2 -translate-x-1/2 w-[600px] h-[600px] bg-gradient-to-r from-ice-500/10 to-cyan-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="relative max-w-6xl mx-auto px-4 sm:px-6 pt-10 pb-8 sm:pt-16 sm:pb-12">
        <div class="max-w-3xl mx-auto text-center saas-animate-up">
            <h1 class="text-3xl sm:text-5xl md:text-6xl font-extrabold text-frost-900 dark:text-white leading-[1.15] mb-4">
                <?= e(site_name()) ?><br>
                <span class="saas-gradient-text">سوق المجمدات في مصر</span>
            </h1>
            <p class="text-slate-600 dark:text-slate-300 text-base sm:text-lg mb-8 max-w-2xl mx-auto leading-relaxed">
                ابحث عن منتجك — فنادق، مطاعم، لحوم، أسماك — واكتشف المتاجر القريبة منك.
            </p>
        </div>

        <div class="max-w-2xl mx-auto relative z-10 mb-8 saas-animate-up" style="animation-delay:0.08s">
            <label class="sr-only" for="live-search">بحث عن منتج أو فئة</label>
            <div class="flex flex-col sm:flex-row gap-2 sm:gap-3">
                <div class="relative flex-1 saas-search-glow rounded-2xl border-2 border-slate-200/80 dark:border-slate-600 bg-white dark:bg-slate-800 transition-all duration-300">
                    <span class="absolute right-4 top-1/2 -translate-y-1/2 text-ice-500 dark:text-ice-400 pointer-events-none" aria-hidden="true">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="search" id="live-search" autocomplete="off" enterkeyhint="search"
                        placeholder="ابحث: دجاج، سمك، توريدات فنادق، مطاعم سياحية…"
                        class="w-full bg-transparent dark:text-slate-100 py-4 sm:py-4 pr-14 pl-4 text-base outline-none placeholder:text-slate-400">
                    <div id="search-suggestions" class="hidden absolute top-full left-0 right-0 mt-1 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-600 shadow-xl z-30 max-h-56 overflow-y-auto"></div>
                </div>
                <button type="button" id="search-submit-btn" class="saas-btn-primary flex items-center justify-center gap-2 px-8 py-4 rounded-2xl text-white font-bold text-base shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    بحث
                </button>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-3 mt-4">
                <label class="inline-flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" id="nearby-only" class="rounded border-slate-300 dark:border-slate-600 dark:bg-slate-800 text-ice-600 focus:ring-ice-500" <?= user_simulated_location() ? '' : 'disabled' ?> title="<?= user_simulated_location() ? '' : 'اختر مدينة أولاً' ?>">
                    <span>المتاجر القريبة فقط (ضمن 50 كم)</span>
                </label>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 max-w-md mx-auto mb-10 saas-animate-up" style="animation-delay:0.12s">
            <div class="saas-stat rounded-2xl p-4 sm:p-5 text-center border border-white/60 dark:border-slate-700">
                <p class="text-2xl sm:text-3xl font-extrabold saas-gradient-text"><?= $statStores ?>+</p>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 font-medium">متجر</p>
            </div>
            <div class="saas-stat rounded-2xl p-4 sm:p-5 text-center border border-white/60 dark:border-slate-700">
                <p class="text-2xl sm:text-3xl font-extrabold saas-gradient-text"><?= $statProducts ?>+</p>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 font-medium">منتج</p>
            </div>
        </div>

        <form method="post" action="<?= e(u('actions/set-location')) ?>" class="max-w-lg mx-auto flex flex-wrap items-end justify-center gap-3 mb-12">
            <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="redirect" value="<?= e(u('')) ?>">
            <div class="flex-1 min-w-[200px]">
                <label for="location" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">مدينتك (للبحث بالقرب)</label>
                <select name="location" id="location" class="w-full rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 dark:text-slate-100 px-3 py-2.5 text-sm focus:border-ice-500 focus:ring-2 focus:ring-ice-500/20 outline-none">
                    <?php foreach ($demoLocs as $key => $d): ?>
                        <option value="<?= e($key) ?>" <?= $currentLocKey === $key ? 'selected' : '' ?>><?= e($d['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 dark:bg-slate-700 text-white text-sm font-semibold hover:bg-slate-700 dark:hover:bg-slate-600 transition">تحديث</button>
        </form>

        <div id="search-results" class="max-w-6xl mx-auto hidden">
            <h2 class="text-lg font-bold text-frost-900 dark:text-white mb-4 flex items-center gap-2">
                <span class="w-1 h-6 rounded-full bg-ice-500"></span>
                نتائج البحث
            </h2>
            <div id="search-results-inner" class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4"></div>
        </div>

        <div class="mt-8" id="categories">
            <h2 class="text-lg font-bold text-frost-900 dark:text-white mb-4 flex items-center gap-2 max-w-6xl mx-auto">
                <span class="w-1 h-6 rounded-full bg-cyan-500"></span>
                الفئات
            </h2>
            <div class="flex flex-wrap justify-center gap-2 max-w-6xl mx-auto">
                <?php foreach (product_categories() as $en => $ar): ?>
                    <button type="button" class="category-chip px-4 py-2 rounded-full saas-glass text-sm font-semibold text-slate-700 dark:text-slate-200 hover:scale-105 transition shadow-sm" data-cat="<?= e($en) ?>"><?= e($ar) ?></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<section class="max-w-6xl mx-auto px-4 sm:px-6 py-8" aria-label="بانرات ترويجية">
    <div class="flex gap-4 overflow-x-auto snap-x snap-mandatory pb-2 -mx-1 px-1 scroll-smooth" style="-webkit-overflow-scrolling:touch">
        <?php
        $banners = [
            ['src' => 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=480&q=65&auto=format&fit=crop', 'title' => 'لحوم ودواجن مجمدة', 'sub' => 'توصيل من متاجر موثوقة'],
            ['src' => 'https://images.unsplash.com/photo-1544943910-4c1dc44aab44?w=480&q=65&auto=format&fit=crop', 'title' => 'أسماك طازجة مجمدة', 'sub' => 'تشكيلة واسعة'],
            ['src' => 'https://images.unsplash.com/photo-1547592166-23ac45744acd?w=480&q=65&auto=format&fit=crop', 'title' => 'وجبات وأكلات بيت', 'sub' => 'جاهزة للتسخين'],
        ];
        foreach ($banners as $b):
            ?>
            <div class="snap-center shrink-0 w-[min(100%,320px)] sm:w-80 rounded-2xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-card relative min-h-[140px]">
                <img src="<?= e($b['src']) ?>" alt="" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/25 to-transparent"></div>
                <div class="relative p-5 pt-16 text-white">
                    <p class="font-bold text-lg"><?= e($b['title']) ?></p>
                    <p class="text-sm text-white/90 mt-1"><?= e($b['sub']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="max-w-6xl mx-auto px-4 sm:px-6 py-16 sm:py-20">
    <div class="text-center mb-10">
        <p class="text-ice-600 dark:text-ice-400 font-bold text-sm mb-2">الأكثر طلباً</p>
        <h2 class="text-2xl sm:text-4xl font-extrabold text-frost-900 dark:text-white">متاجر مميزة</h2>
    </div>
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6">
        <?php foreach ($featured as $s):
            $cover = store_cover_url($s['cover_image'] ?? null, 'card');
            ?>
            <a href="<?= e(store_public_url($s['slug'])) ?>" class="saas-card saas-glass group block rounded-2xl sm:rounded-3xl overflow-hidden">
                <div class="h-28 sm:h-40 bg-gradient-to-br from-ice-400/40 to-cyan-500/30 relative overflow-hidden">
                    <?php if ($cover): ?>
                        <img src="<?= e($cover) ?>" alt="" loading="lazy" decoding="async" width="400" height="160" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition duration-700">
                    <?php endif; ?>
                    <div class="absolute top-2 right-2 sm:top-3 sm:right-3 px-1.5 py-0.5 sm:px-2.5 sm:py-1 rounded-md sm:rounded-lg bg-white/90 dark:bg-slate-900/90 text-[10px] sm:text-xs font-bold text-ice-600"><?= (int) $s['product_count'] ?> منتج</div>
                </div>
                <div class="p-3 sm:p-6">
                    <h3 class="font-bold text-sm sm:text-lg text-frost-900 dark:text-white group-hover:text-ice-600 dark:group-hover:text-ice-400 transition line-clamp-2"><?= e($s['name']) ?></h3>
                    <?php if (!empty($s['governorate'])): ?>
                        <p class="text-[10px] sm:text-xs font-bold text-ice-600 mt-1 sm:mt-2 inline-flex items-center gap-1 line-clamp-1">📍 <?= e(governorate_label((string) $s['governorate'])) ?></p>
                    <?php endif; ?>
                    <p class="hidden sm:block text-sm text-slate-500 dark:text-slate-400 mt-2 line-clamp-2"><?= e((string) $s['description']) ?></p>
                    <span class="inline-flex mt-2 sm:mt-4 text-[10px] sm:text-xs font-bold text-white saas-btn-primary px-2.5 py-1.5 sm:px-4 sm:py-2 rounded-lg sm:rounded-xl">زيارة ←</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
    require_once INCLUDES_PATH . '/pagination.php';
    render_pagination($homePagination['page'], $homePagination['totalPages'], u(''));
    ?>
    <p class="text-center mt-8">
        <a href="<?= e(u('browse')) ?>" class="saas-btn-primary inline-flex items-center gap-2 px-8 py-3.5 rounded-2xl text-white font-bold text-sm">عرض كل <?= $statStores ?> متجر</a>
    </p>
</section>

<script>
(function () {
    const input = document.getElementById('live-search');
    const searchBtn = document.getElementById('search-submit-btn');
    const sug = document.getElementById('search-suggestions');
    const results = document.getElementById('search-results');
    const inner = document.getElementById('search-results-inner');
    const nearby = document.getElementById('nearby-only');
    const base = <?= json_encode(rtrim(BASE_URL, '/'), JSON_UNESCAPED_UNICODE) ?>;
    const searchApi = <?= json_encode(u('api/search'), JSON_UNESCAPED_UNICODE) ?>;
    const storePage = <?= json_encode(u('store'), JSON_UNESCAPED_UNICODE) ?>;
    let t;

    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    function renderStores(list) {
        if (!list.length) {
            inner.innerHTML = '<p class="col-span-full text-center text-slate-500 dark:text-slate-400 py-8">لا توجد متاجر لهذا البحث.</p>';
            return;
        }
        inner.innerHTML = list.map(function (s) {
            const dist = s.distance_km != null ? '<span class="text-xs text-ice-600 font-medium">' + esc(String(s.distance_km)) + ' كم</span>' : '';
            const avail = s.available_count > 0
                ? '<span class="text-xs text-emerald-600">' + s.available_count + ' متوفر</span>'
                : '<span class="text-xs text-amber-600">غير متوفر حالياً</span>';
            var coverUrl = s.cover_image_url || (s.cover_image ? (base + '/uploads/covers/' + encodeURIComponent(s.cover_image)) : '');
            const cover = coverUrl
                ? '<img src="' + esc(coverUrl) + '" alt="" loading="lazy" decoding="async" width="400" height="112" class="absolute inset-0 w-full h-full object-cover">'
                : '';
            return '<a href="' + esc(storePage + '?slug=' + encodeURIComponent(s.slug)) + '" class="block rounded-xl sm:rounded-2xl bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-700 shadow-card hover:shadow-lg transition overflow-hidden">' +
                '<div class="h-20 sm:h-28 bg-gradient-to-br from-ice-100 to-cyan-50 dark:from-slate-800 dark:to-slate-800 relative">' + cover + '</div>' +
                '<div class="p-2.5 sm:p-4">' +
                '<div class="flex justify-between items-start gap-1">' +
                '<h3 class="font-bold text-xs sm:text-base text-frost-900 dark:text-white line-clamp-2">' + esc(s.name) + '</h3>' + dist +
                '</div>' +
                (s.governorate_label ? '<p class="text-[10px] sm:text-xs font-semibold text-ice-600 dark:text-ice-400 mt-1 line-clamp-1">' + esc(s.governorate_label) + '</p>' : '') +
                '<p class="hidden sm:block text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-1">' + esc(s.address || '') + '</p>' +
                '<p class="mt-1.5 sm:mt-2">' + avail + '</p>' +
                '</div></a>';
        }).join('');
    }

    function fetchSearch(q, category) {
        const params = new URLSearchParams();
        if (q && q.length >= 2) params.set('q', q);
        if (category) params.set('category', category);
        if (nearby && nearby.checked) params.set('nearby', '1');
        if (!params.has('q') && !params.has('category')) {
            results.classList.add('hidden');
            return;
        }
        fetch(searchApi + '?' + params.toString())
            .then(function (r) { return r.json(); })
            .then(function (data) {
                const suggList = data.suggestions || [];
                if ((q.length >= 2 || category) && suggList.length) {
                    sug.classList.remove('hidden');
                    sug.innerHTML = suggList.map(function (x) {
                        return '<button type="button" class="w-full text-right px-4 py-2.5 text-sm hover:bg-ice-50 dark:hover:bg-slate-700 border-b border-slate-50 dark:border-slate-600 last:border-0 suggestion-item dark:text-slate-200">' + esc(x.text) + '</button>';
                    }).join('');
                    sug.querySelectorAll('.suggestion-item').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            input.value = btn.textContent.trim();
                            sug.classList.add('hidden');
                            fetchSearch(input.value.trim(), null);
                        });
                    });
                } else {
                    sug.classList.add('hidden');
                    sug.innerHTML = '';
                }

                const stores = data.stores || [];
                if ((q && q.length >= 2) || category) {
                    results.classList.remove('hidden');
                    renderStores(stores);
                } else {
                    results.classList.add('hidden');
                }
            })
            .catch(function () {
                sug.classList.add('hidden');
                if ((q && q.length >= 2) || category) {
                    results.classList.remove('hidden');
                    inner.innerHTML = '<p class="col-span-full text-center text-red-600 dark:text-red-400 py-8 text-sm">تعذر الاتصال بالخادم. تحقق من الشبكة وحاول مرة أخرى.</p>';
                }
            });
    }

    input.addEventListener('input', function () {
        clearTimeout(t);
        const q = input.value.trim();
        t = setTimeout(function () { fetchSearch(q, null); }, 220);
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            sug.classList.add('hidden');
            fetchSearch(input.value.trim(), null);
        }
    });
    if (searchBtn) {
        searchBtn.addEventListener('click', function () {
            sug.classList.add('hidden');
            fetchSearch(input.value.trim(), null);
            input.focus();
        });
    }
    input.addEventListener('focus', function () {
        if (input.value.trim().length >= 2) fetchSearch(input.value.trim(), null);
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('#live-search') && !e.target.closest('#search-suggestions')) sug.classList.add('hidden');
    });
    if (nearby) nearby.addEventListener('change', function () {
        const q = input.value.trim();
        if (q.length >= 2) fetchSearch(q, null);
    });

    document.querySelectorAll('.category-chip').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cat = btn.getAttribute('data-cat') || '';
            fetchSearch('', cat);
            input.value = '';
            input.focus();
        });
    });
})();
</script>

<?php require INCLUDES_PATH . '/footer.php'; ?>
