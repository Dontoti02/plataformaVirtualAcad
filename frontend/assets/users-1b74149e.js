import{ac as ye,af as he,J as W,an as I,bs as Ve,ag as xe,q as e,F as we,K as R,b1 as ke,d as pe,l as c,G as te,o as _,b as U,w as l,L as le,I as J,W as $,A as fe,av as Te,S as Ce,ay as Se,s as a,c5 as A,dY as Pe,n as v,c4 as Ue,U as De,B as K,aB as j,aH as Be,a3 as $e,cd as Ie,c as L,aw as Ae,H as Re,R as ze,a7 as Fe,y as N,bw as je,e3 as Ee,h as hFn}from"./index-8c561bc9.js";import{U as G,_ as Le,a as Ne}from"./EditUserModal.vue_vue_type_script_setup_true_lang-5ed0872e.js";import{_ as Ge}from"./AppSelect.vue_vue_type_script_setup_true_lang-2cb5367b.js";import{_ as He}from"./AppTextField.vue_vue_type_script_setup_true_lang-939503b0.js";import{_ as qe}from"./Modal.vue_vue_type_script_setup_true_lang-f8a10ce7.js";import{V as Me,a as Oe}from"./VToolbar-d7796bdd.js";import{V as ve}from"./VSpacer-5736ebc7.js";import{V as se}from"./VSkeletonLoader-879d1a83.js";import{V as F,a as p}from"./VRow-d41af6d5.js";import{a as ge}from"./VSelect-ecad8101.js";import{B as We,P as Je}from"./pencil-rocket-162a63cb.js";import{m as Ke,a as Ye,b as Qe,c as Xe,d as Ze,e as ea,f as aa,u as ta,p as la,g as sa,h as oa,i as na,j as ra,k as ia,l as da,n as ie,o as de,q as ue}from"./VDataTable-07129cea.js";import{V as ce}from"./VTable-57bde743.js";import{V as ua}from"./VChip-14790242.js";import{V as O}from"./VTooltip-fbe42811.js";import{V as ca}from"./VSwitch-4ed1b76f.js";import{V as VAlert}from"./VAlert-48fed47d.js";import{V as VDivider}from"./VDivider-6ce12153.js";import{b as me}from"./route-block-83d24a4e.js";import"./VList-642099ff.js";import"./VMenu-f82b88f6.js";import"./VCheckboxBtn-c3689f86.js";import"./filter-48ae7f69.js";

const ma=ye({itemsLength:{type:[Number,String],required:!0},...Ke(),...Ye(),...Qe()},"VDataTableServer"),
pa=he()({name:"VDataTableServer",props:ma(),emits:{"update:modelValue":n=>!0,"update:page":n=>!0,"update:itemsPerPage":n=>!0,"update:sortBy":n=>!0,"update:options":n=>!0,"update:expanded":n=>!0,"update:groupBy":n=>!0},setup(n,D){let{emit:C,slots:r}=D;const{groupBy:u}=Xe(n),{sortBy:g,multiSort:b,mustSort:y}=Ze(n),{page:i,itemsPerPage:x}=ea(n),k=W(()=>parseInt(n.itemsLength,10)),{columns:w,headers:V}=aa(n,{groupBy:u,showSelect:I(n,"showSelect"),showExpand:I(n,"showExpand")}),{items:d}=ta(n,w),{toggleSort:T}=la({sortBy:g,multiSort:b,mustSort:y,page:i}),{opened:S,isGroupOpen:m,toggleGroup:H,extractRows:f}=sa({groupBy:u,sortBy:g}),{pageCount:Y,setItemsPerPage:z}=oa({page:i,itemsPerPage:x,itemsLength:k}),{flatItems:q}=na(d,u,S),{isSelected:Q,select:X,selectAll:M,toggleSelect:Z,someSelected:ee,allSelected:ae}=ra(n,{allItems:d,currentPage:d}),{isExpanded:o,toggleExpand:s}=ia(n),t=W(()=>f(d.value));da({page:i,itemsPerPage:x,sortBy:g,groupBy:u,search:I(n,"search")}),ke("v-data-table",{toggleSort:T,sortBy:g}),Ve({VDataTableRows:{hideNoData:I(n,"hideNoData"),noDataText:I(n,"noDataText"),loading:I(n,"loading"),loadingText:I(n,"loadingText")}});const h=W(()=>({page:i.value,itemsPerPage:x.value,sortBy:g.value,pageCount:Y.value,toggleSort:T,setItemsPerPage:z,someSelected:ee.value,allSelected:ae.value,isSelected:Q,select:X,selectAll:M,toggleSelect:Z,isExpanded:o,toggleExpand:s,isGroupOpen:m,toggleGroup:H,items:t.value,groupedItems:q.value,columns:w.value,headers:V.value}));xe(()=>{const[P]=ie.filterProps(n),[B]=de.filterProps(n),[_e]=ue.filterProps(n),[be]=ce.filterProps(n);return e(ce,R({class:["v-data-table",{"v-data-table--loading":n.loading},n.class],style:n.style},be),{top:()=>{var E;return(E=r.top)==null?void 0:E.call(r,h.value)},default:()=>{var E,oe,ne,re;return r.default?r.default(h.value):e(we,null,[(E=r.colgroup)==null?void 0:E.call(r,h.value),e("thead",{class:"v-data-table__thead",role:"rowgroup"},[e(de,R(B,{sticky:n.fixedHeader}),r)]),(oe=r.thead)==null?void 0:oe.call(r,h.value),e("tbody",{class:"v-data-table__tbody",role:"rowgroup"},[r.body?r.body(h.value):e(ue,R(_e,{items:q.value}),r)]),(ne=r.tbody)==null?void 0:ne.call(r,h.value),(re=r.tfoot)==null?void 0:re.call(r,h.value)])},bottom:()=>r.bottom?r.bottom(h.value):e(ie,P,{prepend:r["footer.prepend"]})})})}});

