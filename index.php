<?php
session_start();

// 1) Affiliate tracking (?ref=CODE)
if (!empty($_GET['ref'])) {
    $_SESSION['affiliate_code'] = preg_replace('/[^A-Za-z0-9_-]/', '', $_GET['ref']);
}
$affiliateCode = $_SESSION['affiliate_code'] ?? '';

// 2) Language & Currency
$lang = in_array($_GET['lang'] ?? '', ['en', 'am'], true) ? $_GET['lang'] : ($_SESSION['lang'] ?? 'en');
$_SESSION['lang'] = $lang;

$currency = in_array($_GET['currency'] ?? '', ['ETB', 'USD', 'EUR', 'GBP'], true)
    ? $_GET['currency']
    : ($_SESSION['currency'] ?? 'ETB');
$_SESSION['currency'] = $currency;

$rates = [
    'ETB' => ['symbol' => 'ETB ', 'rate' => 1.0,    'decimals' => 0],
    'USD' => ['symbol' => '$',     'rate' => 0.0082, 'decimals' => 2],
    'EUR' => ['symbol' => '€',     'rate' => 0.0075, 'decimals' => 2],
    'GBP' => ['symbol' => '£',     'rate' => 0.0064, 'decimals' => 2],
];

// 3) Dynamic Canonical Base URL (auto-detects Render/domain)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseUrl = $scheme . '://' . $host;

// 4) Supabase REST API
$supabaseUrl = rtrim(getenv('SUPABASE_URL') ?: 'https://futgnhdazetzmyzpjneb.supabase.co', '/');
$supabaseKey = getenv('SUPABASE_ANON_KEY') ?: '';

$search = trim($_GET['q'] ?? '');
$category = trim($_GET['cat'] ?? 'all');
$products = [];
$source = 'fallback_json';

if ($supabaseKey !== '' && $supabaseKey !== 'YOUR_SUPABASE_ANON_KEY') {
    $query = 'select=id,sku,name,slug,description,price,currency,stock_qty,commission_rate,is_active&is_active=eq.true&order=id.desc';
    if ($search !== '') {
        $query .= '&name=ilike.' . rawurlencode('*' . $search . '*');
    }
    $ch = curl_init($supabaseUrl . '/rest/v1/products?' . $query);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $supabaseKey,
            'Authorization: Bearer ' . $supabaseKey,
            'Accept: application/json',
        ],
    ]);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res !== false && $code >= 200 && $code < 300) {
        $decoded = json_decode($res, true);
        if (is_array($decoded) && !empty($decoded)) {
            $products = $decoded;
            $source = 'supabase';
        }
    }
}

if (empty($products)) {
    $products = [
        [
            'id' => 1,
            'sku' => 'GLB-101',
            'category' => 'kitchen',
            'name' => 'Barista Burr Grinder Pro',
            'name_am' => 'የቡና መፍጫ ማሽን ፕሮ',
            'description' => 'Precision steel burrs, low-retention hopper, global voltage ready.',
            'description_am' => 'ጥራት ያለው የቡና መፍጫ፣ ለቤትና ለካፌ ተስማሚ።',
            'price' => 2500.00,
            'stock_qty' => 18,
            'commission_rate' => 12.0,
            'badge' => 'Bestseller',
            'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'id' => 2,
            'sku' => 'GLB-204',
            'category' => 'tech',
            'name' => 'AeroPulse Smart Watch',
            'name_am' => 'ስማርት ሰዓት (AeroPulse)',
            'description' => 'AMOLED display, GPS tracking, 14-day battery, water resistant.',
            'description_am' => 'የጤና፣ የእንቅስቃሴ እና የGPS መከታተያ ሰዓት።',
            'price' => 1850.00,
            'stock_qty' => 11,
            'commission_rate' => 15.0,
            'badge' => 'Trending',
            'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'id' => 3,
            'sku' => 'GLB-309',
            'category' => 'tech',
            'name' => 'VoltCharge 20K GaN Bank',
            'name_am' => 'ፓወር ባንክ 20,000mAh',
            'description' => '65W PD fast charge for laptops & phones with digital telemetry.',
            'description_am' => 'ፈጣን ቻርጅ የሚደግፍ ባለ ዲጂታል ማሳያ ፓወር ባንክ።',
            'price' => 2100.00,
            'stock_qty' => 6,
            'commission_rate' => 9.5,
            'badge' => 'New',
            'image' => 'https://images.unsplash.com/photo-1609091839311-d5365f9ff1c5?auto=format&fit=crop&w=900&q=80',
        ],
        [
            'id' => 4,
            'sku' => 'GLB-412',
            'category' => 'audio',
            'name' => 'Studio ANC Headphones',
            'name_am' => 'ድምፅ የሚቀንስ ሄድፎን',
            'description' => 'Active noise cancellation, Bluetooth 5.3, 40-hour playback.',
            'description_am' => 'ጥራት ያለው ድምፅና 40 ሰዓት ባትሪ ያለው ሄድፎን።',
            'price' => 3200.00,
            'stock_qty' => 9,
            'commission_rate' => 11.0,
            'badge' => 'Hot',
            'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=80',
        ],
    ];

    if ($search !== '') {
        $products = array_values(array_filter($products, function ($p) use ($search) {
            return stripos($p['name'] . ' ' . ($p['name_am'] ?? '') . ' ' . $p['description'], $search) !== false;
        }));
    }
    if ($category !== 'all') {
        $products = array_values(array_filter($products, function ($p) use ($category) {
            return ($p['category'] ?? 'all') === $category;
        }));
    }
}

