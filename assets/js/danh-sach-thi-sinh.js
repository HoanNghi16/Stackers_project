'use strict';
const sidebar = document.querySelector('.candidate-page aside');
if (sidebar) {
    sidebar.id = 'candidate-sidebar';
    const currentPath = location.pathname.replace(/\/(?:index\.php)?$/, '');
    sidebar.querySelectorAll('a').forEach(link => {
        if (new URL(link.href).pathname.replace(/\/$/, '') === currentPath) {
            link.setAttribute('aria-current', 'page');
        }
    });
}
const toggle = document.getElementById('toggle-sidebar');
toggle?.addEventListener('click', () => {
    const open = document.body.classList.toggle('sidebar-open');
    toggle.setAttribute('aria-expanded', String(open));
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
        document.body.classList.remove('sidebar-open');
        toggle?.setAttribute('aria-expanded', 'false');
        toggle?.focus();
    }
});
const candidateList = document.querySelector('[data-candidate-list]');
if (candidateList && typeof HTMLDialogElement !== 'undefined' && HTMLDialogElement.prototype.showModal) {
    let detail = document.getElementById('candidate-detail');
    let opener;
    let pendingRequest;

    function removeDetail() {
        if (!detail) return;
        detail.close();
        detail.remove();
        detail = null;
        opener?.focus({preventScroll: true});
    }

    function showDetail(dialog) {
        detail = dialog;
        dialog.removeAttribute('open');
        if (dialog.ownerDocument !== document) document.body.append(dialog);
        dialog.showModal();

        const closeLink = dialog.querySelector('[data-close-candidate-detail]');
        function closeDetail() {
            const listUrl = closeLink.href;
            removeDetail();
            if (history.state?.candidateDetail) {
                history.back();
            } else {
                history.replaceState(history.state, '', listUrl);
            }
        }

        closeLink.addEventListener('click', event => {
            if (!isPlainClick(event)) return;
            event.preventDefault();
            closeDetail();
        });
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const {left, right, top, bottom} = dialog.getBoundingClientRect();
            if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) {
                closeDetail();
            }
        });
        dialog.addEventListener('cancel', event => {
            event.preventDefault();
            closeDetail();
        });
    }

    function isPlainClick(event) {
        return !event.defaultPrevented && event.button === 0 &&
            !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey;
    }

    async function loadDetail(url, link) {
        pendingRequest?.abort();
        const request = new AbortController();
        pendingRequest = request;
        try {
            const fragmentUrl = new URL(url);
            fragmentUrl.searchParams.set('fragment', 'detail');
            const response = await fetch(fragmentUrl, {signal: request.signal});
            if (!response.ok || response.redirected) throw new Error('Cannot load candidate details');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (request.signal.aborted) return;
            const dialog = page.getElementById('candidate-detail');
            if (!dialog) throw new Error('Candidate detail dialog is missing');

            if (link) {
                history.pushState({candidateDetail: true}, '', url);
                opener = link;
            }
            removeDetail();
            showDetail(dialog);
        } catch {
            if (request.signal.aborted) return;
            if (url === location.href) location.reload();
            else location.assign(url);
        } finally {
            if (pendingRequest === request) pendingRequest = null;
        }
    }

    candidateList.addEventListener('click', event => {
        const link = event.target.closest('a.detail-link');
        if (!link || !isPlainClick(event)) return;
        event.preventDefault();
        loadDetail(link.href, link);
    });

    window.addEventListener('popstate', () => {
        if (history.state?.candidateDetail) {
            loadDetail(location.href);
        } else {
            pendingRequest?.abort();
            removeDetail();
        }
    });

    if (detail) showDetail(detail);
}
