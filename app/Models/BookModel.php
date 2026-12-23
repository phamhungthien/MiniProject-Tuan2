<?php

namespace App\Models;

use CodeIgniter\Model;
use RuntimeException;

class BookModel extends Model
{
    protected $table                  = 'sach';
    protected $primaryKey             = 'id';
    protected $useAutoIncrement       = true;
    protected $returnType             = 'array';
    protected $useSoftDeletes         = false;
    protected $useTimestamps          = false;
    protected $allowedFields          = ['ma_sach', 'ten_sach', 'tac_gia', 'anh_bia', 'so_luong', 'trang_thai', 'nxb_id', 'deleted_at'];
    protected bool $updateOnlyChanged = false;

    private function applyFilters(
        $builder,
        string $keyword,
        string $theLoai,
        string $nxb,
        string $trangThai,
        int $deletedAt = 0
    ): void {
        $builder->where('s.deleted_at', $deletedAt);

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('s.ma_sach', $keyword)
                ->orLike('s.ten_sach', $keyword)
                ->orLike('s.tac_gia', $keyword)
                ->groupEnd();
        }

        if ($theLoai !== '' && (int) $theLoai > 0) {
            $theLoaiId = (int) $theLoai;
            $builder->where(
                "EXISTS (SELECT 1 FROM sach_the_loai stl WHERE stl.sach_id = s.id AND stl.the_loai_id = {$theLoaiId})",
                null,
                false
            );
        }

        if ($nxb !== '' && (int) $nxb > 0) {
            $builder->where('s.nxb_id', (int) $nxb);
        }

