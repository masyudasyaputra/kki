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
    private function isNationalAdmin(User $user): bool
    {
        return $user->hasRole(['pb', 'super_admin']);
    }

    private function isStructuralManager(User $user): bool
    {
        return $user->hasRole(['pb', 'super_admin', 'pengprov', 'admin_pengprov', 'pengcab', 'admin_pengcab']);
    }

    private function isDojoManagerOnly(User $user): bool
    {
        return ! $this->isStructuralManager($user) && ($user->hasRole('admin_dojo') || $user->isDojoCoach());
    }

    private function authorizeDojo(User $user, Dojo $dojo): void
    {
        if ($this->isNationalAdmin($user)) {
            return;
        }
        if ($user->hasRole(['pengprov', 'admin_pengprov'])) {
            $dojoProvinceId = $dojo->province_id ?? $dojo->city?->province_id;
            abort_unless($user->province_id && (int) $dojoProvinceId === (int) $user->province_id, 403, 'Anda tidak memiliki akses ke data dojo ini.');

            return;
        }
        if ($user->hasRole(['pengcab', 'admin_pengcab'])) {
            abort_unless($user->city_id && (int) $dojo->city_id === (int) $user->city_id, 403, 'Anda tidak memiliki akses ke data dojo ini.');

            return;
        }
        if ($this->isDojoManagerOnly($user)) {
            abort_unless(in_array((int) $dojo->id, $user->managedDojoIds(), true), 403, 'Anda tidak memiliki akses ke data dojo ini.');

            return;
        }

        abort(403, 'Anda tidak memiliki akses ke data dojo ini.');
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $canManageStructure = $this->isStructuralManager($user);
        $isDojoManagerOnly = $this->isDojoManagerOnly($user);

        // Load relasi wilayah dan hitung member dari tabel users
        $query = Dojo::with(['city.province', 'province', 'sensei'])->withCount('members');

        // --- 1. PROTEKSI ROLE & WILAYAH (WAJIB) ---
        // Ini memastikan data di luar wilayah akun login tidak akan pernah terbuka
        if ($this->isNationalAdmin($user)) {
            // Cakupan nasional
        } elseif ($user->hasRole(['pengprov', 'admin_pengprov'])) {
            $query->whereHas('city', function ($q) use ($user) {
                $q->where('province_id', $user->province_id ?: -1);
            });
        } elseif ($user->hasRole(['pengcab', 'admin_pengcab'])) {
            $query->where('city_id', $user->city_id ?: -1);
        } elseif ($isDojoManagerOnly) {
            $managedDojoIds = $user->managedDojoIds();
            if ($managedDojoIds !== []) {
                $query->whereIn('id', $managedDojoIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            abort(403, 'Anda tidak memiliki akses ke data dojo.');
        }

        // --- 2. LOGIKA FILTER (Berjalan di dalam batasan Role) ---
        // Filter Search Nama Dojo
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Filter Kota (Hanya untuk Admin Pusat & Pengprov)
        if ($request->filled('city_id') && ($this->isNationalAdmin($user) || $user->hasRole(['pengprov', 'admin_pengprov']))) {
            $query->where('city_id', $request->city_id);
        }

        // Filter Provinsi (Hanya untuk Admin Pusat)
        if ($request->filled('province_id') && $this->isNationalAdmin($user)) {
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
        if ($this->isNationalAdmin($user)) {
            $provinces = Province::orderBy('name')->get();
            $cities = $request->filled('province_id')
                ? City::where('province_id', $request->province_id)->orderBy('name')->get()
                : City::orderBy('name')->get();
        } elseif ($user->hasRole(['pengprov', 'admin_pengprov'])) {
            $provinces = Province::where('id', $user->province_id)->get();
            $cities = City::where('province_id', $user->province_id)->orderBy('name')->get();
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

        return view('admin.dojos.index', compact('dojos', 'warningDojos', 'provinces', 'cities', 'canManageStructure', 'isDojoManagerOnly'));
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
        $user = auth()->user();
        $dojo->loadMissing(['city.province', 'province', 'sensei']);
        $this->authorizeDojo($user, $dojo);

        $isDojoManagerOnly = $this->isDojoManagerOnly($user);
        $canManageStructure = $this->isStructuralManager($user);
        $canEditRegion = $this->isNationalAdmin($user) || $user->hasRole(['pengprov', 'admin_pengprov']);
        $provinceId = $dojo->province_id ?? $dojo->city?->province_id;

        $provinces = $canEditRegion
            ? ($this->isNationalAdmin($user) ? Province::orderBy('name')->get() : Province::where('id', $user->province_id)->orderBy('name')->get())
            : collect();
        $cities = ($canEditRegion && $provinceId)
            ? City::where('province_id', $provinceId)->orderBy('name')->get()
            : collect();
        $senseiUsers = $canManageStructure
            ? User::orderBy('name')->get(['id', 'name'])
            : collect();

        return view('admin.dojos.edit', compact(
            'dojo',
            'provinces',
            'cities',
            'senseiUsers',
            'isDojoManagerOnly',
            'canManageStructure',
            'canEditRegion'
        ));
    }

    public function update(Request $request, Dojo $dojo)
    {
        $actor = $request->user() ?? auth()->user();
        if ($actor) {
            $dojo->loadMissing('city');
            $this->authorizeDojo($actor, $dojo);
        }

        if ($actor && $this->isDojoManagerOnly($actor)) {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'address' => 'required|string|max:2000',
                'phone_number' => 'nullable|string|max:30',
                'sensei_name' => 'nullable|string|max:255',
                'sensei_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=6000,max_height=6000',
            ]);

            $updateData = [
                'name' => $validated['name'],
                'address' => $validated['address'],
                'phone_number' => $validated['phone_number'] ?? null,
            ];

            $oldPhoto = $dojo->sensei_photo_path;
            $newPhoto = null;
            if (! $dojo->sensei_user_id) {
                $updateData['sensei_name'] = $validated['sensei_name'] ?? null;
                if ($request->hasFile('sensei_photo')) {
                    $newPhoto = $request->file('sensei_photo')->store('coach-photos', 'public');
                    $updateData['sensei_photo_path'] = $newPhoto;
                }
            }

            $dojo->update($updateData);
            if ($newPhoto && $oldPhoto) {
                Storage::disk('public')->delete($oldPhoto);
            }

            return redirect()->route('admin.dojos.index')
                ->with('success', 'Data Dojo berhasil diperbarui!');
        }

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

        if ($actor && $actor->hasRole(['pengcab', 'admin_pengcab']) && ! $this->isNationalAdmin($actor) && ! $actor->hasRole(['pengprov', 'admin_pengprov'])) {
            $validated['province_id'] = $dojo->province_id ?? $actor->province_id;
            $validated['city_id'] = $dojo->city_id ?? $actor->city_id;
        }

        // OTOMATIS: Update status aktif berdasarkan tanggal baru
        $validated['is_active'] = Carbon::parse($request->sk_expiry_date)->isFuture();
        $oldPhoto = $dojo->sensei_photo_path;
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
        if (!empty($validated['sensei_photo_path']) && $oldPhoto) Storage::disk('public')->delete($oldPhoto);
        if (!empty($validated['sk_document_path']) && $oldDocument) Storage::disk('local')->delete($oldDocument);

        return redirect()->route('admin.dojos.index')
            ->with('success', 'Data Dojo berhasil diperbarui!');
    }

    public function destroy(Dojo $dojo)
    {
        $dojo->loadMissing('city');
        $this->authorizeDojo(auth()->user(), $dojo);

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
