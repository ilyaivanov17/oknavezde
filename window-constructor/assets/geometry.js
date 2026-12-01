/* ОкнаВезде · независимая параметрическая геометрия, миллиметры. */
(() => {
  'use strict';
  const VERSION = 2;
  const clone = value => JSON.parse(JSON.stringify(value));
  const finite = value => Number.isFinite(Number(value));
  const sortUnique = values => [...new Set(values.map(Number))].sort((a,b) => a-b);
  const allowedFill = ['fixed','turn-left','turn-right','tilt-turn-left','tilt-turn-right'];
  const makeId = (model, prefix) => {const used=new Set([model.frame,...(model.mullions||[]),...(model.sections||[]),...(model.openings||[]),...(model.sashes||[]),...(model.connections||[]),...(model.regions||[])].filter(Boolean).map(item=>String(item.id)));let id;do{id=`${prefix}-${model.nextId++}`;}while(used.has(id));return id;};

  function createModel(width=1800,height=1400) {
    const model = {
      schema:'oknavse.window-model', modelVersion:VERSION, unit:'mm',
      frame:{id:'frame-1',x:0,y:0,width:Number(width),height:Number(height)},
      mullions:[], sections:[{id:'section-2',row:0,col:0,x:0,y:0,width:Number(width),height:Number(height),fill:'fixed'}],
      openings:[], sashes:[], connections:[], regions:[], nextId:3,
      metadata:{createdBy:'window-constructor-ui',calculationStatus:'sketch',sourceVersion:2}
    };
    model.regions=reconcileRegions(model,deriveRegionsRaw(model),[]);
    return model;
  }
  function fromV1(old) {
    const model=createModel(Number(old.width),Number(old.height));
    const oldSections=Array.isArray(old.sections)?old.sections:[];
    model.mullions=(Array.isArray(old.mullions)?old.mullions:[]).map((m,i)=>({
      id:String(m.id||`migrated-m-${i+1}`),orientation:m.orientation,
      position:Number(m.position),start:0,end:m.orientation==='horizontal'?model.frame.width:model.frame.height
    }));
    model.sections=oldSections.map((section,i)=>({...section,id:String(section.id||`legacy-section-${i+1}`)}));
    const xs=sortUnique([0,...model.mullions.filter(m=>m.orientation==='vertical').map(m=>m.position),model.frame.width]);
    const ys=sortUnique([0,...model.mullions.filter(m=>m.orientation==='horizontal').map(m=>m.position),model.frame.height]);
    for(let r=0;r<ys.length-1;r++) for(let c=0;c<xs.length-1;c++) {
      const prior=oldSections.find(s=>Number(s.row)===r&&Number(s.col)===c);
      model.sections.push({id:String(prior?.id||makeId(model,'section')),row:r,col:c,x:xs[c],y:ys[r],width:xs[c+1]-xs[c],height:ys[r+1]-ys[r],fill:allowedFill.includes(prior?.fill)?prior.fill:'fixed'});
    }
    model.nextId=Math.max(model.nextId,model.sections.length+2);
    model.metadata={...(old.metadata||{}),migratedFromVersion:1,calculationStatus:'sketch'};
    return model;
  }
  function axes(model) {
    const f=model.frame;
    return {
      vertical:sortUnique([0,...model.mullions.filter(m=>m.orientation==='vertical'&&m.start===0&&m.end===f.height).map(m=>m.position),f.width]),
      horizontal:sortUnique([0,...model.mullions.filter(m=>m.orientation==='horizontal'&&m.start===0&&m.end===f.width).map(m=>m.position),f.height])
    };
  }
  function overlap(a,b) {
    const w=Math.max(0,Math.min(a.x+a.width,b.x+b.width)-Math.max(a.x,b.x));
    const h=Math.max(0,Math.min(a.y+a.height,b.y+b.height)-Math.max(a.y,b.y));
    return w*h;
  }
  function deriveSections(model) {
    const {vertical:xs,horizontal:ys}=axes(model), old=Array.isArray(model.sections)?model.sections:[];
    const used=new Set(), out=[];
    for(let row=0;row<ys.length-1;row++) for(let col=0;col<xs.length-1;col++) {
      const cell={row,col,x:xs[col],y:ys[row],width:xs[col+1]-xs[col],height:ys[row+1]-ys[row]};
      let best=null,score=0;
      for(const candidate of old) {
        if(used.has(candidate.id)) continue;
        const area=overlap(cell,candidate);
        if(area>score){score=area;best=candidate;}
      }
      if(best) used.add(best.id);
      out.push({...cell,id:best?.id||null,fill:allowedFill.includes(best?.fill)?best.fill:'fixed'});
    }
    return out;
  }
  function normalize(input) {
    let next=clone(input);
    if(next.modelVersion===1 || (!next.frame && Number.isFinite(Number(next.width)))) next=fromV1(next);
    if(next.modelVersion!==VERSION) throw new Error('Неподдерживаемая версия модели.');
    next.frame={id:String(next.frame?.id||'frame-1'),x:Number(next.frame?.x||0),y:Number(next.frame?.y||0),width:Number(next.frame?.width),height:Number(next.frame?.height),...(next.frame?.cadSection?{cadSection:clone(next.frame.cadSection)}:{})};
    next.mullions=(next.mullions||[]).map((m,i)=>({id:String(m.id||`m-${i+1}`),orientation:m.orientation,position:Number(m.position),start:Number(m.start??0),end:Number(m.end??(m.orientation==='horizontal'?next.frame.width:next.frame.height))}));
    next.nextId=Number.isInteger(next.nextId)&&next.nextId>0?next.nextId:1;
    const derived=deriveSections(next);
    next.sections=derived.map(s=>({...s,id:s.id||makeId(next,'section')}));
    next.openings=(next.openings||[]).map(o=>({...o,id:String(o.id),...(o.sectionId!==undefined?{sectionId:String(o.sectionId)}:{}),...(o.regionId!==undefined?{regionId:String(o.regionId)}:{}),x:Number(o.x),y:Number(o.y),width:Number(o.width),height:Number(o.height),...(Array.isArray(o.polygon)?{polygon:o.polygon.map(p=>({x:Number(p.x),y:Number(p.y)}))}:{})}));
    next.sashes=(next.sashes||[]).map(s=>({...s,id:String(s.id),openingId:String(s.openingId),leafIndex:Number(s.leafIndex??0),type:String(s.type||'turn'),hingeSide:String(s.hingeSide||'left'),meetingEdge:s.meetingEdge??null,...(s.profile&&typeof s.profile==='object'?{profile:normalizeSashProfile(s.profile)}:{})}));
    next.connections=(next.connections||[]).map(c=>({...c,id:String(c.id),type:String(c.type),sashIds:(c.sashIds||[]).map(String)}));
    const priorRegions=Array.isArray(next.regions)?next.regions:[];
    next.regions=reconcileRegions(next,deriveRegionsRaw(next),priorRegions);
    // Keep polygon-owned openings synchronized with their stable region identity. If a topology edit
    // removes an old region, cascade-delete only its dependent opening/sash/connection records.
    if(priorRegions.length){
      const live=new Map(next.regions.map(r=>[r.id,r]));
      const removedOpeningIds=new Set();
      next.openings=next.openings.flatMap(o=>{if(!o.regionId)return [o];const region=live.get(o.regionId);if(!region){removedOpeningIds.add(o.id);return [];}return [{...o,x:region.bounds.x,y:region.bounds.y,width:region.bounds.width,height:region.bounds.height,polygon:clone(region.polygon)}];});
      next.sashes=next.sashes.filter(s=>!removedOpeningIds.has(s.openingId));
      const liveSashIds=new Set(next.sashes.map(s=>s.id));
      next.connections=next.connections.filter(c=>!removedOpeningIds.has(c.openingId)&&(c.sashIds||[]).every(id=>liveSashIds.has(id)));
    }
    next.metadata={...(next.metadata||{}),calculationStatus:'sketch'};
    return next;
  }
  function validate(model) {
    const errors=[], f=model.frame||{}, ids=new Set();
    const add=(id,label)=>{if(!id||ids.has(id)) errors.push(`Идентификаторы ${label} должны быть непустыми и уникальными.`);ids.add(id);};
    if(!finite(f.width)||f.width<=0||!finite(f.height)||f.height<=0) errors.push('Ширина и высота рамы должны быть положительными числами.');
    if(f.x!==0||f.y!==0) errors.push('Начало координат рамы должно быть (0, 0).');
    if(f.cadSection){const cad=validateCadProfileSection(f.cadSection);if(!cad.valid)errors.push(...cad.errors.map(message=>`CAD-сечение рамы: ${message}`));else if(f.cadSection.kind!=='frame')errors.push('Для рамы требуется сечение типа frame.');}
    add(f.id,'объектов');
    const coords={vertical:[],horizontal:[]};
    for(const m of model.mullions||[]) {
      add(m.id,'объектов');
      if(!['vertical','horizontal'].includes(m.orientation)){errors.push(`Импост ${m.id}: неизвестная ориентация.`);continue;}
      const max=m.orientation==='vertical'?f.width:f.height;
      const span=m.orientation==='vertical'?f.height:f.width;
      if(!finite(m.position)||m.position<=0||m.position>=max) errors.push(`Импост ${m.id}: координата должна находиться внутри рамы.`);
      if(!finite(m.start)||!finite(m.end)||m.start<0||m.end>span||m.end<=m.start) errors.push(`Импост ${m.id}: некорректный диапазон сегмента.`);
      coords[m.orientation].push(m.position);
      if (m.start < 0 || m.end > span || m.end <= m.start) errors.push(`Импост ${m.id}: сегмент выходит за границы рамы или имеет нулевую длину.`);
    }
    // Reject overlapping collinear segments. T-junctions and endpoint connections are valid.
    for (let i=0;i<(model.mullions||[]).length;i++) for (let j=i+1;j<(model.mullions||[]).length;j++) {
      const a=model.mullions[i],b=model.mullions[j];
      if(a.orientation!==b.orientation) continue;
      if(Math.abs(a.position-b.position)<0.001 && Math.min(a.end,b.end)-Math.max(a.start,b.start)>0.001)
        errors.push(`Импосты ${a.id} и ${b.id}: обнаружено наложение сегментов.`);
    }
    // Every partial-divider endpoint must attach to the frame or another divider.
    for (const m of (model.mullions||[])) {
      for (const point of segmentEndpoints(m)) {
        const onFrame=point.x===0||point.x===f.width||point.y===0||point.y===f.height;
        const onOther=(model.mullions||[]).some(other=>other.id!==m.id && (other.orientation==='vertical'
          ? Math.abs(point.x-other.position)<0.001 && point.y>=other.start-0.001 && point.y<=other.end+0.001
          : Math.abs(point.y-other.position)<0.001 && point.x>=other.start-0.001 && point.x<=other.end+0.001));
        if(!onFrame&&!onOther) errors.push(`Импост ${m.id}: конец сегмента должен соединяться с рамой или другим импостом.`);
      }
    }
    // Orthogonal intersections are treated as connected graph junctions.
    const sectionIds=new Set();
    for(const s of model.sections||[]) {add(s.id,'объектов');sectionIds.add(s.id);if(!(s.width>0&&s.height>0)) errors.push(`Секция ${s.id}: размеры должны быть положительными.`);if(!allowedFill.includes(s.fill)) errors.push(`Секция ${s.id}: неизвестный тип заполнения.`);}
    const regionIds=new Set((model.regions||[]).map(r=>r.id));
    const openingIds=new Set(),openedSections=new Set(),openedRegions=new Set();
    for(const o of model.openings||[]) {
      add(o.id,'объектов');openingIds.add(o.id);
      const hasSection=typeof o.sectionId==='string'&&o.sectionId.length>0,hasRegion=typeof o.regionId==='string'&&o.regionId.length>0;
      if(hasSection===hasRegion) errors.push(`Проём ${o.id}: требуется ровно один владелец — секция или полигональная область.`);
      if(hasSection){if(!sectionIds.has(o.sectionId)) errors.push(`Проём ${o.id}: ссылка на отсутствующую секцию.`);if(openedSections.has(o.sectionId)) errors.push(`Секция ${o.sectionId}: обнаружено несколько одинаковых проёмов.`);openedSections.add(o.sectionId);const owner=(model.sections||[]).find(sec=>sec.id===o.sectionId);if(owner&&(o.x!==owner.x||o.y!==owner.y||o.width!==owner.width||o.height!==owner.height)) errors.push(`Проём ${o.id}: геометрия не совпадает с границами секции.`);}
      if(hasRegion){if(!regionIds.has(o.regionId))errors.push(`Проём ${o.id}: ссылка на отсутствующую полигональную область.`);if(openedRegions.has(o.regionId))errors.push(`Область ${o.regionId}: обнаружено несколько проёмов.`);openedRegions.add(o.regionId);const owner=(model.regions||[]).find(r=>r.id===o.regionId);if(owner){const b=owner.bounds,tol=.001,poly=Array.isArray(o.polygon)&&Array.isArray(owner.polygon)&&o.polygon.length===owner.polygon.length&&o.polygon.every((p,i)=>finite(p.x)&&finite(p.y)&&Math.abs(Number(p.x)-owner.polygon[i].x)<=tol&&Math.abs(Number(p.y)-owner.polygon[i].y)<=tol);if(![o.x,o.y,o.width,o.height,b?.x,b?.y,b?.width,b?.height].every(finite)||Math.abs(o.x-b.x)>tol||Math.abs(o.y-b.y)>tol||Math.abs(o.width-b.width)>tol||Math.abs(o.height-b.height)>tol||!poly)errors.push(`Проём ${o.id}: геометрия не синхронизирована с полигональной областью.`);}}
      if(!(o.width>0&&o.height>0)) errors.push(`Проём ${o.id}: размеры должны быть положительными.`);
    }
    const sashIds=new Set();
    for(const s of model.sashes||[]) {add(s.id,'объектов');sashIds.add(s.id);if(!openingIds.has(s.openingId)) errors.push(`Створка ${s.id}: ссылка на отсутствующий проём.`);if(![0,1].includes(s.leafIndex)) errors.push(`Створка ${s.id}: недопустимый индекс створки.`);if(!['turn','tilt','tilt-turn'].includes(s.type))errors.push(`Створка ${s.id}: неизвестный тип открывания.`);if(!['left','right'].includes(s.hingeSide)) errors.push(`Створка ${s.id}: неизвестная сторона петель.`);const ownerOpening=(model.openings||[]).find(o=>o.id===s.openingId);if(ownerOpening?.regionId&&s.profile){const pc=validateSashProfile(s.profile);if(!pc.valid)errors.push(...pc.errors.map(message=>`Створка ${s.id}: ${message}`));else{try{deriveSashGeometry(model,s.id);}catch(error){errors.push(`Створка ${s.id}: ${error.message}`);}}}}
    for(const c of model.connections||[]) {add(c.id,'объектов');if(c.type!=='stulp'){errors.push(`Соединение ${c.id}: неизвестный тип соединения.`);continue;}if(c.type==='stulp'){const pair=(c.sashIds||[]).map(id=>(model.sashes||[]).find(s=>s.id===id)),opening=(model.openings||[]).find(o=>o.id===c.openingId),tol=.001;if(pair.length!==2||pair.some(s=>!s)||!opening||pair[0].openingId!==c.openingId||pair[1].openingId!==c.openingId||pair[0].leafIndex===pair[1].leafIndex||!c.sharedMeetingEdge) errors.push(`Штульповое соединение ${c.id}: требуется пара створок одного проёма с общей линией встречи.`);else {const a=pair[0].meetingEdge,b=pair[1].meetingEdge,expected=opening.x+opening.width/2;if(!a||!b||!['x','y1','y2'].every(k=>finite(a[k])&&finite(b[k])&&Math.abs(a[k]-b[k])<=tol)||Math.abs(a.x-expected)>tol||Math.abs(a.y1-opening.y)>tol||Math.abs(a.y2-(opening.y+opening.height))>tol)errors.push(`Штульповое соединение ${c.id}: геометрия общей линии встречи некорректна.`);}}}
    const {vertical,horizontal}=axes(model);
    if(vertical.length<2||horizontal.length<2) errors.push('Не удалось построить сетку секций.');
    return {valid:errors.length===0,errors};
  }
  function addMullion(input,orientation) {
    const next=normalize(input), horizontal=orientation==='horizontal';
    if(!['vertical','horizontal'].includes(orientation)) throw new Error('Неизвестная ориентация импоста.');
    const f=next.frame, dimension=horizontal?f.height:f.width;
    const positions=[0,...next.mullions.filter(m=>m.orientation===orientation).map(m=>m.position),dimension].sort((a,b)=>a-b);
    let gap={start:0,end:0,size:-1};
    for(let i=0;i<positions.length-1;i++){const size=positions[i+1]-positions[i];if(size>gap.size)gap={start:positions[i],end:positions[i+1],size};}
    if(gap.size<2) return next;
    next.mullions.push({id:makeId(next,'mullion'),orientation,position:Math.round((gap.start+gap.end)/2),start:0,end:horizontal?f.width:f.height});
    return normalize(next);
  }
  function setMullionPosition(input,id,position,snap=1) {
    const next=normalize(input), item=next.mullions.find(m=>m.id===id);if(!item)return next;
    const step=Math.max(1,Number(snap)||1), value=Math.round(Number(position)/step)*step;
    item.position=value;return normalize(next);
  }
  function removeMullion(input,id) {const next=normalize(input);next.mullions=next.mullions.filter(m=>m.id!==id);return normalize(next);}
  function setSectionFill(input,id,fill) {const next=normalize(input),s=next.sections.find(x=>x.id===id);if(s&&allowedFill.includes(fill))s.fill=fill;return next;}
  function resize(input,width,height) {
    const next=normalize(input),oldW=next.frame.width,oldH=next.frame.height,w=Number(width),h=Number(height);
    if(!(w>0&&h>0&&finite(w)&&finite(h))) return next;
    next.mullions=next.mullions.map(m=>{const scale=m.orientation==='vertical'?h/oldH:w/oldW;return {...m,position:Math.round(m.position*(m.orientation==='vertical'?w/oldW:h/oldH)),start:Math.round(m.start*scale),end:Math.round(m.end*scale)};});
    next.frame.width=w;next.frame.height=h;
    next.sections=deriveSections(next).map(section=>({...section,id:section.id||makeId(next,'section')}));
    next.openings=next.openings.map(o=>{const owner=next.sections.find(section=>section.id===o.sectionId);return owner?{...o,x:owner.x,y:owner.y,width:owner.width,height:owner.height}:o;});
    next.sashes=next.sashes.map(s=>{const opening=next.openings.find(o=>o.id===s.openingId);return opening?{...s,meetingEdge:{x:opening.x+opening.width/2,y1:opening.y,y2:opening.y+opening.height}}:s;});
    return normalize(next);
  }
  function addStulp(input,sectionId) {
    const next=normalize(input), section=next.sections.find(s=>s.id===sectionId);
    if(!section) throw new Error('Секция для штульпового деления не найдена.');
    if(next.openings.some(o=>o.sectionId===sectionId)) throw new Error('В выбранной секции уже есть проём со створками.');
    const opening={id:makeId(next,'opening'),sectionId,x:section.x,y:section.y,width:section.width,height:section.height};
    const left={id:makeId(next,'sash'),openingId:opening.id,leafIndex:0,type:'turn',hingeSide:'left',meetingEdge:{x:section.x+section.width/2,y1:section.y,y2:section.y+section.height}};
    const right={id:makeId(next,'sash'),openingId:opening.id,leafIndex:1,type:'turn',hingeSide:'right',meetingEdge:{x:section.x+section.width/2,y1:section.y,y2:section.y+section.height}};
    next.openings.push(opening);next.sashes.push(left,right);
    next.connections.push({id:makeId(next,'connection'),type:'stulp',sashIds:[left.id,right.id],openingId:opening.id,sharedMeetingEdge:true});
    return normalize(next);
  }

  const DEFAULT_SASH_PROFILE = Object.freeze({
    installationClearance: 5,
    faceWidth: 60,
    depth: 70,
    glassThickness: 24,
    glazingPocketDepth: 30,
    glazingBite: 15
  });
  function polygonArea(poly) {
    let area=0; for(let i=0;i<poly.length;i++){const a=poly[i],b=poly[(i+1)%poly.length];area+=a.x*b.y-b.x*a.y;}
    return area/2;
  }
  function polygonPerimeter(poly) {
    let sum=0;for(let i=0;i<poly.length;i++){const a=poly[i],b=poly[(i+1)%poly.length];sum+=Math.hypot(b.x-a.x,b.y-a.y);}return sum;
  }
  function pointInPolygon(point,poly) {
    let inside=false;
    for(let i=0,j=poly.length-1;i<poly.length;j=i++){
      const a=poly[i],b=poly[j],cross=(point.x-a.x)*(b.y-a.y)-(point.y-a.y)*(b.x-a.x);
      if(Math.abs(cross)<1e-6&&point.x>=Math.min(a.x,b.x)-1e-6&&point.x<=Math.max(a.x,b.x)+1e-6&&point.y>=Math.min(a.y,b.y)-1e-6&&point.y<=Math.max(a.y,b.y)+1e-6)return true;
      if(((a.y>point.y)!==(b.y>point.y))&&(point.x<(b.x-a.x)*(point.y-a.y)/(b.y-a.y)+a.x))inside=!inside;
    }
    return inside;
  }
  function orient(a,b,c){return (b.x-a.x)*(c.y-a.y)-(b.y-a.y)*(c.x-a.x);}
  function segmentsCross(a,b,c,d) {
    const o1=orient(a,b,c),o2=orient(a,b,d),o3=orient(c,d,a),o4=orient(c,d,b),eps=1e-7;
    return ((o1>eps&&o2< -eps)||(o1< -eps&&o2>eps))&&((o3>eps&&o4< -eps)||(o3< -eps&&o4>eps));
  }
  function isSimplePolygon(poly) {
    if(poly.length<3)return false;
    for(let i=0;i<poly.length;i++)for(let j=i+1;j<poly.length;j++){
      if(j===i||j===(i+1)%poly.length||i===(j+1)%poly.length)continue;
      if(segmentsCross(poly[i],poly[(i+1)%poly.length],poly[j],poly[(j+1)%poly.length]))return false;
    }
    return true;
  }
  function insetPolygon(input,distance) {
    const poly=input.map(p=>({x:Number(p.x),y:Number(p.y)})),d=Number(distance);
    if(!Array.isArray(poly)||poly.length<3||!poly.every(p=>finite(p.x)&&finite(p.y))||!finite(d)||d<0)throw new Error('Некорректные входные данные полигонального смещения.');
    if(d===0)return clone(poly);
    const signed=polygonArea(poly);if(Math.abs(signed)<1e-6||!isSimplePolygon(poly))throw new Error('Исходный контур створки вырожден или самопересекается.');
    const ccw=signed>0,lines=[];
    for(let i=0;i<poly.length;i++){
      const a=poly[i],b=poly[(i+1)%poly.length],dx=b.x-a.x,dy=b.y-a.y,len=Math.hypot(dx,dy);
      if(len<1e-6)throw new Error('Контур содержит ребро нулевой длины.');
      const nx=(ccw?-dy:dy)/len,ny=(ccw?dx:-dx)/len;
      lines.push({x:a.x+nx*d,y:a.y+ny*d,dx,dy,nx,ny});
    }
    const out=[];
    for(let i=0;i<poly.length;i++){
      const prev=lines[(i+poly.length-1)%poly.length],cur=lines[i],den=prev.dx*cur.dy-prev.dy*cur.dx;
      let p;
      if(Math.abs(den)<1e-8){
        const nx=prev.nx+cur.nx,ny=prev.ny+cur.ny,nlen=Math.hypot(nx,ny);
        if(nlen<1e-8)throw new Error('Смещение профиля невозможно: противоположные соседние рёбра.');
        const dot=(nx/nlen)*cur.nx+(ny/nlen)*cur.ny;
        if(dot<=1e-5)throw new Error('Смещение профиля невозможно в почти вырожденном углу.');
        p={x:poly[i].x+(nx/nlen)*d/dot,y:poly[i].y+(ny/nlen)*d/dot};
      } else {
        const t=((cur.x-prev.x)*cur.dy-(cur.y-prev.y)*cur.dx)/den;
        p={x:prev.x+t*prev.dx,y:prev.y+t*prev.dy};
      }
      if(!finite(p.x)||!finite(p.y)||!pointInPolygon(p,poly))throw new Error('Профиль створки не помещается внутри полигональной области.');
      out.push({x:Number(p.x.toFixed(6)),y:Number(p.y.toFixed(6))});
    }
    if(!isSimplePolygon(out)||Math.abs(polygonArea(out))<1||Math.sign(polygonArea(out))!==Math.sign(signed))throw new Error('После смещения контур профиля самопересекается, инвертирован или имеет недостаточную площадь.');
    return out;
  }
  function normalizeSashProfile(profile={}) {
    const p={...DEFAULT_SASH_PROFILE,...(profile||{})};
    for(const key of Object.keys(DEFAULT_SASH_PROFILE))p[key]=Number(p[key]);
    return p;
  }
  function validateSashProfile(profile) {
    const p=normalizeSashProfile(profile),errors=[];
    const allowed=Object.keys(DEFAULT_SASH_PROFILE);
    for(const key of Object.keys(profile||{}))if(!allowed.includes(key)&&key!=='cadSection')errors.push(`Неизвестный параметр профиля ${key}.`);
    if(profile&&profile.cadSection){
      const section=profile.cadSection,cad=validateCadProfileSection(section);
      if(!cad.valid)errors.push(...cad.errors.map(message=>`CAD-сечение: ${message}`));
      if(section.kind!=='sash')errors.push('Для створки требуется сечение типа sash.');
      const cs=section.coordinateSystem||{},pocket=section.glazingPocket||{};
      if(Math.abs(Number(cs.depth)-p.depth)>0.001||Math.abs(Number(cs.faceWidth)-p.faceWidth)>0.001)errors.push('Габариты CAD-сечения не совпадают с параметрами профиля створки.');
      if(Math.abs(Number(pocket.glassThickness)-p.glassThickness)>0.001||Math.abs(Number(pocket.glazingBite)-p.glazingBite)>0.001||Math.abs(Number(pocket.width)-(p.glassThickness+3))>0.001||Math.abs(Number(pocket.depth)-Math.min(p.faceWidth*0.42,p.glazingPocketDepth))>0.001)errors.push('Посадка стеклопакета CAD-сечения не совпадает с параметрами профиля.');
    }
    const ranges={installationClearance:[0,30],faceWidth:[20,150],depth:[30,150],glassThickness:[4,60],glazingPocketDepth:[5,60],glazingBite:[5,30]};
    for(const [key,[min,max]] of Object.entries(ranges))if(!finite(p[key])||p[key]<min||p[key]>max)errors.push(`Параметр профиля ${key}: допустимый диапазон ${min}–${max} мм.`);
    if(p.glazingPocketDepth>p.depth)errors.push('Глубина фальца не может превышать глубину профиля.');
    if(p.glassThickness>p.glazingPocketDepth)errors.push('Толщина стеклопакета не может превышать глубину фальца.');
    if(p.glazingBite>=p.faceWidth)errors.push('Заход стеклопакета должен быть меньше лицевой ширины профиля.');
    return {valid:errors.length===0,errors,profile:p};
  }

  // Parametric reference CAD section. This is an explicit 2D section model,
  // not a manufacturer's certified extrusion or machining specification.
  const CAD_SECTION_VERSION = 1;
  function cadRect(x1,y1,x2,y2) {
    return [{x:x1,y:y1},{x:x2,y:y1},{x:x2,y:y2},{x:x1,y:y2}];
  }
  function cadCross(a,b,c) { return (b.x-a.x)*(c.y-a.y)-(b.y-a.y)*(c.x-a.x); }
  function cadLoopArea(loop) { return polygonArea(loop); }
  function cadPointInLoop(p,loop) {
    let inside=false;
    for(let i=0,j=loop.length-1;i<loop.length;j=i++) {
      const a=loop[i],b=loop[j];
      if(((a.y>p.y)!==(b.y>p.y)) && p.x<(b.x-a.x)*(p.y-a.y)/(b.y-a.y)+a.x) inside=!inside;
    }
    return inside;
  }
  function cadDistancePointSegment(p,a,b) {
    const dx=b.x-a.x,dy=b.y-a.y,den=dx*dx+dy*dy;
    const t=den?Math.max(0,Math.min(1,((p.x-a.x)*dx+(p.y-a.y)*dy)/den)):0;
    return Math.hypot(p.x-(a.x+t*dx),p.y-(a.y+t*dy));
  }
  function cadLoopsCross(loopA,loopB) {
    for(let i=0;i<loopA.length;i++)for(let j=0;j<loopB.length;j++)
      if(segmentsCross(loopA[i],loopA[(i+1)%loopA.length],loopB[j],loopB[(j+1)%loopB.length]))return true;
    return false;
  }
  function cadMinBoundaryDistance(loopA,loopB) {
    let best=Infinity;
    for(const p of loopA) for(let i=0;i<loopB.length;i++)
      best=Math.min(best,cadDistancePointSegment(p,loopB[i],loopB[(i+1)%loopB.length]));
    for(const p of loopB) for(let i=0;i<loopA.length;i++)
      best=Math.min(best,cadDistancePointSegment(p,loopA[i],loopA[(i+1)%loopA.length]));
    return best;
  }
  function validateCadLoop(loop,label='Контур') {
    const errors=[];
    if(!Array.isArray(loop)||loop.length<3||loop.length>256) return [`${label}: требуется 3–256 вершин.`];
    if(!loop.every(p=>p&&finite(p.x)&&finite(p.y))) return [`${label}: координаты должны быть конечными числами.`];
    if(loop.some((p,i)=>Math.hypot(p.x-loop[(i+1)%loop.length].x,p.y-loop[(i+1)%loop.length].y)<0.001)) errors.push(`${label}: обнаружено ребро нулевой длины.`);
    if(!isSimplePolygon(loop)) errors.push(`${label}: контур самопересекается.`);
    if(Math.abs(cadLoopArea(loop))<0.01) errors.push(`${label}: площадь контура слишком мала.`);
    return errors;
  }
  function buildCadProfileSection(kind='sash',input={}) {
    if(!['frame','sash'].includes(kind)) throw new Error('Тип CAD-сечения должен быть frame или sash.');
    const p=normalizeSashProfile({...DEFAULT_SASH_PROFILE,...input});
    const basic=validateSashProfile(p);
    if(!basic.valid) throw new Error(basic.errors.join(' '));
    const D=p.depth,F=p.faceWidth,w=Number(input.wallThickness??2.5);
    const pocketWidth=p.glassThickness+3;
    const pocketDepth=Math.min(F*0.42,p.glazingPocketDepth);
    if(!finite(w)||w<1.5||w>8) throw new Error('Толщина стенки CAD-сечения должна быть 1.5–8 мм.');
    if(D<60||F<45||D<(pocketWidth/0.42)||F<4*w+12||pocketDepth+2*w>=F||pocketDepth<p.glazingBite+2*w) throw new Error('Габариты профиля недостаточны для камер и фальца с заданной толщиной стенки или стеклопакета.');
    const pocketStart=D*(kind==='frame'?0.36:0.34),px1=pocketStart,px2=pocketStart+pocketWidth,py=F-pocketDepth;
    if(px2>D-w*2)throw new Error('Фальц не помещается по глубине профиля.');
    const outer=[{x:0,y:0},{x:D,y:0},{x:D,y:F},{x:px2,y:F},{x:px2,y:py},{x:px1,y:py},{x:px1,y:F},{x:0,y:F}];
    const chamberEnd=D*0.28;
    const chambers=[
      cadRect(w*2,w*2,chamberEnd,F*0.34),
      cadRect(w*2,F*0.48,chamberEnd,F-w*2)
    ];
    const reinforcement=cadRect(w*2.5,w*2.5,chamberEnd-w*0.5,F*0.34-w*0.5);
    const glassUnit=cadRect(px1+2,py+2,px2-2,F+2);
    const bead=cadRect(px2+0.75,py+2,px2+4.75,F+4);
    const gasketA=cadRect(px1+0.5,py+1,px1+1.5,F+2);
    const gasketB=cadRect(px2-0.5,py+1,px2+0.5,F+2);
    const section={
      schema:'oknavse.cad-profile-section',version:CAD_SECTION_VERSION,unit:'mm',
      profileId:`custom:${kind}-parametric-v1`,kind,revision:1,source:'generic-parametric-reference',
      coordinateSystem:{origin:'outer-low-depth-face',xAxis:'profile-depth',yAxis:'profile-face-width',depth:D,faceWidth:F},
      datums:{frameContact:{x:0,y:0},glassReference:{x:(px1+px2)/2,y:py},outerFace:{x:0,y:F}},
      body:{outer,voids:chambers},
      components:[
        {id:'reinforcement-1',role:'reinforcement',material:'unspecified-metal',contours:[reinforcement]},
        {id:'glazing-bead-1',role:'glazing-bead',material:'unspecified-polymer',contours:[bead]},
        {id:'glazing-unit-1',role:'glazing-unit',material:'unspecified-glass-build-up',contours:[glassUnit]},
        {id:'gasket-glass-1',role:'glazing-gasket',material:'unspecified-elastomer',contours:[gasketA]},
        {id:'gasket-bead-1',role:'bead-gasket',material:'unspecified-elastomer',contours:[gasketB]}
      ],
      glazingPocket:{opening:[{x:px1,y:F},{x:px1,y:py},{x:px2,y:py},{x:px2,y:F}],depth:pocketDepth,width:pocketWidth,glassThickness:p.glassThickness,glazingBite:p.glazingBite},
      constraints:{minimumWallThickness:w,cornerJoint:'miter-parametric',manufacturingStatus:'reference-only'}
    };
    const check=validateCadProfileSection(section);
    if(!check.valid) throw new Error(check.errors.join(' '));
    return section;
  }
  function validateCadProfileSection(section) {
    const errors=[];
    if(!section||section.schema!=='oknavse.cad-profile-section'||section.version!==CAD_SECTION_VERSION||section.unit!=='mm') return {valid:false,errors:['Неверная схема CAD-сечения.']};
    if(!['frame','sash'].includes(section.kind)||typeof section.profileId!=='string'||!section.profileId||!Number.isInteger(section.revision)||section.revision<1||typeof section.source!=='string'||!section.source) errors.push('Метаданные CAD-профиля некорректны.');
    const cs=section.coordinateSystem||{};
    if(typeof cs.origin!=='string'||typeof cs.xAxis!=='string'||typeof cs.yAxis!=='string'||!finite(cs.depth)||!finite(cs.faceWidth)||cs.depth<=0||cs.faceWidth<=0) errors.push('Локальная система координат CAD-сечения некорректна.');
    const body=section.body||{},outer=body.outer,voids=body.voids||[];
    errors.push(...validateCadLoop(outer,'Наружный контур профиля'));
    const wall=Number(section.constraints?.minimumWallThickness);
    if(!finite(wall)||wall<1.5||wall>8) errors.push('Недопустимая минимальная толщина стенки.');
    if(!Array.isArray(voids)||voids.length>32) errors.push('Список камер профиля имеет неверный формат.');
    if(Array.isArray(outer)&&outer.length>=3&&outer.every(p=>finite(p.x)&&finite(p.y))) {
      const minX=Math.min(...outer.map(p=>p.x)),maxX=Math.max(...outer.map(p=>p.x)),minY=Math.min(...outer.map(p=>p.y)),maxY=Math.max(...outer.map(p=>p.y));
      if(Math.abs(minX)>0.001||Math.abs(minY)>0.001||Math.abs(maxX-Number(cs.depth))>0.001||Math.abs(maxY-Number(cs.faceWidth))>0.001) errors.push('Габариты наружного контура не совпадают с локальной системой координат.');
    }
    if(Array.isArray(outer)&&outer.length>=3&&isSimplePolygon(outer)) {
      for(let i=0;i<voids.length;i++) {
        const loop=voids[i];errors.push(...validateCadLoop(loop,`Камера ${i+1}`));
        if(!Array.isArray(loop)||!loop.length) continue;
        if(!loop.every(point=>cadPointInLoop(point,outer))||cadLoopsCross(loop,outer)) errors.push(`Камера ${i+1} выходит за тело профиля.`);
        if(cadMinBoundaryDistance(outer,loop)+1e-6<wall) errors.push(`Камера ${i+1}: толщина стенки меньше ${wall} мм.`);
        for(let j=0;j<i;j++) if(loop.some(point=>cadPointInLoop(point,voids[j]))||voids[j].some(point=>cadPointInLoop(point,loop))||cadLoopsCross(loop,voids[j])||cadMinBoundaryDistance(loop,voids[j])<0.001) errors.push(`Камеры ${i+1} и ${j+1} пересекаются.`);
      }
    }
    const pocket=section.glazingPocket;
    const components=section.components||[];
    if(!Array.isArray(components)||components.length<1) errors.push('Компоненты сечения имеют неверный формат.');
    else {const componentIds=new Set();for(const component of components) {
      if(!component||typeof component.id!=='string'||!component.id||componentIds.has(component.id)||!['reinforcement','glazing-bead','glazing-gasket','bead-gasket','glazing-unit'].includes(component.role)||!Array.isArray(component.contours)||typeof component.material!=='string') {errors.push('Некорректная отдельная деталь CAD-сечения.');continue;} componentIds.add(component.id);
      for(const contour of component.contours) {
        errors.push(...validateCadLoop(contour,`Деталь ${component.id}`));
        if(component.role==='reinforcement'){
          if(!voids.some(chamber=>Array.isArray(chamber)&&contour.every(point=>cadPointInLoop(point,chamber)))) errors.push(`Армирование ${component.id} не помещается в камере профиля.`);
        } else if(pocket&&Array.isArray(pocket.opening)&&pocket.opening.length===4){
          const xs=pocket.opening.map(point=>Number(point.x)),ys=pocket.opening.map(point=>Number(point.y));
          if(contour.some(point=>point.x<Math.min(...xs)-2||point.x>Math.max(...xs)+6||point.y<Math.min(...ys)-2||point.y>Math.max(...ys)+6)) errors.push(`Деталь ${component.id} не соответствует посадочному месту стеклопакета.`);
        }
      }
    }}
    if(!pocket||!Array.isArray(pocket.opening)||pocket.opening.length!==4||!finite(pocket.depth)||pocket.depth<=0||!finite(pocket.glassThickness)||pocket.glassThickness<=0||!finite(pocket.width)||pocket.width<pocket.glassThickness+3||!finite(pocket.glazingBite)||pocket.glazingBite<=0||!pocket.opening.every(p=>p&&finite(p.x)&&finite(p.y))) errors.push('Геометрия фальца или стеклопакета некорректна.');
    else {
      const xs=pocket.opening.map(p=>p.x),ys=pocket.opening.map(p=>p.y);
      if(Math.abs((Math.max(...xs)-Math.min(...xs))-pocket.width)>0.001||Math.abs((Math.max(...ys)-Math.min(...ys))-pocket.depth)>0.001)errors.push('Размеры посадочного места не совпадают с контуром фальца.');
    }
    return {valid:errors.length===0,errors};
  }
  function deriveCadMemberGeometry(input,sashId,sectionOverride=null) {
    const plan=deriveSashGeometry(input,sashId),model=normalize(input),sash=model.sashes.find(item=>item.id===sashId),section=sectionOverride||sash.profile?.cadSection||buildCadProfileSection('sash',plan.profile);
    const checked=validateCadProfileSection(section),profileCheck=validateSashProfile({...plan.profile,cadSection:section});
    if(!checked.valid||!profileCheck.valid) throw new Error([...checked.errors,...profileCheck.errors].join(' '));
    const poly=plan.sashOuterPolygon,n=poly.length;
    const orientation=Math.sign(polygonArea(poly))||1;
    const angleAt=(prev,vertex,next)=>{
      const ax=vertex.x-prev.x,ay=vertex.y-prev.y,bx=next.x-vertex.x,by=next.y-vertex.y;
      const turn=Math.atan2(ax*by-ay*bx,ax*bx+ay*by)*180/Math.PI;
      return 180-orientation*turn;
    };
    const members=poly.map((start,index)=>{
      const end=poly[(index+1)%n],prev=poly[(index+n-1)%n],next=poly[(index+2)%n];
      const length=Math.hypot(end.x-start.x,end.y-start.y),direction=Math.atan2(end.y-start.y,end.x-start.x);
      const startInterior=angleAt(prev,start,end),endInterior=angleAt(start,end,next);
      return {id:`${sashId}-member-${index+1}`,edgeIndex:index,start:clone(start),end:clone(end),length,
        sectionRef:section.profileId,sectionSnapshot:clone(section),
        transform:{origin:clone(start),longitudinalAngle:direction,sectionDepthAxis:'local-x',sectionFaceAxis:'local-y',basis:{longitudinal:[Math.cos(direction),Math.sin(direction),0],sectionDepth:[0,0,1],sectionFace:[-Math.sin(direction),Math.cos(direction),0]}},
        joints:{start:{type:'miter-reference',includedAngle:startInterior,miterAngle:(180-startInterior)/2},end:{type:'miter-reference',includedAngle:endInterior,miterAngle:(180-endInterior)/2}},
        extrusion:{path:[clone(start),clone(end)],length,closedSection:true,readyForSolidConstruction:true}};
    });
    return {sashId,unit:'mm',section,memberCount:members.length,members,manufacturingStatus:'reference-only',notes:['Углы являются геометрическими ориентирами стыка, не настройкой торцовочной пилы.','Экструзионные пути подготовлены, но 3D-тела и Boolean-соединения ещё не построены.']};
  }

  function deriveSashGeometry(input,sashId,overrides={}) {
    const model=normalize(input),sash=model.sashes.find(s=>s.id===sashId);
    if(!sash)throw new Error('Створка для расчёта геометрии не найдена.');
    const opening=model.openings.find(o=>o.id===sash.openingId);
    if(!opening||!Array.isArray(opening.polygon))throw new Error('Расчёт профильной геометрии доступен для створок полигональных областей.');
    const profile=normalizeSashProfile({...sash.profile,...overrides}),check=validateSashProfile(profile);
    if(!check.valid)throw new Error(check.errors.join(' '));
    const sashOuter=insetPolygon(opening.polygon,profile.installationClearance);
    const daylight=insetPolygon(sashOuter,profile.faceWidth);
    const glassPanel=insetPolygon(sashOuter,profile.faceWidth-profile.glazingBite);
    const area=poly=>Math.abs(polygonArea(poly));
    return {
      sashId,openingId:opening.id,unit:'mm',profile,
      openingPolygon:clone(opening.polygon),sashOuterPolygon:sashOuter,
      frameInnerPolygon:daylight,glassPanelPolygon:glassPanel,
      openingArea:area(opening.polygon),sashOuterArea:area(sashOuter),
      frameFaceArea:area(sashOuter)-area(daylight),daylightArea:area(daylight),
      glassPanelArea:area(glassPanel),outerPerimeter:polygonPerimeter(sashOuter),
      innerPerimeter:polygonPerimeter(daylight),glassPerimeter:polygonPerimeter(glassPanel),
      profileMembers:sashOuter.map((point,index)=>{const end=sashOuter[(index+1)%sashOuter.length];return {index,start:clone(point),end:clone(end),length:Math.hypot(end.x-point.x,end.y-point.y)};}),
      bounds:{x:Math.min(...sashOuter.map(p=>p.x)),y:Math.min(...sashOuter.map(p=>p.y)),
        width:Math.max(...sashOuter.map(p=>p.x))-Math.min(...sashOuter.map(p=>p.x)),
        height:Math.max(...sashOuter.map(p=>p.y))-Math.min(...sashOuter.map(p=>p.y))},
      glassPanelBounds:{x:Math.min(...glassPanel.map(p=>p.x)),y:Math.min(...glassPanel.map(p=>p.y)),
        width:Math.max(...glassPanel.map(p=>p.x))-Math.min(...glassPanel.map(p=>p.x)),
        height:Math.max(...glassPanel.map(p=>p.y))-Math.min(...glassPanel.map(p=>p.y))}
    };
  }
  function setSashProfile(input,regionId,profile) {
    const next=normalize(input),opening=next.openings.find(o=>o.regionId===regionId);
    if(!opening)throw new Error('В выбранной области нет створки.');
    const sash=next.sashes.find(s=>s.openingId===opening.id);if(!sash)throw new Error('Створка области не найдена.');
    for(const key of Object.keys(profile||{}))if(!Object.prototype.hasOwnProperty.call(DEFAULT_SASH_PROFILE,key))throw new Error(`Неизвестный параметр профиля ${key}.`);
    const numeric={};for(const key of Object.keys(DEFAULT_SASH_PROFILE)) if(profile&&key in profile) numeric[key]=profile[key];
    const checked=validateSashProfile({...sash.profile,...numeric});
    if(!checked.valid)throw new Error(checked.errors.join(' '));
    sash.profile={...checked.profile,cadSection:buildCadProfileSection('sash',checked.profile)};
    deriveSashGeometry(next,sash.id);
    const result=validate(next);if(!result.valid)throw new Error(result.errors.join(' '));
    return normalize(next);
  }
  function setFrameCadProfile(input,section) {
    const next=normalize(input),checked=validateCadProfileSection(section);
    if(!checked.valid)throw new Error(checked.errors.join(' '));
    if(section.kind!=='frame')throw new Error('Для рамы требуется сечение типа frame.');
    next.frame.cadSection=clone(section);
    return normalize(next);
  }
  function setSashCadProfile(input,sashId,section) {
    const next=normalize(input),sash=next.sashes.find(item=>item.id===sashId);
    if(!sash)throw new Error('Створка для назначения CAD-сечения не найдена.');
    const checked=validateCadProfileSection(section);
    if(!checked.valid)throw new Error(checked.errors.join(' '));
    if(section.kind!=='sash')throw new Error('Для створки требуется сечение типа sash.');
    const profileCheck=validateSashProfile({...normalizeSashProfile(sash.profile),cadSection:section});
    if(!profileCheck.valid)throw new Error(profileCheck.errors.join(' '));
    sash.profile={...normalizeSashProfile(sash.profile),cadSection:clone(section)};
    return normalize(next);
  }

  function addRegionSash(input,regionId,type='turn',hingeSide='left') {
    const next=normalize(input),region=next.regions.find(r=>r.id===regionId);
    if(!region)throw new Error('Полигональная область не найдена.');
    if(!['turn','tilt','tilt-turn'].includes(type))throw new Error('Неизвестный тип открывания створки.');
    if(!['left','right'].includes(hingeSide))throw new Error('Неизвестная сторона петель.');
    if(next.openings.some(o=>o.regionId===regionId))throw new Error('В выбранной области уже создана створка.');
    const b=region.bounds,opening={id:makeId(next,'opening'),regionId,x:b.x,y:b.y,width:b.width,height:b.height,polygon:clone(region.polygon)};
    const sash={id:makeId(next,'sash'),openingId:opening.id,leafIndex:0,type,hingeSide,meetingEdge:null,profile:{...DEFAULT_SASH_PROFILE}};
    next.openings.push(opening);next.sashes.push(sash);
    const check=validate(next);if(!check.valid)throw new Error(check.errors.join(' '));
    return normalize(next);
  }
  function removeRegionSash(input,regionId) {
    const next=normalize(input),openingIds=new Set(next.openings.filter(o=>o.regionId===regionId).map(o=>o.id));
    if(!openingIds.size)return next;
    const sashIds=new Set(next.sashes.filter(s=>openingIds.has(s.openingId)).map(s=>s.id));
    next.openings=next.openings.filter(o=>!openingIds.has(o.id));next.sashes=next.sashes.filter(s=>!sashIds.has(s.id));
    next.connections=next.connections.filter(c=>!openingIds.has(c.openingId)&&!(c.sashIds||[]).some(id=>sashIds.has(id)));
    return normalize(next);
  }
  function setSashOpening(input,regionId,type,hingeSide) {
    let next=normalize(input),opening=next.openings.find(o=>o.regionId===regionId);
    if(!opening)return addRegionSash(next,regionId,type,hingeSide);
    if(!['turn','tilt','tilt-turn'].includes(type)||!['left','right'].includes(hingeSide))throw new Error('Недопустимые параметры створки.');
    next.sashes=next.sashes.map(s=>s.openingId===opening.id?{...s,type,hingeSide}:s);
    const check=validate(next);if(!check.valid)throw new Error(check.errors.join(' '));
    return normalize(next);
  }
  function addSegment(input, orientation, position, start, end) {
    const next=normalize(input);
    if(!['vertical','horizontal'].includes(orientation)) throw new Error('Неизвестная ориентация сегмента.');
    const span=orientation==='vertical'?next.frame.height:next.frame.width;
    const axis=orientation==='vertical'?next.frame.width:next.frame.height;
    const p=Number(position),a=Number(start),b=Number(end);
    if(![p,a,b].every(Number.isFinite)||p<=0||p>=axis||a<0||b>span||b<=a) throw new Error('Некорректная геометрия частичного импоста.');
    next.mullions.push({id:makeId(next,'mullion'),orientation,position:p,start:a,end:b});
    const check=validate(next);if(!check.valid) throw new Error(check.errors.join(' '));
    return normalize(next);
  }
  function updateSegment(input,id,patch) {
    const next=normalize(input),item=next.mullions.find(m=>m.id===id);if(!item)return next;
    const candidate={...item,...patch};
    for(const key of ['position','start','end']) if(key in candidate) candidate[key]=Number(candidate[key]);
    Object.assign(item,candidate);
    const check=validate(next);if(!check.valid) throw new Error(check.errors.join(' '));
    return normalize(next);
  }
  function segmentEndpoints(m) {
    return m.orientation==='vertical'?[{x:m.position,y:m.start},{x:m.position,y:m.end}]:[{x:m.start,y:m.position},{x:m.end,y:m.position}];
  }
  // Planar faces of the orthogonal divider graph. Faces are geometric regions,
  // not production-ready glazing cells; no profile widths or joints are inferred.
  function deriveRegionsRaw(model) {
    const f=model.frame,segments=[
      {orientation:'horizontal',position:0,start:0,end:f.width},
      {orientation:'horizontal',position:f.height,start:0,end:f.width},
      {orientation:'vertical',position:0,start:0,end:f.height},
      {orientation:'vertical',position:f.width,start:0,end:f.height},
      ...model.mullions
    ];
    const points=new Map(),key=(x,y)=>`${Math.round(x*1000)/1000},${Math.round(y*1000)/1000}`;
    const add=(x,y)=>{const k=key(x,y);points.set(k,{x,y});return k;};
    const edges=[];
    for(const seg of segments){
      const cuts=[seg.start,seg.end];
      for(const other of segments){
        if(seg===other)continue;
        if(seg.orientation!==other.orientation){
          const x=seg.orientation==='vertical'?seg.position:other.position;
          const y=seg.orientation==='horizontal'?seg.position:other.position;
          const sMin=seg.start,sMax=seg.end,oMin=other.start,oMax=other.end;
          if(x>=0&&y>=0&&((seg.orientation==='vertical'&&y>=sMin&&y<=sMax&&x>=oMin&&x<=oMax)||(seg.orientation==='horizontal'&&x>=sMin&&x<=sMax&&y>=oMin&&y<=oMax))) cuts.push(seg.orientation==='vertical'?y:x);
        } else if(Math.abs(seg.position-other.position)<0.001){cuts.push(Math.max(seg.start,other.start),Math.min(seg.end,other.end));}
      }
      const vals=[...new Set(cuts.filter(v=>v>=seg.start-0.001&&v<=seg.end+0.001).map(v=>Math.max(seg.start,Math.min(seg.end,v))))].sort((a,b)=>a-b);
      for(let i=0;i<vals.length-1;i++){
        if(vals[i+1]-vals[i]<0.001)continue;
        const p1=seg.orientation==='vertical'?{x:seg.position,y:vals[i]}:{x:vals[i],y:seg.position};
        const p2=seg.orientation==='vertical'?{x:seg.position,y:vals[i+1]}:{x:vals[i+1],y:seg.position};
        const a=add(p1.x,p1.y),b=add(p2.x,p2.y);edges.push([a,b]);
      }
    }
    const adj=new Map();for(const [a,b] of edges){if(!adj.has(a))adj.set(a,[]);if(!adj.has(b))adj.set(b,[]);adj.get(a).push(b);adj.get(b).push(a);}
    for(const [k,list] of adj){const p=points.get(k);list.sort((ka,kb)=>{const a=points.get(ka),b=points.get(kb);return Math.atan2(a.y-p.y,a.x-p.x)-Math.atan2(b.y-p.y,b.x-p.x);});}
    const visited=new Set(),faces=[];
    for(const [a,b] of edges) for(const [from,to] of [[a,b],[b,a]]){
      const first=`${from}>${to}`;if(visited.has(first))continue;
      let u=from,v=to,poly=[],guard=0;
      while(guard++<edges.length*4+8){const directed=`${u}>${v}`;if(visited.has(directed))break;visited.add(directed);poly.push(points.get(u));const around=adj.get(v)||[],idx=around.indexOf(u);if(idx<0||!around.length)break;const w=around[(idx-1+around.length)%around.length];u=v;v=w;if(u===from&&v===to)break;}
      if(poly.length>=3){let area=0;for(let i=0;i<poly.length;i++){const p=poly[i],q=poly[(i+1)%poly.length];area+=p.x*q.y-q.x*p.y;}area/=2;if(area>0.001)faces.push({polygon:poly,bounds:{x:Math.min(...poly.map(p=>p.x)),y:Math.min(...poly.map(p=>p.y)),width:Math.max(...poly.map(p=>p.x))-Math.min(...poly.map(p=>p.x)),height:Math.max(...poly.map(p=>p.y))-Math.min(...poly.map(p=>p.y))},area});}
    }
    return faces;
  }

  function polygonCentroid(poly) {
    let area2=0,cx=0,cy=0;
    for(let i=0;i<poly.length;i++){const p=poly[i],q=poly[(i+1)%poly.length],cross=p.x*q.y-q.x*p.y;area2+=cross;cx+=(p.x+q.x)*cross;cy+=(p.y+q.y)*cross;}
    if(Math.abs(area2)<0.001){return {x:poly.reduce((v,p)=>v+p.x,0)/poly.length,y:poly.reduce((v,p)=>v+p.y,0)/poly.length};}
    return {x:cx/(3*area2),y:cy/(3*area2)};
  }
  function bboxOverlap(a,b) {
    const w=Math.max(0,Math.min(a.x+a.width,b.x+b.width)-Math.max(a.x,b.x));
    const h=Math.max(0,Math.min(a.y+a.height,b.y+b.height)-Math.max(a.y,b.y));
    return w*h;
  }
  function polygonVerticalIntervals(poly,x) {
    const ys=[];
    for(let i=0;i<poly.length;i++){
      const a=poly[i],b=poly[(i+1)%poly.length];
      if((a.x<=x&&b.x>x)||(b.x<=x&&a.x>x)) ys.push(a.y+(b.y-a.y)*(x-a.x)/(b.x-a.x));
    }
    ys.sort((a,b)=>a-b);
    const intervals=[];for(let i=0;i+1<ys.length;i+=2)if(ys[i+1]>ys[i])intervals.push([ys[i],ys[i+1]]);
    return intervals;
  }
  function polygonOverlapArea(a,b) {
    if(!Array.isArray(a)||!Array.isArray(b))return 0;
    const xs=sortUnique([...a.map(p=>p.x),...b.map(p=>p.x)]);let area=0;
    for(let i=0;i<xs.length-1;i++){
      const left=xs[i],right=xs[i+1],dx=right-left;if(dx<=0)continue;
      const x=(left+right)/2,ai=polygonVerticalIntervals(a,x),bi=polygonVerticalIntervals(b,x);
      for(const [a0,a1] of ai)for(const [b0,b1] of bi)area+=Math.max(0,Math.min(a1,b1)-Math.max(a0,b0))*dx;
    }
    return area;
  }
  function reconcileRegions(model,faces,prior) {
    const old=(prior||[]).filter(r=>r&&typeof r.id==='string'&&r.bounds&&Array.isArray(r.polygon));
    const candidates=faces.map((face,index)=>({face,index,centroid:polygonCentroid(face.polygon)}));
    const pairs=[];
    candidates.forEach((entry)=>old.forEach((previous)=>{
      const overlapArea=Array.isArray(previous.polygon)?polygonOverlapArea(entry.face.polygon,previous.polygon):bboxOverlap(entry.face.bounds,previous.bounds);
      if(overlapArea>0)pairs.push({index:entry.index,old:previous,score:overlapArea});
    }));
    // A previous identity can be claimed by only one child after a split.
    // On merge, the child chooses the previous region with the largest overlap.
    pairs.sort((a,b)=>b.score-a.score);
    const assignedNew=new Set(),assignedOld=new Set(),matches=new Map();
    for(const pair of pairs){if(assignedNew.has(pair.index)||assignedOld.has(pair.old.id))continue;matches.set(pair.index,pair.old);assignedNew.add(pair.index);assignedOld.add(pair.old.id);}
    return faces.map((face,index)=>{
      const previous=matches.get(index);
      return {id:previous?previous.id:makeId(model,'region'),polygon:face.polygon,bounds:face.bounds,area:face.area,fill:allowedFill.includes(previous?.fill)?previous.fill:'fixed'};
    });
  }
  function deriveRegions(input) {const model=normalize(input),check=validate(model);if(!check.valid)throw new Error(check.errors.join(' '));return model.regions.map(region=>clone(region));}
  function setRegionFill(input,id,fill) {
    const next=normalize(input),region=next.regions.find(item=>item.id===id);
    if(region&&allowedFill.includes(fill))region.fill=fill;
    return next;
  }
  function snap(value,step=10){step=Math.max(1,Number(step)||1);return Math.round(Number(value)/step)*step;}

  function deriveFrameCadMemberGeometry(input,sectionOverride=null) {
    const model=normalize(input),f=model.frame,section=sectionOverride||f.cadSection||buildCadProfileSection('frame',DEFAULT_SASH_PROFILE);
    const checked=validateCadProfileSection(section);if(!checked.valid)throw new Error(checked.errors.join(' '));
    if(section.kind!=='frame')throw new Error('Для рамы требуется CAD-сечение типа frame.');
    const poly=[{x:0,y:0},{x:f.width,y:0},{x:f.width,y:f.height},{x:0,y:f.height}];
    const members=poly.map((start,index)=>{
      const end=poly[(index+1)%4],prev=poly[(index+3)%4],next=poly[(index+2)%4];
      const interior=Math.abs((Math.atan2(prev.y-start.y,prev.x-start.x)-Math.atan2(end.y-start.y,end.x-start.x))*180/Math.PI)%360;
      const endInterior=Math.abs((Math.atan2(start.y-end.y,start.x-end.x)-Math.atan2(next.y-end.y,next.x-end.x))*180/Math.PI)%360;
      const length=Math.hypot(end.x-start.x,end.y-start.y);
      return {id:`frame-member-${index+1}`,edgeIndex:index,start,end,length,sectionRef:section.profileId,sectionSnapshot:clone(section),
        transform:{origin:clone(start),longitudinalAngle:Math.atan2(end.y-start.y,end.x-start.x),sectionDepthAxis:'local-x',sectionFaceAxis:'local-y',basis:{longitudinal:[(end.x-start.x)/length,(end.y-start.y)/length,0],sectionDepth:[0,0,1],sectionFace:[-(end.y-start.y)/length,(end.x-start.x)/length,0]}},
        joints:{start:{type:'miter-reference',includedAngle:interior,miterAngle:(180-interior)/2},end:{type:'miter-reference',includedAngle:endInterior,miterAngle:(180-endInterior)/2}},
        extrusion:{path:[clone(start),clone(end)],length,closedSection:true,readyForSolidConstruction:true}};
    });
    return {unit:'mm',section,memberCount:members.length,members,manufacturingStatus:'reference-only'};
  }


  function cadPointInTriangle(p,a,b,c) {
    const s1=cadCross(a,b,p),s2=cadCross(b,c,p),s3=cadCross(c,a,p);
    return (s1>=-1e-8&&s2>=-1e-8&&s3>=-1e-8)||(s1<=1e-8&&s2<=1e-8&&s3<=1e-8);
  }
  function cadSectionCapTriangles(outer,holes=[]) {
    const loops=[outer,...holes],xs=sortUnique(loops.flatMap(loop=>loop.map(p=>p.x)));
    const triangles=[];
    const intersections=(xMid)=>{
      const hits=[];
      for(let li=0;li<loops.length;li++){
        const loop=loops[li];
        for(let i=0;i<loop.length;i++){
          const a=loop[i],b=loop[(i+1)%loop.length];
          if((a.x<=xMid&&b.x>xMid)||(b.x<=xMid&&a.x>xMid)){
            const t=(xMid-a.x)/(b.x-a.x);
            hits.push({y:a.y+(b.y-a.y)*t,edge:{a,b}});
          }
        }
      }
      hits.sort((a,b)=>a.y-b.y);return hits;
    };
    const yOn=(hit,x)=>{
      const {a,b}=hit.edge,t=Math.abs(b.x-a.x)<1e-10?0:(x-a.x)/(b.x-a.x);
      return a.y+(b.y-a.y)*t;
    };
    const boundaryYs=(x)=>{
      const ys=[];
      for(const loop of loops)for(let i=0;i<loop.length;i++){
        const a=loop[i],b=loop[(i+1)%loop.length];
        if(Math.abs(a.x-b.x)<1e-9){if(Math.abs(x-a.x)<1e-7)ys.push(a.y,b.y);}
        else if(x>=Math.min(a.x,b.x)-1e-8&&x<=Math.max(a.x,b.x)+1e-8){const t=(x-a.x)/(b.x-a.x);if(t>=-1e-8&&t<=1+1e-8)ys.push(a.y+(b.y-a.y)*t);}
      }
      return sortUnique(ys);
    };
    for(let si=0;si<xs.length-1;si++){
      const x0=xs[si],x1=xs[si+1],xm=(x0+x1)/2;
      if(x1-x0<1e-9)continue;
      const hits=intersections(xm),ys0=boundaryYs(x0),ys1=boundaryYs(x1);
      for(let i=0;i<hits.length-1;i++){
        const low=hits[i],high=hits[i+1],sample={x:xm,y:(low.y+high.y)/2};
        if(!cadPointInLoop(sample,outer)||holes.some(h=>cadPointInLoop(sample,h)))continue;
        const low0=yOn(low,x0),low1=yOn(low,x1),high0=yOn(high,x0),high1=yOn(high,x1);
        const boundary=[{x:x0,y:low0},{x:x1,y:low1}];
        for(const y of ys1)if(y>Math.min(low1,high1)+1e-7&&y<Math.max(low1,high1)-1e-7)boundary.push({x:x1,y});
        boundary.push({x:x1,y:high1},{x:x0,y:high0});
        for(const y of ys0.slice().reverse())if(y<Math.max(low0,high0)-1e-7&&y>Math.min(low0,high0)+1e-7)boundary.push({x:x0,y});
        const center={x:xm,y:(sample.y)};
        for(let bi=0;bi<boundary.length;bi++){
          const a=boundary[bi],b=boundary[(bi+1)%boundary.length];
          if(Math.abs(cadCross(center,a,b))>1e-9)triangles.push([center,a,b]);
        }
      }
    }
    return triangles;
  }
  function cadMeshVolume(vertices,faces) {
    let v=0;
    for(const f of faces){
      const a=vertices[f[0]],b=vertices[f[1]],c=vertices[f[2]];
      v+=(a.x*(b.y*c.z-b.z*c.y)+a.y*(b.z*c.x-b.x*c.z)+a.z*(b.x*c.y-b.y*c.x))/6;
    }
    return v;
  }
  function buildCadExtrusionMesh(section,member,component=null) {
    const loops=component?component.contours:[section.body.outer,...(section.body.voids||[])];
    if(!Array.isArray(loops)||!loops.length)throw new Error('Для построения 3D-тела отсутствует поперечный контур.');
    const outer=component?loops[0]:loops[0],holes=component?[]:loops.slice(1),xs=sortUnique(loops.flatMap(loop=>loop.map(p=>p.x)));
    const capTriangles=cadSectionCapTriangles(outer,holes);
    if(!capTriangles.length)throw new Error('Не удалось триангулировать поперечное сечение.');
    const start=member.start,end=member.end,dx=end.x-start.x,dy=end.y-start.y,length=Math.hypot(dx,dy);
    if(!finite(length)||length<0.01)throw new Error('Нулевая длина элемента 3D-сборки.');
    const nx=-dy/length,ny=dx/length;
    const direction={x:dx/length,y:dy/length};
    const offsetAt=(plane,p,isEnd)=>{
      if(!plane||!plane.normal)return isEnd?length:0;
      const n=plane.normal,den=n.x*direction.x+n.y*direction.y;
      if(Math.abs(den)<1e-8)return isEnd?length:0;
      const faceDot=n.x*nx+n.y*ny;
      return (isEnd?length:0)-(faceDot*p.y)/den;
    };
    const point3=(p,isEnd)=>{const s=offsetAt(isEnd?member.miterPlanes?.end:member.miterPlanes?.start,p,isEnd);return {x:start.x+dx/length*s+nx*p.y,y:start.y+dy/length*s+ny*p.y,z:p.x};};
    const vertices=[],faces=[];
    const add=(p)=>{vertices.push(p);return vertices.length-1;};
    const cap0=new Map(),cap1=new Map();
    const key=p=>`${p.x.toFixed(7)},${p.y.toFixed(7)}`;
    for(const tri of capTriangles){
      const a=key(tri[0]),b=key(tri[1]),c=key(tri[2]);
      const ids0=[tri[0],tri[1],tri[2]].map(p=>{if(!cap0.has(key(p)))cap0.set(key(p),add(point3(p,false)));return cap0.get(key(p));});
      const ids1=[tri[0],tri[1],tri[2]].map(p=>{if(!cap1.has(key(p)))cap1.set(key(p),add(point3(p,true)));return cap1.get(key(p));});
      faces.push([ids0[0],ids0[2],ids0[1]],[ids1[0],ids1[1],ids1[2]]);
    }
    const addLoopSides=(loop,reverse=false)=>{
      for(let i=0;i<loop.length;i++){
        const a=loop[i],b=loop[(i+1)%loop.length],dx=b.x-a.x,dy=b.y-a.y;
        const cuts=[0,1];
        if(Math.abs(dx)>1e-9)for(const x of xs){const t=(x-a.x)/dx;if(t>1e-8&&t<1-1e-8)cuts.push(t);}
        cuts.sort((u,v)=>u-v);
        for(let ci=0;ci<cuts.length-1;ci++){
          const t0=cuts[ci],t1=cuts[ci+1];
          const p0={x:a.x+dx*t0,y:a.y+dy*t0},p1={x:a.x+dx*t1,y:a.y+dy*t1};
          const a0=add(point3(p0,false)),b0=add(point3(p1,false)),b1=add(point3(p1,true)),a1=add(point3(p0,true));
          const q=reverse?[[a0,b1,b0],[a0,a1,b1]]:[[a0,b0,b1],[a0,b1,a1]];
          faces.push(...q);
        }
      }
    };
    addLoopSides(outer,false);
    holes.forEach(h=>addLoopSides(h,true));
    const signed=cadMeshVolume(vertices,faces);
    if(signed<0)for(const f of faces)f.reverse();
    const bounds={min:{x:Infinity,y:Infinity,z:Infinity},max:{x:-Infinity,y:-Infinity,z:-Infinity}};
    for(const p of vertices)for(const axis of ['x','y','z']){bounds.min[axis]=Math.min(bounds.min[axis],p[axis]);bounds.max[axis]=Math.max(bounds.max[axis],p[axis]);}
    const volume=Math.abs(cadMeshVolume(vertices,faces));
    const welded=new Map(),edgeCounts=new Map();
    const weldId=p=>{const k=`${Number(p.x).toFixed(6)},${Number(p.y).toFixed(6)},${Number(p.z).toFixed(6)}`;if(!welded.has(k))welded.set(k,welded.size);return welded.get(k);};
    for(const f of faces)for(let i=0;i<3;i++){const a=weldId(vertices[f[i]]),b=weldId(vertices[f[(i+1)%3]]),k=a<b?`${a}:${b}`:`${b}:${a}`;edgeCounts.set(k,(edgeCounts.get(k)||0)+1);}
    const edgeUse=[...edgeCounts.values()];
    const boundaryEdgeCount=edgeUse.filter(n=>n===1).length,nonManifoldEdgeCount=edgeUse.filter(n=>n!==2).length-boundaryEdgeCount;
    return {schema:'oknavse.mesh-solid',version:1,unit:'mm',representation:'triangle-mesh',topology:'closed-extrusion-with-section-voids',vertices,faces,volume,bounds,validation:{finiteCoordinates:vertices.every(p=>finite(p.x)&&finite(p.y)&&finite(p.z)),allFacesTriangular:faces.every(f=>f.length===3),degenerateFaceCount:faces.filter(f=>{const a=vertices[f[0]],b=vertices[f[1]],c=vertices[f[2]];return Math.hypot(...[(b.y-a.y)*(c.z-a.z)-(b.z-a.z)*(c.y-a.y),(b.z-a.z)*(c.x-a.x)-(b.x-a.x)*(c.z-a.z),(b.x-a.x)*(c.y-a.y)-(b.y-a.y)*(c.x-a.x)])<1e-8;}).length,boundaryEdgeCount,nonManifoldEdgeCount,closed:boundaryEdgeCount===0&&nonManifoldEdgeCount===0},endTreatment:'miter-cut',miterPlanes:clone(member.miterPlanes)};
  }

  function cadMiterPlaneAt(vertex,rayA,rayB,memberRay) {
    const ua={x:rayA.x/Math.hypot(rayA.x,rayA.y),y:rayA.y/Math.hypot(rayA.x,rayA.y)};
    const ub={x:rayB.x/Math.hypot(rayB.x,rayB.y),y:rayB.y/Math.hypot(rayB.x,rayB.y)};
    const tx=ua.x+ub.x,ty=ua.y+ub.y,tl=Math.hypot(tx,ty);
    if(tl<1e-7)return {point:clone(vertex),normal:{x:memberRay.y,y:-memberRay.x},status:'parallel-fallback'};
    let n={x:ty/tl,y:-tx/tl};
    if(n.x*memberRay.x+n.y*memberRay.y<0)n={x:-n.x,y:-n.y};
    return {point:clone(vertex),normal:n,status:'bisector-miter'};
  }
  function cadAttachMiterPlanes(members) {
    return members.map((member,index)=>{
      const prev=members[(index+members.length-1)%members.length],next=members[(index+1)%members.length];
      const startRay={x:member.end.x-member.start.x,y:member.end.y-member.start.y};
      const prevAtStart={x:prev.start.x-member.start.x,y:prev.start.y-member.start.y};
      const endRay={x:member.start.x-member.end.x,y:member.start.y-member.end.y};
      const nextAtEnd={x:next.end.x-member.end.x,y:next.end.y-member.end.y};
      const startPlane=cadMiterPlaneAt(member.start,prevAtStart,startRay,startRay);
      const endPlane=cadMiterPlaneAt(member.end,endRay,nextAtEnd,endRay);
      return {...member,miterPlanes:{start:startPlane,end:endPlane}};
    });
  }


  function buildCadPlateMesh(polygon,z0,z1) {
    if(!Array.isArray(polygon)||polygon.length<3||!finite(z0)||!finite(z1)||z1<=z0)throw new Error('Некорректная геометрия стеклопакета.');
    const triangles=cadSectionCapTriangles(polygon,[]),xs=sortUnique(polygon.map(p=>p.x)),vertices=[],faces=[];
    if(!triangles.length)throw new Error('Не удалось триангулировать стеклопакет.');
    const add=p=>{vertices.push(p);return vertices.length-1;},map=new Map(),key=p=>`${p.x.toFixed(7)},${p.y.toFixed(7)}`;
    for(const tri of triangles){
      const ids0=tri.map(p=>{if(!map.has('b'+key(p)))map.set('b'+key(p),add({x:p.x,y:p.y,z:z0}));return map.get('b'+key(p));});
      const ids1=tri.map(p=>{if(!map.has('t'+key(p)))map.set('t'+key(p),add({x:p.x,y:p.y,z:z1}));return map.get('t'+key(p));});
      faces.push([ids0[0],ids0[2],ids0[1]],[ids1[0],ids1[1],ids1[2]]);
    }
    for(let i=0;i<polygon.length;i++){
      const a=polygon[i],b=polygon[(i+1)%polygon.length],dx=b.x-a.x,dy=b.y-a.y,cuts=[0,1];
      if(Math.abs(dx)>1e-9)for(const x of xs){const t=(x-a.x)/dx;if(t>1e-8&&t<1-1e-8)cuts.push(t);}
      cuts.sort((x,y)=>x-y);
      for(let j=0;j<cuts.length-1;j++){
        const t0=cuts[j],t1=cuts[j+1],p0={x:a.x+dx*t0,y:a.y+dy*t0},p1={x:a.x+dx*t1,y:a.y+dy*t1};
        const a0=add({x:p0.x,y:p0.y,z:z0}),b0=add({x:p1.x,y:p1.y,z:z0}),b1=add({x:p1.x,y:p1.y,z:z1}),a1=add({x:p0.x,y:p0.y,z:z1});
        faces.push([a0,b0,b1],[a0,b1,a1]);
      }
    }
    const signed=cadMeshVolume(vertices,faces);if(signed<0)faces.forEach(f=>f.reverse());
    const welded=new Map(),edgeCounts=new Map(),weldId=p=>{const k=`${Number(p.x).toFixed(6)},${Number(p.y).toFixed(6)},${Number(p.z).toFixed(6)}`;if(!welded.has(k))welded.set(k,welded.size);return welded.get(k);};
    for(const f of faces)for(let i=0;i<3;i++){const a=weldId(vertices[f[i]]),b=weldId(vertices[f[(i+1)%3]]),k=a<b?`${a}:${b}`:`${b}:${a}`;edgeCounts.set(k,(edgeCounts.get(k)||0)+1);}
    const edgeUse=[...edgeCounts.values()],boundaryEdgeCount=edgeUse.filter(n=>n===1).length,nonManifoldEdgeCount=edgeUse.filter(n=>n!==2).length-boundaryEdgeCount;
    const volume=Math.abs(cadMeshVolume(vertices,faces));
    return {schema:'oknavse.mesh-solid',version:1,unit:'mm',representation:'triangle-mesh',topology:'closed-glazing-plate',vertices,faces,volume,bounds:{min:{x:Math.min(...polygon.map(p=>p.x)),y:Math.min(...polygon.map(p=>p.y)),z:z0},max:{x:Math.max(...polygon.map(p=>p.x)),y:Math.max(...polygon.map(p=>p.y)),z:z1}},validation:{finiteCoordinates:vertices.every(p=>finite(p.x)&&finite(p.y)&&finite(p.z)),allFacesTriangular:faces.every(f=>f.length===3),degenerateFaceCount:faces.filter(f=>{const a=vertices[f[0]],b=vertices[f[1]],c=vertices[f[2]],ux=b.x-a.x,uy=b.y-a.y,uz=b.z-a.z,vx=c.x-a.x,vy=c.y-a.y,vz=c.z-a.z;return Math.hypot(uy*vz-uz*vy,uz*vx-ux*vz,ux*vy-uy*vx)<1e-8;}).length,boundaryEdgeCount,nonManifoldEdgeCount,closed:boundaryEdgeCount===0&&nonManifoldEdgeCount===0},endTreatment:'polygon-edge'};
  }

  function deriveCadAssembly(input,options={}) {
    const model=normalize(input),parts=[],members=[],skippedGlazingRegions=[];
    const pushMember=(member,section,prefix)=>{
      const body=buildCadExtrusionMesh(section,member);
      const id=`${prefix}:${member.id}:profile`;
      parts.push({id,role:prefix==='frame'?'frame-profile':'sash-profile',memberId:member.id,profileId:section.profileId,profileRevision:section.revision,sectionSnapshot:clone(section),mesh:body});
      for(const component of section.components||[]){
        if(component.role==='glazing-unit'||(prefix==='frame'&&['glazing-bead','bead-gasket'].includes(component.role)))continue;
        for(let ci=0;ci<component.contours.length;ci++){
          const mesh=buildCadExtrusionMesh(section,member,{contours:[component.contours[ci]]});
          parts.push({id:`${prefix}:${member.id}:${component.id}:${ci+1}`,role:component.role,memberId:member.id,componentId:component.id,material:component.material,profileId:section.profileId,mesh});
        }
      }
      members.push({id:member.id,partIds:parts.filter(p=>p.memberId===member.id).map(p=>p.id),start:clone(member.start),end:clone(member.end),length:member.length,joints:clone(member.joints),endTreatment:'miter-cut',miterReferenceOnly:false,miterPlanes:clone(member.miterPlanes)});
    };
    const frameSection=model.frame?.cadSection||buildCadProfileSection('frame',DEFAULT_SASH_PROFILE);
    if(model.frame){
      const frameGeometry=deriveFrameCadMemberGeometry(model,frameSection);
      cadAttachMiterPlanes(frameGeometry.members).forEach(m=>pushMember(m,frameGeometry.section,'frame'));
    }
    const operatedRegionIds=new Set((model.openings||[]).map(o=>o.regionId).filter(Boolean));
    const framePocket=frameSection.glazingPocket;
    const frameGlassZ=Number(framePocket.opening[0].x)+Math.max(0,(Number(framePocket.width)-Number(framePocket.glassThickness))/2);
    for(const region of model.regions||[]){
      if(operatedRegionIds.has(region.id))continue;
      const glassPolygon=insetPolygon(region.polygon,Math.max(1,Number(DEFAULT_SASH_PROFILE.faceWidth)-Number(DEFAULT_SASH_PROFILE.glazingBite)));
      if(!Array.isArray(glassPolygon)||glassPolygon.length<3||Math.abs(polygonArea(glassPolygon))<1){skippedGlazingRegions.push(region.id);continue;}
      const glassMesh=buildCadPlateMesh(glassPolygon,frameGlassZ,frameGlassZ+Number(framePocket.glassThickness));
      parts.push({id:`region:${region.id}:glazing-unit`,role:'glazing-unit',regionId:region.id,profileId:frameSection.profileId,profileRevision:frameSection.revision,mesh:glassMesh});
    }
    for(const sash of model.sashes||[]){
      const opening=model.openings.find(o=>o.id===sash.openingId);
      if(!opening||!opening.polygon)continue;
      const section=sash.profile?.cadSection||buildCadProfileSection('sash',sash.profile);
      const geometry=deriveCadMemberGeometry(model,sash.id,section);
      cadAttachMiterPlanes(geometry.members).forEach(m=>pushMember(m,geometry.section,'sash'));
      const plan=deriveSashGeometry(model,sash.id),pocket=geometry.section.glazingPocket;
      const glassZ=Number(pocket.opening[0].x)+Math.max(0,(Number(pocket.width)-Number(pocket.glassThickness))/2);
      const glassMesh=buildCadPlateMesh(plan.glassPanelPolygon,glassZ,glassZ+Number(pocket.glassThickness));
      parts.push({id:`sash:${sash.id}:glazing-unit`,role:'glazing-unit',sashId:sash.id,profileId:geometry.section.profileId,profileRevision:geometry.section.revision,mesh:glassMesh});

    }
    const invalid=parts.filter(p=>!p.mesh.validation.finiteCoordinates||!p.mesh.validation.allFacesTriangular||p.mesh.validation.degenerateFaceCount>0||!p.mesh.validation.closed||p.mesh.volume<=1e-6);
    if(invalid.length)throw new Error(`3D-сборка содержит некорректные тела: ${invalid.map(p=>p.id).join(', ')}`);
    const totalVolume=parts.reduce((sum,p)=>sum+p.mesh.volume,0);
    return {schema:'oknavse.cad-assembly',version:1,unit:'mm',modelVersion:model.version,representation:'closed-triangle-mesh-parts',parts,members,totalPartCount:parts.length,totalMemberCount:members.length,totalVolume,skippedGlazingRegions,validation:{allPartsPositiveVolume:parts.every(p=>p.mesh.volume>0),allPartsFinite:invalid.length===0,booleanUnionApplied:false,miterEndPlanesApplied:true,booleanMiterCutsApplied:false},manufacturingStatus:'reference-only',notes:['Каждая деталь построена как отдельная закрытая треугольная сетка.','Торцевые плоскости сформированы параметрически как биссекторные митры; Boolean-операции над телами не выполнялись.','Сетка предназначена для визуализации и дальнейшей CAD-обработки, не для прямого выпуска производства.']};
  }
  function validateCadAssembly(assembly) {
    const errors=[];
    if(!assembly||assembly.schema!=='oknavse.cad-assembly'||assembly.version!==1||assembly.unit!=='mm'||!Array.isArray(assembly.parts))return {valid:false,errors:['Неверный формат CAD-сборки.']};
    const ids=new Set();
    for(const part of assembly.parts){
      if(!part||typeof part.id!=='string'||ids.has(part.id)){errors.push('Повторяющийся или пустой идентификатор детали.');continue;}ids.add(part.id);
      const mesh=part.mesh;
      if(!mesh||mesh.schema!=='oknavse.mesh-solid'||mesh.version!==1||mesh.unit!=='mm'||!Array.isArray(mesh.vertices)||!Array.isArray(mesh.faces)||!mesh.vertices.length||!mesh.faces.length){errors.push(`Деталь ${part.id}: отсутствует корректная сетка.`);continue;}
      if(mesh.vertices.some(p=>!p||!finite(p.x)||!finite(p.y)||!finite(p.z)))errors.push(`Деталь ${part.id}: нечисловые координаты.`);
      let degenerate=0;const edgeCounts=new Map(),vertexKey=p=>`${Number(p.x).toFixed(6)},${Number(p.y).toFixed(6)},${Number(p.z).toFixed(6)}`;
      for(const f of mesh.faces){
        if(!Array.isArray(f)||f.length!==3||f.some(i=>!Number.isInteger(i)||i<0||i>=mesh.vertices.length)){errors.push(`Деталь ${part.id}: некорректная грань.`);continue;}
        const a=mesh.vertices[f[0]],b=mesh.vertices[f[1]],c=mesh.vertices[f[2]];
        const ux=b.x-a.x,uy=b.y-a.y,uz=b.z-a.z,vx=c.x-a.x,vy=c.y-a.y,vz=c.z-a.z;
        if(Math.hypot(uy*vz-uz*vy,uz*vx-ux*vz,ux*vy-uy*vx)<1e-8)degenerate++;
        for(let i=0;i<3;i++){const ka=vertexKey(mesh.vertices[f[i]]),kb=vertexKey(mesh.vertices[f[(i+1)%3]]),k=ka<kb?`${ka}|${kb}`:`${kb}|${ka}`;edgeCounts.set(k,(edgeCounts.get(k)||0)+1);}
      }
      const edgeUse=[...edgeCounts.values()],boundary=edgeUse.filter(n=>n===1).length,nonManifold=edgeUse.filter(n=>n!==2).length-boundary;
      if(degenerate>0)errors.push(`Деталь ${part.id}: ${degenerate} вырожденных граней.`);
      if(boundary||nonManifold)errors.push(`Деталь ${part.id}: сетка не замкнута или не manifold (${boundary} граничных, ${nonManifold} неманифолдных рёбер).`);
      if(!finite(mesh.volume)||mesh.volume<=1e-6)errors.push(`Деталь ${part.id}: недопустимый объём.`);
    }
    return {valid:errors.length===0,errors};
  }
  function exportCadAssemblyOBJ(assembly) {
    const checked=validateCadAssembly(assembly);if(!checked.valid)throw new Error(checked.errors.join(' '));
    const lines=['# edarobota CAD assembly mesh export','# Units: mm',''];
    let offset=1;
    for(const part of assembly.parts){
      lines.push(`o ${String(part.id).replace(/[^A-Za-z0-9_.:-]/g,'_')}`);
      for(const p of part.mesh.vertices)lines.push(`v ${p.x.toFixed(6)} ${p.y.toFixed(6)} ${p.z.toFixed(6)}`);
      for(const f of part.mesh.faces)lines.push(`f ${f[0]+offset} ${f[1]+offset} ${f[2]+offset}`);
      offset+=part.mesh.vertices.length;lines.push('');
    }
    return lines.join('\n');
  }

  function summary(input) {const model=normalize(input),sections=model.sections;return {sections,area:model.frame.width*model.frame.height/1e6,mullionCount:model.mullions.length,sashCount:model.sashes.length,openingCount:model.openings.length};}
  window.WindowGeometry={VERSION,createModel,fromV1,normalize,axes,deriveSections,validate,addMullion,addSegment,updateSegment,segmentEndpoints,deriveRegions,setRegionFill,addRegionSash,removeRegionSash,setSashOpening,setSashProfile,deriveSashGeometry,validateSashProfile,DEFAULT_SASH_PROFILE,buildCadProfileSection,validateCadProfileSection,deriveCadMemberGeometry,deriveFrameCadMemberGeometry,deriveCadAssembly,validateCadAssembly,buildCadExtrusionMesh,buildCadPlateMesh,exportCadAssemblyOBJ,setFrameCadProfile,setSashCadProfile,CAD_SECTION_VERSION,setMullionPosition,removeMullion,setSectionFill,resize,addStulp,snap,summary,clone};
})();