// 5) JSON API Feed (?format=json)
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'source' => $source,
        'currency' => $currency,
        'rates' => $rates,
        'affiliate_code' => $affiliateCode ?: null,
        'products' => $products,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// 6) Checkout JSON endpoint (?action=checkout)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'checkout') {
    header('Content-Type: application/json; charset=utf-8');
    $payload = json_decode(file_get_contents('php://input'), true) ?: [];
    echo json_encode([
        'status' => 'accepted',
        'order_ref' => 'ORD-' . strtoupper(bin2hex(random_bytes(3))),
        'affiliate_code' => $affiliateCode ?: null,
        'currency' => $currency,
        'received_items' => count($payload['items'] ?? []),
    ]);
    exit;
}

$i18n = [
    'en' => [
        'brand' => 'NexusGlobal',
        'hero_badge' => 'GLOBAL SHIPPING · MULTI-CURRENCY',
        'hero_title' => 'Global Commerce. Built for Every Screen.',
        'hero_sub' => 'Fast, mobile-first marketplace powered by Supabase REST API with live affiliate tracking.',
        'search_ph' => 'Search products, SKUs...',
        'search_btn' => 'Search',
        'add_cart' => 'Add to Cart',
        'out_stock' => 'Sold Out',
        'cart' => 'Cart',
        'checkout' => 'Checkout (JSON)',
        'commission' => 'Affiliate',
        'all' => 'All',
        'tech' => 'Tech',
        'kitchen' => 'Kitchen',
        'audio' => 'Audio',
        'empty' => 'No products found.',
        'toast_added' => 'Added to cart',
        'footer' => 'Powered by PHP + Docker + Supabase REST API',
    ],
    'am' => [
        'brand' => 'ኔክሰስ ግሎባል',
        'hero_badge' => 'ዓለም አቀፍ መደብር · ባለብዙ ገንዘብ',
        'hero_title' => 'ዓለም አቀፍ ግብይት። ለሁሉም ስክሪን የተዘጋጀ።',
        'hero_sub' => 'ፈጣንና ለሞባይል ምቹ የሆነ መደብር ከSupabase API እና የአፊሊየት ክትትል ጋር።',
        'search_ph' => 'ምርት ወይም SKU ፈልግ...',
        'search_btn' => 'ፈልግ',
        'add_cart' => 'ወደ ጋሪ ጨምር',
        'out_stock' => 'አልቋል',
        'cart' => 'ጋሪ',
        'checkout' => 'ትዕዛዝ ላክ (JSON)',
        'commission' => 'ኮሚሽን',
        'all' => 'ሁሉም',
        'tech' => 'ቴክኖሎጂ',
        'kitchen' => 'ኩሽና',
        'audio' => 'ድምፅ',
        'empty' => 'ምንም ምርት አልተገኘም።',
        'toast_added' => 'ወደ ጋሪ ተጨምሯል',
        'footer' => 'በ PHP + Docker + Supabase የተገነባ',
    ],
][$lang];
?>
<!doctype html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($i18n['brand']) ?> — Global Store</title>
  <meta name="description" content="Global multi-currency e-commerce storefront with affiliate tracking and live JSON catalog.">
  <link rel="canonical" href="<?= htmlspecialchars($baseUrl . '/') ?>">
  <meta property="og:title" content="<?= htmlspecialchars($i18n['brand']) ?>">
  <meta property="og:description" content="Global multi-currency e-commerce storefront powered by Supabase.">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= htmlspecialchars($baseUrl . '/') ?>">
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Store",
    "name": <?= json_encode($i18n['brand']) ?>,
    "url": <?= json_encode($baseUrl . '/') ?>
  }
  </script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root {
      --bg: #070b14;
      --surface: #111827;
      --border: rgba(255,255,255,.09);
      --accent: #38bdf8;
      --accent-2: #22c55e;
    }
    body {
      background:
        radial-gradient(900px circle at 85% -10%, rgba(56,189,248,.22), transparent 60%),
        radial-gradient(700px circle at 10% 15%, rgba(34,197,94,.12), transparent 55%),
        var(--bg);
      color: #f1f5f9;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .glass-nav {
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      background: rgba(7, 11, 20, 0.82);
      border-bottom: 1px solid var(--border);
    }
    .hero {
      background: linear-gradient(135deg, rgba(17,24,39,.92), rgba(15,23,42,.8));
      border: 1px solid var(--border);
      border-radius: 22px;
      animation: fadeUp .65s ease both;
    }
    .cat-pill {
      border: 1px solid var(--border);
      color: #cbd5e1;
      background: rgba(255,255,255,.03);
      transition: all .2s ease;
    }
    .cat-pill:hover, .cat-pill.active {
      background: var(--accent);
      color: #070b14;
      border-color: var(--accent);
      font-weight: 600;
    }
    .product-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 18px;
      overflow: hidden;
      transform: translateY(20px);
      opacity: 0;
      transition: transform .45s cubic-bezier(.22,1,.36,1), opacity .45s ease, box-shadow .25s ease, border-color .25s ease;
    }
    .product-card.is-visible {
      transform: translateY(0);
      opacity: 1;
    }
    .product-card:hover {
      transform: translateY(-6px);
      border-color: rgba(56,189,248,.45);
      box-shadow: 0 20px 40px rgba(0,0,0,.45);
    }
    .product-img-wrap {
      overflow: hidden;
      position: relative;
      height: 210px;
      background: #0f172a;
    }
    .product-img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform .5s ease;
    }
    .product-card:hover .product-img {
      transform: scale(1.06);
    }
    .price-text {
      color: var(--accent-2);
      font-weight: 800;
      font-size: 1.15rem;
    }
    .trust-strip {
      background: rgba(255,255,255,.03);
      border: 1px solid var(--border);
      border-radius: 16px;
    }
    footer {
      margin-top: auto;
      border-top: 1px solid var(--border);
      background: rgba(7,11,20,.7);
    }
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(16px); }
      to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-md navbar-dark glass-nav sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
      <span class="badge text-bg-info">GLOBAL</span>
      <span><?= htmlspecialchars($i18n['brand']) ?></span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navControls">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse justify-content-end mt-2 mt-md-0" id="navControls">
      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($affiliateCode !== ''): ?>
          <span class="badge text-bg-success">REF: <?= htmlspecialchars($affiliateCode) ?></span>
        <?php endif; ?>

        <select id="langSelect" class="form-select form-select-sm bg-dark text-light border-secondary w-auto" aria-label="Language">
          <option value="en" <?= $lang === 'en' ? 'selected' : '' ?>>EN</option>
          <option value="am" <?= $lang === 'am' ? 'selected' : '' ?>>AM</option>
        </select>

        <select id="currencySelect" class="form-select form-select-sm bg-dark text-light border-secondary w-auto" aria-label="Currency">
          <?php foreach (array_keys($rates) as $cur): ?>
            <option value="<?= $cur ?>" <?= $currency === $cur ? 'selected' : '' ?>><?= $cur ?></option>
          <?php endforeach; ?>
        </select>

        <button class="btn btn-info btn-sm fw-semibold" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer">
          <?= htmlspecialchars($i18n['cart']) ?>
          <span id="cartCount" class="badge rounded-pill text-bg-dark ms-1">0</span>
        </button>
      </div>
    </div>
  </div>
