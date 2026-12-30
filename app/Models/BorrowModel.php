<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTime;
use RuntimeException;

class BorrowModel extends Model
{
    protected $table                  = 'phieu_muon';
    protected $primaryKey             = 'id';
    protected $useAutoIncrement       = true;
    protected $returnType             = 'array';
    protected $useSoftDeletes         = false;
    protected $useTimestamps          = false;
    protected $allowedFields          = ['ma_pm','user_id', 'ngay_muon', 'han_tra', 'ho_ten_nguoi_muon', 'so_dien_thoai_nguoi_muon', 'email_nguoi_muon', 'trang_thai', 'deleted_at'];
    protected bool $updateOnlyChanged = false;

    private array $formErrors                   = [];
    private bool $lastRestoreBlockedByDeletedBook = false;

    public function getFormErrors(): array
    {
        return $this->formErrors;
    }

    public function wasLastRestoreBlockedByDeletedBook(): bool
    {
        return $this->lastRestoreBlockedByDeletedBook;
    }

    private function isValidDate(string $date): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    private function applyFilters($builder, string $keyword, string $trangThai, string $today, int $deletedAt = 0): void
    {
        $builder->where('pm.deleted_at', $deletedAt);

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('pm.ho_ten_nguoi_muon', $keyword)
                ->orLike('pm.so_dien_thoai_nguoi_muon', $keyword)
                ->orLike('pm.email_nguoi_muon', $keyword);

            if (preg_match('/^PM0*(\d+)$/i', $keyword, $matches)) {
                $builder->orWhere('pm.id', (int) $matches[1]);
            }

            $builder->groupEnd();
        }

