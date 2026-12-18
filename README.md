# ThinkPHP 3.2.5 金仓测试工程

## 准备环境

启动 MySQL、Oracle、SQL Server 三种兼容模式的金仓专用测试库。测试账号需能创建、读写和清理测试对象。

以下以 Ubuntu 22.04 和 PHP 5.6 NTS 为例。若软件源没有所需 PHP 版本，参考 [Ubuntu PHP 软件源说明](https://launchpad.net/~ondrej/+archive/ubuntu/php)配置后再安装。

```bash
sudo apt update
sudo apt install php5.6-cli php5.6-xml php5.6-mbstring coreutils curl unzip
```

## 创建测试工程

在包含 `ThinkPHP/` 的原项目根目录创建 `kingbase-driver/`。解压 `KingbaseES_V9_X64_Linux_PHP_NTS_5.6.tar`，将 `pdo_kdb.so` 和 `libkci.so.5` 放入该目录。以下命令在原项目根目录执行：

```bash
curl -fL https://getcomposer.org/download/2.2.31/composer.phar \
  -o /tmp/kingbase-composer-2.2.31.phar

php5.6 -d "extension=./kingbase-driver/pdo_kdb.so" \
  /tmp/kingbase-composer-2.2.31.phar create-project \
  --repository=https://raw.githubusercontent.com/Leec0nAn/ThinkPHP3.2.5-kingbase/refs/heads/test/kingbase-integration/packaging/thinkphp32-kingbase-test/packages.json \
  kingbase/thinkphp32-kingbase-test
```

## 配置测试工程

在新建的 `thinkphp32-kingbase-test/` 目录打开终端，下载 PHPUnit。测试工程使用原项目 `kingbase-driver/` 中的驱动。

```bash
curl -fL https://phar.phpunit.de/phpunit-5.7.27.phar \
  -o kingbase-test-suite/runtime/installed/phpunit/phpunit-5.7.27.phar
```

编辑 `kingbase-test-suite/config/local.jsonc`，为 `kingbase_mysql`、`kingbase_oracle` 和 `kingbase_sqlserver` 填写主机、端口、数据库名、账号和密码。

## 运行测试

在 VS Code 中打开测试工程下的 `kingbase-test-suite/`，选择「终端 → 运行任务」，再选择「金仓测试：运行全部交付用例」或「金仓测试：运行指定测试类」。

也可在测试工程根目录执行命令：

### 运行全部交付用例

```bash
kingbase-test-suite/runners/php56 /tmp/kingbase-composer-2.2.31.phar test
```

### 运行指定用例

在 `kingbase-test-suite/PLAN-INDEX.md` 中查找模式和用例编号。例如，运行 MySQL 连接用例：

```bash
php5.6 kingbase-test-suite/runners/run_phpunit.php --run --delivery \
  --framework thinkphp3.2.5 --mode mysql --case '2.2.1@thinkphp3.2.5'
```

结果保存在 `kingbase-test-suite/results/`。
