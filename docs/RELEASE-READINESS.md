# 发布验收记录（2026-12-07）

> 历史验收记录。旧面板账号、加密连接、KV 同步和相关测试已退出当前版本。请按[12 月 13 日直连与媒体验收](PRODUCT-QUALITY-20261213.md)升级。

后续图库、标签与长期本地账号验收见[产品交互记录](PRODUCT-QUALITY-20261211.md)。

本机隔离候选的关键链路已完成真实浏览器验收，发现的产品缺陷已修复并补回归。**这不是生产环境上线通过声明**：生产 SMTP、真实校园网络、真实 NAS 及公网 HTTPS 的环境验证仍未执行。未部署或修改生产服务、Pages、仓库可见性或旧仓库。

接续基线为 Daemon `bb0e57b`、Dashboard `15f5765`，两个仓库均使用 `readiness/20261207`。本机 Claude Code 分批实施代码修改，Codex 审查并独立用系统 Chrome 验收。证据在本机私有 `checkpoints/20261207/`；日志、邮件、截图、数据库和实际配置不进入 Git。

## 范围和入口

| 入口 | 实际职责与邮件边界 |
| --- | --- |
| Daemon 原生注册、邮箱验证、账户面板 | 业务账号使用 SMTP 验证码；密码找回使用真实邮件链接；激活另核验内网可达性 |
| 本地静态 Dashboard | 本地加密连接、浏览器直连 Daemon、配置 SMTP/发送测试邮件；控制台账号不使用邮箱验证码 |
| Pages Functions 账号 | 独立控制台账号及加密连接同步；初始化授权码不是业务邮箱验证码 |
| 原生旧 `/admin` | 本候选通过 `LEGACY_ADMIN_ENABLED=false` 关闭；`native-admin-entry.log` 实际管理员浏览器收到 410 和可见控制台链接，不作为另一套邮件设置入口 |

业务验收使用本地静态 Dashboard 与隔离 Compose。另一套控制台账号在本地 workerd + 持久化本地 KV 验证，未连接生产 KV，也未用线上 Pages 请求本地服务。所验配置直接提供媒体文件；外部 transfer 服务与 NFS 未配置。

## 场景 → 证据 → 问题 → 修复 → 回归

PASS 仅覆盖实际证据列所述条件。PHP/Node 检查单独说明，不代替浏览器或 SMTP 证据。