const ga=pe({
  __name:"CreateUserModal",
  props:{show:{type:Boolean,default:!1}},
  emits:["close","userCreated"],
  setup(props,{emit}){
    const loading=c(!1);
    const saving=c(!1);
    const formRef=c(null);
    const assignFormRef=c(null);
    const roles=c([]);
    const documents=c([]);
    const studyPrograms=c([]);
    const cycles=c([]);
    const periods=c([]);
    const defaultPeriodId=c(null);
    const studentStatuses=c(["ACTIVO","INACTIVO POR TRASLADO","INACTIVO POR RETIRO"]);
    const mode=c("new");

    const form=c({document_number:"",phone:"",email:"",names:"",document_type:"",rol_ids:[],period_id:null,study_program_id:null,cycle_id:null,student_status:"ACTIVO"});
    const candidateQuery=c("");
    const candidateLoading=c(!1);
    const candidates=c([]);
    const selectedCandidate=c(null);
    const assignRolIds=c([]);
    const assignEmail=c("");
    const assignPhone=c("");
    const assignPeriodId=c(null);
    const assignStudyProgramId=c(null);
    const assignCycleId=c(null);
    const assignStudentStatus=c("ACTIVO");
    let searchTimer=null;

    const periodOptions=W(()=>(periods.value||[]).map(item=>({
      ...item,
      label:`${item.name} ${item.status==="SIN TERMINO"?"(En curso)":"(Finalizado)"}`,
    })));
    const isNewStudent=W(()=>(form.value.rol_ids||[]).map(Number).includes(3));
    const isAssignStudent=W(()=>(assignRolIds.value||[]).map(Number).includes(3));

    const defaultRoleIds=()=>{
      return [];
    };

    const loadParams=()=>{
      if(roles.value.length>0&&documents.value.length>0){
        if(form.value.rol_ids.length===0)form.value.rol_ids=defaultRoleIds();
        if(!form.value.document_type&&documents.value.length>0)form.value.document_type=documents.value[0];
        if(!form.value.period_id&&defaultPeriodId.value)form.value.period_id=defaultPeriodId.value;
        if(assignRolIds.value.length===0)assignRolIds.value=defaultRoleIds();
        if(!assignPeriodId.value&&defaultPeriodId.value)assignPeriodId.value=defaultPeriodId.value;
        return;
      }
      loading.value=!0;
      G.getParamsForCreation().then(res=>{
        roles.value=res.data.roles||[];
        documents.value=res.data.documents||[];
        studyPrograms.value=res.data.study_programs||[];
        cycles.value=res.data.cycles||[];
        periods.value=res.data.periods||[];
        defaultPeriodId.value=res.data.default_period_id||null;
        if(Array.isArray(res.data.student_statuses)&&res.data.student_statuses.length>0){
          studentStatuses.value=res.data.student_statuses;
        }
        form.value.rol_ids=defaultRoleIds();
        assignRolIds.value=defaultRoleIds();
        if(documents.value.length>0)form.value.document_type=documents.value[0];
        if(defaultPeriodId.value){
          form.value.period_id=defaultPeriodId.value;
          assignPeriodId.value=defaultPeriodId.value;
        }
      }).catch(err=>j.error(err)).finally(()=>{loading.value=!1});
    };

    const fetchCandidates=async(q)=>{
      candidateLoading.value=!0;
      try{
        const res=await G.searchCandidates(q);
        candidates.value=res.data||[];
      }catch(err){
        j.error(err);
      }finally{
        candidateLoading.value=!1;
      }
    };

    const resetState=()=>{
      mode.value="new";
      form.value={
        phone:"",
        email:"",
        document_number:"",
        names:"",
        document_type:documents.value.length>0?documents.value[0]:"",
        rol_ids:defaultRoleIds(),
        period_id:defaultPeriodId.value||null,
        study_program_id:null,
        cycle_id:null,
        student_status:"ACTIVO",
      };
      candidateQuery.value="";
      candidates.value=[];
      selectedCandidate.value=null;
      assignRolIds.value=defaultRoleIds();
      assignEmail.value="";
      assignPhone.value="";
      assignPeriodId.value=defaultPeriodId.value||null;
      assignStudyProgramId.value=null;
      assignCycleId.value=null;
      assignStudentStatus.value="ACTIVO";
    };

    te(()=>props.show,visible=>{
      if(visible){loadParams()}else{resetState()}
    });

    te(mode,val=>{
      if(val==="existing"&&candidates.value.length===0&&!candidateLoading.value){
        fetchCandidates(candidateQuery.value);
      }
    });

    te(candidateQuery,val=>{
      if(mode.value!=="existing")return;
      if(searchTimer)clearTimeout(searchTimer);
      searchTimer=setTimeout(()=>fetchCandidates(val),300);
    });

    const selectCandidate=item=>{
      selectedCandidate.value=item;
      assignEmail.value=item.email||"";
      assignPhone.value=item.phone||"";
      assignRolIds.value=[];
      assignPeriodId.value=item.student?.period_id||defaultPeriodId.value||null;
      assignStudyProgramId.value=item.student?.study_program_id||null;
      assignCycleId.value=item.student?.cycle_id||null;
      assignStudentStatus.value=item.student?.student_status||"ACTIVO";
    };

    te(assignPeriodId,newPid=>{
      if(!selectedCandidate.value||!newPid)return;
      const recs=selectedCandidate.value.student_records||[];
      const match=recs.find(r=>Number(r.period_id)===Number(newPid));
      if(match){
        assignStudyProgramId.value=match.study_program_id;
        assignCycleId.value=match.cycle_id;
        assignStudentStatus.value=match.student_status||"ACTIVO";
      }
    });

    const renderStudentAcademicGrid=(cfg)=>[
      hFn(p,{cols:"12"},{default:()=>hFn("div",{class:"text-subtitle-2 font-weight-semibold mt-1 pt-2",style:{borderTop:"1px solid rgba(var(--v-border-color), var(--v-border-opacity))"}},"Asignación académica del estudiante (Carrera y Semestre)")}),
      hFn(p,{cols:"12",md:"6"},{default:()=>hFn(Ge,{modelValue:cfg.periodId,"onUpdate:modelValue":cfg.onPeriod,label:"Periodo académico","item-value":"id","item-title":"label",items:periodOptions.value,disabled:saving.value,rules:[A]})}),
      hFn(p,{cols:"12",md:"6"},{default:()=>hFn(Ge,{modelValue:cfg.status,"onUpdate:modelValue":cfg.onStatus,label:"Estado de matrícula",items:studentStatuses.value,disabled:saving.value,rules:[A]})}),
      hFn(p,{cols:"12",md:"8"},{default:()=>hFn(Ge,{modelValue:cfg.studyProgramId,"onUpdate:modelValue":cfg.onStudyProgram,label:"Carrera / Programa de estudios","item-value":"id","item-title":"name",items:studyPrograms.value,disabled:saving.value,rules:[A]})}),
      hFn(p,{cols:"12",md:"4"},{default:()=>hFn(Ge,{modelValue:cfg.cycleId,"onUpdate:modelValue":cfg.onCycle,label:"Semestre / Ciclo","item-value":"id","item-title":"name",items:cycles.value,disabled:saving.value,rules:[A]})}),
    ];

    const submitNew=async()=>{
      const{valid}=await formRef.value.validate();
      if(!valid)return;
      saving.value=!0;
      const payload={
        document_type:form.value.document_type,
        document_number:form.value.document_number,
        names:form.value.names,
        phone:form.value.phone,
        email:form.value.email,
        rol_ids:form.value.rol_ids,
      };
      if(isNewStudent.value){
        payload.period_id=form.value.period_id;
        payload.study_program_id=form.value.study_program_id;
        payload.cycle_id=form.value.cycle_id;
        payload.student_status=form.value.student_status||"ACTIVO";
      }
      G.createUser(payload).then(()=>{
        j.success("Usuario creado exitosamente");
        emit("userCreated");
        emit("close");
      }).catch(err=>j.error(err)).finally(()=>{saving.value=!1});
    };

    const submitAssign=async()=>{
      if(!selectedCandidate.value){
        j.error("Seleccione una persona del listado");
        return;
      }
      if(assignFormRef.value){
        const{valid}=await assignFormRef.value.validate();
        if(!valid)return;
      }
      if(!assignRolIds.value||assignRolIds.value.length===0){
        j.error("Seleccione al menos un rol");
        return;
      }
      saving.value=!0;
      const payload={
        person_id:selectedCandidate.value.person_id,
        rol_ids:assignRolIds.value,
      };
      if(!selectedCandidate.value.user_id){
        payload.email=assignEmail.value;
        if(assignPhone.value)payload.phone=assignPhone.value;
      }
      if(isAssignStudent.value){
        payload.period_id=assignPeriodId.value;
        payload.study_program_id=assignStudyProgramId.value;
        payload.cycle_id=assignCycleId.value;
        payload.student_status=assignStudentStatus.value||"ACTIVO";
      }
      G.assignRole(payload).then(res=>{
        j.success(res?.data||"Rol asignado exitosamente");
        emit("userCreated");
        emit("close");
      }).catch(err=>j.error(err)).finally(()=>{saving.value=!1});
    };

    return()=>{
      return hFn(qe,{visible:props.show,isPersistent:!0,width:"960",isScrollable:!0},{
        default:()=>hFn(le,null,{
          default:()=>[
            hFn(Me,null,{
              default:()=>[
                hFn(Oe,null,{default:()=>"Agregar o asignar usuario"}),
                hFn(ve),
                hFn($,{icon:!0,disabled:saving.value,onClick:()=>emit("close")},{default:()=>hFn(fe,null,{default:()=>"mdi-close"})}),
              ],
            }),
            hFn(Se,{class:"px-6 pt-4 pb-4"},{
              default:()=>loading.value
                ?hFn(se,{type:"list-item,list-item-three-line,list-item-three-line,list-item-three-line"})
                :[
                  hFn("div",{class:"d-flex flex-wrap gap-2 mb-4"},[
                    hFn($,{
                      color:"primary",
                      variant:mode.value==="new"?"flat":"tonal",
                      class:"text-none",
                      prependIcon:"tabler-user-plus",
                      disabled:saving.value,
                      onClick:()=>{mode.value="new"},
                    },{default:()=>"Crear nuevo usuario"}),
                    hFn($,{
                      color:"primary",
                      variant:mode.value==="existing"?"flat":"tonal",
                      class:"text-none",
                      prependIcon:"tabler-user-check",
                      disabled:saving.value,
                      onClick:()=>{mode.value="existing"},
                    },{default:()=>"Asignar rol a persona existente"}),
                  ]),
                  mode.value==="new"
                    ?hFn(Te,{ref:formRef,onSubmit:Ce(submitNew,["prevent"])},{
                      default:()=>[
                        hFn(VAlert,{type:"info",variant:"tonal",density:"compact",class:"mb-4"},{
                          default:()=>"La contraseña inicial será el número de documento. Puedes crear usuarios de manera individual para cualquier rol disponible en la plataforma.",
                        }),
                        hFn(F,null,{
                          default:()=>[
                            hFn(p,{cols:"12",md:"6"},{default:()=>hFn(He,{modelValue:form.value.names,"onUpdate:modelValue":val=>{form.value.names=val},label:"Nombres y apellidos",clearable:!0,disabled:saving.value,rules:[A]})}),
                            hFn(p,{cols:"12",md:"6"},{default:()=>hFn(He,{modelValue:form.value.email,"onUpdate:modelValue":val=>{form.value.email=val},label:"Correo electrónico",clearable:!0,disabled:saving.value,rules:[A,Pe]})}),
                            hFn(p,{cols:"12",md:"6"},{default:()=>hFn(He,{modelValue:form.value.phone,"onUpdate:modelValue":val=>{form.value.phone=val},label:"Teléfono (9 dígitos)",clearable:!0,disabled:saving.value,rules:[A]})}),
                            hFn(p,{cols:"12",md:"6",class:"d-flex flex-column justify-end"},{
                              default:()=>hFn("div",{class:"app-text-field flex-grow-1"},[
                                hFn(Ue,{class:"mb-1 text-body-2 text-high-emphasis"},{default:()=>"Rol"}),
                                hFn(ge,{modelValue:form.value.rol_ids,"onUpdate:modelValue":val=>{form.value.rol_ids=val},"item-value":"id","item-title":"name",placeholder:"Seleccione uno o más roles",chips:!0,multiple:!0,items:roles.value,disabled:saving.value,rules:[A]}),
                              ]),
                            }),
                            hFn(p,{cols:"12",md:"6"},{default:()=>hFn(Ge,{modelValue:form.value.document_type,"onUpdate:modelValue":val=>{form.value.document_type=val},label:"Tipo de documento",items:documents.value,disabled:saving.value,rules:[A]})}),
                            hFn(p,{cols:"12",md:"6"},{default:()=>hFn(He,{modelValue:form.value.document_number,"onUpdate:modelValue":val=>{form.value.document_number=val},label:"Documento de identidad (DNI)",clearable:!0,disabled:saving.value,rules:[A]})}),
                            ...(isNewStudent.value?renderStudentAcademicGrid({
                              periodId:form.value.period_id,
                              onPeriod:val=>{form.value.period_id=val},
                              studyProgramId:form.value.study_program_id,
                              onStudyProgram:val=>{form.value.study_program_id=val},
                              cycleId:form.value.cycle_id,
                              onCycle:val=>{form.value.cycle_id=val},
                              status:form.value.student_status,
                              onStatus:val=>{form.value.student_status=val},
                            }):[]),
                          ],
                        }),
                        hFn(De,{class:"px-0 pt-4 pb-0"},{
                          default:()=>hFn("div",{class:"d-flex gap-4 justify-end w-100"},[
                            hFn($,{class:"px-4",color:"primary",variant:"outlined",disabled:saving.value,text:"Cancelar",onClick:()=>emit("close")}),
                            hFn($,{class:"px-4",color:"primary",text:"Agregar usuario",loading:saving.value,variant:"flat",type:"submit"}),
                          ]),
                        }),
                      ],
                    })
                    :hFn("div",null,[
                      hFn(VAlert,{type:"info",variant:"tonal",density:"compact",class:"mb-4"},{
                        default:()=>"Útil si una persona ya registrada necesita habilitar acceso o sumar un nuevo rol (cualquiera de los roles del sistema). Si aún no tiene cuenta, se habilitará automáticamente con su número de documento como contraseña inicial.",
                      }),
                      hFn(He,{
                        modelValue:candidateQuery.value,
                        "onUpdate:modelValue":val=>{candidateQuery.value=val||""},
                        label:"Buscar persona por nombres, DNI o correo",
                        placeholder:"Ej. 33589312 o apellidos...",
                        prependInnerIcon:"tabler-search",
                        clearable:!0,
                        class:"mb-3",
                      }),
                      candidateLoading.value
                        ?hFn(se,{type:"list-item-two-line@3",class:"mb-3"})
                        :candidates.value.length===0
                          ?hFn(VAlert,{type:"warning",variant:"tonal",density:"compact",class:"mb-3"},{default:()=>"No se encontraron personas con esa búsqueda."})
                          :hFn("div",{style:{maxHeight:"230px",overflowY:"auto",border:"1px solid rgba(var(--v-border-color), var(--v-border-opacity))",borderRadius:"8px"},class:"mb-4"},
                            candidates.value.map(cand=>{
                              const active=selectedCandidate.value&&selectedCandidate.value.person_id===cand.person_id;
                              return hFn("div",{
                                key:cand.person_id,
                                onClick:()=>selectCandidate(cand),
                                class:"px-4 py-2 d-flex flex-wrap align-center justify-space-between gap-2",
                                style:{
                                  cursor:"pointer",
                                  borderBottom:"1px solid rgba(var(--v-border-color), var(--v-border-opacity))",
                                  backgroundColor:active?"rgba(var(--v-theme-primary), 0.08)":"transparent",
                                },
                              },[
                                hFn("div",null,[
                                  hFn("div",{class:"font-weight-semibold text-body-2"},cand.names),
                                  hFn("div",{class:"text-caption text-medium-emphasis"},`${cand.document_type}: ${cand.document_number}${cand.email?` · ${cand.email}`:""}`),
                                ]),
                                hFn("div",{class:"d-flex flex-wrap gap-1 align-center"},[
                                  cand.is_staff?hFn(ua,{size:"x-small",color:"info",variant:"tonal"},{default:()=>"Personal"}):null,
                                  (cand.roles||[]).length>0
                                    ?cand.roles.map(r=>hFn(ua,{key:r.id,size:"x-small",color:r.id===9?"success":"primary",variant:"tonal"},{default:()=>r.name}))
                                    :hFn(ua,{size:"x-small",color:"warning",variant:"tonal"},{default:()=>"Sin usuario aún"}),
                                ]),
                              ]);
                            })
                          ),
                      selectedCandidate.value
                        ?hFn("div",{class:"pa-3 rounded border mb-2",style:{backgroundColor:"rgba(var(--v-theme-on-surface), 0.02)"}},[
                          hFn("div",{class:"text-body-2 font-weight-semibold mb-2"},`Seleccionado: ${selectedCandidate.value.names} (${selectedCandidate.value.document_number})`),
                          hFn(Te,{ref:assignFormRef,onSubmit:Ce(submitAssign,["prevent"])},{
                            default:()=>[
                              hFn(F,null,{
                                default:()=>[
                                  hFn(p,{cols:"12",md:selectedCandidate.value.user_id?"12":"6"},{
                                    default:()=>hFn("div",{class:"app-text-field flex-grow-1"},[
                                      hFn(Ue,{class:"mb-1 text-body-2 text-high-emphasis"},{default:()=>"Rol a asignar"}),
                                      hFn(ge,{modelValue:assignRolIds.value,"onUpdate:modelValue":val=>{assignRolIds.value=val},"item-value":"id","item-title":"name",placeholder:"Seleccione uno o más roles",chips:!0,multiple:!0,items:roles.value,disabled:saving.value,rules:[A]}),
                                    ]),
                                  }),
                                  !selectedCandidate.value.user_id
                                    ?hFn(p,{cols:"12",md:"6"},{default:()=>hFn(He,{modelValue:assignEmail.value,"onUpdate:modelValue":val=>{assignEmail.value=val},label:"Correo electrónico para acceso",clearable:!0,disabled:saving.value,rules:[A,Pe]})})
                                    :null,
                                  !selectedCandidate.value.user_id&&!selectedCandidate.value.phone
                                    ?hFn(p,{cols:"12",md:"6"},{default:()=>hFn(He,{modelValue:assignPhone.value,"onUpdate:modelValue":val=>{assignPhone.value=val},label:"Teléfono (9 dígitos)",clearable:!0,disabled:saving.value})})
                                    :null,
                                  ...(isAssignStudent.value?renderStudentAcademicGrid({
                                    periodId:assignPeriodId.value,
                                    onPeriod:val=>{assignPeriodId.value=val},
                                    studyProgramId:assignStudyProgramId.value,
                                    onStudyProgram:val=>{assignStudyProgramId.value=val},
                                    cycleId:assignCycleId.value,
                                    onCycle:val=>{assignCycleId.value=val},
                                    status:assignStudentStatus.value,
                                    onStatus:val=>{assignStudentStatus.value=val},
                                  }):[]),
                                ],
                              }),
                            ],
                          }),
                        ])
                        :null,
                      hFn(VDivider,{class:"mt-2"}),
                      hFn(De,{class:"px-0 pt-4 pb-0"},{
                        default:()=>hFn("div",{class:"d-flex gap-4 justify-end w-100"},[
                          hFn($,{class:"px-4",color:"primary",variant:"outlined",disabled:saving.value,text:"Cancelar",onClick:()=>emit("close")}),
                          hFn($,{class:"px-4",color:"primary",text:"Asignar rol",loading:saving.value,disabled:!selectedCandidate.value,variant:"flat",onClick:submitAssign}),
                        ]),
                      }),
                    ]),
                ],
            }),
          ],
        }),
      });
    };
  },
});

