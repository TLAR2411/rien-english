/**
 * The body of a Typing Fight boxer, worked out from a few numbers (a "pose").
 *
 * A pose says where the hips are, how far the body leans, where each glove and foot should be.
 * `buildFrame` then finds the elbows and knees (two-bone "IK": like a real arm, the elbow bends
 * so the hand reaches the target), so the boxer always moves like a person.
 *
 * The drawing faces right in a 120 × 170 box; the floor is at y = 162.
 * Every move / idle / KO / win is a set of changes ("deltas") added to the GUARD pose.
 * Strikes move like a person: a small "get ready" first, the hips and shoulders turn into the
 * blow (`turn`), then the body settles back into the guard (a little past it, then home).
 */

const BONES = { torso: 46, upperArm: 20, foreArm: 19, thigh: 32, shin: 32 };

/** Standing guard: knees a little bent, gloves up by the chin. */
export const GUARD = {
  shiftX: 0, // whole boxer steps forward (+) / back (−), feet too
  lift: 0, // whole boxer up in the air (hop)
  hipX: 58,
  hipY: 104,
  lean: 8, // body lean in degrees, + = forward
  head: 0, // head tilt in degrees, + = chin down
  turn: 0, // hips and shoulders turn: + = back shoulder comes forward (cross), − = front shoulder (jab)
  front: { x: 19, y: -7 }, // front wrist, from the front shoulder
  back: { x: 13, y: -13 }, // back wrist, from the back shoulder
  frontFoot: { x: 80, y: 157 },
  backFoot: { x: 34, y: 157 },
};

const k = (at, pose = {}, ease = "smooth") => ({ at, pose, ease });

const JAB = { shiftX: 5, hipX: 4, lean: 7, head: -2, turn: -3, front: { x: 21, y: 8 }, back: { x: -2, y: 2 } };
const CROSS = { shiftX: 6, hipX: 6, lean: 12, turn: 7, front: { x: -9, y: 9 }, back: { x: 24, y: 14 }, backFoot: { x: 4, y: -3 } };

/** Get ready (before a blow): the weight drops a little and the hitting side pulls back. */
const LOAD_FRONT = { shiftX: -1, hipY: 2, lean: -2, turn: 2, front: { x: -4, y: 2 } };
const LOAD_BACK = { shiftX: -1, hipY: 2, lean: -3, turn: -3, back: { x: -4, y: 1 } };

// ── Kun Khmer (Khmer boxing) strikes: elbows and knees at close range, kicks from the hip ──

/** Front elbow: the arm folds, the elbow swings across at head height, the body turns into it. */
const ELBOW = { shiftX: 8, hipX: 5, lean: 14, head: -3, turn: -3, front: { x: -17, y: -3 }, back: { x: -3, y: 3 } };
/** Back elbow: the same with the far arm, the back heel turns. */
const ELBOW_BACK = { shiftX: 9, hipX: 6, lean: 16, turn: 8, front: { x: -8, y: 8 }, back: { x: -15, y: 1 }, backFoot: { x: 4, y: -3 } };
/** Hands pull the other boxer's neck down (the clinch) … */
const CLINCH = { shiftX: 6, hipX: 4, lean: 2, front: { x: 14, y: -4 }, back: { x: 20, y: -1 } };
/** … and the knee drives up into the body. */
const KNEE = {
  ...CLINCH, shiftX: 8, hipX: 7, hipY: -2, lean: -6, front: { x: 13, y: 4 }, back: { x: 19, y: 6 },
  frontFoot: { x: -1, y: -27 }, backFoot: { x: 2, y: -2 },
};
/** Push kick: the front foot pushes straight out at the belly, the body leans back. */
const TEEP = { shiftX: 3, hipX: -4, lean: -16, head: 4, front: { x: -4, y: -2 }, back: { x: -2, y: 2 }, frontFoot: { x: 27, y: -58 } };
const TEEP_LOAD = { hipX: -2, lean: -6, frontFoot: { x: 2, y: -30 } };

// ── The final hit (the end of a fight with a winner) ──

