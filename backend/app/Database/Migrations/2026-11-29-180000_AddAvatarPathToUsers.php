<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAvatarPathToUsers extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('users')) {
            throw new \RuntimeException('USERS_TABLE_MISSING');
        }

        if ($this->db->fieldExists('avatar_path', 'users')) {
            throw new \RuntimeException('AVATAR_COLUMN_ALREADY_EXISTS');
        }

        $this->forge->addColumn('users', [
            'avatar_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'default'    => null,
            ],
        ]);
    }

    public function down()
    {
        throw new \RuntimeException(
            'Avatar rollback requires separate data preservation review.'
        );
    }
}