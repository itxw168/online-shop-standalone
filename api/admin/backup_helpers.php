<?php
if (!defined('IN_SHOP_BACKUP')) { http_response_code(403); exit; }
/** 独立商城完整备份/迁移辅助函数。仅由 api/admin/index.php 引入。 */

function shop_backup_root() { return dirname(__DIR__, 2); }

function shop_backup_temp_file($prefix = 'shopbak_') {
    $f = tempnam(sys_get_temp_dir(), $prefix);
    return $f === false ? '' : $f;
}

function shop_backup_snapshot_db() {
    $db = shop_db();
    if (!$db) return '';
    $tmp = shop_backup_temp_file('shopbak_db_');
    if ($tmp === '') return '';
    @unlink($tmp);
    try {
        try { $db->exec('PRAGMA wal_checkpoint(TRUNCATE)'); } catch (Throwable $e) {}
        $db->exec('VACUUM INTO ' . $db->quote($tmp));
        $bytes = @file_get_contents($tmp);
        @unlink($tmp);
        return is_string($bytes) ? $bytes : '';
    } catch (Throwable $e) {
        @unlink($tmp);
        return '';
    }
}

function shop_backup_collect() {
    $dbBytes = shop_backup_snapshot_db();
    $uploads = [];
    $dir = shop_backup_root() . '/uploads/shop';
    if (is_dir($dir)) {
        foreach ((array)glob($dir . '/*') as $f) {
            if (is_file($f)) $uploads[basename($f)] = base64_encode((string)@file_get_contents($f));
        }
    }
    $acct = admin_account_get();
    return [
        'format' => 'online-shop-backup',
        'schema' => 1,
        'app' => 'online-shop',
        'version' => defined('SHOP_VERSION') ? SHOP_VERSION : 'unknown',
        'exported_at' => date('c'),
        'config' => shop_config(true),
        'shop_db_base64' => base64_encode($dbBytes),
        'account' => [
            'user' => (string)$acct['user'],
            'hash' => (string)$acct['hash'],
            'nickname' => (string)($acct['nickname'] ?? ''),
        ],
        'uploads' => $uploads,
    ];
}

function shop_backup_save_preimport() {
    $dir = SHOP_DATA_DIR . '/backups';
    if (!is_dir($dir)) @mkdir($dir, 0700, true);
    $data = shop_backup_collect();
    $name = 'preimport-' . date('Ymd-His') . '.shopbak.json';
    $file = $dir . '/' . $name;
    $ok = @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    if ($ok !== false) @chmod($file, 0600);
    return $ok === false ? '' : $name;
}

function shop_backup_valid_sqlite($bytes) {
    return is_string($bytes) && strlen($bytes) > 100 && substr($bytes, 0, 16) === "SQLite format 3\0";
}

function shop_backup_copy_db($bytes) {
    if (!shop_backup_valid_sqlite($bytes)) return false;
    $tmp = shop_backup_temp_file('shopimp_');
    if ($tmp === '') return false;
    if (@file_put_contents($tmp, $bytes) === false) return false;
    $imp = null;
    try {
        $imp = new PDO('sqlite:' . $tmp);
        $imp->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $check = (string)$imp->query('PRAGMA integrity_check')->fetchColumn();
        if (strtolower($check) !== 'ok') {
            $imp = null;
            @unlink($tmp);
            return false;
        }
        $db = shop_db();
        if (!$db) { $imp = null; @unlink($tmp); return false; }
        $db->exec('ATTACH DATABASE ' . $db->quote($tmp) . ' AS imp');
        $db->beginTransaction();
        foreach (['orders', 'push_queue', 'push_log', 'audit_log'] as $table) {
            $exists = (int)$imp->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name=" . $imp->quote($table))->fetchColumn();
            if (!$exists) continue;
            $impCols = $imp->query('PRAGMA table_info("' . $table . '")')->fetchAll(PDO::FETCH_COLUMN, 1);
            $mainCols = $db->query('PRAGMA main.table_info("' . $table . '")')->fetchAll(PDO::FETCH_COLUMN, 1);
            $cols = array_values(array_intersect($mainCols, $impCols));
            if (!$cols) continue;
            $list = implode(',', array_map(function ($c) { return '"' . str_replace('"', '""', $c) . '"'; }, $cols));
            $db->exec('DELETE FROM main."' . $table . '"');
            $db->exec('INSERT INTO main."' . $table . '" (' . $list . ') SELECT ' . $list . ' FROM imp."' . $table . '"');
        }
        $db->commit();
        $db->exec('DETACH DATABASE imp');
        $imp = null;
        @unlink($tmp);
        return true;
    } catch (Throwable $e) {
        try {
            if (isset($db) && $db instanceof PDO) {
                if ($db->inTransaction()) $db->rollBack();
                try { $db->exec('DETACH DATABASE imp'); } catch (Throwable $e2) {}
            }
        } catch (Throwable $e3) {}
        $imp = null;
        @unlink($tmp);
        error_log('[shop] backup import db failed: ' . $e->getMessage());
        return false;
    }
}

