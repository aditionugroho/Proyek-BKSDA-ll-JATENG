<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\SuratKeluarDraftModel;
use App\Models\UserModel;
use App\Models\ResortModel;
use CodeIgniter\API\ResponseTrait;

class SuratKeluarDraftController extends BaseController
{
    use ResponseTrait;

    private function adminId(): ?int
    {
        $user = $this->getCurrentUser();

        if (!$user || $user['role'] !== 'admin') {
            return null;
        }

        return (int) $user['id'];
    }

    private function denied()
    {
        return $this->respond([
            'status' => false,
            'message' => 'Akses tidak diizinkan.',
        ], 403);
    }

    private function notFound()
    {
        return $this->respond([
            'status' => false,
            'message' => 'Draft tidak ditemukan.',
        ], 404);
    }

    private function validatePayload(array $data): array
    {
        $result = [];

        $limits = [
            'no_agenda' => 50,
            'no_surat' => 100,
            'tujuan' => 255,
            'perihal' => 10000,
            'klasifikasi' => 100,
            'isi_surat' => 100000,
        ];

        foreach ($limits as $field => $limit) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            if (
                $data[$field] !== null &&
                !is_string($data[$field])
            ) {
                throw new \InvalidArgumentException(
                    "$field harus berupa teks."
                );
            }

            $value = trim((string) $data[$field]);

            if (mb_strlen($value) > $limit) {
                throw new \InvalidArgumentException(
                    "$field melebihi batas panjang."
                );
            }

            $result[$field] = $value !== ''
                ? $value
                : null;
        }

        if (array_key_exists('tanggal', $data)) {
            $date = $data['tanggal'];

            if ($date === null || $date === '') {
                $result['tanggal'] = null;
            } else {
                if (!is_string($date)) {
                    throw new \InvalidArgumentException(
                        'Tanggal tidak valid.'
                    );
                }

                $parsed = \DateTime::createFromFormat(
                    '!Y-m-d',
                    $date
                );

                if (
                    !$parsed ||
                    $parsed->format('Y-m-d') !== $date
                ) {
                    throw new \InvalidArgumentException(
                        'Tanggal tidak valid.'
                    );
                }

                $result['tanggal'] = $date;
            }
        }

        if (array_key_exists('sifat_surat', $data)) {
            $sifat = $data['sifat_surat'];

            if ($sifat === '' || $sifat === null) {
                $result['sifat_surat'] = null;
            } elseif (!in_array(
                $sifat,
                ['biasa', 'penting', 'segera', 'rahasia'],
                true
            )) {
                throw new \InvalidArgumentException(
                    'Sifat surat tidak valid.'
                );
            } else {
                $result['sifat_surat'] = $sifat;
            }
        }

        foreach (
            ['resort_id', 'penandatangan_id'] as $field
        ) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $value = $data[$field];

            if (in_array(
                $value,
                [null, '', 0, '0'],
                true
            )) {
                $result[$field] = null;
                continue;
            }

            if (
                (!is_int($value) && !is_string($value)) ||
                !ctype_digit((string) $value) ||
                (int) $value < 1
            ) {
                throw new \InvalidArgumentException(
                    "$field tidak valid."
                );
            }

            $id = (int) $value;

            if ($field === 'resort_id') {
                $valid = (new ResortModel())
                    ->where('id', $id)
                    ->where('status', 1)
                    ->first();
            } else {
                $valid = (new UserModel())
                    ->where('id', $id)
                    ->where('role', 'kepala_seksi')
                    ->where('status', 1)
                    ->where('approval_status', 'approved')
                    ->first();
            }

            if (!$valid) {
                throw new \InvalidArgumentException(
                    "$field tidak tersedia atau tidak aktif."
                );
            }

