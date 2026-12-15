<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductApiController extends Controller
{
    /**
     * GET /api/products
     * Mengambil seluruh data produk beserta relasi kategori menggunakan ProductResource.
     */
    public function index(): JsonResponse
    {
        $products = Product::with('category')->orderBy('id_product', 'desc')->get();

        return response()->json([
            'success'    => true,
            'message'    => 'Daftar data produk berhasil diambil',
            'total_data' => $products->count(),
            'data'       => ProductResource::collection($products),
        ], 200);
    }

    /**
     * POST /api/products
     * Memvalidasi input JSON dan menyimpan data produk baru ke database.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name_product'  => 'required|min:4|max:50',
            'stock_product' => 'required|integer|min:0',
            'price_product' => 'required|integer|min:0',
            'desc_product'  => 'required|string',
            'id_category'   => 'required|exists:category_product,id_category',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi data produk gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $product = Product::create($validator->validated());
        $product->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Data produk berhasil ditambahkan',
            'data'    => new ProductResource($product),
        ], 201);
    }

    /**
     * GET /api/products/{id}
     * Mengambil detail 1 produk berdasarkan primary key (id_product).
     */
    public function show($id): JsonResponse
    {
        $product = Product::with('category')->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Data produk dengan ID ' . $id . ' tidak ditemukan',
                'data'    => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail data produk berhasil diambil',
            'data'    => new ProductResource($product),
        ], 200);
    }

    /**
     * PUT / PATCH /api/products/{id}
     * Memperbarui data produk berdasarkan primary key (id_product).
     */
    public function update(Request $request, $id): JsonResponse
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Data produk dengan ID ' . $id . ' tidak ditemukan',
                'data'    => null,
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name_product'  => 'sometimes|required|min:4|max:50',
            'stock_product' => 'sometimes|required|integer|min:0',
            'price_product' => 'sometimes|required|integer|min:0',
            'desc_product'  => 'sometimes|required|string',
            'id_category'   => 'sometimes|required|exists:category_product,id_category',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi perubahan data produk gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $product->update($validator->validated());
        $product->load('category');

        return response()->json([
            'success' => true,
            'message' => 'Data produk berhasil diperbarui',
            'data'    => new ProductResource($product),
        ], 200);
    }

    /**
     * DELETE /api/products/{id}
     * Menghapus data produk berdasarkan primary key (id_product).
     */
    public function destroy($id): JsonResponse
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Data produk dengan ID ' . $id . ' tidak ditemukan',
                'data'    => null,
            ], 404);
        }

        $nama = $product->name_product;
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Produk "' . $nama . '" berhasil dihapus',
        ], 200);
    }
}
