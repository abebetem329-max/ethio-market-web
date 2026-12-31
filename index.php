<?php
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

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
$scheme = $isHttps ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseUrl = $scheme . '://' . $host;

// 4) Supabase REST API
$supabaseUrl = rtrim(getenv('SUPABASE_URL') ?: 'https://wfqemnrqhdxnhuzpmoae.supabase.co', '/');
$supabaseKey = getenv('SUPABASE_ANON_KEY') ?: '';

$currentUser = $_SESSION['user'] ?? null;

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

// 5.5) Auth endpoints (Login / Signup / Logout / Google OAuth session sync)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_GET['action'] ?? '', ['login', 'signup', 'logout', 'google_session'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    $act = $_GET['action'];

    if ($act === 'logout') {
        unset($_SESSION['user']);
        echo json_encode(['status' => 'logged_out']);
        exit;
    }

    $payload = json_decode(file_get_contents('php://input'), true) ?: [];

    if ($act === 'google_session') {
        $token = trim($payload['access_token'] ?? '');
        if ($token === '' || $supabaseKey === '' || $supabaseKey === 'YOUR_SUPABASE_ANON_KEY') {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Missing token or Supabase key.']);
            exit;
        }

        $ch = curl_init($supabaseUrl . '/auth/v1/user');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $supabaseKey,
                'Authorization: Bearer ' . $token,
            ],
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $user = json_decode($res ?: '{}', true) ?: [];
        if ($res !== false && $code >= 200 && $code < 300 && !empty($user['email'])) {
            $_SESSION['user'] = [
                'id' => $user['id'] ?? null,
                'email' => $user['email'],
                'name' => $user['user_metadata']['full_name'] ?? explode('@', $user['email'])[0],
                'access_token' => $token,
                'auth_source' => 'google_oauth',
            ];
            echo json_encode(['status' => 'ok', 'user' => [
                'email' => $_SESSION['user']['email'],
                'name' => $_SESSION['user']['name'],
                'auth_source' => 'google_oauth',
            ]]);
            exit;
        }

        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Invalid Google session token.']);
        exit;
    }

    $email = strtolower(trim($payload['email'] ?? ''));
    $password = (string)($payload['password'] ?? '');
    $fullName = trim($payload['full_name'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        http_response_code(422);
        echo json_encode([
            'status' => 'error',
            'message' => 'Valid email and password (min 6 characters) are required.',
        ]);
        exit;
    }

    if ($supabaseKey !== '' && $supabaseKey !== 'YOUR_SUPABASE_ANON_KEY') {
        $authEndpoint = ($act === 'signup')
            ? $supabaseUrl . '/auth/v1/signup'
            : $supabaseUrl . '/auth/v1/token?grant_type=password';

        $body = ['email' => $email, 'password' => $password];
        if ($act === 'signup' && $fullName !== '') {
            $body['data'] = ['full_name' => $fullName];
        }

        $ch = curl_init($authEndpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $supabaseKey,
                'Content-Type: application/json',
            ],
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($res ?: '{}', true) ?: [];
        if ($res !== false && $code >= 200 && $code < 300) {
            $_SESSION['user'] = [
                'id' => $data['user']['id'] ?? null,
                'email' => $data['user']['email'] ?? $email,
                'name' => $data['user']['user_metadata']['full_name'] ?? ($fullName ?: explode('@', $email)[0]),
                'access_token' => $data['access_token'] ?? null,
                'auth_source' => 'supabase',
            ];
            echo json_encode(['status' => 'ok', 'user' => [
                'email' => $_SESSION['user']['email'],
                'name' => $_SESSION['user']['name'],
                'auth_source' => 'supabase',
            ]]);
            exit;
        }

        http_response_code($code >= 400 ? $code : 400);
        echo json_encode([
            'status' => 'error',
            'message' => $data['error_description'] ?? $data['msg'] ?? 'Authentication failed.',
        ]);
        exit;
    }

    $_SESSION['user'] = [
        'id' => 'local-' . substr(md5($email), 0, 8),
        'email' => $email,
        'name' => $fullName !== '' ? $fullName : explode('@', $email)[0],
        'auth_source' => 'local_session',
    ];
    echo json_encode(['status' => 'ok', 'user' => $_SESSION['user']]);
    exit;
}

