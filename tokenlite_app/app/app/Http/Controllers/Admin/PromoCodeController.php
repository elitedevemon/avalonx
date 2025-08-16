<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\Request;

class PromoCodeController extends Controller
{
    public function index() {
        $promocodes = PromoCode::all();
        return view('admin.promocodes.index', compact('promocodes'));
    }

    public function create() {
        return view('admin.promocodes.create');
    }

    public function store(Request $request) {
        $request->validate([
            'code' => 'required|unique:promo_codes',
            'bonus' => 'required|numeric|min:1|max:100',
            'limit' => 'nullable|integer|min:1',
        ]);

        PromoCode::create($request->all());
        return redirect()->route('promocodes.index')->with('success', 'Promo code created.');
    }

    public function edit(PromoCode $promocode) {
        return view('admin.promocodes.edit', compact('promocode'));
    }

    public function update(Request $request, PromoCode $promocode) {
        $request->validate([
            'code' => 'required|unique:promo_codes,code,' . $promocode->id,
            'bonus' => 'required|numeric|min:1|max:100',
            'limit' => 'nullable|integer|min:1',
        ]);

        $promocode->update($request->all());
        return redirect()->route('promocodes.index')->with('success', 'Promo code updated.');
    }

    public function destroy(PromoCode $promocode) {
        $promocode->delete();
        return redirect()->route('promocodes.index')->with('success', 'Promo code deleted.');
    }
}
