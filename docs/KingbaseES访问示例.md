# ThinkPHP 3.2.5 KingbaseES访问示例

安装并配置KingbaseES驱动后，应用继续使用ThinkPHP 3.2.5原有的`M()`、`D()`、`Model`及增删改查、原生SQL和事务接口。本驱动没有新增另一套业务访问API。

本文仅说明原有接口连接KingbaseES后的基本使用方式。完整的ThinkPHP接口定义仍以ThinkPHP 3.2.5官方文档和原框架源码为准。

## 1. 原有接口与适配范围

应用可以继续使用以下接口：

- 数据访问对象：`M()`、`D()`和`Model`；
- 查询设置：`field()`、`where()`、`join()`、`group()`、`having()`、`order()`和`limit()`；
- 数据操作：`add()`、`addAll()`、`find()`、`select()`、`save()`和`delete()`；
- 原生SQL：`query()`和`execute()`；
- 事务：`startTrans()`、`commit()`和`rollback()`。

这些方法均为ThinkPHP 3.2.5原有接口。本驱动在数据库Driver层处理PDO_KDB连接、兼容模式、SQL方言、元数据和事务差异；新增结果沿用原Driver和Model的返回流程。

## 2. 使用M()访问数据表

如果应用没有为数据表定义专门的Model类，可以使用`M()`创建通用Model对象：

```php
$user = M('User');
```

该调用取得用于访问`user`表的`Think\Model`对象，本身不会立即执行SQL。实际调用`find()`、`select()`、`add()`、`save()`或`delete()`时，框架才进入数据库执行流程。

查询一条记录：

```php
$row = M('User')
    ->where(array('id' => 1))
    ->find();
```

查询多条记录：

```php
$rows = M('User')
    ->field('id,name,status')
    ->where(array('status' => 1))
    ->order('id DESC')
    ->select();
```

## 3. 使用D()加载业务Model

如果应用已经定义`UserModel`，可以继续使用：

```php
$user = D('User');
$rows = $user->where(array('status' => 1))->select();
```

`D('User')`按照ThinkPHP 3.2.5原有规则查找并实例化应用定义的`UserModel`。KingbaseES适配不会改变业务Model的装载方式。

## 4. 基础增删改查

以下CRUD示例假设当前Schema中已经存在`user`表，包含普通主键`id`及`name`、`status`字段，由业务提供尚未使用的编号42。数据库自动生成主键时的返回值见第5节，不能直接把影响行数当作主键。

### 4.1 新增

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
```

本例数据库保存的主键是业务提供的42。`$result`是接口执行结果，不能用它替代`$id`。后续查询、更新和删除继续使用已知主键`$id`。

### 4.2 查询

```php
$row = M('User')
    ->where(array('id' => $id))
    ->find();
```

### 4.3 更新

```php
$affected = M('User')
    ->where(array('id' => $id))
    ->save(array(
        'name'   => 'Alice Updated',
        'status' => 0,
    ));
```

### 4.4 删除

```php
$affected = M('User')
    ->where(array('id' => $id))
    ->delete();
