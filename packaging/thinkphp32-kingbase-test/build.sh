#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 3 ]]; then
    printf '%s\n' '用法：build.sh <新输出目录> <测试分支提交> <正式适配提交>' >&2
    exit 2
fi

package_files=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)
project_root=$(git -C "$package_files" rev-parse --show-toplevel)
test_revision=$(git -C "$project_root" rev-parse --verify --end-of-options "$2^{commit}")
adapter_revision=$(git -C "$project_root" rev-parse --verify --end-of-options "$3^{commit}")

if ! git -C "$project_root" diff --quiet "$test_revision" "$adapter_revision" -- src composer.json; then
    printf '%s\n' '正式适配源码与测试分支不一致，请核对发布版本。' >&2
    exit 1
fi

mkdir -- "$1"
output_root=$(cd -- "$1" && pwd -P)
git -C "$project_root" archive "$test_revision" kingbase-test-suite | tar -xf - -C "$output_root"
git -C "$project_root" archive "$adapter_revision" LICENSE | tar -xf - -C "$output_root"

cp -- "$package_files/composer.json" "$output_root/composer.json"
cp -- "$package_files/composer.lock" "$output_root/composer.lock"
cp -- "$package_files/packages.json" "$output_root/packages.json"
cp -- "$package_files/PROJECT-README.md" "$output_root/README.md"
cp -- "$package_files/project.gitignore" "$output_root/.gitignore"
cd -- "$output_root"
git apply --recount "$package_files/test-suite.patch"
printf '已生成 %s（测试 %s，正式适配 %s）\n' "$output_root" "$test_revision" "$adapter_revision"
