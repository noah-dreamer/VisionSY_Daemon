# 部署入口

生产使用 **Daemon + Cloudflare Pages 面板**，无需安装器或 Dashboard 容器。

| 用途 | 入口 |
| --- | --- |
| 生产 Daemon | [生产说明](PRODUCTION.md)、`compose.yaml`、`.env.example` |
| 本机现有测试环境 | [本机测试说明](LOCAL-TEST.md)，配置集中于 `~/docker-compose/visionsy-test/` |
| Laravel 开发 | [docker/README.md](docker/README.md)，`docker/compose.yaml` + `docker/compose.dev.yaml` |
| 后续部署方式选择 | [方案比较](DEPLOYMENT-OPTIONS.md) |

项目不安装 Docker、不修改主机网络，也不自动接管其他 Compose 项目。实际运行配置与数据留在宿主机部署目录；仓库维护可复用模板。
