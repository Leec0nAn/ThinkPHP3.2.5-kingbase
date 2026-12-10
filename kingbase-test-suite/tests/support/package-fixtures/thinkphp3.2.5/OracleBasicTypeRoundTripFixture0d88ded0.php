<?php
namespace KingbaseTestSuite\ThinkPHP32\FrameworkRegression;

use KingbaseTestSuite\Support\TypeRoundTripTestCase;

/** 通过 ThinkPHP Model 验证金仓 Oracle 的定长字符和时间类型。 */
abstract class OracleBasicTypeRoundTripFixture0d88ded0 extends TypeRoundTripTestCase
{






    protected function roundTrip($columnType, array $samples, $format = null)
    {
        if ($this->mode() !== 'oracle' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 Oracle 兼容模式');
        }
        $context = $this->context();
        list(, $quoted) = $this->createTypeRoundTripTable(
            'ora_value', '"ID" NUMBER(10) PRIMARY KEY, "PAYLOAD" ' . $columnType . ' NOT NULL'
        );

        foreach ($samples as $i => $value) {
            $data = array('id' => $i + 1, 'payload' => $value);
            $this->log('MODEL_ADD_INPUT', $data);
            $result = null;
            try {
                $result = $context->tableQuery($quoted)->add($data);
            } finally {
                $this->log('MODEL_ADD', array('sql' => $context->getLastSql(), 'returned' => $result));
                $context->releaseStatement();
            }
            $this->assertTrue($result !== false, 'Model::add() 执行失败');
        }

        $columns = '"ID", "PAYLOAD"';
        if ($format !== null) $columns .= ', TO_CHAR("PAYLOAD", \'' . $format . '\') AS "NORMALIZED"';
        $stored = $context->observe('SELECT ' . $columns . ' FROM ' . $quoted . ' ORDER BY "ID"');
        $this->assertCount(count($samples), $stored, '独立连接应读到全部写入记录');

        $found = array();
        foreach ($samples as $i => $value) {
            $id = $i + 1;
            $row = null;
            try {
                $row = $context->tableQuery($quoted)->find($id);
            } finally {
                $this->log('MODEL_FIND', array('id' => $id, 'sql' => $context->getLastSql(), 'row' => $row));
                $context->releaseStatement();
            }
            $this->assertTrue(is_array($row), 'Model::find() 未返回目标记录');
            $found[$i] = array_change_key_case($row, CASE_LOWER);
            $stored[$i] = array_change_key_case($stored[$i], CASE_LOWER);
            $this->assertTrue(isset($found[$i]['id'], $found[$i]['payload'], $stored[$i]['id'], $stored[$i]['payload']));
            $this->assertSame($id, (int) $found[$i]['id']);
            $this->assertSame($id, (int) $stored[$i]['id']);
            if ($format !== null) $this->assertTrue(isset($stored[$i]['normalized']), '独立 SQL 必须返回规范化文本');
        }
        return array($found, $stored);
    }

    protected function checkOffsets(array $samples, array $found, array $stored)
    {
        $observations = array();
        $changed = false;
        foreach ($samples as $i => $value) {
            $expected = $this->parseOffsetValue($value, '输入');
            $direct = $this->parseOffsetValue($found[$i]['payload'], 'Model 结果');
            $independent = $this->parseOffsetValue($stored[$i]['normalized'], '独立 SQL 结果');
            $this->assertSame($expected['utc'], $direct['utc'], 'Model 结果 UTC 时刻或小数秒改变');
            $this->assertSame($expected['utc'], $independent['utc'], '独立 SQL 读回的 UTC 时刻或小数秒改变');
            $sameOffset = $expected['offset'] === $direct['offset'] && $expected['offset'] === $independent['offset'];
            $changed = $changed || !$sameOffset;
            $observations[] = array('input' => $expected, 'model' => $direct, 'independent' => $independent,
                'original_offset_returned' => $sameOffset);
        }
        $this->log('ORACLE_TIMESTAMP_ZONE_OBSERVATIONS', $observations);
        if ($changed) $this->recordLimitation('UTC 时刻及微秒完整，但读取未返回全部原始时区偏移', $observations);
    }

    protected function parseOffsetValue($value, $origin)
    {
        $this->assertTrue(is_string($value) && preg_match(
            '/\A(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}:\d{2}\.\d{6})\s*(Z|[+-]\d{2}(?::?\d{2})?)\z/',
            $value, $parts) === 1, $origin . '应包含可解析的时刻、六位小数秒和偏移');
        $zone = $parts[3] === 'Z' ? '+00:00' : str_replace(':', '', $parts[3]);
        if (strlen($zone) === 3) $zone .= '00';
        if (strlen($zone) === 5) $zone = substr($zone, 0, 3) . ':' . substr($zone, 3);
        $time = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s.uP', $parts[1] . ' ' . $parts[2] . $zone);
        $this->assertTrue($time instanceof \DateTimeImmutable, $origin . '的时区格式无效');
        return array('raw' => $value, 'utc' => $time->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.u'),
            'offset' => $time->format('P'));
    }
}