const CHARGE = { shiftX: -8, hipY: 9, lean: -4, head: 4, front: { x: -12, y: 10 }, back: { x: -10, y: 12 } };
const FLY_LOAD = { ...CLINCH, shiftX: 14, hipY: 12, lean: 8 };
/** Flying knee: jump, both hands pull down, the knee goes up to the chin. */
const FLYING_KNEE = {
  shiftX: 20, lift: 22, hipX: 6, hipY: -8, lean: -4, head: -6,
  front: { x: 14, y: 4 }, back: { x: 18, y: 6 }, frontFoot: { x: 1, y: -39 }, backFoot: { x: 4, y: -9 },
};
const stepped = (pose, shiftX) => ({ ...pose, shiftX });

/** Round kick to the head: the body leans far back, the arm on the kicking side swings down. */
const KICK_LOAD = { shiftX: 2, hipX: -3, lean: -8, frontFoot: { x: 10, y: -44 }, front: { x: -12, y: 10 } };
const ROUND_KICK = {
  shiftX: 4, hipX: -6, lean: -22, head: 6, turn: -4,
  frontFoot: { x: 30, y: -80 }, front: { x: -30, y: 26 }, back: { x: -2, y: 3 },
};

/** A strong left hand after the right: the body turns back the other way into it. */
const LEFT_HAND = { ...JAB, lean: 11, head: -3, turn: -6 };

/**
 * The ultimate, a clean combo of 4 blows: power up, right hand, left hand, a round kick to the
 * head, then one big flying knee. `slowFrom` (finisher only) = the arena plays the jump of the
 * flying knee in slow motion. `hits` = when each blow lands (part of `ms`), the strike and how the
 * other boxer reacts; the last one is the big blow.
 */
const ultimateCombo = (ms, slowFrom) => ({
  ms,
  face: "fierce",
  slowFrom,
  hits: [
    { at: 0.34, strike: "cross", react: "hitTurn" },
    { at: 0.47, strike: "jab", react: "hit" },
    { at: 0.62, strike: "kick", react: "hitTurn" },
    { at: 0.82, strike: "flyingKnee" },
  ],
  keys: [
    k(0),
    k(0.18, CHARGE, "out"),
    k(0.25, { ...CHARGE, hipY: 11, head: 6 }),
    // Right hand (the back hand), then the left hand (the front hand)
    k(0.29, stepped(LOAD_BACK, 8)),
    k(0.34, stepped(CROSS, 12), "out"),
    k(0.4, stepped(LOAD_FRONT, 12)),
    k(0.47, stepped(LEFT_HAND, 13), "out"),
    // A small step back to make room for the kick
    k(0.54, stepped(KICK_LOAD, 8)),
    k(0.62, stepped(ROUND_KICK, 9), "out"),
    k(0.69, { shiftX: 8, frontFoot: { x: 8, y: -24 } }),
    k(0.74, FLY_LOAD),
    k(0.82, FLYING_KNEE, "out"),
    k(0.91, { ...FLYING_KNEE, shiftX: 18, lift: 12 }),
    k(1),
  ],
});

/** In the middle of a fight (super combo): it must fit in FIGHT.ultimateMs. */
export const ULTIMATE = ultimateCombo(2550);

/** The blow that ends the fight: the same combo, a little heavier, the flying knee in slow motion. */
export const FINISHER = ultimateCombo(2900, 0.74);

/** Before the fight: a short bow with the gloves together, to honour the teacher (like the kun kru). */
const BOW = { hipY: 6, lean: 20, head: 14, front: { x: -9, y: -7 }, back: { x: 2, y: -2 } };
const BOW_UP = { lean: -2, head: -4, front: { x: -9, y: -9 }, back: { x: 2, y: -4 } };

/** A blow: get ready, strike, then back to the guard (a little past it, then home). */
const blow = (load, strike, hitAt) => [k(0), k(hitAt * 0.45, load), k(hitAt, strike, "out"), k(1, {}, "settle")];

// ── Hit reactions ──

