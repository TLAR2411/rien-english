<?php

namespace App\Http\Controllers\Api\Learning\Student;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\Student\SaveWordRequest;
use App\Http\Resources\Learning\Student\SavedWordResource;
use App\Models\Learning\LessonWord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "My words" (T70): lesson words a student saved with ⭐.
 * Only words of lessons students can see are listed.
 */
class SavedWordController extends Controller
{
    use ApiResponses;

    /** All my saved words, newest first, with the lesson each comes from. */
    public function index(Request $request): JsonResponse
    {
        $words = $request->user()->savedWords()->visible()
            ->with('lessonWord.lesson')
            ->latest('id')
            ->get();

        return $this->ok(SavedWordResource::collection($words));
    }

    /** Only the ids of my saved words (lesson word ids) — to show ⭐ on in lessons. */
    public function ids(Request $request): JsonResponse
    {
        return $this->ok($request->user()->savedWords()->visible()->pluck('lesson_word_id'));
    }

    /** Save a word (saving it again changes nothing). */
    public function store(SaveWordRequest $request): JsonResponse
    {
        $saved = $request->user()->savedWords()->firstOrCreate(['lesson_word_id' => $request->word()->id]);

        return $this->ok(new SavedWordResource($saved->load('lessonWord.lesson')), code: 201);
    }

    /** Remove a word from My words (a word that is not saved: nothing happens). */
    public function destroy(Request $request, LessonWord $word): JsonResponse
    {
        $request->user()->savedWords()->where('lesson_word_id', $word->id)->delete();

        return $this->ok(['id' => $word->id]);
    }
}
