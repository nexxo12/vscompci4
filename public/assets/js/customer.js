$(document).ready(function() {
    $('#tbl-customer').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        order: [[0, 'desc']],
        ajax: {
            url: '/master/viewdata_customer',
            type: 'POST'
        },
        columns: [
            { data: 'ID_PELANGGAN' },
            { data: 'NAMA' },
            {
                data: 'ALAMAT_CUST',
                render: function(data) {
                    return data ? data : '<span class="text-muted">-</span>';
                }
            },
            {
                data: 'HP',
                render: function(data) {
                    return data ? data : '<span class="text-muted">-</span>';
                }
            },
            {
                data: 'action',
                orderable: false,
                searchable: false,
                className: 'text-center text-nowrap'
            }
        ]
    });

    $('#form_tambah_customer').on('submit', function(e) {
        e.preventDefault();

        $.ajax({
            type: 'POST',
            url: '/master/simpan_customer',
            data: $(this).serialize(),
            dataType: 'JSON',
            success: function(result) {
                if (result.status === 'success') {
                    Swal.fire('Berhasil!', result.message, 'success');
                    $('#form_tambah_customer')[0].reset();
                    $('#id_pelanggan').val(result.next_id);
                    $('#tbl-customer').DataTable().ajax.reload();
                } else {
                    Swal.fire('Gagal!', result.message, 'error');
                }
            },
            error: function(xhr) {
                Swal.fire('Gagal!', xhr.responseText, 'error');
            }
        });
    });

    $('#tbl-customer').on('click', '.btn-edit-customer', function() {
        $.ajax({
            type: 'POST',
            url: '/master/edit_customer',
            data: { id: $(this).data('id') },
            dataType: 'JSON',
            success: function(result) {
                $('#edit_id_pelanggan').val(result.ID_PELANGGAN);
                $('#edit_nama').val(result.NAMA);
                $('#edit_alamat_cust').val(result.ALAMAT_CUST);
                $('#edit_hp').val(result.HP);
                $('#ModalEditCustomer').modal('show');
            },
            error: function(xhr) {
                Swal.fire('Gagal!', xhr.responseText, 'error');
            }
        });
    });

    $('#form_edit_customer').on('submit', function(e) {
        e.preventDefault();

        $.ajax({
            type: 'POST',
            url: '/master/update_customer',
            data: $(this).serialize(),
            dataType: 'JSON',
            success: function(result) {
                if (result.status === 'success') {
                    $('#ModalEditCustomer').modal('hide');
                    Swal.fire('Berhasil!', result.message, 'success');
                    $('#tbl-customer').DataTable().ajax.reload();
                } else {
                    Swal.fire('Gagal!', result.message, 'error');
                }
            },
            error: function(xhr) {
                Swal.fire('Gagal!', xhr.responseText, 'error');
            }
        });
    });

    $('#tbl-customer').on('click', '.btn-hapus-customer', function() {
        var id = $(this).data('id');
        var nama = $(this).data('nama');

        Swal.fire({
            title: 'Hapus customer?',
            text: nama,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
        }).then(function(response) {
            if (response.isConfirmed) {
                $.ajax({
                    type: 'POST',
                    url: '/master/hapus_customer',
                    data: { id: id },
                    dataType: 'JSON',
                    success: function(result) {
                        if (result.status === 'success') {
                            $('#id_pelanggan').val(result.next_id);
                            Swal.fire('Berhasil!', result.message, 'success');
                            $('#tbl-customer').DataTable().ajax.reload();
                        } else {
                            Swal.fire('Gagal!', result.message, 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Gagal!', xhr.responseText, 'error');
                    }
                });
            }
        });
    });
});
