import { computed } from "vue";
import { useRoute } from "vue-router";
import { meRoute, myProgressRoute, studentDashboardRoute, studentLessonsRoute } from "@/utils/studentRoutes";

/**
 * The 4 tabs of the student system (layouts/student.vue): top bar on a computer,
 * bottom bar on a phone. `paths`: the pages that belong to a tab, so the tab
 * stays lit on its inner pages (e.g. a quiz result is under Progress).
 */
export const STUDENT_TABS = [
  {
    key: "home",
    title: "Home",
    icon: "tabler-home",
    to: studentDashboardRoute,
    paths: ["/student/dashboard"],
  },
  {
    key: "learn",
    title: "Learn",
    icon: "tabler-book-2",
    to: studentLessonsRoute,
    paths: ["/student/lessons", "/student/quiz"],
  },
  {
    key: "progress",
    title: "Progress",
    icon: "tabler-chart-bar",
    to: myProgressRoute,
    paths: [
      "/student/my-progress",
      "/student/my-quizzes",
      "/student/quiz-results",
      "/student/my-lessons",
      "/student/my-writing",
      "/student/achievements",
      "/student/certificates",
    ],
  },
  {
    key: "me",
    title: "Me",
    icon: "tabler-user-circle",
    to: meRoute,
    paths: ["/student/me", "/student/placement"],
  },
];

const isUnder = (path, base) => path === base || path.startsWith(`${base}/`);

/** The tabs with their link and whether the open page belongs to them. */
export function useStudentTabs() {
  const route = useRoute();

  return computed(() =>
    STUDENT_TABS.map((tab) => ({
      ...tab,
      to: tab.to(),
      active: tab.paths.some((base) => isUnder(route.path, base)),
    })),
  );
}
