<script setup>
import AppDialog from "@/components/AppDialog.vue";
import { useDialog } from "@/composables/useDialog";
import { REPORT_REASONS } from "@/constants/learning";
import { sendMistakeReport } from "@/services/site";

/**
 * "Report a mistake" (T40): a small button that opens a short form —
 * what is wrong + an optional note. Works for visitors too.
 * Give `lessonId` (the lesson itself) or `questionId` (one quiz question).
 * The report goes to the admin Reports inbox; then a "Thank you" pop-up (in the screen language).
 */
const props = defineProps({
  lessonId: { type: Number, default: null },
  questionId: { type: Number, default: null },
  // Only the flag icon (e.g. next to a question), not the words too
  iconOnly: { type: Boolean, default: false },
});

const MAX_LENGTH = 1000; // API/config/learning.php → reports.message_max_length

const { t } = useI18n();
const { showDialog } = useDialog();

const isOpen = ref(false);
const isSending = ref(false);
const reason = ref(null);
const message = ref("");

const isQuestion = computed(() => Boolean(props.questionId));
const reasons = computed(() => REPORT_REASONS.filter((item) => !item.question || isQuestion.value));
const needsMessage = computed(() => reason.value === "other");

const open = () => {
  reason.value = null;
  message.value = "";
  isOpen.value = true;
};

const messageRules = [
  (value) => !needsMessage.value || Boolean(value?.trim()) || t("Please tell us what is wrong."),
  (value) => (value?.length ?? 0) <= MAX_LENGTH || t("Max {count} characters", { count: MAX_LENGTH }),
];

const send = async (validation) => {
  const { valid } = (await validation) || { valid: true };
  if (!valid || !reason.value || isSending.value) return;

  isSending.value = true;
  try {
    await sendMistakeReport({
      ...(isQuestion.value ? { question_id: props.questionId } : { lesson_id: props.lessonId }),
      reason: reason.value,
      message: message.value.trim() || null,
    });
    isOpen.value = false;
    showDialog({ title: t("Thank you! We will check it."), icon: "success", isConfirm: false, timer: 3000 });
  } catch (error) {
    // silent request: say what went wrong here (e.g. too many reports in one minute)
    const tooMany = error.response?.status === 429;
    showDialog({
      title: tooMany ? t("Too many reports. Please wait a minute.") : t("Could not send the report. Please try again."),
      icon: "error",
      isConfirm: false,
    });
  } finally {
    isSending.value = false;
  }
};
</script>

<template>
  <VBtn
    v-if="iconOnly"
    icon
    variant="text"
    size="small"
    color="secondary"
    :aria-label="$t('Report a mistake')"
    @click="open"
  >
    <VIcon icon="tabler-flag" size="18" />
    <VTooltip activator="parent" location="top" open-delay="400">{{ $t("Report a mistake") }}</VTooltip>
  </VBtn>
  <VBtn v-else variant="text" size="small" color="secondary" prepend-icon="tabler-flag" @click="open">
    {{ $t("Report a mistake") }}
  </VBtn>

  <AppDialog
    v-model:is-dialog-visible="isOpen"
    title="Report a mistake"
    title-icon="tabler-flag"
    width="480"
    is-footer
    is-submit
    submit-text="Send report"
    submit-icon="tabler-send"
    submit-color="primary"
    :loading="isSending"
    @on-submit="send"
  >
    <p class="text-body-1 mb-4">
      {{ isQuestion ? $t("What is wrong with this question?") : $t("What is wrong in this lesson?") }}
    </p>

    <VRadioGroup v-model="reason" hide-details class="mb-4">
      <VRadio v-for="item in reasons" :key="item.value" :value="item.value" :label="$t(item.title)" />
    </VRadioGroup>

    <AppTextarea
      v-model="message"
      :label="needsMessage ? $t('Tell us what is wrong') : $t('Tell us more (optional)')"
      :placeholder="$t('e.g. The word “studnet” in the second example.')"
      :rules="messageRules"
      :counter="MAX_LENGTH"
      rows="3"
      auto-grow
    />

    <p v-if="!reason" class="text-body-2 text-medium-emphasis mt-3 mb-0">{{ $t("Choose one answer above.") }}</p>
  </AppDialog>
</template>
