<?php
/*
 * 留言板 · 单文件 PHP 版（页面 UI + JSON API）
 * 环境：PHP 5.6 及以上，无 MySQL，数据存纯文本；data/ 目录需可写
 * 页面：qita/liuyan.html 里 <div id="gb" data-api="../phply/liuyan.php?api=1">
 *       GET  ?api=1  -> {"ok":true,"total":N,"list":[{id,name,text,time}]}
 *       POST ?api=1  body {"name":"..","text":".."} -> {"ok":true} / {"ok":false,"msg":".."}
 * 管理：liuyan.php?admin=1 输入管理密码；配置里存的是 password_hash 哈希，不是明文
 * 生成/更换密码：php -r "echo password_hash('新密码', PASSWORD_BCRYPT), PHP_EOL;"
 */

/* ===================== 配置 ===================== */
$CFG = array(
    'title'          => '留言板',
    'subtitle'       => '灌水、找站、报死链，都可以往这儿写',
    'per_page'       => 10,      // 页面每页条数
    'max_name'       => 20,      // 昵称最大字数
    'max_text'       => 500,     // 留言最大字数
    'max_links'      => 3,       // 单条留言最多允许的链接数
    'cooldown'       => 20,      // 同 IP 两次留言最小间隔（秒）
    'hourly_max'     => 30,      // 同 IP 每小时最多留言数
    'login_fails'    => 5,       // 连续登录失败次数
    'login_lock'     => 600,     // 达到失败次数后锁定（秒）
    'session_ttl'    => 604800,  // 登录态有效期（秒，7 天）
    'api_limit'      => 1000,    // API 一次最多返回条数
    // password_hash 生成的哈希；为空则禁止登录。改密码后把新哈希粘到这里
    'admin_pwd_hash' => '$2y$10$juoRL4tVGvYWaxR72sItku7KuZwFlI8i7CIxdZPbMihZfjogUFQlS',
    'data_dir'       => __DIR__ . '/data',
);

date_default_timezone_set('Asia/Shanghai');
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

$DATA_DIR  = $CFG['data_dir'];
$MSG_FILE  = $DATA_DIR . '/messages.jsonl';
$SES_FILE  = $DATA_DIR . '/sessions.json';
$RATE_FILE = $DATA_DIR . '/rate.json';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

