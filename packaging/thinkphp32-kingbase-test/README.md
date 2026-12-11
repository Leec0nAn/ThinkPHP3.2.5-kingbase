# ThinkPHP 3.2.5 独立测试包构建

从已提交的测试分支导出测试套件，给发布工程配置独立包名和正式适配依赖。不复制适配源码，也不读取工作区的数据库配置、驱动、测试结果或未提交变更。

## 安装已发布的测试包

用已启用 PDO_KDB 的 PHP 5.6 NTS 和 Composer 2.2 执行：

```bash
composer create-project \
  --repository=https://raw.githubusercontent.com/Leec0nAn/ThinkPHP3.2.5-kingbase/test-v1.0.2/packages.json \
  kingbase/thinkphp32-kingbase-test thinkphp32-kingbase-test 1.0.2
```

Composer 会创建独立目录并安装正式适配包 `1.0.1`。在已有 ThinkPHP 3.2.5 项目根目录创建测试工程时，无需手动配置原版框架路径。按新目录的 README 准备测试运行时和专用测试库后，执行 `composer test`。

## 构建

在适配仓库根目录执行，输出目录必须尚不存在：

```bash
bash packaging/thinkphp32-kingbase-test/build.sh \
  /path/to/thinkphp32-kingbase-test test/kingbase-integration v1.0.1
```

第二、三个参数分别指定测试分支上的源码提交和正式适配源码的 Git 提交。两边的适配源码和 Composer 清单必须一致；构建会拒绝不匹配的提交。从 1.0.1 起，导出目录作为独立的发布提交，不合入测试开发分支；测试标签标记该发布提交，`packages.json` 指向同一仓库的 GitHub 标签归档，不需要上传 Release 附件。
