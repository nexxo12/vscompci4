<?php

namespace App\Controllers;

use Hermawan\DataTables\DataTable;

class MasterGudang extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $summary = [];

        foreach ([1, 2] as $warehouseId) {
            $summary[$warehouseId] = $db->table('stok_gudang sg')
                ->select('COUNT(CASE WHEN sg.STOK > 0 THEN 1 END) AS TOTAL_SKU', false)
                ->select('COALESCE(SUM(sg.STOK), 0) AS TOTAL_UNIT', false)
                ->select('COALESCE(SUM(sg.STOK * mb.HARGA_BELI_MASTER), 0) AS TOTAL_VALUASI', false)
                ->join('master_barang mb', 'mb.ID_BARANG = sg.ID_BARANG')
                ->where('sg.ID_GUDANG', $warehouseId)
                ->get()
                ->getRowArray();
        }

        return view('/master/masterGudang', [
            'tittle' => 'Master Gudang - VSKomputer',
            'summary' => $summary,
            'warehouses' => $db->table('master_gudang')->where('STATUS_AKTIF', 1)->orderBy('ID_GUDANG')->get()->getResultArray(),
        ]);
    }

    public function stokData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses AJAX diperlukan.']);
        }

        $db = \Config\Database::connect();
        $builder = $db->table('stok_gudang sg')
            ->select('sg.ID_BARANG, mb.NAMA_BARANG, k.KATEGORI, mg.NAMA_GUDANG, sg.STOK, mb.SATUAN, mb.HARGA_BELI_MASTER')
            ->join('master_barang mb', 'mb.ID_BARANG = sg.ID_BARANG')
            ->join('kategori k', 'k.ID_KATEGORI = mb.ID_KATEGORI', 'left')
            ->join('master_gudang mg', 'mg.ID_GUDANG = sg.ID_GUDANG')
            ->orderBy('mb.NAMA_BARANG', 'ASC');

        $warehouseId = $this->request->getPost('gudang');
        if (is_scalar($warehouseId) && in_array((string) $warehouseId, ['1', '2'], true)) {
            $builder->where('sg.ID_GUDANG', (int) $warehouseId);
        }

        return DataTable::of($builder)
            ->add('HARGA_MODAL', static function ($row) {
                return (float) ($row->HARGA_BELI_MASTER ?? 0);
            })
            ->add('TOTAL_VALUASI', static function ($row) {
                return (float) ((int) $row->STOK * (float) ($row->HARGA_BELI_MASTER ?? 0));
            })
            ->toJson(true);
    }

    public function mutasiData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses AJAX diperlukan.']);
        }

        $builder = \Config\Database::connect()->table('mutasi_gudang mg')
            ->select(
                'mg.NO_MUTASI, mg.TANGGAL_MUTASI, mb.ID_BARANG, mb.NAMA_BARANG, mg.DARI_GUDANG, ' .
                'mg.KE_GUDANG, gd.NAMA_GUDANG AS ASAL_GUDANG, gt.NAMA_GUDANG AS TUJUAN_GUDANG, ' .
                'mg.QTY, mg.REF_TRANSAKSI, mg.KETERANGAN'
            )
            ->join('master_barang mb', 'mb.ID_BARANG = mg.ID_BARANG')
            ->join('master_gudang gd', 'gd.ID_GUDANG = mg.DARI_GUDANG', 'left')
            ->join('master_gudang gt', 'gt.ID_GUDANG = mg.KE_GUDANG', 'left')
            ->orderBy('mg.ID_MUTASI', 'DESC');

        return DataTable::of($builder)
            ->add('ASAL', static function ($row) {
                return (int) $row->DARI_GUDANG === 0 ? 'Customer' : $row->ASAL_GUDANG;
            })
            ->add('TUJUAN', static function ($row) {
                return (int) $row->KE_GUDANG === 0 ? 'Supplier / Klaim' : $row->TUJUAN_GUDANG;
            })
            ->toJson(true);
    }

    public function cetakTandaTerima(string $noMutasi)
    {
        $mutasi = \Config\Database::connect()->table('mutasi_gudang mg')
            ->select(
                'mg.NO_MUTASI, mg.TANGGAL_MUTASI, mg.DARI_GUDANG, mg.KE_GUDANG, mg.QTY, ' .
                'mg.REF_TRANSAKSI, mg.KETERANGAN, mb.ID_BARANG, mb.NAMA_BARANG, mb.SATUAN, ' .
                'gd.NAMA_GUDANG AS GUDANG_ASAL, gt.NAMA_GUDANG AS GUDANG_TUJUAN, l.NAMA_LOGIN'
            )
            ->join('master_barang mb', 'mb.ID_BARANG = mg.ID_BARANG')
            ->join('master_gudang gd', 'gd.ID_GUDANG = mg.DARI_GUDANG', 'left')
            ->join('master_gudang gt', 'gt.ID_GUDANG = mg.KE_GUDANG', 'left')
            ->join('login l', 'l.ID_LOGIN = mg.ID_LOGIN', 'left')
            ->where('mg.NO_MUTASI', $noMutasi)
            ->get()
            ->getRowArray();

        if (!$mutasi) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Tanda terima mutasi tidak ditemukan.');
        }

        $mutasi['ASAL'] = (int) $mutasi['DARI_GUDANG'] === 0
            ? 'Customer'
            : ($mutasi['GUDANG_ASAL'] ?? '-');
        $mutasi['TUJUAN'] = (int) $mutasi['KE_GUDANG'] === 0
            ? 'Supplier / Klaim'
            : ($mutasi['GUDANG_TUJUAN'] ?? '-');

        return view('/master/printTandaTerimaMutasi', [
            'tittle' => 'Tanda Terima Mutasi ' . $mutasi['NO_MUTASI'],
            'mutasi' => $mutasi,
        ]);
    }

    public function sinkronisasiStok()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Akses AJAX diperlukan.',
            ]);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $countRow = $db->query('SELECT COUNT(*) AS TOTAL_BARANG FROM master_barang')->getRowArray();
            $totalBarang = (int) ($countRow['TOTAL_BARANG'] ?? 0);

            $syncReference = 'SYNC-' . date('YmdHis');
            $loginId = session('ID_LOGIN');
            $ledgerSync = $db->query(
                "INSERT INTO kartu_stok
                    (TANGGAL, ID_BARANG, ID_GUDANG, JENIS_MUTASI, REF_NO, STOK_AWAL, QTY_MASUK,
                     QTY_KELUAR, STOK_AKHIR, HARGA_MODAL, KETERANGAN, ID_LOGIN)
                 SELECT NOW(), mb.ID_BARANG, 1, 'KOREKSI', ?, COALESCE(sg.STOK, 0),
                        GREATEST(COALESCE(mb.STOK, 0) - COALESCE(sg.STOK, 0), 0),
                        GREATEST(COALESCE(sg.STOK, 0) - COALESCE(mb.STOK, 0), 0),
                        COALESCE(mb.STOK, 0), COALESCE(mb.HARGA_BELI_MASTER, 0),
                        'Sinkronisasi stok master barang', ?
                 FROM master_barang mb
                 LEFT JOIN stok_gudang sg ON sg.ID_BARANG = mb.ID_BARANG AND sg.ID_GUDANG = 1
                 WHERE COALESCE(sg.STOK, 0) <> COALESCE(mb.STOK, 0)",
                [$syncReference, is_scalar($loginId) ? (int) $loginId : null]
            );
            if ($ledgerSync === false || $db->transStatus() === false) {
                throw new \RuntimeException('Gagal mencatat koreksi sinkronisasi ke kartu stok.');
            }

            $stockSync = $db->query(
                'INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK)
                 SELECT ID_BARANG, 1, COALESCE(STOK, 0) FROM master_barang WHERE 1 = 1
                 ON DUPLICATE KEY UPDATE STOK = VALUES(STOK)'
            );
            if ($stockSync === false || $db->transStatus() === false) {
                throw new \RuntimeException('Sinkronisasi stok gudang utama gagal.');
            }

            $valuationSync = $db->query(
                'UPDATE master_barang
                 SET G_TOTAL = COALESCE(HARGA_BELI_MASTER, 0) * COALESCE(STOK, 0)'
            );
            if ($valuationSync === false || $db->transStatus() === false) {
                throw new \RuntimeException('Perhitungan ulang valuasi stok master gagal.');
            }

            if (!$db->transComplete() || $db->transStatus() === false) {
                throw new \RuntimeException('Transaksi sinkronisasi stok gagal diselesaikan.');
            }

            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Sinkronisasi Gudang Utama berhasil.',
                'total_barang' => (int) $totalBarang,
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Sinkronisasi stok gudang gagal: {message}', [
                'message' => $e->getMessage(),
            ]);

            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Sinkronisasi stok gagal. Periksa log aplikasi untuk detail.',
            ]);
        }
    }

    public function cariBarang()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['results' => []]);
        }

        $termValue = $this->request->getPost('q');
        $term = is_scalar($termValue) ? trim((string) $termValue) : '';
        $builder = \Config\Database::connect()->table('master_barang')
            ->select('ID_BARANG, NAMA_BARANG')
            ->orderBy('NAMA_BARANG', 'ASC')
            ->limit(20);

        if ($term !== '') {
            $builder->groupStart()
                ->like('ID_BARANG', $term)
                ->orLike('NAMA_BARANG', $term)
                ->groupEnd();
        }

        $results = [];
        foreach ($builder->get()->getResultArray() as $row) {
            $results[] = [
                'id' => (string) $row['ID_BARANG'],
                'text' => $row['ID_BARANG'] . ' - ' . $row['NAMA_BARANG'],
            ];
        }

        return $this->response->setJSON(['results' => $results]);
    }

    public function simpanMutasi()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses AJAX diperlukan.']);
        }

        $processes = [
            'utama_ke_retur' => ['from' => 1, 'to' => 2, 'sync_main' => true],
            'retur_ke_utama' => ['from' => 2, 'to' => 1, 'sync_main' => true],
            'customer_ke_retur' => ['from' => 0, 'to' => 2, 'sync_main' => false],
            'klaim_supplier' => ['from' => 2, 'to' => 0, 'sync_main' => false],
        ];
        $process = $this->request->getPost('jenis_proses');
        $itemId = $this->request->getPost('id_barang');
        $quantityValue = $this->request->getPost('qty');
        $quantity = is_scalar($quantityValue)
            ? filter_var($quantityValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        $dateValuePost = $this->request->getPost('tanggal_mutasi');
        $refValue = $this->request->getPost('ref_transaksi');
        $descriptionValue = $this->request->getPost('keterangan');
        $date = is_string($dateValuePost) ? trim($dateValuePost) : '';
        $dateValue = \DateTime::createFromFormat('!Y-m-d', $date);
        $ref = is_string($refValue) ? trim($refValue) : '';
        $description = is_string($descriptionValue) ? trim($descriptionValue) : '';

        if (
            !is_string($process) || !isset($processes[$process])
            || !is_string($itemId) || trim($itemId) === ''
            || !is_string($dateValuePost)
            || (!is_string($refValue) && $refValue !== null)
            || (!is_string($descriptionValue) && $descriptionValue !== null)
            || $quantity === false
            || !$dateValue || $dateValue->format('Y-m-d') !== $date
            || strlen($ref) > 100 || strlen($description) > 255
        ) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Jenis proses, barang, tanggal, jumlah, atau keterangan tidak valid.',
            ]);
        }

        $itemId = trim($itemId);
        $quantity = (int) $quantity;
        $processConfig = $processes[$process];
        $db = \Config\Database::connect();
        $lockName = 'mutasi_gudang_' . str_replace('-', '', $date);
        $lockAcquired = false;
        $db->transStart();

        try {
            $lock = $db->query('SELECT GET_LOCK(?, 10) AS locked', [$lockName])->getRowArray();
            if ((int) ($lock['locked'] ?? 0) !== 1) {
                throw new \RuntimeException('Tidak dapat mengunci nomor mutasi. Silakan coba kembali.');
            }
            $lockAcquired = true;

            $barang = $db->query(
                'SELECT ID_BARANG, STOK, HARGA_BELI_MASTER FROM master_barang WHERE ID_BARANG = ? FOR UPDATE',
                [$itemId]
            )->getRowArray();
            if (!$barang) {
                throw new \InvalidArgumentException('Barang tidak ditemukan pada master barang.');
            }

            $stock = [];
            foreach (array_unique(array_filter([$processConfig['from'], $processConfig['to']])) as $warehouseId) {
                $db->query(
                    'INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK) VALUES (?, ?, 0) ' .
                    'ON DUPLICATE KEY UPDATE STOK = STOK',
                    [$itemId, (int) $warehouseId]
                );
                $stockRow = $db->query(
                    'SELECT STOK FROM stok_gudang WHERE ID_BARANG = ? AND ID_GUDANG = ? FOR UPDATE',
                    [$itemId, (int) $warehouseId]
                )->getRowArray();
                $stock[(int) $warehouseId] = (int) ($stockRow['STOK'] ?? 0);
            }

            $fromWarehouse = (int) $processConfig['from'];
            $toWarehouse = (int) $processConfig['to'];
            if ($fromWarehouse > 0 && $stock[$fromWarehouse] < (int) $quantity) {
                throw new \DomainException(
                    'Stok gudang asal tidak mencukupi. Stok tersedia: ' . $stock[$fromWarehouse] . '.'
                );
            }

            $stockBefore = $stock;
            if ($fromWarehouse > 0) {
                $stock[$fromWarehouse] = (int) $stock[$fromWarehouse] - (int) $quantity;
                if (!$db->table('stok_gudang')
                    ->where('ID_BARANG', $itemId)
                    ->where('ID_GUDANG', $fromWarehouse)
                    ->update(['STOK' => (int) $stock[$fromWarehouse]])) {
                    throw new \RuntimeException('Gagal mengurangi stok gudang asal.');
                }
            }

            if ($toWarehouse > 0) {
                $destinationStock = (int) ($stock[$toWarehouse] ?? 0);
                $stock[$toWarehouse] = (int) $destinationStock + (int) $quantity;
                if (!$db->table('stok_gudang')
                    ->where('ID_BARANG', $itemId)
                    ->where('ID_GUDANG', $toWarehouse)
                    ->update(['STOK' => (int) $stock[$toWarehouse]])) {
                    throw new \RuntimeException('Gagal menambahkan stok gudang tujuan.');
                }
            }

            if ($processConfig['sync_main']) {
                $mainStock = (int) ($stock[1] ?? 0);
                $mainValue = (float) ($barang['HARGA_BELI_MASTER'] ?? 0);
                if (!$db->table('master_barang')->where('ID_BARANG', $itemId)->update([
                    'STOK' => (int) $mainStock,
                    'G_TOTAL' => (float) ($mainValue * (int) $mainStock),
                ])) {
                    throw new \RuntimeException('Gagal menyinkronkan stok gudang utama ke master barang.');
                }
            }

            $sequence = $db->query(
                "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(NO_MUTASI, '-', -1) AS UNSIGNED)), 0) AS sequence_no
                 FROM mutasi_gudang WHERE TANGGAL_MUTASI = ?",
                [$date]
            )->getRowArray();
            $nextSequence = (int) ($sequence['sequence_no'] ?? 0) + (int) 1;
            $mutationNumber = 'MT-' . str_replace('-', '', $date) . '-' . str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
            $loginId = session('ID_LOGIN');

            if (!$db->table('mutasi_gudang')->insert([
                'NO_MUTASI' => $mutationNumber,
                'TANGGAL_MUTASI' => $date,
                'ID_BARANG' => $itemId,
                'DARI_GUDANG' => (int) $processConfig['from'],
                'KE_GUDANG' => (int) $processConfig['to'],
                'QTY' => (int) $quantity,
                'REF_TRANSAKSI' => $ref !== '' ? $ref : null,
                'KETERANGAN' => $description !== '' ? $description : null,
                'ID_LOGIN' => is_scalar($loginId) ? (int) $loginId : null,
            ])) {
                throw new \RuntimeException('Gagal menyimpan catatan audit mutasi.');
            }

            $ledgerEntries = [];
            if ($fromWarehouse > 0) {
                $ledgerEntries[] = [
                    'warehouse' => $fromWarehouse,
                    'movement' => $toWarehouse === 0 ? 'KLAIM_SUPP' : 'MUTASI_KELUAR',
                    'incoming' => 0,
                    'outgoing' => (int) $quantity,
                ];
            }
            if ($toWarehouse > 0) {
                $ledgerEntries[] = [
                    'warehouse' => $toWarehouse,
                    'movement' => $fromWarehouse === 0 ? 'RETUR_CUST' : 'MUTASI_MASUK',
                    'incoming' => (int) $quantity,
                    'outgoing' => 0,
                ];
            }

            foreach ($ledgerEntries as $entry) {
                $warehouse = (int) $entry['warehouse'];
                if (!$db->table('kartu_stok')->insert([
                    'ID_BARANG' => $itemId,
                    'ID_GUDANG' => $warehouse,
                    'JENIS_MUTASI' => $entry['movement'],
                    'REF_NO' => $mutationNumber,
                    'STOK_AWAL' => (int) ($stockBefore[$warehouse] ?? 0),
                    'QTY_MASUK' => (int) $entry['incoming'],
                    'QTY_KELUAR' => (int) $entry['outgoing'],
                    'STOK_AKHIR' => (int) ($stock[$warehouse] ?? 0),
                    'HARGA_MODAL' => (float) ($barang['HARGA_BELI_MASTER'] ?? 0),
                    'KETERANGAN' => $description !== '' ? $description : 'Mutasi gudang',
                    'ID_LOGIN' => is_scalar($loginId) ? (int) $loginId : null,
                ])) {
                    throw new \RuntimeException('Gagal mencatat mutasi gudang ke kartu stok.');
                }
            }

            $completed = $db->transComplete();
            if (!$completed || $db->transStatus() === false) {
                throw new \RuntimeException('Transaksi mutasi gagal disimpan.');
            }

            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Mutasi berhasil disimpan.',
                'no_mutasi' => $mutationNumber,
            ]);
        } catch (\DomainException $e) {
            $db->transRollback();
            return $this->response->setStatusCode(409)->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        } catch (\InvalidArgumentException $e) {
            $db->transRollback();
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Mutasi gudang gagal: {message}', ['message' => $e->getMessage()]);

            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Mutasi gagal disimpan. Periksa log aplikasi untuk detail.',
            ]);
        } finally {
            if ($lockAcquired) {
                $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
            }
        }
    }
}
