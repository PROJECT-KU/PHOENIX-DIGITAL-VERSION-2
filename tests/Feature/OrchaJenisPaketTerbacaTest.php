<?php

use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranDetail;
use App\Livewire\Pages\Admin\Orcha\Pendaftaran\OrchaPendaftaranList;
use App\Models\EmployeeDetail;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Jenis paket harus TERBACA DI LAYAR, karena kodenya tidak menyebutkannya.
 *
 * Lahir dari pertanyaan pemilik proyek 29 Des 2026: "kode private trip apa,
 * apakah OT juga?" Jawabannya ya — `OT-` berarti "pendaftaran trip", bukan
 * "open trip" — dan kodenya tetap sama walaupun pendaftarannya pernah
 * dipindah antar jenis, sebab kode itu sudah ada di email, kwitansi, dan
 * percakapan WhatsApp pelanggan.
 *
 * Konsekuensinya: satu-satunya cara mengetahui jenisnya adalah MEMBACANYA.
 * Sebelum berkas ini, penandanya ada di daftar tetapi tidak pernah diuji,
 * dan di halaman detail tidak ada sama sekali.
 */
function jptAdmin(): User
{
    $peran = Role::firstOrCreate(['name' => 'uji-jenis-paket'], ['description' => 'Peran uji']);

    $izin = Permission::firstOrCreate(
        ['name' => 'akses_orcha'],
        ['display_name' => 'akses_orcha', 'group' => 'orcha', 'description' => 'uji']
    );

    if (! $peran->permissions()->where('permissions.id', $izin->id)->exists()) {
        $peran->permissions()->attach($izin->id);
    }

    $u = User::factory()->create(['role_id' => $peran->id, 'status' => 'active']);

    EmployeeDetail::create([
        'user_id' => $u->id, 'jabatan' => 'Uji', 'nomor_rekening' => '1234567890',
        'tanggal_lahir' => '1995-01-01', 'phone' => '081234567890', 'alamat' => 'Yogyakarta',
    ]);

    return $u->fresh();
}

/** Satu baris daftar, sependek mungkin tapi lengkap medan yang dibaca layar. */
function jptBaris(array $paket): array
{
    return [
        'id' => 11, 'kode' => 'OT-2311-MZVT8W', 'nama' => 'Eva',
        'whatsapp' => '081234567890', 'email' => null,
        'jumlah_peserta' => 4, 'pendamping_gratis' => 0, 'peserta_dibayar' => 4,
        'peserta' => [], 'jemput_per_titik' => [],
        'kesehatan_terisi' => 0, 'kesehatan_lengkap' => false,
        'paket' => $paket,
        'keberangkatan_id' => 11,
        'keberangkatan' => ['id' => 11, 'rentang_tanggal' => '6 Des 2026', 'aktif' => true],
        'tanggal_berangkat' => '2026-12-06', 'hari_ke_berangkat' => 11,
        'titik_jemput' => 'Jogja', 'catatan' => null, 'catatan_internal' => null,
        'status' => 'dp_masuk', 'status_label' => 'DP Masuk',
        'dibuat_pada' => now()->toIso8601String(),
        'tagihan' => [
            'total' => 1400000, 'total_teks' => 'Rp 1.400.000',
            'sudah' => 420000, 'sudah_teks' => 'Rp 420.000',
            'sisa' => 980000, 'sisa_teks' => 'Rp 980.000',
            'dp' => 420000, 'dp_teks' => 'Rp 420.000', 'dp_persen' => 30,
            'lunas' => false, 'jenis_disarankan' => 'pelunasan',
        ],
        'pembayaran' => [], 'pembatalan' => null,
        'titipan' => ['nominal' => 0, 'nominal_teks' => 'Rp 0', 'jumlah' => 0,
            'minta_kembali' => false, 'kunci' => '081234567890'],
        'kelebihan' => ['nominal' => 0, 'belum_dicatat' => 0, 'sudah_dicatat' => 0,
            'sisa_tagihan' => 980000, 'lunas' => false],
    ];
}

