import { _ as CourseItem } from "./CourseItem.vue_vue_type_script_setup_true_lang-535d3533.js";
import {
  d as defineComponent,
  a3 as useUserStore,
  l as ref,
  J as computed,
  ax as onBeforeMount,
  h,
  L as VCard,
  aB as toast,
} from "./index-8c561bc9.js";
import { C as ClassroomService } from "./classroom.service-af65ddb2.js";
import { B as BookImage, P as PencilRocketImage } from "./pencil-rocket-162a63cb.js";
import { a as VCol, V as VRow } from "./VRow-d41af6d5.js";
import { V as VSkeletonLoader } from "./VSkeletonLoader-879d1a83.js";
import { V as VSpacer } from "./VSpacer-5736ebc7.js";
import { b as routeBlock } from "./route-block-83d24a4e.js";
import { getCareerAccent } from "./teacher-career-badge.js";
import "./laptop-girl-c0871a8e.js";
import "./VChip-14790242.js";

const CurrentCoursesPage = defineComponent({
  __name: "current",
  setup() {
    const userStore = useUserStore();
    const loading = ref(true);
    const periodData = ref(null);
    const selectedProgramKey = ref(null);

    const fetchClassrooms = async () => {
      const periodId = userStore.academicPeriod?.id ?? 0;
      ClassroomService.getClassrooms(periodId)
        .then((res) => {
          if (res.success) {
            periodData.value = res.data[0];
          } else {
            toast.error(res.message);
          }
        })
        .catch((err) => {
          console.log(err);
          toast.error(err);
        })
        .finally(() => {
          loading.value = false;
        });
    };

    const allClassrooms = computed(() => periodData.value?.classrooms || []);

    const teacherPrograms = computed(() => {
      if (!userStore.isTeacher()) return [];
      const map = new Map();
      allClassrooms.value.forEach((item) => {
        if (!item?.study_program) return;
        const key = String(item.study_program_id ?? item.study_program);
        if (!map.has(key)) {
          map.set(key, {
            key,
            id: item.study_program_id,
            name: item.study_program,
            count: 0,
          });
        }
        map.get(key).count += 1;
      });
      return Array.from(map.values()).sort((a, b) => a.name.localeCompare(b.name));
    });

    const visibleClassrooms = computed(() => {
      if (!userStore.isTeacher() || selectedProgramKey.value === null) {
        return allClassrooms.value;
      }
      return allClassrooms.value.filter(
        (item) => String(item.study_program_id ?? item.study_program) === selectedProgramKey.value
      );
    });

    onBeforeMount(async () => {
      fetchClassrooms();
    });

    return () => {
      if (loading.value) {
        return h("div", { class: "mt-4 w-100 d-flex justify-center rounded-lg" }, [
          h(VRow, null, {
            default: () => [
              h(VCol, { cols: "12" }, {
                default: () =>
                  h(VSkeletonLoader, {
                    class: "w-100 gap-4",
                    type: "image,list-item-avatar",
                  }),
              }),
              ...[1, 2, 3, 4, 5, 6].map((idx) =>
                h(VCol, { key: idx, cols: "12", sm: "6", md: "4" }, {
                  default: () =>
                    h(VSkeletonLoader, { class: "w-100 gap-4", type: "card" }),
                })
              ),
            ],
          }),
        ]);
      }

      const isStudent = userStore.isStudent();
      const isTeacher = userStore.isTeacher();
      const totalCount = allClassrooms.value.length;
      const shownCount = visibleClassrooms.value.length;
      const programList = teacherPrograms.value;

      const summaryText = isTeacher
        ? selectedProgramKey.value !== null
          ? `Mostrando ${shownCount} de ${totalCount} ${totalCount === 1 ? "unidad didáctica" : "unidades didácticas"}.`
          : `Tienes a cargo ${totalCount} ${totalCount === 1 ? "unidad didáctica" : "unidades didácticas"}${
              programList.length > 1 ? ` en ${programList.length} programas de estudios.` : "."
            }`
        : ` Estás inscrito en ${totalCount} cursos. `;

      return h("div", null, [
        h("div", null, [
          h(VCard, null, {
            default: () => [
              h(VRow, { class: "" }, {
                default: () => [
                  h(VCol, { cols: "3", class: "pl-8 pt-6" }, {
                    default: () => h("img", { src: BookImage, height: "100" }),
                  }),
                  h(
                    VCol,
                    {
                      cols: "6",
                      class: "pt-6 px-8 d-flex text-center justify-center align-center flex-column",
                    },
                    {
                      default: () => [
                        h("h1", null, `Cursos ${isStudent ? "inscritos" : "actuales"}`),
                        h(
                          "p",
                          null,
                          `Aquí podrás encontrar los cursos ${
                            isStudent ? "en los que estás inscrito en el" : "actuales del"
                          } periodo académico ${userStore.academicPeriod?.name ?? ""}.`
                        ),
                      ],
                    }
                  ),
                  h(VCol, { cols: "3", class: "d-flex justify-end align-end" }, {
                    default: () => h("img", { src: PencilRocketImage, height: "140" }),
                  }),
                ],
              }),
            ],
          }),
        ]),
        h(VSpacer),
        h(VCard, { class: "mt-6 px-4 py-6" }, {
          default: () => [
            h("p", { class: isTeacher ? "ml-2 mb-3" : "ml-2" }, summaryText),
            isTeacher && programList.length > 1
              ? h(
                  "div",
                  {
                    class: "ml-2 mb-5 d-flex flex-wrap align-center gap-2",
                    role: "group",
                    "aria-label": "Filtrar por programa de estudios",
                  },
                  [
                    h(
                      "button",
                      {
                        type: "button",
                        onClick: () => (selectedProgramKey.value = null),
                        style: {
                          display: "inline-flex",
                          alignItems: "center",
                          gap: "6px",
                          padding: "6px 12px",
                          borderRadius: "999px",
                          fontSize: "0.78rem",
                          fontWeight: 700,
                          cursor: "pointer",
                          transition: "all 0.15s ease",
                          border:
                            selectedProgramKey.value === null
                              ? "1.5px solid rgb(var(--v-theme-primary))"
                              : "1px solid rgba(var(--v-border-color), var(--v-border-opacity))",
                          backgroundColor:
                            selectedProgramKey.value === null
                              ? "rgba(var(--v-theme-primary), 0.16)"
                              : "rgba(var(--v-theme-on-surface), 0.04)",
                          color: "rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity))",
                        },
                      },
                      `Todas las carreras (${totalCount})`
                    ),
                    ...programList.map((prog) => {
                      const active = selectedProgramKey.value === prog.key;
                      const accent = getCareerAccent(prog.id, prog.name);
                      return h(
                        "button",
                        {
                          key: prog.key,
                          type: "button",
                          onClick: () =>
                            (selectedProgramKey.value = active ? null : prog.key),
                          style: {
                            display: "inline-flex",
                            alignItems: "center",
                            gap: "7px",
                            padding: "6px 12px",
                            borderRadius: "999px",
                            fontSize: "0.77rem",
                            fontWeight: 700,
                            cursor: "pointer",
                            transition: "all 0.15s ease",
                            border: active
                              ? `1.5px solid ${accent}`
                              : `1px solid ${accent}48`,
                            backgroundColor: active ? `${accent}29` : `${accent}12`,
                            color:
                              "rgba(var(--v-theme-on-surface), var(--v-high-emphasis-opacity))",
                            textAlign: "left",
                          },
                        },
                        [
                          h("span", {
                            style: {
                              width: "9px",
                              height: "9px",
                              borderRadius: "999px",
                              backgroundColor: accent,
                              flexShrink: 0,
                            },
                          }),
                          h("span", null, `${prog.name} (${prog.count})`),
                        ]
                      );
                    }),
                  ]
                )
              : null,
            h(VRow, null, {
              default: () =>
                visibleClassrooms.value.map((courseItem) =>
                  h(VCol, { key: courseItem.id, cols: "12", sm: "6", md: "4" }, {
                    default: () =>
                      h(CourseItem, {
                        course: courseItem,
                        type: "current",
                        onToggleFavorite: () =>
                          (courseItem.is_favorite = !courseItem.is_favorite),
                        onImageChanged: (img) => (courseItem.image = img),
                      }),
                  })
                ),
            }),
          ],
        }),
      ]);
    };
  },
});

if (typeof routeBlock === "function") {
  routeBlock(CurrentCoursesPage);
}

export { CurrentCoursesPage as default };
