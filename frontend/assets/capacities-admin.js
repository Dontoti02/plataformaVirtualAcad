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
  av as VForm,
  c4 as VLabel,
  c5 as requiredValidator,
  R as VAvatar,
  bw as VProgressCircular,
  aA as confirmModal,
  aB as toast,
  aH as api,
} from "./index-8c561bc9.js";
import { _ as AppAutocomplete } from "./AppAutocomplete.vue_vue_type_script_setup_true_lang-9b45fbe9.js";
import { _ as AppSelect } from "./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";
import { _ as AppTextField } from "./AppTextField.vue_vue_type_script_setup_true_lang-939503b0.js";
import { _ as AppTextarea } from "./AppTextarea.vue_vue_type_script_setup_true_lang-569489d9.js";
import { _ as Modal } from "./Modal.vue_vue_type_script_setup_true_lang-f8a10ce7.js";
import { V as VAlert } from "./VAlert-48fed47d.js";
import { V as VChip } from "./VChip-14790242.js";
import { V as VCheckbox } from "./VCheckbox-c9a908e4.js";
import { V as VDivider } from "./VDivider-6ce12153.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { V as VSpacer } from "./VSpacer-5736ebc7.js";
import { V as VToolbar, a as VToolbarTitle } from "./VToolbar-d7796bdd.js";
import { V as VTooltip } from "./VTooltip-fbe42811.js";
import { D as VueDraggable } from "./vuedraggable.umd-8154c566.js";
import { a as capacityService } from "./EvaluationControlTable-19e57994.js";
import { F as fileApi } from "./ResourceItem.vue_vue_type_style_index_0_lang-c7d50560.js";
import { C as CHUNK_SIZE, c as createChunks, d as downloadBlobResponse } from "./file-utils-7ff42152.js";

const adminCapacityApi = {
  getFilters: () => api.get("/tenant/capacity/admin/filters"),
  getClassroomsByProgram: (payload) => api.post("/tenant/capacity/admin/classrooms", payload),
  ensureSyllabusGroup: (classroomId) => api.post(`/tenant/capacity/admin/syllabus/${classroomId}`),
  reviewSyllabus: (classroomId, payload) => api.post(`/tenant/capacity/admin/syllabus-review/${classroomId}`, payload),
  getSiblings: (classroomId) => api.get(`/tenant/capacity/admin/siblings/${classroomId}`),
  cloneCapacities: (payload) => api.post("/tenant/capacity/admin/clone", payload),
  syncSiblings: (classroomId) => api.post(`/tenant/capacity/admin/sync-siblings/${classroomId}`),
  previewFile: (uuid) => api.get(`/tenant/file/preview/${uuid}`),
};

const formatFileSize = (bytes) => {
  if (!bytes || Number.isNaN(Number(bytes))) return "";
  const kb = Number(bytes) / 1024;
  return kb >= 1024 ? `${(kb / 1024).toFixed(1)} MB` : `${Math.max(1, Math.round(kb))} KB`;
};

const fileExt = (file) => String(file?.metadata?.extension || "").toLowerCase();
const isPdfFile = (file) => fileExt(file) === "pdf";
const isDocxFile = (file) => fileExt(file) === "docx";
const isImageFile = (file) => ["png", "jpg", "jpeg", "webp", "gif"].includes(fileExt(file));
const isPreviewable = (file) => isPdfFile(file) || isImageFile(file) || isDocxFile(file);

const REVIEW_META = {
  missing: { label: "Sin sílabo", color: "default", icon: "tabler-file-off" },
  pending: { label: "Por validar", color: "info", icon: "tabler-clock-search" },
  verified: { label: "Sílabo validado", color: "success", icon: "tabler-circle-check" },
  observed: { label: "Sílabo observado", color: "error", icon: "tabler-alert-triangle" },
};
const getReviewMeta = (unit) => {
  const files = unit?.syllabus_files || [];
  if (files.length === 0) return REVIEW_META.missing;
  const status = unit?.syllabus_review?.status || "pending";
  return REVIEW_META[status] || REVIEW_META.pending;
};

const randomUid = (len = 16) => {
  const chars = "abcdefghijklmnopqrstuvwxyz0123456789";
  let out = "";
  for (let i = 0; i < len; i += 1) {
    out += chars[Math.floor(Math.random() * chars.length)];
  }
  return out;
};

