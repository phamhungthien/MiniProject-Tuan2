(() => {
    const cfg = window.PUBLISHERS_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    const FIELD_INPUTS = {
        ten_nxb:       'card_ten_nxb',
        email:         'card_email',
        so_dien_thoai: 'card_so_dien_thoai',
        dia_chi:       'card_dia_chi',
    };

    const FIELD_ORDER = ['ten_nxb', 'email', 'so_dien_thoai', 'dia_chi'];

    const CARD_THEMES = {
        add:    { border: 'border-success', header: 'bg-success text-white', title: '<i class="bi bi-plus-circle me-1"></i> Thêm nhà xuất bản mới' },
        view:   { border: 'border-info',    header: 'bg-info text-white',    title: '<i class="bi bi-eye me-1"></i> Chi tiết nhà xuất bản' },
        edit:   { border: 'border-warning', header: 'bg-warning text-dark',  title: '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa nhà xuất bản' },
        delete: { border: 'border-danger',  header: 'bg-danger text-white',  title: '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm nhà xuất bản' },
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

    const pubCode = (id) => 'NXB' + String(id).padStart(3, '0');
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

        const firstKey = FIELD_ORDER.find((k) => errors[k]);
        const target = firstKey ? byId(FIELD_INPUTS[firstKey]) : null;
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            target.focus?.({ preventScroll: true });
        }
    }

    function validateField(key) {
        if (key === 'ten_nxb') {
            const val = byId('card_ten_nxb')?.value.trim() || '';
            return val ? '' : 'Tên nhà xuất bản không được để trống.';
        }
        if (key === 'email') {
            const val = byId('card_email')?.value.trim() || '';
            if (val && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                return 'Định dạng email không hợp lệ.';
            }
            return '';
        }
        if (key === 'so_dien_thoai') {
            const val = byId('card_so_dien_thoai')?.value.trim() || '';
            if (val && !/^[0-9]{9,15}$/.test(val)) {
                return 'Số điện thoại chỉ gồm chữ số (từ 9 đến 15 số).';
            }
            return '';
        }
        return '';
    }

    function validateAllFields() {
        const errors = {};
        ['ten_nxb', 'email', 'so_dien_thoai'].forEach((k) => {
            const msg = validateField(k);
            if (msg) errors[k] = msg;
        });
        return errors;
    }

    // ============== MỞ / ĐÓNG CARD ==============
    function fillCardFields(mode, item, oldData) {
        const colTenNxb    = byId('col_ten_nxb');
        const colSoDauSach = byId('col_so_dau_sach');

        if (mode === 'add') {
            colSoDauSach?.classList.add('d-none');
            if (colTenNxb) colTenNxb.className = 'col-md-9';

            byId('card_id').value            = '';
            byId('card_id_display').value    = cfg.nextCode || '';
            byId('card_ten_nxb').value       = getOldValue(oldData, 'ten_nxb', '');
            byId('card_so_dau_sach').value   = '0 đầu sách';
            byId('card_email').value         = getOldValue(oldData, 'email', '');
            byId('card_so_dien_thoai').value = getOldValue(oldData, 'so_dien_thoai', '');
            byId('card_dia_chi').value       = getOldValue(oldData, 'dia_chi', '');
            return;
        }

        const bookCount = parseInt(item.so_dau_sach ?? 0, 10);
        colSoDauSach?.classList.remove('d-none');
        if (colTenNxb) colTenNxb.className = 'col-md-6';

        byId('card_id').value            = item.id;
        byId('card_id_display').value    = item.ma_nxb || pubCode(item.id);
        byId('card_ten_nxb').value       = getOldValue(oldData, 'ten_nxb', item.ten_nxb || '');
        byId('card_so_dau_sach').value   = `${bookCount} đầu sách`;
        byId('card_email').value         = getOldValue(oldData, 'email', item.email || '');
        byId('card_so_dien_thoai').value = getOldValue(oldData, 'so_dien_thoai', item.so_dien_thoai || '');
        byId('card_dia_chi').value       = getOldValue(oldData, 'dia_chi', item.dia_chi || '');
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
                ? '<i class="bi bi-plus-lg me-1"></i> Thêm NXB'
                : '<i class="bi bi-save me-1"></i> Lưu thay đổi';
            btnSave.className = mode === 'add' ? 'btn btn-success' : 'btn btn-primary';
        }

        if (mode === 'delete' && impactEl) {
            const bookCount = parseInt(item.so_dau_sach ?? 0, 10);
            if (bookCount > 0) {
                impactEl.textContent = `Hiện có ${bookCount} đầu sách thuộc NXB này. Liên kết vẫn được giữ để khôi phục, và trên bảng sách sẽ hiển thị nhãn (Đã xóa).`;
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

        const newName = byId('card_ten_nxb')?.value.trim() || '';
        const oldName = String(orig.ten_nxb || '').trim();
        if (newName !== oldName) {
            changes.push(`Tên NXB: "${oldName}" → "${newName}"`);
        }

        const newEmail = (byId('card_email')?.value.trim() || '').toLowerCase();
        const oldEmail = String(orig.email || '').trim().toLowerCase();
        if (newEmail !== oldEmail) {
            changes.push(`Email: "${oldEmail || 'Chưa cập nhật'}" → "${newEmail || 'Để trống'}"`);
        }

        const newPhone = byId('card_so_dien_thoai')?.value.trim() || '';
        const oldPhone = String(orig.so_dien_thoai || '').trim();
        if (newPhone !== oldPhone) {
            changes.push(`Số điện thoại: "${oldPhone || '-'}" → "${newPhone || 'Để trống'}"`);
        }

        const newAddr = byId('card_dia_chi')?.value.trim() || '';
        const oldAddr = String(orig.dia_chi || '').trim();
        if (newAddr !== oldAddr) {
            changes.push(`Địa chỉ: "${oldAddr || '-'}" → "${newAddr || 'Để trống'}"`);
        }

        return changes;
    }

    function openDeleteModal() {
        const item = pendingDeleteItem;
        if (!item) return;

        const code = item.ma_nxb || pubCode(item.id);
        const bookCount = parseInt(item.so_dau_sach ?? 0, 10);

        byId('modal_del_ma_nxb').textContent = code;
        byId('modal_del_ten_nxb').textContent = item.ten_nxb || '-';
        byId('modal_del_email').textContent = item.email || 'Chưa cập nhật';
        byId('modal_del_so_dien_thoai').textContent = item.so_dien_thoai || '-';
        byId('modal_del_dia_chi').textContent = item.dia_chi || '-';

        const countEl = byId('modal_del_so_dau_sach');
        countEl.textContent = `${bookCount} đầu sách`;
        countEl.className = 'badge ' + bookBadgeClass(bookCount);

        const noteEl = byId('modal_del_book_note');
        if (noteEl) {
            if (bookCount > 0) {
                noteEl.textContent = `Hiện có ${bookCount} đầu sách thuộc NXB này. Sách không bị xóa và trên bảng sách sẽ hiển thị nhãn (Đã xóa).`;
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

        openModal('confirmSoftDeleteModal', `Xác nhận thu hồi nhà xuất bản "${item.ten_nxb}" (${code})?`, () => {
            deleteConfirmed = true;
            byId('publisherActionForm')?.submit();
        });
    }

    function openSaveModal() {
        const item = pendingEditItem;
        const code = byId('card_id_display')?.value || (item ? (item.ma_nxb || pubCode(item.id)) : '-');
        const name = byId('card_ten_nxb')?.value.trim() || item?.ten_nxb || '-';
        const bookCount = parseInt(item?.so_dau_sach ?? 0, 10);

        byId('modal_save_ma_nxb').textContent = code;
        byId('modal_save_ten_nxb').textContent = name;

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

        openModal('confirmSaveEditModal', `Xác nhận lưu thay đổi cho nhà xuất bản "${name}" (${code})?`, () => {
            saveConfirmed = true;
            byId('publisherActionForm')?.submit();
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

    function renderTableRows(publishers) {
        const tbody = byId('publisherTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(publishers) || publishers.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu nhà xuất bản phù hợp.</td></tr>';
            return;
        }

        tbody.innerHTML = publishers.map((item) => {
            const id = parseInt(item.id, 10);
            itemsMap[id] = item;

            const maNxb = item.ma_nxb || pubCode(id);
            const count = parseInt(item.so_dau_sach ?? 0, 10);
            const emailHtml = item.email
                ? esc(item.email)
                : '<span class="text-muted fst-italic">Chưa cập nhật</span>';
            const phoneHtml = item.so_dien_thoai
                ? esc(item.so_dien_thoai)
                : '<span class="text-muted fst-italic">-</span>';

            return `
                <tr>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${esc(maNxb)}</td>
                    <td class="fw-semibold">${esc(item.ten_nxb)}</td>
                    <td>${emailHtml}</td>
                    <td class="text-center text-nowrap">${phoneHtml}</td>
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
        const infoEl = byId('publisherPaginationInfo');
        const navEl = byId('publisherPaginationNav');
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> nhà xuất bản (Trang ${Number(p.page)}/${Number(p.total_page)})`;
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

    async function fetchPublishers(page = 1) {
        if (fetchController) fetchController.abort();
        fetchController = new AbortController();

        const params = buildFilterParams(page);
        const qs = params.toString();
        const spinner = byId('filterSpinner');
        const tbody = byId('publisherTableBody');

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
                showAjaxError(payload.message || 'Không thể tải danh sách nhà xuất bản.');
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
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu nhà xuất bản.');
        } finally {
            spinner?.classList.add('d-none');
            if (tbody) tbody.style.opacity = '';
        }
    }

    // ============== GẮN SỰ KIỆN ==============
    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;

        const pageLink = e.target.closest('#publisherPaginationNav a[data-page]');
        if (pageLink) {
            e.preventDefault();
            const li = pageLink.closest('.page-item');
            if (li?.classList.contains('disabled') || li?.classList.contains('active')) return;
            const target = parseInt(pageLink.dataset.page || '1', 10);
            fetchPublishers(Number.isFinite(target) && target > 0 ? target : 1);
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
        const filterForm    = byId('publisherFilterForm');
        const filterKeyword = byId('filter_keyword');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchPublishers(1);
        });
        filterForm?.querySelectorAll('.filter-auto').forEach((el) => {
            el.addEventListener('change', () => fetchPublishers(1));
        });
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchPublishers(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (byId('filter_limit')) byId('filter_limit').value = '10';
            fetchPublishers(1);
        });

        // Validate & submit form
        byId('card_ten_nxb')?.addEventListener('input', () => showError('ten_nxb'));
        byId('card_dia_chi')?.addEventListener('input', () => showError('dia_chi'));

        const inputEmail = byId('card_email');
        inputEmail?.addEventListener('input', () => showError('email'));
        inputEmail?.addEventListener('change', () => {
            if (currentMode === 'add' || currentMode === 'edit') {
                showError('email', validateField('email'));
            }
        });

        const inputPhone = byId('card_so_dien_thoai');
        inputPhone?.addEventListener('input', () => showError('so_dien_thoai'));
        inputPhone?.addEventListener('change', () => {
            if (currentMode === 'add' || currentMode === 'edit') {
                showError('so_dien_thoai', validateField('so_dien_thoai'));
            }
        });

        const form = byId('publisherActionForm');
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

                const errors = validateAllFields();
                if (Object.keys(errors).length > 0) {
                    e.preventDefault();
                    applyErrors(errors);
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
                ma_nxb: pubCode(cfg.formId),
                ten_nxb: old.ten_nxb ?? '',
                email: old.email ?? '',
                so_dien_thoai: old.so_dien_thoai ?? '',
                dia_chi: old.dia_chi ?? '',
                so_dau_sach: 0,
            };
            openItemCard('edit', fallbackItem, cfg.formOld);
            applyErrors(cfg.formErrors);
        }
    });
})();