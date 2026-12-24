(() => {
    const cfg = window.BOOKS_TRASH_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    const CARD_THEMES = {
        view:         { border: 'border-info',    header: 'bg-info text-white',    title: '<i class="bi bi-eye me-1"></i> Chi tiết sách đã thu hồi' },
        restore:      { border: 'border-success', header: 'bg-success text-white', title: '<i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục sách' },
        force_delete: { border: 'border-danger',  header: 'bg-danger text-white',  title: '<i class="bi bi-trash-fill me-1"></i> Xác nhận xóa hẳn sách' },
    };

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

    const bookCode = (id) => 'Sach' + String(id).padStart(3, '0');

    const statusBadgeClass = (status) => {
        if (status === 'Tạm hết') return 'bg-warning text-dark';
        if (status === 'Sách hỏng') return 'bg-danger';
        return 'bg-success';
    };

    function getBookMeta(item) {
        const totalBorrowRows = parseInt(item.so_dong_ct_phieu_muon ?? 0, 10);
        const totalSlips      = parseInt(item.so_phieu_muon_tong ?? 0, 10);
        const activeSlips     = parseInt(item.so_phieu_muon_chua_tra ?? 0, 10);
        const canDelete       = (totalBorrowRows === 0);
        const nxbDeleted      = parseInt(item.nxb_deleted ?? 0, 10) === 1;
        const cats            = Array.isArray(item.the_loai_list) ? item.the_loai_list : [];
        const deletedCats     = cats
            .filter((c) => parseInt(c.deleted_at ?? 0, 10) === 1)
            .map((c) => String(c.ten_the_loai ?? ''));

        const status = item.trang_thai_hien_tai
            || (item.trang_thai === 'Sách hỏng'
                ? 'Sách hỏng'
                : (parseInt(item.so_luong ?? 0, 10) <= 0 ? 'Tạm hết' : 'Sẵn sàng'));

        let borrowClass = 'bg-secondary';
        let borrowText  = '0 phiếu mượn';
        if (totalBorrowRows > 0) {
            if (activeSlips > 0) {
                borrowClass = 'bg-danger';
                borrowText  = `${activeSlips} chưa trả / ${totalSlips} phiếu`;
            } else if (totalSlips > 0) {
                borrowClass = 'bg-warning text-dark';
                borrowText  = `${totalSlips} phiếu mượn`;
            } else {
                borrowClass = 'bg-warning text-dark';
                borrowText  = `${totalBorrowRows} bản ghi mượn`;
            }
        }

        const nxbLabel = item.ten_nxb
            ? String(item.ten_nxb) + (nxbDeleted ? ' (Đã thu hồi)' : '')
            : '-';

        const deleteTitle = canDelete
            ? 'Xóa hẳn'
            : `Không thể xóa hẳn vì còn ${totalBorrowRows} bản ghi lịch sử mượn/trả`;

        return {
            totalBorrowRows,
            totalSlips,
            activeSlips,
            canDelete,
            nxbDeleted,
            nxbLabel,
            cats,
            deletedCats,
            status,
            borrowClass,
            borrowText,
            deleteTitle,
        };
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

    function showAjaxError(msg) {
        const box = byId('ajaxErrorAlert');
        const text = byId('ajaxErrorText');
        if (!box || !text) return;
        text.textContent = msg;
        box.classList.remove('d-none');
    }

    function hideAjaxError() {
        byId('ajaxErrorAlert')?.classList.add('d-none');
    }

    function showForceError(msg = '') {
        const cb = byId('card_confirm_force');
        const err = byId('err_confirm_force');
        const hasErr = Boolean(msg);

        cb?.classList.toggle('is-invalid', hasErr);
        if (err) {
            err.textContent = msg;
            err.classList.toggle('d-none', !hasErr);
            err.classList.toggle('d-block', hasErr);
        }
    }

    function setCoverPreview(url) {
        const img = byId('coverPreviewImg');
        const placeholder = byId('coverPlaceholder');
        if (!img || !placeholder) return;

        if (url) {
            img.src = url;
            img.classList.remove('d-none');
            placeholder.classList.add('d-none');
        } else {
            img.removeAttribute('src');
            img.classList.add('d-none');
            placeholder.classList.remove('d-none');
        }
    }

    function renderCategoryBadges(container, cats) {
        if (!container) return;
        container.textContent = '';

        if (!Array.isArray(cats) || cats.length === 0) {
            const empty = document.createElement('span');
            empty.className = 'text-muted fst-italic';
            empty.textContent = 'Không có thể loại gắn kèm';
            container.appendChild(empty);
            return;
        }

        cats.forEach((cat) => {
            const isDeleted = parseInt(cat.deleted_at ?? 0, 10) === 1;
            const badge = document.createElement('span');
            badge.className = isDeleted ? 'badge bg-secondary' : 'badge bg-info text-dark';
            badge.textContent = String(cat.ten_the_loai ?? '') + (isDeleted ? ' (Đã thu hồi)' : '');
            container.appendChild(badge);
        });
    }

    function getRelationWarningText(meta) {
        const notes = [];
        if (meta.nxbDeleted) notes.push('nhà xuất bản đang ở trạng thái đã thu hồi');
        if (meta.deletedCats.length > 0) notes.push(`thể loại đã thu hồi (${meta.deletedCats.join(', ')})`);
        return notes.length > 0
            ? `Lưu ý: Cuốn sách vẫn sẽ khôi phục bình thường, nhưng hiện gắn với ${notes.join(' và ')}.`
            : '';
    }

    // ============== MỞ / ĐÓNG CARD ==============
    function openTrashCard(mode, item) {
        const card = byId('trashActionCard');
        const header = byId('cardHeader');
        const title = byId('cardTitle');
        const theme = CARD_THEMES[mode];
        if (!card || !header || !title || !theme || !item) return;

        const meta = getBookMeta(item);

        showForceError('');
        pendingItem = item;
        restoreConfirmed = false;
        forceConfirmed = false;

        const confirmCb = byId('card_confirm_force');
        if (confirmCb) confirmCb.checked = false;

        const restoreRelNote = byId('restoreRelationNote');
        if (restoreRelNote) {
            restoreRelNote.textContent = '';
            restoreRelNote.classList.add('d-none');
        }
        const forceBlocked = byId('forceBlockedBox');
        if (forceBlocked) {
            forceBlocked.textContent = '';
            forceBlocked.classList.add('d-none');
        }
        byId('restoreInfoBox')?.classList.add('d-none');
        byId('forceWarningBox')?.classList.add('d-none');
        byId('confirmForceWrap')?.classList.add('d-none');
        byId('btnRestoreCard')?.classList.add('d-none');
        byId('btnForceDeleteCard')?.classList.add('d-none');

        byId('card_action_type').value  = mode;
        byId('card_id').value           = String(item.id);
        byId('card_id_display').value   = item.ma_sach || bookCode(item.id);
        byId('card_ten_sach').value     = item.ten_sach || '';
        byId('card_tac_gia').value      = item.tac_gia || '';
        byId('card_nxb').value          = meta.nxbLabel;
        byId('card_so_luong').value     = String(parseInt(item.so_luong ?? 0, 10));
        byId('card_trang_thai').value   = meta.status;
        byId('card_borrow_info').value  = meta.borrowText;
        renderCategoryBadges(byId('card_the_loai_list'), meta.cats);

        const coverImg = byId('coverPreviewImg');
        if (coverImg) {
            coverImg.alt = item.ten_sach ? `Ảnh bìa ${item.ten_sach}` : 'Ảnh bìa sách';
        }
        setCoverPreview(String(item.anh_bia_url || '').trim());

        title.innerHTML  = theme.title;
        card.className   = `card ${theme.border} mb-4 shadow`;
        header.className = `card-header ${theme.header} d-flex align-items-center`;

        if (mode === 'restore') {
            byId('restoreInfoBox')?.classList.remove('d-none');
            const relNote = getRelationWarningText(meta);
            if (restoreRelNote && relNote) {
                restoreRelNote.textContent = relNote;
                restoreRelNote.classList.remove('d-none');
            }
            byId('btnRestoreCard')?.classList.remove('d-none');
        } else if (mode === 'force_delete') {
            if (meta.canDelete) {
                byId('forceWarningBox')?.classList.remove('d-none');
                byId('confirmForceWrap')?.classList.remove('d-none');
                byId('btnForceDeleteCard')?.classList.remove('d-none');
            } else if (forceBlocked) {
                forceBlocked.textContent =
                    `Không thể xóa hẳn cuốn sách này vì còn ${meta.totalBorrowRows} bản ghi lịch sử mượn/trả (${meta.activeSlips} phiếu chưa trả). Hãy giữ lại ở trạng thái đã thu hồi để bảo toàn lịch sử phiếu mượn.`;
                forceBlocked.classList.remove('d-none');
            }
        }

        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeTrashCard() {
        showForceError('');
        setCoverPreview('');
        pendingItem = null;
        restoreConfirmed = false;
        forceConfirmed = false;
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
        const btn = byId(btnId);
        const modalEl = byId(modalId);
        if (!btn) return;

        btn.addEventListener('click', () => {
            btn.disabled = true;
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

        const meta = getBookMeta(item);
        const code = item.ma_sach || bookCode(item.id);

        byId('modal_restore_ma_sach').textContent  = code;
        byId('modal_restore_ten_sach').textContent = item.ten_sach || '-';
        byId('modal_restore_tac_gia').textContent  = item.tac_gia || '-';
        byId('modal_restore_nxb').textContent      = meta.nxbLabel;
        byId('modal_restore_so_luong').textContent = String(parseInt(item.so_luong ?? 0, 10));

        const statusEl = byId('modal_restore_trang_thai');
        statusEl.textContent = meta.status;
        statusEl.className = 'badge ' + statusBadgeClass(meta.status);

        const relNoteEl = byId('modal_restore_relation_note');
        if (relNoteEl) {
            const relNote = getRelationWarningText(meta);
            relNoteEl.textContent = relNote;
            relNoteEl.classList.toggle('d-none', !relNote);
        }

        const btn = byId('btnConfirmFinalRestore');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-counterclockwise me-1"></i> Đồng ý khôi phục';
        }

        openModal('confirmRestoreModal', `Xác nhận khôi phục sách "${item.ten_sach}" (${code})?`, () => {
            restoreConfirmed = true;
            byId('trashActionForm')?.submit();
        });
    }

    function openForceDeleteModal() {
        const item = pendingItem;
        if (!item) return;

        const meta = getBookMeta(item);
        if (!meta.canDelete) return;

        const code = item.ma_sach || bookCode(item.id);

        byId('modal_force_ma_sach').textContent  = code;
        byId('modal_force_ten_sach').textContent = item.ten_sach || '-';
        byId('modal_force_tac_gia').textContent  = item.tac_gia || '-';
        byId('modal_force_nxb').textContent      = meta.nxbLabel;
        byId('modal_force_so_luong').textContent = String(parseInt(item.so_luong ?? 0, 10));

        const statusEl = byId('modal_force_trang_thai');
        statusEl.textContent = meta.status;
        statusEl.className = 'badge ' + statusBadgeClass(meta.status);

        const borrowEl = byId('modal_force_borrow_info');
        borrowEl.textContent = meta.borrowText;
        borrowEl.className = 'badge ' + meta.borrowClass;

        const btn = byId('btnConfirmFinalForce');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-trash-fill me-1"></i> Đồng ý xóa hẳn';
        }

        openModal('confirmForceDeleteModal', `Xác nhận xóa vĩnh viễn sách "${item.ten_sach}" (${code})? Thao tác KHÔNG thể hoàn tác!`, () => {
            forceConfirmed = true;
            byId('trashActionForm')?.submit();
        });
    }

    // ============== AJAX LỌC & PHÂN TRANG ==============
    function buildFilterParams(page) {
        const form = byId('trashFilterForm');
        const params = new URLSearchParams();
        if (!form) return params;

        const keyword   = byId('filter_keyword')?.value.trim() || '';
        const limit     = parseInt(byId('filter_limit')?.value || '10', 10);
        const nxb       = byId('filter_nxb')?.value.trim() || '';
        const theLoai   = form.querySelector('input[name="the_loai"]:checked')?.value.trim() || '';
        const trangThai = form.querySelector('input[name="trang_thai"]:checked')?.value.trim() || '';

        if (keyword) params.set('keyword', keyword);
        if (theLoai) params.set('the_loai', theLoai);
        if (nxb) params.set('nxb', nxb);
        if (trangThai) params.set('trang_thai', trangThai);
        if (limit !== 10) params.set('limit', String(limit));
        if (page > 1) params.set('page', String(page));

        return params;
    }

    function syncReturnInputs(filters, pagination) {
        const f = filters || {};
        const p = pagination || {};
        if (byId('return_keyword'))    byId('return_keyword').value    = String(f.keyword ?? '');
        if (byId('return_the_loai'))   byId('return_the_loai').value   = String(f.the_loai ?? '');
        if (byId('return_nxb'))        byId('return_nxb').value        = String(f.nxb ?? '');
        if (byId('return_trang_thai')) byId('return_trang_thai').value = String(f.trang_thai ?? '');
        if (byId('return_limit'))      byId('return_limit').value      = String(p.limit ?? 10);
        if (byId('return_page'))       byId('return_page').value       = String(p.page ?? 1);
    }

    function renderTableRows(books) {
        const tbody = byId('trashTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(books) || books.length === 0) {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">Không có cuốn sách nào đã thu hồi.</td></tr>';
            return;
        }

        tbody.innerHTML = books.map((s) => {
            const id = parseInt(s.id, 10);
            itemsMap[id] = s;

            const meta = getBookMeta(s);
            const maSach = s.ma_sach || bookCode(id);

            const cover = s.anh_bia_url
                ? `<img src="${esc(s.anh_bia_url)}" alt="${esc(s.ten_sach)}" class="rounded border" style="width: 42px; height: 58px; object-fit: cover;" loading="lazy">`
                : `<div class="border rounded bg-body-tertiary d-inline-flex align-items-center justify-content-center text-muted" style="width: 42px; height: 58px;"><i class="bi bi-book"></i></div>`;

            const catsHtml = meta.cats.length > 0
                ? `<div class="d-flex flex-wrap gap-1">${meta.cats.map((c) => {
                    const isDel = parseInt(c.deleted_at ?? 0, 10) === 1;
                    return `<span class="badge ${isDel ? 'bg-secondary' : 'bg-info text-dark'}"${isDel ? ' title="Thể loại đã thu hồi"' : ''}>${esc(c.ten_the_loai)}${isDel ? ' (Đã thu hồi)' : ''}</span>`;
                }).join('')}</div>`
                : '<span class="text-muted fst-italic">-</span>';

            const nxbHtml = s.ten_nxb
                ? `${esc(s.ten_nxb)}${meta.nxbDeleted ? ' <span class="text-muted small">(Đã thu hồi)</span>' : ''}`
                : '<span class="text-muted fst-italic">-</span>';

            return `
                <tr>
                    <td class="text-center">${cover}</td>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${esc(maSach)}</td>
                    <td class="fw-semibold">${esc(s.ten_sach)}</td>
                    <td>${esc(s.tac_gia)}</td>
                    <td>${catsHtml}</td>
                    <td>${nxbHtml}</td>
                    <td class="text-center">${parseInt(s.so_luong ?? 0, 10)}</td>
                    <td class="text-center"><span class="badge ${statusBadgeClass(meta.status)}">${esc(meta.status)}</span></td>
                    <td class="text-center"><span class="badge ${meta.borrowClass}">${esc(meta.borrowText)}</span></td>
                    <td class="text-center text-nowrap">
                        <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết" data-action="view" data-id="${id}"><i class="bi bi-eye"></i></button>
                            <button type="button" class="btn btn-sm btn-success" title="Khôi phục" data-action="restore" data-id="${id}">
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
        const navEl = byId('trashPaginationNav');
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> quyển sách đã thu hồi (Trang ${Number(p.page)}/${Number(p.total_page)})`;
        }
        if (!navEl) return;

        const makeItem = (label, target, disabled, active) => {
            const params = new URLSearchParams(baseParams);
            if (target > 1) params.set('page', String(target));
            else params.delete('page');
            const qs = params.toString();
            const href = esc(cfg.pageUrl + (qs ? '?' + qs : ''));
            const cls = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`;
            return `<li class="${cls}"><a class="page-link" href="${href}" data-page="${target}">${label}</a></li>`;
        };

        let html = makeItem('<i class="bi bi-chevron-left"></i>', Math.max(1, p.page - 1), p.page <= 1, false);
        for (let i = 1; i <= p.total_page; i++) {
            html += makeItem(String(i), i, false, i === p.page);
        }
        html += makeItem('<i class="bi bi-chevron-right"></i>', Math.min(p.total_page, p.page + 1), p.page >= p.total_page, false);
        navEl.innerHTML = html;
    }

    async function fetchTrashBooks(page = 1) {
        if (fetchController) fetchController.abort();
        fetchController = new AbortController();

        const params = buildFilterParams(page);
        const qs = params.toString();
        const spinner = byId('filterSpinner');
        const tbody = byId('trashTableBody');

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
                showAjaxError(payload.message || 'Không thể tải danh sách sách đã thu hồi.');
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
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu sách đã thu hồi.');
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
            fetchTrashBooks(Number.isFinite(target) && target > 0 ? target : 1);
            return;
        }

        const trigger = e.target.closest('[data-action]');
        if (!trigger) return;

        const action = trigger.dataset.action;
        if (action === 'close') closeTrashCard();
        else if (['view', 'restore', 'force_delete'].includes(action)) {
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
        byId('coverPreviewImg')?.addEventListener('error', () => setCoverPreview(''));

        // Bộ lọc AJAX
        const filterForm    = byId('trashFilterForm');
        const filterKeyword = byId('filter_keyword');
        const filterLimit   = byId('filter_limit');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchTrashBooks(1);
        });
        filterForm?.querySelectorAll('.filter-auto').forEach((el) => {
            el.addEventListener('change', () => fetchTrashBooks(1));
        });
        filterLimit?.addEventListener('change', () => fetchTrashBooks(1));
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchTrashBooks(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (filterLimit) filterLimit.value = '10';
            if (byId('filter_nxb')) byId('filter_nxb').value = '';
            if (byId('tl_all')) byId('tl_all').checked = true;
            if (byId('st_all')) byId('st_all').checked = true;
            fetchTrashBooks(1);
        });

        const form = byId('trashActionForm');
        const confirmCb = byId('card_confirm_force');
        confirmCb?.addEventListener('change', () => showForceError(''));

        if (form) {
            bindConfirmButton('btnConfirmFinalRestore', 'confirmRestoreModal', 'Đang khôi phục...', () => {
                restoreConfirmed = true;
                form.submit();
            });
            bindConfirmButton('btnConfirmFinalForce', 'confirmForceDeleteModal', 'Đang xóa hẳn...', () => {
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
                    if (!pendingItem) {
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
                    if (!pendingItem || !getBookMeta(pendingItem).canDelete) {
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