# ThinkPHP 3.2.5 金仓独立测试工程

本工程用于执行 ThinkPHP 3.2.5 的 KingbaseES 兼容性测试，覆盖 MySQL、Oracle、SQL Server 三种模式。测试用例随本工程交付，正式适配代码由 Composer 从适配仓库安装，不需要把测试代码装进业务项目。

## 创建测试工程

使用已启用 PDO_KDB 的 PHP 5.6 NTS 和 Composer 2.2，执行以下命令：

```bash
composer create-project \
  --repository=https://raw.githubusercontent.com/Leec0nAn/ThinkPHP3.2.5-kingbase/test-v1.0.1/packages.json \
  kingbase/thinkphp32-kingbase-test thinkphp32-kingbase-test 1.0.1
```

命令在新目录中生成测试工程，并安装正式适配包 `kingbase/thinkphp32-kingbase:1.0.1`。不会替换已有项目的依赖，也不需要在 Packagist 发布这两个包。

本版将 SQL 生成与执行、元数据与主键的用例按 MySQL、Oracle、SQL Server 和跨模式分目录。各项的运行模式和具体路径见[用例索引](kingbase-test-suite/PLAN-INDEX.md)。

## 配置并执行

按 [测试环境配置](kingbase-test-suite/README.md) 准备测试运行时和 PHPUnit，填写 `kingbase-test-suite/config/source-paths.json`（原版 ThinkPHP 3.2.5 的 `ThinkPHP/` 目录）和 `kingbase-test-suite/config/local.jsonc`（三种兼容模式的专用测试库）。

确认终端的 `php` 命令可用且启用了 JSON 扩展。它负责调度，实际用例由测试工程的 PHP 5.6 启动器执行。在新建测试工程的根目录执行：

```bash
composer list-cases
composer test
```

`list-cases` 不连接数据库；`test` 会创建、读写并清理测试对象，不能指向业务数据库。结果写入 `kingbase-test-suite/results/`。单独运行某种模式或用例的方法见测试环境配置。
