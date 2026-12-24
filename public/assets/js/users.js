(() => {
    const cfg = window.EMPLOYEES_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    const FIELD_INPUTS = {
        ho_ten:        'card_ho_ten',
        email:         'card_email',
        so_dien_thoai: 'card_so_dien_thoai',
        vai_tro:       'card_vai_tro',
    };

    const VALID_ROLES = ['nv', 'qtv', 'super_admin'];

    const ROLE_META = {
        super_admin: { text: 'Super Admin',   cls: 'bg-danger' },
        qtv:         { text: 'Quản trị viên', cls: 'bg-primary' },
        nv:          { text: 'Nhân viên',     cls: 'bg-info text-dark' },
    };

    const CARD_THEMES = {
        add:    { border: 'border-success', header: 'bg-success text-white', title: '<i class="bi bi-plus-circle me-1"></i> Thêm nhân viên mới' },
        view:   { border: 'border-info',    header: 'bg-info text-white',    title: '<i class="bi bi-eye me-1"></i> Chi tiết nhân viên' },
        edit:   { border: 'border-warning', header: 'bg-warning text-dark',  title: '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa thông tin nhân viên' },
        delete: { border: 'border-danger',  header: 'bg-danger text-white',  title: '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm nhân viên' },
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

    const getRole = (role) => ROLE_META[role] || ROLE_META.nv;
    const empCode = (id) => 'NV' + String(id).padStart(3, '0');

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

        const firstKey = ['ho_ten', 'email', 'so_dien_thoai', 'vai_tro'].find((k) => errors[k]);
        const target = firstKey ? byId(FIELD_INPUTS[firstKey]) : null;
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            target.focus?.({ preventScroll: true });
        }
    }

    function validateField(key) {
        if (key === 'ho_ten') {
            const val = byId('card_ho_ten')?.value.trim() || '';
            return val ? '' : 'Họ và tên nhân viên không được để trống.';
        }
        if (key === 'email') {
            const val = byId('card_email')?.value.trim() || '';
            if (!val) return 'Email của nhân viên không được để trống.';
            return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val) ? '' : 'Định dạng email không hợp lệ.';
        }
        if (key === 'so_dien_thoai') {
            const val = byId('card_so_dien_thoai')?.value.trim() || '';
            if (!val) return 'Số điện thoại của nhân viên không được để trống.';
            return /^[0-9]{9,10}$/.test(val) ? '' : 'Số điện thoại chỉ gồm chữ số (từ 9 đến 10 số).';
        }
        if (key === 'vai_tro') {
            const val = byId('card_vai_tro')?.value || '';
            return VALID_ROLES.includes(val) ? '' : 'Vai trò người dùng không hợp lệ.';
        }
        return '';
    }

    function validateAllFields() {
        const errors = {};
        Object.keys(FIELD_INPUTS).forEach((k) => {
            const msg = validateField(k);
            if (msg) errors[k] = msg;
        });
        return errors;
    }

    // ============== ĐỒNG BỘ MÃ NV / SA & CARD ==============
    function syncPreviewCode() {
        const action = byId('card_action_type')?.value || '';
        const role   = byId('card_vai_tro')?.value || 'nv';
        const disp   = byId('card_id_display');
        if (!disp) return;

        if (action === 'add') {
            disp.value = (role === 'super_admin') ? (cfg.nextSaCode || '') : (cfg.nextCode || '');
        } else if (action === 'edit' && disp.value) {
            const numPart = disp.value.replace(/^[A-Za-z]+/, '') || String(byId('card_id')?.value || '').padStart(3, '0');
            disp.value = ((role === 'super_admin') ? 'SA' : 'NV') + numPart;
        }
    }

    function fillCardFields(mode, item, oldData) {
        if (mode === 'add') {
            byId('card_id').value            = '';
            byId('card_vai_tro').value       = getOldValue(oldData, 'vai_tro', 'nv');
            byId('card_ho_ten').value        = getOldValue(oldData, 'ho_ten', '');
            byId('card_email').value         = getOldValue(oldData, 'email', '');
            byId('card_so_dien_thoai').value = getOldValue(oldData, 'so_dien_thoai', '');
            syncPreviewCode();
            return;
        }

        byId('card_id').value            = item.id;
        byId('card_id_display').value    = item.ma_nv || empCode(item.id);
        byId('card_ho_ten').value        = getOldValue(oldData, 'ho_ten', item.ho_ten || '');
        byId('card_email').value         = getOldValue(oldData, 'email', item.email || '');
        byId('card_so_dien_thoai').value = getOldValue(oldData, 'so_dien_thoai', item.so_dien_thoai || '');
        byId('card_vai_tro').value       = getOldValue(oldData, 'vai_tro', item.vai_tro || 'nv');

        if (mode === 'edit' && oldData && Object.prototype.hasOwnProperty.call(oldData, 'vai_tro')
            && VALID_ROLES.includes(byId('card_vai_tro').value)) {
            syncPreviewCode();
        }
    }

    function openItemCard(mode, item = null, oldData = null) {
        if (mode !== 'add' && !item) return;
        if (mode === 'delete' && item.vai_tro === 'super_admin') return;

        const card      = byId('itemActionCard');
        const header    = byId('cardHeader');
        const title     = byId('cardTitle');
        const btnSave   = byId('btnSaveCard');
        const btnDelete = byId('btnDeleteCard');
        const theme     = CARD_THEMES[mode];
        if (!card || !header || !title || !theme) return;

        clearAllErrors();
        currentMode       = mode;
        deleteConfirmed   = false;
        saveConfirmed     = false;
        pendingDeleteItem = (mode === 'delete') ? item : null;
        pendingEditItem   = (mode === 'edit') ? item : null;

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
                ? '<i class="bi bi-plus-lg me-1"></i> Thêm nhân viên'
                : '<i class="bi bi-save me-1"></i> Lưu thay đổi';
            btnSave.className = mode === 'add' ? 'btn btn-success' : 'btn btn-primary';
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

        const newName = byId('card_ho_ten')?.value.trim() || '';
        const oldName = String(orig.ho_ten || '').trim();
        if (newName !== oldName) {
            changes.push(`Họ và tên: "${oldName}" → "${newName}"`);
        }

        const newEmail = (byId('card_email')?.value.trim() || '').toLowerCase();
        const oldEmail = String(orig.email || '').trim().toLowerCase();
        if (newEmail !== oldEmail) {
            changes.push(`Email: "${oldEmail || 'Chưa cập nhật'}" → "${newEmail}"`);
        }

        const newPhone = byId('card_so_dien_thoai')?.value.trim() || '';
        const oldPhone = String(orig.so_dien_thoai || '').trim();
        if (newPhone !== oldPhone) {
            changes.push(`Số điện thoại: "${oldPhone || '-'}" → "${newPhone}"`);
        }

        const newRole = byId('card_vai_tro')?.value || 'nv';
        const oldRole = String(orig.vai_tro || 'nv');
        if (newRole !== oldRole) {
            changes.push(`Vai trò: ${getRole(oldRole).text} → ${getRole(newRole).text}`);

            const origCode = orig.ma_nv || empCode(orig.id);
            const numPart = origCode.replace(/^[A-Za-z]+/, '') || String(orig.id).padStart(3, '0');
            const candidateCode = (newRole === 'super_admin' ? 'SA' : 'NV') + numPart;
            if (candidateCode !== origCode) {
                changes.push(`Mã NV (dự kiến đồng bộ): ${origCode} → ${candidateCode}`);
            }
        }

        return changes;
    }

    function openDeleteModal() {
        const item = pendingDeleteItem;
        if (!item || item.vai_tro === 'super_admin') return;

        const code = item.ma_nv || empCode(item.id);
        const role = getRole(item.vai_tro);

        byId('modal_del_ma_nv').textContent = code;
        byId('modal_del_ho_ten').textContent = item.ho_ten || '-';
        byId('modal_del_email').textContent = item.email || 'Chưa cập nhật';
        byId('modal_del_so_dien_thoai').textContent = item.so_dien_thoai || '-';

        const roleEl = byId('modal_del_vai_tro');
        roleEl.textContent = role.text;
        roleEl.className = 'badge ' + role.cls;

        const btn = byId('btnConfirmFinalDelete');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-trash me-1"></i> Đồng ý thu hồi';
        }

        openModal('confirmSoftDeleteModal', `Xác nhận thu hồi hồ sơ nhân viên "${item.ho_ten}" (${code})?`, () => {
            deleteConfirmed = true;
            byId('employeeActionForm')?.submit();
        });
    }

    function openSaveModal() {
        const item = pendingEditItem;
        const code = byId('card_id_display')?.value || (item ? (item.ma_nv || empCode(item.id)) : '-');
        const name = byId('card_ho_ten')?.value.trim() || item?.ho_ten || '-';
        const role = getRole(byId('card_vai_tro')?.value || item?.vai_tro || 'nv');

        byId('modal_save_ma_nv').textContent = code;
        byId('modal_save_ho_ten').textContent = name;

        const roleEl = byId('modal_save_vai_tro');
        roleEl.textContent = role.text;
        roleEl.className = 'badge ' + role.cls;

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

        openModal('confirmSaveEditModal', `Xác nhận lưu thay đổi cho nhân viên "${name}" (${code})?`, () => {
            saveConfirmed = true;
            byId('employeeActionForm')?.submit();
        });
    }

    // ============== AJAX LỌC & PHÂN TRANG ==============
    function buildFilterParams(page) {
        const params  = new URLSearchParams();
        const keyword = byId('filter_keyword')?.value.trim() || '';
        const vaiTro  = byId('filter_vai_tro')?.value.trim() || '';
        const limit   = parseInt(byId('filter_limit')?.value || '10', 10);

        if (keyword) params.set('keyword', keyword);
        if (vaiTro) params.set('vai_tro', vaiTro);
        if (limit !== 10) params.set('limit', String(limit));
        if (page > 1) params.set('page', String(page));

        return params;
    }

    function renderTableRows(users) {
        const tbody = byId('employeeTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(users) || users.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu nhân viên phù hợp.</td></tr>';
            return;
        }

        tbody.innerHTML = users.map((nv) => {
            const id = parseInt(nv.id, 10);
            itemsMap[id] = nv;

            const role = getRole(nv.vai_tro);
            const emailHtml = nv.email
                ? esc(nv.email)
                : '<span class="text-muted fst-italic">Chưa cập nhật</span>';
            const phoneHtml = nv.so_dien_thoai
                ? esc(nv.so_dien_thoai)
                : '<span class="text-muted fst-italic">-</span>';

            const deleteBtn = nv.vai_tro !== 'super_admin'
                ? `<button type="button" class="btn btn-sm btn-danger" title="Xóa mềm" data-action="delete" data-id="${id}"><i class="bi bi-trash"></i></button>`
                : '';

            return `
                <tr>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${esc(nv.ma_nv || empCode(id))}</td>
                    <td class="fw-semibold">${esc(nv.ho_ten)}</td>
                    <td>${emailHtml}</td>
                    <td class="text-center text-nowrap">${phoneHtml}</td>
                    <td class="text-center text-nowrap"><span class="badge ${role.cls}">${esc(role.text)}</span></td>
                    <td class="text-center text-nowrap" style="width: 140px;">
                        <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết" data-action="view" data-id="${id}"><i class="bi bi-eye"></i></button>
                            <button type="button" class="btn btn-sm btn-warning" title="Sửa" data-action="edit" data-id="${id}"><i class="bi bi-pencil-square"></i></button>
                            ${deleteBtn}
                        </div>
                    </td>
                </tr>`;
        }).join('');
    }

    function renderPagination(p, baseParams) {
        const infoEl = byId('employeePaginationInfo');
        const navEl = byId('employeePaginationNav');
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> nhân viên (Trang ${Number(p.page)}/${Number(p.total_page)})`;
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

    async function fetchEmployees(page = 1) {
        if (fetchController) fetchController.abort();
        fetchController = new AbortController();

        const params = buildFilterParams(page);
        const qs = params.toString();
        const spinner = byId('filterSpinner');
        const tbody = byId('employeeTableBody');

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
                showAjaxError(payload.message || 'Không thể tải danh sách nhân viên.');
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
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu nhân viên.');
        } finally {
            spinner?.classList.add('d-none');
            if (tbody) tbody.style.opacity = '';
        }
    }

    // ============== GẮN SỰ KIỆN ==============
    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;

        const pageLink = e.target.closest('#employeePaginationNav a[data-page]');
        if (pageLink) {
            e.preventDefault();
            const li = pageLink.closest('.page-item');
            if (li?.classList.contains('disabled') || li?.classList.contains('active')) return;
            const target = parseInt(pageLink.dataset.page || '1', 10);
            fetchEmployees(Number.isFinite(target) && target > 0 ? target : 1);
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
        const filterForm    = byId('employeeFilterForm');
        const filterKeyword = byId('filter_keyword');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchEmployees(1);
        });
        filterForm?.querySelectorAll('.filter-auto').forEach((el) => {
            el.addEventListener('change', () => fetchEmployees(1));
        });
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchEmployees(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (byId('filter_vai_tro')) byId('filter_vai_tro').value = '';
            if (byId('filter_limit')) byId('filter_limit').value = '10';
            fetchEmployees(1);
        });

        // Validate & submit form
        byId('card_ho_ten')?.addEventListener('input', () => showError('ho_ten'));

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

        byId('card_vai_tro')?.addEventListener('change', () => {
            showError('vai_tro');
            syncPreviewCode();
        });

        const form = byId('employeeActionForm');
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
                    if (pendingDeleteItem?.vai_tro === 'super_admin') {
                        e.preventDefault();
                        return;
                    }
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
                ma_nv: empCode(cfg.formId),
                ho_ten: old.ho_ten ?? '',
                email: old.email ?? '',
                so_dien_thoai: old.so_dien_thoai ?? '',
                vai_tro: old.vai_tro ?? 'nv',
            };
            openItemCard('edit', fallbackItem, cfg.formOld);
            applyErrors(cfg.formErrors);
        }
    });
})();