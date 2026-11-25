<script setup>
import FightFighter from "@/components/games/typing-fight/FightFighter.vue";
import { typingFightRoute } from "@/utils/studentRoutes";

/** The Typing Fight card on the Home tab: the two fighters, a short line, my best, and "Play". */
defineProps({
  // { best_wpm, wins, games } from the dashboard (T80)
  best: { type: Object, default: null },
});
</script>

<template>
  <section class="fight-card" aria-labelledby="fight-card-title">
    <div class="fight-card__art" aria-hidden="true">
      <span class="fight-card__tag">{{ $t("Game") }}</span>
      <FightFighter team="blue" class="fight-card__fighter" />
      <FightFighter team="orange" mirror class="fight-card__fighter" />
    </div>
    <div class="fight-card__info">
      <div>
        <h2 id="fight-card-title" class="fight-card__title">{{ $t("Typing Fight") }}</h2>
        <p class="fight-card__sub">{{ $t("Type English words fast to win the fight.") }}</p>
        <p v-if="best?.games" class="fight-card__best">
          {{ $t("Your best: {wpm} words a minute · {wins} wins", { wpm: best.best_wpm, wins: best.wins }) }}
        </p>
      </div>
      <RouterLink :to="typingFightRoute()" class="fight-card__play">{{ $t("Play the game") }}</RouterLink>
    </div>
  </section>
</template>

<style lang="scss" scoped>
.fight-card {
  overflow: hidden;
  border: 1.5px solid var(--rien-line);
  border-radius: 16px;
}

.fight-card__art {
  position: relative;
  display: flex;
  justify-content: center;
  align-items: flex-end;
  gap: 4px;
  block-size: 124px;
  padding-block-end: 6px;
  background: var(--rien-blue-soft);
}

.fight-card__tag {
  position: absolute;
  inset-block-start: 10px;
  inset-inline-start: 12px;
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--rien-orange-soft);
  color: var(--rien-orange-text);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.05em;
  text-transform: uppercase;
}

.fight-card__fighter {
  inline-size: 80px;
}

.fight-card__info {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 16px;
}

.fight-card__info > div {
  flex: 1;
  min-inline-size: 0;
}

.fight-card__title {
  font-size: 17px;
  font-weight: 700;
}

.fight-card__sub {
  color: var(--rien-grey);
  font-size: 14px;
}

.fight-card__best {
  margin-block-start: 4px !important;
  color: var(--rien-grey);
  font-size: 13px;
  font-variant-numeric: tabular-nums;
}

// Not the main button of Home ("Continue" is): a blue outline
.fight-card__play {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-block-size: 44px;
  padding: 0 22px;
  border-radius: 999px;
  box-shadow: inset 0 0 0 1.5px var(--rien-blue);
  color: var(--rien-blue) !important;
  font-weight: 600;
  text-decoration: none;

  &:hover {
    background: var(--rien-blue-soft);
  }
}
</style>
