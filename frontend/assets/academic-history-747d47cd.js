import {
  d as defineComponent,
  h,
  l as ref,
  J as computed,
  G as watch,
  cd as onMounted,
  a3 as useUserStore,
  L as VCard,
  ay as VCardText,
  W as VBtn,
  A as VIcon,
  R as VAvatar,
  aL as VProgressLinear,
  aB as toast,
  aH as api,
} from "./index-8c561bc9.js";
import { _ as AppAutocomplete } from "./AppAutocomplete.vue_vue_type_script_setup_true_lang-9b45fbe9.js";
import { _ as AppSelect } from "./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";
import { _ as DownloadReportBtn } from "./DownloadReportBtn.vue_vue_type_script_setup_true_lang-bcab1fc2.js";
import { B as bannerImg, P as pencilImg } from "./pencil-rocket-162a63cb.js";
import { V as VAlert } from "./VAlert-48fed47d.js";
import { V as VChip } from "./VChip-14790242.js";
import { V as VDivider } from "./VDivider-6ce12153.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { V as VSpacer } from "./VSpacer-5736ebc7.js";
import { V as VTable } from "./VTable-57bde743.js";
import { V as VTabs, a as VTab } from "./VTabs-6536e886.js";
import { V as VTooltip } from "./VTooltip-fbe42811.js";
import { b as routeBlock } from "./route-block-83d24a4e.js";

const buildQuery = (params) => {
  const qs = new URLSearchParams();
  Object.entries(params || {}).forEach(([k, v]) => {
    if (v !== null && v !== undefined && v !== "") {
      qs.set(k, String(v));
    }
  });
  return qs.toString();
};

const historyApi = {
  getFilters: () => api.get("/tenant/history/filters"),
  listStudents: (payload) => api.post("/tenant/history/list/students", payload),
  getHistory: (payload) => api.post("/tenant/history/list", payload),
  getCurriculumProgress: (payload) => api.post("/tenant/study_program/progress", payload),
  downloadHistory: (type, params) => {
    const q = buildQuery(params);
    return api.getBlob(`/tenant/export/execute/history/${type}${q ? `?${q}` : ""}`);
  },
  downloadProgress: (type, params) => {
    const q = buildQuery(params);
    return api.getBlob(`/tenant/export/execute/curriculum-progress/${type}${q ? `?${q}` : ""}`);
  },
};

const downloadBlobResponse = async (res, fallbackName) => {
  const blobData = res?.data;
  if (blobData instanceof Blob && blobData.type.includes("application/json")) {
    const txt = await blobData.text();
    const parsed = JSON.parse(txt);
    throw new Error(parsed.message || "No se pudo generar el archivo");
  }
  const contentType = res?.headers?.["content-type"] || "application/octet-stream";
  const disposition = res?.headers?.["content-disposition"] || "";
  let filename = fallbackName;
  const match = disposition.match(/filename\*?=(?:UTF-8'')?["']?([^;"'\n]+)["']?/i);
  if (match && match[1]) {
    filename = decodeURIComponent(match[1].trim());
  }
  const blob = blobData instanceof Blob ? blobData : new Blob([blobData], { type: contentType });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  link.remove();
  setTimeout(() => URL.revokeObjectURL(url), 10000);
};

const statusColor = (status) => {
  if (status === "APROBADO") return "success";
  if (String(status).startsWith("DESAPROBADO")) return "error";
  if (status === "EN CURSO") return "warning";
  return "secondary";
};

