<?php
// PHP5.6引导：只读正式适配源码，原框架位置统一从独立测试工程配置取得。
require_once __DIR__ . '/bootstrap.php';
$regressionPaths = \KingbaseTestSuite\Support\Bootstrap::paths();
require_once dirname($regressionPaths['thinkphp_adapter']) . '/vendor/autoload.php';
if (!getenv('THINKPHP32_PATH')) {
    putenv('THINKPHP32_PATH=' . dirname($regressionPaths['thinkphp_base']));
}
