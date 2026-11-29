<div>
    @php
        $edit = $this->mode !== 'create';

        // Gambar yang DITAMPILKAN: berkas yang baru diunggah lebih dulu, lalu
        // gambar tersimpan. Dibedakan supaya admin tahu mana yang akan dipakai
        // saat menekan Simpan — dulu keduanya tampil sama dan satu-satunya cara
        // tahu unggahannya masuk atau tidak adalah menyimpan lalu memeriksa.
        $gambarBaru = $gambar && is_object($gambar) && ! $errors->has('gambar');
        $urlBaru = $gambarBaru ? \App\Support\PratinjauUnggahan::url($gambar) : null;
        $urlLama = $existingImage ? asset('storage/img/ProductBundlings/'.$existingImage) : null;
        $urlTampil = $urlBaru ?: $urlLama;

        $angka = fn ($teks) => (int) preg_replace('/[^0-9]/', '', (string) $teks);
        $nAwal = $angka($harga_awal);
        $nBundling = $angka($harga_bundling);
        $hemat = $nAwal > $nBundling ? $nAwal - $nBundling : 0;

        $statusOpsi = [
            'active' => ['Aktif', 'bi-broadcast', '#16a34a', 'Tampil di etalase sesuai jadwal di bawah'],
            'non-active' => ['Non-aktif', 'bi-eye-slash', '#64748b', 'Disembunyikan, apa pun jadwalnya'],
        ];
    @endphp

    <form wire:submit.prevent="save" class="pb-tata">
        {{-- ================== KOLOM UTAMA ================== --}}
        <div class="pb-utama">
            {{-- ---------- Informasi dasar ---------- --}}
            <div class="dsb-kartu">
                <div class="dsb-kartu-isi">
                    <div class="pb-kepala">
                        <span class="dsb-ikon is-kecil" style="--c: #7c3aed"><i class="bi bi-card-heading"></i></span>
                        <div>
                            <b>Informasi Paket</b>
                            <span>Nama paket inilah yang dibaca pembeli di etalase dan di keranjang.</span>
                        </div>
                    </div>

                    <div class="pb-medan dsb-medan">
                        <label class="dsb-label" for="pb-nama">Nama Paket <span class="text-danger">*</span></label>
                        <input id="pb-nama" type="text" wire:model.live.debounce.400ms="nama_paket" class="dsb-isian"
                            placeholder="Contoh: Paket Cek Plagiasi">
                        @error('nama_paket') <small class="pb-galat">{{ $message }}</small> @enderror
                    </div>

                    <div class="pb-medan dsb-medan">
                        <span class="dsb-label">Status <span class="text-danger">*</span></span>
                        <div class="pb-dua" role="radiogroup" aria-label="Status paket">
                            @foreach ($statusOpsi as $nilai => [$label, $ikon, $warna, $ket])
                                <label class="pb-slot {{ $status === $nilai ? '' : 'is-kosong' }}" style="--c: {{ $warna }}; grid-template-columns: auto 1fr; align-items: center; cursor: pointer;">
                                    <input type="radio" wire:model.live="status" value="{{ $nilai }}" style="accent-color: {{ $warna }};">
                                    <span>
                                        <b style="display: block; font-size: .9rem; color: #1c1f26;"><i class="bi {{ $ikon }}" style="color: {{ $warna }};"></i> {{ $label }}</b>
                                        <small style="color: #6b7280; font-size: .76rem;">{{ $ket }}</small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('status') <small class="pb-galat">{{ $message }}</small> @enderror
                    </div>
                </div>
            </div>

            {{-- ---------- Isi paket ---------- --}}
            <div class="dsb-kartu">
                <div class="dsb-kartu-isi">
                    <div class="pb-kepala">
                        <span class="dsb-ikon is-kecil" style="--c: #ea580c"><i class="bi bi-box-seam"></i></span>
                        <div>
                            <b>Isi Paket</b>
                            <span>
                                Dua produk pertama disarankan terisi; sisanya opsional. Untuk produk
                                <b>jasa</b> (yang perlu kirim dokumen), kolom angkanya berarti
                                <b>jumlah pengecekan</b> — isi <b>1</b> untuk satu kali cek.
                            </span>
                        </div>
                    </div>

                    @error('products_selected') <small class="pb-galat" style="margin-bottom: 10px;">{{ $message }}</small> @enderror

                    @foreach (['product_1', 'product_2', 'product_3', 'product_4', 'product_5'] as $field)
                        @php
                            /*
                             | Produk JASA diperlakukan berbeda di dua kolom berikutnya.
                             |
                             | Angka di sana bukan lama waktu melainkan JUMLAH PENGECEKAN:
                             | Order::kuotaDasarPerJenis() menghitungnya sebagai
                             | duration_value x quantity, dan satuannya tidak berpengaruh
                             | sama sekali terhadap kuota. Dengan label "Durasi" dan satuan
                             | "Bulan/Tahun", admin yang menulis "1 Tahun" mengira memberi
                             | layanan setahun — padahal yang diberikan SATU kali cek.
                             */
                            $selBundleProd = $products->firstWhere('id', $$field);
                            $slotJasa = (bool) ($selBundleProd->butuh_file ?? false);
                        @endphp
                        <div class="pb-slot {{ $selBundleProd ? '' : 'is-kosong' }}">
                            <div>
                                <span class="pb-slot-nomor">
                                    <i class="bi bi-{{ $loop->iteration }}-circle-fill"></i>
                                    Produk {{ $loop->iteration }}
                                    <span style="color: #9ca3af; font-weight: 600; text-transform: none; letter-spacing: 0;">
                                        · {{ $loop->iteration <= 2 ? 'disarankan' : 'opsional' }}
                                    </span>
                                </span>
                                <button type="button" onclick="bundlingProductPicker(this, '{{ $field }}')"
                                    class="pb-pilih-btn {{ $selBundleProd ? '' : 'is-kosong' }}">
                                    <span>{{ $selBundleProd->nama_akun ?? 'Pilih produk…' }}</span>
                                    <i class="bi bi-chevron-expand" style="color: #9ca3af;"></i>
                                </button>
                            </div>
                            <div class="pb-dua" style="gap: 8px;">
                                <div>
                                    <label class="dsb-label" style="font-size: .74rem;">{{ $slotJasa ? 'Jumlah pengecekan' : 'Durasi' }}</label>
                                    <input type="number" min="1" wire:model.defer="durations.{{ $field }}.value" class="dsb-isian">
                                </div>
                                <div>
                                    <label class="dsb-label" style="font-size: .74rem;">Satuan</label>
                                    @if ($slotJasa)
                                        {{-- Pemilih satuan DISEMBUNYIKAN, bukan sekadar diberi pilihan
                                             baru: apa pun isinya tidak mengubah kuota, jadi pilihan
                                             yang ada di layar hanya mengundang salah isi. Nilainya
                                             dipaksa 'bulan' saat disimpan (buildDurations()). --}}
                                        <div class="pb-satuan-tetap" title="Produk jasa: angkanya jumlah pengecekan, bukan lama waktu">pengecekan</div>
                                    @else
                                        <select wire:model.defer="durations.{{ $field }}.type" class="dsb-isian">
                                            <option value="bulan" @selected(($durations[$field]['type'] ?? 'bulan') === 'bulan')>Bulan</option>
                                            <option value="tahun" @selected(($durations[$field]['type'] ?? '') === 'tahun')>Tahun</option>
                                        </select>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- ---------- Harga ---------- --}}
            <div class="dsb-kartu">
                <div class="dsb-kartu-isi">
                    <div class="pb-kepala">
                        <span class="dsb-ikon is-kecil" style="--c: #16a34a"><i class="bi bi-tags"></i></span>
                        <div>
                            <b>Harga</b>
                            <span>Harga Awal dicoret di etalase; Harga Bundling yang dibayar pembeli.</span>
                        </div>
                    </div>

                    <div class="pb-dua">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="pb-awal">Harga Awal <span class="text-danger">*</span></label>
                            <div class="pb-rupiah">
                                <span>Rp</span>
                                <input id="pb-awal" type="text" inputmode="numeric" wire:model.live.debounce.500ms="harga_awal" class="dsb-isian rupiah" placeholder="0">
                            </div>
                            <small class="pb-bantu">Jumlah harga normal tiap produk, sebelum potongan paket.</small>
                            @error('harga_awal') <small class="pb-galat">{{ $message }}</small> @enderror
                        </div>
                        <div class="dsb-medan">
                            <label class="dsb-label" for="pb-bundling">Harga Bundling <span class="text-danger">*</span></label>
                            <div class="pb-rupiah">
                                <span>Rp</span>
                                <input id="pb-bundling" type="text" inputmode="numeric" wire:model.live.debounce.500ms="harga_bundling" class="dsb-isian rupiah" placeholder="0">
                            </div>
                            <small class="pb-bantu">Yang benar-benar ditagih ke pembeli.</small>
                            @error('harga_bundling') <small class="pb-galat">{{ $message }}</small> @enderror
                        </div>
                    </div>

                    @if ($nAwal && $nBundling)
                        <div class="dsb-chip {{ $hemat ? 'is-hijau' : 'is-kuning' }}" style="margin-top: 12px;">
                            <i class="bi {{ $hemat ? 'bi-piggy-bank' : 'bi-exclamation-triangle' }}"></i>
                            @if ($hemat)
                                Pembeli hemat Rp{{ number_format($hemat, 0, ',', '.') }} ({{ round($hemat / max(1, $nAwal) * 100) }}%)
                            @else
                                Harga bundling tidak lebih murah — etalase tidak menampilkan potongan apa pun.
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            {{-- ---------- Jadwal ---------- --}}
            <div class="dsb-kartu">
                <div class="dsb-kartu-isi">
                    <div class="pb-kepala">
                        <span class="dsb-ikon is-kecil" style="--c: #0284c7"><i class="bi bi-calendar-range"></i></span>
                        <div>
                            <b>Jadwal Tayang <span style="font-weight: 500; color: #9ca3af;">(opsional)</span></b>
                            <span>Paket muncul &amp; hilang sendiri sesuai jadwal. Kosongkan untuk tayang terus.</span>
                        </div>
                    </div>

                    <div class="pb-dua">
                        <div class="dsb-medan">
                            <label class="dsb-label" for="pb-mulai">Mulai tayang</label>
                            <input id="pb-mulai" type="datetime-local" wire:model.live="mulai_tayang" class="dsb-isian">
                            <small class="pb-bantu">Kosong = langsung tayang begitu status Aktif.</small>
                            @error('mulai_tayang') <small class="pb-galat">{{ $message }}</small> @enderror
                        </div>
                        <div class="dsb-medan">
                            <label class="dsb-label" for="pb-selesai">Selesai tayang</label>
                            <input id="pb-selesai" type="datetime-local" wire:model.live="selesai_tayang" class="dsb-isian">
                            <small class="pb-bantu">Lewat tanggal ini paket hilang sendiri dari toko.</small>
                            @error('selesai_tayang') <small class="pb-galat">{{ $message }}</small> @enderror
                        </div>
                    </div>

                    <div class="dsb-chip is-abu" style="margin-top: 12px;">
                        <i class="bi bi-info-circle"></i>
                        <span>Jadwal hanya berlaku bila status <b>Aktif</b>.</span>
                    </div>
                </div>
            </div>

            {{-- ---------- Deskripsi ---------- --}}
            <div class="dsb-kartu">
                <div class="dsb-kartu-isi">
                    <div class="pb-kepala">
                        <span class="dsb-ikon is-kecil" style="--c: #0ea5e9"><i class="bi bi-text-paragraph"></i></span>
                        <div>
                            <b>Deskripsi Paket</b>
                            <span>Ketik biasa atau tempel langsung dari ChatGPT — toko merapikannya otomatis.</span>
                        </div>
                    </div>

                    @include('partials.admin-deskripsi', [
                        'contoh' => "Contoh:\nCombo Sat-Set Skripsi – Grammarly Premium + Consensus\n\nParagraf pembuka yang menjelaskan manfaat paket.\n\n✅ Grammarly Premium — tulisan rapi, bebas typo\n✅ Consensus — cari & rangkum referensi jurnal\n\n📌 Yang kamu dapat:\nGrammarly & Consensus aktif 1 tahun\nPanduan login + garansi selama masa aktif",
                    ])
                </div>
            </div>
        </div>

        {{-- ================== KOLOM SAMPING ================== --}}
        <aside class="pb-samping">
            {{-- ---------- Gambar ---------- --}}
            <div class="dsb-kartu">
                <div class="dsb-kartu-isi">
                    <div class="pb-kepala">
                        <span class="dsb-ikon is-kecil" style="--c: #ea580c"><i class="bi bi-image"></i></span>
                        <div>
                            <b>Gambar Paket @if (! $edit)<span class="text-danger">*</span>@endif</b>
                            <span>JPG/PNG maks. 5 MB · otomatis diperkecil ke WebP saat disimpan</span>
                        </div>
                    </div>

                    <div class="pb-unggah {{ $urlTampil ? 'is-isi' : '' }} {{ $errors->has('gambar') ? 'is-galat' : '' }}">
                        {{-- change.capture membersihkan NAMA berkas sebelum Livewire
                             membacanya. Firewall hosting memutus unggahan multipart yang
                             namanya memuat apostrof dengan 403 — sebelum PHP jalan, jadi
                             tidak ada galat apa pun yang tercatat maupun tampil. --}}
                        <input type="file" id="gambarInput" wire:model="gambar"
                            accept="image/png, image/jpeg, image/jpg" aria-label="Pilih gambar paket"
                            x-data x-on:change.capture="window.amankanNamaBerkas && window.amankanNamaBerkas($event)">
                        @if ($urlTampil)
                            <img src="{{ $urlTampil }}" alt="Pratinjau gambar paket">
                            <span class="pb-unggah-ganti">
                                <i class="bi bi-arrow-repeat"></i>{{ $gambarBaru ? 'Gambar baru · klik untuk ganti' : 'Klik untuk ganti gambar' }}
                            </span>
                        @else
                            <span class="pb-unggah-ikon"><i class="bi bi-cloud-arrow-up-fill"></i></span>
                            <b>Klik atau seret gambar ke sini</b>
                            <small>Ukuran mendatar (mis. 1200×900) paling pas di kartu etalase</small>
                        @endif
                    </div>

                    {{-- Sedang mengunggah. Tanpa penanda ini, unggahan beberapa MB
                         terlihat seperti "tidak terjadi apa-apa"; admin menekan Simpan
                         lebih dulu dan paket tersimpan dengan gambar LAMA — tanpa satu
                         pun pesan yang menandainya. --}}
                    <div class="pb-unggah-muat" wire:loading.flex wire:target="gambar">
                        <span class="dsb-putar is-kecil"></span> Mengunggah gambar… tunggu sampai selesai sebelum menyimpan.
                    </div>

                    @if ($gambarBaru)
                        <div class="pb-siap" wire:loading.remove wire:target="gambar">
                            <i class="bi bi-check-circle-fill"></i> Gambar baru siap — tekan Simpan untuk memakainya.
                        </div>
                    @endif

                    @error('gambar') <small class="pb-galat">{{ $message }}</small> @enderror

                    @if ($edit)
                        <small class="pb-bantu">Biarkan kosong bila gambarnya tidak diganti.</small>
                    @endif
                </div>
            </div>

            {{-- ---------- Simpan ---------- --}}
            <div class="dsb-kartu">
                <div class="dsb-kartu-isi">
                    <span class="pb-kicker">{{ $edit ? 'Simpan perubahan' : 'Simpan paket baru' }}</span>

                    {{-- Tombol ikut mati selama gambar diunggah: itulah pengaman
                         sebenarnya terhadap "gambar tidak tersimpan". --}}
                    <button type="submit" class="dsb-tombol is-utama pb-simpan" wire:loading.attr="disabled" wire:target="save,gambar">
                        <span wire:loading.remove wire:target="save,gambar" class="d-inline-flex align-items-center gap-2">
                            <i class="bi bi-check2-circle"></i><span>{{ $edit ? 'Simpan Perubahan' : 'Simpan Paket' }}</span>
                        </span>
                        <span wire:loading.inline-flex wire:target="gambar" class="align-items-center gap-2">
                            <span class="dsb-putar is-kecil"></span><span>Mengunggah…</span>
                        </span>
                        <span wire:loading.inline-flex wire:target="save" class="align-items-center gap-2">
                            <span class="dsb-putar is-kecil"></span><span>Menyimpan…</span>
                        </span>
                    </button>

                    <a wire:navigate href="{{ route('admin.Bundlings.index') }}" class="dsb-tombol is-lembut pb-simpan" style="margin-top: 8px;">
                        <i class="bi bi-x-lg"></i><span>Batal</span>
                    </a>

                    <ul class="pb-tips">
                        <li>Paket baru muncul di etalase hanya bila statusnya <b>Aktif</b> dan jadwalnya sedang berjalan.</li>
                        <li>Produk yang sama tidak boleh dipilih dua kali dalam satu paket.</li>
                    </ul>
                </div>
            </div>
        </aside>
    </form>

    @push('scripts')
        <script>
            // Daftar produk untuk pemilih. Ditulis ulang tiap kali halaman ini
            // dimuat — DI LUAR penjaga di bawah, supaya produk yang baru
            // ditambahkan ikut terbaca tanpa perlu muat ulang paksa.
            window.__pbProducts = @json($products->map(fn ($p) => ['id' => (string) $p->id, 'name' => $p->nama_akun])->values());

            // Penangan dipasang SEKALI di dokumen. Halaman ini dibuka lewat
            // wire:navigate, jadi DOMContentLoaded tidak berjalan lagi dan
            // pendengar yang dipasang per muat akan menumpuk.
            if (!window.__pbFormTerpasang) {
                window.__pbFormTerpasang = true;

                const pbGlossy = {
                    background: 'rgba(255, 255, 255, 0.95)',
                    backdrop: 'rgba(139, 92, 246, 0.15)',
                    customClass: { popup: 'swal-glossy-popup rounded-4 shadow-lg border-0', title: 'fw-bold' },
                    buttonsStyling: false,
                    showConfirmButton: false,
                    showCloseButton: true,
                    width: 480,
                    padding: '1.25rem',
                };

                const pbToast = (ikon, judul, teks) => {
                    if (typeof Swal === 'undefined') return;
                    Swal.fire({
                        toast: true, position: 'top-end', showConfirmButton: false, timer: 5000, timerProgressBar: true,
                        icon: ikon, title: judul, text: teks, background: 'rgba(255, 255, 255, 0.97)',
                        customClass: { popup: 'swal-glossy-toast', title: 'swal-toast-title' },
                    });
                };

                // Pemilih produk — daftar dibaca dari atribut elemen, bukan dari
                // variabel global yang ditulis saat render: nilai global itu basi
                // begitu halaman berganti lewat wire:navigate.
                window.bundlingProductPicker = function (btn, field) {
                    if (typeof Swal === 'undefined') return;
                    const comp = btn.closest('[wire\\:id]');
                    if (!comp) return;
                    const cid = comp.getAttribute('wire:id');
                    const items = window.__pbProducts || [];

                    const rows = items.length
                        ? items.map((it) =>
                            `<button type="button" class="pb-pick-item" data-id="${it.id}" data-search="${it.name.toLowerCase()}">${it.name}</button>`).join('')
                        : '<div class="pb-pick-kosong">Tidak ada data produk</div>';

                    Swal.fire({
                        title: 'Pilih Produk',
                        html: `<input id="pbPickSearch" class="form-control mb-2" placeholder="Ketik untuk mencari…">
                               <div id="pbPickList" class="pb-pick-list">
                                    <button type="button" class="pb-pick-item text-muted" data-id="" data-search="">— Kosongkan pilihan —</button>
                                    ${rows}
                               </div>`,
                        ...pbGlossy,
                        didOpen: () => {
                            const cari = document.getElementById('pbPickSearch');
                            const daftar = document.getElementById('pbPickList');
                            if (cari) {
                                cari.addEventListener('input', () => {
                                    const q = cari.value.toLowerCase();
                                    daftar.querySelectorAll('.pb-pick-item').forEach((b) => {
                                        if (b.dataset.id === '') return;
                                        b.style.display = b.dataset.search.includes(q) ? '' : 'none';
                                    });
                                });
                                setTimeout(() => cari.focus(), 100);
                            }
                            daftar.querySelectorAll('.pb-pick-item').forEach((b) => {
                                b.addEventListener('click', () => {
                                    Livewire.find(cid).set(field, b.dataset.id);
                                    Swal.close();
                                });
                            });
                        },
                    });
                };

                // Tolak berkas yang pasti ditolak validasi, SEBELUM diunggah.
                document.addEventListener('change', function (e) {
                    if (!e.target || e.target.id !== 'gambarInput') return;
                    const berkas = e.target.files[0];
                    if (!berkas) return;

                    const tolak = (judul, teks) => {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        e.target.value = '';
                        pbToast('error', judul, teks);
                    };

                    if (!['image/jpeg', 'image/jpg', 'image/png'].includes(berkas.type)) {
                        tolak('Format tidak didukung', 'Gunakan gambar JPG atau PNG.');
                        return;
                    }
                    if (berkas.size > 5 * 1024 * 1024) {
                        tolak('Ukuran terlalu besar', 'Maksimal 5 MB. Perkecil dulu gambarnya.');
                    }
                }, true);

                /*
                 | Kegagalan unggah WAJIB terlihat.
                 |
                 | Livewire memunculkan `livewire-upload-error` lalu diam. Tanpa
                 | penangan ini, unggahan yang diputus di tengah jalan (mis.
                 | firewall hosting menolak permintaannya) tampak persis seperti
                 | tidak terjadi apa-apa — dan admin menekan Simpan, paket
                 | tersimpan dengan gambar lama, tanpa satu pun pesan.
                 */
                document.addEventListener('livewire-upload-error', () => {
                    pbToast('error', 'Gambar gagal diunggah',
                        'Gambarnya BELUM tersimpan. Coba ulangi; bila terus gagal, ganti nama berkasnya jadi huruf dan angka biasa.');
                });
            }
        </script>
    @endpush
</div>
