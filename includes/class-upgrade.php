<?php
/**
 * Upgrade & Subscription Class
 * 对齐 GeoAdwise 主站四档三池套餐体系（免费版 / 入门版 / 专业版 / 企业版）
 */

if (!defined('ABSPATH')) {
    exit;
}

class GEO_Analyzer_Upgrade {

    private $api_client;
    private $license_key;
    private $plan;

    public function __construct() {
        $this->api_client = new GEO_Analyzer_API_Client();
        $this->license_key = get_option('geo_analyzer_license_key', '');
        $this->plan = $this->normalize_plan(get_option('geo_analyzer_plan', 'free'));
    }

    public function normalize_plan($plan) {
        $normalized = strtolower(trim((string) $plan));
        if ($normalized === 'pro') {
            return 'professional';
        }
        if (in_array($normalized, ['free', 'starter', 'professional', 'enterprise'], true)) {
            return $normalized;
        }
        return 'free';
    }

    public function get_plan_label($plan) {
        $labels = [
            'free' => '免费版',
            'starter' => '入门版',
            'professional' => '专业版',
            'enterprise' => '企业版',
        ];
        return $labels[$this->normalize_plan($plan)] ?? '免费版';
    }

    public function check_license($force_refresh = false) {
        if (empty($this->license_key)) {
            return [
                'valid' => false,
                'plan' => 'free',
                'expires_at' => null,
                'features' => $this->get_plan_features('free')
            ];
        }

        $cached = get_transient('geo_license_check_' . md5($this->license_key));
        if ($cached && !$force_refresh) {
            return $cached;
        }

        $result = $this->api_client->verify_license($this->license_key);

        $license_data = [
            'valid' => false,
            'plan' => 'free',
            'expires_at' => null,
            'features' => $this->get_plan_features('free')
        ];

        if ($result['success'] ?? false) {
            $plan = $this->normalize_plan($result['data']['plan'] ?? 'free');
            $license_data = [
                'valid' => true,
                'plan' => $plan,
                'expires_at' => $result['data']['expiresAt'] ?? null,
                'features' => $this->get_plan_features($plan)
            ];

            update_option('geo_analyzer_plan', $license_data['plan']);
            set_transient('geo_license_check_' . md5($this->license_key), $license_data, DAY_IN_SECONDS);
        }

        $this->plan = $license_data['plan'];
        return $license_data;
    }

    /**
     * 与 frontend/src/constants/plans.ts 四档三池自然月额度完全对齐
     */
    public function get_plan_features($plan = 'free') {
        $plan = $this->normalize_plan($plan);
        $features = [
            'free' => [
                'basic_analysis' => true,
                'monthly_standard_quota' => 10,
                'monthly_deep_quota' => 0,
                'monthly_monitor_quota' => 6,
                'daily_quota' => 10,
                'batch_analysis' => false,
                'batch_limit' => 1,
                'comparison' => false,
                'export' => true,
                'api_access' => true,
                'video_analysis' => false,
                'priority_support' => false,
                'white_label' => false
            ],
            'starter' => [
                'basic_analysis' => true,
                'monthly_standard_quota' => 60,
                'monthly_deep_quota' => 5,
                'monthly_monitor_quota' => 160,
                'daily_quota' => 60,
                'batch_analysis' => true,
                'batch_limit' => 5,
                'comparison' => true,
                'export' => true,
                'api_access' => true,
                'video_analysis' => true,
                'priority_support' => false,
                'white_label' => false
            ],
            'professional' => [
                'basic_analysis' => true,
                'monthly_standard_quota' => 200,
                'monthly_deep_quota' => 20,
                'monthly_monitor_quota' => 620,
                'daily_quota' => 200,
                'batch_analysis' => true,
                'batch_limit' => 10,
                'comparison' => true,
                'export' => true,
                'api_access' => true,
                'video_analysis' => true,
                'priority_support' => false,
                'white_label' => false
            ],
            'enterprise' => [
                'basic_analysis' => true,
                'monthly_standard_quota' => PHP_INT_MAX,
                'monthly_deep_quota' => PHP_INT_MAX,
                'monthly_monitor_quota' => PHP_INT_MAX,
                'daily_quota' => PHP_INT_MAX,
                'batch_analysis' => true,
                'batch_limit' => 50,
                'comparison' => true,
                'export' => true,
                'api_access' => true,
                'video_analysis' => true,
                'priority_support' => true,
                'white_label' => true
            ]
        ];

        return $features[$plan] ?? $features['free'];
    }

