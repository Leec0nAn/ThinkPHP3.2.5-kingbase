<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

/**
 * ThinkPHP 3.2.5独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
abstract class ConnectionLifecycleFixture29755d00 extends \KingbaseTestSuite\Support\ThinkPHP32TestCase
{
    protected function firstValue($rows)
    {
        $this->assertNotEmpty($rows, 'Connection query must return a row');
        $values = array_values($rows[0]);
        return $values[0];
    }

    protected function scalarSql($context)
    {
        return $context->mode() === 'oracle' ? 'SELECT 1 FROM dual' : 'SELECT 1';
    }









    protected function readServerMode(\PDO $pdo)
    {
        $statement = $pdo->query("SELECT current_setting('database_mode', true)");
        try {
            return strtolower((string) $statement->fetchColumn());
        } finally {
            $statement->closeCursor();
        }
    }
}