function jptSetel(array $paket): void
{
    config()->set('orcha.url', 'https://orcha.test/api/v1');
    config()->set('orcha.kunci', 'kunci-uji');
    Cache::flush();

    /*
     | Barisnya disimpan di luar closure, dan closure-nya yang membacanya.
     |
     | Http::fake() yang dipanggil dua kali dalam satu uji MENUMPUK stub,
     | bukan menggantinya — yang pertama tetap yang menjawab. Uji "tiga
     | kategori" memanggil penyetel ini tiga kali, dan tanpa ini ketiga
     | render mendapat kategori yang SAMA lalu lolos sambil tidak menguji
     | apa pun. Sudah menggigit di Orcha dua putaran lalu, dengan bentuk
     | yang sama persis.
     */
    $GLOBALS['jpt_baris'] = jptBaris($paket);

    Http::fake([
        '*/api/v1/rujukan*' => Http::response(['data' => [
            'status_pendaftaran' => ['baru' => 'Baru', 'dp_masuk' => 'DP Masuk', 'batal' => 'Batal'],
            'jenis_pembayaran' => ['dp' => 'Uang Muka (DP)'],
            'pembayaran' => ['pelunasan_hari_sebelum' => 5],
            'paket_wisata' => [],
        ]], 200),

        '*/api/v1/pendaftaran/11*' => fn () => Http::response(['data' => $GLOBALS['jpt_baris']], 200),

        '*/api/v1/pendaftaran*' => fn () => Http::response([
            'data' => [$GLOBALS['jpt_baris']],
            'meta' => ['halaman' => 1, 'halaman_terakhir' => 1, 'total' => 1,
                'jumlah_tab' => ['semua' => 1]],
        ], 200),

        '*' => Http::response(['data' => []], 200),
    ]);
}

function jptDaftar(array $paket): string
{
    jptSetel($paket);

    return Livewire::actingAs(jptAdmin())->test(OrchaPendaftaranList::class)->html();
}

function jptDetail(array $paket): string
{
    jptSetel($paket);

    return Livewire::actingAs(jptAdmin())
        ->test(OrchaPendaftaranDetail::class, ['pendaftaran' => 11])->html();
}

/* ------------------------------------------------- Yang dijawab layar */

test('pendaftaran di paket PRIVAT ber-kode OT, dan layarnya yang menyebut jenisnya', function () {
    /*
     | Inti seluruh berkas ini, ditulis sebagai satu kalimat yang bisa gagal.
     | Kode boleh OT- — memang begitu seharusnya — ASAL layarnya mengatakan
     | ini private trip. Yang tidak boleh adalah keduanya diam.
     */
    $html = jptDaftar(['id' => 4, 'nama' => 'Private Trip Dieng', 'titik_jemput' => [],
        'kategori' => 'private_trip', 'kategori_label' => 'Private Trip']);

    expect($html)->toContain('OT-2311-MZVT8W')
        ->toContain('class="dsb-lencana pd-jenis"')
        ->toContain('Private Trip');
});

test('halaman detail menyebut jenisnya juga, tepat di sebelah kodenya', function () {
    /*
     | Dipasang 30 Des 2026. Sebelum itu penandanya HANYA di daftar, dan yang
     | membuka halaman ini dari tautan, dari jejak audit, atau dari hasil
     | pencarian tidak pernah melihatnya — padahal di sinilah keputusan
     | diambil: dipindah, dibatalkan, ditagih.
     */
    $html = jptDetail(['id' => 4, 'nama' => 'Private Trip Dieng', 'titik_jemput' => [],
        'kategori' => 'private_trip', 'kategori_label' => 'Private Trip']);

    expect($html)->toContain('class="dsb-lencana pd-jenis-kepala"')
        ->toContain('Private Trip');
});

