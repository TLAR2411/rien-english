<script setup>
import authV1BottomShape from "@images/svg/auth-v1-bottom-shape.svg?raw";
import authV1TopShape from "@images/svg/auth-v1-top-shape.svg?raw";
import { VNodeRenderer } from "@layouts/components/VNodeRenderer";
import { useAuthStore } from "@/stores/authStore";
import { debounce } from "lodash";

import AppTextField from "@/@core/components/app-form-elements/AppTextField.vue";
import { requiredValidator } from "@/@core/utils/validators";
import { usePwaInstall } from "@/composables/usePwaInstall";
import { forgotPasswordRoute, signUpRoute } from "@/utils/siteRoutes";
import { startLogoFlight } from "@/utils/flyLogoToNav";
import LoginLogoScreen from "@/components/site/LoginLogoScreen.vue";
import BrandLogo from "@/components/site/BrandLogo.vue";

const { canInstall, needsIosInstructions } = usePwaInstall();
const showInstallRow = computed(
  () => canInstall.value || needsIosInstructions.value,
);

definePage({
  meta: {
    title: "Login",
    layout: "blank",
    unauthenticatedOnly: true,
  },
});

const route = useRoute();
const refForm = ref();
const isLoading = ref(false);
const isPasswordVisible = ref(false);

// After a good login, just before the next page opens: show the logo screen,
// wait until the book has opened and the logo has drawn (see
// LoginLogoScreen.vue), then fly the logo into the top bar.
const LOGO_SHOW_MS = 2000;
const showLogoScreen = ref(false);

const playLogoAnimation = async () => {
  showLogoScreen.value = true;
  await new Promise((resolve) => setTimeout(resolve, LOGO_SHOW_MS));
  startLogoFlight(document.querySelector(".login-logo-screen .brand-logo"));
};

// Dev-only autofill. The values live in WEB/.env.development.local
// (gitignored, and never loaded by `npm run build`), so they are
// never shipped to visitors.
const devLogin = import.meta.env.DEV
  ? { username: import.meta.env.VITE_LOGIN_USERNAME, password: import.meta.env.VITE_LOGIN_PASSWORD }
  : {};

const form = ref({
  username: devLogin.username || null,
  password: devLogin.password || null,
  remember: false,
});

// Fires the native browser permission prompt as soon as the page loads.
// Best-effort only: whatever the user answers, login still proceeds —
// coords are attached when we have them, left null otherwise.
const coords = ref({ latitude: null, longitude: null });

const requestLocation = () => {
  if (!navigator.geolocation) return;

  navigator.geolocation.getCurrentPosition(
    (pos) => {
      coords.value = {
        latitude: pos.coords.latitude,
        longitude: pos.coords.longitude,
      };
    },
    () => {}, // denied / timeout / unavailable — login still works without it
    { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 },
  );
};

onMounted(requestLocation);

const submit = async () => {
  const { valid } = await refForm.value.validate();
  if (!valid) return;

  isLoading.value = true;
  try {
    await useAuthStore().login(
      {
        ...form.value,
        latitude: coords.value.latitude,
        longitude: coords.value.longitude,
      },
      { beforeRedirect: playLogoAnimation },
    );
  } finally {
    isLoading.value = false;
  }
};

const onSubmit = debounce(submit, 400, { leading: true, trailing: false });

// Keeps the email already typed, so the student does not type it twice
const forgotPasswordLink = computed(() =>
  forgotPasswordRoute(form.value.username?.includes("@") ? form.value.username.trim() : null, route.query.redirect),
);
</script>

