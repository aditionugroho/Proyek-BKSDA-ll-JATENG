export const RUNNING_TEXT_DEFAULT = {
  text: "Selamat datang di e-Office SKSDA SKW II Pemalang. Segera selesaikan tugas dengan deadline hari ini. Rapat koordinasi seksi pukul 13:00 di Ruang Rapat Lt. 2.",
  speed: 30,
  enabled: true,
  audience: ["pegawai"],
  updatedAt: null
};
export async function readRunningTextConfig() {
  const r = await window.EOfficeAPI.getAdminPengumuman();
  if (r.status !== true || !r.data) throw new Error("Pengumuman tidak tersedia.");
  return r.data;
}
let pending = false, last = null, timer = null;
export async function initRunningText(role) {
  const bar = document.getElementById("running-text-bar");
  const track = document.getElementById("running-text-track");
  if (!bar || !track || pending) return;
  pending = true;
  try {
    const r = await window.EOfficeAPI.getPengumuman();
    if (r.status !== true || !r.data) throw new Error("Pengumuman tidak tersedia.");
    const c = r.data;
    if (!c.enabled || !c.audience.includes(role)) { bar.style.display="none"; track.textContent=""; last=null; return; }
    const key = JSON.stringify([c.text,c.speed]);
    bar.style.display="";
    if (last === key) return;
    last=key;
    track.textContent=c.text;
    track.style.setProperty("--marquee-speed",c.speed+"s");
    track.classList.remove("is-static");
    track.style.animation="none";
    requestAnimationFrame(()=>{
      track.style.animation = "";
    });
  } catch { bar.style.display="none"; track.textContent=""; last=null; }
  finally { pending=false; }
}
export function listenRunningText(role) {
  if (timer !== null) return;
  timer=setInterval(()=>{ if (!document.hidden) initRunningText(role); },30000);
  document.addEventListener("visibilitychange",()=>{ if (!document.hidden) initRunningText(role); });
}
