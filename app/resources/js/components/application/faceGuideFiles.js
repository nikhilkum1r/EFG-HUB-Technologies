import wasmLoaderPath from '@mediapipe/tasks-vision/vision_wasm_internal.js?url';
import wasmBinaryPath from '@mediapipe/tasks-vision/vision_wasm_internal.wasm?url';
import modelAssetPath from '@/assets/models/face_landmarker.task?url';

/**
 * The face guide's two big files, the engine (about 15 MB, 4 MB when the server compresses
 * it) and the face model (3.8 MB), downloaded once per page with progress. There is no
 * MediaPipe code here, so the KYC step can start the download early (prefetchFaceGuide)
 * without loading the engine.
 *
 * A slow connection is fine as long as data keeps arriving: the download only gives up
 * when nothing has arrived for STALL_MS.
 */
export const STALL_MS = 15000;

let download = null;
const listeners = new Set();
const status = { loaded: 0, total: 0 };

function report() {
    listeners.forEach((listener) => listener({ ...status }));
}

/** The size the browser will receive, when known: not given for a compressed response. */
function sizeOf(response) {
    return response.headers.get('content-encoding') ? 0 : Number(response.headers.get('content-length')) || 0;
}

async function read(response, type, touch) {
    const reader = response.body.getReader();
    const chunks = [];

    for (;;) {
        const { done, value } = await reader.read();

        if (done) {
            return new Blob(chunks, { type });
        }

        chunks.push(value);
        touch();
        status.loaded += value.length;
        report();
    }
}

function start() {
    status.loaded = 0;
    status.total = 0;
    const controller = new AbortController();
    let lastDataAt = Date.now();
    const touch = () => {
        lastDataAt = Date.now();
    };
    const watchdog = setInterval(() => {
        if (Date.now() - lastDataAt > STALL_MS) {
            controller.abort();
        }
    }, 1000);

    return (async () => {
        const responses = await Promise.all([wasmBinaryPath, modelAssetPath].map((url) => fetch(url, { signal: controller.signal })));

        if (responses.some((response) => !response.ok || !response.body)) {
            throw new Error('The face guide files could not be downloaded.');
        }

        const sizes = responses.map(sizeOf);
        status.total = sizes.every(Boolean) ? sizes[0] + sizes[1] : 0;
        touch();
        report();

        const [wasm, model] = await Promise.all([read(responses[0], 'application/wasm', touch), read(responses[1], 'application/octet-stream', touch)]);

        return { wasmLoaderPath, wasmBinaryPath: URL.createObjectURL(wasm), modelAssetBuffer: new Uint8Array(await model.arrayBuffer()) };
    })().finally(() => clearInterval(watchdog));
}

/**
 * The downloaded files: the engine as a local blob address and the model as bytes. Starts
 * the download, or joins the one already running; onProgress gets { loaded, total } (total
 * is 0 when the size is not known).
 */
export function downloadFaceGuide(onProgress = null) {
    download ??= start().catch((failure) => {
        download = null;
        throw failure;
    });

    if (onProgress) {
        listeners.add(onProgress);
        onProgress({ ...status });
    }

    return download.finally(() => listeners.delete(onProgress));
}

/** Frees the downloaded copy once the face guide has started (it then lives in the engine). */
export function releaseFaceGuideFiles(files) {
    URL.revokeObjectURL(files.wasmBinaryPath);
    download = null;
}

/** Starts downloading the face guide in the background, unless the customer asked the browser to save data. */
export function prefetchFaceGuide() {
    if (navigator.connection?.saveData) {
        return;
    }

    downloadFaceGuide().catch(() => {});
    import('./faceGuide.js').catch(() => {});
}
