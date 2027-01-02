(() => {
    const cfg  = window.OVERDUE_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    let activeTab    = cfg.activeTab === 'fines' ? 'fines' : 'overdue';
    let overdueMap   = cfg.overdueItems || {};
    let fineMap      = cfg.fineItems || {};
    let canManage    = Boolean(cfg.canManage);
    let ovController = null;
    let fnController = null;
    let ovTimer      = null;
    let fnTimer      = null;

    const esc = (str) => String(str ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));

    const formatMoney = (val) => `${Number(val || 0).toLocaleString('vi-VN')}đ`;

    const formatDateVn = (iso) => {
        if (!iso || typeof iso !== 'string') return '-';
        const parts = iso.slice(0, 10).split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : iso;
    };

    const addDays = (iso, days) => {
        const dt = new Date(`${iso.slice(0, 10)}T00:00:00`);
        dt.setDate(dt.getDate() + days);
        return `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
    };

    const showAjaxError = (msg) => {
        const box  = byId('ajaxErrorAlert');
        const text = byId('ajaxErrorText');
        if (!box || !text) return;
        text.textContent = msg;
        box.classList.remove('d-none');
    };

    const hideAjaxError = () => byId('ajaxErrorAlert')?.classList.add('d-none');

    const updateStats = (stats) => {
        if (!stats) return;
        if (byId('kpi_overdue_count')) byId('kpi_overdue_count').textContent = String(stats.overdue_count ?? 0);
        if (byId('kpi_overdue_books')) byId('kpi_overdue_books').textContent = String(stats.overdue_books ?? 0);
        if (byId('kpi_unpaid_amount')) byId('kpi_unpaid_amount').textContent = formatMoney(stats.unpaid_amount);
        if (byId('kpi_paid_amount'))   byId('kpi_paid_amount').textContent   = formatMoney(stats.paid_amount);
        if (byId('badge_overdue_tab')) byId('badge_overdue_tab').textContent = String(stats.overdue_count ?? 0);
        if (byId('badge_fines_tab'))   byId('badge_fines_tab').textContent   = String(stats.active_fines ?? 0);
    };

    const clearBadDate = (el) => {
        if (!el) return;
        el.value = '';
        if (el.validity?.badInput) {
            el.type = 'text';
            el.value = '';
            el.type = 'date';
        }
    };

    function switchTab(tab) {
        activeTab = (tab === 'fines') ? 'fines' : 'overdue';
        byId('tab-overdue-btn')?.classList.toggle('active', activeTab === 'overdue');
        byId('tab-fines-btn')?.classList.toggle('active', activeTab === 'fines');
        byId('pane-overdue')?.classList.toggle('d-none', activeTab !== 'overdue');
        byId('pane-fines')?.classList.toggle('d-none', activeTab !== 'fines');

        const qs  = activeTab === 'fines' ? buildFineParams(1).toString() : buildOverdueParams(1).toString();
        const url = cfg.pageUrl + (qs ? `?${qs}` : '');
        window.history.replaceState(null, '', url);
    }

    // ============== AJAX TAB 1: QUÁ HẠN ==============
    function buildOverdueParams(page) {
        const params  = new URLSearchParams();
        const keyword = byId('ov_keyword')?.value.trim() || '';
        const mode    = byId('ov_mode')?.value || 'qua_han';
        const state   = byId('ov_state')?.value || '';
        const limit   = parseInt(byId('ov_limit')?.value || '10', 10);

        if (keyword) params.set('keyword', keyword);
        if (mode !== 'qua_han') params.set('mode', mode);
        if (state) params.set('state', state);
        if (limit !== 10) params.set('limit', String(limit));
        if (page > 1) params.set('page', String(page));
        return params;
    }

    function syncOverdueExportLinks(baseParams) {
        const exportParams = new URLSearchParams(baseParams);
        exportParams.set('type', 'overdue');
        exportParams.delete('limit');
        exportParams.delete('page');
        const qs = exportParams.toString();
        if (byId('btnExportOverdueExcel')) byId('btnExportOverdueExcel').href = `${cfg.exportExcelUrl}?${qs}`;
        if (byId('btnExportOverdueWord'))  byId('btnExportOverdueWord').href  = `${cfg.exportWordUrl}?${qs}`;
    }

    function renderOverdueRows(rows) {
        const tbody = byId('overdueTableBody');
        if (!tbody) return;
        overdueMap = {};

        if (!Array.isArray(rows) || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">Không có phiếu mượn phù hợp.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map((row) => {
            const id = parseInt(row.id, 10);
            overdueMap[id] = row;

            const fineBadge = row.unpaid_fines > 0
                ? `<span class="badge bg-danger">${Number(row.unpaid_fines)} chưa thu</span>`
                : (row.total_fines > 0
                    ? '<span class="badge bg-success">Đã xử lý</span>'
                    : '<span class="badge bg-secondary">Chưa lập</span>');

            const returnSub = (row.is_returned && row.max_ngay_tra)
                ? `<div class="small text-muted">Trả: ${esc(formatDateVn(row.max_ngay_tra))}</div>`
                : '';

            const renewBtn = row.can_renew
                ? `<button type="button" class="btn btn-sm btn-warning" title="Gia hạn hạn trả" data-action="renew" data-id="${id}"><i class="bi bi-calendar-plus"></i></button>`
                : '';

            return `
                <tr>
                    <td class="text-center fw-semibold text-primary">${esc(row.ma_pm_hien_thi)}</td>
                    <td class="fw-semibold">${esc(row.ho_ten_nguoi_muon)}</td>
                    <td class="text-center text-nowrap">${esc(row.so_dien_thoai_nguoi_muon || '-')}</td>
                    <td class="small">${esc(row.books_summary || '-')}</td>
                    <td class="text-center text-nowrap">${esc(formatDateVn(row.han_tra))}${returnSub}</td>
                    <td class="text-center text-nowrap"><span class="badge bg-danger">${Number(row.so_ngay_qua_han)} ngày</span></td>
                    <td class="text-end fw-semibold text-danger text-nowrap">${esc(formatMoney(row.tien_phat_du_kien))}</td>
                    <td class="text-center"><span class="badge ${row.so_lan_gia_han >= row.max_gia_han ? 'bg-secondary' : 'bg-info text-dark'}">${Number(row.so_lan_gia_han)}/${Number(row.max_gia_han)}</span></td>
                    <td class="text-center">${fineBadge}</td>
                    <td class="text-center text-nowrap">
                        <div class="d-flex justify-content-center gap-1">
                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết & lịch sử" data-action="detail" data-id="${id}"><i class="bi bi-eye"></i></button>
                            ${renewBtn}
                            <button type="button" class="btn btn-sm btn-danger" title="Lập phiếu phạt" data-action="create-fine" data-id="${id}"><i class="bi bi-receipt"></i></button>
                            <a href="${esc(cfg.exportWordUrl + '?type=notice&pm_id=' + id)}" class="btn btn-sm btn-outline-primary" title="Xuất thông báo Word"><i class="bi bi-file-earmark-word"></i></a>
                        </div>
                    </td>
                </tr>`;
        }).join('');
    }

    function renderPager(infoId, navId, dataAttr, p, label) {
        const infoEl = byId(infoId);
        const navEl  = byId(navId);
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> ${label} (Trang ${Number(p.page)}/${Number(p.total_page)})`;
        }
        if (!navEl) return;

        let html = `<li class="page-item${p.page <= 1 ? ' disabled' : ''}"><a class="page-link" href="#" data-${dataAttr}="${Math.max(1, p.page - 1)}"><i class="bi bi-chevron-left"></i></a></li>`;
        for (let i = 1; i <= p.total_page; i++) {
            html += `<li class="page-item${i === p.page ? ' active' : ''}"><a class="page-link" href="#" data-${dataAttr}="${i}">${i}</a></li>`;
        }
        html += `<li class="page-item${p.page >= p.total_page ? ' disabled' : ''}"><a class="page-link" href="#" data-${dataAttr}="${Math.min(p.total_page, p.page + 1)}"><i class="bi bi-chevron-right"></i></a></li>`;
        navEl.innerHTML = html;
    }

    async function fetchOverdue(page = 1) {
        if (ovController) ovController.abort();
        ovController = new AbortController();

        const params  = buildOverdueParams(page);
        const spinner = byId('ovSpinner');
        const tbody   = byId('overdueTableBody');
        hideAjaxError();
        spinner?.classList.remove('d-none');
        if (tbody) tbody.style.opacity = '0.5';

        try {
            const res = await fetch(`${cfg.filterUrl}${params.toString() ? '?' + params.toString() : ''}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: ovController.signal,
            });
            if (res.status === 401) { window.location.href = cfg.loginUrl; return; }
            const payload = await res.json();
            if (!res.ok || !payload.ok) {
                showAjaxError(payload.message || 'Không thể tải danh sách quá hạn.');
                return;
            }
            updateStats(payload.stats);
            renderOverdueRows(payload.data || []);
            renderPager('overduePaginationInfo', 'overduePaginationNav', 'ov-page', payload.pagination, 'phiếu');

            const baseParams = new URLSearchParams(params);
            baseParams.delete('page');
            syncOverdueExportLinks(baseParams);
            byId('btnResetOverdue')?.classList.toggle('d-none', baseParams.toString() === '');

            const finalQs = params.toString();
            window.history.replaceState(null, '', cfg.pageUrl + (finalQs ? '?' + finalQs : ''));
        } catch (err) {
            if (err.name !== 'AbortError') showAjaxError('Lỗi kết nối khi tải danh sách quá hạn.');
        } finally {
            spinner?.classList.add('d-none');
            if (tbody) tbody.style.opacity = '';
        }
    }

    // ============== AJAX TAB 2: PHIẾU PHẠT ==============
    function buildFineParams(page) {
        const params = new URLSearchParams();
        params.set('tab', 'fines');
        const kw    = byId('fn_keyword')?.value.trim() || '';
        const st    = byId('fn_trang_thai')?.value || '';
        const loai  = byId('fn_loai_phat')?.value || '';
        const tu    = byId('fn_tu_ngay')?.value || '';
        const den   = byId('fn_den_ngay')?.value || '';
        const limit = parseInt(byId('fn_limit')?.value || '10', 10);

        if (kw) params.set('fn_keyword', kw);
        if (st) params.set('fn_trang_thai', st);
        if (loai) params.set('fn_loai_phat', loai);
        if (tu) params.set('fn_tu_ngay', tu);
        if (den) params.set('fn_den_ngay', den);
        if (limit !== 10) params.set('fn_limit', String(limit));
        if (page > 1) params.set('fn_page', String(page));
        return params;
    }

    function syncFineExportLink(baseParams) {
        const exportParams = new URLSearchParams(baseParams);
        exportParams.set('type', 'fines');
        exportParams.delete('tab');
        exportParams.delete('fn_limit');
        exportParams.delete('fn_page');
        if (byId('btnExportFineExcel')) byId('btnExportFineExcel').href = `${cfg.exportExcelUrl}?${exportParams.toString()}`;
    }

    function renderFineRows(rows) {
        const tbody = byId('fineTableBody');
        if (!tbody) return;
        fineMap = {};

        if (!Array.isArray(rows) || rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">Chưa có phiếu phạt nào phù hợp.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map((f) => {
            const id = parseInt(f.id, 10);
            fineMap[id] = f;
            const stBadge = f.trang_thai === 'Đã thu'
                ? 'bg-success'
                : (f.trang_thai === 'Miễn giảm' ? 'bg-info text-dark' : 'bg-warning text-dark');

            const noteHtml = f.ghi_chu ? `<div class="text-muted fst-italic">${esc(f.ghi_chu)}</div>` : '';
            const collectBtn = f.trang_thai === 'Chưa thu'
                ? `<button type="button" class="btn btn-sm btn-success" title="Xác nhận đã thu" data-action="collect-fine" data-id="${id}"><i class="bi bi-check2-circle"></i></button>`
                : '';
            const waiveBtn = (f.trang_thai === 'Chưa thu' && canManage)
                ? `<button type="button" class="btn btn-sm btn-info text-white" title="Miễn giảm phạt" data-action="waive-fine" data-id="${id}"><i class="bi bi-slash-circle"></i></button>`
                : '';
            const delBtn = canManage
                ? `<button type="button" class="btn btn-sm btn-danger" title="Xóa mềm phiếu phạt" data-action="delete-fine" data-id="${id}"><i class="bi bi-trash"></i></button>`
                : '';

            return `
                <tr>
                    <td class="text-center fw-semibold text-secondary">${esc(f.ma_pp)}</td>
                    <td class="text-center fw-semibold text-primary">${esc(f.ma_pm_hien_thi)}</td>
                    <td><div class="fw-semibold">${esc(f.ho_ten_nguoi_muon)}</div><small class="text-muted">${esc(f.so_dien_thoai_nguoi_muon || '-')}</small></td>
                    <td class="text-center"><span class="badge bg-secondary">${esc(f.loai_phat)}</span></td>
                    <td class="text-end fw-semibold text-danger text-nowrap">${esc(formatMoney(f.so_tien_phat))}</td>
                    <td class="text-center"><span class="badge ${stBadge}">${esc(f.trang_thai)}</span></td>
                    <td class="small">${esc(f.ly_do || '-')}${noteHtml}</td>
                    <td class="text-center text-nowrap">${f.ngay_thu ? esc(formatDateVn(f.ngay_thu)) : '-'}</td>
                    <td class="text-center text-nowrap">
                        <div class="d-flex justify-content-center gap-1">
                            ${collectBtn}${waiveBtn}
                            <a href="${esc(cfg.exportWordUrl + '?type=fine&fine_id=' + id)}" class="btn btn-sm btn-outline-primary" title="Xuất biên bản Word"><i class="bi bi-file-earmark-word"></i></a>
                            ${delBtn}
                        </div>
                    </td>
                </tr>`;
        }).join('');
    }

    async function fetchFines(page = 1) {
        if (fnController) fnController.abort();
        fnController = new AbortController();

        const params  = buildFineParams(page);
        const spinner = byId('fnSpinner');
        const tbody   = byId('fineTableBody');
        hideAjaxError();
        spinner?.classList.remove('d-none');
        if (tbody) tbody.style.opacity = '0.5';

        try {
            const res = await fetch(`${cfg.fineFilterUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: fnController.signal,
            });
            if (res.status === 401) { window.location.href = cfg.loginUrl; return; }
            const payload = await res.json();
            if (!res.ok || !payload.ok) {
                showAjaxError(payload.message || 'Không thể tải danh sách phiếu phạt.');
                return;
            }
            canManage = Boolean(payload.can_manage);
            updateStats(payload.stats);
            renderFineRows(payload.data || []);
            renderPager('finePaginationInfo', 'finePaginationNav', 'fn-page', payload.pagination, 'phiếu phạt');

            const baseParams = new URLSearchParams(params);
            baseParams.delete('fn_page');
            syncFineExportLink(baseParams);
            const resetCheck = new URLSearchParams(baseParams);
            resetCheck.delete('tab');
            byId('btnResetFine')?.classList.toggle('d-none', resetCheck.toString() === '');

            window.history.replaceState(null, '', `${cfg.pageUrl}?${params.toString()}`);
        } catch (err) {
            if (err.name !== 'AbortError') showAjaxError('Lỗi kết nối khi tải danh sách phiếu phạt.');
        } finally {
            spinner?.classList.add('d-none');
            if (tbody) tbody.style.opacity = '';
        }
    }

    // ============== MODALS ==============
    const showModal = (id) => {
        const el = byId(id);
        if (el && window.bootstrap?.Modal) bootstrap.Modal.getOrCreateInstance(el).show();
    };

    function syncCreateFineMode() {
        const isAuto = (byId('cf_loai_phat')?.value === 'Quá hạn');
        byId('cf_auto_amount_box')?.classList.toggle('d-none', !isAuto);
        byId('cf_so_tien_wrap')?.classList.toggle('d-none', isAuto);
    }

    function openRenewModal(row) {
        const maxDays = Number(cfg.maxRenewDays || 14);
        const hanTra  = String(row.han_tra || '').slice(0, 10);
        const base    = (hanTra && hanTra > cfg.today) ? hanTra : cfg.today;
        const minDate = addDays(base, 1);
        const maxDate = addDays(base, maxDays);
        const defDate = addDays(base, Math.min(7, maxDays));

        byId('renew_pm_id').value            = String(row.id);
        byId('renew_code').textContent       = row.ma_pm_hien_thi;
        byId('renew_borrower').textContent   = row.ho_ten_nguoi_muon;
        byId('renew_old_due').textContent    = formatDateVn(row.han_tra);
        byId('renew_count_text').textContent = `${row.so_lan_gia_han}/${row.max_gia_han} lần`;
        byId('renew_ly_do').value            = '';

        const input = byId('renew_han_tra_moi');
        input.value = defDate;
        input.min   = minDate;
        input.max   = maxDate;
        byId('renew_days_preview').textContent = `Chọn từ ${formatDateVn(minDate)} đến tối đa ${formatDateVn(maxDate)}.`;
        showModal('renewModal');
    }

    function openCreateFineModal(row = null) {
        const errBox     = byId('cf_inline_error');
        const selectWrap = byId('cf_pm_select_wrap');
        const infoBox    = byId('cf_borrow_info');
        const selectEl   = byId('cf_pm_select');
        const loaiEl     = byId('cf_loai_phat');

        errBox?.classList.add('d-none');
        byId('cf_so_tien_phat').value = '';
        byId('cf_ly_do').value        = '';
        byId('cf_ghi_chu').value      = '';

        if (row) {
            selectWrap?.classList.add('d-none');
            infoBox?.classList.remove('d-none');
            byId('cf_pm_id_hidden').value           = String(row.id);
            byId('cf_code').textContent             = row.ma_pm_hien_thi;
            byId('cf_borrower').textContent         = row.ho_ten_nguoi_muon;
            byId('cf_overdue_days').textContent     = `${row.so_ngay_qua_han} ngày`;
            byId('cf_auto_amount_text').textContent = formatMoney(row.tien_phat_du_kien);
            loaiEl.value = row.can_create_overdue ? 'Quá hạn' : 'Hư hỏng';
        } else {
            selectWrap?.classList.remove('d-none');
            infoBox?.classList.add('d-none');
            byId('cf_pm_id_hidden').value           = '';
            byId('cf_auto_amount_text').textContent = 'Tự tính khi lưu';
            if (selectEl) selectEl.value = '';
            loaiEl.value = 'Hư hỏng';
        }
        syncCreateFineMode();
        showModal('createFineModal');
    }

    async function openDetailModal(pmId) {
        const loadingEl = byId('detail_loading');
        const errorEl   = byId('detail_error');
        const contentEl = byId('detail_content');

        loadingEl?.classList.remove('d-none');
        errorEl?.classList.add('d-none');
        contentEl?.classList.add('d-none');
        byId('detail_word_link').href = `${cfg.exportWordUrl}?type=notice&pm_id=${pmId}`;
        showModal('detailModal');

        try {
            const res = await fetch(`${cfg.detailUrlBase}${pmId}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (res.status === 401) { window.location.href = cfg.loginUrl; return; }
            const payload = await res.json();
            if (!res.ok || !payload.ok) {
                loadingEl?.classList.add('d-none');
                if (errorEl) {
                    errorEl.textContent = payload.message || 'Không thể tải chi tiết phiếu mượn.';
                    errorEl.classList.remove('d-none');
                }
                return;
            }
            const { borrow, books, renewals, fines, return_info } = payload.data;

            byId('detail_ma_pm').textContent    = borrow.ma_pm_hien_thi;
            const statusEl = byId('detail_status');
            statusEl.textContent = borrow.trang_thai;
            statusEl.className = 'badge ' + (
                borrow.trang_thai === 'Đã trả'
                    ? 'bg-success'
                    : (borrow.trang_thai === 'Đang mượn' ? 'bg-primary' : 'bg-danger')
            );
            byId('detail_borrower').textContent = borrow.ho_ten_nguoi_muon || '-';
            byId('detail_phone').textContent    = borrow.so_dien_thoai_nguoi_muon || '-';
            byId('detail_dates').textContent    = `${formatDateVn(borrow.ngay_muon)} → Hạn: ${formatDateVn(borrow.han_tra)}`
                + (return_info ? ` (Đã trả: ${formatDateVn(return_info.ngay_tra)})` : '');

            byId('detail_books_body').innerHTML = books.length
                ? books.map((b) => `<tr><td>${esc(b.ma_sach)}</td><td>${esc(b.ten_sach)}</td><td class="text-center">${Number(b.so_luong)}</td></tr>`).join('')
                : '<tr><td colspan="3" class="text-center text-muted">Không có dữ liệu sách.</td></tr>';

            byId('detail_renew_body').innerHTML = renewals.length
                ? renewals.map((r) => `<tr><td>${esc(r.ma_gh)}</td><td>${esc(formatDateVn(r.han_tra_cu))} → <b>${esc(formatDateVn(r.han_tra_moi))}</b></td><td class="text-center">+${Number(r.so_ngay_gia_han)}</td><td>${esc(r.ly_do || '-')}</td><td>${esc(r.ten_nhan_vien || '-')}</td></tr>`).join('')
                : '<tr><td colspan="5" class="text-center text-muted">Chưa có lịch sử gia hạn.</td></tr>';

            byId('detail_fine_body').innerHTML = fines.length
                ? fines.map((f) => `<tr><td>${esc(f.ma_pp)}</td><td>${esc(f.loai_phat)}</td><td class="text-end text-danger fw-semibold">${esc(formatMoney(f.so_tien_phat))}</td><td>${esc(f.trang_thai)}</td><td>${esc(f.ly_do || '-')}</td></tr>`).join('')
                : '<tr><td colspan="5" class="text-center text-muted">Chưa có phiếu phạt nào.</td></tr>';

            loadingEl?.classList.add('d-none');
            contentEl?.classList.remove('d-none');
        } catch {
            loadingEl?.classList.add('d-none');
            if (errorEl) {
                errorEl.textContent = 'Lỗi kết nối khi tải chi tiết phiếu mượn.';
                errorEl.classList.remove('d-none');
            }
        }
    }

    // ============== SỰ KIỆN ==============
    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;

        const tabBtn = e.target.closest('[data-tab]');
        if (tabBtn) { switchTab(tabBtn.dataset.tab); return; }

        const ovLink = e.target.closest('#overduePaginationNav a[data-ov-page]');
        if (ovLink) {
            e.preventDefault();
            if (!ovLink.closest('.page-item')?.classList.contains('disabled')) {
                fetchOverdue(parseInt(ovLink.dataset.ovPage || '1', 10));
            }
            return;
        }

        const fnLink = e.target.closest('#finePaginationNav a[data-fn-page]');
        if (fnLink) {
            e.preventDefault();
            if (!fnLink.closest('.page-item')?.classList.contains('disabled')) {
                fetchFines(parseInt(fnLink.dataset.fnPage || '1', 10));
            }
            return;
        }

        const btn = e.target.closest('[data-action]');
        if (!btn) return;
        const action = btn.dataset.action;
        const id     = btn.dataset.id || '';

        if (action === 'open-manual-fine') openCreateFineModal(null);
        else if (action === 'detail' && id) openDetailModal(id);
        else if (action === 'renew' && overdueMap[id]) openRenewModal(overdueMap[id]);
        else if (action === 'create-fine' && overdueMap[id]) openCreateFineModal(overdueMap[id]);
        else if (action === 'collect-fine' && fineMap[id]) {
            const f = fineMap[id];
            byId('col_fine_id').value        = String(f.id);
            byId('col_ma_pp').textContent    = f.ma_pp;
            byId('col_ma_pm').textContent    = f.ma_pm_hien_thi;
            byId('col_borrower').textContent = f.ho_ten_nguoi_muon;
            byId('col_amount').textContent   = formatMoney(f.so_tien_phat);
            byId('col_ngay_thu').value       = cfg.today || '';
            byId('col_ghi_chu').value        = '';
            showModal('collectFineModal');
        } else if (action === 'waive-fine' && fineMap[id]) {
            const f = fineMap[id];
            byId('waive_fine_id').value        = String(f.id);
            byId('waive_ma_pp').textContent    = f.ma_pp;
            byId('waive_borrower').textContent = f.ho_ten_nguoi_muon;
            byId('waive_amount').textContent   = formatMoney(f.so_tien_phat);
            byId('waive_ghi_chu').value        = '';
            showModal('waiveFineModal');
        } else if (action === 'delete-fine' && fineMap[id]) {
            const f = fineMap[id];
            byId('del_fine_id').value        = String(f.id);
            byId('del_ma_pp').textContent    = f.ma_pp;
            byId('del_borrower').textContent = f.ho_ten_nguoi_muon;
            byId('del_amount').textContent   = formatMoney(f.so_tien_phat);
            byId('del_status').textContent   = f.trang_thai;
            showModal('deleteFineModal');
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const flashToast = byId('flashToast');
        if (flashToast && window.bootstrap?.Toast) {
            bootstrap.Toast.getOrCreateInstance(flashToast, { delay: 4500 }).show();
        }
        byId('btnCloseAjaxError')?.addEventListener('click', hideAjaxError);
        byId('cf_loai_phat')?.addEventListener('change', syncCreateFineMode);
        byId('cf_pm_select')?.addEventListener('change', (e) => {
            byId('cf_pm_id_hidden').value = e.target.value;
            byId('cf_inline_error')?.classList.add('d-none');
        });
        byId('createFineForm')?.addEventListener('submit', (e) => {
            const errBox = byId('cf_inline_error');
            if (!byId('cf_pm_id_hidden')?.value) {
                e.preventDefault();
                if (errBox) {
                    errBox.textContent = 'Vui lòng chọn phiếu mượn trước khi lập phiếu phạt.';
                    errBox.classList.remove('d-none');
                }
            }
        });

        byId('overdueFilterForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(ovTimer);
            fetchOverdue(1);
        });
        ['ov_mode', 'ov_state', 'ov_limit'].forEach((id) => {
            byId(id)?.addEventListener('change', () => fetchOverdue(1));
        });
        byId('ov_keyword')?.addEventListener('input', () => {
            clearTimeout(ovTimer);
            ovTimer = setTimeout(() => fetchOverdue(1), 300);
        });
        byId('btnResetOverdue')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(ovTimer);
            if (byId('ov_keyword')) byId('ov_keyword').value = '';
            if (byId('ov_mode'))    byId('ov_mode').value    = 'qua_han';
            if (byId('ov_state'))   byId('ov_state').value   = '';
            if (byId('ov_limit'))   byId('ov_limit').value   = '10';
            fetchOverdue(1);
        });

        byId('fineFilterForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(fnTimer);
            fetchFines(1);
        });
        ['fn_trang_thai', 'fn_loai_phat', 'fn_tu_ngay', 'fn_den_ngay', 'fn_limit'].forEach((id) => {
            byId(id)?.addEventListener('change', () => fetchFines(1));
        });
        byId('fn_keyword')?.addEventListener('input', () => {
            clearTimeout(fnTimer);
            fnTimer = setTimeout(() => fetchFines(1), 300);
        });
        byId('btnResetFine')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(fnTimer);
            if (byId('fn_keyword'))    byId('fn_keyword').value    = '';
            if (byId('fn_trang_thai')) byId('fn_trang_thai').value = '';
            if (byId('fn_loai_phat'))  byId('fn_loai_phat').value  = '';
            clearBadDate(byId('fn_tu_ngay'));
            clearBadDate(byId('fn_den_ngay'));
            if (byId('fn_limit'))      byId('fn_limit').value      = '10';
            fetchFines(1);
        });
    });
})();