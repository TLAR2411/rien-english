import { useAuthStore } from "@/stores/authStore";

/**
 * Keeps a student's unsent quiz answers in this browser tab (sessionStorage),
 * so a page refresh does not lose them. Cleared after submit.
 * The key has the user's id (like the writing draft): on a shared phone, the next
 * student who logs in does not get the answers of the one before.
 * Storage can be blocked (private mode…): then it simply does not save.
 */
export function useQuizDraft(quizId) {
  const auth = useAuthStore();
  const key = () => `rien-quiz-draft-${auth.user?.id ?? "guest"}-${toValue(quizId)}`;

  const read = () => {
    try {
      const draft = JSON.parse(sessionStorage.getItem(key()) ?? "null");
      return draft && typeof draft.answers === "object" ? draft : null;
    } catch {
      return null;
    }
  };

  const write = (answers, startedAt) => {
    try {
      sessionStorage.setItem(key(), JSON.stringify({ answers, started_at: startedAt }));
    } catch {
      // not saved: fine
    }
  };

  const clear = () => {
    try {
      sessionStorage.removeItem(key());
    } catch {
      // nothing to clear
    }
  };

  return { read, write, clear };
}