        if ($trangThai === 'Quá hạn') {
            $builder->groupStart()
                ->where('pm.trang_thai', 'Quá hạn')
                ->orGroupStart()
                    ->where('pm.trang_thai', 'Đang mượn')
                    ->where('pm.han_tra <', $today)
                ->groupEnd()
            ->groupEnd();
        } elseif ($trangThai === 'Đang mượn') {
            $builder->where('pm.trang_thai', 'Đang mượn')
                ->where('pm.han_tra >=', $today);
        } elseif ($trangThai === 'Đã trả') {
            $builder->where('pm.trang_thai', 'Đã trả');
        }
    }

    public function getBorrows(string $keyword, string $trangThai, string $today, int $limit, int $offset): array
    {
        $builder = $this->db->table('phieu_muon pm')
            ->select(
                'pm.id, pm.user_id, pm.ngay_muon, pm.han_tra, pm.ho_ten_nguoi_muon, '
                . 'pm.so_dien_thoai_nguoi_muon, pm.email_nguoi_muon, pm.trang_thai, pm.deleted_at, '
                . 'u.ho_ten AS ten_nhan_vien, COALESCE(SUM(ct.so_luong), 0) AS tong_so_sach'
            )
            ->join('users u', 'pm.user_id = u.id', 'left')
            ->join('chi_tiet_phieu_muon ct', 'ct.phieu_muon_id = pm.id', 'left')
            ->groupBy([
                'pm.id',
                'pm.user_id',
                'pm.ngay_muon',
                'pm.han_tra',
                'pm.ho_ten_nguoi_muon',
                'pm.so_dien_thoai_nguoi_muon',
                'pm.email_nguoi_muon',
                'pm.trang_thai',
                'pm.deleted_at',
                'u.ho_ten',
            ])
            ->orderBy('pm.id','ASC')
            ->limit($limit, $offset);

        $this->applyFilters($builder, $keyword, $trangThai, $today, 0);

        return $builder->get()->getResultArray();
    }

    public function countBorrows(string $keyword = '', string $trangThai = '', string $today = ''): int
    {
        if ($today === '') {
            $today = date('Y-m-d');
        }

        $builder = $this->db->table('phieu_muon pm');
        $this->applyFilters($builder, $keyword, $trangThai, $today, 0);

        return $builder->countAllResults();
    }

    public function getTrashedBorrows(string $keyword, string $trangThai, string $today, int $limit, int $offset): array
    {
        $hasUserSoftDelete = $this->db->fieldExists('deleted_at', 'users');
        $userDeletedSelect = $hasUserSoftDelete ? 'u.deleted_at AS user_deleted' : '0 AS user_deleted';

        $groupBy = [
            'pm.id',
            'pm.user_id',
            'pm.ngay_muon',
            'pm.han_tra',
            'pm.ho_ten_nguoi_muon',
            'pm.so_dien_thoai_nguoi_muon',
            'pm.email_nguoi_muon',
            'pm.trang_thai',
            'pm.deleted_at',
            'u.id',
            'u.ho_ten',
        ];
        if ($hasUserSoftDelete) {
            $groupBy[] = 'u.deleted_at';
        }

        $builder = $this->db->table('phieu_muon pm')
            ->select(
                'pm.id, pm.user_id, pm.ngay_muon, pm.han_tra, pm.ho_ten_nguoi_muon, '
                . 'pm.so_dien_thoai_nguoi_muon, pm.email_nguoi_muon, pm.trang_thai, pm.deleted_at, '
                . 'u.id AS user_exists_id, u.ho_ten AS ten_nhan_vien, ' . $userDeletedSelect . ', '
                . 'COALESCE(SUM(ct.so_luong), 0) AS tong_so_sach'
            )
            ->join('users u', 'pm.user_id = u.id', 'left')
            ->join('chi_tiet_phieu_muon ct', 'ct.phieu_muon_id = pm.id', 'left')
            ->groupBy($groupBy)
            ->orderBy('pm.id', 'DESC')
            ->limit($limit, $offset);

        $this->applyFilters($builder, $keyword, $trangThai, $today, 1);

        return $builder->get()->getResultArray();
    }

    public function countTrashedBorrows(string $keyword = '', string $trangThai = '', string $today = ''): int
    {
        if ($today === '') {
            $today = date('Y-m-d');
        }

        $builder = $this->db->table('phieu_muon pm');
        $this->applyFilters($builder, $keyword, $trangThai, $today, 1);

        return $builder->countAllResults();
    }

    public function getChiTietMap(array $pmIds, bool $includeBookMeta = false): array
    {
        if (empty($pmIds)) {
            return [];
        }

        $select = 'ct.phieu_muon_id, ct.sach_id, ct.so_luong, s.ten_sach, s.deleted_at AS sach_deleted_at';
        if ($includeBookMeta) {
            $select .= ', s.id AS sach_exists_id, s.so_luong AS sach_ton_kho, s.trang_thai AS sach_trang_thai';
        }

        $rows = $this->db->table('chi_tiet_phieu_muon ct')
            ->select($select)
            ->join('sach s', 'ct.sach_id = s.id', 'left')
            ->whereIn('ct.phieu_muon_id', array_map('intval', $pmIds))
            ->orderBy('ct.sach_id', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['phieu_muon_id']][] = $row;
        }

        return $map;
    }

    /**
     * Đếm số phiếu trả đang hoạt động liên kết với từng phiếu mượn
     */
    public function getReturnCountMap(array $pmIds): array
    {
        if (empty($pmIds) || !$this->db->tableExists('phieu_tra')) {
            return [];
        }

        $builder = $this->db->table('phieu_tra')
            ->select('phieu_muon_id, COUNT(*) AS so_phieu_tra')
            ->whereIn('phieu_muon_id', array_map('intval', $pmIds))
            ->groupBy('phieu_muon_id');

        if ($this->db->fieldExists('deleted_at', 'phieu_tra')) {
            $builder->where('deleted_at', 0);
        }

        $rows = $builder->get()->getResultArray();
        $map  = [];

        foreach ($rows as $row) {
            $map[(int) $row['phieu_muon_id']] = (int) $row['so_phieu_tra'];
        }

        return $map;
    }

    /**
     * Đếm toàn bộ phiếu trả liên kết (tổng, đang hoạt động, đã thu hồi) theo từng phiếu mượn
     */
    public function getAllReturnCountsMap(array $pmIds): array
    {
        if (empty($pmIds) || !$this->db->tableExists('phieu_tra')) {
            return [];
        }

        $hasSoftDelete = $this->db->fieldExists('deleted_at', 'phieu_tra');
        $activeExpr    = $hasSoftDelete
            ? 'SUM(CASE WHEN deleted_at = 0 THEN 1 ELSE 0 END) AS active_returns'
            : 'COUNT(*) AS active_returns';
        $trashExpr     = $hasSoftDelete
            ? 'SUM(CASE WHEN deleted_at = 1 THEN 1 ELSE 0 END) AS trash_returns'
            : '0 AS trash_returns';

        $rows = $this->db->table('phieu_tra')
            ->select('phieu_muon_id, COUNT(*) AS total_returns', false)
            ->select($activeExpr, false)
            ->select($trashExpr, false)
            ->whereIn('phieu_muon_id', array_map('intval', $pmIds))
            ->groupBy('phieu_muon_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['phieu_muon_id']] = [
                'total'  => (int) $row['total_returns'],
                'active' => (int) $row['active_returns'],
                'trash'  => (int) $row['trash_returns'],
            ];
        }

        return $map;
    }

    public function countAllReturnsByBorrow(int $borrowId): array
    {
        $map = $this->getAllReturnCountsMap([$borrowId]);
        return $map[$borrowId] ?? ['total' => 0, 'active' => 0, 'trash' => 0];
    }

    // Lấy ngày trả nhỏ nhất của các phiếu trả đang hoạt động theo từng phiếu mượn
    public function getMinReturnDateMap(array $pmIds): array
    {
        if (empty($pmIds) || !$this->db->tableExists('phieu_tra')) {
            return [];
        }

        $builder = $this->db->table('phieu_tra')
            ->select('phieu_muon_id, MIN(ngay_tra) AS min_ngay_tra')
            ->whereIn('phieu_muon_id', array_map('intval', $pmIds))
            ->groupBy('phieu_muon_id');

        if ($this->db->fieldExists('deleted_at', 'phieu_tra')) {
            $builder->where('deleted_at', 0);
        }

        $rows = $builder->get()->getResultArray();
        $map  = [];
        foreach ($rows as $row) {
            if (!empty($row['min_ngay_tra'])) {
                $map[(int) $row['phieu_muon_id']] = substr((string) $row['min_ngay_tra'], 0, 10);
            }
        }

        return $map;
    }

    public function getAllUsers(): array
    {
        $builder = $this->db->table('users')
            ->select('id, ho_ten')
            ->orderBy('id', 'ASC');

        if ($this->db->fieldExists('deleted_at', 'users')) {
            $builder->where('deleted_at', 0);
        }

        return $builder->get()->getResultArray();
    }

    public function getAllBooks(): array
    {
        return $this->db->table('sach')
            ->select('id, ten_sach, so_luong, trang_thai')
            ->where('deleted_at', 0)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getNextCode(): string
    {
        $maxRow = $this->db->table($this->table)
            ->selectMax('id')
            ->get()
            ->getRowArray();
        $nextId = (int) ($maxRow['id'] ?? 0) + 1;

        $query = $this->db->query(
            "SELECT AUTO_INCREMENT FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'phieu_muon'"
        );
        $row  = $query->getRowArray();
        $aiId = (int) ($row['AUTO_INCREMENT'] ?? 0);

        if ($aiId > $nextId) {
            $nextId = $aiId;
        }

        if ($this->db->fieldExists('ma_pm', $this->table)) {
            while (
                $this->db->table($this->table)
                    ->where('ma_pm', sprintf('PM%03d', $nextId))
                    ->countAllResults() > 0
            ) {
                $nextId++;
            }
        }

        return sprintf('PM%03d', $nextId);
    }

    // Thêm mới hoặc cập nhật phiếu mượn
    public function saveBorrow(string $actionType, int $id, array $postData, string $today): string
    {
        $this->formErrors = [];

        $oldPm       = null;
        $oldDetails  = [];
        $hasReturn   = 0;
        $isLockedRow = false;
        $minNgayTra  = '';

        if ($actionType === 'edit') {
            $oldPm = $this->where('deleted_at', 0)->find($id);
            if (!$oldPm) {
                throw new RuntimeException('Không tìm thấy phiếu mượn cần chỉnh sửa (hoặc đã bị xóa mềm)!');
            }

            $returnMap   = $this->getReturnCountMap([$id]);
            $hasReturn   = $returnMap[$id] ?? 0;
            $isLockedRow = ($oldPm['trang_thai'] === 'Đã trả' || $hasReturn > 0);

            if ($hasReturn > 0) {
                $minReturnMap = $this->getMinReturnDateMap([$id]);
                $minNgayTra   = $minReturnMap[$id] ?? '';
            }

            if (!$isLockedRow) {
                $rowsCt = $this->db->table('chi_tiet_phieu_muon')
                    ->select('sach_id, so_luong')
                    ->where('phieu_muon_id', $id)
                    ->get()
                    ->getResultArray();

                foreach ($rowsCt as $ct) {
                    $sId              = (int) $ct['sach_id'];
                    $oldDetails[$sId] = ($oldDetails[$sId] ?? 0) + (int) $ct['so_luong'];
                }
            }
        }

        $userId    = (int) ($postData['user_id'] ?? 0);
        $ngayMuon  = trim((string) ($postData['ngay_muon'] ?? ''));
        $hanTra    = trim((string) ($postData['han_tra'] ?? ''));
        $hoTenNm   = trim((string) ($postData['ho_ten_nguoi_muon'] ?? ''));
        $sdtNm     = trim((string) ($postData['so_dien_thoai_nguoi_muon'] ?? ''));
        $emailNm   = mb_strtolower(trim((string) ($postData['email_nguoi_muon'] ?? '')), 'UTF-8');
        $trangThai = trim((string) ($postData['trang_thai'] ?? 'Đang mượn'));

        // 1. Nhân viên lập phiếu
        if ($userId <= 0) {
            $this->formErrors['user_id'] = 'Vui lòng chọn nhân viên lập phiếu.';
        } else {
            $userHasSoftDelete = $this->db->fieldExists('deleted_at', 'users');
            $userSelect        = $userHasSoftDelete ? 'id, deleted_at' : 'id';
            $userRow           = $this->db->table('users')
                ->select($userSelect)
                ->where('id', $userId)
                ->get()
                ->getRowArray();

            if (!$userRow) {
                $this->formErrors['user_id'] = 'Nhân viên lập phiếu không tồn tại trong hệ thống.';
            } elseif ($userHasSoftDelete && (int) ($userRow['deleted_at'] ?? 0) === 1) {
                $isSameOldUser = ($actionType === 'edit' && (int) ($oldPm['user_id'] ?? 0) === $userId);
                if (!$isSameOldUser) {
                    $this->formErrors['user_id'] = 'Nhân viên này đã bị xóa mềm, không thể chọn cho phiếu mượn.';
                }
            }
        }

        // 2. Thông tin người mượn
        if ($hoTenNm === '') {
            $this->formErrors['ho_ten_nguoi_muon'] = 'Vui lòng nhập họ tên người mượn.';
        }

        if ($sdtNm !== '' && !preg_match('/^[0-9]{9,10}$/', $sdtNm)) {
            $this->formErrors['so_dien_thoai_nguoi_muon'] = 'Số điện thoại người mượn chỉ gồm chữ số (từ 9 đến 10 số).';
        }

        if ($emailNm !== '' && !filter_var($emailNm, FILTER_VALIDATE_EMAIL)) {
            $this->formErrors['email_nguoi_muon'] = 'Định dạng email người mượn không hợp lệ.';
        }

        // 3. Ngày mượn & Hạn trả
        $validNgayMuon = false;
        if ($ngayMuon === '') {
            $this->formErrors['ngay_muon'] = 'Vui lòng chọn ngày mượn.';
        } elseif (!$this->isValidDate($ngayMuon)) {
            $this->formErrors['ngay_muon'] = 'Ngày mượn không đúng định dạng (YYYY-MM-DD).';
        } elseif ($ngayMuon > $today) {
            $this->formErrors['ngay_muon'] = 'Ngày mượn không được lớn hơn ngày hôm nay (' . date('d/m/Y', strtotime($today)) . ').';
        } elseif ($minNgayTra !== '' && $ngayMuon > $minNgayTra) {
            $this->formErrors['ngay_muon'] = 'Ngày mượn không được lớn hơn ngày trả trên phiếu trả liên kết (' . date('d/m/Y', strtotime($minNgayTra)) . ').';
        } else {
            $validNgayMuon = true;
        }

        if ($hanTra === '') {
            $this->formErrors['han_tra'] = 'Vui lòng chọn hạn trả.';
        } elseif (!$this->isValidDate($hanTra)) {
            $this->formErrors['han_tra'] = 'Hạn trả không đúng định dạng (YYYY-MM-DD).';
        } elseif ($validNgayMuon) {
            if ($hanTra < $ngayMuon) {
                $this->formErrors['han_tra'] = 'Hạn trả không được nhỏ hơn ngày mượn (' . date('d/m/Y', strtotime($ngayMuon)) . ').';
            } else {
                $dMuon  = new DateTime($ngayMuon);
                $dTra   = new DateTime($hanTra);
                $soNgay = (int) $dMuon->diff($dTra)->days;
                if ($soNgay > 60) {
                    $this->formErrors['han_tra'] = 'Thời hạn mượn tối đa là 60 ngày kể từ ngày mượn (bạn đang chọn ' . $soNgay . ' ngày).';
                }
            }
        }

        // 4. Phiếu đã trả / đã có phiếu trả: chỉ cập nhật thông tin chung, giữ nguyên chi tiết sách & tồn kho
        if ($actionType === 'edit' && $isLockedRow) {
            if (!empty($this->formErrors)) {
                throw new RuntimeException('Vui lòng kiểm tra lại thông tin phiếu mượn.');
            }

            $payload = [
                'user_id'                  => $userId,
                'ngay_muon'                => $ngayMuon,
                'han_tra'                  => $hanTra,
                'ho_ten_nguoi_muon'        => $hoTenNm,
                'so_dien_thoai_nguoi_muon' => ($sdtNm !== '') ? $sdtNm : null,
                'email_nguoi_muon'         => ($emailNm !== '') ? $emailNm : null,
                'trang_thai'               => 'Đã trả',
            ];

            if ($this->update($id, $payload) === false) {
                throw new RuntimeException('Không thể cập nhật thông tin phiếu mượn!');
            }

            return sprintf('PM%03d', $id);
        }

        // 5. Trạng thái
        if ($actionType === 'edit') {
            if (!in_array($trangThai, ['Đang mượn', 'Quá hạn', 'Đã trả'], true)) {
                $this->formErrors['trang_thai'] = 'Trạng thái phiếu mượn không hợp lệ.';
                $validStatus = 'Đang mượn';
            } else {
                $validStatus = $trangThai;
            }
        } else {
            if ($trangThai === 'Đã trả') {
                $this->formErrors['trang_thai'] = 'Không thể chọn trạng thái Đã trả khi tạo phiếu mượn mới.';
            }
            $validStatus = ($validNgayMuon && $this->isValidDate($hanTra) && $hanTra < $today)
                ? 'Quá hạn'
                : 'Đang mượn';
        }

        // 6. Chi tiết sách mượn
        $sachIds    = is_array($postData['sach_id'] ?? null) ? array_values($postData['sach_id']) : [];
        $soLuongs   = is_array($postData['so_luong'] ?? null) ? array_values($postData['so_luong']) : [];
        $chiTietMoi = [];

        if (empty($sachIds) || count($sachIds) !== count($soLuongs)) {
            $this->formErrors['chi_tiet'] = 'Danh sách sách mượn không hợp lệ.';
        } else {
            for ($i = 0, $n = count($sachIds); $i < $n; $i++) {
                $rawBookId = trim((string) ($sachIds[$i] ?? ''));
                $rawQty    = trim((string) ($soLuongs[$i] ?? ''));
                $rowNum    = $i + 1;

                if ($rawBookId === '' || !ctype_digit($rawBookId) || (int) $rawBookId <= 0) {
                    $this->formErrors['chi_tiet'] = 'Dòng ' . $rowNum . ': Vui lòng chọn đầu sách hợp lệ.';
                    break;
                }

                $qtyVal = filter_var($rawQty, FILTER_VALIDATE_INT);
                if ($qtyVal === false || $qtyVal <= 0) {
                    $this->formErrors['chi_tiet'] = 'Dòng ' . $rowNum . ': Số lượng mượn phải là số nguyên lớn hơn 0.';
                    break;
                }

                $sId              = (int) $rawBookId;
                $chiTietMoi[$sId] = ($chiTietMoi[$sId] ?? 0) + $qtyVal;
            }

            if (!isset($this->formErrors['chi_tiet']) && empty($chiTietMoi)) {
                $this->formErrors['chi_tiet'] = 'Vui lòng chọn ít nhất 1 quyển sách với số lượng lớn hơn 0.';
            }
        }

        // Kiểm tra tồn kho & trạng thái từng đầu sách
        if (!isset($this->formErrors['chi_tiet']) && !empty($chiTietMoi)) {
            foreach ($chiTietMoi as $sId => $slMuon) {
                $sachInfo = $this->db->table('sach')
                    ->select('ten_sach, so_luong, trang_thai, deleted_at')
                    ->where('id', $sId)
                    ->get()
                    ->getRowArray();

                if (!$sachInfo) {
                    $this->formErrors['chi_tiet'] = 'Có đầu sách không tồn tại trong hệ thống.';
                    break;
                }

                $slDaGiu = $oldDetails[$sId] ?? 0;

                if ((int) ($sachInfo['deleted_at'] ?? 0) === 1 && $slDaGiu === 0) {
                    $this->formErrors['chi_tiet'] = 'Sách đã bị xóa mềm, không thể thêm vào phiếu mượn.';
                    break;
                }

                if ($validStatus !== 'Đã trả') {
                    if ($sachInfo['trang_thai'] === 'Sách hỏng' && $slMuon > $slDaGiu) {
                        $this->formErrors['chi_tiet'] = 'Sách hiện đang báo hỏng, không thể cho mượn thêm.';
                        break;
                    }

                    $khaDung = (int) $sachInfo['so_luong'] + $slDaGiu;
                    if ($slMuon > $khaDung) {
                        $this->formErrors['chi_tiet'] = 'Sách chỉ còn ' . $khaDung . ' quyển khả dụng.';
                        break;
                    }
                }
            }
        }

        if (!empty($this->formErrors)) {
            throw new RuntimeException('Vui lòng kiểm tra lại thông tin phiếu mượn.');
        }

        $payload = [
            'user_id'                  => $userId,
            'ngay_muon'                => $ngayMuon,
            'han_tra'                  => $hanTra,
            'ho_ten_nguoi_muon'        => $hoTenNm,
            'so_dien_thoai_nguoi_muon' => ($sdtNm !== '') ? $sdtNm : null,
            'email_nguoi_muon'         => ($emailNm !== '') ? $emailNm : null,
            'trang_thai'               => $validStatus,
        ];

        $generatedCode = null;
        if ($actionType === 'add' && $this->db->fieldExists('ma_pm', $this->table)) {
            $generatedCode    = $this->getNextCode();
            $payload['ma_pm'] = $generatedCode;
        }

        $this->db->transBegin();

        try {
            if ($actionType === 'add') {
                $payload['ma_pm']      = 'TMP' . bin2hex(random_bytes(5));
                $payload['deleted_at'] = 0;

                if ($this->insert($payload) === false) {
                    $dbErr  = $this->db->error();
                    $errMsg = trim((string) ($dbErr['message'] ?? ''));
                    if ($errMsg === '' && !empty($this->errors())) {
                        $errMsg = implode('; ', $this->errors());
                    }
                    throw new RuntimeException(
                        'Không thể tạo phiếu mượn mới!' . ($errMsg !== '' ? ' (' . $errMsg . ')' : '')
                    );
                }

                $pmId = (int) $this->getInsertID();
                if ($pmId <= 0) {
                    throw new RuntimeException('Không lấy được ID phiếu mượn vừa tạo!');
                }

                if ($this->db->table($this->table)->where('id', $pmId)->update(['ma_pm' => sprintf('PM%03d', $pmId)]) === false) {
                    $errMsg = trim((string) ($this->db->error()['message'] ?? ''));
                    throw new RuntimeException(
                        'Không thể cập nhật mã phiếu mượn!' . ($errMsg !== '' ? ' (' . $errMsg . ')' : '')
                    );
                }
            } else {
                // Hoàn trả số lượng sách cũ vào kho trước khi cập nhật chi tiết mới
                foreach ($oldDetails as $sId => $slCu) {
                    $sCur = $this->db->table('sach')->where('id', $sId)->get()->getRowArray();
                    if ($sCur) {
                        $newSl = (int) $sCur['so_luong'] + $slCu;
                        $newSt = ($sCur['trang_thai'] !== 'Sách hỏng')
                            ? (($newSl > 0) ? 'Sẵn sàng' : 'Tạm hết')
                            : 'Sách hỏng';
                        $this->db->table('sach')->where('id', $sId)->update([
                            'so_luong'   => $newSl,
                            'trang_thai' => $newSt,
                        ]);
                    }
                }

                if ($this->update($id, $payload) === false) {
                    throw new RuntimeException('Không thể cập nhật thông tin phiếu mượn!');
                }
                $this->db->table('chi_tiet_phieu_muon')->where('phieu_muon_id', $id)->delete();
                $pmId = $id;
            }

            // Lưu chi tiết mới và trừ tồn kho (nếu chưa trả)
            foreach ($chiTietMoi as $sId => $slMuon) {
                $this->db->table('chi_tiet_phieu_muon')->insert([
                    'phieu_muon_id' => $pmId,
                    'sach_id'       => $sId,
                    'so_luong'      => $slMuon,
                ]);

                if ($validStatus !== 'Đã trả') {
                    $sCur = $this->db->table('sach')->where('id', $sId)->get()->getRowArray();
                    if ($sCur) {
                        $conLai = max(0, (int) $sCur['so_luong'] - $slMuon);
                        $stSach = ($sCur['trang_thai'] !== 'Sách hỏng')
                            ? (($conLai <= 0) ? 'Tạm hết' : 'Sẵn sàng')
                            : 'Sách hỏng';

                        $this->db->table('sach')->where('id', $sId)->update([
                            'so_luong'   => $conLai,
                            'trang_thai' => $stSach,
                        ]);
                    }
                }
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new RuntimeException('Không thể lưu dữ liệu phiếu mượn vào cơ sở dữ liệu!');
            }

            $this->db->transCommit();

            return $generatedCode ?? sprintf('PM%03d', $pmId);
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Xóa mềm phiếu mượn (deleted_at: 0 -> 1, giữ nguyên chi_tiet_phieu_muon để có thể khôi phục)
     */
    public function softDeleteBorrow(int $id): array
    {
        $this->db->transBegin();

        try {
            $pm = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 0)
                ->get()
                ->getRowArray();

            if (!$pm) {
                $this->db->transRollback();
                throw new RuntimeException('Phiếu mượn không tồn tại hoặc đã bị thu hồi!');
            }

            // Cập nhật cờ trước để khóa dòng, chống hoàn kho trùng khi thao tác đồng thời
            $updated = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 0)
                ->update(['deleted_at' => 1]);

            if (!$updated || $this->db->affectedRows() <= 0) {
                $this->db->transRollback();
                throw new RuntimeException('Phiếu mượn không tồn tại hoặc đã bị thu hồi trước đó!');
            }

            $returnMap         = $this->getReturnCountMap([$id]);
            $hasReturn         = $returnMap[$id] ?? 0;
            $shouldRefundStock = ($pm['trang_thai'] !== 'Đã trả' && $hasReturn === 0);
            $refundedQty       = 0;

            if ($shouldRefundStock) {
                $ctRows = $this->db->table('chi_tiet_phieu_muon')
                    ->select('sach_id, so_luong')
                    ->where('phieu_muon_id', $id)
                    ->get()
                    ->getResultArray();

                foreach ($ctRows as $ct) {
                    $sId   = (int) $ct['sach_id'];
                    $slTra = (int) $ct['so_luong'];
                    $sCur  = $this->db->table('sach')->where('id', $sId)->get()->getRowArray();

                    if ($sCur) {
                        $newSl = (int) $sCur['so_luong'] + $slTra;
                        $newSt = ($sCur['trang_thai'] !== 'Sách hỏng')
                            ? (($newSl > 0) ? 'Sẵn sàng' : 'Tạm hết')
                            : 'Sách hỏng';

                        $this->db->table('sach')->where('id', $sId)->update([
                            'so_luong'   => $newSl,
                            'trang_thai' => $newSt,
                        ]);
                        $refundedQty += $slTra;
                    }
                }
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new RuntimeException('Không thể thu hồi phiếu mượn này!');
            }

            $this->db->transCommit();

            return [
                'code'         => sprintf('PM%03d', $id),
                'refunded_qty' => $refundedQty,
                'has_return'   => $hasReturn,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Khôi phục phiếu mượn (deleted_at: 1 -> 0)
     * Nếu phiếu chưa trả và chưa có phiếu trả hoạt động liên kết thì kiểm tra & trừ lại tồn kho
     */
    public function restoreBorrow(int $id): array
    {
        $this->lastRestoreBlockedByDeletedBook = false;
        $this->db->transBegin();

        try {
            $pm = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 1)
                ->get()
                ->getRowArray();

            if (!$pm) {
                $this->db->transRollback();
                throw new RuntimeException('Không tìm thấy phiếu mượn trong danh sách đã thu hồi!');
            }

            // Cập nhật cờ trước để khóa dòng, chống trừ kho trùng khi thao tác đồng thời
            $updated = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 1)
                ->update(['deleted_at' => 0]);

            if (!$updated || $this->db->affectedRows() <= 0) {
                $this->db->transRollback();
                throw new RuntimeException('Phiếu mượn này đã được khôi phục hoặc không thể cập nhật!');
            }

            $returnMap         = $this->getReturnCountMap([$id]);
            $hasActiveReturn   = $returnMap[$id] ?? 0;
            $shouldDeductStock = ($pm['trang_thai'] !== 'Đã trả' && $hasActiveReturn === 0);
            $deductedQty       = 0;
            $warnings          = [];

            $ctRows = $this->db->table('chi_tiet_phieu_muon')
                ->select('sach_id, so_luong')
                ->where('phieu_muon_id', $id)
                ->get()
                ->getResultArray();

            $neededByBook = [];
            foreach ($ctRows as $ct) {
                $sId = (int) $ct['sach_id'];
                $qty = (int) $ct['so_luong'];
                if ($sId > 0 && $qty > 0) {
                    $neededByBook[$sId] = ($neededByBook[$sId] ?? 0) + $qty;
                }
            }

            if ($shouldDeductStock) {
                $blockers = [];
                $bookRows = [];

                foreach ($neededByBook as $sId => $slMuon) {
                    $sCur = $this->db->table('sach')
                        ->select('id, ten_sach, so_luong, trang_thai, deleted_at')
                        ->where('id', $sId)
                        ->get()
                        ->getRowArray();

                    if (!$sCur) {
                        $blockers[] = 'đầu sách #' . $sId . ' không còn tồn tại';
                        continue;
                    }

                    $bookName = (string) ($sCur['ten_sach'] ?? ('Sách #' . $sId));
                    if ((int) ($sCur['deleted_at'] ?? 0) === 1) {
                        $this->lastRestoreBlockedByDeletedBook = true;
                        $blockers[] = 'sách "' . $bookName . '" đang ở trạng thái đã thu hồi';
                    }
                    if (($sCur['trang_thai'] ?? '') === 'Sách hỏng') {
                        $blockers[] = 'sách "' . $bookName . '" đang báo hỏng';
                    }
                    if ((int) $sCur['so_luong'] < $slMuon) {
                        $blockers[] = 'sách "' . $bookName . '" chỉ còn ' . (int) $sCur['so_luong'] . '/' . $slMuon . ' quyển khả dụng';
                    }

                    $bookRows[$sId] = $sCur;
                }

                if (!empty($blockers)) {
                    $this->db->transRollback();
                    throw new RuntimeException(
                        'Không thể khôi phục phiếu mượn ' . sprintf('PM%03d', $id) . ' vì: ' . implode('; ', $blockers) . '.'
                    );
                }

                foreach ($neededByBook as $sId => $slMuon) {
                    $sCur  = $bookRows[$sId];
                    $newSl = (int) $sCur['so_luong'] - $slMuon;
                    $newSt = ($sCur['trang_thai'] !== 'Sách hỏng')
                        ? (($newSl <= 0) ? 'Tạm hết' : 'Sẵn sàng')
                        : 'Sách hỏng';

                    $this->db->table('sach')->where('id', $sId)->update([
                        'so_luong'   => $newSl,
                        'trang_thai' => $newSt,
                    ]);
                    $deductedQty += $slMuon;
                }
            } elseif (!empty($neededByBook)) {
                $deletedBooks = [];
                foreach (array_keys($neededByBook) as $sId) {
                    $sCur = $this->db->table('sach')
                        ->select('ten_sach, deleted_at')
                        ->where('id', $sId)
                        ->get()
                        ->getRowArray();

                    if (!$sCur) {
                        $deletedBooks[] = 'Sách #' . $sId . ' (không tồn tại)';
                    } elseif ((int) ($sCur['deleted_at'] ?? 0) === 1) {
                        $deletedBooks[] = (string) ($sCur['ten_sach'] ?? ('Sách #' . $sId));
                    }
                }
                if (!empty($deletedBooks)) {
                    $warnings[] = 'sách đã thu hồi/không tồn tại (' . implode(', ', $deletedBooks) . ')';
                }
            }

            // Cảnh báo nếu nhân viên lập phiếu đang bị thu hồi hoặc không còn tồn tại
            $userId            = (int) ($pm['user_id'] ?? 0);
            $userHasSoftDelete = $this->db->fieldExists('deleted_at', 'users');
            if ($userId > 0) {
                $userRow = $this->db->table('users')
                    ->select($userHasSoftDelete ? 'id, ho_ten, deleted_at' : 'id, ho_ten')
                    ->where('id', $userId)
                    ->get()
                    ->getRowArray();

                if (!$userRow) {
                    $warnings[] = 'nhân viên lập phiếu không còn tồn tại';
                } elseif ($userHasSoftDelete && (int) ($userRow['deleted_at'] ?? 0) === 1) {
                    $warnings[] = 'nhân viên lập phiếu (' . ($userRow['ho_ten'] ?? ('NV' . $userId)) . ') đang ở trạng thái đã thu hồi';
                }
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new RuntimeException('Không thể khôi phục phiếu mượn này!');
            }

            $this->db->transCommit();

            return [
                'code'         => sprintf('PM%03d', $id),
                'deducted_qty' => $deductedQty,
                'has_return'   => $hasActiveReturn,
                'warnings'     => $warnings,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    
    // Xóa hẳn phiếu mượn đang thu hồi (chặn nếu đã có phiếu trả, gia hạn hoặc phiếu phạt liên kết)

    public function forceDeleteBorrow(int $id): bool
    {
        $this->db->transBegin();

        try {
            $row = $this->db->table($this->table)
                ->select('id')
                ->where('id', $id)
                ->where('deleted_at', 1)
                ->get()
                ->getRowArray();

            if (!$row) {
                $this->db->transRollback();
                return false;
            }

            $returnCounts = $this->countAllReturnsByBorrow($id);
            if ($returnCounts['total'] > 0) {
                $this->db->transRollback();
                return false;
            }

            if (
                $this->db->tableExists('gia_han_phieu_muon')
                && $this->db->table('gia_han_phieu_muon')->where('phieu_muon_id', $id)->countAllResults() > 0
            ) {
                $this->db->transRollback();
                return false;
            }

            if (
                $this->db->tableExists('phieu_phat')
                && $this->db->table('phieu_phat')->where('phieu_muon_id', $id)->countAllResults() > 0
            ) {
                $this->db->transRollback();
                return false;
            }

            $this->db->table('chi_tiet_phieu_muon')->where('phieu_muon_id', $id)->delete();

            $deleted = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 1)
                ->delete();

            if (!$deleted || $this->db->affectedRows() <= 0 || $this->db->transStatus() === false) {
                $this->db->transRollback();
                return false;
            }

            $this->db->transCommit();
            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}