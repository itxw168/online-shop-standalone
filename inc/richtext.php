<?php

/**
 * 商城文案清洗与安全渲染。
 *
 * 约定：
 * - 纯文本字段不接收 HTML，历史遗留的标签会转为可读文字；
 * - 富文本字段只保留少量语义标签，所有 style/class/data-* 属性都会丢弃；
 * - 前台输出富文本时仍需经过 shop_rich_sanitize()，不能直接 echo 后台提交的值。
 */
if (!defined('IN_SHOP')) {
    die('Access denied');
}

function shop_rich_allowed_tags() {
    return [
        'p', 'div', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del',
        'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote',
        'a', 'hr', 'code', 'pre', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'img',
    ];
}

function shop_rich_drop_tags() {
    // 这些元素没有可保留的正文语义，丢弃整棵子树。
    return ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'base', 'title', 'head', 'frame', 'frameset', 'applet'];
}

function shop_content_has_html($value) {
    if (!is_string($value) || strpos($value, '<') === false) {
        return false;
    }
    $void = 'br|hr|img|input|meta|link|base|embed|source|track|wbr|area|col';
    // 只有成对的标签、自闭合标签或真正的 HTML 空元素才按富文本处理。
    // 这样 “a<b 且 c>d”、"<support@example.com>" 等技术文案不会被误判成标签并吞字。
    if (preg_match('/<(' . $void . ')(?:\s[^>]*)?\/?>/i', $value) === 1) {
        return true;
    }
    if (preg_match('/<([a-z][a-z0-9-]*)\b[^>]*>.*<\/\1\s*>/is', $value) === 1) {
        return true;
    }
    return preg_match('/<[a-z][a-z0-9-]*\b[^>]*\/>/i', $value) === 1;
}

/**
 * 安全链接：允许 http(s)、mailto 和站内相对地址。
 * 对 javascript:/data:/vbscript: 以及协议相对地址一律返回空。
 */
function shop_rich_safe_url($url) {
    $url = trim((string)$url);
    if ($url === '') {
        return '';
    }
    // 浏览器解析 URL 时会忽略 ASCII 控制字符；校验前同样去掉，避免 'java\tscript:' 绕过。
    $probe = preg_replace('/[\x00-\x20\x7f]+/', '', $url);
    // 浏览器在特殊 URL 中会把反斜杠当作斜杠，\\evil.com 实际等于 //evil.com。
    $probe = str_replace('\\', '/', (string)$probe);
    if (!is_string($probe) || $probe === '' || strpos($probe, '//') === 0) {
        return '';
    }
    if (preg_match('/^(?:https?:\/\/|mailto:)/i', $probe) === 1) {
        return $url;
    }
    // 其它带协议的地址（javascript:、data:、vbscript:、file: 等）一律拒绝。
    if (preg_match('/^[a-z][a-z0-9+.\-]*:/i', $probe) === 1) {
        return '';
    }
    // 没有协议头的站内相对地址（./、../、/、#、contact.php?x=1）允许。
    return $url;
}

function shop_rich_safe_image_url($url) {
    $url = shop_rich_safe_url($url);
    if ($url === '' || preg_match('/^mailto:/i', $url) === 1) {
        return '';
    }
    return $url;
}

/**
 * 把 HTML 片段解析成 DOM；返回承载正文的根节点，解析失败返回 null。
 */
function shop_rich_dom_root($value) {
    if (!class_exists('DOMDocument')) {
        return null;
    }
    if (!mb_check_encoding($value, 'UTF-8')) {
        $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
    }

    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<!DOCTYPE html><html><head>'
        . '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'
        . '</head><body><div id="shop-rich-root">' . $value . '</div></body></html>';
    $ok = $dom->loadHTML($wrapped, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$ok) {
        return null;
    }

    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query('//*[@id="shop-rich-root"]');
    if (!$nodes || $nodes->length === 0) {
        return null;
    }
    return $nodes->item(0);
}