/** Hit on the head: the head snaps back first, the body follows, then the guard comes back up. */
const HEAD_SNAP = { shiftX: -8, hipX: -3, hipY: 3, lean: -15, head: -26, turn: 2, front: { x: -6, y: -5 }, back: { x: -4, y: -3 } };
/** Hit on the side of the head: the chin turns down, the gloves come up to cover. */
const HEAD_TURN = { shiftX: -6, hipX: -2, hipY: 4, lean: 6, head: 20, turn: -4, front: { x: -8, y: -9 }, back: { x: -2, y: -7 } };
/** Hit in the body (knee, push kick): the body folds forward, the gloves drop to the belly. */
const BODY_FOLD = {
  shiftX: -8, hipX: -4, hipY: 6, lean: 24, head: 10,
  front: { x: -9, y: 13 }, back: { x: -7, y: 15 }, frontFoot: { x: -3, y: 0 },
};
const reaction = (pose, ms) => ({
  ms,
  face: "hurt",
  keys: [
    k(0),
    k(0.2, pose, "out"),
    // Coming back: the body is still a little behind, the head is almost back
    k(0.55, { ...pose, shiftX: pose.shiftX * 0.7, lean: pose.lean * 0.35, head: pose.head * 0.25, hipY: pose.hipY * 0.6 }),
    k(1, {}, "settle"),
  ],
});

// ── Small habits of a boxer waiting (the parent plays one now and then) ──

/**
 * Footwork: step `dist` forward (+) or back (−), wait, then step home. Like a person, the foot on
 * the side you go to moves first and the other one follows (forward: front foot first).
 * Positions here are on the floor; the keys turn them into shiftX + foot changes.
 */
const footwork = (dist, ms) => {
  const at = (t, hip, front, back, ease = "smooth") =>
    k(t, {
      shiftX: hip * dist,
      hipY: front.up || back.up ? -1 : 1.5, // a little lighter while a foot is up, a small dip on landing
      frontFoot: { x: (front.x - hip) * dist, y: -(front.up ?? 0) },
      backFoot: { x: (back.x - hip) * dist, y: -(back.up ?? 0) },
    }, ease);
  // (foot that moves first, the other foot) → [front foot, back foot]. Going forward the front foot
  // moves first, going back the back foot; coming home it is the other way round.
  const out = dist > 0 ? (lead, trail) => [lead, trail] : (lead, trail) => [trail, lead];
  const home = dist > 0 ? (lead, trail) => [trail, lead] : (lead, trail) => [lead, trail];

  return {
    ms,
    face: "normal",
    keys: [
      k(0),
      at(0.13, 0.25, ...out({ x: 0.6, up: 6 }, { x: 0 })),
      at(0.25, 0.5, ...out({ x: 1 }, { x: 0 }), "in"),
      at(0.37, 0.85, ...out({ x: 1 }, { x: 0.6, up: 5 })),
      at(0.47, 1, { x: 1 }, { x: 1 }, "in"),
      at(0.58, 1, { x: 1 }, { x: 1 }),
      // Home again: now the other foot leads
      at(0.7, 0.75, ...home({ x: 0.4, up: 6 }, { x: 1 })),
      at(0.8, 0.5, ...home({ x: 0 }, { x: 1 }), "in"),
      at(0.91, 0.15, ...home({ x: 0 }, { x: 0.4, up: 5 })),
      k(1, {}, "in"),
    ],
  };
};
const STEP_IN = footwork(11, 1300);
const STEP_BACK = footwork(-16, 1400);

/** A fake jab: half a jab, quick, to test the other boxer. */
const FEINT = { ms: 420, face: "fierce", keys: [k(0), k(0.3, { shiftX: 2, lean: 4, head: -1, turn: -2, front: { x: 9, y: 4 } }, "out"), k(1, {}, "settle")] };
/** The front knee comes up (to check a kick), stays a moment, goes down. */
const KNEE_UP = { hipY: -1, lean: -3, front: { x: 1, y: -2 }, frontFoot: { x: -5, y: -22 } };
const KNEE_CHECK = { ms: 760, face: "normal", keys: [k(0), k(0.3, KNEE_UP, "out"), k(0.62, KNEE_UP), k(1, {}, "in")] };
/** Tap the gloves together twice. */
const TAP = { front: { x: -6, y: -1 }, back: { x: 6, y: -2 } };
const GLOVE_TAP = { ms: 560, face: "normal", keys: [k(0), k(0.25, TAP, "out"), k(0.42, { front: { x: -2 }, back: { x: 2 } }), k(0.62, TAP, "out"), k(1)] };

