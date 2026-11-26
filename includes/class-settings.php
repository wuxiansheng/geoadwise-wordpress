<?php
/**
 * Settings Class
 * 处理 GeoAdwise 插件设置和配置
 */

if (!defined('ABSPATH')) {
    exit;
}

class GEO_Analyzer_Settings {

    public function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        add_action('admin_init', [$this, 'register_settings']);
        add_filter('plugin_action_links_' . GEO_ANALYZER_BASENAME, [$this, 'add_plugin_links']);
    }

    public function register_settings() {
        register_setting('geo_analyzer_settings', 'geo_analyzer_api_url', [
            'type' => 'string',
            'default' => GEO_Analyzer_API_Client::DEFAULT_API_BASE_URL,
            'sanitize_callback' => [$this, 'sanitize_api_url']
        ]);

        register_setting('geo_analyzer_settings', 'geo_analyzer_api_key', [
            'type' => 'string',
            'default' => '',
            'sanitize_callback' => 'sanitize_text_field'
        ]);

        register_setting('geo_analyzer_settings', 'geo_analyzer_license_key', [
            'type' => 'string',
            'default' => '',
            'sanitize_callback' => 'sanitize_text_field'
        ]);

        register_setting('geo_analyzer_settings', 'geo_analyzer_access_token', [
            'type' => 'string',
            'default' => ''
        ]);

        register_setting('geo_analyzer_settings', 'geo_analyzer_refresh_token', [
            'type' => 'string',
            'default' => ''
        ]);

        register_setting('geo_analyzer_settings', 'geo_analyzer_auto_analyze', [
            'type' => 'boolean',
            'default' => false
        ]);

        register_setting('geo_analyzer_settings', 'geo_analyzer_language', [
            'type' => 'string',
            'default' => 'zh-CN',
            'sanitize_callback' => 'sanitize_text_field'
        ]);
    }

    public function sanitize_api_url($value) {
        $url = rtrim(esc_url_raw(trim((string) $value)), '/');
        if (empty($url)) {
            return GEO_Analyzer_API_Client::DEFAULT_API_BASE_URL;
        }
        $parsed = wp_parse_url($url);
        $scheme = strtolower($parsed['scheme'] ?? '');
        $host = strtolower($parsed['host'] ?? '');
        $is_local = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true);
        if ($scheme !== 'https' && !($scheme === 'http' && $is_local)) {
            return GEO_Analyzer_API_Client::DEFAULT_API_BASE_URL;
        }
        return $url;
    }

    public function add_plugin_links($links) {
        $settings_link = '<a href="' . esc_url(admin_url('admin.php?page=geo-analyzer-settings')) . '">设置</a>';
        $upgrade_link = '<a href="' . esc_url(admin_url('admin.php?page=geo-analyzer-upgrade')) . '" style="color: #2563eb; font-weight: bold;">套餐方案</a>';

        array_unshift($links, $settings_link);
        array_unshift($links, $upgrade_link);

        return $links;
    }

    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            wp_die('权限不足');
        }

        if (isset($_POST['geo_save_settings']) && check_admin_referer('geo_analyzer_settings')) {
            $raw_api_url = wp_unslash($_POST['api_url'] ?? '');
            $sanitized_url = $this->sanitize_api_url($raw_api_url);
            update_option('geo_analyzer_api_url', $sanitized_url);
            update_option('geo_analyzer_api_key', sanitize_text_field(wp_unslash($_POST['api_key'] ?? '')));
            update_option('geo_analyzer_license_key', sanitize_text_field(wp_unslash($_POST['license_key'] ?? '')));
            update_option('geo_analyzer_auto_analyze', isset($_POST['auto_analyze']));
            update_option('geo_analyzer_language', sanitize_text_field(wp_unslash($_POST['language'] ?? 'zh-CN')));

            echo '<div class="notice notice-success"><p>设置已保存（远程连接强制启用 HTTPS 与 TLS 证书校验）。</p></div>';
        }

        $api_url = get_option('geo_analyzer_api_url', GEO_Analyzer_API_Client::DEFAULT_API_BASE_URL);
        $api_key = get_option('geo_analyzer_api_key', '');
        $license_key = get_option('geo_analyzer_license_key', '');
        $auto_analyze = get_option('geo_analyzer_auto_analyze', false);
        $language = get_option('geo_analyzer_language', 'zh-CN');

        ?>
        <div class="wrap geo-settings-page">
            <h1>⚙️ GeoAdwise 插件设置</h1>

            <form method="post" action="">
                <?php wp_nonce_field('geo_analyzer_settings'); ?>

                <h2 class="nav-tab-wrapper">
                    <a href="#general" class="nav-tab nav-tab-active">常规</a>
                    <a href="#api" class="nav-tab">API 配置</a>
                    <a href="#license" class="nav-tab">订阅与授权</a>
                    <a href="#advanced" class="nav-tab">高级</a>
                </h2>

                <div id="general" class="geo-settings-section geo-section-active">
                    <table class="form-table">
                        <tr>
                            <th scope="row">界面语言</th>
                            <td>
                                <select name="language" class="regular-text">
                                    <option value="zh-CN" <?php selected($language, 'zh-CN'); ?>>简体中文</option>
                                    <option value="zh-TW" <?php selected($language, 'zh-TW'); ?>>繁體中文</option>
                                    <option value="en-US" <?php selected($language, 'en-US'); ?>>English</option>
                                </select>
                                <p class="description">选择插件内容分析默认语言</p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">自动分析</th>
                            <td>
                                <label>
                                    <input type="checkbox" name="auto_analyze" value="1" <?php checked($auto_analyze); ?>>
                                    发布/更新文章时自动分析
                                </label>
                                <p class="description">启用后将在文章发布或更新时自动调用 GeoAdwise API（按账户自然月内容优化额度计量）</p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div id="api" class="geo-settings-section">
                    <table class="form-table">
                        <tr>
                            <th scope="row">API 地址</th>
                            <td>
                                <input type="url"
                                       id="api_url"
                                       name="api_url"
                                       value="<?php echo esc_attr($api_url); ?>"
                                       class="regular-text large-text"
                                       placeholder="https://api.geoadwise.com/api/v1">
                                <p class="description">GeoAdwise 生产 API 地址（默认 <code>https://api.geoadwise.com/api/v1</code>，强制 HTTPS 与 TLS 校验）</p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">API 密钥</th>
                            <td>
                                <input type="password"
                                       id="api_key"
                                       name="api_key"
                                       value="<?php echo esc_attr($api_key); ?>"
                                       autocomplete="off"
                                       class="regular-text large-text"
                                       placeholder="输入您的 GeoAdwise API Key">
                                <p class="description">
                                    在 <a href="https://www.geoadwise.com/app/api-keys" target="_blank" rel="noopener noreferrer">GeoAdwise 控制台（API Keys）</a> 创建并管理密钥
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">连接测试</th>
                            <td>
                                <button type="button"
                                        id="geo-test-connection"
                                        class="button button-secondary"
                                        data-nonce="<?php echo esc_attr(wp_create_nonce('geo-test-connection')); ?>">
                                    测试 HTTPS 连接
                                </button>
                                <span id="geo-connection-status" style="margin-left: 10px;"></span>
                            </td>
                        </tr>
                    </table>
                </div>

                <div id="license" class="geo-settings-section">
                    <table class="form-table">
                        <tr>
                            <th scope="row">授权/订阅密钥</th>
                            <td>
                                <input type="text"
                                       name="license_key"
                                       value="<?php echo esc_attr($license_key); ?>"
                                       class="regular-text large-text"
                                       placeholder="输入授权密钥（如适用）">
                                <p class="description">
                                    插件与主站共用 GeoAdwise 账户与三池自然月额度。<br>
                                    查看完整套餐与计费规则：<a href="https://www.geoadwise.com/pricing" target="_blank" rel="noopener noreferrer">GeoAdwise 定价方案</a>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">当前套餐状态</th>
                            <td id="geo-license-status">
                                <?php
                                $upgrade = new GEO_Analyzer_Upgrade();
                                $license = $upgrade->check_license();

                                if ($license['valid']) {
                                    echo '<span class="license-valid">✅ 已激活</span>';
                                    echo '<br><strong>当前套餐:</strong> ' . esc_html($upgrade->get_plan_label($license['plan']));
                                    if (!empty($license['expires_at'])) {
                                        echo '<br><strong>有效期至:</strong> ' . esc_html(date('Y-m-d', strtotime($license['expires_at'])));
                                    }
                                } else {
                                    echo '<span class="license-invalid">ℹ️ 当前按免费版参考规则展示（实际额度以主站 API Key 所属账户为准）</span>';
                                    echo '<br><a href="' . esc_url(admin_url('admin.php?page=geo-analyzer-upgrade')) . '" class="button button-primary" style="margin-top:8px;">查看四档套餐</a>';
                                }
                                ?>
                            </td>
                        </tr>
                    </table>
                </div>

                <div id="advanced" class="geo-settings-section">
                    <table class="form-table">
                        <tr>
                            <th scope="row">调试模式</th>
                            <td>
                                <label>
                                    <input type="checkbox" name="debug_mode" value="1">
                                    启用调试日志
                                </label>
                                <p class="description">在 WordPress 调试日志中记录非敏感接口异常信息</p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">清除缓存</th>
                            <td>
                                <button type="button"
                                        id="geo-clear-cache"
                                        class="button button-secondary">
                                    清除插件缓存
                                </button>
                                <p class="description">清除本地授权与状态缓存</p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">重置本地计数</th>
                            <td>
                                <button type="button"
                                        id="geo-reset-quota"
                                        class="button button-secondary">
                                    重置本地参考计数
                                </button>
                                <p class="description">仅清除插件本地参考计数，不影响 GeoAdwise 服务端真实三池额度</p>
                            </td>
                        </tr>
                    </table>
                </div>

                <p class="submit">
                    <input type="submit"
                           name="geo_save_settings"
                           class="button button-primary"
                           value="保存设置">
                </p>
            </form>

            <div class="geo-settings-footer">
                <h3>需要帮助？</h3>
                <p>
                    <a href="https://www.geoadwise.com/help" target="_blank" rel="noopener noreferrer">帮助中心</a> |
                    <a href="https://www.geoadwise.com/pricing" target="_blank" rel="noopener noreferrer">定价与额度说明</a> |
                    <a href="https://www.geoadwise.com/contact" target="_blank" rel="noopener noreferrer">联系顾问</a>
                </p>
                <p class="plugin-version">GeoAdwise WordPress Plugin v<?php echo esc_html(GEO_ANALYZER_VERSION); ?></p>
            </div>
        </div>
        <?php
    }

    public function render_upgrade_page() {
        $upgrade = new GEO_Analyzer_Upgrade();
        $current_plan = $upgrade->get_current_plan();

        ?>
        <div class="wrap geo-upgrade-page">
            <h1>🚀 GeoAdwise 定价与三池订阅方案</h1>
            <p class="description">
                所有新订单采用<strong>内容优化、深度分析、真实监测</strong>独立三池按自然月计量（年付也按自然月重置），失败任务自动退还额度；模板、历史与导出免费。
            </p>

            <?php if ($current_plan !== 'free'): ?>
            <div class="current-plan-info">
                <h3>当前订阅</h3>
                <div class="current-plan-card">
                    <div class="plan-icon">⭐</div>
                    <div class="plan-details">
                        <h4><?php echo esc_html($upgrade->get_plan_label($current_plan)); ?></h4>
                        <?php
                        $license = $upgrade->check_license();
                        if (!empty($license['expires_at'])) {
                            echo '<p>有效期至: ' . esc_html(date('Y-m-d', strtotime($license['expires_at']))) . '</p>';
                        }
                        ?>
                    </div>
                    <div class="plan-actions">
                        <a href="https://www.geoadwise.com/pricing" target="_blank" rel="noopener noreferrer" class="button">前往官网管理订阅</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <h2>选择您的套餐</h2>
            <?php echo $upgrade->render_pricing_table(); ?>

            <div class="geo-faq">
                <h2>常见问题</h2>

                <div class="faq-item">
                    <h3 class="faq-question">三池额度如何计算？失败任务会扣额度吗？</h3>
                    <div class="faq-answer">
                        内容优化、深度分析、真实监测三个额度池彼此独立，按自然月重置。接口调用失败或采集失败时系统自动退还对应额度；每个有效监测回答消耗 1 次真实监测额度（无论是否提及品牌）。
                    </div>
                </div>

                <div class="faq-item">
                    <h3 class="faq-question">插件额度与 GeoAdwise 官网账号是否共享？</h3>
                    <div class="faq-answer">
                        共享。请在 <a href="https://www.geoadwise.com/app/api-keys" target="_blank" rel="noopener noreferrer">GeoAdwise 控制台</a> 创建 API Key 并填入设置页，插件直接复用主站套餐权益，不重复计费。
                    </div>
                </div>

                <div class="faq-item">
                    <h3 class="faq-question">取消续费、退款及企业定制如何处理？</h3>
                    <div class="faq-answer">
                        取消续费、退款规则及支付方式以 <a href="https://www.geoadwise.com/pricing" target="_blank" rel="noopener noreferrer">官网定价页</a> 与开通前确认方案为准；多品牌管理、私有部署或人工试点服务请联系顾问按合同确认。
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
