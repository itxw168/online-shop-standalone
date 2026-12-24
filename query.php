<?php

date_default_timezone_set('Asia/Shanghai');

define('IN_CRYPT', true);
define('IN_SHOP', true);
require_once __DIR__ . '/inc/crypt.php';
require_once __DIR__ . '/inc/shop_store.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$cfg     = shop_config();
$dbReady = shop_db_available();
$queryOn = !empty($cfg['query']['enable']);
$brandFav = trim((string)($cfg['branding']['favicon_url'] ?? ''));
if ($brandFav === '') $brandFav = './assets/favicon.png';

function shop_q_ip() {
    return shop_client_ip();
}

function shop_q_rl_dir() {
    static $dir = null;
    if ($dir !== null) return $dir;
    $cands = [
        __DIR__ . '/data',
        __DIR__ . '/tmp',
        rtrim(sys_get_temp_dir(), '/\\') . '/shop_rl_' . substr(md5(__DIR__), 0, 8),
    ];
    foreach ($cands as $d) {
        if ($d === '') continue;
        if (!is_dir($d)) @mkdir($d, 0755, true);
        if (is_dir($d) && is_writable($d)) { $dir = $d; return $dir; }
    }
    $dir = '';
    return $dir;
}
function shop_q_ratelimit($max = 10, $window = 600) {
    $dir = shop_q_rl_dir();
    if ($dir === '') return true;
    $file = $dir . '/shop_rl_' . md5('querypage|' . shop_q_ip());
    $now  = time();
    $fp = @fopen($file, 'c+');
    if (!$fp) return true;
    $ok = true;
    if (flock($fp, LOCK_EX)) {
        $d = json_decode((string)stream_get_contents($fp), true);
        if (!is_array($d) || !isset($d['c'], $d['t']) || ($now - (int)$d['t']) > $window) {
            $d = ['c' => 1, 't' => $now, 'w' => $window, 'max' => $max];
        } else {
            $d['c'] = (int)$d['c'] + 1;
            if ($d['c'] > $max) $ok = false;
        }
        $d['ip'] = shop_q_ip();
        $d['b']  = 'querypage';
        ftruncate($fp, 0); rewind($fp); fwrite($fp, json_encode($d)); fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);

    if (random_int(1, 20) === 1) shop_rl_purge();
    return $ok;
}

// 查询凭证只通过 POST 提交，避免手机号/微信号和订单号进入 URL、历史记录和访问日志。
$orderNo  = isset($_POST['order_no']) ? trim((string)$_POST['order_no']) : '';
$contact  = isset($_POST['contact'])  ? trim((string)$_POST['contact'])  : '';
$queried  = false;
$result   = null;
$errMsg   = '';

if ($orderNo !== '' || $contact !== '') {
    if (!$queryOn) {
        $errMsg = '订单查询功能暂未开放，请联系管理员。';
    } elseif (!$dbReady) {
        $errMsg = shop_db_unavailable_hint();
    } elseif ($orderNo === '') {
        $errMsg = '请输入订单号。订单号可在下单成功页找到，也会自动保存在当前设备的查询记录中。';
    } elseif ($contact === '') {
        $errMsg = '请输入下单时填写的手机号或微信号。';
    } elseif (!shop_q_ratelimit(8, 600)) {
        $errMsg = '查询过于频繁，请 10 分钟后再试。';
    } else {
        $queried = true;
        $found = shop_order_get($orderNo);
        if (!$found) {
            $errMsg = '未查询到该订单，请核对订单号是否正确。订单号形如 ORD20260930194043BMXY。';
        } elseif (!shop_order_check_owner($found, $contact)) {
            $errMsg = '订单号与您填写的联系方式不匹配，请核对后重试。';
        } else {
            $result = $found;
        }
    }
}

$payCfg = $cfg['pay'];

$qFootName  = $payCfg['payee_name'] !== '' ? (string)$payCfg['payee_name'] : '在线商城';
$qLink2Text = (string)($cfg['footer_link2_text'] ?? '联系我们');
$qLink2Url  = trim((string)($cfg['footer_link2_url'] ?? '')) !== '' ? (string)$cfg['footer_link2_url'] : './contact.php';
$qLegalLinks = shop_legal_footer_items($cfg, 'front');
$canPay = $result && in_array($result['status'], ['pending_payment', 'payment_failed', 'expired'], true);

$payUrl = trim((string)$payCfg['contact_admin_url']);
if ($payUrl !== '' && !preg_match('#^(https?:)?//#i', $payUrl) && strpos($payUrl, '/') !== 0) {
    $payUrl = './' . ltrim($payUrl, './');
}

