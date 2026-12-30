<?php
session_start();

// Affiliate tracking (?ref=CODE)
if (!empty($_GET['ref'])) {
    $_SESSION['affiliate_code'] = preg_replace('/[^A-Za-z0-9_-]/', '', $_GET['ref']);
}
$affiliateCode = $_SESSION['affiliate_code'] ?? '';

// Language & currency state
$lang = in_array($_GET['lang'] ?? '', ['en', 'am'], true) ? $_GET['lang'] : ($_SESSION['lang'] ?? 'en');
$_SESSION['lang'] = $lang;

$currency = in_array($_GET['currency'] ?? '', ['ETB', 'USD', 'EUR', 'GBP'], true)
    ? $_GET['currency']
    : ($_SESSION['currency'] ?? 'ETB');
$_SESSION['currency'] = $currency;

// Base rates relative to ETB (adjust as needed)
$rates = [
    'ETB' => ['symbol' => 'ETB ', 'rate' => 1.0],
    'USD' => ['symbol' => '$',     'rate' => 0.0082],
    'EUR' => ['symbol' => '€',     'rate' => 0.0075],
    'GBP' => ['symbol' => '£',     'rate' => 0.0064],
];

$supabaseUrl = getenv('SUPABASE_URL') ?: 'https://futgnhdazetzmyzpjneb.supabase.co';
$supabaseKey = getenv('SUPABASE_ANON_KEY') ?: 'YOUR_SUPABASE_ANON_KEY';

$search = trim($_GET['q'] ?? '');
$products = [];
$source = 'fallback_json';

if ($supabaseKey !== 'YOUR_SUPABASE_ANON_KEY') {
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
        if (is_array($decoded)) {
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
            'name' => 'Barista Burr Grinder Pro',
            'name_am' => 'የቡና መፍጫ ማሽን ፕሮ',
            'description' => 'Precision steel burrs, low-retention hopper, global voltage ready.',
            'description_am' => 'ጥራት ያለው የቡና መፍጫ፣ ለቤትና ለካፌ ተስማሚ።',
            'price' => 2500.00,
            'stock_qty' => 18,
            'commission_rate' => 12.0,
            'badge' => 'Bestseller',
            'image' => 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 2,
            'sku' => 'GLB-204',
            'name' => 'AeroPulse Smart Watch',
            'name_am' => 'ስማርት ሰዓት (AeroPulse)',
            'description' => 'AMOLED display, GPS tracking, 14-day battery, water resistant.',
            'description_am' => 'የጤና፣ የእንቅስቃሴ እና የGPS መከታተያ ሰዓት።',
            'price' => 1850.00,
            'stock_qty' => 11,
            'commission_rate' => 15.0,
            'badge' => 'Trending',
            'image' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=800&q=80',
        ],
        [
            'id' => 3,
            'sku' => 'GLB-309',
            'name' => 'VoltCharge 20K GaN Bank',
            'name_am' => 'ፓወር ባንክ 20,000mAh',
            'description' => '65W PD fast charge for laptops & phones with digital telemetry.',
            'description_am' => 'ፈጣን ቻርጅ የሚደግፍ ባለ ዲጂታል ማሳያ ፓወር ባንክ።',
            'price' => 2100.00,
            'stock_qty' => 6,
            'commission_rate' => 9.5,
            'badge' => 'New',
            'image' => 'https://images.unsplash.com/photo-1609091839311-d5365f9ff1c5?auto=format&fit=crop&w=800&q=80',
        ],
    ];
    if ($search !== '') {
        $products = array_values(array_filter($products, function ($p) use ($search) {
            return stripos($p['name'] . ' ' . ($p['name_am'] ?? '') . ' ' . $p['description'], $search) !== false;
        }));
    }
}

