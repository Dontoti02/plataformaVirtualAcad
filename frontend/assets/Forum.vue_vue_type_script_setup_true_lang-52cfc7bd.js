import {
  d as defineComponent,
  l as ref,
  J as computed,
  h,
  o as openBlock,
  b as createBlock,
  w as withCtx,
  q as createVNode,
  A as VIcon,
  s as unref,
  aw as VTextField,
  ck as QuillEditor,
  H as isRef,
  c as createElementBlock,
  B as createCommentVNode,
  W as VBtn,
  bw as VProgressCircular,
  L as VCard,
  n as createBaseVNode,
  aB as toast,
  F as Fragment,
  a as renderList,
  R as VAvatar,
  a7 as HelperClass,
  y as toDisplayString,
  aH as api,
  a3 as useUserStore,
  ax as onMounted,
  aF as onUnmounted,
  P as VCardTitle,
  I as createTextVNode,
  ay as VCardText,
  U as VCardActions,
  a6 as VImg,
  aA as confirmDialog,
  e6 as generateUid,
} from "./index-8c561bc9.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import { D as DateFormatting } from "./date-formatting-4825c390.js";
import { V as VChip } from "./VChip-14790242.js";
import { _ as EditForum } from "./EditForum.vue_vue_type_script_setup_true_lang-de029c04.js";
import { _ as ResourceItem, g as getResourceType, F as FileService } from "./ResourceItem.vue_vue_type_style_index_0_lang-c7d50560.js";
import { c as chunkFile, C as CHUNK_SIZE } from "./file-utils-7ff42152.js";
import { l as laptopGirlImg } from "./laptop-girl-c0871a8e.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { V as VMenu } from "./VMenu-f82b88f6.js";
import { V as VList, a as VListItem, b as VListItemTitle } from "./VList-642099ff.js";
import { V as VTimeline, a as VTimelineItem } from "./VTimelineItem-fc1cc896.js";
import { _ as Modal } from "./Modal.vue_vue_type_script_setup_true_lang-f8a10ce7.js";
import { V as VToolbar, a as VToolbarTitle } from "./VToolbar-d7796bdd.js";
import { V as VSpacer } from "./VSpacer-5736ebc7.js";
import { V as VAlert } from "./VAlert-48fed47d.js";
import { V as VSwitch } from "./VSwitch-4ed1b76f.js";
import { V as VTable } from "./VTable-57bde743.js";
import { V as VRadioGroup, a as VRadio } from "./VRadioGroup-ec4c33de.js";
import { V as VDivider } from "./VDivider-6ce12153.js";
import { _ as AppSelect } from "./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";
import { _ as AppTextField } from "./AppTextField.vue_vue_type_script_setup_true_lang-939503b0.js";
import { _ as AppTextarea } from "./AppTextarea.vue_vue_type_script_setup_true_lang-569489d9.js";

const FORUM_STYLE_HREFS = [
  "/assets/VAlert-a1e37caa.css",
  "/assets/VSwitch-b0693e7f.css",
  "/assets/VTable-f705ef0b.css",
  "/assets/VRadioGroup-3cbe3063.css",
  "/assets/VCheckboxBtn-5068d88e.css",
  "/assets/VCheckbox-1ea139e1.css",
  "/assets/VSelect-055dcab5.css",
  "/assets/VTextarea-1e58334b.css",
  "/assets/VToolbar-54626517.css",
  "/assets/VDivider-357e019d.css",
];

function ensureForumStyles() {
  if (typeof document === "undefined") return;
  FORUM_STYLE_HREFS.forEach((href) => {
    if (!document.querySelector(`link[href="${href}"]`)) {
      const link = document.createElement("link");
      link.rel = "stylesheet";
      link.href = href;
      document.head.appendChild(link);
    }
  });
}

// Preserva componentes y servicios compartidos de Comentarios de Contenido y Respuestas
const AddCommentTitle = createBaseVNode("span", null, "Comentarios de clase", -1);
const AddCommentOverlay = { key: 2, style: { position: "absolute", top: "0", width: "100%", height: "100%", background: "#ffff", opacity: "0.5" } };
const AddCommentBtnLabel = { key: 0 };

const $t = defineComponent({
  __name: "AddComments",
  props: { loading: { type: Boolean } },
  emits: ["addComment"],
  setup(props, { emit }) {
    const options = {
      modules: { toolbar: [{ size: ["small", false, "large"] }, "bold", "italic", { list: "bullet" }] },
      placeholder: "Escribe un comentario...",
    };
    const content = ref();
    const editing = ref(false);
    const focusEditor = () => {
      editing.value = true;
      setTimeout(() => {
        const el = document.querySelector("#rich-editor-id .ql-editor");
        el && el.focus();
      }, 300);
    };
    const submit = () => {
      (!content.value || content.value === "<p><br></p>" || content.value === "") &&
        toast.error("El comentario no puede estar vacío");
      emit("addComment", content.value ?? "");
      content.value = "<p><br></p>";
    };
    return () =>
      (openBlock(), createBlock(VCard, { class: "mt-4 px-4 py-4", variant: "elevated" }, {
        default: withCtx(() => [
          createVNode(VRow, null, {
            default: withCtx(() => [
              createVNode(VCol, { cols: "12", class: "font-weight-bold" }, {
                default: withCtx(() => [createVNode(VIcon, { start: "", icon: "tabler-brand-wechat" }), AddCommentTitle]),
                _: 1,
              }),
              createVNode(VCol, { cols: "12" }, {
                default: withCtx(() => [
                  createVNode(VRow, null, {
                    default: withCtx(() => [
                      createVNode(VCol, { cols: "12", class: "py-0" }, {
                        default: withCtx(() => [
                          unref(editing)
                            ? (openBlock(), createBlock(unref(QuillEditor), {
                                key: 1,
                                id: "rich-editor-id",
                                content: unref(content),
                                "onUpdate:content": (v) => (isRef(content) ? (content.value = v) : null),
                                theme: "snow",
                                "content-type": "html",
                                options,
                                style: { height: "60px !important" },
                              }, null, 8, ["content"]))
                            : (openBlock(), createBlock(VTextField, {
                                key: 0,
                                placeholder: "Escribe un comentario...",
                                disabled: props.loading,
                                onFocus: focusEditor,
                              }, null, 8, ["disabled"])),
                          props.loading ? (openBlock(), createElementBlock("div", AddCommentOverlay)) : createCommentVNode("", true),
                        ]),
                        _: 1,
                      }),
                      createVNode(VCol, { cols: "12" }, {
                        default: withCtx(() => [
                          createVNode(VBtn, {
                            style: { "text-transform": "none" },
                            variant: "elevated",
                            density: "comfortable",
                            rounded: "sm",
                            width: "100%",
                            disabled: props.loading,
                            onClick: submit,
                          }, {
                            default: withCtx(() => [
                              props.loading
                                ? (openBlock(), createBlock(VProgressCircular, { key: 1, indeterminate: "", size: "20", color: "white" }))
                                : (openBlock(), createElementBlock("span", AddCommentBtnLabel, "Enviar comentario")),
                            ]),
                            _: 1,
                          }, 8, ["disabled"]),
                        ]),
                        _: 1,
                      }),
                    ]),
                    _: 1,
                  }),
                ]),
                _: 1,
              }),
            ]),
            _: 1,
          }),
        ]),
        _: 1,
      }));
  },
});

const CommentsListHeading = createBaseVNode("div", { class: "text-h5" }, " Comentarios de clase ", -1);
const CommentsListRowStyle = { class: "d-flex align-center" };
const CommentsListPersonClass = { class: "text-h6" };
const CommentsListDateClass = { class: "text-body-2" };

