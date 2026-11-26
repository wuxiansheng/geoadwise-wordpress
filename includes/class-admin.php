<?php
/**
 * Admin Class
 * 处理后台管理功能
 */

class GEO_Analyzer_Admin {
    
    private $analyzer;
    private $upgrade;
    private $quota;
    private $settings;
    
    public function __construct() {
        $this->analyzer = new GEO_Analyzer_Content();
        $this->upgrade = new GEO_Analyzer_Upgrade();
        $this->quota = new GEO_Analyzer_Quota();
        $this->settings = new GEO_Analyzer_Settings();
        
        $this->init_hooks();
    }
    
    private function init_hooks() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_notices', [$this, 'display_admin_notices']);
        add_action('admin_bar_menu', [$this, 'add_admin_bar_menu'], 100);
        add_action('wp_dashboard_setup', [$this, 'add_dashboard_widgets']);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'GeoAdwise GEO',
            'GeoAdwise GEO',
            'manage_options',
            'geo-analyzer',
            [$this, 'render_dashboard_page'],
            'dashicons-chart-line',
            30
        );
        
        add_submenu_page(
            'geo-analyzer',
            '仪表板',
            '仪表板',
            'manage_options',
            'geo-analyzer',
            [$this, 'render_dashboard_page']
        );
        
        add_submenu_page(
            'geo-analyzer',
            '分析历史',
            '分析历史',
            'edit_posts',
            'geo-analyzer-history',
            [$this, 'render_history_page']
        );
        
        add_submenu_page(
            'geo-analyzer',
            '设置',
            '设置',
            'manage_options',
            'geo-analyzer-settings',
            [$this->settings, 'render_settings_page']
        );
        
        add_submenu_page(
            'geo-analyzer',
            '套餐方案',
            '套餐方案',
            'manage_options',
            'geo-analyzer-upgrade',
            [$this->settings, 'render_upgrade_page']
        );
    }
    
    public function add_admin_bar_menu($wp_admin_bar) {
        if (!current_user_can('edit_posts')) {
            return;
        }
        
        $quota = $this->quota->get_quota_info();
        $wp_admin_bar->add_node([
            'id' => 'geo-analyzer',
            'title' => sprintf(
                '<span class="geo-admin-bar-icon">📊</span> <span class="geo-admin-bar-text">%d/%d</span>',
                $quota['used'],
                $quota['is_unlimited'] ? '∞' : $quota['limit']
            ),
            'href' => admin_url('admin.php?page=geo-analyzer'),
            'meta' => [
                'class' => 'geo-admin-bar-node',
                'title' => '今日使用: ' . $quota['used'] . ' 次'
            ]
        ]);
    }
    
    public function add_dashboard_widgets() {
        wp_add_dashboard_widget(
            'geo_analyzer_stats',
            'GEO 分析统计',
            [$this, 'render_stats_widget']
        );
        
        wp_add_dashboard_widget(
            'geo_analyzer_quota',
            '今日配额',
            [$this, 'render_quota_widget']
        );
    }
    
    public function add_meta_boxes() {
        add_meta_box(
            'geo_analysis_result',
            'GEO 分析结果',
            [$this, 'render_meta_box'],
            ['post', 'page'],
            'side',
            'high'
        );
        
        add_meta_box(
            'geo_quick_analyze',
            '快速分析',
            [$this, 'render_quick_analyze_box'],
            ['post', 'page'],
            'side',
            'high'
        );
    }
    
    public function render_meta_box($post) {
        $analysis = $this->analyzer->get_post_analysis($post->ID);
        
        if (empty($analysis)) {
            echo '<p>暂无分析结果，请先分析此内容。</p>';
            return;
        }
        
        echo $this->analyzer->display_analysis_result($post->ID, $analysis);
    }
    
    public function render_quick_analyze_box($post) {
        ?>
        <div class="geo-quick-analyze-box">
            <p class="description">点击下方按钮立即分析当前内容</p>
            <button type="button" 
                    id="geo-analyze-post" 
                    class="button button-primary button-large"
                    data-post-id="<?php echo esc_attr($post->ID); ?>">
                <span class="dashicons dashicons-analytics"></span>
                开始分析
            </button>
            
            <div id="geo-analyze-status" class="geo-analyze-status" style="display: none;">
                <span class="spinner is-active"></span>
                <span class="status-text">分析中...</span>
            </div>
        </div>
        <?php
    }
    
    public function render_stats_widget() {
        $stats = $this->analyzer->get_analysis_stats();
        $quota = $this->quota->get_quota_info();
        
        ?>
        <div class="geo-stats-widget">
            <div class="stat-item">
                <div class="stat-value"><?php echo number_format($stats['totalAnalyses'] ?? 0); ?></div>
                <div class="stat-label">总分析次数</div>
            </div>
            
            <div class="stat-item">
                <div class="stat-value"><?php echo number_format($stats['thisMonth'] ?? 0); ?></div>
                <div class="stat-label">本月分析</div>
            </div>
            
            <div class="stat-item">
                <div class="stat-value"><?php echo number_format($quota['used']); ?></div>
                <div class="stat-label">今日使用</div>
            </div>
            
            <div class="stat-item">
                <div class="stat-value"><?php echo number_format($stats['averageScore'] ?? 0, 1); ?></div>
                <div class="stat-label">平均得分</div>
            </div>
        </div>
        
        <p class="geo-widget-footer">
            <a href="<?php echo admin_url('admin.php?page=geo-analyzer-history'); ?>">查看完整历史 &rarr;</a>
        </p>
        <?php
    }
    
    public function render_quota_widget() {
        $this->quota->display_quota_widget();
    }
    
    public function render_dashboard_page() {
        $license = $this->upgrade->check_license();
        $quota = $this->quota->get_quota_info();
        $stats = $this->analyzer->get_analysis_stats();
        
        ?>
        <div class="wrap geo-dashboard">
            <div class="geo-header">
                <h1>🌍 GeoAdwise — AI GEO 优化工作台</h1>
                <div class="geo-header-info">
                    <span class="plan-badge plan-<?php echo esc_attr($license['plan']); ?>">
                        <?php echo esc_html($this->upgrade->get_plan_label($license['plan'])); ?>
                    </span>
                    <?php if (!empty($license['expires_at'])): ?>
                    <span class="expires-info">
                        有效期至: <?php echo esc_html(date('Y-m-d', strtotime($license['expires_at']))); ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php $promotion = $this->upgrade->get_current_promotion(); ?>
            <?php if ($promotion): ?>
            <div class="geo-promotion-banner <?php echo esc_attr($promotion['type']); ?>">
                <div class="promotion-icon">🎁</div>
                <div class="promotion-content">
                    <h3><?php echo esc_html($promotion['title']); ?></h3>
                    <p><?php echo esc_html($promotion['message']); ?></p>
                    <a href="<?php echo admin_url('admin.php?page=geo-analyzer-upgrade'); ?>" 
                       class="button button-primary">
                        立即升级
                    </a>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="geo-cards">
                <div class="geo-card">
                    <div class="card-icon">📊</div>
                    <div class="card-title">今日配额</div>
                    <div class="card-value">
                        <?php echo $quota['is_unlimited'] ? '∞' : $quota['remaining']; ?> / <?php echo $quota['is_unlimited'] ? '∞' : $quota['limit']; ?>
                    </div>
                    <div class="card-footer">
                        已使用 <?php echo $quota['used']; ?> 次
                    </div>
                </div>
                
                <div class="geo-card">
                    <div class="card-icon">📈</div>
                    <div class="card-title">总分析次数</div>
                    <div class="card-value"><?php echo number_format($stats['totalAnalyses'] ?? 0); ?></div>
                    <div class="card-footer">
                        本月: <?php echo number_format($stats['thisMonth'] ?? 0); ?>
                    </div>
                </div>
                
                <div class="geo-card">
                    <div class="card-icon">⭐</div>
                    <div class="card-title">平均得分</div>
                    <div class="card-value"><?php echo number_format($stats['averageScore'] ?? 0, 1); ?></div>
                    <div class="card-footer">
                        满分: 100
                    </div>
                </div>
                
                <div class="geo-card">
                    <div class="card-icon">🚀</div>
                    <div class="card-title">当前版本</div>
                    <div class="card-value"><?php echo esc_html($license['plan']); ?></div>
                    <div class="card-footer">
                        <a href="<?php echo admin_url('admin.php?page=geo-analyzer-upgrade'); ?>">升级 &rarr;</a>
                    </div>
                </div>
            </div>
            
            <div class="geo-actions">
                <a href="<?php echo admin_url('admin.php?page=geo-analyzer-history'); ?>" class="button">
                    查看分析历史
                </a>
                <a href="<?php echo admin_url('admin.php?page=geo-analyzer-settings'); ?>" class="button">
                    配置设置
                </a>
                <a href="<?php echo admin_url('admin.php?page=geo-analyzer-upgrade'); ?>" class="button button-primary">
                    升级到高级版
                </a>
            </div>
        </div>
        <?php
    }
    
    public function render_history_page() {
        $page = isset($_GET['paged']) ? intval($_GET['paged']) : 1;
        $per_page = 20;
        
        $result = $this->analyzer->get_analysis_history([
            'page' => $page,
            'limit' => $per_page
        ]);
        
        $analyses = $result['data']['analyses'] ?? [];
        $total = $result['data']['meta']['total'] ?? 0;
        
        ?>
        <div class="wrap geo-history">
            <h1>📊 分析历史</h1>
            
            <div class="tablenav top">
                <div class="alignleft actions">
                    <select id="geo-filter-status">
                        <option value="">所有状态</option>
                        <option value="completed">已完成</option>
                        <option value="processing">处理中</option>
                        <option value="failed">失败</option>
                    </select>
                    <input type="text" 
                           id="geo-search-analysis" 
                           placeholder="搜索分析..." 
                           class="regular-text">
                </div>
            </div>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>标题</th>
                        <th>得分</th>
                        <th>状态</th>
                        <th>创建时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($analyses)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">暂无分析记录</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($analyses as $analysis): ?>
                        <tr>
                            <td><?php echo esc_html(substr($analysis['id'], 0, 8)); ?>...</td>
                            <td><?php echo esc_html($analysis['title'] ?? '-'); ?></td>
                            <td>
                                <span class="score-badge <?php echo $analysis['overallScore'] >= 80 ? 'excellent' : ($analysis['overallScore'] >= 60 ? 'good' : 'fair'); ?>">
                                    <?php echo esc_html($analysis['overallScore']); ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $status_labels = [
                                    'completed' => '已完成',
                                    'processing' => '处理中',
                                    'failed' => '失败'
                                ];
                                echo esc_html($status_labels[$analysis['status']] ?? $analysis['status']);
                                ?>
                            </td>
                            <td><?php echo date('Y-m-d H:i', strtotime($analysis['createdAt'])); ?></td>
                            <td>
                                <button class="button button-small">查看详情</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <?php
            $total_pages = ceil($total / $per_page);
            if ($total_pages > 1):
                $pagination_args = [
                    'base' => add_query_arg('paged', '%#%'),
                    'format' => '',
                    'prev_text' => '&laquo; 上一页',
                    'next_text' => '下一页 &raquo;',
                    'total' => $total_pages,
                    'current' => $page
                ];
                echo paginate_links($pagination_args);
            endif;
            ?>
        </div>
        <?php
    }
    
    public function display_admin_notices() {
        $license = $this->upgrade->check_license();
        
        if ($license['plan'] === 'free' && !$this->upgrade->is_license_expired()) {
            $promotion = $this->upgrade->get_current_promotion();
            if ($promotion) {
                ?>
                <div class="notice notice-info is-dismissible geo-notice">
                    <p><strong><?php echo esc_html($promotion['title']); ?></strong></p>
                    <p><?php echo esc_html($promotion['message']); ?></p>
                    <p>
                        <a href="<?php echo admin_url('admin.php?page=geo-analyzer-upgrade'); ?>" class="button button-primary">
                            立即升级
                        </a>
                    </p>
                </div>
                <?php
            }
        }
        
        if ($this->upgrade->is_license_expired()) {
            ?>
            <div class="notice notice-warning is-dismissible">
                <p><strong>GEO Analyzer 许可证已过期</strong></p>
                <p>您的许可证已过期，请续费以继续使用高级功能。</p>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=geo-analyzer-upgrade'); ?>" class="button button-primary">
                        续费许可证
                    </a>
                </p>
            </div>
            <?php
        }
    }
    
    public function enqueue_admin_scripts() {
        wp_enqueue_style('geo-admin', GEO_ANALYZER_URL . 'assets/css/admin.css', [], GEO_ANALYZER_VERSION);
        wp_enqueue_script('geo-admin', GEO_ANALYZER_URL . 'assets/js/admin.js', ['jquery'], GEO_ANALYZER_VERSION, true);
        
        wp_localize_script('geo-admin', 'geoAnalyzer', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('geo-analyzer'),
            'apiUrl' => get_option('geo_analyzer_api_url', GEO_Analyzer_API_Client::DEFAULT_API_BASE_URL),
            'strings' => [
                'analyzing' => '分析中...',
                'analyzingFailed' => '分析失败',
                'quotaExceeded' => '本月内容优化参考配额已用完，实际额度以 GeoAdwise 控制台为准',
                'upgradeRequired' => '此功能需要升级 GeoAdwise 套餐'
            ]
        ]);
    }
}
