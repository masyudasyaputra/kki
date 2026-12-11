@props(['users'])
<div class="md:col-span-2" x-data="senseiAutocomplete(@js($users), @js((string) old('user_id', '')))"
    @click.outside="open = false" @keydown.escape.stop="open = false"
    @sensei-selected="const field = $el.closest('form').querySelector('input[name=name]'); if ($event.detail.id) field.value = $event.detail.name; field.readOnly = !!$event.detail.id">
    <label for="linked-user-search" class="block text-xs font-semibold text-slate-700 mb-1.5">Hubungkan ke pengguna terdaftar</label>
    <input type="hidden" name="user_id" :value="selected">
    <div class="sensei-autocomplete">
        <input id="linked-user-search" x-ref="searchInput" type="text" x-model="search" @input="edit()" @focus="open = !!search.trim()"
            @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter="confirm($event)" @keydown.tab="open = false"
            role="combobox" aria-autocomplete="list" :aria-expanded="String(open)" aria-controls="linked-user-options"
            :aria-activedescendant="open && active >= 0 ? 'linked-user-option-' + active : null" autocomplete="off"
            placeholder="Ketik nama atau email pengguna..." class="w-full h-10 px-3 border border-slate-200 rounded-lg text-xs">
        <button type="button" class="sensei-autocomplete-clear" @click="clear(); $refs.searchInput.focus()" x-show="search" x-cloak aria-label="Hapus pilihan pengguna">×</button>
        <div id="linked-user-options" class="sensei-autocomplete-options" x-ref="options" role="listbox" aria-label="Pengguna yang cocok" x-show="open" x-cloak>
            <template x-for="(user, index) in matches" :key="user.id">
                <button type="button" role="option" :id="'linked-user-option-' + index" :data-option-index="index"
                    :aria-selected="String(String(user.id) === selected)" :class="{ 'is-active': active === index }"
                    @pointerdown.prevent @click="choose(user)" @mouseenter="active = index" tabindex="-1">
                    <span x-text="user.name"></span><small x-text="user.email"></small>
                </button>
            </template>
            <p x-show="!matches.length">Pengguna tidak ditemukan. Coba nama atau email lain.</p>
            <p x-show="matches.length === 20">Menampilkan 20 pilihan. Ketik lebih lengkap untuk mempersempit hasil.</p>
        </div>
    </div>
    <p class="mt-1.5 text-xs text-slate-500" role="status" x-text="selected ? 'Terhubung ke ' + search + '. Nama dan foto mengikuti akun pengguna.' : 'Pilih pengguna dari hasil pencarian. Kosongkan untuk menggunakan data manual.'"></p>
    <p class="mt-1 text-xs text-slate-500">Hanya pengguna yang belum terhubung ke pengurus lain yang tersedia. Hak akses akun tetap.</p>
    @error('user_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
</div>
