<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\FruitType;
use App\Support\Units;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FruitTypeController extends Controller
{
    /** The current fruit list (shared catalog + the vendor's own), so changes made by the admin show up without a reload. */
    public function index(Request $request)
    {
        return response()->json(FruitType::availableTo($request->user())->orderBy('name')->get()->map(fn ($t) => [
            'id' => $t->id, 'name' => $t->name, 'shelf' => $t->default_shelf_life_days, 'unit' => $t->default_unit,
        ])->values());
    }

    /** Called from the "New fruit type" pop-up (returns JSON). */
    public function store(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('fruit_types', 'name')->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $u->id))],
            'default_shelf_life_days' => 'required|integer|min:1|max:365',
            'default_unit' => ['required', Rule::in(Units::keys())],
        ], ['name.unique' => 'That fruit is already in your list.']);

        $type = FruitType::create(['name' => ucfirst($data['name']), 'default_shelf_life_days' => $data['default_shelf_life_days'], 'default_unit' => $data['default_unit'], 'user_id' => $u->id]);

        return response()->json(['id' => $type->id, 'name' => $type->name, 'shelf' => $type->default_shelf_life_days, 'unit' => $type->default_unit]);
    }
}
