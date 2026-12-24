<?php
/**
 * 在线商城 · 独立服务站 —— 商城后台 API（Vben 子集）
 * 仅暴露登录、品牌信息和商城模块；认证复用当前 data/account.php。
 */
error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Shanghai');
if (session_status() === PHP_SESSION_NONE) {
    $__https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'secure'=>$__https,'samesite'=>'Lax']);
    session_name('vben_admin_sid');
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

define('IN_CRYPT', true);
require_once __DIR__ . '/../../inc/crypt.php';
require_once __DIR__ . '/../../inc/shop_store.php';
require_once __DIR__ . '/../../inc/push.php';
if (!defined('IN_SHOP_BACKUP')) define('IN_SHOP_BACKUP', true);
require_once __DIR__ . '/backup_helpers.php';
if (!defined('IN_SHOP_CLAWBOT')) define('IN_SHOP_CLAWBOT', true);
require_once __DIR__ . '/clawbot_helpers.php';

function api_out($code, $data = null, $message = '', $httpStatus = 200) {
    http_response_code($httpStatus);
    echo json_encode(['code' => $code, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function api_ok($data = null) { api_out(0, $data, ''); }
function api_fail($message, $code = 400, $httpStatus = 200) { api_out($code, null, $message, $httpStatus); }
function api_input() {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['POST','PUT','PATCH','DELETE'], true)) return $_GET;
    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '' && stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== false) {
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }
    return $_POST;
}
function arr_val($in, $key) { return (is_array($in) && isset($in[$key]) && is_array($in[$key])) ? $in[$key] : []; }
function str_val($in, $key, $max = 500) { $v = is_array($in) ? (string)($in[$key] ?? '') : ''; return mb_substr(trim($v), 0, (int)$max, 'UTF-8'); }
function bool_val($in, $key) { return !empty($in[$key]); }
function int_val($in, $key, $default = 0) { return isset($in[$key]) && is_numeric($in[$key]) ? (int)$in[$key] : (int)$default; }
function one_of($value, $allowed, $default = '') { return in_array($value, $allowed, true) ? $value : $default; }
function current_account_file() { return dirname(__DIR__, 2) . '/data/account.php'; }
function account_save(array $a) {
    $f = current_account_file();
    $php = "<?php\n// 独立商城后台账号（改动后请勿删除本文件）\nreturn " . var_export($a, true) . ";\n";
    if (@file_put_contents($f, $php, LOCK_EX) === false) return false;
    @chmod($f, 0600);
    return true;
}
function admin_account_get() {
    $f = current_account_file();
    if (is_file($f)) {
        $a = @include $f;
        if (is_array($a) && !empty($a['user']) && !empty($a['hash'])) return $a;
    }
    api_fail('管理员账号尚未初始化，请重新启动应用完成初始化', 503, 503);
}
function admin_using_default_credentials($acct) {
    return password_verify('admin123', (string)($acct['hash'] ?? ''));
}
function current_user($allow_default = false) {
    if (empty($_SESSION['vben_user'])) api_fail('未登录或会话已过期', 401, 401);
    $acct = admin_account_get();
    if ((string)$acct['user'] !== (string)$_SESSION['vben_user']) api_fail('账号不存在或已被删除', 401, 401);
    if ((int)($_SESSION['auth_version'] ?? 0) !== (int)($acct['auth_version'] ?? 1)) {
        api_fail('登录会话已失效，请重新登录', 401, 401);
    }
    if (!$allow_default && admin_using_default_credentials($acct)) {
        api_fail('当前仍为初始默认密码，请先到个人中心修改密码', 403, 403);
    }
    return ['username' => (string)$acct['user'], 'nickname' => (string)($acct['nickname'] ?? ''), 'password' => (string)$acct['hash'], 'role' => 'super_admin'];
}
function user_is_super($user) { return true; }
function user_can_edit_module($module, $user = null) { return true; }
function user_has_module_any($modules, $op = 'view') { return true; }
function require_module($module, $op = 'view') { return current_user(); }
function require_any_module($modules, $op = 'view') { return current_user(); }
function require_csrf($method) {
    if (in_array($method, ['GET','HEAD','OPTIONS'], true)) return;
    $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['csrf_token']) || $token === '' || !hash_equals((string)$_SESSION['csrf_token'], $token)) {
        api_fail('CSRF 校验失败，请刷新页面或重新登录后重试', 403, 403);
    }
}
function user_public_api($u) {
    $name = (string)($u['username'] ?? 'admin');
    $nick = (string)($u['nickname'] ?? '');
    return [
        'userId' => $name, 'username' => $name, 'realName' => $nick !== '' ? $nick : $name,
        'nickname' => $nick, 'avatar' => '/manage/logo.png', 'roles' => ['super_admin'], 'homePath' => '/shop/tutorial',
    ];
}
function mask_private_config($value, $depth = 0, $key = '') { return $value; }
function mask_partial($value, $start = 2, $end = 2) { return (string)$value; }
function mask_deep_value($value) { return $value; }
function mask_order_no($value) { return (string)$value; }
function mask_account_name($value) { return (string)$value; }
function mask_ip_value($value) { return (string)$value; }
function mask_contact_value($value) { return (string)$value; }
function sensitive_guard_all($in) { return true; }
function approval_queue($action, $title, $payload = []) { return false; }
function audit_scope_user() { return ''; }
function site_branding_get() {
    $cfg = shop_config(true);
    $b = is_array($cfg['branding'] ?? null) ? $cfg['branding'] : [];
    $logo = trim((string)($b['logo_url'] ?? '')); if ($logo === '') $logo = '/manage/logo.png';
    $favicon = trim((string)($b['favicon_url'] ?? '')); if ($favicon === '') $favicon = '/manage/favicon.ico';
    $dark = trim((string)($b['logo_dark_url'] ?? '')); if ($dark === '') $dark = $logo;
    return ['app_name'=>'在线商城','logo_url'=>$logo,'logo_dark_url'=>$dark,'avatar_url'=>$logo,'favicon_url'=>$favicon,'login_title'=>'欢迎登录','login_subtitle'=>'请输入管理员账号和密码','login_panel_title'=>'在线商城','login_panel_desc'=>'在线商城 · 独立服务站管理后台','login_image_url'=>'','updated_at'=>(string)($b['updated_at'] ?? '')];
}

function admin_login_throttle_file() { return dirname(__DIR__, 2) . '/data/login_throttle.json'; }
function admin_login_ip() { return shop_client_ip(); }
function admin_login_throttle_read() {
    $f = admin_login_throttle_file(); if (!is_file($f)) return [];
    $a = json_decode((string)@file_get_contents($f), true); if (!is_array($a)) return [];
    $now = time(); foreach ($a as $k => $v) { if (!is_array($v) || (int)($v['locked_until'] ?? 0) < $now - 86400) unset($a[$k]); }
    return $a;
}
function admin_login_throttle_check() {
    $a = admin_login_throttle_read(); $k = hash('sha256', admin_login_ip()); $v = $a[$k] ?? [];
    $until = (int)($v['locked_until'] ?? 0); if ($until > time()) return $until - time(); return 0;
}
function admin_login_throttle_fail() {
    $a = admin_login_throttle_read(); $k = hash('sha256', admin_login_ip()); $v = $a[$k] ?? ['fails' => 0, 'first' => time(), 'locked_until' => 0];
    if ((int)$v['first'] < time() - 900) { $v['fails'] = 0; $v['first'] = time(); $v['locked_until'] = 0; }
    $v['fails'] = (int)$v['fails'] + 1;
    if ($v['fails'] >= 5) { $v['locked_until'] = time() + 900; $v['fails'] = 0; $v['first'] = time(); }
    $a[$k] = $v; $f = admin_login_throttle_file(); @file_put_contents($f, json_encode($a), LOCK_EX); @chmod($f, 0600);
}
function admin_login_throttle_success() {
    $a = admin_login_throttle_read(); $k = hash('sha256', admin_login_ip()); unset($a[$k]); $f = admin_login_throttle_file();
    if (is_file($f)) { @file_put_contents($f, json_encode($a), LOCK_EX); @chmod($f, 0600); }
}
$route = trim((string)($_GET['r'] ?? ''), '/');
if ($route === '') $route = trim((string)($_GET['route'] ?? ''), '/');
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