/** Footwork (most of the habits: a boxer keeps moving his feet) and the other small habits. */
export const STEPS = ["stepIn", "stepBack"];
export const HABITS = ["feint", "kneeCheck", "gloveTap"];

/** Short moves played over the guard. `ms` = how long, `face` = the face during the move. */
export const MOVES = {
  jab: { ms: 300, face: "fierce", keys: blow(LOAD_FRONT, JAB, 0.38) },
  cross: { ms: 340, face: "fierce", keys: blow(LOAD_BACK, CROSS, 0.42) },
  elbow: { ms: 340, face: "fierce", keys: blow(LOAD_FRONT, ELBOW, 0.42) },
  elbowBack: { ms: 360, face: "fierce", keys: blow(LOAD_BACK, ELBOW_BACK, 0.44) },
  knee: { ms: 440, face: "fierce", keys: [k(0), k(0.25, CLINCH, "out"), k(0.5, KNEE, "out"), k(0.7, CLINCH), k(1, {}, "settle")] },
  teep: {
    ms: 400,
    face: "fierce",
    keys: [k(0), k(0.25, TEEP_LOAD, "out"), k(0.45, TEEP, "out"), k(0.7, TEEP_LOAD), k(1, {}, "settle")],
  },
  kick: {
    ms: 420,
    face: "fierce",
    keys: [k(0), k(0.28, KICK_LOAD, "out"), k(0.5, ROUND_KICK, "out"), k(0.75, { shiftX: 2, frontFoot: { x: 8, y: -24 } }), k(1, {}, "settle")],
  },
  // Super: elbow, elbow, then a knee in the clinch
  special: {
    ms: 640,
    face: "fierce",
    keys: [
      k(0), k(0.16, ELBOW, "out"), k(0.26), k(0.42, ELBOW_BACK, "out"),
      k(0.56, CLINCH), k(0.74, KNEE, "out"), k(0.86, CLINCH), k(1, {}, "settle"),
    ],
  },
  hit: reaction(HEAD_SNAP, 380),
  hitTurn: reaction(HEAD_TURN, 400),
  hitBody: reaction(BODY_FOLD, 460),
  // Thrown back by an ultimate in the middle of a fight: flies, lands, stumbles, guard up again
  bigHit: {
    ms: 1400,
    face: "hurt",
    keys: [
      k(0),
      k(0.15, {
        shiftX: -18, lift: 14, lean: -30, head: -30,
        front: { x: -12, y: -12 }, back: { x: -14, y: -8 }, frontFoot: { x: 6, y: -8 },
      }, "out"),
      k(0.4, { shiftX: -20, hipY: 10, lean: -10, head: -10, front: { x: -6, y: 8 }, back: { x: -6, y: 10 } }, "in"),
      k(0.62, { shiftX: -16, hipY: 6, lean: 6, head: 10, front: { x: -4, y: 6 }, back: { x: -4, y: 6 } }),
      // Shakes the head once and steps back into the guard
      k(0.74, { shiftX: -12, hipY: 4, lean: 4, head: -6, front: { x: -3, y: 4 }, back: { x: -3, y: 4 } }),
      k(0.84, { shiftX: -7, hipY: 2, lean: 2, head: 6, frontFoot: { x: 2, y: -5 } }),
      k(1, {}, "settle"),
    ],
  },
  salute: { ms: 2000, face: "normal", keys: [k(0), k(0.3, BOW), k(0.5, BOW), k(0.75, BOW_UP), k(0.85, BOW_UP), k(1)] },
  ultimate: ULTIMATE,
  finisher: FINISHER,
  stepIn: STEP_IN,
  stepBack: STEP_BACK,
  feint: FEINT,
  kneeCheck: KNEE_CHECK,
  gloveTap: GLOVE_TAP,
};

/**
 * Which strike to show for each kind of hit of the game rules (the rules only know
 * punch / kick / special). The boxer takes the next one in the list each time.
 */
export const STRIKES = {
  punch: ["jab", "elbow", "cross", "elbowBack"],
  kick: ["knee", "kick", "teep"],
  hit: ["hit", "hitTurn"],
};

