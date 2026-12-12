<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\Card;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GameCardController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type');

        $cards = Card::query()
            ->when($type, fn ($query, $value) => $query->where('type', $value))
            ->orderBy('id', 'asc')
            ->paginate(10)
            ->withQueryString();

        return view('game.cards.index', compact('cards', 'type'));
    }

    public function store(Request $request): RedirectResponse
    {
        Card::create($this->validateCard($request));

        return redirect()->route('game.cards.index')->with('message', 'Kartu baru berhasil ditambahkan.');
    }

    public function update(Request $request, Card $card): RedirectResponse
    {
        $card->update($this->validateCard($request, $card));

        return redirect()->route('game.cards.index')->with('message', 'Data kartu berhasil diperbarui.');
    }

    public function destroy(Card $card): RedirectResponse
    {
        $card->delete();

        return redirect()->route('game.cards.index')->with('message', 'Kartu berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCard(Request $request, ?Card $card = null): array
    {
        $validated = $request->validate([
            'card_code' => [
                'required',
                'string',
                'max:60',
                'alpha_dash',
                Rule::unique('cards', 'card_code')->ignore($card?->id),
            ],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:attack,heal,defense,buff,debuff'],
            'damage' => ['required', 'integer', 'min:0'],
            'effect_type' => ['nullable', 'string', 'max:50'],
            'effect_value' => ['nullable', 'integer'],
            'effect_description' => ['nullable', 'string', 'max:500'],
            'max_uses_per_battle' => ['nullable', 'integer', 'min:1'],
            'energy_cost' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
