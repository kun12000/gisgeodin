import "./bootstrap";
// resources/js/app.js

document.addEventListener("alpine:init", () => {
    Alpine.data("attributePanel", () => ({
        // State
        tablePage: 1,
        tablePageSize: 10,
        tableSearch: "",
        tableData: [], // Data ini nanti diisi saat layer diklik

        // Computed
        get filteredData() {
            if (!this.tableSearch) return this.tableData;
            return this.tableData.filter((row) =>
                Object.values(row).some((val) =>
                    String(val)
                        .toLowerCase()
                        .includes(this.tableSearch.toLowerCase())
                )
            );
        },

        // Methods
        getPaginatedData() {
            const start = (this.tablePage - 1) * this.tablePageSize;
            const end = start + this.tablePageSize;
            return this.filteredData.slice(start, end);
        },

        // Tambahkan fungsi pendukung lainnya di sini
        resetTable() {
            this.tableSearch = "";
            this.tablePage = 1;
        },
    }));
});
