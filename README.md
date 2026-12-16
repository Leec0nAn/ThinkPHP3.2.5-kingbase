# ThinkPHP 3.2.5 KingbaseES 数据库驱动

本项目为ThinkPHP 3.2.5提供独立的KingbaseES数据库适配包。应用通过
`DB_TYPE=kingbase`进入本包提供的`Think\Db\Driver\Kingbase`驱动，业务代码继续使用
ThinkPHP原有的`M()`、`D()`、`Model`、`query()`和`execute()`等接口，不需要修改
ThinkPHP 3.2.5框架源码。

数据库物理连接统一使用金仓官方`PDO_KDB`扩展及`kdb:` DSN。驱动在连接后识别或校验
KingbaseES兼容模式，并为MySQL、Oracle和SQL Server三种兼容模式选择相应的SQL方言、
元数据处理逻辑。新增结果沿用原Driver和Model的返回流程。

## 主要功能

- 通过`DB_TYPE=kingbase`接入ThinkPHP 3.2.5数据库工厂；
- 使用PDO_KDB建立KingbaseES连接，并输出不包含密码的连接诊断信息；
- 未配置模式时读取服务端`database_mode`自动选择方言；
- 显式配置模式时，在正式连接和重连阶段校验服务端实际模式；
- 按当前会话的搜索路径定位未限定的表名，不主动改变搜索路径；
- 处理三种兼容模式的标识符、分页、随机排序和批量写入差异；公共锁定片段沿用原Driver；
- 读取表、字段、主键及自增标记等元数据；SQL Server 兼容模式按实际主键约束和自增定义返回标记；
- 三模式均沿用`PDO::lastInsertId()`及原`Model::add()`返回流程，不替换主键读取方式；
- 支持事务和参数绑定；仅MySQL模式的二进制字段自动使用LOB绑定，Oracle、SQL Server模式沿用原绑定规则；
- `Model::procedure()`仅在MySQL模式沿用原Mysql Driver流程；Oracle、SQL Server模式不扩展该接口，普通存储过程仍可通过`execute()`调用；
- 保持`M()`、`D()`、`add()`、`find()`、`select()`、`save()`和`delete()`等业务调用方式不变。

## 代码结构

```text
ThinkPHP3.2.5-kingbase/
├── composer.json
├── README.md
├── LICENSE
├── bin/
│   └── kingbase-doctor
├── docs/
│   ├── Composer安装与配置指南.md
│   └── KingbaseES访问示例.md
├── examples/
│   └── config.php
└── src/Think/Db/Driver/
    ├── Kingbase.class.php
    └── Kingbase/
        ├── DialectInterface.class.php
        ├── Metadata.class.php
        ├── Mysql.class.php
        ├── Oracle.class.php
        └── Sqlsrv.class.php
```

各组件职责如下：

- `Kingbase.class.php`：统一主驱动，负责PDO_KDB连接、模式识别与校验、默认Schema发现、
  SQL执行、参数绑定、事务和元数据入口，新增结果沿用原框架流程；
- `DialectInterface.class.php`：定义模式标识、查询模板、标识符引用、分页和随机排序接口；
- `Mysql.class.php`：提供MySQL模式的查询模板、反引号引用、分页和随机排序表达式；
- `Oracle.class.php`：提供Oracle模式的查询模板、标识符处理、分页和随机排序表达式；
- `Sqlsrv.class.php`：提供SQL Server模式的查询模板、方括号引用、分页和随机排序表达式；
- `Metadata.class.php`：复用MySQL原表名查询、SQL Server原字段查询；MySQL和Oracle字段读取对接KingbaseES目录；
- `kingbase-doctor`：检查PHP、PDO_KDB和可选的KingbaseES连接环境；
- `examples/config.php`：提供可直接合并到ThinkPHP应用中的配置示例。

三种模式当前使用相同的锁定片段生成规则，直接继承原公共`Think\Db\Driver::parseLock()`，
不在各方言中重复实现。`lock()`仍是原Model接口；锁定片段是否加入最终SQL，取决于原查询模板或语句构造路径。

写入时的MySQL二进制表达式处理及自动LOB检测，在同一次
`insert()`、`insertAll()`或`update()`中按需读取一次字段结构并复用；下一次操作重新读取，
不增加跨操作的字段缓存。Oracle、SQL Server模式不再为自动LOB绑定查询字段结构；业务显式指定的绑定类型仍保留。

## 环境要求

- ThinkPHP 3.2.5；
- PHP 5.6；
- Composer 2.2 LTS；
- 与PHP ABI、TS/NTS和CPU架构匹配的金仓官方`pdo_kdb`扩展；
- `libkci`及其依赖能够被PHP进程加载。

