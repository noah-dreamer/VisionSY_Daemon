# VisionSY Daemon

VisionSY 的媒体网站与管理 API，负责业务账号、权限、图库、媒体、邮件配置、后台任务、审计及数据库备份。项目统一维护一套版本。

生产环境在服务器上只部署 Daemon；管理面板使用 [VisionSY Dashboard](https://github.com/noah-dreamer/VisionSY_Dashboard) 的 Cloudflare Pages 部署，不需要 Dashboard Docker 容器。

## 部署

```bash
cd deploy
cp .env.example .env
# 编辑 .env：设置密钥、数据库密码、媒体路径、访问地址和面板来源
# 配置完成后：
docker compose up -d --build --wait --wait-timeout 300
```

首次初始化及管理密钥见 [生产部署](deploy/PRODUCTION.md)。本机现有环境统一从 `~/docker-compose/visionsy-test/` 管理，见 [本机测试说明](deploy/LOCAL-TEST.md)。

已删除旧 `install.sh`、Python 交互安装器、旧 `compose.prod/install` 组合与重复发布脚本。安装 Docker、挂载 NAS 和配置 HTTPS 由宿主机管理；项目只提供普通 Compose 与配置模板。

## 当前架构

```text
普通用户浏览器 ──> Daemon 媒体网站
管理员浏览器 <──> Cloudflare Pages 面板
管理员浏览器 ── HTTPS 管理 API ──> Daemon
Daemon ──> MariaDB / 媒体目录 / 队列与调度器
```

Daemon 使用 Laravel 12、FrankenPHP 与 MariaDB 11.4；当前生产镜像通过 Supervisor 在一个容器内运行网站、数据库、队列和调度器。
Dashboard 是静态面板。管理员在浏览器输入 Daemon 地址和管理密钥直接连接，业务账号和权限由 Daemon 统一管理。升级与回归见[媒体体验与面板直连](docs/PRODUCT-QUALITY-20261213.md)。

已有文件扫描与上传共用媒体目录；新缩略图、预览和水印写入各图库的 `preview/`。详见 [统一媒体库](docs/architecture/media-library.md)。

## 首页内容维护

首页放映室随站点提供两段演示片。替换为校园作品时，将获准公开的 MP4 和横版封面放入 `web/public/showcase/`，按播放顺序修改 `web/config/showcase.php` 中的文件名、封面名、标题及可选的活动名（`event`）、日期（`date`）、署名（`credit`）。清空片单时首页会跳过放映区。重新构建后生效。该目录可以匿名访问，关闭游客浏览也不会隐藏其中的文件。撤下作品时应同时移除对应文件。

摄影手记从当前用户可浏览、已有有效缩略图的可见图库中，按图库顺序取最多三组。优先选择带有「摄影手记」标签的图库。没有符合条件的带标签图库时，按相同条件从其他图库选取。最近入库展示可见图库中至多十六张有缩略图的素材，排除本页已展示的精选封面。没有浏览权限时只展示放映室和站点介绍。

素材库支持按图库浏览。按 `/` 聚焦搜索框，进入详情后可用左右方向键或横滑切换素材。按 Esc 先关闭大图，回到详情后再按 Esc 返回原列表。

## 开发与验证

- [开发 Compose](deploy/docker/README.md)：Laravel、Vite 与独立开发服务。
- [文档导航](docs/index.md)
- [部署方案比较](deploy/DEPLOYMENT-OPTIONS.md)

```bash
node deploy/docker/test.mjs --daemon-container visionsy-split-test-daemon-1
```

测试入口使用隔离数据库和临时媒体目录，不直接对站点数据库运行破坏性测试。

## 许可证与配置

根目录尚未提供 LICENSE，发布授权前需确定代码及品牌、素材各自的许可范围。实际 `.env`、管理密钥、备份和运行数据不进入 Git。

## 放映与水印维护

字标独立于照片角标，照片始终使用 `public/images/brand/logo.png` 的原色图形。叠加文字根据落点的明暗选择颜色。

更新渲染器后，可在 Daemon 容器的 `/app` 下刷新旧的中小图、水印 JPEG 及 PNG。操作前备份派生目录，避开扫描、上传处理和删除任务。先运行只读检查，核对目标，再执行实际替换。可用多个 `--id=数字` 指定素材，不传 ID 时覆盖所有满足条件的记录。

```sh
php -d disable_functions= artisan media:refresh-watermarks
php -d disable_functions= artisan media:refresh-watermarks --apply
```

以上命令使用与队列一致的 CLI 环境，以便调用转码工具。原件只读。新图在派生目录内暂存，校验通过后仅替换内容变化的目标文件。替换以单个文件为单位，不提供四个文件的联合事务。遇到失败时排查输出中的素材编号，处理后可用相同命令重试。缩略图和预览响应要求浏览器重新验证缓存，下载响应不缓存，已下载到用户设备的副本不会自动更新。

## 团队介绍维护

`/about` 使用 `web/config/studio.php`，成员按数组顺序显示。替换示例职责、成员、年表和鸣谢并取得肖像发布许可后再关闭 demo 提示。缺省不展示邮箱，仅在确认公开地址后填写。图像放在站点公共目录，不要将受限素材直接放入该目录。

示例物件照片经 [Lorem Picsum](https://picsum.photos/) 取得并随站点本地提供，遵循 [Unsplash 许可](https://unsplash.com/license)。按文件编号分别为 [0 · Alejandro Escamilla](https://unsplash.com/photos/yC-Yzbqy7PY)、[20 · Aleks Dorohovich](https://unsplash.com/photos/nJdwUHmaY8A)、[26 · Vadim Sherbakov](https://unsplash.com/photos/tCICLJ5ktBE)、[36 · Vadim Sherbakov](https://unsplash.com/photos/osSryggkso4)。
