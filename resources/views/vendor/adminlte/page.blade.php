@extends('adminlte::master')

@inject('layoutHelper', 'JeroenNoten\LaravelAdminLte\Helpers\LayoutHelper')
@inject('preloaderHelper', 'JeroenNoten\LaravelAdminLte\Helpers\PreloaderHelper')

@section('adminlte_css')
    <style>
        .content-wrapper {
            transition: opacity 0.15s ease;
        }
        .content-wrapper.spa-loading {
            opacity: 0.65;
            pointer-events: none;
        }
        #spa-progress-bar {
            position: fixed;
            top: 0;
            left: 0;
            width: 0;
            height: 3px;
            background: #007bff;
            z-index: 9999;
            opacity: 0;
            pointer-events: none;
            transition: width 0.25s ease, opacity 0.2s ease;
        }
    </style>
    <!--SPA_PAGE_CSS_START-->
    @stack('css')
    @yield('css')
    <!--SPA_PAGE_CSS_END-->
@stop

@section('classes_body', $layoutHelper->makeBodyClasses())

@section('body_data', $layoutHelper->makeBodyData())

@section('body')
    <div id="spa-progress-bar"></div>
    <div class="wrapper">

        {{-- Preloader Animation (fullscreen mode) --}}
        @if($preloaderHelper->isPreloaderEnabled())
            @include('adminlte::partials.common.preloader')
        @endif

        {{-- Top Navbar --}}
        @if($layoutHelper->isLayoutTopnavEnabled())
            @include('adminlte::partials.navbar.navbar-layout-topnav')
        @else
            @include('adminlte::partials.navbar.navbar')
        @endif

        {{-- Left Main Sidebar --}}
        @if(!$layoutHelper->isLayoutTopnavEnabled())
            @include('adminlte::partials.sidebar.left-sidebar')
        @endif

        {{-- Content Wrapper --}}
        @empty($iFrameEnabled)
            @include('adminlte::partials.cwrapper.cwrapper-default')
        @else
            @include('adminlte::partials.cwrapper.cwrapper-iframe')
        @endempty

        {{-- Footer --}}
        @hasSection('footer')
            @include('adminlte::partials.footer.footer')
        @endif

        {{-- Right Control Sidebar --}}
        @if($layoutHelper->isRightSidebarEnabled())
            @include('adminlte::partials.sidebar.right-sidebar')
        @endif

    </div>
@stop

