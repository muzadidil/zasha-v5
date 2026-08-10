/**
 * Alpine component handler untuk <x-alamat-input>.
 *
 * Tanggung jawab:
 *  - Autocomplete via /api/places/autocomplete (debounced)
 *  - Detail place via /api/places/details (isi lat/lng saat user pilih saran)
 *  - Modal map: load Maps JavaScript API on-demand, klik/drag marker untuk pin,
 *    reverse geocode lewat /api/places/reverse untuk dapat formatted address.
 *
 * Session token (UUID v4) di-share antara autocomplete → details supaya Google
 * bundle jadi 1 billing session. Reset ke UUID baru setelah user pilih saran.
 *
 * API key Maps JavaScript di-load dari `window.GOOGLE_MAPS_KEY` (di-set di
 * layouts.pelanggan). Keynya di-restrict by HTTP referrer di Cloud Console.
 *
 * Catatan: file ini adalah SUMBER kebenaran. Diembed di blade component
 * <x-alamat-input> via @push('scripts') karena project belum pakai Vite
 * untuk asset bundling.
 */
window.alamatInput = function (config) {
    return {
        // Nama field — dipakai sebagai value [data-map-container="..."] selector
        // supaya kalau component dipakai beberapa kali di satu halaman, masing-
        // masing instance bisa cari container map miliknya sendiri.
        name: config.name || 'alamat',

        address: config.initialAddress || '',
        lat: config.initialLat || '',
        lng: config.initialLng || '',
        predictions: [],
        showPredictions: false,
        loading: false,

        // Map modal state
        mapOpen: false,
        map: null,
        marker: null,
        pickedLat: null,
        pickedLng: null,
        pickedAddress: '',
        geocodingInProgress: false,

        // Search box DI DALAM modal map — terpisah dari address/predictions
        // (field utama di luar modal) supaya tidak saling menimpa state.
        // Menyamakan alur dengan Flutter GooglePickupMapPickerScreen (cari +
        // peta jadi 1 layar), sementara field utama tetap berfungsi normal
        // untuk user yang tidak pernah buka modal sama sekali.
        mapQuery: '',
        mapPredictions: [],
        showMapPredictions: false,
        mapLoading: false,

        sessionToken: null,

        init() {
            this.sessionToken = this.generateSessionToken();
        },

        async fetchPredictions() {
            if (this.address.length < 3) {
                this.predictions = [];
                this.showPredictions = false;
                return;
            }
            this.loading = true;
            try {
                const url = `/api/places/autocomplete?q=${encodeURIComponent(this.address)}&session=${this.sessionToken}`;
                const r = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                const j = await r.json();
                this.predictions = j.predictions || [];
                this.showPredictions = this.predictions.length > 0;
            } catch (e) {
                console.error('Places autocomplete error', e);
                this.predictions = [];
                this.showPredictions = false;
            } finally {
                this.loading = false;
            }
        },

        async selectPrediction(pred) {
            this.showPredictions = false;
            this.address = pred.description;
            this.loading = true;
            try {
                const url = `/api/places/details?place_id=${encodeURIComponent(pred.place_id)}&session=${this.sessionToken}`;
                const r = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                const j = await r.json();
                const loc = j.result?.geometry?.location;
                if (loc) {
                    this.lat = loc.lat;
                    this.lng = loc.lng;
                }
                // Reset session token — sesi berikut harus pakai UUID baru
                this.sessionToken = this.generateSessionToken();
            } catch (e) {
                console.error('Places details error', e);
            } finally {
                this.loading = false;
            }
        },

        async fetchMapPredictions() {
            if (this.mapQuery.length < 3) {
                this.mapPredictions = [];
                this.showMapPredictions = false;
                return;
            }
            this.mapLoading = true;
            try {
                const url = `/api/places/autocomplete?q=${encodeURIComponent(this.mapQuery)}&session=${this.sessionToken}`;
                const r = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                const j = await r.json();
                this.mapPredictions = j.predictions || [];
                this.showMapPredictions = this.mapPredictions.length > 0;
            } catch (e) {
                console.error('Places autocomplete error (map modal)', e);
                this.mapPredictions = [];
                this.showMapPredictions = false;
            } finally {
                this.mapLoading = false;
            }
        },

        // Pilih saran di dalam modal → geser marker + re-center peta ke titik
        // itu (BEDA dari selectPrediction field utama, yang langsung isi
        // lat/lng form tanpa lewat map). Titik final tetap harus dikonfirmasi
        // via "Pakai Lokasi Ini" — konsisten dengan alur klik/drag pin biasa.
        async selectMapPrediction(pred) {
            this.showMapPredictions = false;
            this.mapQuery = pred.description;
            this.mapLoading = true;
            try {
                const url = `/api/places/details?place_id=${encodeURIComponent(pred.place_id)}&session=${this.sessionToken}`;
                const r = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!r.ok) throw new Error(`HTTP ${r.status}`);
                const j = await r.json();
                const loc = j.result?.geometry?.location;
                if (loc && this.map && this.marker) {
                    const pos = { lat: loc.lat, lng: loc.lng };
                    this.marker.setPosition(pos);
                    this.map.setCenter(pos);
                    this.map.setZoom(17);
                    this.pickedLat = loc.lat;
                    this.pickedLng = loc.lng;
                    this.reverseGeocode(loc.lat, loc.lng);
                }
                this.sessionToken = this.generateSessionToken();
            } catch (e) {
                console.error('Places details error (map modal)', e);
            } finally {
                this.mapLoading = false;
            }
        },

        async openMap() {
            this.mapOpen = true;
            this.mapQuery = '';
            this.mapPredictions = [];
            this.showMapPredictions = false;
            try {
                await this.loadMapsScript();

                // Tunggu Alpine render modal + dua paint cycle supaya container
                // sudah punya dimensi real (display: none -> visible -> layout).
                // new google.maps.Map() pada container 0x0 menghasilkan blank tile.
                await new Promise((resolve) => {
                    requestAnimationFrame(() => requestAnimationFrame(resolve));
                });

                this.initMap();

                // Defensive redraw — kalau modal animasi resize, panggil resize
                // event Google Maps supaya tile re-render dengan dimensi baru.
                if (this.map) {
                    google.maps.event.trigger(this.map, 'resize');
                    if (this.marker) {
                        this.map.setCenter(this.marker.getPosition());
                    }
                }
            } catch (e) {
                console.error('Map init error:', e);
                if (window.toast?.error) {
                    window.toast.error('Cek koneksi internet atau hubungi admin.', {
                        title: 'Gagal memuat peta',
                    });
                }
                this.mapOpen = false;
            }
        },

        closeMap() {
            this.mapOpen = false;
        },

        loadMapsScript() {
            return new Promise((resolve, reject) => {
                if (window.google?.maps) return resolve();

                const key = window.GOOGLE_MAPS_KEY;
                if (!key) {
                    console.error('GOOGLE_MAPS_KEY tidak terdefinisi di window. Cek config services.google_maps.key + .env');
                    return reject(new Error('Maps API key missing'));
                }

                // Reuse script tag kalau sudah ada (mencegah double-load saat
                // modal di-open ulang atau component dipakai beberapa kali).
                const existing = document.querySelector('script[data-google-maps]')
                    || document.querySelector('script[src*="maps.googleapis.com/maps/api/js"]');
                if (existing) {
                    if (window.google?.maps) return resolve();
                    existing.addEventListener('load', resolve);
                    existing.addEventListener('error', () => reject(new Error('Maps script failed to load')));
                    return;
                }

                const script = document.createElement('script');
                script.src = `https://maps.googleapis.com/maps/api/js?key=${key}&libraries=places&language=id&region=ID`;
                script.async = true;
                script.defer = true;
                script.dataset.googleMaps = '1';
                script.onload = resolve;
                script.onerror = () => {
                    console.error('Google Maps script gagal load. Kemungkinan: API key salah, referrer tidak di-whitelist, atau Maps JS API belum di-enable.');
                    reject(new Error('Maps script load failed'));
                };
                document.head.appendChild(script);
            });
        },

        initMap() {
            // Pakai document.querySelector dengan name-scoped attribute
            // (bukan this.$el.querySelector) — Alpine kadang teleport / re-parent
            // child element saat x-show transition, bikin $el.querySelector
            // return null. document level + value unik per instance lebih aman.
            const selector = `[data-map-container="${this.name}"]`;
            const container = document.querySelector(selector);

            if (!container) {
                console.error(`[alamat-input] Map container ${selector} tidak ditemukan di DOM`);
                return;
            }

            // Defensive: kalau flexbox sizing belum resolve dan offsetHeight masih
            // 0, force min-height 400px supaya map punya tile area untuk render.
            if (container.offsetHeight === 0) {
                console.warn('[alamat-input] Map container offsetHeight = 0, force min-height 400px');
                container.style.minHeight = '400px';
            }

            const hasInitial = this.lat && this.lng;
            const initialPos = hasInitial
                ? { lat: parseFloat(this.lat), lng: parseFloat(this.lng) }
                : { lat: -8.1844, lng: 113.6681 }; // Jember default

            this.map = new google.maps.Map(container, {
                center: initialPos,
                zoom: 15,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false,
                gestureHandling: 'greedy',
            });

            this.marker = new google.maps.Marker({
                position: initialPos,
                map: this.map,
                draggable: true,
            });

            if (hasInitial) {
                this.pickedLat = parseFloat(this.lat);
                this.pickedLng = parseFloat(this.lng);
                this.reverseGeocode(this.pickedLat, this.pickedLng);
            }

            this.map.addListener('click', (e) => {
                this.marker.setPosition(e.latLng);
                this.pickedLat = e.latLng.lat();
                this.pickedLng = e.latLng.lng();
                this.reverseGeocode(this.pickedLat, this.pickedLng);
            });

            this.marker.addListener('dragend', () => {
                const pos = this.marker.getPosition();
                this.pickedLat = pos.lat();
                this.pickedLng = pos.lng();
                this.reverseGeocode(this.pickedLat, this.pickedLng);
            });

            // Force redraw setelah 200ms — kasih waktu modal animasi (Alpine
            // x-transition.opacity ~150ms) + browser layout pass settle dulu
            // sebelum trigger resize. Tile re-fetch dengan dimensi container
            // yang sudah final.
            setTimeout(() => {
                if (this.map) {
                    google.maps.event.trigger(this.map, 'resize');
                    if (this.marker) {
                        this.map.setCenter(this.marker.getPosition());
                    } else {
                        this.map.setCenter(initialPos);
                    }
                }
            }, 200);
        },

        async reverseGeocode(lat, lng) {
            this.geocodingInProgress = true;
            this.pickedAddress = 'Memuat alamat...';
            const p = fetch(`/api/places/reverse?lat=${lat}&lng=${lng}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(async (r) => {
                    if (!r.ok) throw new Error(`HTTP ${r.status}`);
                    const j = await r.json();
                    this.pickedAddress = j.address || `Lokasi (${lat.toFixed(6)}, ${lng.toFixed(6)})`;
                })
                .catch((e) => {
                    console.error('Reverse geocode error', e);
                    this.pickedAddress = `Lokasi (${lat.toFixed(6)}, ${lng.toFixed(6)})`;
                })
                .finally(() => { this.geocodingInProgress = false; });
            this._geocodePromise = p;
            return p;
        },

        async confirmMapPick() {
            if (this.pickedLat == null || this.pickedLng == null) return;
            // Kalau geocoding masih jalan (user klik konfirmasi cepat), tunggu selesai dulu
            if (this._geocodePromise) await this._geocodePromise;
            this.lat = this.pickedLat;
            this.lng = this.pickedLng;
            this.address = (this.pickedAddress && this.pickedAddress !== 'Memuat alamat...')
                ? this.pickedAddress
                : `Lokasi (${this.pickedLat.toFixed(6)}, ${this.pickedLng.toFixed(6)})`;
            this.mapOpen = false;
        },

        /**
         * Sinkronkan ulang state dari luar (dipanggil parent via $refs saat
         * modal Edit dibuka untuk row yang berbeda). Component ini di-init
         * sekali oleh Alpine untuk seluruh lifetime modal (bukan re-mount
         * per row), jadi address/lat/lng harus di-reset manual di sini —
         * cukup assign property reactive, x-model input ikut update otomatis.
         */
        setAddress(address, lat, lng) {
            this.address = address || '';
            this.lat = lat || '';
            this.lng = lng || '';
            this.predictions = [];
            this.showPredictions = false;
        },

        generateSessionToken() {
            if (window.crypto?.randomUUID) {
                return window.crypto.randomUUID();
            }
            // Fallback untuk older browser
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
                const r = (Math.random() * 16) | 0;
                const v = c === 'x' ? r : (r & 0x3) | 0x8;
                return v.toString(16);
            });
        },
    };
};
