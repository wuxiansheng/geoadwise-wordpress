<?php
/**
 * Content Analyzer Class
 * 处理内容分析功能
 */

class GEO_Analyzer_Content {
    
    private $api_client;
    
    public function __construct() {
        $this->api_client = new GEO_Analyzer_API_Client();
    }
    
    public function analyze_content($content, $title = '', $url = '') {
        $quota = new GEO_Analyzer_Quota();
        
        if (!$quota->check_availability()) {
            return [
                'success' => false,
                'error' => '已达到每日使用配额，请升级或明天再试'
            ];
        }
        
        $options = [];
        if (!empty($title)) {
            $options['title'] = $title;
        }
        if (!empty($url)) {
            $options['url'] = $url;
        }
        
        $result = $this->api_client->analyze_content($content, $options);
        
        if ($result['success'] ?? false) {
            $quota->increment_usage();
        }
        
        return $result;
    }
    
    public function batch_analyze($items) {
        $quota = new GEO_Analyzer_Quota();
        $upgrade = new GEO_Analyzer_Upgrade();
        
        if (!$upgrade->has_feature('batch_analysis')) {
            return [
                'success' => false,
                'error' => '批量分析功能需要升级到专业版'
            ];
        }
        
        $count = count($items);
        if (!$quota->check_batch_availability($count)) {
            return [
                'success' => false,
                'error' => '配额不足，请升级或减少分析数量'
            ];
        }
        
        $result = $this->api_client->batch_analyze($items);
        
        if ($result['success'] ?? false) {
            $quota->increment_usage($count);
        }
        
        return $result;
    }
    
    public function compare_contents($content1, $content2) {
        $upgrade = new GEO_Analyzer_Upgrade();
        
        if (!$upgrade->has_feature('comparison')) {
            return [
                'success' => false,
                'error' => '竞品对比功能需要升级到专业版'
            ];
        }
        
        return $this->api_client->compare_contents($content1, $content2);
    }
    
    public function get_analysis_history($user_id = null, $params = []) {
        if ($user_id === null) {
            $user_id = get_current_user_id();
        }
        
        return $this->api_client->get_analysis_history($params);
    }
    
    public function get_analysis_stats($user_id = null) {
        return $this->api_client->get_analysis_stats();
    }
    
    public function save_analysis_to_post($post_id, $analysis_data) {
        update_post_meta($post_id, '_geo_analysis', $analysis_data);
        update_post_meta($post_id, '_geo_analyzed_at', current_time('mysql'));
        update_post_meta($post_id, '_geo_analyzed_by', get_current_user_id());
    }
    
    public function get_post_analysis($post_id) {
        return get_post_meta($post_id, '_geo_analysis', true);
    }
    
    public function display_analysis_result($post_id = null, $data = []) {
        if (empty($data)) {
            return '';
        }
        
        $overall_score = $data['overallScore'] ?? 0;
        $scores = $data['scores'] ?? [];
        $suggestions = $data['suggestions'] ?? [];
        
        $score_class = $overall_score >= 80 ? 'excellent' : ($overall_score >= 60 ? 'good' : ($overall_score >= 40 ? 'fair' : 'poor'));
        $score_color = $overall_score >= 80 ? '#22c55e' : ($overall_score >= 60 ? '#3b82f6' : ($overall_score >= 40 ? '#f59e0b' : '#ef4444'));
        
        ob_start();
        ?>
        <div class="geo-analysis-result">
            <div class="geo-header">
                <div class="geo-score-circle">
                    <svg viewBox="0 0 36 36" class="score-chart">
                        <path class="score-bg" d="M18 2.0845 a 15.9155 15.9155 0 0 1 15.9155 15.9155 0 0 1 -15.9155 15.9155" fill="none" stroke="#e5e7eb" stroke-width="3"/>
                        <path class="score-fill" d="M18 2.0845 a 15.9155 15.9155 0 0 1 15.9155 15.9155 0 0 1 -15.9155 15.9155" 
                              fill="none" 
                              stroke="<?php echo esc_attr($score_color); ?>" 
                              stroke-width="3"
                              stroke-dasharray="<?php echo $overall_score * 1.59155; ?>, 100"
                              stroke-dashoffset="0"
                              transform="rotate(-90 18 18)"/>
                        <text x="18" y="20" text-anchor="middle" font-size="10" fill="<?php echo esc_attr($score_color); ?>"><?php echo $overall_score; ?></text>
                    </svg>
                </div>
                <div class="geo-title">
                    <h3>📊 GEO 分析结果</h3>
                    <div class="score-label <?php echo esc_attr($score_class); ?>">
                        <?php 
                        $labels = [
                            'excellent' => '优秀',
                            'good' => '良好', 
                            'fair' => '一般',
                            'poor' => '较差'
                        ];
                        echo esc_html($labels[$score_class]);
                        ?>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($scores)): ?>
            <div class="geo-dimension-scores">
                <h4>📈 维度评分</h4>
                <div class="scores-grid">
                    <?php foreach ($scores as $dimension => $score): ?>
                    <div class="score-item">
                        <span class="dimension-name"><?php echo esc_html($dimension); ?></span>
                        <div class="score-bar">
                            <div class="score-fill" style="width: <?php echo esc_attr($score); ?>%"></div>
                        </div>
                        <span class="score-value"><?php echo esc_html($score); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($suggestions)): ?>
            <div class="geo-suggestions">
                <h4>💡 优化建议</h4>
                <ul class="suggestion-list">
                    <?php foreach ($suggestions as $index => $suggestion): ?>
                    <li class="suggestion-item">
                        <span class="suggestion-number"><?php echo $index + 1; ?></span>
                        <span class="suggestion-text"><?php echo esc_html($suggestion); ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
            
            <div class="geo-footer">
                <span class="timestamp">分析时间: <?php echo current_time('Y-m-d H:i:s'); ?></span>
                <a href="#" class="reanalyze-link">重新分析</a>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function add_quick_analyze_button($editor_id) {
        if (!current_user_can('edit_posts')) {
            return;
        }
        
        ?>
        <button type="button" 
                id="geo-quick-analyze-<?php echo esc_attr($editor_id); ?>" 
                class="button geo-quick-analyze"
                data-editor-id="<?php echo esc_attr($editor_id); ?>">
            <span class="dashicons dashicons-analytics"></span>
            <span>快速分析</span>
        </button>
        <?php
    }
}
