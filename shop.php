<?php require 'lib.php';
/* Shop listing.
   - Normal request  : full page (works without JavaScript).
   - ?ajax=1 request : JSON {ok,n,title,count,html} used by the live filters / search in assets/app.js. */
$isJson = isset($_GET['ajax']);
$flags = ['trending' => 'Trending', 'new_arrival' => 'New Arrivals', 'hot_deal' => 'Hot Deals'];
$sorts = ['new' => 'Newest', 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'name' => 'Name A-Z'];

/* ---- read + sanitise the filters ---- */
$s = trim(preg_replace('/\s+/u', ' ', (string)($_GET['q'] ?? '')));
$s = mb_substr($s, 0, 80);
$catSlug = trim((string)($_GET['cat'] ?? ''));
$fl = (string)($_GET['flag'] ?? '');
if (!isset($flags[$fl])) $fl = '';
$min = max(0, (float)($_GET['min'] ?? 0));
$max = max(0, (float)($_GET['max'] ?? 0));
if ($min > 0 && $max > 0 && $min > $max) { $t = $min; $min = $max; $max = $t; }
$stock = !empty($_GET['stock']);
$sort = (string)($_GET['sort'] ?? 'new');
if (!isset($sorts[$sort])) $sort = 'new';

$w = ['p.active=1']; $a = [];
if ($s !== '') {
  $terms = array_slice(array_values(array_unique(preg_split('/\s+/u', mb_strtolower($s), -1, PREG_SPLIT_NO_EMPTY))), 0, 5);
  foreach ($terms as $t) {
    $l = '%' . addcslashes($t, '\\%_') . '%';
    $w[] = '(p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)';
    array_push($a, $l, $l, $l);
  }
}
$cat = null;
if ($catSlug !== '') {
  $cat = q("SELECT * FROM categories WHERE slug=?", [$catSlug])->fetch();
  if ($cat) { $w[] = 'p.category_id=?'; $a[] = $cat['id']; }
}
if ($fl !== '') $w[] = "p.$fl=1";
$ep = 'IF(p.sale_price>0 AND p.sale_price<p.price,p.sale_price,p.price)';
if ($min > 0) { $w[] = "$ep>=?"; $a[] = $min; }
if ($max > 0) { $w[] = "$ep<=?"; $a[] = $max; }
if ($stock) $w[] = 'p.stock>0';
$order = ['new' => 'p.id DESC', 'low' => 'ep ASC', 'high' => 'ep DESC', 'name' => 'p.name'][$sort];
$W = implode(' AND ', $w);

$per = 12;
$n = (int)q("SELECT COUNT(*) FROM products p WHERE $W", $a)->fetchColumn();
$pages = max(1, (int)ceil($n / $per));
$pg = min($pages, max(1, (int)($_GET['page'] ?? 1)));
$r = q("SELECT p.*,$ep ep FROM products p WHERE $W ORDER BY $order LIMIT $per OFFSET " . (($pg - 1) * $per), $a)->fetchAll();

$title = $cat ? $cat['name'] : ($flags[$fl] ?? ($s !== '' ? "Search: $s" : 'Shop'));
$countTxt = $n . ' product' . ($n == 1 ? '' : 's');

/* query string that reproduces the current filters (empty values dropped) */
$qs = array_filter(['q' => $s, 'cat' => $cat ? $cat['slug'] : '', 'flag' => $fl, 'min' => $min > 0 ? $min : '', 'max' => $max > 0 ? $max : '', 'stock' => $stock ? 1 : '', 'sort' => $sort !== 'new' ? $sort : ''], function ($v) { return $v !== '' && $v !== null; });
$filtered = (bool)array_diff_key($qs, ['sort' => 1]);

/* ---- results block (grid or empty state, plus pager) ---- */
function shopResults($r, $n, $pages, $pg, $qs, $filtered) {
  ob_start();
  if (!$r) {
    echo '<div class="empty shr-empty"><div class="cd-ei">' . ic('search') . '</div><h2>No products found</h2><p>' . ($filtered ? 'Nothing matches your search or filters. Try a different word, or clear the filters to see everything.' : 'There are no products to show yet. Please check back soon.') . '</p>' . ($filtered ? '<a class="btn" href="/shop.php" data-shop-reset>Clear all filters</a>' : '') . '</div>';
  } else {
    echo '<div class="grid shr-grid">';
    foreach ($r as $p) card($p);
    echo '</div>';
    if ($pages > 1) {
      echo '<nav class="pg" aria-label="Pages">';
      $href = function ($i) use ($qs) { return '/shop.php?' . h(http_build_query(array_merge($qs, ['page' => $i]))); };
      if ($pg > 1) echo '<a class="pn" data-pg="' . ($pg - 1) . '" href="' . $href($pg - 1) . '" rel="prev" aria-label="Previous page">' . ic('left') . '</a>';
      for ($i = 1; $i <= $pages; $i++) {
        if ($pages > 7 && $i != 1 && $i != $pages && abs($i - $pg) > 1) { if (abs($i - $pg) == 2) echo '<span class="gap">&hellip;</span>'; continue; }
        echo '<a class="' . ($i == $pg ? 'on' : '') . '" data-pg="' . $i . '" href="' . $href($i) . '"' . ($i == $pg ? ' aria-current="page"' : '') . '>' . $i . '</a>';
      }
      if ($pg < $pages) echo '<a class="pn" data-pg="' . ($pg + 1) . '" href="' . $href($pg + 1) . '" rel="next" aria-label="Next page">' . ic('right') . '</a>';
      echo '</nav>';
    }
  }
  return ob_get_clean();
}
$html = shopResults($r, $n, $pages, $pg, $qs, $filtered);

