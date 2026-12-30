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
            <div class="page-title-box"><h4 class="page-title">Katalog Website</h4></div>
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success"><?= esc(session()->getFlashdata('success')) ?></div>
            <?php endif ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif ?>
            <?php if (session()->getFlashdata('warning')): ?>
                <div class="alert alert-warning"><?= esc(session()->getFlashdata('warning')) ?></div>
            <?php endif ?>
            <div class="card"><div class="card-body">
                <a class="btn btn-primary mb-3" href="<?= site_url('katalog-website/baru') ?>">Tambah Produk</a>
                <form method="get" action="<?= site_url('katalog-website') ?>" class="form-row align-items-end mb-3">
                    <div class="form-group col-md-4">
                        <label for="q">Cari nama</label>
                        <input id="q" name="q" class="form-control" value="<?= esc($keyword, 'attr') ?>">
                    </div>
                    <div class="form-group col-md-3">
                        <label for="filter-status">Status</label>
                        <select id="filter-status" name="status" class="form-control">
                            <option value="">Semua</option>
                            <?php foreach (['draft', 'terbit', 'nonaktif'] as $option): ?>
                                <option value="<?= esc($option, 'attr') ?>" <?= $status === $option ? 'selected' : '' ?>><?= esc(ucfirst($option)) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3"><button class="btn btn-secondary">Cari</button></div>
                </form>
                <div class="table-responsive"><table class="table table-bordered">
                    <thead><tr><th>Nama</th><th>Kategori</th><th>Harga Publik</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= esc($product['nama_tampil']) ?></td>
                            <td data-product-category="<?= esc($product['id_kategori'], 'attr') ?>"><?= esc($product['kategori']) ?></td>
                            <td>Rp <?= number_format((float) $product['harga_tampil'], fmod((float) $product['harga_tampil'], 1.0) === 0.0 ? 0 : 2, ',', '.') ?></td>
                            <?php $statusClass = ['terbit' => 'badge-success', 'draft' => 'badge-warning', 'nonaktif' => 'badge-danger'][$product['status']] ?? 'badge-secondary'; ?>
                            <td><span class="badge <?= esc($statusClass, 'attr') ?>"><?= esc(ucfirst($product['status'])) ?></span></td>
                            <td><a class="btn btn-sm btn-warning" href="<?= site_url('katalog-website/edit/' . $product['id']) ?>"><i class="mdi mdi-pencil mr-1" aria-hidden="true"></i>Edit</a></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($products === []): ?><tr><td colspan="5">Belum ada produk yang sesuai.</td></tr><?php endif ?>
                    </tbody>
                </table></div>
            </div></div>
            <div class="card"><div class="card-body" id="catalog-categories">
                <h5>Kategori Website</h5>
                <p class="text-muted">Kategori nonaktif menyembunyikan seluruh produk di dalamnya dari website.</p>
                <div id="category-save-message" role="alert" hidden></div>
                <form id="category-create-form" data-csrf-name="<?= esc(csrf_token(), 'attr') ?>" method="post" action="<?= site_url('katalog-website/kategori') ?>" class="form-row align-items-end mb-3">
                    <?= csrf_field() ?>
                    <div class="form-group col-md-5">
                        <label for="kategori-baru">Nama kategori baru</label>
                        <input class="form-control" id="kategori-baru" name="nama" maxlength="80" required>
                    </div>
                    <input type="hidden" name="aktif" value="1">
                    <div class="form-group col-md-3"><button class="btn btn-primary" type="submit">Tambah Kategori</button></div>
                </form>
                <div id="category-list">
                <?php foreach ($categories as $category): ?>
                    <form method="post" data-category-id="<?= esc($category['id'], 'attr') ?>" action="<?= site_url('katalog-website/kategori/' . $category['id']) ?>" class="form-row align-items-end">
                        <?= csrf_field() ?>
                        <div class="form-group col-md-5">
                            <label for="kategori-<?= esc($category['id'], 'attr') ?>">Nama kategori</label>
                            <input class="form-control" id="kategori-<?= esc($category['id'], 'attr') ?>" name="nama" maxlength="80" required value="<?= esc($category['nama'], 'attr') ?>">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="kategori-status-<?= esc($category['id'], 'attr') ?>">Status</label>
                            <select class="form-control" id="kategori-status-<?= esc($category['id'], 'attr') ?>" name="aktif">
                                <option value="1" <?= (int) $category['aktif'] === 1 ? 'selected' : '' ?>>Aktif</option>
                                <option value="0" <?= (int) $category['aktif'] === 0 ? 'selected' : '' ?>>Nonaktif</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3"><button class="btn btn-secondary" type="submit">Simpan Kategori</button></div>
                    </form>
                <?php endforeach ?>
                </div>
                <template id="category-form-template">
                    <form method="post" class="form-row align-items-end">
                        <?= csrf_field() ?>
                        <div class="form-group col-md-5">
                            <label>Nama kategori</label>
                            <input class="form-control" name="nama" maxlength="80" required>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Status</label>
                            <select class="form-control" name="aktif">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                        <div class="form-group col-md-3"><button class="btn btn-secondary" type="submit">Simpan Kategori</button></div>
                    </form>
                </template>
            </div></div>
        </div></div>
    </div></div>
