<?php

namespace App\Models;

use CodeIgniter\Model;

class PublisherModel extends Model
{
    protected $table                  = 'nxb';
    protected $primaryKey             = 'id';
    protected $useAutoIncrement       = true;
    protected $returnType             = 'array';
    protected $useSoftDeletes         = false;
    protected $useTimestamps          = false;
    protected $allowedFields          = ['ma_nxb', 'ten_nxb', 'email', 'dia_chi', 'so_dien_thoai', 'deleted_at'];
    protected bool $updateOnlyChanged = false;

    // Bộ lọc chung theo trạng thái deleted_at (0: đang hoạt động, 1: đã thu hồi)
    private function applyFilters($builder, string $keyword, int $deletedAt = 0): void
    {
        $builder->where('n.deleted_at', $deletedAt);

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('n.ma_nxb', $keyword)
                ->orLike('n.ten_nxb', $keyword)
                ->orLike('n.email', $keyword)
                ->orLike('n.so_dien_thoai', $keyword);

            if (preg_match('/^NXB0*(\d+)$/i', $keyword, $matches)) {
                $builder->orWhere('n.id', (int) $matches[1]);
            }

            $builder->groupEnd();
        }
    }

    // Lấy danh sách nhà xuất bản đang hoạt động kèm số đầu sách
    public function getPublishersWithBookCount(string $keyword, int $limit, int $offset): array
    {
        $builder = $this->db->table('nxb n')
            ->select('n.id, n.ma_nxb, n.ten_nxb, n.email, n.dia_chi, n.so_dien_thoai, n.deleted_at, COUNT(DISTINCT s.id) AS so_dau_sach')
            ->join('sach s', 's.nxb_id = n.id AND s.deleted_at = 0', 'left')
            ->groupBy(['n.id', 'n.ma_nxb', 'n.ten_nxb', 'n.email', 'n.dia_chi', 'n.so_dien_thoai', 'n.deleted_at'])
            ->orderBy('n.id', 'ASC')
            ->limit($limit, $offset);

        $this->applyFilters($builder, $keyword, 0);

        return $builder->get()->getResultArray();
    }

    // Đếm tổng số NXB đang hoạt động phục vụ phân trang
    public function countPublishers(string $keyword = ''): int
    {
        $builder = $this->db->table('nxb n');
        $this->applyFilters($builder, $keyword, 0);

        return $builder->countAllResults();
    }

    // Lấy danh sách NXB đã thu hồi kèm số đầu sách đang hoạt động & tổng đầu sách liên kết
    public function getTrashedPublishersWithBookCount(string $keyword, int $limit, int $offset): array
    {
        $builder = $this->db->table('nxb n')
            ->select('n.id, n.ma_nxb, n.ten_nxb, n.email, n.dia_chi, n.so_dien_thoai, n.deleted_at')
            ->select('COUNT(DISTINCT s.id) AS so_dau_sach_tong, COUNT(DISTINCT CASE WHEN s.deleted_at = 0 THEN s.id END) AS so_dau_sach_active', false)
            ->join('sach s', 's.nxb_id = n.id', 'left')
            ->groupBy(['n.id', 'n.ma_nxb', 'n.ten_nxb', 'n.email', 'n.dia_chi', 'n.so_dien_thoai', 'n.deleted_at'])
            ->orderBy('n.id', 'ASC')
            ->limit($limit, $offset);

        $this->applyFilters($builder, $keyword, 1);

        return $builder->get()->getResultArray();
    }

    // Đếm tổng số NXB đã thu hồi
    public function countTrashedPublishers(string $keyword = ''): int
    {
        $builder = $this->db->table('nxb n');
        $this->applyFilters($builder, $keyword, 1);

        return $builder->countAllResults();
    }

    // Kiểm tra mã NXB đã tồn tại chưa ($onlyDeleted = null: kiểm tra cả bảng)
    public function isCodeExists(string $maNxb, int $excludeId = 0, ?int $onlyDeleted = null): bool
    {
        $builder = $this->db->table($this->table)->where('ma_nxb', $maNxb);

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        return $builder->countAllResults() > 0;
    }

    // Sinh mã nhà xuất bản kế tiếp (NXBxxx)
    public function getNextCode(): string
    {
        $maxRow = $this->db->table($this->table)
            ->selectMax('id')
            ->get()
            ->getRowArray();
        $nextId = (int) ($maxRow['id'] ?? 0) + 1;

        $query = $this->db->query(
            "SELECT AUTO_INCREMENT FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'nxb'"
        );
        $row  = $query->getRowArray();
        $aiId = (int) ($row['AUTO_INCREMENT'] ?? 0);

        if ($aiId > $nextId) {
            $nextId = $aiId;
        }

        while ($this->isCodeExists(sprintf('NXB%03d', $nextId))) {
            $nextId++;
        }

        return sprintf('NXB%03d', $nextId);
    }

    // Tìm nhà xuất bản trùng tên (không phân biệt hoa/thường và khoảng trắng đầu cuối)
    public function findDuplicateByName(string $tenNxb, int $excludeId = 0, ?int $onlyDeleted = null): ?array
    {
        $builder = $this->db->table($this->table)
            ->select('id, ma_nxb, ten_nxb, deleted_at');

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        $rows   = $builder->get()->getResultArray();
        $target = mb_strtolower(trim($tenNxb), 'UTF-8');

        foreach ($rows as $row) {
            if (mb_strtolower(trim((string) $row['ten_nxb']), 'UTF-8') === $target) {
                return $row;
            }
        }

        return null;
    }

    // Tìm nhà xuất bản trùng email (không phân biệt hoa/thường)
    public function findByEmail(string $email, int $excludeId = 0, ?int $onlyDeleted = null): ?array
    {
        $target = mb_strtolower(trim($email), 'UTF-8');
        if ($target === '') {
            return null;
        }

        $builder = $this->db->table($this->table)
            ->select('id, ma_nxb, ten_nxb, email, deleted_at')
            ->where('email IS NOT NULL', null, false);

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        foreach ($builder->get()->getResultArray() as $row) {
            if (mb_strtolower(trim((string) $row['email']), 'UTF-8') === $target) {
                return $row;
            }
        }

        return null;
    }

    // Tìm nhà xuất bản trùng số điện thoại
    public function findByPhone(string $phone, int $excludeId = 0, ?int $onlyDeleted = null): ?array
    {
        if ($phone === '') {
            return null;
        }

        $builder = $this->db->table($this->table)
            ->select('id, ma_nxb, ten_nxb, so_dien_thoai, deleted_at')
            ->where('so_dien_thoai', $phone);

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        return $builder->get()->getRowArray();
    }

    // Đếm số đầu sách đang hoạt động thuộc nhà xuất bản
    public function countActiveBooksByPublisher(int $publisherId): int
    {
        return $this->db->table('sach')
            ->where('nxb_id', $publisherId)
            ->where('deleted_at', 0)
            ->countAllResults();
    }

    // Đếm toàn bộ đầu sách (kể cả sách đã xóa mềm) thuộc nhà xuất bản
    public function countAllBooksByPublisher(int $publisherId): int
    {
        return $this->db->table('sach')
            ->where('nxb_id', $publisherId)
            ->countAllResults();
    }

    // Xóa mềm nhà xuất bản (deleted_at: 0 -> 1)
    public function softDeletePublisher(int $id): bool
    {
        return $this->db->table($this->table)
            ->where('id', $id)
            ->where('deleted_at', 0)
            ->update(['deleted_at' => 1]);
    }

    // Khôi phục nhà xuất bản (deleted_at: 1 -> 0)
    public function restorePublisher(int $id): bool
    {
        return $this->db->table($this->table)
            ->where('id', $id)
            ->where('deleted_at', 1)
            ->update(['deleted_at' => 0]);
    }

    // Xóa hẳn nhà xuất bản đang ở trạng thái đã thu hồi
    public function forceDeletePublisher(int $id): bool
    {
        return $this->db->table($this->table)
            ->where('id', $id)
            ->where('deleted_at', 1)
            ->delete();
    }
}