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
  aL as VProgressLinear,
  aB as toast,
  aH as api,
} from "./index-8c561bc9.js";
import { _ as AppAutocomplete } from "./AppAutocomplete.vue_vue_type_script_setup_true_lang-9b45fbe9.js";
import { _ as AppSelect } from "./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";
import { _ as DownloadReportBtn } from "./DownloadReportBtn.vue_vue_type_script_setup_true_lang-bcab1fc2.js";
import { B as bannerImg, P as pencilImg } from "./pencil-rocket-162a63cb.js";
import { V as VChip } from "./VChip-14790242.js";
import { V as VDivider } from "./VDivider-6ce12153.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { V as VSpacer } from "./VSpacer-5736ebc7.js";
import { V as VTable } from "./VTable-57bde743.js";
import { V as VTabs, a as VTab } from "./VTabs-6536e886.js";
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

const curriculumApi = {
  getFilters: () => api.get("/tenant/study_program/filters"),
  getCurriculum: (payload) => api.post("/tenant/study_program/list", payload),
  listStudents: (payload) => api.post("/tenant/study_program/list/students", payload),
  getProgress: (payload) => api.post("/tenant/study_program/progress", payload),
  downloadPlan: (type, params) => {
    const q = buildQuery(params);
    return api.getBlob(`/tenant/export/execute/curriculum-plan/${type}${q ? `?${q}` : ""}`);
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

const CurriculumView = defineComponent({
  __name: "curriculum",
  setup() {
    const userStore = useUserStore();
    const isStaff = computed(() => userStore.isSecretary() || userStore.isAdmin());

    const filtersLoading = ref(false);
    const studentsLoading = ref(false);
    const listLoading = ref(false);
    const downloading = ref(false);
    const downloadingPlan = ref(false);
    const studentTab = ref("progress");

    const studyPrograms = ref([]);
    const students = ref([]);
    const selectedProgramId = ref(null);
    const selectedPersonId = ref(null);

    const planCycles = ref([]);
    const progressData = ref(null);
    let searchTimer = null;

    const planSummary = computed(() => {
      let units = 0;
      let t = 0;
      let p = 0;
      let total = 0;
      (planCycles.value || []).forEach((cy) => {
        (cy.courses || []).forEach((c) => {
          units++;
          t += Number(c.theoretical_credits || 0);
          p += Number(c.practical_credits || 0);
          total += Number(c.credits || 0);
        });
      });
      return { units, t, p, total };
    });

    const selectedProgramObj = computed(() =>
      studyPrograms.value.find((sp) => sp.id === selectedProgramId.value) || null
    );

    const studentSelectItems = computed(() =>
      students.value.map((s) => ({
        id: s.id,
        title: `${s.document_number ? s.document_number + " - " : ""}${s.names}`,
      }))
    );

    const canShow = computed(() => userStore.isStudent() || selectedProgramId.value !== null || selectedPersonId.value !== null);

    const loadFilters = async () => {
      filtersLoading.value = true;
      try {
        const res = await curriculumApi.getFilters();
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
        const res = await curriculumApi.listStudents({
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

    const loadPlan = async (keepProgress = false) => {
      if (!keepProgress) {
        listLoading.value = true;
        progressData.value = null;
      }
      try {
        const payload = isStaff.value ? { study_program_id: selectedProgramId.value } : {};
        const res = await curriculumApi.getCurriculum(payload);
        planCycles.value = res.data || [];
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        if (!keepProgress) listLoading.value = false;
      }
    };

    const loadProgress = async () => {
      listLoading.value = true;
      try {
        const payload = {
          ...(isStaff.value ? { person_id: selectedPersonId.value } : {}),
          study_program_id: selectedProgramId.value,
        };
        const res = await curriculumApi.getProgress(payload);
        progressData.value = res.data || null;
      } catch (err) {
        progressData.value = null;
        toast.error(err?.message || err);
      } finally {
        listLoading.value = false;
      }
    };

    const handleDownload = async (type) => {
      if (!canShow.value || downloading.value) return;
      downloading.value = true;
      try {
        if (selectedPersonId.value || userStore.isStudent()) {
          const params = {
            ...(isStaff.value ? { person_id: selectedPersonId.value } : {}),
            study_program_id: progressData.value?.study_program?.id || selectedProgramId.value,
          };
          const res = await curriculumApi.downloadProgress(type, params);
          await downloadBlobResponse(res, `avance_curricular.${type}`);
        } else {
          const res = await curriculumApi.downloadPlan(type, { study_program_id: selectedProgramId.value });
          await downloadBlobResponse(res, `plan_de_estudios.${type}`);
        }
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        downloading.value = false;
      }
    };

    const handleDownloadOfficialPlan = async (type) => {
      if (!canShow.value || downloadingPlan.value) return;
      downloadingPlan.value = true;
      try {
        const spId = selectedProgramId.value || progressData.value?.study_program?.id || null;
        const params = spId ? { study_program_id: spId } : {};
        const res = await curriculumApi.downloadPlan(type, params);
        await downloadBlobResponse(res, `plan_de_estudios.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        downloadingPlan.value = false;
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
      progressData.value = null;
      if (isStaff.value) {
        loadStudents("");
        if (selectedProgramId.value !== null) {
          loadPlan();
        } else {
          planCycles.value = [];
        }
      }
    });

    watch(selectedPersonId, (val) => {
      if (val) {
        loadProgress();
      } else if (selectedProgramId.value !== null) {
        loadPlan();
      } else {
        progressData.value = null;
      }
    });

    onMounted(() => {
      if (userStore.isStudent()) {
        loadProgress();
        loadPlan(true);
      } else {
        loadFilters();
      }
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
                      h("h1", null, "Plan de Estudios y Avance Curricular"),
                      h(
                        "p",
                        { class: "mb-0" },
                        "Consulta las unidades didácticas por ciclo académico o selecciona un estudiante para visualizar y descargar su avance curricular."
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

        h(VCard, { class: "px-4 py-4 mb-4" }, {
          default: () =>
            h(VRow, { dense: true, align: "end" }, {
              default: () => [
                isStaff.value
                  ? [
                      h(VCol, { cols: "12", sm: "6", md: "4" }, {
                        default: () =>
                          h(AppSelect, {
                            modelValue: selectedProgramId.value,
                            "onUpdate:modelValue": (val) => (selectedProgramId.value = val ?? null),
                            items: studyPrograms.value,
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
                            label: "Estudiante (opcional para Avance Curricular)",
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
                      text: selectedPersonId.value || userStore.isStudent() ? "Descargar Avance Curricular" : "Descargar Plan de Estudios",
                      loading: downloading.value,
                      disabled: !canShow.value || listLoading.value,
                      onDownload: handleDownload,
                    }),
                    userStore.isStudent() || selectedPersonId.value
                      ? h(DownloadReportBtn, {
                          text: "Descargar Plan de Estudios",
                          variant: "outlined",
                          loading: downloadingPlan.value,
                          disabled: !canShow.value || listLoading.value,
                          onDownload: handleDownloadOfficialPlan,
                        })
                      : null,
                  ],
                }),
              ],
            }),
        }),

        userStore.isStudent()
          ? h(
              VTabs,
              {
                modelValue: studentTab.value,
                "onUpdate:modelValue": (val) => (studentTab.value = val),
                class: "v-tabs-pill mb-4",
              },
              {
                default: () => [
                  h(VTab, { value: "progress" }, { default: () => "1. Mi Avance Curricular" }),
                  h(VTab, { value: "plan" }, { default: () => "2. Plan de Estudios Oficial (Créditos)" }),
                ],
              }
            )
          : null,

        !canShow.value
          ? h(VCard, null, {
              default: () =>
                h(VCardText, { class: "pa-8 text-center" }, {
                  default: () => [
                    h(VIcon, { icon: "tabler-vocabulary", size: 42, color: "primary", class: "mb-2" }),
                    h(
                      "div",
                      { class: "text-body-1 font-weight-medium" },
                      "Por favor, seleccione un programa de estudios o busque un estudiante para visualizar su avance curricular."
                    ),
                  ],
                }),
            })
          : listLoading.value
            ? h(VRow, null, {
                default: () =>
                  Array.from({ length: 4 }, (_, i) =>
                    h(VCol, { key: `sk-${i}`, cols: "12", lg: "6" }, { default: () => h(VSkeletonLoader, { class: "w-100", type: "table" }) })
                  ),
              })
            : progressData.value && (!userStore.isStudent() || studentTab.value === "progress")
              ? [
                  h(VCard, { class: "mb-4" }, {
                    default: () =>
                      h(VCardText, { class: "pa-4" }, {
                        default: () => [
                          h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-2 mb-3" }, [
                            h("div", null, [
                              h("div", { class: "text-h6 font-weight-bold" }, progressData.value.person.names),
                              h(
                                "div",
                                { class: "text-body-2 text-medium-emphasis" },
                                `DNI: ${progressData.value.person.document_number} · ${progressData.value.study_program.name} · Ciclo actual: ${progressData.value.current_cycle}`
                              ),
                            ]),
                            h("div", { class: "d-flex flex-wrap gap-2" }, [
                              h(VChip, { size: "small", color: "success", variant: "tonal" }, { default: () => `Aprobadas: ${progressData.value.summary.approved_courses}/${progressData.value.summary.total_courses}` }),
                              h(VChip, { size: "small", color: "info", variant: "tonal" }, { default: () => `Créditos: ${progressData.value.summary.approved_credits ?? 0}/${progressData.value.summary.total_credits ?? 0}` }),
                              h(VChip, { size: "small", color: "error", variant: "tonal" }, { default: () => `Desaprobadas: ${progressData.value.summary.failed_courses}` }),
                              h(VChip, { size: "small", color: "secondary", variant: "tonal" }, { default: () => `Pendientes: ${progressData.value.summary.pending_courses}` }),
                              h(VChip, { size: "small", color: "primary", variant: "tonal" }, { default: () => `PPA: ${Number(progressData.value.summary.accumulated_average).toFixed(2)}` }),
                            ]),
                          ]),
                          h("div", { class: "d-flex justify-space-between text-caption font-weight-semibold mb-1" }, [
                            h("span", null, "Avance Curricular Total"),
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
                                        cy.total_credits > 0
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
              : // Plain Plan de Estudios view (with T/P/Total credits)
                h(VCard, null, {
                  default: () =>
                    h(VCardText, { class: "pa-4" }, {
                      default: () => [
                        planSummary.value.total > 0
                          ? h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-2 mb-3" }, [
                              h("div", null, [
                                h(
                                  "div",
                                  { class: "text-subtitle-1 font-weight-bold" },
                                  selectedProgramObj.value?.name || progressData.value?.study_program?.name || "Plan de Estudios 2026"
                                ),
                                h(
                                  "div",
                                  { class: "text-caption text-medium-emphasis" },
                                  "Los totales incluyen las experiencias formativas en situaciones reales de trabajo."
                                ),
                              ]),
                              h("div", { class: "d-flex flex-wrap gap-2" }, [
                                h(VChip, { size: "small", color: "secondary", variant: "tonal" }, { default: () => `${planSummary.value.units} unidades` }),
                                h(VChip, { size: "small", color: "info", variant: "tonal" }, { default: () => `Teóricos: ${planSummary.value.t}` }),
                                h(VChip, { size: "small", color: "warning", variant: "tonal" }, { default: () => `Prácticos: ${planSummary.value.p}` }),
                                h(VChip, { size: "small", color: "primary", variant: "flat" }, { default: () => `Total créditos: ${planSummary.value.total}` }),
                              ]),
                            ])
                          : null,
                        h(VDivider, { class: "mb-4" }),
                        h(VRow, null, {
                          default: () =>
                            planCycles.value.map((cy) =>
                              h(VCol, { key: cy.id, cols: "12", lg: "6", class: "my-2" }, {
                                default: () => [
                                  h("div", { class: "d-flex justify-space-between align-center mb-2" }, [
                                    h("div", { class: "text-subtitle-1 font-weight-bold" }, `CICLO ${cy.name}`),
                                    (cy.total_credits || 0) > 0
                                      ? h(VChip, { size: "x-small", color: "primary", variant: "tonal" }, {
                                          default: () => `T: ${cy.total_theoretical_credits || 0} · P: ${cy.total_practical_credits || 0} · Total: ${cy.total_credits} créd.`,
                                        })
                                      : null,
                                  ]),
                                  h(VTable, { density: "compact", class: "qm-table" }, {
                                    default: () => [
                                      h("thead", null, [
                                        h("tr", null, [
                                          h("th", { style: { width: "36px" } }, "#"),
                                          h("th", null, "Unidad Didáctica"),
                                          h("th", { class: "text-center" }, "Tipo"),
                                          h("th", { class: "text-center", title: "Créditos teóricos" }, "T"),
                                          h("th", { class: "text-center", title: "Créditos prácticos" }, "P"),
                                          h("th", { class: "text-center", title: "Créditos totales" }, "Créd."),
                                        ]),
                                      ]),
                                      h("tbody", null, [
                                        ...(cy.courses || []).map((course, idx) =>
                                          h("tr", { key: `course-${cy.id}-${idx}` }, [
                                            h("td", null, idx + 1),
                                            h("td", { class: "font-weight-medium" }, course.name),
                                            h("td", { class: "text-center text-caption" }, course.course_type || "-"),
                                            h("td", { class: "text-center text-caption" }, course.theoretical_credits ?? "-"),
                                            h("td", { class: "text-center text-caption" }, course.practical_credits ?? "-"),
                                            h("td", { class: "text-center font-weight-bold" }, course.credits ?? "-"),
                                          ])
                                        ),
                                        (cy.courses || []).length === 0
                                          ? h("tr", null, [
                                              h("td", { class: "text-center text-body-2", colspan: "6" }, "No hay cursos disponibles"),
                                            ])
                                          : null,
                                      ]),
                                    ],
                                  }),
                                ],
                              })
                            ),
                        }),
                      ],
                    }),
                }),
      ]);
    };
  },
});

typeof routeBlock === "function" && routeBlock(CurriculumView);

export { CurriculumView as default };
