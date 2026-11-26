# GeoAdwise WordPress Plugin

将 **GeoAdwise**（[https://www.geoadwise.com](https://www.geoadwise.com)）的生成式引擎优化（GEO）内容诊断与改写能力集成到 WordPress 与 WooCommerce，帮助企业官网与独立站提升内容结构清晰度、可引用性与真实性核查效率。

## 功能特性

### 核心能力
- **GEO 内容诊断与优化** - 通过 `https://api.geoadwise.com/api/v1` 对文章、页面及 WooCommerce 商品正文进行多维评分与改写建议（模型评估分作为内容优化参考，不等同于真实搜索引擎引用率）
- **端到端 HTTPS 安全通信** - 强制开启 TLS 证书校验（`sslverify => true`），禁止远程纯 HTTP 传输密钥，屏蔽未认证匿名 AJAX 访问
- **编辑器原生集成** - 支持 Gutenberg 块、Elementor 小部件、经典编辑器与 WooCommerce 商品面板
- **账号与三池额度统一** - 与 GeoAdwise 主站共用 API Key 及自然月三池额度，不重复计费

## 安装与配置

1. 将 `geo-analyzer-wordpress` 文件夹上传至 `/wp-content/plugins/` 目录并在后台启用。
2. 前往 [GeoAdwise 控制台（API Keys）](https://www.geoadwise.com/app/api-keys) 创建 API Key。
3. 在 WordPress 后台进入 **GeoAdwise GEO → 设置 → API 配置**：
   - **API 地址**：保持默认 `https://api.geoadwise.com/api/v1`（仅本机开发允许 `http://localhost` / `127.0.0.1`）
   - **API 密钥**：填入您的 GeoAdwise API Key
4. 点击 **测试 HTTPS 连接**，验证通过后即可在文章/产品编辑页发起分析。

## 定价与三池额度方案（与主站完全一致）

> 所有新订单采用**内容优化、深度分析、真实监测**独立三池按自然月重置（年付也按自然月重置）；失败任务自动退还额度；模板、历史与导出免费。

| 套餐 | 月付 / 年付 | 核心三池额度（自然月） | 项目与批量上限 |
| --- | --- | --- | --- |
| **免费版（Free）** | ¥0/月 | 10 次内容优化 + 首次赠送 6 次真实监测（不按月补发） | 单条分析 · 模板/历史/导出免费 |
| **入门版（Starter）** | ¥199/月（¥1,990/年） | 60 次内容优化 + 5 次深度分析 + 160 次真实监测 | 1 个项目 · 每批最多 5 条 |
| **专业版（Professional）** | ¥499/月（¥4,990/年） | 200 次内容优化 + 20 次深度分析 + 620 次真实监测 | 3 个项目 · 每批最多 10 条 |
| **企业版（Enterprise）** | 按合同报价 | 项目、额度与交付范围写入合同 | 部署、API 与人工试点单独评估 |

最新定价与条款请以官网为准：[https://www.geoadwise.com/pricing](https://www.geoadwise.com/pricing)

## 安全与合规说明

- 生产远程 API 强制 HTTPS 且 `sslverify => true`，拒绝在远程 HTTP 路径发送 `X-API-Key` 或 Bearer Token。
- 所有后台写操作与分析 AJAX 均强制校验 WordPress Nonce 与用户编辑权限（`edit_posts` / `edit_products` / `manage_options`），不暴露 `wp_ajax_nopriv_` 匿名入口。
- 取消续费、退款政策及企业数据存储要求以官网定价页与开通前确认方案为准。

## 支持与链接

- 官网：[https://www.geoadwise.com](https://www.geoadwise.com)
- 定价方案：[https://www.geoadwise.com/pricing](https://www.geoadwise.com/pricing)
- 帮助中心：[https://www.geoadwise.com/help](https://www.geoadwise.com/help)
- 联系我们：[https://www.geoadwise.com/contact](https://www.geoadwise.com/contact)
