<?php
/**
 * Product catalog with search, filtering, sorting and pagination.
 */
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

$q         = clean($_GET['q'] ?? '', 80);
$catSlug   = clean($_GET['category'] ?? '', 140);
$minPrice  = ($_GET['min_price'] ?? '') !== '' ? (float)$_GET['min_price'] : null;
$maxPrice  = ($_GET['max_price'] ?? '') !== '' ? (float)$_GET['max_price'] : null;
$inStock   = ($_GET['availability'] ?? '') === 'in_stock';
$sort      = (string)($_GET['sort'] ?? 'featured');
$perPage   = 12;

$categories = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = "active") AS product_count
                           FROM categories c WHERE c.status = "active" ORDER BY c.name')->fetchAll();

$activeCategory = null;
foreach ($categories as $c) {
    if ($c['slug'] === $catSlug) { $activeCategory = $c; break; }
}

$where  = ['p.status = "active"'];
$params = [];

if ($activeCategory) {
    $where[] = 'p.category_id = ?';
    $params[] = (int)$activeCategory['id'];
}
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.description LIKE ? OR p.dimensions LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($minPrice !== null) { $where[] = 'p.price >= ?'; $params[] = $minPrice; }
if ($maxPrice !== null) { $where[] = 'p.price <= ?'; $params[] = $maxPrice; }
if ($inStock)           { $where[] = 'p.stock_quantity > 0'; }

$orderBy = match ($sort) {
    'newest'     => 'p.created_at DESC, p.id DESC',
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name'       => 'p.name ASC',
    'stock'      => 'p.stock_quantity DESC',
    default      => 'p.is_featured DESC, p.name ASC',
};

$whereSql = implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE {$whereSql}");
$countStmt->execute($params);
$pg = paginate((int)$countStmt->fetchColumn(), $perPage);

