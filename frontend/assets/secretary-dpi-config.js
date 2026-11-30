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
  aB as toast,
  aH as api,
} from "./index-8c561bc9.js";
import { _ as AppAutocomplete } from "./AppAutocomplete.vue_vue_type_script_setup_true_lang-9b45fbe9.js";
import { _ as AppSelect } from "./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";
import { _ as AppTextField } from "./AppTextField.vue_vue_type_script_setup_true_lang-939503b0.js";
import { V as VAlert } from "./VAlert-48fed47d.js";
import { V as VChip } from "./VChip-14790242.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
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

const dpiConfigApi = {
  getIndex: (params) => {
    const q = buildQuery(params);
    return api.get(`/tenant/dpi-config/index${q ? `?${q}` : ""}`);
  },
  savePrograms: (payload) => api.put("/tenant/dpi-config/programs", payload),
  saveClassrooms: (payload) => api.put("/tenant/dpi-config/classrooms", payload),
};

const calcMinAbsences = (totalClasses, pct) => {
  const c = Number(totalClasses) || 0;
  const p = Number(pct) || 0;
  if (c <= 0 || p <= 0) return 0;
  return Math.max(1, Math.ceil((c * p) / 100 - 1e-9));
};

const SecretaryDpiConfigView = defineComponent({
  __name: "secretary-dpi-config",
  setup() {
    const activeTab = ref("programs");
    const loading = ref(true);
    const savingKey = ref("");

    const periods = ref([]);
    const cycles = ref([]);
    const programs = ref([]);
    const classrooms = ref([]);

    const selectedPeriodId = ref(null);
    const selectedProgramId = ref(null);
    const selectedCycleId = ref(null);
    const searchQuery = ref("");

    const batchClasses = ref(16);
    const classroomEdits = ref({});
    const dirtyPrograms = ref({});

    let loadSeq = 0;

    const cycleSelectItems = computed(() => [
      { id: null, name: "Todos los ciclos" },
      ...cycles.value.map((c) => ({ id: c.id, name: `Ciclo ${c.name}` })),
    ]);

    const programSelectItems = computed(() =>
      programs.value.map((p) => ({
        id: p.study_program_id,
        title: `${p.name} (DPI ≥ ${p.dpi_percentage}%)`,
      }))
    );

    const dirtyClassroomItems = computed(() =>
      Object.entries(classroomEdits.value)
        .filter(([cid, val]) => {
          const orig = classrooms.value.find((c) => c.classroom_id === Number(cid));
          return orig && Number(val) !== Number(orig.total_classes);
        })
        .map(([cid, val]) => ({
          classroom_id: Number(cid),
          total_classes: Number(val),
        }))
    );

    const loadData = async () => {
      const seq = ++loadSeq;
      loading.value = true;
      try {
        const res = await dpiConfigApi.getIndex({
          period_id: selectedPeriodId.value,
          study_program_id: selectedProgramId.value,
          cycle_id: selectedCycleId.value,
          search: searchQuery.value.trim(),
        });
        if (seq !== loadSeq) return;
        const data = res.data || {};
        periods.value = data.periods || [];
        cycles.value = data.cycles || [];
        if (!selectedPeriodId.value && data.current_period_id) {
          selectedPeriodId.value = data.current_period_id;
        }
        programs.value = (data.programs || []).map((p) => ({ ...p }));
        classrooms.value = (data.classrooms || []).map((c) => ({ ...c }));
        const map = {};
        classrooms.value.forEach((c) => {
          map[c.classroom_id] = c.total_classes;
        });
        classroomEdits.value = map;
        dirtyPrograms.value = {};
      } catch (err) {
        if (seq !== loadSeq) return;
        toast.error(err?.message || err);
      } finally {
        if (seq === loadSeq) loading.value = false;
      }
    };

    const saveProgramRow = async (prog) => {
      const key = `prog-${prog.study_program_id}`;
      if (savingKey.value) return;
      savingKey.value = key;
      try {
        await dpiConfigApi.savePrograms({
          study_program_id: prog.study_program_id,
          dpi_percentage: Number(prog.dpi_percentage),
          risk_percentage: Number(prog.risk_percentage),
          default_classes: Number(prog.default_classes),
        });
        toast.success(`Regla DPI actualizada para ${prog.name}`);
        await loadData();
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        savingKey.value = "";
      }
    };

    const saveAllPrograms = async () => {
      if (savingKey.value || programs.value.length === 0) return;
      savingKey.value = "prog-all";
      try {
        await dpiConfigApi.savePrograms({
          programs: programs.value.map((p) => ({
            study_program_id: p.study_program_id,
            dpi_percentage: Number(p.dpi_percentage),
            risk_percentage: Number(p.risk_percentage),
            default_classes: Number(p.default_classes),
          })),
        });
        toast.success("Configuración DPI de todos los programas guardada");
        await loadData();
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        savingKey.value = "";
      }
    };

    const saveSingleClassroom = async (item) => {
      const val = Number(classroomEdits.value[item.classroom_id]);
      if (!val || val < 1) {
        toast.error("Ingresa una cantidad válida de clases (mínimo 1).");
        return;
      }
      const key = `room-${item.classroom_id}`;
      if (savingKey.value) return;
      savingKey.value = key;
      try {
        await dpiConfigApi.saveClassrooms({
          items: [{ classroom_id: item.classroom_id, total_classes: val }],
        });
        toast.success(`Se asignaron ${val} clases a ${item.course}`);
        await loadData();
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        savingKey.value = "";
      }
    };

    const saveDirtyClassrooms = async () => {
      const items = dirtyClassroomItems.value;
      if (items.length === 0 || savingKey.value) return;
      savingKey.value = "rooms-dirty";
      try {
        await dpiConfigApi.saveClassrooms({ items });
        toast.success(`Se actualizaron ${items.length} unidad(es) didáctica(s)`);
        await loadData();
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        savingKey.value = "";
      }
    };

    const applyBatchClasses = async () => {
      const val = Number(batchClasses.value);
      if (!val || val < 1 || !selectedPeriodId.value || savingKey.value) {
        toast.error("Ingresa una cantidad válida de clases (1 a 200).");
        return;
      }
      if (classrooms.value.length === 0) {
        toast.error("No hay unidades didácticas filtradas para asignar.");
        return;
      }
      savingKey.value = "batch";
      try {
        const res = await dpiConfigApi.saveClassrooms({
          period_id: selectedPeriodId.value,
          total_classes: val,
          classroom_ids: classrooms.value.map((c) => c.classroom_id),
        });
        toast.success(res?.message || `Se asignaron ${val} clases`);
        await loadData();
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        savingKey.value = "";
      }
    };

    let searchTimer = null;
    watch([selectedPeriodId, selectedProgramId, selectedCycleId], () => {
      loadData();
    });
    watch(searchQuery, () => {
      if (searchTimer) clearTimeout(searchTimer);
      searchTimer = setTimeout(() => loadData(), 300);
    });

    onMounted(() => {
      loadData();
    });

    const renderNumInput = (val, onChange, min = 1, max = 200, width = "88px") =>
      h("input", {
        type: "number",
        min,
        max,
        value: val,
        onInput: (e) => onChange(e.target.value),
        style: {
          width,
          padding: "5px 8px",
          borderRadius: "6px",
          border: "1px solid rgba(var(--v-border-color), 0.35)",
          textAlign: "center",
          fontSize: "0.875rem",
          backgroundColor: "rgb(var(--v-theme-surface))",
          color: "inherit",
        },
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
                    h(VIcon, { icon: "tabler-adjustments-check", size: 28, color: "primary" }),
                    h("h2", { class: "text-h5 font-weight-bold mb-0" }, "Configuración DPI y Clases"),
                  ]),
                  h(
                    "div",
                    { class: "text-body-2 text-medium-emphasis" },
                    "Asigna el porcentaje de inasistencias (DPI y riesgo) por programa de estudios y la cantidad de clases de cada unidad didáctica. El rol Docente y los reportes usarán automáticamente estos valores."
                  ),
                ]),
              ]),
          }),
      }),

      // Tabs
      h(VCard, { class: "mb-4" }, {
        default: () =>
          h(VCardText, { class: "pa-3" }, {
            default: () =>
              h(
                VTabs,
                {
                  modelValue: activeTab.value,
                  "onUpdate:modelValue": (val) => (activeTab.value = val),
                  class: "v-tabs-pill",
                },
                {
                  default: () => [
                    h(VTab, { value: "programs" }, { default: () => "1. Porcentaje DPI por Programa de Estudios" }),
                    h(VTab, { value: "classrooms" }, { default: () => "2. Clases por Unidad Didáctica" }),
                  ],
                }
              ),
          }),
      }),

      // Tab 1: Programs DPI %
      activeTab.value === "programs"
        ? h(VCard, null, {
            default: () =>
              h(VCardText, { class: "pa-4" }, {
                default: () => [
                  h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-3 mb-4" }, [
                    h(
                      VAlert,
                      { type: "info", variant: "tonal", density: "compact", class: "flex-grow-1 mb-0" },
                      {
                        default: () =>
                          "Define para cada programa el % límite de inasistencias que determina Desaprobado (DPI), el % de alerta de Riesgo y las clases base por defecto.",
                      }
                    ),
                    h(
                      VBtn,
                      {
                        color: "primary",
                        class: "text-none",
                        prependIcon: "tabler-device-floppy",
                        loading: savingKey.value === "prog-all",
                        disabled: loading.value || programs.value.length === 0,
                        onClick: saveAllPrograms,
                      },
                      { default: () => "Guardar todos" }
                    ),
                  ]),
                  loading.value
                    ? h(VSkeletonLoader, { type: "table" })
                    : h(VTable, { class: "qm-table", hover: true }, {
                        default: () => [
                          h("thead", null, [
                            h("tr", null, [
                              h("th", null, "Programa de estudios"),
                              h("th", { class: "text-center" }, "% Límite DPI"),
                              h("th", { class: "text-center" }, "% Riesgo"),
                              h("th", { class: "text-center" }, "Clases base"),
                              h("th", null, "Regla resultante (sobre clases base)"),
                              h("th", { class: "text-center" }, "Acción"),
                            ]),
                          ]),
                          h(
                            "tbody",
                            null,
                            programs.value.map((prog) => {
                              const dpiMin = calcMinAbsences(prog.default_classes, prog.dpi_percentage);
                              const riskMin =
                                Number(prog.risk_percentage) > 0 && Number(prog.risk_percentage) < Number(prog.dpi_percentage)
                                  ? calcMinAbsences(prog.default_classes, prog.risk_percentage)
                                  : dpiMin;
                              return h("tr", { key: prog.study_program_id }, [
                                h("td", null, [
                                  h("div", { class: "font-weight-semibold text-body-2" }, prog.name),
                                  h("div", { class: "text-caption text-medium-emphasis" }, `${prog.classrooms_count} unidades en el periodo`),
                                ]),
                                h("td", { class: "text-center" }, [
                                  renderNumInput(
                                    prog.dpi_percentage,
                                    (v) => {
                                      prog.dpi_percentage = v;
                                      dirtyPrograms.value[prog.study_program_id] = true;
                                    },
                                    1,
                                    100,
                                    "80px"
                                  ),
                                ]),
                                h("td", { class: "text-center" }, [
                                  renderNumInput(
                                    prog.risk_percentage,
                                    (v) => {
                                      prog.risk_percentage = v;
                                      dirtyPrograms.value[prog.study_program_id] = true;
                                    },
                                    0,
                                    100,
                                    "80px"
                                  ),
                                ]),
                                h("td", { class: "text-center" }, [
                                  renderNumInput(
                                    prog.default_classes,
                                    (v) => {
                                      prog.default_classes = v;
                                      dirtyPrograms.value[prog.study_program_id] = true;
                                    },
                                    1,
                                    200,
                                    "80px"
                                  ),
                                ]),
                                h("td", null, [
                                  h("div", { class: "d-flex flex-wrap gap-1" }, [
                                    riskMin < dpiMin
                                      ? h(
                                          VChip,
                                          { size: "x-small", color: "warning", variant: "tonal" },
                                          { default: () => `Riesgo: ${riskMin}–${dpiMin - 1} F` }
                                        )
                                      : null,
                                    h(
                                      VChip,
                                      { size: "x-small", color: "error", variant: "tonal" },
                                      { default: () => `Desaprobado (DPI): ≥ ${dpiMin} F` }
                                    ),
                                  ]),
                                ]),
                                h("td", { class: "text-center" }, [
                                  h(
                                    VBtn,
                                    {
                                      size: "small",
                                      color: dirtyPrograms.value[prog.study_program_id] ? "primary" : "secondary",
                                      variant: dirtyPrograms.value[prog.study_program_id] ? "flat" : "tonal",
                                      class: "text-none",
                                      loading: savingKey.value === `prog-${prog.study_program_id}`,
                                      onClick: () => saveProgramRow(prog),
                                    },
                                    { default: () => "Guardar" }
                                  ),
                                ]),
                              ]);
                            })
                          ),
                        ],
                      }),
                ],
              }),
          })
        : // Tab 2: Classrooms total_classes
          [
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
                        h(VCol, { cols: "6", md: "2" }, {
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
                        h(VCol, { cols: "6", md: "4" }, {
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
                      ],
                    }),
                    h("div", { class: "d-flex flex-wrap align-center justify-space-between gap-3 mt-4 pt-3 border-t" }, [
                      h("div", { class: "d-flex flex-wrap align-center gap-2" }, [
                        h("span", { class: "text-body-2 font-weight-medium" }, "Asignar clases en lote a las unidades filtradas:"),
                        renderNumInput(batchClasses.value, (v) => (batchClasses.value = v), 1, 200, "80px"),
                        h(
                          VBtn,
                          {
                            size: "small",
                            color: "primary",
                            variant: "tonal",
                            class: "text-none",
                            prependIcon: "tabler-checks",
                            loading: savingKey.value === "batch",
                            disabled: loading.value || classrooms.value.length === 0,
                            onClick: applyBatchClasses,
                          },
                          { default: () => `Aplicar a filtradas (${classrooms.value.length})` }
                        ),
                      ]),
                      dirtyClassroomItems.value.length > 0
                        ? h(
                            VBtn,
                            {
                              size: "small",
                              color: "primary",
                              class: "text-none",
                              prependIcon: "tabler-device-floppy",
                              loading: savingKey.value === "rooms-dirty",
                              onClick: saveDirtyClassrooms,
                            },
                            { default: () => `Guardar modificadas (${dirtyClassroomItems.value.length})` }
                          )
                        : null,
                    ]),
                  ],
                }),
            }),

            h(VCard, null, {
              default: () =>
                loading.value
                  ? h(VCardText, { class: "pa-4" }, { default: () => h(VSkeletonLoader, { type: "table" }) })
                  : classrooms.value.length === 0
                    ? h(VCardText, { class: "pa-6 text-center text-medium-emphasis" }, "No se encontraron unidades didácticas para estos filtros.")
                    : h(VTable, { class: "qm-table", hover: true }, {
                        default: () => [
                          h("thead", null, [
                            h("tr", null, [
                              h("th", null, "Programa / Unidad Didáctica"),
                              h("th", null, "Docente"),
                              h("th", { class: "text-center" }, "Porcentajes del Programa"),
                              h("th", { class: "text-center" }, "Clases asignadas"),
                              h("th", null, "Límites resultantes"),
                              h("th", { class: "text-center" }, "Acción"),
                            ]),
                          ]),
                          h(
                            "tbody",
                            null,
                            classrooms.value.map((item) => {
                              const currentVal = Number(classroomEdits.value[item.classroom_id] ?? item.total_classes);
                              const isDirty = currentVal !== Number(item.total_classes);
                              const dpiMin = calcMinAbsences(currentVal, item.dpi_percentage);
                              const riskMin =
                                Number(item.risk_percentage) > 0 && Number(item.risk_percentage) < Number(item.dpi_percentage)
                                  ? calcMinAbsences(currentVal, item.risk_percentage)
                                  : dpiMin;

                              return h("tr", { key: item.classroom_id }, [
                                h("td", null, [
                                  h("div", { class: "text-caption text-primary font-weight-semibold" }, item.study_program),
                                  h("div", { class: "font-weight-bold text-body-2" }, item.course),
                                  h(
                                    "div",
                                    { class: "text-caption text-medium-emphasis" },
                                    `Ciclo ${item.cycle} · ${item.shift} · Sec. ${item.section} · ${item.sessions_marked} ses. tomadas`
                                  ),
                                ]),
                                h("td", null, [
                                  item.teacher_name
                                    ? h("span", { class: "text-body-2" }, item.teacher_name)
                                    : h(VChip, { size: "x-small", color: "warning", variant: "tonal" }, { default: () => "Sin docente" }),
                                ]),
                                h("td", { class: "text-center" }, [
                                  h("div", { class: "d-flex flex-column align-center gap-1" }, [
                                    h(VChip, { size: "x-small", color: "error", variant: "tonal" }, { default: () => `DPI: ≥ ${item.dpi_percentage}%` }),
                                    h(VChip, { size: "x-small", color: "warning", variant: "tonal" }, { default: () => `Riesgo: ≥ ${item.risk_percentage}%` }),
                                  ]),
                                ]),
                                h("td", { class: "text-center" }, [
                                  renderNumInput(
                                    currentVal,
                                    (v) => {
                                      classroomEdits.value = { ...classroomEdits.value, [item.classroom_id]: v };
                                    },
                                    1,
                                    200,
                                    "80px"
                                  ),
                                ]),
                                h("td", null, [
                                  h("div", { class: "d-flex flex-column align-start gap-1" }, [
                                    riskMin < dpiMin
                                      ? h(
                                          VChip,
                                          { size: "x-small", color: "warning", variant: "tonal" },
                                          { default: () => `Riesgo: ${riskMin}–${dpiMin - 1} F` }
                                        )
                                      : null,
                                    h(
                                      VChip,
                                      { size: "x-small", color: "error", variant: "tonal" },
                                      { default: () => `Desaprobado (DPI): ≥ ${dpiMin} F` }
                                    ),
                                  ]),
                                ]),
                                h("td", { class: "text-center" }, [
                                  h(
                                    VBtn,
                                    {
                                      size: "small",
                                      color: isDirty ? "primary" : "secondary",
                                      variant: isDirty ? "flat" : "tonal",
                                      class: "text-none",
                                      loading: savingKey.value === `room-${item.classroom_id}`,
                                      onClick: () => saveSingleClassroom(item),
                                    },
                                    { default: () => "Guardar" }
                                  ),
                                ]),
                              ]);
                            })
                          ),
                        ],
                      }),
            }),
          ],
    ]);
  },
});

typeof routeBlock === "function" && routeBlock(SecretaryDpiConfigView);

export { SecretaryDpiConfigView as default };
