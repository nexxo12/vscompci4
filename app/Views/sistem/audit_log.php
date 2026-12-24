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
                        <div class="page-title-box"><h4 class="page-title">Log Aktivitas</h4></div>
                        <form method="get" class="card card-body mb-3">
                            <div class="form-row">
                                <div class="form-group col-md-2"><label for="audit-start">Dari tanggal</label><input class="form-control" id="audit-start" type="date" name="start_date" value="<?= esc($filters['start_date'] ?? ''); ?>"></div>
                                <div class="form-group col-md-2"><label for="audit-end">Sampai tanggal</label><input class="form-control" id="audit-end" type="date" name="end_date" value="<?= esc($filters['end_date'] ?? ''); ?>"></div>
                                <div class="form-group col-md-2"><label for="audit-module">Modul</label><select class="form-control" id="audit-module" name="modul"><option value="">Semua</option><?php foreach ($modules as $option) : ?><option value="<?= esc($option['MODUL']); ?>" <?= ($filters['modul'] ?? '') === $option['MODUL'] ? 'selected' : ''; ?>><?= esc($option['MODUL']); ?></option><?php endforeach; ?></select></div>
                                <div class="form-group col-md-2"><label for="audit-action">Aksi</label><select class="form-control" id="audit-action" name="aksi"><option value="">Semua</option><?php foreach ($actions as $option) : ?><option value="<?= esc($option['AKSI']); ?>" <?= ($filters['aksi'] ?? '') === $option['AKSI'] ? 'selected' : ''; ?>><?= esc($option['AKSI']); ?></option><?php endforeach; ?></select></div>
                                <div class="form-group col-md-2"><label for="audit-user">User</label><select class="form-control" id="audit-user" name="user"><option value="">Semua</option><?php foreach ($users as $option) : ?><option value="<?= esc($option['USERNAME']); ?>" <?= ($filters['user'] ?? '') === $option['USERNAME'] ? 'selected' : ''; ?>><?= esc($option['USERNAME']); ?></option><?php endforeach; ?></select></div>
                                <div class="form-group col-md-2 align-self-end"><button class="btn btn-primary" type="submit">Filter</button> <a class="btn btn-light" href="/sistem/audit-log">Reset</a></div>
                            </div>
                        </form>
                        <div class="card"><div class="card-body table-responsive">
                            <table class="table table-striped" id="activity-log-table">
                                <thead><tr><th>Waktu</th><th>User</th><th>Modul</th><th>Aksi</th><th>Ref ID</th><th>Deskripsi</th><th>Detail</th></tr></thead>
                                <tbody>
                                <?php foreach ($logs as $log) :
                                    $action = strtoupper((string) $log['AKSI']);
                                    $badge = in_array($action, ['DELETE', 'VOID'], true) ? 'danger' : (in_array($action, ['UPDATE', 'MUTASI'], true) ? 'warning' : (in_array($action, ['CREATE', 'APPROVE'], true) ? 'success' : (in_array($action, ['LOCK', 'UNLOCK'], true) ? 'info' : 'secondary')));
                                ?>
                                    <tr>
                                        <td><?= esc($log['WAKTU_LOG'] ?? ''); ?></td>
                                        <td><?= esc($log['USERNAME'] ?? ''); ?> <span class="badge badge-secondary"><?= esc($log['LEVEL'] ?? ''); ?></span></td>
                                        <td><?= esc($log['MODUL'] ?? ''); ?></td>
                                        <td><span class="badge badge-<?= $badge; ?>"><?= esc($action); ?></span></td>
                                        <td><?= esc($log['REF_ID'] ?? ''); ?></td>
                                        <td><?= esc($log['DESKRIPSI'] ?? ''); ?></td>
                                        <td><button class="btn btn-sm btn-info js-audit-detail" type="button" data-id="<?= (int) $log['ID_LOG']; ?>">Detail JSON</button></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div></div>
                    </div>
                </div>
            </div>
            <?= $this->include('layout/footerc'); ?>
        </div>
    </div>
    <div class="modal fade" id="audit-detail-modal" tabindex="-1" role="dialog" aria-labelledby="audit-detail-title" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="audit-detail-title">Detail Perubahan</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <div class="row"><div class="col-md-6"><h6>Data Lama</h6><pre id="audit-old-json" class="border p-3"></pre></div><div class="col-md-6"><h6>Data Baru</h6><pre id="audit-new-json" class="border p-3"></pre></div></div>
                <p class="mb-0"><strong>IP Address:</strong> <span id="audit-ip-address"></span></p>
            </div>
        </div></div>
    </div>
    <?= $this->include('layout/footer_js'); ?>
    <script>
        $(function () {
            $('#activity-log-table').DataTable({order: [[0, 'desc']]});
            $('#activity-log-table').on('click', '.js-audit-detail', function () {
                var id = $(this).data('id');
                $.getJSON('/sistem/audit-log/' + id, function (data) {
                    $('#audit-old-json').text(data.data_lama);
                    $('#audit-new-json').text(data.data_baru);
                    $('#audit-ip-address').text(data.ip_address);
                    $('#audit-detail-modal').modal('show');
                }).fail(function () {
                    Swal.fire('Gagal', 'Detail log gagal dimuat.', 'error');
                });
            });
        });
    </script>
</body>
</html>
