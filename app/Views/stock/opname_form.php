<?php
/**
 * @var string $tittle
 * @var array $warehouses
 * @var int $warehouseId
 * @var array $items
 * @var string $tanggal
 */
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($tittle); ?></title>
    <?= $this->include('layout/header_head'); ?>
</head>
<body class="fixed-left">
    <div id="preloader"><div id="status"><div class="spinner"></div></div></div>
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
                                    <div class="btn-group float-right">
                                        <a href="/stock-opname" class="btn btn-outline-secondary">Kembali</a>
                                    </div>
                                    <h4 class="page-title">Buat Stock Opname (Draft)</h4>
                                </div>
                            </div>
                        </div>

                        <?php if (session()->getFlashdata('error')) : ?>
                            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')); ?></div>
                        <?php endif; ?>
                        <?php if (empty($items)) : ?>
                            <div class="alert alert-warning">Master barang masih kosong, stock opname belum dapat dibuat.</div>
                        <?php else : ?>
                            <form method="post" action="/stock-opname/simpan">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="items_json" id="items-json">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="form-row">
                                            <div class="form-group col-md-4">
                                                <label for="opname-date">Tanggal Opname</label>
                                                <input id="opname-date" class="form-control" type="date" name="tanggal_opname" value="<?= esc($tanggal); ?>" required>
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label for="opname-warehouse">Gudang</label>
                                                <select id="opname-warehouse" class="form-control" name="id_gudang" required>
                                                    <?php foreach ($warehouses as $warehouse) : ?>
                                                        <option value="<?= (int) $warehouse['ID_GUDANG']; ?>" <?= $warehouseId === (int) $warehouse['ID_GUDANG'] ? 'selected' : ''; ?>>
                                                            <?= esc($warehouse['NAMA_GUDANG']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label for="opname-note">Catatan</label>
                                                <input id="opname-note" class="form-control" type="text" name="catatan" maxlength="255">
                                            </div>
                                        </div>
                                        <div class="alert alert-info">
                                            Isi stok fisik untuk setiap barang. Stok sistem akan dikunci sebagai snapshot dan diperiksa ulang saat persetujuan.
                                        </div>
                                        <div class="form-row align-items-end">
                                            <div class="form-group col-md-8">
                                                <label for="search-opname-item">Cari Barang</label>
                                                <input id="search-opname-item" class="form-control" type="search" placeholder="Kode atau nama barang">
                                            </div>
                                            <div class="form-group col-md-4">
                                                <button id="btn-sync-opname-items" class="btn btn-outline-primary" type="button">
                                                    <i class="mdi mdi-sync"></i> Sinkronkan Daftar Barang
                                                </button>
                                            </div>
                                        </div>
                                        <div id="opname-sync-status" class="alert" role="status" style="display: none;"></div>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped" id="opname-items">
                                                <thead>
                                                    <tr><th>Kode</th><th>Nama Barang</th><th>Stok Sistem</th><th>Stok Fisik</th><th>Satuan</th><th>Alasan Selisih (opsional)</th></tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($items as $item) : ?>
                                                        <tr>
                                                            <td><?= esc($item['ID_BARANG']); ?></td>
                                                            <td><?= esc($item['NAMA_BARANG']); ?></td>
                                                            <td class="text-right"><?= (int) $item['STOK_SISTEM']; ?></td>
                                                            <td>
                                                                <input class="form-control" type="number" min="0" step="1"
                                                                    data-field="stok-fisik" data-id-barang="<?= esc($item['ID_BARANG']); ?>"
                                                                    value="<?= (int) $item['STOK_SISTEM']; ?>">
                                                            </td>
                                                            <td><?= esc($item['SATUAN'] ?? ''); ?></td>
                                                            <td>
                                                                <input class="form-control" type="text" maxlength="255"
                                                                    data-field="alasan" placeholder="Alasan jika ada selisih">
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <button class="btn btn-primary" type="submit">Simpan Draft</button>
                                        <a href="/stock-opname" class="btn btn-secondary">Batal</a>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?= $this->include('layout/footerc'); ?>
        </div>
    </div>
    <?= $this->include('layout/footer_js'); ?>
    <script>
        $(function() {
            $('form[action="/stock-opname/simpan"]').on('submit', function(event) {
                var items = [];
                var invalid = false;
                $('#opname-items tbody tr').each(function() {
                    var $row = $(this);
                    var $physical = $row.find('[data-field="stok-fisik"]');
                    var physical = $physical.val();
                    if (physical === '' || !/^\d+$/.test(physical) || !$physical[0].checkValidity()) {
                        invalid = true;
                        $physical.addClass('is-invalid');
                        return;
                    }

                    items.push({
                        id_barang: String($physical.data('id-barang')),
                        stok_fisik: physical,
                        alasan: $row.find('[data-field="alasan"]').val()
                    });
                });
                if (invalid) {
                    event.preventDefault();
                    window.alert('Pastikan stok fisik setiap barang berupa bilangan bulat nol atau lebih.');
                    return;
                }
                $('#items-json').val(JSON.stringify(items));
            });
            $('#search-opname-item').on('input', function() {
                var term = $(this).val().toLowerCase();
                $('#opname-items tbody tr').each(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(term) !== -1);
                });
            });
            $('#btn-sync-opname-items').on('click', function() {
                var $button = $(this);
                var $status = $('#opname-sync-status');
                var preserved = Object.create(null);

                $('#opname-items tbody [data-field="stok-fisik"]').each(function() {
                    var $physical = $(this);
                    var itemId = $physical.attr('data-id-barang');
                    var $row = $physical.closest('tr');
                    preserved[itemId] = {
                        stok_fisik: $physical.val(),
                        alasan: $row.find('[data-field="alasan"]').val()
                    };
                });

                $button.prop('disabled', true);
                $status.hide().removeClass('alert-success alert-danger').text('');
                $.ajax({
                    url: '/stock-opname/barang',
                    type: 'GET',
                    dataType: 'json',
                    data: { gudang: $('#opname-warehouse').val() }
                }).done(function(response) {
                    if (!response || response.status !== 'success' || !Array.isArray(response.items)) {
                        $status.addClass('alert-danger').text('Format data sinkronisasi tidak valid.').show();
                        return;
                    }

                    var $rows = $();
                    var validItems = true;
                    $.each(response.items, function(_, item) {
                        if (!item || typeof item.ID_BARANG !== 'string') {
                            validItems = false;
                            return false;
                        }

                        var itemId = item.ID_BARANG;
                        var previous = Object.prototype.hasOwnProperty.call(preserved, itemId)
                            ? preserved[itemId]
                            : null;
                        var $row = $('<tr>');
                        $row.append($('<td>').text(itemId));
                        $row.append($('<td>').text(item.NAMA_BARANG || ''));
                        $row.append($('<td>', { class: 'text-right' }).text(Number(item.STOK_SISTEM || 0)));

                        var $physicalCell = $('<td>');
                        $physicalCell.append($('<input>', {
                            class: 'form-control',
                            type: 'number',
                            min: 0,
                            step: 1,
                            'data-field': 'stok-fisik',
                            'data-id-barang': itemId,
                            value: previous ? previous.stok_fisik : Number(item.STOK_SISTEM || 0)
                        }));
                        $row.append($physicalCell);
                        $row.append($('<td>').text(item.SATUAN || ''));

                        var $reasonCell = $('<td>');
                        $reasonCell.append($('<input>', {
                            class: 'form-control',
                            type: 'text',
                            maxlength: 255,
                            'data-field': 'alasan',
                            placeholder: 'Alasan jika ada selisih',
                            value: previous ? previous.alasan : ''
                        }));
                        $row.append($reasonCell);
                        $rows = $rows.add($row);
                    });

                    if (!validItems) {
                        $status.addClass('alert-danger').text('Ada data barang tidak valid; daftar tidak diubah.').show();
                        return;
                    }

                    $('#opname-items tbody').empty().append($rows);
                    var term = $('#search-opname-item').val().toLowerCase();
                    $('#opname-items tbody tr').each(function() {
                        $(this).toggle($(this).text().toLowerCase().indexOf(term) !== -1);
                    });
                    $status.addClass('alert-success')
                        .text((response.message || 'Daftar barang disinkronkan.') + ' Total barang: ' + response.items.length + '.')
                        .show();
                }).fail(function(xhr) {
                    var response = xhr.responseJSON || {};
                    $status.addClass('alert-danger')
                        .text(response.message || 'Daftar barang gagal disinkronkan.')
                        .show();
                }).always(function() {
                    $button.prop('disabled', false);
                });
            });
            $('#opname-warehouse').on('change', function() {
                window.location.href = '/stock-opname/buat?gudang=' + encodeURIComponent($(this).val());
            });
        });
    </script>
</body>
</html>
