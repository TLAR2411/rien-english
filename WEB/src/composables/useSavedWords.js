import { getSavedWordIds, removeWord, saveWord } from "@/services/site";
import { useAuthStore } from "@/stores/authStore";

/**
 * "My words" (T70): which lesson words the student saved with ⭐.
 * One list for the whole app (every ⭐ on the page shares it), loaded once per student.
 * Saving / removing changes the star at once; if the API says no, it goes back.
 *
 *   const words = useSavedWords()
 *   words.canSave.value   // a student is logged in
 *   words.isSaved(id)     // id = lesson word id
 *   words.toggle(id)
 *   words.remember(ids)   // these are saved (from a list the page loaded)
 */
const savedIds = ref(new Set());
let loadedFor = null; // the student whose list is loaded
const busy = new Set(); // words being saved / removed right now

const setSaved = (id, saved) => {
  const next = new Set(savedIds.value);
  saved ? next.add(id) : next.delete(id);
  savedIds.value = next;
};

export function useSavedWords() {
  const auth = useAuthStore();

  const isLoggedIn = computed(() => auth.isAuthenticated && Boolean(auth.user));
  const canSave = computed(() => isLoggedIn.value && auth.user?.default_part === "student");

  const load = async () => {
    if (!canSave.value || loadedFor === auth.user.id) return;
    loadedFor = auth.user.id;
    savedIds.value = new Set();
    try {
      savedIds.value = new Set(await getSavedWordIds());
    } catch {
      loadedFor = null; // try again next time
    }
  };
  watch(() => (canSave.value ? auth.user.id : null), load, { immediate: true });

  const isSaved = (id) => savedIds.value.has(id);

  /** Words known to be saved (e.g. the My words list just came from the API). */
  const remember = (ids) => (savedIds.value = new Set([...savedIds.value, ...ids]));

  const toggle = async (id) => {
    if (busy.has(id)) return;
    busy.add(id);
    const wasSaved = isSaved(id);
    setSaved(id, !wasSaved);
    try {
      await (wasSaved ? removeWord(id) : saveWord(id));
    } catch {
      setSaved(id, wasSaved);
    } finally {
      busy.delete(id);
    }
  };

  return { isLoggedIn, canSave, isSaved, remember, toggle };
}
