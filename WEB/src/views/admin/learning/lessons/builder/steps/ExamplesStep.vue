<script setup>
import { RECOMMENDED_EXAMPLES } from "@/constants/learning";
import RowSheet from "../RowSheet.vue";

/** Example sentences of the lesson as a quick sheet: English · Khmer (the sound is made for students). */
const lesson = defineModel("lesson", { type: Object, required: true });
const emit = defineEmits(["counts"]);

const COLUMNS = [
  { key: "sentence", label: "English", placeholder: "I drink coffee every morning.", required: true },
  { key: "translation_km", label: "Khmer", placeholder: "ខ្ញុំផឹកកាហ្វេរៀងរាល់ព្រឹក។" },
];
</script>

<template>
  <RowSheet
    :columns="COLUMNS"
    :list-url="`admin/lessons/${lesson.id}/examples`"
    item-url="admin/examples"
    :target="RECOMMENDED_EXAMPLES"
    @counts="emit('counts')"
  />
</template>
