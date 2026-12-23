<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\BaseConnection;

class AddAnhBiaToSach extends Migration
{
    public function up()
    {
        /** @var BaseConnection $db */
        $db = $this->db;

        if (!$db->fieldExists('anh_bia', 'sach')) {
            $this->forge->addColumn('sach', [
                'anh_bia' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'tac_gia',
                ],
            ]);
        }
    }

    public function down()
    {
        /** @var BaseConnection $db */
        $db = $this->db;

        if ($db->fieldExists('anh_bia', 'sach')) {
            $this->forge->dropColumn('sach', 'anh_bia');
        }
    }
}