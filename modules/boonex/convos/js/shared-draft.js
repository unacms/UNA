(function () {
    'use strict';
    if (customElements.get('bx-conversation-draft'))
        return;

    // Treat each author's changes since the common revision as one span.
    // Overlapping spans (including insertions at the same point) need review.
    function merge(base, local, remote) {
        if (local === remote || local === base)
            return remote;
        if (remote === base)
            return local;

        const original = Array.from(base);
        function change(text) {
            const next = Array.from(text);
            let start = 0, end = original.length, stop = next.length;
            while (start < end && original[start] === next[start])
                ++start;
            while (end > start && stop > start && original[end - 1] === next[stop - 1]) {
                --end;
                --stop;
            }
            return {start, end, content: next.slice(start, stop)};
        }

        const [a, b] = [change(local), change(remote)].sort((x, y) => x.start - y.start);
        if (a.end > b.start || a.start === b.start)
            return null;

        return original.slice(0, a.start).concat(a.content, original.slice(a.end, b.start),
            b.content, original.slice(b.end)).join('');
    }

    customElements.define('bx-conversation-draft', class extends HTMLElement {
        connectedCallback() {
            // The element can be upgraded before its children have been parsed.
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => {
                    if (this.isConnected)
                        this.connectedCallback();
                }, {once: true});
                return;
            }

            if (!this.editor) {
                this.panel = this.querySelector('details');
                this.editor = this.querySelector('textarea');
                this.status = this.querySelector('[role=status]');
                this.conflict = this.querySelector('[data-conflict]');
                this.remote = this.conflict.querySelector('textarea');
                this.retry = this.querySelector('[data-retry]');
                this.panel.ontoggle = () => this.schedule();
                this.editor.oninput = () => {
                    if (this.conflict.hidden && this.retry.hidden) {
                        this.status.textContent = this.dirty() || this.saving ? this.dataset.saving : '';
                        this.schedule(650);
                    }
                };
                this.retry.onclick = () => {
                    this.retry.hidden = true;
                    this.status.textContent = '';
                    this.schedule();
                };
                this.querySelector('[data-use]').onclick = () => this.resolve(true);
                this.querySelector('[data-keep]').onclick = () => this.resolve(false);
                this.onVisibility = () => this.schedule();
                this.onLeave = event => {
                    if (this.dirty() || this.saving || !this.conflict.hidden) {
                        event.preventDefault();
                        event.returnValue = this.dataset.leave;
                    }
                };
            }
            window.addEventListener('beforeunload', this.onLeave);
            document.addEventListener('visibilitychange', this.onVisibility);
            this.schedule();
        }

        disconnectedCallback() {
            clearTimeout(this.timer);
            window.removeEventListener('beforeunload', this.onLeave);
            document.removeEventListener('visibilitychange', this.onVisibility);
        }

        dirty() {
            return this.base && this.editor.value !== this.base.body;
        }

        resolve(useShared) {
            if (useShared)
                this.editor.value = this.base.body;
            this.remote.value = '';
            this.conflict.hidden = true;
            this.editor.focus();
            this.schedule();
        }

        schedule(delay = 0) {
            clearTimeout(this.timer);
            if (!this.isConnected || this.busy || this.denied || !this.retry.hidden || !this.conflict.hidden)
                return;
            if (this.dirty() || (this.panel.open && !document.hidden))
                this.timer = setTimeout(() => this.sync(), delay);
        }

        async sync() {
            const data = this.dataset;
            const request = {profile: Number(data.profile), block: Number(data.block), token: data.token};
            this.busy = true;
            this.saving = this.dirty();
            if (this.saving) {
                request.body = this.editor.value;
                request.revision = this.base.revision;
                this.status.textContent = data.saving;
            } else if (this.base) {
                request.since = this.base.revision;
            }

            try {
                const response = await fetch(data.url, {
                    method: 'POST', mode: 'same-origin', cache: 'no-store',
                    headers: {'Content-Type': 'application/json'}, body: JSON.stringify(request)
                });
                if (response.status === 403) {
                    this.denied = true;
                    this.base = null;
                    this.editor.value = this.remote.value = '';
                    this.editor.disabled = true;
                    this.status.textContent = data.denied;
                    return;
                }
                if (!response.ok && response.status !== 409)
                    throw new Error();

                const next = await response.json();
                if (!this.saving && this.base && next.revision === this.base.revision)
                    return;
                if (!Number.isInteger(next.revision) || typeof next.body !== 'string')
                    throw new Error();

                // Typing may have continued while the server accepted our snapshot.
                if (this.saving && response.ok) {
                    this.base = next;
                    this.status.textContent = this.dirty() ? data.saving : data.saved;
                } else {
                    const text = this.base ? merge(this.base.body, this.editor.value, next.body) : next.body;
                    this.status.textContent = this.base ? data.updated : '';
                    this.base = next;
                    this.editor.disabled = false;
                    if (text === null || (text.length > this.editor.maxLength && text !== next.body)) {
                        this.remote.value = next.body;
                        this.conflict.hidden = false;
                    } else if (text !== this.editor.value) {
                        this.editor.value = text;
                    }
                }
            } catch {
                this.retry.hidden = false;
                this.status.textContent = data.failed;
            } finally {
                this.busy = this.saving = false;
                this.schedule(this.dirty() ? 650 : 5000);
            }
        }
    });
})();
