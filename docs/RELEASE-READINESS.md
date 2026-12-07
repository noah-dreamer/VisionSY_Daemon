# 发布验收进度（2026-12-07）

状态：进行中，尚未达到发布门槛；未发布或修改生产服务。

## 已验证

| 项目 | 结果 | 证据 |
| --- | --- | --- |
| 既有测试 Daemon | PASS | 复用现有 Compose / 18080，没有新增实例 |
| 浏览器鉴权与连接 | PASS | direct.browser.mjs：解锁、直连请求、错误密钥、来源限制、刷新与退出后恢复加密配置 |
| 用户管理 | PASS | 浏览器创建、修改、查询、删除临时用户 |
| 数据库备份 | PASS | 浏览器创建异步备份、下载并验证 gzip SQL、删除临时备份 |
| 断网恢复 | PASS | 浏览器拦截 Daemon 请求后仍可修改连接，解除拦截后重新连接 |
| 响应式布局 | PASS | layout.browser.mjs：12 页面、多桌面和手机尺寸、侧栏折叠与键盘访问 |
| PHP 回归 | PASS（有提示） | 203 测试、689 断言；19 条既有 PHPUnit 弃用提示 |
| 非生产同步规则 | 已核实 | Dashboard Pages main 生产发布开启、预览部署关闭；两个仓库无 Actions 工作流与仓库 webhook |

使用本地 Node 静态 Dashboard 与本地 Daemon；未使用 Pages 连接本地 Daemon。测试日志和凭据分别保存在本机私有部署目录，凭据不进入本仓库。

## 未完成的发布门槛

- 媒体源登记、扫描、元数据、图片/视频预览和下载的浏览器端完整闭环。
- 普通用户/禁用用户/权限组的真实浏览器隔离检查。
- 测试容器重启后，在同一浏览器中的连接与业务数据持久化复验。
- 从数据库与媒体备份在独立恢复项目中恢复，并演练回滚；当前备份下载通过不代表恢复通过。
- 如安全可行，建立隔离 SMB 共享，验证宿主机挂载、容器身份与 preview 写权限；未连接或改动真实共享。

SMB 部署参考 [Jellyfin 官方容器说明](https://jellyfin.org/docs/general/installation/container/) 的宿主机 bind mount、UID/GID 与只读媒体边界。VisionSY 当前预览位于图库内，不能照搬只读挂载后仍可生成预览的假设；需要逐项核对实际处理进程身份。不应给容器通用挂载权限或传入真实共享凭据来规避验证。

## 复现

在 Dashboard 目录临时运行 `HOST=127.0.0.1 PORT=8090 node server.mjs`；从本地已忽略凭据文件读取测试账号。

```bash
PLAYWRIGHT_MODULE=/absolute/path/to/playwright-core/index.mjs node test/direct.browser.mjs
PLAYWRIGHT_MODULE=/absolute/path/to/playwright-core/index.mjs node test/layout.browser.mjs
```

在 Daemon 目录运行：

```bash
node deploy/docker/test.mjs --daemon-container visionsy-split-test-daemon-1
```

下一批优先增加媒体与权限浏览器验收，再执行隔离恢复演练。任何未执行项保持 NOT RUN，不以单元测试替代浏览器证据。
