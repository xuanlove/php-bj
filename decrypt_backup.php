<?php
/**
 * 加密备份解密工具（仅允许 CLI 执行）
 *
 * 用法：
 *   php decrypt_backup.php /path/to/backup_20261226_xxx.zip.enc [输出文件.zip]
 *
 * 说明：使用当前系统 .env 中的 ENCRYPTION_KEY 解密；请在与备份环境相同的密钥下执行。
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only');
}

$input = $argv[1] ?? '';
if ($input === '') {
    fwrite(STDERR, "用法: php decrypt_backup.php <backup_xxx.zip.enc> [输出文件.zip]\n");
    exit(2);
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/BackupManager.php';

$out = $argv[2] ?? preg_replace('/\.enc$/i', '', $input);
if ($out === '' || $out === $input) {
    $out = $input . '.zip';
}

$res = BackupManager::decryptBackupArchive($input, $out);
echo $res['message'] . "\n";
if ($res['success']) {
    echo "输出文件: {$res['path']} ({$res['size']} 字节)\n";
    exit(0);
}
exit(1);