</nav>

<main class="container py-4">
  <section class="hero p-4 p-md-5 mb-4">
    <div class="row align-items-center g-4">
      <div class="col-lg-8">
        <span class="badge rounded-pill text-bg-dark border border-info text-info mb-3">
          <?= htmlspecialchars($i18n['hero_badge']) ?>
        </span>
        <h1 class="display-6 fw-bold mb-2"><?= htmlspecialchars($i18n['hero_title']) ?></h1>
        <p class="text-secondary mb-4"><?= htmlspecialchars($i18n['hero_sub']) ?></p>

        <form class="row g-2" method="get" action="index.php">
          <input type="hidden" name="lang" value="<?= htmlspecialchars($lang) ?>">
          <input type="hidden" name="currency" value="<?= htmlspecialchars($currency) ?>">
          <div class="col-8 col-sm-9">
            <input type="search" name="q" class="form-control form-control-lg bg-dark text-light border-secondary"
                   placeholder="<?= htmlspecialchars($i18n['search_ph']) ?>" value="<?= htmlspecialchars($search) ?>">
          </div>
          <div class="col-4 col-sm-3 d-grid">
            <button class="btn btn-info btn-lg fw-semibold" type="submit"><?= htmlspecialchars($i18n['search_btn']) ?></button>
          </div>
        </form>
      </div>
      <div class="col-lg-4 text-lg-end">
        <div class="d-inline-flex flex-column align-items-lg-end gap-2">
          <a href="?format=json&currency=<?= urlencode($currency) ?>" target="_blank" class="btn btn-outline-info btn-sm">
            JSON Catalog API
          </a>
          <div class="small text-secondary">Data source: <code class="text-info"><?= htmlspecialchars($source) ?></code></div>
        </div>
      </div>
    </div>
  </section>

  <!-- Category Pills -->
  <div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach (['all', 'tech', 'kitchen', 'audio'] as $catKey): ?>
      <a href="?cat=<?= $catKey ?>&lang=<?= urlencode($lang) ?>&currency=<?= urlencode($currency) ?>"
         class="btn btn-sm rounded-pill cat-pill <?= $category === $catKey ? 'active' : '' ?>">
        <?= htmlspecialchars($i18n[$catKey]) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Products Grid -->
  <?php if (empty($products)): ?>
    <div class="text-center py-5 text-secondary border border-secondary-subtle rounded-4">
      <?= htmlspecialchars($i18n['empty']) ?>
    </div>
  <?php else: ?>
    <section class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4">
      <?php foreach ($products as $p): ?>
        <?php
          $title = ($lang === 'am' && !empty($p['name_am'])) ? $p['name_am'] : ($p['name'] ?? '');
          $desc  = ($lang === 'am' && !empty($p['description_am'])) ? $p['description_am'] : ($p['description'] ?? '');
          $basePrice = (float)($p['price'] ?? 0);
          $converted = $basePrice * $rates[$currency]['rate'];
          $inStock = (int)($p['stock_qty'] ?? 0) > 0;
          $img = $p['image'] ?? 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=80';
        ?>
        <div class="col">
          <article class="card product-card h-100">
            <div class="product-img-wrap">
              <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($title) ?>" class="product-img" loading="lazy">
              <span class="badge text-bg-primary position-absolute top-0 start-0 m-2">
                <?= htmlspecialchars($p['badge'] ?? ($p['sku'] ?? 'ITEM')) ?>
              </span>
            </div>
            <div class="card-body d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <small class="text-secondary"><?= htmlspecialchars($p['sku'] ?? '') ?></small>
                <small class="text-info"><?= htmlspecialchars($i18n['commission']) ?> <?= htmlspecialchars((string)($p['commission_rate'] ?? 0)) ?>%</small>
              </div>
              <h6 class="card-title fw-bold text-white mb-1"><?= htmlspecialchars($title) ?></h6>
              <p class="card-text text-secondary small flex-grow-1"><?= htmlspecialchars($desc) ?></p>
              <div class="d-flex justify-content-between align-items-center pt-3 mt-2 border-top border-secondary-subtle">
                <div class="price-text">
                  <?= $rates[$currency]['symbol'] . number_format($converted, $rates[$currency]['decimals']) ?>
                </div>
                <button class="btn btn-info btn-sm fw-semibold" <?= $inStock ? '' : 'disabled' ?>
                        onclick='addToCart(<?= json_encode([
                          "sku" => $p["sku"] ?? (string)($p["id"] ?? ""),
                          "name" => $title,
                          "price_etb" => $basePrice
                        ], JSON_UNESCAPED_UNICODE) ?>)'>
                  <?= $inStock ? htmlspecialchars($i18n['add_cart']) : htmlspecialchars($i18n['out_stock']) ?>
                </button>
              </div>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <!-- Trust Strip -->
  <section class="trust-strip p-3 p-md-4 mt-5">
    <div class="row row-cols-1 row-cols-md-3 g-3 text-center">
      <div class="col"><strong class="text-info d-block">4+ Currencies</strong><small class="text-secondary">ETB · USD · EUR · GBP</small></div>
      <div class="col"><strong class="text-success d-block">Affiliate Tracking</strong><small class="text-secondary">Instant ?ref= Attribution</small></div>
      <div class="col"><strong class="text-white d-block">Live JSON API</strong><small class="text-secondary">Supabase REST Powered</small></div>
    </div>
  </section>