/* ===================== 工具函数 ===================== */
function gb_e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function gb_len($s) {
    if (function_exists('mb_strlen')) {
        return (int)mb_strlen($s, 'UTF-8');
    }
    return (int)preg_match_all('/./u', $s, $m);
}
function gb_sub($s, $n) {
    if (function_exists('mb_substr')) {
        return mb_substr($s, 0, $n, 'UTF-8');
    }
    if (preg_match_all('/./u', $s, $m)) {
        return implode('', array_slice($m[0], 0, $n));
    }
    return substr($s, 0, $n);
}
function gb_clean($s, $max) {
    $s = str_replace(array("\r\n", "\r"), "\n", (string)$s);
    $s = strip_tags($s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $s);
    $s = str_replace("\n\n\n", "\n\n", $s);
    $s = trim($s);
    if (gb_len($s) > $max) {
        $s = gb_sub($s, $max);
    }
    return $s;
}
function gb_same($a, $b) {
    $a = (string)$a;
    $b = (string)$b;
    if (function_exists('hash_equals')) {
        return hash_equals($b, $a);
    }
    if (strlen($a) !== strlen($b)) {
        return false;
    }
    $r = 0;
    for ($i = 0; $i < strlen($a); $i++) {
        $r |= ord($a[$i]) ^ ord($b[$i]);
    }
    return $r === 0;
}
function gb_rand($n) {
    if (function_exists('random_bytes')) {
        return random_bytes($n);
    }
    if (function_exists('openssl_random_pseudo_bytes')) {
        $b = openssl_random_pseudo_bytes($n);
        if ($b !== false && strlen($b) === $n) {
            return $b;
        }
    }
    $out = '';
    for ($i = 0; $i < $n; $i++) {
        $out .= chr(mt_rand(0, 255));
    }
    return $out;
}
function gb_token() {
    return bin2hex(gb_rand(16));
}
function gb_ip() {
    return isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
}
function gb_now_ms() {
    return (int)round(microtime(true) * 1000);
}
function gb_fmt($ms) {
    return date('Y-m-d H:i', (int)($ms / 1000));
}
function gb_is_https() {
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}
function gb_cookie_path() {
    $sn = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
    $dir = str_replace('\\', '/', dirname($sn));
    if ($dir === '' || $dir === '.' || $dir === '/') {
        return '/';
    }
    return rtrim($dir, '/') . '/';
}
function gb_cookie($name, $value, $expires) {
    $h = 'Set-Cookie: ' . $name . '=' . rawurlencode($value)
       . '; Expires=' . gmdate('D, d M Y H:i:s', (int)$expires) . ' GMT'
       . '; Max-Age=' . max(0, (int)$expires - time())
       . '; Path=' . gb_cookie_path()
       . '; HttpOnly; SameSite=Strict';
    if (gb_is_https()) {
        $h .= '; Secure';
    }
    header($h, false);
}
function gb_cookie_clear($name) {
    $h = 'Set-Cookie: ' . $name . '=; Expires=' . gmdate('D, d M Y H:i:s', time() - 3600) . ' GMT'
       . '; Max-Age=0; Path=' . gb_cookie_path() . '; HttpOnly; SameSite=Strict';
    if (gb_is_https()) {
        $h .= '; Secure';
    }
    header($h, false);
}
function gb_json($arr, $code) {
    if (!headers_sent()) {
        if (function_exists('http_response_code')) {
            http_response_code($code);
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Robots-Tag: noindex');
    }
    echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function gb_ensure_dir($dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    if (!is_dir($dir)) {
        return;
    }
    $ht = $dir . '/.htaccess';
    if (!file_exists($ht)) {
        $rule = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
              . "<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n";
        @file_put_contents($ht, $rule);
    }
    $wc = $dir . '/web.config';
    if (!file_exists($wc)) {
        $cfg = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n  <system.webServer>\n"
             . "    <security>\n      <requestFiltering>\n        <hiddenSegments>\n"
             . "          <add segment=\"messages.jsonl\" />\n          <add segment=\"sessions.json\" />\n"
             . "          <add segment=\"rate.json\" />\n        </hiddenSegments>\n      </requestFiltering>\n"
             . "    </security>\n  </system.webServer>\n</configuration>\n";
        @file_put_contents($wc, $cfg);
    }
    $idx = $dir . '/index.html';
    if (!file_exists($idx) || @filesize($idx) === 0) {
        @file_put_contents($idx, "<!doctype html><meta charset=\"utf-8\"><title>403</title><h1>403 Forbidden</h1>\n");
    }
}
function gb_load($file) {
    $out = array();
    if (!is_file($file)) {
        return $out;
    }
    $fh = @fopen($file, 'rb');
    if (!$fh) {
        return $out;
    }
    flock($fh, LOCK_SH);
    while (($line = fgets($fh)) !== false) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $row = json_decode($line, true);
        if (is_array($row) && isset($row['text'])) {
            $out[] = $row;
        }
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $out;
}
function gb_append($file, $row) {
    $line = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $fh = @fopen($file, 'ab');
    if (!$fh) {
        return false;
    }
    $ok = false;
    if (flock($fh, LOCK_EX)) {
        $ok = (fwrite($fh, $line . "\n") !== false);
        fflush($fh);
        flock($fh, LOCK_UN);
    }
    fclose($fh);
    @chmod($file, 0600);
    return $ok;
}
function gb_rewrite($file, $rows) {
    $buf = '';
    foreach ($rows as $r) {
        $buf .= json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    }
    $fh = @fopen($file, 'cb');
    if (!$fh) {
        return false;
    }
    $ok = false;
    if (flock($fh, LOCK_EX)) {
        ftruncate($fh, 0);
        rewind($fh);
        $ok = (fwrite($fh, $buf) !== false);
        fflush($fh);
        flock($fh, LOCK_UN);
    }
    fclose($fh);
    @chmod($file, 0600);
    return $ok;
}
function gb_state_get($file) {
    if (!is_file($file)) {
        return array();
    }
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') {
        return array();
    }
    $m = json_decode($raw, true);
    return is_array($m) ? $m : array();
}
function gb_state_put($file, $m) {
    if (is_file($file) && !is_writable($file)) {
        return false;
    }
    $ok = @file_put_contents($file, json_encode($m, JSON_UNESCAPED_UNICODE), LOCK_EX);
    @chmod($file, 0600);
    return $ok !== false;
}
function gb_pwd_ok($pwd, $hash) {
    $hash = (string)$hash;
    if ($hash === '') {
        return false;
    }
    if (strpos($hash, '$2y$') === 0 || strpos($hash, '$2a$') === 0 || strpos($hash, '$argon') === 0) {
        return function_exists('password_verify') ? password_verify($pwd, $hash) : false;
    }
    return false;
}
function gb_sessions_load($file) {
    $m = gb_state_get($file);
    $now = time();
    $dirty = false;
    foreach ($m as $k => $v) {
        if (!is_array($v) || !isset($v['exp']) || (int)$v['exp'] < $now) {
            unset($m[$k]);
            $dirty = true;
        }
    }
    if ($dirty) {
        gb_state_put($file, $m);
    }
    return $m;
}
function gb_session_get($map, $sid) {
    if (!is_string($sid) || strlen($sid) < 32) {
        return null;
    }
    $k = hash('sha256', $sid);
    if (!isset($map[$k]) || !is_array($map[$k])) {
        return null;
    }
    return $map[$k];
}
function gb_login($file, $map, $CFG) {
    $sid = gb_token();
    $k = hash('sha256', $sid);
    $map[$k] = array(
        'exp'  => time() + (int)$CFG['session_ttl'],
        'csrf' => gb_token(),
        'ip'   => gb_ip(),
    );
    gb_state_put($file, $map);
    gb_cookie('gb_sid', $sid, time() + (int)$CFG['session_ttl']);
    return $map[$k];
}
function gb_csrf_ok($sess) {
    if (!is_array($sess) || !isset($sess['csrf'])) {
        return false;
    }
    $tok = isset($_POST['csrf']) ? (string)$_POST['csrf'] : '';
    return $tok !== '' && gb_same($sess['csrf'], $tok);
}

/* ===================== 初始化 ===================== */
gb_ensure_dir($DATA_DIR);
$writable = is_dir($DATA_DIR) && is_writable($DATA_DIR);

$URI   = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
$qpos  = strpos($URI, '?');
$BASE  = ($qpos === false) ? $URI : substr($URI, 0, $qpos);
if ($BASE === '') {
    $BASE = 'liuyan.php';
}
$SELF = $BASE;

/* ===================== JSON API ===================== */
if (isset($_GET['api'])) {
    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';

    if ($method === 'POST') {
        $raw = @file_get_contents('php://input');
        if ($raw === false) {
            gb_json(array('ok' => false, 'msg' => '读取请求失败'), 400);
        }
        if (strlen($raw) > 8192) {
            gb_json(array('ok' => false, 'msg' => '请求内容过大'), 413);
        }
        $in = json_decode($raw, true);
        if (!is_array($in)) {
            gb_json(array('ok' => false, 'msg' => '请求格式不是合法 JSON'), 400);
        }

        $trap = isset($in['website']) ? trim((string)$in['website']) : '';
        if ($trap !== '') {
            gb_json(array('ok' => false, 'msg' => '提交未通过校验'), 400);
        }
        $name = gb_clean(isset($in['name']) ? $in['name'] : '', $CFG['max_name']);
        $text = gb_clean(isset($in['text']) ? $in['text'] : '', $CFG['max_text']);
        if ($name === '') {
            gb_json(array('ok' => false, 'msg' => '昵称不能为空'), 400);
        }
        if ($text === '') {
            gb_json(array('ok' => false, 'msg' => '留言内容不能为空'), 400);
        }
        $links = preg_match_all('#https?://#i', $text, $tmp);
        if ($links > (int)$CFG['max_links']) {
            gb_json(array('ok' => false, 'msg' => '一条留言里最多放 ' . $CFG['max_links'] . ' 个链接'), 400);
        }
        if (!$writable) {
            gb_json(array('ok' => false, 'msg' => '服务器数据目录不可写'), 500);
        }

        $ip   = gb_ip();
        $rate = gb_state_get($RATE_FILE);
        if (!isset($rate['post']) || !is_array($rate['post'])) {
            $rate['post'] = array();
        }
        $now  = time();
        $hist = (isset($rate['post'][$ip]) && is_array($rate['post'][$ip])) ? $rate['post'][$ip] : array();
        $keep = array();
        foreach ($hist as $t) {
            if ($now - (int)$t < 3600) {
                $keep[] = (int)$t;
            }
        }
        if ($keep && ($now - max($keep)) < (int)$CFG['cooldown']) {
            gb_json(array('ok' => false, 'msg' => '刚发过一条，' . (int)$CFG['cooldown'] . ' 秒内不能再发'), 429);
        }
        if (count($keep) >= (int)$CFG['hourly_max']) {
            gb_json(array('ok' => false, 'msg' => '一小时内的留言数已达上限，稍后再来'), 429);
        }

        $row = array(
            'id'   => 'm' . gb_now_ms() . substr(gb_token(), 0, 6),
            'name' => $name,
            'mail' => '',
            'text' => $text,
            'time' => gb_now_ms(),
            'ip'   => $ip,
        );
        if (!gb_append($MSG_FILE, $row)) {
            gb_json(array('ok' => false, 'msg' => '写入失败，请检查 data 目录权限'), 500);
        }
        $keep[] = $now;
        $rate['post'][$ip] = $keep;
        gb_state_put($RATE_FILE, $rate);
        gb_json(array('ok' => true, 'id' => $row['id']), 200);
    }

    if ($method !== 'GET' && $method !== 'HEAD') {
        gb_json(array('ok' => false, 'msg' => '不支持的请求方法'), 405);
    }

    $rows = array_reverse(gb_load($MSG_FILE));
    $out  = array();
    $n    = 0;
    foreach ($rows as $r) {
        if ($n >= (int)$CFG['api_limit']) {
            break;
        }
        $out[] = array(
            'id'   => isset($r['id']) ? (string)$r['id'] : '',
            'name' => isset($r['name']) ? (string)$r['name'] : '',
            'text' => isset($r['text']) ? (string)$r['text'] : '',
            'time' => isset($r['time']) ? (int)$r['time'] : 0,
        );
        $n++;
    }
    gb_json(array('ok' => true, 'total' => count($rows), 'list' => $out), 200);
}

/* ===================== 页面：登录 / 登出 ===================== */
$SESS_MAP  = gb_sessions_load($SES_FILE);
$sid       = isset($_COOKIE['gb_sid']) ? (string)$_COOKIE['gb_sid'] : '';
$SESSION   = gb_session_get($SESS_MAP, $sid);
$is_admin  = ($SESSION !== null);

$errors = array(
    'nick'  => '昵称不能为空，且不超过 ' . $CFG['max_name'] . ' 个字',
    'text'  => '留言内容不能为空，且不超过 ' . $CFG['max_text'] . ' 个字',
    'cool'  => '刚发过一条，' . $CFG['cooldown'] . ' 秒内不能再发，稍等一下',
    'robot' => '提交太快或未通过校验，请重新填写',
    'save'  => '写入失败：data 目录不可写，请检查权限',
    'pwd'   => '密码不对',
    'lock'  => '密码错误次数过多，请 ' . round($CFG['login_lock'] / 60) . ' 分钟后再试',
    'csrf'  => '页面已过期，请刷新后重试',
);
$err      = '';
$flash    = '';
$old_name = '';
$old_mail = '';
$old_text = '';
$page     = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}

