<script setup>
import PlacementResult from "@/components/learning/student/PlacementResult.vue";
import QuizPlayer from "@/components/learning/student/QuizPlayer.vue";
import { useQuizDraft } from "@/composables/useQuizDraft";
import { getPlacementTest, submitPlacementTest } from "@/services/site";
import { useAuthStore } from "@/stores/authStore";
import { toAnswerList } from "@/utils/quiz";
import { studentDashboardRoute } from "@/utils/studentRoutes";

/**
 * Placement test (T38): 20 mixed questions A1 → B1, graded by the API.
 * The suggested level is saved as the student's level (the level in the top bar).
 * New students come here right after sign-up; they can skip it.
 * Steps: intro → test → result (a student who took it before sees the last result first).
 */
definePage({
  meta: {
    title: "Placement test",
    layout: "default",
    requiresAuth: true,
  },
});

const { t } = useI18n();
const router = useRouter();
const auth = useAuthStore();

const test = ref(null);
const notFound = ref(false);
const step = ref("intro"); // intro | test | result
const result = ref(null);
const answers = ref({});
const startedAt = ref(null);
const isSubmitting = ref(false);

const draft = useQuizDraft("placement");

// QuizPlayer shows a quiz: here it has no pass score and no time limit
const quiz = computed(() => ({
  title: t("Placement test"),
  questions: test.value?.questions ?? [],
}));

onMounted(async () => {
  try {
    test.value = await getPlacementTest();
    result.value = test.value.result;
    const saved = draft.read();
    if (saved) {
      answers.value = saved.answers;
      startedAt.value = saved.started_at;
      step.value = "test"; // came back in the middle of the test
    } else if (result.value) {
      step.value = "result";
    }
  } catch {
    notFound.value = true;
  }
});

watch(answers, (value) => step.value === "test" && draft.write(value, startedAt.value), { deep: true });

const start = () => {
  answers.value = {};
  startedAt.value = new Date().toISOString();
  step.value = "test";
  window.scrollTo({ top: 0 });
};

const submit = async () => {
  if (isSubmitting.value) return;
  isSubmitting.value = true;
  try {
    result.value = await submitPlacementTest({ answers: toAnswerList(answers.value, quiz.value.questions) });
    draft.clear();
    // The top bar and the dashboard follow the new level
    auth.user = { ...auth.user, level_id: result.value.level?.id ?? null };
    step.value = "result";
    window.scrollTo({ top: 0 });
  } finally {
    isSubmitting.value = false;
  }
};

const goToDashboard = () => router.push(studentDashboardRoute());
</script>

<template>
  <section>
    <!-- Intro -->
    <VCard v-if="test && step === 'intro'" class="placement-intro">
      <VCardText class="text-center pa-6 pa-sm-8">
        <VAvatar color="primary" variant="tonal" size="64" class="mb-4">
          <VIcon icon="tabler-target-arrow" size="32" />
        </VAvatar>
        <h1 class="text-h4 font-weight-bold mb-2">{{ $t("Find your level") }}</h1>
        <p class="text-body-1 text-medium-emphasis mb-6">
          {{ $t("Answer {count} short questions, from easy to harder. Your result sets the level your lessons start at.", { count: quiz.questions.length }) }}
        </p>

        <ul class="placement-intro__points text-body-1 mb-8">
          <li><VIcon icon="tabler-clock" size="20" /> {{ $t("About 10 minutes, no time limit") }}</li>
          <li><VIcon icon="tabler-mood-smile" size="20" /> {{ $t("Not sure? Skip the question — that is fine") }}</li>
          <li><VIcon icon="tabler-refresh" size="20" /> {{ $t("You can take it again later") }}</li>
        </ul>

        <div class="d-flex flex-wrap justify-center gap-3">
          <VBtn size="large" append-icon="tabler-arrow-right" @click="start">{{ $t("Start the test") }}</VBtn>
          <VBtn size="large" variant="text" @click="goToDashboard">{{ $t("Skip for now") }}</VBtn>
        </div>
      </VCardText>
    </VCard>

    <!-- Test -->
    <QuizPlayer
      v-else-if="test && step === 'test'"
      v-model:answers="answers"
      :quiz="quiz"
      :started-at="startedAt"
      :close-to="studentDashboardRoute()"
      :submitting="isSubmitting"
      @submit="submit"
    />

    <!-- Result -->
    <PlacementResult
      v-else-if="result && step === 'result'"
      :result="result"
      @start="goToDashboard"
      @retake="start"
    />

    <VCard v-else-if="notFound">
      <VCardText class="text-center py-10">
        <h1 class="text-h5 font-weight-bold mb-2">{{ $t("The placement test is not ready yet") }}</h1>
        <p class="text-body-1 text-medium-emphasis mb-6">{{ $t("You can start with any lesson and choose your level in the top bar.") }}</p>
        <VBtn :to="studentDashboardRoute()">{{ $t("Go to my dashboard") }}</VBtn>
      </VCardText>
    </VCard>

    <VProgressLinear v-else indeterminate color="primary" />
  </section>
</template>

<style lang="scss" scoped>
.placement-intro {
  max-inline-size: 560px;
  margin-inline: auto;
}

.placement-intro__points {
  display: inline-flex;
  flex-direction: column;
  padding: 0;
  gap: 10px;
  list-style: none;
  text-align: start;

  li {
    display: flex;
    align-items: center;
    gap: 10px;
  }
}
</style>
