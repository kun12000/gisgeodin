<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>GEODIN GIS | Dashboard</title>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.16.0/dist/leaflet-geoman.css" />

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/@geoman-io/leaflet-geoman-free@2.16.0/dist/leaflet-geoman.min.js"></script>
    <script src="https://unpkg.com/@turf/turf@6.5.0/turf.min.js"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
        #map {
            height: 100vh;
            height: 100dvh;
            width: 100%;
            z-index: 1;
        }

        html,
        body {
            overscroll-behavior: none;
            -webkit-text-size-adjust: 100%;
        }

        [x-cloak] {
            display: none !important;
        }

        .custom-scrollbar {
            -webkit-overflow-scrolling: touch;
        }

        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
            height: 4px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        .leaflet-popup-content {
            margin: 12px;
            line-height: 1.4;
            width: auto !important;
            max-width: 300px;
        }

        .popup-scroll-container {
            max-height: 280px;
            overflow-y: auto;
            padding-right: 8px;
        }

        .popup-item {
            margin-bottom: 6px;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 2px;
        }

        .popup-label {
            font-weight: 800;
            text-transform: uppercase;
            font-size: 9px;
            color: #64748b;
            display: block;
        }

        .popup-value {
            font-size: 11px;
            color: #1e293b;
            display: block;
        }

        .progress-bar-value {
            animation: indeterminate 1.5s infinite linear;
            transform-origin: 0% 50%;
        }

        @keyframes indeterminate {
            0% {
                transform: translateX(0) scaleX(0);
            }

            40% {
                transform: translateX(0) scaleX(0.4);
            }

            100% {
                transform: translateX(100%) scaleX(0.5);
            }
        }

        /* Modal Preview Gambar */
        #imagePreviewModal {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 99999;
            background: rgba(0, 0, 0, 0.85);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            align-items: center;
            justify-content: center;
            flex-direction: column;
            animation: modalFadeIn 0.25s ease;
        }

        #imagePreviewModal.active {
            display: flex;
        }

        #imagePreviewModal img {
            max-width: 90vw;
            max-height: 80vh;
            border-radius: 12px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);
            object-fit: contain;
        }

        #imagePreviewModal .modal-controls {
            display: flex;
            gap: 12px;
            margin-top: 16px;
        }

        #imagePreviewModal .modal-btn {
            padding: 8px 20px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        #imagePreviewModal .btn-close-modal {
            background: rgba(255, 255, 255, 0.15);
            color: white;
        }

        #imagePreviewModal .btn-close-modal:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        #imagePreviewModal .btn-open-tab {
            background: #3b82f6;
            color: white;
        }

        #imagePreviewModal .btn-open-tab:hover {
            background: #2563eb;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
    </style>
</head>

