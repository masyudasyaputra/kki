<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dojo;
use App\Models\User;
use App\Models\City;
use App\Models\Province;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class DojoController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();

        // Load relasi wilayah dan hitung member dari tabel users
        $query = Dojo::with(['city.province', 'sensei'])->withCount('members');

        // --- 1. PROTEKSI ROLE & WILAYAH (WAJIB) ---
        // Ini memastikan data di luar wilayah akun login tidak akan pernah terbuka
        if ($user->role === 'pengprov') {
            $query->whereHas('city', function ($q) use ($user) {
                $q->where('province_id', $user->province_id);
            });
        } elseif ($user->role === 'pengcab') {
            $query->where('city_id', $user->city_id);
        }

        // --- 2. LOGIKA FILTER (Berjalan di dalam batasan Role) ---
        // Filter Search Nama Dojo
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Filter Kota (Hanya untuk Admin & Pengprov)
        if ($request->filled('city_id') && $user->role !== 'pengcab') {
            $query->where('city_id', $request->city_id);
        }

        // Filter Provinsi (Hanya untuk Admin Pusat)
        if ($request->filled('province_id') && $user->role === 'admin') {
            $query->whereHas('city', function ($q) use ($request) {
                $q->where('province_id', $request->province_id);
            });
        }

        if ($request->query('sk_status') === 'expired') {
            $query->whereDate('sk_expiry_date', '<', today());
        } elseif ($request->query('sk_status') === 'expiring') {
            $query->whereDate('sk_expiry_date', '>=', today())->whereDate('sk_expiry_date', '<=', today()->addDays(30));
        } elseif ($request->query('sk_status') === 'active') {
            $query->whereDate('sk_expiry_date', '>', today()->addDays(30));
        }

        // --- 3. PENGAMBILAN DATA DROPDOWN FILTER ---
        // Kita batasi pilihan dropdown agar sesuai wilayah login
        if (in_array($user->role, ['admin', 'pb'])) {
            $provinces = Province::all();
            $cities = $request->filled('province_id')
                ? City::where('province_id', $request->province_id)->get()
                : City::orderBy('name')->get();
        } elseif ($user->role === 'pengprov') {
            $provinces = Province::where('id', $user->province_id)->get();
            $cities = City::where('province_id', $user->province_id)->get();
        } else {
            $provinces = collect();
            $cities = collect();
        }

        // --- 4. EKSEKUSI DATA ---
        $warningQuery = clone $query;
        $warningDojos = $warningQuery->where('sk_expiry_date', '>', now())
            ->where('sk_expiry_date', '<=', now()->addDays(30))
            ->get();

        $dojoQuery = \App\Support\TableSort::apply($query, $request, [
            'name' => 'name', 'city' => ['city', 'name'], 'sensei' => 'sensei_name',
            'members' => 'members_count', 'expiry' => 'sk_expiry_date',
        ]);
        $dojos = \App\Support\PageSize::paginate($dojoQuery, $request, 10);

        return view('admin.dojos.index', compact('dojos', 'warningDojos', 'provinces', 'cities'));
    }

    public function create()
    {
        $provinces = Province::all();
        return view('admin.dojos.create', compact('provinces') + ['senseiUsers' => User::orderBy('name')->get(['id', 'name'])]);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'address' => 'required|string',
                'sensei_name' => 'nullable|string',
            'sensei_user_id' => 'nullable|integer|exists:users,id',
            'sensei_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=6000,max_height=6000',
                'phone_number' => 'nullable|string',
                'sk_number' => 'nullable|string',
                'sk_expiry_date' => 'required|date',
                'sk_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
                'province_id' => 'required_if:role,admin,pengprov',
                'city_id' => 'required_if:role,admin,pengprov',
            ]);

            // Tambahkan data wilayah otomatis jika pengcab
            if (auth()->user()->role === 'pengcab') {
                $validated['province_id'] = auth()->user()->province_id;
                $validated['city_id'] = auth()->user()->city_id;
            }

            // Tentukan status aktif otomatis
            $validated['is_active'] = Carbon::parse($request->sk_expiry_date)->isFuture();
            $validated['sk_document_path'] = $request->file('sk_document')?->store('sk-documents/dojos', 'local');
            unset($validated['sk_document']);

            if ($request->hasFile('sensei_photo')) {
                $validated['sensei_photo_path'] = $request->file('sensei_photo')->store('coach-photos', 'public');
            }
            unset($validated['sensei_photo']);
            if (!empty($validated['sensei_user_id'])) {
                $validated['sensei_name'] = User::findOrFail($validated['sensei_user_id'])->name;
            }
            Dojo::create($validated);

            return redirect()->route('admin.dojos.index')
                ->with('success', 'Dojo berhasil disimpan!');

        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function edit(Dojo $dojo)
    {
        // Proteksi akses: Jika pengcab, tidak boleh edit dojo luar kota dia
        if (auth()->user()->role === 'pengcab' && $dojo->city_id !== auth()->user()->city_id) {
            abort(403, 'Anda tidak memiliki akses ke data dojo ini.');
        }

        $provinces = Province::all();
        $cities = City::where('province_id', $dojo->city->province_id)->get();

        return view('admin.dojos.edit', compact('dojo', 'provinces', 'cities') + ['senseiUsers' => User::orderBy('name')->get(['id', 'name'])]);
    }

    public function update(Request $request, Dojo $dojo)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string',
            'sensei_name' => 'nullable|string',
            'sensei_user_id' => 'nullable|integer|exists:users,id',
            'sensei_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=6000,max_height=6000',
            'phone_number' => 'nullable|string',
            'sk_number' => 'nullable|string',
            'sk_expiry_date' => 'required|date',
            'sk_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'province_id' => 'required',
            'city_id' => 'required',
        ]);

        // OTOMATIS: Update status aktif berdasarkan tanggal baru
        $validated['is_active'] = Carbon::parse($request->sk_expiry_date)->isFuture();
        if ($request->hasFile('sensei_photo')) {
            $validated['sensei_photo_path'] = $request->file('sensei_photo')->store('coach-photos', 'public');
        }
        unset($validated['sensei_photo']);
        $oldDocument = $dojo->sk_document_path;
        if ($request->hasFile('sk_document')) {
            $validated['sk_document_path'] = $request->file('sk_document')->store('sk-documents/dojos', 'local');
        }
        unset($validated['sk_document']);

        if (!empty($validated['sensei_user_id'])) {
            $validated['sensei_name'] = User::findOrFail($validated['sensei_user_id'])->name;
        }
        $dojo->update($validated);
        if (!empty($validated['sk_document_path']) && $oldDocument) Storage::disk('local')->delete($oldDocument);

        return redirect()->route('admin.dojos.index')
            ->with('success', 'Data Dojo berhasil diperbarui!');
    }

    public function destroy(Dojo $dojo)
    {
        try {
            $name = $dojo->name;
            $dojo->delete();

            return redirect()
                ->route('admin.dojos.index')
                ->with('success', "Dojo {$name} berhasil dihapus dari sistem.");
        } catch (\Exception $e) {
            return redirect()
                ->route('admin.dojos.index')
                ->with('error', "Gagal menghapus data. Dojo mungkin masih memiliki data anggota.");
        }
    }
}
