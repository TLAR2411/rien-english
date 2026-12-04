<script setup>
import LessonDone from "@/components/learning/student/lesson/LessonDone.vue";
import LessonStepsBar from "@/components/learning/student/lesson/LessonStepsBar.vue";
import LessonView from "@/components/learning/student/LessonView.vue";
import ListeningPlayer from "@/components/learning/student/ListeningPlayer.vue";
import QuizPlayer from "@/components/learning/student/QuizPlayer.vue";
import WordMatch from "@/components/learning/student/WordMatch.vue";
import WritingTask from "@/components/learning/student/WritingTask.vue";
import { useLessonQuiz } from "@/composables/useLessonQuiz";
import { useLessonReader } from "@/composables/useLessonReader";
import { getNextLesson, getQuizResult } from "@/services/site";
import { studentLessonRoute, studentLessonsRoute } from "@/utils/studentRoutes";

/**
 * One lesson in the student system, in 3 steps on one page (no tabs: meta.focus):
 *   1 Learn    — the lesson (Khmer / English switch, examples with sound)
 *   2 Practice — what the lesson has, in this order: matching game (vocabulary),
 *                writing (writing lessons), quiz (a listening lesson shows its audio
 *                above the questions, so the student listens and answers together)
 *   3 Done     — the result and "Next lesson". The lesson is marked done by the API
 *                itself (quiz passed, writing sent, matching game without a quiz);
 *                a lesson with nothing to practise has "Finish lesson".
 * The step is in the address (?step=practice&part=quiz, ?step=done&result=12),
 * so the Back button and a page reload keep the student where they were.
 */
definePage({
  meta: {
    title: "Lesson",
    layout: "student",
    requiresAuth: true,
    focus: true,
  },
});

const route = useRoute();
const router = useRouter();
const { t } = useI18n({ useScope: "global" });

const slug = computed(() => route.params.slug);
const { lesson, notFound, language, hasKhmer, isSaving, markCompleted, applyCompletion } = useLessonReader(slug);

// ---- Practice: what this lesson has ----
const activities = computed(() => {
  const item = lesson.value;
  if (!item) return [];
  return [
    ...(item.skill === "vocabulary" && (item.words?.length ?? 0) >= 3 ? [{ key: "match", title: "Matching game" }] : []),
    ...(item.skill === "writing" ? [{ key: "write", title: "Your writing" }] : []),
    ...(item.quiz ? [{ key: "quiz", title: "Quiz" }] : []),
  ];
});
const hasPractice = computed(() => activities.value.length > 0);

// ---- Where we are (from the address) ----
const step = computed(() => (["practice", "done"].includes(route.query.step) ? route.query.step : "learn"));
const part = computed(() => activities.value.find((item) => item.key === route.query.part) ?? activities.value[0] ?? null);
const partIndex = computed(() => activities.value.indexOf(part.value));
const nextPart = computed(() => activities.value[partIndex.value + 1] ?? null);

const stepTo = (name, query = {}) => ({
  name: "student-lessons-slug",
  params: { slug: slug.value },
  query: name === "learn" ? {} : { step: name, ...query },
});

const steps = computed(() => [
  { key: "learn", title: t("Learn"), state: step.value === "learn" ? "current" : "done", to: stepTo("learn") },
  ...(hasPractice.value
    ? [{
        key: "practice",
        title: t("Practice"),
        state: step.value === "practice" ? "current" : step.value === "done" ? "done" : "todo",
        to: stepTo("practice"),
      }]
    : []),
  { key: "done", title: t("Done"), state: step.value === "done" ? "current" : "todo", to: null },
]);

const barTitle = computed(() =>
  [lesson.value?.title_en, lesson.value?.course?.level?.code].filter(Boolean).join(" · "),
);

// After a practice part: the next part, or the result
const afterPart = (from) =>
  nextPart.value ? stepTo("practice", { part: nextPart.value.key }) : stepTo("done", { from });

