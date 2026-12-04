import { createTelegramLink, disconnectTelegram, getTelegramStatus, setTelegramReminders } from "@/services/site";

const CHECK_EVERY_MS = 3000;
const WAIT_AT_MOST_MS = 3 * 60 * 1000;

/**
 * Connect Telegram in Me (T72).
 * The link to the bot is made when the page opens, so tapping "Connect" opens
 * Telegram at once (phones block windows opened after waiting for the API).
 * While the student is in Telegram, the status is checked every few seconds
 * (and when they come back to this tab) until it says "connected".
 * Connected: the daily reminder switch (T73).
 */
export function useTelegramConnect() {
  const status = ref(null); // { enabled, connected, connected_at, bot_username }
  const link = ref(null); // { url, expires_at }
  const isWaiting = ref(false);
  const isBusy = ref(false);

  let timer = null;
  let waitUntil = 0;

  const isEnabled = computed(() => Boolean(status.value?.enabled));
  const isConnected = computed(() => Boolean(status.value?.connected));

  const prepareLink = async () => {
    link.value = null;
    try {
      link.value = await createTelegramLink();
    } catch {
      // no link: "Connect" makes one when tapped
    }
  };

  const load = async () => {
    try {
      status.value = await getTelegramStatus();
    } catch {
      status.value = null; // the row stays hidden
    }
    if (isEnabled.value && !isConnected.value) await prepareLink();
  };

  const stopWaiting = () => {
    clearTimeout(timer);
    timer = null;
    isWaiting.value = false;
  };

  const check = async () => {
    if (!isWaiting.value) return;
    clearTimeout(timer);
    try {
      status.value = await getTelegramStatus();
    } catch {
      // try again below
    }
    if (isConnected.value || Date.now() > waitUntil) return stopWaiting();
    timer = setTimeout(check, CHECK_EVERY_MS);
  };

  const startWaiting = () => {
    isWaiting.value = true;
    waitUntil = Date.now() + WAIT_AT_MOST_MS;
    clearTimeout(timer);
    timer = setTimeout(check, CHECK_EVERY_MS);
  };

  /** Click on "Connect": the link opens Telegram; an old (or missing) link is made again first. */
  const open = async (event) => {
    const isOld = !link.value || new Date(link.value.expires_at) <= new Date();
    if (isOld) {
      event.preventDefault();
      isBusy.value = true;
      try {
        link.value = await createTelegramLink();
        window.location.href = link.value.url;
      } catch {
        return; // no link now: the student can tap again
      } finally {
        isBusy.value = false;
      }
    }
    startWaiting();
  };

  /** Daily reminder on / off (the switch moves at once; back if the API says no). */
  const setReminders = async (on) => {
    const before = status.value.reminders;
    status.value = { ...status.value, reminders: on };
    try {
      status.value = await setTelegramReminders(on);
    } catch {
      status.value = { ...status.value, reminders: before };
    }
  };

  const disconnect = async () => {
    isBusy.value = true;
    try {
      status.value = await disconnectTelegram();
      await prepareLink();
    } finally {
      isBusy.value = false;
    }
  };

  // Back from Telegram: check at once
  const onVisible = () => document.visibilityState === "visible" && check();

  onMounted(() => {
    load();
    document.addEventListener("visibilitychange", onVisible);
  });
  onBeforeUnmount(() => {
    stopWaiting();
    document.removeEventListener("visibilitychange", onVisible);
  });

  return { status, link, isEnabled, isConnected, isWaiting, isBusy, open, setReminders, disconnect };
}
