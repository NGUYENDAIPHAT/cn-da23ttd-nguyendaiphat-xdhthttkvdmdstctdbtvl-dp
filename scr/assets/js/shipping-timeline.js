(function () {
  const root = document.querySelector('[data-track-order]');
  if (!root) return;

  const code = root.dataset.orderCode;
  const mapElement = document.getElementById('deliveryMap');
  const statusLabels = {
    new: 'Chờ xác nhận',
    confirmed: 'Đã xác nhận',
    processing: 'Đang đóng gói',
    shipping: 'Đang vận chuyển',
    delivering: 'Đang giao đến người nhận',
    completed: 'Đã giao',
    cancelled: 'Đã hủy'
  };
  const origin = [Number(root.dataset.shopLat), Number(root.dataset.shopLng)];
  const state = {
    status: mapElement ? mapElement.dataset.orderStatus : 'new',
    progress: 0,
    startedAt: NaN,
    eta: NaN,
    route: [],
    routeKey: '',
    routeLoading: false,
    routeGeneration: 0,
    map: null,
    traveledLine: null,
    remainingLine: null,
    startMarker: null,
    destinationMarker: null,
    vehicleMarker: null,
    resizeObserver: null,
    destination: null,
    lastAnimationFrame: 0,
    lastLineProgress: -1
  };

  function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = value ?? '';
    return div.innerHTML;
  }

  function splitTimelineTime(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(String(value ?? ''));
    if (!match) return null;
    return {
      dateTime: match[1] + '-' + match[2] + '-' + match[3] + 'T' + match[4] + ':' + match[5],
      date: match[3] + '/' + match[2] + '/' + match[1],
      time: match[4] + ':' + match[5]
    };
  }

  function renderProgressSteps(items) {
    const list = document.querySelector('[data-progress-steps]');
    if (!list || !Array.isArray(items)) return;
    list.innerHTML = items.map((item) => {
      const stateName = ['complete', 'current', 'pending'].includes(item.state) ? item.state : 'pending';
      const icon = stateName === 'complete' ? 'fa-check' : item.icon;
      const current = stateName === 'current' ? ' aria-current="step"' : '';
      return '<div class="shipping-progress-step is-' + stateName + '" data-progress-step data-step-key="' +
        escapeHtml(item.key) + '"' + current + '>' +
        '<span class="shipping-progress-step-icon"><i class="fa-solid ' + escapeHtml(icon) + '"></i></span>' +
        '<strong>' + escapeHtml(item.label) + '</strong></div>';
    }).join('');
  }

  function renderTimeline(items) {
    const list = document.querySelector('[data-timeline-list]');
    if (!list || !Array.isArray(items)) return;
    list.innerHTML = items.map((item) => {
      const stateName = ['complete', 'current', 'pending'].includes(item.state) ? item.state : 'pending';
      const icon = stateName === 'complete' ? 'fa-check' :
        (stateName === 'current' ? item.icon : 'fa-circle');
      const stateText = stateName === 'complete' ? 'Đã hoàn thành' :
        (stateName === 'current' ? 'Đang thực hiện' : '');
      const time = splitTimelineTime(item.time);
      const timeColumn = time
        ? '<time class="timeline-time" datetime="' + escapeHtml(time.dateTime) + '">' +
          '<span>' + escapeHtml(time.date) + '</span><span>' + escapeHtml(time.time) + '</span></time>'
        : '<span class="timeline-time timeline-time-empty">Chưa ghi nhận</span>';
      return '<article class="tracking-step is-' + stateName + '">' +
        timeColumn +
        '<span class="timeline-marker-column"><span class="timeline-dot"><i class="fa-solid ' + escapeHtml(icon) + '"></i></span></span>' +
        '<div class="timeline-event"><strong>' + escapeHtml(item.label) + '</strong>' +
        (stateText ? '<span class="timeline-step-state">' + stateText + '</span>' : '') +
        (item.location ? '<span>' + escapeHtml(item.location) + '</span>' : '') +
        '</div></article>';
    }).join('');
  }

  function renderMilestones(data) {
    const values = data.milestones || {};
    const labels = {
      ordered: ['ordered_at', 'Chưa có thời gian đặt hàng'],
      confirmed: ['confirmed_at', 'Chưa xác nhận đơn hàng'],
      shipping: ['shipping_started_at', 'Chưa bàn giao cho đơn vị vận chuyển'],
      estimated: ['estimated_delivery_at', 'Sẽ được xác định khi bắt đầu vận chuyển'],
      delivered: ['delivered_at', 'Chưa giao hàng thành công']
    };
    Object.keys(labels).forEach((key) => {
      const element = document.querySelector('[data-milestone="' + key + '"]');
      if (!element) return;
      const timestamp = values[labels[key][0]];
      const formatted = timestamp ? splitTimelineTime(timestamp) : null;
      element.textContent = formatted
        ? formatted.date + ' ' + formatted.time
        : labels[key][1];
    });
  }

  function progressNow() {
    if (state.status === 'completed') return 100;
    if (state.status === 'cancelled') return Math.max(0, Math.min(100, state.progress));
    if (state.status === 'delivering') return 85;
    if (state.status !== 'shipping') return 0;
    if (!Number.isFinite(state.startedAt) || !Number.isFinite(state.eta) || state.eta <= state.startedAt) {
      return Math.max(20, Math.min(80, state.progress || 20));
    }
    const ratio = Math.max(0, Math.min(1, (Date.now() - state.startedAt) / (state.eta - state.startedAt)));
    return Math.max(20, Math.min(80, 20 + ratio * 60));
  }

  function formatEta(timestamp) {
    if (state.status === 'completed') return 'Đơn hàng đã được giao thành công.';
    if (state.status === 'cancelled') return 'Đơn hàng đã bị hủy.';
    if (!Number.isFinite(timestamp)) return 'Thời gian dự kiến chưa được xác định.';
    const remaining = timestamp - Date.now();
    if (remaining <= 0) return 'Thời gian dự kiến đã qua; đơn vị vận chuyển đang cập nhật.';
    if (state.status === 'delivering') return 'Dự kiến giao hôm nay.';
    const days = Math.ceil(remaining / 86400000);
    if (state.status === 'new') return 'Thời gian giao hàng sẽ được xác định sau khi xác nhận.';
    if (state.status === 'confirmed') return 'Đơn hàng đang chờ đóng gói.';
    if (state.status === 'processing') return 'Dự kiến giao trong khoảng ' + days + ' ngày.';
    return days < 1 ? 'Dự kiến giao trong hôm nay.' : 'Còn khoảng ' + days + ' ngày.';
  }

  function renderDelivery(data) {
    state.status = data.order_status || data.status || state.status;
    state.progress = Number(data.progress) || 0;
    state.startedAt = data.shipping_started_at ? Date.parse(data.shipping_started_at) : NaN;
    state.eta = data.estimated_delivery_at ? Date.parse(data.estimated_delivery_at) : NaN;

    const status = document.querySelector('[data-delivery-status]');
    const message = document.querySelector('[data-delivery-message]');
    const location = document.querySelector('[data-delivery-location]');
    const eta = document.querySelector('[data-delivery-eta]');
    const statusCard = document.querySelector('.tracking-current-status');
    const cancelledNote = document.querySelector('[data-cancelled-note]');
    if (status) status.textContent = statusLabels[state.status] || state.status;
    if (message) message.textContent = data.message || '';
    if (location) location.textContent = data.latest_location || 'Chưa có thông tin vị trí mô phỏng.';
    if (eta) eta.textContent = formatEta(state.eta);
    if (statusCard) {
      statusCard.className = 'tracking-current-status status-' + state.status;
      const heading = statusCard.querySelector('strong');
      const note = statusCard.querySelector('p');
      if (heading) {
        const icon = state.status === 'cancelled' ? 'fa-circle-xmark' :
          (['confirmed', 'completed'].includes(state.status) ? 'fa-circle-check' : 'fa-truck-fast');
        heading.innerHTML = '<i class="fa-solid ' + icon + '"></i> ' + escapeHtml(statusLabels[state.status] || state.status);
      }
      if (note) note.textContent = state.status === 'cancelled'
        ? 'Đơn hàng đã bị hủy. Hành trình mô phỏng đã dừng.'
        : (state.status === 'new' ? 'Đơn hàng đang chờ cửa hàng xác nhận.' : '');
    }
    if (cancelledNote) cancelledNote.hidden = state.status !== 'cancelled';
    renderProgressSteps(data.progress_steps);
    renderTimeline(data.timeline);
    renderMilestones(data);
    const invoiceLink = document.querySelector('[data-invoice-link]');
    if (invoiceLink && data.invoice_url) {
      invoiceLink.href = data.invoice_url;
      invoiceLink.hidden = false;
    }

    const destination = data.destination &&
      Number.isFinite(data.destination.lat) && Number.isFinite(data.destination.lng)
      ? [data.destination.lat, data.destination.lng]
      : null;
    setDestination(destination, data.route);
    updateProgressUi();
    updateVehiclePosition();
  }

  function updateProgressUi() {
    const progress = Math.round(progressNow());
    const label = document.querySelector('[data-delivery-progress]');
    const bar = document.querySelector('[data-progress-bar]');
    const container = document.querySelector('.shipping-progress');
    const progressCaption = document.querySelector('[data-progress-caption]');
    if (label) label.textContent = progress + '%';
    if (progressCaption) progressCaption.textContent = state.status === 'cancelled'
      ? 'Tiến độ dừng tại'
      : 'Tiến độ giao hàng';
    if (bar) bar.style.width = progress + '%';
    if (container) container.setAttribute('aria-valuenow', String(progress));
    updateRouteProgress(progress);
  }

  function addDestinationNotice() {
    if (mapElement.querySelector('.delivery-map-notice')) return;
    const notice = document.createElement('div');
    notice.className = 'delivery-map-notice';
    notice.textContent = 'Chưa có tọa độ địa chỉ nhận. Quản trị viên cần bổ sung tọa độ để hiển thị tuyến đường.';
    mapElement.appendChild(notice);
  }

  function routeSegments(progress) {
    if (state.route.length < 2) return { travelled: [], remaining: [] };
    const distances = [];
    let total = 0;
    for (let index = 1; index < state.route.length; index += 1) {
      const previous = state.route[index - 1];
      const current = state.route[index];
      const lat = (current[0] - previous[0]) * 111320;
      const lng = (current[1] - previous[1]) * 111320 * Math.cos(previous[0] * Math.PI / 180);
      const distance = Math.sqrt((lat * lat) + (lng * lng));
      distances.push(distance);
      total += distance;
    }
    const targetDistance = total * Math.max(0, Math.min(100, progress)) / 100;
    let travelledDistance = 0;
    const travelled = [state.route[0]];
    const remaining = [];
    let splitDone = false;
    for (let index = 0; index < distances.length; index += 1) {
      const from = state.route[index];
      const to = state.route[index + 1];
      const segmentLength = distances[index];
      if (!splitDone && travelledDistance + segmentLength >= targetDistance) {
        const fraction = segmentLength === 0 ? 0 : (targetDistance - travelledDistance) / segmentLength;
        const split = [
          from[0] + (to[0] - from[0]) * fraction,
          from[1] + (to[1] - from[1]) * fraction
        ];
        if (progress > 0) travelled.push(split);
        remaining.push(split);
        remaining.push(to);
        splitDone = true;
      } else if (splitDone) {
        remaining.push(to);
      } else {
        travelled.push(to);
        travelledDistance += segmentLength;
      }
    }
    if (!splitDone) {
      return { travelled: state.route.slice(), remaining: [] };
    }
    return { travelled, remaining };
  }

  function updateRouteProgress(progress) {
    if (!state.route.length || !state.traveledLine || !state.remainingLine) return;
    if (Math.abs(progress - state.lastLineProgress) < 0.5) return;
    state.lastLineProgress = progress;
    const segments = routeSegments(progress);
    state.traveledLine.setLatLngs(segments.travelled);
    state.remainingLine.setLatLngs(segments.remaining);
  }

  function updateVehiclePosition() {
    if (!state.route.length || !state.map) return;
    if (!['shipping', 'delivering', 'completed', 'cancelled'].includes(state.status)
      || (state.status === 'cancelled' && progressNow() <= 0)) {
      if (state.vehicleMarker) state.map.removeLayer(state.vehicleMarker);
      state.vehicleMarker = null;
      const simulatedLocation = document.querySelector('[data-simulated-coordinates]');
      if (simulatedLocation) {
        simulatedLocation.hidden = true;
        simulatedLocation.textContent = '';
      }
      return;
    }
    if (!state.vehicleMarker) {
      state.vehicleMarker = L.marker(state.route[0], {
        icon: L.divIcon({
          className: 'delivery-vehicle-icon',
          html: '<i class="fa-solid fa-truck-fast" aria-hidden="true"></i>',
          iconSize: [38, 38],
          iconAnchor: [19, 19]
        }),
        zIndexOffset: 700
      }).addTo(state.map).bindPopup('Vị trí xe được mô phỏng theo tiến độ của đơn hàng');
    }
    const target = routePointAt(progressNow());
    state.vehicleMarker.setLatLng(target);
    const simulatedLocation = document.querySelector('[data-simulated-coordinates]');
    if (simulatedLocation) {
      simulatedLocation.hidden = false;
      simulatedLocation.textContent = state.status === 'completed'
        ? 'Xe đã dừng tại điểm nhận hàng.'
        : (state.status === 'cancelled'
          ? 'Vị trí xe mô phỏng đã dừng.'
          : 'Vị trí xe mô phỏng: ' + target[0].toFixed(4) + ', ' + target[1].toFixed(4));
    }
  }

  function routePointAt(progress) {
    const segment = routeSegments(progress);
    if (!segment.remaining.length) return state.route[state.route.length - 1];
    return segment.remaining[0];
  }

  function drawRoute(destination, route) {
    if (state.traveledLine) state.map.removeLayer(state.traveledLine);
    if (state.remainingLine) state.map.removeLayer(state.remainingLine);
    if (state.vehicleMarker) {
      state.map.removeLayer(state.vehicleMarker);
      state.vehicleMarker = null;
    }
    state.route = route.points;
    state.traveledLine = L.polyline([], { color: '#198754', weight: 6, opacity: 0.95 }).addTo(state.map);
    state.remainingLine = L.polyline([], {
      color: '#9eaaa2',
      weight: 5,
      opacity: 0.9,
      dashArray: route.type === 'simulated' ? '7 7' : null
    }).addTo(state.map);
    if (state.destinationMarker) state.map.removeLayer(state.destinationMarker);
    state.destinationMarker = L.marker(destination, {
      icon: L.divIcon({
        className: 'delivery-endpoint-icon delivery-recipient-icon',
        html: '<i class="fa-solid fa-house-user" aria-hidden="true"></i>',
        iconSize: [34, 34],
        iconAnchor: [17, 30]
      })
    }).addTo(state.map).bindPopup('Điểm nhận hàng');
    state.lastLineProgress = -1;
    updateRouteProgress(progressNow());
    state.map.fitBounds(L.latLngBounds(route.points), { padding: [35, 35] });
    invalidateMap();
    updateVehiclePosition();
  }

  function simulatedRoute(destination) {
    const points = [];
    for (let index = 0; index <= 24; index += 1) {
      const fraction = index / 24;
      points.push([
        origin[0] + (destination[0] - origin[0]) * fraction,
        origin[1] + (destination[1] - origin[1]) * fraction
      ]);
    }
    return { type: 'simulated', points };
  }

  async function fetchRoadRoute(destination) {
    const coordinates = origin[1] + ',' + origin[0] + ';' + destination[1] + ',' + destination[0];
    const url = 'https://router.project-osrm.org/route/v1/driving/' + coordinates +
      '?overview=full&geometries=geojson';
    const response = await fetch(url);
    if (!response.ok) throw new Error('Dịch vụ định tuyến không phản hồi.');
    const result = await response.json();
    if (!result.routes || !result.routes.length) throw new Error('Không tìm thấy tuyến đường giao thông.');
    return {
      type: 'road',
      points: result.routes[0].geometry.coordinates.map((point) => [point[1], point[0]])
    };
  }

  async function persistRoute(route) {
    const form = new URLSearchParams({
      csrf: root.dataset.csrf,
      code,
      route: JSON.stringify(route)
    });
    const response = await fetch('api/tracking.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
      body: form.toString(),
      cache: 'no-store'
    });
    if (!response.ok) throw new Error('Không lưu được tuyến mô phỏng vào đơn hàng.');
    const result = await response.json();
    if (!result.success || !result.route) throw new Error(result.message || 'Không thể lưu tuyến giao hàng.');
    return result.route;
  }

  async function setDestination(destination, savedRoute) {
    if (!mapElement || !state.map) return;
    if (!destination) {
      state.routeGeneration += 1;
      state.routeLoading = false;
      [state.destinationMarker, state.traveledLine, state.remainingLine, state.vehicleMarker]
        .filter(Boolean).forEach((layer) => state.map.removeLayer(layer));
      state.destinationMarker = null;
      state.traveledLine = null;
      state.remainingLine = null;
      state.vehicleMarker = null;
      state.destination = null;
      state.route = [];
      state.routeKey = '';
      addDestinationNotice();
      state.map.setView(origin, 12);
      invalidateMap();
      return;
    }
    const key = destination[0].toFixed(7) + ',' + destination[1].toFixed(7);
    state.destination = destination;
    const notice = mapElement.querySelector('.delivery-map-notice');
    if (notice) notice.remove();

    if (key === state.routeKey && (state.route.length || state.routeLoading)) return;
    state.routeKey = key;
    state.routeGeneration += 1;
    const generation = state.routeGeneration;
    state.routeLoading = true;
    try {
      let route = savedRoute && Array.isArray(savedRoute.points) ? savedRoute : null;
      if (!route) {
        try {
          route = await fetchRoadRoute(destination);
        } catch (error) {
          console.warn(error);
          route = simulatedRoute(destination);
        }
        try {
          route = await persistRoute(route);
        } catch (error) {
          console.error(error);
          if (route.type === 'road') {
            route = simulatedRoute(destination);
            try {
              route = await persistRoute(route);
            } catch (saveError) {
              console.error(saveError);
            }
          }
        }
      }
      if (generation !== state.routeGeneration || !route || !Array.isArray(route.points)) return;
      state.routeLoading = false;
      drawRoute(destination, route);
      const routeNote = mapElement.querySelector('.delivery-map-route-note');
      if (route.type === 'simulated') {
        const note = routeNote || document.createElement('div');
        note.className = 'delivery-map-route-note';
        note.textContent = 'Tuyến mô phỏng xác định theo tọa độ hai đầu; không đại diện cho đường giao thông thực tế.';
        if (!routeNote) mapElement.appendChild(note);
      } else if (routeNote) {
        routeNote.remove();
      }
    } catch (error) {
      state.routeLoading = false;
      console.error(error);
      addDestinationNotice();
    }
  }

  function invalidateMap() {
    if (!state.map || !mapElement.clientWidth || !mapElement.clientHeight) return;
    window.setTimeout(() => {
      if (mapElement.clientWidth && mapElement.clientHeight) {
        state.map.invalidateSize({ pan: false, debounceMoveend: true });
      }
    }, 120);
  }

  function initializeMap() {
    if (!mapElement || state.map) return;
    if (!window.L) {
      mapElement.textContent = 'Không tải được thư viện bản đồ. Vui lòng tải lại trang sau.';
      return;
    }
    const mapBounds = mapElement.getBoundingClientRect();
    if (!mapBounds.width || !mapBounds.height) {
      window.setTimeout(initializeMap, 100);
      return;
    }
    state.map = L.map(mapElement, { zoomControl: true }).setView(origin, 12);
    const tileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 19
    }).addTo(state.map);
    tileLayer.on('tileerror', () => {
      if (mapElement.querySelector('.delivery-map-tile-notice')) return;
      const notice = document.createElement('div');
      notice.className = 'delivery-map-route-note delivery-map-tile-notice';
      notice.textContent = 'Không tải được một số ô bản đồ nền; tuyến hành trình vẫn được giữ nguyên.';
      mapElement.appendChild(notice);
    });
    state.startMarker = L.marker(origin, {
      icon: L.divIcon({
        className: 'delivery-endpoint-icon delivery-store-icon',
        html: '<i class="fa-solid fa-store" aria-hidden="true"></i>',
        iconSize: [34, 34],
        iconAnchor: [17, 30]
      })
    }).addTo(state.map).bindPopup(escapeHtml(root.dataset.shopName || 'Điểm xuất phát giao hàng'));
    const fitButton = document.querySelector('[data-fit-route]');
    const vehicleButton = document.querySelector('[data-view-vehicle]');
    if (fitButton) {
      fitButton.addEventListener('click', () => {
        if (state.route.length) state.map.fitBounds(L.latLngBounds(state.route), { padding: [35, 35] });
        else state.map.setView(origin, 13);
        invalidateMap();
      });
    }
    if (vehicleButton) {
      vehicleButton.addEventListener('click', () => {
        const marker = state.vehicleMarker || state.startMarker;
        state.map.setView(marker.getLatLng(), Math.max(state.map.getZoom(), 14), { animate: true });
        if (state.vehicleMarker) state.vehicleMarker.openPopup();
        invalidateMap();
      });
    }
    window.addEventListener('resize', invalidateMap);
    if (window.ResizeObserver) {
      state.resizeObserver = new ResizeObserver(invalidateMap);
      state.resizeObserver.observe(mapElement);
    }
    const lat = Number(mapElement.dataset.destinationLat);
    const lng = Number(mapElement.dataset.destinationLng);
    if (Number.isFinite(lat) && Number.isFinite(lng) && mapElement.dataset.destinationLat !== '') {
      setDestination([lat, lng], null);
    } else {
      addDestinationNotice();
    }
    invalidateMap();
  }

  async function poll() {
    if (!code) return;
    try {
      const response = await fetch('api/tracking.php?code=' + encodeURIComponent(code), { cache: 'no-store' });
      if (!response.ok) throw new Error('Không tải được trạng thái theo dõi (' + response.status + ').');
      const data = await response.json();
      if (!data.success) throw new Error(data.message || 'Không thể cập nhật đơn hàng.');
      renderDelivery(data);
    } catch (error) {
      const message = document.querySelector('[data-delivery-message]');
      if (message && !message.textContent) message.textContent = 'Chưa thể cập nhật trạng thái mới nhất. Vui lòng thử lại sau.';
      console.error(error);
    }
  }

  function animateVehicle(timestamp) {
    if (timestamp - state.lastAnimationFrame >= 33) {
      state.lastAnimationFrame = timestamp;
      updateVehiclePosition();
    }
    window.requestAnimationFrame(animateVehicle);
  }

  const copyButton = document.querySelector('[data-copy-tracking]');
  if (copyButton) {
    copyButton.addEventListener('click', async () => {
      const codeElement = document.querySelector('[data-tracking-code]');
      const feedback = document.querySelector('[data-copy-feedback]');
      const codeValue = codeElement ? codeElement.textContent.trim() : '';
      if (!codeValue) return;

      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(codeValue);
        } else {
          const field = document.createElement('textarea');
          field.value = codeValue;
          field.setAttribute('readonly', '');
          field.style.position = 'fixed';
          field.style.opacity = '0';
          document.body.appendChild(field);
          let copied = false;
          try {
            field.select();
            copied = document.execCommand('copy');
          } finally {
            field.remove();
          }
          if (!copied) throw new Error('Clipboard copy was rejected.');
        }
        if (feedback) feedback.textContent = 'Đã sao chép mã vận đơn.';
      } catch (error) {
        if (feedback) feedback.textContent = 'Không thể sao chép. Vui lòng sao chép mã thủ công.';
        console.error(error);
      }
    });
  }

  initializeMap();
  poll();
  window.setInterval(poll, 10000);
  window.setInterval(updateProgressUi, 1000);
  window.requestAnimationFrame(animateVehicle);
})();
