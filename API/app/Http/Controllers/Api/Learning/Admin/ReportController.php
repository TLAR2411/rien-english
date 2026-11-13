<?php

namespace App\Http\Controllers\Api\Learning\Admin;

use App\Enums\ReportStatus;
use App\Http\Requests\Learning\ReportStatusRequest;
use App\Http\Resources\Learning\MistakeReportResource;
use App\Models\Learning\MistakeReport;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Reports inbox (admin + teacher): mistakes students and visitors found in lessons and questions.
 * Open reports are listed oldest first (first sent, first checked).
 */
class ReportController extends AdminController
{
    private const WITH = ['user', 'handler', 'lesson.course.level', 'question'];

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view-reports', only: ['index']),
            new Middleware('permission:handle-reports', only: ['status']),
        ];
    }

    /** Filters: status (open / fixed / ignored), search (lesson title, question, message). */
    public function index(Request $request): JsonResponse
    {
        $status = $this->filter($request, 'status');

        $reports = MistakeReport::query()
            ->with(self::WITH)
            ->when($status, fn (Builder $q) => $q->where('status', $status))
            ->when($this->filter($request, 'search'), fn (Builder $q, $search) => $q->where(fn (Builder $q) => $q
                ->where('message', 'like', "%{$search}%")
                ->orWhereHas('lesson', fn (Builder $l) => $l->where('title_en', 'like', "%{$search}%"))
                ->orWhereHas('question', fn (Builder $l) => $l->where('prompt', 'like', "%{$search}%"))))
            ->when(
                $status === ReportStatus::Open->value,
                fn (Builder $q) => $q->oldest('id'),
                fn (Builder $q) => $q->orderByRaw('status = ? desc', [ReportStatus::Open->value])->latest('id'),
            )
            ->paginate($this->perPage($request));

        return $this->paginated(MistakeReportResource::collection($reports));
    }

    /** Fixed / ignored saves who did it and when; open again clears that. */
    public function status(ReportStatusRequest $request, MistakeReport $report): JsonResponse
    {
        $isOpen = $request->validated('status') === ReportStatus::Open->value;

        $report->update([
            'status' => $request->validated('status'),
            'handled_by' => $isOpen ? null : $request->user()->id,
            'handled_at' => $isOpen ? null : now(),
        ]);

        return $this->ok((new MistakeReportResource($report->load(self::WITH)))->resolve(), 'Saved.');
    }
}
