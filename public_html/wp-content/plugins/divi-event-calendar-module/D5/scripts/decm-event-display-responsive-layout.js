/**
 * Responsive layout helpers for Events Feed (grid / list / cover).
 */
(function (window) {
    'use strict';

    var BREAKPOINT_QUERIES = {
        phone: '(max-width: 767px)',
        tablet: '(min-width: 768px) and (max-width: 1024px)',
        desktop: '(min-width: 1025px)'
    };

    function getScreenWidth() {
        if (window.visualViewport && window.visualViewport.width) {
            return window.visualViewport.width;
        }
        return window.innerWidth || document.documentElement.clientWidth || screen.width;
    }

    function getScreenBreakpoint() {
        if (typeof window.matchMedia === 'function') {
            if (window.matchMedia(BREAKPOINT_QUERIES.phone).matches) {
                return 'phone';
            }
            if (window.matchMedia(BREAKPOINT_QUERIES.tablet).matches) {
                return 'tablet';
            }
            return 'desktop';
        }

        var screenWidth = getScreenWidth();
        if (screenWidth <= 767) {
            return 'phone';
        }
        if (screenWidth <= 1024) {
            return 'tablet';
        }
        return 'desktop';
    }

    /**
     * Resolve a responsive setting with phone → tablet → desktop inheritance.
     */
    function getResponsiveParam(params, key, fallback) {
        params = params || {};
        var breakpoint = getScreenBreakpoint();
        var desktop = (params[key] !== undefined && params[key] !== null && params[key] !== '')
            ? params[key]
            : (fallback !== undefined ? fallback : '');
        var tablet = params[key + '_tablet'];
        var phone = params[key + '_phone'];
        var hasTablet = tablet !== '' && tablet !== undefined && tablet !== null;
        var hasPhone = phone !== '' && phone !== undefined && phone !== null;

        if (breakpoint === 'phone') {
            if (hasPhone) {
                return phone;
            }
            if (hasTablet) {
                return tablet;
            }
            return desktop;
        }
        if (breakpoint === 'tablet') {
            return hasTablet ? tablet : desktop;
        }
        return desktop;
    }

    function getResponsivePaginationType(params) {
        var type = getResponsiveParam(params, 'pagination_type', 'load_more');
        if (type === 'paged' || type === 'numeric_pagination' || type === 'load_more') {
            return type;
        }
        return 'load_more';
    }

    function getResponsiveShowPagination(params) {
        var value = String(getResponsiveParam(params, 'show_pagination', 'off')).toLowerCase();
        return (value === 'on' || value === 'true' || value === '1') ? 'on' : 'off';
    }

    function readLayoutParamsFromContainer($container) {
        var params = {};

        $container.find('input.hidden-data-field').each(function () {
            var $field = $(this);
            params[$field.attr('name')] = $field.val() || '';
        });

        params.layout_desktop = params.layout_desktop || $container.attr('data-layout-desktop') || params.layout || 'grid';
        params.layout_tablet = params.layout_tablet || $container.attr('data-layout-tablet') || '';
        params.layout_phone = params.layout_phone || $container.attr('data-layout-phone') || '';
        params.layout_type_desktop = params.layout_type_desktop || $container.attr('data-layout-type-desktop') || params.layout_type || '';
        params.layout_type_tablet = params.layout_type_tablet || $container.attr('data-layout-type-tablet') || '';
        params.layout_type_phone = params.layout_type_phone || $container.attr('data-layout-type-phone') || '';

        return params;
    }

    function onBreakpointChange(callback) {
        if (typeof window.matchMedia !== 'function' || typeof callback !== 'function') {
            return function () {};
        }

        var queries = [
            window.matchMedia(BREAKPOINT_QUERIES.phone),
            window.matchMedia(BREAKPOINT_QUERIES.tablet),
            window.matchMedia(BREAKPOINT_QUERIES.desktop)
        ];
        var handler = function () {
            callback(getScreenBreakpoint());
        };

        queries.forEach(function (query) {
            if (typeof query.addEventListener === 'function') {
                query.addEventListener('change', handler);
            } else if (typeof query.addListener === 'function') {
                query.addListener(handler);
            }
        });

        if (window.visualViewport && typeof window.visualViewport.addEventListener === 'function') {
            window.visualViewport.addEventListener('resize', handler);
        }

        return function () {
            queries.forEach(function (query) {
                if (typeof query.removeEventListener === 'function') {
                    query.removeEventListener('change', handler);
                } else if (typeof query.removeListener === 'function') {
                    query.removeListener(handler);
                }
            });
            if (window.visualViewport && typeof window.visualViewport.removeEventListener === 'function') {
                window.visualViewport.removeEventListener('resize', handler);
            }
        };
    }

    function normalizeLayout(layout) {
        return (layout || 'grid').toString().toLowerCase();
    }

    function getResponsiveLayout(params, breakpoint) {
        breakpoint = breakpoint || getScreenBreakpoint();
        var desktop = normalizeLayout(params.layout_desktop || params.layout || 'grid');
        var tablet = params.layout_tablet ? normalizeLayout(params.layout_tablet) : '';
        var phone = params.layout_phone ? normalizeLayout(params.layout_phone) : '';

        if (breakpoint === 'phone') {
            return phone || tablet || desktop;
        }
        if (breakpoint === 'tablet') {
            return tablet || desktop;
        }
        return desktop;
    }

    function getResponsiveLayoutType(params, breakpoint) {
        breakpoint = breakpoint || getScreenBreakpoint();
        var desktop = (params.layout_type_desktop || params.layout_type || 'off').toString();
        var tablet = (params.layout_type_tablet || '').toString();
        var phone = (params.layout_type_phone || '').toString();

        if (breakpoint === 'phone') {
            if (phone) {
                return phone;
            }
            if (tablet) {
                return tablet;
            }
            return desktop;
        }
        if (breakpoint === 'tablet') {
            return tablet || desktop;
        }
        return desktop;
    }

    function getLayoutFromContainer($container) {
        if ($container.hasClass('cover-container')) {
            return 'cover';
        }
        if ($container.hasClass('list-container')) {
            return 'list';
        }
        if ($container.hasClass('grid-container')) {
            return 'grid';
        }
        return normalizeLayout($container.attr('data-active-layout') || '');
    }

    function getGridColumnsClass(columns) {
        var value = parseInt(columns, 10);
        if (isNaN(value) || value < 1 || value > 4) {
            value = 3;
        }
        return 'decm-grid-cols-' + value;
    }

    function getListColumnsClass(columns) {
        var value = parseInt(columns, 10);
        if (isNaN(value) || value < 1 || value > 2) {
            value = 1;
        }
        return 'decm-list-cols-' + value;
    }

    function getResponsiveColumns(params, layout) {
        var layoutKey = normalizeLayout(layout);
        var breakpoint = getScreenBreakpoint();
        var desktop;
        var tablet;
        var phone;

        if (layoutKey === 'list') {
            desktop = params.list_columns_desktop || params.list_columns || '1';
            tablet = params.list_columns_tablet || desktop;
            phone = params.list_columns_phone || tablet;
        } else {
            desktop = params.columns_desktop || params.columns || '3';
            tablet = params.columns_tablet || desktop;
            phone = params.columns_phone || tablet;
        }

        if (breakpoint === 'phone') {
            return phone;
        }
        if (breakpoint === 'tablet') {
            return tablet;
        }
        return desktop;
    }

    function updateContainerLayoutClasses($container, layout, params) {
        var layoutKey = normalizeLayout(layout);
        var columns = getResponsiveColumns(params, layoutKey);

        $container.removeClass('grid-container cover-container list-container decm-grid-cols-1 decm-grid-cols-2 decm-grid-cols-3 decm-grid-cols-4 decm-list-cols-1 decm-list-cols-2');

        if (layoutKey === 'cover') {
            $container.addClass('grid-container cover-container');
        } else {
            $container.addClass(layoutKey + '-container');
            if (layoutKey === 'grid') {
                $container.addClass(getGridColumnsClass(columns));
            } else if (layoutKey === 'list') {
                $container.addClass(getListColumnsClass(columns));
            }
        }

        $container.attr('data-active-layout', layoutKey);
    }

    function applyResponsiveLayoutParams(params, breakpoint) {
        breakpoint = breakpoint || getScreenBreakpoint();
        params.layout = getResponsiveLayout(params, breakpoint);
        params.layout_type = getResponsiveLayoutType(params, breakpoint);
        if (params.layout === 'grid' || params.layout === 'cover') {
            params.layout_type = '';
        }
        return params;
    }

    function normalizePagedButtonAlign(align, defaultAlign) {
        var value = (align || '').toString().trim().toLowerCase();
        if (value === 'left' || value === 'center' || value === 'right') {
            return value;
        }
        return defaultAlign || 'left';
    }

    function getPagedPaginationLayoutMode(prevAlign, nextAlign, hasPrev, hasNext) {
        var prev = normalizePagedButtonAlign(prevAlign, 'left');
        var next = normalizePagedButtonAlign(nextAlign, 'right');

        if (hasPrev && hasNext) {
            if (prev === next) {
                return 'group-' + prev;
            }
            if (prev === 'left' && next === 'right') {
                return 'split-lr';
            }
            if (prev === 'right' && next === 'left') {
                return 'split-rl';
            }
            return 'split-mixed';
        }
        if (hasNext && !hasPrev) {
            return 'single-' + next;
        }
        if (hasPrev && !hasNext) {
            return 'single-' + prev;
        }
        return 'empty';
    }

    function setImportantStyle(el, prop, value) {
        if (!el || !el.style) {
            return;
        }
        el.style.setProperty(prop, value, 'important');
    }

    function applyPagedPaginationLinkStyle(linkEl, align) {
        var normalized = normalizePagedButtonAlign(align, 'left');
        var col = normalized === 'left' ? '1' : (normalized === 'center' ? '2' : '3');
        var self = normalized === 'left' ? 'start' : (normalized === 'center' ? 'center' : 'end');

        setImportantStyle(linkEl, 'grid-column', col);
        setImportantStyle(linkEl, 'grid-row', '1');
        setImportantStyle(linkEl, 'justify-self', self);
        setImportantStyle(linkEl, 'float', 'none');
        setImportantStyle(linkEl, 'clear', 'none');
        setImportantStyle(linkEl, 'margin-left', '0');
        setImportantStyle(linkEl, 'margin-right', '0');
    }

    function applyPagedPaginationContainerStyles(containerEl, mode) {
        setImportantStyle(containerEl, 'width', '100%');
        setImportantStyle(containerEl, 'gap', '1em');
        setImportantStyle(containerEl, 'align-items', 'center');
        setImportantStyle(containerEl, 'float', 'none');
        setImportantStyle(containerEl, 'clear', 'both');

        switch (mode) {
            case 'group-left':
                setImportantStyle(containerEl, 'display', 'flex');
                setImportantStyle(containerEl, 'flex-wrap', 'wrap');
                setImportantStyle(containerEl, 'justify-content', 'flex-start');
                break;
            case 'group-center':
                setImportantStyle(containerEl, 'display', 'flex');
                setImportantStyle(containerEl, 'flex-wrap', 'wrap');
                setImportantStyle(containerEl, 'justify-content', 'center');
                break;
            case 'group-right':
                setImportantStyle(containerEl, 'display', 'flex');
                setImportantStyle(containerEl, 'flex-wrap', 'wrap');
                setImportantStyle(containerEl, 'justify-content', 'flex-end');
                break;
            case 'split-lr':
                setImportantStyle(containerEl, 'display', 'flex');
                setImportantStyle(containerEl, 'flex-wrap', 'wrap');
                setImportantStyle(containerEl, 'justify-content', 'space-between');
                setImportantStyle(containerEl, 'flex-direction', 'row');
                break;
            case 'split-rl':
                setImportantStyle(containerEl, 'display', 'flex');
                setImportantStyle(containerEl, 'flex-wrap', 'wrap');
                setImportantStyle(containerEl, 'justify-content', 'space-between');
                setImportantStyle(containerEl, 'flex-direction', 'row-reverse');
                break;
            case 'split-mixed':
                setImportantStyle(containerEl, 'display', 'grid');
                setImportantStyle(containerEl, 'grid-template-columns', 'minmax(0,1fr) auto minmax(0,1fr)');
                break;
            case 'single-left':
                setImportantStyle(containerEl, 'display', 'flex');
                setImportantStyle(containerEl, 'justify-content', 'flex-start');
                break;
            case 'single-center':
                setImportantStyle(containerEl, 'display', 'flex');
                setImportantStyle(containerEl, 'justify-content', 'center');
                break;
            case 'single-right':
                setImportantStyle(containerEl, 'display', 'flex');
                setImportantStyle(containerEl, 'justify-content', 'flex-end');
                break;
            default:
                break;
        }
    }

    function readPagedAlignmentsFromHiddenFields($moduleRoot) {
        var $hidden = $moduleRoot.find('.hidden_feild');
        return {
            prev: $hidden.find('input[name="paged_prev_button_align"]').val() || 'left',
            next: $hidden.find('input[name="paged_next_button_align"]').val() || 'right'
        };
    }

    function applyPagedPaginationLayout(target) {
        var $container = target && target.jquery ? target : window.jQuery(target);
        if (!$container || !$container.length) {
            return;
        }

        $container = $container.closest('.dec-pagination.dec-prev-next').length
            ? $container.closest('.dec-pagination.dec-prev-next')
            : $container.filter('.dec-pagination.dec-prev-next');

        if (!$container.length) {
            return;
        }

        var containerEl = $container.get(0);
        var $prev = $container.find('a.prev');
        var $next = $container.find('a.next');
        var hasPrev = $prev.length > 0;
        var hasNext = $next.length > 0;
        var prevAlign = $container.attr('data-paged-prev-align') || '';
        var nextAlign = $container.attr('data-paged-next-align') || '';

        if (!prevAlign || !nextAlign) {
            var $moduleRoot = $container.closest('.events-main__container');
            if ($moduleRoot.length) {
                var hiddenAlign = readPagedAlignmentsFromHiddenFields($moduleRoot);
                prevAlign = prevAlign || hiddenAlign.prev;
                nextAlign = nextAlign || hiddenAlign.next;
            }
        }

        prevAlign = normalizePagedButtonAlign(prevAlign, 'left');
        nextAlign = normalizePagedButtonAlign(nextAlign, 'right');

        var mode = getPagedPaginationLayoutMode(prevAlign, nextAlign, hasPrev, hasNext);
        applyPagedPaginationContainerStyles(containerEl, mode);

        $prev.each(function () {
            setImportantStyle(this, 'float', 'none');
            setImportantStyle(this, 'clear', 'none');
            if (mode === 'split-mixed') {
                applyPagedPaginationLinkStyle(this, prevAlign);
            }
        });

        $next.each(function () {
            setImportantStyle(this, 'float', 'none');
            setImportantStyle(this, 'clear', 'none');
            if (mode === 'split-mixed') {
                applyPagedPaginationLinkStyle(this, nextAlign);
            }
        });
    }

    function applyAllPagedPaginationLayouts() {
        if (!window.jQuery) {
            return;
        }
        window.jQuery('.dec-pagination.dec-prev-next').each(function () {
            applyPagedPaginationLayout(window.jQuery(this));
        });
    }

    if (window.jQuery) {
        window.jQuery(function () {
            applyAllPagedPaginationLayouts();
        });
    } else {
        document.addEventListener('DOMContentLoaded', applyAllPagedPaginationLayouts);
    }

    window.decmEventDisplayResponsiveLayout = {
        getScreenBreakpoint: getScreenBreakpoint,
        getScreenWidth: getScreenWidth,
        getResponsiveLayout: getResponsiveLayout,
        getResponsiveLayoutType: getResponsiveLayoutType,
        getLayoutFromContainer: getLayoutFromContainer,
        updateContainerLayoutClasses: updateContainerLayoutClasses,
        applyResponsiveLayoutParams: applyResponsiveLayoutParams,
        getResponsiveColumns: getResponsiveColumns,
        getResponsiveParam: getResponsiveParam,
        getResponsivePaginationType: getResponsivePaginationType,
        getResponsiveShowPagination: getResponsiveShowPagination,
        readLayoutParamsFromContainer: readLayoutParamsFromContainer,
        onBreakpointChange: onBreakpointChange,
        applyPagedPaginationLayout: applyPagedPaginationLayout,
        applyAllPagedPaginationLayouts: applyAllPagedPaginationLayouts
    };
})(window);
