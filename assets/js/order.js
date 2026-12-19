const f = document.querySelector('#checkout'), el = f.elements, money = n => 'UGX ' + n.toLocaleString('en');
const rest = JSON.parse(f.dataset.rest), bands = JSON.parse(f.dataset.bands);
let cart = [], map, pin;
try { cart = JSON.parse(el.cart.value || '[]'); } catch { }
function draw() {
  document.querySelector('#cart').replaceChildren(...cart.map((l, i) => {
    const li = document.createElement('li'), b = document.createElement('button');
    li.textContent = `${l.q} × ${l.label}: ${money(l.q * l.unit)} `;
    b.type = 'button'; b.textContent = 'Remove'; b.onclick = () => { cart.splice(i, 1); draw(); };
    li.append(b); return li;
  }));
  let total = cart.reduce((s, l) => s + l.q * l.unit, 0), note = '';
  const delivery = el['type'].value === 'delivery';
  document.querySelector('#delivery').hidden = !delivery;
  if (delivery && el.lat.value && map) {
    const km = Math.round(13 * map.distance(rest, [+el.lat.value, +el.lng.value]) / 1000) / 10, band = bands.find(b => km <= b[0]);
    if (band) { total += band[1]; note = ` including delivery ${money(band[1])}`; } else note = '. Too far for delivery, choose pickup';
  }
  document.querySelector('#total').textContent = cart.length ? `Total ${money(total)}${note}` : 'No food added yet.';
  el.cart.value = JSON.stringify(cart);
}
function put(lat, lng) {
  pin ? pin.setLatLng([lat, lng]) : pin = L.marker([lat, lng]).addTo(map);
  el.lat.value = lat.toFixed(6); el.lng.value = lng.toFixed(6); draw();
}
if (window.L) {
  map = L.map('map').setView(rest, 13);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap contributors' }).addTo(map);
  map.on('click', e => put(e.latlng.lat, e.latlng.lng));
  if (el.lat.value) put(+el.lat.value, +el.lng.value);
}
document.querySelector('#gps').onclick = () => navigator.geolocation.getCurrentPosition(
  p => { if (!map) return; put(p.coords.latitude, p.coords.longitude); map.setView(pin.getLatLng(), 15); },
  () => alert('We could not get your location. Tap the map instead.'));
document.querySelectorAll('[data-dish]').forEach(box => box.querySelector('button').onclick = () => {
  const chosen = [...box.querySelectorAll('option:checked, input:checked')];
  const names = chosen.map(c => c.dataset.name).join(', ');
  cart.push({
    d: +box.dataset.dish, o: chosen.map(c => +c.value),
    q: Math.max(1, Math.min(20, Math.floor(+box.querySelector('.qty').value) || 1)),
    unit: chosen.reduce((s, c) => s + +c.dataset.price, +box.dataset.price),
    label: box.dataset.name + (names ? ` (${names})` : '')
  });
  draw();
});
el['type'].onchange = () => { draw(); map?.invalidateSize(); };
draw();
