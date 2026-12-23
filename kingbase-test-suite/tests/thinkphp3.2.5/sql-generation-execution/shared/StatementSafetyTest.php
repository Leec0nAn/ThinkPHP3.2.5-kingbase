<?php
namespace KingbaseTestSuite\ThinkPHP32\AdapterPoints;

use KingbaseTestSuite\Support\ThinkPHP32TestCase;
use PDOException;

/** 按兼容模式验证语句构造、条件保护及绑定参数隔离。 */
class StatementSafetyTest extends ThinkPHP32TestCase
{
    use \KingbaseTestSuite\Support\StatementGenerationFixture;

    public function testEmptyWriteConditionsAreRejected()
    {
        $table = $this->fixture();
        $driver = $this->context()->driver();
        $options = array('table' => $table, 'model' => 'Safety');
        foreach (array('', ' ', array(), array('_logic' => 'AND'), null) as $condition) {
            $opts = $options + array('where' => $condition);
            $before = $driver->getExecuteTimes();
            $this->assertFalse($driver->update(array('label' => 'changed'), $opts));
            $this->assertFalse($driver->delete($opts));
            $this->assertSame($before, $driver->getExecuteTimes());
        }
        $this->assertFalse($this->context()->tableQuery($table)->where(array())->save(array('label' => 'changed')));
        $this->assertFalse($this->context()->tableQuery($table)->where(array('_logic' => 'OR'))->delete());
        $this->assertSame(array(1 => 'one', 2 => 'two', 3 => 'three'), $this->storedLabels($table));
        $all = $options + array('where' => '1=1');
        $this->assertTrue(false !== $driver->update(array('label' => 'changed'), $all));
        $this->assertSame(array(1 => 'changed', 2 => 'changed', 3 => 'changed'), $this->storedLabels($table));
        $this->assertTrue(false !== $driver->delete($all));
        $this->assertSame(array(), $this->storedLabels($table));
    }

