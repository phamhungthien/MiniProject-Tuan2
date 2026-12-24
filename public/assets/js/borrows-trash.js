(() => {
    const cfg  = window.BORROWS_TRASH_CONFIG || {};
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

    const borrowCode = (id) => 'PM' + String(id).padStart(3, '0');

    const statusBadgeClass = (status) => {
        if (status === 'Đã trả') return 'bg-success';
        if (status === 'Quá hạn') return 'bg-danger';
        return 'bg-warning text-dark';
    };

    function formatDateVN(dateStr) {
        if (!dateStr) return '-';
        const ymd = String(dateStr).slice(0, 10);
        if (!/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return String(dateStr);
        const [y, m, d] = ymd.split('-');
        return `${d}/${m}/${y}`;
    }

    function getBorrowTrashMeta(item) {
        const retTotal        = parseInt(item.return_total ?? 0, 10);
        const retActive       = parseInt(item.return_active ?? 0, 10);
        const retTrash        = parseInt(item.return_trash ?? 0, 10);
        const totalQty        = parseInt(item.tong_so_sach ?? 0, 10);
        const shouldDeduct    = parseInt(item.should_deduct_stock ?? 0, 10) === 1;
        const canRestore      = parseInt(item.can_restore ?? 0, 10) === 1;
        const hasDelBookBlock = parseInt(item.has_deleted_book_blocker ?? 0, 10) === 1;
        const blockers        = Array.isArray(item.restore_blockers) ? item.restore_blockers : [];
        const warnings        = Array.isArray(item.restore_warnings) ? item.restore_warnings : [];
        const canDelete       = (retTotal === 0);
        const statusText      = String(item.trang_thai_hien_tai || item.trang_thai || '');
        const userExists      = parseInt(item.user_exists ?? 0, 10) === 1;
        const userTrash       = parseInt(item.user_trash ?? 0, 10) === 1;

        let empLabel = 'Không rõ';
        if (userExists) {
            empLabel = String(item.ten_nhan_vien || ('NV' + String(item.user_id).padStart(3, '0')));
            if (userTrash) empLabel += ' (Đã thu hồi)';
        }

        let retBadgeClass = 'bg-secondary';
        let retBadgeText  = '0 phiếu trả';
        let retCardLabel  = '0 phiếu trả';
        if (retTotal > 0) {
            if (retActive > 0) {
                retBadgeClass = 'bg-danger';
                retBadgeText  = `${retActive} hoạt động / ${retTotal} tổng`;
                retCardLabel  = `${retActive} đang hoạt động / ${retTotal} tổng`;
            } else {
                retBadgeClass = 'bg-warning text-dark';
                retBadgeText  = `${retTrash} phiếu trả đã thu hồi`;
                retCardLabel  = `${retTrash} phiếu trả đã thu hồi`;
            }
        }

        let stockNote = 'Phiếu này đã ở trạng thái Đã trả nên tồn kho sẽ giữ nguyên.';
        if (shouldDeduct) {
            stockNote = `Phiếu này chưa trả sách: khi khôi phục, hệ thống sẽ kiểm tra và trừ lại ${totalQty} quyển sách khỏi kho.`;
        } else if (retActive > 0) {
            stockNote = `Phiếu này đã có ${retActive} phiếu trả đang hoạt động nên tồn kho sẽ giữ nguyên.`;
        }

        return {
            retTotal,
            retActive,
            retTrash,
            totalQty,
            shouldDeduct,
            canRestore,
            hasDelBookBlock,
            blockers,
            warnings,
            canDelete,
            statusText,
            userExists,
            userTrash,
            empLabel,
            retBadgeClass,
            retBadgeText,
            retCardLabel,
            stockNote,
            restoreTitle: canRestore ? 'Khôi phục' : `Không thể khôi phục: ${blockers.join('; ')}`,
            deleteTitle:  canDelete ? 'Xóa hẳn' : `Không thể xóa hẳn vì còn ${retTotal} phiếu trả liên kết`,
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
            td.colSpan   = 3;
            td.className = 'text-center text-muted fst-italic py-2';
            td.textContent = 'Không có chi tiết sách mượn.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        details.forEach((ct) => {
            const tr        = document.createElement('tr');
            const exists    = Boolean(ct.sach_exists_id);
            const isDeleted = parseInt(ct.sach_deleted_at ?? 0, 10) === 1;
            const status    = String(ct.sach_trang_thai || '');
            const stock     = parseInt(ct.sach_ton_kho ?? 0, 10);

            const tdName       = document.createElement('td');
            tdName.className   = 'fw-semibold';
            tdName.textContent = exists ? String(ct.ten_sach || '') : (`Sách #${String(ct.sach_id || '')}`);

            const tdStatus     = document.createElement('td');
            tdStatus.className = 'text-center';
            const badge        = document.createElement('span');

            if (!exists) {
                badge.className   = 'badge bg-danger';
                badge.textContent = 'Không tồn tại';
            } else if (isDeleted) {
                badge.className   = 'badge bg-secondary';
                badge.textContent = `Đã thu hồi (Kho: ${stock})`;
            } else if (status === 'Sách hỏng') {
                badge.className   = 'badge bg-danger';
                badge.textContent = `Sách hỏng (Kho: ${stock})`;
            } else if (stock <= 0) {
                badge.className   = 'badge bg-warning text-dark';
                badge.textContent = 'Tạm hết (Kho: 0)';
            } else {
                badge.className   = 'badge bg-success';
                badge.textContent = `Sẵn sàng (Kho: ${stock})`;
            }
            tdStatus.appendChild(badge);

            const tdQty       = document.createElement('td');
            tdQty.className   = 'text-center fw-semibold';
            tdQty.textContent = `${parseInt(ct.so_luong ?? 0, 10)} quyển`;

            tr.appendChild(tdName);
            tr.appendChild(tdStatus);
            tr.appendChild(tdQty);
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

        const meta = getBorrowTrashMeta(item);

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
        byId('btnGoBookTrash')?.classList.add('d-none');
        byId('forceWarningBox')?.classList.add('d-none');
        const forceBlockedBox = byId('forceBlockedBox');
        if (forceBlockedBox) { forceBlockedBox.textContent = ''; forceBlockedBox.classList.add('d-none'); }
        byId('confirmForceWrap')?.classList.add('d-none');
        byId('btnRestoreCard')?.classList.add('d-none');
        byId('btnForceDeleteCard')?.classList.add('d-none');

        cardId.value                   = String(item.id);
        byId('card_id_display').value  = item.ma_phieu || borrowCode(item.id);
        byId('card_nhan_vien').value   = meta.empLabel;
        byId('card_ngay_muon').value   = formatDateVN(item.ngay_muon);
        byId('card_han_tra').value     = formatDateVN(item.han_tra);
        byId('card_ho_ten').value      = item.ho_ten_nguoi_muon || '';
        byId('card_sdt').value         = item.so_dien_thoai_nguoi_muon || '-';
        byId('card_email').value       = item.email_nguoi_muon || '-';
        byId('card_trang_thai').value  = meta.statusText;
        byId('card_return_info').value = meta.retCardLabel;
        renderBookDetails(byId('card_book_detail_body'), item.chi_tiet || []);

        if (mode === 'view') {
            actionType.value = 'view';
            title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết phiếu mượn đã thu hồi';
            card.className   = 'card border-info mb-4 shadow';
            header.className = 'card-header bg-info text-white d-flex align-items-center';
        } else if (mode === 'restore') {
            actionType.value = 'restore';
            title.innerHTML  = '<i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục phiếu mượn';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';

            if (meta.canRestore) {
                const stockNoteEl = byId('restoreStockNote');
                if (stockNoteEl) stockNoteEl.textContent = meta.stockNote;
                if (restoreWarningNote && meta.warnings.length > 0) {
                    restoreWarningNote.textContent = `Lưu ý: phiếu hiện gắn với ${meta.warnings.join(' và ')}.`;
                    restoreWarningNote.classList.remove('d-none');
                }
                byId('restoreInfoBox')?.classList.remove('d-none');
                byId('btnRestoreCard')?.classList.remove('d-none');
            } else {
                if (restoreBlockedText) {
                    restoreBlockedText.textContent = `Không thể khôi phục phiếu mượn này vì: ${meta.blockers.join('; ')}.`;
                }
                if (meta.hasDelBookBlock) byId('btnGoBookTrash')?.classList.remove('d-none');
                byId('restoreBlockedBox')?.classList.remove('d-none');
            }
        } else if (mode === 'force_delete') {
            actionType.value = 'force_delete';
            title.innerHTML  = '<i class="bi bi-trash-fill me-1"></i> Xác nhận xóa hẳn phiếu mượn';
            card.className   = 'card border-danger mb-4 shadow';
            header.className = 'card-header bg-danger text-white d-flex align-items-center';

            if (meta.canDelete) {
                byId('forceWarningBox')?.classList.remove('d-none');
                byId('confirmForceWrap')?.classList.remove('d-none');
                byId('btnForceDeleteCard')?.classList.remove('d-none');
            } else if (forceBlockedBox) {
                forceBlockedBox.textContent =
                    `Không thể xóa hẳn phiếu mượn này vì còn ${meta.retTotal} phiếu trả liên kết (${meta.retActive} đang hoạt động, ${meta.retTrash} đã thu hồi). Hãy giữ lại ở trạng thái đã thu hồi để bảo toàn lịch sử trả sách.`;
                forceBlockedBox.classList.remove('d-none');
            }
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

        const meta = getBorrowTrashMeta(item);
        if (!meta.canRestore) return;

        const code = item.ma_phieu || borrowCode(item.id);
        byId('modal_restore_ma_phieu').textContent  = code;
        byId('modal_restore_ho_ten').textContent    = item.ho_ten_nguoi_muon || '-';
        byId('modal_restore_nhan_vien').textContent = meta.empLabel;
        byId('modal_restore_ngay_muon').textContent = formatDateVN(item.ngay_muon);
        byId('modal_restore_han_tra').textContent   = formatDateVN(item.han_tra);
        byId('modal_restore_so_sach').textContent   = `${meta.totalQty} quyển`;

        const statusEl = byId('modal_restore_trang_thai');
        statusEl.textContent = meta.statusText;
        statusEl.className   = 'badge ' + statusBadgeClass(meta.statusText);

        const stockNoteEl = byId('modal_restore_stock_note');
        if (stockNoteEl) stockNoteEl.textContent = meta.stockNote;

        const warnNoteEl = byId('modal_restore_warning_note');
        if (warnNoteEl) {
            const hasWarn = meta.warnings.length > 0;
            warnNoteEl.textContent = hasWarn ? `Lưu ý: phiếu hiện gắn với ${meta.warnings.join(' và ')}.` : '';
            warnNoteEl.classList.toggle('d-none', !hasWarn);
        }

        const btn = byId('btnConfirmFinalRestore');
        if (btn) {
            btn.disabled  = false;
            btn.innerHTML = '<i class="bi bi-arrow-counterclockwise me-1"></i> Đồng ý khôi phục';
        }

        openModal('confirmRestoreBorrowModal', `Xác nhận khôi phục phiếu mượn ${code}?`, () => {
            restoreConfirmed = true;
            byId('trashActionForm')?.submit();
        });
    }

    function openForceDeleteModal() {
        const item = pendingItem;
        if (!item) return;

        const meta = getBorrowTrashMeta(item);
        if (!meta.canDelete) return;

        const code = item.ma_phieu || borrowCode(item.id);
        byId('modal_force_ma_phieu').textContent  = code;
        byId('modal_force_ho_ten').textContent    = item.ho_ten_nguoi_muon || '-';
        byId('modal_force_nhan_vien').textContent = meta.empLabel;
        byId('modal_force_ngay_muon').textContent = formatDateVN(item.ngay_muon);
        byId('modal_force_han_tra').textContent   = formatDateVN(item.han_tra);
        byId('modal_force_so_sach').textContent   = `${meta.totalQty} quyển`;

        const statusEl = byId('modal_force_trang_thai');
        statusEl.textContent = meta.statusText;
        statusEl.className   = 'badge ' + statusBadgeClass(meta.statusText);

        const retEl = byId('modal_force_return_info');
        retEl.textContent = meta.retBadgeText;
        retEl.className   = 'badge ' + meta.retBadgeClass;

        const btn = byId('btnConfirmFinalForce');
        if (btn) {
            btn.disabled  = false;
            btn.innerHTML = '<i class="bi bi-trash-fill me-1"></i> Đồng ý xóa hẳn';
        }

        openModal('confirmForceDeleteBorrowModal', `Xác nhận xóa vĩnh viễn phiếu mượn ${code}? Thao tác KHÔNG thể hoàn tác!`, () => {
            forceConfirmed = true;
            byId('trashActionForm')?.submit();
        });
    }

    // ============== AJAX LỌC & PHÂN TRANG ==============
    function buildFilterParams(page) {
        const params    = new URLSearchParams();
        const keyword   = byId('filter_keyword')?.value.trim() || '';
        const trangThai = byId('filter_trang_thai')?.value.trim() || '';
        const limit     = parseInt(byId('filter_limit')?.value || '10', 10);

        if (keyword) params.set('keyword', keyword);
        if (trangThai) params.set('trang_thai', trangThai);
        if (limit !== 10) params.set('limit', String(limit));
        if (page > 1) params.set('page', String(page));

        return params;
    }

    function syncReturnInputs(filters, pagination) {
        const f = filters || {};
        const p = pagination || {};
        if (byId('return_keyword'))    byId('return_keyword').value    = String(f.keyword ?? '');
        if (byId('return_trang_thai')) byId('return_trang_thai').value = String(f.trang_thai ?? '');
        if (byId('return_limit'))      byId('return_limit').value      = String(p.limit ?? 10);
        if (byId('return_page'))       byId('return_page').value       = String(p.page ?? 1);
    }

    function renderTableRows(borrows) {
        const tbody = byId('trashTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(borrows) || borrows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">Không có phiếu mượn nào đã thu hồi.</td></tr>';
            return;
        }

        tbody.innerHTML = borrows.map((pm) => {
            const id     = parseInt(pm.id, 10);
            itemsMap[id] = pm;

            const meta    = getBorrowTrashMeta(pm);
            const code    = pm.ma_phieu || borrowCode(id);
            const sdtHtml = pm.so_dien_thoai_nguoi_muon
                ? esc(pm.so_dien_thoai_nguoi_muon)
                : '<span class="text-muted">-</span>';
            const empHtml = meta.userExists
                ? `${esc(pm.ten_nhan_vien)}${meta.userTrash ? ' <span class="text-muted small">(Đã thu hồi)</span>' : ''}`
                : '<span class="text-muted fst-italic">Không rõ</span>';

            return `
                <tr>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${esc(code)}</td>
                    <td class="fw-semibold">${esc(pm.ho_ten_nguoi_muon)}</td>
                    <td class="text-center text-nowrap">${sdtHtml}</td>
                    <td>${empHtml}</td>
                    <td class="text-center text-nowrap">${esc(formatDateVN(pm.ngay_muon))}</td>
                    <td class="text-center text-nowrap">${esc(formatDateVN(pm.han_tra))}</td>
                    <td class="text-center"><span class="badge bg-secondary">${meta.totalQty} quyển</span></td>
                    <td class="text-center text-nowrap"><span class="badge ${statusBadgeClass(meta.statusText)}">${esc(meta.statusText)}</span></td>
                    <td class="text-center"><span class="badge ${meta.retBadgeClass}">${esc(meta.retBadgeText)}</span></td>
                    <td class="text-center text-nowrap">
                        <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết" data-action="view" data-id="${id}">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button type="button" class="btn btn-sm ${meta.canRestore ? 'btn-success' : 'btn-outline-success'}" title="${esc(meta.restoreTitle)}" data-action="restore" data-id="${id}">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Khôi phục
                            </button>
                            <button type="button" class="btn btn-sm ${meta.canDelete ? 'btn-danger' : 'btn-outline-danger'}" title="${esc(meta.deleteTitle)}" data-action="force_delete" data-id="${id}">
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
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> phiếu mượn đã thu hồi (Trang ${Number(p.page)}/${Number(p.total_page)})`;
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

    async function fetchTrashBorrows(page = 1) {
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
                showAjaxError(payload.message || 'Không thể tải danh sách phiếu mượn đã thu hồi.');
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

            byId('btnResetFilter')?.classList.toggle('d-none', finalQs === '');
        } catch (err) {
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu phiếu mượn đã thu hồi.');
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
            fetchTrashBorrows(Number.isFinite(target) && target > 0 ? target : 1);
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
        const filterStatus  = byId('filter_trang_thai');
        const filterLimit   = byId('filter_limit');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchTrashBorrows(1);
        });
        filterStatus?.addEventListener('change', () => fetchTrashBorrows(1));
        filterLimit?.addEventListener('change', () => fetchTrashBorrows(1));
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchTrashBorrows(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (filterStatus) filterStatus.value   = '';
            if (filterLimit) filterLimit.value     = '10';
            fetchTrashBorrows(1);
        });

        const form      = byId('trashActionForm');
        const confirmCb = byId('card_confirm_force');
        confirmCb?.addEventListener('change', () => showForceError(''));

        if (form) {
            bindConfirmButton('btnConfirmFinalRestore', 'confirmRestoreBorrowModal', 'Đang khôi phục...', () => {
                restoreConfirmed = true;
                form.submit();
            });
            bindConfirmButton('btnConfirmFinalForce', 'confirmForceDeleteBorrowModal', 'Đang xóa hẳn...', () => {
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
                    if (!pendingItem || !getBorrowTrashMeta(pendingItem).canRestore) {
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
                    if (!pendingItem || !getBorrowTrashMeta(pendingItem).canDelete) {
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