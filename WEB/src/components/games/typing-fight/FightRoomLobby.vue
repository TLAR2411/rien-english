<script setup>
import FightFighter from "@/components/games/typing-fight/FightFighter.vue";
import { APP_NAME } from "@/utils/brand";
import { typingFightRoute } from "@/utils/studentRoutes";

/**
 * Typing Fight with a friend (T82): the room before the fight.
 * The host shares the 6-letter code (or a link that opens the room); the friend joins;
 * both press Ready and the fight starts. duel = useFightRoom().
 */
const props = defineProps({
  duel: { type: Object, required: true },
});
const emit = defineEmits(["leave"]);

const { t, locale } = useI18n({ useScope: "global" });
const router = useRouter();

const room = computed(() => props.duel.room.value);
const me = computed(() => props.duel.me.value);
const friend = computed(() => props.duel.opponent.value);
const friendName = computed(() => friend.value?.name || t("Your friend"));
const isClosed = computed(() => room.value && !room.value.open);
// The words of this room: a topic, or Mixed (all topics)
const topicLabel = computed(() => {
  const topic = room.value?.topic;
  if (!topic) return t("Mixed — all topics");
  return locale.value === "km" && topic.name_km ? topic.name_km : topic.name_en;
});

const isBusy = ref(false);
const shareLabel = ref("");

// A link that opens this room (the friend logs in first if needed)
const link = computed(() => `${window.location.origin}${router.resolve({ ...typingFightRoute(), query: { room: room.value.code } }).fullPath}`);

const share = async () => {
  const text = t("Fight me in Typing Fight on {name}! Room code: {code}", { name: APP_NAME, code: room.value.code });
  try {
    if (navigator.share) {
      await navigator.share({ title: t("Typing Fight"), text, url: link.value });
      return;
    }
    await navigator.clipboard.writeText(`${text}\n${link.value}`);
    shareLabel.value = t("Link copied");
  } catch {
    shareLabel.value = t("Room code: {code}", { code: room.value.code });
  }
  setTimeout(() => (shareLabel.value = ""), 2500);
};

const ready = async () => {
  isBusy.value = true;
  await props.duel.ready();
  isBusy.value = false;
};
</script>

<template>
  <section class="lobby" aria-labelledby="lobby-title">
    <header class="lobby__head">
      <button type="button" class="lobby__back" :aria-label="$t('Leave room')" @click="emit('leave')">
        <VIcon icon="tabler-chevron-left" size="22" />
      </button>
      <h1 id="lobby-title" class="lobby__title">{{ $t("Play with a friend") }}</h1>
    </header>

    <template v-if="isClosed">
      <p class="lobby__note">{{ $t("This room is closed. Make a new room or ask your friend for a new code.") }}</p>
      <button type="button" class="site-btn" @click="emit('leave')">{{ $t("Back") }}</button>
    </template>

    <template v-else>
      <div class="lobby__code-box">
        <p class="lobby__label">{{ $t("Room code") }}</p>
        <p class="lobby__code" :aria-label="room.code.split('').join(' ')">
          <span v-for="(letter, i) in room.code" :key="i">{{ letter }}</span>
        </p>
        <p class="lobby__topic">
          <VIcon :icon="room.topic?.icon || 'tabler-arrows-shuffle'" size="18" />
          <span :class="{ 'site-km': locale === 'km' && room.topic?.name_km }">{{ topicLabel }}</span>
        </p>
        <button type="button" class="lobby__share" @click="share">
          <VIcon icon="tabler-share" size="20" />
          {{ shareLabel || $t("Share the code") }}
        </button>
      </div>

      <div class="lobby__vs">
        <div class="slot">
          <div class="slot__pic slot__pic--you"><FightFighter team="blue" :idle="false" /></div>
          <b>{{ $t("You") }}</b>
          <span v-if="me?.ready" class="slot__ready">{{ $t("Ready") }}</span>
        </div>
        <span class="lobby__vs-word">VS</span>
        <div class="slot" :class="{ 'slot--empty': !friend }">
          <div class="slot__pic" :class="friend ? 'slot__pic--friend' : 'slot__pic--wait'">
            <FightFighter v-if="friend" team="red" mirror :idle="false" />
            <VIcon v-else icon="tabler-plus" size="26" />
          </div>
          <b>{{ friend ? friendName : $t("Waiting...") }}</b>
          <span v-if="friend?.ready" class="slot__ready">{{ $t("Ready") }}</span>
        </div>
      </div>

      <p v-if="!friend" class="lobby__waiting" aria-live="polite">
        <i />{{ $t("Waiting for your friend to join") }}
      </p>
      <p v-else-if="me?.ready" class="lobby__waiting" aria-live="polite">
        <i />{{ $t("Waiting for {name} to press Ready", { name: friendName }) }}
      </p>
      <p v-else class="lobby__note">{{ $t("Press Ready when you are ready. The fight starts when you both are.") }}</p>

      <p v-if="duel.error.value" class="lobby__error">{{ $t(duel.error.value) }}</p>

      <button v-if="friend && !me?.ready" type="button" class="site-btn lobby__ready" :disabled="isBusy" @click="ready">
        {{ $t("Ready") }}
      </button>
      <p class="lobby__note lobby__note--small">{{ $t("The room closes after 10 minutes.") }}</p>
      <button type="button" class="site-link lobby__leave" @click="emit('leave')">{{ $t("Leave room") }}</button>
    </template>
  </section>