$statusColors = [
    'pending_payment' => ['#475569', '#f1f5f9'],
    'awaiting_verify' => ['#0e7490', '#cffafe'],
    'paid'            => ['#047857', '#d1fae5'],
    'payment_failed'  => ['#b91c1c', '#fee2e2'],
    'processing'      => ['#7e22ce', '#f3e8ff'],
    'completed'       => ['#065f46', '#a7f3d0'],
    'cancelled'       => ['#6b7280', '#e5e7eb'],
    'refunding'       => ['#c2410c', '#ffedd5'],
    'refunded'        => ['#9a3412', '#fed7aa'],
];
$sc = $statusColors[$result['status'] ?? ''] ?? ['#475569', '#f1f5f9'];
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?php echo htmlspecialchars($cfg['query']['page_title']); ?> | 在线商城</title>
<link rel="icon" href="<?php echo htmlspecialchars($brandFav, ENT_QUOTES, 'UTF-8'); ?>" type="image/png">
<script>(function(){try{var t=localStorage.getItem('shopTheme');if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}})();</script>
<style>
:root{
  --bg:#f0f6fb; --bg2:#e6f2f8; --card:#ffffff; --text:#1e293b; --muted:#64748b;
  --line:#e2e8f0; --brand:#3b82f6; --brand2:#14b8a6; --soft:#f8fafc;
  --shadow:0 4px 20px rgba(30,58,138,.07);
}
html[data-theme="dark"]{
  --bg:#0b1220; --bg2:#0f172a; --card:#111c31; --text:#e5edf7; --muted:#93a4bd;
  --line:#1e2b45; --brand:#3b82f6; --brand2:#14b8a6; --soft:#0e1a2e;
  --shadow:0 4px 20px rgba(0,0,0,.35);
}
*{margin:0;padding:0;box-sizing:border-box;}
body{
  font-family:"Microsoft YaHei","PingFang SC",-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
  background:linear-gradient(135deg,var(--bg) 0%,var(--bg2) 100%);
  color:var(--text);min-height:100vh;padding-bottom:60px;-webkit-font-smoothing:antialiased;
}
a{color:inherit;text-decoration:none;}
.topbar{position:sticky;top:0;z-index:50;background:var(--card);border-bottom:1px solid var(--line);}
.topbar-inner{max-width:900px;margin:0 auto;padding:12px 20px;display:flex;align-items:center;gap:14px;}
.brand{display:flex;align-items:center;gap:9px;font-weight:700;font-size:17px;}
.brand .dot{width:26px;height:26px;border-radius:8px;background:linear-gradient(135deg,var(--brand),var(--brand2));display:flex;align-items:center;justify-content:center;font-size:14px;}
.topbar-right{margin-left:auto;display:flex;align-items:center;gap:8px;}
.tb-link{padding:7px 14px;border-radius:9px;font-size:13.5px;color:var(--muted);border:1px solid var(--line);transition:.2s;white-space:nowrap;}
.tb-link:hover{color:var(--brand);border-color:var(--brand);background:var(--soft);}
.icon-btn{width:36px;height:36px;border-radius:9px;border:1px solid var(--line);background:transparent;color:var(--muted);cursor:pointer;font-size:15px;display:flex;align-items:center;justify-content:center;transition:.2s;}
.icon-btn:hover{color:var(--brand);border-color:var(--brand);}
.wrap{max-width:900px;margin:0 auto;padding:0 20px;}
.hero{text-align:center;padding:36px 10px 24px;}
.hero h1{font-size:27px;font-weight:700;margin-bottom:10px;}
.hero p{color:var(--muted);font-size:14px;line-height:1.7;}
.panel{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:24px;box-shadow:var(--shadow);margin-bottom:20px;}
.panel h2{font-size:16px;font-weight:700;margin-bottom:16px;display:flex;align-items:center;gap:8px;}
.fg{margin-bottom:15px;}
.fg label{display:block;font-size:13.5px;font-weight:600;margin-bottom:7px;}
.fg label .lo-hint{display:none;margin-top:7px;font-size:12.5px;color:var(--muted);}
.lo-hint b{color:var(--brand);font-family:Consolas,Monaco,monospace;}
.lo-fill{margin-left:8px;padding:3px 11px;border-radius:20px;border:1px solid var(--brand);background:none;color:var(--brand);font:inherit;font-size:12px;font-weight:600;cursor:pointer;}
.lo-fill:hover{background:var(--brand);color:#fff;}
.saved-note{margin-top:8px;font-size:12.5px;line-height:1.65;color:var(--muted);}
.saved-orders{margin-top:7px;}
/* 与首页预约、管理后台一致的自绘浮层下拉。 */
.book-select{position:relative;width:100%;font-family:inherit;}
.book-select__control{
  box-sizing:border-box;display:inline-flex;width:100%;height:41px;padding:0 12px;
  font-family:inherit;font-size:14px;line-height:1;color:var(--text);
  background:var(--card);border:1px solid var(--line);border-radius:6px;outline:none;
  align-items:center;justify-content:space-between;gap:8px;text-align:left;cursor:pointer;
  transition:border-color .2s,box-shadow .2s;
}
.book-select__control:hover{border-color:var(--brand);}
.book-select.is-open .book-select__control,
.book-select__control:focus-visible{border-color:var(--brand);box-shadow:0 0 0 3px rgba(59,130,246,.16);}
.book-select__value{
  display:block;flex:1;min-width:0;height:100%;line-height:39px;
  overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
}
.book-select__value.is-placeholder{color:var(--muted);}
.book-select__arrow{
  display:block;width:14px;height:14px;flex-shrink:0;color:var(--muted);
  transition:transform .2s;
}
.book-select.is-open .book-select__arrow{transform:rotate(180deg);}
.book-select__menu{
  position:fixed;z-index:3000;box-sizing:border-box;width:max-content;
  max-width:min(20rem,calc(100vw - 16px));padding:6px;overflow-y:auto;
  background:var(--card);border:1px solid var(--line);border-radius:8px;
  box-shadow:0 10px 25px rgba(15,23,42,.16);
}
.book-select__menu[hidden]{display:none;}
.book-select__option{
  box-sizing:border-box;display:flex;width:100%;height:32px;padding:0 10px;
  font-family:inherit;font-size:13px;line-height:1;color:var(--text);white-space:nowrap;
  cursor:pointer;background:transparent;border:0;border-radius:6px;
  align-items:center;gap:8px;text-align:left;transition:background .15s;
}
.book-select__option:hover,.book-select__option:focus-visible{background:rgba(100,116,139,.12);outline:none;}
.book-select__option.is-selected{font-weight:500;color:var(--brand);background:rgba(59,130,246,.12);}
.book-select__option-text{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.book-select__check{display:none;flex-shrink:0;font-weight:700;}
.book-select__option.is-selected .book-select__check{display:block;}
.pm-label{font-size:12.5px;color:var(--muted);text-align:center;margin:0 0 8px;}
.pay-methods{display:flex;gap:7px;justify-content:center;flex-wrap:wrap;margin:0 0 13px;}
.pm-btn{
  font:inherit;font-size:12.5px;font-weight:600;cursor:pointer;white-space:nowrap;
  display:inline-flex;align-items:center;gap:4px;line-height:1.5;
  padding:6px 15px;border-radius:20px;transition:.15s;
  border:1px solid var(--line);background:var(--soft);color:var(--muted);
}
.pm-btn:hover{border-color:var(--brand);color:var(--brand);}
.pm-btn.on{background:var(--brand);border-color:var(--brand);color:#fff;}
.hint{font-weight:400;color:var(--muted);font-size:12px;}
.fg input{width:100%;padding:12px 14px;border-radius:10px;border:1px solid var(--line);background:var(--soft);color:var(--text);font-size:14.5px;outline:none;transition:.2s;font-family:inherit;}
.fg input:focus{border-color:var(--brand);background:var(--card);box-shadow:0 0 0 3px rgba(59,130,246,.13);}
.btn{padding:12px 18px;border-radius:11px;border:none;font-size:14.5px;font-weight:600;cursor:pointer;font-family:inherit;transition:.2s;display:flex;align-items:center;justify-content:center;gap:7px;}
.btn:disabled{opacity:.55;cursor:not-allowed;}
.btn-primary{width:100%;background:linear-gradient(135deg,var(--brand),var(--brand2));color:#fff;box-shadow:0 6px 18px rgba(59,130,246,.3);}
.btn-primary:hover:not(:disabled){filter:brightness(1.08);}
.btn-ghost{background:var(--soft);color:var(--text);border:1px solid var(--line);}
.btn-ghost:hover{border-color:var(--brand);color:var(--brand);}
.btn-success{background:linear-gradient(135deg,#10b981,#059669);color:#fff;box-shadow:0 6px 18px rgba(16,185,129,.3);}
.btn-success:hover:not(:disabled){filter:brightness(1.07);}
.alert{border-radius:11px;padding:13px 16px;font-size:13.5px;line-height:1.7;margin-bottom:18px;display:flex;gap:9px;align-items:flex-start;}
.alert.err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;}
.alert.info{background:rgba(59,130,246,.08);border:1px solid rgba(59,130,246,.22);color:var(--text);}
html[data-theme="dark"] .alert.err{background:#3b1215;border-color:#7f1d1d;color:#fca5a5;}
.status-pill{display:inline-block;padding:5px 15px;border-radius:20px;font-size:14px;font-weight:700;}
.steps{display:flex;gap:6px;margin:18px 0 6px;flex-wrap:wrap;}
.step{flex:1;min-width:92px;text-align:center;font-size:11.5px;color:var(--muted);position:relative;}
.step .dot2{width:24px;height:24px;border-radius:50%;margin:0 auto 6px;display:flex;align-items:center;justify-content:center;font-size:12px;background:var(--soft);border:1.5px solid var(--line);color:var(--muted);font-weight:700;}
.step.done .dot2{background:linear-gradient(135deg,var(--brand),var(--brand2));border-color:transparent;color:#fff;}
.step.done{color:var(--text);font-weight:600;}
.info-row{display:flex;justify-content:space-between;gap:14px;font-size:14px;padding:9px 0;border-bottom:1px dashed var(--line);}
.info-row:last-child{border-bottom:none;}
.info-row .k{color:var(--muted);flex-shrink:0;}
.info-row .v{font-weight:600;text-align:right;word-break:break-all;}
.qr-zone{text-align:center;padding:6px 0 14px;}
.qr-zone img{width:210px;height:210px;object-fit:contain;border-radius:12px;background:#fff;padding:9px;border:1px solid var(--line);}
.qr-zone .qr-missing{width:210px;height:210px;margin:0 auto;border-radius:12px;border:2px dashed var(--line);display:flex;align-items:center;justify-content:center;color:var(--muted);font-size:13px;text-align:center;padding:16px;line-height:1.7;}
.qr-tip{font-size:12.5px;color:var(--muted);margin-top:9px;}
.code-zone{border:1.5px dashed rgba(59,130,246,.45);border-radius:13px;padding:14px 16px;margin-bottom:16px;background:rgba(59,130,246,.05);}
.code-zone .cz-title{font-size:12.5px;color:var(--muted);line-height:1.6;margin-bottom:10px;}
.code-zone .cz-main{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;}
.code-big{font-size:40px;font-weight:800;letter-spacing:10px;color:var(--brand);font-family:"SF Mono",Consolas,Monaco,monospace;padding-left:10px;word-break:break-all;}
.cz-btns{display:flex;flex-direction:column;gap:7px;flex-shrink:0;}
.mini-btn{padding:7px 13px;border-radius:9px;border:1px solid var(--line);background:var(--card);color:var(--muted);font-size:12.5px;cursor:pointer;font-family:inherit;transition:.2s;white-space:nowrap;}
.mini-btn:hover{border-color:var(--brand);color:var(--brand);}
.footer{text-align:center;color:var(--muted);font-size:13px;padding:22px 20px;line-height:1.9;}

.toast-wrap{
  position:fixed;top:72px;right:16px;z-index:400;display:flex;flex-direction:column;gap:9px;
  align-items:flex-end;pointer-events:none;max-width:min(420px,calc(100vw - 32px));
}
.toast{padding:13px 22px;border-radius:12px;font-size:14.5px;font-weight:700;color:#fff;box-shadow:0 12px 34px rgba(0,0,0,.26);animation:tin .3s ease-out;line-height:1.6;white-space:pre-wrap;overflow-wrap:anywhere;max-width:calc(100vw - 32px);}

.cfm-mask{position:fixed;inset:0;background:rgba(15,23,42,.6);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);z-index:300;display:none;align-items:center;justify-content:center;padding:18px;}
.cfm-mask.show{display:flex;}
.cfm{background:var(--card);border:1px solid var(--line);border-radius:16px;width:100%;max-width:400px;box-shadow:0 28px 70px rgba(0,0,0,.35);animation:pop .2s ease-out;overflow:hidden;}
.cfm-hd{padding:15px 20px;border-bottom:1px solid var(--line);font-size:16px;font-weight:700;color:var(--text);}
.cfm-bd{padding:18px 20px;font-size:14px;line-height:1.8;text-align:center;color:var(--text);}
.cfm-ft{padding:12px 20px;border-top:1px solid var(--line);display:flex;gap:10px;}
.cfm .fg{margin:14px 0 0;}
.cfm .fg input{width:100%;padding:10px 13px;border-radius:9px;border:1px solid var(--line);background:var(--soft);color:var(--text);font-size:14px;outline:none;font-family:inherit;}
.cfm .fg input:focus{border-color:var(--brand);background:var(--card);}
.cfm .fg.invalid input{border-color:#ef4444;}
.cfm .fg .err{display:none;color:#ef4444;font-size:12.5px;margin-top:5px;}
.cfm .fg.invalid .err{display:block;}
@keyframes pop{from{opacity:0;transform:translateY(-12px) scale(.97);}to{opacity:1;transform:none;}}
.toast.ok{background:linear-gradient(135deg,#10b981,#059669);}
.toast.err{background:linear-gradient(135deg,#ef4444,#dc2626);}
.toast.info{background:linear-gradient(135deg,#3b82f6,#2563eb);}
@keyframes tin{from{opacity:0;transform:translateX(12px);}to{opacity:1;transform:none;}}
@media(max-width:640px){
  .hero h1{font-size:22px;} .panel{padding:18px;}
  .code-big{font-size:32px;letter-spacing:7px;}
  .brand span.bt{display:none;}

  .toast-wrap{top:76px;left:10px;right:10px;max-width:none;align-items:stretch;}
  .toast{text-align:center;padding:12px 16px;}
}

.qr-zoomable{cursor:zoom-in;transition:transform .2s,box-shadow .2s;}
.qr-zoomable:hover{transform:scale(1.04);box-shadow:0 10px 26px rgba(0,0,0,.18);}
.qr-zoom{
  position:fixed;inset:0;z-index:350;display:none;flex-direction:column;align-items:center;justify-content:center;
  gap:14px;padding:20px;background:rgba(8,14,26,.9);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);
}
.qr-zoom.show{display:flex;}
.qr-zoom img{
  width:min(76vw,56vh);height:min(76vw,56vh);max-width:520px;max-height:520px;object-fit:contain;
  background:#fff;border-radius:16px;padding:12px;box-shadow:0 24px 70px rgba(0,0,0,.5);
}
.qr-zoom .qz-close{
  position:absolute;top:16px;right:16px;width:42px;height:42px;border-radius:50%;border:none;
  background:rgba(255,255,255,.16);color:#fff;font-size:24px;line-height:1;cursor:pointer;transition:.2s;
}
.qr-zoom .qz-close:hover{background:rgba(255,255,255,.3);}
.qr-zoom .qz-info{color:#fff;text-align:center;font-size:14px;line-height:1.8;}
.qr-zoom .qz-info b{color:#7dd3fc;font-size:18px;}
.qr-zoom .qz-code{
  display:block;width:fit-content;margin:10px auto 0;padding:6px 26px;
  border-radius:10px;background:rgba(255,255,255,.14);
  font-family:Consolas,Monaco,monospace;font-size:30px;font-weight:800;letter-spacing:8px;color:#fff;
}
.qr-zoom .qz-hint{max-width:430px;color:rgba(255,255,255,.62);font-size:12.5px;line-height:1.7;text-align:center;}
@media (max-width:640px){
  .qr-zoom img{width:min(88vw,54vh);height:min(88vw,54vh);}
  .qr-zoom .qz-code{font-size:24px;letter-spacing:6px;padding:5px 20px;}
}

.ord-card{
  display:block;border:1px solid var(--line);border-radius:12px;padding:13px 15px;margin-bottom:10px;
  background:var(--card);text-decoration:none;color:inherit;transition:.2s;
}
.ord-card:hover{border-color:var(--brand);box-shadow:0 6px 18px rgba(59,130,246,.13);transform:translateY(-1px);}
.ord-row1{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:7px;}
.ord-no{font-family:Consolas,Monaco,monospace;font-size:13px;font-weight:700;word-break:break-all;}
.ord-row2{display:flex;align-items:baseline;justify-content:space-between;gap:10px;margin-bottom:7px;}
.ord-items{font-size:13.5px;color:var(--muted);word-break:break-all;}
.ord-amt{font-size:16px;font-weight:800;color:var(--brand);white-space:nowrap;}
.ord-row3{display:flex;flex-wrap:wrap;gap:6px 14px;font-size:12px;color:var(--muted);align-items:center;}
.ord-go{margin-left:auto;color:var(--brand);font-weight:600;white-space:nowrap;}

/* 富文本文案：只接收服务端清洗后的语义标签，这里统一排版。 */
.hero-tip{color:var(--muted);font-size:14px;line-height:1.7;}
.shop-rich{overflow-wrap:anywhere;}
.shop-rich > :first-child{margin-top:0;}
.shop-rich > :last-child{margin-bottom:0;}
.shop-rich p{margin:0 0 .45em;color:inherit;font-size:inherit;line-height:inherit;max-width:none;text-align:inherit;}
.shop-rich p:last-child{margin-bottom:0;}
.shop-rich h1,.shop-rich h2,.shop-rich h3,.shop-rich h4,.shop-rich h5,.shop-rich h6{margin:.4em 0;font-size:1.08em;font-weight:700;line-height:1.45;letter-spacing:normal;color:inherit;text-align:inherit;}
.shop-rich ul,.shop-rich ol{margin:.4em 0;padding-left:1.35em;text-align:left;}
.shop-rich ul{list-style:disc;}
.shop-rich ol{list-style:decimal;}
.shop-rich li{margin:.15em 0;}
.shop-rich blockquote{margin:.45em 0;padding:.15em 0 .15em .75em;border-left:3px solid var(--line,var(--border,#e5e9f2));}
.shop-rich a{color:var(--brand,var(--primary,#2563eb));text-decoration:underline;}
.shop-rich hr{margin:.8em 0;border:0;border-top:1px solid var(--line,var(--border,#e5e9f2));}
.shop-rich code{padding:.1em .3em;border-radius:4px;background:rgba(127,127,127,.1);font-family:Consolas,Monaco,monospace;font-size:.92em;}
.shop-rich pre{margin:.5em 0;padding:.65em .8em;overflow:auto;border-radius:8px;background:rgba(127,127,127,.08);font-family:Consolas,Monaco,monospace;font-size:.92em;line-height:1.6;white-space:pre-wrap;text-align:left;}
.shop-rich pre code{padding:0;background:transparent;font-size:inherit;}
.shop-rich table{width:100%;margin:.5em 0;border-collapse:collapse;table-layout:auto;font-size:.96em;}
.shop-rich th,.shop-rich td{padding:.35em .5em;border:1px solid var(--line,var(--border,#e5e9f2));text-align:left;vertical-align:top;}
.shop-rich th{font-weight:700;background:rgba(127,127,127,.06);}
.shop-rich img{max-width:100%;height:auto;border-radius:8px;vertical-align:middle;}
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-inner">
    <a href="./" class="brand"><span class="dot">🔍</span><span class="bt">订单查询</span></a>
    <div class="topbar-right">
      <a href="./" class="tb-link">🛒 去下单</a>
      <button class="icon-btn" id="themeBtn" title="切换明暗主题" onclick="toggleTheme()">🌙</button>
    </div>
  </div>
</div>

<div class="wrap">
  <div class="hero">
    <h1><?php echo htmlspecialchars($cfg['query']['page_title']); ?></h1>
    <div class="hero-tip shop-rich"><?php echo shop_rich_sanitize($cfg['query']['page_tip']); ?></div>
  </div>

  <div class="panel">
    <h2>📄 查询订单</h2>
    <form method="post" action="./query.php" id="queryForm" autocomplete="off">
      <div class="fg">
        <label>订单号 <span class="hint">（必填；本机会自动保存最近下单的订单号）</span></label>
        <input type="text" name="order_no" id="orderNoInput" value="<?php echo htmlspecialchars($orderNo); ?>"
               placeholder="例如 ORD20260930194043BMXY" maxlength="40" required>
        <div id="savedOrderNote" class="saved-note" style="display:none;"></div>
        <div id="savedOrderPicker" class="saved-orders" style="display:none;">
          <div class="book-select" id="savedOrderSelectRoot">
            <button type="button" class="book-select__control" id="savedOrderSelectBtn" role="combobox" aria-haspopup="listbox" aria-expanded="false" aria-controls="savedOrderSelectMenu">
              <span class="book-select__value is-placeholder" id="savedOrderSelectLabel">选择本机订单号…</span>
              <svg class="book-select__arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div class="book-select__menu" id="savedOrderSelectMenu" role="listbox" aria-label="选择本机保存的订单号" hidden></div>
          </div>
        </div>
      </div>
      <div class="fg">
        <label>手机号 或 微信号 <span class="hint">（必填，写下单时留的那个）</span></label>
        <input type="text" name="contact" id="contactInput" value="<?php echo htmlspecialchars($contact); ?>"
               placeholder="例如 13800001234 或 微信号" maxlength="64" required>
      </div>
      <button type="submit" class="btn btn-primary">🔍 查询订单</button>
    </form>
  </div>

  <?php if ($errMsg !== ''): ?>
    <div class="alert err">⚠️ <div><?php echo htmlspecialchars($errMsg); ?></div></div>
  <?php endif; ?>

  <?php if ($result): ?>
    <?php
      $st = $result['status'];

      $order = ['pending_payment', 'awaiting_verify', 'paid', 'processing', 'completed'];
      $labels = ['已下单', '已标记付款', '付款已核实', '处理中', '已完成'];
      $idx = array_search($st, $order, true);
      if ($idx === false) $idx = ($st === 'payment_failed') ? 1 : 0;
    ?>
    <div class="panel">
      <h2>🧾 订单详情</h2>

      <div style="text-align:center;padding:6px 0 4px;">
        <span class="status-pill" style="color:<?php echo $sc[0]; ?>;background:<?php echo $sc[1]; ?>;">
          <?php echo htmlspecialchars($result['status_label']); ?>
        </span>
      </div>

      <div class="steps">
        <?php foreach ($labels as $i => $lb): ?>
          <div class="step <?php echo $i <= $idx ? 'done' : ''; ?>">
            <div class="dot2"><?php echo $i <= $idx ? '✓' : ($i + 1); ?></div>
            <div><?php echo htmlspecialchars($lb); ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <div style="margin-top:18px;">
        <div class="info-row"><span class="k">订单号</span><span class="v" id="orderNoText"><?php echo htmlspecialchars($result['order_no']); ?></span></div>
        <div class="info-row"><span class="k">联系人</span><span class="v"><?php echo htmlspecialchars($result['customer_name']); ?></span></div>
        <div class="info-row"><span class="k">联系方式</span><span class="v"><?php echo htmlspecialchars($result['phone']); ?></span></div>
        <div class="info-row"><span class="k">微信号</span><span class="v"><?php echo htmlspecialchars($result['wechat']); ?></span></div>
        <div class="info-row"><span class="k">商品</span><span class="v"><?php echo htmlspecialchars($result['items_text']); ?></span></div>
        <div class="info-row"><span class="k">金额</span><span class="v" style="color:var(--brand);font-size:17px;">￥<?php echo shop_price($result['amount']); ?></span></div>
        <div class="info-row"><span class="k">服务方式</span><span class="v"><?php echo htmlspecialchars($result['mode_label']); ?></span></div>
        <?php if ($result['book_time'] !== ''): ?>
          <div class="info-row"><span class="k">预约时间</span><span class="v"><?php echo htmlspecialchars($result['book_time']); ?></span></div>
        <?php endif; ?>
        <?php if (trim($result['remark']) !== ''): ?>
          <div class="info-row"><span class="k">备注</span><span class="v"><?php echo htmlspecialchars($result['remark']); ?></span></div>
        <?php endif; ?>
        <div class="info-row"><span class="k">下单时间</span><span class="v"><?php echo htmlspecialchars($result['created_at']); ?></span></div>
        <?php if ($result['pay_marked_at'] !== ''): ?>
          <div class="info-row"><span class="k">标记付款时间</span><span class="v"><?php echo htmlspecialchars($result['pay_marked_at']); ?></span></div>
        <?php endif; ?>
        <?php if ($result['verified_at'] !== ''): ?>
          <div class="info-row"><span class="k">核实到账时间</span><span class="v"><?php echo htmlspecialchars($result['verified_at']); ?></span></div>
        <?php endif; ?>
      </div>

      <div style="display:flex;gap:10px;margin-top:18px;flex-wrap:wrap;">
        <button class="btn btn-ghost" style="flex:1;min-width:130px;" onclick="copyText(document.getElementById('orderNoText').textContent,'订单号已复制')">📋 复制订单号</button>
        <a class="btn btn-ghost" style="flex:1;min-width:130px;" href="./">🛒 继续下单</a>
      </div>
    </div>

    <?php if ($canPay): ?>
      <div class="panel">
        <h2>💳 继续付款</h2>

        <?php if ($st === 'payment_failed'): ?>
          <div class="alert err">⚠️ <div>管理员未能匹配到您的付款。请核对下方备注码后重新付款，或联系管理员协助核对。</div></div>
        <?php endif; ?>

        <?php
          $qrSplit = (($payCfg['qr_mode'] ?? 'aggregate') === 'split');
          $qrList  = [];
          if ($qrSplit) {
              if (trim((string)($payCfg['qr_wechat'] ?? '')) !== '') $qrList['wechat'] = ['💬', '微信支付', trim((string)$payCfg['qr_wechat'])];
              if (trim((string)($payCfg['qr_alipay'] ?? '')) !== '') $qrList['alipay'] = ['🅰', '支付宝',  trim((string)$payCfg['qr_alipay'])];
          }
          $qrSelected = (string)($result['pay_method'] ?? '');
          if (!isset($qrList[$qrSelected])) $qrSelected = $qrList ? (string)array_key_first($qrList) : '';
          $qrFirst = $qrSelected !== '' ? $qrList[$qrSelected][2] : trim((string)$payCfg['qr_url']);
        ?>
        <div class="qr-zone">
          <?php if (count($qrList) > 1): ?>
            <div class="pm-label">请选择支付方式</div>
            <div class="pay-methods">
              <?php foreach ($qrList as $qk => $qv): ?>
                <button type="button" class="pm-btn<?php echo $qk === $qrSelected ? ' on' : ''; ?>" data-qr="<?php echo htmlspecialchars($qv[2]); ?>" data-pm="<?php echo htmlspecialchars($qk); ?>"
                        onclick="pickPayQr(this)"><?php echo $qv[0] . ' ' . htmlspecialchars($qv[1]); ?></button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if ($qrFirst !== ''): ?>
            <img id="payQrImg" class="qr-zoomable" src="<?php echo htmlspecialchars($qrFirst); ?>" alt="收款码"
                 title="点击放大" onclick="openQrZoom()" referrerpolicy="no-referrer"
                 onerror="this.onerror=null;this.outerHTML='<div class=&quot;qr-missing&quot;>收款码图片加载失败<br>请联系管理员</div>'">
            <div class="qr-tip"><?php
              echo (trim((string)$payCfg['qr_tip']) !== '' ? htmlspecialchars($payCfg['qr_tip']) . ' · ' : '') . '🔍 点击收款码可放大';
            ?></div>
          <?php else: ?>
            <div class="qr-missing">管理员尚未配置收款码<br>请点击下方「联系管理员」</div>
            <?php if (trim((string)$payCfg['qr_tip']) !== ''): ?>
              <div class="qr-tip"><?php echo htmlspecialchars($payCfg['qr_tip']); ?></div>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <?php if (($payCfg['code_mode'] ?? 'short') !== 'none'): ?>
        <div class="code-zone">
          <div class="cz-title">💳 <?php echo (($payCfg["code_mode"] ?? "short") === "wechat") ? "付款时请在「备注 / 附言」中填写您的微信" : "付款备注码"; ?></div>
          <div class="cz-main">
            <?php if (($payCfg['code_mode'] ?? 'short') === 'wechat'): ?>
              <div style="font-size:15px;font-weight:700;color:var(--brand);word-break:break-all;">我的微信：<?php echo htmlspecialchars($result['wechat']); ?></div>
            <?php else: ?>
              <div class="code-big" id="payCodeText"><?php echo htmlspecialchars($result['pay_code']); ?></div>
              <div class="cz-btns">
                <?php if (!empty($payCfg['allow_regenerate']) && $result['status'] === 'pending_payment'): ?>
                  <button class="mini-btn" onclick="regenCode()">🔄 换一个</button>
                <?php endif; ?>
                <button class="mini-btn" onclick="copyText(document.getElementById('payCodeText').textContent,'备注码已复制')">📋 复制</button>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

        <button class="btn btn-success" id="paidBtn" style="width:100%;" onclick="markPaid()">✅ 已完成扫码支付</button>

        <?php if ($payUrl !== ''): ?>
          <a class="btn btn-ghost" style="width:100%;margin-top:10px;" href="<?php echo htmlspecialchars($payUrl); ?>" target="_blank" rel="noopener">
            💬 <?php echo htmlspecialchars($payCfg['contact_admin_text'] ?: '联系管理员'); ?>
          </a>
        <?php endif; ?>

        <?php if (trim((string)$payCfg['tips']) !== ''): ?>
          <div class="shop-rich" style="font-size:12.5px;color:var(--muted);line-height:1.75;text-align:center;margin-top:14px;">
            <?php echo shop_rich_sanitize($payCfg['tips']); ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

  <?php endif; ?>
</div>

<div class="footer">
  <div><?php echo htmlspecialchars($qFootName); ?></div>
  <?php
    $qFooterNav = ['<a href="./index.php" style="color:var(--brand);">返回商城</a>'];
    if (trim($qLink2Text) !== '') $qFooterNav[] = '<a href="' . htmlspecialchars($qLink2Url) . '" style="color:var(--brand);">' . htmlspecialchars($qLink2Text) . '</a>';
    foreach ($qLegalLinks as $lk) $qFooterNav[] = '<a href="' . htmlspecialchars($lk['href']) . '" style="color:var(--brand);">' . htmlspecialchars($lk['title']) . '</a>';
  ?>
  <div style="margin-top:5px;display:flex;flex-wrap:nowrap;justify-content:center;align-items:center;gap:0 8px;white-space:nowrap;overflow-x:auto;line-height:2;">
    <?php echo implode('<span>·</span>', $qFooterNav); ?>
  </div>
</div>

<div class="cfm-mask" id="cfmMask">
  <div class="cfm" role="dialog" aria-modal="true">
    <div class="cfm-hd" id="cfmTitle">确认操作</div>
    <div class="cfm-bd">
      <div id="cfmMsg"></div>
      <div class="fg" id="cfmInputWrap" style="display:none;">
        <input type="text" id="cfmInput" maxlength="64" autocomplete="off">
        <div class="err">请填写正确内容</div>
      </div>
    </div>
    <div class="cfm-ft">
      <button class="btn btn-ghost" style="flex:1;" onclick="closeCfm()">取消</button>
      <button class="btn btn-primary" id="cfmOk" style="flex:1;" onclick="cfmGo()">确定</button>
    </div>
  </div>
</div>

<div class="qr-zoom" id="qrZoom" onclick="if(event.target===this)closeQrZoom()">
  <button class="qz-close" onclick="closeQrZoom()" aria-label="关闭">×</button>
  <img id="qrZoomImg" src="" alt="收款码" referrerpolicy="no-referrer">
  <div class="qz-info" id="qrZoomInfo"></div>
  <div class="qz-hint">长按二维码可保存到相册，再用微信 / 支付宝「扫一扫 → 从相册选取」完成支付；点击空白处或按 Esc 关闭</div>
</div>

<div class="toast-wrap" id="toastWrap"></div>

<script>
var ORDER_NO = <?php echo json_encode($result['order_no'] ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
var CAN_PAY  = <?php echo $canPay ? 'true' : 'false'; ?>;
var ORDER_SECRET = <?php echo json_encode($result ? (string)$contact : '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

function toggleTheme(){
  var cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', cur);
  document.getElementById('themeBtn').textContent = cur === 'dark' ? '☀️' : '🌙';
  try{ localStorage.setItem('shopTheme', cur); }catch(e){}
}
(function(){ document.getElementById('themeBtn').textContent = document.documentElement.getAttribute('data-theme') === 'dark' ? '☀️' : '🌙'; })();

function toast(msg, type){
  var w = document.getElementById('toastWrap');
  var d = document.createElement('div');
  var kind = type || 'info';
  d.className = 'toast ' + kind;
  d.textContent = msg;
  w.appendChild(d);

  var hold = (kind === 'err') ? 3000 : 2000;
  setTimeout(function(){
    d.style.transition = 'opacity .3s, transform .3s';
    d.style.opacity = '0'; d.style.transform = 'translateX(12px)';
    setTimeout(function(){ d.remove(); }, 320);
  }, hold);
}
function copyText(txt, ok){
  var done = function(){ toast(ok || '已复制', 'ok'); };
  if (navigator.clipboard && window.isSecureContext){
    navigator.clipboard.writeText(txt).then(done).catch(function(){ fb(txt, done); });
  } else { fb(txt, done); }
}
function fb(txt, done){
  var ta = document.createElement('textarea');
  ta.value = txt; ta.style.position='fixed'; ta.style.left='-9999px';
  document.body.appendChild(ta); ta.select();
  try{ document.execCommand('copy'); done(); }catch(e){ toast('复制失败，请手动长按选择','err'); }
  ta.remove();
}

/* 本机下单记录：只保存订单号，不保存手机号/微信/备注。支持旧版 shopLastOrder 迁移。
   下拉采用与首页预约、管理后台一致的自绘浮层样式和键盘交互。 */
(function initSavedOrderPicker(){
  var input = document.getElementById('orderNoInput');
  var picker = document.getElementById('savedOrderPicker');
  var root = document.getElementById('savedOrderSelectRoot');
  var btn = document.getElementById('savedOrderSelectBtn');
  var menu = document.getElementById('savedOrderSelectMenu');
  var label = document.getElementById('savedOrderSelectLabel');
  var note = document.getElementById('savedOrderNote');
  if (!input || !picker || !root || !btn || !menu || !label || !note) return;
  function clean(v){ return typeof v === 'string' ? v.trim().slice(0, 40) : ''; }
  function read(){
    var list = [], seen = {};
    function add(v){
      v = clean(v);
      if (!v || seen[v]) return;
      seen[v] = true; list.push(v);
    }
    try {
      var arr = JSON.parse(localStorage.getItem('shopOrderHistory') || '[]');
      if (Object.prototype.toString.call(arr) === '[object Array]') arr.forEach(add);
      add(localStorage.getItem('shopLastOrder') || '');
    } catch (e) {}
    return list.slice(0, 20);
  }
  var saved = read();
  if (saved.length) {
    if (!input.value) input.value = saved[0];
    // 当前查询的订单号若来自其他设备/手动输入，也作为临时选项显示，但不写入缓存。
    var shown = saved.slice();
    if (input.value && shown.indexOf(input.value) < 0) shown.unshift(input.value);
    var recent = saved[0];
    menu.innerHTML = '';
    shown.forEach(function(v){
      var opt = document.createElement('button');
      opt.type = 'button';
      opt.className = 'book-select__option';
      opt.setAttribute('role', 'option');
      opt.setAttribute('data-value', v);
      var text = document.createElement('span');
      text.className = 'book-select__option-text';
      text.textContent = v + (v === recent ? '（最近下单）' : (saved.indexOf(v) < 0 ? '（当前查询）' : ''));
      var check = document.createElement('span');
      check.className = 'book-select__check';
      check.setAttribute('aria-hidden', 'true');
      check.textContent = '✓';
      opt.appendChild(text);
      opt.appendChild(check);
      menu.appendChild(opt);
    });
    var options = Array.prototype.slice.call(menu.querySelectorAll('.book-select__option'));
    // 浮层挂到 body，避免被面板或后续滚动容器裁切。
    document.body.appendChild(menu);
    picker.style.display = '';
    note.style.display = '';
    note.textContent = '已自动填入此设备最近订单号，可在下拉中选择其他订单。记录仅保存在当前浏览器，清理浏览器数据后需重新输入。';

    function sync(){
      var selected = null;
      options.forEach(function(opt){
        var on = (opt.getAttribute('data-value') || '') === input.value;
        opt.classList.toggle('is-selected', on);
        opt.setAttribute('aria-selected', on ? 'true' : 'false');
        if (on) selected = opt;
      });
      if (selected) {
        label.textContent = selected.querySelector('.book-select__option-text').textContent;
        label.classList.remove('is-placeholder');
      } else {
        label.textContent = '选择本机订单号…';
        label.classList.add('is-placeholder');
      }
    }

    function place(){
      var rect = btn.getBoundingClientRect();
      var rootFont = Number.parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
      var optionHeight = 2 * rootFont;
      var maxDropdownHeight = 16.25 * rootFont;
      var estHeight = Math.min(maxDropdownHeight, Math.max(1, options.length) * optionHeight + 1.5 * rootFont);
      var spaceBelow = window.innerHeight - rect.bottom - 12;
      var spaceAbove = rect.top - 12;
      var top;
      var maxHeight;
      if (spaceBelow < estHeight && spaceAbove > spaceBelow) {
        var height = Math.min(estHeight, Math.max(60, spaceAbove));
        top = rect.top - height - 6;
        maxHeight = height;
      } else {
        top = rect.bottom + 6;
        maxHeight = Math.max(60, Math.min(maxDropdownHeight, spaceBelow));
      }
      menu.style.left = Math.max(8, rect.left) + 'px';
      menu.style.minWidth = Math.round(rect.width) + 'px';
      menu.style.top = Math.max(8, top) + 'px';
      menu.style.maxHeight = maxHeight + 'px';
      var mr = menu.getBoundingClientRect();
      var maxLeft = window.innerWidth - mr.width - 8;
      if (mr.left > maxLeft) menu.style.left = Math.max(8, maxLeft) + 'px';
      var maxTop = window.innerHeight - mr.height - 8;
      if (mr.top > maxTop) menu.style.top = Math.max(8, maxTop) + 'px';
    }

    function openMenu(focusOption){
      if (!menu.hidden) return;
      menu.hidden = false;
      root.classList.add('is-open');
      btn.setAttribute('aria-expanded', 'true');
      place();
      if (focusOption) {
        var current = null;
        options.forEach(function(opt){ if (opt.classList.contains('is-selected')) current = opt; });
        (current || options[0]).focus();
      }
    }

    function closeMenu(returnFocus){
      if (menu.hidden) return;
      menu.hidden = true;
      root.classList.remove('is-open');
      btn.setAttribute('aria-expanded', 'false');
      if (returnFocus) btn.focus();
    }

    function choose(opt){
      input.value = opt.getAttribute('data-value') || '';
      sync();
      closeMenu(true);
    }

    btn.addEventListener('click', function(){
      if (menu.hidden) openMenu(false); else closeMenu(true);
    });
    btn.addEventListener('keydown', function(e){
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        if (menu.hidden) {
          openMenu(true);
        } else {
          var current = null;
          options.forEach(function(opt){ if (opt.classList.contains('is-selected')) current = opt; });
          (current || options[0]).focus();
        }
      }
    });
    menu.addEventListener('click', function(e){
      var opt = e.target && e.target.closest ? e.target.closest('.book-select__option') : null;
      if (opt) choose(opt);
    });
    menu.addEventListener('keydown', function(e){
      var current = options.indexOf(document.activeElement);
      var next = -1;
      if (e.key === 'ArrowDown') next = Math.min(options.length - 1, current + 1);
      else if (e.key === 'ArrowUp') {
        if (current <= 0) { e.preventDefault(); btn.focus(); return; }
        next = current - 1;
      } else if (e.key === 'Home') next = 0;
      else if (e.key === 'End') next = options.length - 1;
      else if (e.key === 'Tab') { closeMenu(false); return; }
      if (next >= 0) { e.preventDefault(); options[next].focus(); }
    });
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape' && !menu.hidden) {
        e.preventDefault();
        e.stopImmediatePropagation();
        closeMenu(true);
      }
    }, true);
    document.addEventListener('click', function(e){
      if (menu.hidden) return;
      if (root.contains(e.target) || menu.contains(e.target)) return;
      closeMenu(false);
    });
    window.addEventListener('resize', function(){ if (!menu.hidden) place(); });
    window.addEventListener('scroll', function(e){
      if (!menu.hidden && e.target !== menu) closeMenu(false);
    }, true);
    input.addEventListener('input', sync);
    sync();
  } else {
    note.style.display = '';
    note.textContent = '本机暂无下单记录，请手动填写订单号。订单号可在下单成功页看到；成功下单后也会自动保存在当前浏览器。';
  }
})();

var QR_AMOUNT = <?php echo json_encode($result ? shop_price($result['amount']) : '', JSON_UNESCAPED_UNICODE); ?>;
var QR_CODE   = <?php echo json_encode(($result && ($payCfg['code_mode'] ?? 'short') === 'short') ? (string)$result['pay_code'] : '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

function escHtml(s){
  return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function pickPayQr(btn){
  var pm = btn && btn.getAttribute('data-pm');
  if (!ORDER_NO || !ORDER_SECRET || (pm !== 'wechat' && pm !== 'alipay')) return;
  // 只有服务器确认保存成功后才切换界面，避免页面显示与后台记录不一致导致扫错码。
  fetch('api.php', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({action:'set_pay_method', order_no:ORDER_NO, pay_method:pm, secret:ORDER_SECRET})
  }).then(function(r){ return r.json(); }).then(function(res){
    if (!res || !res.ok){ toast((res && res.msg) || '支付方式保存失败，请重试', 'err'); return; }
    var img = document.getElementById('payQrImg');
    if (img && btn.getAttribute('data-qr')) img.src = btn.getAttribute('data-qr');
    var box = btn.parentNode;
    if (box) Array.prototype.forEach.call(box.querySelectorAll('.pm-btn'), function(b){ b.classList.remove('on'); });
    btn.classList.add('on');
    toast('已选择' + (pm === 'alipay' ? '支付宝' : '微信支付'), 'ok');
  }).catch(function(){ toast('网络异常，支付方式未保存，请重试', 'err'); });
}
function openQrZoom(){
  var el = document.getElementById('payQrImg');
  if (!el) return;
  var info = '';
  if (ORDER_NO) info += '订单号：' + escHtml(ORDER_NO) + '<br>';
  if (QR_AMOUNT) info += '应付金额：<b>￥' + QR_AMOUNT + '</b>';
  if (QR_CODE) info += '<div class="qz-code">' + escHtml(QR_CODE) + '</div>';
  document.getElementById('qrZoomImg').src = el.src;
  document.getElementById('qrZoomInfo').innerHTML = info;
  document.getElementById('qrZoom').classList.add('show');
}
function closeQrZoom(){
  document.getElementById('qrZoom').classList.remove('show');
}

var cfmCb = null, cfmNeedInput = false;

function cfmOpen(title, html, okText, needInput, placeholder, cb){
  document.getElementById('cfmTitle').textContent = title;
  document.getElementById('cfmMsg').innerHTML = html;
  document.getElementById('cfmOk').textContent = okText || '确定';
  cfmNeedInput = !!needInput;
  var wrap = document.getElementById('cfmInputWrap');
  var inp  = document.getElementById('cfmInput');
  wrap.style.display = cfmNeedInput ? '' : 'none';
  wrap.classList.remove('invalid');
  inp.value = '';
  if (placeholder) inp.placeholder = placeholder;
  cfmCb = cb;
  document.getElementById('cfmMask').classList.add('show');
  if (cfmNeedInput) setTimeout(function(){ inp.focus(); }, 120);
}
function askConfirm(html, okText, cb){ cfmOpen('确认操作', html, okText, false, '', cb); }
function askInput(title, html, placeholder, okText, cb){ cfmOpen(title, html, okText, true, placeholder, cb); }
function closeCfm(){
  document.getElementById('cfmMask').classList.remove('show');
  cfmCb = null; cfmNeedInput = false;
}
function cfmGo(){
  if (cfmNeedInput){
    var v = document.getElementById('cfmInput').value.trim();
    if (!v){
      document.getElementById('cfmInputWrap').classList.add('invalid');
      document.getElementById('cfmInput').focus();
      return;
    }
    var fn = cfmCb;
    closeCfm();
    if (typeof fn === 'function') fn(v);
    return;
  }
  var f = cfmCb;
  closeCfm();
  if (typeof f === 'function') f();
}

function markPaid(){
  if (!ORDER_NO || !CAN_PAY) return;
  askConfirm(
    '请确认您已完成扫码付款<br><br>' +
    '订单号：<b>' + ORDER_NO + '</b><br><br>' +
    '<span style="color:var(--muted);font-size:12.5px;">管理员将人工核对到账记录，核实后为您安排技术员。</span>',
    '我已付款',
    function(){
      var btn = document.getElementById('paidBtn');
      if (btn){ btn.disabled = true; btn.textContent = '提交中…'; }
      var chosen = document.querySelector('.pm-btn.on');
      var payMethod = chosen ? (chosen.getAttribute('data-pm') || '') : '';
      fetch('api.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({action:'mark_paid', order_no:ORDER_NO, secret:ORDER_SECRET, pay_method:payMethod})
      })
      .then(function(r){ return r.json(); })
      .then(function(res){
        if (!res.ok){ toast(res.msg || '提交失败','err'); if (btn){ btn.disabled=false; btn.textContent='✅ 已完成扫码支付'; } return; }
        toast('已提交付款信息\n等待管理员核实','ok');
        setTimeout(function(){ location.reload(); }, 1200);
      })
      .catch(function(){ toast('网络异常，请稍后重试','err'); if (btn){ btn.disabled=false; btn.textContent='✅ 已完成扫码支付'; } });
    }
  );
}

function regenCode(){
  if (!ORDER_NO) return;
  fetch('api.php', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({action:'regen_code', order_no:ORDER_NO, secret:ORDER_SECRET})
  })
  .then(function(r){ return r.json(); })
  .then(function(res){
    if (!res.ok){ toast(res.msg || '更换失败','err'); return; }
    QR_CODE = res.pay_code || '';
    var el = document.getElementById('payCodeText');
    if (el) el.textContent = res.pay_code;
    toast('备注码已更换为 ' + res.pay_code, 'ok');
  })
  .catch(function(){ toast('网络异常，请稍后重试','err'); });
}

document.getElementById('cfmMask').addEventListener('click', function(e){ if (e.target === this) closeCfm(); });
document.addEventListener('keydown', function(e){
  if (e.key === 'Escape' && document.getElementById('qrZoom').classList.contains('show')){ closeQrZoom(); return; }
  if (!document.getElementById('cfmMask').classList.contains('show')) return;
  if (e.key === 'Escape') closeCfm();
  if (e.key === 'Enter') cfmGo();
});</script>
</body>
</html>
