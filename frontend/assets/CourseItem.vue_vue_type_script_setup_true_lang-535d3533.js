import {
  d as defineComponent,
  a3 as useUserStore,
  l as ref,
  h,
  a6 as VImg,
  a7 as fileUtils,
  bw as VProgressCircular,
  W as VBtn,
  M as VCardText,
  L as VCard,
  aB as toast,
} from "./index-8c561bc9.js";
import { C as ClassroomService } from "./classroom.service-af65ddb2.js";
import { l as laptopGirl } from "./laptop-girl-c0871a8e.js";
import { V as VChip } from "./VChip-14790242.js";
import { V as VRow, a as VCol } from "./VRow-d41af6d5.js";
import {
  renderCareerBanner,
  formatShiftLabel,
} from "./teacher-career-badge.js";

const CourseItem = defineComponent({
  __name: "CourseItem",
  props: {
    course: null,
    type: null,
  },
  emits: ["toggleFavorite", "imageChanged"],
  setup(props, { emit }) {
    const userStore = useUserStore();
    const togglingFavorite = ref(false);
    const uploadingImage = ref(false);
    const fileInput = ref(null);

    const handleToggleFavorite = () => {
      togglingFavorite.value = true;
      ClassroomService.toggleFavorite(props.course.id)
        .then((res) => {
          if (res.success) emit("toggleFavorite");
        })
        .catch((err) => {
          toast.error(err);
        })
        .finally(() => {
          togglingFavorite.value = false;
        });
    };

    const handlePickImage = () => {
      if (fileInput.value) fileInput.value.click();
    };

    const handleFileChange = (event) => {
      if (event.target.files.length > 0) {
        const file = event.target.files[0];
        if (!file.type.startsWith("image/")) {
          toast.error(`El archivo ${file.name} no es una imagen válida`);
          return;
        }
        const maxSize = 2 * 1024 * 1024;
        if (file.size > maxSize) {
          toast.error(`El archivo ${file.name} excede el tamaño máximo permitido de 2 MB`);
          return;
        }
        uploadingImage.value = true;
        ClassroomService.uploadImage({
          classroom_id: props.course.id,
          file,
        })
          .then((res) => {
            emit("imageChanged", res.data);
          })
          .catch((err) => {
            toast.error(err);
          })
          .finally(() => {
            uploadingImage.value = false;
          });
      }
    };

    return (ctx) => {
      const isTeacher = userStore.isTeacher();
      const isStudent = userStore.isStudent();
      const course = props.course || {};
      const shiftText = formatShiftLabel(course.shift);

      return h(
        VCard,
        { border: "", elevation: 0, class: "px-2 py-2 h-100 d-flex flex-column" },
        {
          default: () => [
            h(
              "div",
              {
                class: "d-flex",
                style: {
                  height: "100%",
                  "min-height": "200px",
                  "max-height": "250px",
                },
                cover: "",
              },
              [
                course.image !== null && course.image !== undefined
                  ? h(
                      VImg,
                      {
                        src: fileUtils.getUrlImage(course.image),
                        alt: "Course image",
                        class: "rounded",
                      },
                      {
                        placeholder: () =>
                          h("div", { class: "d-flex align-center justify-center fill-height" }, [
                            h(VProgressCircular, { indeterminate: "" }),
                          ]),
                        error: () =>
                          h(
                            VChip,
                            {
                              color: "primary",
                              class: "w-100 rounded d-flex align-center justify-center fill-height mb-3 pt-4",
                            },
                            {
                              default: () =>
                                h(VImg, {
                                  src: laptopGirl,
                                  alt: "Card girl image",
                                  width: "140",
                                  style: { "z-index": "2" },
                                }),
                            }
                          ),
                      }
                    )
                  : h(
                      VChip,
                      {
                        color: "primary",
                        class: "w-100 rounded d-flex align-center justify-center fill-height mb-3 pt-4",
                      },
                      {
                        default: () =>
                          h(VImg, {
                            src: laptopGirl,
                            alt: "Card girl image",
                            style: { "z-index": "2" },
                            width: "140",
                          }),
                      }
                    ),
                isStudent && !togglingFavorite.value
                  ? h(VBtn, {
                      style: { position: "absolute", top: "0", right: "0" },
                      class: "mt-2 mr-2",
                      color: "primary",
                      icon: course.is_favorite ? "tabler-star-filled" : "tabler-star",
                      variant: "text",
                      density: "comfortable",
                      size: "large",
                      onClick: handleToggleFavorite,
                    })
                  : null,
                isTeacher && !uploadingImage.value
                  ? h(VBtn, {
                      style: { position: "absolute", top: "0", right: "0" },
                      class: "mt-2 mr-2",
                      color: "white",
                      icon: "tabler-photo-edit",
                      density: "comfortable",
                      size: "large",
                      onClick: handlePickImage,
                    })
                  : null,
                h("input", {
                  ref: fileInput,
                  type: "file",
                  style: { display: "none" },
                  onChange: handleFileChange,
                }),
                togglingFavorite.value || uploadingImage.value
                  ? h(VProgressCircular, {
                      style: { position: "absolute", top: "0", right: "0" },
                      class: "mt-5 mr-5",
                      density: "comfortable",
                      indeterminate: "",
                      size: "20",
                      width: "3",
                    })
                  : null,
              ]
            ),
            h(
              VCardText,
              { class: isTeacher ? "px-4 pb-2 d-flex flex-column flex-grow-1" : "px-4 pb-2" },
              {
                default: () => [
                  h("div", { class: "d-flex align-center justify-space-between flex-wrap gap-1" }, [
                    h("div", { class: "d-flex align-center flex-wrap gap-1" }, [
                      h(
                        VChip,
                        { color: "primary", label: "", size: isTeacher ? "small" : undefined },
                        { default: () => ` Ciclo ${course.cycle} ` }
                      ),
                      course.credits !== null && course.credits !== undefined && Number(course.credits) > 0
                        ? h(
                            VChip,
                            { color: "success", variant: "tonal", label: "", size: isTeacher ? "small" : undefined },
                            { default: () => `${course.credits} créd.` }
                          )
                        : null,
                      isTeacher && course.section
                        ? h(
                            VChip,
                            { color: "secondary", variant: "tonal", label: "", size: "small" },
                            { default: () => `Sec. ${course.section}` }
                          )
                        : null,
                      isTeacher && shiftText
                        ? h(
                            VChip,
                            { color: "info", variant: "tonal", label: "", size: "small" },
                            { default: () => shiftText }
                          )
                        : null,
                    ]),
                    h(
                      VBtn,
                      {
                        style: { height: "auto" },
                        class: "px-0 py-0",
                        "append-icon": "tabler-users-plus",
                        variant: "text",
                        onClick: () =>
                          ctx.$router.push({
                            path: isStudent
                              ? `/courses/student-course/${course.id}`
                              : `/courses/teacher-course/${course.id}`,
                            query: { tab: "students", type: props.type },
                          }),
                      },
                      { default: () => String(course.students ?? 0) }
                    ),
                  ]),
                  isTeacher && course.study_program
                    ? h("div", { class: "mt-3" }, [
                        renderCareerBanner(course.study_program, course.study_program_id),
                      ])
                    : null,
                  h("div", { class: isTeacher ? "mt-3 mb-4" : "my-3" }, [
                    h("h4", null, course.course),
                    isStudent
                      ? h("p", { class: "mb-0" }, ` Tutor: ${course.teacher ?? "No asignado"}`)
                      : null,
                  ]),
                  h(
                    VRow,
                    { class: isTeacher ? "mb-1 mt-auto" : "mb-1", style: isTeacher ? { flex: "0 0 auto" } : undefined },
                    {
                      default: () =>
                        isStudent
                          ? [
                              h(VCol, { cols: "6" }, {
                                default: () =>
                                  h(
                                    VBtn,
                                    {
                                      color: "primary",
                                      variant: "outlined",
                                      width: "100%",
                                      onClick: () =>
                                        ctx.$router.push({
                                          path: `/courses/student-course/${course.id}`,
                                          query: { tab: "scores", type: props.type },
                                        }),
                                    },
                                    { default: () => " Calificaciones " }
                                  ),
                              }),
                              h(VCol, { cols: "6" }, {
                                default: () =>
                                  h(
                                    VBtn,
                                    {
                                      color: "primary",
                                      variant: "flat",
                                      width: "100%",
                                      onClick: () =>
                                        ctx.$router.push({
                                          path: `/courses/student-course/${course.id}`,
                                          query: { tab: "content", type: props.type },
                                        }),
                                    },
                                    { default: () => " Ver contenido " }
                                  ),
                              }),
                            ]
                          : h(VCol, { cols: "12" }, {
                              default: () =>
                                h(
                                  VBtn,
                                  {
                                    color: "primary",
                                    variant: "flat",
                                    width: "100%",
                                    onClick: () =>
                                      ctx.$router.push({
                                        path: `/courses/teacher-course/${course.id}`,
                                        query: { tab: "content", type: props.type },
                                      }),
                                  },
                                  { default: () => " Administrar curso " }
                                ),
                            }),
                    }
                  ),
                ],
              }
            ),
          ],
        }
      );
    };
  },
});

export { CourseItem as _ };
