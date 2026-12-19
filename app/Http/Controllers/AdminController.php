<?php

namespace App\Http\Controllers;

use App\Models\DemoOrder;
use App\Models\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data + ['is_admin' => true])) {
            throw ValidationException::withMessages(['email' => 'No se pudo iniciar sesión con estos datos.']);
        }
        $request->session()->regenerate();
        return redirect()->route('admin.content');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    public function edit()
    {
        return view('admin.content');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'announcement' => 'required|string|max:180', 'hero_title' => 'required|string|max:100',
            'hero_description' => 'required|string|max:350', 'about_text' => 'required|string|max:2000',
            'software_description' => 'required|string|max:400', 'consulting_description' => 'required|string|max:400',
            'products_description' => 'required|string|max:400', 'contact_email' => 'required|email|max:150',
            'contact_phone' => ['required', 'string', 'regex:/^[0-9+() -]{6,25}$/'],
            'contact_address' => 'required|string|max:250',
            'banner' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=4000,max_height=4000',
            'remove_banner' => 'nullable|boolean',
        ]);
        $current = SiteContent::current();
        $image = $current['hero_image'];
        if ($request->hasFile('banner')) {
            $image = $request->file('banner')->store('banners', 'public');
        } elseif ($request->boolean('remove_banner')) {
            $image = null;
        }
        unset($data['banner'], $data['remove_banner']);
        SiteContent::updateOrCreate(['key' => 'main'], ['values' => $data + ['hero_image' => $image]]);
        if ($current['hero_image'] && $current['hero_image'] !== $image) {
            Storage::disk('public')->delete($current['hero_image']);
        }
        return redirect()->route('admin.content')->with('success', 'Los contenidos se guardaron y ya están visibles en la web.');
    }

    public function orders()
    {
        abort_unless(config('commerce.driver') === 'demo', 404);
        $orders = DemoOrder::where('company_id', config('commerce.company_id'))->latest()->paginate(15);
        return view('admin.orders', compact('orders'));
    }
}
