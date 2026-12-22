<?php
/**
 * PHP 内置服务器路由脚本（开发/临时环境使用）：
 *   php -S 127.0.0.1:8000 router.php
 *
 * 作用：模拟 Apache .htaccess / Nginx 的安全规则，阻止访问敏感文件与上传目录中的 PHP。
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$decoded = rawurldecode($uri);

$blocked = preg_match(
    '#^/(\.env|\.git|logs|attachments|install\.lock|composer\.(json|lock)|README\.md|CHANGELOG\.md|API_DOCUMENTATION\.md|cron_cleanup\.php)(/|$)#i',
    $decoded
) || preg_match('#^/uploads/.*\.(php|phtml|php[0-9]?)$#i', $decoded);

if ($blocked) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden';
    exit;
}

return false;
