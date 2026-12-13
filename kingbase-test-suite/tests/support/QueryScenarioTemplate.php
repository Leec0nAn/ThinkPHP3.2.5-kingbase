<?php
namespace KingbaseTestSuite\Support;

/** 查询回归模板：用例指定过滤 API、顺序、窗口及原来的观察路径。 */
trait QueryScenarioTemplate
{
    protected function selectQueryRows($query, $order, callable $filter = null, callable $window = null)
    {
        if ($filter !== null) {
            $query = $filter($query);
        }
        if ($order !== null) {
            $query = $query->order($order);
        }
        if ($window !== null) {
            $query = $window($query);
        }
        return $query->select();
    }

    protected function assertQueryIds(callable $readRows, array $expected, callable $inspect = null, $field = 'id')
    {
        $rows = $readRows();
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row[$field];
        }
        // 按接口实际返回顺序核对；不排序，也不跳过重复记录。
        $this->assertSame($expected, $ids);
        if ($inspect !== null) {
            $inspect($rows);
        }
    }

    protected function assertQueryAliases(callable $readRow, $idAlias, $id, $nameAlias, $name, array $unselected = array())
    {
        $row = $readRow();
        $this->assertSame($id, (int) $row[$idAlias]);
        $this->assertSame($name, $row[$nameAlias]);
        foreach ($unselected as $field) {
            $this->assertFalse(array_key_exists($field, $row));
        }
    }

    protected function assertQueryProjection(callable $readRows, array $namesById, array $extraFields = array())
    {
        $this->assertQueryIds($readRows, array_keys($namesById), function ($rows) use ($namesById, $extraFields) {
            foreach ($rows as $row) {
                $fields = array_diff(array_keys($row), $extraFields);
                sort($fields, SORT_STRING);
                $this->assertSame(array('id', 'name'), $fields, '只返回指定的业务字段。');
                $this->assertSame($namesById[(int) $row['id']], $row['name']);
            }
        });
    }

    protected function assertModelGetField(callable $newModel, array $namesById, $sampleId, $idField = 'id', $nameField = 'name')
    {
        $this->assertSame($namesById[$sampleId], $newModel()->where(array($idField => $sampleId))->getField($nameField));
        // SQL Server 的外层窗口排序只能引用单列查询中选出的列。
        $this->assertSame(array_values($namesById), $newModel()->order($nameField . ' ASC')->getField($nameField, true));
        $this->assertSame($namesById, $newModel()->order($idField . ' ASC')->getField($idField . ',' . $nameField));
    }

    protected function assertQueryGroups(callable $readRows, array $expectedGroups)
    {
        $rows = $readRows();
        $this->assertCount(count($expectedGroups), $rows);
        foreach ($expectedGroups as $index => $expectedFields) {
            foreach ($expectedFields as $field => $expected) {
                $this->assertSame($expected, (int) $rows[$index][$field]);
            }
        }
    }
}
