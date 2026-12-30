<?php

namespace App\Models;

use CodeIgniter\Model;
use DateTime;
use RuntimeException;

class OverdueModel extends Model
{
    protected $table                  = 'phieu_phat';
    protected $primaryKey             = 'id';
    protected $useAutoIncrement       = true;
    protected $returnType             = 'array';
    protected $useSoftDeletes         = false;
    protected $useTimestamps          = false;
    protected $allowedFields          = [
        'ma_pp',
        'phieu_muon_id',
        'phieu_tra_id',
        'user_id',
        'nguoi_thu_id',
        'loai_phat',
        'so_ngay_qua_han',
        'muc_phat_moi_ngay',
        'so_tien_phat',
        'ly_do',
        'trang_thai',
        'ngay_thu',
        'ghi_chu',
        'deleted_at',
    ];
    protected bool $updateOnlyChanged = false;

    public const FINE_PER_DAY        = 5000;
    public const MAX_RENEWALS        = 2;
    public const MAX_RENEW_DAYS      = 14;
    public const VALID_FINE_TYPES    = ['Quá hạn', 'Hư hỏng', 'Mất sách', 'Khác'];
    public const VALID_FINE_STATUSES = ['Chưa thu', 'Đã thu', 'Miễn giảm'];

    private function isValidDate(string $date): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    private function formatBorrowCode(array $row): string
    {
        $raw = trim((string) ($row['ma_pm'] ?? ''));
        if ($raw !== '') {
            return $raw;
        }
        return sprintf('PM%03d', (int) ($row['phieu_muon_id'] ?? $row['id'] ?? 0));
    }

    private function formatReturnCode(array $row): string
    {
        $raw = trim((string) ($row['ma_pt'] ?? ''));
        if ($raw !== '') {
            return $raw;
        }
        $id = (int) ($row['phieu_tra_id'] ?? $row['first_pt_id'] ?? $row['id'] ?? 0);
        return $id > 0 ? sprintf('PT%03d', $id) : '';
    }

    private function getNextCode(string $table, string $column, string $prefix): string
    {
        $maxRow = $this->db->table($table)->selectMax('id')->get()->getRowArray();
        $nextId = (int) ($maxRow['id'] ?? 0) + 1;

        $row = $this->db->query(
            'SELECT AUTO_INCREMENT FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table]
        )->getRowArray();

        $aiId = (int) ($row['AUTO_INCREMENT'] ?? 0);
        if ($aiId > $nextId) {
            $nextId = $aiId;
        }

        while (
            $this->db->table($table)
                ->where($column, sprintf('%s%03d', $prefix, $nextId))
                ->countAllResults() > 0
        ) {
            $nextId++;
        }

        return sprintf('%s%03d', $prefix, $nextId);
    }

    private function diffDays(string $fromDate, string $toDate): int
    {
        if (!$this->isValidDate($fromDate) || !$this->isValidDate($toDate)) {
            return 0;
        }
        return (int) (new DateTime($fromDate))->diff(new DateTime($toDate))->format('%r%a');
    }

    private function userExists(int $userId): bool
    {
        return $userId > 0 && $this->db->table('users')->where('id', $userId)->countAllResults() > 0;
    }

    // ============== THỐNG KÊ KPI ==============
    public function getStats(string $today): array
    {
        $overdueCount = $this->db->table('phieu_muon pm')
            ->where('pm.deleted_at', 0)
            ->where('pm.trang_thai !=', 'Đã trả')
            ->groupStart()
                ->where('pm.trang_thai', 'Quá hạn')
                ->orGroupStart()
                    ->where('pm.trang_thai', 'Đang mượn')
                    ->where('pm.han_tra <', $today)
                ->groupEnd()
            ->groupEnd()
            ->countAllResults();

        $bookRow = $this->db->table('phieu_muon pm')
            ->select('COALESCE(SUM(ct.so_luong), 0) AS tong_sach', false)
            ->join('chi_tiet_phieu_muon ct', 'ct.phieu_muon_id = pm.id', 'inner')
            ->where('pm.deleted_at', 0)
            ->where('pm.trang_thai !=', 'Đã trả')
            ->groupStart()
                ->where('pm.trang_thai', 'Quá hạn')
                ->orGroupStart()
                    ->where('pm.trang_thai', 'Đang mượn')
                    ->where('pm.han_tra <', $today)
                ->groupEnd()
            ->groupEnd()
            ->get()
            ->getRowArray();

        $fineRow = $this->db->table('phieu_phat')
            ->select("COALESCE(SUM(CASE WHEN trang_thai = 'Chưa thu' THEN so_tien_phat ELSE 0 END), 0) AS unpaid_amount", false)
            ->select("SUM(CASE WHEN trang_thai = 'Chưa thu' THEN 1 ELSE 0 END) AS unpaid_count", false)
            ->select("COALESCE(SUM(CASE WHEN trang_thai = 'Đã thu' THEN so_tien_phat ELSE 0 END), 0) AS paid_amount", false)
            ->select("SUM(CASE WHEN trang_thai = 'Đã thu' THEN 1 ELSE 0 END) AS paid_count", false)
            ->select('COUNT(*) AS active_fines', false)
            ->where('deleted_at', 0)
            ->get()
            ->getRowArray();

        return [
            'overdue_count' => (int) $overdueCount,
            'overdue_books' => (int) ($bookRow['tong_sach'] ?? 0),
            'unpaid_amount' => (float) ($fineRow['unpaid_amount'] ?? 0),
            'unpaid_count'  => (int) ($fineRow['unpaid_count'] ?? 0),
            'paid_amount'   => (float) ($fineRow['paid_amount'] ?? 0),
            'paid_count'    => (int) ($fineRow['paid_count'] ?? 0),
            'active_fines'  => (int) ($fineRow['active_fines'] ?? 0),
        ];
    }

