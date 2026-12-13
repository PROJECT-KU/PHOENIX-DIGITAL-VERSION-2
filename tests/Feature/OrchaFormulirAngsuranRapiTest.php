<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Tata letak FORMULIR angsuran — layar yang muncul sesudah "Buat jadwal
 * cicilan" ditekan, selagi jadwalnya belum terbit.
 *
 * Dua cacat yang lahir dari lebar kartunya, keduanya terlihat pada tangkapan
 * layar pemilik proyek dan terukur ulang di 390/768/1280/1440:
 *
 *   1. NOMINAL TIAP TERMIN TERLEMPAR KE BARIS SENDIRI, MENEMPEL TEPI KIRI.
 *      Barisnya kisi tiga kolom, sementara ".kapan" merentang "grid-column:
 *      2 / 4" — petak yang tersisa untuk ".berapa" habis, dan penempatan
 *      otomatis membuangnya ke baris berikutnya di kolom satu. Jadi
 *      "Rp 684.000" duduk di bawah-kiri, bukan sejajar dengan termin yang
 *      dimaksudnya. Angka uang yang tidak sejajar dengan barisnya adalah
 *      angka yang gampang dibaca untuk termin yang salah — dan di layar ini
 *      angka itulah yang disebutkan admin ke pelanggan lewat telepon.
 *
 *   2. LUBANG KOSONG SELEBAR KARTU. Pesanan yang hanya boleh dicicil dua kali
 *      menghasilkan TEPAT SATU kartu pilihan, dan kartu itu melebar penuh.
 *      Daftar termin yang menurun ke bawah di dalamnya menyisakan ±1.000px
 *      kosong di kanan tiap baris.
 *
 * Yang diperiksa di sini SUMBER gayanya, bukan hasil rendernya: PHPUnit tidak
 * menata letak. Kalau penempatan eksplisitnya dicabut, penempatan otomatis
 * kembali — tanpa galat, tanpa tanda apa pun di suite yang lain.
 */
function adminFormulirAngsuran(): User
{
    $role = Role::create([
        'name' => 'uji-formulir-angsuran-'.uniqid(),
        'description' => 'Peran uji formulir angsuran',
    ]);

    foreach (['akses_orcha', 'view_orcha_kesehatan'] as $nama) {
        $izin = Permission::firstOrCreate(['name' => $nama],
            ['display_name' => $nama, 'group' => 'orcha', 'description' => 'uji']);
        $role->permissions()->attach($izin->id);
    }

    $user = User::factory()->create(['role_id' => $role->id]);

    EmployeeDetail::create([
        'user_id' => $user->id, 'jabatan' => 'Admin Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $user->fresh();
}

/**
 * Satu baris pendaftaran seperti yang dikirim Orcha. Disalin di sini, bukan
 * dipakai bersama dari berkas uji lain: fungsi di berkas uji hanya termuat
 * bila berkas itu ikut dijalankan, jadi memanggilnya dari sini membuat uji ini
 * merah saat dijalankan sendirian.
 */
function barisFormulirAngsuran(): array
{
    return [
        'id' => 13, 'kode' => 'OT-0112-ANGS1', 'nama' => 'Bu Sri',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 2, 'pendamping_gratis' => 0, 'peserta_dibayar' => 2,
        'peserta' => [], 'jemput_per_titik' => [], 'bus_per_kelompok' => [], 'kamar_per_kelompok' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => true, 'peserta_belum_isi' => [],
        'paket' => ['id' => 5, 'nama' => 'Open Trip Bromo', 'titik_jemput' => []],
        'nama_paket' => 'Open Trip Bromo',
        'tanggal_berangkat' => now()->addDays(50)->toDateString(),
        'hari_ke_berangkat' => 50, 'pengingat_pelunasan_pada' => null,
        'titik_jemput' => 'Jogja', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'baru', 'status_label' => 'Baru',
        'riwayat_penggantian' => [], 'surat_penggantian' => null, 'surat_penggantian_pada' => null,
        'tautan_kesehatan' => null, 'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 2280000, 'total_teks' => 'Rp 2.280.000',
            'sudah' => 0, 'sudah_teks' => 'Rp 0',
            'sisa' => 2280000, 'sisa_teks' => 'Rp 2.280.000',
            'dp' => 684000, 'dp_teks' => 'Rp 684.000', 'dp_persen' => 30,
            'lunas' => false, 'jenis_disarankan' => 'dp',
        ],
        'pembayaran' => [], 'pembatalan' => null, 'tagihan_doku' => null,
    ];
}

/** Satu pilihan saja — keadaan yang melahirkan lubangnya (maks_termin = 2). */
function pilihanAngsuranUji(): array
{
    return [[
        'jumlah_termin' => 2,
        'termin' => [
            [
                'urutan' => 1, 'label' => 'Uang muka 30%', 'nominal' => 684000,
                'nominal_teks' => 'Rp 684.000', 'jatuh_tempo' => '2026-12-14',
            ],
            [
                'urutan' => 2, 'label' => 'Angsuran ke-1', 'nominal' => 1596000,
                'nominal_teks' => 'Rp 1.596.000', 'jatuh_tempo' => '2027-01-28',
            ],
        ],
    ]];
}

/**
 * Http::fake() yang dipanggil dua kali TIDAK mengganti stub sebelumnya untuk
 * pola yang sama, jadi seluruh payload disusun sekali di sini. Jebakan yang
 * sudah tercatat di OrchaAngsuranSelesaiTest.
 */
function layarFormulirAngsuran(array $angsuran = []): string
{
    Http::fake([
        '*/rujukan*' => Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru'],
            'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)'],
            'pembayaran' => ['pelunasan_hari_sebelum' => 5],
            'paket_wisata' => [],
            'doku' => ['aktif' => false, 'metode' => []],
        ]]),
        '*/angsuran*' => Http::response(['data' => array_merge([
            'boleh_diangsur' => true, 'lunas' => false, 'maks_termin' => 2,
            'total' => 2280000, 'total_teks' => 'Rp 2.280.000', 'sisa_teks' => 'Rp 2.280.000',
            'ingatkan_hari_sebelum' => 3, 'alasan' => null,
            'pilihan' => pilihanAngsuranUji(), 'rencana' => null,
        ], $angsuran)]),
        '*' => Http::response(['data' => barisFormulirAngsuran(), 'meta' => []]),
    ]);

    return Livewire::actingAs(adminFormulirAngsuran())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 13])
        ->call('bukaFormulirAngsuran')
        ->html();
}

