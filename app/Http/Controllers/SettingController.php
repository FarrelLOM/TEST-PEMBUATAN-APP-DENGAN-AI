<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class SettingController extends Controller
{
    public function index()
    {
        return view('settings.index', [
            'categories' => Category::withCount('items')->orderBy('name')->get(),
            'locations' => Location::withCount('items')->orderBy('name')->get(),
            'users' => User::orderBy('name')->get(['id', 'name', 'username', 'role']),
        ]);
    }

    public function storeCategory(Request $request)
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:80', 'unique:categories,name']]);
        Category::create($d);

        return back()->with('ok', 'Kategori ditambahkan.');
    }

    public function destroyCategory(Category $category)
    {
        $category->delete(); // barang terkait otomatis menjadi "tanpa kategori"

        return back()->with('ok', 'Kategori dihapus.');
    }

    public function storeLocation(Request $request)
    {
        $d = $request->validate(['name' => ['required', 'string', 'max:80', 'unique:locations,name']]);
        Location::create($d);

        return back()->with('ok', 'Lokasi ditambahkan.');
    }

    public function destroyLocation(Location $location)
    {
        $location->delete();

        return back()->with('ok', 'Lokasi dihapus.');
    }

    public function storeUser(Request $request)
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[A-Za-z0-9_.-]+$/', 'unique:users,username'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'role' => ['required', 'in:admin,staf'],
        ]);
        User::create($d); // password otomatis di-hash (bcrypt) lewat cast "hashed"

        return back()->with('ok', 'Pengguna ditambahkan.');
    }
}