| 场景与实际入口 | 实际证据 | 问题、修复与结果 |
| --- | --- | --- |
| 原生注册 → 收验证码 → 提交 → 账户状态 | `mail-auth-final.log`、恢复实例 `mail-browser.log`；实际 SMTP、Mailpit 收件箱、浏览器表单 | PASS。邮件成功后的原生面板构建丢失探测模块导出；`83986fe` 保留 Vite 导出。旧构建 Chrome 检查失败，新构建通过 |
| SMTP 未启用、不可达与恢复 | 同一邮件套件，从 Dashboard 保存配置并实际发送 | PASS。可操作反馈、无注册残留，恢复后同邮箱成功；没有使用外部 SMTP/收件人 |
| 重发冷却、刷新、发送失败后使用旧码 | 实际等待冷却、刷新、使本地 SMTP 不可达后重发，再提交此前收到的真实码 | PASS。未改时钟或业务库；验证码只在内存，未写日志/截图 |
| 原生密码找回、重置、新会话登录 | 实际重置邮件链接 → 浏览器表单 → 正常 CAPTCHA 登录 | PASS。`e4df6b5` 对齐 UTF-8 72 字节校验；过长输入被拒后同一链接可正常重试 |
| 账户可达性激活 | 固定本机探测服务停止/启动；浏览器取得证明并提交，核对后端状态 | PASS（本机）。`323f3b4` 用会话/用户挑战绑定、短期 HMAC 证明替代客户端 `is_campus`。缺密钥失败关闭，不判断 IP/CIDR、不扫描目标、不让后端 ping 自己 |
| 服务恢复后激活重试 | 等固定健康端点实际监听，再点击重试 | PASS。初次失败为 Docker 启动早于 Node 监听的夹具竞态，没有放宽签名校验 |
| 正常 CAPTCHA、功能间限速 | 真实键盘完成游戏；PHP `RateLimitIsolationTest` | PASS。`422981b` 分离缩略图、CAPTCHA、上传、管理节流桶，解决正常登录 429；未注入 token |
| 短横屏游戏和键盘焦点 | `native-layout.log`：1440×900、390×844、844×390 | PASS。`cf73329` 修复裁切，覆盖内部滚动、Escape 与焦点恢复 |
| 本地控制台首次使用、鉴权、来源、断网、刷新/退出 | `direct.browser.mjs`、`vault-browser.log` | PASS。实际表单创建加密连接，错误密钥/不允许的来源被拒，断网仍能管理连接；静态面板不接收业务 API/明文密钥 |
| 本地控制台改密、多标签页 | `vault-browser.log` | PASS。错误旧密码/两次不同有反馈；轮换锁定其他标签页，新密码保留连接 |
| 另一套控制台账号和同步 | `pages-account-browser.log`，Wrangler 4.171.0 的本地 workerd、持久化本地 KV | PASS（本地运行时）。初始化授权、安全 Cookie/CSRF、独立浏览器同步、轮换失效、实际进程重启后解锁、退出；不是生产 Pages/KV 或跨地区一致性证据 |
| 用户、组、禁用与恢复 | `media-auth-final.log`、`native-resource-release.log` | PASS。真实管理表单；既有预览曾缓存 200，`d415c77` 要求重验证；`e4df6b5` 去掉重复登录错误。既有详情/预览、新登录被拒，恢复后正常 |
| 组权限与直接请求 | `native-resource-release.log` | PASS。实际预览/原件/编辑/上传请求返回 403，组编辑后同一会话恢复预览；`be40690` 纠正已登录账号的权限提示。不是只检查按钮隐藏 |
| 个人名称、头像、改密 | `media-auth-final.log` | PASS。实际头像上传/解码、名称保存、错误旧密码/过长新密码反馈、新密码新浏览器登录 |
| 目录登记、扫描、图库/封面表单 | 存储故障浏览器套件、`gallery-browser.log` | PASS。错误图库封面有字段反馈，正确后保存；隐藏图库只影响列表，不是私有图库 ACL，未新增访问模型 |
| 图片、视频、异步封面、元数据、下载 | `media-auth-final.log`、恢复前后媒体日志 | PASS。`a4bc757` 修复 MP4 全零日期写库失败及 Processing 卡住/重试生命周期；实际 ffmpeg、预览、原件字节一致、重复上传反馈、旧记录重试 |
| 含内嵌 JPEG 的 RAW | `native-resource-release.log`、`raw-extraction-php.log` | PASS。`be40690` 修复 ExifTool `-w` 误解输出路径；改用 `-W` 安全随机 basename/cwd。真实提取、派生、浏览器预览、水印 JPEG、RAW 原件字节一致，PHP 另验中文/空格/% 路径和清理 |
| 无内嵌预览、排队和失败反馈 | 停止专用 worker 后实际上传，再启动处理；同一 RAW 套件 | PASS。`be40690` 修正失败格式被说成不支持，显示排队/失败/部分就绪；失败仍能下载完整原件，手机截图人工检查 |
| 原生编辑、归档、恢复、删除 | `native-resource-release.log` | PASS。真实表单，归档后游客 403、恢复 200、删除确认后旧 URL 404 |
| 丢失文件重新上传 | 实际删专用原件 → 页面扫描 → 索引 missing → 同内容重新上传 | PASS。`be40690` 去重排除 missing，仍保护存在的归档/正常记录；未直接改业务库模拟状态 |
| 下载日限额、错误呈现、计数 | `media-auth-final.log`、PHP `UserGroupTest` | PASS。下载曾 public 缓存，`d415c77` 禁缓存并显示 429 原因；浏览器限额 1 的第二次拒绝。文件 404 不扣额另由 PHP 验证 |
| 可读空底目录、防误标、重连 ID | `smb-final-outage.log`、合成替换目录日志、PHP 扫描测试 | PASS。`98a5ca9` 在曾有有效索引却枚举为空时停止，保留索引/数量且不派生。新空图库、部分删除仍按各自规则处理 |
| 实际本机 Samba/CIFS 重连后的消费 | `smb-consume-final.log` | PASS。父目录 rslave 传播；修正专用匿名 Samba 夹具的 preview 写权限后，实际重建、原生预览/原件字节一致、同 ID 无重复。真实 NAS 未验 |
| 任务重试/忘记、worker 重启 | `smb-consume-final.log`、`persistence-release.log` | PASS。确认 UI 重试本轮 SMB 扫描、删除一条明确属于本轮的 RAW 失败记录，真实 PID 改变；未清空历史任务 |
| 同一浏览器重启 Daemon | `persistence-release.log` | PASS（最终候选）。原生登录、本地解锁连接、源/媒体 ID、元数据、预览保留 |
| 首次空库和管理员初始化 | `recovery-final/fresh-browser.log`、PHP `ProductionInstallationTest` | PASS。独立空卷、ProductionSeeder 无演示数据；`5599c09` 对齐命令选项/stdin 密码校验。密码 stdin 输入，密钥仅保存在私有文件 |
| 完整备份与独立恢复 | `snapshot-browser.log`、`rehearse.log`、`restored-browser.log` | PASS。独立卷、原 APP_KEY/探测密钥、原 API key、解密 SMTP、JPEG/RAW/视频 ID/预览/原件。`af11035` 校正快照内自身 running 备份及队列，第二次零变更 |
| 恢复后的发信和业务 | `recovery-final/mail-browser.log` | PASS。重跑实际 SMTP、验证码、固定服务停启激活、真实重置链接和登录 |
| 镜像回退、再升级 | `recovery-final/rollback-browser.log`、`rollforward-browser.log` | PASS。核对实际镜像 ID，在 `be40690` 与 `5599c09` 间切换，JPEG/RAW/视频 ID、预览、原件及配置保持一致；无迁移，不推断未来数据库回退兼容 |
| 桌面和移动布局 | `layout-final.log`、`native-layout.log`、媒体日志、人工检查截图 | PASS。Dashboard 12 页面、原生七个登录后页面、公共页及短横屏游戏；其他浏览器/真实设备未验 |

