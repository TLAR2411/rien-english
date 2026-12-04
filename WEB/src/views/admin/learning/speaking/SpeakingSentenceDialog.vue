<script setup>
import AppDialog from "@/components/AppDialog.vue";
import { requiredValidator } from "@/@core/utils/validators";
import { useSpeech } from "@/composables/useSpeech";

/**
 * Add / edit a speaking sentence (T97). The list saves it (emits "save").
 * The server checks it again: English letters and simple punctuation only, numbers as words.
 */
const props = defineProps({
  isDialogVisible: { type: Boolean, required: true },
  sentence: { type: Object, default: () => ({}) },
  levels: { type: Array, default: () => [] },
  loading: { type: Boolean, default: false },
});

const emit = defineEmits(["update:isDialogVisible", "save"]);

const { t } = useI18n();
const speech = useSpeech();

const TEXT_PATTERN = /^[A-Za-z][A-Za-z ,.!?'":;-]*$/;
const MAX_LENGTH = 200;
const MAX_WORDS = 25;

const emptyForm = () => ({ level_id: null, text: "", meaning_km: "", is_active: true });
const form = ref(emptyForm());
const isEdit = computed(() => !!form.value.id);

watch(
  () => [props.isDialogVisible, props.sentence],
  () => {
    const { level, attempts_count, average_score, ...sentence } = props.sentence ?? {};
    form.value = { ...emptyForm(), ...sentence };
  },
  { immediate: true },
);

const levelTitle = (level) => `${level.code} — ${level.name}`;

const textRule = (value) => {
  const text = (value ?? "").replace(/[’‘]/g, "'").trim();
  if (!text) return t("Write the sentence.");
  if (!TEXT_PATTERN.test(text)) return t("Use English letters and . , ! ? ' only. Write numbers as words: ten, not 10.");
  if (text.split(/\s+/).length > MAX_WORDS) return t("A sentence can have at most {n} words.", { n: MAX_WORDS });
  return true;
};

const sound = computed(() => ({ id: "admin-sentence", sentence: form.value.text }));

const onSubmit = async (validation) => {
  const { valid } = (await validation) || { valid: true };
  if (valid) emit("save", { ...form.value });
};
</script>

<template>
  <AppDialog
    :title="isEdit ? 'Edit Sentence' : 'New Sentence'"
    title-icon="tabler-microphone"
    :is-dialog-visible="isDialogVisible"
    @update:is-dialog-visible="(v) => emit('update:isDialogVisible', v)"
    :width="600"
    is-footer
    is-submit
    :submit-text="isEdit ? 'Save' : 'Create'"
    submit-icon="tabler-device-floppy"
    submit-color="primary"
    :loading="loading"
    @on-submit="onSubmit"
  >
    <VRow>
      <VCol cols="12" sm="6">
        <AppSelect
          v-model="form.level_id"
          label="Level"
          :items="levels"
          :item-title="levelTitle"
          item-value="id"
          :rules="[requiredValidator]"
        />
      </VCol>
      <VCol cols="12" sm="6" class="d-flex align-end">
        <VSwitch v-model="form.is_active" :label="$t('Students can practise it')" color="primary" inset hide-details />
      </VCol>
      <VCol cols="12">
        <AppTextarea
          v-model="form.text"
          :label="$t('Sentence (English)')"
          placeholder="I live in Phnom Penh."
          rows="2"
          auto-grow
          :maxlength="MAX_LENGTH"
          :rules="[textRule]"
          :hint="$t('Short and clear. Students hear it, then say it. Write numbers as words.')"
          persistent-hint
        >
          <template #append-inner>
            <VBtn
              icon
              variant="text"
              size="small"
              :disabled="!speech.canPlay(sound)"
              :aria-label="$t('Listen')"
              @click="speech.toggle(sound)"
            >
              <VIcon :icon="speech.isPlaying(sound) ? 'tabler-player-stop' : 'tabler-volume'" size="20" />
            </VBtn>
          </template>
        </AppTextarea>
      </VCol>
      <VCol cols="12">
        <AppTextField v-model="form.meaning_km" :label="$t('Meaning Khmer')" placeholder="ខ្ញុំរស់នៅភ្នំពេញ។" maxlength="300" />
      </VCol>
    </VRow>
  </AppDialog>
</template>

