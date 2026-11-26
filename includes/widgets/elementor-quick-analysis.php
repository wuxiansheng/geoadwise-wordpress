<?php
/**
 * Elementor Quick Analysis Widget
 * 提供 Elementor 快速分析小部件
 */

if (!defined('ABSPATH')) {
    exit;
}

class GEO_Analyzer_Elementor_Quick_Analysis extends \Elementor\Widget_Base {
    
    public function get_name() {
        return 'geo-quick-analysis';
    }
    
    public function get_title() {
        return 'GEO 快速分析';
    }
    
    public function get_icon() {
        return 'eicon-analytics';
    }
    
    public function get_categories() {
        return ['general'];
    }
    
    protected function register_controls() {
        $this->start_controls_section(
            'section_content',
            [
                'label' => '内容',
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT
            ]
        );
        
        $this->add_control(
            'content_source',
            [
                'label' => '内容来源',
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'manual' => '手动输入',
                    'current_post' => '当前文章/页面',
                    'post_id' => '指定文章ID'
                ],
                'default' => 'manual'
            ]
        );
        
        $this->add_control(
            'manual_content',
            [
                'label' => '内容',
                'type' => \Elementor\Controls_Manager::TEXTAREA,
                'default' => '',
                'condition' => [
                    'content_source' => 'manual'
                ]
            ]
        );
        
        $this->add_control(
            'post_id_input',
            [
                'label' => '文章ID',
                'type' => \Elementor\Controls_Manager::NUMBER,
                'default' => '',
                'condition' => [
                    'content_source' => 'post_id'
                ]
            ]
        );
        
        $this->add_control(
            'show_button',
            [
                'label' => '显示分析按钮',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'yes',
                'label_on' => '显示',
                'label_off' => '隐藏'
            ]
        );
        
        $this->add_control(
            'button_text',
            [
                'label' => '按钮文本',
                'type' => \Elementor\Controls_Manager::TEXT,
                'default' => '开始分析',
                'condition' => [
                    'show_button' => 'yes'
                ]
            ]
        );
        
        $this->add_control(
            'auto_analyze',
            [
                'label' => '自动分析',
                'type' => \Elementor\Controls_Manager::SWITCHER,
                'default' => 'no',
                'label_on' => '启用',
                'label_off' => '禁用'
            ]
        );
        
        $this->end_controls_section();
        
        $this->start_controls_section(
            'section_style',
            [
                'label' => '样式',
                'tab' => \Elementor\Controls_Manager::TAB_STYLE
            ]
        );
        
        $this->add_control(
            'alignment',
            [
                'label' => '对齐',
                'type' => \Elementor\Controls_Manager::CHOOSE,
                'options' => [
                    'left' => '左对齐',
                    'center' => '居中',
                    'right' => '右对齐'
                ],
                'default' => 'center',
                'toggle' => true
            ]
        );
        
        $this->add_control(
            'button_size',
            [
                'label' => '按钮大小',
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'small' => '小',
                    'medium' => '中',
                    'large' => '大'
                ],
                'default' => 'medium'
            ]
        );
        
        $this->end_controls_section();
    }
    
    protected function render() {
        $settings = $this->get_settings_for_display();
        $content_source = $settings['content_source'];
        $show_button = $settings['show_button'] === 'yes';
        $button_text = $settings['button_text'];
        $auto_analyze = $settings['auto_analyze'] === 'yes';
        $alignment = $settings['alignment'];
        $button_size = $settings['button_size'];
        
        $content = '';
        
        switch ($content_source) {
            case 'manual':
                $content = $settings['manual_content'];
                break;
                
            case 'current_post':
                $content = get_the_content();
                break;
                
            case 'post_id':
                $post_id = intval($settings['post_id_input']);
                if ($post_id > 0) {
                    $post = get_post($post_id);
                    $content = $post ? $post->post_content : '';
                }
                break;
        }
        
        $element_id = 'geo-elementor-' . $this->get_id();
        
        ?>
        <div class="geo-elementor-widget" 
             data-align="<?php echo esc_attr($alignment); ?>"
             data-auto-analyze="<?php echo $auto_analyze ? 'true' : 'false'; ?>"
             data-content="<?php echo esc_attr(wp_json_encode(['content' => $content])); ?>"
             id="<?php echo esc_attr($element_id); ?>">
            
            <?php if ($show_button): ?>
            <div class="geo-elementor-button-wrapper">
                <button type="button" 
                        class="geo-elementor-analyze-btn geo-btn-<?php echo esc_attr($button_size); ?>"
                        data-element-id="<?php echo esc_attr($this->get_id()); ?>">
                    <span class="btn-icon">📊</span>
                    <span class="btn-text"><?php echo esc_html($button_text); ?></span>
                </button>
            </div>
            <?php endif; ?>
            
            <div class="geo-elementor-result" id="geo-result-<?php echo esc_attr($this->get_id()); ?>"></div>
            
            <div class="geo-elementor-loading" id="geo-loading-<?php echo esc_attr($this->get_id()); ?>" style="display: none;">
                <span class="spinner"></span>
                <span class="loading-text">分析中...</span>
            </div>
        </div>
        <?php
    }
}
