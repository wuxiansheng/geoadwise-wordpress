<?php
/**
 * Elementor Integration Class
 * 处理 Elementor 小部件集成
 */

class GEO_Analyzer_Elementor {
    
    public function __construct() {
        if (!did_action('elementor/loaded')) {
            return;
        }
        
        $this->init_hooks();
    }
    
    private function init_hooks() {
        add_action('elementor/widgets/register', [$this, 'register_widgets']);
        add_action('elementor/editor/before_enqueue_scripts', [$this, 'enqueue_editor_scripts']);
    }
    
    public function register_widgets($widgets_manager) {
        require_once GEO_ANALYZER_PATH . 'includes/widgets/elementor-quick-analysis.php';
        
        $widgets_manager->register(new GEO_Analyzer_Elementor_Quick_Analysis());
    }
    
    public function enqueue_editor_scripts() {
        wp_enqueue_style('geo-elementor-editor', GEO_ANALYZER_URL . 'assets/css/elementor.css', [], GEO_ANALYZER_VERSION);
        wp_enqueue_script('geo-elementor-editor', GEO_ANALYZER_URL . 'assets/js/elementor.js', ['jquery'], GEO_ANALYZER_VERSION, true);
        
        wp_localize_script('geo-elementor-editor', 'geoElementor', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('geo-analyzer')
        ]);
    }
}