const Ft = defineComponent({
  __name: "CommentsList",
  props: { comments: null },
  setup(props) {
    return () =>
      props.comments.length !== 0
        ? (openBlock(), createBlock(VCard, { key: 0, class: "px-4 py-0", variant: "text" }, {
            default: withCtx(() => [
              createVNode(VRow, null, {
                default: withCtx(() => [
                  createVNode(VCol, { cols: "12" }, { default: withCtx(() => [CommentsListHeading]), _: 1 }),
                  (openBlock(true), createElementBlock(Fragment, null, renderList(props.comments, (item) =>
                    (openBlock(), createBlock(VCol, { key: item.id, cols: "12" }, {
                      default: withCtx(() => [
                        createVNode(VCard, { class: "px-4", variant: "text" }, {
                          default: withCtx(() => [
                            createBaseVNode("div", CommentsListRowStyle, [
                              createVNode(VAvatar, { size: "36", class: "mr-2" }, {
                                default: withCtx(() => [
                                  item.photo
                                    ? (openBlock(), createElementBlock("img", {
                                        key: 0,
                                        src: unref(HelperClass).getUrlImage(item.photo),
                                        alt: "avatar",
                                        style: { width: "100%", "object-fit": "cover" },
                                      }, null, 8, ["src"]))
                                    : (openBlock(), createBlock(VChip, {
                                        key: 1,
                                        variant: "tonal",
                                        class: "w-100 h-100 d-flex align-center justify-center",
                                        color: "primary",
                                      }, {
                                        default: withCtx(() => [createVNode(VIcon, { icon: "tabler-user" })]),
                                        _: 1,
                                      })),
                                ]),
                                _: 2,
                              }, 1024),
                              createBaseVNode("div", null, [
                                createBaseVNode("div", CommentsListPersonClass, toDisplayString(item.person), 1),
                                createBaseVNode("div", CommentsListDateClass, toDisplayString(unref(DateFormatting).formatShort(new Date(item.date))), 1),
                              ]),
                            ]),
                            createBaseVNode("div", { class: "pt-2 ql-editor", innerHTML: item.value }, null, 8, ["innerHTML"]),
                          ]),
                          _: 2,
                        }, 1024),
                      ]),
                      _: 2,
                    }, 1024)),
                  ), 128)),
                ]),
                _: 1,
              }),
            ]),
            _: 1,
          }))
        : createCommentVNode("", true);
  },
});

class Pt {
  static async changeStatus(id) {
    return await api.put(`/tenant/answer/delivered/${id}`, {});
  }
  static async list(id) {
    return await api.get(`/tenant/answer/list/${id}`);
  }
}

class ForumService {
  static async getPostsForum(payload) {
    return await api.post("/tenant/publication/list", payload);
  }
  static async createPostsForum(payload) {
    return await api.post("/tenant/publication/create", payload);
  }
  static async updatePostsForum(id, payload) {
    return await api.put(`/tenant/publication/update/${id}`, payload);
  }
  static async deletePostsForum(id) {
    return await api.delete(`/tenant/publication/delete/${id}`);
  }
  static async createComment(payload) {
    return await api.post("/tenant/comment/create", payload);
  }
  static async deleteComment(id) {
    return await api.delete(`/tenant/comment/delete/${id}`);
  }
  static async getConfig(classroomId) {
    return await api.get(`/tenant/publication/config/${classroomId}`);
  }
  static async saveConfig(classroomId, payload) {
    return await api.post(`/tenant/publication/config/${classroomId}`, payload);
  }
  static async getParticipation(classroomId) {
    return await api.get(`/tenant/publication/participation/${classroomId}`);
  }
  static async saveParticipation(classroomId, payload) {
    return await api.post(`/tenant/publication/participation/${classroomId}`, payload);
  }
}

const RESPONSE_MODE_META = {
  open: {
    label: "Libre (publicar y comentar)",
    short: "Libre",
    color: "success",
    icon: "tabler-messages",
    studentBanner: "Puedes publicar temas nuevos y responder mediante comentarios.",
    teacherDesc: "El estudiante puede crear nuevas publicaciones y comentar en cualquier hilo.",
  },
  comment_only: {
    label: "Solo respuestas (comentar en temas del docente)",
    short: "Solo respuestas",
    color: "info",
    icon: "tabler-message-reply",
    studentBanner: "Solo el docente crea temas nuevos; participa comentando en las publicaciones.",
    teacherDesc: "Solo el docente crea publicaciones; el estudiante responde mediante comentarios.",
  },
  reply_first: {
    label: "Responder primero para ver respuestas",
    short: "Responder primero",
    color: "warning",
    icon: "tabler-lock-open",
    studentBanner: "Solo el docente crea temas. Publica tu respuesta en cada tema para ver las de tus compañeros.",
    teacherDesc: "Solo el docente crea temas y el estudiante debe comentar antes de ver las respuestas de sus compañeros.",
  },
  read_only: {
    label: "Solo lectura (foro cerrado)",
    short: "Solo lectura",
    color: "secondary",
    icon: "tabler-eye",
    studentBanner: "Este foro está en modo solo lectura; no se admiten nuevas publicaciones ni comentarios.",
    teacherDesc: "El estudiante únicamente puede leer publicaciones y respuestas; no puede publicar ni comentar.",
  },
};

const hasAtMost2Decimals = (v) => {
  const n = Number(v);
  return Number.isFinite(n) && Math.abs(n * 100 - Math.round(n * 100)) < 1e-6;
};

const QUILL_TOOLBAR = [
  [{ size: ["small", false, "large", "huge"] }],
  ["bold", "italic"],
  [{ list: "bullet" }, { list: "ordered" }],
  ["link", "image"],
];

const DEFAULT_CONFIG = () => ({
  student_response_mode: "open",
  allow_student_files: true,
  enable_grading: false,
  max_score: 20,
  indicator_grade_field_id: null,
  linked_field_label: null,
  instructions: "",
});

const mapServerFiles = (files = []) =>
  (files || []).map((f) => {
    const ext = f?.metadata?.extension || "";
    const mimeSub = (f?.metadata?.type || "").split("/")[1] || ext;
    return {
      ...f,
      title: f?.metadata?.originalName || "Archivo",
      type: getResourceType(String(mimeSub).toLowerCase()),
    };
  });

