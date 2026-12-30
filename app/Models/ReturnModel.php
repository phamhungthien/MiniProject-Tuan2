<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTime;
use RuntimeException;

class ReturnModel extends Model
{
    protected $table                  = 'phieu_tra';
    protected $primaryKey             = 'id';
    protected $useAutoIncrement       = true;
    protected $returnType             = 'array';
    protected $useSoftDeletes         = false;
    protected $useTimestamps          = false;
    protected $allowedFields          = ['ma_pt','phieu_muon_id', 'ngay_tra', 'deleted_at'];
    protected bool $updateOnlyChanged = false;

    private const VALID_CONDITIONS = [
        'Bình thường',
        'Hư hỏng nhẹ',
        'Mất / Hư hỏng nặng',
    ];

    private bool $lastRestoreBlockedByDeletedBorrow = false;

    public function wasLastRestoreBlockedByDeletedBorrow(): bool
    {
        return $this->lastRestoreBlockedByDeletedBorrow;
    }

    private function isValidDate(string $date): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    private function applyFilters($builder, string $keyword, string $ngayLoc, int $deletedAt = 0): void
    {
        $builder->where('pt.deleted_at', $deletedAt);

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('pm.ho_ten_nguoi_muon', $keyword)
                ->orLike('pm.so_dien_thoai_nguoi_muon', $keyword);

            if (preg_match('/^PT0*(\d+)$/i', $keyword, $matches)) {
                $builder->orWhere('pt.id', (int) $matches[1]);
            }
            if (preg_match('/^PM0*(\d+)$/i', $keyword, $matches)) {
                $builder->orWhere('pt.phieu_muon_id', (int) $matches[1]);
            }

            $builder->groupEnd();
        }

