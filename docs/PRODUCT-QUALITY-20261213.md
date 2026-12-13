# 直连管理与校园媒体验收（2026-12-13）

## 升级顺序

1. 备份数据库、媒体和配置，核对可用的 Daemon 管理密钥。旧面板密码不能替代它。旧账号库不会被自动解密、导入或删除。
2. 先升级 Daemon。两项增量迁移分别添加素材公开信息和图片水印设置。使用新版镜像提供的 GD 和中文字体。原文件保持不变。已有预览需在「媒体素材」逐项执行「重建预览」，等待队列完成后再确认效果。
3. 更新静态 Dashboard，在新浏览器输入服务地址和管理密钥。测试连接成功后点「连接」。服务来源需在 Daemon 允许列表中。确认用户组、图库封面和素材权限。旧面板账号、解锁、同步接口已移除，没有兼容开关。
4. 在可信个人设备上才选择记住连接。此选项把管理密钥明文写入浏览器存储。断开后可从已记住的条目重连，移除条目才能遗忘。切换设备需重新添加。

## 从使用场景验收

| 同学或管理员的操作 | 结果与复查入口 |
| --- | --- |
| 找运动会照片，确认拍摄时间、地点和署名 | 详情突出标题、拍摄信息、图库与标签。缺拍摄时间时明确标为收录时间。技术参数次级展示，隐藏路径、GPS、ExifTool 日志等原始信息。原生页和面板编辑后可按署名、地点、日期检索，原件与提取数据保留。见 `public-metadata.browser.mjs`。 |
| 从列表点进详情再返回 | 390 和 1440 像素宽度覆盖筛选、第二页，另在手机宽度检查单图库。五次返回到原位置，滚动偏差均为 0 像素，焦点回到素材链接。见 `library-position.browser.mjs`。 |
| 给社团活动选封面 | 自动模式按入库时间选有效缩略图。满四张拼图，一至三张取最新一张。面板手选视频海报后在访客页面确认，320 像素宽度恢复自动并验证四图解码。手选不可用时回退。见 `cover-management.browser.mjs` 和 `GalleryCoverTest`。 |
| 投稿时保留画面主体 | 图片默认右下角单处 Logo 和文字。可选四角，文字上限 20 字符。四组实传、预览、下载按像素核验角标位置，原件逐字节一致。见 `watermark.browser.mjs` 和 `MediaWatermarkTest`。 |
| 管理员换设备 | 验证错误密钥、只测试不保存、刷新、记住、断开、重连和遗忘。见 `startup.browser.mjs` 和 `remember.browser.mjs`。四个默认组另用独立浏览器上下文登录原生站，核对预览与下载、编辑及归档入口。 |

浏览器脚本位于配套 Dashboard 仓库的 `test/`，按其 README 配置独立测试库。使用 Chrome 桌面浏览器和模拟视口。后端 339 项测试通过，2400 个断言，19 条 PHPUnit 弃用提示。面板构建及 13 项 Node 测试通过。历史 SMTP、存储掉线和恢复演练见[上一版验收记录](RELEASE-READINESS.md)。本次没有核验生产邮件、真实 NAS、校园内外网络、线上 Pages 或 Safari 真机。

## 设计参考

- [Yacd-meta 的连接管理](https://github.com/MetaCubeX/Yacd-meta/blob/master/CHANGELOG.md)用于参考多服务切换与测试连接。密钥不进入 URL。
- [Apple 照片信息](https://support.apple.com/guide/iphone/see-photo-and-video-information-iph0edb9c18f/ios)用于参考拍摄信息与文件参数的层级。校园活动另有手填地点和署名，避免直接公开定位。
- [Jellyfin 动态封面](https://github.com/jellyfin/jellyfin/blob/master/Emby.Server.Implementations/Images/BaseDynamicImageProvider.cs)用于参考自动选图。四图拼接阈值、水印字数是本项目设计选择。
