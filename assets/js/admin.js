jQuery(document).ready(function($) {
    const $document = $(document);
    
    function analyzePost(postId) {
        const $button = $('#geo-analyze-post');
        const $status = $('#geo-analyze-status');
        
        $button.prop('disabled', true);
        $status.show();
        
        $.ajax({
            url: geoAnalyzer.ajaxUrl,
            type: 'POST',
            data: {
                action: 'geo_quick_analyze',
                nonce: geoAnalyzer.nonce,
                post_id: postId
            },
            success: function(response) {
                if (response.success) {
                    $status.find('.status-text').text('分析完成');
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    $status.find('.status-text').text(response.data.message || geoAnalyzer.strings.analyzingFailed);
                    $button.prop('disabled', false);
                }
            },
            error: function() {
                $status.find('.status-text').text(geoAnalyzer.strings.analyzingFailed);
                $button.prop('disabled', false);
            },
            complete: function() {
                setTimeout(() => {
                    $status.hide();
                    $button.prop('disabled', false);
                }, 2000);
            }
        });
    }
    
    function testConnection() {
        const $button = $('#geo-test-connection');
        const $status = $('#geo-connection-status');
        const apiUrl = $('#api_url').val();
        const testNonce = $button.data('nonce');
        
        $button.prop('disabled', true);
        $status.html('<span class="spinner is-active"></span> 正在通过服务端验证 HTTPS/TLS 连接...');
        
        $.ajax({
            url: geoAnalyzer.ajaxUrl,
            type: 'POST',
            data: {
                action: 'geo_test_connection',
                nonce: testNonce,
                api_url: apiUrl
            },
            timeout: 15000,
            success: function(response) {
                if (response && response.success) {
                    $status.html('<span class="success">✅ ' + (response.data.message || '连接成功') + '</span>');
                } else {
                    const msg = (response && response.data && response.data.message) ? response.data.message : '连接失败';
                    $status.html('<span class="error">❌ ' + msg + '</span>');
                }
            },
            error: function() {
                $status.html('<span class="error">❌ 连接请求异常，请检查网络与 HTTPS 证书</span>');
            },
            complete: function() {
                $button.prop('disabled', false);
            }
        });
    }
    
    function clearCache() {
        if (!confirm('确定要清除所有插件缓存吗？')) {
            return;
        }
        
        $.ajax({
            url: geoAnalyzer.ajaxUrl,
            type: 'POST',
            data: {
                action: 'geo_clear_cache',
                nonce: geoAnalyzer.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('缓存已清除');
                } else {
                    alert('清除失败: ' + (response.data.message || '未知错误'));
                }
            }
        });
    }
    
    function resetQuota() {
        if (!confirm('确定要重置今日配额吗？此操作仅用于测试。')) {
            return;
        }
        
        $.ajax({
            url: geoAnalyzer.ajaxUrl,
            type: 'POST',
            data: {
                action: 'geo_reset_quota',
                nonce: geoAnalyzer.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('配额已重置');
                    location.reload();
                } else {
                    alert('重置失败: ' + (response.data.message || '未知错误'));
                }
            }
        });
    }
    
    function initSettingsTabs() {
        $('.nav-tab').on('click', function(e) {
            e.preventDefault();
            const $tab = $(this);
            const target = $tab.attr('href').substring(1);
            
            $('.nav-tab').removeClass('nav-tab-active');
            $tab.addClass('nav-tab-active');
            
            $('.geo-settings-section').removeClass('geo-section-active');
            $('#' + target).addClass('geo-section-active');
        });
    }
    
    function initHistoryFilters() {
        let filterTimeout;
        
        $('#geo-filter-status').on('change', function() {
            filterHistory();
        });
        
        $('#geo-search-analysis').on('input', function() {
            clearTimeout(filterTimeout);
            filterTimeout = setTimeout(filterHistory, 300);
        });
    }
    
    function filterHistory() {
        const status = $('#geo-filter-status').val();
        const search = $('#geo-search-analysis').val().toLowerCase();
        
        $('.wp-list-table tbody tr').each(function() {
            const $row = $(this);
            const rowStatus = $row.find('td:nth-child(4)').text().trim();
            const rowTitle = $row.find('td:nth-child(2)').text().toLowerCase();
            
            let show = true;
            
            if (status && rowStatus !== getStatusText(status)) {
                show = false;
            }
            
            if (search && !rowTitle.includes(search)) {
                show = false;
            }
            
            $row.toggle(show);
        });
    }
    
    function getStatusText(status) {
        const statusMap = {
            'completed': '已完成',
            'processing': '处理中',
            'failed': '失败'
        };
        return statusMap[status] || status;
    }
    
    function initFaq() {
        $('.faq-question').on('click', function() {
            const $question = $(this);
            const $answer = $question.next('.faq-answer');
            
            $answer.slideToggle(200);
            $question.toggleClass('active');
        });
    }
    
    function initAdminBarUpdate() {
        setInterval(function() {
            $.ajax({
                url: geoAnalyzer.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'geo_get_quota',
                    nonce: geoAnalyzer.nonce
                },
                success: function(response) {
                    if (response.success) {
                        const $text = $('.geo-admin-bar-text');
                        if (response.data.is_unlimited) {
                            $text.text('∞/∞');
                        } else {
                            $text.text(response.data.used + '/' + response.data.limit);
                        }
                    }
                }
            });
        }, 60000);
    }
    
    function checkPromotions() {
        $.ajax({
            url: geoAnalyzer.ajaxUrl,
            type: 'POST',
            data: {
                action: 'geo_check_promotion',
                nonce: geoAnalyzer.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    const promotion = response.data;
                    showPromotionBanner(promotion);
                }
            }
        });
    }
    
    function showPromotionBanner(promotion) {
        const banner = `
            <div class="geo-promotion-popup ${promotion.type}" style="display: none;">
                <div class="promotion-close">&times;</div>
                <div class="promotion-content">
                    <h3>${promotion.title}</h3>
                    <p>${promotion.message}</p>
                    <a href="${promotion.url}" class="button button-primary">立即升级</a>
                </div>
            </div>
            <div class="geo-promotion-overlay" style="display: none;"></div>
        `;
        
        $('body').append(banner);
        
        setTimeout(function() {
            $('.geo-promotion-popup, .geo-promotion-overlay').fadeIn(300);
        }, 5000);
        
        $('.promotion-close, .geo-promotion-overlay').on('click', function() {
            $('.geo-promotion-popup, .geo-promotion-overlay').fadeOut(300, function() {
                $(this).remove();
            });
        });
    }
    
    $document.on('click', '#geo-analyze-post', function() {
        const postId = $(this).data('post-id');
        analyzePost(postId);
    });
    
    $document.on('click', '#geo-test-connection', function(e) {
        e.preventDefault();
        testConnection();
    });
    
    $document.on('click', '#geo-clear-cache', function() {
        clearCache();
    });
    
    $document.on('click', '#geo-reset-quota', function() {
        resetQuota();
    });
    
    if ($('.geo-settings-page').length) {
        initSettingsTabs();
    }
    
    if ($('.geo-history').length) {
        initHistoryFilters();
    }
    
    if ($('.geo-faq').length) {
        initFaq();
    }
    
    if ($('#wpadminbar .geo-admin-bar-node').length) {
        initAdminBarUpdate();
    }
});
