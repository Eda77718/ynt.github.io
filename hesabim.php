<?php
require_once "core/config.php";

use YNTech\Models\User;

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: giris.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);
$userModel = new User($conn);
$user = $userModel->findById($user_id);

if (!$user) {
    header("Location: " . $site_url . "logout");
    exit;
}
$success = '';
$error = '';

// Döviz kuru çek
$usd_rate_res = $conn->query("SELECT rate FROM currency_rates WHERE currency = 'USD' LIMIT 1");
$usd_row = $usd_rate_res ? $usd_rate_res->fetch_assoc() : null;
$usd_rate = $usd_row ? (float)$usd_row['rate'] : 33.00;

// View routing
$view = $_GET['view'] ?? 'dashboard';

// Status messages from PRG redirects
$status = $_GET['status'] ?? '';
if ($status === 'profile_updated')  $success = 'Profiliniz başarıyla güncellendi.';
if ($status === 'address_added')    $success = 'Adres başarıyla eklendi.';
if ($status === 'address_updated')  $success = 'Adres başarıyla güncellendi.';
if ($status === 'address_deleted')  $success = 'Adres başarıyla silindi.';
if ($status === 'password_updated') $success = 'Şifreniz başarıyla değiştirildi.';
if ($status === 'account_closure_failed') $error = 'Hesap kapatılırken bir hata oluştu.';

// Security Layer
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
    $_POST = clean_input($_POST);
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $fullName = trim(implode(' ', array_filter([$firstName, $lastName], fn($v) => $v !== '')));
    if ($fullName === '') {
        $fullName = trim((string)($_SESSION['user_name'] ?? ''));
        if ($fullName === '') {
            $fullName = 'Kullanici';
        }
    }
    $phone = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
    $company = htmlspecialchars(trim($_POST['company'] ?? ''));
    $birthDate = !empty($_POST['birth_date']) ? $_POST['birth_date'] : null;

    $stmt = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, name = ?, phone = ?, company = ?, birth_date = ? WHERE id = ?");
    $stmt->bind_param("ssssssi", $firstName, $lastName, $fullName, $phone, $company, $birthDate, $user_id);
    
    if ($stmt->execute()) {
        $_SESSION['user_name'] = $fullName;
        header("Location: hesabim.php?view=profile&status=profile_updated");
        exit;
    } else {
        $error = "Profil güncellenirken bir hata oluştu.";
    }
    $stmt->close();
}

// ── Address CRUD ──────────────────────────────────────────
// ADD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['add_address'])) {
    $lbl   = $_POST['label']        ?? 'Ev';
    if ($lbl === 'Diğer' && !empty($_POST['label_custom'])) {
        $lbl = $_POST['label_custom'];
    }
    $fn    = $_POST['first_name']   ?? '';
    $ln    = $_POST['last_name']    ?? '';
    $ph    = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
    $city  = $_POST['city']         ?? '';
    $dist  = $_POST['district']     ?? '';
    $neigh = $_POST['neighborhood'] ?? '';
    $addr  = $_POST['address']      ?? '';
    $stmt  = $conn->prepare("INSERT INTO user_addresses (user_id,label,first_name,last_name,phone,city,district,neighborhood,address) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("issssssss", $user_id, $lbl, $fn, $ln, $ph, $city, $dist, $neigh, $addr);
    if ($stmt->execute()) { header("Location: hesabim.php?view=addresses&status=address_added"); exit; }
    $stmt->close();
}

// EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['edit_address'])) {
    $aid   = (int)($_POST['address_id'] ?? 0);
    if ($aid > 0) {
        $lbl   = $_POST['label']        ?? 'Ev';
        if ($lbl === 'Diğer' && !empty($_POST['label_custom'])) {
            $lbl = $_POST['label_custom'];
        }
        $fn    = $_POST['first_name']   ?? '';
        $ln    = $_POST['last_name']    ?? '';
        $ph    = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
        $city  = $_POST['city']         ?? '';
        $dist  = $_POST['district']     ?? '';
        $neigh = $_POST['neighborhood'] ?? '';
        $addr  = $_POST['address']      ?? '';
        $stmt  = $conn->prepare("UPDATE user_addresses SET label=?,first_name=?,last_name=?,phone=?,city=?,district=?,neighborhood=?,address=? WHERE id=? AND user_id=?");
        $stmt->bind_param("ssssssssii", $lbl, $fn, $ln, $ph, $city, $dist, $neigh, $addr, $aid, $user_id);
        if ($stmt->execute()) { header("Location: hesabim.php?view=addresses&status=address_updated"); exit; }
        $stmt->close();
    }
}

