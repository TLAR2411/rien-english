<script setup>
import { useI18n } from "vue-i18n";
import { useDialog } from "@/composables/useDialog";
import { api } from "@/utils/api";

/**
 * A small sheet of rows for the lesson builder (examples, words).
 * - Each row: one field per column; a change saves when the field is left.
 * - The last row is new: type, press Enter, and the row is added — the next one is ready.
 * - "Paste from Excel": copy rows from Excel / Google Sheets (columns in the same order).
 * - Move up / down, delete (asks first). Emits "counts" when rows are added or deleted.
 *
 * `columns`:  [{ key, label, placeholder, required, width }] — the API fields, in order.
 * `listUrl`:  where rows are listed and added (e.g. "admin/lessons/5/examples").
 * `itemUrl`:  where one row is saved / moved / deleted (e.g. "admin/examples").
 * `target`:   { min, max } recommended number of rows.
 */
const props = defineProps({
  columns: { type: Array, required: true },
  listUrl: { type: String, required: true },
  itemUrl: { type: String, required: true },
  target: { type: Object, default: null },
});
const emit = defineEmits(["counts"]);

const { t } = useI18n();
const { showDialog } = useDialog();

const rows = ref([]);
const isLoading = ref(true);
const busyId = ref(null);
const error = ref("");

const firstError = (e) => {
  const data = e?.response?.data;
  return t((data?.errors ? Object.values(data.errors)[0]?.[0] : null) ?? data?.message ?? "Something went wrong. Please try again.");
};
const pick = (row) => Object.fromEntries(props.columns.map((column) => [column.key, row[column.key] ?? ""]));

const load = async () => {
  const res = await api.get(props.listUrl, { params: { limit: 100 } });
  rows.value = res.data.data.data.map((row) => ({ ...row, saved: JSON.stringify(pick(row)) }));
};
onMounted(async () => {
  try {
    await load();
  } finally {
    isLoading.value = false;
  }
});

// ---- Existing rows: save when a field is left (only if it changed) ----
const saveRow = async (row) => {
  const values = pick(row);
  if (JSON.stringify(values) === row.saved) return;
  if (props.columns.some((column) => column.required && !String(values[column.key]).trim())) {
    error.value = t("Row {n}: fill in {name}.", { n: rows.value.indexOf(row) + 1, name: t(props.columns.find((c) => c.required && !String(values[c.key]).trim()).label) });
    return;
  }
  busyId.value = row.id;
  try {
    // Send the whole row, so fields not shown here (e.g. its audio) stay as they are
    await api.put(`${props.itemUrl}/${row.id}`, { ...row, ...values }, { silent: true });
    row.saved = JSON.stringify(values);
    error.value = "";
  } catch (e) {
    error.value = firstError(e);
  } finally {
    busyId.value = null;
  }
};

const move = async (row, direction) => {
  busyId.value = row.id;
  try {
    await api.patch(`${props.itemUrl}/${row.id}/move`, { direction }, { silent: true });
    await load();
  } finally {
    busyId.value = null;
  }
};

const remove = async (row) => {
  const ok = await showDialog({ title: t("Delete this row?"), icon: "delete", confirmColor: "error", confirmText: t("Delete") });
  if (!ok) return;
  busyId.value = row.id;
  try {
    await api.delete(`${props.itemUrl}/${row.id}`, { silent: true });
    rows.value = rows.value.filter((item) => item.id !== row.id);
    emit("counts");
  } catch (e) {
    error.value = firstError(e);
  } finally {
    busyId.value = null;
  }
};

// ---- The new row: Enter adds it ----
const emptyRow = () => Object.fromEntries(props.columns.map((column) => [column.key, ""]));
const newRow = ref(emptyRow());
const newInputs = ref([]);
const isAdding = ref(false);

const create = async (values) => {
  const res = await api.post(props.listUrl, values, { silent: true });
  rows.value.push({ ...res.data.data, saved: JSON.stringify(pick(res.data.data)) });
};

const addRow = async () => {
  const missing = props.columns.find((column) => column.required && !newRow.value[column.key].trim());
  if (missing) return (error.value = t("Fill in {name} first.", { name: t(missing.label) }));
  isAdding.value = true;
  try {
    await create(newRow.value);
    newRow.value = emptyRow();
    error.value = "";
    emit("counts");
    await nextTick();
    newInputs.value[0]?.focus();
  } catch (e) {
    error.value = firstError(e);
  } finally {
    isAdding.value = false;
  }
};

// ---- Paste from Excel: one row per line, columns split by tabs ----
const isPasteOpen = ref(false);
const pasteText = ref("");
const pasted = computed(() =>
  pasteText.value
    .split("\n")
    .map((line) => line.split("\t").map((cell) => cell.trim()))
    .filter((cells) => cells.some(Boolean))
    .map((cells) => Object.fromEntries(props.columns.map((column, i) => [column.key, cells[i] ?? ""]))),
);
const pastedReady = computed(() => pasted.value.filter((row) => props.columns.every((c) => !c.required || row[c.key])));
const isPasting = ref(false);

const addPasted = async () => {
  isPasting.value = true;
  error.value = "";
  try {
    for (const row of pastedReady.value) await create(row);
    pasteText.value = "";
    isPasteOpen.value = false;
    emit("counts");
  } catch (e) {
    error.value = firstError(e);
  } finally {
    isPasting.value = false;
  }
};

const enough = computed(() => !props.target || rows.value.length >= props.target.min);
const gridColumns = computed(() => `40px ${props.columns.map((c) => c.width ?? "minmax(0, 1fr)").join(" ")} 120px`);
</script>

