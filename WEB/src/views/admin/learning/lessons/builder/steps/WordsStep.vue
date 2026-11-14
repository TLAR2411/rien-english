<script setup>
import { RECOMMENDED_VOCABULARY_WORDS, RECOMMENDED_WORDS } from "@/constants/learning";
import RowSheet from "../RowSheet.vue";

/**
 * New words of the lesson as a quick sheet: word · meaning · Khmer · example.
 * Vocabulary lessons also make their flashcards and matching game from them.
 */
const lesson = defineModel("lesson", { type: Object, required: true });
const emit = defineEmits(["counts"]);

const COLUMNS = [
  { key: "word", label: "Word", placeholder: "mother", required: true, width: "minmax(0, 0.8fr)" },
  { key: "meaning_en", label: "Meaning (English)", placeholder: "the woman who is your parent" },
  { key: "meaning_km", label: "Meaning (Khmer)", placeholder: "ម្តាយ", width: "minmax(0, 0.8fr)" },
  { key: "example", label: "Example", placeholder: "My mother is a teacher." },
];

const target = computed(() => (lesson.value.skill === "vocabulary" ? RECOMMENDED_VOCABULARY_WORDS : RECOMMENDED_WORDS));
</script>

<template>
  <RowSheet
    :columns="COLUMNS"
    :list-url="`admin/lessons/${lesson.id}/words`"
    item-url="admin/words"
    :target="target"
    @counts="emit('counts')"
  />
</template>
