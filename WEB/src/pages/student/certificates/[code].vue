<script setup>
import BrandLogo from "@/components/site/BrandLogo.vue";
import { getCertificate } from "@/services/site";
import { formatLearningDate } from "@/utils/learningDate";
import { pageTitle } from "@/utils/seo";
import { myProgressRoute } from "@/utils/studentRoutes";

/**
 * One level certificate (T39), ready to print or save as PDF (landscape A4).
 * Only the student's own certificates open (others → "not found").
 * No side menu (blank layout), so the print shows the certificate only.
 */
definePage({
  meta: {
    title: "Certificate",
    layout: "blank",
    requiresAuth: true,
  },
});

const route = useRoute();
const { locale } = useI18n({ useScope: "global" });

const certificate = ref(null);
const notFound = ref(false);

onMounted(async () => {
  try {
    certificate.value = await getCertificate(route.params.code);
    document.title = pageTitle(`${certificate.value.level.code} Certificate`);
  } catch {
    notFound.value = true;
  }
});

// Landscape page while this page is open (the style is removed when leaving)
const PRINT_STYLE_ID = "certificate-print-page";
onMounted(() => {
  const style = document.createElement("style");
  style.id = PRINT_STYLE_ID;
  style.textContent = "@page { size: A4 landscape; margin: 0; }";
  document.head.appendChild(style);
});
onBeforeUnmount(() => document.getElementById(PRINT_STYLE_ID)?.remove());

const studentName = computed(() => certificate.value?.student.name_en || certificate.value?.student.name_kh);
const showKhmerName = computed(() => {
  const student = certificate.value?.student;
  return student?.name_kh && student.name_kh !== student.name_en;
});
const date = computed(() => formatLearningDate(certificate.value?.issued_at, locale.value));

const print = () => window.print();
</script>

<template>
  <div class="certificate-page">
    <div class="certificate-page__bar">
      <VBtn :to="myProgressRoute()" variant="text" prepend-icon="tabler-arrow-left">{{ $t("Progress") }}</VBtn>
      <VBtn v-if="certificate" prepend-icon="tabler-printer" @click="print">{{ $t("Print or save as PDF") }}</VBtn>
    </div>

    <article v-if="certificate" class="certificate">
      <BrandLogo height="40" class="certificate__logo" />

      <p class="certificate__kicker">{{ $t("Certificate of completion") }}</p>
      <p class="certificate__line">{{ $t("This certifies that") }}</p>

      <h1 class="certificate__name">{{ studentName }}</h1>
      <p v-if="showKhmerName" class="certificate__name-km">{{ certificate.student.name_kh }}</p>

      <p class="certificate__line">{{ $t("has finished every lesson of level") }}</p>
      <p class="certificate__level">
        <span class="certificate__code">{{ certificate.level.code }}</span>
        <span>{{ certificate.level.name }}</span>
        <span v-if="certificate.level.name_km" class="certificate__level-km">{{ certificate.level.name_km }}</span>
      </p>

      <footer class="certificate__footer">
        <div>
          <span class="certificate__label">{{ $t("Date") }}</span>
          <span>{{ date }}</span>
        </div>
        <div>
          <span class="certificate__label">{{ $t("Certificate number") }}</span>
          <span class="certificate__number">{{ certificate.code }}</span>
        </div>
      </footer>
    </article>

    <VCard v-else-if="notFound" class="certificate-page__missing">
      <VCardText class="text-center py-10">
        <h1 class="text-h5 font-weight-bold mb-2">{{ $t("Certificate not found") }}</h1>
        <p class="text-body-1 text-medium-emphasis mb-6">{{ $t("Finish every lesson of a level to get its certificate.") }}</p>
        <VBtn :to="myProgressRoute()">{{ $t("Achievements") }}</VBtn>
      </VCardText>
    </VCard>

    <VProgressLinear v-else indeterminate color="primary" />
  </div>
</template>

<style lang="scss" scoped>
.certificate-page {
  min-block-size: 100vh;
  padding: 16px;
  background: rgb(var(--v-theme-background));
}

.certificate-page__bar {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 8px;
  margin-block-end: 16px;
  margin-inline: auto;
  max-inline-size: 960px;
}

.certificate-page__missing {
  margin-inline: auto;
  max-inline-size: 560px;
}

.certificate {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: clamp(24px, 6vw, 64px) clamp(16px, 5vw, 64px);
  border: 1px solid rgba(var(--v-theme-primary), 0.3);
  border-radius: 16px;
  margin-inline: auto;
  aspect-ratio: 297 / 210;
  background: #fff;
  box-shadow: inset 0 0 0 10px #fff, inset 0 0 0 11px rgba(var(--v-theme-primary), 0.18);
  color: #1f2937;
  max-inline-size: 960px;
  text-align: center;
}

.certificate__logo {
  color: rgb(var(--v-theme-primary));
  margin-block-end: clamp(12px, 3vw, 32px);
}

.certificate__kicker {
  margin: 0 0 8px;
  color: rgb(var(--v-theme-primary));
  font-size: clamp(12px, 1.6vw, 15px);
  font-weight: 600;
  letter-spacing: 0.16em;
  text-transform: uppercase;
}

.certificate__line {
  margin: 0;
  color: #6b7280;
  font-size: clamp(13px, 1.8vw, 17px);
}

.certificate__name {
  margin: clamp(6px, 1.5vw, 14px) 0 0;
  font-size: clamp(26px, 5vw, 48px);
  font-weight: 700;
  line-height: 1.2;
}

.certificate__name-km {
  margin: 4px 0 0;
  font-size: clamp(16px, 2.6vw, 24px);
}

.certificate__name + .certificate__line,
.certificate__name-km + .certificate__line {
  margin-block-start: clamp(10px, 2vw, 20px);
}

.certificate__level {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  justify-content: center;
  margin: 8px 0 0;
  font-size: clamp(16px, 2.6vw, 24px);
  font-weight: 600;
  gap: 4px 12px;
}

.certificate__code {
  color: rgb(var(--v-theme-primary));
  font-size: 1.4em;
  font-weight: 700;
}

.certificate__level-km {
  color: #6b7280;
  font-weight: 500;
}

.certificate__footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  padding-block-start: 16px;
  border-block-start: 1px solid #e5e7eb;
  margin-block-start: auto;
  font-size: clamp(12px, 1.6vw, 15px);
  gap: 12px;
  inline-size: 100%;
  text-align: start;

  div {
    display: flex;
    flex-direction: column;
    gap: 2px;
  }
}

.certificate__label {
  color: #6b7280;
  font-size: 0.85em;
}

.certificate__number {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  letter-spacing: 0.04em;
}

// Phone: too narrow for the A4 shape, the card grows with its text
@media (max-width: 600px) {
  .certificate {
    aspect-ratio: auto;
    gap: 4px;
  }

  .certificate__footer {
    margin-block-start: 24px;
  }
}

@media print {
  .certificate-page {
    padding: 0;
    background: #fff;
  }

  .certificate-page__bar {
    display: none;
  }

  .certificate {
    border: none;
    border-radius: 0;
    block-size: 100vh;
    box-shadow: inset 0 0 0 14mm #fff, inset 0 0 0 calc(14mm + 1px) rgba(42, 91, 215, 0.35);
    inline-size: 100vw;
    max-inline-size: none;
    padding: 24mm 28mm;
    print-color-adjust: exact;
    -webkit-print-color-adjust: exact;
  }
}
</style>
