<?php

namespace App\Models;

use CodeIgniter\Model;

class AccountModel extends Model
{
    protected $table                  = 'accounts';
    protected $primaryKey             = 'id';
    protected $useAutoIncrement       = true;
    protected $returnType             = 'array';
    protected $useSoftDeletes         = false;
    protected $useTimestamps          = false;
    protected $allowedFields          = ['user_id', 'username', 'password', 'trang_thai', 'deleted_at'];
    protected bool $updateOnlyChanged = false;

    // Áp dụng bộ lọc chung ($deletedAt = 0: lọc thêm s.deleted_at = 0; $deletedAt = 1: lấy cả tài khoản có nhân viên đã thu hồi)
    public function applyFilter($builder, string $keyword, string $vai_tro, string $trang_thai, int $deletedAt = 0): void
    {
        $builder->where('a.deleted_at', $deletedAt);

        if ($deletedAt === 0) {
            $builder->where('s.deleted_at', 0);
        }

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('a.username', $keyword)
                ->orLike('s.ho_ten', $keyword)
                ->orLike('s.ma_nv', $keyword);

            if (preg_match('/^TK0*(\d+)$/i', $keyword, $matches)) {
                $builder->orWhere('a.id', (int) $matches[1]);
            }

            $builder->groupEnd();
        }

        if ($vai_tro !== '') {
            $builder->where('s.vai_tro', $vai_tro);
        }

        if ($trang_thai !== '') {
            $builder->where('a.trang_thai', $trang_thai);
        }
    }

    // Lấy danh sách tài khoản đang hoạt động kèm thông tin nhân viên
    public function getAccount(string $keyword, string $vai_tro, string $trang_thai, int $limit, int $offset): array
    {
        $builder = $this->db->table('accounts a')
            ->select('a.id, a.user_id, a.username, a.trang_thai, s.ma_nv, s.ho_ten, s.vai_tro')
            ->join('users s', 's.id = a.user_id', 'left')
            ->orderBy('a.id', 'ASC')
            ->limit($limit, $offset);

        $this->applyFilter($builder, $keyword, $vai_tro, $trang_thai, 0);

        return $builder->get()->getResultArray();
    }

    // Đếm tổng số tài khoản đang hoạt động phục vụ phân trang
    public function countAccount(string $keyword = '', string $vai_tro = '', string $trang_thai = ''): int
    {
        $builder = $this->db->table('accounts a')
            ->join('users s', 's.id = a.user_id', 'left');

        $this->applyFilter($builder, $keyword, $vai_tro, $trang_thai, 0);

        return $builder->countAllResults();
    }

    // Lấy danh sách tài khoản đã thu hồi kèm trạng thái nhân viên sở hữu (không lấy cột password)
    public function getTrashedAccounts(string $keyword, string $vai_tro, string $trang_thai, int $limit, int $offset): array
    {
        $builder = $this->db->table('accounts a')
            ->select('a.id, a.user_id, a.username, a.trang_thai, s.id AS owner_id, s.ma_nv, s.ho_ten, s.vai_tro, s.deleted_at AS user_deleted')
            ->join('users s', 's.id = a.user_id', 'left')
            ->orderBy('a.id', 'ASC')
            ->limit($limit, $offset);

        $this->applyFilter($builder, $keyword, $vai_tro, $trang_thai, 1);

        return $builder->get()->getResultArray();
    }

    // Đếm tổng số tài khoản đã thu hồi
    public function countTrashedAccounts(string $keyword = '', string $vai_tro = '', string $trang_thai = ''): int
    {
        $builder = $this->db->table('accounts a')
            ->join('users s', 's.id = a.user_id', 'left');

        $this->applyFilter($builder, $keyword, $vai_tro, $trang_thai, 1);

        return $builder->countAllResults();
    }

    public function getAllUsersWithAccountStatus(): array
    {
        return $this->db->table('users u')
            ->select('u.id, u.ma_nv, u.ho_ten, u.vai_tro, a.id AS account_id')
            ->join('accounts a', 'a.user_id = u.id AND a.deleted_at = 0', 'left')
            ->where('u.deleted_at', 0)
            ->orderBy('u.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    // Sinh mã tài khoản kế tiếp (TKxxx)
    public function getNextCode(): string
    {
        $maxRow = $this->db->table($this->table)
            ->selectMax('id')
            ->get()
            ->getRowArray();
        $nextId = (int) ($maxRow['id'] ?? 0) + 1;

        $query = $this->db->query(
            "SELECT AUTO_INCREMENT FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'accounts'"
        );
        $row  = $query->getRowArray();
        $aiId = (int) ($row['AUTO_INCREMENT'] ?? 0);

        if ($aiId > $nextId) {
            $nextId = $aiId;
        }

        return sprintf('TK%03d', $nextId);
    }

    // Kiểm tra nhân viên tồn tại (bao gồm trạng thái xóa mềm)
    public function findUserById(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        return $this->db->table('users')
            ->select('id, ma_nv, ho_ten, vai_tro, deleted_at')
            ->where('id', $userId)
            ->get()
            ->getRowArray();
    }

    // Kiểm tra nhân viên đã có tài khoản chưa ($onlyDeleted = null: kiểm tra cả bảng)
    public function findAccountByUserId(int $userId, int $excludeId = 0, ?int $onlyDeleted = null): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $builder = $this->db->table($this->table)
            ->where('user_id', $userId);

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        return $builder->get()->getRowArray();
    }

    // Kiểm tra tên đăng nhập tồn tại hay chưa ($onlyDeleted = null: kiểm tra cả bảng)
    public function findAccountByUsername(string $username, int $excludeId = 0, ?int $onlyDeleted = null): ?array
    {
        if ($username === '') {
            return null;
        }

        $builder = $this->db->table($this->table)
            ->where('username', $username);

        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        if ($onlyDeleted !== null) {
            $builder->where('deleted_at', $onlyDeleted);
        }

        return $builder->get()->getRowArray();
    }

    // Xóa mềm tài khoản (deleted_at: 0 -> 1)
    public function softDeleteAccount(int $id): bool
    {
        $updated = $this->db->table($this->table)
            ->where('id', $id)
            ->where('deleted_at', 0)
            ->update(['deleted_at' => 1]);

        return $updated && $this->db->affectedRows() > 0;
    }

    // Khôi phục tài khoản (deleted_at: 1 -> 0)
    public function restoreAccount(int $id): bool
    {
        $updated = $this->db->table($this->table)
            ->where('id', $id)
            ->where('deleted_at', 1)
            ->update(['deleted_at' => 0]);

        return $updated && $this->db->affectedRows() > 0;
    }

    // Xóa hẳn tài khoản đang ở trạng thái đã thu hồi (giữ nguyên hồ sơ nhân viên trong bảng users)
    public function forceDeleteAccount(int $id): bool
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