    // ============== DANH SÁCH QUÁ HẠN / TRẢ TRỄ ==============
    private function buildOverdueQuery(string $keyword, string $mode, string $filterState, string $today)
    {
        $ptSub = '(SELECT phieu_muon_id, MAX(ngay_tra) AS max_ngay_tra, MAX(id) AS last_pt_id '
            . 'FROM phieu_tra WHERE deleted_at = 0 GROUP BY phieu_muon_id) pt_agg';

        $builder = $this->db->table('phieu_muon pm')
            ->join('users u', 'u.id = pm.user_id', 'left')
            ->join($ptSub, 'pt_agg.phieu_muon_id = pm.id', 'left')
            ->join('phieu_tra pt_last', 'pt_last.id = pt_agg.last_pt_id', 'left')
            ->where('pm.deleted_at', 0);

        if ($mode === 'tra_tre') {
            $builder->where('pm.trang_thai', 'Đã trả')
                ->where('pt_agg.max_ngay_tra IS NOT NULL', null, false)
                ->groupStart()
                    ->where('pt_agg.max_ngay_tra > pm.han_tra', null, false)
                    ->orWhere("EXISTS (SELECT 1 FROM phieu_phat pp_late WHERE pp_late.phieu_muon_id = pm.id AND pp_late.loai_phat = 'Quá hạn' AND pp_late.deleted_at = 0)", null, false)
                    ->orWhere('pt_agg.max_ngay_tra > (SELECT gh_first.han_tra_cu FROM gia_han_phieu_muon gh_first WHERE gh_first.phieu_muon_id = pm.id ORDER BY gh_first.id ASC LIMIT 1)', null, false)
                ->groupEnd();
        } else {
            $builder->where('pm.trang_thai !=', 'Đã trả')
                ->groupStart()
                    ->where('pm.trang_thai', 'Quá hạn')
                    ->orGroupStart()
                        ->where('pm.trang_thai', 'Đang mượn')
                        ->where('pm.han_tra <', $today)
                    ->groupEnd()
                ->groupEnd();
        }

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('pm.ma_pm', $keyword)
                ->orLike('pm.ho_ten_nguoi_muon', $keyword)
                ->orLike('pm.so_dien_thoai_nguoi_muon', $keyword)
                ->orLike('pm.email_nguoi_muon', $keyword);

            if (preg_match('/^PM0*(\d+)$/i', $keyword, $m)) {
                $builder->orWhere('pm.id', (int) $m[1]);
            }
            $builder->groupEnd();
        }

        $maxRenew = self::MAX_RENEWALS;
        if ($filterState === 'chua_phat') {
            $builder->where('NOT EXISTS (SELECT 1 FROM phieu_phat pp WHERE pp.phieu_muon_id = pm.id AND pp.deleted_at = 0)', null, false);
        } elseif ($filterState === 'co_phat_chua_thu') {
            $builder->where("EXISTS (SELECT 1 FROM phieu_phat pp WHERE pp.phieu_muon_id = pm.id AND pp.deleted_at = 0 AND pp.trang_thai = 'Chưa thu')", null, false);
        } elseif ($filterState === 'da_xu_ly_phat') {
            $builder->where('EXISTS (SELECT 1 FROM phieu_phat pp WHERE pp.phieu_muon_id = pm.id AND pp.deleted_at = 0)', null, false)
                ->where("NOT EXISTS (SELECT 1 FROM phieu_phat pp2 WHERE pp2.phieu_muon_id = pm.id AND pp2.deleted_at = 0 AND pp2.trang_thai = 'Chưa thu')", null, false);
        } elseif ($filterState === 'con_gia_han') {
            $builder->where("(SELECT COUNT(*) FROM gia_han_phieu_muon gh WHERE gh.phieu_muon_id = pm.id) < {$maxRenew}", null, false);
        } elseif ($filterState === 'het_gia_han') {
            $builder->where("(SELECT COUNT(*) FROM gia_han_phieu_muon gh WHERE gh.phieu_muon_id = pm.id) >= {$maxRenew}", null, false);
        }

