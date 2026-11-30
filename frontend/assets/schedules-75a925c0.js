import { _ as AppAutocomplete } from "./AppAutocomplete.vue_vue_type_script_setup_true_lang-9b45fbe9.js";
import { _ as AppSelect } from "./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";
import {
  d as defineComponent,
  l as ref,
  J as computed,
  G as watch,
  h,
  L as VCard,
  W as VBtn,
  A as VIcon,
  av as VForm,
  ay as VCardText,
  c5 as requiredValidator,
  U as VCardActions,
  aB as toast,
  e3 as confirmDialog,
  D as _export_sfc,
  a3 as useUserStore,
  cd as onMounted,
  aJ as nextTick,
  aL as VProgressLinear,
} from "./index-8c561bc9.js";
import { _ as Modal } from "./Modal.vue_vue_type_script_setup_true_lang-f8a10ce7.js";
import { S as ScheduleService, i as timeGridPlugin } from "./schedules.service-29339d52.js";
import { d as downloadFile } from "./file-utils-7ff42152.js";
import { V as VToolbar, a as VToolbarTitle } from "./VToolbar-d7796bdd.js";
import { V as VSpacer } from "./VSpacer-5736ebc7.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { F as FullCalendar } from "./FullCalendar-292513a0.js";
import { _ as AppTimePicker } from "./AppTimePicker.vue_vue_type_style_index_0_lang-1ff1a97b.js";
import { V as VRadioGroup, a as VRadio } from "./VRadioGroup-ec4c33de.js";
import { V as VDataTable } from "./VDataTable-07129cea.js";
import { V as VChip } from "./VChip-14790242.js";
import { V as VDivider } from "./VDivider-6ce12153.js";
import { i as interactionPlugin } from "./index-b96c1412.js";
import { A as AcademicPeriodService } from "./academic-period.service-10718146.js";
import { b as routeBlock } from "./route-block-83d24a4e.js";
import { getCareerAccent, renderCareerPill, formatShiftLabel } from "./teacher-career-badge.js";

const TONE_COUNT = 12;
const ALL_WEEK_DAYS = [0, 1, 2, 3, 4, 5, 6];
const ROMAN_ORDER = {
  I: 1,
  II: 2,
  III: 3,
  IV: 4,
  V: 5,
  VI: 6,
  VII: 7,
  VIII: 8,
  IX: 9,
  X: 10,
};

const EMPTY_SCHEDULE = {
  id: undefined,
  days: [{ id: 0, day: 1, hour_start: "", hour_end: "" }],
  course: { id: 0, name: "" },
  teacher: null,
  cycle: { id: 0, name: "" },
  section: { id: undefined, name: "" },
};

const pad2 = (n) => String(n).padStart(2, "0");

const escapeHtml = (str) =>
  String(str ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#39;");

const toTitleCase = (str) =>
  String(str ?? "")
    .trim()
    .toLowerCase()
    .replace(/(^|\s)\S/g, (ch) => ch.toUpperCase());

const parseTimeToMinutes = (timeStr) => {
  const parts = String(timeStr || "").split(":");
  if (parts.length < 2) return 0;
  const hh = Number(parts[0]);
  const mm = Number(parts[1]);
  if (!Number.isFinite(hh) || !Number.isFinite(mm)) return 0;
  return hh * 60 + mm;
};

const formatDuration = (minutes) => {
  if (!minutes || minutes <= 0) return "";
  const hrs = Math.floor(minutes / 60);
  const mins = minutes % 60;
  if (hrs > 0 && mins > 0) return `${hrs}h ${mins}m`;
  if (hrs > 0) return `${hrs}h`;
  return `${mins}m`;
};

const formatHoursTotal = (minutes) => {
  if (!minutes || minutes <= 0) return "0 h";
  const hours = Math.round((minutes / 60) * 10) / 10;
  return `${hours} h`;
};

const formatShortTime = (timeStr) => {
  const parts = String(timeStr || "").split(":");
  if (parts.length < 2) return String(timeStr || "");
  return `${pad2(Number(parts[0]) || 0)}:${pad2(Number(parts[1]) || 0)}`;
};

/* ===== Modal 1: DownloadScheduleReport ===== */
const DownloadScheduleReport = defineComponent({
  __name: "DownloadScheduleReport",
  props: {
    show: { type: Boolean, default: false },
    formFilters: null,
  },
  emits: ["close", "submit"],
  setup(props, { emit }) {
    const formRef = ref(null);
    const loading = ref(false);
    const downloading = ref(false);
    const reportRoles = ref([]);
    const form = ref({
      person_id: null,
      period_id: props.formFilters?.period_id ?? null,
      rol_id: null,
    });

    const loadFilters = () => {
      loading.value = true;
      form.value.period_id = props.formFilters?.period_id ?? null;
      ScheduleService.getFiltersForReport(props.formFilters)
        .then((res) => {
          reportRoles.value = res.data || [];
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          loading.value = false;
        });
    };

    const selectedRole = computed(() =>
      reportRoles.value.find((item) => item.id === form.value.rol_id)
    );
    const personOptions = computed(() => selectedRole.value?.persons || []);

    watch(
      () => props.show,
      (visible) => {
        if (visible) {
          form.value = {
            person_id: null,
            period_id: props.formFilters?.period_id ?? null,
            rol_id: null,
          };
          loadFilters();
        }
      }
    );

    watch(
      () => form.value.rol_id,
      () => {
        form.value.person_id = null;
      }
    );

    const handleSubmit = async () => {
      const { valid } = (await formRef.value?.validate()) || { valid: false };
      if (!valid) return;
      downloading.value = true;
      ScheduleService.downloadScheduleForSecretary("pdf", form.value)
        .then((res) => {
          downloadFile(res);
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          downloading.value = false;
        });
    };

    return () =>
      h(
        Modal,
        { visible: props.show, isPersistent: true, width: "680", isScrollable: true },
        {
          default: () =>
            h(VCard, null, {
              default: () => [
                h(VToolbar, null, {
                  default: () => [
                    h(VToolbarTitle, null, { default: () => "Descargar reporte de horario (PDF)" }),
                    h(VSpacer),
                    h(
                      VBtn,
                      { icon: true, disabled: downloading.value, onClick: () => emit("close") },
                      { default: () => h(VIcon, null, { default: () => "mdi-close" }) }
                    ),
                  ],
                }),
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
                    default: () => [
                      h(VCardText, { class: "px-6 pt-5 pb-4" }, {
                        default: () =>
                          loading.value
                            ? h(VSkeletonLoader, { type: "list-item-three-line,list-item-three-line" })
                            : h(VRow, null, {
                                default: () => [
                                  h(VCol, { cols: "12" }, {
                                    default: () =>
                                      h(AppSelect, {
                                        modelValue: form.value.rol_id,
                                        "onUpdate:modelValue": (val) => (form.value.rol_id = val),
                                        label: "Tipo de reporte (Docente / Estudiante)",
                                        placeholder: "Seleccione una opción",
                                        itemValue: "id",
                                        itemTitle: "name",
                                        disabled: downloading.value,
                                        items: reportRoles.value,
                                        rules: [requiredValidator],
                                      }),
                                  }),
                                  h(VCol, { cols: "12" }, {
                                    default: () =>
                                      h(AppAutocomplete, {
                                        modelValue: form.value.person_id,
                                        "onUpdate:modelValue": (val) => (form.value.person_id = val),
                                        label: selectedRole.value?.name || "Persona",
                                        placeholder: "Buscar por DNI o apellidos...",
                                        itemValue: "id",
                                        itemTitle: "names",
                                        disabled: downloading.value || !form.value.rol_id,
                                        items: personOptions.value,
                                        rules: [requiredValidator],
                                      }),
                                  }),
                                ],
                              }),
                      }),
                      !loading.value
                        ? [
                            h(VDivider),
                            h(VCardActions, { class: "px-6 py-4" }, {
                              default: () =>
                                h("div", { class: "d-flex gap-3 justify-end w-100" }, [
                                  h(VBtn, {
                                    class: "px-4 text-none",
                                    color: "secondary",
                                    variant: "outlined",
                                    disabled: downloading.value,
                                    text: "Cancelar",
                                    onClick: () => emit("close"),
                                  }),
                                  h(VBtn, {
                                    class: "px-5 text-none",
                                    color: "primary",
                                    prependIcon: "tabler-file-type-pdf",
                                    text: "Descargar PDF",
                                    loading: downloading.value,
                                    variant: "flat",
                                    type: "submit",
                                  }),
                                ]),
                            }),
                          ]
                        : null,
                    ],
                  }
                ),
              ],
            }),
        }
      );
  },
});

