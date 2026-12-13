document.addEventListener('DOMContentLoaded', () => {
    // 1. Collapsible Sidebar State + Global Shortcuts (Ctrl+K search, F9 POS)
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            const gSearch = document.getElementById('globalQuickSearch');
            if (gSearch) {
                e.preventDefault();
                gSearch.focus();
                gSearch.select();
            }
        } else if (e.key === 'F9' && !document.getElementById('posForm')) {
            const base = (window.__ERP_BASE__ || '').replace(/\/$/, '');
            window.location.href = base + '/pos';
        }
    });

    const toggleBtn = document.getElementById('sidebarToggleBtn');
    if (toggleBtn) {
        const saved = localStorage.getItem('erp_sidebar_collapsed');
        if (saved === '1') {
            document.body.classList.add('sidebar-collapsed');
        }
        toggleBtn.addEventListener('click', () => {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem(
                'erp_sidebar_collapsed',
                document.body.classList.contains('sidebar-collapsed') ? '1' : '0'
            );
        });
    }

    // 2. Auto-dismiss flash alerts after 6 seconds
    document.querySelectorAll('.alert[data-auto-dismiss="true"]').forEach((el) => {
        setTimeout(() => {
            if (window.bootstrap && bootstrap.Alert) {
                bootstrap.Alert.getOrCreateInstance(el).close();
            }
        }, 6000);
    });

    // 3. Bootstrap form validation feedback
    document.querySelectorAll('form.needs-validation').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // 4. Universal Stitch DataTable Engine (Search + Column Filter + Pagination)
    function initDataTable(table) {
        if (table.dataset.noDt === 'true' || table.dataset.dtInit === '1') return;
        const tbody = table.querySelector('tbody');
        if (!tbody) return;

        // Ignore small invoice line tables with form inputs inside rows
        if (tbody.querySelector('input[type="number"], select')) return;

        const allRows = Array.from(tbody.querySelectorAll('tr')).filter((tr) => {
            const cells = tr.querySelectorAll('td');
            return !(cells.length === 1 && cells[0].hasAttribute('colspan'));
        });

        table.dataset.dtInit = '1';
        const card = table.closest('.erp-card');
        const responsiveWrap = table.closest('.table-responsive') || table.parentElement;
        if (!responsiveWrap) return;

        let pageSize = parseInt(table.dataset.dtPageSize || '10', 10);
        let currentPage = 1;
        let query = '';
        let filterVal = '';

        // Detect filter column (explicit data-dt-filter-col or auto badge column)
        let filterCol = table.dataset.dtFilterCol !== undefined ? parseInt(table.dataset.dtFilterCol, 10) : -1;
        let filterLabel = table.dataset.dtFilterLabel || 'Filter';
        if (filterCol < 0 && allRows.length > 0) {
            const ths = Array.from(table.querySelectorAll('thead th'));
            const candidateIdx = ths.findIndex((th) => /^(status|type|mode|nature|module|category)$/i.test(th.textContent.trim()));
            if (candidateIdx >= 0) {
                filterCol = candidateIdx;
                filterLabel = ths[candidateIdx].textContent.trim();
            }
        }

        // Gather unique filter values
        const filterOptions = new Set();
        if (filterCol >= 0) {
            allRows.forEach((tr) => {
                const cell = tr.children[filterCol];
                if (!cell) return;
                const badge = cell.querySelector('.badge, .stitch-pill');
                const txt = (badge ? badge.textContent : cell.textContent).trim().replace(/\s+/g, ' ');
                if (txt && txt.length <= 32) {
                    filterOptions.add(txt);
                }
            });
        }

        // Create Toolbar
        const toolbar = document.createElement('div');
        toolbar.className = 'erp-dt-toolbar';

        const leftGroup = document.createElement('div');
        leftGroup.className = 'd-flex flex-wrap align-items-center gap-2 flex-grow-1';

        const searchWrap = document.createElement('div');
        searchWrap.className = 'input-group input-group-sm erp-dt-search';
        searchWrap.innerHTML = `<span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
            <input type="search" class="form-control" placeholder="Search records...">`;
        const searchInput = searchWrap.querySelector('input');
        leftGroup.appendChild(searchWrap);

        let filterSelect = null;
        if (filterOptions.size > 1) {
            filterSelect = document.createElement('select');
            filterSelect.className = 'form-select form-select-sm erp-dt-filter';
            const defOpt = document.createElement('option');
            defOpt.value = '';
            defOpt.textContent = `All ${filterLabel}`;
            filterSelect.appendChild(defOpt);
            Array.from(filterOptions).sort().forEach((val) => {
                const opt = document.createElement('option');
                opt.value = val.toLowerCase();
                opt.textContent = val;
                filterSelect.appendChild(opt);
            });
            leftGroup.appendChild(filterSelect);
        }

        const rightGroup = document.createElement('div');
        rightGroup.className = 'd-flex align-items-center gap-2';
        rightGroup.innerHTML = `<span class="small text-muted d-none d-sm-inline">Rows</span>`;
        const sizeSelect = document.createElement('select');
        sizeSelect.className = 'form-select form-select-sm erp-dt-size';
        [10, 25, 50, 100, 0].forEach((n) => {
            const opt = document.createElement('option');
            opt.value = String(n);
            opt.textContent = n === 0 ? 'All' : String(n);
            if (n === pageSize) opt.selected = true;
            sizeSelect.appendChild(opt);
        });
        rightGroup.appendChild(sizeSelect);

        toolbar.appendChild(leftGroup);
        toolbar.appendChild(rightGroup);
        responsiveWrap.parentNode.insertBefore(toolbar, responsiveWrap);

        // Dynamic empty filter row
        const colSpan = Math.max(1, table.querySelectorAll('thead th').length);
        const noMatchRow = document.createElement('tr');
        noMatchRow.className = 'erp-dt-empty';
        noMatchRow.style.display = 'none';
        noMatchRow.innerHTML = `<td colspan="${colSpan}" class="text-center text-muted py-4">No matching records found.</td>`;
        tbody.appendChild(noMatchRow);

        // Footer Pagination
        const footer = document.createElement('div');
        footer.className = 'erp-dt-footer';
        const infoEl = document.createElement('div');
        infoEl.className = 'small text-muted tabular-nums';
        const navEl = document.createElement('nav');
        navEl.setAttribute('aria-label', 'Table pagination');
        const ulEl = document.createElement('ul');
        ulEl.className = 'pagination pagination-sm mb-0';
        navEl.appendChild(ulEl);
        footer.appendChild(infoEl);
        footer.appendChild(navEl);
        responsiveWrap.parentNode.insertBefore(footer, responsiveWrap.nextSibling);

        function render() {
            const q = query.trim().toLowerCase();
            const matched = allRows.filter((tr) => {
                if (q && !tr.textContent.toLowerCase().includes(q)) return false;
                if (filterVal && filterCol >= 0) {
                    const cell = tr.children[filterCol];
                    const badge = cell ? cell.querySelector('.badge, .stitch-pill') : null;
                    const txt = (badge ? badge.textContent : (cell ? cell.textContent : '')).trim().replace(/\s+/g, ' ').toLowerCase();
                    if (txt !== filterVal) return false;
                }
                return true;
            });

            const total = matched.length;
            const effSize = pageSize === 0 ? Math.max(1, total) : pageSize;
            const totalPages = Math.max(1, Math.ceil(total / effSize));
            if (currentPage > totalPages) currentPage = totalPages;

            const startIdx = (currentPage - 1) * effSize;
            const endIdx = startIdx + effSize;

            allRows.forEach((tr) => { tr.style.display = 'none'; });
            matched.forEach((tr, idx) => {
                if (idx >= startIdx && idx < endIdx) {
                    tr.style.display = '';
                }
            });

            noMatchRow.style.display = (allRows.length > 0 && total === 0) ? '' : 'none';

            if (allRows.length === 0) {
                infoEl.textContent = '0 entries';
                ulEl.innerHTML = '';
                footer.style.display = card ? '' : 'none';
                return;
            }

            const showFrom = total === 0 ? 0 : startIdx + 1;
            const showTo = Math.min(total, endIdx);
            infoEl.textContent = `Showing ${showFrom} to ${showTo} of ${total} entries`;

            ulEl.innerHTML = '';
            if (totalPages <= 1) return;

            const addPageBtn = (label, targetPage, disabled, active) => {
                const li = document.createElement('li');
                li.className = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`;
                const a = document.createElement('button');
                a.type = 'button';
                a.className = 'page-link';
                a.textContent = label;
                if (!disabled && !active) {
                    a.addEventListener('click', () => {
                        currentPage = targetPage;
                        render();
                    });
                }
                li.appendChild(a);
                ulEl.appendChild(li);
            };

            addPageBtn('«', currentPage - 1, currentPage === 1, false);
            const winStart = Math.max(1, currentPage - 2);
            const winEnd = Math.min(totalPages, currentPage + 2);
            if (winStart > 1) {
                addPageBtn('1', 1, false, false);
                if (winStart > 2) addPageBtn('...', 1, true, false);
            }
            for (let p = winStart; p <= winEnd; p++) {
                addPageBtn(String(p), p, false, p === currentPage);
            }
            if (winEnd < totalPages) {
                if (winEnd < totalPages - 1) addPageBtn('...', totalPages, true, false);
                addPageBtn(String(totalPages), totalPages, false, false);
            }
            addPageBtn('»', currentPage + 1, currentPage === totalPages, false);
        }

        searchInput.addEventListener('input', () => {
            query = searchInput.value;
            currentPage = 1;
            render();
        });
        if (filterSelect) {
            filterSelect.addEventListener('change', () => {
                filterVal = filterSelect.value;
                currentPage = 1;
                render();
            });
        }
        sizeSelect.addEventListener('change', () => {
            pageSize = parseInt(sizeSelect.value, 10);
            currentPage = 1;
            render();
        });

        render();
    }

    document.querySelectorAll('.erp-card table.table').forEach(initDataTable);
});
