<script setup>
import { getAchievements } from "@/services/site";
import { formatLearningDate } from "@/utils/learningDate";
import { certificateRoute } from "@/utils/studentRoutes";

/**
 * My achievements (T39): daily streak (with the last 7 days), lesson badges,
 * and progress to each level certificate (open / print it when earned).
 */
definePage({
  meta: {
    title: "Achievements",
    layout: "student",
    requiresAuth: true,
  },
});

const { locale } = useI18n({ useScope: "global" });

const data = ref(null);
const isLoading = ref(true);

onMounted(async () => {
  try {
    data.value = await getAchievements();
  } finally {
    isLoading.value = false;
  }
});

const streak = computed(() => data.value?.streak ?? { current: 0, best: 0, week: [] });
const badges = computed(() => data.value?.badges ?? []);
const levels = computed(() => data.value?.levels ?? []);

// Short day name under each of the last 7 days (Mon, Tue … / ច, អ …)
const dayName = (date) =>
  new Intl.DateTimeFormat(locale.value === "km" ? "km-KH" : "en-GB", { weekday: "short" }).format(new Date(`${date}T12:00:00`));
const date = (value) => formatLearningDate(value, locale.value);
const levelName = (level) => (locale.value === "km" && level.name_km) || level.name;
const percent = (row) => (row.total ? Math.round((row.done / row.total) * 100) : 0);
</script>

<template>
  <section>
    <header class="mb-6">
      <h1 class="text-h4 font-weight-bold">{{ $t("Achievements") }}</h1>
      <p class="text-body-1 text-medium-emphasis mb-0">{{ $t("Learn a little every day. Every lesson counts.") }}</p>
    </header>

    <VProgressLinear v-if="isLoading" indeterminate color="primary" />

    <VRow v-else-if="data">
      <!-- Streak -->
      <VCol cols="12" md="5">
        <VCard class="h-100">
          <VCardText>
            <p class="text-overline text-medium-emphasis mb-2">{{ $t("Day streak") }}</p>
            <div class="d-flex align-center gap-3 mb-1">
              <VIcon icon="tabler-flame" size="40" :color="streak.current ? 'warning' : undefined" :class="{ 'text-disabled': !streak.current }" />
              <span class="streak__count">{{ streak.current }}</span>
              <span class="text-h6 text-medium-emphasis">{{ $t("days") }}</span>
            </div>
            <p class="text-body-2 text-medium-emphasis mb-5">
              {{ streak.today_done ? $t("You learned today. Well done!") : $t("Learn something today to keep it going.") }}
              · {{ $t("Best: {count} days", { count: streak.best }) }}
            </p>

            <ol class="streak__week" :aria-label="$t('The last 7 days')">
              <li v-for="day in streak.week" :key="day.date" :class="{ 'streak__day--on': day.active }">
                <span class="streak__dot">
                  <VIcon v-if="day.active" icon="tabler-check" size="16" />
                </span>
                <span class="text-caption text-medium-emphasis">{{ dayName(day.date) }}</span>
              </li>
            </ol>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Badges -->
      <VCol cols="12" md="7">
        <VCard class="h-100">
          <VCardItem>
            <VCardTitle>{{ $t("Lesson badges") }}</VCardTitle>
            <VCardSubtitle>{{ $t("{count} lessons done", { count: data.lessons_done }) }}</VCardSubtitle>
          </VCardItem>
          <VCardText>
            <ul class="badges">
              <li v-for="badge in badges" :key="badge.lessons" class="badge" :class="{ 'badge--earned': badge.earned }">
                <span class="badge__icon">
                  <VIcon :icon="badge.earned ? 'tabler-medal' : 'tabler-lock'" size="26" />
                </span>
                <span class="badge__count">{{ badge.lessons }}</span>
                <span class="text-caption text-medium-emphasis">
                  {{ badge.earned ? date(badge.earned_at) : $t("{count} lessons", { count: badge.lessons }) }}
                </span>
              </li>
            </ul>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Level certificates -->
      <VCol cols="12">
        <VCard>
          <VCardItem>
            <VCardTitle>{{ $t("Level certificates") }}</VCardTitle>
            <VCardSubtitle>{{ $t("Finish every lesson of a level to get its certificate.") }}</VCardSubtitle>
          </VCardItem>

          <VList v-if="levels.length" class="pt-0">
            <VListItem v-for="row in levels" :key="row.level.id" class="py-3">
              <template #prepend>
                <VChip label :color="row.certificate ? 'success' : 'primary'" class="me-3">{{ row.level.code }}</VChip>
              </template>
              <VListItemTitle class="font-weight-medium">{{ levelName(row.level) }}</VListItemTitle>
              <VListItemSubtitle v-if="row.certificate">
                {{ $t("Certificate since {date}", { date: date(row.certificate.issued_at) }) }}
              </VListItemSubtitle>
              <div v-else class="d-flex align-center gap-3 mt-1">
                <VProgressLinear :model-value="percent(row)" color="primary" height="6" rounded class="certificate__bar" />
                <span class="text-body-2 text-medium-emphasis">{{ row.done }} / {{ row.total }}</span>
              </div>

              <template #append>
                <VBtn
                  v-if="row.certificate"
                  :to="certificateRoute(row.certificate.code)"
                  variant="tonal"
                  color="success"
                  prepend-icon="tabler-certificate"
                >
                  {{ $t("View") }}
                </VBtn>
              </template>
            </VListItem>
          </VList>
          <VCardText v-else class="text-medium-emphasis">{{ $t("No lessons are published yet.") }}</VCardText>
        </VCard>
      </VCol>
    </VRow>
  </section>
</template>

<style lang="scss" scoped>
.streak__count {
  font-size: 48px;
  font-weight: 700;
  line-height: 1;
}

.streak__week {
  display: grid;
  padding: 0;
  gap: 4px;
  grid-template-columns: repeat(7, 1fr);
  list-style: none;

  li {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
  }
}

.streak__dot {
  display: grid;
  border-radius: 50%;
  background: rgba(var(--v-theme-on-surface), 0.08);
  block-size: 32px;
  inline-size: 32px;
  place-items: center;
}

.streak__day--on .streak__dot {
  background: rgb(var(--v-theme-warning));
  color: rgb(var(--v-theme-on-warning));
}

.badges {
  display: grid;
  padding: 0;
  gap: 12px;
  grid-template-columns: repeat(auto-fill, minmax(96px, 1fr));
  list-style: none;
}

.badge {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 12px 8px;
  border: 1px solid rgba(var(--v-theme-on-surface), 0.12);
  border-radius: 12px;
  gap: 2px;
  opacity: 0.6;
  text-align: center;
}

.badge--earned {
  border-color: rgba(var(--v-theme-warning), 0.5);
  background: rgba(var(--v-theme-warning), 0.08);
  opacity: 1;
}

.badge__icon {
  color: rgba(var(--v-theme-on-surface), 0.5);
}

.badge--earned .badge__icon {
  color: rgb(var(--v-theme-warning));
}

.badge__count {
  font-size: 20px;
  font-weight: 700;
}

.certificate__bar {
  max-inline-size: 240px;
}
</style>
