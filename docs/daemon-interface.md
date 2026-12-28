# VisionSY 影像界面

## 使用路径

首页展示获准公开的放映片单。下方按图库封面与最新入库作品组织内容，有浏览权限才查询。无片单时直接进入图库选集，无可展示内容时显示站点介绍及可用入口。关于区承接账号激活、投稿与下载说明。

素材库默认入口打开全部素材。按图库组织是同一层级的另一种视图。常驻区只保留切换视图、检索、筛选、密度和有权限的投稿操作。管理状态随筛选收起，已启用的条件始终能被发现和清除。保留服务端分页、URL 和详情返回位置。

详情以单张影像为主，版本选择与信息检查各自独立。档案、设备信息和管理入口按需打开。供稿账号与作品署名分开，权限由服务器决定。个人中心显示账号、权限、额度与连接，设置集中在一处。认证与投稿共用浅色表单，验证、错误和反馈贴近对应操作。

## 设计约定

- 普通页面使用接近纸白的 #f8f8f7、正文 #191919、辅助文字 #60605e。放映与查看器使用深色环境，避免强色影响判断照片色温。警告和危险操作保留语义色。
- 西文优先平台系统字体，中文优先苹方、思源黑体和微软雅黑。正文 16px，辅助 13–14px，工作区标题 24–32px。长标题允许换行。采用 4px 间距基准，常用 8、12、16、24、32、48px。
- 照片保持直角，工具约 10px 圆角，浮层约 18px，导航沿轮廓收圆。内容平铺，悬浮层才使用阴影。手机底栏避开安全区，760px 以下切换触摸布局，平板保留横向导航。
- 玻璃只服务悬浮操作。滚动改变底色、边缘亮度和透光率。优先在支持的浏览器为窄导航添加位移贴图，退回模糊或纯色时仍保留文字对比。交互反馈 150ms，面板 240ms，跨页与片单过渡约 400ms。减少动态效果时去掉空间动画。
- 参考 [Apple Photos](https://support.apple.com/photos) 的浏览与单图切换、[Apple](https://www.apple.com/) 的图文层级、[HIG](https://developer.apple.com/design/human-interface-guidelines/materials) 和 [Liquid Glass](https://developer.apple.com/documentation/technologyoverviews/liquid-glass) 的控件分层。[Unsplash](https://unsplash.com/) 和 [Pixieset](https://pixieset.com/client-gallery/) 用于对照照片墙和相册交付，[Lightroom Web](https://lightroom.adobe.com/) 用于对照暗色工作区，[Are.na](https://www.are.na/) 和 [Framer](https://www.framer.com/) 用于对照信息密度与转场。
