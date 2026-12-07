# 生产部署：普通 Docker Compose

服务器只运行 Daemon，Dashboard 使用现有 Cloudflare Pages 项目。当前实现是一个 Daemon 容器，内置 FrankenPHP、MariaDB、队列与调度器；不需要交互安装脚本。

## 准备

宿主机已有 Docker Engine 和 Compose；NAS 如需 SMB/NFS，由宿主机先挂载。使用 `deploy/compose.yaml` 作为模板；在本机统一管理时，将它复制到 `~/docker-compose/<实例>/compose.yaml` 并将 `build.context` 改为本地源码 `web/` 的绝对路径，环境模板复制为同目录 `.env`。

从源码目录直接部署则执行：

```bash
cd deploy
cp .env.example .env
```

编辑 `.env`，至少配置：

- `APP_KEY`：独立生成的 Laravel 密钥；不要在已有数据上重新生成。
- `DB_PASSWORD`、`DB_ROOT_PASSWORD`、`INTERNAL_API_SECRET`：各自独立随机值。
- `DAM_HOST_MANAGED`：宿主机媒体目录，建议绝对路径。
- `APP_URL`：媒体网站实际 URL。
- `DASHBOARD_URL` 与 `MANAGEMENT_ALLOWED_ORIGINS`：实际 Pages 面板来源。
- `DAEMON_PORT`、`DAEMON_BIND_IP`：网站发布地址，数据库不对外发布。
- 新注册账号需内网激活时：独立 `INTRANET_PROBE_SECRET`、浏览器可达的 `INTRANET_PROBE_URL`，以及仅服务器内网接口的 `INTRANET_PROBE_BIND_IP`。同时启用下述探测服务；只启动 Daemon 不能完成此配置。

可用 Python 生成 APP_KEY，输出直接保存到受控配置中：

```bash
python3 -c 'import base64,secrets;print("base64:"+base64.b64encode(secrets.token_bytes(32)).decode())'
python3 -c 'import secrets;print(secrets.token_hex(32))'
```

启动和查看状态：

```bash
docker compose up -d --build --wait --wait-timeout 300
docker compose ps
docker compose logs --tail 50 daemon
```

需要内网可达性激活时，使用同目录的附加 Compose（具体边界见[隔离演练手册](RESTORE-REHEARSAL.md)）：

```bash
docker compose -f compose.yaml -f compose.intranet-probe.yaml up -d --build --wait --wait-timeout 300
```

网站和探测服务共享独立密钥，探测服务只对准确的 `APP_URL` Origin 返回证明。默认 loopback 绑定仅供本机测试；不要把其他用户浏览器的 `localhost` 当服务器，也不要把探测服务开放到公网。

启动过程执行增量迁移，不创建演示账号。首次空库初始化：

```bash
docker compose exec daemon php artisan db:seed --class=ProductionSeeder --force
docker compose exec daemon php artisan media:init-managed-source
docker compose exec daemon php artisan visionsy:ensure-admin admin@example.com --if-missing
docker compose exec daemon php artisan visionsy:management-key admin@example.com --name=Dashboard
```

管理员初始密码及管理密钥只显示一次，保存后通过面板添加 Daemon。邮件服务在面板中配置 SMTP，默认日志模式不能发送注册邮件。

## Pages 面板与连接

使用 Dashboard 仓库 README 中的 Git 集成设置、构建命令 `npm run build`、输出 `public`、KV 与两个 secret。不部署 Dashboard Docker。Pages 的 [Git 集成](https://developers.cloudflare.com/pages/configuration/git-integration/)负责自动构建，[Functions KV 绑定](https://developers.cloudflare.com/pages/functions/bindings/#kv-namespaces)用于账号与加密连接同步。

面板由管理员浏览器直接连接 Daemon；生产 Daemon 必须提供浏览器可访问的有效 HTTPS，且允许实际面板 Origin。HTTPS 可由现有反向代理终结，Daemon 容器继续提供 HTTP。Pages 不替 Daemon 提供访问隧道，不代理图片与备份。

## 更新、停止与备份

```bash
# 先备份数据库、媒体原件和 .env，再更新源码：
docker compose up -d --build --wait --wait-timeout 300
# 暂停服务，保留数据：
docker compose stop
```

当前仍从源码构建；没有对外发布的官方预构建镜像，不能直接用一个假定的 GHCR 地址替换。后续建议见 [方案比较](DEPLOYMENT-OPTIONS.md)。

保留 db_data、storage 和媒体目录，以及原 APP_KEY 与数据库密码。面板数据库备份不包含媒体与 APP_KEY。避免使用 `down -v` 删除数据；升级数据库后不能仅靠换回旧镜像保证回退，应配合备份恢复。

首次启用校园网激活、NAS 挂载、完整恢复和镜像回退，请按[隔离演练手册](RESTORE-REHEARSAL.md)先验证；测试收件器通过不代表生产 SMTP 服务已经验证。
