<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSuratMasukMetadata extends Migration
{
    public function up()
    {
        $fields = [];

        if (!$this->db->fieldExists(
            'tanggal_diterima',
            'surat_masuk'
        )) {
            $fields['tanggal_diterima'] = [
                'type' => 'DATE',
                'null' => true,
                'default' => null,
                'after' => 'tanggal',
            ];
        }

        if (!$this->db->fieldExists(
            'sifat_surat',
            'surat_masuk'
        )) {
            $fields['sifat_surat'] = [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => true,
                'default' => null,
                'after' => 'klasifikasi',
            ];
        }

        if ($fields !== []) {
            $this->forge->addColumn(
                'surat_masuk',
                $fields
            );
        }
    }

    public function down()
    {
        throw new \RuntimeException(
            'Rollback metadata surat masuk memerlukan '
            . 'backup dan persetujuan eksplisit.'
        );
    }
}
