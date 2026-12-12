(function($) {
const btnTambah = document.getElementById('btn-add-karyawan');
const btnClose = document.getElementById('btn-hide-karyawan');
const formKaryawan = document.getElementById('form-add-karyawan');

const btnTambahJabatan = document.getElementById('btn-add-jabatan');
const btnCloseJabatan = document.getElementById('btn-hide-jabatan');
const formJabatan = document.getElementById('form-add-jabatan');

const btnTambahDataKaryawan = document.getElementById('btn-add-datakaryawan');
const btnCloseDataKaryawan = document.getElementById('btn-hide-datakaryawan');
const tableKaryawan = document.getElementById('data-karyawan');

const btnTambahDataJabatan = document.getElementById('btn-add-datajabatan');
const btnCloseDataJabatan = document.getElementById('btn-hide-datajabatan');
const tableJabatan = document.getElementById('data-jabatan');

if (!btnTambah || !btnClose || !formKaryawan || !btnTambahJabatan || !btnCloseJabatan || !formJabatan
    || !btnTambahDataKaryawan || !btnCloseDataKaryawan || !tableKaryawan
    || !btnTambahDataJabatan || !btnCloseDataJabatan || !tableJabatan) {
    return;
}

let tblkaryawan;
let tbljabatan;
let editingKaryawanId = null;
let editingJabatanId = null;

function showRequestError(xhr) {
    const message = xhr.responseJSON && xhr.responseJSON.message
        ? xhr.responseJSON.message
        : 'Permintaan gagal diproses. Silakan coba kembali.';
    Swal.fire('Gagal!', message, 'error');
}

function resetKaryawanForm() {
    formKaryawan.reset();
    editingKaryawanId = null;
    document.getElementById('edit-id-karyawan').value = '';
    document.getElementById('title-form-karyawan').textContent = 'Tambah Karyawan';
    $('#btn-save-add-karyawan').text('Submit');
}

function resetJabatanForm() {
    formJabatan.reset();
    editingJabatanId = null;
    document.getElementById('edit-id-jabatan').value = '';
    document.getElementById('title-form-jabatan').textContent = 'Tambah Jabatan';
    $('#btn-save-add-jabatan').text('Submit');
}

function openKaryawanForm() {
    formKaryawan.style.display = 'block';
    btnTambah.style.display = 'none';
    btnClose.style.display = 'inline-block';
}

function closeKaryawanForm() {
    resetKaryawanForm();
    formKaryawan.style.display = 'none';
    btnTambah.style.display = 'inline-block';
    btnClose.style.display = 'none';
}

function openJabatanForm() {
    formJabatan.style.display = 'block';
    btnTambahJabatan.style.display = 'none';
    btnCloseJabatan.style.display = 'inline-block';
}

function closeJabatanForm() {
    resetJabatanForm();
    formJabatan.style.display = 'none';
    btnTambahJabatan.style.display = 'inline-block';
    btnCloseJabatan.style.display = 'none';
}

btnTambahDataKaryawan.addEventListener('click', function() {
    tableKaryawan.style.display = 'block';
    btnTambahDataKaryawan.style.display = 'none';
    btnCloseDataKaryawan.style.display = 'inline-block';
    if (tblkaryawan) {
        tblkaryawan.columns.adjust().draw(false);
    }
});

btnCloseDataKaryawan.addEventListener('click', function() {
    tableKaryawan.style.display = 'none';
    btnTambahDataKaryawan.style.display = 'inline-block';
    btnCloseDataKaryawan.style.display = 'none';
});

btnTambahDataJabatan.addEventListener('click', function() {
    tableJabatan.style.display = 'block';
    btnTambahDataJabatan.style.display = 'none';
    btnCloseDataJabatan.style.display = 'inline-block';
    if (tbljabatan) {
        tbljabatan.columns.adjust().draw(false);
    }
});

btnCloseDataJabatan.addEventListener('click', function() {
    tableJabatan.style.display = 'none';
    btnTambahDataJabatan.style.display = 'inline-block';
    btnCloseDataJabatan.style.display = 'none';
});

btnTambah.addEventListener('click', function() {
    resetKaryawanForm();
    openKaryawanForm();
});

btnClose.addEventListener('click', function() {
    closeKaryawanForm();
});

btnTambahJabatan.addEventListener('click', function() {
    resetJabatanForm();
    openJabatanForm();
});

btnCloseJabatan.addEventListener('click', function() {
    closeJabatanForm();
});


$(document).ready(function() {
    tblkaryawan = $('#tbl-setting-karyawan').DataTable({
        processing: true,
        serverSide: true,
        ajax: '/finance/showdatakaryawan',
        columns: [
            { data: 'nama_karyawan' },
            { data: 'departement_jabatan' },
            { data: 'nama_jabatan' },
            { data: 'nik_karyawan' },
            { data: 'email_karyawan' },
            { data: 'hp_karyawan' },
            { data: 'bank_rekening_karyawan' },
            { data: 'nomor_rekening_karyawan' },
            { data: 'nama_rekening_karyawan' },
            { data: 'ttl_karyawan' },
            { data: 'jenkel_karyawan' },
            { data: 'alamat_karyawan' },
            { data: 'tglmasuk_karyawan' },
            { data: 'status_karyawan' },
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function(data, type, row) {
                    return type === 'display' ? row.aksi + ' ' + row.delete : '';
                }
            }
        ]
    });

    tbljabatan = $('#tbl-setting-jabatan').DataTable({
        processing: true,
        serverSide: true,
        ajax: '/finance/showdatajabatan',
        autoWidth: false,
        columnDefs: [{
            targets: [2],
            render: $.fn.dataTable.render.number(',', '.', 0, 'Rp ')
        }],
        columns: [
            { data: 'departement_jabatan', width: '28%' },
            { data: 'nama_jabatan', width: '30%' },
            { data: 'gaji_jabatan', width: '24%' },
            {
                data: null,
                orderable: false,
                searchable: false,
                width: '18%',
                render: function(data, type, row) {
                    return type === 'display' ? row.delete + ' ' + row.edit : '';
                }
            }
        ]
    });

    $('#btn-save-add-karyawan').on('click', function(event) {
        event.preventDefault();
        if (!formKaryawan.reportValidity()) {
            return;
        }

        const url = editingKaryawanId
            ? '/finance/karyawan/' + editingKaryawanId + '/edit'
            : '/finance/addnewKaryawan';
        $.ajax({
            url: url,
            method: 'POST',
            data: $('#form-add-karyawan').serialize(),
            dataType: 'json'
        }).done(function(response) {
            Swal.fire('Berhasil!', response.message, 'success');
            tblkaryawan.ajax.reload(null, false);
            closeKaryawanForm();
        }).fail(showRequestError);
    });

    $('#btn-save-add-jabatan').on('click', function(event) {
        event.preventDefault();
        if (!formJabatan.reportValidity()) {
            return;
        }

        const url = editingJabatanId
            ? '/finance/jabatan/' + editingJabatanId + '/edit'
            : '/finance/addnewJabatan';
        $.ajax({
            url: url,
            method: 'POST',
            data: $('#form-add-jabatan').serialize(),
            dataType: 'json'
        }).done(function(response) {
            Swal.fire('Berhasil!', response.message, 'success');
            const role = response.data;
            const existingOption = $('#kategori-jabatan-karyawan option[value="' + role.id_jabatan + '"]');
            if (existingOption.length) {
                existingOption.text(role.nama_jabatan);
            } else {
                $('#kategori-jabatan-karyawan').append(new Option(role.nama_jabatan, role.id_jabatan));
            }
            tbljabatan.ajax.reload(null, false);
            tblkaryawan.ajax.reload(null, false);
            closeJabatanForm();
        }).fail(showRequestError);
    });

    $('#tbl-setting-karyawan').on('click', '.edit-karyawan', function() {
        const id = $(this).data('id');
        $.getJSON('/finance/karyawan/' + id).done(function(response) {
            const row = response.data;
            editingKaryawanId = Number(row.id_karyawan);
            $('#edit-id-karyawan').val(editingKaryawanId);
            $('#kategori-jabatan-karyawan').val(row.id_jabatan);
            $('#nik-karyawan').val(row.nik_karyawan);
            $('#nama-karyawan').val(row.nama_karyawan);
            $('#email-karyawan').val(row.email_karyawan || '');
            $('#hp-karyawan').val(row.hp_karyawan || '');
            $('#bank-rekening-karyawan').val(row.bank_rekening_karyawan || '');
            $('#nomor-rekening-karyawan').val(row.nomor_rekening_karyawan || '');
            $('#nama-rekening-karyawan').val(row.nama_rekening_karyawan || '');
            $('#tl-karyawan').val(row.ttl_karyawan || '');
            $('#jenkel-karyawan').val(row.jenkel_karyawan || '');
            $('#alamat-karyawan').val(row.alamat_karyawan || '');
            $('#tanggal-masuk-karyawan').val(row.tglmasuk_karyawan || '');
            $('#status-karyawan').val(row.status_karyawan || '');
            $('#title-form-karyawan').text('Edit Karyawan');
            $('#btn-save-add-karyawan').text('Simpan Perubahan');
            openKaryawanForm();
        }).fail(showRequestError);
    });

    $('#tbl-setting-jabatan').on('click', '.edit-jabatan', function() {
        const id = $(this).data('id');
        $.getJSON('/finance/jabatan/' + id).done(function(response) {
            const row = response.data;
            editingJabatanId = Number(row.id_jabatan);
            $('#edit-id-jabatan').val(editingJabatanId);
            $('#dept-jabatan').val(row.departement_jabatan);
            $('#nama-jabatan').val(row.nama_jabatan);
            $('#gaji-jabatan').val(row.gaji_jabatan);
            $('#title-form-jabatan').text('Edit Jabatan');
            $('#btn-save-add-jabatan').text('Simpan Perubahan');
            openJabatanForm();
        }).fail(showRequestError);
    });

    $('#tbl-setting-karyawan').on('click', '.delete-karyawan', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Hapus data karyawan?',
            text: 'Data yang dihapus tidak dapat dikembalikan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.isConfirmed) {
                return;
            }
            $.ajax({
                url: '/finance/delete_karyawan',
                method: 'POST',
                data: { id: id },
                dataType: 'json'
            }).done(function(response) {
                Swal.fire('Berhasil!', response.message, 'success');
                tblkaryawan.ajax.reload(null, false);
            }).fail(showRequestError);
        });
    });
    $('#tbl-setting-jabatan').on('click', '.delete-jabatan', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Hapus data jabatan?',
            text: 'Jabatan yang masih digunakan karyawan tidak dapat dihapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal'
        }).then(function(result) {
            if (!result.isConfirmed) {
                return;
            }
            $.ajax({
                url: '/finance/delete_jabatan',
                method: 'POST',
                data: { id: id },
                dataType: 'json'
            }).done(function(response) {
                Swal.fire('Berhasil!', response.message, 'success');
                $('#kategori-jabatan-karyawan option[value="' + id + '"]').remove();
                tbljabatan.ajax.reload(null, false);
            }).fail(showRequestError);
        });
    });
});
}(jQuery));
