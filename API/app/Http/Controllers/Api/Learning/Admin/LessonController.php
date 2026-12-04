<?php

namespace App\Http\Controllers\Api\Learning\Admin;

use App\Enums\LessonSkill;
use App\Enums\PublishStatus;
use App\Http\Requests\Learning\LessonRequest;
use App\Http\Requests\Learning\MoveRequest;
use App\Http\Requests\Learning\StatusRequest;
use App\Http\Resources\Learning\LessonResource;
use App\Models\Learning\Lesson;
use App\Models\Learning\QuizAttempt;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LessonController extends AdminController
{
    public const PERMISSION_GROUP = 'lessons';

    /** Short columns only: the list does not need the lesson text. */
    private const LIST_COLUMNS = ['id', 'course_id', 'skill', 'title_en', 'title_km', 'slug', 'sort_order', 'status', 'updated_at'];

    public function index(Request $request): JsonResponse
    {
        $lessons = Lesson::query()
            ->select(self::LIST_COLUMNS)
            ->with('course.level')
            ->withCount('examples')
            ->when($this->filter($request, 'level_id'), fn ($q, $levelId) => $q->whereRelation('course', 'level_id', $levelId))
            ->when($this->filter($request, 'course_id'), fn ($q, $courseId) => $q->where('course_id', $courseId))
            ->when($this->filter($request, 'skill'), fn ($q, $skill) => $q->where('skill', $skill))
            ->when($this->filter($request, 'status'), fn ($q, $status) => $q->where('status', $status))
            ->when($this->filter($request, 'without_quiz'), fn ($q) => $q->doesntHave('quiz'))
            ->when($this->filter($request, 'search'), fn ($q, $search) => $q->where(
                fn ($q) => $q->where('title_en', 'like', "%{$search}%")->orWhere('title_km', 'like', "%{$search}%")
            ))
            ->orderBy('course_id')
            ->ordered()
            ->paginate($this->perPage($request));

        return $this->paginated(LessonResource::collection($lessons));
    }

    /** Everything the lesson builder needs, with the counts that tick its steps off. */
    public function show(Lesson $lesson): JsonResponse
    {
        $lesson->load(['course.level', 'quiz' => fn ($q) => $q->withCount('questions')])
            ->loadCount(['examples', 'words']);

        return $this->ok(new LessonResource($lesson));
    }

    public function store(LessonRequest $request): JsonResponse
    {
        return $this->created(new LessonResource(Lesson::create($request->validated())));
    }

    public function update(LessonRequest $request, Lesson $lesson): JsonResponse
    {
        $lesson->update($request->validated());

        return $this->ok(new LessonResource($lesson), 'Saved.');
    }

    public function move(MoveRequest $request, Lesson $lesson): JsonResponse
    {
        $request->applyTo($lesson);

        return $this->ok();
    }

    /** Quick Draft ⇄ Published switch from the lesson list. */
    public function status(StatusRequest $request, Lesson $lesson): JsonResponse
    {
        $status = $request->enum('status', PublishStatus::class);

        if ($status === PublishStatus::Published) {
            abort_if($lesson->skill === LessonSkill::Listening && blank($lesson->audio_url), 422, 'Add the audio before you publish a listening lesson.');
            abort_if($lesson->skill === LessonSkill::Writing && blank($lesson->writing_prompt), 422, 'Add the topic before you publish a writing lesson.');
        }

        $lesson->update(['status' => $status->value]);

        return $this->ok(message: $status === PublishStatus::Published ? 'Published.' : 'Moved to draft.');
    }

    public function destroy(Lesson $lesson): JsonResponse
    {
        // Deleting a lesson also deletes the students' work on it (cascade), so a used lesson is kept
        $hasAttempts = QuizAttempt::whereRelation('quiz', 'lesson_id', $lesson->id)->exists();
        abort_if($hasAttempts, 422, 'Students have taken this quiz. Set the lesson to Draft instead of deleting it.');
        $isUsed = $lesson->writingSubmissions()->exists() || $lesson->progress()->exists();
        abort_if($isUsed, 422, 'Students have used this lesson. Set the lesson to Draft instead of deleting it.');

        $lesson->delete();

        return $this->ok(message: 'Deleted.');
    }
}
