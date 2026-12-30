<?php

namespace App\Services;

use App\Models\{BeltLevel, Province, User};
use Illuminate\Support\Facades\Schema;

class PublicMemberMap
{
    public function summary(): array
    {
        $regions = json_decode(file_get_contents(resource_path('data/maps/indonesia-provinces.json')), true, 512, JSON_THROW_ON_ERROR);
        $members = User::members()->excludeOfficialOnly()->where('verification_status', 'approved');
        $total = (clone $members)->count();
        $counts = []; $beltCounts = []; $mappedBelts = []; $catalog = [];
        if (Schema::hasColumn('users', 'province_id')) {
            $provinces = Province::get()->keyBy('id');
            $hasBelts = Schema::hasColumn('users', 'belt_level_id');
            if ($hasBelts) $catalog = BeltLevel::get()->keyBy('id')->all();
            $columns = $hasBelts ? ['province_id', 'belt_level_id'] : ['province_id'];
            $grouped = (clone $members)->select($columns)->selectRaw('COUNT(*) as aggregate')->groupBy(...$columns)->get();
            foreach ($grouped as $row) {
                $province = $provinces[$row->province_id] ?? null;
                if (!$province) continue;
                $region = collect($regions)->first(fn ($region) => (string) $province->code === $region['code']
                    || $this->normalize($province->name) === $this->normalize($region['name']));
                if (!$region) continue;
                $code = $region['code'];
                $count = (int) $row->aggregate;
                $beltId = $hasBelts ? ($row->belt_level_id ?? 0) : 0;
                $counts[$code] = ($counts[$code] ?? 0) + $count;
                $beltCounts[$code][$beltId] = ($beltCounts[$code][$beltId] ?? 0) + $count;
                $mappedBelts[$beltId] = ($mappedBelts[$beltId] ?? 0) + $count;
            }
        }
        foreach ($regions as &$region) {
            $region['count'] = $counts[$region['code']] ?? 0;
            $region['belts'] = $this->belts($beltCounts[$region['code']] ?? [], $catalog);
        }
        unset($region);
        $mapped = array_sum($counts);
        return ['regions' => $regions, 'total' => $total, 'mapped' => $mapped, 'unmapped' => max(0, $total - $mapped),
            'active_regions' => count(array_filter($counts)), 'belts' => $this->belts($mappedBelts, $catalog),
            'scope_name' => 'Indonesia', 'width' => 1000, 'height' => 420];
    }

    private function belts(array $counts, array $catalog): array
    {
        $result=[];
        foreach ($counts as $id=>$count) {
            if (!$count) continue;
            $belt=$catalog[$id] ?? null;
            $name=mb_strtolower($belt?->name ?? '');
            $color=match(true) {
                str_contains($name,'putih')=>'#e6e1e8',str_contains($name,'kuning')=>'#e5c258',
                str_contains($name,'hijau')=>'#65a47b',str_contains($name,'biru')=>'#638ac9',
                str_contains($name,'coklat'),str_contains($name,'cokelat')=>'#b58c6e',
                str_contains($name,'hitam')=>'#44414b',str_contains($name,'ungu')=>'#a083bd',default=>'#918497',
            };
            $result[]=['id'=>(int)$id,'label'=>$belt?->display_name ?? 'Belum tercatat','count'=>(int)$count,'color'=>$color,'order'=>(int)($belt?->order ?? PHP_INT_MAX)];
        }
        usort($result,fn($a,$b)=>$a['order']<=>$b['order'] ?: strcmp($a['label'],$b['label']));
        return array_map(function($row){unset($row['order']);return $row;},$result);
    }

    private function normalize(string $name): string
    {
        $name = preg_replace('/^(KABUPATEN|KAB\.?|KOTA)\s+/', '', mb_strtoupper(trim($name)));
        $name = preg_replace('/[^A-Z0-9]/', '', $name);
        return str_replace(['SIDEMPUAN', 'TOBASAMOSIR'], ['SIDIMPUAN', 'TOBA'], $name);
    }
}
