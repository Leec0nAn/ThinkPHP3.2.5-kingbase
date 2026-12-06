<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;
use PDOException;
use RuntimeException;

class KingbaseConnectionFailureTest extends ThinkPHP32TestCase
{
    public function testConnectorReportsUnreachableEndpoint()
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证 PDO_KDB 物理连接失败。');
        }

        // 占住环回端口但不监听：避免依赖外部服务或固定端口的占用情况。
        $bound = stream_socket_server('tcp://127.0.0.1:0', $number, $message, STREAM_SERVER_BIND);
        $this->assertTrue(is_resource($bound), '无法预留本地测试端口。');
        try {
            $address = stream_socket_get_name($bound, false);
            $this->assertTrue(is_string($address) && preg_match('/^127\.0\.0\.1:(\d+)$/D', $address, $parts) === 1);
            $port = $parts[1];
            $context = $this->context()->newContext(array(
                'type' => 'kingbase',
                'kdb_mode' => $this->mode(),
                'hostname' => '127.0.0.1',
                'hostport' => $port,
                'database' => 'ks_unreachable',
                'username' => 'ks_probe',
                'password' => 'ks_probe_unused',
                'dsn' => '',
            ));
            try {
                $exception = $this->assertThrows(RuntimeException::class, function () use ($context) {
                    $context->rawPDO();
                }, '必须报告连接失败，不能返回正常连接。');
                $this->assertTrue($exception->getPrevious() instanceof PDOException, '应保留实际 PDO 连接失败类型。');
                $this->assertTrue(strpos($exception->getMessage(),
                    'KES connection failed (host=127.0.0.1, port=' . $port . ', database=ks_unreachable):') === 0,
                    '连接失败应指出发生失败的目标端点。');
            } finally {
                $context->close();
            }
        } finally {
            fclose($bound);
        }
    }
}
