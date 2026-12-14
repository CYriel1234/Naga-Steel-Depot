<?php
/**
 * Homepage – trust-focused company profile.
 * Sections: Hero → About → Why Choose Us → Products Overview
 *           → Service Areas → How It Works → Contact
 */
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

/* About section — use the dedicated steel depot interior photograph */
$product_about_img = asset('images/about-steel-depot.jpg');

/* Product categories for the overview section */
$categories = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = "active") AS product_count
     FROM categories c WHERE c.status = "active" ORDER BY c.name'
)->fetchAll();

/* Live catalog stats for the hero */
$stats = [
    'products'   => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE status = "active"')->fetchColumn(),
    'categories' => count($categories),
    'orders'     => (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
];

$page_title       = APP_NAME . ' | Trusted Steel Products Supplier in Cebu';
$meta_description = 'Naga Steel Depot is your trusted steel products supplier in Lapu-Lapu City and Mandaue City, Cebu. Rebars, structural steel, steel pipes, plates and sheets.';
$active_nav       = 'home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- ============================================================
     SECTION 1: HERO — Company Introduction
     ============================================================ -->
<section class="hero hero-home" id="home">
  <div class="container-xxl">
    <div class="row align-items-center g-5">
      <div class="col-lg-7">

        <span class="hero-chip mb-3">
          <i class="bi bi-geo-alt-fill"></i>
          Lapu-Lapu City &amp; Mandaue City, Cebu
        </span>

        <h1>Your Trusted Source for Quality Steel Products</h1>

        <p class="lead mt-3">
          Naga Steel Depot specializes in supplying quality steel products for
          residential, commercial, and industrial projects. We are committed to
          providing reliable steel product information, dependable customer
          service, and accessible product availability across Lapu-Lapu City,
          Mandaue City, and nearby Cebu areas.
        </p>

        <div class="d-flex flex-wrap gap-3 mt-4">
          <a class="btn btn-warning btn-lg px-4" href="#about">
            <i class="bi bi-info-circle me-2"></i>Learn More About Us
          </a>
          <a class="btn btn-outline-light btn-lg px-4" href="<?= url('products.php') ?>">
            <i class="bi bi-grid me-2"></i>Explore Our Products
          </a>
          <?php if (is_customer()): ?>
            <a class="btn btn-primary btn-lg px-4" href="<?= url('quotation.php') ?>">
              <i class="bi bi-file-earmark-text me-2"></i>Request a Quote
            </a>
          <?php endif; ?>
        </div>

      </div>
      <div class="col-lg-5">
        <div class="hero-stats row g-3">
          <div class="col-6">
            <div class="hero-stat-box">
              <div class="hero-stat-value"><?= number_format($stats['products']) ?>+</div>
              <div class="hero-stat-label">Products Available</div>
            </div>
          </div>
          <div class="col-6">
            <div class="hero-stat-box">
              <div class="hero-stat-value"><?= (int)$stats['categories'] ?></div>
              <div class="hero-stat-label">Product Categories</div>
            </div>
          </div>
          <div class="col-6">
            <div class="hero-stat-box">
              <div class="hero-stat-value">2</div>
              <div class="hero-stat-label">Branch Locations</div>
            </div>
          </div>
          <div class="col-6">
            <div class="hero-stat-box">
              <div class="hero-stat-value">3+</div>
              <div class="hero-stat-label">Delivery Areas</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     SECTION 2: ABOUT NAGA STEEL DEPOT
     ============================================================ -->
<section class="section-sm about-section" id="about">
  <div class="container-xxl">
    <div class="row g-4 align-items-center">

      <!-- LEFT: image ~40% -->
      <div class="col-lg-5">
        <div class="about-img-box">
          <img src="<?= e($product_about_img) ?>"
               onerror="this.onerror=null;this.src='<?= asset('images/placeholder.svg') ?>';"
               alt="Naga Steel Depot interior — organized steel products on storage racks"
               class="about-depot-img">
          <div class="about-img-label">
            <i class="bi bi-patch-check-fill text-warning me-2"></i>
            <span class="fw-semibold text-white" style="font-size:.85rem">Trusted Steel Supplier</span>
          </div>
        </div>
      </div>

      <!-- RIGHT: text ~60% -->
      <div class="col-lg-7">
        <span class="eyebrow">Who We Are</span>
        <h2 class="mb-2">About Naga Steel Depot</h2>
        <p class="text-muted mb-2" style="font-size:.92rem">
          Naga Steel Depot is a trusted supplier of steel and construction materials serving
          contractors, builders, businesses, and homeowners in Lapu-Lapu City, Mandaue City,
          and surrounding areas in Cebu.
        </p>
        <p class="text-muted mb-3" style="font-size:.92rem">
          We offer reinforcing bars, structural steel, pipes, plates, and roofing materials
          to support residential, commercial, and industrial construction projects. Our goal
          is to make purchasing materials more convenient through reliable product information,
          transparent stock availability, and accessible online ordering.
        </p>

        <!-- Commitment highlight -->
        <div class="about-commitment-block mb-3">
          <div class="d-flex align-items-start gap-3">
            <span class="about-commitment-icon flex-shrink-0">
              <i class="bi bi-shield-check-fill"></i>
            </span>
            <div>
              <h6 class="fw-semibold mb-1" style="font-size:.88rem">Our Commitment</h6>
              <p class="text-muted mb-0" style="font-size:.82rem">
                Dependable products, accurate inventory information, and responsive customer
                service to help customers find the right materials for their projects.
              </p>
            </div>
          </div>
        </div>

        <div class="row g-2">
          <div class="col-sm-6">
            <div class="about-info-item about-info-item-sm">
              <i class="bi bi-truck text-primary flex-shrink-0"></i>
              <div>
                <div class="fw-semibold" style="font-size:.88rem">Delivery Service</div>
                <div class="text-muted" style="font-size:.8rem">Lapu-Lapu, Mandaue &amp; nearby Cebu</div>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="about-info-item about-info-item-sm">
              <i class="bi bi-clock text-primary flex-shrink-0"></i>
              <div>
                <div class="fw-semibold" style="font-size:.88rem">Business Hours</div>
                <div class="text-muted" style="font-size:.8rem">Monday – Saturday, 7:00 AM – 6:00 PM</div>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="about-info-item about-info-item-sm">
              <i class="bi bi-telephone text-primary flex-shrink-0"></i>
              <div>
                <div class="fw-semibold" style="font-size:.88rem">Lapu-Lapu Branch</div>
                <div class="text-muted" style="font-size:.8rem">
                  <a href="tel:<?= e(BRANCH_LAPULAPU_TEL) ?>" class="text-muted"><?= e(BRANCH_LAPULAPU_PHONE) ?></a>
                  &middot;
                  <a href="mailto:<?= e(BRANCH_LAPULAPU_EMAIL) ?>" class="text-muted"><?= e(BRANCH_LAPULAPU_EMAIL) ?></a>
                </div>
              </div>
            </div>
          </div>
          <div class="col-sm-6">
            <div class="about-info-item about-info-item-sm">
              <i class="bi bi-telephone text-primary flex-shrink-0"></i>
              <div>
                <div class="fw-semibold" style="font-size:.88rem">Mandaue Branch</div>
                <div class="text-muted" style="font-size:.8rem">
                  <a href="tel:<?= e(BRANCH_MANDAUE_TEL) ?>" class="text-muted"><?= e(BRANCH_MANDAUE_PHONE) ?></a>
                  &middot;
                  <a href="mailto:<?= e(BRANCH_MANDAUE_EMAIL) ?>" class="text-muted"><?= e(BRANCH_MANDAUE_EMAIL) ?></a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div><!-- /col-lg-7 -->

    </div><!-- /row -->
  </div>
</section>

<!-- ============================================================
     SECTION 3: WHY CHOOSE US
     ============================================================ -->
<section class="section bg-soft" id="why-us">
  <div class="container-xxl">
    <div class="section-head text-center mx-auto" style="max-width:640px">
      <span class="eyebrow">Why Choose Us</span>
      <h2>What we stand for</h2>
      <p class="text-muted mb-0">
        We understand that construction projects depend on reliable materials and
        dependable suppliers. Here is what Naga Steel Depot brings to every transaction.
      </p>
    </div>

    <div class="row g-4 mt-2">
      <div class="col-md-6 col-lg-4">
        <div class="why-card">
          <span class="why-icon"><i class="bi bi-patch-check-fill"></i></span>
          <h5>Quality-Focused Products</h5>
          <p class="text-muted mb-0">
            We provide steel products suited for residential, commercial,
            and industrial applications, with clear product specifications to help
            customers select the right material.
          </p>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="why-card">
          <span class="why-icon"><i class="bi bi-headset"></i></span>
          <h5>Accessible Customer Support</h5>
          <p class="text-muted mb-0">
            Our team is reachable by phone, email, and Facebook messenger during business
            hours. Customers can inquire about products, check stock, and get assistance
            with their orders.
          </p>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="why-card">
          <span class="why-icon"><i class="bi bi-eye"></i></span>
          <h5>Transparent Product Information</h5>
          <p class="text-muted mb-0">
            Product descriptions, specifications, dimensions, and live stock counts are
            available online. No guesswork — you see exactly what is available before
            placing an order or requesting a quotation.
          </p>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="why-card">
          <span class="why-icon"><i class="bi bi-geo-alt-fill"></i></span>
          <h5>Local Service Coverage</h5>
          <p class="text-muted mb-0">
            Operating in Lapu-Lapu City and Mandaue City, Cebu, we deliver to nearby
            areas including Consolacion, Liloan, Cordova, and other accessible locations
            within our service range.
          </p>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="why-card">
          <span class="why-icon"><i class="bi bi-boxes"></i></span>
          <h5>Live Inventory Management</h5>
          <p class="text-muted mb-0">
            Our inventory is updated in real-time. When you browse our catalog, the
            stock quantities shown reflect actual availability, reducing the risk of
            ordering items that are out of stock.
          </p>
        </div>
      </div>
      <div class="col-md-6 col-lg-4">
        <div class="why-card">
          <span class="why-icon"><i class="bi bi-truck"></i></span>
          <h5>Coordinated Delivery</h5>
          <p class="text-muted mb-0">
            From order confirmation to site delivery, we coordinate logistics to get
            your materials where they need to be. Order tracking is available for
            registered customers through their account portal.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     SECTION 4: PRODUCTS & SERVICES OVERVIEW
     ============================================================ -->
<section class="section" id="products-overview">
  <div class="container-xxl">
    <div class="row g-4 align-items-end mb-4">
      <div class="col-lg-8">
        <span class="eyebrow">What We Supply</span>
        <h2>Products &amp; Services</h2>
        <p class="text-muted mb-0">
          Naga Steel Depot carries a comprehensive range of steel products.
          Below are our main product categories, each
          stocked and priced from live inventory.
        </p>
      </div>
      <div class="col-lg-4 text-lg-end">
        <a class="btn btn-primary px-4" href="<?= url('products.php') ?>">
          <i class="bi bi-grid me-2"></i>View Full Catalog
        </a>
      </div>
    </div>

    <div class="row g-3">
      <?php foreach ($categories as $c): ?>
        <div class="col-6 col-md-4 col-xl-2">
          <a class="category-card text-center" href="<?= url('products.php?category=' . urlencode($c['slug'])) ?>">
            <span class="cat-icon mx-auto"><i class="bi <?= e(category_icon($c['name'])) ?>"></i></span>
            <h6 class="mt-2 mb-1"><?= e($c['name']) ?></h6>
            <p class="mb-0"><?= (int)$c['product_count'] ?> product<?= (int)$c['product_count'] === 1 ? '' : 's' ?></p>
          </a>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- Service highlights row -->
    <div class="row g-4 mt-3">
      <div class="col-lg-4">
        <div class="service-highlight-card">
          <i class="bi bi-box-seam service-highlight-icon"></i>
          <h6>Live Stock Visibility</h6>
          <p class="text-muted small mb-0">
            Product quantities are pulled directly from our inventory database.
            Prices and availability are current as of your visit.
          </p>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="service-highlight-card">
          <i class="bi bi-file-earmark-text service-highlight-icon"></i>
          <h6>Project Quotations</h6>
          <p class="text-muted small mb-0">
            Registered customers can submit material lists for bulk project pricing.
            Our team reviews each request and responds with an official quotation.
          </p>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="service-highlight-card">
          <i class="bi bi-receipt service-highlight-icon"></i>
          <h6>Order Tracking</h6>
          <p class="text-muted small mb-0">
            Customers can track their orders from placement through confirmation,
            processing, dispatch, and delivery through the customer portal.
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     SECTION 5: SERVICE AREAS
     ============================================================ -->
<section class="section bg-soft" id="service-areas">
  <div class="container-xxl">
    <div class="section-head text-center mx-auto mb-5" style="max-width:580px">
      <span class="eyebrow">Where We Operate</span>
      <h2>Service Areas</h2>
      <p class="text-muted mb-0">
        Naga Steel Depot delivers to Lapu-Lapu City, Mandaue City, and
        nearby Cebu areas. We have two branch locations to serve you.
      </p>
    </div>

    <div class="row g-4 justify-content-center">
      <!-- Branch 1: Mandaue -->
      <div class="col-md-6 col-lg-4">
        <div class="branch-info-card">
          <div class="branch-info-header">
            <span class="branch-info-icon"><i class="bi bi-building"></i></span>
            <h5 class="mb-0">Mandaue Branch</h5>
          </div>
          <ul class="branch-info-list">
            <li><i class="bi bi-geo-alt-fill"></i><span>Mandaue City, Cebu</span></li>
            <li><i class="bi bi-telephone-fill"></i>
              <a href="tel:<?= e(BRANCH_MANDAUE_TEL) ?>"><?= e(BRANCH_MANDAUE_PHONE) ?></a>
            </li>
            <li><i class="bi bi-envelope-fill"></i>
              <a href="mailto:<?= e(BRANCH_MANDAUE_EMAIL) ?>"><?= e(BRANCH_MANDAUE_EMAIL) ?></a>
            </li>
            <li><i class="bi bi-facebook"></i>
              <a href="https://www.facebook.com/naga.steel.mandaue"
                 target="_blank" rel="noopener noreferrer">
                facebook.com/naga.steel.mandaue
              </a>
            </li>
            <li><i class="bi bi-clock-fill"></i><span>Mon–Sat, 7:00 AM – 6:00 PM</span></li>
          </ul>
          <a href="https://www.facebook.com/naga.steel.mandaue"
             target="_blank" rel="noopener noreferrer"
             class="btn btn-primary w-100 mt-3">
            <i class="bi bi-facebook me-2"></i>Message on Facebook
          </a>
        </div>
      </div>

      <!-- Branch 2: Lapu-Lapu -->
      <div class="col-md-6 col-lg-4">
        <div class="branch-info-card">
          <div class="branch-info-header">
            <span class="branch-info-icon"><i class="bi bi-building"></i></span>
            <h5 class="mb-0">Lapu-Lapu Branch</h5>
          </div>
          <ul class="branch-info-list">
            <li><i class="bi bi-geo-alt-fill"></i><span>Lapu-Lapu City, Cebu</span></li>
            <li><i class="bi bi-telephone-fill"></i>
              <a href="tel:<?= e(BRANCH_LAPULAPU_TEL) ?>"><?= e(BRANCH_LAPULAPU_PHONE) ?></a>
            </li>
            <li><i class="bi bi-envelope-fill"></i>
              <a href="mailto:<?= e(BRANCH_LAPULAPU_EMAIL) ?>"><?= e(BRANCH_LAPULAPU_EMAIL) ?></a>
            </li>
            <li><i class="bi bi-facebook"></i>
              <a href="https://www.facebook.com/mayan.steel"
                 target="_blank" rel="noopener noreferrer">
                facebook.com/mayan.steel
              </a>
            </li>
            <li><i class="bi bi-clock-fill"></i><span>Mon–Sat, 7:00 AM – 6:00 PM</span></li>
          </ul>
          <a href="https://www.facebook.com/mayan.steel"
             target="_blank" rel="noopener noreferrer"
             class="btn btn-primary w-100 mt-3">
            <i class="bi bi-facebook me-2"></i>Message on Facebook
          </a>
        </div>
      </div>

      <!-- Delivery coverage -->
      <div class="col-lg-4">
        <div class="branch-info-card delivery-coverage-card">
          <div class="branch-info-header">
            <span class="branch-info-icon"><i class="bi bi-truck"></i></span>
            <h5 class="mb-0">Delivery Coverage</h5>
          </div>
          <p class="text-muted small mb-3">
            We currently deliver to the following areas in Cebu:
          </p>
          <div class="coverage-tags">
            <span class="coverage-tag"><i class="bi bi-check-circle-fill me-1"></i>Lapu-Lapu City</span>
            <span class="coverage-tag"><i class="bi bi-check-circle-fill me-1"></i>Mandaue City</span>
            <span class="coverage-tag"><i class="bi bi-check-circle-fill me-1"></i>Cebu City</span>
            <span class="coverage-tag"><i class="bi bi-check-circle-fill me-1"></i>Consolacion</span>
            <span class="coverage-tag"><i class="bi bi-check-circle-fill me-1"></i>Liloan</span>
            <span class="coverage-tag"><i class="bi bi-check-circle-fill me-1"></i>Cordova</span>
            <span class="coverage-tag text-muted"><i class="bi bi-info-circle me-1"></i>Other nearby areas (inquire)</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     SECTION 6: HOW IT WORKS / CUSTOMER ASSURANCE
     ============================================================ -->
<section class="section" id="how-it-works">
  <div class="container-xxl">
    <div class="section-head text-center mx-auto mb-5" style="max-width:580px">
      <span class="eyebrow">Customer Assurance</span>
      <h2>How it works</h2>
      <p class="text-muted mb-0">
        Getting the steel materials you need is straightforward.
        Here is what to expect when working with Naga Steel Depot.
      </p>
    </div>

    <div class="row g-4 align-items-stretch how-steps-grid">
      <div class="col-12 <?= !is_logged_in() ? 'col-md-4 col-lg-4' : 'col-md-6 col-lg-3' ?>">
        <div class="how-step">
          <div class="how-step-num">1</div>
          <h6>Browse the Catalog</h6>
          <p class="text-muted small mb-0">
            Explore available steel products by category. View specifications,
            dimensions, and live stock quantities before you decide.
          </p>
        </div>
      </div>
      <?php if (is_logged_in()): ?>
      <div class="col-12 col-md-6 col-lg-3">
        <div class="how-step">
          <div class="how-step-num">2</div>
          <h6>Create an Account</h6>
          <p class="text-muted small mb-0">
            Register as a customer to access full ordering features, request
            project quotations, and track your deliveries online.
          </p>
        </div>
      </div>
      <?php endif; ?>
      <div class="col-12 <?= !is_logged_in() ? 'col-md-4 col-lg-4' : 'col-md-6 col-lg-3' ?>">
        <div class="how-step">
          <div class="how-step-num"><?= is_logged_in() ? '3' : '2' ?></div>
          <h6>Place an Order or Request a Quote</h6>
          <p class="text-muted small mb-0">
            Add items to your cart for direct ordering, or build a material list
            for bulk project pricing. Our team reviews every quotation request.
          </p>
        </div>
      </div>
      <div class="col-12 <?= !is_logged_in() ? 'col-md-4 col-lg-4' : 'col-md-6 col-lg-3' ?>">
        <div class="how-step how-step-last">
          <div class="how-step-num"><?= is_logged_in() ? '4' : '3' ?></div>
          <h6>Delivery Coordination</h6>
          <p class="text-muted small mb-0">
            After order confirmation, we arrange delivery to your site. Track
            your order status through your customer account from dispatch to arrival.
          </p>
        </div>
      </div>
    </div>

    <!-- Customer assurance panel — replaces the personalised "Welcome back" greeting -->
    <div class="row justify-content-center mt-5">
      <div class="col-lg-10">
        <div class="assurance-panel">
          <div class="row g-4">
            <div class="col-md-4">
              <div class="assurance-item">
                <span class="assurance-icon"><i class="bi bi-shield-check"></i></span>
                <h6>Quality-Checked Products</h6>
                <p class="text-muted small mb-0">All steel products in our catalog meet standard specifications. What you see online reflects actual stock available at our branches.</p>
              </div>
            </div>
            <div class="col-md-4">
              <div class="assurance-item">
                <span class="assurance-icon"><i class="bi bi-graph-up-arrow"></i></span>
                <h6>Live Inventory Visibility</h6>
                <p class="text-muted small mb-0">Stock quantities are updated in real time. No guesswork — browse, check availability, and order with confidence.</p>
              </div>
            </div>
            <div class="col-md-4">
              <div class="assurance-item">
                <span class="assurance-icon"><i class="bi bi-headset"></i></span>
                <h6>Dedicated Order Support</h6>
                <p class="text-muted small mb-0">Our sales team reviews every order and quotation request personally. Contact us by phone, email, or Facebook Messenger.</p>
              </div>
            </div>
          </div>
          <?php if (!is_logged_in()): ?>
          <div class="assurance-cta-row">
            <a class="btn btn-warning btn-lg px-4" href="<?= url('auth/register.php') ?>">
              <i class="bi bi-person-plus me-2"></i>Create an Account
            </a>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============================================================
     SECTION 7: CONTACT & SUPPORT
     ============================================================ -->
<section class="section bg-soft" id="contact">
  <div class="container-xxl">
    <div class="section-head text-center mx-auto mb-5" style="max-width:560px">
      <span class="eyebrow">Get In Touch</span>
      <h2>Contact &amp; Customer Support</h2>
      <p class="text-muted mb-0">
        Have questions about our products, pricing, or delivery? Reach out through
        any of the channels below and our team will assist you.
      </p>
    </div>

    <div class="row g-4 justify-content-center">

      <!-- Lapu-Lapu Branch -->
      <div class="col-md-6 col-lg-3">
        <div class="contact-info-card">
          <span class="contact-icon contact-icon-blue">
            <i class="bi bi-telephone-fill"></i>
          </span>
          <h6>Lapu-Lapu Branch</h6>
          <p class="text-muted small mb-2">Lapu-Lapu City, Cebu</p>
          <a href="tel:<?= e(BRANCH_LAPULAPU_TEL) ?>" class="contact-link fw-semibold d-block">
            <i class="bi bi-telephone me-1"></i><?= e(BRANCH_LAPULAPU_PHONE) ?>
          </a>
          <a href="mailto:<?= e(BRANCH_LAPULAPU_EMAIL) ?>" class="contact-link fw-semibold d-block mt-1">
            <i class="bi bi-envelope me-1"></i><?= e(BRANCH_LAPULAPU_EMAIL) ?>
          </a>
          <p class="text-muted small mt-2 mb-0">Mon–Sat, 7:00 AM – 6:00 PM</p>
        </div>
      </div>

      <!-- Mandaue Branch -->
      <div class="col-md-6 col-lg-3">
        <div class="contact-info-card">
          <span class="contact-icon contact-icon-orange">
            <i class="bi bi-telephone-fill"></i>
          </span>
          <h6>Mandaue Branch</h6>
          <p class="text-muted small mb-2">Mandaue City, Cebu</p>
          <a href="tel:<?= e(BRANCH_MANDAUE_TEL) ?>" class="contact-link fw-semibold d-block">
            <i class="bi bi-telephone me-1"></i><?= e(BRANCH_MANDAUE_PHONE) ?>
          </a>
          <a href="mailto:<?= e(BRANCH_MANDAUE_EMAIL) ?>" class="contact-link fw-semibold d-block mt-1">
            <i class="bi bi-envelope me-1"></i><?= e(BRANCH_MANDAUE_EMAIL) ?>
          </a>
          <p class="text-muted small mt-2 mb-0">Mon–Sat, 7:00 AM – 6:00 PM</p>
        </div>
      </div>

      <!-- Mandaue Facebook -->
      <div class="col-md-6 col-lg-3">
        <div class="contact-info-card">
          <span class="contact-icon contact-icon-blue">
            <i class="bi bi-facebook"></i>
          </span>
          <h6>Mandaue Branch</h6>
          <p class="text-muted small mb-2">Message us on Facebook</p>
          <a href="https://www.facebook.com/naga.steel.mandaue"
             target="_blank" rel="noopener noreferrer" class="contact-link fw-semibold">
            Naga Steel — Mandaue
            <i class="bi bi-box-arrow-up-right ms-1" style="font-size:.75rem"></i>
          </a>
          <p class="text-muted small mt-1 mb-0">Mandaue City, Cebu</p>
        </div>
      </div>

      <!-- Lapu-Lapu Facebook -->
      <div class="col-md-6 col-lg-3">
        <div class="contact-info-card">
          <span class="contact-icon contact-icon-blue">
            <i class="bi bi-facebook"></i>
          </span>
          <h6>Lapu-Lapu Branch</h6>
          <p class="text-muted small mb-2">Message us on Facebook</p>
          <a href="https://www.facebook.com/mayan.steel"
             target="_blank" rel="noopener noreferrer" class="contact-link fw-semibold">
            Mayan Steel
            <i class="bi bi-box-arrow-up-right ms-1" style="font-size:.75rem"></i>
          </a>
          <p class="text-muted small mt-1 mb-0">Lapu-Lapu City, Cebu</p>
        </div>
      </div>

    </div>

    <!-- Inquiry process note -->
    <div class="row justify-content-center mt-4">
      <div class="col-lg-8">
        <div class="inquiry-note">
          <i class="bi bi-info-circle-fill me-2 text-primary"></i>
          <span>
            <strong>Product Inquiries:</strong> For product availability, pricing, and delivery inquiries,
            reach us by phone, email, or Facebook messenger. Registered customers can also submit a
            formal quotation request through the customer portal.
          </span>
        </div>
      </div>
    </div>

  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