const normalizeHtmlImages = (html) => {
  const regex = /(<img\b(?![^>]*style=['"]?height:20rem;['"]?)([^>]*?)>)/g;
  return html == null ? undefined : html.replace(regex, "<img style='height:20rem;'$2>");
};

const isQuillEmpty = (val) => !val || val === "<p><br></p>" || val.replace(/<[^>]*>/g, "").trim() === "";

async function uploadChunkedFiles(modelName, modelId, fileWrappers) {
  if (!fileWrappers.length) return [];
  const tasks = [];
  let latestFiles = [];
  fileWrappers.forEach((wrapper) => {
    const chunks = chunkFile(wrapper.file.file, CHUNK_SIZE);
    const uid = generateUid(16);
    let done = 0;
    chunks.forEach((chunk, idx) => {
      const p = FileService.uploadFile({
        model: modelName,
        model_id: modelId,
        chunk,
        chunk_uid: uid,
        chunk_number: idx + 1,
        chunk_total: chunks.length,
        chunk_name: wrapper.file.file.name,
      })
        .then((res) => {
          done++;
          wrapper.progress = Math.round((done / chunks.length) * 100);
          if (Array.isArray(res?.data)) latestFiles = res.data;
        })
        .catch((err) => toast.error(err));
      tasks.push(p);
    });
  });
  await Promise.all(tasks);
  return latestFiles;
}

function buildPickedFileWrappers(fileList, currentCount) {
  const added = [];
  for (let i = 0; i < fileList.length; i++) {
    const f = fileList[i];
    added.push({
      progress: 0,
      file: {
        metaData: {
          id: currentCount + i + 1,
          uuid: "",
          url: "",
          metadata: {
            type: f.type,
            originalName: f.name,
            extension: f.name.split(".").pop(),
            size: f.size,
            unit: "MB",
          },
        },
        file: f,
      },
    });
  }
  return added;
}

const It = defineComponent({
  __name: "Forum",
  props: { classroomId: null },
  setup(props) {
    const userStore = useUserStore();

    const posts = ref([]);
    const forumConfig = ref(DEFAULT_CONFIG());
    const gradeFieldOptions = ref([]);
    const myParticipation = ref(null);
    const viewerInfo = ref({ can_manage: false, person_id: null, user_id: null });

    const initialLoading = ref(false);
    const loadingMore = ref(false);
    const busyPostIds = ref([]);
    const busyCommentIds = ref([]);
    const pagination = ref({ page: 1, totalItems: 0 });
    const pollHandle = ref(null);

    // Nueva publicación
    const showComposer = ref(false);
    const postContent = ref("");
    const postFiles = ref([]);
    const postFileInput = ref(null);
    const publishingPost = ref(false);
    const editingPost = ref(null);

    // Nuevo comentario + adjuntos opcionales
    const activeCommentPostId = ref(-1);
    const commentContent = ref("");
    const commentFiles = ref([]);
    const commentFileInput = ref(null);
    const sendingComment = ref(false);

    // Modal configurar foro
    const showConfigModal = ref(false);
    const loadingConfigModal = ref(false);
    const savingConfig = ref(false);
    const configForm = ref(DEFAULT_CONFIG());

    // Modal notas de participación
    const showGradesModal = ref(false);
    const loadingGradesModal = ref(false);
    const savingGrades = ref(false);
    const participationSearch = ref("");
    const participationRows = ref([]);
    const expandedPersonId = ref(null);
    const quickFillScore = ref(20);

    // Modal calificación rápida inline
    const quickGradeTarget = ref(null); // { person_id, person, score, feedback }
    const savingQuickGrade = ref(false);

    const viewerCanManage = computed(() => {
      if (viewerInfo.value?.can_manage) return true;
      return Boolean(
        userStore.isTeacher?.() || userStore.isSecretary?.() || userStore.isAdmin?.()
      );
    });

    const currentUserId = computed(
      () =>
        viewerInfo.value?.user_id ||
        userStore.roles?.[0]?.pivot?.user_id ||
        userStore.user?.id ||
        null
    );

    const currentModeMeta = computed(
      () => RESPONSE_MODE_META[forumConfig.value.student_response_mode] || RESPONSE_MODE_META.open
    );

    const canStudentCreatePost = computed(
      () => viewerCanManage.value || forumConfig.value.student_response_mode === "open"
    );

    const canUserComment = computed(
      () => viewerCanManage.value || forumConfig.value.student_response_mode !== "read_only"
    );

    const canUserAttachFiles = computed(
      () => viewerCanManage.value || Boolean(forumConfig.value.allow_student_files)
    );

    const mapPostItem = (item, prevShowCount = 1) => ({
      ...item,
      files: mapServerFiles(item.files),
      comments: (item.comments || []).map((c) => ({
        ...c,
        files: mapServerFiles(c.files),
      })),
      showComments: prevShowCount,
    });

    const fetchPosts = async (append = false) => {
      try {
        const res = await ForumService.getPostsForum({
          classroom_id: props.classroomId,
          page: pagination.value.page,
          size: 20,
        });
        const data = res?.data || {};
        pagination.value.totalItems = data.total || 0;
        if (data.forum_config) forumConfig.value = { ...DEFAULT_CONFIG(), ...data.forum_config };
        if (data.viewer) viewerInfo.value = data.viewer;
        if ("my_participation" in data) myParticipation.value = data.my_participation;

        const existingMap = new Map(posts.value.map((p) => [p.id, p.showComments || 1]));
        const mapped = (data.publications || []).map((p) =>
          mapPostItem(p, existingMap.get(p.id) || 1)
        );
        if (append) {
          const seen = new Set(posts.value.map((p) => p.id));
          posts.value = [...posts.value, ...mapped.filter((p) => !seen.has(p.id))];
        } else {
          posts.value = mapped;
        }
      } catch (err) {
        toast.error(err);
      } finally {
        initialLoading.value = false;
        loadingMore.value = false;
      }
    };

    const handleScroll = () => {
      if (
        window.innerHeight + window.scrollY >= document.body.offsetHeight - 40 &&
        !loadingMore.value &&
        !initialLoading.value &&
        pagination.value.totalItems > posts.value.length
      ) {
        loadingMore.value = true;
        pagination.value.page += 1;
        fetchPosts(true);
      }
    };

    const createPost = async () => {
      if (isQuillEmpty(postContent.value)) {
        toast.error("El campo de texto no puede estar vacío");
        return;
      }
      publishingPost.value = true;
      try {
        const res = await ForumService.createPostsForum({
          classroom_id: props.classroomId,
          value: normalizeHtmlImages(postContent.value),
        });
        const created = mapPostItem(res.data, 1);
        if (postFiles.value.length > 0) {
          await uploadChunkedFiles("publication", created.id, postFiles.value);
          if (postFileInput.value) postFileInput.value.value = "";
        }
        postFiles.value = [];
        postContent.value = "<p><br></p>";
        showComposer.value = false;
        toast.success("Publicación creada con éxito");
        await fetchPosts(false);
      } catch (err) {
        toast.error(err);
      } finally {
        publishingPost.value = false;
      }
    };

    const deletePost = async (postId) => {
      const confirmed = await confirmDialog({
        title: "Eliminar publicación",
        content: "¿Estás seguro de que deseas eliminar esta publicación?",
      });
      if (!confirmed) return;
      busyPostIds.value.push(postId);
      try {
        await ForumService.deletePostsForum(postId);
        toast.success("Publicación eliminada con éxito");
        await fetchPosts(false);
      } catch (err) {
        toast.error(err);
      } finally {
        busyPostIds.value = busyPostIds.value.filter((id) => id !== postId);
      }
    };

    const openCommentBox = (postId) => {
      activeCommentPostId.value = postId;
      commentContent.value = "";
      commentFiles.value = [];
      if (commentFileInput.value) commentFileInput.value.value = "";
    };

    const sendComment = async (post) => {
      if (isQuillEmpty(commentContent.value)) {
        toast.error("El comentario no puede estar vacío");
        return;
      }
      sendingComment.value = true;
      try {
        const res = await ForumService.createComment({
          model: "publication",
          model_id: post.id,
          comment: commentContent.value,
        });
        const createdComment = res.data;
        if (commentFiles.value.length > 0) {
          await uploadChunkedFiles("comment", createdComment.id, commentFiles.value);
          if (commentFileInput.value) commentFileInput.value.value = "";
        }
        commentContent.value = "<p><br></p>";
        commentFiles.value = [];
        activeCommentPostId.value = -1;
        toast.success("Comentario publicado con éxito");
        await fetchPosts(false);
      } catch (err) {
        toast.error(err);
      } finally {
        sendingComment.value = false;
      }
    };

    const deleteComment = async (commentId) => {
      const confirmed = await confirmDialog({
        title: "Eliminar comentario",
        content: "¿Deseas eliminar este comentario?",
      });
      if (!confirmed) return;
      busyCommentIds.value.push(commentId);
      try {
        await ForumService.deleteComment(commentId);
        toast.success("Comentario eliminado");
        await fetchPosts(false);
      } catch (err) {
        toast.error(err);
      } finally {
        busyCommentIds.value = busyCommentIds.value.filter((id) => id !== commentId);
      }
    };

    // --- Configuración del Foro (Docente) ---
    const openConfigModal = async () => {
      showConfigModal.value = true;
      loadingConfigModal.value = true;
      try {
        const res = await ForumService.getConfig(props.classroomId);
        const data = res?.data || {};
        configForm.value = {
          ...DEFAULT_CONFIG(),
          ...(data.config || forumConfig.value),
          instructions: data.config?.instructions || "",
        };
        gradeFieldOptions.value = data.grade_field_options || [];
      } catch (err) {
        toast.error(err);
        configForm.value = { ...DEFAULT_CONFIG(), ...forumConfig.value, instructions: forumConfig.value.instructions || "" };
      } finally {
        loadingConfigModal.value = false;
      }
    };

    const submitConfig = async () => {
      const maxScoreNum = Number(configForm.value.max_score || 20);
      if (configForm.value.enable_grading && (!Number.isFinite(maxScoreNum) || maxScoreNum < 1 || maxScoreNum > 100)) {
        toast.error("La nota máxima debe estar entre 1 y 100");
        return;
      }
      savingConfig.value = true;
      try {
        const payload = {
          student_response_mode: configForm.value.student_response_mode,
          allow_student_files: Boolean(configForm.value.allow_student_files),
          enable_grading: Boolean(configForm.value.enable_grading),
          max_score: maxScoreNum,
          indicator_grade_field_id: configForm.value.enable_grading ? (configForm.value.indicator_grade_field_id || null) : null,
          instructions: configForm.value.instructions || "",
        };
        const res = await ForumService.saveConfig(props.classroomId, payload);
        if (res?.data?.config) {
          forumConfig.value = { ...DEFAULT_CONFIG(), ...res.data.config };
        }
        toast.success("Configuración del foro guardada");
        showConfigModal.value = false;
        await fetchPosts(false);
      } catch (err) {
        toast.error(err);
      } finally {
        savingConfig.value = false;
      }
    };

    // --- Participación y Notas (Docente) ---
    const loadParticipationData = async () => {
      loadingGradesModal.value = true;
      try {
        const res = await ForumService.getParticipation(props.classroomId);
        const data = res?.data || {};
        if (data.config) {
          forumConfig.value = { ...DEFAULT_CONFIG(), ...data.config };
          quickFillScore.value = Number(data.config.max_score || 20);
        }
        gradeFieldOptions.value = data.grade_field_options || [];
        participationRows.value = (data.students || []).map((s) => ({
          ...s,
          draftScore: s.score !== null && s.score !== undefined ? String(s.score) : "",
          draftFeedback: s.feedback || "",
        }));
      } catch (err) {
        toast.error(err);
      } finally {
        loadingGradesModal.value = false;
      }
    };

    const openGradesModal = async () => {
      showGradesModal.value = true;
      participationSearch.value = "";
      expandedPersonId.value = null;
      await loadParticipationData();
    };

    const filteredParticipationRows = computed(() => {
      const q = participationSearch.value.trim().toLowerCase();
      if (!q) return participationRows.value;
      return participationRows.value.filter(
        (r) =>
          (r.names || "").toLowerCase().includes(q) ||
          (r.document_number || "").toLowerCase().includes(q)
      );
    });

    const gradedCount = computed(
      () => participationRows.value.filter((r) => r.draftScore !== "" && r.draftScore !== null).length
    );

    const applySuggestedScoreToActive = () => {
      const val = Number(quickFillScore.value);
      const maxScore = Number(forumConfig.value.max_score || 20);
      if (!Number.isFinite(val) || val < 0 || val > maxScore || !hasAtMost2Decimals(val)) {
        toast.error(`La nota sugerida debe estar entre 0 y ${maxScore} (máximo 2 decimales)`);
        return;
      }
      let updated = 0;
      participationRows.value.forEach((row) => {
        if (row.total_participations > 0 && (row.draftScore === "" || row.draftScore === null)) {
          row.draftScore = String(val);
          updated++;
        }
      });
      if (updated === 0) {
        toast.info("No hay estudiantes participantes pendientes de nota");
      } else {
        toast.success(`Se asignó ${val} a ${updated} estudiante(s) con participación`);
      }
    };

    const saveAllParticipationGrades = async () => {
      const maxScore = Number(forumConfig.value.max_score || 20);
      const payload = [];
      for (const row of participationRows.value) {
        const raw = String(row.draftScore ?? "").trim();
        let parsed = null;
        if (raw !== "") {
          parsed = Number(raw);
          if (!Number.isFinite(parsed) || parsed < 0 || parsed > maxScore || !hasAtMost2Decimals(parsed)) {
            toast.error(`Nota inválida para ${row.names}: debe estar entre 0 y ${maxScore} (máximo 2 decimales)`);
            return;
          }
        }
        payload.push({
          person_id: row.person_id,
          score: parsed,
          feedback: row.draftFeedback || "",
        });
      }
      savingGrades.value = true;
      try {
        const res = await ForumService.saveParticipation(props.classroomId, { grades: payload });
        const data = res?.data || {};
        participationRows.value = (data.students || []).map((s) => ({
          ...s,
          draftScore: s.score !== null && s.score !== undefined ? String(s.score) : "",
          draftFeedback: s.feedback || "",
        }));
        toast.success("Notas de participación guardadas");
        await fetchPosts(false);
      } catch (err) {
        toast.error(err);
      } finally {
        savingGrades.value = false;
      }
    };

    // Calificación rápida desde un post o comentario
    const openQuickGrade = (entry) => {
      if (!viewerCanManage.value || !forumConfig.value.enable_grading) return;
      quickGradeTarget.value = {
        person_id: entry.person_id,
        person: entry.person,
        score:
          entry.participation_grade?.score !== null && entry.participation_grade?.score !== undefined
            ? String(entry.participation_grade.score)
            : "",
        feedback: entry.participation_grade?.feedback || "",
      };
    };

    const saveQuickGrade = async () => {
      const t = quickGradeTarget.value;
      if (!t) return;
      const maxScore = Number(forumConfig.value.max_score || 20);
      const raw = String(t.score ?? "").trim();
      let parsed = null;
      if (raw !== "") {
        parsed = Number(raw);
        if (!Number.isFinite(parsed) || parsed < 0 || parsed > maxScore || !hasAtMost2Decimals(parsed)) {
          toast.error(`La nota debe estar entre 0 y ${maxScore} (máximo 2 decimales)`);
          return;
        }
      }
      savingQuickGrade.value = true;
      try {
        await ForumService.saveParticipation(props.classroomId, {
          grades: [
            {
              person_id: t.person_id,
              score: parsed,
              feedback: t.feedback || "",
            },
          ],
        });
        toast.success(`Nota guardada para ${t.person}`);
        quickGradeTarget.value = null;
        await fetchPosts(false);
      } catch (err) {
        toast.error(err);
      } finally {
        savingQuickGrade.value = false;
      }
    };

    onMounted(() => {
      ensureForumStyles();
      window.addEventListener("scroll", handleScroll);
      initialLoading.value = true;
      fetchPosts(false);
      pollHandle.value = setInterval(() => {
        if (
          !showConfigModal.value &&
          !showGradesModal.value &&
          !quickGradeTarget.value &&
          !showComposer.value &&
          activeCommentPostId.value === -1
        ) {
          fetchPosts(false);
        }
      }, 60000);
    });

    onUnmounted(() => {
      window.removeEventListener("scroll", handleScroll);
      if (pollHandle.value) clearInterval(pollHandle.value);
    });

    // Render helpers
    const renderAvatar = (photo, size = "default", isTeacher = false) =>
      photo
        ? h(VAvatar, { size, class: "mr-2", image: HelperClass.getUrlImage(photo) })
        : h(
            VAvatar,
            { size, class: "mr-2", color: isTeacher ? "primary" : "secondary", variant: "tonal" },
            { default: () => [h(VIcon, { size: size === "small" ? "small" : "default", icon: "tabler-user" })] }
          );

    const renderGradeBadge = (entry) => {
      if (!viewerCanManage.value || !forumConfig.value.enable_grading || entry.is_teacher || !entry.person_id) {
        return null;
      }
      const grade = entry.participation_grade;
      const hasScore = grade && grade.score !== null && grade.score !== undefined;
      return h(
        VChip,
        {
          size: "x-small",
          color: hasScore ? "success" : "warning",
          variant: hasScore ? "flat" : "tonal",
          class: "ml-2 cursor-pointer",
          style: { cursor: "pointer" },
          onClick: () => openQuickGrade(entry),
        },
        {
          default: () => [
            h(VIcon, { start: true, size: "12", icon: hasScore ? "tabler-award" : "tabler-edit" }),
            hasScore ? `Nota: ${grade.score}/${forumConfig.value.max_score}` : "Calificar participación",
          ],
        }
      );
    };

    const renderConfigSummaryBar = () => {
      const cfg = forumConfig.value;
      const meta = currentModeMeta.value;

      if (viewerCanManage.value) {
        return h(
          VCard,
          { class: "mb-4", variant: "tonal", color: "primary" },
          {
            default: () => [
              h(VCardText, { class: "d-flex flex-wrap align-center justify-space-between gap-3 py-3" }, {
                default: () => [
                  h("div", { class: "d-flex flex-wrap align-center gap-2" }, [
                    h(VChip, { color: meta.color, variant: "flat", size: "small" }, {
                      default: () => [h(VIcon, { start: true, size: "14", icon: meta.icon }), `Modo: ${meta.short}`],
                    }),
                    h(VChip, { color: cfg.allow_student_files ? "info" : "secondary", variant: "tonal", size: "small" }, {
                      default: () => [
                        h(VIcon, { start: true, size: "14", icon: "tabler-paperclip" }),
                        cfg.allow_student_files ? "Adjuntos estudiante: Permitidos" : "Adjuntos estudiante: Bloqueados",
                      ],
                    }),
                    h(VChip, { color: cfg.enable_grading ? "success" : "secondary", variant: "tonal", size: "small" }, {
                      default: () => [
                        h(VIcon, { start: true, size: "14", icon: "tabler-certificate" }),
                        cfg.enable_grading ? `Calificación activa (0–${cfg.max_score})` : "Sin calificación activa",
                      ],
                    }),
                    cfg.enable_grading && cfg.linked_field_label
                      ? h(VChip, { color: "primary", variant: "outlined", size: "small" }, {
                          default: () => `Control Eval.: ${cfg.linked_field_label}`,
                        })
                      : null,
                  ]),
                  h("div", { class: "d-flex flex-wrap align-center gap-2" }, [
                    h(VBtn, {
                      variant: "outlined",
                      color: "primary",
                      size: "small",
                      onClick: openConfigModal,
                    }, {
                      default: () => [h(VIcon, { start: true, size: "16", icon: "tabler-settings" }), "Configurar foro"],
                    }),
                    h(VBtn, {
                      variant: cfg.enable_grading ? "flat" : "tonal",
                      color: cfg.enable_grading ? "success" : "primary",
                      size: "small",
                      onClick: openGradesModal,
                    }, {
                      default: () => [
                        h(VIcon, { start: true, size: "16", icon: "tabler-award" }),
                        cfg.enable_grading ? "Notas de participación" : "Ver participaciones",
                      ],
                    }),
                    !showComposer.value
                      ? h(VBtn, {
                          color: "primary",
                          variant: "elevated",
                          size: "small",
                          onClick: () => (showComposer.value = true),
                        }, {
                          default: () => [h(VIcon, { start: true, size: "16", icon: "tabler-plus" }), "Publicar"],
                        })
                      : null,
                  ]),
                ],
              }),
              cfg.instructions
                ? h("div", { class: "px-4 pb-3 text-body-2 text-medium-emphasis" }, `Indicaciones activas: ${cfg.instructions}`)
                : null,
            ],
          }
        );
      }

      // Vista Estudiante: reglas claras + tarjeta "Mi participación en el foro"
      return h("div", { class: "mb-4 d-flex flex-column gap-3" }, [
        h(
          VAlert,
          {
            type: meta.color === "secondary" ? "warning" : meta.color,
            variant: "tonal",
            density: "compact",
            border: "start",
          },
          {
            default: () => [
              h("div", { class: "d-flex flex-wrap align-center justify-space-between gap-2" }, [
                h("div", null, [
                  h("div", { class: "font-weight-semibold" }, `Reglas del foro · ${meta.label}`),
                  h("div", { class: "text-body-2 mt-1" }, meta.studentBanner),
                  cfg.instructions ? h("div", { class: "text-body-2 mt-1 font-italic" }, `Indicaciones del docente: ${cfg.instructions}`) : null,
                ]),
                canStudentCreatePost.value && !showComposer.value
                  ? h(VBtn, {
                      color: "primary",
                      variant: "elevated",
                      size: "small",
                      onClick: () => (showComposer.value = true),
                    }, {
                      default: () => [h(VIcon, { start: true, size: "16", icon: "tabler-plus" }), "Publicar"],
                    })
                  : null,
              ]),
            ],
          }
        ),
        forumConfig.value.enable_grading && myParticipation.value
          ? h(VCard, { variant: "outlined", class: "border-primary" }, {
              default: () => [
                h(VCardText, { class: "d-flex flex-wrap align-center justify-space-between gap-3 py-3" }, {
                  default: () => [
                    h("div", { class: "d-flex flex-wrap align-center gap-3" }, [
                      h(VAvatar, { color: "primary", variant: "tonal", size: "38" }, {
                        default: () => [h(VIcon, { icon: "tabler-award" })],
                      }),
                      h("div", null, [
                        h("div", { class: "text-subtitle-1 font-weight-semibold" }, "Mi participación en el foro"),
                        h(
                          "div",
                          { class: "text-body-2 text-medium-emphasis" },
                          `${myParticipation.value.posts_count} publicación(es) · ${myParticipation.value.comments_count} comentario(s)`
                        ),
                        myParticipation.value.feedback
                          ? h("div", { class: "text-body-2 mt-1" }, `Comentario docente: "${myParticipation.value.feedback}"`)
                          : null,
                        cfg.linked_field_label
                          ? h("div", { class: "text-caption text-medium-emphasis mt-1" }, `Registrado también en: ${cfg.linked_field_label}`)
                          : null,
                      ]),
                    ]),
                    h("div", { class: "d-flex align-center gap-2" }, [
                      myParticipation.value.score !== null && myParticipation.value.score !== undefined
                        ? h(
                            VChip,
                            {
                              color: myParticipation.value.score >= cfg.max_score * 0.65 ? "success" : "warning",
                              variant: "flat",
                              size: "large",
                              class: "font-weight-bold",
                            },
                            { default: () => `Nota: ${myParticipation.value.score} / ${cfg.max_score}` }
                          )
                        : h(
                            VChip,
                            { color: "secondary", variant: "tonal" },
                            { default: () => `Pendiente de calificación (máx. ${cfg.max_score})` }
                          ),
                    ]),
                  ],
                }),
              ],
            })
          : null,
      ]);
    };

    const renderNewPostComposer = () => {
      if (!showComposer.value) return null;
      return h(VCard, { class: "mb-4" }, {
        default: () => [
          h(VCardTitle, { class: "mt-3" }, { default: () => [" Publica un nuevo post "] }),
          h(VCardText, { style: { position: "relative" } }, {
            default: () => [
              h(QuillEditor, {
                content: postContent.value,
                "onUpdate:content": (val) => (postContent.value = val),
                theme: "snow",
                toolbar: QUILL_TOOLBAR,
                style: { "min-height": "5rem !important" },
                "content-type": "html",
                placeholder: "Escribe una publicación...",
              }),
              canUserAttachFiles.value
                ? h("div", null, [
                    h("p", { class: "text-h6 mt-4 mb-2" }, "Archivos"),
                    h(VRow, null, {
                      default: () => [
                        ...postFiles.value.map((fw, idx) =>
                          h(VCol, { key: `pfile-${idx}`, cols: "12", md: "3", sm: "6" }, {
                            default: () => [
                              h(ResourceItem, {
                                progress: fw.progress,
                                "content-resource": fw.file.metaData,
                                removable: "",
                                onRemove: () => postFiles.value.splice(idx, 1),
                              }),
                            ],
                          })
                        ),
                        h(VCol, { cols: "12", md: "3", sm: "6" }, {
                          default: () => [
                            h(VBtn, {
                              icon: "tabler-plus",
                              variant: "outlined",
                              color: "primary",
                              size: "small",
                              onClick: () => postFileInput.value && postFileInput.value.click(),
                            }),
                            h("input", {
                              ref: postFileInput,
                              type: "file",
                              style: { display: "none" },
                              multiple: true,
                              onChange: (e) => {
                                postFiles.value.push(...buildPickedFileWrappers(e.target.files, postFiles.value.length));
                              },
                            }),
                          ],
                        }),
                      ],
                    }),
                  ])
                : h("div", { class: "text-caption text-medium-emphasis mt-3" }, "El docente deshabilitó el envío de archivos adjuntos para estudiantes."),
              publishingPost.value
                ? h("div", { style: { position: "absolute", top: 0, left: 0, width: "100%", height: "100%", background: "rgba(255,255,255,0.6)" } })
                : null,
            ],
          }),
          h(VCardActions, { class: "d-flex justify-end gap-2 px-4 pb-4" }, {
            default: () => [
              h(VBtn, {
                text: "Cancelar",
                variant: "outlined",
                loading: publishingPost.value,
                onClick: () => {
                  showComposer.value = false;
                  postContent.value = "";
                  postFiles.value = [];
                },
              }),
              h(VBtn, {
                text: "Publicar",
                variant: "elevated",
                color: "primary",
                loading: publishingPost.value,
                onClick: createPost,
              }),
            ],
          }),
        ],
      });
    };

    const renderPostCard = (post) => {
      const isAuthor = Number(post.user_id) === Number(currentUserId.value);
      const canEditPost = isAuthor;
      const canDeletePost = isAuthor || viewerCanManage.value;
      const menuActions = [];
      if (canEditPost) menuActions.push({ title: "Editar", action: () => (editingPost.value = post) });
      if (canDeletePost) menuActions.push({ title: "Eliminar", action: () => deletePost(post.id) });

      return h(VCard, { key: post.id, class: "mb-4" }, {
        default: () => [
          h(VCardTitle, { class: "d-flex justify-space-between align-center mt-2" }, {
            default: () => [
              h("div", { class: "d-flex align-center flex-wrap" }, [
                renderAvatar(post.photo, "default", post.is_teacher),
                h("div", null, [
                  h("div", { class: "d-flex align-center flex-wrap" }, [
                    h("span", null, post.person),
                    post.is_teacher
                      ? h(VChip, { size: "x-small", color: "primary", variant: "tonal", class: "ml-2" }, { default: () => "Docente" })
                      : null,
                    renderGradeBadge(post),
                  ]),
                  h("div", { class: "text-caption text-medium-emphasis" }, DateFormatting.formatShort(new Date(post.date))),
                ]),
              ]),
              menuActions.length > 0
                ? h(VMenu, null, {
                    activator: ({ props: menuProps }) =>
                      h(VBtn, {
                        ...menuProps,
                        color: "secondary",
                        density: "compact",
                        icon: "tabler-dots-vertical",
                        variant: "plain",
                        loading: busyPostIds.value.includes(post.id),
                      }),
                    default: () => [
                      h(VList, null, {
                        default: () =>
                          menuActions.map((act, idx) =>
                            h(VListItem, { key: idx, value: idx, onClick: act.action }, {
                              default: () => [h(VListItemTitle, null, { default: () => act.title })],
                            })
                          ),
                      }),
                    ],
                  })
                : null,
            ],
          }),
          h(VCardText, { style: { "padding-left": "70px" } }, {
            default: () => [
              h("div", { class: post.files.length > 0 ? "mb-5" : "", innerHTML: post.value }),
              post.files.length > 0
                ? h(VRow, { class: "mb-4" }, {
                    default: () =>
                      post.files.map((file) =>
                        h(VCol, { key: file.id, cols: "12", md: "3", sm: "6" }, {
                          default: () => [h(ResourceItem, { "content-resource": file })],
                        })
                      ),
                  })
                : null,
              h("div", { class: ["text-h5", post.files.length === 0 ? "pt-2" : ""] }, [
                h("div", { class: "d-flex align-center justify-space-between mb-2" }, [
                  h("div", null, "Comentarios"),
                  canUserComment.value
                    ? h(VBtn, {
                        variant: "plain",
                        color: "primary",
                        disabled: busyPostIds.value.includes(post.id),
                        onClick: () => openCommentBox(post.id),
                      }, { default: () => "Agregar comentario" })
                    : h("span", { class: "text-caption text-medium-emphasis" }, "Respuestas cerradas (solo lectura)"),
                ]),
                activeCommentPostId.value === post.id
                  ? h("div", { class: "mb-4 pa-3 rounded border" }, [
                      h(QuillEditor, {
                        content: commentContent.value,
                        "onUpdate:content": (v) => (commentContent.value = v),
                        theme: "snow",
                        toolbar: QUILL_TOOLBAR,
                        style: { "min-height": "5rem !important", "margin-bottom": "12px" },
                        "content-type": "html",
                        placeholder: "Escribe tu respuesta o comentario...",
                      }),
                      canUserAttachFiles.value
                        ? h("div", { class: "mb-3" }, [
                            h("div", { class: "text-body-2 font-weight-medium mb-2" }, "Adjuntar archivos (opcional)"),
                            h(VRow, null, {
                              default: () => [
                                ...commentFiles.value.map((fw, idx) =>
                                  h(VCol, { key: `cfile-${idx}`, cols: "12", md: "3", sm: "6" }, {
                                    default: () => [
                                      h(ResourceItem, {
                                        progress: fw.progress,
                                        "content-resource": fw.file.metaData,
                                        removable: "",
                                        onRemove: () => commentFiles.value.splice(idx, 1),
                                      }),
                                    ],
                                  })
                                ),
                                h(VCol, { cols: "12", md: "3", sm: "6" }, {
                                  default: () => [
                                    h(VBtn, {
                                      icon: "tabler-paperclip",
                                      variant: "outlined",
                                      color: "primary",
                                      size: "small",
                                      onClick: () => commentFileInput.value && commentFileInput.value.click(),
                                    }),
                                    h("input", {
                                      ref: commentFileInput,
                                      type: "file",
                                      style: { display: "none" },
                                      multiple: true,
                                      onChange: (e) => {
                                        commentFiles.value.push(...buildPickedFileWrappers(e.target.files, commentFiles.value.length));
                                      },
                                    }),
                                  ],
                                }),
                              ],
                            }),
                          ])
                        : h("div", { class: "text-caption text-medium-emphasis mb-2" }, "Adjuntos deshabilitados por el docente."),
                      h("div", { class: "d-flex justify-end gap-2" }, [
                        h(VBtn, {
                          variant: "outlined",
                          disabled: sendingComment.value,
                          onClick: () => {
                            activeCommentPostId.value = -1;
                            commentFiles.value = [];
                          },
                        }, { default: () => "Cancelar" }),
                        h(VBtn, {
                          color: "primary",
                          loading: sendingComment.value,
                          onClick: () => sendComment(post),
                        }, { default: () => "Publicar" }),
                      ]),
                    ])
                  : null,
                post.hidden_comments_count > 0 && !post.student_has_replied
                  ? h(VAlert, { type: "warning", variant: "tonal", density: "compact", class: "mb-3 text-body-2" }, {
                      default: () =>
                        `Modo Responder primero: envía tu comentario para ver ${post.hidden_comments_count} respuesta(s) de tus compañeros.`,
                    })
                  : null,
                post.comments.length > 0
                  ? h(VTimeline, { density: "compact", align: "start", "truncate-line": "both", class: "v-timeline-density-compact" }, {
                      default: () =>
                        post.comments.slice(0, 3 * (post.showComments || 1)).map((c) => {
                          const canDeleteThisComment = Number(c.user_id) === Number(currentUserId.value) || viewerCanManage.value;
                          return h(VTimelineItem, { key: c.id }, {
                            icon: () => renderAvatar(c.photo, "small", c.is_teacher),
                            default: () => [
                              h("div", { class: "d-flex align-center justify-space-between gap-2" }, [
                                h("div", { class: "d-flex align-center flex-wrap" }, [
                                  h("span", { class: "text-subtitle-1 font-weight-medium" }, c.person),
                                  c.is_teacher
                                    ? h(VChip, { size: "x-small", color: "primary", variant: "tonal", class: "ml-2" }, { default: () => "Docente" })
                                    : null,
                                  renderGradeBadge(c),
                                  h("span", { class: "text-caption text-medium-emphasis ml-2" }, DateFormatting.formatShort(new Date(c.date))),
                                ]),
                                canDeleteThisComment
                                  ? h(VBtn, {
                                      icon: "tabler-trash",
                                      size: "x-small",
                                      variant: "text",
                                      color: "error",
                                      loading: busyCommentIds.value.includes(c.id),
                                      onClick: () => deleteComment(c.id),
                                    })
                                  : null,
                              ]),
                              h("div", { class: "text-body-1 mb-2", innerHTML: c.value }),
                              c.files && c.files.length > 0
                                ? h(VRow, { class: "mb-2" }, {
                                    default: () =>
                                      c.files.map((cf) =>
                                        h(VCol, { key: cf.id, cols: "12", md: "4", sm: "6" }, {
                                          default: () => [h(ResourceItem, { "content-resource": cf })],
                                        })
                                      ),
                                  })
                                : null,
                            ],
                          });
                        }),
                    })
                  : null,
                post.comments.length > (post.showComments || 1) * 3
                  ? h(VBtn, {
                      variant: "plain",
                      class: "ml-9",
                      onClick: () => (post.showComments = (post.showComments || 1) + 1),
                    }, {
                      default: () => ["Mostrar más comentarios ", h(VIcon, { right: true, icon: "tabler-chevron-down" })],
                    })
                  : null,
                post.comments.length === 0 && !(post.hidden_comments_count > 0)
                  ? h("div", { class: "text-subtitle-2 font-italic text-medium-emphasis" }, "Aún no hay comentarios")
                  : null,
              ]),
            ],
          }),
        ],
      });
    };

    const renderConfigModal = () =>
      h(Modal, {
        visible: showConfigModal.value,
        isPersistent: true,
        isScrollable: true,
        width: "700",
        onClose: () => (showConfigModal.value = false),
      }, {
        default: () => [
          h(VCard, null, {
            default: () => [
              h(VToolbar, null, {
                default: () => [
                  h(VToolbarTitle, null, { default: () => "Configurar foro del curso" }),
                  h(VSpacer),
                  h(VBtn, { icon: true, onClick: () => (showConfigModal.value = false) }, {
                    default: () => [h(VIcon, null, { default: () => "mdi-close" })],
                  }),
                ],
              }),
              h(VCardText, { class: "pa-5" }, {
                default: () =>
                  loadingConfigModal.value
                    ? h("div", { class: "d-flex justify-center py-8" }, [h(VProgressCircular, { indeterminate: true, color: "primary" })])
                    : [
                        h("div", { class: "text-subtitle-1 font-weight-semibold mb-2" }, "Modo de respuesta del estudiante"),
                        h(VRadioGroup, {
                          modelValue: configForm.value.student_response_mode,
                          "onUpdate:modelValue": (val) => (configForm.value.student_response_mode = val),
                          class: "mb-3",
                        }, {
                          default: () =>
                            Object.entries(RESPONSE_MODE_META).map(([key, info]) =>
                              h("div", { key, class: "mb-2" }, [
                                h(VRadio, { value: key, label: info.label }),
                                h("div", { class: "text-caption text-medium-emphasis ml-8 mt-n1" }, info.teacherDesc),
                              ])
                            ),
                        }),
                        h(VDivider, { class: "my-3" }),
                        h("div", { class: "text-subtitle-1 font-weight-semibold mb-1" }, "Adjuntos en respuestas"),
                        h(VSwitch, {
                          modelValue: configForm.value.allow_student_files,
                          "onUpdate:modelValue": (val) => (configForm.value.allow_student_files = Boolean(val)),
                          color: "primary",
                          inset: true,
                          hideDetails: true,
                          label: "Permitir que los estudiantes suban archivos al publicar o comentar",
                        }),
                        h(VDivider, { class: "my-4" }),
                        h("div", { class: "text-subtitle-1 font-weight-semibold mb-1" }, "Calificación por participación"),
                        h(VSwitch, {
                          modelValue: configForm.value.enable_grading,
                          "onUpdate:modelValue": (val) => (configForm.value.enable_grading = Boolean(val)),
                          color: "primary",
                          inset: true,
                          hideDetails: true,
                          label: "Habilitar evaluación con nota por participación en el foro",
                        }),
                        configForm.value.enable_grading
                          ? h("div", { class: "mt-4 pa-3 rounded border" }, [
                              h(VRow, null, {
                                default: () => [
                                  h(VCol, { cols: "12", md: "4" }, {
                                    default: () => [
                                      h(AppTextField, {
                                        modelValue: configForm.value.max_score,
                                        "onUpdate:modelValue": (v) => (configForm.value.max_score = v),
                                        label: "Nota máxima",
                                        type: "number",
                                        min: 1,
                                        max: 100,
                                        step: "0.01",
                                        hint: "Por defecto: 20",
                                        "persistent-hint": true,
                                      }),
                                    ],
                                  }),
                                  h(VCol, { cols: "12", md: "8" }, {
                                    default: () => [
                                      h(AppSelect, {
                                        modelValue: configForm.value.indicator_grade_field_id,
                                        "onUpdate:modelValue": (v) => (configForm.value.indicator_grade_field_id = v),
                                        label: "Vincular al Control de Evaluación (opcional)",
                                        items: [
                                          { id: null, title: "Solo nota del foro (no vincular)" },
                                          ...gradeFieldOptions.value,
                                        ],
                                        "item-title": "title",
                                        "item-value": "id",
                                      }),
                                    ],
                                  }),
                                ],
                              }),
                              h(
                                "div",
                                { class: "text-caption text-medium-emphasis mt-2" },
                                gradeFieldOptions.value.length > 0
                                  ? "Si vinculas un campo de indicador, la nota de participación se reflejará automáticamente en el Control de Evaluación y promedios."
                                  : "Si Administración aún no ha creado campos por indicador en este curso, puedes calificar igual usando solo la nota del foro."
                              ),
                            ])
                          : null,
                        h(VDivider, { class: "my-4" }),
                        h(AppTextarea, {
                          modelValue: configForm.value.instructions,
                          "onUpdate:modelValue": (v) => (configForm.value.instructions = v),
                          label: "Indicaciones para el estudiante (opcional)",
                          rows: 2,
                          "auto-grow": true,
                          placeholder: "Ej.: Participa con argumento propio y responde a un compañero.",
                        }),
                      ],
              }),
              h(VCardActions, { class: "d-flex justify-end gap-2 px-5 pb-4" }, {
                default: () => [
                  h(VBtn, { variant: "outlined", disabled: savingConfig.value, onClick: () => (showConfigModal.value = false) }, { default: () => "Cancelar" }),
                  h(VBtn, { color: "primary", variant: "flat", loading: savingConfig.value, onClick: submitConfig }, { default: () => "Guardar configuración" }),
                ],
              }),
            ],
          }),
        ],
      });

    const renderGradesModal = () =>
      h(Modal, {
        visible: showGradesModal.value,
        isPersistent: true,
        isScrollable: true,
        width: "1050",
        onClose: () => (showGradesModal.value = false),
      }, {
        default: () => [
          h(VCard, null, {
            default: () => [
              h(VToolbar, null, {
                default: () => [
                  h(VToolbarTitle, null, { default: () => "Participación y notas del foro" }),
                  h(VSpacer),
                  h(VBtn, { icon: true, onClick: () => (showGradesModal.value = false) }, {
                    default: () => [h(VIcon, null, { default: () => "mdi-close" })],
                  }),
                ],
              }),
              h(VCardText, { class: "pa-5" }, {
                default: () =>
                  loadingGradesModal.value
                    ? h("div", { class: "d-flex justify-center py-8" }, [h(VProgressCircular, { indeterminate: true, color: "primary" })])
                    : [
                        !forumConfig.value.enable_grading
                          ? h(VAlert, { type: "info", variant: "tonal", density: "compact", class: "mb-4" }, {
                              default: () => [
                                h("div", { class: "d-flex flex-wrap align-center justify-space-between gap-2" }, [
                                  h("span", null, "La calificación por participación está desactivada. Actívala en Configurar foro para asignar notas."),
                                  h(VBtn, {
                                    size: "small",
                                    color: "primary",
                                    variant: "flat",
                                    onClick: () => {
                                      showGradesModal.value = false;
                                      openConfigModal();
                                    },
                                  }, { default: () => "Configurar foro" }),
                                ]),
                              ],
                            })
                          : null,
                        h("div", { class: "d-flex flex-wrap align-center justify-space-between gap-3 mb-4" }, [
                          h("div", { style: { minWidth: "240px", maxWidth: "340px", width: "100%" } }, [
                            h(AppTextField, {
                              modelValue: participationSearch.value,
                              "onUpdate:modelValue": (v) => (participationSearch.value = v || ""),
                              placeholder: "Buscar estudiante o DNI...",
                              "prepend-inner-icon": "tabler-search",
                              clearable: true,
                            }),
                          ]),
                          forumConfig.value.enable_grading
                            ? h("div", { class: "d-flex flex-wrap align-center gap-2" }, [
                                h(VChip, { color: "primary", variant: "tonal", size: "small" }, { default: () => `Escala: 0 – ${forumConfig.value.max_score}` }),
                                forumConfig.value.linked_field_label
                                  ? h(VChip, { color: "success", variant: "tonal", size: "small" }, { default: () => `Vinculado: ${forumConfig.value.linked_field_label}` })
                                  : null,
                                h("div", { style: { width: "95px" } }, [
                                  h(VTextField, {
                                    modelValue: quickFillScore.value,
                                    "onUpdate:modelValue": (v) => (quickFillScore.value = v),
                                    type: "number",
                                    min: 0,
                                    max: forumConfig.value.max_score,
                                    step: "0.01",
                                    density: "compact",
                                    hideDetails: true,
                                    label: "Sugerida",
                                  }),
                                ]),
                                h(VBtn, {
                                  size: "small",
                                  variant: "tonal",
                                  color: "primary",
                                  onClick: applySuggestedScoreToActive,
                                }, { default: () => "Llenar a activos sin nota" }),
                              ])
                            : null,
                        ]),
                        h(VTable, { density: "comfortable", hover: true }, {
                          default: () => [
                            h("thead", null, [
                              h("tr", null, [
                                h("th", null, "#"),
                                h("th", null, "Estudiante"),
                                h("th", { class: "text-center" }, "Posts"),
                                h("th", { class: "text-center" }, "Comentarios"),
                                h("th", { class: "text-center" }, "Total"),
                                forumConfig.value.enable_grading ? h("th", { style: { width: "120px" } }, `Nota (/${forumConfig.value.max_score})`) : null,
                                forumConfig.value.enable_grading ? h("th", { style: { minWidth: "200px" } }, "Retroalimentación") : null,
                                h("th", { class: "text-center" }, "Aportes"),
                              ]),
                            ]),
                            h("tbody", null,
                              filteredParticipationRows.value.length === 0
                                ? [h("tr", null, [h("td", { colspan: forumConfig.value.enable_grading ? 8 : 6, class: "text-center py-6 text-medium-emphasis" }, "No se encontraron estudiantes")])]
                                : filteredParticipationRows.value.flatMap((row, idx) => {
                                    const rows = [
                                      h("tr", { key: `row-${row.person_id}` }, [
                                        h("td", null, idx + 1),
                                        h("td", null, [
                                          h("div", { class: "font-weight-medium" }, row.names),
                                          row.document_number ? h("div", { class: "text-caption text-medium-emphasis" }, row.document_number) : null,
                                        ]),
                                        h("td", { class: "text-center" }, row.posts_count),
                                        h("td", { class: "text-center" }, row.comments_count),
                                        h("td", { class: "text-center" }, [
                                          h(VChip, { size: "x-small", color: row.total_participations > 0 ? "success" : "secondary", variant: "tonal" }, {
                                            default: () => row.total_participations,
                                          }),
                                        ]),
                                        forumConfig.value.enable_grading
                                          ? h("td", null, [
                                              h(VTextField, {
                                                modelValue: row.draftScore,
                                                "onUpdate:modelValue": (v) => (row.draftScore = v),
                                                type: "number",
                                                min: 0,
                                                max: forumConfig.value.max_score,
                                                step: "0.01",
                                                density: "compact",
                                                hideDetails: true,
                                                placeholder: "—",
                                              }),
                                            ])
                                          : null,
                                        forumConfig.value.enable_grading
                                          ? h("td", null, [
                                              h(VTextField, {
                                                modelValue: row.draftFeedback,
                                                "onUpdate:modelValue": (v) => (row.draftFeedback = v),
                                                density: "compact",
                                                hideDetails: true,
                                                placeholder: "Comentario opcional...",
                                              }),
                                            ])
                                          : null,
                                        h("td", { class: "text-center" }, [
                                          row.interventions && row.interventions.length > 0
                                            ? h(VBtn, {
                                                size: "x-small",
                                                variant: "text",
                                                color: "primary",
                                                onClick: () =>
                                                  (expandedPersonId.value =
                                                    expandedPersonId.value === row.person_id ? null : row.person_id),
                                              }, {
                                                default: () => (expandedPersonId.value === row.person_id ? "Ocultar" : "Ver"),
                                              })
                                            : h("span", { class: "text-caption text-medium-emphasis" }, "Sin aportes"),
                                        ]),
                                      ]),
                                    ];
                                    if (expandedPersonId.value === row.person_id && row.interventions?.length) {
                                      rows.push(
                                        h("tr", { key: `det-${row.person_id}` }, [
                                          h("td", { colspan: forumConfig.value.enable_grading ? 8 : 6, class: "pa-3 bg-var-theme-background" }, [
                                            h("div", { class: "text-caption font-weight-semibold mb-2" }, `Últimas participaciones de ${row.names}:`),
                                            ...row.interventions.map((inv, j) =>
                                              h("div", { key: j, class: "text-body-2 mb-1" }, [
                                                h(VChip, { size: "x-small", variant: "tonal", color: "primary", class: "mr-2" }, { default: () => inv.kind }),
                                                h("span", { class: "text-caption text-medium-emphasis mr-2" }, DateFormatting.formatShort(new Date(inv.date))),
                                                h("span", null, inv.excerpt),
                                              ])
                                            ),
                                          ]),
                                        ])
                                      );
                                    }
                                    return rows;
                                  })
                            ),
                          ],
                        }),
                      ],
              }),
              h(VCardActions, { class: "d-flex justify-space-between align-center px-5 pb-4" }, {
                default: () => [
                  h("span", { class: "text-body-2 text-medium-emphasis" },
                    forumConfig.value.enable_grading
                      ? `${gradedCount.value} de ${participationRows.value.length} estudiantes con nota`
                      : `${participationRows.value.length} estudiantes en el curso`
                  ),
                  h("div", { class: "d-flex gap-2" }, [
                    h(VBtn, { variant: "outlined", disabled: savingGrades.value, onClick: () => (showGradesModal.value = false) }, { default: () => "Cerrar" }),
                    forumConfig.value.enable_grading
                      ? h(VBtn, { color: "primary", variant: "flat", loading: savingGrades.value, onClick: saveAllParticipationGrades }, { default: () => "Guardar notas" })
                      : null,
                  ]),
                ],
              }),
            ],
          }),
        ],
      });

    const renderQuickGradeModal = () =>
      h(Modal, {
        visible: Boolean(quickGradeTarget.value),
        isPersistent: true,
        width: "460",
        onClose: () => (quickGradeTarget.value = null),
      }, {
        default: () =>
          quickGradeTarget.value
            ? [
                h(VCard, null, {
                  default: () => [
                    h(VToolbar, null, {
                      default: () => [
                        h(VToolbarTitle, null, { default: () => "Calificar participación" }),
                        h(VSpacer),
                        h(VBtn, { icon: true, onClick: () => (quickGradeTarget.value = null) }, {
                          default: () => [h(VIcon, null, { default: () => "mdi-close" })],
                        }),
                      ],
                    }),
                    h(VCardText, { class: "pa-5" }, {
                      default: () => [
                        h("div", { class: "text-subtitle-1 font-weight-semibold mb-3" }, quickGradeTarget.value.person),
                        h(AppTextField, {
                          modelValue: quickGradeTarget.value.score,
                          "onUpdate:modelValue": (v) => (quickGradeTarget.value.score = v),
                          label: `Nota de participación (0 – ${forumConfig.value.max_score})`,
                          type: "number",
                          min: 0,
                          max: forumConfig.value.max_score,
                          step: "0.01",
                          class: "mb-3",
                        }),
                        h(AppTextarea, {
                          modelValue: quickGradeTarget.value.feedback,
                          "onUpdate:modelValue": (v) => (quickGradeTarget.value.feedback = v),
                          label: "Retroalimentación (opcional)",
                          rows: 2,
                          "auto-grow": true,
                        }),
                      ],
                    }),
                    h(VCardActions, { class: "d-flex justify-end gap-2 px-5 pb-4" }, {
                      default: () => [
                        h(VBtn, { variant: "outlined", disabled: savingQuickGrade.value, onClick: () => (quickGradeTarget.value = null) }, { default: () => "Cancelar" }),
                        h(VBtn, { color: "primary", variant: "flat", loading: savingQuickGrade.value, onClick: saveQuickGrade }, { default: () => "Guardar nota" }),
                      ],
                    }),
                  ],
                }),
              ]
            : null,
      });

    return () => {
      if (initialLoading.value) {
        return h(Fragment, null, [0, 1, 2, 3].map((k) => h(VSkeletonLoader, { key: k, type: "list-item-avatar,paragraph", class: "mb-5" })));
      }

      return h(Fragment, null, [
        renderConfigSummaryBar(),
        renderNewPostComposer(),
        ...posts.value.map(renderPostCard),
        loadingMore.value
          ? h("div", { class: "d-flex justify-center flex-column align-center mt-10" }, [
              h(VProgressCircular, { indeterminate: true, color: "primary" }),
              " Cargando más publicaciones... ",
            ])
          : h("div", { class: "d-flex justify-center flex-column align-center mt-10" }, [
              posts.value.length !== 0
                ? " No hay más publicaciones "
                : !showComposer.value
                  ? h(VCard, { class: "w-100" }, {
                      default: () => [
                        h(VCardTitle, null, {
                          default: () => [
                            h("div", { class: "text-center my-10 text-h5" }, [
                              createTextVNode(" Aún no hay publicaciones disponibles"),
                              h("br"),
                              createTextVNode(
                                canStudentCreatePost.value
                                  ? "sé el primero en publicar "
                                  : "el docente iniciará los temas de discusión "
                              ),
                            ]),
                            h(VImg, { src: laptopGirlImg, alt: "Laptop girl", "max-width": 170, class: "mx-auto mb-10" }),
                          ],
                        }),
                      ],
                    })
                  : null,
            ]),
        editingPost.value
          ? h(EditForum, {
              post: editingPost.value,
              show: Boolean(editingPost.value),
              onClose: () => (editingPost.value = undefined),
              onUpdated: () => {
                editingPost.value = undefined;
                initialLoading.value = true;
                fetchPosts(false);
              },
            })
          : null,
        renderConfigModal(),
        renderGradesModal(),
        renderQuickGradeModal(),
      ]);
    };
  },
});

export { Pt as A, Ft as _, $t as a, It as b };
