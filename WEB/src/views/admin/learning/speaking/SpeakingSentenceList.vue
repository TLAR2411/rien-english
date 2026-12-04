<script setup>
import { useI18n } from "vue-i18n";
import { useCrud } from "@/composables/useCrud";
import { getLevels } from "@/services/dataService";
import SpeakingSentenceDialog from "@/views/admin/learning/speaking/SpeakingSentenceDialog.vue";

/**
 * Admin → Speaking (T97): the sentences students practise saying, by level.
 * Students hear a sentence, record it, and get a score for each word.
 * A sentence turned off is not shown to students.
 */
const { t } = useI18n();
const tableRef = ref(null);
const isLoading = ref(false);
const isDialogVisible = ref(false);
const editing = ref({});
const levels = ref([]);
const filter = ref({ search: null, level_id: null });

const { isSaving, save, remove, move } = useCrud("admin/speaking-sentences", {
  onDone: () => tableRef.value?.reload(),
});

onMounted(async () => (levels.value = await getLevels()));

const headers = computed(() => [
  { title: t("Level"), key: "level", visible: true },
  { title: t("Sentence"), key: "text", visible: true },
  { title: t("Meaning Khmer"), key: "meaning_km", visible: true },
  { title: t("Tries"), key: "attempts_count", visible: true },
  { title: t("Average score"), key: "average_score", visible: true },
  { title: t("Status"), key: "is_active", visible: true },
  { title: t("Action"), key: "actions", align: "center", visible: true },
]);

watch(isDialogVisible, (open) => {
  if (!open) editing.value = {};
});

const onEdit = (sentence) => {
  editing.value = sentence;
  isDialogVisible.value = true;
};

const onSave = async (form) => {
  if (await save(form)) isDialogVisible.value = false;
};
</script>

<template>
  <SpeakingSentenceDialog
    v-model:is-dialog-visible="isDialogVisible"
    :sentence="editing"
    :levels="levels"
    :loading="isSaving"
    @save="onSave"
  />

  <AppCardTable
    ref="tableRef"
    v-model:is-dialog-create-visible="isDialogVisible"
    v-model:loading="isLoading"
    v-model:filters="filter"
    title="Speaking"
    title-icon="tabler-microphone"
    api-url="admin/speaking-sentences"
    :headers="headers"
    save-header-name="header-speaking-list"
    enable-mobile-card
    is-filter
    create-dialog
    can-create="add-speaking"
    is-edit
    can-edit="edit-speaking"
    is-move-up
    is-move-down
    is-delete
    can-delete="delete-speaking"
    :is-back="false"
    @on-edit="onEdit"
    @on-move-up="(item) => move(item, 'up')"
    @on-move-down="(item) => move(item, 'down')"
    @on-delete="remove"
  >
    <template #filter>
      <VRow class="justify-end">
        <VCol cols="12" sm="4" lg="2">
          <AppSelect
            v-model="filter.level_id"
            :items="levels"
            item-title="code"
            item-value="id"
            :placeholder="t('Level')"
            clearable
          />
        </VCol>
        <VCol cols="12" sm="6" md="4" lg="3">
          <VTextField
            v-model="filter.search"
            :label="t('Search')"
            prepend-inner-icon="tabler-search"
            clearable
            hide-details
            clear-icon="tabler-x"
          />
        </VCol>
      </VRow>
    </template>

    <template #item.level="{ item }">{{ item.level?.code }}</template>
    <template #item.meaning_km="{ item }"><span>{{ item.meaning_km }}</span></template>
    <template #item.average_score="{ item }">{{ item.average_score ?? "—" }}</template>
    <template #item.is_active="{ item }">
      <VChip :color="item.is_active ? 'success' : 'secondary'" size="small" label>
        {{ item.is_active ? t("On") : t("Off") }}
      </VChip>
    </template>
  </AppCardTable>
</template>