if ($route === 'auth/public-config') { api_ok(['captcha_enabled'=>false,'login_lock_enabled'=>true,'lock_max_attempts'=>5,'lock_minutes'=>15,'default_credentials'=>null,'legal_footer'=>shop_legal_footer_items(shop_config(true),'admin')]); }
if ($route === 'auth/public-config' && $method !== 'GET') api_fail('请求方式不允许',405,405);
if ($route === 'site/branding') api_ok(site_branding_get());

if ($route === 'auth/login' && $method === 'POST') {
    shop_login_throttle_lock();
    $in = api_input();
    $lock = admin_login_throttle_check(); if ($lock > 0) api_fail('登录失败次数过多，请 ' . (int)ceil($lock / 60) . ' 分钟后再试', 429, 429);
    $acct = admin_account_get();
    if (admin_using_default_credentials($acct)) {
        api_fail('旧版默认管理员密码已停用，请在服务器重启应用以自动生成新密码，或运行 docker/init.php 初始化新密码', 403, 403);
    }
    $u = trim((string)($in['username'] ?? ''));
    $p = (string)($in['password'] ?? '');
    if ($u === '' || $p === '' || $u !== (string)$acct['user'] || !password_verify($p, (string)$acct['hash'])) {
        admin_login_throttle_fail();
        api_fail('账号或密码不正确', 400, 200);
    }
    admin_login_throttle_success();
    session_regenerate_id(true);
    $_SESSION['vben_user'] = $u;
    $_SESSION['username'] = $u;
    $_SESSION['auth_version'] = (int)($acct['auth_version'] ?? 1);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    shop_audit_add('login', $u, '管理员登录后台');
    api_ok(['accessToken'=>bin2hex(random_bytes(16)),'csrfToken'=>$_SESSION['csrf_token'],'user'=>user_public_api(['username'=>$u,'nickname'=>$acct['nickname'] ?? ''])]);
}
if ($route === 'auth/login') api_fail('请求方式不允许',405,405);

if ($route === 'auth/logout' && $method === 'POST') {
    try { shop_audit_add('logout', (string)($_SESSION['vben_user'] ?? ''), '管理员退出登录'); } catch (Throwable $e) {}
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    api_ok(['logout'=>true]);
}
if ($route === 'auth/refresh' && $method === 'POST') {
    current_user(true);
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    api_ok(['token'=>bin2hex(random_bytes(16)),'csrfToken'=>$_SESSION['csrf_token']]);
}
if ($route === 'auth/2fa/status') api_ok(['enabled'=>false,'eligible'=>false,'confirmed_at'=>'','recovery_remaining'=>0]);
if ($route === 'auth/me' && $method === 'GET') {
    $u = current_user(true);
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    $pub = user_public_api($u);
    $pub['csrfToken'] = $_SESSION['csrf_token'];
    $pub['must_change_default_credentials'] = admin_using_default_credentials(admin_account_get());
    api_ok($pub);
}
if ($route === 'auth/codes' && $method === 'GET') api_ok(['*']);
if ($route === 'auth/profile' && $method === 'POST') {
    require_csrf($method);
    $u = current_user();
    $in = api_input();
    $nick = trim((string)($in['nickname'] ?? ''));
    if (mb_strlen($nick, 'UTF-8') > 30) api_fail('昵称不能超过 30 个字符');
    $acct = admin_account_get();
    $acct['nickname'] = $nick;
    if (!account_save($acct)) api_fail('保存失败，请检查 data 目录写入权限',500,500);
    shop_audit_add('profile_update', (string)$acct['user'], '管理员更新个人资料');
    api_ok(['message'=>'个人资料已更新','user'=>user_public_api(['username'=>$acct['user'],'nickname'=>$nick])]);
}
if ($route === 'auth/change-password' && $method === 'POST') {
    require_csrf($method);
    $u = current_user(true);
    $in = api_input();
    $old = (string)($in['old_password'] ?? '');
    $new = (string)($in['new_password'] ?? '');
    if ($old === '' || $new === '') api_fail('请填写原密码和新密码');
    $passwordError = shop_admin_password_error($new);
    if ($passwordError !== '') api_fail($passwordError);
    $acct = admin_account_get();
    if (!password_verify($old, (string)$acct['hash'])) api_fail('原密码不正确');
    $acct['hash'] = password_hash($new, PASSWORD_DEFAULT);
    $acct['auth_version'] = (int)($acct['auth_version'] ?? 1) + 1;
    if (!account_save($acct)) api_fail('保存失败，请检查 data 目录写入权限',500,500);
    $_SESSION['auth_version'] = (int)$acct['auth_version'];
    session_regenerate_id(true);
    shop_audit_add('password_change', (string)$acct['user'], '管理员修改了登录密码');
    api_ok(['message'=>'密码修改成功']);
}
if (in_array($route, ['auth/2fa/setup','auth/2fa/enable','auth/2fa/disable'], true)) api_fail('当前独立精简后台未启用两步验证');
if (strpos($route, 'auth/') === 0 || $route === 'site/branding') api_fail('接口不存在',404,404);

// 所有商城接口必须已登录并校验 CSRF
$__user = current_user();
require_csrf($method);
// 后台操作审计：记录所有经过登录/CSRF 校验的商城写操作。
try {
    if (strpos($route, 'shop/') === 0 && in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        $auditMap = [
            'shop/page' => '保存首页配置', 'shop/legal' => '保存协议与隐私设置', 'shop/contact' => '保存联系方式', 'shop/pay' => '保存收款配置',
            'shop/product/save' => '保存商品', 'shop/product/delete' => '删除商品', 'shop/product/move' => '调整商品排序',
            'shop/category/save' => '保存分类', 'shop/category/delete' => '删除分类',
            'shop/order/status' => '修改订单状态', 'shop/orders/bulk' => '批量处理订单', 'shop/order/delete' => '删除订单',
            'shop/order/note' => '修改订单备注', 'shop/upload' => '上传商城图片', 'shop/upload/delete' => '删除商城图片',
            'shop/push' => '保存推送设置', 'shop/push/test' => '测试推送', 'shop/push/process' => '处理推送队列', 'shop/push/log/clear' => '清理推送日志',
            'shop/security/action' => '限流与清理操作', 'shop/audit/clear' => '清理操作日志',
            'shop/backup/import' => '导入完整备份', 'shop/backup/import-legacy' => '导入旧版数据',
            'shop/clawbot' => '保存 ClawBot 配置', 'shop/clawbot/qr' => '生成 ClawBot 绑定二维码', 'shop/clawbot/test' => '测试 ClawBot 推送',
            'shop/branding' => '保存品牌配置', 'shop/branding/upload' => '上传品牌图片', 'shop/branding/reset' => '重置品牌图片',
        ];
        $auditLabel = $auditMap[$route] ?? ('后台操作 ' . $route);
        shop_audit_add('operation', mb_substr($route, 0, 120, 'UTF-8'), mb_substr($method . ' ' . $route . ' · ' . $auditLabel, 0, 255, 'UTF-8'));
    }
} catch (Throwable $e) {}
// 会改写配置的写操作在读取配置之前获取同一把锁，避免两个并发保存互相覆盖或覆盖库存扣减。
$configWriteRoutes = [
    'shop/page', 'shop/legal', 'shop/contact', 'shop/pay', 'shop/push',
    'shop/product/save', 'shop/product/delete', 'shop/product/move',
    'shop/category/save', 'shop/category/delete',
    'shop/branding', 'shop/branding/upload', 'shop/branding/reset',
    'shop/clawbot', 'shop/clawbot/qr', 'shop/backup/import', 'shop/backup/import-legacy',
    'shop/security/action',
];
if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && in_array($route, $configWriteRoutes, true)) {
    shop_config_lock();
}