/* ===== Modal 2: AssignSchedule (Create / Edit / Delete slot) ===== */
const AssignScheduleDef = defineComponent({
  __name: "AssignSchedule",
  props: {
    formByClassroom: null,
    schedule: null,
    show: { type: Boolean, default: false },
    daysAvailable: null,
  },
  emits: ["close", "updateCalendar"],
  setup(props, { emit }) {
    const formRef = ref(null);
    const loadingCourses = ref(false);
    const saving = ref(false);
    const deleting = ref(false);
    const courses = ref([]);
    const selectedCourseId = ref(undefined);

    const buildInitialForm = () => ({
      classroom_id: undefined,
      day: props.schedule?.days?.[0]?.day ?? 1,
      hour_start: props.schedule?.days?.[0]?.hour_start ?? "",
      hour_end: props.schedule?.days?.[0]?.hour_end ?? "",
    });

    const form = ref(buildInitialForm());

    const syncFromProps = () => {
      if (props.schedule?.id) {
        const matched = courses.value.find((course) =>
          (course.sections || []).some((sec) => sec.classroom_id === props.schedule.id)
        );
        selectedCourseId.value = matched?.id;
        form.value = {
          classroom_id: props.schedule.id,
          day: props.schedule.days[0].day,
          hour_start: props.schedule.days[0].hour_start,
          hour_end: props.schedule.days[0].hour_end,
        };
      } else {
        selectedCourseId.value = undefined;
        form.value = buildInitialForm();
      }
    };

    const loadClassrooms = async () => {
      if (!props.formByClassroom?.period_id || !props.formByClassroom?.study_program_id || !props.formByClassroom?.cycle_id) {
        return;
      }
      loadingCourses.value = true;
      ScheduleService.getClassroomsForSchedule(props.formByClassroom)
        .then((res) => {
          if (!res.data || res.data.length === 0) {
            toast.error("No existen cursos.");
            emit("close");
          }
          courses.value = res.data || [];
          syncFromProps();
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          loadingCourses.value = false;
        });
    };

    watch(
      () => props.show,
      (visible) => {
        if (visible && !loadingCourses.value) {
          loadClassrooms();
          syncFromProps();
        } else if (!visible) {
          form.value = buildInitialForm();
        }
      }
    );

    watch(() => props.formByClassroom?.period_id, () => {
      if (props.show) loadClassrooms();
    });
    watch(() => props.formByClassroom?.study_program_id, () => {
      if (props.show) loadClassrooms();
    });
    watch(() => props.formByClassroom?.cycle_id, () => {
      if (props.show) loadClassrooms();
    });

    const sectionOptions = computed(() => {
      if (courses.value.length === 0) return [];
      const found = courses.value.find((c) => c.id === selectedCourseId.value);
      const secs = found ? found.sections || [] : [];
      if (
        secs.length > 0 &&
        !props.schedule?.id &&
        !secs.some((s) => s.classroom_id === form.value.classroom_id)
      ) {
        form.value.classroom_id = secs[0].classroom_id;
      }
      return secs;
    });

    const shiftInfo = computed(() => {
      const sec = sectionOptions.value.find((s) => s.classroom_id === form.value.classroom_id);
      return sec ? `Turno ${sec.shift} · Rango permitido: ${sec.hour_start} – ${sec.hour_end}` : "";
    });

    const dayItems = computed(() =>
      Object.entries(props.daysAvailable || {}).map(([key, name]) => ({
        name,
        value: Number(key),
      }))
    );

    const handleCreate = () => {
      saving.value = true;
      ScheduleService.createSchedule(form.value)
        .then(() => {
          toast.success("Horario asignado correctamente");
          emit("updateCalendar");
          emit("close");
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          saving.value = false;
        });
    };

    const handleUpdate = () => {
      saving.value = true;
      ScheduleService.updateSchedule(props.schedule.days[0].id, form.value)
        .then(() => {
          toast.success("Horario actualizado");
          emit("updateCalendar");
          emit("close");
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          saving.value = false;
        });
    };

    const handleSubmit = async () => {
      const { valid } = (await formRef.value?.validate()) || { valid: false };
      if (!valid) return;
      if (props.schedule?.id) {
        handleUpdate();
      } else {
        handleCreate();
      }
    };

    const handleDelete = async () => {
      const confirmed = await confirmDialog.confirmation({
        title: "Eliminar horario",
        content: "¿Está seguro de eliminar este horario?",
      });
      if (!confirmed) return;
      deleting.value = true;
      ScheduleService.deleteSchedule(props.schedule.days[0].id)
        .then(() => {
          toast.success("Horario eliminado");
          emit("updateCalendar");
          emit("close");
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          deleting.value = false;
        });
    };

    return () =>
      h(
        Modal,
        { visible: props.show, isPersistent: true, width: "860", isScrollable: true },
        {
          default: () =>
            h(VCard, null, {
              default: () => [
                h(VToolbar, null, {
                  default: () => [
                    h(VToolbarTitle, null, {
                      default: () => (props.schedule?.id ? "Editar bloque horario" : "Asignar nuevo bloque horario"),
                    }),
                    h(VSpacer),
                    h(
                      VBtn,
                      { icon: true, disabled: saving.value || deleting.value, onClick: () => emit("close") },
                      { default: () => h(VIcon, null, { default: () => "mdi-close" }) }
                    ),
                  ],
                }),
                h(
                  VForm,
                  {
                    ref: formRef,
                    class: "w-100",
                    onSubmit: (e) => {
                      e.preventDefault();
                      handleSubmit();
                    },
                  },
                  {
                    default: () => [
                      h(VCardText, { class: "px-6 pt-5 pb-4 custom-form" }, {
                        default: () =>
                          loadingCourses.value
                            ? h(VSkeletonLoader, { type: "list-item-three-line,list-item-three-line,list-item-three-line" })
                            : h(VRow, null, {
                                default: () => [
                                  h(VCol, { cols: "12", md: "8" }, {
                                    default: () =>
                                      h(AppAutocomplete, {
                                        modelValue: selectedCourseId.value,
                                        "onUpdate:modelValue": (val) => (selectedCourseId.value = val),
                                        label: "Unidad didáctica / Curso",
                                        placeholder: "Seleccione o busque un curso",
                                        itemValue: "id",
                                        itemTitle: "name",
                                        disabled: saving.value || deleting.value || props.schedule?.id !== undefined,
                                        items: courses.value,
                                        rules: [requiredValidator],
                                      }),
                                  }),
                                  h(VCol, { cols: "12", md: "4" }, {
                                    default: () =>
                                      h(AppSelect, {
                                        modelValue: form.value.classroom_id,
                                        "onUpdate:modelValue": (val) => (form.value.classroom_id = val),
                                        label: "Sección",
                                        placeholder: "Sección",
                                        itemValue: "classroom_id",
                                        itemTitle: "name",
                                        disabled: saving.value || deleting.value || props.schedule?.id !== undefined,
                                        items: sectionOptions.value,
                                        rules: [requiredValidator],
                                      }),
                                  }),
                                  shiftInfo.value
                                    ? h(VCol, { cols: "12", class: "py-0" }, {
                                        default: () =>
                                          h("div", { class: "sched-shift-banner" }, [
                                            h(VIcon, { icon: "tabler-clock-check", size: "18" }),
                                            h("span", null, shiftInfo.value),
                                          ]),
                                      })
                                    : null,
                                  h(VCol, { cols: "12" }, {
                                    default: () => [
                                      h("div", { class: "text-body-2 font-weight-semibold mb-2" }, "Día de la semana"),
                                      h(
                                        VRadioGroup,
                                        {
                                          modelValue: form.value.day,
                                          "onUpdate:modelValue": (val) => (form.value.day = val),
                                          class: "days-radio-group",
                                          inline: true,
                                          rules: [requiredValidator],
                                        },
                                        {
                                          default: () =>
                                            dayItems.value.map((day) =>
                                              h(VRadio, { key: day.value, label: day.name, value: day.value })
                                            ),
                                        }
                                      ),
                                    ],
                                  }),
                                  h(VCol, { cols: "12", sm: "6", style: { position: "relative" } }, {
                                    default: () => [
                                      h(AppTimePicker, {
                                        modelValue: form.value.hour_start,
                                        "onUpdate:modelValue": (val) => (form.value.hour_start = val),
                                        label: "Hora de inicio",
                                        prependInnerIcon: "tabler-clock",
                                        config: {
                                          inline: true,
                                          enableTime: true,
                                          noCalendar: true,
                                          dateFormat: "H:i",
                                          minuteIncrement: 5,
                                        },
                                        rules: [requiredValidator],
                                      }),
                                      saving.value || deleting.value
                                        ? h("div", { class: "sched-loading-overlay" })
                                        : null,
                                    ],
                                  }),
                                  h(VCol, { cols: "12", sm: "6", style: { position: "relative" } }, {
                                    default: () => [
                                      h(AppTimePicker, {
                                        modelValue: form.value.hour_end,
                                        "onUpdate:modelValue": (val) => (form.value.hour_end = val),
                                        label: "Hora de fin",
                                        prependInnerIcon: "tabler-clock",
                                        config: {
                                          inline: true,
                                          enableTime: true,
                                          noCalendar: true,
                                          dateFormat: "H:i",
                                          minuteIncrement: 5,
                                        },
                                        rules: [requiredValidator],
                                      }),
                                      saving.value || deleting.value
                                        ? h("div", { class: "sched-loading-overlay" })
                                        : null,
                                    ],
                                  }),
                                ],
                              }),
                      }),
                      !loadingCourses.value
                        ? [
                            h(VDivider),
                            h(VCardActions, { class: "px-6 py-4" }, {
                              default: () =>
                                h("div", { class: "d-flex flex-wrap gap-3 justify-space-between align-center w-100" }, [
                                  h("div", null, [
                                    props.schedule?.id
                                      ? h(VBtn, {
                                          class: "px-4 text-none",
                                          color: "error",
                                          variant: "tonal",
                                          prependIcon: "tabler-trash",
                                          disabled: saving.value,
                                          loading: deleting.value,
                                          text: "Eliminar bloque",
                                          onClick: handleDelete,
                                        })
                                      : null,
                                  ]),
                                  h("div", { class: "d-flex gap-3" }, [
                                    h(VBtn, {
                                      class: "px-4 text-none",
                                      color: "secondary",
                                      variant: "outlined",
                                      disabled: saving.value || deleting.value,
                                      text: "Cancelar",
                                      onClick: () => emit("close"),
                                    }),
                                    h(VBtn, {
                                      class: "px-5 text-none",
                                      color: "primary",
                                      prependIcon: props.schedule?.id ? "tabler-device-floppy" : "tabler-check",
                                      text: props.schedule?.id ? "Guardar cambios" : "Asignar horario",
                                      disabled: deleting.value,
                                      loading: saving.value,
                                      variant: "flat",
                                      type: "submit",
                                    }),
                                  ]),
                                ]),
                            }),
                          ]
                        : null,
                    ],
                  }
                ),
              ],
            }),
        }
      );
  },
});

