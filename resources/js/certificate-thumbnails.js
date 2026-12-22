import * as pdfjs from 'pdfjs-dist/build/pdf.mjs';
import workerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';
import { buildCertificatePdf } from './certificate-pdf-core';

pdfjs.GlobalWorkerOptions.workerSrc = workerUrl;

async function renderThumbnail(container) {
    const config = JSON.parse(container.querySelector('[data-certificate-pdf-config]').textContent);
    const canvas = container.querySelector('canvas');
    const status = container.querySelector('[data-certificate-pdf-status]');
    try {
        const response = await fetch(config.pdfUrl, { credentials: 'same-origin' });
        if (!response.ok) throw new Error('PDF desain tidak dapat dimuat.');
        const source = new Uint8Array(await response.arrayBuffer());
        const output = await buildCertificatePdf(source, config.layout, config.values, false);
        const pdf = await pdfjs.getDocument({ data: output, isEvalSupported: false }).promise;
        const page = await pdf.getPage(1);
        const bounds = container.getBoundingClientRect();
        const base = page.getViewport({ scale: 1 });
        const ratio = window.devicePixelRatio || 1;
        const scale = Math.min(bounds.width / base.width, bounds.height / base.height) * ratio;
        const viewport = page.getViewport({ scale });
        canvas.width = Math.ceil(viewport.width);
        canvas.height = Math.ceil(viewport.height);
        canvas.style.width = `${viewport.width / ratio}px`;
        canvas.style.height = `${viewport.height / ratio}px`;
        await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
        status.remove();
    } catch (error) {
        status.textContent = 'Pratinjau sertifikat PDF gagal dimuat';
        container.dataset.previewError = 'true';
    }
}

document.querySelectorAll('[data-certificate-pdf-thumbnail]').forEach(renderThumbnail);
