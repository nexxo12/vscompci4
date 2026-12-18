<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($tittle); ?></title>
    <?= $this->include('layout/header_head'); ?>
</head>
<body class="fixed-left">
    <div id="wrapper">
        <?= $this->include('layout/sidebar_left'); ?>
        <div class="content-page">
            <div class="content">
                <?= $this->include('layout/header'); ?>
                <div class="page-content-wrapper">
                    <div class="container-fluid">
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="page-title-box">
                                    <h4 class="page-title">Setting User</h4>
                                </div>
                            </div>
                        </div>
                        <?php if (session()->getFlashdata('success')) : ?>
                            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')); ?></div>
                        <?php endif; ?>
                        <?php if (session()->getFlashdata('error')) : ?>
                            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')); ?></div>
                        <?php endif; ?>
                        <div class="card">
                            <div class="card-header">Tambah User</div>
                            <div class="card-body">
                                <form action="<?= site_url('user/create'); ?>" method="post">
                                    <?= csrf_field(); ?>
                                    <div class="form-row">
                                        <div class="form-group col-md-4">
                                            <label for="USERNAME">Username</label>
                                            <input class="form-control" id="USERNAME" name="USERNAME" maxlength="20" required value="<?= esc(old('USERNAME') ?? ''); ?>">
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label for="PASSWORD">Password</label>
                                            <input class="form-control" id="PASSWORD" name="PASSWORD" type="password" required>
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label for="NAMA_LOGIN">Nama Lengkap</label>
                                            <input class="form-control" id="NAMA_LOGIN" name="NAMA_LOGIN" maxlength="50" required value="<?= esc(old('NAMA_LOGIN') ?? ''); ?>">
                                        </div>
                                        <div class="form-group col-md-8">
                                            <label for="ALAMAT_LOGIN">Alamat</label>
                                            <input class="form-control" id="ALAMAT_LOGIN" name="ALAMAT_LOGIN" maxlength="100" required value="<?= esc(old('ALAMAT_LOGIN') ?? ''); ?>">
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label for="LEVEL">Level</label>
                                            <select class="form-control" id="LEVEL" name="LEVEL" required>
                                                <option value="super">super</option>
                                                <option value="kasir" selected>kasir</option>
                                            </select>
                                        </div>
                                    </div>
                                    <button class="btn btn-primary" type="submit">Tambah User</button>
                                </form>
                            </div>
                        </div>
                        <div class="card">
                            <div class="card-header">Daftar User</div>
                            <div class="card-body table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Username</th>
                                            <th>Nama Lengkap</th>
                                            <th>Alamat</th>
                                            <th>Level</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $index => $user) : ?>
                                            <tr>
                                                <td><?= $index + 1; ?></td>
                                                <td><?= esc($user['USERNAME'] ?? ''); ?></td>
                                                <td><?= esc($user['NAMA_LOGIN'] ?? ''); ?></td>
                                                <td><?= esc($user['ALAMAT_LOGIN'] ?? ''); ?></td>
                                                <td><?= esc($user['LEVEL'] ?? ''); ?></td>
                                                <td>
                                                    <button
                                                        class="btn btn-warning btn-sm btn-edit-user"
                                                        type="button"
                                                        data-toggle="modal"
                                                        data-target="#modal-update-user"
                                                        data-id="<?= (int) $user['ID_LOGIN']; ?>"
                                                        data-username="<?= esc($user['USERNAME'] ?? '', 'attr'); ?>"
                                                        data-name="<?= esc($user['NAMA_LOGIN'] ?? '', 'attr'); ?>"
                                                        data-address="<?= esc($user['ALAMAT_LOGIN'] ?? '', 'attr'); ?>"
                                                        data-level="<?= esc(strtolower(trim((string) ($user['LEVEL'] ?? ''))), 'attr'); ?>">
                                                        Update Data User
                                                    </button>
                                                    <?php if ((int) $user['ID_LOGIN'] !== (int) session()->get('ID_LOGIN')) : ?>
                                                        <form class="d-inline" action="<?= site_url('user/delete'); ?>" method="post" onsubmit="return confirm('Yakin ingin menghapus user ini?');">
                                                            <?= csrf_field(); ?>
                                                            <input type="hidden" name="ID_LOGIN" value="<?= (int) $user['ID_LOGIN']; ?>">
                                                            <button class="btn btn-danger btn-sm" type="submit">Delete User</button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal fade" id="modal-update-user" tabindex="-1" role="dialog" aria-labelledby="modal-update-user-title" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <form action="<?= site_url('user/update'); ?>" method="post">
                            <?= csrf_field(); ?>
                            <div class="modal-header">
                                <h5 class="modal-title" id="modal-update-user-title">Update Data User</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" id="update-user-id" name="ID_LOGIN">
                                <div class="form-group">
                                    <label for="update-user-username">Username</label>
                                    <input class="form-control" id="update-user-username" name="USERNAME" maxlength="20" required>
                                </div>
                                <div class="form-group">
                                    <label for="update-user-name">Nama Lengkap</label>
                                    <input class="form-control" id="update-user-name" name="NAMA_LOGIN" maxlength="50">
                                </div>
                                <div class="form-group">
                                    <label for="update-user-address">Alamat</label>
                                    <input class="form-control" id="update-user-address" name="ALAMAT_LOGIN" maxlength="100">
                                </div>
                                <div class="form-group">
                                    <label for="update-user-level">Level</label>
                                    <select class="form-control" id="update-user-level" name="LEVEL" required>
                                        <option value="super">super</option>
                                        <option value="kasir">kasir</option>
                                    </select>
                                </div>
                                <div class="form-group mb-0">
                                    <label for="update-user-password">Password baru <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
                                    <input class="form-control" id="update-user-password" name="PASSWORD" type="password">
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <footer class="footer"><?= $this->include('layout/footerc'); ?></footer>
        </div>
    </div>
    <?= $this->include('layout/footer_js'); ?>
    <script>
        $('.btn-edit-user').on('click', function() {
            var button = $(this);
            $('#update-user-id').val(button.attr('data-id'));
            $('#update-user-username').val(button.attr('data-username'));
            $('#update-user-name').val(button.attr('data-name'));
            $('#update-user-address').val(button.attr('data-address'));
            $('#update-user-level').val(button.attr('data-level'));
            $('#update-user-password').val('');
        });
    </script>
</body>
</html>
