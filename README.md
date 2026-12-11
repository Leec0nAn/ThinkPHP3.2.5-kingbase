# ThinkPHP 3.2.5 金仓独立测试工程

本工程用于执行 ThinkPHP 3.2.5 的 KingbaseES 兼容性测试，覆盖 MySQL、Oracle、SQL Server 三种模式。测试用例随本工程交付，正式适配代码由 Composer 从适配仓库安装，不需要把测试代码装进业务项目。

## 创建测试工程

使用已启用 PDO_KDB 的 PHP 5.6 NTS 和 Composer 2.2。在已有 ThinkPHP 3.2.5 项目根目录执行以下命令：

```bash
composer create-project \
  --repository=https://raw.githubusercontent.com/Leec0nAn/ThinkPHP3.2.5-kingbase/test-v1.0.2/packages.json \
  kingbase/thinkphp32-kingbase-test thinkphp32-kingbase-test 1.0.2
```

命令在新目录中生成测试工程，并安装正式适配包 `kingbase/thinkphp32-kingbase:1.0.1`。不会替换已有项目的依赖，也不需要在 Packagist 发布这两个包。

测试工程会自动使用上一级项目的 `ThinkPHP/`，无需填写 `thinkphp_base`。如果安装在其他目录，可在 `kingbase-test-suite/config/source-paths.json` 手动指定原版源码路径。

## 配置并执行

按[测试环境配置](kingbase-test-suite/README.md)准备驱动、客户端库和 PHPUnit，并在 `kingbase-test-suite/config/local.jsonc` 中填写三种兼容模式的专用测试库。用例名称和运行模式见[用例索引](kingbase-test-suite/PLAN-INDEX.md)。

确认终端的 `php` 命令可用且启用了 JSON 扩展。它负责调度，实际用例由测试工程的 PHP 5.6 启动器执行。在新建测试工程的根目录执行：

```bash
composer list-cases
composer test
```

`list-cases` 不连接数据库；`test` 会创建、读写并清理测试对象，不能指向业务数据库。结果写入 `kingbase-test-suite/results/`。单独运行某种模式或用例的方法见测试环境配置。
