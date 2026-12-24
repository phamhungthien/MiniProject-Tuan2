<?php

namespace App\Models;

use CodeIgniter\Model;

class AuthModel extends Model
{
    protected $table            = 'accounts';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false;
    protected $allowedFields    = ['password'];

    public function findByUsernameForLogin(string $username): ?array
    {
        $row = $this->db->table('accounts a')
            ->select(
                'a.id AS account_id, a.user_id, a.username, a.password, a.trang_thai, a.deleted_at AS acc_deleted_at, '
                . 'u.ma_nv, u.ho_ten, u.email, u.so_dien_thoai, u.vai_tro, u.deleted_at AS user_deleted_at'
            )
            ->join('users u', 'u.id = a.user_id', 'inner')
            ->where('a.username', $username)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function findSessionAccount(int $accountId): ?array
    {
        if ($accountId <= 0) {
            return null;
        }

        $row = $this->db->table('accounts a')
            ->select(
                'a.id AS account_id, a.user_id, a.username, a.trang_thai, a.deleted_at AS acc_deleted_at, '
                . 'u.ma_nv, u.ho_ten, u.email, u.so_dien_thoai, u.vai_tro, u.deleted_at AS user_deleted_at'
            )
            ->join('users u', 'u.id = a.user_id', 'inner')
            ->where('a.id', $accountId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function findAccountWithPasswordById(int $accountId): ?array
    {
        if ($accountId <= 0) {
            return null;
        }

        $row = $this->db->table('accounts a')
            ->select(
                'a.id AS account_id, a.user_id, a.username, a.password, a.trang_thai, a.deleted_at AS acc_deleted_at, '
                . 'u.ma_nv, u.ho_ten, u.email, u.so_dien_thoai, u.vai_tro, u.deleted_at AS user_deleted_at'
            )
            ->join('users u', 'u.id = a.user_id', 'inner')
            ->where('a.id', $accountId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function updatePassword(int $accountId, string $plainPassword): bool
    {
        if($accountId <=0) return false;
        return $this->db->table('accounts')
            ->where('id', $accountId)
            ->update([
                'password' => password_hash($plainPassword, PASSWORD_DEFAULT),
            ]);
    }
}