// DELETE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['delete_address'])) {
    $aid = (int)($_POST['address_id'] ?? 0);
    if ($aid > 0) {
        $stmt = $conn->prepare("DELETE FROM user_addresses WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $aid, $user_id);
        if ($stmt->execute()) { header("Location: hesabim.php?view=addresses&status=address_deleted"); exit; }
        $stmt->close();
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_pass = $_POST['current_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    // Kullanıcının mevcut bir şifresi var mı? (Google kayıtlarında null olabilir)
    $has_current_password = !empty($user['password']);

    if ($new_pass !== $confirm_pass) {
        $error = "Yeni şifreler birbiriyle eşleşmiyor.";
    } elseif ($has_current_password && !password_verify($current_pass, $user['password'])) {
        $error = "Mevcut şifreniz hatalı.";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed, $user_id);
        if ($stmt->execute()) {
            // Şifre güncellendiğinde yerel kullanıcı verisini de güncelle
            $user['password'] = $hashed;
            header("Location: hesabim.php?view=password&status=password_updated");
            exit;
        } else {
            $error = "Şifre güncellenirken bir hata oluştu.";
        }
        $stmt->close();
    }
}

// Fetch user data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch quote requests for this user's email
$quotes = [];
if ($user && !empty($user['email'])) {
    $stmt_quotes = $conn->prepare("SELECT * FROM quote_requests WHERE email = ? ORDER BY created_at DESC");
    $stmt_quotes->bind_param("s", $user['email']);
    $stmt_quotes->execute();
    $res_quotes = $stmt_quotes->get_result();
    while($q = $res_quotes->fetch_assoc()) {
        $quotes[] = $q;
    }
    $stmt_quotes->close();
}

// Fetch orders for this user (by user_id)
$user_orders = [];
$stmt_orders = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt_orders->bind_param("i", $user_id);
$stmt_orders->execute();
$res_orders = $stmt_orders->get_result();
while($o = $res_orders->fetch_assoc()) {
    $user_orders[] = $o;
}
$stmt_orders->close();

$usd_rate_res = $conn->query("SELECT rate FROM currency_rates WHERE currency = 'USD' LIMIT 1");
$usd_row = $usd_rate_res ? $usd_rate_res->fetch_assoc() : null;
$usd_rate = $usd_row ? (float)$usd_row['rate'] : 44.7844;

// Son sipariş kartlarında ürün linki için product_id -> url_slug map
$product_slug_map = [];
$product_ids = [];
foreach ($user_orders as $ord) {
    $ord_products = json_decode($ord['products'] ?? '[]', true);
    if (!is_array($ord_products)) continue;
    foreach ($ord_products as $p) {
        $pid = (int)($p['product_id'] ?? 0);
        if ($pid > 0) $product_ids[] = $pid;
    }
}
$product_ids = array_values(array_unique($product_ids));
if (!empty($product_ids)) {
    $id_list = implode(',', array_map('intval', $product_ids));
    $slug_res = $conn->query("SELECT id, url_slug FROM products WHERE id IN ($id_list)");
    if ($slug_res) {
        while ($pr = $slug_res->fetch_assoc()) {
            $product_slug_map[(int)$pr['id']] = (string)$pr['url_slug'];
        }
    }
}

// Fetch saved addresses
$user_addresses = [];
$stmt_addr = $conn->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY created_at ASC");
$stmt_addr->bind_param("i", $user_id);
$stmt_addr->execute();
$res_addr = $stmt_addr->get_result();
while ($a = $res_addr->fetch_assoc()) { $user_addresses[] = $a; }
$stmt_addr->close();

function maskPhone($phone) {
    $c = preg_replace('/[^0-9]/', '', $phone);
    $l = strlen($c);
    if ($l < 5) return $c;
    return substr($c, 0, 3) . str_repeat('*', max(0, $l - 5)) . substr($c, -2);
}
?>
<?php require_once "includes/head.php"; ?>
<title>Hesabım | YNTech</title>

<body class="bg-surface text-on-surface overflow-x-hidden">

  <?php require_once 'navbar.php'; ?>

  <main class="relative pt-28 md:pt-32 pb-20 px-4 sm:px-6 min-h-screen">
    <!-- Background Glows -->
    <div class="absolute top-0 right-0 w-[600px] h-[600px] bg-primary/5 rounded-full blur-[120px] translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-[500px] h-[500px] bg-emerald-500/5 rounded-full blur-[120px] -translate-x-1/2 translate-y-1/2 pointer-events-none"></div>

    <div class="max-w-7xl mx-auto relative">
      <?php
      $menu = [
          ['id' => 'dashboard', 'icon' => 'dashboard', 'label' => 'Kontrol Paneli'],
          ['id' => 'orders', 'icon' => 'shopping_basket', 'label' => 'Siparişlerim'],
          ['id' => 'quotes', 'icon' => 'request_quote', 'label' => 'Teklif Taleplerim'],
          ['id' => 'addresses', 'icon' => 'location_on', 'label' => 'Adres Bilgileri'],
          ['id' => 'profile', 'icon' => 'person', 'label' => 'Profil Bilgileri'],
          ['id' => 'password', 'icon' => 'lock', 'label' => 'Şifre Değiştir'],
          ['id' => 'delete_account', 'icon' => 'person_remove', 'label' => 'Hesabımı Sil'],
      ];
      ?>
      <div class="lg:hidden mb-6">
          <button type="button" onclick="openMobileDrawer()" class="w-full flex items-center justify-between gap-3 rounded-[2rem] bg-white/80 backdrop-blur-xl border border-slate-100 p-5 shadow-sm active:scale-[0.98] transition-all">
              <div class="flex items-center gap-3 min-w-0">
                  <span class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                      <span class="material-symbols-outlined text-[24px] notranslate" translate="no">menu_open</span>
                  </span>
                  <div class="min-w-0 text-left">
                      <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-1">Hesap Menüsü</p>
                      <p class="text-base font-black text-slate-900 truncate"><?= $user['name'] ?></p>
                  </div>
              </div>
              <div class="w-10 h-10 rounded-xl bg-slate-50 flex items-center justify-center text-slate-400">
                <span class="material-symbols-outlined notranslate" translate="no">expand_more</span>
              </div>
          </button>
      </div>


      <div class="flex flex-col lg:flex-row gap-6 lg:gap-10">
          
          <!-- Sidebar Navigation -->
          <aside class="hidden lg:block w-full lg:w-80 shrink-0">
              <div class="bg-white/70 backdrop-blur-3xl rounded-[2.5rem] p-8 border border-white shadow-2xl shadow-slate-200/50 sticky top-32">
                  <div class="flex items-center gap-4 mb-10 pb-10 border-b border-slate-100">
                      <div class="w-14 h-14 bg-gradient-to-br from-primary to-blue-600 text-white rounded-2xl flex items-center justify-center text-xl font-black shadow-lg shadow-primary/20">
                          <?= strtoupper(substr($user['name'], 0, 1)) ?>
                      </div>
                      <div>
                          <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-1">Hoş Geldiniz</p>
                          <h2 class="text-lg font-black text-slate-900 leading-tight"><?= htmlspecialchars($user['name']) ?></h2>
                      </div>
                  </div>

                  <nav class="space-y-2">
                      <?php foreach ($menu as $item):
                          $is_active = $view === $item['id'];
                      ?>
                      <a href="?view=<?= $item['id'] ?>" class="flex items-center gap-4 px-6 py-4 rounded-2xl font-bold transition-all group <?= $is_active ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' ?>">
                          <span class="material-symbols-outlined transition-transform group-hover:scale-110 notranslate" translate="no"><?= $item['icon'] ?></span>
                          <span class="text-sm"><?= $item['label'] ?></span>
                      </a>
                      <?php endforeach; ?>

                      <div class="pt-6 mt-6 border-t border-slate-100">
                          <a href="<?= $site_url ?>logout" class="flex items-center gap-4 px-6 py-4 rounded-2xl font-bold text-red-500 hover:bg-red-50 transition-all group">
                              <span class="material-symbols-outlined transition-transform group-hover:translate-x-1 notranslate" translate="no">logout</span>
                              <span class="text-sm">Güvenli Çıkış</span>
                          </a>
                      </div>

                      <div class="mt-8 p-6 rounded-3xl bg-emerald-50 border border-emerald-100 relative overflow-hidden group">
                          <div class="absolute top-0 right-0 w-24 h-24 bg-emerald-100/50 rounded-full -mr-12 -mt-12 transition-transform group-hover:scale-110"></div>
                          <div class="relative z-10">
                              <p class="text-[10px] font-black text-emerald-600 uppercase tracking-widest mb-1">Desteğe mi İhtiyacınız Var?</p>
                              <h4 class="text-sm font-black text-slate-900 mb-4 leading-tight">Müşteri temsilcimize hemen ulaşın.</h4>
                              <a href="https://wa.me/905000000000?text=Merhaba,%20hesabımla%20ilgili%20destek%20almak%20istiyorum." 
                                 target="_blank" 
                                 class="flex items-center justify-center gap-2 w-full py-3 bg-white text-emerald-600 rounded-xl font-black text-xs shadow-sm hover:shadow-md transition-all active:scale-95">
                                  <svg viewBox="0 0 24 24" class="w-4 h-4 fill-current" xmlns="http://www.w3.org/2000/svg"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766 0-3.18-2.587-5.771-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793 0-.853.448-1.273.607-1.446.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.101-.177.217-.076.39.101.173.449.742.961 1.2.66.589 1.217.773 1.391.859.174.087.275.072.376-.044.101-.116.433-.506.549-.68.116-.174.231-.145.39-.087.159.058 1.012.477 1.185.564.173.087.289.129.332.202.043.073.043.419-.101.824z"/></svg>
                                  WP DESTEK HATTI
                              </a>
                          </div>
                      </div>
                  </nav>
              </div>
          </aside>

          <!-- Main Content Area -->
          <div class="flex-1">
              
              <?php if ($success): ?>
              <div class="mb-8 bg-emerald-50 text-emerald-600 p-6 rounded-[2rem] border border-emerald-100 flex items-center gap-4 animate-fade-in">
                  <span class="material-symbols-outlined notranslate" translate="no">check_circle</span>
                  <p class="text-sm font-bold"><?= $success ?></p>
              </div>
              <?php endif; ?>
              
              <?php if ($error): ?>
              <div class="mb-8 bg-red-50 text-red-600 p-6 rounded-[2rem] border border-red-100 flex items-center gap-4 animate-fade-in">
                  <span class="material-symbols-outlined notranslate" translate="no">error</span>
                  <p class="text-sm font-bold"><?= $error ?></p>
              </div>
              <?php endif; ?>

              <div class="bg-white/60 backdrop-blur-3xl rounded-[2rem] md:rounded-[3rem] p-5 md:p-12 border border-white shadow-2xl relative overflow-hidden min-h-[600px]">
                  
                  <?php switch($view): 
                      case 'dashboard': ?>
                      <!-- VIEW: DASHBOARD -->
                      <div class="animate-fade-in">
                          <h2 class="text-3xl md:text-4xl font-black tracking-tighter mb-8">Kontrol Paneli</h2>
                          
                          <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-12">
                              <div class="bg-gradient-to-br from-primary to-blue-700 p-8 rounded-[2.5rem] text-white shadow-xl shadow-primary/20 relative overflow-hidden group">
                                  <div class="absolute top-0 right-0 p-8 opacity-10 group-hover:scale-125 transition-transform duration-700">
                                      <span class="material-symbols-outlined text-8xl notranslate" translate="no">shopping_cart</span>
                                  </div>
                                  <p class="text-[10px] font-black uppercase tracking-widest mb-2 opacity-80">Toplam Sipariş</p>
                                  <h3 class="text-5xl font-black mb-6"><?= count($user_orders) ?></h3>
                                  <a href="?view=orders" class="inline-flex items-center gap-2 text-xs font-black uppercase tracking-widest bg-white/20 hover:bg-white/30 px-6 py-3 rounded-xl transition-all">Siparişlerime Git</a>
                              </div>
                              <div class="bg-slate-900 p-8 rounded-[2.5rem] text-white shadow-xl shadow-slate-900/20 relative overflow-hidden group">
                                  <div class="absolute top-0 right-0 p-8 opacity-10 group-hover:scale-125 transition-transform duration-700">
                                      <span class="material-symbols-outlined text-8xl notranslate" translate="no">request_quote</span>
                                  </div>
                                  <p class="text-[10px] font-black uppercase tracking-widest mb-2 opacity-80">Teklif Talepleri</p>
                                  <h3 class="text-5xl font-black mb-6"><?= count($quotes) ?></h3>
                                  <a href="?view=quotes" class="inline-flex items-center gap-2 text-xs font-black uppercase tracking-widest bg-white/10 hover:bg-white/20 px-6 py-3 rounded-xl transition-all">Taleplerime Git</a>
                              </div>
                          </div>

                          <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                              <div>
                                  <h4 class="text-lg font-black mb-6 flex items-center gap-2">
                                      <span class="w-2 h-8 bg-primary rounded-full"></span> Son Siparişlerim
                                  </h4>
                                  <div class="space-y-4">
                                      <?php if (empty($user_orders)): ?>
                                          <p class="text-slate-400 text-sm font-medium">Henüz siparişiniz yok.</p>
                                      <?php else: ?>
                                          <?php
                                          $status_map_dashboard = [
                                              'beklemede' => 'Sipariş Alındı',
                                              'onaylandi' => 'Onaylandı',
                                              'kargolandi' => 'Kargolandı',
                                              'tamamlandi' => 'Tamamlandı'
                                          ];
                                          ?>
                                          <?php foreach(array_slice($user_orders, 0, 3) as $o): ?>
                                              <?php
                                              $is_usd = ($o['currency'] == 'USD');
                                              $paid_tl = $is_usd ? ((float)$o['total_amount'] * $usd_rate) : (float)$o['total_amount'];
                                              $status_text = $status_map_dashboard[$o['status']] ?? ucfirst((string)$o['status']);
                                              $order_products = json_decode($o['products'] ?? '[]', true);
                                              $product_preview = [];
                                              $product_images = [];
                                              if (is_array($order_products)) {
                                                  foreach (array_slice($order_products, 0, 2) as $p) {
                                                      $p_name = trim((string)($p['name'] ?? $p['title'] ?? 'Ürün'));
                                                      $p_qty = (int)($p['quantity'] ?? 1);
                                                      $pid = (int)($p['product_id'] ?? 0);
                                                      $slug = $product_slug_map[$pid] ?? '';
                                                      $plink = $slug !== '' ? ('urun-' . $slug) : '';
                                                      $product_preview[] = [
                                                          'text' => $p_name . ' x' . max(1, $p_qty),
                                                          'link' => $plink
                                                      ];
                                                      if (!empty($p['img'])) $product_images[] = (string)$p['img'];
                                                  }
                                              }
                                              ?>
                                              <div
                                                  class="flex items-center justify-between p-4 bg-slate-50 rounded-2xl border border-slate-100 cursor-pointer hover:border-primary/30 transition-all"
                                                  onclick='openOrderDetailModal(<?= htmlspecialchars(json_encode($o, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE), ENT_QUOTES, "UTF-8") ?>)'
                                              >
                                                  <div class="min-w-0">
                                                      <p class="text-sm font-black text-slate-800"><?= $o['order_number'] ?></p>
                                                      <p class="text-[10px] text-slate-400 font-bold"><?= date('d.m.Y', strtotime($o['created_at'])) ?> • <?= htmlspecialchars($status_text) ?></p>
                                                      <?php if (!empty($product_preview)): ?>
                                                      <div class="mt-1 space-y-1">
                                                          <div class="flex items-center -space-x-2">
                                                              <?php foreach (array_slice($product_images, 0, 3) as $img): ?>
                                                              <img src="<?= htmlspecialchars($img) ?>" class="w-6 h-6 rounded-full border-2 border-white object-cover bg-white" alt="Ürün">
                                                              <?php endforeach; ?>
                                                          </div>
                                                          <p class="text-[11px] text-slate-600 font-bold truncate">
                                                              <?php foreach ($product_preview as $idx => $pv): ?>
                                                                  <?php if (!empty($pv['link'])): ?>
                                                                      <a href="<?= htmlspecialchars($pv['link']) ?>" class="hover:text-primary underline-offset-2 hover:underline" onclick="event.stopPropagation();"><?= htmlspecialchars($pv['text']) ?></a><?= $idx < count($product_preview) - 1 ? ', ' : '' ?>
                                                                  <?php else: ?>
                                                                      <?= htmlspecialchars($pv['text']) ?><?= $idx < count($product_preview) - 1 ? ', ' : '' ?>
                                                                  <?php endif; ?>
                                                              <?php endforeach; ?>
                                                              <?php if (is_array($order_products) && count($order_products) > 2): ?> +<?= count($order_products) - 2 ?> ürün<?php endif; ?>
                                                          </p>
                                                      </div>
                                                      <?php endif; ?>
                                                  </div>
                                                  <div class="text-right shrink-0">
                                                      <span class="text-xs font-black text-primary whitespace-nowrap">₺ <?= number_format($paid_tl, 2, ',', '.') ?></span>
                                                      <?php if($is_usd): ?>
                                                      <p class="text-[10px] text-slate-400 font-bold">$ <?= number_format((float)$o['total_amount'], 2, ',', '.') ?></p>
                                                      <?php endif; ?>
                                                  </div>
                                              </div>
                                          <?php endforeach; ?>
                                          <?php if (count($user_orders) > 3): ?>
                                              <a href="?view=orders" class="inline-block mt-2 text-[10px] font-black uppercase tracking-widest text-primary hover:underline pl-4">
                                                  Tüm Siparişlerimi Gör (<?= count($user_orders) ?>)
                                              </a>
                                          <?php endif; ?>
                                      <?php endif; ?>
                                  </div>
                              </div>
                              <div>
                                  <h4 class="text-lg font-black mb-6 flex items-center gap-2">
                                      <span class="w-2 h-8 bg-slate-900 rounded-full"></span> Profil Özeti
                                  </h4>
                                  <div class="bg-slate-50 rounded-[2rem] p-8 border border-slate-100 flex flex-col items-center text-center">
                                      <div class="w-20 h-20 bg-white rounded-3xl flex items-center justify-center text-3xl font-black text-primary shadow-sm mb-4">
                                          <?= strtoupper(substr($user['name'], 0, 1)) ?>
                                      </div>
                                      <h5 class="text-xl font-black text-slate-900"><?= htmlspecialchars($user['name']) ?></h5>
                                      <p class="text-sm text-slate-500 font-medium mb-6"><?= htmlspecialchars($user['email']) ?></p>
                                      <a href="?view=profile" class="text-xs font-black uppercase tracking-widest text-primary hover:underline">Bilgileri Düzenle</a>
                                  </div>
                              </div>
                          </div>
                      </div>
                      <?php break; ?>

                      <?php case 'orders': ?>
                      <!-- VIEW: ORDERS -->
                      <div class="animate-fade-in">
                          <h2 class="text-2xl font-black tracking-tight mb-8 px-2 flex items-center gap-3">
                              <span class="w-2 h-8 bg-primary rounded-full"></span>
                              Siparişlerim
                          </h2>
                          <?php if (empty($user_orders)): ?>
                              <div class="text-center py-20 bg-slate-50 rounded-[2.5rem] border-2 border-dashed border-slate-100">
                                  <span class="material-symbols-outlined text-8xl text-slate-200 mb-6 notranslate" translate="no">shopping_basket</span>
                                  <p class="text-slate-500 font-bold text-lg">Henüz hiç siparişiniz bulunmuyor.</p>
                                  <a href="kategoriler" class="inline-block mt-6 px-10 py-4 bg-primary text-white font-black rounded-2xl shadow-xl shadow-primary/20 hover:scale-105 transition-all">ALIŞVERİŞE BAŞLA</a>
                              </div>
                          <?php else: ?>
                              <div class="space-y-4">
                                  <?php foreach($user_orders as $o): 
                                      $status_map = [
                                          'beklemede' => ['text' => 'Alındı', 'color' => 'bg-amber-50 text-amber-600 border-amber-100'],
                                          'onaylandi' => ['text' => 'Onaylandı', 'color' => 'bg-blue-50 text-blue-600 border-blue-100'],
                                          'kargolandi' => ['text' => 'Kargoda', 'color' => 'bg-purple-50 text-purple-600 border-purple-100'],
                                          'tamamlandi' => ['text' => 'Tamamlandı', 'color' => 'bg-emerald-50 text-emerald-600 border-emerald-100']
                                      ];
                                      $st = $status_map[$o['status']] ?? ['text' => $o['status'], 'color' => 'bg-slate-100 text-slate-600 border-slate-200'];
                                      $is_usd_order = ($o['currency'] == 'USD');
                                      $paid_total_tl = $is_usd_order ? ((float)$o['total_amount'] * $usd_rate) : (float)$o['total_amount'];
                                  ?>
                                  <div
                                      class="bg-white rounded-3xl p-5 md:p-6 border border-slate-100 hover:border-primary/20 hover:shadow-xl hover:shadow-slate-200/50 transition-all group relative cursor-pointer"
                                      role="button"
                                      tabindex="0"
                                      onclick='openOrderDetailModal(<?= htmlspecialchars(json_encode($o, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE), ENT_QUOTES, "UTF-8") ?>)'
                                      onkeydown="if(event.key==='Enter' || event.key===' '){ event.preventDefault(); this.click(); }"
                                  >
                                      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                                          <!-- Sol Taraf: Sipariş No ve Tarih -->
                                          <div class="flex items-center gap-5">
                                              <div class="w-12 h-12 bg-slate-50 rounded-xl flex items-center justify-center text-primary group-hover:scale-110 transition-transform">
                                                  <span class="material-symbols-outlined text-2xl notranslate" translate="no">package_2</span>
                                              </div>
                                              <div>
                                                  <div class="flex items-center gap-3 mb-0.5">
                                                      <span class="text-sm font-black text-slate-900"><?= $o['order_number'] ?></span>
                                                      <span class="px-3 py-1 rounded-lg text-[9px] font-black uppercase tracking-widest border <?= $st['color'] ?>">
                                                          <?= $st['text'] ?>
                                                      </span>
                                                  </div>
                                                  <p class="text-[11px] text-slate-400 font-bold"><?= date('d.m.Y', strtotime($o['created_at'])) ?></p>
                                              </div>
                                          </div>
                                          
                                          <!-- Orta: Ürün Görselleri -->
                                          <div class="flex items-center gap-4 flex-1 lg:justify-center">
                                              <div class="flex -space-x-3">
                                                  <?php
                                                  $prods = json_decode($o['products'], true);
                                                  if(is_array($prods)):
                                                      foreach(array_slice($prods, 0, 3) as $p):
                                                  ?>
                                                      <div class="w-10 h-10 rounded-xl overflow-hidden border-2 border-white bg-slate-50 shadow-sm" title="<?= htmlspecialchars($p['name']) ?>">
                                                          <img src="<?= htmlspecialchars($p['img']) ?>" class="w-full h-full object-cover">
                                                      </div>
                                                  <?php endforeach; 
                                                  if(count($prods) > 3): ?>
                                                      <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center text-[9px] font-black border-2 border-white shadow-sm">
                                                          +<?= count($prods) - 3 ?>
                                                      </div>
                                                  <?php endif; endif; ?>
                                              </div>
                                              <span class="text-[11px] font-bold text-slate-400 italic"><?= count($prods) ?> Kalem Ürün</span>
                                          </div>

                                          <!-- Sağ Taraf: Fiyat ve Aksiyon -->
                                          <div class="flex items-center justify-between lg:justify-end gap-6 pt-4 lg:pt-0 border-t lg:border-t-0 border-slate-50">
                                              <div class="text-left lg:text-right">
                                                  <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-0.5">Toplam</p>
                                                  <p class="text-lg font-black text-primary">₺ <?= number_format($paid_total_tl, 2, ',', '.') ?></p>
                                                  <?php if($is_usd_order): ?>
                                                  <p class="text-[10px] text-slate-400 font-bold">$ <?= number_format((float)$o['total_amount'], 2, ',', '.') ?></p>
                                                  <?php endif; ?>
                                              </div>
                                              <a href="siparis-takip?order_number=<?= $o['order_number'] ?>&email=<?= urlencode($user['email']) ?>" class="px-6 py-3 bg-slate-900 text-white rounded-xl font-black text-[10px] tracking-widest hover:bg-primary transition-all shadow-lg shadow-slate-900/10 flex items-center gap-2 relative z-10" onclick="event.stopPropagation();">
                                                  TAKİP ET
                                              </a>
                                          </div>
                                      </div>
                                  </div>
                                  <?php endforeach; ?>
                              </div>

                           <?php endif; ?>
                       </div>
                      </div>
                      <?php break; ?>

                      <?php case 'quotes': ?>
                      <!-- VIEW: QUOTES -->
                      <div class="animate-fade-in">
                          <h2 class="text-3xl md:text-4xl font-black tracking-tighter mb-8">Teklif Taleplerim</h2>
                          <?php if (empty($quotes)): ?>
                              <div class="text-center py-20 bg-slate-50 rounded-[3rem] border-2 border-dashed border-slate-100">
                                  <span class="material-symbols-outlined text-8xl text-slate-200 mb-6 notranslate" translate="no">request_quote</span>
                                  <p class="text-slate-500 font-bold text-lg">Henüz hiç teklif talebiniz bulunmuyor.</p>
                                  <a href="kategoriler" class="inline-block mt-6 px-10 py-4 bg-slate-900 text-white font-black rounded-2xl shadow-xl shadow-slate-900/20 hover:scale-105 transition-all">ÜRÜNLERİ İNCELE</a>
                              </div>
                          <?php else: ?>
                              <div class="space-y-6">
                                  <?php foreach($quotes as $q): 
                                      $status_color = 'bg-slate-100 text-slate-600 border-slate-200';
                                      $status_text = 'Beklemede';
                                      if ($q['status'] === 'yeni') { $status_color = 'bg-blue-50 text-blue-600 border-blue-100'; $status_text = 'Değerlendiriliyor'; }
                                      if ($q['status'] === 'tamamlandi') { $status_color = 'bg-emerald-50 text-emerald-600 border-emerald-100'; $status_text = 'Yanıtlandı'; }
                                  ?>
                                  <div class="bg-white rounded-[2.5rem] p-6 md:p-8 border border-slate-100 dark:border-slate-800 hover:border-primary/20 hover:shadow-xl transition-all group relative overflow-hidden">
                                      <!-- Mobile Background Glow -->
                                      <div class="absolute top-0 right-0 w-32 h-32 bg-primary/5 rounded-full -mr-16 -mt-16 blur-2xl md:hidden"></div>
                                      
                                      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 mb-8">
                                          <div class="flex items-center gap-5">
                                              <div class="w-14 h-14 bg-slate-50 dark:bg-slate-950 rounded-2xl flex items-center justify-center border border-slate-100 dark:border-slate-800 shadow-inner group-hover:scale-110 transition-transform">
                                                  <span class="material-symbols-outlined text-3xl text-primary notranslate" translate="no">description</span>
                                              </div>
                                              <div>
                                                  <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest block mb-1">Talep Tarihi</span>
                                                  <span class="text-lg font-black text-slate-900 dark:text-white"><?= date('d.m.Y H:i', strtotime($q['created_at'])) ?></span>
                                              </div>
                                          </div>
                                          <div class="px-5 py-2.5 rounded-xl text-[10px] font-black uppercase tracking-widest border <?= $status_color ?> shadow-sm">
                                              <?= $status_text ?>
                                          </div>
                                      </div>
                                      <div class="bg-slate-50/50 dark:bg-slate-950/50 p-6 rounded-3xl border border-slate-100 dark:border-slate-800 shadow-inner">
                                          <div class="flex items-center justify-between mb-4 border-b border-slate-100 dark:border-slate-800 pb-3">
                                              <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Talep Edilen Ürünler</span>
                                              <span class="px-2.5 py-1 bg-white dark:bg-slate-900 rounded-lg text-[9px] font-black text-primary border border-slate-100 dark:border-slate-800"><?= $q['total_items'] ?> Ürün</span>
                                          </div>
                                          <div class="text-sm font-bold text-slate-600 dark:text-slate-400 space-y-3">
                                              <?php
                                              $prods = json_decode($q['products'], true);
                                              if(is_array($prods)):
                                                  foreach($prods as $p):
                                              ?>
                                                  <div class="flex items-center justify-between group/item">
                                                      <span class="flex items-center gap-2">
                                                          <span class="w-1 h-1 rounded-full bg-primary/40 group-hover/item:bg-primary transition-colors"></span>
                                                          <?= htmlspecialchars($p['title'] ?? $p['name'] ?? 'Ürün') ?>
                                                      </span>
                                                      <span class="text-slate-400 dark:text-slate-500 font-black text-[10px] uppercase tracking-widest"><?= ($p['quantity'] ?? 1) ?> Adet</span>
                                                  </div>
                                              <?php endforeach; endif; ?>
                                          </div>
                                      </div>
                                  </div>
                                  <?php endforeach; ?>
                              </div>
                          <?php endif; ?>
                      </div>
                      <?php break; ?>

                      <?php case 'profile': ?>
                      <!-- VIEW: PROFILE -->
                      <div class="animate-fade-in">
                          <h2 class="text-3xl md:text-4xl font-black tracking-tighter mb-4">Profil Bilgileri</h2>
                          <p class="text-slate-500 mb-10 font-medium italic">Hesap bilgilerinizi ve iletişim detaylarınızı buradan güncelleyebilirsiniz.</p>
                          
                          <form method="POST" action="" class="max-w-xl space-y-8">
                              <input type="hidden" name="update_profile" value="1">
                              
                              <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                  <div class="space-y-1">
                                      <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4 mb-2 block">Ad</label>
                                      <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" class="w-full px-6 py-4 bg-slate-50 rounded-2xl border border-transparent focus:border-primary/20 focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all font-bold text-sm outline-none">
                                  </div>
                                  <div class="space-y-1">
                                      <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4 mb-2 block">Soyadı</label>
                                      <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" class="w-full px-6 py-4 bg-slate-50 rounded-2xl border border-transparent focus:border-primary/20 focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all font-bold text-sm outline-none">
                                  </div>
                                  <div class="space-y-1 md:col-span-2">
                                      <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4 mb-2 block">E-Posta Adresi</label>
                                      <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled class="w-full px-6 py-4 bg-slate-100 text-slate-400 rounded-2xl border-none font-bold text-sm cursor-not-allowed">
                                  </div>
                                  <div class="space-y-1">
                                      <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4 mb-2 block">Telefon Numarası</label>
                                      <input type="text" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" class="w-full px-6 py-4 bg-slate-50 rounded-2xl border border-transparent focus:border-primary/20 focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all font-bold text-sm outline-none">
                                  </div>
                                  <div class="space-y-1">
                                      <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4 mb-2 block">Doğum Tarihi</label>
                                      <input type="date" name="birth_date" value="<?= $user['birth_date'] ?>" class="w-full px-6 py-4 bg-slate-50 rounded-2xl border border-transparent focus:border-primary/20 focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all font-bold text-sm outline-none">
                                  </div>
                                  <div class="space-y-1 md:col-span-2">
                                      <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4 mb-2 block">Şirket Ünvanı</label>
                                      <input type="text" name="company" value="<?= htmlspecialchars($user['company']) ?>" class="w-full px-6 py-4 bg-slate-50 rounded-2xl border border-transparent focus:border-primary/20 focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all font-bold text-sm outline-none">
                                  </div>
                              </div>
                              <div class="pt-10 border-t border-slate-50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 sm:gap-6">
                                  <button type="submit" class="relative group px-16 py-5 bg-slate-900 text-white rounded-[2rem] font-black text-sm tracking-widest overflow-hidden transition-all hover:scale-105 active:scale-95 shadow-xl shadow-slate-900/10">
                                      <div class="absolute inset-0 bg-gradient-to-r from-primary/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
                                      <span class="relative flex items-center gap-2">
                                          BİLGİLERİ GÜNCELLE
                                          <span class="material-symbols-outlined text-sm group-hover:translate-x-1 transition-transform notranslate" translate="no">arrow_forward</span>
                                      </span>
                                  </button>
                                  <button type="button" onclick="confirmAccountClosure()" class="text-[10px] font-black text-slate-400 hover:text-red-500 transition-all uppercase tracking-widest underline underline-offset-4 decoration-2 decoration-slate-200 hover:decoration-red-200">Hesabımı Kapat</button>
                              </div>
                          </form>
                      </div>
                      <?php break; ?>

                      <?php case 'addresses': ?>
                      <!-- VIEW: ADDRESSES -->
                      <div id="address-container" class="animate-fade-in relative min-h-[400px]">

                          <!-- LIST VIEW -->
                          <div id="address-list-view" class="transition-all duration-300">
                              <!-- Header -->
                          <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8 pb-6 border-b border-slate-50">
                              <div>
                                  <h2 class="text-3xl font-black tracking-tighter">Adres Bilgilerim</h2>
                                  <p class="text-slate-400 font-medium text-sm mt-1">Kayıtlı adreslerinizi buradan yönetin.</p>
                              </div>
                              <button onclick="openAddressModal()" class="shrink-0 flex items-center gap-2 px-5 py-3 bg-slate-900 text-white rounded-2xl font-black text-xs tracking-widest hover:bg-primary transition-all shadow-lg shadow-slate-900/10">
                                  <span class="material-symbols-outlined text-base notranslate" translate="no">add</span>
                                  Yeni Adres Ekle
                              </button>
                          </div>

                          <?php if (empty($user_addresses)): ?>
                          <!-- Empty State -->
                          <div class="text-center py-24 bg-slate-50/80 rounded-[2.5rem] border-2 border-dashed border-slate-100">
                              <span class="material-symbols-outlined text-7xl text-slate-200 block mb-5 notranslate" translate="no">location_off</span>
                              <p class="text-slate-400 font-bold text-base mb-1">Henüz kayıtlı adresiniz yok.</p>
                              <p class="text-slate-300 text-sm font-medium mb-8">Siparişleriniz için adres ekleyin.</p>
                              <button onclick="openAddressModal()" class="inline-flex items-center gap-2 px-8 py-3.5 bg-slate-900 text-white font-black rounded-2xl shadow-xl shadow-slate-900/15 hover:bg-primary transition-all text-sm tracking-widest">
                                  <span class="material-symbols-outlined text-base notranslate" translate="no">add</span> Adres Ekle
                              </button>
                          </div>
                          <?php else: ?>
                          <!-- Address Cards -->
                          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                              <?php
                              $labelColors = [
                                  'Ev'    => 'bg-blue-50 text-blue-600',
                                  'İş'    => 'bg-violet-50 text-violet-600',
                                  'Diğer' => 'bg-slate-100 text-slate-500',
                              ];
                              foreach ($user_addresses as $addr):
                                  $lc = $labelColors[$addr['label']] ?? 'bg-slate-100 text-slate-500';
                              ?>
                              <div class="bg-slate-50 rounded-[1.5rem] border border-slate-100 overflow-hidden hover:border-slate-200 hover:shadow-lg hover:shadow-slate-200/60 transition-all">
                                  <!-- Card Header -->
                                  <div class="flex items-center justify-between px-5 pt-5 pb-4">
                                      <span class="inline-flex items-center px-3 py-1 rounded-xl text-[11px] font-black uppercase tracking-widest <?= $lc ?>">
                                          <?= htmlspecialchars($addr['label']) ?>
                                      </span>
                                      <button onclick="openEditModal(<?= $addr['id'] ?>)" class="flex items-center gap-1.5 text-[11px] font-black text-slate-400 hover:text-primary transition-colors">
                                          <span class="material-symbols-outlined text-base notranslate" translate="no">edit</span>
                                          Düzenle
                                      </button>
                                  </div>
                                  <!-- Divider -->
                                  <div class="mx-5 border-t border-slate-100"></div>
                                  <!-- Card Body -->
                                  <div class="px-5 py-4 space-y-0.5">
                                      <p class="font-black text-slate-900 text-sm"><?= htmlspecialchars($addr['first_name'] . ' ' . $addr['last_name']) ?></p>
                                      <?php if (!empty($addr['neighborhood'])): ?>
                                      <p class="text-slate-500 text-sm"><?= htmlspecialchars($addr['neighborhood']) ?> Mah.</p>
                                      <?php endif; ?>
                                      <p class="text-slate-600 text-sm"><?= htmlspecialchars($addr['address']) ?></p>
                                      <p class="text-slate-600 text-sm"><?= htmlspecialchars($addr['district']) ?>/<?= htmlspecialchars($addr['city']) ?></p>
                                  </div>
                                  <!-- Card Footer -->
                                  <div class="flex items-center justify-between px-5 pb-4 pt-3 border-t border-slate-100 mt-1">
                                      <p class="text-slate-400 font-mono text-xs tracking-wider"><?= maskPhone($addr['phone']) ?></p>
                                      <form method="POST" action="" onsubmit="return confirm('Bu adresi silmek istediğinizden emin misiniz?')">
                                          <input type="hidden" name="delete_address" value="1">
                                          <input type="hidden" name="address_id" value="<?= $addr['id'] ?>">
                                          <button type="submit" class="text-slate-300 hover:text-red-400 transition-colors flex items-center">
                                              <span class="material-symbols-outlined text-[20px] notranslate" translate="no">delete</span>
                                          </button>
                                      </form>
                                  </div>
                              </div>
                              <?php endforeach; ?>
                          </div>
                          <?php endif; ?>
                          </div>
                          <!-- END LIST VIEW -->

                          <!-- FORM VIEW (Hidden by default) -->
                          <div id="address-form-view" class="hidden fixed inset-0 z-[9999] bg-slate-900/50 backdrop-blur-sm p-4 md:p-6 items-center justify-center" onclick="closeAddressForm(event)">
                              <form id="address-form" method="POST" action="" onclick="event.stopPropagation()" class="w-full max-w-3xl max-h-[90vh] overflow-y-auto bg-white/95 dark:bg-slate-900/95 backdrop-blur-xl p-7 rounded-[2.5rem] border border-white/40 dark:border-slate-800/50 shadow-2xl mb-0">
                                  <input type="hidden" name="add_address"  id="fld-add"  value="1">
                                  <input type="hidden" name="edit_address" id="fld-edit" value="">
                                  <input type="hidden" name="address_id"   id="fld-aid"  value="">

                                  <!-- Form Header -->
                                  <div class="flex items-center justify-between pb-6 mb-8 border-b border-white/20">
                                      <h3 id="form-title" class="text-xl font-black tracking-tight flex items-center gap-3">
                                          <span class="w-1.5 h-6 bg-primary rounded-full"></span>
                                          Yeni Adres Ekle
                                      </h3>
                                      <button type="button" onclick="closeAddressForm()" class="text-[10px] font-black uppercase tracking-widest text-slate-400 hover:text-primary transition-colors flex items-center gap-1.5 bg-white/50 dark:bg-slate-800/50 px-4 py-2 rounded-xl">
                                          <span class="material-symbols-outlined text-sm notranslate" translate="no">close</span> İPTAL
                                      </button>
                                  </div>

                                  <div class="space-y-4">
                                      <!-- Ad / Soyad -->
                                      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                          <div class="space-y-1.5">
                                              <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 pl-2">Ad *</label>
                                              <input type="text" name="first_name" id="m-fn" required placeholder="Adınız" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-xl py-3 px-5 focus:ring-2 focus:ring-primary outline-none transition-all text-sm font-bold">
                                          </div>
                                          <div class="space-y-1.5">
                                              <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 pl-2">Soyad *</label>
                                              <input type="text" name="last_name" id="m-ln" required placeholder="Soyadınız" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-xl py-3 px-5 focus:ring-2 focus:ring-primary outline-none transition-all text-sm font-bold">
                                          </div>
                                      </div>

                                      <!-- Telefon -->
                                      <div class="space-y-1.5">
                                          <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 pl-2">Telefon *</label>
                                          <input type="tel" name="phone" id="m-phone" required placeholder="05XX XXX XX XX" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-xl py-3 px-5 focus:ring-2 focus:ring-primary outline-none transition-all text-sm font-bold">
                                      </div>

                                      <!-- İl / İlçe -->
                                      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div class="space-y-1.5 relative group/select">
                                            <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 pl-2">İl *</label>
                                            <div class="relative">
                                                <input type="text" name="city" id="city-input" value="" autocomplete="off" required placeholder="Seçiniz" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-xl py-3 px-5 pr-10 focus:ring-4 focus:ring-primary/10 focus:border-primary outline-none transition-all text-sm font-bold disabled:opacity-50 shadow-sm cursor-pointer">
                                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                                            </div>
                                            <div id="city-dropdown" class="absolute z-50 left-0 right-0 top-full mt-2 bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-100 dark:border-slate-800 max-h-48 overflow-y-auto hidden custom-scrollbar border-t-2 border-t-primary"></div>
                                        </div>

                                        <div class="space-y-1.5 relative group/select">
                                            <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 pl-2">İlçe *</label>
                                            <div class="relative">
                                                <input type="text" name="district" id="district-input" value="" autocomplete="off" required disabled placeholder="Seçiniz" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-xl py-3 px-5 pr-10 focus:ring-4 focus:ring-primary/10 focus:border-primary outline-none transition-all text-sm font-bold disabled:opacity-50 shadow-sm cursor-pointer">
                                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                                            </div>
                                            <div id="district-dropdown" class="absolute z-50 left-0 right-0 top-full mt-2 bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-100 dark:border-slate-800 max-h-48 overflow-y-auto hidden custom-scrollbar border-t-2 border-t-primary"></div>
                                        </div>
                                    </div>

                                    <div class="space-y-1.5 relative group/select">
                                        <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 pl-2">Mahalle *</label>
                                        <div class="relative">
                                            <input type="text" name="neighborhood" id="neighborhood-input" value="" autocomplete="off" required disabled placeholder="Seçiniz" class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-xl py-3 px-5 pr-10 focus:ring-4 focus:ring-primary/10 focus:border-primary outline-none transition-all text-sm font-bold disabled:opacity-50 shadow-sm cursor-pointer">
                                            <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                                        </div>
                                        <div id="neighborhood-dropdown" class="absolute z-50 left-0 right-0 top-full mt-2 bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-100 dark:border-slate-800 max-h-48 overflow-y-auto hidden custom-scrollbar border-t-2 border-t-primary"></div>
                                    </div>

                                      <!-- Adres Detayı -->
                                      <div class="space-y-1.5">
                                          <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 pl-2">Açık Adres *</label>
                                          <textarea name="address" id="m-addr" rows="3" required placeholder="Cadde, sokak, bina no, kat, daire..." class="w-full bg-slate-50 dark:bg-slate-950 border border-slate-100 dark:border-slate-800 rounded-2xl py-4 px-6 focus:ring-2 focus:ring-primary outline-none transition-all text-sm font-bold resize-none shadow-sm"></textarea>
                                      </div>

                                      <!-- Başlık -->
                                      <div>
                                          <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-2 mb-3 block">Adres Başlığı</label>
                                          <div class="flex gap-4">
                                              <?php foreach (['Ev', 'İş', 'Diğer'] as $idx => $lbl): ?>
                                              <label class="flex-1 cursor-pointer">
                                                  <input type="radio" name="label" value="<?= $lbl ?>" class="sr-only peer" <?= $lbl === 'Ev' ? 'checked' : '' ?> onchange="toggleCustomLabel(this)">
                                                  <div class="flex items-center justify-center py-4 rounded-2xl border-2 border-slate-100 font-black text-sm text-slate-400 peer-checked:border-primary peer-checked:text-primary peer-checked:bg-primary/5 transition-all shadow-sm peer-checked:shadow-primary/10 select-none">
                                                      <?= $lbl ?>
                                                  </div>
                                              </label>
                                              <?php endforeach; ?>
                                          </div>
                                          <!-- Custom Label Input -->
                                          <div id="custom-label-container" class="hidden mt-3 animate-fade-in">
                                              <input type="text" name="label_custom" id="custom-label-input" placeholder="Lütfen başlık giriniz (Örn: Yazlık, Annem vb.)" class="w-full px-5 py-4 bg-slate-50 rounded-2xl border border-transparent focus:border-primary/30 focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all font-bold text-sm outline-none">
                                          </div>
                                      </div>
                                  </div>

                                  <!-- Footer -->
                                  <div class="mt-8 pt-6 border-t border-slate-50 flex items-center justify-end gap-3">
                                      <button type="button" onclick="closeAddressForm()" class="px-8 py-4 bg-slate-50 text-slate-500 rounded-2xl font-black text-sm tracking-widest hover:bg-slate-100 transition-all uppercase">VAZGEÇ</button>
                                      <button type="submit" class="relative group px-10 py-4 bg-slate-900 text-white rounded-2xl font-black text-sm tracking-widest overflow-hidden transition-all hover:scale-[1.02] hover:shadow-xl hover:shadow-slate-900/20 active:scale-[0.98]">
                                          <div class="absolute inset-0 bg-gradient-to-r from-primary/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                                          <span class="relative flex items-center justify-center gap-2 uppercase">
                                              KAYDET
                                              <span class="material-symbols-outlined text-base notranslate" translate="no">save</span>
                                          </span>
                                      </button>
                                  </div>
                              </form>
                          </div>
                          <!-- END FORM VIEW -->

                      </div>

                      <?php
                      // Embed addresses as JSON for JS edit modal
                      $addr_json = json_encode($user_addresses, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
                      ?>
                      <script>
                      const ADDRESS_DATA = <?= $addr_json ?>;

                      function ensureAddressFormOnBody() {
                          const formView = document.getElementById('address-form-view');
                          if (!formView) return;
                          if (formView.parentElement !== document.body) {
                              document.body.appendChild(formView);
                          }
                      }
                      ensureAddressFormOnBody();

                      function openAddressModal() {
                          document.getElementById('form-title').textContent = 'Yeni Adres Ekle';
                          document.getElementById('address-form').reset();
                          document.getElementById('fld-add').value  = '1';
                          document.getElementById('fld-edit').value = '';
                          document.getElementById('fld-aid').value  = '';
                          
                          document.getElementById('district-input').disabled = true;
                          document.getElementById('neighborhood-input').disabled = true;
                          document.getElementById('custom-label-container').classList.add('hidden');
                          
                          showFormView();
                      }

                      function openEditModal(id) {
                          const a = ADDRESS_DATA.find(x => x.id == id);
                          if (!a) return;
                          document.getElementById('form-title').textContent = 'Adresi Düzenle';
                          document.getElementById('fld-add').value  = '';
                          document.getElementById('fld-edit').value = '1';
                          document.getElementById('fld-aid').value  = id;
                          document.getElementById('m-fn').value     = a.first_name;
                          document.getElementById('m-ln').value     = a.last_name;
                          document.getElementById('m-phone').value  = a.phone;
                          document.getElementById('city-input').value   = a.city;
                          document.getElementById('m-addr').value   = a.address;
                          
                          const mDist = document.getElementById('district-input');
                          mDist.disabled = false;
                          mDist.value = a.district;
                          
                          const mNeigh = document.getElementById('neighborhood-input');
                          mNeigh.disabled = false;
                          mNeigh.value = a.neighborhood;
                          
                          const radios = document.querySelectorAll('#address-form input[type=radio][name=label]');
                          const preset = ['Ev', 'İş'];
                          const customContainer = document.getElementById('custom-label-container');
                          const customInput = document.getElementById('custom-label-input');
                          
                          if (preset.includes(a.label)) {
                              radios.forEach(r => { r.checked = (r.value === a.label); });
                              customContainer.classList.add('hidden');
                          } else {
                              radios.forEach(r => { r.checked = (r.value === 'Diğer'); });
                              customContainer.classList.remove('hidden');
                              customInput.value = (a.label === 'Diğer') ? '' : a.label;
                          }
                          showFormView();
                      }

                      function toggleCustomLabel(radio) {
                          const container = document.getElementById('custom-label-container');
                          const input = document.getElementById('custom-label-input');
                          if (radio.value === 'Diğer') {
                              container.classList.remove('hidden');
                              input.focus();
                          } else {
                              container.classList.add('hidden');
                              input.value = '';
                          }
                      }

                      function showFormView() {
                          ensureAddressFormOnBody();
                          document.getElementById('address-list-view').classList.add('hidden');
                          const formView = document.getElementById('address-form-view');
                          formView.classList.remove('hidden');
                          formView.classList.add('flex');
                      }

                      function closeAddressForm(event) {
                          if (event && event.target !== document.getElementById('address-form-view') && event.type === 'click') return;
                          const formView = document.getElementById('address-form-view');
                          formView.classList.add('hidden');
                          formView.classList.remove('flex');
                          document.getElementById('address-list-view').classList.remove('hidden');
                      }

                      let modalLocData = {};
                      let modalLocationReady = false;

                      async function loadAccountLocationData() {
                          try {
                              const response = await fetch('includes/tr-loc-full.json?v=' + Date.now());
                              modalLocData = await response.json();
                              modalLocationReady = true;
                              document.getElementById('city-input').disabled = false;
                          } catch (error) {
                              console.error('Location data error:', error);
                          }
                      }

                      function setupAccountAutocomplete(input, dropdown, getItems, onSelect) {
                          if (!input || !dropdown) return;
                          let activeIdx = -1;

                          function render() {
                              const val = input.value.toLocaleLowerCase('tr-TR');
                              dropdown.innerHTML = '';
                              activeIdx = -1;
                              const items = getItems();
                              if (!items) return;

                              const filtered = items.filter(i => i.toLocaleLowerCase('tr-TR').includes(val)).slice(0, 50);
                              if (!filtered.length) { dropdown.classList.add('hidden'); return; }
                              
                              filtered.forEach((item) => {
                                  const div = document.createElement('div');
                                  div.className = 'px-6 py-3 cursor-pointer font-bold text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-50 transition-colors';
                                  div.textContent = item;
                                  div.addEventListener('mousedown', e => {
                                      e.preventDefault();
                                      input.value = item;
                                      dropdown.classList.add('hidden');
                                      if (onSelect) onSelect(item);
                                  });
                                  dropdown.appendChild(div);
                              });
                              dropdown.classList.remove('hidden');
                          }

                          input.addEventListener('focus', render);
                          input.addEventListener('input', render);
                          input.addEventListener('keydown', e => {
                              const divs = dropdown.querySelectorAll('div');
                              if (dropdown.classList.contains('hidden') || !divs.length) return;
                              if (e.key === 'ArrowDown') { e.preventDefault(); activeIdx = Math.min(activeIdx + 1, divs.length - 1); highlight(divs, activeIdx); }
                              else if (e.key === 'ArrowUp') { e.preventDefault(); activeIdx = Math.max(activeIdx - 1, 0); highlight(divs, activeIdx); }
                              else if (e.key === 'Enter') {
                                  e.preventDefault();
                                  if (activeIdx >= 0) {
                                      input.value = divs[activeIdx].textContent;
                                      dropdown.classList.add('hidden');
                                      if (onSelect) onSelect(input.value);
                                  }
                              }
                          });
                          document.addEventListener('click', e => { if (!input.contains(e.target)) dropdown.classList.add('hidden'); });
                      }

                      function highlight(divs, idx) {
                          divs.forEach((d, i) => d.classList.toggle('bg-slate-100', i === idx));
                      }

                      document.addEventListener('DOMContentLoaded', () => {
                          const mCity = document.getElementById('city-input');
                          const mDist = document.getElementById('district-input');
                          const mNeigh = document.getElementById('neighborhood-input');

                          if (mCity) {
                              setupAccountAutocomplete(mCity, document.getElementById('city-dropdown'), () => Object.keys(modalLocData), (city) => {
                                  mDist.disabled = false; mDist.value = ''; mNeigh.disabled = true; mNeigh.value = '';
                              });
                              setupAccountAutocomplete(mDist, document.getElementById('district-dropdown'), () => Object.keys(modalLocData[mCity.value] || {}), (dist) => {
                                  mNeigh.disabled = false; mNeigh.value = '';
                              });
                              setupAccountAutocomplete(mNeigh, document.getElementById('neighborhood-dropdown'), () => (modalLocData[mCity.value] || {})[mDist.value] || [], null);
                          }

                          loadAccountLocationData();
                      });
                      </script>

                      <?php break; ?>

                      <?php case 'password': ?>
                      <!-- VIEW: PASSWORD -->
                      <div class="animate-fade-in">
                          <h2 class="text-3xl md:text-4xl font-black tracking-tighter mb-4">Şifre Değiştir</h2>
                          <p class="text-slate-500 mb-10 font-medium italic">Hesap güvenliğiniz için şifrenizi belirli aralıklarla güncellemenizi öneririz.</p>
                          
                          <form method="POST" action="" class="max-w-md space-y-8">
                              <input type="hidden" name="change_password" value="1">
                              
                              <div class="space-y-6">
                                  <?php if (!empty($user['password'])): ?>
                                  <div class="space-y-1">
                                      <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4 mb-2 block">Mevcut Şifreniz</label>
                                      <div class="relative">
                                          <input type="password" name="current_password" id="current-pass" required class="w-full px-6 py-4 pr-14 bg-slate-50 rounded-2xl border border-transparent focus:border-primary/20 focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all font-bold text-sm outline-none">
                                          <button type="button" onclick="togglePassword('current-pass', this)" class="absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors">
                                              <span class="material-symbols-outlined text-xl notranslate" translate="no">visibility</span>
                                          </button>
                                      </div>
                                  </div>
                                  <?php else: ?>
                                  <div class="bg-amber-50 border border-amber-100 rounded-3xl p-6 mb-4">
                                      <div class="flex items-center gap-3 text-amber-700 mb-2">
                                          <span class="material-symbols-outlined notranslate" translate="no">info</span>
                                          <p class="text-xs font-black uppercase tracking-widest">Google Girişi Aktif</p>
                                      </div>
                                      <p class="text-xs font-medium text-amber-600 leading-relaxed">
                                          Hesabınız Google ile oluşturulduğu için mevcut bir şifreniz bulunmamaktadır. Aşağıdan yeni bir şifre belirleyerek klasik giriş yöntemini de aktif edebilirsiniz.
                                      </p>
                                  </div>
                                  <?php endif; ?>
                                  <div class="space-y-1">
                                      <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4 mb-2 block">Yeni Şifre</label>
                                      <div class="relative">
                                          <input type="password" name="new_password" id="new-pass" required class="w-full px-6 py-4 pr-14 bg-slate-50 rounded-2xl border border-transparent focus:border-primary/20 focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all font-bold text-sm outline-none">
                                          <button type="button" onclick="togglePassword('new-pass', this)" class="absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors">
                                              <span class="material-symbols-outlined text-xl notranslate" translate="no">visibility</span>
                                          </button>
                                      </div>
                                  </div>
                                  <div class="space-y-1">
                                      <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4 mb-2 block">Yeni Şifre (Tekrar)</label>
                                      <div class="relative">
                                          <input type="password" name="confirm_password" id="confirm-pass" required class="w-full px-6 py-4 pr-14 bg-slate-50 rounded-2xl border border-transparent focus:border-primary/20 focus:bg-white focus:ring-4 focus:ring-primary/5 transition-all font-bold text-sm outline-none">
                                          <button type="button" onclick="togglePassword('confirm-pass', this)" class="absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors">
                                              <span class="material-symbols-outlined text-xl notranslate" translate="no">visibility</span>
                                          </button>
                                      </div>
                                  </div>
                              </div>

                              <div class="pt-6 border-t border-slate-50">
                                  <button type="submit" class="px-10 py-5 bg-primary text-white rounded-2xl font-black text-sm tracking-widest hover:scale-105 transition-all shadow-xl shadow-primary/20 uppercase">Şifremi Güncelle</button>
                              </div>
                          </form>
                      </div>
                      <?php break; ?>

                      <?php break; ?>
 
                      <?php case 'delete_account': ?>
                      <!-- VIEW: DELETE ACCOUNT -->
                      <div class="animate-fade-in max-w-2xl">
                          <div class="flex items-center gap-4 mb-8">
                              <div class="w-16 h-16 bg-red-50 text-red-500 rounded-3xl flex items-center justify-center">
                                  <span class="material-symbols-outlined text-3xl notranslate" translate="no">person_remove</span>
                              </div>
                              <div>
                                  <h2 class="text-3xl font-black tracking-tighter">Hesabımı Sil</h2>
                                  <p class="text-slate-400 font-medium text-sm">Hesabınızı ve verilerinizi kalıcı olarak silin.</p>
                              </div>
                          </div>
 
                          <div class="bg-red-50 border border-red-100 rounded-[2.5rem] p-8 md:p-10 mb-10">
                              <div class="flex items-start gap-5">
                                  <div class="w-12 h-12 bg-red-100 text-red-600 rounded-2xl flex items-center justify-center shrink-0">
                                      <span class="material-symbols-outlined notranslate" translate="no">warning</span>
                                  </div>
                                  <div class="space-y-4">
                                      <h4 class="text-xl font-black text-red-900 leading-tight">Bu işlem geri alınamaz!</h4>
                                      <p class="text-sm font-medium text-red-700/80 leading-relaxed">
                                          Hesabınızı sildiğinizde aşağıdaki veriler <b>kalıcı olarak silinecek</b> ve bir daha geri getirilemeyecektir:
                                      </p>
                                      <ul class="space-y-2">
                                          <li class="flex items-center gap-3 text-xs font-black text-red-800/70">
                                              <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span> Profil Bilgileriniz
                                          </li>
                                          <li class="flex items-center gap-3 text-xs font-black text-red-800/70">
                                              <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span> Kayıtlı Adresleriniz
                                          </li>
                                          <li class="flex items-center gap-3 text-xs font-black text-red-800/70">
                                              <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span> Sipariş Geçmişiniz
                                          </li>
                                          <li class="flex items-center gap-3 text-xs font-black text-red-800/70">
                                              <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span> Teklif Talepleriniz ve Sepetiniz
                                          </li>
                                      </ul>
                                  </div>
                              </div>
                          </div>
 
                          <div class="p-8 bg-slate-50 rounded-[2.5rem] border border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-6">
                              <div class="text-center sm:text-left">
                                  <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-1">Onaylıyor musunuz?</p>
                                  <p class="text-sm font-bold text-slate-600 italic">Emin değilseniz desteğe ulaşabilirsiniz.</p>
                              </div>
                              <button type="button" onclick="confirmAccountClosure()" class="px-7 py-3.5 bg-red-600 text-white rounded-xl font-bold text-xs tracking-widest hover:bg-red-700 hover:scale-[1.02] active:scale-95 transition-all shadow-lg shadow-red-600/20 uppercase flex items-center gap-2">
                                  HESABIMI KALICI OLARAK SİL
                                  <span class="material-symbols-outlined text-sm notranslate" translate="no">delete_forever</span>
                              </button>
                          </div>
                      </div>
                      <?php break; ?>
 
                  <?php endswitch; ?>

              </div>
          </div>

      </div>
  </div>
  

  </main>
  <script>
  function openAccountDrawer() {
      const drawer = document.getElementById('account-drawer');
      const overlay = document.getElementById('account-drawer-overlay');
      const content = document.getElementById('account-drawer-content');
      if (!drawer || !overlay || !content) return;
      drawer.classList.remove('hidden');
      setTimeout(() => {
          overlay.classList.remove('opacity-0');
          content.classList.remove('-translate-x-full');
      }, 10);
      document.body.style.overflow = 'hidden';
  }

  function closeAccountDrawer() {
      const drawer = document.getElementById('account-drawer');
      const overlay = document.getElementById('account-drawer-overlay');
      const content = document.getElementById('account-drawer-content');
      if (!drawer || !overlay || !content) return;
      overlay.classList.add('opacity-0');
      content.classList.add('-translate-x-full');
      setTimeout(() => {
          drawer.classList.add('hidden');
      }, 300);
      document.body.style.overflow = '';
  }

  document.addEventListener('click', function(e) {
      if (e.target.closest('#account-drawer a')) {
          closeAccountDrawer();
      }
  });

  document.addEventListener('keydown', function(e) {
      if (e.key !== 'Escape') return;
      const drawer = document.getElementById('account-drawer');
      if (drawer && !drawer.classList.contains('hidden')) {
          closeAccountDrawer();
      }
  });

  function togglePassword(fieldId, btnEl) {
      const field = document.getElementById(fieldId);
      const icon = btnEl.querySelector('.material-symbols-outlined');
      if (field.type === 'password') {
          field.type = 'text';
          icon.textContent = 'visibility_off';
      } else {
          field.type = 'password';
          icon.textContent = 'visibility';
      }
  }

  function confirmAccountClosure() {
      if (confirm('Hesabınızı kapatmak istediğinizden emin misiniz? Bu işlem geri alınamaz ve tüm sipariş geçmişinize olan erişiminizi kaybedersiniz.')) {
          window.location.href = 'actions/account.php?action=close_account&csrf_token=<?= get_csrf_token() ?>';
      }
  }

  // --- GLOBAL ORDER DETAIL MODAL LOGIC ---
  const usdRateHesabim = <?= json_encode((float)$usd_rate) ?>;
  const PRODUCT_SLUG_MAP = <?= json_encode($product_slug_map, JSON_UNESCAPED_UNICODE) ?>;

  function ensureOrderModalOnBody() {
      const modal = document.getElementById('order-detail-modal');
      if (!modal) return;
      if (modal.parentElement !== document.body) {
          document.body.appendChild(modal);
      }
  }

  function formatTry(value) {
      return new Intl.NumberFormat('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);
  }

  function escapeHtml(str) {
      return String(str ?? '')
          .replaceAll('&', '&amp;')
          .replaceAll('<', '&lt;')
          .replaceAll('>', '&gt;')
          .replaceAll('"', '&quot;')
          .replaceAll("'", '&#39;');
  }

  function getStatusText(status) {
      const map = {
          beklemede: 'Sipariş Alındı',
          onaylandi: 'Onaylandı',
          kargolandi: 'Kargoda',
          tamamlandi: 'Tamamlandı'
      };
      return map[status] || status;
  }

  function openOrderDetailModal(order) {
      ensureOrderModalOnBody();
      const modal = document.getElementById('order-detail-modal');
      const content = document.getElementById('order-detail-modal-content');
      if (!modal || !content || !order) return;

      let products = [];
      if (Array.isArray(order.products)) {
          products = order.products;
      } else {
          try { products = JSON.parse(order.products || '[]'); } catch (e) { products = []; }
      }

      const isUsd = order.currency === 'USD';
      const totalAmount = parseFloat(order.total_amount || 0);
      const totalTl = isUsd ? (totalAmount * usdRateHesabim) : totalAmount;
      const orderDate = order.created_at ? new Date(order.created_at).toLocaleDateString('tr-TR') : '-';
      const statusText = getStatusText(order.status);

      // KDV Hesaplama (Genel döküm için)
      const subtotalExclVat = totalTl / 1.20;
      const totalVatAmount = totalTl - subtotalExclVat;

      const rows = products.map((p) => {
          const name = escapeHtml(p.name || p.title || 'Ürün');
          const qty = parseInt(p.quantity || 1, 10);
          const unitPrice = parseFloat(p.price || 0);
          const vatRate = parseFloat(p.vat_rate || 20);
          const img = escapeHtml(p.img || '');
          const pid = parseInt(p.product_id || 0, 10);
          const slug = PRODUCT_SLUG_MAP[pid] || '';
          const productUrl = slug ? `urun-${slug}` : '';
          
          // Çok yönlü para birimi kontrolü
          const pCurrency = (p.currency || p.original_currency || (order.currency && order.products && order.products.length === 0 ? order.currency : '') || '').toUpperCase();
          const isUsdItem = (pCurrency === 'USD');
          
          let priceDisplay = '';
          if (isUsdItem) {
              const tlEq = unitPrice * usdRateHesabim;
              priceDisplay = `
                  <div class="text-primary font-black">$ ${formatTry(unitPrice)}</div>
                  <div class="text-[10px] text-emerald-600 font-bold">₺ ${formatTry(tlEq)}</div>
              `;
          } else {
              priceDisplay = `<div class="text-primary font-black">₺ ${formatTry(unitPrice)}</div>`;
          }

          const hasPrinting = p.printing_type && p.printing_type !== 'none';
          const pText = escapeHtml(p.printing_text || '');
          const pLogo = p.printing_logo || '';

          const printingHtml = hasPrinting ? `
              <div class="mt-3 pt-3 border-t border-slate-100 space-y-3">
                  <div class="flex flex-wrap items-center gap-2">
                      <div class="flex items-center gap-1.5 px-2 py-1 bg-sky-50 text-sky-600 text-[9px] font-black rounded-lg border border-sky-100 uppercase tracking-tighter">
                          <span class="material-symbols-outlined text-[12px] notranslate" translate="no">print</span>
                           ${escapeHtml(p.printing_type)}
                      </div>
                      <div class="flex items-center gap-1.5 px-2 py-1 bg-emerald-50 text-emerald-600 text-[9px] font-black rounded-lg border border-emerald-100 uppercase tracking-tighter">
                          <span class="material-symbols-outlined text-[12px] notranslate" translate="no">aspect_ratio</span>
                           ${escapeHtml(p.printing_side)}
                      </div>
                      <div class="ml-auto flex items-center gap-1 text-[10px] font-black text-slate-400">
                          <span class="material-symbols-outlined text-[12px] notranslate" translate="no">payments</span>
                           ₺ ${formatTry(p.printing_price)}
                      </div>
                  </div>
                  ${pText ? `<p class="text-[10px] font-bold text-slate-500 italic px-2 py-1.5 bg-slate-100/50 rounded-lg border border-slate-200/50">"${pText}"</p>` : ''}
                  ${pLogo ? `<a href="${pLogo}" target="_blank" class="flex items-center gap-2 px-2 py-1.5 bg-sky-50 text-sky-600 text-[10px] font-black rounded-lg border border-sky-100 hover:bg-sky-100 transition-all"><span class="material-symbols-outlined text-sm">image</span> YÜKLENEN LOGO <span class="material-symbols-outlined text-xs ml-auto">open_in_new</span></a>` : ''}
              </div>
          ` : '';

          return `
              <div class="flex flex-col gap-1 p-3.5 rounded-2xl border border-slate-100 bg-slate-50/50 ${productUrl ? 'cursor-pointer hover:border-primary/30 hover:bg-white transition-all hover:shadow-sm' : ''}" ${productUrl ? `onclick="window.location.href='${productUrl}'"` : ''}>
                  <div class="flex items-center justify-between gap-4">
                      <div class="flex items-center gap-3 min-w-0">
                          ${img ? `<img src="${img}" class="w-12 h-12 rounded-xl object-cover border border-slate-200 bg-white" alt="${name}">` : ''}
                          <div class="min-w-0">
                              <p class="text-sm font-black text-slate-800 truncate leading-tight mb-0.5">${productUrl ? `<a href="${productUrl}" class="hover:text-primary" onclick="event.stopPropagation();">${name}</a>` : name}</p>
                              <div class="flex items-center gap-2">
                                  <p class="text-[10px] font-bold text-slate-400 bg-white px-2 py-0.5 rounded-full border border-slate-100">${qty} Adet</p>
                                  <p class="text-[9px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-100">%${vatRate} KDV</p>
                                  ${p.sku ? `<p class="text-[9px] font-bold text-slate-400">SKU: ${escapeHtml(p.sku)}</p>` : ''}
                              </div>
                          </div>
                      </div>
                      <div class="text-right shrink-0">
                          ${priceDisplay}
                      </div>
                  </div>
                  ${printingHtml}
              </div>
          `;
      }).join('');

      content.innerHTML = `
          <div class="space-y-5">
               <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                   <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-4 flex items-center gap-4 transition-all hover:bg-white hover:shadow-sm">
                       <div class="w-11 h-11 rounded-xl bg-white flex items-center justify-center text-slate-400 shrink-0 shadow-sm">
                           <span class="material-symbols-outlined text-xl notranslate" translate="no">tag</span>
                       </div>
                       <div class="min-w-0">
                           <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 leading-none mb-1.5">Sipariş No</p>
                           <p class="text-sm font-black text-slate-800 leading-none truncate">${escapeHtml(order.order_number || '-')}</p>
                       </div>
                   </div>
                   <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-4 flex items-center gap-4 transition-all hover:bg-white hover:shadow-sm">
                       <div class="w-11 h-11 rounded-xl bg-white flex items-center justify-center text-slate-400 shrink-0 shadow-sm">
                           <span class="material-symbols-outlined text-xl notranslate" translate="no">event_note</span>
                       </div>
                       <div class="min-w-0">
                           <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 leading-none mb-1.5">Durum / Tarih</p>
                           <p class="text-sm font-black text-slate-800 leading-none truncate">${escapeHtml(statusText)} • ${escapeHtml(orderDate)}</p>
                       </div>
                   </div>
               </div>

               <div class="rounded-3xl border border-primary/10 bg-primary/[0.03] p-5 md:p-6 space-y-4">
                   <div class="flex items-center justify-between">
                       <div class="space-y-1">
                           <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Net Ödenen Tutar</p>
                           <p class="text-2xl font-black text-primary leading-none">₺ ${formatTry(totalTl)}</p>
                       </div>
                       <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center shadow-lg shadow-primary/20 shrink-0">
                           <span class="material-symbols-outlined notranslate" translate="no">wallet</span>
                       </div>
                   </div>
                   
                   <div class="pt-4 border-t border-primary/10 grid grid-cols-2 gap-4">
                       <div>
                           <p class="text-[9px] font-black uppercase text-slate-400 tracking-widest mb-1">KDV Hariç</p>
                           <p class="text-xs font-black text-slate-600">₺ ${formatTry(subtotalExclVat)}</p>
                       </div>
                       <div>
                           <p class="text-[9px] font-black uppercase text-slate-400 tracking-widest mb-1">KDV (%20)</p>
                           <p class="text-xs font-black text-slate-600">₺ ${formatTry(totalVatAmount)}</p>
                       </div>
                   </div>

                    ${isUsd ? `
                    <div class="pt-4 border-t border-primary/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Orijinal:</span>
                            <span class="text-sm font-black text-slate-700">$ ${formatTry(totalAmount)}</span>
                        </div>
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-white dark:bg-slate-900 rounded-xl border border-slate-100 dark:border-slate-800 shadow-sm self-start sm:self-auto">
                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest leading-none">Kur:</span>
                            <span class="text-[10px] font-black text-primary leading-none">1 USD = ₺ ${formatTry(usdRateHesabim)}</span>
                        </div>
                    </div>
                    ` : ''}
                </div>
              <div>
                  <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-3">Sipariş Ürünleri</p>
                  <div class="space-y-2">${rows || '<p class="text-sm text-slate-400 font-bold">Ürün bilgisi bulunamadı.</p>'}</div>
              </div>
              ${order.address ? `<div class="rounded-2xl border border-slate-100 bg-slate-50 p-4"><p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-1">Teslimat Adresi</p><p class="text-sm font-bold text-slate-700">${escapeHtml(order.address)}</p></div>` : ''}
              ${order.note ? `<div class="rounded-2xl border border-amber-200 bg-amber-50 p-4"><p class="text-[10px] font-black uppercase tracking-widest text-amber-700 mb-1">Sipariş Notu</p><p class="text-sm font-bold text-amber-900">${escapeHtml(order.note)}</p></div>` : ''}
          </div>
      `;

      modal.classList.remove('hidden');
      modal.classList.add('flex');
  }

  function closeOrderDetailModal(event) {
      const modal = document.getElementById('order-detail-modal');
      if (!modal) return;
      if (modal.classList.contains('hidden')) return;
      if (event && event.target !== modal) return;
      modal.classList.add('hidden');
      modal.classList.remove('flex');
  }
  
  // --- END GLOBAL LOGIC ---

  </script>

  <!-- GLOBAL MODAL SKELETON -->
  <div id="order-detail-modal" class="hidden fixed inset-0 z-[9999] bg-slate-900/50 backdrop-blur-sm p-4 md:p-6 items-center justify-center" onclick="closeOrderDetailModal(event)">
      <div class="bg-white w-full max-w-3xl rounded-[2rem] shadow-2xl border border-slate-100 overflow-hidden max-h-[90vh] flex flex-col">
          <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
              <h3 class="text-xl font-black tracking-tight">Sipariş Detayı</h3>
              <button type="button" class="w-10 h-10 rounded-xl hover:bg-slate-50 text-slate-400 hover:text-slate-700 transition-colors flex items-center justify-center" onclick="closeOrderDetailModal()">
                  <span class="material-symbols-outlined notranslate" translate="no">close</span>
              </button>
          </div>
          <div id="order-detail-modal-content" class="p-6 overflow-y-auto"></div>
      </div>
  </div>

  <?php require_once 'includes/footer.php'; ?>
  <?php require_once 'includes/footer_scripts.php'; ?>
</body>
</html>
