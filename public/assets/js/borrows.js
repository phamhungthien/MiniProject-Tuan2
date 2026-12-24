(() => {
    const cfg  = window.BORROWS_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    const TODAY_STR          = String(cfg.today || '');
    const DEFAULT_DUE_STR    = String(cfg.defaultDue || '');
    const NEXT_CODE_STR      = String(cfg.nextCode || '');
    const DEFAULT_USER_ID    = String(cfg.defaultUserId || '');
    const DS_SACH            = Array.isArray(cfg.books) ? cfg.books : [];
    const BOOK_MAP           = {};
    DS_SACH.forEach((s) => { BOOK_MAP[String(s.id)] = s; });

    const VALID_STATUSES     = ['Đang mượn', 'Quá hạn', 'Đã trả'];
    const SERVER_FORM_MODE   = String(cfg.formMode || '');
    const SERVER_FORM_ID     = parseInt(cfg.formId || 0, 10);
    const SERVER_FORM_ERRORS = cfg.formErrors || {};
    const SERVER_FORM_OLD    = cfg.formOld || null;
    const SERVER_REOPEN_ITEM = cfg.reopenItem || null;

    const FIELD_MAP = {
        user_id:                  { input: 'card_user_id',           err: 'err_user_id' },
        ngay_muon:                { input: 'card_ngay_muon',         err: 'err_ngay_muon' },
        han_tra:                  { input: 'card_han_tra',           err: 'err_han_tra' },
        ho_ten_nguoi_muon:        { input: 'card_ho_ten_nguoi_muon', err: 'err_ho_ten_nguoi_muon' },
        so_dien_thoai_nguoi_muon: { input: 'card_sdt_nguoi_muon',    err: 'err_so_dien_thoai_nguoi_muon' },
        email_nguoi_muon:         { input: 'card_email_nguoi_muon',  err: 'err_email_nguoi_muon' },
        trang_thai:               { input: 'card_trang_thai',        err: 'err_trang_thai' },
    };

    let itemsMap              = cfg.items || {};
    let fetchController       = null;
    let keywordTimer          = null;
    let currentMode           = '';
    let currentItem           = null;
    let currentIsReturned     = false;
    let currentMinNgayTra     = '';
    let currentOriginalQtyMap = {};
    let currentOriginalTitles = {};
    let saveConfirmed         = false;
    let deleteConfirmed       = false;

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

    function isValidDateStr(dateStr) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) return false;
        const [y, m, d] = dateStr.split('-').map(Number);
        const dt        = new Date(y, m - 1, d);
        return dt.getFullYear() === y && dt.getMonth() === (m - 1) && dt.getDate() === d;
    }

    function addDaysToDateStr(dateStr, days) {
        if (!isValidDateStr(dateStr)) return '';
        const [y, m, d] = dateStr.split('-').map(Number);
        const dt        = new Date(y, m - 1, d);
        dt.setDate(dt.getDate() + days);
        return [
            dt.getFullYear(),
            String(dt.getMonth() + 1).padStart(2, '0'),
            String(dt.getDate()).padStart(2, '0'),
        ].join('-');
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

    // ============== LỖI FORM ==============
    function clearFieldError(fieldKey) {
        if (FIELD_MAP[fieldKey]) {
            const el  = byId(FIELD_MAP[fieldKey].input);
            const err = byId(FIELD_MAP[fieldKey].err);
            if (el)  el.classList.remove('is-invalid');
            if (err) { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
        } else if (fieldKey === 'chi_tiet') {
            const wrap = byId('bookDetailTableWrap');
            const err  = byId('err_chi_tiet');
            if (wrap) wrap.classList.remove('border-danger');
            if (err)  { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
        } else if (fieldKey === 'general') {
            const box = byId('cardInlineError');
            if (box) { box.textContent = ''; box.classList.add('d-none'); }
        }
    }

    function clearAllErrors() {
        Object.keys(FIELD_MAP).forEach(clearFieldError);
        clearFieldError('chi_tiet');
        clearFieldError('general');
        document.querySelectorAll('#bookDetailBody .is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    }

    function setFieldError(fieldKey, message) {
        if (!message) return;
        if (FIELD_MAP[fieldKey]) {
            const el  = byId(FIELD_MAP[fieldKey].input);
            const err = byId(FIELD_MAP[fieldKey].err);
            if (el)  el.classList.add('is-invalid');
            if (err) { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
        } else if (fieldKey === 'chi_tiet') {
            const wrap = byId('bookDetailTableWrap');
            const err  = byId('err_chi_tiet');
            if (wrap) wrap.classList.add('border-danger');
            if (err)  { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
        } else if (fieldKey === 'general') {
            const box = byId('cardInlineError');
            if (box) { box.textContent = message; box.classList.remove('d-none'); }
        }
    }

    function applyFieldErrors(errors) {
        if (!errors || typeof errors !== 'object') return;
        clearAllErrors();
        Object.keys(errors).forEach((key) => setFieldError(key, errors[key]));

        const order = [
            'user_id',
            'ngay_muon',
            'han_tra',
            'ho_ten_nguoi_muon',
            'so_dien_thoai_nguoi_muon',
            'email_nguoi_muon',
            'trang_thai',
            'chi_tiet',
        ];
        for (const k of order) {
            if (errors[k]) {
                const target = (k === 'chi_tiet')
                    ? byId('bookDetailTableWrap')
                    : (FIELD_MAP[k] ? byId(FIELD_MAP[k].input) : null);
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof target.focus === 'function') target.focus({ preventScroll: true });
                }
                break;
            }
        }
    }

    // ============== VALIDATE ==============
    function updateHanTraBounds(keepCurrentIfValid = true, clampValue = true) {
        const inputMuon = byId('card_ngay_muon');
        const inputTra  = byId('card_han_tra');
        const hintMuon  = byId('ngay_muon_hint');
        const hintTra   = byId('han_tra_hint');
        if (!inputMuon || !inputTra) return;

        if (hintMuon) {
            hintMuon.textContent = currentMinNgayTra
                ? `Tối đa ${formatDateVN(currentMinNgayTra < TODAY_STR ? currentMinNgayTra : TODAY_STR)}`
                : `Tối đa là hôm nay (${formatDateVN(TODAY_STR)})`;
        }

        if (clampValue) {
            inputMuon.max = (currentMinNgayTra && currentMinNgayTra < TODAY_STR)
                ? currentMinNgayTra
                : TODAY_STR;
        } else {
            inputMuon.removeAttribute('max');
        }

        const ngayMuon = inputMuon.value.trim();
        if (!isValidDateStr(ngayMuon)) {
            inputTra.removeAttribute('min');
            inputTra.removeAttribute('max');
            if (hintTra) hintTra.textContent = 'Tối đa 60 ngày kể từ ngày mượn';
            return;
        }

        const minTra = ngayMuon;
        const maxTra = addDaysToDateStr(ngayMuon, 60);

        if (clampValue) {
            inputTra.min = minTra;
            inputTra.max = maxTra;
        } else {
            inputTra.removeAttribute('min');
            inputTra.removeAttribute('max');
        }

        if (hintTra) {
            hintTra.textContent = `Từ ${formatDateVN(minTra)} đến tối đa ${formatDateVN(maxTra)}`;
        }

        if (clampValue && !keepCurrentIfValid) {
            const suggested = addDaysToDateStr(ngayMuon, 14);
            inputTra.value  = (suggested && suggested <= maxTra) ? suggested : maxTra;
        }
    }

    function validateUserField() {
        const el = byId('card_user_id');
        if (!el) return '';
        return el.value.trim() ? '' : 'Vui lòng chọn nhân viên lập phiếu.';
    }

    function validateHoTenField() {
        const el = byId('card_ho_ten_nguoi_muon');
        if (!el) return '';
        return el.value.trim() ? '' : 'Vui lòng nhập họ tên người mượn.';
    }

    function validateSdtField() {
        const el = byId('card_sdt_nguoi_muon');
        if (!el) return '';
        const val = el.value.trim();
        if (val !== '' && !/^[0-9]{9,10}$/.test(val)) {
            return 'Số điện thoại người mượn chỉ gồm chữ số (từ 9 đến 10 số).';
        }
        return '';
    }

    function validateEmailField() {
        const el = byId('card_email_nguoi_muon');
        if (!el) return '';
        const val = el.value.trim();
        if (val !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
            return 'Định dạng email người mượn không hợp lệ.';
        }
        return '';
    }

    function validateNgayMuonField() {
        const el = byId('card_ngay_muon');
        if (!el) return '';
        const val = el.value.trim();
        if (!val) return 'Vui lòng chọn ngày mượn.';
        if (!isValidDateStr(val)) return 'Ngày mượn không đúng định dạng.';
        if (TODAY_STR && val > TODAY_STR) {
            return `Ngày mượn không được lớn hơn ngày hôm nay (${formatDateVN(TODAY_STR)}).`;
        }
        if (currentMinNgayTra && val > currentMinNgayTra) {
            return `Ngày mượn không được lớn hơn ngày trả trên phiếu trả liên kết (${formatDateVN(currentMinNgayTra)}).`;
        }
        return '';
    }

    function validateHanTraField() {
        const inputTra  = byId('card_han_tra');
        const inputMuon = byId('card_ngay_muon');
        if (!inputTra) return '';
        const val      = inputTra.value.trim();
        const ngayMuon = inputMuon ? inputMuon.value.trim() : '';

        if (!val) return 'Vui lòng chọn hạn trả.';
        if (!isValidDateStr(val)) return 'Hạn trả không đúng định dạng.';

        if (isValidDateStr(ngayMuon)) {
            if (val < ngayMuon) {
                return `Hạn trả không được nhỏ hơn ngày mượn (${formatDateVN(ngayMuon)}).`;
            }
            const maxTra = addDaysToDateStr(ngayMuon, 60);
            if (maxTra && val > maxTra) {
                return `Thời hạn mượn tối đa là 60 ngày kể từ ngày mượn (đến ${formatDateVN(maxTra)}).`;
            }
        }
        return '';
    }

    function validateTrangThaiField() {
        const el = byId('card_trang_thai');
        if (!el || el.disabled) return '';
        const val = el.value;
        if (!VALID_STATUSES.includes(val)) return 'Trạng thái phiếu mượn không hợp lệ.';
        if (currentMode === 'add' && val === 'Đã trả') {
            return 'Không thể chọn trạng thái Đã trả khi tạo phiếu mượn mới.';
        }
        return '';
    }

    function validateChiTietField() {
        if (currentMode === 'edit' && currentIsReturned) return '';

        const rows = document.querySelectorAll('#bookDetailBody tr');
        if (rows.length === 0) {
            return 'Vui lòng chọn ít nhất 1 đầu sách.';
        }

        const qtyByBook = {};
        let firstError  = '';

        rows.forEach((tr, idx) => {
            const sel      = tr.querySelector('select[name="sach_id[]"]');
            const qtyInput = tr.querySelector('input[name="so_luong[]"]');
            const rowNum   = idx + 1;

            if (!sel || !qtyInput) return;
            sel.classList.remove('is-invalid');
            qtyInput.classList.remove('is-invalid');

            const bookVal = sel.value.trim();
            const rawQty  = qtyInput.value.trim();

            if (!bookVal || !/^[1-9]\d*$/.test(bookVal)) {
                sel.classList.add('is-invalid');
                if (!firstError) firstError = `Dòng ${rowNum}: Vui lòng chọn đầu sách hợp lệ.`;
                return;
            }

            if (!/^[1-9]\d*$/.test(rawQty)) {
                qtyInput.classList.add('is-invalid');
                if (!firstError) firstError = `Dòng ${rowNum}: Số lượng mượn phải là số nguyên lớn hơn 0.`;
                return;
            }

            qtyByBook[bookVal] = (qtyByBook[bookVal] || 0) + parseInt(rawQty, 10);
        });

        if (firstError) return firstError;

        const statusVal = byId('card_trang_thai')?.value || 'Đang mượn';
        if (statusVal !== 'Đã trả') {
            for (const [sId, slMuon] of Object.entries(qtyByBook)) {
                const oldHeld = currentOriginalQtyMap[sId] || 0;
                const book    = BOOK_MAP[sId];

                if (!book) {
                    if (oldHeld === 0) {
                        return 'Có đầu sách đã bị xóa hoặc không tồn tại trong hệ thống.';
                    }
                    if (slMuon > oldHeld) {
                        const title = currentOriginalTitles[sId] || (`Sách #${sId}`);
                        return `Sách "${title}" đã bị xóa mềm, không thể mượn thêm.`;
                    }
                    continue;
                }

                if (book.trang_thai === 'Sách hỏng' && slMuon > oldHeld) {
                    return `Sách "${book.ten_sach}" hiện đang báo hỏng, không thể cho mượn thêm.`;
                }

                const khaDung = parseInt(book.so_luong ?? 0, 10) + oldHeld;
                if (slMuon > khaDung) {
                    return `Sách "${book.ten_sach}" chỉ còn ${khaDung} quyển khả dụng.`;
                }
            }
        }

        return '';
    }

    // ============== DÒNG SÁCH & NHÂN VIÊN ==============
    function ensureUserOption(selectEl, userId, fallbackName) {
        if (!selectEl) return;
        selectEl.querySelectorAll('option.temp-user-opt').forEach((opt) => opt.remove());

        const idStr = String(userId ?? '').trim();
        if (!idStr) return;

        const exists = Array.from(selectEl.options).some((opt) => opt.value === idStr);
        if (!exists) {
            const opt       = document.createElement('option');
            opt.value       = idStr;
            opt.className   = 'temp-user-opt';
            opt.textContent = `NV${idStr.padStart(3, '0')} - ${fallbackName || 'Nhân viên không rõ'} (Đã xóa)`;
            selectEl.appendChild(opt);
        }
    }

    function addBookRow(sachId = '', soLuong = 1, isDisabled = false, fallbackTitle = '', isDeleted = false) {
        const tbody = byId('bookDetailBody');
        if (!tbody) return;
        const tr    = document.createElement('tr');

        const tdBook     = document.createElement('td');
        const select     = document.createElement('select');
        select.name      = 'sach_id[]';
        select.className = 'form-select form-select-sm editable-field';
        select.disabled  = isDisabled;

        const defaultOpt       = document.createElement('option');
        defaultOpt.value       = '';
        defaultOpt.textContent = '-- Chọn sách --';
        select.appendChild(defaultOpt);

        let foundSelected = false;
        const sIdStr      = String(sachId ?? '').trim();

        DS_SACH.forEach((s) => {
            const opt = document.createElement('option');
            const st  = s.trang_thai || '';
            const qty = parseInt(s.so_luong ?? 0, 10);
            let label = `${s.ten_sach} (Kho: ${qty})`;

            opt.value = String(s.id);
            if (st === 'Sách hỏng') {
                label += ' [Hỏng]';
                if (String(s.id) !== sIdStr) opt.disabled = true;
            } else if (qty <= 0 && String(s.id) !== sIdStr) {
                label += ' [Tạm hết]';
            }

            opt.textContent = label;
            if (String(s.id) === sIdStr) foundSelected = true;
            select.appendChild(opt);
        });

        if (sIdStr !== '' && !foundSelected) {
            const deletedOpt       = document.createElement('option');
            deletedOpt.value       = sIdStr;
            const titleText        = fallbackTitle || currentOriginalTitles[sIdStr] || (`Sách #${sIdStr}`);
            deletedOpt.textContent = titleText + (isDeleted ? ' (Đã xóa)' : ' (Không còn trong danh sách)');
            select.appendChild(deletedOpt);
        }

        if (sIdStr !== '') select.value = sIdStr;
        select.addEventListener('change', () => {
            select.classList.remove('is-invalid');
            clearFieldError('chi_tiet');
        });
        tdBook.appendChild(select);

        const tdQty        = document.createElement('td');
        const inputQty     = document.createElement('input');
        inputQty.type      = 'number';
        inputQty.name      = 'so_luong[]';
        inputQty.className = 'form-control form-control-sm text-center editable-field';
        inputQty.min       = '1';
        inputQty.step      = '1';
        inputQty.value     = (soLuong === '' || soLuong === null || soLuong === undefined) ? '' : String(soLuong);
        inputQty.disabled  = isDisabled;
        inputQty.addEventListener('input', () => {
            inputQty.classList.remove('is-invalid');
            clearFieldError('chi_tiet');
        });
        tdQty.appendChild(inputQty);

        const tdDel      = document.createElement('td');
        tdDel.className  = 'text-center';
        const btnDel     = document.createElement('button');
        btnDel.type      = 'button';
        btnDel.className = 'btn btn-sm btn-outline-danger btn-remove-book';
        btnDel.disabled  = isDisabled;
        btnDel.title     = 'Xóa dòng sách';
        btnDel.innerHTML = '<i class="bi bi-x-lg"></i>';
        btnDel.addEventListener('click', () => removeBookRow(btnDel));
        tdDel.appendChild(btnDel);

        tr.appendChild(tdBook);
        tr.appendChild(tdQty);
        tr.appendChild(tdDel);
        tbody.appendChild(tr);
    }

    function removeBookRow(btn) {
        const tbody = byId('bookDetailBody');
        if (!tbody) return;
        if (tbody.rows.length > 1) {
            btn.closest('tr')?.remove();
            clearFieldError('chi_tiet');
        } else {
            setFieldError('chi_tiet', 'Phiếu mượn phải có ít nhất 1 đầu sách.');
        }
    }

    // ============== MỞ / ĐÓNG CARD ==============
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

    function openItemCard(mode, item = null, oldData = null) {
        const card       = byId('itemActionCard');
        const header     = byId('cardHeader');
        const title      = byId('cardTitle');
        const btnSave    = byId('btnSaveCard');
        const btnDelete  = byId('btnDeleteCard');
        const btnAddBook = byId('btnAddBookRow');
        const warnBox    = byId('deleteWarningBox');
        const impactEl   = byId('deleteBorrowImpact');
        const lockNotice = byId('returnedLockNotice');
        const optDaTra   = byId('opt_trang_thai_da_tra');
        const actionType = byId('card_action_type');
        const tbody      = byId('bookDetailBody');
        const selectUser = byId('card_user_id');

        if (!card || !header || !title || !actionType || !tbody || !selectUser) return;

        clearAllErrors();
        currentMode           = mode;
        currentItem           = item;
        currentIsReturned     = false;
        currentMinNgayTra     = '';
        currentOriginalQtyMap = {};
        currentOriginalTitles = {};
        saveConfirmed         = false;
        deleteConfirmed       = false;

        warnBox?.classList.add('d-none');
        lockNotice?.classList.add('d-none');
        btnSave?.classList.add('d-none');
        btnDelete?.classList.add('d-none');
        if (impactEl) impactEl.textContent = '';
        tbody.innerHTML = '';

        const hasOldKey = (k) => oldData && Object.prototype.hasOwnProperty.call(oldData, k);
        const topFields = document.querySelectorAll('#itemActionCard .editable-field');

        if (mode === 'add') {
            ensureUserOption(selectUser, '', '');

            if (byId('card_id'))         byId('card_id').value         = '';
            if (byId('card_id_display')) byId('card_id_display').value = NEXT_CODE_STR;
            selectUser.value = hasOldKey('user_id') ? String(oldData.user_id ?? '') : DEFAULT_USER_ID;

            byId('card_ngay_muon').value         = hasOldKey('ngay_muon') ? String(oldData.ngay_muon ?? '') : TODAY_STR;
            byId('card_han_tra').value           = hasOldKey('han_tra') ? String(oldData.han_tra ?? '') : DEFAULT_DUE_STR;
            byId('card_ho_ten_nguoi_muon').value = hasOldKey('ho_ten_nguoi_muon') ? String(oldData.ho_ten_nguoi_muon ?? '') : '';
            byId('card_sdt_nguoi_muon').value    = hasOldKey('so_dien_thoai_nguoi_muon') ? String(oldData.so_dien_thoai_nguoi_muon ?? '') : '';
            byId('card_email_nguoi_muon').value  = hasOldKey('email_nguoi_muon') ? String(oldData.email_nguoi_muon ?? '') : '';
            byId('card_trang_thai').value        = hasOldKey('trang_thai') ? String(oldData.trang_thai ?? 'Đang mượn') : 'Đang mượn';

            if (optDaTra) {
                optDaTra.disabled = true;
                optDaTra.hidden   = true;
            }
            topFields.forEach((el) => { el.disabled = false; });
            if (btnAddBook) btnAddBook.disabled = false;

            updateHanTraBounds(Boolean(oldData), true);

            if (oldData && Array.isArray(oldData.sach_id) && oldData.sach_id.length > 0) {
                const qtys = Array.isArray(oldData.so_luong) ? oldData.so_luong : [];
                oldData.sach_id.forEach((sId, idx) => addBookRow(sId ?? '', qtys[idx] ?? '', false));
            } else {
                addBookRow('', 1, false);
            }

            title.innerHTML  = '<i class="bi bi-plus-circle me-1"></i> Tạo phiếu mượn mới';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value = 'add';

            if (btnSave) {
                btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Lưu phiếu mượn';
                btnSave.className = 'btn btn-success';
            }
        } else if (item) {
            const statusText  = String(item.trang_thai_hien_tai || item.trang_thai || 'Đang mượn').trim();
            const returnCount = parseInt(item.so_phieu_tra ?? 0, 10);
            const isReturned  = (statusText === 'Đã trả' || returnCount > 0);
            const isLocked    = (mode === 'view' || mode === 'delete' || (mode === 'edit' && isReturned));
            const details     = Array.isArray(item.chi_tiet) ? item.chi_tiet : [];

            currentIsReturned = isReturned;
            currentMinNgayTra = (returnCount > 0 && item.min_ngay_tra) ? String(item.min_ngay_tra).slice(0, 10) : '';

            details.forEach((ct) => {
                const key = String(ct.sach_id ?? '');
                if (key) {
                    currentOriginalQtyMap[key] = (currentOriginalQtyMap[key] || 0) + parseInt(ct.so_luong ?? 0, 10);
                    currentOriginalTitles[key] = ct.ten_sach || (`Sách #${key}`);
                }
            });

            const userVal = hasOldKey('user_id') ? String(oldData.user_id ?? '') : String(item.user_id ?? '');
            ensureUserOption(selectUser, item.user_id, item.ten_nhan_vien);

            if (byId('card_id'))         byId('card_id').value         = String(item.id);
            if (byId('card_id_display')) byId('card_id_display').value = item.ma_phieu || borrowCode(item.id);
            selectUser.value                     = userVal;
            byId('card_ngay_muon').value         = hasOldKey('ngay_muon') ? String(oldData.ngay_muon ?? '') : String(item.ngay_muon || TODAY_STR).slice(0, 10);
            byId('card_han_tra').value           = hasOldKey('han_tra') ? String(oldData.han_tra ?? '') : String(item.han_tra || '').slice(0, 10);
            byId('card_ho_ten_nguoi_muon').value = hasOldKey('ho_ten_nguoi_muon') ? String(oldData.ho_ten_nguoi_muon ?? '') : (item.ho_ten_nguoi_muon || '');
            byId('card_sdt_nguoi_muon').value    = hasOldKey('so_dien_thoai_nguoi_muon') ? String(oldData.so_dien_thoai_nguoi_muon ?? '') : (item.so_dien_thoai_nguoi_muon || '');
            byId('card_email_nguoi_muon').value  = hasOldKey('email_nguoi_muon') ? String(oldData.email_nguoi_muon ?? '') : (item.email_nguoi_muon || '');
            byId('card_trang_thai').value        = (!isReturned && hasOldKey('trang_thai')) ? String(oldData.trang_thai ?? statusText) : statusText;

            if (optDaTra) {
                optDaTra.disabled = false;
                optDaTra.hidden   = false;
            }

            if (mode === 'view') {
                topFields.forEach((el) => { el.disabled = true; });
                if (btnAddBook) btnAddBook.disabled = true;
                actionType.value = 'view';
                updateHanTraBounds(true, false);

                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết phiếu mượn';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
            } else if (mode === 'edit') {
                topFields.forEach((el) => { el.disabled = false; });
                byId('card_trang_thai').disabled = isReturned;
                if (btnAddBook) btnAddBook.disabled = isReturned;
                actionType.value = 'edit';
                updateHanTraBounds(true, true);

                if (isReturned) lockNotice?.classList.remove('d-none');

                title.innerHTML  = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa phiếu mượn';
                card.className   = 'card border-warning mb-4 shadow';
                header.className = 'card-header bg-warning text-dark d-flex align-items-center';
                if (btnSave) {
                    btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                    btnSave.className = 'btn btn-primary';
                }
            } else if (mode === 'delete') {
                topFields.forEach((el) => { el.disabled = true; });
                if (btnAddBook) btnAddBook.disabled = true;
                actionType.value = 'delete';
                updateHanTraBounds(true, false);

                const bookQty = parseInt(item.tong_so_sach ?? 0, 10);
                if (impactEl) {
                    if (!isReturned) {
                        impactEl.textContent = `Phiếu này chưa trả sách: khi xóa mềm, hệ thống sẽ hoàn lại ${bookQty} quyển sách về kho.`;
                    } else if (returnCount > 0) {
                        impactEl.textContent = `Phiếu này đã có ${returnCount} phiếu trả liên kết: phiếu trả vẫn giữ nguyên và không cộng trùng tồn kho.`;
                    } else {
                        impactEl.textContent = 'Phiếu này đã ở trạng thái Đã trả nên không thay đổi tồn kho.';
                    }
                }

                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm phiếu mượn';
                card.className   = 'card border-danger mb-4 shadow';
                header.className = 'card-header bg-danger text-white d-flex align-items-center';

                warnBox?.classList.remove('d-none');
                btnDelete?.classList.remove('d-none');
            }

            if (mode === 'edit' && !isReturned && oldData && Array.isArray(oldData.sach_id) && oldData.sach_id.length > 0) {
                const qtys = Array.isArray(oldData.so_luong) ? oldData.so_luong : [];
                oldData.sach_id.forEach((sId, idx) => {
                    const key = String(sId ?? '');
                    addBookRow(sId ?? '', qtys[idx] ?? '', false, currentOriginalTitles[key] || '');
                });
            } else if (details.length > 0) {
                details.forEach((ct) => {
                    addBookRow(
                        ct.sach_id,
                        ct.so_luong,
                        isLocked,
                        ct.ten_sach || '',
                        parseInt(ct.sach_deleted_at ?? 0, 10) === 1
                    );
                });
            } else {
                addBookRow('', 1, isLocked);
            }
        }

        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function closeItemCard() {
        clearAllErrors();
        currentMode     = '';
        currentItem     = null;
        saveConfirmed   = false;
        deleteConfirmed = false;
        byId('itemActionCard')?.classList.add('d-none');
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

    function openSaveModal() {
        const isAdd      = (currentMode === 'add');
        const code       = byId('card_id_display')?.value || NEXT_CODE_STR;
        const selectUser = byId('card_user_id');
        const userText   = selectUser?.options[selectUser.selectedIndex]?.text || '-';
        const hoTen      = byId('card_ho_ten_nguoi_muon')?.value.trim() || '-';
        const sdt        = byId('card_sdt_nguoi_muon')?.value.trim() || '-';
        const ngayMuon   = formatDateVN(byId('card_ngay_muon')?.value || '');
        const hanTra     = formatDateVN(byId('card_han_tra')?.value || '');
        const trangThai  = byId('card_trang_thai')?.value || 'Đang mượn';

        const rows = document.querySelectorAll('#bookDetailBody tr');
        let totalQty = 0;
        rows.forEach((tr) => {
            const qty = parseInt(tr.querySelector('input[name="so_luong[]"]')?.value || '0', 10);
            if (qty > 0) totalQty += qty;
        });

        const header = byId('confirmSaveBorrowHeader');
        const label  = byId('confirmSaveBorrowLabel');
        const intro  = byId('confirmSaveBorrowIntro');
        const btn    = byId('btnConfirmFinalSave');

        if (header) header.className = isAdd ? 'modal-header bg-success text-white' : 'modal-header bg-primary text-white';
        if (label) {
            label.innerHTML = isAdd
                ? '<i class="bi bi-plus-circle me-1"></i> Xác nhận tạo phiếu mượn'
                : '<i class="bi bi-save me-1"></i> Xác nhận lưu thay đổi';
        }
        if (intro) {
            intro.textContent = isAdd
                ? 'Bạn có chắc chắn muốn tạo phiếu mượn mới với các thông tin sau?'
                : 'Bạn có chắc chắn muốn lưu các thay đổi cho phiếu mượn này?';
        }
        if (btn) {
            btn.disabled  = false;
            btn.className = isAdd ? 'btn btn-success' : 'btn btn-primary';
            btn.innerHTML = isAdd
                ? '<i class="bi bi-check-lg me-1"></i> Đồng ý tạo'
                : '<i class="bi bi-check-lg me-1"></i> Đồng ý lưu';
        }

        byId('modal_save_ma_phieu').textContent  = code;
        byId('modal_save_ho_ten').textContent    = hoTen;
        byId('modal_save_sdt').textContent       = sdt;
        byId('modal_save_nhan_vien').textContent = userText;
        byId('modal_save_ngay_muon').textContent = ngayMuon;
        byId('modal_save_han_tra').textContent   = hanTra;
        byId('modal_save_so_sach').textContent   = `${totalQty} quyển (${rows.length} đầu sách)`;

        const statusEl = byId('modal_save_trang_thai');
        statusEl.textContent = trangThai;
        statusEl.className   = 'badge ' + statusBadgeClass(trangThai);

        openModal('confirmSaveBorrowModal', isAdd ? `Xác nhận tạo phiếu mượn ${code}?` : `Xác nhận cập nhật phiếu mượn ${code}?`, () => {
            saveConfirmed = true;
            byId('borrowActionForm')?.submit();
        });
    }

    function openDeleteModal() {
        const item = currentItem;
        if (!item) return;

        const code        = item.ma_phieu || borrowCode(item.id);
        const statusText  = String(item.trang_thai_hien_tai || item.trang_thai || 'Đang mượn');
        const returnCount = parseInt(item.so_phieu_tra ?? 0, 10);
        const isReturned  = (statusText === 'Đã trả' || returnCount > 0);
        const bookQty     = parseInt(item.tong_so_sach ?? 0, 10);

        byId('modal_del_ma_phieu').textContent  = code;
        byId('modal_del_ho_ten').textContent    = item.ho_ten_nguoi_muon || '-';
        byId('modal_del_nhan_vien').textContent = item.ten_nhan_vien || 'Không rõ';
        byId('modal_del_ngay_muon').textContent = formatDateVN(item.ngay_muon);
        byId('modal_del_han_tra').textContent   = formatDateVN(item.han_tra);
        byId('modal_del_so_sach').textContent   = `${bookQty} quyển`;

        const statusEl = byId('modal_del_trang_thai');
        statusEl.textContent = statusText;
        statusEl.className   = 'badge ' + statusBadgeClass(statusText);

        const impactEl = byId('modal_del_impact');
        if (impactEl) {
            if (!isReturned) {
                impactEl.textContent = `Tác động kho: Hoàn lại ${bookQty} quyển sách về kho.`;
            } else if (returnCount > 0) {
                impactEl.textContent = `Tác động kho: Không đổi (giữ nguyên ${returnCount} phiếu trả liên kết).`;
            } else {
                impactEl.textContent = 'Tác động kho: Không đổi (phiếu đã trả trước đó).';
            }
        }

        const btn = byId('btnConfirmFinalDelete');
        if (btn) {
            btn.disabled  = false;
            btn.innerHTML = '<i class="bi bi-trash me-1"></i> Đồng ý thu hồi';
        }

        openModal('confirmDeleteBorrowModal', `Xác nhận thu hồi phiếu mượn ${code}?`, () => {
            deleteConfirmed = true;
            byId('borrowActionForm')?.submit();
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

    function renderTableRows(borrows) {
        const tbody = byId('borrowTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(borrows) || borrows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">Không có dữ liệu phiếu mượn phù hợp.</td></tr>';
            return;
        }

        tbody.innerHTML = borrows.map((pm) => {
            const id         = parseInt(pm.id, 10);
            itemsMap[id]     = pm;
            const code       = pm.ma_phieu || borrowCode(id);
            const statusText = String(pm.trang_thai_hien_tai || pm.trang_thai || 'Đang mượn');
            const sdtHtml    = pm.so_dien_thoai_nguoi_muon
                ? esc(pm.so_dien_thoai_nguoi_muon)
                : '<span class="text-muted">-</span>';

            return `
                <tr>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${esc(code)}</td>
                    <td class="fw-semibold">${esc(pm.ho_ten_nguoi_muon)}</td>
                    <td class="text-center text-nowrap">${sdtHtml}</td>
                    <td>${esc(pm.ten_nhan_vien || 'Không rõ')}</td>
                    <td class="text-center text-nowrap">${esc(formatDateVN(pm.ngay_muon))}</td>
                    <td class="text-center text-nowrap">${esc(formatDateVN(pm.han_tra))}</td>
                    <td class="text-center"><span class="badge bg-secondary">${parseInt(pm.tong_so_sach ?? 0, 10)} quyển</span></td>
                    <td class="text-center text-nowrap"><span class="badge ${statusBadgeClass(statusText)}">${esc(statusText)}</span></td>
                    <td class="text-center text-nowrap" style="width: 140px;">
                        <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                            <button type="button" class="btn btn-sm btn-info text-white" title="Xem chi tiết" data-action="view" data-id="${id}">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-warning" title="Sửa" data-action="edit" data-id="${id}">
                                <i class="bi bi-pencil-square"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-danger" title="Xóa mềm" data-action="delete" data-id="${id}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;
        }).join('');
    }

    function renderPagination(p, baseParams) {
        const infoEl = byId('borrowPaginationInfo');
        const navEl  = byId('borrowPaginationNav');
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> phiếu mượn (Trang ${Number(p.page)}/${Number(p.total_page)})`;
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

    async function fetchBorrows(page = 1) {
        if (fetchController) fetchController.abort();
        fetchController = new AbortController();

        const params  = buildFilterParams(page);
        const qs      = params.toString();
        const spinner = byId('filterSpinner');
        const tbody   = byId('borrowTableBody');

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
                showAjaxError(payload.message || 'Không thể tải danh sách phiếu mượn.');
                return;
            }

            renderTableRows(payload.data || []);

            const trashedBadge = byId('trashedCountBadge');
            if (trashedBadge && typeof payload.trashed_count !== 'undefined') {
                const count = parseInt(payload.trashed_count, 10) || 0;
                trashedBadge.textContent = String(count);
                trashedBadge.className   = `badge ${count > 0 ? 'bg-danger' : 'bg-secondary'} ms-1`;
            }

            const baseParams = new URLSearchParams(params);
            baseParams.delete('page');
            renderPagination(payload.pagination, baseParams);

            const finalParams = new URLSearchParams(baseParams);
            if (payload.pagination.page > 1) finalParams.set('page', String(payload.pagination.page));
            const finalQs = finalParams.toString();
            window.history.replaceState(null, '', cfg.pageUrl + (finalQs ? '?' + finalQs : ''));

            byId('btnResetFilter')?.classList.toggle('d-none', finalQs === '');
        } catch (err) {
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu phiếu mượn.');
        } finally {
            spinner?.classList.add('d-none');
            if (tbody) tbody.style.opacity = '';
        }
    }

    // ============== GẮN SỰ KIỆN ==============
    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;

        const pageLink = e.target.closest('#borrowPaginationNav a[data-page]');
        if (pageLink) {
            e.preventDefault();
            const li = pageLink.closest('.page-item');
            if (li?.classList.contains('disabled') || li?.classList.contains('active')) return;
            const target = parseInt(pageLink.dataset.page || '1', 10);
            fetchBorrows(Number.isFinite(target) && target > 0 ? target : 1);
            return;
        }

        const trigger = e.target.closest('[data-action]');
        if (!trigger) return;

        const action = trigger.dataset.action;
        if (action === 'add') {
            openItemCard('add');
        } else if (action === 'close') {
            closeItemCard();
        } else if (['view', 'edit', 'delete'].includes(action)) {
            const item = itemsMap[trigger.dataset.id || ''];
            if (item) openItemCard(action, item);
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const flashToast = byId('flashToast');
        if (flashToast && window.bootstrap?.Toast) {
            bootstrap.Toast.getOrCreateInstance(flashToast, { delay: 4500 }).show();
        }

        byId('btnCloseAjaxError')?.addEventListener('click', hideAjaxError);

        // Bộ lọc AJAX
        const filterForm    = byId('borrowFilterForm');
        const filterKeyword = byId('filter_keyword');
        const filterStatus  = byId('filter_trang_thai');
        const filterLimit   = byId('filter_limit');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchBorrows(1);
        });
        filterStatus?.addEventListener('change', () => fetchBorrows(1));
        filterLimit?.addEventListener('change', () => fetchBorrows(1));
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchBorrows(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (filterStatus) filterStatus.value   = '';
            if (filterLimit) filterLimit.value     = '10';
            fetchBorrows(1);
        });

        // Form hành động
        const form       = byId('borrowActionForm');
        const btnAddBook = byId('btnAddBookRow');
        const inputMuon  = byId('card_ngay_muon');
        const inputTra   = byId('card_han_tra');
        const selectUser = byId('card_user_id');
        const inputName  = byId('card_ho_ten_nguoi_muon');
        const inputSdt   = byId('card_sdt_nguoi_muon');
        const inputEmail = byId('card_email_nguoi_muon');
        const selectSt   = byId('card_trang_thai');

        btnAddBook?.addEventListener('click', () => {
            clearFieldError('chi_tiet');
            addBookRow('', 1, false);
        });

        selectUser?.addEventListener('change', () => clearFieldError('user_id'));
        inputName?.addEventListener('input', () => clearFieldError('ho_ten_nguoi_muon'));

        inputSdt?.addEventListener('input', () => clearFieldError('so_dien_thoai_nguoi_muon'));
        inputSdt?.addEventListener('change', () => {
            if (currentMode !== 'add' && currentMode !== 'edit') return;
            const msg = validateSdtField();
            if (msg) setFieldError('so_dien_thoai_nguoi_muon', msg);
            else clearFieldError('so_dien_thoai_nguoi_muon');
        });

        inputEmail?.addEventListener('input', () => clearFieldError('email_nguoi_muon'));
        inputEmail?.addEventListener('change', () => {
            if (currentMode !== 'add' && currentMode !== 'edit') return;
            const msg = validateEmailField();
            if (msg) setFieldError('email_nguoi_muon', msg);
            else clearFieldError('email_nguoi_muon');
        });

        selectSt?.addEventListener('change', () => {
            clearFieldError('trang_thai');
            clearFieldError('chi_tiet');
        });

        inputMuon?.addEventListener('input', () => clearFieldError('ngay_muon'));
        inputMuon?.addEventListener('change', () => {
            if (currentMode !== 'add' && currentMode !== 'edit') return;
            updateHanTraBounds(true, true);
            const errMuon = validateNgayMuonField();
            if (errMuon) setFieldError('ngay_muon', errMuon);
            else clearFieldError('ngay_muon');

            if (inputTra?.value) {
                const errTra = validateHanTraField();
                if (errTra) setFieldError('han_tra', errTra);
                else clearFieldError('han_tra');
            }
        });

        inputTra?.addEventListener('input', () => clearFieldError('han_tra'));
        inputTra?.addEventListener('change', () => {
            if (currentMode !== 'add' && currentMode !== 'edit') return;
            const msg = validateHanTraField();
            if (msg) setFieldError('han_tra', msg);
            else clearFieldError('han_tra');
        });

        if (form) {
            bindConfirmButton('btnConfirmFinalSave', 'confirmSaveBorrowModal', 'Đang lưu...', () => {
                saveConfirmed = true;
                form.submit();
            });
            bindConfirmButton('btnConfirmFinalDelete', 'confirmDeleteBorrowModal', 'Đang thu hồi...', () => {
                deleteConfirmed = true;
                form.submit();
            });

            form.addEventListener('submit', (e) => {
                const action = byId('card_action_type')?.value || '';

                if (action === 'view') {
                    e.preventDefault();
                    return;
                }

                if (action === 'delete') {
                    if (!currentItem) {
                        e.preventDefault();
                        return;
                    }
                    if (!deleteConfirmed) {
                        e.preventDefault();
                        openDeleteModal();
                    }
                    return;
                }

                const errors    = {};
                const errUser   = validateUserField();
                const errMuon   = validateNgayMuonField();
                const errTra    = validateHanTraField();
                const errName   = validateHoTenField();
                const errSdt    = validateSdtField();
                const errEmail  = validateEmailField();
                const errStatus = validateTrangThaiField();
                const errDetail = validateChiTietField();

                if (errUser)   errors.user_id                  = errUser;
                if (errMuon)   errors.ngay_muon                = errMuon;
                if (errTra)    errors.han_tra                  = errTra;
                if (errName)   errors.ho_ten_nguoi_muon        = errName;
                if (errSdt)    errors.so_dien_thoai_nguoi_muon = errSdt;
                if (errEmail)  errors.email_nguoi_muon         = errEmail;
                if (errStatus) errors.trang_thai               = errStatus;
                if (errDetail) errors.chi_tiet                 = errDetail;

                if (Object.keys(errors).length > 0) {
                    e.preventDefault();
                    applyFieldErrors(errors);
                    return;
                }

                if (!saveConfirmed) {
                    e.preventDefault();
                    openSaveModal();
                }
            });
        }

        if (SERVER_FORM_MODE === 'add') {
            openItemCard('add', null, SERVER_FORM_OLD);
            applyFieldErrors(SERVER_FORM_ERRORS);
        } else if (SERVER_FORM_MODE === 'edit' && SERVER_FORM_ID > 0) {
            const fallbackItem = SERVER_REOPEN_ITEM || {
                id: SERVER_FORM_ID,
                user_id: SERVER_FORM_OLD?.user_id ?? '',
                ngay_muon: SERVER_FORM_OLD?.ngay_muon ?? '',
                han_tra: SERVER_FORM_OLD?.han_tra ?? '',
                ho_ten_nguoi_muon: SERVER_FORM_OLD?.ho_ten_nguoi_muon ?? '',
                so_dien_thoai_nguoi_muon: SERVER_FORM_OLD?.so_dien_thoai_nguoi_muon ?? '',
                email_nguoi_muon: SERVER_FORM_OLD?.email_nguoi_muon ?? '',
                trang_thai: SERVER_FORM_OLD?.trang_thai ?? 'Đang mượn',
                chi_tiet: [],
                so_phieu_tra: 0,
                min_ngay_tra: '',
            };
            openItemCard('edit', fallbackItem, SERVER_FORM_OLD);
            applyFieldErrors(SERVER_FORM_ERRORS);
        }
    });
})();