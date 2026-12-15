/**
 * Módulo de Cámara Web y Remoción de Fondo en Navegador (PLA-140)
 * Captura fotografía de estudiante desde cámara web o archivo y elimina el fondo
 * mediante BFS desde bordes (flood-fill) con suavizado alfa, exportando PNG transparente.
 */
(function () {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    const CamaraSinFondo = {
        stream: null,
        imagenOriginalDataUrl: null,
        imagenProcesadaDataUrl: null,

        async iniciarCamara(videoId, estadoId) {
            const video = document.getElementById(videoId);
            const estado = document.getElementById(estadoId);
            if (!video) return;

            this.detenerCamara();

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                if (estado) estado.textContent = 'Tu navegador no soporta acceso a cámara web. Puedes subir una fotografía desde archivo.';
                return;
            }

            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                    audio: false
                });
                video.srcObject = this.stream;
                video.classList.remove('hidden');
                await video.play();
                if (estado) estado.textContent = 'Cámara activa. Colócate frente a un fondo uniforme y presiona "Capturar foto".';
            } catch (err) {
                if (estado) estado.textContent = 'No fue posible acceder a la cámara (' + (err.message || 'permiso denegado') + '). Puedes cargar una foto desde tu dispositivo.';
            }
        },

        detenerCamara() {
            if (this.stream) {
                this.stream.getTracks().forEach((t) => t.stop());
                this.stream = null;
            }
        },

        capturarDesdeVideo(videoId, previewImgId, hiddenInputId, toleranciaInputId, estadoId) {
            const video = document.getElementById(videoId);
            if (!video || !this.stream || video.videoWidth === 0) {
                const estado = document.getElementById(estadoId);
                if (estado) estado.textContent = 'Primero activa la cámara para poder capturar la fotografía.';
                return;
            }

            const size = 420;
            const canvas = document.createElement('canvas');
            canvas.width = size;
            canvas.height = size;
            const ctx = canvas.getContext('2d');

            const vw = video.videoWidth;
            const vh = video.videoHeight;
            const lado = Math.min(vw, vh);
            const sx = (vw - lado) / 2;
            const sy = (vh - lado) / 2;

            ctx.drawImage(video, sx, sy, lado, lado, 0, 0, size, size);
            this.imagenOriginalDataUrl = canvas.toDataURL('image/png');
            this.detenerCamara();
            video.classList.add('hidden');

            const tol = Number(document.getElementById(toleranciaInputId)?.value || 42);
            this.procesarSinFondo(previewImgId, hiddenInputId, tol, estadoId);
        },

        cargarDesdeArchivo(fileInput, previewImgId, hiddenInputId, toleranciaInputId, estadoId) {
            const file = fileInput?.files?.[0];
            if (!file) return;
            if (!file.type.startsWith('image/')) {
                const estado = document.getElementById(estadoId);
                if (estado) estado.textContent = 'Selecciona un archivo de imagen válido (JPG, PNG o WebP).';
                return;
            }

            const reader = new FileReader();
            reader.onload = (ev) => {
                const img = new Image();
                img.onload = () => {
                    const size = 420;
                    const canvas = document.createElement('canvas');
                    canvas.width = size;
                    canvas.height = size;
                    const ctx = canvas.getContext('2d');
                    const lado = Math.min(img.width, img.height);
                    const sx = (img.width - lado) / 2;
                    const sy = (img.height - lado) / 2;
                    ctx.drawImage(img, sx, sy, lado, lado, 0, 0, size, size);
                    this.imagenOriginalDataUrl = canvas.toDataURL('image/png');
                    const tol = Number(document.getElementById(toleranciaInputId)?.value || 42);
                    this.procesarSinFondo(previewImgId, hiddenInputId, tol, estadoId);
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        },

        /**
         * Remueve el fondo conectado a los bordes mediante BFS (flood-fill) + suavizado alfa.
         */
        procesarSinFondo(previewImgId, hiddenInputId, tolerancia, estadoId) {
            if (!this.imagenOriginalDataUrl) return;
            const img = new Image();
            img.onload = () => {
                const w = img.width;
                const h = img.height;
                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                ctx.drawImage(img, 0, 0);

                const imgData = ctx.getImageData(0, 0, w, h);
                const data = imgData.data;

                // Muestrear color promedio de fondo en el perímetro superior/izquierdo/derecho
                let sumR = 0, sumG = 0, sumB = 0, cnt = 0;
                const muestras = [];
                for (let x = 0; x < w; x += 6) {
                    muestras.push([x, 2], [x, 8]);
                }
                for (let y = 0; y < Math.floor(h * 0.6); y += 6) {
                    muestras.push([2, y], [w - 3, y]);
                }
                for (const [mx, my] of muestras) {
                    const idx = (my * w + mx) * 4;
                    sumR += data[idx];
                    sumG += data[idx + 1];
                    sumB += data[idx + 2];
                    cnt++;
                }
                const bgR = sumR / Math.max(1, cnt);
                const bgG = sumG / Math.max(1, cnt);
                const bgB = sumB / Math.max(1, cnt);

                const tolSq = tolerancia * tolerancia * 3;
                const softSq = (tolerancia + 18) * (tolerancia + 18) * 3;

                const visitado = new Uint8Array(w * h);
                const cola = new Int32Array(w * h);
                let head = 0, tail = 0;

                const encolarSiFondo = (x, y) => {
                    if (x < 0 || x >= w || y < 0 || y >= h) return;
                    const p = y * w + x;
                    if (visitado[p]) return;
                    const i = p * 4;
                    const dr = data[i] - bgR;
                    const dg = data[i + 1] - bgG;
                    const db = data[i + 2] - bgB;
                    const distSq = dr * dr + dg * dg + db * db;
                    if (distSq <= tolSq) {
                        visitado[p] = 1;
                        cola[tail++] = p;
                    } else if (distSq <= softSq) {
                        // Borde suave anti-aliasing
                        const ratio = (distSq - tolSq) / Math.max(1, softSq - tolSq);
                        data[i + 3] = Math.round(data[i + 3] * ratio);
                    }
                };

                for (let x = 0; x < w; x++) {
                    encolarSiFondo(x, 0);
                    encolarSiFondo(x, h - 1);
                }
                for (let y = 0; y < h; y++) {
                    encolarSiFondo(0, y);
                    encolarSiFondo(w - 1, y);
                }

                while (head < tail) {
                    const p = cola[head++];
                    const x = p % w;
                    const y = (p - x) / w;
                    data[p * 4 + 3] = 0; // Transparente

                    encolarSiFondo(x + 1, y);
                    encolarSiFondo(x - 1, y);
                    encolarSiFondo(x, y + 1);
                    encolarSiFondo(x, y - 1);
                }

                ctx.putImageData(imgData, 0, 0);
                this.imagenProcesadaDataUrl = canvas.toDataURL('image/png');

                const preview = document.getElementById(previewImgId);
                const hidden = document.getElementById(hiddenInputId);
                if (preview) {
                    preview.src = this.imagenProcesadaDataUrl;
                    preview.classList.remove('hidden');
                }
                if (hidden) hidden.value = this.imagenProcesadaDataUrl;

                const estado = document.getElementById(estadoId);
                if (estado) estado.textContent = 'Fotografía procesada en PNG sin fondo. Puedes ajustar la sensibilidad si lo deseas.';
            };
            img.src = this.imagenOriginalDataUrl;
        },

        restaurarOriginal(previewImgId, hiddenInputId, estadoId) {
            if (!this.imagenOriginalDataUrl) return;
            const preview = document.getElementById(previewImgId);
            const hidden = document.getElementById(hiddenInputId);
            if (preview) {
                preview.src = this.imagenOriginalDataUrl;
                preview.classList.remove('hidden');
            }
            if (hidden) hidden.value = this.imagenOriginalDataUrl;
            const estado = document.getElementById(estadoId);
            if (estado) estado.textContent = 'Se restauró la fotografía original.';
        },

        limpiar(previewImgId, hiddenInputId, videoId, estadoId) {
            this.detenerCamara();
            this.imagenOriginalDataUrl = null;
            this.imagenProcesadaDataUrl = null;
            const preview = document.getElementById(previewImgId);
            const hidden = document.getElementById(hiddenInputId);
            const video = document.getElementById(videoId);
            const estado = document.getElementById(estadoId);
            if (preview) { preview.src = ''; preview.classList.add('hidden'); }
            if (hidden) hidden.value = '';
            if (video) video.classList.add('hidden');
            if (estado) estado.textContent = 'Activa la cámara o carga un archivo para capturar la fotografía sin fondo.';
        }
    };

    window.RetoIguana.CamaraSinFondo = CamaraSinFondo;
})();