// 6) Seller Post Ad JSON endpoint (?action=post_ad)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'post_ad') {
    header('Content-Type: application/json; charset=utf-8');
    if (empty($_SESSION['user'])) {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Please login or sign up before posting an ad.']);
        exit;
    }

    $payload = json_decode(file_get_contents('php://input'), true) ?: [];
    $commission = isset($payload['commission_rate']) ? (float)$payload['commission_rate'] : 0.0;
    if ($commission <= 0 || $commission > 80) {
        http_response_code(422);
        echo json_encode(['status' => 'error', 'message' => 'Commission rate must be between 0.1% and 80%.']);
        exit;
    }

    $listing = [
        'name' => trim($payload['name'] ?? ''),
        'price' => (float)($payload['price'] ?? 0),
        'category' => trim($payload['category'] ?? 'tech'),
        'region' => trim($payload['region'] ?? 'addis'),
        'seller_email' => $_SESSION['user']['email'],
        'commission_rate' => $commission,
        'commission_agreed' => !empty($payload['commission_agreed']),
        'is_active' => true,
    ];

    $supabaseSaved = false;
    if ($supabaseKey !== '' && $supabaseKey !== 'YOUR_SUPABASE_ANON_KEY') {
        $bearer = !empty($_SESSION['user']['access_token']) ? $_SESSION['user']['access_token'] : $supabaseKey;
        $ch = curl_init($supabaseUrl . '/rest/v1/products');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_POSTFIELDS => json_encode($listing),
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $supabaseKey,
                'Authorization: Bearer ' . $bearer,
                'Content-Type: application/json',
                'Prefer: return=representation',
            ],
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($res !== false && $code >= 200 && $code < 300) {
            $supabaseSaved = true;
        }
    }

    echo json_encode([
        'status' => 'submitted',
        'saved_to_supabase' => $supabaseSaved,
        'listing_ref' => 'LST-' . strtoupper(bin2hex(random_bytes(3))),
        'seller_email' => $_SESSION['user']['email'],
        'commission_rate' => $commission,
    ]);
    exit;
}

// 7) Checkout JSON endpoint (?action=checkout)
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
        'brand' => 'Ethio Market',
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
        'empty' => 'No products found.',
        'toast_added' => 'Added to cart',
        'nav_home' => 'Home',
        'nav_saved' => 'Saved',
        'nav_sell' => 'Sell',
        'nav_api' => 'API',
        'nav_profile' => 'Profile',
        'modal_title' => 'Post New Product',
        'prod_name' => 'Product Name',
        'prod_price' => 'Price (ETB)',
        'commission_label' => 'Platform Commission (%)',
        'commission_hint' => 'Required: specify the commission percentage you agree to pay this platform upon sale.',
        'commission_agree' => 'I agree to pay the commission percentage above when this product is listed/sold.',
        'submit_ad' => 'Publish Listing',
        'login_btn' => 'Login / Sign Up',
        'logout_btn' => 'Logout',
        'login_submit' => 'Login',
        'google_btn' => 'Continue with Google',
    ],
    'am' => [
        'brand' => 'ኢትዮ ማርኬት',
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
        'empty' => 'ምንም ምርት አልተገኘም።',
        'toast_added' => 'ወደ ጋሪ ተጨምሯል',
        'nav_home' => 'መነሻ',
        'nav_saved' => 'የተቀመጡ',
        'nav_sell' => 'ሽጥ',
        'nav_api' => 'JSON API',
        'nav_profile' => 'መገለጫ',
        'modal_title' => 'አዲስ ምርት ይለጥፉ',
        'prod_name' => 'የምርት ስም',
        'prod_price' => 'ዋጋ (ብር)',
        'commission_label' => 'የድርጅቱ ኮሚሽን (%)',
        'commission_hint' => 'ግዴታ፦ ምርቱ ሲለጠፍ/ሲሸጥ ለዚህ ድርጅት የሚከፈለውን የኮሚሽን መቶኛ ያስገቡ።',
        'commission_agree' => 'ከላይ የተጠቀሰውን የኮሚሽን መቶኛ ለመክፈል እስማማለሁ።',
        'submit_ad' => 'ምርቱን ለጥፍ',
        'login_btn' => 'ግባ / ተመዝገብ',
        'logout_btn' => 'ውጣ',
        'login_submit' => 'ግባ',
        'google_btn' => 'በGoogle ኢሜይል ግባ',
    ],
][$lang];

