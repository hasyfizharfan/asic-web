/** Pembaca PDF (pdf.js), hanya diunduh saat dibutuhkan papan desain. */
let pdfjs = null;

export async function openPdf(data) {
    if (!pdfjs) {
        const [lib, { default: PdfWorker }] = await Promise.all([import('pdfjs-dist/build/pdf.min.mjs'), import('pdfjs-dist/build/pdf.worker.min.mjs?worker')]);
        lib.GlobalWorkerOptions.workerPort = new PdfWorker();
        pdfjs = lib;
    }
    return pdfjs.getDocument({ data, isEvalSupported: false }).promise;
}

const LONG = 2600; // piksel sisi terpanjang, cukup tajam untuk dicetak A4

/** Template PDF (halaman pertama) atau gambar menjadi satu berkas JPG utuh, tanpa dipotong. */
export async function templateImage(file) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const size = (w, h, up) => {
        const k = up ? LONG / Math.max(w, h) : Math.min(1, LONG / Math.max(w, h));
        canvas.width = Math.round(w * k);
        canvas.height = Math.round(h * k);
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        return k;
    };
    if (file.type === 'application/pdf') {
        const pdf = await openPdf(await file.arrayBuffer());
        const page = await pdf.getPage(1);
        const base = page.getViewport({ scale: 1 });
        const viewport = page.getViewport({ scale: size(base.width, base.height, true) });
        await page.render({ canvasContext: ctx, viewport }).promise;
        pdf.destroy();
    } else {
        const image = await createImageBitmap(file);
        size(image.width, image.height, false);
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
        image.close();
    }
    const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.92));
    return new File([blob], 'template.jpg', { type: 'image/jpeg' });
}
