<?php

/**
 * 隐私政策 / 用户协议：默认文本、后台配置与前台展示。
 * 默认正文使用下列占位符，由当前站点配置替换：
 * {{operator}} 经营者名称、{{brand}} 品牌名、{{contact}} 联系方式、
 * {{expire_days}} 已失效订单保留天数。
 */

function shop_legal_default_privacy_html() {
    return <<<'HTML'
<p>本商城由 <strong>{{operator}}</strong> 独立运营。我们重视您的个人信息和隐私，本政策说明在本商城下单、查询和联系时，我们会处理哪些信息、用于什么目的以及您如何行使权利。<strong>本商城是部署在经营者自有设备上的自托管工具，不设作者侧账号系统，作者不会主动收集您的订单数据。</strong></p>
<div class="notice">演示站点中的商品、价格、收款码和联系方式均为虚构数据，仅用于功能演示，请勿真实付款或提交真实个人信息。</div>
<h2>一、我们处理的信息</h2>
<ul>
<li><strong>您主动填写的信息：</strong>称呼、手机号、微信号、预约日期与时段、备注，以及您选择的商品、数量、金额和付款方式。</li>
<li><strong>自动记录的信息：</strong>为使订单可核对、防刷和排查故障，系统会记录下单时的 IP 地址、浏览器 User-Agent、下单/更新时间和操作日志。</li>
<li><strong>保存在您浏览器中的信息：</strong>本机最近下单的订单号、主题偏好，用于自动填入订单号和保持显示设置；这些信息只保存在当前浏览器，不会自动同步到其他设备。清理浏览器数据后需重新输入订单号。</li>
<li><strong>一般不会收集：</strong>我们不要求创建账号，不收集银行卡号、支付密码或身份证信息。扫码付款由您选择的微信/支付宝完成，本商城只提供收款码并记录“已付款”标记与人工核对结果。</li>
</ul>
<h2>二、使用目的与依据</h2>
<p>上述信息用于完成商品/服务下单、安排联系和服务、核对到账、提供订单查询、防范恶意提交和重复占单、保留交易与操作记录，以及响应用户的查询、更正、删除请求。处理依据包括履行交易所必需、您的同意以及经营者履行法定义务或维护系统安全所必需。</p>
<h2>三、保存地点和期限</h2>
<p>订单数据库、配置、上传图片和可选备份保存在部署本商城的服务器/NAS 本地目录中。商品等站点配置在本地加密存储；订单数据库和您导出的备份为便于管理和恢复，可能以明文形式保存，请仅存放在受控设备并限制访问权限。</p>
<p>已失效未付款订单默认保留 {{expire_days}} 天后可由经营者清理；其他订单和操作日志由经营者按其业务、税务和争议处理需要保留，并可在后台主动删除或清理。备份由经营者自行管理保存期限。浏览器本机订单号记录最多保留最近 20 条，可由您清理浏览器数据。</p>
<h2>四、共享、委托处理与第三方</h2>
<ul>
<li>经营者不会将您的信息出售给第三方。除法律法规要求或保护合法权益所必需外，不会向无关第三方提供。</li>
<li><strong>消息推送（默认关闭，需经营者主动配置）：</strong>若经营者启用 ClawBot、Gotify、ntfy、SMTP 邮件或 Webhook 通知，订单号、商品、金额、称呼、微信、电话、备注及状态等订单内容会发送到经营者选择的对应服务商。接收方名称、地址、保存期限由经营者在配置该服务时确定，您可向经营者询问。</li>
<li><strong>IP 归属地（默认关闭）：</strong>仅在部署者显式启用该可选功能并使用旧后台查看订单时，系统才会把被查询的 IP 地址提交给外部 IP 归属地查询服务，以展示大致地区。该功能不是完成交易所必需，默认不启用；若经营者开启，应事先履行告知义务。</li>
<li><strong>支付渠道：</strong>扫码付款发生在微信/支付宝等支付服务中，其个人信息处理适用对应支付机构的政策。本商城不接收您的支付账户密码。</li>
</ul>
<h2>五、安全与跨境</h2>
<p>我们采用访问口令、会话校验、接口限流、上传类型限制、后台 CSRF 校验和敏感目录访问限制等措施。互联网传输和本地存储不存在绝对安全，请使用 HTTPS、强密码并限制数据访问。经营者选择境外推送/IP 服务时，应自行确认适用的跨境传输告知、单独同意和安全评估要求。</p>
<h2>六、您的权利</h2>
<p>您有权查阅、复制、更正、补充、删除您的个人信息，撤回同意或要求解释处理规则。您可以通过本页联系方式联系经营者提出请求；为保护订单安全，经营者可能要求核验下单联系方式及订单信息。对于与订单无关的请求、未成年人保护、投诉和建议也可通过该方式联系。我们将在法律规定期限内处理。</p>
<h2>七、变化与联系方式</h2>
<p>经营者可能根据功能或法律要求更新本政策，更新后会在本页面发布。当前经营者：<strong>{{operator}}</strong>。联系渠道：{{contact}}。</p>
HTML;
}

