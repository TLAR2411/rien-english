/**
 * Where "View" goes for a lesson (and its quiz): the preview page, which shows
 * the lesson as students see it. (The lesson builder also shows a live preview.)
 */
export const lessonPreviewRoute = (lessonId) => ({ name: "admin-lessons-preview-id", params: { id: lessonId } });