$rate = gb_state_get($RATE_FILE);

if (isset($_POST['admin_login'])) {
    $ip = gb_ip();
    if (!isset($rate['login']) || !is_array($rate['login'])) {
        $rate['login'] = array();
    }
    $lg = (isset($rate['login'][$ip]) && is_array($rate['login'][$ip]))
        ? $rate['login'][$ip] : array('n' => 0, 'until' => 0);

    if (!empty($lg['until']) && (int)$lg['until'] > time()) {
        $err = 'lock';
    } else {
        $pwd = isset($_POST['pwd']) ? (string)$_POST['pwd'] : '';
        if ($pwd !== '' && gb_pwd_ok($pwd, $CFG['admin_pwd_hash'])) {
            unset($rate['login'][$ip]);
            gb_state_put($RATE_FILE, $rate);
            $SESS_MAP = gb_sessions_load($SES_FILE);
            gb_login($SES_FILE, $SESS_MAP, $CFG);
            header('Location: ' . $SELF . '?page=' . $page);
            exit;
        }
        $n = isset($lg['n']) ? (int)$lg['n'] + 1 : 1;
        if ($n >= (int)$CFG['login_fails']) {
            $rate['login'][$ip] = array('n' => 0, 'until' => time() + (int)$CFG['login_lock']);
            $err = 'lock';
        } else {
            $rate['login'][$ip] = array('n' => $n, 'until' => 0);
            $err = 'pwd';
        }
        gb_state_put($RATE_FILE, $rate);
    }
}
if (isset($_GET['logout'])) {
    if ($sid !== '' && isset($SESS_MAP[hash('sha256', $sid)])) {
        unset($SESS_MAP[hash('sha256', $sid)]);
        gb_state_put($SES_FILE, $SESS_MAP);
    }
    gb_cookie_clear('gb_sid');
    header('Location: ' . $SELF);
    exit;
}

