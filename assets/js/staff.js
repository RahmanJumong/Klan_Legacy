const w = document.body.dataset.watch; let last = null, ac = null;
function beep() { if (!ac) return; const o = ac.createOscillator(); o.connect(ac.destination); o.frequency.value = 880; o.start(); o.stop(ac.currentTime + .5); }
const count = () => fetch('count.php').then(r => r.json());
if (w) {
  const b = document.createElement('button'); b.className = 'btn line'; b.textContent = 'Turn on alert sound';
  b.onclick = () => { ac = new AudioContext(); beep(); b.remove(); }; document.querySelector('main').prepend(b);
  count().then(j => last = j[w]).catch(() => { });
  setInterval(async () => {
    try {
      const n = (await count())[w];
      if (last !== null && n !== last) {
        if (n > last) beep();
        const d = new DOMParser().parseFromString(await (await fetch(location.href)).text(), 'text/html');
        document.querySelector('#live').replaceWith(d.querySelector('#live'));
      }
      last = n;
    } catch { }
  }, 15000);
}
