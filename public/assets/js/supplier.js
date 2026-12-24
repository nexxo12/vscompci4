$(document).ready(function() {
    $('#tbl-supplier').DataTable({
        processing: true,
        serverSide: true,
        autoWidth: false,
        order: [[0, 'desc']],
        ajax: {
            url: '/master/viewdata_supplier',
            type: 'POST'
        },
        columns: [
            { data: 'ID_SUPP' },
            { data: 'NAMA' },
            {
                data: 'ALAMAT',
                render: function(data) {
                    return data ? data : '<span class="text-muted">-</span>';
                }
            },
            {
                data: 'NO_HP',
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

    $('#form_tambah_supplier').on('submit', function(e) {
        e.preventDefault();

        $.ajax({
            type: 'POST',
            url: '/master/simpan_supplier',
            data: $(this).serialize(),
            dataType: 'JSON',
            success: function(result) {
                if (result.status === 'success') {
                    Swal.fire('Berhasil!', result.message, 'success');
                    $('#form_tambah_supplier')[0].reset();
                    $('#id_supp').val(result.next_id);
                    $('#tbl-supplier').DataTable().ajax.reload();
                } else {
                    Swal.fire('Gagal!', result.message, 'error');
                }
            },
            error: function(xhr) {
                Swal.fire('Gagal!', xhr.responseText, 'error');
            }
        });
    });

    $('#tbl-supplier').on('click', '.btn-edit-supplier', function() {
        $.ajax({
            type: 'POST',
            url: '/master/edit_supplier',
            data: { id: $(this).data('id') },
            dataType: 'JSON',
            success: function(result) {
                $('#edit_id_supp').val(result.ID_SUPP);
                $('#edit_nama').val(result.NAMA);
                $('#edit_alamat').val(result.ALAMAT);
                $('#edit_no_hp').val(result.NO_HP);
                $('#edit_jenis_supplier').val(result.JENIS_SUPPLIER || 'DAGANG');
                $('#ModalEditSupplier').modal('show');
            },
            error: function(xhr) {
                Swal.fire('Gagal!', xhr.responseText, 'error');
            }
        });
    });

    $('#form_edit_supplier').on('submit', function(e) {
        e.preventDefault();

        $.ajax({
            type: 'POST',
            url: '/master/update_supplier',
            data: $(this).serialize(),
            dataType: 'JSON',
            success: function(result) {
                if (result.status === 'success') {
                    $('#ModalEditSupplier').modal('hide');
                    Swal.fire('Berhasil!', result.message, 'success');
                    $('#tbl-supplier').DataTable().ajax.reload();
                } else {
                    Swal.fire('Gagal!', result.message, 'error');
                }
            },
            error: function(xhr) {
                Swal.fire('Gagal!', xhr.responseText, 'error');
            }
        });
    });

    $('#tbl-supplier').on('click', '.btn-hapus-supplier', function() {
        var id = $(this).data('id');
        var nama = $(this).data('nama');

        Swal.fire({
            title: 'Hapus supplier?',
            text: nama,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
        }).then(function(response) {
            if (response.isConfirmed) {
                $.ajax({
                    type: 'POST',
                    url: '/master/hapus_supplier',
                    data: { id: id },
                    dataType: 'JSON',
                    success: function(result) {
                        if (result.status === 'success') {
                            $('#id_supp').val(result.next_id);
                            Swal.fire('Berhasil!', result.message, 'success');
                            $('#tbl-supplier').DataTable().ajax.reload();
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