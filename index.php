<?php
session_start();

// 1) Affiliate tracking (?ref=CODE)
if (!empty($_GET['ref'])) {
    $_SESSION['affiliate_code'] = preg_replace('/[^A-Za-z0-9_-]/', '', $_GET['ref']);
}
$affiliateCode = $_SESSION['affiliate_code'] ?? '';

// 2) Language, Currency & Region
$lang = in_array($_GET['lang'] ?? '', ['en', 'am'], true) ? $_GET['lang'] : ($_SESSION['lang'] ?? 'en');
$_SESSION['lang'] = $lang;

$currency = in_array($_GET['currency'] ?? '', ['ETB', 'USD', 'EUR', 'GBP'], true)
    ? $_GET['currency']
    : ($_SESSION['currency'] ?? 'ETB');
$_SESSION['currency'] = $currency;

$region = trim($_GET['region'] ?? ($_SESSION['region'] ?? 'all'));
if (!in_array($region, ['all', 'addis', 'bole', 'kera', 'global'], true)) {
    $region = 'all';
}
$_SESSION['region'] = $region;

$rates = [
    'ETB' => ['symbol' => 'ETB ', 'rate' => 1.0,    'decimals' => 0],
    'USD' => ['symbol' => '$',     'rate' => 0.0082, 'decimals' => 2],
    'EUR' => ['symbol' => '€',     'rate' => 0.0075, 'decimals' => 2],
    'GBP' => ['symbol' => '£',     'rate' => 0.0064, 'decimals' => 2],
];

// 3) Dynamic Canonical Base URL
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseUrl = $scheme . '://' . $host;

// 4) Supabase REST API
$supabaseUrl = rtrim(getenv('SUPABASE_URL') ?: 'https://wfqemnrqhdxnhuzpmoae.supabase.co', '/');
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
            'region' => 'addis',
            'location_en' => 'Addis Ababa, Bole',
            'location_am' => 'አዲስ አበባ፣ ቦሌ',
            'condition_en' => 'Brand New',
            'condition_am' => 'አዲስ',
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
            'region' => 'kera',
            'location_en' => 'Addis Ababa, Kera',
            'location_am' => 'አዲስ አበባ፣ ቄራ',
            'condition_en' => 'Brand New',
            'condition_am' => 'አዲስ',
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
            'region' => 'bole',
            'location_en' => 'Addis Ababa, Bole',
            'location_am' => 'አዲስ አበባ፣ ቦሌ',
            'condition_en' => 'New',
            'condition_am' => 'አዲስ',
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
            'region' => 'global',
            'location_en' => 'Global Express',
            'location_am' => 'ዓለም አቀፍ መላኪያ',
            'condition_en' => 'Brand New',
            'condition_am' => 'አዲስ',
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
    if ($region !== 'all') {
        $products = array_values(array_filter($products, function ($p) use ($region) {
            return ($p['region'] ?? 'all') === $region;
        }));
    }
}

// 5) JSON API Feed (?format=json)
if (($_GET['format'] ?? '') === 'json') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'source' => $source,
        'currency' => $currency,
        'region' => $region,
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
        'brand' => 'NexusMarket',
        'hero_prompt' => 'What are you looking for?',
        'search_ph' => 'I am looking for...',
        'all_regions' => 'All Ethiopia',
        'addis' => 'Addis Ababa',
        'bole' => 'Bole',
        'kera' => 'Kera',
        'global' => 'Global',
        'post_ad' => 'Post ad',
        'trending' => 'Trending ads',
        'all' => 'All',
        'tech' => 'Tech',
        'kitchen' => 'Kitchen',
        'audio' => 'Audio',
        'add_cart' => 'Add to Cart',
        'out_stock' => 'Sold Out',
        'cart' => 'Cart',
        'checkout' => 'Checkout (JSON)',
        'commission' => 'Affiliate',
        'empty' => 'No products found.',
        'toast_added' => 'Added to cart',
        'nav_home' => 'Home',
        'nav_saved' => 'Saved',
        'nav_sell' => 'Sell',
        'nav_api' => 'API',
        'nav_profile' => 'Profile',
    ],
    'am' => [
        'brand' => 'ኔክሰስ ማርኬት',
        'hero_prompt' => 'ምን እየፈለጉ ነው?',
        'search_ph' => 'ምርት ወይም SKU ፈልግ...',
        'all_regions' => 'መላ ኢትዮጵያ',
        'addis' => 'አዲስ አበባ',
        'bole' => 'ቦሌ',
        'kera' => 'ቄራ',
        'global' => 'ዓለም አቀፍ',
        'post_ad' => 'ማስታወቂያ ለጥፍ',
        'trending' => 'ተወዳጅ ምርቶች',
        'all' => 'ሁሉም',
        'tech' => 'ቴክኖሎጂ',
        'kitchen' => 'ኩሽና',
        'audio' => 'ድምፅ',
        'add_cart' => 'ወደ ጋሪ',
        'out_stock' => 'አልቋል',
        'cart' => 'ጋሪ',
        'checkout' => 'ትዕዛዝ ላክ (JSON)',
        'commission' => 'ኮሚሽን',
        'empty' => 'ምንም ምርት አልተገኘም።',
        'toast_added' => 'ወደ ጋሪ ተጨምሯል',
        'nav_home' => 'መነሻ',
        'nav_saved' => 'የተቀመጡ',
        'nav_sell' => 'ሽጥ',
        'nav_api' => 'JSON API',
        'nav_profile' => 'መገለጫ',
    ],
][$lang];

