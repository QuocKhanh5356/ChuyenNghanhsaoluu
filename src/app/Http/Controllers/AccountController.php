<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAvatarRequest;
use App\Models\Place;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.show', ['user' => $request->user('web')]);
    }

    public function avatar(Request $request): StreamedResponse
    {
        $path = $request->user('web')->avatar_path;
        abort_unless($path && Storage::disk('avatars')->exists($path), 404);

        return Storage::disk('avatars')->response($path, null, [
            'Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function updateAvatar(UpdateAvatarRequest $request): JsonResponse|RedirectResponse
    {
        $image = @imagecreatefromstring(file_get_contents($request->file('avatar')->getRealPath()));
        if ($image === false) {
            throw ValidationException::withMessages(['avatar' => 'Không đọc được ảnh đại diện.']);
        }
        $output = imagecreatetruecolor(512, 512);
        imagefill($output, 0, 0, imagecolorallocate($output, 255, 255, 255));
        $size = min(imagesx($image), imagesy($image));
        imagecopyresampled($output, $image, 0, 0, (int) floor((imagesx($image) - $size) / 2), (int) floor((imagesy($image) - $size) / 2), 512, 512, $size, $size);
        ob_start();
        imagepng($output);
        $bytes = ob_get_clean();
        imagedestroy($image);
        imagedestroy($output);
        $path = Str::uuid().'.png';
        $disk = Storage::disk('avatars');
        $disk->put($path, $bytes);
        try {
            $previous = DB::transaction(function () use ($request, $path): ?string {
                $user = User::whereKey($request->user('web')->id)->lockForUpdate()->firstOrFail();
                $previous = $user->avatar_path;
                $user->avatar_path = $path;
                $user->save();

                return $previous;
            });
        } catch (\Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }
        if ($previous) {
            try {
                $disk->delete($previous);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã lưu ảnh đại diện.', 'url' => route('account.avatar', ['v' => md5($path)], false)]);
        }

        return to_route('account.show')->with('status', 'Đã lưu ảnh đại diện.');
    }

    public function saved(Request $request): View
    {
        $places = $request->user('web')->savedPlaces()->publiclyVisible()
            ->whereHas('category', fn ($query) => $query->where('is_active', true))
            ->with('category')->orderByPivot('created_at', 'desc')->orderByDesc('dia_diem.id')->paginate(12);

        return view('account.saved', compact('places'));
    }

    public function savePlace(Request $request, string $place): RedirectResponse
    {
        $record = Place::query()->publiclyVisible()
            ->whereHas('category', fn ($query) => $query->where('is_active', true))->findOrFail($place);
        $request->user('web')->savedPlaces()->syncWithoutDetaching([$record->id]);

        return to_route('account.saved')->with('status', 'Đã lưu địa điểm vào danh sách của bạn.');
    }

    public function unsavePlace(Request $request, string $place): RedirectResponse
    {
        $request->user('web')->savedPlaces()->detach($place);

        return to_route('account.saved')->with('status', 'Đã bỏ lưu địa điểm.');
    }
}
