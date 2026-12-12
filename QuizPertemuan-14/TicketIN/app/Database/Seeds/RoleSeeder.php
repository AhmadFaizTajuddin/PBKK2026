<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run()
    {
        $now   = date('Y-m-d H:i:s');
        $roles = [
            ['role_name' => 'admin', 'description' => 'Super Admin: akses penuh'],
            ['role_name' => 'organizer', 'description' => 'Event Organizer: mengelola acara miliknya'],
            ['role_name' => 'officer', 'description' => 'Ticket Officer: memindai dan memvalidasi tiket'],
            ['role_name' => 'customer', 'description' => 'Customer: memesan tiket'],
        ];
        foreach ($roles as $r) {
            if ($this->db->table('roles')->where('role_name', $r['role_name'])->countAllResults() === 0) {
                $this->db->table('roles')->insert($r + ['created_at' => $now, 'updated_at' => $now]);
            }
        }
    }
}
