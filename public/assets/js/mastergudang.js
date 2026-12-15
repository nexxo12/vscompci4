$(document).ready(function() {
    var ajaxHeaders = {
        "X-Requested-With": "XMLHttpRequest"
    };
    var escapeText = function(value, type) {
        if (type !== 'display') return value;
        return $('<div>').text(value == null ? '' : value).html();
    };

    var stokTable = $('#tbl-stok-gudang').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '/master-gudang/stok',
            type: 'POST',
            headers: ajaxHeaders,
            data: function(data) {
                data.gudang = $('#filter-gudang').val();
            }
        },
        columns: [
            { data: 'ID_BARANG', render: escapeText },
            { data: 'NAMA_BARANG', render: escapeText },
            { data: 'KATEGORI', defaultContent: '', render: escapeText },
            { data: 'NAMA_GUDANG', render: escapeText },
            { data: 'STOK' },
            { data: 'SATUAN', render: escapeText },
            {
                data: 'HARGA_MODAL',
                render: function(value, type) {
                    if (type !== 'display') return value;
                    return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
                }
            },
            {
                data: 'TOTAL_VALUASI',
                render: function(value, type) {
                    if (type !== 'display') return value;
                    return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
                }
            }
        ]
    });

    var mutationTable = $('#tbl-riwayat-mutasi').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '/master-gudang/mutasi',
            type: 'POST',
            headers: ajaxHeaders
        },
        order: [[1, 'desc']],
        columns: [
            { data: 'NO_MUTASI', render: escapeText },
            { data: 'TANGGAL_MUTASI', render: escapeText },
            {
                data: null,
                render: function(data, type, row) {
                    return escapeText(row.ID_BARANG + ' - ' + row.NAMA_BARANG, type);
                }
            },
            { data: 'ASAL', render: escapeText },
            { data: 'TUJUAN', render: escapeText },
            { data: 'QTY' },
            { data: 'REF_TRANSAKSI', defaultContent: '', render: escapeText },
            { data: 'KETERANGAN', defaultContent: '', render: escapeText }
        ]
    });

    $('#filter-gudang').on('change', function() {
        stokTable.ajax.reload();
    });

    $('#btn-sinkronisasi-stok-gudang').on('click', function() {
        Swal.fire({
            title: 'Sinkronisasi stok Gudang Utama?',
            text: 'Stok Gudang Utama akan disamakan dengan STOK pada semua master barang. Stok Gudang Retur tidak berubah.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, sinkronkan',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.isConfirmed) return;

            var $button = $('#btn-sinkronisasi-stok-gudang');
            $button.prop('disabled', true);
            $.ajax({
                url: '/master-gudang/sinkronisasi-stok',
                type: 'POST',
                dataType: 'json',
                headers: ajaxHeaders
            }).done(function(response) {
                Swal.fire(
                    'Berhasil',
                    response.message + ' Jumlah master barang: ' + response.total_barang + '.',
                    'success'
                ).then(function() {
                    window.location.reload();
                });
            }).fail(function(xhr) {
                var response = xhr.responseJSON || {};
                Swal.fire('Gagal', response.message || 'Sinkronisasi stok tidak dapat diselesaikan.', 'error');
            }).always(function() {
                $button.prop('disabled', false);
            });
        });
    });

    $('#barang-mutasi-gudang').select2({
        theme: 'bootstrap4',
        width: '100%',
        dropdownParent: $('#modal-mutasi-gudang'),
        placeholder: 'Cari kode atau nama barang',
        minimumInputLength: 1,
        ajax: {
            url: '/master-gudang/cari-barang',
            type: 'POST',
            headers: ajaxHeaders,
            dataType: 'json',
            delay: 250,
            data: function(params) {
                return { q: params.term || '' };
            },
            processResults: function(response) {
                return response;
            }
        }
    });

    $('#btn-mutasi-gudang').on('click', function() {
        $('#form-mutasi-gudang')[0].reset();
        $('#barang-mutasi-gudang').val(null).trigger('change');
        $('#modal-mutasi-gudang').modal('show');
    });

    $('#form-mutasi-gudang').on('submit', function(event) {
        event.preventDefault();
        var $button = $('#simpan-mutasi-gudang');
        $button.prop('disabled', true);

        $.ajax({
            url: '/master-gudang/simpan-mutasi',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            headers: ajaxHeaders
        }).done(function(response) {
            $('#modal-mutasi-gudang').modal('hide');
            stokTable.ajax.reload(null, false);
            mutationTable.ajax.reload(null, false);
            Swal.fire({
                title: 'Mutasi berhasil disimpan',
                text: response.message + ' ' + response.no_mutasi,
                icon: 'success',
                showCancelButton: true,
                confirmButtonText: 'Cetak Tanda Terima',
                cancelButtonText: 'Selesai'
            }).then(function(result) {
                if (result.isConfirmed) {
                    var receiptUrl = '/master-gudang/mutasi/cetak/' + encodeURIComponent(response.no_mutasi);
                    var printWindow = window.open(receiptUrl, '_blank');
                    if (!printWindow) {
                        window.location.href = receiptUrl;
                        return;
                    }
                }
                window.location.reload();
            });
        }).fail(function(xhr) {
            var response = xhr.responseJSON || {};
            Swal.fire('Gagal', response.message || 'Mutasi tidak dapat disimpan.', 'error');
        }).always(function() {
            $button.prop('disabled', false);
        });
    });
});
