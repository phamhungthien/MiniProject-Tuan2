(() => {
    const cfg = window.CATEGORIES_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    const FIELD_INPUTS = {
        ten_the_loai: 'card_ten_the_loai',
    };

    const CARD_THEMES = {
        add:    { border: 'border-success', header: 'bg-success text-white', title: '<i class="bi bi-plus-circle me-1"></i> Thêm thể loại sách mới' },
        view:   { border: 'border-info',    header: 'bg-info text-white',    title: '<i class="bi bi-eye me-1"></i> Chi tiết thể loại sách' },
        edit:   { border: 'border-warning', header: 'bg-warning text-dark',  title: '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa thể loại sách' },
        delete: { border: 'border-danger',  header: 'bg-danger text-white',  title: '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm thể loại sách' },
    };

    let itemsMap          = cfg.items || {};
    let currentMode       = '';
    let fetchController   = null;
    let keywordTimer      = null;
    let pendingDeleteItem = null;
    let pendingEditItem   = null;
    let deleteConfirmed   = false;
    let saveConfirmed     = false;

    // ============== TIỆN ÍCH ==============
    const esc = (str) => String(str ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));

    const catCode = (id) => 'TL' + String(id).padStart(3, '0');
    const bookBadgeClass = (count) => (count > 0 ? 'bg-info text-dark' : 'bg-secondary');

    const getOldValue = (oldData, key, fallback) =>
        (oldData && Object.prototype.hasOwnProperty.call(oldData, key))
            ? String(oldData[key] ?? '')
            : fallback;

    function setTableDimmed(isDimmed) {
        const tableCard = byId('itemTableCard');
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

    // ============== LỖI & VALIDATE ==============
    function showError(key, msg = '') {
        const input = byId(FIELD_INPUTS[key]);
        const errEl = byId('err_' + key);
        const hasErr = Boolean(msg);

        input?.classList.toggle('is-invalid', hasErr);
        if (errEl) {
            errEl.textContent = msg;
            errEl.classList.toggle('d-none', !hasErr);
            errEl.classList.toggle('d-block', hasErr);
        }
    }

    function clearAllErrors() {
        Object.keys(FIELD_INPUTS).forEach((k) => showError(k, ''));
    }

    function applyErrors(errors) {
        if (!errors || typeof errors !== 'object') return;
        clearAllErrors();
        Object.keys(errors).forEach((k) => showError(k, errors[k]));

        if (errors.ten_the_loai) {
            const target = byId('card_ten_the_loai');
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                target.focus?.({ preventScroll: true });
            }
        }
    }

    function validateTenTheLoaiField() {
        const val = byId('card_ten_the_loai')?.value.trim() || '';
        return val ? '' : 'Tên thể loại sách không được để trống.';
    }

    // ============== MỞ / ĐÓNG CARD ==============
    function fillCardFields(mode, item, oldData) {
        const colTenTheLoai = byId('col_ten_the_loai');
        const colSoDauSach  = byId('col_so_dau_sach');

        if (mode === 'add') {
            colSoDauSach?.classList.add('d-none');
            if (colTenTheLoai) colTenTheLoai.className = 'col-md-9';

            byId('card_id').value           = '';
            byId('card_id_display').value   = cfg.nextCode || '';
            byId('card_ten_the_loai').value = getOldValue(oldData, 'ten_the_loai', '');
            return;
        }

        const bookCount = parseInt(item.so_dau_sach ?? 0, 10);
        colSoDauSach?.classList.remove('d-none');
        if (colTenTheLoai) colTenTheLoai.className = 'col-md-6';

        byId('card_id').value           = item.id;
        byId('card_id_display').value   = item.ma_tl || catCode(item.id);
        byId('card_ten_the_loai').value = getOldValue(oldData, 'ten_the_loai', item.ten_the_loai || '');
        byId('card_so_dau_sach').value  = `${bookCount} đầu sách`;
    }

    function openItemCard(mode, item = null, oldData = null) {
        if (mode !== 'add' && !item) return;

        const card      = byId('itemActionCard');
        const header    = byId('cardHeader');
        const title     = byId('cardTitle');
        const btnSave   = byId('btnSaveCard');
        const btnDelete = byId('btnDeleteCard');
        const impactEl  = byId('deleteBookImpact');
        const theme     = CARD_THEMES[mode];
        if (!card || !header || !title || !theme) return;

        clearAllErrors();
        currentMode       = mode;
        deleteConfirmed   = false;
        saveConfirmed     = false;
        pendingDeleteItem = (mode === 'delete') ? item : null;
        pendingEditItem   = (mode === 'edit') ? item : null;

        if (impactEl) impactEl.textContent = '';

        const editable = (mode === 'add' || mode === 'edit');
        byId('deleteWarningBox')?.classList.toggle('d-none', mode !== 'delete');
        btnDelete?.classList.toggle('d-none', mode !== 'delete');
        btnSave?.classList.toggle('d-none', !editable);

        byId('card_action_type').value = mode;
        title.innerHTML  = theme.title;
        card.className   = `card ${theme.border} mb-4 shadow`;
        header.className = `card-header ${theme.header} d-flex align-items-center`;

        fillCardFields(mode, item, oldData);

        document.querySelectorAll('#itemActionCard .editable-field').forEach((el) => (el.disabled = !editable));

        if (editable && btnSave) {
            btnSave.innerHTML = mode === 'add'
                ? '<i class="bi bi-plus-lg me-1"></i> Thêm thể loại'
                : '<i class="bi bi-save me-1"></i> Lưu thay đổi';
            btnSave.className = mode === 'add' ? 'btn btn-success' : 'btn btn-primary';
        }

        if (mode === 'delete' && impactEl) {
            const bookCount = parseInt(item.so_dau_sach ?? 0, 10);
            if (bookCount > 0) {
                impactEl.textContent = `Hiện có ${bookCount} đầu sách đang gắn thể loại này. Liên kết vẫn được giữ để khôi phục, và trên bảng sách sẽ hiển thị nhãn (Đã xóa).`;
            }
        }

        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeItemCard() {
        byId('itemActionCard')?.classList.add('d-none');
        setTableDimmed(false);
        clearAllErrors();
        currentMode       = '';
        deleteConfirmed   = false;
        saveConfirmed     = false;
        pendingDeleteItem = null;
        pendingEditItem   = null;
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

    function collectEditChanges(orig) {
        if (!orig) return [];
        const changes = [];

        const newName = byId('card_ten_the_loai')?.value.trim() || '';
        const oldName = String(orig.ten_the_loai || '').trim();
        if (newName !== oldName) {
            changes.push(`Tên thể loại: "${oldName}" → "${newName}"`);
        }

        return changes;
    }

    function openDeleteModal() {
        const item = pendingDeleteItem;
        if (!item) return;

        const code = item.ma_tl || catCode(item.id);
        const bookCount = parseInt(item.so_dau_sach ?? 0, 10);

        byId('modal_del_ma_tl').textContent = code;
        byId('modal_del_ten_the_loai').textContent = item.ten_the_loai || '-';

        const countEl = byId('modal_del_so_dau_sach');
        countEl.textContent = `${bookCount} đầu sách`;
        countEl.className = 'badge ' + bookBadgeClass(bookCount);

        const noteEl = byId('modal_del_book_note');
        if (noteEl) {
            if (bookCount > 0) {
                noteEl.textContent = `Hiện có ${bookCount} đầu sách đang gắn thể loại này. Sách không bị xóa và trên bảng sách sẽ hiển thị nhãn (Đã xóa).`;
                noteEl.classList.remove('d-none');
            } else {
                noteEl.textContent = '';
                noteEl.classList.add('d-none');
            }
        }

        const btn = byId('btnConfirmFinalDelete');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-trash me-1"></i> Đồng ý thu hồi';
        }

        openModal('confirmSoftDeleteModal', `Xác nhận thu hồi thể loại "${item.ten_the_loai}" (${code})?`, () => {
            deleteConfirmed = true;
            byId('categoryActionForm')?.submit();
        });
    }

    function openSaveModal() {
        const item = pendingEditItem;
        const code = byId('card_id_display')?.value || (item ? (item.ma_tl || catCode(item.id)) : '-');
        const name = byId('card_ten_the_loai')?.value.trim() || item?.ten_the_loai || '-';
        const bookCount = parseInt(item?.so_dau_sach ?? 0, 10);

        byId('modal_save_ma_tl').textContent = code;
        byId('modal_save_ten_the_loai').textContent = name;

        const countEl = byId('modal_save_so_dau_sach');
        countEl.textContent = `${bookCount} đầu sách`;
        countEl.className = 'badge ' + bookBadgeClass(bookCount);

        const listEl = byId('modal_save_changes_list');
        const noChgEl = byId('modal_save_no_change');
        if (listEl && noChgEl) {
            const changes = collectEditChanges(item);
            listEl.innerHTML = changes.map((txt) => `<li>${esc(txt)}</li>`).join('');
            listEl.classList.toggle('d-none', changes.length === 0);
            noChgEl.classList.toggle('d-none', changes.length > 0);
        }

        const btn = byId('btnConfirmFinalSave');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Đồng ý lưu';
        }

        openModal('confirmSaveEditModal', `Xác nhận lưu thay đổi cho thể loại "${name}" (${code})?`, () => {
            saveConfirmed = true;
            byId('categoryActionForm')?.submit();
        });
    }

    // ============== AJAX LỌC & PHÂN TRANG ==============
    function buildFilterParams(page) {
        const params  = new URLSearchParams();
        const keyword = byId('filter_keyword')?.value.trim() || '';
        const limit   = parseInt(byId('filter_limit')?.value || '10', 10);

        if (keyword) params.set('keyword', keyword);
        if (limit !== 10) params.set('limit', String(limit));
        if (page > 1) params.set('page', String(page));

        return params;
    }

    function renderTableRows(categories) {
        const tbody = byId('categoryTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(categories) || categories.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center py-4 text-muted">Không có dữ liệu thể loại phù hợp.</td></tr>';
            return;
        }

        tbody.innerHTML = categories.map((tl) => {
            const id = parseInt(tl.id, 10);
            itemsMap[id] = tl;

            const maTl = tl.ma_tl || catCode(id);
            const count = parseInt(tl.so_dau_sach ?? 0, 10);

            return `
                <tr>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${esc(maTl)}</td>
                    <td class="fw-semibold">${esc(tl.ten_the_loai)}</td>
                    <td class="text-center"><span class="badge ${bookBadgeClass(count)}">${count} đầu sách</span></td>
                    <td class="text-center text-nowrap" style="width: 140px;">
                        <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết" data-action="view" data-id="${id}"><i class="bi bi-eye"></i></button>
                            <button type="button" class="btn btn-sm btn-warning" title="Sửa" data-action="edit" data-id="${id}"><i class="bi bi-pencil-square"></i></button>
                            <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm" data-action="delete" data-id="${id}"><i class="bi bi-trash"></i></button>
                        </div>
                    </td>
                </tr>`;
        }).join('');
    }

    function renderPagination(p, baseParams) {
        const infoEl = byId('categoryPaginationInfo');
        const navEl = byId('categoryPaginationNav');
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> thể loại (Trang ${Number(p.page)}/${Number(p.total_page)})`;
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

    async function fetchCategories(page = 1) {
        if (fetchController) fetchController.abort();
        fetchController = new AbortController();

        const params = buildFilterParams(page);
        const qs = params.toString();
        const spinner = byId('filterSpinner');
        const tbody = byId('categoryTableBody');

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
                showAjaxError(payload.message || 'Không thể tải danh sách thể loại sách.');
                return;
            }

            renderTableRows(payload.data || []);

            const baseParams = new URLSearchParams(params);
            baseParams.delete('page');
            renderPagination(payload.pagination, baseParams);

            const finalParams = new URLSearchParams(baseParams);
            if (payload.pagination.page > 1) finalParams.set('page', String(payload.pagination.page));
            const finalQs = finalParams.toString();
            window.history.replaceState(null, '', cfg.pageUrl + (finalQs ? '?' + finalQs : ''));

            byId('btnResetFilter')?.classList.toggle('d-none', finalQs === '');
        } catch (err) {
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu thể loại sách.');
        } finally {
            spinner?.classList.add('d-none');
            if (tbody) tbody.style.opacity = '';
        }
    }

    // ============== GẮN SỰ KIỆN ==============
    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;

        const pageLink = e.target.closest('#categoryPaginationNav a[data-page]');
        if (pageLink) {
            e.preventDefault();
            const li = pageLink.closest('.page-item');
            if (li?.classList.contains('disabled') || li?.classList.contains('active')) return;
            const target = parseInt(pageLink.dataset.page || '1', 10);
            fetchCategories(Number.isFinite(target) && target > 0 ? target : 1);
            return;
        }

        const trigger = e.target.closest('[data-action]');
        if (!trigger) return;

        const action = trigger.dataset.action;
        if (action === 'add') openItemCard('add');
        else if (action === 'close') closeItemCard();
        else if (['view', 'edit', 'delete'].includes(action)) {
            const item = itemsMap[trigger.dataset.id || ''];
            if (!item) return;
            openItemCard(action, item);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const flashToast = byId('flashToast');
        if (flashToast && window.bootstrap?.Toast) {
            bootstrap.Toast.getOrCreateInstance(flashToast, { delay: 4500 }).show();
        }

        byId('btnCloseAjaxError')?.addEventListener('click', hideAjaxError);

        // Bộ lọc AJAX
        const filterForm    = byId('categoryFilterForm');
        const filterKeyword = byId('filter_keyword');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchCategories(1);
        });
        filterForm?.querySelectorAll('.filter-auto').forEach((el) => {
            el.addEventListener('change', () => fetchCategories(1));
        });
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchCategories(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (byId('filter_limit')) byId('filter_limit').value = '10';
            fetchCategories(1);
        });

        // Validate & submit form
        byId('card_ten_the_loai')?.addEventListener('input', () => showError('ten_the_loai'));

        const form = byId('categoryActionForm');
        if (form) {
            bindConfirmButton('btnConfirmFinalDelete', 'confirmSoftDeleteModal', 'Đang xử lý...', () => {
                deleteConfirmed = true;
                form.submit();
            });
            bindConfirmButton('btnConfirmFinalSave', 'confirmSaveEditModal', 'Đang lưu...', () => {
                saveConfirmed = true;
                form.submit();
            });

            form.addEventListener('submit', (e) => {
                const action = byId('card_action_type')?.value || '';

                if (action === 'delete') {
                    if (!deleteConfirmed) {
                        e.preventDefault();
                        openDeleteModal();
                    }
                    return;
                }

                if (action === 'view') {
                    e.preventDefault();
                    return;
                }

                const errName = validateTenTheLoaiField();
                if (errName) {
                    e.preventDefault();
                    applyErrors({ ten_the_loai: errName });
                    return;
                }

                if (action === 'edit' && !saveConfirmed) {
                    e.preventDefault();
                    openSaveModal();
                }
            });
        }

        // Mở lại form nếu server báo lỗi validate
        if (cfg.formMode === 'add') {
            openItemCard('add', null, cfg.formOld);
            applyErrors(cfg.formErrors);
        } else if (cfg.formMode === 'edit' && cfg.formId > 0) {
            const old = cfg.formOld || {};
            const fallbackItem = cfg.reopenItem || {
                id: cfg.formId,
                ma_tl: catCode(cfg.formId),
                ten_the_loai: old.ten_the_loai ?? '',
                so_dau_sach: 0,
            };
            openItemCard('edit', fallbackItem, cfg.formOld);
            applyErrors(cfg.formErrors);
        }
    });
})();