/* ====================== 商城 · 页面文案 ====================== */
    if ($route === 'shop/page') {
        require_module('shop_page', $method === 'GET' ? 'view' : 'edit');
        if ($method === 'GET') {
            $cfg = shop_config(true);
            $out = [];
            foreach (['page_title','page_subtitle','announcement','brand_name','topbar_query','topbar_back','topbar_back_url','footer_title','footer_note','footer_link1_text','footer_link1_url','footer_link2_text','footer_link2_url'] as $k) {
                $out[$k] = (string)($cfg[$k] ?? '');
            }
            api_ok($out);
        }
        if ($method === 'PUT' || $method === 'POST') {
            $in = api_input();
            $cfg = shop_config(true);
            foreach (['page_title','page_subtitle','announcement','brand_name','topbar_query','topbar_back','topbar_back_url','footer_title','footer_note','footer_link1_text','footer_link1_url','footer_link2_text','footer_link2_url'] as $k) {
                if (array_key_exists($k, $in)) {
                    $cfg[$k] = trim((string)$in[$k]);
                }
            }
            $def = shop_default_config();
            foreach (['topbar_back_url', 'footer_link1_url', 'footer_link2_url'] as $k) {
                if (($cfg[$k] ?? '') === '') $cfg[$k] = $def[$k];
            }
            // 页脚链接 1 固定为订单查询页，不接受自定义地址
            $cfg['footer_link1_text'] = $def['footer_link1_text'];
            $cfg['footer_link1_url'] = $def['footer_link1_url'];
            if (($cfg['page_title'] ?? '') === '') $cfg['page_title'] = $def['page_title'];
            shop_config_save($cfg);
            api_ok($cfg);
        }
        api_fail('请求方式不允许', 405, 405);
    }

    /* ====================== 商城 · 隐私政策与用户协议 ====================== */
    if ($route === 'shop/legal') {
        require_module('shop_page', $method === 'GET' ? 'view' : 'edit');
        if ($method === 'GET') {
            api_ok(shop_legal_admin_payload(shop_config(true)));
        }
        if ($method === 'PUT' || $method === 'POST') {
            $in = api_input();
            $cfg = shop_config(true);
            $legal = shop_legal_settings($cfg);
            foreach (['privacy_enabled', 'terms_enabled', 'show_frontend_footer', 'show_admin_footer'] as $k) {
                if (array_key_exists($k, $in)) $legal[$k] = !empty($in[$k]) ? 1 : 0;
            }
            foreach (['privacy_title', 'terms_title', 'privacy_content', 'terms_content'] as $k) {
                if (array_key_exists($k, $in)) $legal[$k] = trim((string)$in[$k]);
            }
            $legal['updated_at'] = date('Y-m-d');
            $cfg['legal'] = $legal;
            if (!shop_config_save($cfg)) api_fail('保存协议设置失败，请检查 data 目录写入权限', 500, 500);
            api_ok(shop_legal_admin_payload(shop_config(true)));
        }
        api_fail('请求方式不允许', 405, 405);
    }

    /* ====================== 商城 · 联系方式页（独立版旧数据结构） ====================== */
    if ($route === 'shop/contact') {
        require_module('shop_contact', $method === 'GET' ? 'view' : 'edit');
        if ($method === 'GET') {
            $cfg = shop_config(true);
            api_ok(is_array($cfg['contact'] ?? null) ? $cfg['contact'] : []);
        }
        if ($method === 'PUT' || $method === 'POST') {
            $in = api_input();
            $cIn = arr_val($in, 'contact');
            if (!$cIn) $cIn = $in;
            $cfg = shop_config(true);
            $c = is_array($cfg['contact'] ?? null) ? $cfg['contact'] : [];
            $fields = ['owner_name','title','subtitle','notice','wechat','qq','phone','email','work_hours','qr_url','qr_tip','douyin_home','douyin_live','douyin_id','extra','footer_note'];
            foreach ($fields as $k) {
                if (array_key_exists($k, $cIn)) $c[$k] = trim((string)$cIn[$k]);
            }
            $c['enable'] = !empty($cIn['enable']) ? 1 : 0;
            $cfg['contact'] = $c;
            shop_config_save($cfg);
            api_ok($cfg['contact']);
        }
        api_fail('请求方式不允许', 405, 405);
    }