if ($isJson) {
  session_write_close();
  jout(['ok' => true, 'n' => $n, 'page' => $pg, 'title' => $title, 'count' => $countTxt, 'html' => $html, 'qs' => http_build_query($qs)]);
}

$cats = q("SELECT c.*,(SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.active=1) n FROM categories c ORDER BY c.name")->fetchAll();
$panelCount = ($fl !== '' ? 1 : 0) + (($min > 0 || $max > 0) ? 1 : 0) + ($stock ? 1 : 0);
top($title . ' | Urban Source Suppliers');
?>
<section class="wrap sec shp">
<div class="pgh"><span class="eb">Our collection</span><h1 id="shT"><?= h($title) ?></h1><p class="cnt" id="shC" role="status" aria-live="polite"><?= $countTxt ?></p></div>

<form class="shf" id="shf" action="/shop.php" method="get" role="search" aria-label="Filter products" novalidate>
  <div class="shf-bar">
    <div class="shf-s">
      <?= ic('search') ?>
      <input type="text" name="q" value="<?= h($s) ?>" placeholder="Search products, brands, models" aria-label="Search products" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search" role="combobox" aria-expanded="false" aria-controls="shAc" aria-autocomplete="list" maxlength="80">
      <i class="shf-sp" aria-hidden="true"></i>
      <button type="button" class="shf-x" aria-label="Clear search"><?= ic('x') ?></button>
      <div class="shf-ac" id="shAc" role="listbox" aria-label="Suggestions" hidden></div>
    </div>
    <label class="shf-sort"><span>Sort</span>
      <select name="sort" aria-label="Sort products"><?php foreach ($sorts as $k => $l): ?><option value="<?= $k ?>"<?= $sort === $k ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select><?= ic('chev') ?>
    </label>
    <button type="button" class="shf-tg" id="shTg" aria-expanded="false" aria-controls="shPn"><?= ic('grid') ?><span>Filters</span><b id="shBd"<?= $panelCount ? '' : ' hidden' ?>><?= $panelCount ?></b></button>
  </div>

  <div class="shf-chips" role="radiogroup" aria-label="Category">
    <label class="shf-chip"><input type="radio" name="cat" value=""<?= $cat ? '' : ' checked' ?>><span>All</span></label>
    <?php foreach ($cats as $c): if ((int)$c['n'] < 1 && !($cat && $cat['id'] == $c['id'])) continue; ?>
    <label class="shf-chip"><input type="radio" name="cat" value="<?= h($c['slug']) ?>"<?= ($cat && $cat['id'] == $c['id']) ? ' checked' : '' ?>><span><?= h($c['name']) ?><small><?= (int)$c['n'] ?></small></span></label>
    <?php endforeach; ?>
  </div>

  <div class="shf-pn" id="shPn" role="group" aria-label="More filters">
    <div class="shf-ph"><b>Filters</b><button type="button" class="shf-pc" aria-label="Close filters"><?= ic('x') ?></button></div>
    <div class="shf-pb">
      <fieldset class="shf-g"><legend>Collection</legend>
        <div class="shf-seg">
          <label><input type="radio" name="flag" value=""<?= $fl === '' ? ' checked' : '' ?>><span>All</span></label>
          <?php foreach ($flags as $k => $l): ?><label><input type="radio" name="flag" value="<?= $k ?>"<?= $fl === $k ? ' checked' : '' ?>><span><?= h($l) ?></span></label><?php endforeach; ?>
        </div>
      </fieldset>
      <fieldset class="shf-g"><legend>Price (KES)</legend>
        <div class="shf-pr">
          <input type="number" name="min" min="0" step="any" inputmode="numeric" placeholder="Min" aria-label="Minimum price" value="<?= $min > 0 ? h($min) : '' ?>">
          <i aria-hidden="true"></i>
          <input type="number" name="max" min="0" step="any" inputmode="numeric" placeholder="Max" aria-label="Maximum price" value="<?= $max > 0 ? h($max) : '' ?>">
        </div>
      </fieldset>
      <fieldset class="shf-g"><legend>Availability</legend>
        <label class="shf-sw"><input type="checkbox" name="stock" value="1"<?= $stock ? ' checked' : '' ?>><i aria-hidden="true"></i><span>In stock only</span></label>
      </fieldset>
    </div>
    <div class="shf-pf"><a class="shf-rs" href="/shop.php" data-shop-reset>Reset all</a><button type="submit" class="btn">Show results</button></div>
  </div>
</form>

<div class="shf-act" id="shAct" aria-label="Active filters" hidden></div>

<div class="shr" id="shr"><?= $html ?></div>
</section>
<?php bottom();