// Optional JSON endpoint for mobile apps / AJAX
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'source' => $source,
        'currency' => $currency,
        'rates' => $rates,
        'affiliate_code' => $affiliateCode,
        'products' => $products,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Mock JSON order submission handler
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
        'hero_title' => 'Global Commerce. Instant Checkout.',
        'hero_sub' => 'Multi-currency storefront with affiliate attribution, live JSON catalog, and mobile-first speed.',
        'search_ph' => 'Search global products, SKUs...',
        'search_btn' => 'Search',
        'add_cart' => 'Add to Cart',
        'out_stock' => 'Sold Out',
        'cart' => 'Cart',
        'checkout' => 'Checkout (JSON)',
        'commission' => 'Affiliate',
    ],
    'am' => [
        'brand' => 'ኔክሰስ ግሎባል',
        'hero_title' => 'ዓለም አቀፍ ግብይት። ፈጣን ትዕዛዝ።',
        'hero_sub' => 'ባለብዙ ገንዘብ መደብር ከአፊሊየት ክትትል፣ JSON ካታሎግ እና ፈጣን የሞባይል ዲዛይን ጋር።',
        'search_ph' => 'ምርት ወይም SKU ፈልግ...',
        'search_btn' => 'ፈልግ',
        'add_cart' => 'ወደ ጋሪ ጨምር',
        'out_stock' => 'አልቋል',
        'cart' => 'ጋሪ',
        'checkout' => 'ትዕዛዝ ላክ (JSON)',
        'commission' => 'ኮሚሽን',
    ],
][$lang];
?>
<!doctype html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($i18n['brand']) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root {
      --bg: #0b1020;
      --surface: #121931;
      --accent: #38bdf8;
      --accent-2: #22c55e;
    }
    body {
      background: radial-gradient(circle at top right, #172554 0%, var(--bg) 55%);
      color: #e2e8f0;
      min-height: 100vh;
    }
    .glass-nav {
      backdrop-filter: blur(12px);
      background: rgba(11, 16, 32, 0.82);
      border-bottom: 1px solid rgba(255,255,255,.08);
    }
    .hero {
      background: linear-gradient(135deg, rgba(56,189,248,.16), rgba(34,197,94,.12));
      border: 1px solid rgba(255,255,255,.12);
      border-radius: 20px;
      animation: fadeUp .65s ease both;
    }
    .product-card {
      background: var(--surface);
      border: 1px solid rgba(255,255,255,.08);
      border-radius: 16px;
      overflow: hidden;
      transform: translateY(18px);
      opacity: 0;
      transition: transform .45s cubic-bezier(.22,1,.36,1), opacity .45s ease, box-shadow .25s ease;
    }
    .product-card.is-visible {
      transform: translateY(0);
      opacity: 1;
    }
    .product-card:hover {
      transform: translateY(-6px);
      box-shadow: 0 18px 36px rgba(0,0,0,.35);
    }
    .product-img {
      height: 195px;
      object-fit: cover;
      width: 100%;
    }
    .price-text {
      color: var(--accent-2);
      font-weight: 700;
      font-size: 1.15rem;
    }
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(14px); }
      to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>
<body>
<nav class="navbar navbar-dark glass-nav sticky-top">
  <div class="container gap-2 flex-wrap">
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php">
      <span class="badge text-bg-info">GLOBAL</span>
      <?= htmlspecialchars($i18n['brand']) ?>
    </a>

    <div class="d-flex align-items-center gap-2 ms-auto">
      <?php if ($affiliateCode !== ''): ?>
        <span class="badge text-bg-success">REF: <?= htmlspecialchars($affiliateCode) ?></span>
      <?php endif; ?>

      <select id="langSelect" class="form-select form-select-sm bg-dark text-light border-secondary w-auto">
        <option value="en" <?= $lang === 'en' ? 'selected' : '' ?>>EN</option>
        <option value="am" <?= $lang === 'am' ? 'selected' : '' ?>>AM</option>
      </select>

      <select id="currencySelect" class="form-select form-select-sm bg-dark text-light border-secondary w-auto">
        <?php foreach (array_keys($rates) as $cur): ?>
          <option value="<?= $cur ?>" <?= $currency === $cur ? 'selected' : '' ?>><?= $cur ?></option>
        <?php endforeach; ?>
      </select>

      <button class="btn btn-info btn-sm fw-semibold position-relative" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer">
        <?= htmlspecialchars($i18n['cart']) ?>
        <span id="cartCount" class="badge rounded-pill text-bg-dark ms-1">0</span>
      </button>
    </div>
  </div>
</nav>