</div>
<?= $this->include('layout/footer_js') ?>
<script>
(function () {
    const container = document.getElementById('catalog-categories');
    const createForm = document.getElementById('category-create-form');
    const message = document.getElementById('category-save-message');
    let pending = false;
    let blocked = false;

    container.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (pending || blocked) return;

        const form = event.target;
        const isCreate = form === createForm;
        const button = form.querySelector('button[type="submit"]');
        const data = new FormData(form);
        const buttons = Array.from(container.querySelectorAll('button[type="submit"]')).filter(function (item) { return !item.disabled; });
        const inputs = Array.from(form.querySelectorAll('input, select')).filter(function (item) { return !item.disabled; });
        const originalText = button.textContent;
        pending = true;
        buttons.forEach(function (item) { item.disabled = true; });
        inputs.forEach(function (item) { item.disabled = true; });
        button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Menyimpan...';
        form.setAttribute('aria-busy', 'true');
        message.hidden = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: data,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const result = await response.json();
            if (typeof result.csrfHash !== 'string' || typeof result.message !== 'string' || typeof result.success !== 'boolean'
                || response.ok !== result.success) {
                throw new Error('Respons penyimpanan tidak valid.');
            }
            if (result.success) {
                const category = result.category;
                if (!category || !Number.isSafeInteger(category.id) || category.id <= 0
                    || typeof category.nama !== 'string' || ![0, 1].includes(category.aktif)
                    || (!isCreate && String(category.id) !== form.dataset.categoryId)) {
                    throw new Error('Data kategori tidak valid.');
                }
                if (isCreate) {
                    const row = document.getElementById('category-form-template').content.firstElementChild.cloneNode(true);
                    const name = row.elements.nama;
                    const active = row.elements.aktif;
                    row.action = form.action.replace(/\/$/, '') + '/' + category.id;
                    row.dataset.categoryId = String(category.id);
                    name.id = 'kategori-' + category.id;
                    name.value = category.nama;
                    row.querySelector('label').htmlFor = name.id;
                    active.id = 'kategori-status-' + category.id;
                    active.value = String(category.aktif);
                    row.querySelectorAll('label')[1].htmlFor = active.id;
                    document.getElementById('category-list').appendChild(row);
                    form.elements.nama.value = '';
                } else {
                    form.elements.nama.value = category.nama;
                    form.elements.aktif.value = String(category.aktif);
                    document.querySelectorAll('[data-product-category]').forEach(function (cell) {
                        if (cell.dataset.productCategory === String(category.id)) cell.textContent = category.nama;
                    });
                }
            }
            container.querySelectorAll('input[type="hidden"]').forEach(function (input) {
                if (input.name === createForm.dataset.csrfName) input.value = result.csrfHash;
            });
            message.className = 'alert ' + (result.success ? 'alert-success' : 'alert-danger');
            message.textContent = result.message;
        } catch (error) {
            blocked = true;
            message.className = 'alert alert-danger';
            message.textContent = 'Status penyimpanan tidak dapat dipastikan. Periksa daftar kategori, lalu muat ulang halaman sebelum mencoba lagi.';
        } finally {
            pending = false;
            inputs.forEach(function (item) { item.disabled = false; });
            if (!blocked) buttons.forEach(function (item) { item.disabled = false; });
            button.textContent = originalText;
            form.removeAttribute('aria-busy');
            message.hidden = false;
        }
    });
})();
</script>
</body>
</html>
