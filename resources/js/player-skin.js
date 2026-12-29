/*
 | Aspecto y posición del reproductor: color o imagen de la barra de
 | progreso, grosor, transparencia y opacidad, dónde está en la pantalla y
 | si está minimizado.
 |
 | Como el fondo, se guarda en este navegador: los ajustes en localStorage y
 | la imagen de la barra en IndexedDB. No ocupa espacio en el servidor.
 */

const SETTINGS_KEY = 'onda:player-skin';
const DB_NAME = 'onda-player-skin-v1';
const STORE = 'media';
/** Imágenes propias: la de la barra de progreso y la del fondo del reproductor. */
const IMAGE_KEYS = { seek: 'seek-image', panel: 'panel-image' };
const IMAGE_SIDE = 1600;

export const DEFAULTS = Object.freeze({
    /** theme = color del tema · color = color propio · image = imagen propia */
    fill: 'theme',
    color: '#1ed760',
    /** Grosor de la barra de progreso, en píxeles. */
    height: 4,
    /** Cuánto se ve la parte que falta por sonar (0-100). */
    track: 22,
    /** Transparencia del panel: 0 = sólido, 100 = cristal. null = la del tema. */
    glass: null,
    /** Opacidad de todo el reproductor (20-100). */
    opacity: 100,
    /** Fondo del reproductor: theme = el del tema · color · image. */
    panelFill: 'theme',
    panelColor: '#0a0a0a',
    /** Giro de tono del fondo, en grados (-180 a 180). */
    panelHue: 0,
    /** Brillo del fondo (30-130 %): bájalo si la imagen no deja leer. */
    panelBrightness: 100,
    /** Botones de reproducir: song = colores de la portada · color = uno propio. */
    buttonFill: 'song',
    buttonColor: '#1ed760',
    buttonHue: 0,
    /** Cuánto color llevan los botones de cristal (10-95 %). */
    buttonStrength: 58,
    /** Color del progreso dentro del reproductor minimizado. */
    miniColor: '#ff4d8d',
    /** docked = abajo de lado a lado · floating = movido · mini = círculo */
    layout: 'docked',
    position: null,
    miniPosition: null,
});

export class SkinError extends Error {}

const root = document.documentElement;
const clamp = (value, min, max) => Math.max(min, Math.min(max, value));
const isColor = (value) => typeof value === 'string' && /^#[0-9a-f]{6}$/i.test(value);
const isPoint = (value) => value && Number.isFinite(value.x) && Number.isFinite(value.y);

/** @type {{ seek: string|null, panel: string|null }} direcciones blob: de las imágenes guardadas */
const images = { seek: null, panel: null };
/** ¿El fondo del reproductor es un video (en vez de una imagen)? */
let panelIsVideo = false;

/* ---------- Ajustes ---------- */

function sanitize(raw) {
    const value = { ...DEFAULTS, ...(raw && typeof raw === 'object' ? raw : {}) };

    return {
        fill: ['theme', 'color', 'image'].includes(value.fill) ? value.fill : DEFAULTS.fill,
        color: isColor(value.color) ? value.color : DEFAULTS.color,
        height: clamp(Math.round(Number(value.height)) || DEFAULTS.height, 2, 16),
        track: clamp(Math.round(Number(value.track)), 0, 100) || 0,
        glass: value.glass === null || value.glass === '' ? null : clamp(Math.round(Number(value.glass)) || 0, 0, 100),
        opacity: clamp(Math.round(Number(value.opacity)) || DEFAULTS.opacity, 20, 100),
        miniColor: isColor(value.miniColor) ? value.miniColor : DEFAULTS.miniColor,
        panelFill: ['theme', 'color', 'image'].includes(value.panelFill) ? value.panelFill : DEFAULTS.panelFill,
        panelColor: isColor(value.panelColor) ? value.panelColor : DEFAULTS.panelColor,
        panelHue: clamp(Math.round(Number(value.panelHue)) || 0, -180, 180),
        panelBrightness: clamp(Math.round(Number(value.panelBrightness)) || DEFAULTS.panelBrightness, 30, 130),
        buttonFill: ['song', 'color'].includes(value.buttonFill) ? value.buttonFill : DEFAULTS.buttonFill,
        buttonColor: isColor(value.buttonColor) ? value.buttonColor : DEFAULTS.buttonColor,
        buttonHue: clamp(Math.round(Number(value.buttonHue)) || 0, -180, 180),
        buttonStrength: clamp(Math.round(Number(value.buttonStrength)) || DEFAULTS.buttonStrength, 10, 95),
        layout: ['docked', 'floating', 'mini'].includes(value.layout) ? value.layout : DEFAULTS.layout,
        position: isPoint(value.position) ? { x: value.position.x, y: value.position.y } : null,
        miniPosition: isPoint(value.miniPosition) ? { x: value.miniPosition.x, y: value.miniPosition.y } : null,
    };
}