const CapacityEditorModal = defineComponent({
  name: "AdminCapacityEditorModal",
  props: {
    show: { type: Boolean, default: false },
    capacity: { type: Object, default: null },
    loading: { type: Boolean, default: false },
    siblingCount: { type: Number, default: 1 },
  },
  emits: ["close", "save"],
  setup(props, { emit }) {
    const formRef = ref(null);
    const capacityName = ref("");
    const indicators = ref([]);
    const newIndicatorName = ref("");
    const editingIndicatorId = ref(null);
    const editingIndicatorName = ref("");
    const submitAttempted = ref(false);
    const syncSiblings = ref(false);

    const isEditing = computed(() => !!props.capacity);
    const isBusy = computed(() => props.loading);

    const hasDuplicateName = (candidate, exceptId = null) => {
      const normalized = candidate.trim().toLowerCase();
      return indicators.value.some(
        (item) => item.id !== exceptId && item.name.trim().toLowerCase() === normalized
      );
    };

    const isDuplicateNew = computed(
      () => !!newIndicatorName.value.trim() && hasDuplicateName(newIndicatorName.value)
    );
    const canAddNew = computed(
      () => !!newIndicatorName.value.trim() && !isDuplicateNew.value && !isBusy.value
    );
    const showEmptyIndicatorError = computed(
      () => submitAttempted.value && indicators.value.length === 0
    );

    const resetState = () => {
      capacityName.value = "";
      indicators.value = [];
      newIndicatorName.value = "";
      editingIndicatorId.value = null;
      editingIndicatorName.value = "";
      submitAttempted.value = false;
      syncSiblings.value = props.siblingCount > 1;
      formRef.value?.resetValidation?.();
    };

    watch(
      () => props.show,
      (visible) => {
        if (!visible) return;
        resetState();
        if (props.capacity) {
          capacityName.value = props.capacity.name || "";
          indicators.value = (props.capacity.indicators || []).map((ind) => ({
            id: ind.id,
            name: ind.name,
            grade_fields: (ind.grade_fields || []).map((gf, fIdx) => ({
              id: gf.id,
              label: gf.label || `Nota ${fIdx + 1}`,
            })),
          }));
        }
      }
    );

    const createDefaultGradeFields = () => [
      { id: null, label: "Nota 1" },
      { id: null, label: "Nota 2" },
      { id: null, label: "Nota 3" },
      { id: null, label: "Nota 4" },
    ];

    const addIndicator = () => {
      if (!canAddNew.value) return;
      indicators.value.push({
        id: -(Date.now() + indicators.value.length + 1),
        name: newIndicatorName.value.trim(),
        grade_fields: createDefaultGradeFields(),
      });
      newIndicatorName.value = "";
    };

    const setIndicatorFieldCount = (ind, count) => {
      const targetCount = Math.max(0, Math.min(20, Number(count) || 0));
      if (!Array.isArray(ind.grade_fields)) {
        ind.grade_fields = [];
      }
      if (ind.grade_fields.length > targetCount) {
        ind.grade_fields = ind.grade_fields.slice(0, targetCount);
      } else {
        while (ind.grade_fields.length < targetCount) {
          const nextNum = ind.grade_fields.length + 1;
          ind.grade_fields.push({
            id: -(Date.now() + Math.floor(Math.random() * 100000) + nextNum),
            label: `Nota ${nextNum}`,
          });
        }
      }
    };

    const addGradeField = (ind) => {
      if (!Array.isArray(ind.grade_fields)) {
        ind.grade_fields = [];
      }
      if (ind.grade_fields.length >= 20) {
        toast.warning("Máximo 20 campos de notas por indicador.");
        return;
      }
      const nextNum = ind.grade_fields.length + 1;
      ind.grade_fields.push({
        id: -(Date.now() + Math.floor(Math.random() * 100000) + nextNum),
        label: `Nota ${nextNum}`,
      });
    };

    const removeGradeField = (ind, fIdx) => {
      if (!Array.isArray(ind.grade_fields)) return;
      ind.grade_fields.splice(fIdx, 1);
    };

    const applyFieldCountToAll = (count) => {
      indicators.value.forEach((ind) => setIndicatorFieldCount(ind, count));
    };

    const startEditIndicator = (ind) => {
      editingIndicatorId.value = ind.id;
      editingIndicatorName.value = ind.name;
    };

    const cancelEditIndicator = () => {
      editingIndicatorId.value = null;
      editingIndicatorName.value = "";
    };

    const saveEditIndicator = (ind) => {
      const trimmed = editingIndicatorName.value.trim();
      if (!trimmed || trimmed === ind.name) {
        cancelEditIndicator();
        return;
      }
      if (hasDuplicateName(trimmed, ind.id)) {
        toast.error("Ese indicador ya existe en esta capacidad.");
        return;
      }
      ind.name = trimmed;
      cancelEditIndicator();
    };

    const removeIndicator = async (ind) => {
      if (ind.id > 0) {
        const ok = await confirmModal({
          title: "Quitar indicador",
          content: `¿Seguro que deseas quitar "${ind.name}"? Se eliminará al guardar la capacidad.`,
        });
        if (!ok) return;
      }
      indicators.value = indicators.value.filter((item) => item.id !== ind.id);
    };

    const handleSubmit = async () => {
      submitAttempted.value = true;
      const result = await formRef.value?.validate?.();
      if (result && !result.valid) return;
      if (indicators.value.length === 0) return;

      for (const item of indicators.value) {
        const fields = item.grade_fields || [];
        const seen = new Set();
        for (let fIdx = 0; fIdx < fields.length; fIdx += 1) {
          const lbl = String(fields[fIdx].label || "").trim();
          if (!lbl) {
            toast.error(`Ingresa el nombre del campo ${fIdx + 1} en "${item.name}".`);
            return;
          }
          const key = lbl.toLowerCase();
          if (seen.has(key)) {
            toast.error(`Campo de nota duplicado ("${lbl}") en "${item.name}".`);
            return;
          }
          seen.add(key);
        }
      }

      emit("save", {
        name: capacityName.value.trim(),
        sync_siblings: props.siblingCount > 1 ? syncSiblings.value : false,
        indicators: indicators.value.map((item, idx) => ({
          id: item.id > 0 ? item.id : undefined,
          name: item.name,
          order: idx + 1,
          grade_fields: (item.grade_fields || []).map((gf, fIdx) => ({
            id: gf.id > 0 ? gf.id : undefined,
            label: String(gf.label || "").trim() || `Nota ${fIdx + 1}`,
            order: fIdx + 1,
          })),
        })),
      });
    };

    return () =>
      h(
        Modal,
        {
          visible: props.show,
          isPersistent: true,
          isScrollable: true,
          width: "760px",
          onClose: () => !isBusy.value && emit("close"),
        },
        {
          default: () =>
            h(VCard, null, {
              default: () => [
                h(VToolbar, { flat: true }, {
                  default: () => [
                    h(
                      VToolbarTitle,
                      { class: "d-flex align-center gap-2" },
                      {
                        default: () => [
                          h(VIcon, { icon: "tabler-target-arrow", color: "primary", size: 22 }),
                          h("span", null, isEditing.value ? "Editar capacidad" : "Nueva capacidad"),
                        ],
                      }
                    ),
                    h(VSpacer),
                    h(
                      VBtn,
                      {
                        icon: true,
                        variant: "text",
                        disabled: isBusy.value,
                        onClick: () => emit("close"),
                      },
                      { default: () => h(VIcon, { icon: "tabler-x" }) }
                    ),
                  ],
                }),
                h(VDivider),
                h(VCardText, { class: "pa-6" }, {
                  default: () => [
                    h(
                      VForm,
                      {
                        ref: formRef,
                        onSubmit: (e) => {
                          e.preventDefault();
                          handleSubmit();
                        },
                      },
                      {
                        default: () =>
                          h(AppTextarea, {
                            modelValue: capacityName.value,
                            "onUpdate:modelValue": (val) => {
                              capacityName.value = val;
                            },
                            label: "Nombre de la capacidad",
                            placeholder:
                              "Ej. CE1.C1 Formular planes de negocio identificando procesos y metodología...",
                            rows: 2,
                            autoGrow: true,
                            rules: [requiredValidator],
                            disabled: isBusy.value,
                          }),
                      }
                    ),
                    h("div", { class: "d-flex align-center justify-space-between mt-6 mb-2" }, [
                      h(VLabel, {
                        class: "text-body-2 font-weight-medium text-high-emphasis",
                        text: "Indicadores de logro",
                      }),
                      indicators.value.length > 0
                        ? h(
                            VChip,
                            { size: "x-small", variant: "tonal", color: "primary" },
                            { default: () => String(indicators.value.length) }
                          )
                        : null,
                    ]),
                    h("div", { class: "d-flex align-start gap-2 mb-3" }, [
                      h(AppTextField, {
                        modelValue: newIndicatorName.value,
                        "onUpdate:modelValue": (val) => {
                          newIndicatorName.value = val;
                        },
                        placeholder: "Escribe un indicador según el sílabo y presiona Enter",
                        errorMessages: isDuplicateNew.value ? "Ese indicador ya existe" : undefined,
                        disabled: isBusy.value,
                        onKeyup: (e) => {
                          if (e.key === "Enter") addIndicator();
                        },
                      }),
                      h(
                        VBtn,
                        {
                          variant: "tonal",
                          color: "primary",
                          class: "text-none flex-shrink-0",
                          prependIcon: "tabler-plus",
                          disabled: !canAddNew.value,
                          onClick: addIndicator,
                        },
                        { default: () => "Agregar" }
                      ),
                    ]),
                    indicators.value.length > 0
                      ? [
                          h("div", { class: "d-flex flex-wrap align-center justify-space-between gap-2 mb-2 px-1" }, [
                            h("span", { class: "text-caption text-medium-emphasis" }, "Campos de notas para todos los indicadores:"),
                            h("div", { class: "d-flex flex-wrap gap-1" }, [
                              ...[0, 1, 2, 3, 4].map((cnt) =>
                                h(
                                  VBtn,
                                  {
                                    key: cnt,
                                    size: "x-small",
                                    variant: "tonal",
                                    color: cnt === 0 ? "secondary" : "primary",
                                    class: "text-none",
                                    disabled: isBusy.value,
                                    onClick: () => applyFieldCountToAll(cnt),
                                  },
                                  { default: () => (cnt === 0 ? "Sin campos" : `${cnt} nota${cnt > 1 ? "s" : ""}`) }
                                )
                              ),
                            ]),
                          ]),
                          h(
                            VueDraggable,
                            {
                              modelValue: indicators.value,
                              "onUpdate:modelValue": (val) => {
                                indicators.value = val;
                              },
                              itemKey: "id",
                              handle: ".cap-admin-ind-handle",
                              animation: 150,
                              disabled: isBusy.value,
                              class: "cap-admin-ind-list",
                            },
                            {
                              item: ({ element: ind, index: idx }) => [
                                h("div", { key: ind.id, class: "cap-admin-ind-row px-3 py-2" }, [
                                  h("div", { class: "d-flex align-center gap-2" }, [
                                    h(VIcon, {
                                      icon: "tabler-grip-vertical",
                                      size: 16,
                                      class: "cap-admin-ind-handle text-disabled flex-shrink-0",
                                    }),
                                    h(
                                      VChip,
                                      { size: "x-small", variant: "tonal", color: "primary", label: true, class: "flex-shrink-0" },
                                      { default: () => `I${idx + 1}` }
                                    ),
                                    h("div", { class: "flex-grow-1 min-width-0" }, [
                                      editingIndicatorId.value === ind.id
                                        ? h("div", { class: "d-flex align-center gap-1" }, [
                                            h(AppTextField, {
                                              modelValue: editingIndicatorName.value,
                                              "onUpdate:modelValue": (val) => {
                                                editingIndicatorName.value = val;
                                              },
                                              density: "compact",
                                              autofocus: true,
                                              hideDetails: true,
                                              disabled: isBusy.value,
                                              onKeyup: (e) => {
                                                if (e.key === "Enter") saveEditIndicator(ind);
                                                if (e.key === "Escape") cancelEditIndicator();
                                              },
                                            }),
                                            h(VBtn, {
                                              icon: "tabler-check",
                                              variant: "text",
                                              density: "compact",
                                              size: "small",
                                              color: "success",
                                              disabled: isBusy.value,
                                              onClick: () => saveEditIndicator(ind),
                                            }),
                                            h(VBtn, {
                                              icon: "tabler-x",
                                              variant: "text",
                                              density: "compact",
                                              size: "small",
                                              disabled: isBusy.value,
                                              onClick: cancelEditIndicator,
                                            }),
                                          ])
                                        : h("span", { class: "text-body-2 cap-admin-unit-title" }, ind.name),
                                    ]),
                                    editingIndicatorId.value !== ind.id
                                      ? h("div", { class: "d-flex flex-shrink-0" }, [
                                          h(VBtn, {
                                            icon: "tabler-edit",
                                            variant: "text",
                                            density: "compact",
                                            size: "small",
                                            color: "primary",
                                            disabled: isBusy.value,
                                            onClick: () => startEditIndicator(ind),
                                          }),
                                          h(VBtn, {
                                            icon: "tabler-trash",
                                            variant: "text",
                                            density: "compact",
                                            size: "small",
                                            color: "error",
                                            disabled: isBusy.value,
                                            onClick: () => removeIndicator(ind),
                                          }),
                                        ])
                                      : null,
                                  ]),
                                  h("div", { class: "ms-6 mt-2 pt-2", style: "border-top: 1px dashed rgba(var(--v-border-color), 0.3)" }, [
                                    h("div", { class: "d-flex flex-wrap align-center justify-space-between gap-2 mb-1" }, [
                                      h("span", { class: "text-caption font-weight-medium text-medium-emphasis" }, [
                                        "Campos de notas directas (",
                                        h("strong", null, String((ind.grade_fields || []).length)),
                                        ")",
                                      ]),
                                      h("div", { class: "d-flex flex-wrap align-center gap-1" }, [
                                        ...[0, 1, 2, 3, 4].map((cnt) =>
                                          h(
                                            VBtn,
                                            {
                                              key: cnt,
                                              size: "x-small",
                                              variant: (ind.grade_fields || []).length === cnt ? "flat" : "text",
                                              color: (ind.grade_fields || []).length === cnt ? "primary" : "secondary",
                                              disabled: isBusy.value,
                                              onClick: () => setIndicatorFieldCount(ind, cnt),
                                            },
                                            { default: () => String(cnt) }
                                          )
                                        ),
                                        h(
                                          VBtn,
                                          {
                                            size: "x-small",
                                            variant: "tonal",
                                            color: "primary",
                                            prependIcon: "tabler-plus",
                                            class: "text-none",
                                            disabled: isBusy.value,
                                            onClick: () => addGradeField(ind),
                                          },
                                          { default: () => "Campo" }
                                        ),
                                      ]),
                                    ]),
                                    (ind.grade_fields || []).length > 0
                                      ? h("div", { class: "d-flex flex-wrap align-center gap-2 mt-1" }, (ind.grade_fields || []).map((gf, fIdx) =>
                                          h("div", { key: gf.id, class: "d-flex align-center gap-1" }, [
                                            h(AppTextField, {
                                              modelValue: gf.label,
                                              "onUpdate:modelValue": (val) => {
                                                gf.label = val;
                                              },
                                              density: "compact",
                                              hideDetails: true,
                                              placeholder: `Nota ${fIdx + 1}`,
                                              style: "width: 118px",
                                              disabled: isBusy.value,
                                            }),
                                            h(VBtn, {
                                              icon: "tabler-x",
                                              size: "x-small",
                                              variant: "text",
                                              color: "error",
                                              density: "compact",
                                              disabled: isBusy.value,
                                              onClick: () => removeGradeField(ind, fIdx),
                                            }),
                                          ])
                                        ))
                                      : h("div", { class: "text-caption text-disabled" }, "Sin campos directos: se evaluará por tareas/evaluaciones (puedes habilitar campos si el docente calificará aquí)."),
                                  ]),
                                ]),
                              ],
                            }
                          ),
                        ]
                      : h(
                          "div",
                          {
                            class: [
                              "cap-admin-ind-empty d-flex flex-column align-center py-6 px-4 text-center",
                              showEmptyIndicatorError.value ? "cap-admin-ind-empty--error" : "",
                            ],
                          },
                          [
                            h(VIcon, {
                              icon: "tabler-list-details",
                              size: 24,
                              class: [
                                "mb-2",
                                showEmptyIndicatorError.value ? "text-error" : "text-medium-emphasis",
                              ],
                            }),
                            h(
                              "span",
                              {
                                class: [
                                  "text-caption",
                                  showEmptyIndicatorError.value ? "text-error" : "text-medium-emphasis",
                                ],
                              },
                              showEmptyIndicatorError.value
                                ? "Agrega al menos un indicador para poder guardar la capacidad."
                                : "Sin indicadores aún. Agrega al menos uno según el sílabo."
                            ),
                          ]
                        ),
                    props.siblingCount > 1
                      ? h(VCheckbox, {
                          modelValue: syncSiblings.value,
                          "onUpdate:modelValue": (val) => (syncSiblings.value = !!val),
                          label: `Sincronizar también en las otras secciones/turnos abiertos (${props.siblingCount - 1}) sin tareas ni notas`,
                          class: "mt-4",
                          density: "compact",
                          hideDetails: true,
                          disabled: isBusy.value,
                        })
                      : null,
                  ],
                }),
                h(VDivider),
                h(VCardActions, { class: "px-6 py-4" }, {
                  default: () => [
                    h(VSpacer),
                    h(
                      VBtn,
                      {
                        variant: "outlined",
                        color: "primary",
                        class: "px-4 text-none",
                        disabled: isBusy.value,
                        onClick: () => emit("close"),
                      },
                      { default: () => "Cancelar" }
                    ),
                    h(
                      VBtn,
                      {
                        variant: "flat",
                        color: "primary",
                        class: "px-4 text-none",
                        loading: props.loading,
                        disabled: isBusy.value,
                        onClick: handleSubmit,
                      },
                      { default: () => (isEditing.value ? "Guardar cambios" : "Crear capacidad") }
                    ),
                  ],
                }),
              ],
            }),
        }
      );
  },
});