$tiles = [
    ['key' => 'all',     'label' => $i18n['all'],     'glow' => 'rgba(56,189,248,.22)', 'icon' => '🛍️', 'url' => '?cat=all'],
    ['key' => 'trending','label' => $i18n['trending'],'glow' => 'rgba(251,191,36,.22)', 'icon' => '🔥', 'url' => '?cat=all'],
    ['key' => 'tech',    'label' => $i18n['tech'],    'glow' => 'rgba(99,102,241,.24)', 'icon' => '📱', 'url' => '?cat=tech'],
    ['key' => 'kitchen', 'label' => $i18n['kitchen'], 'glow' => 'rgba(244,114,182,.22)','icon' => '☕', 'url' => '?cat=kitchen'],
    ['key' => 'audio',   'label' => $i18n['audio'],   'glow' => 'rgba(168,85,247,.22)', 'icon' => '🎧', 'url' => '?cat=audio'],
    ['key' => 'api',     'label' => 'JSON Feed',      'glow' => 'rgba(45,212,191,.22)', 'icon' => '⚡', 'url' => '?format=json', 'external' => true],
];
?>
<!doctype html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($i18n['brand']) ?> — Marketplace</title>
  <meta name="description" content="Glassmorphism marketplace storefront with multi-currency support, affiliate tracking, and live JSON catalog.">
  <link rel="canonical" href="<?= htmlspecialchars($baseUrl . '/') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root {
      --glass-bg: rgba(15, 23, 42, 0.58);
      --glass-bg-strong: rgba(15, 23, 42, 0.78);
      --glass-border: rgba(255, 255, 255, 0.14);
      --glass-highlight: rgba(255, 255, 255, 0.24);
      --accent: #38bdf8;
      --accent-soft: rgba(56, 189, 248, 0.18);
      --text-main: #f8fafc;
      --text-muted: #94a3b8;
    }
    body {
      background:
        radial-gradient(900px circle at 15% -5%, rgba(56, 189, 248, 0.28), transparent 55%),
        radial-gradient(800px circle at 90% 10%, rgba(168, 85, 247, 0.22), transparent 55%),
        radial-gradient(700px circle at 50% 100%, rgba(14, 165, 233, 0.16), transparent 60%),
        #070b14;
      color: var(--text-main);
      min-height: 100vh;
      padding-bottom: 84px;
    }
    .glass-header {
      background: linear-gradient(180deg, rgba(15, 23, 42, 0.78), rgba(15, 23, 42, 0.52));
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      border-bottom: 1px solid var(--glass-border);
      padding: 12px 0 20px;
      border-bottom-left-radius: 20px;
      border-bottom-right-radius: 20px;
      box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
    }
    .brand-logo {
      font-weight: 900;
      font-size: 1.4rem;
      letter-spacing: -0.5px;
      color: #fff;
      text-decoration: none;
    }
    .glass-pill {
      background: rgba(255, 255, 255, 0.08);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      border: 1px solid var(--glass-border);
      color: #f1f5f9;
      border-radius: 10px;
      padding: 5px 10px;
      font-weight: 700;
      font-size: .82rem;
      transition: border-color .2s ease, background .2s ease;
    }
    .glass-pill:hover {
      border-color: var(--accent);
      background: rgba(56, 189, 248, 0.16);
    }
    .search-glass {
      background: rgba(15, 23, 42, 0.72);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border: 1px solid var(--glass-highlight);
      border-radius: 14px;
      overflow: hidden;
      box-shadow: 0 10px 28px rgba(0, 0, 0, 0.35);
    }
    .search-glass select,
    .search-glass input {
      background: transparent !important;
      color: #f8fafc !important;
      border: 0 !important;
      box-shadow: none !important;
    }
    .search-glass select option {
      background: #0f172a;
      color: #f8fafc;
    }
    .search-glass input::placeholder {
      color: #94a3b8;
      opacity: 1;
    }
    .tile-card {
      background: var(--glass-bg);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border: 1px solid var(--glass-border);
      border-radius: 16px;
      padding: 12px 8px;
      text-align: center;
      text-decoration: none;
      color: var(--text-main);
      box-shadow: inset 0 1px 0 rgba(255,255,255,.08), 0 8px 20px rgba(0,0,0,.22);
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6px;
      height: 100%;
      transition: transform .2s ease, border-color .2s ease;
    }
    .tile-card:hover {
      transform: translateY(-3px);
      border-color: rgba(56, 189, 248, 0.45);
    }
    .tile-icon {
      width: 48px;
      height: 48px;
      border-radius: 14px;
      border: 1px solid rgba(255,255,255,.14);
      display: grid;
      place-items: center;
      font-size: 1.4rem;
    }
    .tile-label {
      font-size: .78rem;
      font-weight: 600;
      line-height: 1.2;
      color: #e2e8f0;
    }
    .glass-banner {
      background: linear-gradient(135deg, rgba(56,189,248,.16), rgba(168,85,247,.14));
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border: 1px solid var(--glass-highlight);
      color: #e0f2fe;
      border-radius: 14px;
      font-weight: 600;
      font-size: .84rem;
    }
    .ad-card {
      background: var(--glass-bg);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border: 1px solid var(--glass-border);
      border-radius: 16px;
      overflow: hidden;
      box-shadow: inset 0 1px 0 rgba(255,255,255,.08), 0 12px 26px rgba(0,0,0,.32);
      height: 100%;
      display: flex;
      flex-direction: column;
      transition: transform .22s ease, border-color .22s ease;
    }
    .ad-card:hover {
      transform: translateY(-4px);
      border-color: rgba(56, 189, 248, 0.45);
    }
    .ad-img-wrap {
      position: relative;
      height: 165px;
      background: rgba(2, 6, 23, 0.6);
      overflow: hidden;
    }
    .ad-img-wrap img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .ad-price {
      color: #7dd3fc;
      font-weight: 800;
      font-size: 1rem;
    }
    .ad-meta {
      font-size: .74rem;
      color: var(--text-muted);
    }
    .btn-glass-accent {
      background: rgba(56, 189, 248, 0.16);
      border: 1px solid rgba(56, 189, 248, 0.45);
      color: #e0f2fe;
      backdrop-filter: blur(8px);
    }
    .btn-glass-accent:hover {
      background: var(--accent);
      color: #070b14;
      border-color: var(--accent);
    }
    .glass-bottom-nav {
      position: fixed;
      bottom: 10px;
      left: 12px;
      right: 12px;
      background: var(--glass-bg-strong);
      backdrop-filter: blur(18px);
      -webkit-backdrop-filter: blur(18px);
      border: 1px solid var(--glass-highlight);
      border-radius: 18px;
      z-index: 1030;
      padding: 7px 6px;
      box-shadow: 0 14px 32px rgba(0, 0, 0, 0.45);
    }
    .glass-bottom-nav a,
    .glass-bottom-nav button {
      color: #cbd5e1;
      text-decoration: none;
      font-size: .72rem;
      font-weight: 600;
      background: none;
      border: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 2px;
    }
    .glass-bottom-nav .active-tab {
      color: #7dd3fc;
    }
    .offcanvas.glass-drawer {
      background: rgba(10, 15, 29, 0.92);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border-left: 1px solid var(--glass-highlight);
      color: #f8fafc;
    }
  </style>
