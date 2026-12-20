/** Map centre when nothing is chosen yet: Sangatta, Kabupaten Kutai Timur. */
const DEFAULT_CENTER = [0.5, 117.55];

/**
 * Leaflet is only needed on the address step, so it is downloaded on first
 * use instead of with every page. This keeps pages light on slow connections.
 *
 * @returns {Promise<typeof import('leaflet')>}
 */
let leafletPromise = null;
const loadLeaflet = () => {
    leafletPromise ??= Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]).then(([module]) => module.default ?? module);

    return leafletPromise;
};

const pin = (L, color) =>
    L.divIcon({
        className: '',
        html: `<span style="display:block;width:22px;height:22px;border-radius:9999px;background:${color};border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4)"></span>`,
        iconSize: [22, 22],
        iconAnchor: [11, 11],
    });

/**
 * Home location picker for the registration form. Tapping the map or
 * dragging the pin sets $wire.latitude / $wire.longitude. Chosen schools
 * (with their zone radius) are shown for reference.
 *
 * @param {{latitude: ?number, longitude: ?number, schools: Array<{name: string, latitude: number, longitude: number, radius: ?number}>}} config
 */
function locationPicker(config) {
    return {
        label: '',
        loading: true,
        failed: false,
        L: null,
        map: null,
        marker: null,

        async init() {
            try {
                this.L = await loadLeaflet();
            } catch {
                this.loading = false;
                this.failed = true;

                return;
            }

            const L = this.L;
            const home = config.latitude !== null && config.longitude !== null ? [config.latitude, config.longitude] : null;
            const firstSchool = (config.schools ?? [])[0];
            const center = home ?? (firstSchool ? [firstSchool.latitude, firstSchool.longitude] : DEFAULT_CENTER);

            this.map = L.map(this.$refs.map).setView(center, home ? 15 : 12);
            this.loading = false;

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(this.map);

            for (const school of config.schools ?? []) {
                L.marker([school.latitude, school.longitude], { icon: pin(L, '#0f766e') }).addTo(this.map).bindTooltip(school.name);

                if (school.radius) {
                    L.circle([school.latitude, school.longitude], { radius: school.radius, color: '#0f766e', weight: 1, fillOpacity: 0.06 }).addTo(this.map);
                }
            }

            if (home) {
                this.place(home[0], home[1], false);
            }

            this.map.on('click', (event) => this.place(event.latlng.lat, event.latlng.lng));

            this.onDraftRestored = (event) => {
                const latitude = Number.parseFloat(event.detail.latitude);
                const longitude = Number.parseFloat(event.detail.longitude);

                if (Number.isFinite(latitude) && Number.isFinite(longitude)) {
                    this.place(latitude, longitude, false);
                    this.map.setView([latitude, longitude], 15);
                }
            };
            window.addEventListener('draft-restored', this.onDraftRestored);
        },

        place(latitude, longitude, sync = true) {
            if (this.map === null) {
                return;
            }

            if (this.marker === null) {
                this.marker = this.L.marker([latitude, longitude], { icon: pin(this.L, '#dc2626'), draggable: true }).addTo(this.map);
                this.marker.on('dragend', () => {
                    const position = this.marker.getLatLng();
                    this.place(position.lat, position.lng);
                });
            } else {
                this.marker.setLatLng([latitude, longitude]);
            }

            this.label = `${latitude.toFixed(6)}, ${longitude.toFixed(6)}`;

            if (sync) {
                this.$wire.latitude = latitude.toFixed(7);
                this.$wire.longitude = longitude.toFixed(7);
                this.$el.dispatchEvent(new CustomEvent('draft-changed', { bubbles: true }));
            }
        },

        useMyLocation() {
            if (!navigator.geolocation || this.map === null) {
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    this.place(position.coords.latitude, position.coords.longitude);
                    this.map.setView([position.coords.latitude, position.coords.longitude], 16);
                },
                () => {},
                { enableHighAccuracy: true, timeout: 15000 },
            );
        },

        destroy() {
            window.removeEventListener('draft-restored', this.onDraftRestored);
            this.map?.remove();
        },
    };
}

/** Longest side of a photo after shrinking; the server uses the same limit. */
const PHOTO_MAX_DIMENSION = 1600;

const loadImage = (file) =>
    new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => {
            URL.revokeObjectURL(url);
            resolve(image);
        };
        image.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('unreadable image'));
        };
        image.src = url;
    });

/**
 * Shrink a phone photo to at most PHOTO_MAX_DIMENSION pixels and re-encode
 * it as JPEG, so a 5 MB camera picture uploads as a few hundred KB. The
 * browser also applies the photo's rotation while drawing. Anything that is
 * not an image, or that the browser cannot read, is returned unchanged.
 *
 * @param {File} file
 * @returns {Promise<File>}
 */
async function shrinkPhoto(file) {
    if (!file.type.startsWith('image/') || (file.type === 'image/jpeg' && file.size <= 300 * 1024)) {
        return file;
    }

    try {
        const image = await loadImage(file);
        const scale = Math.min(1, PHOTO_MAX_DIMENSION / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));

        const context = canvas.getContext('2d');
        context.fillStyle = '#fff';
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(image, 0, 0, canvas.width, canvas.height);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));

        if (!blob || blob.size >= file.size) {
            return file;
        }

        return new File([blob], `${file.name.replace(/\.[^.]+$/, '')}.jpg`, { type: 'image/jpeg', lastModified: Date.now() });
    } catch {
        return file;
    }
}

