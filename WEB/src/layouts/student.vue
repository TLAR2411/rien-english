<script setup>
import StudentHeader from "@/layouts/components/student/StudentHeader.vue";
import StudentTabBar from "@/layouts/components/student/StudentTabBar.vue";
import "@/assets/styles/site.scss";
import "@/assets/styles/site-bold.scss";

/**
 * Layout of the student system: the same bold look as the public website
 * (`site--bold`, assets/styles/site-bold.scss — T100).
 * Computer: top bar with the 5 tabs. Phone: bottom bar with the 5 tabs.
 * A page with `meta.focus` (a lesson, a quiz) fills the screen: no tabs.
 * A page uses it with definePage({ meta: { layout: "student", requiresAuth: true } }).
 */
const route = useRoute();
const { locale } = useI18n({ useScope: "global" });

const isFocus = computed(() => Boolean(route.meta.focus));
</script>

<template>
  <div
    class="site site--bold student-app"
    :class="{ 'site--km': locale === 'km', 'student-app--focus': isFocus }"
  >
    <StudentHeader :focus="isFocus" />
    <main class="student-main">
      <div class="site-container">
        <RouterView v-slot="{ Component }">
          <Suspense>
            <Component :is="Component" />
          </Suspense>
        </RouterView>
      </div>
    </main>
    <StudentTabBar v-if="!isFocus" />
  </div>
</template>

<style lang="scss">
.student-app {
  --student-tabbar-height: 64px;
}

.student-main {
  flex: 1 0 auto;
  padding-block: clamp(20px, 3vw, 32px) 48px;
}

// Phone: room for the bottom bar (and the iPhone home line)
@media (max-width: 767px) {
  .student-app:not(.student-app--focus) .student-main {
    padding-block-end: calc(var(--student-tabbar-height) + env(safe-area-inset-bottom) + 24px);
  }
}
</style>
