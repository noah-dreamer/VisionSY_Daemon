{{-- 独立渲染，避免服务器故障时再次读取会话或构建清单。 --}}
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>服务暂时不可用 · VisionSY</title>
    <style>
        body { margin: 0; display: grid; min-height: 100vh; place-items: center; color: #191919; background: #f8f8f7; font: 16px/1.6 system-ui, sans-serif; }
        main { max-width: 32rem; padding: 24px; }
        h1 { font-size: clamp(26px, 4vw, 36px); letter-spacing: -.03em; margin: 24px 0 0; }
        p { color: #626260; margin: 10px 0 28px; }
        a { display: inline-block; background: #191919; color: white; padding: 11px 20px; font-size: 14px; border-radius: 8px; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <img src="/images/brand/logo.png" width="42" height="42" alt="VisionSY">
        <h1>服务暂时不可用</h1>
        <p>服务器未能完成此次请求。请稍后再试，若问题持续，请联系管理员。</p>
        <a href="/">返回首页</a>
    </main>
</body>
</html>
