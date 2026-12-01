<?= $this->extend('layouts/pegawai') ?>

<?= $this->section('title') ?>
Preview Surat Keluar - E-Office BKSDA Jawa Tengah
<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/css/pages/pg-surat.css') ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<nav class="pgv-breadcrumb" aria-label="Breadcrumb">
    <a href="<?= base_url('pegawai/dashboard') ?>">Dashboard</a>
    <span aria-hidden="true">&gt;</span>
    <a href="<?= base_url('pegawai/buat-surat') ?>">Buat Surat Keluar</a>
    <span aria-hidden="true">&gt;</span>
    <span class="pgv-breadcrumb-current">Preview</span>
</nav>

<h1 class="pgv-title">Preview Surat Keluar</h1>

<section class="pgv-grid">

    <div class="pgv-left">

        <div class="pgv-toolbar-card">
            <div class="pgv-toolbar-left">

                <button type="button"
                        class="pgv-tool-btn"
                        id="pgv-zoom-out"
                        title="Perkecil"
                        aria-label="Perkecil">
                    −
                </button>

                <button type="button"
                        class="pgv-tool-btn"
                        id="pgv-zoom-in"
                        title="Perbesar"
                        aria-label="Perbesar">
                    +
                </button>

                <button type="button"
                        class="pgv-tool-btn"
                        id="pgv-print"
                        title="Cetak"
                        aria-label="Cetak"
                        disabled>
                    Cetak
                </button>

            </div>

            <span class="pgv-page-info">
                Pratinjau draft
            </span>
        </div>

        <div class="pgv-paper-wrap">
            <article class="pgv-paper" id="pgv-paper">
                <p>Memuat pratinjau...</p>
            </article>
        </div>

    </div>

    <aside class="pgv-right">

        <div class="pgv-card">

            <button type="button"
                    class="pgb-action pgb-action--primary"
                    id="pgv-ajukan">
                Kembali ke Buat Surat
            </button>

            <div class="pgv-action-row">

                <a href="<?= base_url('pegawai/buat-surat') ?>"
                   id="pgv-edit-draft"
                   class="pgb-action">
                    Edit Draft
                </a>

                <a href="<?= base_url('pegawai/surat') ?>"
                   class="pgb-action">
                    Kembali ke Daftar Surat
                </a>

            </div>
        </div>

        <div class="pgv-card">

            <h2 class="pgv-card-title">
                Informasi Dokumen
            </h2>

            <div class="pgv-kv">

                <?php foreach ([
                    'Nomor Agenda' => 'pgv-info-agenda',
                    'Nomor Surat' => 'pgv-info-nomor',
                    'Tanggal' => 'pgv-info-tanggal',
                    'Tujuan' => 'pgv-info-tujuan',
                    'Perihal' => 'pgv-info-perihal',
                    'Status' => 'pgv-info-status',
                ] as $label => $id): ?>

                    <div class="pgv-kv-row">
                        <span class="pgv-kv-label">
                            <?= esc($label) ?>
                        </span>

                        <span class="pgv-kv-value" id="<?= esc($id) ?>">
                            -
                        </span>
                    </div>

                <?php endforeach; ?>

            </div>

        </div>

        <div class="pgv-card">

            <h2 class="pgv-card-title">
                Lampiran
            </h2>

            <p class="pgv-page-info" id="pgv-attachment-info">
                Informasi lampiran ditampilkan berdasarkan draft tersimpan.
            </p>

        </div>

    </aside>

</section>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script type="module"
        src="<?= base_url('assets/js/pages/preview-surat.js') ?>"></script>
<?= $this->endSection() ?>