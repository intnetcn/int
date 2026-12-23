# 天衍网站导航

> 一个不用数据库、不用构建、拷进任何虚拟主机就能跑的纯静态网址导航站。

- **在线访问**：<https://49.net.cn/>
- **关于本站**：<https://49.net.cn/about.html>
- **当前版本**：v2.3 已修版（2026-12-18）
- **体积**：386 个文件，约 7.1 MB，其中 247 个 HTML 页面、13 个 JS、9 个 CSS、110 张图片
- **依赖**：无。可选的 PHP 仅用于留言板

本站始建于 2013 年，初衷是让网友不必记一堆域名也能快速找到想去的网站，同时把天气、万年历、快递、列车时刻这类高频查询一并收进来。整站为纯静态 **HTML + CSS + 原生 JavaScript**，不依赖任何框架、打包工具和数据库，只有留言板是一个单文件 PHP。

## 功能一览

**首页**

- 名站推荐区，常用站点分栏平铺，支持「设置网址」自定义常用入口
- 分类目录入口：生活服务、娱乐休闲、各地导航、其他分类，覆盖小说 / 音乐 / 视频 / 游戏 / 购物 / 新闻 / 军事 / 体育 / 财经 / 招聘 / 旅游 / 银行 / 电脑 / 手机 / 折扣等频道
- 多引擎搜索框：首页为标签式切换，内页为小图标下拉，主引擎 7 个（必应、360、头条、百度、搜狗、谷歌、Yandex），备选 7 个（神马、微博、知乎、淘宝、京东、豆瓣、必应国际），选择结果写入 Cookie 记住
- 搜索联想、天气预报（外部 iframe）、万年历 / 农历、背景音乐开关、一键设为主页

**栏目页**

| 目录 | 页面数 | 内容 |
| --- | --- | --- |
| `diqu/` | 35 | 34 个省级行政区导航 + 地区总览页 |
| `shwz/` | 132 | 生活服务：房产、招聘、大学、股票、基金、银行、汽车、手机、健康、美食、旅游、母婴等，多数频道再按省份细分 |
| `qita/` | 32 | 其他分类：电脑、软件、教育、考试、政府、法律、宗教、博客、教程、漫画、留言板入口等 |
| `yule/` | 24 | 娱乐休闲：影视、电视剧、音乐、游戏、小说、体育、星座、新闻、幽默、交友等 |
| `tools/` | 12 | 实用工具：万年历、星座运势、快递查询、列车时刻、特价机票、酒店查询、在线翻译、繁体字转换、手机充值、网页游戏 |
| `static/` | 9 | 专题页：AI 工具、购物导航、团购、折扣、淘宝店铺 / 品牌、天猫商家 |

**站内组件**

- `jsn/se_switch.js`：搜索引擎切换（图标资源在 `images/se/`，样式在 `cssn/se_switch.css`）
- `jsn/sub.js`、`jsn/spb3205.js`：内页导航与通用交互
- `jsn/wnl/`：万年历与农历换算
- `jsn/bgm.js` + `adu/dlang.mp3`：右下角背景音乐按钮，脚本自动插入 `<audio>`，默认不自动播放
- `jsn/sethome.js`：把本站设为浏览器主页（仅 IE 生效，其他浏览器弹提示）
- `cssn/mobile.css`：手机 / 平板自适应，最后加载，只覆盖移动端（≤900px 两列三列，≤480px 窄屏），桌面端不受影响

## 目录结构

```
/
├── index.html              首页（约 66 KB，样式内联）
├── about.html              关于我们
├── favicon.ico
├── .htaccess               Apache 配置：安全头 / gzip / 缓存 / 禁止目录列表
├── CNAME                   GitHub Pages 自定义域名：49.net.cn
├── css/                    首页皮肤（skin_.css、gouwu.css）
├── cssn/                   通用样式：搜索切换、背景音乐、自适应、内页模板、移动端
├── jsn/                    脚本：搜索切换、搜索联想、内页导航、万年历、星座、设置首页、背景音乐
├── images/                 图标与皮肤素材（v32/ v33/ se/ softnew/ 等）
├── adu/dlang.mp3           背景音乐
├── diqu/  shwz/  qita/  yule/  tools/  static/    各栏目页面
└── phply/
    ├── liuyan.php          留言板：单文件 PHP，页面 UI + JSON API
    ├── .user.ini           PHP-FPM/CGI 运行参数（mod_php 不读取）
    └── data/               留言数据目录（双重封锁：目录内 .htaccess + 根 .htaccess）
```

页面统一使用 UTF-8 编码，`index.html` 为 XHTML 1.0 Transitional 文档类型，保留了 `_background`、`*height` 一类 IE 兼容写法，现代浏览器下同样正常显示。

## 本地预览

纯静态部分不需要任何环境，直接双击 `index.html` 即可；想更接近线上效果（相对路径、Cookie 行为一致），起一个静态服务器：

```powershell
# 在站点根目录执行，然后访问 http://localhost:8080/
python -m http.server 8080
```

需要调试留言板时，用 PHP 内置服务器并保证 `phply/data/` 可写：

```powershell
php -S localhost:8080
```

## 部署

**GitHub Pages（当前线上方式）**

仓库 `main` 分支根目录即站点根目录，`CNAME` 已指向 `49.net.cn`，推送后自动构建。注意 Pages 只托管静态文件，不执行 PHP，`.htaccess` 也不生效。

**传统虚拟主机 / 服务器（Apache）**

把全部文件上传到站点根目录即可，`.htaccess` 会生效：

