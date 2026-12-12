# RENCANA — alur pendaftaran trip (lemon ↔ Orcha)

Catatan kerja untuk alur pendaftaran rombongan: daftarkan rombongan → detail
pendaftaran → uang masuk → bantu bayar → pembagian kursi & kamar.

Datanya milik **Orcha** (`orcha-journey-web`); lemon menggambar layarnya lewat
`/api/v1/*`. Jadi tiap butir di bawah menyebut sisi mana yang kurang — cacat
yang "tidak ada layarnya" dan cacat yang "tidak ada datanya" butuh pekerjaan
yang berbeda sama sekali.

Format tiap butir: berat → cara memunculkan → yang terjadi → yang seharusnya →
ruginya. Urutan berat: **uang & data bocor > data hilang > alur macet > tampilan.**

## Sudah dikerjakan (12 Desember 2026)

- Tiga perbaikan desain layar pembagian & detail (commit `95cf3da9`).
- Bantu Bayar menerima nominal yang disebut panitia sendiri + surat tagihan PDF
  (lemon `1e3eb6f8`; sisi Orcha: `SuratTagihan`, jenis `sebagian`).
- Titipan saldo: layar daftar + catat tangan, dan tombol **Pakai titipan** di
  kartu uang detail pendaftaran. Sebelum ini tabel titipan di Orcha HANYA
  DITULIS dan tidak pernah dibaca satu baris kode pun.
- Setoran per peserta: siapa di rombongan yang sudah menyetor ke panitianya,
  dan berapa dari uang itu yang sudah sampai ke kami. Angkanya SENGAJA tidak
  mengurangi tagihan — uangnya masih di tangan panitia.

## Belum dikerjakan

### Uang

```
[BERAT] Orcha: app/Models/OpenTrip/Pembatalan.php — pengembalian dana tidak punya ANGKA, TANGGAL, maupun BUKTI
  Munculkan: buka detail pembatalan yang statusnya 'dana_dikirim' di lemon
  Terjadi:   yang tersimpan cuma status. Berapa yang benar-benar ditransfer,
             kapan, oleh siapa, dan buktinya — tidak ada kolomnya
  Seharusnya: nominal_dikembalikan, dikembalikan_pada, bukti_transfer,
             dicatat_oleh; dan statusnya tidak boleh bisa jadi 'dana_dikirim'
             tanpa ketiganya
  Rugi:      uang keluar tanpa jejak. Pelanggan menagih kedua kali dan tidak
             ada satu pun angka yang bisa membantahnya — persis cacat yang
             melahirkan tabel titipan saldo
```

```
[SEDANG] lemon: tidak ada satu pun layar untuk ANTREAN PENGINGAT pelunasan
  Munculkan: cari "pengingat" di menu Orcha
  Terjadi:   Orcha menyimpan pengingat_pelunasan_pada per pendaftaran dan
             mengirimnya sendiri; lemon tidak bisa melihat mana yang sudah
             terkirim, mana yang gagal, dan mana yang jatuh hari ini
  Seharusnya: daftar "ditagih hari ini / gagal kirim", dengan tombol kirim ulang
  Rugi:      pelunasan yang pengingatnya gagal menjadi tagihan yang tidak
             pernah ditagih siapa pun
```

```
[RINGAN] Orcha+lemon: tidak ada PIC/sales yang menempel pada pendaftaran
  Munculkan: buka pendaftaran mana pun; cari siapa yang menanganinya
  Terjadi:   jejak audit tahu siapa yang MENGUBAH, tidak ada yang tahu siapa
             yang MEMBAWA pesanannya
  Seharusnya: kolom pic/sales + saringan di daftar
  Rugi:       komisi dan tanggung jawab tindak lanjut tidak bisa dibagi
```

### Data peserta

```
[SEDANG] Orcha: app/Support/SetoranRombongan.php — tidak ada JATAH per peserta, cuma jatah rata
  Munculkan: buka kartu Setoran Peserta pada rombongan yang punya pendamping gratis
  Terjadi:   jatah rata dihitung dari total tagihan dibagi peserta yang ditagih,
             dan disebut apa adanya sebagai ancar-ancar. Status "lunas" per
             peserta TIDAK pernah ditampilkan, karena angka itu salah untuk
             pendamping gratis dan peserta berharga beda
  Seharusnya: jatah bisa disetel per peserta (nol untuk yang digratiskan),
             lalu "belum lunas" per orang bisa dipastikan
  Rugi:      pertanyaan "siapa yang masih kurang bayar" belum terjawab penuh —
             yang terjawab sekarang baru "siapa yang belum setor sama sekali".
             Tidak merugikan uang, tetapi panitia masih menghitung sendiri
```

```
[SEDANG] Orcha: app/Http/Controllers/Api/OpenTrip/PendaftaranController.php — baris peserta tidak punya nomor, usia, maupun NIK
  Munculkan: PATCH /pendaftaran/{id}/peserta — medan yang divalidasi cuma
             nama, titik_jemput, bus, kamar, kursi, jenis_kelamin, gantikan
  Terjadi:   usia dan kontak darurat hanya ada bila pesertanya mengisi borang
             riwayat kesehatan sendiri. Yang tidak mengisi: tidak diketahui
  Seharusnya: nomor peserta (opsional) dan usia ikut bisa diisi panitia
  Rugi:      manifes asuransi dan pembagian kamar menurut usia dikerjakan dari
             data yang separuh kosong
```

