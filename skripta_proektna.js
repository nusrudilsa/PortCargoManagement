       <script>
       // Global variables
        // Додади по иницијализација на мапата
        const map = L.map('map', {
            center: [41.5, 16.5],
            zoom: 6,
            minZoom: 3,
            maxZoom: 15,
            zoomControl: true
        }).setView([41.5, 16.5], 6);
        
        // Event Listeners за контроли
        document.getElementById('refreshMap').addEventListener('click', function() {
            loadShips();
            alert('Мапата е освежена!');
        });
        
        document.getElementById('fitBounds').addEventListener('click', function() {
            if (ships.length > 0) {
                const bounds = L.latLngBounds(
                    ships.map(ship => [ship.latitude, ship.longitude])
                );
                
                // Додади ги и пристаништата
                if (portMarkers.length > 0) {
                    portMarkers.forEach(marker => {
                        if (marker.getLatLng) {
                            bounds.extend(marker.getLatLng());
                        }
                    });
                }
                
                map.fitBounds(bounds, { 
                    padding: [50, 50],
                    maxZoom: 10
                });
            } else {
                alert('Нема бродови за приказ!');
            }
        });
        
        // Fullscreen функционалност
        document.getElementById('fullscreenBtn').addEventListener('click', function() {
            const mapContainer = document.querySelector('.map-container');
            const isFullscreen = mapContainer.classList.contains('fullscreen-mode');
            
            if (!isFullscreen) {
                // Влези во fullscreen
                mapContainer.classList.add('fullscreen-mode');
                this.innerHTML = '<i class="fas fa-compress"></i> Излези';
                
                // Сокриј ги другите елементи
                document.querySelectorAll('.sidebar, .form-container, .table-container, .footer').forEach(el => {
                    el.style.display = 'none';
                });
                
            } else {
                // Излези од fullscreen
                mapContainer.classList.remove('fullscreen-mode');
                this.innerHTML = '<i class="fas fa-expand-arrows-alt"></i> Цел екран';
                
                // Прикажи ги повторно сите елементи
                document.querySelectorAll('.sidebar, .form-container, .table-container, .footer').forEach(el => {
                    el.style.display = '';
                });
            }
            
            // Освежи ја мапата за новата големина
            setTimeout(() => {
                map.invalidateSize();
                if (!isFullscreen) {
                    // При приказ на цел екран, прикажи ги сите бродови
                    if (ships.length > 0) {
                        const bounds = L.latLngBounds(
                            ships.map(ship => [ship.latitude, ship.longitude])
                        );
                        map.fitBounds(bounds, { padding: [100, 100] });
                    }
                }
            }, 300);
        });
        
        // Zoom контроли
        document.getElementById('zoomInBtn').addEventListener('click', function() {
            map.zoomIn();
        });
        
        document.getElementById('zoomOutBtn').addEventListener('click', function() {
            map.zoomOut();
        });
        
        // Додади CSS за fullscreen режим
        const fullscreenStyle = document.createElement('style');
        fullscreenStyle.textContent = `
            .fullscreen-mode {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                width: 100vw !important;
                height: 100vh !important;
                z-index: 9999 !important;
                padding: 20px !important;
                background: white;
                border-radius: 0 !important;
                box-shadow: none !important;
            }
            
            .fullscreen-mode #map {
                height: calc(100vh - 180px) !important;
                border: 3px solid #3498db !important;
            }
            
            .fullscreen-mode .map-header {
                padding: 0 0 15px 0;
                border-bottom: 2px solid #3498db;
                margin-bottom: 15px;
            }
            
            .fullscreen-mode .map-stats {
                margin: 15px 0;
                background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                color: white;
            }
            
            .fullscreen-mode .stat-item {
                background: rgba(255, 255, 255, 0.1);
                color: white;
            }
            
            .fullscreen-mode .stat-item span,
            .fullscreen-mode .stat-item strong {
                color: white;
            }
            
            .fullscreen-mode .map-legend {
                background: rgba(52, 152, 219, 0.1);
                padding: 10px;
                border-radius: 6px;
                margin-top: 10px;
            }
            
            .legend-dot {
                width: 12px;
                height: 12px;
                border-radius: 50%;
                display: inline-block;
                margin-right: 8px;
                vertical-align: middle;
            }
            
            .port-dot { background: #3498db; }
            .ship-moving { background: #27ae60; }
            .ship-anchored { background: #e74c3c; }
            .ship-other-user { background: #9b59b6; }
            
            .map-stats {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 10px;
                padding: 15px;
                background: #f8f9fa;
                border-radius: 8px;
                margin: 15px 0;
            }
            
            .stat-item {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 10px;
                background: white;
                border-radius: 6px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            
            .stat-item i {
                font-size: 20px;
            }
            
            .stat-item span {
                font-size: 14px;
            }
            
            .stat-item strong {
                font-size: 16px;
                margin-left: 5px;
            }
        `;
        document.head.appendChild(fullscreenStyle);
        
        // ESC копче за излез од fullscreen
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const mapContainer = document.querySelector('.map-container');
                if (mapContainer.classList.contains('fullscreen-mode')) {
                    document.getElementById('fullscreenBtn').click();
                }
            }
        });
                const isAdmin = <?php echo $is_admin ? 'true' : 'false'; ?>;
                const currentUserId = <?php echo $user['id']; ?>;
                let ships = [];
                let shipMarkers = {};
                let portMarkers = [];
        
                // Initialize the map
                function initializeMap() {
                    // Add OpenStreetMap tiles
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                    }).addTo(map);
        
                    // Load ports and ships
                    loadPorts();
                    loadShips();
                }
        
                // Load ports from database
                function loadPorts() {
                    fetch('api/get_ports.php')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Clear existing port markers
                                portMarkers.forEach(marker => map.removeLayer(marker));
                                portMarkers = [];
                                
                                data.ports.forEach(port => {
                                    const marker = L.marker([port.latitude, port.longitude], {
                                        icon: L.divIcon({
                                            html: `<div class="port-marker">
                                                     <i class="fas fa-anchor"></i>
                                                     <span>${port.port_name}</span>
                                                   </div>`,
                                            className: 'port-marker-container',
                                            iconSize: [40, 40]
                                        })
                                    }).addTo(map);
                                    
                                    marker.bindPopup(`
                                        <div class="port-popup">
                                            <h4><i class="fas fa-anchor"></i> ${port.port_name}</h4>
                                            <p><strong>Локација:</strong> ${port.city}, ${port.country}</p>
                                            <p><strong>Капацитет:</strong> ${port.capacity} бродови</p>
                                            <p><strong>Статус:</strong> <span class="port-status-${port.status}">${port.status === 'active' ? 'Активен' : 'Во одржување'}</span></p>
                                            ${port.current_ships ? `<p><strong>Тековни бродови:</strong> ${port.current_ships}</p>` : ''}
                                        </div>
                                    `);
                                    
                                    portMarkers.push(marker);
                                });
                            }
                        })
                        .catch(error => {
                            console.error('Error loading ports:', error);
                            // Add fallback ports
                            addFallbackPorts();
                        });
                }
        
                // Load ships from database
                function loadShips() {
                    fetch('api/get_ships.php?admin=' + (isAdmin ? '1' : '0'))
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                ships = data.ships;
                                
                                // Clear existing ship markers
                                Object.values(shipMarkers).forEach(marker => map.removeLayer(marker));
                                shipMarkers = {};
                                
                                // Add ships to map
                                ships.forEach(ship => addShipToMap(ship));
                                
                                // Fit map bounds to show all ships
                                if (ships.length > 0) {
                                    fitMapToShips();
                                }
                            }
                        })
                        .catch(error => {
                            console.error('Error loading ships:', error);
                        });
                }
        
                // Add ship to map with different colors for admin view
                function addShipToMap(ship) {
                    let color, iconClass;
                    
                    if (isAdmin && ship.user_id != currentUserId) {
                        // Ship belongs to another user (admin view)
                        color = '#9b59b6';
                        iconClass = 'other-user';
                    } else if (ship.status === 'moving' || ship.status === 'approaching') {
                        // Moving ship
                        color = '#27ae60';
                        iconClass = 'moving';
                    } else {
                        // Anchored ship
                        color = '#e74c3c';
                        iconClass = 'anchored';
                    }
                    
                    const marker = L.marker([ship.latitude, ship.longitude], {
                        icon: L.divIcon({
                            html: `<div class="ship-marker ${iconClass}" style="background:${color};">
                                     <i class="fas fa-ship"></i>
                                   </div>`,
                            className: 'ship-marker-container',
                            iconSize: [35, 35]
                        })
                    }).addTo(map);
        
                    // Create popup content
                    let popupContent = `
                        <div class="ship-popup">
                            <h4><i class="fas fa-ship"></i> ${ship.ship_name}</h4>
                            <p><strong>ID:</strong> ${ship.id}</p>
                            <p><strong>Од:</strong> ${ship.from_port}</p>
                            <p><strong>До:</strong> ${ship.to_port}</p>
                            <p><strong>Тежина:</strong> ${parseInt(ship.cargo_weight).toLocaleString()} kg</p>
                            <p><strong>Тип:</strong> ${ship.cargo_type}</p>
                            <p><strong>Статус:</strong> <span class="ship-status">${getStatusText(ship.status)}</span></p>
                            <p><strong>Напредок:</strong> ${Math.round(ship.progress * 100)}%</p>
                    `;
                    
                    if (isAdmin && ship.owner_name) {
                        popupContent += `<p><strong>Сопственик:</strong> ${ship.owner_name}</p>`;
                    }
                    
                    popupContent += `
                            <div class="popup-actions">
                                <button onclick="focusOnShip(${ship.id})" class="btn-popup">
                                    <i class="fas fa-crosshairs"></i> Фокусирај
                                </button>
                                <button onclick="viewShipDetails(${ship.id})" class="btn-popup">
                                    <i class="fas fa-info-circle"></i> Детали
                                </button>
                            </div>
                        </div>
                    `;
        
                    marker.bindPopup(popupContent);
                    shipMarkers[ship.id] = marker;
                }
        
                // Fit map to show all ships
                function fitMapToShips() {
                    if (ships.length === 0) return;
                    
                    const bounds = L.latLngBounds(
                        ships.map(ship => [ship.latitude, ship.longitude])
                    );
                    
                    // Also include port markers if available
                    portMarkers.forEach(marker => {
                        bounds.extend(marker.getLatLng());
                    });
                    
                    map.fitBounds(bounds, { padding: [50, 50] });
                }
        
                // Form submission handler
                document.getElementById('shipForm').addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const formData = new FormData(this);
                    formData.append('action', 'add_ship');
                    
                    if (isAdmin) {
                        const assignUser = document.getElementById('assignUser').value;
                        formData.append('assign_user', assignUser);
                    }
                    
                    // Show loading
                    const submitBtn = this.querySelector('button[type="submit"]');
                    const originalText = submitBtn.innerHTML;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Зачувување...';
                    submitBtn.disabled = true;
        
                    fetch('save_ship.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Бродот е успешно додаден!');
                            location.reload();
                        } else {
                            alert('Грешка: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Грешка при комуникација со серверот');
                    })
                    .finally(() => {
                        submitBtn.innerHTML = originalText;
                        submitBtn.disabled = false;
                    });
                });
        
                // Helper functions
                function getStatusText(status) {
                    const statusMap = {
                        'moving': 'Во движење',
                        'approaching': 'Приближување',
                        'anchored': 'Впристаниште'
                    };
                    return statusMap[status] || status;
                }
        
                function viewShip(shipId) {
                    window.open('ship_details.php?id=' + shipId, '_blank');
                }
        
                function editShip(shipId) {
                    const ship = ships.find(s => s.id === shipId);
                    if (ship && (isAdmin || ship.user_id == currentUserId)) {
                        // Populate form
                        document.getElementById('shipName').value = ship.ship_name;
                        document.getElementById('fromPort').value = ship.from_port;
                        document.getElementById('toPort').value = ship.to_port;
                        document.getElementById('cargoWeight').value = ship.cargo_weight;
                        document.getElementById('cargoType').value = ship.cargo_type;
                        
                        if (isAdmin && document.getElementById('assignUser')) {
                            document.getElementById('assignUser').value = ship.user_id;
                        }
                        
                        // Scroll to form
                        document.getElementById('shipForm').scrollIntoView({ behavior: 'smooth' });
                        
                        alert('Бродот е подготвен за измена. Пополнете ги промените и кликнете Зачувај.');
                    } else {
                        alert('Немате дозвола да го менувате овој брод.');
                    }
                }
        
                function deleteShip(shipId) {
                    const ship = ships.find(s => s.id === shipId);
                    if (!ship) return;
                    
                    if (!isAdmin && ship.user_id != currentUserId) {
                        alert('Немате дозвола да го избришете овој брод.');
                        return;
                    }
                    
                    if (confirm('Дали сте сигурни дека сакате да го избришете бродот "' + ship.ship_name + '"?')) {
                        fetch('save_ship.php', {
                            method: 'POST',
                            body: new URLSearchParams({
                                'action': 'delete_ship',
                                'ship_id': shipId
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert('Бродот е успешно избришан.');
                                location.reload();
                            } else {
                                alert('Грешка: ' + data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Грешка при комуникација со серверот');
                        });
                    }
                }
        
                function focusOnShip(shipId) {
                    const ship = ships.find(s => s.id === shipId);
                    if (ship && shipMarkers[shipId]) {
                        map.setView([ship.latitude, ship.longitude], 10);
                        shipMarkers[shipId].openPopup();
                    }
                }
        
                function viewShipDetails(shipId) {
                    window.open('ship_details.php?id=' + shipId, '_blank');
                }
        
                // Map controls
                document.getElementById('refreshMap').addEventListener('click', () => {
                    loadPorts();
                    loadShips();
                    alert('Мапата е освежена');
                });
        
                document.getElementById('fitBounds').addEventListener('click', fitMapToShips);
        
                // Table controls
                document.getElementById('refreshTable').addEventListener('click', () => {
                    loadShips();
                    alert('Табелата е освежена');
                });
        
                // Search functionality
                document.getElementById('searchShips').addEventListener('input', function(e) {
                    const searchTerm = e.target.value.toLowerCase();
                    const rows = document.querySelectorAll('#shipsTableBody tr');
                    
                    rows.forEach(row => {
                        if (!row.classList.contains('no-ships')) {
                            const text = row.textContent.toLowerCase();
                            row.style.display = text.includes(searchTerm) ? '' : 'none';
                        }
                    });
                });
        
                // Admin functions
                function toggleAllShips() {
                    // Toggle visibility of other users' ships
                    const otherShips = document.querySelectorAll('.other-user-ship');
                    const isVisible = otherShips[0]?.style.display !== 'none';
                    
                    otherShips.forEach(row => {
                        row.style.display = isVisible ? 'none' : '';
                    });
                    
                    alert(isVisible ? 'Прикажани се само вашите бродови' : 'Прикажани се сите бродови');
                }
        
                function refreshAllData() {
                    loadPorts();
                    loadShips();
                    alert('Сите податоци се освежени');
                }
        
                // Update current time
                function updateCurrentTime() {
                    const now = new Date();
                    const timeString = now.toLocaleTimeString('mk-MK', {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                    const dateString = now.toLocaleDateString('mk-MK', {
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric'
                    });
                    document.getElementById('currentTime').textContent = dateString + ' ' + timeString;
                }
        
                // Fallback ports
                function addFallbackPorts() {
                    const ports = {
                        "Бари": [41.1253, 16.8660],
                        "Драч": [41.3167, 19.4500],
                        "Сплит": [43.5081, 16.4402],
                        "Дубровник": [42.6403, 18.1083],
                        "Крф": [39.6243, 19.9217]
                    };
        
                    Object.entries(ports).forEach(([name, coords]) => {
                        const marker = L.marker(coords).addTo(map);
                        marker.bindPopup(`<b>${name}</b><br>Пристаниште за карго`);
                        portMarkers.push(marker);
                    });
                }
        
                // Initialize everything
                document.addEventListener('DOMContentLoaded', function() {
                    initializeMap();
                    updateCurrentTime();
                    setInterval(updateCurrentTime, 60000); // Update every minute
                });
</script>