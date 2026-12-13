# 图库与素材交互验收（2026-12-11 至 12 日）

> 历史验收记录。旧面板账号、加密连接、KV 同步和相关测试已退出当前版本。请按[12 月 13 日直连与媒体验收](PRODUCT-QUALITY-20261213.md)升级。

两仓库的 `quality/20261211` 从 12 月 7 日已合并的版本继续。用户在原生媒体库查看、上传和编辑素材，管理员在 Dashboard 管理图库、封面和素材。两端共享同一套标签含义，图库标签只描述图库。

## 采用的设计依据

| 参考 | 在本项目中的取舍 |
| --- | --- |
| [Apple 搜索指南](https://developer.apple.com/design/human-interface-guidelines/searching)、[IBM Carbon 搜索](https://www.carbondesignsystem.com/building-blocks/core/components/search/guidelines) | 标出正在搜索图库、全部素材还是当前图库。日常关键词搜索直接可见，精确标签作为附加条件。 |
| [Carbon 标签](https://www.carbondesignsystem.com/building-blocks/core/components/tag/guidelines)、[空状态](https://www.carbondesignsystem.com/building-blocks/core/patterns/empty-states) | 区分可点击的浏览标签、可移除的编辑标签和筛选条件。结果为空时显示恢复操作。 |
| [Immich 标签](https://docs.immich.app/features/tags/)、[PhotoPrism 标签](https://docs.photoprism.app/user-guide/organize/labels/) | 图片和视频都能查看、添加、移除和点击标签。本次支持单项编辑，未增加全库批量改名、自动识别或元数据回写。 |
| [W3C 组合框模式](https://www.w3.org/WAI/ARIA/apg/patterns/combobox/) | 按名称选择图库和封面，键盘选择、取消和编辑窗口的焦点分开处理。读屏器仍需单独验收。 |
| [MariaDB JSON_SEARCH](https://mariadb.com/docs/server/reference/sql-functions/special-functions/json-functions/json_search)、[上游 Unicode 比较问题](https://jira.mariadb.org/browse/MDEV-41893) | 在本机 MariaDB 11.4 复现了转义中文比较差异。按解码后的标签值搜索，对通配符转义，精确匹配保留大小写。其他数据库未独立验证。 |

## 场景与证据

浏览器用系统 Chrome、独立 Compose、本机 Mailpit 和固定激活服务。下表中的脚本位于 Dashboard 的 `test/`，PHP 测试位于本仓库 `web/tests/`。私有测试账号、邮件、数据库和截图只保存在本机。

| 用户操作与曾出现的问题 | 修复和验收方式 |
| --- | --- |
| 从详情点标签，已有图库时回到默认图库页，实际未过滤 | 带条件的入口直达素材。用 `library-ux.browser.mjs` 上传图片和 1 秒视频，等待真实预览，验证标签 0、关键词、精确标签、类型交集和清除条件。两个图库入口都能按说明或标签找图库。 |
| 上传或编辑时标签被截断、中文分隔符不一致 | 两端共用输入行为。服务在写入前规范化，最多 12 个标签，每个 80 字，超限明确拒绝。用 `TagListTest`、`TagEditingTest`、`LibrarySearchTest` 和浏览器组件试验覆盖中文输入、字面逗号、重复值、长标签、未按回车的草稿。 |
| 编辑返回丢失位置，过期页码显示空列表 | 限定列表返回地址并保留筛选，越界页码回到有效页。`MediaNavigationTest`、`LibraryPaginationTest`、`page-range.browser.mjs` 和实测归档后编辑、返回、恢复。 |
| 管理组可归档但找不到自己的操作结果 | 列表与管理权限一致。四组独立登录检查预览、原件或水印及管理控件，资源管理组实际归档和恢复。另见 `ArchiveVisibilityTest`。 |
| 管理员需要手填图库和封面编号，重试失焦，改名后出现旧名 | `entity-picker.browser.mjs` 检查名称搜索、键盘选择、刷新、访客实际显示封面、清除、浏览器离线恢复和改名。`picker-pagination.browser.mjs` 使用超过一页的真实图库。 |
| 切换页面时较早的用户列表响应破坏图库编辑内容 | `stale-response.browser.mjs` 延迟再放行真实响应，验证当前编辑对象。搜索 0 原来会返回无关账号，现已实测用户表单并用 `ManagementSearchTest` 覆盖审计筛选。 |
| 点击保存时按钮下移，第一次点击落空 | 录得输入框失焦后按钮下移 35 像素。将草稿提交延至表单提交事件，`dashboard-tags.browser.mjs` 检查一次点击保存、更多标签、按标签筛选、删除和空结果恢复。 |
| 手机上传页横向溢出，切换存储源后仍可选其他图库 | `upload-select.browser.mjs` 在 320、390、768 和 1440 像素宽度点击实际菜单。选项限定在所选源，键盘焦点可见，重复点击同一源不清空选择。 |
| 上传视频与恢复演练样本完全相同，触发正常去重 | `media.browser.mjs` 和 `native-resource.browser.mjs` 使用独立临时副本，保留原始样本和历史记录。实测视频预览、重复上传、下载限额、禁用与恢复，DNG 内嵌预览提取、无预览错误、丢失再上传和原件下载字节校验。 |
| 极短视频在 1 秒处取帧失败 | 取不到有效帧时回到起点。实际上传与旧记录后台重试均可预览，`ShortVideoPreviewTest` 另覆盖 0.2、1 和 2 秒。 |
| 邮件关闭、投递失败、恢复和重发 | `mail.browser.mjs` 实际投递到本机收件箱，刷新等待冷却、重发失败后提交原码、固定服务恢复后完成激活、邮件重置密码并登录。 |
| 换设备丢失本地控制台账号 | 可选磁盘持久化保存账号和加密连接。手测实例通过 `local-account.browser.mjs` 实测浏览器存储清除、换浏览器和服务重启。 |

## 复现与升级

Daemon 使用专用隔离测试命令，避免测试框架操作业务库。

```bash
node deploy/docker/test.mjs --daemon-container visionsy-split-test-daemon-1
```

后端 302 项测试、1999 个断言通过，保留 19 条 PHPUnit 弃用提示。Dashboard 21 项 Node 测试通过。Chrome 覆盖控制台 12 个页面和原生桌面与移动布局。

Dashboard 的 [README](https://github.com/noah-dreamer/VisionSY_Dashboard/blob/quality/20261211/README.md) 记录浏览器脚本及样本要求。带上传、删除、断网、停启 worker 或改发信设置的脚本仅在自动化实例运行。保留用户手测库时，通过控制台创建并下载数据库备份，保留原挂载、媒体、持久账号目录、密钥及旧版构建。

先升级 Daemon，后升级 Dashboard。本次没有新增数据库迁移。实测旧控制台可读取新服务的总览、用户、图库和素材。新版连接旧服务时，媒体相关页面检查 `library_ux_v2`，提示升级并提供重查，其他页面可继续使用。回退时先切回旧控制台，再恢复旧服务镜像。

[上一轮独立恢复、回退与 CIFS 记录](RELEASE-READINESS.md)保留原时间和范围。本次没有在真实 NAS、生产邮件、校园内外网络、生产 Pages/KV 或 Safari 上验收。
