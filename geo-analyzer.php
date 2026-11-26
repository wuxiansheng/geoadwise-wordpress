<?php
/**
 * Plugin Name: GeoAdwise - AI GEO Content Optimizer
 * Plugin URI: https://www.geoadwise.com/products/geo
 * Description: 将 GeoAdwise 生成式引擎优化（GEO）内容诊断与改写能力集成到 WordPress 与 WooCommerce，辅助提升内容结构清晰度、可引用性与真实性核查。
 * Version: 1.1.0
 * Author: GeoAdwise
 * Author URI: https://www.geoadwise.com
 * License: GPL v2 or later
 * Text Domain: geo-analyzer
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

define('GEO_ANALYZER_VERSION', '1.1.0');
define('GEO_ANALYZER_PATH', plugin_dir_path(__FILE__));
define('GEO_ANALYZER_URL', plugin_dir_url(__FILE__));
define('GEO_ANALYZER_BASENAME', plugin_basename(__FILE__));

require_once GEO_ANALYZER_PATH . 'includes/class-api-client.php';
require_once GEO_ANALYZER_PATH . 'includes/class-analyzer.php';
require_once GEO_ANALYZER_PATH . 'includes/class-admin.php';
require_once GEO_ANALYZER_PATH . 'includes/class-settings.php';
require_once GEO_ANALYZER_PATH . 'includes/class-upgrade.php';
require_once GEO_ANALYZER_PATH . 'includes/class-quota.php';

class GEO_Analyzer {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
        $this->init_admin_hooks();
        $this->init_gutenberg();
    }

    private function load_dependencies() {
        add_action('plugins_loaded', function() {
            load_plugin_textdomain('geo-analyzer', false, dirname(GEO_ANALYZER_BASENAME) . '/languages/');
        });
    }

    private function init_hooks() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_scripts']);
        add_action('wp_enqueue_styles', [$this, 'enqueue_styles']);
        add_action('wp_ajax_geo_quick_analyze', [$this, 'ajax_quick_analyze']);
        add_action('wp_ajax_geo_test_connection', [$this, 'ajax_test_connection']);
    }

    private function init_admin_hooks() {
        if (is_admin()) {
            new GEO_Analyzer_Admin();
            new GEO_Analyzer_Settings();
        }
    }

    private function init_gutenberg() {
        add_action('init', [$this, 'register_gutenberg_blocks']);
    }

    public function register_gutenberg_blocks() {
        register_block_type('geo-analyzer/quick-analysis', [
            'editor_script' => 'geo-analyzer-gutenberg-editor',
            'editor_style' => 'geo-analyzer-editor',
            'style' => 'geo-analyzer-frontend',
            'attributes' => [
                'analyzed' => [
                    'type' => 'boolean',
                    'default' => false
                ],
                'score' => [
                    'type' => 'number',
                    'default' => 0
                ],
                'suggestions' => [
                    'type' => 'array',
                    'default' => []
                ]
            ],
            'render_callback' => [$this, 'render_gutenberg_block']
        ]);
    }

    public function render_gutenberg_block($attributes) {
        if (empty($attributes['analyzed'])) {
            return '<div class="geo-analysis-placeholder">点击分析按钮开始 GeoAdwise 内容诊断</div>';
        }

        $analyzer = new GEO_Analyzer_Content();
        return $analyzer->display_analysis_result(null, [
            'overallScore' => $attributes['score'] ?? 0,
            'scores' => $attributes['scores'] ?? [],
            'suggestions' => $attributes['suggestions'] ?? []
        ]);
    }

    public function enqueue_scripts() {
        if (file_exists(GEO_ANALYZER_PATH . 'assets/js/frontend.js')) {
            wp_enqueue_script('geo-analyzer-frontend', GEO_ANALYZER_URL . 'assets/js/frontend.js', [], GEO_ANALYZER_VERSION, true);
        }

        if (is_admin()) {
            wp_enqueue_script('geo-analyzer-admin', GEO_ANALYZER_URL . 'assets/js/admin.js', ['jquery'], GEO_ANALYZER_VERSION, true);
            wp_enqueue_script('geo-analyzer-gutenberg-editor', GEO_ANALYZER_URL . 'assets/js/gutenberg.js', ['wp-blocks', 'wp-element', 'wp-components', 'wp-editor'], GEO_ANALYZER_VERSION, true);

            wp_localize_script('geo-analyzer-admin', 'geoAnalyzerAdmin', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('geo-analyzer'),
                'apiUrl' => get_option('geo_analyzer_api_url', GEO_Analyzer_API_Client::DEFAULT_API_BASE_URL)
            ]);
        }
    }

    public function enqueue_styles() {
        wp_enqueue_style('geo-analyzer-frontend', GEO_ANALYZER_URL . 'assets/css/frontend.css', [], GEO_ANALYZER_VERSION);

        if (is_admin()) {
            wp_enqueue_style('geo-analyzer-admin', GEO_ANALYZER_URL . 'assets/css/admin.css', [], GEO_ANALYZER_VERSION);
            if (file_exists(GEO_ANALYZER_PATH . 'assets/css/editor.css')) {
                wp_enqueue_style('geo-analyzer-editor', GEO_ANALYZER_URL . 'assets/css/editor.css', [], GEO_ANALYZER_VERSION);
            }
        }
    }

    public function ajax_quick_analyze() {
        check_ajax_referer('geo-analyzer', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => '权限不足'], 403);
        }

        $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        $content = isset($_POST['content']) ? sanitize_textarea_field(wp_unslash($_POST['content'])) : '';
        $title = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
        $url = '';

        if ($post_id > 0) {
            if (!current_user_can('edit_post', $post_id)) {
                wp_send_json_error(['message' => '无权编辑该文章'], 403);
            }
            $post = get_post($post_id);
            if (!$post) {
                wp_send_json_error(['message' => '文章不存在'], 404);
            }
            if (empty($title)) {
                $title = $post->post_title;
            }
            if (empty($content)) {
                $content = wp_strip_all_tags($post->post_content);
            }
            $url = get_permalink($post_id) ?: '';
        }

        if (empty(trim($content))) {
            wp_send_json_error(['message' => '内容不能为空'], 400);
        }

        $analyzer = new GEO_Analyzer_Content();
        $result = $analyzer->analyze_content($content, $title, $url);

        if (!empty($result['success'])) {
            if ($post_id > 0 && !empty($result['data'])) {
                $analyzer->save_analysis_to_post($post_id, $result['data']);
            }
            wp_send_json_success([
                'success' => true,
                'data' => $result['data'] ?? $result
            ]);
        } else {
            wp_send_json_error(['message' => $result['error'] ?? '分析失败']);
        }
    }

    public function ajax_test_connection() {
        check_ajax_referer('geo-test-connection', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => '权限不足'], 403);
        }

        $api_url = isset($_POST['api_url']) ? esc_url_raw(wp_unslash($_POST['api_url'])) : '';
        $client = new GEO_Analyzer_API_Client($api_url ?: null);
        $result = $client->health_check();

        if (!empty($result['success'])) {
            wp_send_json_success([
                'message' => 'HTTPS 连接与健康检查通过',
                'status' => $result['data']['status'] ?? 'healthy'
            ]);
        } else {
            wp_send_json_error([
                'message' => $result['error'] ?? '连接失败，请核对 HTTPS 地址与网络状态'
            ]);
        }
    }
}

function geo_analyzer() {
    return GEO_Analyzer::get_instance();
}

add_action('plugins_loaded', 'geo_analyzer');
