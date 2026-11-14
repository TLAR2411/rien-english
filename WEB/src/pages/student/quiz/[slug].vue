<script setup>
/**
 * Old quiz address (/student/quiz/present-simple). The quiz is now the
 * Practice step of the lesson page, so old links and bookmarks go there.
 */
definePage({
  redirect: (to) => ({
    name: "student-lessons-slug",
    params: { slug: to.params.slug },
    query: { step: "practice", part: "quiz" },
  }),
});
</script>

<template>
  <div />
</template>