<main class="container py-4">
  <section class="hero p-4 p-md-5 mb-4">
    <div class="row align-items-center g-3">
      <div class="col-lg-8">
        <h1 class="display-6 fw-bold mb-2"><?= htmlspecialchars($i18n['hero_title']) ?></h1>
        <p class="text-light-emphasis mb-3"><?= htmlspecialchars($i18n['hero_sub']) ?></p>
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
        <a href="?format=json&currency=<?= urlencode($currency) ?>" target="_blank" class="btn btn-outline-light btn-sm">
          View JSON Feed
        </a>
        <div class="small text-secondary mt-2">Source: <code><?= htmlspecialchars($source) ?></code></div>
      </div>
    </div>
  </section>

  <section class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
    <?php foreach ($products as $p): ?>
      <?php
        $title = ($lang === 'am' && !empty($p['name_am'])) ? $p['name_am'] : ($p['name'] ?? '');
        $desc  = ($lang === 'am' && !empty($p['description_am'])) ? $p['description_am'] : ($p['description'] ?? '');
        $basePrice = (float)($p['price'] ?? 0);
        $converted = $basePrice * $rates[$currency]['rate'];
        $inStock = (int)($p['stock_qty'] ?? 0) > 0;
        $img = $p['image'] ?? 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=800&q=80';
      ?>
      <div class="col">
        <article class="card product-card h-100">
          <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($title) ?>" class="product-img" loading="lazy">
          <div class="card-body d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge text-bg-primary"><?= htmlspecialchars($p['badge'] ?? ($p['sku'] ?? 'ITEM')) ?></span>
              <small class="text-info"><?= htmlspecialchars($i18n['commission']) ?>: <?= htmlspecialchars((string)($p['commission_rate'] ?? 0)) ?>%</small>
            </div>
            <h5 class="card-title fw-bold text-white"><?= htmlspecialchars($title) ?></h5>
            <p class="card-text text-secondary small flex-grow-1"><?= htmlspecialchars($desc) ?></p>
            <div class="d-flex justify-content-between align-items-center pt-3 mt-2 border-top border-secondary-subtle">
              <div class="price-text">
                <?= $rates[$currency]['symbol'] . number_format($converted, $currency === 'ETB' ? 0 : 2) ?>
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
</main>

<div class="offcanvas offcanvas-end text-bg-dark" tabindex="-1" id="cartDrawer">
  <div class="offcanvas-header border-bottom border-secondary">
    <h5 class="offcanvas-title"><?= htmlspecialchars($i18n['cart']) ?></h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column">
    <div id="cartItems" class="vstack gap-2 flex-grow-1"></div>
    <pre id="checkoutJson" class="bg-black text-success p-2 rounded small mt-3" style="max-height:160px;overflow:auto;">{}</pre>
    <button id="checkoutBtn" class="btn btn-success w-100 fw-bold mt-2" onclick="submitCheckout()">
      <?= htmlspecialchars($i18n['checkout']) ?>
    </button>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const RATE = <?= json_encode($rates[$currency]['rate']) ?>;
  const SYMBOL = <?= json_encode($rates[$currency]['symbol']) ?>;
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

  function renderCart() {
    const wrap = document.getElementById('cartItems');
    const count = document.getElementById('cartCount');
    count.textContent = cart.reduce((s, i) => s + i.qty, 0);
    if (!cart.length) {
      wrap.innerHTML = '<div class="text-secondary small">Cart is empty.</div>';
      return;
    }
    wrap.innerHTML = cart.map((i, idx) => `
      <div class="d-flex justify-content-between align-items-center bg-black bg-opacity-25 p-2 rounded">
        <div>
          <div class="fw-semibold small">${i.name}</div>
          <div class="text-info small">${SYMBOL}${(i.price_etb * RATE).toFixed(2)} × ${i.qty}</div>
        </div>
        <button class="btn btn-sm btn-outline-danger" onclick="removeItem(${idx})">×</button>
      </div>
    `).join('');
  }

  function addToCart(item) {
    const found = cart.find(i => i.sku === item.sku);
    if (found) found.qty += 1;
    else cart.push({ ...item, qty: 1 });
    localStorage.setItem('nexus_cart', JSON.stringify(cart));
    renderCart();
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
  }, { threshold: 0.12 });

  document.querySelectorAll('.product-card').forEach(el => io.observe(el));
  renderCart();
</script>
</body>
</html>