const AcademicHistoryView = defineComponent({
  __name: "academic-history",
  setup() {
    const userStore = useUserStore();
    const isStaff = computed(() => userStore.isSecretary() || userStore.isAdmin());

    const activeTab = ref("record");
    const filtersLoading = ref(false);
    const studentsLoading = ref(false);
    const historyLoading = ref(false);
    const progressLoading = ref(false);
    const downloadingHistory = ref(false);
    const downloadingProgress = ref(false);

    const studyPrograms = ref([]);
    const students = ref([]);
    const selectedProgramId = ref(null);
    const selectedPersonId = ref(null);
    const includeAllPlanCourses = ref(false);

    const historyPeriods = ref([]);
    const progressData = ref(null);

    let searchTimer = null;

    const programSelectItems = computed(() => [
      { id: null, name: "Todos los programas" },
      ...studyPrograms.value,
    ]);

    const studentSelectItems = computed(() =>
      students.value.map((s) => ({
        id: s.id,
        title: `${s.document_number ? s.document_number + " - " : ""}${s.names}`,
      }))
    );

    const hasSelection = computed(() => userStore.isStudent() || selectedPersonId.value !== null);

    const nonEmptyPeriods = computed(() =>
      (historyPeriods.value || []).filter((p) => (p.courses || []).length > 0)
    );

    const recordSummary = computed(() => {
      let total = 0;
      let approved = 0;
      let failed = 0;
      let inProgress = 0;
      let totalCredits = 0;
      let approvedCredits = 0;
      let latestPpa = 0;
      nonEmptyPeriods.value.forEach((p, idx) => {
        if (idx === 0) latestPpa = Number(p.accumulated_average || 0);
        (p.courses || []).forEach((c) => {
          total++;
          const cr = c.credits !== null && c.credits !== undefined ? Number(c.credits) : 0;
          totalCredits += cr;
          if (c.condition === "APROBADO") {
            approved++;
            approvedCredits += cr;
          } else if (String(c.condition).startsWith("DESAPROBADO")) failed++;
          else if (c.condition === "EN CURSO") inProgress++;
        });
      });
      return { total, approved, failed, inProgress, totalCredits, approvedCredits, ppa: latestPpa };
    });

    const loadFilters = async () => {
      filtersLoading.value = true;
      try {
        const res = await historyApi.getFilters();
        studyPrograms.value = res.data?.study_programs || [];
        await loadStudents("");
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        filtersLoading.value = false;
      }
    };

    const loadStudents = async (search = "") => {
      studentsLoading.value = true;
      try {
        const res = await historyApi.listStudents({
          study_program_id: selectedProgramId.value,
          search: search || null,
        });
        students.value = res.data || [];
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        studentsLoading.value = false;
      }
    };

    const loadHistory = async () => {
      if (!hasSelection.value) return;
      historyLoading.value = true;
      try {
        const payload = isStaff.value
          ? { person_id: selectedPersonId.value, study_program_id: selectedProgramId.value }
          : {};
        const res = await historyApi.getHistory(payload);
        historyPeriods.value = res.data || [];
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        historyLoading.value = false;
      }
    };

    const loadProgress = async () => {
      if (!hasSelection.value) return;
      progressLoading.value = true;
      try {
        const payload = {
          ...(isStaff.value ? { person_id: selectedPersonId.value } : {}),
          study_program_id: selectedProgramId.value,
          include_all_plan_courses: includeAllPlanCourses.value,
        };
        const res = await historyApi.getCurriculumProgress(payload);
        progressData.value = res.data || null;
      } catch (err) {
        progressData.value = null;
        toast.error(err?.message || err);
      } finally {
        progressLoading.value = false;
      }
    };

    const handleDownloadHistory = async (type) => {
      if (!hasSelection.value || downloadingHistory.value) return;
      downloadingHistory.value = true;
      try {
        const params = isStaff.value
          ? { person_id: selectedPersonId.value, study_program_id: selectedProgramId.value }
          : {};
        const res = await historyApi.downloadHistory(type, params);
        await downloadBlobResponse(res, `record_academico.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        downloadingHistory.value = false;
      }
    };

    const handleDownloadProgress = async (type) => {
      if (!hasSelection.value || downloadingProgress.value) return;
      downloadingProgress.value = true;
      try {
        const params = {
          ...(isStaff.value ? { person_id: selectedPersonId.value } : {}),
          study_program_id: progressData.value?.study_program?.id || selectedProgramId.value,
          include_all_plan_courses: includeAllPlanCourses.value ? 1 : 0,
        };
        const res = await historyApi.downloadProgress(type, params);
        await downloadBlobResponse(res, `avance_curricular.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        downloadingProgress.value = false;
      }
    };

    const onStudentSearch = (q) => {
      if (selectedProgramId.value !== null) return;
      if (searchTimer) clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        loadStudents((q || "").trim());
      }, 300);
    };

    watch(selectedProgramId, () => {
      selectedPersonId.value = null;
      historyPeriods.value = [];
      progressData.value = null;
      if (isStaff.value) loadStudents("");
    });

    watch(selectedPersonId, (val) => {
      if (val) {
        loadHistory();
        loadProgress();
      } else {
        historyPeriods.value = [];
        progressData.value = null;
      }
    });

    watch(includeAllPlanCourses, () => {
      if (hasSelection.value) loadProgress();
    });

    onMounted(() => {
      if (userStore.isStudent()) {
        loadHistory();
        loadProgress();
      } else {
        loadFilters();
      }
    });

    const renderKpiCard = (title, value, subtitle, icon, color) =>
      h(VCol, { cols: "12", sm: "6", md: "3" }, {
        default: () =>
          h("div", { class: "qm-kpi-card pa-4 h-100 d-flex align-center justify-space-between gap-3" }, [
            h("div", null, [
              h("div", { class: "text-caption text-medium-emphasis font-weight-medium" }, title),
              h("div", { class: "text-h4 font-weight-bold my-1" }, String(value)),
              h("div", { class: "text-caption text-medium-emphasis" }, subtitle),
            ]),
            h(VAvatar, { color, variant: "tonal", size: 46, rounded: "lg" }, {
              default: () => h(VIcon, { icon, size: 24 }),
            }),
          ]),
      });

    return () => {
      if (filtersLoading.value) {
        return h("div", { class: "mt-4 w-100" }, [
          h(VRow, null, {
            default: () => [
              h(VCol, { cols: "12" }, { default: () => h(VSkeletonLoader, { class: "w-100", type: "image" }) }),
              h(VCol, { cols: "12" }, { default: () => h(VSkeletonLoader, { class: "w-100", type: "table" }) }),
            ],
          }),
        ]);
      }

      return h("div", null, [
        // Banner
        h(VCard, null, {
          default: () =>
            h(VRow, null, {
              default: () => [
                h(VCol, { cols: "3", class: "pl-8 pt-6 d-none d-sm-flex" }, {
                  default: () => h("img", { src: bannerImg, height: "100" }),
                }),
                h(
                  VCol,
                  {
                    cols: "12",
                    sm: "6",
                    class: "pt-6 px-8 pb-6 d-flex text-center justify-center align-center flex-column",
                  },
                  {
                    default: () => [
                      h("h1", null, "Récord Académico y Avance Curricular"),
                      h(
                        "p",
                        { class: "mb-0" },
                        "Consulta y descarga en PDF o Excel el récord histórico por semestre y el avance curricular completo del estudiante."
                      ),
                    ],
                  }
                ),
                h(VCol, { cols: "3", class: "d-none d-sm-flex justify-end align-end" }, {
                  default: () => h("img", { src: pencilImg, height: "140" }),
                }),
              ],
            }),
        }),

        h(VSpacer, { class: "mt-6" }),

        // Filters & Download Bar
        h(VCard, { class: "px-4 py-4 mb-4" }, {
          default: () => [
            h(VRow, { dense: true, align: "end" }, {
              default: () => [
                isStaff.value
                  ? [
                      h(VCol, { cols: "12", sm: "6", md: "4" }, {
                        default: () =>
                          h(AppSelect, {
                            modelValue: selectedProgramId.value,
                            "onUpdate:modelValue": (val) => (selectedProgramId.value = val ?? null),
                            items: programSelectItems.value,
                            itemValue: "id",
                            itemTitle: "name",
                            label: "Programa de estudios",
                            clearable: true,
                            hideDetails: true,
                          }),
                      }),
                      h(VCol, { cols: "12", sm: "6", md: "4" }, {
                        default: () =>
                          h(AppAutocomplete, {
                            modelValue: selectedPersonId.value,
                            "onUpdate:modelValue": (val) => (selectedPersonId.value = val ?? null),
                            "onUpdate:search": onStudentSearch,
                            noFilter: selectedProgramId.value === null,
                            items: studentSelectItems.value,
                            itemValue: "id",
                            itemTitle: "title",
                            label: "Estudiante",
                            placeholder: "Buscar por DNI o apellidos...",
                            loading: studentsLoading.value,
                            clearable: true,
                            hideDetails: true,
                          }),
                      }),
                    ]
                  : null,
                h(VCol, { cols: "12", md: isStaff.value ? "4" : "12", class: "d-flex flex-wrap gap-2 justify-md-end" }, {
                  default: () => [
                    h(DownloadReportBtn, {
                      text: "Récord Académico",
                      loading: downloadingHistory.value,
                      disabled: nonEmptyPeriods.value.length === 0,
                      onDownload: handleDownloadHistory,
                    }),
                    h(DownloadReportBtn, {
                      text: "Avance Curricular",
                      variant: "outlined",
                      loading: downloadingProgress.value,
                      disabled: !progressData.value || (progressData.value?.cycles?.length || 0) === 0,
                      onDownload: handleDownloadProgress,
                    }),
                  ],
                }),
              ],
            }),

            hasSelection.value
              ? [
                  h(VDivider, { class: "my-4" }),
                  h(
                    VTabs,
                    {
                      modelValue: activeTab.value,
                      "onUpdate:modelValue": (val) => (activeTab.value = val),
                      class: "v-tabs-pill",
                    },
                    {
                      default: () => [
                        h(VTab, { value: "record" }, { default: () => "1. Récord Académico (por Semestre)" }),
                        h(VTab, { value: "progress" }, { default: () => "2. Avance Curricular (Plan de Estudios)" }),
                      ],
                    }
                  ),
                ]
              : null,
          ],
        }),

        // Body
        !hasSelection.value
          ? h(VCard, null, {
              default: () =>
                h(VCardText, { class: "pa-8 text-center" }, {
                  default: () => [
                    h(VIcon, { icon: "tabler-clipboard-list", size: 42, color: "primary", class: "mb-2" }),
                    h("div", { class: "text-body-1 font-weight-medium mb-1" }, "Selecciona un estudiante para ver su récord y avance curricular"),
                    h(
                      "div",
                      { class: "text-body-2 text-medium-emphasis" },
                      "Puedes buscar directamente por DNI o apellidos, o filtrar primero por Programa de estudios."
                    ),
                  ],
                }),
            })
          : activeTab.value === "record"
            ? // TAB 1: RECORD ACADEMICO
              historyLoading.value
                ? h(VCard, null, { default: () => h(VCardText, { class: "pa-4" }, { default: () => h(VSkeletonLoader, { type: "table,table" }) }) })
                : nonEmptyPeriods.value.length === 0
                  ? h(VCard, null, {
                      default: () =>
                        h(VCardText, { class: "pa-6" }, {
                          default: () => h(VAlert, { type: "info", variant: "tonal" }, { default: () => "No se encontraron cursos registrados en el historial del estudiante." }),
                        }),
                    })
                  : [
                      h(VRow, { class: "mb-4" }, {
                        default: () => [
                          renderKpiCard("Promedio Acumulado (PPA)", Number(recordSummary.value.ppa).toFixed(2), "Promedio histórico global", "tabler-award", "primary"),
                          renderKpiCard("Unidades Cursadas", recordSummary.value.total, `${recordSummary.value.approvedCredits}/${recordSummary.value.totalCredits} créd. aprob.`, "tabler-books", "info"),
                          renderKpiCard("Aprobadas", recordSummary.value.approved, "Nota ≥ 13", "tabler-circle-check", "success"),
                          renderKpiCard("Desaprobadas / En curso", `${recordSummary.value.failed} / ${recordSummary.value.inProgress}`, "Histórico / periodo actual", "tabler-alert-circle", recordSummary.value.failed > 0 ? "error" : "secondary"),
                        ],
                      }),
                      ...nonEmptyPeriods.value.map((per) =>
                        h(VCard, { key: per.id, class: "mb-4" }, {
                          default: () =>
                            h(VCardText, { class: "pa-4" }, {
                              default: () => [
                                h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-2 mb-3" }, [
                                  h("div", { class: "d-flex align-center gap-2" }, [
                                    h("h3", { class: "text-h6 font-weight-bold mb-0" }, `PERIODO: ${per.name}`),
                                    userStore.academicPeriod?.id === per.id
                                      ? h(VChip, { size: "x-small", color: "primary", variant: "tonal" }, { default: () => "Actual" })
                                      : null,
                                  ]),
                                  h("div", { class: "d-flex flex-wrap gap-2" }, [
                                    h(VChip, { color: "secondary", variant: "tonal", size: "small" }, { default: () => `Créditos: ${per.semester_credits ?? 0}` }),
                                    h(VTooltip, { text: "Promedio Ponderado Semestral" }, {
                                      activator: ({ props }) =>
                                        h(VChip, { ...props, color: "primary", variant: "tonal", size: "small" }, { default: () => `PPS: ${Number(per.semester_average || 0).toFixed(2)}` }),
                                    }),
                                    h(VTooltip, { text: "Promedio Ponderado Acumulado hasta este periodo" }, {
                                      activator: ({ props }) =>
                                        h(VChip, { ...props, color: "info", variant: "tonal", size: "small" }, { default: () => `PPA: ${Number(per.accumulated_average || 0).toFixed(2)}` }),
                                    }),
                                  ]),
                                ]),
                                h(VTable, { density: "compact", class: "qm-table" }, {
                                  default: () => [
                                    h("thead", null, [
                                      h("tr", null, [
                                        h("th", null, "#"),
                                        h("th", { class: "text-center" }, "Ciclo"),
                                        h("th", null, "Unidad Didáctica"),
                                        h("th", { class: "text-center" }, "Créd."),
                                        h("th", { class: "text-center" }, "Nota Final"),
                                        h("th", { class: "text-center" }, "Condición"),
                                      ]),
                                    ]),
                                    h(
                                      "tbody",
                                      null,
                                      (per.courses || []).map((u, idx) =>
                                        h("tr", { key: `${per.id}-${idx}` }, [
                                          h("td", null, idx + 1),
                                          h("td", { class: "text-center" }, u.cycle_name || "-"),
                                          h("td", { class: "font-weight-medium" }, u.name),
                                          h("td", { class: "text-center font-weight-medium" }, u.credits ?? "-"),
                                          h("td", { class: "text-center font-weight-bold" }, u.score_display ?? u.score),
                                          h("td", { class: "text-center" }, [
                                            h(
                                              VChip,
                                              {
                                                size: "x-small",
                                                color: statusColor(u.condition),
                                                variant: String(u.condition).startsWith("DESAPROBADO") ? "flat" : "tonal",
                                              },
                                              { default: () => u.condition || "-" }
                                            ),
                                          ]),
                                        ])
                                      )
                                    ),
                                  ],
                                }),
                              ],
                            }),
                        })
                      ),
                    ]
            : // TAB 2: AVANCE CURRICULAR
              progressLoading.value
                ? h(VCard, null, { default: () => h(VCardText, { class: "pa-4" }, { default: () => h(VSkeletonLoader, { type: "table,table" }) }) })
                : progressData.value
                  ? [
                      h(VCard, { class: "mb-4" }, {
                        default: () =>
                          h(VCardText, { class: "pa-4" }, {
                            default: () => [
                              h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-3 mb-3" }, [
                                h("div", null, [
                                  h("div", { class: "text-h6 font-weight-bold" }, progressData.value.person.names),
                                  h(
                                    "div",
                                    { class: "text-body-2 text-medium-emphasis" },
                                    `DNI: ${progressData.value.person.document_number} · ${progressData.value.study_program.name} · Ciclo actual: ${progressData.value.current_cycle}`
                                  ),
                                ]),
                                h(
                                  VBtn,
                                  {
                                    size: "small",
                                    variant: includeAllPlanCourses.value ? "flat" : "tonal",
                                    color: "secondary",
                                    class: "text-none",
                                    onClick: () => (includeAllPlanCourses.value = !includeAllPlanCourses.value),
                                  },
                                  {
                                    default: () =>
                                      includeAllPlanCourses.value
                                        ? "Mostrando todas las asignaturas históricas"
                                        : "Plan de su cohorte (ver todas)",
                                  }
                                ),
                              ]),
                              h("div", { class: "d-flex justify-space-between text-caption font-weight-semibold mb-1" }, [
                                h("span", null, `Avance curricular: ${progressData.value.summary.approved_courses} de ${progressData.value.summary.total_courses} unidades aprobadas · Créditos: ${progressData.value.summary.approved_credits ?? 0} / ${progressData.value.summary.total_credits ?? 0}`),
                                h("span", { class: "text-primary" }, `${Number(progressData.value.summary.progress_percentage).toFixed(1)}%`),
                              ]),
                              h(VProgressLinear, {
                                modelValue: progressData.value.summary.progress_percentage,
                                color: progressData.value.summary.progress_percentage >= 100 ? "success" : "primary",
                                height: 10,
                                rounded: true,
                              }),
                            ],
                          }),
                      }),
                      h(VRow, { class: "mb-4" }, {
                        default: () => [
                          renderKpiCard("Avance Curricular", `${Number(progressData.value.summary.progress_percentage).toFixed(1)}%`, `${progressData.value.summary.approved_courses}/${progressData.value.summary.total_courses} aprobadas`, "tabler-progress-check", "primary"),
                          renderKpiCard("Aprobadas", progressData.value.summary.approved_courses, `Nota ≥ ${progressData.value.summary.passing_score}`, "tabler-circle-check", "success"),
                          renderKpiCard("Desaprobadas / En curso", `${progressData.value.summary.failed_courses} / ${progressData.value.summary.in_progress_courses}`, "Por subsanar o cursando", "tabler-alert-triangle", progressData.value.summary.failed_courses > 0 ? "error" : "warning"),
                          renderKpiCard("Pendientes", progressData.value.summary.pending_courses, `PPA: ${Number(progressData.value.summary.accumulated_average).toFixed(2)}`, "tabler-hourglass", "secondary"),
                        ],
                      }),
                      h(VRow, null, {
                        default: () =>
                          (progressData.value.cycles || []).map((cy) =>
                            h(VCol, { key: cy.id, cols: "12", lg: "6" }, {
                              default: () =>
                                h(VCard, { class: "h-100" }, {
                                  default: () =>
                                    h(VCardText, { class: "pa-4" }, {
                                      default: () => [
                                        h("div", { class: "d-flex justify-space-between align-center gap-2 mb-2 flex-wrap" }, [
                                          h("h4", { class: "text-subtitle-1 font-weight-bold mb-0" }, `CICLO ${cy.name}`),
                                          h("div", { class: "d-flex gap-1" }, [
                                            (cy.total_credits || 0) > 0
                                              ? h(VChip, { size: "x-small", color: "info", variant: "tonal" }, {
                                                  default: () => `${cy.approved_credits ?? 0}/${cy.total_credits} créd.`,
                                                })
                                              : null,
                                            h(VChip, { size: "x-small", color: cy.approved_courses === cy.total_courses ? "success" : "primary", variant: "tonal" }, {
                                              default: () => `${cy.approved_courses}/${cy.total_courses} aprobadas`,
                                            }),
                                          ]),
                                        ]),
                                        h(VTable, { density: "compact", class: "qm-table" }, {
                                          default: () => [
                                            h("thead", null, [
                                              h("tr", null, [
                                                h("th", null, "#"),
                                                h("th", null, "Unidad Didáctica"),
                                                h("th", { class: "text-center" }, "Créd."),
                                                h("th", { class: "text-center" }, "Periodo"),
                                                h("th", { class: "text-center" }, "Nota"),
                                                h("th", { class: "text-center" }, "Estado"),
                                              ]),
                                            ]),
                                            h(
                                              "tbody",
                                              null,
                                              (cy.courses || []).map((course, idx) =>
                                                h("tr", { key: course.course_id }, [
                                                  h("td", null, idx + 1),
                                                  h("td", { class: "font-weight-medium" }, course.name),
                                                  h("td", { class: "text-center font-weight-medium" }, course.credits ?? "-"),
                                                  h("td", { class: "text-center text-caption" }, course.period),
                                                  h("td", { class: "text-center font-weight-bold" }, course.score_display),
                                                  h("td", { class: "text-center" }, [
                                                    h(
                                                      VChip,
                                                      {
                                                        size: "x-small",
                                                        color: statusColor(course.status),
                                                        variant: String(course.status).startsWith("DESAPROBADO") ? "flat" : "tonal",
                                                      },
                                                      { default: () => course.status }
                                                    ),
                                                  ]),
                                                ])
                                              )
                                            ),
                                          ],
                                        }),
                                      ],
                                    }),
                                }),
                            })
                          ),
                      }),
                    ]
                  : null,
      ]);
    };
  },
});

typeof routeBlock === "function" && routeBlock(AcademicHistoryView);

export { AcademicHistoryView as default };