$sql = "SELECT p.*, c.name AS category, c.slug AS category_slug
        FROM products p JOIN categories c ON c.id = p.category_id
        WHERE {$whereSql} ORDER BY {$orderBy} LIMIT {$pg['perPage']} OFFSET {$pg['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$priceRange = $pdo->query('SELECT MIN(price) AS min_p, MAX(price) AS max_p FROM products WHERE status = "active"')->fetch();

$page_title = ($activeCategory ? $activeCategory['name'] : ($q !== '' ? 'Search: ' . $q : 'All Products')) . ' | ' . APP_NAME;
$active_nav = 'products';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section-sm bg-soft border-bottom">
  <div class="container-xxl">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-2 small">
        <li class="breadcrumb-item"><a href="<?= url('index.php') ?>">Home</a></li>
        <li class="breadcrumb-item <?= $activeCategory || $q !== '' ? '' : 'active' ?>">
          <?php if ($activeCategory || $q !== ''): ?><a href="<?= url('products.php') ?>">Products</a><?php else: ?>Products<?php endif; ?>
        </li>
        <?php if ($activeCategory): ?><li class="breadcrumb-item active"><?= e($activeCategory['name']) ?></li><?php endif; ?>
        <?php if ($q !== ''): ?><li class="breadcrumb-item active">“<?= e($q) ?>”</li><?php endif; ?>
      </ol>
    </nav>
    <h2 class="mb-1"><?= $activeCategory ? e($activeCategory['name']) : ($q !== '' ? 'Search results' : 'All products') ?></h2>
    <p class="text-muted mb-0">
      <?php if ($activeCategory && $activeCategory['description']): ?>
        <?= e($activeCategory['description']) ?>
      <?php else: ?>
        <?= number_format($pg['total']) ?> product<?= $pg['total'] === 1 ? '' : 's' ?> found<?= $q !== '' ? ' for “' . e($q) . '”' : '' ?>.
      <?php endif; ?>
    </p>
  </div>
</section>

<section class="section-sm">
  <div class="container-xxl">
    <div class="row g-4">
      <!-- Filters -->
      <aside class="col-lg-3">
        <form class="filter-bar sticky-lg-top" style="top:96px" method="get" action="<?= url('products.php') ?>">
          <h6 class="mb-3"><i class="bi bi-funnel me-2"></i>Filters</h6>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Keyword</label>
            <input type="search" class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Product name or SKU">
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Category</label>
            <select class="form-select form-select-sm" name="category">
              <option value="">All categories</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['slug']) ?>" <?= $catSlug === $c['slug'] ? 'selected' : '' ?>>
                  <?= e($c['name']) ?> (<?= (int)$c['product_count'] ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Price range (₱)</label>
            <div class="d-flex gap-2">
              <input type="number" min="0" step="0.01" class="form-control form-control-sm" name="min_price" value="<?= $minPrice !== null ? e((string)$minPrice) : '' ?>" placeholder="Min">
              <input type="number" min="0" step="0.01" class="form-control form-control-sm" name="max_price" value="<?= $maxPrice !== null ? e((string)$maxPrice) : '' ?>" placeholder="Max">
            </div>
            <small class="text-muted">Available: <?= money($priceRange['min_p'] ?? 0) ?> – <?= money($priceRange['max_p'] ?? 0) ?></small>
          </div>

          <div class="mb-3">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="availability" name="availability" value="in_stock" <?= $inStock ? 'checked' : '' ?>>
              <label class="form-check-label small" for="availability">In stock only</label>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-semibold">Sort by</label>
            <select class="form-select form-select-sm" name="sort">
              <?php foreach ([
                'featured'   => 'Featured first',
                'newest'     => 'Newest arrivals',
                'price_asc'  => 'Price: low to high',
                'price_desc' => 'Price: high to low',
                'name'       => 'Name (A–Z)',
                'stock'      => 'Availability',
              ] as $val => $label): ?>
                <option value="<?= $val ?>" <?= $sort === $val ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="d-grid gap-2">
            <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-search me-1"></i>Apply filters</button>
            <a class="btn btn-light btn-sm" href="<?= url('products.php') ?>">Reset</a>
          </div>
        </form>

        <div class="card mt-3 border-0 shadow-sm d-none d-lg-block">
          <div class="card-body">
            <h6 class="mb-3">Need bulk pricing?</h6>
            <p class="small text-muted">Send us your material list and we will prepare an official quotation.</p>
            <a class="btn btn-warning btn-sm w-100" href="<?= url('quotation.php') ?>">Request quotation</a>
          </div>
        </div>
      </aside>

      <!-- Results -->
      <div class="col-lg-9">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
          <span class="text-muted small">
            Showing <?= $pg['total'] ? ($pg['offset'] + 1) . '–' . min($pg['offset'] + $pg['perPage'], $pg['total']) : '0' ?>
            of <?= number_format($pg['total']) ?> products
          </span>
          <form class="d-flex align-items-center gap-2" method="get" action="<?= url('products.php') ?>">
            <?php foreach (['q' => $q, 'category' => $catSlug, 'min_price' => $minPrice, 'max_price' => $maxPrice, 'availability' => $inStock ? 'in_stock' : ''] as $k => $v): ?>
              <?php if ($v !== '' && $v !== null): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e((string)$v) ?>"><?php endif; ?>
            <?php endforeach; ?>
            <label class="small text-muted mb-0 text-nowrap">Sort</label>
            <select class="form-select form-select-sm" name="sort" data-autosubmit style="width:auto">
              <?php foreach (['featured' => 'Featured', 'newest' => 'Newest', 'price_asc' => 'Price ↑', 'price_desc' => 'Price ↓', 'name' => 'A–Z', 'stock' => 'Stock'] as $val => $label): ?>
                <option value="<?= $val ?>" <?= $sort === $val ? 'selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>

        <?php if (!$products): ?>
          <div class="card border-0 shadow-sm">
            <div class="card-body">
              <div class="empty-state">
                <i class="bi bi-search"></i>
                <h5>No products match your filters</h5>
                <p>Try a different keyword or reset the filters to see the full catalog.</p>
                <a class="btn btn-primary" href="<?= url('products.php') ?>">Reset filters</a>
              </div>
            </div>
          </div>
        <?php else: ?>
          <div class="row g-4">
            <?php foreach ($products as $product): ?>
              <div class="col-6 col-xl-4">
                <?php require __DIR__ . '/includes/product-card.php'; ?>
              </div>
            <?php endforeach; ?>
          </div>
          <?= pagination_links($pg, url('products.php')) ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