export function get() {
    try {
        return sanitize(JSON.parse(localStorage.getItem(SETTINGS_KEY)));
    } catch {
        return sanitize(null);
    }
}

function write(settings) {
    try {
        localStorage.setItem(SETTINGS_KEY, JSON.stringify(settings));
    } catch {
        // Almacenamiento bloqueado: el cambio se ve, pero no se recuerda al recargar.
    }
}

/** Cambia uno o varios ajustes, los aplica y avisa a quien escuche. */
export function save(change) {
    const settings = sanitize({ ...get(), ...change });

    write(settings);
    apply(settings);

    return settings;
}

/** Vuelve al aspecto de serie; la imagen se borra y la posición se olvida. */
export async function reset() {
    await clearImage('seek');
    await clearImage('panel');
    write(sanitize(null));
    apply(sanitize(null));

    return get();
}

/* ---------- Imagen de la barra ---------- */

function openDb() {
    return new Promise((resolve, reject) => {
        if (!('indexedDB' in window)) return reject(new SkinError('Este navegador no permite guardar la imagen.'));

        const request = indexedDB.open(DB_NAME, 1);
        request.onupgradeneeded = () => request.result.createObjectStore(STORE);
        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
}

async function transact(mode, run) {
    const db = await openDb();

    try {
        return await new Promise((resolve, reject) => {
            const tx = db.transaction(STORE, mode);
            const request = run(tx.objectStore(STORE));
            tx.oncomplete = () => resolve(request?.result ?? null);
            tx.onerror = () => reject(tx.error);
            tx.onabort = () => reject(tx.error);
        });
    } finally {
        db.close();
    }
}

async function shrink(file) {
    let bitmap;
    try {
        bitmap = await createImageBitmap(file);
    } catch {
        throw new SkinError('No se pudo leer esa imagen. Prueba con una JPG, PNG o WebP.');
    }

    const scale = Math.min(1, IMAGE_SIDE / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close?.();

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.88));
    if (!blob) throw new SkinError('No se pudo preparar esa imagen. Prueba con otra.');

    return blob;
}

function showImage(slot, blob) {
    if (images[slot]) URL.revokeObjectURL(images[slot]);
    images[slot] = blob ? URL.createObjectURL(blob) : null;
    if (slot === 'panel') panelIsVideo = Boolean(blob?.type?.startsWith('video/'));
}

/** Los videos del reproductor se guardan tal cual: un bucle corto y ligero. */
const PANEL_VIDEO_BYTES = 30 * 1024 * 1024;

/** Ajuste que dice si se usa cada imagen: la barra (fill) o el fondo (panelFill). */
const FILL_SETTING = { seek: 'fill', panel: 'panelFill' };

/** Usa la imagen en la barra de progreso (slot «seek») o de fondo del reproductor («panel»). */
export async function setImage(file, slot = 'seek') {
    if (!IMAGE_KEYS[slot]) throw new SkinError('No se puede poner una imagen ahí.');
    const isVideo = slot === 'panel' && file?.type?.startsWith('video/');

    if (!isVideo && !file?.type?.startsWith('image/')) {
        throw new SkinError(slot === 'panel' ? 'Elige una imagen, un GIF o un video (MP4 o WebM).' : 'Elige una imagen (JPG, PNG, WebP o GIF).');
    }

    if (isVideo && file.size > PANEL_VIDEO_BYTES) {
        throw new SkinError(`Ese video pesa ${(file.size / 1024 / 1024).toFixed(1)} MB. Usa uno ligero, de hasta 30 MB.`);
    }

    const blob = isVideo || (file.type === 'image/gif' && file.size <= 8 * 1024 * 1024) ? file : await shrink(file);

    try {
        await transact('readwrite', (store) => store.put(blob, IMAGE_KEYS[slot]));
    } catch {
        throw new SkinError('Este navegador no ha podido guardar la imagen. Prueba con una más ligera.');
    }

    showImage(slot, blob);

    return save({ [FILL_SETTING[slot]]: 'image' });
}

export async function clearImage(slot = 'seek') {
    try {
        await transact('readwrite', (store) => store.delete(IMAGE_KEYS[slot]));
    } catch {}

    showImage(slot, null);

    const settings = get();
    if (settings[FILL_SETTING[slot]] === 'image') return save({ [FILL_SETTING[slot]]: 'theme' });

    apply(settings);

    return settings;
}

export const image = (slot = 'seek') => images[slot] ?? null;
export const panelVideo = () => (panelIsVideo ? images.panel : null);

/* ---------- Pintado ---------- */

function apply(settings = get()) {
    const fill = settings.fill === 'image' && images.seek
        ? `url("${images.seek}") center / cover no-repeat`
        : settings.fill === 'color'
            ? settings.color
            : '';

    const panel = settings.panelFill === 'image' && images.panel
        ? (panelIsVideo ? 'transparent' : `url("${images.panel}") center / cover no-repeat`)
        : settings.panelFill === 'color'
            ? settings.panelColor
            : '';
    const customButtons = settings.buttonFill === 'color';

    const vars = {
        '--player-bg': panel,
        '--player-hue': `${settings.panelHue}deg`,
        '--player-brightness': (settings.panelBrightness / 100).toFixed(2),
        '--btn-color': customButtons ? settings.buttonColor : '',
        '--btn-hue': `${settings.buttonHue}deg`,
        '--btn-strength': `${settings.buttonStrength}%`,
        '--seek-fill': fill,
        '--seek-height': `${settings.height}px`,
        '--seek-track': `${settings.track}%`,
        '--player-opacity': (settings.opacity / 100).toFixed(2),
        '--mini-accent': settings.miniColor,
        '--player-glass': settings.glass === null ? '' : (settings.glass / 100).toFixed(2),
    };

    for (const [name, value] of Object.entries(vars)) {
        value === '' ? root.style.removeProperty(name) : root.style.setProperty(name, value);
    }

    root.dataset.playerGlass = settings.glass === null ? 'theme' : 'custom';
    root.dataset.playerPanel = panel === '' ? 'theme' : 'custom';
    root.dataset.playerPanelVideo = String(settings.panelFill === 'image' && panelIsVideo);
    root.dataset.playerButtons = customButtons
        ? 'color'
        : settings.buttonHue !== 0 || settings.buttonStrength !== DEFAULTS.buttonStrength ? 'tuned' : 'song';

    window.dispatchEvent(new CustomEvent('onda:player-skin-changed', { detail: { ...settings, image: images.seek, panelImage: images.panel, panelVideo: panelIsVideo && settings.panelFill === 'image' ? images.panel : null, panelIsVideo } }));
}

/* ---------- Arranque ---------- */

export async function boot() {
    window.OndaPlayerSkin = { get, save, reset, setImage, clearImage, image, panelVideo, DEFAULTS };

    apply();

    for (const slot of Object.keys(IMAGE_KEYS)) {
        try {
            const blob = await transact('readonly', (store) => store.get(IMAGE_KEYS[slot]));
            if (blob) showImage(slot, blob);
        } catch {}
    }

    if (images.seek || images.panel) apply();
}
