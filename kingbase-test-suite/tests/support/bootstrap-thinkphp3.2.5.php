<?php
// PHP5.6引导：从 Composer 加载已安装的正式适配包。
require_once __DIR__ . '/bootstrap.php';
$regressionPaths = \KingbaseTestSuite\Support\Bootstrap::paths();
require_once $regressionPaths['deps'] . '/autoload.php';
if (!getenv('THINKPHP32_PATH')) {
    putenv('THINKPHP32_PATH=' . dirname($regressionPaths['thinkphp_base']));
}
