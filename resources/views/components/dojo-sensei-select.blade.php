@props(['dojo' => null, 'users'])
<div x-data="senseiAutocomplete(@js($users), @js((string) old('sensei_user_id', $dojo?->sensei_user_id ?? '')))" @click.outside="open = false" @keydown.escape.stop="open = false">
    <label for="sensei-user-search" class="block text-xs font-semibold text-slate-700 mb-1.5">Hubungkan Kepala Pelatih ke pengguna</label>
    <input type="hidden" name="sensei_user_id" :value="selected">
    <div class="sensei-autocomplete">
        <input id="sensei-user-search" x-ref="searchInput" type="text" x-model="search" @input="edit()" @focus="open = !!search.trim()" @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter="confirm($event)" @keydown.tab="open = false" role="combobox" aria-autocomplete="list" :aria-expanded="String(open)" aria-controls="sensei-user-options" :aria-activedescendant="open && active >= 0 ? 'sensei-option-' + active : null" autocomplete="off" placeholder="Ketik nama pengguna..." aria-describedby="sensei-user-help" class="w-full rounded-lg border-slate-200 text-sm">
        <button type="button" class="sensei-autocomplete-clear" @click="clear(); $refs.searchInput.focus()" x-show="search" x-cloak aria-label="Hapus pilihan pelatih">×</button>
        <div id="sensei-user-options" class="sensei-autocomplete-options" x-ref="options" role="listbox" aria-label="Pengguna yang cocok" x-show="open" x-cloak>
            <template x-for="(user, index) in matches" :key="user.id">
                <button type="button" role="option" :id="'sensei-option-' + index" :data-option-index="index" :aria-selected="String(String(user.id) === selected)" :class="{ 'is-active': active === index }" @pointerdown.prevent @click="choose(user)" @mouseenter="active = index" tabindex="-1">
                    <span x-text="user.name"></span><small x-text="'ID ' + user.id"></small>
                </button>
            </template>
            <p x-show="!matches.length">Pengguna tidak ditemukan. Coba nama lain atau gunakan data manual.</p>
            <p x-show="matches.length === 20">Menampilkan 20 pilihan. Ketik nama lebih lengkap untuk mempersempit hasil.</p>
        </div>
    </div>
    <p class="mt-2 text-xs text-slate-500" role="status" x-text="selected ? 'Terhubung ke ' + search + '. Nama dan foto mengikuti profil pengguna.' : 'Belum terhubung. Pilih nama dari hasil pencarian atau gunakan nama dan foto manual.'"></p>
    <p id="sensei-user-help" class="mt-1 text-xs text-slate-500">Gunakan ↑ ↓ dan Enter untuk memilih. Penugasan ini tidak mengubah hak akses akun.</p>
    <x-input-error :messages="$errors->get('sensei_user_id')" class="mt-2" />
</div>
