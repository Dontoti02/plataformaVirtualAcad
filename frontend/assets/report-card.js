import {
  d as defineComponent,
  h,
  l as ref,
  J as computed,
  G as watch,
  cd as onMounted,
  L as VCard,
  ay as VCardText,
  W as VBtn,
  A as VIcon,
  R as VAvatar,
  aB as toast,
  aH as api,
} from "./index-8c561bc9.js";
import { _ as AppAutocomplete } from "./AppAutocomplete.vue_vue_type_script_setup_true_lang-9b45fbe9.js";
import { _ as AppSelect } from "./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";
import { V as VAlert } from "./VAlert-48fed47d.js";
import { V as VChip } from "./VChip-14790242.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { V as VTable } from "./VTable-57bde743.js";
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

const reportCardApi = {
  getFilters: () => api.get("/tenant/report-card/filters"),
  listStudents: (payload) => api.post("/tenant/report-card/list/students", payload),
  getCard: (payload) => api.post("/tenant/report-card/get", payload),
  exportFile: (type, params) => {
    const q = buildQuery(params);
    return api.getBlob(`/tenant/export/execute/report-card/${type}?${q}`);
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

const conditionColor = (cond) => {
  if (cond === "APROBADO") return "success";
  if (String(cond).startsWith("DESAPROBADO")) return "error";
  if (cond === "EN CURSO") return "warning";
  return "secondary";
};

const ReportCardView = defineComponent({
  __name: "report-card",
  setup() {
    const filtersLoading = ref(true);
    const studentsLoading = ref(false);
    const cardLoading = ref(false);
    const exporting = ref("");

    const periods = ref([]);
    const studyPrograms = ref([]);
    const cycles = ref([]);
    const students = ref([]);

    const selectedPeriodId = ref(null);
    const selectedProgramId = ref(null);
    const selectedCycleId = ref(null);
    const selectedPersonId = ref(null);

    const cardData = ref(null);
    let cardSeq = 0;
    let studentSearchTimer = null;

    const programSelectItems = computed(() => [
      { id: null, name: "Todos los programas" },
      ...studyPrograms.value,
    ]);

    const cycleSelectItems = computed(() => [
      { id: null, name: "Todos los ciclos" },
      ...cycles.value.map((c) => ({ id: c.id, name: `Ciclo ${c.name}` })),
    ]);

    const loadFilters = async () => {
      filtersLoading.value = true;
      try {
        const res = await reportCardApi.getFilters();
        const data = res.data || {};
        periods.value = data.periods || [];
        studyPrograms.value = data.study_programs || [];
        cycles.value = data.cycles || [];
        selectedPeriodId.value = data.default_period_id || (periods.value[0]?.id ?? null);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        filtersLoading.value = false;
      }
    };

    const loadStudents = async (search = "") => {
      if (!selectedPeriodId.value) return;
      studentsLoading.value = true;
      try {
        const res = await reportCardApi.listStudents({
          period_id: selectedPeriodId.value,
          study_program_id: selectedProgramId.value,
          cycle_id: selectedCycleId.value,
          search: search || null,
        });
        students.value = res.data || [];
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        studentsLoading.value = false;
      }
    };

    const loadCard = async () => {
      if (!selectedPeriodId.value || !selectedPersonId.value) {
        cardData.value = null;
        return;
      }
      const seq = ++cardSeq;
      cardLoading.value = true;
      try {
        const res = await reportCardApi.getCard({
          period_id: selectedPeriodId.value,
          person_id: selectedPersonId.value,
          study_program_id: selectedProgramId.value,
          cycle_id: selectedCycleId.value,
        });
        if (seq !== cardSeq) return;
        cardData.value = res.data || null;
      } catch (err) {
        if (seq !== cardSeq) return;
        toast.error(err?.message || err);
      } finally {
        if (seq === cardSeq) cardLoading.value = false;
      }
    };

    const handleDownload = async (type) => {
      if (!selectedPeriodId.value || !selectedPersonId.value || exporting.value) return;
      exporting.value = type;
      try {
        const res = await reportCardApi.exportFile(type, {
          period_id: selectedPeriodId.value,
          person_id: selectedPersonId.value,
          study_program_id: selectedProgramId.value,
          cycle_id: selectedCycleId.value,
        });
        const dni = cardData.value?.person?.document_number || "estudiante";
        await downloadBlobResponse(res, `boleta_de_notas_${dni}.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        exporting.value = "";
      }
    };

    const onStudentSearch = (q) => {
      if (selectedProgramId.value !== null) return;
      if (studentSearchTimer) clearTimeout(studentSearchTimer);
      studentSearchTimer = setTimeout(() => {
        loadStudents((q || "").trim());
      }, 300);
    };

    watch([selectedPeriodId, selectedProgramId, selectedCycleId], () => {
      selectedPersonId.value = null;
      cardData.value = null;
      if (selectedPeriodId.value) loadStudents();
    });

    watch(selectedPersonId, () => {
      loadCard();
    });

    onMounted(() => {
      loadFilters();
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

    return () => h("div", null, [
      // Header
      h(VCard, { class: "mb-4" }, {
        default: () =>
          h(VCardText, { class: "pa-5" }, {
            default: () =>
              h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-3" }, [
                h("div", null, [
                  h("div", { class: "d-flex align-center gap-2 mb-1" }, [
                    h(VIcon, { icon: "tabler-file-certificate", size: 28, color: "primary" }),
                    h("h2", { class: "text-h5 font-weight-bold mb-0" }, "Boleta de Notas del Estudiante"),
                  ]),
                  h(
                    "div",
                    { class: "text-body-2 text-medium-emphasis" },
                    "Consulta las calificaciones de un semestre y descarga la boleta de notas oficial en PDF o Excel."
                  ),
                ]),
                h("div", { class: "d-flex flex-wrap gap-2" }, [
                  h(
                    VBtn,
                    {
                      color: "success",
                      variant: "tonal",
                      class: "text-none",
                      prependIcon: "mdi-file-excel",
                      loading: exporting.value === "xlsx",
                      disabled: !cardData.value || cardLoading.value || (cardData.value?.courses?.length || 0) === 0,
                      onClick: () => handleDownload("xlsx"),
                    },
                    { default: () => "Descargar Excel" }
                  ),
                  h(
                    VBtn,
                    {
                      color: "error",
                      variant: "tonal",
                      class: "text-none",
                      prependIcon: "mdi-file-pdf-box",
                      loading: exporting.value === "pdf",
                      disabled: !cardData.value || cardLoading.value || (cardData.value?.courses?.length || 0) === 0,
                      onClick: () => handleDownload("pdf"),
                    },
                    { default: () => "Descargar PDF" }
                  ),
                ]),
              ]),
          }),
      }),

      // Filters
      h(VCard, { class: "mb-4" }, {
        default: () =>
          h(VCardText, { class: "pa-4" }, {
            default: () =>
              filtersLoading.value
                ? h(VSkeletonLoader, { type: "list-item-two-line" })
                : h(VRow, { dense: true, align: "end" }, {
                    default: () => [
                      h(VCol, { cols: "12", sm: "6", md: "2" }, {
                        default: () =>
                          h(AppSelect, {
                            modelValue: selectedPeriodId.value,
                            "onUpdate:modelValue": (val) => (selectedPeriodId.value = val),
                            items: periods.value,
                            itemTitle: "name",
                            itemValue: "id",
                            label: "Periodo / Semestre",
                            hideDetails: true,
                          }),
                      }),
                      h(VCol, { cols: "12", sm: "6", md: "4" }, {
                        default: () =>
                          h(AppSelect, {
                            modelValue: selectedProgramId.value,
                            "onUpdate:modelValue": (val) => (selectedProgramId.value = val ?? null),
                            items: programSelectItems.value,
                            itemTitle: "name",
                            itemValue: "id",
                            label: "Programa de estudios",
                            clearable: true,
                            hideDetails: true,
                          }),
                      }),
                      h(VCol, { cols: "12", sm: "6", md: "2" }, {
                        default: () =>
                          h(AppSelect, {
                            modelValue: selectedCycleId.value,
                            "onUpdate:modelValue": (val) => (selectedCycleId.value = val ?? null),
                            items: cycleSelectItems.value,
                            itemTitle: "name",
                            itemValue: "id",
                            label: "Ciclo",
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
                            items: students.value,
                            itemTitle: "label",
                            itemValue: "id",
                            label: "Estudiante",
                            placeholder: "Escribe DNI o apellidos...",
                            loading: studentsLoading.value,
                            clearable: true,
                            hideDetails: true,
                          }),
                      }),
                    ],
                  }),
          }),
      }),

      // Content
      !selectedPersonId.value
        ? h(VCard, null, {
            default: () =>
              h(VCardText, { class: "pa-8 text-center" }, {
                default: () => [
                  h(VIcon, { icon: "tabler-user-search", size: 44, color: "primary", class: "mb-2" }),
                  h("div", { class: "text-body-1 font-weight-medium mb-1" }, "Selecciona un periodo y busca al estudiante"),
                  h(
                    "div",
                    { class: "text-body-2 text-medium-emphasis" },
                    "Puedes buscar directamente por DNI o nombre en el campo Estudiante, o filtrar primero por Programa de estudios y Ciclo."
                  ),
                ],
              }),
          })
        : cardLoading.value
          ? h(VCard, null, { default: () => h(VCardText, { class: "pa-4" }, { default: () => h(VSkeletonLoader, { type: "table" }) }) })
          : cardData.value
            ? [
                // Student Info Banner + KPIs
                h(VCard, { class: "mb-4" }, {
                  default: () =>
                    h(VCardText, { class: "pa-4" }, {
                      default: () =>
                        h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-3" }, [
                          h("div", null, [
                            h("div", { class: "text-h6 font-weight-bold" }, cardData.value.person.names),
                            h(
                              "div",
                              { class: "text-body-2 text-medium-emphasis" },
                              `DNI: ${cardData.value.person.document_number} · ${cardData.value.enrollment.study_program}`
                            ),
                          ]),
                          h("div", { class: "d-flex flex-wrap gap-2" }, [
                            h(VChip, { size: "small", color: "primary", variant: "tonal" }, { default: () => `Periodo: ${cardData.value.period.name}` }),
                            h(VChip, { size: "small", color: "secondary", variant: "tonal" }, { default: () => `Ciclo ${cardData.value.enrollment.cycle} · ${cardData.value.enrollment.shift}` }),
                            h(VChip, { size: "small", color: "info", variant: "tonal" }, { default: () => `Créditos: ${cardData.value.summary.approved_credits ?? 0}/${cardData.value.summary.total_credits ?? 0}` }),
                            h(VChip, { size: "small", color: "info", variant: "tonal" }, { default: () => cardData.value.enrollment.status }),
                            cardData.value.summary.merit_position
                              ? h(VChip, { size: "small", color: "warning", variant: "tonal", prependIcon: "tabler-award" }, {
                                  default: () => `Orden de Mérito: ${cardData.value.summary.merit_position}° de ${cardData.value.summary.merit_total}`,
                                })
                              : null,
                          ]),
                        ]),
                    }),
                }),

                h(VRow, { class: "mb-4" }, {
                  default: () => [
                    renderKpiCard(
                      "Promedio Semestral (PPS)",
                      cardData.value.summary.semester_average !== null
                        ? Number(cardData.value.summary.semester_average).toFixed(2)
                        : "-",
                      `Nota aprobatoria ≥ ${cardData.value.summary.passing_score}`,
                      "tabler-chart-bar",
                      "primary"
                    ),
                    renderKpiCard(
                      "Unidades Aprobadas",
                      cardData.value.summary.approved_count,
                      `de ${cardData.value.summary.total_courses} matriculada(s)`,
                      "tabler-circle-check",
                      "success"
                    ),
                    renderKpiCard(
                      "Unidades Desaprobadas",
                      cardData.value.summary.failed_count,
                      cardData.value.summary.dpi_count > 0
                        ? `Incluye ${cardData.value.summary.dpi_count} por DPI`
                        : "Sin desaprobaciones DPI",
                      "tabler-circle-x",
                      cardData.value.summary.failed_count > 0 ? "error" : "secondary"
                    ),
                    renderKpiCard(
                      "En Curso",
                      cardData.value.summary.in_progress_count,
                      cardData.value.period.status === "SIN TERMINO" ? "Periodo en curso" : "Periodo finalizado",
                      "tabler-clock",
                      "warning"
                    ),
                  ],
                }),

                h(VCard, null, {
                  default: () =>
                    cardData.value.courses.length === 0
                      ? h(VCardText, { class: "pa-6" }, {
                          default: () => h(VAlert, { type: "info", variant: "tonal" }, { default: () => "El estudiante no tiene unidades didácticas registradas en este periodo." }),
                        })
                      : h(VTable, { class: "qm-table", hover: true }, {
                          default: () => [
                            h("thead", null, [
                              h("tr", null, [
                                h("th", null, "#"),
                                h("th", null, "Unidad Didáctica"),
                                h("th", { class: "text-center" }, "Ciclo"),
                                h("th", { class: "text-center" }, "Créd."),
                                h("th", null, "Docente"),
                                h("th", { class: "text-center" }, "Nota Final"),
                                h("th", { class: "text-center" }, "Condición"),
                              ]),
                            ]),
                            h(
                              "tbody",
                              null,
                              cardData.value.courses.map((c, idx) =>
                                h("tr", { key: c.classroom_id }, [
                                  h("td", null, idx + 1),
                                  h("td", { class: "font-weight-semibold text-body-2" }, [
                                    h("div", null, c.course),
                                    h("div", { class: "text-caption text-medium-emphasis" }, `${c.shift} · Sec. ${c.section}`),
                                  ]),
                                  h("td", { class: "text-center" }, c.cycle),
                                  h("td", { class: "text-center font-weight-medium" }, c.credits ?? "-"),
                                  h("td", { class: "text-body-2" }, c.teacher),
                                  h(
                                    "td",
                                    { class: "text-center font-weight-bold text-h6" },
                                    c.score_display
                                  ),
                                  h("td", { class: "text-center" }, [
                                    h(
                                      VChip,
                                      {
                                        size: "small",
                                        color: conditionColor(c.condition),
                                        variant: String(c.condition).startsWith("DESAPROBADO") ? "flat" : "tonal",
                                      },
                                      { default: () => c.condition }
                                    ),
                                  ]),
                                ])
                              )
                            ),
                          ],
                        }),
                }),
              ]
            : null,
    ]);
  },
});

typeof routeBlock === "function" && routeBlock(ReportCardView);

export { ReportCardView as default };
