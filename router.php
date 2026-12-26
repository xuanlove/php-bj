<?php
/**
 * PHP 内置服务器路由脚本（开发/临时环境使用）：
 *   php -S 127.0.0.1:8000 router.php
 *
 * 作用：
 * 1. 模拟 Apache .htaccess / Nginx 的安全规则，阻止访问敏感文件与上传目录中的 PHP。
 * 2. 不存在的静态资源（如 JS/CSS/字体/图片）直接返回 404，避免被 SPA index.html 回退掩盖错误。
 * 3. 其余无扩展名的前端路径（SPA 路由）回退到根目录 index.html。
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$decoded = rawurldecode($uri);
$fullPath = __DIR__ . $decoded;

$blocked = preg_match(
    '#^/(\.env|\.git|logs|attachments|install\.lock|composer\.(json|lock)|README\.md|CHANGELOG\.md|API_DOCUMENTATION\.md|cron_cleanup\.php|cron_backup\.php|decrypt_backup\.php)(/|$)#i',
    $decoded
) || preg_match('#^/uploads/.*\.(php|phtml|php[0-9]?)$#i', $decoded);

if ($blocked) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Forbidden';
    exit;
}

// 真实存在的文件（含 /api.php/ 这类 PATH_INFO 形式）交给内置服务器直接处理
if (is_file($fullPath) || is_file(rtrim($fullPath, '/'))) {
    return false;
}

// 带扩展名的请求（含 .js/.css/.png/.woff2/.php 等）如果文件不存在，直接返回 404，不回退到 index.html
if (preg_match('/\.[a-zA-Z0-9]{1,10}$/', $decoded)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit;
}

// SPA 前端路由回退到根 index.html（hash 路由一般走 /，这里兜底非 hash 路径）
$rootIndex = __DIR__ . '/index.html';
if (is_file($rootIndex)) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($rootIndex);
    exit;
}

return false;