$tiles = [
    ['key' => 'all',     'label' => $i18n['all'],     'bg' => '#eef2ff', 'icon' => '🛍️', 'url' => '?cat=all'],
    ['key' => 'trending','label' => $i18n['trending'],'bg' => '#fdf2f8', 'icon' => '🔥', 'url' => '?cat=all'],
    ['key' => 'tech',    'label' => $i18n['tech'],    'bg' => '#e0e7ff', 'icon' => '📱', 'url' => '?cat=tech'],
    ['key' => 'kitchen', 'label' => $i18n['kitchen'], 'bg' => '#fae8ff', 'icon' => '☕', 'url' => '?cat=kitchen'],
    ['key' => 'audio',   'label' => $i18n['audio'],   'bg' => '#f3e8ff', 'icon' => '🎧', 'url' => '?cat=audio'],
    ['key' => 'api',     'label' => 'JSON Feed',      'bg' => '#e0f2fe', 'icon' => '⚡', 'url' => '?format=json', 'external' => true],
];
?>
<!doctype html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($i18n['brand']) ?> — Marketplace</title>
  <meta name="description" content="Ethio Market storefront with multi-currency support, affiliate tracking, and live JSON catalog.">
  <link rel="canonical" href="<?= htmlspecialchars($baseUrl . '/') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
  <style>
    :root {
      --em-indigo: #4F46E5;
      --em-purple: #9333EA;
      --em-pink: #EC4899;
      --em-bg: #eef2f5;
      --em-card: #ffffff;
      --em-text: #1f2937;
      --em-muted: #6b7280;
    }
    body {
      background: var(--em-bg);
      color: var(--em-text);
      padding-bottom: 76px;
    }
    .glass-header {
      position: sticky;
      top: 0;
      z-index: 1020;
      background: linear-gradient(135deg, var(--em-indigo) 0%, var(--em-purple) 52%, var(--em-pink) 100%);
      padding: 12px 0 18px;
      border-bottom-left-radius: 22px;
      border-bottom-right-radius: 22px;
      box-shadow: 0 10px 28px rgba(79, 70, 229, 0.25);
    }
    .light-glass-panel {
      background: rgba(255, 255, 255, 0.20);
      backdrop-filter: blur(18px) saturate(160%);
      -webkit-backdrop-filter: blur(18px) saturate(160%);
      border: 1px solid rgba(255, 255, 255, 0.38);
      border-radius: 18px;
      padding: 12px 14px;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.45);
      color: #ffffff;
    }
    .brand-logo {
      font-weight: 900;
      font-size: 1.35rem;
      letter-spacing: -0.4px;
      color: #ffffff;
      text-decoration: none;
    }
    .glass-pill {
      background: rgba(255, 255, 255, 0.24);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.48);
      color: #ffffff;
      border-radius: 10px;
      padding: 4px 10px;
      font-weight: 700;
      font-size: .82rem;
    }
    .glass-pill option {
      color: #111827;
      background: #ffffff;
    }
    .search-box {
      background: rgba(255, 255, 255, 0.88);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.9);
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.12);
    }
    .search-box select, .search-box input {
      border: 0;
      box-shadow: none !important;
      color: #111827;
      background: transparent;
    }
    .search-box input::placeholder { color: #6b7280; }
    .tile-card {
      background: var(--em-card);
      border-radius: 12px;
      padding: 12px 8px;
      text-align: center;
      text-decoration: none;
      color: var(--em-text);
      box-shadow: 0 1px 3px rgba(0,0,0,.06);
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 6px;
      height: 100%;
    }
    .tile-icon {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      display: grid;
      place-items: center;
      font-size: 1.45rem;
    }
    .tile-label {
      font-size: .78rem;
      font-weight: 600;
      line-height: 1.2;
    }
    .post-banner {
      background: #fff9db;
      border: 1px solid #f59f00;
      color: #7c5800;
      border-radius: 10px;
      font-weight: 700;
      font-size: .85rem;
    }
    .ad-card {
      background: var(--em-card);
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 1px 4px rgba(0,0,0,.08);
      height: 100%;
      display: flex;
      flex-direction: column;
    }
    .ad-img-wrap {
      position: relative;
      height: 165px;
      background: #f3f4f6;
    }
    .ad-img-wrap img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .ad-price {
      color: var(--em-indigo);
      font-weight: 800;
      font-size: 1rem;
    }
    .ad-meta {
      font-size: .74rem;
      color: var(--em-muted);
    }
    .btn-em-primary {
      background: linear-gradient(135deg, var(--em-indigo), var(--em-purple));
      color: #fff;
      border: 0;
    }
    .btn-em-primary:hover {
      background: linear-gradient(135deg, #4338ca, #7e22ce);
      color: #fff;
    }
    .bottom-nav {
      position: fixed;
      bottom: 0; left: 0; right: 0;
      background: #fff;
      border-top: 1px solid #e5e7eb;
      z-index: 1030;
      padding: 6px 0;
    }
    .bottom-nav a, .bottom-nav button {
      color: #4b5563;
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
    .bottom-nav .active-tab { color: var(--em-indigo); }
  </style>
</head>
<body>

<header class="glass-header">
  <div class="container" style="max-width:960px;">
    <div class="light-glass-panel">
      <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
        <a class="brand-logo" href="index.php"><?= htmlspecialchars($i18n['brand']) ?></a>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <?php if ($affiliateCode !== ''): ?>
            <span class="badge bg-warning text-dark">REF: <?= htmlspecialchars($affiliateCode) ?></span>
          <?php endif; ?>
          <select id="currencySelect" class="glass-pill" aria-label="Currency">
            <?php foreach (array_keys($rates) as $cur): ?>
              <option value="<?= $cur ?>" <?= $currency === $cur ? 'selected' : '' ?>><?= $cur ?></option>
            <?php endforeach; ?>
          </select>
          <button id="langToggle" class="glass-pill" type="button">
            <?= $lang === 'en' ? '🇪🇹 AM' : '🌐 EN' ?>
          </button>
          <?php if ($currentUser): ?>
            <span class="glass-pill" title="<?= htmlspecialchars($currentUser['email']) ?>">
              <?= htmlspecialchars($currentUser['name']) ?>
            </span>
            <button class="glass-pill" type="button" onclick="logoutUser()"><?= htmlspecialchars($i18n['logout_btn']) ?></button>
          <?php else: ?>
            <button class="glass-pill" type="button" data-bs-toggle="modal" data-bs-target="#authModal">
              <?= htmlspecialchars($i18n['login_btn']) ?>
            </button>
          <?php endif; ?>
        </div>
      </div>

      <div class="text-center fw-semibold mb-2 text-white" style="font-size:.95rem;">
        <?= htmlspecialchars($i18n['hero_prompt']) ?>
      </div>

      <form class="search-box row g-0 align-items-center" method="get" action="index.php">
        <input type="hidden" name="lang" value="<?= htmlspecialchars($lang) ?>">
        <input type="hidden" name="currency" value="<?= htmlspecialchars($currency) ?>">
        <div class="col-5 border-end">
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
          <button class="btn btn-link fw-bold px-3 text-decoration-none" style="color:var(--em-purple);" type="submit">🔍</button>
        </div>
      </form>
    </div>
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
          <div class="tile-icon" style="background:<?= $t['bg'] ?>;"><?= $t['icon'] ?></div>
          <span class="tile-label"><?= htmlspecialchars($t['label']) ?></span>
        </a>
      </div>
    <?php endforeach; ?>
  </section>

  <!-- Action Strip -->
  <div class="post-banner p-2 px-3 mb-3 d-flex justify-content-between align-items-center gap-2">
    <span>⚡ Source: <code><?= htmlspecialchars($source) ?></code></span>
    <div class="d-flex gap-2">
      <button class="btn btn-sm btn-warning fw-bold text-dark" type="button" onclick="openPostAd()">
        + <?= htmlspecialchars($i18n['post_ad']) ?>
      </button>
      <button class="btn btn-sm btn-em-primary fw-bold" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer">
        <?= htmlspecialchars($i18n['cart']) ?> (<span id="cartCount">0</span>)
      </button>
    </div>
  </div>

  <!-- Trending Section -->
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h6 fw-bold mb-0"><?= htmlspecialchars($i18n['trending']) ?></h2>
    <span class="small text-secondary"><?= count($products) ?> items</span>
  </div>

  <?php if (empty($products)): ?>
    <div class="bg-white rounded-3 p-4 text-center text-secondary"><?= htmlspecialchars($i18n['empty']) ?></div>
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
            </div>
            <div class="p-2 d-flex flex-column flex-grow-1">
              <div class="ad-price"><?= $rates[$currency]['symbol'] . number_format($converted, $rates[$currency]['decimals']) ?></div>
              <div class="fw-semibold text-dark small text-truncate" title="<?= htmlspecialchars($title) ?>"><?= htmlspecialchars($title) ?></div>
              <div class="ad-meta mt-auto pt-1">📍 <?= htmlspecialchars($loc) ?> · <?= htmlspecialchars($cond) ?></div>
              <button class="btn btn-sm btn-em-primary fw-bold mt-2 w-100" <?= $inStock ? '' : 'disabled' ?>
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

<!-- Bottom Nav -->
<nav class="bottom-nav">
  <div class="container d-flex justify-content-around align-items-center" style="max-width:960px;">
    <a href="index.php" class="active-tab">🏠<span><?= htmlspecialchars($i18n['nav_home']) ?></span></a>
    <a href="?cat=tech">🔖<span><?= htmlspecialchars($i18n['nav_saved']) ?></span></a>
    <button type="button" onclick="openPostAd()">➕<span><?= htmlspecialchars($i18n['nav_sell']) ?></span></button>
    <button type="button" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer">🛒<span><?= htmlspecialchars($i18n['cart']) ?></span></button>
    <a href="?format=json" target="_blank">⚡<span><?= htmlspecialchars($i18n['nav_api']) ?></span></a>
  </div>
</nav>

<!-- Auth Modal (Login / Sign Up with Email + Google OAuth) -->
<div class="modal fade" id="authModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><?= $lang === 'am' ? 'መጀመሪያ ይግቡ / ይመዝገቡ' : 'Login or Sign Up to Sell' ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <ul class="nav nav-pills nav-fill mb-3" role="tablist">
          <li class="nav-item">
            <button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#loginTab" type="button">
              <?= $lang === 'am' ? 'ግባ (Login)' : 'Login' ?>
            </button>
          </li>
          <li class="nav-item">
            <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#signupTab" type="button">
              <?= $lang === 'am' ? 'ተመዝገብ (Sign Up)' : 'Sign Up' ?>
            </button>
          </li>
        </ul>

        <div class="tab-content">
          <div class="tab-pane fade show active" id="loginTab">
            <form onsubmit="submitAuth(event, 'login')" class="vstack gap-2">
              <input type="email" name="email" class="form-control" placeholder="Email" required>
              <input type="password" name="password" class="form-control" placeholder="Password" minlength="6" required>
              <button type="submit" class="btn btn-em-primary fw-bold w-100 mt-1">
                <?= htmlspecialchars($i18n['login_submit']) ?>
              </button>
            </form>
          </div>
          <div class="tab-pane fade" id="signupTab">
            <form onsubmit="submitAuth(event, 'signup')" class="vstack gap-2">
              <input type="text" name="full_name" class="form-control" placeholder="<?= $lang === 'am' ? 'ሙሉ ስም' : 'Full Name' ?>" required>
              <input type="email" name="email" class="form-control" placeholder="Email" required>
              <input type="password" name="password" class="form-control" placeholder="Password (min 6 chars)" minlength="6" required>
              <button type="submit" class="btn btn-em-primary fw-bold w-100 mt-1">
                <?= $lang === 'am' ? 'አዲስ መለያ ፍጠር' : 'Create Account' ?>
              </button>
            </form>
          </div>
        </div>

        <hr class="my-3">
        <button type="button" class="btn btn-outline-dark fw-bold w-100" onclick="loginWithGoogle()">
          <?= htmlspecialchars($i18n['google_btn']) ?>
        </button>

        <div id="authMsg" class="small mt-2"></div>
      </div>
    </div>
  </div>
</div>

<!-- Post Ad Modal with Mandatory Seller Commission Agreement -->
<div class="modal fade" id="postAdModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="postAdForm" onsubmit="submitPostAd(event)">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><?= htmlspecialchars($i18n['modal_title']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body vstack gap-3">
        <div>
          <label class="form-label small fw-semibold"><?= htmlspecialchars($i18n['prod_name']) ?></label>
          <input type="text" name="name" class="form-control" required>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label small fw-semibold"><?= htmlspecialchars($i18n['prod_price']) ?></label>
            <input type="number" name="price" step="0.01" min="1" class="form-control" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold"><?= htmlspecialchars($i18n['commission_label']) ?></label>
            <input type="number" name="commission_rate" step="0.1" min="0.5" max="80" value="10" class="form-control" required>
          </div>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <select name="category" class="form-select">
              <option value="tech"><?= htmlspecialchars($i18n['tech']) ?></option>
              <option value="kitchen"><?= htmlspecialchars($i18n['kitchen']) ?></option>
              <option value="audio"><?= htmlspecialchars($i18n['audio']) ?></option>
            </select>
          </div>
          <div class="col-6">
            <select name="region" class="form-select">
              <option value="addis"><?= htmlspecialchars($i18n['addis']) ?></option>
              <option value="bole"><?= htmlspecialchars($i18n['bole']) ?></option>
              <option value="kera"><?= htmlspecialchars($i18n['kera']) ?></option>
              <option value="global"><?= htmlspecialchars($i18n['global']) ?></option>
            </select>
          </div>
        </div>
        <div class="alert alert-warning py-2 small mb-0">
          <?= htmlspecialchars($i18n['commission_hint']) ?>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="commission_agreed" id="commissionAgree" required>
          <label class="form-check-label small" for="commissionAgree">
            <?= htmlspecialchars($i18n['commission_agree']) ?>
          </label>
        </div>
        <pre id="postAdResult" class="bg-dark text-success p-2 rounded small mb-0" style="display:none;"></pre>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-em-primary w-100 fw-bold"><?= htmlspecialchars($i18n['submit_ad']) ?></button>
      </div>
    </form>
  </div>
</div>

<!-- Offcanvas Cart -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartDrawer">
  <div class="offcanvas-header border-bottom">
    <h5 class="offcanvas-title fw-bold"><?= htmlspecialchars($i18n['cart']) ?></h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column">
    <div id="cartItems" class="vstack gap-2 flex-grow-1"></div>
    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2">
      <span>Total</span>
      <span id="cartTotal" style="color:var(--em-indigo);">0</span>
    </div>
    <pre id="checkoutJson" class="bg-dark text-info p-2 rounded small mt-2" style="max-height:140px;overflow:auto;">{}</pre>
    <button class="btn btn-em-primary w-100 fw-bold mt-2" onclick="submitCheckout()">
      <?= htmlspecialchars($i18n['checkout']) ?>
    </button>
  </div>
</div>

<!-- Toast -->
<div class="toast-container position-fixed bottom-0 end-0 p-3 mb-5">
  <div id="cartToast" class="toast text-white border-0" style="background:linear-gradient(135deg,#4F46E5,#9333EA);" role="alert">
    <div class="d-flex">
      <div class="toast-body fw-semibold"><?= htmlspecialchars($i18n['toast_added']) ?></div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
</div>

<script>
  window.__cdnErrors = [];
  function showDiagBanner(text) {
    let el = document.getElementById('emDiagBanner');
    if (!el) {
      el = document.createElement('div');
      el.id = 'emDiagBanner';
      el.style = 'position:fixed;bottom:56px;left:10px;right:10px;background:#b91c1c;color:#fff;padding:10px 12px;z-index:9999;font-size:12px;border-radius:8px;box-shadow:0 6px 18px rgba(0,0,0,.25);';
      document.body.appendChild(el);
    }
    el.innerHTML = text;
  }
  window.addEventListener('error', function(ev) {
    if (ev && ev.target && (ev.target.tagName === 'SCRIPT' || ev.target.tagName === 'LINK')) {
      const src = ev.target.src || ev.target.href || 'asset';
      window.__cdnErrors.push(src);
      showDiagBanner('<strong>CDN Load Error:</strong> ' + src + ' (line 0 / cross-origin)');
      return;
    }
    if (ev && ev.message && ev.message !== 'Script error.') {
      showDiagBanner('<strong>JS Error:</strong> ' + ev.message + ' (line ' + (ev.lineno || 0) + ')');
    }
  }, true);
  function loadScriptFallback(primary, fallback, done) {
    const s = document.createElement('script');
    s.src = primary;
    s.async = false;
    s.onload = () => done && done(true);
    s.onerror = () => {
      if (!fallback) { done && done(false); return; }
      const f = document.createElement('script');
      f.src = fallback;
      f.async = false;
      f.onload = () => done && done(true);
      f.onerror = () => done && done(false);
      document.body.appendChild(f);
    };
    document.body.appendChild(s);
  }
</script>
<script>
  const RATE = <?= json_encode($rates[$currency]['rate']) ?>;
  const SYMBOL = <?= json_encode($rates[$currency]['symbol']) ?>;
  const DEC = <?= json_encode($rates[$currency]['decimals']) ?>;
  const CURRENCY = <?= json_encode($currency) ?>;
  const CURRENT_LANG = <?= json_encode($lang) ?>;
  const SUPABASE_URL = <?= json_encode($supabaseUrl) ?>;
  const SUPABASE_ANON_KEY = <?= json_encode($supabaseKey) ?>;
  let CURRENT_USER = <?= json_encode($currentUser ? ['email' => $currentUser['email'], 'name' => $currentUser['name']] : null, JSON_UNESCAPED_UNICODE) ?>;
  let cart = JSON.parse(localStorage.getItem('ethio_market_cart') || '[]');
  let syncingGoogle = false;
  let supabaseClient = null;

  function openModalById(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (window.bootstrap && window.bootstrap.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(el).show();
      return;
    }
    el.classList.add('show');
    el.style.display = 'block';
    el.removeAttribute('aria-hidden');
  }

  function closeModalById(id) {
    const el = document.getElementById(id);
    if (!el) return;
    if (window.bootstrap && window.bootstrap.Modal) {
      window.bootstrap.Modal.getInstance(el)?.hide();
      return;
    }
    el.classList.remove('show');
    el.style.display = 'none';
  }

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

  async function syncTokenWithPhp(accessToken) {
    if (!accessToken || syncingGoogle) return false;
    syncingGoogle = true;
    try {
      const res = await fetch('index.php?action=google_session', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ access_token: accessToken })
      });
      if (!res.ok) return false;
      const data = await res.json();
      CURRENT_USER = data.user || null;
      return true;
    } finally {
      syncingGoogle = false;
    }
  }

  async function loginWithGoogle() {
    const redirectTo = window.location.origin + '/index.php';
    if (supabaseClient) {
      const { error } = await supabaseClient.auth.signInWithOAuth({
        provider: 'google',
        options: { redirectTo }
      });
      if (error) {
        const msg = document.getElementById('authMsg');
        if (msg) {
          msg.className = 'small mt-2 text-danger fw-semibold';
          msg.textContent = error.message;
        }
      }
      return;
    }
    window.location.href = `${SUPABASE_URL}/auth/v1/authorize?provider=google&redirect_to=${encodeURIComponent(redirectTo)}`;
  }

  async function initAuthSession() {
    if (window.location.hash.includes('access_token=')) {
      const params = new URLSearchParams(window.location.hash.slice(1));
      const accessToken = params.get('access_token');
      if (accessToken && await syncTokenWithPhp(accessToken)) {
        history.replaceState(null, '', window.location.pathname + window.location.search);
        window.location.reload();
        return;
      }
    }

    if (supabaseClient) {
      const { data: { session } } = await supabaseClient.auth.getSession();
      if (session?.access_token && !CURRENT_USER) {
        if (await syncTokenWithPhp(session.access_token)) {
          if (window.location.search.includes('code=')) {
            const cleanUrl = new URL(window.location.href);
            cleanUrl.searchParams.delete('code');
            history.replaceState(null, '', cleanUrl.toString());
          }
          window.location.reload();
          return;
        }
      }

      supabaseClient.auth.onAuthStateChange(async (event, authSession) => {
        if ((event === 'SIGNED_IN' || event === 'TOKEN_REFRESHED') && authSession?.access_token && !CURRENT_USER) {
          if (await syncTokenWithPhp(authSession.access_token)) {
            window.location.reload();
          }
        }
      });
    }
  }

  async function openPostAd() {
    if (!CURRENT_USER && supabaseClient) {
      const { data: { session } } = await supabaseClient.auth.getSession();
      if (session?.access_token && await syncTokenWithPhp(session.access_token)) {
        window.location.reload();
        return;
      }
    }

    if (!CURRENT_USER) {
      openModalById('authModal');
      return;
    }
    openModalById('postAdModal');
  }

  async function submitAuth(e, action) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const msg = document.getElementById('authMsg');
    msg.className = 'small mt-2 text-secondary';
    msg.textContent = 'Processing...';

    const res = await fetch(`index.php?action=${action}`, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        full_name: fd.get('full_name') || '',
        email: fd.get('email'),
        password: fd.get('password')
      })
    });
    const data = await res.json();
    if (!res.ok) {
      msg.className = 'small mt-2 text-danger fw-semibold';
      msg.textContent = data.message || 'Authentication failed.';
      return;
    }

    CURRENT_USER = data.user;
    closeModalById('authModal');
    openModalById('postAdModal');
  }

  async function logoutUser() {
    if (supabaseClient) {
      await supabaseClient.auth.signOut();
    }
    await fetch('index.php?action=logout', { method: 'POST', credentials: 'same-origin' });
    window.location.reload();
  }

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
        <div class="d-flex justify-content-between align-items-center bg-light p-2 rounded border">
          <div>
            <div class="fw-semibold small">${i.name}</div>
            <div class="small" style="color:#4F46E5;">${fmt(i.price_etb)} × ${i.qty}</div>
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
    localStorage.setItem('ethio_market_cart', JSON.stringify(cart));
    renderCart();
    const t = document.getElementById('cartToast');
    if (t && window.bootstrap?.Toast) {
      window.bootstrap.Toast.getOrCreateInstance(t, { delay: 1400 }).show();
    }
  }

  function removeItem(idx) {
    cart.splice(idx, 1);
    localStorage.setItem('ethio_market_cart', JSON.stringify(cart));
    renderCart();
  }

  async function submitCheckout() {
    if (!cart.length) return;
    const res = await fetch('index.php?action=checkout', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ currency: CURRENCY, items: cart })
    });
    const data = await res.json();
    document.getElementById('checkoutJson').textContent = JSON.stringify(data, null, 2);
  }

  async function submitPostAd(e) {
    e.preventDefault();
    const form = e.target;
    const fd = new FormData(form);
    const payload = {
      name: fd.get('name'),
      price: Number(fd.get('price')),
      commission_rate: Number(fd.get('commission_rate')),
      category: fd.get('category'),
      region: fd.get('region'),
      commission_agreed: form.commission_agreed.checked
    };
    const res = await fetch('index.php?action=post_ad', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (res.status === 401) {
      CURRENT_USER = null;
      closeModalById('postAdModal');
      openModalById('authModal');
      return;
    }
    const out = document.getElementById('postAdResult');
    out.style.display = 'block';
    out.textContent = JSON.stringify(data, null, 2);
  }

  renderCart();

  loadScriptFallback(
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
    'https://unpkg.com/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
    () => {
      loadScriptFallback(
        'https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2',
        'https://unpkg.com/@supabase/supabase-js@2',
        () => {
          if (SUPABASE_URL && SUPABASE_ANON_KEY && SUPABASE_ANON_KEY !== 'YOUR_SUPABASE_ANON_KEY' && window.supabase) {
            supabaseClient = window.supabase.createClient(SUPABASE_URL, SUPABASE_ANON_KEY, {
              auth: {
                flowType: 'pkce',
                persistSession: true,
                autoRefreshToken: true,
                detectSessionInUrl: true
              }
            });
          }
          initAuthSession();
        }
      );
    }
  );
</script>
</body>
</html>