/* ====================== 商城 · 图片上传（收款码等） ====================== */
    if ($route === 'shop/upload' && $method === 'POST') {
        require_module('shop_pay', 'edit');
        $in = api_input();
        $dataUrl = (string)($in['data'] ?? '');
        if (!preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#i', $dataUrl, $m)) {
            api_fail('请选择 PNG / JPG / GIF / WEBP 图片');
        }
        $raw = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
        if ($raw === false || strlen($raw) < 16) api_fail('图片数据无效');
        if (strlen($raw) > 5 * 1024 * 1024) api_fail('图片大小不能超过 5MB');
        $info = @getimagesizefromstring($raw);
        $mime = is_array($info) ? (string)($info['mime'] ?? '') : '';
        $mimeMap = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        if (!isset($mimeMap[$mime]) && function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $mime = (string)@finfo_buffer($fi, $raw);
                @finfo_close($fi);
            }
        }
        if (!isset($mimeMap[$mime])) api_fail('仅支持 PNG / JPG / GIF / WEBP 图片');
        $dir = dirname(__DIR__, 2) . '/uploads/shop';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) api_fail('创建上传目录失败，请检查站点目录写入权限');
        $name = 'shop_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $mimeMap[$mime];
        $dest = $dir . '/' . $name;
        if (@file_put_contents($dest, $raw) === false) api_fail('保存图片失败，请检查上传目录写入权限');
        @chmod($dest, 0644);
        api_ok(['url' => '/uploads/shop/' . $name, 'filename' => $name]);
    }

    /* ====================== 商城 · 删除已上传图片（收款码移除时同步清理） ====================== */
    if ($route === 'shop/upload/delete' && $method === 'POST') {
        require_module('shop_pay', 'edit');
        $in = api_input();
        $url = trim((string)($in['url'] ?? ''));
        if ($url === '') api_fail('缺少图片地址');
        if (strpos($url, '/uploads/shop/') !== 0) {
            api_ok(['deleted' => false, 'message' => '非本站上传图片，已忽略']);
        }
        $name = basename($url);
        if ($name === '' || strpos($name, '..') !== false || !preg_match('/^shop_[A-Za-z0-9_\-]+\.(?:png|jpe?g|gif|webp)$/i', $name)) {
            api_fail('图片路径不合法');
        }
        $dest = dirname(__DIR__, 2) . '/uploads/shop/' . $name;
        if (is_file($dest)) {
            if (!@unlink($dest)) api_fail('删除图片失败，请检查上传目录写入权限');
            api_ok(['deleted' => true]);
        }
        api_ok(['deleted' => false, 'message' => '文件不存在或已删除']);
    }

    /* ====================== 商城 · 收款与表单 ====================== */
    if ($route === 'shop/pay') {
        require_module('shop_pay', $method === 'GET' ? 'view' : 'edit');
        if ($method === 'GET') {
            $cfg = shop_config(true);
            $payData = $cfg['pay'] ?? [];
            $formData = $cfg['form'] ?? [];
            $queryData = $cfg['query'] ?? [];
            if (!user_can_edit_module('shop_pay')) {
                $payData = mask_private_config($payData);
                $formData = mask_private_config($formData);
                $queryData = mask_private_config($queryData);
            }
            api_ok([
                'pay'   => $payData,
                'form'  => $formData,
                'query' => $queryData,
            ]);
        }
        if ($method === 'PUT' || $method === 'POST') {
            $in = api_input();
            $cfg = shop_config(true);
            $payIn = arr_val($in, 'pay');
            $cfg['pay']['qr_mode'] = ((string)($payIn['qr_mode'] ?? 'aggregate') === 'split') ? 'split' : 'aggregate';
            $cfg['pay']['qr_url'] = trim((string)($payIn['qr_url'] ?? ''));
            $cfg['pay']['qr_wechat'] = trim((string)($payIn['qr_wechat'] ?? ''));
            $cfg['pay']['qr_alipay'] = trim((string)($payIn['qr_alipay'] ?? ''));
            $cfg['pay']['qr_tip'] = trim((string)($payIn['qr_tip'] ?? ''));
            $cfg['pay']['payee_name'] = trim((string)($payIn['payee_name'] ?? ''));
            $codeModeIn = (string)($payIn['code_mode'] ?? 'short');
            $cfg['pay']['code_mode'] = in_array($codeModeIn, ['short', 'wechat', 'none'], true) ? $codeModeIn : 'short';
            $cfg['pay']['code_length'] = max(2, min(6, (int)($payIn['code_length'] ?? 2)));
            $cfg['pay']['allow_regenerate'] = !empty($payIn['allow_regenerate']) ? 1 : 0;
            $cfg['pay']['unpaid_expire_minutes'] = max(0, min(1440, (int)($payIn['unpaid_expire_minutes'] ?? 10)));
            $cfg['pay']['expired_keep_days'] = max(0, min(365, (int)($payIn['expired_keep_days'] ?? 7)));
            $cfg['pay']['contact_admin_url'] = trim((string)($payIn['contact_admin_url'] ?? ''));
            $cfg['pay']['contact_admin_text'] = trim((string)($payIn['contact_admin_text'] ?? ''));
            $cfg['pay']['tips'] = trim((string)($payIn['tips'] ?? ''));

            $formIn = arr_val($in, 'form');
            $cfg['form']['require_wechat'] = !empty($formIn['require_wechat']) ? 1 : 0;
            $cfg['form']['require_phone'] = !empty($formIn['require_phone']) ? 1 : 0;
            $cfg['form']['require_book_time'] = !empty($formIn['require_book_time']) ? 1 : 0;
            $cfg['form']['enable_booking'] = !empty($formIn['enable_booking']) ? 1 : 0;
            $cfg['form']['enable_remark'] = !empty($formIn['enable_remark']) ? 1 : 0;
            $cfg['form']['notice'] = trim((string)($formIn['notice'] ?? ''));
            if (empty($cfg['form']['require_wechat']) && empty($cfg['form']['require_phone'])) {
                api_fail('手机号和微信号不能同时设为选填，请至少保留一项，否则客户无法付款或查询订单');
            }
            if ($cfg['pay']['code_mode'] === 'wechat' && empty($cfg['form']['require_wechat'])) {
                api_fail('付款备注使用“微信”时，必须同时把微信号设为必填');
            }

            $queryIn = arr_val($in, 'query');
            $cfg['query']['enable'] = !empty($queryIn['enable']) ? 1 : 0;
            $cfg['query']['need_phone_tail'] = 1;
            $cfg['query']['page_title'] = trim((string)($queryIn['page_title'] ?? ''));
            $cfg['query']['page_tip'] = trim((string)($queryIn['page_tip'] ?? ''));
            shop_config_save($cfg);
            api_ok(['pay' => $cfg['pay'], 'form' => $cfg['form'], 'query' => $cfg['query']]);
        }
        api_fail('请求方式不允许', 405, 405);
    }

    /* ====================== 商城 · 消息推送 ====================== */
    if ($route === 'shop/push') {
        require_module('shop_push', $method === 'GET' ? 'view' : 'edit');
        if ($method === 'GET') {
            $cfg = shop_config(true);
            $logs = function_exists('shop_push_recent_logs') ? shop_push_recent_logs(50) : [];
            $queue = function_exists('shop_push_queue_stats') ? shop_push_queue_stats() : [];
            $pushCfg = $cfg['push'] ?? [];
            if (!user_can_edit_module('shop_push')) {
                if (!empty($pushCfg['channels']) && is_array($pushCfg['channels'])) {
                    foreach ($pushCfg['channels'] as &$ch) {
                        if (!is_array($ch)) continue;
                        $ck = (string)($ch['key'] ?? $ch['type'] ?? '');
                        if ($ck === 'gotify') {
                            if (!empty($ch['token'])) $ch['token'] = mask_partial((string)$ch['token'], 4, 4);
                        } elseif ($ck === 'ntfy') {
                            if (!empty($ch['token'])) $ch['token'] = mask_partial((string)$ch['token'], 4, 4);
                            if (!empty($ch['topic'])) $ch['topic'] = mask_partial((string)$ch['topic'], 2, 0);
                        } elseif ($ck === 'email') {
                            if (!empty($ch['pass'])) $ch['pass'] = mask_partial((string)$ch['pass'], 2, 0);
                            if (!empty($ch['user'])) $ch['user'] = mask_partial((string)$ch['user'], 2, 0);
                        } elseif ($ck === 'webhook') {
                            if (!empty($ch['headers'])) $ch['headers'] = mask_deep_value((string)$ch['headers']);
                        }
                    }
                    unset($ch);
                }
                foreach ($logs as &$lg) {
                    $lg['order_no'] = mask_order_no((string)($lg['order_no'] ?? ''));
                    $lg['response'] = mask_partial((string)($lg['response'] ?? ''), 10, 0);
                }
                unset($lg);
                $pushCfg = mask_private_config($pushCfg);
            }
            api_ok(['push' => $pushCfg, 'logs' => $logs, 'queue' => $queue, 'log_count' => function_exists('shop_push_log_count') ? shop_push_log_count() : 0]);
        }
        if ($method === 'PUT' || $method === 'POST') {
            $in = api_input();
            $cfg = shop_config(true);
            $def = shop_default_config();
            $pushIn = arr_val($in, 'push');
            $cfg['push']['enable'] = !empty($pushIn['enable']) ? 1 : 0;
            $events = [];
            if (is_array($pushIn['on_events'] ?? null)) {
                foreach ($pushIn['on_events'] as $ev) {
                    if ($ev === 'created' || $ev === 'paid') $events[] = $ev;
                }
            }
            $cfg['push']['on_events'] = array_values(array_unique($events));
            $tpl = (string)($pushIn['template'] ?? '');
            $cfg['push']['template'] = trim($tpl) !== '' ? $tpl : $def['push']['template'];
            $ttl = (string)($pushIn['title'] ?? '');
            $cfg['push']['title'] = trim($ttl) !== '' ? trim($ttl) : $def['push']['title'];

            $channelsIn = is_array($pushIn['channels'] ?? null) ? $pushIn['channels'] : [];
            $byKey = [];
            foreach ($channelsIn as $ch) {
                if (!is_array($ch)) continue;
                $k = (string)($ch['key'] ?? $ch['type'] ?? '');
                if ($k !== '') $byKey[$k] = $ch;
            }
            $saveChannel = function (string $key, array $fields) use (&$byKey, $cfg): void {
                $old = [];
                foreach ((array)$cfg['push']['channels'] as $c) {
                    if ((string)($c['key'] ?? '') === $key) { $old = $c; break; }
                }
                $byKey[$key] = array_merge($old, $fields);
            };
            $g = is_array($byKey['gotify'] ?? null) ? $byKey['gotify'] : [];
            $saveChannel('gotify', [
                'key' => 'gotify', 'type' => 'gotify', 'name' => 'Gotify（自建，安卓 App，推荐）',
                'enable' => !empty($g['enable']) ? 1 : 0,
                'server' => trim((string)($g['server'] ?? '')), 'token' => trim((string)($g['token'] ?? '')),
                'priority' => max(0, min(10, (int)($g['priority'] ?? 5))), 'title' => trim((string)($g['title'] ?? '新订单通知')), 'template' => (string)($g['template'] ?? ''),
            ]);
            $n = is_array($byKey['ntfy'] ?? null) ? $byKey['ntfy'] : [];
            $saveChannel('ntfy', [
                'key' => 'ntfy', 'type' => 'ntfy', 'name' => 'ntfy 推送（自建，安卓 App）',
                'enable' => !empty($n['enable']) ? 1 : 0,
                'server' => trim((string)($n['server'] ?? '')), 'topic' => trim((string)($n['topic'] ?? '')),
                'token' => trim((string)($n['token'] ?? '')), 'priority' => trim((string)($n['priority'] ?? 'high')),
                'tags' => trim((string)($n['tags'] ?? '')), 'title' => trim((string)($n['title'] ?? '新订单通知')), 'template' => (string)($n['template'] ?? ''),
            ]);
            $e = is_array($byKey['email'] ?? null) ? $byKey['email'] : [];
            $saveChannel('email', [
                'key' => 'email', 'type' => 'email', 'name' => '邮件推送（SMTP）',
                'enable' => !empty($e['enable']) ? 1 : 0,
                'host' => trim((string)($e['host'] ?? '')), 'port' => max(1, min(65535, (int)($e['port'] ?? 465))),
                'secure' => one_of((string)($e['secure'] ?? 'ssl'), ['ssl', 'tls', 'none'], 'ssl'),
                'user' => trim((string)($e['user'] ?? '')), 'pass' => (string)($e['pass'] ?? ''),
                'from' => trim((string)($e['from'] ?? '')), 'to' => trim((string)($e['to'] ?? '')),
                'from_name' => trim((string)($e['from_name'] ?? '')), 'title' => trim((string)($e['title'] ?? '新订单通知')), 'template' => (string)($e['template'] ?? ''),
            ]);
            $w = is_array($byKey['webhook'] ?? null) ? $byKey['webhook'] : [];
            $saveChannel('webhook', [
                'key' => 'webhook', 'type' => 'webhook', 'name' => '通用 Webhook（企业微信/钉钉/飞书/Bark/Gotify/PushMe）',
                'enable' => !empty($w['enable']) ? 1 : 0,
                'url' => trim((string)($w['url'] ?? '')), 'method' => ((string)($w['method'] ?? 'POST') === 'GET') ? 'GET' : 'POST',
                'content_type' => trim((string)($w['content_type'] ?? 'application/json')),
                'headers' => trim((string)($w['headers'] ?? '')), 'body_template' => (string)($w['body_template'] ?? ''), 'title' => trim((string)($w['title'] ?? '新订单通知')), 'template' => (string)($w['template'] ?? ''),
            ]);
            $ordered = [];
            foreach (['gotify', 'ntfy', 'email', 'webhook'] as $k) {
                if (isset($byKey[$k])) { $ordered[] = $byKey[$k]; unset($byKey[$k]); }
            }
            foreach ($byKey as $ch) $ordered[] = $ch;
            $cfg['push']['channels'] = $ordered;
            shop_config_save($cfg);
            api_ok($cfg['push']);
        }
        api_fail('请求方式不允许', 405, 405);
    }

    if ($route === 'shop/push/test' && $method === 'POST') {
        require_module('shop_push', 'edit');
        $in = api_input();
        $res = shop_push_send_test((string)($in['channel'] ?? ''));
        if (!empty($res['ok'])) api_ok($res);
        api_fail((string)($res['msg'] ?? '测试推送失败'));
    }

    if ($route === 'shop/push/process' && $method === 'POST') {
        require_module('shop_push', 'edit');
        $n = shop_push_process_queue(20, 25);
        api_ok(['sent' => (int)$n]);
    }

    if ($route === 'shop/push/logs' && $method === 'GET') {
        require_module('shop_push', 'view');
        $opts = [
            'q'       => (string)($_GET['q'] ?? ''),
            'result'  => (string)($_GET['result'] ?? ''),
            'channel' => (string)($_GET['channel'] ?? ''),
            'page'    => (int)($_GET['page'] ?? 1),
            'per'     => (int)($_GET['per'] ?? 20),
        ];
        $res = function_exists('shop_push_logs_list')
            ? shop_push_logs_list($opts)
            : ['total' => 0, 'rows' => [], 'page' => 1, 'pages' => 0, 'per' => 20];
        $res['log_count'] = function_exists('shop_push_log_count') ? shop_push_log_count() : (int)($res['total'] ?? 0);
        if (!user_can_edit_module('shop_push') && !empty($res['rows']) && is_array($res['rows'])) {
            foreach ($res['rows'] as &$lg) {
                $lg['order_no'] = mask_order_no((string)($lg['order_no'] ?? ''));
                $lg['response'] = mask_partial((string)($lg['response'] ?? ''), 10, 0);
            }
            unset($lg);
        }
        api_ok($res);
    }

    if ($route === 'shop/push/log/clear' && $method === 'POST') {
        require_module('shop_push', 'edit');
        $in = api_input();
        $days = (int)($in['days'] ?? 0);
        $n = shop_push_log_clear($days);
        api_ok([
            'cleared' => (int)$n,
            'message' => $days <= 0 ? '已清空全部推送记录（' . (int)$n . ' 条）' : '已清理 ' . $days . ' 天前的推送记录 ' . (int)$n . ' 条',
        ]);
    }

    /* ====================== 商城 · 商品 / 分类 ====================== */
    if ($route === 'shop/products' && $method === 'GET') {
        require_any_module(['shop_products', 'shop_categories'], 'view');
        $cfg = shop_config(true);
        api_ok([
            'products'   => array_values(is_array($cfg['products'] ?? null) ? $cfg['products'] : []),
            'categories' => array_values(is_array($cfg['categories'] ?? null) ? $cfg['categories'] : []),
        ]);
    }

    if ($route === 'shop/product/save' && $method === 'POST') {
        require_module('shop_products', 'edit');
        $in = api_input();
        $cfg = shop_config(true);
        $name = trim((string)($in['name'] ?? ''));
        if ($name === '') api_fail('商品名称不能为空');
        $priceRaw = $in['price'] ?? null;
        if (!is_numeric($priceRaw) || (float)$priceRaw < 0) {
            api_fail('商品价格不能为空，且不能为负数');
        }
        $stockRaw = $in['stock'] ?? -1;
        if ($stockRaw === '' || $stockRaw === null) $stockRaw = -1;
        $stockParsed = filter_var($stockRaw, FILTER_VALIDATE_INT);
        if ($stockParsed === false || $stockParsed < -1) {
            api_fail('库存只能填写 -1（不限）或非负整数');
        }
        $tags = [];
        $tagsIn = $in['tags'] ?? [];
        if (is_array($tagsIn)) {
            foreach ($tagsIn as $t) {
                $t = trim((string)$t);
                if ($t !== '') $tags[] = $t;
            }
        } else {
            foreach (preg_split('/[,，、]+/u', (string)$tagsIn) ?: [] as $t) {
                $t = trim($t);
                if ($t !== '') $tags[] = $t;
            }
        }
        $stock = (int)$stockParsed;
        $unit = trim((string)($in['unit'] ?? ''));
        if ($unit === '') $unit = '次';
        $item = [
            'id'            => trim((string)($in['id'] ?? '')),
            'name'          => mb_substr($name, 0, 120, 'UTF-8'),
            'category'      => trim((string)($in['category'] ?? '')),
            'tags'          => $tags,
            'desc'          => trim((string)($in['desc'] ?? '')),
            'image'         => trim((string)($in['image'] ?? '')),
            'icon'          => trim((string)($in['icon'] ?? '')),
            'price'         => round((float)$priceRaw, 2),
            'unit'          => $unit,
            'stock'         => $stock,
            'allow_now'     => !empty($in['allow_now']) ? 1 : 0,
            'allow_booking' => !empty($in['allow_booking']) ? 1 : 0,
            'status'        => !empty($in['status_on']) ? 'on' : 'off',
        ];
        $updated = false;
        if ($item['id'] !== '') {
            foreach ($cfg['products'] as $i => $p) {
                if ((string)($p['id'] ?? '') === $item['id']) {
                    $cfg['products'][$i] = $item;
                    $updated = true;
                    break;
                }
            }
        }
        if (!$updated) {
            if ($item['id'] === '') $item['id'] = shop_gen_id();
            $cfg['products'][] = $item;
        }
        shop_config_save($cfg);
        api_ok(['products' => array_values($cfg['products']), 'updated' => $updated]);
    }

    if ($route === 'shop/product/delete' && $method === 'POST') {
        require_module('shop_products', 'edit');
        $in = api_input();
        $cfg = shop_config(true);
        $did = (string)($in['id'] ?? '');
        $kept = [];
        $hit = false;
        foreach ($cfg['products'] as $p) {
            if ((string)($p['id'] ?? '') === $did) { $hit = true; continue; }
            $kept[] = $p;
        }
        if (!$hit) api_fail('商品不存在');
        $cfg['products'] = array_values($kept);
        shop_config_save($cfg);
        api_ok(['products' => $cfg['products']]);
    }

    if ($route === 'shop/product/move' && $method === 'POST') {
        require_module('shop_products', 'edit');
        $in = api_input();
        $cfg = shop_config(true);
        $mid = (string)($in['id'] ?? '');
        $dir = ((string)($in['dir'] ?? 'up') === 'down') ? 'down' : 'up';
        $idx = -1;
        foreach ($cfg['products'] as $i => $p) {
            if ((string)($p['id'] ?? '') === $mid) { $idx = $i; break; }
        }
        if ($idx >= 0) {
            $swap = ($dir === 'up') ? $idx - 1 : $idx + 1;
            if ($swap >= 0 && $swap < count($cfg['products'])) {
                $tmp = $cfg['products'][$swap];
                $cfg['products'][$swap] = $cfg['products'][$idx];
                $cfg['products'][$idx] = $tmp;
                shop_config_save($cfg);
            }
        }
        api_ok(['products' => array_values($cfg['products'])]);
    }

    if ($route === 'shop/category/save' && $method === 'POST') {
        require_module('shop_categories', 'edit');
        $in = api_input();
        $cfg = shop_config(true);
        $cats = is_array($cfg['categories']) ? $cfg['categories'] : [];
        $oldKey = trim((string)($in['old_key'] ?? ''));
        if ($oldKey !== '') {
            $newName = trim((string)($in['name'] ?? ''));
            if ($newName === '') api_fail('分类名称不能为空');
            $found = false;
            foreach ($cats as $i => $c) {
                if ((string)($c['key'] ?? '') === $oldKey) { $cats[$i]['name'] = $newName; $found = true; break; }
            }
            if (!$found) api_fail('分类不存在');
            $cfg['categories'] = array_values($cats);
            shop_config_save($cfg);
            api_ok(['categories' => $cfg['categories']]);
        }
        $newName = trim((string)($in['new_name'] ?? ''));
        if ($newName === '') api_fail('分类名称不能为空');
        $newKey = trim((string)($in['new_key'] ?? ''));
        if ($newKey === '' || !preg_match('/^[A-Za-z0-9_]{1,32}$/', $newKey)) {
            $newKey = 'cat_' . substr(md5($newName . microtime()), 0, 8);
        }
        foreach ($cats as $c) {
            if ((string)($c['key'] ?? '') === $newKey) api_fail('分类标识「' . $newKey . '」已存在');
        }
        $cats[] = ['key' => $newKey, 'name' => $newName];
        $cfg['categories'] = array_values($cats);
        shop_config_save($cfg);
        api_ok(['categories' => $cfg['categories']]);
    }

    if ($route === 'shop/category/delete' && $method === 'POST') {
        require_module('shop_categories', 'edit');
        $in = api_input();
        $cfg = shop_config(true);
        $dkey = (string)($in['key'] ?? '');
        $kept = [];
        $hit = false;
        foreach ((array)$cfg['categories'] as $c) {
            if ((string)($c['key'] ?? '') === $dkey) { $hit = true; continue; }
            $kept[] = $c;
        }
        if (!$hit) api_fail('分类不存在');
        $cfg['categories'] = array_values($kept);
        shop_config_save($cfg);
        api_ok(['categories' => $cfg['categories']]);
    }

    /* ====================== 商城 · 订单 ====================== */
    if ($route === 'shop/orders' && $method === 'GET') {
        require_module('shop_orders', 'view');
        $res = shop_order_list([
            'status' => (string)($_GET['status'] ?? 'all'),
            'q'      => (string)($_GET['q'] ?? ''),
            'page'   => (int)($_GET['page'] ?? 1),
            'per'    => (int)($_GET['per'] ?? 20),
        ]);
        $orderRows = $res['rows'] ?? [];
        if (!user_can_edit_module('shop_orders')) {
            foreach ($orderRows as &$o) {
                $o['order_no'] = mask_order_no((string)($o['order_no'] ?? ''));
                $o['customer_name'] = mask_account_name((string)($o['customer_name'] ?? ''));
                $o['wechat'] = mask_contact_value((string)($o['wechat'] ?? ''));
                $o['phone'] = mask_contact_value((string)($o['phone'] ?? ''));
                $o['pay_code'] = mask_partial((string)($o['pay_code'] ?? ''), 2, 0);
                $o['client_ip'] = mask_ip_value((string)($o['client_ip'] ?? ''));
                $o['remark'] = mask_partial((string)($o['remark'] ?? ''), 2, 0);
                $o['admin_note'] = mask_partial((string)($o['admin_note'] ?? ''), 2, 0);
                $o['verified_by'] = mask_account_name((string)($o['verified_by'] ?? ''));
                $o['ua'] = mask_partial((string)($o['ua'] ?? ''), 10, 0);
            }
            unset($o);
        }
        $stats = shop_order_stats();
        api_ok([
            'rows'  => $orderRows,
            'total' => $res['total'] ?? 0,
            'page'  => $res['page'] ?? 1,
            'pages' => $res['pages'] ?? 0,
            'per'   => $res['per'] ?? 20,
            'db_error' => $res['db_error'] ?? '',
            'stats' => $stats,
            'status_map' => shop_status_map(),
            'status_tabs' => shop_status_tabs(),
        ]);
    }

    if ($route === 'shop/orders/bulk' && $method === 'POST') {
        require_module('shop_orders', 'edit');
        $in = api_input();
        $nos = is_array($in['order_nos'] ?? null) ? $in['order_nos'] : [];
        $clean = [];
        foreach ($nos as $v) {
            if (is_string($v) && trim($v) !== '') $clean[] = trim($v);
        }
        if (!$clean) api_fail('请先勾选要处理的订单');
        $act = (string)($in['bulk_action'] ?? '');
        if ($act === 'delete') {
            sensitive_guard_all($in);
            if (approval_queue('order_bulk_delete', '批量删除订单（' . count($clean) . ' 条）', ['order_nos' => $clean])) {
                api_ok(['pending' => true, 'message' => '已提交审批，等待超级管理员审批后执行删除']);
            }
            $n = shop_order_delete_many($clean);
            api_ok(['affected' => (int)$n, 'message' => '已删除 ' . (int)$n . ' 条订单']);
        }
        if (in_array($act, ['paid', 'processing', 'completed', 'cancelled', 'payment_failed', 'refunded'], true)) {
            $n = 0;
            foreach ($clean as $no) {
                $r = shop_order_set_status($no, $act, ['verified_by' => (string)($_SESSION['username'] ?? '')]);
                if ($r === true) $n++;
            }
            api_ok(['affected' => $n, 'message' => '已将 ' . $n . ' 条订单更新为「' . shop_status_label($act) . '」']);
        }
        api_fail('未知的批量操作');
    }

    if ($route === 'shop/order/status' && $method === 'POST') {
        $u = require_module('shop_orders', 'edit');
        $in = api_input();
        $no = trim((string)($in['order_no'] ?? ''));
        $to = trim((string)($in['status'] ?? ''));
        if ($no === '') api_fail('订单号不能为空');
        $r = shop_order_set_status($no, $to, ['verified_by' => (string)($u['username'] ?? '')]);
        if ($r === true) api_ok(['order_no' => $no, 'status' => $to]);
        api_fail(is_string($r) && $r !== '' ? $r : '操作失败');
    }

    if ($route === 'shop/order/note' && $method === 'POST') {
        require_module('shop_orders', 'edit');
        $in = api_input();
        $no = trim((string)($in['order_no'] ?? ''));
        $note = mb_substr(trim((string)($in['admin_note'] ?? '')), 0, 500, 'UTF-8');
        if ($no === '') api_fail('订单号不能为空');
        if (!shop_order_get($no)) api_fail('订单不存在');
        $db = shop_db();
        if (!$db) api_fail(shop_db_unavailable_hint());
        $st = $db->prepare('UPDATE orders SET admin_note = ?, updated_at = ? WHERE order_no = ?');
        $st->execute([$note, date('Y-m-d H:i:s'), $no]);
        api_ok(['order_no' => $no, 'admin_note' => $note]);
    }

    if ($route === 'shop/order/delete' && $method === 'POST') {
        require_module('shop_orders', 'edit');
        $in = api_input();
        $no = trim((string)($in['order_no'] ?? ''));
        if ($no === '') api_fail('订单号不能为空');
        sensitive_guard_all($in);
        if (approval_queue('order_delete', '删除订单：' . $no, ['order_no' => $no])) {
            api_ok(['pending' => true, 'message' => '已提交审批，等待超级管理员审批后执行删除']);
        }
        if (!shop_order_delete($no)) api_fail('订单不存在或删除失败');
        api_ok(['order_no' => $no]);
    }

    if ($route === 'shop/orders/export' && $method === 'GET') {
        require_module('shop_orders', 'edit');
        $rows = shop_order_all((string)($_GET['status'] ?? 'all'), (string)($_GET['q'] ?? ''));
        $lines = ["订单号,状态,客户,微信,电话,商品,金额,下单时间,更新时间"];
        foreach ($rows as $o) {
            $cells = [
                (string)($o['order_no'] ?? ''), (string)($o['status_label'] ?? ''),
                (string)($o['customer_name'] ?? ''), (string)($o['wechat'] ?? ''), (string)($o['phone'] ?? ''),
                (string)($o['items_text'] ?? ''), (string)($o['amount'] ?? ''), (string)($o['created_at'] ?? ''), (string)($o['updated_at'] ?? ''),
            ];
            $lines[] = implode(',', array_map(function ($c) {
                $c = (string)$c;
                // 防止客户输入以 = + - @ 开头的内容在 Excel 中被当作公式执行
                if ($c !== '' && preg_match('/^[=+\-@\t\r]/', $c)) $c = "'" . $c;
                return '"' . str_replace('"', '""', $c) . '"';
            }, $cells));
        }
        api_ok(['filename' => 'orders-' . date('Ymd-His') . '.csv', 'content' => "\xEF\xBB\xBF" . implode("\r\n", $lines)]);
    }

    /* ====================== 商城 · 风控与清理 ====================== */
    if ($route === 'shop/security' && $method === 'GET') {
        require_module('shop_security', 'view');
        $limits = function_exists('shop_rl_scan') ? shop_rl_scan() : [];
        $pending = function_exists('shop_pending_by_ip') ? shop_pending_by_ip(86400, 1) : [];
        if (!user_can_edit_module('shop_security')) {
            foreach ($limits as &$li) {
                $li['ip'] = mask_ip_value((string)($li['ip'] ?? ''));
                $li['file'] = mask_partial((string)($li['file'] ?? ''), 4, 0);
            }
            unset($li);
            foreach ($pending as &$pi) {
                $pi['ip'] = mask_ip_value((string)($pi['ip'] ?? ''));
                $pi['first_at'] = mask_partial((string)($pi['first_at'] ?? ''), 4, 0);
            }
            unset($pi);
        }
        api_ok([
            'stats'        => shop_order_stats(),
            'limits'       => $limits,
            'pending'      => $pending,
            'expiredCount' => function_exists('shop_expired_count') ? shop_expired_count() : 0,
            'ipGeoEnabled' => !empty(shop_config(true)['privacy']['enable_ip_geo']),
        ]);
    }

    if ($route === 'shop/security/action' && $method === 'POST') {
        require_module('shop_security', 'edit');
        $in = api_input();
        $act = (string)($in['action'] ?? '');
        if ($act === 'set_ip_geo') {
            $enabled = !empty($in['enable']);
            $cfg = shop_config(true);
            if (!isset($cfg['privacy']) || !is_array($cfg['privacy'])) $cfg['privacy'] = [];
            $cfg['privacy']['enable_ip_geo'] = $enabled ? 1 : 0;
            if (!shop_config_save($cfg)) api_fail('保存设置失败，请检查 data 目录写入权限', 500, 500);
            api_ok([
                'enabled' => $enabled,
                'message' => $enabled
                    ? '已开启在线 IP 归属地查询；请确保隐私政策已告知第三方接收方，且仅在必要时使用旧后台查询'
                    : '已关闭在线 IP 归属地查询，不会向第三方发送客户 IP',
            ]);
        }
        if ($act === 'purge_expired') {
            $n = shop_order_purge_expired((int)($in['days'] ?? 7));
            api_ok(['affected' => $n, 'message' => '已清理 ' . $n . ' 条已失效订单']);
        }
        if ($act === 'purge_pending') {
            // 未传 minutes 时传 null，由 shop_order_expire_unpaid 读取后台配置的「未付款订单自动失效分钟数」
            $minutes = array_key_exists('minutes', $in) ? (int)$in['minutes'] : null;
            $n = shop_order_expire_unpaid($minutes);
            api_ok(['affected' => $n, 'message' => '已处理 ' . $n . ' 条超时未付款订单']);
        }
        if ($act === 'release_limit') {
            $ok = shop_rl_release_file((string)($in['file'] ?? ''));
            api_ok(['released' => $ok ? 1 : 0, 'message' => $ok ? '已解除该条限流' : '记录不存在']);
        }
        if ($act === 'release_all') {
            $n = shop_rl_release_all();
            api_ok(['released' => $n, 'message' => '已清空 ' . $n . ' 条限流记录']);
        }
        if ($act === 'delete_pending_ip') {
            $n = shop_order_delete_pending_by_ip((string)($in['ip'] ?? ''));
            api_ok(['affected' => $n, 'message' => '已删除该 IP ' . $n . ' 条未付款订单']);
        }
        if ($act === 'release_ip') {
            $n = shop_rl_release_ip((string)($in['ip'] ?? ''));
            api_ok(['released' => $n, 'message' => '已解除该 IP ' . $n . ' 条限流记录']);
        }
        api_fail('未知操作');
    }

    /* ====================== 商城 · 操作日志 ====================== */
    if ($route === 'shop/audit' && $method === 'GET') {
        require_module('shop_audit', 'view');
        $auditUser = audit_scope_user();
        $opts = [
            'action' => (string)($_GET['action'] ?? ''),
            'q'      => (string)($_GET['q'] ?? ''),
            'page'   => (int)($_GET['page'] ?? 1),
            'per'    => (int)($_GET['per'] ?? 30),
        ];
        if ($auditUser !== '') $opts['user'] = $auditUser;
        $res = shop_audit_list($opts);
        $auditRows = $res['rows'] ?? [];
        $auditReport = function_exists('shop_audit_report') ? shop_audit_report($auditUser) : [];
        if (!user_can_edit_module('shop_audit')) {
            foreach ($auditRows as &$ar) {
                $ar['user'] = mask_account_name((string)($ar['user'] ?? ''));
                $ar['ip'] = mask_ip_value((string)($ar['ip'] ?? ''));
                $ar['target'] = mask_partial((string)($ar['target'] ?? ''), 2, 0);
                $ar['detail'] = mask_partial((string)($ar['detail'] ?? ''), 2, 0);
            }
            unset($ar);
            if (!empty($auditReport['by_user']) && is_array($auditReport['by_user'])) {
                foreach ($auditReport['by_user'] as &$bu) {
                    $bu['user'] = mask_account_name((string)($bu['user'] ?? ''));
                }
                unset($bu);
            }
        }
        api_ok([
            'rows'    => $auditRows,
            'total'   => $res['total'] ?? 0,
            'page'    => $res['page'] ?? 1,
            'pages'   => $res['pages'] ?? 0,
            'counts'  => shop_audit_counts($auditUser),
            'labels'  => shop_audit_actions(),
            'report'  => $auditReport,
            'data_scope' => $auditUser === '' ? 'all' : 'self',
        ]);
    }

    if ($route === 'shop/audit/clear' && $method === 'POST') {
        require_module('shop_audit', 'edit');
        $in = api_input();
        $n = shop_audit_clear((int)($in['days'] ?? 30));
        api_ok(['cleared' => $n, 'message' => '已清理 ' . $n . ' 条日志']);
    }

    

