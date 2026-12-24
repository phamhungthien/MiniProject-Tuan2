(() => {
    const cfg = window.BOOKS_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    // Ánh xạ tên field -> id thẻ input cần viền đỏ
    const FIELD_INPUTS = {
        ten_sach: 'card_ten_sach',
        tac_gia:  'card_tac_gia',
        nxb_id:   'card_nxb',
        so_luong: 'card_so_luong',
        anh_bia:  'card_anh_bia',
    };

    // Giao diện card theo từng chế độ
    const CARD_THEMES = {
        add:    { border: 'border-success', header: 'bg-success text-white', title: '<i class="bi bi-plus-circle me-1"></i> Thêm sách mới' },
        view:   { border: 'border-info',    header: 'bg-info text-white',    title: '<i class="bi bi-eye me-1"></i> Chi tiết thông số sách' },
        edit:   { border: 'border-warning', header: 'bg-warning text-dark',  title: '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa thông tin sách' },
        delete: { border: 'border-danger',  header: 'bg-danger text-white',  title: '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm sách' },
    };

    // Trạng thái chạy hiện tại
    let itemsMap          = cfg.items || {};
    let canManage         = Boolean(cfg.canManage);
    let currentMode       = '';
    let currentCoverUrl   = '';
    let previewObjectUrl  = null;
    let fetchController   = null;
    let keywordTimer      = null;
    let pendingDeleteBook = null;
    let pendingEditBook   = null;
    let deleteConfirmed   = false;
    let saveConfirmed     = false;

    // ============== TIỆN ÍCH DÙNG CHUNG ==============
    const esc = (str) => String(str ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));

    const badgeClass = (status) => {
        if (status === 'Tạm hết') return 'bg-warning text-dark';
        if (status === 'Sách hỏng') return 'bg-danger';
        return 'bg-success';
    };

    const getOldValue = (oldData, key, fallback) =>
        (oldData && Object.prototype.hasOwnProperty.call(oldData, key))
            ? String(oldData[key] ?? '')
            : fallback;

    function revokePreviewUrl() {
        if (previewObjectUrl) {
            URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = null;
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

    function setTableDimmed(isDimmed) {
        const tableCard = byId('bookTableCard');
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

    // ============== HIỂN THỊ LỖI & VALIDATE FORM ==============
    // Truyền msg rỗng để xóa lỗi, truyền chuỗi để hiện lỗi
    function showError(key, msg = '') {
        const isCats = (key === 'the_loai_ids');
        const target = isCats ? byId('categoryBoxWrap') : byId(FIELD_INPUTS[key]);
        const errEl  = byId('err_' + key);
        const hasErr = Boolean(msg);

        target?.classList.toggle(isCats ? 'border-danger' : 'is-invalid', hasErr);
        if (errEl) {
            errEl.textContent = msg;
            errEl.classList.toggle('d-none', !hasErr);
            errEl.classList.toggle('d-block', hasErr);
        }
    }

    function clearAllErrors() {
        Object.keys(FIELD_INPUTS).forEach((k) => showError(k, ''));
        showError('the_loai_ids', '');
    }

    function applyErrors(errors) {
        if (!errors || typeof errors !== 'object') return;
        clearAllErrors();
        Object.keys(errors).forEach((k) => showError(k, errors[k]));

        const order = ['ten_sach', 'tac_gia', 'nxb_id', 'so_luong', 'anh_bia', 'the_loai_ids'];
        const firstKey = order.find((k) => errors[k]);
        if (!firstKey) return;

        const target = firstKey === 'the_loai_ids'
            ? byId('categoryBoxWrap')
            : byId(FIELD_INPUTS[firstKey]);

        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            const focusEl = firstKey === 'the_loai_ids'
                ? target.querySelector('.the-loai-checkbox')
                : target;
            focusEl?.focus({ preventScroll: true });
        }
    }

    function validateField(key) {
        if (key === 'ten_sach') {
            return (byId('card_ten_sach')?.value.trim() || '') ? '' : 'Tên sách không được để trống.';
        }
        if (key === 'tac_gia') {
            return (byId('card_tac_gia')?.value.trim() || '') ? '' : 'Tác giả không được để trống.';
        }
        if (key === 'nxb_id') {
            const el = byId('card_nxb');
            const val = el?.value.trim() || '';
            if (!val || !/^[1-9]\d*$/.test(val)) return 'Vui lòng chọn nhà xuất bản.';
            const opt = el.options[el.selectedIndex];
            return opt?.dataset.deleted === '1'
                ? 'Nhà xuất bản này đã bị xóa mềm, vui lòng chọn nhà xuất bản khác.'
                : '';
        }
        if (key === 'so_luong') {
            const el = byId('card_so_luong');
            if (el?.validity?.badInput) return 'Số lượng sách phải là số nguyên lớn hơn hoặc bằng 0.';
            const val = el?.value.trim() || '';
            if (val === '') return 'Vui lòng nhập số lượng sách.';
            return /^\d+$/.test(val) ? '' : 'Số lượng sách phải là số nguyên lớn hơn hoặc bằng 0.';
        }
        if (key === 'anh_bia') {
            const file = byId('card_anh_bia')?.files?.[0];
            if (!file) return '';
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            const okExt = ['jpg', 'jpeg', 'png', 'webp'].includes(ext);
            const okMime = !file.type || ['image/jpeg', 'image/png', 'image/webp'].includes(file.type);
            if (!okExt || !okMime) return 'Chỉ chấp nhận định dạng ảnh JPG, JPEG, PNG hoặc WEBP.';
            return file.size > 2 * 1024 * 1024 ? 'Ảnh bìa không được vượt quá 2MB.' : '';
        }
        if (key === 'the_loai_ids') {
            return document.querySelectorAll('.the-loai-checkbox:checked').length > 0
                ? ''
                : 'Vui lòng chọn ít nhất 1 thể loại sách.';
        }
        return '';
    }

    function validateAllFields() {
        const errors = {};
        ['ten_sach', 'tac_gia', 'nxb_id', 'so_luong', 'anh_bia', 'the_loai_ids'].forEach((k) => {
            const msg = validateField(k);
            if (msg) errors[k] = msg;
        });
        return errors;
    }

    // ============== ĐỒNG BỘ DỮ LIỆU TRÊN CARD ==============
    function ensurePublisherOption(selectEl, nxbId, nxbName, isDeleted) {
        if (!selectEl) return;
        selectEl.querySelectorAll('option.temp-nxb-opt').forEach((opt) => opt.remove());

        const idStr = String(nxbId ?? '').trim();
        if (!idStr) return;

        const exists = Array.from(selectEl.options).some((opt) => opt.value === idStr);
        if (!exists) {
            const opt = document.createElement('option');
            opt.value = idStr;
            opt.className = 'temp-nxb-opt';
            opt.dataset.deleted = isDeleted ? '1' : '0';
            opt.textContent = (nxbName || `NXB #${idStr}`) + (isDeleted ? ' (Đã xóa)' : ' (Không còn trong danh sách)');
            selectEl.appendChild(opt);
        }
    }

    function syncBookStatus() {
        const isDamaged = byId('card_is_damaged')?.checked || false;
        const rawQty = byId('card_so_luong')?.value.trim() || '';
        const statusEl = byId('card_trang_thai');
        if (!statusEl) return;

        if (isDamaged) statusEl.value = 'Sách hỏng';
        else if (!/^\d+$/.test(rawQty) || parseInt(rawQty, 10) <= 0) statusEl.value = 'Tạm hết';
        else statusEl.value = 'Sẵn sàng';
    }

    function resetCategories() {
        document.querySelectorAll('.the-loai-checkbox').forEach((cb) => (cb.checked = false));
        const note = byId('deletedCategoriesNote');
        if (note) {
            note.textContent = '';
            note.classList.add('d-none');
        }
    }

    function fillCardFields(mode, sach, oldData) {
        const selectNxb = byId('card_nxb');
        const isDamaged = byId('card_is_damaged');
        const removeCb  = byId('card_remove_cover');
        const removeWrap = byId('removeCoverWrap');
        const note = byId('deletedCategoriesNote');

        if (mode === 'add') {
            ensurePublisherOption(selectNxb, '', '', false);
            byId('card_id').value         = '';
            byId('card_id_display').value = cfg.nextCode || '';
            byId('card_ten_sach').value   = getOldValue(oldData, 'ten_sach', '');
            byId('card_tac_gia').value    = getOldValue(oldData, 'tac_gia', '');
            selectNxb.value               = getOldValue(oldData, 'nxb_id', '');
            byId('card_so_luong').value   = getOldValue(oldData, 'so_luong', '1');
            isDamaged.checked             = getOldValue(oldData, 'is_damaged', '0') === '1';
            setCoverPreview('');

            const oldCats = Array.isArray(oldData?.the_loai_ids) ? oldData.the_loai_ids.map(String) : [];
            document.querySelectorAll('.the-loai-checkbox').forEach((cb) => {
                cb.checked = oldCats.includes(String(cb.value));
            });
            syncBookStatus();
            return;
        }

        ensurePublisherOption(selectNxb, sach.nxb_id, sach.ten_nxb, parseInt(sach.nxb_deleted ?? 0, 10) === 1);
        currentCoverUrl = String(sach.anh_bia_url || '');
        const removeChecked = getOldValue(oldData, 'remove_cover', '0') === '1';

        byId('card_id').value         = sach.id;
        byId('card_id_display').value = sach.ma_sach || ('Sach' + String(sach.id).padStart(3, '0'));
        byId('card_ten_sach').value   = getOldValue(oldData, 'ten_sach', sach.ten_sach || '');
        byId('card_tac_gia').value    = getOldValue(oldData, 'tac_gia', sach.tac_gia || '');
        selectNxb.value               = getOldValue(oldData, 'nxb_id', String(sach.nxb_id || ''));
        byId('card_so_luong').value   = getOldValue(oldData, 'so_luong', String(parseInt(sach.so_luong ?? 0, 10)));
        isDamaged.checked             = oldData && Object.prototype.hasOwnProperty.call(oldData, 'is_damaged')
            ? String(oldData.is_damaged) === '1'
            : String(sach.trang_thai || '').trim() === 'Sách hỏng';

        setCoverPreview(removeChecked ? '' : currentCoverUrl);

        const selectedIds = Array.isArray(oldData?.the_loai_ids)
            ? oldData.the_loai_ids.map(String)
            : (sach.the_loai_ids || []).map(String);
        document.querySelectorAll('.the-loai-checkbox').forEach((cb) => {
            cb.checked = selectedIds.includes(String(cb.value));
        });

        const deletedCats = (sach.the_loai_list || [])
            .filter((c) => parseInt(c.deleted_at, 10) === 1)
            .map((c) => c.ten_the_loai);
        if (deletedCats.length > 0 && note) {
            note.textContent = `Lưu ý: Sách đang gắn thể loại đã xóa mềm (${deletedCats.join(', ')}). Nếu bấm Lưu thay đổi, thể loại đã xóa sẽ bị gỡ khỏi sách.`;
            note.classList.remove('d-none');
        }

        if (mode === 'edit' && currentCoverUrl && removeWrap && removeCb) {
            removeWrap.classList.remove('d-none');
            removeCb.checked = removeChecked;
        }
        syncBookStatus();
    }

    // ============== MỞ / ĐÓNG CARD ==============
    function openBookCard(mode, sach = null, oldData = null) {
        if (!canManage && mode !== 'view') return;
        if (mode !== 'add' && !sach) return;

        const card      = byId('bookActionCard');
        const header    = byId('cardHeader');
        const title     = byId('cardTitle');
        const btnSave   = byId('btnSaveCard');
        const btnDelete = byId('btnDeleteCard');
        const warnBox   = byId('deleteWarningBox');
        const theme     = CARD_THEMES[mode];
        if (!card || !header || !title || !theme) return;

        // Reset trạng thái cũ
        clearAllErrors();
        revokePreviewUrl();
        resetCategories();
        deleteConfirmed   = false;
        saveConfirmed     = false;
        pendingDeleteBook = (mode === 'delete') ? sach : null;
        pendingEditBook   = (mode === 'edit') ? sach : null;
        currentMode       = mode;
        currentCoverUrl   = '';

        const fileInput = byId('card_anh_bia');
        const removeCb  = byId('card_remove_cover');
        if (fileInput) fileInput.value = '';
        if (removeCb) removeCb.checked = false;
        byId('removeCoverWrap')?.classList.add('d-none');
        warnBox?.classList.toggle('d-none', mode !== 'delete');
        btnDelete?.classList.toggle('d-none', mode !== 'delete');
        btnSave?.classList.add('d-none');

        byId('card_action_type').value = mode;
        title.innerHTML  = theme.title;
        card.className   = `card ${theme.border} mb-4 shadow`;
        header.className = `card-header ${theme.header} d-flex align-items-center`;

        fillCardFields(mode, sach, oldData);

        const editable = (mode === 'add' || mode === 'edit');
        document.querySelectorAll('#bookActionCard .editable-field').forEach((el) => (el.disabled = !editable));
        byId('card_trang_thai').disabled = true;

        if (editable && btnSave) {
            btnSave.innerHTML = mode === 'add'
                ? '<i class="bi bi-plus-lg me-1"></i> Thêm sách'
                : '<i class="bi bi-save me-1"></i> Lưu thay đổi';
            btnSave.className = mode === 'add' ? 'btn btn-success' : 'btn btn-primary';
        }

        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeBookCard() {
        clearAllErrors();
        revokePreviewUrl();
        currentMode       = '';
        deleteConfirmed   = false;
        saveConfirmed     = false;
        pendingDeleteBook = null;
        pendingEditBook   = null;
        byId('bookActionCard')?.classList.add('d-none');
        setTableDimmed(false);
    }

    // ============== MODAL XÁC NHẬN LẦN CUỐI ==============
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

    function setModalBadge(el, statusText) {
        if (!el) return;
        el.textContent = statusText || '-';
        el.className = 'badge ' + badgeClass(statusText);
    }

    function collectEditChanges(orig) {
        if (!orig) return [];
        const changes = [];

        const newName = byId('card_ten_sach')?.value.trim() || '';
        const oldName = String(orig.ten_sach || '').trim();
        if (newName !== oldName) changes.push(`Tên sách: "${oldName}" → "${newName}"`);

        const newAuth = byId('card_tac_gia')?.value.trim() || '';
        const oldAuth = String(orig.tac_gia || '').trim();
        if (newAuth !== oldAuth) changes.push(`Tác giả: "${oldAuth}" → "${newAuth}"`);

        const selectNxb = byId('card_nxb');
        const newNxbId = selectNxb?.value.trim() || '';
        const oldNxbId = String(orig.nxb_id || '').trim();
        if (newNxbId !== oldNxbId) {
            const newNxbText = selectNxb?.options[selectNxb.selectedIndex]?.textContent?.trim() || `#${newNxbId}`;
            const oldNxbText = String(orig.ten_nxb || `#${oldNxbId}`);
            changes.push(`Nhà xuất bản: ${oldNxbText} → ${newNxbText}`);
        }

        const newQty = parseInt(byId('card_so_luong')?.value || '0', 10);
        const oldQty = parseInt(orig.so_luong ?? 0, 10);
        if (newQty !== oldQty) changes.push(`Số lượng: ${oldQty} → ${newQty}`);

        const newStatus = byId('card_trang_thai')?.value.trim() || '';
        const oldStatus = String(orig.trang_thai_hien_tai || orig.trang_thai || 'Sẵn sàng').trim();
        if (newStatus !== oldStatus) changes.push(`Trạng thái: ${oldStatus} → ${newStatus}`);

        const checkedIds = Array.from(document.querySelectorAll('.the-loai-checkbox:checked'))
            .map((cb) => String(cb.value)).sort();
        const origIds = (Array.isArray(orig.the_loai_ids) ? orig.the_loai_ids : [])
            .map(String).sort();
        if (checkedIds.join(',') !== origIds.join(',')) {
            const removedDeleted = (orig.the_loai_list || [])
                .filter((c) => parseInt(c.deleted_at ?? 0, 10) === 1 && !checkedIds.includes(String(c.id)))
                .map((c) => c.ten_the_loai);
            changes.push(
                removedDeleted.length > 0
                    ? `Thể loại: cập nhật danh sách (gỡ thể loại đã xóa mềm: ${removedDeleted.join(', ')})`
                    : 'Thể loại: đã thay đổi danh sách chọn'
            );
        }

        const newFile = byId('card_anh_bia')?.files?.[0];
        if (newFile) changes.push(`Ảnh bìa: thay ảnh mới (${newFile.name})`);
        else if (byId('card_remove_cover')?.checked && orig.anh_bia_url) changes.push('Ảnh bìa: gỡ ảnh bìa hiện tại');

        return changes;
    }

    function openDeleteModal() {
        const code   = pendingDeleteBook?.ma_sach || byId('card_id_display')?.value || '';
        const name   = pendingDeleteBook?.ten_sach || byId('card_ten_sach')?.value || '';
        const status = pendingDeleteBook?.trang_thai_hien_tai || pendingDeleteBook?.trang_thai || byId('card_trang_thai')?.value || '';

        byId('modal_del_ma_sach').textContent  = code || '-';
        byId('modal_del_ten_sach').textContent = name || 'cuốn sách này';
        setModalBadge(byId('modal_del_trang_thai'), status);

        const btn = byId('btnConfirmFinalDelete');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-trash me-1"></i> Đồng ý thu hồi';
        }

        openModal('confirmSoftDeleteModal', `Xác nhận thu hồi sách "${name}" (${code})?`, () => {
            deleteConfirmed = true;
            byId('bookActionForm')?.submit();
        });
    }

    function openSaveModal() {
        const code   = pendingEditBook?.ma_sach || byId('card_id_display')?.value || '';
        const name   = byId('card_ten_sach')?.value.trim() || pendingEditBook?.ten_sach || '';
        const status = byId('card_trang_thai')?.value || 'Sẵn sàng';

        byId('modal_save_ma_sach').textContent  = code || '-';
        byId('modal_save_ten_sach').textContent = name || 'cuốn sách này';
        setModalBadge(byId('modal_save_trang_thai'), status);

        const listEl = byId('modal_save_changes_list');
        const noChgEl = byId('modal_save_no_change');
        if (listEl && noChgEl) {
            const changes = collectEditChanges(pendingEditBook);
            listEl.innerHTML = changes.map((txt) => `<li>${esc(txt)}</li>`).join('');
            listEl.classList.toggle('d-none', changes.length === 0);
            noChgEl.classList.toggle('d-none', changes.length > 0);
        }

        const btn = byId('btnConfirmFinalSave');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Đồng ý lưu';
        }

        openModal('confirmSaveEditModal', `Xác nhận lưu thay đổi cho sách "${name}" (${code})?`, () => {
            saveConfirmed = true;
            byId('bookActionForm')?.submit();
        });
    }

    // ============== AJAX LỌC & PHÂN TRANG ==============
    function buildFilterParams(page) {
        const form = byId('bookFilterForm');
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

    function renderTableRows(books) {
        const tbody = byId('bookTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(books) || books.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">Không có dữ liệu sách phù hợp.</td></tr>';
            return;
        }

        tbody.innerHTML = books.map((s) => {
            const id = parseInt(s.id, 10);
            itemsMap[id] = s;

            const cover = s.anh_bia_url
                ? `<img src="${esc(s.anh_bia_url)}" alt="${esc(s.ten_sach)}" class="rounded border" style="width: 42px; height: 58px; object-fit: cover;" loading="lazy">`
                : `<div class="border rounded bg-body-tertiary d-inline-flex align-items-center justify-content-center text-muted" style="width: 42px; height: 58px;"><i class="bi bi-book"></i></div>`;

            const cats = Array.isArray(s.the_loai_list) ? s.the_loai_list : [];
            const catsHtml = cats.length > 0
                ? `<div class="d-flex flex-wrap gap-1">${cats.map((c) => {
                    const isDel = parseInt(c.deleted_at ?? 0, 10) === 1;
                    return `<span class="badge ${isDel ? 'bg-secondary' : 'bg-info text-dark'}"${isDel ? ' title="Thể loại đã bị xóa mềm"' : ''}>${esc(c.ten_the_loai)}${isDel ? ' (Đã xóa)' : ''}</span>`;
                }).join('')}</div>`
                : '<span class="text-muted fst-italic">-</span>';

            const nxbHtml = s.ten_nxb
                ? `${esc(s.ten_nxb)}${parseInt(s.nxb_deleted ?? 0, 10) === 1 ? ' <span class="text-muted small">(Đã xóa)</span>' : ''}`
                : '<span class="text-muted fst-italic">-</span>';

            const status = String(s.trang_thai_hien_tai || s.trang_thai || 'Sẵn sàng');
            const adminBtns = canManage
                ? `<button type="button" class="btn btn-sm btn-warning" title="Sửa" data-action="edit" data-id="${id}"><i class="bi bi-pencil-square"></i></button>
                   <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm" data-action="delete" data-id="${id}"><i class="bi bi-trash"></i></button>`
                : '';

            return `
                <tr>
                    <td class="text-center">${cover}</td>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${esc(s.ma_sach)}</td>
                    <td class="fw-semibold">${esc(s.ten_sach)}</td>
                    <td>${esc(s.tac_gia)}</td>
                    <td>${catsHtml}</td>
                    <td>${nxbHtml}</td>
                    <td class="text-center">${parseInt(s.so_luong ?? 0, 10)}</td>
                    <td class="text-center"><span class="badge ${badgeClass(status)}">${esc(status)}</span></td>
                    <td class="text-center text-nowrap" style="width: 140px;">
                        <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết" data-action="view" data-id="${id}"><i class="bi bi-eye"></i></button>
                            ${adminBtns}
                        </div>
                    </td>
                </tr>`;
        }).join('');
    }

    function renderPagination(p, baseParams) {
        const infoEl = byId('bookPaginationInfo');
        const navEl = byId('bookPaginationNav');
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> quyển sách (Trang ${Number(p.page)}/${Number(p.total_page)})`;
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

    async function fetchBooks(page = 1) {
        if (fetchController) fetchController.abort();
        fetchController = new AbortController();

        const params    = buildFilterParams(page);
        const qs        = params.toString();
        const spinner   = byId('filterSpinner');
        const tableBody = byId('bookTableBody');

        hideAjaxError();
        spinner?.classList.remove('d-none');
        if (tableBody) tableBody.style.opacity = '0.5';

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
                showAjaxError(payload.message || 'Không thể tải danh sách sách.');
                return;
            }

            canManage = Boolean(payload.can_manage);
            renderTableRows(payload.data || []);

            const baseParams = new URLSearchParams(params);
            baseParams.delete('page');
            renderPagination(payload.pagination, baseParams);

            const finalParams = new URLSearchParams(baseParams);
            if (payload.pagination.page > 1) finalParams.set('page', String(payload.pagination.page));
            const finalQs = finalParams.toString();
            window.history.replaceState(null, '', cfg.pageUrl + (finalQs ? '?' + finalQs : ''));

            byId('btnResetFilter')?.classList.toggle('d-none', baseParams.toString() === '');
        } catch (err) {
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu sách.');
        } finally {
            spinner?.classList.add('d-none');
            if (tableBody) tableBody.style.opacity = '';
        }
    }

    // ============== GẮN SỰ KIỆN ==============
    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;

        const pageLink = e.target.closest('#bookPaginationNav a[data-page]');
        if (pageLink) {
            e.preventDefault();
            const li = pageLink.closest('.page-item');
            if (li?.classList.contains('disabled') || li?.classList.contains('active')) return;
            const target = parseInt(pageLink.dataset.page || '1', 10);
            fetchBooks(Number.isFinite(target) && target > 0 ? target : 1);
            return;
        }

        const trigger = e.target.closest('[data-action]');
        if (!trigger) return;

        const action = trigger.dataset.action;
        if (action === 'add') openBookCard('add');
        else if (action === 'close') closeBookCard();
        else if (['view', 'edit', 'delete'].includes(action)) {
            const item = itemsMap[trigger.dataset.id || ''];
            if (item) openBookCard(action, item);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        // Hiện Toast thông báo (nếu có)
        const flashToast = byId('flashToast');
        if (flashToast && window.bootstrap?.Toast) {
            bootstrap.Toast.getOrCreateInstance(flashToast, { delay: 4500 }).show();
        }

        byId('btnCloseAjaxError')?.addEventListener('click', hideAjaxError);
        byId('coverPreviewImg')?.addEventListener('error', () => setCoverPreview(''));

        // Bộ lọc AJAX
        const filterForm    = byId('bookFilterForm');
        const filterKeyword = byId('filter_keyword');
        const filterLimit   = byId('filter_limit');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchBooks(1);
        });
        filterForm?.querySelectorAll('.filter-auto').forEach((el) => {
            el.addEventListener('change', () => fetchBooks(1));
        });
        filterLimit?.addEventListener('change', () => fetchBooks(1));
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchBooks(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (filterLimit) filterLimit.value = '10';
            if (byId('filter_nxb')) byId('filter_nxb').value = '';
            if (byId('tl_all')) byId('tl_all').checked = true;
            if (byId('st_all')) byId('st_all').checked = true;
            fetchBooks(1);
        });

        // Form thêm/sửa/xóa sách
        const form       = byId('bookActionForm');
        const inputCover = byId('card_anh_bia');
        const removeCb   = byId('card_remove_cover');

        byId('card_ten_sach')?.addEventListener('input', () => showError('ten_sach'));
        byId('card_tac_gia')?.addEventListener('input', () => showError('tac_gia'));
        byId('card_is_damaged')?.addEventListener('change', syncBookStatus);

        byId('card_nxb')?.addEventListener('change', () => {
            if (currentMode === 'add' || currentMode === 'edit') {
                showError('nxb_id', validateField('nxb_id'));
            }
        });

        const inputQty = byId('card_so_luong');
        inputQty?.addEventListener('input', () => {
            showError('so_luong');
            syncBookStatus();
        });
        inputQty?.addEventListener('change', () => {
            if (currentMode === 'add' || currentMode === 'edit') {
                syncBookStatus();
                showError('so_luong', validateField('so_luong'));
            }
        });

        byId('categoryBoxWrap')?.addEventListener('change', (e) => {
            if (e.target instanceof Element && e.target.classList.contains('the-loai-checkbox')) {
                showError('the_loai_ids');
            }
        });

        inputCover?.addEventListener('change', () => {
            showError('anh_bia');
            revokePreviewUrl();

            const file = inputCover.files?.[0];
            if (!file) {
                setCoverPreview(removeCb?.checked ? '' : currentCoverUrl);
                return;
            }
            const err = validateField('anh_bia');
            if (err) {
                showError('anh_bia', err);
                setCoverPreview(removeCb?.checked ? '' : currentCoverUrl);
                return;
            }
            if (removeCb) removeCb.checked = false;
            previewObjectUrl = URL.createObjectURL(file);
            setCoverPreview(previewObjectUrl);
        });

        removeCb?.addEventListener('change', () => {
            if (removeCb.checked) {
                revokePreviewUrl();
                if (inputCover) inputCover.value = '';
                showError('anh_bia');
                setCoverPreview('');
            } else {
                setCoverPreview(currentCoverUrl);
            }
        });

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

                if (action === 'view' || !canManage) {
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

        // Mở lại form nếu server redirect về kèm lỗi validate
        if (canManage && cfg.formMode === 'add') {
            openBookCard('add', null, cfg.formOld);
            applyErrors(cfg.formErrors);
        } else if (canManage && cfg.formMode === 'edit' && cfg.formId > 0) {
            const old = cfg.formOld || {};
            const fallbackItem = cfg.reopenItem || {
                id: cfg.formId,
                ma_sach: 'Sach' + String(cfg.formId).padStart(3, '0'),
                ten_sach: old.ten_sach ?? '',
                tac_gia: old.tac_gia ?? '',
                nxb_id: old.nxb_id ?? '',
                ten_nxb: '',
                nxb_deleted: 0,
                so_luong: old.so_luong ?? 0,
                anh_bia: '',
                anh_bia_url: '',
                trang_thai: old.is_damaged === '1' ? 'Sách hỏng' : 'Sẵn sàng',
                the_loai_list: [],
                the_loai_ids: [],
            };
            openBookCard('edit', fallbackItem, cfg.formOld);
            applyErrors(cfg.formErrors);
        }
    });
})();