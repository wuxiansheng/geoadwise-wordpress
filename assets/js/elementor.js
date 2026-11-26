jQuery(document).ready(function($) {
    const $document = $(document);
    
    function analyzeElementorContent(elementId, content) {
        const $button = $('.geo-elementor-analyze-btn[data-element-id="' + elementId + '"]');
        const $result = $('#geo-result-' + elementId);
        const $loading = $('#geo-loading-' + elementId);
        
        $button.prop('disabled', true);
        $loading.show();
        $result.hide();
        
        $.ajax({
            url: geoElementor.ajaxUrl,
            type: 'POST',
            data: {
                action: 'geo_quick_analyze',
                nonce: geoElementor.nonce,
                content: content
            },
            success: function(response) {
                if (response.success) {
                    $result.html(displayAnalysisResult(response.data));
                    $result.fadeIn();
                } else {
                    $result.html('<div class="geo-error">分析失败: ' + (response.data.message || '未知错误') + '</div>');
                    $result.fadeIn();
                }
            },
            error: function() {
                $result.html('<div class="geo-error">网络错误，请稍后重试</div>');
                $result.fadeIn();
            },
            complete: function() {
                $loading.hide();
                $button.prop('disabled', false);
            }
        });
    }
    
    function displayAnalysisResult(data) {
        let html = '<div class="geo-elementor-analysis">';
        
        html += '<div class="geo-score-display">';
        html += '<div class="score-circle">';
        html += '<span class="score-value">' + (data.overallScore || 0) + '</span>';
        html += '</div>';
        html += '<div class="score-label">综合得分</div>';
        html += '</div>';
        
        if (data.scores && Object.keys(data.scores).length > 0) {
            html += '<div class="geo-dimension-scores">';
            html += '<h4>维度评分</h4>';
            html += '<div class="scores-grid">';
            for (const [dimension, score] of Object.entries(data.scores)) {
                html += '<div class="score-item">';
                html += '<span class="dimension-name">' + dimension + '</span>';
                html += '<div class="score-bar">';
                html += '<div class="score-fill" style="width: ' + score + '%"></div>';
                html += '</div>';
                html += '<span class="score-value">' + score + '</span>';
                html += '</div>';
            }
            html += '</div></div>';
        }
        
        if (data.suggestions && data.suggestions.length > 0) {
            html += '<div class="geo-suggestions">';
            html += '<h4>优化建议</h4>';
            html += '<ul class="suggestion-list">';
            data.suggestions.forEach((suggestion, index) => {
                html += '<li class="suggestion-item">';
                html += '<span class="suggestion-number">' + (index + 1) + '</span>';
                html += '<span class="suggestion-text">' + suggestion + '</span>';
                html += '</li>';
            });
            html += '</ul></div>';
        }
        
        html += '</div>';
        return html;
    }
    
    $document.on('click', '.geo-elementor-analyze-btn', function() {
        const $widget = $(this).closest('.geo-elementor-widget');
        const elementId = $(this).data('element-id');
        const contentData = $widget.data('content');
        
        if (contentData && contentData.content) {
            analyzeElementorContent(elementId, contentData.content);
        }
    });
    
    $(document).on('ready', function() {
        $('.geo-elementor-widget').each(function() {
            const $widget = $(this);
            const autoAnalyze = $widget.data('auto-analyze') === 'true';
            const contentData = $widget.data('content');
            const elementId = $widget.attr('id').replace('geo-elementor-', '');
            
            if (autoAnalyze && contentData && contentData.content) {
                setTimeout(() => {
                    analyzeElementorContent(elementId, contentData.content);
                }, 1000);
            }
        });
    });
});
