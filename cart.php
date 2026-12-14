<?php
/**
 * Shopping cart.
 */
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_customer();

// ---- POST actions (work with or without JavaScript) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $action = (string)($_POST['action'] ?? '');
    $cartId = get_or_create_cart($pdo, auth_id());

    try {
        if ($action === 'update') {
            $itemId = (int)($_POST['item_id'] ?? 0);
            $qty    = (int)($_POST['quantity'] ?? 1);

            $stmt = $pdo->prepare('SELECT ci.id, ci.product_id, p.name, p.stock_quantity
                                   FROM cart_items ci JOIN products p ON p.id = ci.product_id
                                   WHERE ci.id = ? AND ci.cart_id = ?');
            $stmt->execute([$itemId, $cartId]);
            $item = $stmt->fetch();

            if (!$item) {
                set_flash('danger', 'Cart item not found.');
            } elseif ($qty < 1) {
                $pdo->prepare('DELETE FROM cart_items WHERE id = ?')->execute([$itemId]);
                set_flash('success', $item['name'] . ' was removed from your cart.');
            } else {
                $max = max(1, (int)$item['stock_quantity']);
                if ($qty > $max) {
                    $qty = $max;
                    set_flash('warning', 'Only ' . $max . ' unit(s) of ' . $item['name'] . ' are available. Quantity adjusted.');
                } else {
                    set_flash('success', 'Cart updated.');
                }
                $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$qty, $itemId]);
            }
        } elseif ($action === 'remove') {
            $itemId = (int)($_POST['item_id'] ?? 0);
            $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND cart_id = ?')->execute([$itemId, $cartId]);
            set_flash('success', 'Item removed from your cart.');
        } elseif ($action === 'clear') {
            $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);
            set_flash('success', 'Your cart has been cleared.');
        }
    } catch (Throwable $e) {
        set_flash('danger', APP_ENV === 'development' ? $e->getMessage() : 'Unable to update the cart.');
    }
    redirect('cart.php');
}

