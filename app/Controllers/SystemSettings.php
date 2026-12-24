<?php

namespace App\Controllers;

class SystemSettings extends BaseController
{
    public function auditLog()
    {
        if (!$this->isSuper()) {
            return redirect()->to('/dashboard');
        }

        $activityLog = new \App\Models\ActivityLog();
        $builder = $activityLog->builder()->select('*')->orderBy('WAKTU_LOG', 'DESC');
        $db = \Config\Database::connect();
        $start = $this->validDate($this->request->getGet('start_date'));
        $end = $this->validDate($this->request->getGet('end_date'));
        $module = $this->request->getGet('modul');
        $action = $this->request->getGet('aksi');
        $user = $this->request->getGet('user');

        if ($start !== null) {
            $builder->where('WAKTU_LOG >=', $start . ' 00:00:00');
        }
        if ($end !== null) {
            $builder->where('WAKTU_LOG <=', $end . ' 23:59:59');
        }
        if (is_string($module) && $module !== '') {
            $builder->where('MODUL', $module);
        }
        if (is_string($action) && $action !== '') {
            $builder->where('AKSI', $action);
        }
        if (is_string($user) && $user !== '') {
            $builder->where('USERNAME', $user);
        }

        return view('sistem/audit_log', [
            'tittle' => 'Log Aktivitas - VSKomputer',
            'logs' => $builder->get()->getResultArray(),
            'modules' => $db->table('activity_log')->select('MODUL')->distinct()->orderBy('MODUL')->get()->getResultArray(),
            'actions' => $db->table('activity_log')->select('AKSI')->distinct()->orderBy('AKSI')->get()->getResultArray(),
            'users' => $db->table('activity_log')->select('USERNAME')->distinct()->orderBy('USERNAME')->get()->getResultArray(),
            'filters' => ['start_date' => $start, 'end_date' => $end, 'modul' => $module, 'aksi' => $action, 'user' => $user],
        ]);
    }

    public function detail(int $id)
    {
        if (!$this->isSuper()) {
            return redirect()->to('/dashboard');
        }

        $record = (new \App\Models\ActivityLog())->find($id);
        if ($record === null) {
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Log tidak ditemukan.']);
        }

        return $this->response->setJSON([
            'data_lama' => $this->prettyJson($record['DATA_LAMA'] ?? null),
            'data_baru' => $this->prettyJson($record['DATA_BARU'] ?? null),
            'ip_address' => (string) ($record['IP_ADDRESS'] ?? ''),
        ]);
    }

    public function closingPeriods()
    {
        if (!$this->isSuper()) {
            return redirect()->to('/dashboard');
        }

        $periods = (new \App\Models\ClosingPeriode())->builder()
            ->select('closing_periode.*, COALESCE(lock_user.USERNAME, closing_periode.LOCKED_BY) AS LOCKED_BY_NAME, COALESCE(unlock_user.USERNAME, closing_periode.UNLOCKED_BY) AS UNLOCKED_BY_NAME', false)
            ->join('login lock_user', 'lock_user.ID_LOGIN = closing_periode.LOCKED_BY', 'left')
            ->join('login unlock_user', 'unlock_user.ID_LOGIN = closing_periode.UNLOCKED_BY', 'left')
            ->orderBy('PERIODE', 'DESC')
            ->get()
            ->getResultArray();

        return view('sistem/kunci_periode', [
            'tittle' => 'Kunci Periode - VSKomputer',
            'periods' => $periods,
            'months' => [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ],
        ]);
    }

