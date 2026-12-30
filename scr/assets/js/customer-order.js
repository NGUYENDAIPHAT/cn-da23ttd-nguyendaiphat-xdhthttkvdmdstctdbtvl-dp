(function () {
  const code = new URLSearchParams(window.location.search).get('code');
  if (!code) return;

  const labels = {
    packing: 'Đơn hàng đang được đóng gói',
    shipping: 'Đơn hàng đang được vận chuyển',
    delivering: 'Đơn hàng đang giao đến người nhận',
    delivered: 'Đơn hàng đã được giao thành công'
  };

  async function poll() {
    try {
      const response = await fetch('api/tracking.php?code=' + encodeURIComponent(code), { cache: 'no-store' });
      if (!response.ok) return;
      const data = await response.json();
      if (!data.success) return;
      const status = document.querySelector('[data-summary-status]');
      const updated = document.querySelector('[data-summary-updated]');
      if (status) status.textContent = data.label || labels[data.status];
      if (updated && data.updated_at) updated.textContent = data.updated_at;
    } catch (_) {}
  }

  poll();
  setInterval(poll, 10000);
})();
