<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CategoryProduct;
use Illuminate\Http\JsonResponse;

class CategoryApiController extends Controller
{
    /**
     * GET /api/categories
     * Mengambil seluruh data kategori produk dari database dalam format JSON.
     */
    public function index(): JsonResponse
    {
        $categories = CategoryProduct::orderBy('id_category', 'asc')->get();

        return response()->json([
            'success'    => true,
            'message'    => 'Daftar kategori produk berhasil diambil',
            'total_data' => $categories->count(),
            'data'       => $categories,
        ], 200);
    }

    /**
     * GET /api/categories/{id}
     * Mengambil detail 1 kategori produk berdasarkan primary key (id_category).
     */
    public function show($id): JsonResponse
    {
        $category = CategoryProduct::find($id);

        // Jika ID kategori tidak ditemukan di database, kembalikan status 404 Not Found
        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Data kategori dengan ID ' . $id . ' tidak ditemukan',
                'data'    => null,
            ], 404);
        }

        // Jika ditemukan, kembalikan data kategori dengan status 200 OK
        return response()->json([
            'success' => true,
            'message' => 'Detail kategori produk berhasil diambil',
            'data'    => $category,
        ], 200);
    }
}