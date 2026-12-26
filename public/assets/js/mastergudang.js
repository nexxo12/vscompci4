$(document).ready(function() {
    var ajaxHeaders = {
        "X-Requested-With": "XMLHttpRequest"
    };
    $('#btn-detail-gudang-retur').on('click', function() {
        showDaftarBarangModal('#modal-barang-retur', '#tbl-barang-retur', {
            url: '/master-gudang/retur',
            type: 'POST',
            headers: ajaxHeaders
        });
    });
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

        var isSuperAset = $('#tbl-daftar-aset').data('role') === 'super';
        var asetColumns = [
            { data: 'KODE_ASET', render: escapeText },
            { data: 'NAMA_ASET', render: escapeText },
            { data: 'KATEGORI_ASET', defaultContent: '', render: escapeText },
            { data: 'SERIAL_NUMBER', defaultContent: '', render: escapeText },
            { data: 'TGL_PEROLEHAN', render: escapeText },
            { data: null, render: function(data, type, row) { if (type !== 'display') return (row.LOKASI_PENEMPATAN || '-') + ' ' + (row.PIC_PENGGUNA || '-'); return escapeText(row.LOKASI_PENEMPATAN || '-', type) + '<br><small>' + escapeText(row.PIC_PENGGUNA || '-', type) + '</small>'; } },
            { data: 'KONDISI', render: escapeText },
            { data: 'HARGA_PEROLEHAN', render: function(value, type) { if (type !== 'display' || !isSuperAset) return isSuperAset ? value : ''; return 'Rp ' + Number(value || 0).toLocaleString('id-ID'); } },
            { data: 'AKUMULASI_PENYUSUTAN', render: function(value, type) { if (type !== 'display' || !isSuperAset) return isSuperAset ? value : ''; return 'Rp ' + Number(value || 0).toLocaleString('id-ID'); } },
            { data: 'NILAI_BUKU', render: function(value, type) { if (type !== 'display' || !isSuperAset) return isSuperAset ? value : ''; return 'Rp ' + Number(value || 0).toLocaleString('id-ID'); } },
            { data: 'STATUS_ASET', render: escapeText },
            { data: 'aksi', orderable: false, searchable: false }
        ];
        var asetTable = $('#tbl-daftar-aset').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '/master-gudang/inventaris/data',
                type: 'POST',
                headers: ajaxHeaders,
                data: function(d) {
                    d.kategori = $('#filter-aset-kategori').val();
                    d.lokasi = $('#filter-aset-lokasi').val();
                    d.kondisi = $('#filter-aset-kondisi').val();
                    d.status = $('#filter-aset-status').val();
                }
            },
            columns: asetColumns
        });
        $('#filter-aset-kategori, #filter-aset-lokasi, #filter-aset-kondisi, #filter-aset-status').on('change keyup', function() { asetTable.ajax.reload(null, false); });

        $('#tbl-daftar-aset').on('click', '.btn-edit-aset', function() {
            var id = $(this).data('id');
            $.ajax({ url: '/master-gudang/inventaris/edit', type: 'POST', headers: ajaxHeaders, data: { id: id, mode: 'get' }, dataType: 'json' }).done(function(row) {
                $('#edit-aset-id').val(row.ID_ASET); $('#edit-aset-lokasi').val(row.LOKASI_PENEMPATAN || '');
                $('#edit-aset-pic').val(row.PIC_PENGGUNA || ''); $('#edit-aset-serial').val(row.SERIAL_NUMBER || '');
                $('#edit-aset-kondisi').val(row.KONDISI || 'BAIK'); $('#edit-aset-masa').val(row.MASA_MANFAAT_BULAN || 0);
                $('#edit-aset-residu').val(row.NILAI_RESIDU || 0); $('#edit-aset-keterangan').val(row.KETERANGAN || '');
                $('#modal-edit-aset').modal('show');
            });
        });
        $('#form-edit-aset').on('submit', function(e) {
            e.preventDefault();
            $.ajax({ url: '/master-gudang/inventaris/edit', type: 'POST', headers: ajaxHeaders, data: $(this).serialize(), dataType: 'json' }).done(function() {
                $('#modal-edit-aset').modal('hide'); asetTable.ajax.reload(null, false);
            }).fail(function(xhr) { Swal.fire('Gagal', (xhr.responseJSON || {}).message || 'Aset gagal diperbarui.', 'error'); });
        });
        $('#tbl-daftar-aset').on('click', '.btn-dispose-aset', function() {
            var id = $(this).data('id');
            Swal.fire({ title: 'Dispose aset?', text: 'Pilih kondisi akhir aset.', input: 'select', inputOptions: { RUSAK_BERAT: 'Rusak Berat', HILANG: 'Hilang', DIJUAL_DIHAPUS: 'Dijual/Dihapus' }, showCancelButton: true, confirmButtonText: 'Dispose' }).then(function(result) {
                if (!result.isConfirmed) return;
                $.ajax({ url: '/master-gudang/inventaris/dispose', type: 'POST', headers: ajaxHeaders, data: { id: id, kondisi: result.value }, dataType: 'json' }).done(function(response) {
                    Swal.fire('Berhasil', response.message, 'success'); asetTable.ajax.reload(null, false);
                }).fail(function(xhr) { Swal.fire('Gagal', (xhr.responseJSON || {}).message || 'Dispose gagal.', 'error'); });
            });
        });
        $('#btn-saldo-awal-aset').on('click', function() {
            if (!$('#saldo-aset-barang').hasClass('select2-hidden-accessible')) {
                $('#saldo-aset-barang').select2({
                    theme: 'bootstrap4',
                    width: '100%',
                    dropdownParent: $('#modal-saldo-awal-aset'),
                    ajax: {
                        url: '/master-gudang/cari-barang',
                        type: 'POST',
                        headers: ajaxHeaders,
                        dataType: 'json',
                        data: function(params) { return { q: params.term || '' }; },
                        processResults: function(response) { return response; }
                    }
                });
            }
            $('#modal-saldo-awal-aset').modal('show');
        });
        $('#form-saldo-awal-aset').on('submit', function(e) {
            e.preventDefault();
            $.ajax({ url: '/master-gudang/inventaris/saldo-awal', type: 'POST', headers: ajaxHeaders, data: $(this).serialize(), dataType: 'json' }).done(function(response) {
                $('#modal-saldo-awal-aset').modal('hide'); Swal.fire('Berhasil', response.message, 'success'); asetTable.ajax.reload(null, false);
            }).fail(function(xhr) { Swal.fire('Gagal', (xhr.responseJSON || {}).message || 'Saldo awal gagal.', 'error'); });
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
