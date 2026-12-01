<script setup>
import { useLearningSounds } from "@/composables/useLearningSounds";
import { useTelegramConnect } from "@/composables/useTelegramConnect";
import { useAuthStore } from "@/stores/authStore";
import { useStudentLevelStore } from "@/stores/studentLevelStore";
import { privacyRoute } from "@/utils/siteRoutes";
import { myWordsRoute, placementRoute, typingFightRoute } from "@/utils/studentRoutes";

/**
 * "Me" tab: who I am, my level (change it here), placement test, My words,
 * reminders on Telegram, website language, sounds on / off (this device), privacy policy and log out.
 */
definePage({
  meta: {
    title: "Me",
    layout: "student",
    requiresAuth: true,
  },
});

const auth = useAuthStore();
const levelStore = useStudentLevelStore();
const { locale } = useI18n({ useScope: "global" });

onMounted(() => levelStore.loadLevels().catch(() => {}));

const name = computed(() => auth.user?.name_en || auth.user?.name_kh || "");
const initial = computed(() => name.value.trim().charAt(0).toUpperCase() || "?");
const levelName = (level) => (locale.value === "km" && level.name_km ? level.name_km : level.name);

const isLevelOpen = ref(false);
const isSavingLevel = ref(false);
const chooseLevel = async (level) => {
  if (level.id === levelStore.levelId) return (isLevelOpen.value = false);
  isSavingLevel.value = true;
  try {
    await levelStore.setLevel(level.id);
    isLevelOpen.value = false;
  } finally {
    isSavingLevel.value = false;
  }
};

// Reminders on Telegram (T72): connect / disconnect; hidden when the bot is not set up
const telegram = useTelegramConnect();

const LANGUAGES = [
  { value: "km", label: "ខ្មែរ" },
  { value: "en", label: "English" },
];
const setLanguage = (value) => {
  locale.value = value;
  auth.saveLocale(value);
};

// Sounds (T90): one switch for right / wrong / lesson done; turning it on plays a sample
const sounds = useLearningSounds();
const setSounds = (on) => {
  sounds.isOn.value = on;
  sounds.play("right");
};

const isLoggingOut = ref(false);
const logout = async () => {
  isLoggingOut.value = true;
  try {
    await auth.logout();
  } finally {
    isLoggingOut.value = false;
  }
};
</script>

