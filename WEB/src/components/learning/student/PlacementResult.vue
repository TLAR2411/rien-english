<script setup>
import { formatLearningDate } from "@/utils/learningDate";

/**
 * Placement test result: the suggested starting level (already saved as the
 * student's level) and how many questions were right per tested level.
 * `result` = API PlacementResultResource.
 */
const props = defineProps({
  result: { type: Object, required: true },
});

defineEmits(["retake", "start"]);

const { locale } = useI18n({ useScope: "global" });

const level = computed(() => props.result.level);
const levelName = computed(() =>
  locale.value === "km" && level.value?.name_km ? level.value.name_km : level.value?.name,
);
const date = computed(() => formatLearningDate(props.result.taken_at, locale.value));
</script>

<template>
  <VCard class="placement-result">
    <VCardText class="pa-6 pa-sm-8">
      <div class="text-center">
        <p class="text-overline text-medium-emphasis mb-2">{{ $t("Your starting level") }}</p>
        <p class="placement-result__code">{{ level?.code ?? "—" }}</p>
        <p v-if="levelName" class="text-h6 font-weight-medium mb-2">{{ levelName }}</p>
        <p class="text-body-1 text-medium-emphasis mb-0">
          {{ $t("{right} of {total} questions right", { right: result.score, total: result.total }) }}
          <template v-if="date"> · {{ date }}</template>
        </p>
        <p class="text-body-2 text-medium-emphasis mt-2 mb-0">
          {{ $t("Your lessons now start at this level. You can change it any time in the top bar.") }}
        </p>
      </div>

      <!-- Right answers per tested level -->
      <VList class="placement-result__levels mt-6" density="comfortable">
        <VListItem v-for="row in result.levels" :key="row.code" class="px-0">
          <template #prepend>
            <VChip size="small" label :color="row.passed ? 'success' : undefined" class="me-3">
              {{ row.code }}
            </VChip>
          </template>
          <VProgressLinear
            :model-value="row.percent"
            :color="row.passed ? 'success' : 'primary'"
            height="8"
            rounded
          />
          <template #append>
            <span class="text-body-2 text-medium-emphasis ms-3 placement-result__count">
              {{ row.correct }} / {{ row.total }}
            </span>
          </template>
        </VListItem>
      </VList>

      <div class="d-flex flex-wrap justify-center gap-3 mt-6">
        <VBtn append-icon="tabler-arrow-right" @click="$emit('start')">{{ $t("Start learning") }}</VBtn>
        <VBtn variant="outlined" prepend-icon="tabler-refresh" @click="$emit('retake')">
          {{ $t("Take the test again") }}
        </VBtn>
      </div>
    </VCardText>
  </VCard>
</template>

<style lang="scss" scoped>
.placement-result {
  max-inline-size: 560px;
  margin-inline: auto;
}

.placement-result__code {
  margin-block-end: 4px;
  color: rgb(var(--v-theme-primary));
  font-size: 56px;
  font-weight: 700;
  line-height: 1.1;
}

.placement-result__levels {
  background: transparent;
}

.placement-result__count {
  min-inline-size: 44px;
  text-align: end;
}
</style>
