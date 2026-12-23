<?php
namespace KingbaseTestSuite\Support;

/** 由当前测试包清单定位本仓库中的测试文件。 */
class TestLayout
{
    public static function data()
    {
        static $data;
        if (null === $data) {
            $path = dirname(__DIR__) . '/package-layout.json';
            $data = json_decode(file_get_contents($path), true);
            if (!is_array($data) || !isset($data['schema_version'], $data['class_map'])
                || $data['schema_version'] !== 2 || empty($data['applied']) || !is_array($data['class_map'])) {
                throw new \RuntimeException('测试目录清单无效');
            }
        }
        return $data;
    }

    public static function classFile($class)
    {
        $data = self::data();
        if (!isset($data['class_map'][$class])) return null;
        $path = self::resolve($data['class_map'][$class]);
        if ($path === false) throw new \RuntimeException('测试类文件缺失或位于测试目录之外：' . $class);
        return $path;
    }

    public static function resolve($path)
    {
        if (!is_string($path) || strncmp($path, 'tests/', 6) !== 0) return false;
        $file = realpath(dirname(dirname(__DIR__)) . '/' . $path);
        if ($file === false || !is_file($file) || strpos($file, dirname(__DIR__) . '/') !== 0) return false;
        return $file;
    }
}