// ---- Practice: quiz ----
const lessonQuiz = useLessonQuiz(slug);
const { quiz, notFound: quizMissing, answers, startedAt, isSubmitting, checkEach, checks, checkingId } = lessonQuiz;
// A listening lesson keeps its audio on the quiz screen
const hasQuizAudio = computed(() => lesson.value?.skill === "listening" && Boolean(lesson.value?.audio_url));
watch(
  () => step.value === "practice" && part.value?.key === "quiz" && slug.value,
  (needed) => needed && lessonQuiz.load(),
  { immediate: true },
);
const submitQuiz = async () => {
  const result = await lessonQuiz.submit();
  if (!result) return;
  applyCompletion(result.completion);
  router.replace(stepTo("done", { result: result.id }));
};

// ---- Practice: matching game / writing — the student can go on once done ----
const partDone = ref(false);
watch(() => [step.value, part.value?.key], () => (partDone.value = false));

// ---- Done: celebrate only when the student just finished here (not an old result opened later) ----
const celebrate = ref(false);
watch(step, (now, before) => (celebrate.value = now === "done" && before === "practice"));

// ---- Done: the quiz result ----
const result = ref(null);
watch(
  () => (step.value === "done" ? route.query.result : null),
  async (id) => {
    result.value = null;
    if (!id) return;
    try {
      result.value = await getQuizResult(id);
    } catch {
      result.value = null;
    }
  },
  { immediate: true },
);
const doneActivity = computed(() => (route.query.result ? "quiz" : route.query.from ?? null));
// A quiz not passed yet: the main button is "Try again", not "Next lesson"
const needsRetry = computed(() => Boolean(result.value && !result.value.passed));

// ---- Done: the lesson to do next ----
const next = ref(null);
const isNextLoaded = ref(false);
watch(
  () => (step.value === "done" && lesson.value ? slug.value : null),
  async (current) => {
    next.value = null;
    isNextLoaded.value = false;
    if (!current) return;
    try {
      next.value = (await getNextLesson(current)).next_lesson;
    } catch {
      next.value = null;
    } finally {
      isNextLoaded.value = true;
    }
  },
  { immediate: true },
);

// A lesson with nothing to practise: "Finish lesson" marks it done and shows Done
const finishLesson = async () => {
  if (!lesson.value.completed_at) await markCompleted();
  router.push(stepTo("done"));
};
</script>

