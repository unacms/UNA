// Enhance the server's Next link. A manual click or a failed request leaves paging to UNA.
if (window.customElements && window.IntersectionObserver && !customElements.get('bx-browse-scroll')) {
    customElements.define('bx-browse-scroll', class extends HTMLElement {
        connectedCallback() {
            if (this.closest('.bx-page-block-container')?.id !== 'bx-page-block-' + this.dataset.block)
                return;

            this.session = new AbortController();
            const options = {signal: this.session.signal};
            this.addEventListener('focusin', () => this.stop(), options);
            this.addEventListener('click', () => this.stop(), options);
            // Scroll anchoring can keep the pager visible after an append. Wait for
            // it to leave and re-enter the viewport before loading another page.
            let ready = true;
            this.observer = new IntersectionObserver(entries => {
                for (const entry of entries) {
                    if (!entry.isIntersecting)
                        ready = true;
                    else if (ready) {
                        ready = false;
                        this.observer.disconnect();
                        void this.loadNext(options.signal);
                        break;
                    }
                }
            });
            window.addEventListener('scroll', () => this.observer.observe(this),
                {once: true, passive: true, signal: options.signal});
        }

        disconnectedCallback() {
            this.stop();
        }

        stop() {
            this.session?.abort();
            this.observer?.disconnect();
        }

        results(element = this) {
            return element.closest('.bx-search-result-block-pagination')?.querySelector(':scope > .bx-search-result-block');
        }

        async loadNext(signal) {
            const pager = this.querySelector('.bx-paginate');
            const next = pager?.querySelector('.bx-paginate-btn-next[href]');
            const results = this.results();
            if (!next || !results?.id || signal.aborted)
                return;

            if (!next.href || (URL.canParse && !URL.canParse(next.href)))
                return;
            const url = new URL(next.href);
            const start = url.searchParams.get('start');
            if (url.origin !== location.origin || url.pathname !== location.pathname ||
                url.searchParams.get('i') !== new URL(location.href).searchParams.get('i') ||
                !Number.isSafeInteger(Number(start)) || Number(start) <= Number(pager.getAttribute('bx-data-start')) ||
                url.searchParams.get('per_page') !== pager.getAttribute('bx-data-perpage'))
                return;

            url.searchParams.set('dynamic', 'tab');
            url.searchParams.set('pageBlock', this.dataset.block);
            const template = document.createElement('template');
            this.setAttribute('aria-busy', 'true');
            const status = this.querySelector('output, [role="status"]');
            if (status)
                status.textContent = '';
            try {
                const response = await fetch(url, {signal, redirect: 'error'});
                if (!response.ok)
                    return;
                template.innerHTML = await response.text();
            } catch {
                return;
            } finally {
                this.removeAttribute('aria-busy');
            }

            // A filter change, login screen or stale response must not replace the current list.
            const incoming = template.content.querySelector('bx-browse-scroll');
            const page = incoming?.querySelector('.bx-paginate');
            if (signal.aborted || this.results() !== results || incoming?.dataset.block !== this.dataset.block ||
                page?.getAttribute('bx-data-start') !== start || page.getAttribute('bx-data-perpage') !== pager.getAttribute('bx-data-perpage'))
                return;

            const list = this.results(incoming);
            if (list?.id !== results.id)
                return;

            const items = Array.from(list.children).filter(item =>
                !item.matches('script, style, link') && (!item.id || !results.querySelector('#' + CSS.escape(item.id))));
            if (!items.length)
                return;

            results.append(...items);
            pager.replaceWith(page);
            $(items).bxProcessHtml();
            if (status)
                status.textContent = this.dataset.loaded || '';
            if (page.querySelector('.bx-paginate-btn-next[href]'))
                this.observer.observe(this);
        }
    });
}