<template>
  <section class="me">
    <header>
      <h1 class="me__title">{{ $t("Me") }}</h1>
    </header>

    <div class="me__profile">
      <span class="me__avatar" aria-hidden="true">{{ initial }}</span>
      <span class="me__who">
        <span class="me__name">{{ name }}</span>
        <span v-if="auth.user?.email" class="me__email">{{ auth.user.email }}</span>
      </span>
    </div>

    <!-- Learning -->
    <section class="me__group" :aria-labelledby="'me-learning'">
      <h2 id="me-learning" class="me__label">{{ $t("Learning") }}</h2>

      <button
        type="button"
        class="me__row"
        :aria-expanded="isLevelOpen"
        @click="isLevelOpen = !isLevelOpen"
      >
        <span class="me__row-text">
          <span class="me__row-title">{{ $t("My level") }}</span>
          <span class="me__row-sub">
            <template v-if="levelStore.level">{{ levelStore.level.code }} · {{ levelName(levelStore.level) }}</template>
            <template v-else>{{ $t("Not chosen yet") }}</template>
          </span>
        </span>
        <span class="me__row-action">
          {{ $t("Change") }}
          <VIcon :icon="isLevelOpen ? 'tabler-chevron-up' : 'tabler-chevron-down'" size="18" />
        </span>
      </button>
      <div v-if="isLevelOpen" class="me__levels" role="radiogroup" :aria-label="$t('My level')">
        <button
          v-for="level in levelStore.levels"
          :key="level.id"
          type="button"
          role="radio"
          class="me__level"
          :class="{ 'is-on': level.id === levelStore.levelId }"
          :aria-checked="level.id === levelStore.levelId"
          :disabled="isSavingLevel"
          @click="chooseLevel(level)"
        >
          <span class="me__level-code">{{ level.code }}</span>
          <span>{{ levelName(level) }}</span>
        </button>
      </div>

      <RouterLink :to="placementRoute()" class="me__row">
        <span class="me__row-text">
          <span class="me__row-title">{{ $t("Placement test") }}</span>
          <span class="me__row-sub">{{ $t("Not sure? A short test finds your level.") }}</span>
        </span>
        <VIcon icon="tabler-chevron-right" size="20" class="me__chevron" />
      </RouterLink>

      <RouterLink :to="myWordsRoute()" class="me__row">
        <span class="me__row-text">
          <span class="me__row-title">{{ $t("My words") }}</span>
          <span class="me__row-sub">{{ $t("Words you saved in lessons, with sound.") }}</span>
        </span>
        <VIcon icon="tabler-chevron-right" size="20" class="me__chevron" />
      </RouterLink>
      <RouterLink :to="typingFightRoute()" class="me__row">
        <span class="me__row-text">
          <span class="me__row-title">{{ $t("Typing Fight") }}</span>
          <span class="me__row-sub">{{ $t("Type English words fast to win the fight.") }}</span>
        </span>
        <VIcon icon="tabler-chevron-right" size="20" class="me__chevron" />
      </RouterLink>
    </section>

    <!-- Reminders on Telegram -->
    <section v-if="telegram.isEnabled.value" class="me__group" aria-labelledby="me-reminders">
      <h2 id="me-reminders" class="me__label">{{ $t("Reminders") }}</h2>

      <div v-if="telegram.isConnected.value" class="me__row me__row--static">
        <span class="me__row-text">
          <span class="me__row-title">
            Telegram
            <VIcon icon="tabler-circle-check-filled" size="18" class="me__ok" />
          </span>
          <span class="me__row-sub">{{ $t("Connected. You get a short reminder on days you have not learned yet.") }}</span>
        </span>
        <button type="button" class="me__row-action me__text-btn" :disabled="telegram.isBusy.value" @click="telegram.disconnect">
          {{ $t("Disconnect") }}
        </button>
      </div>

      <!-- Daily reminder on / off (T73) -->
      <label v-if="telegram.isConnected.value" class="me__row me__row--static">
        <span class="me__row-text">
          <span class="me__row-title">{{ $t("Daily reminder") }}</span>
          <span class="me__row-sub">
            {{
              telegram.status.value.reminders_on
                ? $t("At {time}, only on days you have not learned yet.", { time: telegram.status.value.reminder_time })
                : $t("Reminders are paused for now.")
            }}
          </span>
        </span>
        <VSwitch
          :model-value="telegram.status.value.reminders"
          color="primary"
          inset
          hide-details
          density="compact"
          :aria-label="$t('Daily reminder')"
          class="flex-grow-0"
          @update:model-value="telegram.setReminders"
        />
      </label>

      <a
        v-else
        :href="telegram.link.value?.url ?? '#'"
        target="_blank"
        rel="noopener"
        class="me__row"
        @click="telegram.open"
      >
        <span class="me__row-text">
          <span class="me__row-title">Telegram</span>
          <span class="me__row-sub">
            {{
              telegram.isWaiting.value
                ? $t("Press Start in Telegram, then come back here.")
                : $t("Get a short reminder on days you have not learned yet.")
            }}
          </span>
        </span>
        <span class="me__row-action">
          <VProgressCircular v-if="telegram.isWaiting.value || telegram.isBusy.value" indeterminate size="18" width="2" />
          <template v-else>
            <VIcon icon="tabler-brand-telegram" size="18" />
            {{ $t("Connect") }}
          </template>
        </span>
      </a>
    </section>

    <!-- Language -->
    <section class="me__group" aria-labelledby="me-language">
      <h2 id="me-language" class="me__label">{{ $t("Website language") }}</h2>
      <div class="me__switch" role="group" :aria-label="$t('Website language')">
        <button
          v-for="item in LANGUAGES"
          :key="item.value"
          type="button"
          :class="{ 'is-on': locale === item.value }"
          :aria-pressed="locale === item.value"
          @click="setLanguage(item.value)"
        >
          {{ item.label }}
        </button>
      </div>
    </section>

    <!-- Sounds (kept on this device) -->
    <section class="me__group" aria-labelledby="me-sounds">
      <h2 id="me-sounds" class="me__label">{{ $t("Sounds") }}</h2>
      <label class="me__row me__row--static">
        <span class="me__row-text">
          <span class="me__row-title">{{ $t("Sounds in lessons") }}</span>
          <span class="me__row-sub">{{ $t("A short sound for right and wrong answers, and when you finish a lesson.") }}</span>
        </span>
        <VSwitch
          :model-value="sounds.isOn.value"
          color="primary"
          inset
          hide-details
          density="compact"
          :aria-label="$t('Sounds in lessons')"
          class="flex-grow-0"
          @update:model-value="setSounds"
        />
      </label>
    </section>

    <!-- Account -->
    <section class="me__group" aria-labelledby="me-account">
      <h2 id="me-account" class="me__label">{{ $t("Account") }}</h2>
      <RouterLink :to="privacyRoute()" class="me__row">
        <span class="me__row-title">{{ $t("Privacy policy") }}</span>
        <VIcon icon="tabler-chevron-right" size="20" class="me__chevron" />
      </RouterLink>
      <button type="button" class="me__row me__logout" :disabled="isLoggingOut" @click="logout">
        {{ $t("Log out") }}
      </button>
    </section>
  </section>
