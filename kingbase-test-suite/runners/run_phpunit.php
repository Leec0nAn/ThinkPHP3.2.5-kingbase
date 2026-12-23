<?php
/**
 * 正式用例入口：只筛选、逐方法启动 PHPUnit 子进程、汇总结果。
 * ThinkPHP 3.2.5 用例始终使用 PHP 5.6 运行时。
 */
require_once dirname(__DIR__) . '/tests/support/bootstrap.php';

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\TestLayout;

function suiteUsage()
{
    echo "用法：runners/php56 runners/run_phpunit.php --run\n";
    echo "  --framework thinkphp3.2.5 --mode mysql|oracle|sqlserver\n";
    echo "  [--group all|core|supplemental|adapter-points|framework-regression|non-requirement|stored-programs|core-modes-reference]\n";
    echo "  [--class 类名] [--method 方法名] [--case 用例编号]\n";
    echo "  --delivery：只执行金仓三种兼容模式的验收用例和子场景。\n";
    echo "  [--timeout 秒数] [--keep-objects]\n";
}

function suiteOptions(array $arguments)
{
    $flags = array('run', 'help', 'keep-objects', 'delivery');
    $values = array('framework', 'mode', 'group', 'class', 'method', 'case',
        'timeout');
    $options = array();
    for ($i = 1, $n = count($arguments); $i < $n; ++$i) {
        $argument = $arguments[$i];
        if (strncmp($argument, '--', 2) !== 0) {
            throw new InvalidArgumentException('无法识别参数：' . $argument);
        }
        $parts = explode('=', substr($argument, 2), 2);
        $name = $parts[0];
        if (isset($options[$name])) {
            throw new InvalidArgumentException('重复参数：--' . $name);
        }
        if (in_array($name, $flags, true) && count($parts) === 1) {
            $options[$name] = true;
        } elseif (in_array($name, $values, true)) {
            if (isset($parts[1])) {
                $value = $parts[1];
            } elseif (isset($arguments[$i + 1]) && strncmp($arguments[$i + 1], '--', 2) !== 0) {
                $value = $arguments[++$i];
            } else {
                $value = '';
            }
            if ($value === '') throw new InvalidArgumentException('缺少参数值：--' . $name);
            $options[$name] = $value;
        } else {
            throw new InvalidArgumentException('无法识别参数：--' . $name);
        }
    }
    return $options + array('group' => 'all', 'timeout' => '120');
}

function suiteJson($path)
{
    $bytes = is_file($path) ? file_get_contents($path) : false;
    $result = $bytes === false ? null : json_decode($bytes, true);
    if (!is_array($result)) throw new RuntimeException('无法读取有效的 JSON：' . $path);
    return $result;
}

function suiteRows($root, array $modes)
{
    $registry = suiteJson($root . '/tests/cases.json');
    $reference = suiteJson($root . '/tests/manifests/core-modes.json');
    if (!isset($registry['schema_version'], $registry['tests'], $reference['schema_version'], $reference['rows'])
        || $registry['schema_version'] !== 2 || $reference['schema_version'] !== 1
        || !is_array($registry['tests']) || !is_array($reference['rows'])) {
        throw new RuntimeException('用例清单版本不匹配');
    }
    $rows = $registry['tests'];
    foreach ($reference['rows'] as $row) {
        if (!isset($row['framework'], $row['mode'], $row['class']) || $row['framework'] !== 'thinkphp3.2.5'
            || !isset($modes[$row['mode']])) {
            throw new RuntimeException('核心用例清单包含非 ThinkPHP 3.2.5 金仓用例');
        }
        $row['frameworks'] = array('ThinkPHP 3.2.5');
        $row['modes'] = array($modes[$row['mode']]);
        $row['klass'] = $row['class'];
        unset($row['class']);
        $row['group'] = 'core-modes-reference';
        $row['kind'] = 'core';
        $row['execution'] = 'integration';
        $rows[] = $row;
    }
    $seen = array();
    foreach ($rows as $row) {
        if (!isset($row['id'], $row['framework'], $row['file'], $row['klass'], $row['method'], $row['modes'], $row['execution'])
            || !is_string($row['id']) || $row['id'] === '' || isset($seen[$row['id']])
            || $row['framework'] !== 'thinkphp3.2.5' || $row['execution'] !== 'integration'
            || !is_array($row['modes']) || !$row['modes'] || array_diff($row['modes'], $modes)) {
            throw new RuntimeException('用例清单存在重复编号或非 ThinkPHP 3.2.5 金仓用例');
        }
        $seen[$row['id']] = true;
    }
    return $rows;
}