const AssignSchedule = _export_sfc(AssignScheduleDef, [["__scopeId", "data-v-00cab88c"]]);

/* ===== Modal 3: AssignTeacher ===== */
const AssignTeacher = defineComponent({
  __name: "AssignTeacher",
  props: {
    formByClassroom: null,
    show: { type: Boolean, default: false },
    assignationSelected: null,
  },
  emits: ["close", "submit"],
  setup(props, { emit }) {
    const loading = ref(false);
    const saving = ref(false);
    const teachers = ref([]);
    const courses = ref([]);
    const selectedCourseId = ref(undefined);
    const form = ref({ person_id: null, classroom_id: null });

    const loadCourses = () =>
      ScheduleService.getClassroomsExistingForSchedule(props.formByClassroom)
        .then((res) => {
          if (!res.data || res.data.length === 0) {
            toast.error("No hay ningún curso con horario asignado.");
            emit("close");
          }
          courses.value = res.data || [];
        })
        .catch((err) => {
          toast.error(err);
        });

    const loadTeachers = () =>
      ScheduleService.getTeachersForSchedule({ period_id: props.formByClassroom.period_id })
        .then((res) => {
          teachers.value = res.data || [];
        })
        .catch((err) => {
          toast.error(err);
        });

    const loadAll = () => {
      loading.value = true;
      Promise.all([loadCourses(), loadTeachers()]).finally(() => {
        loading.value = false;
      });
    };

    const sectionOptions = computed(() => {
      if (courses.value.length === 0) return [];
      const found = courses.value.find((c) => c.id === selectedCourseId.value);
      const secs = found ? found.sections || [] : [];
      if (
        secs.length > 0 &&
        !props.assignationSelected &&
        !secs.some((s) => s.classroom_id === form.value.classroom_id)
      ) {
        form.value.classroom_id = secs[0].classroom_id;
      }
      return secs;
    });

    const hasTeacherChange = computed(() => {
      const sec = sectionOptions.value.find((s) => s.classroom_id === form.value.classroom_id);
      return sec?.teacher_id !== form.value.person_id;
    });

    const canSubmit = computed(() => form.value.person_id !== null && form.value.classroom_id !== null);

    watch(
      () => form.value.classroom_id,
      () => {
        const sec = sectionOptions.value.find((s) => s.classroom_id === form.value.classroom_id);
        if (sec && !props.assignationSelected) {
          form.value.person_id = sec.teacher_id;
        }
      }
    );

    watch(
      () => props.assignationSelected,
      (sel) => {
        if (sel) {
          form.value.person_id = sel.teacherId === -1 ? null : sel.teacherId;
          form.value.classroom_id = sel.classroomId;
          selectedCourseId.value = sel.courseId;
        } else {
          form.value.person_id = null;
          form.value.classroom_id = null;
          selectedCourseId.value = undefined;
        }
      }
    );

    watch(
      () => props.show,
      (visible) => {
        if (visible) {
          loadAll();
        }
      }
    );

    const handleSubmit = () => {
      if (!canSubmit.value) {
        toast.error("Complete los campos requeridos");
        return;
      }
      saving.value = true;
      ScheduleService.assignTeacher(form.value)
        .then(() => {
          toast.success("Docente asignado correctamente");
          const sec = sectionOptions.value.find((s) => s.classroom_id === form.value.classroom_id);
          if (sec) sec.teacher_id = form.value.person_id;
          emit("submit");
          emit("close");
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          saving.value = false;
        });
    };

    return () =>
      h(
        Modal,
        { visible: props.show, isPersistent: true, width: "700", isScrollable: true },
        {
          default: () =>
            h(VCard, null, {
              default: () => [
                h(VToolbar, null, {
                  default: () => [
                    h(VToolbarTitle, null, { default: () => "Asignación de docente" }),
                    h(VSpacer),
                    h(
                      VBtn,
                      { icon: true, disabled: saving.value, onClick: () => emit("close") },
                      { default: () => h(VIcon, null, { default: () => "mdi-close" }) }
                    ),
                  ],
                }),
                h(VCardText, { class: "px-6 pt-5 pb-4" }, {
                  default: () =>
                    loading.value
                      ? h(VSkeletonLoader, { type: "list-item-three-line,list-item-three-line,list-item-three-line" })
                      : h(VRow, null, {
                          default: () => [
                            h(VCol, { cols: "12", md: "8" }, {
                              default: () =>
                                h(AppSelect, {
                                  modelValue: selectedCourseId.value,
                                  "onUpdate:modelValue": (val) => (selectedCourseId.value = val),
                                  label: "Unidad didáctica / Curso",
                                  itemValue: "id",
                                  itemTitle: "name",
                                  disabled: saving.value || props.assignationSelected !== null,
                                  items: courses.value,
                                  rules: [requiredValidator],
                                }),
                            }),
                            h(VCol, { cols: "12", md: "4" }, {
                              default: () =>
                                h(AppSelect, {
                                  modelValue: form.value.classroom_id,
                                  "onUpdate:modelValue": (val) => (form.value.classroom_id = val),
                                  label: "Sección",
                                  itemValue: "classroom_id",
                                  itemTitle: "name",
                                  disabled: saving.value || props.assignationSelected !== null,
                                  items: sectionOptions.value,
                                  rules: [requiredValidator],
                                }),
                            }),
                            h(VCol, { cols: "12" }, {
                              default: () =>
                                h(AppAutocomplete, {
                                  modelValue: form.value.person_id,
                                  "onUpdate:modelValue": (val) => (form.value.person_id = val),
                                  label: "Docente",
                                  placeholder: "Buscar docente por nombre...",
                                  itemValue: "id",
                                  itemTitle: "names",
                                  messages: canSubmit.value
                                    ? hasTeacherChange.value
                                      ? "Nueva asignación lista para guardar"
                                      : "Asignación actual"
                                    : "",
                                  disabled: saving.value,
                                  items: teachers.value,
                                  rules: [requiredValidator],
                                }),
                            }),
                          ],
                        }),
                }),
                !loading.value
                  ? [
                      h(VDivider),
                      h(VCardActions, { class: "px-6 py-4" }, {
                        default: () =>
                          h("div", { class: "d-flex gap-3 justify-end w-100" }, [
                            h(VBtn, {
                              class: "px-4 text-none",
                              color: "secondary",
                              variant: "outlined",
                              disabled: saving.value,
                              text: "Cancelar",
                              onClick: () => emit("close"),
                            }),
                            h(VBtn, {
                              class: "px-5 text-none",
                              color: "primary",
                              prependIcon: "tabler-user-check",
                              text: "Guardar docente",
                              disabled: !hasTeacherChange.value || !canSubmit.value,
                              loading: saving.value,
                              variant: "flat",
                              onClick: handleSubmit,
                            }),
                          ]),
                      }),
                    ]
                  : null,
              ],
            }),
        }
      );
  },
});