</main>

<footer class="py-4 text-center text-secondary small">
  <div class="container">
    © <?= date('Y') ?> <?= htmlspecialchars($i18n['brand']) ?> — <?= htmlspecialchars($i18n['footer']) ?>
  </div>
</footer>

<!-- Offcanvas Cart -->
<div class="offcanvas offcanvas-end text-bg-dark" tabindex="-1" id="cartDrawer">
  <div class="offcanvas-header border-bottom border-secondary">
    <h5 class="offcanvas-title"><?= htmlspecialchars($i18n['cart']) ?></h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column">
    <div id="cartItems" class="vstack gap-2 flex-grow-1"></div>
    <div class="d-flex justify-content-between fw-bold border-top border-secondary pt-2 mt-2">
      <span>Total</span>
      <span id="cartTotal" class="text-success">0</span>
    </div>
    <pre id="checkoutJson" class="bg-black text-success p-2 rounded small mt-2" style="max-height:140px;overflow:auto;">{}</pre>
    <button class="btn btn-success w-100 fw-bold mt-2" onclick="submitCheckout()">
      <?= htmlspecialchars($i18n['checkout']) ?>
    </button>
  </div>
</div>

<!-- Toast -->
<div class="toast-container position-fixed bottom-0 end-0 p-3">
  <div id="cartToast" class="toast text-bg-success border-0" role="alert">
    <div class="d-flex">
      <div class="toast-body fw-semibold"><?= htmlspecialchars($i18n['toast_added']) ?></div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const RATE = <?= json_encode($rates[$currency]['rate']) ?>;
  const SYMBOL = <?= json_encode($rates[$currency]['symbol']) ?>;
  const DEC = <?= json_encode($rates[$currency]['decimals']) ?>;
  const CURRENCY = <?= json_encode($currency) ?>;
  let cart = JSON.parse(localStorage.getItem('nexus_cart') || '[]');

  document.getElementById('langSelect').addEventListener('change', e => {
    const u = new URL(window.location.href);
    u.searchParams.set('lang', e.target.value);
    window.location.href = u.toString();
  });

  document.getElementById('currencySelect').addEventListener('change', e => {
    const u = new URL(window.location.href);
    u.searchParams.set('currency', e.target.value);
    window.location.href = u.toString();
  });

  function fmt(val) {
    return SYMBOL + (val * RATE).toFixed(DEC);
  }

  function renderCart() {
    const wrap = document.getElementById('cartItems');
    const count = document.getElementById('cartCount');
    const totalEl = document.getElementById('cartTotal');
    count.textContent = cart.reduce((s, i) => s + i.qty, 0);

    if (!cart.length) {
      wrap.innerHTML = '<div class="text-secondary small">Cart is empty.</div>';
      totalEl.textContent = fmt(0);
      return;
    }

    let sum = 0;
    wrap.innerHTML = cart.map((i, idx) => {
      sum += i.price_etb * i.qty;
      return `
        <div class="d-flex justify-content-between align-items-center bg-black bg-opacity-25 p-2 rounded">
          <div>
            <div class="fw-semibold small">${i.name}</div>
            <div class="text-info small">${fmt(i.price_etb)} × ${i.qty}</div>
          </div>
          <button class="btn btn-sm btn-outline-danger" onclick="removeItem(${idx})">×</button>
        </div>
      `;
    }).join('');
    totalEl.textContent = fmt(sum);
  }

  function addToCart(item) {
    const found = cart.find(i => i.sku === item.sku);
    if (found) found.qty += 1;
    else cart.push({ ...item, qty: 1 });
    localStorage.setItem('nexus_cart', JSON.stringify(cart));
    renderCart();
    bootstrap.Toast.getOrCreateInstance(document.getElementById('cartToast'), { delay: 1400 }).show();
  }

  function removeItem(idx) {
    cart.splice(idx, 1);
    localStorage.setItem('nexus_cart', JSON.stringify(cart));
    renderCart();
  }

  async function submitCheckout() {
    if (!cart.length) return;
    const res = await fetch('index.php?action=checkout', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ currency: CURRENCY, items: cart })
    });
    const data = await res.json();
    document.getElementById('checkoutJson').textContent = JSON.stringify(data, null, 2);
  }

  const io = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        io.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.product-card').forEach(el => io.observe(el));
  renderCart();
</script>
</body>
</html>
