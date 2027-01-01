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
- Rombongan dari sudut KEBERANGKATANNYA + absensi hari H (Orcha `6f3f919`;
  lemon: `OrchaRombonganHariH`, rute `admin.orcha.rombongan`). Satu layar
  menjawab "rombongan 4–6 Des itu siapa saja, dari belasan pemesanan, dan siapa
  yang sudah naik" — pertanyaan yang sampai sekarang dijawab di kertas.
  Yang ikut terbereskan: `KunciPeserta` akhirnya satu tempat, bukan dua string
  `$id.':'.$urutan` yang dirakit terpisah di dua controller.

- **Cacat yang ditemukan dari layar galat sungguhan:** detail pendaftaran
  PECAH (`Undefined array key "nama"`) saat Orcha tidak menjawab, padahal
  layarnya sudah punya keadaan kosong yang menyebut sebabnya. Dua lapis:
  `render()` menulis `riwayat_penggantian` ke data kosong sehingga penjaganya
  lewat, dan popup pesan WhatsApp berdiri di LUAR penjaga itu. Memperbaiki
  yang pertama saja hanya memindahkan pecahnya dari `nama` ke `whatsapp`.
  Dijaga `OrchaDetailOrchaMatiTest`; kedua mutasinya mati.
  Lima layar detail lain sudah diperiksa — polanya tidak menyebar.

### Tiga keputusan di absensi yang jangan dibalik tanpa alasan baru

1. **Satu baris = satu orang HADIR.** Tidak ada baris "tidak hadir". Keadaan
   ketiga — ditandai tidak hadir padahal belum diperiksa siapa pun — membuat
   angka "40 dari 44" berhenti bisa dipercaya, dan angka itu satu-satunya
   alasan layarnya ada.
2. **Tanpa dialog konfirmasi**, menyimpang dari kebiasaan tindakan merusak.
   Mencentang kehadiran bukan tindakan merusak: salah centang dibetulkan satu
   ketuk lagi di baris yang sama. Dialog berarti dua ketuk × 44 orang sambil
   bus menunggu, dan yang terjadi berikutnya bukan admin lebih hati-hati
   melainkan absensinya tidak dipakai sama sekali.
3. **Satu centang satu panggilan**, bukan simpan seluruh daftar. Yang
   memakainya berdiri di parkiran dengan jaringan buruk; kiriman sekaligus
   berarti satu kali gagal kirim membatalkan sepuluh centang yang sudah
   dikerjakan — dan ia tidak akan tahu yang mana.

## Belum dikerjakan

### Uang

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

```
[SEDANG] lemon: app/Livewire/Pages/Admin/Orcha/Rombongan/OrchaRombonganHariH.php — absensi butuh jaringan pada tiap centang
  Munculkan: buka /admin/orcha/rombongan/11 lalu matikan jaringan, centang satu nama
  Terjadi:   toast galat, centangnya tidak tersimpan dan tidak diingat
  Seharusnya: centangnya masuk antrean di localStorage, dikirim saat jaringan
             pulih lewat endpoint yang idempoten (absensi memang sudah
             updateOrCreate, jadi mengirim ulang aman)
  Rugi:      parkiran dan terminal justru tempat sinyal paling buruk; di situ
             absensinya berhenti dipakai dan kembali ke kertas
```

```
[RINGAN] lemon: tidak ada jalan ke absensi selain dari layar pembagian
  Munculkan: cari "absensi" dari sidebar
  Terjadi:   tidak ada butirnya — layarnya menuntut id keberangkatan, dan
             sidebar tidak punya yang mana
  Seharusnya: daftar keberangkatan TERDEKAT di dasbor Orcha yang menautkannya
             langsung ("4–6 Des, 2 hari lagi, 6 peserta")
  Rugi:      di hari H admin mencari lewat pembagian atau mengetik alamatnya
```

```
[RINGAN] Orcha: absensi tidak punya waktu "tidak ikut" yang dibedakan dari "belum dicentang"
  Munculkan: peserta membatalkan di pagi hari H
  Terjadi:   namanya tetap di daftar dan selamanya terhitung "belum naik";
             angka "40 dari 44" tidak akan pernah bisa penuh
  Seharusnya: penanda batal-berangkat per peserta yang mengeluarkannya dari
             penyebut, dengan alasan dan waktunya
  Rugi:      tour leader menunggu orang yang tidak akan datang
```

### Berkas

```
[RINGAN] Orcha: tidak ada e-tiket/voucher per peserta
  Munculkan: peserta minta bukti ikut untuk izin sekolah
  Terjadi:   yang ada kwitansi untuk PEMESAN dan manifes untuk panitia
  Seharusnya: satu lembar per peserta: nama, bus, kursi, kamar, titik jemput
  Rugi:      panitia membuatnya sendiri di Word, isinya tidak selalu cocok
```

### Tampilan

```
[SEDANG] daftar-tunggu/index.blade.php:316 — laci "Tahan kursi" terpangkas pembungkus tabel
  Munculkan: baris antrean yang cocok ke LEBIH DARI SATU rombongan (laci baru
             terbit di situ), lalu buka lacinya. Data sekarang belum punya baris
             begitu, jadi lacinya disisipkan ke sel aksi sungguhan untuk diukur.
  Terjadi:   panel setinggi 115px; 97px keluar dari .orcha-gulung di 1280, dan
             di 768 masih 86px ke bawah + 60px ke kanan. Sebabnya halus:
             .orcha-gulung cuma menulis `overflow-x: auto`, dan CSS memaksa
             overflow-y ikut `auto` — jadi ia memangkas TEGAK tanpa ada yang
             pernah menuliskannya.
  Seharusnya: panel terlihat utuh tanpa menggulir di dalam tabel
  Rugi:      cuma tampilan — overflow-nya `auto`, bukan `hidden`, jadi isinya
             masih terjangkau dengan menggulir. Beda dengan laci di kepala
             halaman pendaftaran, yang `hidden` dan benar-benar hilang.
  Catatan:   JANGAN dibetulkan dengan overflow:visible pada .orcha-gulung —
             gulung mendatar itu satu-satunya alasan pembungkusnya ada, dan
             mencabutnya membuat tabel lebar mendorong seluruh halaman.
             Jalan keluarnya memindahkan panel keluar dari pembungkus
             (position:fixed + penempatan dihitung), dan itu pekerjaan sendiri.
```

- **[SELESAI 13 Des 2026] Layar formulir Peserta dirapikan** — dari dua tangkapan
  layar pemilik proyek: "perbaiki tampilan ini supaya rapi dan menarik serta
  clean, pastikan jangan ada space kosong", lalu "button simpan kenapa ada 2?".
  Yang diperbaiki, masing-masing dengan angkanya:
  input berkas bawaan peramban → kotak `.ps-unggah` berbahasa dsb-*;
  kaki kedua blok jadi bar bertint (sisa ruang kanan 1px, dulu petak putih
  dua pertiga blok); dasar kedua blok rata lewat kotak tempelan yang memanjang,
  BUKAN kaki yang ditambat (bedaDasar 0px di 1024/1280/1470);
  tiap kolom daftar berjudul, dan judulnya sejajar persis (geser
  `[0,0,0,0,0,0]`, dulu 8px);
  penanda kesehatan jadi cip tiga keadaan (dulu `wadahKosong=2`, kotak 27×24);
  baris peserta memakai bentuk kartu sampai 992px bukan 768px (titik jemput
  dulu 126px padahal "Terminal Giwangan" butuh 162px);
  contoh isi berkas jadi daftar berlabel di <576px ("Menggantikan" dulu
  terpotong di 54px);
  dan tombol simpan di kepala DIHAPUS — kaki daftarnya sticky, jadi salinan itu
  cuma membuat dua tombol berwarna penuh terlihat bersamaan.
  Tujuh angka BERSIH di 320/390/575/576/768/991/1024/1280/1470, dua keadaan
  (pembagian bus & kamar mati dan menyala). Dijaga `OrchaLayarPesertaRapiTest`
  (12 uji), empat mutasi diuji dan semuanya menggigit.

- **[RINGAN] peserta.blade.php — kisi Bootstrap barisnya kelebihan kolom di ≥lg
  saat pembagian bus & kamar menyala.** `col`(nama) + `col-4` + `col-lg-2`(L/P)
  + `col-lg-2`(bus) + `col-lg-1`(kursi) + `col-lg-2`(kamar) sudah 11 dari 12,
  ditambah tiga kolom `col-auto` berlebar tetap (2,9 + 1,7 + 5,4rem). Barisnya
  karena itu patah ke baris kedua di lebar menengah. TIDAK dikerjakan sekarang:
  tujuh angka bersih di semua lebar yang diukur dan tidak ada teks yang
  terpotong — patahannya rapi, cuma tidak disengaja. Munculkan: buka layar
  peserta pada pendaftaran yang sudah punya pembagian, lebar 1024. Rugi: cuma
  kurang rapi. Kalau dikerjakan: turunkan `col-4` jadi `col-3` atau pindahkan
  bus/kursi/kamar ke baris keduanya sendiri secara sengaja.

- **[CATATAN ALAT] `ukur.mjs` dipanggil dari zsh: lebarnya WAJIB dipisah dua
  kata sendiri.** zsh tidak memecah `$var` yang tidak dikutip, jadi
  `set -- $wh; ukur.mjs … $1 $2` mengirim `"320 568"` sebagai SATU argumen.
  `Number("320 568")` = NaN, `Emulation.setDeviceMetricsOverride` diam-diam
  tidak berlaku, dan tiap lebar melaporkan `lebar=756` + `TIDAK SAH`. Habis
  waktu lebih dari sepuluh menit mencurigai Chrome. Pakai
  `w=${arg%%:*}; h=${arg##*:}` atau `${=wh}`.
  Hal kedua yang nyata: tunggu sampai `/json/list` punya TEPAT SATU target
  bertipe `page` sebelum memanggil `ukur.mjs` — `/json/version` menjawab lebih
  awal, dan pada saat itu targetnya belum mantap.

- **[SELESAI 13 Des 2026] Kartu Setoran Peserta + panel Riwayat setoran** — dari
  tangkapan layar pemilik proyek. Yang paling kelihatan: pil merah muda
  "Belum setor" selebar setengah kartu. Sebabnya BUKAN gaya lencananya —
  `.orcha-peserta` diubah dari flex jadi kisi untuk kartu Peserta & Titik Jemput
  (`aad66a0a`) dan baris di kartu Setoran tidak ikut diubah, jadi anak yang tidak
  menyebut petak kisinya ditaruh otomatis di kolom `minmax(0, 1fr)` lalu melar.
  **Pelajarannya: mengubah sebuah kelas bersama dari flex ke kisi berpetak-nama
  menuntut SEMUA pemakainya ikut diubah — grep kelasnya, jangan andalkan ingatan.**
  Tiga pemakai `.orcha-peserta` ada di berkas yang sama dan dua di antaranya
  sudah benar, jadi tidak ada yang merah.
  Ikut dirapikan: dua keterangan jadi sepasang kotak lentur basis 320px (bukan
  kisi dua kolom — keduanya bersyarat sendiri, dan kisi menyisakan separuh baris
  kosong saat cuma satu yang muncul), dan panel Riwayat setoran dari daftar
  telanjang berpemisah garis jadi panel berbingkai berkepala dengan baris
  berpetak-nama + kepingan tanggal/cara/catatan.
  Jarak antar-kartu naik 8px → 12px atas permintaan pemilik proyek ("berikan
  jarak setiap card nya"): pada 8px jarak antar-garisnya lebih rapat daripada
  jari-jari sudut kartunya sendiri (13px), jadi terbaca satu blok bergaris-garis.
  Iramanya sekarang 12 / 16 / 20, dipakai baris peserta DAN baris riwayat.
  Dijaga `OrchaKartuPesertaTest` (14 uji), dua mutasi diuji dan keduanya
  menggigit.

- **[SELESAI 13 Des 2026] Jarak antar-kartu di kartu Setoran Peserta** — dari
  permintaan pemilik proyek "berikan jarak antar card nya" dengan tangkapan
  layar panel isian "Catat setoran" yang menempel persis di bawah baris
  namanya. Dua jarak terukur **0px**, keduanya punya sebab berbeda:
  1. Baris peserta tidak punya margin bawah, dan `.orcha-peserta +
     .orcha-peserta` cuma berlaku antara DUA BARIS — bukan antara baris dan
     panel isian. Sekarang `.pd-setor-form { margin: 12px 0 }`.
  2. **`margin-top: auto` menelan jarak panel riwayat.** `.pd-riwayat-setor`
     adalah anak TERAKHIR `.dsb-kartu-isi.is-tegak`, dan
     `.dsb-kartu-isi.is-tegak > :last-child { margin-top: auto }`
     berkekhususan (0,3,0) mengalahkan `margin-top: 16px` yang (0,1,0) tanpa
     galat apa pun. Jalan keluarnya pemilih SETARA yang ditulis belakangan:
     `.dsb-kartu-isi.is-tegak > .pd-riwayat-setor { margin-top: 16px; }`.
     **Ini jebakan ketiga kalinya di kartu yang sama** — `.pd-kaki` kena lebih
     dulu dan di situ jalan keluarnya padding. Siapa pun yang menaruh blok
     baru sebagai anak terakhir `is-tegak` akan kena lagi.
  Panel isiannya sekalian dipindah ke bahasa `dsb-*`: tombolnya `.dsb-tombol`,
  bukan `.orcha-btn` — dua keluarga tombol di satu kartu tingginya berbeda,
  jadi sebarisnya tidak pernah sejajar. Kotak "setoran di luar daftar" ikut.
  Terukur sesudahnya: jarakBlok `[14,16,0,16]` (yang 0 itu `.pd-kaki` yang
  memang memakai `padding-top: 20px`, bukan margin), baris→panel isian 12px,
  jarak baris riwayat `[12,12]`, tinggi kedua tombol kaki 44px, tujuh angka
  BERSIH di 320/390/768/1280/1470 dengan panel isian DAN riwayat terbuka.
  Dijaga dua uji baru di `OrchaKartuPesertaTest` (16 uji), dua mutasi diuji
  dan keduanya menggigit.

- **[CATATAN ALAT] Asersi negatif atas pemilih CSS gampang ikut mencocok
  bentuk yang BENAR.** `'/\.pd-riwayat-setor\s*\{[^}]*margin-top/'` juga
  cocok pada `.dsb-kartu-isi.is-tegak > .pd-riwayat-setor { margin-top: … }`,
  karena pemilih gabungan memuat potongan teks yang sama persis. Ujinya merah
  justru saat kodenya betul. Jangkarkan ke awal baris (`\n\s*` di depan),
  atau ambil blok aturannya dengan `preg_match` lalu periksa isinya.

## Catatan yang tidak boleh hilang

- **[RINGAN] Dua kelas berbeda untuk benda yang sama: kotak "alamat + perbuatan".**
  `.pd-tagihan-tautan` (kartu Bantu Bayar) dan `.pd-tautan-isi` (kartu Peserta)
  punya bentuk yang sama persis dan alasan yang sama. Belum disatukan karena
  yang pertama baru saja diukur dan diuji, dan menyatukannya menuntut mengubah
  uji di layar uang. Rugi: cuma perawatan — kalau salah satunya dirapikan,
  yang lain diam-diam menyimpang.

- **[CATATAN KERJA] Tiga jebakan Blade yang menggigit dalam satu perbaikan, 13 Des 2026.**
  Ketiganya LOLOS dari `Blade::compileString` tanpa melempar apa pun, dan baru
  ketahuan saat 187 uji merah sekaligus dengan "unexpected end of file".
  1. Bentuk php sebaris berkurung sudah TIDAK didukung: ia memulangkan pembuka
     PHP yang tidak pernah ditutup. Pakai bentuk blok.
  2. Direktif di dalam komentar `{{-- --}}` TETAP DIKOMPILASI —
     `compileStatements` berjalan sebelum `compileComments`. Jangan menulis
     nama direktif di dalam komentar Blade. (Sepupu dari jebakan yang sudah
     tercatat: komentar di dalam `<style>` ikut terkirim sebagai isi halaman,
     sehingga needle uji bisa cocok ke komentarnya.)
  3. Yang memeriksa ketiganya `php -l` pada HASIL KOMPILASI, bukan pada berkas
     sumbernya:
     `Blade::compileString(file_get_contents($blade))` → tulis ke berkas →
     `php -l` berkas itu. `compileString` yang tidak melempar BUKAN bukti.

- **[SELESAI 13 Des 2026] Tautan Bantu Bayar hilang begitu halaman dimuat ulang.**
  Dicatat di sini, bukan dihapus: yang diperbaiki menyentuh alur uang, dan
  alasan tiap keputusannya perlu bisa dibaca lagi.
  Dulu: `$tagihanDoku` cuma properti Livewire yang diisi `buatkanTagihan()` dan
  tidak pernah dipulihkan; payload `/pendaftaran/{id}` tidak membawanya, dan di
  Orcha hanya ada `POST /pendaftaran/{id}/bayar-doku`.
  Sekarang: Orcha mengirim `data.tagihan_doku` di `GET /pendaftaran/{id}` —
  tagihan terakhir yang statusnya `menunggu`, punya URL, dan jamnya belum
  lewat; bentuknya disusun `App\Support\TagihanDokuHidup::ringkas()`, yang
  JUGA dipakai jawaban POST supaya dua jalur tidak pernah menggambar panel yang
  berbeda. Lemon memulihkannya SEKALI saat halaman dimuat (`$mintaTagihanDoku`,
  pola yang sama dengan `$mintaFormulirBayar`), membuka kartunya sendiri, dan
  menyetel borangnya ke tagihan itu supaya "Buatkan Tagihan" memulangkan tautan
  yang sama — bukan tagihan kedua yang juga bisa dibayar.
  Yang SENGAJA tidak dibangun, supaya tidak diperdebatkan ulang:
  - Batas atas umur tagihan TIDAK dipasang di pencariannya, walau
    `MulaiPembayaranDoku` memasangnya untuk pakai-ulang. Tagihan 24 jam dari
    aturan lama tetap hidup di DOKU; menyembunyikannya dari layar tidak
    membuatnya tidak bisa dibayar — cuma membuat admin membuat yang kedua.
  - Tombol "Buatkan Tagihan" TIDAK dimatikan saat ada tagihan hidup. Yang
    menahan tagihan kedua kalimat di panelnya, bukan tombol yang diam: admin
    memang kadang perlu jenis atau channel yang lain.
  - Tagihan yang pokoknya sudah tidak masuk akal (DP yang sudah dibayar lewat
    transfer manual, sehingga baris DOKU-nya tetap `menunggu` dan tetap bisa
    dibayar) belum diberi peringatan sendiri. Uji `TagihanDokuHidupTest`
    sengaja tidak menuntutnya.

- **[SELESAI 15 Des 2026] [BERAT] Pengembalian dana pembatalan tidak punya
  ANGKA, TANGGAL, maupun BUKTI.** Keempat kolom yang catatan ini sebut dipasang
  di `tbl_pembatalan` (`nominal_dikembalikan`, `dikembalikan_pada`,
  `bukti_transfer`, `dicatat_oleh`), dan status `dana_dikirim` kini DITOLAK 422
  selama ketiganya belum tercatat. Endpoint barunya
  `POST /api/v1/pembatalan/{id}/pengembalian`; layar lemon mendapat kartu
  **Pengembalian Dana** yang mencatat sekaligus menampilkan jejaknya.

  Tiga hal yang catatan aslinya belum sebut dan menentukan bentuknya:

  1. **Bukti TIDAK dituntut saat nominalnya Rp 0.** Tidak ada transfer untuk
     dibuktikan, dan menuntutnya memaksa admin mengunggah berkas karangan
     supaya statusnya bisa maju — jejak palsu lebih berbahaya daripada tidak
     ada jejak, karena ia dipercaya oleh orang berikutnya yang membacanya.
  2. **Nominalnya dipagari agar tidak melebihi yang pernah DIBAYAR.** Satu nol
     kelebihan mengubah 1.500.000 jadi 15.000.000, dan uangnya sudah berangkat
     sebelum ada yang membaca ulang angkanya. Hanya server yang tahu angka itu,
     jadi batasnya sengaja TIDAK ditiru di layar.
  3. **`dicatat_oleh` disimpan di BARISNYA**, bukan hanya di jejak audit —
     jejak audit bisa terpangkas prune, sedangkan pertanyaan "siapa yang
     memutuskan transfer ini" datang berbulan-bulan kemudian.

  Dua uji lama ikut DIPERBARUI, bukan dilonggarkan: `SelaraskanPembatalanTest`
  dan `ApiDashboardTest` memakai `dana_dikirim` sebagai status yang kebetulan
  mudah, dan keduanya kini mencatat jejaknya lebih dulu.

  Delapan penjaga baru di `tests/Feature/ApiPengembalianDanaPembatalanTest.php`,
  diuji mutasi: mencopot pagar status → 1 merah, mencopot batas "tidak melebihi
  yang dibayar" → 1 merah, mencopot kewajiban bukti → 1 merah, dipulihkan →
  8 hijau. Enam penjaga di sisi lemon.

  Dua cacat ditemukan saat mengerjakannya, keduanya sudah diperbaiki:
  `catch (App\Services\OrchaTidakTerjangkau)` menyebut kelas yang tidak ada
  sehingga tidak akan pernah cocok — ditangkap `OrchaGalatTertangkapTest`, dan
  sekarang ada uji yang benar-benar MENJALANKAN jalur gagalnya; dan peringatan
  "ditolak selama ketiganya belum tercatat" tetap tergambar di bawah jejak yang
  menunjukkan ketiganya sudah tercatat — ketahuan dari melihat tangkapannya,
  ketujuh angka alat ukur tidak menyentuh isi kalimat.

  Ukur: 390/768/1280/1600 pada tiga ragam (belum tercatat / tercatat / Rp 0) —
  tujuh angka 0, tanpa baris TIDAK SAH. Orcha 2367 hijau, lemon 3739 hijau
  dengan 7 merah Breeze yang sudah lama ada.

  **Sengaja TIDAK dibangun:** penarikan kembali catatan pengembalian (butuh
  alur persetujuan sendiri), dan pengembalian bertahap/cicilan — satu
  pembatalan satu transfer. Menyimpan lagi MENIMPA, dan layarnya menyebut itu.

- **[SELESAI 14 Des 2026] [SEDANG] phpunit.xml — seluruh suite MATI di tengah
  pada 256M bawaan PHP CLI.** `<ini name="memory_limit" value="1G"/>` dipasang di
  blok `<php>`, persis seperti yang disarankan catatan ini. Dibuktikan lewat
  perintah yang catatannya sebut tidak bisa dipakai: `php artisan test` (tanpa
  `-d`) kini SELESAI dan mencetak ringkasannya — **3721 lulus, 7 gagal**, dan
  ketujuhnya Breeze `tests/Feature/Auth/*` yang sudah lama ada. Dijaga oleh
  `tests/Feature/PenjagaSuiteTest.php`, yang memeriksa `ini_get('memory_limit')`
  — BUKAN isi phpunit.xml: berkas yang memuat barisnya tidak membuktikan
  barisnya berlaku. Diuji mutasi: mencabut barisnya membuat penjaganya merah.
  Satu hal yang catatan lamanya belum sebut dan layak diingat: kode keluarnya
  memang 1 saat mati, jadi ini bukan salah-LULUS. Yang menipu bentuk
  keluarannya — tanpa baris `Tests:`, tujuh ⨯ Breeze yang tercetak sebelum ia
  mati terbaca seperti putaran utuh. Sudah benar-benar saya baca begitu sekali
  di sesi ini sebelum memeriksanya.

  Catatan aslinya, ditahan karena isinya masih berlaku:
  Ditemukan saat menutup kartu Uang Masuk, TIDAK dikerjakan karena berkas itu
  ditolak diubah dari sesi ini.
  Munculkan: `php artisan test` (tanpa `-d`), sampai ke berkas uji arsip surat.
  Terjadi: `Allowed memory size of 268435456 bytes exhausted` saat merender
  `livewire.pages.admin.orcha.partials.gaya` — proses MATI, bukan uji merah,
  jadi yang terbaca hasil yang tidak lengkap dan bukan kegagalan.
  Seharusnya: `<ini name="memory_limit" value="1G"/>` di blok `<php>`
  phpunit.xml. Harus di sana, bukan `php -d`: `php artisan test` memanggil pest
  di proses BARU, jadi `-d` di baris perintah tidak pernah sampai.
  Rugi: tidak ada uang/data; tetapi syarat "hijau sebelum menyentuh main"
  jadi tidak bisa dibuktikan lewat perintah yang tertulis di CLAUDE.md.
  Catatan: suite-nya sendiri SEHAT —
  `php -d memory_limit=2G vendor/bin/pest` → **3614 lulus, 7 gagal**, dan
  ketujuhnya kegagalan Breeze `tests/Feature/Auth/*` yang sudah lama ada
  (`users.role_id` NOT NULL). Sudah dipersempit: OOM-nya tetap terjadi dengan
  berkas uji baru sesi ini disingkirkan, jadi bukan uji barunya penyebabnya —
  suite-nya memang sudah duduk persis di garis 256M, dan penambahan 3 KB CSS
  cukup untuk melewatinya. Patokan HEAD yang benar-benar bersih BELUM diukur:
  menimpa berkas kerja ditolak, dan `git worktree` di direktori gores tidak
  bisa dipakai karena Pest menyusun namespace dari jalurnya dan ruas
  `736641109042` bukan awalan namespace yang sah.

- **[SELESAI 14 Des 2026] [RINGAN] daftarkan.blade.php — ikon di kotak draf
  tidak sejajar dengan teksnya.** Terukur ulang sebelum dikerjakan, dan
  dugaannya meleset sedikit: yang tidak sejajar bukan tombolnya melainkan
  IKONnya — garis tengahnya 8px di atas garis tengah baris pertama kalimatnya,
  di 768 maupun 1470. Sebabnya `.dk-kotak` memakai `align-items: flex-start`
  dan kotak draf satu-satunya `.dk-kotak` yang memuat tombol sebaris; tombol itu
  membuat baris pertamanya 32px sementara ikonnya 16px. Delapan `.dk-kotak`
  lain tidak punya tombol dan tidak terkena, jadi aturan bersamanya TIDAK
  disentuh. Ikonnya dipindah ke dalam kalimatnya — bukan dicocokkan tingginya
  dengan tombol, angka begitu basi begitu tombolnya berganti ukuran. Terukur 0
  di 390, 768, dan 1470, termasuk saat kalimatnya membungkus dua baris di 390.
  Dijaga di `OrchaDaftarkanTataLetakTest`, diuji mutasi.

  Catatan aslinya:
  Ditemukan saat mengukur kartu 3, TIDAK dikerjakan sekarang karena
  tidak ada hubungannya dengan angka uang dan sudah ada sejak kotak itu dibuat.
  Munculkan: `node tests/browser/ukur.mjs <url> 1470 … periksa-rapi.js 900` pada
  layar Daftarkan Rombongan dengan draf tersimpan. Terjadi: `tombolTakSeragam=1`
  — `span.d-flex` di dalam `.dk-kotak.is-awas` tinggi 32px sementara saudaranya
  22px, selisih atas 6px. Seharusnya: keduanya sejajar pada garis dasar yang
  sama. Rugi: cuma kurang rapi — tidak menyentuh uang maupun data. Terukur sama
  di 390 dan 1470; 768 bersih karena kotaknya membungkus.

- **[RINGAN] pembagian/index.blade.php — kartu nama masih berpetak putih saat
  rombongannya kecil.** Ditemukan saat menutup lubang di rak Peserta & Tempat
  Duduk; dikerjakan SEBAGIAN lalu dihentikan, karena sisanya tidak bisa ditutup
  tanpa memindahkan isi antar-kartu.
  Munculkan: rak Peserta + Tempat Duduk, 6 peserta pada bus 44 kursi, di 1600px.
  Terjadi: sesudah daftar namanya dibuat mengisi kartu (dari 530px/574px turun
  jadi 404px/385px), masih tersisa ~385px area kosong di bawah enam baris nama —
  karena yang menentukan tinggi kartu itu petak kursinya, dan 44 kursi selalu
  11 baris berapa pun jumlah pesertanya. Petak kursinya sendiri, sesudah
  dilebarkan sampai 132px dan dipusatkan, menyisakan ~128px di kiri dan kanan.
  Seharusnya: kolom kiri diisi sesuatu yang memang milik alur ini. Calon yang
  paling masuk akal sudah ada di layarnya: PAPAN KAMAR, yang kini kartu k-12
  tersendiri di bawah rak. Judul kartu namanya sendiri sudah menjanjikannya —
  "Ketuk satu nama, lalu ketuk kursi ATAU KAMARNYA di bawah" — jadi menaruh
  papan kamar di bawah daftar nama menyatukan kedua sasaran ketuk dengan
  namanya, bukan menambah benda baru.
  Rugi: cuma kurang rapi. Tidak menyentuh uang maupun data.
  Yang sudah DICOBA dan ditolak, supaya tidak diulang: (a) lorong petak dibuat
  menyerap sisa lebar — terpotret, petaknya terbaca sebagai dua bus
  berdampingan; (b) kursi dibiarkan melar tanpa atap — 196px di atas tinggi
  54px, ubinnya terbaca sebagai baris tabel.

- **[RINGAN] `ArtikelAdminTest > simpan menyertakan tag, teks…` GOYAH di suite
  penuh.** Merah sekali pada 13 Des 2026, hijau pada putaran berikutnya dengan
  perintah yang sama, dan hijau sendirian (`pest tests/Feature/ArtikelAdminTest.php`
  → 119 passed). Jadi urutan suite, bukan berkasnya. Tidak dikerjakan sekarang:
  tidak ada hubungannya dengan pekerjaan yang sedang berjalan. Rugi: uji goyah
  mengajari orang mengabaikan merah — itu kerugian sebenarnya, bukan uji ini.

- **`OrchaDaftarkanRombongan::langkah()` sekarang hanya dipanggil UJI.** Pilnya
  dulu berjajar di kepala layar Daftarkan Rombongan; pemilik proyek membacanya
  sebagai deretan tab ("itu button atau apa?") lalu memutuskan penandanya tidak
  penting, dan pil yang terbaca sebagai navigasi padahal bukan lebih merugikan
  daripada tidak ada penanda. Metodenya ditahan, bukan ikut dihapus: ia
  menyalin PERSIS syarat yang akan menolak penyimpanan, dan
  `OrchaRombonganLengkapTest` memakainya untuk menangkap kalau syarat di
  `simpan()` berubah sendiri. Kalau suatu hari ia benar-benar dibuang, buang
  bersama ujinya — jangan sebelum ada yang menggantikan perbandingan itu.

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

- **[RINGAN] `TataKursi` (Orcha) mengganjal bangku belakang di UJUNG baris** —
  `['16','17','18','19', null, null]` — sedangkan baris biasa menaruh lorongnya
  di TENGAH. Akibatnya di lembar cetak kursi ketiga bangku belakang tergambar
  tepat di kolom lorong.
  Munculkan: cetak denah kursi untuk bus bertata 2-3 berbangku belakang dan
    lihat PDF-nya; tujuh angka kerapian tidak menyentuhnya (ini PDF, bukan layar).
  Terjadi:   di lemon barisnya kini DITANDAI "— Bangku belakang, tanpa lorong —"
    supaya kolomnya tidak terbaca sebagai posisi sungguhan.
  Seharusnya: ganjalnya ada di tempat lorongnya berada, jadi petaknya sejajar
    tanpa perlu kalimat penjelas.
  Rugi:      cuma kurang rapi — nomor kursinya tetap benar dan `PosisiKursi`
    tidak pernah mengklaim bangku belakang sebagai jendela maupun lorong. Tidak
    dikerjakan sekarang karena perbaikannya di Orcha dan menyentuh layar
    pembagian, bukan hanya lembar cetak.

- **[RINGAN] Pita kepala Orcha ditulis di DUA tempat** — `exports/partials/`
  `orcha-cetak-gaya.blade.php` (dipakai denah kursi, daftar kamar, lembar
  gabungan) dan salinan sebaris-demi-sebaris di dalam `orcha-manifest-pdf` serta
  `orcha-manifest-daftar-pdf`.
  Munculkan: ubah satu warna atau tinggi pita di partial gaya, lalu cetak
    manifes — manifesnya tidak ikut berubah.
  Terjadi:   aturan `.pita`, `.merek`, `.slogan`, `.garis-emas`, `.kop-luar`,
    dan `@page { margin: 80px 0 56px }` ada di tiga berkas. Saat kop tetap
    dipasang, ketiganya harus disunting satu per satu.
  Seharusnya: kedua manifes memakai `orcha-cetak-gaya` + `orcha-cetak-kop`
    yang sama, seperti tiga lembar cetak rombongan.
  Rugi:      cuma kurang rapi — tidak ada yang salah di kertas hari ini, dan
    `KopPdfBerulangTest` mencetak kelimanya sungguhan jadi salah satu yang
    tertinggal akan memerah. Tidak dikerjakan sekarang karena menyatukannya
    berarti memindahkan ~90 baris CSS manifes ke partial bersama, dan itu
    pekerjaan tersendiri yang menyentuh lembar yang sedang dipakai.

- **[RINGAN] Nilai kanan pita kaki Orcha duduk tepat di tepi kertas** —
  garis dasarnya terukur 1121,9px pada kertas setinggi 1122,5px.
  Munculkan: cetak denah kursi/manifes untuk rombongan yang namanya memuat
    huruf berekor bawah, mis. "Gunung Bromo Sunrise Jeep".
  Terjadi:   ekor huruf g/j/y pada nama rombongan terpotong tepi bawah kertas.
    Nama tanpa huruf berekor (dan nama berhuruf besar semua) tidak terlihat
    bermasalah, jadi cacatnya muncul hanya untuk sebagian rombongan.
  Seharusnya: pita kaki menyisakan ruang turun ±4px, atau padding bawahnya
    ditambah.
  Rugi:      cuma kurang rapi. BUKAN kemunduran dari pekerjaan kop/nomor
    halaman: tepi bawah lembar ini tidak disentuh — `@page` margin bawah 56px
    dan `.kaki-luar { bottom: -56px }` keduanya sama seperti sebelumnya, jadi
    letak pitanya terhadap tepi kertas tidak berubah. Ditemukan saat mengukur
    letak nomor halaman, bukan dilaporkan pengguna.

- **[RINGAN] Warna nomor halaman tidak dijaga satu uji pun** —
  `KopPdfBerulangTest` membaca TEKS tiap halaman, bukan warnanya.
  Munculkan: mutasi — di `PdfBernomorHalaman::aturanNomorHalaman()`, buat
    lengan `'warna' => …` mengabaikan nilai metanya (`'warna' => null`), lalu
    `php artisan view:clear && php artisan test --filter=KopPdfBerulang`.
  Terjadi:   6 lulus (865 pernyataan). Padahal nomor halaman lembar Orcha
    kembali ke abu-abu `#64748b` dan dicetak di ATAS pita kaki biru tua —
    hampir tidak terbaca. `<meta name="nomor-halaman" content="warna:…">`
    jadi setelan yang bisa dilanggar tanpa satu uji pun memerah.
  Seharusnya: `TeksPdf` juga membaca operator warna isi (`rg`/`g`) yang
    mendahului `BT` tiap potongan teks, dan uji Orcha menuntut nomornya
    BUKAN warna bawaan.
  Rugi:      cuma kurang rapi — dan hanya kalau ada yang menyentuh berkas itu;
    warnanya hari ini sudah benar dan sudah dilihat di PNG (nomor biru muda
    di tengah pita). Tidak dikerjakan sekarang karena membaca warna berarti
    melacak keadaan grafis dompdf (warna berlaku sampai diganti), itu
    pekerjaan tersendiri.

- **[SEDANG] Bilah perbuatan bersama diduga meluber di 390px, di layar SELAIN
  Absensi Hari H** — `.orcha-bilah-isi` menaruh dua tombol sebaris di bawah
  768px sementara `.dsb-tombol` memakai `white-space: nowrap`.
  Munculkan: di 390px, Absensi Hari H TERUKUR meluber 7px pada tombol
    "Daftar Pendaftaran" dan "Bagi Kursi & Kamar" (kotak 140px, isi 145px) —
    dan luberannya menindih tombol sebelahnya, bukan turun baris. Layar Bagi
    Kursi & Kamar serta Detail Pendaftaran memakai bilah, kelas tombol, dan
    label "Daftar Pendaftaran" yang SAMA PERSIS.
  Terjadi:   belum diketahui. Percobaan mengukurnya memakai tangkapan layar
    Pembagian dari putaran sebelumnya GAGAL — `ukur.mjs` menandainya
    `TIDAK SAH` karena stylesheet-nya menunjuk `file://`, jadi angkanya tidak
    dipakai. Jadi ini DUGAAN dari CSS bersamanya, bukan cacat yang terbukti.
  Seharusnya: diukur dengan tangkapan Pembagian yang sah; kalau benar meluber,
    perbaikannya di partial bersama (`partials/gaya`), bukan per layar.
  Rugi:      tulisan dua tombol bertabrakan di ponsel — salah-tekan pada layar
    yang tombolnya mencetak berkas dan membuka layar lain. Absensi Hari H
    sendiri sudah dibetulkan (satu tombol per baris di bawah 576px); yang
    tersisa layar lainnya.

- **[RINGAN] `OrchaDashboardTest > sambungan belum disetel tidak membuat
  halaman gagal` kadang merah di suite penuh, hijau sendirian** —
  bergantung urutan, bukan pada kodenya.
  Munculkan: `php artisan test` beberapa kali. Terukur pada berkas SEBELUM
    pekerjaan kop/absensi apa pun: 8, 8, lalu 7 kegagalan dari tiga kali
    jalan; `php artisan test --filter=OrchaDashboard` sendirian 270 lulus.
  Terjadi:   `Http::assertNothingSent()` sesekali menemukan panggilan yang
    dikirim — diduga sisa cache/konfigurasi dari berkas uji yang berjalan
    sebelumnya, tetapi sebabnya BELUM dilacak.
  Seharusnya: ujinya berdiri sendiri — kosongkan cache yang dipakainya di
    `beforeEach`, atau nyatakan ketergantungannya.
  Rugi:      cuma membuat "hijau" sulit dibaca: orang berikutnya akan ragu
    apakah merahnya pekerjaannya sendiri. BUKAN kemunduran dari pekerjaan
    ini — sudah diukur ada sebelumnya.

- **[RINGAN] `KopPdfBerulangTest` merah pada jalan PERTAMA sesudah
  `view:clear`, hijau pada jalan berikutnya** — dan uji yang merah
  berpindah-pindah.
  Munculkan: `php artisan view:clear && php artisan test --filter=KopPdfBerulang`,
    lalu ulangi tanpa membersihkan lagi.
  Terjadi:   jalan pertama 1–2 uji merah dengan pesan yang berbeda tiap kali
    ("lembar kop-saja tidak menghasilkan halaman", atau kop hilang di satu
    lembar); jalan berikutnya 6 lulus, 865 pernyataan, berkali-kali. Terukur
    sama persis pada berkas manifes yang BELUM diubah (3 kali jalan, 1 merah
    terus) — jadi ini perilaku ujinya, bukan kode yang diuji.
  Seharusnya: uji yang hasilnya bergantung pada hangat-dinginnya cache Blade
    tidak bisa dipercaya. Kemungkinan harness-nya membaca sumber view lalu
    merendernya lewat `Blade::render`, sementara `@once` di partial bersama
    berperilaku beda saat kompilasi pertama.
  Rugi:      BERBAHAYA sebagai alat ukur, bukan sebagai cacat produk: dua
    kali dalam satu sesi merahnya sempat disangka kemunduran dari pekerjaan
    yang sedang berjalan, dan sekali hampir membuat perbaikan yang benar
    dibatalkan. Kertasnya sendiri tidak terpengaruh.

- **[RINGAN] `kartu-tab-gaya.blade.php:108` — jalur geser ber-snap diberi
  padding tanpa `scroll-padding-left`, di SEMUA layar yang memakainya.**
  Munculkan: buka layar mana pun yang memuat `kartu-tab-gaya` di lebar
    ponsel; `.pt-kartu-deret` memakai `padding: 0 12px 2px` bersama
    `scroll-snap-type: x mandatory` tanpa `scroll-padding-left` yang
    sepadan.
  Terjadi:   snap mengabaikan padding kirinya, jadi jalur itu bisa menggeser
    sendiri saat dimuat dan kartu pertama menempel tepi.
  Seharusnya: `scroll-padding-left: 12px` menyertai paddingnya, di
    partial bersamanya — bukan per layar.
  Rugi:      cuma kurang rapi, tidak ada data yang salah. Diperbaiki hanya
    untuk layar Pendaftaran Trip dalam rupa PWA (gerbang display-mode);
    partial bersamanya sengaja TIDAK disentuh dalam pekerjaan ini supaya
    puluhan layar lain tidak ikut berubah tanpa diukur satu per satu.

- **[RINGAN] Alat ukur: `Emulation.setEmulatedMedia` MENERIMA `display-mode`
  tanpa galat tetapi tidak memberlakukannya.**
  Munculkan: `Emulation.setEmulatedMedia` dengan
    `features: [{name:'display-mode', value:'standalone'}]` lewat CDP
    (Chrome 159), lalu `matchMedia('(display-mode: standalone)').matches`.
  Terjadi:   perintahnya membalas `{"result":{}}` — sukses — dan halamannya
    tetap melaporkan `false`. Dipanggil sebelum maupun sesudah
    `Page.navigate`, hasilnya sama.
  Seharusnya: pengukuran rupa PWA tidak boleh bersandar padanya. Dua jalan
    yang TERBUKTI jalan: (a) Chrome `--app=<url>` memberi standalone yang
    sungguhan — dibuktikan dengan halaman yang melaporkan dirinya sendiri
    lewat permintaan gambar yang terbaca di log server; (b) mengukur salinan
    halaman yang gerbang `display-mode`-nya dilepas, sehingga yang diukur
    ATURANNYA sementara gerbangnya dibuktikan terpisah. Cara (a) membuat
    `ukur.mjs` menggantung saat menyambung ke jendela mode aplikasi — belum
    ditelusuri.
  Rugi:      BERBAHAYA sebagai alat ukur: tanpa menyadarinya, rupa PWA
    terpotret SAMA PERSIS dengan website dan lolos sebagai "sudah diukur"
    padahal cabangnya tidak pernah tersentuh. Sudah hampir terjadi di sesi
    ini — ketahuan hanya karena tinggi kedua potret sama persis 3102px.

- **[RINGAN] `pendaftaran/index.blade.php` — isi laci "Unduh" ikut ditata
  letak walau lacinya TERTUTUP, dan yang menyembunyikannya cuma
  `overflow: hidden` milik `.dsb-hero`.**
  Munculkan: probe `scrollWidth`/perpotongan kotak di lebar 390px pada
    tampilan WEBSITE (bukan PWA) — `.pd-laci-judul` ("Untuk tour leader di
    lapangan", "Untuk kantor") melaporkan kotak 33..325 sementara
    pemotongnya 37..353.
  Terjadi:   `<details>` yang tertutup seharusnya tidak punya kotak sama
    sekali; di sini ia punya, berarti ada gaya yang menggantikan cara
    peramban menyembunyikannya. Tidak terlihat karena terpotong, bukan
    karena disembunyikan.
  Seharusnya: yang tertutup tidak ikut ditata letak. Kalau `.pd-laci-isi`
    memang diposisikan absolut, penyembunyiannya harus eksplisit.
  Rugi:      tidak ada yang salah di layar — tetapi penyembunyian yang
    bergantung pada `overflow` leluhur akan BOCOR begitu leluhur itu diberi
    `overflow: visible`, dan aturan semacam itu sudah ada satu di layar ini
    (`.dsb-hero:has(.pd-laci[open])`). Pre-existing, bukan dari pekerjaan
    rupa PWA — terukur sama persis pada tampilan website.

- **[RINGAN] `rab/master-harga.blade.php` — `div.mh-saring` tetap tersembunyi
  karena `x-cloak` tidak pernah dilepas (Alpine tidak menyalakannya).**
  Munculkan: `node ukur.mjs` atas layar Master Harga di 390px —
    `cloakTersisa=1`, penyebutnya `div.mh-saring`.
  Terjadi:   saringan lanjutannya tidak pernah muncul.
  Seharusnya: `x-data` pada elemen itu terbentuk, atau `x-cloak`-nya dilepas.
  Rugi:      satu saringan tidak bisa dipakai. PRE-EXISTING, bukan dari
    pekerjaan rupa PWA — terukur ANGKA YANG SAMA pada tangkapan tampilan
    website (gerbang tertutup), jadi bukan akibat gaya baru.

- **[SEDANG] Rupa PWA Orcha baru diukur pada 8 dari 35 layar ber-dsb.**
  Munculkan: `tests/browser` atas tangkapan Pendaftaran Trip, RAB, Vendor,
    Galeri, Master Harga, Pembayaran, Dashboard Orcha, dan Absensi Hari H —
    tujuh angka 0 di semuanya (kecuali Master Harga, lihat butir di atas).
  Terjadi:   dua puluh tujuh layar lain memakai gaya bersama yang sama
    tetapi belum pernah dirender di peramban. Bentuk yang paling mungkin
    bermasalah: layar BORANG (rab/borang, vendor/borang, paket-wisata/form)
    — isinya medan isian di dalam kartu, dan aturan "pembungkus daftar
    dibuat tembus" tidak menyentuhnya, tetapi sudut 24px dan bayangan
    mengambang belum pernah dilihat di sana.
  Seharusnya: tiap layar dilihat sekali di 390px sebelum dinyatakan rapi.
  Rugi:      tampilan, bukan data. Dicatat supaya tidak disangka sudah
    diperiksa seluruhnya.

- **[RINGAN] Pasangan `.hh-lekat` + `.hh-daftar` di Absensi Hari H belum
  pernah dilihat BERISI BARIS dalam rupa PWA.**
  Munculkan: layar itu dirender dengan rombongan tanpa peserta (fikstur
    Orcha untuk peserta mahal), jadi `.dsb-kartu:has(.dsb-tabel)` — aturan
    yang membuat pembungkus daftar tembus — tidak pernah menyala di sana.
  Terjadi:   keadaan kosongnya terukur bersih; keadaan berisinya belum.
  Seharusnya: dirender dengan beberapa peserta lalu diukur.
  Rugi:      tampilan. Bilahnya sendiri sudah dibulatkan penuh justru untuk
    keadaan berisi itu — tetapi perbaikannya belum dilihat mata.

- **[RINGAN] Penjaga kop PDF (`KopPdfBerulangTest`) GOYAH di suite penuh —
  lulus/gagal berganti-ganti, dan uji yang gagal bukan yang sama.**
  Munculkan: `php artisan test` berulang kali. Tercatat tiga nama berbeda
    pada jalan yang berbeda: "lima lembar cetak Orcha…", "lima lembar daftar
    berkop ungu…", "enam lembar berkop PT Asthana…". Sendirian
    (`--filter`) keempatnya lulus empat kali berturut-turut.
  Terjadi:   `TeksPdf::geometriPerHalaman()` menerima PDF tanpa halaman,
    lalu `expect($geoKop)->not->toBeEmpty()` merah. Sebabnya bukan tata
    letak: `cetakUjiKop()` merender 150 paragraf pengganjal lewat dompdf
    untuk SETIAP lembar, dan di jalan panjang render itu kehabisan sumber
    daya lalu mengembalikan dokumen kosong.
  Seharusnya: penjaga yang mengukur kop tidak boleh bergantung pada apakah
    dompdf sempat menyelesaikan 150 paragraf. Pengganjalnya cukup beberapa
    halaman, atau hasil render yang kosong dibedakan dari hasil render yang
    kopnya salah — sekarang keduanya merah dengan pesan yang sama.
  Rugi:      tidak ada data maupun uang. Yang rusak kepercayaan pada suite:
    merah yang bukan kemunduran mengajari orang mengabaikan merah.
  Catatan:   BUKAN kemunduran dari pekerjaan vendor. Terbukti merah juga di
    HEAD pada kombinasi `--filter=SelectCariOrchaTest|KopPdfBerulangTest|
    OrchaSewaTest` tanpa berkas uji baru sama sekali.

- **[RINGAN] Pil "Keadaan pemesanan" di layar Sewa digulir mendatar di 390px —
  empat dari tujuh pil tidak terlihat sampai ada yang menggesernya.**
  Munculkan: tangkapan 390px daftar Sewa Kendaraan (diukur 20 Des 2026).
    Terlihat hanya "Semua", "Baru masuk", dan separuh "Sudah dijawab".
  Terjadi:   jalurnya menggulir mendatar di dalam kartunya sendiri —
    `gulirMendatar` halaman tetap 0, jadi alat ukur TIDAK menangkapnya.
    Tidak ada potongan kartu berikutnya yang menyembul, sehingga tidak ada
    tanda bahwa jalurnya bisa digeser sama sekali.
  Seharusnya: membungkus ke baris berikutnya (flex-wrap), bukan menggulir.
    Pil yang harus dicari dengan menggeser sama saja dengan tidak ada — dan
    angka di sebelah namanya, yang justru isi utamanya, ikut hilang.
  Rugi:      tidak ada data maupun uang; admin ponsel kehilangan jalan cepat
    ke tab "Belum ada vendor" dan "Belum kembali", dua tab yang paling sering
    dipakai.
  Catatan:   pre-existing, bukan dari perapian baris tabel.
  SELESAI 20 Des 2026 — dikerjakan bersama "tabelnya jangan perlu digeser",
    karena keduanya cacat yang sama: sesuatu yang harus digeser dulu supaya
    terbaca. Deretnya kini petak auto-fill (bukan flex-wrap: pada flex baris
    terakhir yang isinya satu MELAR selebar kartu, dan "Batal" sendirian
    terbaca seperti pengumuman). Terukur di 360/390/480/640/767px: tujuh pil
    terlihat tujuh, geser 0, label tidak ada yang meluber. Kabut penanda
    "masih ada lagi ke kanan" ikut dibuang — ia mengakui masalahnya tanpa
    menyelesaikannya. Dijaga `GayaOrchaSampaiTest`.

---

[SEDANG] tests/Feature/KopPdfBerulangTest.php:164 — nomor halaman hilang dari
  halaman 1 `exports/artikel-pdf.blade.php`, BERSELANG-SELING
  Munculkan: `php artisan test` (seluruhnya) — tapi tidak selalu. Tiga kali
    dijalankan pada tiga keadaan pohon yang berbeda: merah, merah, lalu
    HIJAU tanpa satu pun sentuhan pada jalur PDF. Itu yang paling penting
    diketahui tentang cacat ini: ia tidak bisa dipanggil sesuka hati, jadi
    "sudah hijau" bukan bukti ia hilang.
  Terjadi:   "exports/artikel-pdf.blade.php: halaman 1 tidak menyebut
    \"Halaman 1 dari 3\"". Empat lembar lain di uji yang sama lulus; hanya
    yang kelima — yang dirender terakhir dalam satu proses — yang jatuh.
  Seharusnya: tiap halaman menyebut nomornya sendiri, berapa pun lembar yang
    sudah dirender sebelumnya dalam proses yang sama.
  Rugi:      tidak ada uang dan tidak ada data bocor. Yang rugi kepercayaan
    pada ujinya: penjaga yang merah tanpa sebab mengajari orang mengabaikan
    merah.
  Catatan:   PRE-EXISTING, dibuktikan — bukan diduga, dan BUKAN hanya karena
    ia pernah hijau. Klon terpisah pada
    `ff708398` (tanpa satu pun perubahan pengunggah/serah terima) gagal pada
    uji yang SAMA, bahkan saat berkasnya dijalankan sendirian. Ketiga berkas
    yang diubah putaran ini (`OrchaDashboardTest`, `OrchaSewaTest`,
    `serah-terima.blade.php`) berawalan "O" dan hanya dirender oleh uji "O",
    jadi semuanya jalan SESUDAH `KopPdf` — Pest mengurut berkas menurut
    abjad, tanpa `executionOrder` acak di `phpunit.xml`.
  Dugaan arah: dompdf mengganti `{PAGE_NUM}` per dokumen; kecurigaan jatuh
    pada keadaan yang terbawa antar-render dalam satu proses (cache metrik
    huruf / canvas yang dipakai ulang), bukan pada lembarnya. Sifatnya yang
    berselang-seling memperkuat itu — lembarnya tidak berubah antar-jalan,
    yang berubah keadaan prosesnya. BELUM dikejar.
  Langkah pertama kalau dikejar: jalankan berkasnya berulang-ulang
    (`for i in $(seq 20)`) untuk mendapat angka seberapa sering ia jatuh,
    SEBELUM menebak sebabnya. Cacat yang tidak bisa dipanggil tidak bisa
    dibuktikan sembuh.

---

[RINGAN] resources/views/.../penyewaan/serah-terima.blade.php — teks ajakan di
  isian "Bahan bakar" terpotong di 390px, tanpa tanda apa pun
  Munculkan: tangkapan lembar serah terima di 390px, lihat panel "Saat
    diserahkan". Tertulis "Mis. penul" — huruf terakhir terpotong di tengah.
  Terjadi:   placeholder lebih panjang daripada isiannya di kolom 6/6.
  Seharusnya: ajakan yang muat, atau isian yang lebar penuh di ponsel.
  Rugi:      tidak ada uang, tidak ada data. Kurang rapi, dan ajakan yang
    separuh terbaca lebih buruk daripada tidak ada ajakan.
  Catatan:   PRE-EXISTING, bukan dari pengisian otomatis waktu — kolom dan
    teks itu sudah begitu sebelumnya. Yang penting dicatat: probe
    `terpotong` TIDAK menangkapnya dan melaporkan 0. scrollWidth sebuah
    <input> tidak ikut membesar oleh placeholder, jadi seluruh placeholder
    yang kepanjangan lolos dari alat ukur ini — bukan cuma yang satu ini.
    Kalau probe-nya diperbaiki, periksa SEMUA layar sekaligus.

---

[SEDANG] uji di seluruh repo — tanggal keberangkatan DIKETIK di fixture, dan
  membusuk sendiri saat tanggalnya lewat
  Munculkan: `php artisan test` pada 2026-12-21. Tiga uji sisa kursi di
    `OrchaRombonganMinimInputTest` berubah tanpa satu baris kode pun disentuh;
    fixture-nya tertulis `'tanggal_berangkat' => '2026-12-20'`.
  Terjadi:   `belumBerangkat()` membuang keberangkatan yang lewat, daftarnya
    kosong, dua uji memerah — dan yang ketiga ("kuota yang tidak dibatasi")
    justru tetap HIJAU, karena daftar kosong juga menghasilkan null. Ia lolos
    hampa dan berhenti menguji apa pun, diam-diam.
  Seharusnya: tanggal diturunkan dari `now()`, bukan diketik.
  Rugi:      tidak ada uang. Yang hilang kepercayaan pada suite: merah yang
    bukan salah kode mengajari orang mengabaikan merah.
  Sudah dikerjakan: `OrchaRombonganMinimInputTest` saja — fixture-nya sekarang
    `now()->addMonthNoOverflow()`, dan uji "kuota tidak dibatasi" menegaskan
    keberangkatannya memang terbaca (`assertSet('keberangkatanId', '77')`).
  BELUM: `grep -rn "202[5-9]-[01][0-9]-[0-3][0-9]" tests/` masih memberi
    puluhan tanggal mati di `OrchaDashboardTest`, `OrchaKeuanganTripTest`,
    `OrchaKartuPemesanRapiTest`. Semuanya sudah lewat dan tidak melewati
    saringan `belumBerangkat()`, jadi belum menggigit — tetapi yang berikutnya
    menggigit akan menggigit dengan cara yang sama persis.

---

[SEDANG] app/Livewire/Pages/Admin/Orcha/Concerns/MemanggilOrcha.php:204 —
  Orcha yang tidak terjangkau membuat kotak pilih WAJIB jadi kosong, tanpa
  satu kata pun
  Munculkan: borang "Catat pembayaran" di Detail Sewa dengan `/rujukan`
    menjawab kosong. Kotak "Jenis" tergambar kosong — tidak ada satu opsi pun.
  Terjadi:   medannya `required`, berbintang merah, dan tidak bisa diisi.
    Admin melihat borang yang menolak disimpan tanpa alasan yang terbaca.
  Seharusnya: kalau rujukannya tidak sampai, katakan — bukan menggambar
    pemilih kosong yang terbaca sebagai layar rusak.
  Rugi:      alur macet. Pembayaran nyata tidak tercatat selama Orcha mati,
    dan yang tidak tercatat saat itu jarang dicatat belakangan.
  Catatan:   BUKAN cacat layar sewa saja — `rujukan()` dipakai seluruh admin
    Orcha, jadi layar trip terkena hal yang sama. Diperbaiki di satu tempat.

## Alat ukur: tabel yang terpotong di dalam pembungkusnya lolos dari tujuh angka

[SEDANG] tests/browser/periksa-rapi.js — tabel yang lebih lebar daripada kartunya
tergulir di dalam `.dsb-tabel-bungkus`/`.table-responsive`, bukan melebarkan halaman.
  Munculkan: layar Kenapa Sewa Batal sebelum `.rb-rekap .dsb-tabel { min-width: 0 }` —
             `.dsb-tabel` memaksa 720px di kartu selebar ±390px.
  Terjadi:   `gulirMendatar=tidak` dan ketujuh angka nol, padahal kolom "Jumlah"
             tidak terlihat sama sekali di 1440px. Ketahuan dari PNG-nya.
  Seharusnya: probe `scrollWidth > clientWidth` untuk tiap pembungkus gulung yang
             isinya tabel, dilaporkan sebagai angka kedelapan.
  Rugi:      tampilan — tetapi kolom angka yang hilang dibaca sebagai "tidak ada
             datanya", dan itu keputusan yang salah dari data yang benar.

  MENGGIGIT LAGI, 21 Des 2026, dan kali ini yang menemukannya pemilik proyek.
  Daftar penyewaan menggulir 98px di 1440px — kolom centang mendapat lantai 280px
  milik kolom Penyewa — sementara ketujuh angka melaporkan BERSIH di 390/768/1440.
  Dua ambang @container juga sudah lebih rendah daripada kebutuhannya tanpa satu pun
  uji merah. Semuanya baru terlihat sesudah lebar tiap kolom diukur satu-satu.

  Sampai angka kedelapan itu ada, PAKAI `tests/browser/periksa-kolom.js` (sudah ada
  di repo ini) untuk setiap layar yang punya tabel, dan di lebih dari tiga lebar —
  kartu di layar admin MENYUSUT saat layar melebar, jadi lebar yang bermasalah
  jarang yang bulat:

      node tests/browser/ukur.mjs <url> 1600 /tmp/a.png tests/browser/periksa-kolom.js 900

  `gulirTabel` harus 0. Tujuh angka nol TIDAK menjawab pertanyaan ini.

## Alat ukur: kolom yang BERISI tapi tidak pernah terisi penuh juga lolos

[SEDANG] tests/browser/periksa-rapi.js — `wadahKosong` menandai wadah yang tidak
berisi apa pun, jadi kolom yang berisi satu kotak centang selebar 159px di dalam
kolom 285px lolos sebagai bersih.
  Munculkan: borang Catat Sewa Kendaraan sebelum bilah Sopir dibuat —
             `node tests/browser/ukur.mjs <url> 1440 /tmp/a.png tests/browser/periksa-lubang.js 900`
  Terjadi:   ketujuh angka BERSIH di 390/768/1440, padahal ada 126–172px hampa
             di sebelah "Perjalanan luar kota" di ketiganya.
  Seharusnya: angka kesembilan — lebar kolom dikurangi lebar yang benar-benar
             dipakai keturunannya, dilaporkan per kolom.
  Rugi:      tampilan. Tetapi inilah persis yang dibaca pemilik proyek sebagai
             "banyak yang kosong", dan tujuh angka nol membuatnya terbantahkan
             dengan angka yang salah.

  Sampai angka itu ada, PAKAI `tests/browser/periksa-lubang.js` (sudah ada di repo
  ini) untuk setiap layar yang borangnya berisi kotak centang, tombol, atau lencana
  di dalam kolom grid — isian width:100% menutup lubangnya sendiri dan tidak pernah
  dilaporkan, jadi yang muncul hanya yang benar-benar hampa.

      node tests/browser/ukur.mjs <url> 1440 /tmp/a.png tests/browser/periksa-lubang.js 900

  `jumlahLubang` harus 0.

## Panel perkiraan tidak membedakan Orcha MATI dari Orcha yang ketinggalan

[SEDANG] resources/views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php —
kalimat cadangan panel perkiraan menyebut dua sebab ("unitnya tidak bertarif" atau
"Orcha sedang tidak terjangkau"), padahal ada sebab ketiga yang terjadi sungguhan:
Orcha MENJAWAB, tetapi tidak mengenal permintaannya.
  Munculkan: arahkan ORCHA_API_URL ke Orcha yang belum punya rute cek-bentrok, lalu
             buka borang catat sewa. Terbukti 21 Des 2026 — salinan lokal di
             htdocs/ tertinggal 11 komit dan membalas 404.
  Terjadi:   panel berbunyi "Orcha sedang tidak terjangkau" padahal servernya hidup
             dan menjawab seluruh permintaan lain dengan baik.
  Seharusnya: 404/422 dibedakan dari sambungan yang gagal. Yang pertama berarti
             server itu belum dipasangi versinya — tindakan yang dibutuhkan deploy,
             bukan menunggu.
  Rugi:      waktu. Sebab yang salah mengirim orang mencari masalah jaringan yang
             tidak pernah ada; sudah sekali memakan satu putaran bolak-balik dengan
             pemilik proyek.
  Catatan:   rescue(..., null, false) di OrchaSewaBaru::periksaBentrok() menelan
             SEMUA kegagalan dan itu disengaja — borang tidak boleh mati karena panel
             tambahan. Yang perlu ditambah bukan lemparannya, melainkan keterangan
             yang ikut disimpan saat ditelan.

## Catat Sewa: yang SENGAJA tidak disamakan dengan borang publik

Borang catat sewa kini selengkap borang publik untuk hal yang menentukan — medan yang
sama, perkiraan biaya berikut rinciannya, tenggat kembali, dan aturan "luar kota hanya
harian". Dua hal di borang publik TIDAK dibawa, dan masing-masing ada alasannya:

- **Pencarian titik jemput lewat peta** (usulan alamat + jarak rute). Angkanya tidak
  pernah mengubah biaya — tarif dihitung per hari, bukan per kilometer — sementara
  admin mengetik alamat yang sedang DISEBUTKAN penyewa lewat telepon, dan daftar usulan
  yang muncul di tengah pengetikan justru menghalanginya. Kalau nanti dibutuhkan:
  `cariTitik()`/`pilihTitik()` di borang publik sudah jadi, tinggal dipanggil.
- **Kotak "setuju syarat"**. Itu persetujuan penyewa, dan admin tidak bisa
  menyetujuinya mewakili orang lain. Mencentangnya di layar admin akan merekam
  persetujuan yang tidak pernah diberikan.

Yang belum ada dan memang layak menyusul: tombol "Catat sewa unit ini" di layar armada
lemon, yang membuka borang ini dengan `?unit=<id>` — pintunya sudah dibuka di
`OrchaSewaBaru::mount()`, belum ada yang memakainya.

## Borang UBAH pesanan menawarkan satuan tanpa memeriksa tarif unitnya

[RINGAN] resources/views/livewire/pages/admin/orcha/penyewaan/detail.blade.php:784 —
kotak Satuan di borang ubah memuat ketiga satuan sewa apa adanya, tanpa membuang yang
tidak bertarif pada unit itu.
  Munculkan: buka borang ubah pada pesanan bus yang harga_per_jam-nya kosong;
             "Per jam" tetap ditawarkan.
  Terjadi:   Orcha membalas 422 "Unit ini tidak disewakan dengan satuan jam."
             sesudah Simpan ditekan.
  Seharusnya: disaring seperti di borang catat sewa — lihat
             OrchaSewaBaru::satuanTersedia().
  Rugi:      alur tertahan satu putaran. TIDAK ada uang yang salah, dan pesannya
             sudah menyebutkan sebabnya dengan jelas — itu sebabnya ditunda, bukan
             dikerjakan sekarang.
  Catatan:   borang ubah tidak memegang daftar armada (detail pesanan cuma membawa
             satu unit), jadi penyaringnya butuh satu panggilan /kendaraan lagi atau
             tarif unit ikut disertakan di /penyewaan/{id}. Yang kedua lebih murah.

## Rekap pembatalan sewa: yang sengaja BELUM dibangun

- Ekspor CSV/PDF rekapnya. Endpoint `/penyewaan/rekap-pembatalan` sudah mengembalikan
  angkanya; yang belum ada hanya tombol unduhnya. Ditunda karena layar ini dipakai
  untuk MELIHAT pola, bukan untuk dilampirkan ke mana-mana — dan ekspor yang tidak
  pernah dibuka tetap harus dirawat.
- Daftar pesanan batal satu per satu. Sudah ada di layar Penyewaan dengan saringan
  status; layar rekap menjawab "kenapa", bukan "yang mana".

## Bilah "pilih banyak" di daftar sewa belum terukur di peramban

[RINGAN] resources/views/livewire/pages/admin/orcha/penyewaan/index.blade.php — bilah
massal muncul hanya sesudah ada baris yang dicentang, jadi tidak ada URL yang
merendernya.
  Munculkan: PRATINJAU=1 lalu coba tukar badan komponen daftar, seperti yang dipakai
             panel pembatalan.
  Terjadi:   isi komponen daftar BERBEDA antara Livewire::test() dan GET halaman
             sungguhan — paginasinya menulis URL permintaan — jadi potongannya tidak
             pernah ketemu dan pratinjaunya gagal ditulis.
  Seharusnya: tata letaknya terukur di 390/768/1440 seperti layar sewa lainnya.
  Rugi:      tampilan saja. Bilahnya flex-wrap dengan aturan 575.98px, jadi risikonya
             kecil — tetapi JANGAN menyatakannya "rapi" sampai terukur.

## Batas berkas pratinjau yang badan komponennya ditukar

[CATATAN] tests/Feature/PratinjauSewaBayarTest.php — sdTukarKomponen() mempertahankan
tag akar halaman, jadi wire:snapshot di situ tetap keadaan TERTUTUP. Di peramban,
Livewire mengikat wire:model lalu MENGOSONGKAN tiap medan yang menurut snapshot itu
kosong.
  Akibatnya: berkas sewa-batal.html dan sewa-tautan.html sah dipakai mengukur TATA
             LETAK, dan TIDAK sah dipakai menjawab "apakah medan ini tergambar terisi".
  Untuk pertanyaan itu: pakai halaman sungguhan, seperti ?ubah=1 dan ?bayar=1.
  Sudah menggigit sekali: borang ubah tergambar KOSONG di tangkapan 1440px padahal
  berkasnya berisi value="Budi Santoso", dan ketujuh angka tetap nol karena kotaknya
  memang ada, cuma hampa.

## Baris batal: pensil dan tanda "tidak ada tindakan" — SELESAI 21 Des 2026

[SELESAI] Pesanan BATAL tidak lagi bisa diubah, dan sel Aksi-nya berisi `—` sendirian.
Dikerjakan tiga lapis, karena dua lapis teratas cuma mencegah salah-tekan:
  1. daftar: pensil tidak terbit di baris batal;
  2. detail: tombol "Ubah pesanan" tidak terbit, dan pintu `?ubah=1` menolak —
     `bukaFormulirUbah()` maupun `simpanUbah()` memeriksa `bisaDiubah()`;
  3. orcha: `PATCH /penyewaan/{id}` membalas 422 untuk pesanan batal, dan baris itu
     tidak tersentuh sama sekali (alasan & catatan pembatalannya tetap utuh).
  Kenapa: catatan pesanan batal adalah BUKTINYA — layar "Kenapa Sewa Batal" dan rekap
  vendor membacanya. Bukti yang masih bisa ditulis ulang bukan bukti.
  SENGAJA tidak dibangun: "buka kembali pesanan batal". Pembatalan tetap satu arah;
  penyewa yang berubah pikiran dicatat sebagai pesanan BARU, kalau tidak satu baris
  mewakili dua kesepakatan dan rekap pembatalan kehilangan satu kejadian.
  Mutasi: 6/6 mati (2 orcha, 4 lemon).

## Bantu bayar di Catat Sewa — SELESAI 21 Des 2026

[SELESAI] Sesudah Simpan, kartu "Penyewaan tercatat" menawarkan dua jalur bayar:
transfer bank (Bank Mandiri a.n. PT ASTHANA CIPTA MANDIRI) dan DOKU dengan pilihan
lanjutan VA/QRIS. Pilihan VA/QRIS ikut ditambahkan ke halaman DETAIL, supaya dua layar
yang menagih hal yang sama tidak menyimpang diam-diam.
  Nomor rekeningnya ada di SATU tempat: `config('orcha.pembayaran.rekening_admin')` di
  Orcha, dikirim lewat `/rujukan` yang berkunci + berdaftar-IP. Ia SENGAJA terpisah dari
  `pembayaran.rekening` yang dibaca halaman publik Ketentuan Pembayaran dan tetap KOSONG
  — nomor yang terpampang gampang disalin penipu untuk halaman tiruan. Dijaga dua arah
  oleh `RekeningAdminTest` (ada di rujukan; TIDAK ada di halaman publik).
  Nama penerima tidak ditulis dua kali: `rekening_admin.atas_nama` null, lemon
  menurunkannya dari `pembayaran.atas_nama` yang juga dipakai kwitansi dan surel tagihan.
  Mutasi: 9/9 mati (7 sewa-baru, 2 detail).
  Panel transfer disusun ulang 22 Des 2026 atas permintaan pemilik proyek ("rapi,
  menarik, clean, jangan ada space kosong"). Bentuk pertamanya menumpuk BANK / NOMOR
  REKENING / ATAS NAMA sebagai baris selebar panel; terukur dengan sisa-kanan.js
  (mengukur TINTA lewat Range, bukan kotak elemen) sisa putih di kanan baris rekening
  401px di 1280 dan 722px di 1440. Sekarang dua lajur — slip rekening 19rem di kiri,
  keterangan + tombol WhatsApp di kanan — dan bingkai luar .sw-bantu-panel dilepas dari
  jalur transfer supaya tidak ada bingkai bersarang. Sesudahnya sisa putih .sw-rek 0px
  di 390/768/1280/1440, tujuh angka BERSIH di keempat lebar, mutasi 4/4 mati.
  SENGAJA tidak dibangun: mencatat uang masuk di layar ini — uangnya belum masuk, dan
  pencatatannya tetap di halaman rincian; dan mengunci penyewa pada satu cara bayar —
  tagihan DOKU yang dibuatkan tidak membatalkan transfer yang terlanjur dikirim.

## Uang muka 30% & cicilan untuk sewa — SELESAI 22 Des 2026

Permintaan pemilik proyek: "untuk pembayaran yang dibantu admin saat memilih transfer
atau lewat DOKU, DP dibuat sama seperti pendaftaran trip yaitu 30%; dan bisa dibuat
cicilan juga, minimal total 1 juta baru bisa cicilan".

[SELESAI] Kedua angkanya SUDAH ADA di Orcha dan tidak ditulis ulang:
`orcha.pembayaran.dp_persen` (30, dipakai pendaftaran maupun penyewaan lewat
`TagihanPesanan::persenDp()`) dan `orcha.pembayaran.angsuran.tangga` (sejuta → 3 termin,
sepuluh juta → 5, sejak 28 Nov 2026). `RencanaAngsuran` pun sudah menerima
`PenyewaanKendaraan` sejak lama. Yang kurang JALANNYA, bukan aturannya.

Orcha: `GET/POST/DELETE /penyewaan/{id}/angsuran`, memakai `AngsuranController` yang
SAMA — pintunya metode terpisah (`showSewa`/`storeSewa`/`destroySewa`) yang
mendelegasikan ke badan bersama, karena pengikatan model implisit tidak bisa
menyelesaikan tipe gabungan. 11 uji di `ApiAngsuranSewaTest`, termasuk perbatasan
ambang (tepat sejuta boleh, serupiah di bawahnya tidak).

Dua cacat nyata ikut ketahuan begitu jalurnya dibuka — keduanya tidak pernah merah
karena tidak satu pun rencana angsuran sewa pernah terbit:
- `RencanaAngsuran::terbitkan()` menyimpan `$pesanan->omzet`, atribut yang TIDAK ADA
  pada `PenyewaanKendaraan` → galat mentah SQLSTATE[23000] (`tbl_angsuran.total` NOT
  NULL). Sekarang dari `TagihanPesanan::untuk()['total']`.
- Tenggat pelunasan sewa dipotong 5 hari seperti trip, padahal
  `orcha.pembayaran.pelunasan_sewa_kendaraan` menyebutnya "saat unit diserahkan".

lemon: blok "Yang ditagih sekarang" dipindah ke ATAS kedua jalur (transfer & DOKU) —
pertanyaannya sama untuk keduanya, dan ditanyakan di dalam masing-masing panel, admin
yang berpindah jalur kehilangan jawabannya. Nominalnya DISEBUT angkanya, bukan cuma
istilahnya. Pilihan "Cicilan" hanya terbit kalau Orcha mengizinkan; kalau tidak,
ALASANNYA dari Orcha ditampilkan. Jadwalnya terlihat sebelum rencananya dibuat.
Halaman detail mendapat yang sama, plus pembatalan rencana lewat SweetAlert
(`pcek-konfirmasi`). `dokuHidup()`, `metodeDoku()`, `tanggalTerbaca()` dan
`tanggalSaja()` hidup di trait `MemanggilOrcha` — satu tempat untuk kedua layar.

Terukur: tujuh angka BERSIH + 0 lubang di 390/768/1280 (dan 1440 untuk Catat Sewa) pada
`sewa-tuntas-transfer`, `sewa-tuntas-doku`, `sewa-tuntas-cicilan`, `sewa-cicilan`.
Dua cacat yang HANYA terlihat di PNG, tidak tersentuh tujuh angka:
- kotak "Nominalnya" berisi satu tanda pisah saat cicilan belum berencana → diganti
  kalimat yang menyebut langkah yang kurang
- pilihan "2×" dan "3×" sama-sama berbunyi "mulai Rp 1.500.000" (termin pertama selalu
  uang muka) → yang disebut sekarang cicilan SESUDAH uang muka

SENGAJA tidak dibangun: mengubah persen DP per pesanan (tetap dari config Orcha), dan
nominal termin bebas (jumlahnya dipilih dari yang diizinkan, bukan diketik).

[SELESAI 22 Des 2026] Jarak minimal antar termin dulu 14 hari untuk kedua jenis pesanan
(`angsuran.jarak_hari`), dan tenggat sewa = hari unit diserahkan. Akibatnya cicilan sewa
praktis hanya tersedia untuk pesanan yang mulainya ≥ 29 hari lagi (3 termin) atau ≥ 15
hari (2 termin) — padahal sewa kendaraan paling sering dipesan beberapa hari di muka:
aturan yang ada di kertas tetapi hampir tidak pernah bisa dipakai siapa pun.

Pemilik proyek memutuskan jaraknya dipisah. Orcha sekarang punya
`orcha.pembayaran.angsuran.jarak_hari_sewa` = **7**; trip tetap 14. Yang dipisah HANYA
jaraknya — tangga harganya tetap satu untuk keduanya, dan `RencanaAngsuran::jarakHari()`
satu-satunya yang memilih. Pesan penolakan ikut bertanya ke sana, karena sebelumnya ia
membaca kunci trip langsung dan sewa yang ditolak tetap berbunyi "minimal 14 hari" —
admin menunda pesanan seminggu lebih lama daripada perlu.

Sekarang terbuka untuk sewa yang mulainya ≥ 8 hari lagi (2 termin) dan ≥ 15 hari (3
termin). Lemon tidak berubah sama sekali: ia tidak pernah menuliskan angka jaraknya,
boleh/tidaknya dan alasannya datang dari `/penyewaan/{id}/angsuran`.

Satu uji lama ikut diperbaiki, dan ini yang paling mudah terlewat: penjaga "tenggat sewa
saat unit diserahkan" memakai perbatasan 29 hari, yang hanya menggigit pada jarak 14.
Dengan jarak 7 ia tetap HIJAU sambil berhenti membuktikan apa pun — perbatasannya
dipindah ke 15 hari. Mutasi 4/4 mati (jarak dikembalikan ke 14, `jarakHari()` dibuat
abai jenis pesanan, pesan tolak membaca config trip, tenggat sewa dipotong 5 hari lagi).

## Vendor sewa disendirikan, dan pilihan vendor per pesanan — SELESAI 22 Des 2026

Dua permintaan pemilik proyek, dan yang kedua tidak bisa dikerjakan tanpa yang pertama.

**"Untuk vendor dll antara trip dengan sewa kendaraan sendirikan saja jangan digabungkan."**
Vendor sewa kini `tbl_vendor_sewa` di Orcha, terpisah dari `tbl_vendor` milik RAB. Ketiga
kolom `vendor_id` jalur sewa — `cars`, `tbl_penyewaan_kendaraan`, `tbl_penawaran_sewa` —
ikut pindah; separuh pemisahan bukan pemisahan. Rekam jejak sewa dan belanja sewa yang
dulu menumpang halaman vendor RAB ikut pindah ke `/vendor-sewa`.

Dikerjakan sekarang karena sekarang paling murah: nol unit bervendor, nol penawaran, satu
pesanan bervendor, satu baris di `tbl_vendor`. Pemisahan yang ditunda sampai datanya
banyak adalah pemisahan yang tidak pernah terjadi.

**"Misal cust sewa Xpander Ultimate. Di vendor A tidak ada tapi vendor B dan C ada, maka
ditampilkan langsung vendor B dan C serta harganya."** Pertanyaan itu tidak punya tempat
untuk ditulis sebelum ini: `cars` adalah katalog JUAL, satu baris per model, `vendor_id`-nya
menyimpan paling banyak SATU pemasok. Menambah baris `cars` per vendor ditolak — situs
publik membaca tabel yang sama, dan Xpander akan muncul tiga kali kepada pelanggan. Jadi
`tbl_harga_vendor_sewa`: satu baris per (vendor, unit).

Dua sumber, dan bedanya dinyatakan terang karena yang satu boleh dipakai memutuskan dan
yang satu tidak. TERDAFTAR: modal dan untung dihitung penuh untuk durasi pesanan ini.
RIWAYAT: vendor yang pernah memasok unit yang sama, angkanya apa adanya berikut durasinya,
untungnya SENGAJA tidak dihitung.

Angka: orcha pint bersih, 2546 lulus (26 uji baru), mutasi 6/6 mati. Tujuh angka BERSIH di
390/768/1280 pada `sewa-pilih-vendor` dan `sewa-pilih-vendor-riwayat`.

### Dua cacat yang hanya terlihat di PNG, dan satu yang hanya terlihat dari probe

Ketiganya lolos dari tujuh angka, dan dua di antaranya buatan sendiri pada putaran ini:

1. **Lubang tegak 75px dan 101px** di kartu vendor yang isinya lebih pendek daripada
   tetangganya — `margin-top:auto` pada kakinya ditambah kartu yang diregangkan sama
   tinggi. Persis bentuk "space kosong" yang dikeluhkan pemilik proyek di layar-layar
   sebelumnya. Diperbaiki dengan `align-items: start`; terukur 8/8/8 sesudahnya.
2. **Keterangan kepala panel rata KANAN** sementara judulnya rata kiri — terbaca sebagai
   dua hal yang tidak berhubungan. Sebabnya **tabrakan nama kelas**: `.sw-pilih-ket` SUDAH
   dipakai layar ini untuk keterangan bilah lepas kunci, dengan selektor `.sw-detail
   .sw-pilih-ket` yang lebih khusus. Awalan panel baru diganti `sw-vdr-`.
3. **Penjaga `not->toContain` yang lolos hampa.** Tiga penanda dicoba dan dua gagal:
   kata "Untung" (ada di kartu lain halaman ini) dan nama kelas CSS (gaya layar ini
   ditulis INLINE, jadi tiap nama kelas selalu ada di halaman entah elemennya terbit atau
   tidak). Penanda yang benar harus teks yang cuma lahir bersama elemennya — di sini
   "Bayar ke vendor".

### Yang SENGAJA tidak dibangun

Menggabungkan master harga sewa dengan master harga RAB; menebak vendor otomatis (yang
dipilih tetap admin — unit lebih baru, sopir yang sudah dikenal, dan vendor yang membalas
cepat tidak punya kolom di tabel mana pun); dan menghitung untung dari baris riwayat.

### Layar pengelola vendor sewa di lemon — SELESAI 22 Des 2026

Orcha sudah punya jalurnya penuh sejak putaran sebelumnya, tetapi lemon belum punya
layarnya — sehingga "Vendor yang punya unit ini" hanya bisa terisi dari RIWAYAT, dan
"vendor B punya Xpander Rp 300.000/hari" tidak bisa didaftarkan dari mana pun.

Yang dibuat, sebagai fitur tersendiri (bukan cabang dari daftar Vendor RAB):

- `Admin/Orcha/VendorSewa/{OrchaVendorSewaList,OrchaVendorSewaDetail}.php` +
  `Concerns/MenyuntingVendorSewa.php`, rute `admin.orcha.vendor-sewa[.detail]`, dan butir
  sidebar **di bawah Armada** — bukan di bawah Vendor. Keduanya mengurus UNIT: Armada
  menyimpan harga yang kita JUAL, Vendor Sewa menyimpan harga yang kita BAYAR untuk unit
  yang sama. Dipasang di bawah "Vendor", ia akan terbaca sebagai penyaringan dari daftar
  itu, padahal isinya orang yang berbeda dan tabel yang berbeda di Orcha.
- Alamatnya `vendor-sewa`, BUKAN `vendor/sewa`: yang kedua ditelan `/vendor/{vendor}` —
  "sewa" terbaca sebagai id vendor, dan halamannya 404 tanpa petunjuk sebabnya.
- Layar menyebut sendiri bedanya dengan dua layar tetangganya, karena tanpa kalimat itu
  harga vendor akan diketik di layar Armada — dan di sana ia tersimpan sebagai harga JUAL,
  lalu setiap pesanan untuk unit itu dijual seharga modalnya.
- Awalan kelas CSS `vsw-`, diperiksa belum dipakai di seluruh `resources/views` sebelum
  ditulis. Pelajaran dari panel pilihan vendor: tabrakan nama kelas bukan galat melainkan
  keterangan yang rata kanan, dan satu-satunya cara menemukannya mengukur
  `getComputedStyle`.
- Ketiga pembaca nomor kontak (`nomorDari`/`nomorWa`/`nomorJanggal`) ditarik ke trait
  bersama `Orcha/Concerns/MembacaNomorKontak`. Menyalinnya berarti dua layar membaca nomor
  dengan dua pola, dan yang berselisih di situ bukan tampilan melainkan KE NOMOR MANA
  tombol WhatsApp-nya menelepon.

Di sisi Orcha ditambahkan saringan `status=aktif|nonaktif` dan `tanpa_unit=1` plus
`meta.ringkas.provinsi` (komit `a51f3ac`): angka ringkas yang tidak bisa ditekan adalah
jebakan, dan saringan wilayah yang harus diketik persis akan salah eja sekali lalu
memulangkan daftar kosong yang terbaca sebagai "tidak ada vendor di sana".

Tiga cacat tampilan yang lolos tujuh angka dan baru ketahuan saat PNG-nya dibuka:
kotak "Cari vendor" terdorong turun karena kolom tetangganya lebih tinggi (keterangan
wilayah dipindah ke bawah grid); keterangan grup tab terpotong ellipsis; dan baris pesanan
yang cuma tiga butir memakai grid lima kolom milik daftar harga. Probe lubang tegak dan
probe teks terpotong dijalankan sesudahnya: nol di 390/768/1280 pada kedua tangkapan.

**Masih BELUM dikerjakan:** panel "Vendor yang punya unit ini" di layar **Armada**, yang
memanggil `/vendor-sewa/unit/{kendaraan}` — arah sebaliknya, dibuka dari unitnya. Jalur
API-nya sudah ada dan sudah diuji di Orcha; yang belum layarnya. Layar Armada tetap HANYA
harga jual kita.

## Yang tersisa dari putaran Bantu bayar

[SELESAI 22 Des 2026] Tombol "Kirim tautan bayar" di halaman detail dulu terbit tanpa
memeriksa DOKU hidup atau tidak, sementara layar Catat Sewa sudah memeriksanya; Orcha
membalas 422 "Pembayaran lewat DOKU sedang tidak aktif di server ini" dan admin
membacanya sebagai sistem yang rusak.
  Pemeriksaannya dipindah ke `MemanggilOrcha::dokuHidup()` — SATU tempat untuk kedua
  layar. Dua salinan adalah dua tempat yang bisa menyimpang, dan menyimpangnya itu
  persis cacat ini. Dijaga `pemeriksaan DOKU hidup di SATU tempat, dipakai kedua layar`
  lewat ReflectionMethod::getFileName() (getDeclaringClass() TIDAK bisa dipakai: metode
  dari trait tetap melaporkan kelas pemakainya).
  Tiga lapis, karena tombol yang hilang BUKAN pengaman — muatan Livewire bisa dikirim
  tanpa melewati tombol apa pun, dan borang yang sudah terbuka bisa menua saat DOKU
  dimatikan semenit kemudian: tombolnya disembunyikan, `bukaFormulirTautan()` menolak
  membuka, dan `buatkanTautan()` menolak sebelum menyeberang ke Orcha.
  Toast-nya memakai kata orang warung — "Minta penyewa transfer ke rekening, lalu catat
  uangnya di sini begitu diterima", bukan "tidak aktif di server ini".
  Mutasi 5/5 mati. Pratinjau `sewa-detail-doku-mati` ditambahkan dan diukur: tujuh angka
  BERSIH + 0 lubang di 390/768/1280 — barisnya tidak meninggalkan petak kosong, paragraf
  ajakan melebar mengisi tempat tombol yang hilang.
  Dua fixture yang lulus-hampa ikut dibetulkan: `rujukanSewa()` tidak memuat kunci
  `doku` sama sekali (jadi penjaga tautan bayar hijau tanpa pernah menyentuh DOKU), dan
  `cara bayar kosong TIDAK dikirim` memakai assertNotSent tanpa pembanding positif —
  ia lulus juga saat tidak ada POST sama sekali.

[RINGAN] Jalur transfer tidak menyiapkan apa pun yang bisa dicocokkan belakangan:
admin tetap harus membuka mutasi rekening lalu mencatat pembayarannya sendiri di
halaman rincian. Itu memang bentuk yang disepakati putaran ini (DOKU-lah jalan yang
tercatat sendiri), dicatat di sini supaya tidak disangka kelupaan.

## Alat baru: ikon yang tidak sejajar dengan baris pertama teksnya

[CATATAN] tests/browser/periksa-ikon-sejajar.js — mengukur selisih pusat tegak kotak
ikon terhadap baris PERTAMA teks di sebelahnya, pada baris yang menyatakan dirinya
rata-atas. Tujuh angka periksa-rapi.js buta terhadapnya: tidak ada yang tertimpa,
kosong, maupun menggulir — ikonnya cuma turun satu-dua piksel, dan yang melihatnya
bilang "kurang rapi" tanpa bisa menunjuk apa. Dilaporkan pemilik proyek, bukan
tertangkap alat.
  Dua jebakan yang SUDAH menggigit saat alat ini dibuat, keduanya membuatnya lulus
  hampa:
  1. align-items: center yang labelnya DUA baris memang menengahkan ikonnya, dan itu
     benar. Versi pertama menuduh menu sidebar "Bagian Pemeriksaan" turun 11,8px.
  2. Chrome menghitung `align-items: flex-start` menjadi **"flow-start"**, bukan
     "flex-start". Versi kedua hanya menerima dua nama pertama, jadi ia melaporkan 0
     untuk keadaan yang CACAT — mutasi yang mengembalikan cacatnya tetap hijau.
     Ketahuan hanya karena mutasinya benar-benar dijalankan.
  Baris pertama teks diukur lewat Range + getClientRects(), bukan kotak elemennya:
  pada teks dua baris kotak elemen memberi pusat BLOK, bukan pusat baris pertama.

## Panel DOKU di Catat Sewa: dua lajur, dan blok hijaunya tidak lagi berlubang

[SELESAI 22 Des 2026] Panelnya memakai grid dua kolom tetapi hanya punya SATU anak,
jadi kolom keduanya tidak pernah terisi. Terukur di 1280 sebelum disentuh: 409px putih
di kanan kotak pilihan, 410px di kanan keterangannya, 561px di kanan tombolnya — panel
setinggi 173px yang separuh kanannya kosong dari atas sampai bawah. Blok hijau tautan
jadi punya dua lubang lagi: kotak tautan yang melar sendirian (±310px) dan tombol
WhatsApp sendirian di baris berikutnya (±560px).
  Sesudahnya: 1px di ketiga titik pertama, tombol WhatsApp 1px dari tepi dalam blok,
  dan 15 pengukuran tujuh angka BERSIH (5 tangkapan × 390/768/1280).
  Ambangnya 992px, bukan 768px seperti jalur transfer: pada 768 sisa untuk kolom kanan
  tinggal 231px sementara tombolnya butuh 244px — terukur meluber 12px. Angka yang
  benar untuk satu panel tidak otomatis benar untuk panel di sebelahnya.

[RINGAN] resources/views/livewire/pages/admin/orcha/penyewaan/sewa-baru.blade.php —
nama channel terpanjang terpotong di kotak pilihan pada lebar ponsel.
  Munculkan: probe canvas measureText atas seluruh <option> pada tangkapan
             sewa-tuntas-doku-kosong di 390.
  Terjadi:   ruang teks di dalam kotaknya 182px, nama terpanjang
             ("QRIS (semua e-wallet & m-banking)") 238px — terpotong tanpa elipsis,
             karena <select> bawaan memang memotong begitu saja.
  Seharusnya: terbaca utuh, atau dipendekkan di sisi Orcha yang mengirim labelnya.
  Rugi:      cuma kurang rapi — "QRIS" di depan masih mengenali pilihannya, dan
             mengecilkan fontnya pun tidak cukup (0,8rem masih 190px > 182px).
             Keadaan LAMA, bukan kemunduran putaran ini.

[SEDANG] tests/Feature/KopPdfBerulangTest.php — merah berpindah-pindah tanpa ada yang
disentuh.
  Munculkan: jalankan berkasnya berkali-kali; 22 Des 2026 ia merah pada "enam lembar
             berkop PT Asthana" di satu jalan dan pada "lima lembar daftar berkop ungu"
             di jalan berikutnya, lalu hijau tiga kali berturut-turut.
  Terjadi:   "halaman 1 tidak menyebut Halaman 1 dari 3" — jumlah halamannya ikut data
             yang dibuat faker, jadi harapannya kadang tidak cocok.
  Seharusnya: datanya dipatok (seed tetap atau jumlah baris yang ditentukan), supaya
             merahnya berarti kopnya hilang, bukan jumlah barisnya berubah.
  Rugi:      cuma kepercayaan pada suite — tapi itu mahal: merah yang biasa diabaikan
             membuat merah yang sungguhan ikut diabaikan.

## "Bantu bayar" hidup juga di halaman rincian — bentuk yang sama, satu sumber

[SELESAI 22 Des 2026] Dilaporkan pemilik proyek: begitu halaman "Catat Sewa"
ditinggalkan, pilihan "transfer atau DOKU" hilang bersamanya. Satu-satunya pintu yang
tersisa di halaman rincian cuma DOKU — dan saat DOKU dimatikan di Orcha, tombolnya ikut
hilang seluruhnya, padahal nomor rekening tetap ada dan transfer tetap jalan. Admin lalu
mengetik nomor rekening dari ingatan.
  Sekarang tombolnya bernama "Bantu bayar" dan membuka blok yang SAMA: kepala, "Yang
  ditagih" beserta kartu nominalnya, dua kartu jalur, lalu panel jalur yang dipilih.
  Gayanya satu berkas untuk dua layar — partials/bayar-gaya.blade.php, pembungkusnya
  .sw-bayar-blok. Selektor yang menyebut nama layarnya (.sw-baru / .sw-detail) tidak bisa
  dipakai layar lain, dan itu yang membuat gaya disalin alih-alih dipakai bersama.
  Nomor rekeningnya lewat trait MembacaRekeningTransfer, satu tempat untuk dua layar.

  Tiga penjaga DIBALIK, dan pembalikannya yang membuktikan perubahannya nyata:
  - "DOKU mati menghilangkan tombol tautan bayar" → tombolnya TETAP ada, yang hilang
    kartu "Lewat DOKU" di dalamnya;
  - "membuka borang tautan saat DOKU mati tidak membuka apa pun" → borangnya TETAP
    terbuka, jalurnya dipilihkan ke transfer;
  - penjaga yang menyebut teks "Kirim tautan bayar" — dibiarkan apa adanya ia akan lulus
    hampa, karena teks itu tidak ada lagi di mana pun.
  Dua pembanding BARU dari arah sebaliknya, supaya pembalikan di atas tidak berarti
  "selalu terbuka": rekening DAN DOKU sama-sama mati → borangnya tidak terbuka dan
  tombolnya benar-benar hilang.

  Fikstur rujukanSewa() ikut dilengkapi 'pembayaran.rekening_admin' — tanpa itu seluruh
  penjaga jalur transfer lulus tanpa menyentuh satu barisnya, persis pola yang sudah
  menggigit di repo ini pada 'doku' dan 'satuan_sewa'.

  Terukur: 9 pengukuran tujuh angka BERSIH (3 tangkapan × 390/768/1280), ditambah
  sewa-cicilan dan sewa-tautan yang ikut berubah bentuknya.

## "Bantu bayar" pindah jadi HALAMAN SENDIRI, bukan panel di dalam rincian

[SELESAI 22 Des 2026] Permintaan pemilik proyek: tombolnya jangan membuka panel di
tengah halaman rincian, melainkan membuka halamannya sendiri — seperti halaman "Catat
Sewa" yang sudah ada. Alasannya terbaca begitu dipakai: panel itu tumbuh sampai sembilan
medan, dua kartu jalur, slip rekening, dan blok "tautan yang sudah jadi", lalu semuanya
hidup di bawah rincian pesanan yang panjangnya sudah dua layar. Admin harus menggulir ke
bawah untuk menemukannya, dan begitu tautannya jadi, ia menggulir lagi untuk menyalinnya.

  Sekarang: rute `admin.orcha.penyewaan.bantu-bayar` + komponen `OrchaSewaBantuBayar`.
  Tombol "Bantu bayar" di halaman rincian menjadi `<a wire:navigate>` — bukan `wire:click`
  lagi — jadi alamatnya bisa dibuka, dibagikan, dan dibuka di tab baru. Halamannya
  menyebut sendiri pesanan siapa (kode, penyewa, unit) dan sisa tagihannya berapa, karena
  halaman yang berdiri sendiri tidak boleh menuntut orang mengingat ia datang dari mana.

  Yang DIPOTONG, bukan disalin: 400 baris PHP dari `OrchaPenyewaanDetail` dan 389 baris
  Blade dari `detail.blade.php`. Gaya bersamanya sudah berada di
  `partials/bayar-gaya.blade.php` sejak putaran sebelumnya, jadi pemindahan ini tidak
  menyentuh satu pun selektornya — itu yang membuat kerjanya satu putaran, bukan tiga.

  Dua penjaga DIBALIK, dan pembalikannya buktinya:
  - "rekening DAN DOKU sama-sama mati: borangnya tidak terbuka" → sekarang halamannya
    MENJELASKAN dirinya (keadaan kosong "Belum ada cara bayar yang aktif"), karena
    halaman yang dibuka lewat alamatnya tidak bisa "tidak terbuka";
  - "halaman rincian menanyakan cicilan" → rincian TIDAK pernah menanyakannya lagi,
    halaman Bantu bayar SELALU.
  Tiga penjaga BARU: tombolnya memang `href` (bukan `wire:click`), halamannya menyebut
  penyewa + sisa tagihan, dan alamatnya bisa dibuka langsung tanpa lewat rincian.

  Terukur: `OrchaSewaTest` 150 lulus (634 assertions), `PratinjauSewaBayarTest` 25 lulus,
  `--filter=Orcha` 2283 lulus 0 gagal, suite penuh 4105 lulus / 7 gagal (ketujuhnya
  `Auth\*` patokan lama) + `KopPdfBerulangTest` flaky yang sudah tercatat di atas.
  15 pengukuran tujuh angka BERSIH (sewa-bantu-bayar / -transfer / -doku / sewa-cicilan /
  sewa-tautan × 390/768/1280). Pint PASS.

  Jebakan yang menggigit lagi di putaran ini, persis seperti sebelumnya: KOMENTAR CSS ikut
  terkirim ke peramban. Penjaga "tautan bayar tidak ditawarkan pada pesanan yang sudah
  lunas" merah bukan karena markupnya, melainkan karena komentar
  `/* Gaya borang tautan bayar ikut pindah ... */` yang tertinggal di `detail.blade.php`.
  Dan satu lagi yang khas layar Orcha: layar baru WAJIB memuat
  `@include('livewire.pages.admin.partials.dasbor-gaya')` — tanpa itu `.dsb-tombol` tidak
  ada, dan seluruh tombolnya tampil sebagai tautan biru polos pada tangkapan pertama.

## Unggah bukti transfer: dijawab di halaman Bantu bayar, bukan dikirim ke layar lain

[SELESAI 22 Des 2026] Pertanyaan pemilik proyek sesudah memakai halaman itu: "jika
memilih transfer lalu upload bukti pembayarannya bagaimana?". Jawaban yang berlaku
sebelum putaran ini: kembali ke halaman rinciannya — halaman terpanjang di lemon, dibuka
ulang hanya untuk enam medan yang kodenya sudah ada, tepat sesudah admin membacakan nomor
rekening lewat telepon.

  Yang TIDAK dibangun, dan sengaja: jalur unggah bukti dari sisi PENYEWA. Formulir
  publiknya sudah dicabut di Orcha (lihat kepala konfirmasi-pembayaran.blade.php) karena
  bukti unggahan cuma klaim — ia tetap harus dicocokkan dengan mutasi rekening, dan
  selama pemeriksaan itu kursi pelanggan menggantung. Menghidupkannya kembali di lemon
  berarti memulihkan persis hal yang hendak dihilangkan. Yang mencatat tetap admin yang
  SUDAH melihat mutasinya; yang berubah cuma DI MANA ia bisa melakukannya.

  Sekarang: kartu "Uangnya sudah masuk?" di halaman Bantu bayar, dengan borang enam medan
  plus medan berkas yang opsional. Borangnya SATU SUMBER untuk dua layar —
  partials/catat-bayar.blade.php dan trait MencatatPembayaranSewa. Enam medan tentang
  uang: dua salinan yang menyimpang satu medan saja berarti pembayaran tercatat berbeda
  tergantung dari layar mana admin membukanya, dan yang menyimpang duluan selalu medan
  yang jarang dipakai — jadi selisihnya baru ketahuan saat rekapnya tidak cocok.

  Kartunya di LUAR percabangan jalur bayar, dan itu yang menentukan: menerima uang tidak
  menunggu DOKU hidup atau nomor rekening disetel. Menaruhnya di dalam cabang "ada jalur
  bayar" berarti justru pada keadaan paling repot — kedua jalur mati — satu-satunya hal
  yang masih bisa dikerjakan ikut hilang. Penjaga keadaan kosong DIBALIK untuk itu:
  dulu ia menuntut kalimat "dicatat dari halaman rinciannya", sekarang ia melarangnya.

  Dua cacat rupa ditemukan dari POTRET, bukan dari uji, dan keduanya sudah diperbaiki:
  - dua tombol berwarna penuh di jalur DOKU ("Buatkan tautannya" + "Catat pembayaran").
    Tombolnya kini is-lembut selama masih ada tindakan utama lain, dan is-utama hanya
    saat kedua jalur mati — di situ ia satu-satunya jalan keluar.
  - DUA tombol "Buka rinciannya" dalam satu layar (dilaporkan pemilik proyek). Yang di
    kaki kartu dibuang: sejak kartu "uangnya sudah masuk" ada di bawahnya, tombol itu
    mengajak pergi tepat sebelum pekerjaan terakhirnya. Yang di kepala tetap, karena ia
    terlihat tanpa menggulir.

  Terukur: uji mutasi pada jalur unggah (ternarinya dimatikan → penjaga multipart merah,
  dipulihkan → hijau); OrchaSewaTest + OrchaSewaBaruTest + PratinjauSewaBayarTest 288
  lulus; 12 pengukuran tujuh angka BERSIH sesudah perbaikan terakhir, ditambah 3 pada
  halaman rincian yang borangnya ikut pindah.

  Catatan alat ukur, supaya tidak dicari dua kali: tangkapan pratinjau WAJIB dibuka dari
  origin yang sama dengan URL aset di dalamnya. Dibuka lewat 127.0.0.1 sementara asetnya
  tertulis localhost, lima berkas gagal dimuat karena CORS dan seluruh barisnya ditandai
  TIDAK SAH — angkanya tetap tujuh nol, jadi tanpa tanda itu ia akan lolos sebagai bersih.

## Tombol "Salin" tidak lagi pindah baris saat ditekan

[SELESAI 22 Des 2026] Dilaporkan pemilik proyek: "ketika di klik salin button tulisan
salin nya kenapa jadi turun ke bawah?". Dua sebab, keduanya terukur — bukan satu.

1. **Labelnya melebarkan tombolnya.** "Salin" jadi "Tersalin" menambah tiga huruf;
   `.sw-rek-nomor-baris` memakai `flex-wrap`, jadi tombol yang melewati batas turun ke
   baris sendiri lalu menempel kanan karena `margin-left: auto`. Yang baru menekannya
   membaca itu sebagai layar rusak, tepat saat ia membacakan nomor rekening lewat
   telepon.
   Perbaikannya: kata terpanjang IKUT DIRENDER tapi tak terlihat, menumpuk di petak grid
   yang sama (`.sw-salin-kata` + `.sw-salin-ukur`, `visibility: hidden` — bukan
   `display: none`, yang justru menghapus ruang yang jadi satu-satunya alasan ia ada).
   Lebarnya diukur peramban; `min-width` yang ditebak akan basi begitu font atau kata
   gantinya berubah, dan basinya baru ketahuan saat ada yang menekan tombolnya lagi.
   Terukur: lebar 84px pada KEDUA keadaan, posisi atas tidak bergeser satu piksel pun di
   390/768/1280.

2. **Slipnya kurang 7px.** Dengan lebar tombol yang kini tetap, pengukuran menunjukkan
   barisnya 270px sementara nomor (185) + gap (8) + tombol (84) butuh 277px — jadi di
   ≥768px tombolnya SELALU di baris bawah, bukan hanya sesudah ditekan. Kolom slip
   dilebarkan 19rem → 20rem: selisihnya jadi 9px, bukan 1px, jadi ia tidak kembali
   membungkus begitu nomor rekeningnya bertambah satu digit.
   Terukur sesudahnya: `turun=false` di 768 dan 1280 pada layar Catat Sewa maupun
   Bantu bayar; dua belas pengukuran tujuh angka BERSIH.

   Penjaga `slip rekening tidak melebar` ikut diubah supaya TIDAK mengunci angkanya,
   hanya menuntut dua lajur dan lebar ≥20rem. Penjaga yang mengunci satu angka memaksa
   orang berikutnya menyuntingnya tanpa tahu kenapa angkanya begitu.

   Uji mutasi: `visibility: hidden` diganti `display: none` → penjaga merah; dipulihkan
   → hijau.

## "Bayar lewat DOKU gagal" — yang gagal batas waktunya, bukan pembayarannya

[SELESAI 22 Des 2026] Dilaporkan pemilik proyek dengan dua tangkapan: tombol "Buatkan
tautannya" berubah jadi "Menghubungi DOKU…", lalu dialog merah "Gagal — Server Orcha
tidak bisa dihubungi. Data belum tersimpan."

### Apa yang sebenarnya terjadi, menurut angka

Log Orcha mencatat dua `Maximum execution time of 30 seconds exceeded` pada 20:41:53 dan
20:42:41 — persis dua percobaan. Tabel `pembayaran_doku` merekam akibatnya:

| id | invoice | dibuat | url |
|---|---|---|---|
| 31 | SK-2212-QH3XF6-DP-69YE | 20:41:22 | **kosong** |
| 32 | SK-2212-QH3XF6-DP-4WGK | 20:42:10 | **ada** |

Percobaan pertama mati sebelum DOKU menjawab. **Percobaan kedua BERHASIL** — halaman
bayarnya jadi, url tersimpan — tapi prosesnya tetap melewati 30 detik, jadi lemon
menampilkan "data belum tersimpan". Dua-duanya salah.

Gerbang DOKU-nya sendiri sehat: diukur dari mesin ini 0,33–0,83 detik dan mengembalikan
url. Seluruh langkah lokal (hitung tagihan, nomor invoice, susun surel) nol detik. Satu
panggilan terukur 20,83 detik — latensi sesaat, dan `max_execution_time` 30 detik di
Orcha lokal tidak menyisakan ruang untuk itu.

### Cacat yang DIPERBAIKI

```
[BERAT] PenyewaanController:789 — tautan DOKU yang sudah hidup tidak pernah terlihat lagi
  Munculkan: buat tautan untuk satu penyewaan, lalu buka ulang halamannya
  Terjadi:   tidak ada jejak apa pun; kunci tagihan_doku cuma ada di pendaftaran trip
  Seharusnya: tautannya tergambar sendiri, lengkap dengan nominal dan tenggatnya
  Rugi:      admin menagih lewat tautan yang ia kira belum ada, dan menekan lagi
```

Diperbaiki di KEDUA sisi:
- **Orcha** — GET `/penyewaan/{id}` memulangkan `tagihan_doku`, bentuk yang sama persis
  dengan jawaban POST `/bayar-doku`. Tiga penjaga baru, menyalin bentuk penjaga
  pendaftaran, termasuk "tagihan penyewaan LAIN tidak pernah ikut" yang diperiksa dua
  arah — tagihan yang bocor ke pesanan lain pernah benar-benar tampil di layar.
- **lemon** — `OrchaSewaBantuBayar::pulihkanTagihanDoku()` menggambar tautan itu saat
  halaman dibuka, dan ikut menyetel jalur, jenis, serta channel-nya. Bukan kerapian:
  syarat pakai-ulang di Orcha adalah jenis, nominal, DAN channel yang sama, jadi borang
  yang menunjuk jenis lain daripada tautan di bawahnya membuat "Buatkan tautannya"
  melahirkan tagihan KEDUA yang juga bisa dibayar.

Pesan galatnya juga diperbaiki: ia kini menyebut bahwa tautannya BISA JADI sudah dibuat
dan menyuruh membuka lagi halamannya sebelum mencoba sekali lagi. Kalimat yang
menyatakan "data belum tersimpan" padahal tersimpan adalah kalimat yang membuat orang
menekan tombol untuk kedua kalinya.

Yang TIDAK diubah, dan sudah diperiksa: pemakaian ulang tagihan hidup sudah ada di
`MulaiPembayaranDoku` sejak lama, lengkap dengan syarat pokok & channel yang sama. Jadi
dua baris di tabel itu BUKAN dua tagihan hidup — yang pertama tanpa url tidak bisa
dibayar siapa pun. Tidak ada uang yang terancam; yang hilang kepercayaan admin pada
layarnya.

Terukur: uji mutasi di kedua repo (kunci dipaksa null → penjaga Orcha merah; panggilan
`pulihkanTagihanDoku()` dihapus → penjaga lemon merah; keduanya hijau sesudah
dipulihkan). Suite Orcha 2550 lulus 0 gagal. Tiga pengukuran tujuh angka BERSIH pada
tangkapan baru `sewa-bantu-hidup`.

### Yang MASIH tersisa

```
[SEDANG] max_execution_time Orcha 30 detik vs batas tunggu DOKU 15 detik
  Munculkan: DOKU lambat sekali saja (terukur 20,83 detik pada 22 Des 2026)
  Terjadi:   PHP mati sebelum controller sempat menutup; lemon membaca "tidak terjangkau"
  Seharusnya: batas tunggu DOKU + sisa pekerjaan muat di dalam batas waktu PHP, atau
             pembuatan tautan dipindah ke antrean dan layarnya menunggu hasilnya
  Rugi:      cuma kepercayaan — tapi berulang, dan tiap kali admin menekan dua kali
```

## Kode unik disebut, dan tautannya bisa disalin (22 Des 2026)

Dilaporkan pemilik proyek, dua hal berurutan pada panel yang sama: "kenapa kode unik nya
tidak tampil?" dan "tombol salin url nya juga belum ada".

**Kode unik.** DOKU menagih pokok DITAMBAH kode unik, jadi angka yang muncul tidak pernah
bulat — Rp 135.824 untuk uang muka Rp 135.000. Panel hasil di jalur sewa cuma menyebut
totalnya. Ruginya UANG, bukan kerapian: admin yang membacakan angka itu lewat telepon
tanpa tahu asalnya akan MEMBULATKANNYA, dan transfer yang dibulatkan tidak dikenali
sendiri oleh gerbangnya — uangnya masuk, pembayarannya tidak pernah tercatat, lalu dicari
tangan. Datanya sudah dipulangkan Orcha sejak lama (`nominal_pokok`, `kode_unik`), dan
panel tagihan pendaftaran trip sudah menyebutnya; yang tertinggal cuma jalur sewa. Tidak
ada perubahan di Orcha.

**Tombol salin.** Tautan DOKU 97 huruf monospace membungkus tiga baris, dan menyalinnya
dengan menyorot berarti separuhnya tertinggal — tautan yang terpotong membuka halaman
galat di ponsel penyewa. Tombolnya sengaja DI LUAR percabangan nomor WhatsApp: pesanan
yang nomornya tidak terbaca justru pesanan yang tautannya harus dikirim lewat jalan lain,
dan di situlah sebelum ini kotak tautannya berdiri tanpa satu tombol pun.

Keduanya satu partial untuk dua layar (`partials/kode-unik`, `partials/salin-tautan`,
`partials/salin-alpine`) — dua salinan kalimat uang pasti menyimpang suatu hari.

### Dua cacat yang ditemukan sendiri sesudahnya, keduanya lewat pengukuran

```
[SEDANG] bayar-gaya.blade.php — gaya blok hasil disaring .sw-bayar-blok
  Munculkan: node ukur.mjs pada sewa-bantu-hidup dan sewa-tautan di 768 & 1280
  Terjadi:   tumpangTindih=1 — di halaman Bantu bayar blok hasilnya DI LUAR
             .sw-bayar-blok, jadi petak kode uniknya runtuh jadi teks biasa dan kata
             penahan lebar tombol Salin tercetak dua kali
  Seharusnya: disaring .sw-hasil-tautan, kelas yang dipakai kedua layar
  Rugi:      cuma tampilan — tapi di panel yang sedang menyebut angka uang
  Sudah diperbaiki. Dijaga: "gaya blok hasil disaring kelasnya sendiri".
```

```
[SEDANG] bayar-gaya.blade.php — deret tombol di bawah tautan dilarang menyusut
  Munculkan: BUKA PNG 390px sewa-tuntas-doku — ketujuh angka melaporkan BERSIH
  Terjadi:   dua tombol (Salin + WhatsApp) melebihi panel; karena flex: 0 0 auto ia
             tidak membungkus melainkan TERPOTONG tepi panel hijau
  Seharusnya: flex: 0 1 auto + min-width: 0, lalu isinya membungkus ke baris berikutnya
  Rugi:      tampilan — tapi contoh nyata bahwa tujuh angka nol tidak cukup
  Sudah diperbaiki. Dijaga: "deret tombol di bawah tautan boleh menyusut".
```

## Panel hasil dirapikan dan DISATUKAN (22 Des 2026)

Diminta pemilik proyek: "perbaiki tampilannya supaya rapi, menarik, dan clean. pastikan
tidak ada space kosong".

Bentuk sebelumnya empat baris bertumpuk dengan tepi kanan compang-camping — petak kode
uniknya berhenti jauh dari tepi panel, kalimatnya berhenti di tempat lain lagi, sisanya
putih. Yang mengisi ruang itu bukan melebarkan kotaknya melainkan MEMBAGINYA jadi fakta
berlabel: Yang dibayar / Asalnya / Lewat, `auto-fit` sehingga dua petak atau tiga
sama-sama memenuhi barisnya. Tautannya dan kedua tombolnya masuk ke SATU bilah putih.

Bentuknya sengaja kembar dengan panel tagihan pendaftaran trip (`.pd-tagihan-rak`): yang
ditampilkan memang benda yang sama, dan panel itu sudah melewati banyak putaran koreksi.

Sekalian DISATUKAN: sebelum ini kedua layar punya markup hasil sendiri-sendiri untuk data
yang sama — satu hijau, satu biru, susunannya berbeda — dan itu sudah menyimpang sekali
diam-diam. Sekarang satu partial `partials/hasil-tautan`.

```
[SEDANG] bayar-gaya.blade.php — flex-basis <code> jadi TINGGI saat bilahnya menumpuk
  Munculkan: BUKA PNG 390px sewa-bantu-hidup — ketujuh angka melaporkan BERSIH
  Terjadi:   flex: 1 1 12rem pada sumbu kolom berarti tinggi awal 12rem; lubang putih
             ±190px di antara tautan dan tombol Salin
  Seharusnya: flex: 0 0 auto di dalam @media yang membalik arahnya
  Rugi:      tampilan — persis "space kosong" yang diminta hilang
  Sudah diperbaiki. Dijaga: "bilah tautan menumpuk di ponsel".
```

## Alasan cicilan ditolak menyebut tanggalnya (22 Des 2026)

Ditanyakan pemilik proyek: "untuk termin nya di mana?".

Jawabannya: tidak hilang. "Cicilan — dibayar bertahap" adalah pilihan di dropdown "Yang
ditagih sekarang", dan ia terbit hanya kalau Orcha menjawab `boleh_diangsur`. Pesanan di
layar itu ditolak dengan BENAR — totalnya Rp 3.150.000 lolos ambang, tapi kalendernya
tidak: tenggat pelunasan sewa adalah tanggal MULAI, dan sewa yang dikembalikan 29 Des
pasti mulai sebelum itu, jadi jaraknya tidak pernah mencapai 7 hari.

Yang kurang ada di KALIMATNYA, dan itu yang menimbulkan pertanyaannya: ia cuma menyebut
aturan, tanpa angka yang bisa dicocokkan — sementara yang tertulis besar di layar justru
"ditunggu kembali", tanggal yang bukan tanggal yang menolaknya. Diperbaiki di Orcha
(`28dd77b`); lemon tidak berubah, kalimatnya mengalir lewat `alasan`.

```
[SEDANG] PratinjauSewaBayarTest — fake '*/angsuran' ditelan pola penyewaan di atasnya
  Munculkan: grep "Belum bisa dicicil" di public/pratinjau/sewa-bantu-*.html → 0
  Terjadi:   Http::fake cocok BERURUTAN, pola penyewaan berbintang ikut menangkap
             alamat angsuran; barisnya tidak pernah tergambar di satu pun tangkapan
  Seharusnya: '*/angsuran' didaftarkan LEBIH DULU
  Rugi:      bukan uji merah — tangkapan kehilangan satu baris lalu terukur "bersih"
  Sudah diperbaiki. Dijaga: penegasan 'Belum bisa dicicil' di pratinjau Bantu bayar.
```

## "Orcha tidak menjawab" dibedakan dari "tidak boleh dicicil" (22 Des 2026)

Dilaporkan pemilik proyek: "ketika memilih transfer termin nya juga tidak muncul".

Diperiksa dulu sebelum menduga, dan dugaan pertama SALAH: servernya benar. Pesanan
sewa yang masih berjalan (`maksTermin 2`) dijawab Orcha `boleh_diangsur: true` dalam
0,16 detik, dan layar Catat Sewa yang dirender melawan Orcha sungguhan memuat pilihan
"Cicilan" pada keempat keadaan yang dicoba — belum pilih metode, transfer, DOKU, dan
transfer+cicilan. Jadi tidak ada yang perlu diperbaiki pada aturannya.

Yang tersisa cuma satu keadaan yang cocok dengan layar itu: pilihan hilang DAN kalimat
alasannya ikut hilang. Itu hanya terjadi kalau pertanyaannya sendiri gagal.

```
[SEDANG] OrchaSewaBaru.php:649, OrchaSewaBantuBayar.php — Orcha yang tidak menjawab
         terbaca sama persis seperti "cicilan tidak boleh"
  Munculkan: uji "Orcha yang tidak menjawab dibedakan dari tidak boleh dicicil"
             (Http::fake '*/angsuran' => 500)
  Terjadi:   catch (OrchaTidakTerjangkau) memulangkan [], sama dengan jawaban yang
             belum pernah diminta; pilihan "Cicilan" hilang dan tidak ada satu kalimat
             pun yang menyebut kenapa
  Seharusnya: ['gagal' => true], dan layarnya menyebut bahwa pertanyaannya yang gagal
             serta menyuruh muat ulang
  Rugi:      alur macet — admin menyimpulkan pesanan itu tidak bisa dicicil, lalu
             mengatakannya ke penyewa di telepon, padahal cuma perlu dimuat ulang
  Sudah diperbaiki di kedua layar. Dijaga tiga uji; mutasi (kembalikan ['gagal']
  menjadi []) mematikan dua di antaranya.
```

Ditemukan saat MELIHAT tangkapannya (tujuh angkanya BERSIH — ini lolos dari semuanya):

```
[RINGAN] dasbor-gaya.blade.php:1052 — label pilihan "Yang ditagih" terpotong di 390px
  Munculkan: buka /private PNG pratinjau sewa-bantu-sunyi @390, kotak pilih teratas
  Terjadi:   "Uang muka (DP) 30% — Rp 150.000" tidak muat di kotak ±330px dan
             dipotong native select tanpa elipsis, berhenti di "Rp 150.00"
  Seharusnya: muat, atau dipendekkan di <sm — angka uang yang kehilangan digit
             terakhirnya terbaca sebagai angka lain
  Rugi:      tampilan, BUKAN uang salah: nominal yang sama tercetak besar di kartu
             NOMINALNYA tepat di bawahnya, jadi tidak ada yang menduga digitnya
  Belum dikerjakan — milik .dsb-isian bersama, menyentuhnya berarti seluruh dasbor.
```

## Cicilan sewa: terbit sendiri, dihitung dalam CICILAN, tanpa jarak minimal (22 Des 2026)

Empat permintaan beruntun dari pemilik proyek, satu putaran:

1. "ketika memilih transfer termin nya juga tidak muncul"
2. "jika PERKIRAAN TOTAL Rp 4.500.000 di atas 1jt maka langsung tampil termin nya tanpa
   pilih metode pembayaran" + "yang jadi patokan termin total bukan dp nya"
3. "boleh di cicil nya sampai 5x" → diperjelas: "dp tidak di hitung sebagai cicilan.
   cicilan maksimal 5x tetapi ada pilihan nya mau cicilan 2x,3x,4x,5x ... baru sisa dari
   dp tadi di bagi dengan cicilan yang di pilih cust"
4. "untuk cicilan jangan berikan jarak minimal"

Yang berubah di ORCHA (`7f4e600`, `d2d8792`, `bb0880e`): tangga harga sewa disendirikan
(lewat sejuta → 6 termin = uang muka + 5 cicilan), lantainya 3 termin (uang muka + 2
cicilan), payload menyebut `maks_cicilan`/`min_cicilan`/`jumlah_cicilan`, dan
`jarak_hari_sewa` jadi 1 — tidak ada jarak minimal lagi.

Yang berubah di LEMON: panel terminnya terbit begitu Orcha mengizinkan, tanpa menunggu
kotak "Yang ditagih" dipindah dan tanpa jalur bayar dipilih; menekan terminnya ikut
memindahkan kotaknya ke "Cicilan"; dan semua angkanya dibaca dalam satuan cicilan.

**Patokan yang TIDAK disalin ke lemon:** ambang sejuta hidup di Orcha
(`RencanaAngsuran::maksMenurutHarga` atas `TagihanPesanan::untuk()['total']` — TOTAL,
bukan DP). lemon cuma membaca `boleh_diangsur`.

Dua cacat ditemukan dari PNG, keduanya lolos dari ketujuh angka:

```
[SEDANG] bayar-gaya / sewa-baru — panel cicilan di halaman Bantu bayar TANPA GAYA
  Munculkan: buka PNG pratinjau sewa-cicilan @390
  Terjadi:   aturan .sw-cicilan* bersarang di .sw-baru, jadi markup yang sama persis
             di Bantu bayar tergambar telanjang — daftar bernomor "1. 2. 3.", tanpa
             kartu, tanpa garis
  Seharusnya: satu salinan tanpa awalan layar, di partial yang dipakai dua halaman
  Rugi:      tampilan — tapi tujuh angka melaporkannya BERSIH, karena elemen tanpa
             gaya tidak menumpuk dan tidak melebar
  Sudah diperbaiki. Dijaga: "gaya rencana cicilan ADA di halaman Bantu bayar".
```

```
[SEDANG] partials/bayar-gaya.blade.php — blok CSS tertempel SESUDAH </style>
  Munculkan: buka PNG pratinjau sewa-cicilan @390 sesudah pemindahan gayanya
  Terjadi:   seluruh isi blok tercetak sebagai TEKS di puncak halaman, lengkap
             dengan komentarnya; panelnya tetap telanjang
  Seharusnya: di dalam elemen <style>
  Rugi:       tampilan, dan tetap "bersih" menurut ketujuh angka
  Sudah diperbaiki. Penjaganya memeriksa SUMBERNYA (posisi aturan < posisi </style>),
  bukan hasil render — yang rusak susunan berkasnya.
```

Yang SENGAJA tidak dibangun putaran ini: tangga dua jenjang untuk sewa (sepuluh juta
tidak membuka lebih dari lima cicilan — yang membatasi sewa kalendernya, bukan
harganya), dan pilihan "1× cicilan" (uang muka lalu sisanya sekali lagi sudah punya
bentuknya sendiri: DP, lalu Pelunasan).

```
[RINGAN] bayar-gaya — tombol "Buat rencananya" sendirian di barisnya (23 Des 2026)
  Munculkan: buka panel cicilan di Catat Sewa, lebar 1280
  Terjadi:   tombolnya selebar isinya di baris terakhir, empat perlima baris
             menganga di kanannya — dilaporkan pemilik proyek: "samping button
             buat rencana masih ada space kosong"
  Seharusnya: selebar barisnya
  Rugi:      tampilan, dan ketujuh angka tidak menyentuhnya — wadah yang isinya
             satu tombol bukan wadah kosong, dan tidak ada yang menumpuk
  Sudah diperbaiki: .sw-cicilan-buat { width: 100% }. DILEBARKAN, bukan
  dipindah ke sebelah judul — ia tindakan terakhir blok itu, dan admin
  menekannya sesudah membaca jadwal yang terbit di atasnya; tombol di kepala
  seksi memaksa mata naik lagi melewati lima baris jadwal.
  Lebarnya menempel di TOMBOLNYA, bukan di wadahnya: wadah yang sama memuat
  "Batalkan rencananya" saat rencananya sudah ada, dan tombol merusak selebar
  panel adalah tombol yang berteriak. Dijaga, dan mutasinya mati.
```

```
[RINGAN] bayar-gaya — kolom kanan jalur transfer menggantung (23 Des 2026)
  Munculkan: buka panel Transfer bank di Catat Sewa, lebar 1280
  Terjadi:   kalimatnya telanjang di atas latar halaman dan gridnya
             align-items:start, jadi kolomnya berhenti setinggi isinya
             sementara slip rekening di sebelahnya menerus ke bawah. Dua
             lubang: di bawah tombol WhatsApp sampai sejajar dasar slip, dan
             di kanan tombol itu sampai tepi panel
  Seharusnya: kolomnya setinggi baris, punya permukaan sendiri, kalimat di
             atas dan tombol menempel dasar — sejajar dasar slip
  Rugi:      tampilan; ketujuh angka tidak menyentuhnya — tidak ada yang
             menumpuk, tidak ada yang melebar, dan kolom berisi dua elemen
             bukan wadah kosong
  Sudah diperbaiki: stretch + kartu garis rambut + align-content:space-between,
  dan tombolnya selebar kolomnya. Aturan lebarnya DILINGKUPI
  .sw-transfer-samping — wadah .sw-bantu-aksi yang sama memuat dua tombol di
  tempat lain, dan melebarkan keduanya di situ membuat dua tindakan berbeda
  terlihat sama penting. Dijaga, dan mutasinya (stretch → start) mati.
```

```
[SEDANG] daftarkan — "Pernah memesan sebelumnya?" menyamarkan Orcha mati (23 Des 2026)
  Munculkan: tekan Cari saat Orcha tidak terjangkau
  Terjadi:   layar menulis "Tidak ada yang cocok dengan ... berarti pemesan
             baru" — kalimat yang sama persis dengan hasil kosong sungguhan
  Seharusnya: kedua keadaan dibedakan
  Rugi:      DATA — admin menyimpulkan sekolah langganannya belum pernah
             memesan, lalu mengetik ulang nomornya dari ingatan; nomor yang
             meleset satu angka memecah riwayatnya jadi dua pelanggan di
             seluruh laporan, persis yang hendak dicegah kotak ini
  Dilaporkan sebagai "belum jalan untuk pencarian nya". Yang diperiksa lebih
  dulu, dan hasilnya: endpoint Orcha /api/v1/pelanggan HIDUP (dipanggil
  langsung, http 200, barisnya memuat nama/whatsapp/email), dan jalur lemon
  BENAR (uji "pencarian pemesan memanggil Orcha dan menggambar hasilnya"
  hijau, termasuk memilih hasilnya untuk mengisi ketiga medan kontak). Jadi
  yang tersisa sebagai sebab: sambungannya gagal dan layarnya tidak
  mengatakannya.
  Sudah diperbaiki: properti $pemesanGagal + kalimat ketiga di layar
  ("Pencariannya belum bisa dijalankan — Orcha tidak menjawab").
  Cacat KEDUA yang tersingkap saat ujinya ditulis, dan bukan dugaan: tiruan
  yang salah sasaran membuat Orcha "menjawab" bentuk rujukan, dan render
  MELEDAK di $orang['nama'] — bukan sekadar daftar kosong. Jawaban yang
  terbungkus beda sesudah perubahan di Orcha akan melakukan hal yang sama di
  produksi. Barisnya kini disaring di komponen.
  BELUM DIKONFIRMASI PELAPOR: kalau sesudah ini layarnya menulis "Orcha tidak
  menjawab", sebabnya sambungan; kalau tetap menulis "tidak ada yang cocok",
  berarti pencariannya memang jalan dan datanya yang tidak ada.
```

```
[SEDANG] daftarkan/sewa-baru/detail — tiga medan kontak saling terisi (23 Des 2026)
  Munculkan: buka Daftarkan Rombongan di Safari, ketik di Nama pemesan
  Terjadi:   Nomor WhatsApp dan Email ikut terisi nilai yang sama; begitu pula
             sebaliknya dari tiap medan
  Seharusnya: tiap medan berdiri sendiri
  Rugi:      DATA SALAH, bukan tampilan — nomor yang tertimpa adalah nomor
             yang dikirimi kode pemesanan dan tautan bayarnya
  Penyebabnya BUKAN komponen: uji "mengetik satu medan pemesan tidak menyentuh
  dua medan lainnya" hijau sejak pertama dijalankan. Yang menyalin peramban —
  ketiga input tidak punya name, id, maupun autocomplete, jadi Safari menebak
  ketiganya satu grup kartu kontak dan mengisinya sekaligus. Tandanya terlihat
  di tangkapan pelapor: daftar AutoFill terbuka di medan Email, dan nilai di
  medan WhatsApp tersorot biru — penanda isian AutoFill, bukan ketikan.
  Sudah diperbaiki di TIGA layar sekaligus (markupnya sama persis): tiap medan
  dapat id, name berawalan pemesan_/penyewa_, autocomplete="off", dan labelnya
  dapat for. "off", bukan "name"/"tel"/"email": yang diketik data PELANGGAN,
  diisi oleh ADMIN — kartu kontak admin yang tersalin ke sini jadi nomor orang
  lain di pesanan orang lain.
  PUTARAN KEDUA (23 Des 2026): "masih sama saja di safari, ganti type email
  nya". id/name/for/autocomplete saja TIDAK cukup. AutoFill kartu kontak Safari
  terbentuk dari JANGKAR yang dikenalinya, dan type="email" adalah jangkar
  terkuatnya — begitu satu medan dikenali sebagai alamat surel, medan teks di
  sekitarnya ikut diisi sebagai nama dan nomor. Kata "email" di name dan id
  jangkar kedua, karena heuristiknya membaca keduanya.
  Jadi di ketiga layar: type="email" → type="text" + inputmode="email", dan
  medannya berganti nama jadi "surel" (dk-surel/pemesan_surel, sw-surel/
  penyewa_surel, pd-ubah-surel/pemesan_ubah_surel).
  Yang hilang cuma gelembung validasi peramban; aturan nullable|email tetap
  berjalan di server di ketiga layar, dan ada penjaganya sendiri supaya
  penggantian ini tidak diam-diam melepas satu-satunya pemeriksaan yang
  tersisa.
  MASIH BELUM DIVERIFIKASI DI SAFARI — tidak ada cara menjalankannya dari
  sini. Yang terbukti: tidak ada penyalinan di server, dan atributnya
  benar-benar sampai ke HTML yang dirender (bukan cuma ada di sumber Blade —
  penjaganya memeriksa keduanya, karena yang berbasis berkas saja akan lolos
  hampa kalau medannya ada di cabang @if yang tidak menyala).
  Kalau MASIH terjadi sesudah ini, yang tersisa dicoba: buang inputmode sama
  sekali, dan/atau beri tiap medan name acak per render. Keduanya mengorbankan
  sesuatu, jadi jangan dipakai sebelum terbukti perlu.
  Tiga mutasi mati: melepas atribut medan WhatsApp, mengembalikan type="email",
  mencabut aturan nullable|email dari server.
```

```
[RINGAN] sewa-baru — kepala "Penyewaan tercatat" separuh kosong (23 Des 2026)
  Munculkan: simpan satu sewa, lihat kartu "Penyewaan tercatat"
  Terjadi:   dua kartu angka 262px sementara label terpanjangnya 120px —
             separuh kanan tiap kartu putih
  Seharusnya: terisi
  Rugi:      tampilan
  Sudah diperbaiki: tiap kartu dapat ikon bertint 36px SEBARIS dengan teksnya
  (dompet dan kalender). Mengecilkan kartunya tidak dipilih: keduanya berbagi
  satu baris yang lebarnya sudah dipatok 34rem, jadi yang mengecil cuma
  memindahkan ruang kosongnya ke antara keduanya. Bertint, bukan ikon
  telanjang — kotak yang cuma memuat ikon font terhitung wadahKosong oleh
  periksa-rapi.js karena ::before tidak terlihat olehnya, dan itu sudah pernah
  menggigit di .sw-tuntas-ikon pada layar yang sama.
  Cacat KEDUA yang ikut tertangkap saat membaca markupnya: kalimat kodenya
  ditempel apa adanya ("— {kendaraan} untuk {nama}."), jadi pesanan tanpa nama
  kendaraan menyisakan spasi ganda, dan pesanan tanpa keduanya berakhir dengan
  tanda pisah yang tidak menunjuk apa pun. Kini dirakit.
  Yang TIDAK diubah, dan sempat saya kira cacat: "Kode X — untuk gass." tanpa
  nama kendaraan. Itu bentuk yang benar untuk pesanan yang unitnya memang
  belum ada; menambahkan kalimat penjelas berarti mengarang sebab yang tidak
  diketahui layar ini.
  Penjaganya dipecah DUA uji, bukan satu dengan dua bagian: Http::fake
  dicocokkan berurutan dan menumpuk, jadi fake kedua dalam satu uji tidak
  pernah menang — bagian keduanya akan lolos hampa. Ketahuan saat ujinya
  ditulis, bukan belakangan.
  Diukur 9x bersih di 390/768/1280, PNG-nya dibuka, dua mutasi mati.
```

```
[RINGAN] sewa-baru/bantu-bayar — kotak pilih "Yang ditagih" menganga (23 Des 2026)
  Munculkan: buka Catat Sewa / Bantu bayar di 1280, lihat baris "Yang ditagih
             sekarang"
  Terjadi:   kotak pilihnya selebar 750px sementara isinya dua puluh huruf
             ("Uang muka (DP) — 30%")
  Seharusnya: lebar itu terisi
  Rugi:      tampilan — DAN waktu di telepon: pilihan yang tersembunyi di
             balik kotak harus dibuka dulu untuk dibacakan satu per satu
  Sudah diperbaiki: kotaknya diganti EMPAT PIL berderet yang menyebut angkanya
  (pilihanJenis() di kedua komponen; aria-label memuat kalimat utuhnya, jadi
  semua jarum uji lama tetap jatuh di tempatnya). Mengecilkan kotaknya tidak
  dipilih karena itu cuma memindahkan lubangnya ke kanan — kartu "Nominalnya"
  lebarnya sengaja dipatok.
  Tiga bentuk dicoba dan DIPOTRET sebelum yang terakhir dipakai:
   1. empat kolom grid sama lebar (127px) — pil uang muka, satu-satunya yang
      memuat angka, pecah EMPAT baris sementara tetangganya dua;
   2. flex-wrap — pil keempat turun sendirian dan flex-grow melebarkannya
      jadi 530px, terbaca sebagai tombol raksasa;
   3. nowrap di >=1100 + dua-dua di bawahnya — dipakai. Ambangnya 1100 bukan
      768 karena di 768 kolom kirinya tinggal +-410px.
  Satu kata dibuang karena TERUKUR, bukan selera: dengan "angkanya saya
  sebutkan" lebar alami keempat pil 543px, lewat 13px dari 530px yang ada, dan
  keempat keterangan pecah dua baris karenanya — termasuk "Rp 5.000.000" yang
  jadi "Rp" lalu "5.000.000". Tanpa kata itu 491px dan semuanya muat sebaris.
  Lubang KEDUA yang ikut tertangkap: jumlah pilnya tidak tetap ("Cicilan" cuma
  ada kalau Orcha mengizinkan), dan tiga pil di grid dua kolom meninggalkan
  satu sel kosong di kanan bawah — terpotret di 768 pada Bantu bayar. Pil
  ganjil terakhir kini mengisi barisnya. Tujuh angka tidak menangkap keduanya:
  sel yang tidak pernah ada elemennya bukan wadah kosong.
  Diukur 22x bersih di 390/768/1280, PNG-nya dibuka di tiap putaran, dua
  mutasi mati.
```

```
[RINGAN] bayar-gaya — kolom kanan jalur DOKU menggantung (23 Des 2026)
  Munculkan: buka panel Lewat DOKU di Catat Sewa, lebar 1280
  Terjadi:   tombol ungu "Buatkan halaman bayarnya" berakhir di tengah panel
             dengan ±600px baris menganggur di kanannya, dan dasarnya tidak
             bertemu dasar kolom kiri — panelnya align-items:start
  Seharusnya: kedua kolom setinggi baris, kalimat di atas, tombol menempel
             dasar dan selebar kolomnya
  Rugi:      tampilan; ketujuh angka tidak menyentuhnya
  Sudah diperbaiki, dan bentuknya SAMA dengan jalur transfer: dua kartu putih
  bergaris rambut bersebelahan, pembungkusnya telanjang.
  Perbaikan pertama menolak memberi kartu pada kolom kanan, dengan alasan panel
  luar DOKU sudah berbingkai dan kartu di dalam kartu membuat keduanya berhenti
  berarti. Pemilik proyek mengusulkan jalan ketiga yang tidak terpikir waktu itu
  — "bagaimana kalau di buat card terpisah seperti transfer bank?" — yaitu
  membuang BINGKAI LUARNYA, bukan kartunya. Keberatannya hilang bersama bingkai
  itu, jadi penjaganya DIBALIK: yang tadinya melarang padding di kolom kanan
  sekarang menuntutnya, dan menuntut pembungkusnya telanjang.
  Isi kolom KIRI tetap start di dalam kartunya: keterangan "Tanyakan dulu, lalu
  pilih" milik kotak pilih tepat di atasnya. Yang diratakan tinggi KARTUNYA,
  bukan isinya.
  Ambang dua-kolomnya tetap 992px dan itu dihitung ulang, bukan dibiarkan:
  padding 2×14px yang lepas dari panel seluruhnya jatuh ke kolom kanan (kolom
  kiri lebar tetap), 231 → 259px, lalu kartu kolom kanan mengambil 2×16px lagi
  → 227px untuk tombol yang butuh 244px. Paddingnya pindah, tidak hilang.
  Diukur 9× bersih (390/768/1280 × sewa-tuntas-doku, -kosong, sewa-bantu-doku),
  PNG-nya dibuka, mutasinya mati.
```

```
[SEDANG] daftarkan.blade.php — lembar serah "Rombongan terdaftar" (23 Des 2026)
  Permintaan pemilik proyek: "perbaiki tampilan nya supaya lebih rapi, menarik,
  dan clean. pastikan tidak ada space kosong. buat seperti sewa kendaraan supaya
  seragam dan bantuan pembayaran"
  Sudah dikerjakan. Kepalanya kini seragam dengan "Penyewaan tercatat": ikon
  lingkaran 56px bertint, judul, ket, dan dua kartu angka BERIKON sebaris
  (Peserta, Total tagihan). Kartu serah jadi dua kolom — kode di kiri, tautan di
  kanan, masing-masing dengan tombol salinnya; separuh kanan yang dulu putih
  terisi oleh pekerjaan yang memang dilakukan di sini. Bantuan pembayaran
  ditambahkan sebagai TAUTAN ?bantu=1 ke halaman detail, bukan panel kedua:
  mesin bantu bayar trip sudah lengkap di sana (transfer, DOKU, cicilan), dan
  salinan keduanya akan menyimpang suatu hari. OrchaPendaftaranDetail menerima
  ?bantu=1 di render(), bukan mount() — bukaBantuBayar() membaca
  tagihan.jenis_disarankan dari $this->data, yang belum ada saat mount.

  EMPAT cacat ditemukan dengan MENGUKUR, dan tak satu pun tersentuh tujuh angka
  periksa-rapi.js (keenam pengukuran melaporkan BERSIH sepanjang waktu):
   1. "Rp 31.500.000" pecah dua baris di 768 dan 1280. Yang membacanya menduga
      digit yang hilang, dan angkanya adalah seluruh tagihan satu rombongan.
      → nowrap + basis kartu 12,5rem. Diperbaiki juga di sewa-baru: kartunya
      berbentuk sama persis dan cuma belum pernah memuat angka sepanjang itu.
   2. Tombol "Catat DP yang sudah masuk" menonjol 14px keluar kotak kuningnya
      di 390 (kanan=348, kotak=334). .dk-kotak flex, anak flex min-width:auto.
      → .dk-kotak > span { min-width: 0 } + bentuk pendek "Catat DP masuk".
   3. Sesudah (1), kedua kartu angka BERTUMPUK di 1280 — lebih kosong, bukan
      kurang. Sebabnya .dk-tuntas anak flex: ia menyusut ke lebar isinya
      (terukur 394px), bukan ke 544px yang dijanjikan max-width.
      → width: 100% dinyatakan.
   4. Tombol terbaca "Catat DP  yang sudah  masuk" — .dsb-tombol punya gap, dan
      tiap potongan teks di antara dua elemen jadi item flex tersendiri.
      → seluruh teks dibungkus satu <span>.

  Alat ukurnya sendiri sempat SALAH-LULUS, dan itu yang paling mahal:
  PratinjauDaftarkanHasilTest mula-mula mengambil beforeEach milik
  OrchaDaftarkanRombonganTest lewat require_once. Fungsi biasa ikut terbawa,
  tetapi beforeEach Pest TERIKAT pada berkas yang memanggilnya — jadi Http::fake
  tidak pernah terpasang, simpan gagal TANPA galat validasi (assertHasNoErrors
  tetap hijau), dan tangkapannya berisi FORMULIR. Penegasan
  toContain('Rombongan terdaftar') tetap lolos karena kalimat itu ada di
  komentar CSS yang ikut terender. Jarumnya kini '>Salin tautan<' — markup,
  bukan komentar — dan tiruannya disalin ke berkasnya sendiri.

  Diukur 12× bersih (390/768/1280 × dua keadaan tautan × tujuh angka + probe),
  PNG-nya dibuka tiap putaran — itu yang menemukan keempat cacat, bukan
  angkanya. Dua penjaga baru dimutasi: keduanya merah saat CSS-nya dicabut,
  hijau lagi sesudah view:clear.

  SISA, belum dikerjakan:
  [RINGAN] tiga tombol kaki ("Daftarkan rombongan lain", "Lihat di daftar",
  "Kirim lewat WhatsApp") berjenjang di 390 — flex-wrap dengan rata kanan.
  Bukan bawaan pekerjaan ini; sudah begitu sebelumnya.
```

```
[BERAT] Bentrok nama properti vs aksi Livewire — tombol mati TANPA jejak (23 Des 2026)
  Dilaporkan: "saat di klik cari tidak jalan padahal sebelumnya ada
              pendaftaran joko juga di pendaftaran trip"
  Munculkan: klik "Cari" di Daftarkan Rombongan, atau tombol Puas/Biasa
             saja/Kecewa di /lacak-tiket
  Terjadi:   tidak terjadi apa-apa. Tidak ada galat di konsol, tidak ada baris
             di log Laravel, dan SELURUH uji PHP tetap hijau — ->call('nama')
             memanggil metodenya langsung dan melewati sisi JS seluruhnya
  Seharusnya: metodenya dipanggil
  Rugi:      alur macet. Di Lacak Tiket: penilaian pelanggan TIDAK PERNAH
             tersimpan, dan tidak ada yang tahu

  Sebabnya dibaca di vendor, bukan diduga:
    wire-wildcard.js    → Alpine.evaluate(el, "$wire." + directive.expression)
    generateWireObject  → get(): ... else if (property in state)
                                     return state[property];
                                 else return getFallback(component)(property)
  wire:click="namaAksi" BUKAN pemanggilan metode: ia EKSPRESI $wire.namaAksi,
  dan proxy $wire memeriksa state — data properti publik — SEBELUM fallback
  yang memanggil metode di server. Alpine hanya memanggil hasil yang berupa
  fungsi, jadi:
    tanpa argumen  → tombol mati diam-diam      (cariPemesan)
    dengan argumen → nilai properti dipanggil sebagai fungsi → TypeError
                     (nilai(3) di LacakTiket)

  Dibuktikan di peramban, A/B pada tangkapan pratinjau yang Livewire-nya hidup:
    sebelum: cariPemesan=NILAI ""   simpan=DIPANGGIL  nama=NILAI ""
    sesudah: cariPemesan=DIPANGGIL  simpan=DIPANGGIL  nama=NILAI ""
  Probe-nya disimpan: tests/browser/periksa-aksi-wire.js

  Diperbaiki dengan mengganti nama PROPERTINYA, bukan metodenya — Blade-nya
  yang memanggil aksi, jadi nama kata kerja itu yang harus menang:
    OrchaDaftarkanRombongan  $cariPemesan → $pemesanCari
    LacakTiket               $nilai       → $nilaiDipilih

  LacakTiket TIDAK dilaporkan siapa pun: ia ditemukan oleh pemindai yang lahir
  dari cacat pertama. Tombol yang melempar di konsol terlihat persis seperti
  tombol yang belum diklik.

  PenjagaBentrokNamaLivewireTest memindai 212 komponen + seluruh Blade, dan
  hanya melarang kesamaan yang NAMANYA DIPAKAI SEBAGAI AKSI — kesamaan yang
  tidak pernah dipakai begitu tidak merugikan siapa pun, dan melarangnya akan
  memaksa penggantian nama di layar produk yang tidak boleh disentuh
  (PemesananrscForm::total tersisa sengaja, dan aman). Pemindainya menegaskan
  ia menemukan sesuatu — ≥100 komponen dan >100 KB Blade — supaya tidak lolos
  hampa. Dimutasi dua arah: merah untuk masing-masing nama lama, hijau sesudah
  dipulihkan.

  Yang TIDAK terbukti, dan sempat saya duga dua kali sebelum membaca vendor:
  pencariannya mati karena Orcha. Jalur servernya SEHAT — diuji terhadap Orcha
  lokal sungguhan lewat komponen penuh: 2 baris untuk "joko".
```

```
[SEDANG] Daftarkan Rombongan — tab jenis rombongan (23 Des 2026)
  Permintaan pemilik proyek: "coba buatkan tabs untuk pendaftaran rombongan
  private trip, open trip dan study tour supaya admin tidak bingung nantinya"
  Sudah dikerjakan.

  Kriteria terima yang dipegang, ditulis SEBELUM mulai:
   - tiga tab berurutan Private Trip · Study Tour · Open Trip, masing-masing
     menyebut JUMLAH paketnya;
   - tab MENYARING pemilih paket, tidak menggantikannya;
   - berpindah tab tidak pernah membuang paket yang sudah dipilih;
   - saat paket dibuatkan dari RAB, pemilihnya tidak tampil — tab juga tidak.

  Yang SENGAJA tidak dibangun: tab tidak menyimpan pilihannya antar kunjungan,
  dan tidak masuk URL. Jenis rombongan sudah diketahui admin dari percakapan
  WhatsApp-nya sebelum layar dibuka; menyimpannya hanya memindahkan kebingungan
  ke kunjungan berikutnya, saat tab terbuka pada jenis yang salah.

  Bentuknya MEMAKAI ULANG pengalih bersegmen yang sudah ada di layar ini
  (Ketik / Tempel / Unggah), bukan gaya baru. Percobaan pertama memberinya
  bentuk pil sendiri dan terpotret separuh jadi: kelas .dk-tab yang saya pakai
  BERTABRAKAN dengan .dk-tab yang sudah ada di berkas yang sama, dan
  ".dk-tab button" (0,1,1) menang atas ".dk-tab-pil" (0,1,0). Yang ditambahkan
  tinggal satu aturan: lencana angka .dk-tab-angka.

  ANGKA di tiap tab bukan hiasan. Ia yang membuat jenis kosong terbaca SEBELUM
  ditekan — menggantikan baris "— belum ada paket X —" yang dulu hanya terbaca
  sesudah <select> dibuka. Aturan lama "ketiadaan yang diam terbaca sebagai
  ketidakmampuan" terjaga, bentuknya saja yang pindah.

  Tab aktif diturunkan tiga tingkat, dan urutannya menentukan: dipilih tangan →
  kategori paket yang sudah terpilih → tab PERTAMA YANG BERISI. Membuka di
  Private Trip yang kebetulan kosong membuat layar terlihat tidak punya paket
  sama sekali, lalu admin pergi membuat paket yang sudah ada.

  Satu cacat nyata ditemukan uji LAIN, bukan uji layar ini:
  [BERAT] daftarkan.blade.php — $diLuar['kategori'] dibaca langsung
    Munculkan: OrchaSewaBaruTest "rombongan dipilihkan bila tanggal itu punya
               tepat satu keberangkatan"
    Terjadi:   ViewException "Undefined array key kategori" — SELURUH layar
               putih, bukan satu baris yang hilang. Paket dari Orcha tidak
               dijamin memuat 'kategori' maupun 'tanggal_berangkat', dan
               $label[...] pada kunci yang tidak ada mati SEBELUM ?? sempat
               berguna.
    Seharusnya: kuncinya dibaca dengan ?? lebih dulu
    Rugi:      alur macet total
    Sudah diperbaiki. Jebakan yang sama persis dengan hasilPemesan.

  Diukur 3x BERSIH (390/768/1280) + probe posisi: 1280 satu baris, tiga ruas
  271x40; 390 tiga ruas bertumpuk 267x44 (target sentuh), tidak ada yang
  terpotong. PNG dibuka — itu yang menemukan bentrok kelas .dk-tab, bukan
  angkanya. Tiga penjaga dimutasi dan ketiganya mati.

  SISA, belum dikerjakan:
  [RINGAN] tab tidak menyebut jumlah paket yang TANGGALNYA sudah lewat secara
  terpisah. Paket kedaluwarsa ikut terhitung di angkanya, jadi tab bisa
  menjanjikan isi yang ternyata tidak terpakai.
```

## Isian Daftarkan Rombongan menyesuaikan jenisnya (23 Des 2026)

Permintaan pemilik proyek, menyusul tab jenis rombongan: *"untuk inputan antara
study tour, private trip dan open trip kan berbeda-beda sesuaikan — pastikan
isiannya saat dipilih tabnya juga berbeda, sekarang jangan dibuat global."*

Sumber jenisnya `jenisRombongan()`, dan urutannya menentukan: **kategori paket
yang sudah dipilih** menang, **tab** yang menentukan selama belum ada paket.
Dibedakan dari `kategoriAktif()` dengan sengaja — admin yang mengintip tab
sebelah untuk membandingkan harga tidak sedang mengganti jenis rombongannya,
dan yang akan TERSIMPAN tetap paket yang dipilihnya. Formulir study tour yang
menyimpan private trip menanyakan hal yang salah dan menyembunyikan hal yang
benar.

Yang berbeda sekarang:

| | Private Trip | Study Tour | Open Trip |
|---|---|---|---|
| Kartu 1 RAB | ditanyakan | ditanyakan | **diganti keterangan** |
| Titik jemput | kotak ketik | kotak ketik | **pemilih daftar paket** |
| Pendamping gratis | di balik tautan | **tergelar**, "Guru pendamping" | di balik tautan |
| Tab peserta | Ketik | **Tempel** | Ketik |
| Judul kartu 3 | Harga rundingan | Harga rundingan | **Harga kursi** |
| Contoh nama pemesan | nama orang | **nama sekolah** + petunjuk | nama orang |
| DP | 30% | **25%** | 30% |

DP-nya **tidak dihitung di lemon**: angkanya datang dari
`/pendaftaran/perkiraan`, yang sudah mengirim `dp_persen` dan `dp` dari config
Orcha yang sama dengan yang nanti benar-benar menagih. Dua sumber untuk satu
angka suatu hari berselisih, dan yang pertama tahu adalah pelanggan — saat
nominal yang dibacakan admin di telepon bukan nominal yang muncul di tagihan.

Medan yang tidak berlaku **disembunyikan dengan pintu pembuka**, bukan dicabut
(keputusan pemilik proyek). Panitia kantor yang ikut tanpa dibayar itu nyata,
dan tanpa pintunya satu-satunya cara menyatakannya adalah MENURUNKAN jumlah
peserta — yang membuat orangnya hilang dari kursi bus, manifes, dan riwayat
kesehatan sekaligus. Dan medan yang BERISI tidak pernah disembunyikan: medan
tersembunyi yang berisi tetap ikut terkirim.

Dua cacat nyata yang ikut tertutup:

```
[BERAT] OrchaDaftarkanRombongan — RAB yang nyasar ikut terkirim tanpa tanda
  Munculkan: pilih RAB private, lalu pilih paket open trip
  Terjadi:   kartu RAB lenyap seluruhnya (memang disembunyikan untuk open
             trip) sementara rabId tetap ikut terkirim. RAB rombongan LAIN
             terhitung terpakai: kode_pendaftaran-nya terisi, ia hilang dari
             daftar RAB siap pakai, dan modal rombongan private menempel di
             pendaftaran open trip. Tidak ada satu pun galat.
             Penjaga Orcha tidak menyala: yang ditolaknya hanya RAB berjenis
             open, sedangkan yang ditawarkan pemilih justru yang private —
             /rab/siap-pendaftaran memang mengecualikan yang open.
  Seharusnya: disebut di layar dengan tombol lepasnya, dan ditahan di simpan()
  Rugi:      uang & data — RAB rombongan lain terpakai
  Sudah diperbaiki: rabNyasar() + lepasRabNyasar(). Melepasnya mengembalikan
  angka ke PAKETNYA (angkaManual = false), berbeda dari lepasRab() biasa yang
  menyerahkan angka kepada admin.
```

```
[SEDANG] daftarkan.blade.php — paket open trip yang belum lahir dari RAB
  Munculkan: pratinjau daftarkan-open-trip.html, 1280px — PNG-nya dibuka
  Terjadi:   rabDitanya() membaca per_keberangkatan di RAB paketnya; paket
             tanpa RAB membuatnya terbaca false, jadi pemilih RAB tergelar
             lengkap dengan daftar RAB PRIVATE di dalamnya — justru di tempat
             yang paling tidak boleh menautkannya.
  Seharusnya: tanpa RAB paket, kategorinya yang memutuskan
  Rugi:      pintu masuk ke cacat BERAT di atas
  Sudah diperbaiki. TUJUH ANGKA MELAPORKAN BERSIH untuk halaman itu — yang
  menemukannya mata, di PNG-nya.
```

Satu jebakan yang lahir dari perubahan ini sendiri dan tertangkap sebelum
dikirim: `tempel()` dulu menyetel `caraPeserta` langsung untuk mengembalikan
layar ke tab baris. Dengan bawaan "tempel" milik study tour, setelan itu
diabaikan `caraAktif()` — empat puluh nama yang baru ditempel tidak terlihat
satu pun, dan yang membacanya menempelkannya lagi. Persis kerusakan yang
dicegah `tempel()` dulu, dalam bentuk baru. Sekarang lewat `pilihCara()`.

Diukur 9x BERSIH (study tour / private trip / open trip × 390/768/1280), tanpa
baris `TIDAK SAH`; PNG ketiganya dibuka. Pratinjaunya bertambah tiga berkas,
satu per jenis — karena yang berubah justru JUMLAH isian yang tergelar, dan
kartu 4 turun dari tiga kolom ke dua. Enam mutasi dijalankan, semuanya mati.
Uji barunya `OrchaRombonganPerJenisTest` (21 uji).

SISA, belum dikerjakan:
[RINGAN] kotak "Peserta gratis" untuk private/open trip belum punya petunjuk
sedetail versi study tour — teksnya memakai kalimat umum "Yang gratis tetap
dapat kursi dan masuk manifes".
[RINGAN] jenisnya belum menyesuaikan apa pun di kartu 3 selain judulnya. Open
trip yang harganya sudah tayang masih menawarkan "Ubah manual" sejajar dengan
private trip, padahal akibatnya berbeda: di open trip ia membuat satu
pendaftaran berharga lain dari yang dibaca pelanggan di website.

## Teks bantu dipangkas, dan tidak lagi di SETIAP medan (23 Des 2026)

Pemilik proyek, menyusul perubahan di atas: *"terlalu banyak teks pita seperti
contoh 'Tulis nama sekolah atau yayasannya — itu yang tercetak di surat
konfirmasi dan tagihan…' yang membuat kelihatan susah dipahami"*, lalu
*"teks pita diberikan ke beberapa inputan saja, jangan semua"*.

Keluhannya benar dan sebagiannya saya sendiri yang menambah. Dua aturan yang
dipakai, dan keduanya menjawab dua kalimat itu:

1. **Kalimat pertama menyebut keadaan atau tindakan; alasannya pindah ke
   komentar kode.** Alasannya tidak dibuang — ia justru tempatnya di sana,
   karena yang perlu tahu "kenapa begitu" adalah yang akan mengubahnya, bukan
   admin yang sedang mendaftarkan rombongan.
2. **Keterangan di bawah medan hanya untuk medan yang benar-benar
   membutuhkannya.** Keterangan di bawah SETIAP medan membuat tidak ada satu
   pun yang menonjol: yang benar-benar menentukan — nomor WhatsApp, sumber
   angka uang, sisa kursi — tenggelam di antara kalimat yang cuma mengulang
   labelnya.

Yang keterangannya DIBUANG seluruhnya: kode rujukan, catatan, catatan
internal, dan pendamping gratis (hitungan hidupnya "N berangkat, M ditagih"
tetap ada — itu angka, bukan penjelasan). Email keterangannya **pindah ke
kurung labelnya** jadi "(opsional — untuk faktur pembayaran)": akibat
kosongnya tetap terbaca di tempat yang sama, yang hilang cuma satu baris abu
lagi di bawah kotak.

Yang TETAP punya keterangan, dan alasannya: nomor WhatsApp (ke sanalah kode
dan tautannya dikirim), ketiga kotak uang (menyebut SUMBER angkanya — itu
keadaan, bukan penjelasan), jumlah peserta (sisa kursi), total tagihan
(rincian + DP), titik jemput (membawa tautan pintu keluarnya), dan nama
pemesan hanya pada study tour.

Sub-judul keempat kartu dan bilah sumber angka ikut dipangkas — keduanya
terlewat dari pindaian pertama saya karena bukan `.dsb-label-ket` maupun
`.dk-kotak`.

Terukur, bukan dikira — tinggi halaman pratinjau:

| | 390px | 1280px |
|---|---|---|
| study tour | 5595 → **4994** (−11%) | 3537 → **3296** (−7%) |
| open trip | 5579 → **5123** (−8%) | 3593 → **3305** (−8%) |

12x BERSIH (tiga jenis + lembar serah × 390/768/1280), PNG dibuka.

Tiga jarum uji ikut disesuaikan, dan ketiganya DISENGAJA, bukan dilonggarkan:
`'faktur pembayarannya tidak terkirim'` → `'untuk faktur pembayaran'` (kalimatnya
pindah ke label, faktanya tetap di layar); penjaga "Jangan kirim tautan ini"
mengikuti tanda bacanya yang berubah; dan "lahir sebagai draf" sempat merah
karena pemenggalan barisnya — `assertSee` membaca teks terender apa adanya,
termasuk baris barunya, jadi jarum tiga kata tidak boleh terpotong newline.

## Baris peserta PERTAMA mengikuti pemesan (23 Des 2026)

Permintaan pemilik proyek: *"pada inputan 1 nama titik jemput mengikuti
pemesan, baru yang ke-2 dst itu jika ada tambahan peserta input manual."*

Yang diselesaikannya nyata: rombongan dua-tiga orang tersimpan dengan manifes
KOSONG, padahal nama pemesannya sudah ada di layar. Admin membaca "namanya
boleh menyusul", menutup layar, dan yang mencari namanya adalah tour leader di
pagi keberangkatan.

Aturannya satu arah dan punya rem: **yang ditimpa hanya baris 1 yang masih
kosong, atau yang isinya masih SAMA PERSIS dengan nilai pemesan sebelumnya.**
Tanpa rem itu, membetulkan satu huruf di "Nama pemesan" akan menghapus nama
yang sudah diketik admin di baris 1 — mis. pemesan "Bu Sri" yang mendaftarkan
"Bapak Hartono". Nilai lamanya ditangkap di `updating()` dan disimpan di
properti **private**, jadi tidak ikut diserialkan: ia cuma hidup di dalam satu
permintaan.

**Study tour: titik jemputnya ikut, NAMANYA tidak.** Sejak putaran sebelumnya
"Nama pemesan" di study tour memang diminta berisi nama SEKOLAH — itu yang
ditagih dan tercetak di surat konfirmasi. Menyalinnya ke baris peserta berarti
"SMA Negeri 1 Klaten" berdiri di manifes panggil-nama sebagai penumpang, lalu
tour leader memanggilnya di pagi keberangkatan dan tidak ada yang menyahut.
Titiknya tetap ikut: "halaman sekolah" memang titik yang benar untuk peserta
pertama, siapa pun dia.

Tiga pintu masuk, satu jalur: ketikan tangan (`updated`), pemesan yang dipilih
dari pencarian (`pakaiPemesan`), dan nama yang datang dari RAB (`updatedRabId`).
Kalau salah satunya dilewatkan, "baris 1 mengikuti pemesan" jadi aturan yang
berlaku setengah waktu — dan aturan setengah waktu tidak bisa dipelajari.

`nama` dan `titikJemput` ketikan pindah ke **`wire:model.blur`**. Polos, nilainya
baru sampai ke server pada aksi berikutnya dan baris 1 terisi entah kapan;
`.live` membayar satu perjalanan bolak-balik tiap ketukan di borang terpanjang
di lemon. `.blur` mengirimnya sekali, saat medannya ditinggalkan — tepat saat
namanya memang sudah selesai diketik.

Dan satu **jaring terakhir di `simpan()`**, yang hanya mengisi baris yang masih
kosong: admin yang mengetik nama lalu LANGSUNG menekan Simpan mengirim keduanya
dalam satu permintaan yang sama, sehingga `updated()` belum pernah berjalan
untuk nama itu.

Keterangannya lewat **placeholder** baris 1 ("Sama dengan pemesan"), bukan baris
keterangan baru — teks bantu hanya di beberapa medan, dan placeholder itu cuma
terlihat selama barisnya memang kosong, yaitu persis saat keterangannya masih
dibutuhkan.

Satu uji LOLOS HAMPA di putaran pertama dan ketahuan lewat mutasi: uji "menyimpan
mengisi baris pertama yang masih kosong" menyetel `nama` paling akhir, sehingga
hook `updated()` sudah mengisi baris 1 lebih dulu dan jaring di `simpan()` tidak
pernah tersentuh — hijau untuk kode yang dicabut. Sekarang baris 1 dikosongkan
SESUDAH namanya diisi, satu-satunya cara menirukan "keduanya tiba dalam satu
permintaan".

Empat mutasi dijalankan, keempatnya mati. 9x BERSIH (390/768/1280 x tiga jenis),
PNG dibuka: baris 1 "Sama dengan pemesan", baris 2–3 "Nama lengkap".

SISA, belum dikerjakan:
[RINGAN] baris 1 tidak ikut TERHAPUS kalau nama pemesannya dikosongkan lagi —
ia menyisakan nama lama. Jarang, karena mengosongkan nama pemesan berarti
borangnya memang ditinggalkan.
[RINGAN] jenis kelamin pemesan tidak ikut, karena layar ini memang tidak
menanyakannya di kartu 2.

---

## Open trip TETAP punya RAB — kalimatnya yang salah, bukan mekanismenya

Koreksi pemilik proyek, 23 Des 2026, atas kalimat yang tergelar di kartu 1:

> "Open trip tidak menautkan RAB ke satu rombongan."

Terbaca sebagai **"open trip tidak punya RAB"**, dan itu keliru. Contoh yang
diberikan pemilik: `RAB-2612-4FXU` · *Open Trip Banyuwangi (Kawah Ijen Start
Jakarta) 4D3N* jalan tiap akhir pekan sampai Maret dengan harga yang sama tiap
tanggalnya; rekap keuangannya dikelompokkan per tanggal keberangkatan, dan RAB
serta itinerary-nya tidak pernah berganti.

**Mekanismenya sudah benar dan tidak diubah** — dibuktikan di Orcha, bukan
diduga: `KeuanganTrip::pendaftaran()` menarik pendaftar lewat
`travel_package_id` RAB-nya (`app/Support/Rab/KeuanganTrip.php:145`) lalu
menyaringnya ke `tanggal_berangkat` yang sama dengan tanggal RAB (baris 154).
Tidak ada `rab_id` sama sekali di kueri itu. Jadi yang memang tidak ada cuma
tautan satu-lawan-satu; RAB-nya ada dan mengatur seluruh keberangkatan.

Ruginya kalau kalimatnya dibiarkan: admin membaca "tidak punya RAB", lalu
membuatkan RAB BARU untuk satu rombongan open trip — dan RAB itu terhitung
sebagai bus kedua yang tidak pernah jalan.

Kartu 1 sekarang punya **tiga kalimat, bukan satu**, karena tindakannya berbeda:

| Keadaan | Yang dikatakan |
|---|---|
| paket belum dipilih | "RAB-nya mengikuti paketnya" — pilih paketnya dulu |
| paket punya RAB | "RAB-nya sudah ditentukan paket ini: **RAB-2612-4FXU**" + satu RAB untuk seluruh tanggal, rekap per tanggal berangkat |
| paket belum punya RAB | "Paket yang dipilih belum punya RAB" — bukan digeneralisasi jadi "open trip tidak punya RAB" |

Kodenya DISEBUT: itu yang dicari admin saat hendak membuka itinerary atau
Keuangan Trip-nya, dan tanpa kode ia akan mengira harus bikin baru.

### Satu cacat yang ditemukan PNG, bukan tujuh angka

[DIPERBAIKI] Kepala kartu 1 **membantah isinya**. Kotaknya berkata "RAB-nya
sudah ditentukan paket ini", sementara dua baris di atasnya kepala kartu masih
berbunyi "Yang sudah disetujui dan **belum dipakai rombongan lain**" — janji
tentang pemilih yang tidak tergelar, DAN kebalikan dari yang benar, karena RAB
open trip justru dipakai bersama seluruh keberangkatan. Tujuh angka kerapian
melaporkan BERSIH. Sekarang kepalanya ikut jenisnya: "RAB yang mengaturnya /
Ditentukan paketnya, bukan dipilih di sini", dijaga uji "kepala kartu RAB tidak
membantah isinya".

Dua mutasi dijalankan pada syarat percabangannya (`@elseif ($rabPaket !== [])`
→ `true`, `@if ($paketId === '')` → `false`), keduanya mati (2 uji merah
masing-masing). Putaran pertama mutasinya SELAMAT palsu — `perl -pi -e` di
dalam tanda kutip ganda menginterpolasi `$rabPaket` jadi kosong, jadi polanya
tidak pernah cocok dan berkasnya tidak pernah berubah. Mutasi yang "selamat"
wajib dibuktikan benar-benar terpasang sebelum dipercaya.

Pratinjau open trip diberi RAB (`'rab' => ['kode' => 'RAB-2612-4FXU', …]`),
karena tanpa itu yang terukur justru cabang terpendek.

SISA, belum dikerjakan:
[RINGAN] kartu 3 open trip masih memakai kata private trip saat harganya nol:
"Paket ini belum berharga di sistem; isi **harga rundingannya**". Open trip
dijual per kursi, bukan dirundingkan. Hanya muncul kalau paketnya memang belum
berharga, yang untuk open trip sungguhan seharusnya tidak terjadi.

---

## Kartu 2: keterangan asal-usul paket dipindah keluar dari kolom paket

Tangkapan pemilik proyek, 23 Des 2026. Kotak kuning "Paket ini tidak lahir
dari RAB" berdiri di dalam kolom paket yang cuma setengah lebar, jadi kalimat
satu baris itu pecah jadi **tiga** — dan karena kolom tanggal di sebelahnya
berhenti di baris petunjuknya, dua pertiga lebar kartu di sampingnya kosong.

Lubang itu bukan sekadar selera: kotak kuning yang berdiri sendiri di separuh
kiri terbaca seperti **galat milik isian paket**, padahal ia keterangan
tentang paket yang sudah dipilih dengan benar.

Dipindah ke `col-12` sesudah kedua kolom. `.dk-kotak` membawa
`margin-bottom: 14px` untuk tumpukan di dalam satu kolom; dipakai sebagai
kolom terakhir di dalam `row g-3`, margin itu menumpuk di atas jarak kisinya
dan lubangnya cuma pindah ke dasar kartu — jadi ada kelas `.dk-kotak-baris`
yang mencabutnya.

Terukur, bukan dilihat (probe DOM di 1280):

```
kolomPaket=143  kolomTanggal=143  bedaTinggi=0
kotakDiDalamKolomPaket=false  lebarKotak=830/846  barisTeksKotak=2
```

Sebelumnya kotaknya 3 baris di separuh lebar; sekarang 2 baris selebar baris,
dan kedua kolom sama tinggi. Di <992px keduanya menumpuk, jadi tidak ada sisi
yang bisa berlubang.

**Pratinjau baru `daftarkan-open-trip-tanggal`**, karena tidak satu pun
pratinjau lama menirukan keadaannya: dibutuhkan paket BERTANGGAL BANYAK (agar
kolom tanggal tergelar) yang BELUM lahir dari RAB (agar kotak kuningnya
tergelar). Tiga pratinjau lama berkolom tunggal — di sana kotaknya memang
sudah selebar baris, jadi cacatnya tidak pernah muncul.

12x BERSIH (390/768/1280 x empat pratinjau).

### Nama paket terpotong di tengah huruf

`<select>` bawaan memotong "Open Trip Dieng Sunrise (UJI COBA) · 21 Des 2026"
jadi **"· 21 D"** — dan "21 D" terbaca seperti memang begitu bunyinya.
Ditambahkan `text-overflow: ellipsis` pada `select.dsb-isian` di kartu ini
(terbukti berlaku: `textOverflow=ellipsis overflow=clip lebarPemilih=407`).

Elipsis TIDAK memanjangkan tempatnya — ia cuma mengatakan ada yang terpotong.
Melebarkan kolom paket jadi `col-lg-7` sengaja TIDAK diambil: kolom tanggal
memuat "21 Des – 23 Des 2026 — sisa 12 kursi", yang di `col-lg-5` justru ikut
terpotong. Menukar satu potongan dengan potongan lain bukan perbaikan.

Batas yang perlu diingat: nilai `wire:model` tidak tergambar di berkas
pratinjau (Livewire menghidrasi ulang dari snapshot komponen kosong), jadi
elipsisnya tidak bisa dibuktikan lewat PNG — yang dibuktikan aturan CSS-nya
benar-benar berlaku pada elemennya.

---

## Kartu 2 lanjutan: pita tab keluar dari kolom paket, kolomnya jadi 7/5

Tangkapan kedua pemilik proyek, 23 Des 2026, memperbesar kedua kolomnya. Dua
cacat yang tujuh angka tidak menyentuhnya:

1. **Dua pemilih setara tergambar bertingkat.** Pita tab jenis rombongan duduk
   di DALAM kolom paket, jadi ia menambah ~54px tinggi hanya di kolom kiri —
   pemilih paket turun jauh di bawah pemilih tanggal yang sebaris dengannya.
2. **Ruas tab terpotong sendiri.** Dibagi tiga di kolom setengah lebar, tiap
   ruas tinggal ~130px, dan `overflow: hidden` miliknya sendiri memotong
   "Private Trip" beserta angkanya.

Pitanya dipindah ke luar `.row`, selebar kartu: ruasnya jadi ~280px dan kedua
pemilih kembali sebaris.

**Kolomnya jadi 7/5, bukan 6/6**, dan ini yang akhirnya menyelesaikan nama
paket yang terpotong. Elipsis yang dipasang putaran sebelumnya hanya
MENGATAKAN ada yang terpotong; lebar yang dibagi rata memang memotong yang
panjang sambil menyisakan ruang pada yang pendek. Terukur di 1280:

```
bedaTinggiKolom=0  bedaAtasPemilih=0
paket:   ruang=411  teks=333  muat=true
tanggal: ruang=270  teks=240  muat=true
ruasTabTerpotong=0
```

Teks terpanjang diukur dengan font pemilihnya sendiri lewat canvas
`measureText`, bukan ditaksir dari jumlah huruf.

Petunjuk kolom tanggal dipendekkan jadi satu baris — "{n} rombongan belum
berangkat" mengulang apa yang sudah terbaca saat daftarnya dibuka, dan baris
keduanya itulah yang membuat kolom tanggal lebih tinggi daripada kolom paket.

### Penjaga yang mengunci angka, bukan maksud

`OrchaRombonganTanggalTest > paket dan tanggal berdiri bersebelahan` dulu
menuntut `col-lg-6` di kedua sisi. Itu menjadikan perbandingan lebar sebagai
ATURAN padahal ia pengukuran, dan uji yang merah hanya karena perbandingannya
digeser mengajari orang untuk tidak mengukurnya lagi. Sekarang ia menuntut
yang sebenarnya penting: jumlah pecahannya tepat 12, masing-masing >= 4, dan
lajur paket tidak boleh lebih sempit daripada lajur tanggal.

12x BERSIH (390/768/1280 x empat pratinjau).

### Catatan alat ukur

`ukur.mjs` menggantung kalau Chrome headless-nya dinyalakan di pemanggilan
bash yang BERBEDA dari loop pengukurannya — tiga kali berturut-turut dalam
sesi ini. Nyalakan Chrome dan jalankan loop-nya dalam satu perintah.

## Lembar serah rombongan: berseksi, dan bantu bayarnya dibangun di tempat

Keluhan pemilik proyek 23 Des 2026, dua tangkapan lembar serah disandingkan
dengan Catat Sewa: "tampilan nya masih belum sama seperti gambar 3. perbaiki
supaya rapi, menarik, dan clean. pastikan tidak ada space kosong dan seragam
dengan gambar 3." Lalu, di tengah putaran: "buatkan juga untuk bantu bayar ada
transfer bank dan lewat doku sama seperti bantu bayar di sewa kendaraan."

### Yang membuat kedua layar terbaca berbeda

Bukan warnanya dan bukan jaraknya. Di Catat Sewa isi kartu hasilnya BERSEKSI —
tiap blok punya kepala berikon yang menyebut untuk apa blok itu ada. Di lembar
serah isinya setumpuk pita berwarna, satu kotak hijau, dan satu label abu-abu
sebesar huruf kaki: tiga bentuk berbeda untuk tiga hal yang sama-sama "lakukan
ini sekarang". Mata tidak punya pegangan, jadi semuanya dibaca ulang dari atas
setiap kali.

Tiga seksi sekarang, bentuknya satu (`.dk-seksi`): "Yang dikirim ke pemesan",
"Bantu bayar", "Pesan yang akan dikirim". Kakinya rata TENGAH — dulu rata
kanan, satu-satunya blok di kartu itu yang rata kanan.

### Tautan ?bantu=1 DICABUT, panelnya dibangun di layar yang sama

Putaran sebelumnya menaruh tautan ke halaman rincian, dengan alasan "mesinnya
sudah lengkap di sana". Alasan itu benar tentang mesinnya dan salah tentang
tempatnya: menempuh tautan itu berarti meninggalkan layar yang sedang memegang
kode pemesanan dan tautan riwayat kesehatan yang BELUM SEMPAT DIKIRIM — dua
hal yang jadi alasan layar ini ada, pada telepon yang masih tersambung.

`?bayar=1` TETAP ada: ia untuk uang yang SUDAH masuk, dan mencatatnya memang
pekerjaan halaman rincian.

Yang dibangun jalurnya, BUKAN salinan mesinnya:

- gayanya berkas yang sama dengan Catat Sewa dan halaman rincian penyewaan
  (`penyewaan/partials/bayar-gaya`), lewat pembungkus `.sw-bayar-blok`;
- kirimannya endpoint yang sama dengan halaman rincian
  (`POST /pendaftaran/{id}/bayar-doku`);
- angkanya dari `GET /pendaftaran/{id}` — uang muka TIDAK pernah dihitung di
  lemon, karena study tour memakai `dp_persen_study_tour` (25%) sementara trip
  biasa 30%. Lemon yang menghitung sendiri akan menyebut angka lebih besar
  daripada tagihan sebenarnya, lewat telepon, pada rombongan empat puluh anak.

Kegagalan mengambil tagihan DIAM — tidak menyentuh `$galat`. Pendaftarannya
sudah tersimpan; pita merah di kepala layar akan membuat admin mendaftarkan
ulang rombongan yang sudah ada.

### `pilihBantuCara`, bukan `pilihCara`

Layar ini sudah punya `pilihCara()` sendiri — ia memilih cara MENGISI peserta.
Ketahuan `php -l` ("Cannot redeclare"), bukan mata.

### Uji mutasi (keduanya menyentuh uang, keduanya MATI)

- `nominalDitagih()['dp']` diganti `round(total * 0.30)` → "uang muka yang
  dibacakan DARI ORCHA" merah.
- `if ($sisa > 0 && $nominal > $sisa)` diganti `if (false)` → "nominal
  'sebagian' yang melebihi sisa ditolak SEBELUM dikirim" merah.

Angkanya: pint 1039 PASS · 4204 lulus, 7 merah patokan lama `Auth\*` ·
12x BERSIH (390/768/1280 x empat pratinjau: siap, lokal, transfer, doku).
PNG 1280 jalur transfer dan jalur DOKU dibuka dan dibaca.

### Sisa yang DICATAT, belum dikerjakan

- [RINGAN] `penyewaan/partials/bayar-gaya.blade.php` kini dipakai TIGA layar,
  dan satu di antaranya bukan penyewaan. Jalurnya masih menyebut `penyewaan/`.
  Dipindah saat ada yang menyentuh ketiganya sekaligus — dua uji
  (`OrchaSewaTest`, `OrchaSewaBaruTest`) menyebut jalurnya apa adanya.
- [RINGAN] Rencana cicilan SENGAJA tidak dibangun di lembar serah. Endpoint-nya
  ada (`/pendaftaran/{id}/angsuran`), tetapi ia punya buat dan batal sendiri —
  keputusan yang mengikat jadwal pembayaran rombongan, bukan jawaban atas
  "bayarnya ke mana". Tempatnya halaman rincian, yang sudah memilikinya.

## Kartu 1 "RAB rombongan ini": kontrol yang tidak punya isi dicabut

Keluhan pemilik proyek 23 Des 2026, kartu 1 disandingkan dengan borang Catat
Sewa: "perbaiki tampilan nya supaya lebih rapi, menarik dan clean. pastikan
tidak ada space kosong seperti gambar 1 di sewa kendaraan yang clean."

Yang terpotret bukan jarak yang kurang rapi melainkan KONTROL YANG TIDAK PUNYA
ISI. Saat belum ada RAB yang bisa dipakai, kartu itu tetap merender pemilih
RAB selebar lajurnya — sekitar 700px di layar 1470 milik pemilik proyek —
berisi satu baris ajakan memilih dan NOL pilihan di baliknya, lalu di bawahnya
pita kuning yang mengatakan persis hal yang sama sekali lagi. Dua blok untuk
satu kabar, dan yang paling menonjol di antaranya justru yang paling kosong.

Mengecilkan pemilihnya bukan jawabannya: pemilih kecil yang tetap tidak bisa
dipilih hanya memindahkan lubangnya ke kanan. Yang benar tidak merendernya, dan
menaruh di tempatnya satu blok — kabarnya, sebabnya, dan satu-satunya tindakan
yang memang tersedia ("Buka daftar RAB"). Tiga blok jadi satu; tinggi blok itu
74px di 1280.

Pemilihnya kembali utuh begitu daftarnya berisi, dan itu dijaga uji
PASANGAN — tanpa uji kedua, mencabut pemilihnya selamanya juga lulus.

### Dua cacat yang ditemukan PNG, bukan tujuh angka

1. Di 390px ikon peringatannya terdampar SENDIRIAN di satu baris, teksnya
   turun ke bawahnya — terbaca sebagai butir yang kehilangan isinya. Sebabnya
   `flex-basis: 16rem` (256px) lebih lebar daripada sisa ruang (234px).
   Dihitung ulang jadi 10rem; di 320px pun masih muat (164px tersisa).
2. Ikonnya tergambar di TENGAH teks empat baris, bukan sejajar baris pertama
   judulnya — menyimpang dari `.dk-seksi-kepala` dan `.sw-bantu-kepala`.
   Ikon dan teks dikelompokkan, kelompoknya yang ditengahkan terhadap tombol.

Sesudahnya `bedaPusatIkonJudul` 4px (390) dan 7px (1280). TIDAK dikejar ke nol,
dan itu keputusan: `.dsb-kartu-kepala-kiri` di halaman yang sama meleset 20px
(390) dan 10px (1280), jadi nol di sini justru membuat satu blok menyimpang
dari setiap kepala lain di layarnya.

18x BERSIH (390/768/1280 x enam pratinjau formulir, termasuk pratinjau BARU
`daftarkan-rab-ada` untuk keadaan daftarnya berisi — tanpa itu separuh kartu 1
tidak pernah dilihat alat ukur mana pun).

### Komentar CSS, sekali lagi

Komentar penjelas blok baru ini mengutip kalimat di dalam pemilihnya, dan
`OrchaRombonganRabTest > open trip TIDAK menuntut RAB` langsung merah:
`assertDontSee` membaca komentar CSS yang memang ikut terender. Kalimatnya
dicabut dari komentar. Jebakan yang sudah tercatat di CLAUDE.md dan tetap
menggigit.

### Pita "belum ada RAB", putaran kedua: kisi, bukan baris lentur

Keluhan pemilik proyek 23 Des 2026 atas pita yang baru saja dibuat: "perbaiki
tampilan nya supaya lebih rapi, menarik, dan clean. pastikan tidak ada space
kosong."

Bentuk lenturnya menyisakan DUA lubang sekaligus, dan keduanya hanya terlihat
di lebar lajur yang sebenarnya — ±673px pada layar 1470 pemilik proyek, bukan
830px di 1280 tempat saya mengukur putaran sebelumnya:

1. Kalimat keterangannya berbagi lajur dengan tombol, jadi sisa untuknya
   tinggal ±405px sementara kalimatnya butuh ±525px — ia pecah dua baris, dan
   baris keduanya pendek.
2. Di kanan baris pendek itu menganga ruang sampai ke tombolnya.

Kisi tiga lajur menutup keduanya: judul dan tombol berbagi baris PERTAMA,
kalimatnya menempati baris kedua `grid-column: 2 / -1` — menembus sampai lajur
tombol, termasuk ruang di bawahnya. Lajur pertama dibiarkan kosong supaya
kalimat itu menjorok sejajar judulnya, bukan sejajar ikonnya.

Terukur di 1470 (lebar lajur yang dikeluhkan): `barisKalimat=1`,
`sisaKananKalimat=1`, `judulSebarisTombol=ya`, `bedaPusatIkonJudul=0`.

`bedaPusatIkonJudul` jadi 0 di SEMUA lebar — bukan 4-7px seperti bentuk lentur
sebelumnya. Sebabnya bukan penyetelan tangan: ikon, judul, dan tombol kini
ketiganya `align-self: center` di baris kisi yang sama, dan pusat yang dihitung
dari tinggi baris yang SAMA tidak bisa berselisih.

Pernyataan "tanpa RAB" diberi wadah garis rambut. Sebagai kalimat telanjang ia
menggantung di bawah pita kuning, ±1150px di kartu 1400 — sisanya kosong tanpa
ada yang menutupnya. Berwadah, `lebarWadahTanpa` persis sama dengan `lebarPita`
di 390/768/1280/1470. Garis rambut, BUKAN latar berwarna: latar berwarna
membuat "tanpa RAB" terbaca seperti jalan yang ditawarkan, padahal ia jalan
keluar yang paling mahal di layar ini.

### Pelajaran alat ukur: ukur di lebar yang DIKELUHKAN

Putaran pertama diukur di 390/768/1280 dan sembilan-sembilannya BERSIH. Cacat
yang dilaporkan hidup di ±673px — lebar lajur kiri pada layar 1470 milik
pemilik proyek, yang tidak sama dengan lebar layar mana pun yang saya ukur.
1470 kini ikut diprobe untuk kartu ini.

## Pita jenis rombongan: bakinya yang dibuang, bukan lebarnya yang dicari (23 Des 2026)

Tiga keluhan berturut-turut atas pita yang sama, dan dua jawaban pertama cuma
memindahkan lubangnya:

| Bentuk | Yang terjadi | Keluhan |
|---|---|---|
| baki selebar baris, ruas dibagi rata (`.dk-tab` apa adanya) | tiap ruas ±460px untuk label 140px | "pastikan tidak ada space kosong" |
| baki seukuran isinya (`width: fit-content`) | pita 419px di lajur 723px | "di samping kanan tabs jadi ada space kosong" |
| baki selebar baris, ruas seukuran isinya | ruas berkumpul di kiri, sisa baki menganga | "di samping kanan tabs open trip jadi ada space kosong" |

Pelajarannya bukan soal lebar. Lubangnya selalu satu hal yang sama: sebuah
KOTAK yang lebih lebar daripada isinya. Selama kotak itu ada, lebar berapa pun
salah — dilebarkan, dalamnya menganga; disempitkan, luarnya menganga. Saya
menghabiskan dua putaran mencari lebar yang benar untuk kotak yang seharusnya
tidak ada.

Bentuk sekarang: **tidak ada baki.** Garis rambut selebar baris
(`border-bottom`), ruas duduk di atasnya seukuran isinya, dan ruas aktif
ditandai garis tebal di bawahnya (`box-shadow: inset 0 -2px`) — bukan kotak
putih yang memamerkan ruang dalamnya. Garis tidak bisa kosong.

Pita Ketik/Tempel/Unggah TIDAK ikut berubah: tiga label panjang yang memang
mengisi bagiannya, dan pita itu tidak pernah dikeluhkan. `.dk-tab` dasar utuh;
seluruh perubahan di `.dk-tab-jenis`. Penjaganya memeriksa KEDUANYA — menjaga
satu sisi saja membiarkan perbaikan berikutnya merusak yang lain.

Terukur sesudahnya, pada pratinjau formulir:

```
360px  barisRuas=2 ruasTerpotong=0 tinggiBeda=0 sisaKosongTiapRuas=24/24/24
390px  barisRuas=2 ruasTerpotong=0 tinggiBeda=0 sisaKosongTiapRuas=24/24/24
575px  barisRuas=1 ruasTerpotong=0 tinggiBeda=0 sisaKosongTiapRuas=24/24/24
768px  barisRuas=1 ruasTerpotong=0 tinggiBeda=0 sisaKosongTiapRuas=32/32/32
1280px barisRuas=1 ruasTerpotong=0 tinggiBeda=0 sisaKosongTiapRuas=32/32/32
1470px barisRuas=1 ruasTerpotong=0 tinggiBeda=0 sisaKosongTiapRuas=32/32/32
```

`sisaKosongTiapRuas` itu padding ruasnya sendiri (16+16 di meja, 12+12 di
ponsel), bukan ruang yang menganga. Tujuh angka: 18× BERSIH (enam pratinjau
formulir × 390/768/1280). PNG 1470 dan 390 dibuka.

Yang SENGAJA dibiarkan: di ≤575px pitanya membungkus jadi dua baris ("Private
Trip / Study Tour" lalu "Open Trip"), sehingga garis tebal ruas aktif tidak
menempel pada garis rambut di bawah baris kedua. Ketiganya tidak muat sebaris
di 277px tanpa dipotong, dan memotong nama jenis lebih merugikan daripada
penanda yang melayang satu baris.

### Alat ukur: satu Chrome satu pengukuran (23 Des 2026)

`ukur.mjs` menggantung pada pemanggilan KEDUA terhadap instance Chrome yang
sama — pemanggilan pertama selalu berhasil. Gejalanya diam: tidak ada galat,
prosesnya cuma tidak pernah selesai, dan tiga putaran habis untuk itu.
Jalan yang bekerja: `pkill -f "remote-debugging-port=9333"` → nyalakan Chrome →
satu `ukur.mjs` → ulangi. `timeout`/`gtimeout` TIDAK ada di macOS ini, jadi
jangan dipakai sebagai pengaman — perintahnya gagal diam-diam dan hasilnya
terbaca seperti pengukuran yang gagal.

## Pita jenis, putaran keempat: saya salah membaca keluhannya tiga kali (23 Des 2026)

Tiga kali berturut-turut pemilik proyek menyebut hal yang sama:

```
"di samping kanan tabs jadi ada space kosong"
"di samping kanan tabs open trip jadi ada space kosong"
"di samping kanan open trip masih ada space kosong"
```

Tiga kali menyebut **sisi kanan ruas terakhir**, dan tiga kali saya memperbaiki
hal lain: mengecilkan bakinya, melebarkannya lagi, lalu membuang bakinya. Yang
terakhir memang membuang kotaknya, tapi garis bawahnya tetap berjalan terus
sesudah "Open Trip" — masih ada sesuatu yang kosong di kanan ruas terakhir.

Akar salahnya bukan CSS: saya membaca keluhan pertama ("pastikan tidak ada
space kosong", tanpa menyebut tempat) sebagai "ruasnya terlalu lebar", lalu
dua keluhan berikutnya yang MENYEBUT tempatnya saya terjemahkan lagi ke teori
itu, bukan dibaca apa adanya. Kalau keluhan menyebut tempat, tempat itulah
yang diperbaiki — teori putaran sebelumnya tidak punya hak suara.

Bentuk sekarang: ruasnya membagi lebar barisnya sampai habis (`flex: 1 1 0`),
garis bawah tiap ruas bersambung jadi satu garis tanpa sisa, label di tengah
ruasnya. Penanda ruas aktif tetap garis — bukan kotak putih bertepi, karena
kotak itulah yang dulu membuat ruas lebar terbaca setengah kosong. Di ≤575px
ruasnya ditumpuk satu per baris penuh: dibagi rata di situ tinggal 92px per
ruas sementara "Private Trip" berikut angkanya butuh ±100px.

Terukur pada pratinjau formulir:

```
360px  sisaKananRuasTerakhir=0 barisRuas=3 ruasTerpotong=0 lebarTiapRuas=248/248/248
390px  sisaKananRuasTerakhir=0 barisRuas=3 ruasTerpotong=0 lebarTiapRuas=277/277/277
575px  sisaKananRuasTerakhir=0 barisRuas=3 ruasTerpotong=0 lebarTiapRuas=457/457/457
768px  sisaKananRuasTerakhir=0 barisRuas=1 ruasTerpotong=0 lebarTiapRuas=215/215/215
1280px sisaKananRuasTerakhir=0 barisRuas=1 ruasTerpotong=0 lebarTiapRuas=277/277/277
1470px sisaKananRuasTerakhir=0 barisRuas=1 ruasTerpotong=0 lebarTiapRuas=224/224/224
```

Tujuh angka: 18x BERSIH (enam pratinjau formulir x 390/768/1280). PNG 1470 dan
390 dibuka. Satu mutasi dipasang dan MATI: `flex: 1 1 0` diganti `0 0 auto`
mengembalikan sisa di kanan, dan penjaganya memerah.

## Kartu 2: teks bantunya dicabut, dan cadangan dua baris ikut dicabut (23 Des 2026)

Permintaan pemilik proyek, melihat kartu "Paket dan pemesan" utuh: "untuk pita
teks hilang kan saja supaya clean. jarak label dengan inputan jangan terlalu
jauh."

Yang dicabut dari kartu 2:

| Teks | Tempatnya |
|---|---|
| `(opsional)` pada label Paket | kurung label, hanya saat paketnya dibuatkan |
| `(opsional — cari supaya nomornya tidak meleset)` | kurung label "Pernah memesan sebelumnya?" |
| `Kode pemesanan dan tautannya dikirim ke nomor ini.` | baris sendiri di bawah medan WhatsApp |
| `(opsional — untuk faktur pembayaran)` | kurung label Email |
| `(opsional)` pada Titik jemput utama | kurung label |
| `Tulis nama sekolah atau yayasannya — itu yang tercetak di tagihan.` | baris sendiri, hanya study tour |
| `Dari daftar titik jemput paket ini.` | baris sendiri; TOMBOLNYA tetap |

Yang membedakan wajib dari tidak sekarang tinggal bintang merahnya, dan itu
memang aturan rumah: `required` berbintang, `nullable` tidak pernah.

**Yang hilang bersamanya, dicatat supaya tidak lenyap diam-diam:** layar tidak
lagi mengatakan bahwa faktur pembayaran hanya terkirim kalau alamat emailnya
diisi, dan tidak lagi mengatakan bahwa kode pemesanan dikirim ke nomor
WhatsApp itu. Keduanya tetap benar; yang berubah cuma layar berhenti
mengatakannya. Kalau suatu hari admin menanyakannya, tempat yang benar untuk
menjawab adalah halaman "Arti istilah", bukan mengembalikan baris abu-abu ke
setiap medan.

### Jarak label–kotak: cadangan dua baris bukan untuk semua label

`.dk-kartu .dsb-label` memesan `min-height: calc(2 * 1.35em)` supaya sepasang
medan sebaris tidak melorot sebelah ketika label kiri berketerangan (dua baris)
dan label kanan tidak. Itu benar untuk barisnya — dan salah ditagihkan kepada
kartu yang tidak punya keterangan sama sekali: labelnya satu baris, kotaknya
tetap didorong turun satu baris penuh. Sesudah teks bantu kartu 2 dicabut,
yang tersisa persis itu: 22px kosong di bawah tiap label.

Sekarang cadangan itu digantung pada barisnya sendiri:

```css
.dk-kartu .row:has(.dsb-label > .dsb-label-ket) .dsb-label { min-height: calc(2 * 1.35em); }
```

Baris yang masih punya label berketerangan (kartu harga, kartu catatan) tetap
sejajar; baris yang tidak, kotaknya merapat.

Terukur pada pratinjau study tour: `ketDiLabel=0`, jarak label→kotak **5px** di
1470/1280/768/390 untuk keenam medan kartu 2 (sebelumnya 5px + satu baris
tercadang), `bedaAtasNamaWa=0` di ≥lg — pasangan Nama/WhatsApp tetap sejajar.
Tujuh angka: 18× BERSIH (enam pratinjau × 390/768/1280). PNG 1470 dan 390
dibuka.

Empat uji ikut DIBALIK/diperbarui, bukan dihapus:
`OrchaRombonganLengkapTest` (dulu menuntut "untuk faktur pembayaran" ADA, kini
menuntut tidak ada dan bintangnya yang menandai), `OrchaRombonganPerJenisTest`
(penanda study tour pindah ke placeholder), `OrchaRombonganJemputTest` (penanda
mode daftar pindah ke tombol "Titiknya tidak ada di daftar?"), dan
`OrchaDaftarkanTataLetakTest` (cadangan dua baris kini dijaga dalam bentuk
berpagar `:has()`, plus larangan mengembalikannya ke semua label).

## Kartu 3 "Harga": tuntunannya masuk ke dalam kotaknya (23 Des 2026)

Permintaan yang sama dengan kartu 2, kata demi kata: "untuk pita teks hilang
kan saja supaya clean. jarak label dengan inputan jangan terlalu jauh."

Bedanya kartu ini berisi UANG, dan tiga baris abu-abunya bukan basa-basi:

| Baris | Yang diberitahukannya |
|---|---|
| `Paket ini belum berharga di sistem; isi harga rundingannya.` | kenapa kotaknya kosong |
| `Yang bertambah tiap peserta: tiket, makan, kamar.` | modal MANA yang diminta |
| `Tidak bertambah walau pesertanya bertambah: bus, guide, tol.` | beda biaya tetap dari modal |

Dihapus begitu saja, kotak uang jadi membisu — dan "modal per orang" punya dua
arti yang berbeda Rp 461.250 di layar sebelah (RAB memajang modal per kepala
yang SUDAH termasuk bagian carter bus; kotak ini meminta yang bertambah tiap
kepala saja).

Jadi ketiganya tidak dihapus melainkan **pindah ke dalam kotaknya** sebagai
placeholder: "Harga rundingannya", "Tiket, makan, kamar", "Bus, guide, tol".
Tidak menambah satu piksel pun tinggi, hilang sendiri begitu diketik, dan
barisnya rapi karena tidak ada lagi kalimat yang panjangnya berbeda-beda di
bawah tiap kotak. Empat "(opsional)" di labelnya ikut dicabut — bintang
merahnya yang menandai wajib, dan itu aturan rumah.

**Yang TIDAK ikut dicabut:** baris asal angka ("Dari RAB-2612-4FXU.", "Diubah
manual — RAB menyebut Rp 541.250.", "0 karena harga paket tidak menyimpan
biaya tetap..."). Itu bukan teks bantu, itu provenans angka uang: tanpa
kalimat itu, angka terkunci terbaca seperti angka yang diketik seseorang.
Barisnya kini hanya dirender kalau memang ada yang disebut — wadah `dsb-label-ket`
yang kosong adalah cacat `wadahKosong` di alat ukur, dan menyisakannya berarti
menukar satu cacat dengan cacat lain.

Terukur pada pratinjau private trip, open trip, study tour, dan rab-ada:
`ketDiLabel=0`, `ketKosong=0`, `bedaBawahBiayaRujukan=0` di ≥lg (sudut kanan
bawah kartu tidak lagi menggantung lebih pendek daripada kirinya), jarak
label→kotak **5px** di 1470/1280/768/390 untuk keempat medan. Tujuh angka:
18× BERSIH. PNG 1470 dibuka.

Dua uji diperbarui: `OrchaRombonganAngkaSemiOtomatisTest` dan
`OrchaRombonganHargaPublikTest` dulu menuntut kalimat "belum berharga di
sistem" ADA; sekarang menuntut placeholder-nya ada DAN kalimatnya tidak —
supaya kotak uang yang kosong tetap tidak boleh membisu.

## Baris Paket / Tanggal: lubangnya di KIRI, sebabnya di kanan (23 Des 2026)

Permintaan ketiga dengan kalimat yang sama persis. Yang terpotret kali ini
baris paling atas kartu 2.

Satu baris abu-abu di bawah pemilih tanggal — "Tanggal ini yang dipakai kuota
dan batas pelunasan." — membuat kolom KANAN 40px lebih tinggi daripada kolom
kiri, dan yang terlihat sebagai ruang kosong justru di KIRI, di bawah pemilih
paket yang sudah selesai. Itu bentuk yang sama dengan sudut kanan bawah kartu
3: kalimat bantu yang cuma ada di salah satu kolom selalu melubangi kolom
sebelahnya.

Dicabut. Terukur: `bedaTinggiKolom=0` di 1470 dan 1280 (sebelumnya kolom
tanggal lebih tinggi), `tinggiKolomPaket=tinggiKolomTanggal=63`.

Kalimat kedua pita kuning "Paket ini tidak lahir dari RAB" ikut dipendekkan —
"Untung yang dilaporkan nanti hanya sebaik angka yang diketik di bawah."
menjadi "Untungnya sebaik angka yang diketik di bawah." Terukur
`barisPitaKuning=1` di 673px maupun 830px; sebelumnya dua baris.

**Pitanya sendiri DIPERTAHANKAN, dan itu keputusan yang perlu dikonfirmasi.**
Pemilik proyek menulis "untuk pita teks hilang kan saja", dan kali ini pita
kuning ada di dalam potongan yang dikirim — dua putaran sebelumnya tidak.
Yang dicabut tetap teks bantu abu-abu, karena pita kuning ini bukan bantuan
melainkan peringatan: ia memberi tahu bahwa angka untung yang dilaporkan nanti
tidak punya pembanding RAB. Pertanyaannya sudah diajukan; kalau jawabannya
"hilangkan juga", pitanya dicabut dan peringatan itu harus pindah ke tempat
lain, bukan menguap.

Tujuh angka: 18× BERSIH. PNG 1470 dibuka.

## Kartu 4 & 5: angkanya tinggal, kalimat yang menenangkan pergi (23 Des 2026)

Permintaan keempat dengan kalimat yang sama persis. Yang terpotret kartu
Peserta dan kartu Catatan.

Dicabut:

| Teks | Kenapa boleh pergi |
|---|---|
| `— sisanya boleh menyusul, kursinya sudah dihitung` | yang menahan admin menutup layar sambil menyangka semuanya terisi adalah ANGKANYA ("0 dari 6 nama terisi"), bukan kalimat yang menenangkannya |
| `(opsional)` pada Peserta gratis / Guru pendamping gratis | tanpa bintang merah = tidak wajib, itu aturan rumah |
| `(opsional)` pada Catatan | sama |
| `(opsional — tidak dilihat pelanggan)` pada Catatan internal | kata "internal" di labelnya yang mengatakannya, dan contoh di dalam kotaknya ("Harga disetujui siapa, kenapa dinego") tidak mungkin terbaca sebagai catatan untuk pelanggan |

### Pita cara mengisi: marginnya menumpuk di atas gutter row

Pita "Ketik satu-satu / Tempel dari WhatsApp / Unggah berkas" duduk di dalam
kolom milik `.row g-3`, dan g-3 sudah memberi 16px di bawahnya. `margin-bottom`
bawaan `.dk-tab` menumpuk di atas gutter itu: **30px terukur**, pita yang
terlihat terapung jauh dari daftar yang diaturnya. Sekarang `.dk-tab` yang
menjadi satu-satunya anak sebuah kolom tidak lagi menambah marginnya sendiri —
**16px**, jaraknya diurus row-nya.

Pita jenis rombongan TIDAK terkena: ia berdiri di luar row, jadi marginnya
sendiri yang mengatur jaraknya.

Terukur pada pratinjau private trip: `ketDiLabel=0`, jarak label→kotak **5px**
di 1470/1280/768/390 untuk keempat medan berlabel, `jarakPitaKeHitung` 30 → 16.
Tujuh angka: 18× BERSIH. PNG 1470 dibuka.

`OrchaRombonganLengkapTest` diperbarui: dulu menuntut "tidak dilihat pelanggan"
ADA, kini menuntut medannya ada (label + `wire:model`) dan keterangannya tidak —
yang dijaga tetap sama, bahwa catatan internal bisa diisi SAAT rombongannya
dicatat, satu-satunya saat alasan negonya masih diingat.

## Lembar serah: tombolnya berjajar karena satu baris kisi, bukan karena kolomnya diregangkan (23 Des 2026)

Kotak hijau "Yang dikirim ke pemesan" memakai `align-content: space-between` di
tiap kolom supaya tombol "Salin kode" dan "Salin tautan" berjajar di dasar yang
sama. Tombolnya memang berjajar — tapi caranya salah: kolom yang isinya lebih
pendek DIREGANGKAN. Kode pemesanan setinggi 1,6rem, tautannya satu baris 18px,
jadi di bawah tautan menganga ±60px sebelum tombolnya.

Sekarang ketiga barisnya milik kisi LUAR: `display: contents` pada
`.dk-serah-pos` menaikkan anak tiap kolom jadi anak kisi luar, dan
`grid-auto-flow: column` dengan tiga baris eksplisit mengisinya kolom demi
kolom. Label sebaris label, nilai sebaris nilai, tombol sebaris tombol.
Nilainya `align-self: center` supaya tautan pendek tidak menggantung di atas
baris setinggi kodenya.

Terukur pada pratinjau hasil-siap:

```
          bedaAtasLabel  bedaAtasTombol  jarakTautanKeTombol  tinggiSerah
1470px          0              0                 19               167  (dari 278)
1280px          0              0                 10               168  (dari 297)
 768px          0              0                 10               152  (dari 281)
```

Kotaknya 111px lebih pendek di 1470 — itu persis lubang yang dikeluhkan. Di
390px tetap bertumpuk, dan di situ memang tidak ada sisi yang kosong.

### Jebakan yang menggigit di tengah jalan: urutan aturan, bukan selektornya

`display: contents` (dalam media query) dan `display: grid` (di `.dk-serah-pos`)
sama kuat — 0,1,0. Media query ditaruh DI ATAS aturan dasarnya, jadi yang
terbaca terakhir `display: grid` dan dua kolomnya tidak pernah terbentuk.
Lembarnya tetap bertumpuk, dan tidak ada galat apa pun.

Yang menangkapnya angka, bukan mata: `bedaAtasLabel` terukur **-123** alih-alih
0 — label kedua 123px di bawah label pertama. Media query dipindah ke bawah
aturan dasarnya, dan alasannya ditulis di komentar supaya tidak ada yang
"merapikannya" kembali ke atas.

Tujuh angka: 12× BERSIH (empat pratinjau hasil × 390/768/1280). PNG 1470 dibuka.

## Lembar serah, putaran kedua: DUA kartu, bukan satu kotak berisi dua kolom (23 Des 2026)

Permintaan pemilik proyek: "bisa di buat card yang berbeda supaya rapi dan
clean." Memang dua pekerjaan yang terpisah — kode dibacakan lewat telepon,
tautan ditempel ke WhatsApp — dan sebelumnya cuma dipisahkan oleh jarak di
dalam satu kotak hijau.

Sekarang masing-masing kartu sendiri: `padding 14/16`, `border-radius 14`,
garis `#bbf7d0`, latar `#f0fdf4`. Kotak hijau pembungkusnya (`.orcha-serah`)
dicabut seluruhnya — kalau tidak, kartu hijau di dalam kotak hijau.

**Tingginya disamakan dari BARIS NILAINYA, bukan dari kartunya.** Menyamakan
tinggi kartu (`align-items: stretch`) akan mengembalikan cacat yang baru saja
diperbaiki satu putaran sebelumnya: kartu yang isinya lebih pendek punya ruang
menganga di bawah tombolnya. Dengan `.dk-serah-nilai { min-height: 2.4rem }`,
kode 1,6rem dan tautan 0,82rem menempati baris yang sama tingginya — kartunya
jadi sama tinggi dengan sendirinya, dan tidak ada yang diregangkan.

Terukur pada pratinjau hasil-siap:

```
1470px  tinggiKartu=147/147  bedaAtasTombol=0   sisaBawahTombol=1/1  lebarKartu=503/503
1280px  tinggiKartu=147/148  bedaAtasTombol=-1  sisaBawahTombol=1/1  lebarKartu=408/408
 768px  tinggiKartu=147/148  bedaAtasTombol=-1  sisaBawahTombol=1/1  lebarKartu=315/315
```

`sisaBawahTombol=1` artinya tidak ada ruang tersisa di bawah tombol di dalam
kartunya — persis yang dikeluhkan sebelumnya.

### Cacat yang ketahuan karena kartunya menyempit

Begitu kodenya pindah ke kartu selebar 277px di ponsel, ia **patah dua baris**
(`tinggiKartu=186/148` di 390px). Kode yang patah dibacakan salah lewat
telepon, dan yang menanggungnya pemesan yang membayar ke kode yang tidak ada.
Dikecilkan, bukan dibiarkan patah: `1,25rem/.08em` di ≤575px butuh ±191px di
ruang 245px, ditambah `white-space: nowrap` supaya patahnya jadi luapan yang
TERUKUR (`gulirMendatar`) kalau suatu hari kodenya memanjang, bukan patah diam.

Terukur: `barisKode=1` dan `kodeMelewatiKartu=tidak` di 360/390/575/768/1470.

Tujuh angka: 12× BERSIH (empat pratinjau hasil × 390/768/1280). PNG 1470 dan
390 dibuka.

## Lembar serah, putaran ketiga: lubangnya MENDATAR, bukan tegak (23 Des 2026)

"tampilan nya masih kurang rapi, menarik dan clean." Dua putaran sebelumnya
saya memburu ruang kosong TEGAK — tinggi kolom, jarak nilai ke tombol — dan
dua-duanya memang diperbaiki. Yang tersisa mendatar, dan itu tidak pernah saya
ukur: kartu selebar **503px** memuat kode selebar **259px** dan tombol selebar
**131px**, keduanya menempel kiri. Separuh kanan tiap kartu kosong.

Bentuk sekarang, per kartu:

1. **Label jadi judul kartu**: kapital kecil berikon, hijau — bukan keterangan
   abu-abu yang menggantung di atas angka.
2. **Nilai dan tombol salin SEBARIS di dalam satu medan putih**: nilainya
   mengisi kiri, tombolnya berjangkar di kanan. Lebar kartunya terpakai habis.
3. **Kartunya setinggi baris** (`.dk-serah { grid-template-columns }` + tiap
   kartu `grid-template-rows: auto 1fr`), dan yang menyerap selisih tingginya
   MEDAN PUTIHNYA, bukan ruang di bawah tombol. Di dalam medan bergaris,
   selisih itu terbaca sebagai tinggi medan; di luar, ia lubang.

Terukur pada pratinjau hasil-siap:

```
1470px  tinggiKartu=114/114  bedaTinggiKartu=0  sisaKananTombol=1/1  tombolSebarisNilai=ya/ya
1280px  tinggiKartu=129/129  bedaTinggiKartu=0  sisaKananTombol=1/1  tombolSebarisNilai=ya/ya
 768px  tinggiKartu=169/169  bedaTinggiKartu=0  sisaKananTombol=1/1  tombolSebarisNilai=ya/ya
```

Kartunya 147 → 114 di 1470. `sisaKananTombol=1` artinya tombolnya benar-benar
berjangkar di tepi kanan medannya.

Di ≤575px tombol berlabel tidak muat sebaris dengan kodenya (131 + 191 + jarak
> 245px), jadi medannya dibuat dua baris: nilai di atas, tombol MELEBAR penuh
di bawah — target sentuh lebih besar, dan tetap tidak ada sisi yang kosong.

Tujuh angka: 12× BERSIH (empat pratinjau hasil × 390/768/1280). PNG 1470 dan
390 dibuka.

**Pelajaran yang sama bentuknya dengan pita tab jenis rombongan:** keluhan
"ada space kosong" dijawab berkali-kali pada sumbu yang salah. Ukur KEDUA
sumbu sejak awal — tinggi kolom DAN lebar yang terpakai.

## Pita bertint: `max-width` benar untuk prosa, SALAH untuk kotak berlatar (23 Des 2026)

"tampilan nya masih kurang rapi, menarik dan clean" — kali ini atas pita kuning
"Rombongan ini tidak tertaut RAB".

Aturan `max-width: 78ch` pada teks di dalam `.dk-kotak` lahir dari putaran
keterbacaan baris, dan untuk PROSA ia benar: ruang sisanya cuma tepi paragraf,
latarnya sama dengan kartunya, jadi tidak ada yang terlihat kosong. Untuk pita
BERTINT ia salah, dan sebabnya tepat karena ada latarnya: kotaknya tetap
selebar barisnya (**1020px** di 1470) sementara kalimatnya berhenti di 668px —
**284px kuning kosong** di kanan, persis apa yang ditangkap pengguna.

Tiga hal yang dikerjakan:

1. **Kotaknya menyempit mengikuti kalimatnya**: `width: fit-content;
   max-width: 100%`. Lebar 1020 → 737px di 1470. Tintnya berhenti di tempat
   kalimatnya berhenti.
2. **Ikonnya dapat petak bertint 28×28** (`color-mix(in srgb, currentColor 13%,
   transparent)`), bukan glif telanjang sebesar huruf. Ikon seukuran teks
   terbaca sebagai bagian kalimat; petaknya membuat pitanya punya titik awal.
3. **Kalimat RAB dipendekkan** 158 → 112 huruf: "Tidak tertaut RAB — belum
   masuk Rekap Pengeluaran, Tunggakan, dan Keuangan Trip. Tautkan dari halaman
   detailnya." Dua baris di meja, bukan tiga.

Terukur (`sisaKananKalimat` = jarak ujung kalimat ke tepi dalam kotaknya):

```
1470px  sisaKananKalimat 284 → 1   lebarKotak 1020 → 737  petakIkon=28x28
1280px  sisaKananKalimat 284 → 1
 768px  sisaKananKalimat 284 → 1
 390px  sisaKananKalimat 284 → 1   barisKalimat=4
```

**`text-wrap: balance` DICOBA dan DIBUANG — jangan ditambahkan lagi.** Bersama
`width: fit-content` ia justru memperburuk: lebar kotak dipilih dari batas 78ch
SEBELUM barisnya diseimbangkan, jadi kotaknya tetap 737px sementara teksnya
menyusut ke ±480px. Kuning kosong di kanan jadi LEBIH LEBAR, bukan hilang.
Alasannya sudah ditulis sebagai komentar peringatan di CSS-nya supaya tidak
dicoba ulang.

Tujuh angka: 12× BERSIH (empat pratinjau hasil × 390/768/1280).

## Pita bertombol: langit-langitnya pindah dari KALIMAT ke KOTAK (23 Des 2026)

"tampilan nya masih kurang rapi, menarik dan clean", kali ini atas dua pita di
lembar serah: merah "Jangan kirim tautan ini" dan kuning "Tautannya belum bisa
dipakai sebelum pembayaran tercatat" yang membawa tombol **Catat DP**.

Yang diukur lebih dulu, sebelum satu baris pun diubah:

```
pita merah  lebar=737 tinggi=68  sisaKananKalimat=1
pita kuning lebar=737 tinggi=122 sisaKananTombol=418   <- lubangnya
```

Tombolnya tersimpan **di dalam** `<span>` kalimatnya, dibungkus
`.dk-tuntas-aksi` yang menaruhnya di baris sendiri. Jadi ia menempel kiri, dan
**418px kuning kosong** membentang di kanannya di 1470 (326px di 768). Sumbu
mendatar lagi — pelajaran yang sama dengan dua putaran sebelumnya, dan kali ini
saya mengukurnya dari awal.

### Yang memperbaikinya, dan kenapa dua-duanya perlu

1. **Tombolnya anak LANGSUNG pitanya**, dengan `margin-left: auto`. Di dalam
   `<span>` tidak ada jangkar kanan yang bisa dipakai. `margin-left: auto`,
   bukan `justify-content: space-between`: pitanya punya TIGA anak, dan
   space-between melempar ikonnya menjauh dari kalimat yang ia tandai.
2. **Langit-langit lebar pindah dari kalimat ke kotak**:
   `.dk-kotak { max-width: min(100%, calc(78ch + 69px)) }`, dan
   `.dk-kotak.is-beraksi > span { max-width: none }`.

Butir 2 itu yang mudah dilewatkan. Selama 78ch dipegang kalimatnya, pita
bertombol melebar jadi 78ch + tombol dan berakhir ±120px lebih kanan daripada
pita merah di atasnya — dua pita bertumpuk yang lebarnya berbeda terbaca
sebagai tangga, bukan daftar. Dipegang kotaknya, keduanya berakhir di garis
yang sama dan kalimat pita bertombol membungkus lebih awal karena tombolnya
memang memakan tempat. 69px bukan angka karangan: padding 14+14, ikon 28,
jarak 11, garis 1+1.

Kalimat keduanya juga dipendekkan 67 → 49 huruf ("Begitu DP-nya dicatat,
tautan ini langsung jalan"), supaya lajur 474px yang tersisa memuatnya dalam
dua baris seperti pita merah — bukan tiga.

### Di ponsel: KISI, bukan `flex-wrap`

Percobaan pertama memakai `flex-wrap: wrap` di ≤575px. Hasilnya salah dengan
cara yang hanya terlihat di PNG: lebar dasar kalimatnya `max-content`, jadi ia
tidak muat di sebelah ikon dan turun — **ikonnya tinggal sendirian di baris
pertama** dengan kalimat mulai di bawahnya. Terpotret di 390px.

`flex-basis: 0` memperbaiki itu tapi merusak yang lain: ikon 28 + kalimat 0 +
tombol 194 muat dalam 247px, jadi tombolnya tidak pernah turun. Kisi
menyatakan maunya langsung — ikon dan kalimat di baris satu, tombol
membentang dua kolom di baris dua. Tingginya 206 → 164px.

### Terukur sesudahnya

```
1470px  merah 737/68  kuning 737/70   bedaLebarPita=0  sisaKananTombol=1  ikonSebarisKalimat=ya
1280px  merah 737/68  kuning 737/70   bedaLebarPita=0  sisaKananTombol=1  ikonSebarisKalimat=ya
 768px  merah 645/68  kuning 645/89   bedaLebarPita=0  sisaKananTombol=1  ikonSebarisKalimat=ya
 575px  merah 457/89  kuning 457/122  bedaLebarPita=0  sisaKananTombol=1  ikonSebarisKalimat=ya
 390px  merah 277/131 kuning 277/164  bedaLebarPita=0  sisaKananTombol=1  ikonSebarisKalimat=ya
```

### Satu pemindai yang LOLOS HAMPA, dan bagaimana ketahuannya

Untuk membuktikan langit-langit baru tidak menyentuh pita lain, pemindai
pertama membandingkan lebar tiap `.dk-kotak` dengan `parseFloat(maxWidth)`-nya.
Ia melaporkan `kenaLangit=0` di lima pratinjau — dan itu bohong:
`getComputedStyle` mengembalikan `min(100%, calc(78ch + 69px))` apa adanya,
`parseFloat` atasnya `NaN`, dan tiap perbandingan dengan NaN bernilai false.
Pemindainya tidak pernah bisa menemukan apa pun.

Gantinya membandingkan SUNGGUHAN: ukur, lepas langit-langitnya lewat
`style.maxWidth = '100%'`, ukur lagi, kembalikan, lalu pastikan ia memang
kembali ke angka semula. Hasilnya tepat satu kotak berubah di tiap pratinjau
hasil (1020 → 737, pita bertombol itu sendiri) dan **nol** di lima pratinjau
lain — dan `daftarkan-formulir` melaporkan `kotakTampak=0` dengan suara keras
alih-alih lulus diam-diam.

Penjaganya `OrchaDaftarkanTataLetakTest` butir keempat. Dua mutasi dijalankan
dan dua-duanya mati: `margin-left: auto` dicabut (merah, 5 asersi), dan tombol
dikembalikan ke dalam `<span>` kalimatnya (merah, 8 asersi). Dipulihkan +
`view:clear`, hijau lagi 4/4, 32 asersi.

Tujuh angka: **30× BERSIH** (sepuluh pratinjau × 390/768/1280).

## Dua peringatan BERSEBELAHAN — dan lubang yang pindah tempat tetap lubang (23 Des 2026)

"masih belum rapi masih ada space kosong mungkin bisa di buat bersebelahan
jika ada 2 alert."

Putaran sebelumnya membuat tiap pita menyempit mengikuti kalimatnya
(`width: fit-content`). Itu memang menutup kuning kosong **di dalam** pitanya
— dan memindahkan lubangnya keluar: pita 737px di dalam lajur 1020px
menyisakan **283px putih** di kanannya, dua kali untuk dua pita bertumpuk.
Pemilik proyek melihatnya dalam satu putaran. Pelajarannya tiga kata: lubang
yang pindah tempat tetap lubang, dan yang mengisinya bukan pelebaran pitanya
melainkan **isi kedua**.

### `.dk-pita-rak`

`repeat(auto-fit, minmax(min(340px, 100%), 1fr))`. auto-fit yang memutuskan,
bukan jumlah yang diketik: satu pita → satu lajur penuh, dua pita → dua lajur
sejajar, dan di bawah 340px per lajur keduanya kembali bertumpuk tanpa satu
pun media query. `min(340px, 100%)`, bukan `340px` telanjang — lantai mutlak
meluber keluar kartu 277px di ponsel; sebab yang sama sudah tercatat di
`.dk-rab-baris`.

Di dalam rak, pitanya melepas `fit-content` dan langit-langit 78ch-nya: yang
membatasi lebar bacanya sekarang lajur itu sendiri. Tingginya disamakan
(`height: 100%`) supaya dua pita bersebelahan berakhir di garis yang sama
walau barisnya tidak sama banyak — bentuk yang sama dengan dua kartu serah
hijau tepat di atasnya.

### Bentuk tombol ditentukan lebar LAJUR, bukan lebar jendela

Percobaan pertama memakai `:not(:only-child)` telanjang: "kalau pitanya
berbagi rak, tumpuk tombolnya". Salah di 1280 — raknya 830px, kedua pitanya
belum muat bersebelahan jadi bertumpuk **selebar penuh**, tapi tombolnya tetap
dipaksa turun seolah lajurnya sempit.

Yang menentukan lebar lajur cuma dua hal, dan keduanya milik rak:

```
satu pita -> lajur = lebar rak
dua pita  -> lajur = (lebar rak - 12) / 2, terbentuk sejak rak 692px
```

Jadi raknya dijadikan `container-type: inline-size` dan ambangnya dinyatakan
sebagai kueri wadah: `@container (max-width: 575.98px)` untuk lajur sempit apa
pun sebabnya, dan `@container (min-width: 692px) and (max-width: 1163.98px)`
untuk dua pita yang berbagi lajur separuh. Media query jendela 390px tetap
berdiri sebagai jaring pengaman untuk pita bertombol di LUAR rak.

### Pita RAB: tuntunannya jadi tombol

"Tautkan dari halaman detailnya" diganti tombol **Tautkan ke RAB** yang
membawanya ke sana. Dua hal sekaligus: ia mengisi sisi kanan pita yang
sebelumnya kosong, dan kalimat yang menyuruh orang pergi ke suatu tempat tanpa
memberi jalannya adalah pekerjaan yang ditinggalkan setengah — admin harus
mengingat nama rombongannya, kembali ke daftar, dan mencarinya. Bukan tombol
mati: pemilih "Ambil dari RAB" memang berdiri di halaman rincian itu.

### Terukur

```
1470  rak1 1020 (satu pita, tombol sebaris)   rak2 504+504 bersebelahan bedaTinggi=0 sisaKananRak=0
1280  rak1  830                               rak2 409+409 bersebelahan bedaTinggi=0 sisaKananRak=0
1024  rak1  881                               rak2 435+435 bersebelahan bedaTinggi=0 sisaKananRak=0
 768  rak1  645                               rak2 645 bertumpuk, tombol TETAP sebaris
 575  rak1  457 (tombol turun penuh)          rak2 457 bertumpuk
 390  rak1  277 (tombol turun penuh)          rak2 277 bertumpuk
```

`sisaKananTombol=1` dan `ikonSebarisKalimat=ya` di keenam lebar.

Penjaganya `OrchaDaftarkanTataLetakTest` butir kelima. Dua mutasi dijalankan
dan dua-duanya mati: lantai lajur dijadikan mutlak (`minmax(340px, 1fr)` →
merah, 3 asersi) dan pita di dalam rak dibiarkan menyempit lagi (`width: auto;
max-width: none` dicabut → merah, 5 asersi). Dipulihkan + `view:clear`, hijau
5/5, 44 asersi.

Tujuh angka: **30× BERSIH** (sepuluh pratinjau × 390/768/1280).

## Cicilan di Daftarkan Rombongan — bentuknya disamakan dengan sewa (23 Des 2026)

Permintaannya: "buatkan cicilan, buatkan aturannya seperti sewa kendaraan".

### Setengahnya sudah ada, dan cuma belum tersambung

Pola yang sudah berulang di repo ini. Yang ternyata sudah berdiri sebelum satu
baris pun ditulis:

- `RencanaAngsuran::susun()` di Orcha **sudah** menerima `PendaftaranOpenTrip`,
  bukan cuma `PenyewaanKendaraan`.
- `AngsuranController::show/store/destroy` untuk pendaftaran **sudah** ada, dan
  rutenya sudah terdaftar (`routes/api.php` baris 317–319).
- `OrchaPendaftaranDetail` **sudah** punya layarnya.
- Seluruh gaya `.sw-cicilan*` **sudah** ikut terbawa — `daftarkan.blade.php`
  meng-`@include` `penyewaan/partials/bayar-gaya` sejak panel DOKU.

Yang benar-benar dibangun: kabel di komponen + markup di layar Daftarkan.
Mencari dulu menghemat hampir seluruh pekerjaannya.

### "Seperti sewa kendaraan" = BENTUKNYA, bukan ANGKANYA

Yang disamakan: panel terbit sendiri tanpa diminta, pilih berapa kali, jadwal
penuh tampil SEBELUM disepakati, uang muka dihitung sebagai termin pertama dan
BUKAN cicilan, dan `'cicilan'` di lemon dipetakan ke `'angsuran'` milik Orcha.

Yang **sengaja tidak** disamakan: angkanya. Ambangnya hidup di
`config/orcha.php` sisi Orcha dan berbeda untuk trip, dengan alasan yang
tertulis di sana — trip dilunasi H-5 sebelum berangkat, jadi ruang kalendernya
lebih sempit. Lemon tidak menyalin satu pun ambang itu; `boleh_diangsur` dan
`maks_cicilan` datang dari jawaban Orcha. Dijaga uji yang menolak angka ambang
muncul di sisi lemon (`not->toMatch('/1_000_000|1000000/')`, `jarak_hari`,
`pelunasan_hari_sebelum`).

**Dua beda yang TERLIHAT di layar, dan belum diputuskan pemilik proyek:**

```
[RINGAN] config/orcha.php (Orcha) — aturan cicilan trip ≠ aturan sewa, dan bedanya tampak
  Munculkan: buka panel cicilan di Daftarkan Rombongan, bandingkan dengan Catat Sewa
  Terjadi:   trip ikut menawarkan "1×" (min_termin trip = 2, uang muka + 1 cicilan),
             sewa melarangnya lewat min_termin_sewa = 3; trip berhenti di 3 termin
             (5 di atas 10 juta), sewa boleh sampai 6
  Seharusnya: belum tentu salah — angkanya memang beda sengaja. Yang perlu
             diputuskan: apakah "1×" layak ditawarkan sama sekali
  Rugi:      cuma kerapian aturan. Tidak ada uang yang salah hitung
```

Menyelaraskannya menyentuh config/kode Orcha yang **juga dipakai alur pelanggan
publik**, jadi tidak dikerjakan tanpa diminta.

### Yang tetap tidak dibangun di sini

MEMBATALKAN rencana cicilan. Tempatnya `OrchaPendaftaranDetail::batalkanAngsuran()`
dan sudah ada di sana. Layar Daftarkan hanya MEMBUAT; membatalkan di layar yang
rombongannya baru saja lahir tidak punya pemanggil yang masuk akal.

### Jebakan yang menggigit: blok php sebaris berkurung MERUSAK SELURUH HALAMAN

Bentuk berkurung dipakai dua kali untuk menghitung `$rencana` dan `$maksCicilan`.
Halamannya pecah seluruhnya.

Sebabnya: Blade memasangkan tiap pembuka dengan penutup berikutnya **sebelum apa
pun dikompilasi**. Berkas ini punya lima belas penutup di bawah titik sisipan.
Yang berkurung tidak membawa penutupnya sendiri, jadi ia mencuri pasangan milik
blok lain, dan ratusan baris di antaranya ditelan jadi satu blok PHP mentah.

Yang membuatnya mahal: **galatnya muncul 400 baris DI ATAS sebabnya** —
"unexpected endforeach … line 2001", di pemilih RAB yang tidak disentuh sama
sekali. Ketemu dengan membandingkan keluaran kompilasi HEAD dengan pohon kerja
lalu mencari sisa `{{--` PERTAMA: 32 tersisa di pohon kerja, 0 di HEAD. Sisa
komentar yang tidak terkompilasi itu penunjuk yang jauh lebih jujur daripada
nomor barisnya.

`sewa-baru.blade.php` memakai bentuk yang sama dan aman — cuma karena di sana
penutupnya tinggal **satu** dan letaknya di ATAS titik sisipan. Jadi "di layar
sewa bentuk ini jalan" bukan izin.

Perbaikannya: kedua bentuk berkurung dicabut. `$rencana` dibaca dari `$cicilan`
yang memang sudah dikirim `render()`; `$maksCicilan` jadi metode komponen.

**Dan penjaganya sudah ada sejak dulu** — `BladePhpSebarisTest`. Ia menangkap
hal kedua yang saya langgar sendiri: komentar yang menjelaskan jebakan ini
menulis nama direktifnya MENTAH-MENTAH, persis yang dilarang pesan ujinya.
Penyisip penanda morph membaca sumber mentah, komentar ikut terbaca, dan
penutup palsu di dalamnya ikut diberi penanda — `PenandaMorphAdminTest` ikut
merah. Komentarnya ditulis ulang jadi prosa ("pembuka", "penutup"), keduanya
hijau. Bentuk LENGKAP sebaris (`@php $x = …; @endphp`) tetap sah dan dipakai di
berkas ini; yang dilarang cuma yang berkurung.

### Mutasi keempat SELAMAT, dan barisnya dibuang

Empat mutasi dijalankan, tiga mati:

| Mutasi | Hasil |
|---|---|
| Nominal cicilan jadi `$tagihan['sisa']` | merah, 1 gagal |
| Penjagaan "rencananya belum ada" dicabut | merah, 1 gagal |
| `'cicilan'` tidak dipetakan ke `'angsuran'` | merah, 2 gagal |
| `$this->cicilanTersimpan = null;` di `lagi()` dicabut | **SELAMAT** |

Yang keempat terbukti **kode mati**: properti privat tidak dibawa Livewire
antar-permintaan, dan `lagi()` berjalan sebelum `render()`. Barisnya DIBUANG dan
diganti komentar yang menyebutkan temuan itu. Ujinya tidak ikut dibuang —
diperkuat jadi benar-benar mendaftarkan rombongan KEDUA, dan tetap berdiri
sebagai penjaga kalau properti itu suatu hari dijadikan publik. Kalau mutasinya
tidak dijalankan, baris itu akan duduk di sana selamanya sambil terbaca seperti
pengaman.

### Terukur

```
1470  panel lebar=1020 tinggi=339
      opsi=3  tinggiOpsi=61/61/61  bedaTinggiOpsi=0  barisOpsi=1  sisaKananOpsi=0
      barisJadwal=3  nominal tidak terpotong
      tombolBuat lebar=990  sisaKanan=1
 390  barisOpsi=3  tombolBuat lebar=247
```

Varian rencana-sudah-dibuat: `opsi=0`, `barisJadwal=3` — pilihan terminnya
hilang begitu rencananya ada, jadwalnya tetap penuh.

Tujuh angka: **12× BERSIH** (empat pratinjau × 390/768/1280). PNG 1470 dibuka
untuk kedua keadaan.

Penjaganya `OrchaRombonganCicilanTest` (11 uji / 34 asersi) dan dua pratinjau
baru: `daftarkan-hasil-cicilan`, `daftarkan-hasil-cicilan-jadi`.

## Jarak minimal cicilan dicabut untuk open trip juga (24 Des 2026)

Lanjutan langsung dari putaran cicilan sehari sebelumnya, dan dari pertanyaan
pemilik proyek "kenapa belum tampil di sini?" pada dua layar berturut-turut.

**Tangkapan pertama** — total Rp 285.000: panelnya memang tidak boleh terbit,
dan kalimatnya sudah benar ("di bawah ambang angsuran Rp 1.000.000"). Bukan
cacat; itu keadaan yang baru bisa dibaca sejak kemarin.

**Tangkapan kedua** — total Rp 1.710.000, lolos tangga harganya, tetap ditolak:

```
Belum bisa dicicil — Waktunya tidak cukup untuk satu cicilan pun.
Cicilan butuh jarak minimal 14 hari antar pembayaran.
```

Yang menolak di situ **aturan, bukan kalender**. Trip yang berangkat tiga
minggu lagi tenggatnya H-5, jadi ruangnya ±15 hari — tepat satu jarak empat
belas, dan satu jarak berarti 1 cicilan, di bawah lantainya.

### Alasan lama yang gugur

Empat belas hari dipilih karena sejalan dengan gajian dua mingguan, dengan
alasan "jarak lebih rapat membuat lebih banyak pesanan memenuhi syarat tetapi
tidak benar-benar meringankan — pelanggan menghadapi tagihan baru tiap minggu".

Yang tidak diperhitungkan: **trip tidak selalu dipesan berbulan-bulan di muka**,
dan yang dipesan mepet justru yang paling butuh dicicil. "Tagihan baru tiap
minggu" untuk rencana yang habis dalam dua minggu bukan beban yang dihindari
aturan itu — ia cuma bentuk pembayarannya.

Sewa sudah melewati persis putaran ini 22 Des, dengan sebab yang sama.

### Yang hilang cuma penghalangnya

`jarak_hari` **tidak pernah** dipakai untuk menaruh tanggal. `susun()` selalu
membagi rentang besok..tenggat rata sebanyak cicilannya, jadi yang terakhir
mendarat tepat di tenggat. Angka itu hanya dibaca `maksMenurutKalender()` untuk
memutuskan berapa yang MUAT. Satu berarti sebanyak hari yang tersisa.

Kalimat jaraknya ikut hilang sendiri — pesan penolakannya sudah membuangnya
saat nilainya 1 (dibangun untuk sewa). Satu perubahan config, bukan dua.

Yang tersisa sebagai penolak: trip yang berangkat dalam enam hari atau kurang.
Itu kalender, bukan aturan.

### Kunci config TIDAK digabung, walaupun nilainya kini sama

Godaan yang jelas: `jarak_hari` dan `jarak_hari_sewa` dua-duanya 1, kenapa tidak
satu kunci saja. Karena tenggat kedua jenis pesanan dihitung dari tanggal yang
berbeda — trip H-5 sebelum berangkat, sewa hari unit diserahkan — jadi
menaikkan salah satunya kelak akan diam-diam menaikkan yang lain.

Ujinya ikut berubah bentuk, bukan dihapus. Selama kedua nilainya sama, cabang
yang keliru **tidak terlihat dari nilainya**. Jadi ujinya sekarang menggeser
kunci trip di tempat (`config([… => 9])`) dan menuntut sewa tidak ikut bergeser.

### Empat uji perbatasan dihitung ulang

Semuanya memakai jarak 14 sebagai penolaknya, jadi semuanya jadi hijau-palsu
atau merah begitu angkanya dicabut. Yang dijaga tidak diubah — cuma
perbatasannya pindah ke rentang tempat kalender benar-benar menolak:

| Uji | Dulu | Sekarang |
|---|---|---|
| `kalender berhak menolak tangga harga` | berangkat 12 hari | 6 hari |
| `yang berlaku selalu yang lebih kecil…` | 40 hari → 3 | 8 hari → 3 |
| `penolakan menyebutkan alasannya` | 12 hari | 6 hari |
| `alasan penolakan … kata yang berbeda` | 10 hari | 6 hari |

Yang keempat patut dicatat: ia memeriksa KATA-KATA kalimat penolakan, jadi
begitu pesanannya diterima ia kehilangan kalimat yang diperiksanya — dan
`toContain` atas `null` memerah dengan pesan yang tidak menyebut sebab
sebenarnya ("Expected [iterable]"). Uji yang bergantung pada sesuatu DITOLAK
rapuh terhadap aturan yang dilonggarkan.

### Terukur

Mutasi: `jarak_hari` dikembalikan ke 14 → **3 uji merah**. Dipulihkan, 70 hijau.
Suite penuh Orcha **2555 lulus, 0 merah**; `pint` passed.
Sisi lemon tidak disentuh sama sekali — ia memang tidak menyalin satu pun
ambang, dan uji yang menolak angka ambang bocor ke lemon membuktikannya di sini.

## "Penuh padahal kuotanya 100" — kursi dibaca dari salinan sepuluh menit (24 Des 2026)

Dilaporkan pemilik proyek dengan tiga tangkapan berdampingan: layar Paket
Wisata menulis `11 – 12 Januari 2027 · 100 kursi · kuota sendiri · sisa 98`,
layar Daftarkan Rombongan menulis `11 – 12 Januari 2027 — penuh` berikut
`Sisa kursi tanggal ini 0 kursi`.

### Dibuktikan dulu, bukan diduga

Orcha ditanya langsung ke basis datanya, hanya angka:

```
kb id=12 kuota_kolom=100 kuota_dipakai=100 paket_id=79 kuota_paket=20
kursi_terpakai=2 sisa=98 penuh=false
pendaftaran di kb ini: dp => 2
```

Jadi Orcha benar. Yang salah salinannya di lemon.

### Sebabnya: `rujukan()` menyimpan data yang BERUBAH

`MemanggilOrcha::rujukan()` menyimpan **seluruh** jawaban `/rujukan` selama
sepuluh menit. Di dalamnya ikut `sisa_kursi`, `penuh`, dan `aktif` — tiga medan
yang berubah tiap ada pendaftar, pembatalan, kuota diubah, atau tanggal
ditutup. Cache itu dibangun untuk wilayah, provinsi, dan titik jemput; kursi
ikut terbawa karena ia kebetulan ada di muatan yang sama.

### Arah yang berbahaya bukan yang dilaporkan

"Penuh padahal kosong" menghalangi pekerjaan, jadi ia langsung dikeluhkan dan
memperbaiki dirinya sendiri. **"Kosong padahal penuh"** meloloskan rombongan ke
bus yang kursinya sudah habis, tidak menimbulkan satu pun galat, dan baru
ketahuan di hari keberangkatan — saat orangnya sudah berdiri di titik jemput.
Itu yang jadi alasan ini diperbaiki sekarang, bukan dicatat.

### Perbaikannya: timpa TIGA medan itu saja

`MemanggilOrcha::kursiTerkini()` menanyakan `/paket-wisata/{id}` dan
menimpakan `sisa_kursi`, `penuh`, `aktif` ke salinan yang sudah ada.

Yang **tidak** dilakukan, dan sebabnya penting: mengganti seluruh entri
tanggalnya dengan jawaban segar. `/rujukan` menyebut harganya `harga`,
`/paket-wisata/{id}` menyebutnya `harga_dipakai` — penggantian menyeluruh akan
menghapus kunci yang dibaca `hargaPublik()`, dan harganya jatuh ke nol tanpa
satu pun galat. Harga yang hilang diam-diam jauh lebih mahal daripada kursi
yang basi. Ada ujinya, dan jawaban palsunya sengaja membawa `harga_dipakai`
berisi angka yang berbeda.

Orcha tak terjangkau memakai salinan lama, bukan mengosongkan pemilihnya —
pilihan yang sama dengan yang sudah diambil `rujukan()` sendiri.

Diingat **sepermintaan** lewat properti privat: `keberangkatanSemua()`
dipanggil belasan kali dalam satu gambar ulang. Privat karena Livewire tidak
membawanya antar-permintaan — yang di sini justru yang dibutuhkan.

### Ternyata ada di LIMA tempat, dan yang kelima ditemukan pemindainya

Dicari dengan mata: empat. Ditemukan pemindai sumber: lima.

| Berkas | Dipakai untuk | Tindakan |
|---|---|---|
| `OrchaDaftarkanRombongan` | memilih tanggal pendaftaran baru | ditimpa |
| `OrchaPendaftaranDetail::pilihanRombongan()` | **memindahkan** rombongan | ditimpa |
| `OrchaPendaftaranDetail::pilihanKeberangkatanTujuan()` | **memindahkan** antar paket | ditimpa |
| `OrchaDaftarTungguList::rombonganPaket()` | **menawarkan kursi** ke yang mengantre | ditimpa |
| `OrchaPendaftaranList::keberangkatanPaket()` | label saringan saja | ditandai, tidak ditimpa |

Tiga di antaranya memakai kursi untuk MEMINDAHKAN orang — lebih mahal daripada
yang dilaporkan, karena rombongannya sudah ada dan kursinya sudah dijanjikan.
Daftar Tunggu paling tajam: ia ada justru karena kursinya habis.

Yang kelima sah tanpa penimpaan — ia cuma membaca `rentang_tanggal`.
Memaksanya memanggil Orcha berarti satu permintaan tambahan tiap kali admin
menyaring, demi angka yang tidak pernah digambar. Penandanya
(`kursi-tidak-dipakai`) ditulis DI BERKASNYA berikut alasannya, bukan disimpan
sebagai pengecualian di dalam uji — keputusan harus terbaca di tempat kejadian
oleh orang yang sedang mengubah layarnya.

### Penjaganya pemindai, bukan daftar nama

Memperbaiki lima tempat lalu menuliskan lima nama di catatan berarti layar
KEENAM mengulanginya. `OrchaKursiTerkiniTest` memindai `app/`: berkas yang
mengambil daftar tanggal dari `rujukan('paket_wisata')` wajib melewatkannya ke
`denganKursiTerkini()`, atau membawa penanda beralasan. Jalurnya diturunkan
dari pemindaian direktori, dan pemindainya menegaskan ia menemukan sesuatu
(`not->toBeEmpty()` + minimal 3) supaya tidak lulus hampa.

### Satu penjaga yang LOLOS HAMPA, ketahuan dari mutasi

Uji jumlah panggilan semula hanya `toBeLessThanOrEqual(2)`. **Nol panggilan pun
memenuhinya** — jadi ia tetap hijau justru ketika kursinya kembali dibaca dari
salinan basi. Ketahuan karena ia satu-satunya yang tidak ikut memerah saat
penimpaannya dicabut. Diberi batas bawah juga.

### Terukur

| Mutasi | Hasil |
|---|---|
| Penimpaan dicabut dari Daftarkan | merah, 4 uji |
| Ingatan sepermintaan dicabut | merah, tepat uji jumlah panggilan |
| Penimpaan dicabut dari Daftar Tunggu | merah, pemindainya menyebut nama berkasnya |

`OrchaKursiTerkiniTest` 7 uji / 19 asersi. Suite penuh **4229 lulus, 7 merah**
(patokan `Auth\*`); `pint` 1041 PASS. Sisi Orcha tidak disentuh — ia sudah benar.

## "Kenapa cicilan cuma 2×, seharusnya 5×" — tangga trip disamakan dengan sewa (24 Des 2026)

Rombongan Rp 6.075.000 ditawari **"Boleh dicicil sampai 2×"**. Yang menolak di
situ **tangga harganya, bukan kalendernya** — kalendernya baru saja dilonggarkan
sejam sebelumnya, dan gampang menyangka ia penyebabnya lagi.

Bentuk lamanya dua jenjang: 5 termin di atas sepuluh juta, 3 termin di atas
sejuta. Enam juta jatuh di jenjang bawah → 3 termin = **2 cicilan**.

### Alasan jenjangnya dicabut pemilik proyek sendiri

Tertulis di config sejak 22 Des: *"trip dibayar lewat rombongan yang satu orang
menalangi dulu, dan lima termin di sana berarti lima kali penagihan ke orang
yang sama untuk satu keberangkatan."*

Yang tidak diperhitungkan: **orang yang menalangi itu justru yang paling butuh
dicicil**, dan jenjang sepuluh juta membuat keringanannya hanya sampai ke
rombongan besar — yang paling tidak membutuhkannya.

Sekarang satu jenjang, sama persis dengan sewa: lewat sejuta → enam termin
alias lima cicilan. Yang membatasi tinggal kalendernya, dan itu batas yang
jujur: enam termin menuntut enam tanggal berbeda sampai tenggat H-5.

### Penjaga pemisahan kunci harus GANTI BENTUK, bukan cuma angkanya

Ini butir yang paling mudah dilewatkan. `tangga` dan `tangga_sewa` kini berisi
hal yang sama, dan penjaganya membandingkan **NILAI**:

```php
expect(collect($sewa)->max('maks_termin'))->toBe(6)
    ->and(collect($trip)->min('min_total'))->toBe(1_000_000);
```

Nilai yang kebetulan sama **tidak bisa membuktikan kunci mana yang dibaca**.
Menggabungkan kedua kunci akan lolos tanpa satu uji merah, dan sejak itu
mengubah salah satunya diam-diam mengubah yang lain — padahal yang membatasi
keduanya dihitung dari tanggal yang berbeda (trip H-5 sebelum berangkat, sewa
hari unit diserahkan).

Jadi yang diperiksa sekarang **perilakunya**: kunci trip digeser di tempat
(`config([… => [['min_total' => 5jt, 'maks_termin' => 2]]])`) dan sewa harus
tidak ikut bergeser. Pemeriksaan jatuh-kembali (tangga_sewa kosong) ikut
memakai tangga yang sudah digeser, jadi jatuhnya benar-benar terlihat: kalau
ia diam-diam memakai kuncinya sendiri, jawabannya 6 dan bukan 2.

**Polanya kedua kalinya hari ini.** Hal yang sama terjadi pada `jarak_hari`
beberapa jam sebelumnya. Aturannya pantas ditulis: *begitu dua kunci berisi
nilai yang sama, penjaga berbasis nilai berhenti menjaga — gantilah dengan
penjaga yang menggeser salah satunya.*

### Satu uji berubah arah, bukan dihapus

`tangga harga menentukan batas atasnya` dulu menjaga jenjang kedua. Jenjangnya
sudah tidak ada, jadi ia dibalik: rombongan 2,8 juta dan rombongan 12 juta
harus mendapat angka yang **sama**. Tangga dua jenjang yang diam-diam kembali
akan terlihat persis di situ.

Lima uji perbatasan lain dihitung ulang (`maks_termin` 3→6, jumlah pilihan
2→5, "5× tidak boleh diselundupkan" → 7×, pesan "maksimal 3 termin" →
"maksimal 6 termin").

### Yang SENGAJA tidak ikut, dan kenapa

```
[RINGAN] config/orcha.php — min_termin trip 2, sewa 3; trip masih menawarkan "1×"
  Munculkan: buka panel cicilan di Daftarkan Rombongan pada rombongan > Rp 1 juta
  Terjadi:   pilihan "1×" (uang muka + satu cicilan) ikut ditawarkan
  Seharusnya: belum tentu salah — "1×" sudah punya bentuknya sendiri (DP, lalu
             Pelunasan), dan itu alasan sewa melarangnya
  Rugi:      dua jalan untuk satu hal. Tidak ada uang yang salah hitung
```

Tidak dikerjakan karena menaikkannya **mengetatkan** — arah yang berlawanan
dengan dua permintaan terakhir pemilik proyek — dan akan menolak cicilan untuk
trip yang berangkatnya dekat: dua cicilan menuntut tiga tanggal. Sudah
ditanyakan tiga kali, belum dijawab.

### Terukur

| Mutasi | Hasil |
|---|---|
| Tangga dua jenjang dikembalikan | merah, 6 uji |
| Kunci sewa disatukan dengan trip | merah, tepat uji pemisahan |

Suite penuh Orcha **2555 lulus, 0 merah**; `pint` passed. Sisi lemon tidak
disentuh satu baris pun — ia memang tidak menyalin satu pun ambang, dan 18 uji
cicilan/kursi/pratinjau tetap hijau tanpa perubahan.

## Lantai termin trip naik ke 3 — "1×" hilang, dan aturannya selesai disamakan (24 Des 2026)

Langkah terakhir dari tiga yang menyamakan cicilan trip dengan Catat Sewa.
Ditanyakan tiga kali selama putaran ini; dijawab **"ya sama kan dengan sewa"**.

| Aturan | Sebelum putaran ini | Sesudah |
|---|---|---|
| Jarak minimal antar termin | 14 hari | **1** (tidak ada) |
| Tangga harga | 2 jenjang: 5× di atas 10jt, 3× di atas 1jt | **1 jenjang: 6× di atas 1jt** |
| Lantai termin | 2 (uang muka + 1 cicilan) | **3 (uang muka + 2 cicilan)** |

### Arahnya BERLAWANAN dengan dua yang sebelumnya, dan itu disengaja

Dua perubahan sebelumnya hari ini **melonggarkan**. Yang ini **mengetatkan**:
trip yang berangkat kurang dari delapan hari lagi kehilangan cicilan sama
sekali, karena dua cicilan menuntut tiga tanggal berbeda sampai tenggat H-5.

Itu akibat yang diterima, bukan diabaikan. Alasannya sama dengan yang sudah
berlaku untuk sewa: "cicilan 1×" sudah punya bentuknya sendiri yang lebih
sederhana — **DP, lalu Pelunasan** — dan menawarkannya lagi di bawah nama
cicilan berarti dua jalan untuk satu hal, yang satu menyeret jadwal plus
pengingat yang harus diurus. Yang menolak tetap disebutkan dengan angka
("cuma cukup untuk 1 cicilan, sedangkan paling sedikit 2"), jadi pilihannya
tidak hilang tanpa sebab.

### Pola yang sama untuk KETIGA kalinya dalam satu hari

`jarak_hari`, lalu `tangga`, sekarang `min_termin`. Tiap kali, kunci trip dan
kunci sewa berakhir dengan nilai yang sama, dan tiap kali penjaganya berhenti
menjaga karena ia membandingkan **nilai**. Nilai yang kebetulan sama tidak
membuktikan kunci mana yang dibaca; menggabungkan kuncinya lolos tanpa satu
uji merah, dan sejak itu mengubah salah satunya diam-diam mengubah yang lain.

**Aturannya, sekarang ditulis sekali supaya tidak ditemukan ulang:**

> Begitu dua kunci config berisi nilai yang sama, penjaga berbasis NILAI
> berhenti menjaga. Gantilah dengan penjaga yang **menggeser salah satunya di
> tempat** lalu menuntut yang lain tidak ikut bergerak.

Ketiganya sekarang berbentuk begitu, dan mutasi "satukan kuncinya" membunuh
ketiganya.

### Satu uji diperbaiki ARAHNYA, bukan cuma angkanya

`tombolnya pun tidak bisa dipaksa dari luar layar` memanggil `pilihAngsuran(2)`
pada pesanan yang **sudah lunas**, dan menuntut tidak ada rencana yang lahir.
Sejak lantainya 3, angka 2 ditolak **oleh lantainya** — ujinya tetap hijau
sambil tidak pernah lagi menyentuh hal yang dijaganya. Dinaikkan ke 3.

Jenis kerusakan yang sama juga mengenai `susun($trip, 2)` di uji tenggat dan
`jumlah_termin => 2` di uji surat tagihan: keduanya memakai angka yang kini
tidak sah untuk menguji hal yang sama sekali bukan tentang jumlah termin.
Delapan uji dihitung ulang seluruhnya.

### Terukur

| Mutasi | Hasil |
|---|---|
| Lantai dikembalikan ke 2 | merah, 2 uji |
| Kunci `min_termin` disatukan dengan sewa | merah, tepat uji pemisahan |

Penjaga barunya ikut menuntut **lantai mutlak 2** berapa pun isi config —
satu termin bukan angsuran, dan jadwal yang terbit di bawah itu cuma berisi
uang muka tanpa sisanya.

Suite penuh Orcha **2556 lulus, 0 merah**; `pint` passed. Sisi lemon tidak
disentuh satu baris pun; 18 uji cicilan/kursi/pratinjau tetap hijau.

## Pita bertint MENGISI lajurnya — putaran ketiga, dan kali ini diputuskan angka (24 Des 2026)

"masih ada space kosong", atas pita kuning "Paket ini tidak lahir dari RAB".
Bunyinya sama persis dengan dua keluhan sebelumnya di layar ini.

### Dua putaran sebelumnya memindahkan lubangnya, bukan menutupnya

```
23 Des  kotaknya dibuat width: fit-content supaya kuning kosong DI DALAM
        pita hilang (284px). Berhasil — dan lubangnya pindah ke LUAR.
23 Des  dua pita hasil ditaruh bersebelahan dalam .dk-pita-rak. Berhasil,
        tapi hanya untuk pita yang PUNYA pasangan.
24 Des  pita yang berdiri sendiri masih bolong.
```

### Diukur dulu, dan angkanya membalik dugaan

Pemindai atas tiap `.dk-kotak` di delapan pratinjau, 1280px:

```
di dalam rak      sisaLuar 0
berdiri sendiri   sisaLuar 95, 95, 267, 65, 93      <- lima pita
```

Dugaan yang wajar: lebarkan saja, tapi nanti kuning kosong di dalamnya
kembali. **Angkanya bilang sebaliknya.** Kekosongan DALAM diukur juga, dengan
probe yang sama pada kedua bentuk:

```
                                 sisaDalam @1470   sisaDalam @1280
pita hasil DI DALAM RAK (diterima)      518/544          328/354
pita formulir yang DIKELUHKAN            303              460  (sesudah dilebarkan)
```

Pita yang dipakai tiap hari di layar hasil — **tidak pernah dikeluhkan** —
justru punya kekosongan dalam yang **lebih besar** daripada yang dikeluhkan di
sini. Jadi bukan kekosongan dalam yang terbaca sebagai lubang: mata membaca
tepi kanan prosa yang bergerigi sebagai hal biasa, dan **tint yang berhenti
sebelum lajurnya** sebagai hal yang salah.

Tanpa mengukur, saya hampir memilih arah yang salah untuk ketiga kalinya.

### Yang dikerjakan

`.dk-kotak { width: auto; max-width: 100%; }` — satu baris menggantikan
`fit-content` berikut langit-langit `calc(78ch + 69px)`.

Langit-langit 78ch **tetap, tapi pada KALIMATNYA** (`.dk-kotak > span`). Versi
yang ikut mencabutnya dicoba dan dikembalikan: itu lebar baca, dan tanpa
batas itu barisnya 951px di 1470 — pelebaran kotak tidak menuntut pelebaran
kalimat. Hasilnya bentuk yang sama persis dengan pita di dalam rak.

Terukur sesudahnya: `sisaLuar` **0–2px di 390/768/1280/1470** (2px itu garis
tepinya). Tujuh angka **24× BERSIH** (delapan pratinjau × 390/768/1280), dan
PNG 1280 dibuka untuk kedua pita — keduanya kini sejajar dengan medan isian di
atasnya, yang memang patokan mata sesungguhnya.

### Satu uji penjaga harus BERUBAH ARAH, bukan diperbaiki angkanya

`pita yang membawa tombol` menjaga langit-langit 23 Des **sebagai
mekanismenya**: ia menuntut `calc(78ch + 69px)` ada di kotaknya. Yang
sebenarnya dijaga — pita bertumpuk berakhir di garis yang sama — sekarang
dipenuhi mekanisme lain, dan lebih langsung: semua pita selebar lajurnya.
Jadi asersinya dibalik menjadi larangan: langit-langit itu **tidak boleh
kembali** ke kotaknya.

Pelajarannya sama dengan yang sudah tiga kali muncul hari ini: penjaga yang
mengunci CARA, bukan AKIBAT, menghalangi perbaikan berikutnya dan memerah
tanpa menunjuk cacat.

### Komentar CSS memerahkan uji yang membaca urutan markah

`OrchaRombonganPerJenisTest` memastikan pita itu berada SESUDAH kolom paket,
lewat `strpos` atas HTML terender. CSS layar ini ditulis inline (aturan keras:
`public/build` di-gitignore), jadi **komentar di dalam `<style>` ikut
terkirim** — dan komentar baru yang mengutip kalimat pitanya ditemukan lebih
dulu, membalik urutan yang diperiksa.

Merah yang tidak menunjuk cacat apa pun. Diperbaiki dengan mencari MARKAHNYA
(`<strong>Paket ini tidak lahir dari RAB.`), bukan kalimatnya, plus asersi
bahwa markahnya memang ketemu. Keluarga jebakan yang sama dengan
`BladePhpSebarisTest`: pemindai yang tidak membedakan komentar dari isi.

### Terukur

| Mutasi | Hasil |
|---|---|
| `fit-content` dikembalikan ke `.dk-kotak` | merah, 2 penjaga |

`OrchaDaftarkanTataLetakTest` 6 uji / 48 asersi. Suite penuh **4229 lulus, 7
merah** (patokan `Auth\*`); `pint` 1041 PASS.

## Bilah sumber angka ikut bentuk pita bersama — dan sumbernya berhenti disebut dua kali (24 Des 2026)

Keluhan pemilik proyek atas tangkapan pita hijau "**Terisi dari harga paket
tanggal 11 – 12 Januari 2027** — yang salah dibetulkan di sana, bukan di sini.
Saat membayar nominalnya bertambah **Rp 500 – Rp 1.500** sebagai penanda, bukan
biaya." berikut tombol **Ubah manual**:

> tampilan nya masih kurang rapi, menarik dan clean

**Yang kurang BUKAN lebarnya, dan itu diukur dulu sebelum apa pun disentuh.**
Putaran sebelumnya baru saja membuat `.dk-kotak` mengisi lajurnya, dan bilah ini
memang sudah bersih: `sisaLuar` 0 di 1470/1280/768/390. Kalau perbaikannya
dimulai dari dugaan "masih ada ruang kosong", yang berubah lebarnya — dan
keluhannya kembali putaran berikutnya.

### Yang sebenarnya salah: satu peran, dua rupa

Bilah ini punya gaya sendiri, `.dk-sumber`, yang mengulang peran `.dk-kotak`
dengan angka yang sedikit berbeda di tiap barisnya:

| | `.dk-sumber` (lama) | `.dk-kotak` (bersama) |
|---|---|---|
| ikon | telanjang di tepi kalimat | berpetak bertint 28×28 |
| padding | 11px 13px | 12px 14px |
| radius | 12px | 13px |
| huruf | .82rem | .85rem |
| tombol | `.dk-sumber-tombol` | `.dsb-tombol` |

Perannya identik: kalimat bertint yang menerangkan keadaan, dengan satu tindakan
di kanannya. Sebabnya bahkan sudah tertulis di berkas yang sama, saat ikon
`.dk-kotak` diberi petak: *"ikon telanjang di sebelah kalimat bold membuat pita
ini terbaca sebagai bentuk lain, padahal perannya sama."* Catatan itu ada, dan
bilah ini tetap luput — karena ia gaya terpisah, jadi perbaikan pita tidak
pernah menyentuhnya.

Sembilan aturan `.dk-sumber*` dihapus; markahnya jadi
`.dk-kotak is-aman|is-awas is-beraksi mb-0` dengan `.dsb-tombol is-aman|is-awas`.
Yang hilang bersama gaya lamanya, dan itu disengaja: aturan "tombolnya TIDAK
menyusut". `.dsb-tombol` memang tidak menyusut, dan di bawah 576px ia turun ke
barisnya sendiri melebar penuh — bentuk yang sudah terukur di pita lain.

**`mb-0` bukan hiasan.** Raknya `row g-3`, dan `.dk-kotak` membawa
`margin-bottom: 14px` untuk tumpukan di luar row. Tanpa `mb-0` margin itu
menumpuk dengan gutter dan pita di bawahnya jatuh 30px sementara tetangganya
16px. Pita tetangga di kartu yang sama sudah memakai `mb-0` dengan sebab persis
sama.

Terukur sesudahnya, di `daftarkan-rab-ada`:

| lebar | kotak | tombol | ikon | selisih pusat ikon–tombol | sisa kanan tombol |
|---|---|---|---|---|---|
| 1470 | 673 | 150×44 | 28×28 | 0 | 1px |
| 1280 | 830 | 150×44 | 28×28 | 0 | 1px |
| 768 | 645 | 150×44 | 28×28 | 0 | 1px |
| 390 | 277 | 247 melebar penuh di barisnya sendiri | 28×28 | — | — |

`sisaLuar` 8px di tiap lebar, dan itu BUKAN lubang: `lajurPadKiri`/`Kanan` juga
8px — persis gutter `row g-3`, sama dengan tiap pita tetangganya. Probe yang
melaporkan angka itu sengaja ikut mengembalikan padding lajurnya, supaya angka
yang sah tidak terbaca sebagai cacat di putaran berikutnya.

### Cacat kedua yang baru terlihat SESUDAH potretnya dibuka

Tujuh angka BERSIH 15× (lima pratinjau × 390/768/1280) — dan potretnya tetap
memperlihatkan sesuatu yang tidak tersentuh ketujuh angka itu. Kepala seksi 3
berbunyi:

> Terisi dari **RAB-2612-4FXU**. Per orang, bukan per rombongan.

dan pita hijau 28px di bawahnya membuka dengan **Terisi dari RAB-2612-4FXU**.
Kalimat yang sama persis, dua kali, bersebelahan.

Yang dicabut yang di KEPALA, bukan yang di pita: pitanya membawa tombol pembuka
kuncinya dan peringatan kode unik, jadi ia harus menyebut sumbernya sendiri.
Keterangan kepala tidak membawa apa pun selain pengulangan. Tiga uji yang
menuntut "Terisi dari" terbit di layar ini (`OrchaRombonganAngkaSemiOtomatisTest`,
`OrchaRombonganRabTest`, `OrchaRombonganHargaPublikTest`) tetap hijau — ia
memang masih terbit, dari pitanya.

### Mutasi

| Mutasi | Hasil |
|---|---|
| markah dikembalikan ke `.dk-sumber` | merah |
| tombol dikembalikan ke `.dk-sumber-tombol` | merah |
| `mb-0` dicabut | merah |
| kepala seksi mengulang sumbernya lagi | merah |

### Pelajaran alat: `toContain` pada string TIDAK menerima pesan

Penjaga baru ini merah saat pertama ditulis, atas markah yang sebenarnya ada.
Sebabnya `expect($isi)->toContain($jarum, 'pesan galat')` — pada string,
`toContain` menerima BANYAK jarum, jadi pesannya ikut dicari sebagai jarum kedua.
Ujinya merah atas kalimat yang memang tidak pernah ada di Blade, dan galatnya
menunjuk baris yang benar dengan sebab yang salah. Bentuk yang benar kalau
pesannya perlu: `expect(str_contains(…))->toBeTrue('pesan')`.

### Yang diukur

- `vendor/bin/pint` — 1041 PASS.
- Suite lemon — **4232 lulus, 7 merah** (tujuh patokan `Auth\*`, tidak ada
  tambahan; `KopPdfBerulangTest` hijau pada jalan ini).
- Tujuh angka — **15× BERSIH**, dan PNG 1280 serta 390 dibuka dan dilihat.

## Daftar peserta: bobot warna dibalik, dan lubang di ponsel yang lolos tujuh angka (24 Des 2026)

Keluhan pemilik proyek atas tangkapan blok peserta (jumlah peserta, total
tagihan, pita cara mengisi, tabel nama):

> tampilan nya masih kurang rapi, menarik dan clean

Tiga cacat terukur, dan **yang paling berat tidak ada di tangkapan itu**.

### 1. Bobot warna terbalik — tindakan paling jarang, warna paling kuat

Tombol buang baris berlatar merah muda pekat bergaris merah, berulang pada TIAP
peserta. Empat puluh nama berarti empat puluh blok merah; di potret 1470px
unsur paling menonjol di seluruh daftar adalah kolom buang — bukan nama, yang
justru isi daftarnya.

Bentuk itu BENAR di tabel Orcha lain: satu-dua tombol per baris, berdampingan
dengan aksi lain yang juga berwarna, dan catatannya di `gaya.blade.php` sudah
menyebut alasannya. Yang salah pemakaiannya di daftar yang barisnya puluhan.

**Yang dicabut latar dan garisnya, BUKAN merahnya.** Ikonnya tetap merah sejak
awal — di tablet dan HP hover tidak ada, jadi tanda bahaya yang baru muncul saat
disorot tidak pernah muncul sama sekali, tepat di tempat salah-tekan paling
mungkin. Latar merahnya kembali pada `:hover` dan pada `:focus-visible`; fokus
disebut tersendiri karena yang menyusuri daftar dengan Tab tidak punya hover.
`.orcha-aksi-hapus` di layar lain tidak disentuh.

### 2. Tinggi dan lebar tidak seragam

Terukur: tombol **42×42** di sebelah isian **40,64** tinggi, di kolom **40px**
lebar. Tepi atas dan bawahnya melewati isian, dan lebarnya meluber 2px dari
kolomnya. Sesudahnya **40×41** dengan isian 41 — lewat `align-self: stretch`,
bukan angka yang diketik: angka yang diketik meleset lagi begitu padding
`.dsb-isian` berubah.

`width` dan `padding` memakai `!important`, dan itu bukan kemalasan: tata letak
admin memasang padding 10px 20px pada `.btn` dengan `!important`, dan padding
itulah yang membuat ukurannya meleset. Preseden yang sama sudah dipakai
`.kg-btn-kecil` dan `.rb-biaya-aksi .btn`, masing-masing dengan catatannya.

### 3. Tombol penambah baris selebar lajurnya

Terukur **673px dari lajur 673** — tombol sekunder dengan lebar maksimum,
berlatar putih bergaris dan berbayang, yang terbaca sebagai kotak besar kosong
di bawah daftar. Sesudahnya **131px**, dan tetap melebar penuh di ≤575.98px.

Dibungkus wadah flex, bukan diberi `width`/`display` sendiri: `.dsb-tombol` di
layar ini computed-nya `display: flex` (bukan `inline-flex` bawaannya), jadi
sebagai anak blok ia melebar penuh. Melawan itu dengan menebak selector yang
menimpanya adalah perang spesifisitas yang kalah diam-diam begitu salah satunya
berubah. Anak flex menyusut ke kontennya apa pun nilai `display`-nya.

### 4. Yang paling berat: lubang di 390px yang lolos tujuh angka

Di ≤767.98px grid barisnya `2.2rem 1fr 2.5rem`, dan hanya jemput serta kelamin
yang dipaksa ke kolom 2/4. Tombol buang — anak terakhir — jatuh ke tempat kosong
berikutnya menurut penempatan otomatis: **baris keempat, kolom pertama**, tepat
di bawah angka nomornya, dengan dua pertiga lajur kosong di kanannya.

Terukur: tombolnya di `x=66`, sama persis dengan kolom nomor; sesudah diperbaiki
`x=284`, di tepi kanan barisnya. Letak tiap sel kini DISEBUT
(`grid-column` + `grid-row` untuk kelima selnya), tidak diserahkan ke penempatan
otomatis.

**Ketujuh angka melaporkan BERSIH untuk tata letak itu.** `wadahKosong`
memeriksa elemen yang tidak berisi, bukan ruang yang menganggur di sebelah
elemen yang berisi. Mata yang menemukannya, sesudah angkanya nol — dan itu
persis sebab aturan "angka nol tidak cukup, buka PNG-nya" ada.

### Mutasi

| Mutasi | Hasil |
|---|---|
| latar merah kembali ke tombol buang | merah |
| merah ikonnya dicabut (abu, baru merah saat hover) | merah |
| tinggi diketik sebagai angka, tidak ikut isian | merah |
| letak sel ponsel dikembalikan ke penempatan otomatis | merah |
| wadah tombol tambah dicabut | merah |
| kelas `kolom-nama` dicabut dari markah | merah |

### Pelajaran alat (yang KEDUA kalinya): komentar CSS inline ikut terkirim

Suite merah di `OrchaRombonganLengkapTest > hanya satu cara mengisi peserta yang
tergelar`, atas tombol yang memang sudah tersembunyi. Sebabnya komentar CSS baru
yang MENGUTIP label tombolnya; CSS layar ini ditulis inline, jadi komentarnya
ikut terkirim ke HTML terender dan `->not->toContain(…)` menemukannya.

Sebab yang persis sama sudah memerahkan `OrchaRombonganPerJenisTest` 24 Des 2026
pagi. **Aturannya: komentar di CSS inline tidak mengutip teks UI apa pun.**
Komentarnya ditulis ulang tanpa kutipan, berikut catatan kenapa.

### Sisa yang DICATAT, tidak dikerjakan sekarang

```
[RINGAN] daftarkan.blade.php:471 — kolom nama di ≤767.98px cuma 167px, lebih
         sempit daripada titik jemput dan kelamin (215px), padahal nama yang
         jadi isi utamanya.
  Munculkan: ukur .orcha-baris-peserta di 390px — isiW=35,167,215,215,40
  Terjadi:   placeholder "Sama dengan pemesan" terpotong jadi "Sama dengan
             pemesa"; nama panjang ikut terpotong saat diketik
  Seharusnya: kolom nama paling tidak selebar dua kolom lain di bawahnya
  Rugi:      cuma kurang rapi — nilainya tetap utuh, isiannya bisa digulir
```

### Yang diukur

- `vendor/bin/pint` — 1041 PASS.
- Suite lemon — **4234 lulus, 7 merah** (tujuh patokan `Auth\*`, tidak ada
  tambahan).
- Tujuh angka — **18× BERSIH** (enam pratinjau × 390/768/1280), nol baris
  `TIDAK SAH`; PNG 1470 dan 390 dibuka dan dilihat.

## Pratinjau pesan jadi gelembung, dan ruang kanannya diisi tombol salin (24 Des 2026)

Keluhan pemilik proyek atas blok "Pesan yang akan dikirim" di lembar serah:

> tampilan nya masih kurang rapi, menarik dan clean

### Yang terukur sebelum apa pun disentuh

| | sebelum | sesudah |
|---|---|---|
| kotak di 1470 | 1020px | rak 1020, gelembung 645 |
| baris terpanjang | 795px (±120 huruf) | 628px (78ch) |
| ruang kanan | — | 360px, diisi tombol salin |
| tinggi | 197px | 218px |

Batas baca yang dipakai layar ini sendiri **78ch**, dan ini pesan percakapan —
yang di tempat tujuannya tidak pernah selebar itu. Yang dilihat admin bukan
bentuk pesan yang akan diterima pemesan, melainkan paragraf lebar yang kebetulan
berisi teksnya.

### Raknya yang mengisi lajur, gelembungnya yang tidak

Pelajaran 24 Des 2026 berbunyi *"tint yang berhenti sebelum lajurnya dibaca
sebagai salah"*, dan ia berlaku untuk pita yang perannya menerangkan keadaan. Di
sini ruang di kanan gelembung bukan putih kartu yang menganggur — ia latar
percakapan, bagian dari bentuknya. Sudut kiri-bawah 4px: satu sudut yang berbeda
sudah cukup membuat kotak terbaca sebagai gelembung.

**Rata kiri, walaupun pesan ini dikirim OLEH admin** dan gelembung keluar
lazimnya rata kanan. Arah gelembung dipertukarkan dengan pangkal baca: blok ini
dibaca untuk MEMERIKSA isi pesan sebelum tombol WhatsApp ditekan, dan gelembung
rata kanan menaruh awal tiap barisnya di tengah layar 1470px. Yang menyatakan
pesan ini milik kita bukan sisi gelembungnya, melainkan judul seksinya.

### Ruang kanan diisi tindakan, bukan dilebarkan

360px latar polos tersisa sesudah gelembungnya dibatasi. Keluhan "masih ada
space kosong" sudah tiga kali muncul di layar ini, dan jawaban yang bertahan
bukan melebarkan sesuatu — melainkan menaruh tindakan di ruang yang menganggur.
Pola yang sama sudah dipakai pita bertint bertombol 23 Des 2026.

**Tombol salin bukan hiasan.** Tombol WhatsApp di kaki membuka aplikasinya
dengan pesan terisi, dan itu tidak menolong admin yang mengirim lewat WhatsApp
Web yang sudah terbuka, lewat SMS, atau lewat surel. Memakai pola salin yang
sudah ada di `bantu-bayar` berikut jalan cadangan `execCommand` — tablet yang
membuka lemon lewat alamat LAN (http) tidak punya `navigator.clipboard` sama
sekali. Lebar tombolnya dipatok kata terpanjang yang ikut dirender tapi tak
terlihat, bukan `min-width` yang ditebak.

Teksnya disalin dari DOM lewat `x-ref`, BUKAN disisipkan sebagai argumen Alpine:
`$pesan` memuat baris baru dan tanda kutip, dan menaruhnya di dalam
`x-on:click="salin('…')"` memutus atributnya di kutip pertama — yang rusak bukan
tombolnya saja melainkan seluruh blok `x-data`.

Keterangan seksinya ikut berubah menyebut kedua jalan. Kalimat lamanya menyebut
satu-satunya jalan yang dulu memang satu-satunya; dibiarkan, ia jadi keterangan
yang menyangkal tombol di sebelahnya.

### Dugaan yang DIBUKTIKAN SALAH, dan karena itu tidak dikerjakan

Dugaan: tautan panjang di dalam pesan melebarkan halaman di 390px, karena
`overflow-wrap` -nya `normal`. Diuji dengan memasang tautan sepanjang yang ada di
tangkapan lalu mengukur: `gulirMendatar` tetap **false**, `scrollWidth` kotaknya
tetap sama dengan `clientWidth`. Peramban memutus URL setelah `/` dan `?`
walaupun `overflow-wrap`-nya normal. Dugaan yang masuk akal, dan salah —
`overflow-wrap: anywhere` tidak jadi ditambahkan.

### Mutasi

| Mutasi | Hasil |
|---|---|
| latar rak dicabut | merah |
| lebar baca gelembung dicabut | merah |
| sudut gelembung disamakan | merah |
| pengukur lebar tombol salin dicabut | merah |
| keterangan seksi dikembalikan ke kalimat lama | merah |
| jalan cadangan salin dicabut | **SELAMAT** → penjaganya diperbaiki, lalu merah |

### Penjaga yang LOLOS HAMPA, dan bagaimana ketahuan

`expect($isi)->toContain("document.execCommand('copy')")` lolos walaupun jalan
cadangan milik pesan dicabut: berkas ini punya **dua** tombol salin, dan yang
satunya masih memuat kalimat itu. Hanya uji mutasi yang membedakannya dari
kalimat yang terbaca meyakinkan.

Diperbaiki jadi memeriksa DI DALAM blok `x-data` pesan. Percobaan pertama
memotong 1200 huruf dari pangkalnya dan jatuh **291 huruf terlalu pendek** —
komentar di dalam blok memakan ruangnya — jadi ujinya merah atas jalan cadangan
yang sebenarnya ada. **Jendela potongnya sekarang diukur dari markah
gelembungnya, bukan dari jumlah huruf yang ditebak**; jendela yang diukur dari
markah tidak basi begitu komentarnya bertambah.

### Yang diukur

- `vendor/bin/pint` — 1041 PASS.
- Suite lemon — **4235 lulus, 7 merah** (tujuh patokan `Auth\*`, tidak ada
  tambahan).
- Tujuh angka — **18× BERSIH** (enam pratinjau hasil × 390/768/1280), nol baris
  `TIDAK SAH`; PNG 1470 dan 390 dibuka dan dilihat.

## Pesan WhatsApp tautan bayar: satu kalimat datar jadi pesan yang bisa dipakai (24 Des 2026)

Dilaporkan pemilik proyek atas tangkapan pesan yang benar-benar terkirim dari
layar Daftarkan Rombongan:

> saat di klik kirim lewat whatsapp pesan nya kurang profesional dan belum sesuai

Isinya satu baris:

```
Halo, ini tautan untuk membayar sewanya: https://staging.doku.com/checkout-link-v2/…
```

Tiga hal salah sekaligus, dan **sebabnya struktural, bukan salah ketik**: pesannya
diketik di `hasil-tautan.blade.php`, partial yang dipakai TIGA layar (Catat
Sewa, Bantu Bayar, Daftarkan Rombongan). Kalimat yang benar di satu layar
terpaksa dipakai dua layar lain.

| Yang salah | Akibatnya |
|---|---|
| menyebut **sewa** kepada pelanggan trip | pesan yang jelas salah kirim; kepercayaan hilang sebelum halaman bayarnya dibuka |
| tidak menyebut **nominal** | uang muka yang tidak pernah disebut angkanya bukan uang muka, cuma istilah |
| tidak menyebut **kode unik** | nominal DOKU tidak pernah bulat; yang menerima angka ganjil tanpa penjelasan MEMBULATKANNYA, dan nominal yang dibulatkan tidak dikenali gerbangnya — uangnya masuk, pembayarannya tidak pernah tercatat |

### Penyusunnya pindah ke satu tempat

`App\Support\PesanTautanBayar::susun($tagihan, $nama, $objek, $kode)`. Yang
berbeda per layar cuma dua kata, dan keduanya dikirim pemanggilnya:
`pendaftaran rombongan <paket>` / `sewa <kendaraan>`.

Yang dibawa pesannya sekarang, masing-masing dengan sebabnya: nominal persis,
asal angka ganjilnya, metode yang dipilih, tautannya **di barisnya sendiri**
(tanda baca yang menempel di ujung URL ikut termakan WhatsApp dan menghasilkan
halaman yang tidak ditemukan), dan batas berlakunya — halaman DOKU kedaluwarsa,
dan yang membuka tautan mati menyimpulkan tokonya yang rusak, bukan tautannya
yang lewat.

Yang SENGAJA tidak dibawa: nominal sisa, rincian paket, syarat pembatalan.
Pesan yang panjang dibaca sepintas, dan yang hilang saat dibaca sepintas justru
angka yang harus dibayar persis.

### Dua cacat yang baru terlihat saat keluarannya DICETAK

Ujinya hijau, dan keluarannya tetap salah di dua tempat — ketahuan karena
pesannya dicetak dan dibaca, bukan hanya diasersi:

1. **"25 December 2026"**. `translatedFormat` mewarisi locale aplikasi, dan
   locale lemon `en`. Satu frasa Inggris di tengah pesan yang seluruh kalimat
   lainnya bahasa Indonesia — dan yang membacanya pelanggan, bukan admin.
   `->locale('id')` kini disebut tegas.
2. **Dua kurung berdampingan**: `… Dieng Sunrise (UJI COBA) (kode OT-2412-…)`.
   Nama paket sering sudah memuat kurung sendiri. Kodenya pindah ke barisnya
   sendiri, `Kode pemesanan: …` — sekalian bisa disalin tanpa ikut membawa
   tanda baca.

### Mutasi

| Mutasi | Hasil |
|---|---|
| `locale('id')` dicabut | merah |
| peringatan pembulatan selalu terbit | merah |
| nominal tidak disebut | merah (2 uji) |
| tenggat rusak ditulis apa adanya | merah |
| pesan tetap terbit tanpa tautan | merah |
| partial mengetik pesannya sendiri lagi | merah |
| satu layar berhenti mengirim nama/objek/kode | merah |

Dua penjaga terakhir yang menahan cacat aslinya kembali. Yang kedua memakai
**pemindai direktori**, bukan daftar berkas yang diketik: layar keempat yang
memakai panel ini besok harus ikut ketahuan, dan ia menegaskan menemukan
sedikitnya tiga pemakai supaya tidak lolos hampa saat jalurnya salah.

### Yang diukur

- `vendor/bin/pint` — 1043 files, bersih sesudah satu perbaikan gaya.
- Suite lemon — **4246 lulus, 7 merah** (tujuh patokan `Auth\*`, tidak ada
  tambahan).
- Keluaran pesannya dicetak dan dibaca untuk dua bentuk: trip berkode unik
  berikut metode, dan sewa tanpa kode unik tanpa metode.

---

## Pesan yang akan dikirim: gelembungnya DIBUANG — 24 Des 2026

Keluhannya diulang persis pada bentuk yang baru saja dibuat untuk menjawabnya:
*"tampilan nya masih kurang rapi, menarik dan clean. pastikan clean dan tidak
ada space kosong"*, kali ini atas gelembung-di-dalam-rak.

Yang membuat putaran sebelumnya salah arah sudah tertulis di berkas ini, dan
saya melanggarnya sendiri satu putaran kemudian:

> bukan kekosongan dalam yang terbaca sebagai lubang — tepi kanan prosa yang
> bergerigi dibaca sebagai hal biasa, tint yang berhenti sebelum lajurnya
> dibaca sebagai salah

Gelembung di dalam rak **persis** permukaan yang berhenti sebelum lajurnya.
Angkanya sudah mengatakannya sejak putaran itu: `sisaLuar` gelembung **360px**
di 1470. Saya membaca angka itu sebagai "ruang yang bisa diisi tombol", padahal
ia menyebut lubangnya.

### Bentuk sekarang

Satu kotak yang mengisi lajurnya; yang dibatasi lebar bacanya **kalimatnya**,
bukan kotaknya — `.orcha-pesan-siap > span { max-width: 78ch }`. Tombol salin
naik ke kepala seksi, berjangkar kanan, sejajar judulnya seperti tiap kepala
kartu lain di aplikasi ini.

| Diukur | 1470 | 1280 | 390 |
|---|---|---|---|
| lebar kotak | 1020 | 830 | 277 |
| `sisaLuar` (kotak vs lajur) | 0 | 0 | 0 |
| baris terpanjang | 661 | 661 | — |
| tombol salin | 139×44 | 139×44 | 277×44 (penuh) |
| `sisaKanan` tombol | 0 | 0 | 0 |

### Tiga pelajaran alat, semuanya dari cacat yang terpotret

1. **Kueri media TIDAK menambah spesifisitas — letak bloknya penting.** Blok
   `@media` untuk kepala seksi mula-mula ditulis bersama gaya pesan, 800 baris
   **sebelum** `.dk-seksi-kepala { display: flex }`. Aturan dasarnya menang.
   Terpotret di 390px: judul "Pesan yang akan dikirim" pecah satu kata per
   baris dengan tombol tetap bertahan di kanan. Bloknya dipindah ke tepat
   sesudah definisi dasarnya, berikut komentar kenapa letaknya mengikat.
2. **KISI, bukan `flex-wrap`** — dilanggar untuk **kedua** kalinya, sesudah
   pelajaran yang sama ditulis untuk `.dk-kotak.is-beraksi`. Dengan `flex-wrap`,
   judul berikut keterangannya punya lebar dasar `max-content`, jadi ia tidak
   muat di sebelah ikon dan turun — **ikonnya tinggal sendirian di baris
   pertama dengan lajur kosong di kanannya**. Lubang baru, di putaran yang
   keluhannya justru "tidak ada space kosong".
3. **`ukur.mjs` memotong keluaran probe pada ~700 karakter.** Probe yang
   mengembalikan objek bersarang pulang sebagai JSON terpotong. Probe menulis
   string ringkas sekarang.

### Dua cacat CSS yang SALING MENUTUPI — dan lolos dari tujuh angka

Ditemukan bukan oleh mata dan bukan oleh tujuh angka, melainkan oleh
`GayaOrchaSampaiTest` yang menuduh `.dk-seksi-kepala` bentrok `flex vs grid`.
Tuduhannya benar, sebabnya bukan yang saya duga:

```
[BERAT] daftarkan.blade.php:514 + :1252 — "}" yatim di satu tempat dan @media
        tak tertutup di tempat lain, saling menyeimbangkan hitungan
  Munculkan: GayaOrchaSampaiTest > satu nama kelas tidak dipakai untuk dua hal
             yang display-nya bentrok
  Terjadi:   blok @media dipindah, isinya ikut tapi "}" penutupnya tertinggal.
             Di tempat barunya @media tidak pernah ditutup, jadi
             .dk-tuntas-kaki — satu-satunya aturan sesudahnya — ikut terkurung
             dan HILANG di atas 576px
  Seharusnya: tiap @media ditutup; tidak ada "}" yatim
  Rugi:      tampilan — kaki kartu hasil kehilangan garis pemisah, jarak, dan
             rata tengahnya di desktop
```

**Kenapa peramban tidak mengeluh:** `}` yatim di tingkat atas dibuang diam-diam,
dan `@media` yang tidak ditutup dianggap tertutup di akhir stylesheet. Halaman
tetap 200, tidak ada berkas yang 404, `cloakTersisa` nol — tidak ada satu pun
dari tujuh angka yang menyentuh aturan CSS yang tidak pernah berlaku.

**Kenapa MENGHITUNG kurawal tidak cukup:** saat cacat ini hidup, berkasnya punya
**182 `{` dan 182 `}` — seimbang.** Dua cacatnya saling menutupi. Yang
menangkapnya hanya melacak kedalaman: sebuah `}` yang datang saat kedalaman
sudah 0 adalah yatim, apa pun jumlah totalnya.

Penjaganya ditambahkan: `GayaOrchaSampaiTest > kurawal CSS tiap layar Orcha
berpasangan, dan tidak ada tutup yatim`, melintasi SEMUA layar Orcha, bukan
layar ini saja.

**Dan penjaga itu langsung mengajari satu hal tentang dirinya sendiri:** putaran
pertamanya menuduh enam layar. Keenamnya punya komentar Blade yang MENYEBUT
`<style>` — justru untuk menjelaskan kenapa gayanya ditulis telanjang — jadi
pencocokan non-serakah mulai dari komentar itu dan `--}}` di ujungnya terbaca
sebagai dua tutup yatim. Komentar Blade kini dibuang **sebelum** `<style>`
dicari, bukan sesudah; dan nomor barisnya dihitung dari awal berkas supaya yang
dilaporkan bisa langsung dibuka.

### Mutasi

| Mutasi | Hasil |
|---|---|
| `max-width: 78ch` dicabut dari kalimatnya | merah |
| `max-width` dipasang di kotaknya, bukan kalimatnya | merah |
| `white-space: pre-wrap` dicabut | merah |
| rak gelembung dibangun lagi | merah |
| tombol salin lepas dari jangkar kanannya | merah |
| kepala seksi kembali `flex-wrap: wrap` di ponsel | merah |
| petak pengukur lebar tombol dibuang | merah |
| jalan mundur `execCommand` dicabut | merah |
| `}` yatim dipulihkan | merah |
| `@media` kepala seksi tidak ditutup | merah |

Dua mutasi **selamat** lebih dulu, dan keduanya karena jarumnya tidak unik:
`grid-column: 1 / -1; width: 100%; …` ada **4×** di berkas ini (milik
`.dk-kotak.is-beraksi` juga), dan blok 32 spasi di sekitar `execCommand` ada 2×
(ada dua tombol salin di layar ini). Mutasi yang mengenai blok yang salah
melaporkan penjaga yang sehat sebagai lemah. **Selalu `assert s.count(jarum) == 1`
sebelum mengganti**, dan kalau tidak unik, targetkan lewat indeks dari penanda
bloknya.

---

## Pesan WhatsApp pendaftaran rombongan: dari "Halo Kak joko" — 24 Des 2026

Keluhannya: *"saat di klik kirim lewat whatsapp pesan nya kurang profesional
dan belum sesuai"*, atas pesan yang berdiri di kartu hasil Daftarkan Rombongan.

Yang terkirim sebelumnya, apa adanya:

```
Halo Kak joko, pendaftaran rombongan untuk Open Trip Dieng Sunrise (UJI COBA)
sudah kami catat.

Kode pemesanan: OT-2412-8KDTBM

Tiap peserta mohon mengisi riwayat kesehatan lewat tautan ini:
https://…

Datanya kami butuhkan sebelum berangkat — golongan darah, alergi, dan kontak
darurat. Kalau ada yang kesulitan, kabari kami.
```

### Lima hal yang salah, semuanya dibaca PELANGGAN

| Cacat | Rugi |
|---|---|
| nama apa adanya dari isian admin — "Kak **joko**" | terbaca seperti tempelan basis data, bukan pesan dari orang |
| tidak ada satu pun sebutan **Orcha Journey**, tidak ada tanda tangan | pesan dari nomor tak dikenal yang membawa tautan untuk dibuka = spam |
| **isi pendaftarannya tidak disebut** sama sekali | pelanggan tidak bisa memeriksa apa yang tercatat atas namanya; jumlah peserta menentukan tagihan DAN kursi bus, dan ini satu-satunya kesempatan salah ketiknya tertangkap sebelum uang berpindah |
| kode tidak ditebalkan | satu-satunya hal yang akan dikutip ulang pelanggan harus dicari dengan dibaca |
| tidak memakai penanda emoji `[[E:…]]` yang sudah dipakai empat layar Orcha | bentuknya menyimpang dari pesan yang diterima pelanggan yang sama dari layar rincian |

Kelimanya lahir dari sebab yang satu: **pesannya diketik di dalam blok PHP
kartu hasilnya.** Pesan yang diketik di Blade tidak pernah ikut diuji, tidak
pernah ikut dibaca ulang, dan menyimpang dari pesan layar lain tanpa ada yang
memutuskannya. Sebab yang sama persis dengan `PesanTautanBayar`, satu putaran
sebelumnya, di berkas yang sama.

### Bentuk sekarang

`App\Support\PesanPendaftaranRombongan::susun($hasil, $tanggalBerangkat)`,
dengan salam dan tanda tangan di `App\Support\KabarWa` — dipakai bersama
pesan transfer di layar yang sama, karena dua pesan dari nomor yang sama ke
orang yang sama dalam menit yang sama, yang satu menyebut Orcha Journey dan
yang lain tidak, membuat salah satunya terbaca seperti bukan dari travel yang
sama.

Tanggal berangkatnya **tidak ada** di jawaban `POST /pendaftaran`; ia diambil
dari keberangkatan yang barusan dipilih dan masih utuh di komponen. Satu
panggilan jaringan untuk satu tanggal yang sudah ada di tangan adalah
panggilan yang bisa gagal.

`KabarWa::panggilan()` menaikkan huruf awal **hanya bila kata itu seluruhnya
huruf kecil**. `Str::title()` salah ke arah lain dan itu sudah diuji: pemesan
rombongan sering lembaga, dan "SMA" akan jadi "Sma".

**Yang SENGAJA tidak dibawa:** nominal dan cara membayar. Keduanya sudah punya
pesannya sendiri di layar yang sama. Ditulis sebagai uji, bukan komentar —
"sekalian sebut DP-nya" adalah penambahan yang kelihatan membantu, dan yang
hilang saat pesan panjang dibaca sepintas justru angka yang harus dibayar
persis.

### Pelajaran alat yang mahal: direktif di dalam komentar Blade TETAP DIKOMPILASI

Komentar yang saya tulis untuk menjelaskan kenapa pesannya tidak lagi diketik
di sana menuliskan nama direktif `@`+`php` sebagai bagian kalimat. Blade
menjalankan `compileStatements` **sebelum** `compileComments`, jadi kata itu
membuka blok PHP sungguhan dan memutus blok di bawahnya.

```
[BERAT] daftarkan.blade.php:1401 — nama direktif di dalam {{-- --}} dikompilasi
  Munculkan: php artisan test --filter="Orcha|Pratinjau"
  Terjadi:   "Undefined variable $kode" di baris 1577, 160 baris SESUDAH
             komentarnya; delapan berkas uji merah sekaligus
  Seharusnya: komentar tidak memengaruhi apa pun
  Rugi:      alur macet — layarnya tidak terender sama sekali
```

Yang membuatnya mahal bukan perbaikannya (satu kata), melainkan **galatnya
tidak menyebut komentar sama sekali** — ia menunjuk variabel yang didefinisikan
dengan benar, di blok yang terlihat utuh. **Aturan: komentar Blade tidak
menuliskan nama direktif apa pun.** Sejajar dengan aturan yang sudah ada di
berkas ini: komentar di CSS inline tidak mengutip teks UI.

### Mutasi

| Mutasi | Hasil |
|---|---|
| nama tidak dinaikkan huruf awalnya | merah |
| `Str::title()` dipakai (singkatan dirusak) | merah |
| sebutan Orcha Journey dicabut | merah |
| tanda tangan dicabut | merah |
| `locale('id')` dicabut | merah (3 uji) |
| jumlah peserta tidak disebut | merah |
| tautan tidak di barisnya sendiri | merah |
| blok langkah terbit tanpa tautan | merah |
| tidak diminta diperiksa | merah |
| penanda emoji tidak dibuang dari versi polos | merah |
| perakit emoji dilepas dari Blade | merah |
| Blade mengetik pesannya lagi | merah |

**Tiga mutasi selamat lebih dulu**, dan ketiganya salah sasaran, bukan penjaga
yang lemah: mengganti cabang `return $kata` yang memang tidak menyentuh kasus
ujinya, dan mengganti kalimat pembuka tanpa mencabut frasa yang sebenarnya
dijaga. Pelajaran yang sama dengan putaran sebelumnya, sekarang dua kali:
**mutasi harus mencabut hal yang DIUJI, bukan hal yang kebetulan ada di
dekatnya.**

### Cacat yang DITEMUKAN tapi tidak dikerjakan sekarang

```
[RINGAN] KabarWa::panggilan() — pemesan lembaga disapa "Halo Kak Panitia"
  Munculkan: KabarWa::panggilan('Panitia SMA 3 Yogyakarta')
  Terjadi:   "Panitia" — kata pertama diambil apa adanya
  Seharusnya: lembaga tidak disapa "Kak", atau disebut nama penuhnya
  Rugi:      tampilan — janggal, tapi tidak salah informasi
```

Tidak dikerjakan karena membedakan nama orang dari nama lembaga butuh penanda
dari Orcha, bukan tebakan dari teksnya. Daftar kata ("Panitia", "PT", "CV",
"SMA") akan salah pada nama orang yang kebetulan memuatnya, dan salah yang
ditimbulkan tebakan lebih sulit dilacak daripada janggal yang konsisten.

Layar rincian memakai nama PENUH di salamnya ("Halo Kak Panitia SMA 3
Yogyakarta") — juga janggal, dan arahnya berbeda dari layar ini. Keduanya
pantas diseragamkan saat penandanya ada.

### Yang diukur

- `vendor/bin/pint` — bersih.
- Tujuh angka × 12 pratinjau × 390/768/1280 — **36 BERSIH, 0 baris TIDAK SAH.**
- Keluaran pesannya **dicetak dan dibaca** untuk tiga bentuk: perorangan
  lengkap, versi polos (href cadangan), dan lembaga tanpa tanggal tanpa tautan.
  Satu cacat ketemu di situ dan hanya di situ: "Yang perlu dilengkapi golongan
  darah" tanpa titik dua.

### Satu cacat lagi, ketemu HANYA karena uji rantainya ditulis

Sepuluh uji pertama memanggil penyusunnya langsung, dan tidak satu pun
membuktikan bahwa tanggal berangkatnya benar-benar sampai ke sana — tanggalnya
TIDAK ada di jawaban `POST /pendaftaran`, ia diambil dari keberangkatan yang
dipilih. Kalau rantai itu putus, baris "Keberangkatan" menghilang tanpa satu
pun uji berubah warna. Jadi uji kedua belas membangun komponennya, memilih
tanggal, menyimpan, lalu membaca pesannya.

Uji itu merah di percobaan pertama, dan bukan karena pesannya:

```
[SEDANG] daftarkan.blade.php:2872 — kunci keberangkatan dibaca tanpa ??
  Munculkan: tiruan Orcha tanpa 'rentang_tanggal' pada satu keberangkatan
  Terjadi:   "Undefined array key" — SELURUH layar melempar, bukan cuma
             kehilangan satu keterangan
  Seharusnya: keterangan yang tidak dikirim Orcha hilang; layarnya tetap jalan
  Rugi:      alur macet — layar daftarkan tidak bisa dibuka sama sekali
```

Keempat kuncinya (`rentang_tanggal`, `aktif`, `penuh`, `sisa_kursi`) sekarang
dibaca dengan `??`, dan rentangnya punya jalan mundur dari `tanggal_berangkat`.
Sebab yang sama sudah tertulis di berkas ini untuk `belumBerangkat()`: jawaban
Orcha versi lama yang belum mengirim sebuah kunci tidak boleh menjatuhkan
layarnya.

**Yang perlu dicatat tentang caranya ditemukan:** bukan oleh mata, bukan oleh
tujuh angka, dan bukan oleh sepuluh uji unit yang semuanya hijau. Hanya oleh
satu uji yang menjalankan rantainya dari ujung ke ujung dengan tiruan yang
sengaja TIDAK lengkap.

---

## Kotak kembaran, tombol tambah baris, dan pintu satu arah — 24 Des 2026

Tiga putaran berturut-turut di layar Daftarkan Rombongan, dan ketiganya lahir
dari keluhan yang bunyinya hampir sama.

### 1. Kotak kembaran: tiga cacat, satu di antaranya yang dikeluhkan

> "tampilan nya masih kurang rapi, menarik dan clean. pastikan clean dan tidak
> ada space kosong"

| Cacat | Rugi |
|---|---|
| tiga tombol di dalam `d-flex flex-wrap` | dua di baris satu, satu di baris dua dengan lubang **selebar separuh kotak** di kanannya |
| kuningnya milik sendiri (`#f59e0b` / `#78350f`) | enam pita peringatan di layar yang SAMA memakai `#fde68a` / `#92400e` — dua kuning untuk satu peran membuat "kuning = perlu keputusan" berhenti terbaca sebagai aturan |
| ikon telanjang di tepi judul | pita lain memakai ikon berpetak; sebabnya sudah tertulis di `.dk-kotak > i.bi` |

Lubangnya **bukan kebetulan** — ia persis yang diminta `flex-wrap`: tiap tombol
selebar isinya, dan baris terakhir berhenti di mana pun isinya habis. Pelajaran
"KISI, bukan flex-wrap" sudah tertulis DUA KALI di layar ini sebelum hari itu
(`.dk-kotak.is-beraksi`, lalu `.dk-seksi-kepala`); ini yang ketiga.

Terukur sesudah diperbaiki: lubang **0px di tiap baris** pada 1280/768/390,
tombol tidak meluber keluar kotak, dan `getComputedStyle` menjawab **`sama=true`**
untuk ketiga warnanya dibandingkan `.dk-kotak.is-awas`.

**`border: 1px solid` mereset `border-color` ke `currentColor`.** Blok
`.dk-kembar` ditulis sesudah deklarasi warna bersama, jadi shorthand-nya menang
dan garisnya kembali cokelat pekat — pada putaran yang justru menyatukan
warnanya. Mata membaca garis cokelat tipis sebagai "memang begitu"; yang
membuktikannya hanya `getComputedStyle`. Kini `border-width` + `border-style`.

**Kotak ini tidak pernah punya tangkapan.** Ia hanya terbit sesudah Orcha
menolak dengan 422 berkunci `kembaran`, dan tidak ada keadaan layar yang bisa
menumbuhkannya dari isian saja — jadi tujuh angka tidak pernah menyentuhnya.
Pratinjau `daftarkan-kembaran` ditambahkan; tangkapannya kini 13, pengukurannya
39 baris.

### 2. Tombol "Tambah baris": lubang yang diketahui lalu dibiarkan

> "samping button nya masih ada space kosong" → "di buat panjang saja button nya"

Putaran sebelumnya mengecilkannya dari selebar lajur (673px) jadi seukuran
isinya (131px). Alasannya masih benar sejauh soal bobot. Yang salah akibatnya:
**542px kosong di kanannya**, tepat di bawah baris tabel yang mengisi lajur
penuh.

Dan komentar yang berdiri di situ **sudah menyebut sebabnya** — "sisi kanannya
tidak jadi kosong" — lalu menyelesaikannya hanya untuk ponsel. Lubang yang
diketahui dan dibiarkan di satu breakpoint tetap lubang.

Terukur sesudah: tombol **830px** di 1280 (`sisaKanan=0`, tepi kanannya bertemu
tepi baris tabel: `tepiSama=true`) dan 277px di 390. Yang menahannya tetap bukan
tindakan utama bukan lebarnya melainkan ragamnya — `is-lembut` berlatar putih.

Penjaganya **DIBALIK**: ia dulu menuntut "tombol tambah seukuran isinya".
Satu asersi tambahan menolak aturan melebar dikurung kueri media lagi — justru
begitulah lubangnya kembali di lebar meja.

### 3. Peserta gratis: pintu satu arah

> "cara menyembunyikan peserta gratis nya lagi gimana ?"

Jawabannya waktu itu: **tidak ada.** `bukaPendamping()` hanya bisa menyetel
penandanya jadi `true`, dan satu-satunya yang mengembalikannya adalah
"Daftarkan rombongan lain" — yang membuang seluruh isian lain juga.

`tutupPendamping()` + tautan "Sembunyikan lagi", dengan dua pagar yang bukan
selera:

- **angkanya harus nol.** Medan tersembunyi yang berisi TETAP ikut terkirim,
  dan "2 orang tidak ditagih" yang tak pernah terlihat adalah tagihan salah
  tanpa sebab yang bisa ditunjuk — alasan yang sama persis dengan yang membuat
  `pendampingDitanya()` menggelarnya saat terisi. Tombol tutup yang
  mengabaikannya menciptakan cacat yang justru dicegah aturan itu.
- **study tour tidak pernah**, karena di sana kotaknya memang selalu ditanyakan.

Keduanya diperiksa **di server**, bukan hanya di Blade: muatan Livewire bisa
dikirim tanpa pernah melewati tombol yang tergelar.

### Dua pelajaran alat, dan keduanya pengulangan

**Komentar di CSS inline tidak mengutip teks UI — KEEMPAT kalinya.** Komentar
baru untuk tombol tambah baris mengutip labelnya, dan CSS inline ikut terkirim
ke HTML terender: `OrchaRombonganLengkapTest > hanya satu cara mengisi peserta
yang tergelar` merah. Yang diperbaiki dua-duanya, dan yang kedua lebih penting:
**ujinya kini mencari `wire:click="tambahBaris"`, bukan kalimatnya.** Penjaga
yang bisa dimerahkan oleh sebuah komentar akan dimatikan orang, dan bersamanya
hilang penjagaan atas hal yang sebenarnya dijaga. Hal yang sama dilakukan pada
penjaga warna kotak kembaran: komentar dibuang lebih dulu sebelum `#f59e0b`
dicari, karena komentar yang MENYEBUT warna itu justru menjelaskan kenapa ia
dibuang.

**Penjaga yang lolos hampa, ketahuan hanya lewat mutasi.** Mutasi "study tour
boleh disembunyikan" SELAMAT: untuk study tour `pendampingTampil` memang masih
`false`, jadi syarat PERTAMA sudah menutupnya dan pagar study tour tidak pernah
diuji. Ujinya kini memanggil `bukaPendamping()` lebih dulu; mutasi yang sama
merah. Ini kejadian kesekian bahwa **mutasi yang selamat lebih sering berarti
penjaganya menguji syarat yang salah daripada mutasinya salah sasaran** —
keduanya terjadi di sesi ini, dan membedakannya butuh membaca kenapa mutasinya
selamat, bukan sekadar mengulanginya.

### Mutasi

| Mutasi | Hasil |
|---|---|
| flex-wrap dibangun lagi di kotak kembaran | merah |
| deret tombol kembaran kembali flex | merah |
| tombol panjang tidak membentang dua kolom | merah |
| `white-space: nowrap` dibiarkan | merah |
| shorthand `border` kembali | merah |
| kuning kedua hidup lagi | merah |
| tombol tambah kembali seukuran isinya | merah |
| aturan melebar dikurung kueri media lagi | merah |
| isi tombol tambah tidak di tengah | merah |
| angka terisi boleh disembunyikan | merah |
| study tour boleh disembunyikan | merah (sesudah penjaganya dibetulkan) |
| pemeriksaan server pada tutupPendamping dicabut | merah |
| penandanya tidak dikembalikan ke false | merah |

### Yang diukur

- `vendor/bin/pint` — bersih.
- Tujuh angka × **13 pratinjau** × 390/768/1280 — **39 BERSIH, 0 baris TIDAK SAH.**
- Probe geometri untuk kotak kembaran (lubang per baris, luberan) dan tombol
  tambah (sisa kanan, tepi sama dengan baris tabel), bukan penilaian mata.

## Keterangan di bawah isian: ikonnya mengalir jadi kata pertama

Pemilik proyek 24 Des 2026, memotret kartu harga Daftarkan Rombongan: *"berikan
span pada teks di bawah inputan atau teks pita nya yang rapi, menarik dan
pastikan clean"*.

Yang dipotretnya nyata, dan bukan satu cacat melainkan tiga yang menumpuk pada
dua puluh satu tempat di satu layar:

1. **Teksnya text node telanjang.** Lima keterangan punya ikon di depannya, dan
   karena kalimatnya tidak dibungkus apa pun, ikon itu mengalir sebagai *kata
   pertama*: baris KEDUA kalimat menyelinap ke bawah ikon, dan kalimatnya
   terbaca sebagai dua potongan yang tidak berhubungan. Yang memperbaikinya
   pembungkus teksnya, bukan jaraknya — tanpa span, lajur ikon dan lajur
   kalimat tidak pernah jadi dua hal yang terpisah.
2. **Jaraknya bercabang.** Empat tempat memakai kelas jarak kerangka (`mt-1`),
   tujuh belas tempat tidak punya jarak sama sekali — jadi keterangannya
   menempel pada kotaknya di sebagian besar kartu sementara di empat tempat
   tidak. Ketidakseragaman itu yang terbaca "kurang rapi", bukan kalimatnya.
   `.dsb-label-ket` bersama hanya menyetel warna, ukuran huruf, dan bobot; ia
   tidak pernah menyetel jarak, jadi setiap layar mengarangnya sendiri.
3. **Hijau "sudah benar" diketik dua kali dengan dua cara.** Satu tempat lewat
   gaya baris (`style="color:#065f46"`), satu lewat kelas kerangka
   (`text-success-emphasis fw-semibold`) — maksud yang sama, dua hijau berbeda,
   dan tidak ada yang mengingatkan saat tempat ketiga memilih hijau ketiga.

Yang dikerjakan: satu kelas penanda `dk-ket` pada kedua puluh satu keterangan,
teksnya dibungkus `<span>`, dan bentuknya ditetapkan sekali — dua lajur
(`display: flex` + `align-items: flex-start`), ikon tidak ikut menyusut
(`flex: 0 0 auto`), kalimatnya boleh menyusut tapi tidak melebar tanpa batas
(`min-width: 0` + langit-langit baca `78ch`, angka yang sudah dipakai `.dk-kotak`
di layar yang sama), jarak atas 6px dari satu sumber, dan varian `is-bagus`
untuk hijaunya.

### Penjaga yang lolos hampa, dan hanya mutasi yang menemukannya

Bentuk pertama penjaga span memakai `strpos($markah, $tag)` — dicari **dari awal
berkas setiap kali**. Karena lima belas keterangan memakai tag yang sama persis,
kelima belasnya memeriksa blok yang PERTAMA. Mutasi yang mencabut `<span>` dari
kartu harga lolos **hijau**: penjaganya menghitung lima belas kali atas satu
blok yang memang masih punya span.

Itu ketahuan hanya karena mutasinya dijalankan, dan bentuk cacatnya sama dengan
yang sudah tercatat di CLAUDE.md: *penjaga yang lolos hampa*. Perbaikannya
offset berjalan (`strpos($markah, $tag, $berjalan)`), dan sebagai pembuktiannya
mutasi dijalankan pada keterangan PERTAMA dan TERAKHIR — keduanya merah
sekarang.

Dua pelajaran alat yang lain, keduanya dari putaran ini:

- **Skrip mutasi wajib memulihkan berkasnya di `finally`.** Putaran pertama
  gagal pada `assert count == 1` (jarum `max-width: 78ch` ada empat di layar
  ini) dan keluar **sambil meninggalkan mutasi M4 terpasang**. Uji berikutnya
  merah atas mutasi, bukan atas kode. Pemulihan di jalur sukses saja tidak
  cukup.
- **Mutasi lewat indeks baris, bukan jarum teks, untuk markah yang berulang.**
  Lima belas tag identik berarti tidak ada jarum unik; `assert` isi barisnya
  persis sebelum mengubahnya adalah yang membuat sasarannya pasti.

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| kelas bentuk bersama dicabut dari satu keterangan | merah |
| pembungkus teks dicabut dari keterangan kartu harga | merah (sesudah penjaganya dibetulkan) |
| pembungkus teks dicabut dari keterangan TERAKHIR | merah |
| jarak atas dinolkan | merah |
| hijau diketik lagi lewat gaya baris | merah |
| langit-langit lebar baca dicabut | merah |
| lajur dua dibatalkan (`display: block`) | merah |
| ikon boleh menyusut (`flex: 1 1 auto`) | merah |
| ikon ditengahkan ke kalimat berbaris banyak | merah |
| varian hijau bersama dihapus | merah |

## Tautan di dalam keterangan, dan tanggal yang patah di tengah

Putaran kedua atas kalimat yang sama (*"berikan span pada teks di bawah inputan
atau teks pita nya yang rapi, menarik dan pastikan clean"*), kali ini dengan
tangkapan kartu **Peserta** — bagian layar yang berbeda dari tangkapan
sebelumnya. Dua cacat yang tersisa sesudah bentuk bersama `.dk-ket` dipasang:

1. **Tautan paling mencolok di kartu.** "Ada peserta yang tidak ditagih?"
   terbaca lebih kuat daripada angka sisa kursi yang justru isi kartunya.
   Sebabnya garis bawah bawaan peramban: setebal hurufnya dan menempel di
   dasarnya, jadi pada teks keterangan 0,76rem ia membaca sebagai blok pekat,
   bukan sebagai garis. Ditipiskan ke 1px, diturunkan `.22em`, warna garisnya
   45% dari warna tautannya, dan tautannya dapat ikon yang berdiri sebagai
   saudara span — bukan di dalamnya, karena ikon di dalam span mengalir jadi
   kata pertama kalimat.

   **Menghapus garisnya dan memunculkannya saat hover TIDAK dipilih**, dan itu
   bukan selera: layar ini dipakai di tablet, dan di sana hover tidak ada —
   satu-satunya tanda bahwa kalimat itu bisa ditekan tidak akan pernah muncul.
   Aturan yang sama sudah ditulis untuk tombol merusak. Ditambah cincin
   `:focus-visible`, yang sebelumnya tidak ada sama sekali.

2. **Rentang tanggal patah antara hari dan bulannya.** Keterangan di bawah
   total tagihan membungkus jadi "… dari harga paket tanggal 11 – 12" lalu
   "Januari 2027" sendirian di baris berikutnya. Hari yang terpisah dari
   bulannya berhenti terbaca sebagai satu tanggal, dan yang membacanya mengira
   ada dua keterangan — salah satunya tanpa angka.

   Spasi tak-putusnya ditaruh di `sumberAngkaLabel()`, **bukan** di Blade.
   Membungkus labelnya `white-space: nowrap` di layar membuat seluruh
   kalimatnya ikut nowrap, dan lajur 277px di 390 akan melebarkan halaman —
   gulir mendatar, angka pertama dari tujuh. Label itu juga dipakai di tiga
   tempat, jadi memperbaikinya di sumbernya memperbaiki ketiganya.

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| garis bawah tautan pindah ke `:hover` | merah |
| ketebalan garis dikembalikan ke bawaan | merah |
| offset garis dicabut | merah |
| cincin `:focus-visible` dicabut | merah |
| penanda aksi dicabut dari satu tautan | merah |
| ikon keterangan beraksi kembali abu-abu | merah |
| spasi tak-putus rentang tanggal dicabut | merah |

## "kenapa belum ada warna nya span nya" — tafsiran yang meleset dua putaran

Pemilik proyek 24 Des 2026, sesudah bentuk dua lajurnya terpasang. Kalimatnya
menyelesaikan apa yang dua putaran sebelumnya saya baca keliru: **"span" yang
dimintanya bukan elemen pembungkus, melainkan bentuk berwarna** — pil, seperti
lencana. Permintaan yang sama ("berikan span pada teks di bawah inputan")
diulang dua kali dengan tangkapan yang berbeda, dan pengulangan itu sendiri
sudah sinyal bahwa tafsirannya meleset; saya baru membacanya pada kalimat
ketiga.

Dan permintaannya menyelesaikan cacat yang nyata. Teks abu-abu yang
menggantung tepat di bawah kotak isian tidak punya batas: di kartu harga,
keterangan "Dari harga paket tanggal 11 – 12 Januari 2027" berdiri sejajar
dengan label "Biaya tetap rombongan" di bawahnya, dengan ukuran huruf yang
hampir sama — jadi mata tidak punya tanda mana keterangan kotak di atasnya dan
mana label kotak berikutnya. Pil memberi tanda itu tanpa satu kata pun
tambahan.

Tiga varian, satu bentuk: netral (`#f1f5f9` / `#475569`), bagus
(`#ecfdf5` / `#065f46`), aksi (tint `--dsb-utama` 9%).

Dua keputusan yang masing-masing lahir dari percobaan yang gagal:

- **`width: fit-content`, bukan `display: inline-flex`.** Keduanya membuat pil
  mengecil mengikuti isinya, tetapi inline-flex menjadikannya elemen sebaris —
  dan dua keterangan berturut-turut (sisa kursi, lalu tautan "Ada peserta yang
  tidak ditagih?" di bawahnya) berjajar di SATU baris, membaca sebagai satu
  kalimat panjang.
- **Tintanya `#475569`, bukan `--dsb-redup`.** Terukur: `#6b7280` di atas
  `#f1f5f9` hanya 4,05:1 — di bawah ambang, dan ini teks TERKECIL di layar.
  Tint membuat latarnya lebih gelap daripada putih, jadi warna tinta yang
  cukup di atas kartu putih belum tentu cukup di atas pilnya. Penjaganya
  MENGHITUNG rasionya, dan lebih dulu menegaskan rumusnya benar dengan
  memeriksa bahwa pasangan yang sudah diketahui gagal memang gagal.

### Penjaga yang menguji syarat yang salah — lagi

Mutasi "tint aksi dicabut" LOLOS HIJAU. Asersinya mencari `var(--dsb-utama)`
di mana pun di dalam blok, dan `color: var(--dsb-utama)` masih ada di baris
berikutnya. Bukan mutasi yang salah sasaran — penjaganya yang menuntut hal
yang salah. Diperbaiki jadi menuntut `background: color-mix(…)` secara
eksplisit.

Ini kejadian kedua dalam satu sesi (yang pertama: penjaga span yang memeriksa
blok pertama lima belas kali). Keduanya hanya ketahuan karena mutasinya
dijalankan.

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| tint pil dicabut | merah |
| lengkung pil dicabut | merah |
| padding pil dicabut | merah |
| pil melebar sepenuh lajur | merah |
| pil dijadikan `inline-flex` | merah |
| tinta pil kembali redup | merah |
| tint hijau pil dicabut | merah |
| tint aksi dicabut | merah (sesudah penjaganya dibetulkan) |

## Bantu Bayar pendaftaran jadi halaman sendiri, dengan DUA jalur

Diminta pemilik proyek 24 Des 2026, dua kalimat berturut-turut: "untuk bantu
bayar buatkan halaman sendiri", lalu "buatkan ada transfer dan doku juga sama
seperti halaman bantu bayar pada daftar rombongan".

Yang berubah: panel 341 baris di tab Uang rincian pendaftaran DICABUT, diganti
kartu ajakan satu baris; isinya pindah ke `OrchaPendaftaranBantuBayar` +
`pendaftaran/bantu-bayar.blade.php`, rute `admin.orcha.pendaftaran.bantu-bayar`.
Bentuknya sengaja sama persis dengan halaman Bantu Bayar sewa — sampai ke
berkas gayanya (`penyewaan/partials/bayar-gaya`) dan panel hasilnya
(`penyewaan/partials/hasil-tautan`). Pertanyaan pelanggan tidak berubah hanya
karena ia memesan trip alih-alih menyewa kendaraan.

Sampai halaman ini ada, satu-satunya jawaban yang bisa diberikan layar
pendaftaran adalah DOKU; nomor rekening harus diketik dari ingatan.

### Syarat tampilnya BERUBAH, dan itu disengaja

Kartu ajakan di rincian tidak lagi menunggu `$dokuHidup`. Sejak ada jalur
transfer, DOKU yang mati bukan lagi berarti tidak ada yang bisa dijawab.
Ujinya DIBALIK, dengan komentar yang menyebutkan pembalikannya.

### Penjaga yang bentuk dijaganya sudah tidak ada

Sembilan uji `OrchaBantuBayarTest` menjaga kelas panel lama (`.pd-bantu-medan`,
`.pd-bantu-kaki`, `.pd-bantu-tombol`, `.pd-tagihan-rak`, `.pd-bantu-bayar`) dan
properti `bukaBantu`/`tutupBantuBayar`. Yang dilakukan BUKAN membuangnya:
tiap penjaga lahir dari cacat nyata, dan cacatnya masih bisa terulang lewat
pintu yang berbeda. Masing-masing diterjemahkan ke bentuk sekarang, dan yang
memang hilang disebutkan di komentarnya beserta alasannya:

| Dijaga dulu | Dijaga sekarang |
|---|---|
| kisi 3 kolom menggencet `<select>` sampai angkanya terpotong | `.sw-bantu-panel` bertumpuk sebagai bawaan; dua kolom hanya ≥992px |
| hasil tagihan jadi petak berlabel, bukan tumpukan baris | `.sw-hasil-rak` auto-fit + label `Yang dibayar / Asalnya / Lewat` |
| "Lihat Halamannya" di dalam kotak tautan | `<code>` dan perbuatannya dalam satu `.sw-hasil-bilah` (tombolnya memang sudah dihapus di bentuk bersama) |
| tiga tombol berdesakan di 390px | kakinya SATU tombol — sebabnya dicabut, bukan ditambal |
| tabrakan nama kelas `.pd-bantu` | setiap aturan `.pb-*` wajib dilingkupi `.pb-bantu-halaman` |
| "Tutup" tidak membuka sendiri lagi | pemulihan SEKALI per daur hidup: pilihan admin tidak ditimpa render berikutnya |

### Yang hampir hilang diam-diam saat pindah

`OrchaSuratTagihanTest` menangkapnya: tautan **Surat tagihan (PDF)** di halaman
baru sempat ditulis tanpa `jenis` dan `nominal`. Akibatnya admin yang baru
memilih "sebagian Rp 2.000.000" tetap mengunduh surat bernominal uang muka —
dua berkas menagih dua angka untuk satu kesepakatan. Ini contoh terbaik sesi
ini bahwa penjaga yang terlihat seperti formalitas memang bukan: tidak ada
satu pun dari tujuh angka kerapian yang bisa melihatnya.

Tiga kalimat yang juga ikut dibawa dan tidak ada di halaman sewa, karena
keduanya khas Orcha pendaftaran: batas atas nominal disebut SEBELUM diketik,
kode unik disebut di sebelah angkanya, dan "Isi dulu berapa yang ditagih"
menggantikan "Rp 0".

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| kalimat "Yang akan ditagihkan …" dicabut | merah (2 uji) |
| kode unik tidak disebut | merah |
| "Isi dulu …" diganti "Rp 0" | merah |
| batas atas tidak disebut sebelum diketik | merah |
| surat tagihan kehilangan jenis & nominal | merah (2 uji) |

### Terukur

`OrchaBantuBayarTest` 37/37, `OrchaSuratTagihanTest` 9/9. Tujuh angka
kerapian untuk empat pratinjau baru (`pendaftaran-bb-transfer`,
`-doku`, `-jadi`, `-sebagian`) di 390/768/1280: **12 BERSIH, 0 TIDAK SAH**.

## Cicilan di halaman Bantu Bayar pendaftaran

"untuk cicilan nya kenapa tidak ada ?" (pemilik proyek, 24 Des 2026), atas
tangkapan halaman Bantu Bayar pendaftaran OT-2412-UY334V.

**Dibuktikan, bukan diduga.** Pendaftaran itu diperiksa langsung di Orcha:
`RencanaAngsuran::maksTermin()` = 6, `minTermin()` = 3 → `boleh_diangsur`
benar. Ia MEMANG boleh dicicil sampai 5×, dan pilnya tetap tidak ada.

Sebabnya `pilihanJenis()` hanya menawarkan jenis itu kalau rencananya SUDAH
terbit (`terminBerikutnya()` tidak null) — sementara rencananya cuma bisa
dibuat dari layar lain. Praktis pil "Cicilan" tidak pernah terlihat di sini.
Server tidak kurang apa pun: `AngsuranController` memakai badan yang sama
untuk trip dan sewa, jadi `GET /pendaftaran/{id}/angsuran` sudah mengirim
izin, alasan penolakan, pilihan termin, dan rencana yang berlaku.

Yang dikerjakan: seluruh alur cicilan halaman Bantu Bayar sewa diturunkan ke
halaman pendaftaran — pil terbit dari IZIN Orcha, panel rencana menawarkan
jumlah terminnya berikut jadwalnya, `buatRencanaCicilan()` dan
`batalkanRencanaCicilan()` memakai endpoint pendaftaran. Tiga keadaan yang
sebelumnya terlihat sama persis sekarang dibedakan:

| Keadaan | Yang terbaca admin |
|---|---|
| Orcha mengizinkan | pil "Cicilan" + panel rencana |
| Orcha menolak | "Belum bisa dicicil — ⟨alasan dari Orcha⟩" |
| Orcha tidak menjawab | "Pilihan cicilan belum bisa ditampilkan — … muat ulang" |

Keadaan ketiga itu persis cacat yang sudah dilaporkan di layar sewa 22 Des:
gagal bertanya memulangkan larik kosong, sama dengan "tidak boleh", jadi
pilihannya lenyap tanpa sebab dan admin menyimpulkan pesanannya memang tidak
bisa dicicil.

Katanya **"Cicilan"**, bukan "Angsuran" — nilai propertinya tetap `angsuran`
karena itu yang diterima Orcha. Yang diganti kata di layar, bukan kontraknya.

### Komentar Blade yang menyebut nama direktif — lagi, dan kali ini tertangkap

`PenandaMorphAdminTest` merah sesudah bloknya disalin. Sebabnya satu komentar
yang menjelaskan jebakan `@`-di-tengah-kata dengan cara MENULIS nama
direktifnya: komentar Blade dibuang SESUDAH direktif di dalamnya ikut terbaca,
jadi penutup di dalam komentar itu nyata bagi penghitung penanda morph.

Komentar aslinya hidup di `penyewaan/bantu-bayar.blade.php` dan tidak pernah
merah di sana — berkas itu tidak terpindai. Jadi yang diperbaiki dua-duanya,
dan berkas CETAK BIRU-nya (plus seluruh `penyewaan/partials/`) dimasukkan ke
daftar pindai: cacat di berkas yang disalin akan terus lahir kembali di tiap
salinannya selama sumbernya tidak dijaga.

### Dicatat, BELUM dikerjakan

```
[RINGAN] resources/views/livewire/pages/admin/orcha/penyewaan/{detail,index,serah-terima}.blade.php
         — sembilan penanda morph timpang, sudah ada sejak sebelum pekerjaan ini
  Munculkan: tambahkan 'orcha/penyewaan/*.blade.php' ke berkasPenandaAdmin(),
             lalu jalankan PenandaMorphAdminTest
  Terjadi:   @if/@foreach dan penutupnya tidak sama-sama bertanda morph
  Seharusnya: berpasangan, supaya Livewire tidak salah menambal DOM
  Rugi:      tampilan — baris yang tidak ikut diperbarui sesudah satu aksi
```

### Terukur

`OrchaBantuBayarTest` 45/45 (delapan uji cicilan baru), seluruh berkas uji
Orcha 2443 passed. Tujuh angka kerapian untuk lima pratinjau di 390/768/1280:
**15 BERSIH, 0 TIDAK SAH**, termasuk `pendaftaran-bb-cicilan` yang memuat
panel rencana berikut jadwal empat terminnya.

## "tampilkan alert nya yang menarik" — kalimat jawabannya jadi pita

Pemilik proyek, 24 Des 2026, atas tangkapan baris "Yang akan ditagihkan
Rp 1.822.500, ditambah kode unik dari Orcha."

Yang dibaca di baris itu jawaban atas pertanyaan terpenting halaman ini.
Sebelum ini ia memakai gaya bersama `.sw-ditagih-ket`: abu-abu setipis
keterangan isian, sebaris penuh tanpa batas kiri — persis rupa catatan kaki
yang boleh dilewati. Admin yang membacakan angkanya lewat telepon tidak punya
satu pun tanda di mana angkanya berada.

Sekarang pita berikon, dan **tiga rupa untuk tiga keadaan** — menyamakannya
membuat "belum bisa dicicil" terbaca setenang angka yang sudah pasti:

| Keadaan | Rupa | Ikon |
|---|---|---|
| angkanya sudah pasti | biru `#f0f9ff` / `#075985` | `bi-cash-stack` |
| admin belum mengisi | netral `#f8fafc` / `#475569` | `bi-pencil-square` |
| Orcha menahan atau tidak menjawab | kuning `#fffbeb` / `#92400e` | `bi-info-circle`, `bi-wifi-off` |

Tiga hal yang menentukan, semuanya lahir dari cacat yang sudah tercatat di
berkas ini:

1. **Disaring `.sw-ditagih-ket.pb-pita` (0,3,0), bukan `.pb-pita` saja.**
   Aturan bersamanya di `partials/bayar-gaya` berspesifisitas 0,2,0 DAN
   ditulis SESUDAH blok gaya halaman di markah — yang sederajat kalah, jadi
   pitanya akan kembali abu-abu tanpa satu baris pun berubah di berkasnya.
2. **`white-space: nowrap` pada angkanya.** Angka uang yang patah dua baris
   dibaca sebagai dua angka oleh yang menyebutkannya lewat telepon.
3. **`width: fit-content`.** Pita selebar kartu untuk kalimat sependek ini
   menyisakan ratusan piksel tint kosong di kanannya, dan tint kosong terbaca
   sebagai lubang BERWARNA. Bentuknya sama dengan `.dk-ket` di layar
   Daftarkan Rombongan, yang sudah melewati koreksi.

Kontrasnya DIHITUNG, bukan dikira: 7,09 / 7,24 / 6,84 : 1. Penjaganya lebih
dulu menegaskan rumusnya benar dengan memeriksa pasangan yang sudah diketahui
gagal (`#6b7280` di atas `#f1f5f9` = 4,41:1). Percobaan pertama memakai
pasangan yang ternyata LOLOS (4,62:1) dan ujinya merah — rumusnya benar,
pasangan buktinya yang salah pilih.

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| pita kembali jadi teks telanjang | merah (2 uji) |
| pelingkupnya diturunkan, gaya bersamanya menang | merah |
| angka uang boleh patah dua baris | merah |
| keadaan "belum diisi" disamakan dengan yang sudah pasti | merah |
| ikonnya dicabut | merah |

### Terukur

`OrchaBantuBayarTest` 48/48 (tiga uji pita baru). Tujuh angka kerapian untuk
lima pratinjau di 390/768/1280: **15 BERSIH, 0 TIDAK SAH**, diukur dua kali —
sebelum dan sesudah pitanya dibuat selebar isinya.

## "berikan jarak antara card dengan button nya"

Pemilik proyek, 24 Des 2026, atas deret kartu pilihan termin di panel rencana
cicilan. `.sw-cicilan-aksi` tidak punya satu pun aturan jarak, jadi tombol
"Buat rencananya" menempel pada kartu di atasnya — dan karena tombolnya
selebar panel sementara kartunya berderet, keduanya terbaca seperti SATU blok
bersambung: baris berikutnya dari deret kartu, bukan tindakan yang menutup
blok.

Ketujuh angka kerapian TIDAK menyentuhnya, sama seperti cacat lebar tombol
yang sama (23 Des): tidak ada yang menumpuk, tidak ada yang melebar, dan dua
kotak yang bersentuhan tepi bukan dua kotak yang bertindihan. Penjaganya
karena itu memeriksa SUMBER gayanya, bukan tangkapannya.

12px — angka yang sama dengan jarak `.sw-cicilan-pilih` dan
`.sw-cicilan-jadwal` dari apa pun di atasnya, dan penjaganya menuntut
ketiganya sekaligus. Irama satu blok tidak boleh ditentukan oleh anak mana
yang kebetulan sedang tergambar: tanpa jadwal yang terbuka tombolnya mengikuti
deret kartu, dengan jadwal ia mengikuti baris jadwal terakhir — jarak yang
berbeda di dua keadaan itu membuat bloknya seperti bergeser sendiri tiap kali
admin menekan pilihan termin.

Diperbaiki di `partials/bayar-gaya`, berkas bersama: lubang yang sama ada di
layar Catat Sewa dan Bantu Bayar sewa, dan menambalnya satu layar saja berarti
tiga layar berjarak berbeda untuk blok yang sama.

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| jarak baris aksi dicabut | merah |
| jaraknya dibuat beda dari tetangganya (4px) | merah |
| irama deret kartunya diubah (20px) | merah |

### Terukur

`OrchaSewaBaruTest` + `OrchaSewaTest` + `OrchaBantuBayarTest` 305 passed.
Tujuh angka untuk lima pratinjau di 390/768/1280: **15 BERSIH, 0 TIDAK SAH**.
Diperiksa mata pada dua keadaan — dengan jadwal terbuka dan tanpa — dan
jaraknya sama di keduanya.

## "masih ada space kosong" — pita yang memeluk kalimatnya dibalik

Pemilik proyek, 24 Des 2026, atas pita "Yang akan ditagihkan" yang baru saja
dibuat `width: fit-content`.

**Tafsiran pertama saya meleset.** Saya membaca "tint kosong di kanan pita"
sebagai lubang, lalu mengecilkan pitanya sampai memeluk kalimatnya — meniru
`.dk-ket` di layar Daftarkan Rombongan. Yang dibaca pemilik proyek sebagai
lubang justru yang tersisa sesudah itu: **putih** di kanan pitanya. Ini
pengulangan pola yang sudah tercatat di berkas ini — permintaan yang berulang
dengan kalimat mirip adalah sinyal bahwa tafsirannya, bukan eksekusinya, yang
salah.

Yang menutup ruang itu **bukan melebarkan kotaknya melainkan MEMBAGINYA**:
kalimatnya memang dua fakta — nominalnya, dan bahwa yang masuk rekening nanti
bukan angka itu persis — jadi yang kedua pindah ke ujung kanan baris. Pola
yang sama dengan `.sw-hasil-rak` di panel tautan, yang sudah melewati koreksi.
"Jangan dibulatkan" kata yang sama dengan petak "Asalnya" di sana: transfer
yang dibulatkan tidak dikenali gerbangnya, uangnya masuk, pembayarannya tidak
pernah tercatat.

Penjaganya menuntut **dua-duanya** — pitanya tidak lagi dipatok selebar isi,
DAN fakta keduanya benar-benar ada di ujung kanan. Tanpa tuntutan kedua,
melebarkan kotaknya saja juga lulus, dan yang lahir tint kosong: persis bentuk
yang ditolak satu putaran sebelumnya.

### Penjaga yang menguji aritmetikanya sendiri — kejadian KETIGA

Mutasi "tinta fakta kedua diturunkan ke #0284c7 (3,84:1)" **lolos hijau**.
Uji kontrasnya menuliskan keenam warnanya sebagai tetapan lalu menghitung
rasio tetapan itu: ia menguji rumusnya sendiri, bukan halamannya. Mengganti
warna di Blade tidak menyentuh satu pun angka di dalam ujinya.

Diperbaiki jadi MEMBACA pasangan warnanya dari gaya yang benar-benar
terender, dengan dua pengaman yang keduanya perlu:

- `(?<!-)color:` — tanpa itu `border-color: #bae6fd` ikut tercocok sebagai
  tinta, dan yang diperiksa jadi garis tepi, yang memang boleh muda.
- `count($pasangan) >= 5` — penjaga yang tidak menemukan apa pun lolos hampa.

Ini kejadian ketiga dalam satu sesi (sebelumnya: penjaga span yang memeriksa
blok pertama lima belas kali, dan asersi yang mencari token di mana pun dalam
blok). Ketiganya hanya ketahuan karena mutasinya dijalankan.

### Satu cacat kecil yang ketahuan dari PNG, bukan dari angka

Di 390px ikon pitanya berdiri sendirian di baris pertama, kalimatnya turun ke
bawahnya. Sebabnya `flex-basis: calc(100% - 24px)` pada bagian kirinya: 24px
tidak cukup untuk ikon 15px ditambah gap 14px, jadi ia tidak muat sebaris.
Diganti `flex: 1 1 0` — mengambil sisa baris pertama, tepat di sebelah
ikonnya. Ketujuh angka melaporkan BERSIH untuk kedua bentuk.

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| fakta kedua dikembalikan ke dalam satu kalimat | merah (2 uji) |
| fakta kedua tidak lagi menempel ujung kanan | merah |
| pitanya dipatok selebar isinya lagi | merah |
| tinta fakta kedua diturunkan ke warna ikonnya | merah (sesudah penjaganya dibetulkan) |

### Terukur

`OrchaBantuBayarTest` 48/48 (165 asersi). Tujuh angka untuk lima pratinjau di
390/768/1280: **15 BERSIH, 0 TIDAK SAH** — diukur dua kali, sebelum dan
sesudah ikonnya dikembalikan sebaris. Diperiksa mata di 1280 (satu baris,
fakta kedua rata kanan) dan di 390 (bertumpuk, ikon sebaris dengan kalimat).

## Uang yang sudah masuk dicatat di halaman Bantu Bayar juga

"sekarang untuk bantu bayar yang di bantu admin baik transfer maupun doku
masuk ke bukti pembayaran" (pemilik proyek, 24 Des 2026).

Yang diperiksa lebih dulu, bukan diduga: jalur **DOKU sudah tercatat sendiri**.
Orcha menuliskan pembayarannya begitu pemesan menyelesaikannya, dengan
`kanal = 'doku'`, dan barisnya memang sudah muncul di kartu Pembayaran halaman
rincian. Yang kurang **cuma jalur transfer** — halaman Bantu Bayar berakhir di
kalimat "Uang yang masuk dicatat di halaman rinciannya", dan halaman rincian
itu halaman terpanjang di lemon. Yang terjadi berikutnya bukan admin berpindah
halaman, melainkan pembayarannya tidak dicatat sama sekali.

Permintaan yang sama persis sudah pernah datang untuk sewa (22 Des) dan
dijawab dengan kartu "Uangnya sudah masuk?" + borang yang sama. Bentuknya
disalin dari sana.

### Satu sumber, dua layar — dan bukan demi menghemat baris

Borangnya menanyakan **enam hal tentang UANG**. Dua salinan yang menyimpang
satu medan saja berarti pembayaran tercatat berbeda tergantung dari layar mana
admin membukanya, dan yang menemukannya bukan uji melainkan selisih di laporan
keuangan berbulan-bulan kemudian. Jadi:

- PHP → trait `MencatatPembayaranPendaftaran` (kembaran `MencatatPembayaranSewa`),
  diekstraksi dari `OrchaPendaftaranDetail`; salinan lamanya benar-benar dicabut.
- Blade → `pendaftaran/partials/catat-bayar.blade.php`, di-`@include` dua layar.
- `WithFileUploads` sengaja TIDAK di-`use` dari dalam trait: trait yang diam-diam
  membawa trait Livewire lain membuat daftar `use` di kepala komponen berhenti
  menceritakan apa yang menempel padanya.

Kartunya ditaruh **di luar cabang "ada jalur bayar"**: pada keadaan paling repot
— rekening belum disetel DAN DOKU mati — mencatat uang yang sudah masuk justru
satu-satunya hal yang masih bisa dikerjakan dari halaman ini.

### Cacat yang ketahuan dari PNG, bukan dari tujuh angka

Kartunya terpasang SESUDAH `</div>` yang menutup `.dsb pb-bantu-halaman`, jadi
ia jadi saudara pembungkusnya, bukan anaknya. Yang hilang di luar sana bukan
jarak melainkan **tetapan warnanya**: `--dsb-tepi` menempel pada `.dsb`, dan
tanpa tetapan itu `border: 1px solid var(--dsb-tepi)` menjadi deklarasi yang
tidak sah SELURUHNYA — hasilnya bukan garis abu-abu muda, melainkan `0px none`.
Keenam isian borang uang kehilangan kotaknya; yang tersisa teks mengambang.

Terukur lewat `getComputedStyle`, bukan dikira: `0px none rgb(96,112,128)`
sebelum, `1px solid rgb(233,237,243)` sesudah. **Ketujuh angka melaporkan
BERSIH untuk bentuk yang rusak itu** — tidak ada yang menggulir, tidak ada yang
tertimpa, tidak ada yang kosong. Penjaganya sekarang menghitung `<div>` yang
dibuka dan ditutup dari tag pembuka pembungkusnya sampai seimbang, lalu menuntut
kartunya ada di dalam potongan itu.

### Penjaga yang lolos hampa — kejadian KEEMPAT dalam sesi ini

Penjaga letak itu versi pertamanya berjangkar `strpos($html, 'pb-bantu-halaman')`.
Nama itu muncul lebih dulu **puluhan kali di dalam blok gaya halaman** — setiap
aturan CSS-nya dilingkupi `.pb-bantu-halaman`. Hitungannya dimulai di tengah
tumpukan, hasilnya selalu memuat seluruh halaman, dan ujinya lulus apa pun
bentuknya. Ketahuan HANYA karena mutasinya dijalankan dan mutasinya LOLOS.
Jangkarnya diganti jadi tag pembukanya: `<div class="dsb pb-bantu-halaman"`.

Sepupunya, pada putaran yang sama: `assertDontSee('Uangnya sudah masuk?')`
merah padahal kartunya memang hilang — kalimat itu ikut tertulis di sebuah
**komentar CSS**, dan blok gaya ikut terkirim ke peramban. Komentarnya ditulis
ulang tanpa mengutip judulnya. Bentuk yang sama dengan jebakan komentar Blade
yang menyebut nama direktif.

### Kalimat yang jadi menyesatkan

"Sudah dikirim? Uang yang masuk dicatat di halaman rinciannya" benar sampai
hari ini dan menyesatkan sesudahnya: pencatatannya ada di kartu tepat di
bawahnya. Petunjuk yang menyuruh pergi dari tempat yang sudah menyediakannya
bukan sekadar basi — orang mengikutinya.

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| kartu "Uangnya sudah masuk?" dicabut dari halaman | merah (2 uji) |
| penjaga status batal dilepas | merah |
| nominal dikirim bertitik ("2.000.000", bukan 2000000) | merah |
| bukti transfer tidak ikut terkirim | merah |
| saran nominal dari tagihan tidak diisikan | merah |
| kartunya dipindah keluar pembungkus `.dsb` | merah (sesudah jangkarnya dibetulkan) |

### Terukur

`OrchaBantuBayarTest` 57/57 (198 asersi). Suite penuh 4285 lulus, 7 merah
(patokan `Auth\*` yang sudah lama). Tujuh angka untuk ENAM pratinjau di
390/768/1280 — ditambah `pendaftaran-bb-catat`, keadaan borang terbuka:
**18 BERSIH, 0 TIDAK SAH**. Diperiksa mata di 1280 dan 390.

## Pemesan berganti jalur bayar di tengah jalan — dan uang yang masuk dua kali

"misal cust mintanya awalnya qris dari doku lalu admin membuatkan, setelah itu
ternyata cust meminta ganti jadi transfer, bagaimana sistemnya dan bagaimana
jadinya di bukti bayar?" (pemilik proyek, 24 Des 2026).

### Yang ternyata sudah benar, dan dibuktikan dulu sebelum menyentuh kode

- Tautan DOKU **tidak ikut mati** karena jalurnya dipindah. Umurnya 30 menit
  (`config/doku.php` `batas_bayar_menit`), dan angka itu ikut dikirim ke DOKU
  sebagai `payment_due_date` — jadi halamannya mati sendiri di sana juga.
  Jendela risikonya terbatas setengah jam, bukan selamanya.
- **Tidak ada endpoint pembatalan tautan di Orcha, dan itu bukan pekerjaan yang
  tertinggal.** DOKU tidak menyediakannya. Menandai barisnya "batal" di sisi
  kita saja justru LEBIH berbahaya daripada diam: halamannya tetap menerima
  uang, sementara admin yang membaca "sudah dibatalkan" berhenti waspada.
- Panel tautan yang sudah jadi memang TETAP tergambar sesudah jalurnya dipindah
  ke transfer — blok itu di luar cabang `caraBayar`. Yang disembunyikan tidak
  jadi tidak ada.
- Di bukti pembayaran: satu baris "Transfer Manual" kalau QRIS-nya tidak jadi
  dibayar. Tagihan DOKU yang menganggur tidak pernah muncul di daftar itu — ia
  bukan pembayaran.

### Dua celah yang nyata, dan keduanya ditutup

**1. Admin tidak diingatkan bahwa tautannya masih hidup.** Pita kuning sekarang
terbit di jalur transfer — tempat admin sedang membacakan nomor rekening lewat
telepon — menyebut bahwa tautannya masih bisa dibayar, **sampai pukul berapa**,
dan bahwa ia tidak bisa dibatalkan dari sini. Sengaja TIDAK muncul di panel
DOKU: di sana tautan itu memang yang sedang dipakai, dan peringatan di tempat
yang salah membuat peringatan yang sama berhenti dibaca di tempat yang benar.

**2. Kelebihan bayar tidak tersebut di mana pun.** Orcha menjepit sisanya
(`sisa = max(0, total - sudah)`), jadi pesanan yang kelebihan dua juta terbaca
PERSIS SAMA dengan yang dibayar pas: "Belum dibayar Rp 0", "Sudah lunas",
batang kemajuan penuh. Pita kuning di Ringkasan Uang sekarang menyebut
selisihnya berikut kedua angka asalnya, dan menyebut apa yang harus terjadi —
dikembalikan, atau disimpan jadi titipan saldo. Dihitung dari `sudah` yang
TIDAK dijepit, bukan dari `sisa`.

Yang TIDAK dikerjakan, dan alasannya: tombol "batalkan tagihan" (DOKU tidak
punya pembatalan — tombolnya akan berbohong), dan penolakan otomatis notifikasi
DOKU untuk pesanan yang sudah lunas (uang yang nyata-nyata masuk harus tetap
tercatat; yang kurang kemarin bukan pencatatannya melainkan penandanya).

### Dua kalimat yang jadi menyesatkan, ketahuan dari PNG

Keduanya benar sampai borang pencatatan pindah ke halaman Bantu Bayar pagi ini:

- kaki kartu bayar: "Uang yang masuk dicatat di halaman rinciannya"
- di samping slip rekening: "Pembayarannya masih harus dicatat sendiri di
  halaman rinciannya"

Keduanya kini menunjuk kartu yang ada satu layar di bawahnya. Petunjuk yang
salah arah tidak diabaikan orang — ia diikuti, dan yang dibuka halaman
terpanjang di lemon untuk enam medan yang sudah ada di bawah matanya.

### Penjaga yang lolos hampa — kejadian KELIMA

Mutasi "jamnya tidak pernah disebut" **LOLOS hijau**. `assertSee($jam)` mencari
"23.11" di seluruh halaman, dan jam yang sama sudah tertulis di pesan WhatsApp
milik panel tautan ("Halaman ini berlaku sampai 24 Desember 2026, 23.11").
Diganti `assertSeeInOrder(['masih bisa dibayar', 'sampai pukul', $jam])`.

Sepupunya pada putaran yang sama: sesudah kalimat pitanya ditulis ulang, jarum
`assertDontSee('jangan membuka tautan itu lagi')` menunjuk kalimat yang sudah
tidak ada — hijau tanpa memeriksa apa pun. Dan `assertSee('catat di kartu')`
untuk slip rekening bisa lulus dari kalimat KAKI kartunya; jarumnya dipindah ke
kalimat milik slip sendiri.

Satu jebakan alat yang baru: **`Http::fake()` MENAMBAH stub, dan yang pertama
cocok yang menang.** Fake kedua di dalam sebuah uji tidak pernah terpakai untuk
alamat yang sudah tercakup `beforeEach`. Stub pratinjau diubah jadi CLOSURE
supaya keadaannya bisa disetel lewat config saat permintaannya datang.

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| pita tautan hidup dicabut | merah (2 uji) |
| tautan kedaluwarsa tetap dianggap hidup | merah |
| jamnya tidak pernah disebut | merah (sesudah penjaganya dibetulkan) |
| pitanya ikut muncul di jalur DOKU | merah |
| kelebihan boleh negatif | merah |
| kelebihan dihitung dari `sisa` yang sudah dijepit | merah (3 uji) |
| pita kelebihan dicabut | merah |

### Skrip mutasi yang DIPIPA ke `head` meninggalkan mutasinya di pohon kerja

Pelajaran alat yang mahal, dan baru ketahuan dari suite penuh. Skripnya memang
memulihkan berkasnya di `finally` — aturan yang sudah ditulis di CLAUDE.md —
tetapi `php mutasi.php | head -4` membuat PHP menerima SIGPIPE begitu `head`
keluar. Prosesnya mati di antara "berkas ditulis bermutasi" dan "berkas
dipulihkan", dan `finally` tidak pernah dijalankan.

Yang tertinggal: `kelebihanBayar()` tanpa `max(0, ...)`. Ketahuan sebagai satu
uji merah di suite penuh (`-19000000 is identical to 0`), bukan di mata siapa
pun. Kalau mutasinya kebetulan yang tidak diuji, ia akan ikut terdorong ke
`main`.

Aturannya sekarang: **keluaran skrip mutasi jangan dipipa ke `head`/`tail`** —
tulis ke berkas lalu baca berkasnya. Pemulihan di `finally` tidak menolong
terhadap sinyal.

(Pratinjau dan pengukuran yang terlanjur dibuat sewaktu mutasi itu masih
terpasang tetap sah: pada data pratinjaunya `sudah` memang lebih besar daripada
`total`, jadi angkanya sama persis dengan dan tanpa penjepitan. Yang berbeda
cuma keadaan kurang bayar, yang tidak ikut dipotret.)

### Cacat yang DITEMUKAN tapi tidak dikerjakan sekarang

```
[RINGAN] detail.blade.php (kartu angka Ringkasan Uang) — angka sebelas digit
         pecah dua baris di 390px
  Munculkan: pratinjau pendaftaran-lebih-bayar @390
  Terjadi:   "Rp 10.000.000" tergambar "Rp" lalu "10.000.000" di baris kedua
  Seharusnya: angka uang tidak pecah baris — pembacanya menduga digit yang hilang
  Rugi:      cuma kurang rapi; angkanya utuh, tidak ada yang hilang
```
Sudah ada sebelum perubahan ini (kartunya tidak disentuh), dan baru terlihat
karena pratinjau pertama halaman rincian lahir hari ini.

### Terukur

`OrchaBantuBayarTest` 63/63 · `OrchaBayarManualTest` 20/20 · tujuh mutasi
semuanya merah. DELAPAN pratinjau di 390/768/1280 — termasuk
`pendaftaran-bb-ingat` (peringatan tautan hidup) dan `pendaftaran-lebih-bayar`
(pratinjau PERTAMA halaman rincian): **24 BERSIH, 0 TIDAK SAH**. Diperiksa mata
di 1280 dan 390.

## "Batalkan rencananya" selebar barisnya — dan merahnya yang ternyata tidak pernah ada

"perbaiki button batalkan rencana nya supaya panjang saja" (pemilik proyek,
24 Des 2026, atas tangkapan layar Bantu Bayar pendaftaran).

Tombolnya berdiri sempit di kiri baris terakhir, empat perlima baris menganga
di kanannya — lubang yang sama dengan yang sudah ditutup pada "Buat rencananya"
di tempat yang sama persis, satu keadaan sebelumnya. Alasan lamanya ditulis
sebagai komentar di gaya bersamanya: "tombol merusak selebar panel adalah
tombol yang berteriak". **Alasan itu ditolak pemilik proyek**, dan yang menahan
tombol ini tetap tidak memancing ditekan bukan lebarnya melainkan bobotnya:
latar tint, bukan merah pekat, ditambah dialog konfirmasi yang fokus awalnya
jatuh ke tombol batal.

### Komentar yang berbohong selama berhari-hari

Markah di KEDUA layar Bantu Bayar sudah menyebut "latar tint merah, bukan
tombol merah pekat" sejak tombolnya lahir. Aturan yang memberikan tint itu cuma
ada di layar rincian sewa — yang tidak meng-include gaya bersamanya. Di layar
Bantu Bayar tombolnya tergambar **putih polos**, dan tidak satu pun uji bisa
menyebutnya: semua penjaga warna di repo ini memeriksa pita, bukan tombol ini.
Yang menemukannya tangkapan layar pemilik proyek. Tintnya dipindah ke gaya
bersama; layar rincian sewa menyusul lebarnya.

### Dua kali tertipu oleh penjaga sumber dalam satu putaran

1. `.sw-cicilan-batal` sendirian berspesifisitas 0,1,0 dan **kalah** dari
   `.dsb-tombol.is-lembut` (0,2,0) milik dasbor-gaya, yang menyetel
   `background: #fff`. Lebarnya benar, warnanya putih. Uji sumber hijau —
   aturannya memang tertulis. Terukur lewat `getComputedStyle`:
   `rgb(255,255,255)`. Diperbaiki jadi `.dsb-tombol.sw-cicilan-batal`.
2. Komentar CSS yang **tidak tertutup** membuat peramban menelan aturan
   berikutnya utuh: tombolnya kembali 203px dari induk 804px DAN putih,
   sementara berkasnya memuat aturan yang benar dan seluruh uji sumber tetap
   hijau. Penjaganya sekarang menuntut jumlah `/*` sama dengan penutupnya di
   berkas gaya bersama — murah, dan persis menangkap kejadian ini.

Sepupunya di PHP, pada menit yang sama: penutup komentar yang DITULIS di dalam
komentar penjelas uji menutup komentarnya sendiri → `ParseError: Unclosed '{'`.

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| lebar tombol batal dicabut | merah |
| tintnya dicabut, tombolnya putih lagi | merah |
| lebarnya dipindah ke wadahnya | merah (2 uji) |
| komentar gaya dibiarkan tidak tertutup | merah |
| layar rincian sewa ditinggal sempit | merah |

### Terukur

`OrchaBantuBayarTest` 64/64 · `OrchaSewaBaruTest` ikut hijau (155 bersama) ·
lima mutasi semuanya merah. Pratinjau BARU `pendaftaran-bb-batal` — satu-satunya
keadaan yang menampilkan tombol ini — di 390/768/1280: **3 BERSIH, 0 TIDAK SAH**.
Probe `getComputedStyle` sesudahnya: latar `rgba(220, 38, 38, 0.1)`, tinta
`rgb(153, 27, 27)`, lebar 804px dari induk 804px.

## Dua kartu Bantu Bayar yang berhimpit — nol piksel, terukur

"berikan jarak antar card nya" (pemilik proyek, 24 Des 2026, atas tangkapan
layar Bantu Bayar pendaftaran).

Kartu pencatatan uang masuk adalah SAUDARA kartu bayarnya, langsung di bawah
pembungkus halaman. Pembungkus itu bukan `.dsb-rak`, jadi tidak ada `gap` yang
memisahkan keduanya, dan tidak satu pun dari keduanya punya margin. Terukur
lewat `getBoundingClientRect`: **bawah kartu pertama 1176, atas kartu kedua
1176 — nol piksel**. Yang terlihat di layar dua garis tepi yang berhimpit.

Ketujuh angka tidak menyentuhnya: dua kartu yang berhimpit tidak menumpuk,
tidak melebar, dan tidak meninggalkan wadah kosong.

Jaraknya `clamp(18px, 2.6vw, 26px)` — **angka yang sama persis** dengan jarak
hero ke kartu pertama (`.dsb-hero` di dasbor-gaya), supaya halaman ini punya
satu irama, bukan dua. Sesudahnya: 26 dan 26.

**Cacat yang sama ada di halaman Bantu Bayar SEWA** dan ikut diperbaiki —
aturannya ditulis sekali untuk kedua pembungkus di gaya bersamanya, karena
nilai yang disalin ke dua tempat akan berbeda suatu saat. Dibuktikan dengan
probe pada pratinjau sewa: 26 dan 26 juga.

### Komentar CSS yang mengutip judul kartunya — kejadian KEDUA

Komentar penjelas aturan ini sempat mengutip "Uangnya sudah masuk?", dan blok
gaya ikut terkirim ke peramban: penjaga `assertDontSee` untuk pendaftaran yang
dibatalkan langsung merah, padahal kartunya memang hilang. Bentuk yang sama
persis sudah menggigit beberapa jam sebelumnya di blok gaya halaman — kali ini
dari partial BERSAMA, yang jangkauannya tiga layar. Komentarnya ditulis ulang
tanpa mengutip judul, berikut catatan kenapa.

### Mutasi yang dijalankan

| Mutasi | Hasil |
|---|---|
| jarak antar-kartu dicabut | merah |
| jarak cuma dipasang untuk halaman pendaftaran | merah |

(Lima mutasi putaran sebelumnya ikut dijalankan ulang, semuanya tetap merah.)

### Terukur

`OrchaBantuBayarTest` + `OrchaSewaBaruTest` 156/156 · tujuh mutasi semuanya
merah. SEPULUH pratinjau di 390/768/1280 — delapan Bantu Bayar pendaftaran
ditambah dua Bantu Bayar sewa: **30 BERSIH, 0 TIDAK SAH**. Probe jarak
sesudahnya: `[26, 26]` di kedua halaman.

## Kartu "Riwayat Pendaftaran Ini": nama kolom basis data, dan lubang di tengah baris (25 Desember 2026)

Dilaporkan pemilik proyek dari layar sungguhan, satu tangkapan, dua keluhan:
"tampilan nya masih kurang rapi… pastikan clean dan tidak ada space kosong"
dan "masih ada _ nya juga".

Yang tergambar waktu itu, apa adanya:
`paket: Open Trip Dieng Sunrise (UJI COBA), kategori: open_trip, jumlah_peserta: 9,
pendamping_gratis: 0, nama_terdata: 9, paket_dibuat_dari_rab: , rab: tanpa rab`

Tiga cacat, dan dua di antaranya SUDAH lama tidak ada di layar Jejak Audit —
layar itu memecah keterangannya jadi medan berlabel sejak awal. Kartu ini
menyusunnya sendiri, dan tertinggal. Kejadian **kedua** dengan bentuk yang
sama persis, di kartu yang sama (yang pertama: angka uang mentah, yang
melahirkan `OrchaUangJejak`). Karena itu kali ini yang dipindah bukan satu
aturannya, melainkan seluruh perakitnya → `App\Support\OrchaRincianJejak`.

| Cacat | Yang terjadi | Yang sekarang |
|---|---|---|
| Nama kolom mentah | `jumlah_peserta`, `pendamping_gratis`, `nama_terdata`, `open_trip` | "Jumlah peserta", "Pendamping gratis", "Nama terdata", "Open Trip" (peta dari rujukan Orcha) |
| Medan berjawaban kosong | `paket_dibuat_dari_rab: ` jadi kotak berisi nama medan dan ruang hampa — terbaca sebagai data yang gagal dimuat | dibuang; jawabannya sudah disebut medan sebelahnya (`rab: tanpa rab`) |
| Lubang di tengah baris | nama pengubah ditambat ke tepi KANAN; terukur pada kisi 834px: **518 / 466 / 191 / 122 px** kosong di antara isi dan nama | namanya ikut mengalir di baris yang sama; sisa lebarnya jatuh di TEPI (513 / 461 / 186 / 23 / 25 px), tempat ruang kosong terbaca sebagai margin |

Pembalikan keputusan yang ketiga itu disengaja dan dicatat di kodenya: dulu
namanya didorong ke kanan supaya "lebar kartu terpakai sampai ujung alih-alih
berhenti di sepertiga kiri". Lebarnya memang terpakai — tetapi yang mengisi
ujung ke ujung cuma dua benda kecil di dua tepi, dan lubang yang dipindah ke
tengah justru lebih terlihat daripada ruang kosong di tepi.

Rinciannya kini kotak kecil berlabel, bentuk dan warnanya SAMA dengan rincian
di layar Jejak Audit — dua layar yang menggambar jejak yang sama dengan dua
bentuk berbeda membuat yang membandingkannya mengira isinya juga berbeda.

### Jebakan alat yang kena lagi di putaran ini

**Tangkapan pratinjau yang "BERSIH" untuk kartu yang ber-`display:none`.**
Kartunya duduk di tab "Pemesan" (`x-show`), jadi tangkapan pertama melaporkan
tiga kali BERSIH padahal probe `getBoundingClientRect` memulangkan NOL untuk
kelima barisnya — tidak ada apa pun untuk diukur. Pratinjaunya sekarang ikut
menukar `tab: 'uang'` jadi `tab: 'pemesan'`, dan uji penulisnya menegaskan
penukaran itu terjadi. Ini jebakan yang SAMA dengan bundel basi, dari arah
yang berbeda: alat ukurnya benar, yang diukurnya yang tidak ada.

**Penjaga `not->toContain('open_trip')` yang merah karena pemilih CSS.**
`[data-keperluan="open_trip"]` hidup di partial gaya lencana. Penjaganya
sekarang menjaring ISI KOTAK rinciannya lewat regex, bukan seluruh halaman.

### Terukur

- `OrchaKartuRiwayatRapiTest` 14/14; `OrchaDashboardTest` 270/270.
- Lima mutasi, semuanya MERAH: medan kosong tetap digambar, garis bawah tidak
  diganti, kisi kembali tiga kolom, layar detail merakit sendiri, warna tidak
  sampai ke markah.
- `pendaftaran-riwayat` + `pendaftaran-lebih-bayar` × 390/768/1280 →
  **6 BERSIH, 0 TIDAK SAH**, dan PNG-nya dilihat di 1280 dan 390.

## Borang "Catat pembayaran diterima": keterangan jadi pil, dan kotak unggah punya rupa sendiri (25 Desember 2026)

Dilaporkan pemilik proyek dari layar sungguhan: "tampilan nya masih kurang
rapi… pastikan clean dan tidak ada space kosong. untuk teks di bawah inputan
atau pita teks berikan span. untuk upload gambar nya juga tampilkan yang
menarik."

Tiga cacat yang bisa disebut, bukan tiga selera:

| Cacat | Yang terjadi | Yang sekarang |
|---|---|---|
| Keterangan cuma di sebagian medan | Dua dari tujuh medan punya keterangan; karena keterangan menambah tinggi kolomnya, kolom tanpa keterangan meninggalkan ruang kosong tepat di sebelah yang punya | Tujuh dari tujuh. Terukur: tinggi kolom 117/117/117/117/117/116/116 px |
| Keterangan teks menggantung | Abu, tanpa batas, berdiri sejajar dengan label medan berikutnya dengan ukuran huruf hampir sama — mata tidak punya tanda mana keterangan dan mana label | Pil `.ob-ket`, bentuk & warna sama dengan `.dk-ket` yang sudah disetujui di layar Daftarkan. Tinta #475569 (6,3:1 di atas #f1f5f9; #6b7280 hanya 4,05:1) |
| `<input type="file">` apa adanya | "Choose File / no file selected" — satu-satunya kendali di borang ini yang rupanya ditentukan peramban, dan satu-satunya yang berbahasa Inggris | Kotak bertepi putus-putus, ikon + "Pilih gambar". Tingginya **40px**, sama dengan `.dsb-isian` (41px) — bentuk bertumpuk sempat 44 lawan 41 dan barisnya terbaca miring |
| Kaki borang separuh kosong | Dua tombol berdempet di sudut kanan, separuh kiri baris kosong | Keterangan di kiri, tombol di kanan; di ≤575px tombolnya selebar baris (dua tombol sempit di 390px menyisakan target sentuh di bawah 44px) |

Sesudah berkasnya dipilih: petak gambar + nama berkas + tombol buang.
`buangBuktiBayar()` ditambahkan ke KEDUA trait — pada `<input type="file">`
bawaan, "tidak jadi melampirkan apa pun" tidak bisa dilakukan sama sekali,
dan satu-satunya jalan keluar membatalkan seluruh borang lalu mengetik ulang
enam medan.

Kedua borang (pendaftaran & sewa) kini benar-benar memakai satu berkas untuk
keterangan dan kotak unggahnya: `orcha/partials/{borang-gaya, unggah-bukti}`.
Niat "bentuknya sengaja kembar" sudah tertulis di kepala kedua berkasnya sejak
awal, tetapi yang kembar baru susunan medannya — rupa kotak unggah dan
keterangannya masih dua salinan. Ada penjaga yang membaca kedua berkas dan
merah kalau salah satunya memakai `<input type="file">` lagi.

### Cacat yang ditemukan sendiri sesudah selesai

**Glif "gambar rusak" di dalam borang uang.** Petak pratinjau memakai
`temporaryUrl()`, yang dilayani rute Livewire bersesi — terukur dengan curl,
401 untuk tangkapan statis. Yang tergambar: glif gambar rusak bawaan peramban,
yang terbaca seolah BUKTINYA yang rusak. Ketujuh angka melaporkan **BERSIH**
untuk bentuk itu; yang menemukannya mata, pada PNG-nya.

Perbaikannya ikon paperclip yang SELALU ada di markah dengan gambar ditumpuk
di atasnya, dan `onerror="this.remove()"`. **`onerror`, bukan `x-on:error`**:
gambar kecil sering gagal sebelum Alpine menyala, dan penangkap yang dipasang
belakangan tidak pernah mendengar galat yang sudah lewat — bentuk Alpine-nya
dicoba lebih dulu di sini dan tetap menggambar glif rusak.

**Dan alamat pratinjaunya memang salah sumber.** Suite penuh menangkapnya:
`PratinjauUnggahanTest` melarang alamat sementara bawaan Livewire di SELURUH
tampilan admin, karena alamat itu berakhiran `.jpg` dan lapisan pengoptimal
gambar di hosting membuang query string-nya — padahal izin aksesnya di situ.
Gantinya `App\Support\PratinjauUnggahan::url()`, yang sudah ada sejak
15 Sep 2026. Cacat yang tidak akan pernah terlihat di lokal.

Penjaga itu mencocokkan TEKS BIASA, jadi menyebut nama metode terlarangnya di
dalam komentar pun membuatnya merah — menunjuk komentar, bukan kode. Kejadian
**ketiga** hari ini dengan bentuk yang sama (dua sebelumnya: komentar CSS yang
mengutip judul kartu, lalu yang mengutip kalimat yang diuji).

### Terukur

- `OrchaBantuBayarTest` 71/71, `OrchaSewaBaruTest` + `OrchaBayarManualTest` ikut hijau (181 bersama).
- Delapan mutasi, semuanya MERAH: pil kehilangan warnanya, satu medan kehilangan
  keterangannya, kotak unggah kembali telanjang, tombol buang dicabut, penangkap
  gambar rusak dicabut, kaki borang kembali dua tombol, borang sewa menyimpang,
  `buangBuktiBayar` tidak mengosongkan apa pun.
- `pendaftaran-bb-catat` + `pendaftaran-bb-bukti` × 390/768/1280 →
  **6 BERSIH, 0 TIDAK SAH**, PNG-nya dilihat di 1280 dan 390.
- Suite penuh menemukan DUA kemunduran yang uji berkasnya sendiri tidak lihat:
  larangan alamat pratinjau di atas, dan `OrchaSewaTest` yang menjaring
  `type="file"` di sumber borang sewa — medannya pindah ke partial bersama,
  jadi penjaganya kini memeriksa KEDUANYA (borang menyertakan partialnya,
  partialnya benar-benar menggambar isian berkas). @include ke partial yang
  tidak menggambar apa-apa sama saja dengan medan yang tidak pernah ada, dan
  itu persis cacat yang melahirkan uji itu.

## Angka uang yang pecah dua baris di kartu Ringkasan Uang — dikerjakan (25 Desember 2026)

Dicatat sebagai `[RINGAN]` saat pratinjau pertama halaman rincian lahir, lalu
dikerjakan sekarang. Bukan sekadar kurang rapi: pembaca angka uang yang pecah
baris menduga ada digit yang hilang, lalu memakai dugaannya untuk memutuskan.
Pada kartu bernama **"Total tagihan"** dugaan itu mahal.

Terukur dengan `Range::getClientRects()` di 390px — dua kotak untuk satu teks:

```
sebelum : Rp 8.000.000  → 2 baris (kotak 95px)
          Rp 10.000.000 → 2 baris (kotak 95px)
sesudah : tidak ada satu pun angka uang yang pecah ( [] )
```

### Mengecilkan angkanya saja tidak cukup — dan itu diukur, bukan dikira

Percobaan pertama: `padding .75rem` + `font-size .9375rem` (angka yang
disarankan patokan responsif). Hasilnya **"Rp 8.000.000" muat, "Rp 10.000.000"
masih pecah** — kotaknya naik dari 95 ke 107px, masih kurang. Supaya 14
karakter (`Rp 100.000.000`, nominal study tour besar) muat, angkanya harus
turun ke sekitar 0,8rem — dan angka utama kartu yang lebih kecil daripada
labelnya sendiri bukan perbaikan.

Jadi yang berubah **susunannya**: di bawah 576px kolomnya selebar penuh
(`col-12 col-sm-6 col-lg-3`) dan kartunya jadi satu baris mendatar — label di
kiri, angka di kanan. Tingginya tidak membengkak: empat kartu satu-baris
sebanding dengan dua baris kartu bertumpuk.

### Aturan tanpa saringan merusak layar lain — ketahuan dari PNG

Bentuk pertama memakai `.orcha-ringkas` telanjang di dalam `@media`. Lembar
serah terima punya kartu `.orcha-ringkas` yang isinya label, angka, **dan**
satu blok rincian tagihan; dijadikan baris mendatar, labelnya "TOTAL TAGIHAN
PENYEWA" pecah tiga baris sementara rinciannya terjepit — lebih buruk daripada
sebelum diperbaiki.

**Ketujuh angka melaporkan BERSIH untuk bentuk rusak itu.** Yang menemukannya
mata, pada PNG-nya. Saringannya sekarang
`:has(> .orcha-label-kecil + .angka:last-child)` — yang membedakan kedua kartu
memang jumlah dan urutan isinya, dan kelas penanda di tiap markah berarti kartu
baru yang lupa menulisnya diam-diam kembali ke bentuk yang pecah.

### Dua jebakan penjaga yang kena lagi di putaran ini

1. **Komentar di `<style>` ikut terkirim sebagai isi halaman** — komentar yang
   menyebut `col-12 col-sm-6 col-lg-3` membuat hitungannya 5, bukan 4.
   Penjaganya menghitung bentuk `class="…"`. Kejadian **keempat** dalam dua hari.
2. **`toContain('white-space: nowrap')` atas seluruh berkas LOLOS HAMPA** —
   `gaya.blade.php` memuat `nowrap` di belasan tempat lain, jadi mutasi yang
   mencabutnya dari aturan angkanya tetap hijau. Penjaganya kini mencocokkan
   blok aturannya. Penjaga lolos hampa: kejadian **keenam**.

### Utang yang ditinggalkan

```
[RINGAN] serah-terima/armada/destinasi — font-size angka ditulis di gaya baris
  Munculkan: grep 'class="angka" style="font-size' di tiga berkas itu
  Terjadi:   tiga angka berbeda (1,05rem / 1rem / —) untuk satu persoalan yang
             sama, dan gaya baris menang atas aturan bersama
  Seharusnya: satu aturan di .orcha-ringkas .angka, tanpa gaya baris
  Rugi:      cuma kurang rapi; tidak ada angka yang salah
```
Tidak dikerjakan sekarang: mencabut gaya baris mengubah tampilan tiga layar
yang tidak dikeluhkan, dan masing-masing butuh pengukurannya sendiri.

### Terukur

- `OrchaBayarManualTest` 22/22 · tiga mutasi semuanya MERAH (kolom kembali
  dua-dua, saringan `:has` dicabut, `nowrap` dicabut).
- `pendaftaran-lebih-bayar` + `sewa-serah` + `pendaftaran-riwayat` ×
  390/768/1280 → **9 BERSIH, 0 TIDAK SAH**, PNG dilihat di 390 untuk keduanya.

---

## Keterangan kartu Vendor & Modal dipendekkan jadi pil — 25 Des 2026

> "untuk sewa kendaraan pada teks bawah inputan di singkat tapi jelas dan
> berikan span" — pemilik proyek, atas kartu Vendor & Modal di detail sewa.

Dua keterangan `.sw-bantu` di bawah kotak pilih vendor dan kolom modal
dipendekkan dan dipindah ke pil bersama `.ob-ket` — bentuk yang sama dengan
borang Catat pembayaran, supaya keterangan di bawah isian punya SATU rupa di
seluruh layar Orcha.

| | Sebelum | Sesudah |
|---|---|---|
| Keterangan vendor | 5 baris sumber, rupa teks telanjang | 3 baris di 390px, pil berlatar |
| Keterangan modal | 2 baris, rupa teks telanjang | 1–2 baris, pil berlatar |
| Tautan "Vendor Sewa" | sewarna teks keterangan | `var(--dsb-utama)`, 5,74:1 di atas `#f1f5f9` |

Ketiga faktanya dipertahankan utuh: arti angka di samping nama, bahwa pesanan
batal tidak dihitung, dan ke mana menambah vendor baru.

### Dua hal yang hampir lolos, keduanya cuma ketahuan karena diukur

1. **Kelasnya ada, gayanya tidak.** `detail.blade.php` meng-`@include`
   `partials.gaya` tapi bukan `partials.borang-gaya`, jadi `.ob-ket` tergambar
   sebagai teks telanjang — tanpa latar, tanpa padding. Tidak ada satu pun uji
   markah yang mengeluh, karena kelasnya memang tertulis. Penjaganya sekarang
   menuntut `.ob-ket {` ikut terbit di HTML halaman, bukan cuma kelasnya.
2. **"Vendor Sewa" pecah dua baris di 390px** — terukur `getClientRects()` = 2
   kotak. Nama menu yang terputus di tengah berhenti terbaca sebagai nama menu:
   yang dicari orang di sidebar jadi "Vendor", yang daftarnya bukan ini.
   Diperbaiki `white-space: nowrap` pada `.ob-ket a`; sesudahnya 1 kotak, dan
   tinggi pilnya TIDAK bertambah (tetap 101px).

### Terukur

- `OrchaPilihanVendorTest` 13/13 · lima mutasi semuanya **MERAH** (include
  dicabut, masing-masing pil kembali jadi `sw-bantu`, warna tautan jadi tinta
  keterangan, garis bawah hover dicabut).
- Pratinjau baru `sewa-borang-vendor` (borang dibuka lewat `sdTukarKomponen`,
  karena tangkapan `sewa-pilih-vendor` yang sudah ada memuat **nol** `.ob-ket`)
  × 390/768/1280 → **3 BERSIH, 0 TIDAK SAH**.
- Probe kotak: pil sejajar persis dengan isian di atasnya di kedua lebar
  (390px → kiri 54, lebar 281, sama dengan `<select>`-nya; 1280px → 373/409).
  PNG dilihat di 390 dan 1280.

---

## Surat tagihan sewa kendaraan — berkas yang tidak pernah ada — 25 Des 2026

> "untuk sewa kendaraan untuk pdf tagihan belum ada" — pemilik proyek.

Sewa sudah punya kwitansi sejak lama, tapi tidak punya surat tagihan. Admin
yang perlu menagih karena itu mengirimkan **kwitansinya** — berkas yang
kepalanya memang berbunyi "Estimasi biaya sewa" dan bercap "Belum Dibayar",
tetapi yang menerimanya membaca JUDULNYA dan mengarsipkannya sebagai bukti
setor untuk uang yang belum pernah masuk.

| | Kwitansi sewa | Surat tagihan sewa (baru) |
|---|---|---|
| Menjawab | berapa biayanya, berapa yang sudah masuk | berapa yang harus ditransfer sekarang |
| Angkanya | ditentukan keadaan pesanan | **dipilih admin** (dp / pelunasan / cicilan / sebagian) |
| Jatuh tempo | — | ikut tercetak |

### Separuhnya ternyata sudah ada

Langkah "tahu dulu apa yang sudah ada" terbukti lagi: `TagihanPesanan` dan
`RencanaAngsuran` di Orcha **sudah** melayani `PenyewaanKendaraan`, dan
`config('orcha.pembayaran.pelunasan_sewa_kendaraan')` sudah menyimpan aturan
tenggatnya. Yang dibangun cuma penyambungnya.

- **Orcha** — `SuratTagihan::rakit()` menerima `PendaftaranOpenTrip|PenyewaanKendaraan`;
  tiga bagian yang memang berbeda dipisah (`rincian()`, `tenggat()`,
  `tenggatSewa()`). Endpoint `GET /penyewaan/{id}/tagihan` + rute.
- **lemon** — `OrchaEksporController::tagihanSewa()`, rute
  `admin.orcha.penyewaan.tagihan`, tombol di bilah perbuatan detail sewa dan
  di kaki borang halaman Bantu bayar.

### Tiga hal yang hampir salah

1. **Dua hitungan sisa hidup berdampingan, dan bedanya disengaja.** `tagihan`
   dari Orcha hanya menghitung uang yang sudah DITERIMA (supaya status pesanan
   tidak bisa dimajukan oleh gambar yang belum diperiksa); surat tagihan ikut
   memperhitungkan bukti yang MASIH MENUNGGU dicek (menagih ulang orang yang
   buktinya baru masuk satu jam lalu membuatnya membayar dua kali). Tombol yang
   memakai hitungan pertama terbit untuk sewa yang Orcha pasti tolak dengan 422.
   Syaratnya kini mengurangi `menunggu_dicek.nominal` di **dua** tempat.
2. **"cicilan" di lemon, "angsuran" di Orcha.** Dikirim mentah, jawabannya 422
   "jenis tagihan tidak sah" — dan admin membaca itu sebagai berkasnya yang
   rusak. Diterjemahkan di `parameterSuratTagihan()`; nama pilnya TIDAK diubah,
   karena itu menyentuh dua layar yang tidak dikeluhkan beserta ujinya.
3. **Tenggat sewa bukan H-5.** Pelunasan sewa jatuh tempo *saat unit
   diserahkan*, dan tenggat uang mukanya tidak boleh melewati jam unit itu
   diambil — sewa untuk besok pagi yang suratnya menagih "paling lambat lusa"
   membuat penyewa menjadwalkan transfernya sesudah ia mengambil kunci.

### Terukur

- Orcha: `SuratTagihanSewaTest` 18/18, suite penuh **2574/2574**, pint PASS.
  Lima mutasi semuanya **MERAH** (cabang sewa pada tenggat dicabut, batas DP
  dilonggarkan, "segera" diganti tanggal, rincian sewa memakai baris trip,
  penolakannya kembali menyebut Pendaftaran).
- lemon: `OrchaSuratTagihanSewaTest` 14/14, suite **4328 lulus / 7 merah**
  (tujuhnya `Auth\*`, patokan merah yang sudah ada), pint PASS 1053 berkas.
  Tujuh mutasi semuanya **MERAH** — yang kelima baru merah SESUDAH penjaga
  kedua ditambahkan: syaratnya dihitung di dua tempat yang tidak saling
  melihat, dan mencabut pengurangnya dari komponen Bantu bayar sempat lolos
  seluruh berkas uji.
- Tampilan: `sewa-detail-bayar`, `sewa-bantu-transfer`, `sewa-bantu-bayar`
  × 390/768/1280 → **9 BERSIH, 0 TIDAK SAH**. Bilah perbuatan kini enam tombol
  genap (dua baris × tiga, seragam 277/213/140px) — tidak ada lubang. PNG
  dilihat di 390 dan 1280.

### Utang yang ditinggalkan

```
[RINGAN] surat tagihan sewa belum bisa dikirim lewat WhatsApp sebagai lampiran
  Munculkan: buka Bantu bayar sewa, tekan "Surat tagihan (PDF)"
  Terjadi:   berkasnya terunduh ke komputer admin, lalu dilampirkan manual
  Seharusnya: — (belum diputuskan; jalur yang sama di pendaftaran juga begitu)
  Rugi:      cuma satu langkah tambahan; tidak ada angka yang salah
```

## Bukti pembayaran sewa ikut terekap — satu kartu, satu partial — 26 Des 2026

Permintaan pemilik proyek: *"untuk sewa kendaraan saat pembayaran di bantu admin
maka pembayaran transfer maupun doku tetap masuk ke tabs bukti pembayaran supaya
ter rekap semua nya seperti pendaftaran trip."*

**Datanya sudah ada sejak lama, jalannya yang tidak ada.** Transfer yang dicatat
admin (`catatManualSewa` → `catatPembayaranManual`) dan pembayaran DOKU
(`TerimaNotifikasiDoku`) sama-sama melahirkan baris `KonfirmasiPembayaran`, dan
halaman `/pembayaran` sudah memuat keduanya. Yang hilang: kunci `pembayaran` di
`show()` penyewaan, dan kartunya di layar detail. Sewa hanya punya rekap per
JENIS ("DP Rp 150.000") — dan itu tidak menjawab *transfer yang mana* saat
penyewa bilang sudah membayar dua kali.

| Lapisan | Berkas | Yang berubah |
|---|---|---|
| Orcha | `app/Support/BarisPembayaran.php` | **baru** — satu perakit baris bukti |
| Orcha | `OpenTrip/PendaftaranController::show()` | blok inline ±50 baris → `BarisPembayaran::untuk()` |
| Orcha | `SewaKendaraan/PenyewaanController::show()` | `$data['pembayaran']` ditambahkan |
| lemon | `partials/uang-masuk.blade.php` | **baru** — kartu diekstrak dari detail pendaftaran |
| lemon | `pendaftaran/detail.blade.php` | 275 baris + 3 blok gaya → satu `@include` |
| lemon | `penyewaan/detail.blade.php` | `@include` yang sama, di tab Uang |

### Kenapa diekstrak, bukan disalin

Komentar yang sudah ada di `PendaftaranController` menyebut sendiri sebabnya:
*"Ini kali KEDUA endpoint ini tertinggal dari `PembayaranResource` untuk kolom
yang sama — pertama 'kanal', sekarang 'bukti'."* Bentuk barisnya sudah pernah
menyimpang dua kali di dua tempat yang tidak saling melihat. Kartunya pun sudah
melewati belasan putaran koreksi; salinan kedua tidak akan ikut melewatinya.
Karena itu `BarisPembayaran::untuk()` di Orcha dan satu partial di lemon —
dan penjaganya menuntut KEDUA controller memanggil perakit yang sama, serta
KEDUA layar memakai `@include`, bukan markah sendiri.

### Satu cacat yang ditemukan potret, bukan dugaan

```
[RINGAN] partials/uang-masuk.blade.php — nominal di kaki kartu pecah dua baris
  Munculkan: pratinjau sewa-uang-masuk @390, lihat PNG-nya
  Terjadi:   kode unik tergambar "Rp" di baris satu dan "889" di baris dua
  Seharusnya: satu baris; angka uang yang pecah dibaca sebagai dua angka
  Rugi:      salah baca saat mencocokkan dengan dasbor DOKU — DIPERBAIKI
```

Sebabnya kedua sisi `.baris` sama-sama boleh menyusut, dan keterangan kiri
("Di antaranya kode unik (penanda, bukan cicilan)") paling panjang di kaki itu.
Diperbaiki `white-space: nowrap; flex-shrink: 0` pada sisi kanan, dijaga di
GAYANYA — tangkapan hanya membuktikan satu panjang keterangan pada satu lebar.

### Terukur

- Orcha: `BuktiPembayaranSewaTest` **8/8**, lima mutasi semuanya **MERAH**.
- lemon: `OrchaUangMasukSewaTest` **10/10**, enam mutasi **MERAH** — yang keenam
  baru merah sesudah penjaganya diperketat: `toContain('pd-kaki-bayar')` masih
  cocok dengan `pd-kaki-bayar-uji`, jadi ia lolos hampa. Kini `class="…"` penuh.
  Mutasi aturan nowrap juga MERAH.
- Tampilan: `sewa-uang-masuk` (tiga baris berbeda rupa: transfer diterima, DOKU
  dengan rincian gerbangnya, satu menunggu dicek) dan `pendaftaran-lebih-bayar`
  × 390/768/1280 → **6 BERSIH, 0 TIDAK SAH**. PNG dilihat di 390 dan 1280;
  pendaftaran ikut diukur justru untuk membuktikan ekstraksinya tidak menggeser
  apa pun di layar yang tidak dikeluhkan.

## Blok keputusan layar Cek Bukti Pembayaran — tiga lubang yang lolos tujuh angka — 26 Des 2026

Keluhan pemilik proyek, dengan tangkapan layar: *"perbaiki tampilan ini supaya
rapi, menarik dan clean. pastikan tidak ada space kosong."*

**Yang penting dicatat: ketiganya LOLOS dari tujuh angka.** Tangkapan sebelum
perbaikan melaporkan `BERSIH` di 390, 768, dan 1280 — `wadahKosong` memeriksa
wadah yang benar-benar KOSONG, sementara ini wadah yang berisi tetapi terlalu
lapang. Yang menemukannya mata, pada PNG-nya. Alat ukurnya benar; cakupannya
yang memang tidak sampai ke sini.

| Lubang | Sebelum | Sesudah |
|---|---|---|
| Pemicu pratayang | kotak berbingkai selebar kartu berisi satu tautan pendek | pil yang seukuran tulisannya |
| Baris pil keputusan | separuh kanannya kosong; pemicu di baris sendiri | pil di kiri, pemicu didorong ke kanan — satu baris |
| Kaki kartu | empat tombol rata kiri, seperempat baris kosong di kanan | "Kembali" di kiri, tindakannya di kanan |

Bingkai lipatan dipindah dari WADAHNYA ke RINGKASANNYA (`.ck-lipat > summary`
jadi pil `border-radius: 999px`). Satu perubahan itu menutup lubang pertama dan
sekaligus bingkai-dalam-bingkai: wadah berbingkai itu digambar 16px di dalam
bingkai kartu yang baru saja digambar.

### Yang dicoba, diukur, lalu dibatalkan

Menyandingkan kabar email dengan deret tombol pada SATU baris. Terukur di 1280:
kartunya **834px**, deret tombolnya sendiri **595px** — kabarnya tinggal 227px
dan kalimatnya pecah empat baris. Lebar kepala bukan lebar kartunya. Kakinya
tetap dua baris, masing-masing mengisi penuh.

### Dua penjaga saya sendiri yang salah lebih dulu

Keduanya merah karena alat ujinya, bukan karena layarnya — dan keduanya pola
yang akan terulang:

1. **`strpos($html, 'ck-putusan-baris')` menemukan ATURAN GAYANYA**, bukan
   markahnya: nama kelas muncul lebih dulu di blok `<style>` halaman. Potongan
   yang diambil dari situ berisi CSS. Dipotong dari `class="…"`.
2. **`Http::fake()` yang dipanggil dua kali MENAMBAH pola, tidak mengganti**,
   dan pola `'*'` yang terdaftar duluan menang. Penjaga "kedua jalur" lalu
   membandingkan dua layar yang identik tanpa membuktikan apa pun. Datanya
   dipindah ke `config('uji.ck')` dengan satu fake berbentuk closure.

### Terukur

- `OrchaCekKeputusanRapiTest` **4/4**; enam mutasi MERAH — M3 baru merah
  sesudah polanya diperketat: `class="ck-putusan-baris[^"]*"` masih cocok
  dengan `ck-putusan-bariss`, jadi mengganti nama kelasnya (yang mematikan
  SELURUH aturan gayanya) sempat lolos.
- Tangkapan baru `PratinjauPembayaranCekTest`: `pembayaran-cek-doku`,
  `pembayaran-cek-pesan`, `pembayaran-cek-transfer` × 390/768/1280 →
  **9 BERSIH, 0 TIDAK SAH**. PNG dilihat di 390 dan 1280 pada kedua jalur.
- Suite **4342 lulus / 7 merah** (ketujuhnya `Auth\*`), pint PASS 1056 berkas.

## Bukti pembayaran: enam yang kurang, dikerjakan sekaligus — 27 Des 2026

Pemilik proyek bertanya "apa yang kurang dari bukti pembayaran?", lalu
"kerjakan semua". Auditnya membaca kode, bukan menebak; enam ditemukan, nol
di antaranya cacat uang.

| # | Yang kurang | Di mana |
|---|---|---|
| 1 | `bukti_riwayat` tidak ikut perakit — bukti yang pernah diganti tak terlihat di layar pesanan | Orcha `BarisPembayaran` |
| 2 | catatan dari pelanggan dikirim tapi tidak pernah digambar | lemon `partials/uang-masuk` |
| 3 | tiap baris tidak punya jalan ke layar ceknya | lemon `partials/uang-masuk` |
| 4 | tidak ada jalan BALIK dari layar cek ke pesanannya | Orcha resource + lemon `pembayaran/cek` |
| 5 | daftar tidak bisa disaring trip saja / sewa saja | Orcha controller + lemon list |
| 6 | "Sudah diterima" tetap angka lama sesudah uang keluar lagi | lemon `partials/uang-masuk` |

### Nomor 1 adalah kejadian KETIGA dari cacat yang sama

`BarisPembayaran` lahir 26 Des 2026 justru untuk menghentikan dua tempat yang
menyusun daftar pembayaran lalu berbeda pada satu kolom — pertama `kanal`, lalu
`bukti`. Hari berikutnya ketahuan ia sendiri sudah berbeda pada kolom ketiga.
Jadi perbaikannya bukan menambahkan satu kunci: perakit riwayatnya dipindah ke
`BarisPembayaran::riwayatBukti()` dan `PembayaranResource` MEMANGGILNYA, salinan
lokalnya dicabut. Satu-satunya cara dua daftar berhenti berbeda adalah berhenti
disusun dua kali — dan penjaganya menuntut pemanggilan itu, bukan cuma hasil
yang kebetulan sama.

### Nomor 6: yang dikerjakan, dan yang SENGAJA tidak

Kaki kartu dapat dua baris baru — "Dikembalikan ke pelanggan" dan "Masih ada di
kami" — tetapi **tidak ada jenis pembayaran `refund` yang dibuat**. Uang keluar
tetap dicatat di jalur pembatalan, bukan sebagai baris bukti.

Dua pemanggil memberi bahan yang berbeda, dan itu disengaja:

- **pendaftaran** mengirim angkanya, dari status `dana_dikirim` — BUKAN
  perkiraannya. Perkiraan yang disebut "sudah dikembalikan" membuat admin
  mengira transfernya selesai, lalu pelanggan menagih uang yang belum pernah
  dikirim siapa pun.
- **sewa** mengirim benderanya saja: pembatalan sewa belum punya angka
  kembalian di mana pun. Mengirim nol sebagai "tidak ada yang kembali" akan
  berbohong untuk sewa yang uangnya sudah ditransfer balik lewat jalur lain.

### Empat jebakan yang menggigit saat mengerjakannya

1. **Komentar CSS ikut terkirim, dan kali ini membuat penjaga LOLOS.** Mengganti
   label "Catatan pelanggan" jadi "Catatan" tetap hijau, karena kalimat penjelas
   di berkas gaya menyebut frasa yang sama. Penjaganya kini mencocokkan markah
   lengkap `<span class="lbl">…</span>`, dan komentarnya berhenti memakai frasa
   itu. Kejadian KELIMA untuk keluarga cacat yang sama.
2. **`=== 'dana_dikirim'` ada di dua tempat berkas yang sama.** Mencabut
   pemeriksaannya dari penugasan yang baru tetap hijau karena blok Pengajuan
   Pembatalan masih memuat frasanya. Dijaga sebagai satu penugasan penuh.
3. **Kunci `jenis` tertulis DUA KALI di satu larik fikstur** — `'pendaftaran'`
   lalu `'open_trip'` — dan PHP memakai yang terakhir tanpa memberi tahu siapa
   pun. Tombolnya hilang dari tangkapan dan yang terbaca "perbaikannya tidak
   jalan"; satu jam habis mencari di tempat yang salah.
4. **Variabel yang dipakai `@include` ternyata hidup di dalam `@if`.**
   `$perkiraan` dan `$sudahDikirim` ada di dalam `@if ($pembatalan)`, jauh dari
   tempat kartunya disisipkan — dan Blade tidak melempar untuk variabel yang
   tidak ada, ia menganggapnya kosong. Kakinya akan tetap tergambar, diam-diam
   melaporkan nol. Dihitung ulang di kepala berkas.

### Terukur

- Orcha: `BuktiPembayaranSewaTest` **14/14**, tujuh mutasi MERAH, suite penuh
  **2591/2591**, pint PASS.
- lemon: `OrchaUangMasukSewaTest` **18/18**, `OrchaCekKeputusanRapiTest` **7/7**,
  `OrchaSaringJenisPembayaranTest` **6/6**; lima belas mutasi MERAH (dua di
  antaranya baru merah sesudah penjaganya diperketat — lihat jebakan 1 dan 2).
- Tampilan: `sewa-uang-masuk`, `pendaftaran-lebih-bayar`, `pembayaran-cek-doku`,
  `pembayaran-cek-transfer`, `pembayaran-daftar` × 390/768/1280 →
  **15 BERSIH, 0 TIDAK SAH**. PNG dilihat di 390 dan 1280.

### Utang yang ditinggalkan

```
[RINGAN] partials/uang-masuk.blade.php — keping bukti menggambar glif "gambar rusak"
  Munculkan: pratinjau sewa-uang-masuk @1280, LIHAT PNG-nya (tujuh angka diam)
  Terjadi:   <img> tanpa onerror; berkas yang hilang atau tanda tangan yang
             kedaluwarsa menyisakan ikon gambar sobek di dalam kepingnya
  Seharusnya: onerror — BUKAN x-on:error — yang menyembunyikan gambarnya tanpa
             mencabut data-bukti, karena penangan kliknya membaca atribut itu
  Rugi:      cuma kurang rapi; buktinya tetap bisa dibuka
```

```
[RINGAN] pembatalan sewa tidak punya angka kembalian di mana pun
  Munculkan: PenyewaanResource — cuma alasan, catatan, dan tanggalnya
  Terjadi:   kaki kartu menyebut keadaannya, tidak bisa menyebut angkanya
  Seharusnya: — (butuh keputusan: potongan pembatalan sewa belum dirumuskan)
  Rugi:      admin membaca rekap pembatalan untuk angka yang seharusnya sebaris
```

## Enam menu Orcha jadi tiga — Pembatalan & Titipan, Calon Pelanggan — 27 Des 2026

Kelompok **Pemesanan** di bilah samping tinggal tiga baris:

```
PEMESANAN
 ├ Pesanan Masuk          → Pendaftaran Trip · Sewa Kendaraan · Bukti Pembayaran
 ├ Pembatalan & Titipan   → Pengajuan Pembatalan · Titipan Saldo
 └ Calon Pelanggan        → Pesan Kontak · Daftar Tunggu · Find Your Journey
```

Pola yang ditiru persis dari Pesanan Masuk (7 Des): **halamannya TETAP lima**,
lengkap dengan saringan khas masing-masing, dan tidak ada komponen yang
disarangkan. Yang disatukan pintunya; perpindahannya lewat bilah tab di kepala
tiap layar, dengan `wire:navigate`, jadi rasanya tetap seperti tab. Rutenya
tidak satu pun berubah — tautan lama, bookmark, dan jalur dari dasbor tetap
hidup.

### Kenapa DUA menu, bukan satu

Keempat daftar yang ditanyakan tidak menjawab satu pertanyaan yang sama.
Pembatalan dan Titipan Saldo soal **uang yang ada di kas kami tetapi bukan
pendapatan kami** — dan di situlah sebagian besar titipan lahir: dana
pembatalan yang dipilih disimpan, dan kelebihan bayar saat rombongan pindah
paket. Pesan Kontak, Daftar Tunggu, dan Find Your Journey soal **orang yang
belum jadi pesanan**: tidak ada kode, tidak ada uang, tidak ada jadwal, dan
semuanya berakhir sama — seseorang mengangkat telepon.

Satu menu berisi kelima-limanya akan menyatukan dua pekerjaan yang dikerjakan
orang berbeda pada jam berbeda, dan angka penandanya jadi satu bilangan yang
tidak memberi tahu apa pun.

Find Your Journey ikut ditarik ke dalam Calon Pelanggan walaupun tidak
disebutkan: ia tetangga Daftar Tunggu sejak awal, dan meninggalkannya berdiri
sendiri berarti kelompok "calon pelanggan" yang isinya dua dari tiga.

### Yang dikerjakan

- `app/Support/PerhatianBertab.php` — dasar bersama: `perTab()`, `jumlah()`,
  `judul()`, `rangkai()`. `OrchaPemesananPerhatian` ikut diturunkan darinya;
  aritmatika yang sama berhenti disalin untuk ketiga kalinya.
- `OrchaUangKembaliPerhatian`, `OrchaCalonPerhatian` — dua penghitung baru.
- `partials/tab-fitur.blade.php` — bilah tab bersama, berparameter.
  `tab-pemesanan` jadi pembungkus tipis; `tab-uang-kembali` dan `tab-calon`
  baru. Gayanya pindah dari `.pm-tab` ke `.ft-tab`, dan
  `grid-template-columns: repeat(3, …)` jadi `repeat(var(--n), …)` — angka 3
  yang keras akan menyisakan satu kolom kosong pada bilah berdua tab.
- Bilah samping: enam butir jadi tiga, penandanya dirakit dari peta
  `rute menu → kelas penghitung` (satu baris per menu, bukan empat blok).

### "—", bukan "0", untuk tab yang memang tidak punya hitungan

Titipan Saldo dan Find Your Journey menggambar tanda hubung.

Titipan tidak pernah menunggu DIKERJAKAN: uangnya menunggu dipakai pelanggan,
dan yang memakainya bukan admin. Angka 0 yang menetap di kartunya terbaca
sebagai "tidak ada titipan" — kesimpulan yang salah, dan yang salah di sini
uang pelanggan yang masih kami pegang. Peserta kuis sama: tidak ada penanda
"sudah dihubungi" di mana pun untuk dihitung; saringan satu-satunya di layarnya
adalah gathering mana ia mengisi.

Terpotret dan diperbaiki dalam putaran yang sama: `is-nol` memucatkan angkanya
sampai `#cbd5e1` (1,6:1), dan untuk tanda hubung itu terlalu samar — terbaca
seperti kartu yang gagal memuat angkanya. Kelas `is-tanpa-angka` membawanya ke
`#94a3b8` (≈3,1:1): tetap jelas sekunder, tetapi terbaca sebagai sesuatu yang
memang ditulis di situ.

### Dua jebakan yang menggigit

1. **`&` keluar dari Blade sebagai `&amp;`.** Penjaga yang mencari
   `>Pembatalan & Titipan<` tidak akan pernah menemukannya, dan kegagalannya
   terbaca persis seperti menu yang hilang. Penjaganya memakai `e($judul)`.
2. **`expect(...)->toContain($jarum, 'pesan')` — lagi.** Argumen kedua adalah
   jarum KEDUA, bukan pesan kegagalan: kalimat "Menu … padam di …" ikut dicari
   di dalam markahnya, dan ujinya merah atas sesuatu yang sebenarnya benar.
   Kejadian kedua di repo ini; diganti `str_contains(...)->toBeTrue('pesan')`.

Satu penjaga lama ikut diperbaiki karena bisa LOLOS HAMPA: `menu Find Your
Journey ada di bilah samping` mencari namanya sebagai teks di berkas bilah
samping — dan namanya kini ada di sana sebagai KOMENTAR, jadi penjaganya tetap
hijau walaupun butirnya hilang sama sekali. Kini ia menuntut rute pengiringnya
dan kartu tabnya yang benar-benar tergambar.

### Terukur

- `OrchaMenuGabungTest` **6/6**; enam mutasi (rute pengiring dicabut, titipan
  diberi angka 0, bilah tab dicabut dari layarnya, menu lama dikembalikan,
  penanda `is-tanpa-angka` dicabut, FYJ dicabut dari rute pengiring) —
  **semuanya MERAH**.
- Penjaga lama yang tersentuh tetap hijau: `OrchaTabPemesananTest` 5/5,
  `OrchaMenuKelompokTest` 3/3, `OrchaPenandaDaftarTungguTest` 10/10,
  `OrchaFindYourJourneyTest`, `OrchaSaldoTest`.
- Tampilan: `menu-pembatalan`, `menu-titipan`, `menu-calon` × 390/768/1280 →
  **9 BERSIH, 0 TIDAK SAH**. PNG dilihat di 390 dan 1280; bilah tab, sidebar
  bertiga baris, dan tanda hubungnya diperiksa mata.
- pint PASS 1062 berkas; suite penuh **4364 lulus / 7 merah** (ketujuhnya
  `Auth\*`, patokan merah yang sudah ada sebelum sesi ini).

### Utang yang ditinggalkan

```
[RINGAN] Titipan Saldo tidak punya jalur /saldo/perhatian di Orcha
  Munculkan: OrchaUangKembaliPerhatian::perTab() — kartunya "—", bukan angka
  Terjadi:   admin tidak bisa tahu ada titipan menganggur tanpa membuka layarnya
  Seharusnya: jalur perhatian yang mengembalikan nominal & jumlah yang masih
             tersedia, lalu kartunya menyebut JUMLAH ORANG (bukan "pekerjaan")
  Rugi:      uang pelanggan menganggur lebih lama; bukan uang yang salah hitung
```

```
[RINGAN] peserta Find Your Journey tanpa penanda "sudah dihubungi"
  Munculkan: OrchaFyjList — saringannya cuma gathering, bukan status kontak
  Terjadi:   tidak ada yang bisa dihitung sebagai menunggu dihubungi
  Seharusnya: kolom status kontak di Orcha, seperti daftar tunggu punya
  Rugi:      calon pelanggan dari booth pameran bisa terlewat tanpa jejak
```

## Kartu "Pengembalian Dana": kendali bawaan peramban, dan dua lubang — 27 Des 2026

Dari tangkapan layar pemilik proyek. Ketiganya **LOLOS tujuh angka** — BERSIH
di 390/768/1280 sebelum diperbaiki — dan yang menemukannya mata, karena wadah
yang BERISI tetapi terlalu lapang bukan wadah kosong.

1. **`<input type="file">` apa adanya.** Tombol kelabu "Choose File" dengan
   "no file selected" di sebelahnya: satu-satunya kendali di kartu ini yang
   rupanya ditentukan peramban, satu-satunya yang berbahasa Inggris, dan
   satu-satunya yang tidak setinggi `.dsb-isian`. Diganti kotak unggah bersama
   (`partials/unggah-bukti`), yang sudah dipakai dua borang catat-pembayaran.
2. **Kolom tengah tanpa keterangan** sementara dua tetangganya punya dua baris
   — petak kosong selebar sepertiga kartu, tepat di tengah barisnya. Yang
   ditulis untuk menutupnya BUKAN basa-basi: tanggal keputusan dan tanggal
   uang berangkat sering berjarak berhari-hari, dan yang kedua itulah yang
   dipakai Orcha.
3. **Pita peringatan selebar kartu lalu tombol ±230px sendirian di bawahnya**,
   meninggalkan petak kosong ratusan piksel di kanan tombol, di dasar kartu.
   Keduanya kini satu `.pb-kaki`: `flex-wrap` + basis 320px, BUKAN media query
   — yang menentukan muat atau tidak lebar KARTUNYA, dan kartu ini duduk di
   lebar yang berbeda-beda.

### Permintaan susulan: keterangan di bawah medan jadi pil

Ketiga keterangan (dan "Catatan admin" di kartu tetangganya) memakai `.ob-ket`
— bentuk yang sudah disetujui di borang catat-pembayaran dan di Daftarkan
Rombongan. Tintanya `#475569` (6,3:1), bukan `--dsb-redup` yang hanya 4,05:1,
dan ini teks terkecil di kartunya. Pesan galatnya ikut jadi `.ob-galat`: baris
di bawah medan tidak boleh berganti RUPA tepat pada saat admin paling perlu
membacanya.

Satu penyesuaian yang lahir dari potretnya sendiri: `.ob-ket` apa adanya
(`width: fit-content`, tinggi mengikuti isi) membuat tiga pil berjajar
bergerigi di kanan dan menyisakan dua petak kosong di bawah pil kedua dan
ketiga. Raknya sudah `align-items: stretch`, jadi cukup pilnya ikut memakai
sisa tinggi petaknya (`.pb-medan-rak`).

### Satu cacat ditemukan penjaga, bukan mata

Partial unggah bersama membawa `.spinner-border` milik **Bootstrap**, dan
begitu kartu ini memakainya, pemintal Bootstrap ikut masuk ke layar yang
seluruhnya berkosakata `dsb-*` — ditangkap `OrchaDashboardTest` ("tombol
simpan tindak lanjut berganti pemintal"). Diganti `dsb-putar is-kecil` di
partialnya; ketiga layar pemakainya sudah memuat `dasbor-gaya`.

Partialnya juga diberi tiga parameter (`terima`, `sebutan`, `ajakan`) dengan
bawaan yang persis bentuk lamanya — di kartu ini PDF ikut diterima, dan kotak
yang berkata "Pilih gambar" sambil menerima PDF memberi tahu aturan yang bukan
aturannya.

### Dua penjaga yang LOLOS HAMPA di putaran mutasi, lalu diperketat

1. **Potongan "di dalam wadah" yang sebenarnya seluruh sisa kartu.**
   `substr($html, strpos($html, '<div class="pb-kaki">'))` memuat semua yang
   datang sesudahnya, jadi mutasi yang menutup wadahnya lebih awal tetap
   hijau. Diganti pemotong yang menghitung kedalaman `<div>` sampai berimbang.
2. **Galat yang tidak pernah ada untuk ditinggalkan.** `assertHasNoErrors`
   sesudah `buangBuktiKembali()` lulus atas keadaan yang memang bersih sejak
   awal — mencabut `resetValidation()` tetap hijau. Galatnya kini DIBUAT dulu
   (berkas .txt yang gagal `mimes`).

### Terukur

- `OrchaPengembalianRapiTest` **7/7**; tujuh mutasi (accept PDF dicabut,
  ajakan kembali ke bawaan, keterangan kolom tengah dicabut, wadah kaki
  tertutup lebih awal, `.pb-kaki` berhenti jadi baris yang berbagi,
  `resetValidation` dicabut, bawaan partial bergeser) — **semuanya MERAH**
  sesudah kedua penjaga di atas diperketat.
- Tampilan: `pengembalian-kosong`, `pengembalian-tercatat` × 390/768/1280 →
  **6 BERSIH, 0 TIDAK SAH**. PNG dilihat di 390, 768, dan 1280.
- pint PASS 1064 berkas; suite penuh **4372 lulus / 7 merah** (ketujuhnya
  `Auth\*`).

### Utang yang ditinggalkan

```
[RINGAN] bukti transfer wajib BERSYARAT tapi bintangnya tidak pernah muncul
  Munculkan: isi nominal di atas nol, lihat label "Bukti transfer"
  Terjadi:   tanpa bintang; wajibnya cuma disebut di pil keterangannya, dan
             penolakannya datang dari Orcha sesudah tombol ditekan
  Seharusnya: bintang muncul saat nominalnya di atas nol — syaratnya sudah
             diketahui di layar, tinggal dibacakan
  Rugi:      satu putaran bolak-balik ke server untuk aturan yang sudah
             diketahui sebelum tombolnya ditekan
```

## Kartu "Tindak Lanjut": lubang sepertiga kartu di dasar kolom kiri — 27 Des 2026

Dari tangkapan layar pemilik proyek, lanjutan dari kartu Pengembalian Dana di
atasnya. Keduanya **LOLOS tujuh angka** lagi.

1. **Dasar kolom kiri berakhir ±350px lebih awal daripada kolom kanan.** Kolom
   kanan memuat lima pil status, kotak catatan tiga baris, dan dua keterangan;
   kolom kiri cuma satu isian, satu keterangan, dan satu kotak. Raknya sudah
   `align-items: stretch`, jadi petaknya memang sudah sama tinggi — yang perlu
   cuma isinya ikut memakainya. Kotak "Dikembalikan ke pelanggan" yang
   memanjang, isinya ditengahkan tegak: label menempel atas dengan angka
   menggantung di bawahnya membuat kotak tinggi terbaca seperti kotak yang
   isinya kurang.
2. **Petak kosong di kanan tombol Simpan.** Pita kabar "Status Disetujui atau
   Dana dikirim ikut menandai pesanannya batal" turun menemaninya di
   `.pb-kaki` — bentuk yang sama dengan kaki kartu Pengembalian Dana. Ia
   melakukan dua hal yang merugikan di tempat lamanya: memanjangkan kolom
   kanan sehingga lubang nomor 1 makin lebar, dan menjauh dari tombol yang
   akibatnya ia terangkan. Yang dijelaskannya memang apa yang terjadi BEGITU
   tombol itu ditekan.
3. **"Usulan kebijakan: Rp … (…% dari total)" jadi pil `.ob-ket`** (permintaan
   yang sama dengan kartu di atasnya). Tintanya `#475569` (6,3:1), bukan
   `--dsb-redup` yang 4,05:1 — angka ini titik tolak keputusan uang, bukan
   hiasan. Di ≤575,98px tombol "Pakai usulan" jadi selebar kolomnya: pil di
   atasnya sudah penuh, dan tombol seukuran isinya meninggalkan petak kosong
   ±190px di kanannya.

### Satu mutasi yang menipu DUA KALI

Mutasi "kabarnya naik lagi ke kolom kanan" dibuat dua kali dengan cara yang
tidak benar-benar memindahkannya — pertama menambahkan `d-none`, lalu
mengganti tag pembukanya dengan `<div hidden>` — dan penjaganya LOLOS kedua
kali, dengan benar: teksnya masih ada di dalam kakinya. Yang membuktikan
penjaganya bukan mutasi yang membuat elemennya tak terlihat, melainkan yang
MENCABUT bloknya. Pelajarannya untuk putaran mutasi berikutnya: menyembunyikan
sesuatu bukan memindahkannya, dan penjaga yang memeriksa STRUKTUR hanya bisa
dibuktikan oleh mutasi yang mengubah struktur.

### Terukur

- `OrchaPengembalianRapiTest` **10/10**; dua belas mutasi — **semuanya MERAH**
  (tiga jangkarnya basi/ganda lebih dulu dan harus diperbaiki, lihat di atas).
- Tampilan: `pengembalian-kosong`, `pengembalian-tercatat` × 390/768/1280 →
  **BERSIH, 0 TIDAK SAH**. PNG dilihat di ketiga lebar; kedua kolom kini
  berakhir di garis yang sama.
- pint PASS 1064 berkas; suite penuh **4375 lulus / 7 merah** (`Auth\*`).

## "Dikembalikan" punya tiga arti di tiga layar — kosakata ditegaskan — 27 Des 2026

Pertanyaan pemilik proyek: *"apa bedanya card pengembalian dana sama tindak lanjut?"*
Jawabannya ada, tapi tidak terbaca dari layarnya: **dua angka rupiah yang berbeda arti
memakai nama yang nyaris sama**, dan yang membedakannya cuma judul kartu di atasnya.

| Angka | Kartunya | Artinya | Nama lamanya |
|---|---|---|---|
| Hasil hitungan kebijakan | Perhitungan / Tindak Lanjut | **belum tentu** sudah keluar dari rekening | `Dikembalikan` |
| Yang benar-benar ditransfer | Pengembalian Dana | sudah keluar, ada tanggal + buktinya | `Nominal yang ditransfer` |

Kata "Dikembalikan" berbentuk LAMPAU — ia membaca seolah uangnya sudah kembali, padahal
di kartu itu ia baru sebuah hitungan. Admin yang membacanya sambil lalu bisa menutup
pengajuan tanpa pernah mentransfer apa pun, dan pelanggan menagih untuk kedua kalinya.

### Yang diganti

| Berkas | Lama | Baru |
|---|---|---|
| `pembatalan/detail.blade.php` sel `pb-ringkas` | Dikembalikan | **Seharusnya kembali** |
| `pembatalan/detail.blade.php` kotak Tindak Lanjut | Dikembalikan ke pelanggan | **Seharusnya kembali** |
| `pembatalan/detail.blade.php` label isian | Nominal yang ditransfer | **Yang sudah ditransfer** |
| `pembatalan/detail.blade.php` jejak | Nominal ditransfer | **Sudah ditransfer** |
| `pendaftaran/detail.blade.php` medan perkiraan | Dikembalikan | **Seharusnya kembali** |

Perubahan TEKS saja. Perhitungannya, nama properti Livewire, kolom basis data, dan apa
yang dikirim ke Orcha tidak disentuh satu pun.

### Dua tempat yang SENGAJA tidak ikut diganti

1. **Pesan WhatsApp ke pelanggan** (`OrchaPembatalanDetail::pesanWa()`) tetap
   `Dikembalikan: *…*`. Yang membacanya pelanggan, bukan admin; bagi pelanggan "seharusnya
   kembali" terdengar seperti janji yang digantung. Kebingungannya ada di kepala admin,
   jadi perbaikannya juga di layar admin.
2. **`partials/uang-masuk.blade.php`** tetap "Dikembalikan ke pelanggan". Di sana artinya
   memang uang yang SUNGGUH sudah kembali — kata lampaunya tepat. Dijaga
   `OrchaUangMasukSewaTest`.

Pelajaran yang dicatat: satu kata yang sama di tiga layar bisa berarti tiga hal, dan
menyeragamkannya buta justru merusak dua layar yang sudah benar. Yang menentukan bukan
katanya, melainkan SIAPA yang membaca dan uangnya sudah keluar atau belum.

### Terukur

- `OrchaPengembalianRapiTest` **13/13** (tiga uji kosakata baru, termasuk satu yang
  menuntut pesan WhatsApp TIDAK ikut berubah).
- Enam belas mutasi — **semuanya MERAH**, termasuk empat mutasi kosakata baru.
- `--filter='OrchaDashboardTest|OrchaPengembalianRapiTest|OrchaUangMasukSewaTest|OrchaKelebihanBayar'`
  → **298 lulus**.
- Tampilan: `pengembalian-kosong` × 390/768/1280 → **BERSIH, 0 TIDAK SAH**; potongan
  1280px dilihat mata — label barunya terbaca utuh, tidak terpotong.
- pint PASS 1064 berkas; suite penuh **4378 lulus / 7 merah** (`Auth\*`, patokan lama).

## Lima pil "Status pengajuan" jatuh 4 + 1 — lubang tiga perempat kartu — 27 Des 2026

Laporan pemilik proyek, dengan tangkapan: *"masih ada space kosong"*. Pilihan statusnya
memakai `flex-wrap`, jadi kelima pil jatuh **empat di baris pertama, satu di baris kedua**,
dan sisa baris kedua kosong selebar tiga perempat kartu.

Tujuh angka melaporkan **BERSIH** untuk keadaan itu — `wadahKosong` hanya memeriksa wadah
yang benar-benar kosong, dan lubang ini bukan wadah, melainkan sisa baris. Yang
menemukannya mata pemilik proyek. Itu kelima kalinya di repo ini.

### Yang dipakai sekarang: kisi, dan lebar kolomnya diukur per breakpoint

`flex-wrap` tidak bisa memerintahkan baris terakhir mengisi dirinya; kisi bisa. Lima bukan
kelipatan apa pun yang rapi, jadi baris terakhir harus DILEBARKAN, bukan dibiarkan.

| Lebar layar | Isi kolomnya | Susunan | Lebar tiap pil |
|---|---|---|---|
| ≤575,98px | ±350px | satu per baris | penuh |
| 576–991,98px | ±540–1150px | 3 + 2 (kisi 6 kolom: pil 1–3 span 2, pil 4–5 span 3) | 174–375px |
| 992–1199,98px | ±930–1150px (`.k-7` jadi span 12) | 5 sebaris | 180–220px |
| ≥1200px | **±480px** (`.k-7` kembali 7/12) | 2 + 2 + 1 penuh | ±235px |

Angka yang menentukan: label terpanjang **"Sedang Diproses" butuh ±168px** termasuk ikon dan
padding. Tiga sebaris di kolom 480px cuma memberi 154px — dan itulah yang terjadi pada
percobaan pertama: labelnya pecah dua baris, tinggi pil dalam satu baris jadi tidak sama.
Ketujuh angka tetap BERSIH untuk itu juga; yang menangkapnya PNG 1280px yang dilihat mata.

Dua hal kecil yang ikut menentukan:

- `.pb-pil span` diberi `width: 100%; height: 100%`. Tanpa itu selnya memang penuh tetapi
  yang TERLIHAT tetap pil selebar teksnya — lubang yang sama, cuma berpindah ke dalam sel.
- Aturan pelebaran dikunci `:nth-child(4):nth-last-child(2)` / `:nth-child(5):nth-last-child(1)`,
  jadi hanya menyala saat pilihannya memang LIMA. Daftar status datang dari Orcha dan
  jumlahnya bisa berubah; dengan penanda ganda itu, daftar berjumlah lain jatuh kembali ke
  tiga-sebaris yang rata, bukan ke tata letak timpang.

### Pelajaran alat yang baru

**Menghitung anaknya tidak membuktikan mereka anak LANGSUNG.** Mutasi yang menyisipkan satu
`<div>` pembungkus di dalam wadah LOLOS penjaga pertama: jumlah pilnya tetap lima, padahal
`nth-child` sudah tidak pernah cocok lagi dan tata letaknya kembali timpang tanpa satu pun
aturan CSS berubah. Penjaganya kini juga menuntut potongan wadah itu tidak memuat `<div>`
selain pembukanya sendiri.

Dan satu lagi pada fikstur: pratinjau sempat memakai label **"Diproses"**, sementara Orcha
memulangkan **"Sedang Diproses"**. Selisih tujuh huruf itu persis yang menentukan muat
tidaknya kelima pil sebaris — memendekkannya di pratinjau berarti yang diukur bukan yang
dilihat admin. Fikstur pratinjau sekarang memakai label apa adanya.

### Terukur

- `OrchaPengembalianRapiTest` **14/14**; enam mutasi pada penjaga barunya — **semuanya MERAH**
  (satu di antaranya lolos lebih dulu, lihat di atas).
- Tampilan: `pengembalian-kosong` dan `pengembalian-tercatat` × **390/768/1024/1280/1440** →
  **sepuluh BERSIH, 0 TIDAK SAH**. Keempat regimenya dilihat mata pada PNG: tidak ada baris
  yang menyisakan ruang, dan tidak ada label yang pecah dua baris.

## Pembatalan: tiga cacat yang DIBUKTIKAN, dan fitur yang hilang — 27 Des 2026

Audit sefitur penuh atas Pembatalan, kedua sisi. Yang membedakan putaran ini dari putaran
tampilan sebelumnya: **tiga cacatnya menyentuh UANG dan data pesanan**, dan ketiganya
dibuktikan lebih dulu lewat berkas uji sementara (`ZzBuktiAuditSementaraTest`, sudah dihapus
sesudah tiap buktinya dipindah jadi uji tetap) — bukan dibaca dari kode lalu diduga.

### Yang dibuktikan

```
[BERAT] PerkiraanPotongan::untuk() — pembatalan SEBAGIAN dihitung sebagai pembatalan penuh
  Munculkan: pesanan 5 peserta, dibayar Rp 5.000.000, diajukan batal untuk 2 orang
  Terjadi:   usulan kembali Rp 5.000.000 — seluruh uang rombongan
  Seharusnya: bagian 2 orang = Rp 2.000.000; Rp 3.000.000 tetap jadi tagihan 3 yang berangkat
  Rugi:      uang. Admin yang memercayai angkanya mengirim 2,5× dari yang seharusnya.

[BERAT] SelaraskanPembatalan — menyetujui batal sebagian menandai SELURUH pesanan 'batal'
  Munculkan: setujui pengajuan 2 dari 5 peserta
  Terjadi:   status pesanan jadi 'batal', jumlah_peserta tetap 5
  Seharusnya: pesanan tetap berjalan; hanya bukti bayar yang menunggu ditandai
  Rugi:      data. Tiga orang yang tetap berangkat hilang dari daftar keberangkatan.

[SEDANG] PembatalanController::ubahStatus() — status bisa MUNDUR dari 'dana_dikirim'
  Munculkan: catat pengembalian, lalu PATCH status ke 'ditolak'
  Terjadi:   200. Pesanan hidup lagi jadi 'baru', nominal transfer tetap tercatat
  Seharusnya: 422 — uang yang sudah keluar tidak bisa ditarik lewat tombol status
  Rugi:      uang & data. Pengembalian tercatat menggantung tanpa pengajuan yang mengakuinya.

[SEDANG] jejak audit 'ubah status pembatalan' disimpan dengan kode = NULL
  Munculkan: GET /jejak-audit?kode=OT-1608-FXYK sesudah dua kali ubah status
  Terjadi:   0 baris
  Seharusnya: jejaknya tersaring tepat pada kode pendaftarannya
  Rugi:      alur. Pertanyaan "siapa yang menyetujui ini" tidak terjawab di layarnya sendiri.
```

### Yang dikerjakan — Orcha (`8843582`, `201d679`, `2a147be`)

- `PerkiraanPotongan::untuk($pesanan, $potonganDitetapkan, $jumlahDibatalkan)` menghitung
  prorata: `bagian`, `sisa_tagihan`, dan **`dapat_dikembalikan`** (= dibayar − sisa tagihan).
  Potongan dan kembalian sama-sama dibatasi oleh angka itu, bukan oleh total yang dibayar.
- `Pembatalan::sebagian()`; `SelaraskanPembatalan` tidak lagi membatalkan pesanan untuk
  pengajuan sebagian — hanya `tandaiBuktiMenunggu()`, dengan teks penanda yang berbeda.
- `ubahStatus()`: pagar mundur dari `dana_dikirim` (422), dan `catat()` akhirnya mengisi
  kunci `'kode'` — itu yang membuat jejaknya tersaring.
- Saringan `jenis` + `dari`/`sampai`, dan `GET /pembatalan/ringkasan`: menunggu diputuskan,
  sudah dijanjikan belum dikirim (jumlah + **nominal**), dikirim bulan ini.
- `KabarPembatalan`: pemohon dikabari saat diputuskan dan saat dananya benar-benar dikirim.
  Penolakan sengaja TIDAK menyebut angka.

### Yang dikerjakan — lemon

- Layar detail: pita `is-sebagian` di kartu Perhitungan, baris **Peserta** ("2 dari 5 orang
  dibatalkan"), kalimat dasar perhitungan yang bercabang, dan peringatan "belum tercatat
  batal" yang tidak lagi muncul untuk pengajuan sebagian.
- `kembaliSekarang()` berbasis `dapat_dikembalikan` — termasuk `data-dibayar` yang dipakai
  hitungan JS di halaman. Ini yang ditangkap uji titipan saldo: Rp 5.000.000 vs Rp 2.000.000.
- Pil status **terkunci** (gembok + `disabled` + keterangan pembaca layar) untuk status yang
  ditolak server. Dialognya bukan pengamannya; pagarnya tetap di Orcha.
- Bukti transfer pengembalian bisa DILIHAT: gambar jadi pratinjau dalam halaman, PDF dibuka
  di tab baru. Sebelumnya tercatat tapi tidak pernah bisa dibuka dari layarnya.
- Blok **Titipkan saldonya** — pelanggan yang memilih uangnya disimpan untuk pesanan
  berikutnya, tanpa menaikkan status jadi Dana Dikirim.
- Kartu **Riwayat Keputusan** di dasar halaman, memakai partial bersama
  `orcha/partials/kartu-riwayat.blade.php` yang diekstrak dari detail pendaftaran — satu
  markup, dua layar, bukan dua salinan yang pelan-pelan berbeda.
- Layar daftar: tiga kartu angka (dari `/pembatalan/ringkasan`), saringan **jenis pesanan**
  dan **rentang tanggal**.

### Dua keputusan yang sengaja diambil

1. **Jumlah peserta pesanan TIDAK dikecilkan otomatis** oleh pembatalan sebagian. Angka itu
   menyentuh kuota paket, baris peserta, riwayat kesehatan, dan RAB sekaligus; menguranginya
   diam-diam dari layar pembatalan berarti empat layar lain berubah tanpa ada yang menekan
   apa pun di sana. Layarnya menyuruh admin menyesuaikannya di layar pesanan, dengan angka
   yang sudah dihitungkan.
2. **Teks WhatsApp tidak diganti.** Surel baru (`KabarPembatalan`) bersifat menambah; alur
   kirim WhatsApp yang sudah dipakai panitia tidak disentuh.

### Pelajaran alat yang baru

- **`update(['created_at' => …])` DIBUANG diam-diam** karena bukan `$fillable`. Fikstur yang
  mengatur urutan waktu jejak audit tampak jalan dan ternyata tidak mengubah apa pun →
  `forceFill([...])->save()`.
- **`Mail::assertSent()` tidak bisa dipakai menuntut NOL surat** — ia gagal sendiri ketika
  tidak ada surat sama sekali, jadi ujinya merah karena alasan yang salah. Untuk menuntut
  nol: `Mail::sent(...)->filter(...)->count()`.
- **Argumen `@foreach` yang panjang dan berkurung dalam membuat pencocok kurung Blade
  MENYERAH TANPA GALAT.** Direktifnya tidak dikompilasi dan tergambar apa adanya sebagai
  teks; gejalanya "unexpected endforeach" ratusan baris di bawahnya. Pindahkan arraynya ke
  blok `@php` lebih dulu.
- **`bersihkanSaringan()`/`adaSaringan()` datang dari trait `MemanggilOrcha`, bukan kelas
  induk** — `parent::bersihkanSaringan()` tidak akan menemukannya. Tulis utuh.
- **Jarum uji tidak boleh melintasi lipatan baris Blade.** Terjadi dua kali lagi di putaran
  ini; keduanya dipendekkan sampai muat satu baris sumber.

### Terukur

- Orcha: `pint` PASS; suite **2621 lulus / 0 merah** (2605 sebelum putaran ini).
- lemon: `pint` PASS 1068 berkas; suite **4408 lulus / 7 merah** — ketujuhnya `Tests\Feature\Auth\*`
  yang sudah merah sebelum putaran ini (`users.role_id` NOT NULL), dipastikan terpisah lewat
  `--filter='Tests\\Feature\\Auth'`.
- `OrchaPembatalanSebagianTest` **18/18** (baru); `OrchaPengembalianRapiTest` 14/14.
- Tampilan: `pembatalan-sebagian` dan `pembatalan-daftar` × **390/768/1024/1280** →
  **delapan BERSIH, 0 TIDAK SAH**, lalu `pembatalan-daftar` diukur ulang 4× BERSIH sesudah
  kisi saringannya diperbaiki. PNG-nya dilihat mata di 390, 768, dan 1280.

### Yang TIDAK dikerjakan sekarang

```
[RINGAN] layar detail pembatalan terlalu panjang di ponsel
  Munculkan: pratinjau pembatalan-sebagian di 390px
  Terjadi:   5.067px — tujuh kartu berderet, tanpa jalan pintas ke Tindak Lanjut
  Seharusnya: ada jalan langsung ke keputusannya tanpa menggulir enam kartu
  Rugi:      tampilan. Admin yang hanya mau memutuskan tetap harus melewati semuanya.
```

Lubang kecil yang ikut terlihat dan sengaja dibiarkan: kartu **Rekening Pengembalian** di
1280px menyisakan ±65px di dasarnya karena kolom kiri lebih tinggi — itu peregangan kisi
biasa, bukan lubang sepertiga kartu seperti pada Tindak Lanjut, dan ketujuh angka bersih.

## Unggah berkas: persen, perkiraan waktu, sambung yang putus — global — 27 Des 2026

Permintaan pemilik proyek, lima butir sekaligus, dengan satu kalimat penutup yang menentukan
bentuknya: *"buat untuk versi global dan simpan aturan ini supaya saya tidak perlu mengulang
kembali tetapi langsung di terapkan."* Lalu, beberapa menit kemudian: *"terapkan dulu di
pembatalan di orcha"* — jadi mesinnya dibangun global, yang DIPASANG baru satu layar.

Yang diminta:

1. persen + bilah kemajuan + perkiraan waktu — supaya tahu ditunggu atau ditinggal;
2. tombol simpan berubah jadi pemintal saat ditekan;
3. putus di tengah TIDAK mengulang dari nol — "coba lagi" di tempat;
4. sesudah selesai: rupa berkasnya, nama, jenis, ukuran, status terverifikasi;
5. banyak berkas sekaligus, masing-masing dengan angka dan "coba lagi" sendiri.

Lalu satu koreksi di tengah jalan: *"untuk tumbnail nya jangan hanya tulisan png, jpg dll.
tetapi tampilan gambar atau file nya."*

### Kenapa butuh mesin baru, bukan menambal yang ada

Pengunggah bawaan Livewire mengirim satu berkas dalam SATU permintaan POST. Butir 3 mustahil
di atas bentuk itu: tidak ada yang bisa disambung dari satu permintaan yang gagal. Jadi
dibuat jalur berpotongan sendiri — lima pintu di `UnggahPotonganController`, potongan
disimpan di cakram, dan "coba lagi" bertanya dulu *sudah sampai byte ke berapa*.

Yang SENGAJA tidak berubah: sisi PHP tiap komponen. Hasil akhirnya ditaruh di folder
sementara Livewire dengan penamaan Livewire, lalu `_finishUpload` dipanggil — jadi 47
komponen ber-`WithFileUploads` tetap menerima berkas sementara biasa. Tidak ada validasi,
`->store()`, atau aturan `image` yang perlu disentuh.

Peristiwa `livewire-upload-start`/`-progress`/`-finish` tetap dilempar dengan bentuk yang
sama persis, jadi seluruh `wire:loading wire:target="…"` yang sudah ada tetap bekerja.

### Empat jebakan yang menggigit saat mengerjakannya

1. **Tag komponen yang disebut di dalam komentar JAVASCRIPT ikut dikompilasi.** Blade tidak
   tahu apa itu komentar JS; tag yang tidak pernah ditutup membuat SELURUH berkas gagal
   dikompilasi dengan galat yang menunjuk baris terakhir. Hanya komentar Blade yang aman,
   karena dibuang lebih dulu.
2. **Penangkap `change` pada elemen SASARAN tidak dijamin mendahului Livewire.** Di fase
   target, urutan capture dan bubble mengikuti urutan PEMASANGAN. Siapa yang menang
   tergantung kapan komponennya dinyalakan — dan kalau Livewire menang, berkasnya terkirim
   DUA KALI. Penangkapnya dipindah ke `document`, fase capture.
3. **Tanda kurang-dari telanjang di dalam skrip membutakan penjaga di layar lain.**
   `strip_tags()` mengira ada tag yang dibuka lalu menelan segalanya sampai tanda
   lebih-besar berikutnya. Gejalanya di tempat yang sama sekali tidak terduga: satu uji lama
   melaporkan sebuah nominal "tidak ada di halaman" padahal nominalnya tergambar jelas —
   `assertSeeText` memakai `strip_tags`, dan sisa halaman sudah tertelan sejak perulangan
   pertama di tabel CRC. Dua kejadian LAMA dari cacat yang sama ikut ditemukan dan
   dibetulkan: `pembatalan/detail.blade.php` dan `orcha/partials/skrip.blade.php`. Sekarang
   ada penjaganya.
4. **Petak kartu dirancang untuk lebar penuh, padahal berdiri di kolom sepertiga.** Pada
   monitor 1280px kartunya cuma ±270px: nama berkas tergencet jadi "Bukti …", dan di kartu
   gagal hilang sama sekali. Ketujuh angka BERSIH untuk itu; yang menangkapnya PNG yang
   dilihat mata. Diperbaiki dengan `container-type: inline-size` — lebar kartunya ditentukan
   kolomnya, bukan layar, jadi media query akan memakai tata letak lapang persis di tempat
   yang paling sempit.

### Thumbnail: rupa berkasnya, dan satu perburuan empat jam

Gambar digambar dari berkas yang sudah di tangan peramban — tanpa permintaan tambahan, jalan
untuk pelanggan yang tidak login, dan sudah tampak SEBELUM satu byte pun terkirim. PDF
digambar halaman pertamanya oleh pembaca PDF bawaan peramban: tidak ada pustaka yang
diunduh, tidak ada layanan luar. Sisanya — docx, xlsx, zip — memakai ikon jenis.

Petak PDF-nya sempat HITAM, dan sebabnya dicari dengan membandingkan satu per satu di
halaman yang sama, bukan dikira:

- bukan ukuran bantalan berkasnya (413 B sampai 7 MB semuanya tergambar);
- bukan `container-type`, bukan `overflow:hidden`, bukan `border-radius`, bukan grid —
  kotak tiruan dengan gaya yang persis sama tergambar baik-baik saja;
- bukan `transform: scale()`;
- **bukan apa-apa.** Pembaca PDF tidak melukis di bawah lipatan, dan `captureBeyondViewport`
  tidak merasterkannya. Mengukur dengan viewport 3600px — tanpa mengubah satu baris pun —
  membuat halaman pertamanya tergambar utuh di petak 56px.

Satu hal yang MEMANG harus diubah ikut ketemu dalam perburuan itu: bingkainya 320×415, bukan
224×291. Pembaca PDF menolak melukis di bawah ukuran tertentu.

### Yang dipasang sekarang, dan yang belum

Dipasang: **medan "Bukti transfer" di layar Pembatalan**. Belum dipasang: 46 komponen
ber-`WithFileUploads` lainnya. Menggantinya cuma mengganti satu blok Blade per medan —
sisi PHP-nya tidak disentuh — tetapi tiap layar tetap perlu dilihat matanya sekali.

Aturannya disimpan di `.claude/skills/phoenix-digital/SKILL.md` supaya tidak perlu diminta
lagi, lengkap dengan daftar "yang tidak boleh diubah tanpa membaca alasannya".

### Terukur

- `UnggahPotonganTest` **13/13** (baru), `UnggahGlobalTest` **13/13** (baru).
- **Delapan mutasi, delapan MERAH** — termasuk yang paling penting: id unggahan dibuang saat
  gagal (coba-lagi diam-diam mengulang dari nol), CRC selalu dianggap cocok, potongan tidak
  nyambung diterima apa adanya, dan id tidak dicocokkan ke sesi.
  Satu di antaranya LOLOS lebih dulu: mutasi yang mematikan `e.stopPropagation()` jadi
  komentar — penjaganya mencari tulisannya, dan komentar ikut terkirim ke peramban.
  Penjaganya kini menuntut PERNYATAAN, bukan teks.
- CRC32 JavaScript diadu dengan `hash('crc32b')` PHP atas empat contoh, sekali jalan maupun
  berpotongan tujuh byte: **keempatnya identik**. Kalau menyimpang, SETIAP unggahan ditandai
  belum terverifikasi dan tandanya berhenti dipercaya.
- `pint` PASS 1073 berkas.
- Suite: **4439 lulus / 7 merah**, ketujuhnya `Tests\Feature\Auth\*` yang sudah merah
  sebelumnya. Dua uji lain — `KopPdfBerulangTest` dan `PesanPelangganTest` — sempat merah
  masing-masing sekali lalu hijau lagi; tiga kali menjalankan suite atas kode yang SAMA
  memberi tiga himpunan merah yang berbeda, dan keduanya hijau saat dijalankan sendirian.
  Keduanya tidak menyentuh apa pun yang diubah di sini.
  ```
  [RINGAN] KopPdfBerulangTest + PesanPelangganTest — merah bergantian, tidak tetap
    Munculkan: php artisan test (seluruhnya), tiga kali berturut-turut
    Terjadi:   run 1 KopPdf merah, run 2 PesanPelanggan merah, run 3 keduanya hijau
    Seharusnya: hasil uji tidak bergantung pada urutan jalannya
    Rugi:      alur. Suite yang kadang merah mengajari orang mengabaikan merah.
  ```
- Tampilan: `unggah-kartu` (tiga keadaan kartu sekaligus) dan `pembatalan-sebagian` ×
  **390/768/1280** → **enam BERSIH, 0 TIDAK SAH**, dan PNG 1280 dilihat mata.

### Cacat yang lolos dari tiga belas penjaga: `$wire` — 27 Des 2026

Dilaporkan pemilik proyek beberapa menit sesudah kotak unggahnya didorong ke `main`:

```
[BERAT] resources/views/partials/alat-unggah.blade.php — hasil Livewire.find() diperlakukan
        seolah komponen, jadi server diminta menjalankan metode bernama "$wire"
  Munculkan: unggah bukti transfer di /admin/orcha/pembatalan/{id}, tunggu sampai 100%
  Terjadi:   "Unable to call component method. Public method [$wire] not found on component"
             — berkasnya SUDAH utuh di server, tapi Livewire tidak pernah diberi tahu, jadi
             properti $buktiKembali tetap kosong dan buktinya tidak tersimpan
  Seharusnya: wire.$call('_finishUpload', …) langsung di atas hasil find()
  Rugi:      data hilang. Bukti transfer yang sudah terkirim utuh tidak sampai ke pesanannya.
```

`Livewire.find(id)` memulangkan `component.$wire` — sebuah **proxy**. Proxy itu mengubah
setiap properti yang tidak dikenalnya menjadi pemanggil metode di server. Jadi mengambil
properti `$wire` dari hasilnya lalu memanggil `call` di atasnya tidak melempar galat
JavaScript apa pun: ia dengan patuh meminta server menjalankan metode bernama `$wire`.

**Yang membuat ini perlu dicatat bukan cacatnya, melainkan apa saja yang MELEWATKANNYA:**

- tiga belas penjaga di `UnggahGlobalTest` — semuanya hijau;
- dua tangkapan layar `unggah-kartu` di tiga lebar — enam BERSIH;
- kartunya sendiri melaporkan "selesai / 100% / Terverifikasi" — dan itu BENAR, sisi
  peramban memang selesai; yang gagal serah-terimanya.

Penjaga yang mencocokkan TEKS di dalam skrip tidak bisa menangkap cacat PERILAKU. Karena itu
dibuat `tests/browser/periksa-unggah.js`: probe yang menaruh `File` sungguhan lewat
`DataTransfer`, melepas `change`, menyadap `window.fetch`, dan melaporkan metode Livewire apa
yang benar-benar diminta. Dibuktikan dua arah — sebelum perbaikan `metodeLivewire: ["$wire"]`,
sesudahnya `["_finishUpload"]`, dan saat dimutasi balik ia merah lagi sementara kartunya tetap
"selesai/100%/Terverifikasi".

Jebakan ketiga kalinya hari ini: penjaga barunya sempat merah karena **komentar penjelas saya
sendiri** memuat pola terlarang itu apa adanya, dan komentar JS ikut terkirim ke peramban.
Komentarnya ditulis ulang tanpa pola itu, plus satu paragraf peringatan di tempatnya.

- Uji: `UnggahGlobalTest` **14 lulus** (52 assertion); suite penuh **4440 lulus**, 7 merah —
  hanya patokan lama `Auth\*` (`users.role_id` NOT NULL), tanpa flake kali ini.
- `pint` PASS 1073 berkas.

### Satu bilah tab, dua rupa: glif ikon melorot di layar yang tidak memuat dasbor-gaya — 27 Des 2026

```
[RINGAN] resources/views/livewire/pages/admin/partials/kartu-tab-gaya.blade.php — glif di
         dalam kotak ikon bilah tab duduk ~5px di bawah pusat kotaknya, tapi HANYA di
         sebagian layar
  Munculkan: buka /admin/orcha/saldo, bandingkan dengan /admin/orcha/pembatalan
  Terjadi:   ruang 16,5px di atas glif lawan 4,5px di bawah pada kotak 38px (terukur dari
             tangkapan layar pemilik proyek, 2x); di layar Pembatalan bilah yang SAMA lurus
  Seharusnya: satu bilah bersama tergambar sama di semua layar yang memakainya
  Rugi:      tampilan.
```

Sebabnya bukan ikonnya dan bukan bootstrap-icons. Repro terisolasi dengan
`bootstrap-icons.css` apa adanya justru **center** — yang menggeser adalah kerangka
template yang menyetel `.bi::before { vertical-align: sub }`.

Pembatalnya sudah lama ada di `dasbor-gaya.blade.php`, lengkap dengan komentar yang
menerangkan `sub` — tetapi berpagar `.dsb` dan `.bt-panel`. Layar yang tidak memuat lembar
itu mewarisi bentuk template apa adanya. Terukur lewat probe DOM pada dua pratinjau:

| | layar Pembatalan | layar Titipan Saldo |
|---|---|---|
| `<i>` | `display:flex`, `line-height:16.8px` | `display:block`, `line-height:25.2px` |
| `::before` | `vertical-align: baseline` | **`vertical-align: sub`** |

Aturannya dipindah ke lembar gaya BILAHNYA sendiri (`.pt-kartu-ikon i.bi`), yang di-include
dari `tab-fitur` — persis yang sudah diperingatkan di kepala berkas itu: *"Gayanya hidup di
partial bersama. Harus di-include dari SINI, bukan disandarkan pada layarnya."* Peringatan
itu ada, dan cacat ini tetap lolos karena yang disandarkan pada layar bukan lembar gayanya
melainkan satu aturan di dalamnya.

**Yang perlu dicatat soal cara menemukannya:** tujuh angka melaporkan BERSIH sebelum maupun
sesudah — glif yang melorot 5px di dalam kotaknya bukan gulir, bukan tumpang tindih, bukan
wadah kosong. Yang menangkapnya pengukuran TINTA pada PNG (`ruang atas` lawan `ruang bawah`
di dalam kotak ikon), bukan kotak elemennya: kotak `<i>`-nya sendiri melaporkan
`tengahGeser: 0` pada kedua layar, termasuk yang rusak.

- Sesudah: glif 1,5px (dari 5–6px) dari pusat kotak pada 1x — sisa itu lebar tinta glifnya
  sendiri, bukan tata letaknya.
- Penjaga baru di `OrchaMenuGabungTest`, **3 mutasi 3 merah** (aturan dicabut / pembatal
  vertical-align dicabut / `display:flex` jadi `inline`).
- Tampilan: `menu-pembatalan`, `menu-titipan`, `menu-calon` × **390/768/1280** → **sembilan
  BERSIH, 0 TIDAK SAH**.

### Titipan Saldo diporting ke bahasa rupa dasbor — dan tiga cacat diam yang ikut terangkat — 27 Des 2026

Diminta pemilik proyek dengan satu kalimat: *"perbaiki tampilan nya seperti pendaftaran
trip"*. Titipan tinggal sendirian di antara dua saudaranya — admin berpindah dari Pembatalan
yang sudah ber-`dsb-*` ke Titipan yang masih kartu Bootstrap putih bertabel bergaris, satu
bilah tab, dua bentuk, dan keduanya dikerjakan orang yang sama dalam satu duduk.

Yang dikerjakan: `dsb-hero` + tombol catat di kepala halaman, kartu keterangan ber-`dsb-kartu`,
tiga kartu angka (`sl-angka`, pola `pb-angka` milik Pembatalan), saringan `sl-saring` berkisi
enam kolom, tabel `dsb-tabel`, keadaan kosong `dsb-kosong`, dan jendela catat titipan dalam
kerangka `.ts-modal` + `dsb-jendela-*`.

**Tiga cacat yang DIAM, ketiganya ketemu saat mengerjakannya — bukan dilaporkan:**

```
[SEDANG] saldo/index.blade.php — jendela "Catat titipan" dirender tanpa gaya tirai sama sekali
  Munculkan: Livewire::test(OrchaSaldoList::class)->call('bukaTambah')->html()
  Terjadi:   markah 'orcha-tirai' ada; aturan '.orcha-tirai {' TIDAK pernah ikut terkirim —
             kelas itu cuma didefinisikan di lembar gaya layar Pelanggan. Jendelanya
             tergambar tanpa tirai, tanpa panel, tanpa posisi: blok menumpuk di dasar halaman
  Seharusnya: kerangka .ts-modal milik sistem desain, yang hidup di dasbor-gaya
  Rugi:      alur. Satu-satunya jalan mencatat titipan tangan praktis tidak bisa dipakai.
```

```
[SEDANG] saldo/index.blade.php — kartu ponsel digulung mendatar, separuh isinya di luar layar
  Munculkan: probe lebar baris pada pratinjau titipan-daftar di 390px
  Terjadi:   innerWidth 390, lebar barisnya 830. Barisnya memang sudah jadi kartu, tetapi
             tabelnya tetap 860px — nomor WhatsApp, "oleh siapa", alasan, dan tanggalnya
             semua duduk di luar layar
  Seharusnya: min-width dibatalkan di ≤767,98px, seperti .pb-tabel di layar Pembatalan
  Rugi:      data tak terbaca. Nomor WhatsApp itu KUNCI pemilik uangnya.
```

Sebabnya kekhususan: pagar `@media` tidak menambah kekhususan, jadi `.sl-tabel { min-width:
860px }` yang berdiri sesudah dasbor-gaya mengalahkan `.dsb-tabel { min-width: 0 }` yang ada
di dalam `@media (max-width: 767.98px)`. Pembatalan sudah menanganinya; Titipan belum pernah
punya tabel ber-dsb sebelum ini.

```
[RINGAN] saldo/index.blade.php — sel Aksi baris yang sudah terpakai benar-benar kosong
  Munculkan: lihat PNG 1280 pratinjau titipan-daftar
  Terjadi:   penandanya memakai .dsb-tabel-samar, yang display:none di ≥1200px DAN di ≤767px
             — ia salinan kolom untuk lebar menengah, bukan penanda sel kosong
  Seharusnya: penanda yang selalu tampil
  Rugi:      tampilan.
```

**Yang perlu dicatat soal alat ukurnya — ketiganya lolos dari tujuh angka:**

- Jendela tanpa gaya: tidak pernah terpotret, karena pratinjau lama tidak pernah membukanya.
- Kartu ponsel digulung mendatar: gulirannya ada DI DALAM `.dsb-tabel-bungkus`, satu-satunya
  tempat gulir mendatar memang dibolehkan. `gulirMendatar` benar-benar `tidak`.
- Sel Aksi kosong: `selKosong` menghitung sel yang ISINYA tidak ada. Di sini elemennya ada;
  yang tidak ada tampilannya.

Yang menangkap dua yang pertama: probe lebar baris dan render Livewire sungguhan. Yang
menangkap yang ketiga: melihat PNG-nya.

- Uji: 3 penjaga baru di `OrchaSaldoTest`, **3 mutasi 3 merah** (kembali ke `.orcha-tirai` /
  pembatal min-width dicabut / penanda jadi `.dsb-tabel-samar`). `OrchaSaldoTest` 18 lulus.
- Pratinjau baru `PratinjauTitipanSaldoTest`: `titipan-daftar`, `titipan-jendela`,
  `titipan-kosong`. Tangkapan jendelanya menyisipkan BLOK jendela saja ke halaman utuh —
  percobaan pertama menukar seluruh elemen akar komponen dan menggandakan skripnya
  ("Identifier 'pasangPenangan' has already been declared"), Livewire gagal memasang
  komponennya, dan ketujuh angka tetap nol. Yang menangkapnya penanda TIDAK SAH, bukan
  angkanya.
- Tampilan: empat tangkapan × **390/768/1280** → **dua belas BERSIH, 0 TIDAK SAH**, dan PNG
  1280 + 390 dilihat mata.
- Penjaga `glif ikon bilah tab…` yang dipasang beberapa jam sebelumnya PINDAH ke layar Daftar
  Tunggu: pagarnya sendiri yang memberi tahu bahwa Titipan tidak lagi bisa jadi layar
  buktinya begitu ia ikut memuat dasbor-gaya.

**Sisa yang BELUM dikerjakan:** `pesan/index.blade.php` (Pesan Kontak) masih kartu Bootstrap —
satu-satunya layar bertab yang tersisa.

## Bilah tab padam di SETIAP aksi Livewire — bukan cuma "Catat titipan" — 27 Des 2026

Dilaporkan sebagai *"ketika di klik catat titipan tabs nya jadi ga aktif"*. Tombolnya tidak
bersalah; yang salah penentuan tab aktif, dan cacatnya kena ke delapan tab di tiga bilah.

```
[SEDANG] resources/views/livewire/pages/admin/orcha/partials/tab-fitur.blade.php:37 —
         tab aktif ditentukan request()->routeIs(), yang palsu untuk SEMUA tab di dalam
         POST /livewire/update
  Munculkan: buka Titipan Saldo → klik "Catat titipan" (atau ketik satu huruf di kotak
             cari, atau pindah halaman) — uji TabFiturAktifTest, lewat endpoint sungguhan
  Terjadi:   bilahnya digambar ulang tanpa satu pun butir ber-is-aktif; tidak ada lagi
             penanda layar mana yang sedang dibuka sampai halaman dimuat ulang
  Seharusnya: tab yang sedang dibuka tetap menyala sesudah aksi apa pun
  Rugi:      tampilan + arah — orang kehilangan pegangan di bilah yang baru saja
             menggabungkan enam menu jadi tiga
```

**Kenapa `routeIs()` palsu di situ.** Permintaan Livewire tidak dilayani rute halamannya; ia
POST ke `/livewire/update`, jadi rute yang sedang cocok adalah rute Livewire — bukan
`admin.orcha.saldo`. Ini SATU SEBAB dengan dua hal yang sudah tercatat di repo ini: paginasi
yang `href`-nya dari `fullUrlWithQuery`, dan `NotifPoller` yang **sengaja dipisah dari bilah
samping** persis karena poll menghapus `.active/.open` (lihat skill `phoenix-digital`). Pola
yang sama, tempat ketiga.

**Perbaikannya** — `Livewire\Livewire::originalPath()`, yang membaca `memo.path` dari snapshot
saat permintaan Livewire dan `request()->path()` saat bukan, lalu dicocokkan sebagai JALUR:

```php
$ftJalurKini = '/'.trim(\Livewire\Livewire::originalPath(), '/');
$ftIniAktif = function (string $rute) use ($ftJalurKini): bool {
    $jalur = '/'.trim((string) parse_url(route($rute), PHP_URL_PATH), '/');
    return $ftJalurKini === $jalur || str_starts_with($ftJalurKini, $jalur.'/');
};
```

Dicocokkan lewat jalur, bukan nama rute, dan itu diperiksa — bukan diduga: seluruh rute
bernama di bawah kedelapan tab dibandingkan, dan satu-satunya yang berbeda hasilnya dari
`routeIs($rute.'.*')` adalah tiga rute UNDUHAN berjalur tanda hubung (`pendaftaran.manifes`,
`.manifes.excel`, `.rekap`), yang tidak pernah menggambar halaman. Awalannya WAJIB diikuti
`/` — tanpa itu `/admin/orcha/pendaftaran-manifes` ikut menyalakan tab Pendaftaran.

**Yang mahal di putaran ini: uji pertamanya BOHONG.** `Livewire::test()` memasang komponen di
URI sintetis `/livewire-unit-test-endpoint/xxxx` (`InitialRender::makeInitialRequest`), jadi
`memo.path` tidak pernah jalur rute sebenarnya — uji bukti yang ditulis dengan `Livewire::test()`
tetap HIJAU di atas kode yang rusak. Penggantinya menembak `/livewire/update` sungguhan dengan
snapshot yang diambil dari GET halaman aslinya. Dua jebakan di situ, keduanya 500: `wire:snapshot`
PERTAMA di halaman adalah `layout.sidebar`, bukan komponen halamannya (pilih lewat `memo.name`
dibanding `ComponentRegistry::getName($kelas)`), dan perubahan properti dikirim sebagai `updates`,
BUKAN `calls` dengan `$set`.

- Uji: `tests/Feature/TabFiturAktifTest.php` — 4 lulus, 21 assertion. Tiga memeriksa aksi
  sungguhan (klik `bukaTambah` di Titipan, mengetik di kotak cari, aksi di layar Pembatalan),
  satu memeriksa pencocokan jalurnya (halaman anak menyala, jalur bertanda hubung TIDAK).
- Mutasi: **3 dari 3 MERAH** (kembali ke `routeIs()` / `originalPath()` diganti
  `request()->path()` / awalan tanpa garis miring). Yang ketiga semula **LOLOS** dengan tiga
  penjaga pertama — uji keempat ditambahkan untuk menutupnya, lalu mutasinya diulang.
- `pint` PASS 1075 berkas. Suite penuh: 4447 lulus, 8 merah = 7 `Auth\*` (patokan lama,
  `users.role_id` NOT NULL) + `KopPdfBerulangTest` yang memang tidak stabil (hijau 6/6 saat
  dijalankan sendirian).

**Sisa yang BELUM dikerjakan:** bilah lain yang menentukan keadaannya dengan `routeIs()` —
`partials/app/sidebar` masih begitu, dan itulah sebabnya `NotifPoller` harus dipisah. Selama
sidebar tidak pernah ikut dipoll, cacatnya tidak muncul; kalau suatu hari ia jadi komponen
Livewire yang digambar ulang, pakai `originalPath()` yang sama.

---

## 28 Des 2026 — Titipan bisa dipakai untuk SEWA KENDARAAN, bukan cuma trip

Putaran ketiga dari "kerjakan semua" atas delapan kekurangan Titipan Saldo.

Sampai hari ini `PakaiSaldo` di Orcha cuma menerima `PendaftaranOpenTrip` — bukan karena ada
alasannya, melainkan karena itu satu-satunya jenis pesanan yang ada saat ia ditulis. Akibatnya
penyewa yang titipannya Rp 2 juta tetap harus membayar sewanya penuh sementara uangnya sendiri
menganggur di kas kami, dan satu-satunya jalan keluar yang tersedia bagi admin adalah
mentransfernya balik dulu lalu menerima transfer yang sama kembali.

**Orcha** — `PakaiSaldo::untuk()` dan `::ringkas()` kini menerima
`PendaftaranOpenTrip|PenyewaanKendaraan`; aturannya SATU, tidak disalin per jenis (uji ke-8
menegaskan itu: aturan yang disalin akan bercabang pada perubahan berikutnya). Rute baru
`POST /penyewaan/{penyewaan}/pakai-saldo`, dan `PenyewaanResource::show()` menambahkan
`saldo_pemesan` supaya layar tahu berapa yang muat HARI INI.

- Uji: `tests/Feature/PakaiTitipanSewaTest.php` — 8 lulus, 24 assertion.
- Suite penuh Orcha: **2646 lulus, 0 merah**. `pint` PASS.

**lemon** — tombol "Pakai titipan Rp …" di baris bayar layar detail sewa, `is-lembut`
(satu tindakan utama per layar; yang paling sering tetap mencatat uang yang baru masuk).

- Uji: `tests/Feature/OrchaPakaiTitipanSewaTest.php` — 6 lulus (5 penjaga + 1 penulis
  pratinjau).
- Tampilan: 390/768/1280 **tiga BERSIH, 0 TIDAK SAH**. PNG 390 dilihat: dua tombol 281×44
  seragam dan sejajar, ikon piggy-bank terbit benar (bukan glif kotak).
- Suite penuh lemon: 4466 lulus, 7 merah — **semuanya `Auth\*`**, patokan lama
  (`users.role_id` NOT NULL).

### Cacat yang DITEMUKAN dan diperbaiki di putaran ini

[SEDANG] penyewaan/detail.blade.php:2441 — tombolnya tidak pernah terbit
  Munculkan: `OrchaPakaiTitipanSewaTest` — ujinya merah pada percobaan pertama
  Terjadi:   ditulis `$penyewaan['saldo_pemesan'] ?? []`, padahal `render()` memberi `$sewa`.
             `?? []` MENELAN variabel yang tidak ada tanpa bersuara, jadi `$bisaTitipan`
             selalu 0 dan `@if`-nya tidak pernah benar
  Seharusnya: `$sewa['saldo_pemesan'] ?? []`
  Rugi:      fitur yang kelihatan sudah jadi tapi tidak ada tombolnya di layar

[RINGAN] tests/Feature/SuratTagihanSewaTest.php:214 (Orcha) — merah menurut JAM
  Munculkan: `php artisan test --filter=SuratTagihanSewaTest` pada pukul 00:21
  Terjadi:   sewa dipasang "besok jam 07:00"; batas DP 24 jam jatuh pukul 00:21 BESOK,
             yaitu SEBELUM unit diambil — jadi kodenya benar mencetak tanggal batas, dan
             ujinyalah yang salah. Merah setiap kali dijalankan antara 00:00 dan 07:00
  Seharusnya: jamnya dipatok (`travelTo`), bukan diambil dari jam dinding
  Rugi:      uji yang merah menurut jam berapa ia dijalankan mengajari orang mengabaikan merah
  Status:    SUDAH DIPERBAIKI di komit yang sama

### Pelajaran alat baru

43. **`?? []` menelan variabel yang tidak ada.** `$tidakAda['kunci'] ?? []` tidak melempar
    apa pun — ia memberi `[]`, dan `@if` di bawahnya diam-diam tidak pernah benar. Setelah
    menulis blok baru di Blade panjang, PERIKSA nama variabel yang diberikan `render()`;
    jangan menebak dari nama berkasnya.

### Masih BELUM dikerjakan dari delapan kekurangan Titipan Saldo

4. Titipan tidak bisa dikembalikan jadi uang (jalur refund).
5. Pelanggan tidak pernah dikabari punya titipan (WA/email saat dicatat & saat dipakai).
6. Tidak ada yang menengok titipan mengendap — `/saldo/perhatian`.
7. Titipan tidak bisa diubah.
8. Daftar titipan per-baris, bukan per-orang.

Dan: pintu semi-otomatis KETIGA (lencana titipan di daftar pesanan) belum ada —
`PakaiSaldo::ringkas()` baru dipanggil di halaman detail. Juga: `'refund'` di KEDUA pintu
kelebihan bayar tidak melahirkan catatan apa pun; uangnya cuma dinyatakan dikembalikan.

### `KopPdfBerulangTest` — lebih tajam daripada "tidak stabil"

Dijalankan empat kali berturut-turut hari ini: **merah, merah, hijau, hijau**. Yang merah
selalu tuntutan yang sama — `lembar-disposisi-pdf`, halaman 1 tidak menyebut "Halaman 1 dari
3". Jadi bukan acak merata: ia gagal pada jalankan PERTAMA sesudah suite penuh, lalu hijau.
Belum ditelusuri sampai sebabnya; dicatat di sini supaya yang berikutnya tidak mengulang
empat kali jalankan yang sama untuk sampai ke titik ini.

---

## 28 Des 2026 — Titipan bisa DIKEMBALIKAN jadi uang (akhir ketiga sebuah titipan)

Putaran keempat dari "kerjakan semua". Butir #4 dari delapan kekurangan Titipan Saldo.

Sampai hari ini satu baris titipan cuma punya dua akhir: dipakai untuk sebuah pesanan, atau
dihapus karena salah catat. Pelanggan yang bilang "saya tidak jadi jalan, tolong dikembalikan
saja" tidak punya jalur sama sekali — dan yang terjadi tanpa jalur itu bukan "admin tidak
bisa". Ia tetap bisa, lewat jalan yang merusak catatannya: transfer lewat m-banking, lalu
tekan HAPUS supaya tidak terhitung lagi. Uang keluar dari rekening kantor tanpa satu pun
baris yang menjelaskannya.

**Orcha** (`63b42d7`) — `POST /saldo/{id}/kembalikan`, lima kolom baru, dan `scopeTersedia()`
yang kini DUA syarat.

- Uji: `tests/Feature/KembalikanTitipanTest.php` — 10 lulus, 60 assertion.
- Mutasi: **9 dari 9 MERAH**.
- Suite penuh Orcha: **2656 lulus, 0 merah**. `pint` PASS. Migrasi sudah dipasang di basis
  lokal.

**lemon** — tombol "Kembalikan jadi uang" per baris + jendela borangnya, saringan keadaan
ketiga, dan kolom Keadaan yang membacakan berapa yang kembali dan ke mana.

- Uji: `tests/Feature/OrchaKembalikanTitipanTest.php` — 10 lulus (9 penjaga + penulis
  pratinjau).
- Tampilan: 390/768/1280 **tiga BERSIH, 0 TIDAK SAH**, diukur pada versi FINAL.
- Suite penuh lemon: **4475 lulus, 7 merah — semuanya `Auth\*`** (patokan lama).

### Keputusan yang diambil, supaya tidak diperdebatkan ulang

- **Pengembalian BUKAN penghapusan, dan rutenya sengaja terpisah.** Yang dihapus adalah salah
  catat — uang yang tidak pernah ada. Yang dikembalikan adalah uang yang benar-benar keluar.
  Baris yang sudah dikembalikan TIDAK bisa dihapus, alasannya kebalikan dari baris yang sudah
  dipakai.
- **`dikembalikan_nominal` berdiri sendiri, dan itu bukan kemubaziran atas `nominal`.** Baris
  titipan tidak boleh diubah nominalnya; pada pengembalian sebalian barisnya ditutup apa
  adanya dan sisanya jadi baris baru, jadi kolom ini satu-satunya tempat angka yang sungguh
  berpindah rekening ada.
- **Rekening wajib HANYA untuk transfer.** Memaksa admin mengarang nomor rekening untuk uang
  tunai di loket membuat kolom itu berhenti bisa dipercaya pada baris yang benar-benar
  transfer — dan kolom yang tidak dipercaya tidak dibaca saat mutasi bank dicocokkan.
- **SENGAJA tidak dibangun sekarang:** kabar WhatsApp/email ke pelanggan saat titipannya
  dikembalikan (itu butir #5), dan pengembalian beberapa baris sekaligus.

### Dua cacat yang ditemukan SESUDAH kodenya hijau — keduanya sejenis

Keduanya lolos dari uji yang memeriksa PROPERTI di server, dan keduanya soal Livewire yang
tidak membubuhkan keadaan isian sendiri di render pertama.

[SEDANG] saldo/index.blade.php — kolom "Yang dikembalikan" terbit KOSONG
  Munculkan: lihat PNG tangkapan 390px. `assertSet('kembaliNominal', '2.000.000')` HIJAU
  Terjadi:   `wire:model.blur` tanpa `value`; propertinya benar Rp 2.000.000 sementara admin
             melihat kolom kosong — lalu mengetik ulang angkanya, yaitu persis peluang salah
             ketik yang pengisian awal ini hendak hilangkan
  Seharusnya: `value="{{ $kembaliNominal }}"` eksplisit, seperti pola repo ini di
             penyewaan/detail.blade.php
  Rugi:      salah ketik pada angka uang
  Status:    diperbaiki, dan ditutup penjaga yang memeriksa MARKAHNYA

[RINGAN] saldo/index.blade.php — kotak pilih "Caranya" tidak menandai nilainya
  Munculkan: `SelectCariOrchaTest` — merah di suite penuh, bukan ketemu dengan mata
  Terjadi:   dua `<option>` tanpa `@selected`. Tidak terlihat selama bawaannya 'transfer',
             karena itu pilihan PERTAMA; baru salah saat borangnya digambar ulang (mis.
             sesudah validasi gagal) dan kotaknya kembali membaca "Transfer bank" untuk
             pengembalian yang sudah dipilih tunai
  Seharusnya: `@selected(($kembali['cara'] ?? '') === '…')`
  Rugi:      baris tunai tercatat seperti transfer
  Status:    diperbaiki

[RINGAN] saldo/index.blade.php — dua tombol aksi menumpuk ke bawah
  Munculkan: lihat PNG 1280px. Ketujuh angka tetap NOL
  Terjadi:   `.sl-kol-aksi` 76px cuma muat satu tombol; tombol kedua membungkus dan barisnya
             jadi dua kali lebih tinggi daripada tetangganya. `tombolTakSeragam` tidak
             menangkapnya — tombolnya memang seragam dan tidak bertumpang tindih, ia cuma
             salah tempat
  Seharusnya: kolomnya 116px, tabelnya 900px
  Status:    diperbaiki

### Pelajaran alat baru

44. **Livewire tidak membubuhkan `value` maupun `@selected` sendiri di render pertama.**
    Properti yang benar + kolom yang kosong adalah bentuk cacat yang LOLOS dari
    `assertSet()` dan cuma kelihatan di PNG-nya. Setiap isian yang nilainya disiapkan di
    server wajib menulis `value`/`@selected` eksplisit, dan penjaganya memeriksa MARKAH.
45. **Merah tambahan di suite penuh lemon BERPINDAH-PINDAH.** Tiga jalankan hari ini:
    `KopPdfBerulangTest`, lalu `OrchaDashboardTest > ekspor ditolak…` (`assertNothingSent`
    melihat permintaan dari berkas lain), lalu `lima lembar cetak Orcha…`. Masing-masing
    HIJAU saat berkasnya dijalankan sendirian. Jadi sebelum menyalahkan perubahan sendiri:
    jalankan suite penuh TANPA berkas uji yang baru — kalau merahnya pindah ke uji lain,
    ia bukan dari perubahan itu. Pokok masalahnya belum ditelusuri; dugaan terkuat keadaan
    `Http::fake`/dompdf yang bocor antar-berkas.

### Masih BELUM dikerjakan dari delapan kekurangan Titipan Saldo

5. Pelanggan tidak pernah dikabari punya titipan (WA/email saat dicatat, dipakai, dikembalikan).
6. Tidak ada yang menengok titipan mengendap — `/saldo/perhatian`.
7. Titipan tidak bisa diubah.
8. Daftar titipan per-baris, bukan per-orang.

Dan: pintu semi-otomatis KETIGA (lencana titipan di daftar pesanan) belum ada. Juga `'refund'`
di kedua pintu kelebihan bayar masih tidak melahirkan catatan apa pun — sekarang jalurnya
SUDAH ADA (`/saldo/{id}/kembalikan`), jadi yang tersisa menyambungkannya.

---

## 28 Des 2026 — Titipan: pelanggan dikabari (#5) + yang mengendap ditengok (#6)

Putaran kelima dan keenam dari "kerjakan semua".

### #5 — pelanggan DIKABARI soal titipannya (Orcha `56677a7`)

Sampai hari ini ia tidak pernah diberi tahu sama sekali. Uangnya tercatat rapi di tabel,
terlihat admin, dan sama sekali tidak ada dalam ingatan orang yang uangnya — lalu ia menyetor
ULANG penuh untuk perjalanan berikutnya sementara titipannya menggantung. Yang bisa
mengingatkannya cuma admin yang kebetulan menangani waktu itu; begitu ia libur, uang itu
hilang dari ingatan organisasi.

`App\Support\KabarTitipan` — tiga surat: `dicatat()`, `dipakai()`, `dikembalikan()`.

- **Alamatnya diturunkan dari pesanan asalnya**, bukan disimpan di baris titipan. Tabelnya
  sengaja cuma memegang nomor WhatsApp sebagai kunci; kolom email kedua berarti ada DUA
  tempat yang bisa berbeda untuk alamat orang yang sama. Dicari lewat KODE, bukan lewat
  nomor: nomor yang sama bisa memesan dengan alamat berbeda-beda.
- Surat ini TAMBAHAN, bukan pengganti WhatsApp — tidak adanya email bukan galat.
- Langkah untuk TUNAI berbeda, bukan satu kalimat yang diperlunak.
- Uji: `tests/Feature/KabarTitipanTest.php` — 8 lulus. Mutasi **6 dari 6 MERAH**.

### #6 — titipan yang MENGENDAP akhirnya ditengok

Justru karena titipan tidak pernah hangus, ia juga tidak pernah mengganggu siapa pun. Ia cuma
duduk di sana, dan satu-satunya yang akhirnya menanyakannya adalah pelanggan, setengah tahun
kemudian, kepada admin yang tidak tahu apa-apa. Yang dibangun membalik urutannya: KAMI yang
menanyakan lebih dulu.

- `config('orcha.titipan.mengendap_hari')` = **90**, dan angkanya tidak pernah diketik di
  kode. 90 karena itu kira-kira jarak dua musim liburan: yang melewatinya berarti pemiliknya
  sudah LEWAT satu kesempatan memakai uangnya sendiri. Yang lebih pendek akan berbunyi untuk
  titipan yang memang sedang menunggu trip berikutnya, dan peringatan yang terlalu sering
  berbunyi berhenti dibaca.
- `scopeMengendap()` adalah IRISAN dari `tersedia()`, bukan keadaan keempat — titipan yang
  mengendap TETAP bisa dipakai.
- Ringkasan daftar membawa `mengendap_{jumlah,nominal,teks,hari}`, tiap baris membawa
  `umur_hari` + `mengendap`.
- lemon: pita kuning yang **cuma terbit kalau ada**, tombol "Lihat yang mana" yang ikut
  mereset halaman ke 1, pilihan saringan, dan lencana "Diam N hari" per baris.
- Uji: `TitipanMengendapTest` (Orcha) 6 lulus; `OrchaTitipanMengendapTest` (lemon) 6 lulus.

**SENGAJA TIDAK dibangun, dan ini keputusan, bukan kelalaian:** titipan mengendap tidak
hangus, tidak dipotong biaya administrasi, dan tidak dipindahkan ke mana pun. Ini uang orang.
Yang berubah cuma: ia jadi kelihatan. Bahasanya ikut dijaga ujinya — kata "Hangus" dan
"Kedaluwarsa" DILARANG muncul di layar ini, karena admin akan membacanya sebagai aturan yang
berlaku lalu menyampaikannya ke pelanggan sebagai aturan yang berlaku.

### Angka

- Orcha: **2670 lulus, 0 merah**. `pint` PASS.
- lemon: **4480 lulus, 7 merah — semuanya `Auth\*`** (patokan lama).
- Tampilan pita mengendap: 390/768/1280 **tiga BERSIH, 0 TIDAK SAH**. PNG 390 & 1280 dilihat.

### Berkas kembar sinkronisasi macOS — menggigit LAGI

`database/migrations/…_pengembalian_titipan_saldo 2.php` muncul sendiri beberapa jam sesudah
berkas aslinya ditulis, identik, diabaikan `.gitignore` — dan tetap dimuat Laravel, jadi
SELURUH suite merah dengan "duplicate column name". Dihapus.

Ada satu lagi yang DIBIARKAN: `app/Support/KabarPembatalan 2.php`. Isinya versi lama berkas
yang tracked (kurang metode `danaDisimpan`), tidak cocok dengan satu pun revisi di riwayat
git, dan PSR-4 tidak pernah memuatnya karena nama berkasnya bukan nama kelas — jadi di situ
ia tidak berbahaya. Tidak dihapus karena isinya tidak ada di mana pun selain di berkas itu.
**Yang perlu diperiksa pemilik proyek:** proses sinkronisasi mana yang membuatnya.

### Masih BELUM dikerjakan dari delapan kekurangan Titipan Saldo

7. Titipan tidak bisa diubah.
8. Daftar titipan per-baris, bukan per-orang.

Dan: pintu semi-otomatis KETIGA (lencana titipan di daftar pesanan) belum ada; `'refund'` di
kedua pintu kelebihan bayar masih tidak melahirkan catatan apa pun, padahal jalurnya sekarang
sudah ada (`/saldo/{id}/kembalikan`).

---

## 28 Des 2026 — #7: titipan yang salah catat bisa DIBETULKAN

Putaran ketujuh dari "kerjakan semua". Orcha `PATCH /saldo/{id}` + jendela "Betulkan catatan"
di lemon.

Yang paling sering salah dan paling mahal NOMOR WHATSAPP-nya. Satu digit meleset berarti
titipannya menempel pada orang yang tidak pernah menitipkan apa-apa, dan pemilik yang benar
dianggap tidak punya titipan SELAMANYA — pencariannya juga lewat nomor. Satu-satunya cara
membetulkannya sebelum ini adalah MENGHAPUS lalu mencatat ulang, yang membuat titipan berumur
enam bulan terbaca sebagai titipan baru dan hilang dari daftar "sudah lama diam".

**NOMINALNYA sengaja TIDAK bisa diubah**, dan layarnya mengatakan itu sendiri supaya admin
tidak mencarinya. Yang salah nominalnya: hapus, lalu catat ulang — penghapusannya tercatat di
jejak audit berikut nominal lamanya, sedangkan suntingan diam-diam tidak bisa dibedakan dari
pengurangan diam-diam.

- Uji: `UbahTitipanTest` (Orcha) 8 lulus, mutasi **6 dari 6 MERAH**;
  `OrchaUbahTitipanTest` (lemon) 8 lulus.
- Orcha: **2678 lulus, 0 merah**. lemon: **4487 lulus, 7 merah (`Auth\*`)**. `pint` PASS.
- Tampilan 390/768/1280: **tiga BERSIH**, dan ketiga tangkapan Titipan Saldo diperiksa ulang
  `gulirDalam=false`.

### Cacat tampilan yang ketujuh angka TIDAK bisa tangkap — dan ini jenis baru

[SEDANG] saldo/index.blade.php — tombol hapus ADA di markah tapi tidak bisa ditekan siapa pun
  Munculkan: `node ukur.mjs … 1280` + probe lebar pembungkus tabel
  Terjadi:   kolom Aksi dinaikkan jadi 156px dan `min-width` tabel jadi 940px untuk memuat
             tombol ketiga. Pembungkusnya cuma **878px** di 1280 (bilah samping 350px), jadi
             62px paling kanan — persis tombol hapusnya — berada di luar pandangan. Gulirnya
             terjadi DI DALAM `.dsb-tabel-bungkus`, bukan di halaman, jadi `gulirMendatar`
             tetap "tidak", dan ketujuh angka melaporkan BERSIH
  Seharusnya: `min-width` tabel ≤ 878px. Disetel 862px, kolomnya dikecilkan sepadan
  Rugi:      tombol yang lolos semua penjaga dan tidak bisa dipakai
  Status:    diperbaiki; angkanya 878 ditulis di komentar CSS-nya supaya tidak ditebak lagi

### Pelajaran alat baru

46. **Atap lebar tabel di layar Orcha adalah 878px pada 1280.** Tabel yang lebih lebar
    menyembunyikan kolom paling kanan TANPA memicu satu pun dari ketujuh angka — gulirnya di
    dalam `.dsb-tabel-bungkus` (lihat pelajaran 32). Tiap kali jumlah tombol di kolom Aksi
    berubah, ukur ULANG dengan probe `bungkus.clientWidth` vs `bungkus.scrollWidth`; jangan
    pakai angka lama dan jangan percaya "BERSIH".

### Masih BELUM dikerjakan dari delapan kekurangan Titipan Saldo

8. Daftar titipan per-baris, bukan per-orang.

Dan: pintu semi-otomatis KETIGA (lencana titipan di daftar pesanan) belum ada; `'refund'` di
kedua pintu kelebihan bayar masih tidak melahirkan catatan apa pun, padahal jalurnya sekarang
sudah ada.

---

## 28 Des 2026 — #8: daftar titipan bisa dibaca per ORANG

Putaran kedelapan dan TERAKHIR dari delapan kekurangan Titipan Saldo. Orcha
`GET /saldo?kelompok=orang` + kotak "Dihitung per" di lemon.

Daftar per baris menjawab "titipan mana ini" — yang ditanyakan saat satu baris sedang
dipersoalkan. Yang ditanyakan saat layarnya DIBUKA justru pertanyaan lain: "siapa saja yang
punya titipan di kami, dan berapa". Per baris, satu-satunya cara menjawabnya adalah
menjumlahkan sendiri: Pak Hadi muncul empat kali di tiga halaman berbeda, dan angka yang
akhirnya disebutkan ke pelanggan adalah angka yang dihitung admin di kepalanya.

Tiga keputusan di sisi Orcha, masing-masing dengan sebabnya:

- **Hanya yang TERSEDIA dijumlahkan**, dan `keadaan` sengaja diabaikan di jalur ini.
  Mengelompokkan titipan yang sudah terpakai per orang menghasilkan satu angka besar per nama
  yang terbaca sebagai "uang yang kami pegang" — padahal uangnya sudah tidak ada.
- **Nama diambil dari baris TERBARU** lewat kueri kedua, bukan `MAX(nama)`. MAX mengambil yang
  terakhir menurut abjad: orang yang dicatat "Hadi" lalu dibetulkan jadi "Bapak Hadi Santoso"
  tetap tampil sebagai "Hadi" selamanya, dan pembetulan di #7 jadi tidak kelihatan berpengaruh.
- **Umur dari setoran TERTUA.** Yang menentukan berapa lama uang seseorang menganggur adalah
  setoran pertamanya yang belum terpakai, bukan yang baru saja masuk.

Tiga keputusan di sisi lemon:

- **Bawaannya tetap per baris.** Semua tombol layar ini (betulkan, kembalikan, hapus) bekerja
  pada baris; tampilan yang bawaannya tidak punya satu pun tombol terbaca sebagai layar yang
  belum jadi.
- **Kotak Keadaan HILANG di tampilan per orang, bukan dimatikan.** Kendali kelabu tetap dibaca
  sebagai kendali, dan yang menekannya tanpa hasil menyimpulkan layarnya rusak. Pencariannya
  memakai ruang yang ditinggalkan supaya barisnya habis.
- **Ada jalan turun ke rinciannya** (`lihatTitipanOrang`). Tanpa itu tampilan per orang jadi
  jalan buntu: ia menyebut angkanya lalu tidak menyediakan satu pun cara melihat titipan yang
  menyusunnya — yang dikerjakan admin lalu menyalin nomornya dan menempel ke kotak cari.

- Uji: `TitipanPerOrangTest` (Orcha) 8 lulus / 39 assertion; `OrchaTitipanPerOrangTest`
  (lemon) 8 lulus + penulis pratinjau.
- Orcha: **2686 lulus, 0 merah**. lemon: **4495 lulus, 7 merah (`Auth\*`)**. `pint` PASS
  di kedua repo.
- Tampilan `saldo-per-orang` 390/768/1280: **tiga BERSIH**, `gulirDalam=false` di ketiganya.
  Tiga tangkapan lama (`saldo-ubah`, `saldo-mengendap`, `saldo-kembalikan`) diukur ulang
  sesudah saringannya berubah: **sembilan BERSIH**.

### Dua cacat tampilan yang hanya ketahuan dari PNG-nya

[RINGAN] saldo/index.blade.php — tabel per orang menggulir di dalam pembungkus pada 768px
  Munculkan: probe `bungkus.clientWidth` vs `scrollWidth` pada `saldo-per-orang` di 768
  Terjadi:   `min-width: 744px` sementara pembungkusnya 681px → 63px kolom Aksi di luar
             pandangan, dan ketujuh angka tetap BERSIH (pelajaran 32 & 46 lagi)
  Seharusnya: ≤681px. Disetel 660px (210+155+190+105)
  Rugi:      tombol "lihat titipannya" tidak bisa ditekan di tablet
  Status:    diperbaiki; terukur `client=681 scroll=681`

Catatan yang menyertainya: **atapnya bukan 878px, melainkan 681px.** 878 adalah lebar
pembungkus di 1280; yang paling sempit justru 768 — satu piksel di atas batas kartu — di mana
pembungkusnya 681px. Tabel per baris (862px) memang menggulir di situ dan itu keadaan lama
yang dibiarkan; tabel baru tidak perlu mengulanginya.

[RINGAN] saldo/index.blade.php — petunjuk kotak cari terpotong di tengah kata
  Munculkan: PNG 1280 sesudah kendali ketiga ditambahkan
  Terjadi:   tiga kendali dibagi rata (6 kolom, 2-2-2) → kotak cari 265px dan petunjuknya
             berhenti di "…atau k"; sesudah dijadikan 7 kolom (3-2-2) masih "…kode pesanar"
  Seharusnya: petunjuknya utuh. Kisi jadi 3-2-2 dari tujuh kolom DAN teksnya dipendekkan
             satu kata jadi "Nama, nomor WhatsApp, atau kode"
  Rugi:      petunjuk yang terpotong di tengah kata membuat pembacanya mengira ada syarat
             yang hilang di ujungnya — dan petunjuk itulah yang memberi tahu bahwa nomor
             WhatsApp pun bisa dicari di sini
  Status:    diperbaiki

### Pelajaran alat baru

47. **Atap lebar tabel diukur di 768, bukan di 1280.** Pembungkus tabel paling sempit bukan
    di layar paling sempit — di ≤767,98px tabelnya jadi kartu dan `min-width` dilepas. Yang
    paling sempit justru TEPAT di 768px: bilah samping sudah hilang tapi kartunya belum
    berlaku, dan pembungkusnya cuma 681px melawan 878px di 1280. Probe lebar wajib dijalankan
    di KETIGA lebar, bukan cuma di 1280.

### Delapan kekurangan Titipan Saldo: SELESAI SEMUA

Yang masih tersisa dan BUKAN bagian dari kedelapannya:

- Pintu semi-otomatis KETIGA: lencana titipan di daftar pesanan (`PakaiSaldo::ringkas()` baru
  dipanggil di halaman detail).
- `'refund'` di kedua pintu kelebihan bayar masih tidak melahirkan catatan apa pun, padahal
  jalurnya sekarang sudah ada (`POST /saldo/{id}/kembalikan`).

---

## 28 Des 2026 — kelebihan bayar yang dipilih DIKEMBALIKAN akhirnya punya tempat

Bukan bagian dari delapan kekurangan Titipan Saldo; ini utang yang tercatat sejak putaran
pertama dan baru dibayar sekarang.

Dua pintu kelebihan bayar — verifikasi bukti transfer dan perpindahan paket — sama-sama
menanyakan "dikembalikan atau disimpan jadi titipan". Pilihan "titipan" melahirkan satu
baris. Pilihan "dikembalikan" melahirkan **NOL** baris: cuma satu catatan di jejak audit,
yang tidak pernah dibuka sampai ada yang mencarinya. Akibatnya persis cacat yang ditambal
pintu verifikasi sendiri sehari sebelumnya, lewat jalan yang berbeda.

Yang ditambahkan BUKAN tabel baru melainkan satu penanda `minta_kembali`. Kelebihan yang akan
dikembalikan dan kelebihan yang disimpan adalah KEWAJIBAN YANG SAMA; yang berbeda cuma cara
menyelesaikannya. Satu tabel berarti satu layar, satu angka "masih kami pegang", dan satu
tombol "Kembalikan jadi uang" yang sudah berdiri.

Yang ikut berdiri: saringan `keadaan=minta_kembali` + angka ringkasannya sendiri; pita jingga
di atas pita kuning; lencana "Menunggu dikembalikan"; kotak centang di jendela Betulkan;
surat pelanggan yang BERBEDA isinya; dan `KabarTitipan::dicatat()` akhirnya dipanggil dari
kedua pintu otomatis — sebelumnya titipan yang lahir sendiri dari kelebihan bayar tidak
pernah dikabarkan, padahal itu titipan yang paling tidak diketahui pemiliknya.

**Dua uji DIBALIK**, keduanya sebelumnya hijau atas perilaku yang salah: `KelebihanBayar
DiterimaTest` ("tidak menyimpan titipan saat refund") dan `ApiPindahPaketTest` ("…tanpa
membuat saldo"). Pembalikan itulah buktinya bahwa perbaikannya mengubah sesuatu.

- Uji: `JanjiKembalikanTitipanTest` (Orcha) 8 lulus, mutasi **7 dari 7 MERAH**;
  `OrchaJanjiKembalikanTest` (lemon) 9 lulus + penulis pratinjau.
- Orcha: **2695 lulus, 0 merah**. lemon: **4504 lulus, 7 merah (`Auth\*`)**. `pint` PASS
  di kedua repo.
- Tampilan: `saldo-janji` 390/768/1280 BERSIH; empat tangkapan Titipan Saldo diukur ulang
  sesudahnya → **dua belas BERSIH**.

### Cacat tampilan yang ketujuh angka TIDAK tangkap — jenis ketiga

[SEDANG] saldo/index.blade.php — kotak centang baru tertutup kaki jendela di 1280×720
  Munculkan: probe `.dsb-jendela-isi` clientHeight vs scrollHeight pada `saldo-ubah`
  Terjadi:   kotak centang ditaruh satu baris penuh sendiri (+106px). Isi jendelanya jadi
             menggulir 36px di layar 1280×720 dan kotaknya sendiri tertutup kaki jendela.
             `panelMenggulir` tetap 0 — ia mengukur KARTUNYA lebih tinggi dari layar, bukan
             isinya menggulir di dalam kartu
  Seharusnya: tidak menggulir di ≥768px. Kotaknya dipindah ke kolom kedua, di sebelah "Kode
             pesanan asal" — setengah baris yang selama ini kosong
  Rugi:      kendali yang baru ditambahkan justru jadi yang paling sulit dilihat
  Status:    diperbaiki; terukur `guliriSi=false` di 390/768/1280, `tertutupKaki=false`

Catatan jujur yang menyertainya: **gulir di 768px pada tabel per BARIS masih ada** (tabel
862px melawan pembungkus 681px) dan DIBIARKAN. Lima kolom tidak bisa diperas ke 681px tanpa
memotong isinya, dan di ≤767,98px barisnya sudah jadi kartu. Gulirnya terjadi di dalam
pembungkus — bisa digeser, bukan hilang. Catatan putaran #7 yang menyebut kolom "tidak bisa
ditekan siapa pun" **terlalu keras**: yang benar, ia menuntut gulir mendatar di dalam
pembungkus, dan itulah yang diperbaiki.

### Pelajaran alat baru

48. **`panelMenggulir` tidak menangkap isi jendela yang menggulir DI DALAM kartunya.** Ia
    mengukur kartu dialog lebih tinggi daripada layar. Dialog dengan kaki lengket dan badan
    ber-`overflow:auto` tetap melaporkan 0 sambil menyembunyikan medan terakhirnya di balik
    kaki. Tiap kali menambah medan ke sebuah jendela, probe `.dsb-jendela-isi` sendiri:
    `clientHeight` vs `scrollHeight`, dan bandingkan `getBoundingClientRect().bottom` medan
    terakhir dengan `.top` kakinya. Ini saudara kandung pelajaran 32 dan 46 — ketiganya
    gulir yang terjadi di dalam sebuah pembungkus, dan ketujuh angka buta terhadap semuanya.

### Yang masih tersisa

- Pintu semi-otomatis KETIGA: lencana titipan di daftar pesanan (`PakaiSaldo::ringkas()`
  baru dipanggil di halaman detail).
- Daftar per ORANG belum membawa penanda `minta_kembali`. Yang membuka tampilan itu tidak
  bisa tahu siapa yang menunggu uangnya — pitanya menutupi sebagian, tapi tidak seluruhnya.

---

## 28 Des 2026 — pintu semi-otomatis KETIGA: lencana titipan di daftar pesanan

Yang terakhir dari tiga. Dengan ini ketiga pintu yang didaftar pada 27 Desember sudah
berdiri, dan delapan kekurangan Titipan Saldo sudah selesai semuanya.

Tombol "Pakai titipan" berdiri di halaman detail sejak 27 Desember, dan itu menyelesaikan
SEPARUH persoalan: ia bekerja untuk admin yang sudah membuka pesanan yang tepat. Yang tidak
diselesaikannya adalah bagaimana admin tahu pesanan mana yang perlu dibuka — tanpa penanda di
daftar, jawabannya "buka semuanya satu per satu", yang berarti tidak ada yang melakukannya.

`GET /pendaftaran` dan `GET /penyewaan` kini membawa `titipan` di tiap baris: nominal, jumlah
setoran, dan apakah ada janji pengembalian.

Dua keputusan di sisi Orcha:

- **BUKAN `ringkas()` per baris.** `ringkas()` menghitung `TagihanPesanan`, dan tagihan satu
  pesanan menyentuh basis data sendiri — dua puluh baris berarti dua puluh kali, di layar yang
  paling sering dibuka sepanjang hari. `PakaiSaldo::perNomor()` mengelompokkan satu kueri untuk
  seluruh halaman, dan ujinya **MENGHITUNG kueri sungguhan**: satu, bukan dua belas.
- **Angkanya memang bukan angka yang sama.** "Bisa dipakai hari ini" hanya ada artinya di satu
  pesanan tertentu; yang perlu dilihat dari daftar adalah "orang ini punya titipan" —
  pertanyaan yang jawabannya tidak bergantung pada pesanan mana pun.

- Uji: `TitipanDiDaftarPesananTest` (Orcha) 8 lulus, mutasi **6 dari 6 MERAH**;
  `OrchaTitipanDiDaftarTest` (lemon) 6 lulus + dua penulis pratinjau.
- Orcha: **2703 lulus, 0 merah**. lemon: **4510 lulus, 7 merah (`Auth\*`)**. `pint` PASS.
- Tampilan `daftar-titipan-trip` & `daftar-titipan-sewa` 390/768/1280 → **enam BERSIH**.

### Dua cacat tampilan, keduanya dari PNG lalu diukur

[SEDANG] pendaftaran/index.blade.php — satu lencana mendorong tabel 162px keluar pembungkus
  Munculkan: probe lebar lencana + `.dsb-tabel-bungkus` pada `daftar-titipan-trip` di 1280
  Terjadi:   "titipan Rp 1.500.000 — menunggu dikembalikan" selebar **314px** dan
             `.dsb-lencana` bawaannya `nowrap`. Satu lencana itu sendirian mendorong lebar
             tabel ke 1040px melawan pembungkus 878px. Ketujuh angka tetap BERSIH — gulirnya
             di dalam `.dsb-tabel-bungkus` (pelajaran 32 & 46 lagi, ketiga kalinya)
  Seharusnya: tidak menambah lebar tabel sama sekali. `.pd-lencana-titipan` boleh membungkus,
             `max-width: 196px`. Terukur sesudahnya: lebar tabel 878px DENGAN dan TANPA
             lencananya — identik, jadi lencananya benar-benar tidak lagi berpengaruh
  Rugi:      kolom paling kanan (tombol Buka) keluar dari pandangan di tiap baris
  Status:    diperbaiki

[RINGAN] penyewaan/index.blade.php — lencana pecah empat baris di kolom Tagihan
  Munculkan: PNG 1280 daftar sewa
  Terjadi:   ditaruh di kolom Tagihan (127px) karena ia angka uang; "Titipan Rp 1.500.000 —
             menunggu dikembalikan" pecah jadi empat baris dan barisnya ikut menjulur
  Seharusnya: di kolom PENYEWA, bersama keterangan baris lainnya — yang dijelaskannya memang
             ORANGNYA: titipan menempel pada nomor WhatsApp, bukan pada pesanan
  Status:    diperbaiki; satu baris di 1280

### Pelajaran alat baru

49. **Satu lencana `nowrap` bisa melebarkan seluruh tabel.** `.dsb-lencana` bawaannya
    `white-space: nowrap`, jadi kalimat terpanjang yang MUNGKIN muncul di sana — bukan yang
    kebetulan ada di data uji — yang menentukan lebar kolomnya. Sebelum menambah lencana
    berteks panjang ke sebuah tabel, ukur lebarnya sendiri, lalu bandingkan lebar tabel
    DENGAN dan TANPA lencananya. Cara termurah membandingkan: buang elemennya dari HTML
    tangkapan dengan satu regex, simpan sebagai berkas kedua, ukur keduanya.

### Tiga pintu semi-otomatis: SELESAI

1. Verifikasi bukti transfer (27 Des) · 2. Pembatalan yang dananya disimpan (27 Des) ·
3. Lencana titipan di daftar pesanan (28 Des).

Yang masih tersisa di luar itu:

- Daftar per ORANG belum membawa penanda `minta_kembali`.
- `pesan/index.blade.php` (Pesan Kontak) masih kartu Bootstrap, belum ber-dsb.
- 46 komponen ber-`WithFileUploads` lain belum memakai `<x-unggah>`.

### Berkas kembar " 2.php" — gejalanya, dan kenapa TIDAK dijaga uji

Sinkronisasi macOS di mesin pengembangan membuat salinan `<nama> 2.php` tiap kali sebuah
berkas disunting. Salinannya sudah masuk `.gitignore` (`* [0-9].php`), dan di hampir semua
tempat ia tidak berbahaya: PSR-4 tidak memuatnya (nama berkas ≠ nama kelas) dan PHPUnit tidak
memungutnya (nama tidak berakhiran `Test.php`).

**Satu tempat berbeda: `database/migrations/`.** Laravel memuat SETIAP `.php` di sana, apa pun
namanya — jadi salinan kembar sebuah migrasi dijalankan sebagai migrasi tersendiri, gagal
dengan "duplicate column name", dan menjatuhkan SELURUH suite sekaligus. Sudah terjadi dua
kali pada 28 Desember 2026.

Penjaga uji untuk ini sempat ditulis lalu **DIBUANG**, dan alasannya layak dicatat: uji apa
pun di repo ini memakai `RefreshDatabase`, jadi migrasinya jalan di `setUp` — penjaganya mati
bersama seluruh suite SEBELUM sempat memeriksa apa pun. Yang menggantikannya cukup: pesan
galatnya sendiri sudah menyebutkan nama berkasnya (`… 2.php:30`). Yang hilang cuma waktu
mengenalinya, dan catatan ini yang menggantinya.

Satu salinan di Orcha SENGAJA dibiarkan dan perlu diperiksa pemilik proyek:
`app/Support/KabarPembatalan 2.php` **berbeda** dari berkas yang tracked (kurang
`danaDisimpan()`) dan tidak cocok dengan satu pun revisi di riwayat — isinya tidak ada di mana
pun selain di berkas itu. Sisanya identik dengan aslinya dan boleh dihapus kapan saja.

---

## Keterangan jendela Titipan Saldo jadi pil `.ob-ket` — 28 Des 2026

> "berikan span pada text di bawah inputan atau pita text nya" — pemilik
> proyek, atas jendela "Catat titipan".

"Span" di sini BUKAN elemen pembungkus — tafsiran itu sudah meleset dua
putaran pada layar borang bayar — melainkan **pil berwarna**, bentuk
`.ob-ket` yang sudah disetujui di borang "Catat pembayaran". Sebelas
keterangan di tiga jendela layar ini (Catat, Betulkan, Kembalikan) dipindah
ke bentuk itu, termasuk ketiga pita kakinya.

### Empat hal yang hanya ketahuan karena diukur

1. **`@include` gayanya belum ada.** `saldo/index.blade.php` memuat
   `dasbor-gaya` dan `orcha/partials/gaya`, bukan `orcha/partials/borang-gaya`
   — kelasnya akan tertulis di markah dan layarnya menggambar teks telanjang.
   Cacat yang sama persis sudah terjadi di `penyewaan/detail.blade.php`.
2. **Penjaganya lolos hampa, dan saya hampir memakainya.** Penjaga pertama
   menuntut `.ob-ket {` ada di HTML halaman — padahal layar ini menulis
   aturan lokalnya sendiri (`… > .ob-ket { margin-top: 0; }`), yang ikut
   tercocok. Terbukti: `@include` dicabut, penjaganya tetap HIJAU. Penandanya
   diganti `.ob-ket > i.bi {` + `.ob-galat {`, yang hanya ada di berkas
   bersamanya. Sesudah itu mutasinya merah.
3. **Empat dari lima pil pecah dua baris.** Pil memakan 38px lebar untuk
   padding + ikon, jadi ruang teks di sel dua-kolom tinggal **194px** pada
   1280px — lebar sel paling sempit, bukan 390px. Semua kalimat dipendekkan
   sampai muat satu baris; terukur ulang satu per satu lewat `Range`
   (`getClientRects` pada span anak-flex selalu melaporkan SATU kotak, berapa
   pun barisnya — pengukur pertama saya salah karena itu).
4. **Jendela "Kembalikan jadi uang" jadi tidak muat di 390px.** Tiap pil
   memakai 10px lebih tinggi daripada teks yang digantikannya; jendela berisi
   enam medan itu lewat 58px dan medan terakhirnya jatuh di balik lipatan.
   Patokannya diukur dari HEAD lebih dulu: jendela itu memang SUDAH menggulir
   18px sebelum perubahan ini, jadi yang bertambah cuma kadarnya. Diperbaiki
   dengan mengembalikan ruang dari TEPI di ≤575,98px (3vh padding atas-bawah
   jadi 10px, `max-height` 94vh jadi `calc(100vh - 20px)`), bukan dengan
   merampingkan isinya lagi. Sesudahnya ia muat UTUH — lebih baik daripada
   patokan HEAD-nya.

### Yang sengaja TIDAK diubah

- **Bank dan Nomor rekening** di jendela Kembalikan tetap tanpa keterangan.
  Keduanya di baris yang sama dan sama-sama tidak punya, jadi tidak ada sel
  yang lebih pendek daripada tetangganya — dan tidak ada yang bisa dikatakan
  tentang "Bank" yang belum dikatakan labelnya.
- **Keterangan di dalam kotak centang janji** tetap `.dsb-label-ket`. Ia baris
  kedua sebuah LABEL, bukan keterangan di bawah isian; pil di dalam kotak
  bertepi sendiri terbaca sebagai kotak di dalam kotak.
- Satu pil yang sempat saya tambahkan di medan "Kenapa dititipkan" jendela
  Betulkan DICABUT lagi: medannya selebar penuh dan tidak punya tetangga, jadi
  pil di situ tidak menutup lubang apa pun — ia cuma 35px yang mendorong
  medan terakhir ke balik lipatan di 390px.

### Terukur

- `OrchaCatatTitipanRapiTest` 4 lulus; **3 mutasi semuanya MERAH** (`@include`
  dicabut, satu pil kembali jadi teks telanjang, pita kaki kembali ke bentuk
  lama).
- Semua pil satu baris di 1280px, diukur lewat `Range`: Catat 6/6, Betulkan
  5/5, Kembalikan 5/5.
- `titipan-jendela`, `saldo-ubah`, `saldo-kembalikan` × 390/768/1280 →
  **9 BERSIH**, ditambah `saldo-janji` dan `titipan-daftar` di 1280 →
  **11 BERSIH, 0 TIDAK SAH**. PNG dilihat di 390 (Catat, Kembalikan) dan 1280.
- `pint` 1087 berkas PASS. Suite **4513 lulus / 7 merah** (`Auth\*`, patokan
  lama). `KopPdfBerulangTest` merah sekali di suite penuh, hijau sendirian
  (865 assertion) — flaky lama yang sudah tercatat.

---

## Jendela "Betulkan catatan" disusun ulang — 28 Des 2026

> "perbaiki tampilan nya supaya rapi, menarik dan clean. pastikan tidak ada
> space kosong" — pemilik proyek, atas jendela Betulkan.

Lubangnya DUA, dan keduanya terukur sebelum disentuh:

| | Sebelum | Sesudah |
|---|---|---|
| Kolom kiri baris 2 | isinya berakhir 43px di atas dasar selnya | `sisa=0` |
| Medan "Kenapa dititipkan" | tanpa keterangan, satu-satunya di jendela itu | pil `.ob-ket` |
| Tinggi isi | 509px | 498px |

Sebabnya satu: kotak centang "Minta uangnya dikembalikan" setengah lebar di
sebelah kode pesanan asal. Kotaknya **145px** melawan medan tetangganya
**102px**, jadi 43px di bawah tetangganya menganga.

Yang menyelesaikannya bukan menambah baris. "Kenapa dititipkan" NAIK mengisi
kolom di sebelah kode pesanan, kotak centangnya TURUN jadi baris penuh —
barisnya tetap tiga, dan isinya justru 11px lebih pendek karena keterangan
kotak centang muat dua baris di lebar penuh (sebelumnya empat).

**Komentar di kodenya DIBALIK, bukan dihapus.** Yang lama berbunyi "SETENGAH
LEBAR … sebagai baris penuh ia menambah 106px dan jendelanya menggulir", dan
itu benar PADA SUSUNAN LAMA: di situ ia akan jadi baris penuh KEEMPAT. Yang
berubah susunannya, bukan angkanya — dan komentar yang dibiarkan menyuruh
hal sebaliknya akan membuat orang berikutnya mengembalikannya.

### Harga yang dibayar, dan kenapa diterima

Medan "Kenapa dititipkan" kini setengah lebar, jadi catatan panjang terpotong
di dalam kotaknya (masih bisa digulir dan disunting, isinya tidak hilang).
Alternatifnya mengembalikannya ke baris penuh dan menaruh kotak centang di
baris KEEMPAT — dan itu persis yang sudah terukur menggulir di 1280×720.

### Terukur

- Probe sel: kelima sel `sisa=0`; isi berakhir di 498px, `isiGulir=false`.
- `saldo-ubah` × 390/768/1280 → **3 BERSIH, 0 TIDAK SAH**. PNG dilihat di
  keduanya.
- Penjaga baru di `OrchaUbahTitipanTest`: kotak centang WAJIB `is-penuh`,
  medan alasan wajib TIDAK, dan jumlah pil = jumlah isian. **Dua mutasi
  keduanya MERAH.**
- `pint` 1087 PASS. Suite **4515 lulus / 7 merah** (`Auth\*`, patokan lama).

---

## Jendela "Kembalikan jadi uang": lebar catatan ikut caranya — 28 Des 2026

> "perbaiki tampilan nya supaya rapi, menarik dan clean. pastikan tidak ada
> space kosong" — pemilik proyek, atas jendela Kembalikan.

Lubangnya satu, dan **letaknya berpindah mengikuti pilihan "Caranya"**:

| Caranya | Medan | Sebelum | Sesudah |
|---|---|---|---|
| Transfer bank | 5 (ganjil) | separuh baris kosong di sebelah "Atas nama" | catatan setengah lebar mengisinya |
| Tunai | 2 (genap) | — | catatan tetap selebar penuh |

Kalau catatan dipaku selebar penuh, lubangnya di cabang transfer. Kalau dipaku
setengah lebar, lubangnya pindah ke cabang tunai. Jadi lebarnya ikut caranya —
`@class(['dsb-medan', 'is-penuh' => $kembali['cara'] !== 'transfer'])`.

`@class`, bukan `@if` di dalam atribut: bentuk `@if` menyisakan spasi ganda di
nilainya (`class="dsb-medan  is-penuh "`), dan penjaga yang mencocokkan markah
lalu harus menebak spasinya. Penjaganya memakai `data-medan="catatan"` sebagai
jangkar, bukan jarak antar-tag — markah Blade menyisipkan baris baru dan
indentasi yang tidak boleh ikut menentukan hijau-merahnya.

### Terukur

- Probe sel: keenam sel cabang transfer `sisa=0` (102/102, 67/67, 102/102),
  ketiga sel cabang tunai `sisa=0`. `isiGulir=false` di keduanya.
- Pratinjau BARU `saldo-kembalikan-tunai` — satu tangkapan saja hanya
  membuktikan setengahnya, karena lubangnya berpindah cabang.
- `saldo-kembalikan` + `saldo-kembalikan-tunai` × 390/768/1280 →
  **6 BERSIH, 0 TIDAK SAH**. PNG dilihat di 1280 untuk keduanya.
- Penjaga baru: kelas medan catatan WAJIB `dsb-medan` pada transfer dan
  `dsb-medan is-penuh` pada tunai. **Dua mutasi (dipaku penuh, dipaku
  setengah) keduanya MERAH.**
- `pint` 1087 PASS. Suite **4515 lulus / 7 merah** (`Auth\*`, patokan lama;
  `KopPdfBerulangTest` merah sekali di suite penuh, hijau sendirian).

### Masih terbuka

- **Bank dan Nomor rekening tetap tanpa keterangan.** Keduanya di baris yang
  sama dan sama-sama tidak punya, jadi tidak ada sel yang lebih pendek
  daripada tetangganya. Barisnya memang lebih rendah daripada dua baris lain
  — itu jarak, bukan lubang.
- **Catatan setengah lebar memotong teks panjang di dalam kotaknya** pada
  cabang transfer (isinya tidak hilang, bisa digulir dan disunting). Sama
  dengan yang sudah diterima di medan "Kenapa dititipkan" jendela Betulkan.

## Kelebihan bayar jadi titipan dengan SATU tombol — SELESAI 28 Des 2026

Diminta pemilik proyek sambil menunjuk layar: pendaftaran bertagihan
Rp 675.000 menerima dua transfer Rp 500.000. Layarnya melaporkan "Sudah
dibayar Rp 1.000.000", "Belum dibayar Rp 0", "Sudah lunas", dan pita
kuningnya menyebut Rp 325.000 — lalu berhenti di kalimat.

**Kenapa pintu yang sudah ada tidak menangkapnya.** Penjaga kelebihan bayar
berdiri di `ubahStatus()`, yaitu saat admin MENEKAN "Terima" pada sebuah
bukti. Kedua transfer itu dicatat admin sendiri lewat
`catatPembayaranManual()`, yang membuat barisnya langsung
`'status' => 'diterima'` — tidak ada tombol yang ditekan, jadi tidak ada yang
ditanya. Dua pintu yang sudah ada (cek bukti, pembatalan) sama-sama menumpang
pada sebuah KEPUTUSAN admin; kelebihan yang lahir tanpa keputusan apa pun
tidak pernah lewat keduanya.

| | Sebelum | Sesudah |
|---|---|---|
| Detail trip | pita menyebut angkanya, tanpa tombol | pita + tombol "Simpan jadi titipan" |
| Detail sewa | tidak ada pita sama sekali | pita yang sama, berikut tombolnya |
| Sesudah dicatat | — | pita tetap, tombolnya diganti pil hijau + tautan |
| Jalan satu-satunya | pindah layar, ketik ulang WA + nama + nominal + kode | satu tekan |

**Sisi Orcha.** `App\Support\KelebihanBayar::untuk()` (dipakai kedua
payload detail) + `POST /pendaftaran/{id}/titipkan-kelebihan` dan
`POST /penyewaan/{id}/titipkan-kelebihan`.

Tiga keputusan yang menentukan, semuanya soal uang:

1. **Nominalnya dihitung server, tidak pernah dikirim layar.** Angka utang
   yang boleh dikirim pemanggil adalah utang yang bisa ditulis siapa pun atas
   nama pelanggan mana pun — dan ia tidak akan pernah berselisih dengan
   layarnya, karena layarnya yang mengirimkannya.
2. **Pagar sekali-pakai lewat aritmetika, bukan kolom baru.** Pembatalan
   memakai `pembatalan.saldo_id`; pesanan tidak punya kolom seperti itu, jadi
   `belum_dicatat = kelebihan − Σ titipan berkode pesanan ini`. Tekanan kedua
   ditolak dengan sebabnya disebutkan, bukan diam-diam dilewati.
3. **Yang dikurangi SEMUA titipan berkode itu**, bukan hanya yang lahir dari
   kelebihan bayar — tabelnya tidak menyimpan dari pintu mana sebuah baris
   lahir. Mengurangi terlalu banyak berarti tombolnya tidak muncul padahal
   boleh (masih bisa lewat "Catat titipan", dan pitanya tetap menyebut
   angkanya); terlalu sedikit berarti kewajiban yang sama tercatat dua kali.
   Yang kedua jauh lebih mahal.

**Satu tombol, bukan dua.** Yang diminta satu tekan, dan tombol satu-satunya
harus mengerjakan hal yang benar untuk sembilan dari sepuluh kali: uangnya
dicatat sebagai titipan. Pelanggan yang justru minta uangnya ditransfer balik
ditandai belakangan lewat "Betulkan catatan" di layar Titipan Saldo —
endpointnya sudah menerima `perlakuan=refund` untuk itu. Yang tidak bisa
diperbaiki belakangan adalah uang yang tidak pernah tercatat sama sekali.

**Pitanya tidak hilang sesudah titipannya dibuat.** Uangnya memang masih
lebih daripada tagihannya; layar yang berhenti menyebutnya membuat admin
mengira angka yang tadi dibacanya salah baca.

**Angka.** Orcha `pint` PASS, **2711 lulus / 0 merah** (naik 8). lemon `pint`
PASS 1089 berkas, **4521 lulus / 7 merah** `Auth\*` (patokan), plus
`KopPdfBerulangTest` yang labil di suite penuh dan hijau sendirian (865
assertion). Sepuluh mutasi dijalankan, **sepuluh merah**. Delapan pengukuran
peramban (`pendaftaran-lebih-bayar`, `pendaftaran-lebih-tercatat`,
`sewa-lebih-bayar` di 390/768/1280) **BERSIH, 0 `TIDAK SAH`**; ketiga PNG
dibuka dan dilihat.

### Tiga jebakan yang menggigit di putaran ini

1. **`@php(...)` sebaris mematahkan kompilasi Blade** di berkas sepanjang
   `pendaftaran/detail.blade.php`, dan galatnya "unexpected end of file" di
   baris TERAKHIR hasil kompilasi — bukan di tempat kesalahannya.
2. **Nama direktif yang ditulis mentah di dalam komentar Blade ikut dipanen.**
   Komentar yang menjelaskan jebakan nomor 1 justru memicu jebakan ini:
   penutupnya dipasangkan lebih awal dan bloknya putus.
   `BladePhpSebarisTest` yang menangkapnya — penjaga yang sudah ada, bekerja.
3. **Uji yang LOLOS HAMPA.** `$sewa->update(['total_tagihan' => 0])` ditelan
   diam-diam (bukan `$fillable`), lalu `forceFill()` meledak ("no such
   column") — `total_tagihan` pada penyewaan accessor, bukan kolom. Ketahuan
   bukan dari ujinya yang hijau, melainkan karena MUTASI atas cabang itu
   tidak menggigit. Yang benar: menolkan `estimasi_biaya`, dan menegaskan
   keadaannya dengan `expect(...)->toBe(0)` sebelum melanjutkan.

### Putaran kedua: pitanya dirapikan — 28 Des 2026

Pemilik proyek menunjuk pitanya di lebar penuh. Dua cacat, keduanya nyata:

1. **Jalur kosong selebar pita di kanan tombol.** Tombolnya ditumpuk di bawah
   kalimat, jadi di 1280px lebih dari seribu piksel menganga tepat di bawah
   teks yang baru saja memakai lebar penuh. Ditutup dengan menjadikan teks
   anak flex yang MELAR (`flex: 1 1 280px`) dan tombol anak seukuran isinya —
   tombolnya terdorong ke tepi kanan, dan di bawah ±480px ia membungkus
   sendiri ke baris berikutnya tanpa satu pun media query.
2. **Ikon dompetnya UNGU di atas latar coklat.** Lembar dasbor memberi setiap
   `i.bi` di dalam `.dsb-tombol` warna `var(--ikon, #7c3aed)`, dan aturan itu
   menang atas `color` milik tombolnya karena menyebut elemennya langsung.
   Bentuk `is-utama` sudah lama menambalnya dengan cara yang sama, jadi
   `.pd-lebih-tombol > i.bi { color: #fff }` bukan kekecualian baru.

Perbaikan ketiga yang tidak diminta tapi ikut: kalimatnya dipecah jadi
**judul tebal berisi nominalnya** + keterangan di bawahnya. Sebelumnya angka
yang menentukan tindakan admin terbenam di tengah kalimat empat baris, dan
yang terbaca lebih dulu justru sebabnya.

**Satu lubang pindah tempat sebelum tertutup.** Setelah pitanya dibuat
membungkus, di 390px ikonnya berdiri SENDIRIAN di baris pertama dengan jalur
kosong selebar pita di kanannya — lubang yang sama, cuma pindah. Terukur,
bukan terlihat. Ditutup dengan pembungkus `.pd-lebih-badan`: yang membungkus
isinya saja, jadi ikon tidak pernah ikut dan tombol yang turun jatuh sejajar
teks (terukur: `x` tombol = `x` teks = 42px).

**Angka putaran ini.** `pint` PASS 1089 berkas, **4522 lulus / 7 merah**
`Auth\*` (plus KopPdf yang labil). Tujuh mutasi, **tujuh merah** — termasuk
dua atas cacat di atas: tombol yang ditumpuk lagi, dan ikon yang kembali
ungu. Sembilan pengukuran (tiga tangkapan × 390/768/1280) **BERSIH, 0
`TIDAK SAH`**; `sisaKananAksi` 1px di 1280, dan ketiga PNG dilihat.

### Masih terbuka

- `catatPembayaranManual()` tetap TIDAK bertanya saat transfer yang dicatat
  melebihi tagihan. Yang dibangun di sini jaring sesudahnya, bukan pagar di
  pintunya. Menambahkan pagar di situ berarti admin yang sedang mencocokkan
  mutasi rekening dihentikan di tengah jalan, dan itu keputusan tersendiri.
- Pintu DOKU (notifikasi pembayaran) juga tidak lewat `ubahStatus()`.
  Jaring yang sama menangkapnya, tapi tidak ada yang memberi tahu admin —
  pitanya baru terlihat kalau ada yang membuka halamannya.
- Daftar pesanan belum menandai mana yang punya kelebihan belum tercatat;
  sekarang hanya terlihat satu per satu di halaman detail.

## Titipan per orang menyebut PERNAH masuk & sudah terpakai — SELESAI 29 Des 2026

Pemilik proyek menunjuk daftar Pendaftaran Trip: tiga baris "joko" semuanya
berlencana **"punya titipan Rp 3.575.000"**, dan menghitung tangan memberi
angka lain. Diperiksa di basis data: nomor itu punya **tiga** baris titipan —
Rp 3.400.000 (tersedia), Rp 3.225.000 (TERPAKAI di OT-1911-QQ55TT), dan
Rp 175.000 (sisa pemecahannya). Jumlah semua **Rp 6.800.000**; jumlah yang
masih tersedia **Rp 3.575.000**. Keduanya benar.

Yang salah bukan angkanya, melainkan bahwa layar hanya menyebut SATU dari
ketiganya. Yang menghitung tangan tidak punya satu pun tempat untuk melihat
ke mana selisihnya pergi, jadi ia menyimpulkan layarnya keliru — dan sesudah
itu ia berhenti memercayai angka titipan sama sekali.

Daftar **per orang** kini menyebut ketiganya di kolom "Titipannya": sisa
sebagai angka utama, lalu `pernah masuk` / `sudah dipakai` /
`sudah dikembalikan` sebagai baris kedua. Angkanya **MENUTUP** — pernah =
sisa + terpakai + dikembalikan — dan itulah inti penjaganya, bukan sekadar
"angkanya ada".

**Tiga jebakan yang menggigit di putaran ini.**

1. **Alias SQL ditutupi accessor model.** `SUM(...) as terpakai` dibaca lewat
   `getTerpakaiAttribute()` yang mengembalikan BOOLEAN; `(int) false` = 0.
   Gejalanya persis seperti kueri benar dengan data kosong. Aliasnya kini
   berawalan `jml_`.
2. **Mutan yang lolos karena ujinya salah sasaran.** Mencabut saringan dari
   kueri riwayat tetap hijau — `whereIn` nomor sudah membatasi hasilnya, jadi
   pencarian lewat nama/nomor tidak pernah membuktikan saringan itu perlu.
   Yang membuktikannya pencarian lewat **asal pesanan**: satu orang bisa
   punya titipan dari dua pesanan. Ujinya diganti, mutannya merah.
3. **Komentar CSS ikut terkirim ke peramban.** `assertSee('pernah masuk')`
   hijau walau selnya kosong, karena frasa itu ada di komentar blok gayanya.
   Penandanya diganti jadi khas markah: `class="sl-orang-riwayat"` dan
   `pernah masuk <b>Rp 5.000.000</b>`. Pola `<th` juga ikut mencocok
   `<thead` — dihitung dari kelas kolomnya.

**Lebar kolom digeser, tidak ditambah.** 190/195/170/105 = 660, tetap sama
dengan sebelumnya, karena 660 itu batas dari pembungkus 681px di 768px.
`OrchaTitipanPerOrangTest` sekarang menjaga penjumlahannya dari sumbernya.

**Angka putaran ini.** Orcha: `pint` PASS, **2715 lulus / 0 merah**, mutasi
3 dari 4 merah (yang hijau setara — `groupBy` + `keyBy` sudah memilih baris
yang benar). lemon: `pint` PASS 1089 berkas, **4527 lulus / 7 merah
`Auth\*`**, mutasi **6 dari 6 merah**. `KopPdfBerulangTest` ikut merah di
suite penuh tapi **3 dari 3 hijau sendirian** — labil, dan berkas yang
disentuh putaran ini tidak bersinggungan dengannya. Tiga pengukuran
(390/768/1280) **BERSIH, 0 `TIDAK SAH`**; probe geometri: tidak ada teks
terpotong, bungkus di 768 `client=681 scroll=681 → gulirDalam=false`; PNG
1280 dan 390 dibuka dan dilihat.

### Masih terbuka

- Lencana "punya titipan Rp …" di **daftar Pendaftaran Trip** — tempat
  pertanyaannya lahir — masih menyebut sisa saja, tanpa petunjuk bahwa
  angkanya milik ORANG dan bukan milik pesanan di barisnya. Tiga baris "joko"
  berlencana angka yang sama membuatnya terbaca sebagai tiga titipan berbeda.
- `asal_kode` tetap tidak pernah dicocokkan ke pesanan: ketiga titipan di
  data nyata berasal dari `OT-0211-KD30MN`, yang tidak ada sebagai
  pendaftaran maupun penyewaan. Tidak ada yang memberi tahu siapa pun.

## Lencana titipan di daftar pesanan — SELESAI 29 Des 2026

Lanjutan langsung dari putaran sebelumnya, dan menutup butir "masih terbuka"
yang ditulis di sana. Lencananya menyebut "punya titipan Rp 3.575.000" pada
SETIAP baris milik orang yang sama, dan tiga angka yang sama berderet terbaca
sebagai tiga titipan yang berbeda. Lencananya tidak pernah salah — titipan
menempel pada NOMOR, bukan pada pesanan — tetapi tidak ada satu pun tanda
yang mengatakan begitu, dan pembacaan "tiga titipan" adalah yang paling wajar
kalau tidak ada yang membantahnya.

Tiga perubahan, dan masing-masing menjawab satu bagian keluhannya:

1. **Pemiliknya disebut.** Teks lencana `punya titipan Rp …` jadi
   `titipan pemesan Rp …`, dan keterangannya dibuka dengan "Angka ini milik
   PEMESANNYA, bukan pesanan ini."
2. **Pengulangannya diakui.** Kalau pemesan yang sama punya lebih dari satu
   baris BERLENCANA di halaman itu, lencananya mendapat baris kedua:
   `· satu titipan untuk N pesanannya`.
3. **Selisihnya dijelaskan.** Keterangannya menyebut `Pernah masuk Rp …,
   Rp … sudah dipakai` — angka yang membuat hitungan tangan ketemu. Tidak
   disebut kalau belum ada yang keluar.

Dipasang di daftar trip DAN daftar sewa. Repo ini sudah punya penjaga "dua
daftar, satu perlakuan", dan memperbaiki satu saja akan melanggarnya.

**Empat jebakan, tiga di antaranya terlihat hanya karena diukur atau dimutasi.**

1. **Blok `@php` bentuk panjang MEMATAHKAN kompilasi Blade** di berkas daftar
   pendaftaran. Galatnya "unexpected endif" jauh di bawah, dan seluruh
   wilayah komentar di sekitarnya ikut tergambar MENTAH sebagai teks.
   Perhitungannya pindah ke metode trait yang dipanggil dari view.
2. **Penjelas jadi KOLOM KETIGA.** `.dsb-lencana` inline-flex satu baris, jadi
   ikon, teks, dan penjelas berdiri berdampingan ±55px masing-masing dan
   nominalnya pecah tiga baris. `flex-wrap` saja tidak cukup — ikon lalu
   berdiri SENDIRIAN di baris pertama. Yang menutup keduanya pembungkus
   `.pd-titipan-isi` yang boleh menyusut. Keduanya terlihat di tangkapan
   1280px, tidak satu pun terdeteksi oleh ketujuh angka.
3. **Baris sewa BATAL ikut terhitung.** Lencana disembunyikan pada baris
   batal, tetapi barisnya tetap ada — jadi satu-satunya lencana yang
   tergambar berkata "satu titipan untuk 2 pesanannya" di halaman yang cuma
   menampilkan SATU. Ketahuan dari mutasi, bukan dari membaca kode:
   penjaganya versi pertama memakai dua baris milik orang BERBEDA dan lolos
   hampa. `pesananPerPemesan()` kini menerima penyaring milik layar.
4. **Komentar CSS ikut terkirim ke peramban — ketiga kalinya di dua putaran.**
   `not->toContain('satu titipan untuk')` merah atas layar yang benar, karena
   frasa itu ada di komentar aturan gayanya. **Aturan untuk putaran
   berikutnya: penanda uji atas layar lemon selalu bentuk MARKAH**
   (`class="…"`, tag lengkap), tidak pernah kalimat telanjang.

**Angka putaran ini.** Orcha: `pint` PASS, **2720 lulus / 0 merah**, mutasi
**6 dari 6 merah**; `PakaiSaldo::perNomor()` tetap SATU kueri (pagar
`tersedia()` pindah ke dalam CASE WHEN). lemon: `pint` PASS 1089 berkas,
**4535 lulus / 7 merah `Auth\*`**, mutasi **8 dari 8 merah**. Enam pengukuran
(dua tangkapan × 390/768/1280) **BERSIH, 0 `TIDAK SAH`**; PNG 1280 trip dan
sewa serta 390 trip dibuka dan dilihat. `KopPdfBerulangTest` ikut merah di
suite penuh dan **hijau 2 dari 2 sendirian** — labil, tidak bersinggungan
dengan berkas putaran ini.

### Masih terbuka

- `asal_kode` tetap tidak pernah dicocokkan ke pesanan. Di data nyata ketiga
  titipan berasal dari `OT-0211-KD30MN`, yang tidak ada sebagai pendaftaran
  maupun penyewaan — dan tidak ada yang memberi tahu siapa pun.
- Penjelas "satu titipan untuk N pesanannya" dihitung dari HALAMAN yang
  sedang tampil. Pesanan orang yang sama di halaman kedua tidak terhitung,
  jadi angkanya bisa menyebut 2 padahal orangnya punya 5. Tidak menyesatkan
  (ia memang bercerita tentang yang terlihat), tapi belum lengkap.

## Kelebihan bayar ditandai di daftar, lencana titipan hilang di baris lunas — SELESAI 29 Des 2026

Pertanyaan pemilik proyek yang melahirkannya: *"bukan nya titipan itu sisa dari
tagihan ya? OT-2412-A3GXPB tagihan Rp 1.710.000 yang dibayar 0, berarti bukan
masuk titipan."* Jawabannya tidak — titipan adalah dompet milik NOMOR
WhatsApp, bukan turunan satu pesanan — tetapi pertanyaannya membuka dua cacat
nyata di layarnya sendiri.

**Yang dikerjakan.**

1. **Baris yang kelebihan bayarnya belum tercatat diberi lencananya sendiri.**
   Ditemukan dari data pemilik proyek: `OT-2412-8KDTBM` berstatus LUNAS,
   tagihan Rp 675.000, uang masuk Rp 1.000.000 — dan Rp 325.000 yang masih
   kami pegang tidak tercatat sebagai kewajiban kepada siapa pun. Tombol
   "Simpan jadi titipan" sudah ada di halaman detail sejak putaran lalu; yang
   tidak ada adalah cara mengetahui pesanan MANA yang perlu dibuka. Lencana
   kuning didahulukan daripada lencana titipan karena ia menuntut TINDAKAN,
   sementara titipan cuma menawarkan kemudahan.
2. **Lencana titipan tidak lagi digambar di baris yang sudah lunas.** Ia
   menawarkan "uangnya bisa dipakai untuk pesanan ini"; pada pesanan lunas
   tawaran itu kosong, dan yang menerimanya membuka pesanan lalu tidak
   menemukan tombol apa pun. Dibaca dari ANGKA sisa tagihan, bukan statusnya.
   Baris lama dari Orcha yang belum mengirim kunci `kelebihan` dianggap MASIH
   bertagihan — lencana yang kelebihan masih bisa diabaikan, lencana yang
   hilang di seluruh layar tidak akan ada yang menyadarinya.
3. **Pengelompokan "satu titipan untuk N pesanannya" memakai kunci yang sudah
   dinormalkan Orcha**, bukan `whatsapp` apa adanya. `0812-3456-789` dan
   `628123456789` adalah orang yang sama, dan sebelum ini dihitung dua.

**Sisi Orcha** (commit `679acd2`): `KelebihanBayar::perPesanan()` +
`tempel()`, `TagihanPesanan::total()` dibuka jadi public supaya tidak ada
kueri per baris, `PakaiSaldo` ikut membawa `kunci`. Penjaga kueri lama
`toBe(1)` diganti penjaga PERTUMBUHAN (6 baris vs 12 baris harus sama dan
≤ 4) — angka tetap akan merah setiap kali satu kueri sah ditambahkan, dan
yang merah tanpa sebab mengajari orang mengubah angkanya tanpa membaca.

**Empat jebakan yang menggigit di putaran ini.**

1. **`>` di dalam kondisi `@if` mematahkan penanda morph Livewire.**
   `SupportMorphAwareIfStatement` menolak direktif yang teks sesudahnya memuat
   `>` sebelum `<` berikutnya, jadi `@if ((int) (…) > 0)` mendapat penanda
   pembuka sementara `@endif`-nya tidak — dan `PenandaMorphAdminTest` merah
   dengan pesan yang menunjuk baris HASIL kompilasi, bukan sumbernya.
   Kondisinya kini metode trait (`kelebihanBelumDicatat()`, `tawariTitipan()`),
   yang sekaligus membuat pagarnya ditulis sekali untuk dua layar.
2. **Uji kunci nomor LOLOS HAMPA.** Titipannya dibuat dengan `081234567890`
   (12 digit) melawan nomor pesanan `0812-3456-789` (11 digit) — keduanya
   tidak pernah cocok, jadi yang teruji justru bentuk NOL. Ketahuan dari
   mutasi, bukan dari membaca uji.
3. **Mutan "bentuk nol kehilangan kunci kelebihannya" HIJAU** karena cabang
   `?? $nol` tidak terjangkau: pesanan berharga 0 tetap masuk peta.
   `perPesanan()` kini melewati pesanan bertotal ≤ 0, sama seperti
   `TagihanPesanan::untuk()`.
4. **Mutan "baris sewa yang lunas tetap berlencana" HIJAU.** Syaratnya diketik
   dua kali, di dua berkas Blade, dan seluruh berkas uji lolos tanpa satu pun
   merah. Dua uji sewa ditambahkan; sesudah kondisinya pindah ke trait,
   keduanya menjaga satu sumber.

**Angka putaran ini.** Orcha: `pint` PASS, **2728 lulus / 10.730 assertion /
0 merah**, mutasi **8 dari 8 merah**. lemon: `pint` PASS 1089 berkas,
**4545 lulus / 7 merah `Auth\*`** (patokan), mutasi **4 dari 4 merah**.
Delapan pengukuran (dua tangkapan × 390/768/1280, plus dua ukur ulang 1280
sesudah kondisi pindah ke trait) **BERSIH, 0 `TIDAK SAH`**; PNG 1280 trip,
1280 sewa dan 390 trip dibuka dan dilihat.

### Masih terbuka sesudah putaran ini

- `catatPembayaranManual()` tetap tidak bertanya saat transfer melebihi
  tagihan, dan jalur DOKU juga tidak lewat `ubahStatus()` — jadi kelebihan
  bayar masih bisa lahir tanpa ada yang menawarkan mencatatnya. Lencana ini
  menambalnya di DAFTAR, bukan di sumbernya.
- Lencana kelebihan hanya muncul pada pesanan yang HARGANYA sudah ada.
  Pesanan tanpa harga dilewati, sama seperti `TagihanPesanan::untuk()`.

## Tangga /kebijakan-pengembalian MENGIKAT saat pembatalan — SELESAI 29 Des 2026

Permintaan pemilik proyek: *"ketika ada cust yang batal maka pengembalian dana
sesuai syarat dan ketentuan yang sudah ada di web yang ada di halaman
/kebijakan-pengembalian."*

**Keadaan sebelumnya.** Tangganya sudah dihitung `PerkiraanPotongan` dan
ditampilkan di kartu Tindak Lanjut, tetapi tidak mengikat apa pun. Satu-satunya
pagar pada nominal pengembalian adalah "tidak melebihi yang pernah dibayar"
(dikurangi bagian peserta yang tetap berangkat). Pembatalan H-2 yang menurut
kebijakan tidak mendapat pengembalian sama sekali tetap bisa dikembalikan
penuh, sekali klik, tanpa satu baris keterangan. Dan di kartu Pengembalian
Dana — tempat angkanya benar-benar diketik — tangganya tidak disebut sama
sekali; keterangannya cuma berbunyi "tidak boleh melebihi yang pernah dibayar".

**Yang dikerjakan.**

1. **`PerkiraanPotongan` menambah `kembali_kebijakan`**, dihitung dari usulan
   kebijakan dan TIDAK melihat `potongan_ditetapkan`. Inilah yang dipagari.
   `kembali` tidak bisa dipakai: ia sudah memperhitungkan keputusan tim, jadi
   menurunkan potongan jadi nol menaikkan pagarnya bersamaan — pagar yang
   bergeser mengikuti yang dipagari bukan pagar. Ada ujinya sendiri di kedua
   repo, dan mutasi membuktikannya.
2. **Orcha menolak nominal yang melampaui, kecuali ada alasan tertulis**
   minimal sepuluh huruf. Alasannya disimpan di kolom baru
   `alasan_di_luar_kebijakan` DAN di jejak audit — kolom bisa ditimpa
   pembetulan berikutnya, jejak tidak. Pesan penolakannya menyebut tangga yang
   berlaku, persennya, dan angkanya: pesan "tidak boleh" tanpa angka membuat
   admin menurunkan nominalnya sedikit demi sedikit sampai diterima, dan yang
   akhirnya tercatat bukan angka kebijakan melainkan tebakan terakhir.
3. **Pintunya sengaja TIDAK ditutup.** Kebijakannya sendiri menyebut tiga
   pengecualian: pembatalan dari pihak kami, unit rusak tanpa pengganti, dan
   kesepakatan menjadwal ulang. Yang dituntut cuma alasannya tertulis dan
   tersimpan, supaya pengecualian bisa dibedakan dari kelalaian saat dibaca
   kembali enam bulan kemudian.
4. **lemon menyebut dasarnya di tempat angkanya diketik**: "Menurut kebijakan
   (7 – 14 hari sebelum keberangkatan, potongan 50%), yang kembali paling
   banyak Rp 500.000." Medan alasannya muncul hanya saat angkanya melampaui —
   medan yang selalu berdiri di sana akan diisi "sesuai kesepakatan" setiap
   kali, lalu berhenti berarti pada yang sungguh perlu dibaca.
5. **Jalur "Titipkan saldonya" dipagari sendiri.** Ia tidak memakai isian
   transfer sama sekali — ia memakai hasil hitungan potongan di layar — jadi
   tanpa pagarnya sendiri uang yang melampaui kebijakan berangkat jadi titipan
   lewat pintu yang tidak pernah menanyakan apa-apa.

**Yang SENGAJA tidak dibangun.** Biaya sopir satu hari pada sewa dengan sopir
yang batal <24 jam (catatan_sewa butir 1) tidak dihitung: tarif sopirnya tidak
ada di data mana pun, dan menebaknya lebih buruk daripada menyerahkannya ke
tim. "Tidak datang tanpa kabar" tetap jatuh ke baris `jam_min: null` yang sudah
ada. Pembatalan dari pihak kami tidak dideteksi otomatis — itulah yang justru
dilayani jalur alasan.

**Dua uji yang LOLOS HAMPA dan ketahuan dari mutasi**, keduanya di sisi lemon:

1. `Http::assertSent` dengan syarat yang DIBALIK selalu lulus — ia lulus begitu
   ada satu permintaan yang cocok, dan permintaan `/rujukan` di awal halaman
   sudah memenuhi syarat terbaliknya. Yang benar `assertNotSent`.
2. `assertSee('Rp 500.000')` telanjang tetap ketemu walau keterangannya
   berhenti menyebut angkanya: angka yang sama muncul juga di kartu Tindak
   Lanjut di atasnya. Jarumnya kini markah (`class="pb-batas-kebijakan">`),
   sesuai aturan yang sudah dicatat dua putaran lalu.

**Angka putaran ini.** Orcha: `pint` PASS, **2739 lulus / 10.763 assertion /
0 merah**, mutasi **9 dari 9 merah**. lemon: `pint` PASS 1090 berkas,
**4555 lulus / 7 merah `Auth\*`** (patokan), mutasi **10 dari 10 merah**.
Tiga pengukuran `pembatalan-kebijakan` di 390/768/1280 **BERSIH, 0 `TIDAK
SAH`**; PNG 1280 dan 390 dibuka dan dilihat.

### Masih terbuka sesudah putaran ini

- Kebijakan sewa punya catatan "biaya sopir satu hari" yang tidak pernah
  dihitung sistem. Selama tarif sopir belum ada sebagai data, angka itu hanya
  hidup di kepala tim.
- `potongan_ditetapkan` tetap bebas diisi berapa pun lewat kartu Tindak
  Lanjut, dan itu disengaja: ia NIAT, bukan uang yang berpindah. Yang dipagari
  pencatatan transfernya. Kalau suatu saat potongan yang menyimpang perlu
  beralasan juga, tempatnya `ubahStatus()`.

## Penjelas "satu titipan untuk N pesanannya" menyebut N yang salah — SELESAI 29 Des 2026

Dilaporkan pemilik proyek dari layarnya sendiri, beberapa jam sesudah lencana
baris lunas dipasang: tiga pesanan atas satu nomor, yang pertama LUNAS. Lencana
titipan sudah benar hilang di baris lunas itu — tetapi dua lencana yang tersisa
tetap berkata **"satu titipan untuk 3 pesanannya"**.

Angka yang menyebut lebih banyak daripada yang terlihat menyuruh orang mencari
baris ketiga yang tidak ada di halaman itu, lalu membuka halaman berikutnya
untuk sesuatu yang memang bukan di sana.

**Cacat yang lahir DARI perbaikan sebelumnya.** Syaratnya diketik di dua
tempat: Blade yang menggambar lencananya, dan `pesananPerPemesan()` yang
menghitungnya. Hanya yang pertama ikut berubah. Penghitungnya kini membaca
`tawariTitipan()` yang sama, bukan menyalin syaratnya lagi — dua tempat yang
mengetik syarat yang sama adalah dua tempat yang akan menyimpang lagi pada
perubahan berikutnya.

**Yang tidak berubah, dan memang benar:** Rp 3.575.000 tetap tergambar di dua
baris yang masih bertagihan. Titipan itu nyata — dua baris di tabel titipan
(Rp 3.400.000 + Rp 175.000), keduanya belum terpakai — dan uangnya memang bisa
dipakai membayar kedua pesanan itu.

**Satu uji LOLOS HAMPA lagi, dua sebabnya sekaligus.** Fikstur `otdBarisTrip`
memberi nomor WhatsApp yang BERBEDA per baris (`'08120000000'.$id`), jadi tiga
baris uji terbaca sebagai tiga orang dan penjelasnya memang tidak pernah
muncul. Dan jarum `not->toContain('satu titipan untuk')` merah atas layar yang
benar, karena frasa itu ada di komentar aturan gayanya — **ketiga kalinya
komentar bocor ke peramban**, persis seperti yang sudah dicatat dua putaran
lalu. Jarumnya kini `class="pd-titipan-bersama"`.

**Angka.** lemon: `pint` PASS 1090 berkas, **4556 lulus / 7 merah `Auth\*`**
(patokan; `KopPdfBerulangTest` ikut merah di suite penuh dan **hijau sendirian,
6 lulus / 865 assertion** — labil, tidak bersinggungan). Mutasi **2 dari 2
merah**, dan mutan pertama adalah PERSIS kode sebelum perbaikan. Tiga
pengukuran 390/768/1280 **BERSIH, 0 `TIDAK SAH`**; PNG 1280 dibuka dan dilihat
— dua lencana, keduanya menyebut 2.

## Lencana titipan: pil empat baris jadi kotak tiga baris — SELESAI 29 Des 2026

Dilaporkan pemilik proyek dengan tangkapan layarnya: lencana titipan di daftar
Pendaftaran Trip membungkus jadi empat baris di dalam pil, dengan titik pemisah
"·" menggantung di awal baris ketiga dan tepi kanan compang-camping.

**Yang salah bentuknya, bukan isinya.** `.dsb-lencana` membulat 999px dan
berjarak dalam 3px — keduanya benar untuk lencana SATU BARIS. Pada kotak
setinggi 81px, lengkung penuh menyisakan empat pojok kosong selebar ±18px yang
tidak bisa diisi apa pun, dan jarak atas-bawah yang lebih kecil daripada jarak
antar-barisnya sendiri membuat teksnya terbaca kesempitan.

**Lima hal, semuanya diukur lebih dulu — kolom Keadaan cuma memberi 142px:**

1. Pil 999px → kotak 11px, jarak dalam 6px 8px. Radiusnya menyamai `.pd-catatan`
   di layar yang sama.
2. Ikon pindah ke DALAM blok teks. Sebagai kolom tersendiri ia mengambil 20px
   dari 142px yang ada — sepertujuh — dan menyisakan jalur kosong setinggi dua
   baris di bawahnya.
3. Titik pemisah "·" dicabut, diganti garis rambut selebar blok teksnya. Titik
   itu peninggalan bentuk sebaris; di awal baris ia tidak memisahkan apa pun.
   Garisnya sekaligus memberi tepi kanan yang lurus.
4. Renggang huruf .03em dicabut dari baris keterangan. Itu yang memutuskan satu
   baris atau dua: "menunggu dikembalikan" 129px dengan renggang, 122px tanpa,
   melawan lebar dalam 124px. Ukurannya TIDAK ikut dikecilkan — keterangan 9px
   berhenti dibaca sama sekali.
5. Kalimat penjelasnya dipendekkan: "satu titipan untuk N pesanannya" (171px,
   selalu dua baris) → "satu titipan, N pesanan" (122px). "satu titipan" tetap
   di depan — itu yang menahan orang menjumlahkan. Kalimat utuhnya tetap ada di
   `title` lencananya. Ikut dipendekkan "belum dicatat jadi titipan" → "belum
   jadi titipan". Kedua layar memakai kalimat yang sama.

Hasilnya keempat lencana **142×67, tiga baris, seragam** — sebelumnya 81px dan
75px bercampur. Di 390px (kartu) jadi dua baris, 195×50.

**`text-wrap: balance` dipasang lalu DICABUT lagi** setelah dilihat hasilnya:
pada lencana kelebihan bayar ia membagi "kelebihan bayar Rp 325.000" jadi
"kelebihan" + "bayar Rp 325.000", menyisakan separuh baris pertama kosong.
Pembagian serakah bawaannya yang benar di sini. Angka nol tidak menangkap ini —
hanya membuka PNG-nya yang menangkap.

**Penjaga yang LOLOS HAMPA, ditemukan lewat mutasi.** `toMatch` yang menjaga
kedudukan penjelas memakai `.*?` di antara nominal dan penjelasnya — itu
menjaga URUTAN, bukan KEDUDUKAN, jadi menyisipkan `</span>` di antaranya (persis
cacat yang hendak dicegah) tetap lolos. Diganti `(?:(?!<\/span>).)*?`. Bukan
`[^<]*`: penanda morph Livewire berdiri di antaranya, dan bentuk itu merah atas
layar yang benar — sudah dicoba. Ditambah dua penjaga baru atas titik yang
menggantung, satu per layar.

**Komentar bocor ke peramban lagi, keempat kalinya**, dan kali ini di komentar
yang saya tulis sendiri untuk menjelaskan ukurannya: kalimat contoh di dalam
`<style>` membuat `not->toContain('titipan pemesan Rp 3.575.000')` merah atas
layar yang benar. Aturannya sekarang ditulis di komentar itu sendiri — jangan
menyalin kalimat layar ke dalam komentar CSS.

**Angka.** `pint` PASS 1090 berkas. `OrchaTitipanDiDaftarTest` 27 lulus /
50 assertion (+2 pratinjau). Mutasi **5 dari 6 merah**; yang HIJAU membongkar
penjaga `.*?` di atas, dan sesudah diperbaiki keenamnya merah. Pengukuran
390/768/1280 untuk daftar trip DAN daftar sewa: **enam baris BERSIH, 0 `TIDAK
SAH`**, pembungkus tabel 878/878 tanpa gulir dalam. PNG 1280 dan 390 dibuka dan
dilihat.

## Kode pesanan: jenis trip terbaca di layar, kodenya dikunci — SELESAI 30 Des 2026

Dari pertanyaan pemilik proyek: "kode private trip apa, apakah OT juga? Lalu
bagaimana kalau dari awalnya open trip lalu pindah private trip, dan
sebaliknya?"

**Jawabannya, dibaca dari kode dan dari basis data lokal:** ya, `OT-` juga.
Hanya ada dua pembangkit kode pesanan — `KodePesanan::untuk('OT')` di
`PendaftaranOpenTrip` dan `'SK'` di `PenyewaanKendaraan`. "Open trip" dan
"private trip" bukan sifat pesanannya melainkan `category` milik PAKETNYA, dan
pendaftarannya satu tabel, satu layar, satu awalan. Terhitung di DB lokal: 23
pendaftaran di paket `open_trip`, **3 di paket `private_trip`, ketiganya
ber-kode `OT-`**. Yang punya kode sendiri cuma RAB (`RAB-ymm-XXXX`), dan begitu
disetujui ia melahirkan pendaftaran ber-kode `OT-` (contoh nyata:
`RAB-2610-TUSA` → `OT-0612-BUMXEC`).

Pindah dua arah lewat `pindahPaket()` **tidak mengubah kode**, dan itu memang
benar: kode sudah ada di email, kwitansi, dan WhatsApp pelanggan, dan
`KonfirmasiPembayaran`, `Angsuran`, `RiwayatKesehatan`, `TautanPendek`,
`SaldoPelanggan.asal_kode`, serta `JejakAudit.kode` semuanya menaut lewat KODE.

Tiga konsekuensinya dikerjakan sekaligus:

**(a) Jenisnya sekarang terbaca di tempat kodenya muncul.** Lencana jenis sudah
ada di DAFTAR tetapi tidak pernah diuji, dan di DETAIL tidak ada sama sekali —
padahal di situlah keputusan diambil, dan ke situlah tautan jejak audit
mendarat. Tabel ikon-dan-warnanya pindah ke `MemanggilOrcha::jenisPaket()` dan
dipakai dua layar; dua tabel sejajar akan menyimpang begitu kategori keempat
lahir.

**(b) Rombongan privat yang ditinggalkan kosong ditutup sendiri.** Pindah masuk
ke private membuat paket + tanggal sendiri (kuota dipatok sejumlah rombongan
itu); pindah keluar lagi meninggalkan tanggal itu berdiri tanpa penghuni, dan
ia tetap muncul di pemilih tanggal — mengundang orang berikutnya masuk ke
rombongan keluarga lain. `RombonganPrivatKosong::tutup()` menonaktifkannya,
BUKAN menghapusnya, hanya untuk paket `private_trip`, hanya bila tidak ada lagi
satu pun pendaftaran, di DALAM transaksi, dan tercatat di jejak audit.

**(c) Kode yang sudah terbit tidak bisa lagi diganti.** `static::updating` di
kedua model melempar `KodePesananTidakBolehBerubah`. `kode` sengaja dibiarkan
fillable — hampir dua ratus pemanggil `create()` di uji dan seeder menetapkan
kodenya sendiri, dan yang berbahaya bukan menetapkannya saat lahir melainkan
menggantinya sesudah beredar.

### Empat jebakan yang menggigit, dan tiga di antaranya DIAM

1. **Duplikat `" 2.php"` di folder migrasi merahkan SELURUH suite Orcha.**
   Finder/iCloud meninggalkan salinan byte-demi-byte, `.gitignore` menampisnya
   (`* [0-9].php`) sehingga ia tidak pernah muncul di `git status` — tetapi
   migrator memindai DIREKTORI, bukan git. Migrasinya jalan dua kali dan
   galatnya menunjuk baris migrasi, bukan sebabnya. Pohon kerjanya bersih, dan
   itu yang membuatnya sulit dipercaya. Berkas duplikatnya dibuang, dan
   `MigrasiTanpaSalinanGandaTest` berdiri supaya ia bersuara lain kali.
2. **Nama direktif berawalan at DI DALAM komentar Blade bertindak seperti
   kode.** Komentar yang saya tulis untuk menjelaskan pilihan bentuk blok
   menyebut nama direktifnya dan menuliskan tag PHP sebagai contoh. Penyusun
   Blade mencari blok kode SEBELUM komentar dibuang, dan tokenisasinya memakai
   `token_get_all` — jadi contoh di dalam komentar menelan belasan baris di
   bawahnya, termasuk lencana yang baru dipasang. Gejalanya "Undefined variable
   `$tabDetail`" enam ratus baris di bawah, dan 16 uji halaman detail merah
   sekaligus.
3. **Bentuk sebaris berkurung untuk blok kode GAGAL di
   `pendaftaran/detail.blade.php`** — tersusun jadi tag pembuka PHP tanpa
   penutup. Bentuk yang sama berhasil di `pendaftaran/index.blade.php`, jadi
   bukan ekspresinya. Pakai bentuk blok di berkas detail.
4. **`Http::fake()` yang dipanggil dua kali MENUMPUK stub**, dan yang pertama
   tetap yang menjawab. Uji tiga-kategori memanggilnya tiga kali dan ketiga
   render mendapat kategori yang sama — lolos sambil tidak menguji apa pun.
   Closure yang membaca keadaan terbaru menutupnya. Bentuk yang sama persis
   menggigit di Orcha dua putaran lalu.

**Angka.** Orcha: `pint` PASS, **2750 lulus / 10.794 assertion / 0 merah**;
mutasi **8 dari 8 merah** — yang kesembilan HIJAU dan membongkar satu syarat
MATI di `pindahPaket` (`$rombonganAsal !== keberangkatan_id`, yang sudah
diperiksa `tutup()` dengan lebih benar), syarat itu dicabut. lemon: `pint` PASS
1091 berkas, **4565 lulus / 15.948 assertion / 7 merah `Auth\*`** (patokan;
`tests/Feature/Auth` sendirian juga 7 merah). Mutasi lemon **7 dari 7 merah** —
yang pertama HIJAU dan membongkar jarum `toContain('Private Trip')` yang juga
cocok dengan NAMA paketnya. Pengukuran kepala detail 390/768/1280 **BERSIH, 0
`TIDAK SAH`**; PNG 1280 dan 390 dibuka dan dilihat.

## Kategori keempat: Event Kantor — SELESAI 30 Des 2026

Gathering, outing, dan family day kantor sudah lama dijual tetapi dicatat
sebagai open trip atau private trip. Bentuk perjalanannya memang mirip private
trip; yang membedakan siapa yang membayar — kantor minta kwitansi atas nama
perusahaan, dan laporannya ditanya per tahun anggaran. Tanpa kategorinya
sendiri, tidak ada satu layar pun yang bisa menjawab "tahun ini berapa
rombongan kantor".

`tbl_travel_package.category` sudah `varchar(30)`, bukan enum — **tidak ada
migrasi**. Hampir seluruh aplikasi membaca `config('orcha.kategori_paket')`,
jadi yang perlu dikerjakan justru tempat yang MENGETIK daftarnya sendiri.

Orcha (`7672aae`):

- `config/orcha.php` — `kategori_paket` + `keperluan_kontak`.
- `PembatalanResource::jenisPesanan()` — daftar putih yang diketik diganti
  pembacaan config. Sebelumnya pembatalan event kantor jatuh ke `open_trip`
  tanpa galat, jadi saringan "open trip" menghitungnya sebagai open trip.
- Dua `#[Rule('required|in:…')]` di formulir paket.
- Keterangan kategori di katalog publik + `lang/en.json`.
- `data-hero-subtitle` pada `x-page-hero`: pegangan uji yang tidak ikut
  berubah saat kelas Tailwind-nya disetel ulang.

lemon:

- `MemanggilOrcha::jenisPaket()` — `bi-building-fill` + `#1d4ed8` (5,56:1 di
  atas tint 12%-nya sendiri; biru-800 `#1e40af` kontrasnya lebih tinggi tetapi
  sedarah dengan ungu private trip, dan justru kedua jenis itu yang paling
  mudah tertukar).
- `OrchaDaftarkanRombongan`: tab keempat, bawaan cara isi peserta **Tempel**
  (tiga puluh nama karyawan datang sebagai satu blok, sama seperti study
  tour), contoh pemesan berupa nama kantor, contoh titik jemput "Halaman
  kantor". Pendamping gratis TETAP milik study tour — kantor membayar seluruh
  pesertanya.
- `OrchaPembatalanList::pilihanJenis()` cadangan, `BalasanPesanKontak`
  perihal + balasan terpandu.
- `OrchaKategoriSeragamTest` baru: keempat tabel kategori di lemon diperiksa
  dari SATU sumber (daftar tab), jadi kategori kelima tidak bisa ditambahkan
  setengah-setengah.

Terukur: tab empat ruas 208px di 1280, 161px di 768 (sebaris, tidak ada yang
terpotong, angka di tiap ruas terlihat), ditumpuk 277×44px di 390. Tujuh angka
nol di ketiga lebar untuk `daftarkan-event-kantor` dan
`detail-jenis-event-kantor`. Mutasi: 5/5 merah di Orcha, 8/8 merah di lemon.

### Yang SENGAJA tidak dikerjakan

- **Kodenya tetap `OT-`.** Lihat butir di bawah.
- **DP-nya memakai persen standar**, bukan persen sendiri seperti study tour
  (`dp_persen_study_tour`). Belum ada yang meminta, dan persen keempat berarti
  satu angka lagi yang harus dijaga sinkron di dua repo.
- **Paket event kantor yang sudah terlanjur dicatat sebagai private trip tidak
  dipindahkan.** Memindahkannya mengubah angka laporan lama tanpa jejak;
  kalau memang diinginkan, itu pekerjaan tersendiri dengan daftar yang
  diperiksa satu per satu lebih dulu.

## Awalan kode per jenis (`ST-`, `EK-`) — DIPUTUSKAN: TIDAK, tetap `OT-`

Pertanyaan pemilik proyek 30 Des 2026, menyusul penambahan Event Kantor, dan
dijawabnya hari itu juga: **"jangan, biarkan kodenya tetap OT-"**. Jadi butir
ini tertutup, bukan tertunda — jangan dibuka lagi tanpa permintaan baru.

Keputusannya direkam sebagai UJI, bukan hanya di sini: `KodePesananTetapTest`
("kode pendaftaran dibuat dengan awalan OT, apa pun kategori paketnya")
sekarang memutari seluruh kategori di config, jadi kategori berikutnya ikut
terjaga sejak baris pertama ia ada. Mutasi "awalan EK- untuk event kantor"
membuatnya merah — dibuktikan, bukan diduga.

Alasannya disalin ke komentar uji itu supaya terbaca di tempat orang akan
tergoda mengubahnya. Yang tercatat di bawah ini bahan pertimbangannya.

Keadaan sekarang: hanya ada DUA pembangkit kode pesanan —
`KodePesanan::untuk('OT')` untuk semua pendaftaran trip (jenis apa pun) dan
`KodePesanan::untuk('SK')` untuk sewa kendaraan. Kodenya dibekukan saat lahir
dan sejak `c006b1a` tidak bisa berubah sama sekali.

Yang membuatnya bukan keputusan sepele:

1. **`pindahPaket()` memindahkan pendaftaran antar jenis**, dan kodenya tidak
   ikut. Awalan per-jenis akan jadi BOHONG begitu ada satu yang dipindah —
   `ST-…` yang sekarang event kantor. Penanda yang kadang benar lebih
   merugikan daripada penanda netral, karena orang berhenti memeriksanya.
2. **Pesanan lama tetap `OT-`.** Dua study tour yang sudah ada tidak bisa
   diganti kodenya (ada di email, kwitansi, dan percakapan pelanggan; beberapa
   tabel menaut lewat kode). Jadi selamanya ada dua populasi, dan mencari
   "ST-" tidak menemukan yang lama.
3. Beberapa tempat merutekan lewat awalan `OT-`/`SK-`
   (mis. `PembatalanResource::jenisPesanan()`); semuanya perlu diperiksa.

Yang sudah dikerjakan sebagai gantinya: jenisnya terbaca sebagai lencana di
daftar DAN di halaman detail, tepat di sebelah kodenya.

## Titipan membantu DP/pelunasan/cicilan — SELESAI sebagian, sisanya di bawah

Pertanyaan pemilik proyek 30 Des 2026: *"bagaimana jika pembayaran dp atau
pelunasan atau cicilan di bantu dengan biaya titipan? misal dp 500 ada titipan
300 maka cust tinggal melakukan pembayaran transfer atau doku 200"*.

Dibuktikan dulu dengan uji sekali-pakai, bukan diduga. Total Rp 1.000.000,
uang muka Rp 500.000, titipan Rp 300.000 dipakaikan admin:

| yang dipilih | sebelum | seharusnya |
|---|---|---|
| DP | Rp 700.000 | **Rp 200.000** |
| Pelunasan | Rp 700.000 | Rp 700.000 (sudah benar) |
| Cicilan termin 1 | kurang Rp 200.000 | sudah benar sejak awal |

Jadi pelunasan dan cicilan tidak pernah salah — `RencanaAngsuran::posisi()`
menurunkan kekurangan tiap termin dari uang yang sudah masuk, jadi titipan
ikut terhitung tanpa satu baris pun ditambahkan. Yang rusak cuma uang mukanya.

**Sudah dikerjakan** (Orcha `a2453dc`, lemon commit ini):

- Orcha `TagihanPesanan::nominalUntukJenis()` — uang muka yang sudah sebagian
  tertutup ditagih KEKURANGANNYA, dibatasi sisa tagihan.
- Orcha `jenis_disarankan` — "sudah < dp", bukan "sudah <= 0". Ini yang dibaca
  `SuratTagihan` dan Bantu Bayar saat admin tidak memilih jenisnya sendiri.
- Orcha halaman bayar pelanggan — pilihan "Uang Muka" tidak lagi HILANG begitu
  ada uang masuk; labelnya jadi "Sisa Uang Muka" dengan angka pembantunya.
- lemon — rumusnya dipindah ke satu pintu `MemanggilOrcha::nominalUangMuka()`,
  dipakai pil "Yang ditagih", nominal yang dibacakan, pesan WhatsApp, dan
  kedua layar sewa. Sebelumnya dihitung ulang di empat tempat.

**Yang BELUM, dan sengaja ditunda:**

- ~~**Layar Bantu Bayar tidak pernah menyebut titipan.**~~ **SELESAI**
  30 Des 2026, atas permintaan pemilik proyek hari itu juga ("ya pasang pita
  pakai titipan di bantu bayar"). Pita hijau-teal di kartu "Yang ditagih", DI
  ATAS pita "yang akan ditagihkan" — urutannya menentukan, karena tawarannya
  mengubah angka di bawahnya. Satu tombol, satu arti: pakai sebanyak yang
  muat, lewat dialog yang menyebut angkanya. Nominal sebagian tetap di
  halaman rincian, tempat kotak isian dan riwayat titipannya ada.
  Keadaan "punya titipan tetapi tidak ada yang muat" ikut disebut, bukan
  dihilangkan: pita yang lenyap tanpa sebab membuat admin mengira titipannya
  sudah terpakai.
- **Titipan bisa DILIMPAHKAN ke orang lain** — **SELESAI** 30 Des 2026.
  Pertanyaan pemilik proyek: *"bagaimana jika Joko punya titipan tetapi
  saudaranya Biwi ingin memakainya dan Joko memperbolehkan? untuk klaimnya
  pakai kode atau bagaimana?"*

  **Jawabannya bukan kode**, dan itu keputusan yang perlu dicatat supaya tidak
  diperdebatkan ulang. Kode adalah surat bawa: siapa pun yang membacanya
  membelanjakan uang Joko, ia hidup di screenshot dan di grup keluarga, dan
  tidak bisa dicabut setelah terlihat. Pertanyaan yang benar-benar datang
  setengah tahun kemudian juga bukan "kodenya benar atau tidak" melainkan
  **siapa yang mengizinkan** — dan kode menjawabnya dengan "siapa pun yang
  mengetiknya", yaitu tidak menjawab. Kode baru berguna kalau pelanggan
  mengklaim SENDIRI tanpa admin; Orcha tidak punya login pelanggan, admin
  selalu di tengah.

  Yang dibangun: **pelimpahan bernama** — admin mencatat dari siapa ke siapa,
  berapa, dengan **bukti izin WAJIB** (tangkapan percakapan atau surat), dan
  pemiliknya dikabari lewat surat supaya bisa membantah selagi uangnya masih
  bisa dipulangkan. Bisa dibatalkan selama penerimanya belum memakainya.

  Barisnya tidak dipindah: baris pemberi ditutup, baris penerima lahir baru,
  sisa pemberi berdiri sebagai baris ketiga — doktrin yang sama dengan dipakai
  dan dikembalikan. Pembatalannya pelimpahan BALIK lewat jalur yang sama
  persis, bukan membuka kembali baris yang sudah ditutup: sekali ada keadaan
  di mana kolom penutup kembali null, tidak satu pun kolom di tabel itu bisa
  dipercaya sebagai final.

  **EMPAT CACAT UANG ikut ketahuan**, dan semuanya satu bentuk — aturan
  "titipan yang masih bisa dipakai" ternyata dieja di EMPAT tempat, jadi
  menambah akhir keempat ke `scopeTersedia()` saja meninggalkan tiga tempat
  lain yang masih mengeja aturan lama:

  ```
  [BERAT] SaldoController::kembalikan — titipan yang sudah dilimpahkan masih
          bisa dikembalikan jadi uang
    Terjadi:   uangnya sudah berdiri sebagai titipan Biwi, tetapi transfer ke
               Joko tetap dicatat — kas berkurang untuk uang yang sudah bukan
               miliknya, sementara Biwi tetap bisa memakainya
    Rugi:      UANG SUNGGUHAN keluar rekening, dua kali atas satu uang

  [BERAT] PakaiSaldo::perNomor — SQL mentah ringkasan per orang mengeja
          "tersedia" sendiri, tanpa akhir keempat
    Terjadi:   lencana di daftar pesanan menjanjikan titipan yang sudah pindah
    Rugi:      admin membacakan angka itu ke pelanggan di telepon

  [SEDANG] SaldoController::destroy — baris yang sudah dilimpahkan bisa
          dihapus, meninggalkan baris penerima yatim (limpahan_dari_id
          menunjuk ke baris yang tidak ada) dan pembatalannya ikut mati

  [SEDANG] riwayat per orang tidak menyebut yang dilimpahkan, jadi "pernah
          dititipkan" tidak lagi sama dengan jumlah akhir-akhirnya — persis
          selisih tak terjelaskan yang sudah dipersoalkan 29 Des 2026
  ```

  Diperbaiki dengan satu sumber: `SaldoPelanggan::KOLOM_AKHIR` +
  `sqlTersedia()`. Akhir kelima nanti cukup ditambahkan di sana.

  **Satu kebocoran data nyaris lolos**: folder `limpahan` belum terdaftar di
  `BerkasRahasia::FOLDER`. Jalur PDF menyebut disk `rahasia` apa adanya,
  tetapi jalur GAMBAR memilih disknya lewat kelas itu — jadi justru bentuk
  yang paling sering dikirim admin (tangkapan percakapan WhatsApp, lengkap
  dengan nama, nomor, dan kalimat pribadi dua orang) yang akan mendarat di
  `/storage` dengan alamat permanen.

  Angkanya: `LimpahanTitipanTest` 22 lulus/92 assertion,
  `OrchaLimpahkanTitipanTest` 14 lulus/34 assertion, mutasi **12 dari 12
  merah** di Orcha, **12 dari 12 merah** di lemon, ditambah **4 dari 5 merah**
  untuk keempat lubang di atas. Tampilan: `titipan-limpahan` dan
  `titipan-limpahkan-jendela` tujuh angka nol di 390/768/1280, PNG dibuka dan
  dilihat.

  **Satu pagar yang TIDAK terjaga uji, dan itu disengaja**: pembacaan ulang di
  dalam kunci pada `kembalikan()`. Pagar di luar kunci menolak lebih dulu,
  jadi tidak ada muatan HTTP yang bisa mencapainya — mutasinya tetap hijau.
  Yang dijaganya BALAPAN, bukan muatan: dua permintaan yang tiba dalam
  milidetik yang sama sama-sama lolos pagar luar. Dicatat di komentar
  kodenya supaya tidak dihapus suatu hari karena "tidak ada uji yang merah".

- **Yang BELUM dibangun untuk pelimpahan, dan sengaja:**
  - **OTP ke nomor pemberi.** Lebih kuat daripada bukti chat, tetapi butuh
    gateway WA dan alur kedaluwarsa. Kalau nanti ada sengketa nyata, yang
    ditambahkan kode SEKALI PAKAI yang mati dalam 15 menit — bukan kode
    permanen, yang justru bentuk yang sudah ditolak di atas.
  - **Penerima tidak dikabari.** Emailnya diturunkan dari pesanan yang
    melahirkan uangnya, yaitu pesanan PEMBERI; penerima belum tentu punya
    pesanan saat pelimpahannya dicatat. Yang dikabari pemberinya, dan memang
    dialah yang bisa dirugikan.
  - **Pelimpahan berantai tidak dibatasi.** Biwi boleh melimpahkan lagi ke
    orang ketiga. Jejaknya tetap utuh satu demi satu, tetapi tidak ada layar
    yang menggambar rantainya sebagai rantai.

- **Titipan tidak dipakaikan OTOMATIS saat tagihan dibuat.** Sengaja: memakai
  titipan orang tanpa ia tahu adalah keputusan uang yang harus terlihat, dan
  `PakaiSaldo` sudah meninggalkan jejak atas nama siapa yang memakainya.
  Kalau pemilik proyek memintanya otomatis, yang perlu diputuskan lebih dulu:
  dipakai saat tagihan terbit, atau saat pembayarannya masuk.
- ~~**Sewa kendaraan belum diukur**, dan **pitanya belum dipasang di Bantu
  Bayar sewa**.~~ **SELESAI** 30 Des 2026 ("pasang juga di bantu bayar sewa").
  Dan bukan disalin: logikanya dipindah ke satu trait bersama,
  `Concerns\MemakaiTitipanPemesan`, gayanya ke `penyewaan/partials/bayar-gaya`
  yang memang sudah dipakai kedua halaman. Yang tinggal berbeda tiga hal —
  jalur Orcha-nya, nama properti jenis yang dipilih admin, dan satu kata
  ("Penyewa" alih-alih "Pemesan"). Dua salinan yang lahir berjarak sehari
  sudah cukup untuk berbeda, dan yang berbeda di sini WARNANYA: satu-satunya
  hal yang memberi tahu admin bahwa pita itu tawaran, bukan angka final.

  Satu cacat ikut ketahuan dan dibetulkan di jalan: baris kecil di bawah angka
  yang ditagih berbunyi "dari Rp 5.000.000" (total sewanya) untuk SEMUA
  keadaan uang muka. Salah begitu yang ditagih kekurangan uang muka —
  Rp 800.000 bukan bagian dari Rp 5.000.000 melainkan sisa dari Rp 1.500.000 —
  dan pesan WhatsApp-nya ikut salah: "Uang mukanya 30% = Rp 800.000", angka
  yang bukan 30% dari apa pun. Keduanya kini lewat `asalNominal()` dan
  `kalimatNominalDitransfer()` yang sama dengan layar trip.

  Angkanya: `OrchaSewaTest` 179 lulus/736 assertion (13 uji baru), mutasi
  **12 dari 12 merah**, `sewa-bantu-pita-titipan` tujuh angka nol di
  390/768/1280 dengan geometri pita yang SAMA PERSIS dengan layar trip
  (834×66, tombol 145×44, sisa kanan 1px) — bukti bahwa gayanya memang satu.

  Dua uji sempat hijau karena sebab yang salah dan sudah dibetulkan, keduanya
  tercatat di komentar berkas ujinya: `Http::sequence` yang habis sebelum
  tombolnya ditekan, dan `toContain('.pb-pita.pb-titipan')` yang ikut lolos
  atas `.pb-pita.pb-titipan-X`.
- ~~**Pita titipan belum ada di layar Catat Sewa / Daftarkan.**~~ **SELESAI**
  30 Des 2026 ("pasang juga di catat sewa dan daftarkan"). Dugaan lama di
  butir ini — "di sana pesanannya belum tersimpan, jadi tidak ada yang bisa
  dibayari titipan" — ternyata SALAH, dan itu yang membuat pekerjaannya kecil:
  pitanya tidak terbit di formulir, melainkan di **kartu tuntas** yang muncul
  SESUDAH Simpan. Di situ pesanannya sudah punya id, dan `pakai-saldo` bisa
  dipanggil persis seperti di Bantu bayar.

  Tidak ada salinan keempat: kedua layar memakai trait yang sama,
  `Concerns\MemakaiTitipanPemesan`, yang untuk keperluan ini tumbuh tiga kait
  — `tagihanSekarang()`, `sesudahTitipanDipakai()`, dan `ketUangMuka()` untuk
  label pil DP. Yang berbeda cuma jalur Orcha-nya, dari mana titipannya
  dibaca, dan satu kata ("Penyewa"/"Pemesan").

  **Orcha** ikut berubah satu baris: `PenyewaanController::store()` kini
  membalas `saldo_pemesan` bersama pesanannya. Tanpa itu Catat Sewa harus
  menembak satu permintaan lagi hanya untuk tahu penyewanya punya titipan —
  Daftarkan tidak butuh itu karena ia memang sudah `GET /pendaftaran/{id}`.

  **Satu cacat uang ikut ketahuan dan dibetulkan**, dan ini yang paling
  berharga dari putaran ini:

  ```
  [BERAT] OrchaDaftarkanRombongan.php — uang muka rombongan DITAGIH PENUH
          walau titipannya sudah menutup sebagiannya
    Munculkan: OrchaDaftarkanRombonganTest > "uang muka rombongan yang
               terbantu titipan"
    Terjadi:   nominalDitagih() memakai $tagihan['dp'] mentah, jadi tagihan
               Rp 7.875.000 tetap diminta penuh walau Rp 1.750.000 sudah masuk
               lewat titipan
    Seharusnya: lewat nominalUangMuka() — satu pintu yang sama dengan layar
               trip dan sewa, yang memotong apa yang sudah masuk
    Rugi:      uang. Pelanggan diminta membayar Rp 1.750.000 yang sudah ia
               bayar
  ```

  Layar ini memang tidak pernah dilewatkan rumus pintu-tunggal itu — bukan
  kemunduran, melainkan lubang yang sudah ada sejak uang mukanya dihitung di
  sana, dan baru terlihat ketika titipan membuat `sudah > 0` mungkin terjadi
  sebelum pembayaran pertama.

  Angkanya: `OrchaSewaBaruTest` 100 lulus/329 assertion (9 uji baru),
  `OrchaDaftarkanRombonganTest` 72 lulus/228 assertion (10 uji baru),
  `ApiCatatSewaTest` (Orcha) 12 lulus/36 assertion (3 uji baru), mutasi
  **13 dari 13 merah** di lemon dan **2 dari 2 merah** di Orcha.
  `sewa-catat-pita-titipan` dan `daftarkan-pita-titipan` tujuh angka nol di
  390/768/1280, geometri pita 834×66 dan 830×66 di 1280 (tombol 145×44,
  sisa kanan 1px) — sama dengan dua layar sebelumnya.

  Satu mutasi Orcha yang pertama dicoba EKUIVALEN (`+ []` pada larik yang
  sudah memuat kuncinya) dan karena itu tetap hijau tanpa membuktikan apa
  pun; diganti dengan yang benar-benar mengubah angkanya.

---

## Ubin "Total tagihan" sewa membantah kartu di bawahnya — SELESAI 30 Des 2026

Dilaporkan pemilik proyek dengan satu kalimat, dua tangkapan layar pesanan
SK-2312-6WXXE9 atas nama joko: *"sudah bayar pakai titipan kenapa masih ada
tagihan?"*

### Uangnya BENAR — yang salah yang tertulis

Diperiksa dulu, bukan diduga. Titipan Rp 400.000 masuk sebagai pembayaran
penuh, `tagihan.sisa` nol, `tagihan.lunas` benar, dan `pakaiSaldoSewa()`
memang memanggil `StatusPendaftaran::selaraskan()` sesudahnya. Kartu Tagihan
& Pembayaran di bawah sudah menulis **Lunas**.

```
[SEDANG] penyewaan/detail.blade.php:1521 — ubin "Total tagihan" di kepala
         halaman menampilkan total apa adanya dan tidak pernah menyebut
         berapa yang sudah masuk
  Munculkan: OrchaUbinTagihanSewaTest, dan pratinjau sewa-detail-lunas
  Terjadi:   ubinnya berbunyi "Rp 400.000" — PERSIS sama sebelum dan
             sesudah dibayar. Di deretan ubin yang isinya angka terutang,
             itu terbaca sebagai SISA
  Seharusnya: menyebut keadaan uangnya, seperti layar Pendaftaran Trip yang
             memakai TIGA ubin (total / sudah dibayar / belum dibayar) dan
             karena itu tidak pernah punya masalah ini
  Rugi:      bukan uang yang salah hitung, tapi keputusan yang salah: admin
             menagih orang yang sudah lunas. Dua tempat di SATU layar saling
             membantah, dan yang dipercaya yang di atas — karena itu yang
             terbaca lebih dulu
```

Yang dikerjakan: satu baris keterangan di bawah angkanya — **"Lunas — Rp
400.000 sudah masuk"** atau **"Sisa Rp 250.000 · sudah masuk Rp 150.000"** —
dan warna aksen ubinnya ikut keadaannya (hijau tua `#047857` saat lunas,
`#b45309` saat masih ada sisa; terukur 5,48:1 dan 5,02:1 di atas putih).
Diam total saat `tagihan` belum ada: *"Rp 0 sudah masuk"* pada pesanan yang
harganya belum dihitung adalah pernyataan tidak benar yang tampil seperti
hasil hitungan.

### Terukur

`OrchaUbinTagihanSewaTest` **6 uji baru**, berkasnya 88 lulus/303 assertion.
Mutasi **6 dari 6 merah**. `sewa-detail-lunas` (pratinjau baru) dan
`sewa-detail-tutup`: tujuh angka nol di 390/768/1280, tanpa `TIDAK SAH`.
Geometri keterangan 328×28 di 1280 dan 223×46 di 390, `terpotong: false`,
warna terbaca balik dari peramban `rgb(4,120,87)` / `rgb(180,83,9)`. Empat
PNG dipotong dan DILIHAT. Suite lemon 4652 lulus; merah tetap 7 `Auth\*`
(`users.role_id`) — patokan lama, bukan kemunduran.

### Dua jebakan yang menggigit di putaran ini

1. **`Http::fake()` MENUMPUK, dan yang cocok duluan yang menang.** Uji warna
   memanggil helper rendernya dua kali — lunas lalu sisa — dan mendapat
   jawaban PERTAMA dua-duanya. Jadi ia membandingkan satu keadaan dengan
   dirinya sendiri, dan tetap hijau ketika kelas warnanya dipaku jadi satu.
   Helper-nya sekarang melupakan stub lama (`Http::clearResolvedInstances()`
   + `forgetInstance()`) sebelum memasang yang baru.
2. **Nama kelas telanjang juga ada di LEMBAR GAYANYA.** `toContain('sw-tagihan-sisa')`
   atas seluruh HTML lulus apa pun yang digambar markahnya, karena CSS-nya
   inline di blade yang sama. Yang dipersoalkan letaknya, jadi yang diperiksa
   harus letaknya: `DOMXPath` ke dalam ubinnya, lalu baca atribut `class`.

### Masih terbuka

- ~~Lencana statusnya tetap berbunyi "DP Masuk" pada sewa yang sudah lunas.~~
  **DIPUTUSKAN & SELESAI** 30 Des 2026 — lihat bagian berikutnya.

---

## "DP Masuk" dibacakan "Sudah dibayar" saat sisanya nol — SELESAI 30 Des 2026

Keputusan pemilik proyek atas pertanyaan yang ditinggalkan putaran sebelumnya:
*"ganti labelnya jadi Sudah dibayar saat sisanya nol"* — bukan menambah status
`lunas` ke Orcha.

Itu keputusan yang tepat dan perlu dicatat alasannya. Enum `status_penyewaan`
dipakai saringan daftar, penghitung tab, dan alur serah terima; menambah satu
kunci di sana menyentuh ketiganya sekaligus demi satu kata. Keadaannya di basis
data tetap `dp_masuk`, dan memilih "Sudah dibayar" di kotak pilih mengirim
`dp_masuk` seperti sebelumnya.

### Aturannya di SATU tempat

`app/Support/LabelKeadaanSewa.php`. Tiga layar memakainya — rincian sewa,
daftar sewa, lembar serah terima — dan tiga salinan akan bercabang pada
perubahan pertama.

Tiga pagar, masing-masing karena kalimat yang salah lebih merugikan daripada
kalimat yang kurang:

1. **Hanya `dp_masuk`.** Sewa yang sudah `berjalan` atau `selesai` lebih tepat
   disebut begitu daripada disebut menurut uangnya.
2. **Totalnya harus lebih dari nol.** `lunas` bernilai BENAR juga saat totalnya
   nol — yaitu saat harganya belum ditentukan karena vendornya belum dipilih.
   "Sudah dibayar" di situ pernyataan tentang peristiwa yang tidak pernah
   terjadi. Pagar yang sama dirapatkan di ubin Total tagihan, yang sebelumnya
   akan berbunyi "Lunas — Rp 0 sudah masuk".
3. **Dirakit PER BARIS, bukan sekali untuk seluruh tabel.** Di daftar sewa satu
   larik `$pilihanStatus` melayani semua baris; dibacakan ulang sekali, baris
   yang belum lunas ikut berbunyi "Sudah dibayar" — kebohongan yang sama, cuma
   pindah baris.

### Nadanya ikut, dan itu bagian dari cacat yang sama

Amber berarti "masih ditunggu". Kotak yang menyatakan tagihannya beres sambil
berwarna menunggu membantah dirinya sendiri — persis keluhan yang memulai
putaran ini. Nada yang dipakai **salinan persis** milik `selesai`
(`#1f7a44` di atas `#e6f4ea`), bukan hijau baru: dua hijau berdekatan membuat
keduanya berhenti berarti. Aturannya dipaku pada `[data-status="dp_masuk"]`,
bukan pada `[data-lunas="1"]` sendirian — `data-lunas` dipasang di setiap kotak
pilih, dan aturan yang longgar akan menghijaukan pesanan BATAL yang tagihannya
nol.

### Terukur

`OrchaLabelSudahDibayarTest` **9 uji baru**, `OrchaSewaDaftarTest` 2 uji baru
(42 lulus/170 assertion), `OrchaUbinTagihanSewaTest` 1 uji baru (89 lulus/304
assertion). Mutasi **11 dari 11 merah**. Kotak pilih terukur 150×44 di 1280 dan
390, `terpotong: false`, kata terpilih "Sudah dibayar". `sewa-detail-lunas`
tujuh angka nol di 390/768/1280, PNG dilihat: kepala hijau, ubin hijau, satu
kalimat. Suite lemon 4664 lulus; merah tetap 7 `Auth\*`.

### Tiga jebakan yang menggigit, semuanya membuat penjaga lolos hampa

1. **`beforeEach()` Pest berlaku per BERKAS dan panggilan kedua MENGGANTI yang
   pertama.** Me-`require` dua berkas uji sekaligus mematikan penyiapan salah
   satunya: 15 merah berjamaah, tidak satu pun tentang hal yang diuji.
2. **Rujukan yang tidak di-fake membuat kotak pilih tergambar TANPA satu pun
   butir** — dan `toContain('Sudah dibayar')` tetap lulus dari tempat lain di
   halaman. Sekarang butirnya dibaca lewat `DOMXPath`, dan `utsLayar()`
   mem-fake `/rujukan`.
3. **Komentar CSS sampai utuh ke peramban.** Kalimat penjelas yang memuat kata
   "Sudah dibayar" di `gaya.blade.php` membuat satu uji lama yang menuntut kata
   itu TIDAK muncul di lembar serah terima langsung merah — di berkas yang
   tidak disentuh sama sekali. Jebakan ini sudah tercatat di repo ini
   sebelumnya dan tetap menggigit lagi.

---

## Pesan Kontak diseragamkan dengan Pendaftaran Trip — SELESAI 30 Des 2026

Permintaan pemilik proyek, satu kalimat di atas tangkapan layarnya: *"perbaiki
tampilan ini supaya seragam dengan pendaftaran trip"*.

Layar ini satu-satunya di jalur Calon Pelanggan yang masih memakai kartu
Bootstrap (`card rounded-4`, `row g-3`, `form-select`, `orcha-gulung`) di bawah
pita tab yang SUDAH berbahasa rupa `dsb-*`. Dua bahasa rupa dalam satu halaman,
dan sambungannya terlihat tepat di tengah layar.

Yang dikerjakan: kerangka `dsb-hero` + `dsb-rak`/`dsb-kartu`, saringan
`dsb-medan`/`dsb-label`/`dsb-isian` dengan kotak cari `rupa: dsb`, kepala
daftar `pt-daftar-kepala`, tabel `dsb-tabel` di dalam `dsb-tabel-bungkus`
dengan `dsb-tabel-utama`/`dsb-tabel-meta`/`dsb-tabel-samar`, lencana
`dsb-lencana`, tombol baris `dsb-tabel-btn`, keadaan kosong `dsb-kosong`, dan
penomoran di dalam `dsb-kartu-isi` — semuanya partial/kelas yang SUDAH dipakai
Pendaftaran Trip, bukan tiruan yang kebetulan mirip.

### Tiga cacat tata letak yang SEMUANYA lolos dari ketujuh angka

Ini bagian yang perlu diingat: pada ketiganya `ukur-pratinjau` melaporkan
**BERSIH** — tujuh angka nol di 390/768/1280 — dan ketiganya baru ketahuan
setelah PNG-nya dibuka dan kolomnya diukur sendiri lewat probe DOM.

```
[SEDANG] pesan/index.blade.php — kolom "Isi pesan" tergencet jadi 30px
  Munculkan: probe DOM atas lebar tiap <th> pada tangkapan menu-calon 1280
  Terjadi:   11rem+12rem+8,5rem+9,5rem dipatok + pengirim 22% menyisakan 30px
             untuk kolom yang dibiarkan `auto`; judulnya tergambar menimpa
             "MASUK" dan cuplikan pesannya tinggal satu huruf
  Seharusnya: lebar PERSEN semua, jumlahnya 100%
  Rugi:      tampilan — tapi isi pesan itu satu-satunya hal di baris ini yang
             memberi tahu admin perlu dibuka atau tidak
```

```
[SEDANG] pesan/index.blade.php — kolom AKSI terdorong keluar layar di 768px
  Munculkan: tangkapan menu-calon 768 dibuka dan dilihat
  Terjadi:   .dsb-tabel menyembunyikan .k-lebar (<1200) dan .k-sedang (<992),
             jadi enam kolom jadi tiga — tapi min-width tetap 870px sementara
             isi kartunya terukur 681px. Pembungkusnya menggulir mendatar dan
             tiga tombol aksinya di luar layar
  Seharusnya: min-width bertingkat mengikuti jumlah kolom yang tergambar
  Rugi:      alur macet. Tombol mata itu satu-satunya jalan membuka pesannya
```

```
[BERAT] pesan/index.blade.php — seluruh isi baris hilang di 390px
  Munculkan: tangkapan menu-calon 390 dibuka dan dilihat
  Terjadi:   .dsb-tabel melepas min-width-nya di bawah 768px (barisnya jadi
             kartu bertumpuk), tapi .ps-tabel punya kekhususan yang SAMA dan
             ditulis belakangan — jadi menang. Tabel tetap 870px di layar
             390px, isi tiap sel terdorong keluar kartu, dan yang tergambar
             cuma deretan judul KEADAAN/PENGIRIM/KEPERLUAN tanpa satu pun
             nilainya
  Seharusnya: aturan lebar .ps-tabel dibatasi ke >=768px
  Rugi:      data hilang dari layar. Di ponsel halaman ini praktis kosong
```

Pelajarannya bukan "alat ukurnya kurang": ketujuh angka memang tidak dirancang
menjawab "apakah kolomnya proporsional". Yang kurang membuka PNG-nya. Sejak
putaran ini probe lebar kolom disimpan di scratchpad dan dipakai untuk tiap
tabel baru.

### Terukur

Tiga uji penjaga baru di `OrchaDashboardTest` (lebar persen 100%, min-width
bertingkat menurun TEGAS, aturan tabel dibatasi >=768px) ditambah satu untuk
warna lencana yang dibagi dua bentuk. Mutasi **12 dari 12 merah** — dua di
antaranya HIJAU pada putaran pertama dan penjaganya diperbaiki:

1. `rsort()` lalu dibandingkan LOLOS untuk tiga angka yang sama, padahal tiga
   angka yang sama persis keadaan yang merusak. Diganti perbandingan tegas.
2. Tidak ada yang menuntut `.ps-keperluan` ikut diwarnai, jadi menyalin daftar
   warnanya ke satu layar tidak menghasilkan galat — dan uji lama "tiap
   keperluan punya warnanya sendiri" tetap hijau karena ia hanya membaca
   bentuk yang lama.

Tangkapan `menu-calon` diperkaya jadi tiga baris (panjang/pendek, dibaca/belum,
dengan dan tanpa email) dan kini mengukur ISI daftarnya, bukan bilah tabnya
saja. Tujuh angka nol di 390/768/1280 tanpa `TIDAK SAH`; kolom terukur
141/194/132/150/114/150 di 1280 dengan `gulung: false` dan `potong: []`, dan
681px tiga kolom di 768 juga tanpa gulung. Tiga PNG dibuka dan dilihat.
`pint` 1097 berkas lulus; suite lemon **4668 lulus**, merah tetap 7 `Auth\*`.

### Masih terbuka

- ~~**Halaman DETAIL pesan belum ikut dipindahkan.**~~ Dikerjakan 31 Des 2026
  atas permintaan "ya lanjutkan ke halaman detail pesan" — lihat bagian di
  bawah.
- Sisa 12 layar Orcha lain yang masih `partials/kepala` (armada, blog,
  daftar-tunggu, etalase, keuntungan, pelanggan, promo, rujukan, dan
  bagian-pemeriksaan).
- `OrchaBersihkanCariTest > "tombol di bilah saringan sama lebarnya"` DICURIGAI
  lolos hampa: ia memotong berkas pada kata `orcha-gulung`, dan Pendaftaran
  Trip tidak lagi memuat kata itu — `strpos` memulangkan false, `substr($isi,
  0, false)` memulangkan string kosong, dan tidak ada satu pun yang diperiksa.
  Belum diperbaiki di putaran ini karena bukan bagian dari yang diminta;
  dicatat supaya tidak terus hijau tanpa arti.


## Detail Pesan Kontak ikut dipindahkan ke dsb-* — SELESAI 31 Des 2026

Lanjutan permintaan sebelumnya ("ya lanjutkan ke halaman detail pesan").
`pesan/detail.blade.php` ditulis ulang: `dsb-hero` untuk kepala, `.orcha-bilah`
bersama untuk empat tombolnya, `dsb-rak` + `dsb-kartu k-8/k-4` untuk Isi Pesan
& Pengirim, dan `dsb-kartu k-6` berpasangan untuk Pesanan Pengirim & Pesan
Lain. Keadaan kosong memakai `dsb-kosong`, pita galat memakai `galat-dsb`.
Perbuatannya tidak disentuh: `tandaiDibaca`, `pesanWa()`, `tautanWa()`,
`data-wa-pesan`, dan `partials/salin-wa` tetap apa adanya.

Yang SENGAJA tidak dibangun: bilah tab Calon Pelanggan tidak dibawa ke halaman
detail (detail pendaftaran juga tidak punya), dan tidak ada satu pun perubahan
di sisi Orcha.

### Empat cacat yang ditemukan sendiri sesudah selesai — tiga tidak terlihat dari tujuh angka

1. **`wire:loading` tidak pernah tersembunyi.** Livewire menyembunyikannya
   lewat `[wire\:loading][wire\:loading] { display: none }` yang disuntik di
   kepala halaman — kekhususan 0,2,0. `.ps-rinci .ps-tombol-isi { display:
   inline-flex }` juga 0,2,0 dan ditulis belakangan, jadi MENANG: tombolnya
   berbunyi "Tandai Dibaca ⟳ Menyimpan…" sekaligus, selamanya, di produksi.
   Tujuh angkanya tetap nol. Ketahuan dari PNG-nya. Kelas tata letaknya
   dipindah ke anak, dan penjaganya UMUM: ia mengumpulkan kelas mana saja yang
   diberi `display` oleh lembar gaya layar ini lalu menuntut tak satu pun
   menempel pada simpul ber-`wire:loading`.
2. **Petak putih di bawah baris terakhir.** Kartu berdampingan direntangkan
   sama tinggi, dan daftar yang barisnya lebih sedikit menyisakan ±120px putih
   di kartu Pesan Lain (terukur di 1280), ±100px di kartu Pengirim. Barisnya
   dibuat ikut memanjang (`flex: 1 1 auto`), jadi tinggi kartu habis terpakai.
3. **Titik pemisah "·" mendarat sendirian di satu baris** di 390px, di antara
   nama paket dan tanggal mulainya. Dijadikan `::before` milik butir
   berikutnya, ia cuma berpindah jadi titik yang MENGAWALI baris — salah
   dengan cara yang sama. Lebar mana yang membungkus tidak bisa ditebak
   (kartunya ±430px di 1280, ±300px di 390), jadi yang diperbaiki bentuknya:
   dua keterangan, dua baris, tanpa pemisah, di lebar berapa pun.
4. **Kartu Pesan Lain dulu di balik `@if ($lain)`** dan hilang sama sekali
   untuk pengirim yang baru pertama menulis — meninggalkan kartu Pesanan
   sendirian selebar setengah rak. Sekarang ia selalu tergambar dengan
   keadaan kosong "Baru pertama kali menulis", yang juga keterangan berguna.

### Yang dijalankan

`tests/Feature/OrchaPesanRinciTest.php` BARU, 11 uji — layar ini sebelumnya
tidak punya satu pun. Mutasi **14 dari 14 merah**, dua di antaranya hijau pada
putaran pertama:

1. Mutasi "kartu Pesan Lain hilang saat kosong" cuma menambah kelas tanpa
   menyembunyikan apa pun — mutasi yang setara tidak membuktikan apa-apa.
   Diganti mutasi yang benar-benar membungkus kartunya dengan `@if ($lain)`.
2. Jarum `'<div class="dsb-daftar">'` apa adanya LOLOS saat daftar pesanan
   dibalikkan jadi `row g-3`, karena kartu Pesan Lain di sebelahnya masih
   daftar baris. Penjaganya diganti dua kueri XPath yang masing-masing
   menuntut ISI daftarnya.

Lima uji lama di `OrchaDashboardTest` ikut dibetulkan — empat MERAH karena
masih menuntut markah Bootstrap (`orcha-bagian-kepala`, `orcha-kartu-tindakan`,
`orcha-aksi-sewa`, judul "Pesan Lain dari Pengirim Ini"), satu hijau tetapi
premisnya sudah salah (ia menuntut kartu Pesan Lain HILANG saat kosong).
Keduanya ditulis ulang menuntut bentuk yang baru.

`.orcha-lencana-keperluan` dan `.orcha-status-pesan` DIHAPUS dari
`partials/gaya`: sesudah layar terakhir yang memakainya pindah, tidak ada satu
pun markah yang menyentuhnya. Menambahkan `.ps-keperluan` ke blok bentuk lama
sempat dicoba dan DIBATALKAN — blok itu menetapkan `font-size: .72rem` dan
`padding: .22rem .6rem`, yang akan MENIMPA ukuran `.dsb-lencana` di kedua layar
sekaligus karena `partials/gaya` dimuat sesudah `dasbor-gaya`.

Dua jebakan penulisan uji menggigit lagi di putaran ini dan ditandai di
tempatnya: `expect()->toContain($jarum, $pesan)` memperlakukan pesannya sebagai
jarum KEDUA (yang positif merah selamanya, yang `->not` lolos hampa — dipakai
`assertStringContainsString` sebagai gantinya), dan jarum berupa nama kelas
telanjang ikut cocok dengan KOMENTAR di lembar gaya bersama; jarumnya diganti
markah atau pemilih.

Tangkapan baru `pesan-rinci` (belum dibaca, empat tombol, riwayat penuh) dan
`pesan-rinci-sepi` (sudah dibaca, tiga tombol, dua kartu riwayat kosong
berdampingan) di `PratinjauPesanRinciTest`. Tujuh angka **nol** di 390/768/1280
untuk keduanya, tanpa `TIDAK SAH`; empat PNG dibuka dan dilihat. Tombol terukur
206px seragam di 1280 dan dua-dua di 390, `potong: []`.

---

## Pesan Kontak — kotak masuknya (31 Des 2026)

Lanjutan dari halaman detail. Yang dikerjakan di putaran ini SEMUANYA sisi
daftar, memakai penanda tindak lanjut yang baru ada di Orcha hari itu.

### Yang jadi

- **Penyaring tampilan jadi empat**: Semua / Belum dibaca / Belum dibalas /
  Arsip, masing-masing berangka dari `meta` Orcha. Alamat lama
  `?belumDibaca=1` tetap mendarat di saringan yang benar (`mount()`), supaya
  tautan yang sudah tersebar di notifikasi lama tidak jadi halaman kosong.
- **Perbuatan massal**: centang per baris + centang-semua-yang-tampil, lalu
  Tandai dibaca / Jadikan belum dibaca / Arsipkan (atau Pulihkan di tab
  arsip), lewat `POST /pesan/massal`. Centang-semua sengaja hanya memilih yang
  SEDANG tampil — satu tekanan yang memilih 300 pesan tak terlihat adalah
  pilihan yang tidak bisa diperiksa sebelum bertindak.
- **Angka per keperluan menempel pada labelnya** di daftar pilihan
  ("Tanya Open Trip (6)"), dihitung hanya dari yang belum dibalas dan belum
  diarsip. Keperluan tanpa antrean tidak berangka — bukan "(0)".
- **Kata yang dicari disorot** di nama dan cuplikan. `e()` DULU, sorot
  belakangan: isinya ditulis orang luar lewat formulir kontak.
- Keadaan tiap baris memuat dibalas / umur pesan yang belum dijawab /
  pemegangnya, dan catatan tindak lanjut ikut terbaca tanpa membuka pesannya.
- Lonceng dan bilah samping ikut berpindah ke "belum dibalas": pesan yang
  dibuka pagi-pagi untuk dilihat isinya lalu didiamkan dulu HILANG dari
  hitungan yang lama, padahal justru itu pekerjaan yang tersisa.

### Dua cacat yang ditemukan potret, bukan alat ukur

Ketujuh angka melaporkan **BERSIH** untuk keduanya:

1. `index.blade.php` — penyaring tampilan berbagi baris bertiga kebagian
   219px, dan keempat tombolnya tergambar "S.", "B..", "B.." di layar 1280.
   Angkanya terbaca, kata yang menerangkannya tidak. Sekarang ia memakai satu
   baris penuh untuk dirinya sendiri, dan membungkus — tidak memeras — di
   lebar ponsel.
2. `index.blade.php` — lencana "Sewa Kendaraan" (118px) di kolom Keperluan
   116px menindih kolom Isi Pesan di sebelahnya. Perpotongan kotak tidak
   menangkapnya karena keduanya sel yang BERSEBELAHAN. Kolomnya 16% sekarang,
   dan lencananya membungkus.

Satu lagi yang lebih kecil: nama pemegang dipotong di PHP pada 14 huruf, jadi
"Rina Puspitasari" tergambar terpotong DI MANA PUN — termasuk di lebar ponsel,
tempat barisnya jadi kartu dan namanya sebenarnya muat utuh. Sekarang yang
memotongnya lebar kolom.

### Yang diukur

Tangkapan baru `pesan-kotak` (tab Semua, kata pencarian terpasang, tiga baris
yang keadaannya sengaja berbeda-beda) dan `pesan-kotak-arsip` di
`PratinjauPesanKotakTest`. Tujuh angka **nol** di 390/768/1280 untuk yang
pertama dan 390/1280 untuk yang kedua, tanpa `TIDAK SAH`; PNG-nya dibuka dan
dilihat — dua cacat di atas dari situ.

### Yang SENGAJA tidak dibangun

- **Ekspor CSV pesan** dan **"jadikan pesan ini entri Daftar Tunggu / draf
  pesanan"**: keduanya butuh titik akhir Orcha yang belum ada. Menambalnya
  dari sisi lemon berarti lemon menulis langsung ke tabel Orcha.
- **Bilah perbuatan massal belum pernah diukur di peramban.** Ia baru
  tergambar sesudah ada baris yang dicentang, dan centangan itu tidak bisa
  dipasang lewat satu GET — tangkapannya dibuat dengan GET supaya aset dan
  tata letak layoutnya ikut. Bentuknya dijaga `OrchaPesanKotakTest`;
  geometrinya belum.
- **Tombol Pulihkan per baris di tab arsip**: pemulihannya lewat perbuatan
  massal atau halaman detail. Baris arsip sudah punya dua tombol, dan yang
  ketiga di sana dipakai sangat jarang.

### Keterangan & pita teks: pil bersama, bukan span abu (31 Des 2026, lanjutan)

Permintaan pemilik proyek yang berlaku untuk seluruh aplikasi, dan ini kali
ketiga ia harus mengatakannya: "untuk teks di bawah inputan atau pita teks
berikan span". Dua putaran pertama ditafsirkan sebagai elemen PEMBUNGKUS —
`<span>` abu yang menggantung, yang tergambar persis seperti sebelumnya, lengkap
dengan komentar di kode yang mengutip permintaannya seolah sudah dipenuhi.

Yang dimintanya bentuk BERWARNA seperti lencana, dan bentuk itu sudah ada:
`.ob-ket` di `orcha/partials/borang-gaya`, dipakai borang catat pembayaran dan
jendela titipan saldo. Delapan keterangan di dua layar Pesan Kontak dipindah ke
sana — enam di kartu Tindak Lanjut, satu di bawah isian catatan, satu di pita
perbuatan massal — dan gaya buatan sendiri `.ps-lanjut-ket` serta `.ps-bantu`
DIHAPUS, bukan dibiarkan menganggur.

Dijaga `OrchaPesanLanjutTest` dan `OrchaPesanKotakTest` dengan XPath, bukan
`str_contains`: jarum berupa nama kelas telanjang ikut cocok dengan komentar di
lembar gayanya sendiri. Keduanya juga menuntut lembar gayanya BENAR-BENAR ikut
dimuat (`.ob-ket {`) — tanpa `@include` borang-gaya kelasnya tetap tertulis di
markah tanpa satu pun aturan yang menggayainya, dan hasilnya teks telanjang
tanpa satu pun galat. Mutasi: satu pil dikembalikan jadi span abu → penjaganya
merah; dipulihkan + `view:clear` → hijau.

---

## Daftar Tunggu pindah ke bahasa rupa dsb-* (31 Des 2026)

Permintaan pemilik proyek: "perbaiki tampilan untuk fitur daftar tunggu nya
seperti pendaftaran trip". Sesudah Pesan Kontak pindah, layar ini satu-satunya
yang tersisa di jalur Calon Pelanggan yang masih memakai kartu Bootstrap di
bawah pita tab yang SUDAH memakai bahasa rupa baru.

Yang dipindah RUPANYA. Perilakunya tidak disentuh: tawaran kursi lewat lembar
popover, penanda "sudah dihubungi" yang menempel pada tombol WhatsApp, dan
urutan pemeriksaan kabar tetap sama persis — ketiganya lahir dari cacat nyata,
dan alasannya ikut dibawa ke markah yang baru.

### Yang berubah

- `partials/kepala` → `dsb-hero`; kartu Bootstrap → `dsb-kartu` + `dsb-rak`;
  `form-select` → `dsb-isian`; `badge bg-*-subtle` → `dsb-lencana`;
  `orcha-aksi` → `dsb-tabel-btn`; `orcha-gulung`/`orcha-tabel` →
  `dsb-tabel-bungkus`/`dsb-tabel` dengan lebar kolom persen berjumlah 100 dan
  lebar minimum BERTINGKAT mengikuti berapa kolom yang benar-benar tergambar.
- Keadaan kosong `dsb-kosong`, kalimatnya mengikuti SEBAB kosongnya.
- Dua kalimat "yang perlu Anda kerjakan sendiri" jadi pil `.ob-ket` — bentuk
  yang sama dengan keterangan di bawah isian di seluruh Orcha.
- **Baris yang perlu ditelepon diberi latar**, bukan hanya lencana merah: di
  layar penuh dua puluh baris, lencana selebar 220px di kolom keempat tidak
  cukup menarik mata, padahal baris itulah yang dicari admin saat membuka
  layar ini. Terukur `rgb(255,245,245)` lawan transparan.

### Satu cacat perilaku yang ikut ketemu dan diperbaiki

`adaSaringan()` dan `bersihkanSaringan()` bawaan trait menghitung
`$filterStatus`, dan layar ini menyaring per TRIP. Dipakai apa adanya, trip
yang sedang dipilih tidak terhitung sebagai saringan: keadaan kosongnya
berbunyi "Belum ada yang menunggu" padahal yang benar "tidak ada yang cocok
pada trip ini" — dua kalimat yang menuntut perbuatan berbeda. Keduanya
ditimpa.

### Dua cacat yang ditemukan potret & probe, bukan tujuh angka

Keduanya BERSIH menurut alat ukur:

1. Judul kolom "Menunggu sejak" 130px di kolom 123px. Judul tabel ini
   `white-space: nowrap` dengan `overflow: visible`, jadi kelebihannya TIDAK
   terpotong melainkan MELUBER ke judul sebelahnya — terbaca "MENUNGGU SEJAK
   KABAR", satu judul untuk dua kolom. Diganti "Menunggu"; isinya sendiri
   sudah berbunyi "6 hari yang lalu".
2. `.dsb-lencana` memakai `white-space: nowrap` — benar untuk "Dibalas", salah
   untuk "Kursi 20–22 Jan 2027 ditahan sampai 31 Des, 16:09" di kolom 26%.
   Cacat yang sama persis dengan kolom Keperluan di Pesan Kontak sehari
   sebelumnya.

### Dua penjaga lama yang ikut dibetulkan

Keduanya merah karena perubahan ini, dan keduanya BENAR merah:

- `OrchaMenuGabungTest > glif ikon bilah tab…` membuka satu layar yang tidak
  memuat `dasbor-gaya`, dan berpagar: kalau layar buktinya ikut diporting, ia
  merah dan menyuruh dirinya dipindah. Pagarnya menyala untuk KEDUA kalinya,
  dan kali ini tidak ada tempat pindah — setiap layar Orcha yang memasang
  bilah tab kini memuat `dasbor-gaya`. Sekarang ia membaca berkas
  `kartu-tab-gaya` langsung, dan ITU LEBIH KETAT: memagari aturannya dengan
  `.dsb` membuatnya merah seketika. Dimutasi untuk membuktikannya.
- `OrchaPenandaDaftarTungguTest > layar tidak menyebut dikabari…` mencocokkan
  satu potongan ungkapan apa adanya; ketiga syaratnya sekarang dirangkai
  sekali ke `$perluTelepon` lalu dipakai dua kali. Jarumnya diganti ketiga
  syaratnya terpisah, dan perilakunya sendiri dibuktikan dengan menggambar
  layarnya di uji baru.

### Yang diukur

`PratinjauDaftarTungguTest` (BARU): `daftar-tunggu` (empat baris berkeadaan
berbeda-beda: perlu ditelepon, kursi ditahan, tahanan lewat + sudah dihubungi,
baru menunggu) dan `daftar-tunggu-sepi`. Tujuh angka **nol** di 390/768/1280
dan 1280, tanpa `TIDAK SAH`; PNG-nya dibuka, dan probe DOM memastikan tidak
ada judul kolom maupun sel yang terpotong (`scrollWidth > clientWidth`).

### Yang SENGAJA tidak dibangun

**Penyaring "perlu dihubungi"** — angkanya sudah tampil di kepala kartu, tetapi
tidak bisa dijadikan tab seperti di Pesan Kontak: titik akhir
`GET /daftar-tunggu` di Orcha hanya menyaring `paket_id` dan `cari`.
Menyaringnya di sisi lemon berarti menyaring satu halaman saja, dan daftar
berhalaman yang disaring separuh berbohong tentang jumlahnya. Butuh satu
saringan baru di Orcha lebih dulu.

> **SUDAH DIKERJAKAN 31 Des 2026** — saringannya dibuat di Orcha
> (`?perlu_dihubungi=1`, `scopePerluDihubungi`), dan pilnya sekarang bisa
> ditekan. Lihat bagian di bawah.

## Daftar Tunggu: lima lubang ditutup (31 Des 2026)

Permintaan pemilik proyek sesudah telaah "apa yang kurang dari fitur daftar
tunggu, dan desainnya kurang bagaimana": **"kerjakan semua nya"**.

### Yang diperbaiki di Orcha

1. **Emailnya tidak pernah diminta.** Kolomnya sudah ada, pelepas kursi sudah
   menyiapkan suratnya, dan layar lemon sudah berkata "mereka dikabari
   otomatis" — yang tidak ada cuma alamatnya, jadi NOL surat pernah terkirim.
   Borang publik sekarang memintanya (opsional) dan kedua janji "lewat
   WhatsApp" diganti kalimat yang benar.
2. **Tanggal yang ditunggu tidak pernah ditanyakan**, jadi paket bertanggal
   enam mengabari orang yang cuma bisa Februari untuk kursi Januari.
   `DaftarTunggu::untukRombongan` menyaringnya; "tanggal mana saja" tetap ikut.
3. **Jalur manual tidak memeriksa apa pun yang diperiksa jalur otomatis** —
   rombongan yang sudah berangkat, yang sudah ditutup, dan yang sisanya dua
   untuk rombongan enam orang. Ketiganya 422 dengan kalimat yang menyebut
   angkanya.
4. **Menahan kursi ikut menandai "sudah dihubungi"**, sehingga yang belum
   sempat menelepon melihat barisnya hijau dan penanda di menu ikut turun.
   Sekarang `dihubungi()` saja yang memasangnya.
5. **Orang yang sudah mendaftar tetap duduk di antrean.**
   `KeluarkanDariDaftarTunggu` mengeluarkannya saat pendaftaran dibuat.

Ditambah: `POST /daftar-tunggu` (jalan masuk manual), `PATCH .../catatan`,
`?perlu_dihubungi=1`, `antrean_ke`/`antrean_dari`/`paket_uuid` di muatan, dan
`orcha:bersihkan-antrean` harian.

### Yang diperbaiki di lemon

Kalimat pembuka yang jujur · pil saringan "Perlu dihubungi" yang bisa ditekan ·
tanggal yang diminta peminatnya di kolom Trip · catatan di baris + penyunting
baris-tambahan · tombol "Daftarkan" yang menyerahkan isiannya lewat SIMPANAN
(bukan alamat — nama & nomor di query string masuk log peladen) · borang
"Tambah ke antrean" · nomor antrean per trip · label pada tombol aksi di
≤991,98px · tanggal mutlak di sebelah "6 hari yang lalu" · jumlah peserta jadi
keping tersendiri.

### Tiga cacat di kode baru, ditangkap sebelum terbit

- `exists:tbl_paket_wisata` — tabel yang tidak pernah ada. Ditangkap uji Orcha.
- `simpanCatatan()` membaca `$catatTeks` SESUDAH `tutupCatatan()`
  mengosongkannya: setiap penyimpanan justru MENGHAPUS catatannya, tanpa satu
  pun galat. Ditangkap uji lemon.
- `<textarea wire:model>` tanpa isi di dalam elemennya: membuka catatan yang
  sudah ada memajang kotak kosong, dan menekan simpan di situ menghapusnya.
  **Ketujuh angka melaporkan BERSIH** — terlihat hanya dari PNG-nya.

### Yang diukur

`daftar-tunggu` 390/768/1280, `daftar-tunggu-borang` (borang tambah + penyunting
catatan TERBUKA) 390/1280, `daftar-tunggu-sepi` 1280 — tujuh angka **nol**,
tanpa `TIDAK SAH`. PNG-nya dibuka: menemukan tombol "Keluarkan" terpangkas
pembungkus tabel di 1280 (lima tombol 36px butuh 212px, kolomnya 193px), yang
ketujuh angka tidak lihat karena yang menggulung pembungkusnya. Kolom Aksi
dilebarkan ke 25% dan tombolnya dibuat membungkus.

### Yang SENGAJA tidak dibangun sekarang

**Perbuatan massal** (centang beberapa baris lalu keluarkan / tandai dihubungi
sekaligus). Butuh titik akhir massal di Orcha yang belum ada — mengulang
permintaan satu per satu dari lemon berarti N permintaan untuk satu tekanan,
dan setengah yang gagal di tengah meninggalkan keadaan yang tidak bisa
dijelaskan ke admin. Lagi pula pita perbuatan massal di layar Pesan Kontak
SAMPAI SEKARANG belum pernah terukur di peramban (ia cuma terbit sesudah ada
baris yang dicentang, dan GET tidak bisa mencentangnya) — membangun yang kedua
sebelum yang pertama terukur berarti menyalin bentuk yang belum terbukti.

## Find Your Journey: daftarnya diukur untuk PERTAMA KALINYA (31 Des 2026)

Kedua layar ini sudah dipindah ke bahasa rupa `dsb-*` berbulan lalu dan
berkali-kali dinyatakan "sebangun dengan Pendaftaran Trip" — tapi **tidak
pernah ada berkas pratinjaunya**, jadi tidak satu pun klaim itu pernah diukur
di peramban. `tests/Feature/PratinjauFindYourJourneyTest.php` sekarang menulis
tiga tangkapan: `fyj`, `fyj-sepi`, `fyj-rinci`.

**Ketujuh angka melaporkan BERSIH untuk SEMUA cacat di bawah**, di 390, 768,
1024, 1280, dan 1440. Semuanya ketemu dengan membuka PNG-nya dan melihat.

1. **[SEDANG] 390px: satu huruf per baris, setinggi ±900px.** Kartu ponselnya
   petak `1fr auto`, dan kolom `auto` dilebarkan oleh isi TERLEBAR-nya — deret
   chip minat yang boleh melipat punya lebar maksimum sebesar JUMLAH seluruh
   chip-nya. Kolom kanan mengambil ±250px, kolom kiri tinggal ±20px, dan judul
   kolomnya saling menimpa jadi "INSTANSITIPE & MINAT". `tumpangTindih` tidak
   menangkapnya: kedua kotak judul itu anak dari sel yang berbeda.
   → diganti flex yang membungkus, bentuk yang sama dengan Pendaftaran Trip.
2. **[SEDANG] 1280px: kata dipenggal di tengah.** Lebar kolom dilepas, jadi
   tata letak otomatis membaginya menurut kata terpanjang tiap kolom. Instansi
   dapat ±70px: "Dinas Pariwisata Kabupaten Banyuwangi" jadi enam baris —
   "Pariwisat / a", "Kabupat / en". → persen per pita, masing-masing berjumlah
   100 sendiri; `overflow-wrap: anywhere` diganti `break-word`.
3. **[SEDANG] 768px: tombol "Buka" terpotong di tepi kartu.** `min-width: 720px`
   dari gaya bersama lebih lebar daripada kartunya (±684px), jadi satu-satunya
   jalan keluar dari baris itu bersembunyi di balik gulir yang tak bertanda.
   → `min-width: 0` di pita 768–991, yang kolomnya memang tinggal lima.
4. **[RINGAN] 1280px: "waktunya tidak tercatat" terpotong jadi "waktunya tidak
   ter".** `white-space: nowrap` dipasang di SEL, bukan di isinya, jadi ikut
   mengunci kalimat penggantinya. → nowrap pindah ke `.dsb-tabel-judul`.
5. **[RINGAN] Titik potong kartu 992px, bukan 768px.** Di tablet yang sama,
   layar ini sudah berbentuk kartu sementara setiap daftar Orcha lain masih
   tabel. → disamakan 768px, dengan `.k-sedang` (Instansi) dan `.k-lebar`
   (Tipe & minat) menyingkir bertahap persis seperti Pendaftaran Trip.
6. **[RINGAN] Angka ringkasan tidak bisa ditekan.** Layar menyebut ada 27
   prospek gathering lalu membiarkan orangnya menebak sendiri bahwa untuk
   melihat ke-27 itu ia harus membuka pemilih dan memilih jawaban yang bunyinya
   persis "Ya, sedang direncanakan". → `pt-kartu-tab` dari partial bersama,
   sama dengan sembilan daftar Orcha lainnya.
7. **[RINGAN] Lima chip minat = baris setinggi 230px.** → dua chip + "+3 lagi"
   yang judulnya memuat daftar lengkapnya; lengkapnya tetap di layar rinci & CSV.

Satu penjaga **DIBALIK**: `daftar tidak mematok lebar kolom dengan persen`
menjadi `daftar mematok lebar kolomnya, dan patokannya dari ukuran`. Alasan
lamanya nyata (Destinasi 17% memecah "Taman Nasional Bunaken" dua baris di
1440), tapi ruginya jauh lebih kecil daripada enam baris berisi penggalan kata.

Jebakan baru, dan diam total: **`&` di dalam `<style>` ditulis apa adanya,
bukan `&amp;`.** Isi `<style>` teks mentah — peramban tidak mengurai entitas di
dalamnya, jadi `[data-judul="Tipe &amp; minat"]` mencari atribut berisi lima
huruf "&amp;" dan tidak pernah cocok. Tidak ada galat, tidak ada angka yang
bergerak; aturannya cuma tidak berlaku. Dijaga.

### Yang SENGAJA tidak dikerjakan di putaran ini

- **Layar rinci FYJ tidak disentuh.** Diukur di 1280 dan memang sudah rapi.
  Satu nit tersisa: kalau singgahan terakhir di peta SAMA dengan wilayah
  tujuannya, pil yang sama tergambar dua kali berturut-turut ("5 Labuan Bajo &
  Komodo" lalu "Labuan Bajo & Komodo · destinasinya"). Tampilan saja.
- **Tidak ada tindakan di layar ini.** FYJ tetap MEMBACA saja — tidak ada ubah,
  hapus, atau "jadikan pendaftaran". Menambahkannya butuh endpoint Orcha yang
  belum ada, dan data peserta datang dari pengunjung: mengubahnya di sini
  berarti menghapus apa yang sungguh ia jawab.

---

## Find Your Journey berhenti jadi daftar baca: prospek jadi pekerjaan (1 Jan 2027)

Putaran sebelumnya menutup dengan kalimat "FYJ tetap MEMBACA saja — menambah
tindakan butuh endpoint Orcha yang belum ada". Endpointnya sekarang ada, dan
yang menyuruh membuatnya bukan selera melainkan satu angka: **78 peserta
terkumpul, nol ditandai sudah dihubungi, karena tidak ada satu pun tempat untuk
menuliskannya.** Akibatnya tidak bergejala — tak ada galat, tak ada angka yang
salah — orang yang sama ditelepon berkali-kali oleh staf berbeda sementara yang
lain tidak pernah ditelepon, dan tidak ada yang bisa membuktikan yang mana.

### Sisi Orcha (komit `2deed43` + susulan)

- Tiga migrasi: kolom tindak lanjut & voucher di `tbl_peserta_fyj`, `voucher_fyj`
  + `potongan_voucher` di `tbl_pendaftaran_open_trip`, dan perapian nomor WA lama
  lewat `NomorTelepon::angka()`.
- `VoucherFyj` (sekali pakai + masa berlaku), `TandaiProspekFyj`,
  `PaketUntukProspek`, `KirimVoucherFyj` (dibatasi satu surel per alamat per jam —
  tanpa itu endpoint publiknya jadi relay spam).
- **Saringan `rencana` yang dulu DIAM.** Dibuktikan dengan memanggil API lokal
  berisi 78 baris: `?gathering=Tidak` memulangkan 0 baris (jalan),
  `?rencana=< 3 bulan` memulangkan **78** — sama persis dengan tanpa saringan.
  Pemilih "Rencana trip" di lemon memang tidak pernah melakukan apa pun.
- **API pendaftaran menerima `voucher_fyj`.** Ini yang membuat sisanya berguna:
  mesin vouchernya sudah benar di model sejak awal, tetapi satu-satunya jalan
  masuk rombongan/private trip/study tour adalah API ini — dan validasi Laravel
  membuang kunci yang tidak disebut **tanpa satu pun galat**. Kodenya hilang di
  perjalanan, gejalanya nol.
- `GET /pendaftaran/perkiraan` ikut menghitung potongannya. Kalau hanya dihitung
  saat menyimpan, angka yang dibaca admin di layar berbeda dari tagihan yang
  tersimpan — dan angka itu yang baru saja disebutkannya lewat telepon.
- `orcha:bersihkan-fyj` mengosongkan IP yang lebih tua dari 90 hari, lewat
  `->toBase()` supaya `updated_at` tidak ikut bergerak.

### Sisi lemon

Daftar: lima tab (semua · belum dihubungi · gathering · < 3 bulan · jadi
pesanan), saringan tipe pelancong + rentang tanggal pengisian, kolom tindak
lanjut, tandai-dihubungi dan catatan langsung dari baris, lima kolom baru di CSV.
Rinci: kartu **Tindak lanjut**, kartu **Paket yang cocok** (dengan keberangkatan
terdekat), kartu **Jejak nomor ini** (pesanan lama + pengisian ulang), dan tombol
**Daftarkan jadi pesanan** yang menitipkan nama/nomor/voucher ke borang
pendaftaran. Borang pendaftaran: medan `voucher_fyj` sendiri — BUKAN digabung ke
kode rujukan, karena keduanya bisa dipakai bersamaan dan satu medan untuk dua
kode berarti salah satunya diam-diam hilang.

### Yang tujuh angka TIDAK lihat, lagi — sembilan cacat, semuanya dari PNG

Keempat tangkapan melaporkan **tujuh angka nol di 390/768/1024/1280/1440** baik
sebelum maupun sesudah diperbaiki. Semua di bawah ini ketemu dengan membuka
gambarnya dan dengan probe yang ditulis khusus:

1. **Chip minat menindih kolom sebelahnya 19px.** "Pantai & pulau" 106px di kolom
   beriisi 60px; `.dsb-chip` bawaan `white-space: nowrap` jadi ia LUBER, bukan
   membungkus. `tumpangTindih` menangkapnya hanya sesudah probe kolom dipakai —
   di mata ia terbaca seperti dua kolom yang kebetulan rapat.
2. **Delapan kolom tidak muat di 1280.** Diukur: minimum isi kedelapannya
   berjumlah **1083px** di tabel selebar **878px**. Melebarkan satu kolom cuma
   memindahkan lubangnya. Ditutup dengan empat hal sekaligus: padding mendatar
   14→10px (64px), lencana & chip boleh membungkus, dua lencana terpanjang
   dipendekkan ("Pesanan OT-…" → kodenya saja, "Sudah dihubungi" → "Dihubungi"),
   dan **kolom Instansi dihapus** — jadi baris kedua di kolom Peserta.
3. **Penggalan di TENGAH kata.** "Dinas Pariwisat/a Kabupate/n Banyuwangi",
   "Nusantar/a Yogyakar/ta", "sekitarny/a". Probe barunya membandingkan lebar tiap
   KATA (lewat `Range`, jadi fontnya persis) dengan ruang induknya. Sekarang nol
   di kelima lebar.
4. **Judul kolom meluber.** `.dsb-tabel th` nowrap + overflow visible: "Destinasi"
   70px di kolom 54px tergambar bersambung jadi "Tipe & minatDestinasi" di 768.
5. **Surel peserta tidak pernah terlihat di ≥1200px.** `.dsb-tabel-samar` berarti
   "salinan kolom yang hilang di layar sempit" — gaya bersamanya
   `display:none` di ≥1200 DAN di <768, jadi ia cuma ada di pita tengah. Benar
   untuk salinan, salah untuk surel yang tidak punya kolom di mana pun. Diganti
   `.fyj-sub`. (Cacat LAMA, baru ketahuan sekarang.)
6. **Tabel 331px di dalam kartu 313px pada ponsel.** `flex: 1 1 100%` membuat
   sumbangan lebar-maksimum sel = 100% wadahnya, yang saat lebarnya sedang
   dihitung belum punya nilai — jadi tabelnya tumbuh. 18px kanan tiap kartu cuma
   bisa dicapai dengan menggulir. Tujuh angka diam: gulirnya DI DALAM
   `.dsb-tabel-bungkus`, satu-satunya tempat yang memang dibolehkan.
7. **`open_trip` dan `private_trip` tercetak apa adanya** di kartu paket — nama
   kolom basis data, di layar yang dibaca sambil menelepon pelanggan.
8. **Kaki kartu paket pecah tiga kolom.** `<b>` di tengah kalimat jadi item flex
   sendiri karena kalimatnya tidak dibungkus `<span>`.
9. **"sisa 0 kursi" berwarna sama dengan yang masih bisa dijual.** Staf
   menyebutkan tanggalnya ke pelanggan, lalu tahu rombongannya penuh sesudah
   menjanjikannya.

### Jebakan baru yang layak diingat

- **`.dsb-tabel-samar` BUKAN "teks kecil abu-abu".** Ia punya arti: salinan kolom
  yang menghilang. Memakainya untuk keterangan yang tidak punya kolom berarti
  keterangan itu lenyap di dua dari tiga pita lebar, tanpa gejala.
- **`flex: 1 1 100%` ≠ `flex: 1 1 auto; width: 100%`.** Terlihat sama, dan yang
  pertama ikut menentukan lebar wadahnya.
- **`Livewire::test($k, ['fyj' => …])` tidak menyetel properti `#[Url]`.** Ia
  parameter mount, dan tidak adanya parameter itu bukan galat — ujinya merah
  dengan pesan yang menyalahkan pengisiannya, bukan alamatnya.
  Yang benar `Livewire::withQueryParams([...])`.
- **Berkas rangkap " 2.php" muncul LAGI di Orcha** (dua perintah Console, tiga
  migrasi). `.gitignore` menyembunyikannya dari `git status`, dan `php artisan
  test` mati dengan "Duplicate column name". Dipindah ke scratchpad, bukan
  dihapus.

### Yang SENGAJA tidak dikerjakan

- **Panel catatan yang TERBUKA belum pernah diukur.** Membukanya butuh
  interaksi, sementara tangkapan pratinjau lahir dari satu GET. Bentuknya
  sederhana (textarea + dua tombol dalam kolom flex), tapi itu dugaan, bukan
  ukuran.
- **Nominal potongan voucher masih Rp 0** (`ORCHA_VOUCHER_FYJ_POTONGAN`).
  Disengaja: berapa rupiahnya keputusan pemilik. Layar daftar memasang pita
  kuning selama nominalnya nol, dan borang pendaftaran membedakan "kodenya sah
  tapi potongannya belum disetel" dari "kodenya tidak berlaku".
- **Nit pil rute kembar** (singgahan terakhir = wilayah tujuan) masih ada.
- **Voucher tidak dicocokkan dengan nomor WhatsApp.** Ia voucher pembawa: kodenya
  difoto di booth lalu sering dipakai oleh yang mendaftarkan rombongan, bukan
  oleh yang mengisi kuisnya. Yang menjaganya sekali pakai + masa berlaku.

### Susulan: "masih ada space kosong" di kartu saringan (1 Jan 2027)

Pemilik proyek menyebutnya DUA KALI di layar ini. Bentuk lama `2fr 1fr 1fr auto`
memuat empat saringan di baris pertama lalu meninggalkan rentang tanggal
**sendirian di baris kedua**, menempel kiri, dengan tiga petak kosong di
kanannya — terukur di 1280: lubang selebar **500px, separuh lebar kartunya**.

```
[RINGAN] index.blade.php:641 — kisi saringan meninggalkan petak kosong di baris terakhir
  Munculkan: buka tangkapan `fyj` di 1280, lihat kartu saringan
  Terjadi:   rentang tanggal sendirian di baris 2, 500px kosong di kanannya
  Seharusnya: tiap petak di tiap baris terisi
  Rugi:      cuma kurang rapi — tapi disebut dua kali, jadi ia terbaca sebagai belum selesai
```

Jumlah saringannya **ganjil** (lima, enam kalau tombol bersihkan muncul), jadi
kisi yang dibagi rata selalu menyisakan petak. Obatnya bukan memaksa lima
sebaris — di 1280 itu memberi tiap kotak tanggal 86px sementara `01/01/2027`
beserta ikon pemilihnya butuh ±120px — melainkan membiarkan dua medan MELEBAR:

- **768–991**: dua kolom. Pencarian dan tombol bersihkan selebar penuh;
  `Gathering|Rencana` dan `Tipe|Tanggal` berpasangan.
- **≥992**: `repeat(4, 1fr)`. Baris 1 = cari (2 petak) · gathering · rencana;
  baris 2 = tipe · rentang tanggal (2 petak) · bersihkan. Dan
  `:last-child { grid-column: 2 / -1 }` supaya saat tombolnya TIDAK ADA —
  keadaan bawaan — rentang tanggal mengambil sisa barisnya sendiri. Tanpa
  aturan itu lubangnya cuma menyusut dari tiga petak jadi satu.

`max-width: 15rem` pada kotak tanggalnya sempat dicoba lalu dibuang: ia cuma
memindahkan lubangnya dari kisi ke dalam medannya.

**Yang menjaganya**: `OrchaFindYourJourneyTest > "kisi saringan tidak
meninggalkan petak kosong di baris terakhir"`. Ia MENGHITUNG, bukan mencocokkan
satu baris CSS: jumlah kolom dan lebar tiap medan dibaca dari CSS-nya, jumlah
petak seluruh medan harus habis dibagi jumlah kolom, pada kedua cabang (tombol
ada / tidak ada) di kedua pita lebar. Menambah saringan keenam nanti akan
membuatnya merah walaupun tidak satu pun aturan yang sekarang diubah — dan itu
memang saat yang tepat untuk memikirkan barisnya lagi. Dibuktikan: membuang
aturan `:last-child` → **merah** (7 petak di kisi 4 kolom); dipulihkan → hijau.

**Kenapa ketujuh angka tidak menangkapnya, dan tidak akan pernah**: petak kisi
yang kosong BUKAN kotak kosong — ia memang tidak ada, jadi `wadahKosong` tidak
punya elemen untuk diperiksa. Ini jebakan alat ukur yang ketiga kali muncul di
repo ini (sebelumnya: kartu tab ganjil, kolom tabel yang terjepit).

**Tangkapan kelima**: `fyj-saring` (`?cari=…&tipe=…&dari=…`), karena cabang
dengan tombol bersihkan adalah tata letak yang berbeda dan belum pernah diukur
sekalipun. Ia menegaskan `Bersihkan saringan` ada di halamannya, supaya
tangkapannya tidak diam-diam jadi salinan `fyj`.

Ukuran sesudahnya, ketujuh angka **0 / BERSIH**: `fyj` di 768/1024/1280/1440;
`fyj-saring` di 390/768/1280/1440. PNG kedua cabang dibuka dan dilihat — tidak
ada petak kosong di 768, 1280, maupun 1440.

### Alat ukur PDF membuang halaman diam-diam — dan merahnya menyamar jadi "uji yang kadang gagal"

Ditemukan saat menjalankan suite penuh sebelum mendorong perbaikan di atas.
`KopPdfBerulangTest` merah dengan `halaman 1 tidak menyebut "Halaman 1 dari 6"`,
dan lembar yang disalahkannya BERGANTI tiap putaran — gaji-report, lalu
pinjaman-report, lalu ulasan-produk. Sekilas seperti uji goyah. Ia tidak goyah
sama sekali.

```
[SEDANG] tests/Support/TeksPdf.php:29 — penyapu stream memakan satu byte data
  Munculkan: cetak exports/ulasan-produk-pdf.blade.php dengan jam 1 Jan 2027 11:56
  Terjadi:   halaman 1 hilang dari hasil ukur; halaman 2 terbaca sebagai halaman 1
  Seharusnya: keempat halaman terbaca
  Rugi:      uji penjaga merah untuk PDF yang BENAR — yang membacanya akan
             membetulkan lembar cetak yang sebenarnya tidak apa-apa
```

Penyapunya `stream\r?\n(.*?)\r?\nendstream`. Cacatnya `\r?` di PENUTUP: dompdf
menulis datanya lalu SATU `\n` sebelum `endstream`, jadi kalau byte terakhir
data terkompresinya kebetulan **0x0D** — satu dari 256, karena byte itu bagian
dari checksum Adler-32 — `\r?` ikut memakannya. `gzuncompress` gagal, jatuh ke
`gzinflate`, gagal juga, lalu dipakai mentah; `aliranHalaman()` tidak menemukan
`BT … Td` di byte acak, dan halamannya dibuang **tanpa pesan apa pun**.

Kenapa terlihat acak: jam cetak ikut ke dalam kop (`Dicetak … 11:56`), jadi byte
terakhir tiap stream berganti tiap menit. Dibuktikan dengan `Carbon::setTestNow`:
pada `2026-11-03 09:05` dan `2026-12-31 23:59` lembar yang sama terbaca 4
halaman; pada `2027-01-01 11:56` hanya 3, padahal `/Type /Page` tetap 4.

**Perbaikannya**: panjang stream DIBACA dari `/Length` di kamusnya, bukan dicari
penutupnya — satu pembaca bersama `TeksPdf::aliran()` dipakai ketiga metodenya.
Ikut tertutup: data terkompresi yang kebetulan memuat bytes `\nendstream` tidak
lagi memotong streamnya di tengah. Penguraian juga hanya dijalankan kalau
kamusnya menyebut `FlateDecode` — "coba saja gzuncompress" membuat tiap stream
polos memancing peringatan `data error` yang PHPUnit ubah jadi WARN.

**Yang menjaganya**: `tests/Unit/TeksPdfTest.php`, tiga uji. Yang pertama
memakai contoh yang byte terakhirnya memang 0x0D dan **memeriksa dulu** bahwa
contohnya masih begitu — kalau zlib di mesin ini berubah, ujinya berteriak
minta contoh baru alih-alih diam-diam berhenti menguji apa pun. Dibuktikan:
dengan `TeksPdf` versi lama, dua dari tiga **merah**; dengan versi baru, hijau,
dan `KopPdfBerulangTest` + `KolomManifesSegarisTest` hijau dua putaran berturut.

### Catatan pindah dari baris tabel ke JENDELA (1 Jan 2027)

Permintaan pemilik proyek, singkat: *"di buat dengan popup modal saja"*.

Bentuk lama satu `<tr class="fyj-baris-catat">` berisi `<td colspan="7">` yang
menumpang di bawah barisnya. Alasan bentuk itu dicatat waktu dibuat — "catatan
ditulis sambil membaca barisnya" — dan alasan itu sah; yang memutuskan tetap
pemiliknya. Yang ikut hilang bersamanya justru menguntungkan: **tidak ada
`colspan` lagi di layar ini**, jadi penjaga "jumlah sel = jumlah judul kolom"
boleh kembali ketat (`not->toContain('colspan=')`) alih-alih membuang barisnya
dulu dari hitungan.

Kerangkanya `.ts-modal` milik dasbor-gaya — sama persis dengan jendela di
Titipan Saldo, supaya dua layar yang dibuka orang yang sama tidak menuntut
dipelajari dua kali.

Tiga hal yang menentukan, semuanya lahir dari cacat yang sudah pernah terjadi:

1. **Jendelanya di AKAR komponen, bukan di dalam `.dsb-kartu`.** Kartunya
   `overflow: hidden`; jendela yang lahir di dalamnya terpotong begitu ada
   leluhur yang membuat blok penampung. Dijaga `OrchaFyjTindakLanjutTest >
   "jendela catatan lahir DI LUAR kartu"`, dengan pemotong `<div>` berimbang.
   Dibuktikan: dipindahkan ke dalam → **merah**.
2. **Namanya dibawa properti `$catatNama`.** Di akar komponen `$baris` sudah
   tidak ada, dan judul "Catatan untuk" tanpa nama membuat orang menulis
   catatan untuk baris yang salah. Ia ikut dibersihkan di `tutupCatatan()` —
   nama yang tertinggal akan menyebut orang SEBELUMNYA di jendela berikutnya.
   Dibuktikan: pembersihnya dihapus → **merah**.
3. **Esc menutup** lewat `x-on:keydown.escape.window`, bukan `data-tutup`:
   penangan bersama di dasbor-gaya memanggil `set(prop, false)`, sedangkan
   penutup di sini `catatVoucher = null`. Dengan `data-tutup` jendelanya justru
   **tetap terbuka** (`false !== null`).

**Tangkapan keenam `fyj-catat`** — dan dengan itu utang lama "panel catatan yang
TERBUKA belum pernah diukur" lunas. Jendela tidak pernah lahir dari satu GET,
jadi bloknya diambil dari muatan Livewire lalu disisipkan ke halaman utuh;
teknik beserta alasannya sudah ada di `PratinjauTitipanSaldoTest` (menukar
seluruh elemen akar komponen menggambar gaya & skripnya dua kali, Alpine mati,
dan ketujuh angka tetap NOL — salah-lulus).

Dua lubang yang cuma terlihat di PNG, keduanya tidak tersentuh ketujuh angka
karena **sisa ruang di baris flex bukan kotak kosong**:

- Kaki jendelanya MELIPAT di 1280: keterangan 281px + tombol 243px tidak muat
  di ruang dalam 516px, jadi tombolnya turun ke baris sendiri dan menyisakan
  ±230px kosong. Kalimatnya dipendekkan jadi ±210px.
- Di 390px kakinya menumpuk (aturan bersama) tapi tombolnya TIDAK melebar:
  ±100px kosong di kanan "Simpan catatan". Diberi `flex: 1 1 0`.

```
[RINGAN] dasbor-gaya.blade.php:1167 — .dsb-jendela-aksi selebar penuh, tombolnya tidak
  Munculkan: buka jendela mana pun di <=575.98px
  Terjadi:   kedua tombol selebar isinya, menempel kiri, sisa ruang kosong di kanan
  Seharusnya: keduanya berbagi baris
  Rugi:      cuma kurang rapi — tapi ada di SETIAP jendela lemon
```

Sengaja belum dikerjakan di lembar bersama: 24 tempat memakai
`.dsb-jendela-aksi`, sebagian di luar jendela (`cuti-approval`) dan sebagian
sudah punya aturannya sendiri (`rab/rekap`, `rab/susun`). Menyentuh semuanya
berarti mengubah layar yang tidak diukur putaran ini. Di FYJ dipasang berlingkup
`.fyj-jendela`.

Ukur: `fyj-catat` di 390/768/1280/1440 dan `fyj` di 390/768/1280 — ketujuh angka
**0 / BERSIH**, PNG 390 dan 1280 dibuka dan dilihat.

### Lubang 564px di layar rinci — sebabnya SISI, bukan tinggi kartunya

Pemilik proyek membuka satu peserta dan melaporkan "masih ada space kosong".
Yang ia buka bukan bentuk data yang pernah diukur.

```
[RINGAN] detail.blade.php:863 — tumpukan kiri kosong separuh halaman pada data yang biasa
  Munculkan: buka peserta yang nomornya belum pernah memesan dan belum ada paket cocok
  Terjadi:   kiri 648 lawan kanan 1212 di 1280 — lubang 564px di bawah tumpukan kiri
  Seharusnya: kedua tumpukan berakhir berdekatan
  Rugi:      cuma kurang rapi — tapi separuh halaman, dan ini laporan ketiga soal space kosong
```

**Keseimbangannya selama ini cuma pernah diukur pada SATU bentuk data**: yang
serba lengkap (`fyj-rinci`, selisih 28px). Yang serba kosong juga terpotret
(`fyj-rinci-sepi`, 162px). Yang ADA DI ANTARANYA — dan yang paling sering
dibuka — tidak pernah: nomornya belum pernah memesan (kartu "Jejak nomor ini"
hilang), belum ada paket yang cocok, tapi rutenya ada dan jawabannya terbagi
rata sehingga "Condongnya ke mana" tetap tergambar.

**Sebabnya bukan tinggi kartunya, melainkan di SISI MANA kartu pilihan duduk.**
Dulu "Jejak nomor ini" di kiri dan "Condongnya ke mana" di kanan. Saat jejaknya
hilang, tumpukan kiri — yang memang lebih ringan — kehilangan satu-satunya
kartu pilihannya SEKALIGUS kanan tetap memegang condongnya: dua pukulan ke arah
yang sama.

Keduanya ditukar. Tumpukan kanan memikul "Data yang diisinya" (465px, selalu
ada), jadi dialah yang lebih berat dan dialah yang harus menyusut saat datanya
sepi. "Condongnya ke mana" juga jadi duduk tepat di bawah "Jawaban kuisnya"
yang ditafsirkannya — letak yang memang lebih benar dibaca.

Terukur di 1280, ketiga bentuk data:

| bentuk | sebelum | sesudah |
|---|---|---|
| lengkap | 28 | 192 |
| biasa | **564** | **155** |
| sepi | 162 | 162 |

Yang terburuk turun 564 → 192, dan arah selisihnya tidak lagi selalu sama —
tandanya susunannya sudah dekat dengan yang terbaik untuk pembagian TETAP.
Menghabiskannya sama sekali butuh penempatan yang mengikuti data, dan itu tata
letak yang berubah bentuk tiap peserta: lebih mahal daripada sisa 192px di
UJUNG kolom, yang terbaca sebagai akhir kolom dan bukan sebagai lubang.

**Tangkapan ketujuh `fyj-rinci-biasa`** memotret bentuk yang di antara itu,
dengan penegasan TERBALIK (`not->toContain('Paket yang cocok')` dan
`not->toContain('Jejak nomor ini')`) supaya ia tidak diam-diam jadi salinan
`fyj-rinci`. Probe tinggi tumpukan ada di scratchpad (`probe-lajur.js`):
ketujuh angka TIDAK bisa melihat cacat ini — tumpukan yang lebih pendek bukan
kotak kosong, ia memang tidak ada.

**Dikunci uji**: `OrchaFindYourJourneyTest > "kartu pilihan duduk di tumpukan
yang sudah diukur"` — membandingkan letak ketiga kartu terhadap pembuka
tumpukan kedua. Ditukar balik → merah, dengan pesan yang menyebut lubangnya.

Ukur: `fyj-rinci-biasa` di 390/768/1280/1440, `fyj-rinci` dan `fyj-rinci-sepi`
di 1280 — ketujuh angka **0 / BERSIH**; PNG 1280 dibuka dan dilihat.

## Find Your Journey: sembilan yang kurang di layar rinci (2 Jan 2027)

Pemilik proyek bertanya "apa yang kurang dari find my journey pada halaman
detail?", lalu "kerjakan semua". Sembilan temuan, masing-masing dibuktikan di
kode yang berjalan lebih dulu — bukan didugakan — dan semuanya dikerjakan.

### 1. Kartu "Paket yang cocok" tidak bisa diklik sama sekali

Yang paling mahal. Keenam kartu itu **teks murni**: tidak ada tautan, tidak ada
tombol, tidak ada satu pun `wire:click`. Staf membaca "Open Trip Komodo,
Rp 2.500.000, berangkat 22 Januari", menekan "Daftarkan jadi pesanan" di kepala
halaman, lalu mendapati borang dengan kotak paket KOSONG — jadi ia mencari
paketnya lagi dengan mengetik namanya, sambil teleponnya berdering. Tiap
pengetikan ulang itu peluang memilih paket yang harganya lain.

Dan borangnya **SUDAH** menerima `paket_id` (numerik) serta `keberangkatan_id`
sejak jalur Daftar Tunggu dibangun — `OrchaDaftarkanRombongan:452`. Yang kurang
cuma titipannya, plus `id` di muatan `PaketUntukProspek` yang selama ini hanya
mengirim `uuid`. Setengah pekerjaan yang "perlu dibangun" ternyata sudah ada
dan cuma belum tersambung, lagi.

Dicocokkan ULANG sebelum dititipkan, bukan dipercaya dari tekanan tombol:
muatan Livewire bisa dikirim tanpa pernah melewati layar mana pun. Tidak
digagalkan kalau tidak cocok — borangnya tetap terbuka dengan nama dan nomor —
karena paketnya bisa saja baru ditarik dari tayangan sedetik sebelum tombolnya
ditekan. Tanggal yang PENUH tidak ikut: borang yang terbuka dengan tanggal
penuh memajang pilihan yang akan ditolak sesudah seluruh borang diisi.

### 2. Nilai dan tenggat voucher tidak pernah disebut — soal UANG

Lencananya cuma "Vouchernya masih bisa dipakai": tanpa berapa rupiah dan tanpa
sampai kapan. Keduanya sudah dihitung Orcha (`VoucherFyj::potongan()`,
`kedaluwarsa()`, 90 hari dari `diisi_pada`) dan sudah dikirim ke dua tempat
lain — daftar peserta dan pemeriksa voucher di borang. Cuma `tampil()` yang
tidak mengirimkannya.

Akibatnya: staf menjanjikan "ada potongan untuk Bapak" padahal nominalnya belum
ditetapkan pemilik (masih Rp 0, dan nol di sini berarti BELUM DISETEL, bukan
nol rupiah), dan tidak bisa menyebut tenggat kepada orang yang vouchernya
tinggal tiga hari. Sekarang: lencana nominal, lencana tenggat yang MERAH di
tujuh hari terakhir, dan kalimat "Nominal potongannya belum disetel" yang
membedakan nol-belum-disetel dari nol rupiah.

### 3 & 4. Satu kotak catatan jadi RIWAYAT, plus hasil telepon

`catatan` satu kolom, `dihubungi_pada` satu kolom. Panggilan kedua menimpa
yang pertama: yang mengetik "tidak diangkat, coba sore" lalu sorenya mengetik
"diangkat, minta ditelepon minggu depan" sudah menghapus bukti bahwa panggilan
pertama pernah ada. Tidak ada cara menjawab "sudah ditelepon berapa kali".

Dan "sudah dihubungi" tidak memberi tahu apa pun tentang HASILNYA — yang
menolak terbaca persis sama dengan yang tertarik, lalu ditelepon lagi.

Migrasi `2027_01_02_090000_riwayat_tindak_lanjut_fyj`: tabel
`tbl_fyj_tindak_lanjut` + kolom cermin `hasil` dan `hubungi_lagi_pada`. Kolom
lama TIDAK dipensiunkan dan tetap diisi — daftar peserta, `scopeBelumDihubungi`
dan saringan "belum dihubungi" membacanya, dan menggantinya dengan subkueri
berarti mengubah layar yang putaran ini tidak ukur.

Tiga keputusan yang masing-masing punya sebab:

- `dihubungi_pada` hanya diisi kalau MASIH KOSONG. Ia menjawab "kapan pertama
  kali dihubungi", dan menimpanya tiap panggilan menghapus jawaban itu —
  persis cacat yang fitur ini dibuat untuk menghentikan.
- Daftar hasil TERTUTUP (`HasilTelepon`), bukan teks bebas. Yang dipakai
  menyaring harus bisa dibandingkan; "tidak berminat"/"ga minat"/"tidak
  tertarik" adalah tiga baris untuk satu keadaan, dan saringannya akan
  melewatkan dua dari tiganya tanpa satu pun galat.
- Hasil yang menutup urusan MEMBUANG tanggal hubungi-lagi. Tanggal menelepon
  ulang pada orang yang sudah menolak memanggilnya kembali ke daftar telepon —
  tepat yang dihindari dengan mencatat hasilnya. Diabaikan, bukan ditolak:
  admin yang terlanjur mengetiknya tidak perlu menghapusnya dulu.

Akibatnya di DAFTAR ikut dipasang, karena mencatat hasil tidak menolong siapa
pun kalau daftarnya tetap menampilkan semua orang dengan bentuk yang sama:
tab keenam **"Dijanjikan ditelepon lagi"** (yang TERLEWAT ikut — janji kemarin
yang terlewat tidak menjadi tidak perlu ditelepon, ia menjadi terlambat) dan
lencana hasil di tiap baris.

### 5. Jalan buntu saat tanggalnya belum dibuka

Kartunya menyebut "tanggal berangkatnya belum dibuka" dengan jujur lalu
BERHENTI — prospek yang destinasinya belum punya keberangkatan hilang begitu
saja, padahal ia justru yang paling pantas dikabari saat tanggalnya dibuka.
Sekarang: tombol "Masukkan ke daftar tunggu" (jalur `/daftar-tunggu` yang sudah
ada), muncul HANYA kalau tidak ada kursi — mendaftar langsung lebih baik
daripada mengantre untuk kursi yang tersedia. Ditolak lebih dulu kalau nomornya
kosong, dengan kalimat yang menyebut sebabnya: daftar tunggu tanpa nomor adalah
janji yang tidak akan pernah ditepati.

Dan keadaan "tidak ada paket sama sekali" tidak lagi menghilangkan kartunya:
hilangnya menyesatkan dua arah — "belum dicocokkan" tidak bisa dibedakan dari
"sudah dicocokkan, memang tidak ada".

### 6–9. WhatsApp berpesan, salin, cetak, pil rute kembar

- Tombol WhatsApp membuka percakapan KOSONG, padahal layar ini tahu nama, kode
  voucher, destinasi impian, dan nominal potongannya. Sekarang `?text=` berisi
  pesan pembuka — yang TIDAK menyebut potongan selama nominalnya belum disetel,
  dan tidak menyebut voucher yang sudah hangus.
- Kode voucher dan nomor bisa disalin satu ketuk, dengan jalan mundur
  `execCommand`: halaman admin dibuka juga lewat alamat LAN (http), dan di
  konteks tak aman `navigator.clipboard` TIDAK ADA.
- Lembar cetak (`@media print`) yang membuang bilah samping, semua tombol, dan
  panel ketik; deret kartu paket jadi daftar menurun — tiga kartu 78% di jalur
  geser mendatar tercetak di luar halaman.
- Nit pil rute kembar ditutup. Yang dibuang hanya pengulangan BERURUTAN: rute
  yang sungguh kembali ke kota yang sama di tengah perjalanan tetap utuh.

### Yang ketahuan dari POTRET, bukan dari angka

Ketujuh angka melaporkan **0 / BERSIH** untuk semuanya. Tiga cacat nyata tetap
lolos dari mereka, dan ketiganya ketemu dengan membuka PNG-nya:

1. **Riwayat panggilan pecah jadi pita selebar tiga kata.** Lencana "Minta
   dihubungi lagi" 175px berdampingan dengan catatannya di kartu selebar
   310px menyisakan 135px — satu kalimat jadi sebelas baris. Kartu ini SELALU
   di lajur sempit (5 dari 12 petak), jadi tidak ada lebar di mana bentuk
   berdampingan itu muat. Lencananya naik ke barisnya sendiri.
2. **Empat tombol berwarna penuh di satu layar.** Tiap kartu paket memakai
   `.is-utama`, plus satu di kepala halaman — deretnya bisa enam kartu, jadi
   tujuh tombol ungu. "Satu tindakan utama per layar" bukan selera: tujuh
   tombol ungu membuat ketujuhnya berhenti berarti. Diturunkan ke `.is-lembut`
   — BUKAN `.is-pilih`, yang menambahkan centang lewat `::after` dan artinya
   "sedang TERPILIH".
3. **Kotak pilih dan tanggal tergambar KOSONG dari server.** Livewire tidak
   menuliskan `selected` maupun `value` dari propertinya saat menggambar di
   server. Gejalanya menipu: medan tanggal MUNCUL (server tahu hasilnya)
   sementara kotak pilihnya "Pilih hasilnya…" — yang terbaca "borang ini
   rusak".

### Jebakan alat uji yang menggigit LAGI di putaran ini

- **`Http::fake()` yang dipanggil dua kali MENUMPUK, yang pertama menang.**
  Uji yang memanggil pembantu layar dua kali dengan muatan berbeda diam-diam
  menerima muatan PERTAMA pada pemanggilan kedua, dan merahnya menunjuk blade
  yang sebenarnya benar. Obatnya `Http::clearResolvedInstances()` +
  `forgetInstance(Factory::class)` di dalam pembantunya.
- **Komentar yang menyebut kata kunci yang dihitung penjaga.**
  `SelectCariOrchaTest` menghitung `<option` dengan `substr_count`, dan
  komentar Blade yang menjelaskan penjaganya ikut terhitung — ujinya merah
  oleh penjelasannya sendiri. Varian ketiga dari pelajaran yang sama.
- **`->html()` sesudah `->call()` TIDAK memuat `wire:snapshot`.** Livewire
  hanya menuliskan cuplikannya pada penggambaran pertama. Kartu yang dipotong
  dari muatan semacam itu lalu ditempel ke halaman membuat Livewire
  menghidrasi dari cuplikan LAMA dan membatalkan markah yang baru ditempel —
  potretnya berbohong sambil melaporkan tujuh angka nol. Keadaan dititipkan ke
  `Livewire::test($k, [...])` supaya yang diambil penggambaran pertama.

### Tangkapan & ukuran

Tangkapan KEDELAPAN `fyj-tl-borang`: panel "catat panggilan" yang TERBUKA —
sekaligus melunasi utang lama "panel yang terbuka belum pernah diukur", yang
selama ini disebut "bentuknya sederhana" berdasarkan DUGAAN. Panel barunya jauh
dari sederhana: pemilih enam pilihan, medan tanggal bersyarat, textarea, dua
pita keterangan, dua tombol — di lajur sempit, di kartu yang tingginya
menentukan keseimbangan kedua tumpukan.

Ketujuh angka **0 / BERSIH**: `fyj-rinci` 390/768/1280/1440, `fyj-tl-borang`
390/768/1280/1440, `fyj-rinci-biasa` 390/1280, `fyj-rinci-sepi` 1280, `fyj`
390/768/1280, `fyj-sepi` 1280. PNG 1280 kelimanya dibuka dan dilihat.

### Yang SENGAJA tidak dikerjakan putaran ini

- **Saringan hasil telepon di bilah saringan daftar.** API-nya sudah menerima
  `hasil=` dan `belum_selesai=1`; layarnya baru memakai `perlu_dihubungi_lagi`
  lewat tab. Menambah kontrol keenam ke kisi saringan berarti membongkar
  keseimbangan yang baru diukur putaran lalu.
- **Tautan ke halaman publik paketnya** dari kartu paket. `uuid` sudah dikirim.
- **Nominal potongan masih Rp 0** di produksi (`ORCHA_VOUCHER_FYJ_POTONGAN`) —
  keputusan pemilik, bukan cacat.
- **Migrasi belum dijalankan di produksi.**

### Keseimbangan layar rinci: selesai dengan MEMANJANGKAN kartu terakhir

Pemilik proyek melaporkan "space kosong" di layar rinci **empat kali**, tiap
kali pada bentuk data yang berbeda. Riwayat lengkapnya, selisih tinggi kedua
lajur di 1280:

| cara | lengkap | biasa | sepi |
|---|---|---|---|
| `.dsb-rak` dua baris | 172 & 214 kosong | — | — |
| dua tumpukan mengalir | 28 | **564** | 162 |
| kartu pilihan ditukar | 192 | **348** | 162 |
| `columns: 2` (peramban yang memotong) | 137 | 221 | 112 |
| **kartu terakhir memanjang** | **0** | **0** | **0** |

`columns: 2` sudah LANTAI untuk dua lajur: peramban memotong di batas kartu,
jadi tinggi lajurnya cuma bisa bernilai jumlah-awalan 307/909/1259/1609 dari
total 2033, dan yang terdekat ke setengahnya (1016) adalah 909 — selisih 215.
Memindah atau mengurutkan ulang kartu tidak akan menghabiskannya.

Keputusan pemilik proyek: dua lajur tetap, dan kartu terakhir di lajur yang
lebih pendek DIPANJANGKAN. Rantai sebabnya, tiap mata rantai wajib:

1. `align-items: stretch` pada wadahnya — dengan `start` (bentuk lamanya)
   tumpukan pendek berhenti di tinggi isinya dan tidak ada sisa untuk diisi.
2. Tumpukannya flex-column — `flex: 1` pada anak terakhir tidak berarti apa-apa
   di grid.
3. Anak terakhirnya `flex: 1 1 auto`.
4. **Isinya ikut memanjang.** Tanpa ini lubangnya cuma pindah dari luar kartu
   ke DALAM kartu — terukur: "Data yang diisinya" memanjang 465 jadi 813px
   dengan 330px putih di bawah barisnya. Dua jalur, karena dua bentuk badan
   kartu: daftar baris (sisanya dibagi rata ke TIAP baris, bukan jadi jarak
   antar-baris — garis bawah tiap baris yang berjauhan tidak beraturan terbaca
   sebagai daftar rusak) dan beberapa blok (sisanya diserap blok pertama lewat
   `margin-block: auto`).
5. Hanya di `>=992px`.

Satu jebakan yang menggigit di langkah 4: blok pertama sempat dibuat
`flex: 1` + `justify-content: center`, dan itu mengubah blok itu sendiri jadi
flex-column — ikon yang tadinya di KIRI nama destinasinya jadi TERTUMPUK di
atasnya, rata tengah. Bentuk yang berbeda dari kartu yang sama di lajur
satunya, dan melanggar "ikon selalu sebaris dengan teks". `margin-block: auto`
menyerap sisanya tanpa menyentuh tata letak dalamnya.

Dikunci uji `OrchaFindYourJourneyTest > "kartu terakhir tiap tumpukan
memanjang mengisi sisa lajurnya"`, yang memeriksa kelima mata rantai itu.
Dibuktikan: `stretch` diganti `start` → **merah**.

Fikstur `fyj-rinci-biasa` juga dibetulkan di putaran ini: semula tiga jawaban,
padahal kuisnya memang LIMA pertanyaan. Dengan tiga, kartu jawaban kependekan
±150px — itu sebabnya putaran sebelumnya melaporkan 155 untuk keadaan yang
sungguhnya 348.

Jebakan alat uji yang ikut ketemu: penegasan terbalik
`not->toContain('Jejak nomor ini')` merah oleh PROSA KODENYA SENDIRI —
komentar CSS ikut terkirim ke peramban (tidak seperti komentar Blade), dan
catatan keseimbangan di `<style>` menyebut nama kartunya. Yang dicari sekarang
markah judulnya.

Ukur: `fyj-rinci-biasa` di 390/768/1280/1440, `fyj-rinci` di 1280/1440,
`fyj-rinci-sepi` di 1280 — ketujuh angka **0 / BERSIH**; PNG 1280 ketiganya
dibuka dan dilihat.


## Find Your Journey: bilah perbuatan jadi kartunya sendiri (2 Jan 2027)

Permintaan pemilik proyek sesudah memotret kepala layar rinci: **"di buat card
sendiri saja seperti pendaftaran trip"**.

Yang dikerjakan: keempat tombol (Daftar peserta · Chat WhatsApp · Cetak lembar
telepon · Daftarkan jadi pesanan) keluar dari `<header class="dsb-hero">` dan
masuk ke `<div class="dsb-kartu orcha-bilah fyj-bilah">` tepat di bawahnya.

**Kelasnya BERSAMA, bukan bentuk baru.** `.orcha-bilah` sudah dipakai Detail
Pendaftaran Trip, Detail Sewa, Pembagian, dan Detail Pesan. Ikut terbawa tanpa
satu baris pun ditulis ulang: aturan "empat tombol dua-dua, tidak pernah tiga
lalu satu" yang sudah diukur di Detail Sewa.

Keberatan lama ("separuh kanan kepala jadi menganga kalau tombolnya pindah")
TIDAK berlaku di layar ini, dan itu terukur: yang mengisi kanan kepala di sini
deret lencana — voucher, nominal potongan, tenggat, hasil telepon terakhir,
janji menelepon, tipe, minat — dan deret itu justru SELAMA INI terdesak ke
lajur sempit oleh tombol-tombolnya.

### Cacat yang ditemukan karena dipindah, dan LOLOS dari ketujuh angka

`[SEDANG] find-your-journey/detail.blade.php — nama tombol meluber keluar
tombolnya di layar 1280, dan tidak ada satu pun penanda yang menyebutnya`

```
Munculkan: probe baru (jumlah lebar ANAK tombol vs lebar dalamnya),
           scratchpad/probe-bilah.js, di 900/1024/1280
Terjadi:   "Daftarkan jadi pesanan" butuh 217px, tombolnya 206px di 1280
           bersidebar; "Cetak lembar telepon" butuh 207px. Hurufnya keluar.
Seharusnya: nama yang tidak muat DIPENDEKKAN, bukan meluber
Rugi:      tampilan — tapi di tombol yang paling sering ditekan di layar ini
```

**Dua alat ukur sekaligus buta di sini**, dan itu yang membuatnya bertahan:

1. Ketujuh angka melaporkan **BERSIH** di semua lebar. `.dsb-tombol` memakai
   `white-space: nowrap`, jadi nama yang kepanjangan TIDAK menaikkan tinggi
   tombolnya dan TIDAK memunculkan elipsis — tidak ada tumpang tindih, tidak
   ada gulir mendatar, tidak ada wadah kosong.
2. **`scrollWidth > clientWidth` juga buta.** Tombolnya `overflow: visible`,
   dan di situ scrollWidth sama persis dengan clientWidth walaupun hurufnya
   meluber. Catatan lama di repo ini menyebut probe itu sebagai penangkapnya
   — untuk kasus ini TIDAK. Yang menangkapnya membandingkan jumlah lebar
   anak-anak tombol (ikon + jarak + span) dengan lebar dalam tombolnya.

### Tiga pita nama, ambangnya hasil pembagian

Lebar tombol minimum tiap nama, terukur (.86rem/700, isi + padding 36 + garis 2):

| pendek | | sedang | | penuh | |
|---|---|---|---|---|---|
| Kembali | 72 | Cetak lembar | 150 | Cetak lembar telepon | 207 |
| WhatsApp | 80 | Jadikan pesanan | 168 | Daftarkan jadi pesanan | 217 |
| Cetak | 101 | Daftar peserta | 160 | Chat WhatsApp | 168 |
| Daftarkan | 125 | | | | |

| pita | bentuk | sebab |
|---|---|---|
| `>=60rem` | nama PENUH, empat sebaris | 4x217 + 3x8 + 32 = 926px; 960 memberi sisa 8px/tombol |
| `48–60rem` | dua nama terpanjang dipendekkan | di 48rem tombolnya 178px: cukup untuk 168, tidak untuk 217 |
| `38–48rem` | nama PENDEK, masih empat sebaris | tombol 138px cukup untuk "Daftarkan" (125) |
| `<38rem` | nama PENDEK, dua-dua | berempat di 390px menyisakan 65px/tombol |

Ambang 38rem adalah **override** atas 48rem bersama, dan alasannya terukur:
dengan 48rem bersama, tablet 768px (bilahnya 683px) menggambar DUA tombol
selebar 323px untuk kata "Cetak" yang cuma butuh 101 — dua baris perkakas, dan
222px kosong di dalam satu tombol.

Lebar bilah terukur per lebar layar: 390→315 · 768→683 · 900→811 · 1024→931 ·
1280→880 (sidebar 300px) · 1440→1040 · 1920→1520.

### Terbukti

- `OrchaFyjRinciLengkapTest` **39 lulus** (104 penegasan), tiga uji baru:
  letak bilahnya lewat DOM (bukan pencarian teks — `dsb-hero-aksi` tetap ADA
  di halaman lewat lembar gaya dasbor, jadi penjaga "tidak memuat string"
  merah selamanya tanpa ada yang salah), keempat tombolnya masih ada, dan
  tiap nama panjang punya bentuk pendeknya.
- Mutasi: bilah dikembalikan ke dalam kepala → **1 merah**; satu bentuk
  pendek dihapus → **1 merah**. Keduanya dipulihkan.
- Ketujuh angka **0 / BERSIH**: `fyj-rinci` 390/768/1280/1440, `fyj-rinci-biasa`
  1280, `fyj-rinci-sepi` 1280, `fyj-tl-borang` 1280.
- Probe luberan **0** di 390/768/900/1024/1280/1440/1920, `sisaKanan=0` di
  semuanya (bilahnya selalu mengisi kartunya).

### Cacat LAMA yang ikut terukur tapi TIDAK dikerjakan sekarang

`[RINGAN] find-your-journey/detail.blade.php — lencana panjang terpotong di 390px`

```
Munculkan: scratchpad/probe-kepala.js di 390 — dan MATA pada PNG-nya
Terjadi:   kepala menggulir diam-diam (scrollWidth 383 vs clientWidth 313).
           Lencana "Berlaku sampai 29 Mar 2027 · 87 hari lagi" menyusut ke
           254px lalu hurufnya terpotong: terbaca "87 hari lag".
           .dsb-hero memakai overflow:hidden, jadi tidak ada gulir mendatar
           dan ketujuh angka tetap 0.
Seharusnya: .dsb-lencana di baris kepala boleh white-space: normal di lebar
           ponsel — sudah jadi kebiasaan repo ini di kolom sempit
Rugi:      tampilan. TANGGAL kedaluwarsa voucher yang terpotong, jadi bukan
           hal sepele: itu yang dibacakan lewat telepon.
```

BUKAN kemunduran dari putaran ini: di `<768px` kepala sudah satu lajur, jadi
keluarnya tombol tidak mengubah lebar blok teksnya sama sekali.

### Yang SENGAJA tidak dikerjakan

- **Pemilih keadaan di kanan kepala**, seperti Detail Pendaftaran Trip dan
  Detail Sewa. Layar ini tidak punya keadaan yang bisa diubah dari kepala —
  hasil telepon diubah lewat panel "Catat panggilan", dan memindahkannya ke
  kepala memisahkannya dari catatan yang wajib menyertainya.
- **Bilah tiga tombol** (peserta tanpa nomor WhatsApp) memakai aturan bersama
  apa adanya: 33% di 768–1399 dan 50% di bawahnya. Terukur tidak meluber,
  tapi baris terakhirnya satu tombol melebar. Belum cukup sering untuk
  menambah pita keempat.

## Find Your Journey: tombol tindak lanjut berhenti meninggalkan separuh baris kosong (2 Jan 2027)

Dipotret pemilik proyek: **"masih ada space kosong"** — kartu Tindak lanjut,
"Catat panggilan" berdiri sendirian di baris pertama.

```
[SEDANG] find-your-journey/detail.blade.php — tiga tombol mengalir tidak
         pernah rata di kartu selebar ini
  Munculkan: scratchpad/probe-lanjut.js pada fyj-rinci-sepi di 1280
  Terjadi:   kartu 359px, petak tombol 313px. "Catat panggilan" 169 +
             "Tandai saja" 137 + "Tulis catatan" 148 = 470px, jadi tidak
             pernah muat sebaris. Yang tergambar: baris 1 satu tombol,
             LUBANG 145px di kanannya.
  Seharusnya: tidak ada separuh baris yang kosong pada susunan mana pun
  Rugi:      tampilan
```

Yang menentukan: **tiga tombol dengan lebar sewajarnya tidak punya susunan
mengalir yang rata.** `flex-wrap` hanya bisa memilih di mana barisnya putus,
tidak bisa membagi sisa lebarnya. Yang bisa rata cuma kisi.

### Bentuknya menyatakan maksud, bukan cuma menutup lubang

Tindakan **utama selebar kartu**, dua pendamping berbagi baris di bawahnya.
"Catat panggilan" yang sebaris dengan dua tombol lembut terbaca seperti salah
satu dari tiga pilihan setara — padahal ia satu-satunya yang mencatat hasil,
janji menelepon lagi, DAN menandai "sudah dihubungi" sekaligus.

### Empat susunan, dan semuanya diukur

Anaknya berubah-ubah: tombol utama hilang saat panel catat panggilan terbuka,
"Tulis catatan" hilang saat panel catatan terbuka. CSS tidak bisa menghitung
baris sendiri — sesudah satu tombol melebar penuh, ganjil-genap tidak lagi
menjawab "siapa yang sendirian". Jadi dua aturan `:has()` terpisah.

Diuji di peramban dengan mencabut tombolnya satu per satu dari DOM yang sudah
tergambar, bukan dengan menalar:

| susunan | hasil | sisaKanan |
|---|---|---|
| utama + 2 pendamping | 313 / 153+153 | 0, 0 |
| utama + 1 pendamping | 313 / 313 | 0, 0 |
| 1 pendamping saja | 313 | 0 |
| 2 pendamping | 153+153 | 0 |

### Dua angka yang hampir lolos

1. **Nama terpanjang bukan yang tergambar di tangkapan pertama.** Sel 152,5px
   menyisakan 114,6px; "Tulis catatan" butuh 110,3 — lolos. Tapi labelnya
   berganti jadi **"Ubah catatan" (113,8)** begitu catatannya ada: sisa
   **0,8px**, yaitu batas yang jatuh pada huruf mana pun yang sedikit lebih
   lebar. Padding mendatar tombolnya dipangkas 18→10px di dalam kisi ini
   (di kisi, lebar SEL yang menentukan; padding bawaan cuma memotong tempat
   tulisannya), jadi sisanya 130,5px.
2. **Patokan ambangnya lebar KARTU, bukan lebar layar.** Kartu ini 315px pada
   layar 390 tapi 359px pada layar 1280, dan 500–900px pada 576–991 yang
   masih satu lajur. `@media` akan memberi jawaban yang sama untuk tiga
   keadaan yang berbeda. Jadi `@container lanjut (max-width: 21rem)` → satu
   kolom. Aturan lama "satu kolom di bawah 576px" dihapus: ia lahir saat
   tombolnya masih dua dan yang terpanjang "Tandai sudah dihubungi" (196px).

### Ikut dibetulkan karena terukur di petak yang sama

Petak Simpan/Batal meninggalkan **27px** kosong di kanan "Batal". Kisi dua
kolom sama lebar TIDAK bisa dipakai di sini — sel 152,5px tidak cukup untuk
"Simpan panggilan" yang butuh 166,5. `minmax(0,1fr) auto` menjawab keduanya
sekaligus, dan kebetulan juga menyatakan mana yang dimaksudkan.

### Terbukti

- `OrchaFyjRinciLengkapTest` **40 lulus** (112 penegasan); mutasi
  "tombol utama tidak lagi selebar kartu" → **1 merah**, dipulihkan.
- Probe lubang & luberan: **0** pada `fyj-rinci`, `fyj-rinci-sepi`,
  `fyj-tl-borang` di 390 dan 1280, keempat susunan anak.
- Ketujuh angka **0 / BERSIH**: `fyj-rinci` 390/1280, `fyj-rinci-sepi` 1280,
  `fyj-tl-borang` 390/1280.

## Find Your Journey: baris lencana kepala — aturannya TIDAK PERNAH JALAN (2 Jan 2027)

Dipotret pemilik proyek: **"masih kurang rapi"** — baris lencana di kepala
layar rinci. Sebabnya bukan jaraknya yang kurang pas, melainkan bahwa seluruh
blok aturannya mati.

```
[SEDANG] find-your-journey/detail.blade.php — .fyj-lencana-kepala tergambar
         display:block, bukan flex
  Munculkan: scratchpad/probe-lencana.js pada fyj-rinci di 1440
  Terjadi:   display=block. Wadahnya ditulis
             <span class="d-block fyj-lencana-kepala">, dan Bootstrap
             menulis .d-block { display: block !important } — tanda seru itu
             mengalahkan display:flex. Akibatnya: gap 18px/10px inert (jarak
             antar pil yang terukur 4px itu SPASI TEKS, jarak antar baris 0),
             align-items:center inert, dan pil-pilnya diratakan garis dasar
             inline sehingga tingginya tidak sama.
  Seharusnya: flex, gap 18/10, semua pil setinggi 26px dan setara
  Rugi:      tampilan
```

Yang membuatnya bertahan lama: **komentar di atas aturannya panjang dan
meyakinkan** — ada perhitungan mengapa jarak barisnya 18px dan bukan 14px,
"sudah dinaikkan dua kali", "terbaca rapat oleh pemilik proyek". Semua itu
ditulis untuk aturan yang tidak pernah berlaku satu piksel pun. Komentar yang
rapi membuat orang berikutnya membaca niatnya, bukan hasilnya.

### Cacat kedua di baris yang sama: satu shorthand, tiga akibat

```
[SEDANG] find-your-journey/detail.blade.php — pil kode voucher 28,3px di
         antara pil-pil 26px, dan bukan monospace
  Munculkan: scratchpad/probe-salin.js pada fyj-rinci di 1440
  Terjadi:   .fyj-salin memakai `font: inherit`. Shorthand itu menulis ulang
             EMPAT hal sekaligus:
               font-size   -> 14,4px, menimpa .fyj-kode (.8rem = 12,8px)
               font-family -> huruf badan, menimpa monospace .orcha-kode
               font-weight -> 400, menimpa 700 .orcha-kode
  Seharusnya: tidak ada pewarisan huruf sama sekali di situ — .orcha-kode
             sudah menentukan keluarga & ketebalan, .fyj-kode ukurannya,
             dan gaya pembuat peramban kalah dari keduanya tanpa dibantu
  Rugi:      tampilan, dan SATU lagi: monospace bukan selera di sini —
             kode ini dibacakan lewat telepon, dan di huruf badan 0 dan O
             sulit dibedakan
```

Sesudah keduanya dibetulkan, terukur di 1440: delapan pil **semuanya 26,0px**,
satu garis y per baris, jarak kolom 10px, jarak baris 18px. Sisa kanan baris 1
157px dan baris 2 151px — selisih 6px, jadi tepi kanannya tidak lagi bergerigi.

### Ikut tertutup: dua cacat yang sebelumnya cuma dicatat

Cacat `[RINGAN] lencana panjang terpotong di 390px` dari catatan sebelumnya
**selesai di sini**, dan sekaligus satu yang belum sempat dicatat:

- `.dsb-lencana` memakai `white-space: nowrap`, dan sebagai anak flex ia
  MENYUSUT sampai selebar petaknya lalu hurufnya terpotong — "Berlaku sampai
  29 Mar 2027 · 87 hari lag" di 390px. Sekarang `white-space: normal` untuk
  lencana (bukan untuk kode vouchernya: nomor yang patah di tengah dibacakan
  salah) di bawah 576px. Terukur: **terpotong=0**, dua lencana pecah dua baris.
- Begitu lencananya tidak lagi memaksa lebar, blok teks kepalanya menyusut ke
  ukuran yang benar (254 → 224px) dan **nama peserta berhenti terpotong**:
  "Bu Yanti Kusumawardani" sekarang membungkus dua baris. Kepala yang tadinya
  menggulir diam-diam (scrollWidth 383 lawan clientWidth 313) sekarang tidak.

Jarak barisnya juga turun ke 10px di bawah 576px. Alasan 18px tertulis untuk
dua pil yang BERTUMPUK di dalam baris berisi beberapa pil; saat tiap baris
cuma berisi satu pil, yang terbaca sebuah daftar menurun, dan 18px x 7
menambah 56px kosong ke layar pertama. Delapan pil: 334px → 300px.

### Satu penjaga HAMPA yang ketahuan karena mutasinya lolos

Penjaga d-block pertama ditulis
`expect($kelas)->not->toContain(' d-block ', 'pesan…')`. Mutasinya **LOLOS**:
`toContain` variadik, jadi argumen kedua dibaca sebagai jarum KEDUA, dan
`not` atas dua jarum lolos begitu salah satunya tidak ada — pesannya memang
tidak pernah ada di dalam kelas. Varian keempat dari pelajaran yang sama di
repo ini, dan yang pertama dalam bentuk `not`.

Larangan `font: inherit` sehalaman juga merah pada percobaan pertama: bentuk
itu sah dan dipakai lembar gaya bersama. Penjaganya sekarang memeriksa ISI
BLOK aturannya lewat regex, bukan seluruh halaman.

### Terbukti

- `OrchaFyjRinciLengkapTest` **43 lulus** (125 penegasan), tiga uji baru.
- Mutasi: `d-block` dikembalikan → **1 merah**; `font: inherit` dikembalikan
  → **1 merah**. Keduanya dipulihkan.
- Ketujuh angka **0 / BERSIH**: `fyj-rinci` 390/768/1280/1440,
  `fyj-rinci-biasa` 390, `fyj-rinci-sepi` 1280, `fyj-tl-borang` 390.

## Layanan & Armada: enam belas pintu jadi delapan (2 Jan 2027)

Permintaan pemilik proyek: "kalau di jadikan seperti pesanan masuk lebih
bagus nya fitur apa saja ?" lalu "kerjakan semua nya".

Kelompok **Layanan & Armada** di bilah samping berisi enam belas baris, dan
mencari satu halaman di situ berarti membaca seluruhnya dari atas. Lima
peleburan, semuanya memakai uji yang sama dengan kelompok Pemesanan: bukan
"mirip topiknya", melainkan orang yang mengerjakan SATU tugas BERPINDAH di
antara layar-layar itu — dan selama pintunya terpisah, tiap perpindahan
kembali dulu ke bilah samping.

| Pintu baru | Isinya | Kenapa satu |
|---|---|---|
| **Harga & Kalender** | Master Harga · Hari Libur · Musim Harga | Hari Libur cuma memilih antara dua tarif yang diisi di Master Harga. Dan Hari Libur lawan Musim Harga adalah dua layar yang PALING MUDAH TERTUKAR di seluruh Orcha — Nataru yang diisi sebagai tanggal merah dibayar tarif hari Sabtu, tanpa satu pun tanda. |
| **Laporan Untung** | Keuntungan Paket · Keuntungan Sewa · Keuangan Trip | Ketiganya hanya DIBACA dan menjawab satu pertanyaan yang sama pada akhir bulan. |
| **RAB & Itinerary** | RAB · Tunggakan Rekap | Yang menagih vendor membuka Tunggakan untuk mencari TRIP MANA, lalu membuka RAB trip itu. |
| **Potongan Harga** | Promo Rombongan · Kode Rujukan | Keduanya menurunkan harga; yang membuka salah satunya hampir selalu sedang menimbang keduanya. |
| **Armada** | Daftar Unit · Vendor Sewa · Bagian Pemeriksaan | Satu unit dari tiga sisi: harga yang kita JUAL, harga yang kita BAYAR, dan apa yang diperiksa saat diserahkan dan kembali. |

Yang SENGAJA tetap berdiri sendiri, dan alasannya:

- **Paket Wisata** — pintu masuk ke hampir semua pekerjaan lain.
- **Vendor** (katering, tiket, asuransi) — dibuka dari dua arah: baris harga
  DAN rincian biaya RAB. Tidak ikut Armada: orangnya berbeda dan tabelnya
  berbeda di Orcha, peringatan yang sudah tertulis sejak Vendor Sewa lahir.
- **Pelanggan** — data ORANG, dibuka dari pembatalan, pendaftaran, dan
  rujukan sama seringnya. Menumpangkannya pada salah satunya
  menyembunyikannya dari dua lainnya.

### Satu cacat nyata yang lahir saat mengerjakannya

```
[SEDANG] partials/tab-fitur.blade.php:90 — dua tab menyala sekaligus di Tunggakan Rekap
  Munculkan: buka /admin/orcha/rab/tunggakan
  Terjadi:   kartu RAB & Itinerary DAN kartu Tunggakan Rekap keduanya is-aktif
  Seharusnya: satu saja
  Rugi:      cuma tampilan — tapi penandanya berhenti menjawab "saya di mana"
```

Sebabnya aturan awalan yang memang diinginkan: halaman anak menyalakan tab
induknya. `/admin/orcha/rab` adalah AWALAN dari `/admin/orcha/rab/tunggakan`,
jadi keduanya cocok. Yang memperbaikinya **pencocokan terpanjang yang
menang** — jalur persis selalu lebih panjang daripada awalan mana pun yang
cocok, jadi satu aturan menyelesaikan keduanya tanpa membuang cabang halaman
anak. Direkam di `TabFiturAktifTest`; mutasi (kembali ke "setiap yang cocok
menyala") membuat **tepat penjaga itu** merah dan tidak satu pun yang lain.

### Cacat kedua: keterangan bilah tab terpotong di ponsel, dan tujuh angka diam

`.pt-grup-ket` dipakai bersama sembilan belas layar dan aturannya
`white-space: nowrap; text-overflow: ellipsis` — kalimat kepanjangan tidak
melipat, ia TERPOTONG, dan yang hilang bagian belakangnya: justru bagian yang
membedakan kedua tab. Terukur di 390px:

| Bilah | scrollWidth | tersedia | |
|---|---|---|---|
| tab-potongan | 346 | 280 | terpotong |
| tab-armada | 317 | 280 | terpotong |
| tab-rab | 300 | 281 | terpotong |
| tab-harga | 272 | 272 | pas |
| tab-untung | 251 | 251 | pas |

Ketujuh angka `periksa-rapi` melaporkan **BERSIH** untuk ketiganya. Ketiganya
dipendekkan sampai `scrollWidth == clientWidth`; batas 46 huruf dijaga
`OrchaTabLayananTest`, dan angkanya dari pengukuran itu, bukan selera.

### Terbukti

- `OrchaTabLayananTest` **6 lulus** (101 penegasan) — penjaga baru:
  tiap layar memanggil bilah tabnya, rute bilah tab == rute bilah samping,
  tiap rute ada, izin Keuangan Trip sama di kedua tempat, Keuangan Trip
  menumpang butir Laporan Untung, keterangan muat di 390px.
- Mutasi: satu `@include` dicabut + satu rute saudara dibuang →
  **2 merah**; keduanya dipulihkan.
- `TabFiturAktifTest` **5 lulus**, `OrchaMenuKelompokTest` **3 lulus**
  (tetap 31 tujuan — yang dihitung TUJUAN, bukan baris menu).
- Ketujuh angka **0 / BERSIH**: `tab-harga` 390/768/1280, `tab-rab`
  390/768/1280, `tab-untung` 390/768/1280, `tab-potongan` 390/768/1280,
  `tab-armada` 390/768/1280.

### Sengaja TIDAK dikerjakan sekarang

- **Penanda angka di kartu Tunggakan Rekap.** Layak ditandai, tetapi angkanya
  butuh satu panggilan ke Orcha pada SETIAP layar yang menggambar bilah ini —
  termasuk RAB yang sudah berat. Penanda yang dibayar satu permintaan
  jaringan per halaman bukan penghematan. Berikutnya: satu endpoint
  `rab/perhatian` yang dibaca sekali dan disimpan sebentar, seperti
  `PerhatianBertab` di kelompok Pemesanan.
- **Lima layar di bawah bilah baru ini masih kartu Bootstrap** lewat
  `partials/kepala` (Keuntungan Paket, Promo, Rujukan, Armada, Bagian
  Pemeriksaan). Bilahnya membawa lembar gayanya sendiri, jadi ia rapi di
  sana — tapi kepala halamannya belum sebahasa dengan yang lain.

## Modal paket dari RAB kehilangan seluruh biaya tetapnya (2 Jan 2027)

Dilaporkan pemilik proyek dengan tangkapan layar: "ketika itinerary di fitur
RAB & Itinerary di klik button jadikan penawaran lalu masuk ke paket wisata,
modal per orang, minimal peserta, dan keuntungannya tidak sesuai".

```
[BERAT] orcha-journey-web app/Support/Rab/PaketDariRab.php:160 — modal paket
        hanya modal variabel; seluruh biaya tetapnya lenyap
  Munculkan: RAB open trip berisi carter + hotel + tiket, tekan "Jadikan paket"
  Terjadi:   RAB-2612-HVD6 — RAB: modal Rp 1.828.692, untung Rp 81.308 (4,4%)
             paket yang lahir: modal Rp 671.000, untung Rp 1.239.000 (64,9%)
  Seharusnya: keduanya angka yang sama
  Rugi:      UANG. harga_modal paket membekukan modal tiap pendaftar baru
             (PendaftaranOpenTrip::240), dibaca Keuntungan Paket, dan dipakai
             SaranPromoRombongan memutuskan potongan yang masih sehat
```

Sebabnya `untuk_pendaftaran.harga_modal` adalah modal **variabel** saja. Ia
sengaja dipisah karena PENDAFTARAN menyimpan `biaya_tetap` di kolomnya
sendiri lalu menjumlahkannya kembali. Paket tidak punya kolom itu dan memang
tidak boleh punya — satu paket private trip yang sama bisa berangkat dengan
carter berbeda dua kali lipat (migrasi `2026_09_06_120000`). Jadi begitu
angka variabel disalin ke paket, carter, hotel, dan guide-nya lenyap tanpa
satu pun galat, dan tidak ada kolom lain yang menampungnya.

**Bentuk paling tajamnya sudah terekam di uji yang ada dan hijau.** Pada
perlengkapan `PaketDariRabTest` nilai itu NOL — Hiace dan homestay dibayar
per rombongan, jadi seluruh modalnya biaya tetap — dan barisnya berbunyi
`expect($paket->harga_modal)->toBe($r['untuk_pendaftaran']['harga_modal'])`.
Ujinya menjaga paket open trip bermodal Rp 0: untung 100% di setiap laporan.

Cacat kedua, keluarga yang sama: `minimal_peserta` diambil dari
`peserta_minimum ?: jumlah_peserta` (10), sementara harganya dihitung atas
`pesertaDasar()` (13). Berangkat dengan 10 berarti tiga bagian biaya tetap
tidak ada pembayarnya — **sesuai aturan paketnya sendiri**, jadi tidak ada
apa pun yang berbunyi.

### Yang diperbaiki

| | Sebelum | Sesudah |
|---|---|---|
| `harga_modal` | `untuk_pendaftaran.harga_modal` | `per_orang.modal` |
| `minimal_peserta` | `peserta_minimum ?: jumlah_peserta` | `pesertaDasar()` |

`per_orang.modal`, bukan `modal_per_kepala`: keduanya sama saat harga
dihitung atas peserta target, tetapi berbeda saat RAB berdasar peserta
minimum — dan yang harus sepadan dengan harga jual adalah modal atas dasar
**yang sama** dengan harga itu dihitung. `modal_per_kepala` selalu membagi ke
`jumlah_peserta`.

Terukur sesudahnya (perlengkapan uji, 13 peserta): modal paket Rp 1.471.000
= modal RAB per kepala, untung Rp 59.000 = untung RAB, minimal peserta 13.

### Pemulihan untuk paket yang sudah terlanjur salah

`php artisan paket:selaraskan-modal-rab --kering` lalu tanpa `--kering`.
Penyelarasan otomatis sudah ada, tetapi hanya menyentuh RAB yang DISUNTING
lagi (`Rab::booted` dijaga `wasChanged()`) — paket yang RAB-nya sudah selesai
memegang angka lamanya selamanya. **Belum dijalankan di produksi**;
menunggu keputusan pemilik proyek.

Minimal peserta cuma **DILAPORKAN** perintah itu, tidak diubah: kolom itu
milik borang paket, dan admin boleh menurunkannya dengan sadar.

### Terbukti

- `PaketDariRabTest` **29 lulus** (113 penegasan), tujuh uji baru.
- Mutasi: kedua baris dikembalikan ke bentuk lama → **6 merah**, termasuk uji
  lama yang penegasannya dibalik. Dipulihkan, 29 hijau lagi.
- Suite Orcha **2890 lulus** (11.322 penegasan), `pint` PASS.
- Didorong `need → dev → main` (`a53d457`).

### Ditemukan, sengaja TIDAK dikerjakan sekarang

- `PendaftaranController:1590` membuat `Keberangkatan` dengan
  `harga_modal = untuk_pendaftaran.harga_modal` (variabel saja). Diperiksa:
  **bukan cacat** — pendaftaran pertama menyimpan `biaya_tetap` sendiri, dan
  biaya tetap memang hanya boleh ditagihkan sekali. Dicatat supaya tidak
  "diperbaiki" jadi ganda oleh orang berikutnya.
- Paket 15 di produksi masih memegang modal lama sampai perintah pemulihan
  dijalankan, dan minimal pesertanya (10) perlu diubah tangan jadi 13.
