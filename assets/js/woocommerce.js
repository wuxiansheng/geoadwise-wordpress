jQuery(document).ready(function($) {
    const $document = $(document);
    
    function analyzeProduct(productId) {
        const $button = $('#geo-analyze-product, #geo-woo-analyze');
        const $status = $('#geo-analyze-product-status, .geo-product-analysis-status');
        
        $button.prop('disabled', true);
        $status.show();
        
        $.ajax({
            url: geoWooCommerce.ajaxUrl,
            type: 'POST',
            data: {
                action: 'geo_analyze_product',
                nonce: geoWooCommerce.nonce,
                product_id: productId
            },
            success: function(response) {
                if (response.success) {
                    $status.find('.status-text').text(geoWooCommerce.strings.analyzing);
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    $status.find('.status-text').text(response.data.message || geoWooCommerce.strings.analyzingFailed);
                    $button.prop('disabled', false);
                }
            },
            error: function() {
                $status.find('.status-text').text(geoWooCommerce.strings.analyzingFailed);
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
    
    function exportProductReport(productId) {
        $.ajax({
            url: geoWooCommerce.ajaxUrl,
            type: 'POST',
            data: {
                action: 'geo_export_product',
                nonce: geoWooCommerce.nonce,
                product_id: productId
            },
            success: function(response) {
                if (response.success) {
                    const blob = new Blob([response.data], { type: 'text/csv' });
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = 'product-analysis-' + productId + '.csv';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                } else {
                    alert(geoWooCommerce.strings.exportFailed + ': ' + (response.data.message || '未知错误'));
                }
            },
            error: function() {
                alert(geoWooCommerce.strings.exportFailed);
            }
        });
    }
    
    $document.on('click', '#geo-analyze-product', function() {
        const productId = $(this).data('product-id');
        analyzeProduct(productId);
    });
    
    $document.on('click', '#geo-reanalyze-product', function() {
        const productId = $(this).data('product-id');
        analyzeProduct(productId);
    });
    
    $document.on('click', '#geo-woo-analyze', function() {
        const productId = $(this).data('product-id');
        analyzeProduct(productId);
    });
    
    $document.on('click', '#geo-woo-reanalyze', function() {
        const productId = $(this).data('product-id');
        analyzeProduct(productId);
    });
    
    $document.on('click', '#geo-woo-export', function() {
        const productId = $(this).data('product-id');
        exportProductReport(productId);
    });
});
