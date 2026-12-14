<?php
/**
 * Quotation request builder.
 * Customers build a material list (session draft) and submit it for pricing.
 */
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth_check.php';
require_customer();

$userId = auth_id();
$errors = [];

if (!isset($_SESSION['quote_draft']) || !is_array($_SESSION['quote_draft'])) {
    $_SESSION['quote_draft'] = [];
}
$draft = &$_SESSION['quote_draft'];

// ---------- POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_guard();
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'add') {
            $productId = (int)($_POST['product_id'] ?? 0);
            $qty       = max(1, (int)($_POST['quantity'] ?? 1));
            $target    = ($_POST['target_price'] ?? '') !== '' ? (float)$_POST['target_price'] : null;

            $stmt = $pdo->prepare('SELECT id, name FROM products WHERE id = ? AND status = "active"');
            $stmt->execute([$productId]);
            $product = $stmt->fetch();
            if (!$product) {
                set_flash('danger', 'That product is not available for quotation.');
            } else {
                if (isset($draft[$productId])) {
                    $draft[$productId]['quantity'] += $qty;
                    if ($target !== null) $draft[$productId]['target_price'] = $target;
                } else {
                    $draft[$productId] = ['quantity' => $qty, 'target_price' => $target];
                }
                set_flash('success', $product['name'] . ' was added to your quotation request.');
            }
        } elseif ($action === 'update') {
            foreach ((array)($_POST['quantity'] ?? []) as $pid => $qty) {
                $pid = (int)$pid;
                if (!isset($draft[$pid])) continue;
                $q = max(1, (int)$qty);
                $draft[$pid]['quantity'] = $q;
                if (isset($_POST['target_price'][$pid]) && $_POST['target_price'][$pid] !== '') {
                    $draft[$pid]['target_price'] = (float)$_POST['target_price'][$pid];
                }
            }
            set_flash('success', 'Quotation list updated.');
        } elseif ($action === 'remove') {
            $pid = (int)($_POST['product_id'] ?? 0);
            unset($draft[$pid]);
            set_flash('success', 'Item removed from your quotation request.');
        } elseif ($action === 'clear') {
            $draft = [];
            set_flash('success', 'Quotation request cleared.');
        } elseif ($action === 'submit') {
            $contactPhone = clean($_POST['contact_phone'] ?? '', 30);
            $deliveryCity = clean($_POST['delivery_city'] ?? '', 100);
            $message      = clean($_POST['message'] ?? '', 1000);

            if (!$draft)                          $errors['general'] = 'Add at least one product to your quotation request.';
            if (!valid_phone($contactPhone))      $errors['contact_phone'] = 'Enter a valid contact number.';
            if ($deliveryCity === '')             $errors['delivery_city'] = 'Select the project location / city.';

            if (!$errors) {
                $ids = array_map('intval', array_keys($draft));
                $in  = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $pdo->prepare("SELECT id, name, unit, price FROM products WHERE id IN ($in) AND status = 'active'");
                $stmt->execute($ids);
                $products = [];
                foreach ($stmt->fetchAll() as $p) { $products[(int)$p['id']] = $p; }

                if (!$products) {
                    $errors['general'] = 'None of the selected products are available anymore.';
                } else {
                    $pdo->beginTransaction();
                    $quotationNumber = generate_number($pdo, 'quotations', 'quotation_number', 'QT');

                    $pdo->prepare('INSERT INTO quotations (quotation_number, user_id, status, contact_phone, delivery_city, message)
                                   VALUES (?,?,"Pending",?,?,?)')
                        ->execute([$quotationNumber, $userId, $contactPhone, $deliveryCity, $message ?: null]);
                    $quotationId = (int)$pdo->lastInsertId();

                    $itemStmt = $pdo->prepare('INSERT INTO quotation_items (quotation_id, product_id, product_name, unit, quantity, target_price)
                                               VALUES (?,?,?,?,?,?)');
                    foreach ($draft as $pid => $row) {
                        if (!isset($products[(int)$pid])) continue;
                        $itemStmt->execute([
                            $quotationId, (int)$pid, $products[(int)$pid]['name'], $products[(int)$pid]['unit'],
                            (int)$row['quantity'], $row['target_price'] ?? null,
                        ]);
                    }
                    $pdo->commit();

                    $draft = [];
                    notify_admins($pdo, 'quotation', 'New quotation request ' . $quotationNumber,
                        auth_name() . ' requested pricing for ' . count($products) . ' item(s) for ' . $deliveryCity . '.',
                        'admin/quotations/view.php?id=' . $quotationId);

                    set_flash('success', 'Quotation request ' . $quotationNumber . ' submitted. Our sales team will review it shortly.');
                    redirect('customer/quotation-view.php?id=' . $quotationId);
                }
            }
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errors['general'] = APP_ENV === 'development' ? $ex->getMessage() : 'Unable to process your quotation request.';
    }

    // Post/Redirect/Get for the draft mutations (submit redirects on its own).
    if (!$errors) {
        redirect('quotation.php');
    }
}

// ---------- Page data ----------
$lines = [];
if ($draft) {
    $ids = array_map('intval', array_keys($draft));
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT p.id, p.name, p.sku, p.unit, p.price, p.image, p.slug, p.status, c.name AS category
                           FROM products p JOIN categories c ON c.id = p.category_id
                           WHERE p.id IN ($in)");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $p) {
        $p['quantity']     = (int)$draft[(int)$p['id']]['quantity'];
        $p['target_price'] = $draft[(int)$p['id']]['target_price'] ?? null;
        $lines[] = $p;
    }
}