/* ====================== 商城 · 完整备份/迁移 ====================== */
if ($route === 'shop/backup/export' && $method === 'GET') {
    require_module('shop_backup', 'view');
    $data = shop_backup_collect();
    if (empty($data['shop_db_base64'])) api_fail('导出订单数据库失败');
    shop_audit_add('backup_export', '商城完整备份', '导出配置、订单与上传图片');
    api_ok($data);
}
if ($route === 'shop/backup/import' && $method === 'POST') {
    require_module('shop_backup', 'edit');
    $in = api_input();
    $data = $in['data'] ?? $in;
    if (is_string($data)) $data = json_decode($data, true);
    $r = shop_backup_import_data($data);
    if (empty($r['ok'])) api_fail((string)($r['msg'] ?? '导入失败'));
    api_ok($r);
}
if ($route === 'shop/backup/import-legacy' && $method === 'POST') {
    require_module('shop_backup', 'edit');
    $in = api_input();
    $legacy = $in['legacy'] ?? $in;
    $r = shop_backup_import_legacy($legacy);
    if (empty($r['ok'])) api_fail((string)($r['msg'] ?? '导入失败'));
    api_ok($r);
}
/* ====================== 商城 · 微信 ClawBot 绑定 ====================== */
if ($route === 'shop/clawbot' && $method === 'GET') {
    require_module('shop_push', 'view');
    $c = clawbot_cfg();
    api_ok(['config' => $c, 'status' => clawbot_status()]);
}
if ($route === 'shop/clawbot' && ($method === 'PUT' || $method === 'POST')) {
    require_module('shop_push', 'edit');
    $in = api_input();
    if (isset($in['config']) && is_array($in['config'])) $in = $in['config'];
    $saved = clawbot_save_cfg($in);
    if ($saved === null) api_fail('保存 ClawBot 配置失败');
    shop_audit_add('shop_push_clawbot', '微信 ClawBot', '保存 ClawBot 桥接配置');
    api_ok(['config' => $saved, 'status' => clawbot_status()]);
}
if ($route === 'shop/clawbot/qr' && $method === 'POST') {
    require_module('shop_push', 'edit');
    $res = clawbot_qr();
    if (empty($res['ok'])) api_fail((string)($res['message'] ?? '获取二维码失败'));
    api_ok($res);
}
if ($route === 'shop/clawbot/status' && $method === 'GET') {
    require_module('shop_push', 'view');
    api_ok(clawbot_status());
}
if ($route === 'shop/clawbot/test' && $method === 'POST') {
    require_module('shop_push', 'edit');
    $res = shop_push_send_test('wechat_clawbot');
    if (!empty($res['ok'])) api_ok(['ok' => true, 'message' => (string)($res['msg'] ?? '测试消息已发送')]);
    api_fail((string)($res['msg'] ?? '测试消息发送失败'));
}
/* ====================== 商城 · 品牌外观 ====================== */
if ($route === 'shop/branding' && $method === 'GET') {
    $cfg = shop_config(true);
    $def = shop_default_config();
    $b = array_merge($def['branding'] ?? [], is_array($cfg['branding'] ?? null) ? $cfg['branding'] : []);
    api_ok($b);
}
if ($route === 'shop/branding' && ($method === 'PUT' || $method === 'POST')) {
    require_module('shop_branding', 'edit');
    $in = api_input();
    $cfg = shop_config(true);
    $b = is_array($cfg['branding'] ?? null) ? $cfg['branding'] : [];
    foreach (['logo_url', 'favicon_url', 'logo_dark_url'] as $k) {
        if (array_key_exists($k, $in)) {
            $v = trim((string)$in[$k]);
            if ($v === '' || preg_match('#^(https?://|/|\./)#i', $v)) $b[$k] = mb_substr($v, 0, 500, 'UTF-8');
        }
    }
    $b['updated_at'] = date('c');
    $cfg['branding'] = $b;
    shop_config_save($cfg);
    api_ok($b);
}
if ($route === 'shop/branding/upload' && $method === 'POST') {
    require_module('shop_branding', 'edit');
    $in = api_input();
    $kind = (string)($in['kind'] ?? 'logo');
    if (!in_array($kind, ['logo', 'favicon'], true)) api_fail('不支持的品牌图片类型');
    $dataUrl = (string)($in['data'] ?? '');
    if (!preg_match('#^data:image/(png|jpe?g|webp);base64,#i', $dataUrl)) api_fail('请选择 PNG / JPG / WEBP 图片');
    $raw = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
    if ($raw === false || strlen($raw) < 16) api_fail('图片数据无效');
    if (strlen($raw) > 5 * 1024 * 1024) api_fail('图片大小不能超过 5MB');
    $info = @getimagesizefromstring($raw);
    $mime = is_array($info) ? (string)($info['mime'] ?? '') : '';
    $map = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    if (!isset($map[$mime])) {
        if (function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) { $mime = (string)@finfo_buffer($fi, $raw); @finfo_close($fi); }
        }
    }
    if (!isset($map[$mime])) api_fail('仅支持 PNG / JPG / WEBP 图片');
    $dir = dirname(__DIR__, 2) . '/uploads/shop';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) api_fail('创建上传目录失败，请检查站点写入权限');
    $name = 'shop_branding_' . $kind . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $map[$mime];
    if (@file_put_contents($dir . '/' . $name, $raw) === false) api_fail('保存图片失败，请检查上传目录写入权限');
    @chmod($dir . '/' . $name, 0644);
    $url = '/uploads/shop/' . $name;
    $cfg = shop_config(true);
    $b = is_array($cfg['branding'] ?? null) ? $cfg['branding'] : [];
    if ($kind === 'logo') { $b['logo_url'] = $url; $b['logo_dark_url'] = $url; } else { $b['favicon_url'] = $url; }
    $b['updated_at'] = date('c');
    $cfg['branding'] = $b;
    shop_config_save($cfg);
    shop_audit_add('shop_branding_upload', $kind, '上传品牌图片');
    api_ok(array_merge(shop_default_config()['branding'], $b));
}
if ($route === 'shop/branding/reset' && $method === 'POST') {
    require_module('shop_branding', 'edit');
    $in = api_input(); $kind = (string)($in['kind'] ?? '');
    if (!in_array($kind, ['logo', 'favicon'], true)) api_fail('不支持的品牌图片类型');
    $cfg = shop_config(true); $b = is_array($cfg['branding'] ?? null) ? $cfg['branding'] : [];
    if ($kind === 'logo') { $b['logo_url'] = '/manage/logo.png'; $b['logo_dark_url'] = '/manage/logo.png'; }
    else { $b['favicon_url'] = '/manage/favicon.ico'; }
    $b['updated_at'] = date('c'); $cfg['branding'] = $b; shop_config_save($cfg);
    api_ok($b);
}
/* ====================== 商城 · 消息通知 ====================== */
if ($route === 'shop/notifications' && $method === 'GET') {
    require_module('shop_orders', 'view');
    $recent = []; $latest = '';
    try {
        $res = shop_order_list(['status' => 'all', 'q' => '', 'page' => 1, 'per' => 10]);
        foreach (($res['rows'] ?? []) as $o) {
            $recent[] = [
                'order_no' => (string)($o['order_no'] ?? ''),
                'customer' => (string)($o['customer_name'] ?? ''),
                'amount' => (float)($o['amount'] ?? 0),
                'status' => (string)($o['status'] ?? ''),
                'status_label' => (string)($o['status_label'] ?? ''),
                'created_at' => (string)($o['created_at'] ?? ''),
            ];
            if ($latest === '') $latest = (string)($o['created_at'] ?? '');
        }
    } catch (Throwable $e) {}
    api_ok(['recent_orders' => $recent, 'latest_order_at' => $latest, 'pending_submissions' => 0]);
}
if ($route === 'shop/notifications/history' && $method === 'GET') {
    require_module('shop_orders', 'view');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per = max(1, min(100, (int)($_GET['per'] ?? 20)));
    $q = trim((string)($_GET['q'] ?? ''));
    $res = shop_order_list(['status' => 'all', 'q' => $q, 'page' => $page, 'per' => $per]);
    $rows = [];
    foreach (($res['rows'] ?? []) as $o) {
        $rows[] = [
            'order_no' => (string)($o['order_no'] ?? ''),
            'customer' => (string)($o['customer_name'] ?? ''),
            'wechat' => (string)($o['wechat'] ?? ''),
            'phone' => (string)($o['phone'] ?? ''),
            'amount' => (float)($o['amount'] ?? 0),
            'status' => (string)($o['status'] ?? ''),
            'status_label' => (string)($o['status_label'] ?? ''),
            'created_at' => (string)($o['created_at'] ?? ''),
            'updated_at' => (string)($o['updated_at'] ?? ''),
            'items_text' => (string)($o['items_text'] ?? ''),
        ];
    }
    api_ok(['rows' => $rows, 'total' => (int)($res['total'] ?? 0), 'page' => (int)($res['page'] ?? 1), 'pages' => (int)($res['pages'] ?? 0), 'per' => (int)($res['per'] ?? $per), 'hidden_before' => '', 'db_error' => (string)($res['db_error'] ?? '')]);
}api_fail('接口不存在', 404, 404);
