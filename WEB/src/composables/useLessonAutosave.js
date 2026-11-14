import { onBeforeRouteLeave } from "vue-router";
import { useI18n } from "vue-i18n";
import { api } from "@/utils/api";

/** The lesson fields the builder edits and saves (API: LessonRequest). */
export const LESSON_FIELDS = [
  "course_id",
  "skill",
  "title_en",
  "title_km",
  "slug",
  "summary",
  "content",
  "content_km",
  "transcript",
  "writing_prompt",
  "checklist",
  "min_words",
  "max_words",
  "sample_answer",
  "audio_url",
  "video_url",
  "status",
];

const number = (value) => (value === "" || value === null || value === undefined ? null : Number(value));

/** What is sent: empty values as null, checklist without empty lines. */
export const lessonPayload = (form) => ({
  ...Object.fromEntries(LESSON_FIELDS.map((key) => [key, form[key] ?? null])),
  audio_url: form.audio_url || null,
  video_url: form.video_url?.trim() || null,
  checklist: (form.checklist ?? []).map((item) => item.trim()).filter(Boolean),
  min_words: number(form.min_words),
  max_words: number(form.max_words),
});

/**
 * The lesson builder saves by itself: a short moment after the teacher stops
 * typing, the lesson is sent (PUT admin/lessons/{id}, no pop-up). Before the
 * page closes or changes, anything not saved yet is sent first.
 *
 * state: "saved" | "waiting" (changed, about to save) | "saving" | "error" (`error` = the reason)
 * `reset(form)`: the form now matches the server (after loading), nothing to save.
 */
export function useLessonAutosave(lessonId, form, { delay = 1200 } = {}) {
  const { t } = useI18n();
  const state = ref("saved");
  const error = ref("");

  let lastSaved = null;
  let timer = null;
  let running = Promise.resolve(true);

  const current = () => JSON.stringify(lessonPayload(form.value));

  const send = async () => {
    const json = current();
    if (json === lastSaved) {
      state.value = "saved";
      return true;
    }
    state.value = "saving";
    try {
      const res = await api.put(`admin/lessons/${toValue(lessonId)}`, JSON.parse(json), { silent: true });
      lastSaved = json;
      // The API makes the web address from the title when it is empty
      const slug = res.data?.data?.slug;
      if (slug && slug !== form.value.slug) {
        form.value.slug = slug;
        lastSaved = current();
      }
      error.value = "";
      state.value = current() === lastSaved ? "saved" : "waiting";
      return true;
    } catch (e) {
      const data = e?.response?.data;
      const first = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
      error.value = t(first ?? data?.message ?? "Something went wrong. Please try again.");
      state.value = "error";
      return false;
    }
  };

  /** Save now (waits for a save already on its way). Returns true when everything is saved. */
  const flush = () => {
    clearTimeout(timer);
    running = running.then(send, send);
    return running;
  };

  const reset = () => {
    lastSaved = current();
    clearTimeout(timer);
    state.value = "saved";
    error.value = "";
  };

  watch(
    form,
    () => {
      if (lastSaved === null || current() === lastSaved) return;
      state.value = "waiting";
      clearTimeout(timer);
      timer = setTimeout(flush, delay);
    },
    { deep: true },
  );

  // Leaving the builder: save first
  onBeforeRouteLeave(() => flush().then(() => true));

  // Closing the browser tab with changes not saved yet: ask first
  const warn = (event) => {
    if (state.value === "saved") return;
    event.preventDefault();
    event.returnValue = "";
  };
  onMounted(() => window.addEventListener("beforeunload", warn));
  onBeforeUnmount(() => {
    window.removeEventListener("beforeunload", warn);
    clearTimeout(timer);
  });

  return { state, error, flush, reset };
}