const AdminCapacitiesManagement = defineComponent({
  name: "AdminCapacitiesManagement",
  setup() {
    const filtersLoading = ref(true);
    const listLoading = ref(false);
    const detailLoading = ref(false);
    const saving = ref(false);

    const periods = ref([]);
    const studyPrograms = ref([]);
    const selectedPeriodId = ref(null);
    const selectedProgramId = ref(null);
    const selectedCycleId = ref(null);
    const searchQuery = ref("");
    const statusFilter = ref("all");

    const STATUS_FILTERS = [
      { id: "all", title: "Todos los estados" },
      { id: "ready_to_assign", title: "Con sílabo y sin capacidades" },
      { id: "pending_review", title: "Sílabo por validar" },
      { id: "verified_syllabus", title: "Sílabo validado" },
      { id: "observed_syllabus", title: "Sílabo observado" },
      { id: "no_syllabus", title: "Sin sílabo" },
      { id: "pending_caps", title: "Sin capacidades asignadas" },
      { id: "configured", title: "Capacidades asignadas" },
    ];

    const periodMeta = ref(null);
    const availableCycles = ref([]);
    const classrooms = ref([]);
    const selectedClassroomId = ref(null);
    const capacities = ref([]);

    const capacityModalOpen = ref(false);
    const editingCapacity = ref(null);

    const syllabusUploading = ref(false);
    const syllabusUploadProgress = ref(0);
    const syllabusInputRef = ref(null);

    const previewModalOpen = ref(false);
    const previewFile = ref(null);
    const previewBlobUrl = ref(null);
    const previewHtmlContent = ref(null);
    const previewLoading = ref(false);

    const reviewSaving = ref(false);
    const observeModalOpen = ref(false);
    const observationText = ref("");

    const cloneModalOpen = ref(false);
    const cloneLoading = ref(false);
    const cloneSubmitting = ref(false);
    const cloneMode = ref("push");
    const cloneData = ref({ targets: [], sources: [] });
    const selectedTargetIds = ref([]);
    const replaceUnusedPush = ref(false);
    const selectedSourceId = ref(null);
    const replaceUnusedImport = ref(false);

    let classroomsSeq = 0;
    let detailSeq = 0;

    const periodItems = computed(() =>
      periods.value.map((p) => ({
        id: p.id,
        title: `${p.name} ${p.status === "SIN TERMINO" ? "(En curso)" : "(Finalizado)"}`,
      }))
    );

    const selectedClassroom = computed(
      () => classrooms.value.find((c) => c.classroom_id === selectedClassroomId.value) || null
    );

    const filteredClassrooms = computed(() => {
      const q = searchQuery.value.trim().toLowerCase();
      return classrooms.value.filter((item) => {
        if (selectedCycleId.value && item.cycle_id !== selectedCycleId.value) return false;
        const hasSyl = (item.syllabus_files || []).length > 0;
        const revStatus = item.syllabus_review?.status || (hasSyl ? "pending" : "missing");
        if (statusFilter.value === "ready_to_assign" && !(hasSyl && item.capacities_count === 0)) return false;
        if (statusFilter.value === "pending_review" && revStatus !== "pending") return false;
        if (statusFilter.value === "verified_syllabus" && revStatus !== "verified") return false;
        if (statusFilter.value === "observed_syllabus" && revStatus !== "observed") return false;
        if (statusFilter.value === "no_syllabus" && hasSyl) return false;
        if (statusFilter.value === "pending_caps" && item.capacities_count > 0) return false;
        if (statusFilter.value === "configured" && item.capacities_count === 0) return false;
        if (!q) return true;
        const haystack = [item.course, item.teacher_name, item.cycle, item.section, item.shift]
          .filter(Boolean)
          .join(" ")
          .toLowerCase();
        return haystack.includes(q);
      });
    });

    const stats = computed(() => {
      const total = classrooms.value.length;
      const configured = classrooms.value.filter((c) => c.capacities_count > 0).length;
      const withSyllabus = classrooms.value.filter((c) => (c.syllabus_files || []).length > 0).length;
      const pendingReview = classrooms.value.filter((c) => (c.syllabus_files || []).length > 0 && (c.syllabus_review?.status || "pending") === "pending").length;
      const verifiedSyllabus = classrooms.value.filter((c) => (c.syllabus_files || []).length > 0 && c.syllabus_review?.status === "verified").length;
      return {
        total,
        configured,
        pending: Math.max(0, total - configured),
        withSyllabus,
        pendingReview,
        verifiedSyllabus,
      };
    });

    const syncClassroomCounts = (classroomId) => {
      const target = classrooms.value.find((c) => c.classroom_id === classroomId);
      if (!target) return;
      target.capacities_count = capacities.value.length;
      target.indicators_count = capacities.value.reduce(
        (acc, cap) => acc + ((cap.indicators && cap.indicators.length) || 0),
        0
      );
    };

    const loadCapacities = async (classroomId) => {
      if (!classroomId) {
        capacities.value = [];
        return;
      }
      const seq = ++detailSeq;
      detailLoading.value = true;
      try {
        const res = await capacityService.getCapacityList(classroomId);
        if (seq !== detailSeq) return;
        capacities.value = Array.isArray(res.data) ? res.data : [];
        syncClassroomCounts(classroomId);
      } catch (err) {
        if (seq !== detailSeq) return;
        capacities.value = [];
        toast.error(err);
      } finally {
        if (seq === detailSeq) detailLoading.value = false;
      }
    };

    const loadClassrooms = async (preserveSelection = false) => {
      if (!selectedProgramId.value || !selectedPeriodId.value) {
        classrooms.value = [];
        selectedClassroomId.value = null;
        return;
      }
      const seq = ++classroomsSeq;
      listLoading.value = true;
      try {
        const res = await adminCapacityApi.getClassroomsByProgram({
          period_id: selectedPeriodId.value,
          study_program_id: selectedProgramId.value,
        });
        if (seq !== classroomsSeq) return;
        const data = res.data || {};
        periodMeta.value = data.period || null;
        availableCycles.value = data.cycles || [];
        classrooms.value = data.classrooms || [];

        const stillExists =
          preserveSelection &&
          classrooms.value.some((c) => c.classroom_id === selectedClassroomId.value);
        if (stillExists) {
          await loadCapacities(selectedClassroomId.value);
        } else {
          selectedClassroomId.value = classrooms.value[0]?.classroom_id || null;
          if (!selectedClassroomId.value) capacities.value = [];
        }
      } catch (err) {
        if (seq !== classroomsSeq) return;
        classrooms.value = [];
        selectedClassroomId.value = null;
        toast.error(err);
      } finally {
        if (seq === classroomsSeq) listLoading.value = false;
      }
    };

    const loadInitialFilters = async () => {
      filtersLoading.value = true;
      try {
        const res = await adminCapacityApi.getFilters();
        const data = res.data || {};
        periods.value = data.periods || [];
        studyPrograms.value = data.study_programs || [];
        selectedPeriodId.value = data.current_period_id || periods.value[0]?.id || null;
        selectedProgramId.value = studyPrograms.value[0]?.id || null;
        if (selectedPeriodId.value && selectedProgramId.value) {
          await loadClassrooms(false);
        }
      } catch (err) {
        toast.error(err);
      } finally {
        filtersLoading.value = false;
      }
    };

    onMounted(() => {
      loadInitialFilters();
    });

    watch([selectedPeriodId, selectedProgramId], () => {
      if (filtersLoading.value) return;
      selectedCycleId.value = null;
      statusFilter.value = "all";
      loadClassrooms(false);
    });

    watch(selectedClassroomId, (cid) => {
      capacities.value = [];
      if (cid) loadCapacities(cid);
    });

    const openCreateModal = () => {
      if (!selectedClassroom.value || selectedClassroom.value.period_closed) return;
      editingCapacity.value = null;
      capacityModalOpen.value = true;
    };

    const openEditModal = (cap) => {
      if (!selectedClassroom.value || selectedClassroom.value.period_closed) return;
      editingCapacity.value = cap;
      capacityModalOpen.value = true;
    };

    const handleSaveCapacity = async (payload) => {
      const cid = selectedClassroomId.value;
      if (!cid) return;
      saving.value = true;
      try {
        const body = {
          classroom_id: cid,
          name: payload.name,
          indicators: payload.indicators,
          sync_siblings: !!payload.sync_siblings,
        };
        if (editingCapacity.value) {
          await capacityService.updateCapacityWithIndicators(editingCapacity.value.id, body);
          toast.success(payload.sync_siblings ? "Capacidad actualizada y sincronizada en secciones abiertas." : "Capacidad e indicadores actualizados.");
        } else {
          await capacityService.createCapacityWithIndicators(body);
          toast.success(payload.sync_siblings ? "Capacidad creada y sincronizada en secciones abiertas." : "Capacidad e indicadores creados.");
        }
        capacityModalOpen.value = false;
        if (payload.sync_siblings) {
          await loadClassrooms(true);
        } else {
          await loadCapacities(cid);
        }
      } catch (err) {
        toast.error(err);
      } finally {
        saving.value = false;
      }
    };

    const handleSyncSiblingsQuick = async () => {
      const unit = selectedClassroom.value;
      if (!unit || unit.period_closed || capacities.value.length === 0) return;
      saving.value = true;
      try {
        const res = await adminCapacityApi.syncSiblings(unit.classroom_id);
        const applied = res.data?.applied?.length || 0;
        const skipped = res.data?.skipped?.length || 0;
        toast.success(
          applied > 0
            ? `Sincronizado en ${applied} sección(es).${skipped > 0 ? ` ${skipped} omitida(s) por tener notas/tareas.` : ""}`
            : (skipped > 0 ? `${skipped} sección(es) ya tienen tareas o notas registradas.` : "No hay otras secciones abiertas.")
        );
        await loadClassrooms(true);
      } catch (err) {
        toast.error(err);
      } finally {
        saving.value = false;
      }
    };

    const handleDeleteCapacity = async (cap) => {
      if (selectedClassroom.value?.period_closed) return;
      const ok = await confirmModal({
        title: "Eliminar capacidad",
        content: `¿Seguro que deseas eliminar "${cap.name}" y sus indicadores? Esta acción no se puede deshacer.`,
      });
      if (!ok) return;
      saving.value = true;
      try {
        await capacityService.deleteCapacity(cap.id);
        toast.success("Capacidad eliminada.");
        await loadCapacities(selectedClassroomId.value);
      } catch (err) {
        toast.error(err);
      } finally {
        saving.value = false;
      }
    };

    const handleSortCapacities = async (evt) => {
      const { oldIndex, newIndex } = evt;
      if (oldIndex === undefined || newIndex === undefined || oldIndex === newIndex) return;
      const moved = capacities.value[newIndex];
      if (!moved) return;
      saving.value = true;
      try {
        await capacityService.sortCapacity(moved.id, newIndex + 1);
      } catch (err) {
        toast.error(err);
        await loadCapacities(selectedClassroomId.value);
      } finally {
        saving.value = false;
      }
    };

    const closePreviewModal = () => {
      previewModalOpen.value = false;
      previewFile.value = null;
      previewHtmlContent.value = null;
      if (previewBlobUrl.value) {
        URL.revokeObjectURL(previewBlobUrl.value);
        previewBlobUrl.value = null;
      }
    };

    const openFilePreview = async (file) => {
      previewFile.value = file;
      previewModalOpen.value = true;
      previewLoading.value = true;
      previewHtmlContent.value = null;
      if (previewBlobUrl.value) {
        URL.revokeObjectURL(previewBlobUrl.value);
        previewBlobUrl.value = null;
      }
      try {
        if (isDocxFile(file)) {
          const res = await adminCapacityApi.previewFile(file.uuid);
          if (res.data?.kind === "html") {
            previewHtmlContent.value = res.data.html;
          } else {
            toast.info("Este archivo se abrirá mediante descarga.");
            closePreviewModal();
          }
        } else {
          const res = await fileApi.downloadFile(file.uuid);
          const headerType = res.headers?.["content-type"];
          const mime = isPdfFile(file) ? "application/pdf" : headerType || "application/octet-stream";
          const blob = new Blob([res.data], { type: mime });
          previewBlobUrl.value = URL.createObjectURL(blob);
        }
      } catch (err) {
        toast.error(err);
        closePreviewModal();
      } finally {
        previewLoading.value = false;
      }
    };

    const submitSyllabusReview = async (status, observation = "") => {
      const unit = selectedClassroom.value;
      if (!unit) return;
      reviewSaving.value = true;
      try {
        const res = await adminCapacityApi.reviewSyllabus(unit.classroom_id, {
          status,
          observation: status === "observed" ? observation.trim() : null,
        });
        unit.syllabus_review = res.data;
        if (status === "observed") {
          observeModalOpen.value = false;
          observationText.value = "";
          toast.warning("Sílabo marcado como observado para que el docente lo corrija.");
        } else if (status === "verified") {
          toast.success("Sílabo validado correctamente.");
        } else {
          toast.info("Estado del sílabo restablecido a por validar.");
        }
      } catch (err) {
        toast.error(err);
      } finally {
        reviewSaving.value = false;
      }
    };

    const openObserveModal = () => {
      observationText.value = selectedClassroom.value?.syllabus_review?.observation || "";
      observeModalOpen.value = true;
    };

    const downloadFile = async (file) => {
      try {
        const res = await fileApi.downloadFile(file.uuid);
        downloadBlobResponse(res);
      } catch (err) {
        toast.error(err);
      }
    };

    const triggerSyllabusUpload = () => {
      if (!selectedClassroom.value || selectedClassroom.value.period_closed) return;
      syllabusInputRef.value?.click?.();
    };

    const handleSyllabusFileChange = async (event) => {
      const rawFile = event?.target?.files?.[0];
      if (event?.target) event.target.value = "";
      const targetUnit = selectedClassroom.value;
      if (!rawFile || !targetUnit || targetUnit.period_closed) return;

      syllabusUploading.value = true;
      syllabusUploadProgress.value = 0;
      try {
        let groupId = targetUnit.syllabus_content_group_id;
        if (!groupId) {
          const ensured = await adminCapacityApi.ensureSyllabusGroup(targetUnit.classroom_id);
          groupId = ensured.data.id;
          targetUnit.syllabus_content_group_id = groupId;
          targetUnit.syllabus_files = ensured.data.files || [];
        }

        const chunks = createChunks(rawFile, CHUNK_SIZE);
        const chunkUid = randomUid(16);
        let updatedFiles = null;
        for (let idx = 0; idx < chunks.length; idx += 1) {
          const res = await fileApi.uploadFile({
            model: "content_group",
            model_id: groupId,
            chunk: chunks[idx],
            chunk_uid: chunkUid,
            chunk_number: idx + 1,
            chunk_total: chunks.length,
            chunk_name: rawFile.name,
          });
          syllabusUploadProgress.value = Math.round(((idx + 1) / chunks.length) * 100);
          if (Array.isArray(res.data)) {
            updatedFiles = res.data;
          }
        }

        if (updatedFiles) {
          targetUnit.syllabus_files = updatedFiles;
        } else {
          const refreshed = await adminCapacityApi.ensureSyllabusGroup(targetUnit.classroom_id);
          targetUnit.syllabus_files = refreshed.data.files || [];
        }
        targetUnit.syllabus_review = {
          status: "pending",
          observation: null,
          reviewer_name: null,
          reviewed_at: null,
        };
        toast.success(`Sílabo "${rawFile.name}" subido correctamente.`);
      } catch (err) {
        toast.error(err);
      } finally {
        syllabusUploading.value = false;
        syllabusUploadProgress.value = 0;
      }
    };

    const removeSyllabusFile = async (file) => {
      const targetUnit = selectedClassroom.value;
      if (!targetUnit || targetUnit.period_closed) return;
      const name = file.metadata?.originalName || "este archivo";
      const ok = await confirmModal({
        title: "Eliminar archivo del sílabo",
        content: `¿Seguro que deseas eliminar "${name}"?`,
      });
      if (!ok) return;

      try {
        await fileApi.deleteFile("content_group", file.id);
        targetUnit.syllabus_files = (targetUnit.syllabus_files || []).filter((f) => f.id !== file.id);
        targetUnit.syllabus_review = {
          status: targetUnit.syllabus_files.length > 0 ? "pending" : "missing",
          observation: null,
          reviewer_name: null,
          reviewed_at: null,
        };
        toast.success("Archivo del sílabo eliminado.");
      } catch (err) {
        toast.error(err);
      }
    };

    const openCloneModal = async (defaultMode = "push") => {
      const cid = selectedClassroomId.value;
      if (!cid) return;
      cloneMode.value = defaultMode;
      cloneModalOpen.value = true;
      cloneLoading.value = true;
      selectedTargetIds.value = [];
      replaceUnusedPush.value = false;
      selectedSourceId.value = null;
      replaceUnusedImport.value = false;
      try {
        const res = await adminCapacityApi.getSiblings(cid);
        cloneData.value = res.data || { targets: [], sources: [] };
        if (defaultMode === "push" && cloneData.value.targets.length === 0 && cloneData.value.sources.length > 0) {
          cloneMode.value = "import";
        }
        selectedTargetIds.value = (cloneData.value.targets || [])
          .filter((t) => t.capacities_count === 0)
          .map((t) => t.classroom_id);
        selectedSourceId.value = cloneData.value.sources?.[0]?.classroom_id || null;
      } catch (err) {
        toast.error(err);
        cloneModalOpen.value = false;
      } finally {
        cloneLoading.value = false;
      }
    };

    const executeClone = async () => {
      const cid = selectedClassroomId.value;
      if (!cid) return;
      cloneSubmitting.value = true;
      try {
        if (cloneMode.value === "push") {
          const res = await adminCapacityApi.cloneCapacities({
            source_classroom_id: cid,
            target_classroom_ids: selectedTargetIds.value,
            replace_unused: replaceUnusedPush.value,
          });
          const appliedCount = res.data?.applied?.length || 0;
          const skippedCount = res.data?.skipped?.length || 0;
          toast.success(
            skippedCount > 0
              ? `Copiado a ${appliedCount} sección(es). ${skippedCount} omitida(s).`
              : `Capacidades copiadas a ${appliedCount} sección(es).`
          );
        } else {
          await adminCapacityApi.cloneCapacities({
            source_classroom_id: selectedSourceId.value,
            target_classroom_ids: [cid],
            replace_unused: replaceUnusedImport.value,
          });
          toast.success("Capacidades importadas correctamente.");
        }
        cloneModalOpen.value = false;
        await loadClassrooms(true);
      } catch (err) {
        toast.error(err);
      } finally {
        cloneSubmitting.value = false;
      }
    };

    const renderUnitList = () => {
      if (filtersLoading.value || listLoading.value) {
        return h(VSkeletonLoader, { type: "list-item-three-line@5" });
      }
      if (filteredClassrooms.value.length === 0) {
        return h(
          VCard,
          { variant: "outlined", class: "pa-6 text-center" },
          {
            default: () => [
              h(VIcon, { icon: "tabler-book-off", size: 32, class: "text-disabled mb-2" }),
              h("p", { class: "text-body-2 text-medium-emphasis mb-0" }, "No hay unidades didácticas con estos filtros."),
            ],
          }
        );
      }
      return h(
        "div",
        { class: "cap-admin-unit-list d-flex flex-column gap-2" },
        filteredClassrooms.value.map((unit) => {
          const isSelected = unit.classroom_id === selectedClassroomId.value;
          const configured = unit.capacities_count > 0;
          const revMeta = getReviewMeta(unit);
          return h(
            "div",
            {
              key: unit.classroom_id,
              class: [
                "cap-admin-unit-card",
                isSelected ? "cap-admin-unit-card--active" : "",
              ],
              onClick: () => {
                selectedClassroomId.value = unit.classroom_id;
              },
            },
            [
              h("div", { class: "d-flex justify-space-between align-start gap-2 mb-1" }, [
                h("span", { class: "text-body-2 font-weight-semibold text-high-emphasis cap-admin-unit-title" }, unit.course),
                h(
                  VChip,
                  { size: "x-small", variant: "tonal", color: "secondary", class: "flex-shrink-0" },
                  { default: () => `Ciclo ${unit.cycle}` }
                ),
              ]),
              h(
                "div",
                { class: "text-caption text-medium-emphasis mb-2" },
                `${unit.shift} · Sección ${unit.section}${unit.teacher_name ? ` · ${unit.teacher_name}` : " · Sin docente"}`
              ),
              h("div", { class: "d-flex flex-wrap align-center gap-1" }, [
                h(
                  VChip,
                  {
                    size: "x-small",
                    variant: "tonal",
                    color: configured ? "success" : "warning",
                    prependIcon: configured ? "tabler-check" : "tabler-alert-circle",
                  },
                  {
                    default: () =>
                      configured
                        ? `Asignado: ${unit.capacities_count} cap. · ${unit.indicators_count} ind.`
                        : "Sin capacidades",
                  }
                ),
                h(
                  VChip,
                  {
                    size: "x-small",
                    variant: "tonal",
                    color: revMeta.color,
                    prependIcon: revMeta.icon,
                  },
                  { default: () => revMeta.label }
                ),
              ]),
            ]
          );
        })
      );
    };

    const renderSyllabusBox = (unit) => {
      const files = unit.syllabus_files || [];
      const rev = unit.syllabus_review || { status: files.length > 0 ? "pending" : "missing" };
      const revMeta = getReviewMeta(unit);
      return h("div", { class: "cap-admin-syllabus-box pa-3 mt-4" }, [
        h("div", { class: "d-flex flex-wrap align-center justify-space-between gap-2 mb-2" }, [
          h("div", { class: "d-flex flex-wrap align-center gap-2" }, [
            h(VIcon, { icon: "tabler-book", color: "primary", size: 20 }),
            h("span", { class: "text-subtitle-2 font-weight-semibold" }, "Sílabo de la unidad didáctica"),
            h(
              VChip,
              { size: "x-small", variant: "tonal", color: revMeta.color, prependIcon: revMeta.icon },
              { default: () => revMeta.label }
            ),
          ]),
          h("div", { class: "d-flex flex-wrap align-center gap-2" }, [
            files.length > 0 && rev.status !== "verified"
              ? h(
                  VBtn,
                  {
                    size: "small",
                    variant: "flat",
                    color: "success",
                    class: "text-none",
                    prependIcon: "tabler-circle-check",
                    loading: reviewSaving.value,
                    onClick: () => submitSyllabusReview("verified"),
                  },
                  { default: () => "Validar sílabo" }
                )
              : null,
            files.length > 0
              ? h(
                  VBtn,
                  {
                    size: "small",
                    variant: rev.status === "observed" ? "flat" : "tonal",
                    color: "warning",
                    class: "text-none",
                    prependIcon: "tabler-alert-triangle",
                    disabled: reviewSaving.value,
                    onClick: openObserveModal,
                  },
                  { default: () => (rev.status === "observed" ? "Editar observación" : "Observar sílabo") }
                )
              : null,
            !unit.period_closed
              ? h(
                  VBtn,
                  {
                    size: "small",
                    variant: "tonal",
                    color: "primary",
                    class: "text-none",
                    prependIcon: "tabler-upload",
                    loading: syllabusUploading.value,
                    onClick: triggerSyllabusUpload,
                  },
                  {
                    default: () =>
                      syllabusUploading.value
                        ? `Subiendo ${syllabusUploadProgress.value}%`
                        : files.length > 0
                          ? "Agregar archivo"
                          : "Subir sílabo",
                  }
                )
              : null,
          ]),
        ]),
        files.length > 0 && rev.status === "observed" && rev.observation
          ? h(
              VAlert,
              { type: "warning", variant: "tonal", density: "compact", class: "mb-3" },
              { default: () => `Observación registrada: ${rev.observation}` }
            )
          : files.length > 0 && rev.status === "verified" && rev.reviewer_name
            ? h(
                "div",
                { class: "text-caption text-success mb-2" },
                `Validado por ${rev.reviewer_name}${rev.reviewed_at ? ` · ${rev.reviewed_at}` : ""}`
              )
            : null,
        h("input", {
          ref: syllabusInputRef,
          type: "file",
          style: { display: "none" },
          onChange: handleSyllabusFileChange,
        }),
        files.length > 0
          ? h(
              "div",
              { class: "d-flex flex-column gap-2" },
              files.map((file) =>
                h(
                  "div",
                  {
                    key: file.id,
                    class: "cap-admin-syllabus-item d-flex flex-wrap align-center justify-space-between gap-2 px-3 py-2",
                  },
                  [
                    h("div", { class: "d-flex align-center gap-2 min-width-0 flex-grow-1" }, [
                      h(VIcon, {
                        icon: isPdfFile(file) ? "tabler-file-type-pdf" : "tabler-file-description",
                        color: isPdfFile(file) ? "error" : "primary",
                        size: 20,
                        class: "flex-shrink-0",
                      }),
                      h("div", { class: "min-width-0" }, [
                        h(
                          "div",
                          { class: "text-body-2 font-weight-medium text-truncate" },
                          file.metadata?.originalName || "Sílabo"
                        ),
                        file.metadata?.size
                          ? h("div", { class: "text-caption text-disabled" }, formatFileSize(file.metadata.size))
                          : null,
                      ]),
                    ]),
                    h("div", { class: "d-flex align-center gap-1 flex-shrink-0" }, [
                      isPreviewable(file)
                        ? h(
                            VBtn,
                            {
                              size: "small",
                              variant: "tonal",
                              color: "info",
                              class: "text-none",
                              prependIcon: "tabler-eye",
                              onClick: () => openFilePreview(file),
                            },
                            { default: () => "Ver aquí" }
                          )
                        : null,
                      h(
                        VBtn,
                        {
                          size: "small",
                          variant: "text",
                          color: "primary",
                          class: "text-none",
                          prependIcon: "tabler-download",
                          onClick: () => downloadFile(file),
                        },
                        { default: () => "Descargar" }
                      ),
                      !unit.period_closed
                        ? h(VBtn, {
                            icon: "tabler-trash",
                            size: "small",
                            variant: "text",
                            color: "error",
                            onClick: () => removeSyllabusFile(file),
                          })
                        : null,
                    ]),
                  ]
                )
              )
            )
          : h(
              "p",
              { class: "text-caption text-medium-emphasis mb-0" },
              "Aún no se ha subido un sílabo en esta aula. Puedes subirlo aquí si deseas consultarlo al configurar las capacidades."
            ),
      ]);
    };

    const renderDetailPane = () => {
      if (filtersLoading.value) {
        return h(VSkeletonLoader, { type: "article, article" });
      }
      const unit = selectedClassroom.value;
      if (!unit) {
        return h(
          VCard,
          { variant: "outlined", class: "pa-10 text-center" },
          {
            default: () => [
              h(
                VAvatar,
                { color: "primary", variant: "tonal", size: 54, class: "mb-3" },
                { default: () => h(VIcon, { icon: "tabler-target-arrow", size: 28 }) }
              ),
              h("h3", { class: "text-h6 font-weight-medium mb-1" }, "Selecciona una unidad didáctica"),
              h(
                "p",
                { class: "text-body-2 text-medium-emphasis mb-0" },
                "Elige un programa de estudios y selecciona una unidad didáctica del listado para configurar sus capacidades e indicadores."
              ),
            ],
          }
        );
      }

      return h("div", { class: "d-flex flex-column gap-4" }, [
        h(VCard, null, {
          default: () =>
            h(VCardText, { class: "pa-5" }, {
              default: () => [
                h("div", { class: "d-flex flex-wrap justify-space-between align-start gap-3" }, [
                  h("div", null, [
                    h("div", { class: "d-flex flex-wrap align-center gap-2 mb-1" }, [
                      h(
                        VChip,
                        { size: "small", color: "primary", variant: "tonal" },
                        { default: () => unit.study_program }
                      ),
                      h(
                        VChip,
                        { size: "small", color: "secondary", variant: "tonal" },
                        { default: () => `Ciclo ${unit.cycle} · ${unit.shift} · Sec. ${unit.section}` }
                      ),
                      unit.period_closed
                        ? h(
                            VChip,
                            { size: "small", color: "warning", variant: "tonal", prependIcon: "tabler-lock" },
                            { default: () => "Periodo finalizado (solo lectura)" }
                          )
                        : null,
                    ]),
                    h("h2", { class: "text-h5 font-weight-bold mb-1" }, unit.course),
                    h(
                      "div",
                      { class: "text-body-2 text-medium-emphasis" },
                      `Docente: ${unit.teacher_name || "Sin docente asignado"}`
                    ),
                  ]),
                ]),
                renderSyllabusBox(unit),
              ],
            }),
        }),
        h(VCard, null, {
          default: () =>
            h(VCardText, { class: "pa-5" }, {
              default: () => [
                h("div", { class: "d-flex flex-wrap justify-space-between align-center gap-3 mb-4" }, [
                  h("div", null, [
                    h("h3", { class: "text-h6 font-weight-semibold mb-0" }, "Capacidades e indicadores"),
                    h(
                      "p",
                      { class: "text-caption text-medium-emphasis mb-0" },
                      "Solo Administración configura esta estructura; el docente la usará al crear tareas, evaluaciones y registrar notas."
                    ),
                  ]),
                  h("div", { class: "d-flex flex-wrap gap-2" }, [
                    unit.sibling_count > 1 && capacities.value.length > 0 && !unit.period_closed
                      ? h(
                          VBtn,
                          {
                            variant: "tonal",
                            color: "info",
                            class: "text-none",
                            prependIcon: "tabler-refresh",
                            loading: saving.value,
                            onClick: handleSyncSiblingsQuick,
                          },
                          { default: () => `Sincronizar a docentes (${unit.sibling_count - 1} secc.)` }
                        )
                      : null,
                    !unit.period_closed || capacities.value.length > 0
                      ? h(
                          VBtn,
                          {
                            variant: "tonal",
                            color: "secondary",
                            class: "text-none",
                            prependIcon: "tabler-copy",
                            onClick: () => openCloneModal(capacities.value.length > 0 ? "push" : "import"),
                          },
                          { default: () => (unit.sibling_count > 1 ? "Copiar / Importar" : "Importar historial") }
                        )
                      : null,
                    h(
                      VBtn,
                      {
                        color: "primary",
                        class: "text-none",
                        prependIcon: "tabler-plus",
                        disabled: unit.period_closed,
                        onClick: openCreateModal,
                      },
                      { default: () => "Nueva capacidad" }
                    ),
                  ]),
                ]),
                detailLoading.value
                  ? h(VSkeletonLoader, { type: "article, article" })
                  : capacities.value.length === 0
                    ? h(
                        "div",
                        { class: "pa-8 text-center cap-admin-ind-empty" },
                        [
                          h(
                            VAvatar,
                            { color: "primary", variant: "tonal", size: 48, class: "mb-3" },
                            { default: () => h(VIcon, { icon: "tabler-target-arrow", size: 24 }) }
                          ),
                          h("p", { class: "text-body-1 font-weight-medium mb-1" }, "Aún no hay capacidades configuradas"),
                          h(
                            "p",
                            { class: "text-body-2 text-medium-emphasis mb-4" },
                            "Registra las capacidades e indicadores de logro según el sílabo o impórtalos desde otra sección o periodo anterior."
                          ),
                          !unit.period_closed
                            ? h("div", { class: "d-flex justify-center flex-wrap gap-2" }, [
                                h(
                                  VBtn,
                                  {
                                    color: "primary",
                                    variant: "tonal",
                                    class: "text-none",
                                    prependIcon: "tabler-plus",
                                    onClick: openCreateModal,
                                  },
                                  { default: () => "Agregar primera capacidad" }
                                ),
                                h(
                                  VBtn,
                                  {
                                    color: "secondary",
                                    variant: "text",
                                    class: "text-none",
                                    prependIcon: "tabler-download",
                                    onClick: () => openCloneModal("import"),
                                  },
                                  { default: () => "Importar de otro turno o periodo" }
                                ),
                              ])
                            : null,
                        ]
                      )
                    : h(
                        VueDraggable,
                        {
                          key: `caps-${unit.classroom_id}`,
                          modelValue: capacities.value,
                          "onUpdate:modelValue": (val) => {
                            capacities.value = val;
                          },
                          itemKey: "id",
                          handle: ".cap-admin-drag-handle",
                          animation: 150,
                          disabled: saving.value || unit.period_closed,
                          class: "d-flex flex-column gap-3",
                          onEnd: handleSortCapacities,
                        },
                        {
                          item: ({ element: cap, index: idx }) => [
                            h(
                              "div",
                              { key: cap.id, class: "cap-admin-capacity-card pa-4" },
                              [
                                h("div", { class: "d-flex align-start gap-2 mb-2" }, [
                                  !unit.period_closed
                                    ? h(VIcon, {
                                        icon: "tabler-grip-vertical",
                                        size: 18,
                                        class: "cap-admin-drag-handle text-disabled flex-shrink-0 mt-1",
                                      })
                                    : null,
                                  h(
                                    VChip,
                                    { size: "small", variant: "tonal", color: "primary", label: true, class: "font-weight-semibold flex-shrink-0" },
                                    { default: () => `C${idx + 1}` }
                                  ),
                                  h("span", { class: "text-body-2 font-weight-semibold flex-grow-1 cap-admin-unit-title" }, cap.name),
                                  !unit.period_closed
                                    ? h("div", { class: "d-flex flex-shrink-0" }, [
                                        h(
                                          VBtn,
                                          {
                                            icon: true,
                                            variant: "text",
                                            density: "compact",
                                            size: "small",
                                            color: "primary",
                                            disabled: saving.value,
                                            onClick: () => openEditModal(cap),
                                          },
                                          {
                                            default: () => [
                                              h(VIcon, { icon: "tabler-edit", size: 18 }),
                                              h(
                                                VTooltip,
                                                { activator: "parent", location: "top" },
                                                { default: () => "Editar capacidad e indicadores" }
                                              ),
                                            ],
                                          }
                                        ),
                                        h(
                                          VBtn,
                                          {
                                            icon: true,
                                            variant: "text",
                                            density: "compact",
                                            size: "small",
                                            color: "error",
                                            disabled: saving.value,
                                            onClick: () => handleDeleteCapacity(cap),
                                          },
                                          {
                                            default: () => [
                                              h(VIcon, { icon: "tabler-trash", size: 18 }),
                                              h(
                                                VTooltip,
                                                { activator: "parent", location: "top" },
                                                { default: () => "Eliminar capacidad" }
                                              ),
                                            ],
                                          }
                                        ),
                                      ])
                                    : null,
                                ]),
                                h(
                                  "div",
                                  { class: "d-flex flex-column gap-1 ps-7 pt-1" },
                                  (cap.indicators || []).length > 0
                                    ? cap.indicators.map((ind, indIdx) =>
                                        h("div", { key: ind.id, class: "d-flex flex-column gap-1 text-caption" }, [
                                          h("div", { class: "d-flex align-start gap-2" }, [
                                            h("span", { class: "text-primary font-weight-semibold flex-shrink-0" }, `I${indIdx + 1}`),
                                            h("span", { class: "text-medium-emphasis cap-admin-unit-title" }, ind.name),
                                          ]),
                                          (ind.grade_fields || []).length > 0
                                            ? h("div", { class: "d-flex flex-wrap align-center gap-1 ps-5" }, [
                                                h("span", { class: "text-disabled" }, "Notas habilitadas:"),
                                                ...ind.grade_fields.map((gf) =>
                                                  h(
                                                    VChip,
                                                    { key: gf.id, size: "x-small", color: "info", variant: "tonal" },
                                                    { default: () => gf.label }
                                                  )
                                                ),
                                              ])
                                            : h("div", { class: "ps-5 text-disabled" }, "Sin campos directos (solo tareas/evaluaciones)"),
                                        ])
                                      )
                                    : [
                                        h("div", { class: "d-flex align-center gap-1 text-caption text-warning" }, [
                                          h(VIcon, { icon: "tabler-alert-circle", size: 14 }),
                                          h("span", null, "Sin indicadores: no puede evaluarse"),
                                        ]),
                                      ]
                                ),
                              ]
                            ),
                          ],
                        }
                      ),
              ],
            }),
        }),
      ]);
    };

    const renderCloneModal = () =>
      h(
        Modal,
        {
          visible: cloneModalOpen.value,
          isPersistent: true,
          isScrollable: true,
          width: "660px",
          onClose: () => !cloneSubmitting.value && (cloneModalOpen.value = false),
        },
        {
          default: () =>
            h(VCard, null, {
              default: () => [
                h(VToolbar, { flat: true }, {
                  default: () => [
                    h(VToolbarTitle, { class: "d-flex align-center gap-2" }, {
                      default: () => [
                        h(VIcon, { icon: "tabler-copy", color: "primary", size: 20 }),
                        h("span", null, "Copiar o importar capacidades"),
                      ],
                    }),
                    h(VSpacer),
                    h(
                      VBtn,
                      {
                        icon: true,
                        variant: "text",
                        disabled: cloneSubmitting.value,
                        onClick: () => (cloneModalOpen.value = false),
                      },
                      { default: () => h(VIcon, { icon: "tabler-x" }) }
                    ),
                  ],
                }),
                h(VDivider),
                h(VCardText, { class: "pa-6" }, {
                  default: () =>
                    cloneLoading.value
                      ? h(VSkeletonLoader, { type: "list-item-two-line@3" })
                      : [
                          h("div", { class: "d-flex gap-2 mb-4" }, [
                            capacities.value.length > 0
                              ? h(
                                  VBtn,
                                  {
                                    size: "small",
                                    variant: cloneMode.value === "push" ? "flat" : "tonal",
                                    color: "primary",
                                    class: "text-none",
                                    onClick: () => (cloneMode.value = "push"),
                                  },
                                  { default: () => `Aplicar a otras secciones (${cloneData.value.targets.length})` }
                                )
                              : null,
                            !selectedClassroom.value?.period_closed
                              ? h(
                                  VBtn,
                                  {
                                    size: "small",
                                    variant: cloneMode.value === "import" ? "flat" : "tonal",
                                    color: "primary",
                                    class: "text-none",
                                    onClick: () => (cloneMode.value = "import"),
                                  },
                                  { default: () => `Importar de otro turno/periodo (${cloneData.value.sources.length})` }
                                )
                              : null,
                          ]),
                          cloneMode.value === "push"
                            ? cloneData.value.targets.length === 0
                              ? h(
                                  VAlert,
                                  { type: "info", variant: "tonal" },
                                  { default: () => "No hay otras secciones o turnos en periodos abiertos para esta unidad didáctica." }
                                )
                              : [
                                  h(
                                    "p",
                                    { class: "text-body-2 text-medium-emphasis mb-3" },
                                    `Copia las ${capacities.value.length} capacidad(es) de "${selectedClassroom.value?.shift} - Sec. ${selectedClassroom.value?.section}" a otras aulas abiertas de la misma unidad didáctica:`
                                  ),
                                  h(
                                    "div",
                                    { class: "d-flex flex-column gap-2 mb-3" },
                                    cloneData.value.targets.map((t) => {
                                      const checked = selectedTargetIds.value.includes(t.classroom_id);
                                      return h(
                                        "div",
                                        { key: t.classroom_id, class: "cap-admin-syllabus-item px-3 py-2 d-flex align-center justify-space-between gap-2" },
                                        [
                                          h(VCheckbox, {
                                            modelValue: checked,
                                            "onUpdate:modelValue": (val) => {
                                              if (val) {
                                                if (!selectedTargetIds.value.includes(t.classroom_id)) {
                                                  selectedTargetIds.value = [...selectedTargetIds.value, t.classroom_id];
                                                }
                                              } else {
                                                selectedTargetIds.value = selectedTargetIds.value.filter(
                                                  (id) => id !== t.classroom_id
                                                );
                                              }
                                            },
                                            label: `${t.period} · ${t.shift} · Sección ${t.section}${t.teacher_name ? ` (${t.teacher_name})` : ""}`,
                                            hideDetails: true,
                                            density: "compact",
                                            disabled: t.has_used_data,
                                          }),
                                          h(
                                            VChip,
                                            {
                                              size: "x-small",
                                              variant: "tonal",
                                              color: t.has_used_data
                                                ? "error"
                                                : t.capacities_count > 0
                                                  ? "warning"
                                                  : "success",
                                            },
                                            {
                                              default: () =>
                                                t.has_used_data
                                                  ? "Con tareas/notas"
                                                  : t.capacities_count > 0
                                                    ? `${t.capacities_count} cap. previas`
                                                    : "Vacía",
                                            }
                                          ),
                                        ]
                                      );
                                    })
                                  ),
                                  h(VCheckbox, {
                                    modelValue: replaceUnusedPush.value,
                                    "onUpdate:modelValue": (val) => (replaceUnusedPush.value = !!val),
                                    label: "Reemplazar si la sección destino ya tiene capacidades (solo si no tiene tareas ni notas)",
                                    hideDetails: true,
                                    density: "compact",
                                  }),
                                ]
                            : cloneData.value.sources.length === 0
                              ? h(
                                  VAlert,
                                  { type: "info", variant: "tonal" },
                                  { default: () => "No se encontraron otras secciones o periodos anteriores con capacidades configuradas para esta unidad didáctica." }
                                )
                              : [
                                  h(
                                    "p",
                                    { class: "text-body-2 text-medium-emphasis mb-3" },
                                    "Selecciona el aula de origen desde donde importar capacidades e indicadores:"
                                  ),
                                  h(
                                    "div",
                                    { class: "d-flex flex-column gap-2 mb-3" },
                                    cloneData.value.sources.map((src) => {
                                      const active = selectedSourceId.value === src.classroom_id;
                                      return h(
                                        "div",
                                        {
                                          key: src.classroom_id,
                                          class: [
                                            "cap-admin-unit-card d-flex align-center justify-space-between gap-2",
                                            active ? "cap-admin-unit-card--active" : "",
                                          ],
                                          onClick: () => (selectedSourceId.value = src.classroom_id),
                                        },
                                        [
                                          h("div", null, [
                                            h(
                                              "div",
                                              { class: "text-body-2 font-weight-semibold" },
                                              `${src.period} · ${src.shift} · Sección ${src.section}`
                                            ),
                                            h(
                                              "div",
                                              { class: "text-caption text-medium-emphasis" },
                                              src.teacher_name ? `Docente: ${src.teacher_name}` : "Sin docente"
                                            ),
                                          ]),
                                          h(
                                            VChip,
                                            { size: "small", color: "primary", variant: "tonal" },
                                            { default: () => `${src.capacities_count} cap. · ${src.indicators_count} ind.` }
                                          ),
                                        ]
                                      );
                                    })
                                  ),
                                  capacities.value.length > 0
                                    ? h(VCheckbox, {
                                        modelValue: replaceUnusedImport.value,
                                        "onUpdate:modelValue": (val) => (replaceUnusedImport.value = !!val),
                                        label: "Reemplazar capacidades actuales (solo si no tienen tareas ni notas)",
                                        hideDetails: true,
                                        density: "compact",
                                      })
                                    : null,
                                ],
                        ],
                }),
                h(VDivider),
                h(VCardActions, { class: "px-6 py-4" }, {
                  default: () => [
                    h(VSpacer),
                    h(
                      VBtn,
                      {
                        variant: "outlined",
                        color: "primary",
                        class: "text-none",
                        disabled: cloneSubmitting.value,
                        onClick: () => (cloneModalOpen.value = false),
                      },
                      { default: () => "Cerrar" }
                    ),
                    h(
                      VBtn,
                      {
                        variant: "flat",
                        color: "primary",
                        class: "text-none",
                        loading: cloneSubmitting.value,
                        disabled:
                          cloneLoading.value ||
                          (cloneMode.value === "push"
                            ? selectedTargetIds.value.length === 0
                            : !selectedSourceId.value),
                        onClick: executeClone,
                      },
                      { default: () => (cloneMode.value === "push" ? "Copiar a seleccionadas" : "Importar aquí") }
                    ),
                  ],
                }),
              ],
            }),
        }
      );

    const renderPreviewModal = () => {
      const unit = selectedClassroom.value;
      const revStatus = unit?.syllabus_review?.status || "pending";
      return h(
        Modal,
        {
          visible: previewModalOpen.value,
          isPersistent: false,
          isScrollable: true,
          width: "980px",
          onClose: closePreviewModal,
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
                        h("span", { class: "text-truncate" }, previewFile.value?.metadata?.originalName || "Sílabo"),
                      ],
                    }),
                    h(VSpacer),
                    unit && revStatus !== "verified"
                      ? h(
                          VBtn,
                          {
                            size: "small",
                            variant: "flat",
                            color: "success",
                            class: "text-none me-2",
                            prependIcon: "tabler-circle-check",
                            loading: reviewSaving.value,
                            onClick: () => submitSyllabusReview("verified"),
                          },
                          { default: () => "Validar sílabo" }
                        )
                      : null,
                    unit
                      ? h(
                          VBtn,
                          {
                            size: "small",
                            variant: "tonal",
                            color: "warning",
                            class: "text-none me-2",
                            prependIcon: "tabler-alert-triangle",
                            disabled: reviewSaving.value,
                            onClick: openObserveModal,
                          },
                          { default: () => (revStatus === "observed" ? "Editar observación" : "Observar") }
                        )
                      : null,
                    previewBlobUrl.value
                      ? h(
                          VBtn,
                          {
                            size: "small",
                            variant: "tonal",
                            color: "info",
                            class: "text-none me-2",
                            prependIcon: "tabler-external-link",
                            onClick: () => window.open(previewBlobUrl.value, "_blank"),
                          },
                          { default: () => "Nueva pestaña" }
                        )
                      : null,
                    previewFile.value
                      ? h(
                          VBtn,
                          {
                            size: "small",
                            variant: "tonal",
                            color: "primary",
                            class: "text-none me-2",
                            prependIcon: "tabler-download",
                            onClick: () => downloadFile(previewFile.value),
                          },
                          { default: () => "Descargar" }
                        )
                      : null,
                    h(
                      VBtn,
                      { icon: true, variant: "text", onClick: closePreviewModal },
                      { default: () => h(VIcon, { icon: "tabler-x" }) }
                    ),
                  ],
                }),
                h(VDivider),
                h(VCardText, { class: "pa-4" }, {
                  default: () =>
                    previewLoading.value
                      ? h("div", { class: "d-flex justify-center py-12" }, [
                          h(VProgressCircular, { indeterminate: true, color: "primary", size: 40 }),
                        ])
                      : previewHtmlContent.value
                        ? h("iframe", {
                            srcdoc: previewHtmlContent.value,
                            class: "cap-admin-preview-frame",
                            title: previewFile.value?.metadata?.originalName || "Vista previa DOCX",
                          })
                        : previewBlobUrl.value
                          ? isPdfFile(previewFile.value)
                            ? h("iframe", {
                                src: previewBlobUrl.value,
                                class: "cap-admin-preview-frame",
                                title: previewFile.value?.metadata?.originalName || "Sílabo PDF",
                              })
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
    };

    const renderObserveModal = () =>
      h(
        Modal,
        {
          visible: observeModalOpen.value,
          isPersistent: true,
          width: "520px",
          onClose: () => !reviewSaving.value && (observeModalOpen.value = false),
        },
        {
          default: () =>
            h(VCard, null, {
              default: () => [
                h(VToolbar, { flat: true }, {
                  default: () => [
                    h(VToolbarTitle, { class: "d-flex align-center gap-2" }, {
                      default: () => [
                        h(VIcon, { icon: "tabler-alert-triangle", color: "warning", size: 20 }),
                        h("span", null, "Observar sílabo del docente"),
                      ],
                    }),
                    h(VSpacer),
                    h(VBtn, { icon: true, variant: "text", disabled: reviewSaving.value, onClick: () => (observeModalOpen.value = false) }, { default: () => h(VIcon, { icon: "tabler-x" }) }),
                  ],
                }),
                h(VDivider),
                h(VCardText, { class: "pa-5" }, {
                  default: () => [
                    h("p", { class: "text-body-2 text-medium-emphasis mb-3" }, "Describe qué debe corregir o completar el docente en el sílabo (se mostrará directamente en su curso):"),
                    h(AppTextarea, {
                      modelValue: observationText.value,
                      "onUpdate:modelValue": (v) => (observationText.value = v || ""),
                      label: "Observación",
                      rows: 3,
                      autoGrow: true,
                      disabled: reviewSaving.value,
                    }),
                  ],
                }),
                h(VDivider),
                h(VCardActions, { class: "px-5 py-3" }, {
                  default: () => [
                    h(VSpacer),
                    h(VBtn, { variant: "outlined", color: "primary", class: "text-none", disabled: reviewSaving.value, onClick: () => (observeModalOpen.value = false) }, { default: () => "Cancelar" }),
                    h(VBtn, {
                      variant: "flat",
                      color: "warning",
                      class: "text-none",
                      loading: reviewSaving.value,
                      disabled: !observationText.value.trim(),
                      onClick: () => submitSyllabusReview("observed", observationText.value),
                    }, { default: () => "Guardar observación" }),
                  ],
                }),
              ],
            }),
        }
      );

    return () =>
      h("div", null, [
        h("div", { class: "d-flex flex-column flex-md-row justify-space-between align-start align-md-center gap-3 mb-5" }, [
          h("div", null, [
            h("h1", { class: "text-h4 font-weight-bold mb-1" }, "Gestión de Capacidades e Indicadores"),
            h(
              "p",
              { class: "text-body-2 text-medium-emphasis mb-0" },
              "Administración exclusiva: organiza las capacidades e indicadores por programa de estudios y unidad didáctica de acuerdo al sílabo."
            ),
          ]),
          classrooms.value.length > 0
            ? h("div", { class: "d-flex flex-wrap gap-2" }, [
                h(
                  VChip,
                  {
                    size: "small",
                    variant: statusFilter.value === "all" ? "flat" : "tonal",
                    color: "primary",
                    style: { cursor: "pointer" },
                    onClick: () => (statusFilter.value = "all"),
                  },
                  { default: () => `${stats.value.total} unidades` }
                ),
                h(
                  VChip,
                  {
                    size: "small",
                    variant: statusFilter.value === "pending_review" ? "flat" : "tonal",
                    color: "info",
                    style: { cursor: "pointer" },
                    onClick: () => (statusFilter.value = statusFilter.value === "pending_review" ? "all" : "pending_review"),
                  },
                  { default: () => `${stats.value.withSyllabus} con sílabo (${stats.value.pendingReview} por validar)` }
                ),
                h(
                  VChip,
                  {
                    size: "small",
                    variant: statusFilter.value === "verified_syllabus" ? "flat" : "tonal",
                    color: "success",
                    style: { cursor: "pointer" },
                    onClick: () => (statusFilter.value = statusFilter.value === "verified_syllabus" ? "all" : "verified_syllabus"),
                  },
                  { default: () => `${stats.value.verifiedSyllabus} sílabos validados` }
                ),
                h(
                  VChip,
                  {
                    size: "small",
                    variant: statusFilter.value === "configured" ? "flat" : "tonal",
                    color: "success",
                    style: { cursor: "pointer" },
                    onClick: () => (statusFilter.value = statusFilter.value === "configured" ? "all" : "configured"),
                  },
                  { default: () => `${stats.value.configured} con capacidades` }
                ),
                h(
                  VChip,
                  {
                    size: "small",
                    variant: statusFilter.value === "pending_caps" ? "flat" : "tonal",
                    color: "warning",
                    prependIcon: statusFilter.value === "pending_caps" ? "tabler-filter-check" : "tabler-filter",
                    style: { cursor: "pointer" },
                    onClick: () => (statusFilter.value = statusFilter.value === "pending_caps" ? "all" : "pending_caps"),
                  },
                  { default: () => `${stats.value.pending} sin capacidades` }
                ),
              ])
            : null,
        ]),
        h(VCard, { class: "mb-5" }, {
          default: () =>
            h(VCardText, { class: "pa-4" }, {
              default: () =>
                h(VRow, { dense: true }, {
                  default: () => [
                    h(VCol, { cols: 12, md: 3 }, {
                      default: () =>
                        h(AppSelect, {
                          modelValue: selectedPeriodId.value,
                          "onUpdate:modelValue": (val) => (selectedPeriodId.value = val),
                          items: periodItems.value,
                          itemTitle: "title",
                          itemValue: "id",
                          label: "Periodo académico",
                          loading: filtersLoading.value,
                          hideDetails: true,
                        }),
                    }),
                    h(VCol, { cols: 12, md: 3 }, {
                      default: () =>
                        h(AppAutocomplete, {
                          modelValue: selectedProgramId.value,
                          "onUpdate:modelValue": (val) => (selectedProgramId.value = val),
                          items: studyPrograms.value,
                          itemTitle: "name",
                          itemValue: "id",
                          label: "Programa de estudios",
                          placeholder: "Buscar programa de estudios...",
                          noDataText: "Sin resultados",
                          loading: filtersLoading.value,
                          hideDetails: true,
                        }),
                    }),
                    h(VCol, { cols: 12, sm: 4, md: 2 }, {
                      default: () =>
                        h(AppSelect, {
                          modelValue: selectedCycleId.value,
                          "onUpdate:modelValue": (val) => (selectedCycleId.value = val),
                          items: availableCycles.value,
                          itemTitle: "name",
                          itemValue: "id",
                          label: "Ciclo",
                          placeholder: "Todos",
                          clearable: true,
                          hideDetails: true,
                        }),
                    }),
                    h(VCol, { cols: 12, sm: 4, md: 2 }, {
                      default: () =>
                        h(AppSelect, {
                          modelValue: statusFilter.value,
                          "onUpdate:modelValue": (val) => (statusFilter.value = val || "all"),
                          items: STATUS_FILTERS,
                          itemTitle: "title",
                          itemValue: "id",
                          label: "Estado",
                          hideDetails: true,
                        }),
                    }),
                    h(VCol, { cols: 12, sm: 4, md: 2 }, {
                      default: () =>
                        h(AppTextField, {
                          modelValue: searchQuery.value,
                          "onUpdate:modelValue": (val) => (searchQuery.value = val || ""),
                          label: "Buscar unidad o docente",
                          placeholder: "Unidad, sección o docente...",
                          prependInnerIcon: "tabler-search",
                          clearable: true,
                          hideDetails: true,
                        }),
                    }),
                  ],
                }),
            }),
        }),
        periodMeta.value?.is_closed
          ? h(
              VAlert,
              { type: "warning", variant: "tonal", class: "mb-5", icon: "tabler-lock" },
              {
                default: () =>
                  `El periodo ${periodMeta.value.name} está finalizado. Puedes consultar capacidades y descargar sílabos en modo solo lectura.`,
              }
            )
          : null,
        h(VRow, null, {
          default: () => [
            h(VCol, { cols: 12, md: 5, lg: 4 }, {
              default: () =>
                h(VCard, null, {
                  default: () =>
                    h(VCardText, { class: "pa-4" }, {
                      default: () => [
                        h("div", { class: "d-flex justify-space-between align-center mb-3" }, [
                          h("h3", { class: "text-subtitle-1 font-weight-semibold mb-0" }, "Unidades didácticas"),
                          h("span", { class: "text-caption text-medium-emphasis" }, `${filteredClassrooms.value.length} de ${classrooms.value.length}`),
                        ]),
                        renderUnitList(),
                      ],
                    }),
                }),
            }),
            h(VCol, { cols: 12, md: 7, lg: 8 }, {
              default: () => renderDetailPane(),
            }),
          ],
        }),
        h(CapacityEditorModal, {
          show: capacityModalOpen.value,
          capacity: editingCapacity.value,
          siblingCount: selectedClassroom.value?.sibling_count || 1,
          loading: saving.value,
          onClose: () => (capacityModalOpen.value = false),
          onSave: handleSaveCapacity,
        }),
        renderCloneModal(),
        renderPreviewModal(),
        renderObserveModal(),
      ]);
  },
});

export { AdminCapacitiesManagement as default };
