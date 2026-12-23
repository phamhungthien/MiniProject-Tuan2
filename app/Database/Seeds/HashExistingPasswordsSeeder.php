<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class HashExistingPasswordsSeeder extends Seeder
{
    public function run()
    {
        $rows = $this->db->table('accounts')
            ->select('id, username, password')
            ->get()
            ->getResultArray();

        $updated = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $pwd = (string) ($row['password'] ?? '');
            if ($pwd === '' || password_get_info($pwd)['algo'] !== null) {
                $skipped++;
                continue;
            }

            $this->db->table('accounts')
                ->where('id', (int) $row['id'])
                ->update([
                    'password' => password_hash($pwd, PASSWORD_DEFAULT),
                ]);

            $updated++;
        }

        echo "Hoan tat: da ma hoa {$updated} tai khoan, bo qua {$skipped} tai khoan (da hash hoac rong).\n";
    }
}