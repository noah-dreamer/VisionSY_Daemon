# Laravel 开发环境

本目录只负责开发及自动化测试；生产见 [普通 Compose 部署](../PRODUCTION.md)，本机现有测试实例见 [本机测试说明](../LOCAL-TEST.md)。

| 文件 | 用途 |
| --- | --- |
| `compose.yaml` + `compose.dev.yaml` | Laravel app / worker / scheduler / MariaDB / Vite 开发服务 |
| `.env.example` | 开发环境模板 |
| `compose.test.yaml` | 可选 Daemon 测试覆盖，叠加在 `../compose.yaml` 上，安装 PHPUnit 依赖 |
| `test.mjs` | 隔离数据库和临时媒体目录的 PHP 测试入口 |

从 Daemon 仓库根目录：

```bash
cd deploy/docker
cp .env.example .env
# 配置 APP_KEY、数据库密码、INTERNAL_API_SECRET 和媒体挂载路径后：
docker compose -f compose.yaml -f compose.dev.yaml --env-file .env up -d --build
# 仅开发环境需要显式迁移：
docker compose -f compose.yaml -f compose.dev.yaml --env-file .env exec app php artisan migrate
```

默认网站 8000、Vite 5173；与其他实例同时运行时先调整端口。此开发栈不属于本机默认运行的 Daemon 测试项目。

```bash
# 在 Daemon 仓库根目录测试现有开发栈：
node deploy/docker/test.mjs
# 测试本机独立 Daemon：
node deploy/docker/test.mjs --daemon-container visionsy-split-test-daemon-1
```

生产不再使用 init/deploy 安装脚本、compose.prod/install 或 Dashboard Compose。账号初始化保留为显式 Artisan 命令。
