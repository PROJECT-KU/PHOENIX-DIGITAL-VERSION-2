<?php

namespace App\Livewire\Pages\Admin\Customer;

use App\Models\Customer;
use Livewire\Component;

class CustomerEdit extends Component
{
    public Customer $customer;

    public function mount(Customer $customer)
    {
        $this->customer = $customer;
    }

    public function render()
    {
        return view('livewire.pages.admin.customer.customer-edit', [
            /*
             | Riwayat poin. Dibatasi 50 baris terakhir: layar ini untuk
             | menjawab "poin saya kok berkurang", bukan untuk audit seumur
             | hidup — dan pelanggan lama bisa punya ratusan baris yang
             | membuat halamannya berat tanpa menjawab apa pun lebih banyak.
             */
            'riwayatPoin' => \App\Models\RiwayatPoin::with('order:id,order_number')
                ->where('customer_id', $this->customer->id)
                ->orderByDesc('id')
                ->limit(50)
                ->get(),
        ])->layout('livewire.layout.templateindex');
    }
}
