<script setup>
import { SKILLS, findOption } from "@/constants/learning";
import { lessonRoute } from "@/utils/siteRoutes";

/** A lesson in a public list. `lesson` is the API's LessonCardResource. */
const props = defineProps({
  lesson: { type: Object, required: true },
});

const skill = computed(() => findOption(SKILLS, props.lesson.skill));

// English mode shows no Khmer lesson title; Khmer mode shows both
const { locale } = useI18n({ useScope: "global" });
const isKhmer = computed(() => locale.value === "km");
</script>

<template>
  <RouterLink :to="lessonRoute(lesson.slug)" class="lesson-card skill-tone" :class="`skill-tone--${lesson.skill}`">
    <div class="lesson-card__top">
      <span class="skill-icon">
        <VIcon :icon="skill?.icon ?? 'tabler-book'" size="20" />
      </span>
      <span class="lesson-card__skill">
        <span class="lesson-card__skill-name">{{ $t(skill?.title ?? lesson.skill) }}</span>
        <span v-if="skill?.title_km && !isKhmer" class="lesson-card__skill-km site-km">{{ skill.title_km }}</span>
      </span>
      <span v-if="lesson.level" class="lesson-card__level">{{ lesson.level.code }}</span>
    </div>

    <div class="lesson-card__body">
      <h3 class="lesson-card__title">{{ lesson.title_en }}</h3>
      <p v-if="isKhmer && lesson.title_km" class="lesson-card__title-km site-km">{{ lesson.title_km }}</p>
      <p v-if="lesson.summary" class="lesson-card__summary">{{ lesson.summary }}</p>
    </div>

    <div class="lesson-card__foot">
      <!-- completed_at: only sent for a logged-in student who finished the lesson -->
      <span v-if="lesson.completed_at" class="lesson-card__note lesson-card__note--done">
        <VIcon icon="tabler-circle-check-filled" size="16" />
        {{ $t("Done") }}
      </span>
      <span v-else-if="lesson.has_quiz" class="lesson-card__note">
        <VIcon icon="tabler-checkbox" size="16" />
        {{ $t("Quiz included") }}
      </span>
      <span class="lesson-card__more">
        {{ $t("Read lesson") }}
        <VIcon icon="tabler-arrow-right" size="16" />
      </span>
    </div>
  </RouterLink>
</template>

<style lang="scss" scoped>
.lesson-card {
  display: flex;
  flex-direction: column;
  height: 100%;
  padding: 20px 22px 0;
  border: 1px solid var(--brand-line);
  border-radius: var(--brand-radius);
  background: #fff;
  text-decoration: none;
  transition: border-color 0.15s, box-shadow 0.15s, transform 0.15s;

  &:hover {
    border-color: var(--brand-blue);
    box-shadow: 0 10px 24px -16px rgba(29, 29, 31, 0.35);
    transform: translateY(-2px);
  }

  @media (prefers-reduced-motion: reduce) {
    &:hover {
      transform: none;
    }
  }
}

.lesson-card__top {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-block-end: 14px;
}

.lesson-card__skill {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  min-width: 0;
  line-height: 1.3;
}

.lesson-card__skill-name {
  color: var(--skill);
  font-size: 13px;
  font-weight: 600;
}

.lesson-card__skill-km {
  color: var(--brand-grey);
  font-size: 12px;
  line-height: 1.4;
}

.lesson-card__level {
  flex: 0 0 auto;
  padding: 2px 9px;
  border-radius: 999px;
  background: var(--brand-bg-alt);
  color: var(--brand-ink);
  font-size: 12px;
  font-weight: 600;
}

.lesson-card__body {
  flex: 1 1 auto;
  padding-block-end: 18px;
}

.lesson-card__title {
  font-size: 19px;
  font-weight: 700;
  line-height: 1.3;
  letter-spacing: -0.01em;
}

.lesson-card__title-km {
  margin-block-start: 2px;
  color: var(--brand-grey);
  font-size: 15px;
  line-height: 1.5;
}

.lesson-card__summary {
  display: -webkit-box;
  overflow: hidden;
  margin-block-start: 8px;
  color: var(--brand-grey);
  font-size: 15px;
  line-height: 1.55;
  -webkit-box-orient: vertical;
  -webkit-line-clamp: 3;
}

.lesson-card__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding-block: 14px;
  border-block-start: 1px solid var(--brand-line);
}

.lesson-card__note {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--brand-grey);
  font-size: 13px;

  &--done {
    color: var(--brand-green);
    font-weight: 600;
  }
}

.lesson-card__more {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  margin-inline-start: auto;
  color: var(--brand-blue);
  font-size: 15px;
  font-weight: 600;
}
</style>