$rows = gb_load($MSG_FILE);      /* 追加顺序 = 时间正序 */
$rows = array_reverse($rows);    /* 最新在前 */

/* ===================== 页面：删除（仅 POST + CSRF） ===================== */
if ($is_admin && isset($_POST['del'])) {
    if (!gb_csrf_ok($SESSION)) {
        $err = 'csrf';
    } else {
        $delId = (string)$_POST['del'];
        $keep  = array();
        foreach ($rows as $r) {
            if (!isset($r['id']) || $r['id'] !== $delId) {
                $keep[] = $r;
            }
        }
        gb_rewrite($MSG_FILE, array_reverse($keep));
        header('Location: ' . $SELF . '?page=' . $page);
        exit;
    }
}

/* ===================== 页面：发表留言（表单模式） ===================== */
if (isset($_POST['submit'])) {
    $old_name = isset($_POST['name']) ? (string)$_POST['name'] : '';
    $old_mail = isset($_POST['mail']) ? (string)$_POST['mail'] : '';
    $old_text = isset($_POST['text']) ? (string)$_POST['text'] : '';

    $name  = gb_clean($old_name, $CFG['max_name']);
    $mail  = gb_clean($old_mail, 60);
    $text  = gb_clean($old_text, $CFG['max_text']);
    $trap  = isset($_POST['website']) ? trim((string)$_POST['website']) : '';
    $spent = isset($_POST['spent']) ? (int)$_POST['spent'] : 0;

    if ($trap !== '') {
        $err = 'robot';
    } elseif ($spent > 0 && $spent < 2) {
        $err = 'robot';
    } elseif ($name === '') {
        $err = 'nick';
    } elseif ($text === '') {
        $err = 'text';
    } elseif (!$writable) {
        $err = 'save';
    } else {
        $ip   = gb_ip();
        $last = 0;
        foreach ($rows as $r) {
            if (isset($r['ip']) && $r['ip'] === $ip) {
                $last = isset($r['time']) ? (int)$r['time'] : 0;
                break;
            }
        }
        if ($last && (gb_now_ms() - $last) < $CFG['cooldown'] * 1000) {
            $err = 'cool';
        } else {
            $row = array(
                'id'   => 'm' . gb_now_ms() . substr(gb_token(), 0, 6),
                'name' => $name,
                'mail' => $mail,
                'text' => $text,
                'time' => gb_now_ms(),
                'ip'   => $ip,
            );
            if (gb_append($MSG_FILE, $row)) {
                header('Location: ' . $SELF . '?ok=1');
                exit;
            }
            $err = 'save';
        }
    }
}
if (isset($_GET['ok'])) {
    $flash = '留言已发表，感谢支持！';
    $page  = 1;
    $rows  = array_reverse(gb_load($MSG_FILE));
}