$products = $pdo->query('SELECT p.id, p.name, p.sku, p.unit, p.price, c.name AS category
                         FROM products p JOIN categories c ON c.id = p.category_id
                         WHERE p.status = "active" ORDER BY c.name, p.name')->fetchAll();

$stmt = $pdo->prepare('SELECT u.phone, u.city, c.delivery_address, c.city AS cust_city FROM users u
                       LEFT JOIN customers c ON c.user_id = u.id WHERE u.id = ?');
$stmt->execute([$userId]);
$me = $stmt->fetch() ?: [];

$page_title = 'Request a Quotation | ' . APP_NAME;
$active_nav = 'quotation';
require_once __DIR__ . '/includes/header.php';
?>
<section class="section-sm bg-soft border-bottom">
  <div class="container-xxl">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-1 small">
        <li class="breadcrumb-item"><a href="<?= url('index.php') ?>">Home</a></li>
        <li class="breadcrumb-item active">Request a quotation</li>
      </ol>
    </nav>
    <h2 class="mb-1">Request a quotation</h2>
    <p class="text-muted mb-0">Build your material list and our sales team will reply with official pricing.</p>
  </div>
</section>

<section class="section-sm">
  <div class="container-xxl">
    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-2"></i><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="bi bi-list-check me-2"></i>Items for quotation (<?= count($lines) ?>)</span>
            <?php if ($lines): ?>
              <form method="post" data-confirm="Clear the whole quotation request?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="clear">
                <button class="btn btn-sm btn-link text-danger text-decoration-none" type="submit"><i class="bi bi-trash me-1"></i>Clear</button>
              </form>
            <?php endif; ?>
          </div>

          <?php if (!$lines): ?>
            <div class="card-body">
              <div class="empty-state py-4">
                <i class="bi bi-file-earmark-plus"></i>
                <h5>Your quotation list is empty</h5>
                <p>Add products below, or open any product and choose “Add to quotation”.</p>
              </div>
            </div>
          <?php else: ?>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="update">
              <div class="table-responsive">
                <table class="table table-nsd align-middle mb-0">
                  <thead>
                    <tr>
                      <th>Product</th>
                      <th class="text-end">List price</th>
                      <th style="width:130px">Quantity</th>
                      <th style="width:140px">Target price</th>
                      <th></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($lines as $l): ?>
                      <tr>
                        <td>
                          <div class="d-flex align-items-center gap-2">
                            <img class="table-thumb" src="<?= e(product_image($l['image'])) ?>" alt="<?= e($l['name']) ?>">
                            <div>
                              <span class="fw-semibold d-block"><?= e($l['name']) ?></span>
                              <span class="text-muted small"><?= e($l['category']) ?> · SKU <?= e($l['sku']) ?></span>
                            </div>
                          </div>
                        </td>
                        <td class="text-end text-nowrap"><?= money($l['price']) ?><br><span class="text-muted small">/<?= e($l['unit']) ?></span></td>
                        <td><input type="number" class="form-control form-control-sm" name="quantity[<?= (int)$l['id'] ?>]" value="<?= (int)$l['quantity'] ?>" min="1"></td>
                        <td><input type="number" step="0.01" class="form-control form-control-sm" name="target_price[<?= (int)$l['id'] ?>]" value="<?= $l['target_price'] !== null ? e((string)$l['target_price']) : '' ?>" placeholder="Optional"></td>
                        <td class="text-end">
                          <button class="btn btn-sm btn-light text-danger" type="submit" form="rm-<?= (int)$l['id'] ?>" title="Remove"><i class="bi bi-trash"></i></button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <div class="card-footer bg-white d-flex justify-content-between">
                <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-arrow-repeat me-1"></i>Update list</button>
                <span class="text-muted small align-self-center">Quotation totals are computed by our staff after review.</span>
              </div>
            </form>
            <?php foreach ($lines as $l): ?>
              <form method="post" id="rm-<?= (int)$l['id'] ?>" class="d-none" data-confirm="Remove <?= e($l['name']) ?> from your quotation?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="product_id" value="<?= (int)$l['id'] ?>">
              </form>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <div class="card border-0 shadow-sm mt-4">
          <div class="card-header"><i class="bi bi-plus-circle me-2"></i>Add a product</div>
          <div class="card-body">
            <form method="post" class="row g-2 align-items-end">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="add">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Product</label>
                <select class="form-select" name="product_id" required>
                  <option value="">Select a product…</option>
                  <?php $lastCat = null; foreach ($products as $p): ?>
                    <?php if ($lastCat !== $p['category']): ?>
                      <?php if ($lastCat !== null) echo '</optgroup>'; ?>
                      <optgroup label="<?= e($p['category']) ?>">
                      <?php $lastCat = $p['category']; ?>
                    <?php endif; ?>
                    <option value="<?= (int)$p['id'] ?>"><?= e($p['name']) ?> — <?= money($p['price']) ?>/<?= e($p['unit']) ?></option>
                  <?php endforeach; ?>
                  <?php if ($lastCat !== null) echo '</optgroup>'; ?>
                </select>
              </div>
              <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold">Qty</label>
                <input type="number" class="form-control" name="quantity" value="1" min="1">
              </div>
              <div class="col-6 col-md-2">
                <label class="form-label small fw-semibold">Target ₱</label>
                <input type="number" step="0.01" class="form-control" name="target_price" placeholder="Optional">
              </div>
              <div class="col-md-2 d-grid">
                <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i></button>
              </div>
            </form>
            <p class="small text-muted mb-0 mt-3">
              Looking for something not listed? Mention it in the message box and our team will source it for you.
            </p>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card border-0 shadow-sm sticky-lg-top" style="top:96px">
          <div class="card-header"><i class="bi bi-send me-2"></i>Submit request</div>
          <div class="card-body">
            <form method="post" class="needs-validation" novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="submit">

              <div class="mb-3">
                <label class="form-label" for="contact_phone">Contact number <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= isset($errors['contact_phone']) ? 'is-invalid' : '' ?>" id="contact_phone" name="contact_phone"
                       value="<?= e(old('contact_phone', $me['phone'] ?? '')) ?>" required>
                <div class="invalid-feedback"><?= e($errors['contact_phone'] ?? 'Enter a valid contact number.') ?></div>
              </div>

              <div class="mb-3">
                <label class="form-label" for="delivery_city">Project location <span class="text-danger">*</span></label>
                <select class="form-select <?= isset($errors['delivery_city']) ? 'is-invalid' : '' ?>" id="delivery_city" name="delivery_city" required>
                  <?php $sel = old('delivery_city', $me['cust_city'] ?: ($me['city'] ?? '')); ?>
                  <?php foreach (['Lapu-Lapu City', 'Mandaue City', 'Cebu City', 'Consolacion', 'Liloan', 'Cordova', 'Other nearby area'] as $city): ?>
                    <option value="<?= e($city) ?>" <?= $sel === $city ? 'selected' : '' ?>><?= e($city) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback"><?= e($errors['delivery_city'] ?? 'Select the project location.') ?></div>
              </div>

              <div class="mb-3">
                <label class="form-label" for="message">Message / project details</label>
                <textarea class="form-control" id="message" name="message" rows="4" placeholder="Project timeline, delivery preference, special requirements…"><?= e(old('message')) ?></textarea>
              </div>

              <div class="d-grid gap-2">
                <button class="btn btn-warning btn-lg" type="submit" <?= $lines ? '' : 'disabled' ?>>
                  <i class="bi bi-send me-2"></i>Submit quotation request
                </button>
                <a class="btn btn-light" href="<?= url('customer/quotations.php') ?>">View my quotations</a>
              </div>
              <?php if (!$lines): ?>
                <p class="small text-muted mb-0 mt-2"><i class="bi bi-info-circle me-1"></i>Add at least one product to submit.</p>
              <?php endif; ?>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