function shop_legal_default_terms_html() {
    return <<<'HTML'
<p>欢迎使用 <strong>{{brand}}</strong>。本商城由 <strong>{{operator}}</strong> 独立运营，是在经营者自有设备上部署的自托管下单工具。您在本商城下单即表示已阅读、理解并同意本协议与《隐私政策》。</p>
<div class="notice">演示站点仅用于功能展示，商品、价格、联系方式、收款码均不可用于真实交易。</div>
<h2>一、服务内容与角色</h2>
<p>本商城提供商品展示、自助下单、预约时段选择、付款备注码、人工核对和订单查询等软件功能。商品/服务的提供者、价格、交付、退款、售后、发票和税务责任由经营者承担；本程序的作者仅提供开源软件，不是交易一方，也不参与经营者与您的交易。</p>
<h2>二、下单、预约与付款</h2>
<ul>
<li>您应如实填写称呼和可用联系方式，并至少提供手机号或微信号以便核对订单。请勿冒用他人信息或恶意提交。</li>
<li>提交订单后系统会生成订单号。订单号与本机最近订单记录只保存在当前浏览器，请妥善截图/记录；清除浏览器数据后需手动输入订单号并使用下单时填写的手机号或微信号查询。</li>
<li>预约日历和时段由经营者配置，提交预约不等于经营者已确认可用于履约；如时段不可用，经营者将与您联系协商。</li>
<li><strong>本商城不提供在线支付、代收代付或资金托管。</strong>页面展示的微信/支付宝收款码由经营者提供，请自行核对收款人和金额，切勿向演示码付款。付款备注码用于人工匹配，未填写或填错可能导致无法及时确认。</li>
<li>点击“已完成扫码支付”仅表示您提交了付款待核查信息，最终到账以经营者人工核对为准；请勿重复付款，如有疑问请联系经营者。</li>
</ul>
<h2>三、查询与信息安全</h2>
<p>订单查询需同时提供订单号和下单时填写的手机号或微信号。请勿将订单号和联系方式随意提供给无关人员，使用共用设备后请清理浏览器记录。经营者只应按业务所需使用和保管订单信息，并采取强密码、HTTPS、限制后台访问等措施。</p>
<h2>四、禁止行为</h2>
<p>不得利用本商城提交虚假订单、恶意占单、刷接口、投递违法或侵权内容、攻击系统、冒用他人联系方式或实施其他违反法律法规、公序良俗的行为。经营者可对异常订单进行核实、取消、限制操作或依法处理。</p>
<h2>五、知识产权、责任限制与变更</h2>
<p>本软件按现状提供。经营者应自行保障商品合法、信息真实、按时交付和履行售后义务。因网络、设备、第三方支付/推送服务、不可抗力或您填写信息错误造成的延迟或损失，由相关责任方依法承担。开源软件不保证绝对无缺陷；经营者可在合法范围内调整功能、价格和服务规则，并应以页面公告或适当方式告知。</p>
<h2>六、争议与联系</h2>
<p>您与经营者之间的交易争议由双方依法协商解决。当前经营者：<strong>{{operator}}</strong>。联系渠道：{{contact}}。隐私政策为 <a href="./privacy.php">《隐私政策》</a>。</p>
HTML;
}

