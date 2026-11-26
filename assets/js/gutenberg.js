import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, BlockControls } from '@wordpress/block-editor';
import { Button, Spinner, TextControl, PanelBody, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

registerBlockType('geo-analyzer/quick-analysis', {
    title: __('GEO 快速分析', 'geo-analyzer'),
    description: __('使用 GEO AI 快速分析内容质量', 'geo-analyzer'),
    icon: 'chart-line',
    category: 'text',
    attributes: {
        analyzed: {
            type: 'boolean',
            default: false
        },
        score: {
            type: 'number',
            default: 0
        },
        scores: {
            type: 'object',
            default: {}
        },
        suggestions: {
            type: 'array',
            default: []
        },
        autoAnalyze: {
            type: 'boolean',
            default: false
        }
    },
    edit: function Edit({ attributes, setAttributes, className }) {
        const { analyzed, score, scores, suggestions, autoAnalyze } = attributes;
        const [analyzing, setAnalyzing] = React.useState(false);
        const [error, setError] = React.useState(null);

        const analyzeContent = async () => {
            const content = wp.data.select('core/editor').getEditedPostContent();
            const title = wp.data.select('core/editor').getEditedPostAttribute('title');

            if (!content || content.trim() === '') {
                setError(__('内容不能为空', 'geo-analyzer'));
                return;
            }

            setAnalyzing(true);
            setError(null);

            try {
                const response = await fetch(geoAnalyzerAdmin.ajaxUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams({
                        action: 'geo_quick_analyze',
                        nonce: geoAnalyzerAdmin.nonce,
                        content: content,
                        title: title
                    })
                });

                const result = await response.json();

                if (result.success) {
                    setAttributes({
                        analyzed: true,
                        score: result.data.overallScore,
                        scores: result.data.scores,
                        suggestions: result.data.suggestions
                    });
                } else {
                    setError(result.data.message || __('分析失败', 'geo-analyzer'));
                }
            } catch (err) {
                setError(__('网络错误，请稍后重试', 'geo-analyzer'));
            } finally {
                setAnalyzing(false);
            }
        };

        const resetAnalysis = () => {
            setAttributes({
                analyzed: false,
                score: 0,
                scores: {},
                suggestions: []
            });
        };

        const getScoreClass = (score) => {
            if (score >= 80) return 'excellent';
            if (score >= 60) return 'good';
            if (score >= 40) return 'fair';
            return 'poor';
        };

        const getScoreColor = (score) => {
            if (score >= 80) return '#22c55e';
            if (score >= 60) return '#3b82f6';
            if (score >= 40) return '#f59e0b';
            return '#ef4444';
        };

        return React.createElement('div', { className: className + ' geo-gutenberg-block' },
            !analyzed && React.createElement('div', { className: 'geo-block-placeholder' },
                React.createElement('div', { className: 'geo-placeholder-content' },
                    React.createElement('div', { className: 'geo-icon' }, '📊'),
                    React.createElement('h3', null, __('GEO 内容分析', 'geo-analyzer')),
                    React.createElement('p', null, __('点击下方按钮开始分析当前内容', 'geo-analyzer')),
                    React.createElement(Button, {
                        isPrimary: true,
                        isLarge: true,
                        onClick: analyzeContent,
                        disabled: analyzing
                    }, analyzing ? React.createElement(Spinner) : __('开始分析', 'geo-analyzer'))
                ),
                React.createElement(InspectorControls, null,
                    React.createElement(PanelBody, { title: __('设置', 'geo-analyzer'), initialOpen: true },
                        React.createElement(ToggleControl, {
                            label: __('保存/发布时自动分析', 'geo-analyzer'),
                            checked: autoAnalyze,
                            onChange: (value) => setAttributes({ autoAnalyze: value })
                        })
                    )
                )
            ),

            analyzed && React.createElement('div', { className: 'geo-block-result' },
                React.createElement('div', { className: 'geo-result-header' },
                    React.createElement('div', { className: 'geo-score-circle' },
                        React.createElement('svg', { viewBox: '0 0 36 36', className: 'score-chart' },
                            React.createElement('circle', {
                                className: 'score-bg',
                                cx: 18,
                                cy: 18,
                                r: 15.9155,
                                fill: 'none',
                                stroke: '#e5e7eb',
                                strokeWidth: 3
                            }),
                            React.createElement('circle', {
                                className: 'score-fill',
                                cx: 18,
                                cy: 18,
                                r: 15.9155,
                                fill: 'none',
                                stroke: getScoreColor(score),
                                strokeWidth: 3,
                                strokeDasharray: `${score * 1.59155}, 100`,
                                transform: 'rotate(-90 18 18)'
                            })
                        ),
                        React.createElement('span', { className: 'score-value' }, score)
                    ),
                    React.createElement('div', { className: 'geo-result-title' },
                        React.createElement('h3', null, __('分析结果', 'geo-analyzer')),
                        React.createElement('span', {
                            className: `score-label ${getScoreClass(score)}`
                        },
                            score >= 80 ? __('优秀', 'geo-analyzer') :
                            score >= 60 ? __('良好', 'geo-analyzer') :
                            score >= 40 ? __('一般', 'geo-analyzer') :
                            __('较差', 'geo-analyzer')
                        )
                    )
                ),

                scores && Object.keys(scores).length > 0 && React.createElement('div', { className: 'geo-dimension-scores' },
                    React.createElement('h4', null, __('维度评分', 'geo-analyzer')),
                    React.createElement('div', { className: 'scores-grid' },
                        Object.entries(scores).map(([dimension, dimScore]) =>
                            React.createElement('div', { key: dimension, className: 'score-item' },
                                React.createElement('span', { className: 'dimension-name' }, dimension),
                                React.createElement('div', { className: 'score-bar' },
                                    React.createElement('div', {
                                        className: 'score-fill',
                                        style: { width: `${dimScore}%` }
                                    })
                                ),
                                React.createElement('span', { className: 'score-value' }, dimScore)
                            )
                        )
                    )
                ),

                suggestions && suggestions.length > 0 && React.createElement('div', { className: 'geo-suggestions' },
                    React.createElement('h4', null, __('优化建议', 'geo-analyzer')),
                    React.createElement('ul', { className: 'suggestion-list' },
                        suggestions.map((suggestion, index) =>
                            React.createElement('li', { key: index, className: 'suggestion-item' },
                                React.createElement('span', { className: 'suggestion-number' }, index + 1),
                                React.createElement('span', { className: 'suggestion-text' }, suggestion)
                            )
                        )
                    )
                ),

                React.createElement('div', { className: 'geo-result-actions' },
                    React.createElement(Button, {
                        isSecondary: true,
                        onClick: resetAnalysis
                    }, __('重新分析', 'geo-analyzer'))
                )
            ),

            error && React.createElement('div', { className: 'geo-error-message' },
                React.createElement('p', null, error)
            )
        );
    },

    save: function save() {
        return null;
    }
});
