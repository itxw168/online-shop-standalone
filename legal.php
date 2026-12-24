<?php
date_default_timezone_set('Asia/Shanghai');
define('IN_CRYPT', true);
define('IN_SHOP', true);
require_once __DIR__ . '/inc/crypt.php';
require_once __DIR__ . '/inc/shop_store.php';
header('Cache-Control: no-store, max-age=0');
$doc = isset($doc) && $doc === 'terms' ? 'terms' : 'privacy';
$cfg = shop_config(true);
$legal = shop_legal_settings($cfg);
$enabled = !empty($legal[$doc . '_enabled']);
$title = (string)$legal[$doc . '_title'];
$brand = trim((string)($cfg['brand_name'] ?? '')) !== '' ? (string)$cfg['brand_name'] : '在线商城';
$updatedAt = (string)($legal['updated_at'] ?? '');
$legalLinks = shop_legal_footer_items($cfg, 'front');
if (!$enabled) http_response_code(404);
function legal_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo legal_h($title); ?> · <?php echo legal_h($brand); ?></title>
<link rel="icon" href="<?php $fav = trim((string)($cfg['branding']['favicon_url'] ?? '')); echo legal_h($fav !== '' ? $fav : './assets/favicon.png'); ?>" type="image/png">
<style>
:root{--bg:#f0f6fb;--card:#fff;--text:#1e293b;--muted:#64748b;--line:#e2e8f0;--brand:#3b82f6}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Microsoft YaHei",sans-serif;line-height:1.85}
.wrap{max-width:900px;margin:0 auto;padding:26px 18px 44px}.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:26px 28px;box-shadow:0 8px 26px rgba(30,41,59,.06)}
h1{font-size:25px;margin:0 0 4px}h2{font-size:17px;margin:26px 0 8px}p,li{font-size:14px;color:#334155}ul{padding-left:22px}.meta{font-size:12.5px;color:var(--muted);margin-bottom:18px}
.notice{background:#f8fafc;border:1px solid var(--line);border-radius:10px;padding:12px 14px;font-size:13px;color:var(--muted)}a{color:var(--brand)}.foot{margin-top:24px;text-align:center;font-size:13px;color:var(--muted)}.foot a{margin:0 7px}
.foot{display:flex;flex-wrap:nowrap;justify-content:center;align-items:center;gap:0 12px;white-space:nowrap;overflow-x:auto;line-height:2}.foot a{margin:0}
@media(max-width:600px){.card{padding:20px 17px}.wrap{padding:14px 10px 30px}h1{font-size:22px}.foot{font-size:12px;gap:0 8px}}
</style>
</head>
<body>
<div class="wrap"><div class="card">
<h1><?php echo legal_h($title); ?></h1>
<div class="meta">适用站点：<?php echo legal_h($brand); ?>　|　更新日期：<?php echo legal_h($updatedAt); ?></div>
<?php if (!$enabled): ?>
<div class="notice">该文档当前已关闭或暂未发布。请通过页脚查看其他可用文档，或联系站点经营者。</div>
<?php else: ?>
<div class="legal-content"><?php echo shop_legal_effective_content($doc, $cfg); ?></div>
<?php endif; ?>
<p class="meta">提示：本页面为适应自托管商城的通用合规文本模板，经营者可在后台编辑补充，并结合实际主体、业务、地区法律和第三方服务审阅。</p>
<div class="foot">
<a href="./index.php">返回商城</a>
<a href="./query.php">订单查询</a>
<a href="./contact.php">联系我们</a>
<?php foreach ($legalLinks as $link): ?>
<a href="<?php echo legal_h($link['href']); ?>"><?php echo legal_h($link['title']); ?></a>
<?php endforeach; ?>
</div>
</div></div>
</body>
</html>