<template>
  <section class="lesson-steps">
    <template v-if="lesson">
      <LessonStepsBar
        v-model:language="language"
        :title="barTitle"
        :steps="steps"
        :close-to="studentLessonsRoute()"
        :show-language="step === 'learn' && hasKhmer"
      />

      <!-- 1. Learn -->
      <LessonView
        v-if="step === 'learn'"
        :lesson="lesson"
        :language="language"
        :fit-screen="false"
        :show-transcript="lesson.quiz_taken"
        reportable
        savable
      >
        <div class="lesson-next">
          <RouterLink v-if="hasPractice" :to="stepTo('practice')" class="site-btn lesson-next__btn">
            {{ $t("Next: Practice") }}
            <VIcon icon="tabler-arrow-right" size="20" />
          </RouterLink>
          <button v-else type="button" class="site-btn lesson-next__btn" :disabled="isSaving" @click="finishLesson">
            {{ $t("Finish lesson") }}
            <VIcon icon="tabler-check" size="20" />
          </button>
        </div>
      </LessonView>

      <!-- 2. Practice -->
      <div v-else-if="step === 'practice' && part" class="lesson-practice">
        <p v-if="activities.length > 1" class="lesson-practice__part">
          {{ $t("{n} of {total}", { n: partIndex + 1, total: activities.length }) }} · {{ $t(part.title) }}
        </p>

        <template v-if="part.key === 'quiz'">
          <QuizPlayer
            v-if="quiz"
            v-model:answers="answers"
            :quiz="quiz"
            :started-at="startedAt"
            :submitting="isSubmitting"
            :check-each="checkEach"
            :checks="checks"
            :checking-id="checkingId"
            reportable
            @submit="submitQuiz"
            @check="lessonQuiz.check"
          >
            <!-- Listening lesson: listen and answer at the same time -->
            <template v-if="hasQuizAudio" #top>
              <ListeningPlayer :src="lesson.audio_url" :title="$t('Listen and answer')" />
            </template>
          </QuizPlayer>
          <p v-else-if="quizMissing" class="lesson-practice__empty">
            {{ $t("This lesson has no quiz yet, or it is not published.") }}
          </p>
          <VProgressLinear v-else indeterminate color="primary" />
        </template>

        <template v-else>
          <WordMatch
            v-if="part.key === 'match'"
            :lesson="lesson"
            :khmer="language === 'km'"
            @checked="(checked) => { partDone = true; applyCompletion(checked?.completion); }"
          />
          <WritingTask
            v-else-if="part.key === 'write'"
            :lesson="lesson"
            @written="partDone = true"
            @sent="(sent) => applyCompletion(sent?.completion)"
          />

          <div v-if="partDone" class="lesson-next">
            <RouterLink :to="afterPart(part.key)" class="site-btn lesson-next__btn">
              {{ nextPart ? $t("Next: {name}", { name: $t(nextPart.title) }) : $t("See my result") }}
              <VIcon icon="tabler-arrow-right" size="20" />
            </RouterLink>
          </div>
        </template>
      </div>

      <!-- 3. Done -->
      <LessonDone
        v-else-if="step === 'done'"
        :lesson="lesson"
        :result="result"
        :activity="doneActivity"
        :retry-to="needsRetry ? null : stepTo('practice', { part: 'quiz' })"
        :celebrate="celebrate"
      >
        <p v-if="lesson.completed_at" class="lesson-completed">
          <VIcon icon="tabler-circle-check-filled" size="20" />
          {{ $t("Saved to your progress.") }}
        </p>
        <template #actions>
          <RouterLink v-if="needsRetry" :to="stepTo('practice', { part: 'quiz' })" class="site-btn lesson-next__btn">
            <VIcon icon="tabler-refresh" size="20" />
            {{ $t("Try again") }}
          </RouterLink>
          <RouterLink v-else-if="next" :to="studentLessonRoute(next.slug)" class="site-btn lesson-next__btn lesson-next__btn--two-lines">
            <span class="lesson-next__main">
              {{ $t("Next lesson") }}
              <VIcon icon="tabler-arrow-right" size="20" />
            </span>
            <span class="lesson-next__sub">{{ next.title_en }}</span>
          </RouterLink>
          <RouterLink v-else-if="isNextLoaded" :to="studentLessonsRoute()" class="site-btn lesson-next__btn">
            {{ $t("Back to all lessons") }}
          </RouterLink>
          <RouterLink v-if="needsRetry" :to="stepTo('learn')" class="site-link">{{ $t("Read the lesson again") }}</RouterLink>
        </template>
      </LessonDone>
    </template>

    <div v-else-if="notFound" class="lesson-missing">
      <h1 class="site-h2">{{ $t("Lesson not found") }}</h1>
      <p class="site-lead">{{ $t("This lesson does not exist or is not published yet.") }}</p>
      <RouterLink :to="studentLessonsRoute()" class="site-btn">{{ $t("See all lessons") }}</RouterLink>
    </div>

    <VProgressLinear v-else indeterminate color="primary" />
  </section>
</template>

<style lang="scss" scoped>
.lesson-next {
  display: flex;
  justify-content: center;
  padding-block: 8px 24px;
}

.lesson-next__btn {
  width: 100%;
  max-width: 420px;
  min-height: 52px;
}

.lesson-practice {
  max-width: 760px;
  margin-inline: auto;
}

.lesson-practice__part {
  margin-block-end: 16px !important;
  color: var(--brand-grey);
  font-size: 14px;
  font-weight: 600;
}

.lesson-practice__empty {
  padding-block: 40px;
  color: var(--brand-grey);
  text-align: center;
}

.lesson-next__btn--two-lines {
  flex-direction: column;
  gap: 0;
  min-height: 60px;
  border-radius: 16px;
}

.lesson-next__main {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.lesson-next__sub {
  max-width: 100%;
  overflow: hidden;
  color: rgba(255, 255, 255, 0.85);
  font-size: 13px;
  font-weight: 500;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.lesson-completed {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: #15803d;
  font-weight: 500;
}

.lesson-missing {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 16px;
  padding-block: 48px;
  text-align: center;
}
</style>
