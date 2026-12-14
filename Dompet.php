<?php
require_once 'Transaksi.php';

/**
 * Class Dompet
 * Mengelola kumpulan objek Transaksi: tambah, hapus, hitung saldo.
 */
class Dompet
{
    // Property private: daftar objek Transaksi
    private array $daftar = [];

    // Memuat data dari session (array) menjadi objek Transaksi
    public function __construct(array $dataSession = [])
    {
        // PERULANGAN: foreach
        foreach ($dataSession as $baris) {
            $this->daftar[] = Transaksi::fromArray($baris);
        }
    }

    // Getter
    public function getDaftar(): array
    {
        return $this->daftar;
    }

    // Menambah transaksi
    public function tambah(Transaksi $t): void
    {
        // Logic: pengeluaran tidak boleh melebihi saldo (if)
        if ($t->getJenis() === 'pengeluaran' && $t->getJumlah() > $this->hitungSaldo()) {
            throw new Exception('Saldo tidak cukup untuk pengeluaran ini.');
        }
        $this->daftar[] = $t;
    }

    // Menghapus transaksi berdasarkan index
    public function hapus(int $index): void
    {
        // Logic: index harus ada (if)
        if (!isset($this->daftar[$index])) {
            throw new Exception('Data tidak ditemukan.');
        }

        $target = $this->daftar[$index];

        // Logic: menghapus pemasukan tidak boleh membuat saldo negatif (if)
        if ($target->getJenis() === 'pemasukan' && $this->hitungSaldo() - $target->getJumlah() < 0) {
            throw new Exception('Tidak bisa dihapus, saldo akan menjadi negatif.');
        }

        unset($this->daftar[$index]);
        $this->daftar = array_values($this->daftar); // rapikan index
    }

    // Total berdasarkan jenis (pemasukan / pengeluaran)
    public function hitungTotal(string $jenis): float
    {
        $total = 0;
        // PERULANGAN: foreach
        foreach ($this->daftar as $t) {
            if ($t->getJenis() === $jenis) {
                $total += $t->getJumlah();
            }
        }
        return $total;
    }

    // Saldo = pemasukan - pengeluaran
    public function hitungSaldo(): float
    {
        return $this->hitungTotal('pemasukan') - $this->hitungTotal('pengeluaran');
    }

    // Semua objek -> array untuk disimpan ke session
    public function toArray(): array
    {
        $hasil = [];
        foreach ($this->daftar as $t) {
            $hasil[] = $t->toArray();
        }
        return $hasil;
    }
}