- 安全响应头：`X-Content-Type-Options`、`X-Frame-Options`、`Referrer-Policy`、`Permissions-Policy`
- 压缩：HTML / CSS / JS / JSON / SVG
- 缓存：HTML 不缓存，CSS / JS 7 天，图片 30 天
- 关闭目录列表，并封锁 `phply/data/`
- `mod_php` 下关闭错误显示、限制上传 2 MB

**留言板（可选）**

要求 PHP 5.6+、无数据库，数据以 JSON Lines 纯文本存放：

| 路径 | 用途 |
| --- | --- |
| `phply/data/messages.jsonl` | 留言正文，逐行一条 |
| `phply/data/rate.json` | 频率限制计数 |
| `phply/data/sessions.json` | 管理登录态 |

接口约定：`GET phply/liuyan.php?api=1` 返回 `{"ok":true,"total":N,"list":[...]}`；`POST` 同地址、body 为 `{"name":"..","text":".."}`。管理入口 `liuyan.php?admin=1`，密码以 `password_hash` 哈希保存在 `$CFG['admin_pwd_hash']`。内置同 IP 20 秒冷却、每小时 30 条上限、单条最多 3 个链接、昵称 20 字 / 正文 500 字限制。

## 维护指南

**改了 CSS / JS 后让浏览器立刻拿到新版本**

全站静态资源用统一的查询串做缓存戳，目前是 `V=20261244`，共出现在 246 个文件、1302 处。发布前整体替换即可：

```powershell
Get-ChildItem -Recurse -File -Include *.html,*.css,*.js | ForEach-Object {
  $p = $_.FullName
  $t = [IO.File]::ReadAllText($p)
  if ($t -match 'V=20261244') {
    [IO.File]::WriteAllText($p, ($t -replace 'V=20261244', 'V=20261245'), (New-Object Text.UTF8Encoding $false))
  }
}
```

**新增收录站点**

栏目页的每个频道都是一段静态列表，按现有 `<li><a href="…" target="_blank" rel="noopener">名称</a></li>` 结构追加即可。首页名站区在 `index.html` 的 `#hotsite` 表格里。

**更换留言板管理密码**

```powershell
php -r "echo password_hash('新密码', PASSWORD_BCRYPT), PHP_EOL;"
```

把输出粘回 `phply/liuyan.php` 的 `admin_pwd_hash`，注意不要留明文。

**填写备案号**

`index.html` 页脚留了占位链接 `id="ft_icp"`，正式上线时填入真实 ICP 备案号并删除 `style="display:none"`。

## 已知限制

- **GitHub Pages 上留言板不可用**：Pages 不执行 PHP，访问 `/phply/liuyan.php` 会直接下载到源码（HTTP 200，`Content-Type: application/x-httpd-php`）。这意味着其中的 `admin_pwd_hash`（bcrypt）对外可见，且留言功能在 Pages 环境完全失效。若要启用留言板并避免源码外泄，请把 `phply/` 放到支持 PHP 的主机上，或从 Pages 仓库中移除该目录。
- `.htaccess` 只在 Apache 下生效，Pages、Nginx 均忽略。
- 天气模块依赖 `i.tianqi.com` 的 iframe，需要外网可访问。
- 「设置首页」仅对 IE 有效，其他浏览器只给文字提示。
- 站内大量外链指向第三方网站，其可用性、内容与安全不由本仓库控制。

## 版本说明（v2.3，2026-12-18）

本版是可直接部署的静态整站包，包含：完整分类目录与 34 个省级分站；7 + 7 双组搜索引擎切换；移动端自适应样式；SEO 相关 meta（`og`、`twitter`、`canonical`、语义化 `h1`）；统一的外链 `rel="noopener"`；根目录 `.htaccess` 的安全头 / 压缩 / 缓存策略；单文件 PHP 留言板及其频率限制、`data/` 目录双重封锁与独立 `php.ini` 参数；全站静态资源统一版本戳 `V=20261244`。

## 版权与免责

- 站名、LOGO 与「天衍」相关标识归本站所有；收录的第三方网站名称、图标、页面内容版权归各自所有者。
- 本站仅提供网址索引与跳转，不对第三方站点的内容、服务与安全性负责。
- 仓库未附开源许可证，默认保留所有权利；如需复用代码，请先联系站方。

---

意见反馈：<https://49.net.cn/qita/liuyan.html>　·　Copyright © 天衍网

---

## 2026-12 现状修订（本 README 上方部分为历史说明，与此处冲突时以本处为准）

- **留言板不再用 PHP**：`phply/` 整个目录已从仓库移除，`qita/liuyan.html` 改为 **giscus**（GitHub Discussions 驱动）。上方关于 `liuyan.php`、`admin_pwd_hash`、`messages.jsonl`、`rate.json`、`sessions.json` 的内容全部作废。
- **根目录 `.htaccess` 已移除**：GitHub Pages 不读它，却会被公开下载（实测 200 可下载全文），属于无效暴露，已删除。安全头改由 Pages/CDN 默认策略承担。
- **新增**：`.nojekyll`、`404.html`；`robots.txt` 删除 `Disallow: /phply/`；`sitemap.xml` 补 `diqu/`、`tools/` 两条（248 条）。
- **内链**：486 处写死的 `http://49.net.cn/` 改为站内根路径 `/`；搜索表单由已失效的 `so.ie.sogou.com` 改为 `https://www.sogou.com/web`。
- **首页搜索条**：整条固定宽度，输入框 487px + 间距 10 + 按钮 132 = 655px，不随窗口拉伸。
- 备案号：页脚 `#ft_icp` 仍为空占位，待定。