/* ===================== 分页 ===================== */
$total  = count($rows);
$pages  = max(1, (int)ceil($total / $CFG['per_page']));
if ($page > $pages) {
    $page = $pages;
}
$offset = ($page - 1) * $CFG['per_page'];
$slice  = array_slice($rows, $offset, $CFG['per_page']);
$csrf   = ($is_admin && isset($SESSION['csrf'])) ? $SESSION['csrf'] : '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo gb_e($CFG['title']); ?></title>
<style>
*{box-sizing:border-box;}
body{margin:0;background:#fff;color:#333;
     font:14px/1.5 "Microsoft YaHei","微软雅黑","PingFang SC","Hiragino Sans GB",Arial,sans-serif;}
a{color:#2b6fb3;text-decoration:none;}
a:hover{color:#43a047;text-decoration:underline;}
.wrap{width:100%;max-width:880px;margin:0 auto;padding:22px 16px 40px;}

.gb-head{display:flex;align-items:center;padding:0 0 14px;border-bottom:2px solid #dbeefd;margin-bottom:14px;}
.gb-logo{width:34px;height:34px;margin-right:10px;color:#fff;font-size:15px;line-height:34px;text-align:center;
         font-weight:700;background:#1a73c8;background-image:linear-gradient(135deg,#1f7fd4,#1257a0);}
.gb-title{font-size:20px;font-weight:700;color:#1c4e7d;letter-spacing:1px;}
.gb-sub{font-size:12px;color:#93a3b1;margin-left:8px;padding-top:6px;}

.notice{border:1px solid #cfe3d0;background:#f2faf3;color:#2e7d32;padding:9px 12px;margin-bottom:12px;font-size:13px;}
.notice.err{border-color:#f2cfcf;background:#fdf4f4;color:#d63a3a;}

.panel{border:1px solid #9ed4ff;background:#fff;margin-bottom:14px;}
.panel-hd{height:32px;line-height:32px;background:#dbeefd;border-bottom:1px solid #fff;padding:0 12px;
          font-size:13px;font-weight:700;color:#1c4e7d;position:relative;}
.panel-hd .hint{font-weight:400;color:#7b8a99;font-size:12px;margin-left:8px;}
.panel-hd .count{position:absolute;right:12px;top:0;font-weight:400;font-size:12px;color:#5b6b7a;}
.panel-hd .count b{color:#e54b4b;font-family:Arial,sans-serif;padding:0 2px;}
.panel-bd{background:#fff;padding:16px 16px 14px;}

.row{display:flex;align-items:flex-start;margin-bottom:10px;}
.row>label{flex:0 0 62px;text-align:right;padding-right:10px;line-height:30px;font-size:13px;color:#556;}
.row>label i{color:#e54b4b;font-style:normal;}
.field{height:30px;line-height:30px;padding:0 9px;border:1px solid #c2d4e2;background:#fcfdfe;
       font:13px/30px inherit;color:#333;outline:none;transition:border-color .15s;}
.field:focus{border-color:#43a047;background:#fff;}
.w220{width:220px;}
.w280{width:280px;}
.tip{line-height:30px;font-size:12px;color:#9aa7b2;margin-left:10px;}
.tawrap{flex:1 1 auto;position:relative;border:1px solid #c2d4e2;background:#fcfdfe;transition:border-color .15s;}
.tawrap.focus{border-color:#43a047;background:#fff;}
.tawrap textarea{display:block;width:100%;height:92px;padding:9px 9px 22px;border:0;background:transparent;
                 font:13px/21px inherit;color:#333;resize:none;outline:none;overflow:auto;}
.counter{position:absolute;right:9px;bottom:5px;font:12px/1 Arial,sans-serif;color:#aab6c0;pointer-events:none;}
.actions{display:flex;align-items:center;}
.btn{height:34px;line-height:32px;padding:0 24px;border:1px solid #3b8f3f;background:#43a047;color:#fff;
     font:14px/32px inherit;cursor:pointer;}
.btn:hover{background:#3b8f3f;}
.helps{margin-left:12px;font-size:12px;color:#9aa7b2;line-height:32px;}
.trap{position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;overflow:hidden;}

.list{list-style:none;margin:0;padding:0;}
.item{display:flex;padding:14px 14px 14px 12px;border-bottom:1px dashed #e6eef5;}
.item:last-child{border-bottom:0;}
.avatar{flex:0 0 40px;height:40px;margin-right:10px;color:#fff;font-size:16px;line-height:40px;text-align:center;overflow:hidden;}
.body{flex:1 1 auto;min-width:0;}
.meta{font-size:12px;color:#8a97a3;line-height:20px;overflow:hidden;}
.meta .name{font-size:13px;font-weight:700;color:#2b6fb3;margin-right:8px;}
.meta .floor{margin-right:8px;color:#b6c2cc;}
.meta .del{float:right;color:#c8d1d9;cursor:pointer;font-size:12px;margin-left:10px;
           border:0;background:none;padding:0;font-family:inherit;}
.meta .del:hover{color:#e54b4b;text-decoration:none;}
.text{font-size:13px;line-height:21px;color:#333;padding-top:3px;word-break:break-all;white-space:pre-wrap;}
.empty{padding:34px 0 38px;text-align:center;font-size:13px;color:#9aa7b2;}
.empty span{display:block;font-size:12px;color:#b6c2cc;padding-top:6px;}
.pager{padding:10px 12px 14px;text-align:center;font-family:Arial,sans-serif;}
.pager a,.pager .cur,.pager .dis{display:inline-block;min-width:24px;height:24px;line-height:24px;
        margin:0 3px;padding:0 7px;border:1px solid #dbe6ef;background:#f8fbfe;color:#3a6f9e;font-size:12px;}
.pager a:hover{border-color:#43a047;color:#2e7d32;text-decoration:none;}
.pager .cur{border-color:#43a047;background:#43a047;color:#fff;}
.pager .dis{color:#c7d1da;background:#fbfdfe;}

.gb-foot{padding-top:6px;text-align:center;font-size:12px;color:#a3b0bb;line-height:22px;}
.gb-foot form{display:inline;}
.gb-foot .mini{height:24px;line-height:22px;padding:0 8px;border:1px solid #dbe6ef;background:#f8fbfe;font:12px/22px inherit;color:#556;}
.gb-foot .mini-btn{height:24px;line-height:22px;padding:0 10px;border:1px solid #c2d4e2;background:#fff;font:12px/22px inherit;color:#556;cursor:pointer;}

@media (max-width:640px){
  .wrap{padding:14px 10px 30px;}
  .row{display:block;}
  .row>label{display:block;width:auto;text-align:left;padding:0 0 4px;line-height:22px;}
  .field,.w220,.w280{width:100%;}
  .tip{display:none;}
  .gb-title{font-size:17px;}
}
</style>
</head>
<body>
<div class="wrap">

  <div class="gb-head">
    <div class="gb-logo">言</div>
    <div>
      <span class="gb-title"><?php echo gb_e($CFG['title']); ?></span>
      <span class="gb-sub"><?php echo gb_e($CFG['subtitle']); ?></span>
    </div>
  </div>

<?php if ($flash !== '') { ?>
  <div class="notice"><?php echo gb_e($flash); ?></div>
<?php } ?>
<?php if ($err !== '' && isset($errors[$err])) { ?>
  <div class="notice err"><?php echo gb_e($errors[$err]); ?></div>
<?php } ?>
<?php if (!$writable) { ?>
  <div class="notice err">数据目录 data/ 不可写（建议 chmod 755 或 777），当前无法保存留言。</div>
<?php } ?>

  <form class="panel" method="post" action="<?php echo gb_e($SELF); ?>">
    <div class="panel-hd">发表留言<span class="hint">昵称和内容是必填的，邮箱不会显示在页面上</span></div>
    <div class="panel-bd">
      <div class="row">
        <label for="name">昵称<i>*</i></label>
        <input type="text" id="name" name="name" class="field w220" maxlength="<?php echo $CFG['max_name']; ?>"
               value="<?php echo gb_e($old_name); ?>" placeholder="最多 <?php echo $CFG['max_name']; ?> 个字">
      </div>
      <div class="row">
        <label for="mail">邮箱</label>
        <input type="text" id="mail" name="mail" class="field w280" maxlength="60"
               value="<?php echo gb_e($old_mail); ?>" placeholder="选填">
        <span class="tip">只是留个联系方式，页面上不显示</span>
      </div>
      <div class="row">
        <label for="text">留言<i>*</i></label>
        <div class="tawrap">
          <textarea id="text" name="text" maxlength="<?php echo $CFG['max_text']; ?>"
                    placeholder="想说点什么……"><?php echo gb_e($old_text); ?></textarea>
          <div class="counter" id="counter">0 / <?php echo $CFG['max_text']; ?></div>
        </div>
      </div>
      <div class="trap"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
      <input type="hidden" name="spent" id="spent" value="0">
      <div class="row">
        <label></label>
        <div class="actions">
          <button type="submit" name="submit" value="1" class="btn">发表留言</button>
          <span class="helps">同一 IP <?php echo $CFG['cooldown']; ?> 秒内只能发一条</span>
        </div>
      </div>
    </div>
  </form>

  <div class="panel">
    <div class="panel-hd">全部留言<span class="count">共 <b><?php echo $total; ?></b> 条</span></div>
    <div class="panel-bd" style="padding:4px 0 0;">
<?php if ($total === 0) { ?>
      <div class="empty">还没有人留言，来抢个沙发吧～<span>留言保存在服务器上的纯文本文件里，所有人都能看到</span></div>
<?php } else { ?>
      <ul class="list">
<?php
foreach ($slice as $i => $r) {
    $nm    = isset($r['name']) ? $r['name'] : '';
    $tx    = isset($r['text']) ? $r['text'] : '';
    $tm    = isset($r['time']) ? (int)$r['time'] : 0;
    $id    = isset($r['id']) ? $r['id'] : '';
    $floor = $total - ($offset + $i);
    $hue   = 0;
    $chars = preg_split('//u', $nm, -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($chars) || !$chars) {
        $chars = array('?');
    }
    foreach ($chars as $ch) {
        $hue = ($hue * 31 + hexdec(bin2hex($ch))) % 360;
    }
    $first = $chars[0];
?>
        <li class="item">
          <div class="avatar" style="background:hsl(<?php echo (int)$hue; ?>,48%,56%)"><?php echo gb_e($first); ?></div>
          <div class="body">
            <div class="meta">
              <span class="name"><?php echo gb_e($nm); ?></span>
              <span class="floor">#<?php echo (int)$floor; ?></span>
              <span><?php echo gb_e(gb_fmt($tm)); ?></span>
<?php if ($is_admin) { ?>
              <form method="post" action="<?php echo gb_e($SELF); ?>?page=<?php echo (int)$page; ?>" style="display:inline"
                    onsubmit="return confirm('确定删除这条留言？');">
                <input type="hidden" name="csrf" value="<?php echo gb_e($csrf); ?>">
                <input type="hidden" name="del" value="<?php echo gb_e($id); ?>">
                <button type="submit" class="del">删除</button>
              </form>
<?php } ?>
            </div>
            <div class="text"><?php echo gb_e($tx); ?></div>
          </div>
        </li>
<?php } ?>
      </ul>
<?php } ?>
      <div class="pager">
<?php
if ($pages > 1) {
    if ($page > 1) {
        echo '<a href="' . gb_e($SELF) . '?page=' . ($page - 1) . '" rel="noopener">上一页</a>';
    } else {
        echo '<span class="dis">上一页</span>';
    }
    for ($i = 1; $i <= $pages; $i++) {
        $far = ($pages > 9 && $i > 3 && $i < $pages - 1 && abs($i - $page) > 1);
        if ($far) {
            if ($i === 4) {
                echo '<span class="dis">…</span>';
            }
            continue;
        }
        if ($i === $page) {
            echo '<span class="cur">' . $i . '</span>';
        } else {
            echo '<a href="' . gb_e($SELF) . '?page=' . $i . '" rel="noopener">' . $i . '</a>';
        }
    }
    if ($page < $pages) {
        echo '<a href="' . gb_e($SELF) . '?page=' . ($page + 1) . '" rel="noopener">下一页</a>';
    } else {
        echo '<span class="dis">下一页</span>';
    }
}
?>
      </div>
    </div>
  </div>

  <div class="gb-foot">
<?php if ($is_admin) { ?>
    <p>管理员已登录 · <a href="<?php echo gb_e($SELF); ?>?logout=1" rel="noopener">退出</a></p>
<?php } else { ?>
    <p>留言板 · PHP + 文本数据库，共 <?php echo (int)$total; ?> 条 · <a href="<?php echo gb_e($SELF); ?>?admin=1" rel="noopener">管理</a></p>
<?php } ?>
<?php if (isset($_GET['admin']) && !$is_admin) { ?>
    <form method="post" action="<?php echo gb_e($SELF); ?>?admin=1">
      <input type="password" name="pwd" class="mini" placeholder="管理密码" autocomplete="current-password">
      <button type="submit" name="admin_login" value="1" class="mini-btn">登录</button>
    </form>
<?php } ?>
  </div>

</div>
<script>
(function () {
  var ta = document.getElementById('text');
  var counter = document.getElementById('counter');
  var spent = document.getElementById('spent');
  var t0 = new Date().getTime();

  function tick() {
    counter.textContent = ta.value.length + ' / <?php echo (int)$CFG['max_text']; ?>';
    spent.value = Math.floor((new Date().getTime() - t0) / 1000);
  }
  ta.oninput = tick;
  ta.onfocus = function () { this.parentNode.className = 'tawrap focus'; };
  ta.onblur = function () { this.parentNode.className = 'tawrap'; };
  ta.onkeydown = function (e) {
    var ev = e || window.event;
    if (ev.keyCode === 13 && (ev.ctrlKey || ev.metaKey)) {
      if (ev.preventDefault) ev.preventDefault();
      spent.value = Math.floor((new Date().getTime() - t0) / 1000);
      ta.form.submit();
    }
  };
  ta.form.onsubmit = function () {
    spent.value = Math.floor((new Date().getTime() - t0) / 1000);
    return true;
  };
  tick();
})();
</script>
</body>
</html>
