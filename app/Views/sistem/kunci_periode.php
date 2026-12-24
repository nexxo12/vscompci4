<!DOCTYPE html>
<html>
<?php
$closingSuccess = session()->getFlashdata('success');
$closingError = session()->getFlashdata('error');
?>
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
                        <div class="page-title-box"><h4 class="page-title">Kunci Periode Bulanan</h4></div>
                        <form method="post" action="/sistem/kunci-periode" class="card card-body mb-3">
                            <h5>Kunci periode baru</h5>
                            <div class="form-row align-items-end">
                                <div class="form-group col-md-3"><label for="closing-month">Bulan</label><select class="form-control" id="closing-month" name="bulan" required><?php foreach ($months as $number => $label) : ?><option value="<?= $number; ?>" <?= (int) date('n') === $number ? 'selected' : ''; ?>><?= esc($label); ?></option><?php endforeach; ?></select></div>
                                <div class="form-group col-md-2"><label for="closing-year">Tahun</label><select class="form-control" id="closing-year" name="tahun" required><?php for ($year = (int) date('Y') - 5; $year <= (int) date('Y') + 1; $year++) : ?><option value="<?= $year; ?>" <?= $year === (int) date('Y') ? 'selected' : ''; ?>><?= $year; ?></option><?php endfor; ?></select></div>
                                <div class="form-group col-md-5"><label for="closing-note">Catatan</label><input class="form-control" id="closing-note" name="catatan" maxlength="255"></div>
                                <div class="form-group col-md-2"><button class="btn btn-danger" type="submit">Kunci Periode</button></div>
                            </div>
                        </form>
                        <div class="card"><div class="card-body table-responsive">
                            <table class="table table-striped" id="closing-period-table">
                                <thead><tr><th>Periode</th><th>Status</th><th>Dikunci Oleh &amp; Waktu</th><th>Dibuka Oleh &amp; Waktu</th><th>Catatan</th><th>Aksi</th></tr></thead>
                                <tbody>
                                <?php foreach ($periods as $period) :
                                    $month = (int) date('n', strtotime((string) $period['PERIODE']));
                                    $status = strtoupper((string) $period['STATUS_LOCK']);
                                ?>
                                    <tr>
                                        <td><?= esc(($months[$month] ?? '') . ' ' . date('Y', strtotime((string) $period['PERIODE']))); ?></td>
                                        <td><span class="badge badge-<?= $status === 'LOCKED' ? 'danger' : 'success'; ?>"><?= esc($status); ?></span></td>
                                        <td><?= esc($period['LOCKED_BY_NAME'] ?? $period['LOCKED_BY'] ?? ''); ?><br><?= esc($period['LOCKED_AT'] ?? ''); ?></td>
                                        <td><?= esc($period['UNLOCKED_BY_NAME'] ?? $period['UNLOCKED_BY'] ?? ''); ?><br><?= esc($period['UNLOCKED_AT'] ?? ''); ?></td>
                                        <td><?= esc($period['CATATAN'] ?? ''); ?></td>
                                        <td><button type="button" class="btn btn-sm btn-<?= $status === 'LOCKED' ? 'success' : 'danger'; ?> js-period-toggle" data-id="<?= (int) $period['ID_CLOSING']; ?>" data-status="<?= $status === 'LOCKED' ? 'OPEN' : 'LOCKED'; ?>" data-action="<?= $status === 'LOCKED' ? 'Buka Kunci' : 'Kunci Ulang'; ?>"><?= $status === 'LOCKED' ? 'Buka Kunci' : 'Kunci Ulang'; ?></button></td>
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
    <div class="modal fade" id="period-confirm-modal" tabindex="-1" role="dialog" aria-labelledby="period-confirm-title" aria-hidden="true">
        <div class="modal-dialog" role="document"><div class="modal-content">
            <form method="post" id="period-confirm-form">
                <div class="modal-header"><h5 class="modal-title" id="period-confirm-title">Konfirmasi Perubahan Periode</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body">
                    <p id="period-confirm-description"></p>
                    <input type="hidden" name="status" id="period-next-status">
                    <div class="form-group"><label for="period-reason">Alasan (wajib)</label><textarea class="form-control" id="period-reason" name="alasan" maxlength="255" required></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Konfirmasi</button></div>
            </form>
        </div></div>
    </div>
    <?= $this->include('layout/footer_js'); ?>
    <script>
        <?php if ($closingSuccess) : ?>
        Swal.fire('Berhasil', <?= json_encode($closingSuccess, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>, 'success');
        <?php endif; ?>
        <?php if ($closingError) : ?>
        Swal.fire('Gagal', <?= json_encode($closingError, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>, 'error');
        <?php endif; ?>
        $(function () {
            $('#closing-period-table').DataTable({order: [[0, 'desc']]});
            $('#closing-period-table').on('click', '.js-period-toggle', function () {
                var button = $(this);
                $('#period-confirm-form').attr('action', '/sistem/kunci-periode/' + button.data('id') + '/toggle');
                $('#period-next-status').val(button.data('status'));
                $('#period-confirm-description').text(button.data('action') + ' periode ini?');
                $('#period-reason').val('');
                $('#period-confirm-modal').modal('show');
            });
        });
    </script>
</body>
</html>
