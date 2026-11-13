import { useDialog } from "@/composables/useDialog";
import { completeLesson, getSiteLesson } from "@/services/site";
import { useAuthStore } from "@/stores/authStore";
import { formatLearningDate } from "@/utils/learningDate";
import { pageTitle, setPageMeta } from "@/utils/seo";

/**
 * One lesson to read — shared by the public lesson page and the student
 * system's lesson page: load by slug, English / ខ្មែរ explanation switch,
 * and "Mark as completed" for students.
 */
export function useLessonReader(slug) {
  const auth = useAuthStore();
  const { locale, t } = useI18n({ useScope: "global" });

  const lesson = ref(null);
  const notFound = ref(false);

  const load = async () => {
    lesson.value = null;
    notFound.value = false;
    try {
      lesson.value = await getSiteLesson(toValue(slug));
      // Google + link previews: the lesson title and its summary
      setPageMeta({ title: pageTitle(lesson.value.title_en), description: lesson.value.summary || lesson.value.title_en });
    } catch {
      notFound.value = true;
      setPageMeta({ title: pageTitle(t("Lesson not found")), indexable: false });
    }
  };
  watch(() => toValue(slug), load, { immediate: true });

  // Explanation language: starts with the site language, the reader can switch
  const language = ref(locale.value === "km" ? "km" : "en");
  const hasKhmer = computed(() => Boolean(lesson.value?.content_km));

  const isLoggedIn = computed(() => auth.isAuthenticated && Boolean(auth.user));
  const isStudent = computed(() => isLoggedIn.value && auth.user?.default_part === "student");

  // Mark as completed: students only
  const isSaving = ref(false);
  const markCompleted = async () => {
    isSaving.value = true;
    try {
      const done = await completeLesson(lesson.value.id);
      lesson.value.completed_at = done.completed_at;
      celebrate(done);
    } finally {
      isSaving.value = false;
    }
  };
  // A badge or a level certificate earned with this lesson: say so
  const celebrate = ({ new_badge: badge, new_certificates: certificates = [] }) => {
    const { showDialog } = useDialog();
    const messages = [
      ...(badge ? [t("New badge: {count} lessons done!", { count: badge })] : []),
      ...certificates.map((item) => t("You finished level {code}! Your certificate is ready.", { code: item.level.code })),
    ];
    messages.forEach((title) => showDialog({ title, icon: "success", timer: 5000 }));
  };

  const completedDate = computed(() => formatLearningDate(lesson.value?.completed_at, locale.value));

  return { lesson, notFound, language, hasKhmer, isLoggedIn, isStudent, isSaving, markCompleted, completedDate };
}