/** Strikes that land on the body (the other boxer folds forward); the rest land on the head. */
const BODY_SHOTS = ["knee", "teep"];

/** The move the boxer who was hit plays for a strike ("hit" = a head hit, one of two in turn). */
export const reactionTo = (strike) => (BODY_SHOTS.includes(strike) ? "hitBody" : "hit");

/** Lying on the back, knees up (the end of a knock-out). */
const LYING = {
  shiftX: -14, hipX: 20, hipY: 46, lean: -96, head: 0,
  front: { x: -5, y: 11 }, back: { x: -28, y: 21.5 }, frontFoot: { x: 34, y: 1 }, backFoot: { x: 72, y: 0 },
};

/** Knock-out: thrown back through the air in slow motion, a bounce on the floor, then asleep there. */
export const KO = {
  ms: 1700,
  keys: [
    k(0),
    k(0.2, {
      shiftX: -16, lift: 16, hipY: -2, lean: -38, head: -35,
      front: { x: -14, y: -14 }, back: { x: -16, y: -10 }, frontFoot: { x: 10, y: -10 }, backFoot: { x: -4, y: -6 },
    }, "out"),
    k(0.52, LYING, "in"),
    k(0.62, { ...LYING, lift: 5, lean: -90, head: -4, front: { x: -5, y: 6 } }, "out"),
    k(0.74, LYING, "in"),
    k(1, LYING),
  ],
};

/** Asleep on the floor: the chest goes up and down slowly. */
export const sleepDelta = (seconds) => {
  const breath = Math.sin((seconds * Math.PI * 2) / 2.4);

  return { lean: 1.2 * breath, head: 1.5 * breath, front: { y: -0.8 * breath } };
};

const WIN = { lean: -8, head: -8, front: { x: -9, y: -34 }, back: { x: -9, y: -32 } };
export const WIN_IN_MS = 260;

// ── Pose maths ──

const EASE = {
  smooth: (t) => t * t * (3 - 2 * t),
  out: (t) => 1 - (1 - t) * (1 - t),
  in: (t) => t * t,
  // Back into the guard a little past it, then home (like a real arm coming back)
  settle: (t) => 1 + 2.6 * (t - 1) ** 3 + 1.6 * (t - 1) ** 2,
};

const clamp = (n, min, max) => Math.min(max, Math.max(min, n));

/** a + b for poses (missing numbers count as 0). */
export const addPose = (a, b = {}) => {
  const out = {};
  for (const key of new Set([...Object.keys(a), ...Object.keys(b)])) {
    const x = a[key];
    const y = b[key];
    out[key] = typeof (x ?? y) === "object" ? addPose(x ?? {}, y ?? {}) : (x ?? 0) + (y ?? 0);
  }

  return out;
};

/** Between pose a (t = 0) and pose b (t = 1). */
const mixPose = (a, b, t) => {
  const out = {};
  for (const key of new Set([...Object.keys(a), ...Object.keys(b)])) {
    const x = a[key];
    const y = b[key];
    out[key] = typeof (x ?? y) === "object" ? mixPose(x ?? {}, y ?? {}, t) : (x ?? 0) + ((y ?? 0) - (x ?? 0)) * t;
  }

  return out;
};

/** A delta fading out: all of it at t = 0, nothing at t = 1 (a cut move blends into the next). */
export const fadePose = (delta, t) => mixPose(delta, {}, EASE.smooth(clamp(t, 0, 1)));

/** The delta of a list of keys at progress p (0 – 1). */
export const atKeys = (keys, p) => {
  const t = clamp(p, 0, 1);
  const next = keys.findIndex((key) => key.at >= t);
  if (next <= 0) return keys[0].pose;
  const from = keys[next - 1];
  const to = keys[next];

  return mixPose(from.pose, to.pose, EASE[to.ease]((t - from.at) / (to.at - from.at)));
};