function shop_legal_defaults() {
    return [
        'privacy_enabled'       => 1,
        'terms_enabled'         => 1,
        'show_frontend_footer'  => 1,
        'show_admin_footer'     => 1,
        'privacy_title'         => '隐私政策',
        'terms_title'           => '用户协议',
        'privacy_content'       => '',
        'terms_content'         => '',
        'updated_at'            => '2026-12-24',
    ];
}

function shop_legal_default_content($doc) {
    return $doc === 'terms' ? shop_legal_default_terms_html() : shop_legal_default_privacy_html();
}

function shop_legal_settings($cfg) {
    $def = shop_legal_defaults();
    $raw = isset($cfg['legal']) && is_array($cfg['legal']) ? $cfg['legal'] : [];
    $out = [];
    foreach (['privacy_enabled', 'terms_enabled', 'show_frontend_footer', 'show_admin_footer'] as $k) {
        $out[$k] = array_key_exists($k, $raw) ? (int)(!empty($raw[$k])) : (int)$def[$k];
    }
    foreach (['privacy_title' => 'privacy', 'terms_title' => 'terms'] as $key => $doc) {
        $title = trim((string)($raw[$key] ?? ''));
        $out[$key] = $title !== '' ? $title : $def[$key];
    }
    foreach (['privacy_content', 'terms_content'] as $key) {
        $out[$key] = (string)($raw[$key] ?? '');
    }
    $out['updated_at'] = trim((string)($raw['updated_at'] ?? '')) !== '' ? (string)$raw['updated_at'] : $def['updated_at'];
    return $out;
}

function shop_legal_apply_placeholders($html, $cfg) {
    $c = is_array($cfg['contact'] ?? null) ? $cfg['contact'] : [];
    $brand = trim((string)($cfg['brand_name'] ?? '')) !== '' ? (string)$cfg['brand_name'] : '在线商城';
    $operator = trim((string)($c['owner_name'] ?? '')) !== '' ? trim((string)$c['owner_name']) : $brand;
    $contactBits = [];
    foreach ([['wechat', '微信'], ['phone', '电话'], ['email', '邮箱']] as $pair) {
        $v = trim((string)($c[$pair[0]] ?? ''));
        if ($v !== '') $contactBits[] = $pair[1] . '：' . $v;
    }
    $h = static function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
    $contact = $contactBits ? $h(implode('；', $contactBits)) : '<a href="./contact.php">查看联系方式页</a>';
    return strtr((string)$html, [
        '{{operator}}' => $h($operator),
        '{{brand}}' => $h($brand),
        '{{contact}}' => $contact,
        '{{expire_days}}' => (string)(int)($cfg['pay']['expired_keep_days'] ?? 7),
    ]);
}

function shop_legal_effective_content($doc, $cfg) {
    $settings = shop_legal_settings($cfg);
    $raw = (string)($settings[$doc . '_content'] ?? '');
    $template = trim($raw) !== '' ? shop_rich_sanitize($raw) : shop_legal_default_content($doc);
    return shop_legal_apply_placeholders($template, $cfg);
}

function shop_legal_footer_items($cfg, $where = 'front') {
    $settings = shop_legal_settings($cfg);
    $scopeKey = $where === 'admin' ? 'show_admin_footer' : 'show_frontend_footer';
    if (empty($settings[$scopeKey])) return [];
    $prefix = $where === 'admin' ? '/' : './';
    $items = [];
    foreach (['privacy', 'terms'] as $doc) {
        if (empty($settings[$doc . '_enabled'])) continue;
        $items[] = ['doc' => $doc, 'title' => (string)$settings[$doc . '_title'], 'href' => $prefix . $doc . '.php'];
    }
    return $items;
}

function shop_legal_admin_payload($cfg) {
    $out = shop_legal_settings($cfg);
    foreach (['privacy', 'terms'] as $doc) {
        $key = $doc . '_content';
        $out[$key . '_is_default'] = trim((string)$out[$key]) === '';
        if ($out[$key . '_is_default']) $out[$key] = shop_legal_default_content($doc);
        $out['default_' . $key] = shop_legal_default_content($doc);
    }
    return $out;
}
