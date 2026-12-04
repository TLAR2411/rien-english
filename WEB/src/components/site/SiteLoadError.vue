<script setup>
/**
 * "Couldn't load" box for the public pages: a short message and a
 * Try again button. Looks different from the grey "no lessons yet" text,
 * so a visitor can tell "nothing here" from "something went wrong".
 */
defineProps({
  loading: { type: Boolean, default: false },
});

defineEmits(["retry"]);
</script>

<template>
  <div class="site-load-error" role="alert">
    <VIcon icon="tabler-wifi-off" size="28" class="site-load-error__icon" />
    <p class="site-load-error__title">{{ $t("Can't load the lessons right now.") }}</p>
    <p class="site-load-error__text">{{ $t("Please check your internet and try again.") }}</p>
    <button type="button" class="site-btn site-btn--small site-load-error__btn" :disabled="loading" @click="$emit('retry')">
      <VIcon icon="tabler-refresh" size="18" />
      {{ $t("Try again") }}
    </button>
  </div>
</template>

<style lang="scss" scoped>
.site-load-error {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 48px 24px;
  border: 1px solid var(--brand-line);
  border-radius: var(--brand-radius);
  text-align: center;
}

.site-load-error__icon {
  color: var(--brand-grey);
}

.site-load-error__title {
  margin-block-start: 12px;
  font-size: 19px;
  font-weight: 600;
}

.site-load-error__text {
  margin-block-start: 4px;
  color: var(--brand-grey);
}

.site-load-error__btn {
  margin-block-start: 20px;
}
</style>