</template>

<style lang="scss" scoped>
.me {
  display: flex;
  flex-direction: column;
  gap: 28px;
  max-width: 640px;
  margin-inline: auto;
}

.me__title {
  font-size: clamp(28px, 4vw, 34px);
  font-weight: 700;
  letter-spacing: -0.02em;
}

.me__profile {
  display: flex;
  align-items: center;
  gap: 14px;
}

.me__avatar {
  display: inline-flex;
  flex: 0 0 auto;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: var(--rien-blue-soft);
  color: var(--rien-blue-dark);
  font-size: 22px;
  font-weight: 700;
}

.me__who {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.me__name {
  font-size: 18px;
  font-weight: 700;
}

.me__email {
  overflow: hidden;
  color: var(--rien-grey);
  font-size: 15px;
  text-overflow: ellipsis;
}

.me__group {
  display: flex;
  flex-direction: column;
}

.me__label {
  margin-block-end: 4px !important;
  color: var(--rien-grey) !important;
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.me__row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  width: 100%;
  min-height: 60px;
  padding: 8px 0;
  border: 0;
  border-block-end: 1px solid var(--rien-line);
  background: none;
  color: var(--rien-ink) !important;
  font: inherit;
  text-align: start;
  text-decoration: none;
  cursor: pointer;
}

.me__row-text {
  display: flex;
  flex-direction: column;
}

.me__row-title {
  font-size: 16px;
  font-weight: 600;
}

.me__row-sub {
  color: var(--rien-grey);
  font-size: 14px;
}

.me__row-action {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  color: var(--rien-blue);
  font-size: 15px;
  font-weight: 500;
}

.me__row--static {
  cursor: default;
}

.me__row-title .me__ok {
  margin-inline-start: 4px;
  color: var(--rien-green);
  vertical-align: -3px;
}

.me__text-btn {
  min-height: 44px;
  padding: 0;
  border: 0;
  background: none;
  font: inherit;
  cursor: pointer;

  &:disabled {
    opacity: 0.6;
  }
}

.me__chevron {
  color: var(--rien-grey);
}

.me__levels {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 8px;
  padding-block: 12px;
  border-block-end: 1px solid var(--rien-line);
}

.me__level {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 48px;
  padding: 0 14px;
  border: 1.5px solid var(--rien-line);
  border-radius: 12px;
  background: #fff;
  color: var(--rien-ink);
  font: inherit;
  font-size: 15px;
  text-align: start;
  cursor: pointer;

  &.is-on {
    border-color: var(--rien-blue);
    background: var(--rien-blue-soft);
    font-weight: 600;
  }
}

.me__level-code {
  color: var(--rien-blue);
  font-weight: 700;
}

.me__switch {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  max-width: 360px;
  padding: 3px;
  border-radius: 999px;
  background: var(--rien-bg-alt);

  button {
    min-height: 44px;
    border: 0;
    border-radius: 999px;
    background: transparent;
    color: var(--rien-grey);
    font: inherit;
    font-size: 15px;
    font-weight: 500;
    cursor: pointer;

    &.is-on {
      background: #fff;
      color: var(--rien-ink);
      font-weight: 600;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
    }
  }
}

.me__logout {
  color: var(--rien-red) !important;
  font-weight: 600;
}
</style>