@section('adminlte_js')
    <!--SPA_PAGE_JS_START-->
    @stack('js')
    @yield('js')
    <!--SPA_PAGE_JS_END-->

    @empty($iFrameEnabled)
    <script>
        (function () {
            if (window.__spaRouterInitialized) return;
            window.__spaRouterInitialized = true;

            const START_CSS = 'SPA_PAGE_CSS_START';
            const END_CSS = 'SPA_PAGE_CSS_END';
            const START_JS = 'SPA_PAGE_JS_START';
            const END_JS = 'SPA_PAGE_JS_END';

            let currentController = null;
            const progressBar = document.getElementById('spa-progress-bar');

            function showProgress() {
                if (progressBar) {
                    progressBar.style.opacity = '1';
                    progressBar.style.width = '65%';
                }
                const wrapper = document.querySelector('.content-wrapper');
                if (wrapper) wrapper.classList.add('spa-loading');
            }

            function hideProgress() {
                if (progressBar) {
                    progressBar.style.width = '100%';
                    setTimeout(function () {
                        progressBar.style.opacity = '0';
                        progressBar.style.width = '0';
                    }, 180);
                }
                const wrapper = document.querySelector('.content-wrapper');
                if (wrapper) wrapper.classList.remove('spa-loading');
            }

            function getNodesBetweenMarkers(parent, startMarker, endMarker) {
                const nodes = [];
                if (!parent) return nodes;
                let collecting = false;
                for (const node of parent.childNodes) {
                    if (node.nodeType === Node.COMMENT_NODE) {
                        const text = node.nodeValue.trim();
                        if (text === startMarker) {
                            collecting = true;
                            continue;
                        }
                        if (text === endMarker) {
                            break;
                        }
                    }
                    if (collecting) {
                        nodes.push(node);
                    }
                }
                return nodes;
            }

            function syncPageStyles(doc) {
                document.querySelectorAll('[data-spa-page-style="1"]').forEach(function (el) {
                    el.remove();
                });

                const styleNodes = getNodesBetweenMarkers(doc.head, START_CSS, END_CSS);
                styleNodes.forEach(function (node) {
                    if (node.nodeType !== Node.ELEMENT_NODE) return;
                    const clone = document.importNode(node, true);
                    clone.setAttribute('data-spa-page-style', '1');
                    document.head.appendChild(clone);
                });
            }

            function syncSidebarActive(doc) {
                const newActiveHrefs = new Set(
                    Array.from(doc.querySelectorAll('.main-sidebar a.nav-link.active'))
                        .map(function (el) { return el.getAttribute('href'); })
                        .filter(function (href) { return href && href !== '#'; })
                );

                document.querySelectorAll('.main-sidebar a.nav-link').forEach(function (el) {
                    const href = el.getAttribute('href');
                    if (href && href !== '#') {
                        el.classList.toggle('active', newActiveHrefs.has(href));
                    }
                });

                document.querySelectorAll('.main-sidebar li.nav-item.has-treeview').forEach(function (treeItem) {
                    const hasActiveChild = Boolean(treeItem.querySelector('.nav-treeview a.nav-link.active'));
                    const parentLink = treeItem.querySelector(':scope > a.nav-link');
                    if (parentLink) {
                        parentLink.classList.toggle('active', hasActiveChild);
                    }
                });
            }

            async function executePageScripts(doc, contentWrapper) {
                document.querySelectorAll('script[data-spa-page-script="1"]').forEach(function (el) {
                    el.remove();
                });

                const pageJsNodes = getNodesBetweenMarkers(doc.body, START_JS, END_JS)
                    .filter(function (node) { return node.tagName === 'SCRIPT'; });
                const contentScripts = Array.from(contentWrapper.querySelectorAll('script'));
                const scripts = pageJsNodes.concat(contentScripts);

                for (const oldScript of scripts) {
                    if (oldScript.type && oldScript.type !== 'text/javascript' && oldScript.type !== 'module') {
                        continue;
                    }

                    const newScript = document.createElement('script');
                    if (oldScript.type) newScript.type = oldScript.type;
                    newScript.setAttribute('data-spa-page-script', '1');

                    if (oldScript.src) {
                        const alreadyLoaded = Array.from(document.scripts).some(function (s) {
                            return s.src === oldScript.src && !s.hasAttribute('data-spa-page-script');
                        });
                        if (alreadyLoaded) continue;

                        await new Promise(function (resolve) {
                            newScript.src = oldScript.src;
                            newScript.onload = resolve;
                            newScript.onerror = resolve;
                            document.body.appendChild(newScript);
                        });
                    } else {
                        newScript.textContent = oldScript.textContent;
                        document.body.appendChild(newScript);
                    }
                }
            }

            function closeOpenModals() {
                if (window.jQuery) {
                    window.jQuery('.modal.show').modal('hide');
                }
                document.querySelectorAll('.modal-backdrop').forEach(function (el) { el.remove(); });
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');
            }

            async function navigateTo(url, pushHistory) {
                if (currentController) {
                    currentController.abort();
                }
                currentController = new AbortController();
                showProgress();

                try {
                    const response = await fetch(url, {
                        method: 'GET',
                        headers: {
                            'Accept': 'text/html',
                            'X-SPA-Navigation': '1'
                        },
                        credentials: 'same-origin',
                        signal: currentController.signal
                    });

                    if (!response.ok) {
                        window.location.href = url;
                        return;
                    }

                    const finalUrl = response.url || url;
                    const html = await response.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');

                    const newWrapper = doc.querySelector('.content-wrapper');
                    const currentWrapper = document.querySelector('.content-wrapper');
                    if (!newWrapper || !currentWrapper) {
                        window.location.href = finalUrl;
                        return;
                    }

                    closeOpenModals();
                    syncPageStyles(doc);

                    currentWrapper.className = newWrapper.className;
                    currentWrapper.classList.remove('spa-loading');
                    currentWrapper.innerHTML = newWrapper.innerHTML;

                    if (doc.title) {
                        document.title = doc.title;
                    }

                    const newCsrf = doc.querySelector('meta[name="csrf-token"]');
                    const currentCsrf = document.querySelector('meta[name="csrf-token"]');
                    if (newCsrf && currentCsrf) {
                        currentCsrf.setAttribute('content', newCsrf.getAttribute('content'));
                    }

                    syncSidebarActive(doc);

                    if (pushHistory) {
                        window.history.pushState({ spa: true, url: finalUrl }, '', finalUrl);
                    }

                    window.scrollTo(0, 0);
                    await executePageScripts(doc, currentWrapper);
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    window.location.href = url;
                } finally {
                    hideProgress();
                }
            }

            function isInterceptableLink(link, event) {
                if (!link) return false;
                if (event.defaultPrevented || event.button !== 0) return false;
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return false;
                if (link.hasAttribute('download') || link.hasAttribute('data-no-spa')) return false;
                if (link.dataset.toggle || link.dataset.widget) return false;

                const target = link.getAttribute('target');
                if (target && target !== '_self') return false;

                const rawHref = link.getAttribute('href');
                if (!rawHref || rawHref === '#' || rawHref.startsWith('#') || rawHref.startsWith('javascript:')) {
                    return false;
                }

                let parsed;
                try {
                    parsed = new URL(link.href, window.location.origin);
                } catch (e) {
                    return false;
                }

                if (parsed.origin !== window.location.origin) return false;
                if (parsed.pathname.endsWith('/logout')) return false;

                return true;
            }

            document.addEventListener('click', function (event) {
                const link = event.target.closest('.main-sidebar a.nav-link, .main-sidebar a.brand-link, a[data-spa]');
                if (!isInterceptableLink(link, event)) return;

                event.preventDefault();
                navigateTo(link.href, true);
            });

            window.addEventListener('popstate', function () {
                navigateTo(window.location.href, false);
            });

            if (window.history && window.history.replaceState) {
                window.history.replaceState({ spa: true, url: window.location.href }, '', window.location.href);
            }
        })();
    </script>
    @endempty
@stop
