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
  aB as toast,
  aH as api,
} from "./index-8c561bc9.js";
import { B as bannerImg, P as pencilImg } from "./pencil-rocket-162a63cb.js";
import { a as VCol, V as VRow } from "./VRow-d41af6d5.js";
import { V as VSpacer } from "./VSpacer-5736ebc7.js";
import { V as VTabs, a as VTab } from "./VTabs-6536e886.js";
import { V as VDataTable } from "./VDataTable-07129cea.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { _ as AppSelect } from "./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";
import { _ as AppTextField } from "./AppTextField.vue_vue_type_script_setup_true_lang-939503b0.js";
import { V as VChip } from "./VChip-14790242.js";
import { V as VAlert } from "./VAlert-48fed47d.js";
import { b as routeBlock } from "./route-block-83d24a4e.js";

const meritService = {
  getFilters: () => api.get("/tenant/merit_order/filters"),
  getList: (payload) => api.post("/tenant/merit_order/list", payload),
  exportFile: (type, params) => {
    const qs = new URLSearchParams();
    Object.entries(params || {}).forEach(([k, v]) => {
      if (v !== null && v !== undefined && v !== "") {
        qs.set(k, String(v));
      }
    });
    return api.getBlob(`/tenant/export/execute/merit-order/${type}?${qs.toString()}`);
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

const meritChipColor = (label, order) => {
  if (order === 1 || String(label).startsWith("1° Puesto")) return "warning";
  if (label === "Décimo Superior") return "success";
  if (label === "Tercio Superior") return "primary";
  if (label === "Medio Superior") return "info";
  return "secondary";
};

const ListOfMeritView = defineComponent({
  __name: "list-of-merit",
  setup() {
    const filtersLoading = ref(false);
    const listLoading = ref(false);
    const exporting = ref("");
    const filtersData = ref(null);

    const selectedPeriod = ref(null);
    const selectedProgram = ref(null);
    const selectedCycleId = ref(null);
    const segment = ref("todos");
    const search = ref("");
    const page = ref(1);

    const fullRows = ref([]);
    let listSeq = 0;

    const segmentOptions = [
      { key: "todos", label: "Todos" },
      { key: "medio", label: "Medio superior" },
      { key: "tercio", label: "Tercio superior" },
      { key: "decimo", label: "Décimo superior" },
    ];

    const headers = computed(() => {
      const cols = [
        { title: "Puesto", key: "order", align: "center", sortable: false, width: "80px" },
        { title: "DNI", key: "document_number", align: "center", sortable: false, width: "110px" },
        { title: "Apellidos y Nombres", key: "names", sortable: false },
      ];
      if (selectedProgram.value && selectedProgram.value.id === null) {
        cols.push({ title: "Programa", key: "study_program", sortable: false });
      }
      cols.push(
        { title: "Ciclo", key: "cycle_name", align: "center", sortable: false, width: "85px" },
        { title: "U. Did.", key: "courses_count", align: "center", sortable: false, width: "80px" },
        { title: "Promedio", key: "semester_average", align: "center", sortable: false, width: "105px" },
        { title: "Mérito", key: "merit_label", align: "center", sortable: false, width: "155px" }
      );
      return cols;
    });

    const programTabs = computed(() => [
      { id: null, name: "Todos los programas" },
      ...(filtersData.value?.study_programs || []),
    ]);

    const cycleSelectItems = computed(() => [
      { id: null, name: "Todos los ciclos" },
      ...((filtersData.value?.cycles || []).map((c) => ({ id: c.id, name: `Ciclo ${c.name}` }))),
    ]);

    const segmentedRows = computed(() => {
      const list = fullRows.value || [];
      const total = list.length;
      if (total === 0) return [];
      switch (segment.value) {
        case "decimo":
          return list.slice(0, Math.max(1, Math.floor(total / 10)));
        case "tercio":
          return list.slice(0, Math.max(1, Math.floor(total / 3)));
        case "medio":
          return list.slice(0, Math.max(1, Math.floor(total / 2)));
        default:
          return list;
      }
    });

    const filteredRows = computed(() => {
      const q = search.value.toLowerCase().trim();
      if (!q) return segmentedRows.value;
      return segmentedRows.value.filter(
        (item) =>
          String(item.names || "").toLowerCase().includes(q) ||
          String(item.document_number || "").toLowerCase().includes(q)
      );
    });

    const topWinners = computed(() => {
      const list = fullRows.value || [];
      if (list.length === 0) return [];
      const topScore = Number(list[0].semester_average);
      return list.filter((item) => Number(item.semester_average) === topScore);
    });

    const loadList = async () => {
      if (!selectedPeriod.value || !selectedProgram.value) return;
      const seq = ++listSeq;
      listLoading.value = true;
      try {
        const payload = {
          period_id: selectedPeriod.value.id,
        };
        if (selectedProgram.value.id !== null && selectedProgram.value.id !== undefined) {
          payload.study_program_id = selectedProgram.value.id;
        }
        if (selectedCycleId.value !== null && selectedCycleId.value !== undefined) {
          payload.cycle_id = selectedCycleId.value;
        }
        const res = await meritService.getList(payload);
        if (seq !== listSeq) return;
        fullRows.value = (res.data || []).sort((a, b) => a.order - b.order);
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
        const res = await meritService.getFilters();
        filtersData.value = res.data;
        const periods = filtersData.value?.periods || [];
        selectedPeriod.value = periods.find((p) => p.status === "TERMINADO") || periods[0] || null;
        selectedProgram.value = filtersData.value?.study_programs?.[0] || null;
      } catch (err) {
        toast.error(err);
      } finally {
        filtersLoading.value = false;
      }
    };

    const handleDownload = async (type) => {
      if (!selectedPeriod.value || !selectedProgram.value || exporting.value) return;
      exporting.value = type;
      try {
        const res = await meritService.exportFile(type, {
          period_id: selectedPeriod.value.id,
          study_program_id: selectedProgram.value.id,
          cycle_id: selectedCycleId.value,
          segment: segment.value,
          search: search.value.trim(),
        });
        await downloadBlobResponse(res, `orden_de_merito_${selectedPeriod.value.name}.${type}`);
      } catch (err) {
        toast.error(err?.message || err);
      } finally {
        exporting.value = "";
      }
    };

    watch([selectedPeriod, selectedProgram, selectedCycleId], () => {
      if (selectedPeriod.value && selectedProgram.value) {
        loadList();
      }
    });

    watch([segment, search], () => {
      page.value = 1;
    });

    onMounted(() => {
      loadFilters();
    });

    return () => {
      if (filtersLoading.value || !filtersData.value) {
        return h("div", { class: "mt-4 w-100" }, [
          h(VRow, null, {
            default: () => [
              h(VCol, { cols: "12" }, { default: () => h(VSkeletonLoader, { class: "w-100", type: "image" }) }),
              h(VCol, { cols: "12" }, { default: () => h(VSkeletonLoader, { class: "w-100", type: "table" }) }),
            ],
          }),
        ]);
      }

      const periods = filtersData.value.periods || [];
      const programs = programTabs.value;
      const winners = topWinners.value;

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
                      h("h1", null, "Lista y Orden de Mérito"),
                      h(
                        "p",
                        { class: "mb-0" },
                        "Consulta el primer puesto y descarga el cuadro ordenado en Excel o PDF por semestre, programa de estudios y ciclo académico."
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

        h(VCard, null, {
          default: () =>
            h(VCardText, null, {
              default: () => [
                // Period / Semester Tabs
                h(
                  VTabs,
                  {
                    modelValue: selectedPeriod.value,
                    "onUpdate:modelValue": (val) => {
                      selectedPeriod.value = val;
                      segment.value = "todos";
                      search.value = "";
                    },
                    mandatory: true,
                    "show-arrows": true,
                  },
                  {
                    default: () =>
                      periods.map((per) =>
                        h(VTab, { key: `period-${per.id}`, value: per }, { default: () => per.name })
                      ),
                  }
                ),

                selectedPeriod.value
                  ? h("div", { class: "mt-5 d-flex flex-column flex-md-row gap-5 w-100" }, [
                      // Left column: Study Programs
                      h("div", { style: { minWidth: "240px", maxWidth: "300px" }, class: "w-100 w-md-auto" }, [
                        h("div", { class: "text-caption text-uppercase text-medium-emphasis font-weight-bold mb-2 px-1" }, "Programa de estudios"),
                        h(
                          VTabs,
                          {
                            modelValue: selectedProgram.value,
                            "onUpdate:modelValue": (val) => {
                              selectedProgram.value = val;
                              segment.value = "todos";
                              search.value = "";
                            },
                            direction: "vertical",
                            class: "v-tabs-pill",
                            mandatory: true,
                          },
                          {
                            default: () =>
                              programs.map((prog) =>
                                h(VTab, {
                                  key: `prog-${prog.id}`,
                                  value: prog,
                                  size: "small",
                                  text: prog.name,
                                })
                              ),
                          }
                        ),
                      ]),

                      // Right column: Cycle + Search + Exports + 1st Place + Table
                      h("div", { class: "flex-grow-1", style: { minWidth: 0 } }, [
                        h(VRow, { dense: true, align: "center", class: "mb-3" }, {
                          default: () => [
                            h(VCol, { cols: "12", sm: "4", md: "3" }, {
                              default: () =>
                                h(AppSelect, {
                                  modelValue: selectedCycleId.value,
                                  "onUpdate:modelValue": (val) => (selectedCycleId.value = val ?? null),
                                  items: cycleSelectItems.value,
                                  itemTitle: "name",
                                  itemValue: "id",
                                  label: "Ciclo académico",
                                  density: "compact",
                                  hideDetails: true,
                                }),
                            }),
                            h(VCol, { cols: "12", sm: "8", md: "5" }, {
                              default: () =>
                                h(AppTextField, {
                                  modelValue: search.value,
                                  "onUpdate:modelValue": (val) => (search.value = val || ""),
                                  label: "Buscar estudiante",
                                  placeholder: "Nombre o DNI...",
                                  clearable: true,
                                  density: "compact",
                                  hideDetails: true,
                                }),
                            }),
                            h(VCol, { cols: "12", md: "4", class: "d-flex flex-wrap gap-2 justify-md-end align-end pt-md-5" }, {
                              default: () => [
                                h(
                                  VBtn,
                                  {
                                    color: "success",
                                    variant: "tonal",
                                    class: "text-none",
                                    prependIcon: "mdi-file-excel",
                                    loading: exporting.value === "xlsx",
                                    disabled: listLoading.value || filteredRows.value.length === 0,
                                    onClick: () => handleDownload("xlsx"),
                                  },
                                  { default: () => "Excel" }
                                ),
                                h(
                                  VBtn,
                                  {
                                    color: "error",
                                    variant: "tonal",
                                    class: "text-none",
                                    prependIcon: "mdi-file-pdf-box",
                                    loading: exporting.value === "pdf",
                                    disabled: listLoading.value || filteredRows.value.length === 0,
                                    onClick: () => handleDownload("pdf"),
                                  },
                                  { default: () => "PDF" }
                                ),
                              ],
                            }),
                          ],
                        }),

                        // Segment Tabs
                        h(
                          VTabs,
                          {
                            modelValue: segment.value,
                            "onUpdate:modelValue": (val) => (segment.value = val || "todos"),
                            class: "v-tabs-pill mb-3",
                            grow: true,
                          },
                          {
                            default: () =>
                              segmentOptions.map((opt) =>
                                h(VTab, { key: opt.key, value: opt.key, size: "small" }, { default: () => opt.label })
                              ),
                          }
                        ),

                        // 1st Place Highlight
                        !listLoading.value && winners.length > 0
                          ? h(
                              VAlert,
                              { color: "warning", variant: "tonal", icon: "tabler-trophy", density: "compact", class: "mb-3" },
                              {
                                default: () =>
                                  winners.length === 1
                                    ? `1° Puesto: ${winners[0].names} · DNI: ${winners[0].document_number || "-"}${selectedProgram.value?.id === null && winners[0].study_program ? ` · ${winners[0].study_program}` : ""} · Ciclo ${winners[0].cycle_name || "-"} · Promedio: ${Number(winners[0].semester_average).toFixed(2)}`
                                    : `Empate en 1° Puesto (${Number(winners[0].semester_average).toFixed(2)}): ${winners.map((w) => `${w.names} (${w.document_number || "-"})`).join(" / ")}`,
                              }
                            )
                          : null,

                        // Data Table or Skeleton
                        listLoading.value
                          ? h(VSkeletonLoader, { type: "table", class: "w-100" })
                          : filteredRows.value.length === 0
                            ? h(
                                VAlert,
                                { type: "info", variant: "tonal", class: "mt-2" },
                                {
                                  default: () =>
                                    "No se encontraron estudiantes con calificaciones para este semestre, programa y ciclo.",
                                }
                              )
                            : h(
                                VDataTable,
                                {
                                  items: filteredRows.value,
                                  headers: headers.value,
                                  itemsPerPage: 15,
                                  page: page.value,
                                  "onUpdate:page": (val) => (page.value = val),
                                },
                                {
                                  "item.order": ({ item }) =>
                                    item.order <= 3
                                      ? h(
                                          VChip,
                                          {
                                            size: "small",
                                            color: item.order === 1 ? "warning" : item.order === 2 ? "success" : "info",
                                            variant: item.order === 1 ? "flat" : "tonal",
                                          },
                                          { default: () => `${item.order}°` }
                                        )
                                      : h("span", { class: "font-weight-medium" }, String(item.order)),
                                  "item.semester_average": ({ item }) =>
                                    h(
                                      "span",
                                      { class: item.order === 1 ? "font-weight-bold text-primary" : "font-weight-semibold" },
                                      Number(item.semester_average).toFixed(2)
                                    ),
                                  "item.merit_label": ({ item }) =>
                                    h(
                                      VChip,
                                      {
                                        size: "x-small",
                                        color: meritChipColor(item.merit_label, item.order),
                                        variant: item.order === 1 ? "flat" : "tonal",
                                      },
                                      { default: () => item.merit_label }
                                    ),
                                }
                              ),
                      ]),
                    ])
                  : null,
              ],
            }),
        }),
      ]);
    };
  },
});

typeof routeBlock === "function" && routeBlock(ListOfMeritView);

export { ListOfMeritView as default };