RAW 成功样本来自 [PhotoPrism 固定提交的公开 DNG](https://github.com/photoprism/photoprism/blob/8a97b85a94318cc7dd82f0618ab4e71e3b493655/assets/samples/canon_eos_6d.dng)，SHA-256 `e5a7adfb8f7fbe43a31e637dab5bc161ed4af2c128f76bc1eb04162373893ecf`。失败样本为 ExifTool 无内嵌预览的元数据测试文件。未上传样本。方案参考 [ExifTool 官方输出选项说明](https://github.com/exiftool/exiftool/blob/master/html/exiftool_pod.html)。

## 构建与补充证据

- 最终 Daemon 镜像内：**223 测试、957 断言通过**，19 条既有 PHPUnit 弃用提示，无失败或跳过。封装使用独立 `_test` 数据库及每次独立媒体目录。
- Dashboard Node 7 项、探测服务 Node 1 项通过；实际生产构建探测模块在 Chrome 中导入/执行通过。
- Dashboard Git 归档在本机普通文件系统上 `npm ci --include=dev && npm run build` 通过，产物与仓库一致。NAS 工作树不支持所需 symlink/原生 esbuild 执行，不把挂载限制当产品构建错误。
- 保留约 34,304 条既有 connection-check 不可访问的历史扫描失败；当前该图库和源扫描正常。本轮故障注入产生的历史也保留并解释，不用历史计数代替当前任务结果。

## 仍需环境证据

| 项目 | 未验原因与边界 |
| --- | --- |
| 生产 SMTP、认证/TLS、真实投递 | 本轮禁止生产 SMTP/外部收件人。Mailpit 接收成功不代表生产邮件服务通过 |
| 真实校园内外网络、公网 HTTPS、本地网络授权 | 需要实际网站/内网探测地址、证书及内外测试位置；检测服务必须仅内网可达 |
| 真实 NAS 断线、凭据失效、重连 | 本轮仅专用 loopback Samba/CIFS，未触碰真实共享；NFS、其他编解码器、外部 transfer 部署未配置 |
| 生产 Pages/KV、跨地区一致性 | 本地运行时不代表生产平台。既有私有配置记录为 main/preview none；当前 CLI 无 Cloudflare API 认证，无法再次读取实时项目设置 |
| 生产发布 | 未执行。只同步 readiness 分支；两个仓库 Actions 工作流、仓库 webhook 均为 0。最终远端 SHA 和同步证据在私有断点 |

上述条件获得独立证据前保持“生产环境待验”，不宣布可上线。当前发现并复现的代码缺陷均已关闭。未将建议当功能，也未将本机夹具当外部服务验收。

## 复现

Dashboard 测试使用私有凭据文件、系统 Chrome 和本机安装的 Playwright：

```bash
export PLAYWRIGHT_MODULE=/absolute/path/to/playwright-core/index.mjs
export VISIONSY_LAYOUT_CREDENTIALS=/absolute/private/credentials.json
node test/direct.browser.mjs
VISIONSY_PROBE_CONTAINER=visionsy-lan-probe-test-probe-1 node test/mail.browser.mjs
node test/media.browser.mjs
node test/gallery.browser.mjs
node test/vault.browser.mjs
node test/persistence.browser.mjs
node test/layout.browser.mjs
node test/native-layout.browser.mjs
```

`native-resource.browser.mjs` 明确指定公开 RAW 有/无内嵌 JPEG 样本。`storage-outage.browser.mjs` 需要专用夹具路径，真实 CIFS 模式另设 `VISIONSY_REAL_SMB_FIXTURE=1`；`smb-recovery.browser.mjs` 只重试本轮故障注入的明确 UUID，不选择历史或他人任务。

`pages-runtime.browser.mjs` 需要独立源码/构建目录、仅本地 KV 路径、临时账号文件和 Wrangler 路径，自己启动/重启/停止进程。测试副本不得含生产绑定；参考 [Pages 本地开发说明](https://developers.cloudflare.com/pages/functions/local-development/)。

`recovery.browser.mjs` 使用 snapshot/verify 模式；设置 `VISIONSY_RECOVERY_FIXTURES=1` 覆盖真实 RAW 和合成视频。导入、媒体/storage 复制与回退按[隔离演练手册](../deploy/RESTORE-REHEARSAL.md)执行。邮件测试不开 trace，不截图验证码、密码或重置链接。

Daemon 只通过隔离封装运行测试：

```bash
node deploy/docker/test.mjs --daemon-container visionsy-split-test-daemon-1
```
