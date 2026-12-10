@props(['dojo' => null, 'users'])
<div x-data="{ search: '', selected: @js((string) old('sensei_user_id', $dojo?->sensei_user_id ?? '')), users: @js($users) }">
    <label for="sensei-user-search" class="block text-xs font-semibold text-slate-700 mb-1.5">Hubungkan Kepala Pelatih ke pengguna</label>
    <input id="sensei-user-search" type="search" x-model="search" placeholder="Cari nama pengguna..." class="w-full mb-2 rounded-lg border-slate-200 text-sm">
    <select id="sensei_user_id" name="sensei_user_id" x-model="selected" aria-label="Pengguna Kepala Pelatih" class="w-full rounded-lg border-slate-200 text-sm">
        <option value="">Tidak dihubungkan — gunakan nama dan foto manual</option>
        <template x-for="user in users.filter(item => String(item.id) === selected || item.name.toLocaleLowerCase('id').includes(search.trim().toLocaleLowerCase('id')))" :key="user.id">
            <option :value="String(user.id)" :selected="String(user.id) === selected" x-text="user.name + ' · ID ' + user.id"></option>
        </template>
    </select>
    <p class="mt-2 text-xs text-slate-500">Nama dan foto mengikuti profil pengguna yang dipilih. Penugasan ini tidak mengubah hak akses akun. Foto manual digunakan jika foto profil belum tersedia.</p>
    <x-input-error :messages="$errors->get('sensei_user_id')" class="mt-2" />
</div>