```

删除和更新操作必须提供明确条件。为保持ThinkPHP 3.2.5原Driver行为，Oracle模式会按原基础Driver生成带`order()`或`limit()`选项的写入SQL，该SQL可能由数据库返回语法错误；SQL Server模式会沿用原Sqlsrv Driver并忽略写操作中的`order()`和`limit()`，实际修改范围仍由`where()`条件决定。需要限制写入数量时，应先查询目标记录主键，再使用明确的主键条件执行更新或删除。

## 5. 新增返回值与主键

三种兼容模式均保留原Driver在INSERT成功后调用`PDO::lastInsertId()`的流程。原`Model::add()`取得有效生成编号时返回该编号，否则保留插入操作的影响行数。驱动不补充`LAST_INSERT_ID()`、`SCOPE_IDENTITY()`、`@@IDENTITY`或`CURRVAL`等替代查询，也不屏蔽PDO返回的历史编号。

使用2026-11-04提供的新版PDO_KDB、PHP5.6及当前各模式专向库时，已测返回行为如下：

| 场景 | PDO及`add()`观察值 | 说明 |
| --- | --- | --- |
| MySQL自增主键或SQL Server Identity主键位于首列，生成编号2 | 字符串`"2"` | 简单自动编号场景能够取得生成值 |
| MySQL、SQL Server模式向普通主键表显式写入`id=42` | 字符串`"42"` | 不能将其描述为影响行数1；与原生对照的返回行为差异另行记录 |
| 三种模式表结构为`label、id`，数据库生成主键2 | 首列`label`的文本 | 已测`lastInsertId()`及TP新增结果仍未取得主键；不代表INSERT未写入 |

旧版本PDO_KDB曾返回`false`，此时成功单行`add()`按原流程返回影响行数整数1。这是历史观察，不是新版驱动的固定返回约定；也不是将布尔值`false`转换成整数1。

新增失败时仍报告实际错误或返回`false`，不能把失败当作成功。数据库生成主键时，应用应了解所用PDO驱动的实际返回行为；本文不保证不同版本驱动均有相同返回值。

### 5.1 Oracle显式序列示例

适配层在Oracle模式下不附加`RETURNING`，也不自动为缺少主键的输入注入序列。新版PDO_KDB可能在执行过程中追加`RETURNING *`，这与适配层生成的SQL应分别观察。默认值、触发器或Identity等生成方式由数据库表定义；没有任何生成方式且未提供必填主键时，仍由数据库报错。

例如业务显式使用序列生成主键：

```php
$result = M('User')->add(array(
    'id'   => array('exp', 'user_seq.NEXTVAL'),
    'name' => 'Alice',
));
```

如果数据库实际生成主键200，应分别核对实际保存值与`$result`，不能仅凭插入成功就认定接口已取得正确主键。此路径不新增`CURRVAL`补偿查询，返回结果仍由原框架和PDO_KDB决定。

此处保留原框架的PDO调用，不保证不同PDO驱动的错误通道相同：已测原生PDO_OCI调用报IM001，旧PDO_KDB曾返回false，新版需按实际结果核对；不人为制造相同异常，也不把该差异描述为已完全一致。

## 6. 批量新增

使用ThinkPHP 3.2.5原有`addAll()`接口。沿用第4节的普通主键表，业务分别提供尚未使用的编号43和44：

```php
$result = M('User')->addAll(array(
    array(
        'id'     => 43,
        'name'   => 'Alice',
        'status' => 1,
    ),
    array(
        'id'     => 44,
        'name'   => 'Bob',
        'status' => 1,
    ),
));
```

同一次批量新增中，各行数据的字段集合和顺序应保持一致。驱动根据当前兼容模式生成批量写入SQL，并通过PDO_KDB执行。

## 7. 分页查询

业务代码继续使用原有`limit()`接口：

```php
$rows = M('User')
    ->where(array('status' => 1))
    ->order('id ASC')
    ->limit(10, 20)
    ->select();
```

驱动根据KingbaseES兼容模式生成相应的分页SQL。需要稳定分页结果时，应同时设置确定的`order()`排序条件。

## 8. 原生SQL

应用可以继续使用`query()`和`execute()`。

查询示例：

```php
$rows = M()->query(
    'SELECT * FROM user WHERE status = 1'
);
```

写入示例：

```php
$affected = M()->execute(
    'UPDATE user SET status = 0 WHERE id = 1'
);
```

直接提交的原生SQL必须符合当前KingbaseES兼容模式。本驱动不会在MySQL、Oracle和SQL Server语法之间自动翻译任意原生SQL，也不会自动转换`CREATE TABLE`、`ALTER TABLE`或`CREATE SEQUENCE`等DDL。

推荐优先使用Model及链式查询接口，让驱动根据当前兼容模式生成SQL。

## 9. 事务提交与回滚

应用继续使用ThinkPHP 3.2.5原有事务接口：

```php
$user = M('User');

$user->startTrans();

try {
    $result = $user->add(array(
        'id'     => 45,
        'name'   => 'Alice',
        'status' => 1,
    ));
    if (false === $result) {
        throw new RuntimeException($user->getDbError());
    }

    $affected = $user
        ->where(array('id' => 45))
        ->save(array('status' => 0));
    if (false === $affected) {
        throw new RuntimeException($user->getDbError());
    }

    $user->commit();
} catch (\Exception $e) {
    $user->rollback();
    throw $e;
}
```

事务中的查询和写入使用同一物理连接，直至提交或回滚完成。发生约束冲突、锁超时、死锁或连接异常后，应先完成必要的回滚，再继续使用连接。

## 10. 使用注意事项

- 三种兼容模式统一配置`DB_TYPE=kingbase`；
- 推荐使用`DB_KDB_MODE=auto`自动识别服务端模式；
- 显式配置模式时，驱动仍会在正式连接和重连阶段校验实际模式；
- 原生SQL和DDL必须符合当前兼容模式；
- 复杂数据类型的实际可用范围取决于KingbaseES版本、兼容模式和PDO_KDB版本。