    public function lockPeriod()
    {
        if (!$this->isSuper()) {
            return redirect()->to('/dashboard');
        }

        $month = filter_var($this->request->getPost('bulan'), FILTER_VALIDATE_INT);
        $year = filter_var($this->request->getPost('tahun'), FILTER_VALIDATE_INT);
        $note = trim((string) $this->request->getPost('catatan'));
        if ($month === false || $month < 1 || $month > 12 || $year === false || $year < 2000 || $year > 2100 || mb_strlen($note) > 255) {
            return redirect()->to('/sistem/kunci-periode')->with('error', 'Bulan, tahun, atau catatan tidak valid.');
        }

        $period = sprintf('%04d-%02d-01', $year, $month);
        $db = \Config\Database::connect();
        if (!$db->transBegin()) {
            return redirect()->to('/sistem/kunci-periode')->with('error', 'Transaksi penguncian tidak dapat dimulai.');
        }
        try {
            $row = $db->query('SELECT * FROM closing_periode WHERE PERIODE = ? FOR UPDATE', [$period])->getRowArray();
            if ($row !== null && strtoupper((string) $row['STATUS_LOCK']) === 'LOCKED') {
                $db->transRollback();
                return redirect()->to('/sistem/kunci-periode')->with('error', 'Periode tersebut sudah terkunci.');
            }
            $loginId = session()->get('ID_LOGIN');
            $data = [
                'PERIODE' => $period,
                'STATUS_LOCK' => 'LOCKED',
                'CATATAN' => $note !== '' ? $note : null,
                'LOCKED_BY' => is_scalar($loginId) ? (int) $loginId : null,
                'LOCKED_AT' => date('Y-m-d H:i:s'),
                'UNLOCKED_BY' => $row['UNLOCKED_BY'] ?? null,
                'UNLOCKED_AT' => $row['UNLOCKED_AT'] ?? null,
            ];
            $saved = $row === null
                ? $db->table('closing_periode')->insert($data)
                : $db->table('closing_periode')->where('ID_CLOSING', $row['ID_CLOSING'])->update($data);
            if (!$saved || !$db->transCommit()) {
                throw new \RuntimeException('Gagal menyimpan kunci periode.');
            }
            log_aktivitas('closing_periode', 'LOCK', $period, 'Mengunci periode ' . $period, $row, $data);
            return redirect()->to('/sistem/kunci-periode')->with('success', 'Periode berhasil dikunci.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal mengunci periode: ' . $e->getMessage());
            return redirect()->to('/sistem/kunci-periode')->with('error', 'Periode gagal dikunci.');
        }
    }

    public function togglePeriod(int $id)
    {
        if (!$this->isSuper()) {
            return redirect()->to('/dashboard');
        }

        $reason = trim((string) $this->request->getPost('alasan'));
        $state = strtoupper(trim((string) $this->request->getPost('status')));
        if ($reason === '' || mb_strlen($reason) > 255 || !in_array($state, ['LOCKED', 'OPEN'], true)) {
            return redirect()->to('/sistem/kunci-periode')->with('error', 'Alasan wajib diisi dan status tidak valid.');
        }

        $db = \Config\Database::connect();
        if (!$db->transBegin()) {
            return redirect()->to('/sistem/kunci-periode')->with('error', 'Transaksi perubahan status tidak dapat dimulai.');
        }
        try {
            $row = $db->query('SELECT * FROM closing_periode WHERE ID_CLOSING = ? FOR UPDATE', [$id])->getRowArray();
            if ($row === null || strtoupper((string) $row['STATUS_LOCK']) === $state) {
                $db->transRollback();
                return redirect()->to('/sistem/kunci-periode')->with('error', 'Periode tidak ditemukan atau statusnya sudah sesuai.');
            }
            $loginId = session()->get('ID_LOGIN');
            $data = [
                'STATUS_LOCK' => $state,
                'CATATAN' => $reason,
                'LOCKED_BY' => $state === 'LOCKED' ? (is_scalar($loginId) ? (int) $loginId : null) : ($row['LOCKED_BY'] ?? null),
                'LOCKED_AT' => $state === 'LOCKED' ? date('Y-m-d H:i:s') : ($row['LOCKED_AT'] ?? null),
                'UNLOCKED_BY' => $state === 'OPEN' ? (is_scalar($loginId) ? (int) $loginId : null) : ($row['UNLOCKED_BY'] ?? null),
                'UNLOCKED_AT' => $state === 'OPEN' ? date('Y-m-d H:i:s') : ($row['UNLOCKED_AT'] ?? null),
            ];
            if (!$db->table('closing_periode')->where('ID_CLOSING', $id)->update($data) || !$db->transCommit()) {
                throw new \RuntimeException('Gagal mengubah status periode.');
            }
            $action = $state === 'OPEN' ? 'UNLOCK' : 'LOCK';
            log_aktivitas('closing_periode', $action, (string) $row['PERIODE'], $reason, $row, $data);
            return redirect()->to('/sistem/kunci-periode')->with('success', 'Status periode berhasil diperbarui.');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Gagal mengubah status periode: ' . $e->getMessage());
            return redirect()->to('/sistem/kunci-periode')->with('error', 'Status periode gagal diperbarui.');
        }
    }

    private function isSuper(): bool
    {
        return strtolower(trim((string) session()->get('LEVEL'))) === 'super';
    }

    private function validDate($value): ?string
    {
        if (!is_string($value) || $value === '') {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();
        return $date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            ? $date->format('Y-m-d')
            : null;
    }

    private function prettyJson($value): string
    {
        if (!is_string($value) || $value === '') {
            return 'null';
        }
        $decoded = json_decode($value, true);
        return json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: 'null';
    }
}
