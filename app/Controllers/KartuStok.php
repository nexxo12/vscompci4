<?php

namespace App\Controllers;

class KartuStok extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;
        $builder = $db->table('kartu_stok ks')
            ->select(
                'ks.ID_KARTU, ks.TANGGAL, ks.ID_BARANG, mb.NAMA_BARANG, ks.ID_GUDANG, mg.NAMA_GUDANG, ' .
                'ks.JENIS_MUTASI, ks.REF_NO, ks.STOK_AWAL, ks.QTY_MASUK, ks.QTY_KELUAR, ' .
                'ks.STOK_AKHIR, ks.HARGA_MODAL, ks.KETERANGAN, l.NAMA_LOGIN'
            )
            ->join('master_barang mb', 'mb.ID_BARANG = ks.ID_BARANG', 'left')
            ->join('master_gudang mg', 'mg.ID_GUDANG = ks.ID_GUDANG', 'left')
            ->join('login l', 'l.ID_LOGIN = ks.ID_LOGIN', 'left');

        $warehouseId = $request->getGet('gudang');
        if (is_scalar($warehouseId) && ctype_digit((string) $warehouseId) && (int) $warehouseId > 0) {
            $builder->where('ks.ID_GUDANG', (int) $warehouseId);
        }

        $movement = $request->getGet('jenis');
        $movementTypes = [
            'SALDO_AWAL', 'PEMBELIAN', 'PENJUALAN', 'HAPUS_CART', 'MUTASI_MASUK',
            'MUTASI_KELUAR', 'RETUR_CUST', 'KLAIM_SUPP', 'OPNAME_PLUS', 'OPNAME_MINUS', 'KOREKSI',
        ];
        if (is_string($movement) && in_array($movement, $movementTypes, true)) {
            $builder->where('ks.JENIS_MUTASI', $movement);
        }

        $itemValue = $request->getGet('barang');
        $item = is_string($itemValue) ? trim($itemValue) : '';
        if ($item !== '') {
            $builder->groupStart()
                ->like('ks.ID_BARANG', $item)
                ->orLike('mb.NAMA_BARANG', $item)
                ->groupEnd();
        }

        $startDate = $this->request->getGet('mulai');
        $endDate = $this->request->getGet('sampai');
        $filterError = null;
        if (is_string($startDate) && $startDate !== '') {
            if (!$this->isValidDate($startDate)) {
                $filterError = 'Tanggal mulai tidak valid.';
            } else {
                $builder->where('ks.TANGGAL >=', $startDate . ' 00:00:00');
            }
        }
        if (is_string($endDate) && $endDate !== '') {
            if (!$this->isValidDate($endDate)) {
                $filterError = 'Tanggal sampai tidak valid.';
            } else {
                $builder->where('ks.TANGGAL <=', $endDate . ' 23:59:59');
            }
        }

        $ledger = $builder->orderBy('ks.ID_KARTU', 'DESC')->limit(500)->get()->getResultArray();
        $warehouses = $db->table('master_gudang')->where('STATUS_AKTIF', 1)->orderBy('ID_GUDANG')->get()->getResultArray();

        return view('stock/kartu_stok', [
            'tittle' => 'Kartu Stok - VSKomputer',
            'ledger' => $ledger,
            'warehouses' => $warehouses,
            'movementTypes' => $movementTypes,
            'filters' => [
                'gudang' => is_scalar($warehouseId) ? (string) $warehouseId : '',
                'jenis' => is_string($movement) ? $movement : '',
                'barang' => $item,
                'mulai' => is_string($startDate) ? $startDate : '',
                'sampai' => is_string($endDate) ? $endDate : '',
            ],
            'filterError' => $filterError,
        ]);
    }

    public function opname()
    {
        $opnames = \Config\Database::connect()->table('stock_opname so')
            ->select('so.*, mg.NAMA_GUDANG, l.NAMA_LOGIN AS NAMA_PEMBUAT')
            ->join('master_gudang mg', 'mg.ID_GUDANG = so.ID_GUDANG', 'left')
            ->join('login l', 'l.ID_LOGIN = so.CREATED_BY', 'left')
            ->orderBy('so.ID_OPNAME', 'DESC')
            ->limit(200)
            ->get()
            ->getResultArray();

        return view('stock/opname_list', [
            'tittle' => 'Stock Opname - VSKomputer',
            'opnames' => $opnames,
        ]);
    }

    public function createOpname()
    {
        $db = \Config\Database::connect();
        $warehouses = $db->table('master_gudang')
            ->where('STATUS_AKTIF', 1)
            ->orderBy('ID_GUDANG')
            ->get()
            ->getResultArray();
        $warehouseValue = $this->request->getGet('gudang');
        $warehouseId = is_scalar($warehouseValue) && ctype_digit((string) $warehouseValue)
            ? (int) $warehouseValue
            : (int) ($warehouses[0]['ID_GUDANG'] ?? 1);
        $validWarehouse = false;
        foreach ($warehouses as $warehouse) {
            if ((int) $warehouse['ID_GUDANG'] === $warehouseId) {
                $validWarehouse = true;
                break;
            }
        }
        if (!$validWarehouse) {
            $warehouseId = (int) ($warehouses[0]['ID_GUDANG'] ?? 1);
        }

        $items = $db->table('master_barang mb')
            ->select('mb.ID_BARANG, mb.NAMA_BARANG, mb.SATUAN, mb.HARGA_BELI_MASTER, COALESCE(sg.STOK, 0) AS STOK_SISTEM', false)
            ->join('stok_gudang sg', 'sg.ID_BARANG = mb.ID_BARANG AND sg.ID_GUDANG = ' . $db->escape($warehouseId), 'left', false)
            ->orderBy('mb.NAMA_BARANG', 'ASC')
            ->get()
            ->getResultArray();

        return view('stock/opname_form', [
            'tittle' => 'Buat Stock Opname - VSKomputer',
            'warehouses' => $warehouses,
            'warehouseId' => $warehouseId,
            'items' => $items,
            'tanggal' => date('Y-m-d'),
        ]);
    }

    public function syncOpnameItems()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Permintaan AJAX diperlukan.',
            ]);
        }

        $warehouseValue = $this->request->getGet('gudang');
        $warehouseId = is_scalar($warehouseValue)
            ? filter_var($warehouseValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        if ($warehouseId === false) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Gudang yang dipilih tidak valid.',
            ]);
        }

        $db = \Config\Database::connect();
        $warehouse = $db->table('master_gudang')
            ->where('ID_GUDANG', (int) $warehouseId)
            ->where('STATUS_AKTIF', 1)
            ->get()
            ->getRowArray();
        if (!$warehouse) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Gudang tidak ditemukan atau tidak aktif.',
            ]);
        }

        $items = $db->table('master_barang mb')
            ->select('mb.ID_BARANG, mb.NAMA_BARANG, mb.SATUAN, COALESCE(sg.STOK, 0) AS STOK_SISTEM', false)
            ->join(
                'stok_gudang sg',
                'sg.ID_BARANG = mb.ID_BARANG AND sg.ID_GUDANG = ' . $db->escape((int) $warehouseId),
                'left',
                false
            )
            ->orderBy('mb.NAMA_BARANG', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($items as &$item) {
            $item['ID_BARANG'] = (string) $item['ID_BARANG'];
        }
        unset($item);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Daftar barang berhasil disinkronkan.',
            'items' => $items,
        ]);
    }

    public function saveOpname()
    {
        $dateValue = $this->request->getPost('tanggal_opname');
        $warehouseValue = $this->request->getPost('id_gudang');
        $noteValue = $this->request->getPost('catatan');
        $itemsJson = $this->request->getPost('items_json');
        $warehouseId = is_scalar($warehouseValue) && ctype_digit((string) $warehouseValue)
            ? (int) $warehouseValue
            : 0;
        $date = is_string($dateValue) ? trim($dateValue) : '';
        $note = is_string($noteValue) ? trim($noteValue) : '';
        try {
            $items = is_string($itemsJson) && $itemsJson !== ''
                ? json_decode($itemsJson, true, 512, JSON_THROW_ON_ERROR)
                : null;
        } catch (\JsonException $e) {
            $items = null;
        }

        if (
            !$this->isValidDate($date) || $warehouseId < 1
            || strlen($note) > 255 || !is_array($items)
        ) {
            return redirect()->back()->withInput()->with('error', 'Tanggal, gudang, catatan, atau daftar stok fisik tidak valid.');
        }

        $db = \Config\Database::connect();
        if (!$db->transBegin()) {
            return redirect()->back()->withInput()->with('error', 'Transaksi stock opname tidak dapat dimulai.');
        }

        $lockName = 'stock_opname_' . $warehouseId . '_' . str_replace('-', '', $date);
        $lockAcquired = false;
        try {
            $warehouse = $db->table('master_gudang')
                ->where('ID_GUDANG', $warehouseId)
                ->where('STATUS_AKTIF', 1)
                ->get()
                ->getRowArray();
            if (!$warehouse) {
                throw new \InvalidArgumentException('Gudang tidak ditemukan atau tidak aktif.');
            }

            $lock = $db->query('SELECT GET_LOCK(?, 10) AS locked', [$lockName])->getRowArray();
            if ((int) ($lock['locked'] ?? 0) !== 1) {
                throw new \RuntimeException('Tidak dapat mengunci nomor opname. Silakan coba kembali.');
            }
            $lockAcquired = true;

            $products = $db->query(
                'SELECT ID_BARANG FROM master_barang ORDER BY ID_BARANG FOR UPDATE'
            )->getResultArray();
            $expectedIds = array_map(static function ($row) {
                return (string) $row['ID_BARANG'];
            }, $products);
            sort($expectedIds, SORT_STRING);
            if (count($expectedIds) === 0) {
                throw new \InvalidArgumentException('Belum ada barang yang dapat dihitung pada stock opname.');
            }

            $physicalCounts = [];
            $validatedReasons = [];
            foreach ($items as $item) {
                if (!is_array($item) || !isset($item['id_barang']) || !is_string($item['id_barang'])) {
                    throw new \InvalidArgumentException('Format daftar barang opname tidak valid.');
                }

                $itemId = $item['id_barang'];
                if ($itemId === '' || array_key_exists($itemId, $physicalCounts)) {
                    throw new \InvalidArgumentException('Daftar barang opname memiliki kode kosong atau duplikat.');
                }
                $physicalValue = $item['stok_fisik'] ?? null;
                $physical = is_scalar($physicalValue)
                    ? filter_var($physicalValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])
                    : false;
                if ($physical === false) {
                    throw new \InvalidArgumentException('Semua jumlah fisik harus berupa bilangan bulat nol atau lebih.');
                }
                $physicalCounts[$itemId] = (int) $physical;
                $reasonValue = $item['alasan'] ?? '';
                if (!is_string($reasonValue) || strlen(trim($reasonValue)) > 255) {
                    throw new \InvalidArgumentException('Alasan selisih maksimal 255 karakter.');
                }
                $validatedReasons[$itemId] = trim($reasonValue);
            }
            $submittedIds = array_keys($physicalCounts);
            sort($submittedIds, SORT_STRING);
            if ($expectedIds !== $submittedIds) {
                throw new \InvalidArgumentException('Daftar barang opname berubah atau tidak lengkap. Muat ulang halaman dan coba kembali.');
            }

            $sequence = $db->query(
                "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(NO_OPNAME, '-', -1) AS UNSIGNED)), 0) AS sequence_no
                 FROM stock_opname
                 WHERE NO_OPNAME LIKE ?",
                ['SO-' . str_replace('-', '', $date) . '-' . $warehouseId . '-%']
            )->getRowArray();
            $nextSequence = (int) ($sequence['sequence_no'] ?? 0) + 1;
            $opnameNumber = 'SO-' . str_replace('-', '', $date) . '-' . $warehouseId . '-' .
                str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
            $loginId = session('ID_LOGIN');

            if (!$db->table('stock_opname')->insert([
                'NO_OPNAME' => $opnameNumber,
                'TANGGAL_OPNAME' => $date,
                'ID_GUDANG' => $warehouseId,
                'STATUS_OPNAME' => 'DRAFT',
                'TOTAL_ITEM' => count($expectedIds),
                'CATATAN' => $note !== '' ? $note : null,
                'CREATED_BY' => is_scalar($loginId) ? (int) $loginId : null,
            ])) {
                throw new \RuntimeException('Gagal menyimpan header stock opname.');
            }
            $opnameId = (int) $db->insertID();

            $totalDifference = 0;
            $totalValue = 0.0;
            foreach ($expectedIds as $itemId) {
                $stock = $db->query(
                    'SELECT mb.HARGA_BELI_MASTER, COALESCE(sg.STOK, 0) AS STOK_SISTEM
                     FROM master_barang mb
                     LEFT JOIN stok_gudang sg ON sg.ID_BARANG = mb.ID_BARANG AND sg.ID_GUDANG = ?
                     WHERE mb.ID_BARANG = ? FOR UPDATE',
                    [$warehouseId, $itemId]
                )->getRowArray();
                if (!$stock) {
                    throw new \RuntimeException('Barang berubah saat stock opname disimpan.');
                }

                $systemStock = (int) $stock['STOK_SISTEM'];
                $physicalStock = $physicalCounts[$itemId];
                $difference = $physicalStock - $systemStock;
                $cost = (float) ($stock['HARGA_BELI_MASTER'] ?? 0);
                $differenceValue = $difference * $cost;
                $totalDifference += abs($difference);
                $totalValue += $differenceValue;

                if (!$db->table('stock_opname_detail')->insert([
                    'ID_OPNAME' => $opnameId,
                    'ID_BARANG' => $itemId,
                    'STOK_SISTEM' => $systemStock,
                    'STOK_FISIK' => $physicalStock,
                    'SELISIH' => $difference,
                    'HARGA_MODAL' => $cost,
                    'NILAI_SELISIH' => $differenceValue,
                    'ALASAN' => $validatedReasons[$itemId] ?? null,
                ])) {
                    throw new \RuntimeException('Gagal menyimpan detail stock opname.');
                }
            }

            if (!$db->table('stock_opname')->where('ID_OPNAME', $opnameId)->update([
                'TOTAL_SELISIH_QTY' => $totalDifference,
                'TOTAL_SELISIH_NILAI' => $totalValue,
            ])) {
                throw new \RuntimeException('Gagal menghitung total stock opname.');
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi stock opname gagal disimpan.');
            }
            if (!$db->transCommit() || $db->transStatus() === false) {
                throw new \RuntimeException('Transaksi stock opname gagal diselesaikan.');
            }

            return redirect()->to('/stock-opname/' . $opnameId)->with('success', 'Draft stock opname berhasil disimpan.');
        } catch (\InvalidArgumentException $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Pembuatan stock opname gagal: {message}', ['message' => $e->getMessage()]);
            return redirect()->back()->withInput()->with('error', 'Stock opname gagal disimpan. Periksa log aplikasi untuk detail.');
        } finally {
            if ($lockAcquired) {
                $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
            }
        }
    }

    public function detailOpname(int $opnameId)
    {
        $db = \Config\Database::connect();
        $opname = $db->table('stock_opname so')
            ->select('so.*, mg.NAMA_GUDANG, pembuat.NAMA_LOGIN AS NAMA_PEMBUAT, penyetuju.NAMA_LOGIN AS NAMA_PENYETUJU')
            ->join('master_gudang mg', 'mg.ID_GUDANG = so.ID_GUDANG', 'left')
            ->join('login pembuat', 'pembuat.ID_LOGIN = so.CREATED_BY', 'left')
            ->join('login penyetuju', 'penyetuju.ID_LOGIN = so.APPROVED_BY', 'left')
            ->where('so.ID_OPNAME', $opnameId)
            ->get()
            ->getRowArray();
        if (!$opname) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Stock opname tidak ditemukan.');
        }

        $details = $db->table('stock_opname_detail sod')
            ->select('sod.*, mb.NAMA_BARANG, mb.SATUAN')
            ->join('master_barang mb', 'mb.ID_BARANG = sod.ID_BARANG', 'left')
            ->where('sod.ID_OPNAME', $opnameId)
            ->orderBy('mb.NAMA_BARANG', 'ASC')
            ->get()
            ->getResultArray();

        return view('stock/opname_detail', [
            'tittle' => 'Detail Stock Opname ' . $opname['NO_OPNAME'],
            'opname' => $opname,
            'details' => $details,
        ]);
    }

    public function approveOpname(int $opnameId)
    {
        $db = \Config\Database::connect();
        if (!$db->transBegin()) {
            return redirect()->back()->with('error', 'Transaksi persetujuan tidak dapat dimulai.');
        }

        try {
            $opname = $db->query(
                'SELECT * FROM stock_opname WHERE ID_OPNAME = ? FOR UPDATE',
                [$opnameId]
            )->getRowArray();
            if (!$opname || $opname['STATUS_OPNAME'] !== 'DRAFT') {
                throw new \DomainException('Hanya stock opname berstatus DRAFT yang dapat disetujui.');
            }
            $details = $db->query(
                'SELECT * FROM stock_opname_detail WHERE ID_OPNAME = ? ORDER BY ID_BARANG FOR UPDATE',
                [$opnameId]
            )->getResultArray();
            if (count($details) !== (int) $opname['TOTAL_ITEM']) {
                throw new \RuntimeException('Detail stock opname tidak lengkap; persetujuan dibatalkan.');
            }

            $warehouseId = (int) $opname['ID_GUDANG'];
            foreach ($details as $detail) {
                $itemId = (string) $detail['ID_BARANG'];
                $product = $db->query(
                    'SELECT HARGA_BELI_MASTER FROM master_barang WHERE ID_BARANG = ? FOR UPDATE',
                    [$itemId]
                )->getRowArray();
                if (!$product) {
                    throw new \DomainException('Barang ' . $itemId . ' tidak lagi tersedia pada master barang.');
                }

                $db->query(
                    'INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK) VALUES (?, ?, 0) ' .
                    'ON DUPLICATE KEY UPDATE STOK = STOK',
                    [$itemId, $warehouseId]
                );
                $stock = $db->query(
                    'SELECT STOK FROM stok_gudang WHERE ID_BARANG = ? AND ID_GUDANG = ? FOR UPDATE',
                    [$itemId, $warehouseId]
                )->getRowArray();
                $systemStock = (int) ($stock['STOK'] ?? 0);
                if ($systemStock !== (int) $detail['STOK_SISTEM']) {
                    throw new \DomainException(
                        'Stok ' . $itemId . ' berubah sejak opname dibuat. Buat opname baru sebelum menyetujui.'
                    );
                }

                $physicalStock = (int) $detail['STOK_FISIK'];
                $difference = $physicalStock - $systemStock;
                if ($difference !== 0) {
                    if (!$db->table('stok_gudang')->where('ID_BARANG', $itemId)->where('ID_GUDANG', $warehouseId)->update([
                        'STOK' => $physicalStock,
                    ])) {
                        throw new \RuntimeException('Gagal memperbarui stok gudang untuk barang ' . $itemId . '.');
                    }

                    if ($warehouseId === 1 && !$db->table('master_barang')->where('ID_BARANG', $itemId)->update([
                        'STOK' => $physicalStock,
                        'G_TOTAL' => (float) ($product['HARGA_BELI_MASTER'] ?? 0) * $physicalStock,
                    ])) {
                        throw new \RuntimeException('Gagal menyinkronkan stok opname ke master barang.');
                    }

                    $isIncrease = $difference > 0;
                    if (!$db->table('kartu_stok')->insert([
                        'ID_BARANG' => $itemId,
                        'ID_GUDANG' => $warehouseId,
                        'JENIS_MUTASI' => $isIncrease ? 'OPNAME_PLUS' : 'OPNAME_MINUS',
                        'REF_NO' => $opname['NO_OPNAME'],
                        'STOK_AWAL' => $systemStock,
                        'QTY_MASUK' => $isIncrease ? $difference : 0,
                        'QTY_KELUAR' => $isIncrease ? 0 : abs($difference),
                        'STOK_AKHIR' => $physicalStock,
                        'HARGA_MODAL' => (float) $detail['HARGA_MODAL'],
                        'KETERANGAN' => 'Penyesuaian hasil stock opname',
                        'ID_LOGIN' => is_scalar(session('ID_LOGIN')) ? (int) session('ID_LOGIN') : null,
                    ])) {
                        throw new \RuntimeException('Gagal mencatat penyesuaian stock opname ke kartu stok.');
                    }
                }
            }

            if (!$db->table('stock_opname')->where('ID_OPNAME', $opnameId)->update([
                'STATUS_OPNAME' => 'APPROVED',
                'APPROVED_BY' => is_scalar(session('ID_LOGIN')) ? (int) session('ID_LOGIN') : null,
                'APPROVED_AT' => date('Y-m-d H:i:s'),
            ])) {
                throw new \RuntimeException('Gagal memperbarui status persetujuan stock opname.');
            }
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi persetujuan stock opname gagal disimpan.');
            }
            if (!$db->transCommit() || $db->transStatus() === false) {
                throw new \RuntimeException('Transaksi persetujuan stock opname gagal diselesaikan.');
            }

            return redirect()->to('/stock-opname/' . $opnameId)->with('success', 'Stock opname disetujui dan penyesuaian stok telah diterapkan.');
        } catch (\DomainException $e) {
            $db->transRollback();
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Persetujuan stock opname gagal: {message}', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Persetujuan gagal. Periksa log aplikasi untuk detail.');
        }
    }

    public function rejectOpname(int $opnameId)
    {
        $db = \Config\Database::connect();
        $updated = $db->table('stock_opname')
            ->where('ID_OPNAME', $opnameId)
            ->where('STATUS_OPNAME', 'DRAFT')
            ->update(['STATUS_OPNAME' => 'REJECTED']);
        if (!$updated || $db->affectedRows() !== 1) {
            return redirect()->back()->with('error', 'Opname tidak ditemukan atau bukan berstatus DRAFT.');
        }

        return redirect()->to('/stock-opname/' . $opnameId)->with('success', 'Stock opname ditolak.');
    }

    private function isValidDate(string $date): bool
    {
        $parsed = \DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
