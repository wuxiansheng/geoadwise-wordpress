=== GeoAdwise - AI GEO Content Optimizer ===
Contributors: geoadwise
Tags: geo, seo, ai-search, content-optimization, woocommerce
Requires at least: 5.8
Requires PHP: 7.4
Tested up to: 6.7
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

将 GeoAdwise 生成式引擎优化（GEO）内容诊断与改写能力集成到 WordPress 与 WooCommerce。

== Description ==

GeoAdwise WordPress 插件帮助 B2B 企业官网、博客与 WooCommerce 独立站直接在编辑后台完成内容 GEO 体检与优化：

* **多维内容诊断** - 评估结构清晰度、可引用性、语义丰富度与事实表述质量
* **可执行优化建议** - 输出具体改写建议与结构化改进清单
* **主流编辑器集成** - 支持 Gutenberg、Elementor、经典编辑器与 WooCommerce 商品页
* **强制 HTTPS 与 TLS 校验** - 生产接口默认连接 `https://api.geoadwise.com/api/v1`，严控密钥与权限边界
* **与主站共用三池额度** - 登录 GeoAdwise 官网创建 API Key 即可共享自然月免费/付费额度，失败任务退还额度

== Pricing & Quotas ==

所有新订单采用内容优化、深度分析、真实监测独立三池按自然月重置（失败任务退还额度）：

* **免费版（¥0/月）**：10 次内容优化/自然月 + 首次赠送 6 次真实监测 + 模板/历史/导出免费
* **入门版（¥199/月，年付 ¥1,990/年）**：60 次内容优化 + 5 次深度分析 + 160 次真实监测/自然月 · 1 个项目 · 每批最多 5 条
* **专业版（¥499/月，年付 ¥4,990/年）**：200 次内容优化 + 20 次深度分析 + 620 次真实监测/自然月 · 3 个项目 · 每批最多 10 条
* **企业版（按合同报价）**：项目、额度、部署与人工交付范围写入合同

详细定价与说明请访问：https://www.geoadwise.com/pricing

== Installation ==

1. 上传 `geo-analyzer-wordpress` 文件夹到 `/wp-content/plugins/` 目录
2. 在 WordPress 后台启用插件
3. 前往 https://www.geoadwise.com/app/api-keys 获取您的 API Key
4. 进入 "GeoAdwise GEO → 设置 → API 配置" 填入密钥并点击测试 HTTPS 连接
5. 在文章或商品编辑页点击开始分析

== Frequently Asked Questions ==

= 如何获取 API 密钥？ =

访问 https://www.geoadwise.com/app/api-keys 注册并创建您的 GeoAdwise API Key。

= 插件与官网主站是否共用额度？ =

是的，插件直接调用您的 GeoAdwise 账户三池自然月额度，不另行收费；失败任务自动退还额度。

= 取消续费或退款如何处理？ =

取消续费、退款规则及合同发票事宜请以 https://www.geoadwise.com/pricing 官网说明与开通前确认方案为准。

== Changelog ==

= 1.1.0 =
* 安全修复：强制开启 HTTPS TLS 证书校验（`sslverify => true`），禁止远程纯 HTTP 传输密钥
* 安全修复：移除未授权匿名 `wp_ajax_nopriv_` 入口，补齐管理员保存权限检查
* 品牌与接口统一：默认接入 `https://api.geoadwise.com/api/v1`，支持 `X-API-Key` 请求头与服务端 `/health` 连通性检测
* 套餐对齐：同步 GeoAdwise 主站四档三池自然月定价体系（¥0 / ¥199 / ¥499 / 企业合同），移除虚构弹窗促销

= 1.0.0 =
* 首次发布：Gutenberg、WooCommerce、Elementor 集成与基础内容分析

== Support ==

* 帮助中心：https://www.geoadwise.com/help
* 定价说明：https://www.geoadwise.com/pricing
* 联系我们：https://www.geoadwise.com/contact
