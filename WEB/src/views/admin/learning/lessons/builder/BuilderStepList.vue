<script setup>
import { useI18n } from "vue-i18n";

/**
 * The lesson builder's step list: "Title & level" on top, then the 3 parts
 * (Teach, Practice, Publish) with their steps. Each step shows ✓ done,
 * ! started, or its number; "x / y done" per part.
 * `parts` = builderParts(skill) with a `state` on every step.
 */
const props = defineProps({
  parts: { type: Array, required: true },
  current: { type: String, default: null },
});

const emit = defineEmits(["select", "details"]);
const { t } = useI18n();

// Numbers run on across the parts (1, 2, 3 …)
const numbered = computed(() => {
  let n = 0;
  return props.parts.map((part) => ({
    ...part,
    done: part.steps.filter((step) => step.state === "done").length,
    steps: part.steps.map((step) => ({ ...step, number: ++n })),
  }));
});
</script>

<template>
  <VCard flat border class="step-list">
    <VList density="compact" nav class="py-1 px-1">
      <VListItem
        prepend-icon="tabler-pencil"
        :title="t('Title & level')"
        class="step-list__details"
        @click="emit('details')"
      />

      <template v-for="part in numbered" :key="part.key">
        <VListSubheader class="step-list__part">
          <span>{{ t(part.title) }}</span>
          <span class="text-medium-emphasis">{{ part.done }} / {{ part.steps.length }}</span>
        </VListSubheader>

        <VListItem
          v-for="step in part.steps"
          :key="step.key"
          :active="step.key === current"
          color="primary"
          :aria-current="step.key === current ? 'step' : undefined"
          @click="emit('select', step.key)"
        >
          <template #prepend>
            <span class="step-dot" :class="`step-dot--${step.key === current ? 'current' : step.state}`">
              <VIcon v-if="step.state === 'done' && step.key !== current" icon="tabler-check" size="14" />
              <template v-else>{{ step.number }}</template>
            </span>
          </template>
          <VListItemTitle class="text-body-2 font-weight-medium">{{ t(step.title) }}</VListItemTitle>
          <VListItemSubtitle v-if="step.optional">{{ t("optional") }}</VListItemSubtitle>
          <template v-if="step.note" #append>
            <span class="text-caption text-medium-emphasis">{{ step.note }}</span>
          </template>
        </VListItem>
      </template>
    </VList>
  </VCard>
</template>

<style lang="scss" scoped>
.step-list__details {
  margin-block-end: 2px;
  font-size: 14px;
  background: rgba(var(--v-theme-on-surface), 0.04);
}

.step-list__part {
  display: flex;
  justify-content: space-between;
  min-height: 32px !important;
  font-size: 12px;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;

  :deep(.v-list-subheader__text) {
    display: flex;
    width: 100%;
    justify-content: space-between;
  }
}

.step-dot {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 22px;
  height: 22px;
  margin-inline-end: 10px;
  border: 2px solid rgba(var(--v-theme-on-surface), 0.2);
  border-radius: 50%;
  color: rgba(var(--v-theme-on-surface), 0.6);
  font-size: 12px;
  font-weight: 700;

  &--done {
    border-color: rgb(var(--v-theme-success));
    background: rgb(var(--v-theme-success));
    color: #fff;
  }

  &--part {
    border-color: rgb(var(--v-theme-warning));
    color: rgb(var(--v-theme-warning));
  }

  &--current {
    border-color: rgb(var(--v-theme-primary));
    background: rgb(var(--v-theme-primary));
    color: #fff;
  }
}
</style>