        // Trạng thái 'Sẵn sàng' / 'Tạm hết' luôn đồng bộ theo số lượng (trừ 'Sách hỏng')
        if ($trangThai === 'Sách hỏng') {
            $builder->where('s.trang_thai', 'Sách hỏng');
        } elseif ($trangThai === 'Tạm hết') {
            $builder->where('s.trang_thai !=', 'Sách hỏng')
                ->where('s.so_luong <=', 0);
        } elseif ($trangThai === 'Sẵn sàng') {
            $builder->where('s.trang_thai !=', 'Sách hỏng')
                ->where('s.so_luong >', 0);
        }
    }

    public function getBooks(string $keyword, string $theLoai, string $nxb, string $trangThai, int $limit, int $offset): array
    {
        $builder = $this->db->table('sach s')
            ->select('s.*, n.ten_nxb, n.deleted_at AS nxb_deleted')
            ->join('nxb n', 's.nxb_id = n.id', 'left')
            ->orderBy('s.id', 'ASC')
            ->limit($limit, $offset);

        $this->applyFilters($builder, $keyword, $theLoai, $nxb, $trangThai, 0);

        $books = $builder->get()->getResultArray();

        if (empty($books)) {
            return [];
        }

        $sachIds       = array_column($books, 'id');
        $categoriesMap = $this->getBookCategoriesMap($sachIds);

        foreach ($books as &$book) {
            $cats                  = $categoriesMap[$book['id']] ?? [];
            $book['the_loai_list'] = $cats;
            $book['the_loai_ids']  = array_column($cats, 'id');
        }
        unset($book);

        return $books;
    }

    public function getTrashedBooks(string $keyword, string $theLoai, string $nxb, string $trangThai, int $limit, int $offset): array
    {
        $builder = $this->db->table('sach s')
            ->select('s.*, n.ten_nxb, n.deleted_at AS nxb_deleted')
            ->join('nxb n', 's.nxb_id = n.id', 'left')
            ->orderBy('s.id', 'ASC')
            ->limit($limit, $offset);

        $this->applyFilters($builder, $keyword, $theLoai, $nxb, $trangThai, 1);

        $books = $builder->get()->getResultArray();

        if (empty($books)) {
            return [];
        }

        $sachIds       = array_column($books, 'id');
        $categoriesMap = $this->getBookCategoriesMap($sachIds);
        $borrowMap     = $this->getBorrowCountsMap($sachIds);

        foreach ($books as &$book) {
            $bookId                        = (int) $book['id'];
            $cats                          = $categoriesMap[$bookId] ?? [];
            $borrowInfo                    = $borrowMap[$bookId] ?? ['total_rows' => 0, 'total_slips' => 0, 'active_slips' => 0];
            $book['the_loai_list']         = $cats;
            $book['the_loai_ids']          = array_column($cats, 'id');
            $book['so_dong_ct_phieu_muon'] = $borrowInfo['total_rows'];
            $book['so_phieu_muon_tong']    = $borrowInfo['total_slips'];
            $book['so_phieu_muon_chua_tra'] = $borrowInfo['active_slips'];
        }
        unset($book);

        return $books;
    }

    public function getBookCategoriesMap(array $sachIds): array
    {
        if (empty($sachIds)) {
            return [];
        }

        $rows = $this->db->table('sach_the_loai stl')
            ->select('stl.sach_id, tl.id AS the_loai_id, tl.ten_the_loai, tl.deleted_at')
            ->join('the_loai_sach tl', 'tl.id = stl.the_loai_id', 'inner')
            ->whereIn('stl.sach_id', array_map('intval', $sachIds))
            ->orderBy('tl.id', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['sach_id']][] = [
                'id'           => (int) $row['the_loai_id'],
                'ten_the_loai' => $row['ten_the_loai'],
                'deleted_at'   => (int) $row['deleted_at'],
            ];
        }

        return $map;
    }

    public function getBorrowCountsMap(array $sachIds): array
    {
        if (empty($sachIds)) {
            return [];
        }

        $rows = $this->db->table('chi_tiet_phieu_muon ct')
            ->select('ct.sach_id, COUNT(*) AS total_rows, COUNT(DISTINCT ct.phieu_muon_id) AS total_slips', false)
            ->select("COUNT(DISTINCT CASE WHEN pm.deleted_at = 0 AND pm.trang_thai != 'Đã trả' THEN ct.phieu_muon_id END) AS active_slips", false)
            ->join('phieu_muon pm', 'pm.id = ct.phieu_muon_id', 'left')
            ->whereIn('ct.sach_id', array_map('intval', $sachIds))
            ->groupBy('ct.sach_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['sach_id']] = [
                'total_rows'   => (int) $row['total_rows'],
                'total_slips'  => (int) $row['total_slips'],
                'active_slips' => (int) $row['active_slips'],
            ];
        }

        return $map;
    }

    public function countBooks(string $keyword = '', string $theLoai = '', string $nxb = '', string $trangThai = ''): int
    {
        $builder = $this->db->table('sach s');
        $this->applyFilters($builder, $keyword, $theLoai, $nxb, $trangThai, 0);

        return $builder->countAllResults();
    }

    public function countTrashedBooks(string $keyword = '', string $theLoai = '', string $nxb = '', string $trangThai = ''): int
    {
        $builder = $this->db->table('sach s');
        $this->applyFilters($builder, $keyword, $theLoai, $nxb, $trangThai, 1);

        return $builder->countAllResults();
    }

    public function getAllCategories(bool $onlyActive = true): array
    {
        $builder = $this->db->table('the_loai_sach')->orderBy('id', 'ASC');
        if ($onlyActive) {
            $builder->where('deleted_at', 0);
        }

        return $builder->get()->getResultArray();
    }

    public function getAllPublishers(bool $onlyActive = true): array
    {
        $builder = $this->db->table('nxb')->orderBy('id', 'ASC');
        if ($onlyActive) {
            $builder->where('deleted_at', 0);
        }

        return $builder->get()->getResultArray();
    }

    public function filterActiveCategoryIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $v): bool => $v > 0
        )));

        if (empty($cleanIds)) {
            return [];
        }

        $rows = $this->db->table('the_loai_sach')
            ->select('id')
            ->whereIn('id', $cleanIds)
            ->where('deleted_at', 0)
            ->get()
            ->getResultArray();

        return array_map('intval', array_column($rows, 'id'));
    }

    public function isActivePublisherExists(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        return $this->db->table('nxb')
            ->where('id', $id)
            ->where('deleted_at', 0)
            ->countAllResults() > 0;
    }

    // Kiểm tra mã sách đã tồn tại chưa ($onlyDeleted = null: kiểm tra cả bảng)
    public function isCodeExists(string $maSach, int $excludeId = 0, ?int $onlyDeleted = null): bool
    {
        $builder = $this->db->table($this->table)->where('ma_sach', $maSach);

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        return $builder->countAllResults() > 0;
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
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sach'"
        );

        $row  = $query->getRowArray();
        $aiId = (int) ($row['AUTO_INCREMENT'] ?? 0);

        if ($aiId > $nextId) {
            $nextId = $aiId;
        }

        while ($this->isCodeExists(sprintf('Sach%03d', $nextId))) {
            $nextId++;
        }

        return sprintf('Sach%03d', $nextId);
    }

    // Lưu sách kèm theo thể loại sách qua transaction
    public function saveBookWithCategories(string $actionType, int $id, array $bookData, array $categoryIds): void
    {
        $this->db->transBegin();

        try {
            if ($actionType === 'add') {
                if ($this->insert($bookData) === false) {
                    throw new RuntimeException('Không thể thêm bản ghi sách mới!');
                }
                $sachId = (int) $this->getInsertID();
                if ($sachId <= 0) {
                    throw new RuntimeException('Không lấy được ID sách vừa thêm!');
                }
            } else {
                if ($this->update($id, $bookData) === false) {
                    throw new RuntimeException('Không thể cập nhật bản ghi sách!');
                }
                $sachId = $id;
                $this->db->table('sach_the_loai')->where('sach_id', $sachId)->delete();
            }

            $rows = [];
            foreach ($categoryIds as $tlId) {
                $rows[] = [
                    'sach_id'     => $sachId,
                    'the_loai_id' => (int) $tlId,
                ];
            }

            if (!empty($rows)) {
                $this->db->table('sach_the_loai')->insertBatch($rows);
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new RuntimeException('Không thể lưu dữ liệu sách và thể loại!');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    // Kiểm tra sách có đang trong phiếu mượn chưa trả hay không
    public function isBeingBorrowed(int $bookId): bool
    {
        return $this->db->table('chi_tiet_phieu_muon ct')
            ->join('phieu_muon pm', 'pm.id = ct.phieu_muon_id', 'inner')
            ->where('ct.sach_id', $bookId)
            ->where('pm.deleted_at', 0)
            ->where('pm.trang_thai !=', 'Đã trả')
            ->countAllResults() > 0;
    }

    // Đếm toàn bộ dòng lịch sử mượn/trả tham chiếu sách (kể cả đã trả và phiếu đã xóa mềm)
    public function countAllBorrowRecordsByBook(int $bookId): int
    {
        return $this->db->table('chi_tiet_phieu_muon')
            ->where('sach_id', $bookId)
            ->countAllResults();
    }

    // Đếm số phiếu mượn chưa trả liên quan đến sách
    public function countActiveBorrowSlipsByBook(int $bookId): int
    {
        $row = $this->db->table('chi_tiet_phieu_muon ct')
            ->select('COUNT(DISTINCT ct.phieu_muon_id) AS cnt', false)
            ->join('phieu_muon pm', 'pm.id = ct.phieu_muon_id', 'inner')
            ->where('ct.sach_id', $bookId)
            ->where('pm.deleted_at', 0)
            ->where('pm.trang_thai !=', 'Đã trả')
            ->get()
            ->getRowArray();

        return (int) ($row['cnt'] ?? 0);
    }

    // Xóa mềm sách (deleted_at: 0 -> 1)
    public function softDeleteBook(int $id): bool
    {
        return $this->db->table($this->table)
            ->where('id', $id)
            ->where('deleted_at', 0)
            ->update(['deleted_at' => 1]);
    }

    // Khôi phục sách (deleted_at: 1 -> 0)
    public function restoreBook(int $id): bool
    {
        return $this->db->table($this->table)
            ->where('id', $id)
            ->where('deleted_at', 1)
            ->update(['deleted_at' => 0]);
    }

    // Xóa hẳn sách đang ở trạng thái đã thu hồi (dọn bảng trung gian sach_the_loai trong transaction)
    public function forceDeleteBook(int $id): bool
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

            $this->db->table('sach_the_loai')->where('sach_id', $id)->delete();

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