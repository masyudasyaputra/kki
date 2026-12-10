@props(['data'])
<section id="sebaran-anggota" class="sh-member-map" aria-labelledby="member-map-title" data-member-map>

    <div class="sh-section-heading"><div><p class="sh-label">Peta keanggotaan</p><h2 id="member-map-title">Satu semangat.<br><em>Melintasi wilayah.</em></h2></div><p class="sh-map-intro">Sebaran anggota KKI terverifikasi per provinsi di Indonesia. Semakin besar dan pekat lingkarannya, semakin banyak anggotanya.</p></div>
    <div class="sh-map-shell">
        <div class="sh-map-canvas-wrap">
            <div class="sh-map-topline"><span><i aria-hidden="true"></i> SEBARAN ANGGOTA</span><span>INDONESIA</span></div>
            <div class="sh-map-canvas" data-map-canvas>
                <svg viewBox="0 0 1000 420" class="sh-map-svg" data-map-svg aria-label="Peta sebaran anggota per provinsi di Indonesia" role="group">
                    <defs><pattern id="member-map-grid" width="40" height="40" patternUnits="userSpaceOnUse"><path d="M40 0H0V40" fill="none" stroke="#ffffff06" stroke-width="1"/></pattern></defs>
                    <rect width="1000" height="420" fill="url(#member-map-grid)"/>
                    <g data-map-shapes></g><g data-map-markers></g>
                </svg>
            </div>
            <div class="sh-map-navigation" aria-label="Kontrol peta"><button type="button" data-map-zoom="in" aria-label="Perbesar peta">+</button><button type="button" data-map-zoom="out" aria-label="Perkecil peta">−</button><button type="button" data-map-zoom="reset" aria-label="Kembalikan tampilan peta">↺</button></div>
            <div class="sh-map-legend"><span>Lebih sedikit</span><div aria-hidden="true"><i style="--map-size:10px;--map-opacity:.18"></i><i style="--map-size:14px;--map-opacity:.32"></i><i style="--map-size:19px;--map-opacity:.46"></i><i style="--map-size:24px;--map-opacity:.62"></i></div><span>Lebih banyak anggota</span></div>
            <p class="sh-map-instruction" data-map-instruction>Sentuh lingkaran atau pilih wilayah untuk melihat jumlah anggota.</p>
        </div>
        <aside class="sh-map-panel" aria-label="Rincian sebaran anggota">
            <div class="sh-map-summary"><div><strong>{{ number_format($data['mapped'], 0, ',', '.') }}</strong><span>anggota di peta</span></div><div><strong>{{ $data['active_regions'] }}</strong><span>provinsi</span></div></div>
            <label for="member-map-region">Pilih provinsi</label><select id="member-map-region" data-map-select></select>
            <div class="sh-map-detail" aria-live="polite" aria-atomic="true"><span class="sh-map-detail-label sr-only">Wilayah pilihan</span><h3 data-map-name>Indonesia</h3><p><strong data-map-count>{{ number_format($data['mapped'], 0, ',', '.') }}</strong> <span>anggota terverifikasi</span></p><span data-map-share></span></div>
            <section class="sh-map-belts" aria-labelledby="map-belt-title"><div class="sh-map-belts-heading"><h3 id="map-belt-title">Tingkatan sabuk</h3><span>Anggota terverifikasi</span></div><div data-map-belts aria-live="polite" aria-label="Statistik tingkatan sabuk wilayah pilihan"></div></section>
            <div class="sh-map-rank"><h3>Wilayah terbanyak</h3><div data-map-ranking></div></div>
            @if($data['mapped'] === 0)<p class="sh-map-note">Belum ada anggota terverifikasi dengan wilayah yang dapat ditampilkan.</p>@endif
            @if($data['unmapped'] > 0)<p class="sh-map-note">{{ number_format($data['unmapped'], 0, ',', '.') }} anggota terverifikasi belum memiliki data provinsi yang sesuai di Indonesia.</p>@endif
            <p class="sh-map-note">Titik menunjukkan provinsi, bukan alamat pribadi.</p>
        </aside>
    </div>
    <div class="sh-map-footer"><span>Data agregat anggota yang telah lulus verifikasi keanggotaan, termasuk anggota yang tidak memublikasikan profil.</span></div>
    <script type="application/json" data-member-map-data>{!! \Illuminate\Support\Js::encode($data) !!}</script>
    <noscript><p class="sh-map-note">Aktifkan JavaScript untuk menjelajahi peta. Tercatat {{ $data['mapped'] }} anggota terverifikasi di {{ $data['active_regions'] }} provinsi.</p></noscript>
</section>
