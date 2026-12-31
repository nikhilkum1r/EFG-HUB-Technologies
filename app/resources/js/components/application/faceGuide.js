import { FaceLandmarker } from '@mediapipe/tasks-vision';
import { downloadFaceGuide, releaseFaceGuideFiles } from './faceGuideFiles.js';

export { assessFace, createSession } from './faceChecks.js';

/**
 * Face guide for the live selfie (MediaPipe Face Landmarker, Apache-2.0). Everything runs in the
 * customer's browser: the engine and the model are served from our own server and no picture or
 * face data is sent anywhere until the customer approves the photo.
 *
 * This file starts the model and measures light and sharpness; the download is in
 * faceGuideFiles.js, the checks and the random challenges in faceChecks.js.
 */

/** Starting the engine after the download (compiling it, loading the model) may take this long. */
const START_TIMEOUT_MS = 20000;

let landmarker = null;
let landmarkerPromise = null;

function withTimeout(promise, ms) {
    return Promise.race([promise, new Promise((resolve, reject) => setTimeout(() => reject(new Error('timeout')), ms))]);
}

/**
 * Loads the face model once per page; tries the graphics card first, then the processor.
 * onProgress follows the download ({ loaded, total } in bytes).
 */
export function loadFaceLandmarker(onProgress = null) {
    if (landmarker) {
        return Promise.resolve(landmarker);
    }

    const download = downloadFaceGuide(onProgress);
    download.catch(() => {}); // a failed download is reported through landmarkerPromise

    landmarkerPromise ??= (async () => {
        const files = await download;
        const options = (delegate) => ({
            baseOptions: { modelAssetBuffer: files.modelAssetBuffer, delegate },
            runningMode: 'VIDEO',
            numFaces: 2,
            outputFaceBlendshapes: true,
        });
        const fileset = { wasmLoaderPath: files.wasmLoaderPath, wasmBinaryPath: files.wasmBinaryPath };
        const create = async () => {
            try {
                return await FaceLandmarker.createFromOptions(fileset, options('GPU'));
            } catch {
                return FaceLandmarker.createFromOptions(fileset, options('CPU'));
            }
        };

        landmarker = await withTimeout(create(), START_TIMEOUT_MS);
        releaseFaceGuideFiles(files);

        return landmarker;
    })().catch((failure) => {
        landmarkerPromise = null;
        throw failure;
    });

    return landmarkerPromise;
}

/** Average brightness (0–255) of the middle of the video, where the face is, measured on a tiny copy. */
export function brightness(video, canvas) {
    canvas.width = 32;
    canvas.height = 32;
    const context = canvas.getContext('2d', { willReadFrequently: true });
    const width = video.videoWidth;
    const height = video.videoHeight;
    context.drawImage(video, width * 0.3, height * 0.2, width * 0.4, height * 0.6, 0, 0, 32, 32);
    const pixels = context.getImageData(0, 0, 32, 32).data;
    let total = 0;

    for (let i = 0; i < pixels.length; i += 4) {
        total += 0.299 * pixels[i] + 0.587 * pixels[i + 1] + 0.114 * pixels[i + 2];
    }

    return total / (pixels.length / 4);
}

/** Sharpness of a picture (variance of the Laplacian on a small grey copy): higher is sharper. */
export function sharpness(source, canvas) {
    const width = 160;
    const height = Math.round((source.height / source.width) * width);
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d', { willReadFrequently: true });
    context.drawImage(source, 0, 0, width, height);
    const pixels = context.getImageData(0, 0, width, height).data;
    const grey = new Float32Array(width * height);

    for (let i = 0; i < grey.length; i++) {
        grey[i] = 0.299 * pixels[i * 4] + 0.587 * pixels[i * 4 + 1] + 0.114 * pixels[i * 4 + 2];
    }

    let sum = 0;
    let sumSquares = 0;
    let count = 0;

    for (let y = 1; y < height - 1; y++) {
        for (let x = 1; x < width - 1; x++) {
            const i = y * width + x;
            const value = 4 * grey[i] - grey[i - 1] - grey[i + 1] - grey[i - width] - grey[i + width];
            sum += value;
            sumSquares += value * value;
            count++;
        }
    }

    const mean = sum / count;

    return sumSquares / count - mean * mean;
}
