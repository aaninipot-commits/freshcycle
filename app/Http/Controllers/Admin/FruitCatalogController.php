<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Batch;
use App\Support\Units;
use App\Models\FruitType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FruitCatalogController extends Controller
{
    public function index()
    {
        $types = FruitType::orderBy('name')->get();
        $usedBy = Batch::selectRaw('fruit_type_id, COUNT(DISTINCT user_id) as vendors')->groupBy('fruit_type_id')->pluck('vendors', 'fruit_type_id');

        return view('admin.catalog', compact('types', 'usedBy'));
    }

    /** Tell every active vendor (bell icon) about a change in the fruit catalog. */
    private function notifyVendors(string $message): void
    {
        foreach (User::vendors()->where('status', 'active')->get() as $v) {
            AppNotification::create(['user_id' => $v->id, 'type' => 'info', 'message' => $message, 'link' => route('vendor.inventory', [], false)]);
        }
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('fruit_types', 'name')->whereNull('user_id')],
            'default_shelf_life_days' => 'required|integer|min:1|max:365',
            'default_unit' => ['required', Rule::in(Units::keys())],
        ], ['name.unique' => 'That fruit is already in the catalog.']);

        FruitType::create(['name' => ucfirst($data['name']), 'default_shelf_life_days' => $data['default_shelf_life_days'], 'default_unit' => $data['default_unit']]);
        ActivityLog::record($request->user(), 'Added "'.ucfirst($data['name']).'" to the fruit catalog');
        $this->notifyVendors('New fruit in the catalog: '.ucfirst($data['name']).' ('.$data['default_shelf_life_days'].' days shelf life, '.Units::label($data['default_unit']).')');

        return redirect()->route('admin.catalog')->with('success', ucfirst($data['name']).' added to the catalog.');
    }

    public function update(Request $request, FruitType $fruitType)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('fruit_types', 'name')->where(fn ($q) => $fruitType->user_id ? $q->where('user_id', $fruitType->user_id) : $q->whereNull('user_id'))->ignore($fruitType->id)],
            'default_shelf_life_days' => 'required|integer|min:1|max:365',
            'default_unit' => ['required', Rule::in(Units::keys())],
        ], ['name.unique' => 'That fruit already exists.']);

        $fruitType->update(['name' => ucfirst($data['name']), 'default_shelf_life_days' => $data['default_shelf_life_days'], 'default_unit' => $data['default_unit']]);
        ActivityLog::record($request->user(), 'Updated "'.$fruitType->name.'" in the fruit catalog');
        $this->notifyVendors('Fruit updated: '.$fruitType->name.' ('.$fruitType->default_shelf_life_days.' days shelf life, '.Units::label($fruitType->default_unit).')');

        return redirect()->route('admin.catalog')->with('success', $fruitType->name.' updated.');
    }

    public function destroy(Request $request, FruitType $fruitType)
    {
        if ($fruitType->batches()->exists()) {
            return back()->with('error', $fruitType->name.' is used in vendor batches and cannot be deleted.');
        }
        $name = $fruitType->name;
        $fruitType->delete();
        ActivityLog::record($request->user(), 'Deleted "'.$name.'" from the fruit catalog');
        $this->notifyVendors('Fruit removed from the catalog: '.$name);

        return redirect()->route('admin.catalog')->with('success', $name.' deleted.');
    }
}
