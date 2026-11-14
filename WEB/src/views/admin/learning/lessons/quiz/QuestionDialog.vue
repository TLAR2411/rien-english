<script setup>
import AppDialog from "@/components/AppDialog.vue";
import QuestionFields from "@/views/admin/learning/lessons/quiz/QuestionFields.vue";
import { emptyQuestion } from "@/views/admin/learning/lessons/quiz/emptyQuestion";
import { toSave } from "@/views/admin/learning/lessons/quiz/smartTypes";

// Add / edit one question with its answers in a pop-up. The quiz section saves it (emits "save").
const props = defineProps({
  isDialogVisible: { type: Boolean, required: true },
  question: { type: Object, default: () => ({}) },
  loading: { type: Boolean, default: false },
});

const emit = defineEmits(["update:isDialogVisible", "save"]);

const form = ref(emptyQuestion());
const fields = ref(null);
const isEdit = computed(() => !!form.value.id);

watch(
  () => [props.isDialogVisible, props.question],
  () => {
    form.value = props.question?.id
      ? { ...emptyQuestion(props.question.type), ...structuredClone(toRaw(props.question)) }
      : emptyQuestion(form.value.type);
  },
  { immediate: true },
);

const onSubmit = async (validation) => {
  const { valid } = (await validation) || { valid: true };
  const answersOk = fields.value?.check() ?? true;
  if (valid && answersOk) emit("save", toSave(form.value));
};
</script>

<template>
  <AppDialog
    :title="isEdit ? 'Edit Question' : 'New Question'"
    title-icon="tabler-help-circle"
    :is-dialog-visible="isDialogVisible"
    @update:is-dialog-visible="(v) => emit('update:isDialogVisible', v)"
    :width="720"
    is-footer
    is-submit
    :submit-text="isEdit ? 'Save' : 'Add'"
    submit-icon="tabler-device-floppy"
    submit-color="primary"
    :loading="loading"
    @on-submit="onSubmit"
  >
    <QuestionFields ref="fields" v-model="form" />
  </AppDialog>
</template>
