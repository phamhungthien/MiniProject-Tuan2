(() => {
    const cfg = window.ACCOUNTS_TRASH_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    const ROLE_META = {
        super_admin: { text: 'Super Admin',   cls: 'bg-danger' },
        qtv:         { text: 'Quản trị viên', cls: 'bg-primary' },
        nv:          { text: 'Nhân viên',     cls: 'bg-info text-dark' },
    };

    const CARD_THEMES = {
        view:         { border: 'border-info',    header: 'bg-info text-white',    title: '<i class="bi bi-eye me-1"></i> Chi tiết tài khoản đã thu hồi' },
        restore:      { border: 'border-success', header: 'bg-success text-white', title: '<i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục tài khoản' },
        force_delete: { border: 'border-danger',  header: 'bg-danger text-white',  title: '<i class="bi bi-trash-fill me-1"></i> Xác nhận xóa hẳn tài khoản' },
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

    const getRole = (role) => ROLE_META[role] || { text: '-', cls: 'bg-secondary' };
    const statusBadgeClass = (status) => (status === 'Hoạt động' ? 'bg-success' : 'bg-secondary');
    const accountCode = (id) => 'TK' + String(id).padStart(3, '0');
    const empCode = (userId) => 'NV' + String(userId).padStart(3, '0');

    // Hoạt động với cả dữ liệu có sẵn owner_exists/owner_trash lẫn dữ liệu raw từ DB (owner_id, user_deleted)
    function getOwnerInfo(item) {
        const ownerExists = item.owner_exists !== undefined
            ? parseInt(item.owner_exists, 10) === 1
            : Boolean(item.owner_id);
        const ownerTrash = item.owner_trash !== undefined
            ? parseInt(item.owner_trash, 10) === 1
            : (ownerExists && parseInt(item.user_deleted ?? 0, 10) === 1);
        const canRestore = ownerExists && !ownerTrash;

        const ownerLabel = (ownerExists && item.ho_ten)
            ? `${item.ma_nv || empCode(item.user_id)} - ${item.ho_ten}`
            : `Không rõ (ID: ${item.user_id ?? ''})`;

        if (!ownerExists) {
            return {
                ownerExists, ownerTrash, canRestore, ownerLabel,
                badgeClass: 'bg-danger',
                badgeText: 'Không tồn tại',
                restoreTitle: 'Không thể khôi phục vì nhân viên sở hữu không còn tồn tại',
            };
        }
        if (ownerTrash) {
            return {
                ownerExists, ownerTrash, canRestore, ownerLabel,
                badgeClass: 'bg-warning text-dark',
                badgeText: 'Đã thu hồi',
                restoreTitle: 'Vui lòng khôi phục nhân viên trước khi khôi phục tài khoản này',
            };
        }
        return {
            ownerExists, ownerTrash, canRestore, ownerLabel,
            badgeClass: 'bg-success',
            badgeText: 'Đang hoạt động',
            restoreTitle: 'Khôi phục',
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

    // ============== MỞ / ĐÓNG CARD ==============
    function openTrashCard(mode, item) {
        const card = byId('trashActionCard');
        const header = byId('cardHeader');
        const title = byId('cardTitle');
        const theme = CARD_THEMES[mode];
        if (!card || !header || !title || !theme || !item) return;

        const info = getOwnerInfo(item);
        const role = getRole(item.vai_tro);

        showForceError('');
        pendingItem = item;
        restoreConfirmed = false;
        forceConfirmed = false;

        const confirmCb = byId('card_confirm_force');
        if (confirmCb) confirmCb.checked = false;

        byId('restoreInfoBox')?.classList.add('d-none');
        byId('restoreBlockedBox')?.classList.add('d-none');
        byId('btnGoEmployeeTrash')?.classList.add('d-none');
        byId('forceWarningBox')?.classList.add('d-none');
        byId('confirmForceWrap')?.classList.add('d-none');
        byId('btnRestoreCard')?.classList.add('d-none');
        byId('btnForceDeleteCard')?.classList.add('d-none');

        byId('card_action_type').value = mode;
        byId('card_id').value = String(item.id);
        byId('card_id_display').value = accountCode(item.id);
        byId('card_username').value = item.username || '';
        byId('card_owner').value = info.ownerLabel;
        byId('card_vai_tro').value = role.text;
        byId('card_trang_thai').value = item.trang_thai || 'Hoạt động';
        byId('card_owner_status').value = info.badgeText;

        title.innerHTML = theme.title;
        card.className = `card ${theme.border} mb-4 shadow`;
        header.className = `card-header ${theme.header} d-flex align-items-center`;

        if (mode === 'restore') {
            if (info.canRestore) {
                byId('restoreInfoBox')?.classList.remove('d-none');
                byId('btnRestoreCard')?.classList.remove('d-none');
            } else {
                const blockedTxt = byId('restoreBlockedText');
                if (!info.ownerExists) {
                    if (blockedTxt) {
                        blockedTxt.textContent = 'Không thể khôi phục tài khoản này vì nhân viên sở hữu không còn tồn tại trong hệ thống.';
                    }
                } else {
                    if (blockedTxt) {
                        blockedTxt.textContent = `Không thể khôi phục tài khoản này vì nhân viên sở hữu (${info.ownerLabel}) đang ở trạng thái đã thu hồi. Vui lòng khôi phục nhân viên trước (có thể tích chọn khôi phục kèm tài khoản ngay tại trang đó).`;
                    }
                    byId('btnGoEmployeeTrash')?.classList.remove('d-none');
                }
                byId('restoreBlockedBox')?.classList.remove('d-none');
            }
        } else if (mode === 'force_delete') {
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

        const info = getOwnerInfo(item);
        if (!info.canRestore) return;

        const code = accountCode(item.id);
        const role = getRole(item.vai_tro);
        const status = item.trang_thai || 'Hoạt động';

        byId('modal_restore_ma_tk').textContent = code;
        byId('modal_restore_username').textContent = item.username || '-';
        byId('modal_restore_owner').textContent = info.ownerLabel;

        const roleEl = byId('modal_restore_vai_tro');
        roleEl.textContent = role.text;
        roleEl.className = 'badge ' + role.cls;

        const stEl = byId('modal_restore_trang_thai');
        stEl.textContent = status;
        stEl.className = 'badge ' + statusBadgeClass(status);

        const btn = byId('btnConfirmFinalRestore');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-counterclockwise me-1"></i> Đồng ý khôi phục';
        }

        openModal('confirmRestoreModal', `Xác nhận khôi phục tài khoản "${item.username}" (${code})?`, () => {
            restoreConfirmed = true;
            byId('trashActionForm')?.submit();
        });
    }

    function openForceDeleteModal() {
        const item = pendingItem;
        if (!item) return;

        const info = getOwnerInfo(item);
        const code = accountCode(item.id);

        byId('modal_force_ma_tk').textContent = code;
        byId('modal_force_username').textContent = item.username || '-';
        byId('modal_force_owner').textContent = info.ownerLabel;

        const btn = byId('btnConfirmFinalForce');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-trash-fill me-1"></i> Đồng ý xóa hẳn';
        }

        openModal('confirmForceDeleteModal', `Xác nhận xóa vĩnh viễn tài khoản "${item.username}" (${code})? Thao tác KHÔNG thể hoàn tác!`, () => {
            forceConfirmed = true;
            byId('trashActionForm')?.submit();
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

    function syncReturnInputs(page) {
        byId('return_keyword').value    = byId('filter_keyword')?.value.trim() || '';
        byId('return_vai_tro').value    = byId('filter_vai_tro')?.value.trim() || '';
        byId('return_trang_thai').value = byId('filter_trang_thai')?.value.trim() || '';
        byId('return_limit').value      = byId('filter_limit')?.value || '10';
        byId('return_page').value       = String(page || 1);
    }

    function renderTableRows(accounts) {
        const tbody = byId('trashTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(accounts) || accounts.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Không có tài khoản nào đã thu hồi.</td></tr>';
            return;
        }

        tbody.innerHTML = accounts.map((acc) => {
            const id = parseInt(acc.id, 10);
            itemsMap[id] = acc;

            const info = getOwnerInfo(acc);
            const role = getRole(acc.vai_tro);
            const status = acc.trang_thai || 'Hoạt động';

            const ownerHtml = (info.ownerExists && acc.ho_ten)
                ? `<span class="text-secondary small">${esc(acc.ma_nv || empCode(acc.user_id))}</span> - ${esc(acc.ho_ten)}`
                : `<span class="text-muted fst-italic">Không rõ (ID: ${parseInt(acc.user_id ?? 0, 10)})</span>`;

            return `
                <tr>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${accountCode(id)}</td>
                    <td class="fw-semibold">${esc(acc.username)}</td>
                    <td>${ownerHtml}</td>
                    <td class="text-center text-nowrap"><span class="badge ${role.cls}">${esc(role.text)}</span></td>
                    <td class="text-center text-nowrap"><span class="badge ${statusBadgeClass(status)}">${esc(status)}</span></td>
                    <td class="text-center text-nowrap"><span class="badge ${info.badgeClass}">${esc(info.badgeText)}</span></td>
                    <td class="text-center text-nowrap">
                        <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết" data-action="view" data-id="${id}"><i class="bi bi-eye"></i></button>
                            <button type="button" class="btn btn-sm ${info.canRestore ? 'btn-success' : 'btn-outline-success'}" title="${esc(info.restoreTitle)}" data-action="restore" data-id="${id}">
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
        const navEl = byId('trashPaginationNav');
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> tài khoản đã thu hồi (Trang ${Number(p.page)}/${Number(p.total_page)})`;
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

    async function fetchTrashAccounts(page = 1) {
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
                showAjaxError(payload.message || 'Không thể tải danh sách tài khoản đã thu hồi.');
                return;
            }

            renderTableRows(payload.data || []);

            const baseParams = new URLSearchParams(params);
            baseParams.delete('page');
            renderPagination(payload.pagination, baseParams);
            syncReturnInputs(payload.pagination.page);

            const finalParams = new URLSearchParams(baseParams);
            if (payload.pagination.page > 1) finalParams.set('page', String(payload.pagination.page));
            const finalQs = finalParams.toString();
            window.history.replaceState(null, '', cfg.pageUrl + (finalQs ? '?' + finalQs : ''));

            byId('btnResetFilter')?.classList.toggle('d-none', finalQs === '');
        } catch (err) {
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu tài khoản đã thu hồi.');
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
            fetchTrashAccounts(Number.isFinite(target) && target > 0 ? target : 1);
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

        // Bộ lọc AJAX
        const filterForm    = byId('trashFilterForm');
        const filterKeyword = byId('filter_keyword');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchTrashAccounts(1);
        });
        filterForm?.querySelectorAll('.filter-auto').forEach((el) => {
            el.addEventListener('change', () => fetchTrashAccounts(1));
        });
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchTrashAccounts(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (byId('filter_vai_tro')) byId('filter_vai_tro').value = '';
            if (byId('filter_trang_thai')) byId('filter_trang_thai').value = '';
            if (byId('filter_limit')) byId('filter_limit').value = '10';
            fetchTrashAccounts(1);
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
                    if (!pendingItem || !getOwnerInfo(pendingItem).canRestore) {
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