    public function testAutomaticParametersPreserveManualBindings()
    {
        $ctx = $this->context();
        $table = $ctx->uniqueName('binding_names');
        $quoted = $ctx->quoteIdentifier($table);
        $ctx->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $quoted
            . ' (id INT PRIMARY KEY, label VARCHAR(40), note VARCHAR(40))');
        $this->assertTrue(false !== $ctx->tableQuery($table)->bind(':label_1', 'manual')
            ->add(array('label' => 'single', 'note' => ':label_1', 'id' => 123)));
        $this->assertTrue(false !== $ctx->tableQuery($table)->bind(':label_1', 'batch-manual')
            ->addAll(array(
                array('label' => 'first', 'note' => ':label_1', 'id' => 124),
                array('id' => 125, 'note' => 'second-note', 'label' => 'second'),
            )));
        $this->assertTrue(false !== $ctx->tableQuery($table)->where('label = :label_1')
            ->bind(':label_1', 'single')->save(array('label' => 'updated')));
        $rows = $ctx->observe('SELECT id, label, note FROM ' . $quoted . ' ORDER BY id');
        $actual = array();
        foreach ($rows as $row) {
            $row = array_change_key_case($row);
            $actual[] = array((int) $row['id'], $row['label'], $row['note']);
        }
        $this->assertSame(array(
            array(123, 'updated', 'manual'),
            array(124, 'first', 'batch-manual'),
            array(125, 'second', 'second-note'),
        ), $actual);
    }

    public function testTemplateLiteralAndArrayOrderArePreserved()
    {
        $table = $this->fixture();
        $ctx = $this->context();
        $ctx->tableQuery($table)->where('id=1')->save(array('label' => 'ORDER-marker'));
        $ctx->tableQuery($table)->where('id=2')->save(array('label' => 'LIMIT-marker'));
        $condition = array('label' => array('like', '%ORDER%'));
        $order = array('id' => 'desc', 'label' => 'asc');
        $sql = $ctx->tableQuery($table)->where($condition)->order($order)->limit(1)->fetchSql(true)->select();
        $this->assertTrue(strpos($sql, "LIKE '%ORDER%'") !== false);
        $plainSql = str_replace(array('`', '"', '[', ']'), '', $sql);
        $this->assertSame(1, preg_match('/ORDER BY\s+id DESC,\s*label ASC/i', $plainSql));
        $rows = $ctx->tableQuery($table)->where($condition)->order($order)->limit(1)->select();
        $this->assertCount(1, $rows);
        $this->assertSame(1, (int) array_change_key_case($rows[0])['id']);
        $rows = $ctx->tableQuery($table)->where(array('label' => array('like', '%LIMIT%')))->select();
        $this->assertCount(1, $rows);
        $this->assertSame(2, (int) array_change_key_case($rows[0])['id']);
    }

    public function testQueryPreviewReleasesBindings()
    {
        $table = $this->fixture();
        $ctx = $this->context();
        $sql = $ctx->tableQuery($table)->where('id=:preview')->bind(':preview', 1)->fetchSql(true)->select();
        $this->assertTrue(is_string($sql) && strpos($sql, ':preview') === false);
        $rows = $ctx->tableQuery($table)->where('id=:live')->bind(':live', 2)->select();
        $this->assertCount(1, $rows);
        $this->assertSame(2, (int) array_change_key_case($rows[0])['id']);
    }

    public function testFailedStatementReleasesBindings()
    {
        $table = $this->fixture();
        $driver = $this->context()->driver();
        $base = array('table' => $table, 'model' => 'Safety');
        $invalid = $base + array('where' => 'id=:failed AND (', 'bind' => array(':failed' => 1));
        $valid = $base + array('where' => 'id=:live', 'bind' => array(':live' => 2));
        foreach (array('select', 'update') as $operation) {
            try {
                $result = 'select' === $operation ? $driver->select($invalid) : $driver->update(array('label' => 'bad'), $invalid);
                $this->assertFalse($result);
            } catch (PDOException $exception) {
                // PDO 可以在预处理或执行时拒绝无效的 SQL。
            }
            $rows = $driver->select($valid);
            $this->assertCount(1, $rows);
            $this->assertSame(2, (int) array_change_key_case($rows[0])['id']);
        }
        $this->assertSame(array(1 => 'one', 2 => 'two', 3 => 'three'), $this->storedLabels($table));
    }

    public function testStringConditionsPreserveEscapes()
    {
        $table = $this->fixture();
        $context = $this->context();
        $labels = array(1 => 'one\\back', 2 => "two'quote", 3 => "three\\'both");
        foreach ($labels as $id => $label) {
            $this->assertSame(1, (int) $context->tableQuery($table)->where(array('id' => $id))
                ->save(array('label' => $label)));
        }
        $this->assertSame($labels, $this->storedLabels($table));

        $pdo = $context->rawPDO();
        $context->releaseStatement();
        $original = $this->stringSetting($pdo);
        $this->assertTrue(in_array($original, array('on', 'off'), true));
        try {
            foreach (array('on', 'off') as $setting) {
                $context->releaseStatement();
                $this->assertSame($setting, $this->stringSetting($pdo, $setting));
                foreach ($labels as $id => $label) {
                    $rows = $context->tableQuery($table)->where(array('label' => $label))->select();
                    $this->assertSame(array($id), $this->selectedIds($rows));
                }
                $rows = $context->tableQuery($table)->where(array('label' => array('in', array($labels[1], $labels[3]))))
                    ->order('id ASC')->select();
                $this->assertSame(array(1, 3), $this->selectedIds($rows));
                $rows = $context->tableQuery($table)->where(array('label' => array('like', "%two'quo%")))->select();
                $this->assertSame(array(2), $this->selectedIds($rows));

                // 含反斜杠和引号的未命中值应保持文本，不得改变条件结构。
                $unmatched = "absent\\' OR 1=1 -- ";
                $rows = $context->tableQuery($table)->where(array('label' => $unmatched))->select();
                $this->assertSame(array(), $this->selectedIds($rows));
                $rows = $context->tableQuery($table)->where(array('label' => array('like', $unmatched)))->select();
                $this->assertSame(array(), $this->selectedIds($rows));

                $rows = $context->tableQuery($table)->where(array('label' => ':value'))
                    ->bind(':value', $labels[3])->select();
                $this->assertSame(array(3), $this->selectedIds($rows));
                $preview = $context->tableQuery($table)->where(array('label' => ':preview'))
                    ->bind(':preview', $labels[3])->fetchSql(true)->select();
                $this->assertTrue(is_string($preview) && strpos($preview, ':preview') === false);
                $this->assertSame(array(3), $this->selectedIds($context->query($preview)));
            }
        } finally {
            $context->releaseStatement();
            $this->stringSetting($pdo, $original);
        }
        $this->assertSame($original, $this->stringSetting($pdo));
        $this->assertSame($labels, $this->storedLabels($table));
    }

    private function stringSetting(\PDO $pdo, $value = null)
    {
        if (null !== $value && !in_array($value, array('on', 'off'), true)) {
            throw new \InvalidArgumentException('Invalid standard_conforming_strings value');
        }
        $sql = null === $value ? "SELECT current_setting('standard_conforming_strings')"
            : "SELECT pg_catalog.set_config('standard_conforming_strings', '$value', false)";
        $statement = $pdo->query($sql);
        try {
            return $statement->fetchColumn();
        } finally {
            $statement->closeCursor();
        }
    }

    private function selectedIds($rows)
    {
        $this->assertTrue(is_array($rows), '查询应成功返回记录列表');
        return array_map(function ($row) {
            return (int) array_change_key_case($row, CASE_LOWER)['id'];
        }, $rows);
    }
}