        return $builder;
    }

    public function countOverdue(string $keyword, string $mode, string $filterState, string $today): int
    {
        return $this->buildOverdueQuery($keyword, $mode, $filterState, $today)->countAllResults();
    }

    public function getOverdueList(string $keyword, string $mode, string $filterState, string $today, int $limit, int $offset): array
    {
        $todayEsc = $this->db->escape($today);
        $diffExpr = ($mode === 'tra_tre')
            ? 'GREATEST(0, COALESCE(DATEDIFF(pt_agg.max_ngay_tra, pm.han_tra), 0), '
              . "COALESCE((SELECT MAX(pp_late.so_ngay_qua_han) FROM phieu_phat pp_late WHERE pp_late.phieu_muon_id = pm.id AND pp_late.loai_phat = 'Quá hạn' AND pp_late.deleted_at = 0), 0), "
              . 'COALESCE(DATEDIFF(pt_agg.max_ngay_tra, (SELECT gh_first.han_tra_cu FROM gia_han_phieu_muon gh_first WHERE gh_first.phieu_muon_id = pm.id ORDER BY gh_first.id ASC LIMIT 1)), 0)) AS so_ngay_qua_han'
            : "GREATEST(0, DATEDIFF({$todayEsc}, pm.han_tra)) AS so_ngay_qua_han";

        $rows = $this->buildOverdueQuery($keyword, $mode, $filterState, $today)
            ->select(
                'pm.id, pm.ma_pm, pm.user_id, pm.ngay_muon, pm.han_tra, pm.ho_ten_nguoi_muon, '
                . 'pm.so_dien_thoai_nguoi_muon, pm.email_nguoi_muon, pm.trang_thai, '
                . 'u.ho_ten AS ten_nhan_vien, pt_agg.max_ngay_tra, pt_agg.last_pt_id, pt_last.ma_pt'
            )
            ->select($diffExpr, false)
            ->orderBy('so_ngay_qua_han', 'DESC')
            ->orderBy('pm.han_tra', 'ASC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return [];
        }

        $pmIds    = array_map('intval', array_column($rows, 'id'));
        $booksMap = $this->getBorrowBooksMap($pmIds);
        $renewMap = $this->getRenewCountMap($pmIds);
        $fineMap  = $this->getFineSummaryMap($pmIds);

        foreach ($rows as &$row) {
            $pmId     = (int) $row['id'];
            $books    = $booksMap[$pmId] ?? [];
            $renewCnt = $renewMap[$pmId] ?? 0;
            $fineInfo = $fineMap[$pmId] ?? [
                'total_fines'           => 0,
                'unpaid_fines'          => 0,
                'unpaid_amount'         => 0.0,
                'paid_amount'           => 0.0,
                'billed_overdue_days'   => 0,
                'billed_overdue_amount' => 0.0,
                'has_unpaid_overdue'    => false,
            ];

            $lateDays      = max(0, (int) ($row['so_ngay_qua_han'] ?? 0));
            $billedDays    = (int) $fineInfo['billed_overdue_days'];
            $billedAmount  = (float) $fineInfo['billed_overdue_amount'];
            $remainingDays = max(0, $lateDays - $billedDays);
            $bookNames     = array_map(static fn(array $b): string => $b['ten_sach'] . ' (x' . $b['so_luong'] . ')', $books);

            $row['id']             = $pmId;
            $row['ma_pm_hien_thi'] = $this->formatBorrowCode($row);
            $row['ma_pt_hien_thi'] = !empty($row['last_pt_id'])
                ? $this->formatReturnCode([
                    'ma_pt'        => $row['ma_pt'] ?? '',
                    'phieu_tra_id' => $row['last_pt_id'],
                ])
                : '';

            $row['is_returned']        = ($row['trang_thai'] === 'Đã trả');
            $row['so_ngay_qua_han']    = $lateDays;
            $row['tien_phat_du_kien']  = max(0, ($lateDays * self::FINE_PER_DAY) - $billedAmount);
            $row['tong_so_sach']       = (int) array_sum(array_column($books, 'so_luong'));
            $row['books']              = $books;
            $row['books_summary']      = implode(', ', $bookNames);
            $row['so_lan_gia_han']     = $renewCnt;
            $row['max_gia_han']        = self::MAX_RENEWALS;
            $row['can_renew']          = (!$row['is_returned'] && $renewCnt < self::MAX_RENEWALS);
            $row['total_fines']        = $fineInfo['total_fines'];
            $row['unpaid_fines']       = $fineInfo['unpaid_fines'];
            $row['unpaid_amount']      = $fineInfo['unpaid_amount'];
            $row['paid_amount']        = $fineInfo['paid_amount'];
            $row['has_unpaid_overdue'] = $fineInfo['has_unpaid_overdue'];
            $row['can_create_overdue'] = ($remainingDays > 0 && !$fineInfo['has_unpaid_overdue']);
        }
        unset($row);

        return $rows;
    }

    public function getBorrowBooksMap(array $pmIds): array
    {
        if (empty($pmIds)) {
            return [];
        }

        $rows = $this->db->table('chi_tiet_phieu_muon ct')
            ->select('ct.phieu_muon_id, ct.sach_id, ct.so_luong, s.ma_sach, s.ten_sach, s.tac_gia')
            ->join('sach s', 's.id = ct.sach_id', 'left')
            ->whereIn('ct.phieu_muon_id', array_map('intval', $pmIds))
            ->orderBy('ct.sach_id', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['phieu_muon_id']][] = [
                'sach_id'  => (int) $row['sach_id'],
                'ma_sach'  => (string) ($row['ma_sach'] ?? ('Sach' . sprintf('%03d', (int) $row['sach_id']))),
                'ten_sach' => (string) ($row['ten_sach'] ?? ('Sách #' . (int) $row['sach_id'])),
                'tac_gia'  => (string) ($row['tac_gia'] ?? ''),
                'so_luong' => (int) $row['so_luong'],
            ];
        }

        return $map;
    }

    public function getRenewCountMap(array $pmIds): array
    {
        if (empty($pmIds)) {
            return [];
        }

        $rows = $this->db->table('gia_han_phieu_muon')
            ->select('phieu_muon_id, COUNT(*) AS cnt', false)
            ->whereIn('phieu_muon_id', array_map('intval', $pmIds))
            ->groupBy('phieu_muon_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['phieu_muon_id']] = (int) $row['cnt'];
        }
        return $map;
    }

    public function getFineSummaryMap(array $pmIds): array
    {
        if (empty($pmIds)) {
            return [];
        }

        $rows = $this->db->table('phieu_phat')
            ->select('phieu_muon_id, COUNT(*) AS total_fines', false)
            ->select("SUM(CASE WHEN trang_thai = 'Chưa thu' THEN 1 ELSE 0 END) AS unpaid_fines", false)
            ->select("COALESCE(SUM(CASE WHEN trang_thai = 'Chưa thu' THEN so_tien_phat ELSE 0 END), 0) AS unpaid_amount", false)
            ->select("COALESCE(SUM(CASE WHEN trang_thai = 'Đã thu' THEN so_tien_phat ELSE 0 END), 0) AS paid_amount", false)
            ->select("COALESCE(SUM(CASE WHEN loai_phat = 'Quá hạn' AND trang_thai IN ('Đã thu', 'Miễn giảm') THEN so_ngay_qua_han ELSE 0 END), 0) AS billed_overdue_days", false)
            ->select("COALESCE(SUM(CASE WHEN loai_phat = 'Quá hạn' AND trang_thai IN ('Đã thu', 'Miễn giảm') THEN so_tien_phat ELSE 0 END), 0) AS billed_overdue_amount", false)
            ->select("SUM(CASE WHEN loai_phat = 'Quá hạn' AND trang_thai = 'Chưa thu' THEN 1 ELSE 0 END) AS unpaid_overdue", false)
            ->whereIn('phieu_muon_id', array_map('intval', $pmIds))
            ->where('deleted_at', 0)
            ->groupBy('phieu_muon_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['phieu_muon_id']] = [
                'total_fines'           => (int) $row['total_fines'],
                'unpaid_fines'          => (int) $row['unpaid_fines'],
                'unpaid_amount'         => (float) $row['unpaid_amount'],
                'paid_amount'           => (float) $row['paid_amount'],
                'billed_overdue_days'   => (int) $row['billed_overdue_days'],
                'billed_overdue_amount' => (float) $row['billed_overdue_amount'],
                'has_unpaid_overdue'    => ((int) $row['unpaid_overdue'] > 0),
            ];
        }
        return $map;
    }

    // ============== DANH SÁCH PHIẾU PHẠT ==============
    private function buildFineQuery(string $keyword, string $trangThai, string $loaiPhat, string $tuNgay, string $denNgay)
    {
        $builder = $this->db->table('phieu_phat pp')
            ->join('phieu_muon pm', 'pm.id = pp.phieu_muon_id', 'left')
            ->join('phieu_tra pt', 'pt.id = pp.phieu_tra_id', 'left')
            ->join('users u_lap', 'u_lap.id = pp.user_id', 'left')
            ->join('users u_thu', 'u_thu.id = pp.nguoi_thu_id', 'left')
            ->where('pp.deleted_at', 0);

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('pp.ma_pp', $keyword)
                ->orLike('pm.ma_pm', $keyword)
                ->orLike('pm.ho_ten_nguoi_muon', $keyword)
                ->orLike('pm.so_dien_thoai_nguoi_muon', $keyword)
                ->orLike('pp.ly_do', $keyword);

            if (preg_match('/^PP0*(\d+)$/i', $keyword, $m)) {
                $builder->orWhere('pp.id', (int) $m[1]);
            }
            if (preg_match('/^PM0*(\d+)$/i', $keyword, $m)) {
                $builder->orWhere('pp.phieu_muon_id', (int) $m[1]);
            }
            $builder->groupEnd();
        }

        if (in_array($trangThai, self::VALID_FINE_STATUSES, true)) {
            $builder->where('pp.trang_thai', $trangThai);
        }
        if (in_array($loaiPhat, self::VALID_FINE_TYPES, true)) {
            $builder->where('pp.loai_phat', $loaiPhat);
        }
        if ($tuNgay !== '' && $this->isValidDate($tuNgay)) {
            $builder->where('DATE(pp.created_at) >=', $tuNgay);
        }
        if ($denNgay !== '' && $this->isValidDate($denNgay)) {
            $builder->where('DATE(pp.created_at) <=', $denNgay);
        }

        return $builder;
    }

    public function countFines(string $keyword, string $trangThai, string $loaiPhat, string $tuNgay, string $denNgay): int
    {
        return $this->buildFineQuery($keyword, $trangThai, $loaiPhat, $tuNgay, $denNgay)->countAllResults();
    }

    public function getFines(string $keyword, string $trangThai, string $loaiPhat, string $tuNgay, string $denNgay, int $limit, int $offset): array
    {
        $rows = $this->buildFineQuery($keyword, $trangThai, $loaiPhat, $tuNgay, $denNgay)
            ->select(
                'pp.id, pp.ma_pp, pp.phieu_muon_id, pp.phieu_tra_id, pp.user_id, pp.nguoi_thu_id, '
                . 'pp.loai_phat, pp.so_ngay_qua_han, pp.muc_phat_moi_ngay, pp.so_tien_phat, '
                . 'pp.ly_do, pp.trang_thai, pp.ngay_thu, pp.ghi_chu, pp.created_at, pp.updated_at, '
                . 'pm.ma_pm, pm.ho_ten_nguoi_muon, pm.so_dien_thoai_nguoi_muon, pm.email_nguoi_muon, '
                . 'pm.ngay_muon, pm.han_tra, pt.ma_pt, pt.ngay_tra, '
                . 'u_lap.ho_ten AS ten_nguoi_lap, u_thu.ho_ten AS ten_nguoi_thu'
            )
            ->orderBy('pp.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['id']                = (int) $row['id'];
            $row['phieu_muon_id']     = (int) $row['phieu_muon_id'];
            $row['ma_pm_hien_thi']    = $this->formatBorrowCode($row);
            $row['ma_pt_hien_thi']    = $this->formatReturnCode($row);
            $row['so_ngay_qua_han']   = (int) $row['so_ngay_qua_han'];
            $row['muc_phat_moi_ngay'] = (float) $row['muc_phat_moi_ngay'];
            $row['so_tien_phat']      = (float) $row['so_tien_phat'];
        }
        unset($row);

        return $rows;
    }

    public function getActiveBorrowOptions(): array
    {
        $rows = $this->db->table('phieu_muon')
            ->select('id, ma_pm, ho_ten_nguoi_muon, so_dien_thoai_nguoi_muon, han_tra, trang_thai')
            ->where('deleted_at', 0)
            ->orderBy('id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        foreach ($rows as &$row) {
            $row['id']             = (int) $row['id'];
            $row['ma_pm_hien_thi'] = $this->formatBorrowCode($row);
        }
        unset($row);

        return $rows;
    }

    // ============== CHI TIẾT PHIẾU MƯỢN / PHIẾU PHẠT ==============
    public function getBorrowDetail(int $pmId, string $today): ?array
    {
        $pm = $this->db->table('phieu_muon pm')
            ->select('pm.*, u.ho_ten AS ten_nhan_vien')
            ->join('users u', 'u.id = pm.user_id', 'left')
            ->where('pm.id', $pmId)
            ->where('pm.deleted_at', 0)
            ->get()
            ->getRowArray();

        if (!$pm) {
            return null;
        }

        $returnRow = $this->db->table('phieu_tra')
            ->select('id, ma_pt, ngay_tra')
            ->where('phieu_muon_id', $pmId)
            ->where('deleted_at', 0)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $hanTra = substr((string) ($pm['han_tra'] ?? ''), 0, 10);
        if ($pm['trang_thai'] === 'Đã trả' && $returnRow && !empty($returnRow['ngay_tra'])) {
            $lateDays = max(0, $this->diffDays($hanTra, substr((string) $returnRow['ngay_tra'], 0, 10)));
        } else {
            $lateDays = max(0, $this->diffDays($hanTra, $today));
        }

        $pm['id']                = (int) $pm['id'];
        $pm['ma_pm_hien_thi']    = $this->formatBorrowCode($pm);
        $pm['so_ngay_qua_han']   = $lateDays;
        $pm['tien_phat_du_kien'] = $lateDays * self::FINE_PER_DAY;

        $booksMap = $this->getBorrowBooksMap([$pmId]);
        $renewals = $this->db->table('gia_han_phieu_muon gh')
            ->select('gh.*, u.ho_ten AS ten_nhan_vien')
            ->join('users u', 'u.id = gh.user_id', 'left')
            ->where('gh.phieu_muon_id', $pmId)
            ->orderBy('gh.id', 'DESC')
            ->get()
            ->getResultArray();

        $fines = $this->db->table('phieu_phat pp')
            ->select('pp.*, u_lap.ho_ten AS ten_nguoi_lap, u_thu.ho_ten AS ten_nguoi_thu')
            ->join('users u_lap', 'u_lap.id = pp.user_id', 'left')
            ->join('users u_thu', 'u_thu.id = pp.nguoi_thu_id', 'left')
            ->where('pp.phieu_muon_id', $pmId)
            ->where('pp.deleted_at', 0)
            ->orderBy('pp.id', 'DESC')
            ->get()
            ->getResultArray();

        if ($returnRow) {
            $returnRow['ma_pt_hien_thi'] = $this->formatReturnCode($returnRow);
        }

        return [
            'borrow'      => $pm,
            'books'       => $booksMap[$pmId] ?? [],
            'renewals'    => $renewals,
            'fines'       => $fines,
            'return_info' => $returnRow ?: null,
        ];
    }

    public function getFineDetailForExport(int $fineId): ?array
    {
        $fine = $this->db->table('phieu_phat pp')
            ->select(
                'pp.*, pm.ma_pm, pm.ho_ten_nguoi_muon, pm.so_dien_thoai_nguoi_muon, pm.email_nguoi_muon, '
                . 'pm.ngay_muon, pm.han_tra, pm.trang_thai AS pm_trang_thai, '
                . 'pt.ma_pt, pt.ngay_tra, u_lap.ho_ten AS ten_nguoi_lap, u_thu.ho_ten AS ten_nguoi_thu'
            )
            ->join('phieu_muon pm', 'pm.id = pp.phieu_muon_id', 'left')
            ->join('phieu_tra pt', 'pt.id = pp.phieu_tra_id', 'left')
            ->join('users u_lap', 'u_lap.id = pp.user_id', 'left')
            ->join('users u_thu', 'u_thu.id = pp.nguoi_thu_id', 'left')
            ->where('pp.id', $fineId)
            ->where('pp.deleted_at', 0)
            ->get()
            ->getRowArray();

        if (!$fine) {
            return null;
        }

        $fine['ma_pm_hien_thi'] = $this->formatBorrowCode($fine);
        $fine['ma_pt_hien_thi'] = $this->formatReturnCode($fine);
        $booksMap               = $this->getBorrowBooksMap([(int) $fine['phieu_muon_id']]);

        return [
            'fine'  => $fine,
            'books' => $booksMap[(int) $fine['phieu_muon_id']] ?? [],
        ];
    }

    // ============== GIA HẠN PHIẾU MƯỢN ==============
    public function renewBorrow(int $pmId, string $hanTraMoi, string $lyDo, int $userId, string $today): array
    {
        if (!$this->userExists($userId)) {
            throw new RuntimeException('Tài khoản nhân viên xử lý không hợp lệ.');
        }
        if (!$this->isValidDate($hanTraMoi)) {
            throw new RuntimeException('Hạn trả mới không đúng định dạng (YYYY-MM-DD).');
        }

        $this->db->transBegin();

        try {
            $pm = $this->db->table('phieu_muon')
                ->where('id', $pmId)
                ->where('deleted_at', 0)
                ->get()
                ->getRowArray();

            if (!$pm) {
                $this->db->transRollback();
                throw new RuntimeException('Không tìm thấy phiếu mượn cần gia hạn.');
            }
            if ($pm['trang_thai'] === 'Đã trả') {
                $this->db->transRollback();
                throw new RuntimeException('Phiếu mượn đã trả sách, không thể gia hạn.');
            }

            $renewCount = $this->db->table('gia_han_phieu_muon')
                ->where('phieu_muon_id', $pmId)
                ->countAllResults();

            if ($renewCount >= self::MAX_RENEWALS) {
                $this->db->transRollback();
                throw new RuntimeException('Phiếu mượn này đã đạt tối đa ' . self::MAX_RENEWALS . ' lần gia hạn.');
            }

            $hanTraCu = substr((string) ($pm['han_tra'] ?? ''), 0, 10);
            if (!$this->isValidDate($hanTraCu)) {
                $this->db->transRollback();
                throw new RuntimeException('Hạn trả hiện tại không hợp lệ.');
            }

            $baseDate = ($hanTraCu > $today) ? $hanTraCu : $today;
            $minDate  = (new DateTime($baseDate))->modify('+1 day')->format('Y-m-d');
            $maxDate  = (new DateTime($baseDate))->modify('+' . self::MAX_RENEW_DAYS . ' days')->format('Y-m-d');

            if ($hanTraMoi < $minDate || $hanTraMoi > $maxDate) {
                $this->db->transRollback();
                throw new RuntimeException(
                    'Hạn trả mới phải từ ' . date('d/m/Y', strtotime($minDate))
                    . ' đến tối đa ' . date('d/m/Y', strtotime($maxDate))
                    . ' (mỗi lần gia hạn tối đa ' . self::MAX_RENEW_DAYS . ' ngày).'
                );
            }

            $soNgayGiaHan = $this->diffDays($hanTraCu, $hanTraMoi);

            $inserted = $this->db->table('gia_han_phieu_muon')->insert([
                'ma_gh'           => 'T' . bin2hex(random_bytes(4)),
                'phieu_muon_id'   => $pmId,
                'user_id'         => $userId,
                'han_tra_cu'      => $hanTraCu,
                'han_tra_moi'     => $hanTraMoi,
                'so_ngay_gia_han' => $soNgayGiaHan,
                'ly_do'           => ($lyDo !== '') ? mb_substr($lyDo, 0, 255) : null,
            ]);
            $ghId        = $inserted ? (int) $this->db->insertID() : 0;
            $maGh        = $ghId > 0 ? sprintf('GH%03d', $ghId) : '';

            $updatedCode = $ghId > 0 && $this->db->table('gia_han_phieu_muon')
                ->where('id', $ghId)
                ->update(['ma_gh' => $maGh]);

            $updated = $this->db->table('phieu_muon')
                ->where('id', $pmId)
                ->where('deleted_at', 0)
                ->update([
                    'han_tra'    => $hanTraMoi,
                    'trang_thai' => 'Đang mượn',
                ]);

            if (!$inserted || !$updatedCode || !$updated || $this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new RuntimeException('Không thể lưu dữ liệu gia hạn phiếu mượn.');
            }

            $this->db->transCommit();

            return [
                'ma_gh'   => $maGh,
                'ma_pm'   => $this->formatBorrowCode($pm),
                'han_moi' => $hanTraMoi,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    // ============== LẬP / THU / MIỄN GIẢM / XÓA MỀM PHIẾU PHẠT ==============
    public function createFine(array $input, int $userId, string $today): array
    {
        if (!$this->userExists($userId)) {
            throw new RuntimeException('Tài khoản nhân viên xử lý không hợp lệ.');
        }

        $pmId     = (int) ($input['phieu_muon_id'] ?? 0);
        $loaiPhat = trim((string) ($input['loai_phat'] ?? 'Quá hạn'));
        $lyDo     = trim((string) ($input['ly_do'] ?? ''));
        $ghiChu   = trim((string) ($input['ghi_chu'] ?? ''));
        $rawMoney = trim((string) ($input['so_tien_phat'] ?? ''));

        if ($pmId <= 0) {
            throw new RuntimeException('Vui lòng chọn phiếu mượn.');
        }
        if (!in_array($loaiPhat, self::VALID_FINE_TYPES, true)) {
            throw new RuntimeException('Loại phạt không hợp lệ.');
        }

        $this->db->transBegin();

        try {
            $pm = $this->db->table('phieu_muon')
                ->where('id', $pmId)
                ->where('deleted_at', 0)
                ->get()
                ->getRowArray();

            if (!$pm) {
                $this->db->transRollback();
                throw new RuntimeException('Phiếu mượn không tồn tại hoặc đã bị thu hồi.');
            }

            $returnRow = $this->db->table('phieu_tra')
                ->select('id, ngay_tra')
                ->where('phieu_muon_id', $pmId)
                ->where('deleted_at', 0)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();

            $phieuTraId = $returnRow ? (int) $returnRow['id'] : null;

            if ($loaiPhat === 'Quá hạn') {
                $dupCount = $this->db->table('phieu_phat')
                    ->where('phieu_muon_id', $pmId)
                    ->where('loai_phat', 'Quá hạn')
                    ->where('trang_thai', 'Chưa thu')
                    ->where('deleted_at', 0)
                    ->countAllResults();

                if ($dupCount > 0) {
                    $this->db->transRollback();
                    throw new RuntimeException('Phiếu mượn này đang có phiếu phạt Quá hạn chưa thu. Vui lòng xử lý phiếu cũ trước.');
                }

                $hanTra = substr((string) ($pm['han_tra'] ?? ''), 0, 10);
                if ($pm['trang_thai'] === 'Đã trả' && $returnRow && !empty($returnRow['ngay_tra'])) {
                    $soNgayQuaHan = max(0, $this->diffDays($hanTra, substr((string) $returnRow['ngay_tra'], 0, 10)));
                } else {
                    $soNgayQuaHan = max(0, $this->diffDays($hanTra, $today));
                }

                if ($soNgayQuaHan <= 0) {
                    $this->db->transRollback();
                    throw new RuntimeException('Phiếu mượn này hiện không có ngày quá hạn để tính phạt tự động.');
                }

                $billedRow = $this->db->table('phieu_phat')
                    ->select('COALESCE(SUM(so_ngay_qua_han), 0) AS billed_days', false)
                    ->where('phieu_muon_id', $pmId)
                    ->where('loai_phat', 'Quá hạn')
                    ->whereIn('trang_thai', ['Đã thu', 'Miễn giảm'])
                    ->where('deleted_at', 0)
                    ->get()
                    ->getRowArray();

                $billedDays   = (int) ($billedRow['billed_days'] ?? 0);
                $billableDays = $soNgayQuaHan - $billedDays;

                if ($billableDays <= 0) {
                    $this->db->transRollback();
                    throw new RuntimeException('Toàn bộ số ngày quá hạn (' . $soNgayQuaHan . ' ngày) của phiếu này đã được lập và xử lý phạt.');
                }

                $mucPhatMoiNgay = self::FINE_PER_DAY;
                $soTienPhat     = $billableDays * $mucPhatMoiNgay;
                $soNgayQuaHan   = $billableDays;
                if ($lyDo === '') {
                    $lyDo = $billedDays > 0
                        ? 'Phạt quá hạn bổ sung ' . $billableDays . ' ngày (đã xử lý ' . $billedDays . ' ngày trước đó)'
                        : 'Trả sách quá hạn ' . $billableDays . ' ngày';
                }
            } else {
                $cleanMoney = str_replace([',', '.', ' '], '', $rawMoney);
                if ($cleanMoney === '' || !ctype_digit($cleanMoney) || (float) $cleanMoney <= 0) {
                    $this->db->transRollback();
                    throw new RuntimeException('Vui lòng nhập số tiền phạt hợp lệ (lớn hơn 0).');
                }
                if ($lyDo === '') {
                    $this->db->transRollback();
                    throw new RuntimeException('Vui lòng nhập lý do phạt đối với loại "' . $loaiPhat . '".');
                }

                $soNgayQuaHan   = 0;
                $mucPhatMoiNgay = 0;
                $soTienPhat     = (float) $cleanMoney;
            }

            $inserted = $this->insert([
                'ma_pp'             => 'T' . bin2hex(random_bytes(4)),
                'phieu_muon_id'     => $pmId,
                'phieu_tra_id'      => $phieuTraId,
                'user_id'           => $userId,
                'nguoi_thu_id'      => null,
                'loai_phat'         => $loaiPhat,
                'so_ngay_qua_han'   => $soNgayQuaHan,
                'muc_phat_moi_ngay' => $mucPhatMoiNgay,
                'so_tien_phat'      => $soTienPhat,
                'ly_do'             => mb_substr($lyDo, 0, 255),
                'trang_thai'        => 'Chưa thu',
                'ngay_thu'          => null,
                'ghi_chu'           => ($ghiChu !== '') ? mb_substr($ghiChu, 0, 255) : null,
                'deleted_at'        => 0,
            ]);

            if ($inserted === false) {
                $errMsg = trim((string) ($this->db->error()['message'] ?? ''));
                $this->db->transRollback();
                throw new RuntimeException(
                    'Không thể lập phiếu phạt.' . ($errMsg !== '' ? ' (' . $errMsg . ')' : '')
                );
            }

            $ppId = (int) $this->getInsertID();
            if ($ppId <= 0) {
                $this->db->transRollback();
                throw new RuntimeException('Không lấy được ID phiếu phạt vừa tạo.');
            }

            $maPp        = sprintf('PP%03d', $ppId);
            $updatedCode = $this->db->table($this->table)
                ->where('id', $ppId)
                ->update(['ma_pp' => $maPp]);

            if ($updatedCode === false || $this->db->transStatus() === false) {
                $errMsg = trim((string) ($this->db->error()['message'] ?? ''));
                $this->db->transRollback();
                throw new RuntimeException(
                    'Không thể cập nhật mã phiếu phạt.' . ($errMsg !== '' ? ' (' . $errMsg . ')' : '')
                );
            }

            $this->db->transCommit();

            return [
                'ma_pp'        => $maPp,
                'ma_pm'        => $this->formatBorrowCode($pm),
                'so_tien_phat' => $soTienPhat,
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function collectFine(int $fineId, string $ngayThu, string $ghiChu, int $userId, string $today): array
    {
        if (!$this->userExists($userId)) {
            throw new RuntimeException('Tài khoản nhân viên xử lý không hợp lệ.');
        }

        if ($ngayThu === '') {
            $ngayThu = $today;
        }
        if (!$this->isValidDate($ngayThu)) {
            throw new RuntimeException('Ngày thu phạt không đúng định dạng (YYYY-MM-DD).');
        }
        if ($ngayThu > $today) {
            throw new RuntimeException('Ngày thu phạt không được lớn hơn hôm nay (' . date('d/m/Y', strtotime($today)) . ').');
        }

        $fine = $this->where('deleted_at', 0)->find($fineId);
        if (!$fine) {
            throw new RuntimeException('Không tìm thấy phiếu phạt.');
        }
        if ($fine['trang_thai'] !== 'Chưa thu') {
            throw new RuntimeException('Phiếu phạt "' . $fine['ma_pp'] . '" đã được xử lý trước đó.');
        }

        $finalNote = ($ghiChu !== '') ? mb_substr($ghiChu, 0, 255) : ($fine['ghi_chu'] ?? null);

        $updated = $this->db->table($this->table)
            ->where('id', $fineId)
            ->where('deleted_at', 0)
            ->where('trang_thai', 'Chưa thu')
            ->update([
                'trang_thai'   => 'Đã thu',
                'ngay_thu'     => $ngayThu,
                'nguoi_thu_id' => $userId,
                'ghi_chu'      => $finalNote,
            ]);

        if (!$updated || $this->db->affectedRows() <= 0) {
            throw new RuntimeException('Không thể cập nhật trạng thái thu tiền (có thể phiếu đã được thu trước đó).');
        }

        return [
            'ma_pp'        => (string) $fine['ma_pp'],
            'so_tien_phat' => (float) $fine['so_tien_phat'],
        ];
    }

    public function waiveFine(int $fineId, string $ghiChu, int $userId): array
    {
        if (!$this->userExists($userId)) {
            throw new RuntimeException('Tài khoản xử lý không hợp lệ.');
        }
        if ($ghiChu === '') {
            throw new RuntimeException('Vui lòng nhập lý do miễn giảm phạt.');
        }

        $fine = $this->where('deleted_at', 0)->find($fineId);
        if (!$fine) {
            throw new RuntimeException('Không tìm thấy phiếu phạt.');
        }
        if ($fine['trang_thai'] !== 'Chưa thu') {
            throw new RuntimeException('Chỉ có thể miễn giảm phiếu phạt đang ở trạng thái "Chưa thu".');
        }

        $updated = $this->db->table($this->table)
            ->where('id', $fineId)
            ->where('deleted_at', 0)
            ->where('trang_thai', 'Chưa thu')
            ->update([
                'trang_thai'   => 'Miễn giảm',
                'ngay_thu'     => null,
                'nguoi_thu_id' => $userId,
                'ghi_chu'      => mb_substr($ghiChu, 0, 255),
            ]);

        if (!$updated || $this->db->affectedRows() <= 0) {
            throw new RuntimeException('Không thể cập nhật miễn giảm cho phiếu phạt này.');
        }

        return ['ma_pp' => (string) $fine['ma_pp']];
    }

    public function softDeleteFine(int $fineId): array
    {
        $fine = $this->where('deleted_at', 0)->find($fineId);
        if (!$fine) {
            throw new RuntimeException('Không tìm thấy phiếu phạt hoặc đã bị xóa.');
        }

        $updated = $this->db->table($this->table)
            ->where('id', $fineId)
            ->where('deleted_at', 0)
            ->update(['deleted_at' => 1]);

        if (!$updated || $this->db->affectedRows() <= 0) {
            throw new RuntimeException('Không thể xóa mềm phiếu phạt này.');
        }

        return ['ma_pp' => (string) $fine['ma_pp']];
    }
}