<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBanners extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'title'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'subtitle'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'image'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'link_url'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'button_label' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'credit'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'sort_order'   => ['type' => 'SMALLINT', 'default' => 0],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['is_active', 'sort_order']);
        $this->forge->createTable('banners');
    }

    public function down(): void
    {
        $this->forge->dropTable('banners', true);
    }
}
