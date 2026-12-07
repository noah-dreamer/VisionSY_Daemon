# 本机 Daemon 测试环境

本机所有实际部署的 Compose 配置集中在 `~/docker-compose/`；VisionSY 使用 `~/docker-compose/visionsy-test/`。源码仓库保留的是通用模板，不是另一套本机部署入口。

```bash
cd ~/docker-compose/visionsy-test
docker compose ps
docker compose up -d --build --wait --wait-timeout 300
docker compose logs --tail 50
docker compose stop
```

| 内容 | 位置 |
| --- | --- |
| 媒体测试站点 | `http://127.0.0.1:18080` |
| 项目名 | `visionsy-split-test`（保留以复用原测试卷） |
| 部署文件 | `~/docker-compose/visionsy-test/compose.yaml` |
| 环境配置 | 同目录 `.env` |
| 测试媒体、凭据及之前的备份 | 同目录 `media/`、`credentials.json`、`backups/` |
| 本次旧安装器及旧实例备份 | `~/docker-compose/_archive/`，查看其中 `LATEST` |

生产面板推荐现有 Cloudflare Pages；本机不再常驻 Dashboard 容器，18090 端口已释放。本机 Daemon 仍提供 HTTP 测试服务，不能直接让 HTTPS Pages 面板连接这个 HTTP 地址；开发联调用临时本地静态面板，或先为 Daemon 配置有效 HTTPS。

测试镜像包含 Composer dev 依赖，PHP 测试仍使用隔离测试库：

```bash
node deploy/docker/test.mjs --daemon-container visionsy-split-test-daemon-1
```

浏览器联调时，在 Dashboard 仓库临时启动静态服务器（用完停止，不作为部署服务）：

```bash
npm ci
npm run build
HOST=127.0.0.1 PORT=8090 npm start
```

另一个终端执行 `PLAYWRIGHT_MODULE=/absolute/path/to/playwright-core/index.mjs node test/direct.browser.mjs`。凭据默认从 `~/docker-compose/visionsy-test/credentials.json` 读取，也可用 `VISIONSY_LAYOUT_CREDENTIALS` 指定。该测试会创建并删除临时用户与备份，只应连接测试实例。

旧 `visionsy-production-app-1`、旧安装卷、旧 Dashboard 容器与旧 Dashboard 数据卷已备份后移除；旧 `VisionSY_Private` 路径也已归档。其他应用没有重启，数据路径保持不变。
