<?php

namespace App\Models;

use CodeIgniter\Model;

class EmployeeModel extends Model
{
    protected $table                  = 'users';
    protected $primaryKey             = 'id';
    protected $useAutoIncrement       = true;
    protected $returnType             = 'array';
    protected $useSoftDeletes         = false;
    protected $useTimestamps          = false;
    protected $allowedFields          = ['ma_nv', 'ho_ten', 'email', 'so_dien_thoai', 'vai_tro', 'deleted_at'];
    protected bool $updateOnlyChanged = false;

    // Áp dụng bộ lọc chung theo trạng thái deleted_at (0: đang hoạt động, 1: đã thu hồi)
    private function applyFilters($builder, string $keyword, string $vai_tro, int $deletedAt = 0): void
    {
        $builder->where('users.deleted_at', $deletedAt);

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('users.ma_nv', $keyword)
                ->orLike('users.ho_ten', $keyword)
                ->orLike('users.email', $keyword)
                ->orLike('users.so_dien_thoai', $keyword)
                ->groupEnd();
        }

        if ($vai_tro !== '') {
            $builder->where('users.vai_tro', $vai_tro);
        }
    }

    // Lấy danh sách nhân viên đang hoạt động (tìm kiếm, lọc vai trò, phân trang)
    public function getEmployee(string $keyword, string $vai_tro, int $limit, int $offset): array
    {
        $builder = $this->db->table('users')
            ->select('users.*')
            ->orderBy('users.id', 'ASC')
            ->limit($limit, $offset);

        $this->applyFilters($builder, $keyword, $vai_tro, 0);

        return $builder->get()->getResultArray();
    }

    // Đếm tổng số nhân viên đang hoạt động phục vụ phân trang
    public function countEmployee(string $keyword = '', string $vai_tro = ''): int
    {
        $builder = $this->db->table('users');
        $this->applyFilters($builder, $keyword, $vai_tro, 0);

        return $builder->countAllResults();
    }

    // Lấy danh sách nhân viên đã thu hồi kèm số lượng tài khoản liên kết trong bảng accounts
    public function getTrashedEmployees(string $keyword, string $vai_tro, int $limit, int $offset): array
    {
        $builder = $this->db->table('users')
            ->select('users.*')
            ->select('(SELECT COUNT(*) FROM accounts a WHERE a.user_id = users.id) AS so_tai_khoan_tong', false)
            ->select('(SELECT COUNT(*) FROM accounts a WHERE a.user_id = users.id AND a.deleted_at = 0) AS so_tai_khoan_active', false)
            ->select('(SELECT COUNT(*) FROM accounts a WHERE a.user_id = users.id AND a.deleted_at = 1) AS so_tai_khoan_trash', false)
            ->orderBy('users.id', 'ASC')
            ->limit($limit, $offset);

        $this->applyFilters($builder, $keyword, $vai_tro, 1);

        return $builder->get()->getResultArray();
    }

    // Đếm tổng số nhân viên đã thu hồi
    public function countTrashedEmployees(string $keyword = '', string $vai_tro = ''): int
    {
        $builder = $this->db->table('users');
        $this->applyFilters($builder, $keyword, $vai_tro, 1);

        return $builder->countAllResults();
    }

    // Đếm số tài khoản liên kết đang hoạt động của nhân viên
    public function countActiveAccountsByUser(int $userId): int
    {
        return $this->db->table('accounts')
            ->where('user_id', $userId)
            ->where('deleted_at', 0)
            ->countAllResults();
    }

    // Đếm số tài khoản liên kết đã thu hồi của nhân viên
    public function countTrashedAccountsByUser(int $userId): int
    {
        return $this->db->table('accounts')
            ->where('user_id', $userId)
            ->where('deleted_at', 1)
            ->countAllResults();
    }

    // Sinh mã nhân viên kế tiếp (SAxxx cho super_admin, NVxxx cho nv/qtv)
    public function getNextCode(string $vaiTro = 'nv'): string
    {
        $maxRow = $this->db->table($this->table)
            ->selectMax('id')
            ->get()
            ->getRowArray();
        $nextId = (int) ($maxRow['id'] ?? 0) + 1;

        $query = $this->db->query(
            "SELECT AUTO_INCREMENT FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'"
        );
        $row  = $query->getRowArray();
        $aiId = (int) ($row['AUTO_INCREMENT'] ?? 0);

        if ($aiId > $nextId) {
            $nextId = $aiId;
        }

        $prefix = ($vaiTro === 'super_admin') ? 'SA' : 'NV';

        // Đảm bảo mã sinh ra không trùng với các mã đã có trong bảng (kể cả đã thu hồi)
        while ($this->isCodeExists(sprintf('%s%03d', $prefix, $nextId))) {
            $nextId++;
        }

        return sprintf('%s%03d', $prefix, $nextId);
    }

    // Kiểm tra mã nhân viên đã tồn tại chưa ($onlyDeleted = null: kiểm tra cả bảng)
    public function isCodeExists(string $maNv, int $excludeId = 0, ?int $onlyDeleted = null): bool
    {
        $builder = $this->db->table($this->table)->where('ma_nv', $maNv);

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        return $builder->countAllResults() > 0;
    }

    // Tìm nhân viên theo email ($onlyDeleted = null: kiểm tra cả bảng)
    public function findByEmail(string $email, int $excludeId = 0, ?int $onlyDeleted = null): ?array
    {
        $target = mb_strtolower(trim($email), 'UTF-8');
        if ($target === '') {
            return null;
        }

        $builder = $this->db->table($this->table)->where('email', $target);

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        return $builder->get()->getRowArray();
    }

    // Tìm nhân viên theo số điện thoại ($onlyDeleted = null: kiểm tra cả bảng)
    public function findByPhone(string $phone, int $excludeId = 0, ?int $onlyDeleted = null): ?array
    {
        $target = trim($phone);
        if ($target === '') {
            return null;
        }

        $builder = $this->db->table($this->table)->where('so_dien_thoai', $target);

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        return $builder->get()->getRowArray();
    }

    // Xóa mềm nhân viên (deleted_at: 0 -> 1) đồng bộ cả tài khoản liên kết đang hoạt động
    public function softDeleteEmployee(int $id, int &$trashedAccounts = 0): bool
    {
        $trashedAccounts = 0;
        $this->db->transBegin();

        try {
            $updated = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 0)
                ->update(['deleted_at' => 1]);

            if (!$updated || $this->db->affectedRows() <= 0) {
                $this->db->transRollback();
                return false;
            }

            $this->db->table('accounts')
                ->where('user_id', $id)
                ->where('deleted_at', 0)
                ->update(['deleted_at' => 1]);

            $trashedAccounts = $this->db->affectedRows();

            if ($this->db->transStatus() === false) {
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

    // Khôi phục nhân viên (deleted_at: 1 -> 0) và tùy chọn khôi phục tài khoản liên kết đã thu hồi
    public function restoreEmployee(int $id, bool $restoreAccounts = false, int &$restoredAccounts = 0): bool
    {
        $restoredAccounts = 0;
        $this->db->transBegin();

        try {
            $updated = $this->db->table($this->table)
                ->where('id', $id)
                ->where('deleted_at', 1)
                ->update(['deleted_at' => 0]);

            if (!$updated || $this->db->affectedRows() <= 0) {
                $this->db->transRollback();
                return false;
            }

            if ($restoreAccounts) {
                $this->db->table('accounts')
                    ->where('user_id', $id)
                    ->where('deleted_at', 1)
                    ->update(['deleted_at' => 0]);

                $restoredAccounts = $this->db->affectedRows();
            }

            if ($this->db->transStatus() === false) {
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

    // Xóa hẳn nhân viên đang thu hồi (xóa đồng thời các tài khoản đã thu hồi liên kết trong transaction)
    public function forceDeleteEmployee(int $id, int &$deletedAccounts = 0): bool
    {
        $deletedAccounts = 0;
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

            $activeAccounts = $this->db->table('accounts')
                ->where('user_id', $id)
                ->where('deleted_at', 0)
                ->countAllResults();

            if ($activeAccounts > 0) {
                $this->db->transRollback();
                return false;
            }

            $this->db->table('accounts')
                ->where('user_id', $id)
                ->where('deleted_at', 1)
                ->delete();

            $deletedAccounts = $this->db->affectedRows();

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