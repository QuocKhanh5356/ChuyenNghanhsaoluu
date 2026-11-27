<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\ModerationLog;
use App\Models\Place;
use App\Models\User;
use App\Support\TraVinhArea;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class ImportMapPlaces extends Command
{
    protected $signature = 'app:import-map-places {file : Tệp JSON địa điểm có nguồn} {--admin-email= : Admin nhập dữ liệu} {--refresh-source : Đối chiếu lại bản ghi OSM chưa chỉnh tay; sao lưu trước khi ghi} {--apply : Ghi dữ liệu; mặc định chỉ xem trước}';

    protected $description = 'Bổ sung địa điểm có nguồn trong bốn phường; tùy chọn đối chiếu lại bản ghi OSM chưa chỉnh tay';

    public function handle(): int
    {
        $admin = User::where('email', Str::lower(trim((string) $this->option('admin-email'))))
            ->where('role', 'admin')->where('is_active', true)->first();
        if (! $admin) {
            $this->error('Cần --admin-email của quản trị viên đang hoạt động.');

            return self::FAILURE;
        }
        try {
            $data = json_decode(file_get_contents($this->argument('file')), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            $this->error('Không đọc được tệp JSON địa điểm.');

            return self::FAILURE;
        }
        $validator = Validator::make(is_array($data) ? $data : [], [
            'places' => ['required', 'array', 'min:1', 'max:5000'],
            'places.*' => ['required', 'array'],
            'places.*.category_slug' => ['required', 'string', 'exists:loai_tien_ich,slug'],
            'places.*.name' => ['required', 'string', 'max:200'],
            'places.*.address' => ['required', 'string', 'max:500'],
            'places.*.description' => ['required', 'string', 'max:5000'],
            'places.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'places.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'places.*.source_provider' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_-]+$/'],
            'places.*.source_id' => ['required', 'string', 'max:120'],
            'places.*.source_url' => ['required', 'url:https', 'max:1000'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }
        $records = $validator->validated()['places'];
        $categories = Category::where('is_active', true)->get()->keyBy('slug');
        foreach ($records as $index => $record) {
            if (! isset($categories[$record['category_slug']])
                || ! TraVinhArea::contains(round((float) $record['latitude'], 6), round((float) $record['longitude'], 6))) {
                $this->error('Bản ghi '.($index + 1).' ngoài bốn phường hoặc thuộc danh mục đang tắt. Chưa ghi dữ liệu.');

                return self::FAILURE;
            }
        }
        $counts = [];
        $duplicates = 0;
        $refreshed = 0;
        DB::transaction(function () use ($records, $categories, $admin, &$counts, &$duplicates, &$refreshed): void {
            $existing = Place::withTrashed()->get();
            if ($this->option('apply') && $this->option('refresh-source')) {
                $keys = collect($records)->map(fn (array $record): string => $record['source_provider'].':'.$record['source_id'])->all();
                $backup = $existing->filter(fn (Place $place): bool => in_array($place->source_provider.':'.$place->source_id, $keys, true));
                $backup->load('images');
                $path = 'map-sync-backups/'.now()->format('Ymd-His').'-'.Str::uuid().'.json';
                Storage::disk('local')->put($path, json_encode(['created_at' => now()->toIso8601String(), 'places' => $backup->values()->toArray()], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                $this->info('Bản sao trước đồng bộ: '.$path);
            }
            $seen = [];
            foreach ($records as $record) {
                $key = $record['source_provider'].':'.$record['source_id'];
                $category = $categories[$record['category_slug']];
                $match = $existing->first(fn (Place $place): bool => $place->source_provider === $record['source_provider'] && $place->source_id === $record['source_id']);
                if (! isset($seen[$key]) && $this->option('refresh-source') && $record['source_provider'] === 'openstreetmap'
                    && $match && ! $match->trashed() && $match->category_id === $category->id
                    && $match->status === 'approved' && $match->source_imported_at
                    && ! $match->updated_at->gt(Carbon::parse($match->source_imported_at))) {
                    $refreshed++;
                    $seen[$key] = true;
                    if ($this->option('apply')) {
                        $match->forceFill(collect($record)->only(['name', 'address', 'description', 'latitude', 'longitude', 'source_url'])->all());
                        $match->source_imported_at = now();
                        $match->save();
                    }

                    continue;
                }
                $name = $this->normalizedName($record['name']);
                $duplicate = isset($seen[$key]) || $existing->contains(function (Place $place) use ($record, $category, $name): bool {
                    if ($place->source_provider === $record['source_provider'] && $place->source_id === $record['source_id']) {
                        return true;
                    }
                    if ($place->category_id !== $category->id) {
                        return false;
                    }
                    $distance = sqrt(pow(($place->latitude - $record['latitude']) * 111320, 2)
                        + pow(($place->longitude - $record['longitude']) * 109650, 2));

                    return $distance < 15 || ($distance < 150 && $this->normalizedName($place->name) === $name);
                });
                $seen[$key] = true;
                if ($duplicate) {
                    $duplicates++;

                    continue;
                }
                $counts[$category->name] = ($counts[$category->name] ?? 0) + 1;
                $place = new Place;
                $place->forceFill([
                    'category_id' => $category->id, 'name' => $record['name'], 'address' => $record['address'],
                    'description' => $record['description'], 'latitude' => $record['latitude'], 'longitude' => $record['longitude'],
                    'source_provider' => $record['source_provider'], 'source_id' => $record['source_id'],
                    'source_url' => $record['source_url'], 'source_imported_at' => now(),
                    'submitted_by' => $admin->id, 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
                    'status' => 'approved', 'is_public' => true,
                ]);
                if ($this->option('apply')) {
                    $place->save();
                    ModerationLog::create([
                        'place_id' => $place->id, 'reviewed_by' => $admin->id, 'decision' => 'approved',
                        'reason' => 'Nhập địa điểm theo nguồn bản đồ: '.$record['source_url'].'. Chưa xác minh thực địa.',
                        'created_at' => now(),
                    ]);
                }
                $existing->push($place);
            }
        });
        $this->table(['Loại tiện ích', $this->option('apply') ? 'Đã thêm' : 'Dự kiến thêm'],
            collect($counts)->map(fn (int $count, string $name): array => [$name, $count])->values()->all());
        $this->info('Tổng: '.array_sum($counts).'; bỏ qua trùng: '.$duplicates.'. '.($this->option('apply') ? 'Đã ghi dữ liệu.' : 'Chỉ xem trước, chưa ghi dữ liệu.'));
        if ($this->option('refresh-source')) {
            $this->info(($this->option('apply') ? 'Đã đối chiếu lại' : 'Dự kiến đối chiếu lại').': '.$refreshed.'. Giữ nguyên ảnh, trạng thái hiển thị và bản ghi đã chỉnh tay.');
        }

        return self::SUCCESS;
    }

    private function normalizedName(string $name): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($name)));
    }
}
