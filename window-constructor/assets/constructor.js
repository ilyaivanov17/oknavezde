(() => {
  'use strict';
  const G=window.WindowGeometry,$=id=>document.getElementById(id),svgNS='http://www.w3.org/2000/svg';
  // Fail visibly if a reduced/legacy page accidentally loads the full editor bundle.
  const requiredEditorIds=[
    'add-horizontal',
    'add-partial-mullion',
    'add-stulp',
    'add-vertical',
    'addon-add',
    'addon-color',
    'addon-height',
    'addon-kind',
    'addon-list',
    'addon-option',
    'addon-quantity',
    'addon-width',
    'center-view',
    'drawing-content',
    'drawing-stage',
    'export-json',
    'fit-view',
    'frame-cad-profile-generate',
    'hardware-brand',
    'import-file',
    'import-json',
    'load-local',
    'model-height',
    'model-summary',
    'model-width',
    'mullion-end',
    'mullion-start',
    'mullion-x',
    'mullion-y',
    'partial-end',
    'partial-orientation',
    'partial-position',
    'partial-start',
    'profile-status',
    'profile-system',
    'redo',
    'region-details',
    'region-hinge-side',
    'region-list',
    'region-profile-bite',
    'region-profile-clearance',
    'region-profile-depth',
    'region-profile-face',
    'region-profile-glass',
    'region-profile-pocket',
    'region-profile-save',
    'region-profile-summary',
    'region-sash-remove',
    'region-sash-save',
    'region-sash-type',
    'region-type',
    'remove-mullion',
    'reset-model',
    'save-local',
    'save-server',
    'save-status',
    'section-controls',
    'section-height',
    'section-list',
    'section-type',
    'section-width',
    'selected-section-size',
    'selection-empty',
    'status-message',
    'summary-area',
    'summary-mullions',
    'summary-sections',
    'summary-size',
    'three-angle',
    'three-build-status',
    'three-export-obj',
    'three-mode',
    'three-open',
    'three-reset',
    'three-stage',
    'undo',
    'validation-list',
    'view-2d',
    'view-3d',
    'window-3d',
    'window-drawing',
    'zoom-in',
    'zoom-label',
    'zoom-out'
  ];
  const missingEditorIds=requiredEditorIds.filter(id=>!$(id));
  if(!G||missingEditorIds.length){
    const host=$('drawing-stage')||document.body;
    const notice=document.createElement('div');
    notice.setAttribute('role','alert');
    notice.style.cssText='margin:16px;padding:14px;border:1px solid #b94b42;border-radius:8px;background:#fff2ef;color:#8f3029;font:600 13px/1.5 Arial,sans-serif';
    notice.textContent=!G?'Не загружено геометрическое ядро конструктора. Обновите страницу или обратитесь к администратору.':'Редактор загружен не полностью. Отсутствуют элементы: '+missingEditorIds.join(', ')+'. Откройте рабочее место через /window-constructor/.';
    host.prepend(notice);
    console.error('[WindowConstructor] Editor DOM mismatch',{missingEditorIds});
    return;
  }
  let model=G.createModel(),selectedSection=null,selectedRegion=null,selectedMullion=null,zoom=1,undoStack=[],redoStack=[],drag=null,preview=null;
  const content=$('drawing-content'),svg=$('window-drawing'),fmt=n=>new Intl.NumberFormat('ru-RU',{maximumFractionDigits:0}).format(n);
  const setStatus=m=>{$('status-message').textContent=m;};
  function el(name,attrs={},parent=content){const node=document.createElementNS(svgNS,name);Object.entries(attrs).forEach(([k,v])=>node.setAttribute(k,String(v)));parent.append(node);return node;}
  function label(x,y,value,attrs={},parent=content){const n=el('text',{x,y,...attrs},parent);n.textContent=value;return n;}
  function renderCadSectionPreview(targetId,section){
    const target=$(targetId);if(!target)return;target.replaceChildren();
    if(!section)return;
    const depth=Number(section.coordinateSystem.depth),face=Number(section.coordinateSystem.faceWidth);
    const svgNode=document.createElementNS(svgNS,'svg');svgNode.setAttribute('viewBox',`-2 -4 ${depth+4} ${face+10}`);svgNode.setAttribute('role','img');svgNode.setAttribute('aria-label',`${section.kind==='frame'?'Рамный':'Створочный'} профиль, поперечное сечение`);
    const polygon=(points,className)=>{const node=document.createElementNS(svgNS,'polygon');node.setAttribute('points',points.map(p=>`${p.x},${p.y}`).join(' '));node.setAttribute('class',className);svgNode.append(node);};
    polygon(section.body.outer,'cad-body');
    (section.body.voids||[]).forEach(loop=>polygon(loop,'cad-void'));
    (section.components||[]).forEach(component=>(component.contours||[]).forEach(loop=>polygon(loop,component.role==='glazing-bead'?'cad-bead':component.role==='glazing-unit'?'cad-glass':component.role.includes('gasket')?'cad-gasket':'cad-component')));
    const text=document.createElementNS(svgNS,'text');text.setAttribute('x','1');text.setAttribute('y',String(face+5));text.setAttribute('class','cad-label');text.textContent=`${section.profileId} · ${depth} × ${face} мм`;svgNode.append(text);
    target.append(svgNode);
  }
  function remember(){undoStack.push(G.clone(model));if(undoStack.length>100)undoStack.shift();redoStack=[];updateHistory();}
  function updateHistory(){$('undo').disabled=!undoStack.length;$('redo').disabled=!redoStack.length;}
  function change(next,message){const check=G.validate(next);if(!check.valid){setStatus(check.errors[0]);return false;}remember();model=G.normalize(next);selectedMullion=null;render();setStatus(message);return true;}
  function fitGeometry(){const f=model.frame,padX=190,padY=155,scale=Math.min((1000-padX*2)/f.width,(760-padY*2)/f.height);return {scale,x:(1000-f.width*scale)/2,y:(760-f.height*scale)/2};}
  function render(){
    content.replaceChildren();const box=fitGeometry(),scale=box.scale*zoom,f=model.frame,w=f.width*scale,h=f.height*scale,x=(1000-w)/2,y=(760-h)/2,frame=12;
    el('rect',{x,y,width:w,height:h,fill:'#f8fafb',stroke:'#273846','stroke-width':frame,'vector-effect':'non-scaling-stroke'});
    const sections=model.sections;
    sections.forEach(section=>{
      const sx=x+section.x*scale,sy=y+section.y*scale,sw=section.width*scale,sh=section.height*scale,g=el('g',{'data-section':section.id,tabindex:0,role:'button','aria-label':`Секция ${section.row+1}.${section.col+1}, ${section.width} на ${section.height} мм}`});
      el('rect',{x:sx+frame,y:sy+frame,width:Math.max(0,sw-frame*2),height:Math.max(0,sh-frame*2),fill:selectedSection===section.id?'#dcebf0':'#eaf2f4',stroke:selectedSection===section.id?'#b47a2c':'#9aabb3','stroke-width':selectedSection===section.id?4:1},g);
      const inset=frame+14;el('rect',{x:sx+inset,y:sy+inset,width:Math.max(0,sw-inset*2),height:Math.max(0,sh-inset*2),fill:'#d9e8ec',stroke:'#fff','stroke-width':3},g);
      const opening=model.openings.find(o=>o.sectionId===section.id);
      if(opening){
        const half=opening.width/2*scale,ox=x+opening.x*scale,oy=y+opening.y*scale,oh=opening.height*scale;
        el('rect',{x:ox+inset,y:oy+inset,width:Math.max(0,half-inset*2),height:Math.max(0,oh-inset*2),fill:'none',stroke:'#477b8c','stroke-width':2},g);
        el('rect',{x:ox+half+inset,y:oy+inset,width:Math.max(0,half-inset*2),height:Math.max(0,oh-inset*2),fill:'none',stroke:'#477b8c','stroke-width':2},g);
        el('line',{x1:ox+half,y1:oy+inset,x2:ox+half,y2:oy+oh-inset,stroke:'#b47a2c','stroke-width':3,'stroke-dasharray':'5 3'},g);
        el('path',{d:`M ${ox+inset} ${oy+oh-inset} L ${ox+half} ${oy+inset+12} M ${ox+2*half-inset} ${oy+oh-inset} L ${ox+half} ${oy+inset+12}`,stroke:'#477b8c','stroke-width':2,fill:'none'},g);
        label(sx+sw/2,sy+sh/2+24,'Штульп · 2 створки',{'text-anchor':'middle','font-size':Math.max(11,Math.min(16,sw/12)),fill:'#315f70','font-weight':700},g);
      } else {
        if(section.fill!=='fixed'){
          const isTilt=section.fill.startsWith('tilt-turn'), left=section.fill.endsWith('left');
          const side=left?'Л':'П', code=isTilt?'ПОТ':'ПР';
          const cx=sx+sw/2, top=sy+inset+5, bottom=sy+sh-inset-28;
          const iconW=Math.max(18,Math.min(30,sw*.13)), iconH=Math.max(22,Math.min(34,sh*.12));
          const gap=Math.max(8,iconW*.35), total=isTilt?iconW*2+gap:iconW;
          const start=cx-total/2;
          const drawFrame=(ix,kind)=>{
            const iy=top, iw=iconW, ih=iconH;
            el('rect',{x:ix,y:iy,width:iw,height:ih,fill:'none',stroke:'#607985','stroke-width':1.5},g);
            if(kind==='turn'){
              const hingeX=left?ix:ix+iw, freeX=left?ix+iw:ix;
              el('path',{d:`M ${hingeX} ${iy+2} L ${freeX} ${iy+ih-2}`,fill:'none',stroke:'#315f70','stroke-width':2.4});
              el('path',{d:`M ${freeX} ${iy+ih-2} Q ${ix+iw/2} ${iy+ih*.25} ${hingeX} ${iy+2}`,fill:'none',stroke:'#315f70','stroke-width':1.2,'stroke-dasharray':'3 2'});
              el('circle',{cx:hingeX,cy:iy+2,r:2.2,fill:'#b47a2c'},g);
            } else {
              const mid=ix+iw/2, apex=iy+ih*.22;
              el('path',{d:`M ${ix+2} ${iy+ih-2} L ${mid} ${apex} L ${ix+iw-2} ${iy+ih-2}`,fill:'none',stroke:'#315f70','stroke-width':2.4});
              el('path',{d:`M ${ix+2} ${iy+ih-2} L ${ix+iw-2} ${iy+ih-2}`,fill:'none',stroke:'#b47a2c','stroke-width':2.2});
              el('path',{d:`M ${mid} ${apex+2} L ${mid} ${iy+ih*.52}`,fill:'none',stroke:'#607985','stroke-width':1.2,'stroke-dasharray':'2 2'});
            }
          };
          if(isTilt){
            // One sash, one unified symbol: the solid diagonal denotes the
            // side-hung turn mode; the dashed triangular leaf position denotes
            // the bottom-hung tilt mode. GOST defines the opening code, while
            // the drawing is a supplementary schematic viewed from indoors.
            drawFrame(start,'turn');
            const iy=top, iw=iconW, ih=iconH, mid=start+iw/2;
            el('path',{d:`M ${start+2} ${iy+ih-3} L ${mid} ${iy+ih*.30} L ${start+iw-2} ${iy+ih-3}`,fill:'none',stroke:'#b47a2c','stroke-width':1.8,'stroke-dasharray':'3 2'},g);
            el('path',{d:`M ${mid} ${iy+ih*.30} L ${mid} ${iy+ih*.62}`,fill:'none',stroke:'#b47a2c','stroke-width':1.3,'stroke-dasharray':'2 2'},g);
            label(cx,top+iconH+13,`${code} · ${side} · ВП`,{'text-anchor':'middle','font-size':Math.max(10,Math.min(16,sw/13)),'font-weight':800,fill:'#315f70'},g);
          } else {
            drawFrame(start,'turn');
            label(cx,top+iconH+13,`${code} · ${side} · ВП`,{'text-anchor':'middle','font-size':Math.max(10,Math.min(16,sw/13)),'font-weight':800,fill:'#315f70'},g);
          }
        }
      }
      label(sx+sw/2,sy+sh/2+48,`${fmt(section.width)} × ${fmt(section.height)} мм`,{'text-anchor':'middle','font-size':Math.max(10,Math.min(16,sw/11)),'font-weight':600,fill:'#263b47'});
      g.addEventListener('click',()=>{if(drag)return;selectedSection=section.id;selectedRegion=null;selectedMullion=null;render();});
      g.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();selectedSection=section.id;selectedRegion=null;selectedMullion=null;render();}});
    });
    // Polygonal topology regions are independent selectable faces derived from the
    // divider graph. Legacy rectangular sections remain intact for old projects.
    G.deriveRegions(model).forEach(region=>{
      const points=region.polygon.map(point=>`${x+point.x*scale},${y+point.y*scale}`).join(' ');
      const selected=selectedRegion===region.id;
      const polygon=el('polygon',{points,fill:selected?'rgba(180,122,44,.12)':'rgba(71,123,140,.035)',stroke:selected?'#b47a2c':'#477b8c','stroke-width':selected?3:1.5,'stroke-dasharray':selected?'none':'5 3',cursor:'pointer','pointer-events':'all','data-region':region.id});
      polygon.addEventListener('click',e=>{e.stopPropagation();selectedRegion=region.id;selectedSection=null;selectedMullion=null;render();});
      const cx=x+region.bounds.x*scale+region.bounds.width*scale/2,cy=y+region.bounds.y*scale+region.bounds.height*scale/2;
      label(cx,cy-8,`${fmt(region.bounds.width)} × ${fmt(region.bounds.height)}`,{'text-anchor':'middle','font-size':Math.max(9,Math.min(13,region.bounds.width*scale/13)),fill:selected?'#8a571d':'#477b8c','font-weight':700});
      const regionOpening=model.openings.find(o=>o.regionId===region.id),regionSash=regionOpening&&model.sashes.find(s=>s.openingId===regionOpening.id);
      if(regionSash){
        try{
          const sashGeometry=G.deriveSashGeometry(model,regionSash.id);
          const polygonPoints=poly=>poly.map(p=>`${x+p.x*scale},${y+p.y*scale}`).join(' ');
          el('polygon',{points:polygonPoints(sashGeometry.sashOuterPolygon),fill:'none',stroke:'#9a6429','stroke-width':2.2,'stroke-linejoin':'round'});
          el('polygon',{points:polygonPoints(sashGeometry.frameInnerPolygon),fill:'none',stroke:'#477b8c','stroke-width':1.5,'stroke-linejoin':'round'});
          el('polygon',{points:polygonPoints(sashGeometry.glassPanelPolygon),fill:'none',stroke:'#78a9b5','stroke-width':1,'stroke-dasharray':'4 2','stroke-linejoin':'round'});
        }catch(error){ /* Geometry errors remain visible in validation and profile summary. */ }
        const hingeX=x+(regionSash.hingeSide==='left'?region.bounds.x:region.bounds.x+region.bounds.width)*scale;
        const hingeEdges=[];
        for(let i=0;i<region.polygon.length;i++){const a=region.polygon[i],b=region.polygon[(i+1)%region.polygon.length];if(Math.abs(a.x-b.x)<.001&&Math.abs(a.x-(regionSash.hingeSide==='left'?region.bounds.x:region.bounds.x+region.bounds.width))<.001)hingeEdges.push([a,b]);}
        hingeEdges.forEach(([a,b])=>el('line',{x1:x+a.x*scale,y1:y+a.y*scale,x2:x+b.x*scale,y2:y+b.y*scale,stroke:'#b47a2c','stroke-width':4,'stroke-linecap':'round'}));
        const radius=Math.max(8,Math.min(region.bounds.width,region.bounds.height)*scale*.28),direction=regionSash.hingeSide==='left'?1:-1;
        const hx=hingeX,hy=cy,ex=hx+direction*radius,ey=hy-radius;
        el('path',{d:`M ${hx} ${hy} A ${radius} ${radius} 0 0 ${direction===1?0:1} ${ex} ${ey}`,fill:'none',stroke:'#b47a2c','stroke-width':1.8,'stroke-dasharray':'5 3'});
        el('circle',{cx:hx,cy:hy,r:3.5,fill:'#b47a2c'});
        label(cx,cy+16,`${regionSash.type==='turn'?'Поворотная':regionSash.type==='tilt'?'Откидная':'Поворотно-откидная'} · петли ${regionSash.hingeSide==='left'?'слева':'справа'}`,{'text-anchor':'middle','font-size':Math.max(9,Math.min(12,region.bounds.width*scale/15)),fill:'#8a571d','font-weight':700});
      }
    });
    model.mullions.forEach(m=>{
      const vertical=m.orientation==='vertical',mx=vertical?x+m.position*scale:x+frame,my=vertical?y+frame:y+m.position*scale;
      const a=vertical?{x1:mx,y1:y+m.start*scale,x2:mx,y2:y+m.end*scale}:{x1:x+m.start*scale,y1:my,x2:x+m.end*scale,y2:my};
      el('line',{...a,stroke:selectedMullion===m.id?'#b47a2c':'#526c78','stroke-width':selectedMullion===m.id?12:9,'stroke-linecap':'square'});
      const hit=el('line',{...a,stroke:'transparent','stroke-width':28,cursor:vertical?'ew-resize':'ns-resize'});
      hit.addEventListener('pointerdown',e=>{e.preventDefault();e.stopPropagation();selectedMullion=m.id;selectedSection=null;selectedRegion=null;drag={id:m.id,orientation:m.orientation,scale,x,y,w,h};svg.setPointerCapture?.(e.pointerId);});
      hit.addEventListener('click',e=>{e.stopPropagation();if(!drag){selectedMullion=m.id;selectedSection=null;selectedRegion=null;render();}});
    });
    // Dimension chains: segment lengths plus overall dimensions.
    const {vertical,horizontal}=G.axes(model),chainY=y+h+34,overallY=chainY+40;
    const dimLine=(x1,y1,x2,y2)=>el('line',{x1,y1,x2,y2,stroke:'#657782','stroke-width':1.2});
    vertical.forEach(v=>{const px=x+v*scale;dimLine(px,y+h+5,px,overallY+5);});
    for(let i=0;i<vertical.length-1;i++){const a=x+vertical[i]*scale,b=x+vertical[i+1]*scale,mid=(a+b)/2;dimLine(a,chainY,b,chainY);label(mid,chainY-5,fmt(vertical[i+1]-vertical[i]),{'text-anchor':'middle','font-size':11,fill:'#52636d'});}
    dimLine(x,overallY,x+w,overallY);dimLine(x,overallY-5,x,overallY+5);dimLine(x+w,overallY-5,x+w,overallY+5);label(x+w/2,overallY+16,`${fmt(f.width)} мм`,{'text-anchor':'middle','font-size':14,fill:'#354b57','font-weight':700});
    const chainX=x-38,overallX=x-82;
    horizontal.forEach(v=>{const py=y+v*scale;dimLine(overallX-5,py,chainX+5,py);});
    for(let i=0;i<horizontal.length-1;i++){const a=y+horizontal[i]*scale,b=y+horizontal[i+1]*scale,mid=(a+b)/2;dimLine(chainX,a,chainX,b);label(chainX-5,mid+4,fmt(horizontal[i+1]-horizontal[i]),{'text-anchor':'end','font-size':11,fill:'#52636d'});}
    dimLine(overallX,y,overallX,y+h);dimLine(overallX-5,y,overallX+5,y);dimLine(overallX-5,y+h,overallX+5,y+h);label(overallX-14,y+h/2,`${fmt(f.height)} мм`,{'text-anchor':'middle','font-size':14,fill:'#354b57','font-weight':700,transform:`rotate(-90 ${overallX-14} ${y+h/2})`});
    if(drag&&preview!==null){const m=model.mullions.find(v=>v.id===drag.id);if(m){const px=m.orientation==='vertical'?x+preview*scale:x,py=m.orientation==='horizontal'?y+preview*scale:y;el('line',{...(m.orientation==='vertical'?{x1:px,y1:y+m.start*scale,x2:px,y2:y+m.end*scale}:{x1:x+m.start*scale,y1:py,x2:x+m.end*scale,y2:py}),stroke:'#d18b2d','stroke-width':3,'stroke-dasharray':'7 5'});}}
    $('zoom-label').textContent=`${Math.round(zoom*100)}%`;updatePanels();
  }
  function updatePanels(){
    const s=G.summary(model),check=G.validate(model),f=model.frame;
    $('model-summary').textContent=`${fmt(f.width)} × ${fmt(f.height)} мм · ${s.sections.length} секц.`;
    $('summary-size').textContent=`${fmt(f.width)} × ${fmt(f.height)} мм`;$('summary-area').textContent=s.area.toLocaleString('ru-RU',{maximumFractionDigits:3})+' м²';$('summary-sections').textContent=s.sections.length;$('summary-mullions').textContent=s.mullionCount;
    $('section-list').replaceChildren();s.sections.forEach(section=>{const li=document.createElement('li'),b=document.createElement('button');b.type='button';b.className=selectedSection===section.id?'section-item selected':'section-item';b.textContent=`${section.row+1}.${section.col+1} · ${fmt(section.width)} × ${fmt(section.height)} мм · ${section.fill==='fixed'?'Глухая':section.fill}`;b.addEventListener('click',()=>{selectedSection=section.id;selectedRegion=null;selectedMullion=null;render();});li.append(b);$('section-list').append(li);});
     const regionHost=$('region-list');if(regionHost){regionHost.replaceChildren();model.regions.forEach((region,index)=>{const li=document.createElement('li'),b=document.createElement('button');b.type='button';b.className=selectedRegion===region.id?'section-item selected':'section-item';b.textContent=`Область ${index+1} · ${fmt(region.bounds.width)} × ${fmt(region.bounds.height)} мм · ${(region.area/1e6).toLocaleString('ru-RU',{maximumFractionDigits:3})} м²`;b.addEventListener('click',()=>{selectedRegion=region.id;selectedSection=null;selectedMullion=null;render();});li.append(b);regionHost.append(li);});}
     const regionSelect=$('region-type'),region=model.regions.find(item=>item.id===selectedRegion);if(regionSelect){regionSelect.disabled=!region;regionSelect.value=region?.fill||'fixed';}
     const regionOpening=region&&model.openings.find(o=>o.regionId===region.id),regionSash=regionOpening&&model.sashes.find(item=>item.openingId===regionOpening.id);
     const regionDetails=$('region-details');if(regionDetails)regionDetails.textContent=region?`ID: ${region.id} · площадь ${(region.area/1e6).toLocaleString('ru-RU',{maximumFractionDigits:3})} м² · ${region.polygon.length} вершин · ${regionSash?'створка создана':'створка не создана'}`:'Выберите полигон на чертеже. ID области сохраняется в модели v2.';
     const sashType=$('region-sash-type'),hingeSide=$('region-hinge-side'),sashSave=$('region-sash-save'),sashRemove=$('region-sash-remove');
     if(sashType){sashType.disabled=!region;sashType.value=regionSash?.type||'turn';}if(hingeSide){hingeSide.disabled=!region;hingeSide.value=regionSash?.hingeSide||'left';}
     if(sashSave){sashSave.disabled=!region;sashSave.textContent=regionSash?'Применить параметры створки':'Создать створку в области';}if(sashRemove)sashRemove.disabled=!regionSash;
     const profile=regionSash?.profile||G.DEFAULT_SASH_PROFILE;
     const profileFields={ 'region-profile-clearance':'installationClearance','region-profile-face':'faceWidth','region-profile-depth':'depth','region-profile-glass':'glassThickness','region-profile-pocket':'glazingPocketDepth','region-profile-bite':'glazingBite' };
     Object.entries(profileFields).forEach(([id,key])=>{const field=$(id);if(field){field.value=profile[key];field.disabled=!regionSash;}});
     const profileSave=$('region-profile-save');if(profileSave)profileSave.disabled=!regionSash;
     const profileSummary=$('region-profile-summary');
     if(profileSummary){if(regionSash){try{const geometry=G.deriveSashGeometry(model,regionSash.id);profileSummary.textContent=`Расчёт: створочная рама ${geometry.bounds.width.toFixed(1)} × ${geometry.bounds.height.toFixed(1)} мм · лицевая площадь профиля ${(geometry.frameFaceArea/1e6).toFixed(3)} м² · стеклопакет ${(geometry.glassPanelArea/1e6).toFixed(3)} м² · CAD-сечение: ${regionSash.profile?.cadSection?.body?.voids?.length||2} камеры, 5 отдельных компонентов.`;}catch(error){profileSummary.textContent=`Геометрия не рассчитана: ${error.message}`;}}else profileSummary.textContent='Выберите область со створкой, чтобы просмотреть и сохранить CAD-сечение.';}
     if(regionSash){try{renderCadSectionPreview('sash-cad-section-preview',regionSash.profile?.cadSection||G.buildCadProfileSection('sash',regionSash.profile||G.DEFAULT_SASH_PROFILE));}catch(error){renderCadSectionPreview('sash-cad-section-preview',null);}}else renderCadSectionPreview('sash-cad-section-preview',null);
     try{renderCadSectionPreview('frame-cad-section-preview',model.frame.cadSection||G.buildCadProfileSection('frame'));}catch(error){renderCadSectionPreview('frame-cad-section-preview',null);}

    $('validation-list').replaceChildren();if(check.valid){const li=document.createElement('li');li.className='valid';li.textContent='✓ Структура геометрии корректна';$('validation-list').append(li);}else check.errors.forEach(error=>{const li=document.createElement('li');li.className='invalid';li.textContent='! '+error;$('validation-list').append(li);});
    $('selection-empty').hidden=!!selectedSection;$('section-controls').hidden=!selectedSection;
    if(selectedSection){const sec=s.sections.find(v=>v.id===selectedSection);if(sec){$('selected-section-size').textContent=`Секция ${sec.row+1}.${sec.col+1} · ${fmt(sec.width)} × ${fmt(sec.height)} мм`;$('section-type').value=sec.fill;$('section-width').value=sec.width;$('section-height').value=sec.height;$('add-stulp').disabled=model.openings.some(o=>o.sectionId===sec.id);$('add-stulp').textContent=$('add-stulp').disabled?'Штульп уже создан':'Создать штульповое деление';}else{selectedSection=null;$('selection-empty').hidden=false;$('section-controls').hidden=true;}}
    const mullion=model.mullions.find(m=>m.id===selectedMullion);$('mullion-x').disabled=!mullion||mullion.orientation!=='vertical';$('mullion-y').disabled=!mullion||mullion.orientation!=='horizontal';$('mullion-x').value=mullion?.orientation==='vertical'?mullion.position:'';$('mullion-y').value=mullion?.orientation==='horizontal'?mullion.position:'';$('remove-mullion').disabled=!mullion;
     $('mullion-start').disabled=!mullion;$('mullion-end').disabled=!mullion;$('mullion-start').value=mullion?.start??'';$('mullion-end').value=mullion?.end??'';
    const addons=Array.isArray(model.metadata.addons)?model.metadata.addons:[];const addonHost=$('addon-list');if(addonHost){addonHost.replaceChildren();if(!addons.length){const li=document.createElement('li');li.textContent='Дополнительные позиции не добавлены.';addonHost.append(li);}addons.forEach((a,i)=>{const li=document.createElement('li');li.className='addon-line';const t=document.createElement('span');t.textContent=`${a.title} · ${a.quantity} шт. · ${[a.width&&`${a.width} мм`,a.height&&`${a.height} мм`,a.color].filter(Boolean).join(' / ')||'размер не задан'}`;const b=document.createElement('button');b.type='button';b.textContent='×';b.setAttribute('aria-label','Удалить комплектацию');b.addEventListener('click',()=>{remember();model.metadata.addons.splice(i,1);render();setStatus('Дополнительная позиция удалена.');});li.append(t,b);addonHost.append(li);});}updateHistory();
  }
  function downloadJSON(){const blob=new Blob([JSON.stringify(model,null,2)],{type:'application/json'}),url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='oknavse-window-model-v2.json';a.click();URL.revokeObjectURL(url);}
  function eventMm(e){const rect=svg.getBoundingClientRect(),unit=Math.min(rect.width/1000,rect.height/760),offsetX=(rect.width-1000*unit)/2,offsetY=(rect.height-760*unit)/2,px=(e.clientX-rect.left-offsetX)/unit,py=(e.clientY-rect.top-offsetY)/unit;return drag.orientation==='vertical'?(px-drag.x)/drag.scale:(py-drag.y)/drag.scale;}
  svg.addEventListener('pointermove',e=>{if(!drag)return;const m=model.mullions.find(v=>v.id===drag.id);if(!m)return;const limit=m.orientation==='vertical'?model.frame.width:model.frame.height;preview=Math.max(10,Math.min(limit-10,G.snap(eventMm(e),10)));render();});
  svg.addEventListener('pointerup',e=>{if(!drag)return;const d=drag,position=preview;drag=null;preview=null;if(position!==null){const next=G.setMullionPosition(model,d.id,position,10);if(G.validate(next).valid)change(next,'Импост перемещён с привязкой к сетке 10 мм.');else{render();setStatus('Нельзя разместить импост в этой координате.');}}else render();});
  svg.addEventListener('pointercancel',()=>{drag=null;preview=null;render();});
  $('model-width').addEventListener('change',e=>{const v=Number(e.target.value);if(!(v>0&&v<=20000)||!change(G.resize(model,v,model.frame.height),'Ширина конструкции обновлена.'))e.target.value=model.frame.width;});
  $('model-height').addEventListener('change',e=>{const v=Number(e.target.value);if(!(v>0&&v<=20000)||!change(G.resize(model,model.frame.width,v),'Высота конструкции обновлена.'))e.target.value=model.frame.height;});
  $('add-vertical').addEventListener('click',()=>change(G.addMullion(model,'vertical'),'Добавлен вертикальный импост.'));
  $('add-horizontal').addEventListener('click',()=>change(G.addMullion(model,'horizontal'),'Добавлен горизонтальный импост.'));
  $('remove-mullion').addEventListener('click',()=>{if(selectedMullion)change(G.removeMullion(model,selectedMullion),'Импост удалён.');});
  const setCoord=(axis,value)=>{if(!selectedMullion)return;const n=Number(value),next=G.setMullionPosition(model,selectedMullion,n,1);if(G.validate(next).valid)change(next,'Положение импоста изменено.');else{const item=model.mullions.find(m=>m.id===selectedMullion);$('mullion-x').value=item?.orientation==='vertical'?item.position:'';$('mullion-y').value=item?.orientation==='horizontal'?item.position:'';setStatus('Координата должна быть внутри рамы и не совпадать с другим импостом.');}};
  $('mullion-x').addEventListener('change',e=>setCoord('x',e.target.value));$('mullion-y').addEventListener('change',e=>setCoord('y',e.target.value));
  function setSegmentBoundary(key,value){
    if(!selectedMullion)return;
    const number=Number(value),next=G.updateSegment(model,selectedMullion,{[key]:number});
    if(G.validate(next).valid)change(next,key==='start'?'Начало сегмента изменено.':'Конец сегмента изменён.');
    else{render();setStatus(G.validate(next).errors[0]||'Некорректная длина сегмента.');}
  }
  $('mullion-start').addEventListener('change',e=>setSegmentBoundary('start',e.target.value));
  $('mullion-end').addEventListener('change',e=>setSegmentBoundary('end',e.target.value));
  $('add-partial-mullion').addEventListener('click',()=>{
    const orientation=$('partial-orientation').value,position=Number($('partial-position').value),start=Number($('partial-start').value),end=Number($('partial-end').value);
    try{change(G.addSegment(model,orientation,position,start,end),'Сегмент импоста добавлен и соединён с графом конструкции.');}
    catch(error){setStatus(error.message);}
  });
  $('partial-orientation').addEventListener('change',()=>{
    const vertical=$('partial-orientation').value==='vertical';
    $('partial-position').value=Math.round((vertical?model.frame.width:model.frame.height)/2);
    $('partial-start').value=0;$('partial-end').value=vertical?model.frame.height:model.frame.width;
  });
  $('section-type').addEventListener('change',e=>{if(selectedSection)change(G.setSectionFill(model,selectedSection,e.target.value),'Тип секции изменён.');});
  $('region-type')?.addEventListener('change',e=>{if(selectedRegion)change(G.setRegionFill(model,selectedRegion,e.target.value),'Заполнение топологической области изменено.');});
  $('region-sash-save')?.addEventListener('click',()=>{if(!selectedRegion)return;try{change(G.setSashOpening(model,selectedRegion,$('region-sash-type').value,$('region-hinge-side').value),'Створка полигональной области сохранена. 2D-символ является условным.');}catch(error){setStatus(error.message);}});
  $('region-sash-remove')?.addEventListener('click',()=>{if(!selectedRegion)return;change(G.removeRegionSash(model,selectedRegion),'Створка и её связанные объекты удалены из области.');});
  $('region-profile-save')?.addEventListener('click',()=>{if(!selectedRegion)return;try{const profile={installationClearance:Number($('region-profile-clearance').value),faceWidth:Number($('region-profile-face').value),depth:Number($('region-profile-depth').value),glassThickness:Number($('region-profile-glass').value),glazingPocketDepth:Number($('region-profile-pocket').value),glazingBite:Number($('region-profile-bite').value)};change(G.setSashProfile(model,selectedRegion,profile),'Профильная геометрия створки пересчитана.');}catch(error){setStatus(error.message);}});
  $('frame-cad-profile-generate')?.addEventListener('click',()=>{try{const section=G.buildCadProfileSection('frame');change(G.setFrameCadProfile(model,section),'CAD-сечение рамы сохранено в модели.');}catch(error){setStatus(error.message);}});

  function editSectionDimension(axis,value){
    const sec=model.sections.find(s=>s.id===selectedSection);if(!sec)return;
    const target=Number(value);if(!Number.isFinite(target)||target<100||target>20000){setStatus('Размер секции должен быть от 100 до 20000 мм.');render();return;}
    const current=axis==='width'?sec.width:sec.height,delta=target-current,orientation=axis==='width'?'vertical':'horizontal';
    const start=axis==='width'?sec.x:sec.y,end=start+current;
    const candidates=model.mullions.filter(m=>m.orientation===orientation);
    const right=candidates.find(m=>Math.abs(m.position-end)<.01),left=candidates.find(m=>Math.abs(m.position-start)<.01);
    const boundary=right||left;
    if(!boundary){
      const outerEnd=axis==='width'?model.frame.width:model.frame.height;
      if(Math.abs(end-outerEnd)<.01){
        const next=axis==='width'?G.resize(model,target+sec.x,model.frame.height):G.resize(model,model.frame.width,target+sec.y);
        if(G.validate(next).valid)change(next,`Габарит по ${axis==='width'?'ширине':'высоте'} изменён вместе с крайней секцией.`);
        else{setStatus('Изменение невозможно: проверьте размеры конструкции.');render();}
        return;
      }
      setStatus('Для изменения этого размера нужен импост на одной из границ секции.');render();return;
    }
    const next=G.setMullionPosition(model,boundary.id,boundary.position+(right?delta:-delta),1);
    if(G.validate(next).valid)change(next,`Размер секции изменён: ${fmt(target)} мм.`);
    else{setStatus('Изменение невозможно: проверьте минимальные размеры соседних секций.');render();}
  }
  $('section-width')?.addEventListener('change',e=>editSectionDimension('width',e.target.value));
  $('section-height')?.addEventListener('change',e=>editSectionDimension('height',e.target.value));
  $('add-stulp').addEventListener('click',()=>{if(!selectedSection)return;try{change(G.addStulp(model,selectedSection),'Создан абстрактный штульп: две независимые створки и общая линия встречи без центрального импоста.');}catch(e){setStatus(e.message);}});
  $('undo').addEventListener('click',()=>{if(!undoStack.length)return;redoStack.push(G.clone(model));model=G.normalize(undoStack.pop());selectedSection=null;selectedMullion=null;render();setStatus('Действие отменено.');});
  $('redo').addEventListener('click',()=>{if(!redoStack.length)return;undoStack.push(G.clone(model));model=G.normalize(redoStack.pop());selectedSection=null;selectedMullion=null;render();setStatus('Действие повторено.');});
  $('reset-model').addEventListener('click',()=>{if(confirm('Сбросить текущий эскиз?')){change(G.createModel(model.frame.width,model.frame.height),'Создан новый эскиз.');selectedSection=null;render();}});
  $('center-view').addEventListener('click',()=>{zoom=1;render();});$('fit-view').addEventListener('click',()=>{zoom=1;render();});$('zoom-in').addEventListener('click',()=>{zoom=Math.min(2.5,zoom+.1);render();});$('zoom-out').addEventListener('click',()=>{zoom=Math.max(.5,zoom-.1);render();});
  $('save-local').addEventListener('click',()=>{try{localStorage.setItem('oknavse.window-model.v2',JSON.stringify(model));$('save-status').textContent='Модель v2 сохранена локально на этом устройстве.';}catch(e){$('save-status').textContent='Не удалось сохранить локально: хранилище браузера недоступно.';}});
  $('load-local').addEventListener('click',()=>{try{const raw=localStorage.getItem('oknavse.window-model.v2')||localStorage.getItem('oknavse.window-model.v1');if(!raw){$('save-status').textContent='Локальная копия не найдена.';return;}const parsed=JSON.parse(raw),next=G.normalize(parsed),check=G.validate(next);if(!check.valid)throw new Error(check.errors.join(' '));change(next,'Локальная копия открыта.');$('model-width').value=model.frame.width;$('model-height').value=model.frame.height;$('save-status').textContent=`Открыта модель v${parsed.modelVersion||1}; совместимость проверена.`;}catch(e){$('save-status').textContent='Не удалось открыть локальную копию: формат или данные некорректны.';}});
  $('export-json').addEventListener('click',downloadJSON);
  $('import-json').addEventListener('click',()=>$('import-file').click());
  $('import-file').addEventListener('change',async e=>{const file=e.target.files?.[0];if(!file)return;try{const parsed=JSON.parse(await file.text()),next=G.normalize(parsed),check=G.validate(next);if(!check.valid)throw new Error(check.errors.join(' '));change(next,`Импортирована модель v${parsed.modelVersion||1} и приведена к v2.`);$('model-width').value=model.frame.width;$('model-height').value=model.frame.height;$('save-status').textContent='JSON успешно импортирован; исходный файл не изменён.';}catch(err){$('save-status').textContent='Импорт отклонён: '+(err.message||'ошибка формата или геометрии');}finally{e.target.value='';}});
  $('model-width').value=model.frame.width;$('model-height').value=model.frame.height;render();

  // Серверная привязка эскиза к изделию проекта (сотрудник).
  const params=new URLSearchParams(location.search), projectId=params.get('project_id'), itemId=params.get('item_id');
  const serverButton=$('save-server');
  if(serverButton){
    if(!projectId||!itemId){serverButton.disabled=true;serverButton.title='Откройте изделие из раздела «Проекты».';serverButton.textContent='Сначала откройте изделие проекта';}
    else {
      serverButton.addEventListener('click',async()=>{
        const check=G.validate(model); if(!check.valid){setStatus('Нельзя сохранить: исправьте ошибки геометрии.');return;}
        serverButton.disabled=true; serverButton.textContent='Сохранение…';
        try{
          const csrfResponse=await fetch('/window-constructor/api/?action=csrf',{credentials:'same-origin',headers:{'Accept':'application/json'}});
          const csrfData=await csrfResponse.json(); if(!csrfResponse.ok||!csrfData.ok) throw new Error(csrfData.error?.message||'Войдите в панель управления.');
          const response=await fetch('/window-constructor/api/?action=revision',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':csrfData.csrf,'Accept':'application/json'},body:JSON.stringify({item_id:Number(itemId),configuration:model})});
          const result=await response.json(); if(!response.ok||!result.ok) throw new Error(result.error?.message||'Не удалось сохранить модель.');
          $('save-status').textContent=`Сохранено в проект. Версия изделия №${result.revision_no}.`;
        }catch(error){$('save-status').textContent=error.message||'Ошибка серверного сохранения.';}
        finally{serverButton.disabled=false;serverButton.textContent='Сохранить в проект';}
      });
      fetch(`/window-constructor/api/?action=item&id=${encodeURIComponent(itemId)}`,{credentials:'same-origin',headers:{'Accept':'application/json'}})
        .then(async r=>{const d=await r.json();if(!r.ok||!d.ok)throw new Error(d.error?.message||'Не удалось загрузить изделие.');return d;})
        .then(d=>{if(d.revision?.configuration){const next=G.normalize(d.revision.configuration),v=G.validate(next);if(!v.valid)throw new Error(v.errors.join(' '));model=next;undoStack=[];redoStack=[];selectedSection=null;selectedMullion=null;$('model-width').value=model.frame.width;$('model-height').value=model.frame.height;render();if(typeof renderHardwareOptions==='function')renderHardwareOptions();$('save-status').textContent=`Открыта серверная версия изделия №${d.revision.revision_no}.`;}else{$('save-status').textContent='Новое изделие: настройте геометрию и сохраните в проект.';}})
        .catch(e=>{$('save-status').textContent=e.message+' Проверьте вход сотрудника и миграцию.';});
    }
  }

  // Product catalogue binding: only live price_items returned by the employee API.
  const profileSelect=$('profile-system'),hardwareSelect=$('hardware-brand'),profileStatus=$('profile-status');
  const productParams=new URLSearchParams(location.search),projectIdForCatalog=productParams.get('project_id'),itemIdForCatalog=productParams.get('item_id');
  let editorCatalog=[],editorCsrf='',activeCatalogItem=null;
  async function loadEditorCatalog(){
    if(!profileSelect)return;
    if(!projectIdForCatalog||!itemIdForCatalog){profileSelect.innerHTML='<option value="">Откройте изделие из проекта</option>';profileSelect.disabled=true;hardwareSelect.disabled=true;return;}
    try{
      const [csrfR,catR,projR]=await Promise.all([
        fetch('/window-constructor/api/?action=csrf',{credentials:'same-origin',headers:{Accept:'application/json'}}),
        fetch('/window-constructor/api/?action=catalog',{credentials:'same-origin',headers:{Accept:'application/json'}}),
        fetch('/window-constructor/api/?action=project&id='+encodeURIComponent(projectIdForCatalog),{credentials:'same-origin',headers:{Accept:'application/json'}})
      ]);
      const [csrfD,catD,projD]=await Promise.all([csrfR.json(),catR.json(),projR.json()]);
      if(!csrfR.ok||!catR.ok||!projR.ok||!csrfD.ok||!catD.ok||!projD.ok)throw new Error('Войдите в панель сотрудника, чтобы выбрать профиль и фурнитуру.');
      editorCsrf=csrfD.csrf;editorCatalog=catD.items||[];
      const item=(projD.items||[]).find(x=>Number(x.id)===Number(itemIdForCatalog));if(!item)throw new Error('Изделие проекта не найдено.');
      const cats={pvc_window:['single','double','blind'],balcony_block:['balcony']};const allowed=cats[item.product_type]||[];
      const choices=editorCatalog.filter(x=>allowed.includes(x.category));
      if(!choices.length){profileSelect.innerHTML='<option value="">Нет подтверждённых позиций для этого типа изделия</option>';profileSelect.disabled=true;hardwareSelect.disabled=true;profileStatus.textContent='В текущем каталоге сайта нет подходящей профильной позиции. Новые бренды не добавляем.';return;}
      profileSelect.disabled=false;profileSelect.innerHTML='<option value="">Выберите профильную систему</option>'+choices.map(x=>`<option value="${String(x.id).replace(/[&<>"']/g,'')}">${x.name} · ${x.grade}</option>`).join('');
      const selected=item.catalog_selection;activeCatalogItem=selected?choices.find(x=>String(x.id)===String(selected.id))||null:null;
      if(activeCatalogItem)profileSelect.value=String(activeCatalogItem.id);
      renderHardwareOptions();profileStatus.textContent='Источник: действующий каталог price_items сайта. Выбор профиля сохраняется к изделию.';
    }catch(e){profileSelect.innerHTML='<option value="">Каталог недоступен</option>';profileSelect.disabled=true;hardwareSelect.disabled=true;profileStatus.textContent=e.message;}
  }
  function renderHardwareOptions(){
    if(!hardwareSelect)return;const brands=activeCatalogItem?Object.keys(activeCatalogItem.hardware_prices||{}):[];
    hardwareSelect.innerHTML=brands.length?brands.map(x=>`<option value="${x}">${x}</option>`).join(''):'<option value="">Нет доступных вариантов фурнитуры</option>';
    hardwareSelect.disabled=!brands.length;
    const saved=model.metadata.hardwareBrand;if(saved&&brands.includes(saved))hardwareSelect.value=saved;
  }
  profileSelect?.addEventListener('change',async()=>{
    const chosen=editorCatalog.find(x=>String(x.id)===profileSelect.value);if(!chosen)return;
    profileSelect.disabled=true;profileStatus.textContent='Сохраняю выбранную систему…';
    try{const r=await fetch('/window-constructor/api/?action=selection',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':editorCsrf,Accept:'application/json'},body:JSON.stringify({item_id:Number(itemIdForCatalog),catalog_item_id:String(chosen.id)})});const d=await r.json();if(!r.ok||!d.ok)throw new Error(d.error?.message||'Не удалось сохранить профиль.');activeCatalogItem=chosen;model.metadata.profileCatalogId=String(chosen.id);renderHardwareOptions();profileStatus.textContent='Профиль привязан к изделию. Сохраните чертёж, чтобы сохранить остальные параметры.';}
    catch(e){profileStatus.textContent=e.message;}finally{profileSelect.disabled=false;}
  });
  hardwareSelect?.addEventListener('change',()=>{model.metadata.hardwareBrand=hardwareSelect.value;profileStatus.textContent='Марка фурнитуры выбрана. Сохраните чертёж, чтобы закрепить её в версии изделия.';});
  loadEditorCatalog();

  // Configurable add-ons are stored with the item's drawing revision. Price remains unset until sourced.
  const addonTitles={sill:'Подоконник',flashing:'Отлив',mosquito:'Москитная сетка',slopes:'Откосы',extension:'Доборный профиль / расширитель',hardware:'Дополнительная фурнитура',ventilation:'Вентиляционный клапан',blinds:'Жалюзи / декоративная раскладка',service:'Работа / услуга'};
  $('addon-add')?.addEventListener('click',()=>{
    const kind=$('addon-kind').value,option=$('addon-option').value.trim(),width=Number($('addon-width').value)||null,height=Number($('addon-height').value)||null,quantity=Math.max(1,Math.min(100,Number($('addon-quantity').value)||1)),color=$('addon-color').value.trim();
    if(!option){$('addon-option').focus();setStatus('Укажите исполнение или описание дополнительной позиции.');return;}
    remember();if(!Array.isArray(model.metadata.addons))model.metadata.addons=[];model.metadata.addons.push({id:`addon-${Date.now()}-${model.metadata.addons.length+1}`,kind,title:addonTitles[kind]+' — '+option,option,width,height,quantity,color,price:null,priceStatus:'not_priced'});render();$('addon-option').value='';$('addon-width').value='';$('addon-height').value='';$('addon-quantity').value='1';$('addon-color').value='';setStatus('Комплектация добавлена к изделию. Цена не назначена.');
  });

  // Parametric 3D preview. Canvas is resized to its visible box and DPR;
  // the sash uses separate vertical-turn and bottom-hinge tilt transforms.
  const canvas=$('window-3d'),ctx=canvas?.getContext('2d'),threeStage=$('three-stage');
  let rotY=-0.48,rotX=-0.16,drag3d=null,openAngle=0,openMode='closed',canvasW=900,canvasH=560;
  function resize3dCanvas(){
    if(!canvas||!ctx)return;
    const rect=canvas.getBoundingClientRect(); if(rect.width<2||rect.height<2)return;
    const dpr=Math.min(2,window.devicePixelRatio||1),w=Math.max(1,Math.round(rect.width*dpr)),h=Math.max(1,Math.round(rect.height*dpr));
    if(canvas.width!==w||canvas.height!==h){canvas.width=w;canvas.height=h;}
    canvasW=rect.width;canvasH=rect.height;ctx.setTransform(dpr,0,0,dpr,0,0);
  }
  let cadAssemblyCache=null,cadAssemblyCacheModel=null;
  function draw3d(){
    if(!ctx||!canvas)return;
    resize3dCanvas();const W=canvasW,H=canvasH;if(W<2||H<2)return;
    ctx.clearRect(0,0,W,H);
    const bg=ctx.createLinearGradient(0,0,0,H);bg.addColorStop(0,'#fbfdfe');bg.addColorStop(1,'#e7edef');ctx.fillStyle=bg;ctx.fillRect(0,0,W,H);
    try{
      if(cadAssemblyCacheModel!==model){cadAssemblyCache=G.deriveCadAssembly(model);cadAssemblyCacheModel=model;}
      const assembly=cadAssemblyCache,fit=Math.min((W*.72)/model.frame.width,(H*.66)/model.frame.height),scale=fit;
      const ox=W/2,oy=H*.49,cy=Math.cos(rotY),sy=Math.sin(rotY),cx=Math.cos(rotX),sx=Math.sin(rotX);
      const project=p=>{
        const x=(p.x-model.frame.width/2)*scale,y=(p.y-model.frame.height/2)*scale,z=p.z*scale;
        const X=x*cy-z*sy,Z=x*sy+z*cy,Y=y*cx-Z*sx,D=y*sx+Z*cx;
        return {x:ox+X,y:oy+Y,d:D};
      };
      const colors={
        'frame-profile':[222,229,231],'sash-profile':[239,242,241],
        'reinforcement':[105,119,128],'glazing-bead':[181,193,196],
        'glazing-unit':[120,184,207],'glazing-gasket':[65,76,80],'bead-gasket':[57,68,72]
      };
      const light=[.34,-.42,.84],triangles=[];
      for(const part of assembly.parts){
        const color=colors[part.role]||[170,180,185],mesh=part.mesh;
        for(const face of mesh.faces){
          const a=mesh.vertices[face[0]],b=mesh.vertices[face[1]],c=mesh.vertices[face[2]];
          const pa=project(a),pb=project(b),pc=project(c);
          const ux=b.x-a.x,uy=b.y-a.y,uz=b.z-a.z,vx=c.x-a.x,vy=c.y-a.y,vz=c.z-a.z;
          let nx=uy*vz-uz*vy,ny=uz*vx-ux*vz,nz=ux*vy-uy*vx,nl=Math.hypot(nx,ny,nz)||1;
          const shade=.48+.52*Math.abs((nx*light[0]+ny*light[1]+nz*light[2])/nl);
          triangles.push({p:[pa,pb,pc],d:(pa.d+pb.d+pc.d)/3,color,shade,role:part.role});
        }
      }
      triangles.sort((a,b)=>a.d-b.d);
      for(const t of triangles){
        const [r,g,b]=t.color,alpha=t.role==='glazing-unit'?.38:1;
        ctx.beginPath();ctx.moveTo(t.p[0].x,t.p[0].y);ctx.lineTo(t.p[1].x,t.p[1].y);ctx.lineTo(t.p[2].x,t.p[2].y);ctx.closePath();
        ctx.fillStyle=`rgba(${Math.round(r*t.shade)},${Math.round(g*t.shade)},${Math.round(b*t.shade)},${alpha})`;ctx.fill();
      }
      ctx.fillStyle='#344b57';ctx.font='700 15px Arial';ctx.textAlign='center';
      ctx.fillText(`${fmt(model.frame.width)} × ${fmt(model.frame.height)} мм`,W/2,H-30);
      ctx.fillStyle='#60747d';ctx.font='11px Arial';
      ctx.fillText(`CAD mesh · ${assembly.totalMemberCount} профилей · ${assembly.totalPartCount} отдельных тел · ${Math.round(assembly.totalVolume/1000)} см³`,W/2,H-12);
      if($('three-build-status'))$('three-build-status').textContent='Закрытая CAD-сборка построена. Митровые торцы сформированы; кинематика створок не включена.';
    }catch(error){
      ctx.fillStyle='#9b3030';ctx.font='13px Arial';ctx.textAlign='center';ctx.fillText('Не удалось построить CAD-сборку',W/2,H/2-8);
      ctx.fillStyle='#6b5555';ctx.font='11px Arial';ctx.fillText(String(error.message||error).slice(0,140),W/2,H/2+14);
      if($('three-build-status'))$('three-build-status').textContent='Ошибка построения CAD-сборки: '+String(error.message||error);
    }
  }
  $('view-3d')?.addEventListener('click',()=>{threeStage.hidden=false;$('drawing-stage').hidden=true;$('view-3d').classList.add('active');$('view-2d').classList.remove('active');$('view-3d').setAttribute('aria-pressed','true');$('view-2d').setAttribute('aria-pressed','false');draw3d();});
  $('view-2d')?.addEventListener('click',()=>{threeStage.hidden=true;$('drawing-stage').hidden=false;$('view-2d').classList.add('active');$('view-3d').classList.remove('active');$('view-2d').setAttribute('aria-pressed','true');$('view-3d').setAttribute('aria-pressed','false');});
  ['three-open','three-mode'].forEach(id=>{const control=$(id);if(control){control.disabled=true;control.title='Кинематика будет реализована отдельным этапом после построения и проверки 3D-сборки.';}});
  if(typeof ResizeObserver!=='undefined'&&canvas){new ResizeObserver(()=>{if(threeStage&&!threeStage.hidden)draw3d();}).observe(canvas);}
  window.addEventListener('resize',()=>{if(threeStage&&!threeStage.hidden)draw3d();});
  $('three-export-obj')?.addEventListener('click',()=>{
    try{if(cadAssemblyCacheModel!==model){cadAssemblyCache=G.deriveCadAssembly(model);cadAssemblyCacheModel=model;}
      const blob=new Blob([G.exportCadAssemblyOBJ(cadAssemblyCache)],{type:'text/plain;charset=utf-8'}),url=URL.createObjectURL(blob),a=document.createElement('a');
      a.href=url;a.download='edarobota-window-cad-assembly.obj';document.body.append(a);a.click();a.remove();URL.revokeObjectURL(url);
      setStatus('CAD-сборка экспортирована в OBJ.');
    }catch(error){setStatus('Ошибка экспорта CAD-сборки: '+error.message);}
  });
  $('three-reset')?.addEventListener('click',()=>{rotY=-.48;rotX=-.16;openAngle=0;openMode='closed';if($('three-open'))$('three-open').value=0;if($('three-angle'))$('three-angle').value='0°';if($('three-mode'))$('three-mode').value='closed';draw3d();});
  canvas?.addEventListener('pointerdown',e=>{drag3d={x:e.clientX,y:e.clientY};canvas.setPointerCapture(e.pointerId);});
  canvas?.addEventListener('pointermove',e=>{if(!drag3d)return;rotY+=(e.clientX-drag3d.x)*.008;rotX+=(e.clientY-drag3d.y)*.008;drag3d={x:e.clientX,y:e.clientY};draw3d();});
  canvas?.addEventListener('pointerup',()=>drag3d=null);canvas?.addEventListener('pointercancel',()=>drag3d=null);
  const baseRender=render;render=function(){baseRender();if(threeStage&&!threeStage.hidden)draw3d();};

})();
