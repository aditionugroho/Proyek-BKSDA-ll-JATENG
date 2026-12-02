<?php
namespace App\Database\Migrations;
use CodeIgniter\Database\Migration;
class CreatePengumuman extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type'=>'INT','unsigned'=>true],
            'text' => ['type'=>'VARCHAR','constraint'=>500],
            'speed' => ['type'=>'INT'],
            'enabled' => ['type'=>'TINYINT'],
            'audience' => ['type'=>'VARCHAR','constraint'=>100],
            'updated_by' => ['type'=>'BIGINT','unsigned'=>true,'null'=>true],
            'created_at' => ['type'=>'DATETIME'],
            'updated_at' => ['type'=>'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->createTable('pengumuman');
    }
    public function down()
    {
        $this->forge->dropTable('pengumuman');
    }
}
