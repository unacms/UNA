// Use the rendered headings so editor markup, saved anchors and translations survive.
(() => {
    if (!window.customElements || customElements.get('bx-guide-reader')) return;

    class GuideReader extends HTMLElement {
        connectedCallback() {
            this.events = new AbortController();
            const {signal} = this.events;
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => this.start(signal), {once: true, signal});
            } else {
                this.start(signal);
            }
        }

        disconnectedCallback() {
            this.events.abort();
            clearTimeout(this.timer);
        }

        start(signal) {
            this.body = this.querySelector(':scope > [data-guide-body]');
            this.meter = this.querySelector(':scope > div > progress');
            this.resume = this.querySelector(':scope > div > button');
            if (!this.body || !this.meter || !this.resume) return;
            this.outline();
            this.resume.hidden = true;
            this.highest = 0;
            this.saved = 0;
            this.reader = null;
            this.url = new URL(this.dataset.url, location.href);
            if (this.url.origin !== location.origin) return;

            window.addEventListener('scroll', () => {
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.measure(), 250);
            }, {passive: true, signal});
            window.addEventListener('pagehide', () => this.measure(), {signal});
            void this.load(signal);
        }

        outline() {
            const nav = this.querySelector(':scope > nav');
            const list = nav.querySelector('ol');
            list.replaceChildren();
            for (const heading of this.body.querySelectorAll('h1,h2,h3,h4,h5,h6')) {
                const label = heading.textContent.trim();
                if (!label) continue;
                if (!heading.id || !heading.isSameNode(document.getElementById(heading.id))) {
                    const base = 'guide-' + this.dataset.guide + '-' + (list.childElementCount + 1);
                    let id = base;
                    let i = 1;
                    while (document.getElementById(id)) id = base + '-' + i++;
                    heading.id = id;
                }
                heading.dataset.guideAnchor = '';
                const item = document.createElement('li');
                const link = document.createElement('a');
                link.textContent = label;
                link.href = location.href.split('#')[0] + '#' + encodeURIComponent(heading.id);
                item.append(link);
                list.append(item);
                if (link.hash === location.hash) heading.scrollIntoView();
            }
            nav.hidden = !list.childElementCount;
        }

        async load(signal) {
            try {
                const response = await fetch(this.url, {signal, cache: 'no-store'});
                if (!response.ok) return;
                const reader = await response.json();
                if (signal.aborted || (!reader.guest && reader.revision !== Number(this.dataset.revision))) return;
                this.reader = reader;
                this.key = 'bx-guides:' + this.url.pathname + ':' + this.dataset.guide;
                let saved = reader.percent;
                if (reader.guest) {
                    const entry = JSON.parse(localStorage.getItem(this.key));
                    saved = entry?.revision === this.dataset.revision ? entry.percent : 0;
                }
                if (Number.isInteger(saved) && saved > 0 && saved <= 100) {
                    this.saved = saved;
                    this.meter.value = Math.max(saved, this.highest);
                    this.resume.hidden = saved === 100 || this.highest >= saved;
                    this.resume.addEventListener('click', () => {
                        const box = this.body.getBoundingClientRect();
                        window.scrollBy(0, box.top + box.height * saved / 100 - window.innerHeight / 2);
                        this.resume.hidden = true;
                    }, {signal});
                }
                this.measure();
            } catch {
                // Storage can be unavailable. The guide and its links still work.
            }
        }

        measure() {
            const box = this.body.getBoundingClientRect();
            if (!box.height || box.top >= window.innerHeight || box.bottom <= 0) return;
            const percent = Math.min(100, Math.floor((window.innerHeight - box.top) * 100 / box.height));
            this.highest = Math.max(this.highest, percent);
            this.meter.value = Math.max(this.highest, this.saved);
            if (!this.reader || this.highest <= this.saved) return;

            this.resume.hidden = true;
            this.saved = this.highest;
            if (this.reader.guest) {
                try {
                    localStorage.setItem(this.key, JSON.stringify({revision: this.dataset.revision, percent: this.saved}));
                } catch {
                    // A visitor may have disabled local storage.
                }
                return;
            }

            const {token, profile, revision} = this.reader;
            fetch(this.url, {
                method: 'POST',
                keepalive: true,
                body: new URLSearchParams({csrf_token: token || '', profile, revision, percent: this.saved})
            }).catch(() => {});
        }
    }

    customElements.define('bx-guide-reader', GuideReader);
})();
