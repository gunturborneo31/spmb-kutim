import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

/** Map centre when nothing is chosen yet: Sangatta, Kabupaten Kutai Timur. */
const DEFAULT_CENTER = [0.5, 117.55];

const pin = (color) =>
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
        map: null,
        marker: null,

        init() {
            const home = config.latitude !== null && config.longitude !== null ? [config.latitude, config.longitude] : null;
            const firstSchool = (config.schools ?? [])[0];
            const center = home ?? (firstSchool ? [firstSchool.latitude, firstSchool.longitude] : DEFAULT_CENTER);

            this.map = L.map(this.$refs.map).setView(center, home ? 15 : 12);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap',
            }).addTo(this.map);

            for (const school of config.schools ?? []) {
                L.marker([school.latitude, school.longitude], { icon: pin('#0f766e') }).addTo(this.map).bindTooltip(school.name);

                if (school.radius) {
                    L.circle([school.latitude, school.longitude], { radius: school.radius, color: '#0f766e', weight: 1, fillOpacity: 0.06 }).addTo(this.map);
                }
            }

            if (home) {
                this.place(home[0], home[1], false);
            }

            this.map.on('click', (event) => this.place(event.latlng.lat, event.latlng.lng));
        },

        place(latitude, longitude, sync = true) {
            if (this.marker === null) {
                this.marker = L.marker([latitude, longitude], { icon: pin('#dc2626'), draggable: true }).addTo(this.map);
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
            }
        },

        useMyLocation() {
            if (!navigator.geolocation) {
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
            this.map?.remove();
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('locationPicker', locationPicker);
});
