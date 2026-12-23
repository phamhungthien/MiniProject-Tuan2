<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLibrarySchema extends Migration
{
    public function up()
    {
        $tableAttrs = [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ];

        // 1. users
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'auto_increment' => true],
            'ma_nv'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'ho_ten'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'so_dien_thoai' => ['type' => 'VARCHAR', 'constraint' => 15],
            'vai_tro'       => ['type' => 'ENUM', 'constraint' => ['nv', 'qtv', 'super_admin'], 'default' => 'nv'],
            'deleted_at'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ma_nv', 'uk_users_ma_nv');
        $this->forge->addUniqueKey('email', 'email');
        $this->forge->addUniqueKey('so_dien_thoai', 'so_dien_thoai');
        $this->forge->addKey('deleted_at', false, false, 'idx_users_deleted_at');
        $this->forge->createTable('users', true, $tableAttrs);

        // 2. accounts
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'auto_increment' => true],
            'user_id'    => ['type' => 'INT'],
            'username'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'trang_thai' => ['type' => 'ENUM', 'constraint' => ['Hoạt động', 'Khóa'], 'default' => 'Hoạt động'],
            'deleted_at' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id', 'user_id');
        $this->forge->addUniqueKey('username', 'username');
        $this->forge->addKey('deleted_at', false, false, 'idx_accounts_deleted_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_accounts_user');
        $this->forge->createTable('accounts', true, $tableAttrs);

        // 3. the_loai_sach
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'auto_increment' => true],
            'ma_tl'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'ten_the_loai' => ['type' => 'VARCHAR', 'constraint' => 100],
            'deleted_at'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ma_tl', 'uk_the_loai_ma_tl');
        $this->forge->addKey('deleted_at', false, false, 'idx_the_loai_deleted_at');
        $this->forge->createTable('the_loai_sach', true, $tableAttrs);

        // 4. nxb
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'auto_increment' => true],
            'ma_nxb'        => ['type' => 'VARCHAR', 'constraint' => 20],
            'ten_nxb'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'email'         => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'dia_chi'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'so_dien_thoai' => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'deleted_at'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ma_nxb', 'uk_nxb_ma_nxb');
        $this->forge->addUniqueKey(['email', 'so_dien_thoai'], 'email');
        $this->forge->addKey('deleted_at', false, false, 'idx_nxb_deleted_at');
        $this->forge->createTable('nxb', true, $tableAttrs);

        // 5. sach
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'auto_increment' => true],
            'ma_sach'    => ['type' => 'VARCHAR', 'constraint' => 20],
            'ten_sach'   => ['type' => 'VARCHAR', 'constraint' => 200],
            'tac_gia'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'anh_bia'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'default' => null],
            'so_luong'   => ['type' => 'INT', 'default' => 0],
            'trang_thai' => ['type' => 'ENUM', 'constraint' => ['Sẵn sàng', 'Tạm hết', 'Sách hỏng'], 'default' => 'Sẵn sàng'],
            'nxb_id'     => ['type' => 'INT'],
            'deleted_at' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ma_sach', 'uk_sach_ma_sach');
        $this->forge->addKey('nxb_id', false, false, 'fk_sach_nxb');
        $this->forge->addKey('ten_sach', false, false, 'idx_sach_ten_sach');
        $this->forge->addKey('tac_gia', false, false, 'idx_sach_tac_gia');
        $this->forge->addKey('trang_thai', false, false, 'idx_sach_trang_thai');
        $this->forge->addKey('deleted_at', false, false, 'idx_sach_deleted_at');
        $this->forge->addForeignKey('nxb_id', 'nxb', 'id', 'CASCADE', 'RESTRICT', 'fk_sach_nxb');
        $this->forge->createTable('sach', true, $tableAttrs);

        // 6. sach_the_loai
        $this->forge->addField([
            'sach_id'     => ['type' => 'INT'],
            'the_loai_id' => ['type' => 'INT'],
        ]);
        $this->forge->addPrimaryKey(['sach_id', 'the_loai_id']);
        $this->forge->addKey('the_loai_id', false, false, 'idx_stl_the_loai_id');
        $this->forge->addForeignKey('sach_id', 'sach', 'id', 'CASCADE', 'CASCADE', 'fk_stl_sach');
        $this->forge->addForeignKey('the_loai_id', 'the_loai_sach', 'id', 'CASCADE', 'CASCADE', 'fk_stl_the_loai');
        $this->forge->createTable('sach_the_loai', true, $tableAttrs);

        // 7. phieu_muon
        $this->forge->addField([
            'id'                       => ['type' => 'INT', 'auto_increment' => true],
            'ma_pm'                    => ['type' => 'VARCHAR', 'constraint' => 20],
            'user_id'                  => ['type' => 'INT'],
            'ngay_muon'                => ['type' => 'DATE'],
            'han_tra'                  => ['type' => 'DATE'],
            'ho_ten_nguoi_muon'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'so_dien_thoai_nguoi_muon' => ['type' => 'VARCHAR', 'constraint' => 15],
            'email_nguoi_muon'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'trang_thai'               => ['type' => 'ENUM', 'constraint' => ['Đang mượn', 'Quá hạn', 'Đã trả'], 'default' => 'Đang mượn'],
            'deleted_at'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ma_pm', 'uk_phieu_muon_ma_pm');
        $this->forge->addKey('user_id', false, false, 'fk_phieu_muon_user');
        $this->forge->addKey('ho_ten_nguoi_muon', false, false, 'idx_pm_nguoi_muon');
        $this->forge->addKey('so_dien_thoai_nguoi_muon', false, false, 'idx_pm_sdt');
        $this->forge->addKey('trang_thai', false, false, 'idx_pm_trang_thai');
        $this->forge->addKey('han_tra', false, false, 'idx_pm_han_tra');
        $this->forge->addKey('deleted_at', false, false, 'idx_pm_deleted_at');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_phieu_muon_user');
        $this->forge->createTable('phieu_muon', true, $tableAttrs);

        // 8. chi_tiet_phieu_muon
        $this->forge->addField([
            'phieu_muon_id' => ['type' => 'INT'],
            'sach_id'       => ['type' => 'INT'],
            'so_luong'      => ['type' => 'INT', 'default' => 1],
        ]);
        $this->forge->addPrimaryKey(['phieu_muon_id', 'sach_id']);
        $this->forge->addKey('sach_id', false, false, 'fk_ctpm_sach');
        $this->forge->addForeignKey('phieu_muon_id', 'phieu_muon', 'id', 'CASCADE', 'CASCADE', 'fk_ctpm_phieu_muon');
        $this->forge->addForeignKey('sach_id', 'sach', 'id', 'CASCADE', 'RESTRICT', 'fk_ctpm_sach');
        $this->forge->createTable('chi_tiet_phieu_muon', true, $tableAttrs);

        // 9. phieu_tra
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'auto_increment' => true],
            'ma_pt'         => ['type' => 'VARCHAR', 'constraint' => 20],
            'phieu_muon_id' => ['type' => 'INT'],
            'user_id'       => ['type' => 'INT', 'null' => true],
            'ngay_tra'      => ['type' => 'DATE'],
            'ghi_chu'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'deleted_at'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ma_pt', 'uk_phieu_tra_ma_pt');
        $this->forge->addKey('phieu_muon_id', false, false, 'fk_phieu_tra_phieu_muon');
        $this->forge->addKey('ngay_tra', false, false, 'idx_pt_ngay_tra');
        $this->forge->addKey('deleted_at', false, false, 'idx_pt_deleted_at');
        $this->forge->addKey('user_id', false, false, 'fk_phieu_tra_user');
        $this->forge->addForeignKey('phieu_muon_id', 'phieu_muon', 'id', 'CASCADE', 'RESTRICT', 'fk_phieu_tra_phieu_muon');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_phieu_tra_user');
        $this->forge->createTable('phieu_tra', true, $tableAttrs);

        // 10. chi_tiet_phieu_tra
        $this->forge->addField([
            'phieu_tra_id' => ['type' => 'INT'],
            'sach_id'      => ['type' => 'INT'],
            'so_luong'     => ['type' => 'INT', 'default' => 1],
            'tinh_trang'   => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
        ]);
        $this->forge->addPrimaryKey(['phieu_tra_id', 'sach_id']);
        $this->forge->addKey('sach_id', false, false, 'fk_ctpt_sach');
        $this->forge->addForeignKey('phieu_tra_id', 'phieu_tra', 'id', 'CASCADE', 'CASCADE', 'fk_ctpt_phieu_tra');
        $this->forge->addForeignKey('sach_id', 'sach', 'id', 'CASCADE', 'RESTRICT', 'fk_ctpt_sach');
        $this->forge->createTable('chi_tiet_phieu_tra', true, $tableAttrs);
    }

    public function down()
    {
        $this->forge->dropTable('chi_tiet_phieu_tra', true);
        $this->forge->dropTable('phieu_tra', true);
        $this->forge->dropTable('chi_tiet_phieu_muon', true);
        $this->forge->dropTable('phieu_muon', true);
        $this->forge->dropTable('sach_the_loai', true);
        $this->forge->dropTable('sach', true);
        $this->forge->dropTable('nxb', true);
        $this->forge->dropTable('the_loai_sach', true);
        $this->forge->dropTable('accounts', true);
        $this->forge->dropTable('users', true);
    }
}