function suiteMatches(array $row, array $options, array $modes)
{
    if (isset($options['framework']) && $options['framework'] !== $row['framework']) return false;
    if (isset($options['mode']) && !in_array($modes[$options['mode']], $row['modes'], true)) return false;
    if (isset($options['case']) && $options['case'] !== $row['id']
        && (!isset($row['logical_id']) || $options['case'] !== $row['logical_id'])
        && (!isset($row['replaces_official']) || ($options['case'] !== $row['replaces_official']
            && $options['case'] . '@' . $row['framework'] !== $row['replaces_official']))) return false;
    if (isset($options['class']) && $options['class'] !== pathinfo($row['file'], PATHINFO_FILENAME)
        && ltrim($options['class'], '\\') !== $row['klass']
        && (!isset($row['legacy_class']) || ltrim($options['class'], '\\') !== $row['legacy_class'])) {
        $previousClass = isset($row['previous_class']) ? $row['previous_class'] : '';
        $previousName = substr(strrchr('\\' . $previousClass, '\\'), 1);
        if (ltrim($options['class'], '\\') !== $previousClass && $options['class'] !== $previousName) return false;
    }
    if (isset($options['method']) && $options['method'] !== $row['method']
        && (!isset($row['previous_method']) || $options['method'] !== $row['previous_method'])) return false;
    switch ($options['group']) {
        case 'all': return true;
        case 'core': return $row['kind'] === 'core';
        case 'supplemental': return $row['kind'] !== 'core';
        case 'adapter-points':
        case 'framework-regression':
        case 'non-requirement':
            return $options['group'] === (isset($row['package_role']) ? $row['package_role'] : $row['group']);
        default: return $options['group'] === $row['group'];
    }
}

function suiteAcceptanceRows($root, array $rows, array $modes)
{
    $scope = suiteJson($root . '/tests/manifests/acceptance-scope.json');
    if ($scope['schema_version'] !== 1 || !is_array($scope['rules'])) {
        throw new RuntimeException('验收范围清单格式不正确');
    }
    $rules = $scope['rules'];
    $byId = $targets = array();
    foreach ($rows as $row) {
        $byId[$row['id']] = $row;
    }
    foreach ($rules as $key => $entries) {
        list($framework, $mode) = explode('/', $key, 2);
        foreach ($entries as $id => $rule) {
            $actions = array_diff_key($rule, array('reason' => true));
            if (count($actions) !== 1 || array_diff_key($actions, array('exclude' => true, 'replace' => true, 'variant' => true))
                || empty($rule['reason']) || !isset($modes[$mode], $byId[$id])
                || $byId[$id]['framework'] !== $framework
                || !in_array($modes[$mode], $byId[$id]['modes'], true)) {
                throw new RuntimeException('验收范围规则与用例清单不一致：' . $key . '/' . $id);
            }
            if (array_key_exists('replace', $actions)) {
                $target = $rule['replace'];
                if (!is_string($target) || $id === $target || isset($targets[$target]) || !isset($byId[$target])
                    || $byId[$target]['framework'] !== $framework
                    || $byId[$target]['modes'] !== array($modes[$mode])
                    || $byId[$target]['execution'] !== 'integration' || isset($entries[$target])) {
                    throw new RuntimeException('验收替代用例不匹配：' . $key . '/' . $id);
                }
                $targets[$target] = true;
            } elseif (array_key_exists('exclude', $actions)) {
                if ($rule['exclude'] !== true) throw new RuntimeException('验收排除值必须为 true：' . $id);
            } elseif (!is_string($rule['variant']) || preg_match('/\A[a-z0-9][a-z0-9-]*\z/', $rule['variant']) !== 1
                || $byId[$id]['execution'] !== 'integration') {
                throw new RuntimeException('验收子场景不匹配：' . $id);
            }
        }
    }
    $accepted = array();
    foreach ($rows as $row) {
        if (isset($targets[$row['id']])) continue;
        $untouched = array();
        foreach ($row['modes'] as $display) {
            $mode = array_search($display, $modes, true);
            if ($mode === false) throw new RuntimeException('验收范围包含未知兼容模式：' . $display);
            $key = $row['framework'] . '/' . $mode;
            if (!isset($rules[$key][$row['id']])) {
                $untouched[] = $display;
                continue;
            }
            $rule = $rules[$key][$row['id']];
            if (isset($rule['exclude'])) continue;
            $selected = $row;
            if (isset($rule['replace'])) {
                $selected = $byId[$rule['replace']];
                $selected['group'] = $row['group'];
                $selected['kind'] = $row['kind'];
                $selected['replaces_official'] = $row['id'];
            } else {
                $selected['acceptance_selection'] = array('variant' => $rule['variant']);
            }
            $selected['modes'] = array($display);
            $accepted[] = $selected;
        }
        if ($untouched) {
            $row['modes'] = $untouched;
            $accepted[] = $row;
        }
    }
    return $accepted;
}

