(function ($) {
    'use strict';

    var config = window.payrollConfig;
    var table;

    function escapeHtml(value) {
        return $('<div>').text(value == null ? '' : String(value)).html();
    }

    function rupiah(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID', {
            maximumFractionDigits: 2
        });
    }

    function localDate() {
        var date = new Date();
        return [
            date.getFullYear(),
            String(date.getMonth() + 1).padStart(2, '0'),
            String(date.getDate()).padStart(2, '0')
        ].join('-');
    }

    function showMessage(icon, title, text) {
        if (window.Swal) {
            return Swal.fire({ icon: icon, title: title, text: text });
        }
        window.alert(title + ': ' + text);
    }

    function requestError(xhr) {
        var message = xhr.responseJSON && xhr.responseJSON.message
            ? xhr.responseJSON.message
            : 'Permintaan gagal diproses. Silakan coba kembali.';
        showMessage('error', 'Terjadi kesalahan', message);
    }

    function periodParams() {
        return {
            bulan: $('#filter-bulan').val(),
            tahun: $('#filter-tahun').val()
        };
    }

    function renderActions(row) {
        var id = Number(row.id_gaji);
        var name = escapeHtml(row.nama_karyawan);
        if (row.payment_gaji) {
            return '<a class="btn btn-success btn-sm" target="_blank" rel="noopener" href="' +
                config.baseUrl + '/slip/' + id + '" title="Cetak slip"><i class="mdi mdi-printer"></i></a> ' +
                '<button type="button" class="btn btn-outline-warning btn-sm btn-cancel-payment" data-id="' +
                id + '" title="Batal bayar"><i class="mdi mdi-undo"></i></button>';
        }

        return '<button type="button" class="btn btn-warning btn-sm btn-edit-payroll" data-id="' + id +
            '" title="Edit"><i class="mdi mdi-pencil"></i></button> ' +
            '<button type="button" class="btn btn-success btn-sm btn-pay-payroll" data-id="' + id +
            '" data-name="' + name + '" title="Bayar"><i class="mdi mdi-cash-check"></i></button> ' +
            '<button type="button" class="btn btn-danger btn-sm btn-delete-payroll" data-id="' + id +
            '" title="Hapus"><i class="mdi mdi-delete"></i></button>';
    }

    function updateSummary(summary) {
        $('#summary-anggaran').text(rupiah(summary.anggaran));
        $('#summary-dibayar').text(rupiah(summary.dibayar));
        $('#summary-belum-dibayar').text(rupiah(summary.belum_dibayar));
        $('#summary-karyawan').text(Number(summary.jumlah_karyawan || 0).toLocaleString('id-ID'));
    }

    function refreshPayroll() {
        $.ajax({
            url: config.baseUrl + '/data',
            method: 'GET',
            data: periodParams(),
            dataType: 'json'
        }).done(function (response) {
            if (response.status !== 'success') {
                showMessage('error', 'Gagal memuat data', response.message || 'Data tidak tersedia.');
                return;
            }

            updateSummary(response.data.summary);
            if (table) {
                table.clear().rows.add(response.data.rows).draw();
                return;
            }

            table = $('#payroll-table').DataTable({
                data: response.data.rows,
                pageLength: 10,
                order: [],
                columns: [
                    { data: null, searchable: false, orderable: false, render: function (data, type, row, meta) { return meta.row + meta.settings._iDisplayStart + 1; } },
                    {
                        data: null,
                        render: function (data, type, row) {
                            if (type !== 'display') {
                                return row.nama_karyawan;
                            }
                            return '<strong>' + escapeHtml(row.nama_karyawan) + '</strong><br><small class="text-muted">' +
                                escapeHtml(row.nama_jabatan) + ' &middot; ' + escapeHtml(row.departement_jabatan) + '</small>';
                        }
                    },
                    { data: 'gaji_pokok', render: function (data, type) { return type === 'display' ? rupiah(data) : data; } },
                    { data: 'tunjangan_gaji', render: function (data, type) { return type === 'display' ? rupiah(data) : data; } },
                    { data: 'insentif_gaji', render: function (data, type) { return type === 'display' ? rupiah(data) : data; } },
                    { data: 'lembur_gaji', render: function (data, type) { return type === 'display' ? rupiah(data) : data; } },
                    { data: 'potongan_gaji', render: function (data, type) { return type === 'display' ? rupiah(data) : data; } },
                    { data: 'pph_gaji', render: function (data, type) { return type === 'display' ? rupiah(data) : data; } },
                    { data: 'total_gaji', className: 'payroll-total', render: function (data, type) { return type === 'display' ? rupiah(data) : data; } },
                    {
                        data: 'payment_gaji',
                        render: function (data, type) {
                            if (!data) {
                                return type === 'display' ? '<span class="badge badge-warning">Belum Dibayar</span>' : 'Belum Dibayar';
                            }
                            var parts = data.split('-');
                            var formatted = parts.length === 3 ? parts[2] + '-' + parts[1] + '-' + parts[0] : data;
                            return type === 'display'
                                ? '<span class="badge badge-success">Lunas (' + escapeHtml(formatted) + ')</span>'
                                : 'Lunas ' + formatted;
                        }
                    },
                    { data: null, searchable: false, orderable: false, className: 'payroll-actions', render: function (data, type, row) { return type === 'display' ? renderActions(row) : ''; } }
                ],
                language: {
                    emptyTable: 'Belum ada data gaji pada periode ini.',
                    info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    search: 'Cari:',
                    zeroRecords: 'Data tidak ditemukan',
                    paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' }
                }
            });
        }).fail(requestError);
    }

    function calculateTotal() {
        var base = Number($('#edit-gaji-pokok').data('amount')) || 0;
        var allowance = Number($('#edit-tunjangan').val()) || 0;
        var incentive = Number($('#edit-insentif').val()) || 0;
        var overtime = Number($('#edit-lembur').val()) || 0;
        var deduction = Number($('#edit-potongan').val()) || 0;
        var pph = Number($('#edit-pph').val()) || 0;
        $('#edit-total-gaji').val(rupiah(base + allowance + incentive + overtime - deduction - pph));
    }

    function confirmAction(options, callback) {
        if (!window.Swal) {
            if (window.confirm(options.text)) {
                callback();
            }
            return;
        }
        Swal.fire({
            title: options.title,
            text: options.text,
            icon: options.icon || 'warning',
            showCancelButton: true,
            confirmButtonText: options.confirmButtonText || 'Ya, lanjutkan',
            cancelButtonText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                callback();
            }
        });
    }

    $(function () {
        refreshPayroll();

        $('#btn-filter-gaji').on('click', refreshPayroll);
        $('#btn-generate-gaji').on('click', function () {
            var params = periodParams();
            confirmAction({
                title: 'Generate gaji?',
                text: 'Data gaji yang belum tersedia akan dibuat untuk periode yang dipilih.',
                icon: 'question',
                confirmButtonText: 'Generate'
            }, function () {
                $.ajax({
                    url: config.baseUrl + '/generate',
                    method: 'POST',
                    data: params,
                    dataType: 'json'
                }).done(function (response) {
                    showMessage('success', 'Berhasil', response.message);
                    refreshPayroll();
                }).fail(requestError);
            });
        });

        $('#payroll-table').on('click', '.btn-edit-payroll', function () {
            var id = $(this).data('id');
            $.getJSON(config.baseUrl + '/' + id).done(function (response) {
                if (response.status !== 'success') {
                    showMessage('error', 'Tidak dapat mengedit', response.message);
                    return;
                }
                var row = response.data;
                $('#edit-id-gaji').val(row.id_gaji);
                $('#edit-nama-karyawan').val(row.nama_karyawan);
                $('#edit-jabatan').val(row.nama_jabatan + ' - ' + row.departement_jabatan);
                $('#edit-gaji-pokok').data('amount', Number(row.gaji_pokok)).val(rupiah(row.gaji_pokok));
                $('#edit-tunjangan').val(row.tunjangan_gaji);
                $('#edit-insentif').val(row.insentif_gaji || 0);
                $('#edit-lembur').val(row.lembur_gaji || 0);
                $('#edit-potongan').val(row.potongan_gaji);
                $('#edit-pph').val(row.pph_gaji || 0);
                $('#edit-keterangan').val(row.keterangan_gaji || '');
                calculateTotal();
                $('#edit-gaji-modal').modal('show');
            }).fail(requestError);
        });

        $('#edit-tunjangan, #edit-insentif, #edit-lembur, #edit-potongan, #edit-pph').on('input', calculateTotal);
        $('#form-edit-gaji').on('submit', function (event) {
            event.preventDefault();
            var id = $('#edit-id-gaji').val();
            $.ajax({
                url: config.baseUrl + '/' + id + '/edit',
                method: 'POST',
                dataType: 'json',
                data: {
                    tunjangan_gaji: $('#edit-tunjangan').val(),
                    insentif_gaji: $('#edit-insentif').val(),
                    lembur_gaji: $('#edit-lembur').val(),
                    potongan_gaji: $('#edit-potongan').val(),
                    pph_gaji: $('#edit-pph').val(),
                    keterangan_gaji: $('#edit-keterangan').val()
                }
            }).done(function (response) {
                $('#edit-gaji-modal').modal('hide');
                showMessage('success', 'Berhasil', response.message);
                refreshPayroll();
            }).fail(requestError);
        });

        $('#payroll-table').on('click', '.btn-pay-payroll', function () {
            $('#pay-id-gaji').val($(this).data('id'));
            $('#pay-nama-karyawan').text($(this).data('name'));
            $('#pay-tanggal').val(localDate());
            $('#pay-gaji-modal').modal('show');
        });
        $('#form-pay-gaji').on('submit', function (event) {
            event.preventDefault();
            var id = $('#pay-id-gaji').val();
            $.ajax({
                url: config.baseUrl + '/' + id + '/bayar',
                method: 'POST',
                dataType: 'json',
                data: { payment_gaji: $('#pay-tanggal').val() }
            }).done(function (response) {
                $('#pay-gaji-modal').modal('hide');
                showMessage('success', 'Berhasil', response.message);
                refreshPayroll();
            }).fail(requestError);
        });

        $('#payroll-table').on('click', '.btn-delete-payroll', function () {
            var id = $(this).data('id');
            confirmAction({ title: 'Hapus data gaji?', text: 'Data gaji yang belum dibayar akan dihapus.' }, function () {
                $.ajax({ url: config.baseUrl + '/' + id + '/hapus', method: 'POST', dataType: 'json' })
                    .done(function (response) {
                        showMessage('success', 'Berhasil', response.message);
                        refreshPayroll();
                    }).fail(requestError);
            });
        });

        $('#payroll-table').on('click', '.btn-cancel-payment', function () {
            var id = $(this).data('id');
            confirmAction({ title: 'Batalkan pembayaran?', text: 'Status pembayaran akan kembali menjadi belum dibayar.' }, function () {
                $.ajax({ url: config.baseUrl + '/' + id + '/batal-bayar', method: 'POST', dataType: 'json' })
                    .done(function (response) {
                        showMessage('success', 'Berhasil', response.message);
                        refreshPayroll();
                    }).fail(requestError);
            });
        });
    });
}(jQuery));
