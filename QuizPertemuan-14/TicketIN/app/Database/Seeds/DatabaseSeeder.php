<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder produksi: hanya role + satu akun admin awal.
 * Kredensial admin diambil dari env (ADMIN_EMAIL / ADMIN_PASSWORD) bila tersedia.
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call(RoleSeeder::class);

        $email = env('ADMIN_EMAIL', 'admin@tiketin.test');
        if ($this->db->table('users')->where('email', $email)->countAllResults() > 0) {
            return;
        }
        $password = env('ADMIN_PASSWORD') ?: bin2hex(random_bytes(6));
        $roleId   = $this->db->table('roles')->where('role_name', 'admin')->get()->getRow('id');
        (new \App\Models\UserModel())->insert([
            'role_id'  => $roleId,
            'name'     => 'Super Admin',
            'email'    => $email,
            'password' => $password,
            'status'   => 'active',
        ]);

        if (is_cli()) {
            \CodeIgniter\CLI\CLI::write("Admin dibuat: {$email} / {$password}", 'green');
        }
    }
}
