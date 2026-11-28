<script setup>
import { useI18n } from "vue-i18n";
import { requiredValidator } from "@/@core/utils/validators";
import { SKILLS } from "@/constants/learning";
import { SKILL_HINTS, builderParts } from "@/constants/lessonBuilder";
import { LESSON_GUIDES } from "@/constants/lessonTemplates";
import { useCrud } from "@/composables/useCrud";
import { getCourses } from "@/services/dataService";

/**
 * Start a new lesson (step 0 of the lesson builder): 3 quick choices —
 * the kind of lesson, the level (course) and the title. "Start building"
 * saves it as a draft at once and opens the builder, so nothing is locked.
 * The web address (slug) is made from the title by the API. The lesson text starts
 * with the skill's template sections in English and Khmer, so the teacher only
 * replaces the starting text.
 */
const { t } = useI18n();
const router = useRouter();
const route = useRoute();

// "Add a lesson" from a course's View dialog opens this page with ?course_id=
const form = ref({ skill: "grammar", course_id: Number(route.query.course_id) || null, title_en: "", title_km: "" });
const courses = ref([]);
const { isSaving, save } = useCrud("admin/lessons");

onMounted(async () => {
  courses.value = await getCourses();
});

const courseTitle = (course) => `${course.level?.code ?? ""} · ${course.title}`;

// Icon cards for the lesson kind (AppTowRadioIcon)
const skillCards = SKILLS.map((skill) => ({ value: skill.value, title: skill.title, icon: { icon: skill.icon, size: 26 } }));
const parts = computed(() => builderParts(form.value.skill));

const onSubmit = async (validation) => {
  const { valid } = (await validation) || { valid: true };
  if (!valid) return;

  const guide = LESSON_GUIDES[form.value.skill];
  const lesson = await save({ ...form.value, content: guide?.en ?? null, content_km: guide?.km ?? null, status: "draft" });
  if (lesson) router.replace({ name: "admin-lessons-id", params: { id: lesson.id } });
};
</script>

<template>
  <AppCard
    title="New Lesson"
    title-icon="tabler-notebook"
    is-submit
    submit-text="Start building"
    submit-icon="tabler-arrow-right"
    :loading="isSaving"
    @on-submit="onSubmit"
  >
    <VRow>
      <!-- 1. Kind of lesson -->
      <AppLabel title="1. What kind of lesson?" />
      <VCol cols="12">
        <AppTowRadioIcon
          :selected-radio="form.skill"
          :radio-content="skillCards"
          :grid-column="{ cols: 6, sm: 4, md: true }"
          @update:selected-radio="(skill) => (form.skill = skill)"
        >
          <template #default="{ item }">
            <div class="d-flex flex-column align-center text-center gap-1 py-1">
              <VIcon :icon="item.icon.icon" :size="item.icon.size" />
              <span class="font-weight-medium">{{ t(item.title) }}</span>
              <span class="text-caption text-medium-emphasis">{{ t(SKILL_HINTS[item.value]) }}</span>
            </div>
          </template>
        </AppTowRadioIcon>
      </VCol>

      <!-- The 3 parts of this kind of lesson -->
      <VCol cols="12">
        <div class="start-parts">
          <p class="text-body-2 font-weight-medium text-primary mb-2">
            {{ t("This lesson has 3 parts") }}
          </p>
          <VRow dense>
            <VCol v-for="(part, index) in parts" :key="part.key" cols="12" sm="4">
              <div class="start-parts__part">
                <span class="font-weight-bold">{{ index + 1 }} · {{ t(part.title) }}</span>
                <span v-for="step in part.steps" :key="step.key" class="text-body-2 text-medium-emphasis">
                  {{ t(step.title) }}<template v-if="step.optional"> ({{ t("optional") }})</template>
                </span>
              </div>
            </VCol>
          </VRow>
        </div>
      </VCol>

      <!-- 2. Level -->
      <AppLabel title="2. Which level?" />
      <VCol cols="12" md="6">
        <AppSelect
          v-model="form.course_id"
          label="Course"
          :items="courses"
          :item-title="courseTitle"
          item-value="id"
          :rules="[requiredValidator]"
        />
      </VCol>

      <!-- 3. Title -->
      <AppLabel title="3. Lesson title" />
      <VCol cols="12" md="6">
        <AppTextField v-model="form.title_en" label="Title English" placeholder="Present Simple" :rules="[requiredValidator]" />
      </VCol>
      <VCol cols="12" md="6">
        <AppTextField v-model="form.title_km" label="Title Khmer" />
      </VCol>

      <VCol cols="12">
        <p class="d-flex align-center gap-1 text-body-2 text-medium-emphasis mb-0">
          <VIcon icon="tabler-info-circle" size="16" />
          {{ t("It is saved as a draft. Students can't see it until you publish it at the end.") }}
        </p>
      </VCol>
    </VRow>
  </AppCard>
</template>

<style lang="scss" scoped>
.start-parts {
  padding: 14px 16px;
  border-radius: 8px;
  background: rgba(var(--v-theme-primary), 0.06);
}

.start-parts__part {
  display: flex;
  flex-direction: column;
  gap: 2px;
  height: 100%;
  padding: 10px 12px;
  border-radius: 6px;
  background: rgb(var(--v-theme-surface));
}
</style>