/**
 * File picker that shrinks photos before handing them to Livewire, with
 * upload progress.
 *
 * @param {string} property Livewire property the file is uploaded to.
 */
function compressedUpload(property) {
    return {
        busy: false,
        progress: 0,
        status: '',
        failed: '',

        async pick(event) {
            const input = event.target;
            const original = input.files?.[0];

            if (!original) {
                return;
            }

            this.failed = '';
            this.busy = true;
            this.progress = 0;
            this.status = original.type.startsWith('image/') ? 'Memperkecil foto…' : 'Menyiapkan…';

            const file = await shrinkPhoto(original);
            this.status = 'Mengunggah… 0%';

            this.$wire.$upload(
                property,
                file,
                () => {
                    this.busy = false;
                    input.value = '';
                },
                () => {
                    this.busy = false;
                    this.failed = 'Gagal mengunggah. Periksa ukuran file dan sinyal internet, lalu coba lagi.';
                    input.value = '';
                },
                (progressEvent) => {
                    this.progress = progressEvent.detail.progress;
                    this.status = `Mengunggah… ${progressEvent.detail.progress}%`;
                },
            );
        },
    };
}

const DRAFT_PREFIX = 'spmb-draft:';
const DRAFT_LIFETIME = 7 * 24 * 60 * 60 * 1000;

const storage = {
    read(key) {
        try {
            return JSON.parse(window.localStorage.getItem(key) ?? 'null');
        } catch {
            return null;
        }
    },
    write(key, value) {
        try {
            window.localStorage.setItem(key, JSON.stringify(value));
        } catch {
            // Storage full or blocked: the form still works, only without a draft.
        }
    },
    remove(key) {
        try {
            window.localStorage.removeItem(key);
        } catch {
            // Ignore blocked storage.
        }
    },
    clearDrafts() {
        try {
            Object.keys(window.localStorage)
                .filter((key) => key.startsWith(DRAFT_PREFIX))
                .forEach((key) => window.localStorage.removeItem(key));
        } catch {
            // Ignore blocked storage.
        }
    },
};

/**
 * Keeps what the applicant has typed in a form step on this device until it
 * is saved, so a dropped connection or a closed tab does not lose it. When the
 * step opens with values that differ from the saved draft, the applicant is
 * offered to restore the draft. Drafts expire after seven days and are
 * cleared on logout.
 *
 * @param {string} key Unique per applicant; the step is added from the URL.
 * @param {string[]} extraFields Properties set by script (such as the map point) to keep too.
 */
function formDraft(key, extraFields = []) {
    return {
        key: `${DRAFT_PREFIX}${key}:${new URLSearchParams(window.location.search).get('langkah') ?? ''}`,
        form: null,
        initial: {},
        restorable: null,

        init() {
            this.form = this.$el.closest('form');

            if (this.form === null) {
                return;
            }

            this.initial = this.values();
            const draft = storage.read(this.key);

            if (draft !== null) {
                if (Date.now() - draft.savedAt > DRAFT_LIFETIME || this.sameAsServer(draft.values)) {
                    storage.remove(this.key);
                } else {
                    this.restorable = draft;
                }
            }

            let timer = null;
            const remember = () => {
                clearTimeout(timer);
                timer = setTimeout(() => this.remember(), 500);
            };

            this.form.addEventListener('input', remember);
            this.form.addEventListener('change', remember);
            this.form.addEventListener('draft-changed', remember);
        },

        fields() {
            const names = new Set(extraFields);

            for (const element of this.form.querySelectorAll('input, select, textarea')) {
                if (element.type === 'file' || element.type === 'password') {
                    continue;
                }

                for (const attribute of element.attributes) {
                    if (attribute.name.startsWith('wire:model')) {
                        names.add(attribute.value);
                    }
                }
            }

            return [...names];
        },

        values() {
            return Object.fromEntries(this.fields().map((name) => [name, this.$wire.$get(name)]));
        },

        sameAsServer(values) {
            return Object.entries(values).every(([name, value]) => JSON.stringify(this.initial[name]) === JSON.stringify(value));
        },

        remember() {
            const values = this.values();

            if (this.sameAsServer(values)) {
                storage.remove(this.key);

                return;
            }

            storage.write(this.key, { savedAt: Date.now(), values });
            this.restorable = null;
        },

        savedAtLabel() {
            return this.restorable ? new Date(this.restorable.savedAt).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) : '';
        },

        restore() {
            const values = this.restorable?.values ?? {};

            for (const [name, value] of Object.entries(values)) {
                this.$wire.$set(name, value, false);
            }

            // Re-render so choices that depend on restored values (such as the
            // villages of a kecamatan) are up to date.
            this.$wire.$commit();
            window.dispatchEvent(new CustomEvent('draft-restored', { detail: values }));
            this.restorable = null;
        },

        discard() {
            storage.remove(this.key);
            this.restorable = null;
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('locationPicker', locationPicker);
    window.Alpine.data('compressedUpload', compressedUpload);
    window.Alpine.data('formDraft', formDraft);
});

// Drafts may hold personal data: remove them when someone signs out, for
// example on a shared computer at a help desk.
document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement && new URL(event.target.action, window.location.href).pathname === '/logout') {
        storage.clearDrafts();
    }
});
