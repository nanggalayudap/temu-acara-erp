<?php

namespace App\Modules\Reviews\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Projects\Models\Project;
use App\Modules\Reviews\Actions\SaveInternalEvaluationAction;
use App\Modules\Reviews\Actions\SubmitReviewAction;
use App\Modules\Reviews\Models\Review;
use App\Shared\Exceptions\DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $reviews = Review::query()
            ->with(['project', 'customer', 'evaluator'])
            ->when($user->isCustomer(), fn ($q) => $q->where('customer_id', $user->id))
            ->latest()
            ->paginate(15);

        return view('reviews.index', [
            'reviews' => $reviews,
        ]);
    }

    public function store(Request $request, Project $project, SubmitReviewAction $action): RedirectResponse
    {
        $this->authorize('submit', [Review::class, $project]);

        $data = $request->validate([
            'overall_rating' => ['required', 'integer', 'min:1', 'max:5'],
            'aspect_ratings' => ['nullable', 'array'],
            'aspect_ratings.*' => ['integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $action->execute($project, $request->user(), $data);
        } catch (DomainException $e) {
            return back()->withErrors(['review' => $e->getMessage()]);
        }

        return back()->with('success', 'Terima kasih! Ulasan Anda telah disimpan.');
    }

    public function saveEvaluation(Request $request, Project $project, SaveInternalEvaluationAction $action): RedirectResponse
    {
        $this->authorize('evaluate', [Review::class, $project]);

        $data = $request->validate([
            'internal_evaluation' => ['required', 'string', 'max:3000'],
        ]);

        $action->execute($project, $request->user(), $data['internal_evaluation']);

        return back()->with('success', 'Evaluasi internal proyek berhasil disimpan.');
    }
}
