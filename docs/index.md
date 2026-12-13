# VisionSY 文档

项目统一维护一套版本。生产架构是 Daemon 媒体网站与 API + Cloudflare Pages Dashboard；管理员浏览器直接连接 Daemon。

- [项目说明](../README.md)
- [部署导航](../deploy/README.md)
- [生产部署](../deploy/PRODUCTION.md)
- [本机测试环境](../deploy/LOCAL-TEST.md)
- [部署方案比较](../deploy/DEPLOYMENT-OPTIONS.md)
- [开发与测试](../deploy/docker/README.md)
- [统一媒体库](architecture/media-library.md)
- [面板直连、媒体详情与图库封面](PRODUCT-QUALITY-20261213.md)
- [发布验收矩阵](RELEASE-READINESS.md)
- [隔离恢复、回退与内网激活](../deploy/RESTORE-REHEARSAL.md)

## 历史记录

以下只保留设计演进和当时验证结果；其中旧安装脚本、Private/Public 同步和本地 Dashboard 容器部署已停用。历史测试结果不表示当前重新运行过测试。

- [部署与 DAM 设计演进](architecture/deployment-and-dam-storage.md)
- [部署改造阶段记录](implementation/deployment-modernization-status.md)
- [分体实现阶段记录](implementation/split-deployment-status.md)
