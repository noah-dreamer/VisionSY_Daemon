# 更简单的部署方案

统一前提：生产 Dashboard 沿用 Cloudflare Pages + Functions + KV，服务器只处理 Daemon。以下只比较 Daemon 的交付方式。

| 方案 | 使用方式 | 优点 | 代价 / 状态 |
| --- | --- | --- | --- |
| A：源码 + 普通 Compose | `.env` + `docker compose up -d --build --wait` | 立即可用，透明，无安装脚本 | 目标主机需要源码与构建资源；本次已采用 |
| B：发布版本镜像 + Compose（推荐下一步） | 下载两份模板，填写 `.env`，`docker compose pull` 后 `up -d --wait` | 部署机不需要 PHP、Node、Composer 或源码；版本固定、更新流程短 | 需要建立镜像 CI 与发布流程；当前尚未发布官方镜像 |
| C：拆分数据库和应用进程 | app、worker、scheduler 共用一个发布镜像，MariaDB 独立服务 | 数据库升级、任务重启和扩容可以分开 | 需要调整现有生产启动方式并验证卷迁移，不能直接改几个服务名就上线 |

建议先用 A 清理当前流程，再做 B；有数据库独立运维或多实例需求时再做 C。不需要重写一个新的交互安装器，也不需要引入 Kubernetes。

B 的最小交付物为 `compose.yaml`、`.env.example`、一页初始化说明。GitHub Actions 为每个发行 tag 构建并发布固定版本镜像（含前端资源与锁定依赖），发行页提供模板；部署配置引用固定版本或 digest，避免生产依赖浮动 latest。镜像内不含真实环境配置与数据。

初始化保留现有 Artisan 命令：默认组、默认媒体源、管理员及管理密钥。更新采用显式备份、pull、up、健康检查；不自动覆盖既有密钥、密码或卷，也不自动变更宿主机 Docker 设置。

C 是后续运行架构选择，不应与 B 的镜像发布强绑定。可先发布当前单容器 Daemon 镜像，等确有运维需求再拆分；若决定直接面向长期生产，独立 MariaDB 是更清晰的边界。