/* ===== Modal 4: StudentListForSchedule (Teacher Role) ===== */
const StudentListForSchedule = defineComponent({
  __name: "StudentListForSchedule",
  props: {
    schedule: null,
    show: { type: Boolean, default: false },
  },
  emits: ["close"],
  setup(props, { emit }) {
    const headers = [
      { title: "#", key: "index", sortable: false, align: "center", width: "60" },
      { title: "Apellidos y nombres", key: "names" },
      { title: "Correo electrónico", sortable: false, key: "email" },
    ];

    return () =>
      h(
        Modal,
        { visible: props.show, isPersistent: true, width: "860", isScrollable: true },
        {
          default: () =>
            h(VCard, null, {
              default: () => [
                h(VToolbar, null, {
                  default: () => [
                    h(VToolbarTitle, null, {
                      default: () => props.schedule?.course?.name || "Estudiantes inscritos",
                    }),
                    h(VSpacer),
                    h(
                      VBtn,
                      { icon: true, onClick: () => emit("close") },
                      { default: () => h(VIcon, null, { default: () => "mdi-close" }) }
                    ),
                  ],
                }),
                h(VCardText, { class: "px-5 py-4" }, {
                  default: () =>
                    h(
                      VDataTable,
                      {
                        items: props.schedule?.participants || [],
                        headers,
                        itemsPerPage: 10,
                      },
                      {
                        top: () =>
                          h("div", { class: "d-flex align-center justify-space-between pb-3" }, [
                            h("div", { class: "text-subtitle-1 font-weight-bold" }, "Lista de estudiantes"),
                            h(
                              VChip,
                              { size: "small", color: "primary", variant: "tonal" },
                              { default: () => `${(props.schedule?.participants || []).length} inscritos` }
                            ),
                          ]),
                        "item.index": ({ index }) => String(index + 1),
                      }
                    ),
                }),
                h(VCardActions),
              ],
            }),
        }
      );
  },
});

