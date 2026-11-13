import { useAuthStore } from "@/stores/authStore";
import hasPermission from "@/utils/hasPermission";
import { getI18n } from '@/plugins/i18n';
import { usePartStore } from "@/stores/partStore";
import { getAccessToken, removeAccessToken } from "@/utils/accessToken";
import { getRefreshToken } from "@/utils/refreshToken";
import { homePathFor } from "@/utils/homePath";
import { PERMISSION_BY_PART, SYSTEM_PART_SEGMENT_MAP } from "@/composables/useSystemParts";
import { DEFAULT_DESCRIPTION, pageTitle, setPageMeta } from "@/utils/seo";
// import { useCookie } from "#imports";
const { t } = getI18n().global;
export const setupGuards = (router) => {
  router.beforeEach(async (to) => {
    const auth = useAuthStore()
    const part = usePartStore()

    // 1. Determine the module (Admin, ...)
    const firstSegment = to.path.split("/")[1] || 'admin';
    part.setSystemPart(SYSTEM_PART_SEGMENT_MAP[firstSegment] || 'admin');

    // The page's own title, translated (pages without one show the brand name).
    // Website pages with `meta.seo` (home, lessons): "<title> — Rien English",
    // and Google may list them. All other pages (login, admin, student, 404): never listed.
    const isWebsite = Boolean(to.meta.seo);
    const title = to?.meta?.title ? t(to.meta.title) : null;
    setPageMeta({
      title: isWebsite ? pageTitle(to.path === "/" ? null : title) : title ?? pageTitle(null),
      description: DEFAULT_DESCRIPTION,
      path: to.path,
      indexable: isWebsite,
    });

    // 2. Get the token - use a fresh check
    let accessToken = getAccessToken();

    // Access token expired (e.g. app reopened after an hour) but the refresh
    // token is still good: renew the session instead of going to login.
    if (!accessToken && getRefreshToken() && !to.meta.public) {
      if (await auth.refresh()) accessToken = getAccessToken();
    }

    // 3. Handle Bootstrapping (Syncing Cookie to Pinia)
    if (accessToken && !auth.isBootstrapped) {
      try {
        await auth.bootstrap();
      } catch (error) {
        console.error("Bootstrap failed, likely invalid token:", error);
        removeAccessToken() // Clear invalid cookie
        return { name: 'login' };
      }
    }

    // 4. Determine Login Status
    const isLoggedIn = Boolean(accessToken) || auth.isAuthenticated;

    // 5. "/" is the public landing page for visitors. Logged-in users go to
    // their own dashboard (the installed app, PWA start_url "/", opens here).
    if (to.path === "/" && isLoggedIn) {
      return homePathFor(auth.user?.default_part ?? part.system_part);
    }

    // 6. Login / sign-up pages: a logged-in user goes to their own home page
    if (to.meta.unauthenticatedOnly && isLoggedIn) {
      return homePathFor(auth.user?.default_part ?? part.system_part);
    }

    // 7. Public pages (website, lessons, sign-up): no login needed
    if (to.meta.public) return true;

    // 8. Redirect Logic: after login, come back to the page asked for
    if (!isLoggedIn) {
      if (to.name !== 'login') {
        return { name: 'login', query: to.path === "/" ? {} : { redirect: to.fullPath } };
      }
      return true;
    }

    // 9. Permissions: first the part itself (e.g. only admin/teacher open
    // /admin), then the page. Pages outside a part (not-authorized, ...) skip
    // the part check.
    const partPermission = PERMISSION_BY_PART[SYSTEM_PART_SEGMENT_MAP[firstSegment]];
    if (partPermission && !hasPermission(partPermission)) {
      return { name: "not-authorized" };
    }

    if (to.meta.permissions && !hasPermission(to.meta.permissions)) {
      return { name: "not-authorized" };
    }

    return true;
  });
};