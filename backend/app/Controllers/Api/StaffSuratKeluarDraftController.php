<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\ResortAccessPolicy;
use App\Models\ResortModel;
use App\Models\SuratKeluarDraftModel;
use CodeIgniter\API\ResponseTrait;

/**
 * Persistent surat keluar drafts for Staff only.
 * Admin draft endpoints and their authorization remain untouched.
 */
class StaffSuratKeluarDraftController extends BaseController
{
    use ResponseTrait;

    private function actor(): ?array
    {
        $user = $this->getCurrentUser();
        if (!$user || ($user['role'] ?? null) !== 'staf' || (int) ($user['status'] ?? 0) !== 1) {
            return null;
        }
        $resortId = (int) ($user['resort_id'] ?? 0);
        if ($resortId < 1) return null;
        $resort = (new ResortModel())
            ->where('id', $resortId)
            ->where('status', 1)
            ->first();
        return $resort ? $user : null;
    }

    private function denied()
    {
        return $this->respond(['status' => false, 'message' => 'Akses tidak diizinkan atau resort akun belum ditetapkan.'], 403);
    }

    private function notFound()
    {
        return $this->respond(['status' => false, 'message' => 'Draft tidak ditemukan.'], 404);
    }

    private function validatePayload(array $input): array
    {
        $limits = [
            'no_agenda' => 50,
            'no_surat' => 100,
            'tanggal' => 10,
            'tujuan' => 255,
            'perihal' => 10000,
            'isi_surat' => 100000,
        ];
        $result = [];
        foreach ($limits as $field => $limit) {
            if (!array_key_exists($field, $input)) continue;
            if ($input[$field] !== null && !is_string($input[$field])) {
                throw new \InvalidArgumentException($field . ' harus berupa teks.');
            }
            $value = trim((string) ($input[$field] ?? ''));
            if (mb_strlen($value) > $limit) {
                throw new \InvalidArgumentException($field . ' melebihi batas panjang.');
            }
            if ($field === 'tanggal' && $value !== '') {
                $date = \DateTime::createFromFormat('!Y-m-d', $value);
                if (!$date || $date->format('Y-m-d') !== $value) {
                    throw new \InvalidArgumentException('Tanggal tidak valid.');
                }
            }
            $result[$field] = $value === '' ? null : $value;
        }
        if (!$result && !$input) throw new \InvalidArgumentException('Payload draft tidak valid.');
        return $result;
    }

    private function ownedDraft(int $id, array $actor, bool $includeFinalized = false): ?array
    {
        $builder = (new SuratKeluarDraftModel())
            ->where('id', $id)
            ->where('created_by', (int) $actor['id'])
            ->where('resort_id', (int) $actor['resort_id']);
        if (!$includeFinalized) $builder->where('finalized_surat_id', null);
        $draft = $builder->first();
        if (!$draft || !ResortAccessPolicy::canAccess($actor, (int) ($draft['resort_id'] ?? 0))) return null;
        return $draft;
    }

    private function safeFilePath(string $relative, int $id): ?string
    {
        if (!preg_match('#^surat_keluar_drafts/' . $id . '-[a-f0-9]{64}\.(pdf|docx|jpg|jpeg|png)$#D', $relative)) return null;
        $base = realpath(WRITEPATH . 'uploads/surat_keluar_drafts');
        $path = realpath(WRITEPATH . 'uploads/' . $relative);
        return $base && $path && str_starts_with($path, $base . DIRECTORY_SEPARATOR) && is_file($path) && is_readable($path) ? $path : null;
    }

    public function index()
    {
        $actor = $this->actor();
        if (!$actor) return $this->denied();
        $rows = (new SuratKeluarDraftModel())
            ->select('id, no_surat, no_agenda, tanggal, tujuan, perihal, file_path, created_at, updated_at')
            ->where('created_by', (int) $actor['id'])
            ->where('resort_id', (int) $actor['resort_id'])
            ->where('finalized_surat_id', null)
            ->orderBy('updated_at', 'DESC')
            ->findAll();
        return $this->respond(['status' => true, 'data' => $rows]);
    }