class _a{static async getList(){return await Be.get("/tenant/rol/list")}}
const ba={key:0,class:"mt-4 w-100 d-flex justify-center"},ya={key:1},ha=["src"],Va=v("h1",null,"Usuarios",-1),xa=v("p",{class:"my-0"}," En este espacio se listan todos los usuarios de la plataforma según su rol y periodo académico. ",-1),wa=["src"],ka={class:"py-2"},Ta={class:"d-flex align-center gap-2"},Ca=["src"],Sa={class:"text-h6"},Pa={class:"text-body-2 mt-1"},Ua={class:"text-body-2 text-caption"},Da={class:"text-body-2 text-capitalize"},Ba={key:0,class:"d-flex justify-end align-center gap-8"},
$a=pe({__name:"users",setup(n){const D=$e(),C=c(!1),r=c(!1),u=c([]),g=c([]),b=c(!1),y=c(!1),i=c(!1),x=c([]),k=c([]),w=c(),V=c(0),d=[{title:"Información personal",key:"personal-information",align:"start",sortable:!1,width:"90%"},{title:"Acciones",key:"actions",align:"center",sortable:!1,width:"10%"}],T=["primary","info","success","warning","error","secondary"],S=c(""),m=c(),H=c(),f=c({search:"",page:1,rol_ids:[],size:10}),Y=()=>{C.value=!0,_a.getList().then(o=>{x.value=o.data,f.value.rol_ids=o.data.map(s=>s.id)}).catch(o=>{j.error(o)}).finally(()=>{C.value=!1})};Ie(()=>{Y()});const z=()=>{r.value=!0,G.getUsers(f.value).then(o=>{f.value.page=o.data.page,f.value.size=o.data.size,V.value=o.data.total,k.value=o.data.users.map(s=>({...s,is_active:!!s.is_active}))}).catch(o=>{console.error(o)}).finally(()=>{r.value=!1})},q=o=>{k.value.forEach(s=>{s.id===o.id&&(s.names=o.names,s.phone=o.phone,s.email=o.email,s.document_type=o.document_type,s.document_number=o.document_number,o._rolesUpdated&&(s.rol_ids=o.rol_ids),o._academicUpdated&&(s.period_id=o.period_id,s.period_name=o.period_name,s.study_program_id=o.study_program_id,s.study_program_name=o.study_program_name,s.cycle_id=o.cycle_id,s.cycle_name=o.cycle_name,s.student_status=o.student_status))}),(o._academicUpdated||o._rolesUpdated)&&z()},Q=(o,s)=>{u.value=[...u.value,s],G.toggleActivate(s).then(()=>{k.value.forEach(t=>{t.id===s&&(t.is_active=o)})}).catch(t=>{j.error(t)}).finally(()=>{u.value=u.value.filter(t=>t!==s)})},X=async o=>{await Ee.confirmation({title:"Eliminar usuario / rol",content:`¿Está seguro que desea quitar a ${o.names} (${Z(o.rol_id)})?`})&&(g.value=[...g.value,o.id],G.delete(o.id,o.rol_id).then(res=>{j.success(res?.data||"Operación realizada");z()}).catch(t=>{j.error(t)}).finally(()=>{g.value=g.value.filter(t=>t!==o.id)}))},M=W(()=>f.value.rol_ids.length>0);te(()=>f.value.rol_ids,()=>{M.value&&C.value===!1&&(clearTimeout(H.value),H.value=setTimeout(()=>{z()},500))}),te(S,()=>{clearTimeout(m.value),m.value=setTimeout(()=>{f.value.search=S.value},500)});const Z=o=>{var s;return(s=x.value.find(t=>t.id===o))==null?void 0:s.name.toLowerCase()},ee=o=>u.value.includes(o),ae=o=>{const s=x.value.findIndex(t=>t.id===o);return T[s%T.length]};return(o,s)=>(_(),L("div",null,[a(C)?(_(),L("div",ba,[e(F,null,{default:l(()=>[e(p,{cols:"12"},{default:l(()=>[e(a(se),{class:"w-100 gap-4",type:"image"})]),_:1}),e(p,{cols:"12"},{default:l(()=>[e(a(se),{class:"w-100 gap-4",type:"list-item,list-item,article,article,article"})]),_:1})]),_:1})])):(_(),L("div",ya,[e(le,null,{default:l(()=>[e(F,{class:""},{default:l(()=>[e(p,{cols:"2",class:"pl-8 pt-6 pb-0"},{default:l(()=>[v("img",{src:a(We),height:"100"},null,8,ha)]),_:1}),e(p,{cols:"8",class:"pt-6 px-8 d-flex text-center justify-center align-center flex-column"},{default:l(()=>[e(F,{align:"center",justify:"center",class:"mx-0 my-0 w-100"},{default:l(()=>[e(p,{cols:"12",class:"py-0"},{default:l(()=>[Va,xa]),_:1}),e(p,{cols:"12",md:"6",class:"d-flex gap-2 align-center"},{default:l(()=>[e(Ae,{modelValue:a(S),"onUpdate:modelValue":s[0]||(s[0]=t=>Re(S)?S.value=t:null),placeholder:"Buscar por nombre, DNI o correo",clearable:"",density:"compact"},null,8,["modelValue"]),e($,{color:"primary",icon:"tabler-search",rounded:"sm",density:"comfortable",onClick:z})]),_:1})]),_:1})]),_:1}),e(p,{cols:"2",class:"pb-0 d-flex justify-end align-end"},{default:l(()=>[v("img",{src:a(Je),height:"140"},null,8,wa)]),_:1})]),_:1})]),_:1}),e(ve),e(le,{flat:"",class:"mt-6 py-4"},{default:l(()=>[e(F,{justify:"space-between",class:"mx-0"},{default:l(()=>[e(p,{cols:"12",md:"6"},{default:l(()=>[e(ge,{modelValue:a(f).rol_ids,"onUpdate:modelValue":s[1]||(s[1]=t=>a(f).rol_ids=t),"item-value":"id","item-title":"name",label:"Rol",name:"select",multiple:"","single-line":"",density:"compact",items:a(x),rules:[a(A)]},null,8,["modelValue","items","rules"])]),_:1}),e(p,{cols:"12",md:"4",class:"d-flex justify-end align-end"},{default:l(()=>[e($,{class:"text-none",text:"Agregar usuario",onClick:s[2]||(s[2]=t=>b.value=!0)})]),_:1})]),_:1}),e(F,{class:"mx-0"},{default:l(()=>[a(M)?(_(),U(p,{key:0,cols:"12"},{default:l(()=>[e(a(pa),{"items-per-page":a(f).size,"onUpdate:itemsPerPage":s[3]||(s[3]=t=>a(f).size=t),page:a(f).page,"onUpdate:page":s[4]||(s[4]=t=>a(f).page=t),class:"table-data-users",headers:d,items:a(k),"items-length":a(V),loading:a(r),search:a(f).search,"hide-default-header":"","onUpdate:options":z},{item:l(({item:t})=>{var h;return[v("tr",null,[v("td",ka,[v("div",Ta,[e(ze,{size:"50",class:"mr-2"},{default:l(()=>[t.photo&&t.photo!==""?(_(),L("img",{key:0,src:a(Fe).getUrlImage(t.photo),alt:"avatar",style:{width:"100%","object-fit":"cover"}},null,8,Ca)):(_(),U(ua,{key:1,variant:"tonal",class:"w-100 h-100 d-flex align-center justify-center",color:ae(t.rol_id)},{default:l(()=>[e(fe,{icon:"tabler-user",size:"x-large"})]),_:2},1032,["color"]))]),_:2},1024),v("div",null,[v("div",Sa,N(t.names),1),v("div",Pa,N(t.email),1),v("div",Ua,N(t.document_type)+": "+N(t.document_number),1),v("div",Da,N(Z(t.rol_id))+(Array.isArray(t.rol_ids)&&t.rol_ids.length>1?` · (${t.rol_ids.length} roles)`:""),1),Number(t.rol_id)===3?(t.study_program_name&&t.cycle_name?(_(),U(ua,{key:0,size:"x-small",color:"primary",variant:"tonal",class:"mt-1"},{default:l(()=>[J(`${t.study_program_name} · Ciclo ${t.cycle_name}${t.period_name?` (${t.period_name})`:""}`)]),_:1})):(_(),U(ua,{key:1,size:"x-small",color:"warning",variant:"tonal",class:"mt-1"},{default:l(()=>[J("Sin carrera / semestre asignado")]),_:1}))):K("",!0)])])]),v("td",null,[t.id!==((h=a(D).user)==null?void 0:h.id)?(_(),L("div",Ba,[e(O,{text:"Modificar usuario"},{activator:l(({props:P})=>[e($,R(P,{variant:"tonal",density:"compact",size:"large",icon:"tabler-pencil",onClick:B=>{w.value={...t},y.value=!0}}),null,16,["onClick"])]),_:2},1024),e(O,{text:"Cambiar contraseña"},{activator:l(({props:P})=>[e($,R(P,{variant:"tonal",density:"compact",size:"large",icon:"tabler-key",onClick:B=>{w.value={...t},i.value=!0}}),null,16,["onClick"])]),_:2},1024),e(O,{text:t.is_active?"Deshabilitar":"Habilitar"},{activator:l(({props:P})=>[e(ca,R({modelValue:t.is_active,"onUpdate:modelValue":[B=>t.is_active=B,B=>Q(B,t.id)],loading:ee(t.id)},P),{loader:l(()=>[e(je,{indeterminate:"",size:"16",width:"5",color:"success"})]),_:2},1040,["modelValue","onUpdate:modelValue","loading"])]),_:2},1032,["text"]),e(O,{text:"Eliminar usuario"},{activator:l(({props:P})=>[e($,R(P,{variant:"tonal",density:"compact",size:"large",icon:"tabler-trash",color:"error",loading:a(g).includes(t.id),onClick:B=>X(t)}),null,16,["loading","onClick"])]),_:2},1024)])):K("",!0)])])]}),_:1},8,["items-per-page","page","items","items-length","loading","search"])]),_:1})):(_(),U(p,{key:1,cols:"12",class:"text-center py-6"},{default:l(()=>[J(" Seleccione al menos un rol y un periodo académico ")]),_:1}))]),_:1})]),_:1})])),e(ga,{show:a(b),onClose:s[5]||(s[5]=t=>b.value=!1),onUserCreated:z},null,8,["show"]),a(w)?(_(),U(Le,{key:2,user:a(w),roles:a(x),show:a(y),"allow-student-academic":!0,"allow-role-edit":!0,onClose:s[6]||(s[6]=t=>y.value=!1),onUpdateUser:q},null,8,["user","roles","show"])):K("",!0),a(w)?(_(),U(Ne,{key:3,user:a(w),show:a(i),onClose:s[7]||(s[7]=t=>i.value=!1)},null,8,["user","show"])):K("",!0)]))}});typeof me=="function"&&me($a);export{$a as default};
