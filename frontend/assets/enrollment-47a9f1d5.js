import {
  d as defineComponent,
  h,
  l as ref,
  J as computed,
  G as watch,
  cd as onMounted,
  a3 as useUserStore,
  eb as router,
  L as VCard,
  ay as VCardText,
  W as VBtn,
  A as VIcon,
  aL as VProgressLinear,
  aB as toast,
} from "./index-8c561bc9.js";
import { _ as AppAutocomplete } from "./AppAutocomplete.vue_vue_type_script_setup_true_lang-9b45fbe9.js";
import { _ as AppSelect } from "./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";
import { _ as DownloadReportBtn } from "./DownloadReportBtn.vue_vue_type_script_setup_true_lang-bcab1fc2.js";
import { B as bannerImg, P as pencilImg } from "./pencil-rocket-162a63cb.js";
import { E as enrollService } from "./enrollments.service-344a25d7.js";
import { S as participantsService, C as CourseItem, a as ClassroomService } from "./participants.service-0e091438.js";
import { _ as StudentsList } from "./StudentsList.vue_vue_type_script_setup_true_lang-22a3b3a6.js";
import { C as classroomApi } from "./classroom.service-af65ddb2.js";
import { F as fileApi, _ as ResourceItem } from "./ResourceItem.vue_vue_type_style_index_0_lang-c7d50560.js";
import { D as DateFormatting } from "./date-formatting-4825c390.js";
import { V as VAlert } from "./VAlert-48fed47d.js";
import { V as VChip } from "./VChip-14790242.js";
import { V as VDivider } from "./VDivider-6ce12153.js";
import { V as VExpansionPanel, a as VExpansionPanelTitle, b as VExpansionPanelText, c as VExpansionPanels } from "./VExpansionPanel-c0ab23a0.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { V as VSpacer } from "./VSpacer-5736ebc7.js";
import { V as VTable } from "./VTable-57bde743.js";
import { V as VTabs, a as VTab } from "./VTabs-6536e886.js";
import { V as VWindow, a as VWindowItem } from "./VWindowItem-45128f7c.js";
import { b as routeBlock } from "./route-block-83d24a4e.js";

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