test('setiap kategori punya ikon dan warnanya sendiri, tidak cuma tulisannya', function () {
    /*
     | Warna sendirian tidak cukup — layar ini sudah memakai kuning untuk
     | "perlu dikerjakan" dan merah untuk "batal" — jadi IKON dulu, baru
     | warna. Dan semuanya harus BERBEDA: dua kategori berikon sama membuat
     | penandanya berhenti menjawab pertanyaannya.
     |
     | Daftarnya tumbuh — "Event Kantor" menyusul tiga yang pertama — dan
     | tiap yang baru WAJIB ikut di sini. Kategori yang tidak punya barisnya
     | sendiri di jenisPaket() tidak menggambar lencana sama sekali: barisnya
     | hilang diam-diam, bukan salah warna.
     */
    $jenis = [
        'open_trip' => 'Open Trip',
        'private_trip' => 'Private Trip',
        'study_tour' => 'Study Tour',
        'event_kantor' => 'Event Kantor',
    ];

    $ikon = [];
    $warna = [];

    foreach ($jenis as $kunci => $label) {
        $html = jptDaftar(['id' => 4, 'nama' => $label, 'titik_jemput' => [],
            'kategori' => $kunci, 'kategori_label' => $label]);

        preg_match('/pd-jenis" style="--c: (#[0-9a-f]{6})"[^>]*>\s*<i class="(bi bi-[a-z-]+)"/', $html, $c);

        expect($c)->not->toBeEmpty("kategori $kunci tidak menggambar lencana");

        $warna[$kunci] = $c[1];
        $ikon[$kunci] = $c[2];
    }

    expect(array_unique($ikon))->toHaveCount(count($jenis))
        ->and(array_unique($warna))->toHaveCount(count($jenis));
});

test('event kantor terbaca sebagai jenisnya sendiri, bukan rombongan privat', function () {
    /*
     | Sebelum kategori ini ada, gathering kantor dicatat sebagai private
     | trip — rombongan tertutup, memang mirip. Yang membedakan bukan
     | bentuk perjalanannya melainkan siapa yang membayar: kantor butuh
     | kwitansi atas nama perusahaan, dan laporannya ditanya per tahun
     | anggaran. Kalau lencananya tetap "Private Trip", tidak ada satu layar
     | pun yang bisa menjawab berapa rombongan kantor tahun ini.
     */
    $html = jptDaftar(['id' => 7, 'nama' => 'Gathering Kaliurang', 'titik_jemput' => [],
        'kategori' => 'event_kantor', 'kategori_label' => 'Event Kantor']);

    expect($html)->toContain('Event Kantor')
        ->and($html)->toMatch('/pd-jenis" style="--c: #1d4ed8"[^>]*>\s*<i class="bi bi-building-fill"/')
        // Dan BUKAN ikon gembok milik private trip.
        ->and($html)->not->toMatch('/pd-jenis"[^>]*>\s*<i class="bi bi-lock-fill"/');
});

test('kategori yang belum dikenal tidak menggambar lencana kosong', function () {
    /*
     | Lencana berikon tanda tanya untuk kategori keempat lebih buruk
     | daripada tidak ada: ia terbaca sebagai jenis yang benar-benar bernama
     | "tidak diketahui". Yang benar diam sampai tabelnya ditambah.
     */
    $html = jptDaftar(['id' => 9, 'nama' => 'Paket Baru', 'titik_jemput' => [],
        'kategori' => 'gathering_kantor', 'kategori_label' => 'Gathering Kantor']);

    /*
     | Jarumnya BENTUK MARKAHNYA. `pd-jenis` telanjang juga ada di aturan
     | gaya layar itu, dan isi <style> ikut terkirim ke peramban — penjaga
     | yang mencarinya di sana akan merah atas layar yang benar. Kelima
     | kalinya jebakan yang sama di repo ini.
     */
    expect($html)->not->toContain('class="dsb-lencana pd-jenis"');
});

