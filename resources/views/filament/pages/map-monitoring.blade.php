<x-filament-panels::page>
    <div x-data="{
        map: null,
        currentBasemap: null,
        currentWms: null,
        dbBasemaps: @js($basemaps),
        availableLayers: @js($serverLayers),
    
        geoServerUrl: '{{ config('geoserver.url') }}',
        geoWorkspace: '{{ config('geoserver.workspace') }}',
        wmsProxyUrl: '{{ route('map.api.wms-tile') }}',
    
        selectedBasemapId: '',
        layerId: '',
    
        tableData: [],
        columns: [],
        currentPage: 1,
        lastPage: 1,
        totalData: 0,
        searchQuery: '',
        isLoading: false,
        showResetButton: false,
        searchTimeout: null,
    
        selectedId: null,
        selectionMarker: null,
    
        init() {
            this.$nextTick(() => {
                this.initMap();
                if (this.availableLayers.length > 0) {
                    this.layerId = this.availableLayers[0].id;
                    this.loadLayer();
                }
            });
            this.$watch('searchQuery', () => {
                clearTimeout(this.searchTimeout);
                this.searchTimeout = setTimeout(() => {
                    this.currentPage = 1;
                    this.fetchTable();
                }, 500);
            });
        },
    
        initMap() {
            if (this.map) return;
            this.map = L.map('map-container').setView([-2.5489, 118.0149], 5);
            this.updateBasemap();
    
            this.map.on('click', async (e) => {
                this.isLoading = true;
                const clickLat = e.latlng.lat;
                const clickLng = e.latlng.lng;
    
                const data = await @this.getPointData(this.layerId, clickLat, clickLng);
    
                if (data) {
                    this.tableData = [data];
                    this.totalData = 1;
                    this.lastPage = 1;
                    this.showResetButton = true;
                    this.columns = Object.keys(data).filter(c => !['lat', 'lng', 'geom', 'geometry', 'shape', 'min_lat', 'min_lng', 'max_lat', 'max_lng'].includes(c.toLowerCase()));
    
                    this.showPopup(clickLat, clickLng, data);
                }
                this.isLoading = false;
            });
    
            this.map.on('popupclose', () => { this.clearHighlight(); });
        },
    
        clearHighlight() {
            this.selectedId = null;
            if (this.selectionMarker) {
                this.map.removeLayer(this.selectionMarker);
                this.selectionMarker = null;
            }
        },
    
        updateBasemap() {
            if (!this.map) return;
            if (this.currentBasemap) this.map.removeLayer(this.currentBasemap);
            let selected = this.dbBasemaps.find(b => String(b.id) === String(this.selectedBasemapId)) || this.dbBasemaps[0];
            if (selected) this.currentBasemap = L.tileLayer(selected.url, { zIndex: 1 }).addTo(this.map);
        },
    
        async loadLayer() {
            if (!this.map || !this.layerId) return;
            if (this.currentWms) this.map.removeLayer(this.currentWms);
    
            // Menggabungkan URL menggunakan state yang sudah didaftarkan di atas
            const wmsUrl = this.wmsProxyUrl;
    
            // Masukkan ke dalam Leaflet
            this.currentWms = L.tileLayer.wms(wmsUrl, {
                layers: this.layerId,
                format: 'image/png',
                transparent: true,
                zIndex: 10
            }).addTo(this.map);
    
            this.showResetButton = false;
            this.currentPage = 1;
            this.clearHighlight();
            await this.fetchTable();
        },
    
        async fetchTable() {
            this.isLoading = true;
            try {
                const res = await @this.getTableData(this.layerId, this.currentPage, this.searchQuery);
                if (res && res.items) {
                    this.tableData = res.items;
                    this.totalData = res.total;
                    this.lastPage = res.lastPage;
                    if (this.tableData.length > 0) {
                        this.columns = Object.keys(this.tableData[0]).filter(c => !['lat', 'lng', 'geom', 'geometry', 'shape', 'min_lat', 'min_lng', 'max_lat', 'max_lng'].includes(c.toLowerCase()));
                    }
                }
            } catch (error) { console.error(error); } finally { this.isLoading = false; }
        },
    
        async focusOnMap(row) {
            const id = row.gid || row.id;
            if (!id) return;
    
            this.selectedId = id;
            this.isLoading = true;
    
            try {
                const data = await @this.getPointDataById(this.layerId, id);
    
                if (data && data.lat && data.lng) {
                    this.showPopup(data.lat, data.lng, data);
    
                    if (data.min_lat !== undefined && data.max_lat !== undefined && data.min_lat !== data.max_lat) {
                        const bounds = [
                            [data.min_lat, data.min_lng],
                            [data.max_lat, data.max_lng]
                        ];
                        this.map.fitBounds(bounds, { padding: [50, 50], maxZoom: 15 });
                    } else {
                        this.map.flyTo([data.lat, data.lng], 16, { animate: true, duration: 1 });
                    }
                }
            } finally {
                this.isLoading = false;
            }
        },
    
        showPopup(lat, lng, data) {
            this.selectedId = data.gid || data.id;
    
            if (this.selectionMarker) {
                this.map.removeLayer(this.selectionMarker);
            }
    
            // 1. Buat Marker Lingkaran
            this.selectionMarker = L.circleMarker([lat, lng], {
                radius: 8, // Diperkecil sedikit agar presisi
                fillColor: '#fbbf24',
                color: '#b45309',
                weight: 3,
                opacity: 1,
                fillOpacity: 0.8
            }).addTo(this.map);
    
            // 2. Siapkan Konten HTML Popup
            const infoRows = Object.keys(data)
                .filter(key => !['lat', 'lng', 'geom', 'geometry', 'shape', 'min_lat', 'min_lng', 'max_lat', 'max_lng'].includes(key.toLowerCase()))
                .map(key => `
                                                                                                <div style='display: flex; border-bottom: 1px solid #f3f4f6; padding: 4px 0;'>
                                                                                                    <span style='font-weight: bold; color: #6b7280; width: 90px; font-size: 10px; text-transform: uppercase;'>${key}</span>
                                                                                                    <span style='color: #1f2937; font-size: 10px; flex: 1; word-break: break-all;'>: ${data[key] || '-'}</span>
                                                                                                </div>`).join('');
    
            const popupHtml = `
                                                                                            <div style='width: 250px; font-family: sans-serif;'>
                                                                                                <div style='background: #0284c7; color: white; padding: 6px 10px; font-size: 11px; font-weight: bold; border-radius: 4px 4px 0 0; margin: -1px -1px 5px -1px;'>
                                                                                                    Informasi Detail
                                                                                                </div>
                                                                                                <div style='max-height: 180px; overflow-y: auto; padding-right: 5px; scrollbar-width: thin;'>
                                                                                                    ${infoRows}
                                                                                                </div>
                                                                                            </div>
                                                                                        `;
    
            // 3. Bind popup langsung ke markernya
            this.selectionMarker.bindPopup(popupHtml, {
                offset: [0, -5],
                autoPanPadding: [50, 50]
            }).openPopup();
        },
    
        async resetTable() {
            this.showResetButton = false;
            this.searchQuery = '';
            this.currentPage = 1;
            this.clearHighlight();
            await this.fetchTable();
            if (this.map) this.map.closePopup();
        }
    }" class="space-y-4">

        {{-- Assets --}}
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
            {{-- Sidebar --}}
            <div class="lg:col-span-1 space-y-4">
                <div
                    class="bg-white p-4 rounded-xl border border-gray-600 shadow-sm dark:bg-gray-900 dark:border-gray-800">
                    <h2
                        class="text-[11px] font-black uppercase flex items-center gap-2 mb-4 text-primary-600 tracking-widest">
                        <x-heroicon-o-adjustments-horizontal class="w-4 h-4" /> GIS Controls
                    </h2>
                    <div class="space-y-4">
                        <div>
                            <label
                                class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">Basemap</label>
                            <select x-model="selectedBasemapId" @change="updateBasemap()"
                                class="w-full mt-1 rounded-lg border-gray-600 text-[11px] py-1.5 dark:bg-gray-800 focus:ring-primary-500 focus:border-primary-500">
                                <template x-for="bm in dbBasemaps" :key="bm.id">
                                    <option :value="bm.id" x-text="bm.name"></option>
                                </template>
                            </select>
                        </div>
                        <div>
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">Layer
                                Aktif</label>
                            <select x-model="layerId" @change="loadLayer()"
                                class="w-full mt-1 rounded-lg border-gray-600 text-[11px] py-1.5 dark:bg-gray-800 focus:ring-primary-500 focus:border-primary-500">
                                <template x-for="ly in availableLayers" :key="ly.id">
                                    <option :value="ly.id" x-text="ly.title"></option>
                                </template>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Map --}}
            <div class="lg:col-span-3">
                <div class="bg-black p-1 rounded-xl border border-gray-600 shadow-sm dark:bg-gray-900" wire:ignore>
                    <div id="map-container"
                        style="height: 400px; width: 100%; border-radius: 10px; cursor: crosshair; z-index: 1;"></div>
                </div>
            </div>
        </div>

        {{-- Table Panel --}}
        <div class="bg-black rounded-xl border border-gray-600 shadow-sm dark:bg-gray-900 overflow-hidden">
            <div class="p-3 border-b border-gray-600 dark:border-gray-800 flex justify-between items-center">

                {{-- Bagian Kiri: Judul, Total Data & Tombol Reset --}}
                <div class="flex items-center gap-3">
                    <x-heroicon-s-table-cells class="w-4 h-4 text-primary-600" />
                    <h3 class="text-[10px] font-black uppercase tracking-widest text-gray-700 dark:text-gray-300">
                        Atribut Data Spasial
                    </h3>

                    {{-- Badge Total Data --}}
                    <div
                        class="px-2 py-0.5 text-[10px] font-bold bg-primary-50 text-primary-600 rounded-md border border-primary-200 dark:bg-primary-900/30 dark:border-primary-800 dark:text-primary-400">
                        Total: <span x-text="totalData"></span>
                    </div>

                    {{-- Tombol Reset --}}
                    <template x-if="showResetButton || searchQuery">
                        <button @click="resetTable()"
                            class="flex items-center gap-2 px-3 py-1 bg-primary-600/10 hover:bg-primary-600/20 text-primary-600 rounded-full border border-primary-600/30 transition shadow-sm group">
                            <x-heroicon-m-arrow-path
                                class="w-3 h-3 group-hover:rotate-180 transition-transform duration-500" />
                            <span class="text-[10px] font-bold tracking-tight">Tampilkan Semua</span>
                        </button>
                    </template>
                </div>

                {{-- Bagian Kanan: Pencarian & Paginasi --}}
                <div class="flex items-center gap-2">
                    <input type="text" x-model="searchQuery" placeholder="Cari data..."
                        class="pl-3 w-40 rounded-lg border-gray-600 text-[10px] py-1.5 dark:bg-gray-800 focus:ring-primary-500 focus:border-primary-500">
                    <div
                        class="flex items-center border rounded-lg p-0.5 bg-black dark:bg-gray-800 dark:border-gray-700">
                        <button @click="currentPage--; fetchTable()" :disabled="currentPage <= 1"
                            class="p-1 disabled:opacity-20 hover:text-primary-500 transition-colors">
                            <x-heroicon-o-chevron-left class="w-3.5 h-3.5" />
                        </button>
                        <span class="px-2 text-[9px] font-bold text-gray-500 border-x dark:border-gray-700"
                            x-text="currentPage + '/' + lastPage"></span>
                        <button @click="currentPage++; fetchTable()" :disabled="currentPage >= lastPage"
                            class="p-1 disabled:opacity-20 hover:text-primary-500 transition-colors">
                            <x-heroicon-o-chevron-right class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </div>

            {{-- Isi Tabel --}}
            <div class="relative overflow-x-auto max-h-[350px] scrollbar-thin">
                <div x-show="isLoading" x-transition
                    class="absolute inset-0 bg-white/60 dark:bg-gray-900/60 z-30 flex items-center justify-center backdrop-blur-[1px]">
                    <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-primary-600"></div>
                </div>

                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50 dark:bg-gray-800 sticky top-0 z-20">
                        <tr>
                            <template x-for="col in columns" :key="col">
                                <th class="px-4 py-2.5 text-[9px] font-black uppercase text-gray-500 border-b dark:border-gray-700 whitespace-nowrap tracking-tighter"
                                    x-text="col"></th>
                            </template>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 dark:divide-gray-800 bg-white dark:bg-gray-900">
                        <template x-for="row in tableData" :key="row.id || row.gid">
                            <tr @click="focusOnMap(row)"
                                :class="{
                                    'bg-primary-50 dark:bg-primary-900/30 ring-2 ring-inset ring-primary-500/50': selectedId ==
                                        (row.gid || row.id)
                                }"
                                class="hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer transition-all group">
                                <template x-for="col in columns" :key="col">
                                    <td class="p-0 border-r border-gray-50/50 dark:border-gray-800 min-w-[120px]">
                                        <template x-if="col === 'id' || col === 'gid'">
                                            <div
                                                class="px-4 py-2 text-[10px] font-bold text-primary-600 dark:text-primary-400 w-full h-full flex items-center">
                                                <span x-text="row[col]"></span>
                                            </div>
                                        </template>
                                        <template x-if="col !== 'id' && col !== 'gid'">
                                            @if (auth()->user()->hasAnyRole(['super_admin', 'admin']))
                                                <input type="text" :value="row[col]" @click.stop
                                                    @change.stop="@this.updateAttribute(layerId, row.id || row.gid, col, $event.target.value)"
                                                    class="w-full bg-transparent border-none focus:ring-1 focus:ring-primary-500 px-4 py-2 text-[10px] text-gray-700 dark:text-gray-300">
                                            @else
                                                <div class="px-4 py-2 text-[10px] text-gray-700 dark:text-gray-300">
                                                    <span x-text="row[col] || '-'"></span>
                                                </div>
                                            @endif
                                        </template>
                                    </td>
                                </template>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
