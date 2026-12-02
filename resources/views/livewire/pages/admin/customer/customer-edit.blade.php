@section('title')
Update Pelanggan || lemon
@stop
<div class="container-fluid">
    <div class="card border-0 shadow-sm rounded-4 mb-4 fixed-header-card">
        <div class="card-body p-4 d-flex align-items-center">
            <div class="d-flex flex-column flex-md-row align-items-center justify-content-between gap-3 header-action w-100">
                <div class="title-wrapper text-center text-md-start w-100">
                    <h3 class="gradient-text fw-bold mb-1">Update Data Pelanggan</h3>
                    <div class="breadcrumb-custom d-flex justify-content-center justify-content-md-start">
                        @php
                        $breadcrumbs = [
                        ['name' => 'Beranda', 'url' => route('admin.dashboard')],
                        ['name' => 'Data Pelanggan', 'url' => route('admin.customer.index')],
                        ['name' => 'Update Data'],
                        ];
                        @endphp
                        <x-breadcrumb :items="$breadcrumbs" />
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <div class="mt-4">
                <livewire:pages.admin.customer.customer-form :customer="$customer" />
            </div>
        </div>
    </div>

    {{-- ================== RIWAYAT POIN ==================
         Sebelum ada ini, poin cuma satu angka saldo yang ditimpa tiap kali
         berubah — dan pertanyaan "poin saya kok berkurang" tidak pernah bisa
         dijawab selain menebak. --}}
    <div class="card border-0 shadow-sm rounded-4 mt-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Riwayat Poin</h5>
                    <p class="text-muted small mb-0">
                        {{-- Disebut "masih bisa dipakai" supaya tidak tertukar dengan kolom
                             Saldo di tabel, yang merekam saldo pada SAAT tiap baris terjadi. --}}
                        Sisa poin yang masih bisa dipakai:
                        <strong>{{ (int) $customer->point }} poin</strong>
                        (setara Rp {{ number_format((int) $customer->point * \App\Models\Customer::NILAI_PER_POIN, 0, ',', '.') }}).
                        1 poin = Rp {{ number_format(\App\Models\Customer::NILAI_PER_POIN, 0, ',', '.') }}.
                    </p>
                </div>
            </div>

            @if ($riwayatPoin->isEmpty())
                <div class="alert alert-light border mb-0">
                    <i class="bi bi-info-circle text-muted me-1"></i>
                    <span class="text-muted small">
                        Belum ada riwayat. Pencatatan dimulai sejak fitur ini dipasang —
                        perubahan poin sebelum itu tidak terekam di mana pun.
                    </span>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Pesanan</th>
                                <th class="text-end">Poin</th>
                                <th class="text-end">Nilai</th>
                                {{-- "Saldo" saja TERTUKAR dengan sisa poin yang masih bisa
                                     dipakai. Kolom ini saldo pada SAAT baris itu terjadi —
                                     catatan sejarah untuk mencocokkan rangkaian. Sisa yang
                                     masih aktif ada di kepala kartu, "Saldo sekarang". --}}
                                <th class="text-end">
                                    Saldo setelahnya
                                    <small class="d-block fw-normal text-muted" style="font-size:.72rem;">saat itu, bukan sisa sekarang</small>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayatPoin as $r)
                                <tr>
                                    <td class="text-nowrap">{{ $r->created_at?->locale('id')->translatedFormat('j M Y H:i') }}</td>
                                    <td>
                                        <span class="fw-semibold">{{ $r->jenis_label }}</span>
                                        @if ($r->dipulihkan)
                                            {{-- Ditandai supaya tidak terbaca sebagai catatan asli:
                                                 jumlah poinnya diturunkan dari nilai potongan, sebab
                                                 catatan aslinya memang tidak pernah tersimpan. --}}
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">dipulihkan</span>
                                        @endif
                                        @if ($r->keterangan)
                                            <small class="d-block text-muted">{{ $r->keterangan }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($r->order)
                                            <a href="{{ route('admin.pesanantoko.detail', $r->order) }}" wire:navigate>
                                                {{ $r->order->order_number }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    {{-- Tanda +/− ditulis, bukan cuma warna: angka tanpa
                                         tanda memaksa pembacanya mengingat arti warnanya. --}}
                                    <td class="text-end fw-semibold {{ $r->jenis === 'masuk' ? 'text-success' : 'text-danger' }}">
                                        {{ $r->tanda }}{{ $r->jumlah }}
                                    </td>
                                    <td class="text-end text-muted">Rp {{ number_format($r->nilai_rupiah, 0, ',', '.') }}</td>
                                    {{-- Saldo baris pulihan KOSONG, bukan nol: saldo poin saat
                                         transaksi itu tidak tercatat di mana pun dan tidak bisa
                                         dihitung mundur. "0" akan terbaca sebagai poin habis. --}}
                                    <td class="text-end">
                                        @if (is_null($r->saldo_sesudah))
                                            <span class="text-muted" title="Tidak tercatat">—</span>
                                        @else
                                            {{ $r->saldo_sesudah }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>