test('label yang tidak dikirim Orcha diturunkan dari kuncinya, bukan dibiarkan kosong', function () {
    /*
     | Bentuk lama dari Orcha mengirim `kategori` tanpa `kategori_label`.
     | Lencana tanpa tulisan cuma ikon yang menggantung — dan ikon gembok
     | sendirian tidak mengatakan "private trip" kepada siapa pun yang belum
     | pernah melihat pasangannya.
     */
    /*
     | Nama paketnya sengaja TIDAK memuat kata "Private Trip", dan jarumnya
     | mencocokkan tulisan DI DALAM lencananya.
     |
     | Bentuk pertama uji ini cuma `toContain('Private Trip')` atas paket
     | bernama "Private Trip Dieng" — dan mutasi membuktikannya lolos hampa:
     | mengosongkan penggantinya tidak merahkan apa pun, sebab kalimat itu
     | tetap ada di judul barisnya.
     */
    $html = jptDaftar(['id' => 4, 'nama' => 'Dieng Eksklusif', 'titik_jemput' => [],
        'kategori' => 'private_trip']);

    expect($html)->toMatch(
        '/class="dsb-lencana pd-jenis"[^>]*>\s*<i class="bi [a-z-]+"><\/i>Private Trip\s*<\/span>/'
    );
});

test('daftar dan detail memakai tabel yang SAMA', function () {
    /*
     | Bukan pemeriksaan gaya. Sebelum 30 Des 2026 tabel ikon-dan-warnanya
     | diketik di dalam Blade daftar, dan memasang penanda yang sama di
     | halaman detail berarti mengetiknya untuk kedua kalinya. Dua tabel
     | sejajar akan menyimpang begitu kategori keempat lahir — dan yang
     | menyimpang tidak bersuara: satu layar menyebut jenisnya, satunya
     | diam, dan tidak ada galat di mana pun.
     |
     | Dijaga lewat HASILNYA, bukan lewat "apakah traitnya dipanggil":
     | warna dan ikon yang sama di dua layar adalah yang sebenarnya penting.
     */
    $paket = ['id' => 4, 'nama' => 'Private Trip Dieng', 'titik_jemput' => [],
        'kategori' => 'private_trip', 'kategori_label' => 'Private Trip'];

    preg_match('/pd-jenis" style="--c: (#[0-9a-f]{6})"[^>]*>\s*<i class="(bi bi-[a-z-]+)"/',
        jptDaftar($paket), $d);
    preg_match('/pd-jenis-kepala" style="--c: (#[0-9a-f]{6})"[^>]*>\s*<i class="(bi bi-[a-z-]+)"/',
        jptDetail($paket), $t);

    expect($d)->not->toBeEmpty()
        ->and($t)->not->toBeEmpty()
        ->and($t[1])->toBe($d[1])
        ->and($t[2])->toBe($d[2]);
});

/* -------------------------------------------------------- Pratinjau */

test('tulis pratinjau kepala detail dengan lencana jenis', function (string $berkas, string $kunci, string $label, string $nama) {
    if (! env('PRATINJAU')) {
        $this->markTestSkipped('PRATINJAU=1 untuk menulis berkasnya.');
    }

    jptSetel(['id' => 4, 'nama' => $nama, 'titik_jemput' => [],
        'kategori' => $kunci, 'kategori_label' => $label]);

    $html = $this->actingAs(jptAdmin())->get('/admin/orcha/pendaftaran/11')
        ->assertOk()->getContent();

    // Tanpa livewire.js, Alpine tidak jalan dan ketujuh angka keluar NOL —
    // bukan karena rapi, melainkan karena tidak ada yang terukur.
    expect($html)->toContain('livewire.js');

    $dir = public_path('pratinjau');
    is_dir($dir) || mkdir($dir, 0775, true);

    file_put_contents($dir.'/'.$berkas.'.html', str_replace(
        'http://localhost/',
        rtrim(env('PRATINJAU_ASAL', 'http://localhost:8000'), '/').'/',
        $html,
    ));

    expect(file_exists($dir.'/'.$berkas.'.html'))->toBeTrue();
})->with([
    'private trip' => ['detail-jenis-paket', 'private_trip', 'Private Trip', 'Dieng Eksklusif 2H1M'],
    // Jenis keempat dipotret sendiri: birunya yang menentukan apakah ia
    // terbaca terpisah dari ungu private trip, dan itu tidak bisa dijawab
    // oleh angka kontras saja.
    'event kantor' => ['detail-jenis-event-kantor', 'event_kantor', 'Event Kantor', 'Gathering Kaliurang 2H1M'],
])->group('pratinjau');