金仓官方驱动可从[电科金仓接口驱动下载中心](https://www.kingbase.com.cn/download.html#drive)
获取。应根据KingbaseES版本、操作系统、CPU架构、PHP版本和TS/NTS模式选择对应的驱动包。

先确认PDO_KDB已加载：

```bash
php -m | grep -i pdo_kdb
php -r 'print_r(PDO::getAvailableDrivers());'
```

第二条命令的输出必须包含`kdb`。

## 安装

本包通过GitHub发布正式标签。安装前，先在应用中登记VCS仓库：

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/Leec0nAn/ThinkPHP3.2.5-kingbase.git"
        }
    ],
    "require": {
        "kingbase/thinkphp32-kingbase": "^1.0"
    }
}
```

或者执行：

```bash
composer config repositories.thinkphp32-kingbase vcs \
  https://github.com/Leec0nAn/ThinkPHP3.2.5-kingbase.git
composer require kingbase/thinkphp32-kingbase:^1.0
```

上述方式要求仓库已发布正式标签，例如`v1.0.0`。

传统ThinkPHP 3.2.5应用需要在入口文件中先加载Composer，再加载框架：

```php
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/ThinkPHP/ThinkPHP.php';
```

如果应用已经加载`vendor/autoload.php`，无需重复加载。

## 应用配置

将以下配置合并到`Application/Common/Conf/config.php`：

```php
<?php
return array(
    'DB_TYPE'       => 'kingbase',
    'DB_HOST'       => '127.0.0.1',
    'DB_PORT'       => '54321',
    'DB_NAME'       => 'test',
    'DB_USER'       => 'system',
    'DB_PWD'        => '<数据库密码>',
    'DB_CHARSET'    => 'utf8',
    'DB_PARAMS'     => array(),
    'DB_DEBUG'      => false,

    // 可选：auto、mysql、oracle或sqlserver；省略时自动识别。
    'DB_KDB_MODE'   => 'auto',
);
```

三种兼容模式统一使用`DB_TYPE=kingbase`。`DB_KDB_MODE`仅用于自动识别或显式声明
预期兼容模式，不用于切换数据库驱动类型。

Schema以数据库会话的默认值为准，适配层不执行`SET search_path`。旧的`DB_SCHEMA`
配置不再生效。原生SQL可使用`schema.table`限定对象，或由数据库端配置默认搜索路径。
Model字段识别遵循相应Driver规则；SQL Server字段读取不再额外解析Schema限定或方括号表名。

| KingbaseES兼容模式 | `DB_KDB_MODE`值 | 部署Schema示例（不自动设置） | 示例端口 |
| --- | --- | --- | --- |
| MySQL | `mysql` | `public` | `54321` |
| Oracle | `oracle` | 当前用户对应Schema，例如`system` | `54322` |
| SQL Server | `sqlserver` | `dbo` | `54323` |

未填写`DB_KDB_MODE`或设置为`auto`时，驱动连接后读取服务端`database_mode`。显式填写
模式时，该值表示期望模式，驱动仍会在正式连接及重连时进行二次校验；不一致时在业务SQL
执行前抛出异常。

## 使用示例

配置完成后，业务代码继续使用ThinkPHP 3.2.5原有接口。以下假设`user`表的`id`
为普通主键，由业务提供尚未使用的编号42：

```php
$user = M('User');

$id = 42;
$result = $user->add(array(
    'id'     => $id,
    'name'   => 'Alice',
    'status' => 1,
));

if (false === $result) {
    throw new RuntimeException($user->getDbError());
}

$row = $user
    ->where(array('id' => $id))
    ->find();
```

这里的`$id`是业务提供的主键，不是从`add()`返回值取得的编号。返回结果取决于所用
PDO_KDB版本及表结构，不能继续按旧驱动假定`lastInsertId()`总是返回`false`、`add()`总是返回1。
使用2026-11-04提供的新版驱动时，已测MySQL、SQL Server模式显式写入普通主键42后，
`add()`返回字符串`"42"`；主键不在首列时仍可能取得首列文本而非主键值。
本包不在适配层修正这些驱动返回差异，详见[新增返回值与主键](docs/KingbaseES访问示例.md#5-新增返回值与主键)。

如果应用已经定义`UserModel`，仍可使用：

```php
$user = D('User');
$rows = $user->where(array('status' => 1))->select();
```

直接通过`query()`或`execute()`提交的原生SQL必须符合当前KingbaseES兼容模式，本驱动
不会在MySQL、Oracle和SQL Server语法之间自动翻译任意原生SQL或DDL。

完整安装步骤和使用示例见：

- [Composer安装与配置指南](docs/Composer安装与配置指南.md)
- [KingbaseES访问示例](docs/KingbaseES访问示例.md)

## 环境诊断

安装后可以执行：

```bash
vendor/bin/kingbase-doctor
```

未配置连接环境变量时，该命令只检查PHP和PDO_KDB。需要检查真实连接时设置：

```bash
export KDB_HOST=127.0.0.1
export KDB_PORT=54321
export KDB_DBNAME=test
export KDB_USER=system
export KDB_PASSWORD='<数据库密码>'
export KDB_MODE=mysql

vendor/bin/kingbase-doctor
```

诊断输出不会主动打印数据库密码。
