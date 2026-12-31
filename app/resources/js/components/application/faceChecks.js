/**
 * The selfie face checks, without any library, so they can be tested on their own. faceGuide.js
 * feeds them the MediaPipe Face Landmarker result of each camera frame.
 *
 * To show a live person is in front of the camera, the customer does four short actions drawn at
 * random: three moves (turn the head left, turn it right, open the mouth; a move can come twice)
 * and one blink at a random place, then looks straight and smiles. A printed photo cannot do them,
 * and a recorded video does not know which actions or which order: a wrong move (turning the wrong
 * way, opening the mouth when not asked) or losing the face starts again with new actions, and
 * after two restarts the customer has to close the camera and open it again.
 *
 * It is not a certified liveness or anti-spoofing check: a live deepfake or someone acting in real
 * time is not stopped, and staff still review every selfie by hand.
 */

/** The oval drawn over the camera, as a share of the camera box (see SelfieCamera.vue: h-3/4 w-3/5, centred). */
export const OVAL = { x: 0.5, y: 0.5, width: 0.6, height: 0.75 };

export const LIMITS = {
    offCentre: 0.07, // how far the face centre may sit from the oval centre (share of the box)
    offCentreTurning: 0.14, // the same while the customer turns the head
    minFill: 0.45, // face height (brow to chin, no hair) compared with the oval height
    maxFill: 0.85,
    straight: 0.12, // nose offset from the face centre (share of the face width) still counted as looking straight
    turned: 0.18, // nose offset that counts as a head turn
    eyesClosed: 0.45, // eyeBlink blendshape: eyes counted as closed for "open your eyes"
    blinkClosed: 0.5, // eyes closed during the blink action
    blinkOpen: 0.25, // eyes open again after it
    mouthOpen: 0.5, // jawOpen blendshape that counts as an open mouth
    mouthClosed: 0.2, // mouth closed again
    neutral: 0.2, // mouthSmile blendshape below this counts as a relaxed face
    smile: 0.5, // mouthSmile blendshape above this counts as a smile
    dark: 60, // average brightness 0–255
    lostMs: 1000, // face gone (or a second face) this long: start again
    moves: 3, // head or mouth moves asked per attempt (plus one blink)
    restarts: 2, // restarts allowed before the camera has to be closed and opened again
};

export const ACTIONS = {
    blink: 'Blink your eyes',
    left: 'Slowly turn your head to the left',
    right: 'Slowly turn your head to the right',
    mouth: 'Open your mouth, then close it',
};

/** Three random moves (repeats allowed) with a blink at a random place, from the browser's secure random numbers. */
export function randomOrder() {
    const moves = ['left', 'right', 'mouth'];
    const random = new Uint32Array(LIMITS.moves + 1);
    crypto.getRandomValues(random);
    const order = Array.from({ length: LIMITS.moves }, (_, i) => moves[random[i] % moves.length]);
    order.splice(random[LIMITS.moves] % (LIMITS.moves + 1), 0, 'blink');

    return order;
}

/** A new selfie attempt: random actions and nothing done yet. */
export function createSession(order = randomOrder(), restarts = 0) {
    return { order, done: 0, restarts, blocked: false, eyesClosedSeen: false, mouthOpenSeen: false, neutralSeen: false, needStraight: false, lostSince: null };
}

/** Where a point of the camera frame appears in the (mirrored, object-cover) camera box, 0–1. */
function toBox(point, frame) {
    const scale = Math.max(frame.boxWidth / frame.videoWidth, frame.boxHeight / frame.videoHeight);
    const left = (frame.boxWidth - frame.videoWidth * scale) / 2;
    const top = (frame.boxHeight - frame.videoHeight * scale) / 2;

    return {
        x: 1 - (point.x * frame.videoWidth * scale + left) / frame.boxWidth,
        y: (point.y * frame.videoHeight * scale + top) / frame.boxHeight,
    };
}

function blendshape(result, name) {
    return result.faceBlendshapes?.[0]?.categories.find((category) => category.categoryName === name)?.score ?? 0;
}

/**
 * Looks at one detection result, moves the session on, and says what the customer should do.
 *
 * @param {object} result FaceLandmarker result for the frame
 * @param {{ videoWidth: number, videoHeight: number, boxWidth: number, boxHeight: number, light: number, now: number }} frame
 * @param {ReturnType<typeof createSession>} session changed in place; given new actions on a restart
 * @returns {{ ok: boolean, message: string, cue: string, step: number, steps: number, restarted: boolean, blocked: boolean, quality: { centre: number, eyes: number, smile: number } | null }}
 */
