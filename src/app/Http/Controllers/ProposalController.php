<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProposalIndexRequest;
use App\Http\Requests\StoreProposalRequest;
use App\Models\Category;
use App\Models\Place;
use App\Services\ProposalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProposalController extends Controller
{
    public function index(ProposalIndexRequest $request): View
    {
        $filters = array_merge(['q' => '', 'status' => 'all', 'sort' => 'latest'], $request->validated());
        $query = Place::where('submitted_by', $request->user('web')->id);
        $grouped = (clone $query)->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = ['total' => (int) $grouped->sum(), 'approved' => (int) ($grouped['approved'] ?? 0),
            'pending' => (int) ($grouped['pending'] ?? 0), 'rejected' => (int) ($grouped['rejected'] ?? 0)];
        if ($filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }
        if (($filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
            $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
        }
        $direction = $filters['sort'] === 'oldest' ? 'asc' : 'desc';
        $places = $query->with('category')->orderBy('created_at', $direction)->orderBy('id', $direction)
            ->paginate(10)->appends($request->safe()->only(['q', 'status', 'sort']));

        return view('proposals.index', compact('places', 'counts', 'filters'));
    }

    public function create(): View
    {
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return view('proposals.create', compact('categories'));
    }

    public function store(StoreProposalRequest $request, ProposalService $service): RedirectResponse
    {
        try {
            $place = $service->submit($request->validated(), $request->user('web'));
        } catch (ValidationException $error) {
            throw $error;
        } catch (\Throwable $error) {
            report($error);

            return back()->withInput()->withErrors(['images' => 'Chưa lưu được đề xuất. Vui lòng chọn lại ảnh và thử gửi lại.']);
        }

        return redirect()->route('proposals.show', $place)->with('status', 'Đã gửi đề xuất. Admin sẽ kiểm tra trước khi công khai địa điểm.');
    }

    public function show(Request $request, string $proposal): View
    {
        $place = Place::where('submitted_by', $request->user('web')->id)->with(['category', 'images', 'moderationLogs'])->findOrFail($proposal);

        return view('proposals.show', compact('place'));
    }
}