/** Small, never-ending moves of a boxer waiting: bounce on the knees, gloves circle, weight shifts. */
export const idleDelta = (seconds) => {
  const beat = (seconds * Math.PI * 2) / 0.9;

  return {
    hipX: 1.5 * Math.sin((seconds * Math.PI * 2) / 2.6),
    hipY: 2.4 * (1 - Math.cos(beat)) * 0.5,
    lean: 1.3 * Math.sin(beat + 1),
    head: 2 * Math.sin(beat * 0.5),
    front: { x: 1.8 * Math.sin(beat + 0.5), y: 1.6 * Math.cos(beat + 0.5) },
    back: { x: 1.2 * Math.sin(beat + 2), y: 1.2 * Math.cos(beat + 2) },
  };
};

/** Stunned (dizzy): the body sways, the head rolls, the gloves drop a little. */
export const dizzyDelta = (seconds) => {
  const sway = (seconds * Math.PI * 2) / 1.1;

  return {
    hipX: 2 * Math.sin(sway),
    lean: 4 * Math.sin(sway),
    head: 8 * Math.sin(sway + 0.8),
    front: { x: -3, y: 6 },
    back: { x: -3, y: 6 },
  };
};

/**
 * Tired (low health): heavy breathing — the shoulders and chest go up and down, the gloves sit
 * lower, the body leans forward. `level` 0 → 1 fades it in.
 */
export const tiredDelta = (seconds, level) => {
  const breath = Math.sin((seconds * Math.PI * 2) / 1.25);
  const full = {
    hipY: 2,
    lean: 5 + 1.6 * breath,
    head: 3 - 2.4 * breath,
    front: { x: -2, y: 6 - 1.4 * breath },
    back: { x: -1, y: 7 - 1.4 * breath },
  };

  return mixPose({}, full, clamp(level, 0, 1));
};

/** Winner: both arms up, hopping, gloves pumping. `blend` 0 → 1 moves from guard into it. */
export const winDelta = (seconds, blend) => {
  const hop = (seconds * Math.PI) / 0.55;
  const pump = 3 * Math.sin(hop * 2);
  const full = addPose(WIN, {
    lift: 8 * Math.abs(Math.sin(hop)),
    front: { y: pump },
    back: { y: -pump },
  });

  return mixPose({}, full, EASE.out(clamp(blend, 0, 1)));
};

const rad = (deg) => (deg * Math.PI) / 180;
const deg = (r) => (r * 180) / Math.PI;
const angle = (a, b) => deg(Math.atan2(b.y - a.y, b.x - a.x));

/** Two bones from `root` toward `target`; `bend` +1 / −1 picks the side the joint goes. */
const reach = (root, target, l1, l2, bend) => {
  const dx = target.x - root.x;
  const dy = target.y - root.y;
  const dist = clamp(Math.hypot(dx, dy), Math.abs(l1 - l2) + 0.5, l1 + l2 - 0.1);
  const base = Math.atan2(dy, dx);
  const open = Math.acos(clamp((l1 * l1 + dist * dist - l2 * l2) / (2 * l1 * dist), -1, 1));
  const joint = { x: root.x + l1 * Math.cos(base + bend * open), y: root.y + l1 * Math.sin(base + bend * open) };
  const end = { x: root.x + dist * Math.cos(base), y: root.y + dist * Math.sin(base) };

  return { root, joint, end, angle: angle(joint, end), upper: angle(root, joint) };
};

/** A foot on the floor stays flat; a lifted foot turns with the shin. */
const withBoot = (leg) => {
  const lifted = clamp((GUARD.frontFoot.y - leg.end.y) / 20, 0, 1);

  return { ...leg, boot: (leg.angle - 90) * lifted };
};

/** The middle of the head: 18 up and 2 forward from the neck, turned with the head. */
const onHead = (neck, turn) => {
  const r = rad(turn);

  return { x: neck.x + 2 * Math.cos(r) + 18 * Math.sin(r), y: neck.y + 2 * Math.sin(r) - 18 * Math.cos(r) };
};

/**
 * How far the hips (and the shorts) turn: standing, much less than the upper body leans
 * (30 %); lying down or flying back, all of it, so the shorts stay on the body.
 */
const pelvisTurn = (lean) => lean * clamp(0.3 + ((Math.abs(lean) - 20) / 50) * 0.7, 0.3, 1);

