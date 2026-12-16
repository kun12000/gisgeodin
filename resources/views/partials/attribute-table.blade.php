<div id="attribute-panel" x-show="showTable" x-cloak
    class="fixed bottom-0 right-0 bg-white z-[1002] border-t flex flex-col shadow-2xl transition-[left] duration-300"
    :class="sidebarOpen ? 'left-0 md:left-[350px]' : 'left-0'" :style="'height: ' + tableHeight + 'px'">

    <div class="absolute top-0 left-0 right-0 h-1.5 cursor-ns-resize hover:bg-blue-500/40 z-[1004]"
        @mousedown="isResizing = true; const startY = $event.clientY; const startHeight = tableHeight; 
            const onMouseMove = (e) => { 
                if (!isResizing) return; 
                tableHeight = Math.max(150, Math.min(window.innerHeight * 0.85, startHeight + (startY - e.clientY))); 
            };
            const onMouseUp = () => { isResizing = false; window.removeEventListener('mousemove', onMouseMove); };
            window.addEventListener('mousemove', onMouseMove); window.addEventListener('mouseup', onMouseUp);">
    </div>

    <div class="bg-[#0f172a] px-4 py-2.5 flex flex-wrap justify-between items-center gap-2 shrink-0 border-b border-slate-700">
        <div class="flex flex-wrap items-center gap-3 sm:gap-6 min-w-0">
            <div class="flex flex-col min-w-0">
                <span class="text-[9px] text-slate-500 font-black uppercase tracking-widest leading-none">Layer
                    Aktif</span>
                <span class="text-[12px] font-bold text-blue-400 truncate max-w-[140px] sm:max-w-[200px]" x-text="activeTableName"></span>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <div class="relative">
                    <i
                        class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-[10px]"></i>
                    <input type="text" x-model.debounce.500ms="tableSearch" placeholder="Cari data..."
                        class="bg-slate-800 text-white text-[11px] pl-8 pr-3 py-1.5 rounded-lg border border-slate-700 w-40 sm:w-64 focus:ring-1 focus:ring-blue-500 outline-none transition-all">
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    <button @click="exportTableData('csv')" title="Unduh CSV"
                        class="bg-emerald-500/20 hover:bg-emerald-500/40 text-emerald-400 text-[10px] font-bold px-3 py-1.5 rounded-lg border border-emerald-500/30 flex items-center gap-2 transition-all">
                        <i class="fa-solid fa-file-csv"></i> CSV
                    </button>
                    <button @click="exportTableData('geojson')" title="Unduh GeoJSON"
                        class="bg-blue-500/20 hover:bg-blue-500/40 text-blue-400 text-[10px] font-bold px-3 py-1.5 rounded-lg border border-blue-500/30 flex items-center gap-2 transition-all">
                        <i class="fa-solid fa-earth-asia"></i> GeoJSON
                    </button>
                    <button x-show="isFilteredByMap || tableSearch !== ''" @click="resetTable()" x-transition
                        class="bg-amber-500/20 hover:bg-amber-500/40 text-amber-400 text-[10px] font-bold px-3 py-1.5 rounded-lg border border-amber-500/30 flex items-center gap-2 transition-all">
                        <i class="fa-solid fa-rotate-left"></i> Reset
                    </button>
                </div>
            </div>
        </div>

        <button @click="showTable = false" class="text-slate-400 hover:text-red-500 transition-all">
            <i class="fa-solid fa-circle-xmark text-xl"></i>
        </button>
    </div>

    <div x-show="isLoading" class="h-1 w-full bg-slate-800 shrink-0">
        <div class="w-full h-full bg-blue-500 animate-pulse"></div>
    </div>

    <div class="flex-1 overflow-auto bg-white custom-scrollbar relative">
        <table class="w-full border-collapse">
            <thead class="sticky top-0 bg-slate-50 shadow-sm z-10">
                <tr>
                    <th
                        class="p-3 border-b text-[10px] text-slate-400 uppercase font-black text-center w-12 bg-slate-50">
                        No</th>
                    <template x-for="col in tableColumns" :key="'h-' + col.name">
                        <th x-show="col.visible"
                            class="p-3 border-b text-[10px] text-slate-500 uppercase font-black text-left whitespace-nowrap bg-slate-50"
                            x-text="col.name"></th>
                    </template>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 transition-opacity duration-300"
                :class="isLoading ? 'opacity-40 pointer-events-none' : ''">
                <template x-for="(row, idx) in tableData" :key="row._rowId">
                    <tr class="transition-colors border-l-4 cursor-pointer"
                        @click="activeRowId = row._rowId"
                        :class="activeRowId === row._rowId ? 'bg-amber-50 border-amber-500' : 'hover:bg-blue-50/50 border-transparent'">

                        <td class="p-2.5 text-[11px] text-center font-mono cursor-pointer"
                            :class="activeRowId === row._rowId ? 'bg-amber-500 text-white font-black' : 'text-slate-400 hover:text-blue-600 hover:font-bold'"
                            @click="selectFeature(row)">
                            <span x-text="((tablePage - 1) * 50) + (idx + 1)"></span>
                            <i x-show="activeRowId === row._rowId" class="fa-solid fa-location-dot ml-1 text-[9px]"></i>
                        </td>

                        <template x-for="col in tableColumns" :key="'c-' + row._rowId + '-' + col.name">
                            <td x-show="col.visible"
                                class="p-2.5 text-[12px] text-slate-600 whitespace-nowrap border-r border-slate-50">
                                <div x-data="{ editing: false, tempValue: '' }">
                                    <template x-if="editing">
                                        <input x-ref="inputField"
                                            class="w-full bg-white border border-blue-500 px-2 py-1 rounded outline-none text-[12px]"
                                            x-model="tempValue" @click.away="editing = false"
                                            @keydown.escape="editing = false"
                                            @keydown.enter="if(tempValue !== row[col.name]) { row[col.name] = tempValue; window.saveFeatureWfst(activeTableName, row, col.name, tempValue); } editing = false;">
                                    </template>
                                    <template x-if="!editing">
                                        <div class="flex justify-between items-center group/cell min-h-[22px] cursor-text"
                                            @click="activeRowId = row._rowId; if(!['id', 'gid', 'objectid', 'geom', 'geometry', 'shape'].includes(col.name.toLowerCase())) { tempValue = row[col.name] || ''; editing = true; $nextTick(() => $refs.inputField?.focus()) } else { selectFeature(row) }">
                                            <span x-text="row[col.name] || '-'"
                                                :class="['id', 'gid', 'objectid'].includes(col.name.toLowerCase()) ?
                                                    'text-slate-400 italic' : 'text-slate-700'"></span>
                                            <i x-show="!['id', 'gid', 'objectid', 'geom', 'geometry', 'shape'].includes(col.name.toLowerCase())"
                                                class="fa-solid fa-pencil text-[9px] text-blue-400 opacity-0 group-hover/cell:opacity-100 transition-opacity ml-2"></i>
                                        </div>
                                    </template>
                                </div>
                            </td>
                        </template>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div
        class="bg-slate-50 px-4 py-1.5 border-t border-slate-200 flex justify-between items-center text-[10px] text-slate-500 font-medium shrink-0">
        <div>Menampilkan <span class="text-slate-800" x-text="tableData.length"></span> dari <span
                class="text-slate-800" x-text="totalData || 0"></span> data</div>
        <div class="flex items-center gap-6">
            <div x-show="lastPage > 1 && !isFilteredByMap" class="flex items-center gap-3">
                <button @click="if(tablePage > 1) tablePage--" :disabled="tablePage <= 1"
                    class="px-2.5 py-1 bg-white border border-slate-300 rounded hover:bg-slate-100 disabled:opacity-30">
                    <i class="fa-solid fa-chevron-left"></i> Prev
                </button>
                <span>Hal <span class="font-bold text-slate-700" x-text="tablePage"></span> / <span
                        class="font-bold text-slate-700" x-text="lastPage"></span></span>
                <button @click="if(tablePage < lastPage) tablePage++" :disabled="tablePage >= lastPage"
                    class="px-2.5 py-1 bg-white border border-slate-300 rounded hover:bg-slate-100 disabled:opacity-30">
                    Next <i class="fa-solid fa-chevron-right"></i>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <span><kbd class="bg-white border rounded px-1 text-[9px]">Enter</kbd> Simpan</span>
                <span><kbd class="bg-white border rounded px-1 text-[9px]">Esc</kbd> Batal</span>
            </div>
        </div>
    </div>
</div>
