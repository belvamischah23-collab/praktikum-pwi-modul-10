<?php

namespace App\Http\Controllers\Game;

use App\Http\Controllers\Controller;
use App\Models\GameCard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CardLibraryController extends Controller
{
    public function index(Request $request): View
    {
        $input = $request->query('q', '');
        $search = is_string($input) ? mb_substr(trim($input), 0, 100) : '';
        $status = $request->query('status', 'all');
        $type = $request->query('type', 'all');

        if (! in_array($status, ['all', 'active', 'inactive'], true)) {
            $status = 'all';
        }
        if (! in_array($type, ['all', ...GameCard::TYPES], true)) {
            $type = 'all';
        }

        $query = GameCard::query();
        if ($search !== '') {
            $literal = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $query->where(function (Builder $query) use ($literal) {
                $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$literal.'%'])
                    ->orWhereRaw("card_code LIKE ? ESCAPE '!'", ['%'.$literal.'%']);
            });
        }
        if ($status !== 'all') {
            $query->where('is_active', $status === 'active');
        }
        if ($type !== 'all') {
            $query->where('type', $type);
        }

        $total = GameCard::count();
        $active = GameCard::where('is_active', true)->count();
        $stats = ['total' => $total, 'active' => $active, 'inactive' => $total - $active];
        $cards = $query->orderBy('name')->orderBy('id')->paginate(10)->appends([
            'q' => $search, 'status' => $status, 'type' => $type,
        ]);
        $types = GameCard::TYPES;

        return view('game.cards.index', compact('cards', 'stats', 'search', 'status', 'type', 'types'));
    }

    public function create(): View
    {
        return view('game.cards.form', [
            'card' => new GameCard(['type' => 'attack', 'is_active' => true, 'damage' => 0, 'energy_cost' => 0]),
            'types' => GameCard::TYPES,
        ]);
    }

    public function edit(GameCard $card): View
    {
        return view('game.cards.form', ['card' => $card, 'types' => GameCard::TYPES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'card_code' => ['bail', 'required', 'string', 'max:60', 'regex:/\A[a-z0-9_]+\z/', Rule::unique('cards', 'card_code')],
            ...$this->fieldRules(),
        ]);

        try {
            GameCard::create($data);
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages(['card_code' => 'Kode kartu sudah digunakan.']);
        }

        return redirect()->route('game.cards.index')->with('success', 'Kartu berhasil ditambahkan.');
    }

    public function update(Request $request, GameCard $card): RedirectResponse
    {
        // Keep the identifier stable so later battle logs refer to the same card.
        $data = $request->validate([
            'card_code' => ['sometimes', 'required', 'string', Rule::in([$card->card_code])],
            ...$this->fieldRules(),
        ]);
        unset($data['card_code']);
        $card->update($data);

        return redirect()->route('game.cards.index')->with('success', 'Kartu berhasil diperbarui.');
    }

    public function archive(Request $request, GameCard $card): RedirectResponse
    {
        $request->validate(['confirm_code' => ['required', 'string', 'max:60']]);
        DB::transaction(function () use ($request, $card) {
            $card = GameCard::query()->lockForUpdate()->findOrFail($card->id);
            if ($request->input('confirm_code') !== $card->card_code) {
                throw ValidationException::withMessages(['confirm_code' => 'Kode konfirmasi tidak cocok.']);
            }
            $card->update(['is_active' => false]);
        });

        return redirect()->route('game.cards.index')->with('success', 'Kartu berhasil dinonaktifkan.');
    }

    private function fieldRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(GameCard::TYPES)],
            'damage' => ['required', 'integer', 'between:0,1000'],
            'effect_type' => ['nullable', 'string', 'max:50'],
            'effect_value' => ['nullable', 'integer', 'between:-1000,1000'],
            'effect_description' => ['nullable', 'string', 'max:500'],
            'max_uses_per_battle' => ['nullable', 'integer', 'between:1,100'],
            'energy_cost' => ['required', 'integer', 'between:0,1000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