</head>
<body>

<header class="glass-header">
  <div class="container" style="max-width:960px;">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <a class="brand-logo" href="index.php"><?= htmlspecialchars($i18n['brand']) ?></a>
      <div class="d-flex align-items-center gap-2">
        <?php if ($affiliateCode !== ''): ?>
          <span class="badge rounded-pill text-bg-info text-dark">REF: <?= htmlspecialchars($affiliateCode) ?></span>
        <?php endif; ?>
        <select id="currencySelect" class="glass-pill" aria-label="Currency">
          <?php foreach (array_keys($rates) as $cur): ?>
            <option value="<?= $cur ?>" <?= $currency === $cur ? 'selected' : '' ?>><?= $cur ?></option>
          <?php endforeach; ?>
        </select>
        <button id="langToggle" class="glass-pill" type="button">
          <?= $lang === 'en' ? '🇪🇹 AM' : '🌐 EN' ?>
        </button>
      </div>
    </div>

    <div class="text-center fw-semibold mb-2 text-light" style="font-size:.95rem;">
      <?= htmlspecialchars($i18n['hero_prompt']) ?>
    </div>

    <form class="search-glass row g-0 align-items-center" method="get" action="index.php">
      <input type="hidden" name="lang" value="<?= htmlspecialchars($lang) ?>">
      <input type="hidden" name="currency" value="<?= htmlspecialchars($currency) ?>">
      <div class="col-5" style="border-right:1px solid var(--glass-border);">
        <select name="region" class="form-select form-select-sm py-2" onchange="this.form.submit()">
          <option value="all" <?= $region === 'all' ? 'selected' : '' ?>><?= htmlspecialchars($i18n['all_regions']) ?></option>
          <option value="addis" <?= $region === 'addis' ? 'selected' : '' ?>><?= htmlspecialchars($i18n['addis']) ?></option>
          <option value="bole" <?= $region === 'bole' ? 'selected' : '' ?>><?= htmlspecialchars($i18n['bole']) ?></option>
          <option value="kera" <?= $region === 'kera' ? 'selected' : '' ?>><?= htmlspecialchars($i18n['kera']) ?></option>
          <option value="global" <?= $region === 'global' ? 'selected' : '' ?>><?= htmlspecialchars($i18n['global']) ?></option>
        </select>
      </div>
      <div class="col-7 d-flex align-items-center">
        <input type="search" name="q" class="form-control form-control-sm py-2"
               placeholder="<?= htmlspecialchars($i18n['search_ph']) ?>" value="<?= htmlspecialchars($search) ?>">
        <button class="btn btn-link text-info fw-bold px-3 text-decoration-none" type="submit">🔍</button>
      </div>
    </form>
  </div>