<body x-data="mapHandler()" x-init="initMap()" class="bg-white overflow-hidden"
    @toggle-layer.window="updateLayer($event.detail.layer)" @open-table.window="openAttributeTable($event.detail.layer)"
    @refresh-layer-wms.window="refreshWms($event.detail.layerId)"
    @change-basemap.window="changeBasemap($event.detail.url)" @apply-cql.window="applyCqlFilter($event.detail.layer)"
    @zoom-to-layer.window="zoomToLayer($event.detail.layer)">

    <button @click="sidebarOpen = true" x-show="!sidebarOpen" x-transition
        class="fixed top-4 left-4 z-[1002] bg-[#0f172a] text-white w-10 h-10 rounded-xl shadow-xl flex items-center justify-center hover:bg-blue-600 transition-all">
        <i class="fa-solid fa-bars"></i>
    </button>

    <livewire:map-sidebar />

    <div id="map"></div>

    <div class="fixed top-4 right-12 flex flex-col gap-2 z-[1000]">
        <button @click="map.zoomIn()" title="Zoom In"
            class="w-10 h-10 bg-white border rounded-xl shadow-lg flex items-center justify-center text-slate-600 hover:text-blue-600">
            <i class="fa-solid fa-plus text-sm"></i>
        </button>
        <button @click="map.zoomOut()" title="Zoom Out"
            class="w-10 h-10 bg-white border rounded-xl shadow-lg flex items-center justify-center text-slate-600 hover:text-blue-600">
            <i class="fa-solid fa-minus text-sm"></i>
        </button>
        <button @click="resetView()" title="Reset Center"
            class="w-10 h-10 bg-white border rounded-xl shadow-lg flex items-center justify-center text-slate-600 hover:text-emerald-600">
            <i class="fa-solid fa-house-chimney text-sm"></i>
        </button>
    </div>

    <div x-show="toastVisible" x-transition.opacity.duration.300ms x-cloak :class="toastColor"
        class="fixed top-5 right-5 z-[9999] text-white px-6 py-3 rounded-lg shadow-2xl flex items-center gap-3 font-medium transition-all">
        <i x-show="toastColor === 'bg-emerald-500'" class="fa-solid fa-circle-check text-xl"></i>
        <i x-show="toastColor === 'bg-red-500'" class="fa-solid fa-circle-exclamation text-xl"></i>
        <span x-text="toastMessage"></span>
    </div>

    @include('partials.attribute-table')

    <!-- Modal Preview Gambar -->
    <div id="imagePreviewModal" onclick="if(event.target===this)closeImagePreview()">
        <img id="previewModalImg" src="" alt="Preview">
        <div class="modal-controls">
            <button class="modal-btn btn-close-modal" onclick="closeImagePreview()">
                <i class="fa-solid fa-xmark"></i> Tutup
            </button>
            <button class="modal-btn btn-open-tab" onclick="window.open(document.getElementById('previewModalImg').src, '_blank')">
                <i class="fa-solid fa-up-right-from-square"></i> Buka Tab Baru
            </button>
        </div>
    </div>

    <script>
        // Fungsi global untuk modal preview gambar
        function openImagePreview(imgUrl) {
            const modal = document.getElementById('imagePreviewModal');
            const img = document.getElementById('previewModalImg');
            img.src = imgUrl;
            modal.classList.add('active');
        }
        function closeImagePreview() {
            const modal = document.getElementById('imagePreviewModal');
            modal.classList.remove('active');
            document.getElementById('previewModalImg').src = '';
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeImagePreview();
        });
        document.addEventListener('alpine:init', () => {
            Alpine.data('mapHandler', () => ({
                map: null,
                sidebarOpen: window.innerWidth >= 1024,
                isLoading: false,
                showTable: false,
                isResizing: false,
                tableHeight: 300,

                activeTableName: '',
                activeRowId: null,
                tableData: [],
                tableColumns: [],

                tableSearch: '',
                searchTimeout: null,
                tablePage: 1,
                lastPage: 1,
                totalData: 0,
                isFilteredByMap: false,

                wmsLayers: {},
                tableAbortController: null,
                highlightLayer: null,
                highlightLayerId: null,
                selectionToken: 0,
                currentBasemap: null,

                toastVisible: false,
                toastMessage: '',
                toastColor: 'bg-emerald-500',

                normalizeFeatureId(rawId) {
                    if (!rawId) return null;
                    const str = String(rawId);
                    const dotIdx = str.lastIndexOf('.');
                    return dotIdx !== -1 ? str.slice(dotIdx + 1) : str;
                },

                showToast(message, type = 'success') {
                    this.toastMessage = message;
                    this.toastColor = type === 'success' ? 'bg-emerald-500' : 'bg-red-500';
                    this.toastVisible = true;
                    setTimeout(() => {
                        this.toastVisible = false;
                    }, 3000);
                },

                initMap() {
                    // Guard Leaflet: popup yang sudah dilepas bisa saja masih menerima event zoomanim
                    if (!L.Popup._animateZoomGuarded) {
                        const originalAnimateZoom = L.Popup.prototype._animateZoom;
                        L.Popup.prototype._animateZoom = function (e) {
                            if (!this._map || !this._latlng) return;
                            return originalAnimateZoom.call(this, e);
                        };
                        L.Popup._animateZoomGuarded = true;
                    }

                    this.map = L.map('map', {
                        zoomControl: false,
                        fadeAnimation: true
                    }).setView([-2.5489, 118.0149], 5);

                    this.currentBasemap = L.tileLayer(
                        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png'
                    ).addTo(this.map);

                    this.map.pm.addControls({
                        position: 'topright',
                        drawMarker: false,
                        drawPolyline: true,
                        drawPolygon: true,
                        removalMode: true
                    });
                    this.map.pm.setLang('id');

                    // =====================================================================
                    // FIX: invalidateSize setiap kali sidebar buka/tutup
                    // Sidebar punya CSS transition 300ms, tunggu sampai selesai baru
                    // beritahu Leaflet supaya koordinat internalnya di-recalculate.
                    // =====================================================================
                    this.$watch('sidebarOpen', () => {
                        setTimeout(() => this.map.invalidateSize(), 310);
                    });

                    // =====================================================================
                    // FIX: invalidateSize setiap kali attribute table muncul/hilang
                    // Tabel mengubah tinggi area yang tersedia untuk peta.
                    // =====================================================================
                    this.$watch('showTable', () => {
                        setTimeout(() => this.map.invalidateSize(), 50);
                    });

                    // =====================================================================
                    // FIX: invalidateSize saat tabel di-resize dengan drag
                    // Event custom 'map-invalidate' dipanggil dari attribute-table.blade.php
                    // saat user melepas drag resize handle tabel.
                    // =====================================================================
                    window.addEventListener('map-invalidate', () => {
                        this.map.invalidateSize();
                    });

                    this.map.on('click', (e) => {
                        const activeLayers = Object.keys(this.wmsLayers);
                        if (activeLayers.length > 0) {
                            this.identifyFeature(e.latlng, activeLayers[activeLayers.length -
                                1]);
                        }
                    });

                    window.saveFeatureWfst = (layerId, row, changedCol, newValue) => {
                        this.saveFeatureWfst(layerId, row, changedCol, newValue);
                    };

                    this.$watch('tableSearch', () => {
                        clearTimeout(this.searchTimeout);
                        this.searchTimeout = setTimeout(() => {
                            this.tablePage = 1;
                            if (!this.isFilteredByMap) this.fetchTableData();
                        }, 500);
                    });

                    this.$watch('tablePage', (newVal, oldVal) => {
                        if (newVal !== oldVal && !this.isFilteredByMap) {
                            this.fetchTableData();
                        }
                    });
                },

                resetView() {
                    this.map.setView([-2.5489, 118.0149], 5, {
                        animate: true,
                        duration: 1
                    });
                },

                async zoomToLayer(layer) {
                    try {
                        this.showToast(`Mengambil extent ${layer.title || layer.name}...`, 'success');
                        const url = `{{ route('map.api.layer-bounds') }}?layer=${encodeURIComponent(layer.id)}`;
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });

                        if (res.status === 401) {
                            this.showToast('Silakan login untuk mengakses fitur ini.', 'error');
                            return;
                        }

                        if (!res.ok) {
                            this.showToast('Gagal mengambil extent layer.', 'error');
                            return;
                        }

                        const data = await res.json();
                        if (data.bbox) {
                            const bounds = L.latLngBounds(
                                [data.bbox.miny, data.bbox.minx],
                                [data.bbox.maxy, data.bbox.maxx]
                            );
                            this.map.flyToBounds(bounds, {
                                padding: [50, 50],
                                maxZoom: 18,
                                animate: true,
                                duration: 1
                            });
                            this.showToast(`Zoom ke ${layer.title || layer.name}`, 'success');
                        } else {
                            this.showToast('Bounding box layer tidak tersedia.', 'error');
                        }
                    } catch (e) {
                        console.error('zoomToLayer error:', e);
                        this.showToast('Gagal mengambil extent layer.', 'error');
                    }
                },

                changeBasemap(url) {
                    if (this.currentBasemap) this.map.removeLayer(this.currentBasemap);
                    this.currentBasemap = L.tileLayer(url).addTo(this.map);
                    this.currentBasemap.bringToBack();
                },

                updateLayer(layer) {
                    const opacity = (layer.opacity ?? 100) / 100;
                    const filterValue = layer.cql_filter ? layer.cql_filter.trim() : '';

                    if (!layer.checked) {
                        if (this.wmsLayers[layer.id]) {
                            this.map.removeLayer(this.wmsLayers[layer.id]);
                            delete this.wmsLayers[layer.id];
                        }
                        if (this.highlightLayerId === layer.id) {
                            this.clearHighlight();
                        }
                        return;
                    }

                    const existing = this.wmsLayers[layer.id];
                    if (existing) {
                        existing.setOpacity(opacity);
                        const currentFilter = (existing.wmsParams?.CQL_FILTER || '').trim();
                        if (filterValue === currentFilter) return;

                        if (filterValue !== '') {
                            existing.setParams({ CQL_FILTER: filterValue, _t: Date.now() });
                        } else {
                            existing.setParams({ CQL_FILTER: '', _t: Date.now() });
                            delete existing.wmsParams.CQL_FILTER;
                        }
                        existing.setOpacity(opacity);
                        return;
                    }

                    const wmsUrl = "{{ route('map.api.wms-tile') }}";
                    const wmsParams = {
                        layers: layer.id,
                        format: 'image/png',
                        transparent: true
                    };

                    if (filterValue !== '') {
                        wmsParams.CQL_FILTER = filterValue;
                    }

                    const tileLayer = L.tileLayer.wms(wmsUrl, wmsParams);
                    tileLayer.setOpacity(opacity);
                    this.wmsLayers[layer.id] = tileLayer.addTo(this.map);
                },

                applyCqlFilter(layerData) {
                    const leafletLayer = this.wmsLayers[layerData.id];
                    if (!leafletLayer) return;

                    const filterValue = layerData.cql_filter ? layerData.cql_filter.trim() : '';
                    const opacity = (layerData.opacity ?? 100) / 100;
                    const currentFilter = (leafletLayer.wmsParams?.CQL_FILTER || '').trim();

                    leafletLayer.setOpacity(opacity);

                    if (filterValue === currentFilter) return;

                    if (filterValue !== '') {
                        leafletLayer.setParams({
                            CQL_FILTER: filterValue,
                            _t: Date.now()
                        });
                        this.showToast('Filter aktif', 'success');
                    } else {
                        leafletLayer.setParams({
                            CQL_FILTER: '',
                            _t: Date.now()
                        });
                        delete leafletLayer.wmsParams.CQL_FILTER;
                        this.showToast('Filter dihapus', 'success');
                    }

                    // Refresh tabel otomatis jika layer yang difilter sedang aktif di tabel
                    if (this.showTable && this.activeTableName === layerData.id) {
                        this.tablePage = 1;
                        this.fetchTableData();
                    }
                },

                async openAttributeTable(layer) {
                    this.activeTableName = layer.id;
                    this.tablePage = 1;
                    this.tableSearch = '';
                    this.activeRowId = null;
                    this.isFilteredByMap = false;
                    this.showTable = true;
                    await this.fetchTableData();
                },

                async fetchTableData() {
                    if (this.tableAbortController) {
                        this.tableAbortController.abort();
                    }
                    const controller = new AbortController();
                    this.tableAbortController = controller;
                    this.isLoading = true;
                    try {
                        let cqlParam = '';

                        // Ambil filter yang sedang aktif di layer WMS
                        const activeLayer = this.wmsLayers[this.activeTableName];
                        if (activeLayer && activeLayer.wmsParams && activeLayer.wmsParams
                            .CQL_FILTER) {
                            cqlParam = activeLayer.wmsParams.CQL_FILTER;
                        }

                        const url =
                            `{{ route('map.api.table') }}?layer=${encodeURIComponent(this.activeTableName)}&page=${this.tablePage}&search=${encodeURIComponent(this.tableSearch)}&cql_filter=${encodeURIComponent(cqlParam)}`;

                        const res = await fetch(url, {
                            headers: {
                                'Accept': 'application/json'
                            },
                            signal: controller.signal
                        });

                        if (res.status === 401) {
                            this.showTable = false;
                            this.showToast('Silakan login untuk mengakses data ini.', 'error');
                            return;
                        }

                        const data = await res.json();

                        if (data && data.items) {
                            const layerNameClean = this.activeTableName.split(':').pop();
                            this.tableData = data.items.map((row, i) => ({
                                ...row,
                                _fid: `${layerNameClean}.${row.gid || row.id}`,
                                _rowId: 'row-' + i
                            }));

                            this.totalData = data.total;
                            this.lastPage = data.lastPage;

                            // Generate Columns
                            if (this.tableData.length > 0) {
                                this.tableColumns = Object.keys(this.tableData[0])
                                    .filter(k => !['_rowid', '_fid', 'geometry', 'geom', 'shape',
                                        'lat', 'lng', 'id', 'gid', 'fid', 'objectid'
                                    ].includes(k.toLowerCase()))
                                    .map(k => ({
                                        name: k,
                                        visible: true
                                    }));
                            }
                        }
                    } catch (e) {
                        if (e.name === 'AbortError') return;
                        this.showToast('Gagal memuat data.', 'error');
                    } finally {
                        if (this.tableAbortController === controller) {
                            this.isLoading = false;
                        }
                    }
                },
                async identifyFeature(latlng, layerId) {
                    const size = this.map.getSize();
                    const point = this.map.latLngToContainerPoint(latlng);
                    const b = this.map.getBounds();

                    const activeLayer = this.wmsLayers[layerId];
                    const cqlParam = (activeLayer?.wmsParams?.CQL_FILTER) ?
                        `&cql_filter=${encodeURIComponent(activeLayer.wmsParams.CQL_FILTER)}` : '';

                    // Menggunakan proxy Laravel — GeoServer URL tidak terekspos ke browser
                    const url = `{{ route('map.api.identify') }}?layer=${layerId}&x=${Math.round(point.x)}&y=${Math.round(point.y)}&srs=EPSG:4326&width=${size.x}&height=${size.y}&bbox=${b.getWest()},${b.getSouth()},${b.getEast()},${b.getNorth()}${cqlParam}`;

                    try {
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });

                        if (res.status === 401) {
                            this.showToast('Silakan login untuk mengakses data ini.', 'error');
                            return;
                        }

                        const data = await res.json();
                        if (!data.features || data.features.length === 0) return;

                        const feature = data.features[0];
                        const props = feature.properties || {};
                        if (feature.geometry) {
                            this.highlightGeometry(feature.geometry, layerId);
                        }
                        this.createPopup(latlng, layerId, props);

                        const clickedId = this.normalizeFeatureId(feature.id) || props.gid || props.id;
                        if (this.activeTableName === layerId && clickedId !== undefined && clickedId !== null) {
                            const layerNameClean = layerId.split(':').pop();
                            const rowData = {};
                            Object.entries(props).forEach(([k, v]) => {
                                if (!['geometry', 'bbox'].includes(k.toLowerCase())) rowData[k] = v;
                            });
                            if (rowData.lat === undefined) rowData.lat = latlng.lat;
                            if (rowData.lng === undefined) rowData.lng = latlng.lng;

                            const processedRow = {
                                ...rowData,
                                _fid: `${layerNameClean}.${clickedId}`,
                                _rowId: 'row-0'
                            };
                            this.tableData = [processedRow];
                            this.activeRowId = processedRow._rowId;
                            this.tableColumns = Object.keys(processedRow)
                                .filter(k => !['_rowid', '_fid', 'geometry', 'geom', 'shape',
                                    'lat', 'lng', 'id', 'gid', 'fid', 'objectid'
                                ].includes(k.toLowerCase()))
                                .map(k => ({ name: k, visible: true }));
                            this.totalData = 1;
                            this.lastPage = 1;
                            this.tablePage = 1;
                            this.isFilteredByMap = true;
                            this.showTable = true;
                        }
                    } catch (e) {
                        console.error(e);
                    }
                },

                async saveFeatureWfst(layerId, row, changedCol, newValue) {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')
                        .getAttribute('content');
                    try {
                        const res = await fetch("{{ route('map.proxy.update') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                layerId: layerId,
                                featureId: row._fid,
                                column: changedCol,
                                value: String(newValue)
                            })
                        });

                        // ✅ Cek 401 - belum login
                        if (res.status === 401) {
                            this.showToast('Silakan login untuk mengedit data.', 'error');
                            return;
                        }

                        if (res.status === 403) {
                            this.showToast('Akses ditolak. Hanya Admin yang dapat mengedit data.',
                                'error');
                            return;
                        }

                        if (res.ok) {
                            this.refreshWms(layerId);
                            this.showToast('Data diperbarui!', 'success');
                        } else {
                            this.showToast('Gagal menyimpan. Coba lagi.', 'error');
                        }
                    } catch (err) {
                        this.showToast('Gagal menyimpan perubahan!', 'error');
                    }
                },

                refreshWms(layerId) {
                    if (this.wmsLayers[layerId]) {
                        this.wmsLayers[layerId].setParams({
                            _t: new Date().getTime()
                        });
                    }
                },

                createPopup(latlng, title, properties) {
                    // Helper: deteksi dan konversi URL Google Drive ke direct image URL
                    const getGoogleDriveImageUrl = (val) => {
                        if (!val || typeof val !== 'string') return null;
                        const str = val.trim();

                        // Format: https://drive.google.com/file/d/FILE_ID/view...
                        const fileMatch = str.match(/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)/);
                        if (fileMatch) return `https://lh3.googleusercontent.com/d/${fileMatch[1]}`;

                        // Format: https://drive.google.com/open?id=FILE_ID
                        const openMatch = str.match(/drive\.google\.com\/open\?id=([a-zA-Z0-9_-]+)/);
                        if (openMatch) return `https://lh3.googleusercontent.com/d/${openMatch[1]}`;

                        // Format: https://docs.google.com/uc?export=view&id=FILE_ID
                        // atau   https://drive.google.com/uc?export=view&id=FILE_ID
                        const ucMatch = str.match(/(?:docs|drive)\.google\.com\/uc\?.*id=([a-zA-Z0-9_-]+)/);
                        if (ucMatch) return `https://lh3.googleusercontent.com/d/${ucMatch[1]}`;

                        // Format: https://lh3.googleusercontent.com/d/FILE_ID
                        if (str.includes('lh3.googleusercontent.com/d/')) return str;

                        return null;
                    };

                    let content =
                        `<div style="min-width:200px;max-width:300px;"><b class="text-blue-600 uppercase text-[11px]">${title}</b><hr class="my-1.5"><div class="popup-scroll-container custom-scrollbar">`;
                    Object.entries(properties).forEach(([k, v]) => {
                        if (!['geometry', '_rowid', 'bbox', '_fid', '_normalizedid', 'id', 'gid', 'fid', 'objectid', 'lat', 'lng'].includes(k.toLowerCase())) {
                            const imgUrl = getGoogleDriveImageUrl(v);
                            if (imgUrl) {
                                content += `<div class="popup-item">
                                    <span class="popup-label">${k}</span>
                                    <img src="${imgUrl}" alt="${k}"
                                        style="width:100%;max-height:180px;object-fit:cover;border-radius:6px;margin-top:4px;cursor:pointer;border:1px solid #e2e8f0;transition:opacity 0.2s;"
                                        onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'"
                                        onclick="openImagePreview('${imgUrl}')"
                                        onerror="this.style.display='none';this.nextElementSibling.style.display='block';">
                                    <a href="${v}" target="_blank" style="display:none;font-size:11px;color:#3b82f6;word-break:break-all;">Lihat Gambar</a>
                                </div>`;
                            } else {
                                content +=
                                    `<div class="popup-item"><span class="popup-label">${k}</span><span class="popup-value">${v ?? '-'}</span></div>`;
                            }
                        }
                    });
                    content += `</div></div>`;

                    // Hitung padding bawah agar popup tidak tertutup attribute table
                    const bottomPadding = this.showTable ? (this.tableHeight + 30) : 30;

                    const popup = L.popup({
                        offset: [0, -10],
                        closeButton: true,
                        autoPan: true,
                        maxWidth: 320,
                        autoPanPaddingBottomRight: L.point(30, bottomPadding),
                        className: 'custom-geo-popup'
                    })
                        .setLatLng(latlng)
                        .setContent(content);

                    this.map.openPopup(popup);
                },

                clearHighlight() {
                    if (this.highlightLayer) {
                        this.map.removeLayer(this.highlightLayer);
                        this.highlightLayer = null;
                    }
                    this.highlightLayerId = null;
                },

                highlightGeometry(geometry, layerId = null) {
                    this.clearHighlight();
                    if (!geometry) return null;

                    const layer = L.geoJSON(geometry, {
                        interactive: false,
                        style: {
                            color: '#f97316',
                            weight: 5,
                            opacity: 1,
                            lineCap: 'round',
                            lineJoin: 'round',
                            interactive: false
                        },
                        pointToLayer: (feature, latlng) => L.circleMarker(latlng, {
                            radius: 7,
                            color: '#f97316',
                            weight: 3,
                            fillColor: '#fff7ed',
                            fillOpacity: 1,
                            interactive: false
                        })
                    });

                    layer.addTo(this.map);
                    if (layer.bringToFront) layer.bringToFront();
                    this.highlightLayer = layer;
                    this.highlightLayerId = layerId;
                    return layer;
                },

                resetTable() {
                    this.tableSearch = '';
                    this.tablePage = 1;
                    this.activeRowId = null;
                    this.isFilteredByMap = false;
                    this.fetchTableData();
                },

                exportTableData(format) {
                    if (!this.activeTableName) return;
                    this.showToast(`Menyiapkan file ${format.toUpperCase()}...`, 'success');
                    const routeName = format === 'geojson' ?
                        '{{ route('map.api.export-geojson') }}' :
                        '{{ route('map.api.export') }}';
                    const activeLayer = this.wmsLayers[this.activeTableName];
                    const cqlParam = activeLayer?.wmsParams?.CQL_FILTER ?
                        '&cql_filter=' + encodeURIComponent(activeLayer.wmsParams.CQL_FILTER) :
                        '';
                    window.location.href =
                        `${routeName}?layer=${this.activeTableName}&search=${this.tableSearch}${cqlParam}`;
                },

                async selectFeature(row) {
                    this.activeRowId = row._rowId;
                    if (!row._fid) return;

                    const token = ++this.selectionToken;
                    const layerId = this.activeTableName;
                    this.map.closePopup();

                    // Helper: terbang ke lokasi lalu buka popup setelah animasi selesai
                    const flyAndPopup = (latlng, useBounds = null) => {
                        if (token !== this.selectionToken) return;

                        let opened = false;
                        let fallbackTimer = null;

                        const openPopupAfterMove = () => {
                            if (opened || token !== this.selectionToken) return;
                            opened = true;
                            this.map.off('moveend', openPopupAfterMove);
                            if (fallbackTimer) clearTimeout(fallbackTimer);

                            // Beri jeda agar animasi zoom Leaflet benar-benar selesai
                            setTimeout(() => {
                                if (token === this.selectionToken) {
                                    this.createPopup(latlng, layerId, row);
                                }
                            }, 30);
                        };

                        this.map.on('moveend', openPopupAfterMove);

                        if (useBounds) {
                            this.map.flyToBounds(useBounds, {
                                padding: [50, 50],
                                maxZoom: 15,
                                duration: 0.8
                            });
                        } else {
                            this.map.flyTo(latlng, 15, { animate: true, duration: 0.8 });
                        }

                        if (!opened) {
                            fallbackTimer = setTimeout(openPopupAfterMove, 1500);
                        }
                    };

                    // Menggunakan proxy Laravel — GeoServer URL tidak terekspos ke browser
                    const url = `{{ route('map.api.get-feature') }}?layer=${encodeURIComponent(layerId)}&featureId=${encodeURIComponent(row._fid)}`;

                    try {
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });

                        if (res.status === 401) {
                            this.showToast('Silakan login untuk mengakses data ini.', 'error');
                            return;
                        }
                        if (!res.ok) {
                            throw new Error('Gagal mengambil fitur');
                        }

                        const data = await res.json();
                        let popupShown = false;

                        if (data?.features?.length > 0) {
                            const feature = data.features[0];
                            if (feature.geometry) {
                                const highlighted = this.highlightGeometry(feature.geometry, layerId);
                                const bounds = highlighted.getBounds();
                                flyAndPopup(bounds.getCenter(), bounds);
                                popupShown = true;
                            }
                        }

                        // Fallback: jika WFS tidak mengembalikan geometry, gunakan lat/lng dari data tabel
                        if (!popupShown && row.lat && row.lng) {
                            const fallbackLatLng = L.latLng(parseFloat(row.lat), parseFloat(row.lng));
                            this.highlightGeometry({
                                type: 'Point',
                                coordinates: [fallbackLatLng.lng, fallbackLatLng.lat]
                            }, layerId);
                            flyAndPopup(fallbackLatLng);
                            popupShown = true;
                        }

                        if (!popupShown) {
                            this.showToast('Lokasi fitur tidak ditemukan.', 'error');
                        }
                    } catch (e) {
                        if (token !== this.selectionToken) return;
                        console.error('selectFeature error:', e);

                        // Fallback: tetap tampilkan popup jika ada lat/lng
                        if (row.lat && row.lng) {
                            const fallbackLatLng = L.latLng(parseFloat(row.lat), parseFloat(row.lng));
                            this.highlightGeometry({
                                type: 'Point',
                                coordinates: [fallbackLatLng.lng, fallbackLatLng.lat]
                            }, layerId);
                            flyAndPopup(fallbackLatLng);
                        } else {
                            this.showToast('Gagal memuat lokasi.', 'error');
                        }
                    }
                }
            }));
        });
    </script>
</body>

</html>
