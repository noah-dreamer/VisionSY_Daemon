# 隔离恢复、回退与内网激活

只在独立 Compose 项目、独立卷和测试媒体目录演练。生产更新前保留旧镜像与完整备份；本手册不授权修改生产环境。

## 备份集

在 Dashboard「数据库备份」创建任务，等待完成并下载 `.sql.gz`。确认归档可解压且包含 SQL 表结构。它只包含数据库，不包含媒体和应用密钥。

同时保存以下内容到权限受限的位置，禁止提交到 Git：

- 媒体目录，包括每个图库的 `preview/`。
- Daemon 的 `storage` 卷，包括头像、会话和已完成的备份文件。
- 原配置中的 `APP_KEY`、数据库凭据、内网探测共享密钥及对应版本的配置。不要重新生成 APP_KEY。
- 当前与上一版镜像的完整 ID、两仓库提交 SHA。

完整备份需要维护窗口：先暂停其他用户的上传、管理操作和外部共享目录写入，再从 Dashboard 创建备份。备份完成后停止该实例的 web、worker、scheduler，复制媒体与 storage，随后恢复这三个进程。本轮在没有其他写入者的隔离实例按此顺序演练；在线 SQL 备份不能保证与仍在变化的媒体目录形成同一时点的快照。

## 恢复演练

1. 为恢复实例准备新项目名、新卷名、媒体副本和未占用的 loopback 端口。核对 `docker compose config` 的挂载和卷名，避免引用源实例卷；输出可能含秘密，只在本机检查。
2. 使用原 APP_KEY 和匹配的数据库名启动空实例，确认健康检查通过。空库首次初始化只运行 `ProductionSeeder`、`media:init-managed-source` 与 `visionsy:ensure-admin`；不要运行会创建演示数据的 `DatabaseSeeder`。
3. 停止恢复实例的 `application:web`、`application:worker` 和 `application:scheduler`，保留内置数据库进程。使用实际 Supervisor 配置，例如 `docker compose exec daemon supervisorctl -c /etc/visionsy/supervisord.conf stop 'application:*'`。将 SQL 解压后通过标准输入导入该实例的 MariaDB。口令从容器环境读取，不放入命令参数或日志。
4. 把媒体副本挂载到原容器路径，把 storage 副本复制到恢复实例的 storage 卷。检查实际处理进程对媒体和 `preview/` 的读写权限。
5. 在恢复实例中执行增量迁移与 `optimize:clear`。worker 仍停止时执行：

   ```bash
   php -d disable_functions= artisan visionsy:reconcile-restored-backups --restored
   ```

   SQL 快照会包含创建它的备份任务的“处理中”记录。此命令校验恢复的 gzip 文件，将这些记录归为完成或失败，并移除快照中对应的备份队列任务。不会清除其他业务队列。缺少 `--restored` 时拒绝执行；重复执行应报告零项变更。

6. 启动恢复实例三个应用进程。用本地 Dashboard 新建该实例连接，验证原管理密钥、加密邮件配置、用户/图库/素材数量，再从原生网站登录、预览并下载原件校验内容。仅能解压 SQL 不算恢复成功。
7. 在同一浏览器中重启测试 Daemon，检查连接、登录会话、媒体 ID、元数据和预览仍存在。

SQL 导入的实际命令形式如下。必须先检查当前 Compose 项目及卷确实属于独立恢复实例：

```bash
gzip -dc /absolute/private/database.sql.gz | docker compose exec -T daemon sh -c 'MYSQL_PWD="$DB_PASSWORD" mariadb --user="$DB_USERNAME" --database="$DB_DATABASE"'
docker compose exec daemon php -d disable_functions= artisan migrate --force
docker compose exec daemon php artisan optimize:clear
docker compose exec daemon php -d disable_functions= artisan visionsy:reconcile-restored-backups --restored
docker compose exec daemon supervisorctl -c /etc/visionsy/supervisord.conf start 'application:*'
```

源实例和恢复实例的应用进程都应在复制文件时停止；不要让空恢复实例自动扫描正在复制的媒体。恢复实例应使用独立会话 Cookie，避免本机不同端口间串用会话。停止/启动后检查三个应用进程状态及完整健康检查。

2026-12-07 最终独立项目实测了真实浏览器下载 SQL、独立卷恢复、原 APP_KEY/探测密钥、原管理密钥鉴权、加密 SMTP 配置解密、JPEG/RAW/视频的媒体 ID、实际预览与原件字节一致。恢复后又完成实际 SMTP 验证码、探测服务停启激活、邮件重置链接与新密码登录。备份状态校正第一次完成 1 项、移除 1 个相应队列任务，第二次零变更。私有快照和日志不进入仓库。

