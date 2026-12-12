<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Card;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CardApiController extends Controller
{
    /**
     * GET /api/cards
     * Mengambil daftar master kartu (bisa difilter active=1 dan type=attack|heal|...).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Card::query()->orderBy('id', 'asc');

        if ($request->has('active')) {
            $query->where('is_active', filter_var($request->query('active'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        $cards = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar kartu berhasil diambil',
            'total_data' => $cards->count(),
            'data' => $cards,
        ], 200);
    }

    /**
     * GET /api/cards/{card}
     */
    public function show(Card $card): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail kartu berhasil diambil',
            'data' => $card,
        ], 200);
    }

    /**
     * POST /api/cards
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateCard($request);
        $card = Card::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kartu baru berhasil ditambahkan',
            'data' => $card,
        ], 201);
    }

    /**
     * PUT/PATCH /api/cards/{card}
     */
    public function update(Request $request, Card $card): JsonResponse
    {
        $validated = $this->validateCard($request, $card);
        $card->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data kartu berhasil diperbarui',
            'data' => $card->fresh(),
        ], 200);
    }

    /**
     * DELETE /api/cards/{card}
     */
    public function destroy(Card $card): JsonResponse
    {
        $card->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data kartu berhasil dihapus',
            'data' => null,
        ], 200);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCard(Request $request, ?Card $card = null): array
    {
        $sometimes = $card !== null ? ['sometimes'] : [];

        return $request->validate([
            'card_code' => [
                ...$sometimes,
                'required',
                'string',
                'max:60',
                'alpha_dash',
                Rule::unique('cards', 'card_code')->ignore($card?->id),
            ],
            'name' => [...$sometimes, 'required', 'string', 'max:100'],
            'type' => ['sometimes', 'in:attack,heal,defense,buff,debuff'],
            'damage' => ['sometimes', 'integer', 'min:0'],
            'effect_type' => ['nullable', 'string', 'max:50'],
            'effect_value' => ['nullable', 'integer'],
            'effect_description' => ['nullable', 'string', 'max:500'],
            'max_uses_per_battle' => ['nullable', 'integer', 'min:1'],
            'energy_cost' => ['sometimes', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }
}
