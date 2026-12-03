import {
  aH as api,
  d as defineComponent,
  l as ref,
  J as computed,
  G as watch,
  cd as onMounted,
  df as onBeforeUnmount,
  h,
  W as VBtn,
  L as VCard,
  ay as VCardText,
  aB as toast,
  aA as confirmDialog,
  a0 as pushScopeId,
  a1 as popScopeId,
  D as _export_sfc,
} from "./index-8c561bc9.js";
import { V as VTooltip } from "./VTooltip-fbe42811.js";
import { V as VAlert } from "./VAlert-48fed47d.js";

class EvaluationService {
  static async getEvaluationGroupList(id) {
    return await api.get(`/tenant/evaluation-group/list/${id}`);
  }
  static async updateEvaluationGroup(payload) {
    return await api.post("/tenant/evaluation-group/set", payload);
  }
  static async getCapacityList(classroomId) {
    return await api.get(`/tenant/capacity/list/${classroomId}`);
  }
  static async getCapacityIndicatorList(classroomId) {
    return await api.get(`/tenant/capacity/list/${classroomId}`);
  }
  static async getNotesList(payload) {
    return await api.post("/tenant/note/list", payload);
  }
  static async getEvaluationRecord(classroomId, capacityId) {
    return await api.post("/tenant/note/report", { classroom_id: classroomId, capacity_id: capacityId });
  }
  static async updateRecoveryScores(classroomId, notes) {
    return await api.post("/tenant/note/save-recovery", { classroom_id: classroomId, notes });
  }
  static async saveDirectGrades(classroomId, grades) {
    return await api.post("/tenant/note/save-direct", { classroom_id: classroomId, grades });
  }
  static async clearStudent(classroomId, studentId) {
    return await api.post("/tenant/note/clear-student", { classroom_id: classroomId, student_id: studentId });
  }
  static async downloadEvaluationRecord(format, classroomId, options) {
    const endpoint = options != null && options.wide ? "evaluation-record-wide" : "evaluation-record";
    const capParam = options != null && options.capacity_id ? `&capacity_id=${options.capacity_id}` : "";
    const res = await api.getBlob(`/tenant/export/execute/${endpoint}/${format}?classroom_id=${classroomId}${capParam}`);
    const ct = String((res && res.headers && res.headers["content-type"]) || "");
    if (ct.includes("application/json") && res && res.data instanceof Blob) {
      let msg = "No se pudo generar el reporte.";
      try {
        const parsed = JSON.parse(await res.data.text());
        if (parsed && parsed.message) msg = parsed.message;
      } catch {}
      throw new Error(msg);
    }
    return res;
  }
  static async downloadOfficialGradeAct(format, classroomId) {
    const res = await api.getBlob(`/tenant/export/execute/official-grade-act/${format}?classroom_id=${classroomId}`);
    const ct = String((res && res.headers && res.headers["content-type"]) || "");
    if (ct.includes("application/json") && res && res.data instanceof Blob) {
      let msg = "No se pudo generar el acta de notas.";
      try {
        const parsed = JSON.parse(await res.data.text());
        if (parsed && parsed.message) msg = parsed.message;
      } catch {}
      throw new Error(msg);
    }
    return res;
  }
  static async createCapacity(payload) {
    return await api.post("/tenant/capacity/create", payload);
  }
  static async updateCapacity(id, payload) {
    return await api.put(`/tenant/capacity/update/${id}`, payload);
  }
  static async createCapacityWithIndicators(payload) {
    return await api.post("/tenant/capacity/create/with-indicators", payload);
  }
  static async updateCapacityWithIndicators(id, payload) {
    return await api.put(`/tenant/capacity/update/with-indicators/${id}`, payload);
  }
  static async deleteCapacity(id) {
    return await api.delete(`/tenant/capacity/delete/${id}`);
  }
  static async sortCapacity(id, position) {
    return await api.put(`/tenant/capacity/sort/${id}/${position}`);
  }
  static async createIndicator(payload) {
    return await api.post("/tenant/capacity/create/indicator", payload);
  }
  static async updateIndicator(id, payload) {
    return await api.put(`/tenant/capacity/update/indicator/${id}`, payload);
  }
  static async deleteIndicator(id) {
    return await api.delete(`/tenant/capacity/delete/indicator/${id}`);
  }
  static async sortIndicator(id, position) {
    return await api.put(`/tenant/capacity/sort/indicator/${id}/${position}`);
  }
}

const withScope = (fn) => {
  pushScopeId("data-v-b7a48be8");
  const out = fn();
  popScopeId();
  return out;
};

const PASSING_MIN = 13;
const RECOVERY_MIN = 10;
const round2 = (v) => Math.round((Number(v) + 1e-12) * 100) / 100;
const hasAtMost2Decimals = (v) => {
  const n = Number(v);
  return Number.isFinite(n) && Math.abs(n * 100 - Math.round(n * 100)) < 1e-6;
};
const formatDecimal = (v) => (Number.isFinite(Number(v)) ? String(round2(v)) : "-");
const normalizeGradeStr = (val) => {
  if (val === null || val === undefined) return "";
  return String(val).replace(/,/g, ".").replace(/\s+/g, "").trim();
};
const isValidGradeStr = (str) => {
  if (str === "") return true;
  if (!/^\d{1,2}(\.\d{1,2})?$/.test(str)) return false;
  const num = Number(str);
  return Number.isFinite(num) && num >= 0 && num <= 20 && hasAtMost2Decimals(num);
};