$cartId = get_or_create_cart($pdo, auth_id());
$stmt = $pdo->prepare('SELECT ci.id, ci.quantity, ci.unit_price, p.id AS product_id, p.name, p.slug, p.image, p.unit,
                              p.stock_quantity, p.alert_level, p.status, p.dimensions, c.name AS category
                       FROM cart_items ci
                       JOIN products p ON p.id = ci.product_id
                       JOIN categories c ON c.id = p.category_id
                       WHERE ci.cart_id = ? ORDER BY ci.id');
$stmt->execute([$cartId]);
$items = $stmt->fetchAll();

$totals   = cart_totals($pdo);
$warnings = [];
foreach ($items as $it) {
    if ($it['status'] !== 'active') {
        $warnings[] = $it['name'] . ' is no longer available and will be removed at checkout.';
    } elseif ((int)$it['quantity'] > (int)$it['stock_quantity']) {
        $warnings[] = 'Only ' . (int)$it['stock_quantity'] . ' ' . $it['unit'] . ' of ' . $it['name'] . ' are in stock.';
    }
}

$page_title = 'Shopping Cart | ' . APP_NAME;
$active_nav = 'cart';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section-sm bg-soft border-bottom">
  <div class="container-xxl">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-1 small">
        <li class="breadcrumb-item"><a href="<?= url('index.php') ?>">Home</a></li>
        <li class="breadcrumb-item active">Shopping cart</li>
      </ol>
    </nav>
    <h2 class="mb-0">Shopping cart</h2>
    <p class="text-muted mb-0"><?= $totals['items'] ?> item<?= $totals['items'] === 1 ? '' : 's' ?> in your cart</p>
  </div>
</section>

<section class="section-sm">
  <div class="container-xxl">
    <?php if (!$items): ?>
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <div class="empty-state">
            <i class="bi bi-cart-x"></i>
            <h5>Your cart is empty</h5>
            <p>Browse the catalog and add steel products you need for your project.</p>
            <a class="btn btn-warning" href="<?= url('products.php') ?>"><i class="bi bi-grid me-2"></i>Browse products</a>
          </div>
        </div>
      </div>
    <?php else: ?>
      <?php foreach ($warnings as $w): ?>
        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i><?= e($w) ?></div>
      <?php endforeach; ?>

      <div class="row g-4">
        <div class="col-lg-8">
          <div class="card border-0 shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
              <span><i class="bi bi-cart3 me-2"></i>Cart items</span>
              <form method="post" data-confirm="Remove all items from your cart?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="clear">
                <button class="btn btn-sm btn-link text-danger text-decoration-none" type="submit"><i class="bi bi-trash me-1"></i>Clear cart</button>
              </form>
            </div>
            <div class="table-responsive">
              <table class="table table-nsd align-middle mb-0">
                <thead>
                  <tr>
                    <th>Product</th>
                    <th class="text-end">Unit price</th>
                    <th class="text-center" style="min-width:150px">Quantity</th>
                    <th class="text-end">Subtotal</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($items as $it): ?>
                    <tr>
                      <td>
                        <div class="d-flex align-items-center gap-3">
                          <img class="table-thumb" src="<?= e(product_image($it['image'])) ?>" alt="<?= e($it['name']) ?>">
                          <div>
                            <a class="fw-semibold d-block" href="<?= url('product-details.php?slug=' . urlencode($it['slug'])) ?>"><?= e($it['name']) ?></a>
                            <span class="text-muted small"><?= e($it['category']) ?> · <?= e($it['dimensions'] ?: 'Standard') ?></span><br>
                            <span class="text-muted small">Unit: <?= e($it['unit']) ?> · Stock: <?= (int)$it['stock_quantity'] ?></span>
                          </div>
                        </div>
                      </td>
                      <td class="text-end text-nowrap"><?= money($it['unit_price']) ?></td>
                      <td>
                        <form method="post" class="d-flex justify-content-center" data-no-spinner>
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="update">
                          <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                          <div class="input-group input-group-sm" data-qty style="max-width:140px">
                            <button class="btn btn-outline-secondary" type="button" data-step="-1"><i class="bi bi-dash"></i></button>
                            <input type="number" class="form-control text-center" name="quantity" value="<?= (int)$it['quantity'] ?>" min="1" max="<?= max(1, (int)$it['stock_quantity']) ?>" data-autosubmit>
                            <button class="btn btn-outline-secondary" type="button" data-step="1"><i class="bi bi-plus"></i></button>
                          </div>
                          <button class="btn btn-sm btn-outline-primary ms-1" type="submit" title="Update quantity"><i class="bi bi-arrow-repeat"></i></button>
                        </form>
                      </td>
                      <td class="text-end fw-semibold text-nowrap"><?= money((float)$it['unit_price'] * (int)$it['quantity']) ?></td>
                      <td class="text-end">
                        <form method="post" data-confirm="Remove <?= e($it['name']) ?> from your cart?">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="remove">
                          <input type="hidden" name="item_id" value="<?= (int)$it['id'] ?>">
                          <button class="btn btn-sm btn-light text-danger" type="submit" title="Remove"><i class="bi bi-trash"></i></button>
                        </form>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between">
              <a class="btn btn-outline-primary" href="<?= url('products.php') ?>"><i class="bi bi-arrow-left me-2"></i>Continue shopping</a>
              <a class="btn btn-light" href="<?= url('quotation.php') ?>"><i class="bi bi-file-earmark-text me-2"></i>Request quotation instead</a>
            </div>
          </div>
        </div>

        <div class="col-lg-4">
          <div class="card border-0 shadow-sm sticky-lg-top" style="top:96px">
            <div class="card-header"><i class="bi bi-receipt me-2"></i>Order summary</div>
            <div class="card-body">
              <dl class="row mb-0 small">
                <dt class="col-7 fw-normal text-muted">Subtotal (<?= $totals['items'] ?> items)</dt>
                <dd class="col-5 text-end fw-semibold"><?= money($totals['subtotal']) ?></dd>

                <dt class="col-7 fw-normal text-muted">VAT (<?= number_format(TAX_RATE * 100, 0) ?>%)</dt>
                <dd class="col-5 text-end"><?= money($totals['tax']) ?></dd>

                <dt class="col-7 fw-normal text-muted">Delivery fee</dt>
                <dd class="col-5 text-end">
                  <?= $totals['shipping'] > 0 ? money($totals['shipping']) : '<span class="text-success">Free</span>' ?>
                </dd>
              </dl>
              <hr>
              <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fw-semibold">Total</span>
                <span class="product-price h4 mb-0"><?= money($totals['total']) ?></span>
              </div>

              <?php if ($totals['shipping'] > 0): ?>
                <p class="small text-muted"><i class="bi bi-info-circle me-1"></i>Add <?= money(FREE_SHIPPING_OVER - $totals['subtotal']) ?> more to qualify for free delivery.</p>
              <?php endif; ?>

              <div class="d-grid gap-2">
                <a class="btn btn-warning btn-lg" href="<?= url('checkout.php') ?>"><i class="bi bi-bag-check me-2"></i>Proceed to checkout</a>
                <a class="btn btn-outline-primary" href="<?= url('customer/orders.php') ?>">View my orders</a>
              </div>
              <p class="small text-muted mb-0 mt-3">
                <i class="bi bi-shield-check me-1"></i>Payments are recorded and verified by NSD staff — no online payment gateway is used.
              </p>
            </div>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