    public function has_feature($feature) {
        $license = $this->check_license();
        $features = $license['features'] ?? [];

        return isset($features[$feature]) && $features[$feature] === true;
    }

    public function get_current_plan() {
        return $this->check_license()['plan'];
    }

    public function get_license_expiry() {
        $license = $this->check_license();
        return $license['expires_at'] ?? null;
    }

    public function is_license_expired() {
        $expires_at = $this->get_license_expiry();

        if (empty($expires_at)) {
            return false;
        }

        return strtotime($expires_at) < time();
    }

    public function show_upgrade_notice($feature = null) {
        if ($this->has_feature($feature ?? 'upgrade')) {
            return '';
        }

        $current_plan = $this->get_current_plan();

        ob_start();
        ?>
        <div class="geo-upgrade-notice">
            <div class="notice-icon">🚀</div>
            <div class="notice-content">
                <h4>此功能需要升级 GeoAdwise 套餐</h4>
                <p>您当前套餐为 <strong><?php echo esc_html($this->get_plan_label($current_plan)); ?></strong>。</p>

                <?php if ($feature): ?>
                <p><strong>功能说明：</strong><?php echo esc_html($this->get_feature_name($feature)); ?></p>
                <?php endif; ?>

                <div class="notice-actions">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=geo-analyzer-upgrade')); ?>"
                       class="button button-primary">
                        查看四档套餐
                    </a>
                    <a href="https://www.geoadwise.com/pricing"
                       class="button"
                       target="_blank"
                       rel="noopener noreferrer">
                        官网定价详情
                    </a>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    private function get_feature_name($feature) {
        $names = [
            'batch_analysis' => '批量分析（入门版每批 5 条，专业版每批 10 条）',
            'comparison' => '竞品对比',
            'export' => '数据导出',
            'api_access' => 'API 访问',
            'video_analysis' => '视频内容诊断',
            'priority_support' => '企业合同支持',
            'white_label' => '定制方案'
        ];

        return $names[$feature] ?? '进阶套餐功能';
    }

    public function render_pricing_table() {
        $plans = $this->get_subscription_plans();
        $current_plan = $this->get_current_plan();

        ob_start();
        ?>
        <div class="geo-pricing-table">
            <?php foreach ($plans as $plan): ?>
            <div class="plan-card <?php echo esc_attr($plan['id']); ?> <?php echo $current_plan === $plan['id'] ? 'active' : ''; ?>">
                <?php if ($current_plan === $plan['id']): ?>
                <div class="current-badge">当前套餐</div>
                <?php endif; ?>

                <h3 class="plan-name"><?php echo esc_html($plan['name']); ?></h3>
                <p class="plan-desc"><?php echo esc_html($plan['description']); ?></p>

                <div class="plan-price">
                    <?php if ($plan['price_display'] !== null): ?>
                        <span class="amount"><?php echo esc_html($plan['price_display']); ?></span>
                    <?php else: ?>
                        <span class="currency">¥</span>
                        <span class="amount"><?php echo esc_html($plan['price']); ?></span>
                        <span class="period">/<?php echo esc_html($plan['billing']); ?></span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($plan['yearly_note'])): ?>
                <div class="plan-save"><?php echo esc_html($plan['yearly_note']); ?></div>
                <?php endif; ?>

                <ul class="plan-features">
                    <?php foreach ($plan['features'] as $feature): ?>
                    <li class="<?php echo $feature['included'] ? 'included' : 'excluded'; ?>">
                        <span class="check-icon"><?php echo $feature['included'] ? '✓' : '✗'; ?></span>
                        <span><?php echo esc_html($feature['name']); ?></span>
                        <?php if (!empty($feature['description'])): ?>
                        <span class="feature-desc"><?php echo esc_html($feature['description']); ?></span>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>

                <a href="<?php echo esc_url($plan['url']); ?>"
                   class="button button-<?php echo $current_plan === $plan['id'] ? 'secondary' : 'primary'; ?>"
                   target="_blank"
                   rel="noopener noreferrer">
                    <?php echo esc_html($plan['cta']); ?>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    private function get_subscription_plans() {
        return [
            [
                'id' => 'free',
                'name' => '免费版',
                'description' => '了解基础功能',
                'price' => 0,
                'price_display' => null,
                'billing' => '月',
                'yearly_note' => '注册即可体验 · 失败退还额度',
                'features' => [
                    ['name' => '10 次内容优化 / 自然月', 'included' => true],
                    ['name' => '首次赠送 6 次真实监测', 'included' => true, 'description' => '不按月补发'],
                    ['name' => '模板、历史与导出免费', 'included' => true],
                    ['name' => '批量分析', 'included' => false],
                ],
                'cta' => '免费注册',
                'url' => 'https://www.geoadwise.com/register'
            ],
            [
                'id' => 'starter',
                'name' => '入门版',
                'description' => '适合单项目内容优化',
                'price' => 199,
                'price_display' => null,
                'billing' => '月',
                'yearly_note' => '年付 ¥1,990/年（节省约 17%）',
                'features' => [
                    ['name' => '60 次内容优化 + 5 次深度分析 / 自然月', 'included' => true],
                    ['name' => '160 次真实监测 / 自然月', 'included' => true],
                    ['name' => '1 个项目 · 每批最多 5 条内容', 'included' => true],
                    ['name' => '模板、历史与导出免费', 'included' => true],
                ],
                'cta' => '选择入门版',
                'url' => 'https://www.geoadwise.com/payment?plan=STARTER'
            ],
            [
                'id' => 'professional',
                'name' => '专业版',
                'description' => '适合多项目持续优化（成长型团队推荐）',
                'price' => 499,
                'price_display' => null,
                'billing' => '月',
                'yearly_note' => '年付 ¥4,990/年（节省约 17%）',
                'features' => [
                    ['name' => '200 次内容优化 + 20 次深度分析 / 自然月', 'included' => true],
                    ['name' => '620 次真实监测 / 自然月', 'included' => true],
                    ['name' => '3 个项目 · 每批最多 10 条内容', 'included' => true],
                    ['name' => '模板、历史与导出免费', 'included' => true],
                ],
                'cta' => '选择专业版',
                'url' => 'https://www.geoadwise.com/payment?plan=PROFESSIONAL'
            ],
            [
                'id' => 'enterprise',
                'name' => '企业版',
                'description' => '额度与服务范围按合同确认',
                'price' => null,
                'price_display' => '按合同报价',
                'billing' => '',
                'yearly_note' => '多品牌、部署、API 与人工服务单独评估',
                'features' => [
                    ['name' => '项目、额度与交付范围写入合同', 'included' => true],
                    ['name' => '部署、API 与服务保障单独评估', 'included' => true],
                    ['name' => '支持企业试点与多团队协作评估', 'included' => true],
                ],
                'cta' => '咨询企业方案',
                'url' => 'https://www.geoadwise.com/contact'
            ]
        ];
    }

    /**
     * 不再向用户弹窗展示未经服务端确认的虚构促销活动
     */
    public function get_current_promotion() {
        return null;
    }
}
