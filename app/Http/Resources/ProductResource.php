<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transformasi model Product menjadi struktur JSON yang rapi dan terstandarisasi.
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id_product,
            'nama_produk'  => $this->name_product,
            'stok'         => $this->stock_product,
            'status_stok'  => $this->stock_product > 0 ? 'Tersedia' : 'Habis',
            'harga'        => $this->price_product,
            'harga_rupiah' => 'Rp ' . number_format($this->price_product, 0, ',', '.'),
            'deskripsi'    => $this->desc_product,
            'kategori'     => [
                'id'   => $this->category?->id_category,
                'nama' => $this->category?->category_name,
            ],
        ];
    }
}