<template>
  <!-- Logo animation after a good login (stays until the next page opens) -->
  <LoginLogoScreen v-if="showLogoScreen" />

  <div class="auth-wrapper auth-wrapper--bold d-flex align-center justify-center">
    <div class="position-relative my-sm-16">
      <!-- 👉 Top shape -->
      <VNodeRenderer
        :nodes="h('div', { innerHTML: authV1TopShape })"
        class="text-primary auth-v1-top-shape d-none d-sm-block"
      />

      <!-- 👉 Bottom shape -->
      <VNodeRenderer
        :nodes="h('div', { innerHTML: authV1BottomShape })"
        class="text-primary auth-v1-bottom-shape d-none d-sm-block"
      />

      <!-- 👉 Auth Card -->
      <VCard class="auth-card" width="350" max-width="90vw">
        <VCardItem class="justify-center text-center pb-2">
          <!-- Logo (hover it: the globe spins) -->
          <div class="d-flex justify-center mb-2">
            <BrandLogo :height="44" />
          </div>

          <VCardSubtitle
            class="text-medium-emphasis mt-1"
            style="font-size: 13px !important"
          >
            សូមបញ្ចូលគណនីរបស់អ្នកដើម្បីបន្ត
          </VCardSubtitle>
        </VCardItem>
        <VDivider class="mb-2" />

        <VCardText class="pt-2">
          <VForm ref="refForm" @submit.prevent="onSubmit">
            <VRow>
              <!-- username -->
              <VCol cols="12" class="mb-0 pb-0">
                <AppTextField
                  v-model="form.username"
                  autofocus
                  type="text"
                  autocomplete="username"
                  prepend-inner-icon="tabler-user"
                  :rules="[requiredValidator]"
                >
                  <template #label>{{ $t("Email or Username") }}</template>
                </AppTextField>
              </VCol>

              <!-- password -->
              <VCol cols="12" class="mt-1 mb-0 pb-0">
                <AppTextField
                  v-model="form.password"
                  prepend-inner-icon="tabler-key"
                  :type="isPasswordVisible ? 'text' : 'password'"
                  autocomplete="current-password"
                  :rules="[requiredValidator]"
                  :append-inner-icon="
                    isPasswordVisible ? 'tabler-eye-off' : 'tabler-eye'
                  "
                  @click:append-inner="isPasswordVisible = !isPasswordVisible"
                >
                  <template #label>{{ $t("Password") }}</template>
                </AppTextField>
              </VCol>

              <VCol cols="12" class="pt-1 pb-0 text-end text-body-2">
                <RouterLink :to="forgotPasswordLink" class="text-primary">
                  {{ $t("Forgot password?") }}
                </RouterLink>
              </VCol>

              <VCol cols="12" class="mt-0">
                <VBtn
                  block
                  type="submit"
                  :loading="isLoading"
                  :disabled="isLoading"
                  class="mt-0 mb-1"
                >
                  {{ $t("Login") }}
                </VBtn>
              </VCol>

              <!-- New students: sign up (keeps the page to come back to) -->
              <VCol cols="12" class="pt-0 text-center text-body-2">
                {{ $t("New here?") }}
                <RouterLink :to="signUpRoute(route.query.redirect)" class="text-primary font-weight-medium">
                  {{ $t("Sign up free") }}
                </RouterLink>
              </VCol>

              <VCol v-if="showInstallRow" cols="12" class="pt-0">
                <PwaInstallButton />
              </VCol>
            </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </div>
  </div>
</template>

<style lang="scss">
@use "@core/scss/template/pages/page-auth";

.auth-card {
  width: 350px !important;
  max-width: 90vw !important;
}

// Bold look like the public website (assets/styles/site-bold.scss):
// paper background, black outline and a hard shadow, no corner shapes
.auth-wrapper--bold {
  background-color: #fbf7f0;
  background-image: radial-gradient(rgba(29, 29, 31, 0.14) 1.2px, transparent 1.2px);
  background-size: 22px 22px;

  .auth-v1-top-shape,
  .auth-v1-bottom-shape {
    display: none !important;
  }

  .auth-card {
    border: 2px solid #1d1d1f;
    border-radius: 18px !important;
    box-shadow: 8px 8px 0 #1d1d1f !important;
  }

  .v-divider {
    border-color: #1d1d1f;
    opacity: 1;
  }

  .v-field {
    --v-field-border-opacity: 1;
    --v-field-border-width: 2px;

    border-radius: 12px;
  }

  .v-field__outline {
    color: #1d1d1f;
  }

  .v-field--focused .v-field__outline {
    color: rgb(var(--v-theme-primary));
  }

  .v-btn[type="submit"] {
    min-height: 46px;
    border: 2px solid #1d1d1f;
    border-radius: 12px;
    box-shadow: 4px 4px 0 #1d1d1f;
    font-weight: 700;
    transition: transform 0.12s, box-shadow 0.12s;

    &:hover {
      transform: translate(-2px, -2px);
      box-shadow: 6px 6px 0 #1d1d1f;
    }

    &:active {
      transform: translate(3px, 3px);
      box-shadow: 1px 1px 0 #1d1d1f;
    }

    @media (prefers-reduced-motion: reduce) {
      transition: none;

      &:hover,
      &:active {
        transform: none;
      }
    }
  }
}
</style>
