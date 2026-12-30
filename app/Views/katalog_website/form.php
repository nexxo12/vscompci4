<?php
$field = static function ($name, $default = '') use ($product) {
    $value = old($name) ?? ($product[$name] ?? $default);
    return is_scalar($value) ? (string) $value : '';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($tittle) ?></title>
    <?= $this->include('layout/header_head') ?>
</head>
<body class="fixed-left">
<div id="preloader"><div id="status"><div class="spinner"></div></div></div>
<div id="wrapper">
    <?= $this->include('layout/sidebar_left') ?>
    <div class="content-page"><div class="content">
        <?= $this->include('layout/header') ?>
        <div class="page-content-wrapper"><div class="container-fluid">
            <div class="page-title-box"><h4 class="page-title"><?= $product ? 'Edit' : 'Tambah' ?> Produk Katalog</h4></div>
            <?php if (session()->getFlashdata('error')): ?>
                <div id="catalog-server-error" class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif ?>
            <?php if (!$product): ?><div id="catalog-save-message" role="alert" hidden></div><?php endif ?>
            <div class="card"><div class="card-body">
                <form id="catalog-product-form" data-csrf-name="<?= esc(csrf_token(), 'attr') ?>" method="post" enctype="multipart/form-data" action="<?= site_url('katalog-website/simpan' . ($product ? '/' . $product['id'] : '')) ?>">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="id_barang">Sumber barang</label>
                        <select class="form-control select2" id="id_barang" name="id_barang">
                            <option value="">Produk / paket mandiri</option>
                            <?php foreach ($items as $item): ?>
                                <option value="<?= esc($item['ID_BARANG'], 'attr') ?>" <?= (string) $field('id_barang') === (string) $item['ID_BARANG'] ? 'selected' : '' ?>><?= esc($item['ID_BARANG'] . ' - ' . $item['NAMA_BARANG'] . ' | Stok: ' . ($item['STOK'] ?? 'tidak diketahui') . ' | Harga master: ' . ($item['HARGA_JUAL'] ?? '-')) ?></option>
                            <?php endforeach ?>
                        </select>
                        <small class="form-text text-muted">Stok barang terhubung mengikuti master. Produk mandiri menggunakan ketersediaan manual.</small>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="nama_tampil">Nama produk publik</label>
                            <input class="form-control" id="nama_tampil" name="nama_tampil" maxlength="150" required value="<?= esc($field('nama_tampil'), 'attr') ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="id_kategori">Kategori website</label>
                            <select class="form-control" id="id_kategori" name="id_kategori" required>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= esc($category['id'], 'attr') ?>" <?= (string) $field('id_kategori') === (string) $category['id'] ? 'selected' : '' ?>><?= esc($category['nama']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="deskripsi">Spesifikasi / deskripsi</label>
                        <textarea class="form-control" id="deskripsi" name="deskripsi" maxlength="5000" rows="4" required><?= esc($field('deskripsi')) ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-3">
                            <label for="kondisi">Kondisi</label>
                            <select class="form-control" id="kondisi" name="kondisi" required>
                                <?php foreach (['Baru', 'Second'] as $option): ?>
                                    <option value="<?= esc($option, 'attr') ?>" <?= $field('kondisi', 'Baru') === $option ? 'selected' : '' ?>><?= esc($option) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="harga_tampil">Harga publik (Rp)</label>
                            <input class="form-control" id="harga_tampil" name="harga_tampil" type="number" min="0.01" max="9999999999999.99" step="0.01" required value="<?= esc($field('harga_tampil'), 'attr') ?>">
                            <small class="form-text text-muted">Harga ini tidak berubah otomatis mengikuti master.</small>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="ketersediaan_manual">Ketersediaan produk mandiri</label>
                            <select class="form-control" id="ketersediaan_manual" name="ketersediaan_manual">
                                <?php foreach (['konfirmasi' => 'Konfirmasi stok', 'tersedia' => 'Tersedia', 'habis' => 'Habis'] as $value => $label): ?>
                                    <option value="<?= esc($value, 'attr') ?>" <?= $field('ketersediaan_manual', 'konfirmasi') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="form-group col-md-3">
                            <label for="status-publikasi">Status publikasi</label>
                            <select class="form-control" id="status-publikasi" name="status">
                                <?php foreach (['draft' => 'Draft', 'terbit' => 'Terbit', 'nonaktif' => 'Nonaktif'] as $value => $label): ?>
                                    <option value="<?= esc($value, 'attr') ?>" <?= $field('status', 'draft') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="foto">Foto produk (JPEG, PNG, WebP; maks. 2 MB)</label>
                        <input class="form-control-file" type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                        <?php if (!empty($product['foto_path'])): ?><small class="form-text text-muted">Foto tersimpan. Pilih file baru untuk menggantinya.</small><?php endif ?>
                        <img id="preview-foto" alt="Pratinjau foto produk" class="img-thumbnail mt-2" style="max-height: 180px; display: none">
                    </div>
                    <button class="btn btn-primary" type="submit">Simpan</button>
                    <a class="btn btn-secondary" href="<?= site_url('katalog-website') ?>">Batal</a>
                </form>
            </div></div>
        </div></div>
    </div></div>
</div>
<?= $this->include('layout/footer_js') ?>
<script>
document.getElementById('foto').addEventListener('change', function () {
    const preview = document.getElementById('preview-foto');
    if (preview.dataset.url) URL.revokeObjectURL(preview.dataset.url);
    if (this.files.length) {
        preview.dataset.url = URL.createObjectURL(this.files[0]);
        preview.src = preview.dataset.url;
        preview.style.display = 'block';
    } else {
        preview.removeAttribute('src');
        preview.style.display = 'none';
    }
});
<?php if (!$product): ?>
document.getElementById('catalog-product-form').addEventListener('submit', async function (event) {
    event.preventDefault();
    const form = this;
    const button = form.querySelector('button[type="submit"]');
    const message = document.getElementById('catalog-save-message');
    const serverError = document.getElementById('catalog-server-error');
    const csrfInput = form.elements.namedItem(form.dataset.csrfName);
    const data = new FormData(form);
    const controls = Array.from(form.elements).filter(function (control) { return !control.disabled; });
    const originalText = button.textContent;
    let allowRetry = true;

    if (serverError) serverError.hidden = true;
    message.hidden = true;
    controls.forEach(function (control) { control.disabled = true; });
    button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Menyimpan...';
    form.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: data,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        });
        const result = await response.json();
        if (typeof result.csrfHash !== 'string' || typeof result.message !== 'string' || typeof result.success !== 'boolean') {
            throw new Error('Respons penyimpanan tidak valid.');
        }
        if (response.ok && result.success) {
            form.reset();
            form.elements.id_barang.value = '';
            form.elements.id_kategori.value = '';
            form.elements.nama_tampil.value = '';
            form.elements.deskripsi.value = '';
            form.elements.harga_tampil.value = '';
            form.elements.kondisi.value = 'Baru';
            form.elements.ketersediaan_manual.value = 'konfirmasi';
            form.elements.status.value = 'draft';
            form.elements.foto.value = '';
            form.elements.foto.dispatchEvent(new Event('change'));
            if (window.jQuery) window.jQuery(form.elements.id_barang).trigger('change');
        } else if (response.ok || result.success) {
            throw new Error('Respons penyimpanan tidak sesuai.');
        }
        csrfInput.value = result.csrfHash;
        message.className = 'alert ' + (result.success ? 'alert-success' : 'alert-danger');
        message.textContent = result.message;
    } catch (error) {
        allowRetry = false;
        message.className = 'alert alert-danger';
        message.textContent = 'Status penyimpanan tidak dapat dipastikan. Periksa daftar katalog, lalu muat ulang halaman sebelum mencoba lagi.';
    } finally {
        controls.forEach(function (control) { control.disabled = false; });
        button.disabled = !allowRetry;
        button.textContent = originalText;
        form.removeAttribute('aria-busy');
        message.hidden = false;
    }
});
<?php endif ?>
</script>
</body>
</html>