function shop_rich_escape_plain($text) {
    $escaped = htmlspecialchars((string)$text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return str_replace(["\r\n", "\r", "\n"], '<br>', $escaped);
}

/**
 * 把旧版/接口收到的纯文本 Markdown 转成 HTML。结果还会交给 DOM 白名单清洗，
 * 所以这里不依赖 Parsedown 的 HTML 过滤能力；所有脚本和事件属性仍会被剥离。
 */
function shop_markdown_to_html($value) {
    $text = trim(str_replace(["\r\n", "\r"], "\n", (string)$value));
    if ($text === '') {
        return '';
    }
    if (!class_exists('Parsedown')) {
        require_once __DIR__ . '/vendor/Parsedown.php';
    }
    if (!class_exists('Parsedown')) {
        return '';
    }
    // Parsedown 核心尚未实现的 GFM 任务列表，用安全字符显示勾选状态。
    $text = preg_replace_callback(
        '/^([ \t]*[-*+][ \t]+)\[([ xX])\]([ \t]+)/m',
        static function ($m) {
            return $m[1] . ($m[2] === ' ' ? '☐' : '☑') . ' ';
        },
        $text
    );
    try {
        $parser = new Parsedown();
        $parser->setBreaksEnabled(true);
        // 进入 Markdown 分支的内容已判定为不含受支持 HTML；原始尖括号应按文字
        // 保留（如 “a < b”“<mail@example.com>”），不能当作 HTML 注入。
        $parser->setMarkupEscaped(true);
        $parser->setUrlsLinked(true);
        $html = $parser->text((string)$text);
        return is_string($html) ? $html : '';
    } catch (Throwable $e) {
        return '';
    }
}

/**
 * 递归序列化：只输出白名单标签；未知标签只保留清洗后的子内容；
 * 白名单元素上的任何原始属性都不会被复制。
 */
function shop_rich_serialize_node($node) {
    if ($node instanceof DOMText) {
        return htmlspecialchars((string)$node->nodeValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    if (!($node instanceof DOMElement)) {
        return '';
    }

    $tag = strtolower($node->tagName);
    if (in_array($tag, shop_rich_drop_tags(), true)) {
        return '';
    }

    $children = '';
    foreach ($node->childNodes as $child) {
        $children .= shop_rich_serialize_node($child);
    }

    // p、标题和行内修饰只能包含行内内容。浏览器在 contenteditable 中粘贴整段
    // 富文本时可能留下 <h3><p>…</p></h3> 这类非法嵌套；遇到时去掉外层装饰，
    // 保留内部的段落/列表，避免前台出现无效 HTML 和错乱的行内样式。
    // 这里检查已经清洗过的子内容，连 <strong><div>…</div></strong> 这种
    // 通过行内标签夹带的块级元素也能一并拆平。
    if (in_array($tag, ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'strong', 'b', 'em', 'i', 'u', 's', 'del'], true)
        && preg_match('/<(?:p|div|ul|ol|li|h[1-6]|blockquote|pre|table|hr)(?:\s|\/?>)/i', $children) === 1) {
        return $children;
    }

    if ($tag === 'br') {
        return '<br>';
    }
    if ($tag === 'hr') {
        return '<hr>';
    }
    if ($tag === 'img') {
        $src = shop_rich_safe_image_url($node->getAttribute('src'));
        if ($src === '') {
            return '';
        }
        $src = preg_replace('/[\x00-\x1f\x7f]+/', '', $src);
        $alt = trim(preg_replace('/\s+/u', ' ', (string)$node->getAttribute('alt')));
        $alt = mb_substr($alt, 0, 200, 'UTF-8');
        return '<img src="' . htmlspecialchars((string)$src, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" alt="' . htmlspecialchars($alt, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '" loading="lazy" referrerpolicy="no-referrer">';
    }
    if ($tag === 'a') {
        $href = shop_rich_safe_url($node->getAttribute('href'));
        if ($href === '') {
            return $children;
        }
        $href = preg_replace('/[\x00-\x1f\x7f]+/', '', $href);
        $safeHref = htmlspecialchars((string)$href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<a href="' . $safeHref . '" target="_blank" rel="noopener noreferrer nofollow">' . $children . '</a>';
    }
    if (!in_array($tag, shop_rich_allowed_tags(), true)) {
        return $children;
    }
    if ($tag === 'p' || $tag === 'div' || in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
        // 空标题/空段落没有展示价值，但不影响正文内容。
        if (trim($children) === '' && strpos($children, '<br>') === false) {
            return '';
        }
    }
    return '<' . $tag . '>' . $children . '</' . $tag . '>';
}

/**
 * 富文本存储/输出统一入口：返回可直接插入 HTML 的黑白名单清洗结果。
 * 纯文本（没有任何标签）会保留换行并转义，兼容旧版未保存为 HTML 的文案。
 */
function shop_rich_sanitize($value) {
    $value = (string)$value;
    if (trim($value) === '') {
        return '';
    }
    $source = $value;
    if (!shop_content_has_html($value)) {
        $source = shop_markdown_to_html($value);
        if ($source === '') {
            return shop_rich_escape_plain(trim(str_replace(["\r\n", "\r"], "\n", $value)));
        }
    }
    $root = shop_rich_dom_root($source);
    if (!$root) {
        // 极少数没有 DOM 扩展的环境：宁可显示转义后的原文，也不输出未过滤 HTML。
        return shop_rich_escape_plain($value);
    }
    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= shop_rich_serialize_node($child);
    }
    return trim($out);
}

function shop_plain_extract_node($node, $multiline) {
    if ($node instanceof DOMText) {
        return (string)$node->nodeValue;
    }
    if (!($node instanceof DOMElement)) {
        return '';
    }
    $tag = strtolower($node->tagName);
    if (in_array($tag, shop_rich_drop_tags(), true)) {
        return '';
    }
    if ($tag === 'br') {
        return $multiline ? "\n" : ' ';
    }
    if ($tag === 'hr') {
        return $multiline ? "\n" : ' ';
    }

    $inner = '';
    foreach ($node->childNodes as $child) {
        $inner .= shop_plain_extract_node($child, $multiline);
    }
    if ($tag === 'td' || $tag === 'th') {
        return $inner . ' ';
    }
    $block = ['p', 'div', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'tr', 'ul', 'ol'];
    if (in_array($tag, $block, true)) {
        return $multiline ? "\n" . $inner . "\n" : ' ' . $inner . ' ';
    }
    return $inner;
}

/**
 * 纯字段转成显示用文本：去掉标签、解码实体并压缩空白。
 * 用于标题、按钮文案等明确不支持 HTML 的字段。
 */
function shop_plain_text($value, $multiline = false) {
    $value = (string)$value;
    if ($value === '') {
        return '';
    }
    $text = null;
    if (shop_content_has_html($value)) {
        $root = shop_rich_dom_root($value);
        if ($root) {
            $text = '';
            foreach ($root->childNodes as $child) {
                $text .= shop_plain_extract_node($child, $multiline);
            }
        }
    }
    if ($text === null) {
        // 没有标签时也做一次实体解码，避免旧数据中的 &amp; 等原样出现在标题里。
        $text = html_entity_decode($value, ENT_QUOTES | ENT_HTML401, 'UTF-8');
    }
    $text = str_replace(["\r\n", "\r", "\u{00A0}"], ["\n", "\n", ' '], $text);
    if (!$multiline) {
        return trim(preg_replace('/\s+/u', ' ', $text));
    }
    $lines = array_map(static function ($line) {
        return trim(preg_replace('/[ \t]+/u', ' ', $line));
    }, explode("\n", $text));
    return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines)));
}

