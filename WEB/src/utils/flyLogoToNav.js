// After login: the logo on the loading screen flies from the centre of the
// screen into the logo in the top bar (or admin sidebar), marked data-nav-logo.
//
// The login page is removed when the next page opens, so the flying logo is a
// copy on <body> that outlives it:
//   1. startLogoFlight(fromEl) - before redirect: put a copy over the loading logo
//   2. it waits for the top-bar logo to appear, then flies + shrinks into it
//   3. no visible top-bar logo -> it just fades out (right away, no waiting)

const TARGET_SELECTOR = "[data-nav-logo]";
const WAIT_FOR_TARGET_MS = 2500;
const FLY_MS = 700;

const isVisible = (el) => {
  const r = el.getBoundingClientRect();

  return r.width > 0 && r.height > 0 && r.right > 0 && r.left < window.innerWidth;
};

const isReady = (el) => (el.tagName === "IMG" ? el.complete : true);

const waitForTarget = () =>
  new Promise((resolve) => {
    const start = performance.now();

    const check = () => {
      const all = [...document.querySelectorAll(TARGET_SELECTOR)];
      const el = all.find(isVisible);
      if (el && isReady(el)) return resolve(el);
      // The new page is there but every landing spot is hidden: stop waiting
      if (all.length && !el && !document.querySelector(".login-logo-screen")) return resolve(null);
      if (performance.now() - start > WAIT_FOR_TARGET_MS) return resolve(null);
      requestAnimationFrame(check);
    };

    check();
  });

// A still copy of the logo (no draw animation), placed exactly over fromEl
const makeGhost = (fromEl, from) => {
  const ghost = fromEl.cloneNode(true);

  ghost.classList.remove("brand-logo--animated");
  ghost.removeAttribute("height");
  ghost.setAttribute("aria-hidden", "true");
  Object.assign(ghost.style, {
    position: "fixed",
    left: `${from.left}px`,
    top: `${from.top}px`,
    width: `${from.width}px`,
    height: `${from.height}px`,
    color: getComputedStyle(fromEl).color,
    zIndex: "3000",
    pointerEvents: "none",
    transformOrigin: "0 0",
    willChange: "transform, opacity",
  });

  return ghost;
};

export function startLogoFlight(fromEl) {
  if (!fromEl) return;
  if (window.matchMedia?.("(prefers-reduced-motion: reduce)").matches) return;

  const from = fromEl.getBoundingClientRect();
  if (!from.width) return;

  const ghost = makeGhost(fromEl, from);
  document.body.appendChild(ghost);

  waitForTarget().then((target) => {
    if (!target) {
      ghost
        .animate([{ opacity: 1 }, { opacity: 0 }], { duration: 300, fill: "forwards" })
        .finished.finally(() => ghost.remove());

      return;
    }

    // Measure now: the page has changed under the copy since it was placed.
    // One scale for both sides keeps the logo's shape; centre it on the target.
    const to = target.getBoundingClientRect();
    const scale = to.height / from.height;
    const dx = to.left + to.width / 2 - (from.left + (from.width * scale) / 2);
    const dy = to.top - from.top;

    target.style.visibility = "hidden";

    const flight = ghost.animate(
      [
        { transform: "translate(0, 0) scale(1)" },
        { transform: `translate(${dx * 0.55}px, ${dy * 0.35}px) scale(${((1 + scale) / 2) * 1.04})`, offset: 0.55 },
        { transform: `translate(${dx}px, ${dy}px) scale(${scale})` },
      ],
      { duration: FLY_MS, easing: "cubic-bezier(0.65, 0, 0.35, 1)", fill: "forwards" },
    );

    flight.finished.finally(() => {
      target.style.visibility = "";
      ghost.remove();
    });
  });
}
