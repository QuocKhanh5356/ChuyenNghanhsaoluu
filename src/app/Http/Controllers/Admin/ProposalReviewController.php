<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RecordActionRequest;
use App\Http\Requests\Admin\ReviewProposalRequest;
use App\Models\Category;
use App\Models\Place;
use App\Services\ProposalReviewService;
use App\Support\AdminRecordVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProposalReviewController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'all'])],
            'q' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:loai_tien_ich,id'],
            'selected' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
        ]);
        $status = $data['status'] ?? 'pending';
        $sort = $data['sort'] ?? 'newest';
        $direction = $sort === 'oldest' ? 'asc' : 'desc';
        $comparison = $sort === 'oldest' ? '<' : '>';
        $base = $this->reviewQuery($data);
        $counts = collect(['pending', 'approved', 'rejected', 'all'])->mapWithKeys(fn ($key) => [$key => $this->queueQuery(clone $base, $key)->count()]);
        $query = $this->queueQuery(clone $base, $status)->with(['category', 'submitter', 'images']);
        $column = $status === 'approved' ? 'reviewed_at' : 'created_at';
        $selectedId = $data['selected'] ?? null;
        $selected = $selectedId ? (clone $query)->whereKey($selectedId)->first() : null;
        $page = $data['page'] ?? 1;
        if ($selected && ! isset($data['page'])) {
            $newer = (clone $query)->where(fn (Builder $newer) => $newer->where($column, $comparison, $selected->{$column})
                ->orWhere(fn (Builder $tie) => $tie->where($column, $selected->{$column})->where('id', $comparison, $selected->id)))->count();
            $page = (int) floor($newer / 8) + 1;
        }
        $places = (clone $query)->orderBy($column, $direction)->orderBy('id', $direction)->paginate(8, ['*'], 'page', $page)->appends($request->except('page'));
        $selected ??= $places->first();
        $revision = $selected ? AdminRecordVersion::token($selected) : null;
        $categories = Category::orderBy('name')->get(['id', 'name']);
        $pendingCount = (int) ($counts['pending'] ?? 0);

        return view('admin.reviews.index', compact('places', 'status', 'sort', 'pendingCount', 'counts', 'categories', 'selected', 'revision'));
    }

    private function queueQuery(Builder $query, string $status): Builder
    {
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if (in_array($status, ['pending', 'approved'], true)) {
            $column = $status === 'approved' ? 'reviewed_at' : 'created_at';
            $cutoff = now('Asia/Ho_Chi_Minh')->startOfDay()->subDays(14)->utc();
            $query->whereBetween($column, [$cutoff, now()]);
        }

        return $query;
    }

    private function reviewQuery(array $filters): Builder
    {
        $query = Place::query()->where(fn (Builder $contributions) => $contributions
            ->where('status', '!=', 'approved')
            ->orWhereDoesntHave('submitter', fn (Builder $submitter) => $submitter->where('role', 'admin')));
        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }
        if (($keyword = $filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $query->where(fn (Builder $search) => $search->whereRaw("dia_diem.name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('submitter', fn (Builder $user) => $user->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])));
        }

        return $query;
    }

    public function show(Request $request, Place $place): View
    {
        $status = $this->queueQuery(Place::query(), $place->status)->whereKey($place->id)->exists() ? $place->status : 'all';
        $request->merge(['selected' => $place->id, 'status' => $status]);

        return $this->index($request);
    }

    public function store(ReviewProposalRequest $request, Place $place, ProposalReviewService $service): RedirectResponse
    {
        $service->decide($place, $request->validated(), $request->user('web'));

        if ($request->boolean('workspace')) {
            $filters = $request->safe()->only(['q', 'category_id', 'sort']);
            $status = $request->validated('review_status', 'pending');
            $next = $this->queueQuery($this->reviewQuery($filters), $status)->whereKeyNot($place->id);
            $direction = ($filters['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc';
            $nextId = $next->orderBy($status === 'approved' ? 'reviewed_at' : 'created_at', $direction)->orderBy('id', $direction)->value('id');

            return to_route('admin.reviews.index', array_filter(array_merge($filters, ['status' => $status, 'selected' => $nextId]), fn ($value) => $value !== null && $value !== ''))
                ->with('status', $request->input('decision') === 'approve' ? 'Đã duyệt đóng góp.' : 'Đã từ chối và lưu lý do cho người đóng góp.');
        }

        return redirect()->route('admin.reviews.show', $place)->with('status', $request->input('decision') === 'approve' ? 'Đã duyệt đề xuất.' : 'Đã từ chối đề xuất và lưu lý do cho người gửi.');
    }

    public function destroy(RecordActionRequest $request, Place $place): RedirectResponse
    {
        DB::transaction(function () use ($request, $place): void {
            $locked = Place::whereKey($place->id)->lockForUpdate()->firstOrFail();
            AdminRecordVersion::check($locked, $request->validated('revision'));
            if ($locked->status !== 'rejected') {
                throw ValidationException::withMessages(['decision' => 'Chỉ có thể xóa đóng góp đã từ chối.']);
            }
            $locked->is_public = false;
            $locked->save();
            $locked->delete();
        });

        return to_route('admin.reviews.index', ['status' => 'rejected'])->with('status', 'Đã chuyển đóng góp vào thùng rác.');
    }
}
