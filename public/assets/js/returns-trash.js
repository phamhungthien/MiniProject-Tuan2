(() => {
    const cfg  = window.RETURNS_TRASH_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    let itemsMap         = cfg.items || {};
    let fetchController  = null;
    let keywordTimer     = null;
    let pendingItem      = null;
    let restoreConfirmed = false;
    let forceConfirmed   = false;

    // ============== TIỆN ÍCH ==============
    const esc = (str) => String(str ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));

    const returnCode = (id) => 'PT' + String(id).padStart(3, '0');
    const borrowCode = (id) => 'PM' + String(id).padStart(3, '0');

    function formatDateVN(dateStr) {
        if (!dateStr) return '-';
        const ymd = String(dateStr).slice(0, 10);
        if (!/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return String(dateStr);
        const [y, m, d] = ymd.split('-');
        return `${d}/${m}/${y}`;
    }

    function getReturnTrashMeta(item) {
        const ptCode         = item.ma_phieu_tra || returnCode(item.id);
        const pmCode         = item.ma_phieu_muon || borrowCode(item.phieu_muon_id || '');
        const pmExists       = parseInt(item.pm_exists ?? 0, 10) === 1;
        const pmDeleted      = parseInt(item.pm_deleted ?? 0, 10) === 1;
        const pmBadgeClass   = String(item.pm_badge_class || 'bg-secondary');
        const pmStatusLabel  = String(item.pm_status_label || '-');
        const hasHanTra      = parseInt(item.has_han_tra ?? 0, 10) === 1;
        const isLate         = parseInt(item.is_late ?? 0, 10) === 1;
        const canRestore     = parseInt(item.can_restore ?? 0, 10) === 1;
        const restoredQty    = parseInt(item.restored_qty ?? 0, 10);
        const lostDamagedQty = parseInt(item.lost_damaged_qty ?? 0, 10);
        const totalQty       = parseInt(item.tong_sach_tra ?? 0, 10);
        const blockers       = Array.isArray(item.restore_blockers) ? item.restore_blockers : [];
        const warnings       = Array.isArray(item.restore_warnings) ? item.restore_warnings : [];

        const borrowerName   = (pmExists && item.ho_ten_nguoi_muon) ? String(item.ho_ten_nguoi_muon) : 'Không rõ';
        const pmDisplay      = pmCode + (pmDeleted ? ' (Đã thu hồi)' : (!pmExists ? ' (Không tồn tại)' : ''));
        const dueBadgeClass  = !hasHanTra ? 'bg-secondary' : (isLate ? 'bg-danger' : 'bg-success');
        const dueText        = !hasHanTra ? '-' : (isLate ? 'Trả trễ hạn' : 'Đúng hạn');

        let stockNote = `Khi khôi phục, hệ thống sẽ cộng lại ${restoredQty} quyển sách vào kho`;
        if (lostDamagedQty > 0) {
            stockNote += ` (${lostDamagedQty} quyển mất/hư hỏng nặng không cộng tồn kho)`;
        }
        stockNote += ` và chuyển trạng thái ${pmCode} về "Đã trả".`;

        return {
            ptCode,
            pmCode,
            pmExists,
            pmDeleted,
            pmBadgeClass,
            pmStatusLabel,
            hasHanTra,
            isLate,
            canRestore,
            restoredQty,
            lostDamagedQty,
            totalQty,
            blockers,
            warnings,
            borrowerName,
            pmDisplay,
            dueBadgeClass,
            dueText,
            stockNote,
            restoreTitle: canRestore ? 'Khôi phục' : `Không thể khôi phục: ${blockers.join('; ')}`,
        };
    }

    function showAjaxError(msg) {
        const box  = byId('ajaxErrorAlert');
        const text = byId('ajaxErrorText');
        if (!box || !text) return;
        text.textContent = msg;
        box.classList.remove('d-none');
    }

    function hideAjaxError() {
        byId('ajaxErrorAlert')?.classList.add('d-none');
    }

    function showForceError(msg = '') {
        const cb     = byId('card_confirm_force');
        const err    = byId('err_confirm_force');
        const hasErr = Boolean(msg);

        cb?.classList.toggle('is-invalid', hasErr);
        if (err) {
            err.textContent = msg;
            err.classList.toggle('d-none', !hasErr);
            err.classList.toggle('d-block', hasErr);
        }
    }

    function setTableDimmed(isDimmed) {
        const tableCard = byId('trashTableCard');
        if (!tableCard) return;

        if (isDimmed) {
            tableCard.style.setProperty('opacity', '0.25', 'important');
            tableCard.style.setProperty('filter', 'blur(2px)', 'important');
            tableCard.style.setProperty('pointer-events', 'none', 'important');
        } else {
            tableCard.style.removeProperty('opacity');
            tableCard.style.removeProperty('filter');
            tableCard.style.removeProperty('pointer-events');
        }
    }

    function renderBookDetails(tbody, details) {
        if (!tbody) return;
        tbody.textContent = '';

        if (!Array.isArray(details) || details.length === 0) {
            const tr     = document.createElement('tr');
            const td     = document.createElement('td');
            td.colSpan   = 5;
            td.className = 'text-center text-muted fst-italic py-2';
            td.textContent = 'Không có chi tiết sách trả.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        details.forEach((ct) => {
            const tr        = document.createElement('tr');
            const sachId    = parseInt(ct.sach_id ?? 0, 10);
            const exists    = Boolean(ct.sach_exists_id);
            const isDeleted = parseInt(ct.sach_deleted_at ?? 0, 10) === 1;
            const stock     = parseInt(ct.sach_ton_kho ?? 0, 10);
            const bStatus   = String(ct.sach_trang_thai || '');
            const cond      = String(ct.tinh_trang || 'Bình thường');

            const tdCode       = document.createElement('td');
            tdCode.className   = 'text-center text-secondary fw-semibold';
            tdCode.textContent = 'Sách' + String(sachId).padStart(3, '0');

            const tdName       = document.createElement('td');
            tdName.className   = 'fw-semibold';
            tdName.textContent = exists ? String(ct.ten_sach || '') : (`Sách #${sachId}`);

            const tdStock     = document.createElement('td');
            tdStock.className = 'text-center';
            const stockBadge  = document.createElement('span');
            if (!exists) {
                stockBadge.className   = 'badge bg-danger';
                stockBadge.textContent = 'Không tồn tại';
            } else if (isDeleted) {
                stockBadge.className   = 'badge bg-secondary';
                stockBadge.textContent = `Đã thu hồi (Kho: ${stock})`;
            } else if (bStatus === 'Sách hỏng') {
                stockBadge.className   = 'badge bg-danger';
                stockBadge.textContent = `Sách hỏng (Kho: ${stock})`;
            } else if (stock <= 0) {
                stockBadge.className   = 'badge bg-warning text-dark';
                stockBadge.textContent = 'Tạm hết (Kho: 0)';
            } else {
                stockBadge.className   = 'badge bg-success';
                stockBadge.textContent = `Sẵn sàng (Kho: ${stock})`;
            }
            tdStock.appendChild(stockBadge);

            const tdQty       = document.createElement('td');
            tdQty.className   = 'text-center fw-semibold';
            tdQty.textContent = `${parseInt(ct.so_luong ?? 0, 10)} quyển`;

            const tdCond     = document.createElement('td');
            tdCond.className = 'text-center';
            const condBadge  = document.createElement('span');
            if (cond === 'Mất / Hư hỏng nặng') {
                condBadge.className = 'badge bg-danger';
            } else if (cond === 'Hư hỏng nhẹ') {
                condBadge.className = 'badge bg-warning text-dark';
            } else {
                condBadge.className = 'badge bg-success';
            }
            condBadge.textContent = cond;
            tdCond.appendChild(condBadge);

            tr.appendChild(tdCode);
            tr.appendChild(tdName);
            tr.appendChild(tdStock);
            tr.appendChild(tdQty);
            tr.appendChild(tdCond);
            tbody.appendChild(tr);
        });
    }

    // ============== MỞ / ĐÓNG CARD ==============
    function openTrashCard(mode, item) {
        const card       = byId('trashActionCard');
        const header     = byId('cardHeader');
        const title      = byId('cardTitle');
        const actionType = byId('card_action_type');
        const cardId     = byId('card_id');
        if (!card || !header || !title || !actionType || !cardId || !item) return;

        const meta = getReturnTrashMeta(item);

        showForceError('');
        pendingItem      = item;
        restoreConfirmed = false;
        forceConfirmed   = false;

        const confirmCb = byId('card_confirm_force');
        if (confirmCb) confirmCb.checked = false;

        byId('restoreInfoBox')?.classList.add('d-none');
        const restoreWarningNote = byId('restoreWarningNote');
        if (restoreWarningNote) { restoreWarningNote.textContent = ''; restoreWarningNote.classList.add('d-none'); }
        byId('restoreBlockedBox')?.classList.add('d-none');
        const restoreBlockedText = byId('restoreBlockedText');
        if (restoreBlockedText) restoreBlockedText.textContent = '';
        byId('btnGoBorrowTrash')?.classList.add('d-none');
        byId('forceWarningBox')?.classList.add('d-none');
        byId('confirmForceWrap')?.classList.add('d-none');
        byId('btnRestoreCard')?.classList.add('d-none');
        byId('btnForceDeleteCard')?.classList.add('d-none');

        cardId.value                      = String(item.id);
        byId('card_id_display').value     = meta.ptCode;
        byId('card_pm_display').value     = meta.pmDisplay;
        byId('card_ho_ten').value         = meta.borrowerName;
        byId('card_sdt').value            = item.so_dien_thoai_nguoi_muon || '-';
        byId('card_ngay_muon').value      = `${formatDateVN(item.ngay_muon)} → ${formatDateVN(item.han_tra)}`;
        byId('card_ngay_tra').value       = formatDateVN(item.ngay_tra);
        byId('card_tinh_trang_han').value = meta.dueText;
        byId('card_pm_status').value      = meta.pmStatusLabel;
        renderBookDetails(byId('card_book_detail_body'), item.chi_tiet || []);

        if (mode === 'view') {
            actionType.value = 'view';
            title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết phiếu trả đã thu hồi';
            card.className   = 'card border-info mb-4 shadow';
            header.className = 'card-header bg-info text-white d-flex align-items-center';
        } else if (mode === 'restore') {
            actionType.value = 'restore';
            title.innerHTML  = '<i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục phiếu trả';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';

            if (meta.canRestore) {
                const stockNoteEl = byId('restoreStockNote');
                if (stockNoteEl) stockNoteEl.textContent = meta.stockNote;
                if (restoreWarningNote && meta.warnings.length > 0) {
                    restoreWarningNote.textContent = `Lưu ý: phiếu hiện gắn với ${meta.warnings.join(', ')}.`;
                    restoreWarningNote.classList.remove('d-none');
                }
                byId('restoreInfoBox')?.classList.remove('d-none');
                byId('btnRestoreCard')?.classList.remove('d-none');
            } else {
                if (restoreBlockedText) {
                    restoreBlockedText.textContent = `Không thể khôi phục phiếu trả này vì: ${meta.blockers.join('; ')}.`;
                }
                if (meta.pmDeleted) byId('btnGoBorrowTrash')?.classList.remove('d-none');
                byId('restoreBlockedBox')?.classList.remove('d-none');
            }
        } else if (mode === 'force_delete') {
            actionType.value = 'force_delete';
            title.innerHTML  = '<i class="bi bi-trash-fill me-1"></i> Xác nhận xóa hẳn phiếu trả';
            card.className   = 'card border-danger mb-4 shadow';
            header.className = 'card-header bg-danger text-white d-flex align-items-center';

            byId('forceWarningBox')?.classList.remove('d-none');
            byId('confirmForceWrap')?.classList.remove('d-none');
            byId('btnForceDeleteCard')?.classList.remove('d-none');
        }

        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeTrashCard() {
        showForceError('');
        pendingItem      = null;
        restoreConfirmed = false;
        forceConfirmed   = false;
        byId('trashActionCard')?.classList.add('d-none');
        setTableDimmed(false);
    }

    // ============== 2 MODAL XÁC NHẬN ==============
    function openModal(modalId, fallbackMsg, onFallback) {
        const modalEl = byId(modalId);
        if (window.bootstrap?.Modal && modalEl) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            return;
        }
        if (window.confirm(fallbackMsg)) onFallback();
    }

    function bindConfirmButton(btnId, modalId, loadingText, onConfirm) {
        const btn     = byId(btnId);
        const modalEl = byId(modalId);
        if (!btn) return;

        btn.addEventListener('click', () => {
            btn.disabled  = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> ${loadingText}`;
            if (window.bootstrap?.Modal && modalEl) {
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
            onConfirm();
        });
    }

    function openRestoreModal() {
        const item = pendingItem;
        if (!item) return;

        const meta = getReturnTrashMeta(item);
        if (!meta.canRestore) return;

        byId('modal_restore_ma_phieu_tra').textContent = meta.ptCode;
        byId('modal_restore_phieu_muon').textContent   = meta.pmDisplay;
        byId('modal_restore_ho_ten').textContent       = meta.borrowerName;
        byId('modal_restore_ngay_tra').textContent     = formatDateVN(item.ngay_tra);
        byId('modal_restore_so_sach').textContent      = `${meta.totalQty} quyển`;

        const dueEl = byId('modal_restore_tinh_trang_han');
        dueEl.textContent = meta.dueText;
        dueEl.className   = 'badge ' + meta.dueBadgeClass;

        const stockNoteEl = byId('modal_restore_stock_note');
        if (stockNoteEl) stockNoteEl.textContent = meta.stockNote;

        const warnNoteEl = byId('modal_restore_warning_note');
        if (warnNoteEl) {
            const hasWarn = meta.warnings.length > 0;
            warnNoteEl.textContent = hasWarn ? `Lưu ý: phiếu hiện gắn với ${meta.warnings.join(', ')}.` : '';
            warnNoteEl.classList.toggle('d-none', !hasWarn);
        }

        const btn = byId('btnConfirmFinalRestore');
        if (btn) {
            btn.disabled  = false;
            btn.innerHTML = '<i class="bi bi-arrow-counterclockwise me-1"></i> Đồng ý khôi phục';
        }

        openModal('confirmRestoreReturnModal', `Xác nhận khôi phục phiếu trả ${meta.ptCode}?`, () => {
            restoreConfirmed = true;
            byId('trashActionForm')?.submit();
        });
    }

    function openForceDeleteModal() {
        const item = pendingItem;
        if (!item) return;

        const meta = getReturnTrashMeta(item);

        byId('modal_force_ma_phieu_tra').textContent = meta.ptCode;
        byId('modal_force_phieu_muon').textContent   = meta.pmDisplay;
        byId('modal_force_ho_ten').textContent       = meta.borrowerName;
        byId('modal_force_ngay_tra').textContent     = formatDateVN(item.ngay_tra);
        byId('modal_force_so_sach').textContent      = `${meta.totalQty} quyển`;

        const dueEl = byId('modal_force_tinh_trang_han');
        dueEl.textContent = meta.dueText;
        dueEl.className   = 'badge ' + meta.dueBadgeClass;

        const pmEl = byId('modal_force_pm_status');
        pmEl.textContent = meta.pmStatusLabel;
        pmEl.className   = 'badge ' + meta.pmBadgeClass;

        const btn = byId('btnConfirmFinalForce');
        if (btn) {
            btn.disabled  = false;
            btn.innerHTML = '<i class="bi bi-trash-fill me-1"></i> Đồng ý xóa hẳn';
        }

        openModal('confirmForceDeleteReturnModal', `Xác nhận xóa vĩnh viễn phiếu trả ${meta.ptCode}? Thao tác KHÔNG thể hoàn tác!`, () => {
            forceConfirmed = true;
            byId('trashActionForm')?.submit();
        });
    }

    // ============== AJAX LỌC & PHÂN TRANG ==============
    function buildFilterParams(page) {
        const params  = new URLSearchParams();
        const keyword = byId('filter_keyword')?.value.trim() || '';
        const ngayTra = byId('filter_ngay_tra')?.value.trim() || '';
        const limit   = parseInt(byId('filter_limit')?.value || '10', 10);

        if (keyword) params.set('keyword', keyword);
        if (ngayTra) params.set('ngay_tra', ngayTra);
        if (limit !== 10) params.set('limit', String(limit));
        if (page > 1) params.set('page', String(page));

        return params;
    }

    function syncReturnInputs(filters, pagination) {
        const f = filters || {};
        const p = pagination || {};
        if (byId('return_keyword'))  byId('return_keyword').value  = String(f.keyword ?? '');
        if (byId('return_ngay_tra')) byId('return_ngay_tra').value = String(f.ngay_tra ?? '');
        if (byId('return_limit'))    byId('return_limit').value    = String(p.limit ?? 10);
        if (byId('return_page'))     byId('return_page').value     = String(p.page ?? 1);
    }

    function renderTableRows(returns) {
        const tbody = byId('trashTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(returns) || returns.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">Không có phiếu trả nào đã thu hồi.</td></tr>';
            return;
        }

        tbody.innerHTML = returns.map((pt) => {
            const id     = parseInt(pt.id, 10);
            itemsMap[id] = pt;

            const meta        = getReturnTrashMeta(pt);
            const borrowerHtml = (meta.pmExists && pt.ho_ten_nguoi_muon)
                ? esc(pt.ho_ten_nguoi_muon)
                : '<span class="text-muted fst-italic">Không rõ</span>';
            const sdtHtml = pt.so_dien_thoai_nguoi_muon
                ? esc(pt.so_dien_thoai_nguoi_muon)
                : '<span class="text-muted">-</span>';

            return `
                <tr>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${esc(meta.ptCode)}</td>
                    <td class="text-center text-nowrap fw-semibold text-primary">${esc(meta.pmCode)}</td>
                    <td class="fw-semibold">${borrowerHtml}</td>
                    <td class="text-center text-nowrap">${sdtHtml}</td>
                    <td class="text-center text-nowrap">${esc(formatDateVN(pt.ngay_tra))}</td>
                    <td class="text-center"><span class="badge bg-secondary">${meta.totalQty} quyển</span></td>
                    <td class="text-center text-nowrap"><span class="badge ${meta.dueBadgeClass}">${esc(meta.dueText)}</span></td>
                    <td class="text-center"><span class="badge ${meta.pmBadgeClass}">${esc(meta.pmStatusLabel)}</span></td>
                    <td class="text-center text-nowrap">
                        <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết" data-action="view" data-id="${id}">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button type="button" class="btn btn-sm ${meta.canRestore ? 'btn-success' : 'btn-outline-success'}" title="${esc(meta.restoreTitle)}" data-action="restore" data-id="${id}">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                            </button>
                            <button type="button" class="btn btn-sm btn-danger" title="Xóa hẳn" data-action="force_delete" data-id="${id}">
                                <i class="bi bi-trash-fill me-1"></i> Xóa hẳn
                            </button>
                        </div>
                    </td>
                </tr>`;
        }).join('');
    }

    function renderPagination(p, baseParams) {
        const infoEl = byId('trashPaginationInfo');
        const navEl  = byId('trashPaginationNav');
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> phiếu trả đã thu hồi (Trang ${Number(p.page)}/${Number(p.total_page)})`;
        }
        if (!navEl) return;

        const makeItem = (label, target, disabled, active) => {
            const params = new URLSearchParams(baseParams);
            if (target > 1) params.set('page', String(target));
            else params.delete('page');
            const qs   = params.toString();
            const href = esc(cfg.pageUrl + (qs ? '?' + qs : ''));
            const cls  = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`;
            return `<li class="${cls}"><a class="page-link" href="${href}" data-page="${target}">${label}</a></li>`;
        };

        let html = makeItem('<i class="bi bi-chevron-left"></i>', Math.max(1, p.page - 1), p.page <= 1, false);
        for (let i = 1; i <= p.total_page; i++) {
            html += makeItem(String(i), i, false, i === p.page);
        }
        html += makeItem('<i class="bi bi-chevron-right"></i>', Math.min(p.total_page, p.page + 1), p.page >= p.total_page, false);
        navEl.innerHTML = html;
    }

    async function fetchTrashReturns(page = 1) {
        if (fetchController) fetchController.abort();
        fetchController = new AbortController();

        const params  = buildFilterParams(page);
        const qs      = params.toString();
        const spinner = byId('filterSpinner');
        const tbody   = byId('trashTableBody');

        hideAjaxError();
        spinner?.classList.remove('d-none');
        if (tbody) tbody.style.opacity = '0.5';

        try {
            const res = await fetch(cfg.filterUrl + (qs ? '?' + qs : ''), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: fetchController.signal,
            });

            if (res.status === 401) {
                window.location.href = cfg.loginUrl;
                return;
            }

            const payload = await res.json();
            if (!res.ok || !payload.ok) {
                showAjaxError(payload.message || 'Không thể tải danh sách phiếu trả đã thu hồi.');
                return;
            }

            renderTableRows(payload.data || []);

            const baseParams = new URLSearchParams(params);
            baseParams.delete('page');
            renderPagination(payload.pagination, baseParams);
            syncReturnInputs(payload.filters, payload.pagination);

            const finalParams = new URLSearchParams(baseParams);
            if (payload.pagination.page > 1) finalParams.set('page', String(payload.pagination.page));
            const finalQs = finalParams.toString();
            window.history.replaceState(null, '', cfg.pageUrl + (finalQs ? '?' + finalQs : ''));

            byId('btnResetFilter')?.classList.toggle('d-none', baseParams.toString() === '');
        } catch (err) {
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu phiếu trả đã thu hồi.');
        } finally {
            spinner?.classList.add('d-none');
            if (tbody) tbody.style.opacity = '';
        }
    }

    // ============== GẮN SỰ KIỆN ==============
    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;

        const pageLink = e.target.closest('#trashPaginationNav a[data-page]');
        if (pageLink) {
            e.preventDefault();
            const li = pageLink.closest('.page-item');
            if (li?.classList.contains('disabled') || li?.classList.contains('active')) return;
            const target = parseInt(pageLink.dataset.page || '1', 10);
            fetchTrashReturns(Number.isFinite(target) && target > 0 ? target : 1);
            return;
        }

        const trigger = e.target.closest('[data-action]');
        if (!trigger) return;

        const action = trigger.dataset.action;
        if (action === 'close') {
            closeTrashCard();
        } else if (['view', 'restore', 'force_delete'].includes(action)) {
            const item = itemsMap[trigger.dataset.id || ''];
            if (item) openTrashCard(action, item);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const flashToast = byId('flashToast');
        if (flashToast && window.bootstrap?.Toast) {
            bootstrap.Toast.getOrCreateInstance(flashToast, { delay: 4500 }).show();
        }

        byId('btnCloseAjaxError')?.addEventListener('click', hideAjaxError);

        // Bộ lọc AJAX
        const filterForm    = byId('trashFilterForm');
        const filterKeyword = byId('filter_keyword');
        const filterDate    = byId('filter_ngay_tra');
        const filterLimit   = byId('filter_limit');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchTrashReturns(1);
        });
        filterDate?.addEventListener('change', () => fetchTrashReturns(1));
        filterLimit?.addEventListener('change', () => fetchTrashReturns(1));
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchTrashReturns(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (filterDate) filterDate.value       = '';
            if (filterLimit) filterLimit.value     = '10';
            fetchTrashReturns(1);
        });

        const form      = byId('trashActionForm');
        const confirmCb = byId('card_confirm_force');
        confirmCb?.addEventListener('change', () => showForceError(''));

        if (form) {
            bindConfirmButton('btnConfirmFinalRestore', 'confirmRestoreReturnModal', 'Đang khôi phục...', () => {
                restoreConfirmed = true;
                form.submit();
            });
            bindConfirmButton('btnConfirmFinalForce', 'confirmForceDeleteReturnModal', 'Đang xóa hẳn...', () => {
                forceConfirmed = true;
                form.submit();
            });

            form.addEventListener('submit', (e) => {
                const action = byId('card_action_type')?.value || '';

                if (action === 'view') {
                    e.preventDefault();
                    return;
                }

                if (action === 'restore') {
                    if (!pendingItem || !getReturnTrashMeta(pendingItem).canRestore) {
                        e.preventDefault();
                        return;
                    }
                    if (!restoreConfirmed) {
                        e.preventDefault();
                        openRestoreModal();
                    }
                    return;
                }

                if (action === 'force_delete') {
                    if (!pendingItem) {
                        e.preventDefault();
                        return;
                    }
                    if (confirmCb && !confirmCb.checked) {
                        e.preventDefault();
                        showForceError('Vui lòng tích xác nhận hiểu rõ thao tác xóa hẳn không thể hoàn tác.');
                        confirmCb.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        confirmCb.focus({ preventScroll: true });
                        return;
                    }
                    if (!forceConfirmed) {
                        e.preventDefault();
                        openForceDeleteModal();
                    }
                }
            });
        }

        if (cfg.formMode === 'force_delete' && cfg.formId > 0 && cfg.reopenItem) {
            openTrashCard('force_delete', cfg.reopenItem);
            if (cfg.formErrors?.confirm_force) {
                showForceError(cfg.formErrors.confirm_force);
            }
        }
    });
})();