/** All joints of a pose, ready to draw. */
export const buildFrame = (pose) => {
  const lean = rad(pose.lean);
  const up = { x: Math.sin(lean), y: -Math.cos(lean) };
  const fwd = { x: Math.cos(lean), y: Math.sin(lean) };
  const hip = { x: pose.hipX, y: pose.hipY };

  // A point on the body: `a` forward, `b` up from the hips
  const onBody = (a, b) => ({ x: hip.x + a * fwd.x + b * up.x, y: hip.y + a * fwd.y + b * up.y });
  const neck = onBody(0, BONES.torso);
  // The turn brings one shoulder forward and the other one back
  const turn = pose.turn ?? 0;
  const frontShoulder = onBody(4 - turn * 0.5, BONES.torso - 4);
  const backShoulder = onBody(-3 + turn, BONES.torso - 3);
  const to = (from, off) => ({ x: from.x + off.x, y: from.y + off.y });

  return {
    shiftX: pose.shiftX,
    lift: pose.lift,
    hip,
    lean: pose.lean,
    pelvis: pelvisTurn(pose.lean),
    neck,
    headAngle: pose.lean + pose.head,
    headCenter: onHead(neck, pose.lean + pose.head),
    // Elbows bend down (+1), knees bend forward (−1)
    armFront: reach(frontShoulder, to(frontShoulder, pose.front), BONES.upperArm, BONES.foreArm, 1),
    armBack: reach(backShoulder, to(backShoulder, pose.back), BONES.upperArm, BONES.foreArm, 1),
    legFront: withBoot(reach({ x: hip.x + 3, y: hip.y }, pose.frontFoot, BONES.thigh, BONES.shin, -1)),
    legBack: withBoot(reach({ x: hip.x - 4, y: hip.y }, pose.backFoot, BONES.thigh, BONES.shin, -1)),
  };
};

/** A point part of the way from a to b (for the shorts leg on the thigh). */
export const along = (a, b, t) => ({ x: a.x + (b.x - a.x) * t, y: a.y + (b.y - a.y) * t });

// ── Shapes for the drawing ──

const xy = (p) => `${p.x.toFixed(1)} ${p.y.toFixed(1)}`;

/**
 * A muscle shape from a to b (an arm or leg bone): `widths` = [[t 0–1, half width on the left side,
 * on the right side], …] along the bone, so a biceps or a calf can bulge. Round at both ends.
 * Gives the SVG path.
 */
export const limbShape = (a, b, widths) => {
  const long = Math.hypot(b.x - a.x, b.y - a.y) || 1;
  const d = { x: (b.x - a.x) / long, y: (b.y - a.y) / long };
  const n = { x: -d.y, y: d.x };
  const on = (t, w) => ({ x: a.x + d.x * t * long + n.x * w, y: a.y + d.y * t * long + n.y * w });
  const left = widths.map(([t, w]) => on(t, w));
  const right = widths.map(([t, , w]) => on(t, -w)).reverse();
  const endW = widths.at(-1)[2];
  const startW = widths[0][1];
  // Smooth sides: a curve through the middle of each pair of points
  const side = (pts) =>
    pts
      .slice(1, -1)
      .map((p, i) => `Q${xy(p)} ${xy({ x: (p.x + pts[i + 2].x) / 2, y: (p.y + pts[i + 2].y) / 2 })}`)
      .join(" ") + ` L${xy(pts.at(-1))}`;

  return [
    `M${xy(left[0])}`,
    side(left),
    `A${endW.toFixed(1)} ${endW.toFixed(1)} 0 0 0 ${xy(right[0])}`,
    side(right),
    `A${startW.toFixed(1)} ${startW.toFixed(1)} 0 0 0 ${xy(left[0])}`,
    "Z",
  ].join(" ");
};

/** Colours of a boxer (shared by the side view and the front view). */
export const FIGHTER_TEAMS = {
  blue: { main: "#2a5bd7", dark: "#2049b5", deep: "#1e3a8a" },
  red: { main: "#dc2626", dark: "#b91c1c", deep: "#7f1d1d" },
};
export const FIGHTER_INK = "#1d1d1f";

