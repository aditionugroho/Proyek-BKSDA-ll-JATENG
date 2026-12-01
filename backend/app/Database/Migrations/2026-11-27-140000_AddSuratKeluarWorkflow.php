<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSuratKeluarWorkflow extends Migration
{
    public function up()
    {
        $columns = [
            'isi_surat' =>
                'LONGTEXT NULL',

            'sifat_surat' =>
                'VARCHAR(20) NULL',

            'penandatangan_id' =>
                'BIGINT UNSIGNED NULL',

            'penandatangan_nama' =>
                'VARCHAR(255) NULL',

            'penandatangan_jabatan' =>
                'VARCHAR(100) NULL',
        ];

        foreach ($columns as $column => $definition) {
            if (!$this->db->fieldExists(
                $column,
                'surat_keluar'
            )) {
                $this->db->query(
                    "ALTER TABLE `surat_keluar`
                    ADD COLUMN `$column` $definition"
                );
            }
        }

        if (!$this->db->tableExists(
            'surat_keluar_drafts'
        )) {
            $this->db->query("
                CREATE TABLE `surat_keluar_drafts` (
                    `id` BIGINT UNSIGNED
                        NOT NULL AUTO_INCREMENT,

                    `created_by` BIGINT UNSIGNED
                        NOT NULL,

                    `resort_id` BIGINT UNSIGNED
                        DEFAULT NULL,

                    `no_agenda` VARCHAR(50)
                        DEFAULT NULL,

                    `no_surat` VARCHAR(100)
                        DEFAULT NULL,

                    `tanggal` DATE DEFAULT NULL,

                    `tujuan` VARCHAR(255)
                        DEFAULT NULL,

                    `perihal` TEXT,

                    `klasifikasi` VARCHAR(100)
                        DEFAULT NULL,

                    `sifat_surat` VARCHAR(20)
                        DEFAULT NULL,

                    `isi_surat` LONGTEXT,

                    `penandatangan_id` BIGINT UNSIGNED
                        DEFAULT NULL,

                    `file_path` VARCHAR(255)
                        DEFAULT NULL,

                    `finalized_surat_id` BIGINT UNSIGNED
                        DEFAULT NULL,

                    `created_at` DATETIME DEFAULT NULL,

                    `updated_at` DATETIME DEFAULT NULL,

                    PRIMARY KEY (`id`),

                    KEY `idx_sk_draft_owner`
                        (`created_by`),

                    KEY `idx_sk_draft_resort`
                        (`resort_id`),

                    UNIQUE KEY `uq_sk_draft_finalized`
                        (`finalized_surat_id`),

                    CONSTRAINT `fk_sk_draft_owner`
                        FOREIGN KEY (`created_by`)
                        REFERENCES `users` (`id`)
                        ON DELETE RESTRICT
                        ON UPDATE CASCADE
                )
                ENGINE=InnoDB
                DEFAULT CHARSET=utf8mb4
                COLLATE=utf8mb4_unicode_ci
            ");
        }
    }

    public function down()
    {
        throw new \RuntimeException(
            'Rollback ADM-02 dinonaktifkan untuk melindungi data surat.'
        );
    }
}
