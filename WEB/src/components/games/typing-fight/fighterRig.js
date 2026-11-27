/**
 * The body of a Typing Fight boxer, worked out from a few numbers (a "pose").
 *
 * A pose says where the hips are, how far the body leans, where each glove and foot should be.
 * `buildFrame` then finds the elbows and knees (two-bone "IK": like a real arm, the elbow bends
 * so the hand reaches the target), so the boxer always moves like a person.
 *
 * The drawing faces right in a 120 × 170 box; the floor is at y = 162.
 * Every move / idle / KO / win is a set of changes ("deltas") added to the GUARD pose.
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
  front: { x: 19, y: -7 }, // front wrist, from the front shoulder
  back: { x: 13, y: -13 }, // back wrist, from the back shoulder
  frontFoot: { x: 80, y: 157 },
  backFoot: { x: 34, y: 157 },
};

const k = (at, pose = {}, ease = "smooth") => ({ at, pose, ease });

const JAB = { shiftX: 5, hipX: 4, lean: 7, head: -2, front: { x: 21, y: 8 }, back: { x: -2, y: 2 } };
const CROSS = { shiftX: 6, hipX: 6, lean: 12, front: { x: -9, y: 9 }, back: { x: 28, y: 14 }, backFoot: { x: 4, y: -3 } };
const UPPERCUT_LOAD = { shiftX: 8, hipY: 6, lean: 3, front: { x: 4, y: 12 }, back: { x: -2, y: 2 } };
const UPPERCUT = { shiftX: 11, hipX: 3, hipY: -3, lean: -3, head: -6, front: { x: 12, y: -18 } };

/** Short moves played over the guard. `ms` = how long, `face` = the face during the move. */
export const MOVES = {
  jab: { ms: 260, face: "fierce", keys: [k(0), k(0.35, JAB, "out"), k(1)] },
  cross: { ms: 300, face: "fierce", keys: [k(0), k(0.4, CROSS, "out"), k(1)] },
  kick: {
    ms: 400,
    face: "fierce",
    keys: [
      k(0),
      k(0.28, { shiftX: 2, hipX: -2, lean: -4, frontFoot: { x: 8, y: -34 }, front: { x: -3, y: -2 } }, "out"),
      k(0.5, { shiftX: 4, hipX: -5, lean: -13, frontFoot: { x: 34, y: -62 }, back: { x: -2, y: 3 } }, "out"),
      k(0.75, { shiftX: 2, frontFoot: { x: 8, y: -24 } }),
      k(1),
    ],
  },
  special: {
    ms: 560,
    face: "fierce",
    keys: [k(0), k(0.14, JAB, "out"), k(0.24), k(0.4, CROSS, "out"), k(0.55, UPPERCUT_LOAD), k(0.72, UPPERCUT, "out"), k(1)],
  },
  hit: {
    ms: 340,
    face: "hurt",
    keys: [
      k(0),
      k(0.22, { shiftX: -8, hipX: -3, hipY: 3, lean: -15, head: -26, front: { x: -6, y: -5 }, back: { x: -4, y: -3 } }, "out"),
      k(1),
    ],
  },
};

/** Knock-out: stagger back, knees go, fall on the back (played once, then stays down). */
export const KO = {
  ms: 1000,
  keys: [
    k(0),
    k(0.28, { shiftX: -6, hipX: -3, hipY: 10, lean: -20, head: -28, front: { x: -4, y: 10 }, back: { x: -6, y: 12 } }, "out"),
    k(0.84, {
      shiftX: -6, hipX: 20, hipY: 46, lean: -100, head: 4,
      front: { x: -5, y: 11 }, back: { x: -28, y: 21 }, frontFoot: { x: 34, y: 1 }, backFoot: { x: 72, y: 0 },
    }, "in"),
    k(0.92, {
      shiftX: -6, hipX: 20, hipY: 42, lean: -93, head: -2,
      front: { x: -5, y: 8 }, back: { x: -28, y: 18 }, frontFoot: { x: 34, y: 1 }, backFoot: { x: 72, y: 0 },
    }, "out"),
    k(1, {
      shiftX: -6, hipX: 20, hipY: 46, lean: -96, head: 0,
      front: { x: -5, y: 11 }, back: { x: -28, y: 21.5 }, frontFoot: { x: 34, y: 1 }, backFoot: { x: 72, y: 0 },
    }, "in"),
  ],
};

const WIN = { lean: -8, head: -8, front: { x: -9, y: -34 }, back: { x: -9, y: -32 } };
export const WIN_IN_MS = 260;

// ── Pose maths ──

const EASE = {
  smooth: (t) => t * t * (3 - 2 * t),
  out: (t) => 1 - (1 - t) * (1 - t),
  in: (t) => t * t,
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

  return { root, joint, end, angle: angle(joint, end) };
};

/** A foot on the floor stays flat; a lifted foot turns with the shin. */
const withBoot = (leg) => {
  const lifted = clamp((GUARD.frontFoot.y - leg.end.y) / 20, 0, 1);

  return { ...leg, boot: (leg.angle - 90) * lifted };
};

/** All joints of a pose, ready to draw. */
export const buildFrame = (pose) => {
  const lean = rad(pose.lean);
  const up = { x: Math.sin(lean), y: -Math.cos(lean) };
  const fwd = { x: Math.cos(lean), y: Math.sin(lean) };
  const hip = { x: pose.hipX, y: pose.hipY };

  // A point on the body: `a` forward, `b` up from the hips
  const onBody = (a, b) => ({ x: hip.x + a * fwd.x + b * up.x, y: hip.y + a * fwd.y + b * up.y });
  const neck = onBody(0, BONES.torso);
  const frontShoulder = onBody(4, BONES.torso - 4);
  const backShoulder = onBody(-3, BONES.torso - 3);
  const to = (from, off) => ({ x: from.x + off.x, y: from.y + off.y });

  return {
    shiftX: pose.shiftX,
    lift: pose.lift,
    hip,
    lean: pose.lean,
    neck,
    headAngle: pose.lean + pose.head,
    // Elbows bend down (+1), knees bend forward (−1)
    armFront: reach(frontShoulder, to(frontShoulder, pose.front), BONES.upperArm, BONES.foreArm, 1),
    armBack: reach(backShoulder, to(backShoulder, pose.back), BONES.upperArm, BONES.foreArm, 1),
    legFront: withBoot(reach({ x: hip.x + 3, y: hip.y }, pose.frontFoot, BONES.thigh, BONES.shin, -1)),
    legBack: withBoot(reach({ x: hip.x - 4, y: hip.y }, pose.backFoot, BONES.thigh, BONES.shin, -1)),
  };
};

/** "x,y x,y x,y" for an SVG polyline through a limb. */
export const limbPoints = ({ root, joint, end }) =>
  [root, joint, end].map((p) => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(" ");

/** A point part of the way from a to b (for the shorts leg on the thigh). */
export const along = (a, b, t) => ({ x: a.x + (b.x - a.x) * t, y: a.y + (b.y - a.y) * t });
