<aside x-data="{
    activeTab: 'layers',
    searchQuery: '',
    layers: @js($serverLayers).map(l => ({
        ...l,
        checked: false,
        opacity: 100,
        cql_filter: '',
        filterRows: [{ field: '', operator: '=', value: '' }]
    })),
    showAddDataPanel: false,
    modalSearchQuery: '',
    addedLayers: JSON.parse(localStorage.getItem('added_layers') || '[]'),
    currentBasemapName: 'Open Street Map',
    openProjects: {},

    toggleProject(projectName) {
        if (this.openProjects[projectName] === undefined) {
            this.openProjects[projectName] = false;
        } else {
            this.openProjects[projectName] = !this.openProjects[projectName];
        }
    },

    isProjectOpen(projectName) {
        return this.openProjects[projectName] !== false;
    },

    getGroupedLayers() {
        const query = this.modalSearchQuery.trim().toLowerCase();
        
        const filtered = this.layers.filter(l => 
            (l.title || l.name).toLowerCase().includes(query)
        );

        const groups = {};
        filtered.forEach(layer => {
            const proj = layer.project && layer.project.trim() !== '' ? layer.project.trim() : 'Lainnya';
            if (!groups[proj]) {
                groups[proj] = [];
            }
            groups[proj].push(layer);
        });

        const groupList = Object.keys(groups).map(name => ({
            name: name,
            layers: groups[name]
        }));

        groupList.sort((a, b) => {
            if (a.name === 'Lainnya') return 1;
            if (b.name === 'Lainnya') return -1;
            return a.name.localeCompare(b.name);
        });

        return groupList;
    },

    addLayer(layer) {
        if (!this.addedLayers.includes(layer.id)) {
            this.addedLayers.push(layer.id);
            localStorage.setItem('added_layers', JSON.stringify(this.addedLayers));
        }
    },

    removeLayer(layer) {
        this.addedLayers = this.addedLayers.filter(id => id !== layer.id);
        localStorage.setItem('added_layers', JSON.stringify(this.addedLayers));
        if (layer.checked) {
            layer.checked = false;
            this.$dispatch('toggle-layer', { layer: layer });
        }
    },

    /*
     * Konversi array filterRows menjadi string CQL.
     * Contoh hasil: SPUD_DT_YR = 1982 AND WELL_CLASS = 'Development'
     */
    buildCql(filterRows) {
        const parts = filterRows
            .filter(r => r.field.trim() !== '' && (r.value.trim() !== '' || r.operator === 'IS NULL' || r.operator === 'IS NOT NULL'))
            .map(r => {
                const val = isNaN(r.value) ? `'${r.value}'` : r.value;
                if (r.operator === 'LIKE') return `${r.field} ILIKE '%${r.value}%'`;
                if (r.operator === 'IS NULL') return `${r.field} IS NULL`;
                if (r.operator === 'IS NOT NULL') return `${r.field} IS NOT NULL`;
                return `${r.field} ${r.operator} ${val}`;
            });
        return parts.join(' AND ');
    },

    async applyBuilder(layer) {
        const rawCql = this.buildCql(layer.filterRows);
        if (rawCql === '') {
            layer.cql_filter = '';
            this.$dispatch('apply-cql', { layer: layer });
            return;
        }

        try {
            const url = `/api/map/normalize-cql?layer=${encodeURIComponent(layer.id)}&cql_filter=${encodeURIComponent(rawCql)}`;
            const response = await fetch(url);
            if (response.ok) {
                const data = await response.json();
                layer.cql_filter = data.cql_filter;
            } else {
                layer.cql_filter = rawCql;
            }
        } catch (error) {
            layer.cql_filter = rawCql;
        }

        this.$dispatch('apply-cql', { layer: layer });
    },

    resetBuilder(layer) {
        layer.filterRows = [{ field: '', operator: '=', value: '' }];
        layer.cql_filter = '';
        this.$dispatch('apply-cql', { layer: layer });
    },

    addRow(layer) {
        layer.filterRows.push({ field: '', operator: '=', value: '' });
    },

    removeRow(layer, index) {
        if (layer.filterRows.length > 1) {
            layer.filterRows.splice(index, 1);
        }
    }
}"
    class="fixed top-0 left-0 w-[85vw] max-w-[350px] sm:w-[350px] sm:max-w-none h-screen h-[100dvh] bg-white border-r border-slate-200 shadow-2xl flex flex-col z-[1001] transition-transform duration-300 ease-in-out"
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" x-cloak>

    <!-- Toggle Button -->
    <button @click="sidebarOpen = false"
        class="absolute -right-10 top-4 bg-white border border-slate-200 border-l-0 w-10 h-10 rounded-r-xl flex items-center justify-center text-slate-500 hover:text-red-600 shadow-md transition-all">
        <i class="fa-solid fa-chevron-left" :class="!sidebarOpen && 'rotate-180'"></i>
    </button>

    <!-- Header / Branding -->
    <div class="p-6 bg-[#0f172a] text-white shrink-0">
        <div class="flex justify-between items-start">
            <div class="flex flex-col">
                <div class="flex items-center gap-3 mb-1">
                    <div
                        class="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center shadow-lg shadow-blue-500/20">
                        <i class="fa-solid fa-layer-group text-sm"></i>
                    </div>
                    <h1 class="text-xl font-black italic tracking-tighter">GEODIN <span class="text-blue-400">GIS</span>
                    </h1>
                </div>
                <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest px-1">Spatial Data Engine v2.0
                </p>
            </div>

            @auth
                <a href="{{ url('/admin') }}" title="Buka Admin Panel"
                    class="w-8 h-8 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center text-slate-400 hover:text-white hover:bg-blue-600 transition-all">
                    <i class="fa-solid fa-user-circle text-xs"></i>
                </a>
            @endauth
        </div>
    </div>

    <!-- Navigation Tabs & Search -->
    <div class="px-4 py-3 bg-white border-b border-slate-100 shrink-0 space-y-3">
        <div class="bg-slate-100 p-1 rounded-xl flex gap-1">
            <button @click="activeTab = 'layers'"
                :class="activeTab === 'layers' ? 'bg-white shadow text-slate-800' : 'text-slate-500'"
                class="flex-1 py-2 text-[10px] font-bold rounded-lg uppercase transition-all">Layers</button>
            <button @click="activeTab = 'legend'"
                :class="activeTab === 'legend' ? 'bg-white shadow text-slate-800' : 'text-slate-500'"
                class="flex-1 py-2 text-[10px] font-bold rounded-lg uppercase transition-all">Legenda</button>
            <button @click="activeTab = 'basemap'"
                :class="activeTab === 'basemap' ? 'bg-white shadow text-slate-800' : 'text-slate-500'"
                class="flex-1 py-2 text-[10px] font-bold rounded-lg uppercase transition-all">Basemap</button>
        </div>

        <div x-show="activeTab === 'layers'" class="relative" x-transition:enter="duration-200">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" x-model="searchQuery" placeholder="Cari layer..."
                class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 outline-none transition-all">
        </div>
    </div>

    <!-- Scrollable Content -->
    <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">

        <!-- Tab Content: LAYERS -->
        <div x-show="activeTab === 'layers'" class="space-y-3">
            <!-- Add Data Button -->
            <button @click="showAddDataPanel = true"
                class="w-full flex items-center justify-center gap-2 py-2.5 bg-blue-50 text-blue-600 border border-blue-200 rounded-xl text-xs font-bold hover:bg-blue-100 hover:border-blue-300 transition-all shadow-sm">
                <i class="fa-solid fa-circle-plus text-sm"></i>
                Tambah Layer Data
            </button>

            @guest
                @if (count($serverLayers) > 0)
                    {{-- Ada layer publik: tampilkan banner login yang lebih ringan --}}
                    <a href="{{ route('filament.admin.auth.login') }}"
                        class="flex items-center gap-3 bg-blue-50 border border-blue-200 rounded-2xl px-4 py-3 shadow-sm hover:bg-blue-100 transition-colors group">
                        <div
                            class="w-8 h-8 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center shrink-0 group-hover:bg-blue-200 transition-colors">
                            <i class="fa-solid fa-right-to-bracket text-sm"></i>
                        </div>
                        <div>
                            <p class="text-blue-800 font-semibold text-[12px]">Login untuk akses lebih banyak layer</p>
                            <p class="text-blue-500 text-[10px]">Anda sedang melihat layer publik saja</p>
                        </div>
                        <i class="fa-solid fa-chevron-right text-blue-400 text-[10px] ml-auto"></i>
                    </a>
                @else
                    {{-- Tidak ada layer publik: tampilkan banner penuh --}}
                    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-center shadow-sm">
                        <div
                            class="w-12 h-12 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fa-solid fa-lock text-xl"></i>
                        </div>
                        <h3 class="text-slate-800 font-bold text-sm mb-1">Akses Terbatas</h3>
                        <p class="text-slate-500 text-[11px] leading-relaxed mb-3">
                            Silakan login untuk melihat daftar layer dan melakukan analisis data spasial.
                        </p>
                        <a href="{{ route('filament.admin.auth.login') }}"
                            class="inline-flex items-center gap-2 bg-blue-600 text-white text-[11px] font-bold px-4 py-2 rounded-xl hover:bg-blue-700 transition-colors">
                            <i class="fa-solid fa-right-to-bracket"></i> Login Sekarang
                        </a>
                    </div>
                @endif
            @endguest

            <!-- Empty State -->
            <div x-show="addedLayers.length === 0"
                class="text-center py-8 px-4 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                <div class="w-12 h-12 bg-blue-50 text-blue-500 rounded-full flex items-center justify-center mx-auto mb-3 shadow-inner">
                    <i class="fa-solid fa-layer-group text-lg"></i>
                </div>
                <h4 class="text-slate-700 font-bold text-xs mb-1">Belum Ada Layer</h4>
                <p class="text-slate-400 text-[10px] leading-relaxed mb-4">
                    Silakan klik tombol di atas untuk menambahkan data layer ke panel Anda.
                </p>
            </div>

            <template
                x-for="layer in layers.filter(l => addedLayers.includes(l.id) && (l.title || l.name).toLowerCase().includes(searchQuery.toLowerCase()))"
                :key="layer.id">
                <div
                    class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm hover:border-blue-300 transition-colors group">

                    <div class="flex items-center gap-3">
                        <input type="checkbox" x-model="layer.checked"
                            @change="$dispatch('toggle-layer', { layer: layer })"
                            class="w-5 h-5 rounded-lg text-blue-600 border-slate-300 focus:ring-blue-500 cursor-pointer transition-all">

                        <div class="flex-1 min-w-0">
                            <span class="block font-bold text-slate-700 text-sm truncate"
                                x-text="layer.title || layer.name"></span>
                            <span class="block text-[9px] text-slate-400 uppercase font-black"
                                x-text="layer.workspace"></span>
                        </div>

                        <button @click="$dispatch('zoom-to-layer', { layer: layer })"
                            class="text-slate-300 hover:text-emerald-600 p-2 rounded-lg hover:bg-emerald-50 transition-all"
                            title="Zoom ke Layer">
                            <i class="fa-solid fa-magnifying-glass-location text-xs"></i>
                        </button>
                        <button @click="$dispatch('open-table', { layer: layer })"
                            class="text-slate-300 hover:text-blue-600 p-2 rounded-lg hover:bg-blue-50 transition-all"
                            title="Lihat Tabel Data">
                            <i class="fa-solid fa-table-list text-xs"></i>
                        </button>
                        <button @click="removeLayer(layer)"
                            class="text-slate-300 hover:text-red-600 p-2 rounded-lg hover:bg-red-50 transition-all"
                            title="Hapus Layer dari Sidebar">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </div>

                    <!-- Layer Controls (Show when Checked) -->
                    <div x-show="layer.checked" x-collapse class="mt-4 pt-4 border-t border-slate-100 space-y-4">

                        <!-- Opacity Slider -->
                        <div class="space-y-1">
                            <div class="flex justify-between text-[10px] text-slate-400 font-black uppercase">
                                <span>Opacity</span>
                                <span class="text-blue-600" x-text="layer.opacity + '%'"></span>
                            </div>
                            <input type="range" x-model="layer.opacity"
                                @input="$dispatch('toggle-layer', { layer: layer })" min="0" max="100"
                                class="w-full h-1.5 bg-slate-100 rounded-lg appearance-none accent-blue-600 cursor-pointer">
                        </div>

                        <!-- ===== QUERY BUILDER ===== -->
                        <div class="space-y-2">

                            <!-- Header -->
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] text-slate-400 font-black uppercase tracking-wider">Filter
                                    Data</span>
                                <!-- Badge jumlah kondisi aktif -->
                                <span x-show="layer.cql_filter !== ''"
                                    class="text-[9px] bg-blue-100 text-blue-600 font-bold px-2 py-0.5 rounded-full">
                                    Aktif
                                </span>
                            </div>

                            <!-- Baris kondisi filter -->
                            <div class="space-y-2">
                                <template x-for="(row, index) in layer.filterRows" :key="index">
                                    <div class="space-y-1.5">

                                        <!-- Connector label (DAN) untuk baris ke-2 dst -->
                                        <div x-show="index > 0" class="flex items-center gap-2">
                                            <div class="flex-1 h-px bg-slate-100"></div>
                                            <span
                                                class="text-[9px] font-black text-blue-500 uppercase bg-blue-50 px-2 py-0.5 rounded-full">DAN</span>
                                            <div class="flex-1 h-px bg-slate-100"></div>
                                        </div>

                                        <div class="flex gap-1.5 items-center">

                                            <!-- Pilih Kolom -->
                                            <div class="relative flex-1 min-w-0">
                                                <i
                                                    class="fa-solid fa-table-columns absolute left-2 top-1/2 -translate-y-1/2 text-slate-300 text-[9px] pointer-events-none"></i>
                                                <input type="text" x-model="row.field" placeholder="Nama kolom"
                                                    class="w-full pl-6 pr-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[10px] outline-none focus:ring-1 focus:ring-blue-500 transition-all" />
                                            </div>

                                            <!-- Operator -->
                                            <select x-model="row.operator"
                                                class="py-1.5 px-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[10px] outline-none focus:ring-1 focus:ring-blue-500 transition-all cursor-pointer shrink-0"
                                                style="width:72px">
                                                <option value="=">=</option>
                                                <option value="<>">≠</option>
                                                <option value=">">&gt;</option>
                                                <option value=">=">&gt;=</option>
                                                <option value="<">&lt;</option>
                                                <option value="<=">&lt;=</option>
                                                <option value="LIKE">Memuat</option>
                                                <option value="IS NULL">Kosong</option>
                                                <option value="IS NOT NULL">Berisi</option>
                                            </select>

                                            <!-- Nilai -->
                                            <input type="text" x-model="row.value" placeholder="Nilai"
                                                x-show="row.operator !== 'IS NULL' && row.operator !== 'IS NOT NULL'"
                                                class="w-16 px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-[10px] outline-none focus:ring-1 focus:ring-blue-500 transition-all"
                                                @keydown.enter="applyBuilder(layer)" />
                                            <!-- Placeholder jika operator tidak butuh nilai -->
                                            <span x-show="row.operator === 'IS NULL' || row.operator === 'IS NOT NULL'"
                                                class="w-16 text-[9px] text-slate-300 italic text-center">
                                                —
                                            </span>

                                            <!-- Tombol hapus baris -->
                                            <button @click="removeRow(layer, index)"
                                                x-show="layer.filterRows.length > 1"
                                                class="w-6 h-6 flex items-center justify-center text-slate-300 hover:text-red-400 hover:bg-red-50 rounded-md transition-all shrink-0"
                                                title="Hapus kondisi">
                                                <i class="fa-solid fa-xmark text-[10px]"></i>
                                            </button>

                                        </div>
                                    </div>
                                </template>
                            </div>

                            <!-- Tombol Tambah Kondisi -->
                            <button @click="addRow(layer)"
                                class="w-full flex items-center justify-center gap-1.5 py-1.5 border border-dashed border-slate-200 rounded-lg text-[10px] text-slate-400 hover:border-blue-300 hover:text-blue-500 hover:bg-blue-50 transition-all">
                                <i class="fa-solid fa-plus text-[9px]"></i>
                                Tambah kondisi
                            </button>

                            <!-- Preview CQL (collapsed, hanya tampil jika ada filter aktif) -->
                            <div x-show="layer.cql_filter !== ''"
                                class="bg-slate-50 border border-slate-100 rounded-lg px-2.5 py-2 space-y-0.5">
                                <p class="text-[8px] text-slate-400 font-black uppercase">Query yang dikirim:</p>
                                <p class="text-[9px] text-blue-600 font-mono break-all leading-tight"
                                    x-text="layer.cql_filter"></p>
                            </div>

                            <!-- Tombol Terapkan & Reset -->
                            <div class="flex gap-1.5">
                                <button @click="applyBuilder(layer)"
                                    class="flex-1 flex items-center justify-center gap-1.5 py-2 bg-blue-600 text-white rounded-lg text-[10px] font-bold hover:bg-blue-700 transition-all shadow-sm">
                                    <i class="fa-solid fa-filter text-[9px]"></i>
                                    Terapkan Filter
                                </button>
                                <button @click="resetBuilder(layer)" x-show="layer.cql_filter !== ''"
                                    class="px-3 py-2 bg-slate-100 text-slate-500 rounded-lg text-[10px] font-bold hover:bg-red-50 hover:text-red-500 transition-all"
                                    title="Hapus semua filter">
                                    <i class="fa-solid fa-rotate-left text-[9px]"></i>
                                </button>
                            </div>

                        </div>
                        <!-- ===== END QUERY BUILDER ===== -->

                    </div>
                </div>
            </template>
        </div>

        <!-- Tab Content: LEGEND -->
        <template x-if="activeTab === 'legend'">
            <div class="space-y-4">
                <template x-for="layer in layers.filter(l => l.checked)" :key="'leg-' + layer.id">
                    <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100 shadow-sm transition-all">
                        <div class="flex items-center gap-2 mb-3 border-b border-slate-200 pb-2">
                            <div class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></div>
                            <p class="text-xs font-bold text-slate-700 truncate" x-text="layer.title || layer.name"></p>
                        </div>
                        <div class="flex justify-center bg-white p-3 rounded-xl border border-slate-100 overflow-hidden">
                            <img :src="`{{ route('map.api.wms-tile') }}?SERVICE=WMS&REQUEST=GetLegendGraphic&VERSION=1.0.0&FORMAT=image/png&LAYER=${layer.id}&legend_options=fontName:Arial;fontSize:10;fontAntiAliasing:true`"
                                loading="lazy" decoding="async"
                                class="max-w-full h-auto transform hover:scale-105 transition-transform" alt="Legenda">
                        </div>
                    </div>
                </template>
            </div>
        </template>

        <!-- Tab Content: BASEMAP -->
        <div x-show="activeTab === 'basemap'" x-transition class="grid grid-cols-2 gap-4 p-2">
            @foreach ($basemapGallery as $bm)
                <div @click="currentBasemapName = '{{ $bm->name }}'; $dispatch('change-basemap', { url: '{{ $bm->url }}', name: '{{ $bm->name }}' })"
                    class="group cursor-pointer">
                    <div class="relative aspect-square rounded-xl overflow-hidden border-2 transition-all shadow-sm"
                        :class="currentBasemapName === '{{ $bm->name }}' ? 'border-blue-600 ring-2 ring-blue-100' :
                            'border-slate-200 group-hover:border-blue-400'">
                        @php
                            $imageSrc = $bm->thumbnail
                                ? (Str::startsWith($bm->thumbnail, ['http', 'https'])
                                    ? $bm->thumbnail
                                    : asset('storage/' . $bm->thumbnail))
                                : 'https://placehold.co/200x200?text=No+Preview';
                        @endphp
                        <img src="{{ $imageSrc }}"
                            class="w-full h-full object-cover transition-transform group-hover:scale-110 duration-500">
                    </div>
                    <p class="text-[10px] mt-2 text-center font-bold text-slate-600 uppercase tracking-tighter"
                        :class="currentBasemapName === '{{ $bm->name }}' ? 'text-blue-600' : ''">
                        {{ $bm->name }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Footer / Status -->
    <div class="p-4 bg-slate-50 border-t border-slate-200 shrink-0">
        <div
            class="flex items-center gap-3 bg-white p-3 rounded-2xl border border-slate-200 shadow-sm transition-all hover:shadow-md">
            <div class="relative">
                <div
                    class="w-8 h-8 rounded-lg bg-[#0f172a] flex items-center justify-center text-white font-bold text-[10px]">
                    GS</div>
                <div class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></div>
            </div>

            <div class="min-w-0 flex-1">
                <p class="text-[11px] font-black text-slate-800 truncate uppercase tracking-tighter">GeoServer Status
                </p>
                <div class="flex items-center gap-1">
                    <div class="w-1 h-1 rounded-full {{ $geoserverOnline ? 'bg-emerald-500' : 'bg-red-500' }} animate-pulse"></div>
                    <p class="text-[9px] {{ $geoserverOnline ? 'text-emerald-600' : 'text-red-600' }} font-bold uppercase">
                        {{ $geoserverOnline ? 'Service Online' : 'Service Offline' }}
                    </p>
                </div>
            </div>

            @auth
                <div class="pl-3 border-l border-slate-100">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="group flex flex-col items-center gap-0.5 text-red-500 hover:text-red-700 transition-colors"
                            title="Keluar dari Sesi">
                            <i class="fa-solid fa-power-off text-[12px]"></i>
                            <span class="text-[8px] font-black uppercase tracking-tighter">Logout</span>
                        </button>
                    </form>
                </div>
            @endauth
        </div>
    </div>

    <!-- Add Data Slide-over Panel -->
    <div x-show="showAddDataPanel"
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        class="absolute inset-0 bg-white z-50 flex flex-col overflow-hidden shadow-2xl" x-cloak>

        <!-- Panel Header -->
        <div class="p-6 bg-[#0f172a] text-white shrink-0">
            <div class="flex items-center gap-3">
                <button @click="showAddDataPanel = false" 
                    class="w-8 h-8 rounded-lg bg-slate-800 border border-slate-700 flex items-center justify-center text-slate-400 hover:text-white hover:bg-slate-700 transition-all"
                    title="Kembali">
                    <i class="fa-solid fa-arrow-left text-xs"></i>
                </button>
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-tighter">Tambah Data</h2>
                    <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest">Katalog Layer GeoServer</p>
                </div>
            </div>
        </div>

        <!-- Search Area -->
        <div class="px-4 py-3 bg-white border-b border-slate-100 shrink-0">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                <input type="text" x-model="modalSearchQuery" placeholder="Cari layer data..."
                    class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 outline-none transition-all">
            </div>
        </div>

        <!-- Scrollable Catalog List -->
        <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain touch-pan-y px-4 pt-4 pb-[calc(6rem+env(safe-area-inset-bottom))] sm:pb-4 custom-scrollbar space-y-4 bg-slate-50">
            <!-- Empty state when no groups have matching layers -->
            <template x-if="getGroupedLayers().length === 0">
                <div class="text-center py-8 px-4 bg-white rounded-2xl border border-slate-200 shadow-sm animate-fadeIn">
                    <div class="w-10 h-10 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-2">
                        <i class="fa-solid fa-face-frown text-md"></i>
                    </div>
                    <p class="text-slate-500 font-bold text-[11px]">Tidak Ada Layer Ditemukan</p>
                    <p class="text-slate-400 text-[9px] leading-relaxed mt-1">Coba gunakan kata kunci pencarian yang lain.</p>
                </div>
            </template>

            <!-- Group Loop -->
            <template x-for="group in getGroupedLayers()" :key="group.name">
                <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm animate-fadeIn">
                    <!-- Group Header (Accordion Toggle) -->
                    <button @click="toggleProject(group.name)"
                        class="w-full flex items-center justify-between px-4 py-3 bg-slate-50 border-b border-slate-100 hover:bg-slate-100 transition-colors">
                        <div class="flex items-center">
                            <i class="fa-solid text-blue-500 mr-2 text-sm" 
                               :class="isProjectOpen(group.name) ? 'fa-folder-open' : 'fa-folder'"></i>
                            <span class="font-extrabold text-slate-700 text-xs uppercase tracking-wider" x-text="group.name"></span>
                            <span class="ml-2 px-1.5 py-0.5 text-[9px] bg-blue-50 text-blue-600 rounded-md font-bold" x-text="group.layers.length"></span>
                        </div>
                        <i class="fa-solid text-slate-400 text-[10px] transition-transform duration-200" 
                           :class="isProjectOpen(group.name) ? 'rotate-90' : ''"
                           style="transform-origin: center;">
                            <i class="fa-solid fa-chevron-right"></i>
                        </i>
                    </button>

                    <!-- Group Layers List -->
                    <div x-show="isProjectOpen(group.name)" class="divide-y divide-slate-100">
                        <template x-for="layer in group.layers" :key="'add-' + layer.id">
                            <div class="p-4 flex items-center justify-between hover:bg-slate-50/50 transition-colors group">
                                <div class="min-w-0 flex-1 pr-3">
                                    <span class="block font-bold text-slate-700 text-xs truncate"
                                        x-text="layer.title || layer.name"></span>
                                    <span class="block text-[8px] text-slate-400 uppercase font-black"
                                        x-text="layer.workspace"></span>
                                </div>

                                <!-- Action Button -->
                                <div class="shrink-0">
                                    <template x-if="addedLayers.includes(layer.id)">
                                        <button @click="removeLayer(layer)"
                                            class="flex items-center gap-1.5 px-3 py-1.5 bg-red-50 text-red-600 rounded-xl text-[9px] font-bold hover:bg-red-100 hover:text-red-700 transition-all">
                                            <i class="fa-solid fa-trash-can"></i>
                                            Hapus
                                        </button>
                                    </template>
                                    <template x-if="!addedLayers.includes(layer.id)">
                                        <button @click="addLayer(layer)"
                                            class="flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 text-white rounded-xl text-[9px] font-bold hover:bg-blue-700 hover:shadow-lg hover:shadow-blue-500/20 transition-all shadow-sm">
                                            <i class="fa-solid fa-plus"></i>
                                            Tambah
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
</aside>
