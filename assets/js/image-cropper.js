document.addEventListener('DOMContentLoaded', function () {
    const uploadCard    = document.getElementById('prodUploadCard');
    const fileInput     = document.getElementById('prod_image');
    const cropModal     = document.getElementById('cropModal');
    if (!uploadCard || !fileInput || !cropModal) return;

    const emptyZone     = document.getElementById('uploadEmptyState');
    const previewImg    = document.getElementById('uploadPreviewImg');
    const statusBadge   = document.getElementById('uploadStatusBadge');
    const fileNameEl    = document.getElementById('uploadFileName');
    const fileMetaEl    = document.getElementById('uploadFileMeta');
    const removeCb      = document.getElementById('remove_image_cb');

    const btnChange     = document.getElementById('btnChangePhoto');
    const btnCrop       = document.getElementById('btnCropPhoto');
    const btnRemove     = document.getElementById('btnRemovePhoto');
    const btnUndoRemove = document.getElementById('btnUndoRemove');
    const btnPickNew    = document.getElementById('btnPickReplacement');

    const cropStage     = document.getElementById('cropStage');
    const cropCanvas    = document.getElementById('cropCanvas');
    const liveCanvas    = document.getElementById('cropLiveCanvas');
    const liveDimsEl    = document.getElementById('cropLiveDims');
    const zoomRange     = document.getElementById('cropZoomRange');
    const zoomValueEl   = document.getElementById('cropZoomValue');
    const btnZoomOut    = document.getElementById('cropZoomOut');
    const btnZoomIn     = document.getElementById('cropZoomIn');
    const btnRotateL    = document.getElementById('btnCropRotateL');
    const btnRotateR    = document.getElementById('btnCropRotateR');
    const btnFlipH      = document.getElementById('btnCropFlipH');
    const btnReset      = document.getElementById('btnCropReset');
    const btnUseOrig    = document.getElementById('btnUseOriginal');
    const btnCancel     = document.getElementById('btnCropCancel');
    const btnClose      = document.getElementById('btnCropClose');
    const btnApply      = document.getElementById('btnApplyCrop');
    const ratioButtons  = cropModal.querySelectorAll('[data-crop-ratio]');

    const MAX_UPLOAD_BYTES = 3 * 1024 * 1024;
    const MAX_EXPORT_PX    = 1200;
    const MIN_CROP_PX      = 44;
    const HANDLE_RADIUS    = 14;

    const state = {
        existingUrl: uploadCard.dataset.existingUrl || '',
        existingName: uploadCard.dataset.existingName || '',
        originalFile: null,
        originalUrl: '',
        activeUrl: '',
        origImg: null,
        workCanvas: document.createElement('canvas'),
        rotation: 0,
        flipH: false,
        zoom: 1,
        panX: 0,
        panY: 0,
        ratio: 4 / 3,
        ratioKey: '4:3',
        crop: { x: 0, y: 0, w: 120, h: 90 },
        stageW: 520,
        stageH: 360,
        dragMode: null,
        dragStart: null,
        openedFromExisting: false,
        previousPreview: null,
    };

    function formatBytes(bytes) {
        if (!bytes) return '';
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function setCardMode(mode) {
        uploadCard.classList.remove('has-preview', 'is-removed');
        if (mode === 'preview') uploadCard.classList.add('has-preview');
        if (mode === 'removed') uploadCard.classList.add('is-removed');
    }

    function assignFileToInput(file) {
        const dt = new DataTransfer();
        if (file) dt.items.add(file);
        fileInput.files = dt.files;
    }

    function snapshotCurrentPreview() {
        return {
            hasPreview: uploadCard.classList.contains('has-preview'),
            isRemoved: uploadCard.classList.contains('is-removed'),
            src: previewImg.getAttribute('src') || '',
            name: fileNameEl.textContent,
            meta: fileMetaEl.textContent,
            badgeText: statusBadge.textContent,
            badgeClass: statusBadge.className,
            removeChecked: removeCb ? removeCb.checked : false,
        };
    }

    function restorePreviewSnapshot(snap) {
        if (!snap) return;
        if (removeCb) removeCb.checked = snap.removeChecked;
        previewImg.src = snap.src;
        fileNameEl.textContent = snap.name;
        fileMetaEl.textContent = snap.meta;
        statusBadge.textContent = snap.badgeText;
        statusBadge.className = snap.badgeClass;
        if (snap.isRemoved) setCardMode('removed');
        else if (snap.hasPreview) setCardMode('preview');
        else setCardMode('empty');
    }

    // ---------- Upload Card Interactions ----------
    if (emptyZone) {
        emptyZone.addEventListener('click', () => fileInput.click());
    }
    if (btnChange) {
        btnChange.addEventListener('click', () => fileInput.click());
    }
    if (btnPickNew) {
        btnPickNew.addEventListener('click', () => fileInput.click());
    }

    ['dragenter', 'dragover'].forEach(evt => {
        uploadCard.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadCard.classList.add('is-dragover');
        });
    });

    ['dragleave', 'drop'].forEach(evt => {
        uploadCard.addEventListener(evt, (e) => {
            e.preventDefault();
            e.stopPropagation();
            uploadCard.classList.remove('is-dragover');
        });
    });

    uploadCard.addEventListener('drop', (e) => {
        const files = e.dataTransfer && e.dataTransfer.files;
        if (files && files.length > 0) {
            handlePickedFile(files[0]);
        }
    });

    fileInput.addEventListener('change', () => {
        if (fileInput.files && fileInput.files[0]) {
            handlePickedFile(fileInput.files[0]);
        }
    });

    if (btnCrop) {
        btnCrop.addEventListener('click', () => {
            if (state.originalFile && state.originalUrl) {
                openCropModalWithUrl(state.originalUrl, state.originalFile.name, false);
            } else if (state.existingUrl) {
                openCropModalWithUrl(state.existingUrl, state.existingName || 'product.jpg', true);
            }
        });
    }

    if (btnRemove) {
        btnRemove.addEventListener('click', () => {
            assignFileToInput(null);
            state.originalFile = null;
            if (state.originalUrl) {
                URL.revokeObjectURL(state.originalUrl);
                state.originalUrl = '';
            }
            if (removeCb && state.existingUrl) {
                removeCb.checked = true;
                setCardMode('removed');
            } else {
                previewImg.removeAttribute('src');
                setCardMode('empty');
            }
        });
    }

    if (btnUndoRemove) {
        btnUndoRemove.addEventListener('click', () => {
            if (removeCb) removeCb.checked = false;
            if (state.existingUrl) {
                previewImg.src = state.existingUrl;
                fileNameEl.textContent = state.existingName || 'Current photo';
                fileMetaEl.textContent = 'Active storefront photo';
                statusBadge.textContent = 'Saved';
                statusBadge.className = 'kb-badge badge-mint kb-upload-status';
                setCardMode('preview');
            } else {
                setCardMode('empty');
            }
        });
    }

    function handlePickedFile(file) {
        const validTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!validTypes.includes(file.type)) {
            if (typeof showToast === 'function') {
                showToast('Please choose a JPG, PNG, WebP, or GIF image.');
            } else {
                alert('Please choose a JPG, PNG, WebP, or GIF image.');
            }
            assignFileToInput(null);
            return;
        }

        state.previousPreview = snapshotCurrentPreview();

        if (state.originalUrl) {
            URL.revokeObjectURL(state.originalUrl);
        }
        state.originalFile = file;
        state.originalUrl  = URL.createObjectURL(file);

        // Put file into input immediately in case user chooses "Use Original"
        assignFileToInput(file);
        openCropModalWithUrl(state.originalUrl, file.name, false);
    }

    // ---------- Crop Modal Lifecycle ----------
    function openCropModalWithUrl(url, fileName, fromExisting) {
        state.activeUrl = url;
        state.openedFromExisting = fromExisting;
        if (!state.previousPreview) {
            state.previousPreview = snapshotCurrentPreview();
        }

        btnUseOrig.style.display = fromExisting ? 'none' : 'inline-flex';

        const img = new Image();
        img.onload = () => {
            state.origImg = img;
            state.rotation = 0;
            state.flipH = false;
            state.zoom = 1;
            state.panX = 0;
            state.panY = 0;

            cropModal.classList.add('open');
            cropModal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';

            requestAnimationFrame(() => {
                measureStage();
                rebuildWorkCanvas();
                resetCropBox();
                syncZoomUI();
                renderCropStage();
            });
        };
        img.onerror = () => {
            if (typeof showToast === 'function') {
                showToast('Could not load image into crop editor.');
            }
        };
        img.src = url;
    }

    function closeCropModal(revertIfPending) {
        cropModal.classList.remove('open');
        cropModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';

        if (revertIfPending && state.previousPreview) {
            if (!state.previousPreview.hasPreview || state.previousPreview.src === state.existingUrl) {
                assignFileToInput(null);
                state.originalFile = null;
            }
            restorePreviewSnapshot(state.previousPreview);
        }
        state.previousPreview = null;
    }

    function measureStage() {
        const rect = cropStage.getBoundingClientRect();
        state.stageW = Math.max(260, Math.round(rect.width));
        state.stageH = Math.max(220, Math.round(rect.height));

        const dpr = window.devicePixelRatio || 1;
        cropCanvas.width  = Math.round(state.stageW * dpr);
        cropCanvas.height = Math.round(state.stageH * dpr);
    }

    window.addEventListener('resize', () => {
        if (!cropModal.classList.contains('open')) return;
        measureStage();
        clampCropAndPan();
        renderCropStage();
    });

    function rebuildWorkCanvas() {
        const img = state.origImg;
        if (!img) return;
        const rot = ((state.rotation % 360) + 360) % 360;
        const swap = (rot === 90 || rot === 270);
        const w = swap ? img.naturalHeight : img.naturalWidth;
        const h = swap ? img.naturalWidth : img.naturalHeight;

        state.workCanvas.width = w;
        state.workCanvas.height = h;
        const ctx = state.workCanvas.getContext('2d');
        ctx.clearRect(0, 0, w, h);
        ctx.save();
        ctx.translate(w / 2, h / 2);
        if (state.flipH) ctx.scale(-1, 1);
        ctx.rotate((rot * Math.PI) / 180);
        ctx.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);
        ctx.restore();
    }

    function getImgMetrics() {
        const ww = state.workCanvas.width || 1;
        const wh = state.workCanvas.height || 1;
        const pad = 28;
        const baseScale = Math.min((state.stageW - pad) / ww, (state.stageH - pad) / wh);
        const scale = baseScale * state.zoom;
        const imgW = ww * scale;
        const imgH = wh * scale;
        const imgLeft = (state.stageW - imgW) / 2 + state.panX;
        const imgTop  = (state.stageH - imgH) / 2 + state.panY;
        return { ww, wh, baseScale, scale, imgW, imgH, imgLeft, imgTop };
    }

    function resetCropBox() {
        const m = getImgMetrics();
        const maxW = m.imgW * 0.92;
        const maxH = m.imgH * 0.92;
        let cw = maxW;
        let ch = maxH;

        if (state.ratio) {
            ch = cw / state.ratio;
            if (ch > maxH) {
                ch = maxH;
                cw = ch * state.ratio;
            }
        }

        state.crop = {
            x: m.imgLeft + (m.imgW - cw) / 2,
            y: m.imgTop + (m.imgH - ch) / 2,
            w: cw,
            h: ch,
        };
    }

    function clampCropAndPan() {
        const m = getImgMetrics();

        // Keep crop within stage/image bounds
        if (state.crop.w > m.imgW || state.crop.h > m.imgH) {
            if (state.ratio) {
                let cw = Math.min(state.crop.w, m.imgW);
                let ch = cw / state.ratio;
                if (ch > m.imgH) {
                    ch = m.imgH;
                    cw = ch * state.ratio;
                }
                state.crop.w = Math.max(MIN_CROP_PX, cw);
                state.crop.h = state.crop.w / state.ratio;
            } else {
                state.crop.w = Math.max(MIN_CROP_PX, Math.min(state.crop.w, m.imgW));
                state.crop.h = Math.max(MIN_CROP_PX, Math.min(state.crop.h, m.imgH));
            }
        }

        const baseLeft = (state.stageW - m.imgW) / 2;
        const baseTop  = (state.stageH - m.imgH) / 2;

        const minPanX = (state.crop.x + state.crop.w) - m.imgW - baseLeft;
        const maxPanX = state.crop.x - baseLeft;
        const minPanY = (state.crop.y + state.crop.h) - m.imgH - baseTop;
        const maxPanY = state.crop.y - baseTop;

        if (minPanX <= maxPanX) {
            state.panX = Math.max(minPanX, Math.min(maxPanX, state.panX));
        }
        if (minPanY <= maxPanY) {
            state.panY = Math.max(minPanY, Math.min(maxPanY, state.panY));
        }

        const m2 = getImgMetrics();
        state.crop.x = Math.max(m2.imgLeft, Math.min(m2.imgLeft + m2.imgW - state.crop.w, state.crop.x));
        state.crop.y = Math.max(m2.imgTop, Math.min(m2.imgTop + m2.imgH - state.crop.h, state.crop.y));
    }

    function setZoom(newZoom) {
        const targetZoom = Math.max(1, Math.min(3, newZoom));
        const oldM = getImgMetrics();
        const cx = state.crop.x + state.crop.w / 2;
        const cy = state.crop.y + state.crop.h / 2;
        const relX = (cx - oldM.imgLeft) / oldM.imgW;
        const relY = (cy - oldM.imgTop) / oldM.imgH;

        state.zoom = targetZoom;
        const newM = getImgMetrics();
        const baseLeft = (state.stageW - newM.imgW) / 2;
        const baseTop  = (state.stageH - newM.imgH) / 2;
        state.panX = (cx - relX * newM.imgW) - baseLeft;
        state.panY = (cy - relY * newM.imgH) - baseTop;

        clampCropAndPan();
        syncZoomUI();
        renderCropStage();
    }

    function syncZoomUI() {
        zoomRange.value = state.zoom.toFixed(2);
        zoomValueEl.textContent = Math.round(state.zoom * 100) + '%';
    }

    function getSourceCropRect() {
        const m = getImgMetrics();
        const sx = Math.max(0, (state.crop.x - m.imgLeft) / m.scale);
        const sy = Math.max(0, (state.crop.y - m.imgTop) / m.scale);
        const sw = Math.min(m.ww - sx, state.crop.w / m.scale);
        const sh = Math.min(m.wh - sy, state.crop.h / m.scale);
        return { sx, sy, sw, sh };
    }

    function renderCropStage() {
        const dpr = window.devicePixelRatio || 1;
        const ctx = cropCanvas.getContext('2d');
        const m = getImgMetrics();
        const c = state.crop;

        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, state.stageW, state.stageH);

        // Draw image
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(state.workCanvas, m.imgLeft, m.imgTop, m.imgW, m.imgH);

        // Dark scrim outside crop box (even-odd rule)
        ctx.save();
        ctx.fillStyle = 'rgba(24, 15, 13, 0.58)';
        ctx.beginPath();
        ctx.rect(0, 0, state.stageW, state.stageH);
        ctx.rect(c.x, c.y, c.w, c.h);
        ctx.fill('evenodd');
        ctx.restore();

        // Rule-of-thirds subtle lines
        ctx.save();
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.28)';
        ctx.lineWidth = 1;
        ctx.setLineDash([4, 4]);
        for (let i = 1; i <= 2; i++) {
            const gx = c.x + (c.w * i) / 3;
            const gy = c.y + (c.h * i) / 3;
            ctx.beginPath(); ctx.moveTo(gx, c.y); ctx.lineTo(gx, c.y + c.h); ctx.stroke();
            ctx.beginPath(); ctx.moveTo(c.x, gy); ctx.lineTo(c.x + c.w, gy); ctx.stroke();
        }
        ctx.restore();

        // Crop frame border
        ctx.save();
        ctx.strokeStyle = '#FF9AB2';
        ctx.lineWidth = 2.2;
        ctx.strokeRect(c.x, c.y, c.w, c.h);

        // Corner & edge handles
        const handles = [
            { x: c.x, y: c.y },
            { x: c.x + c.w, y: c.y },
            { x: c.x, y: c.y + c.h },
            { x: c.x + c.w, y: c.y + c.h },
            { x: c.x + c.w / 2, y: c.y },
            { x: c.x + c.w / 2, y: c.y + c.h },
            { x: c.x, y: c.y + c.h / 2 },
            { x: c.x + c.w, y: c.y + c.h / 2 },
        ];
        handles.forEach((pt, idx) => {
            ctx.beginPath();
            ctx.arc(pt.x, pt.y, idx < 4 ? 6.5 : 5, 0, Math.PI * 2);
            ctx.fillStyle = '#FFFFFF';
            ctx.fill();
            ctx.lineWidth = 2.4;
            ctx.strokeStyle = '#FF9AB2';
            ctx.stroke();
        });
        ctx.restore();

        renderLivePreview();
    }

    function renderLivePreview() {
        const { sx, sy, sw, sh } = getSourceCropRect();
        if (sw <= 0 || sh <= 0) return;

        const outW = Math.min(MAX_EXPORT_PX, Math.max(1, Math.round(sw)));
        const outH = Math.min(MAX_EXPORT_PX, Math.max(1, Math.round(sh)));
        liveDimsEl.textContent = outW + ' × ' + outH + ' px';

        const maxPrevW = 210;
        const maxPrevH = 156;
        const scale = Math.min(maxPrevW / sw, maxPrevH / sh);
        const pw = Math.max(1, Math.round(sw * scale));
        const ph = Math.max(1, Math.round(sh * scale));

        liveCanvas.width = pw;
        liveCanvas.height = ph;
        const lctx = liveCanvas.getContext('2d');
        lctx.clearRect(0, 0, pw, ph);
        lctx.imageSmoothingEnabled = true;
        lctx.imageSmoothingQuality = 'high';
        lctx.drawImage(state.workCanvas, sx, sy, sw, sh, 0, 0, pw, ph);
    }

    // ---------- Pointer Hit Testing & Dragging ----------
    function getPointerPos(e) {
        const rect = cropCanvas.getBoundingClientRect();
        return {
            x: e.clientX - rect.left,
            y: e.clientY - rect.top,
        };
    }

    function detectHitTarget(x, y) {
        const c = state.crop;
        const points = [
            { id: 'nw', x: c.x, y: c.y, cursor: 'nwse-resize' },
            { id: 'ne', x: c.x + c.w, y: c.y, cursor: 'nesw-resize' },
            { id: 'sw', x: c.x, y: c.y + c.h, cursor: 'nesw-resize' },
            { id: 'se', x: c.x + c.w, y: c.y + c.h, cursor: 'nwse-resize' },
            { id: 'n',  x: c.x + c.w / 2, y: c.y, cursor: 'ns-resize' },
            { id: 's',  x: c.x + c.w / 2, y: c.y + c.h, cursor: 'ns-resize' },
            { id: 'w',  x: c.x, y: c.y + c.h / 2, cursor: 'ew-resize' },
            { id: 'e',  x: c.x + c.w, y: c.y + c.h / 2, cursor: 'ew-resize' },
        ];
        for (const p of points) {
            if (Math.hypot(x - p.x, y - p.y) <= HANDLE_RADIUS) {
                return p;
            }
        }
        if (x >= c.x && x <= c.x + c.w && y >= c.y && y <= c.y + c.h) {
            return { id: 'move', cursor: 'move' };
        }
        return { id: 'pan', cursor: 'grab' };
    }

    cropCanvas.addEventListener('pointerdown', (e) => {
        const pos = getPointerPos(e);
        const hit = detectHitTarget(pos.x, pos.y);
        state.dragMode = hit.id;
        state.dragStart = {
            px: pos.x,
            py: pos.y,
            crop: { ...state.crop },
            panX: state.panX,
            panY: state.panY,
        };
        cropCanvas.setPointerCapture(e.pointerId);
        cropCanvas.style.cursor = hit.id === 'pan' ? 'grabbing' : hit.cursor;
    });

    cropCanvas.addEventListener('pointermove', (e) => {
        const pos = getPointerPos(e);
        if (!state.dragMode) {
            cropCanvas.style.cursor = detectHitTarget(pos.x, pos.y).cursor;
            return;
        }

        const ds = state.dragStart;
        const m  = getImgMetrics();
        const dx = pos.x - ds.px;
        const dy = pos.y - ds.py;

        if (state.dragMode === 'move') {
            state.crop.x = Math.max(m.imgLeft, Math.min(m.imgLeft + m.imgW - ds.crop.w, ds.crop.x + dx));
            state.crop.y = Math.max(m.imgTop, Math.min(m.imgTop + m.imgH - ds.crop.h, ds.crop.y + dy));
            renderCropStage();
            return;
        }

        if (state.dragMode === 'pan') {
            state.panX = ds.panX + dx;
            state.panY = ds.panY + dy;
            clampCropAndPan();
            renderCropStage();
            return;
        }

        resizeCropFromHandle(state.dragMode, pos.x, pos.y, ds.crop, m);
        renderCropStage();
    });

    function stopDragging(e) {
        if (!state.dragMode) return;
        state.dragMode = null;
        state.dragStart = null;
        try { cropCanvas.releasePointerCapture(e.pointerId); } catch (_) {}
    }

    cropCanvas.addEventListener('pointerup', stopDragging);
    cropCanvas.addEventListener('pointercancel', stopDragging);

    cropCanvas.addEventListener('wheel', (e) => {
        e.preventDefault();
        const step = e.deltaY < 0 ? 0.12 : -0.12;
        setZoom(state.zoom + step);
    }, { passive: false });

    function resizeCropFromHandle(handle, px, py, startCrop, m) {
        const imgRight  = m.imgLeft + m.imgW;
        const imgBottom = m.imgTop + m.imgH;
        const ratio = state.ratio;

        if (!ratio) {
            let x1 = startCrop.x;
            let y1 = startCrop.y;
            let x2 = startCrop.x + startCrop.w;
            let y2 = startCrop.y + startCrop.h;

            if (handle.includes('w')) x1 = Math.max(m.imgLeft, Math.min(x2 - MIN_CROP_PX, px));
            if (handle.includes('e')) x2 = Math.min(imgRight, Math.max(x1 + MIN_CROP_PX, px));
            if (handle.includes('n')) y1 = Math.max(m.imgTop, Math.min(y2 - MIN_CROP_PX, py));
            if (handle.includes('s')) y2 = Math.min(imgBottom, Math.max(y1 + MIN_CROP_PX, py));

            state.crop = { x: x1, y: y1, w: x2 - x1, h: y2 - y1 };
            return;
        }

        // Corner handles with locked aspect ratio
        if (handle.length === 2) {
            const dirX = handle.includes('w') ? -1 : 1;
            const dirY = handle.includes('n') ? -1 : 1;
            const ax = dirX === -1 ? startCrop.x + startCrop.w : startCrop.x;
            const ay = dirY === -1 ? startCrop.y + startCrop.h : startCrop.y;

            const maxW = dirX === -1 ? (ax - m.imgLeft) : (imgRight - ax);
            const maxH = dirY === -1 ? (ay - m.imgTop)  : (imgBottom - ay);
            const minW = Math.max(MIN_CROP_PX, MIN_CROP_PX * ratio);
            const maxFitW = Math.min(maxW, maxH * ratio);

            let rawW = Math.max(minW, (px - ax) * dirX);
            let rawH = Math.max(MIN_CROP_PX, (py - ay) * dirY);
            let w = (rawW / ratio > rawH) ? rawW : rawH * ratio;
            w = Math.max(minW, Math.min(maxFitW, w));
            const h = w / ratio;

            state.crop = {
                x: dirX === -1 ? ax - w : ax,
                y: dirY === -1 ? ay - h : ay,
                w: w,
                h: h,
            };
            return;
        }

        // Edge handles with locked aspect ratio (anchor opposite edge, expand symmetrically)
        const cx = startCrop.x + startCrop.w / 2;
        const cy = startCrop.y + startCrop.h / 2;

        if (handle === 'e' || handle === 'w') {
            const dirX = handle === 'w' ? -1 : 1;
            const ax = dirX === -1 ? startCrop.x + startCrop.w : startCrop.x;
            const maxW = dirX === -1 ? (ax - m.imgLeft) : (imgRight - ax);
            const maxH = Math.min(cy - m.imgTop, imgBottom - cy) * 2;
            const minW = Math.max(MIN_CROP_PX, MIN_CROP_PX * ratio);
            const maxFitW = Math.min(maxW, maxH * ratio);

            let w = Math.max(minW, Math.min(maxFitW, (px - ax) * dirX));
            const h = w / ratio;
            state.crop = {
                x: dirX === -1 ? ax - w : ax,
                y: cy - h / 2,
                w: w,
                h: h,
            };
        } else {
            const dirY = handle === 'n' ? -1 : 1;
            const ay = dirY === -1 ? startCrop.y + startCrop.h : startCrop.y;
            const maxH = dirY === -1 ? (ay - m.imgTop) : (imgBottom - ay);
            const maxW = Math.min(cx - m.imgLeft, imgRight - cx) * 2;
            const minH = Math.max(MIN_CROP_PX, MIN_CROP_PX / ratio);
            const maxFitH = Math.min(maxH, maxW / ratio);

            let h = Math.max(minH, Math.min(maxFitH, (py - ay) * dirY));
            const w = h * ratio;
            state.crop = {
                x: cx - w / 2,
                y: dirY === -1 ? ay - h : ay,
                w: w,
                h: h,
            };
        }
    }

    // ---------- Toolbar Actions ----------
    ratioButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            ratioButtons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const val = btn.dataset.cropRatio;
            state.ratioKey = val;
            if (val === 'free') state.ratio = null;
            else if (val === '1:1') state.ratio = 1;
            else if (val === '3:4') state.ratio = 3 / 4;
            else state.ratio = 4 / 3;

            resetCropBox();
            renderCropStage();
        });
    });

    zoomRange.addEventListener('input', () => setZoom(parseFloat(zoomRange.value)));
    btnZoomOut.addEventListener('click', () => setZoom(state.zoom - 0.15));
    btnZoomIn.addEventListener('click', () => setZoom(state.zoom + 0.15));

    btnRotateL.addEventListener('click', () => {
        state.rotation = (state.rotation - 90 + 360) % 360;
        state.zoom = 1; state.panX = 0; state.panY = 0;
        rebuildWorkCanvas();
        resetCropBox();
        syncZoomUI();
        renderCropStage();
    });

    btnRotateR.addEventListener('click', () => {
        state.rotation = (state.rotation + 90) % 360;
        state.zoom = 1; state.panX = 0; state.panY = 0;
        rebuildWorkCanvas();
        resetCropBox();
        syncZoomUI();
        renderCropStage();
    });

    btnFlipH.addEventListener('click', () => {
        state.flipH = !state.flipH;
        rebuildWorkCanvas();
        renderCropStage();
    });

    btnReset.addEventListener('click', () => {
        state.rotation = 0;
        state.flipH = false;
        state.zoom = 1;
        state.panX = 0;
        state.panY = 0;
        rebuildWorkCanvas();
        resetCropBox();
        syncZoomUI();
        renderCropStage();
    });

    btnUseOrig.addEventListener('click', () => {
        const f = state.originalFile;
        if (!f) return;
        if (f.size > MAX_UPLOAD_BYTES) {
            if (typeof showToast === 'function') {
                showToast('Original file exceeds 3 MB — click Apply Crop to optimize size.');
            }
            return;
        }
        if (removeCb) removeCb.checked = false;
        assignFileToInput(f);
        previewImg.src = state.originalUrl;
        fileNameEl.textContent = f.name;
        fileMetaEl.textContent = (state.origImg ? state.origImg.naturalWidth + ' × ' + state.origImg.naturalHeight + ' px • ' : '') + formatBytes(f.size);
        statusBadge.textContent = 'Original';
        statusBadge.className = 'kb-badge badge-peach kb-upload-status';
        setCardMode('preview');
        closeCropModal(false);
    });

    btnCancel.addEventListener('click', () => closeCropModal(true));
    btnClose.addEventListener('click', () => closeCropModal(true));

    cropModal.addEventListener('click', (e) => {
        if (e.target === cropModal) closeCropModal(true);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && cropModal.classList.contains('open')) {
            closeCropModal(true);
        }
    });

    btnApply.addEventListener('click', () => {
        const { sx, sy, sw, sh } = getSourceCropRect();
        if (sw <= 0 || sh <= 0) return;

        let outW = Math.round(sw);
        let outH = Math.round(sh);
        if (outW > MAX_EXPORT_PX || outH > MAX_EXPORT_PX) {
            const down = Math.min(MAX_EXPORT_PX / outW, MAX_EXPORT_PX / outH);
            outW = Math.max(1, Math.round(outW * down));
            outH = Math.max(1, Math.round(outH * down));
        }

        const outCanvas = document.createElement('canvas');
        outCanvas.width = outW;
        outCanvas.height = outH;
        const octx = outCanvas.getContext('2d');
        octx.imageSmoothingEnabled = true;
        octx.imageSmoothingQuality = 'high';
        octx.drawImage(state.workCanvas, sx, sy, sw, sh, 0, 0, outW, outH);

        const srcName = state.originalFile ? state.originalFile.name : (state.existingName || 'product.png');
        const srcType = state.originalFile ? state.originalFile.type : (srcName.toLowerCase().endsWith('.png') ? 'image/png' : (srcName.toLowerCase().endsWith('.webp') ? 'image/webp' : 'image/jpeg'));

        let outMime = (srcType === 'image/png' || srcType === 'image/webp') ? srcType : 'image/jpeg';
        let ext     = outMime === 'image/png' ? 'png' : (outMime === 'image/webp' ? 'webp' : 'jpg');

        const baseName = srcName.replace(/\.[^.]+$/, '');

        function finalizeBlob(blob, mimeUsed, extUsed) {
            if (!blob) return;
            // Fallback to WebP if PNG happens to exceed 3 MB
            if (blob.size > MAX_UPLOAD_BYTES && mimeUsed === 'image/png') {
                outCanvas.toBlob((wb) => finalizeBlob(wb, 'image/webp', 'webp'), 'image/webp', 0.9);
                return;
            }
            const croppedFile = new File([blob], baseName + '-cropped.' + extUsed, {
                type: mimeUsed,
                lastModified: Date.now(),
            });
            assignFileToInput(croppedFile);
            if (removeCb) removeCb.checked = false;

            const previewUrl = URL.createObjectURL(blob);
            previewImg.onload = () => URL.revokeObjectURL(previewUrl);
            previewImg.src = previewUrl;
            fileNameEl.textContent = croppedFile.name;
            fileMetaEl.textContent = outW + ' × ' + outH + ' px • ' + formatBytes(croppedFile.size);
            statusBadge.textContent = 'Cropped';
            statusBadge.className = 'kb-badge badge-mint kb-upload-status';
            setCardMode('preview');
            closeCropModal(false);
            if (typeof showToast === 'function') showToast('Photo cropped & ready!');
        }

        outCanvas.toBlob((blob) => finalizeBlob(blob, outMime, ext), outMime, 0.92);
    });
});