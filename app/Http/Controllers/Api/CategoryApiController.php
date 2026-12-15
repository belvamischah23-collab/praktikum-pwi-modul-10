<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CategoryProduct;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CategoryApiController extends Controller
{
    /**
     * GET /api/categories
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
     * POST /api/categories
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'category_name' => 'required|min:3|max:50',
            'description'   => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi kategori produk gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $category = CategoryProduct::create($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'Kategori produk berhasil ditambahkan',
            'data'    => $category,
        ], 201);
    }

    /**
     * GET /api/categories/{id}
     */
    public function show($id): JsonResponse
    {
        $category = CategoryProduct::find($id);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Data kategori dengan ID ' . $id . ' tidak ditemukan',
                'data'    => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail kategori produk berhasil diambil',
            'data'    => $category,
        ], 200);
    }

    /**
     * PUT / PATCH /api/categories/{id}
     */
    public function update(Request $request, $id): JsonResponse
    {
        $category = CategoryProduct::find($id);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Data kategori dengan ID ' . $id . ' tidak ditemukan',
                'data'    => null,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'category_name' => 'sometimes|required|min:3|max:50',
            'description'   => 'sometimes|required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi perubahan kategori gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $category->update($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'Kategori produk berhasil diperbarui',
            'data'    => $category,
        ], 200);
    }

    /**
     * DELETE /api/categories/{id}
     */
    public function destroy($id): JsonResponse
    {
        $category = CategoryProduct::find($id);

        if (!$category) {
            return response()->json([
                'success' => false,
                'message' => 'Data kategori dengan ID ' . $id . ' tidak ditemukan',
                'data'    => null,
            ], 404);
        }

        // Cegah penghapusan jika kategori masih digunakan oleh produk (Foreign Key)
        if (Product::where('id_category', $id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori "' . $category->category_name . '" tidak dapat dihapus karena masih digunakan oleh produk',
            ], 422);
        }

        $namaKategori = $category->category_name;
        $category->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kategori "' . $namaKategori . '" berhasil dihapus',
        ], 200);
    }
}