<template>
  <VProgressLinear v-if="isLoading" indeterminate color="primary" />

  <div v-else>
    <div class="sheet__bar">
      <VChip v-if="target" :color="enough ? 'success' : 'warning'" variant="tonal" label>
        {{ t("{count} of {min}–{max} recommended", { count: rows.length, ...target }) }}
      </VChip>
      <VBtn variant="outlined" prepend-icon="tabler-table-import" @click="isPasteOpen = !isPasteOpen">
        {{ t("Paste from Excel") }}
      </VBtn>
    </div>

    <VAlert v-if="error" type="error" variant="tonal" density="compact" closable class="mb-3" @click:close="error = ''">
      {{ error }}
    </VAlert>

    <!-- Paste from Excel -->
    <VCard v-if="isPasteOpen" variant="outlined" class="mb-4">
      <VCardText>
        <p class="text-body-2 text-medium-emphasis mb-3">
          {{ t("Copy the rows in Excel or Google Sheets and paste them here. Columns:") }}
          <strong>{{ columns.map((column) => t(column.label)).join(" · ") }}</strong>
        </p>
        <AppTextarea v-model="pasteText" rows="4" auto-grow />
        <div class="d-flex flex-wrap gap-2 mt-3">
          <VBtn color="primary" :disabled="!pastedReady.length" :loading="isPasting" @click="addPasted">
            {{ t("Add {count} rows", { count: pastedReady.length }) }}
          </VBtn>
          <VBtn variant="text" @click="isPasteOpen = false">{{ t("Cancel") }}</VBtn>
        </div>
      </VCardText>
    </VCard>

    <!-- The sheet -->
    <div class="sheet">
      <div class="sheet__inner">
        <div class="sheet__row sheet__row--head" :style="{ gridTemplateColumns: gridColumns }">
          <span>#</span>
          <span v-for="column in columns" :key="column.key">{{ t(column.label) }}</span>
          <span />
        </div>

        <div
          v-for="(row, index) in rows"
          :key="row.id"
          class="sheet__row"
          :class="{ 'sheet__row--busy': busyId === row.id }"
          :style="{ gridTemplateColumns: gridColumns }"
        >
          <span class="text-medium-emphasis">{{ index + 1 }}</span>
          <input
            v-for="column in columns"
            :key="column.key"
            v-model="row[column.key]"
            class="sheet__input"
            :aria-label="`${t(column.label)} ${index + 1}`"
            @blur="saveRow(row)"
            @keydown.enter.prevent="$event.target.blur()"
          />
          <span class="sheet__tools">
            <VBtn icon variant="text" size="x-small" :disabled="index === 0" :aria-label="t('Move up')" @click="move(row, 'up')">
              <VIcon icon="tabler-arrow-up" size="16" />
            </VBtn>
            <VBtn icon variant="text" size="x-small" :disabled="index === rows.length - 1" :aria-label="t('Move down')" @click="move(row, 'down')">
              <VIcon icon="tabler-arrow-down" size="16" />
            </VBtn>
            <VBtn icon variant="text" size="x-small" color="error" :aria-label="t('Delete')" @click="remove(row)">
              <VIcon icon="tabler-trash" size="16" />
            </VBtn>
          </span>
        </div>

        <!-- New row -->
        <div class="sheet__row sheet__row--new" :style="{ gridTemplateColumns: gridColumns }">
          <VIcon icon="tabler-plus" size="18" color="primary" />
          <input
            v-for="column in columns"
            :key="column.key"
            ref="newInputs"
            v-model="newRow[column.key]"
            class="sheet__input sheet__input--new"
            :placeholder="t(column.placeholder ?? column.label)"
            :aria-label="t('New row: {name}', { name: t(column.label) })"
            @keydown.enter.prevent="addRow"
          />
          <VBtn size="small" color="primary" variant="tonal" :loading="isAdding" @click="addRow">{{ t("Add") }}</VBtn>
        </div>
      </div>
    </div>
    <p class="text-body-2 text-medium-emphasis mt-2 mb-0">
      {{ t("Tip: press Enter to add the row. Changes to a row save when you leave the box.") }}
    </p>
  </div>
</template>

<style lang="scss" scoped>
.sheet__bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-block-end: 12px;
}

.sheet {
  overflow-x: auto;
  border: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  border-radius: 8px;
}

.sheet__inner {
  min-width: 640px;
}

.sheet__row {
  display: grid;
  align-items: center;
  gap: 8px;
  padding: 6px 12px;
  border-block-start: 1px solid rgba(var(--v-border-color), var(--v-border-opacity));
  transition: opacity 0.15s;

  &--head {
    border-block-start: 0;
    background: rgba(var(--v-theme-on-surface), 0.04);
    color: rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity));
    font-size: 13px;
    font-weight: 600;
  }

  &--new {
    background: rgba(var(--v-theme-primary), 0.04);
  }

  &--busy {
    opacity: 0.5;
  }
}

.sheet__input {
  width: 100%;
  min-width: 0;
  min-height: 38px;
  padding: 0 10px;
  border: 1px solid transparent;
  border-radius: 6px;
  background: transparent;
  color: inherit;
  font: inherit;
  font-size: 15px;

  &:hover {
    border-color: rgba(var(--v-border-color), var(--v-border-opacity));
  }

  &:focus {
    border-color: rgb(var(--v-theme-primary));
    outline: none;
    background: rgb(var(--v-theme-surface));
  }

  &--new {
    border-color: rgba(var(--v-border-color), var(--v-border-opacity));
    background: rgb(var(--v-theme-surface));
  }
}

.sheet__tools {
  display: flex;
  justify-content: flex-end;
}
</style>