        if ($ngayLoc !== '') {
            $builder->where('pt.ngay_tra', $ngayLoc);
        }
    }

    // Lấy danh sách phiếu trả đang hoạt động
    public function getReturns(string $keyword, string $ngayLoc, int $limit, int $offset): array
    {
        $hasPmDeleted = $this->db->fieldExists('deleted_at', 'phieu_muon');
        $selectCols   = 'pt.id, pt.phieu_muon_id, pt.ngay_tra, pt.deleted_at, '
            . 'pm.ho_ten_nguoi_muon, pm.so_dien_thoai_nguoi_muon, pm.ngay_muon, pm.han_tra, '
            . 'COALESCE(SUM(ct.so_luong), 0) AS tong_sach_tra';

        
        $hasPhieuPhat = $this->db->tableExists('phieu_phat');
        $hasGiaHan    = $this->db->tableExists('gia_han_phieu_muon');

        $overdueFineSelect = $hasPhieuPhat
            ? '(SELECT COALESCE(SUM(pp.so_ngay_qua_han), 0) FROM phieu_phat pp'
            . ' WHERE pp.phieu_muon_id = pt.phieu_muon_id'
            . " AND pp.loai_phat = 'Quá hạn' AND pp.deleted_at = 0) AS phat_qua_han_ngay"
            : '0 AS phat_qua_han_ngay';

        $origDueSelect = $hasGiaHan
            ? '(SELECT gh.han_tra_cu FROM gia_han_phieu_muon gh'
            . ' WHERE gh.phieu_muon_id = pt.phieu_muon_id'
            . ' ORDER BY gh.id ASC LIMIT 1) AS han_tra_goc'
            : 'NULL AS han_tra_goc';

        $selectCols .= ',
            pm.han_tra,
            pt.ma_pt AS ma_phieu_tra, 
            pm.ma_pm AS ma_phieu_muon, '
            . $overdueFineSelect . ', ' . $origDueSelect;

        $groupCols = [
            'pt.id',
            'pt.phieu_muon_id',
            'pt.ngay_tra',
            'pt.deleted_at',
            'pm.ho_ten_nguoi_muon',
            'pm.so_dien_thoai_nguoi_muon',
            'pm.ngay_muon',
            'pm.han_tra',
        ];

        if ($hasPmDeleted) {
            $selectCols .= ', pm.deleted_at AS pm_deleted_at';
            $groupCols[] = 'pm.deleted_at';
        }

        $builder = $this->db->table('phieu_tra pt')
            ->select($selectCols)
            ->join('phieu_muon pm', 'pt.phieu_muon_id = pm.id', 'left')
            ->join('chi_tiet_phieu_tra ct', 'ct.phieu_tra_id = pt.id', 'left')
            ->groupBy($groupCols)
            ->orderBy('pt.id', 'ASC')
            ->limit($limit, $offset);

        if (!$hasPmDeleted) {
            $builder->select('0 AS pm_deleted_at', false);
        }

        $this->applyFilters($builder, $keyword, $ngayLoc, 0);

        return $builder->get()->getResultArray();
    }

    public function countReturns(string $keyword = '', string $ngayLoc = ''): int
    {
        $builder = $this->db->table('phieu_tra pt')
            ->join('phieu_muon pm', 'pt.phieu_muon_id = pm.id', 'left');

        $this->applyFilters($builder, $keyword, $ngayLoc, 0);

        return $builder->countAllResults();
    }

    // Lấy danh sách phiếu trả đã thu hồi kèm tình trạng phiếu mượn liên kết
    public function getTrashedReturns(string $keyword, string $ngayLoc, int $limit, int $offset): array
    {
        $hasPmDeleted = $this->db->fieldExists('deleted_at', 'phieu_muon');
        $selectCols   = 'pt.id, pt.phieu_muon_id, pt.ngay_tra, pt.deleted_at, '
            . 'pm.id AS pm_exists_id, pm.ho_ten_nguoi_muon, pm.so_dien_thoai_nguoi_muon, '
            . 'pm.ngay_muon, pm.han_tra, pm.trang_thai AS pm_trang_thai, '
            . 'COALESCE(SUM(ct.so_luong), 0) AS tong_sach_tra';

        $groupCols = [
            'pt.id',
            'pt.phieu_muon_id',
            'pt.ngay_tra',
            'pt.deleted_at',
            'pm.id',
            'pm.ho_ten_nguoi_muon',
            'pm.so_dien_thoai_nguoi_muon',
            'pm.ngay_muon',
            'pm.han_tra',
            'pm.trang_thai',
        ];

        if ($hasPmDeleted) {
            $selectCols .= ', pm.deleted_at AS pm_deleted_at';
            $groupCols[] = 'pm.deleted_at';
        }

        $builder = $this->db->table('phieu_tra pt')
            ->select($selectCols)
            ->join('phieu_muon pm', 'pt.phieu_muon_id = pm.id', 'left')
            ->join('chi_tiet_phieu_tra ct', 'ct.phieu_tra_id = pt.id', 'left')
            ->groupBy($groupCols)
            ->orderBy('pt.id', 'DESC')
            ->limit($limit, $offset);

        if (!$hasPmDeleted) {
            $builder->select('0 AS pm_deleted_at', false);
        }

        $this->applyFilters($builder, $keyword, $ngayLoc, 1);

        return $builder->get()->getResultArray();
    }

    public function countTrashedReturns(string $keyword = '', string $ngayLoc = ''): int
    {
        $builder = $this->db->table('phieu_tra pt')
            ->join('phieu_muon pm', 'pt.phieu_muon_id = pm.id', 'left');

        $this->applyFilters($builder, $keyword, $ngayLoc, 1);

        return $builder->countAllResults();
    }

    public function getChiTietTraMap(array $ptIds, bool $includeBookMeta = false): array
    {
        if (empty($ptIds)) {
            return [];
        }

        $hasSachDeleted = $this->db->fieldExists('deleted_at', 'sach');
        $selectCols     = 'ct.phieu_tra_id, ct.sach_id, ct.so_luong, ct.tinh_trang, s.ten_sach';
        if ($includeBookMeta) {
            $selectCols .= ', s.id AS sach_exists_id, s.so_luong AS sach_ton_kho, s.trang_thai AS sach_trang_thai';
        }

        $builder = $this->db->table('chi_tiet_phieu_tra ct')
            ->select($selectCols)
            ->join('sach s', 'ct.sach_id = s.id', 'left')
            ->whereIn('ct.phieu_tra_id', array_map('intval', $ptIds))
            ->orderBy('ct.sach_id', 'ASC');

        if ($hasSachDeleted) {
            $builder->select('s.deleted_at AS sach_deleted_at');
        } else {
            $builder->select('0 AS sach_deleted_at', false);
        }

        $rows = $builder->get()->getResultArray();
        $map  = [];
        foreach ($rows as $row) {
            $map[(int) $row['phieu_tra_id']][] = $row;
        }

        return $map;
    }

    // Kiểm tra phiếu mượn đã có phiếu trả đang hoạt động nào khác chưa (theo batch)
    public function getActiveReturnInfoByBorrowMap(array $pmIds): array
    {
        $pmIds = array_values(array_unique(array_filter(array_map('intval', $pmIds), static fn($v) => $v > 0)));
        if (empty($pmIds)) {
            return [];
        }

        $rows = $this->db->table($this->table)
            ->select('id, phieu_muon_id')
            ->whereIn('phieu_muon_id', $pmIds)
            ->where('deleted_at', 0)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $pmId = (int) $row['phieu_muon_id'];
            if (!isset($map[$pmId])) {
                $map[$pmId] = [
                    'count'      => 0,
                    'first_id'   => (int) $row['id'],
                    'first_code' => sprintf('PT%03d', (int) $row['id']),
                ];
            }
            $map[$pmId]['count']++;
        }

        return $map;
    }

    // Đổ vào dropdown
    public function getAllBorrows(): array
    {
        $hasPmDeleted = $this->db->fieldExists('deleted_at', 'phieu_muon');
        $builder      = $this->db->table('phieu_muon pm')
            ->select('pm.id, pm.ho_ten_nguoi_muon, pm.so_dien_thoai_nguoi_muon, pm.ngay_muon, pm.han_tra, pm.trang_thai')
            ->orderBy('pm.id', 'DESC');

        if ($hasPmDeleted) {
            $builder->select('pm.deleted_at');
        } else {
            $builder->select('0 AS deleted_at', false);
        }

        $rows = $builder->get()->getResultArray();

        $activeReturns = [];
        $ptRows        = $this->db->table('phieu_tra')
            ->select('phieu_muon_id')
            ->where('deleted_at', 0)
            ->get()
            ->getResultArray();

        foreach ($ptRows as $r) {
            $activeReturns[(int) $r['phieu_muon_id']] = true;
        }

        foreach ($rows as &$row) {
            $row['has_return'] = isset($activeReturns[(int) $row['id']]) ? 1 : 0;
        }
        unset($row);

        return $rows;
    }

    // Lấy toàn bộ sách thuộc từng phiếu mượn
    public function getBorrowBooksMap(): array
    {
        $hasSachDeleted = $this->db->fieldExists('deleted_at', 'sach');
        $builder        = $this->db->table('chi_tiet_phieu_muon ct')
            ->select('ct.phieu_muon_id, ct.sach_id, ct.so_luong, s.ten_sach')
            ->join('sach s', 'ct.sach_id = s.id', 'left')
            ->orderBy('ct.sach_id', 'ASC');

        if ($hasSachDeleted) {
            $builder->select('s.deleted_at AS sach_deleted_at');
        } else {
            $builder->select('0 AS sach_deleted_at', false);
        }

        $rows = $builder->get()->getResultArray();
        $map  = [];
        foreach ($rows as $row) {
            $map[$row['phieu_muon_id']][] = [
                'sach_id'         => (int) $row['sach_id'],
                'ten_sach'        => $row['ten_sach'] ?? ('Sách #' . $row['sach_id']),
                'so_luong'        => (int) $row['so_luong'],
                'sach_deleted_at' => (int) ($row['sach_deleted_at'] ?? 0),
            ];
        }

        return $map;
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
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'phieu_tra'"
        );
        $row  = $query->getRowArray();
        $aiId = (int) ($row['AUTO_INCREMENT'] ?? 0);

        if ($aiId > $nextId) {
            $nextId = $aiId;
        }

        if ($this->db->fieldExists('ma_pt', $this->table)) {
            while (
                $this->db->table($this->table)
                    ->where('ma_pt', sprintf('PT%03d', $nextId))
                    ->countAllResults() > 0
            ) {
                $nextId++;
            }
        }

        return sprintf('PT%03d', $nextId);
    }

    // Xử lý thêm mới và chỉnh sửa
    public function saveReturn(string $actionType, int $id, array $postData, string $today): array
    {
        $errors      = [];
        $phieuMuonId = (int) ($postData['phieu_muon_id'] ?? 0);
        $ngayTra     = trim((string) ($postData['ngay_tra'] ?? ''));
        $sachIds     = is_array($postData['sach_id'] ?? null) ? $postData['sach_id'] : [];
        $tinhTrangs  = is_array($postData['tinh_trang'] ?? null) ? $postData['tinh_trang'] : [];

        $oldPt = null;
        if ($actionType === 'edit') {
            $oldPt = $this->where('deleted_at', 0)->find($id);
            if (!$oldPt) {
                return [
                    'ok'     => false,
                    'errors' => ['general' => 'Không tìm thấy phiếu trả cần chỉnh sửa (hoặc đã bị thu hồi)!'],
                ];
            }
        }

        $hasPmDeleted = $this->db->fieldExists('deleted_at', 'phieu_muon');
        $pmInfo       = null;
        $dsCtMuon     = [];

        // 1. Validate phiếu mượn liên kết
        if ($phieuMuonId <= 0) {
            $errors['phieu_muon_id'] = 'Vui lòng chọn phiếu mượn cần trả.';
        } else {
            $pmInfo = $this->db->table('phieu_muon')
                ->where('id', $phieuMuonId)
                ->get()
                ->getRowArray();

            if (!$pmInfo) {
                $errors['phieu_muon_id'] = 'Phiếu mượn không tồn tại trong hệ thống.';
            } else {
                $isPmDeleted  = $hasPmDeleted && (int) ($pmInfo['deleted_at'] ?? 0) === 1;
                $isChangingPm = ($actionType === 'add') || ((int) ($oldPt['phieu_muon_id'] ?? 0) !== $phieuMuonId);

                if ($isPmDeleted && $isChangingPm) {
                    $errors['phieu_muon_id'] = 'Phiếu mượn này đã bị xóa mềm, không thể lập hoặc chuyển sang phiếu này.';
                } else {
                    $dupBuilder = $this->db->table($this->table)
                        ->where('phieu_muon_id', $phieuMuonId)
                        ->where('deleted_at', 0);

                    if ($actionType === 'edit') {
                        $dupBuilder->where('id !=', $id);
                    }

                    if ($dupBuilder->countAllResults() > 0) {
                        $errors['phieu_muon_id'] = 'Phiếu mượn này đã được lập phiếu trả trước đó.';
                    } elseif ($isChangingPm && ($pmInfo['trang_thai'] ?? '') === 'Đã trả') {
                        $errors['phieu_muon_id'] = 'Phiếu mượn này đã ở trạng thái Đã trả, không thể lập thêm phiếu trả.';
                    } else {
                        $dsCtMuon = $this->db->table('chi_tiet_phieu_muon')
                            ->select('sach_id, so_luong')
                            ->where('phieu_muon_id', $phieuMuonId)
                            ->get()
                            ->getResultArray();

                        if (empty($dsCtMuon)) {
                            $errors['chi_tiet'] = 'Phiếu mượn này không có dữ liệu chi tiết sách để trả.';
                        }
                    }
                }
            }
        }

        // 2. Validate ngày trả
        if ($ngayTra === '') {
            $errors['ngay_tra'] = 'Vui lòng chọn ngày trả sách.';
        } elseif (!$this->isValidDate($ngayTra)) {
            $errors['ngay_tra'] = 'Ngày trả không đúng định dạng (YYYY-MM-DD).';
        } elseif ($ngayTra > $today) {
            $errors['ngay_tra'] = 'Ngày trả không được lớn hơn ngày hôm nay (' . date('d/m/Y', strtotime($today)) . ').';
        } elseif ($pmInfo && !empty($pmInfo['ngay_muon'])) {
            $ngayMuon = substr((string) $pmInfo['ngay_muon'], 0, 10);
            if ($ngayTra < $ngayMuon) {
                $errors['ngay_tra'] = 'Ngày trả không được nhỏ hơn ngày mượn (' . date('d/m/Y', strtotime($ngayMuon)) . ').';
            }
        }

        // 3. Validate tình trạng từng đầu sách khi trả
        $mapTinhTrangPost = [];
        for ($i = 0, $n = count($sachIds); $i < $n; $i++) {
            $sId = (int) ($sachIds[$i] ?? 0);
            if ($sId > 0) {
                $tt = trim((string) ($tinhTrangs[$i] ?? 'Bình thường'));
                if (!in_array($tt, self::VALID_CONDITIONS, true)) {
                    $errors['chi_tiet'] = 'Tình trạng sách khi trả không hợp lệ.';
                    break;
                }
                $mapTinhTrangPost[$sId] = $tt;
            }
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        // 4. Lưu vào database (transaction)
        $generatedCode = null;
        if ($actionType === 'add' && $this->db->fieldExists('ma_pt', $this->table)) {
            $generatedCode = $this->getNextCode();
        }

        $this->db->transBegin();

        try {
            if ($actionType === 'add') {
                $okInsert = $this->insert([
                    'ma_pt'         => 'TMP' . bin2hex(random_bytes(5)),
                    'phieu_muon_id' => $phieuMuonId,
                    'ngay_tra'      => $ngayTra,
                    'deleted_at'    => 0,
                ]);
                if ($okInsert === false) {
                    $errMsg = trim((string) ($this->db->error()['message'] ?? ''));
                    throw new RuntimeException(
                        'Không thể tạo phiếu trả mới!' . ($errMsg !== '' ? ' (' . $errMsg . ')' : '')
                    );
                }

                $ptId = (int) $this->getInsertID();
                if ($ptId <= 0) {
                    throw new RuntimeException('Không lấy được ID phiếu trả vừa tạo!');
                }

                if ($this->db->table($this->table)->where('id', $ptId)->update(['ma_pt' => sprintf('PT%03d', $ptId)]) === false) {
                    $errMsg = trim((string) ($this->db->error()['message'] ?? ''));
                    throw new RuntimeException(
                        'Không thể cập nhật mã phiếu trả!' . ($errMsg !== '' ? ' (' . $errMsg . ')' : '')
                    );
                }
            } else {
                $oldPmId = (int) ($oldPt['phieu_muon_id'] ?? 0);

                // Hoàn tác tồn kho của chi tiết phiếu trả cũ trước khi ghi đè
                $oldCt = $this->db->table('chi_tiet_phieu_tra')
                    ->select('sach_id, so_luong, tinh_trang')
                    ->where('phieu_tra_id', $id)
                    ->get()
                    ->getResultArray();

                foreach ($oldCt as $oct) {
                    if ($oct['tinh_trang'] !== 'Mất / Hư hỏng nặng') {
                        $sId  = (int) $oct['sach_id'];
                        $sCur = $this->db->table('sach')->where('id', $sId)->get()->getRowArray();
                        if ($sCur) {
                            $newSl = max(0, (int) $sCur['so_luong'] - (int) $oct['so_luong']);
                            $newSt = ($sCur['trang_thai'] !== 'Sách hỏng')
                                ? (($newSl <= 0) ? 'Tạm hết' : 'Sẵn sàng')
                                : 'Sách hỏng';

                            $this->db->table('sach')->where('id', $sId)->update([
                                'so_luong'   => $newSl,
                                'trang_thai' => $newSt,
                            ]);
                        }
                    }
                }

                // Nếu đổi sang phiếu mượn khác -> hoàn lại trạng thái cho phiếu mượn cũ
                if ($oldPmId > 0 && $oldPmId !== $phieuMuonId) {
                    $oldPmInfo = $this->db->table('phieu_muon')
                        ->select('han_tra')
                        ->where('id', $oldPmId)
                        ->get()
                        ->getRowArray();

                    if ($oldPmInfo) {
                        $hanTraCu = !empty($oldPmInfo['han_tra']) ? substr((string) $oldPmInfo['han_tra'], 0, 10) : '';
                        $stCu     = ($hanTraCu !== '' && $hanTraCu < $today) ? 'Quá hạn' : 'Đang mượn';
                        $this->db->table('phieu_muon')->where('id', $oldPmId)->update([
                            'trang_thai' => $stCu,
                        ]);
                    }
                }

                $this->update($id, [
                    'phieu_muon_id' => $phieuMuonId,
                    'ngay_tra'      => $ngayTra,
                ]);

                $this->db->table('chi_tiet_phieu_tra')->where('phieu_tra_id', $id)->delete();
                $ptId = $id;
            }

            // Lưu chi tiết trả cho toàn bộ sách trong phiếu mượn & cộng lại kho
            foreach ($dsCtMuon as $ct) {
                $sId       = (int) $ct['sach_id'];
                $slTra     = (int) $ct['so_luong'];
                $tinhTrang = $mapTinhTrangPost[$sId] ?? 'Bình thường';

                $okCt = $this->db->table('chi_tiet_phieu_tra')->insert([
                    'phieu_tra_id' => $ptId,
                    'sach_id'      => $sId,
                    'so_luong'     => $slTra,
                    'tinh_trang'   => $tinhTrang,
                ]);
                if ($okCt === false) {
                    $errMsg = trim((string) ($this->db->error()['message'] ?? ''));
                    throw new RuntimeException(
                        'Không thể lưu chi tiết phiếu trả!' . ($errMsg !== '' ? ' (' . $errMsg . ')' : '')
                    );
                }

                if ($tinhTrang !== 'Mất / Hư hỏng nặng') {
                    $sCur = $this->db->table('sach')->where('id', $sId)->get()->getRowArray();
                    if ($sCur) {
                        $newSl = (int) $sCur['so_luong'] + $slTra;
                        $newSt = ($sCur['trang_thai'] !== 'Sách hỏng')
                            ? (($newSl > 0) ? 'Sẵn sàng' : 'Tạm hết')
                            : 'Sách hỏng';

                        $okSach = $this->db->table('sach')->where('id', $sId)->update([
                            'so_luong'   => $newSl,
                            'trang_thai' => $newSt,
                        ]);
                        if ($okSach === false) {
                            $errMsg = trim((string) ($this->db->error()['message'] ?? ''));
                            throw new RuntimeException(
                                'Không thể cập nhật tồn kho sách!' . ($errMsg !== '' ? ' (' . $errMsg . ')' : '')
                            );
                        }
                    }
                }
            }

            // Cập nhật trạng thái phiếu mượn thành 'Đã trả'
            $okPm = $this->db->table('phieu_muon')->where('id', $phieuMuonId)->update([
                'trang_thai' => 'Đã trả',
            ]);
            if ($okPm === false) {
                $errMsg = trim((string) ($this->db->error()['message'] ?? ''));
                throw new RuntimeException(
                    'Không thể cập nhật trạng thái phiếu mượn!' . ($errMsg !== '' ? ' (' . $errMsg . ')' : '')
                );
            }

            if ($this->db->transStatus() === false) {
                $errMsg = trim((string) ($this->db->error()['message'] ?? ''));
                $this->db->transRollback();
                throw new RuntimeException(
                    'Không thể lưu dữ liệu phiếu trả vào cơ sở dữ liệu!' . ($errMsg !== '' ? ' (' . $errMsg . ')' : '')
                );
            }

            $this->db->transCommit();

            return ['ok' => true, 'code' => $generatedCode ?? sprintf('PT%03d', $ptId)];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    // Xóa mềm phiếu trả (deleted_at: 0 -> 1), trừ lại tồn kho và hoàn tác trạng thái phiếu mượn
    public function softDeleteReturn(int $id, string $today): array
    {
        $this->db->transBegin();

        try {
            $pt = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 0)
                ->get()
                ->getRowArray();

            if (!$pt) {
                $this->db->transRollback();
                throw new RuntimeException('Phiếu trả không tồn tại hoặc đã bị thu hồi!');
            }

            // Cập nhật cờ trước để khóa dòng, chống trừ kho trùng khi thao tác đồng thời
            $updated = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 0)
                ->update(['deleted_at' => 1]);

            if (!$updated || $this->db->affectedRows() <= 0) {
                $this->db->transRollback();
                throw new RuntimeException('Phiếu trả không tồn tại hoặc đã bị thu hồi trước đó!');
            }

            $pmId        = (int) ($pt['phieu_muon_id'] ?? 0);
            $deductedQty = 0;
            $pmStatusNew = '';

            $ctRows = $this->db->table('chi_tiet_phieu_tra')
                ->select('sach_id, so_luong, tinh_trang')
                ->where('phieu_tra_id', $id)
                ->get()
                ->getResultArray();

            foreach ($ctRows as $ct) {
                if ($ct['tinh_trang'] !== 'Mất / Hư hỏng nặng') {
                    $sId   = (int) $ct['sach_id'];
                    $slTru = (int) $ct['so_luong'];
                    $sCur  = $this->db->table('sach')->where('id', $sId)->get()->getRowArray();

                    if ($sCur) {
                        $newSl = max(0, (int) $sCur['so_luong'] - $slTru);
                        $newSt = ($sCur['trang_thai'] !== 'Sách hỏng')
                            ? (($newSl <= 0) ? 'Tạm hết' : 'Sẵn sàng')
                            : 'Sách hỏng';

                        $this->db->table('sach')->where('id', $sId)->update([
                            'so_luong'   => $newSl,
                            'trang_thai' => $newSt,
                        ]);
                        $deductedQty += $slTru;
                    }
                }
            }

            if ($pmId > 0) {
                $otherActive = $this->db->table($this->table)
                    ->where('phieu_muon_id', $pmId)
                    ->where('id !=', $id)
                    ->where('deleted_at', 0)
                    ->countAllResults();

                if ($otherActive === 0) {
                    $pmInfo = $this->db->table('phieu_muon')
                        ->select('han_tra')
                        ->where('id', $pmId)
                        ->get()
                        ->getRowArray();

                    if ($pmInfo) {
                        $hanTra      = !empty($pmInfo['han_tra']) ? substr((string) $pmInfo['han_tra'], 0, 10) : '';
                        $pmStatusNew = ($hanTra !== '' && $hanTra < $today) ? 'Quá hạn' : 'Đang mượn';

                        $this->db->table('phieu_muon')->where('id', $pmId)->update([
                            'trang_thai' => $pmStatusNew,
                        ]);
                    }
                }
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new RuntimeException('Không thể thu hồi phiếu trả này!');
            }

            $this->db->transCommit();

            return [
                'code'         => sprintf('PT%03d', $id),
                'pm_code'      => sprintf('PM%03d', $pmId),
                'deducted_qty' => $deductedQty,
                'pm_status'    => $pmStatusNew,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    // Khôi phục phiếu trả (deleted_at: 1 -> 0), cộng lại tồn kho và chuyển phiếu mượn về 'Đã trả'
    public function restoreReturn(int $id): array
    {
        $this->lastRestoreBlockedByDeletedBorrow = false;
        $this->db->transBegin();

        try {
            $pt = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 1)
                ->get()
                ->getRowArray();

            if (!$pt) {
                $this->db->transRollback();
                throw new RuntimeException('Không tìm thấy phiếu trả trong danh sách đã thu hồi!');
            }

            // Cập nhật cờ trước để khóa dòng, chống cộng kho trùng khi thao tác đồng thời
            $updated = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 1)
                ->update(['deleted_at' => 0]);

            if (!$updated || $this->db->affectedRows() <= 0) {
                $this->db->transRollback();
                throw new RuntimeException('Phiếu trả này đã được khôi phục hoặc không thể cập nhật!');
            }

            $code         = sprintf('PT%03d', $id);
            $pmId         = (int) ($pt['phieu_muon_id'] ?? 0);
            $pmCode       = sprintf('PM%03d', $pmId);
            $hasPmDeleted = $this->db->fieldExists('deleted_at', 'phieu_muon');

            $pmInfo = ($pmId > 0)
                ? $this->db->table('phieu_muon')
                    ->select($hasPmDeleted ? 'id, trang_thai, deleted_at' : 'id, trang_thai')
                    ->where('id', $pmId)
                    ->get()
                    ->getRowArray()
                : null;

            if (!$pmInfo) {
                $this->db->transRollback();
                throw new RuntimeException(
                    'Không thể khôi phục phiếu trả ' . $code . ' vì phiếu mượn liên kết không còn tồn tại trong hệ thống!'
                );
            }

            if ($hasPmDeleted && (int) ($pmInfo['deleted_at'] ?? 0) === 1) {
                $this->lastRestoreBlockedByDeletedBorrow = true;
                $this->db->transRollback();
                throw new RuntimeException(
                    'Không thể khôi phục phiếu trả ' . $code . ' vì phiếu mượn liên kết (' . $pmCode . ') đang ở trạng thái đã thu hồi. Hãy khôi phục phiếu mượn trước tại mục Phiếu mượn đã thu hồi.'
                );
            }

            $otherActive = $this->db->table($this->table)
                ->select('id')
                ->where('phieu_muon_id', $pmId)
                ->where('id !=', $id)
                ->where('deleted_at', 0)
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();

            if ($otherActive) {
                $this->db->transRollback();
                throw new RuntimeException(
                    'Không thể khôi phục phiếu trả ' . $code . ' vì phiếu mượn ' . $pmCode . ' đã có phiếu trả đang hoạt động (' . sprintf('PT%03d', (int) $otherActive['id']) . ')!'
                );
            }

            if (($pmInfo['trang_thai'] ?? '') === 'Đã trả') {
                $this->db->transRollback();
                throw new RuntimeException(
                    'Không thể khôi phục phiếu trả ' . $code . ' vì phiếu mượn ' . $pmCode . ' đang ở trạng thái Đã trả!'
                );
            }

            $hasSachDeleted   = $this->db->fieldExists('deleted_at', 'sach');
            $restoredQty      = 0;
            $lostOrDamagedQty = 0;
            $warnings         = [];

            $ctRows = $this->db->table('chi_tiet_phieu_tra')
                ->select('sach_id, so_luong, tinh_trang')
                ->where('phieu_tra_id', $id)
                ->get()
                ->getResultArray();

            foreach ($ctRows as $ct) {
                $sId   = (int) $ct['sach_id'];
                $slTra = (int) $ct['so_luong'];
                $sCur  = $this->db->table('sach')
                    ->select($hasSachDeleted ? 'id, ten_sach, so_luong, trang_thai, deleted_at' : 'id, ten_sach, so_luong, trang_thai')
                    ->where('id', $sId)
                    ->get()
                    ->getRowArray();

                if (!$sCur) {
                    $warnings[] = 'sách #' . $sId . ' không còn tồn tại';
                    continue;
                }

                if ($hasSachDeleted && (int) ($sCur['deleted_at'] ?? 0) === 1) {
                    $warnings[] = 'sách "' . ($sCur['ten_sach'] ?? ('Sách #' . $sId)) . '" đang ở trạng thái đã thu hồi';
                }

                if (($ct['tinh_trang'] ?? 'Bình thường') !== 'Mất / Hư hỏng nặng') {
                    $newSl = (int) $sCur['so_luong'] + $slTra;
                    $newSt = ($sCur['trang_thai'] !== 'Sách hỏng')
                        ? (($newSl > 0) ? 'Sẵn sàng' : 'Tạm hết')
                        : 'Sách hỏng';

                    $this->db->table('sach')->where('id', $sId)->update([
                        'so_luong'   => $newSl,
                        'trang_thai' => $newSt,
                    ]);
                    $restoredQty += $slTra;
                } else {
                    $lostOrDamagedQty += $slTra;
                }
            }

            $this->db->table('phieu_muon')->where('id', $pmId)->update([
                'trang_thai' => 'Đã trả',
            ]);

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new RuntimeException('Không thể khôi phục phiếu trả này!');
            }

            $this->db->transCommit();

            return [
                'code'                => $code,
                'pm_code'             => $pmCode,
                'restored_qty'        => $restoredQty,
                'lost_or_damaged_qty' => $lostOrDamagedQty,
                'warnings'            => array_values(array_unique($warnings)),
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    // Xóa hẳn phiếu trả đang thu hồi (xóa chi_tiet_phieu_tra rồi xóa phieu_tra, không thay đổi tồn kho / phiếu mượn)
    public function forceDeleteReturn(int $id): bool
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

            $this->db->table('chi_tiet_phieu_tra')->where('phieu_tra_id', $id)->delete();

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