## 镜像回退

先标记已验证镜像，使用仅改变 `services.daemon.image` 的 override 在恢复项目中回退；等待完整健康检查，再重复上述浏览器检查。随后切回新镜像并再次核对数据。

本轮已实测两个不同镜像之间的回退和再升级。该次变更没有数据库迁移；这不能证明未来任意数据库版本都兼容回退。若数据库结构或 MariaDB 版本发生变化，应在全新卷恢复与旧镜像匹配的完整备份，不能只换回旧镜像。禁止用 `down -v` 清理现有部署数据。

最终回退点为已验证 RAW 修复的 `be40690`，本地标签 `visionsy-daemon:readiness-raw-verified`；新候选为 `5599c09`。两个完整镜像 ID 均记录在私有验收断点。镜像没有上传公共 registry，不能假定能从外部拉取。回退 override 只设置 `services.daemon.image`，使用 `--no-build --wait`，并核对运行容器实际镜像 ID。浏览器再次检查数据数量、原密钥/加密设置，以及 JPEG/RAW/视频预览和原件；随后移除 override 再重复检查。

## 内网可达性激活

激活核验浏览器能否访问预先配置的内网检测服务，不根据用户 IP/CIDR 判定，也不由 Daemon ping 自己。浏览器取得绑定会话挑战的短期签名证明，Daemon 校验后才激活账号；普通前端布尔值不能完成激活。

在私有 `.env` 设置独立随机 `INTRANET_PROBE_SECRET`，供 Daemon 与检测服务共享；`INTRANET_PROBE_URL` 填用户浏览器实际可达的服务地址。使用：

```bash
docker compose -f compose.yaml -f compose.intranet-probe.yaml up -d --build --wait
```

`INTRANET_PROBE_BIND_IP` 默认 loopback，供本机演练。实际部署需绑定服务器的内网接口，保持该服务仅内网可达，不通过公网反向代理、隧道或端口转发开放。`APP_URL` 应为网站的准确 Origin（协议、主机、端口）；检测服务只向这个来源返回证明。开发 Compose 使用 `--profile intranet` 启用同一检测服务。

网站与检测服务的时钟应同步。密钥缺失、服务不可达、证明不匹配或过期时保持待激活并允许重试。`localhost` 指用户自己的电脑，不能作为其他用户的服务器地址。

当前浏览器可能要求允许访问本地网络。前端显式声明目标地址空间；不要让用户关闭浏览器安全检查。跨浏览器和真实校园网络仍需在实际部署环境验证，本文不把本机测试当作真实校园网络证据。参见 [Chrome 本地网络访问说明](https://developer.chrome.com/docs/modern-web-guidance/guides/security/local-network-access)。

## SMB/NFS 与空目录

共享应先挂载到宿主机，再提供给容器；数据库保持本地存储。这与 [Jellyfin 存储说明](https://jellyfin.org/docs/general/administration/storage/) 的 OS 级挂载建议一致。VisionSY 的派生文件位于图库内部，不能假定只读媒体挂载仍能生成 `preview/`。

核对实际进程身份以及 SMB 服务端权限，并实际执行专用临时目录的创建、写入和删除；只看 `is_writable()` 可能得到错误结论。本轮队列实际为 UID 0，初次失败不能归因于 www-data 映射：专用匿名 Samba 的既有 `preview/` 为 0755，远程 mkdir 被服务端拒绝。仅修正该访客夹具的派生目录写入规则后，实际重建通过。生产应按真实处理身份、认证账号与 ACL 配置，不能照搬匿名夹具权限。

需要传播宿主机共享卸载/重新挂载时，绑定共享所在的**父目录**，使用适合该宿主机的 `rslave` 传播，并确认宿主机对应挂载为 shared。直接绑定共享挂载点会保留该挂载的引用；本轮实测它在宿主机卸载后仍可看到旧文件。不要为解决挂载问题给应用容器增加通用挂载权限。

扫描器在已有未丢失记录却发现整个图库为空时中止，保留索引和数量。真正清空整个图库也会触发这个保守保护，需要管理员确认并显式清理；部分文件正常删除仍会标记丢失。

本轮已验证专用本机 Samba/CIFS 的实际挂载、卸载、可读空底目录、重新挂载、任务页重试扫描、同一媒体 ID 无重复、控制台真实重建预览、原生浏览器预览及原件字节一致。它不证明真实 NAS 断电、断线、凭据过期或所有 SMB 服务端都已验收。
