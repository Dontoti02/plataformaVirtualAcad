import{_ as q,F as x}from"./ResourceItem.vue_vue_type_style_index_0_lang-c7d50560.js";import{_ as D}from"./Modal.vue_vue_type_script_setup_true_lang-f8a10ce7.js";import{d as H,l as f,J as L,ax as Q,r as j,o as v,b as C,w as l,q as e,L as J,I as F,W as b,A as K,ay as W,s as n,H as Z,c as E,F as B,a as R,n as V,U as G,aB as g,e6 as O,aH as P_api}from"./index-8c561bc9.js";import{b as X}from"./capacitation-forum.service-719a4643.js";import{c as Y,C as ee}from"./file-utils-7ff42152.js";import{V as le,a as ae}from"./VToolbar-d7796bdd.js";import{V as te}from"./VSpacer-5736ebc7.js";import{V as $,a as _}from"./VRow-d41af6d5.js";
const oe=V("p",{class:"text-h6 mt-4 pt-4"}," Archivos ",-1),se={class:"d-flex gap-4 justify-end w-100"};
const isTrainingRoute=()=>typeof window!=="undefined"&&window.location.pathname.includes("capacitation");
const fe=H({__name:"EditForum",props:{show:{type:Boolean},post:null},emits:["close","updated"],setup(z,{emit:y}){
  const m=z,i=f(),N=[[{size:["small",!1,"large","huge"]}],["bold","italic"],[{list:"bullet"},{list:"ordered"}],["link","image"]],r=f(!1),u=f(null),c=f([]),h=f([]);
  const fileModel=()=>isTrainingRoute()?"training_publication":"publication";
  const T=()=>{var a;(a=u==null?void 0:u.value)==null||a.click()};
  const S=async a=>{for(let t=0;t<a.target.files.length;t++){const s=a.target.files[t],d={metaData:{id:c.value.length+1,uuid:"",url:"",metadata:{type:s.type,originalName:s.name,extension:s.name.split(".").pop(),size:s.size,unit:"MB"}},file:s};c.value.push({file:d})}};
  const A=async()=>{h.value.length!==0&&await Promise.all(h.value.map(a=>x.deleteFile(fileModel(),a).catch(()=>{g.error("No se pudo eliminar un archivo")})))};
  const I=async()=>{if(c.value.length>0){const a=[];c.value.forEach(t=>{const s=Y(t.file.file,ee),d=O(16);let o=0;s.forEach((p,k)=>{const P=x.uploadFile({model:fileModel(),model_id:m.post.id,chunk:p,chunk_uid:d,chunk_number:k+1,chunk_total:s.length,chunk_name:t.file.file.name}).then(()=>{o++,t.progress=Math.round(o/s.length*100)}).catch(w=>{g.error(w)});a.push(P)})}),await Promise.all(a).then(()=>{u.value&&(u.value.value="")})}};
  const U=async()=>{
    if(i.value===void 0||i.value===null||i.value===""||i.value==="<p><br></p>"){g.error("No puede realizar una publicación vacía");return}
    r.value=!0;
    try{
      isTrainingRoute()?await X.updatePostsForum(m.post.id,{value:i.value}):await P_api.put("/tenant/publication/update/"+m.post.id,{value:i.value});
      await A();
      await I();
      g.success("Publicación actualizada");
      y("updated");
    }catch(a){g.error(a)}finally{r.value=!1}
  };
  const M=L(()=>m.post.files.filter(a=>!h.value.includes(a.id)));
  return Q(()=>{i.value=m.post.value}),(a,t)=>{const s=j("QuillEditor"),d=q;return v(),C(D,{visible:m.show,"is-persistent":"",width:"1000","is-scrollable":""},{default:l(()=>[e(J,null,{default:l(()=>[e(le,null,{default:l(()=>[e(ae,null,{default:l(()=>[F("Actualización de publicación")]),_:1}),e(te),e(b,{icon:"",onClick:t[0]||(t[0]=o=>y("close"))},{default:l(()=>[e(K,null,{default:l(()=>[F("mdi-close")]),_:1})]),_:1})]),_:1}),e(W,{class:"px-4 pb-4"},{default:l(()=>[e($,null,{default:l(()=>[e(_,{cols:"12"},{default:l(()=>[e(s,{content:n(i),"onUpdate:content":t[1]||(t[1]=o=>Z(i)?i.value=o:null),theme:"snow",toolbar:N,style:{"min-height":"5rem !important"},"content-type":"html",placeholder:"Escribe una publicación..."},null,8,["content"])]),_:1}),e(_,{cols:"12"},{default:l(()=>[oe,e($,null,{default:l(()=>[(v(!0),E(B,null,R(n(M),(o,p)=>(v(),C(_,{key:`existing-file${p}`,cols:"12",md:"3",sm:"6"},{default:l(()=>[e(d,{"content-resource":o,disabled:n(r),removable:"",onRemove:k=>n(h).push(o.id)},null,8,["content-resource","disabled","onRemove"])]),_:2},1024))),128)),(v(!0),E(B,null,R(n(c),(o,p)=>(v(),C(_,{key:`new-file${p}`,cols:"12",md:"3",sm:"6"},{default:l(()=>[e(d,{progress:o.progress,"content-resource":o.file.metaData,disabled:n(r),removable:"",onRemove:k=>n(c).splice(p,1)},null,8,["progress","content-resource","disabled","onRemove"])]),_:2},1024))),128)),e(_,{cols:"12",md:"3",sm:"6"},{default:l(()=>[e(b,{icon:"tabler-plus",variant:"outlined",disabled:n(r),color:"primary",size:"small",onClick:T},null,8,["disabled"]),V("input",{ref_key:"fileInput",ref:u,type:"file",style:{display:"none"},multiple:"",onChange:S},null,544)]),_:1})]),_:1})]),_:1})]),_:1})]),_:1}),e(G,null,{default:l(()=>[V("div",se,[e(b,{class:"px-4",color:"primary",variant:"outlined",disabled:n(r),text:"Cancelar",onClick:t[2]||(t[2]=o=>y("close"))},{default:l(()=>[F(" Cancelar ")]),_:1},8,["disabled"]),e(b,{class:"px-4",color:"primary",text:"Actualizar",loading:n(r),variant:"flat",onClick:U},null,8,["loading"])])]),_:1})]),_:1})]),_:1},8,["visible"])}}});
export{fe as _};