            $result[$field] = $id;
        }

        return $result;
    }


    // FIX ADM-02.6 — lampiran draft, khusus pemilik.
    private function ownedDraft($id, int $owner): ?array
    {
        return (new SuratKeluarDraftModel())->where('id', (int) $id)
            ->where('created_by', $owner)->where('finalized_surat_id', null)->first();
    }

    private function draftFilePath(string $relative, int $id): ?string
    {
        if (!preg_match('#^surat_keluar_drafts/' . $id . '-[a-f0-9]{64}\.(pdf|docx|jpg|jpeg|png)$#D', $relative)) {
            return null;
        }
        $base = realpath(WRITEPATH . 'uploads/surat_keluar_drafts');
        $path = realpath(WRITEPATH . 'uploads/' . $relative);
        return $base && $path && str_starts_with($path, $base . DIRECTORY_SEPARATOR)
            && is_file($path) && is_readable($path) ? $path : null;
    }

    public function uploadFile($id)
    {
        $owner = $this->adminId();
        if (!$owner) return $this->denied();
        if (!$this->ownedDraft($id, $owner)) return $this->notFound();
        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid() || $file->hasMoved() || $file->getSize() < 1 || $file->getSize() > 10 * 1024 * 1024) {
            return $this->respond(['status'=>false,'message'=>'File tidak valid atau melebihi 10 MB.'], 422);
        }
        $ext = strtolower($file->getClientExtension());
        $mimes = ['pdf'=>['application/pdf'], 'jpg'=>['image/jpeg'], 'jpeg'=>['image/jpeg'], 'png'=>['image/png'], 'docx'=>['application/zip','application/vnd.openxmlformats-officedocument.wordprocessingml.document']];
        if (!isset($mimes[$ext]) || !in_array(strtolower($file->getMimeType()), $mimes[$ext], true)) {
            return $this->respond(['status'=>false,'message'=>'Format atau MIME file tidak valid.'], 422);
        }
        if ($ext === 'docx') {
            if (!class_exists(\ZipArchive::class)) return $this->respond(['status'=>false,'message'=>'PHP ZipArchive belum aktif.'], 500);
            $zip = new \ZipArchive();
            if ($zip->open($file->getTempName()) !== true) return $this->respond(['status'=>false,'message'=>'DOCX tidak valid.'], 422);
            $valid = $zip->locateName('[Content_Types].xml') !== false && $zip->locateName('word/document.xml') !== false;
            $zip->close();
            if (!$valid) return $this->respond(['status'=>false,'message'=>'DOCX tidak valid.'], 422);
        }
        $hash = hash_file('sha256', $file->getTempName());
        if (!$hash) return $this->respond(['status'=>false,'message'=>'Hash file gagal.'], 500);
        $name = (int) $id . '-' . $hash . '.' . $ext;
        $relative = 'surat_keluar_drafts/' . $name;
        $dir = WRITEPATH . 'uploads/surat_keluar_drafts';
        $db = \Config\Database::connect();
        try {
            if (!$db->transBegin()) throw new \RuntimeException('Transaksi gagal dimulai.');
            $draft = $db->query('SELECT id, file_path FROM surat_keluar_drafts WHERE id = ? AND created_by = ? AND finalized_surat_id IS NULL FOR UPDATE', [(int)$id,$owner])->getRowArray();
            if (!$draft) { $db->transRollback(); return $this->notFound(); }
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) throw new \RuntimeException('Folder gagal dibuat.');
            $existing = $this->draftFilePath($relative, (int)$id);
            if ($existing) {
                if (hash_file('sha256', $existing) !== $hash) throw new \RuntimeException('Hash storage tidak cocok.');
            } else {
                if (file_exists($dir . DIRECTORY_SEPARATOR . $name) || is_link($dir . DIRECTORY_SEPARATOR . $name)) throw new \RuntimeException('Path storage tidak valid.');
                if (!$file->move($dir, $name)) throw new \RuntimeException('File gagal dipindah.');
                $stored = $this->draftFilePath($relative, (int)$id);
                if (!$stored || hash_file('sha256', $stored) !== $hash) throw new \RuntimeException('Verifikasi file gagal.');
            }
            if (!$db->table('surat_keluar_drafts')->where('id',(int)$id)->where('created_by',$owner)->where('finalized_surat_id',null)->update(['file_path'=>$relative,'updated_at'=>date('Y-m-d H:i:s')]) || !$db->transStatus() || !$db->transCommit()) throw new \RuntimeException('Commit upload gagal.');
            return $this->respond(['status'=>true,'message'=>'Lampiran draft tersimpan.','data'=>['file_path'=>$relative]]);
        } catch (\Throwable $e) {
            $db->transRollback();
            // Jangan hapus file fisik ketika status commit belum pasti.
            log_message('error','Upload draft: '.$e->getMessage());
            return $this->respond(['status'=>false,'message'=>'Upload belum terkonfirmasi. Coba ulang file yang sama.'],500);
        }
    }

    private function serveDraftFile($id, bool $inline)
    {
        $owner = $this->adminId();
        if (!$owner) return $this->denied();
        $draft = $this->ownedDraft($id,$owner);
        if (!$draft) return $this->notFound();
        $path = $this->draftFilePath((string)($draft['file_path'] ?? ''),(int)$id);
        if (!$path) return $this->respond(['status'=>false,'message'=>'Lampiran tidak ditemukan.'],404);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mimes = ['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'];
        if ($inline && (!isset($mimes[$ext]) || (new \finfo(FILEINFO_MIME_TYPE))->file($path) !== $mimes[$ext])) return $this->respond(['status'=>false,'message'=>'Format tidak mendukung preview. Gunakan unduh.'],415);
        $response = $this->response->download($path,null,true)->setHeader('Cache-Control','private, no-store, max-age=0')->setHeader('X-Content-Type-Options','nosniff');
        if ($inline) return $response->inline()->setHeader('Content-Type',$mimes[$ext]);
        return $response;
    }

    public function downloadFile($id) { return $this->serveDraftFile($id,false); }
    public function previewFile($id) { return $this->serveDraftFile($id,true); }

    public function removeFile($id)
    {
        $owner = $this->adminId();
        if (!$owner) return $this->denied();
        $db = \Config\Database::connect();
        try {
            if (!$db->transBegin()) throw new \RuntimeException('Transaksi gagal dimulai.');
            $draft = $db->query('SELECT id FROM surat_keluar_drafts WHERE id = ? AND created_by = ? AND finalized_surat_id IS NULL FOR UPDATE', [(int)$id,$owner])->getRowArray();
            if (!$draft) { $db->transRollback(); return $this->notFound(); }
            if (!$db->table('surat_keluar_drafts')->where('id',(int)$id)->where('created_by',$owner)->where('finalized_surat_id',null)->update(['file_path'=>null,'updated_at'=>date('Y-m-d H:i:s')]) || !$db->transStatus() || !$db->transCommit()) throw new \RuntimeException('Commit gagal.');
            return $this->respond(['status'=>true,'message'=>'Referensi lampiran draft dilepas.']);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error','Remove draft attachment: '.$e->getMessage());
            return $this->respond(['status'=>false,'message'=>'Gagal melepas lampiran.'],500);
        }
    }


    // FIX ADM-02.7 — Finalisasi draft dengan transaksi.
    public function finalize($id)
    {
        $owner = $this->adminId();
        if (!$owner) return $this->denied();
        $db = \Config\Database::connect();
        try {
            if (!$db->transBegin()) throw new \RuntimeException('Transaksi gagal dimulai.');
            $draft = $db->query('SELECT * FROM surat_keluar_drafts WHERE id = ? AND created_by = ? FOR UPDATE', [(int)$id, $owner])->getRowArray();
            if (!$draft) { $db->transRollback(); return $this->notFound(); }
            if ($draft['finalized_surat_id'] !== null) {
                $saved = $db->table('surat_keluar')->where('id', $draft['finalized_surat_id'])->get()->getRowArray();
                $db->transRollback();
                if (!$saved) return $this->respond(['status'=>false,'message'=>'Draft sudah difinalisasi tetapi surat tidak ditemukan.'],409);
                return $this->respond(['status'=>true,'data'=>$saved,'message'=>'Draft sebelumnya sudah difinalisasi.']);
            }
            $data = $this->validatePayload($draft);
            foreach (['no_agenda','no_surat','tanggal','tujuan','perihal','klasifikasi','sifat_surat','isi_surat','resort_id','penandatangan_id'] as $field) {
                if (!isset($data[$field]) || $data[$field] === '') throw new \InvalidArgumentException($field . ' wajib diisi.');
            }
            if ($data['sifat_surat'] === 'rahasia') throw new \InvalidArgumentException('Finalisasi surat rahasia belum didukung kebijakan akses khusus.');
            $signer = $db->query("SELECT id, name, jabatan FROM users WHERE id = ? AND role = 'kepala_seksi' AND status = 1 AND approval_status = 'approved' FOR UPDATE", [$data['penandatangan_id']])->getRowArray();
            if (!$signer) throw new \InvalidArgumentException('Penandatangan tidak lagi memenuhi syarat.');
            if ($db->table('surat_keluar')->where('no_agenda',$data['no_agenda'])->countAllResults()) {
                $db->transRollback(); return $this->respond(['status'=>false,'message'=>'Nomor agenda sudah digunakan.'],409);
            }
            $data['created_by'] = $owner;
            $data['penandatangan_nama'] = $signer['name'];
            $data['penandatangan_jabatan'] = $signer['jabatan'];
            $data['file_path'] = null;
            if (!empty($draft['file_path'])) {
                $source = $this->draftFilePath($draft['file_path'], (int)$id);
                if (!$source) throw new \InvalidArgumentException('Lampiran draft tidak ditemukan.');
                $hash = hash_file('sha256',$source);
                $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION));
                if (!$hash || basename($source) !== (int)$id . '-' . $hash . '.' . $ext) throw new \RuntimeException('Hash lampiran tidak cocok.');
                $dir = WRITEPATH . 'uploads/surat_keluar';
                if (!is_dir($dir) && !mkdir($dir,0775,true) && !is_dir($dir)) throw new \RuntimeException('Folder surat gagal dibuat.');
                $name = 'draft-' . (int)$id . '-' . bin2hex(random_bytes(16)) . '.' . $ext;
                $dest = $dir . DIRECTORY_SEPARATOR . $name;
                if (file_exists($dest) || !copy($source,$dest) || hash_file('sha256',$dest) !== $hash) throw new \RuntimeException('Salinan lampiran gagal diverifikasi.');
                $data['file_path'] = 'surat_keluar/' . $name;
            }
            $now = date('Y-m-d H:i:s');
            $data['created_at'] = $now; $data['updated_at'] = $now;
            if (!$db->table('surat_keluar')->insert($data)) throw new \RuntimeException('Insert surat gagal.');
            $suratId = (int)$db->insertID();
            if (!$suratId || !$db->table('surat_keluar_drafts')->where('id',(int)$id)->where('created_by',$owner)->where('finalized_surat_id',null)->update(['finalized_surat_id'=>$suratId,'updated_at'=>$now]) || $db->affectedRows() !== 1) throw new \RuntimeException('Finalisasi draft gagal.');
            if (!$db->table('activity_logs')->insert(['user_id'=>$owner,'aktivitas'=>'create','modul'=>'surat_keluar','referensi_id'=>$suratId,'deskripsi'=>'Finalisasi draft surat keluar.','ip_address'=>$this->request->getIPAddress(),'created_at'=>$now])) throw new \RuntimeException('Audit log gagal.');
            $recipients = $db->table('users')->select('id')->where('role','kepala_seksi')->where('status',1)->where('approval_status','approved')->get()->getResultArray();
            foreach ($recipients as $recipient) {
                if (!$db->table('notifikasi')->insert(['user_id'=>$recipient['id'],'pesan'=>'Surat keluar baru telah diregistrasikan.','tipe'=>'surat_keluar_baru','is_read'=>0,'created_at'=>$now])) throw new \RuntimeException('Notifikasi gagal.');
            }
            $saved = $db->table('surat_keluar')->where('id',$suratId)->get()->getRowArray();
            if (!$saved || !$db->transStatus() || !$db->transCommit()) throw new \RuntimeException('Commit finalisasi gagal.');
            return $this->respondCreated(['status'=>true,'data'=>$saved,'message'=>'Draft berhasil difinalisasi.']);
        } catch (\InvalidArgumentException $e) {
            $db->transRollback(); return $this->respond(['status'=>false,'message'=>$e->getMessage()],422);
        } catch (\Throwable $e) {
            $db->transRollback();
            // Salinan fisik dipertahankan jika commit tidak pasti.
            log_message('error','Finalisasi draft: '.$e->getMessage());
            return $this->respond(['status'=>false,'message'=>'Finalisasi belum terkonfirmasi. Ulangi draft yang sama; jangan membuat surat baru.'],500);
        }
    }

    public function index()
    {
        $owner = $this->adminId();

        if (!$owner) {
            return $this->denied();
        }

        $data = (new SuratKeluarDraftModel())
            ->select(
                'id, no_surat, no_agenda, perihal,
                 tanggal, updated_at'
            )
            ->where('created_by', $owner)
            ->where('finalized_surat_id', null)
            ->orderBy('updated_at', 'DESC')
            ->findAll();

        return $this->respond([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function show($id)
    {
        $owner = $this->adminId();

        if (!$owner) {
            return $this->denied();
        }

        $draft = (new SuratKeluarDraftModel())
            ->where('id', (int) $id)
            ->where('created_by', $owner)
            ->where('finalized_surat_id', null)
            ->first();

        if (!$draft) {
            return $this->notFound();
        }

        return $this->respond([
            'status' => true,
            'data' => $draft,
        ]);
    }

    public function create()
    {
        $owner = $this->adminId();

        if (!$owner) {
            return $this->denied();
        }

        try {
            $payload = $this->request->getJSON(true);

            if (!is_array($payload)) {
                throw new \InvalidArgumentException(
                    'Payload draft tidak valid.'
                );
            }

            $data = $this->validatePayload($payload);

        } catch (\InvalidArgumentException $e) {
            return $this->respond([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $data['created_by'] = $owner;

        $model = new SuratKeluarDraftModel();

        $id = $model->insert($data, true);

        if (!$id) {
            return $this->respond([
                'status' => false,
                'message' => 'Gagal menyimpan draft.',
            ], 500);
        }

        return $this->respondCreated([
            'status' => true,
            'message' => 'Draft berhasil disimpan.',
            'data' => $model->find($id),
        ]);
    }

    public function update($id)
    {
        $owner = $this->adminId();

        if (!$owner) {
            return $this->denied();
        }

        $db = \Config\Database::connect();
        $model = new SuratKeluarDraftModel($db);

        try {
            $payload = $this->request->getJSON(true);

            if (!is_array($payload)) {
                throw new \InvalidArgumentException(
                    'Payload draft tidak valid.'
                );
            }

            $data = $this->validatePayload($payload);

            if (!$data) {
                throw new \InvalidArgumentException(
                    'Tidak ada field yang dapat diperbarui.'
                );
            }

        } catch (\InvalidArgumentException $e) {
            return $this->respond([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        $db->transBegin();

        try {
            $draft = $db->query(
                'SELECT id FROM surat_keluar_drafts
                 WHERE id = ?
                 AND created_by = ?
                 AND finalized_surat_id IS NULL
                 FOR UPDATE',
                [(int) $id, $owner]
            )->getRowArray();

            if (!$draft) {
                $db->transRollback();
                return $this->notFound();
            }

            if (!$model->update((int) $id, $data)) {
                throw new \RuntimeException(
                    'Draft gagal diperbarui.'
                );
            }

            $saved = $model->find((int) $id);

            if (!$db->transStatus()) {
                throw new \RuntimeException(
                    'Transaksi draft gagal.'
                );
            }

            if (!$db->transCommit()) {
                throw new \RuntimeException(
                    'Commit draft gagal.'
                );
            }

            return $this->respond([
                'status' => true,
                'message' => 'Draft berhasil diperbarui.',
                'data' => $saved,
            ]);

        } catch (\Throwable $e) {
            $db->transRollback();

            log_message(
                'error',
                'Update draft Surat Keluar: ' . $e->getMessage()
            );

            return $this->respond([
                'status' => false,
                'message' => 'Gagal memperbarui draft.',
            ], 500);
        }
    }
}
