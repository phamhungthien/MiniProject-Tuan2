(() => {
    const cfg = window.EMPLOYEES_TRASH_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    const ROLE_META = {
        super_admin: { text: 'Super Admin',   cls: 'bg-danger' },
        qtv:         { text: 'Quản trị viên', cls: 'bg-primary' },
        nv:          { text: 'Nhân viên',     cls: 'bg-info text-dark' },
    };

    const CARD_THEMES = {
        view:         { border: 'border-info',    header: 'bg-info text-white',    title: '<i class="bi bi-eye me-1"></i> Chi tiết nhân viên đã thu hồi' },
        restore:      { border: 'border-success', header: 'bg-success text-white', title: '<i class="bi bi-arrow-counterclockwise me-1"></i> Xác nhận khôi phục nhân viên' },
        force_delete: { border: 'border-danger',  header: 'bg-danger text-white',  title: '<i class="bi bi-trash-fill me-1"></i> Xác nhận xóa hẳn nhân viên' },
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

    const getRole = (role) => ROLE_META[role] || ROLE_META.nv;
    const empCode = (id) => 'NV' + String(id).padStart(3, '0');

    function getAccountMeta(item) {
        const totalAccounts  = parseInt(item.so_tai_khoan_tong ?? 0, 10);
        const activeAccounts = parseInt(item.so_tai_khoan_active ?? 0, 10);
        const trashAccounts  = parseInt(item.so_tai_khoan_trash ?? 0, 10);
        const isSuperAdmin   = (item.vai_tro || '') === 'super_admin';
        const canDelete      = !isSuperAdmin && activeAccounts === 0;

        let badgeClass = 'bg-secondary';
        let badgeText  = '0 tài khoản';
        let label      = '0 tài khoản';

        if (totalAccounts > 0) {
            if (activeAccounts > 0) {
                badgeClass = 'bg-danger';
                badgeText  = `${activeAccounts} hoạt động / ${totalAccounts} tổng`;
                label      = `${activeAccounts} đang hoạt động / ${totalAccounts} tổng`;
            } else {
                badgeClass = 'bg-warning text-dark';
                badgeText  = `${trashAccounts} tài khoản đã thu hồi`;
                label      = `${trashAccounts} tài khoản đã thu hồi`;
            }
        }

        let deleteTitle = 'Xóa hẳn';
        if (isSuperAdmin) {
            deleteTitle = 'Hồ sơ Super Admin không thể xóa hẳn';
        } else if (activeAccounts > 0) {
            deleteTitle = `Không thể xóa hẳn vì còn ${activeAccounts} tài khoản đang hoạt động`;
        }

        return { totalAccounts, activeAccounts, trashAccounts, isSuperAdmin, canDelete, badgeClass, badgeText, label, deleteTitle };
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

        const meta = getAccountMeta(item);
        const role = getRole(item.vai_tro);

        showForceError('');
        pendingItem = item;
        restoreConfirmed = false;
        forceConfirmed = false;

        const confirmCb = byId('card_confirm_force');
        const restoreAccCb = byId('card_restore_accounts');
        if (confirmCb) confirmCb.checked = false;
        if (restoreAccCb) restoreAccCb.checked = (meta.trashAccounts > 0);

        byId('restoreInfoBox')?.classList.add('d-none');
        byId('restoreAccountsWrap')?.classList.add('d-none');
        byId('forceWarningBox')?.classList.add('d-none');
        const forceAccNote = byId('forceAccountNote');
        if (forceAccNote) { forceAccNote.textContent = ''; forceAccNote.classList.add('d-none'); }
        const forceBlocked = byId('forceBlockedBox');
        if (forceBlocked) { forceBlocked.textContent = ''; forceBlocked.classList.add('d-none'); }
        byId('confirmForceWrap')?.classList.add('d-none');
        byId('btnRestoreCard')?.classList.add('d-none');
        byId('btnForceDeleteCard')?.classList.add('d-none');

        byId('card_action_type').value    = mode;
        byId('card_id').value             = String(item.id);
        byId('card_id_display').value     = item.ma_nv || empCode(item.id);
        byId('card_ho_ten').value         = item.ho_ten || '';
        byId('card_email').value          = item.email || 'Chưa cập nhật';
        byId('card_so_dien_thoai').value  = item.so_dien_thoai || '-';
        byId('card_vai_tro').value        = role.text;
        byId('card_account_info').value   = meta.label;

        title.innerHTML  = theme.title;
        card.className   = `card ${theme.border} mb-4 shadow`;
        header.className = `card-header ${theme.header} d-flex align-items-center`;

        if (mode === 'restore') {
            byId('restoreInfoBox')?.classList.remove('d-none');
            if (meta.trashAccounts > 0) {
                const lbl = byId('lbl_restore_accounts');
                if (lbl) {
                    lbl.textContent = `Khôi phục đồng thời ${meta.trashAccounts} tài khoản đăng nhập liên kết đang bị thu hồi.`;
                }
                byId('restoreAccountsWrap')?.classList.remove('d-none');
            }
            byId('btnRestoreCard')?.classList.remove('d-none');
        } else if (mode === 'force_delete') {
            if (meta.canDelete) {
                byId('forceWarningBox')?.classList.remove('d-none');
                if (meta.trashAccounts > 0 && forceAccNote) {
                    forceAccNote.textContent = `Lưu ý: ${meta.trashAccounts} tài khoản đăng nhập đã thu hồi liên kết với nhân viên này cũng sẽ bị xóa hẳn cùng lúc.`;
                    forceAccNote.classList.remove('d-none');
                }
                byId('confirmForceWrap')?.classList.remove('d-none');
                byId('btnForceDeleteCard')?.classList.remove('d-none');
            } else if (forceBlocked) {
                forceBlocked.textContent = meta.isSuperAdmin
                    ? 'Hồ sơ Super Admin không thể xóa hẳn khỏi hệ thống.'
                    : `Không thể xóa hẳn nhân viên này vì vẫn còn ${meta.activeAccounts} tài khoản liên kết đang hoạt động. Hãy thu hồi tài khoản đó trước khi xóa hẳn.`;
                forceBlocked.classList.remove('d-none');
            }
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

        const meta = getAccountMeta(item);
        const role = getRole(item.vai_tro);
        const code = item.ma_nv || empCode(item.id);
        const willRestoreAcc = meta.trashAccounts > 0 && Boolean(byId('card_restore_accounts')?.checked);

        byId('modal_restore_ma_nv').textContent = code;
        byId('modal_restore_ho_ten').textContent = item.ho_ten || '-';
        byId('modal_restore_email').textContent = item.email || 'Chưa cập nhật';
        byId('modal_restore_so_dien_thoai').textContent = item.so_dien_thoai || '-';

        const roleEl = byId('modal_restore_vai_tro');
        roleEl.textContent = role.text;
        roleEl.className = 'badge ' + role.cls;

        const accNote = byId('modal_restore_accounts_note');
        if (accNote) {
            if (willRestoreAcc) {
                accNote.textContent = `Sẽ khôi phục kèm ${meta.trashAccounts} tài khoản đăng nhập liên kết đang bị thu hồi.`;
                accNote.classList.remove('d-none');
            } else {
                accNote.textContent = '';
                accNote.classList.add('d-none');
            }
        }

        const btn = byId('btnConfirmFinalRestore');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-counterclockwise me-1"></i> Đồng ý khôi phục';
        }

        openModal('confirmRestoreModal', `Xác nhận khôi phục hồ sơ nhân viên "${item.ho_ten}" (${code})?`, () => {
            restoreConfirmed = true;
            byId('trashActionForm')?.submit();
        });
    }

    function openForceDeleteModal() {
        const item = pendingItem;
        if (!item) return;

        const meta = getAccountMeta(item);
        if (!meta.canDelete) return;

        const role = getRole(item.vai_tro);
        const code = item.ma_nv || empCode(item.id);

        byId('modal_force_ma_nv').textContent = code;
        byId('modal_force_ho_ten').textContent = item.ho_ten || '-';
        byId('modal_force_email').textContent = item.email || 'Chưa cập nhật';
        byId('modal_force_so_dien_thoai').textContent = item.so_dien_thoai || '-';

        const roleEl = byId('modal_force_vai_tro');
        roleEl.textContent = role.text;
        roleEl.className = 'badge ' + role.cls;

        const accNote = byId('modal_force_accounts_note');
        if (accNote) {
            if (meta.trashAccounts > 0) {
                accNote.textContent = `${meta.trashAccounts} tài khoản đăng nhập đã thu hồi liên kết cũng sẽ bị xóa vĩnh viễn cùng lúc.`;
                accNote.classList.remove('d-none');
            } else {
                accNote.textContent = '';
                accNote.classList.add('d-none');
            }
        }

        const btn = byId('btnConfirmFinalForce');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-trash-fill me-1"></i> Đồng ý xóa hẳn';
        }

        openModal('confirmForceDeleteModal', `Xác nhận xóa vĩnh viễn nhân viên "${item.ho_ten}" (${code})? Thao tác KHÔNG thể hoàn tác!`, () => {
            forceConfirmed = true;
            byId('trashActionForm')?.submit();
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

    function syncReturnInputs(page) {
        byId('return_keyword').value = byId('filter_keyword')?.value.trim() || '';
        byId('return_vai_tro').value = byId('filter_vai_tro')?.value.trim() || '';
        byId('return_limit').value   = byId('filter_limit')?.value || '10';
        byId('return_page').value    = String(page || 1);
    }

    function renderTableRows(users) {
        const tbody = byId('trashTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(users) || users.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Không có hồ sơ nhân viên nào đã thu hồi.</td></tr>';
            return;
        }

        tbody.innerHTML = users.map((nv) => {
            const id = parseInt(nv.id, 10);
            itemsMap[id] = nv;

            const role = getRole(nv.vai_tro);
            const meta = getAccountMeta(nv);
            const emailHtml = nv.email
                ? esc(nv.email)
                : '<span class="text-muted fst-italic">Chưa cập nhật</span>';
            const phoneHtml = nv.so_dien_thoai
                ? esc(nv.so_dien_thoai)
                : '<span class="text-muted fst-italic">-</span>';

            return `
                <tr>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${esc(nv.ma_nv || empCode(id))}</td>
                    <td class="fw-semibold">${esc(nv.ho_ten)}</td>
                    <td>${emailHtml}</td>
                    <td class="text-center text-nowrap">${phoneHtml}</td>
                    <td class="text-center text-nowrap"><span class="badge ${role.cls}">${esc(role.text)}</span></td>
                    <td class="text-center"><span class="badge ${meta.badgeClass}">${esc(meta.badgeText)}</span></td>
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
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> nhân viên đã thu hồi (Trang ${Number(p.page)}/${Number(p.total_page)})`;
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

    async function fetchTrashEmployees(page = 1) {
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
                showAjaxError(payload.message || 'Không thể tải danh sách nhân viên đã thu hồi.');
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
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu nhân viên đã thu hồi.');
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
            fetchTrashEmployees(Number.isFinite(target) && target > 0 ? target : 1);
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
            fetchTrashEmployees(1);
        });
        filterForm?.querySelectorAll('.filter-auto').forEach((el) => {
            el.addEventListener('change', () => fetchTrashEmployees(1));
        });
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchTrashEmployees(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (byId('filter_vai_tro')) byId('filter_vai_tro').value = '';
            if (byId('filter_limit')) byId('filter_limit').value = '10';
            fetchTrashEmployees(1);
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
                    if (!pendingItem || !getAccountMeta(pendingItem).canDelete) {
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