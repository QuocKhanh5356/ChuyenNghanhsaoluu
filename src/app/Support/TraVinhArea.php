<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class TraVinhArea
{
    public static function features(?string $region = null): array
    {
        static $collection;
        $collection ??= json_decode(file_get_contents(resource_path('js/data/tra-vinh-wards-boundaries.json')), true, 512, JSON_THROW_ON_ERROR);

        return array_values(array_filter($collection['features'],
            fn (array $feature): bool => $region === null || $region === 'all' || $feature['properties']['slug'] === $region));
    }

    public static function constrain(Builder $query, ?string $region = null): void
    {
        $features = self::features($region);
        if ($features === []) {
            $query->whereRaw('1 = 0');

            return;
        }
        $boxes = array_column($features, 'bbox');
        [$west, $south, $east, $north] = [min(array_column($boxes, 0)), min(array_column($boxes, 1)), max(array_column($boxes, 2)), max(array_column($boxes, 3))];
        $query->whereBetween('dia_diem.longitude', [$west, $east])
            ->whereBetween('dia_diem.latitude', [$south, $north]);

        if ($query->getConnection()->getDriverName() === 'sqlite') {
            $query->getConnection()->getPdo()->sqliteCreateFunction(
                'tra_vinh_area_contains',
                fn (float $latitude, float $longitude, string $selected): int => (int) self::contains($latitude, $longitude, $selected),
                3,
            );
            $query->whereRaw('tra_vinh_area_contains(dia_diem.latitude, dia_diem.longitude, ?) = 1', [$region ?? 'all']);
        } else {
            $query->where(function (Builder $area) use ($features): void {
                foreach ($features as $feature) {
                    $area->orWhereRaw('ST_Intersects(ST_GeomFromGeoJSON(?, 1, 0), POINT(dia_diem.longitude, dia_diem.latitude))', [
                        json_encode($feature['geometry'], JSON_THROW_ON_ERROR),
                    ]);
                }
            });
        }
    }

    public static function contains(float $latitude, float $longitude, ?string $region = null): bool
    {
        foreach (self::features($region) as $feature) {
            foreach ($feature['geometry']['coordinates'] as $polygon) {
                if (self::inPolygon($latitude, $longitude, $polygon)) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function inPolygon(float $latitude, float $longitude, array $rings): bool
    {
        foreach ($rings as $index => $ring) {
            $position = self::ringPosition($latitude, $longitude, $ring);
            if ($position === 2) {
                return true;
            }
            if (($index === 0 && $position === 0) || ($index > 0 && $position === 1)) {
                return false;
            }
        }

        return true;
    }

    private static function ringPosition(float $latitude, float $longitude, array $ring): int
    {
        $inside = false;
        for ($i = 1; $i < count($ring); $i++) {
            [$x1, $y1] = $ring[$i - 1];
            [$x2, $y2] = $ring[$i];
            $cross = ($longitude - $x1) * ($y2 - $y1) - ($latitude - $y1) * ($x2 - $x1);
            if (abs($cross) < 1e-12 && $longitude >= min($x1, $x2) - 1e-10 && $longitude <= max($x1, $x2) + 1e-10
                && $latitude >= min($y1, $y2) - 1e-10 && $latitude <= max($y1, $y2) + 1e-10) {
                return 2;
            }
            if (($y1 > $latitude) !== ($y2 > $latitude)
                && $longitude < ($x2 - $x1) * ($latitude - $y1) / ($y2 - $y1) + $x1) {
                $inside = ! $inside;
            }
        }

        return $inside ? 1 : 0;
    }
}