function suiteProcess(array $args, $logPath, $root, $timeout)
{
    // 进程超时仍由当前测试环境的 GNU timeout 控制；每个方法拥有自己的 PHP 进程。
    $command = array_merge(array('/usr/bin/timeout', '--kill-after=5s', $timeout . 's'), $args);
    $command = implode(' ', array_map('escapeshellarg', $command));
    $descriptors = array(0 => array('file', '/dev/null', 'r'), 1 => array('file', $logPath, 'w'));
    // PHP 5.6 不支持 proc_open 的 redirect 描述符；shell 后缀为固定文本。
    $process = proc_open('exec ' . $command . ' 2>&1', $descriptors, $pipes, $root);
    if (!is_resource($process)) return array(null, '');
    $code = proc_close($process);
    $output = file_get_contents($logPath);
    if (is_string($output)) {
        $safe = Bootstrap::sanitize($output);
        if ($safe !== $output) file_put_contents($logPath, $safe);
    }
    return array($code, $output === false ? '' : $output);
}

function suiteRun($root, array $rows, array $options)
{
    Bootstrap::localConfig(); // 配置缺失时，在启动任何数据库用例之前停止。
    if (!is_executable('/usr/bin/timeout')) throw new RuntimeException('系统缺少 GNU timeout');
    $directory = $root . '/results/phpunit-' . date('Ymd_His') . '.' . str_replace('.', '', uniqid('', true));
    if (!mkdir($directory, 0700, true)) throw new RuntimeException('无法创建测试结果目录');
    echo '[REPORT] ', $directory, PHP_EOL;
    $framework = $options['framework'];
    $mode = $options['mode'];
    $runtime = $root . '/runners/php56';
    $tests = $counts = array();
    $passed = true;
    foreach ($rows as $i => $row) {
        $item = $row;
        $file = TestLayout::resolve($row['file']);
        $prefix = str_pad($i + 1, 3, '0', STR_PAD_LEFT) . '-' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $row['id']);
        $log = $directory . '/' . $prefix . '.log';
        $report = $directory . '/' . $prefix . '.json';
        if ($file === false || strpos($file, $root . '/tests/' . $framework . '/') !== 0) {
            $item['status'] = 'PROCESS_ERROR';
            $item['reason'] = '用例文件缺失或位于框架用例目录之外';
        } else {
            $command = array('/bin/bash', $runtime, $root . '/tests/support/run_case.php',
                '--file=' . $file, '--method=' . $row['method'], '--mode=' . $mode,
                '--class=' . $row['klass'], '--framework=' . $framework,
                '--report=' . $report);
            if (isset($row['acceptance_selection'])) {
                $command[] = '--acceptance-selection=' . json_encode($row['acceptance_selection']);
            }
            if (isset($options['keep-objects'])) $command[] = '--keep-objects';
            echo '[RUN] ', $row['id'], ' ', basename($file), '::', $row['method'], PHP_EOL;
            list($code, $output) = suiteProcess($command, $log, $root, (int) $options['timeout']);
            $item['exit_code'] = $code;
            $item['log'] = $log;
            if ($code === null || $code === 124 || $code === 137) {
                $item['status'] = 'PROCESS_ERROR';
                $item['reason'] = $code === null ? '无法启动 PHP 子进程' : 'PHP 子进程超时或被中止';
            } elseif (is_file($report)) {
                // 报告缺损只影响当前用例，后续用例仍要运行并汇总。
                try {
                    $result = suiteJson($report);
                } catch (RuntimeException $e) {
                    $result = array();
                }
                $statuses = array('PASS', 'FAIL', 'LIMITATION', 'BLOCKED', 'NOT_APPLICABLE', 'PROCESS_ERROR', 'CLEANUP_FAILED');
                if (!isset($result['status'], $result['executor']) || $result['executor'] !== 'PHPUnit'
                    || !in_array($result['status'], $statuses, true)
                    || in_array($result['status'], array('PASS', 'NOT_APPLICABLE'), true) !== ($code === 0)) {
                    $item['reported_status'] = isset($result['status']) ? $result['status'] : null;
                    $item['status'] = 'PROCESS_ERROR';
                    $item['reason'] = '子进程报告缺少 PHPUnit 执行信息，或状态与退出码不一致';
                } else {
                    $item = array_merge($item, $result);
                }
                $item['report'] = $report;
            } else {
                $item['status'] = 'PROCESS_ERROR';
                $item['reason'] = '子进程未产生用例结果';
            }
        }
        $status = $item['status'];
        $counts[$status] = isset($counts[$status]) ? $counts[$status] + 1 : 1;
        if ($status !== 'PASS' && $status !== 'NOT_APPLICABLE') $passed = false;
        $tests[] = $item;
        echo '[STATUS] ', $row['id'], ' ', $status, PHP_EOL;
    }
    ksort($counts);
    $summary = array('tests' => $tests, 'counts' => $counts);
    if (isset($options['delivery'])) {
        $summary['scope'] = 'kingbase-delivery';
        $summary['framework'] = $framework;
        $summary['mode'] = $mode;
    }
    $json = json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR);
    if (file_put_contents($directory . '/summary.json', $json . PHP_EOL) === false) {
        throw new RuntimeException('无法写入测试结果汇总');
    }
    echo '[SUMMARY] ', json_encode($counts), PHP_EOL, '[REPORT] ', $directory, PHP_EOL;
    return $passed ? 0 : 1;
}

