/**
 * @fileoverview Motor Unificado de Paginación Estricta (10/25/50/100) sin Scrollbar Vertical Excesivo - PLA-124
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    class RiDataGrid {
        constructor(config) {
            this.gridId = config.gridId;
            this.tbody = typeof config.tbody === 'string' ? document.getElementById(config.tbody) : config.tbody;
            this.searchInput = typeof config.searchInput === 'string' ? document.getElementById(config.searchInput) : config.searchInput;
            this.perPage = Math.min(30, Math.max(10, Number(config.perPage || 10)));
            if (![10, 20, 30].includes(this.perPage)) this.perPage = 10;
            this.currentPage = 1;
            this.emptyMessage = config.emptyMessage || 'No se encontraron registros con los criterios actuales.';
            this.filterFn = typeof config.filterFn === 'function' ? config.filterFn : null;
            this.onPageChange = typeof config.onPageChange === 'function' ? config.onPageChange : null;
            this.serverMode = Boolean(this.onPageChange);
            this.serverMeta = { total: 0, per_page: this.perPage, current_page: 1, last_page: 1 };

            this._bindFooterControls();
            this._bindSearch();
            if (!this.serverMode) {
                this.refresh();
            }
        }

        _bindFooterControls() {
            const safeId = this.gridId.replace(/[^A-Za-z0-9_-]/g, '_');
            this.rangoEl = document.getElementById(safeId + 'Rango');
            this.totalEl = document.getElementById(safeId + 'Total');
            this.paginaEl = document.getElementById(safeId + 'Pagina');
            this.perPageEl = document.getElementById(safeId + 'PerPage') || document.querySelector(`[data-ri-grid-perpage="${safeId}"]`);
            this.prevBtn = document.getElementById(safeId + 'Prev');
            this.nextBtn = document.getElementById(safeId + 'Next');

            if (this.perPageEl) {
                this.perPageEl.value = String(this.perPage);
                this.perPageEl.onchange = () => {
                    this.perPage = Math.min(30, Math.max(10, Number(this.perPageEl.value || 10)));
                    this.currentPage = 1;
                    this._notifyOrRefresh();
                };
            }
            if (this.prevBtn) {
                this.prevBtn.onclick = () => {
                    if (this.currentPage > 1) {
                        this.currentPage--;
                        this._notifyOrRefresh();
                    }
                };
            }
            if (this.nextBtn) {
                this.nextBtn.onclick = () => {
                    this.currentPage++;
                    this._notifyOrRefresh();
                };
            }
        }

        _bindSearch() {
            if (!this.searchInput) return;
            let timer = null;
            this.searchInput.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    this.currentPage = 1;
                    this._notifyOrRefresh();
                }, this.serverMode ? 260 : 80);
            });
        }

        _notifyOrRefresh() {
            if (this.serverMode) {
                this.onPageChange({
                    page: this.currentPage,
                    perPage: this.perPage,
                    query: this.searchInput ? String(this.searchInput.value || '').trim() : '',
                });
            } else {
                this.refresh();
            }
        }

        setServerMeta(meta) {
            this.serverMeta = Object.assign({ total: 0, per_page: this.perPage, current_page: 1, last_page: 1 }, meta || {});
            this.currentPage = Number(this.serverMeta.current_page || 1);
            this.perPage = Number(this.serverMeta.per_page || this.perPage);
            const total = Number(this.serverMeta.total || 0);
            const lastPage = Math.max(1, Number(this.serverMeta.last_page || 1));
            const start = total === 0 ? 0 : ((this.currentPage - 1) * this.perPage) + 1;
            const end = Math.min(total, this.currentPage * this.perPage);
            this._renderFooter(start, end, total, lastPage);
        }

        refresh() {
            if (!this.tbody || this.serverMode) return;
            const prevEmpty = this.tbody.querySelector('[data-ri-empty-row="1"]');
            if (prevEmpty) prevEmpty.remove();

            const esTabla = this.tbody.tagName === 'TBODY';
            const allRows = esTabla
                ? Array.from(this.tbody.querySelectorAll('tr')).filter((tr) => tr.dataset.riStaticEmpty !== '1')
                : Array.from(this.tbody.children).filter((el) => el.hasAttribute('data-ri-item'));
            const query = this.searchInput ? String(this.searchInput.value || '').trim().toLowerCase() : '';

            const matched = allRows.filter((tr) => {
                if (tr.dataset.riOculto === '1') return false;
                if (this.filterFn) return Boolean(this.filterFn(tr, query));
                if (!query) return true;
                return (tr.textContent || '').toLowerCase().includes(query);
            });

            const total = matched.length;
            const lastPage = Math.max(1, Math.ceil(total / this.perPage));
            if (this.currentPage > lastPage) this.currentPage = lastPage;
            if (this.currentPage < 1) this.currentPage = 1;

            const startIdx = (this.currentPage - 1) * this.perPage;
            const endIdx = Math.min(total, startIdx + this.perPage);

            const visibleSet = new Set(matched.slice(startIdx, endIdx));
            allRows.forEach((tr) => {
                tr.classList.toggle('hidden', !visibleSet.has(tr));
            });

            if (total === 0) {
                if (esTabla) {
                    const cols = this.tbody.closest('table')?.querySelectorAll('thead th').length || 6;
                    const emptyTr = document.createElement('tr');
                    emptyTr.dataset.riEmptyRow = '1';
                    const td = document.createElement('td');
                    td.colSpan = cols;
                    td.className = 'px-4 py-8 text-center text-xs font-semibold text-slate-500 dark:text-slate-400';
                    td.textContent = this.emptyMessage;
                    emptyTr.appendChild(td);
                    this.tbody.appendChild(emptyTr);
                } else {
                    const emptyDiv = document.createElement('div');
                    emptyDiv.dataset.riEmptyRow = '1';
                    emptyDiv.className = 'px-4 py-8 text-center text-xs font-semibold text-slate-500 dark:text-slate-400';
                    emptyDiv.textContent = this.emptyMessage;
                    this.tbody.appendChild(emptyDiv);
                }
            }

            this._renderFooter(total === 0 ? 0 : startIdx + 1, endIdx, total, lastPage);
        }

        _renderFooter(start, end, total, lastPage) {
            if (this.rangoEl) this.rangoEl.textContent = `${start}–${end}`;
            if (this.totalEl) this.totalEl.textContent = String(total);
            if (this.paginaEl) this.paginaEl.textContent = `Pág. ${this.currentPage} de ${lastPage}`;
            if (this.prevBtn) this.prevBtn.disabled = this.currentPage <= 1;
            if (this.nextBtn) this.nextBtn.disabled = this.currentPage >= lastPage;
        }
    }

    /**
     * Auto-inicialización declarativa para tablas y listas marcadas con `data-ri-autolist`.
     */
    window.RetoIguana.dataGrids = window.RetoIguana.dataGrids || {};
    function autoMountAll(root = document) {
        const nodes = root.querySelectorAll('[data-ri-autolist]');
        const instances = [];
        nodes.forEach((tbody) => {
            const gridId = tbody.getAttribute('data-ri-autolist');
            if (!gridId) return;
            if (tbody.dataset.riGridBound === '1' && window.RetoIguana.dataGrids[gridId]) return;
            const searchId = tbody.getAttribute('data-ri-search') || '';
            const emptyMsg = tbody.getAttribute('data-ri-empty') || undefined;
            tbody.dataset.riGridBound = '1';
            const inst = new RiDataGrid({
                gridId,
                tbody,
                searchInput: searchId ? document.getElementById(searchId) : null,
                emptyMessage: emptyMsg,
            });
            window.RetoIguana.dataGrids[gridId] = inst;
            instances.push(inst);
        });
        return instances;
    }

    window.RetoIguana.obtenerDataGrid = (gridId) => window.RetoIguana.dataGrids[gridId] || null;
    window.RetoIguana.RiDataGrid = RiDataGrid;
    window.RetoIguana.autoMountDataGrids = autoMountAll;
})(window, document);
