<?php

namespace App\Http\Controllers\Api\Learning\Admin;

use App\Http\Requests\Learning\GameTopicRequest;
use App\Http\Requests\Learning\MoveRequest;
use App\Http\Resources\Learning\GameTopicResource;
use App\Models\Learning\GameTopic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Admin → Game topics (T84): Typing Fight topics, their words, paragraphs (T86) and questions (T87) (admin + teacher). */
class GameTopicController extends AdminController
{
    public const PERMISSION_GROUP = 'game-topics';

    /** What a topic is made of (loaded and counted for the list and after saving). */
    private const PARTS = ['words', 'paragraphs', 'questions'];

    public function index(Request $request): JsonResponse
    {
        $topics = GameTopic::query()
            ->withCount(self::PARTS)
            ->with(self::PARTS)
            ->when($this->filter($request, 'search'), fn ($q, $search) => $q->where(
                fn ($q) => $q->where('name_en', 'like', "%{$search}%")->orWhere('name_km', 'like', "%{$search}%")
            ))
            ->ordered()
            ->paginate($this->perPage($request));

        return $this->paginated(GameTopicResource::collection($topics));
    }

    /** Every topic, for select boxes. */
    public function all(): JsonResponse
    {
        return $this->ok(GameTopicResource::collection(GameTopic::ordered()->withCount('words')->get()));
    }

    public function store(GameTopicRequest $request): JsonResponse
    {
        $topic = DB::transaction(function () use ($request) {
            $topic = GameTopic::create($request->topic());
            $topic->replaceWords($request->words());
            $topic->replaceParagraphs($request->paragraphs());
            $topic->replaceQuestions($request->questions());

            return $topic;
        });

        return $this->created(new GameTopicResource($topic->load(self::PARTS)->loadCount(self::PARTS)));
    }

    public function update(GameTopicRequest $request, GameTopic $gameTopic): JsonResponse
    {
        DB::transaction(function () use ($request, $gameTopic) {
            $gameTopic->update($request->topic());
            $gameTopic->replaceWords($request->words());
            $gameTopic->replaceParagraphs($request->paragraphs());
            $gameTopic->replaceQuestions($request->questions());
        });

        return $this->ok(new GameTopicResource($gameTopic->load(self::PARTS)->loadCount(self::PARTS)), 'Saved.');
    }

    public function move(MoveRequest $request, GameTopic $gameTopic): JsonResponse
    {
        $request->applyTo($gameTopic);

        return $this->ok();
    }

    public function destroy(GameTopic $gameTopic): JsonResponse
    {
        $gameTopic->delete();

        return $this->ok(message: 'Deleted.');
    }
}
