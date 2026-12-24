(() => {
    const cfg = window.ACCOUNTS_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    const FIELD_INPUTS = {
        user_id:    'card_user_id',
        username:   'card_username',
        password:   'card_password',
        trang_thai: 'card_trang_thai',
    };

    const VALID_STATUSES      = ['Hoạt động', 'Khóa'];
    const LOCKED_STATUS_ROLES = ['super_admin'];

    const ROLE_META = {
        super_admin: { text: 'Super Admin',   cls: 'bg-danger' },
        qtv:         { text: 'Quản trị viên', cls: 'bg-primary' },
        nv:          { text: 'Nhân viên',     cls: 'bg-info text-dark' },
    };

    const CARD_THEMES = {
        add:    { border: 'border-success', header: 'bg-success text-white', title: '<i class="bi bi-plus-circle me-1"></i> Cấp tài khoản mới' },
        view:   { border: 'border-info',    header: 'bg-info text-white',    title: '<i class="bi bi-eye me-1"></i> Chi tiết tài khoản' },
        edit:   { border: 'border-warning', header: 'bg-warning text-dark',  title: '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa tài khoản' },
        delete: { border: 'border-danger',  header: 'bg-danger text-white',  title: '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm tài khoản' },
    };

    let itemsMap          = cfg.items || {};
    let currentMode       = '';
    let currentItemRole   = '';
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
    const statusBadgeClass = (status) => (status === 'Hoạt động' ? 'bg-success' : 'bg-secondary');
    const accountCode = (id) => 'TK' + String(id).padStart(3, '0');
    const empCode = (userId) => 'NV' + String(userId).padStart(3, '0');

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

        const firstKey = ['user_id', 'username', 'password', 'trang_thai'].find((k) => errors[k]);
        const target = firstKey ? byId(FIELD_INPUTS[firstKey]) : null;
        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            target.focus?.({ preventScroll: true });
        }
    }

    function isStatusLocked() {
        if (currentMode !== 'add' && currentMode !== 'edit') return false;
        const userSelect = byId('card_user_id');
        const selectedRole = userSelect?.options[userSelect.selectedIndex]?.dataset?.role || '';
        return LOCKED_STATUS_ROLES.includes(selectedRole) || LOCKED_STATUS_ROLES.includes(currentItemRole);
    }

    function syncStatusLock() {
        const statusSel = byId('card_trang_thai');
        const hintEl = byId('hint_trang_thai');
        if (!statusSel) return;

        const locked = isStatusLocked();
        const lockOpt = statusSel.querySelector('option[value="Khóa"]');
        if (lockOpt) {
            lockOpt.disabled = locked;
            lockOpt.hidden = locked;
        }

        if (locked) {
            statusSel.value = 'Hoạt động';
            statusSel.disabled = true;
            showError('trang_thai');
            hintEl?.classList.remove('d-none');
        } else {
            if (currentMode === 'add' || currentMode === 'edit') {
                statusSel.disabled = false;
            }
            hintEl?.classList.add('d-none');
        }
    }

    function validateField(key) {
        if (key === 'user_id') {
            const val = byId('card_user_id')?.value.trim() || '';
            return /^[1-9]\d*$/.test(val) ? '' : 'Vui lòng chọn nhân viên để lập tài khoản.';
        }
        if (key === 'username') {
            const val = byId('card_username')?.value.trim() || '';
            if (!val) return 'Tên đăng nhập không được để trống.';
            return /^[a-zA-Z]{3,50}$/.test(val)
                ? ''
                : 'Tên đăng nhập phải dài từ 3 đến 50 ký tự và chỉ gồm chữ cái (a-z, A-Z).';
        }
        if (key === 'password') {
            const val = byId('card_password')?.value.trim() || '';
            if (currentMode === 'add') {
                if (!val) return 'Mật khẩu không được để trống.';
                return val.length < 6 ? 'Mật khẩu phải có ít nhất 6 ký tự.' : '';
            }
            return (val && val.length < 6) ? 'Mật khẩu mới phải có ít nhất 6 ký tự.' : '';
        }
        if (key === 'trang_thai') {
            if (isStatusLocked()) return '';
            const val = byId('card_trang_thai')?.value || '';
            return VALID_STATUSES.includes(val) ? '' : 'Trạng thái tài khoản không hợp lệ.';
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

    // ============== ĐỒNG BỘ CARD ==============
    function ensureUserOption(selectEl, userId, code, name, role = '') {
        if (!selectEl) return;
        selectEl.querySelectorAll('option.temp-user-opt').forEach((opt) => opt.remove());

        const idStr = String(userId ?? '').trim();
        if (!idStr) return;

        const exists = Array.from(selectEl.options).some((opt) => opt.value === idStr);
        if (!exists) {
            const opt = document.createElement('option');
            opt.value = idStr;
            opt.className = 'temp-user-opt';
            opt.dataset.hasAcc = '0';
            opt.dataset.role = String(role || '');
            opt.textContent = `${code || empCode(idStr)} - ${name || 'Nhân viên không rõ'}`;
            selectEl.appendChild(opt);
        }
    }

    function togglePassword() {
        const passInput = byId('card_password');
        const icon = byId('iconTogglePass');
        if (!passInput || !icon || passInput.disabled) return;

        const isHidden = passInput.type === 'password';
        passInput.type = isHidden ? 'text' : 'password';
        icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        passInput.focus();
    }

    function fillCardFields(mode, item, oldData) {
        const userSelect = byId('card_user_id');
        const passInput  = byId('card_password');
        const lblPass    = byId('lbl_password');
        const statusSel  = byId('card_trang_thai');

        if (mode === 'add') {
            ensureUserOption(userSelect, '', '', '');
            byId('card_id').value         = '';
            byId('card_id_display').value = cfg.nextCode || '';
            userSelect.value              = getOldValue(oldData, 'user_id', '');
            byId('card_username').value   = getOldValue(oldData, 'username', '');
            statusSel.value               = getOldValue(oldData, 'trang_thai', 'Hoạt động') || 'Hoạt động';
            passInput.placeholder         = 'Nhập mật khẩu (ít nhất 6 ký tự)...';
            if (lblPass) lblPass.innerHTML = 'Mật khẩu <span class="text-danger">*</span>';

            Array.from(userSelect.options).forEach((opt) => {
                opt.disabled = (opt.value !== '' && opt.dataset.hasAcc === '1');
            });
            return;
        }

        ensureUserOption(userSelect, item.user_id, item.ma_nv, item.ho_ten, item.vai_tro);
        byId('card_id').value         = item.id;
        byId('card_id_display').value = accountCode(item.id);
        userSelect.value              = getOldValue(oldData, 'user_id', String(item.user_id ?? ''));
        byId('card_username').value   = getOldValue(oldData, 'username', item.username || '');
        statusSel.value               = getOldValue(oldData, 'trang_thai', item.trang_thai || 'Hoạt động') || 'Hoạt động';

        Array.from(userSelect.options).forEach((opt) => {
            opt.disabled = (opt.value !== '' && opt.dataset.hasAcc === '1' && opt.value !== String(item.user_id));
        });

        if (mode === 'edit') {
            if (lblPass) lblPass.innerHTML = 'Mật khẩu mới';
            passInput.placeholder = 'Để trống nếu giữ nguyên...';
        } else {
            if (lblPass) lblPass.innerHTML = 'Mật khẩu';
            passInput.placeholder = '••••••••';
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
        const btnToggle = byId('btnTogglePass');
        const passInput = byId('card_password');
        const icon      = byId('iconTogglePass');
        const theme     = CARD_THEMES[mode];
        if (!card || !header || !title || !theme) return;

        clearAllErrors();
        currentMode       = mode;
        currentItemRole   = (mode === 'edit') ? (item?.vai_tro || '') : '';
        deleteConfirmed   = false;
        saveConfirmed     = false;
        pendingDeleteItem = (mode === 'delete') ? item : null;
        pendingEditItem   = (mode === 'edit') ? item : null;

        if (passInput) {
            passInput.type = 'password';
            passInput.value = '';
        }
        if (icon) icon.className = 'bi bi-eye';

        const editable = (mode === 'add' || mode === 'edit');
        byId('deleteWarningBox')?.classList.toggle('d-none', mode !== 'delete');
        btnDelete?.classList.toggle('d-none', mode !== 'delete');
        btnSave?.classList.toggle('d-none', !editable);
        btnToggle?.classList.toggle('d-none', !editable);

        byId('card_action_type').value = mode;
        title.innerHTML  = theme.title;
        card.className   = `card ${theme.border} mb-4 shadow`;
        header.className = `card-header ${theme.header} d-flex align-items-center`;

        fillCardFields(mode, item, oldData);

        document.querySelectorAll('#itemActionCard .editable-field').forEach((el) => (el.disabled = !editable));

        if (editable && btnSave) {
            btnSave.innerHTML = mode === 'add'
                ? '<i class="bi bi-plus-lg me-1"></i> Cấp tài khoản'
                : '<i class="bi bi-save me-1"></i> Lưu thay đổi';
            btnSave.className = mode === 'add' ? 'btn btn-success' : 'btn btn-primary';
        }

        syncStatusLock();
        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeItemCard() {
        byId('itemActionCard')?.classList.add('d-none');
        setTableDimmed(false);
        clearAllErrors();
        currentMode       = '';
        currentItemRole   = '';
        deleteConfirmed   = false;
        saveConfirmed     = false;
        pendingDeleteItem = null;
        pendingEditItem   = null;
        syncStatusLock();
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

    function formatOwner(item) {
        if (!item?.ho_ten) return 'Chưa gán nhân viên';
        return `${item.ma_nv || empCode(item.user_id)} - ${item.ho_ten}`;
    }

    function collectEditChanges(orig) {
        if (!orig) return [];
        const changes = [];

        const userSel = byId('card_user_id');
        const newUserId = userSel?.value.trim() || '';
        const oldUserId = String(orig.user_id ?? '').trim();
        if (newUserId !== oldUserId) {
            const newText = userSel?.options[userSel.selectedIndex]?.textContent?.replace(/\s*\(Đã có TK\)\s*$/, '').trim() || empCode(newUserId);
            changes.push(`Chủ tài khoản: ${formatOwner(orig)} → ${newText}`);
        }

        const newUsername = byId('card_username')?.value.trim() || '';
        const oldUsername = String(orig.username || '').trim();
        if (newUsername !== oldUsername) {
            changes.push(`Tên đăng nhập: "${oldUsername}" → "${newUsername}"`);
        }

        if (byId('card_password')?.value.trim()) {
            changes.push('Mật khẩu: sẽ đổi sang mật khẩu mới');
        }

        const newStatus = byId('card_trang_thai')?.value || 'Hoạt động';
        const oldStatus = String(orig.trang_thai || 'Hoạt động');
        if (newStatus !== oldStatus) {
            changes.push(`Trạng thái: ${oldStatus} → ${newStatus}`);
        }

        return changes;
    }

    function openDeleteModal() {
        const item = pendingDeleteItem;
        if (!item || item.vai_tro === 'super_admin') return;

        const code = accountCode(item.id);
        const role = getRole(item.vai_tro);
        const status = item.trang_thai || 'Hoạt động';

        byId('modal_del_ma_tk').textContent = code;
        byId('modal_del_username').textContent = item.username || '-';
        byId('modal_del_owner').textContent = formatOwner(item);

        const roleEl = byId('modal_del_vai_tro');
        roleEl.textContent = role.text;
        roleEl.className = 'badge ' + role.cls;

        const stEl = byId('modal_del_trang_thai');
        stEl.textContent = status;
        stEl.className = 'badge ' + statusBadgeClass(status);

        const btn = byId('btnConfirmFinalDelete');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-trash me-1"></i> Đồng ý thu hồi';
        }

        openModal('confirmSoftDeleteModal', `Xác nhận thu hồi tài khoản "${item.username}" (${code})?`, () => {
            deleteConfirmed = true;
            byId('accountActionForm')?.submit();
        });
    }

    function openSaveModal() {
        const item = pendingEditItem;
        const code = item ? accountCode(item.id) : (byId('card_id_display')?.value || '-');
        const username = byId('card_username')?.value.trim() || item?.username || '-';
        const status = byId('card_trang_thai')?.value || 'Hoạt động';

        byId('modal_save_ma_tk').textContent = code;
        byId('modal_save_username').textContent = username;

        const stEl = byId('modal_save_trang_thai');
        stEl.textContent = status;
        stEl.className = 'badge ' + statusBadgeClass(status);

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

        openModal('confirmSaveEditModal', `Xác nhận lưu thay đổi cho tài khoản "${username}" (${code})?`, () => {
            saveConfirmed = true;
            byId('accountActionForm')?.submit();
        });
    }

    // ============== AJAX LỌC & PHÂN TRANG ==============
    function buildFilterParams(page) {
        const params = new URLSearchParams();
        const keyword   = byId('filter_keyword')?.value.trim() || '';
        const vaiTro    = byId('filter_vai_tro')?.value.trim() || '';
        const trangThai = byId('filter_trang_thai')?.value.trim() || '';
        const limit     = parseInt(byId('filter_limit')?.value || '10', 10);

        if (keyword) params.set('keyword', keyword);
        if (vaiTro) params.set('vai_tro', vaiTro);
        if (trangThai) params.set('trang_thai', trangThai);
        if (limit !== 10) params.set('limit', String(limit));
        if (page > 1) params.set('page', String(page));

        return params;
    }

    function renderTableRows(accounts) {
        const tbody = byId('accountTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(accounts) || accounts.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Không có dữ liệu tài khoản phù hợp.</td></tr>';
            return;
        }

        tbody.innerHTML = accounts.map((acc) => {
            const id = parseInt(acc.id, 10);
            itemsMap[id] = acc;

            const role = getRole(acc.vai_tro);
            const status = acc.trang_thai || 'Hoạt động';
            const ownerHtml = acc.ho_ten
                ? `<span class="text-secondary small">${esc(acc.ma_nv || empCode(acc.user_id))}</span> - ${esc(acc.ho_ten)}`
                : '<span class="text-muted fst-italic">Chưa gán nhân viên</span>';

            const deleteBtn = acc.vai_tro !== 'super_admin'
                ? `<button type="button" class="btn btn-sm btn-danger" title="Xóa mềm" data-action="delete" data-id="${id}"><i class="bi bi-trash"></i></button>`
                : '';

            return `
                <tr>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${accountCode(id)}</td>
                    <td class="fw-semibold">${esc(acc.username)}</td>
                    <td>${ownerHtml}</td>
                    <td class="text-center text-nowrap"><span class="badge ${role.cls}">${esc(role.text)}</span></td>
                    <td class="text-center text-nowrap"><span class="badge ${statusBadgeClass(status)}">${esc(status)}</span></td>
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
        const infoEl = byId('accountPaginationInfo');
        const navEl = byId('accountPaginationNav');
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> tài khoản (Trang ${Number(p.page)}/${Number(p.total_page)})`;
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

    async function fetchAccounts(page = 1) {
        if (fetchController) fetchController.abort();
        fetchController = new AbortController();

        const params = buildFilterParams(page);
        const qs = params.toString();
        const spinner = byId('filterSpinner');
        const tbody = byId('accountTableBody');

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
                showAjaxError(payload.message || 'Không thể tải danh sách tài khoản.');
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
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu tài khoản.');
        } finally {
            spinner?.classList.add('d-none');
            if (tbody) tbody.style.opacity = '';
        }
    }

    // ============== GẮN SỰ KIỆN ==============
    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;

        const pageLink = e.target.closest('#accountPaginationNav a[data-page]');
        if (pageLink) {
            e.preventDefault();
            const li = pageLink.closest('.page-item');
            if (li?.classList.contains('disabled') || li?.classList.contains('active')) return;
            const target = parseInt(pageLink.dataset.page || '1', 10);
            fetchAccounts(Number.isFinite(target) && target > 0 ? target : 1);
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
        byId('btnTogglePass')?.addEventListener('click', togglePassword);

        // Bộ lọc AJAX
        const filterForm    = byId('accountFilterForm');
        const filterKeyword = byId('filter_keyword');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchAccounts(1);
        });
        filterForm?.querySelectorAll('.filter-auto').forEach((el) => {
            el.addEventListener('change', () => fetchAccounts(1));
        });
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchAccounts(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (byId('filter_vai_tro')) byId('filter_vai_tro').value = '';
            if (byId('filter_trang_thai')) byId('filter_trang_thai').value = '';
            if (byId('filter_limit')) byId('filter_limit').value = '10';
            fetchAccounts(1);
        });

        // Validate & submit form
        byId('card_user_id')?.addEventListener('change', () => {
            showError('user_id');
            syncStatusLock();
        });
        byId('card_trang_thai')?.addEventListener('change', () => showError('trang_thai'));

        const inputUser = byId('card_username');
        inputUser?.addEventListener('input', () => showError('username'));
        inputUser?.addEventListener('change', () => {
            if (currentMode === 'add' || currentMode === 'edit') {
                showError('username', validateField('username'));
            }
        });

        const inputPass = byId('card_password');
        inputPass?.addEventListener('input', () => showError('password'));
        inputPass?.addEventListener('change', () => {
            if (currentMode === 'add' || currentMode === 'edit') {
                showError('password', validateField('password'));
            }
        });

        const form = byId('accountActionForm');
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
                user_id: old.user_id ?? '',
                username: old.username ?? '',
                trang_thai: old.trang_thai ?? 'Hoạt động',
                ma_nv: '',
                ho_ten: '',
                vai_tro: '',
            };
            openItemCard('edit', fallbackItem, cfg.formOld);
            applyErrors(cfg.formErrors);
        }
    });
})();