```
[SEDANG] lemon+Orcha: tidak ada ABSENSI hari H (lihat juga item 5 di bawah)
  Munculkan: hari keberangkatan, cari layar untuk mencentang siapa yang sudah naik
  Terjadi:   tidak ada. Dikerjakan di kertas
  Seharusnya: layar per keberangkatan, centang per peserta, waktu tercatat
  Rugi:      peserta tertinggal baru diketahui setelah bus jalan
```

```
[RINGAN] Orcha: alergi & pantangan makan tidak pernah DIJUMLAHKAN per rombongan
  Munculkan: buka riwayat kesehatan rombongan 40 orang
  Terjadi:   dibaca satu-satu per peserta
  Seharusnya: ringkasan "3 tidak makan seafood, 1 alergi kacang" untuk katering
  Rugi:      pesanan katering salah; risikonya kesehatan peserta
```

### Pembagian kursi & kamar

```
[SEDANG] Orcha: app/Http/Controllers/Api/OpenTrip/PembagianController.php::simpan — tidak ada pemeriksaan tabrakan
  Munculkan: dua admin membuka layar pembagian keberangkatan yang sama, lalu
             sama-sama menyimpan
  Terjadi:   yang menyimpan terakhir menimpa seluruh pekerjaan yang pertama,
             tanpa satu pun peringatan
  Seharusnya: kirim penanda versi/waktu-baca, tolak simpan yang basi dengan
             pesan yang menyebut siapa yang mendahului
  Rugi:      pekerjaan satu putaran penuh hilang tanpa jejak
```

```
[SEDANG] lemon: pembagian tidak PERNAH terisi awal dari RAB
  Munculkan: rombongan private trip yang RAB-nya sudah menyebut 2 bus
  Terjadi:   denah kursinya mulai dari kosong; jumlah bus diketik ulang
  Seharusnya: jumlah bus & kapasitas dari RAB yang sudah disetujui
  Rugi:      denah dibuat berbeda dari yang dipesan ke vendor
```

```
[RINGAN] Orcha: pembagian otomatis mengabaikan TITIK JEMPUT dan USIA
  Munculkan: rombongan dengan tiga titik jemput, tekan "atur otomatis"
  Terjadi:   yang dijaga hanya jenis kelamin (tidak pernah mencampur)
  Seharusnya: satu titik jemput diusahakan satu bus; lansia di kursi depan
  Rugi:      bus memutar kota dua kali; keluhan kursi belakang
```

```
[RINGAN] Orcha+lemon: kursi KRU tidak punya tempat
  Munculkan: denah kursi bus 45 kursi dengan 2 tour leader
  Terjadi:   kru diketik sebagai peserta, atau kursinya dibiarkan kosong
  Seharusnya: penanda kursi kru pada TataKursi
  Rugi:       jumlah peserta di manifes tidak cocok dengan kursi terpakai
```

```
[RINGAN] lemon: tidak ada medan PERMINTAAN kursi/kamar dari peserta
  Munculkan: "saya mau sekamar dengan anak saya"
  Terjadi:   dicatat di catatan bebas pendaftaran, lalu terlewat saat membagi
  Seharusnya: catatan per PESERTA yang tampil di layar pembagian
  Rugi:      permintaan yang sudah dijanjikan admin tidak terpenuhi
```

### Berkas

```
[RINGAN] Orcha: tidak ada e-tiket/voucher per peserta
  Munculkan: peserta minta bukti ikut untuk izin sekolah
  Terjadi:   yang ada kwitansi untuk PEMESAN dan manifes untuk panitia
  Seharusnya: satu lembar per peserta: nama, bus, kursi, kamar, titik jemput
  Rugi:      panitia membuatnya sendiri di Word, isinya tidak selalu cocok
```

## Catatan yang tidak boleh hilang

- **Kwitansi SUDAH berlaku sebagai tagihan ketika belum dibayar** — judulnya
  berubah "Rincian Biaya Pendaftaran" dan mencetak DP yang jatuh tempo. Surat
  tagihan yang baru BUKAN penggantinya: bedanya surat tagihan angkanya DIPILIH
  admin. Jangan menyimpulkan "dulu tidak ada tagihan sama sekali".
- **Setoran peserta BUKAN pembayaran kepada kami.** Ia pembukuan panitia yang
  kami bantu simpan, dan tidak pernah mengurangi tagihan. Menjumlahkannya
  membuat laporan mengakui uang yang belum pernah masuk rekening — cacat yang
  paling sulit ditemukan belakangan, karena angkanya kelihatan masuk akal.
  Kartunya karena itu ada di tab **Peserta**, bukan di tab Uang.
- Titipan saldo dicatat sebagai `KonfirmasiPembayaran` berkanal `saldo`, bukan
  `transfer`: tidak ada uang yang berpindah rekening hari itu, dan mencatatnya
  sebagai transfer membuat admin mencari mutasi yang tidak akan pernah ada.
