<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MenuManageController extends Controller
{
    /**
     * Layar kelola menu: ubah foto, nama, harga, deskripsi, dan
     * ketersediaan tiap item — supaya foto bisa diganti kapan saja
     * tanpa perlu masuk ke database langsung.
     */
    public function index()
    {
        $categories = Category::with('items')->orderBy('sort_order')->get();

        return view('dashboard.menu', compact('categories'));
    }

    public function update(Request $request, MenuItem $item)
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'description'  => ['nullable', 'string', 'max:255'],
            'price'        => ['required', 'integer', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
            'is_signature' => ['nullable', 'boolean'],
            'photo'        => ['nullable', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('photo')) {
            if ($item->image_url && str_starts_with($item->image_url, '/storage/')) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $item->image_url));
            }
            $path = $request->file('photo')->store('menu-items', 'public');
            $data['image_url'] = '/storage/'.$path;
        }

        $data['is_available'] = $request->boolean('is_available');
        $data['is_signature'] = $request->boolean('is_signature');

        $item->update($data);

        return redirect()->route('dashboard.menu')->with('status', $item->name.' diperbarui.');
    }
}
