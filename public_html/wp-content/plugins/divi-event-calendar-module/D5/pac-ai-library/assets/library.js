/**
 * PAC AI Library: the shared Pee-Aye Creative Rules and Commands window for the
 * Divi 5 Visual Builder.
 *
 * Divi ships its own React, wp-data and wp-hooks under window.vendor. Using core's
 * window.wp copies would load a second React and break hooks.
 */
(() => {
    'use strict';

    if (window.__pacAiLibraryInit) {
        return;
    }
    window.__pacAiLibraryInit = true;

    const vendor = window.vendor || {};
    if (!vendor.React || !vendor.wp?.hooks || !vendor.wp?.data || !window.divi?.modal || !window.divi?.errorBoundary) {
        return;
    }

    const {createElement: h, useState, useEffect, useMemo, useCallback} = vendor.React;
    const {addFilter} = vendor.wp.hooks;
    const {select, dispatch} = vendor.wp.data;
    const {WrapperContainer, Header, BodyContainer, PanelContainer} = window.divi.modal;
    const {ErrorBoundary} = window.divi.errorBoundary;

    const config = window.PacAiLibraryData || {};
    const t = (key) => (config.strings && config.strings[key]) || key;
    const TOP_WIN = window.parent !== window ? window.parent : window;
    const MODAL_NAME = 'pac-ai-library/library';

    const buildUrl = (path, params) => {
        const base = `${config.restUrl}${path}`;
        const query = new URLSearchParams(params || {}).toString();
        if ('' === query) {
            return base;
        }
        return base + (base.includes('?') ? '&' : '?') + query;
    };

    const request = async (path, method, body, params) => {
        const response = await fetch(buildUrl(path, params), {
            method,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': config.nonce,
            },
            ...(body ? {body: JSON.stringify(body)} : {}),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok && !('success' in data)) {
            throw new Error(data.message || t('requestFailed'));
        }
        return data;
    };

    /**
     * Opens the AI Agent and fills its message box, leaving the user to press Send.
     *
     * The agent store's queued-message route does not work (the composer keys its queue
     * on a chat id it never writes back), so the React-controlled textarea is filled
     * through its native setter plus an input event. The composer lives in the top
     * window while this script runs in the app window.
     */
    const sendToAgent = (text, onFail) => {
        if (!select('divi/modal-library')) {
            return t('builderLoading');
        }
        dispatch('divi/modal-library').open({name: 'divi/ai-agent'});
        // When the agent is docked in the same sidebar row as this window, it is
        // already "open" behind our tab, so bring its tab to the front as well.
        const appUi = select('divi/app-ui');
        if (appUi?.isSidebarModal?.('divi/ai-agent')) {
            const sidebarRowId = appUi.getSidebarModalInfo?.('divi/ai-agent')?.sidebarRowId;
            if ('string' === typeof sidebarRowId && '' !== sidebarRowId) {
                dispatch('divi/app-ui').setSidebarRowActiveModal?.({sidebarRowId, activeModal: 'divi/ai-agent'});
            }
        }
        let attempt = 0;
        const fill = () => {
            const input = TOP_WIN.document.querySelector('textarea.et-vb-ai-agent-composer__input');
            if (!input) {
                attempt += 1;
                if (attempt < 40) {
                    TOP_WIN.setTimeout(fill, 150);
                } else {
                    onFail();
                }
                return;
            }
            const setValue = Object.getOwnPropertyDescriptor(TOP_WIN.HTMLTextAreaElement.prototype, 'value').set;
            setValue.call(input, text);
            input.dispatchEvent(new TOP_WIN.Event('input', {bubbles: true}));
            input.focus();
        };
        fill();
        return '';
    };

    const EMPTY = {resources: [], status: {}, plugins: {}, agentAvailable: true, agentHidden: false, stale: false, canRefresh: false, canSetAlwaysUse: false};

    const Library = () => {
        const [loading, setLoading] = useState(true);
        const [busyId, setBusyId] = useState(0);
        const [notice, setNotice] = useState(null);
        const [search, setSearch] = useState('');
        const [typeFilter, setTypeFilter] = useState('all');
        const [data, setData] = useState(EMPTY);
        const [source, setSource] = useState('library');
        const [own, setOwn] = useState(null);

        const load = useCallback((refresh) => {
            setLoading(true);
            request('/library', 'GET', null, refresh ? {refresh: 1} : null)
                .then((result) => {
                    setData({...EMPTY, ...result});
                    setLoading(false);
                })
                .catch(() => {
                    setNotice({type: 'error', text: t('loadFailed')});
                    setLoading(false);
                });
        }, []);

        useEffect(() => {
            load(false);
        }, [load]);

        // The user's own Rules and Commands, fetched the first time they open that view.
        useEffect(() => {
            if ('mine' !== source || null !== own) {
                return;
            }
            request('/mine', 'GET')
                .then((result) => setOwn(result.resources || []))
                .catch(() => {
                    setOwn([]);
                    setNotice({type: 'error', text: t('loadFailed')});
                });
        }, [source, own]);

        const pluginLabel = useCallback((resource) => {
            if (!resource.plugins || 0 === resource.plugins.length) {
                return t('general');
            }
            return resource.plugins.map((slug) => data.plugins[slug] || slug).join(', ');
        }, [data.plugins]);

        const listed = 'mine' === source ? (own || []) : data.resources;

        const visible = useMemo(() => {
            const term = search.trim().toLowerCase();
            return listed.filter((resource) => {
                if ('all' !== typeFilter && resource.type !== typeFilter) {
                    return false;
                }
                if ('' === term) {
                    return true;
                }
                return [resource.title, resource.excerpt, resource.body, resource.whenToUse, pluginLabel(resource), (resource.categories || []).join(' ')]
                    .some((field) => String(field || '').toLowerCase().includes(term));
            });
        }, [listed, search, typeFilter, pluginLabel]);

        const act = (action, resource) => {
            setBusyId(resource.id);
            setNotice(null);
            request(`/${action}`, 'POST', {id: resource.id})
                .then((result) => {
                    if (result.status) {
                        setData((current) => ({...current, status: result.status}));
                    }
                    setNotice({type: result.success ? 'success' : 'error', text: result.message || t('requestFailed')});
                })
                .catch((error) => setNotice({type: 'error', text: error.message || t('requestFailed')}))
                .finally(() => setBusyId(0));
        };

        const send = (resource) => {
            const problem = sendToAgent(resource.body, () => setNotice({type: 'error', text: t('agentMissing')}));
            setNotice(problem ? {type: 'error', text: problem} : {type: 'success', text: t('sent')});
        };

        const renderItem = (resource) => {
            const isOwn = 'mine' === source;
            const status = isOwn ? {} : (data.status[resource.id] || {});
            const busy = busyId === resource.id;
            const label = busy ? t('working') : null;
            const flag = status.updateAvailable
                ? h('span', {className: 'badge is-update'}, t('updateAvailable'))
                : (status.installed ? h('span', {className: 'badge is-installed'}, t('installed')) : null);
            const meta = (isOwn ? t('yours') : pluginLabel(resource)) + (resource.alwaysUse ? ` · ${t('alwaysOn')}` : '');

            return h('li', {key: resource.id, className: 'item'},
                h('div', {className: 'item-head'},
                    h('span', {className: `badge is-${resource.type}`}, t(resource.type)),
                    h('h4', {className: 'title'}, resource.title),
                    flag
                ),
                h('p', {className: 'meta'}, meta),
                resource.excerpt ? h('p', {className: 'excerpt'}, resource.excerpt) : null,
                h('p', {className: 'body'}, resource.body),
                h('div', {className: 'actions'},
                    isOwn || status.installed ? null : h('button', {
                        type: 'button',
                        className: 'action',
                        disabled: busy || !data.agentAvailable,
                        onClick: () => act('install', resource),
                    }, label || t('install')),
                    !isOwn && status.updateAvailable ? h('button', {
                        type: 'button',
                        className: 'action',
                        disabled: busy,
                        onClick: () => act('update', resource),
                    }, label || t('update')) : null,
                    !isOwn && status.installed ? h('button', {
                        type: 'button',
                        className: 'action is-uninstall',
                        disabled: busy,
                        onClick: () => act('remove', resource),
                    }, label || t('remove')) : null,
                    'command' === resource.type && !data.agentHidden ? h('button', {
                        type: 'button',
                        className: 'action is-run',
                        onClick: () => send(resource),
                    }, t('sendToAgent')) : null
                )
            );
        };

        const hasResources = listed.length > 0;
        const waiting = loading || ('mine' === source && null === own);

        return h('div', {className: 'pac-ai-library'},
            h('div', {className: 'tabs', role: 'tablist'},
                ['library', 'mine'].map((value) => h('button', {
                    key: `source-${value}`,
                    type: 'button',
                    role: 'tab',
                    className: source === value ? 'tab is-active' : 'tab',
                    'aria-selected': source === value,
                    onClick: () => setSource(value),
                }, t('library' === value ? 'tabLibrary' : 'tabMine')))
            ),
            h('div', {className: 'toolbar'},
                h('div', {className: 'filters'},
                    ['all', 'rule', 'command'].map((value) => h('button', {
                        key: value,
                        type: 'button',
                        className: typeFilter === value ? 'filter is-active' : 'filter',
                        'aria-pressed': typeFilter === value,
                        onClick: () => setTypeFilter(value),
                    }, t('all' === value ? 'all' : `${value}s`))),
                    'library' === source && data.canRefresh ? h('button', {
                        type: 'button',
                        className: 'filter is-refresh',
                        disabled: loading,
                        onClick: () => load(true),
                    }, t('refresh')) : null
                ),
                h('input', {
                    type: 'search',
                    className: 'search',
                    placeholder: t('search'),
                    'aria-label': t('search'),
                    value: search,
                    onChange: (event) => setSearch(event.target.value),
                })
            ),
            !loading && !data.agentAvailable ? h('p', {className: 'notice is-warning'}, t('noAgent')) : null,
            !loading && 'library' === source && data.stale ? h('p', {className: 'notice is-warning'}, t('stale')) : null,
            notice && notice.text ? h('p', {className: `notice is-${notice.type}`, role: 'status'}, notice.text) : null,
            waiting ? h('p', {className: 'empty'}, t('loading')) : null,
            !waiting && !hasResources ? h('p', {className: 'empty'}, t('mine' === source ? 'mineNone' : 'none')) : null,
            !waiting && hasResources && 0 === visible.length ? h('p', {className: 'empty'}, t('noMatch')) : null,
            waiting ? null : h('ul', {className: 'list'}, visible.map(renderItem))
        );
    };

    addFilter('divi.iconLibrary.icon.map', 'pac-ai-library/icon', (icons) => Object.assign({}, icons, {
        'pac-ai-library': {
            name: 'pac-ai-library',
            viewBox: '0 0 16 16',
            component: () => h('svg', {viewBox: '0 0 16 16', xmlns: 'http://www.w3.org/2000/svg'},
                h('path', {d: 'M2 3.5a.5.5 0 0 1 .5-.5H6c.8 0 1.5.4 2 1 .5-.6 1.2-1 2-1h3.5a.5.5 0 0 1 .5.5v8a.5.5 0 0 1-.5.5H10a1 1 0 0 0-1 1H7a1 1 0 0 0-1-1H2.5a.5.5 0 0 1-.5-.5v-8Zm1 .5v7h3c.36 0 .7.08 1 .22V5a1 1 0 0 0-1-1H3Zm10 0h-3a1 1 0 0 0-1 1v6.22c.3-.14.64-.22 1-.22h3V4Z'})
            ),
        },
    }));

    addFilter('divi.modalLibrary.modalMapping', 'pac-ai-library/modal', (modals) => {
        modals.PacAiLibrary = {
            name: MODAL_NAME,
            label: t('title'),
            type: 'multiInstanceModal',
            // Matches Divi's own AI Agent panel default size; the panel is resizable from here.
            dimension: {width: 750, height: 600},
            component: () => h(ErrorBoundary, {key: MODAL_NAME, componentName: MODAL_NAME},
                // Same props as Divi's own panels. `centered` is deliberately not passed:
                // Divi uses it for fixed alert boxes, and it pins the window in place.
                h(WrapperContainer, {
                    modalName: MODAL_NAME,
                    draggable: true,
                    resizable: true,
                    expandable: true,
                    snappable: true,
                    dimension: {width: 750, height: 600},
                },
                    h(Header, {name: t('title')}),
                    h(BodyContainer, null,
                        h(PanelContainer, {id: 'pac-ai-library-panel', opened: true},
                            h(Library, null)
                        )
                    )
                )
            ),
        };
        return modals;
    });

    // registerBuilderBarButton exists once divi-app-ui loads, but it writes into the
    // divi/app-ui store, which registers later. Retry until both are ready.
    (function registerButton(attempt) {
        const register = window.divi?.appUi?.registerBuilderBarButton;
        if ('function' === typeof register && select('divi/app-ui')) {
            register({
                iconSvg: {name: 'pac-ai-library'},
                label: t('title'),
                order: 30,
                name: MODAL_NAME,
                onClick() {
                    const isActive = !!select('divi/modal-library').getModal?.(MODAL_NAME)?.isActive;
                    if (isActive) {
                        dispatch('divi/modal-library').close({name: MODAL_NAME});
                        return;
                    }
                    dispatch('divi/modal-library').open({name: MODAL_NAME});
                },
            });
            return;
        }
        if (attempt < 60) {
            window.setTimeout(() => registerButton(attempt + 1), 100);
        }
    })(0);
})();
