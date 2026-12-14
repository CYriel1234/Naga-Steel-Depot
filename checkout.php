<?php
/**
 * Checkout - converts the cart (or an approved quotation) into an order.
 * Stock deduction and order creation run inside a single transaction.
 */
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_customer();

$userId  = auth_id();
$errors  = [];
$quotation = null;
$lines   = [];

/** Load the checkout lines from the customer's cart. */
function checkout_lines_from_cart(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT ci.quantity, ci.unit_price, p.id AS product_id, p.name, p.unit,
                                  p.stock_quantity, p.status, p.slug, p.image
                           FROM cart_items ci
                           JOIN carts c ON c.id = ci.cart_id
                           JOIN products p ON p.id = ci.product_id
                           WHERE c.user_id = ? ORDER BY ci.id');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * Load checkout lines from the Buy Now session slot.
 * Re-validates stock live against the database.
 * Clears the session slot once consumed so the cart is never touched.
 */
function checkout_lines_from_buynow(PDO $pdo): array
{
    $b = $_SESSION['buynow'] ?? null;
    if (!$b || !isset($b['product_id'])) {
        return [];
    }
    // Re-validate against live stock
    $stmt = $pdo->prepare(
        'SELECT id AS product_id, name, unit, price, stock_quantity, status, slug, image
           FROM products WHERE id = ? AND status = "active" LIMIT 1'
    );
    $stmt->execute([(int)$b['product_id']]);
    $p = $stmt->fetch();
    if (!$p || (int)$p['stock_quantity'] < 1) {
        unset($_SESSION['buynow']);
        return [];
    }
    $qty = min((int)$b['quantity'], (int)$p['stock_quantity']);
    return [[
        'product_id'     => (int)$p['product_id'],
        'name'           => $p['name'],
        'unit'           => $p['unit'],
        'unit_price'     => (float)$p['price'],
        'quantity'       => $qty,
        'stock_quantity' => (int)$p['stock_quantity'],
        'status'         => $p['status'],
        'slug'           => $p['slug'],
        'image'          => $p['image'],
    ]];
}

/** Load the checkout lines from a quotation owned by the customer. */
function checkout_lines_from_quotation(PDO $pdo, int $userId, int $quotationId): array
{
    $stmt = $pdo->prepare('SELECT qi.quantity, qi.quoted_price, qi.product_id, qi.product_name AS name, qi.unit,
                                  p.stock_quantity, p.status, p.slug, p.image, p.price
                           FROM quotation_items qi
                           JOIN products p ON p.id = qi.product_id
                           WHERE qi.quotation_id = ?');
    $stmt->execute([$quotationId]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['unit_price'] = $r['quoted_price'] !== null ? (float)$r['quoted_price'] : (float)$r['price'];
    }
    return $rows;
}

// ---------- POST: place the order ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();

    $deliveryAddress = clean($_POST['delivery_address'] ?? '', 255);
    $deliveryCity    = clean($_POST['delivery_city'] ?? '', 100);
    $contactPhone    = clean($_POST['contact_phone'] ?? '', 30);
    $paymentMethod   = (string)($_POST['payment_method'] ?? 'cash');
    $notes           = clean($_POST['notes'] ?? '', 500);
    $quotationId     = (int)($_POST['quotation_id'] ?? 0);
    $isBuyNow        = (int)($_POST['is_buynow'] ?? 0) === 1;

    if ($deliveryAddress === '')  $errors['delivery_address'] = 'Delivery address is required.';
    if ($deliveryCity === '')     $errors['delivery_city'] = 'City / municipality is required.';
    if (!valid_phone($contactPhone)) $errors['contact_phone'] = 'Enter a valid contact number.';
    if (!array_key_exists($paymentMethod, PAYMENT_METHODS)) $paymentMethod = 'cash';
    if (empty($_POST['agree']))   $errors['agree'] = 'Please confirm your order details.';

    if ($quotationId) {
        $stmt = $pdo->prepare('SELECT * FROM quotations WHERE id = ? AND user_id = ?');
        $stmt->execute([$quotationId, $userId]);
        $quotation = $stmt->fetch();
        if (!$quotation || !in_array($quotation['status'], ['Quoted', 'Approved'], true)) {
            $errors['general'] = 'That quotation can no longer be converted into an order.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Re-read the lines inside the transaction and lock the products.
            $lockStmt = $pdo->prepare('SELECT id, name, unit, price, stock_quantity, status FROM products WHERE id = ? FOR UPDATE');

            if ($quotationId) {
                $raw = checkout_lines_from_quotation($pdo, $userId, $quotationId);
            } elseif ($isBuyNow) {
                $raw = checkout_lines_from_buynow($pdo);
            } else {
                $raw = checkout_lines_from_cart($pdo, $userId);
            }

            if (!$raw) {
                throw new RuntimeException('Your cart is empty.');
            }

            $items    = [];
            $subtotal = 0.0;
            foreach ($raw as $r) {
                $lockStmt->execute([(int)$r['product_id']]);
                $p = $lockStmt->fetch();
                if (!$p || $p['status'] !== 'active') {
                    throw new RuntimeException(($r['name'] ?? 'A product') . ' is no longer available.');
                }
                $qty = (int)$r['quantity'];
                if ($qty < 1) {
                    throw new RuntimeException('Invalid quantity for ' . $r['name'] . '.');
                }
                if ($qty > (int)$p['stock_quantity']) {
                    throw new RuntimeException('Insufficient stock for ' . $p['name'] . '. Only ' . (int)$p['stock_quantity'] . ' ' . $p['unit'] . ' available.');
                }
                $price     = (float)$r['unit_price'];
                $lineTotal = $price * $qty;
                $subtotal += $lineTotal;
                $items[] = [
                    'product_id' => (int)$p['id'],
                    'name'       => $p['name'],
                    'unit'       => $p['unit'],
                    'quantity'   => $qty,
                    'unit_price' => $price,
                    'subtotal'   => $lineTotal,
                ];
            }

            $tax      = round($subtotal * TAX_RATE, 2);
            $shipping = ($subtotal > 0 && $subtotal < FREE_SHIPPING_OVER) ? (float)SHIPPING_FEE : 0.0;
            $total    = $subtotal + $tax + $shipping;

            $orderNumber = generate_number($pdo, 'orders', 'order_number', 'ORD');

            $stmt = $pdo->prepare('INSERT INTO orders
                (order_number, user_id, status, payment_status, payment_method, subtotal, discount, tax, shipping_fee,
                 total_amount, delivery_address, delivery_city, contact_phone, notes, placed_at)
                VALUES (?,?,"Pending","unpaid",?,?,0,?,?,?,?,?,?,?,NOW())');
            $stmt->execute([
                $orderNumber, $userId, $paymentMethod, $subtotal, $tax, $shipping, $total,
                $deliveryAddress, $deliveryCity, $contactPhone, $notes ?: null,
            ]);
            $orderId = (int)$pdo->lastInsertId();

            $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, unit, quantity, unit_price, subtotal)
                                       VALUES (?,?,?,?,?,?,?)');
            foreach ($items as $it) {
                $itemStmt->execute([$orderId, $it['product_id'], $it['name'], $it['unit'], $it['quantity'], $it['unit_price'], $it['subtotal']]);
                apply_stock_change($pdo, $it['product_id'], -$it['quantity'], 'out', 'order', $orderId, 'Order ' . $orderNumber, $userId);
            }

            // Delivery record (status Pending, scheduled by the admin later)
            $deliveryNumber = generate_number($pdo, 'deliveries', 'delivery_number', 'DEL');
            $pdo->prepare('INSERT INTO deliveries (delivery_number, order_id, status, delivery_address, delivery_city)
                           VALUES (?,?,"Pending",?,?)')
                ->execute([$deliveryNumber, $orderId, $deliveryAddress, $deliveryCity]);

            // Clear the cart when the order came from the cart
            if (!$quotationId) {
                if (!$isBuyNow) {
                    // Only clear cart for cart-based orders; buy-now never touches the cart
                    $pdo->prepare('DELETE ci FROM cart_items ci JOIN carts c ON c.id = ci.cart_id WHERE c.user_id = ?')->execute([$userId]);
                }
                // Clear buy-now session slot regardless
                unset($_SESSION['buynow']);
            } else {
                $pdo->prepare('UPDATE quotations SET status = "Approved" WHERE id = ? AND user_id = ?')->execute([$quotationId, $userId]);
                $pdo->prepare('UPDATE orders SET notes = CONCAT(COALESCE(notes,""), IF(notes IS NULL,""," "), ?) WHERE id = ?')
                    ->execute(['Converted from quotation ' . $quotation['quotation_number'], $orderId]);
            }

            // Keep customer statistics in sync
            $pdo->prepare('UPDATE customers SET total_orders = total_orders + 1, total_spent = total_spent + ? WHERE user_id = ?')
                ->execute([$total, $userId]);

            $pdo->commit();

            notify($pdo, $userId, 'order', 'Order ' . $orderNumber . ' received',
                'Thank you! We received your order of ' . money($total) . '. Our team will review and confirm it shortly.',
                'customer/order-view.php?id=' . $orderId);
            notify_admins($pdo, 'order', 'New order ' . $orderNumber,
                auth_name() . ' placed an order worth ' . money($total) . ' for delivery to ' . $deliveryCity . '.',
                'admin/orders/view.php?id=' . $orderId);

            set_flash('success', 'Order ' . $orderNumber . ' has been placed successfully. You can track it in My Orders.');
            redirect('customer/order-view.php?id=' . $orderId);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors['general'] = APP_ENV === 'development'
                ? $ex->getMessage()
                : 'We could not place your order. Please review your cart and try again.';
        }
    }
}

// ---------- Build the page data ----------
$quotationId = (int)($_POST['quotation_id'] ?? $_GET['from_quotation'] ?? 0);
$isBuyNow    = isset($_GET['from_buynow']) && !empty($_SESSION['buynow']);

if ($quotationId) {
    $stmt = $pdo->prepare('SELECT * FROM quotations WHERE id = ? AND user_id = ?');
    $stmt->execute([$quotationId, $userId]);
    $quotation = $stmt->fetch();
    if ($quotation && in_array($quotation['status'], ['Quoted', 'Approved'], true)) {
        $lines = checkout_lines_from_quotation($pdo, $userId, $quotationId);
    } else {
        $quotation = null;
    }
}
if (!$lines && $isBuyNow) {
    $lines = checkout_lines_from_buynow($pdo);
    // If the session was consumed/invalid, clear the flag
    if (!$lines) {
        $isBuyNow = false;
    }
}
if (!$lines) {
    $quotationId = 0;
    $isBuyNow    = false;
    $lines = checkout_lines_from_cart($pdo, $userId);
}

$subtotal = 0.0;
foreach ($lines as $l) { $subtotal += (float)$l['unit_price'] * (int)$l['quantity']; }
$tax      = round($subtotal * TAX_RATE, 2);
$shipping = ($subtotal > 0 && $subtotal < FREE_SHIPPING_OVER) ? (float)SHIPPING_FEE : 0.0;
$total    = $subtotal + $tax + $shipping;

$stmt = $pdo->prepare('SELECT u.*, c.company_name, c.customer_type, c.delivery_address AS cust_address, c.city AS cust_city, c.postal_code
                       FROM users u LEFT JOIN customers c ON c.user_id = u.id WHERE u.id = ?');
$stmt->execute([$userId]);
$me = $stmt->fetch() ?: [];

$page_title = 'Checkout | ' . APP_NAME;
$active_nav = 'cart';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section-sm bg-soft border-bottom">
  <div class="container-xxl">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-1 small">
        <li class="breadcrumb-item"><a href="<?= url('cart.php') ?>">Cart</a></li>
        <li class="breadcrumb-item active">Checkout</li>
      </ol>
    </nav>
    <h2 class="mb-0">Checkout</h2>
    <p class="text-muted mb-0">Review your order, confirm delivery details and place your order.</p>
  </div>
</section>

<section class="section-sm">
  <div class="container-xxl">
    <?php if (!$lines): ?>
      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <div class="empty-state">
            <i class="bi bi-cart-x"></i>
            <h5>Nothing to check out</h5>
            <p>Add products to your cart first, or convert an approved quotation into an order.</p>
            <a class="btn btn-warning" href="<?= url('products.php') ?>">Browse products</a>
          </div>
        </div>
      </div>
    <?php else: ?>
      <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-2"></i><?= e($errors['general']) ?></div>
      <?php endif; ?>

      <?php if ($isBuyNow): ?>
        <div class="alert alert-info d-flex align-items-center gap-2">
          <i class="bi bi-lightning-charge-fill"></i>
          <span>You are checking out with <strong>Buy Now</strong>. Your shopping cart has not been changed.</span>
        </div>
      <?php endif; ?>

      <?php if ($quotation): ?>
        <div class="alert alert-info">
          <i class="bi bi-file-earmark-text me-2"></i>
          Converting quotation <strong><?= e($quotation['quotation_number']) ?></strong> into an order. Prices shown are the quoted prices.
        </div>
      <?php endif; ?>

      <form method="post" class="needs-validation" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="quotation_id" value="<?= (int)$quotationId ?>">
        <input type="hidden" name="is_buynow" value="<?= $isBuyNow ? '1' : '0' ?>">
        <div class="row g-4">
          <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
              <div class="card-header"><i class="bi bi-geo-alt me-2"></i>Delivery information</div>
              <div class="card-body">
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label">Customer name</label>
                    <input type="text" class="form-control" value="<?= e(auth_name()) ?>" readonly>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="contact_phone">Contact number <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['contact_phone']) ? 'is-invalid' : '' ?>" id="contact_phone" name="contact_phone"
                           value="<?= e(old('contact_phone', $me['phone'] ?? '')) ?>" placeholder="0917-000-0000" required>
                    <div class="invalid-feedback"><?= e($errors['contact_phone'] ?? 'Enter a valid contact number.') ?></div>
                  </div>
                  <div class="col-12">
                    <label class="form-label" for="delivery_address">Delivery address <span class="text-danger">*</span></label>
                    <input type="text" class="form-control <?= isset($errors['delivery_address']) ? 'is-invalid' : '' ?>" id="delivery_address" name="delivery_address"
                           value="<?= e(old('delivery_address', $me['cust_address'] ?: ($me['address'] ?? ''))) ?>" placeholder="House / Building, Street, Barangay" required>
                    <div class="invalid-feedback"><?= e($errors['delivery_address'] ?? 'Delivery address is required.') ?></div>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="delivery_city">City / Municipality <span class="text-danger">*</span></label>
                    <select class="form-select <?= isset($errors['delivery_city']) ? 'is-invalid' : '' ?>" id="delivery_city" name="delivery_city" required>
                      <?php $selCity = old('delivery_city', $me['cust_city'] ?: ($me['city'] ?? '')); ?>
                      <?php foreach (['Lapu-Lapu City', 'Mandaue City', 'Cebu City', 'Consolacion', 'Liloan', 'Cordova', 'Other nearby area'] as $city): ?>
                        <option value="<?= e($city) ?>" <?= $selCity === $city ? 'selected' : '' ?>><?= e($city) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback"><?= e($errors['delivery_city'] ?? 'City is required.') ?></div>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="notes">Delivery notes <span class="text-muted small">(optional)</span></label>
                    <input type="text" class="form-control" id="notes" name="notes" value="<?= e(old('notes')) ?>" placeholder="Landmark, gate, preferred time…">
                  </div>
                </div>
              </div>
            </div>

            <div class="card border-0 shadow-sm">
              <div class="card-header"><i class="bi bi-credit-card me-2"></i>Payment method</div>
              <div class="card-body">
                <div class="row g-2">
                  <?php foreach (PAYMENT_METHODS as $val => $label): ?>
                    <div class="col-sm-6">
                      <input type="radio" class="btn-check" name="payment_method" id="pm_<?= $val ?>" value="<?= $val ?>" <?= old('payment_method', 'cash') === $val ? 'checked' : '' ?>>
                      <label class="btn btn-outline-primary w-100 text-start py-2" for="pm_<?= $val ?>">
                        <i class="bi <?= [
                          'cash' => 'bi-cash-coin', 'bank_transfer' => 'bi-bank', 'check' => 'bi-file-earmark-check', 'gcash' => 'bi-phone'
                        ][$val] ?> me-2"></i><?= e($label) ?>
                      </label>
                    </div>
                  <?php endforeach; ?>
                </div>
                <p class="small text-muted mb-0 mt-3">
                  <i class="bi bi-info-circle me-1"></i>No online payment gateway is integrated. Our staff will record and verify your payment,
                  and your order status will be updated accordingly.
                </p>
              </div>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
              <div class="card-header"><i class="bi bi-bag-check me-2"></i>Order summary</div>
              <div class="card-body">
                <div class="table-responsive mb-3">
                  <table class="table table-sm mb-0">
                    <tbody>
                      <?php foreach ($lines as $l): ?>
                        <tr>
                          <td>
                            <span class="d-block fw-medium"><?= e($l['name']) ?></span>
                            <span class="text-muted small"><?= (int)$l['quantity'] ?> <?= e($l['unit']) ?> × <?= money($l['unit_price']) ?></span>
                          </td>
                          <td class="text-end text-nowrap fw-semibold"><?= money((float)$l['unit_price'] * (int)$l['quantity']) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
                <dl class="row mb-0 small">
                  <dt class="col-7 fw-normal text-muted">Subtotal</dt>
                  <dd class="col-5 text-end fw-semibold"><?= money($subtotal) ?></dd>
                  <dt class="col-7 fw-normal text-muted">VAT (<?= number_format(TAX_RATE * 100, 0) ?>%)</dt>
                  <dd class="col-5 text-end"><?= money($tax) ?></dd>
                  <dt class="col-7 fw-normal text-muted">Delivery fee</dt>
                  <dd class="col-5 text-end"><?= $shipping > 0 ? money($shipping) : '<span class="text-success">Free</span>' ?></dd>
                </dl>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <span class="fw-semibold">Total payable</span>
                  <span class="product-price h4 mb-0"><?= money($total) ?></span>
                </div>
                <div class="form-check mb-3">
                  <input class="form-check-input <?= isset($errors['agree']) ? 'is-invalid' : '' ?>" type="checkbox" id="agree" name="agree" value="1" required>
                  <label class="form-check-label small" for="agree">I confirm the items, quantities and delivery details are correct.</label>
                  <div class="invalid-feedback">Please confirm your order details.</div>
                </div>
                <div class="d-grid gap-2">
                  <button class="btn btn-warning btn-lg" type="submit"><i class="bi bi-check2-circle me-2"></i>Place order</button>
                  <a class="btn btn-light" href="<?= url('cart.php') ?>">Back to cart</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
