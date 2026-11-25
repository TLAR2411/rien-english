import { api } from "@/utils/api";

/*
 * Live connection to Laravel Reverb (T81) — used by "Typing Fight with a friend" (T82).
 *
 *   const echo = await getEcho();            // null when Reverb is not set up (no VITE_REVERB_APP_KEY)
 *   echo.join(`fight.${code}`)               // presence channel: here / joining / leaving
 *     .listen(".fight.updated", (e) => …)    // events sent by Laravel
 *     .whisper("typing", { letter: 3 });     // small messages straight to the other player
 *   closeEcho();                              // when leaving the game
 *
 * Before joining a channel, the browser asks Laravel (POST /api/web/broadcasting/auth)
 * with the normal login token, through the same `api` helper as every other call.
 * The libraries load only when this is first used, so other pages stay fast.
 * Values come from WEB/.env (VITE_REVERB_*), the same as REVERB_* in API/.env.
 */

let echo = null;

const env = import.meta.env;
const scheme = env.VITE_REVERB_SCHEME || "https";

/** Is the live connection set up for this website? */
export const hasLiveConnection = () => Boolean(env.VITE_REVERB_APP_KEY);

export async function getEcho() {
  if (echo) return echo;
  if (!hasLiveConnection()) return null;

  const [{ default: Echo }, { default: Pusher }] = await Promise.all([import("laravel-echo"), import("pusher-js")]);

  echo = new Echo({
    broadcaster: "reverb",
    key: env.VITE_REVERB_APP_KEY,
    wsHost: env.VITE_REVERB_HOST,
    wsPort: Number(env.VITE_REVERB_PORT || 80),
    wssPort: Number(env.VITE_REVERB_PORT || 443),
    forceTLS: scheme === "https",
    enabledTransports: ["ws", "wss"],
    Pusher,
    // Ask Laravel if this user may join the channel (logged in with the token)
    authorizer: (channel) => ({
      authorize: (socketId, callback) => {
        api
          .post("broadcasting/auth", { socket_id: socketId, channel_name: channel.name }, { silent: true })
          .then((response) => callback(null, response.data))
          .catch((error) => callback(error, null));
      },
    }),
  });

  return echo;
}

/** Close the live connection (leaving the game, logging out). */
export function closeEcho() {
  echo?.disconnect();
  echo = null;
}
