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
const IMAGE_KEY = 'seek-image';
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

let imageUrl = null;
let hasImage = false;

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
    await clearImage();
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

function showImage(blob) {
    if (imageUrl) URL.revokeObjectURL(imageUrl);
    imageUrl = blob ? URL.createObjectURL(blob) : null;
    hasImage = Boolean(blob);
}

/** Usa la imagen como relleno de la barra de progreso. */
export async function setImage(file) {
    if (!file?.type?.startsWith('image/')) throw new SkinError('Elige una imagen (JPG, PNG, WebP o GIF).');

    const blob = file.type === 'image/gif' && file.size <= 8 * 1024 * 1024 ? file : await shrink(file);

    try {
        await transact('readwrite', (store) => store.put(blob, IMAGE_KEY));
    } catch {
        throw new SkinError('Este navegador no ha podido guardar la imagen. Prueba con una más ligera.');
    }

    showImage(blob);

    return save({ fill: 'image' });
}

export async function clearImage() {
    try {
        await transact('readwrite', (store) => store.delete(IMAGE_KEY));
    } catch {}

    showImage(null);

    const settings = get();
    if (settings.fill === 'image') return save({ fill: 'theme' });

    apply(settings);

    return settings;
}

export const image = () => imageUrl;

/* ---------- Pintado ---------- */

function apply(settings = get()) {
    const fill = settings.fill === 'image' && hasImage
        ? `url("${imageUrl}") center / cover no-repeat`
        : settings.fill === 'color'
            ? settings.color
            : '';

    const vars = {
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

    window.dispatchEvent(new CustomEvent('onda:player-skin-changed', { detail: { ...settings, image: imageUrl } }));
}

/* ---------- Arranque ---------- */

export async function boot() {
    window.OndaPlayerSkin = { get, save, reset, setImage, clearImage, image, DEFAULTS };

    apply();

    try {
        const blob = await transact('readonly', (store) => store.get(IMAGE_KEY));
        if (blob) {
            showImage(blob);
            apply();
        }
    } catch {}
}