/* ===== Main Page: Schedules ===== */
const SchedulesPage = defineComponent({
  __name: "schedules",
  setup() {
    const userStore = useUserStore();
    const initialLoading = ref(false);
    const periodsLoading = ref(false);
    const loadingSchedules = ref(false);
    const downloadingSelf = ref(false);

    const periods = ref(
      userStore.academicPeriod ? [JSON.parse(JSON.stringify(userStore.academicPeriod))] : []
    );
    const filtersData = ref(null);
    const formByClassroom = ref({
      period_id: userStore.academicPeriod?.id || 0,
      study_program_id: undefined,
      cycle_id: undefined,
    });

    const rawSchedules = ref([]);
    const refCalendar = ref(null);
    const viewMode = ref("week"); // "week" | "agenda"
    const selectedSectionFilter = ref(null); // null = all
    const highlightedClassroomId = ref(null);
    const onlyUnassigned = ref(false);
    const showFullHours = ref(false);

    const activeSchedule = ref(structuredClone(EMPTY_SCHEDULE));
    const showScheduleModal = ref(false);
    const showTeacherModal = ref(false);
    const showDownloadModal = ref(false);
    const assignationSelected = ref(null);
    const daysEnabled = ref([]);

    let fetchSeq = 0;

    const isManager = computed(() => userStore.isSecretary() || userStore.isAdmin());
    const isTeacher = computed(() => userStore.isTeacher());
    const isClosedPeriod = computed(
      () => Number(formByClassroom.value.period_id) !== Number(userStore.academicPeriod?.id)
    );

    const canLoad = computed(() => {
      if (!isManager.value) return Boolean(formByClassroom.value.period_id);
      return Boolean(
        formByClassroom.value.period_id > 0 &&
          formByClassroom.value.study_program_id > 0 &&
          formByClassroom.value.cycle_id > 0
      );
    });

    const periodOptions = computed(() =>
      (periods.value || []).map((item) => ({
        ...item,
        label: `${item.name}${item.status === "SIN TERMINO" ? " (En curso)" : item.status ? " (Finalizado)" : ""}`,
      }))
    );

    const studyProgramOptions = computed(() => filtersData.value?.study_programs || []);

    const cycleOptions = computed(() => {
      const list = [...(filtersData.value?.cycles || [])];
      return list.sort((a, b) => {
        const ra = ROMAN_ORDER[String(a.name || "").trim().toUpperCase()] ?? 99;
        const rb = ROMAN_ORDER[String(b.name || "").trim().toUpperCase()] ?? 99;
        return ra - rb || Number(a.id) - Number(b.id);
      });
    });

    const toneByClassroom = computed(() => {
      const map = new Map();
      rawSchedules.value.forEach((item, idx) => {
        if (!map.has(item.id)) {
          map.set(item.id, idx % TONE_COUNT);
        }
      });
      return map;
    });

    const availableSections = computed(() => {
      const counts = new Map();
      rawSchedules.value.forEach((item) => {
        const secId = item.section?.id;
        const secName = item.section?.name;
        if (secId === undefined || secId === null) return;
        const blockCount = (item.days || []).length;
        if (!counts.has(secId)) {
          counts.set(secId, { id: secId, name: secName, count: 0 });
        }
        counts.get(secId).count += blockCount;
      });
      return Array.from(counts.values()).sort((a, b) =>
        String(a.name || "").localeCompare(String(b.name || ""))
      );
    });

    const filteredRawSchedules = computed(() =>
      rawSchedules.value.filter((item) => {
        if (selectedSectionFilter.value !== null && item.section?.id !== selectedSectionFilter.value) {
          return false;
        }
        if (onlyUnassigned.value && item.teacher) {
          return false;
        }
        return true;
      })
    );

    const summaryStats = computed(() => {
      let totalBlocks = 0;
      let totalMinutes = 0;
      let unassignedCourses = 0;
      rawSchedules.value.forEach((item) => {
        if (!item.teacher) unassignedCourses += 1;
        (item.days || []).forEach((d) => {
          totalBlocks += 1;
          const mins = parseTimeToMinutes(d.hour_end) - parseTimeToMinutes(d.hour_start);
          if (mins > 0) totalMinutes += mins;
        });
      });
      return {
        courses: rawSchedules.value.length,
        blocks: totalBlocks,
        hoursLabel: formatHoursTotal(totalMinutes),
        unassignedCourses,
      };
    });

    const courseLegendItems = computed(() =>
      filteredRawSchedules.value.map((item) => {
        let mins = 0;
        (item.days || []).forEach((d) => {
          const diff = parseTimeToMinutes(d.hour_end) - parseTimeToMinutes(d.hour_start);
          if (diff > 0) mins += diff;
        });
        return {
          ...item,
          tone: toneByClassroom.value.get(item.id) ?? 0,
          blocksCount: (item.days || []).length,
          hoursLabel: formatHoursTotal(mins),
        };
      })
    );

    const effectiveTimeRange = computed(() => {
      const cfgStart = filtersData.value?.hours?.start || "08:00";
      const cfgEnd = filtersData.value?.hours?.end || "22:00";
      const cfgStartHr = Math.floor(parseTimeToMinutes(cfgStart) / 60);
      const cfgEndHr = Math.ceil(parseTimeToMinutes(cfgEnd) / 60);
      const fullRange = { start: cfgStart, end: cfgEnd, isTrimmed: false };

      if (showFullHours.value || filteredRawSchedules.value.length === 0) {
        return fullRange;
      }

      let minMin = Infinity;
      let maxMin = -Infinity;
      filteredRawSchedules.value.forEach((item) => {
        (item.days || []).forEach((slot) => {
          const s = parseTimeToMinutes(slot.hour_start);
          const e = parseTimeToMinutes(slot.hour_end);
          if (s > 0 && s < minMin) minMin = s;
          if (e > 0 && e > maxMin) maxMin = e;
        });
      });

      if (!Number.isFinite(minMin) || !Number.isFinite(maxMin)) {
        return fullRange;
      }

      const trimStartHr = Math.max(cfgStartHr, Math.floor(minMin / 60) - 1);
      const trimEndHr = Math.min(cfgEndHr, Math.ceil(maxMin / 60) + 1);
      if (trimEndHr <= trimStartHr) {
        return fullRange;
      }

      const startStr = `${pad2(trimStartHr)}:00`;
      const endStr = `${pad2(trimEndHr)}:00`;
      const isTrimmed = startStr !== formatShortTime(cfgStart) || endStr !== formatShortTime(cfgEnd);
      return { start: startStr, end: endStr, isTrimmed };
    });

    const canTrimHours = computed(() => {
      if (filteredRawSchedules.value.length === 0) return false;
      const cfgStart = filtersData.value?.hours?.start || "08:00";
      const cfgEnd = filtersData.value?.hours?.end || "22:00";
      const cfgStartHr = Math.floor(parseTimeToMinutes(cfgStart) / 60);
      const cfgEndHr = Math.ceil(parseTimeToMinutes(cfgEnd) / 60);
      let minMin = Infinity;
      let maxMin = -Infinity;
      filteredRawSchedules.value.forEach((item) => {
        (item.days || []).forEach((slot) => {
          const s = parseTimeToMinutes(slot.hour_start);
          const e = parseTimeToMinutes(slot.hour_end);
          if (s > 0 && s < minMin) minMin = s;
          if (e > 0 && e > maxMin) maxMin = e;
        });
      });
      if (!Number.isFinite(minMin) || !Number.isFinite(maxMin)) return false;
      const trimStartHr = Math.max(cfgStartHr, Math.floor(minMin / 60) - 1);
      const trimEndHr = Math.min(cfgEndHr, Math.ceil(maxMin / 60) + 1);
      return trimStartHr > cfgStartHr || trimEndHr < cfgEndHr;
    });

    const filteredCalendarEvents = computed(() => {
      const highlight = highlightedClassroomId.value;
      return filteredRawSchedules.value.flatMap((item) => {
        const tone = toneByClassroom.value.get(item.id) ?? 0;
        return (item.days || []).map((daySlot) => {
          const dur = parseTimeToMinutes(daySlot.hour_end) - parseTimeToMinutes(daySlot.hour_start);
          const sizeClass = dur > 0 && dur <= 35 ? "sched-ev--tiny" : dur > 0 && dur <= 50 ? "sched-ev--short" : "";
          return {
            id: String(daySlot.id),
            daysOfWeek: [Number(daySlot.day)],
            startTime: String(daySlot.hour_start),
            endTime: String(daySlot.hour_end),
            title: item.course?.name || "",
            classNames: [
              "sched-tone-card",
              `sched-tone-${tone}`,
              sizeClass,
              highlight !== null && highlight !== item.id ? "sched-ev--dimmed" : "",
            ].filter(Boolean),
            extendedProps: {
              classroomId: item.id,
              course: item.course,
              cycle: item.cycle,
              section: item.section,
              studyProgram: item.study_program || null,
              shift: item.shift || null,
              participants: item.participants,
              teacher: item.teacher,
              dayNum: Number(daySlot.day),
              hourStart: String(daySlot.hour_start),
              hourEnd: String(daySlot.hour_end),
              tone,
            },
          };
        });
      });
    });

    const agendaByDay = computed(() => {
      const daysMap = filtersData.value?.days || {};
      const dayEntries = Object.entries(daysMap)
        .map(([k, name]) => ({ day: Number(k), name, items: [] }))
        .sort((a, b) => a.day - b.day);
      const byDay = new Map(dayEntries.map((d) => [d.day, d]));

      filteredRawSchedules.value.forEach((item) => {
        if (highlightedClassroomId.value !== null && highlightedClassroomId.value !== item.id) {
          return;
        }
        const tone = toneByClassroom.value.get(item.id) ?? 0;
        (item.days || []).forEach((slot) => {
          const dayKey = Number(slot.day);
          if (!byDay.has(dayKey)) return;
          const mins = parseTimeToMinutes(slot.hour_end) - parseTimeToMinutes(slot.hour_start);
          byDay.get(dayKey).items.push({
            scheduleDayId: Number(slot.id),
            day: dayKey,
            hour_start: formatShortTime(slot.hour_start),
            hour_end: formatShortTime(slot.hour_end),
            durationLabel: formatDuration(mins),
            classroomId: item.id,
            course: item.course,
            cycle: item.cycle,
            section: item.section,
            studyProgram: item.study_program || null,
            shift: item.shift || null,
            teacher: item.teacher,
            participants: item.participants,
            tone,
          });
        });
      });

      dayEntries.forEach((entry) => {
        entry.items.sort(
          (a, b) => parseTimeToMinutes(a.hour_start) - parseTimeToMinutes(b.hour_start)
        );
      });

      return dayEntries;
    });

    const syncCalendarEvents = () => {
      nextTick(() => {
        const api = refCalendar.value?.getApi?.();
        if (api) api.refetchEvents();
      });
    };

    const fetchSchedules = async () => {
      if (initialLoading.value || !canLoad.value) return;
      const seq = ++fetchSeq;
      loadingSchedules.value = true;
      try {
        const res = await ScheduleService.getSchedules(formByClassroom.value);
        if (seq !== fetchSeq) return;
        rawSchedules.value = Array.isArray(res.data) ? res.data : [];
        if (
          selectedSectionFilter.value !== null &&
          !rawSchedules.value.some((item) => item.section?.id === selectedSectionFilter.value)
        ) {
          selectedSectionFilter.value = null;
        }
        if (
          highlightedClassroomId.value !== null &&
          !rawSchedules.value.some((item) => item.id === highlightedClassroomId.value)
        ) {
          highlightedClassroomId.value = null;
        }
        syncCalendarEvents();
      } catch (err) {
        if (seq !== fetchSeq) return;
        console.error("Error occurred while fetching calendar events", err);
        toast.error("Ocurrió un error al cargar los eventos del calendario. Intente nuevamente.");
      } finally {
        if (seq === fetchSeq) loadingSchedules.value = false;
      }
    };

    const openEditSlot = (payload) => {
      if (loadingSchedules.value) return;
      if (isManager.value && isClosedPeriod.value) return;
      if (!isManager.value && !isTeacher.value) return;
      activeSchedule.value = payload;
      showScheduleModal.value = true;
    };

    const openAssignTeacherFor = (courseId, classroomId, teacherId) => {
      if (loadingSchedules.value || isClosedPeriod.value || !isManager.value) return;
      assignationSelected.value = {
        courseId: Number(courseId),
        classroomId: Number(classroomId),
        teacherId: teacherId !== null && teacherId !== undefined ? Number(teacherId) : -1,
      };
      showTeacherModal.value = true;
    };

    const openNewSchedule = (dayNum = 1, startStr = "", endStr = "") => {
      if (loadingSchedules.value || isClosedPeriod.value || !isManager.value) return;
      activeSchedule.value = {
        ...structuredClone(EMPTY_SCHEDULE),
        days: [{ id: 0, day: dayNum, hour_start: startStr, hour_end: endStr }],
      };
      showScheduleModal.value = true;
    };

    const calendarOptions = computed(() => {
      const startHour = effectiveTimeRange.value.start;
      const endHour = effectiveTimeRange.value.end;
      const hiddenDays = ALL_WEEK_DAYS.filter((day) => !daysEnabled.value.includes(day));
      const canEdit = isManager.value && !isClosedPeriod.value;

      return {
        plugins: [timeGridPlugin, interactionPlugin],
        height: "auto",
        initialView: "timeGridWeek",
        headerToolbar: false,
        allDaySlot: false,
        locale: "es",
        weekNumbers: false,
        fixedWeekCount: false,
        dayHeaderFormat: { weekday: "long" },
        slotLabelFormat: {
          hour: "2-digit",
          minute: "2-digit",
          hour12: false,
        },
        slotMinTime: `${startHour}:00`,
        slotMaxTime: `${endHour}:00`,
        eventMinHeight: 54,
        hiddenDays,
        eventOverlap: false,
        slotEventOverlap: false,
        events: (_info, successCallback) => {
          successCallback(filteredCalendarEvents.value);
        },
        eventContent(info) {
          const {
            event: {
              title,
              extendedProps: { section, teacher, course, classroomId, hourStart, hourEnd, studyProgram, shift },
            },
          } = info;
          const timeRange = `${formatShortTime(hourStart)} – ${formatShortTime(hourEnd)}`;
          const safeTitle = escapeHtml(title);
          const safeSec = escapeHtml(section?.name || "");
          const safeTeacher = teacher?.name ? escapeHtml(toTitleCase(teacher.name)) : "";
          const showCareer = isTeacher.value && Boolean(studyProgram?.name);
          const tooltipText = escapeHtml(
            showCareer
              ? `${title} · ${studyProgram.name} · Sección ${section?.name || "-"}${
                  shift?.name ? ` · Turno ${formatShiftLabel(shift.name)}` : ""
                } · ${timeRange}`
              : `${title} · Sección ${section?.name || "-"} · ${timeRange}${
                  teacher?.name ? ` · Docente: ${toTitleCase(teacher.name)}` : " · Sin docente asignado"
                }`
          );
          const careerRowHtml = showCareer
            ? `<div class="sched-ev-career" style="--career-accent:${getCareerAccent(studyProgram.id, studyProgram.name)}">
                <span class="sched-ev-career-dot"></span>
                <span class="sched-ev-career-name">${escapeHtml(studyProgram.name)}</span>
              </div>`
            : "";

          const editBtnHtml =
            canEdit && teacher
              ? `<button type="button" class="assign-teacher assign-teacher-btn" title="Cambiar docente" data-course-id="${course.id}" data-section-id="${section.id}" data-classroom-id="${classroomId}" data-teacher-id="${teacher.id}">
                  <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 7H6a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2v-1"/><path d="M20.385 6.585a2.1 2.1 0 0 0-2.97-2.97L9 12v3h3l8.385-8.415zM16 5l3 3"/></svg>
                </button>`
              : "";

          const teacherRowHtml = teacher
            ? `<div class="sched-ev-teacher">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0"><circle cx="12" cy="7" r="4"/><path d="M6 21v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/></svg>
                <span class="sched-ev-teacher-name">${safeTeacher}</span>
              </div>`
            : canEdit
              ? `<button type="button" class="assign-teacher sched-ev-missing" title="Asignar docente" data-course-id="${course.id}" data-section-id="${section.id}" data-classroom-id="${classroomId}" data-teacher-id="-1">
                  <svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                  <span>Asignar docente</span>
                </button>`
              : `<div class="sched-ev-missing" style="cursor:default">Sin docente</div>`;

          return {
            html: `
              <div class="sched-ev" title="${tooltipText}">
                <div class="sched-ev-top">
                  <div class="sched-ev-meta">
                    <span class="sched-ev-time">${escapeHtml(timeRange)}</span>
                    ${safeSec ? `<span class="sched-ev-sec">Sec. ${safeSec}</span>` : ""}
                  </div>
                  ${editBtnHtml}
                </div>
                <div class="sched-ev-title">${safeTitle}</div>
                ${showCareer ? careerRowHtml : teacherRowHtml}
              </div>
            `,
          };
        },
        eventDidMount(info) {
          info.el.querySelectorAll(".assign-teacher").forEach((btn) => {
            btn.addEventListener("click", (ev) => {
              ev.stopPropagation();
              if (isClosedPeriod.value || loadingSchedules.value) return;
              const courseId = parseInt(btn.getAttribute("data-course-id"), 10);
              const classroomId = parseInt(btn.getAttribute("data-classroom-id"), 10);
              const teacherId = parseInt(btn.getAttribute("data-teacher-id"), 10);
              openAssignTeacherFor(courseId, classroomId, teacherId);
            });
          });
        },
        dateClick(info) {
          if (!isManager.value || isClosedPeriod.value || loadingSchedules.value) return;
          const startDate = new Date(info.date);
          const endDate = new Date(info.date);
          endDate.setHours(endDate.getHours() + 2);
          const startStr = `${pad2(startDate.getHours())}:${pad2(startDate.getMinutes())}`;
          const endStr = `${pad2(endDate.getHours())}:${pad2(endDate.getMinutes())}`;
          openNewSchedule(startDate.getDay(), startStr, endStr);
        },
        eventClick({ event }) {
          if (loadingSchedules.value) return;
          const ep = event.extendedProps;
          openEditSlot({
            id: ep.classroomId,
            days: [
              {
                id: Number(event.id),
                day: ep.dayNum,
                hour_start: formatShortTime(ep.hourStart),
                hour_end: formatShortTime(ep.hourEnd),
              },
            ],
            course: ep.course,
            cycle: ep.cycle,
            section: ep.section,
            participants: ep.participants,
            teacher: ep.teacher,
          });
        },
      };
    });

    const loadInitialData = () => {
      initialLoading.value = true;
      ScheduleService.getFilters()
        .then((res) => {
          filtersData.value = res.data;
          if (periods.value.length > 0 && !formByClassroom.value.period_id) {
            formByClassroom.value.period_id = periods.value[0].id;
          }
          daysEnabled.value = Object.keys(res.data?.days || {}).map(Number);
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          initialLoading.value = false;
          if (canLoad.value) fetchSchedules();
        });
    };

    const loadPeriods = () => {
      periodsLoading.value = true;
      AcademicPeriodService.getList()
        .then((res) => {
          periods.value = res.data || [];
          if (!formByClassroom.value.period_id && periods.value.length > 0) {
            formByClassroom.value.period_id = periods.value[0].id;
          }
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          periodsLoading.value = false;
        });
    };

    const handleDownloadSelf = async () => {
      downloadingSelf.value = true;
      ScheduleService.downloadSchedule("pdf", formByClassroom.value)
        .then((res) => {
          downloadFile(res);
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          downloadingSelf.value = false;
        });
    };

    onMounted(() => {
      loadInitialData();
      loadPeriods();
    });

    watch(() => formByClassroom.value.period_id, () => {
      rawSchedules.value = [];
      selectedSectionFilter.value = null;
      highlightedClassroomId.value = null;
      onlyUnassigned.value = false;
      showFullHours.value = false;
      fetchSchedules();
    });
    watch(() => formByClassroom.value.study_program_id, () => {
      rawSchedules.value = [];
      selectedSectionFilter.value = null;
      highlightedClassroomId.value = null;
      onlyUnassigned.value = false;
      showFullHours.value = false;
      fetchSchedules();
    });
    watch(() => formByClassroom.value.cycle_id, () => {
      rawSchedules.value = [];
      selectedSectionFilter.value = null;
      highlightedClassroomId.value = null;
      onlyUnassigned.value = false;
      showFullHours.value = false;
      fetchSchedules();
    });

    watch([selectedSectionFilter, highlightedClassroomId, onlyUnassigned], () => {
      syncCalendarEvents();
    });

    const toggleHighlightClassroom = (classroomId) => {
      highlightedClassroomId.value =
        highlightedClassroomId.value === classroomId ? null : classroomId;
    };

    const renderAgendaView = () =>
      h("div", { class: "sched-agenda-wrap" }, [
        h(
          "div",
          { class: "sched-agenda-grid" },
          agendaByDay.value.map((dayGroup) =>
            h("div", { key: dayGroup.day, class: "sched-day-col" }, [
              h("div", { class: "sched-day-head" }, [
                h("span", { class: "sched-day-name" }, dayGroup.name),
                h(
                  "span",
                  { class: "sched-day-count" },
                  `${dayGroup.items.length} ${dayGroup.items.length === 1 ? "bloque" : "bloques"}`
                ),
              ]),
              h("div", { class: "sched-day-body" }, [
                dayGroup.items.length === 0
                  ? h("div", { class: "sched-day-empty" }, "Sin clases programadas")
                  : dayGroup.items.map((slot) =>
                      h(
                        "div",
                        {
                          key: slot.scheduleDayId,
                          class: `sched-agenda-item sched-tone-card sched-tone-${slot.tone}`,
                          onClick: () =>
                            openEditSlot({
                              id: slot.classroomId,
                              days: [
                                {
                                  id: slot.scheduleDayId,
                                  day: slot.day,
                                  hour_start: slot.hour_start,
                                  hour_end: slot.hour_end,
                                },
                              ],
                              course: slot.course,
                              cycle: slot.cycle,
                              section: slot.section,
                              participants: slot.participants,
                              teacher: slot.teacher,
                            }),
                        },
                        [
                          h("div", { class: "sched-agenda-item-top" }, [
                            h(
                              "span",
                              { class: "sched-agenda-time" },
                              `${slot.hour_start} – ${slot.hour_end}${
                                slot.durationLabel ? ` · ${slot.durationLabel}` : ""
                              }`
                            ),
                            h("span", { class: "sched-ev-sec" }, `Sec. ${slot.section?.name || "-"}`),
                          ]),
                          h("div", { class: "sched-agenda-course" }, slot.course?.name || ""),
                          isTeacher.value && slot.studyProgram?.name
                            ? h("div", { class: "sched-agenda-career" }, [
                                renderCareerPill(slot.studyProgram.name, slot.studyProgram.id, { small: true }),
                                slot.shift?.name
                                  ? h("span", { class: "sched-agenda-shift" }, `Turno ${formatShiftLabel(slot.shift.name)}`)
                                  : null,
                              ])
                            : null,
                          isTeacher.value && slot.studyProgram?.name
                            ? null
                            : h("div", { class: "sched-agenda-footer" }, [
                            slot.teacher?.name
                              ? h("div", { class: "sched-ev-teacher", style: { marginTop: 0, paddingTop: 0 } }, [
                                  h(VIcon, { icon: "tabler-user", size: "14" }),
                                  h("span", { class: "sched-ev-teacher-name" }, toTitleCase(slot.teacher.name)),
                                ])
                              : h("span", { class: "sched-ev-missing", style: { marginTop: 0 } }, "Sin docente"),
                            isManager.value && !isClosedPeriod.value
                              ? h(
                                  VBtn,
                                  {
                                    size: "x-small",
                                    variant: "tonal",
                                    color: slot.teacher ? "primary" : "warning",
                                    class: "text-none",
                                    prependIcon: slot.teacher ? "tabler-edit" : "tabler-user-plus",
                                    text: slot.teacher ? "Docente" : "Asignar",
                                    onClick: (ev) => {
                                      ev.stopPropagation();
                                      openAssignTeacherFor(
                                        slot.course.id,
                                        slot.classroomId,
                                        slot.teacher ? slot.teacher.id : -1
                                      );
                                    },
                                  }
                                )
                              : null,
                          ]),
                        ]
                      )
                    ),
              ]),
            ])
          )
        ),
      ]);

    const renderCourseLegend = () => {
      if (courseLegendItems.value.length === 0) return null;
      return h("div", { class: "sched-legend-wrap" }, [
        h("div", { class: "sched-legend-head" }, [
          h("div", null, [
            h("div", { class: "sched-legend-title" }, "Resumen de cursos programados"),
            h(
              "div",
              { class: "sched-legend-sub" },
              "Haz clic en un curso para resaltarlo en el horario."
            ),
          ]),
          highlightedClassroomId.value !== null
            ? h(VBtn, {
                size: "x-small",
                variant: "tonal",
                color: "primary",
                class: "text-none",
                prependIcon: "tabler-x",
                text: "Mostrar todos los cursos",
                onClick: () => (highlightedClassroomId.value = null),
              })
            : null,
        ]),
        h(
          "div",
          { class: "sched-legend-grid" },
          courseLegendItems.value.map((item) => {
            const isSelected = highlightedClassroomId.value === item.id;
            return h(
              "div",
              {
                key: item.id,
                class: `sched-legend-card sched-tone-${item.tone}${
                  isSelected ? " sched-legend-card--active" : ""
                }`,
                onClick: () => toggleHighlightClassroom(item.id),
              },
              [
                h("div", { class: "sched-legend-info" }, [
                  h("div", { class: "sched-legend-course" }, item.course?.name || ""),
                  isTeacher.value && item.study_program?.name
                    ? h("div", { style: { marginTop: "6px" } }, [
                        renderCareerPill(item.study_program.name, item.study_program.id, { small: true }),
                      ])
                    : null,
                  h("div", { class: "sched-legend-meta" }, [
                    h(
                      VChip,
                      { size: "x-small", color: "primary", variant: "tonal" },
                      { default: () => `Sección ${item.section?.name || "-"}` }
                    ),
                    isTeacher.value && item.cycle?.name
                      ? h(
                          VChip,
                          { size: "x-small", color: "secondary", variant: "tonal" },
                          { default: () => `Ciclo ${item.cycle.name}` }
                        )
                      : null,
                    isTeacher.value && item.shift?.name
                      ? h(
                          VChip,
                          { size: "x-small", color: "info", variant: "tonal" },
                          { default: () => formatShiftLabel(item.shift.name) }
                        )
                      : null,
                    h(
                      "span",
                      null,
                      `${item.blocksCount} ${item.blocksCount === 1 ? "bloque" : "bloques"} · ${item.hoursLabel}/sem`
                    ),
                  ]),
                  isTeacher.value
                    ? null
                    : item.teacher?.name
                    ? h("div", { class: "sched-legend-teacher" }, [
                        h(VIcon, { icon: "tabler-user", size: "14" }),
                        h("span", null, toTitleCase(item.teacher.name)),
                      ])
                    : h("div", { class: "sched-legend-teacher sched-legend-teacher--missing" }, [
                        h(VIcon, { icon: "tabler-alert-triangle", size: "14" }),
                        h("span", null, "Sin docente asignado"),
                      ]),
                ]),
                isManager.value && !isClosedPeriod.value
                  ? h(VBtn, {
                      size: "x-small",
                      variant: item.teacher ? "text" : "tonal",
                      color: item.teacher ? "primary" : "warning",
                      class: "text-none flex-shrink-0",
                      icon: item.teacher ? "tabler-user-edit" : "tabler-user-plus",
                      title: item.teacher ? "Cambiar docente" : "Asignar docente",
                      onClick: (ev) => {
                        ev.stopPropagation();
                        openAssignTeacherFor(
                          item.course.id,
                          item.id,
                          item.teacher ? item.teacher.id : -1
                        );
                      },
                    })
                  : isTeacher.value
                    ? h(VBtn, {
                        size: "x-small",
                        variant: "tonal",
                        color: "primary",
                        class: "text-none flex-shrink-0",
                        prependIcon: "tabler-users",
                        text: `${(item.participants || []).length}`,
                        title: "Ver estudiantes",
                        onClick: (ev) => {
                          ev.stopPropagation();
                          openEditSlot({
                            id: item.id,
                            days: item.days || [],
                            course: item.course,
                            cycle: item.cycle,
                            section: item.section,
                            participants: item.participants,
                            teacher: item.teacher,
                          });
                        },
                      })
                    : null,
              ]
            );
          })
        ),
      ]);
    };

    return () => {
      if (initialLoading.value) {
        return h("div", { class: "mt-4 w-100" }, [
          h(VRow, null, {
            default: () => [
              h(VCol, { cols: "12" }, {
                default: () => h(VSkeletonLoader, { class: "w-100", type: "article" }),
              }),
              h(VCol, { cols: "12" }, {
                default: () => h(VSkeletonLoader, { class: "w-100", type: "table" }),
              }),
            ],
          }),
        ]);
      }

      const selectedCourseName =
        highlightedClassroomId.value !== null
          ? rawSchedules.value.find((c) => c.id === highlightedClassroomId.value)?.course?.name
          : null;

      return h("div", { class: "sched-page" }, [
        /* Top Control Card: Header + Actions + Filters */
        h(VCard, { flat: true, class: "sched-card" }, {
          default: () => [
            h("div", { class: "sched-header" }, [
              h("div", { class: "sched-header-left" }, [
                h("div", { class: "sched-header-icon" }, [
                  h(VIcon, { icon: "tabler-calendar-time", size: "24" }),
                ]),
                h("div", null, [
                  h("h1", { class: "sched-header-title" }, "Horarios académicos"),
                  h(
                    "p",
                    { class: "sched-header-sub" },
                    isManager.value
                      ? "Configura y visualiza los horarios y docentes por programa de estudios y ciclo."
                      : "Consulta tu horario semanal de clases y descarga tu reporte en PDF."
                  ),
                ]),
              ]),
              h("div", { class: "sched-header-actions" }, [
                isManager.value && isClosedPeriod.value && canLoad.value
                  ? h("span", { class: "sched-closed-badge" }, [
                      h(VIcon, { icon: "tabler-lock", size: "15" }),
                      h("span", null, "Periodo finalizado (solo lectura)"),
                    ])
                  : null,
                isManager.value
                  ? [
                      h(VBtn, {
                        color: "primary",
                        variant: "flat",
                        class: "text-none",
                        prependIcon: "tabler-calendar-plus",
                        text: "Asignar horario",
                        disabled: !canLoad.value || isClosedPeriod.value || loadingSchedules.value,
                        onClick: () => openNewSchedule(),
                      }),
                      h(VBtn, {
                        color: "primary",
                        variant: "tonal",
                        class: "text-none",
                        prependIcon: "tabler-user-check",
                        text: "Asignar docente",
                        disabled: !canLoad.value || isClosedPeriod.value || loadingSchedules.value,
                        onClick: () => {
                          assignationSelected.value = null;
                          showTeacherModal.value = true;
                        },
                      }),
                      h(VBtn, {
                        color: "secondary",
                        variant: "outlined",
                        class: "text-none",
                        prependIcon: "tabler-download",
                        text: "Descargar PDF",
                        disabled: !canLoad.value || loadingSchedules.value,
                        onClick: () => (showDownloadModal.value = true),
                      }),
                    ]
                  : h(VBtn, {
                      color: "primary",
                      variant: "outlined",
                      class: "text-none",
                      prependIcon: "tabler-download",
                      text: "Descargar PDF",
                      disabled: !canLoad.value || loadingSchedules.value,
                      loading: downloadingSelf.value,
                      onClick: handleDownloadSelf,
                    }),
              ]),
            ]),
            h("div", { class: "sched-filters" }, [
              h(VRow, { align: "end" }, {
                default: () => [
                  h(VCol, { cols: "12", sm: "6", md: isManager.value ? "3" : "4" }, {
                    default: () =>
                      h(AppSelect, {
                        modelValue: formByClassroom.value.period_id,
                        "onUpdate:modelValue": (val) => (formByClassroom.value.period_id = val),
                        items: periodOptions.value,
                        disabled: loadingSchedules.value,
                        loading: periodsLoading.value,
                        itemValue: "id",
                        itemTitle: "label",
                        label: "Periodo académico",
                        hideDetails: true,
                      }),
                  }),
                  isManager.value
                    ? [
                        h(VCol, { cols: "12", sm: "6", md: "6" }, {
                          default: () =>
                            h(AppAutocomplete, {
                              modelValue: formByClassroom.value.study_program_id,
                              "onUpdate:modelValue": (val) => (formByClassroom.value.study_program_id = val),
                              items: studyProgramOptions.value,
                              disabled: loadingSchedules.value,
                              itemValue: "id",
                              itemTitle: "name",
                              label: "Programa de estudios / Carrera",
                              placeholder: "Selecciona o escribe para buscar...",
                              clearable: true,
                              hideDetails: true,
                            }),
                        }),
                        h(VCol, { cols: "12", sm: "6", md: "3" }, {
                          default: () =>
                            h(AppSelect, {
                              modelValue: formByClassroom.value.cycle_id,
                              "onUpdate:modelValue": (val) => (formByClassroom.value.cycle_id = val),
                              items: cycleOptions.value,
                              disabled: loadingSchedules.value,
                              itemValue: "id",
                              itemTitle: "name",
                              label: "Semestre / Ciclo",
                              placeholder: "Selecciona ciclo",
                              clearable: true,
                              hideDetails: true,
                            }),
                        }),
                      ]
                    : null,
                ],
              }),
            ]),
          ],
        }),

        /* Schedule Workspace Card */
        h(VCard, { flat: true, class: "sched-card" }, {
          default: () => {
            if (!canLoad.value) {
              return h("div", { class: "sched-empty" }, [
                h("div", { class: "sched-empty-icon" }, [
                  h(VIcon, { icon: "tabler-calendar-search", size: "32" }),
                ]),
                h("h2", { class: "sched-empty-title" }, "Selecciona una carrera y un ciclo para ver el horario"),
                h(
                  "p",
                  { class: "sched-empty-desc" },
                  "Elige el periodo académico, el programa de estudios y el semestre arriba para visualizar y gestionar los bloques horarios semanales."
                ),
                h("div", { class: "sched-steps" }, [
                  h(
                    "span",
                    {
                      class: `sched-step${formByClassroom.value.period_id > 0 ? " sched-step--done" : ""}`,
                    },
                    [
                      h(VIcon, {
                        icon: formByClassroom.value.period_id > 0 ? "tabler-circle-check" : "tabler-circle-1",
                        size: "16",
                      }),
                      h("span", null, "1. Periodo"),
                    ]
                  ),
                  h(
                    "span",
                    {
                      class: `sched-step${formByClassroom.value.study_program_id > 0 ? " sched-step--done" : ""}`,
                    },
                    [
                      h(VIcon, {
                        icon:
                          formByClassroom.value.study_program_id > 0
                            ? "tabler-circle-check"
                            : "tabler-circle-2",
                        size: "16",
                      }),
                      h("span", null, "2. Programa de estudios"),
                    ]
                  ),
                  h(
                    "span",
                    {
                      class: `sched-step${formByClassroom.value.cycle_id > 0 ? " sched-step--done" : ""}`,
                    },
                    [
                      h(VIcon, {
                        icon: formByClassroom.value.cycle_id > 0 ? "tabler-circle-check" : "tabler-circle-3",
                        size: "16",
                      }),
                      h("span", null, "3. Ciclo"),
                    ]
                  ),
                ]),
              ]);
            }

            return [
              loadingSchedules.value
                ? h(VProgressLinear, { color: "primary", height: "3", indeterminate: true })
                : null,

              /* KPI + Section Filter + View Switcher Bar */
              h("div", { class: "sched-toolbar" }, [
                h("div", { class: "sched-stats" }, [
                  h("span", { class: "sched-stat-pill" }, [
                    h(VIcon, { icon: "tabler-book-2", size: "15" }),
                    h("span", null, `${summaryStats.value.courses} cursos`),
                  ]),
                  h("span", { class: "sched-stat-pill" }, [
                    h(VIcon, { icon: "tabler-clock-hour-4", size: "15" }),
                    h("span", null, `${summaryStats.value.blocks} bloques · ${summaryStats.value.hoursLabel}/sem`),
                  ]),
                  isManager.value && summaryStats.value.courses > 0
                    ? summaryStats.value.unassignedCourses > 0
                      ? h(
                          "button",
                          {
                            type: "button",
                            class: "sched-stat-pill sched-stat-pill--warn",
                            title: "Filtrar solo cursos sin docente asignado",
                            onClick: () => (onlyUnassigned.value = !onlyUnassigned.value),
                          },
                          [
                            h(VIcon, { icon: "tabler-alert-triangle", size: "15" }),
                            h(
                              "span",
                              null,
                              onlyUnassigned.value
                                ? `Mostrando ${summaryStats.value.unassignedCourses} sin docente (quitar filtro)`
                                : `${summaryStats.value.unassignedCourses} sin docente`
                            ),
                          ]
                        )
                      : h("span", { class: "sched-stat-pill sched-stat-pill--ok" }, [
                          h(VIcon, { icon: "tabler-circle-check", size: "15" }),
                          h("span", null, "Todos con docente"),
                        ])
                    : null,
                ]),
                h("div", { class: "sched-controls-right" }, [
                  availableSections.value.length > 1
                    ? h("div", { class: "sched-pill-group" }, [
                        h(
                          "button",
                          {
                            type: "button",
                            class: `sched-pill-btn${selectedSectionFilter.value === null ? " sched-pill-btn--active" : ""}`,
                            onClick: () => (selectedSectionFilter.value = null),
                          },
                          `Todas (${summaryStats.value.blocks})`
                        ),
                        ...availableSections.value.map((sec) =>
                          h(
                            "button",
                            {
                              key: sec.id,
                              type: "button",
                              class: `sched-pill-btn${selectedSectionFilter.value === sec.id ? " sched-pill-btn--active" : ""}`,
                              onClick: () => (selectedSectionFilter.value = sec.id),
                            },
                            `Sec. ${sec.name} (${sec.count})`
                          )
                        ),
                      ])
                    : null,
                  viewMode.value === "week" && canTrimHours.value
                    ? h(VBtn, {
                        size: "small",
                        variant: "tonal",
                        color: "secondary",
                        class: "text-none",
                        prependIcon: showFullHours.value ? "tabler-arrows-minimize" : "tabler-arrows-maximize",
                        text: showFullHours.value ? "Ajustar horas" : "Ver jornada completa",
                        onClick: () => (showFullHours.value = !showFullHours.value),
                      })
                    : null,
                  h("div", { class: "sched-pill-group" }, [
                    h(
                      "button",
                      {
                        type: "button",
                        class: `sched-pill-btn${viewMode.value === "week" ? " sched-pill-btn--active" : ""}`,
                        onClick: () => {
                          viewMode.value = "week";
                          syncCalendarEvents();
                        },
                      },
                      [h(VIcon, { icon: "tabler-layout-grid", size: "15" }), h("span", null, "Semanal")]
                    ),
                    h(
                      "button",
                      {
                        type: "button",
                        class: `sched-pill-btn${viewMode.value === "agenda" ? " sched-pill-btn--active" : ""}`,
                        onClick: () => (viewMode.value = "agenda"),
                      },
                      [h(VIcon, { icon: "tabler-list-details", size: "15" }), h("span", null, "Por día")]
                    ),
                  ]),
                ]),
              ]),

              /* Contextual Tip / Active Filter Strip */
              isManager.value && !isClosedPeriod.value
                ? h("div", { class: "sched-tip-bar" }, [
                    h("div", { class: "sched-tip-left" }, [
                      h(VIcon, { icon: "tabler-bulb", size: "16", color: "primary" }),
                      h(
                        "span",
                        null,
                        viewMode.value === "week"
                          ? "Haz clic en un espacio libre del calendario para crear un bloque, o en cualquier clase para editarla o cambiar su docente."
                          : "Haz clic en una tarjeta para editar el bloque horario, o usa el botón Docente para asignar profesor."
                      ),
                    ]),
                    selectedCourseName
                      ? h(
                          "button",
                          {
                            type: "button",
                            class: "sched-filter-chip",
                            onClick: () => (highlightedClassroomId.value = null),
                          },
                          [
                            h("span", null, `Resaltando: ${selectedCourseName}`),
                            h(VIcon, { icon: "tabler-x", size: "14" }),
                          ]
                        )
                      : null,
                  ])
                : null,

              /* Empty state if 0 blocks exist */
              !loadingSchedules.value && rawSchedules.value.length === 0
                ? h("div", { class: "sched-empty", style: { paddingBlock: "36px 18px" } }, [
                    h("div", { class: "sched-empty-icon" }, [
                      h(VIcon, { icon: "tabler-calendar-off", size: "30" }),
                    ]),
                    h("h3", { class: "sched-empty-title" }, "Aún no hay horarios registrados aquí"),
                    h(
                      "p",
                      { class: "sched-empty-desc" },
                      isManager.value && !isClosedPeriod.value
                        ? "Puedes empezar creando un bloque horario desde el botón de abajo o haciendo clic directamente sobre una hora en el calendario."
                        : "No se encontraron clases programadas para este periodo."
                    ),
                    isManager.value && !isClosedPeriod.value
                      ? h(VBtn, {
                          color: "primary",
                          variant: "flat",
                          class: "text-none mt-1",
                          prependIcon: "tabler-calendar-plus",
                          text: "Crear primer bloque horario",
                          onClick: () => openNewSchedule(),
                        })
                      : null,
                  ])
                : null,

              /* Main Schedule View: Weekly Grid OR Agenda by Day */
              viewMode.value === "week"
                ? h("div", { class: "sched-cal-wrap" }, [
                    h(FullCalendar, {
                      id: "content-calendar",
                      ref: refCalendar,
                      options: calendarOptions.value,
                    }),
                  ])
                : renderAgendaView(),

              /* Interactive Course Summary Legend */
              renderCourseLegend(),
            ];
          },
        }),

        /* Modals — exact same logic and contracts */
        canLoad.value && isManager.value
          ? h(AssignSchedule, {
              show: showScheduleModal.value,
              schedule: activeSchedule.value,
              formByClassroom: formByClassroom.value,
              daysAvailable: filtersData.value?.days || {},
              onClose: () => (showScheduleModal.value = false),
              onUpdateCalendar: fetchSchedules,
            })
          : null,

        canLoad.value && isManager.value
          ? h(AssignTeacher, {
              show: showTeacherModal.value,
              formByClassroom: formByClassroom.value,
              assignationSelected: assignationSelected.value,
              onSubmit: fetchSchedules,
              onClose: () => {
                showTeacherModal.value = false;
                assignationSelected.value = null;
              },
            })
          : null,

        canLoad.value && isTeacher.value
          ? h(StudentListForSchedule, {
              show: showScheduleModal.value,
              schedule: activeSchedule.value,
              onClose: () => (showScheduleModal.value = false),
            })
          : null,

        canLoad.value && isManager.value
          ? h(DownloadScheduleReport, {
              show: showDownloadModal.value,
              formFilters: formByClassroom.value,
              onClose: () => (showDownloadModal.value = false),
            })
          : null,
      ]);
    };
  },
});

if (typeof routeBlock === "function") {
  routeBlock(SchedulesPage);
}

export { SchedulesPage as default };
