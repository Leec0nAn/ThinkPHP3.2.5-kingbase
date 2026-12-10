<?php
namespace KingbaseTestSuite\Support;

/** 通过被测框架连接读取实际兼容模式，不改用独立 PDO。 */
trait ThinkPHP32ModeProbe
{
    protected function queryDatabaseMode($context)
    {
        $rows = $context->query("SELECT current_setting('database_mode', true)");
        $this->assertCount(1, $rows);
        $values = array_values($rows[0]);
        return $values[0];
    }
}