export function assessFace(result, frame, session) {
    const steps = session.order.length + 1;
    const answer = (message, cue, extra = {}) => ({
        ok: false,
        message,
        cue,
        step: Math.min(session.done + 1, steps),
        steps,
        restarted: false,
        blocked: session.blocked,
        quality: null,
        ...extra,
    });

    /** Starts again with new actions, or blocks this attempt after too many restarts. */
    const restart = (message) => {
        if (session.restarts >= LIMITS.restarts) {
            session.blocked = true;

            return answer('Too many tries. Close this window and start again', 'blocked');
        }

        Object.assign(session, createSession(randomOrder(), session.restarts + 1));

        return answer(message, 'restart', { restarted: true });
    };

    if (session.blocked) {
        return answer('Too many tries. Close this window and start again', 'blocked');
    }

    const faces = result.faceLandmarks ?? [];
    const started = session.done > 0 || session.eyesClosedSeen || session.mouthOpenSeen;

    if (faces.length !== 1) {
        const message = faces.length ? 'Only one person may be in the picture' : 'Place your face inside the oval';

        // Started actions are only kept while the same single face stays in view.
        if (started) {
            session.lostSince ??= frame.now;

            if (frame.now - session.lostSince > LIMITS.lostMs) {
                return restart(message);
            }
        }

        return answer(message, faces.length ? 'one' : 'place');
    }

    session.lostSince = null;

    if (frame.light < LIMITS.dark) {
        return answer('Find more light: face a window or a lamp', 'light');
    }

    const points = faces[0].map((point) => toBox(point, frame));
    const xs = points.map((point) => point.x);
    const ys = points.map((point) => point.y);
    const box = { left: Math.min(...xs), right: Math.max(...xs), top: Math.min(...ys), bottom: Math.max(...ys) };
    const centre = { x: (box.left + box.right) / 2, y: (box.top + box.bottom) / 2 };
    const fill = (box.bottom - box.top) / OVAL.height;
    const action = session.order[session.done] ?? null;
    const offCentre = action === 'left' || action === 'right' ? LIMITS.offCentreTurning : LIMITS.offCentre;

    if (fill < LIMITS.minFill) {
        return answer('Come a little closer', 'closer');
    }

    if (fill > LIMITS.maxFill) {
        return answer('Move back a little', 'back');
    }

    // The preview is mirrored, so "left" and "right" match what the customer sees.
    if (centre.x < OVAL.x - offCentre) {
        return answer('Move a little to the right', 'move-right');
    }

    if (centre.x > OVAL.x + offCentre) {
        return answer('Move a little to the left', 'move-left');
    }

    if (centre.y < OVAL.y - offCentre) {
        return answer('Move a little down', 'move-down');
    }

    if (centre.y > OVAL.y + offCentre) {
        return answer('Move a little up', 'move-up');
    }

    // Negative: the nose points to the customer's left (screen left in the mirrored preview).
    const turn = (points[1].x - centre.x) / (box.right - box.left);
    const eyesClosed = (blendshape(result, 'eyeBlinkLeft') + blendshape(result, 'eyeBlinkRight')) / 2;
    const smile = (blendshape(result, 'mouthSmileLeft') + blendshape(result, 'mouthSmileRight')) / 2;
    const jaw = blendshape(result, 'jawOpen');

    if (smile < LIMITS.neutral) {
        session.neutralSeen = true;
    }

    if (action) {
        // After a head turn the customer looks straight again before the next action.
        if (session.needStraight) {
            if (Math.abs(turn) > LIMITS.straight) {
                return answer('Now look straight at the camera', 'straight');
            }

            session.needStraight = false;
        }

        // A move that was not asked for: blinking is natural and never counts as wrong.
        const moves = { left: turn < -LIMITS.turned, right: turn > LIMITS.turned, mouth: jaw > LIMITS.mouthOpen };
        const wrongMove = Object.entries(moves).some(([move, made]) => made && move !== action);

        if (wrongMove) {
            return restart('That was not the move we asked for. Let’s start again');
        }

        if (action === 'blink') {
            if (eyesClosed > LIMITS.blinkClosed) {
                session.eyesClosedSeen = true;
            } else if (session.eyesClosedSeen && eyesClosed < LIMITS.blinkOpen) {
                session.done++;
                session.eyesClosedSeen = false;
            }

            return answer(ACTIONS.blink, 'blink');
        }

        if (action === 'mouth') {
            if (jaw > LIMITS.mouthOpen) {
                session.mouthOpenSeen = true;
            } else if (session.mouthOpenSeen && jaw < LIMITS.mouthClosed) {
                session.done++;
                session.mouthOpenSeen = false;
            }

            return answer(session.order[session.done - 1] === 'mouth' ? `${ACTIONS.mouth} again` : ACTIONS.mouth, 'mouth');
        }

        if (moves[action]) {
            session.done++;
            session.needStraight = true;

            return answer('Now look straight at the camera', 'straight');
        }

        return answer(session.order[session.done - 1] === action ? `${ACTIONS[action]} again` : ACTIONS[action], action);
    }

    // All actions done: the photo itself.
    if (Math.abs(turn) > LIMITS.straight) {
        return answer('Now look straight at the camera', 'straight');
    }

    if (eyesClosed > LIMITS.eyesClosed) {
        return answer('Open your eyes', 'eyes');
    }

    // A live person can change expression on request; a printed photo cannot.
    if (!session.neutralSeen) {
        return answer('Relax your face for a moment', 'relax');
    }

    if (smile < LIMITS.smile) {
        return answer('Now smile', 'smile');
    }

    const distance = Math.hypot(centre.x - OVAL.x, centre.y - OVAL.y);

    return {
        ok: true,
        message: 'Hold still…',
        cue: 'hold',
        step: steps,
        steps,
        restarted: false,
        blocked: false,
        quality: { centre: 1 - distance / LIMITS.offCentre, eyes: 1 - eyesClosed, smile },
    };
}
