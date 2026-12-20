<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table                  = 'the_loai_sach';
    protected $primaryKey             = 'id';
    protected $useAutoIncrement       = true;
    protected $returnType             = 'array';
    protected $useSoftDeletes         = false;
    protected $useTimestamps          = false;
    protected $allowedFields          = ['ma_tl', 'ten_the_loai', 'deleted_at'];
    protected bool $updateOnlyChanged = false;

    // Bộ lọc chung theo trạng thái deleted_at (0: đang hoạt động, 1: đã thu hồi)
    private function applyFilters($builder, string $keyword, int $deletedAt = 0): void
    {
        $builder->where('tl.deleted_at', $deletedAt);

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('tl.ma_tl', $keyword)
                ->orLike('tl.ten_the_loai', $keyword);

            if (preg_match('/^TL0*(\d+)$/i', $keyword, $matches)) {
                $builder->orWhere('tl.id', (int) $matches[1]);
            }

            $builder->groupEnd();
        }
    }

    // Lấy danh sách thể loại đang hoạt động kèm số đầu sách
    public function getCategoriesWithBookCount(string $keyword, int $limit, int $offset): array
    {
        $builder = $this->db->table('the_loai_sach tl')
            ->select('tl.id, tl.ma_tl, tl.ten_the_loai, tl.deleted_at, COUNT(DISTINCT s.id) AS so_dau_sach')
            ->join('sach_the_loai stl', 'stl.the_loai_id = tl.id', 'left')
            ->join('sach s', 's.id = stl.sach_id AND s.deleted_at = 0', 'left')
            ->groupBy(['tl.id', 'tl.ma_tl', 'tl.ten_the_loai', 'tl.deleted_at'])
            ->orderBy('tl.id', 'ASC')
            ->limit($limit, $offset);

        $this->applyFilters($builder, $keyword, 0);

        return $builder->get()->getResultArray();
    }

    // Đếm tổng số thể loại đang hoạt động phục vụ phân trang
    public function countCategories(string $keyword = ''): int
    {
        $builder = $this->db->table('the_loai_sach tl');
        $this->applyFilters($builder, $keyword, 0);

        return $builder->countAllResults();
    }

    // Lấy danh sách thể loại đã thu hồi kèm số đầu sách đang hoạt động & tổng đầu sách đang gắn
    public function getTrashedCategoriesWithBookCount(string $keyword, int $limit, int $offset): array
    {
        $builder = $this->db->table('the_loai_sach tl')
            ->select('tl.id, tl.ma_tl, tl.ten_the_loai, tl.deleted_at, COUNT(DISTINCT stl.sach_id) AS so_dau_sach_tong, COUNT(DISTINCT s.id) AS so_dau_sach_active')
            ->join('sach_the_loai stl', 'stl.the_loai_id = tl.id', 'left')
            ->join('sach s', 's.id = stl.sach_id AND s.deleted_at = 0', 'left')
            ->groupBy(['tl.id', 'tl.ma_tl', 'tl.ten_the_loai', 'tl.deleted_at'])
            ->orderBy('tl.id', 'ASC')
            ->limit($limit, $offset);

        $this->applyFilters($builder, $keyword, 1);

        return $builder->get()->getResultArray();
    }

    // Đếm tổng số thể loại đã thu hồi
    public function countTrashedCategories(string $keyword = ''): int
    {
        $builder = $this->db->table('the_loai_sach tl');
        $this->applyFilters($builder, $keyword, 1);

        return $builder->countAllResults();
    }

    // Tìm thể loại trùng tên ($onlyDeleted = null: kiểm tra cả bảng)
    public function findDuplicateByName(string $tenTheLoai, int $excludeId = 0, ?int $onlyDeleted = null): ?array
    {
        $builder = $this->db->table($this->table)
            ->select('id, ma_tl, ten_the_loai, deleted_at');

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        $rows   = $builder->get()->getResultArray();
        $target = mb_strtolower(trim($tenTheLoai), 'UTF-8');

        foreach ($rows as $row) {
            if (mb_strtolower(trim((string) $row['ten_the_loai']), 'UTF-8') === $target) {
                return $row;
            }
        }

        return null;
    }

    // Đếm số đầu sách chưa xóa mềm gắn với thể loại
    public function countActiveBooksByCategory(int $categoryId): int
    {
        return $this->db->table('sach_the_loai stl')
            ->join('sach s', 's.id = stl.sach_id', 'inner')
            ->where('stl.the_loai_id', $categoryId)
            ->where('s.deleted_at', 0)
            ->countAllResults();
    }

    // Đếm toàn bộ đầu sách đang gắn với thể loại (kể cả sách đã xóa mềm)
    public function countAllBooksByCategory(int $categoryId): int
    {
        return $this->db->table('sach_the_loai')
            ->where('the_loai_id', $categoryId)
            ->countAllResults();
    }

    // Xóa mềm thể loại (deleted_at: 0 -> 1)
    public function softDeleteCategory(int $id): bool
    {
        return $this->db->table($this->table)
            ->where('id', $id)
            ->where('deleted_at', 0)
            ->update(['deleted_at' => 1]);
    }

    // Khôi phục thể loại (deleted_at: 1 -> 0)
    public function restoreCategory(int $id): bool
    {
        return $this->db->table($this->table)
            ->where('id', $id)
            ->where('deleted_at', 1)
            ->update(['deleted_at' => 0]);
    }

    // Xóa hẳn thể loại đang ở trạng thái đã thu hồi
    public function forceDeleteCategory(int $id): bool
    {
        return $this->db->table($this->table)
            ->where('id', $id)
            ->where('deleted_at', 1)
            ->delete();
    }

    // Kiểm tra mã thể loại đã tồn tại chưa ($onlyDeleted = null: kiểm tra cả bảng)
    public function isCodeExists(string $maTl, int $excludeId = 0, ?int $onlyDeleted = null): bool
    {
        $builder = $this->db->table($this->table)->where('ma_tl', $maTl);

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        return $builder->countAllResults() > 0;
    }

    // Sinh mã thể loại kế tiếp (TLxxx)
    public function getNextCode(): string
    {
        $maxRow = $this->db->table($this->table)
            ->selectMax('id')
            ->get()
            ->getRowArray();
        $nextId = (int) ($maxRow['id'] ?? 0) + 1;

        $query = $this->db->query(
            "SELECT AUTO_INCREMENT FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'the_loai_sach'"
        );
        $row  = $query->getRowArray();
        $aiId = (int) ($row['AUTO_INCREMENT'] ?? 0);

        if ($aiId > $nextId) {
            $nextId = $aiId;
        }

        while ($this->isCodeExists(sprintf('TL%03d', $nextId))) {
            $nextId++;
        }

        return sprintf('TL%03d', $nextId);
    }
}