const ClassroomInlinePanel = defineComponent({
  __name: "CoursePanelsForStaff",
  props: {
    classroomId: null,
    initialActiveTab: { default: "content" },
    student: null,
  },
  emits: ["toBack"],
  setup(props, { emit }) {
    const activeTab = ref(props.initialActiveTab || "content");
    const classroom = ref(null);
    const contentLoading = ref(true);
    const syllabus = ref(null);
    const contentGroups = ref([]);
    const scoresLoading = ref(false);
    const scoresData = ref(null);

    const loadClassroom = async () => {
      try {
        const res = await classroomApi.getClassroom(props.classroomId);
        classroom.value = res.data;
      } catch (err) {
        toast.error(err);
      }
    };

    const loadContent = async () => {
      contentLoading.value = true;
      try {
        const res = await ClassroomService.getContentList(props.classroomId);
        syllabus.value = res.data?.syllabus || null;
        contentGroups.value = res.data?.content_groups || [];
      } catch (err) {
        console.error(err);
      } finally {
        contentLoading.value = false;
      }
    };

    const loadScores = async () => {
      if (!props.student?.person_id) return;
      scoresLoading.value = true;
      try {
        const res = await participantsService.getStudentScoresForTeacher(props.classroomId, props.student.person_id);
        scoresData.value = res.data;
      } catch (err) {
        toast.error(err);
      } finally {
        scoresLoading.value = false;
      }
    };

    onMounted(() => {
      loadClassroom();
      loadContent();
      loadScores();
    });

    return () =>
      h("div", null, [
        h("div", { class: "mb-4 d-flex justify-space-between align-center flex-wrap gap-2" }, [
          h("div", { class: "d-flex align-center gap-2" }, [
            h(VBtn, {
              variant: "tonal",
              icon: "tabler-chevron-left",
              density: "compact",
              rounded: "sm",
              onClick: () => emit("toBack"),
            }),
            h("h2", { class: "mb-0" }, classroom.value?.course || "Cargando unidad didáctica..."),
          ]),
          props.student?.names
            ? h("div", { class: "text-body-1 text-capitalize" }, `Estudiante: ${props.student.names.toLowerCase()}`)
            : null,
        ]),
        h(
          VTabs,
          {
            modelValue: activeTab.value,
            "onUpdate:modelValue": (val) => (activeTab.value = val),
            class: "v-tabs-pill",
          },
          {
            default: () => [
              h(VTab, { value: "content" }, { default: () => [h(VIcon, { size: 20, start: true, icon: "tabler-book-2" }), "Contenido"] }),
              h(VTab, { value: "students" }, { default: () => [h(VIcon, { size: 20, start: true, icon: "tabler-users" }), "Participantes"] }),
              h(VTab, { value: "scores" }, { default: () => [h(VIcon, { size: 20, start: true, icon: "tabler-school" }), "Calificaciones"] }),
            ],
          }
        ),
        h(
          VWindow,
          { modelValue: activeTab.value, class: "mt-6" },
          {
            default: () => [
              h(VWindowItem, { value: "content" }, {
                default: () =>
                  contentLoading.value
                    ? h(VSkeletonLoader, { type: "list-item-three-line" })
                    : contentGroups.value.length === 0 && !syllabus.value
                      ? h(VAlert, { type: "info", variant: "tonal" }, { default: () => "Aún no se ha agregado contenido a esta clase." })
                      : h(VExpansionPanels, { multiple: true }, {
                          default: () => [
                            syllabus.value
                              ? h(VExpansionPanel, { key: "syllabus" }, {
                                  default: () => [
                                    h(VExpansionPanelTitle, null, { default: () => h("h3", null, syllabus.value.title) }),
                                    h(VExpansionPanelText, null, {
                                      default: () =>
                                        h(VRow, null, {
                                          default: () =>
                                            (syllabus.value.files || []).map((f) =>
                                              h(VCol, { key: f.id, cols: "12", md: "4", sm: "6" }, {
                                                default: () => h(ResourceItem, { contentResource: f, disabled: true }),
                                              })
                                            ),
                                        }),
                                    }),
                                  ],
                                })
                              : null,
                            ...contentGroups.value.map((cg) =>
                              h(VExpansionPanel, { key: cg.id }, {
                                default: () => [
                                  h(VExpansionPanelTitle, null, { default: () => h("h3", null, cg.title) }),
                                  h(VExpansionPanelText, null, {
                                    default: () =>
                                      (cg.contents || []).map((cItem) =>
                                        h(CourseItem, { key: cItem.id, contentItem: cItem, contentGroupId: cg.id })
                                      ),
                                  }),
                                ],
                              })
                            ),
                          ],
                        }),
              }),
              h(VWindowItem, { value: "students" }, {
                default: () => h(StudentsList, { classroomId: props.classroomId }),
              }),
              h(VWindowItem, { value: "scores" }, {
                default: () =>
                  scoresLoading.value
                    ? h(VSkeletonLoader, { type: "table" })
                    : scoresData.value
                      ? [
                          h(VCard, { class: "mb-4" }, {
                            default: () =>
                              h(VCardText, null, {
                                default: () =>
                                  h("div", { class: "d-flex flex-wrap gap-4" }, [
                                    h(VChip, { color: "info", variant: "tonal" }, { default: () => `Estado: ${scoresData.value.status || "No disponible"}` }),
                                    h(VChip, { color: "success", variant: "tonal" }, { default: () => `Nota final: ${scoresData.value.final_note ?? "-"}` }),
                                  ]),
                              }),
                          }),
                          h(VExpansionPanels, { multiple: true }, {
                            default: () =>
                              (scoresData.value.content_groups || []).map((g) =>
                                h(VExpansionPanel, { key: g.id }, {
                                  default: () => [
                                    h(VExpansionPanelTitle, null, { default: () => h("h3", null, g.title) }),
                                    h(VExpansionPanelText, null, {
                                      default: () =>
                                        h(VTable, { density: "compact" }, {
                                          default: () => [
                                            h("thead", null, [
                                              h("tr", null, [
                                                h("th", null, "Evaluaciones"),
                                                h("th", { class: "text-center" }, "Fecha"),
                                                h("th", { class: "text-center" }, "Capacidad"),
                                                h("th", { class: "text-center" }, "Puntaje"),
                                              ]),
                                            ]),
                                            h(
                                              "tbody",
                                              null,
                                              (g.evaluations || []).map((ev) =>
                                                h("tr", { key: ev.id }, [
                                                  h("td", null, ev.title),
                                                  h("td", { class: "text-center" }, ev.date_start || ev.date || "-"),
                                                  h("td", { class: "text-center" }, ev.evaluation_group || "-"),
                                                  h("td", { class: "text-center font-weight-bold" }, ev.score ?? "-"),
                                                ])
                                              )
                                            ),
                                          ],
                                        }),
                                    }),
                                  ],
                                })
                              ),
                          }),
                        ]
                      : null,
              }),
            ],
          }
        ),
      ]);
  },
});

