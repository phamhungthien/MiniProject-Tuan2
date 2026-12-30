<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class AddOverdueAndFineTables extends Migration
{
    public function up()
    {
        $tableAttrs = [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ];

        // 1. Bảng lịch sử gia hạn phiếu mượn
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => false,
                'auto_increment' => true,
            ],
            'ma_gh' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'phieu_muon_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
            ],
            'han_tra_cu' => [
                'type' => 'DATE',
            ],
            'han_tra_moi' => [
                'type' => 'DATE',
            ],
            'so_ngay_gia_han' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
            ],
            'ly_do' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ma_gh');
        $this->forge->addKey('phieu_muon_id');
        $this->forge->addKey('user_id');
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('phieu_muon_id', 'phieu_muon', 'id', 'CASCADE', 'RESTRICT', 'fk_gia_han_phieu_muon');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_gia_han_user');
        $this->forge->createTable('gia_han_phieu_muon', true, $tableAttrs);

        // 2. Bảng phiếu phạt
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => false,
                'auto_increment' => true,
            ],
            'ma_pp' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'phieu_muon_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
            ],
            'phieu_tra_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
                'default'    => null,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
            ],
            'nguoi_thu_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'null'       => true,
                'default'    => null,
            ],
            'loai_phat' => [
                'type'       => 'ENUM',
                'constraint' => ['Quá hạn', 'Hư hỏng', 'Mất sách', 'Khác'],
                'default'    => 'Quá hạn',
            ],
            'so_ngay_qua_han' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => false,
                'default'    => 0,
            ],
            'muc_phat_moi_ngay' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,0',
                'default'    => 0,
            ],
            'so_tien_phat' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,0',
                'default'    => 0,
            ],
            'ly_do' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
            ],
            'trang_thai' => [
                'type'       => 'ENUM',
                'constraint' => ['Chưa thu', 'Đã thu', 'Miễn giảm'],
                'default'    => 'Chưa thu',
            ],
            'ngay_thu' => [
                'type'    => 'DATE',
                'null'    => true,
                'default' => null,
            ],
            'ghi_chu' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
            ],
            'deleted_at' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'created_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
            'updated_at' => [
                'type'    => 'DATETIME',
                'default' => new RawSql('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ma_pp');
        $this->forge->addKey('phieu_muon_id');
        $this->forge->addKey('phieu_tra_id');
        $this->forge->addKey('user_id');
        $this->forge->addKey('nguoi_thu_id');
        $this->forge->addKey(['deleted_at', 'trang_thai', 'loai_phat']);
        $this->forge->addForeignKey('phieu_muon_id', 'phieu_muon', 'id', 'CASCADE', 'RESTRICT', 'fk_phieu_phat_phieu_muon');
        $this->forge->addForeignKey('phieu_tra_id', 'phieu_tra', 'id', 'CASCADE', 'SET NULL', 'fk_phieu_phat_phieu_tra');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_phieu_phat_user');
        $this->forge->addForeignKey('nguoi_thu_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_phieu_phat_nguoi_thu');
        $this->forge->createTable('phieu_phat', true, $tableAttrs);

        // 3. Index tối ưu truy vấn quá hạn trên phieu_muon
        $hasIdx = $this->db->query(
            "SHOW INDEX FROM `phieu_muon` WHERE Key_name = 'idx_phieu_muon_overdue'"
        )->getRowArray();

        if (!$hasIdx) {
            $this->db->query(
                'ALTER TABLE `phieu_muon` ADD INDEX `idx_phieu_muon_overdue` (`deleted_at`, `trang_thai`, `han_tra`)'
            );
        }
    }

    public function down()
    {
        $this->forge->dropTable('phieu_phat', true);
        $this->forge->dropTable('gia_han_phieu_muon', true);

        $hasIdx = $this->db->query(
            "SHOW INDEX FROM `phieu_muon` WHERE Key_name = 'idx_phieu_muon_overdue'"
        )->getRowArray();

        if ($hasIdx) {
            $this->db->query('ALTER TABLE `phieu_muon` DROP INDEX `idx_phieu_muon_overdue`');
        }
    }
}