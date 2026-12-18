<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\ThinkPHP32TestCase;

/** 诊断命令的失败输出不显示连接口令，允许空口令尝试建连。 */
class KingbaseDoctorDiagnosticTest extends ThinkPHP32TestCase
{
    // Issue #17：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认。
    // 关联 #16：验证诊断命令在空口令和非空口令时均尝试建连，失败输出不泄露口令。
    public function testConnectionFailureWithConfiguredOrEmptyPassword()
    {
        Bootstrap::loadFramework('thinkphp3.2.5');
        $source = new \ReflectionClass('Think\Db\Driver\Kingbase');
        $package = dirname(dirname(dirname(dirname(dirname($source->getFileName())))));
        $command = escapeshellarg(Bootstrap::root() . '/runners/php56')
            . ' ' . escapeshellarg($package . '/bin/kingbase-doctor');
        $assignments = 'KDB_HOST=127.0.0.1 KDB_PORT=1 KDB_DBNAME=diagnostic KDB_USER=diagnostic KDB_MODE=mysql ';
        foreach (array('verification-only', '') as $password) {
            $lines = array();
            $status = 0;
            exec($assignments . 'KDB_PASSWORD=' . escapeshellarg($password) . ' ' . $command . ' 2>&1', $lines, $status);
            $output = implode("\n", $lines);
            $this->assertSame(2, $status, '配置完整时必须尝试建连');
            $this->assertTrue(false !== strpos($output, 'ERROR: Database connection failed'));
            $this->assertFalse(false !== strpos($output, 'skipped; set'));
            if ('' !== $password) {
                $this->assertFalse(false !== strpos($output, $password));
            }
        }
    }
}
