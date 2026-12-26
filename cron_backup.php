<?php
/**
 * 定时备份任务脚本（仅允许 CLI 执行）
 *
 * crontab 示例（每 5 分钟检查一次是否有到期的备份配置）：
 *   0-59/5 * * * * php /path/to/cron_backup.php >> /var/log/notes_backup.log 2>&1
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only');
}

if (!file_exists(__DIR__ . '/install.lock')) {
    echo "[" . date('Y-m-d H:i:s') . "] 系统尚未安装，跳过备份任务\n";
    exit(0);
}

error_reporting(E_ALL);
ini_set('display_errors', 0);
date_default_timezone_set('Asia/Shanghai');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/BackupManager.php';

try {
    initDatabase();
    $manager = new BackupManager();
    $summary = $manager->runDueBackups();

    echo "[" . date('Y-m-d H:i:s') . "] 定时备份检查完成：到期 {$summary['total']} 个，成功 {$summary['succeeded']} 个，失败 {$summary['failed']} 个\n";
    foreach ($summary['results'] as $item) {
        echo "  - 配置 #{$item['config_id']}: " . ($item['success'] ? '成功' : '失败') . " | {$item['message']}\n";
    }
    exit($summary['failed'] > 0 ? 1 : 0);
} catch (Exception $e) {
    echo "[" . date('Y-m-d H:i:s') . "] 定时备份异常: " . $e->getMessage() . "\n";
    exit(1);
}
