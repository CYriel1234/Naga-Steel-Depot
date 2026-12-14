<?php
/**
 * Product details page.
 */
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

$slug = clean($_GET['slug'] ?? '', 200);
$stmt = $pdo->prepare('SELECT p.*, c.name AS category, c.slug AS category_slug
                       FROM products p JOIN categories c ON c.id = p.category_id
                       WHERE p.slug = ? AND p.status = "active" LIMIT 1');
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $page_title = 'Product not found | ' . APP_NAME;
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="container-xxl section"><div class="card border-0 shadow-sm"><div class="card-body">'
       . '<div class="empty-state"><i class="bi bi-box-seam"></i><h5>Product not found</h5>'
       . '<p>The product you are looking for is unavailable or has been archived.</p>'
       . '<a class="btn btn-primary" href="' . url('products.php') . '">Back to catalog</a></div></div></div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$relatedStmt = $pdo->prepare('SELECT p.*, c.name AS category FROM products p JOIN categories c ON c.id = p.category_id
                              WHERE p.category_id = ? AND p.id <> ? AND p.status = "active"
                              ORDER BY p.is_featured DESC, p.name LIMIT 4');
$relatedStmt->execute([(int)$product['category_id'], (int)$product['id']]);
$related = $relatedStmt->fetchAll();

$specs = array_filter(array_map('trim', preg_split('/\r\n|\r|\n|,/', (string)($product['specifications'] ?? '')) ?: []));
$inStock = (int)$product['stock_quantity'] > 0;

$page_title = $product['name'] . ' | ' . APP_NAME;
$active_nav = 'products';
$meta_description = mb_substr(strip_tags((string)$product['description']), 0, 150);
require_once __DIR__ . '/includes/header.php';
?>
<section class="section-sm bg-soft border-bottom">
  <div class="container-xxl">
    <div class="d-flex align-items-center gap-3 mb-1">
      <a class="btn btn-sm btn-outline-secondary" href="<?= url('products.php?category=' . urlencode($product['category_slug'])) ?>">
        <i class="bi bi-arrow-left me-1"></i>Back
      </a>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0 small">
          <li class="breadcrumb-item"><a href="<?= url('index.php') ?>">Home</a></li>
          <li class="breadcrumb-item"><a href="<?= url('products.php') ?>">Products</a></li>
          <li class="breadcrumb-item"><a href="<?= url('products.php?category=' . urlencode($product['category_slug'])) ?>"><?= e($product['category']) ?></a></li>
          <li class="breadcrumb-item active"><?= e($product['name']) ?></li>
        </ol>
      </nav>
    </div>
  </div>
</section>

<section class="section-sm">
  <div class="container-xxl">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-5">
        <div class="product-gallery mb-3">
          <img src="<?= e(product_image($product['image'])) ?>" alt="<?= e($product['name']) ?>">
        </div>
        <div class="row g-2 text-center small text-muted">
          <div class="col-4"><i class="bi bi-shield-check fs-5 d-block text-primary"></i>Quality assured</div>
          <div class="col-4"><i class="bi bi-truck fs-5 d-block text-primary"></i>Cebu delivery</div>
          <div class="col-4"><i class="bi bi-receipt fs-5 d-block text-primary"></i>Official receipt</div>
        </div>
      </div>

      <div class="col-lg-7">
        <span class="badge text-bg-light mb-2"><?= e($product['category']) ?></span>
        <?php if (!empty($product['is_featured'])): ?><span class="badge text-bg-warning mb-2"><i class="bi bi-star-fill me-1"></i>Featured</span><?php endif; ?>
        <h1 class="h2 mb-2"><?= e($product['name']) ?></h1>
        <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
          <span class="text-muted small"><i class="bi bi-upc me-1"></i>SKU: <?= e($product['sku']) ?></span>
          <span class="text-muted small"><i class="bi bi-rulers me-1"></i><?= e($product['dimensions'] ?: 'Standard') ?></span>
          <span class="badge <?= $inStock ? ((int)$product['stock_quantity'] <= (int)$product['alert_level'] ? 'badge-soft-warning' : 'badge-soft-success') : 'badge-soft-danger' ?>">
            <?= $inStock ? ((int)$product['stock_quantity'] <= (int)$product['alert_level'] ? 'Low stock' : 'In stock') : 'Out of stock' ?>
          </span>
        </div>

        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body p-4">
            <div class="d-flex align-items-baseline gap-2">
              <span class="product-price display-6"><?= money($product['price']) ?></span>
              <span class="text-muted">per <?= e($product['unit']) ?></span>
            </div>
            <p class="text-muted small mb-0 mt-1">
              <?php if ($inStock): ?>
                <i class="bi bi-check2-circle text-success me-1"></i><?= (int)$product['stock_quantity'] ?> <?= e($product['unit']) ?> available in stock
              <?php else: ?>
                <i class="bi bi-x-circle text-danger me-1"></i>Currently out of stock — send a quotation request for availability.
              <?php endif; ?>
            </p>

            <hr class="my-4">

            <div class="row g-3 align-items-end">
              <div class="col-auto">
                <label class="form-label small fw-semibold mb-1">Quantity (<?= e($product['unit']) ?>)</label>
                <div class="input-group" data-qty>
                  <button class="btn btn-outline-secondary" type="button" data-step="-1"><i class="bi bi-dash"></i></button>
                  <input type="number" class="form-control text-center qty-input" id="detailQty" value="1" min="1" max="<?= max(1, (int)$product['stock_quantity']) ?>">
                  <button class="btn btn-outline-secondary" type="button" data-step="1"><i class="bi bi-plus"></i></button>
                </div>
              </div>
              <div class="col-auto">
                <div class="text-muted small">Estimated total</div>
                <div class="fw-semibold" id="lineTotal"><?= money($product['price']) ?></div>
              </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
              <button class="btn btn-warning btn-lg" data-add-to-cart="<?= (int)$product['id'] ?>" data-qty-source="#detailQty" <?= $inStock ? '' : 'disabled' ?>>
                <i class="bi bi-cart-plus me-2"></i>Add to cart
              </button>
              <?php if ($inStock): ?>
              <button class="btn btn-primary btn-lg" data-buy-now="<?= (int)$product['id'] ?>" data-qty-source="#detailQty">
                <i class="bi bi-lightning-charge-fill me-2"></i>Buy Now
              </button>
              <?php endif; ?>
              <form method="post" action="<?= url('quotation.php') ?>" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                <input type="hidden" name="quantity" id="quoteQty" value="1">
                <button class="btn btn-outline-primary btn-lg" type="submit" onclick="document.getElementById('quoteQty').value=document.getElementById('detailQty').value">
                  <i class="bi bi-file-earmark-plus me-2"></i>Add to quotation
                </button>
              </form>
            </div>
          </div>
        </div>

        <ul class="nav nav-pills mb-3 gap-2" role="tablist">
          <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-desc" type="button">Description</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-specs" type="button">Specifications</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-delivery" type="button">Delivery &amp; payment</button></li>
        </ul>
        <div class="tab-content">
          <div class="tab-pane fade show active" id="tab-desc">
            <p class="text-muted"><?= nl2br(e($product['description'] ?: 'No description available for this product.')) ?></p>
          </div>
          <div class="tab-pane fade" id="tab-specs">
            <table class="table table-sm spec-table mb-0">
              <tbody>
                <tr><td class="spec-label">Product name</td><td class="spec-value"><?= e($product['name']) ?></td></tr>
                <tr><td class="spec-label">SKU</td><td class="spec-value"><?= e($product['sku']) ?></td></tr>
                <tr><td class="spec-label">Category</td><td class="spec-value"><?= e($product['category']) ?></td></tr>
                <tr><td class="spec-label">Dimensions</td><td class="spec-value"><?= e($product['dimensions'] ?: '—') ?></td></tr>
                <tr><td class="spec-label">Unit of measure</td><td class="spec-value"><?= e($product['unit']) ?></td></tr>
                <tr><td class="spec-label">Available quantity</td><td class="spec-value"><?= (int)$product['stock_quantity'] ?> <?= e($product['unit']) ?></td></tr>
                <tr><td class="spec-label">Unit price</td><td class="spec-value"><?= money($product['price']) ?></td></tr>
              </tbody>
            </table>
            <?php if ($specs): ?>
              <h6 class="mt-4 mb-2">Technical specifications</h6>
              <ul class="list-unstyled mb-0">
                <?php foreach ($specs as $s): ?>
                  <li class="mb-1"><i class="bi bi-check2 text-primary me-2"></i><?= e($s) ?></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
          <div class="tab-pane fade" id="tab-delivery">
            <ul class="list-unstyled mb-0 text-muted">
              <li class="mb-2"><i class="bi bi-truck text-primary me-2"></i>Delivery is available within Lapu-Lapu City, Mandaue City and nearby Cebu areas. Flat delivery fee of <?= money(SHIPPING_FEE) ?> applies to orders below <?= money(FREE_SHIPPING_OVER) ?>.</li>
              <li class="mb-2"><i class="bi bi-cash-coin text-primary me-2"></i>Accepted payment methods: cash, bank transfer, check and GCash. Payments are recorded and verified by our staff — no online payment gateway is integrated.</li>
              <li class="mb-2"><i class="bi bi-clipboard-check text-primary me-2"></i>Prices are inclusive of applicable taxes. Stock and prices are subject to change without prior notice.</li>
              <li><i class="bi bi-telephone text-primary me-2"></i>Need help? Lapu-Lapu: <a href="tel:<?= e(BRANCH_LAPULAPU_TEL) ?>"><?= e(BRANCH_LAPULAPU_PHONE) ?></a> &middot; Mandaue: <a href="tel:<?= e(BRANCH_MANDAUE_TEL) ?>"><?= e(BRANCH_MANDAUE_PHONE) ?></a> &middot; <a href="mailto:<?= e(BRANCH_LAPULAPU_EMAIL) ?>"><?= e(BRANCH_LAPULAPU_EMAIL) ?></a></li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($related): ?>
<section class="section-sm bg-soft">
  <div class="container-xxl">
    <div class="section-head mb-3">
      <span class="eyebrow">You may also need</span>
      <h2 class="h4 mb-0">Related <?= e($product['category']) ?> products</h2>
    </div>
    <div class="row g-4">
      <?php foreach ($related as $product): ?>
        <div class="col-6 col-lg-3">
          <?php require __DIR__ . '/includes/product-card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<script>
(function () {
  var qty = document.getElementById('detailQty');
  var out = document.getElementById('lineTotal');
  var unit = <?= json_encode((float)$product['price']) ?>;
  var fmt = function (n) { return '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
  if (qty && out) {
    var update = function () { out.textContent = fmt(unit * Math.max(1, parseInt(qty.value || '1', 10))); };
    qty.addEventListener('input', update);
    qty.addEventListener('change', update);
    update();
  }
})();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
