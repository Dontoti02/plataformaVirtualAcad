import {
  d as defineComponent,
  h,
  l as ref,
  J as computed,
  G as watch,
  cd as onMounted,
  aC as useRoute,
  L as VCard,
  ay as VCardText,
  U as VCardActions,
  W as VBtn,
  A as VIcon,
  R as VAvatar,
  bw as VProgressCircular,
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
import { V as VDivider } from "./VDivider-6ce12153.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { V as VSpacer } from "./VSpacer-5736ebc7.js";
import { V as VToolbar, a as VToolbarTitle } from "./VToolbar-d7796bdd.js";
import { V as VTooltip } from "./VTooltip-fbe42811.js";
import { V as VTable } from "./VTable-57bde743.js";
import { V as VTabs, a as VTab } from "./VTabs-6536e886.js";
import { V as VWindow, a as VWindowItem } from "./VWindowItem-45128f7c.js";
import {
  V as VExpansionPanel,
  a as VExpansionPanelTitle,
  b as VExpansionPanelText,
  c as VExpansionPanels,
} from "./VExpansionPanel-c0ab23a0.js";
import { E as EvaluationControlTable, a as evaluationService } from "./EvaluationControlTable-19e57994.js";
import { F as fileApi } from "./ResourceItem.vue_vue_type_style_index_0_lang-c7d50560.js";
import { d as downloadBlobResponse } from "./file-utils-7ff42152.js";

const qualityApi = {
  getFilters: () => api.get("/tenant/quality/filters"),
  getList: (payload) => api.post("/tenant/quality/list", payload),
  getClassroomDetail: (id, date) =>
    api.get(`/tenant/quality/classroom/${id}${date ? `?date=${encodeURIComponent(date)}` : ""}`),
  getClassroomAttendance: (id, date) =>
    api.get(`/tenant/quality/classroom/${id}/attendance?date=${encodeURIComponent(date)}`),
  exportDaily: (params) => {
    const qs = new URLSearchParams();
    Object.entries(params || {}).forEach(([k, v]) => {
      if (v !== null && v !== undefined && v !== "") {
        qs.set(k, String(v));
      }
    });
    return api.getBlob(`/tenant/quality/export?${qs.toString()}`);
  },
  downloadAttendanceConsolidated: (type, classroomId) =>
    api.getBlob(`/tenant/export/execute/attendance-consolidated/${type}?classroom_id=${classroomId}`),
};

const shiftDateDays = (isoDate, deltaDays) => {
  if (!isoDate) return "";
  const [y, m, d] = isoDate.split("-").map(Number);
  const dt = new Date(Date.UTC(y, m - 1, d + deltaDays));
  return dt.toISOString().slice(0, 10);
};

const formatDateShort = (val) => {
  if (!val) return "-";
  const str = String(val).trim();
  const datePart = str.split(" ")[0];
  const parts = datePart.split("-");
  if (parts.length !== 3) return str;
  return `${parts[2]}/${parts[1]}/${parts[0]}`;
};

const formatDateTime = (val, todayIso = "") => {
  if (!val) return "Sin registro";
  const str = String(val).trim();
  const [datePart, timePart] = str.split(" ");
  const shortTime = timePart ? timePart.slice(0, 5) : "";
  if (todayIso && datePart === todayIso) {
    return `Hoy${shortTime ? ` ${shortTime}` : ""}`;
  }
  if (todayIso && datePart === shiftDateDays(todayIso, -1)) {
    return `Ayer${shortTime ? ` ${shortTime}` : ""}`;
  }
  return `${formatDateShort(datePart)}${shortTime ? ` ${shortTime}` : ""}`;
};

const formatDateLongEs = (isoDate) => {
  if (!isoDate) return "";
  const [y, m, d] = isoDate.split("-").map(Number);
  const dt = new Date(y, m - 1, d);
  return new Intl.DateTimeFormat("es-PE", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(dt);
};

const sanitizeHtml = (raw) => {
  if (!raw) return "";
  return String(raw)
    .replace(/<script[\s\S]*?>[\s\S]*?<\/script>/gi, "")
    .replace(/\son\w+="[^"]*"/gi, "")
    .replace(/\son\w+='[^']*'/gi, "");
};

const fileExt = (file) => String(file?.metadata?.extension || "").toLowerCase();
const isPdfFile = (file) => fileExt(file) === "pdf";
const isImageFile = (file) => ["png", "jpg", "jpeg", "webp", "gif"].includes(fileExt(file));
const isPreviewable = (file) => isPdfFile(file) || isImageFile(file);

const formatFileSize = (bytes) => {
  if (!bytes || Number.isNaN(Number(bytes))) return "";
  const kb = Number(bytes) / 1024;
  return kb >= 1024 ? `${(kb / 1024).toFixed(1)} MB` : `${Math.max(1, Math.round(kb))} KB`;
};

const contentTypeMeta = (type) => {
  if (type === "task") return { label: "Tarea", color: "warning", icon: "tabler-file-text" };
  if (type === "evaluation") return { label: "Evaluación", color: "error", icon: "tabler-checklist" };
  return { label: "Material / Clase", color: "info", icon: "tabler-book-2" };
};

const attendanceStatusMeta = (status) => {
  if (status === "attended") return { label: "Asistió", color: "success", icon: "tabler-check" };
  if (status === "late") return { label: "Tardanza", color: "warning", icon: "tabler-clock" };
  if (status === "absence") return { label: "Falta", color: "error", icon: "tabler-x" };
  return { label: "Sin marcar", color: "secondary", icon: "tabler-minus" };
};

const QualityMonitoringView = defineComponent({
  name: "QualityMonitoringView",
  setup() {
    const route = useRoute();

    const filtersLoading = ref(true);
    const listLoading = ref(false);
    const exporting = ref(false);

    const todayIso = ref("");
    const periods = ref([]);
    const cycles = ref([]);
    const shifts = ref([]);

    const selectedPeriodId = ref(null);
    const selectedDate = ref("");
    const selectedProgramId = ref(null);
    const selectedCycleId = ref(null);
    const selectedShiftId = ref(null);
    const searchQuery = ref("");
    const scopeMode = ref("day"); // "day" | "all"
    const statusFilter = ref("all"); // "all" | "with_attendance" | "no_attendance" | "with_content" | "no_syllabus"
    const showProgramStrip = ref(true);

    const periodMeta = ref(null);
    const dayName = ref("");
    const summaryData = ref({
      active_programs: 0,
      total_classrooms: 0,
      scheduled_on_date: 0,
      attendance_on_date: 0,
      attendance_marked_on_date: 0,
      with_syllabus: 0,
      with_sessions: 0,
      with_contents: 0,
      contents_on_date: 0,
    });
    const programsSummary = ref([]);
    const classrooms = ref([]);
    const page = ref(1);
    const pageSize = ref(25);

    // Supervision modal state
    const detailOpen = ref(false);
    const detailLoading = ref(false);
    const detailData = ref(null);
    const detailTab = ref("content");
    const expandedPanels = ref([]);
    const activeAttendanceDate = ref(null);
    const attendanceItems = ref([]);
    const attendanceLoading = ref(false);
    const evalSubTab = ref("record"); // "record" | "participants"
    const evalRecord = ref(null);
    const evalLoading = ref(false);
    const downloadingKey = ref(null);

    // File preview modal state
    const previewOpen = ref(false);
    const previewFile = ref(null);
    const previewBlobUrl = ref(null);
    const previewLoading = ref(false);

    let listSeq = 0;
    let initialScopeResolved = false;

    const periodItems = computed(() =>
      periods.value.map((p) => ({
        id: p.id,
        title: `${p.name} ${p.is_current ? "(Vigente)" : "(Finalizado)"}`,
      }))
    );

    const programSelectItems = computed(() =>
      programsSummary.value.map((p) => ({
        id: p.id,
        title: `${p.name} (${p.total_classrooms})`,
      }))
    );

    const cycleSelectItems = computed(() => cycles.value);

    const shiftSelectItems = computed(() => shifts.value);

    const filteredClassrooms = computed(() => {
      const q = searchQuery.value.trim().toLowerCase();
      return classrooms.value.filter((item) => {
        if (selectedProgramId.value && item.study_program_id !== selectedProgramId.value) return false;
        if (selectedCycleId.value && item.cycle_id !== selectedCycleId.value) return false;
        if (selectedShiftId.value && item.shift_id !== selectedShiftId.value) return false;
        if (scopeMode.value === "day" && !item.scheduled_on_date) return false;

        if (statusFilter.value === "with_attendance") {
          if (!item.attendance_on_date || item.attendance_on_date.marked === 0) return false;
        } else if (statusFilter.value === "no_attendance") {
          if (item.attendance_on_date && item.attendance_on_date.marked > 0) return false;
        } else if (statusFilter.value === "with_content") {
          if (item.contents_count === 0) return false;
        } else if (statusFilter.value === "no_syllabus") {
          if (item.syllabus_count > 0) return false;
        }

        if (!q) return true;
        const haystack = [
          item.course,
          item.study_program,
          item.teacher_name,
          item.cycle,
          item.shift,
          item.section,
        ]
          .filter(Boolean)
          .join(" ")
          .toLowerCase();
        return haystack.includes(q);
      });
    });

    const totalPages = computed(() => Math.max(1, Math.ceil(filteredClassrooms.value.length / pageSize.value)));

    const pagedClassrooms = computed(() => {
      const start = (page.value - 1) * pageSize.value;
      return filteredClassrooms.value.slice(start, start + pageSize.value);
    });

    const scopeStats = computed(() => {
      const base = classrooms.value.filter((item) => {
        if (selectedProgramId.value && item.study_program_id !== selectedProgramId.value) return false;
        if (selectedCycleId.value && item.cycle_id !== selectedCycleId.value) return false;
        if (selectedShiftId.value && item.shift_id !== selectedShiftId.value) return false;
        return true;
      });
      const scheduled = base.filter((i) => i.scheduled_on_date);
      const target = scopeMode.value === "day" ? scheduled : base;
      const withMarkedAttendance = target.filter((i) => i.attendance_on_date && i.attendance_on_date.marked > 0).length;
      const withSyllabus = base.filter((i) => i.syllabus_count > 0).length;
      const withSessions = base.filter((i) => i.sessions_count > 0 || i.contents_count > 0).length;
      return {
        allCount: base.length,
        dayCount: scheduled.length,
        targetCount: target.length,
        withMarkedAttendance,
        withSyllabus,
        withSessions,
      };
    });

    const loadList = async () => {
      if (!selectedPeriodId.value || !selectedDate.value) return;
      const seq = ++listSeq;
      listLoading.value = true;
      try {
        const res = await qualityApi.getList({
          period_id: selectedPeriodId.value,
          date: selectedDate.value,
        });
        if (seq !== listSeq) return;
        const data = res.data || {};
        periodMeta.value = data.period || null;
        dayName.value = data.day_name || "";
        summaryData.value = data.summary || summaryData.value;
        programsSummary.value = data.study_programs || [];
        classrooms.value = data.classrooms || [];

        if (
          selectedProgramId.value &&
          !programsSummary.value.some((p) => p.id === selectedProgramId.value)
        ) {
          selectedProgramId.value = null;
        }

        if (!initialScopeResolved) {
          initialScopeResolved = true;
          scopeMode.value = (data.summary?.scheduled_on_date || 0) > 0 ? "day" : "all";
        }
        page.value = 1;
      } catch (err) {
        if (seq !== listSeq) return;
        toast.error(err);
      } finally {
        if (seq === listSeq) listLoading.value = false;
      }
    };

    const loadFilters = async () => {
      filtersLoading.value = true;
      try {
        const res = await qualityApi.getFilters();
        const data = res.data || {};
        todayIso.value = data.today || new Date().toISOString().slice(0, 10);
        periods.value = data.periods || [];
        cycles.value = data.cycles || [];
        shifts.value = data.shifts || [];
        selectedPeriodId.value = data.current_period_id || (periods.value[0]?.id ?? null);
        selectedDate.value = todayIso.value;

        const qProg = route.query?.program_id ? Number(route.query.program_id) : null;
        if (qProg && !Number.isNaN(qProg)) {
          selectedProgramId.value = qProg;
        }
      } catch (err) {
        toast.error(err);
      } finally {
        filtersLoading.value = false;
      }
    };

    watch([selectedPeriodId, selectedDate], ([pid, dt]) => {
      if (pid && dt) loadList();
    });

    watch([selectedProgramId, selectedCycleId, selectedShiftId, searchQuery, scopeMode, statusFilter], () => {
      page.value = 1;
    });

    onMounted(async () => {
      await loadFilters();
    });

    const handleExportDaily = async () => {
      exporting.value = true;
      try {
        const res = await qualityApi.exportDaily({
          period_id: selectedPeriodId.value,
          date: selectedDate.value,
          study_program_id: selectedProgramId.value,
          cycle_id: selectedCycleId.value,
          shift_id: selectedShiftId.value,
          only_scheduled: scopeMode.value === "day" ? 1 : 0,
          status: statusFilter.value,
          search: searchQuery.value.trim(),
        });
        downloadBlobResponse(res);
      } catch (err) {
        toast.error(err);
      } finally {
        exporting.value = false;
      }
    };

    const openClassroomDetail = async (item) => {
      detailOpen.value = true;
      detailLoading.value = true;
      detailData.value = null;
      detailTab.value = "content";
      evalSubTab.value = "record";
      evalRecord.value = null;
      activeAttendanceDate.value = null;
      attendanceItems.value = [];

      try {
        const res = await qualityApi.getClassroomDetail(item.classroom_id, selectedDate.value);
        detailData.value = res.data || null;
        expandedPanels.value = (detailData.value?.content_groups || []).map((g) => g.id);
        activeAttendanceDate.value = detailData.value?.selected_attendance_date || null;
        attendanceItems.value = detailData.value?.attendance_detail || [];
      } catch (err) {
        toast.error(err);
        detailOpen.value = false;
      } finally {
        detailLoading.value = false;
      }
    };

    const selectAttendanceDate = async (dateStr) => {
      if (!detailData.value?.classroom?.id || activeAttendanceDate.value === dateStr) return;
      activeAttendanceDate.value = dateStr;
      attendanceLoading.value = true;
      try {
        const res = await qualityApi.getClassroomAttendance(detailData.value.classroom.id, dateStr);
        attendanceItems.value = res.data?.items || [];
      } catch (err) {
        toast.error(err);
      } finally {
        attendanceLoading.value = false;
      }
    };

    const loadEvaluationRecord = async () => {
      const cid = detailData.value?.classroom?.id;
      if (!cid || evalRecord.value !== null || evalLoading.value) return;
      evalLoading.value = true;
      try {
        const res = await evaluationService.getEvaluationRecord(cid);
        evalRecord.value = res.data;
      } catch (err) {
        toast.error(err);
      } finally {
        evalLoading.value = false;
      }
    };

    watch(detailTab, (tab) => {
      if (tab === "grades" && evalSubTab.value === "record") {
        loadEvaluationRecord();
      }
    });

    const downloadClassroomFile = async (file) => {
      try {
        const res = await fileApi.downloadFile(file.uuid);
        const blob = new Blob([res.data], { type: res.headers["content-type"] });
        const link = document.createElement("a");
        link.href = URL.createObjectURL(blob);
        link.download = file.metadata?.originalName || "archivo";
        link.target = "_blank";
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 10000);
      } catch (err) {
        toast.error(err);
      }
    };

    const openFilePreview = async (file) => {
      previewFile.value = file;
      previewOpen.value = true;
      previewLoading.value = true;
      if (previewBlobUrl.value) {
        URL.revokeObjectURL(previewBlobUrl.value);
        previewBlobUrl.value = null;
      }
      try {
        const res = await fileApi.downloadFile(file.uuid);
        const contentType = isPdfFile(file) ? "application/pdf" : res.headers["content-type"];
        const blob = new Blob([res.data], { type: contentType });
        previewBlobUrl.value = URL.createObjectURL(blob);
      } catch (err) {
        toast.error(err);
        previewOpen.value = false;
      } finally {
        previewLoading.value = false;
      }
    };

    const closePreview = () => {
      previewOpen.value = false;
      if (previewBlobUrl.value) {
        URL.revokeObjectURL(previewBlobUrl.value);
        previewBlobUrl.value = null;
      }
      previewFile.value = null;
    };

    const downloadClassroomExport = async (kind, format) => {
      const cid = detailData.value?.classroom?.id;
      if (!cid) return;
      downloadingKey.value = `${kind}-${format}`;
      try {
        const res =
          kind === "attendance"
            ? await qualityApi.downloadAttendanceConsolidated(format, cid)
            : kind === "acta"
              ? await evaluationService.downloadOfficialGradeAct(format, cid)
              : await evaluationService.downloadEvaluationRecord(format === "xlsx" ? "xlsx" : "pdf", cid, {
                  wide: format === "pdf-wide",
                });
        downloadBlobResponse(res);
      } catch (err) {
        toast.error(err);
      } finally {
        downloadingKey.value = null;
      }
    };

    const renderFileRow = (file) =>
      h(
        "div",
        {
          key: file.id || file.uuid,
          class: "pa-2 px-3 rounded border d-flex align-center justify-space-between gap-2",
          style: { backgroundColor: "rgb(var(--v-theme-surface))" },
        },
        [
          h("div", { class: "d-flex align-center gap-2 text-truncate" }, [
            h(VIcon, {
              icon: isPdfFile(file)
                ? "mdi-file-pdf-box"
                : isImageFile(file)
                  ? "tabler-photo"
                  : "tabler-file-text",
              color: isPdfFile(file) ? "error" : "primary",
              size: 20,
            }),
            h("div", { class: "text-truncate" }, [
              h("div", { class: "text-body-2 font-weight-medium text-truncate" }, file.metadata?.originalName || "Archivo"),
              h(
                "div",
                { class: "text-caption text-medium-emphasis" },
                [fileExt(file).toUpperCase(), formatFileSize(file.metadata?.size)].filter(Boolean).join(" · ")
              ),
            ]),
          ]),
          h("div", { class: "d-flex gap-1 flex-shrink-0" }, [
            isPreviewable(file)
              ? h(
                  VBtn,
                  {
                    size: "small",
                    variant: "tonal",
                    color: "primary",
                    class: "text-none",
                    prependIcon: "tabler-eye",
                    onClick: () => openFilePreview(file),
                  },
                  { default: () => "Ver" }
                )
              : null,
            h(
              VBtn,
              {
                size: "small",
                variant: "outlined",
                color: "primary",
                class: "text-none",
                prependIcon: "tabler-download",
                onClick: () => downloadClassroomFile(file),
              },
              { default: () => "Descargar" }
            ),
          ]),
        ]
      );

    const renderCommentsList = (comments) => {
      if (!comments || comments.length === 0) return null;
      return h("div", { class: "mt-3 pt-2 border-t" }, [
        h("div", { class: "text-caption font-weight-semibold text-medium-emphasis mb-2" }, `Comentarios (${comments.length})`),
        h(
          "div",
          { class: "d-flex flex-column gap-2" },
          comments.map((c) =>
            h("div", { key: c.id, class: "pa-2 px-3 rounded", style: { backgroundColor: "rgba(var(--v-theme-on-surface), 0.03)" } }, [
              h("div", { class: "d-flex justify-space-between text-caption mb-1" }, [
                h("strong", null, c.person),
                h("span", { class: "text-medium-emphasis" }, formatDateTime(c.date, todayIso.value)),
              ]),
              h("div", { class: "text-body-2" }, c.value),
            ])
          )
        ),
      ]);
    };

    const renderAttendanceBadge = (item) => {
      const att = item.attendance_on_date;
      if (!att) {
        return item.scheduled_on_date
          ? h(VChip, { size: "small", color: "error", variant: "tonal", prependIcon: "tabler-alert-circle" }, { default: () => "Sin asistencia" })
          : h(VChip, { size: "small", color: "secondary", variant: "tonal" }, { default: () => "Sin registro hoy" });
      }
      if (att.marked === 0) {
        return h(
          VChip,
          { size: "small", color: "warning", variant: "tonal", prependIcon: "tabler-clock-pause" },
          { default: () => `Abierta sin marcar (0/${att.total})` }
        );
      }
      return h(
        VChip,
        { size: "small", color: "success", variant: "tonal", prependIcon: "tabler-user-check" },
        { default: () => `${att.attended + att.late}/${att.total} presentes` }
      );
    };

    /** Render the classroom schedule column vertically so action buttons stay visible. */
    const renderScheduleCell = (item) => {
      const daySlots = String(item.date_hours || "").split(/\s*\/\s*/).filter(Boolean);
      const slots = daySlots.length > 0 ? daySlots : ["Programado"];
      return [
        item.scheduled_on_date
          ? h(
              "div",
              { class: "d-flex flex-column align-start gap-1" },
              slots.map((slot) =>
                h(
                  VChip,
                  { size: "x-small", color: "primary", variant: "tonal", prependIcon: "tabler-clock" },
                  { default: () => slot }
                )
              )
            )
          : h("span", { class: "text-caption text-medium-emphasis" }, "No programado este día"),
        item.schedules.length > 0
          ? h(
              "div",
              { class: "d-flex flex-column text-caption text-medium-emphasis mt-1" },
              item.schedules.map((s) =>
                h("span", { class: "text-no-wrap" }, `${s.day_name.slice(0, 3)} ${s.hour_start}-${s.hour_end}`)
              )
            )
          : null,
      ];
    };

    const renderDetailModal = () => {
      const info = detailData.value?.classroom;
      return h(
        Modal,
        {
          visible: detailOpen.value,
          isPersistent: false,
          isScrollable: true,
          width: "1180px",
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
                        h(VIcon, { icon: "tabler-eye-check", color: "primary", size: 22 }),
                        h("span", { class: "text-truncate" }, info ? info.course : "Supervisión de clase"),
                      ],
                    }),
                    h(VSpacer),
                    h(
                      VChip,
                      { size: "small", color: "info", variant: "tonal", class: "me-2" },
                      { default: () => "Modo supervisión (solo lectura)" }
                    ),
                    h(
                      VBtn,
                      { icon: true, variant: "text", onClick: () => (detailOpen.value = false) },
                      { default: () => h(VIcon, { icon: "tabler-x" }) }
                    ),
                  ],
                }),
                h(VDivider),
                h(VCardText, { class: "pa-5" }, {
                  default: () =>
                    detailLoading.value
                      ? h(VSkeletonLoader, { type: "article, table" })
                      : !detailData.value
                        ? null
                        : [
                            // Metadata Summary Box
                            h(VCard, { variant: "outlined", class: "mb-4" }, {
                              default: () =>
                                h(VCardText, { class: "pa-4" }, {
                                  default: () =>
                                    h(VRow, { dense: true }, {
                                      default: () => [
                                        h(VCol, { cols: 12, md: 6 }, {
                                          default: () => [
                                            h("div", { class: "text-caption text-medium-emphasis" }, "PROGRAMA / AULA"),
                                            h("div", { class: "text-body-1 font-weight-semibold" }, info.study_program),
                                            h(
                                              "div",
                                              { class: "text-body-2 text-medium-emphasis" },
                                              `Periodo ${info.period} · Ciclo ${info.cycle} · Turno ${info.shift} · Sección ${info.section} · ${info.students_count} alumnos`
                                            ),
                                          ],
                                        }),
                                        h(VCol, { cols: 12, md: 6 }, {
                                          default: () => [
                                            h("div", { class: "text-caption text-medium-emphasis" }, "DOCENTE(S) ASIGNADO(S)"),
                                            info.teachers.length === 0
                                              ? h("div", { class: "text-body-2 text-warning font-weight-medium" }, "Sin docente asignado")
                                              : info.teachers.map((t) =>
                                                  h("div", { key: t.person_id, class: "mb-1" }, [
                                                    h("span", { class: "text-body-2 font-weight-semibold" }, t.names),
                                                    h(
                                                      "span",
                                                      { class: "text-caption text-medium-emphasis ms-2" },
                                                      `${t.email || ""}${t.last_login ? ` · Último acceso: ${formatDateTime(t.last_login, todayIso.value)}` : " · Sin acceso registrado"}`
                                                    ),
                                                  ])
                                                ),
                                            h("div", { class: "d-flex flex-wrap gap-1 mt-1" },
                                              info.schedules.length > 0
                                                ? info.schedules.map((s) =>
                                                    h(
                                                      VChip,
                                                      { key: s.id, size: "x-small", color: "primary", variant: "tonal" },
                                                      { default: () => `${s.day_name} ${s.hour_start} - ${s.hour_end}` }
                                                    )
                                                  )
                                                : [h("span", { class: "text-caption text-medium-emphasis" }, "Sin horario asignado")]
                                            ),
                                          ],
                                        }),
                                      ],
                                    }),
                                }),
                            }),

                            // Tabs
                            h(
                              VTabs,
                              {
                                modelValue: detailTab.value,
                                "onUpdate:modelValue": (val) => (detailTab.value = val),
                                class: "v-tabs-pill mb-4",
                              },
                              {
                                default: () => [
                                  h(VTab, { value: "content" }, { default: () => [h(VIcon, { icon: "tabler-book-2", size: 18, start: true }), "Contenidos y Sílabo"] }),
                                  h(VTab, { value: "attendance" }, { default: () => [h(VIcon, { icon: "tabler-user-check", size: 18, start: true }), `Asistencia (${detailData.value.attendance_dates.length})`] }),
                                  h(VTab, { value: "grades" }, { default: () => [h(VIcon, { icon: "tabler-clipboard-data", size: 18, start: true }), `Notas y Alumnos (${info.students_count})`] }),
                                  h(VTab, { value: "forum" }, { default: () => [h(VIcon, { icon: "tabler-mailbox", size: 18, start: true }), `Foro (${detailData.value.publications.length})`] }),
                                ],
                              }
                            ),

                            h(
                              VWindow,
                              {
                                modelValue: detailTab.value,
                                "onUpdate:modelValue": (val) => (detailTab.value = val),
                                touch: false,
                              },
                              {
                                default: () => [
                                  // TAB 1: CONTENIDO Y SILABO
                                  h(VWindowItem, { value: "content" }, {
                                    default: () => [
                                      // Silabo
                                      h(VCard, { variant: "outlined", class: "mb-4" }, {
                                        default: () =>
                                          h(VCardText, { class: "pa-4" }, {
                                            default: () => [
                                              h("div", { class: "d-flex align-center justify-space-between mb-3" }, [
                                                h("div", { class: "d-flex align-center gap-2" }, [
                                                  h(VIcon, { icon: "tabler-file-certificate", color: "primary" }),
                                                  h("h4", { class: "text-subtitle-1 font-weight-semibold mb-0" }, "Sílabo del curso"),
                                                ]),
                                                h(
                                                  VChip,
                                                  {
                                                    size: "small",
                                                    color: detailData.value.syllabus.files.length > 0 ? "success" : "warning",
                                                    variant: "tonal",
                                                  },
                                                  {
                                                    default: () =>
                                                      detailData.value.syllabus.files.length > 0
                                                        ? `${detailData.value.syllabus.files.length} archivo(s)`
                                                        : "Pendiente de subir",
                                                  }
                                                ),
                                              ]),
                                              detailData.value.syllabus.files.length === 0
                                                ? h("div", { class: "text-body-2 text-medium-emphasis" }, "El docente aún no ha subido el sílabo en esta aula.")
                                                : h(
                                                    "div",
                                                    { class: "d-flex flex-column gap-2" },
                                                    detailData.value.syllabus.files.map((f) => renderFileRow(f))
                                                  ),
                                            ],
                                          }),
                                      }),

                                      // Sesiones y Contenidos
                                      detailData.value.content_groups.length === 0
                                        ? h(VAlert, { type: "info", variant: "tonal" }, { default: () => "El docente aún no ha registrado sesiones ni materiales en esta unidad didáctica." })
                                        : h(
                                            VExpansionPanels,
                                            {
                                              multiple: true,
                                              modelValue: expandedPanels.value,
                                              "onUpdate:modelValue": (val) => (expandedPanels.value = val),
                                            },
                                            {
                                              default: () =>
                                                detailData.value.content_groups.map((grp) =>
                                                  h(
                                                    VExpansionPanel,
                                                    { key: grp.id, value: grp.id },
                                                    {
                                                      default: () => [
                                                        h(VExpansionPanelTitle, null, {
                                                          default: () =>
                                                            h("div", { class: "d-flex align-center justify-space-between w-100 pe-3 flex-wrap gap-2" }, [
                                                              h("div", { class: "d-flex align-center gap-2" }, [
                                                                h(VIcon, { icon: "tabler-folder", size: 18, color: "primary" }),
                                                                h("span", { class: "font-weight-semibold" }, grp.title),
                                                              ]),
                                                              h("div", { class: "d-flex align-center gap-2" }, [
                                                                h(
                                                                  VChip,
                                                                  { size: "x-small", color: "primary", variant: "tonal" },
                                                                  { default: () => `${grp.contents.length} elemento(s)` }
                                                                ),
                                                                h("span", { class: "text-caption text-medium-emphasis" }, `Creada: ${formatDateTime(grp.created_at, todayIso.value)}`),
                                                              ]),
                                                            ]),
                                                        }),
                                                        h(VExpansionPanelText, null, {
                                                          default: () =>
                                                            grp.contents.length === 0
                                                              ? h("div", { class: "text-body-2 text-medium-emphasis py-2" }, "Sesión creada sin materiales publicados todavía.")
                                                              : h(
                                                                  "div",
                                                                  { class: "d-flex flex-column gap-3 pt-2" },
                                                                  grp.contents.map((item) => {
                                                                    const meta = contentTypeMeta(item.type);
                                                                    return h("div", { key: item.id, class: "qm-content-card pa-4" }, [
                                                                      h("div", { class: "d-flex flex-wrap align-center justify-space-between gap-2 mb-2" }, [
                                                                        h("div", { class: "d-flex align-center gap-2 flex-wrap" }, [
                                                                          h(VIcon, { icon: meta.icon, color: meta.color, size: 20 }),
                                                                          h("span", { class: "text-subtitle-1 font-weight-semibold" }, item.title),
                                                                          h(VChip, { size: "x-small", color: meta.color, variant: "tonal" }, { default: () => meta.label }),
                                                                          h(
                                                                            VChip,
                                                                            { size: "x-small", color: item.is_visible ? "success" : "warning", variant: "tonal" },
                                                                            { default: () => (item.is_visible ? "Visible a alumnos" : "Oculto") }
                                                                          ),
                                                                          item.type !== "content"
                                                                            ? h(
                                                                                VChip,
                                                                                { size: "x-small", color: item.is_open ? "primary" : "secondary", variant: "tonal" },
                                                                                { default: () => `Entregas: ${item.answers_submitted_count}/${item.answers_total_count}` }
                                                                              )
                                                                            : null,
                                                                        ]),
                                                                        h(
                                                                          "span",
                                                                          { class: "text-caption text-medium-emphasis" },
                                                                          `Publicado: ${formatDateTime(item.created_at, todayIso.value)}`
                                                                        ),
                                                                      ]),
                                                                      item.capacity_name || item.indicator_name
                                                                        ? h("div", { class: "text-caption text-medium-emphasis mb-2" }, [
                                                                            h("strong", null, "Indicador: "),
                                                                            `${item.capacity_name ? `${item.capacity_name} — ` : ""}${item.indicator_name || ""}`,
                                                                          ])
                                                                        : null,
                                                                      item.date_start || item.date_limit
                                                                        ? h("div", { class: "text-caption text-medium-emphasis mb-2" }, [
                                                                            item.date_start ? `Inicio: ${formatDateTime(item.date_start, todayIso.value)}   ` : "",
                                                                            item.date_limit ? `Límite: ${formatDateTime(item.date_limit, todayIso.value)}` : "",
                                                                            item.score ? ` · Puntaje máx: ${item.score}` : "",
                                                                          ])
                                                                        : null,
                                                                      item.description
                                                                        ? h("div", {
                                                                            class: "text-body-2 qm-rich-html mb-2",
                                                                            innerHTML: sanitizeHtml(item.description),
                                                                          })
                                                                        : null,
                                                                      item.files && item.files.length > 0
                                                                        ? h(
                                                                            "div",
                                                                            { class: "d-flex flex-column gap-2 mt-2" },
                                                                            item.files.map((f) => renderFileRow(f))
                                                                          )
                                                                        : null,
                                                                      item.links && item.links.length > 0
                                                                        ? h(
                                                                            "div",
                                                                            { class: "d-flex flex-wrap gap-2 mt-2" },
                                                                            item.links.map((lk) =>
                                                                              h(
                                                                                VBtn,
                                                                                {
                                                                                  key: lk.id,
                                                                                  size: "small",
                                                                                  variant: "tonal",
                                                                                  color: "info",
                                                                                  prependIcon: "tabler-external-link",
                                                                                  href: lk.url,
                                                                                  target: "_blank",
                                                                                },
                                                                                { default: () => lk.url }
                                                                              )
                                                                            )
                                                                          )
                                                                        : null,
                                                                      renderCommentsList(item.comments),
                                                                    ]);
                                                                  })
                                                                ),
                                                        }),
                                                      ],
                                                    }
                                                  )
                                                ),
                                            }
                                          ),
                                    ],
                                  }),

                                  // TAB 2: ASISTENCIA DIARIA
                                  h(VWindowItem, { value: "attendance" }, {
                                    default: () => [
                                      h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-2 mb-4" }, [
                                        h("div", { class: "text-body-2 text-medium-emphasis" }, "Selecciona una fecha registrada para auditar la asistencia estudiante por estudiante."),
                                        detailData.value.attendance_dates.length > 0
                                          ? h("div", { class: "d-flex gap-2" }, [
                                              h(
                                                VBtn,
                                                {
                                                  size: "small",
                                                  color: "success",
                                                  variant: "tonal",
                                                  class: "text-none",
                                                  prependIcon: "mdi-file-excel",
                                                  loading: downloadingKey.value === "attendance-xlsx",
                                                  onClick: () => downloadClassroomExport("attendance", "xlsx"),
                                                },
                                                { default: () => "Consolidado Excel" }
                                              ),
                                              h(
                                                VBtn,
                                                {
                                                  size: "small",
                                                  color: "error",
                                                  variant: "tonal",
                                                  class: "text-none",
                                                  prependIcon: "mdi-file-pdf-box",
                                                  loading: downloadingKey.value === "attendance-pdf",
                                                  onClick: () => downloadClassroomExport("attendance", "pdf"),
                                                },
                                                { default: () => "Consolidado PDF" }
                                              ),
                                            ])
                                          : null,
                                      ]),
                                      detailData.value.attendance_dates.length === 0
                                        ? h(VAlert, { type: "warning", variant: "tonal" }, { default: () => "No se han registrado listas de asistencia en esta aula durante el periodo." })
                                        : h(VRow, null, {
                                            default: () => [
                                              h(VCol, { cols: 12, md: 4 }, {
                                                default: () =>
                                                  h(
                                                    "div",
                                                    { class: "d-flex flex-column gap-2", style: { maxHeight: "55vh", overflowY: "auto" } },
                                                    detailData.value.attendance_dates.map((ad) => {
                                                      const active = activeAttendanceDate.value === ad.date;
                                                      const marked = ad.total - ad.unmarked;
                                                      return h(
                                                        "div",
                                                        {
                                                          key: ad.date,
                                                          class: ["qm-date-item", active ? "qm-date-item--active" : ""],
                                                          onClick: () => selectAttendanceDate(ad.date),
                                                        },
                                                        [
                                                          h("div", { class: "d-flex justify-space-between align-center mb-1" }, [
                                                            h("span", { class: "font-weight-semibold text-body-2" }, formatDateShort(ad.date)),
                                                            ad.date === selectedDate.value
                                                              ? h(VChip, { size: "x-small", color: "primary", variant: "flat" }, { default: () => "Fecha consultada" })
                                                              : null,
                                                          ]),
                                                          ad.session_name
                                                            ? h("div", { class: "text-caption text-primary mb-1" }, ad.session_name)
                                                            : null,
                                                          h("div", { class: "d-flex flex-wrap gap-1 text-caption" }, [
                                                            h(VChip, { size: "x-small", color: "success", variant: "tonal" }, { default: () => `${ad.attended} P` }),
                                                            h(VChip, { size: "x-small", color: "warning", variant: "tonal" }, { default: () => `${ad.late} T` }),
                                                            h(VChip, { size: "x-small", color: "error", variant: "tonal" }, { default: () => `${ad.absence} F` }),
                                                            ad.unmarked > 0
                                                              ? h(VChip, { size: "x-small", color: "secondary", variant: "tonal" }, { default: () => `${marked}/${ad.total} marc.` })
                                                              : null,
                                                          ]),
                                                        ]
                                                      );
                                                    })
                                                  ),
                                              }),
                                              h(VCol, { cols: 12, md: 8 }, {
                                                default: () =>
                                                  attendanceLoading.value
                                                    ? h(VSkeletonLoader, { type: "table" })
                                                    : h(VCard, { variant: "outlined" }, {
                                                        default: () => [
                                                          h(VTable, { density: "compact", class: "qm-table" }, {
                                                            default: () => [
                                                              h("thead", null, [
                                                                h("tr", null, [
                                                                  h("th", null, "#"),
                                                                  h("th", null, "DNI"),
                                                                  h("th", null, "Estudiante"),
                                                                  h("th", { class: "text-center" }, "Estado"),
                                                                  h("th", null, "Observación"),
                                                                ]),
                                                              ]),
                                                              h(
                                                                "tbody",
                                                                null,
                                                                attendanceItems.value.map((st, idx) => {
                                                                  const stMeta = attendanceStatusMeta(st.status);
                                                                  return h("tr", { key: st.id }, [
                                                                    h("td", null, idx + 1),
                                                                    h("td", { class: "text-caption" }, st.document_number),
                                                                    h("td", { class: "font-weight-medium" }, st.names),
                                                                    h("td", { class: "text-center" }, [
                                                                      h(
                                                                        VChip,
                                                                        { size: "x-small", color: stMeta.color, variant: "tonal", prependIcon: stMeta.icon },
                                                                        { default: () => stMeta.label }
                                                                      ),
                                                                    ]),
                                                                    h("td", { class: "text-caption text-medium-emphasis" }, st.reason || "-"),
                                                                  ]);
                                                                })
                                                              ),
                                                            ],
                                                          }),
                                                        ],
                                                      }),
                                              }),
                                            ],
                                          }),
                                    ],
                                  }),

                                  // TAB 3: NOTAS Y PARTICIPANTES
                                  h(VWindowItem, { value: "grades" }, {
                                    default: () => [
                                      h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-2 mb-4" }, [
                                        h("div", { class: "d-flex gap-2" }, [
                                          h(
                                            VBtn,
                                            {
                                              size: "small",
                                              color: "primary",
                                              variant: evalSubTab.value === "record" ? "flat" : "tonal",
                                              class: "text-none",
                                              onClick: () => {
                                                evalSubTab.value = "record";
                                                loadEvaluationRecord();
                                              },
                                            },
                                            { default: () => "Registro de evaluación" }
                                          ),
                                          h(
                                            VBtn,
                                            {
                                              size: "small",
                                              color: "primary",
                                              variant: evalSubTab.value === "participants" ? "flat" : "tonal",
                                              class: "text-none",
                                              onClick: () => (evalSubTab.value = "participants"),
                                            },
                                            { default: () => `Listado de estudiantes (${detailData.value.participants.length})` }
                                          ),
                                        ]),
                                        evalSubTab.value === "record"
                                          ? h("div", { class: "d-flex flex-wrap gap-2" }, [
                                              h(
                                                VBtn,
                                                {
                                                  size: "small",
                                                  color: "success",
                                                  variant: "tonal",
                                                  class: "text-none",
                                                  prependIcon: "mdi-file-excel",
                                                  loading: downloadingKey.value === "eval-xlsx",
                                                  onClick: () => downloadClassroomExport("eval", "xlsx"),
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
                                                  loading: downloadingKey.value === "eval-pdf-wide",
                                                  onClick: () => downloadClassroomExport("eval", "pdf-wide"),
                                                },
                                                { default: () => "PDF" }
                                              ),
                                              h(
                                                VBtn,
                                                {
                                                  size: "small",
                                                  color: "info",
                                                  variant: "tonal",
                                                  class: "text-none",
                                                  prependIcon: "mdi-file-certificate-outline",
                                                  loading: downloadingKey.value === "acta-pdf",
                                                  onClick: () => downloadClassroomExport("acta", "pdf"),
                                                },
                                                { default: () => "Acta PDF" }
                                              ),
                                              h(
                                                VBtn,
                                                {
                                                  size: "small",
                                                  color: "info",
                                                  variant: "outlined",
                                                  class: "text-none",
                                                  prependIcon: "mdi-file-excel",
                                                  loading: downloadingKey.value === "acta-xlsx",
                                                  onClick: () => downloadClassroomExport("acta", "xlsx"),
                                                },
                                                { default: () => "Acta Excel" }
                                              ),
                                            ])
                                          : null,
                                      ]),
                                      evalSubTab.value === "record"
                                        ? evalLoading.value
                                          ? h(VSkeletonLoader, { type: "table" })
                                          : evalRecord.value
                                            ? h(EvaluationControlTable, { record: evalRecord.value, enableEditing: false })
                                            : null
                                        : h(VCard, { variant: "outlined" }, {
                                            default: () =>
                                              h(VTable, { density: "compact", class: "qm-table" }, {
                                                default: () => [
                                                  h("thead", null, [
                                                    h("tr", null, [
                                                      h("th", null, "#"),
                                                      h("th", null, "DNI"),
                                                      h("th", null, "Estudiante"),
                                                      h("th", null, "Correo"),
                                                      h("th", null, "Último acceso"),
                                                      h("th", { class: "text-center" }, "Faltas"),
                                                      h("th", { class: "text-center" }, "Promedio"),
                                                    ]),
                                                  ]),
                                                  h(
                                                    "tbody",
                                                    null,
                                                    detailData.value.participants.map((p, idx) =>
                                                      h("tr", { key: p.id }, [
                                                        h("td", null, idx + 1),
                                                        h("td", { class: "text-caption" }, p.document_number),
                                                        h("td", { class: "font-weight-medium" }, p.names),
                                                        h("td", { class: "text-caption text-medium-emphasis" }, p.email || "-"),
                                                        h("td", { class: "text-caption text-medium-emphasis" }, formatDateTime(p.last_login, todayIso.value)),
                                                        h("td", { class: "text-center" }, p.absences),
                                                        h("td", { class: "text-center font-weight-bold" }, Number(p.score ?? 0).toFixed(2)),
                                                      ])
                                                    )
                                                  ),
                                                ],
                                              }),
                                          }),
                                    ],
                                  }),

                                  // TAB 4: FORO
                                  h(VWindowItem, { value: "forum" }, {
                                    default: () =>
                                      detailData.value.publications.length === 0
                                        ? h(VAlert, { type: "info", variant: "tonal" }, { default: () => "No hay publicaciones registradas en el foro de esta clase." })
                                        : h(
                                            "div",
                                            { class: "d-flex flex-column gap-3" },
                                            detailData.value.publications.map((pub) =>
                                              h("div", { key: pub.id, class: "qm-forum-card pa-4" }, [
                                                h("div", { class: "d-flex justify-space-between align-center mb-2" }, [
                                                  h("span", { class: "font-weight-semibold text-body-1" }, pub.person),
                                                  h("span", { class: "text-caption text-medium-emphasis" }, formatDateTime(pub.date, todayIso.value)),
                                                ]),
                                                h("div", {
                                                  class: "text-body-2 qm-rich-html mb-2",
                                                  innerHTML: sanitizeHtml(pub.value),
                                                }),
                                                pub.files && pub.files.length > 0
                                                  ? h(
                                                      "div",
                                                      { class: "d-flex flex-column gap-2 mt-2" },
                                                      pub.files.map((f) => renderFileRow(f))
                                                    )
                                                  : null,
                                                renderCommentsList(pub.comments),
                                              ])
                                            )
                                          ),
                                  }),
                                ],
                              }
                            ),
                          ],
                }),
                h(VDivider),
                h(VCardActions, { class: "px-5 py-3" }, {
                  default: () => [
                    h(VSpacer),
                    h(VBtn, { color: "primary", variant: "flat", class: "text-none", onClick: () => (detailOpen.value = false) }, { default: () => "Cerrar" }),
                  ],
                }),
              ],
            }),
        }
      );
    };

    const renderPreviewModal = () =>
      h(
        Modal,
        {
          visible: previewOpen.value,
          isPersistent: false,
          isScrollable: true,
          width: "960px",
          onClose: closePreview,
        },
        {
          default: () =>
            h(VCard, null, {
              default: () => [
                h(VToolbar, { flat: true }, {
                  default: () => [
                    h(VToolbarTitle, { class: "d-flex align-center gap-2 text-truncate" }, {
                      default: () => [
                        h(VIcon, { icon: "tabler-file-text", color: "primary", size: 20 }),
                        h("span", { class: "text-truncate" }, previewFile.value?.metadata?.originalName || "Archivo"),
                      ],
                    }),
                    h(VSpacer),
                    previewFile.value
                      ? h(
                          VBtn,
                          {
                            size: "small",
                            variant: "tonal",
                            color: "primary",
                            class: "text-none me-2",
                            prependIcon: "tabler-download",
                            onClick: () => downloadClassroomFile(previewFile.value),
                          },
                          { default: () => "Descargar" }
                        )
                      : null,
                    h(VBtn, { icon: true, variant: "text", onClick: closePreview }, { default: () => h(VIcon, { icon: "tabler-x" }) }),
                  ],
                }),
                h(VDivider),
                h(VCardText, { class: "pa-4" }, {
                  default: () =>
                    previewLoading.value
                      ? h("div", { class: "d-flex justify-center py-12" }, [
                          h(VProgressCircular, { indeterminate: true, color: "primary", size: 40 }),
                        ])
                      : previewBlobUrl.value
                        ? isPdfFile(previewFile.value)
                          ? h("iframe", { src: previewBlobUrl.value, class: "qm-preview-frame" })
                          : h("div", { class: "text-center" }, [
                              h("img", {
                                src: previewBlobUrl.value,
                                style: { maxWidth: "100%", maxHeight: "72vh", borderRadius: "8px" },
                              }),
                            ])
                        : null,
                }),
              ],
            }),
        }
      );

    return () => {
      const datePretty = formatDateLongEs(selectedDate.value);
      return h("div", null, [
        // Top Header
        h("div", { class: "d-flex flex-column flex-md-row justify-space-between align-start align-md-center gap-3 mb-5" }, [
          h("div", null, [
            h("h1", { class: "text-h4 font-weight-bold mb-1" }, "Monitoreo Diario de Clases"),
            h(
              "p",
              { class: "text-body-2 text-medium-emphasis mb-0 text-capitalize" },
              datePretty
                ? `Supervisión diaria de clases desarrolladas por docentes · ${datePretty}`
                : "Supervisión diaria de clases desarrolladas por docentes en los programas vigentes."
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
                loading: exporting.value,
                disabled: listLoading.value || filteredClassrooms.value.length === 0,
                onClick: handleExportDaily,
              },
              { default: () => "Exportar Excel diario" }
            ),
            h(
              VBtn,
              {
                color: "primary",
                variant: "tonal",
                class: "text-none",
                prependIcon: "tabler-refresh",
                loading: listLoading.value,
                onClick: loadList,
              },
              { default: () => "Actualizar" }
            ),
          ]),
        ]),

        // KPI Row
        h(VRow, { class: "mb-4" }, {
          default: () => [
            h(VCol, { cols: 6, md: 3 }, {
              default: () =>
                h("div", { class: "qm-kpi-card pa-4 d-flex align-center gap-3" }, [
                  h(VAvatar, { color: "primary", variant: "tonal", size: 42 }, { default: () => h(VIcon, { icon: "tabler-school" }) }),
                  h("div", null, [
                    h("div", { class: "text-h5 font-weight-bold" }, summaryData.value.active_programs),
                    h("div", { class: "text-caption text-medium-emphasis" }, "Programas vigentes"),
                  ]),
                ]),
            }),
            h(VCol, { cols: 6, md: 3 }, {
              default: () =>
                h("div", { class: "qm-kpi-card pa-4 d-flex align-center gap-3" }, [
                  h(VAvatar, { color: "info", variant: "tonal", size: 42 }, { default: () => h(VIcon, { icon: "tabler-calendar-event" }) }),
                  h("div", null, [
                    h("div", { class: "text-h5 font-weight-bold" }, `${scopeStats.value.dayCount}`),
                    h("div", { class: "text-caption text-medium-emphasis" }, `Programadas (${dayName.value || "día"}) · ${scopeStats.value.allCount} total`),
                  ]),
                ]),
            }),
            h(VCol, { cols: 6, md: 3 }, {
              default: () =>
                h("div", { class: "qm-kpi-card pa-4 d-flex align-center gap-3" }, [
                  h(VAvatar, { color: "success", variant: "tonal", size: 42 }, { default: () => h(VIcon, { icon: "tabler-user-check" }) }),
                  h("div", null, [
                    h("div", { class: "text-h5 font-weight-bold" }, `${scopeStats.value.withMarkedAttendance}/${scopeStats.value.targetCount}`),
                    h("div", { class: "text-caption text-medium-emphasis" }, "Asistencia tomada en fecha"),
                  ]),
                ]),
            }),
            h(VCol, { cols: 6, md: 3 }, {
              default: () =>
                h("div", { class: "qm-kpi-card pa-4 d-flex align-center gap-3" }, [
                  h(VAvatar, { color: "warning", variant: "tonal", size: 42 }, { default: () => h(VIcon, { icon: "tabler-book-2" }) }),
                  h("div", null, [
                    h("div", { class: "text-h5 font-weight-bold" }, `${scopeStats.value.withSyllabus} / ${scopeStats.value.withSessions}`),
                    h("div", { class: "text-caption text-medium-emphasis" }, "Con sílabo / Con sesiones"),
                  ]),
                ]),
            }),
          ],
        }),

        // Filters Card
        h(VCard, { class: "mb-4" }, {
          default: () =>
            h(VCardText, { class: "pa-4" }, {
              default: () => [
                h(VRow, { dense: true, align: "end" }, {
                  default: () => [
                    h(VCol, { cols: 12, sm: 6, md: 2 }, {
                      default: () =>
                        h(AppSelect, {
                          modelValue: selectedPeriodId.value,
                          "onUpdate:modelValue": (val) => (selectedPeriodId.value = val),
                          items: periodItems.value,
                          itemTitle: "title",
                          itemValue: "id",
                          label: "Periodo",
                          loading: filtersLoading.value,
                          hideDetails: true,
                        }),
                    }),
                    h(VCol, { cols: 12, sm: 6, md: 3 }, {
                      default: () =>
                        h("div", { class: "d-flex align-end gap-2" }, [
                          h("div", { class: "flex-grow-1" }, [
                            h(AppDateTimePicker, {
                              modelValue: selectedDate.value,
                              "onUpdate:modelValue": (val) => val && (selectedDate.value = val),
                              label: "Fecha a monitorear",
                              hideDetails: true,
                            }),
                          ]),
                          h(
                            VBtn,
                            {
                              size: "small",
                              variant: selectedDate.value === todayIso.value ? "flat" : "tonal",
                              color: "primary",
                              class: "text-none mb-1",
                              onClick: () => (selectedDate.value = todayIso.value),
                            },
                            { default: () => "Hoy" }
                          ),
                        ]),
                    }),
                    h(VCol, { cols: 12, md: 3 }, {
                      default: () =>
                        h(AppAutocomplete, {
                          modelValue: selectedProgramId.value,
                          "onUpdate:modelValue": (val) => (selectedProgramId.value = val ?? null),
                          items: programSelectItems.value,
                          itemTitle: "title",
                          itemValue: "id",
                          label: "Programa vigente",
                          placeholder: `Todos los programas (${programsSummary.value.length})`,
                          noDataText: "Sin coincidencias",
                          clearable: true,
                          hideDetails: true,
                        }),
                    }),
                    h(VCol, { cols: 6, md: 2 }, {
                      default: () =>
                        h(AppSelect, {
                          modelValue: selectedCycleId.value,
                          "onUpdate:modelValue": (val) => (selectedCycleId.value = val ?? null),
                          items: cycleSelectItems.value,
                          itemTitle: "name",
                          itemValue: "id",
                          label: "Ciclo",
                          placeholder: "Todos",
                          clearable: true,
                          hideDetails: true,
                        }),
                    }),
                    h(VCol, { cols: 6, md: 2 }, {
                      default: () =>
                        h(AppSelect, {
                          modelValue: selectedShiftId.value,
                          "onUpdate:modelValue": (val) => (selectedShiftId.value = val ?? null),
                          items: shiftSelectItems.value,
                          itemTitle: "name",
                          itemValue: "id",
                          label: "Turno",
                          placeholder: "Todos",
                          clearable: true,
                          hideDetails: true,
                        }),
                    }),
                  ],
                }),

                h(VRow, { dense: true, class: "mt-3", align: "center" }, {
                  default: () => [
                    h(VCol, { cols: 12, md: 4 }, {
                      default: () =>
                        h(AppTextField, {
                          modelValue: searchQuery.value,
                          "onUpdate:modelValue": (val) => (searchQuery.value = val || ""),
                          placeholder: "Buscar docente, unidad didáctica o sección...",
                          prependInnerIcon: "tabler-search",
                          clearable: true,
                          hideDetails: true,
                        }),
                    }),
                    h(VCol, { cols: 12, md: 8, class: "d-flex flex-wrap align-center justify-md-end gap-2" }, {
                      default: () => [
                        h(
                          VBtn,
                          {
                            size: "small",
                            color: "primary",
                            variant: scopeMode.value === "day" ? "flat" : "tonal",
                            class: "text-none",
                            prependIcon: "tabler-calendar-time",
                            onClick: () => (scopeMode.value = "day"),
                          },
                          { default: () => `Programadas ${dayName.value || "hoy"} (${scopeStats.value.dayCount})` }
                        ),
                        h(
                          VBtn,
                          {
                            size: "small",
                            color: "primary",
                            variant: scopeMode.value === "all" ? "flat" : "tonal",
                            class: "text-none",
                            prependIcon: "tabler-layout-grid",
                            onClick: () => (scopeMode.value = "all"),
                          },
                          { default: () => `Todas las clases (${scopeStats.value.allCount})` }
                        ),
                        h(VDivider, { vertical: true, class: "mx-1 d-none d-sm-inline-flex", style: { height: "22px" } }),
                        ...[
                          { key: "all", label: "Todos", color: "secondary" },
                          { key: "with_attendance", label: "Con asistencia", color: "success" },
                          { key: "no_attendance", label: "Sin asistencia", color: "error" },
                          { key: "with_content", label: "Con sesiones", color: "info" },
                          { key: "no_syllabus", label: "Sin sílabo", color: "warning" },
                        ].map((chip) =>
                          h(
                            VChip,
                            {
                              key: chip.key,
                              size: "small",
                              color: statusFilter.value === chip.key ? chip.color : "default",
                              variant: statusFilter.value === chip.key ? "flat" : "tonal",
                              style: { cursor: "pointer" },
                              onClick: () => (statusFilter.value = chip.key),
                            },
                            { default: () => chip.label }
                          )
                        ),
                      ],
                    }),
                  ],
                }),
              ],
            }),
        }),

        // Programas Vigentes Quick Matrix
        programsSummary.value.length > 0
          ? h(VCard, { class: "mb-4" }, {
              default: () =>
                h(VCardText, { class: "pa-4" }, {
                  default: () => [
                    h("div", { class: "d-flex justify-space-between align-center mb-2" }, [
                      h("div", { class: "text-subtitle-2 font-weight-semibold" }, `Programas de estudios vigentes (${programsSummary.value.length}) — haz clic para filtrar`),
                      h(
                        VBtn,
                        {
                          size: "x-small",
                          variant: "text",
                          color: "primary",
                          class: "text-none",
                          onClick: () => (showProgramStrip.value = !showProgramStrip.value),
                        },
                        { default: () => (showProgramStrip.value ? "Ocultar resumen" : "Mostrar resumen") }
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
                                  h("span", null, `${prog.total_classrooms} aulas`),
                                  h("span", null, `· Hoy: ${prog.scheduled_day_count}`),
                                  h(
                                    "span",
                                    { class: prog.attendance_marked_day_count > 0 ? "text-success font-weight-semibold" : "" },
                                    `· Asist: ${prog.attendance_marked_day_count}`
                                  ),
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

        // Classrooms Table
        h(VCard, null, {
          default: () =>
            listLoading.value || filtersLoading.value
              ? h(VCardText, { class: "pa-4" }, { default: () => h(VSkeletonLoader, { type: "table" }) })
              : filteredClassrooms.value.length === 0
                ? h(VCardText, { class: "pa-8 text-center" }, {
                    default: () => [
                      h(VIcon, { icon: "tabler-calendar-off", size: 42, color: "medium-emphasis", class: "mb-2" }),
                      h("div", { class: "text-body-1 font-weight-medium mb-1" }, "No hay clases que coincidan con los filtros actuales"),
                      h(
                        "div",
                        { class: "text-body-2 text-medium-emphasis mb-3" },
                        scopeMode.value === "day"
                          ? `No se encontraron clases programadas para ${dayName.value || "esta fecha"} con estos filtros.`
                          : "Prueba limpiando los filtros o seleccionando otro programa vigente."
                      ),
                      scopeMode.value === "day" && scopeStats.value.allCount > 0
                        ? h(
                            VBtn,
                            {
                              color: "primary",
                              variant: "tonal",
                              class: "text-none",
                              onClick: () => (scopeMode.value = "all"),
                            },
                            { default: () => `Ver todas las clases vigentes (${scopeStats.value.allCount})` }
                          )
                        : null,
                    ],
                  })
                : [
                    h("div", { class: "px-4 py-3 d-flex justify-space-between align-center flex-wrap gap-2 border-b" }, [
                      h(
                        "div",
                        { class: "text-body-2 text-medium-emphasis" },
                        `Mostrando ${pagedClassrooms.value.length} de ${filteredClassrooms.value.length} clases`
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
                            h("th", null, "Docente y Acceso"),
                            h("th", null, `Horario (${dayName.value || "Día"})`),
                            h("th", { class: "text-center" }, "Sílabo"),
                            h("th", { class: "text-center" }, `Asistencia (${formatDateShort(selectedDate.value)})`),
                            h("th", null, "Desarrollo en Aula"),
                            h("th", { class: "text-center" }, "Supervisar"),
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
                                h(
                                  "div",
                                  { class: "text-caption text-medium-emphasis" },
                                  item.teacher_last_login
                                    ? `Último acceso: ${formatDateTime(item.teacher_last_login, todayIso.value)}`
                                    : "Sin acceso registrado"
                                ),
                              ]),
                              h("td", null, renderScheduleCell(item)),
                              h("td", { class: "text-center" }, [
                                h(
                                  VChip,
                                  {
                                    size: "small",
                                    color: item.syllabus_count > 0 ? "success" : "warning",
                                    variant: "tonal",
                                  },
                                  { default: () => (item.syllabus_count > 0 ? `Cargado (${item.syllabus_count})` : "Pendiente") }
                                ),
                              ]),
                              h("td", { class: "text-center" }, [
                                renderAttendanceBadge(item),
                                item.attendance_on_date?.session_name
                                  ? h("div", { class: "text-caption text-primary mt-1" }, item.attendance_on_date.session_name)
                                  : null,
                                h(
                                  "div",
                                  { class: "text-caption text-medium-emphasis mt-1" },
                                  `${item.attendance_days_count} día(s) acumulados`
                                ),
                              ]),
                              h("td", null, [
                                h("div", { class: "d-flex flex-wrap gap-1 align-center" }, [
                                  h(
                                    VChip,
                                    {
                                      size: "x-small",
                                      color: item.sessions_count > 0 ? "info" : "secondary",
                                      variant: "tonal",
                                    },
                                    { default: () => `${item.sessions_count} sesiones · ${item.contents_count} contenidos` }
                                  ),
                                  item.contents_on_date > 0
                                    ? h(
                                        VChip,
                                        { size: "x-small", color: "success", variant: "flat" },
                                        { default: () => `+${item.contents_on_date} en fecha` }
                                      )
                                    : null,
                                ]),
                                h(
                                  "div",
                                  { class: "text-caption text-medium-emphasis mt-1" },
                                  `Foro: ${item.publications_count} · Últ. actividad: ${formatDateTime(item.last_activity_at, todayIso.value)}`
                                ),
                              ]),
                              h("td", { class: "text-center" }, [
                                h(
                                  VBtn,
                                  {
                                    size: "small",
                                    color: "primary",
                                    variant: "tonal",
                                    class: "text-none",
                                    prependIcon: "tabler-eye",
                                    onClick: () => openClassroomDetail(item),
                                  },
                                  { default: () => "Supervisar" }
                                ),
                              ]),
                            ])
                          )
                        ),
                      ],
                    }),
                  ],
        }),

        renderDetailModal(),
        renderPreviewModal(),
      ]);
    };
  },
});

export { QualityMonitoringView as default };