/**
 * 统一规范化商城配置中的文本字段。shop_config() 读取时和 shop_config_save() 写入前都会调用。
 * 这样既能阻止新脏数据写入，也能让历史遗留的 HTML/Markdown 混入内容在读取时立即变成可展示内容。
 */
function shop_content_normalize_config(array $cfg) {
    $singlePlain = [
        'page_title', 'page_subtitle', 'brand_name', 'topbar_query', 'topbar_back',
        'footer_title', 'footer_link1_text', 'footer_link2_text',
    ];
    foreach ($singlePlain as $key) {
        if (array_key_exists($key, $cfg)) {
            $cfg[$key] = shop_plain_text($cfg[$key]);
        }
    }
    foreach (['announcement', 'footer_note'] as $key) {
        if (array_key_exists($key, $cfg)) {
            $cfg[$key] = shop_rich_sanitize($cfg[$key]);
        }
    }

    if (isset($cfg['pay']) && is_array($cfg['pay'])) {
        if (array_key_exists('tips', $cfg['pay'])) {
            $cfg['pay']['tips'] = shop_rich_sanitize($cfg['pay']['tips']);
        }
        foreach (['qr_tip', 'payee_name', 'contact_admin_text'] as $key) {
            if (array_key_exists($key, $cfg['pay'])) {
                $cfg['pay'][$key] = shop_plain_text($cfg['pay'][$key]);
            }
        }
    }
    if (isset($cfg['form']) && is_array($cfg['form']) && array_key_exists('notice', $cfg['form'])) {
        $cfg['form']['notice'] = shop_rich_sanitize($cfg['form']['notice']);
    }
    if (isset($cfg['query']) && is_array($cfg['query'])) {
        if (array_key_exists('page_title', $cfg['query'])) {
            $cfg['query']['page_title'] = shop_plain_text($cfg['query']['page_title']);
        }
        if (array_key_exists('page_tip', $cfg['query'])) {
            $cfg['query']['page_tip'] = shop_rich_sanitize($cfg['query']['page_tip']);
        }
    }
    if (isset($cfg['legal']) && is_array($cfg['legal'])) {
        foreach (['privacy_title', 'terms_title'] as $key) {
            if (array_key_exists($key, $cfg['legal'])) {
                $cfg['legal'][$key] = shop_plain_text($cfg['legal'][$key]);
            }
        }
        foreach (['privacy_content', 'terms_content'] as $key) {
            if (array_key_exists($key, $cfg['legal'])) {
                $cfg['legal'][$key] = shop_rich_sanitize($cfg['legal'][$key]);
            }
        }
    }

    if (isset($cfg['contact']) && is_array($cfg['contact'])) {
        foreach (['owner_name', 'title', 'subtitle', 'wechat', 'qq', 'phone', 'email', 'work_hours', 'qr_tip', 'douyin_id'] as $key) {
            if (array_key_exists($key, $cfg['contact'])) {
                $cfg['contact'][$key] = shop_plain_text($cfg['contact'][$key]);
            }
        }
        foreach (['notice', 'extra', 'footer_note'] as $key) {
            if (array_key_exists($key, $cfg['contact'])) {
                $cfg['contact'][$key] = shop_plain_text($cfg['contact'][$key], true);
            }
        }
    }

    if (isset($cfg['categories']) && is_array($cfg['categories'])) {
        foreach ($cfg['categories'] as $i => $cat) {
            if (!is_array($cat)) continue;
            if (array_key_exists('name', $cat)) $cfg['categories'][$i]['name'] = shop_plain_text($cat['name']);
            if (array_key_exists('desc', $cat)) $cfg['categories'][$i]['desc'] = shop_plain_text($cat['desc'], true);
        }
    }

    if (isset($cfg['products']) && is_array($cfg['products'])) {
        foreach ($cfg['products'] as $i => $product) {
            if (!is_array($product)) continue;
            foreach (['name', 'unit', 'icon'] as $key) {
                if (array_key_exists($key, $product)) {
                    $cfg['products'][$i][$key] = shop_plain_text($product[$key]);
                }
            }
            if (isset($product['tags']) && is_array($product['tags'])) {
                foreach ($product['tags'] as $j => $tag) {
                    $cfg['products'][$i]['tags'][$j] = shop_plain_text($tag);
                }
            }
            if (array_key_exists('desc', $product)) {
                $cfg['products'][$i]['desc'] = shop_rich_sanitize($product['desc']);
            }
        }
    }
    return $cfg;
}
