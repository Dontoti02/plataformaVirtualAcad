import {
  d as defineComponent,
  h,
  l as ref,
  J as computed,
  G as watch,
  cd as onMounted,
  L as VCard,
  ay as VCardText,
  U as VCardActions,
  W as VBtn,
  A as VIcon,
  R as VAvatar,
  aB as toast,
  aH as api,
} from "./index-8c561bc9.js";
import { _ as AppAutocomplete } from "./AppAutocomplete.vue_vue_type_script_setup_true_lang-9b45fbe9.js";
import { _ as AppSelect } from "./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";
import { _ as AppTextField } from "./AppTextField.vue_vue_type_script_setup_true_lang-939503b0.js";
import { _ as AppDateTimePicker } from "./AppDateTimePicker.vue_vue_type_style_index_0_lang-7fbf27de.js";
import { _ as Modal } from "./Modal.vue_vue_type_script_setup_true_lang-f8a10ce7.js";
import { V as VAlert } from "./VAlert-48fed47d.js";
import { V as VChip } from "./VChip-14790242.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { V as VSpacer } from "./VSpacer-5736ebc7.js";
import { V as VTable } from "./VTable-57bde743.js";
import { V as VToolbar, a as VToolbarTitle } from "./VToolbar-d7796bdd.js";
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

