import { h, A as VIcon } from "./index-8c561bc9.js";

const CAREER_ACCENTS_BY_ID = {
  1: "#4f46e5",
  2: "#0891b2",
  3: "#0284c7",
  4: "#2563eb",
  5: "#ea580c",
  6: "#0d9488",
  7: "#059669",
  8: "#d97706",
  9: "#65a30d",
  10: "#7c3aed",
  11: "#475569",
  12: "#6366f1",
  13: "#e11d48",
  14: "#0891b2",
  15: "#16a34a",
};

const FALLBACK_ACCENTS = [
  "#4f46e5",
  "#059669",
  "#0284c7",
  "#d97706",
  "#e11d48",
  "#7c3aed",
  "#0d9488",
  "#ea580c",
  "#65a30d",
  "#0891b2",
];

export function getCareerAccent(studyProgramId, studyProgramName = "") {
  const numId = Number(studyProgramId);
  if (Number.isFinite(numId) && CAREER_ACCENTS_BY_ID[numId]) {
    return CAREER_ACCENTS_BY_ID[numId];
  }
  if (Number.isFinite(numId) && numId > 0) {
    return FALLBACK_ACCENTS[numId % FALLBACK_ACCENTS.length];
  }
  let hash = 0;
  const s = String(studyProgramName || "");
  for (let i = 0; i < s.length; i++) {
    hash = ((hash << 5) - hash + s.charCodeAt(i)) | 0;
  }
  return FALLBACK_ACCENTS[Math.abs(hash) % FALLBACK_ACCENTS.length];
}

export function formatShiftLabel(shift) {
  const s = String(shift || "").trim();
  if (!s) return "";
  return s.charAt(0).toUpperCase() + s.slice(1).toLowerCase();
}

export function renderCareerBanner(studyProgram, studyProgramId, options = {}) {
  if (!studyProgram) return null;
  const accent = getCareerAccent(studyProgramId, studyProgram);
  const compact = Boolean(options.compact);
  const label = options.showLabel !== false ? "Programa de estudios" : null;

  return h(
    "div",
    {
      title: `Programa de estudios: ${studyProgram}`,
      style: {
        display: "flex",
        alignItems: "flex-start",
        gap: compact ? "6px" : "8px",
        padding: compact ? "4px 8px" : "7px 10px",
        borderRadius: compact ? "6px" : "8px",
        backgroundColor: `${accent}1A`,
        border: `1px solid ${accent}42`,
        borderLeft: `4px solid ${accent}`,
        color: "rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity))",
        minWidth: 0,
        maxWidth: "100%",
      },
    },
    [
      h(VIcon, {
        icon: "tabler-school",
        size: compact ? 15 : 17,
        style: { color: accent, flexShrink: 0, marginTop: compact ? "1px" : "2px" },
      }),
      h("div", { style: { minWidth: 0, flex: "1 1 auto", lineHeight: 1.25 } }, [
        label
          ? h(
              "div",
              {
                style: {
                  fontSize: "0.64rem",
                  fontWeight: 700,
                  letterSpacing: "0.04em",
                  textTransform: "uppercase",
                  color: "rgba(var(--v-theme-on-surface), var(--v-medium-emphasis-opacity))",
                  marginBottom: "1px",
                },
              },
              label
            )
          : null,
        h(
          "div",
          {
            style: {
              fontSize: compact ? "0.74rem" : "0.79rem",
              fontWeight: 700,
              color: "rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity))",
              wordBreak: "break-word",
            },
          },
          studyProgram
        ),
      ]),
    ]
  );
}

export function renderCareerPill(studyProgram, studyProgramId, options = {}) {
  if (!studyProgram) return null;
  const accent = getCareerAccent(studyProgramId, studyProgram);
  const small = Boolean(options.small);

  return h(
    "span",
    {
      title: `Programa de estudios: ${studyProgram}`,
      style: {
        display: "inline-flex",
        alignItems: "center",
        gap: small ? "5px" : "6px",
        padding: small ? "2px 8px" : "4px 10px",
        borderRadius: "999px",
        backgroundColor: `${accent}1F`,
        border: `1px solid ${accent}52`,
        borderLeft: `3.5px solid ${accent}`,
        color: "rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity))",
        fontSize: small ? "0.72rem" : "0.79rem",
        fontWeight: 700,
        lineHeight: 1.25,
        maxWidth: "100%",
      },
    },
    [
      h(VIcon, {
        icon: "tabler-school",
        size: small ? 13 : 15,
        style: { color: accent, flexShrink: 0 },
      }),
      h("span", { style: { wordBreak: "break-word" } }, studyProgram),
    ]
  );
}
