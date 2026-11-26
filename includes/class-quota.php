<?php
/**
 * Quota Management Class
 * 本地自然月参考配额管理（真实三池额度扣除与失败退还以 GeoAdwise 服务端为准）
 */

if (!defined('ABSPATH')) {
    exit;
}

class GEO_Analyzer_Quota {

    private $upgrade;

    public function __construct() {
        $this->upgrade = new GEO_Analyzer_Upgrade();
    }

    private function get_monthly_limit() {
        $license = $this->upgrade->check_license();
        return $license['features']['monthly_standard_quota'] ?? ($license['features']['daily_quota'] ?? 10);
    }

    private function get_transient_key($user_id) {
        return 'geo_monthly_usage_' . intval($user_id) . '_' . date('Y-m');
    }

    public function check_availability($user_id = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        $monthly_limit = $this->get_monthly_limit();
        if ($monthly_limit === PHP_INT_MAX) {
            return true;
        }

        $used = (int) (get_transient($this->get_transient_key($user_id)) ?: 0);
        return $used < $monthly_limit;
    }

    public function check_batch_availability($count, $user_id = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        $monthly_limit = $this->get_monthly_limit();
        if ($monthly_limit === PHP_INT_MAX) {
            return true;
        }

        $used = (int) (get_transient($this->get_transient_key($user_id)) ?: 0);
        return ($used + intval($count)) <= $monthly_limit;
    }

    public function get_quota_info($user_id = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        $monthly_limit = $this->get_monthly_limit();
        $used = (int) (get_transient($this->get_transient_key($user_id)) ?: 0);

        $is_unlimited = $monthly_limit === PHP_INT_MAX;
        $remaining = $is_unlimited ? PHP_INT_MAX : max(0, $monthly_limit - $used);
        $percentage = $is_unlimited ? 0 : ($monthly_limit > 0 ? min(100, ($used / $monthly_limit) * 100) : 100);

        return [
            'limit' => $monthly_limit,
            'used' => $used,
            'remaining' => $remaining,
            'percentage' => $percentage,
            'is_unlimited' => $is_unlimited,
            'resets_in' => $this->get_time_until_reset()
        ];
    }

    public function increment_usage($count = 1, $user_id = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        $transient_key = $this->get_transient_key($user_id);
        $used = (int) (get_transient($transient_key) ?: 0);
        $new_used = $used + intval($count);

        set_transient($transient_key, $new_used, 32 * DAY_IN_SECONDS);

        $monthly_limit = $this->get_monthly_limit();
        if ($monthly_limit !== PHP_INT_MAX && $new_used >= $monthly_limit) {
            do_action('geo_analyzer_quota_exceeded', $user_id, $new_used, $monthly_limit);
        }
    }

    public function reset_usage($user_id = null) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        delete_transient($this->get_transient_key($user_id));
    }

    public function get_time_until_reset() {
        $next_month = strtotime('first day of next month 00:00:00');
        $now = time();
        $seconds_until = max(0, $next_month - $now);
        $days = (int) floor($seconds_until / DAY_IN_SECONDS);
        $hours = (int) floor(($seconds_until % DAY_IN_SECONDS) / HOUR_IN_SECONDS);

        return [
            'total_seconds' => $seconds_until,
            'days' => $days,
            'hours' => $hours,
            'text' => sprintf('%d天%d小时（次月1日重置）', $days, $hours)
        ];
    }

    public function display_quota_widget() {
        if (!current_user_can('edit_posts')) {
            return;
        }

        $quota = $this->get_quota_info();

        if ($quota['is_unlimited']) {
            ?>
            <div class="geo-quota-widget geo-quota-unlimited">
                <span class="unlimited-icon">∞</span>
                <span class="unlimited-text">企业合同定制额度</span>
            </div>
            <?php
        } else {
            $progress_class = $quota['percentage'] >= 90 ? 'warning' : ($quota['percentage'] >= 70 ? 'medium' : 'normal');
            ?>
            <div class="geo-quota-widget geo-quota-<?php echo esc_attr($progress_class); ?>">
                <div class="quota-header">
                    <span class="quota-icon">📊</span>
                    <span class="quota-label">本月内容优化参考计数</span>
                    <span class="quota-info">
                        <?php echo esc_html($quota['used']); ?> / <?php echo esc_html($quota['limit']); ?>
                    </span>
                </div>

                <div class="quota-progress">
                    <div class="quota-bar">
                        <div class="quota-fill" style="width: <?php echo esc_attr($quota['percentage']); ?>%"></div>
                    </div>
                </div>

                <div class="quota-footer">
                    <span class="remaining">剩余约 <?php echo esc_html($quota['remaining']); ?> 次（失败任务退还额度）</span>
                    <span class="reset-time">重置: <?php echo esc_html($quota['resets_in']['text']); ?></span>
                </div>
            </div>
            <?php
        }
    }

    public function check_and_block() {
        if (!$this->check_availability()) {
            $quota = $this->get_quota_info();
            $upgrade = new GEO_Analyzer_Upgrade();

            ob_start();
            ?>
            <div class="geo-quota-block">
                <div class="quota-exceeded-icon">⚠️</div>
                <div class="quota-exceeded-content">
                    <h3>本月内容优化参考配额已用完</h3>
                    <p>本地记录本月已使用 <strong><?php echo esc_html($quota['used']); ?> / <?php echo esc_html($quota['limit']); ?></strong> 次内容优化（实际额度以 GeoAdwise 服务端三池计量为准）。</p>
                    <p>自然月重置时间：<strong><?php echo esc_html($quota['resets_in']['text']); ?></strong>。</p>

                    <div class="quota-actions">
                        <?php echo $upgrade->show_upgrade_notice(); ?>
                    </div>
                </div>
            </div>
            <?php

            wp_die(ob_get_clean(), '配额超限', ['response' => 200]);
        }
    }
}