const EvaluationControlTableDef = defineComponent({
  __name: "EvaluationControlTable",
  props: {
    record: null,
    classroomId: null,
    enableEditing: { type: Boolean, default: false },
  },
  emits: ["updated"],
  setup(props, { emit }) {
    const localRecord = ref(props.record || null);
    const recoverDraft = ref({});
    const savingRecovery = ref(false);
    const recoveryError = ref(null);

    const directDraft = ref({});
    const savingGrades = ref(false);
    const gradesError = ref(null);
    const clearingStudentId = ref(null);

    watch(
      () => props.record,
      (nextVal) => {
        localRecord.value = nextVal || null;
        directDraft.value = {};
        recoverDraft.value = {};
        gradesError.value = null;
        recoveryError.value = null;
        clearingStudentId.value = null;
      }
    );

    const effectiveClassroomId = computed(() => props.classroomId || localRecord.value?.classroomId || null);
    const canEditRecovery = computed(
      () => Boolean(props.enableEditing && localRecord.value?.canEditRecovery === true)
    );

    const capacities = computed(() =>
      (localRecord.value?.capacities ?? []).map((cap) => {
        const indicators = (cap.indicators ?? []).map((ind) => ({
          ...ind,
          screenSpan: ind.contents.length + 1,
        }));
        return {
          ...cap,
          indicators,
          screenSpan: indicators.reduce((sum, ind) => sum + ind.screenSpan, 0),
        };
      })
    );

    const students = computed(() => localRecord.value?.students ?? []);
    const totalColSpan = computed(
      () => (props.enableEditing ? 5 : 4) + capacities.value.reduce((acc, cap) => acc + cap.screenSpan, 0)
    );

    const metaItems = computed(() => {
      const rec = localRecord.value;
      if (!rec || !rec.classroomColumns) return [];
      return Object.entries(rec.classroomColumns).map(([k, label]) => ({
        label,
        value: (rec.classroomRows && rec.classroomRows[k]) ?? "-",
      }));
    });

    const hasIndicators = computed(() => capacities.value.some((cap) => cap.indicators.length > 0));

    const directFieldMap = computed(() => {
      const map = {};
      for (const cap of capacities.value) {
        for (const ind of cap.indicators) {
          for (const wk of ind.weeks || []) {
            for (const item of wk.contents || []) {
              if (item && item.isGradeField && item.fieldId) {
                map[String(item.id)] = {
                  key: String(item.id),
                  fieldId: Number(item.fieldId),
                  label: item.label,
                  title: item.title,
                };
              }
            }
          }
        }
      }
      return map;
    });

    const hasDirectFields = computed(() => Object.keys(directFieldMap.value).length > 0);

    const legendItems = computed(() =>
      capacities.value.map((cap) => ({
        short: cap.short,
        name: cap.name,
        indicators: cap.indicators.map((ind) => ({ label: ind.label, name: ind.name })),
      }))
    );

    const needsRecovery = (val) => {
      if (val === null || val === undefined || val === "-" || val === "") return false;
      const num = Number(val);
      return Number.isFinite(num) && num >= RECOVERY_MIN && num < PASSING_MIN;
    };

    const isBelowRecoveryFloor = (val) => {
      if (val === null || val === undefined || val === "-" || val === "") return false;
      const num = Number(val);
      return Number.isFinite(num) && num < RECOVERY_MIN;
    };

    const studentHasDirtyDirect = (student) => {
      if (!student) return false;
      const prefix = `${student.id}|`;
      return Object.keys(directDraft.value).some((k) => k.startsWith(prefix));
    };

    const getSavedDirectStr = (student, colKey) => {
      const raw = student?.contents?.[colKey];
      if (raw === null || raw === undefined || raw === "-" || raw === "") return "";
      return String(raw);
    };

    const directDraftKey = (studentId, colKey) => `${studentId}|${colKey}`;

    const getDirectInputStr = (student, colKey) => {
      const key = directDraftKey(student.id, colKey);
      return key in directDraft.value ? directDraft.value[key] : getSavedDirectStr(student, colKey);
    };

    const isDirectDirty = (student, colKey) => directDraftKey(student.id, colKey) in directDraft.value;

    const isDirectStrValid = (str) => isValidGradeStr(str);

    const setDirectInput = (student, colKey, val) => {
      const key = directDraftKey(student.id, colKey);
      const str = normalizeGradeStr(val);
      const saved = normalizeGradeStr(getSavedDirectStr(student, colKey));
      const next = { ...directDraft.value };
      if (str === saved) {
        delete next[key];
      } else {
        next[key] = str;
      }
      directDraft.value = next;
      gradesError.value = null;
    };

    const dirtyDirectList = computed(() => {
      const list = [];
      for (const [k, raw] of Object.entries(directDraft.value)) {
        const sep = k.indexOf("|");
        const studentId = Number(k.slice(0, sep));
        const colKey = k.slice(sep + 1);
        const meta = directFieldMap.value[colKey];
        if (!meta) continue;
        const valid = isDirectStrValid(raw);
        list.push({
          studentId,
          colKey,
          fieldId: meta.fieldId,
          value: raw === "" ? null : Number(raw),
          valid,
        });
      }
      return list;
    });

    const hasDirtyGrades = computed(() => dirtyDirectList.value.length > 0);
    const invalidDirtyGradesCount = computed(() => dirtyDirectList.value.filter((entry) => !entry.valid).length);
    const allDirtyGradesValid = computed(() => invalidDirtyGradesCount.value === 0);

    const getColumnNumericScore = (student, colKey) => {
      const key = String(colKey);
      if (key in directFieldMap.value) {
        const str = getDirectInputStr(student, key);
        if (str === "") return null;
        const num = Number(str);
        return Number.isFinite(num) && num >= 0 && num <= 20 ? num : null;
      }
      const raw = student?.contents?.[colKey];
      if (raw === null || raw === undefined || raw === "-" || raw === "") return null;
      const num = Number(raw);
      return Number.isFinite(num) ? num : null;
    };

    const displayIndicatorLogro = (student, ind) => {
      if (!hasDirtyGrades.value) {
        const saved = student?.indicators?.[ind.id];
        return saved === null || saved === undefined || saved === "" ? "-" : String(saved);
      }
      const vals = [];
      for (const colKey of ind.contents || []) {
        const num = getColumnNumericScore(student, colKey);
        if (num !== null) vals.push(num);
      }
      if (vals.length === 0) return "-";
      const avg = vals.reduce((a, b) => a + b, 0) / vals.length;
      return formatDecimal(avg);
    };

    const getSavedRecoverStr = (student) => {
      const raw = student?.recoverScore;
      if (raw === null || raw === undefined || raw === "-" || raw === "") return "";
      return String(raw);
    };

    const getRecoverInputStr = (student) => {
      const key = String(student.id);
      return key in recoverDraft.value ? recoverDraft.value[key] : getSavedRecoverStr(student);
    };

    const isRecoverDirty = (student) => String(student.id) in recoverDraft.value;

    const isRecoverStrValid = (str) => isValidGradeStr(str);

    const setRecoverInput = (student, val) => {
      const key = String(student.id);
      const str = normalizeGradeStr(val);
      const saved = normalizeGradeStr(getSavedRecoverStr(student));
      const next = { ...recoverDraft.value };
      if (str === saved) {
        delete next[key];
      } else {
        next[key] = str;
      }
      recoverDraft.value = next;
      recoveryError.value = null;
    };

    const dirtyRecoveryList = computed(() => {
      const list = [];
      for (const [k, raw] of Object.entries(recoverDraft.value)) {
        const studentId = Number(k);
        const valid = isRecoverStrValid(raw);
        list.push({
          studentId,
          value: raw === "" ? null : valid ? round2(raw) : NaN,
          valid,
        });
      }
      return list;
    });

    const hasDirtyRecoveries = computed(() => dirtyRecoveryList.value.length > 0);
    const invalidDirtyRecoveriesCount = computed(() => dirtyRecoveryList.value.filter((item) => !item.valid).length);

    const areAllIndicatorsEvaluated = (student) => {
      let totalInds = 0;
      for (const cap of capacities.value) {
        for (const ind of cap.indicators) {
          totalInds++;
          if (displayIndicatorLogro(student, ind) === "-") return false;
        }
      }
      return totalInds > 0;
    };

    const getLiveBaseFinalNum = (student) => {
      if (!studentHasDirtyDirect(student)) {
        if (student?.finalComplete === false) return null;
        const raw = student?.baseFinal;
        if (raw === null || raw === undefined || raw === "-" || raw === "") return null;
        const n = Number(raw);
        return Number.isFinite(n) ? round2(n) : null;
      }
      if (!areAllIndicatorsEvaluated(student)) return null;
      const capAvgs = [];
      for (const cap of capacities.value) {
        const indVals = [];
        for (const ind of cap.indicators) {
          const logroStr = displayIndicatorLogro(student, ind);
          if (logroStr === "-") return null;
          const logroNum = Number(logroStr);
          if (!Number.isFinite(logroNum)) return null;
          indVals.push(logroNum);
        }
        if (indVals.length > 0) {
          capAvgs.push(round2(indVals.reduce((a, b) => a + b, 0) / indVals.length));
        }
      }
      if (capAvgs.length === 0) return null;
      return round2(capAvgs.reduce((a, b) => a + b, 0) / capAvgs.length);
    };

    const isCourseBelowRecoveryFloor = (student) => {
      const baseNum = getLiveBaseFinalNum(student);
      return baseNum !== null && isBelowRecoveryFloor(baseNum);
    };

    const isRecoveryApplied = (student) => {
      const baseNum = getLiveBaseFinalNum(student);
      if (baseNum === null || !needsRecovery(baseNum)) return false;
      const recStr = getRecoverInputStr(student);
      return recStr !== "" && isRecoverStrValid(recStr);
    };

    const displayFinalScore = (student) => {
      if (!studentHasDirtyDirect(student) && !isRecoverDirty(student)) {
        if (student?.finalComplete === false) return "-";
        return student?.final ?? "-";
      }
      const baseNum = getLiveBaseFinalNum(student);
      if (baseNum === null) return "-";
      if (needsRecovery(baseNum)) {
        const recStr = getRecoverInputStr(student);
        const recNum = recStr !== "" && isRecoverStrValid(recStr) ? round2(recStr) : null;
        if (recNum !== null) {
          return formatDecimal(recNum);
        }
      }
      return formatDecimal(baseNum);
    };

    const showRecoveryToolbar = computed(() => hasDirtyRecoveries.value);
    const canSaveRecovery = computed(
      () => hasDirtyRecoveries.value && dirtyRecoveryList.value.every((item) => item.valid)
    );

    const discardRecoveries = () => {
      recoverDraft.value = {};
      recoveryError.value = null;
    };

    const focusFirstInvalidInput = () => {
      if (typeof document === "undefined") return;
      const el = document.querySelector(".grade-native-input--invalid");
      if (el) {
        el.scrollIntoView({ behavior: "smooth", block: "center", inline: "center" });
        if (typeof el.focus === "function") el.focus();
      }
    };

    const saveRecovery = async () => {
      recoveryError.value = null;
      if (!hasDirtyRecoveries.value) return;
      if (!canSaveRecovery.value) {
        recoveryError.value =
          "Verifica que las notas de recuperación ingresadas estén entre 0 y 20 (máximo 2 decimales).";
        focusFirstInvalidInput();
        return;
      }
      const cid = effectiveClassroomId.value;
      if (!cid) {
        recoveryError.value = "No se pudo identificar la unidad didáctica.";
        return;
      }
      savingRecovery.value = true;
      try {
        await EvaluationService.updateRecoveryScores(
          cid,
          dirtyRecoveryList.value.map((item) => ({
            studentId: item.studentId,
            value: item.value,
          }))
        );
        const recRes = await EvaluationService.getEvaluationRecord(cid);
        localRecord.value = recRes.data;
        emit("updated", recRes.data);
        recoverDraft.value = {};
        toast.success("Recuperaciones guardadas correctamente.");
      } catch (err) {
        recoveryError.value =
          err?.message || "Ocurrió un error al guardar las recuperaciones. Por favor, inténtalo nuevamente.";
        toast.error(err);
      } finally {
        savingRecovery.value = false;
      }
    };

    const saveDirectGrades = async () => {
      gradesError.value = null;
      if (!hasDirtyGrades.value) return;
      if (!allDirtyGradesValid.value) {
        gradesError.value = `Hay ${invalidDirtyGradesCount.value} nota(s) inválida(s). Todas las notas deben estar entre 0 y 20 con máximo 2 decimales (o vacías si no se usarán).`;
        focusFirstInvalidInput();
        return;
      }
      const cid = effectiveClassroomId.value;
      if (!cid) {
        gradesError.value = "No se pudo identificar la unidad didáctica.";
        return;
      }
      savingGrades.value = true;
      try {
        const res = await EvaluationService.saveDirectGrades(
          cid,
          dirtyDirectList.value.map((item) => ({
            studentId: item.studentId,
            fieldId: item.fieldId,
            value: item.value,
          }))
        );
        localRecord.value = res.data;
        directDraft.value = {};
        emit("updated", res.data);
        toast.success("Notas guardadas y promedios actualizados correctamente.");
      } catch (err) {
        gradesError.value = err?.message || "No se pudieron guardar las notas.";
        toast.error(err);
      } finally {
        savingGrades.value = false;
      }
    };

    const handleKeydown = (e) => {
      if (!props.enableEditing) return;
      if ((e.ctrlKey || e.metaKey) && String(e.key || "").toLowerCase() === "s") {
        if (hasDirtyGrades.value || (showRecoveryToolbar.value && canEditRecovery.value)) {
          e.preventDefault();
          if (hasDirtyGrades.value && !savingGrades.value) {
            saveDirectGrades();
          } else if (showRecoveryToolbar.value && canEditRecovery.value && !savingRecovery.value) {
            saveRecovery();
          }
        }
      }
    };

    onMounted(() => {
      if (typeof window !== "undefined") {
        window.addEventListener("keydown", handleKeydown);
      }
    });

    onBeforeUnmount(() => {
      if (typeof window !== "undefined") {
        window.removeEventListener("keydown", handleKeydown);
      }
    });

    const discardDirectGrades = () => {
      directDraft.value = {};
      gradesError.value = null;
    };

    const rowHasSavedData = (stu) => {
      if (!stu) return false;
      if (stu.final !== null && stu.final !== undefined && stu.final !== "-") return true;
      if (stu.recoverScore !== null && stu.recoverScore !== undefined && stu.recoverScore !== "-") return true;
      if (Object.values(stu.contents || {}).some((v) => v !== null && v !== undefined && v !== "-")) return true;
      if (Object.values(stu.indicators || {}).some((v) => v !== null && v !== undefined && v !== "-")) return true;
      return false;
    };

    const rowHasDraftData = (stu) => {
      if (!stu) return false;
      const prefix = `${stu.id}|`;
      return (
        Object.keys(directDraft.value).some((k) => k.startsWith(prefix)) ||
        String(stu.id) in recoverDraft.value
      );
    };

    const clearStudentRow = async (stu) => {
      const hasSaved = rowHasSavedData(stu);
      const hasDraft = rowHasDraftData(stu);
      if (!hasSaved && !hasDraft) return;
      const confirmed = await confirmDialog({
        title: "Borrar registros de la fila",
        content: `¿Estás seguro de borrar todos los registros de notas de ${stu.name} en esta unidad didáctica?`,
      });
      if (!confirmed) return;

      const prefix = `${stu.id}|`;
      const nextDirect = { ...directDraft.value };
      for (const k of Object.keys(nextDirect)) {
        if (k.startsWith(prefix)) delete nextDirect[k];
      }
      directDraft.value = nextDirect;
      const nextRecover = { ...recoverDraft.value };
      delete nextRecover[String(stu.id)];
      recoverDraft.value = nextRecover;

      if (!hasSaved) {
        toast.info("Se limpiaron los cambios sin guardar de la fila.");
        return;
      }

      const cid = effectiveClassroomId.value;
      if (!cid) {
        gradesError.value = "No se pudo identificar la unidad didáctica.";
        return;
      }

      clearingStudentId.value = stu.id;
      try {
        const res = await EvaluationService.clearStudent(cid, stu.id);
        localRecord.value = res.data;
        emit("updated", res.data);
        toast.success(`Registros de ${stu.name} eliminados correctamente.`);
      } catch (err) {
        toast.error(err);
      } finally {
        clearingStudentId.value = null;
      }
    };

    const renderGradeActionBar = (position) => {
      if (!props.enableEditing || !hasIndicators.value || (!hasDirectFields.value && !canEditRecovery.value)) {
        return null;
      }
      const hasAnyGrades = hasDirtyGrades.value;
      const hasAnyRec = showRecoveryToolbar.value && canEditRecovery.value;
      const hasInvalidGrades = hasAnyGrades && invalidDirtyGradesCount.value > 0;
      const hasInvalidRec = hasAnyRec && invalidDirtyRecoveriesCount.value > 0;
      const barClass =
        position === "bottom"
          ? ["grade-action-bar grade-action-bar--bottom px-4 py-3", hasAnyGrades || hasAnyRec ? "grade-action-bar--dirty" : ""]
          : ["grade-action-bar px-4 py-3", hasAnyGrades || hasAnyRec ? "grade-action-bar--dirty" : ""];

      return withScope(() =>
        h("div", { class: barClass }, [
          h("div", { class: "d-flex flex-wrap align-center justify-space-between gap-3" }, [
            h("div", { class: "grade-action-status" }, [
              hasAnyGrades
                ? h(
                    "div",
                    { class: ["text-subtitle-2 font-weight-bold", hasInvalidGrades ? "text-error" : ""] },
                    hasInvalidGrades
                      ? `Notas modificadas (${dirtyDirectList.value.length}) · ${invalidDirtyGradesCount.value} inválida(s) en rojo`
                      : `Notas modificadas (${dirtyDirectList.value.length}) sin guardar`
                  )
                : hasAnyRec
                  ? h(
                      "div",
                      { class: ["text-subtitle-2 font-weight-bold", hasInvalidRec ? "text-error" : ""] },
                      `Recuperaciones modificadas (${dirtyRecoveryList.value.length}) sin guardar`
                    )
                  : h(
                      "div",
                      { class: "text-caption text-medium-emphasis" },
                      position === "top"
                        ? "Ingresa notas (0–20, hasta 2 decimales) en las casillas habilitadas. Las casillas vacías no promedian dentro de un indicador, pero el promedio final solo se calcula cuando todos los indicadores tengan al menos una nota. Aprobatoria ≥ 13; recuperación final (solo docente) entre 10 y < 13."
                        : "Sin cambios pendientes por guardar."
                    ),
              hasAnyGrades
                ? h(
                    "div",
                    { class: "text-caption text-medium-emphasis" },
                    hasInvalidGrades
                      ? "Revisa las casillas resaltadas en rojo (solo valores entre 0 y 20 con máximo 2 decimales)."
                      : "Los promedios se precalculan en vivo. Pulsa «Guardar notas» (o Ctrl+S) para registrar en el sistema."
                  )
                : hasAnyRec
                  ? h(
                      "div",
                      { class: "text-caption text-medium-emphasis" },
                      "Solo aplica cuando el promedio base está entre 10 y < 13. La nota ingresada reemplaza a todas las demás notas en el promedio final."
                    )
                  : null,
            ]),
            h("div", { class: "d-flex flex-wrap align-center gap-2" }, [
              hasInvalidGrades || hasInvalidRec
                ? h(
                    VBtn,
                    {
                      variant: "tonal",
                      color: "error",
                      size: "small",
                      class: "text-none",
                      "prepend-icon": "mdi-alert-circle-outline",
                      onClick: focusFirstInvalidInput,
                    },
                    { default: () => "Ver casilla inválida" }
                  )
                : null,
              hasAnyGrades
                ? h(
                    VBtn,
                    {
                      variant: "outlined",
                      color: "secondary",
                      size: "small",
                      class: "text-none",
                      disabled: savingGrades.value,
                      onClick: discardDirectGrades,
                    },
                    { default: () => "Descartar" }
                  )
                : null,
              hasDirectFields.value
                ? h(
                    VBtn,
                    {
                      color: hasInvalidGrades ? "error" : "primary",
                      variant: hasAnyGrades ? "flat" : "tonal",
                      size: "small",
                      class: "text-none",
                      "prepend-icon": "mdi-content-save",
                      loading: savingGrades.value,
                      disabled: !hasAnyGrades || savingGrades.value,
                      onClick: saveDirectGrades,
                    },
                    { default: () => (hasAnyGrades ? `Guardar notas (${dirtyDirectList.value.length})` : "Guardar notas") }
                  )
                : null,
              hasAnyRec
                ? h(
                    VBtn,
                    {
                      variant: "outlined",
                      color: "secondary",
                      size: "small",
                      class: "text-none",
                      disabled: savingRecovery.value,
                      onClick: discardRecoveries,
                    },
                    { default: () => "Descartar recup." }
                  )
                : null,
              hasAnyRec
                ? h(
                    VBtn,
                    {
                      color: hasInvalidRec ? "error" : "primary",
                      variant: "flat",
                      size: "small",
                      class: "text-none",
                      "prepend-icon": "mdi-content-save",
                      loading: savingRecovery.value,
                      disabled: savingRecovery.value,
                      onClick: saveRecovery,
                    },
                    { default: () => `Guardar recuperaciones (${dirtyRecoveryList.value.length})` }
                  )
                : null,
            ]),
          ]),
          position === "top" && gradesError.value
            ? h(
                VAlert,
                { type: "error", variant: "tonal", density: "compact", class: "mt-3" },
                { default: () => gradesError.value }
              )
            : null,
          position === "top" && recoveryError.value
            ? h(
                VAlert,
                { type: "warning", variant: "tonal", density: "compact", class: "mt-3" },
                { default: () => recoveryError.value }
              )
            : null,
        ])
      );
    };

    const renderFloatingSaveDock = () => {
      if (!props.enableEditing) return null;
      const hasAnyGrades = hasDirtyGrades.value;
      const hasAnyRec = showRecoveryToolbar.value && canEditRecovery.value;
      if (!hasAnyGrades && !hasAnyRec) return null;

      const hasInvalidGrades = hasAnyGrades && invalidDirtyGradesCount.value > 0;
      const hasInvalidRec = hasAnyRec && invalidDirtyRecoveriesCount.value > 0;

      return withScope(() =>
        h("div", { class: "grade-floating-dock", role: "region", "aria-label": "Guardar calificaciones" }, [
          h("div", { class: "grade-floating-dock__inner" }, [
            h("div", { class: "grade-floating-dock__info" }, [
              hasAnyGrades
                ? h(
                    "span",
                    { class: ["text-body-2 font-weight-bold", hasInvalidGrades ? "text-error" : ""] },
                    hasInvalidGrades
                      ? `${dirtyDirectList.value.length} cambio(s) · ${invalidDirtyGradesCount.value} inválida(s)`
                      : `${dirtyDirectList.value.length} nota(s) sin guardar`
                  )
                : h(
                    "span",
                    { class: ["text-body-2 font-weight-bold", hasInvalidRec ? "text-error" : ""] },
                    `${dirtyRecoveryList.value.length} recuperación(es) sin guardar`
                  ),
            ]),
            h("div", { class: "d-flex flex-wrap align-center gap-2" }, [
              hasInvalidGrades || hasInvalidRec
                ? h(
                    VBtn,
                    {
                      variant: "tonal",
                      color: "error",
                      size: "small",
                      class: "text-none",
                      "prepend-icon": "mdi-alert-circle-outline",
                      onClick: focusFirstInvalidInput,
                    },
                    { default: () => "Ver error" }
                  )
                : null,
              hasAnyGrades
                ? h(
                    VBtn,
                    {
                      variant: "outlined",
                      color: "secondary",
                      size: "small",
                      class: "text-none",
                      disabled: savingGrades.value,
                      onClick: discardDirectGrades,
                    },
                    { default: () => "Descartar" }
                  )
                : null,
              hasAnyGrades
                ? h(
                    VBtn,
                    {
                      color: hasInvalidGrades ? "error" : "primary",
                      variant: "flat",
                      size: "small",
                      class: "text-none",
                      "prepend-icon": "mdi-content-save",
                      loading: savingGrades.value,
                      disabled: savingGrades.value,
                      onClick: saveDirectGrades,
                    },
                    { default: () => `Guardar notas (${dirtyDirectList.value.length})` }
                  )
                : null,
              hasAnyRec
                ? h(
                    VBtn,
                    {
                      variant: "outlined",
                      color: "secondary",
                      size: "small",
                      class: "text-none",
                      disabled: savingRecovery.value,
                      onClick: discardRecoveries,
                    },
                    { default: () => "Descartar" }
                  )
                : null,
              hasAnyRec
                ? h(
                    VBtn,
                    {
                      color: hasInvalidRec ? "error" : "primary",
                      variant: "flat",
                      size: "small",
                      class: "text-none",
                      "prepend-icon": "mdi-content-save",
                      loading: savingRecovery.value,
                      disabled: savingRecovery.value,
                      onClick: saveRecovery,
                    },
                    { default: () => `Guardar recup. (${dirtyRecoveryList.value.length})` }
                  )
                : null,
            ]),
          ]),
        ])
      );
    };

    return () =>
      h("div", null, [
        metaItems.value.length
          ? h(VCard, { class: "mb-4" }, {
              default: () =>
                h(VCardText, { class: "d-flex flex-wrap gap-6 py-4 align-center" }, {
                  default: () => [
                    ...metaItems.value.map((m) =>
                      h("div", { key: m.label, class: "flex-grow-1" }, [
                        h("div", { class: "text-overline text-medium-emphasis", style: { "line-height": "1.66" } }, m.label),
                        h("div", { class: "font-weight-bold" }, m.value),
                      ])
                    ),
                    legendItems.value.length
                      ? h(
                          VTooltip,
                          { location: "top", "max-width": "380", "content-class": "legend-tooltip" },
                          {
                            activator: ({ props: actProps }) =>
                              h(VBtn, {
                                ...actProps,
                                class: "text-none",
                                variant: "outlined",
                                "prepend-icon": "mdi-help-circle-outline",
                                text: "Leyenda",
                              }),
                            default: () =>
                              h("div", { class: "text-caption" }, legendItems.value.map((cap) =>
                                h("div", { key: cap.short, class: "mb-2" }, [
                                  h("span", { class: "font-weight-bold" }, `${cap.short}:`),
                                  ` ${cap.name} `,
                                  ...cap.indicators.map((ind) =>
                                    h("div", { key: ind.label, class: "ps-4 text-medium-emphasis" }, `${ind.label}: ${ind.name}`)
                                  ),
                                ])
                              )),
                          }
                        )
                      : null,
                  ],
                }),
            })
          : null,

        h(VCard, null, {
          default: () => [
            renderGradeActionBar("top"),

            hasIndicators.value
              ? withScope(() =>
                  h("div", { class: "record-grid" }, [
                    h("table", { class: "record-table" }, [
                      h("thead", null, [
                        h("tr", null, [
                          h("th", { rowspan: "4", class: "col-number sticky-left-1" }, "N°"),
                          h("th", { rowspan: "4", class: "col-student sticky-left-2 cell-student" }, "ESTUDIANTE"),
                          ...capacities.value.map((cap) =>
                            h("th", { key: `c-${cap.id}`, colspan: cap.screenSpan, class: "group-capacity" }, `${cap.short}. ${cap.name}`)
                          ),
                          h("th", { rowspan: "4", class: ["col-recovery", props.enableEditing ? "sticky-right-3" : "sticky-right-2-ro"] }, "RECUPERACIÓN"),
                          h("th", { rowspan: "4", class: ["col-final", props.enableEditing ? "sticky-right-2" : "sticky-right"] }, "PROMEDIO FINAL"),
                          props.enableEditing
                            ? h("th", { rowspan: "4", class: "col-actions sticky-right-1" }, "BORRAR")
                            : null,
                        ]),
                        h("tr", null, [
                          ...capacities.value.flatMap((cap) =>
                            cap.indicators.map((ind) =>
                              h("th", { key: `i-${ind.id}`, colspan: ind.screenSpan, class: "group-indicator" }, [
                                h(VTooltip, { text: ind.name, location: "top" }, {
                                  activator: ({ props: actProps }) => h("span", actProps, ind.label),
                                }),
                              ])
                            )
                          ),
                        ]),
                        h("tr", null, [
                          ...capacities.value.flatMap((cap) =>
                            cap.indicators.flatMap((ind) => [
                              ...(ind.weeks || []).map((wk, wIdx) =>
                                h("th", { key: `w-${ind.id}-${wIdx}`, colspan: wk.span, class: "col-score" }, [
                                  h(VTooltip, { text: wk.title, location: "top" }, {
                                    activator: ({ props: actProps }) => h("span", actProps, wk.label),
                                  }),
                                ])
                              ),
                              h("th", { key: `l-${ind.id}`, rowspan: "2", class: "col-average" }, "LOGRO"),
                            ])
                          ),
                        ]),
                        h("tr", null, [
                          ...capacities.value.flatMap((cap) =>
                            cap.indicators.flatMap((ind) =>
                              (ind.weeks || []).flatMap((wk) =>
                                (wk.contents || []).map((cnt) =>
                                  h("th", { key: `t-${cnt.id}`, class: "col-score text-medium-emphasis" }, [
                                    h(VTooltip, { text: cnt.title, location: "top" }, {
                                      activator: ({ props: actProps }) => h("span", actProps, cnt.label),
                                    }),
                                  ])
                                )
                              )
                            )
                          ),
                        ]),
                      ]),

                      h("tbody", null, [
                        ...students.value.map((stu) => {
                          const finalStr = displayFinalScore(stu);
                          const finalNum = Number(finalStr);
                          const finalClass =
                            finalStr !== "-" && Number.isFinite(finalNum)
                              ? finalNum >= PASSING_MIN
                                ? "text-success"
                                : "text-error"
                              : "";
                          return h("tr", { key: stu.number, class: { striped: stu.number % 2 !== 0 } }, [
                            h("td", { class: "col-number sticky-left-1" }, stu.number),
                            h("td", { class: "col-student sticky-left-2 cell-student" }, stu.name),
                            ...capacities.value.flatMap((cap) =>
                              cap.indicators.flatMap((ind) => [
                                ...(ind.contents || []).map((colKey) => {
                                  const keyStr = String(colKey);
                                  if (props.enableEditing && keyStr in directFieldMap.value) {
                                    const strVal = getDirectInputStr(stu, keyStr);
                                    const dirty = isDirectDirty(stu, keyStr);
                                    const valid = isDirectStrValid(strVal);
                                    return h("td", { key: `r-${colKey}`, class: "col-score grade-cell" }, [
                                      h("input", {
                                        type: "text",
                                        inputmode: "decimal",
                                        autocomplete: "off",
                                        spellcheck: "false",
                                        value: strVal,
                                        placeholder: "-",
                                        "aria-label": `${stu.name} - ${directFieldMap.value[keyStr]?.title || "Nota"}`,
                                        class: [
                                          "grade-native-input",
                                          dirty ? "grade-native-input--dirty" : "",
                                          !valid ? "grade-native-input--invalid" : "",
                                        ],
                                        onInput: (e) => setDirectInput(stu, keyStr, e.target.value),
                                        onChange: (e) => setDirectInput(stu, keyStr, e.target.value),
                                      }),
                                    ]);
                                  }
                                  return h("td", { key: `r-${colKey}`, class: "col-score" }, stu.contents?.[colKey] ?? "-");
                                }),
                                (() => {
                                  const logroStr = displayIndicatorLogro(stu, ind);
                                  const lNum = Number(logroStr);
                                  const lClass =
                                    logroStr !== "-" && Number.isFinite(lNum)
                                      ? lNum >= PASSING_MIN
                                        ? "text-success"
                                        : "text-error"
                                      : "";
                                  return h("td", { key: `li-${ind.id}`, class: ["col-average font-weight-bold", lClass] }, logroStr);
                                })(),
                              ])
                            ),
                            h("td", { class: ["col-recovery recovery-cell", props.enableEditing ? "sticky-right-3" : "sticky-right-2-ro"] }, [
                              canEditRecovery.value
                                ? studentHasDirtyDirect(stu)
                                  ? h(
                                      "span",
                                      {
                                        class: "text-caption text-medium-emphasis",
                                        title: "Guarda primero las notas modificadas para habilitar la recuperación",
                                      },
                                      "Guardar"
                                    )
                                  : stu.recoveryEligible
                                    ? h("input", {
                                        key: `rec-${stu.id}`,
                                        type: "text",
                                        inputmode: "decimal",
                                        autocomplete: "off",
                                        spellcheck: "false",
                                        value: getRecoverInputStr(stu),
                                        placeholder: "-",
                                        "aria-label": `Recuperación - ${stu.name}`,
                                        class: [
                                          "grade-native-input",
                                          "recovery-native-input",
                                          isRecoverDirty(stu) ? "grade-native-input--dirty" : "",
                                          !isRecoverStrValid(getRecoverInputStr(stu)) ? "grade-native-input--invalid" : "",
                                        ],
                                        onInput: (e) => setRecoverInput(stu, e.target.value),
                                        onChange: (e) => setRecoverInput(stu, e.target.value),
                                      })
                                    : isCourseBelowRecoveryFloor(stu)
                                      ? h(
                                          "span",
                                          {
                                            class: "text-caption text-medium-emphasis",
                                            title: "Promedio menor a 10: sin opción a recuperación",
                                          },
                                          "Sin opc."
                                        )
                                      : h("span", { class: "text-medium-emphasis" }, "-")
                                : h(
                                    "span",
                                    { class: stu.recoverScore && stu.recoverScore !== "-" ? "font-weight-bold" : "text-medium-emphasis" },
                                    stu.recoverScore && stu.recoverScore !== "-" ? stu.recoverScore : "-"
                                  ),
                            ]),
                            h(
                              "td",
                              {
                                class: ["col-final font-weight-bold", props.enableEditing ? "sticky-right-2" : "sticky-right", finalClass],
                                title: isRecoveryApplied(stu)
                                  ? `Nota por examen de recuperación (reemplaza el promedio base ${formatDecimal(getLiveBaseFinalNum(stu))})`
                                  : finalStr === "-" && (rowHasSavedData(stu) || rowHasDraftData(stu))
                                    ? "Promedio pendiente: todos los indicadores deben tener al menos una nota registrada."
                                    : undefined,
                              },
                              finalStr
                            ),
                            props.enableEditing
                              ? h("td", { class: "col-actions sticky-right-1" }, [
                                  h(VBtn, {
                                    icon: "mdi-delete-outline",
                                    variant: "text",
                                    color: "error",
                                    size: "small",
                                    density: "compact",
                                    title: "Borrar todos los registros de esta fila",
                                    loading: clearingStudentId.value === stu.id,
                                    disabled:
                                      (clearingStudentId.value !== null && clearingStudentId.value !== stu.id) ||
                                      savingGrades.value ||
                                      savingRecovery.value ||
                                      (!rowHasSavedData(stu) && !rowHasDraftData(stu)),
                                    onClick: () => clearStudentRow(stu),
                                  }),
                                ])
                              : null,
                          ]);
                        }),

                        students.value.length === 0
                          ? h("tr", null, [
                              h(
                                "td",
                                { colspan: totalColSpan.value, class: "pa-8 text-center text-medium-emphasis" },
                                "No hay estudiantes matriculados en esta unidad didáctica."
                              ),
                            ])
                          : null,
                      ]),
                    ]),
                  ])
                )
              : withScope(() =>
                  h("div", { class: "pa-8 text-center text-medium-emphasis" }, "Esta unidad didáctica todavía no tiene capacidades e indicadores registrados.")
                ),

            renderGradeActionBar("bottom"),
          ],
        }),

        renderFloatingSaveDock(),
      ]);
  },
});

const EvaluationControlTable = _export_sfc(EvaluationControlTableDef, [["__scopeId", "data-v-b7a48be8"]]);
export { EvaluationControlTable as E, EvaluationService as a };