    public function create()
    {
        $actor = $this->actor();
        if (!$actor) return $this->denied();
        try {
            $input = $this->request->getJSON(true);
            if (!is_array($input)) throw new \InvalidArgumentException('Payload draft tidak valid.');
            $data = $this->validatePayload($input);
        } catch (\InvalidArgumentException $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 422);
        }
        $data['created_by'] = (int) $actor['id'];
        $data['resort_id'] = (int) $actor['resort_id'];
        $model = new SuratKeluarDraftModel();
        $id = $model->insert($data, true);
        if (!$id) return $this->respond(['status' => false, 'message' => 'Gagal menyimpan draft.'], 500);
        return $this->respondCreated(['status' => true, 'message' => 'Draft berhasil disimpan.', 'data' => $model->find($id)]);
    }

    public function show($id)
    {
        $actor = $this->actor();
        if (!$actor) return $this->denied();
        $draft = $this->ownedDraft((int) $id, $actor);
        return $draft ? $this->respond(['status' => true, 'data' => $draft]) : $this->notFound();
    }

    public function update($id)
    {
        $actor = $this->actor();
        if (!$actor) return $this->denied();
        try {
            $input = $this->request->getJSON(true);
            if (!is_array($input)) throw new \InvalidArgumentException('Payload draft tidak valid.');
            $data = $this->validatePayload($input);
            if (!$data) throw new \InvalidArgumentException('Tidak ada field yang dapat diperbarui.');
        } catch (\InvalidArgumentException $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 422);
        }
        $db = \Config\Database::connect();
        try {
            if (!$db->transBegin()) throw new \RuntimeException('Transaksi gagal dimulai.');
            $locked = $db->query('SELECT id FROM surat_keluar_drafts WHERE id = ? AND created_by = ? AND resort_id = ? AND finalized_surat_id IS NULL FOR UPDATE', [(int) $id, (int) $actor['id'], (int) $actor['resort_id']])->getRowArray();
            if (!$locked) { $db->transRollback(); return $this->notFound(); }
            $ok = $db->table('surat_keluar_drafts')->where('id', (int) $id)->where('created_by', (int) $actor['id'])->where('resort_id', (int) $actor['resort_id'])->update(array_merge($data, ['updated_at' => date('Y-m-d H:i:s')]));
            if (!$ok || !$db->transStatus() || !$db->transCommit()) throw new \RuntimeException('Commit draft gagal.');
            return $this->respond(['status' => true, 'message' => 'Draft berhasil diperbarui.', 'data' => $this->ownedDraft((int) $id, $actor)]);
        } catch (\Throwable $e) {
            $db->transRollback(); log_message('error', 'Staff draft update: ' . $e->getMessage());
            return $this->respond(['status' => false, 'message' => 'Pembaruan draft belum terkonfirmasi. Periksa daftar draft sebelum mengulang.'], 500);
        }
    }

    public function uploadFile($id)
    {
        $actor = $this->actor();
        if (!$actor) return $this->denied();
        $file = $this->request->getFile('file');
        if (!$file || !$file->isValid() || $file->hasMoved() || $file->getSize() < 1 || $file->getSize() > 10 * 1024 * 1024) {
            return $this->respond(['status' => false, 'message' => 'File tidak valid atau melebihi 10 MB.'], 422);
        }
        $ext = strtolower($file->getClientExtension());
        $mimes = ['pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'docx' => ['application/zip', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']];
        if (!isset($mimes[$ext]) || !in_array(strtolower($file->getMimeType()), $mimes[$ext], true)) return $this->respond(['status' => false, 'message' => 'Format atau MIME file tidak valid.'], 422);
        if ($ext === 'docx') {
            if (!class_exists(\ZipArchive::class)) return $this->respond(['status' => false, 'message' => 'PHP ZipArchive belum aktif.'], 500);
            $zip = new \ZipArchive();
            if ($zip->open($file->getTempName()) !== true) return $this->respond(['status' => false, 'message' => 'DOCX tidak valid.'], 422);
            $valid = $zip->locateName('[Content_Types].xml') !== false && $zip->locateName('word/document.xml') !== false;
            $zip->close();
            if (!$valid) return $this->respond(['status' => false, 'message' => 'DOCX tidak valid.'], 422);
        }
        $hash = hash_file('sha256', $file->getTempName());
        if (!$hash) return $this->respond(['status' => false, 'message' => 'Hash file gagal.'], 500);
        $name = (int) $id . '-' . $hash . '.' . $ext;
        $relative = 'surat_keluar_drafts/' . $name;
        $dir = WRITEPATH . 'uploads/surat_keluar_drafts';
        $db = \Config\Database::connect();
        try {
            if (!$db->transBegin()) throw new \RuntimeException('Transaksi gagal dimulai.');
            $draft = $db->query('SELECT id FROM surat_keluar_drafts WHERE id = ? AND created_by = ? AND resort_id = ? AND finalized_surat_id IS NULL FOR UPDATE', [(int) $id, (int) $actor['id'], (int) $actor['resort_id']])->getRowArray();
            if (!$draft) { $db->transRollback(); return $this->notFound(); }
            if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) throw new \RuntimeException('Folder gagal dibuat.');
            $existing = $this->safeFilePath($relative, (int) $id);
            if ($existing) {
                if (hash_file('sha256', $existing) !== $hash) throw new \RuntimeException('Hash storage tidak cocok.');
            } else {
                $target = $dir . DIRECTORY_SEPARATOR . $name;
                if (file_exists($target) || is_link($target) || !$file->move($dir, $name)) throw new \RuntimeException('File gagal disimpan dengan aman.');
                $stored = $this->safeFilePath($relative, (int) $id);
                if (!$stored || hash_file('sha256', $stored) !== $hash) throw new \RuntimeException('Verifikasi file gagal.');
            }
            $ok = $db->table('surat_keluar_drafts')->where('id', (int) $id)->where('created_by', (int) $actor['id'])->where('resort_id', (int) $actor['resort_id'])->where('finalized_surat_id', null)->update(['file_path' => $relative, 'updated_at' => date('Y-m-d H:i:s')]);
            if (!$ok || !$db->transStatus() || !$db->transCommit()) throw new \RuntimeException('Commit upload gagal.');
            return $this->respond(['status' => true, 'message' => 'Lampiran draft tersimpan.', 'data' => ['file_path' => $relative]]);
        } catch (\Throwable $e) {
            $db->transRollback(); log_message('error', 'Staff draft upload: ' . $e->getMessage());
            return $this->respond(['status' => false, 'message' => 'Upload belum terkonfirmasi. Ulangi dengan file yang sama.'], 500);
        }
    }

    private function serveFile($id, bool $inline)
    {
        $actor = $this->actor();
        if (!$actor) return $this->denied();
        $draft = $this->ownedDraft((int) $id, $actor);
        if (!$draft) return $this->notFound();
        $path = $this->safeFilePath((string) ($draft['file_path'] ?? ''), (int) $id);
        if (!$path) return $this->respond(['status' => false, 'message' => 'Lampiran tidak ditemukan.'], 404);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mimes = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
        if ($inline && (!isset($mimes[$ext]) || (new \finfo(FILEINFO_MIME_TYPE))->file($path) !== $mimes[$ext])) return $this->respond(['status' => false, 'message' => 'Format tidak mendukung preview.'], 415);
        $response = $this->response->download($path, null, true)->setHeader('Cache-Control', 'private, no-store, max-age=0')->setHeader('X-Content-Type-Options', 'nosniff');
        return $inline ? $response->inline()->setHeader('Content-Type', $mimes[$ext]) : $response;
    }

    public function downloadFile($id) { return $this->serveFile($id, false); }
    public function previewFile($id) { return $this->serveFile($id, true); }

    public function removeFile($id)
    {
        $actor = $this->actor();
        if (!$actor) return $this->denied();
        $db = \Config\Database::connect();
        try {
            if (!$db->transBegin()) throw new \RuntimeException('Transaksi gagal dimulai.');
            $row = $db->query('SELECT id FROM surat_keluar_drafts WHERE id = ? AND created_by = ? AND resort_id = ? AND finalized_surat_id IS NULL FOR UPDATE', [(int) $id, (int) $actor['id'], (int) $actor['resort_id']])->getRowArray();
            if (!$row) { $db->transRollback(); return $this->notFound(); }
            $ok = $db->table('surat_keluar_drafts')->where('id', (int) $id)->where('created_by', (int) $actor['id'])->where('resort_id', (int) $actor['resort_id'])->where('finalized_surat_id', null)->update(['file_path' => null, 'updated_at' => date('Y-m-d H:i:s')]);
            if (!$ok || !$db->transStatus() || !$db->transCommit()) throw new \RuntimeException('Commit pelepasan lampiran gagal.');
            return $this->respond(['status' => true, 'message' => 'Lampiran draft dilepas.']);
        } catch (\Throwable $e) {
            $db->transRollback(); log_message('error', 'Staff draft remove file: ' . $e->getMessage());
            return $this->respond(['status' => false, 'message' => 'Gagal melepas lampiran.'], 500);
        }
    }

    public function finalize($id)
    {
        $actor = $this->actor();
        if (!$actor) return $this->denied();
        $db = \Config\Database::connect();
        $copiedPath = null;
        try {
            if (!$db->transBegin()) throw new \RuntimeException('Transaksi gagal dimulai.');
            $draft = $db->query('SELECT * FROM surat_keluar_drafts WHERE id = ? AND created_by = ? AND resort_id = ? FOR UPDATE', [(int) $id, (int) $actor['id'], (int) $actor['resort_id']])->getRowArray();
            if (!$draft) { $db->transRollback(); return $this->notFound(); }
            if (!empty($draft['finalized_surat_id'])) {
                $saved = $db->table('surat_keluar')->where('id', (int) $draft['finalized_surat_id'])->where('created_by', (int) $actor['id'])->where('resort_id', (int) $actor['resort_id'])->get()->getRowArray();
                $db->transRollback();
                return $saved ? $this->respond(['status' => true, 'data' => $saved, 'message' => 'Draft sebelumnya sudah diajukan.']) : $this->respond(['status' => false, 'message' => 'Relasi surat hasil finalisasi tidak ditemukan.'], 409);
            }
            foreach (['no_agenda', 'no_surat', 'tanggal', 'tujuan', 'perihal', 'isi_surat'] as $field) {
                if (trim((string) ($draft[$field] ?? '')) === '') throw new \InvalidArgumentException($field . ' wajib diisi.');
            }
            $duplicate = $db->table('surat_keluar')->where('no_agenda', $draft['no_agenda'])->countAllResults();
            if ($duplicate) { $db->transRollback(); return $this->respond(['status' => false, 'message' => 'Nomor agenda sudah digunakan.'], 409); }
            $filePath = null;
            if (!empty($draft['file_path'])) {
                $sourcePath = $this->safeFilePath((string) $draft['file_path'], (int) $id);
                if (!$sourcePath) throw new \InvalidArgumentException('Lampiran draft tidak ditemukan atau tidak valid.');
                $hash = hash_file('sha256', $sourcePath);
                $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
                if (!$hash || basename($sourcePath) !== (int) $id . '-' . $hash . '.' . $ext) throw new \RuntimeException('Hash lampiran tidak cocok.');
                $dir = WRITEPATH . 'uploads/surat_keluar';
                if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) throw new \RuntimeException('Folder surat keluar gagal dibuat.');
                $name = 'draft-' . (int) $id . '-' . $hash . '.' . $ext;
                $target = $dir . DIRECTORY_SEPARATOR . $name;
                if (file_exists($target)) {
                    if (!is_file($target) || hash_file('sha256', $target) !== $hash) throw new \RuntimeException('File tujuan sudah ada tetapi hash berbeda.');
                } else {
                    if (!copy($sourcePath, $target) || hash_file('sha256', $target) !== $hash) throw new \RuntimeException('Salinan lampiran gagal diverifikasi.');
                }
                $copiedPath = $target;
                $filePath = 'surat_keluar/' . $name;
            }
            $now = date('Y-m-d H:i:s');
            $insert = [
                'created_by' => (int) $actor['id'],
                'resort_id' => (int) $actor['resort_id'],
                'no_agenda' => $draft['no_agenda'],
                'no_surat' => $draft['no_surat'],
                'tanggal' => $draft['tanggal'],
                'tujuan' => $draft['tujuan'],
                'perihal' => $draft['perihal'],
                'klasifikasi' => $draft['klasifikasi'] ?: null,
                'isi_surat' => $draft['isi_surat'],
                'file_path' => $filePath,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (!$db->table('surat_keluar')->insert($insert)) {
                $error = $db->error();
                if ((int) ($error['code'] ?? 0) === 1062) { $db->transRollback(); return $this->respond(['status' => false, 'message' => 'Nomor agenda sudah digunakan.'], 409); }
                throw new \RuntimeException('Insert surat keluar gagal.');
            }
            $suratId = (int) $db->insertID();
            $updated = $db->table('surat_keluar_drafts')->where('id', (int) $id)->where('created_by', (int) $actor['id'])->where('resort_id', (int) $actor['resort_id'])->where('finalized_surat_id', null)->update(['finalized_surat_id' => $suratId, 'updated_at' => $now]);
            if (!$suratId || !$updated || $db->affectedRows() !== 1) throw new \RuntimeException('Relasi finalisasi draft gagal.');
            if (!$db->table('activity_logs')->insert(['user_id' => (int) $actor['id'], 'aktivitas' => 'create', 'modul' => 'surat_keluar', 'referensi_id' => $suratId, 'deskripsi' => 'Menambahkan surat keluar nomor agenda ' . $draft['no_agenda'], 'ip_address' => $this->request->getIPAddress(), 'created_at' => $now])) throw new \RuntimeException('Audit log gagal.');
            // Preserve the existing Staff surat-create notification recipient rule.
            $recipients = $db->table('users')->select('id')->where('role', 'kepala_seksi')->where('status', 1)->get()->getResultArray();
            foreach ($recipients as $recipient) {
                if (!$db->table('notifikasi')->insert(['user_id' => (int) $recipient['id'], 'pesan' => 'Surat keluar baru dibuat dengan nomor agenda "' . $draft['no_agenda'] . '" dan perihal "' . $draft['perihal'] . '".', 'tipe' => 'surat_keluar_baru', 'is_read' => 0, 'created_at' => $now])) throw new \RuntimeException('Notifikasi gagal.');
            }
            $saved = $db->table('surat_keluar')->where('id', $suratId)->get()->getRowArray();
            if (!$saved || !$db->transStatus() || !$db->transCommit()) throw new \RuntimeException('Commit finalisasi belum terkonfirmasi.');
            return $this->respondCreated(['status' => true, 'data' => $saved, 'message' => 'Draft berhasil diajukan.']);
        } catch (\InvalidArgumentException $e) {
            $db->transRollback();
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Staff draft finalize: ' . $e->getMessage());
            return $this->respond(['status' => false, 'message' => 'Pengajuan belum terkonfirmasi. Periksa tab Surat Keluar sebelum mengulang.'], 500);
        }
    }
}
