(function () {
  const root = document.querySelector('[data-track-order]');
  if (!root) return;

  const code = root.dataset.orderCode;
  const statusLabels = {
    packing: 'Đang đóng gói',
    shipping: 'Đang vận chuyển',
    delivered: 'Đã nhận được hàng'
  };
  const statusMessages = {
    packing: 'Đơn hàng của bạn đang được đóng gói và chuẩn bị giao đến địa chỉ nhận hàng.',
    shipping: 'Đơn hàng của bạn đang trên đường vận chuyển đến địa chỉ nhận hàng.',
    delivered: 'Đơn hàng đã được giao thành công. Cảm ơn bạn đã mua hàng!'
  };
  const statusIndex = { packing: 0, shipping: 1, delivered: 2 };

  function renderTracking(data) {
    const index = statusIndex[data.status] ?? 0;
    document.querySelector('[data-tracking-status]').textContent = data.label || statusLabels[data.status];
    document.querySelector('[data-tracking-message]').textContent = data.message || statusMessages[data.status];
    if (data.updated_at) document.querySelector('[data-tracking-updated]').textContent = data.updated_at;

    document.querySelectorAll('.tracking-step').forEach((step) => {
      const stepIndex = statusIndex[step.dataset.stepKey];
      step.classList.toggle('is-complete', stepIndex < index);
      step.classList.toggle('is-active', stepIndex === index);
      const dot = step.querySelector('.tracking-step-dot');
      dot.textContent = stepIndex < index ? '✓' : String(stepIndex + 1);
    });

    const history = document.querySelector('[data-tracking-history]');
    if (history && Array.isArray(data.history)) {
      history.innerHTML = data.history.map((item) =>
        '<div><strong>' + escapeHtml(item.label) + '</strong><small>' + escapeHtml(item.created_at) + '</small></div>'
      ).join('');
    }
  }

  function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
  }

  async function poll() {
    try {
      const response = await fetch('api/tracking.php?code=' + encodeURIComponent(code), { cache: 'no-store' });
      if (!response.ok) return;
      const data = await response.json();
      if (data.success) renderTracking(data);
    } catch (_) {}
  }

  if (code) {
    poll();
    setInterval(poll, 10000);
  }

  const mapElement = document.getElementById('deliveryMap');
  if (mapElement && window.L) {
    const map = L.map(mapElement).setView([10.25369, 105.9722], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 19
    }).addTo(map);
    L.marker([10.25369, 105.9722]).addTo(map).bindPopup('Cửa hàng đặc sản Vĩnh Long');

    const address = mapElement.dataset.address;
    fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(address), {
      headers: { 'Accept-Language': 'vi' }
    }).then((response) => response.json()).then((results) => {
      if (!results.length) return;
      const destination = [parseFloat(results[0].lat), parseFloat(results[0].lon)];
      L.marker(destination).addTo(map).bindPopup('Địa chỉ nhận hàng');
      const route = [
        [10.25369, 105.9722],
        destination
      ];
      L.polyline(route, { color: '#2f7137', weight: 4, dashArray: '8 8' }).addTo(map);
      map.fitBounds([route[0], route[1]], { padding: [35, 35] });
    }).catch(() => {});
  }
})();