function shop_backup_apply_uploads($uploads, $strict = true) {
    if (!is_array($uploads)) return 0;
    $dir = shop_backup_root() . '/uploads/shop';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return 0;
    $n = 0;
    foreach ($uploads as $name => $b64) {
        if (!is_string($name) && is_array($b64) && isset($b64['name'])) {
            $name = (string)$b64['name'];
            $b64 = (string)($b64['data'] ?? '');
        }
        if (!is_string($name) || !is_string($b64)) continue;
        $name = basename($name);
        $pattern = $strict
            ? '/^shop_[A-Za-z0-9_.-]+\.(png|jpe?g|gif|webp)$/i'
            : '/^[A-Za-z0-9_.-]+\.(png|jpe?g|gif|webp)$/i';
        if (!preg_match($pattern, $name)) continue;
        $raw = base64_decode($b64, true);
        if ($raw === false || strlen($raw) < 8 || strlen($raw) > 8 * 1024 * 1024) continue;
        if (@file_put_contents($dir . '/' . $name, $raw) !== false) {
            @chmod($dir . '/' . $name, 0644);
            $n++;
        }
    }
    return $n;
}

function shop_backup_apply_account($acct) {
    if (!is_array($acct)) return false;
    $u = trim((string)($acct['user'] ?? ''));
    $h = (string)($acct['hash'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_-]{2,32}$/', $u) || strlen($h) < 20) return false;
    $nick = trim((string)($acct['nickname'] ?? ''));
    if (mb_strlen($nick, 'UTF-8') > 30) $nick = mb_substr($nick, 0, 30, 'UTF-8');
    // 恢复账号后递增会话版本，使旧密码/旧 Cookie 签发的后台会话统一失效。
    $current = admin_account_get();
    $nextVersion = (int)($current['auth_version'] ?? 1) + 1;
    return account_save(['user' => $u, 'hash' => $h, 'nickname' => $nick, 'auth_version' => $nextVersion]);
}

function shop_backup_import_data($data) {
    if (!is_array($data) || ($data['format'] ?? '') !== 'online-shop-backup') {
        return ['ok' => false, 'msg' => '备份格式不正确'];
    }
    if ((int)($data['schema'] ?? 0) > 1) {
        return ['ok' => false, 'msg' => '备份版本较新，请先升级商城程序'];
    }
    $cfg = $data['config'] ?? null;
    if (!is_array($cfg)) return ['ok' => false, 'msg' => '备份缺少商城配置'];
    $dbBytes = base64_decode((string)($data['shop_db_base64'] ?? ''), true);
    if ($dbBytes === false || !shop_backup_valid_sqlite($dbBytes)) {
        return ['ok' => false, 'msg' => '备份中的订单数据库无效'];
    }
    $pre = shop_backup_save_preimport();
    if ($pre === '') return ['ok' => false, 'msg' => '无法保存导入前备份，已取消导入'];
    $oldCfg = shop_config(true);
    if (!shop_config_save($cfg)) return ['ok' => false, 'msg' => '保存商城配置失败'];
    if (!shop_backup_copy_db($dbBytes)) {
        $restored = shop_config_save($oldCfg);
        return ['ok' => false, 'msg' => $restored ? '导入订单数据库失败，商城配置已恢复原状；已保留导入前完整备份' : '导入订单数据库失败，且商城配置恢复失败，请使用导入前备份立即恢复'];
    }
    $acctImported = false;
    if (!empty($data['account']) && is_array($data['account'])) {
        $acctImported = shop_backup_apply_account($data['account']);
    }
    $uploads = shop_backup_apply_uploads($data['uploads'] ?? [], true);
    $relogin = false;
    if ($acctImported) {
        $_SESSION = [];
        $relogin = true;
    }
    shop_audit_add('backup_import', '完整备份', '导入完整商城备份' . ($pre !== '' ? '（回滚备份：' . $pre . '）' : ''));
    return [
        'ok' => true,
        'msg' => '导入成功：配置、订单、上传图片已恢复' . ($acctImported ? '，后台账号已同步' : '') . ($relogin ? '，请重新登录' : ''),
        'preimport' => $pre,
        'uploads' => $uploads,
        'account_imported' => $acctImported,
        'requires_relogin' => $relogin,
    ];
}

function shop_backup_decode_legacy_config($rawB64, $secretB64) {
    $raw = base64_decode((string)$rawB64, true);
    if ($raw === false) return null;
    $text = ltrim($raw, "\xEF\xBB\xBF \t\r\n");
    $j = json_decode($text, true);
    if (is_array($j)) return $j;
    if ($secretB64) {
        $sec = base64_decode((string)$secretB64, true);
        if ($sec === false) return null;
        if (!preg_match('/define\s*\(\s*[\'"]AES_KEY[\'"]\s*,\s*[\'"]([0-9a-fA-F]{64})[\'"]\s*\)/', $sec, $mk)) return null;
        if (!preg_match('/define\s*\(\s*[\'"]AES_IV[\'"]\s*,\s*[\'"]([0-9a-fA-F]{32})[\'"]\s*\)/', $sec, $mv)) return null;
        $enc = base64_decode(trim($text), true);
        if ($enc === false) return null;
        $dec = openssl_decrypt($enc, 'AES-256-CBC', hex2bin($mk[1]), OPENSSL_RAW_DATA, hex2bin($mv[1]));
        if ($dec !== false) {
            $j = json_decode($dec, true);
            if (is_array($j)) return $j;
        }
    }
    return null;
}

function shop_backup_parse_account_php($b64) {
    $raw = base64_decode((string)$b64, true);
    if ($raw === false) return null;
    $u = $h = '';
    if (preg_match('/[\'"]user[\'"]\s*=>\s*[\'"]([^\'"]+)[\'"]/', $raw, $m)) $u = $m[1];
    if (preg_match('/[\'"]hash[\'"]\s*=>\s*[\'"]([^\'"]+)[\'"]/', $raw, $m)) $h = $m[1];
    return ($u !== '' && $h !== '') ? ['user' => $u, 'hash' => $h] : null;
}

function shop_backup_import_legacy($legacy) {
    if (!is_array($legacy)) return ['ok' => false, 'msg' => '缺少旧版数据'];
    $cfg = null;
    $hasCfg = !empty($legacy['shop_json']);
    if ($hasCfg) {
        $cfg = shop_backup_decode_legacy_config($legacy['shop_json'], $legacy['secret_php'] ?? '');
        if (!is_array($cfg)) {
            return ['ok' => false, 'msg' => '无法解析旧版 shop.json（如果已加密，请同时提供旧站 config.secret.php）'];
        }
    }
    $dbBytes = '';
    if (!empty($legacy['shop_db'])) {
        $dbBytes = base64_decode((string)$legacy['shop_db'], true);
        if ($dbBytes === false || !shop_backup_valid_sqlite($dbBytes)) {
            return ['ok' => false, 'msg' => '旧版 shop.db 无效'];
        }
    }
    if (!$hasCfg && $dbBytes === '') return ['ok' => false, 'msg' => '请至少提供旧版 shop.json 或 shop.db'];
    $pre = shop_backup_save_preimport();
    if ($pre === '') return ['ok' => false, 'msg' => '无法保存导入前备份，已取消导入'];
    $oldCfg = shop_config(true);
    if ($hasCfg && !shop_config_save($cfg)) return ['ok' => false, 'msg' => '保存旧版配置失败'];
    if ($dbBytes !== '' && !shop_backup_copy_db($dbBytes)) {
        if ($hasCfg) shop_config_save($oldCfg);
        return ['ok' => false, 'msg' => $hasCfg ? '导入旧版订单数据库失败，商城配置已恢复原状' : '导入旧版订单数据库失败'];
    }
    $acctImported = false;
    if (!empty($legacy['account_php'])) {
        $a = shop_backup_parse_account_php($legacy['account_php']);
        if ($a) $acctImported = shop_backup_apply_account($a);
    }
    $uploads = [];
    if (!empty($legacy['uploads']) && is_array($legacy['uploads'])) {
        foreach ($legacy['uploads'] as $it) {
            if (is_array($it) && isset($it['name'], $it['data'])) {
                $uploads[(string)$it['name']] = (string)$it['data'];
            } elseif (is_array($it)) {
                $uploads = array_merge($uploads, $it);
            }
        }
    }
    $uploadedCount = shop_backup_apply_uploads($uploads, false);
    if ($acctImported) { $_SESSION = []; }
    shop_audit_add('backup_import_legacy', '旧版商城数据', '导入旧版 shop.json / shop.db' . ($pre !== '' ? '；回滚备份：' . $pre : ''));
    return [
        'ok' => true,
        'msg' => '旧版数据导入成功' . ($hasCfg ? '：配置已恢复' : '') . ($dbBytes !== '' ? '，订单数据已恢复' : '') . ($uploadedCount ? '，上传图片 ' . $uploadedCount . ' 张' : '') . ($acctImported ? '，账号已同步，请重新登录' : ''),
        'preimport' => $pre,
        'uploads' => $uploadedCount,
        'requires_relogin' => $acctImported,
    ];
}