beforeEach(function () {
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    cache()->forget('orcha.rujukan');
});

test('formulirnya memang terbuka dengan pilihan dan nominalnya', function () {
    // Penjaga dari penjaganya: kalau formulirnya tidak terbuka, ketiga uji di
    // bawah memeriksa halaman yang tidak memuat satu pun kelas yang dimaksud
    // dan lolos hampa.
    $html = layarFormulirAngsuran();

    expect($html)->toContain('orcha-pilih-termin');
    expect($html)->toContain('2× pembayaran');
    expect($html)->toContain('Rp 1.596.000');
    expect($html)->toContain('Terbitkan jadwal');
    expect($html)->toContain('Boleh dicicil sampai 2×');
});

test('nominal tiap termin ditempatkan EKSPLISIT di kolom kanan barisnya', function () {
    /*
     | Cacat nyata: ".kapan" merentang "grid-column: 2 / 4" pada kisi tiga
     | kolom, sehingga petak untuk ".berapa" habis dan nominalnya terlempar ke
     | baris ketiga di tepi kiri — berjarak jauh dari termin yang dimaksudnya.
     |
     | Penempatan otomatis TIDAK boleh dipakai di baris yang memuat angka
     | uang: ia berubah diam-diam begitu ada satu anak baru ditambahkan.
     */
    $html = layarFormulirAngsuran();

    expect($html)->toContain('.orcha-pilih-termin .rinci .berapa {');
    expect($html)->toContain('grid-column: 3;');
    expect($html)->toContain('grid-row: 1 / span 2;');

    // Rentang lama tidak boleh kembali sebagai aturan desktop. Di ponsel ia
    // dipakai lagi dengan sengaja — di situ nominalnya pindah ke baris
    // pertama lebih dulu — jadi yang dilarang persis bentuk desktopnya.
    expect($html)->not->toContain("    .orcha-pilih-termin .rinci .kapan {\n        grid-column: 2 / 4;");
});

test('pilihan dan termin MENGISI lebar kartunya, tidak menyisakan petak kosong', function () {
    /*
     | Kisi auto-fit meninggalkan petak kosong seukuran kartu di sebelah
     | anggota terakhir yang tertinggal sendirian di barisnya — terukur
     | 340×290 piksel di 768px untuk tiga pilihan, dan ±1.000px di kanan tiap
     | baris termin saat pilihannya cuma satu.
     |
     | Anak flex yang boleh tumbuh selalu menghabiskan sisa barisnya, berapa
     | pun jumlah anggotanya; karena itu basis-nya yang disebut, bukan jumlah
     | kolomnya.
     */
    $html = layarFormulirAngsuran();

    expect($html)->toContain('.orcha-pilih-termin .opsi {');
    expect($html)->toContain('flex: 1 1 15rem;');

    expect($html)->toContain('.orcha-pilih-termin .rinci {');
    expect($html)->toContain('flex: 1 1 17rem;');

    // Tinggi kartu TIDAK disamakan: 2× punya dua baris, 4× punya empat, dan
    // kartu yang direntangkan setinggi tetangganya menyisakan petak putih
    // sebesar dua baris di dalam dirinya sendiri.
    expect($html)->toContain('align-items: flex-start;');
});

test('batas berapa kali boleh dicicil disebut di pita yang memuat totalnya', function () {
    /*
     | Pertanyaan kedua admin — sesudah "berapa totalnya" — selalu "boleh
     | dipecah berapa kali". Sebelum ini jawabannya hanya bisa disimpulkan
     | dengan menghitung sendiri berapa kartu pilihan yang muncul di bawah,
     | dan sisa pita di layar lebar kosong melompong.
     */
    // Angkanya ikut Orcha, tidak dikarang layar — karena itu yang dipasang di
    // sini 3, sementara payload bawaannya 2. Http::fake() hanya boleh disusun
    // SEKALI per uji: panggilan kedua tidak mengganti stub untuk pola yang
    // sama, jadi dua nilai tidak bisa diperiksa dalam satu uji.
    expect(layarFormulirAngsuran(['maks_termin' => 3]))
        ->toContain('Boleh dicicil sampai 3×');
});