const dpiReportApi = {
  getFilters: (periodId) => {
    const q = buildQuery(periodId ? { period_id: periodId } : {});
    return api.get(`/tenant/dpi-report/filters${q ? `?${q}` : ""}`);
  },
  getList: (payload) => api.post("/tenant/dpi-report/list", payload),
  getClassroomDetail: (id, params) => {
    const q = buildQuery(params);
    return api.get(`/tenant/secretary-attendance/classroom/${id}${q ? `?${q}` : ""}`);
  },
  exportReport: (type, params) => {
    const q = buildQuery(params);
    return api.getBlob(`/tenant/export/execute/dpi-report/${type}?${q}`);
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

const DpiReportView = defineComponent({
  __name: "dpi-report",
  setup() {
    const filtersLoading = ref(true);
    const listLoading = ref(false);
    const exporting = ref("");

    const periods = ref([]);
    const studyPrograms = ref([]);
    const cycles = ref([]);
    const shifts = ref([]);
    const classroomsCatalog = ref([]);

    const selectedPeriodId = ref(null);
    const selectedProgramId = ref(null);
    const selectedCycleId = ref(null);
    const selectedShiftId = ref(null);
    const selectedClassroomId = ref(null);
    const condition = ref("dpi");
    const startDate = ref(null);
    const endDate = ref(null);
    const searchQuery = ref("");

    const summary = ref({
      total_dpi_cases: 0,
      unique_dpi_students: 0,
      total_risk_cases: 0,
      unique_risk_students: 0,
      total_with_absences: 0,
      affected_classrooms: 0,
      affected_programs: 0,
      showing_count: 0,
    });
    const programsBreakdown = ref([]);
    const rows = ref([]);

    const page = ref(1);
    const pageSize = ref(20);

    const detailOpen = ref(false);
    const detailLoading = ref(false);
    const detailData = ref(null);

    let listSeq = 0;

    const conditionOptions = [
      { id: "dpi", label: "Desaprobados por inasistencia (DPI)" },
      { id: "all_alerts", label: "DPI y En Riesgo" },
      { id: "risk", label: "Solo En Riesgo" },
      { id: "with_absences", label: "Todos con faltas registradas" },
    ];

    const programSelectItems = computed(() => [
      { id: null, name: "Todos los programas" },
      ...studyPrograms.value,
    ]);

    const cycleSelectItems = computed(() => [
      { id: null, name: "Todos los ciclos" },
      ...cycles.value.map((c) => ({ id: c.id, name: `Ciclo ${c.name}` })),
    ]);

    const shiftSelectItems = computed(() => [
      { id: null, name: "Todos los turnos" },
      ...shifts.value,
    ]);

    const classroomSelectItems = computed(() =>
      classroomsCatalog.value
        .filter((c) => {
          if (selectedProgramId.value && c.study_program_id !== selectedProgramId.value) return false;
          if (selectedCycleId.value && c.cycle_id !== selectedCycleId.value) return false;
          if (selectedShiftId.value && c.shift_id !== selectedShiftId.value) return false;
          return true;
        })
        .map((c) => ({ id: c.id, title: `${c.label} — ${c.study_program}` }))
    );

    const totalPages = computed(() => Math.max(1, Math.ceil(rows.value.length / pageSize.value)));
    const pagedRows = computed(() => {
      const start = (page.value - 1) * pageSize.value;
      return rows.value.slice(start, start + pageSize.value);
    });

    const loadFilters = async (periodId = null) => {
      const isInitial = periods.value.length === 0;
      if (isInitial) filtersLoading.value = true;
      try {
        const res = await dpiReportApi.getFilters(periodId);
        const data = res.data || {};
        if (isInitial) {
          periods.value = data.periods || [];
          studyPrograms.value = data.study_programs || [];
          cycles.value = data.cycles || [];
          shifts.value = data.shifts || [];
          selectedPeriodId.value = data.current_period_id || (periods.value[0]?.id ?? null);
        }
        classroomsCatalog.value = data.classrooms || [];
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        if (isInitial) filtersLoading.value = false;
      }
    };

    const loadList = async () => {
      if (!selectedPeriodId.value) return;
      const seq = ++listSeq;
      listLoading.value = true;
      try {
        const res = await dpiReportApi.getList({
          period_id: selectedPeriodId.value,
          study_program_id: selectedProgramId.value,
          cycle_id: selectedCycleId.value,
          shift_id: selectedShiftId.value,
          classroom_id: selectedClassroomId.value,
          condition: condition.value,
          start_date: startDate.value || null,
          end_date: endDate.value || null,
          search: searchQuery.value.trim(),
        });
        if (seq !== listSeq) return;
        const data = res.data || {};
        summary.value = data.summary || summary.value;
        programsBreakdown.value = data.programs_breakdown || [];
        rows.value = data.rows || [];
        page.value = 1;
      } catch (err) {
        if (seq !== listSeq) return;
        toast.error(err?.message || err);
      } finally {
        if (seq === listSeq) listLoading.value = false;
      }
    };

    const handleDownload = async (type) => {
      if (!selectedPeriodId.value || exporting.value) return;
      exporting.value = type;
      try {
        const res = await dpiReportApi.exportReport(type, {
          period_id: selectedPeriodId.value,
          study_program_id: selectedProgramId.value,
          cycle_id: selectedCycleId.value,
          shift_id: selectedShiftId.value,
          classroom_id: selectedClassroomId.value,
          condition: condition.value,
          start_date: startDate.value || null,
          end_date: endDate.value || null,
          search: searchQuery.value.trim(),
        });
        await downloadBlobResponse(res, `reporte_desaprobados_dpi.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        exporting.value = "";
      }
    };

    const openClassroomDetail = async (item) => {
      detailOpen.value = true;
      detailLoading.value = true;
      detailData.value = null;
      try {
        const res = await dpiReportApi.getClassroomDetail(item.classroom_id, {
          start_date: startDate.value || null,
          end_date: endDate.value || null,
        });
        detailData.value = res.data || null;
      } catch (err) {
        toast.error(err?.message || err);
        detailOpen.value = false;
      } finally {
        detailLoading.value = false;
      }
    };

    watch(selectedPeriodId, async (newPid, oldPid) => {
      if (!newPid) return;
      if (oldPid && newPid !== oldPid) {
        selectedClassroomId.value = null;
        await loadFilters(newPid);
      }
      loadList();
    });

    watch([selectedProgramId, selectedCycleId, selectedShiftId, selectedClassroomId, condition, startDate, endDate], () => {
      if (selectedPeriodId.value) loadList();
    });

    let searchTimer = null;
    watch(searchQuery, () => {
      if (searchTimer) clearTimeout(searchTimer);
      searchTimer = setTimeout(() => {
        if (selectedPeriodId.value) loadList();
      }, 280);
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

    const renderDetailModal = () => {
      const info = detailData.value?.classroom;
      const meta = detailData.value?.meta || {};
      const participants = detailData.value?.participants || [];
      return h(
        Modal,
        {
          visible: detailOpen.value,
          isPersistent: false,
          isScrollable: true,
          width: "1050px",
          onClose: () => (detailOpen.value = false),
        },
        {
          default: () =>
            h(VCard, null, {
              default: () => [
                h(VToolbar, { flat: true }, {
                  default: () => [
                    h(VToolbarTitle, { class: "d-flex align-center gap-2 text-truncate" }, {
                      default: () => [
                        h(VIcon, { icon: "tabler-user-x", color: "error", size: 22 }),
                        h("span", { class: "text-truncate" }, info ? `${info.course} — Detalle de asistencia` : "Detalle de aula"),
                      ],
                    }),
                    h(VSpacer),
                    h(VBtn, { icon: "tabler-x", variant: "text", onClick: () => (detailOpen.value = false) }),
                  ],
                }),
                h(VCardText, { class: "pa-5" }, {
                  default: () =>
                    detailLoading.value
                      ? h(VSkeletonLoader, { type: "table" })
                      : detailData.value
                        ? [
                            h("div", { class: "d-flex flex-wrap gap-2 align-center mb-4" }, [
                              h(VChip, { size: "small", color: "primary", variant: "tonal" }, { default: () => info.study_program }),
                              h(VChip, { size: "small", color: "secondary", variant: "tonal" }, { default: () => `Ciclo ${info.cycle} · ${info.shift} · Sec. ${info.section}` }),
                              h(VChip, { size: "small", color: "info", variant: "tonal" }, { default: () => `Docente: ${info.teacher_name}` }),
                              h(VChip, { size: "small", color: "error", variant: "tonal" }, { default: () => `Regla DPI: ≥ ${meta.dpi_percentage}% de ${meta.dpi_base_sessions} clases (≥ ${meta.dpi_min_absences} F)` }),
                            ]),
                            h(VTable, { density: "compact", class: "qm-table" }, {
                              default: () => [
                                h("thead", null, [
                                  h("tr", null, [
                                    h("th", null, "#"),
                                    h("th", null, "DNI"),
                                    h("th", null, "Estudiante"),
                                    h("th", { class: "text-center" }, "P"),
                                    h("th", { class: "text-center" }, "T"),
                                    h("th", { class: "text-center" }, "F"),
                                    h("th", { class: "text-center" }, "% Inasist."),
                                    h("th", { class: "text-center" }, "Condición"),
                                  ]),
                                ]),
                                h(
                                  "tbody",
                                  null,
                                  participants.map((st, idx) =>
                                    h("tr", { key: st.id }, [
                                      h("td", null, idx + 1),
                                      h("td", { class: "text-caption" }, st.document_number || "-"),
                                      h("td", { class: "font-weight-medium" }, st.person),
                                      h("td", { class: "text-center text-success" }, String(st.attended ?? 0)),
                                      h("td", { class: "text-center text-warning" }, String(st.late ?? 0)),
                                      h("td", { class: "text-center text-error font-weight-bold" }, String(st.absence ?? 0)),
                                      h("td", { class: "text-center" }, `${Number(st.absence_percentage || 0).toFixed(1)}%`),
                                      h("td", { class: "text-center" }, [
                                        h(
                                          VChip,
                                          {
                                            size: "x-small",
                                            color: st.is_dpi ? "error" : st.is_risk ? "warning" : st.condition === "REGULAR" ? "success" : "secondary",
                                            variant: st.is_dpi ? "flat" : "tonal",
                                          },
                                          { default: () => st.condition || "-" }
                                        ),
                                      ]),
                                    ])
                                  )
                                ),
                              ],
                            }),
                          ]
                        : null,
                }),
                h(VCardActions, { class: "px-5 pb-4 justify-end" }, {
                  default: () => h(VBtn, { variant: "tonal", onClick: () => (detailOpen.value = false) }, { default: () => "Cerrar" }),
                }),
              ],
            }),
        }
      );
    };

    return () => h("div", null, [
      // Header
      h(VCard, { class: "mb-4" }, {
        default: () =>
          h(VCardText, { class: "pa-5" }, {
            default: () =>
              h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-3" }, [
                h("div", null, [
                  h("div", { class: "d-flex align-center gap-2 mb-1" }, [
                    h(VIcon, { icon: "tabler-user-x", size: 28, color: "error" }),
                    h("h2", { class: "text-h5 font-weight-bold mb-0" }, "Estudiantes Desaprobados por Inasistencia (DPI)"),
                  ]),
                  h(
                    "div",
                    { class: "text-body-2 text-medium-emphasis" },
                    "Reporte consolidado de estudiantes que superan el límite de inasistencias configurado por programa o unidad didáctica."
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
                      disabled: listLoading.value || !selectedPeriodId.value,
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
                      disabled: listLoading.value || !selectedPeriodId.value,
                      onClick: () => handleDownload("pdf"),
                    },
                    { default: () => "Descargar PDF" }
                  ),
                ]),
              ]),
          }),
      }),

      // KPIs
      h(VRow, { class: "mb-4" }, {
        default: () => [
          renderKpiCard(
            "Casos Desaprobados (DPI)",
            summary.value.total_dpi_cases,
            `${summary.value.unique_dpi_students} estudiante(s) único(s)`,
            "tabler-user-x",
            summary.value.total_dpi_cases > 0 ? "error" : "secondary"
          ),
          renderKpiCard(
            "En Riesgo de DPI",
            summary.value.total_risk_cases,
            `${summary.value.unique_risk_students} estudiante(s) en alerta`,
            "tabler-alert-triangle",
            summary.value.total_risk_cases > 0 ? "warning" : "secondary"
          ),
          renderKpiCard(
            "Con Inasistencias",
            summary.value.total_with_absences,
            "Casos con al menos 1 falta",
            "tabler-calendar-minus",
            "info"
          ),
          renderKpiCard(
            "Aulas / Programas DPI",
            `${summary.value.affected_classrooms} / ${summary.value.affected_programs}`,
            "Unidades y programas afectados",
            "tabler-school",
            "primary"
          ),
        ],
      }),

      // Filters
      h(VCard, { class: "mb-4" }, {
        default: () =>
          h(VCardText, { class: "pa-4" }, {
            default: () => [
              h(VRow, { dense: true, align: "end" }, {
                default: () => [
                  h(VCol, { cols: "12", sm: "6", md: "2" }, {
                    default: () =>
                      h(AppSelect, {
                        modelValue: selectedPeriodId.value,
                        "onUpdate:modelValue": (val) => (selectedPeriodId.value = val),
                        items: periods.value,
                        itemTitle: "name",
                        itemValue: "id",
                        label: "Periodo",
                        hideDetails: true,
                      }),
                  }),
                  h(VCol, { cols: "12", sm: "6", md: "4" }, {
                    default: () =>
                      h(AppSelect, {
                        modelValue: selectedProgramId.value,
                        "onUpdate:modelValue": (val) => {
                          selectedProgramId.value = val ?? null;
                          selectedClassroomId.value = null;
                        },
                        items: programSelectItems.value,
                        itemTitle: "name",
                        itemValue: "id",
                        label: "Programa de estudios",
                        clearable: true,
                        hideDetails: true,
                      }),
                  }),
                  h(VCol, { cols: "6", md: "3" }, {
                    default: () =>
                      h(AppSelect, {
                        modelValue: selectedCycleId.value,
                        "onUpdate:modelValue": (val) => {
                          selectedCycleId.value = val ?? null;
                          selectedClassroomId.value = null;
                        },
                        items: cycleSelectItems.value,
                        itemTitle: "name",
                        itemValue: "id",
                        label: "Ciclo",
                        clearable: true,
                        hideDetails: true,
                      }),
                  }),
                  h(VCol, { cols: "6", md: "3" }, {
                    default: () =>
                      h(AppSelect, {
                        modelValue: selectedShiftId.value,
                        "onUpdate:modelValue": (val) => {
                          selectedShiftId.value = val ?? null;
                          selectedClassroomId.value = null;
                        },
                        items: shiftSelectItems.value,
                        itemTitle: "name",
                        itemValue: "id",
                        label: "Turno",
                        clearable: true,
                        hideDetails: true,
                      }),
                  }),
                ],
              }),
              h(VRow, { dense: true, class: "mt-3", align: "end" }, {
                default: () => [
                  h(VCol, { cols: "12", md: "3" }, {
                    default: () =>
                      h(AppSelect, {
                        modelValue: condition.value,
                        "onUpdate:modelValue": (val) => (condition.value = val || "dpi"),
                        items: conditionOptions,
                        itemTitle: "label",
                        itemValue: "id",
                        label: "Mostrar condición",
                        hideDetails: true,
                      }),
                  }),
                  h(VCol, { cols: "12", md: "3" }, {
                    default: () =>
                      h(AppAutocomplete, {
                        modelValue: selectedClassroomId.value,
                        "onUpdate:modelValue": (val) => (selectedClassroomId.value = val ?? null),
                        items: classroomSelectItems.value,
                        itemTitle: "title",
                        itemValue: "id",
                        label: "Unidad didáctica (opcional)",
                        placeholder: "Todas las unidades",
                        clearable: true,
                        hideDetails: true,
                      }),
                  }),
                  h(VCol, { cols: "6", md: "2" }, {
                    default: () =>
                      h(AppDateTimePicker, {
                        modelValue: startDate.value,
                        "onUpdate:modelValue": (val) => (startDate.value = val || null),
                        label: "Desde",
                        placeholder: "Inicio",
                        clearable: true,
                        hideDetails: true,
                      }),
                  }),
                  h(VCol, { cols: "6", md: "2" }, {
                    default: () =>
                      h(AppDateTimePicker, {
                        modelValue: endDate.value,
                        "onUpdate:modelValue": (val) => (endDate.value = val || null),
                        label: "Hasta",
                        placeholder: "Fin",
                        clearable: true,
                        hideDetails: true,
                      }),
                  }),
                  h(VCol, { cols: "12", md: "2" }, {
                    default: () =>
                      h(AppTextField, {
                        modelValue: searchQuery.value,
                        "onUpdate:modelValue": (val) => (searchQuery.value = val || ""),
                        label: "Buscar",
                        placeholder: "DNI o estudiante...",
                        prependInnerIcon: "tabler-search",
                        clearable: true,
                        hideDetails: true,
                      }),
                  }),
                ],
              }),
            ],
          }),
      }),

      // Table
      h(VCard, null, {
        default: () =>
          filtersLoading.value || listLoading.value
            ? h(VCardText, { class: "pa-4" }, { default: () => h(VSkeletonLoader, { type: "table" }) })
            : rows.value.length === 0
              ? h(VCardText, { class: "pa-8 text-center" }, {
                  default: () => [
                    h(VIcon, { icon: "tabler-circle-check", size: 44, color: "success", class: "mb-2" }),
                    h(
                      "div",
                      { class: "text-body-1 font-weight-medium mb-1" },
                      condition.value === "dpi"
                        ? "No se registran estudiantes desaprobados por inasistencia (DPI) bajo los filtros seleccionados."
                        : "No se encontraron estudiantes que coincidan con los filtros seleccionados."
                    ),
                    h(
                      "div",
                      { class: "text-body-2 text-medium-emphasis mb-4" },
                      condition.value === "dpi" && summary.value.total_with_absences > 0
                        ? `Hay ${summary.value.total_with_absences} caso(s) con faltas registradas que aún no superan el umbral DPI.`
                        : "Puedes cambiar el periodo, programa de estudios o condición para consultar otros casos."
                    ),
                    condition.value === "dpi" && summary.value.total_with_absences > 0
                      ? h(
                          VBtn,
                          {
                            color: "primary",
                            variant: "tonal",
                            class: "text-none",
                            onClick: () => (condition.value = "with_absences"),
                          },
                          { default: () => `Ver estudiantes con inasistencias (${summary.value.total_with_absences})` }
                        )
                      : null,
                  ],
                })
              : [
                  h("div", { class: "px-4 py-3 d-flex justify-space-between align-center flex-wrap gap-2 border-b" }, [
                    h(
                      "div",
                      { class: "text-body-2 text-medium-emphasis" },
                      `Mostrando ${pagedRows.value.length} de ${rows.value.length} registro(s)`
                    ),
                    totalPages.value > 1
                      ? h("div", { class: "d-flex align-center gap-2" }, [
                          h(VBtn, {
                            size: "small",
                            variant: "tonal",
                            icon: "tabler-chevron-left",
                            disabled: page.value <= 1,
                            onClick: () => page.value--,
                          }),
                          h("span", { class: "text-body-2" }, `Página ${page.value} de ${totalPages.value}`),
                          h(VBtn, {
                            size: "small",
                            variant: "tonal",
                            icon: "tabler-chevron-right",
                            disabled: page.value >= totalPages.value,
                            onClick: () => page.value++,
                          }),
                        ])
                      : null,
                  ]),
                  h(VTable, { class: "qm-table", hover: true }, {
                    default: () => [
                      h("thead", null, [
                        h("tr", null, [
                          h("th", null, "#"),
                          h("th", null, "DNI"),
                          h("th", null, "Estudiante"),
                          h("th", null, "Programa / Unidad Didáctica"),
                          h("th", null, "Docente"),
                          h("th", { class: "text-center" }, "P / T / F"),
                          h("th", { class: "text-center" }, "% Inasist."),
                          h("th", { class: "text-center" }, "Condición"),
                          h("th", { class: "text-center" }, "Aula"),
                        ]),
                      ]),
                      h(
                        "tbody",
                        null,
                        pagedRows.value.map((item, idx) =>
                          h("tr", { key: `${item.classroom_id}-${item.person_id}` }, [
                            h("td", null, (page.value - 1) * pageSize.value + idx + 1),
                            h("td", { class: "text-caption font-weight-medium" }, item.document_number),
                            h("td", { class: "font-weight-semibold text-body-2" }, item.student_names),
                            h("td", null, [
                              h("div", { class: "text-caption text-primary font-weight-semibold" }, item.study_program),
                              h("div", { class: "font-weight-bold text-body-2" }, item.course),
                              h("div", { class: "text-caption text-medium-emphasis" }, `Ciclo ${item.cycle} · ${item.shift} · Sec. ${item.section}`),
                            ]),
                            h("td", { class: "text-body-2" }, item.teacher_name),
                            h("td", { class: "text-center" }, [
                              h("div", { class: "d-flex justify-center gap-1" }, [
                                h(VChip, { size: "x-small", color: "success", variant: "tonal" }, { default: () => `${item.attended}P` }),
                                h(VChip, { size: "x-small", color: "warning", variant: "tonal" }, { default: () => `${item.late}T` }),
                                h(VChip, { size: "x-small", color: "error", variant: "tonal" }, { default: () => `${item.absence}F` }),
                              ]),
                              h("div", { class: "text-caption text-medium-emphasis mt-1" }, `Base: ${item.total_classes} cl. (DPI ≥${item.dpi_min_absences}F)`),
                            ]),
                            h("td", { class: "text-center font-weight-bold" }, `${Number(item.absence_percentage).toFixed(1)}%`),
                            h("td", { class: "text-center" }, [
                              h(
                                VChip,
                                {
                                  size: "x-small",
                                  color: item.is_dpi ? "error" : item.is_risk ? "warning" : "secondary",
                                  variant: item.is_dpi ? "flat" : "tonal",
                                },
                                { default: () => item.condition }
                              ),
                            ]),
                            h("td", { class: "text-center" }, [
                              h(VBtn, {
                                size: "small",
                                color: "primary",
                                variant: "tonal",
                                icon: "tabler-eye",
                                onClick: () => openClassroomDetail(item),
                              }),
                            ]),
                          ])
                        )
                      ),
                    ],
                  }),
                ],
      }),

      renderDetailModal(),
    ]);
  },
});

typeof routeBlock === "function" && routeBlock(DpiReportView);

export { DpiReportView as default };