</template>

<style lang="scss" scoped>
.lobby {
  display: flex;
  flex-direction: column;
  gap: 18px;
  max-inline-size: 480px;
  margin-inline: auto;
  text-align: center;
}

.lobby__head {
  display: flex;
  align-items: center;
  gap: 4px;
  margin-inline-start: -10px;
  text-align: start;
}

.lobby__back {
  display: grid;
  place-items: center;
  inline-size: 44px;
  block-size: 44px;
  border: 0;
  border-radius: 22px;
  background: none;
  color: var(--brand-ink);
  cursor: pointer;

  &:hover {
    background: var(--brand-bg-alt);
  }
}

.lobby__title {
  font-size: clamp(24px, 4vw, 28px);
  font-weight: 700;
  letter-spacing: -0.02em;
}

.lobby__code-box {
  display: grid;
  justify-items: center;
  gap: 12px;
}

.lobby__label {
  color: var(--brand-grey);
  font-size: 14px;
  font-weight: 600;
}

.lobby__code {
  display: flex;
  gap: 6px;

  span {
    display: grid;
    place-items: center;
    inline-size: 44px;
    block-size: 56px;
    border-radius: 12px;
    background: var(--brand-bg-alt);
    font-size: 26px;
    font-variant-numeric: tabular-nums;
    font-weight: 800;
  }
}

.lobby__topic {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 12px;
  border-radius: 999px;
  background: var(--brand-blue-soft);
  color: var(--brand-blue);
  font-size: 14px;
  font-weight: 600;
}

.lobby__share {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-block-size: 48px;
  inline-size: 100%;
  border: 0;
  border-radius: 999px;
  background: var(--brand-bg);
  box-shadow: inset 0 0 0 1.5px var(--brand-blue);
  color: var(--brand-blue);
  font: inherit;
  font-weight: 600;
  cursor: pointer;

  &:hover {
    background: var(--brand-blue-soft);
  }
}

.lobby__vs {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 16px;
}

.lobby__vs-word {
  color: var(--brand-grey);
  font-size: 14px;
  font-weight: 800;
}

.slot {
  display: grid;
  justify-items: center;
  gap: 4px;
  inline-size: 110px;
  font-size: 14px;

  b {
    max-inline-size: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  &--empty b {
    color: var(--brand-grey);
    font-weight: 500;
  }
}

.slot__pic {
  display: grid;
  place-items: center;
  inline-size: 72px;
  block-size: 72px;
  overflow: hidden;
  border-radius: 50%;

  :deep(.fighter) {
    inline-size: 78px;
    margin-block-start: 30px;
  }

  &--you {
    background: var(--brand-blue-soft);
  }

  &--friend {
    background: var(--brand-red-soft);
  }

  &--wait {
    border: 2px dashed var(--brand-line);
    color: var(--brand-grey);
  }
}

.slot__ready {
  padding: 1px 10px;
  border-radius: 999px;
  background: #e8f6ee;
  color: var(--brand-green);
  font-size: 12px;
  font-weight: 700;
}

.lobby__waiting {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 8px;
  color: var(--brand-grey);
  font-size: 14px;

  i {
    inline-size: 8px;
    block-size: 8px;
    border-radius: 50%;
    background: var(--brand-green);
    animation: lobby-pulse 1.4s ease-in-out infinite;
  }
}

.lobby__note {
  color: var(--brand-grey);
  font-size: 14px;

  &--small {
    font-size: 13px;
  }
}

.lobby__error {
  color: var(--brand-red);
  font-size: 14px;
}

.lobby__ready {
  inline-size: 100%;
}

.lobby__leave {
  justify-self: center;
  align-self: center;
  border: 0;
  background: none;
  font: inherit;
  cursor: pointer;
}

@keyframes lobby-pulse {
  50% { opacity: 0.25; }
}

@media (prefers-reduced-motion: reduce) {
  .lobby__waiting i {
    animation: none;
  }
}
</style>
