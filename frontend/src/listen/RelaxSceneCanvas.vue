<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import * as THREE from 'three'

const props = defineProps<{theme:'sunset'|'rain'|'forest'; label:string}>()
const host = ref<HTMLElement>(), failed = ref(false)
let renderer:THREE.WebGLRenderer|undefined
let disposeScene:()=>void = ()=>{}
onMounted(()=>{
  if (!host.value) return
  const container = host.value
  const night = props.theme==='rain', forest = props.theme==='forest'
  const scene = new THREE.Scene()
  const sky = night?0x132537:forest?0xb9d8ce:0xe5b6a1
  scene.background = new THREE.Color(sky)
  scene.fog = new THREE.Fog(sky,20,43)
  const camera = new THREE.PerspectiveCamera(38,1,.1,70)
  camera.position.set(10,6.2,13)
  camera.lookAt(0,1,0)
  const geometries = new Set<THREE.BufferGeometry>(), materials = new Set<THREE.Material>()
  function geometry<T extends THREE.BufferGeometry>(g:T):T {geometries.add(g);return g}
  function material(color:number,roughness=.9) {
    const m = new THREE.MeshStandardMaterial({color,roughness,flatShading:true})
    materials.add(m);return m
  }
  function mesh(g:THREE.BufferGeometry,m:THREE.Material,x=0,y=0,z=0,parent:THREE.Object3D=scene) {
    const obj = new THREE.Mesh(g,m);obj.position.set(x,y,z);parent.add(obj);return obj
  }
  const green = material(night?0x183c39:0x366c55), bank = material(0x4b6154)
  const bark = material(0x665148), leaves = material(night?0x16423f:0x27644d)
  const wood = material(0x946749), cream = material(night?0xb8a17c:0xf2dab2)
  const roof = material(night?0x65444a:0xb66b51), dark = material(0x4d4541)
  const glow = new THREE.MeshBasicMaterial({color:night?0xffc269:0xffedb5});materials.add(glow)
  scene.add(new THREE.HemisphereLight(night?0x93adc1:0xffead2,0x294a44,night?.9:2.3))
  const sun = new THREE.DirectionalLight(night?0xb9d8ff:0xffd1a0,night?1.1:2.8)
  sun.position.set(-5,10,7);scene.add(sun)
  const waterGeo = geometry(new THREE.PlaneGeometry(65,65,38,38))
  const water = mesh(waterGeo,material(night?0x193e50:forest?0x5c9e9d:0x759c9b,.4),0,-.16,0)
  water.rotation.x=-Math.PI/2
  const basePositions = Float32Array.from(waterGeo.attributes.position.array)
  mesh(geometry(new THREE.CylinderGeometry(3.8,4.15,.32,64)),bank,0,-.04,0)
  mesh(geometry(new THREE.CircleGeometry(3.8,64)),green,0,.13,0).rotation.x=-Math.PI/2
  const cabin = new THREE.Group();cabin.position.set(-.35,.15,-.6);scene.add(cabin)
  mesh(geometry(new THREE.BoxGeometry(2.4,1.7,2)),cream,0,.85,0,cabin)
  // A triangular prism gives the cabin a real gable roof.
  const roofShape = new THREE.Shape()
  roofShape.moveTo(-1.5,0);roofShape.lineTo(0,1.05);roofShape.lineTo(1.5,0);roofShape.closePath()
  const roofGeo = geometry(new THREE.ExtrudeGeometry(roofShape,{depth:2.5,bevelEnabled:false}))
  mesh(roofGeo,roof,0,1.7,-1.25,cabin)
  mesh(geometry(new THREE.BoxGeometry(.48,1.1,.05)),wood,-.55,.55,1.03,cabin)
  const windowFrame = geometry(new THREE.BoxGeometry(.68,.62,.07))
  const windowGlass = geometry(new THREE.BoxGeometry(.51,.45,.08))
  mesh(windowFrame,wood,.56,.95,1.04,cabin)
  mesh(windowGlass,glow,.56,.95,1.08,cabin)
  mesh(geometry(new THREE.BoxGeometry(.035,.47,.09)),wood,.56,.95,1.1,cabin)
  mesh(geometry(new THREE.BoxGeometry(.54,.035,.09)),wood,.56,.95,1.1,cabin)
  const sideWindow = mesh(windowFrame,wood,1.22,.95,0,cabin);sideWindow.rotation.y=Math.PI/2
  const sideGlass = mesh(windowGlass,glow,1.26,.95,0,cabin);sideGlass.rotation.y=Math.PI/2
  mesh(geometry(new THREE.BoxGeometry(.35,.8,.35)),dark,.7,2.35,-.6,cabin)
  if (night) {const lamp=new THREE.PointLight(0xffa44a,4,5);lamp.position.set(.3,1,1.5);cabin.add(lamp)}
  const trunkGeo=geometry(new THREE.CylinderGeometry(.08,.14,1,6))
  const crownGeo=geometry(new THREE.ConeGeometry(.65,1.5,7))
  const treeSpots=[[-2.6,-1.4],[-2.3,.1],[-2.8,1.3],[2,-1.8],[2.8,-.2],[1.6,-2.7],[-.6,-2.9]]
  treeSpots.forEach(([x,z],i)=>{
    const size=.9+(i%3)*.18
    mesh(trunkGeo,bark,x,.6,z).scale.setScalar(size)
    const lower=mesh(crownGeo,leaves,x,1.5*size,z);lower.scale.setScalar(size)
    mesh(crownGeo,leaves,x,2.05*size,z).scale.setScalar(size*.72)
  })
  const plankGeo=geometry(new THREE.BoxGeometry(1.05,.10,.23))
  for(let i=0;i<12;i++) mesh(plankGeo,wood,.25,.07,2.1+i*.25)
  const postGeo=geometry(new THREE.CylinderGeometry(.055,.055,.7,7))
  for(const x of [-.23,.73]) for(const z of [3.1,4.65]) mesh(postGeo,wood,x,-.1,z)
  const rockGeo=geometry(new THREE.DodecahedronGeometry(.32,0)),rockMat=material(0x8b9890)
  for(let i=0;i<9;i++){const a=i*2.399;const r=mesh(rockGeo,rockMat,Math.cos(a)*3.4,.15,Math.sin(a)*3.4);r.scale.set(1,.6+(i%3)*.2,.8)}
  const hillGeo=geometry(new THREE.ConeGeometry(8,8,5))
  const hillMat=material(night?0x253e49:forest?0x71978b:0x969d91)
  for(let i=0;i<4;i++) mesh(hillGeo,hillMat,-15+i*10,2,-16-(i%2)*4).scale.set(1.4,.6+(i%3)*.2,.8)
  const orbMat=new THREE.MeshBasicMaterial({color:night?0xfff1cc:0xffd392});materials.add(orbMat)
  mesh(geometry(new THREE.SphereGeometry(night?.6:1.05,18,12)),orbMat,-6,8,-13)
  const count = night?160:45
  const particleGeo=geometry(new THREE.BufferGeometry())
  const positions=new Float32Array(count*3)
  for(let i=0;i<count;i++) {
    positions[i*3]=Math.sin(i*12.9898)*10
    positions[i*3+1]=night?(i%23)/23*11:1+((i*17)%41)/41*3.8
    positions[i*3+2]=Math.cos(i*7.233)*8
  }
  particleGeo.setAttribute('position',new THREE.BufferAttribute(positions,3))
  const particleMat=new THREE.PointsMaterial({color:night?0xc5dfeb:0xffecc0,size:night?.055:.07,transparent:true,opacity:night?.6:.7,depthWrite:false})
  materials.add(particleMat);scene.add(new THREE.Points(particleGeo,particleMat))
  const smokeGeo=geometry(new THREE.SphereGeometry(.12,7,6))
  const smokeMat=new THREE.MeshBasicMaterial({color:night?0x8b9ea6:0xf0ddce,transparent:true,opacity:.28,depthWrite:false})
  materials.add(smokeMat)
  const smoke=Array.from({length:5},()=>mesh(smokeGeo,smokeMat,.35,3,-1.2))
  try {
    renderer = new THREE.WebGLRenderer({antialias:true,alpha:false,powerPreference:'low-power'})
    renderer.setPixelRatio(Math.min(window.devicePixelRatio||1,1.5))
    renderer.outputColorSpace=THREE.SRGBColorSpace
    renderer.toneMapping=THREE.ACESFilmicToneMapping
    renderer.toneMappingExposure=night?1.1:1.2
    renderer.domElement.setAttribute('aria-hidden','true')
    container.appendChild(renderer.domElement)
  } catch {
    failed.value=true
    geometries.forEach(g=>g.dispose());materials.forEach(m=>m.dispose())
    return
  }
  let frame=0,last=0,time=0,visible=true,dragging=false,startX=0,startAngle=0,angle=.63
  const reduced=window.matchMedia('(prefers-reduced-motion: reduce)')
  function render() {
    if (!renderer) return
    camera.position.set(Math.sin(angle)*16,6.2,Math.cos(angle)*16);camera.lookAt(0,1,0)
    renderer.render(scene,camera)
  }
  function tick(now:number) {
    frame=0
    if (document.hidden||!visible||reduced.matches||failed.value) return
    if (now-last>=1000/24) {
      time+=Math.min((now-last)/1000,.07);last=now
      const a=waterGeo.attributes.position
      for(let i=0;i<a.count;i++) a.setZ(i,Math.sin(basePositions[i*3]*.8+time*.8)*.035+Math.cos(basePositions[i*3+1]*.65+time*.6)*.025)
      a.needsUpdate=true
      for(let i=0;i<count;i++) {
        const y=i*3+1
        positions[y]=night?(positions[y]-.055<0?10:positions[y]-.055):1.2+((i*17)%41)/41*3+Math.sin(time*.45+i)*.22
      }
      particleGeo.attributes.position.needsUpdate=true
      smoke.forEach((p,i)=>{const h=(time*.15+i/5)%1;p.position.set(.35+Math.sin(h*3)*.16,2.95+h*1.4,-1.2);p.scale.setScalar(.6+h*1.3)})
      render()
    }
    frame=requestAnimationFrame(tick)
  }
  function visibility() {
    cancelAnimationFrame(frame);frame=0
    if (!document.hidden&&visible&&!failed.value) {render();if(!reduced.matches){last=performance.now();frame=requestAnimationFrame(tick)}}
  }
  function resize() {
    if (!renderer) return
    const rect=container.getBoundingClientRect()
    if (!rect.width||!rect.height) return
    renderer.setSize(rect.width,rect.height,false);camera.aspect=rect.width/rect.height;camera.updateProjectionMatrix();render()
  }
  function down(e:PointerEvent) {if(e.isPrimary){dragging=true;startX=e.clientX;startAngle=angle;container.setPointerCapture(e.pointerId)}}
  function move(e:PointerEvent) {if(dragging){angle=Math.max(-.2,Math.min(1.4,startAngle-(e.clientX-startX)*.006));render()}}
  function up() {dragging=false}
  function key(e:KeyboardEvent) {
    if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();angle=Math.max(-.2,Math.min(1.4,angle+(e.key==='ArrowLeft'?-.08:.08)));render()}
  }
  function lost(e:Event) {e.preventDefault();failed.value=true;cancelAnimationFrame(frame)}
  const resizeObserver=new ResizeObserver(resize);resizeObserver.observe(container)
  const intersection=new IntersectionObserver(([entry])=>{visible=entry.isIntersecting;visibility()},{threshold:.05});intersection.observe(container)
  document.addEventListener('visibilitychange',visibility)
  reduced.addEventListener('change',visibility)
  container.addEventListener('pointerdown',down);container.addEventListener('pointermove',move)
  container.addEventListener('pointerup',up);container.addEventListener('pointercancel',up);container.addEventListener('keydown',key)
  renderer.domElement.addEventListener('webglcontextlost',lost)
  resize();visibility()
  disposeScene=()=>{
    cancelAnimationFrame(frame);resizeObserver.disconnect();intersection.disconnect()
    document.removeEventListener('visibilitychange',visibility);reduced.removeEventListener('change',visibility)
    container.removeEventListener('pointerdown',down);container.removeEventListener('pointermove',move)
    container.removeEventListener('pointerup',up);container.removeEventListener('pointercancel',up);container.removeEventListener('keydown',key)
    renderer?.domElement.removeEventListener('webglcontextlost',lost)
    geometries.forEach(g=>g.dispose());materials.forEach(m=>m.dispose());scene.clear()
    renderer?.dispose();renderer?.forceContextLoss();renderer?.domElement.remove();renderer=undefined
  }
})
onBeforeUnmount(()=>disposeScene())
</script>
<template>
  <div ref="host" class="scene-canvas" role="img" :aria-label="label+' · Vuốt ngang hoặc dùng phím mũi tên để đổi góc nhìn'" tabindex="0">
    <span v-if="failed" class="scene-fallback">🌲 {{ label }}<small>Thiết bị chưa mở được cảnh 3D. Bạn vẫn nghe âm thanh bình thường.</small></span>
    <span v-else class="scene-label">{{ label }}</span>
  </div>
</template>
<style scoped>
.scene-canvas { height:240px; width:100%; position:relative; overflow:hidden; border-radius:12px; background:linear-gradient(#c29d97,#547d72); touch-action:pan-y; cursor:grab; outline-offset:3px }
.scene-canvas:active {cursor:grabbing}
.scene-canvas :deep(canvas) {width:100%;height:100%;display:block}
.scene-label { position:absolute; left:12px; bottom:10px; color:#fff5df; text-shadow:0 1px 4px #162b30; pointer-events:none; font-size:12px; letter-spacing:.02em }
.scene-fallback { position:absolute; inset:0; display:grid; align-content:center; gap:8px; padding:24px; text-align:center; color:white }
.scene-fallback small {font-size:12px}
@media(max-width:599px){.scene-canvas{height:205px}}
</style>
