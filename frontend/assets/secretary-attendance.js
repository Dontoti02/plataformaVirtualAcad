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
import { V as VTabs, a as VTab } from "./VTabs-6536e886.js";
import { V as VToolbar, a as VToolbarTitle } from "./VToolbar-d7796bdd.js";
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

const secretaryAttendanceApi = {
  getFilters: () => api.get("/tenant/secretary-attendance/filters"),
  getList: (payload) => api.post("/tenant/secretary-attendance/list", payload),
  getClassroomDetail: (id, params) => {
    const q = buildQuery(params);
    return api.get(`/tenant/secretary-attendance/classroom/${id}${q ? `?${q}` : ""}`);
  },
  downloadClassroomConsolidated: (type, classroomId, params) => {
    const q = buildQuery({ classroom_id: classroomId, ...(params || {}) });
    return api.getBlob(`/tenant/export/execute/attendance-consolidated/${type}?${q}`);
  },
  downloadProgramZip: (type, params) => {
    const q = buildQuery(params);
    return api.getBlob(`/tenant/secretary-attendance/export-program/${type}${q ? `?${q}` : ""}`);
  },
  downloadAttendanceSummary: (type, params) => {
    const q = buildQuery(params);
    return api.getBlob(`/tenant/export/execute/attendance-summary/${type}${q ? `?${q}` : ""}`);
  },
  listStudents: (payload) => api.post("/tenant/secretary-attendance/students", payload),
  getStudentAttendance: (payload) => api.post("/tenant/secretary-attendance/student-report", payload),
  downloadStudentAttendance: (type, params) => {
    const q = buildQuery(params);
    return api.getBlob(`/tenant/export/execute/student-attendance/${type}${q ? `?${q}` : ""}`);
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

const formatDateShort = (val) => {
  if (!val) return "-";
  const parts = String(val).trim().split(" ")[0].split("-");
  if (parts.length !== 3) return String(val);
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
};

const SecretaryAttendanceView = defineComponent({
  __name: "secretary-attendance",
  setup() {
    const filtersLoading = ref(true);
    const listLoading = ref(false);
    const downloadingKey = ref("");
    const activeTab = ref("classrooms");

    const studentOptions = ref([]);
    const studentsLoading = ref(false);
    const selectedStudentId = ref(null);
    const studentPeriodId = ref(null);
    const studentStartDate = ref(null);
    const studentEndDate = ref(null);
    const studentReportLoading = ref(false);
    const studentReportData = ref(null);
    let studentSearchTimer = null;

    const periods = ref([]);
    const cycles = ref([]);
    const shifts = ref([]);

    const selectedPeriodId = ref(null);
    const selectedProgramId = ref(null);
    const selectedCycleId = ref(null);
    const selectedShiftId = ref(null);
    const startDate = ref(null);
    const endDate = ref(null);
    const searchQuery = ref("");
    const onlyWithAttendance = ref(true);
    const showProgramStrip = ref(true);

    const programsSummary = ref([]);
    const classrooms = ref([]);
    const summaryData = ref({
      total_classrooms: 0,
      with_attendance: 0,
      sessions_count: 0,
      total_students: 0,
      dpi_alerts: 0,
      risk_alerts: 0,
    });

    const page = ref(1);
    const pageSize = ref(15);

    const detailOpen = ref(false);
    const detailLoading = ref(false);
    const detailData = ref(null);

    let listSeq = 0;
    let initialScopeSet = false;

    const cycleSelectItems = computed(() => [
      { id: null, name: "Todos los ciclos" },
      ...cycles.value.map((c) => ({ id: c.id, name: `Ciclo ${c.name}` })),
    ]);

    const shiftSelectItems = computed(() => [
      { id: null, name: "Todos los turnos" },
      ...shifts.value,
    ]);

    const programSelectItems = computed(() =>
      programsSummary.value.map((p) => ({
        id: p.id,
        title: `${p.name} (${p.with_attendance}/${p.total_classrooms} c/asist.)`,
      }))
    );

    const filteredClassrooms = computed(() => {
      const q = searchQuery.value.trim().toLowerCase();
      return classrooms.value.filter((item) => {
        if (onlyWithAttendance.value && !item.has_attendance) return false;
        if (!q) return true;
        const haystack = [
          item.study_program,
          item.course,
          item.cycle,
          item.shift,
          item.section,
          item.teacher_name || "",
        ]
          .join(" ")
          .toLowerCase();
        return haystack.includes(q);
      });
    });

    const allInScopeCount = computed(() => {
      const q = searchQuery.value.trim().toLowerCase();
      if (!q) return classrooms.value.length;
      return classrooms.value.filter((item) => {
        const haystack = [
          item.study_program,
          item.course,
          item.cycle,
          item.shift,
          item.section,
          item.teacher_name || "",
        ]
          .join(" ")
          .toLowerCase();
        return haystack.includes(q);
      }).length;
    });

    const withAttInScopeCount = computed(() => {
      const q = searchQuery.value.trim().toLowerCase();
      return classrooms.value.filter((item) => {
        if (!item.has_attendance) return false;
        if (!q) return true;
        const haystack = [
          item.study_program,
          item.course,
          item.cycle,
          item.shift,
          item.section,
          item.teacher_name || "",
        ]
          .join(" ")
          .toLowerCase();
        return haystack.includes(q);
      }).length;
    });

    const totalPages = computed(() =>
      Math.max(1, Math.ceil(filteredClassrooms.value.length / pageSize.value))
    );

    const pagedClassrooms = computed(() => {
      const start = (page.value - 1) * pageSize.value;
      return filteredClassrooms.value.slice(start, start + pageSize.value);
    });

    const loadList = async () => {
      if (!selectedPeriodId.value) return;
      const seq = ++listSeq;
      listLoading.value = true;
      try {
        const res = await secretaryAttendanceApi.getList({
          period_id: selectedPeriodId.value,
          study_program_id: selectedProgramId.value,
          cycle_id: selectedCycleId.value,
          shift_id: selectedShiftId.value,
          start_date: startDate.value || null,
          end_date: endDate.value || null,
        });
        if (seq !== listSeq) return;
        const data = res.data || {};
        programsSummary.value = data.study_programs || [];
        classrooms.value = data.classrooms || [];
        summaryData.value = data.summary || summaryData.value;
        if (!initialScopeSet) {
          initialScopeSet = true;
          onlyWithAttendance.value = (data.summary?.with_attendance || 0) > 0;
        }
        page.value = 1;
      } catch (err) {
        if (seq !== listSeq) return;
        toast.error(err?.response?.data?.message || err?.message || err);
      } finally {
        if (seq === listSeq) listLoading.value = false;
      }
    };

    const loadFilters = async () => {
      filtersLoading.value = true;
      try {
        const res = await secretaryAttendanceApi.getFilters();
        const data = res.data || {};
        periods.value = data.periods || [];
        cycles.value = data.cycles || [];
        shifts.value = data.shifts || [];
        selectedPeriodId.value = data.current_period_id || (periods.value[0]?.id ?? null);
        studentPeriodId.value = selectedPeriodId.value;
        loadStudentOptions("");
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        filtersLoading.value = false;
      }
    };

    const handleDownloadSingle = async (item, type) => {
      const key = `row-${item.classroom_id}-${type}`;
      if (downloadingKey.value) return;
      downloadingKey.value = key;
      try {
        const res = await secretaryAttendanceApi.downloadClassroomConsolidated(type, item.classroom_id, {
          start_date: startDate.value || null,
          end_date: endDate.value || null,
        });
        await downloadBlobResponse(res, `asistencia_${item.course}.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        downloadingKey.value = "";
      }
    };

    const handleDownloadProgramZip = async (type) => {
      const key = `zip-${type}`;
      if (downloadingKey.value || !selectedPeriodId.value) return;
      downloadingKey.value = key;
      try {
        const res = await secretaryAttendanceApi.downloadProgramZip(type, {
          period_id: selectedPeriodId.value,
          study_program_id: selectedProgramId.value,
          cycle_id: selectedCycleId.value,
          shift_id: selectedShiftId.value,
          start_date: startDate.value || null,
          end_date: endDate.value || null,
          search: searchQuery.value.trim(),
        });
        await downloadBlobResponse(res, `asistencias_${type}.zip`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        downloadingKey.value = "";
      }
    };

    const openDetail = async (item) => {
      detailOpen.value = true;
      detailLoading.value = true;
      detailData.value = null;
      try {
        const res = await secretaryAttendanceApi.getClassroomDetail(item.classroom_id, {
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

    const handleDownloadSummary = async (type) => {
      const key = `summary-${type}`;
      if (downloadingKey.value || !selectedPeriodId.value) return;
      downloadingKey.value = key;
      try {
        const res = await secretaryAttendanceApi.downloadAttendanceSummary(type, {
          period_id: selectedPeriodId.value,
          study_program_id: selectedProgramId.value,
          cycle_id: selectedCycleId.value,
          shift_id: selectedShiftId.value,
          start_date: startDate.value || null,
          end_date: endDate.value || null,
          only_with_attendance: onlyWithAttendance.value ? 1 : 0,
          search: searchQuery.value.trim(),
        });
        await downloadBlobResponse(res, `resumen_asistencia.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        downloadingKey.value = "";
      }
    };

    const studentSelectItems = computed(() =>
      studentOptions.value.map((s) => ({
        id: s.id,
        title: `${s.document_number ? s.document_number + " - " : ""}${s.names}`,
      }))
    );

    const studentPeriodSelectItems = computed(() => [
      { id: null, name: "Todos los periodos" },
      ...periods.value,
    ]);

    const loadStudentOptions = async (search = "") => {
      studentsLoading.value = true;
      try {
        const res = await secretaryAttendanceApi.listStudents({
          period_id: studentPeriodId.value,
          search: search || null,
        });
        studentOptions.value = res.data || [];
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        studentsLoading.value = false;
      }
    };

    const loadStudentReport = async () => {
      if (!selectedStudentId.value) {
        studentReportData.value = null;
        return;
      }
      studentReportLoading.value = true;
      try {
        const res = await secretaryAttendanceApi.getStudentAttendance({
          person_id: selectedStudentId.value,
          period_id: studentPeriodId.value,
          start_date: studentStartDate.value || null,
          end_date: studentEndDate.value || null,
        });
        studentReportData.value = res.data || null;
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        studentReportLoading.value = false;
      }
    };

    const handleDownloadStudent = async (type) => {
      if (!selectedStudentId.value || downloadingKey.value) return;
      downloadingKey.value = `student-${type}`;
      try {
        const res = await secretaryAttendanceApi.downloadStudentAttendance(type, {
          person_id: selectedStudentId.value,
          period_id: studentPeriodId.value,
          start_date: studentStartDate.value || null,
          end_date: studentEndDate.value || null,
        });
        await downloadBlobResponse(res, `asistencia_estudiante.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        downloadingKey.value = "";
      }
    };

    const onStudentSearchInput = (q) => {
      if (studentSearchTimer) clearTimeout(studentSearchTimer);
      studentSearchTimer = setTimeout(() => {
        loadStudentOptions((q || "").trim());
      }, 300);
    };

    watch([selectedPeriodId, selectedProgramId, selectedCycleId, selectedShiftId, startDate, endDate], () => {
      if (selectedPeriodId.value) loadList();
    });

    watch([selectedStudentId, studentPeriodId, studentStartDate, studentEndDate], () => {
      if (selectedStudentId.value) loadStudentReport();
    });

    watch(studentPeriodId, () => {
      loadStudentOptions("");
    });

    watch([onlyWithAttendance, searchQuery], () => {
      page.value = 1;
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
          width: "1100px",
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
                        h(VIcon, { icon: "tabler-calendar-check", color: "primary", size: 22 }),
                        h("span", { class: "text-truncate" }, info ? info.course : "Consolidado de asistencias"),
                      ],
                    }),
                    h(VSpacer),
                    info
                      ? h("div", { class: "d-flex gap-2 me-2" }, [
                          h(
                            VBtn,
                            {
                              size: "small",
                              color: "success",
                              variant: "tonal",
                              class: "text-none",
                              prependIcon: "mdi-file-excel",
                              loading: downloadingKey.value === `row-${info.id}-xlsx`,
                              onClick: () => handleDownloadSingle({ classroom_id: info.id, course: info.course }, "xlsx"),
                            },
                            { default: () => "Excel" }
                          ),
                          h(
                            VBtn,
                            {
                              size: "small",
                              color: "error",
                              variant: "tonal",
                              class: "text-none",
                              prependIcon: "mdi-file-pdf-box",
                              loading: downloadingKey.value === `row-${info.id}-pdf`,
                              onClick: () => handleDownloadSingle({ classroom_id: info.id, course: info.course }, "pdf"),
                            },
                            { default: () => "PDF" }
                          ),
                        ])
                      : null,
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
                              h(VChip, { size: "small", color: "success", variant: "tonal" }, { default: () => `${meta.dates_count || 0} reg. / ${meta.dpi_base_sessions || 16} clases · ${meta.regular_count || 0} regulares` }),
                              (meta.risk_count || 0) > 0
                                ? h(VChip, { size: "small", color: "warning", variant: "tonal" }, { default: () => `${meta.risk_count} En riesgo (≥${meta.risk_threshold || 20}%)` })
                                : null,
                              (meta.dpi_count || 0) > 0
                                ? h(VChip, { size: "small", color: "error", variant: "flat" }, { default: () => `${meta.dpi_count} Desaprobado DPI (≥${meta.dpi_threshold || 30}%)` })
                                : null,
                            ]),
                            h(VTable, { density: "compact", class: "qm-table" }, {
                              default: () => [
                                h("thead", null, [
                                  h("tr", null, [
                                    h("th", null, "#"),
                                    h("th", null, "DNI"),
                                    h("th", null, "Estudiante"),
                                    h("th", { class: "text-center" }, "Presente (P)"),
                                    h("th", { class: "text-center" }, "Tardanza (T)"),
                                    h("th", { class: "text-center" }, "Falta (F)"),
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
                                      h("td", { class: "text-center text-success font-weight-semibold" }, String(st.attended ?? 0)),
                                      h("td", { class: "text-center text-warning font-weight-semibold" }, String(st.late ?? 0)),
                                      h("td", { class: "text-center text-error font-weight-semibold" }, String(st.absence ?? 0)),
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
                  default: () =>
                    h(VBtn, { variant: "tonal", onClick: () => (detailOpen.value = false) }, { default: () => "Cerrar" }),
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
            default: () => [
              h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-3" }, [
                h("div", null, [
                  h("div", { class: "d-flex align-center gap-2 mb-1" }, [
                    h(VIcon, { icon: "tabler-calendar-check", size: 28, color: "primary" }),
                    h("h2", { class: "text-h5 font-weight-bold mb-0" }, "Asistencias de Estudiantes"),
                  ]),
                  h(
                    "div",
                    { class: "text-body-2 text-medium-emphasis" },
                    "Descarga el consolidado oficial en Excel o PDF por unidad didáctica o empaquetado por programa de estudios."
                  ),
                ]),
                h("div", { class: "d-flex flex-wrap gap-2" }, [
                  activeTab.value === "classrooms"
                    ? [
                        h(
                          VBtn,
                          {
                            color: "primary",
                            variant: "outlined",
                            class: "text-none",
                            prependIcon: "mdi-file-excel",
                            loading: downloadingKey.value === "summary-xlsx",
                            disabled: listLoading.value || filteredClassrooms.value.length === 0,
                            onClick: () => handleDownloadSummary("xlsx"),
                          },
                          { default: () => "Resumen Excel" }
                        ),
                        h(
                          VBtn,
                          {
                            color: "primary",
                            variant: "outlined",
                            class: "text-none",
                            prependIcon: "mdi-file-pdf-box",
                            loading: downloadingKey.value === "summary-pdf",
                            disabled: listLoading.value || filteredClassrooms.value.length === 0,
                            onClick: () => handleDownloadSummary("pdf"),
                          },
                          { default: () => "Resumen PDF" }
                        ),
                        h(VTooltip, { text: "Descargar todas las unidades didácticas visibles con asistencia en un ZIP de archivos Excel" }, {
                          activator: ({ props }) =>
                            h(
                              VBtn,
                              {
                                ...props,
                                color: "success",
                                variant: "tonal",
                                class: "text-none",
                                prependIcon: "mdi-folder-zip",
                                loading: downloadingKey.value === "zip-xlsx",
                                disabled: listLoading.value || withAttInScopeCount.value === 0,
                                onClick: () => handleDownloadProgramZip("xlsx"),
                              },
                              { default: () => `ZIP Excel (${withAttInScopeCount.value})` }
                            ),
                        }),
                        h(VTooltip, { text: "Descargar todas las unidades didácticas visibles con asistencia en un ZIP de reportes PDF" }, {
                          activator: ({ props }) =>
                            h(
                              VBtn,
                              {
                                ...props,
                                color: "error",
                                variant: "tonal",
                                class: "text-none",
                                prependIcon: "mdi-file-pdf-box",
                                loading: downloadingKey.value === "zip-pdf",
                                disabled: listLoading.value || withAttInScopeCount.value === 0,
                                onClick: () => handleDownloadProgramZip("pdf"),
                              },
                              { default: () => `ZIP PDF (${withAttInScopeCount.value})` }
                            ),
                        }),
                      ]
                    : [
                        h(
                          VBtn,
                          {
                            color: "success",
                            variant: "tonal",
                            class: "text-none",
                            prependIcon: "mdi-file-excel",
                            loading: downloadingKey.value === "student-xlsx",
                            disabled: !studentReportData.value || studentReportLoading.value,
                            onClick: () => handleDownloadStudent("xlsx"),
                          },
                          { default: () => "Excel Estudiante" }
                        ),
                        h(
                          VBtn,
                          {
                            color: "error",
                            variant: "tonal",
                            class: "text-none",
                            prependIcon: "mdi-file-pdf-box",
                            loading: downloadingKey.value === "student-pdf",
                            disabled: !studentReportData.value || studentReportLoading.value,
                            onClick: () => handleDownloadStudent("pdf"),
                          },
                          { default: () => "PDF Estudiante" }
                        ),
                      ],
                ]),
              ]),
              h(
                VTabs,
                {
                  modelValue: activeTab.value,
                  "onUpdate:modelValue": (val) => (activeTab.value = val),
                  class: "v-tabs-pill mt-4",
                },
                {
                  default: () => [
                    h(VTab, { value: "classrooms" }, { default: () => "1. Por Unidad Didáctica y Programa" }),
                    h(VTab, { value: "student" }, { default: () => "2. Reporte Individual por Estudiante" }),
                  ],
                }
              ),
            ],
          }),
      }),

      ...(activeTab.value === "student"
        ? [
            h(VCard, { class: "mb-4" }, {
              default: () =>
                h(VCardText, { class: "pa-4" }, {
                  default: () =>
                    h(VRow, { dense: true, align: "end" }, {
                      default: () => [
                        h(VCol, { cols: "12", md: "4" }, {
                          default: () =>
                            h(AppAutocomplete, {
                              modelValue: selectedStudentId.value,
                              "onUpdate:modelValue": (val) => (selectedStudentId.value = val ?? null),
                              "onUpdate:search": onStudentSearchInput,
                              noFilter: true,
                              items: studentSelectItems.value,
                              itemTitle: "title",
                              itemValue: "id",
                              label: "Buscar estudiante (DNI o Apellidos)",
                              placeholder: "Escribe DNI o apellidos...",
                              loading: studentsLoading.value,
                              clearable: true,
                              hideDetails: true,
                            }),
                        }),
                        h(VCol, { cols: "12", sm: "4", md: "3" }, {
                          default: () =>
                            h(AppSelect, {
                              modelValue: studentPeriodId.value,
                              "onUpdate:modelValue": (val) => (studentPeriodId.value = val ?? null),
                              items: studentPeriodSelectItems.value,
                              itemTitle: "name",
                              itemValue: "id",
                              label: "Periodo",
                              clearable: true,
                              hideDetails: true,
                            }),
                        }),
                        h(VCol, { cols: "6", sm: "4", md: "2" }, {
                          default: () =>
                            h(AppDateTimePicker, {
                              modelValue: studentStartDate.value,
                              "onUpdate:modelValue": (val) => (studentStartDate.value = val || null),
                              label: "Desde",
                              clearable: true,
                              hideDetails: true,
                            }),
                        }),
                        h(VCol, { cols: "6", sm: "4", md: "2" }, {
                          default: () =>
                            h(AppDateTimePicker, {
                              modelValue: studentEndDate.value,
                              "onUpdate:modelValue": (val) => (studentEndDate.value = val || null),
                              label: "Hasta",
                              clearable: true,
                              hideDetails: true,
                            }),
                        }),
                      ],
                    }),
                }),
            }),
            !selectedStudentId.value
              ? h(VCard, null, {
                  default: () =>
                    h(VCardText, { class: "pa-8 text-center text-medium-emphasis" }, "Busca y selecciona un estudiante para consultar y descargar su reporte de asistencia."),
                })
              : studentReportLoading.value
                ? h(VCard, null, { default: () => h(VCardText, { class: "pa-4" }, { default: () => h(VSkeletonLoader, { type: "table" }) }) })
                : studentReportData.value
                  ? [
                      h(VRow, { class: "mb-4" }, {
                        default: () => [
                          renderKpiCard("Cursos matriculados", studentReportData.value.summary.total_courses, `${studentReportData.value.summary.courses_with_attendance} con asistencia`, "tabler-books", "primary"),
                          renderKpiCard("Presentes (P)", studentReportData.value.summary.attended, "Sesiones asistidas", "tabler-check", "success"),
                          renderKpiCard("Tardanzas (T)", studentReportData.value.summary.late, "Registros con tardanza", "tabler-clock", "warning"),
                          renderKpiCard("Faltas (F) / DPI", `${studentReportData.value.summary.absence} / ${studentReportData.value.summary.dpi_courses}`, "Inasistencias y cursos DPI", "tabler-alert-triangle", studentReportData.value.summary.dpi_courses > 0 ? "error" : "info"),
                        ],
                      }),
                      h(VCard, null, {
                        default: () =>
                          studentReportData.value.courses.length === 0
                            ? h(VCardText, { class: "pa-6" }, { default: () => h(VAlert, { type: "info", variant: "tonal" }, { default: () => "No se encontraron cursos para el estudiante en los filtros seleccionados." }) })
                            : h(VTable, { class: "qm-table", hover: true }, {
                                default: () => [
                                  h("thead", null, [
                                    h("tr", null, [
                                      h("th", null, "Periodo"),
                                      h("th", null, "Programa / Unidad Didáctica"),
                                      h("th", null, "Docente"),
                                      h("th", { class: "text-center" }, "Sesiones"),
                                      h("th", { class: "text-center" }, "P / T / F"),
                                      h("th", { class: "text-center" }, "% Inasist."),
                                      h("th", { class: "text-center" }, "Condición"),
                                      h("th", { class: "text-center" }, "Aula"),
                                    ]),
                                  ]),
                                  h(
                                    "tbody",
                                    null,
                                    studentReportData.value.courses.map((c) =>
                                      h("tr", { key: c.classroom_id }, [
                                        h("td", null, c.period_name),
                                        h("td", null, [
                                          h("div", { class: "text-caption text-primary font-weight-semibold" }, c.study_program),
                                          h("div", { class: "font-weight-bold text-body-2" }, c.course),
                                          h("div", { class: "text-caption text-medium-emphasis" }, `Ciclo ${c.cycle} · ${c.shift} · Sec. ${c.section}`),
                                        ]),
                                        h("td", null, c.teacher_name),
                                        h("td", { class: "text-center" }, `${c.sessions_count} / ${c.total_classes}`),
                                        h("td", { class: "text-center" }, [
                                          h("div", { class: "d-flex justify-center gap-1" }, [
                                            h(VChip, { size: "x-small", color: "success", variant: "tonal" }, { default: () => `${c.attended}P` }),
                                            h(VChip, { size: "x-small", color: "warning", variant: "tonal" }, { default: () => `${c.late}T` }),
                                            h(VChip, { size: "x-small", color: "error", variant: "tonal" }, { default: () => `${c.absence}F` }),
                                          ]),
                                        ]),
                                        h("td", { class: "text-center font-weight-semibold" }, c.total_marked > 0 ? `${Number(c.absence_percentage).toFixed(1)}%` : "-"),
                                        h("td", { class: "text-center" }, [
                                          h(
                                            VChip,
                                            {
                                              size: "x-small",
                                              color: c.is_dpi ? "error" : c.is_risk ? "warning" : c.condition === "REGULAR" ? "success" : "secondary",
                                              variant: c.is_dpi ? "flat" : "tonal",
                                            },
                                            { default: () => c.condition }
                                          ),
                                        ]),
                                        h("td", { class: "text-center" }, [
                                          h(VBtn, {
                                            size: "small",
                                            color: "primary",
                                            variant: "tonal",
                                            icon: "tabler-eye",
                                            disabled: c.sessions_count === 0,
                                            onClick: () => openDetail({ classroom_id: c.classroom_id }),
                                          }),
                                        ]),
                                      ])
                                    )
                                  ),
                                ],
                              }),
                      }),
                    ]
                  : null,
          ]
        : [

      // KPIs
      h(VRow, { class: "mb-4" }, {
        default: () => [
          renderKpiCard(
            "Unidades didácticas",
            summaryData.value.total_classrooms,
            selectedProgramId.value ? "En el programa seleccionado" : "En todos los programas",
            "tabler-books",
            "primary"
          ),
          renderKpiCard(
            "Con asistencias",
            summaryData.value.with_attendance,
            "Listas para descargar",
            "tabler-clipboard-check",
            "success"
          ),
          renderKpiCard(
            "Sesiones registradas",
            summaryData.value.sessions_count,
            "Fechas tomadas en aulas",
            "tabler-calendar-stats",
            "info"
          ),
          renderKpiCard(
            "Desaprobados DPI / En riesgo",
            `${summaryData.value.dpi_alerts} / ${summaryData.value.risk_alerts || 0}`,
            "Según configuración por programa",
            "tabler-alert-triangle",
            summaryData.value.dpi_alerts > 0 ? "error" : (summaryData.value.risk_alerts || 0) > 0 ? "warning" : "secondary"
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
                      h(AppAutocomplete, {
                        modelValue: selectedProgramId.value,
                        "onUpdate:modelValue": (val) => (selectedProgramId.value = val ?? null),
                        items: programSelectItems.value,
                        itemTitle: "title",
                        itemValue: "id",
                        label: "Programa de estudios",
                        placeholder: "Todos los programas",
                        clearable: true,
                        hideDetails: true,
                      }),
                  }),
                  h(VCol, { cols: "6", md: "3" }, {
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
                  h(VCol, { cols: "6", md: "3" }, {
                    default: () =>
                      h(AppSelect, {
                        modelValue: selectedShiftId.value,
                        "onUpdate:modelValue": (val) => (selectedShiftId.value = val ?? null),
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
                  h(VCol, { cols: "12", md: "4" }, {
                    default: () =>
                      h(AppTextField, {
                        modelValue: searchQuery.value,
                        "onUpdate:modelValue": (val) => (searchQuery.value = val || ""),
                        label: "Buscar",
                        placeholder: "Unidad didáctica, docente o sección...",
                        prependInnerIcon: "tabler-search",
                        clearable: true,
                        hideDetails: true,
                      }),
                  }),
                  h(VCol, { cols: "12", md: "4", class: "d-flex flex-wrap gap-2 justify-md-end align-center pb-1" }, {
                    default: () => [
                      h(
                        VBtn,
                        {
                          size: "small",
                          color: "primary",
                          variant: onlyWithAttendance.value ? "flat" : "tonal",
                          class: "text-none",
                          prependIcon: "tabler-clipboard-check",
                          onClick: () => (onlyWithAttendance.value = true),
                        },
                        { default: () => `Con asistencias (${withAttInScopeCount.value})` }
                      ),
                      h(
                        VBtn,
                        {
                          size: "small",
                          color: "primary",
                          variant: !onlyWithAttendance.value ? "flat" : "tonal",
                          class: "text-none",
                          prependIcon: "tabler-list",
                          onClick: () => (onlyWithAttendance.value = false),
                        },
                        { default: () => `Todas las unidades (${allInScopeCount.value})` }
                      ),
                    ],
                  }),
                ],
              }),
            ],
          }),
      }),

      // Programs quick strip
      programsSummary.value.length > 0
        ? h(VCard, { class: "mb-4" }, {
            default: () =>
              h(VCardText, { class: "pa-4" }, {
                default: () => [
                  h("div", { class: "d-flex justify-space-between align-center mb-2" }, [
                    h(
                      "div",
                      { class: "text-subtitle-2 font-weight-semibold" },
                      `Programas de estudios (${programsSummary.value.length}) — haz clic para filtrar`
                    ),
                    h(
                      VBtn,
                      {
                        size: "x-small",
                        variant: "text",
                        color: "primary",
                        class: "text-none",
                        onClick: () => (showProgramStrip.value = !showProgramStrip.value),
                      },
                      { default: () => (showProgramStrip.value ? "Ocultar" : "Mostrar") }
                    ),
                  ]),
                  showProgramStrip.value
                    ? h(
                        "div",
                        { class: "d-flex flex-wrap gap-2" },
                        programsSummary.value.map((prog) => {
                          const active = selectedProgramId.value === prog.id;
                          return h(
                            "div",
                            {
                              key: prog.id,
                              class: ["qm-program-pill", active ? "qm-program-pill--active" : ""],
                              onClick: () => {
                                selectedProgramId.value = active ? null : prog.id;
                              },
                            },
                            [
                              h("div", { class: "text-caption font-weight-bold text-truncate mb-1", title: prog.name }, prog.name),
                              h("div", { class: "d-flex flex-wrap gap-2 text-caption text-medium-emphasis" }, [
                                h("span", null, `${prog.with_attendance}/${prog.total_classrooms} aulas`),
                                h("span", null, `· ${prog.sessions_count} ses.`),
                                prog.risk_alerts > 0
                                  ? h("span", { class: "text-warning font-weight-semibold" }, `· ${prog.risk_alerts} Riesgo`)
                                  : null,
                                prog.dpi_alerts > 0
                                  ? h("span", { class: "text-error font-weight-semibold" }, `· ${prog.dpi_alerts} DPI`)
                                  : null,
                              ]),
                            ]
                          );
                        })
                      )
                    : null,
                ],
              }),
          })
        : null,

      // Table
      h(VCard, null, {
        default: () =>
          filtersLoading.value || listLoading.value
            ? h(VCardText, { class: "pa-4" }, { default: () => h(VSkeletonLoader, { type: "table" }) })
            : filteredClassrooms.value.length === 0
              ? h(VCardText, { class: "pa-8 text-center" }, {
                  default: () => [
                    h(VIcon, { icon: "tabler-clipboard-off", size: 42, color: "medium-emphasis", class: "mb-2" }),
                    h("div", { class: "text-body-1 font-weight-medium mb-1" }, "No hay unidades didácticas para mostrar"),
                    h(
                      "div",
                      { class: "text-body-2 text-medium-emphasis mb-3" },
                      onlyWithAttendance.value
                        ? "No se encontraron unidades con asistencias registradas bajo estos filtros."
                        : "Prueba cambiando los filtros."
                    ),
                    onlyWithAttendance.value && allInScopeCount.value > 0
                      ? h(
                          VBtn,
                          { color: "primary", variant: "tonal", class: "text-none", onClick: () => (onlyWithAttendance.value = false) },
                          { default: () => `Ver todas las unidades (${allInScopeCount.value})` }
                        )
                      : null,
                  ],
                })
              : [
                  h("div", { class: "px-4 py-3 d-flex justify-space-between align-center flex-wrap gap-2 border-b" }, [
                    h(
                      "div",
                      { class: "text-body-2 text-medium-emphasis" },
                      `Mostrando ${pagedClassrooms.value.length} de ${filteredClassrooms.value.length} unidades didácticas`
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
                          h("th", null, "Programa / Unidad Didáctica"),
                          h("th", null, "Docente"),
                          h("th", null, "Sesiones registradas"),
                          h("th", { class: "text-center" }, "Resumen"),
                          h("th", { class: "text-center" }, "Descargar / Ver"),
                        ]),
                      ]),
                      h(
                        "tbody",
                        null,
                        pagedClassrooms.value.map((item) =>
                          h("tr", { key: item.classroom_id }, [
                            h("td", null, [
                              h("div", { class: "text-caption text-primary font-weight-semibold" }, item.study_program),
                              h("div", { class: "font-weight-bold text-body-2" }, item.course),
                              h(
                                "div",
                                { class: "text-caption text-medium-emphasis" },
                                `Ciclo ${item.cycle} · ${item.shift} · Sec. ${item.section} · ${item.students_count} alumnos`
                              ),
                            ]),
                            h("td", null, [
                              item.teacher_name
                                ? h("div", { class: "text-body-2 font-weight-medium" }, item.teacher_name)
                                : h(VChip, { size: "x-small", color: "warning", variant: "tonal" }, { default: () => "Sin docente asignado" }),
                            ]),
                            h("td", null, [
                              item.has_attendance
                                ? [
                                    h(
                                      VChip,
                                      { size: "small", color: "success", variant: "tonal", prependIcon: "tabler-calendar-check" },
                                      { default: () => `${item.sessions_count} sesión(es)` }
                                    ),
                                    h(
                                      "div",
                                      { class: "text-caption text-medium-emphasis mt-1" },
                                      item.first_date === item.last_date
                                        ? formatDateShort(item.last_date)
                                        : `${formatDateShort(item.first_date)} – ${formatDateShort(item.last_date)}`
                                    ),
                                  ]
                                : h(VChip, { size: "x-small", color: "secondary", variant: "tonal" }, { default: () => "Sin registros" }),
                            ]),
                            h("td", { class: "text-center" }, [
                              item.has_attendance
                                ? h("div", { class: "d-flex flex-wrap justify-center gap-1" }, [
                                    h(VChip, { size: "x-small", color: "success", variant: "tonal" }, { default: () => `${item.attended_count} P` }),
                                    h(VChip, { size: "x-small", color: "warning", variant: "tonal" }, { default: () => `${item.late_count} T` }),
                                    h(VChip, { size: "x-small", color: "error", variant: "tonal" }, { default: () => `${item.absence_count} F` }),
                                    item.risk_count > 0
                                      ? h(VChip, { size: "x-small", color: "warning", variant: "tonal" }, { default: () => `${item.risk_count} Riesgo` })
                                      : null,
                                    item.dpi_count > 0
                                      ? h(VChip, { size: "x-small", color: "error", variant: "flat" }, { default: () => `${item.dpi_count} DPI` })
                                      : null,
                                  ])
                                : h("span", { class: "text-caption text-medium-emphasis" }, "-"),
                            ]),
                            h("td", { class: "text-center" }, [
                              h("div", { class: "d-flex justify-center gap-1 flex-wrap" }, [
                                h(
                                  VBtn,
                                  {
                                    size: "small",
                                    color: "success",
                                    variant: "tonal",
                                    class: "text-none",
                                    prependIcon: "mdi-file-excel",
                                    disabled: !item.has_attendance || (downloadingKey.value !== "" && downloadingKey.value !== `row-${item.classroom_id}-xlsx`),
                                    loading: downloadingKey.value === `row-${item.classroom_id}-xlsx`,
                                    onClick: () => handleDownloadSingle(item, "xlsx"),
                                  },
                                  { default: () => "Excel" }
                                ),
                                h(
                                  VBtn,
                                  {
                                    size: "small",
                                    color: "error",
                                    variant: "tonal",
                                    class: "text-none",
                                    prependIcon: "mdi-file-pdf-box",
                                    disabled: !item.has_attendance || (downloadingKey.value !== "" && downloadingKey.value !== `row-${item.classroom_id}-pdf`),
                                    loading: downloadingKey.value === `row-${item.classroom_id}-pdf`,
                                    onClick: () => handleDownloadSingle(item, "pdf"),
                                  },
                                  { default: () => "PDF" }
                                ),
                                h(
                                  VBtn,
                                  {
                                    size: "small",
                                    color: "primary",
                                    variant: "tonal",
                                    class: "text-none",
                                    icon: "tabler-eye",
                                    disabled: !item.has_attendance,
                                    onClick: () => openDetail(item),
                                  }
                                ),
                              ]),
                            ]),
                          ])
                        )
                      ),
                    ],
                  }),
                ],
      }),

      ]),
      renderDetailModal(),
    ]);
  },
});

typeof routeBlock === "function" && routeBlock(SecretaryAttendanceView);

export { SecretaryAttendanceView as default };
