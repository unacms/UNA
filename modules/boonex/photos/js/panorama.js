/**
 * Optional equirectangular view of the same image the reader can already see.
 * No external viewer, access to originals or continuous animation loop.
 */
(function () {
    if (!window.customElements || customElements.get('bx-photo-panorama'))
        return;

    function createView(gl, image) {
        const program = gl.createProgram();
        function attach(type, source) {
            const shader = gl.createShader(type);
            gl.shaderSource(shader, source);
            gl.compileShader(shader);
            gl.attachShader(program, shader);
            gl.deleteShader(shader);
        }
        attach(gl.VERTEX_SHADER, `
            attribute vec2 position;
            varying vec2 screen;
            void main() {
                screen = position;
                gl_Position = vec4(position, 0.0, 1.0);
            }`);
        attach(gl.FRAGMENT_SHADER, `
            precision highp float;
            varying vec2 screen;
            uniform sampler2D photo;
            uniform vec2 angle;
            uniform float aspect;
            const float PI = 3.14159265359;
            void main() {
                vec3 ray = normalize(vec3(screen.x, screen.y / aspect, 1.0));
                float c = cos(angle.y), s = sin(angle.y);
                ray.yz = mat2(c, -s, s, c) * ray.yz;
                float u = (atan(ray.x, ray.z) + angle.x) / (2.0 * PI);
                float v = asin(clamp(ray.y, -1.0, 1.0)) / PI;
                gl_FragColor = texture2D(photo, vec2(fract(0.5 + u), 0.5 - v));
            }`);
        gl.linkProgram(program);
        if (!gl.getProgramParameter(program, gl.LINK_STATUS))
            throw new Error('Panorama shader unavailable');
        gl.useProgram(program);
        const buffer = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
        const position = gl.getAttribLocation(program, 'position');
        gl.vertexAttribPointer(position, 2, gl.FLOAT, false, 0, 0);
        gl.enableVertexAttribArray(position);
        gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
        for (const axis of [gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T])
            gl.texParameteri(gl.TEXTURE_2D, axis, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, image);
        gl.uniform1f(gl.getUniformLocation(program, 'aspect'), gl.canvas.width / gl.canvas.height);
        const angle = gl.getUniformLocation(program, 'angle');
        let yaw = 0, pitch = 0;
        return function (dx, dy) {
            yaw = (yaw + dx) % (2 * Math.PI);
            pitch = Math.max(-Math.PI / 2, Math.min(Math.PI / 2, pitch + dy));
            gl.uniform2f(angle, yaw, pitch);
            gl.drawArrays(gl.TRIANGLES, 0, 3);
        };
    }

    customElements.define('bx-photo-panorama', class extends HTMLElement {
        connectedCallback() {
            // A parser-created element may connect before its children are available.
            this.frame = requestAnimationFrame(() => this.setup());
        }

        disconnectedCallback() {
            cancelAnimationFrame(this.frame);
            if (this.events)
                this.events.abort();
            if (this.gl)
                this.gl.getExtension('WEBGL_lose_context')?.loseContext();
            this.gl = null;
        }

        setup() {
            const image = this.querySelector('img');
            const canvas = this.querySelector('canvas');
            const button = this.querySelector('button');
            const status = this.querySelector('[role=status]');
            if (!image || !canvas || !button || !status)
                return;
            this.events = new AbortController();
            const options = {signal: this.events.signal};
            let draw, drag;
            function show(active) {
                canvas.hidden = !active;
                image.style.visibility = active ? 'hidden' : '';
                button.setAttribute('aria-expanded', String(active));
                button.textContent = active ? button.dataset.close : button.dataset.open;
                drag = null;
            }
            function unavailable() {
                show(false);
                button.parentElement.hidden = true;
                status.hidden = false;
            }
            function ready() {
                // A 2:1 shape offers a choice. Never assume a wide photo is spherical.
                // A cross-origin image loaded without CORS cannot be used as a texture.
                // Leave it flat instead of fetching the image a second time.
                const url = new URL(image.currentSrc || image.src, document.baseURI);
                const foreign = url.origin !== location.origin && image.crossOrigin === null;
                button.parentElement.hidden = foreign || !image.naturalHeight
                    || Math.abs(image.naturalWidth - 2 * image.naturalHeight) > 1;
            }
            button.dataset.open = button.dataset.open || button.textContent;
            show(false);
            status.hidden = true;
            image.addEventListener('load', ready, options);
            if (image.complete)
                ready();

            canvas.style.touchAction = 'none';
            canvas.addEventListener('webglcontextlost', unavailable, options);
            button.addEventListener('click', () => {
                if (!canvas.hidden) {
                    show(false);
                    return;
                }
                if (draw) {
                    draw(0, 0);
                } else {
                    canvas.width = Math.min(2048, image.naturalWidth);
                    canvas.height = Math.round(canvas.width / 2);
                    const gl = this.gl = canvas.getContext('webgl', {alpha: false, antialias: false});
                    if (!gl || image.naturalWidth > gl.getParameter(gl.MAX_TEXTURE_SIZE))
                        return unavailable();
                    try {
                        draw = createView(gl, image);
                        draw(0, 0);
                        if (gl.getError() !== gl.NO_ERROR)
                            return unavailable();
                    } catch (e) {
                        return unavailable();
                    }
                }
                show(true);
                canvas.focus({preventScroll: true});
            }, options);

            canvas.addEventListener('pointerdown', e => {
                if (!e.isPrimary || e.button !== 0)
                    return;
                canvas.setPointerCapture(e.pointerId);
                drag = e;
            }, options);
            canvas.addEventListener('pointermove', e => {
                if (!drag || drag.pointerId !== e.pointerId)
                    return;
                const scale = Math.PI / (2 * canvas.clientWidth);
                draw((drag.clientX - e.clientX) * scale, (e.clientY - drag.clientY) * scale);
                drag = e;
            }, options);
            canvas.addEventListener('lostpointercapture', () => { drag = null; }, options);
            canvas.addEventListener('keydown', e => {
                if (e.altKey || e.ctrlKey || e.metaKey || e.shiftKey || e.defaultPrevented)
                    return;
                const step = Math.PI / 18;
                switch (e.key) {
                    case 'ArrowUp': draw(0, step); break;
                    case 'ArrowDown': draw(0, -step); break;
                    case 'ArrowLeft': draw(-step, 0); break;
                    case 'ArrowRight': draw(step, 0); break;
                    case 'Escape': show(false); button.focus({preventScroll: true}); break;
                    default: return;
                }
                e.preventDefault();
                e.stopPropagation();
            }, options);
        }
    });
})();
