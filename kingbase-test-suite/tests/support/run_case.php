<?php
// 独立进程入口：由 PHPUnit 调用一个既有场景并保留原来逐用例的 JSON 结果。
require __DIR__ . '/bootstrap.php';

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\EnvironmentException;
use KingbaseTestSuite\Support\PhpUnitRuntime;
use KingbaseTestSuite\Support\PhpUnitScenarioTest;

ini_set('display_errors', '0');
$options = getopt('', array('file:', 'class:', 'method:', 'framework:', 'mode:', 'backend:', 'report:',
    'keep-objects', 'acceptance-selection:'));
foreach (array('file', 'class', 'method', 'framework', 'mode', 'report') as $key) {
    if (!isset($options[$key]) || !is_string($options[$key]) || $options[$key] === '') {
        fwrite(STDERR, 'Missing --' . $key . PHP_EOL);
        exit(2);
    }
}
$root = Bootstrap::root();
$file = realpath($options['file']);
if (!$file || !is_file($file) || strpos($file, $root . '/tests/thinkphp3.2.5/') !== 0
    || !preg_match('/^test[A-Za-z0-9_]+$/D', $options['method'])
    || $options['framework'] !== 'thinkphp3.2.5'
    || (!in_array($options['mode'], array('mysql', 'oracle', 'sqlserver'), true)
        && !($options['mode'] === 'pg'
             && $file === $root . '/tests/thinkphp3.2.5/connection-session/ModeConfigurationPriorityTest.php'
             && $options['class'] === 'KingbaseTestSuite\\ThinkPHP32\\AdapterPoints\\ModeConfigurationPriorityTest'
             && $options['method'] === 'testRejectPostgresqlModeEndpoint'))
    || (isset($options['backend']) && $options['backend'] !== 'kingbase')) {
    fwrite(STDERR, "Invalid test source, framework, mode or backend.\n");
    exit(2);
}

// 执行目标固定为金仓；原有 PG 拒绝专项命令显式传入 kingbase 时仍可运行。
$options['backend'] = 'kingbase';

$report = array('file' => $file, 'class' => $options['class'], 'method' => $options['method'],
    'framework' => $options['framework'], 'mode' => $options['mode'], 'backend' => $options['backend'],
    'code_variant' => Bootstrap::sourceVariant(), 'status' => 'STARTED', 'assertions' => 0,
    'limitations' => array(), 'executor' => 'PHPUnit');
Bootstrap::logTo(STDOUT);
$complete = false;
$write = function () use (&$report, $options) {
    $safe = Bootstrap::sanitize($report);
    $encoded = json_encode($safe, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    return file_put_contents($options['report'], $encoded . PHP_EOL, LOCK_EX) !== false;
};
register_shutdown_function(function () use (&$complete, &$report, $write) {
    if (!$complete) {
        $report['status'] = 'PROCESS_ERROR';
        $report['fatal'] = error_get_last();
        $write();
    }
});
try {
    if (isset($options['acceptance-selection'])) {
        $selection = $options['acceptance-selection'];
        $selection = is_string($selection) ? json_decode($selection, true) : null;
        if (!is_array($selection)) {
            throw new \InvalidArgumentException('验收筛选应使用 JSON 对象');
        }
        $options['acceptance-selection'] = $selection;
        $report['acceptance_selection'] = $selection;
    }
    $report['phpunit_version'] = PhpUnitRuntime::load($options['framework']);
    $test = new PhpUnitScenarioTest($options, $report);
    // 每个方法已在独立 PHP 进程，保留报告回调和本场景产生的诊断信息。
    $test->setBackupGlobals(false);
    $test->setBackupStaticAttributes(false);
    $suite = new \PHPUnit\Framework\TestSuite();
    $suite->setName('KingbaseES framework compatibility');
    $suite->addTest($test);
    $result = new \PHPUnit_Framework_TestResult();
    // 自编用例原本使用 PHP 自身的诊断规则；不改变告警、断言和异常的边界。
    foreach (array('Errors', 'Notices', 'Warnings', 'Deprecations') as $kind) {
        $option = 'convert' . $kind . 'ToExceptions';
        if (method_exists($result, $option)) {
            $result->$option(false);
        }
    }
    $suite->run($result);
    $report = $test->scenarioReport();
    $counts = array('tests' => $result->count(), 'failures' => $result->failureCount(),
        'errors' => $result->errorCount(), 'skipped' => $result->skippedCount(),
        'incomplete' => $result->notImplementedCount(), 'risky' => $result->riskyCount(),
        'warnings' => $result->warningCount());
    $report['phpunit'] = $counts;
    // PHPUnit 的输出也脱敏；不打印可能携带参数或凭据的异常调用栈。
    echo Bootstrap::sanitize($test->getActualOutput());
    Bootstrap::log('PHPUNIT', array('version' => $report['phpunit_version'], 'result' => $counts));
    if ($report['status'] === 'STARTED' || ($report['status'] === 'PASS'
        && ($counts['tests'] !== 1 || array_sum($counts) !== 1))) {
        $report['status'] = 'FAIL';
        $issues = array_merge($result->errors(), $result->failures(), $result->risky(), $result->warnings());
        $report['error'] = array('class' => 'PHPUnitExecutionError', 'message' => $issues
            ? reset($issues)->thrownException()->getMessage() : 'PHPUnit 未成功执行本用例一次');
    }
} catch (EnvironmentException $error) {
    $report['status'] = 'BLOCKED';
    $report['reason'] = $error->getMessage();
} catch (\Exception $error) {
    $report['status'] = 'PROCESS_ERROR';
    $report['error'] = array('class' => get_class($error), 'message' => $error->getMessage());
}
$complete = true;
if (!$write()) {
    fwrite(STDERR, "Cannot write case report.\n");
    exit(2);
}
Bootstrap::log('RESULT', $report);
exit(in_array($report['status'], array('PASS', 'NOT_APPLICABLE'), true) ? 0 : 1);
