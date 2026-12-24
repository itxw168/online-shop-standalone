<?php
if (!defined('IN_SHOP_CLAWBOT')) { http_response_code(403); exit; }

/** ClawBot（通过 weixin-clawbot-bridge 等桥接服务）配置与请求代理。 */
function clawbot_cfg() {
    $cfg = shop_config(true);
    $c = $cfg['push']['clawbot'] ?? [];
    return array_merge([
        'enable' => 0,
        'bridge_url' => 'http://clawbot:3200',
        'to' => '',
        'token' => '',
        'title' => '新订单通知',
        'include_title' => 0,
        'template' => "🛒 {event_label}\n订单号：{order_no}\n备注码：{pay_code}\n商品：{items}\n金额：￥{amount}\n称呼：{name}\n微信：{wechat}\n电话：{phone}\n类型：{mode}\n预约：{book_time}\n备注：{remark}\n状态：{status}\n时间：{created_at}",
    ], is_array($c) ? $c : []);
}

function clawbot_save_cfg($in) {
    if (!is_array($in)) $in = [];
    $cfg = shop_config(true);
    if (!isset($cfg['push']) || !is_array($cfg['push'])) $cfg['push'] = [];
    $old = clawbot_cfg();
    $url = trim((string)($in['bridge_url'] ?? $old['bridge_url']));
    if ($url !== '' && !preg_match('#^https?://#i', $url)) $url = 'http://' . $url;
    $url = rtrim($url, '/');
    $to = trim((string)($in['to'] ?? $old['to']));
    $token = trim((string)($in['token'] ?? $old['token']));
    if (isset($in['enable'])) $enable = !empty($in['enable']) ? 1 : 0; else $enable = !empty($old['enable']) ? 1 : 0;
    $title = trim((string)($in['title'] ?? $old['title']));
    $template = array_key_exists('template', $in) ? (string)$in['template'] : (string)($old['template'] ?? '');
    if (trim($template) === '') $template = (string)($old['template'] ?? '');
    $includeTitle = array_key_exists('include_title', $in) ? (!empty($in['include_title']) ? 1 : 0) : (!empty($old['include_title']) ? 1 : 0);
    $cfg['push']['clawbot'] = [
        'enable' => $enable,
        'bridge_url' => mb_substr($url, 0, 500, 'UTF-8'),
        'to' => mb_substr($to, 0, 200, 'UTF-8'),
        'token' => mb_substr($token, 0, 500, 'UTF-8'),
        'title' => $title !== '' ? mb_substr($title, 0, 120, 'UTF-8') : '新订单通知',
        'include_title' => $includeTitle,
        'template' => mb_substr($template, 0, 20000, 'UTF-8'),
    ];
    $ok = shop_config_save($cfg);
    return $ok ? $cfg['push']['clawbot'] : null;
}

function clawbot_bridge($method, $path, $payload = null) {
    $c = clawbot_cfg();
    $base = rtrim((string)($c['bridge_url'] ?? ''), '/');
    if ($base === '') return ['ok' => false, 'http' => 0, 'json' => null, 'error' => 'ClawBot 桥接服务地址未设置'];
    if (!preg_match('#^https?://#i', $base)) $base = 'http://' . $base;
    $url = $base . '/' . ltrim($path, '/');
    $headers = ['Content-Type: application/json; charset=UTF-8'];
    $token = trim((string)($c['token'] ?? ''));
    if ($token !== '') $headers[] = 'Authorization: Bearer ' . $token;
    $body = $payload === null ? '' : json_encode($payload, JSON_UNESCAPED_UNICODE);
    $r = shop_push_http($url, $method, $body, $headers, 10);
    $j = json_decode((string)($r['body'] ?? ''), true);
    $ok = !empty($r['ok']);
    $error = '';
    if (!$ok) $error = (string)($r['error'] ?: '桥接服务请求失败');
    if (is_array($j) && !empty($j['error'])) { $ok = false; $error = (string)$j['error']; }
    return ['ok' => $ok, 'http' => (int)($r['code'] ?? 0), 'json' => is_array($j) ? $j : null, 'data' => (is_array($j) ? ($j['data'] ?? $j) : null), 'error' => $error];
}

function clawbot_qr() {
    $r = clawbot_bridge('POST', '/api/login/qr', []);
    if (!$r['ok']) return ['ok' => false, 'message' => $r['error'] ?: '获取绑定二维码失败'];
    $d = $r['data'] ?? [];
    $url = (string)($d['url'] ?? $d['img'] ?? $d['qrcode_url'] ?? '');
    if ($url === '') return ['ok' => false, 'message' => '桥接服务没有返回二维码地址'];
    return ['ok' => true, 'url' => $url, 'img' => (string)($d['img'] ?? $url), 'message' => (string)($d['message'] ?? '请使用微信扫码绑定'), 'sessionKey' => (string)($d['sessionKey'] ?? '')];
}

function clawbot_status() {
    $status = clawbot_bridge('GET', '/api/status');
    $login = clawbot_bridge('GET', '/api/login/status');
    $accounts = clawbot_bridge('GET', '/api/account');
    $sd = $status['data'] ?? [];
    $ld = $login['data'] ?? [];
    $ad = $accounts['data'] ?? [];
    $list = [];
    if (is_array($ad)) {
        foreach ($ad as $a) {
            if (!is_array($a)) continue;
            $list[] = [
                'id' => (string)($a['id'] ?? ''),
                'status' => (string)($a['status'] ?? ''),
                'userId' => (string)($a['userId'] ?? ''),
            ];
        }
    }
    return [
        'ok' => (bool)($status['ok'] || $login['ok'] || $accounts['ok']),
        'reachable' => (bool)$status['ok'],
        'phase' => (string)($ld['phase'] ?? 'idle'),
        'connected' => !empty($sd['connected']),
        'accounts' => $list,
        'adapter' => (string)($sd['adapter'] ?? ''),
        'message' => !$status['ok'] ? ($status['error'] ?: '桥接服务不可达') : '',
    ];
}
