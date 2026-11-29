// Three.js geçiş sahnesi: tek tam ekran dörtgen + tek fragment shader (ışıklı sis). Yalnızca dinamik import ile yüklenir.
// Yalnızca gereken sınıflar alınır (ağaç sallama); çizim döngüsü bant görünürken çalışır; kare süresi yükselirse çözünürlük düşer.
import { WebGLRenderer, Scene, OrthographicCamera, Mesh, PlaneGeometry, ShaderMaterial, Vector2, Vector3, Color } from 'three';

const VERT = /* glsl */ `
varying vec2 vUv;
void main() { vUv = uv; gl_Position = vec4(position.xy, 0.0, 1.0); }`;

const FRAG = /* glsl */ `
precision highp float;
varying vec2 vUv;
uniform float u_p; uniform float u_t; uniform float u_k; uniform vec2 u_res; uniform vec3 u_ink;
uniform vec3 u_low; uniform vec3 u_mid; uniform vec3 u_gold;
float hash(vec2 p) { return fract(sin(dot(p, vec2(127.1, 311.7))) * 43758.5453); }
float noise(vec2 p) {
  vec2 i = floor(p), f = fract(p); f = f * f * (3.0 - 2.0 * f);
  return mix(mix(hash(i), hash(i + vec2(1.0, 0.0)), f.x), mix(hash(i + vec2(0.0, 1.0)), hash(i + vec2(1.0, 1.0)), f.x), f.y);
}
float fbm(vec2 p) { float v = 0.0, a = 0.5; for (int i = 0; i < 5; i++) { v += a * noise(p); p = p * 2.02 + vec2(1.7, 9.2); a *= 0.5; } return v; }
void main() {
  float asp = u_res.x / u_res.y;
  vec2 q = vec2(vUv.x * asp, vUv.y);
  float t = u_t * 0.05;
  float n = fbm(q * 1.6 + vec2(t, -t * 0.6));
  float n2 = fbm(q * 3.4 - vec2(t * 0.8, t));
  float p = clamp(u_p, 0.0, 1.0);
  float dens = sin(3.14159 * p);                               // yoğunluk: ilerlemeyle artar, sonra söner
  float body = smoothstep(0.30, 0.86, n * 0.68 + n2 * 0.32 + (0.5 - abs(vUv.y - 0.5)) * 0.9);
  vec3 col = mix(u_low, u_mid, clamp(vUv.y * -1.0 + 1.0 + (n - 0.5) * 0.35, 0.0, 1.0));
  float band = exp(-pow((vUv.y - (1.0 - p)) * 4.2, 2.0)) * (0.35 + 0.65 * n2);  // yukarıdan aşağı süpüren ışık şeridi
  col = mix(col, u_ink, 0.22 * body);                 // mermer yeşili sis gövdesi: açık zeminde de görünür
  col = mix(col, u_gold, clamp(band * 0.55, 0.0, 0.7));
  float alpha = clamp((body * dens * 0.95 + band * 0.45 * dens) * u_k, 0.0, 0.95);
  float feather = smoothstep(0.0, 0.28, vUv.y) * smoothstep(0.0, 0.28, 1.0 - vUv.y);   // üst ve alt kenarlar yumuşak sönümlenir (sert çizgi yok)
  gl_FragColor = vec4(col, alpha * feather);
}`;

const cssColor = (name: string, fallback: string): Color => {
  const v = getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
  try { return new Color(v); } catch { return new Color(fallback); }
};
const asVec = (c: Color) => new Vector3(c.r, c.g, c.b);

export function mountCityTransition(host: HTMLElement, blog: HTMLElement | null, dprMax: number, calm = false): void {
  const canvas = host.querySelector('canvas');
  if (!canvas) { blog?.setAttribute('data-seen', ''); return; }
  const renderer = new WebGLRenderer({ canvas, alpha: true, antialias: false, powerPreference: 'low-power' });
  renderer.setClearColor(0x000000, 0);
  const scene = new Scene();
  const camera = new OrthographicCamera(-1, 1, 1, -1, 0, 1);
  const uniforms = {
    u_p: { value: 0 }, u_t: { value: 0 }, u_k: { value: 1 }, u_ink: { value: asVec(cssColor('--marble', '#1e3530')) }, u_res: { value: new Vector2(1, 1) },
    u_low: { value: asVec(cssColor('--surface-low', '#efe9de')) },
    u_mid: { value: asVec(cssColor('--surface', '#f6f2ea')) },
    u_gold: { value: asVec(cssColor('--gold', '#c9a24a')) },
  };
  const mat = new ShaderMaterial({ vertexShader: VERT, fragmentShader: FRAG, uniforms, transparent: true, depthTest: false, depthWrite: false });
  scene.add(new Mesh(new PlaneGeometry(2, 2), mat));

  // Blog başlangıçta gizlenir (yalnızca bant henüz görünür değilken); geçiş ilerleyince açılır
  const hideBlog = !!blog && blog.getBoundingClientRect().top > innerHeight;
  if (blog) { if (hideBlog) document.documentElement.classList.add('is-city-gl'); else blog.setAttribute('data-seen', ''); }

  let scale = Math.min(devicePixelRatio || 1, dprMax);
  const resize = () => {
    const r = host.getBoundingClientRect();
    renderer.setPixelRatio(scale);
    renderer.setSize(Math.max(1, r.width), Math.max(1, r.height), false);
    uniforms.u_res.value.set(r.width * scale, r.height * scale);
  };
  resize();
  const ro = new ResizeObserver(resize); ro.observe(host);

  let visible = false, raf = 0, last = performance.now(), slow = 0, frames = 0;
  const frame = (now: number) => {
    raf = requestAnimationFrame(frame);
    const dt = now - last; last = now;
    // Uyarlanır çözünürlük: ardışık 30 karenin çoğu 24 ms'den yavaşsa ölçek %15 düşer (alt sınır 0.6)
    frames++; if (dt > 24) slow++;
    if (frames === 30) { if (slow > 18 && scale > 0.6) { scale *= 0.85; resize(); } frames = 0; slow = 0; }
    const r = host.getBoundingClientRect();
    const p = Math.min(1, Math.max(0, (innerHeight - r.top) / (innerHeight + r.height)));
    uniforms.u_p.value = p; uniforms.u_t.value = calm ? 0 : now / 1000;
    uniforms.u_k.value = calm ? 0.55 : 1;
    if (blog && p > 0.45 && !blog.hasAttribute('data-seen')) blog.setAttribute('data-seen', '');
    renderer.render(scene, camera);
  };
  const io = new IntersectionObserver(([e]) => {
    visible = e.isIntersecting;
    if (visible && !raf) { last = performance.now(); raf = requestAnimationFrame(frame); }
    if (!visible && raf) { cancelAnimationFrame(raf); raf = 0; }
  }, { rootMargin: '80px 0px' });
  io.observe(host);

  const dispose = () => { cancelAnimationFrame(raf); io.disconnect(); ro.disconnect(); mat.dispose(); renderer.dispose(); };
  addEventListener('pagehide', dispose, { once: true });
  canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); host.hidden = true; blog?.setAttribute('data-seen', ''); dispose(); });
}
