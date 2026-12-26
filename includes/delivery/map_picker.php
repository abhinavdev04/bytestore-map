<?php
/** Checkout map. Expects $picked (array with lat and lng) or null. */
?>
<div class="form-group">
    <label>Delivery Point (click the map)</label>
    <link rel="stylesheet" href="../assets/vendor/leaflet/leaflet.css">
    <div id="delivery-map" style="height:320px; border-radius:8px;"></div>
    <small id="delivery-map-message" class="text-muted">Click your exact delivery spot. Kathmandu Valley only.</small>
    <input type="hidden" name="delivery_lat" id="delivery_lat" value="<?php echo e((string)($picked['lat'] ?? '')); ?>">
    <input type="hidden" name="delivery_lng" id="delivery_lng" value="<?php echo e((string)($picked['lng'] ?? '')); ?>">
</div>
<script src="../assets/vendor/leaflet/leaflet.js"></script>
<script>
(function () {
    var latInput = document.getElementById('delivery_lat');
    var lngInput = document.getElementById('delivery_lng');
    var message = document.getElementById('delivery-map-message');
    var form = latInput.form;
    if (typeof L === 'undefined') { message.textContent = 'The map could not load.'; return; }

    var b = <?php echo json_encode(VALLEY_BOUNDS); ?>;
    var valley = L.latLngBounds([b.south, b.west], [b.north, b.east]);
    var map = L.map('delivery-map', { maxBounds: valley.pad(0.1), minZoom: 11 }).setView([27.7, 85.32], 12);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    var marker = null;
    function choose(point) {
        if (!valley.contains(point)) { message.textContent = 'That point is outside the Kathmandu Valley.'; return; }
        latInput.value = point.lat.toFixed(7);
        lngInput.value = point.lng.toFixed(7);
        if (marker) { marker.setLatLng(point); } else { marker = L.marker(point).addTo(map); }
        message.textContent = 'Delivery point selected.';
    }

    window.chooseDeliveryPoint = function (lat, lng) {
        var point = L.latLng(lat, lng);
        choose(point);
        map.setView(point, 15);
    };

    map.on('click', function (event) { choose(event.latlng); });
    if (latInput.value && lngInput.value) {
        var saved = L.latLng(+latInput.value, +lngInput.value);
        choose(saved);
        map.setView(saved, 15);
    }
    form.addEventListener('submit', function (event) {
        if (!latInput.value) {
            event.preventDefault();
            message.textContent = 'Please pick your delivery point on the map first.';
            document.getElementById('delivery-map').scrollIntoView({ block: 'center' });
        }
    });
})();
</script>
