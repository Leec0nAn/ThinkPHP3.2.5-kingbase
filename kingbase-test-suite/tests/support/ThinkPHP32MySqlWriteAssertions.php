<?php
namespace KingbaseTestSuite\Support;

/** 复用 MySQL 写入用例的执行证据和独立连接读回，SQL 及预期由场景提供。 */
trait ThinkPHP32MySqlWriteAssertions
{
    protected function captureSuccessfulWriteSql($tag, $result, $failureMessage, array $details = array())
    {
        $context = $this->context();
        $sql = $context->getLastSql();
        $this->log($tag, $details + array('sql' => $sql, 'returned' => $result));
        $context->releaseStatement();
        $this->assertTrue($result !== false, $failureMessage);
        return $sql;
    }

    protected function observeWriteRowsById($sql)
    {
        $rows = $this->context()->observe($sql);
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
        }
        unset($row);
        return $rows;
    }
}
