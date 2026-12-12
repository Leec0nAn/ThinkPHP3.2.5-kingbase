# ThinkPHP 3.2.5 金仓测试工程

## 准备环境

启动 MySQL、Oracle、SQL Server 三种兼容模式的金仓专用测试库。测试账号需能创建、读写和清理测试对象。

在 Ubuntu 22.04 上安装 PHP 5.6 NTS 和测试工具。软件源未提供该版本时，先按 [PHP 软件源配置说明](https://packages.sury.org/php/README.txt) 添加软件源。

```bash
sudo apt update
sudo apt install php5.6-cli php5.6-xml php5.6-mbstring coreutils curl unzip
```

## 创建并配置测试工程

在已有 ThinkPHP 3.2.5 项目根目录（包含 `ThinkPHP/` 的目录）执行以下命令。将 `/驱动包目录/` 换成实际目录。

```bash
curl -fL https://getcomposer.org/download/2.2.31/composer.phar \
  -o /tmp/kingbase-composer-2.2.31.phar

kingbase_driver_dir="$(mktemp -d)"
tar -xf "/驱动包目录/KingbaseES_V9_X64_Linux_PHP_NTS_5.6.tar" \
  -C "$kingbase_driver_dir" --strip-components=1 \
  KingbaseES_V9_X64_Linux_PHP_NTS_5.6/pdo_kdb.so \
  KingbaseES_V9_X64_Linux_PHP_NTS_5.6/libkci.so.5

php5.6 -d "extension=$kingbase_driver_dir/pdo_kdb.so" \
  /tmp/kingbase-composer-2.2.31.phar create-project \
  --repository=https://raw.githubusercontent.com/Leec0nAn/ThinkPHP3.2.5-kingbase/test-v1.0.2/packages.json \
  kingbase/thinkphp32-kingbase-test thinkphp32-kingbase-test 1.0.2

cd thinkphp32-kingbase-test
mkdir -p kingbase-test-suite/runtime/installed/php56
cp "$kingbase_driver_dir/pdo_kdb.so" "$kingbase_driver_dir/libkci.so.5" \
  kingbase-test-suite/runtime/installed/php56/

curl -fL https://phar.phpunit.de/phpunit-5.7.27.phar \
  -o kingbase-test-suite/runtime/installed/phpunit/phpunit-5.7.27.phar
```

编辑 `kingbase-test-suite/config/local.jsonc`，在 `kingbase_mysql`、`kingbase_oracle` 和 `kingbase_sqlserver` 中填写对应的主机、端口、数据库名、账号和密码。

## 运行测试

在测试工程根目录运行全部用例：

```bash
kingbase-test-suite/runners/php56 /tmp/kingbase-composer-2.2.31.phar test
```

运行指定用例，例如验证 MySQL 模式的连接。兼容模式和用例编号见[用例索引](kingbase-test-suite/PLAN-INDEX.md)。

```bash
php5.6 kingbase-test-suite/runners/run_phpunit.php --run --delivery \
  --framework thinkphp3.2.5 --mode mysql --case '2.2.1@thinkphp3.2.5'
```

结果保存在 `kingbase-test-suite/results/`。