</header>

<main class="container py-3" style="max-width:960px;">
  <!-- Quick Tiles -->
  <section class="row row-cols-3 row-cols-sm-6 g-2 mb-3">
    <?php foreach ($tiles as $t): ?>
      <?php
        $href = $t['url'] . (str_contains($t['url'], '?') && !str_contains($t['url'], 'format=json')
          ? '&lang=' . urlencode($lang) . '&currency=' . urlencode($currency) . '&region=' . urlencode($region)
          : '');
      ?>
      <div class="col">
        <a href="<?= htmlspecialchars($href) ?>" <?= !empty($t['external']) ? 'target="_blank"' : '' ?> class="tile-card">
          <div class="tile-icon" style="background:<?= $t['glow'] ?>;"><?= $t['icon'] ?></div>
          <span class="tile-label"><?= htmlspecialchars($t['label']) ?></span>
        </a>
      </div>
    <?php endforeach; ?>
  </section>

  <!-- Action Strip -->
  <div class="glass-banner p-2 px-3 mb-3 d-flex justify-content-between align-items-center">
    <span>⚡ <?= htmlspecialchars($i18n['post_ad']) ?> · Source: <code class="text-info"><?= htmlspecialchars($source) ?></code></span>
    <button class="btn btn-sm btn-glass-accent fw-bold" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer">
      <?= htmlspecialchars($i18n['cart']) ?> (<span id="cartCount">0</span>)
    </button>
  </div>

  <!-- Trending Section -->
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h6 fw-bold mb-0 text-white"><?= htmlspecialchars($i18n['trending']) ?></h2>
    <span class="small text-secondary"><?= count($products) ?> items</span>
  </div>

  <?php if (empty($products)): ?>
    <div class="ad-card p-4 text-center text-secondary"><?= htmlspecialchars($i18n['empty']) ?></div>
  <?php else: ?>
    <section class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-2">
      <?php foreach ($products as $p): ?>
        <?php
          $title = ($lang === 'am' && !empty($p['name_am'])) ? $p['name_am'] : ($p['name'] ?? '');
          $loc   = ($lang === 'am' && !empty($p['location_am'])) ? $p['location_am'] : ($p['location_en'] ?? 'Addis Ababa');
          $cond  = ($lang === 'am' && !empty($p['condition_am'])) ? $p['condition_am'] : ($p['condition_en'] ?? 'New');
          $basePrice = (float)($p['price'] ?? 0);
          $converted = $basePrice * $rates[$currency]['rate'];
          $inStock = (int)($p['stock_qty'] ?? 0) > 0;
          $img = $p['image'] ?? 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=80';
        ?>
        <div class="col">
          <article class="ad-card">
            <div class="ad-img-wrap">
              <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($title) ?>" loading="lazy">
              <span class="badge rounded-pill position-absolute bottom-0 start-0 m-1"
                    style="background:rgba(15,23,42,.78);backdrop-filter:blur(6px);border:1px solid rgba(255,255,255,.18);font-size:.68rem;">
                <?= htmlspecialchars($i18n['commission']) ?> <?= htmlspecialchars((string)($p['commission_rate'] ?? 0)) ?>%
              </span>
            </div>
            <div class="p-2 d-flex flex-column flex-grow-1">
              <div class="ad-price"><?= $rates[$currency]['symbol'] . number_format($converted, $rates[$currency]['decimals']) ?></div>
              <div class="fw-semibold text-white small text-truncate" title="<?= htmlspecialchars($title) ?>"><?= htmlspecialchars($title) ?></div>
              <div class="ad-meta mt-auto pt-1">📍 <?= htmlspecialchars($loc) ?> · <?= htmlspecialchars($cond) ?></div>
              <button class="btn btn-glass-accent btn-sm fw-bold mt-2 w-100" <?= $inStock ? '' : 'disabled' ?>
                      onclick='addToCart(<?= json_encode([
                        "sku" => $p["sku"] ?? (string)($p["id"] ?? ""),
                        "name" => $title,
                        "price_etb" => $basePrice
                      ], JSON_UNESCAPED_UNICODE) ?>)'>
                <?= $inStock ? htmlspecialchars($i18n['add_cart']) : htmlspecialchars($i18n['out_stock']) ?>
              </button>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>

