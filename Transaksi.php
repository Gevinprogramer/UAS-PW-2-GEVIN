<?php
/**
 * Class Transaksi
 * Mewakili satu catatan keuangan (pemasukan / pengeluaran).
 * ENCAPSULATION: semua property bersifat private, diakses lewat getter & setter.
 */
class Transaksi
{
    // ===== PROPERTY (private) =====
    private string $jenis;
    private string $kategori;
    private string $keterangan;
    private float $jumlah;
    private string $tanggal;

    // ===== CONSTRUCTOR =====
    public function __construct(string $jenis, string $kategori, string $keterangan, float $jumlah, string $tanggal)
    {
        // Memakai setter agar validasi selalu dijalankan
        $this->setJenis($jenis);
        $this->setKategori($kategori);
        $this->setKeterangan($keterangan);
        $this->setJumlah($jumlah);
        $this->setTanggal($tanggal);
    }

    // ===== GETTER =====
    public function getJenis(): string { return $this->jenis; }
    public function getKategori(): string { return $this->kategori; }
    public function getKeterangan(): string { return $this->keterangan; }
    public function getJumlah(): float { return $this->jumlah; }
    public function getTanggal(): string { return $this->tanggal; }

    // ===== SETTER + VALIDASI (LOGIC) =====

    // Logic 1: jenis hanya boleh pemasukan / pengeluaran (if)
    public function setJenis(string $jenis): void
    {
        if ($jenis !== 'pemasukan' && $jenis !== 'pengeluaran') {
            throw new InvalidArgumentException('Jenis transaksi tidak valid.');
        }
        $this->jenis = $jenis;
    }

    // Logic 2: kategori harus dikenal (switch-case)
    public function setKategori(string $kategori): void
    {
        switch ($kategori) {
            case 'gaji':
            case 'bonus':
            case 'makanan':
            case 'transport':
            case 'belanja':
            case 'tagihan':
            case 'lainnya':
                $this->kategori = $kategori;
                break;
            default:
                throw new InvalidArgumentException('Kategori tidak valid.');
        }
    }

    // Logic 3: keterangan tidak boleh kosong (if)
    public function setKeterangan(string $keterangan): void
    {
        $keterangan = trim($keterangan);
        if ($keterangan === '') {
            throw new InvalidArgumentException('Keterangan tidak boleh kosong.');
        }
        $this->keterangan = htmlspecialchars($keterangan);
    }

    // Logic 4: jumlah harus lebih dari 0 (if)
    public function setJumlah(float $jumlah): void
    {
        if ($jumlah <= 0) {
            throw new InvalidArgumentException('Jumlah harus lebih dari 0.');
        }
        $this->jumlah = $jumlah;
    }

    // Logic 5: tanggal tidak boleh kosong (if)
    public function setTanggal(string $tanggal): void
    {
        if ($tanggal === '') {
            throw new InvalidArgumentException('Tanggal wajib diisi.');
        }
        $this->tanggal = $tanggal;
    }

    // ===== METHOD LAIN =====

    // Mengubah kode kategori menjadi label yang enak dibaca (switch-case)
    public function getLabelKategori(): string
    {
        switch ($this->kategori) {
            case 'gaji':      return 'Gaji';
            case 'bonus':     return 'Bonus';
            case 'makanan':   return 'Makanan & Minuman';
            case 'transport': return 'Transportasi';
            case 'belanja':   return 'Belanja';
            case 'tagihan':   return 'Tagihan';
            default:          return 'Lainnya';
        }
    }

    // Object -> array (supaya bisa disimpan di session)
    public function toArray(): array
    {
        return [
            'jenis'      => $this->jenis,
            'kategori'   => $this->kategori,
            'keterangan' => $this->keterangan,
            'jumlah'     => $this->jumlah,
            'tanggal'    => $this->tanggal,
        ];
    }

    // array -> Object (membaca kembali dari session)
    public static function fromArray(array $data): Transaksi
    {
        return new Transaksi(
            $data['jenis'],
            $data['kategori'],
            $data['keterangan'],
            (float) $data['jumlah'],
            $data['tanggal']
        );
    }
}