const EnrollmentView = defineComponent({
  __name: "enrollment",
  setup() {
    const userStore = useUserStore();
    const isStaff = computed(() => userStore.isSecretary() || userStore.isAdmin());

    const activeTab = ref("period");
    const panelState = ref({ active: false, classroomId: 0, initialTab: "content", student: null });

    const filtersLoading = ref(false);
    const studentsLoading = ref(false);
    const listLoading = ref(false);
    const historyLoading = ref(false);
    const historyStudentsLoading = ref(false);
    const downloadingTicket = ref(false);
    const downloadingConsolidated = ref(false);

    const selectedPeriodId = ref(userStore.get()?.academicPeriod?.id || null);
    const filters = ref({ periods: [], study_programs: [], cycles: [] });

    // Tab 1 (Por Periodo)
    const students = ref([]);
    const listParams = ref({ period_id: null, person_id: null, cycle_id: null });
    const studentQuery = ref({ period_id: null, study_program_id: null });
    const periodRows = ref([]);

    // Tab 2 (Historial Consolidado de Matrícula)
    const historyStudents = ref([]);
    const historyPersonId = ref(null);
    const consolidatedData = ref(null);
    let historySearchTimer = null;

    const isCurrentPeriod = computed(() => userStore.academicPeriod?.id === listParams.value.period_id);
    const canViewPeriod = computed(() => userStore.isStudent() || listParams.value.person_id !== null);
    const canViewHistory = computed(() => userStore.isStudent() || historyPersonId.value !== null);

    const periodTotalCredits = computed(() =>
      periodRows.value.reduce((acc, row) => acc + (row.credits !== null && row.credits !== undefined ? Number(row.credits) : 0), 0)
    );

    const periodStudentItems = computed(() =>
      students.value.map((s) => ({
        id: s.id,
        title: `${s.document_number ? s.document_number + " - " : ""}${s.names}`,
      }))
    );

    const historyStudentItems = computed(() =>
      historyStudents.value.map((s) => ({
        id: s.id,
        title: `${s.document_number ? s.document_number + " - " : ""}${s.names}`,
      }))
    );

    const programSelectItems = computed(() => [
      { id: null, name: "Todos los programas" },
      ...(filters.value.study_programs || []),
    ]);

    const loadFilters = async () => {
      filtersLoading.value = true;
      try {
        const res = await enrollService.getFilters();
        filters.value = res.data || { periods: [], study_programs: [], cycles: [] };
        if (filters.value.periods.length > 0) {
          selectedPeriodId.value = filters.value.periods[0].id;
          listParams.value.period_id = selectedPeriodId.value;
          studentQuery.value.period_id = selectedPeriodId.value;
          if (userStore.isStudent()) {
            loadPeriodList();
            loadConsolidated();
          } else {
            loadPeriodStudents("");
            loadHistoryStudents("");
          }
        }
      } catch (err) {
        toast.error(err);
      } finally {
        filtersLoading.value = false;
      }
    };

    const loadPeriodStudents = async (search = "") => {
      if (!selectedPeriodId.value) return;
      studentsLoading.value = true;
      students.value = [];
      try {
        const res = await enrollService.getEnrollmentStudents({
          period_id: selectedPeriodId.value,
          study_program_id: studentQuery.value.study_program_id,
          search: search || null,
        });
        students.value = res.data || [];
      } catch (err) {
        toast.error(err);
      } finally {
        studentsLoading.value = false;
      }
    };

    const loadPeriodList = async () => {
      if (!canViewPeriod.value || !selectedPeriodId.value) {
        periodRows.value = [];
        return;
      }
      listLoading.value = true;
      listParams.value.period_id = selectedPeriodId.value;
      try {
        const res = isStaff.value
          ? await enrollService.getEnrollmentForSecretary(listParams.value)
          : await enrollService.getEnrollmentForStudent(listParams.value);
        periodRows.value = res.data || [];
      } catch (err) {
        toast.error(err);
      } finally {
        listLoading.value = false;
      }
    };

    const loadHistoryStudents = async (search = "") => {
      historyStudentsLoading.value = true;
      try {
        const res = await enrollService.getEnrollmentStudents({
          search: search || null,
        });
        historyStudents.value = res.data || [];
      } catch (err) {
        toast.error(err);
      } finally {
        historyStudentsLoading.value = false;
      }
    };

    const loadConsolidated = async () => {
      if (!canViewHistory.value) {
        consolidatedData.value = null;
        return;
      }
      historyLoading.value = true;
      try {
        const payload = isStaff.value ? { person_id: historyPersonId.value } : {};
        const res = await enrollService.getConsolidated(payload);
        consolidatedData.value = res.data || null;
      } catch (err) {
        toast.error(err);
      } finally {
        historyLoading.value = false;
      }
    };

    const openCourse = (classroomId, tab) => {
      if (userStore.isStudent()) {
        router.push({
          name: "courses-student-course-id",
          params: { id: classroomId },
          query: { tab, type: isCurrentPeriod.value ? "current" : "archived" },
        });
        return;
      }
      const st = students.value.find((s) => s.id === listParams.value.person_id);
      panelState.value = {
        active: true,
        classroomId,
        initialTab: tab,
        student: st ? { person_id: st.id, names: st.names } : null,
      };
    };

    const handleDownloadTicket = async (type) => {
      if (!selectedPeriodId.value || downloadingTicket.value) return;
      downloadingTicket.value = true;
      try {
        const res = isStaff.value
          ? await enrollService.downloadEnrollmentForSecretary(
              type,
              selectedPeriodId.value,
              listParams.value.person_id,
              listParams.value.cycle_id
            )
          : await enrollService.downloadEnrollmentForStudent(type, selectedPeriodId.value, listParams.value.cycle_id);
        await downloadBlobResponse(res, `boleta_de_matricula.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        downloadingTicket.value = false;
      }
    };

    const handleDownloadConsolidated = async (type, overridePersonId = null) => {
      const targetPersonId = overridePersonId ?? listParams.value.person_id;
      if (isStaff.value && !targetPersonId) return;
      if (downloadingConsolidated.value) return;
      downloadingConsolidated.value = true;
      try {
        const res = isStaff.value
          ? await enrollService.downloadConsolidatedForSecretary(type, selectedPeriodId.value, targetPersonId)
          : await enrollService.downloadConsolidatedForStudent(type, selectedPeriodId.value);
        await downloadBlobResponse(res, `historial_matriculas.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        downloadingConsolidated.value = false;
      }
    };

    const onHistoryStudentSearch = (q) => {
      if (historySearchTimer) clearTimeout(historySearchTimer);
      historySearchTimer = setTimeout(() => {
        loadHistoryStudents((q || "").trim());
      }, 300);
    };

    let periodSearchTimer = null;
    const onPeriodStudentSearch = (q) => {
      if (studentQuery.value.study_program_id !== null) return;
      if (periodSearchTimer) clearTimeout(periodSearchTimer);
      periodSearchTimer = setTimeout(() => {
        loadPeriodStudents((q || "").trim());
      }, 300);
    };

    watch([selectedPeriodId, () => studentQuery.value.study_program_id], () => {
      listParams.value.period_id = selectedPeriodId.value;
      studentQuery.value.period_id = selectedPeriodId.value;
      if (isStaff.value) {
        listParams.value.person_id = null;
        periodRows.value = [];
        loadPeriodStudents("");
      } else {
        loadPeriodList();
      }
    });

    watch([() => listParams.value.person_id, () => listParams.value.cycle_id], () => {
      loadPeriodList();
    });

    watch(historyPersonId, () => {
      loadConsolidated();
    });

    onMounted(() => {
      loadFilters();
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

      if (isStaff.value && panelState.value.active) {
        return h(ClassroomInlinePanel, {
          classroomId: panelState.value.classroomId,
          initialActiveTab: panelState.value.initialTab,
          student: panelState.value.student,
          onToBack: () => (panelState.value.active = false),
        });
      }

      return h("div", null, [
        // Banner
        h(VCard, null, {
          default: () =>
            h(VRow, null, {
              default: () => [
                h(VCol, { cols: "3", class: "pl-8 pt-6 d-none d-sm-flex" }, {
                  default: () => h("img", { src: bannerImg, height: "100", alt: "Matrículas" }),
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
                      h("h1", null, "Matrículas e Historial de Matrícula"),
                      h(
                        "p",
                        { class: "mb-0" },
                        `Consulta las matrículas por periodo académico o el historial completo de matrículas del estudiante hasta ${userStore.academicPeriod?.name || "el periodo actual"}.`
                      ),
                    ],
                  }
                ),
                h(VCol, { cols: "3", class: "d-none d-sm-flex justify-end align-end" }, {
                  default: () => h("img", { src: pencilImg, height: "140", alt: "Matrículas" }),
                }),
              ],
            }),
        }),

        h(VSpacer, { class: "mt-6" }),

        // Tabs Card
        h(VCard, { class: "px-4 py-4 mb-4" }, {
          default: () => [
            h(
              VTabs,
              {
                modelValue: activeTab.value,
                "onUpdate:modelValue": (val) => (activeTab.value = val),
                class: "v-tabs-pill mb-4",
              },
              {
                default: () => [
                  h(VTab, { value: "period" }, { default: () => "1. Matrícula por Periodo (Boleta)" }),
                  h(VTab, { value: "history" }, { default: () => "2. Historial de Matrícula (Consolidado)" }),
                ],
              }
            ),

            activeTab.value === "period"
              ? // TAB 1: POR PERIODO
                [
                  h(VRow, { dense: true, align: "end" }, {
                    default: () => [
                      h(VCol, { cols: "12", sm: "6", md: isStaff.value ? "2" : "4" }, {
                        default: () =>
                          h(AppSelect, {
                            modelValue: selectedPeriodId.value,
                            "onUpdate:modelValue": (val) => (selectedPeriodId.value = val),
                            items: filters.value.periods,
                            itemValue: "id",
                            itemTitle: "name",
                            label: "Periodo académico",
                            hideDetails: true,
                          }),
                      }),
                      isStaff.value
                        ? [
                            h(VCol, { cols: "12", sm: "6", md: "4" }, {
                              default: () =>
                                h(AppSelect, {
                                  modelValue: studentQuery.value.study_program_id,
                                  "onUpdate:modelValue": (val) => (studentQuery.value.study_program_id = val ?? null),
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
                                  modelValue: listParams.value.person_id,
                                  "onUpdate:modelValue": (val) => (listParams.value.person_id = val ?? null),
                                  "onUpdate:search": onPeriodStudentSearch,
                                  noFilter: studentQuery.value.study_program_id === null,
                                  items: periodStudentItems.value,
                                  itemValue: "id",
                                  itemTitle: "title",
                                  label: "Estudiante",
                                  placeholder: "DNI o apellidos...",
                                  loading: studentsLoading.value,
                                  clearable: true,
                                  hideDetails: true,
                                }),
                            }),
                          ]
                        : null,
                      h(VCol, { cols: "12", sm: "6", md: isStaff.value ? "2" : "4" }, {
                        default: () =>
                          h(AppSelect, {
                            modelValue: listParams.value.cycle_id,
                            "onUpdate:modelValue": (val) => (listParams.value.cycle_id = val ?? null),
                            items: filters.value.cycles,
                            itemValue: "id",
                            itemTitle: "name",
                            label: "Semestre / Ciclo",
                            clearable: true,
                            hideDetails: true,
                          }),
                      }),
                    ],
                  }),
                  h(VRow, { dense: true, class: "mt-3" }, {
                    default: () => [
                      h(VCol, { cols: "12", sm: "6", md: "3" }, {
                        default: () =>
                          h(DownloadReportBtn, {
                            text: "Descargar matrícula",
                            loading: downloadingTicket.value,
                            disabled: periodRows.value.length === 0 || listLoading.value,
                            onDownload: handleDownloadTicket,
                          }),
                      }),
                      h(VCol, { cols: "12", sm: "6", md: "3" }, {
                        default: () =>
                          h(DownloadReportBtn, {
                            text: "Descargar historial",
                            variant: "outlined",
                            loading: downloadingConsolidated.value,
                            disabled: !canViewPeriod.value || listLoading.value,
                            onDownload: (t) => handleDownloadConsolidated(t, listParams.value.person_id),
                          }),
                      }),
                    ],
                  }),
                  h(VDivider, { class: "my-4" }),
                  !canViewPeriod.value
                    ? h("p", { class: "mb-0 text-center py-6 text-medium-emphasis" }, "Por favor, seleccione un estudiante para visualizar su matrícula en el periodo.")
                    : [
                        listLoading.value ? h(VProgressLinear, { color: "primary", height: "3", indeterminate: true }) : null,
                        periodRows.value.length > 0
                          ? h("div", { class: "d-flex flex-wrap gap-2 mb-3" }, [
                              h(VChip, { size: "small", color: "info", variant: "tonal" }, { default: () => `Cursos matriculados: ${periodRows.value.length}` }),
                              h(VChip, { size: "small", color: "primary", variant: "tonal" }, { default: () => `Total créditos: ${periodTotalCredits.value}` }),
                            ])
                          : null,
                        h(VTable, { class: "qm-table" }, {
                          default: () => [
                            h("thead", null, [
                              h("tr", null, [
                                h("th", null, "Curso"),
                                h("th", { class: "text-center" }, "Créditos"),
                                h("th", null, "Profesor"),
                                h("th", null, "Estado"),
                                h("th", { class: "text-center" }, "Turno"),
                                h("th", { class: "text-center" }, "Fecha de inscripción"),
                                h("th", { class: "text-center" }, "Aula virtual"),
                                h("th", { class: "text-center" }, "Notas"),
                              ]),
                            ]),
                            h("tbody", null, [
                              ...periodRows.value.map((c) =>
                                h("tr", { key: c.id }, [
                                  h("td", { class: "font-weight-medium" }, c.course),
                                  h("td", { class: "text-center font-weight-bold" }, c.credits ?? "-"),
                                  h("td", { class: "text-capitalize" }, c.teacher ? c.teacher.toLowerCase() : "-"),
                                  h("td", { class: "text-capitalize" }, c.status ? c.status.toLowerCase() : "-"),
                                  h("td", { class: "text-capitalize text-center" }, c.shift ? c.shift.toLowerCase() : "-"),
                                  h("td", { class: "text-center" }, c.registration_date ? DateFormatting.formatShort(new Date(c.registration_date)) : "-"),
                                  h("td", { class: "text-center" }, [
                                    h(VBtn, { class: "text-none", text: "Ver aula", variant: "text", onClick: () => openCourse(c.id, "content") }),
                                  ]),
                                  h("td", { class: "text-center" }, [
                                    h(VBtn, { class: "text-none", text: "Ver notas", variant: "text", onClick: () => openCourse(c.id, "scores") }),
                                  ]),
                                ])
                              ),
                              periodRows.value.length === 0 && !listLoading.value
                                ? h("tr", null, [
                                    h("td", { colspan: "8", class: "text-center py-6 text-medium-emphasis" }, "No hay matrículas registradas en este periodo."),
                                  ])
                                : null,
                            ]),
                          ],
                        }),
                      ],
                ]
              : // TAB 2: HISTORIAL CONSOLIDADO DE MATRICULA
                [
                  h(VRow, { dense: true, align: "end" }, {
                    default: () => [
                      isStaff.value
                        ? h(VCol, { cols: "12", md: "6" }, {
                            default: () =>
                              h(AppAutocomplete, {
                                modelValue: historyPersonId.value,
                                "onUpdate:modelValue": (val) => (historyPersonId.value = val ?? null),
                                "onUpdate:search": onHistoryStudentSearch,
                                noFilter: true,
                                items: historyStudentItems.value,
                                itemValue: "id",
                                itemTitle: "title",
                                label: "Buscar estudiante (DNI o Apellidos y Nombres)",
                                placeholder: "Ej: 73370617 o LOPEZ...",
                                loading: historyStudentsLoading.value,
                                clearable: true,
                                hideDetails: true,
                              }),
                          })
                        : null,
                      h(VCol, { cols: "12", md: isStaff.value ? "6" : "12", class: "d-flex justify-md-end gap-2" }, {
                        default: () => [
                          h(DownloadReportBtn, {
                            text: "Descargar Historial de Matrícula",
                            loading: downloadingConsolidated.value,
                            disabled: !consolidatedData.value || (consolidatedData.value.history?.length || 0) === 0,
                            onDownload: (t) => handleDownloadConsolidated(t, historyPersonId.value),
                          }),
                        ],
                      }),
                    ],
                  }),
                  h(VDivider, { class: "my-4" }),
                  !canViewHistory.value
                    ? h("p", { class: "mb-0 text-center py-6 text-medium-emphasis" }, "Busca y selecciona un estudiante para ver su historial completo de matrículas en todos los periodos.")
                    : historyLoading.value
                      ? h(VSkeletonLoader, { type: "table" })
                      : consolidatedData.value
                        ? [
                            h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-2 mb-4" }, [
                              h("div", null, [
                                h("div", { class: "text-h6 font-weight-bold" }, consolidatedData.value.person.names),
                                h("div", { class: "text-body-2 text-medium-emphasis" }, `DNI: ${consolidatedData.value.person.document_number}`),
                              ]),
                              h(VChip, { color: "primary", variant: "tonal" }, {
                                default: () => `Total matrículas: ${consolidatedData.value.history.length}`,
                              }),
                            ]),
                            consolidatedData.value.history.length === 0
                              ? h(VAlert, { type: "info", variant: "tonal" }, { default: () => "El estudiante no tiene matrículas registradas." })
                              : h(VExpansionPanels, { multiple: true }, {
                                  default: () =>
                                    consolidatedData.value.history.map((item) =>
                                      h(VExpansionPanel, { key: item.id }, {
                                        default: () => [
                                          h(VExpansionPanelTitle, null, {
                                            default: () =>
                                              h("div", { class: "d-flex flex-wrap align-center justify-space-between w-100 pe-4 gap-2" }, [
                                                h("div", null, [
                                                  h("span", { class: "font-weight-bold text-primary me-2" }, `Periodo ${item.period}`),
                                                  h("span", { class: "text-body-2" }, `${item.study_program} · Ciclo ${item.cycle}`),
                                                ]),
                                                h("div", { class: "d-flex flex-wrap gap-2" }, [
                                                  h(VChip, { size: "x-small", color: item.status === "ACTIVO" ? "success" : "warning", variant: "tonal" }, { default: () => item.status }),
                                                  h(VChip, { size: "x-small", color: "info", variant: "tonal" }, { default: () => `${item.total_courses} curso(s)` }),
                                                  h(VChip, { size: "x-small", color: "primary", variant: "tonal" }, { default: () => `${item.total_credits ?? 0} créd.` }),
                                                  h(VChip, { size: "x-small", color: "secondary", variant: "tonal" }, { default: () => `Reg: ${item.registration_date_formatted}` }),
                                                ]),
                                              ]),
                                          }),
                                          h(VExpansionPanelText, null, {
                                            default: () =>
                                              (item.courses || []).length === 0
                                                ? h("div", { class: "text-caption text-medium-emphasis" }, "Sin unidades didácticas asociadas en este periodo.")
                                                : h(VTable, { density: "compact", class: "qm-table" }, {
                                                    default: () => [
                                                      h("thead", null, [
                                                        h("tr", null, [
                                                          h("th", null, "#"),
                                                          h("th", null, "Unidad Didáctica"),
                                                          h("th", { class: "text-center" }, "Créd."),
                                                          h("th", { class: "text-center" }, "Ciclo / Turno / Sec."),
                                                          h("th", null, "Docente"),
                                                        ]),
                                                      ]),
                                                      h(
                                                        "tbody",
                                                        null,
                                                        item.courses.map((c, idx) =>
                                                          h("tr", { key: c.classroom_id }, [
                                                            h("td", null, idx + 1),
                                                            h("td", { class: "font-weight-medium" }, c.course),
                                                            h("td", { class: "text-center font-weight-bold" }, c.credits ?? "-"),
                                                            h("td", { class: "text-center text-caption" }, `Ciclo ${c.cycle} · ${c.shift} · Sec. ${c.section}`),
                                                            h("td", null, c.teacher),
                                                          ])
                                                        )
                                                      ),
                                                    ],
                                                  }),
                                          }),
                                        ],
                                      })
                                    ),
                                }),
                          ]
                        : null,
                ],
          ],
        }),
      ]);
    };
  },
});

typeof routeBlock === "function" && routeBlock(EnrollmentView);

export { EnrollmentView as default };