<!-- Glass Bottom Nav -->
<nav class="glass-bottom-nav">
  <div class="container d-flex justify-content-around align-items-center" style="max-width:960px;">
    <a href="index.php" class="active-tab">🏠<span><?= htmlspecialchars($i18n['nav_home']) ?></span></a>
    <a href="?cat=tech">🔖<span><?= htmlspecialchars($i18n['nav_saved']) ?></span></a>
    <button type="button" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer">🛒<span><?= htmlspecialchars($i18n['cart']) ?></span></button>
    <a href="?format=json" target="_blank">⚡<span><?= htmlspecialchars($i18n['nav_api']) ?></span></a>
    <a href="?ref=PARTNER">👤<span><?= htmlspecialchars($i18n['nav_profile']) ?></span></a>
  </div>
</nav>

<!-- Offcanvas Cart -->
<div class="offcanvas offcanvas-end glass-drawer" tabindex="-1" id="cartDrawer">
  <div class="offcanvas-header border-bottom border-secondary-subtle">
    <h5 class="offcanvas-title fw-bold"><?= htmlspecialchars($i18n['cart']) ?></h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column">
    <div id="cartItems" class="vstack gap-2 flex-grow-1"></div>
    <div class="d-flex justify-content-between fw-bold border-top border-secondary-subtle pt-2 mt-2">
      <span>Total</span>
      <span id="cartTotal" class="text-info">0</span>
    </div>
    <pre id="checkoutJson" class="bg-black bg-opacity-50 text-info p-2 rounded small mt-2 border border-secondary-subtle" style="max-height:140px;overflow:auto;">{}</pre>
    <button class="btn btn-info w-100 fw-bold mt-2 text-dark" onclick="submitCheckout()">
      <?= htmlspecialchars($i18n['checkout']) ?>
    </button>
  </div>
</div>

<!-- Toast -->
<div class="toast-container position-fixed bottom-0 end-0 p-3 mb-5">
  <div id="cartToast" class="toast text-bg-info text-dark border-0" role="alert">
    <div class="d-flex">
      <div class="toast-body fw-semibold"><?= htmlspecialchars($i18n['toast_added']) ?></div>
      <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  const RATE = <?= json_encode($rates[$currency]['rate']) ?>;
  const SYMBOL = <?= json_encode($rates[$currency]['symbol']) ?>;
  const DEC = <?= json_encode($rates[$currency]['decimals']) ?>;
  const CURRENCY = <?= json_encode($currency) ?>;
  const CURRENT_LANG = <?= json_encode($lang) ?>;
  let cart = JSON.parse(localStorage.getItem('nexus_cart') || '[]');

  document.getElementById('langToggle').addEventListener('click', () => {
    const u = new URL(window.location.href);
    u.searchParams.set('lang', CURRENT_LANG === 'en' ? 'am' : 'en');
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
        <div class="d-flex justify-content-between align-items-center p-2 rounded" style="background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.12);">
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

  renderCart();
</script>
</body>
</html>
