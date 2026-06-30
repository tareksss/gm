<?php
/**
 * قائمة كل المتاجر
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';

$pageTitle = 'تصفح المتاجر';
$activeNav = 'browse';

$userLoc = user_simulated_location();
$pdo = db();
$govFilter = trim((string) ($_GET['gov'] ?? ''));
$govs = egypt_governorates();
$sql = 'SELECT s.*, (SELECT COUNT(*) FROM products p WHERE p.store_id = s.id) AS product_count FROM stores s';
$params = [];
$where = ['s.is_active = 1'];
if ($govFilter !== '' && isset($govs[$govFilter])) {
    $where[] = 's.governorate = ?';
    $params[] = $govFilter;
}
$sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY s.name';
$stBrowse = $pdo->prepare($sql);
$stBrowse->execute($params);
$rows = $stBrowse->fetchAll();

$stores = [];
foreach ($rows as $r) {
    $dist = null;
    if ($userLoc && $r['latitude'] !== null && $r['longitude'] !== null) {
        $dist = distance_km($userLoc['lat'], $userLoc['lng'], (float) $r['latitude'], (float) $r['longitude']);
    }
    $r['distance_km'] = $dist;
    $stores[] = $r;
}

if ($userLoc) {
    usort($stores, static function ($a, $b) {
        $da = $a['distance_km'];
        $db = $b['distance_km'];
        if ($da !== null && $db !== null) {
            return $da <=> $db;
        }
        if ($da !== null) {
            return -1;
        }
        if ($db !== null) {
            return 1;
        }
        return strcmp($a['name'], $b['name']);
    });
}

$browsePerPage = 12;
$browsePage = max(1, (int) ($_GET['page'] ?? 1));
$browsePagination = paginate_params(count($stores), $browsePage, $browsePerPage);
$stores = array_slice($stores, $browsePagination['offset'], $browsePagination['perPage']);

$govFilterLabel = ($govFilter !== '' && isset($govs[$govFilter])) ? $govs[$govFilter] : 'كل المحافظات';

require INCLUDES_PATH . '/header.php';
?>

<section class="saas-mesh border-b border-ice-100/80 dark:border-slate-800">
    <div class="max-w-6xl mx-auto px-3 sm:px-6 py-3 sm:py-14">
        <div class="flex items-center justify-between gap-2 mb-2 sm:mb-2">
            <h1 class="text-lg sm:text-4xl font-extrabold text-frost-900 dark:text-white truncate min-w-0">جميع المتاجر</h1>
            <div class="flex items-center gap-1.5 shrink-0">
                <?php if ($userLoc): ?>
                    <span class="sm:hidden text-[10px] font-semibold text-ice-600 dark:text-ice-400 whitespace-nowrap">📍 <?= e($userLoc['label']) ?></span>
                <?php endif; ?>
                <button type="button" id="browse-search-toggle" aria-label="بحث عن متجر" aria-expanded="false" aria-controls="browse-search-panel"
                    class="w-9 h-9 sm:w-10 sm:h-10 flex items-center justify-center rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-ice-600 dark:text-ice-400 shadow-sm active:scale-95 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </button>
            </div>
        </div>

        <div id="browse-search-panel" class="hidden mb-3" role="search">
            <div class="flex items-center gap-2">
                <div class="relative flex-1 min-w-0">
                    <span class="absolute right-3 top-1/2 -translate-y-1/2 text-ice-500 dark:text-ice-400 pointer-events-none" aria-hidden="true">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="search" id="browse-search-input" autocomplete="off" enterkeyhint="search"
                        placeholder="ابحث عن متجر… (حرف أو أكثر)"
                        class="w-full rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 dark:text-slate-100 py-2.5 pr-10 pl-3 text-sm outline-none focus:border-ice-500 focus:ring-2 focus:ring-ice-500/20">
                </div>
                <button type="button" id="browse-search-close" class="shrink-0 w-9 h-9 flex items-center justify-center rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-lg" aria-label="إغلاق البحث">×</button>
            </div>
        </div>
        <p class="hidden sm:block text-slate-600 dark:text-slate-300 mb-6 max-w-xl text-sm">
        <?php if ($userLoc): ?>
            مرتبة حسب القرب من <?= e($userLoc['label']) ?>.
        <?php else: ?>
            اختر مدينتك من <a href="<?= e(u('')) ?>" class="text-ice-600 dark:text-ice-400 font-semibold hover:underline">الصفحة الرئيسية</a> لعرض المسافات التقريبية.
        <?php endif; ?>
        </p>
    <form method="get" id="browse-gov-form" class="mb-3 sm:mb-10 flex items-center gap-2 sm:flex-wrap sm:items-end sm:gap-3">
        <button type="button" id="gov-mobile-trigger" aria-haspopup="dialog" aria-expanded="false" aria-controls="gov-sheet"
            class="sm:hidden flex-1 min-w-0 flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-frost-900 dark:text-slate-100 text-xs font-semibold shadow-sm active:scale-[0.98] transition">
            <span class="flex items-center gap-2 min-w-0">
                <svg class="w-4 h-4 shrink-0 text-ice-600 dark:text-ice-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                <span id="gov-mobile-label" class="truncate"><?= e($govFilterLabel) ?></span>
            </span>
            <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div class="hidden sm:block sm:flex-none">
            <label for="gov" class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1">تصفية حسب المحافظة</label>
            <select name="gov" id="gov" data-skip-mobile-select
                class="rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 dark:text-slate-100 px-3 py-2.5 text-sm min-w-[200px]">
                <option value="">كل المحافظات</option>
                <?php foreach ($govs as $k => $lab): ?>
                    <option value="<?= e($k) ?>" <?= $govFilter === $k ? 'selected' : '' ?>><?= e($lab) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="hidden sm:inline-flex px-4 py-2.5 rounded-xl bg-slate-800 dark:bg-slate-700 text-white text-sm font-semibold hover:bg-slate-700 dark:hover:bg-slate-600">تطبيق</button>
        <?php if ($govFilter !== ''): ?>
            <a href="<?= e(u('browse')) ?>" class="shrink-0 inline-flex items-center justify-center w-8 h-8 sm:w-auto sm:h-auto sm:px-0 sm:py-2.5 rounded-lg sm:rounded-none bg-slate-100 dark:bg-slate-800 sm:bg-transparent text-slate-500 dark:text-slate-400 sm:text-sm sm:text-ice-600 dark:sm:text-ice-400 hover:text-red-600 dark:hover:text-red-400 sm:hover:underline" title="إلغاء التصفية" aria-label="إلغاء التصفية">
                <span class="sm:hidden text-base leading-none" aria-hidden="true">×</span>
                <span class="hidden sm:inline">إلغاء التصفية</span>
            </a>
        <?php endif; ?>
    </form>

    <div id="browse-search-results" class="hidden mb-4">
        <p id="browse-search-status" class="text-xs text-slate-500 dark:text-slate-400 mb-3 px-1"></p>
        <div id="browse-search-grid" class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6"></div>
    </div>

    <div id="browse-default-content">
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6" id="browse-stores-grid">
        <?php foreach ($stores as $s):
            $cover = store_cover_url($s['cover_image'] ?? null, 'card');
            ?>
            <a href="<?= e(store_public_url($s['slug'])) ?>" class="saas-card saas-glass group block rounded-2xl sm:rounded-3xl overflow-hidden">
                <div class="h-24 sm:h-36 bg-gradient-to-br from-ice-400/30 to-cyan-500/20 dark:from-slate-800 dark:to-slate-800 relative overflow-hidden">
                    <?php if ($cover): ?>
                        <img src="<?= e($cover) ?>" alt="" loading="lazy" decoding="async" width="400" height="144" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500">
                    <?php endif; ?>
                </div>
                <div class="p-2.5 sm:p-5">
                    <div class="flex justify-between items-start gap-1 sm:gap-2">
                        <h2 class="font-bold text-sm sm:text-lg text-frost-900 dark:text-white group-hover:text-ice-600 dark:group-hover:text-ice-400 transition line-clamp-2"><?= e($s['name']) ?></h2>
                        <?php if ($s['distance_km'] !== null): ?>
                            <span class="text-[10px] sm:text-xs font-bold text-ice-600 shrink-0"><?= e((string) $s['distance_km']) ?> كم</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($s['governorate'])): ?>
                        <p class="text-[10px] sm:text-xs font-semibold text-ice-600 mt-1 sm:mt-2 line-clamp-1"><?= e(governorate_label((string) $s['governorate'])) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($s['address'])): ?>
                        <p class="hidden sm:block text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2"><?= e((string) $s['address']) ?></p>
                    <?php endif; ?>
                    <p class="hidden sm:block text-sm text-slate-500 dark:text-slate-400 mt-2 line-clamp-2"><?= e((string) $s['description']) ?></p>
                    <p class="text-[10px] sm:text-xs text-slate-400 dark:text-slate-500 mt-2 sm:mt-3"><?= (int) $s['product_count'] ?> منتج</p>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
    <?php
    require_once INCLUDES_PATH . '/pagination.php';
    $browseQuery = $govFilter !== '' ? ['gov' => $govFilter] : [];
    render_pagination($browsePagination['page'], $browsePagination['totalPages'], u('browse'), $browseQuery);
    ?>
    </div>
    </div>
</section>

<div id="gov-sheet" class="sm:hidden fixed inset-0 z-[60] hidden" role="dialog" aria-modal="true" aria-labelledby="gov-sheet-title" aria-hidden="true">
    <button type="button" id="gov-sheet-backdrop" class="absolute inset-0 bg-black/45 backdrop-blur-[1px]" aria-label="إغلاق"></button>
    <div class="absolute bottom-0 inset-x-0 max-h-[82vh] flex flex-col rounded-t-2xl bg-white dark:bg-slate-900 shadow-2xl border-t border-slate-200 dark:border-slate-700 animate-[slideUp_0.25s_ease-out]">
        <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-slate-100 dark:border-slate-800 shrink-0">
            <h2 id="gov-sheet-title" class="font-bold text-base text-frost-900 dark:text-white">اختر المحافظة</h2>
            <button type="button" id="gov-sheet-close" class="w-9 h-9 flex items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xl leading-none" aria-label="إغلاق">×</button>
        </div>
        <div class="px-4 py-3 shrink-0">
            <label for="gov-sheet-search" class="sr-only">بحث عن محافظة</label>
            <input type="search" id="gov-sheet-search" placeholder="ابحث عن محافظة…" autocomplete="off"
                class="w-full rounded-xl border border-slate-200 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 dark:text-slate-100 px-4 py-3 text-sm outline-none focus:border-ice-500 focus:ring-2 focus:ring-ice-500/20">
        </div>
        <ul id="gov-sheet-list" class="overflow-y-auto overscroll-contain px-3 pb-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] flex-1 min-h-0">
            <li class="gov-sheet-item" data-label="كل المحافظات">
                <button type="button" data-gov="" class="gov-sheet-option w-full text-right px-4 py-3.5 rounded-xl text-sm font-semibold transition <?= $govFilter === '' ? 'bg-ice-50 dark:bg-ice-950/40 text-ice-700 dark:text-ice-300 ring-1 ring-ice-200 dark:ring-ice-800' : 'text-frost-900 dark:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800' ?>">
                    كل المحافظات
                </button>
            </li>
            <?php foreach ($govs as $k => $lab): ?>
                <li class="gov-sheet-item" data-label="<?= e(mb_strtolower($lab)) ?>">
                    <button type="button" data-gov="<?= e($k) ?>" class="gov-sheet-option w-full text-right px-4 py-3.5 rounded-xl text-sm font-semibold transition <?= $govFilter === $k ? 'bg-ice-50 dark:bg-ice-950/40 text-ice-700 dark:text-ice-300 ring-1 ring-ice-200 dark:ring-ice-800' : 'text-frost-900 dark:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800' ?>">
                        <?= e($lab) ?>
                    </button>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<style>
@keyframes slideUp { from { transform: translateY(100%); } to { transform: translateY(0); } }
</style>
<script>
(function () {
    var browseBase = <?= json_encode(u('browse'), JSON_UNESCAPED_UNICODE) ?>;
    var storeSearchApi = <?= json_encode(u('api/store-search'), JSON_UNESCAPED_UNICODE) ?>;
    var storePage = <?= json_encode(u('store'), JSON_UNESCAPED_UNICODE) ?>;
    var currentGov = <?= json_encode($govFilter, JSON_UNESCAPED_UNICODE) ?>;

    var searchToggle = document.getElementById('browse-search-toggle');
    var searchPanel = document.getElementById('browse-search-panel');
    var searchInput = document.getElementById('browse-search-input');
    var searchClose = document.getElementById('browse-search-close');
    var searchResults = document.getElementById('browse-search-results');
    var searchGrid = document.getElementById('browse-search-grid');
    var searchStatus = document.getElementById('browse-search-status');
    var defaultContent = document.getElementById('browse-default-content');
    var searchTimer;

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    function openSearch() {
        if (!searchPanel) return;
        searchPanel.classList.remove('hidden');
        if (searchToggle) searchToggle.setAttribute('aria-expanded', 'true');
        setTimeout(function () { if (searchInput) searchInput.focus(); }, 80);
    }

    function closeSearch() {
        if (!searchPanel) return;
        searchPanel.classList.add('hidden');
        if (searchToggle) searchToggle.setAttribute('aria-expanded', 'false');
        if (searchInput) searchInput.value = '';
        clearSearchResults();
    }

    function clearSearchResults() {
        if (searchResults) searchResults.classList.add('hidden');
        if (searchGrid) searchGrid.innerHTML = '';
        if (searchStatus) searchStatus.textContent = '';
        if (defaultContent) defaultContent.classList.remove('hidden');
    }

    function renderStoreCards(stores) {
        if (!searchGrid || !searchResults) return;
        if (!stores.length) {
            searchGrid.innerHTML = '<p class="col-span-full text-center text-slate-500 dark:text-slate-400 py-10 text-sm">لا توجد متاجر بهذا الاسم.</p>';
            return;
        }
        searchGrid.innerHTML = stores.map(function (s) {
            var cover = s.cover_image_url
                ? '<img src="' + esc(s.cover_image_url) + '" alt="" loading="lazy" decoding="async" width="400" height="96" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500">'
                : '';
            var dist = s.distance_km != null
                ? '<span class="text-[10px] sm:text-xs font-bold text-ice-600 shrink-0">' + esc(String(s.distance_km)) + ' كم</span>'
                : '';
            var gov = s.governorate_label
                ? '<p class="text-[10px] sm:text-xs font-semibold text-ice-600 mt-1 line-clamp-1">' + esc(s.governorate_label) + '</p>'
                : '';
            return '<a href="' + esc(storePage + '?slug=' + encodeURIComponent(s.slug)) + '" class="saas-card saas-glass group block rounded-2xl sm:rounded-3xl overflow-hidden">'
                + '<div class="h-24 sm:h-36 bg-gradient-to-br from-ice-400/30 to-cyan-500/20 dark:from-slate-800 dark:to-slate-800 relative overflow-hidden">' + cover + '</div>'
                + '<div class="p-2.5 sm:p-5">'
                + '<div class="flex justify-between items-start gap-1"><h2 class="font-bold text-sm sm:text-lg text-frost-900 dark:text-white line-clamp-2">' + esc(s.name) + '</h2>' + dist + '</div>'
                + gov
                + '<p class="text-[10px] sm:text-xs text-slate-400 dark:text-slate-500 mt-2">' + (s.product_count || 0) + ' منتج</p>'
                + '</div></a>';
        }).join('');
    }

    function runSearch(q) {
        q = (q || '').trim();
        if (q.length < 1) {
            clearSearchResults();
            return;
        }
        if (defaultContent) defaultContent.classList.add('hidden');
        if (searchResults) searchResults.classList.remove('hidden');
        if (searchStatus) searchStatus.textContent = 'جاري البحث…';

        var params = new URLSearchParams({ q: q });
        if (currentGov) params.set('gov', currentGov);

        fetch(storeSearchApi + '?' + params.toString())
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var stores = data.stores || [];
                if (searchStatus) {
                    searchStatus.textContent = stores.length
                        ? 'نتائج البحث: ' + stores.length + ' متجر'
                        : 'لا توجد نتائج';
                }
                renderStoreCards(stores);
            })
            .catch(function () {
                if (searchStatus) searchStatus.textContent = 'تعذر البحث. حاول مرة أخرى.';
                if (searchGrid) searchGrid.innerHTML = '';
            });
    }

    if (searchToggle) searchToggle.addEventListener('click', function () {
        if (searchPanel && searchPanel.classList.contains('hidden')) openSearch();
        else closeSearch();
    });
    if (searchClose) searchClose.addEventListener('click', closeSearch);
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            var q = searchInput.value;
            searchTimer = setTimeout(function () { runSearch(q); }, 220);
        });
        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeSearch();
        });
    }

    var govTrigger = document.getElementById('gov-mobile-trigger');
    var sheet = document.getElementById('gov-sheet');
    var backdrop = document.getElementById('gov-sheet-backdrop');
    var closeBtn = document.getElementById('gov-sheet-close');
    var search = document.getElementById('gov-sheet-search');
    var items = document.querySelectorAll('.gov-sheet-item');
    if (!govTrigger || !sheet) return;

    function openSheet() {
        sheet.classList.remove('hidden');
        sheet.setAttribute('aria-hidden', 'false');
        govTrigger.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        if (search) {
            search.value = '';
            filterGov('');
            setTimeout(function () { search.focus(); }, 120);
        }
    }

    function closeSheet() {
        sheet.classList.add('hidden');
        sheet.setAttribute('aria-hidden', 'true');
        govTrigger.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    function goToGov(gov) {
        var url = browseBase;
        if (gov) {
            url += (url.indexOf('?') >= 0 ? '&' : '?') + 'gov=' + encodeURIComponent(gov);
        }
        window.location.href = url;
    }

    function filterGov(q) {
        var needle = (q || '').trim().toLowerCase();
        items.forEach(function (li) {
            var label = li.getAttribute('data-label') || '';
            var show = !needle || label.indexOf(needle) !== -1 || (needle === 'كل' && label.indexOf('كل') === 0);
            li.classList.toggle('hidden', !show);
        });
    }

    govTrigger.addEventListener('click', openSheet);
    if (backdrop) backdrop.addEventListener('click', closeSheet);
    if (closeBtn) closeBtn.addEventListener('click', closeSheet);
    if (search) search.addEventListener('input', function () { filterGov(search.value); });

    document.querySelectorAll('.gov-sheet-option').forEach(function (btn) {
        btn.addEventListener('click', function () {
            goToGov(btn.getAttribute('data-gov') || '');
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !sheet.classList.contains('hidden')) closeSheet();
    });
})();
</script>

<?php require INCLUDES_PATH . '/footer.php'; ?>
