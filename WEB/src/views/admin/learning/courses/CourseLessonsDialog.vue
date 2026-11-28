<script setup>
import { useI18n } from "vue-i18n";
import { api } from "@/utils/api";
import hasPermission from "@/utils/hasPermission";
import { SKILLS, findOption } from "@/constants/learning";
import { lessonPreviewRoute } from "@/utils/lessonRoutes";
import AppDialog from "@/components/AppDialog.vue";
import AppStatTile from "@/components/AppStatTile.vue";
import StatusChip from "@/components/learning/StatusChip.vue";

/**
 * "View" on the course list: the course at a glance — how many lessons it has
 * (published / draft) and the lessons in their order. A lesson opens its
 * preview or the lesson builder; "Add a lesson" starts one in this course.
 */
const props = defineProps({
  isDialogVisible: { type: Boolean, required: true },
  course: { type: Object, default: () => ({}) },
});
const emit = defineEmits(["update:isDialogVisible"]);

// The API lists at most this many rows per request
const LIMIT = 100;

const { t } = useI18n();
const router = useRouter();
const canEdit = hasPermission("edit-lessons");
const canAdd = hasPermission("add-lessons");

const lessons = ref([]);
const total = ref(0);
const isLoading = ref(false);

const load = async () => {
  isLoading.value = true;
  lessons.value = [];
  try {
    const res = await api.get("admin/lessons", {
      params: { limit: LIMIT, filter: { course_id: props.course.id } },
    });
    lessons.value = res.data.data.data;
    total.value = res.data.data.meta?.total ?? lessons.value.length;
  } finally {
    isLoading.value = false;
  }
};

watch(
  () => props.isDialogVisible,
  (open) => open && props.course?.id && load(),
);

const publishedCount = computed(() => lessons.value.filter((lesson) => lesson.status === "published").length);
const draftCount = computed(() => lessons.value.length - publishedCount.value);
const publishedShare = computed(() => (lessons.value.length ? publishedCount.value / lessons.value.length : 0));

const skill = (value) => findOption(SKILLS, value);

const close = () => emit("update:isDialogVisible", false);
const go = (route) => {
  close();
  router.push(route);
};
const openPreview = (lesson) => go(lessonPreviewRoute(lesson.id));
const openBuilder = (lesson) => go({ name: "admin-lessons-id", params: { id: lesson.id } });
const openLesson = (lesson) => (canEdit ? openBuilder(lesson) : openPreview(lesson));
const addLesson = () => go({ name: "admin-lessons-create", query: { course_id: props.course.id } });
</script>

