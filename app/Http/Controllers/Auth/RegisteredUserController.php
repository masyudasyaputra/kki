<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BeltLevel;
use App\Models\Province;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class RegisteredUserController extends Controller
{
    private function googleIdentity(Request $request): ?array
    {
        $identity = $request->session()->get('google_signup');
        if (! is_array($identity) || ($identity['expires'] ?? 0) < time()) {
            $request->session()->forget('google_signup');

            return null;
        }

        return $identity;
    }

    public function create(Request $request)
    {
        if (! $request->boolean('_auth_modal') && $request->header('Sec-Fetch-Dest') !== 'iframe') {
            return redirect('/?auth=register');
        }
        $provinces = Province::orderBy('name')->get();
        $beltLevels = BeltLevel::active()->orderBy('order')->get();
        $googleIdentity = $this->googleIdentity($request);

        return view('auth.register', compact('provinces', 'beltLevels', 'googleIdentity'));
    }

    public function store(Request $request)
    {
        $request->merge(['registration_type' => $request->input('registration_type', 'karateka')]);
        $isOfficial = $request->input('registration_type') === 'official';
        if ($isOfficial) {
            $request->merge(['parent_name' => null, 'first_coach' => null, 'dojo_id' => null, 'belt_level_id' => null]);
        }
        $identity = $this->googleIdentity($request);
        if ($identity) {
            $request->merge(['email' => $identity['email']]);
        }
        if ($request->filled('email')) {
            $request->merge(['email' => Str::lower(trim($request->email))]);
        }
        if ($request->filled('whatsapp')) {
            $phone = preg_replace('/[^0-9]/', '', $request->whatsapp);
            if (str_starts_with($phone, '62')) {
                $phone = '0'.substr($phone, 2);
            }
            $request->merge(['whatsapp' => $phone]);
        }
        $data = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'belt_diploma' => [$isOfficial ? 'exclude' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'directory_consent' => ['nullable', 'boolean'],
            'registration_type' => ['required', Rule::in(['karateka', 'official'])],
            'requested_position' => [Rule::requiredIf($isOfficial), 'nullable', 'string', 'max:255'],
            'first_coach' => [Rule::requiredIf(!$isOfficial), 'nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'birth_place' => ['required', 'string', 'max:150'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'parent_name' => [Rule::requiredIf(!$isOfficial), 'nullable', 'string', 'max:255'],
            'whatsapp' => ['required', 'string', 'regex:/^[0-9]{8,16}$/', Rule::unique('users', 'whatsapp')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => [$identity ? 'nullable' : 'required', 'confirmed', Rules\Password::defaults()],
            'province_id' => ['required', 'integer', 'exists:provinces,id'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')->where('province_id', $request->input('province_id'))],
            'district' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:2000'],
            'dojo_id' => ['nullable', 'integer', Rule::exists('dojos', 'id')->where('city_id', $request->input('city_id'))],
            'belt_level_id' => [Rule::requiredIf(!$isOfficial), 'nullable', 'integer', \Illuminate\Validation\Rule::exists('belt_levels', 'id')->where('is_active', true)],
        ], [
            'photo.required' => 'Pasfoto wajib diunggah.',
            'photo.image' => 'Pasfoto harus berupa gambar.',
            'photo.mimes' => 'Gunakan pasfoto berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran pasfoto maksimal 2 MB.',
            'photo.dimensions' => 'Dimensi pasfoto maksimal 6000 × 6000 piksel.',
            'photo.uploaded' => 'Pasfoto gagal diunggah. Periksa ukuran berkas lalu coba lagi.',
            'birth_place.required' => 'Tempat lahir wajib diisi.',
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'parent_name.required' => 'Nama orang tua / wali wajib diisi.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Format nomor WhatsApp harus 8–16 digit angka.',
            'province_id.required' => 'Provinsi wajib dipilih.',
            'city_id.required' => 'Kabupaten / kota wajib dipilih.',
            'district.required' => 'Kecamatan wajib diisi.',
            'address.required' => 'Alamat wajib diisi.',
            'first_coach.required' => 'Pelatih awal wajib diisi.',
            'belt_level_id.required' => 'Pilih tingkat sabuk untuk pendaftaran karateka.',
            'belt_diploma.required' => 'Unggah ijazah sabuk untuk pendaftaran anggota.',
            'belt_diploma.mimes' => 'Ijazah harus berupa PDF, JPG, atau PNG.',
            'belt_diploma.max' => 'Ukuran ijazah maksimal 10 MB.',
            'city_id.exists' => 'Cabang harus sesuai dengan provinsi yang dipilih.',
            'dojo_id.exists' => 'Dojo harus sesuai dengan kabupaten / kota yang dipilih.',
        ]);
        $photoPath = null;
        $diplomaPath = null;
        try {
            $user = DB::transaction(function () use ($data, $identity, &$photoPath, &$diplomaPath) {
                $user = User::create([
                    'registration_type' => $data['registration_type'],
                    'requested_position' => $data['registration_type'] === 'official' ? $data['requested_position'] : null,
                    'name' => $data['name'], 'email' => $data['email'], 'parent_name' => $data['parent_name'] ?? null,
                    'birth_place' => $data['birth_place'] ?? null,
                    'birth_date' => $data['birth_date'] ?? null,
                    'whatsapp' => $data['whatsapp'] ?? null, 'password' => Hash::make($data['password'] ?? Str::random(64)),
                    'province_id' => $data['province_id'] ?? null, 'city_id' => $data['city_id'] ?? null,
                    'district' => $data['district'] ?? null,
                    'address' => $data['address'] ?? null,
                    'first_coach' => $data['first_coach'] ?? null,
                    'dojo_id' => $data['dojo_id'] ?? null, 'belt_level_id' => $data['belt_level_id'] ?? null,
                    'role' => 'member', 'positions' => ['member'], 'roles' => [], 'is_active' => false, 'google_id' => $identity['id'] ?? null,
                ]);
                $photoPath = $data['photo']->store('member-photos/'.$user->id, 'public');
                if (! $photoPath) {
                    throw new \RuntimeException('Pasfoto gagal disimpan.');
                }
                $user->forceFill(['photo' => $photoPath])->save();
                if (isset($data['belt_diploma'])) {
                    $diplomaPath = $data['belt_diploma']->store('belt-diplomas/'.$user->id, 'local');
                    if (!$diplomaPath) throw new \RuntimeException('Ijazah gagal disimpan.');
                    $user->forceFill(['belt_diploma_path' => $diplomaPath])->save();
                }
                if ($identity) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }

                $consent = (bool) ($data['directory_consent'] ?? false);
                $user->forceFill(['public_directory_consent' => $consent])->save();
                DB::table('privacy_events')->insert(['user_id' => $user->id, 'directory_consent' => $consent,
                    'policy_version' => \App\Http\Controllers\PrivacyController::VERSION, 'created_at' => now()]);

                return $user;
            });
        } catch (\Throwable $exception) {
            if ($photoPath) \Illuminate\Support\Facades\Storage::disk('public')->delete($photoPath);
            if ($diplomaPath) \Illuminate\Support\Facades\Storage::disk('local')->delete($diplomaPath);
            throw $exception;
        }
        $request->session()->forget('google_signup');
        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget('url.intended');
        $destination = \App\Support\DashboardDestination::url($user);

        return $request->expectsJson()
            ? response()->json(['redirect' => $destination], 201)
            : new \Illuminate\Http\RedirectResponse($destination);
    }
}
