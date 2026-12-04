<?php

namespace App\Http\Controllers\Api\Learning\Admin;

use App\Http\Requests\Learning\MoveRequest;
use App\Http\Requests\Learning\SpeakingSentenceRequest;
use App\Http\Resources\Learning\SpeakingSentenceResource;
use App\Models\Learning\SpeakingSentence;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin → Speaking (T97): the sentences students practise saying, by level (admin + teacher). */
class SpeakingSentenceController extends AdminController
{
    public const PERMISSION_GROUP = 'speaking';

    public function index(Request $request): JsonResponse
    {
        $sentences = SpeakingSentence::query()
            ->select('speaking_sentences.*')
            ->with('level:id,code,name')
            ->withCount('attempts')
            ->withAvg('attempts', 'score')
            ->when($this->filter($request, 'level_id'), fn ($q, $level) => $q->where('level_id', $level))
            ->when($this->filter($request, 'search'), fn ($q, $search) => $q->where(
                fn ($q) => $q->where('text', 'like', "%{$search}%")->orWhere('meaning_km', 'like', "%{$search}%")
            ))
            ->leftJoin('levels', 'levels.id', '=', 'speaking_sentences.level_id')
            ->orderBy('levels.sort_order')
            ->orderBy('speaking_sentences.sort_order')
            ->orderBy('speaking_sentences.id')
            ->paginate($this->perPage($request));

        return $this->paginated(SpeakingSentenceResource::collection($sentences));
    }

    public function store(SpeakingSentenceRequest $request): JsonResponse
    {
        $sentence = SpeakingSentence::create($request->validated());

        return $this->created(new SpeakingSentenceResource($sentence->load('level:id,code,name')));
    }

    public function update(SpeakingSentenceRequest $request, SpeakingSentence $speakingSentence): JsonResponse
    {
        $levelChanged = (int) $request->validated('level_id') !== (int) $speakingSentence->level_id;
        $speakingSentence->fill($request->validated());
        if ($levelChanged) {
            // A new level: the sentence goes to the end of that level's list
            $speakingSentence->sort_order = $speakingSentence->sortSiblings()->max('sort_order') + 1;
        }
        $speakingSentence->save();

        return $this->ok(new SpeakingSentenceResource($speakingSentence->load('level:id,code,name')), 'Saved.');
    }

    public function move(MoveRequest $request, SpeakingSentence $speakingSentence): JsonResponse
    {
        $request->applyTo($speakingSentence);

        return $this->ok();
    }

    /** Also deletes the students' scores for this sentence. */
    public function destroy(SpeakingSentence $speakingSentence): JsonResponse
    {
        $speakingSentence->delete();

        return $this->ok(message: 'Deleted.');
    }
}
