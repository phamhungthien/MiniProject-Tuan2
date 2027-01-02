(() => {
    const cfg  = window.RETURNS_CONFIG || {};
    const byId = (id) => document.getElementById(id);

    const TODAY_STR          = String(cfg.today || '');
    const NEXT_CODE_STR      = String(cfg.nextCode || '');
    const PM_BOOKS_MAP       = cfg.pmBooksMap || {};
    const VALID_CONDITIONS   = ['Bình thường', 'Hư hỏng nhẹ', 'Mất / Hư hỏng nặng'];

    const SERVER_FORM_MODE   = String(cfg.formMode || '');
    const SERVER_FORM_ID     = parseInt(cfg.formId || 0, 10);
    const SERVER_FORM_ERRORS = cfg.formErrors || {};
    const SERVER_FORM_OLD    = cfg.formOld || null;
    const SERVER_REOPEN_ITEM = cfg.reopenItem || null;

    let itemsMap            = cfg.items || {};
    let fetchController     = null;
    let keywordTimer        = null;
    let currentMode         = '';
    let currentItem         = null;
    let currentOriginalPmId = '';
    let currentOriginalList = [];
    let saveConfirmed       = false;
    let deleteConfirmed     = false;

    // ============== TIỆN ÍCH ==============
    const esc = (str) => String(str ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));

    const returnCode = (id) => 'PT' + String(id).padStart(3, '0');
    const borrowCode = (id) => 'PM' + String(id).padStart(3, '0');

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

    function diffDaysYmd(fromStr, toStr) {
        const fromYmd = String(fromStr || '').slice(0, 10);
        const toYmd   = String(toStr || '').slice(0, 10);
        if (!isValidDateStr(fromYmd) || !isValidDateStr(toYmd)) return 0;
        const [fy, fm, fd] = fromYmd.split('-').map(Number);
        const [ty, tm, td] = toYmd.split('-').map(Number);
        return Math.round((Date.UTC(ty, tm - 1, td) - Date.UTC(fy, fm - 1, fd)) / 86400000);
    }

    function getDueMeta(row = {}) {
        const hasHanTra      = (row.has_han_tra === true || parseInt(row.has_han_tra ?? 0, 10) === 1);
        const isLate         = (row.is_late === true || parseInt(row.is_late ?? 0, 10) === 1);
        const ngayTra        = String(row.ngay_tra || '').slice(0, 10);
        const hanTra         = String(row.han_tra || '').slice(0, 10);
        const hanTraGoc      = String(row.han_tra_goc || '').slice(0, 10);
        const phatQuaHanNgay = parseInt(row.phat_qua_han_ngay ?? 0, 10) || 0;

        if (isLate || (hanTra !== '' && ngayTra !== '' && ngayTra > hanTra)) {
            const days = diffDaysYmd(hanTra, ngayTra);
            return {
                text: days > 0 ? `Trễ ${days} ngày` : 'Trả trễ hạn',
                cls: 'bg-danger',
            };
        }

        if (phatQuaHanNgay > 0) {
            return {
                text: `Trễ ${phatQuaHanNgay} ngày (đã lập phạt)`,
                cls: 'bg-warning text-dark',
            };
        }

        if (hanTraGoc !== '' && ngayTra !== '' && ngayTra > hanTraGoc) {
            const days = diffDaysYmd(hanTraGoc, ngayTra);
            if (days > 0) {
                return {
                    text: `Trễ ${days} ngày (đã gia hạn)`,
                    cls: 'bg-warning text-dark',
                };
            }
        }

        if (!hasHanTra) return { text: '-', cls: 'bg-secondary' };
        return { text: 'Đúng hạn', cls: 'bg-success' };
    }

    function buildTinhTrangMapFromOld(oldData) {
        const map = {};
        if (!oldData || !Array.isArray(oldData.sach_id)) return map;
        const tts = Array.isArray(oldData.tinh_trang) ? oldData.tinh_trang : [];
        oldData.sach_id.forEach((sId, idx) => {
            if (sId) map[String(sId)] = String(tts[idx] ?? 'Bình thường');
        });
        return map;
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
        if (fieldKey === 'phieu_muon_id') {
            const el  = byId('card_phieu_muon_id');
            const err = byId('err_phieu_muon_id');
            el?.classList.remove('is-invalid');
            if (err) { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
        } else if (fieldKey === 'ngay_tra') {
            const el  = byId('card_ngay_tra');
            const err = byId('err_ngay_tra');
            el?.classList.remove('is-invalid');
            if (err) { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
        } else if (fieldKey === 'chi_tiet') {
            const wrap = byId('bookDetailTableWrap');
            const err  = byId('err_chi_tiet');
            wrap?.classList.remove('border-danger');
            if (err) { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('d-block'); }
        } else if (fieldKey === 'general') {
            const box = byId('cardInlineError');
            if (box) { box.textContent = ''; box.classList.add('d-none'); }
        }
    }

    function clearAllErrors() {
        ['phieu_muon_id', 'ngay_tra', 'chi_tiet', 'general'].forEach(clearFieldError);
        document.querySelectorAll('#bookDetailBody select.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    }

    function setFieldError(fieldKey, message) {
        if (!message) return;
        if (fieldKey === 'phieu_muon_id') {
            const el  = byId('card_phieu_muon_id');
            const err = byId('err_phieu_muon_id');
            el?.classList.add('is-invalid');
            if (err) { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
        } else if (fieldKey === 'ngay_tra') {
            const el  = byId('card_ngay_tra');
            const err = byId('err_ngay_tra');
            el?.classList.add('is-invalid');
            if (err) { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
        } else if (fieldKey === 'chi_tiet') {
            const wrap = byId('bookDetailTableWrap');
            const err  = byId('err_chi_tiet');
            wrap?.classList.add('border-danger');
            if (err) { err.textContent = message; err.classList.remove('d-none'); err.classList.add('d-block'); }
        } else if (fieldKey === 'general') {
            const box = byId('cardInlineError');
            if (box) { box.textContent = message; box.classList.remove('d-none'); }
        }
    }

    function applyFieldErrors(errors) {
        if (!errors || typeof errors !== 'object') return;
        clearAllErrors();
        Object.keys(errors).forEach((key) => setFieldError(key, errors[key]));

        const order = ['phieu_muon_id', 'ngay_tra', 'chi_tiet'];
        for (const k of order) {
            if (errors[k]) {
                const target = (k === 'phieu_muon_id') ? byId('card_phieu_muon_id')
                    : (k === 'ngay_tra') ? byId('card_ngay_tra')
                    : byId('bookDetailTableWrap');
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof target.focus === 'function') target.focus({ preventScroll: true });
                }
                break;
            }
        }
    }

    // ============== VALIDATE ==============
    function validatePhieuMuonField() {
        const selectPm = byId('card_phieu_muon_id');
        if (!selectPm) return '';
        const val = selectPm.value.trim();

        if (!val) return 'Vui lòng chọn phiếu mượn cần trả.';

        const opt = selectPm.options[selectPm.selectedIndex];
        if (!opt) return 'Phiếu mượn không hợp lệ.';

        const isChangingPm = (currentMode === 'add') || (val !== currentOriginalPmId);
        if (isChangingPm) {
            if (opt.dataset.deleted === '1') {
                return 'Phiếu mượn này đã bị xóa mềm, không thể lập hoặc chuyển sang phiếu này.';
            }
            if (opt.dataset.hasReturn === '1') {
                return 'Phiếu mượn này đã được lập phiếu trả trước đó.';
            }
            if (opt.dataset.trangThai === 'Đã trả') {
                return 'Phiếu mượn này đã ở trạng thái Đã trả, không thể lập thêm phiếu trả.';
            }
        }
        return '';
    }

    function validateNgayTraField() {
        const inputTra = byId('card_ngay_tra');
        const selectPm = byId('card_phieu_muon_id');
        if (!inputTra) return '';
        const val = inputTra.value.trim();

        if (!val) return 'Vui lòng chọn ngày trả sách.';
        if (!isValidDateStr(val)) return 'Ngày trả không đúng định dạng.';
        if (TODAY_STR && val > TODAY_STR) {
            return `Ngày trả không được lớn hơn ngày hôm nay (${formatDateVN(TODAY_STR)}).`;
        }

        if (selectPm && selectPm.value) {
            const opt      = selectPm.options[selectPm.selectedIndex];
            const ngayMuon = opt?.dataset?.ngayMuon || '';
            if (ngayMuon && val < ngayMuon) {
                return `Ngày trả không được nhỏ hơn ngày mượn (${formatDateVN(ngayMuon)}).`;
            }
        }
        return '';
    }

    function validateChiTietField() {
        const selectPm = byId('card_phieu_muon_id');
        if (!selectPm || !selectPm.value) return '';

        const hiddenIds = document.querySelectorAll('#bookDetailBody input[name="sach_id[]"]');
        if (hiddenIds.length === 0) {
            return 'Phiếu mượn này không có dữ liệu chi tiết sách để trả.';
        }

        const selects  = document.querySelectorAll('#bookDetailBody select[name="tinh_trang[]"]');
        let hasInvalid = false;
        selects.forEach((sel) => {
            if (!VALID_CONDITIONS.includes(sel.value)) {
                sel.classList.add('is-invalid');
                hasInvalid = true;
            } else {
                sel.classList.remove('is-invalid');
            }
        });
        return hasInvalid ? 'Tình trạng sách khi trả không hợp lệ.' : '';
    }

    // ============== CHI TIẾT SÁCH TRẢ ==============
    function renderReturnBooks(bookList, isDisabled = false, overrideTinhTrang = null) {
        const tbody = byId('bookDetailBody');
        if (!tbody) return;
        tbody.innerHTML = '';

        if (!Array.isArray(bookList) || bookList.length === 0) {
            const tr     = document.createElement('tr');
            const td     = document.createElement('td');
            td.colSpan   = 4;
            td.className = 'text-center text-muted py-3';
            td.textContent = (byId('card_phieu_muon_id')?.value)
                ? 'Phiếu mượn này chưa có dữ liệu sách.'
                : 'Vui lòng chọn phiếu mượn ở trên để hiển thị danh sách sách cần trả.';
            tr.appendChild(td);
            tbody.appendChild(tr);
            return;
        }

        bookList.forEach((item) => {
            const sachId    = parseInt(item.sach_id ?? 0, 10);
            const soLuong   = parseInt(item.so_luong ?? 0, 10);
            const isDeleted = parseInt(item.sach_deleted_at ?? 0, 10) === 1;
            const tt        = (overrideTinhTrang && overrideTinhTrang[String(sachId)] !== undefined)
                ? overrideTinhTrang[String(sachId)]
                : (item.tinh_trang || 'Bình thường');

            const tr       = document.createElement('tr');
            tr.dataset.qty = String(soLuong);

            const tdCode       = document.createElement('td');
            tdCode.className   = 'text-center text-secondary fw-semibold';
            tdCode.textContent = 'Sách' + String(sachId).padStart(3, '0');
            const hidden       = document.createElement('input');
            hidden.type        = 'hidden';
            hidden.name        = 'sach_id[]';
            hidden.value       = String(sachId);
            tdCode.appendChild(hidden);

            const tdName       = document.createElement('td');
            tdName.className   = 'fw-semibold';
            tdName.textContent = item.ten_sach || (`Sách #${sachId}`);
            if (isDeleted) {
                const badge       = document.createElement('span');
                badge.className   = 'badge bg-secondary-subtle text-secondary ms-1';
                badge.textContent = 'Đã xóa';
                tdName.appendChild(badge);
            }

            const tdQty          = document.createElement('td');
            tdQty.className      = 'text-center';
            const badgeQty       = document.createElement('span');
            badgeQty.className   = 'badge bg-primary';
            badgeQty.textContent = `${soLuong} quyển`;
            tdQty.appendChild(badgeQty);

            const tdStatus = document.createElement('td');
            const sel      = document.createElement('select');
            sel.name       = 'tinh_trang[]';
            sel.className  = 'form-select form-select-sm editable-field';
            sel.disabled   = isDisabled;
            VALID_CONDITIONS.forEach((cond) => {
                const opt       = document.createElement('option');
                opt.value       = cond;
                opt.textContent = cond;
                if (cond === tt) opt.selected = true;
                sel.appendChild(opt);
            });
            sel.addEventListener('change', () => {
                sel.classList.remove('is-invalid');
                clearFieldError('chi_tiet');
            });
            tdStatus.appendChild(sel);

            tr.appendChild(tdCode);
            tr.appendChild(tdName);
            tr.appendChild(tdQty);
            tr.appendChild(tdStatus);
            tbody.appendChild(tr);
        });
    }

    function onSelectPhieuMuon(autoFillBooks = false, clampValue = true, overrideTinhTrang = null) {
        const selectPm = byId('card_phieu_muon_id');
        const inputTra = byId('card_ngay_tra');
        const hint     = byId('ngay_tra_hint');
        if (!selectPm || !inputTra) return;

        const opt = selectPm.options[selectPm.selectedIndex];

        if (opt && opt.value) {
            const ngayMuon = opt.dataset.ngayMuon || '';
            if (ngayMuon) {
                if (clampValue) inputTra.min = ngayMuon;
                else inputTra.removeAttribute('min');
                if (hint) hint.textContent = `Từ ${formatDateVN(ngayMuon)} đến tối đa ${formatDateVN(TODAY_STR)}`;
            } else {
                inputTra.removeAttribute('min');
                if (hint) hint.textContent = `Tối đa là hôm nay (${formatDateVN(TODAY_STR)})`;
            }

            if (autoFillBooks) {
                const books = (currentMode === 'edit' && opt.value === currentOriginalPmId && currentOriginalList.length > 0)
                    ? currentOriginalList
                    : (PM_BOOKS_MAP[opt.value] || []);
                renderReturnBooks(books, false, overrideTinhTrang);
            }
        } else {
            inputTra.removeAttribute('min');
            if (hint) hint.textContent = `Tối đa là hôm nay (${formatDateVN(TODAY_STR)})`;
            if (autoFillBooks) renderReturnBooks([], false);
        }

        if (currentMode === 'add' || currentMode === 'edit') {
            clearFieldError('phieu_muon_id');
            clearFieldError('chi_tiet');
            if (inputTra.value) {
                const errDate = validateNgayTraField();
                if (errDate) setFieldError('ngay_tra', errDate);
                else clearFieldError('ngay_tra');
            }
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
        const warnBox    = byId('deleteWarningBox');
        const impactEl   = byId('deleteReturnImpact');
        const actionType = byId('card_action_type');
        const selectPm   = byId('card_phieu_muon_id');
        const inputTra   = byId('card_ngay_tra');
        const fields     = document.querySelectorAll('#itemActionCard .editable-field');

        if (!card || !header || !title || !actionType || !selectPm || !inputTra) return;

        clearAllErrors();
        currentMode     = mode;
        currentItem     = item;
        saveConfirmed   = false;
        deleteConfirmed = false;

        warnBox?.classList.add('d-none');
        btnSave?.classList.add('d-none');
        btnDelete?.classList.add('d-none');
        if (impactEl) impactEl.textContent = '';

        const hasOldKey = (k) => oldData && Object.prototype.hasOwnProperty.call(oldData, k);
        const oldTtMap  = buildTinhTrangMapFromOld(oldData);

        if (mode === 'add') {
            currentOriginalPmId = '';
            currentOriginalList = [];

            if (byId('card_id'))         byId('card_id').value         = '';
            if (byId('card_id_display')) byId('card_id_display').value = NEXT_CODE_STR;

            selectPm.value = hasOldKey('phieu_muon_id') ? String(oldData.phieu_muon_id ?? '') : '';
            inputTra.value = hasOldKey('ngay_tra') ? String(oldData.ngay_tra ?? '') : TODAY_STR;

            Array.from(selectPm.options).forEach((opt) => {
                if (opt.value) {
                    const unavailable = (opt.dataset.trangThai === 'Đã trả')
                        || (opt.dataset.hasReturn === '1')
                        || (opt.dataset.deleted === '1');
                    opt.hidden   = unavailable;
                    opt.disabled = unavailable;
                }
            });

            onSelectPhieuMuon(true, true, oldTtMap);

            title.innerHTML  = '<i class="bi bi-plus-circle me-1"></i> Tạo phiếu trả mới';
            card.className   = 'card border-success mb-4 shadow';
            header.className = 'card-header bg-success text-white d-flex align-items-center';
            actionType.value = 'add';
            fields.forEach((el) => { el.disabled = false; });

            if (btnSave) {
                btnSave.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Xác nhận trả sách';
                btnSave.className = 'btn btn-success';
            }
        } else if (item) {
            currentOriginalPmId = String(item.phieu_muon_id ?? '');
            currentOriginalList = Array.isArray(item.chi_tiet) ? item.chi_tiet : [];

            const pmIdVal = hasOldKey('phieu_muon_id') ? String(oldData.phieu_muon_id ?? '') : currentOriginalPmId;
            const ngayVal = hasOldKey('ngay_tra')
                ? String(oldData.ngay_tra ?? '')
                : String(item.ngay_tra || TODAY_STR).slice(0, 10);

            Array.from(selectPm.options).forEach((opt) => {
                if (!opt.value) return;
                if (mode === 'edit') {
                    const isCurrent   = (opt.value === currentOriginalPmId);
                    const unavailable = !isCurrent && (
                        opt.dataset.trangThai === 'Đã trả'
                        || opt.dataset.hasReturn === '1'
                        || opt.dataset.deleted === '1'
                    );
                    opt.hidden   = unavailable;
                    opt.disabled = unavailable;
                } else {
                    opt.hidden   = false;
                    opt.disabled = false;
                }
            });

            if (byId('card_id'))         byId('card_id').value         = String(item.id);
            if (byId('card_id_display')) byId('card_id_display').value = item.ma_phieu_tra || returnCode(item.id);
            selectPm.value = pmIdVal;
            inputTra.value = ngayVal;

            const isLocked = (mode === 'view' || mode === 'delete');
            onSelectPhieuMuon(false, mode === 'edit');

            let details = [];
            if (pmIdVal) {
                details = (pmIdVal === currentOriginalPmId && currentOriginalList.length > 0)
                    ? currentOriginalList
                    : (PM_BOOKS_MAP[pmIdVal] || []);
            }
            renderReturnBooks(details, isLocked, oldData ? oldTtMap : null);

            if (mode === 'view') {
                title.innerHTML  = '<i class="bi bi-eye me-1"></i> Chi tiết phiếu trả';
                card.className   = 'card border-info mb-4 shadow';
                header.className = 'card-header bg-info text-white d-flex align-items-center';
                actionType.value = 'view';
                document.querySelectorAll('#itemActionCard .editable-field').forEach((el) => { el.disabled = true; });
            } else if (mode === 'edit') {
                title.innerHTML  = '<i class="bi bi-pencil-square me-1"></i> Chỉnh sửa phiếu trả';
                card.className   = 'card border-warning mb-4 shadow';
                header.className = 'card-header bg-warning text-dark d-flex align-items-center';
                actionType.value = 'edit';
                document.querySelectorAll('#itemActionCard .editable-field').forEach((el) => { el.disabled = false; });

                if (btnSave) {
                    btnSave.innerHTML = '<i class="bi bi-save me-1"></i> Lưu thay đổi';
                    btnSave.className = 'btn btn-primary';
                }
            } else if (mode === 'delete') {
                title.innerHTML  = '<i class="bi bi-trash me-1"></i> Xác nhận xóa mềm phiếu trả';
                card.className   = 'card border-danger mb-4 shadow';
                header.className = 'card-header bg-danger text-white d-flex align-items-center';
                actionType.value = 'delete';
                document.querySelectorAll('#itemActionCard .editable-field').forEach((el) => { el.disabled = true; });

                if (impactEl) {
                    const deductCount = getReturnDeductCount(details);
                    const pmCode      = item.ma_phieu_muon || borrowCode(item.phieu_muon_id || '');
                    impactEl.textContent = `Khi xóa mềm, hệ thống sẽ trừ lại ${deductCount} quyển sách khỏi kho (không tính sách mất/hư hỏng nặng) và hoàn tác trạng thái phiếu mượn ${pmCode}.`;
                }

                warnBox?.classList.remove('d-none');
                btnDelete?.classList.remove('d-none');
            }
        }

        card.classList.remove('d-none');
        setTableDimmed(true);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function getReturnDeductCount(details) {
        let deductCount = 0;
        (Array.isArray(details) ? details : []).forEach((ct) => {
            if ((ct.tinh_trang || 'Bình thường') !== 'Mất / Hư hỏng nặng') {
                deductCount += parseInt(ct.so_luong ?? 0, 10);
            }
        });
        return deductCount;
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
        const selectPm   = byId('card_phieu_muon_id');
        const optPm      = selectPm?.options[selectPm.selectedIndex];
        const pmText     = optPm?.textContent?.trim().replace(/\s+/g, ' ') || '-';
        const ngayTraRaw = byId('card_ngay_tra')?.value.trim() || '';
        const hanTraRaw  = optPm?.dataset?.hanTra || '';
        const hanTraGocRaw  = optPm?.dataset?.hanTraGoc || '';
        const phatQuaHanVal = parseInt(optPm?.dataset?.phatQuaHanNgay || '0', 10) || 0;

        const rows         = document.querySelectorAll('#bookDetailBody tr[data-qty]');
        let totalQty       = 0;
        let restoredQty    = 0;
        let lostDamagedQty = 0;
        rows.forEach((tr) => {
            const qty = parseInt(tr.dataset.qty || '0', 10);
            const tt  = tr.querySelector('select[name="tinh_trang[]"]')?.value || 'Bình thường';
            totalQty += qty;
            if (tt === 'Mất / Hư hỏng nặng') lostDamagedQty += qty;
            else restoredQty += qty;
        });

        let bookSummary = `${totalQty} quyển (${rows.length} đầu sách)`;
        if (lostDamagedQty > 0) {
            bookSummary += ` — ${restoredQty} cộng kho, ${lostDamagedQty} mất/hư hỏng nặng`;
        }

        const header = byId('confirmSaveReturnHeader');
        const label  = byId('confirmSaveReturnLabel');
        const intro  = byId('confirmSaveReturnIntro');
        const btn    = byId('btnConfirmFinalSave');

        if (header) header.className = isAdd ? 'modal-header bg-success text-white' : 'modal-header bg-primary text-white';
        if (label) {
            label.innerHTML = isAdd
                ? '<i class="bi bi-plus-circle me-1"></i> Xác nhận tạo phiếu trả'
                : '<i class="bi bi-save me-1"></i> Xác nhận lưu thay đổi';
        }
        if (intro) {
            intro.textContent = isAdd
                ? 'Bạn có chắc chắn muốn lập phiếu trả sách với các thông tin sau?'
                : 'Bạn có chắc chắn muốn lưu các thay đổi cho phiếu trả này?';
        }
        if (btn) {
            btn.disabled  = false;
            btn.className = isAdd ? 'btn btn-success' : 'btn btn-primary';
            btn.innerHTML = isAdd
                ? '<i class="bi bi-check-lg me-1"></i> Đồng ý tạo'
                : '<i class="bi bi-check-lg me-1"></i> Đồng ý lưu';
        }

        byId('modal_save_ma_phieu_tra').textContent = code;
        byId('modal_save_phieu_muon').textContent   = pmText;
        byId('modal_save_ngay_tra').textContent     = formatDateVN(ngayTraRaw);
        byId('modal_save_so_sach').textContent      = bookSummary;

        const dueMeta = getDueMeta({
            has_han_tra: hanTraRaw !== '' ? 1 : 0,
            is_late: (hanTraRaw !== '' && ngayTraRaw !== '' && ngayTraRaw > hanTraRaw) ? 1 : 0,
            ngay_tra: ngayTraRaw,
            han_tra: hanTraRaw,
            han_tra_goc: hanTraGocRaw,
            phat_qua_han_ngay: phatQuaHanVal,
        });
        const dueEl   = byId('modal_save_tinh_trang_han');
        dueEl.textContent = dueMeta.text;
        dueEl.className   = 'badge ' + dueMeta.cls;

        openModal('confirmSaveReturnModal', isAdd ? `Xác nhận tạo phiếu trả ${code}?` : `Xác nhận cập nhật phiếu trả ${code}?`, () => {
            saveConfirmed = true;
            byId('returnActionForm')?.submit();
        });
    }

    function openDeleteModal() {
        const item = currentItem;
        if (!item) return;

        const code        = item.ma_phieu_tra || returnCode(item.id);
        const pmCode      = item.ma_phieu_muon || borrowCode(item.phieu_muon_id || '');
        const details     = Array.isArray(item.chi_tiet) ? item.chi_tiet : [];
        const deductCount = getReturnDeductCount(details);
        const bookQty     = parseInt(item.tong_sach_tra ?? 0, 10);
        const dueMeta = getDueMeta(item);

        byId('modal_del_ma_phieu_tra').textContent = code;
        byId('modal_del_phieu_muon').textContent   = pmCode;
        byId('modal_del_ho_ten').textContent       = item.ho_ten_nguoi_muon || 'Không rõ';
        byId('modal_del_ngay_tra').textContent     = formatDateVN(item.ngay_tra);
        byId('modal_del_so_sach').textContent      = `${bookQty} quyển`;

        const dueEl = byId('modal_del_tinh_trang_han');
        dueEl.textContent = dueMeta.text;
        dueEl.className   = 'badge ' + dueMeta.cls;

        const impactEl = byId('modal_del_impact');
        if (impactEl) {
            impactEl.textContent = `Tác động kho: Trừ lại ${deductCount} quyển sách khỏi kho (không tính sách mất/hư hỏng nặng) và hoàn tác trạng thái ${pmCode}.`;
        }

        const btn = byId('btnConfirmFinalDelete');
        if (btn) {
            btn.disabled  = false;
            btn.innerHTML = '<i class="bi bi-trash me-1"></i> Đồng ý thu hồi';
        }

        openModal('confirmDeleteReturnModal', `Xác nhận thu hồi phiếu trả ${code}?`, () => {
            deleteConfirmed = true;
            byId('returnActionForm')?.submit();
        });
    }

    // ============== AJAX LỌC & PHÂN TRANG ==============
    function buildFilterParams(page) {
        const params  = new URLSearchParams();
        const keyword = byId('filter_keyword')?.value.trim() || '';
        const ngayTra = byId('filter_ngay_tra')?.value.trim() || '';
        const limit   = parseInt(byId('filter_limit')?.value || '10', 10);

        if (keyword) params.set('keyword', keyword);
        if (ngayTra) params.set('ngay_tra', ngayTra);
        if (limit !== 10) params.set('limit', String(limit));
        if (page > 1) params.set('page', String(page));

        return params;
    }

    function renderTableRows(returns) {
        const tbody = byId('returnTableBody');
        if (!tbody) return;

        itemsMap = {};
        if (!Array.isArray(returns) || returns.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Không có dữ liệu phiếu trả phù hợp.</td></tr>';
            return;
        }

        tbody.innerHTML = returns.map((pt) => {
            const id           = parseInt(pt.id, 10);
            itemsMap[id]       = pt;
            const code         = pt.ma_phieu_tra || returnCode(id);
            const pmCode       = pt.ma_phieu_muon || borrowCode(pt.phieu_muon_id || '');
            const pmDelHtml    = parseInt(pt.pm_deleted ?? 0, 10) === 1
                ? ' <span class="badge bg-secondary-subtle text-secondary ms-1">Đã xóa</span>'
                : '';
            const sdtHtml      = pt.so_dien_thoai_nguoi_muon
                ? esc(pt.so_dien_thoai_nguoi_muon)
                : '<span class="text-muted">-</span>';
            const dueMeta      = getDueMeta(pt);

            return `
                <tr>
                    <td class="text-center text-nowrap fw-semibold text-secondary">${esc(code)}</td>
                    <td class="text-center text-nowrap fw-semibold text-primary">${esc(pmCode)}${pmDelHtml}</td>
                    <td class="fw-semibold">${esc(pt.ho_ten_nguoi_muon || 'Không rõ')}</td>
                    <td class="text-center text-nowrap">${sdtHtml}</td>
                    <td class="text-center text-nowrap">${esc(formatDateVN(pt.ngay_tra))}</td>
                    <td class="text-center"><span class="badge bg-secondary">${parseInt(pt.tong_sach_tra ?? 0, 10)} quyển</span></td>
                    <td class="text-center text-nowrap"><span class="badge ${dueMeta.cls}">${esc(dueMeta.text)}</span></td>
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
        const infoEl = byId('returnPaginationInfo');
        const navEl  = byId('returnPaginationNav');
        if (infoEl) {
            infoEl.innerHTML = `Hiển thị <b>${Number(p.showing)}</b> / <b>${Number(p.total_rows)}</b> phiếu trả (Trang ${Number(p.page)}/${Number(p.total_page)})`;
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

    async function fetchReturns(page = 1) {
        if (fetchController) fetchController.abort();
        fetchController = new AbortController();

        const params  = buildFilterParams(page);
        const qs      = params.toString();
        const spinner = byId('filterSpinner');
        const tbody   = byId('returnTableBody');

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
                showAjaxError(payload.message || 'Không thể tải danh sách phiếu trả.');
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

            byId('btnResetFilter')?.classList.toggle('d-none', baseParams.toString() === '');
        } catch (err) {
            if (err.name !== 'AbortError') showAjaxError('Có lỗi kết nối khi lọc dữ liệu phiếu trả.');
        } finally {
            spinner?.classList.add('d-none');
            if (tbody) tbody.style.opacity = '';
        }
    }

    // ============== GẮN SỰ KIỆN ==============
    document.addEventListener('click', (e) => {
        if (!(e.target instanceof Element)) return;

        const pageLink = e.target.closest('#returnPaginationNav a[data-page]');
        if (pageLink) {
            e.preventDefault();
            const li = pageLink.closest('.page-item');
            if (li?.classList.contains('disabled') || li?.classList.contains('active')) return;
            const target = parseInt(pageLink.dataset.page || '1', 10);
            fetchReturns(Number.isFinite(target) && target > 0 ? target : 1);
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
        const filterForm    = byId('returnFilterForm');
        const filterKeyword = byId('filter_keyword');
        const filterDate    = byId('filter_ngay_tra');
        const filterLimit   = byId('filter_limit');

        filterForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            fetchReturns(1);
        });
        filterDate?.addEventListener('change', () => fetchReturns(1));
        filterLimit?.addEventListener('change', () => fetchReturns(1));
        filterKeyword?.addEventListener('input', () => {
            clearTimeout(keywordTimer);
            keywordTimer = setTimeout(() => fetchReturns(1), 300);
        });

        byId('btnResetFilter')?.addEventListener('click', (e) => {
            e.preventDefault();
            clearTimeout(keywordTimer);
            if (filterKeyword) filterKeyword.value = '';
            if (filterDate) filterDate.value       = '';
            if (filterLimit) filterLimit.value     = '10';
            fetchReturns(1);
        });

        // Form hành động
        const form     = byId('returnActionForm');
        const selectPm = byId('card_phieu_muon_id');
        const inputTra = byId('card_ngay_tra');

        selectPm?.addEventListener('change', () => onSelectPhieuMuon(true, true));

        inputTra?.addEventListener('input', () => clearFieldError('ngay_tra'));
        inputTra?.addEventListener('change', () => {
            if (currentMode !== 'add' && currentMode !== 'edit') return;
            const msg = validateNgayTraField();
            if (msg) setFieldError('ngay_tra', msg);
            else clearFieldError('ngay_tra');
        });

        if (form) {
            bindConfirmButton('btnConfirmFinalSave', 'confirmSaveReturnModal', 'Đang lưu...', () => {
                saveConfirmed = true;
                form.submit();
            });
            bindConfirmButton('btnConfirmFinalDelete', 'confirmDeleteReturnModal', 'Đang thu hồi...', () => {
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
                const errPm     = validatePhieuMuonField();
                const errDate   = validateNgayTraField();
                const errDetail = validateChiTietField();

                if (errPm)     errors.phieu_muon_id = errPm;
                if (errDate)   errors.ngay_tra      = errDate;
                if (errDetail) errors.chi_tiet      = errDetail;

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
                phieu_muon_id: SERVER_FORM_OLD?.phieu_muon_id ?? '',
                ngay_tra: SERVER_FORM_OLD?.ngay_tra ?? '',
                chi_tiet: [],
            };
            openItemCard('edit', fallbackItem, SERVER_FORM_OLD);
            applyFieldErrors(SERVER_FORM_ERRORS);
        }
    });
})();