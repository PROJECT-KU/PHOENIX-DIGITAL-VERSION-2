<?php

namespace App\Livewire\Pages\Admin\ProductBundlings;

use App\Models\ProductBundlings;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class ProductBundlingsList extends Component
{
    use WithPagination;

    public $searchProductBundlings = '';

    /**
     * Saringan menurut keadaan NYATA di etalase, bukan kolom status.
     *
     * Kosong = semua. Nilainya sengaja sama dengan yang dipakai daftar Banner
     * supaya dua layar yang menjawab pertanyaan sama ("apakah ini tampil?")
     * tidak memakai kosakata berbeda.
     */
    public string $keadaan = '';

    public function updatedSearchProductBundlings()
    {
        $this->resetPage();
    }

    public function updatedKeadaan()
    {
        $this->resetPage();
    }

    public function deleteProductBundlings($id)
    {
        if (! auth()->user()->hasPermission('delete_bundlings')) {
            $this->dispatch('delete-error', message: 'Anda tidak memiliki izin menghapus bundling.');

            return;
        }

        $ProductBundlings = ProductBundlings::find($id);

        if (! $ProductBundlings) {
            $this->dispatch('delete-error', message: 'Data Bundling tidak ditemukan!');

            return;
        }

        if ($ProductBundlings->gambar) {
            Storage::disk('public')->delete('img/ProductBundlings/'.$ProductBundlings->gambar);
        }

        $ProductBundlings->delete();

        $this->dispatch('ProductBundlings-deleted', id: $id);
    }

    /**
     * Hidupkan/matikan paket langsung dari daftar.
     *
     * Mengganti satu kata "active" lewat layar Ubah berarti membuka formulir
     * penuh — termasuk gambar yang wajib diisi ulang pada beberapa alur — untuk
     * perubahan yang sebenarnya sekali klik.
     */
    public function alihStatus($id)
    {
        if (! auth()->user()->hasPermission('edit_bundlings')) {
            $this->dispatch('delete-error', message: 'Anda tidak memiliki izin mengubah bundling.');

            return;
        }

        $paket = ProductBundlings::find($id);

        if (! $paket) {
            $this->dispatch('delete-error', message: 'Data Bundling tidak ditemukan!');

            return;
        }

        $paket->update(['status' => $paket->status === 'active' ? 'non-active' : 'active']);
    }

    /**
     * Saringan keadaan diterapkan di KUERI, bukan setelah paginasi.
     *
     * Menyaring hasil paginasi membuat halaman 2 berisi lebih sedikit baris
     * daripada halaman 1 dan jumlah di kartu tidak pernah cocok dengan isinya.
     */
    private function terapkanKeadaan($query, string $keadaan)
    {
        $kini = now();

        return match ($keadaan) {
            'tayang' => $query->tayang(),
            'terjadwal' => $query->where('status', 'active')->where('mulai_tayang', '>', $kini),
            'berakhir' => $query->where('status', 'active')->where('selesai_tayang', '<', $kini),
            'nonaktif' => $query->where('status', '!=', 'active'),
            default => $query,
        };
    }

    public function render()
    {
        $search = trim($this->searchProductBundlings);

        $dasar = fn () => ProductBundlings::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_paket', 'like', "%{$search}%")
                        ->orWhere('harga_awal', 'like', "%{$search}%")
                        ->orWhere('harga_bundling', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%")
                        ->orWhereHas('product1', fn ($p) => $p->where('nama_akun', 'like', "%{$search}%"))
                        ->orWhereHas('product2', fn ($p) => $p->where('nama_akun', 'like', "%{$search}%"))
                        ->orWhereHas('product3', fn ($p) => $p->where('nama_akun', 'like', "%{$search}%"))
                        ->orWhereHas('product4', fn ($p) => $p->where('nama_akun', 'like', "%{$search}%"))
                        ->orWhereHas('product5', fn ($p) => $p->where('nama_akun', 'like', "%{$search}%"));
                });
            });

        // Jumlah dihitung dengan saringan pencarian yang SAMA: angka di kartu
        // keadaan harus menjawab "berapa dari yang sedang saya cari", bukan
        // berapa dari seluruh tabel.
        $hitung = [
            'semua' => $dasar()->count(),
            'tayang' => $this->terapkanKeadaan($dasar(), 'tayang')->count(),
            'terjadwal' => $this->terapkanKeadaan($dasar(), 'terjadwal')->count(),
            'berakhir' => $this->terapkanKeadaan($dasar(), 'berakhir')->count(),
            'nonaktif' => $this->terapkanKeadaan($dasar(), 'nonaktif')->count(),
        ];

        $ProductBundlings = $this->terapkanKeadaan($dasar(), $this->keadaan)
            ->with(['product1', 'product2', 'product3', 'product4', 'product5'])
            ->latest()
            ->paginate(10);

        return view('livewire.pages.admin.ProductBundlings.ProductBundlings-list', [
            'ProductBundlings' => $ProductBundlings,
            'hitung' => $hitung,
        ])
            ->layout('livewire.layout.templateindex');
    }
}
