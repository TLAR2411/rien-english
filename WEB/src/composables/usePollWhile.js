import { onBeforeUnmount, watch } from "vue";

/**
 * Calls `reload` every `every` ms while `isWaiting()` is true, e.g. while the AI
 * checks a writing. Stops by itself after `maxTries`, or when the page closes.
 *
 *   usePollWhile(() => writing.value?.ai_status === "checking", load);
 */
export function usePollWhile(isWaiting, reload, { every = 3000, maxTries = 40 } = {}) {
  let timer = null;
  let tries = 0;

  const stop = () => {
    clearTimeout(timer);
    timer = null;
  };

  const tick = async () => {
    timer = null;
    if (!isWaiting() || tries >= maxTries) return;
    tries += 1;
    try {
      await reload();
    } finally {
      if (isWaiting() && tries < maxTries) timer = setTimeout(tick, every);
    }
  };

  watch(
    isWaiting,
    (waiting) => {
      if (waiting && !timer) {
        tries = 0;
        timer = setTimeout(tick, every);
      }
      if (!waiting) stop();
    },
    { immediate: true },
  );

  onBeforeUnmount(stop);
}
