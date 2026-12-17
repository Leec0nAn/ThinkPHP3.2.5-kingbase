# ThinkPHP 3.2.5 测试包构建

安装和运行测试见[测试工程说明](PROJECT-README.md)。本页只说明如何从已提交的源码构建测试包。

## 构建

在仓库根目录执行，输出目录必须尚不存在：

```bash
bash packaging/thinkphp32-kingbase-test/build.sh \
  /path/to/thinkphp32-kingbase-test test/kingbase-integration v1.0.2
```

第二、三个参数分别指定测试代码和适配包的提交或标签。构建时检查两者的适配源码和 Composer 清单是否一致。输出不包含本机连接配置、驱动或测试结果。

发布时将导出目录的提交打上测试标签，`packages.json` 指向该标签的 GitHub 源码归档。
