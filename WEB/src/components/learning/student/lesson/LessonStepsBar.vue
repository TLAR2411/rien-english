<script setup>
/**
 * Top of a lesson (student system): close, "Lesson · A1", the language
 * switch, and the 3 steps Learn → Practice → Done.
 * `steps` = [{ key, title, state: "done" | "current" | "todo", to }]: a step
 * with `to` can be opened again (e.g. back to Learn from Practice).
 */
defineProps({
  title: { type: String, default: "" },
  steps: { type: Array, required: true },
  closeTo: { type: [String, Object], required: true },
  showLanguage: { type: Boolean, default: false },
});

const language = defineModel("language", { type: String, default: "en" });
</script>

<template>
  <div class="steps-bar">
    <div class="steps-bar__top">
      <RouterLink
        :to="closeTo"
        class="steps-bar__close"
        :aria-label="$t('Close lesson')"
      >
        <VIcon icon="tabler-x" size="22" />
      </RouterLink>
      <span class="steps-bar__title">{{ title }}</span>
      <div
        v-if="showLanguage"
        class="steps-bar__lang"
        role="group"
        :aria-label="$t('Explanation language')"
      >
        <button
          type="button"
          :class="{ 'is-on': language === 'en' }"
          :aria-pressed="language === 'en'"
          @click="language = 'en'"
        >
          EN
        </button>
        <button
          type="button"
          :class="{ 'is-on': language === 'km' }"
          :aria-pressed="language === 'km'"
          @click="language = 'km'"
        >
          ខ្មែរ
        </button>
      </div>
      <span v-else class="steps-bar__spacer" aria-hidden="true" />
    </div>

    <ol class="steps-bar__steps" :aria-label="$t('Lesson steps')">
      <li
        v-for="(step, index) in steps"
        :key="step.key"
        class="steps-bar__step"
        :class="`steps-bar__step--${step.state}`"
        :aria-current="step.state === 'current' ? 'step' : undefined"
      >
        <span class="steps-bar__line" aria-hidden="true" />
        <RouterLink
          v-if="step.to && step.state !== 'current'"
          :to="step.to"
          class="steps-bar__label"
        >
          {{ index + 1 }} {{ step.title }}
        </RouterLink>
        <span v-else class="steps-bar__label"
          >{{ index + 1 }} {{ step.title }}</span
        >
      </li>
    </ol>
  </div>
</template>

<style lang="scss" scoped>
.steps-bar {
  display: flex;
  flex-direction: column;
  gap: 12px;
  max-width: 760px;
  margin: 0 auto 24px;
}

.steps-bar__top {
  margin-top: -30px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.steps-bar__close {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  margin-inline-start: -10px;
  border-radius: 50%;
  color: var(--brand-ink) !important;

  &:hover {
    background: var(--brand-bg-alt);
  }
}

.steps-bar__title {
  overflow: hidden;
  color: var(--brand-grey);
  font-size: 15px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.steps-bar__spacer {
  width: 44px;
}

.steps-bar__lang {
  display: inline-flex;
  padding: 3px;
  border-radius: 999px;
  background: var(--brand-bg-alt);

  button {
    min-width: 52px;
    min-height: 36px;
    padding: 0 12px;
    border: 0;
    border-radius: 999px;
    background: none;
    color: var(--brand-grey);
    font: inherit;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;

    &.is-on {
      background: #fff;
      color: var(--brand-ink);
      font-weight: 600;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
    }
  }
}

.steps-bar__steps {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.steps-bar__step {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.steps-bar__line {
  height: 4px;
  border-radius: 2px;
  background: var(--brand-line);
}

.steps-bar__label {
  color: var(--brand-grey) !important;
  font-size: 13px;
  font-weight: 500;
  text-decoration: none;
}

a.steps-bar__label:hover {
  text-decoration: underline;
}

.steps-bar__step--done {
  .steps-bar__line {
    background: var(--brand-blue);
  }

  .steps-bar__label {
    color: var(--brand-blue) !important;
  }
}

.steps-bar__step--current {
  .steps-bar__line {
    background: var(--brand-blue);
  }

  .steps-bar__label {
    color: var(--brand-ink) !important;
    font-weight: 700;
  }
}
</style>
