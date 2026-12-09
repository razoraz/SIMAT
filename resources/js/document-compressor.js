const DEFAULT_TARGET_BYTES = 1024 * 1024; // 1 MB

let pdfDepsPromise = null;

async function loadPdfDependencies() {
    if (!pdfDepsPromise) {
        pdfDepsPromise = Promise.all([
            import('pdfjs-dist'),
            import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
            import('jspdf'),
        ]).then(([pdfjsLib, workerModule, jspdfModule]) => {
            if (pdfjsLib.GlobalWorkerOptions && workerModule?.default) {
                pdfjsLib.GlobalWorkerOptions.workerSrc = workerModule.default;
            }
            return {
                pdfjsLib,
                jsPDF: jspdfModule.jsPDF || jspdfModule.default,
            };
        });
    }
    return pdfDepsPromise;
}

export function formatFileSizeSimat(bytes) {
    const n = Number(bytes) || 0;
    if (n < 1024) return `${n} B`;
    if (n < 1024 * 1024) return `${(n / 1024).toFixed(0)} KB`;
    return `${(n / (1024 * 1024)).toFixed(2)} MB`;
}

export function syncCompressedFileToInput(inputEl, file) {
    if (!inputEl || !file) return;
    try {
        const dt = new DataTransfer();
        dt.items.add(file);
        inputEl.files = dt.files;
    } catch {
        // Fallback: Alpine state tetap memegang File hasil kompres untuk FormData.
    }
}

function loadImageElement(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(url);
            resolve(img);
        };
        img.onerror = (err) => {
            URL.revokeObjectURL(url);
            reject(err);
        };
        img.src = url;
    });
}

function canvasToBlob(canvas, type, quality) {
    return new Promise((resolve, reject) => {
        canvas.toBlob(
            (blob) => {
                if (blob) resolve(blob);
                else reject(new Error('Gagal membuat Blob dari canvas'));
            },
            type,
            quality
        );
    });
}

function replaceExtensionWithJpg(filename) {
    const dotIdx = filename.lastIndexOf('.');
    const base = dotIdx > 0 ? filename.slice(0, dotIdx) : filename;
    return `${base}.jpg`;
}

async function compressImageFile(file, targetBytes) {
    const img = await loadImageElement(file);
    const srcW = img.naturalWidth || img.width;
    const srcH = img.naturalHeight || img.height;

    const attempts = [
        { maxDim: 2400, quality: 0.88 },
        { maxDim: 2200, quality: 0.80 },
        { maxDim: 1900, quality: 0.74 },
        { maxDim: 1650, quality: 0.68 },
        { maxDim: 1400, quality: 0.62 },
    ];

    let bestBlob = null;

    for (const step of attempts) {
        const ratio = Math.min(1, step.maxDim / Math.max(srcW, srcH));
        const targetW = Math.max(1, Math.round(srcW * ratio));
        const targetH = Math.max(1, Math.round(srcH * ratio));

        const canvas = document.createElement('canvas');
        canvas.width = targetW;
        canvas.height = targetH;

        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, targetW, targetH);
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(img, 0, 0, targetW, targetH);

        const blob = await canvasToBlob(canvas, 'image/jpeg', step.quality);
        if (!bestBlob || blob.size < bestBlob.size) {
            bestBlob = blob;
        }
        if (blob.size <= targetBytes) {
            break;
        }
    }

    if (!bestBlob || bestBlob.size >= file.size) {
        return {
            file,
            compressed: false,
            originalSize: file.size,
            finalSize: file.size,
        };
    }

    const compressedFile = new File([bestBlob], replaceExtensionWithJpg(file.name), {
        type: 'image/jpeg',
        lastModified: Date.now(),
    });

    return {
        file: compressedFile,
        compressed: true,
        originalSize: file.size,
        finalSize: compressedFile.size,
    };
}

async function renderPdfPass(pdfDoc, jsPDF, scale, quality) {
    const numPages = pdfDoc.numPages;
    let doc = null;

    for (let pageNo = 1; pageNo <= numPages; pageNo++) {
        const page = await pdfDoc.getPage(pageNo);
        const baseViewport = page.getViewport({ scale: 1.0 });
        const renderViewport = page.getViewport({ scale });

        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(renderViewport.width));
        canvas.height = Math.max(1, Math.round(renderViewport.height));

        const ctx = canvas.getContext('2d', { alpha: false });
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        await page.render({ canvasContext: ctx, viewport: renderViewport }).promise;

        const jpegDataUrl = canvas.toDataURL('image/jpeg', quality);
        const pageW = baseViewport.width;
        const pageH = baseViewport.height;
        const orientation = pageW > pageH ? 'landscape' : 'portrait';

        if (!doc) {
            doc = new jsPDF({
                orientation,
                unit: 'pt',
                format: [pageW, pageH],
                compress: true,
            });
        } else {
            doc.addPage([pageW, pageH], orientation);
        }

        doc.addImage(jpegDataUrl, 'JPEG', 0, 0, pageW, pageH, undefined, 'MEDIUM');

        canvas.width = 0;
        canvas.height = 0;
        if (typeof page.cleanup === 'function') {
            page.cleanup();
        }
    }

    return doc ? doc.output('blob') : null;
}