<template>
  <AppDialog
    title="Course lessons"
    title-icon="tabler-list-details"
    :is-dialog-visible="isDialogVisible"
    :width="720"
    full-height
    :is-footer="canAdd"
    @update:is-dialog-visible="(v) => emit('update:isDialogVisible', v)"
  >
    <!-- Course: level, titles, status -->
    <div class="d-flex align-start gap-3 mb-4">
      <VAvatar color="primary" variant="tonal" rounded="lg" size="48" class="font-weight-bold">
        {{ course.level?.code }}
      </VAvatar>
      <div class="flex-grow-1 overflow-hidden">
        <h3 class="text-h5 text-high-emphasis course-title">{{ course.title }}</h3>
        <p v-if="course.title_km" class="text-body-1 text-medium-emphasis mb-0 course-title">
          {{ course.title_km }}
        </p>
      </div>
      <StatusChip v-if="course.status" :status="course.status" />
    </div>

    <!-- How many lessons -->
    <VRow dense class="mb-4">
      <VCol cols="4">
        <AppStatTile title="Lessons" :value="total" icon="tabler-notebook" :loading="isLoading" dense />
      </VCol>
      <VCol cols="4">
        <AppStatTile
          title="Published"
          :value="publishedCount"
          icon="tabler-world"
          color="success"
          :progress="isLoading ? null : publishedShare"
          :loading="isLoading"
          dense
        />
      </VCol>
      <VCol cols="4">
        <AppStatTile title="Draft" :value="draftCount" icon="tabler-pencil" color="warning" :loading="isLoading" dense />
      </VCol>
    </VRow>

    <!-- The lessons, in their order -->
    <div v-if="isLoading" class="lesson-rows">
      <VSkeletonLoader v-for="n in 3" :key="n" type="list-item-avatar-two-line" />
    </div>

    <div v-else-if="!lessons.length" class="empty text-center pa-8">
      <VAvatar color="secondary" variant="tonal" rounded="lg" size="56" class="mb-3">
        <VIcon icon="tabler-notebook-off" size="28" />
      </VAvatar>
      <p class="text-body-1 font-weight-medium text-high-emphasis mb-1">{{ t("No lessons yet") }}</p>
      <p class="text-body-2 text-medium-emphasis mb-0">{{ t("Add the first lesson to this course.") }}</p>
    </div>

    <div v-else class="lesson-rows">
      <div
        v-for="(lesson, index) in lessons"
        :key="lesson.id"
        class="lesson-row"
        role="button"
        tabindex="0"
        @click="openLesson(lesson)"
        @keydown.enter="openLesson(lesson)"
      >
        <span class="lesson-row__number text-disabled">{{ index + 1 }}</span>
        <VAvatar color="primary" variant="tonal" rounded="lg" size="36">
          <VIcon :icon="skill(lesson.skill)?.icon ?? 'tabler-notebook'" size="20" />
        </VAvatar>

        <div class="flex-grow-1 overflow-hidden">
          <div class="text-body-1 font-weight-medium text-high-emphasis text-truncate">{{ lesson.title_en }}</div>
          <div class="text-body-2 text-medium-emphasis text-truncate">
            {{ t(skill(lesson.skill)?.title ?? lesson.skill) }}
            <template v-if="lesson.title_km"> · {{ lesson.title_km }}</template>
          </div>
        </div>

        <StatusChip :status="lesson.status" class="flex-shrink-0" />
        <div class="d-flex flex-shrink-0" @click.stop>
          <IconBtn size="small" :aria-label="t('Preview')" @click="openPreview(lesson)">
            <VIcon icon="tabler-eye" size="20" />
            <VTooltip activator="parent">{{ t("Preview") }}</VTooltip>
          </IconBtn>
          <IconBtn v-if="canEdit" size="small" :aria-label="t('Edit')" @click="openBuilder(lesson)">
            <VIcon icon="tabler-pencil" size="20" />
            <VTooltip activator="parent">{{ t("Edit") }}</VTooltip>
          </IconBtn>
        </div>
      </div>
    </div>

    <p v-if="total > lessons.length" class="text-body-2 text-medium-emphasis text-center mt-3 mb-0">
      {{ t("Showing the first {n} lessons.", { n: lessons.length }) }}
    </p>

    <template #footer>
      <VBtn color="primary" class="w-100" prepend-icon="tabler-plus" @click="addLesson">
        {{ t("Add a lesson") }}
      </VBtn>
    </template>
  </AppDialog>
</template>

<style lang="scss" scoped>
.course-title {
  overflow-wrap: anywhere;
}

.lesson-rows,
.empty {
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  border-radius: 10px;
}

.lesson-rows {
  overflow: hidden;
}

.lesson-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 8px 10px 12px;
  cursor: pointer;
  transition: background-color 0.15s ease;

  & + & {
    border-block-start: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  }

  &:hover,
  &:focus-visible {
    background: rgba(var(--v-theme-on-surface), 0.04);
    outline: none;
  }
}

.lesson-row__number {
  flex: 0 0 auto;
  min-inline-size: 1.25rem;
  font-variant-numeric: tabular-nums;
  text-align: end;
}

/* Phone: the status chip and buttons need the room; drop the order number */
@media (max-width: 599.98px) {
  .lesson-row {
    gap: 10px;
  }

  .lesson-row__number {
    display: none;
  }
}
</style>
