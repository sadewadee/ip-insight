/**
 * IP Insight Gutenberg Blocks
 * 
 * @package IPInsight
 */

(function() {
    'use strict';
    
    const { registerBlockType } = wp.blocks;
    const { createElement: el, Fragment } = wp.element;
    const { InspectorControls } = wp.blockEditor;
    const { PanelBody, TextControl, SelectControl, ToggleControl, RangeControl } = wp.components;
    const { __ } = wp.i18n;
    
    /**
     * IP Lookup Block
     */
    registerBlockType('ipinsight/ip-lookup', {
        title: __('IP Lookup', 'ip-insight'),
        description: __('Display IP geolocation information', 'ip-insight'),
        icon: 'location-alt',
        category: 'widgets',
        keywords: [__('ip'), __('geolocation'), __('lookup')],
        
        attributes: {
            ip: {
                type: 'string',
                default: ''
            },
            showFields: {
                type: 'string',
                default: 'all'
            },
            format: {
                type: 'string',
                default: 'table'
            },
            autoDetect: {
                type: 'boolean',
                default: true
            }
        },
        
        edit: function(props) {
            const { attributes, setAttributes } = props;
            const { ip, showFields, format, autoDetect } = attributes;
            
            return el(Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, {
                        title: __('IP Lookup Settings', 'ip-insight'),
                        initialOpen: true
                    },
                        el(TextControl, {
                            label: __('IP Address', 'ip-insight'),
                            value: ip,
                            onChange: function(value) {
                                setAttributes({ ip: value });
                            },
                            placeholder: __('Leave empty to auto-detect', 'ip-insight')
                        }),
                        
                        el(ToggleControl, {
                            label: __('Auto-detect visitor IP', 'ip-insight'),
                            checked: autoDetect,
                            onChange: function(value) {
                                setAttributes({ autoDetect: value });
                            }
                        }),
                        
                        el(SelectControl, {
                            label: __('Display Fields', 'ip-insight'),
                            value: showFields,
                            options: [
                                { label: __('All Fields', 'ip-insight'), value: 'all' },
                                { label: __('Country Only', 'ip-insight'), value: 'country' },
                                { label: __('City Information', 'ip-insight'), value: 'city' },
                                { label: __('ISP Information', 'ip-insight'), value: 'isp' }
                            ],
                            onChange: function(value) {
                                setAttributes({ showFields: value });
                            }
                        }),
                        
                        el(SelectControl, {
                            label: __('Display Format', 'ip-insight'),
                            value: format,
                            options: [
                                { label: __('Table', 'ip-insight'), value: 'table' },
                                { label: __('List', 'ip-insight'), value: 'list' },
                                { label: __('JSON', 'ip-insight'), value: 'json' }
                            ],
                            onChange: function(value) {
                                setAttributes({ format: value });
                            }
                        })
                    )
                ),
                
                el('div', {
                    className: 'ip-insight-block-preview'
                },
                    el('div', {
                        className: 'ip-insight-block-icon'
                    },
                        el('span', {
                            className: 'dashicons dashicons-location-alt'
                        })
                    ),
                    el('h4', {}, __('IP Lookup Block', 'ip-insight')),
                    el('p', {}, 
                        ip ? 
                            __('Showing information for: ', 'ip-insight') + ip :
                            autoDetect ? 
                                __('Will auto-detect visitor IP address', 'ip-insight') :
                                __('No IP address specified', 'ip-insight')
                    ),
                    el('p', {},
                        el('strong', {}, __('Fields: ', 'ip-insight')),
                        showFields === 'all' ? __('All', 'ip-insight') :
                        showFields === 'country' ? __('Country', 'ip-insight') :
                        showFields === 'city' ? __('City', 'ip-insight') :
                        __('ISP', 'ip-insight'),
                        ' | ',
                        el('strong', {}, __('Format: ', 'ip-insight')),
                        format.charAt(0).toUpperCase() + format.slice(1)
                    )
                )
            );
        },
        
        save: function() {
            return null; // Server-side rendering
        }
    });
    
    /**
     * IP Statistics Block
     */
    registerBlockType('ipinsight/ip-stats', {
        title: __('IP Statistics', 'ip-insight'),
        description: __('Display IP lookup statistics', 'ip-insight'),
        icon: 'chart-bar',
        category: 'widgets',
        keywords: [__('ip'), __('statistics'), __('analytics')],
        
        attributes: {
            period: {
                type: 'number',
                default: 30
            },
            showType: {
                type: 'string',
                default: 'summary'
            }
        },
        
        edit: function(props) {
            const { attributes, setAttributes } = props;
            const { period, showType } = attributes;
            
            return el(Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, {
                        title: __('Statistics Settings', 'ip-insight'),
                        initialOpen: true
                    },
                        el(RangeControl, {
                            label: __('Time Period (days)', 'ip-insight'),
                            value: period,
                            onChange: function(value) {
                                setAttributes({ period: value });
                            },
                            min: 1,
                            max: 365,
                            step: 1
                        }),
                        
                        el(SelectControl, {
                            label: __('Display Type', 'ip-insight'),
                            value: showType,
                            options: [
                                { label: __('Summary', 'ip-insight'), value: 'summary' },
                                { label: __('Detailed', 'ip-insight'), value: 'detailed' },
                                { label: __('Chart', 'ip-insight'), value: 'chart' }
                            ],
                            onChange: function(value) {
                                setAttributes({ showType: value });
                            }
                        })
                    )
                ),
                
                el('div', {
                    className: 'ip-insight-block-preview'
                },
                    el('div', {
                        className: 'ip-insight-block-icon'
                    },
                        el('span', {
                            className: 'dashicons dashicons-chart-bar'
                        })
                    ),
                    el('h4', {}, __('IP Statistics Block', 'ip-insight')),
                    el('p', {}, 
                        __('Showing statistics for the last ', 'ip-insight') + period + __(' days', 'ip-insight')
                    ),
                    el('p', {},
                        el('strong', {}, __('Display: ', 'ip-insight')),
                        showType.charAt(0).toUpperCase() + showType.slice(1)
                    )
                )
            );
        },
        
        save: function() {
            return null; // Server-side rendering
        }
    });
    
    /**
     * IP Lookup Form Block
     */
    registerBlockType('ipinsight/ip-form', {
        title: __('IP Lookup Form', 'ip-insight'),
        description: __('Interactive IP lookup form', 'ip-insight'),
        icon: 'search',
        category: 'widgets',
        keywords: [__('ip'), __('form'), __('lookup'), __('search')],
        
        attributes: {
            buttonText: {
                type: 'string',
                default: 'Lookup IP'
            },
            placeholder: {
                type: 'string',
                default: 'Enter IP address...'
            },
            showVisitorIP: {
                type: 'boolean',
                default: true
            }
        },
        
        edit: function(props) {
            const { attributes, setAttributes } = props;
            const { buttonText, placeholder, showVisitorIP } = attributes;
            
            return el(Fragment, {},
                el(InspectorControls, {},
                    el(PanelBody, {
                        title: __('Form Settings', 'ip-insight'),
                        initialOpen: true
                    },
                        el(TextControl, {
                            label: __('Button Text', 'ip-insight'),
                            value: buttonText,
                            onChange: function(value) {
                                setAttributes({ buttonText: value });
                            }
                        }),
                        
                        el(TextControl, {
                            label: __('Placeholder Text', 'ip-insight'),
                            value: placeholder,
                            onChange: function(value) {
                                setAttributes({ placeholder: value });
                            }
                        }),
                        
                        el(ToggleControl, {
                            label: __('Pre-fill with visitor IP', 'ip-insight'),
                            checked: showVisitorIP,
                            onChange: function(value) {
                                setAttributes({ showVisitorIP: value });
                            }
                        })
                    )
                ),
                
                el('div', {
                    className: 'ip-insight-block-preview'
                },
                    el('div', {
                        className: 'ip-insight-block-icon'
                    },
                        el('span', {
                            className: 'dashicons dashicons-search'
                        })
                    ),
                    el('h4', {}, __('IP Lookup Form Block', 'ip-insight')),
                    el('div', {
                        className: 'form-preview'
                    },
                        el('input', {
                            type: 'text',
                            placeholder: placeholder,
                            disabled: true,
                            style: {
                                width: '70%',
                                padding: '8px 12px',
                                marginRight: '10px',
                                border: '1px solid #ddd',
                                borderRadius: '4px'
                            }
                        }),
                        el('button', {
                            disabled: true,
                            style: {
                                padding: '8px 16px',
                                background: '#0073aa',
                                color: 'white',
                                border: 'none',
                                borderRadius: '4px',
                                cursor: 'not-allowed'
                            }
                        }, buttonText)
                    ),
                    el('p', {
                        style: { fontSize: '12px', color: '#666', marginTop: '10px' }
                    },
                        showVisitorIP ? 
                            __('Form will be pre-filled with visitor IP', 'ip-insight') :
                            __('Form will be empty by default', 'ip-insight')
                    )
                )
            );
        },
        
        save: function() {
            return null; // Server-side rendering
        }
    });
    
})();

/**
 * Block Editor Styles
 */
if (typeof wp !== 'undefined' && wp.domReady) {
    wp.domReady(function() {
        // Add custom styles for block previews
        const style = document.createElement('style');
        style.textContent = `
            .ip-insight-block-preview {
                border: 2px dashed #ddd;
                padding: 20px;
                text-align: center;
                background: #f9f9f9;
                border-radius: 8px;
                margin: 10px 0;
            }
            
            .ip-insight-block-icon {
                margin-bottom: 10px;
            }
            
            .ip-insight-block-icon .dashicons {
                font-size: 32px;
                color: #0073aa;
            }
            
            .ip-insight-block-preview h4 {
                margin: 10px 0;
                color: #333;
            }
            
            .ip-insight-block-preview p {
                margin: 5px 0;
                color: #666;
                font-size: 14px;
            }
            
            .form-preview {
                margin: 15px 0;
                text-align: left;
            }
            
            @media (max-width: 600px) {
                .form-preview input {
                    width: 100% !important;
                    margin-bottom: 10px !important;
                    margin-right: 0 !important;
                }
                
                .form-preview button {
                    width: 100% !important;
                }
            }
        `;
        document.head.appendChild(style);
    });
}