/** Muscle widths (left side, right side): shoulder and biceps, forearm, thigh, calf. */
export const MUSCLES = {
  upperArm: [[0, 7, 7], [0.38, 7.6, 7.2], [1, 5, 5]],
  foreArm: [[0, 5.4, 5.4], [0.3, 5.9, 5.6], [1, 3.9, 3.9]],
  thigh: [[0, 8.6, 8.6], [0.32, 9, 9.4], [1, 6, 6]],
  shin: [[0, 5.6, 5.6], [0.3, 7.4, 5.6], [1, 4, 4]],
};

/** MUSCLES made thicker (build > 1) or thinner (build < 1). The ends grow less than the middle. */
const scaleMuscles = (build) =>
  Object.fromEntries(
    Object.entries(MUSCLES).map(([name, widths]) => [
      name,
      widths.map(([t, l, r], i) => {
        const k = i === widths.length - 1 ? 1 + (build - 1) * 0.5 : build;

        return [t, l * k, r * k];
      }),
    ]),
  );

/**
 * The two boxers are two different people (same moves, same game):
 * - blue: young and lean, lighter skin, spiky hair, smooth face, slim neck
 * - red: older and heavier, darker skin, buzz cut, beard and moustache, thick brows,
 *   a scar over the eye, square jaw, thick neck, a yant tattoo on the back
 * `build` makes the muscles thicker; `body` / `head` pick the drawing in ./fighter/.
 */
export const FIGHTER_LOOKS = {
  blue: {
    skin: { main: "#d29a6b", back: "#b9845a", shade: "#a8744b", lip: "#a8614a" },
    hair: "#1d1d1f",
    build: 1,
    body: "lean",
    head: "young",
    muscles: scaleMuscles(1),
  },
  red: {
    skin: { main: "#a86d45", back: "#8f5a37", shade: "#7a4b2d", lip: "#7f4632" },
    hair: "#2a2320",
    build: 1.14,
    body: "heavy",
    head: "rugged",
    muscles: scaleMuscles(1.14),
  },
};

/** Smallest shape around some points (convex hull), for the loose shorts. */
const hull = (points) => {
  const pts = [...points].sort((p, q) => p.x - q.x || p.y - q.y);
  const cross = (o, a, b) => (a.x - o.x) * (b.y - o.y) - (a.y - o.y) * (b.x - o.x);
  const half = (list) => {
    const out = [];
    for (const p of list) {
      while (out.length >= 2 && cross(out.at(-2), out.at(-1), p) <= 0) out.pop();
      out.push(p);
    }
    out.pop();
    return out;
  };

  return [...half(pts), ...half([...pts].reverse())];
};

const SHORTS = { waist: 13, waistY: -10, length: 18, hem: 11 };

/**
 * The loose boxing shorts, rebuilt every frame from the waist and both thighs, so the legs always
 * come out of them in the right place (standing, kicking, kneeing, lying down).
 * `build` = the boxer's build (FIGHTER_LOOKS): a heavier boxer has wider shorts.
 * Gives `outline` (SVG polygon points).
 */
export const shortsShape = (frame, build = 1) => {
  const turn = rad(frame.pelvis);
  const waist = (x, y) => ({
    x: frame.hip.x + x * Math.cos(turn) - y * Math.sin(turn),
    y: frame.hip.y + x * Math.sin(turn) + y * Math.cos(turn),
  });
  const hem = ({ root, joint }) => {
    const long = Math.hypot(joint.x - root.x, joint.y - root.y) || 1;
    const d = { x: (joint.x - root.x) / long, y: (joint.y - root.y) / long };
    const at = (w) => ({ x: root.x + d.x * SHORTS.length - d.y * w, y: root.y + d.y * SHORTS.length + d.x * w });

    return [at(SHORTS.hem * build), at(-SHORTS.hem * build)];
  };
  const [frontA, frontB] = hem(frame.legFront);
  const [backA, backB] = hem(frame.legBack);
  const outline = hull([
    waist(-SHORTS.waist * build, SHORTS.waistY),
    waist(SHORTS.waist * build, SHORTS.waistY),
    frontA,
    frontB,
    backA,
    backB,
  ]);
  return { outline: outline.map((p) => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(" ") };
};