async function compressPdfFile(file, targetBytes) {
    const { pdfjsLib, jsPDF } = await loadPdfDependencies();
    const arrayBuffer = await file.arrayBuffer();
    const loadingTask = pdfjsLib.getDocument({ data: arrayBuffer });
    const pdfDoc = await loadingTask.promise;

    try {
        // Jaga keterbacaan teks & stempel: minimal scale 1.55 (~112 DPI) dan 1.85-2.15 (~133-155 DPI) untuk scan standar
        const passes = pdfDoc.numPages > 12
            ? [
                { scale: 1.80, quality: 0.78 },
                { scale: 1.55, quality: 0.68 },
            ]
            : [
                { scale: 2.15, quality: 0.84 },
                { scale: 1.85, quality: 0.76 },
                { scale: 1.60, quality: 0.68 },
            ];

        let bestBlob = null;

        for (const pass of passes) {
            const blob = await renderPdfPass(pdfDoc, jsPDF, pass.scale, pass.quality);
            if (!blob) continue;

            if (!bestBlob || blob.size < bestBlob.size) {
                bestBlob = blob;
            }
            if (blob.size <= targetBytes) {
                break;
            }
        }

        // Jika hasil kompresi tidak lebih hemat (misal PDF vektor murni), pertahankan file asli
        if (!bestBlob || bestBlob.size >= file.size * 0.92) {
            return {
                file,
                compressed: false,
                originalSize: file.size,
                finalSize: file.size,
            };
        }

        const safeName = file.name.toLowerCase().endsWith('.pdf') ? file.name : `${file.name}.pdf`;
        const compressedFile = new File([bestBlob], safeName, {
            type: 'application/pdf',
            lastModified: Date.now(),
        });

        return {
            file: compressedFile,
            compressed: true,
            originalSize: file.size,
            finalSize: compressedFile.size,
        };
    } finally {
        await pdfDoc.destroy();
    }
}

/**
 * Kompres otomatis dokumen gambar/PDF jika melebihi batas target (default 1 MB),
 * dengan menjaga resolusi teks dan stempel tetap tajam terbaca.
 */
export async function compressUploadDocument(file, options = {}) {
    if (!file) {
        return { file: null, compressed: false, originalSize: 0, finalSize: 0 };
    }

    const targetBytes = Number(options.targetBytes) || DEFAULT_TARGET_BYTES;
    if (file.size <= targetBytes) {
        return {
            file,
            compressed: false,
            originalSize: file.size,
            finalSize: file.size,
        };
    }

    const mime = (file.type || '').toLowerCase();
    const ext = (file.name.split('.').pop() || '').toLowerCase();

    try {
        if (mime.startsWith('image/') || ['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
            return await compressImageFile(file, targetBytes);
        }

        if (mime === 'application/pdf' || ext === 'pdf') {
            return await compressPdfFile(file, targetBytes);
        }
    } catch (err) {
        console.warn('Kompresi dokumen dilewati, memakai file asli:', err);
    }

    return {
        file,
        compressed: false,
        originalSize: file.size,
        finalSize: file.size,
    };
}

/**
 * Helper terpadu untuk handler input file: validasi batas awal, kompres otomatis
 * file > 1 MB (sambil menjaga kejelasan PDF/gambar), sinkronkan ke input, dan validasi batas akhir.
 */
export async function prepareUploadDocument(file, options = {}) {
    if (!file) {
        return { ok: false, file: null, compressed: false };
    }

    const inputEl = options.inputEl || null;
    const maxBytesAfter = Number(options.maxBytesAfter) || (10 * 1024 * 1024);
    const maxPreBytes = Number(options.maxPreBytes) || Math.max(maxBytesAfter, 25 * 1024 * 1024);
    const targetBytes = Number(options.targetBytes) || DEFAULT_TARGET_BYTES;
    const notify = typeof options.onToast === 'function'
        ? options.onToast
        : (msg, type) => {
            if (typeof window.showSimatToast === 'function') {
                window.showSimatToast(msg, type);
            }
        };

    if (file.size > maxPreBytes) {
        const msg = `Ukuran file terlalu besar (${formatFileSizeSimat(file.size)}). Batas input maksimal ${formatFileSizeSimat(maxPreBytes)}.`;
        notify(msg, 'error');
        if (inputEl) inputEl.value = '';
        return { ok: false, file: null, compressed: false, error: msg };
    }

    if (file.size > targetBytes) {
        notify(`Mengompres berkas (${formatFileSizeSimat(file.size)}) agar tetap jernih & ringan...`, 'info');
    }

    const result = await compressUploadDocument(file, { targetBytes });
    const finalFile = result.file || file;

    if (finalFile.size > maxBytesAfter) {
        const msg = `Ukuran berkas akhir (${formatFileSizeSimat(finalFile.size)}) melebihi batas maksimal server (${formatFileSizeSimat(maxBytesAfter)}).`;
        notify(msg, 'error');
        if (inputEl) inputEl.value = '';
        return { ok: false, file: null, compressed: result.compressed, error: msg };
    }

    if (inputEl) {
        syncCompressedFileToInput(inputEl, finalFile);
    }

    if (result.compressed) {
        notify(
            `Berkas dioptimalkan: ${formatFileSizeSimat(result.originalSize)} → ${formatFileSizeSimat(result.finalSize)}`,
            'success'
        );
    }

    return {
        ok: true,
        file: finalFile,
        compressed: result.compressed,
        originalSize: result.originalSize,
        finalSize: result.finalSize,
    };
}
