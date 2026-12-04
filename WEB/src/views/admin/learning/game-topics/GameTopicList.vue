<script setup>
import { useI18n } from "vue-i18n";
import { useCrud } from "@/composables/useCrud";
import GameTopicDialog from "@/views/admin/learning/game-topics/GameTopicDialog.vue";

/**
 * Admin → Game topics (T84): the Typing Fight topics (Animals, Fruits…) with their words, paragraphs (T86) and questions (T87).
 * Students choose a topic in the game; a topic turned off is not shown to them.
 */
const { t } = useI18n();
const tableRef = ref(null);
const isLoading = ref(false);
const isDialogVisible = ref(false);
const editing = ref({});
const filter = ref({ search: null });

const { isSaving, save, remove, move } = useCrud("admin/game-topics", {
  onDone: () => tableRef.value?.reload(),
});

const headers = computed(() => [
  { title: t("Topic"), key: "name_en", visible: true },
  { title: t("Name Khmer"), key: "name_km", visible: true },
  { title: t("Words"), key: "words_count", visible: true },
  { title: t("Paragraphs"), key: "paragraphs_count", visible: true },
  { title: t("Questions"), key: "questions_count", visible: true },
  { title: t("Status"), key: "is_active", visible: true },
  { title: t("Action"), key: "actions", align: "center", visible: true },
]);

// "New" opens an empty form
watch(isDialogVisible, (open) => {
  if (!open) editing.value = {};
});

const onEdit = (topic) => {
  editing.value = topic;
  isDialogVisible.value = true;
};

const onSave = async (form) => {
  if (await save(form)) isDialogVisible.value = false;
};
</script>

<template>
  <GameTopicDialog v-model:is-dialog-visible="isDialogVisible" :topic="editing" :loading="isSaving" @save="onSave" />

  <AppCardTable
    ref="tableRef"
    v-model:is-dialog-create-visible="isDialogVisible"
    v-model:loading="isLoading"
    v-model:filters="filter"
    title="Game Topics"
    title-icon="tabler-keyboard"
    api-url="admin/game-topics"
    :headers="headers"
    save-header-name="header-game-topics-list"
    enable-mobile-card
    is-filter
    create-dialog
    can-create="add-game-topics"
    is-edit
    can-edit="edit-game-topics"
    is-move-up
    is-move-down
    is-delete
    can-delete="delete-game-topics"
    :is-back="false"
    @on-edit="onEdit"
    @on-move-up="(item) => move(item, 'up')"
    @on-move-down="(item) => move(item, 'down')"
    @on-delete="remove"
  >
    <template #filter>
      <VRow class="justify-end">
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

    <template #item.name_en="{ item }">
      <span class="d-inline-flex align-center gap-2">
        <VIcon :icon="item.icon" size="20" />
        {{ item.name_en }}
      </span>
    </template>
    <template #item.is_active="{ item }">
      <VChip :color="item.is_active ? 'success' : 'secondary'" size="small" label>
        {{ item.is_active ? t("On") : t("Off") }}
      </VChip>
    </template>
  </AppCardTable>
</template>