function suiteMain(array $argv)
{
    $options = suiteOptions($argv);
    if (isset($options['help'])) {
        suiteUsage();
        return 0;
    }
    if (!isset($options['run'])) {
        throw new InvalidArgumentException('请指定 --run 运行用例');
    }
    $modes = array('mysql' => 'MySQL', 'oracle' => 'Oracle', 'sqlserver' => 'SQL Server');
    foreach (array('framework' => array('thinkphp3.2.5'), 'mode' => array_keys($modes),
        'group' => array('all', 'core', 'supplemental', 'adapter-points', 'framework-regression', 'non-requirement', 'stored-programs', 'core-modes-reference')) as $key => $valid) {
        if (isset($options[$key]) && !in_array($options[$key], $valid, true)) {
            throw new InvalidArgumentException('无效参数值：--' . $key);
        }
    }
    if (!isset($options['framework']) || !isset($options['mode'])) {
        throw new InvalidArgumentException('运行用例必须指定 --framework 和 --mode');
    }
    if (!preg_match('/^[1-9][0-9]{0,5}$/D', $options['timeout'])) {
        throw new InvalidArgumentException('--timeout 必须是正整数（秒）');
    }
    $root = Bootstrap::root();
    $rows = suiteRows($root, $modes);
    if (isset($options['delivery'])) {
        $rows = suiteAcceptanceRows($root, $rows, $modes);
    }
    $rows = array_values(array_filter($rows, function ($row) use ($options, $modes) {
        return suiteMatches($row, $options, $modes);
    }));
    if (!$rows) throw new InvalidArgumentException('未找到匹配的用例');
    return suiteRun($root, $rows, $options);
}

try {
    date_default_timezone_set('Asia/Shanghai');
    exit(suiteMain($argv));
} catch (Exception $e) {
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . PHP_EOL);
    exit(2);
}
