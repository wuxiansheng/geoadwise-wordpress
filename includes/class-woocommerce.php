<?php
/**
 * WooCommerce Integration Class
 * 处理 WooCommerce 产品分析功能
 */

class GEO_Analyzer_WooCommerce {
    
    private $analyzer;
    private $upgrade;
    
    public function __construct() {
        if (!class_exists('WooCommerce')) {
            return;
        }
        
        $this->analyzer = new GEO_Analyzer_Content();
        $this->upgrade = new GEO_Analyzer_Upgrade();
        
        $this->init_hooks();
    }
    
    private function init_hooks() {
        add_action('add_meta_boxes', [$this, 'add_product_meta_boxes']);
        add_action('wp_ajax_geo_analyze_product', [$this, 'ajax_analyze_product']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_filter('woocommerce_product_data_tabs', [$this, 'add_analysis_tab'], 50);
        add_action('woocommerce_product_data_panels', [$this, 'render_analysis_panel']);
    }
    
    public function add_product_meta_boxes() {
        add_meta_box(
            'geo_product_analysis',
            'GEO 产品分析',
            [$this, 'render_product_meta_box'],
            'product',
            'side',
            'high'
        );
    }
    
    public function render_product_meta_box($post) {
        $product = wc_get_product($post->ID);
        
        if (!$product) {
            echo '<p>无法加载产品信息</p>';
            return;
        }
        
        $analysis = get_post_meta($post->ID, '_geo_product_analysis', true);
        
        ?>
        <div class="geo-product-analysis-box">
            <?php if (empty($analysis)): ?>
            <div class="geo-not-analyzed">
                <p class="description">尚未分析此产品</p>
                <button type="button" 
                        id="geo-analyze-product" 
                        class="button button-primary"
                        data-product-id="<?php echo esc_attr($post->ID); ?>">
                    <span class="dashicons dashicons-analytics"></span>
                    开始分析
                </button>
            </div>
            <?php else: ?>
            <div class="geo-analyzed-result">
                <?php $this->display_product_analysis($analysis); ?>
                <button type="button" 
                        id="geo-reanalyze-product" 
                        class="button button-secondary"
                        data-product-id="<?php echo esc_attr($post->ID); ?>">
                    重新分析
                </button>
            </div>
            <?php endif; ?>
            
            <div id="geo-analyze-product-status" style="display: none;">
                <span class="spinner is-active"></span>
                <span class="status-text">分析中...</span>
            </div>
        </div>
        <?php
    }
    
    public function ajax_analyze_product() {
        check_ajax_referer('geo-analyzer', 'nonce');
        
        if (!current_user_can('edit_products')) {
            wp_send_json_error(['message' => '权限不足']);
        }
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        
        if (!$product_id) {
            wp_send_json_error(['message' => '无效的产品ID']);
        }
        
        $product = wc_get_product($product_id);
        
        if (!$product) {
            wp_send_json_error(['message' => '产品不存在']);
        }
        
        $content = $this->get_product_content($product);
        
        if (empty($content)) {
            wp_send_json_error(['message' => '产品内容为空']);
        }
        
        $result = $this->analyzer->analyze_content(
            $content,
            $product->get_name(),
            $product->get_permalink()
        );
        
        if ($result['success'] ?? false) {
            $analysis_data = $this->process_product_analysis($result['data'], $product);
            update_post_meta($product_id, '_geo_product_analysis', $analysis_data);
            update_post_meta($product_id, '_geo_analyzed_at', current_time('mysql'));
            
            wp_send_json_success([
                'success' => true,
                'data' => $analysis_data
            ]);
        } else {
            wp_send_json_error(['message' => $result['error'] ?? '分析失败']);
        }
    }
    
    private function get_product_content($product) {
        $parts = [];
        
        $parts[] = '产品名称: ' . $product->get_name();
        
        $description = $product->get_description();
        if (!empty($description)) {
            $parts[] = '产品描述: ' . $description;
        }
        
        $short_description = $product->get_short_description();
        if (!empty($short_description)) {
            $parts[] = '短描述: ' . $short_description;
        }
        
        if ($product->get_sku()) {
            $parts[] = 'SKU: ' . $product->get_sku();
        }
        
        $categories = get_the_terms($product->get_id(), 'product_cat');
        if (!empty($categories) && !is_wp_error($categories)) {
            $category_names = wp_list_pluck($categories, 'name');
            $parts[] = '分类: ' . implode(', ', $category_names);
        }
        
        $tags = get_the_terms($product->get_id(), 'product_tag');
        if (!empty($tags) && !is_wp_error($tags)) {
            $tag_names = wp_list_pluck($tags, 'name');
            $parts[] = '标签: ' . implode(', ', $tag_names);
        }
        
        $attributes = $product->get_attributes();
        if (!empty($attributes)) {
            $parts[] = '产品属性: ' . $this->format_attributes($attributes);
        }
        
        if ($product->is_type('variable')) {
            $variations = $product->get_available_variations();
            if (!empty($variations)) {
                $parts[] = '变体数量: ' . count($variations);
            }
        }
        
        return implode("\n\n", $parts);
    }
    
    private function format_attributes($attributes) {
        $formatted = [];
        
        foreach ($attributes as $attribute) {
            $name = $attribute->get_name();
            $options = $attribute->get_options();
            $formatted[] = $name . ': ' . implode(', ', $options);
        }
        
        return implode('; ', $formatted);
    }
    
    private function process_product_analysis($analysis_data, $product) {
        $processed = [
            'overallScore' => $analysis_data['overallScore'] ?? 0,
            'scores' => $analysis_data['scores'] ?? [],
            'suggestions' => $analysis_data['suggestions'] ?? [],
            'analyzedAt' => current_time('mysql'),
            'productName' => $product->get_name(),
            'productPrice' => $product->get_price(),
            'productUrl' => $product->get_permalink()
        ];
        
        return $processed;
    }
    
    private function display_product_analysis($analysis) {
        $overall_score = $analysis['overallScore'] ?? 0;
        $scores = $analysis['scores'] ?? [];
        $suggestions = $analysis['suggestions'] ?? [];
        
        $score_class = $overall_score >= 80 ? 'excellent' : ($overall_score >= 60 ? 'good' : ($overall_score >= 40 ? 'fair' : 'poor'));
        
        ob_start();
        ?>
        <div class="geo-product-analysis-result">
            <div class="geo-score-display">
                <div class="score-circle <?php echo esc_attr($score_class); ?>">
                    <span class="score"><?php echo esc_html($overall_score); ?></span>
                </div>
                <div class="score-label">产品内容质量得分</div>
            </div>
            
            <?php if (!empty($scores)): ?>
            <div class="geo-dimension-breakdown">
                <h4>维度评分</h4>
                <?php foreach ($scores as $dimension => $score): ?>
                <div class="dimension-row">
                    <span class="dimension-name"><?php echo esc_html($dimension); ?></span>
                    <div class="score-bar">
                        <div class="score-fill" style="width: <?php echo esc_attr($score); ?>%"></div>
                    </div>
                    <span class="score-value"><?php echo esc_html($score); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($suggestions)): ?>
            <div class="geo-suggestions-list">
                <h4>优化建议</h4>
                <ul>
                    <?php foreach ($suggestions as $index => $suggestion): ?>
                    <li>
                        <span class="suggestion-number"><?php echo $index + 1; ?></span>
                        <span class="suggestion-text"><?php echo esc_html($suggestion); ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function add_analysis_tab($tabs) {
        $tabs['geo_analysis'] = [
            'label' => 'GEO 分析',
            'target' => 'geo_analysis_data',
            'class' => 'geo-analysis-tab',
            'priority' => 50
        ];
        
        return $tabs;
    }
    
    public function render_analysis_panel() {
        global $post;
        
        if (!$post) {
            return;
        }
        
        $analysis = get_post_meta($post->ID, '_geo_product_analysis', true);
        
        ?>
        <div id="geo_analysis_data" class="panel woocommerce_options_panel">
            <?php if (empty($analysis)): ?>
            <div class="geo-woocommerce-no-analysis">
                <div class="placeholder-content">
                    <div class="icon">📊</div>
                    <h3>产品分析</h3>
                    <p>使用 GEO AI 分析产品内容质量，获得优化建议</p>
                    <button type="button" 
                            id="geo-woo-analyze" 
                            class="button button-primary button-large"
                            data-product-id="<?php echo esc_attr($post->ID); ?>">
                        开始分析
                    </button>
                </div>
            </div>
            <?php else: ?>
            <div class="geo-woocommerce-analysis">
                <?php echo $this->display_product_analysis($analysis); ?>
                <div class="analysis-actions">
                    <button type="button" 
                            id="geo-woo-reanalyze" 
                            class="button button-secondary"
                            data-product-id="<?php echo esc_attr($post->ID); ?>">
                        重新分析
                    </button>
                    <button type="button" 
                            id="geo-woo-export" 
                            class="button"
                            data-product-id="<?php echo esc_attr($post->ID); ?>">
                        导出报告
                    </button>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    public function enqueue_scripts() {
        if (!current_user_can('edit_products')) {
            return;
        }
        
        wp_enqueue_script('geo-woocommerce', GEO_ANALYZER_URL . 'assets/js/woocommerce.js', ['jquery'], GEO_ANALYZER_VERSION, true);
        
        wp_localize_script('geo-woocommerce', 'geoWooCommerce', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('geo-analyzer'),
            'strings' => [
                'analyzing' => '分析中...',
                'analyzingFailed' => '分析失败',
                'exportFailed' => '导出失败'
            ]
        ]);
    }
}
