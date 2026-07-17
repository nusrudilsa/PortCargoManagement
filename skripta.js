<script>
    // Глобални променливи
    const map = L.map('map', {
        center: [41.5, 16.5],
        zoom: 6,
        minZoom: 3,
        maxZoom: 15,
        zoomControl: false
    }).setView([41.5, 16.5], 6);
    
    const isAdmin = <?php echo $is_admin ? 'true' : 'false'; ?>;
    const currentUserId = <?php echo $user['id']; ?>;
    let ships = [];
    let shipMarkers = {};
    let portMarkers = [];
    let shipRoutes = {};
    let showAllRoutes = false;
    let movementIntervals = {};

    // Координати на пристаништа
    const portCoordinates = {
        'Бари': { lat: 41.1253, lng: 16.8660, city: "Бари", country: "Италија", capacity: 50 },
        'Драч': { lat: 41.3167, lng: 19.4500, city: "Драч", country: "Албанија", capacity: 30 },
        'Сплит': { lat: 43.5081, lng: 16.4402, city: "Сплит", country: "Хрватска", capacity: 40 },
        'Дубровник': { lat: 42.6403, lng: 18.1083, city: "Дубровник", country: "Хрватска", capacity: 25 },
        'Крф': { lat: 39.6243, lng: 19.9217, city: "Крф", country: "Грција", capacity: 35 }
    };

    // Иницијализирај ја мапата
    function initializeMap() {
        // Додади OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Додади custom zoom контроли
        L.control.zoom({
            position: 'topright'
        }).addTo(map);

        // Вчитување на податоци
        loadPorts();
        loadShips();
        
        // Ажурирај го бројачот на пристаништа
        document.getElementById('portsCount').textContent = Object.keys(portCoordinates).length;
    }

    // Вчитување на пристаништа
    function loadPorts() {
        // Исчисти ги старите маркери
        portMarkers.forEach(marker => {
            if (map.hasLayer(marker)) {
                map.removeLayer(marker);
            }
        });
        portMarkers = [];
        
        // Додади ги пристаништата од portCoordinates
        Object.entries(portCoordinates).forEach(([name, data]) => {
            const marker = L.marker([data.lat, data.lng], {
                icon: L.divIcon({
                    html: `<div class="port-marker">
                             <i class="fas fa-anchor"></i>
                           </div>`,
                    className: 'port-marker-container',
                    iconSize: [40, 40]
                })
            }).addTo(map);
            
            marker.bindPopup(`
                <div class="port-popup">
                    <h4><i class="fas fa-anchor"></i> ${name}</h4>
                    <p><strong>Локација:</strong> ${data.city}, ${data.country}</p>
                    <p><strong>Капацитет:</strong> ${data.capacity} бродови</p>
                    <p><strong>Статус:</strong> <span class="port-status-active">Активен</span></p>
                </div>
            `);
            
            portMarkers.push(marker);
        });
    }

    // Вчитување на бродови
    function loadShips() {
        console.log('Вчитување на бродови...');
        
        // Прво пробај со API
        fetch('api/get_ships.php?admin=' + (isAdmin ? '1' : '0'))
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    console.log('API успешно вчита бродови:', data.ships);
                    // Конвертирај го progress во број
                    ships = data.ships.map(ship => ({
                        ...ship,
                        progress: parseFloat(ship.progress) || 0
                    }));
                    displayShips();
                } else {
                    console.error('Error loading ships from API:', data.message);
                    usePHPData();
                }
            })
            .catch(error => {
                console.error('Error loading ships from API:', error);
                usePHPData();
            });
    }

    // Користи PHP податоци
    function usePHPData() {
        console.log('Користам PHP податоци за бродовите');
        
        // Користи ги податоците од PHP session
        ships = <?php echo json_encode($user_ships); ?>;
        console.log('PHP бродови:', ships);
        
        // Конвертирај го progress во број
        ships = ships.map(ship => ({
            ...ship,
            progress: parseFloat(ship.progress) || 0
        }));
        
        displayShips();
    }

    // Прикажи ги бродовите
    function displayShips() {
        // Исчисти ги старите маркери, рути и интервали
        Object.values(shipMarkers).forEach(marker => {
            if (map.hasLayer(marker)) {
                map.removeLayer(marker);
            }
        });
        shipMarkers = {};
        
        Object.values(shipRoutes).forEach(route => {
            if (map.hasLayer(route)) {
                map.removeLayer(route);
            }
        });
        shipRoutes = {};
        
        // Исчисти ги интервалите за движење
        Object.values(movementIntervals).forEach(interval => {
            clearInterval(interval);
        });
        movementIntervals = {};
        
        // Додади ги бродовите на мапата
        ships.forEach(ship => {
            addShipToMap(ship);
        });
        
        // Ажурирај статистики
        updateMapStats();
        
        // Прикажи ги сите бродови на мапата
        if (ships.length > 0) {
            setTimeout(fitMapToShips, 500);
        }
        
        console.log('Вкупно бродови:', ships.length);
        const movingShips = ships.filter(s => s.status === 'moving' || s.status === 'approaching');
        console.log('Бродови во движење:', movingShips.length);
        movingShips.forEach(ship => {
            console.log(`- Брод ${ship.id}: ${ship.ship_name}, Напредок: ${ship.progress}`);
        });
    }

    // Додади брод на мапа
    function addShipToMap(ship) {
        console.log('Додавам брод на мапа:', ship.id, ship.ship_name, ship.status, 'Напредок:', ship.progress);
        
        // Провери дали progress е број
        if (typeof ship.progress !== 'number') {
            console.log('Грешка: progress не е број, конвертирам:', ship.progress);
            ship.progress = parseFloat(ship.progress) || 0;
        }
        
        // Определи ја позицијата на бродот
        let lat, lng;
        
        // Провери дали бродот има координати во базата
        if (ship.latitude && ship.longitude) {
            lat = parseFloat(ship.latitude);
            lng = parseFloat(ship.longitude);
        } else {
            // Ако нема координати во базата, постави ги според пристаништето
            if (ship.status === 'anchored') {
                // Бродот е во пристаниште - на целното пристаниште
                if (portCoordinates[ship.to_port]) {
                    lat = portCoordinates[ship.to_port].lat;
                    lng = portCoordinates[ship.to_port].lng;
                } else if (portCoordinates[ship.from_port]) {
                    lat = portCoordinates[ship.from_port].lat;
                    lng = portCoordinates[ship.from_port].lng;
                } else {
                    lat = 41.5;
                    lng = 16.5;
                }
            } else {
                // Бродот е во движење - на почетното пристаниште
                if (portCoordinates[ship.from_port]) {
                    lat = portCoordinates[ship.from_port].lat;
                    lng = portCoordinates[ship.from_port].lng;
                } else {
                    lat = 41.5;
                    lng = 16.5;
                }
            }
        }
        
        let color, iconClass;
        
        if (isAdmin && ship.user_id && ship.user_id != currentUserId) {
            color = '#9b59b6';
            iconClass = 'other-user';
        } else if (ship.status === 'moving' || ship.status === 'approaching') {
            color = '#27ae60';
            iconClass = 'moving';
        } else {
            color = '#e74c3c';
            iconClass = 'anchored';
        }
        
        const marker = L.marker([lat, lng], {
            icon: L.divIcon({
                html: `<div class="ship-marker ${iconClass}" style="background:${color};">
                         <i class="fas fa-ship"></i>
                       </div>`,
                className: 'ship-marker-container',
                iconSize: [35, 35]
            })
        }).addTo(map);

        // Создај рута помеѓу пристаништата
        if (portCoordinates[ship.from_port] && portCoordinates[ship.to_port] && 
            (ship.status === 'moving' || ship.status === 'approaching')) {
            createShipRoute(ship, lat, lng);
        }

        // Создај popup содржина
        const popupContent = createPopupContent(ship);
        marker.bindPopup(popupContent);
        shipMarkers[ship.id] = marker;
        
        // Стартувај анимација ако бродот е во движење
        if (ship.status === 'moving' || ship.status === 'approaching') {
            console.log('Стартувам движење за брод:', ship.id, ship.ship_name);
            startShipMovement(ship);
        }
    }

    // Креирај рута за брод
    function createShipRoute(ship, currentLat, currentLng) {
        const fromPort = portCoordinates[ship.from_port];
        const toPort = portCoordinates[ship.to_port];
        
        if (!fromPort || !toPort) return;
        
        // Креирај полилинија помеѓу пристаништата
        const route = L.polyline([
            [fromPort.lat, fromPort.lng],
            [toPort.lat, toPort.lng]
        ], {
            color: '#3498db',
            weight: 2,
            opacity: 0.6,
            dashArray: '10, 10',
            className: 'ship-route'
        });
        
        // Додади ја рутата на мапата само ако showAllRoutes е true
        if (showAllRoutes) {
            route.addTo(map);
        }
        
        shipRoutes[ship.id] = route;
    }

    // Стартувај движење на брод
    // Стартувај движење на брод
function startShipMovement(ship) {
    if (!portCoordinates[ship.from_port] || !portCoordinates[ship.to_port]) {
        console.log('Не можам да започнам движење: недостасуваат пристаништа за брод', ship.id);
        return;
    }
    
    const fromPort = portCoordinates[ship.from_port];
    const toPort = portCoordinates[ship.to_port];
    
    // Осигури се дека progress е број
    if (typeof ship.progress !== 'number') {
        ship.progress = parseFloat(ship.progress) || 0;
    }
    
    console.log('Започнувам движење на брод:', ship.id, ship.ship_name, 
               'Од:', ship.from_port, 'До:', ship.to_port, 
               'Напредок:', ship.progress);
    
    // Прекини го претходниот интервал ако постои
    if (movementIntervals[ship.id]) {
        clearInterval(movementIntervals[ship.id]);
    }
    
    // Интервал за движење
    movementIntervals[ship.id] = setInterval(() => {
        if (!shipMarkers[ship.id]) {
            clearInterval(movementIntervals[ship.id]);
            console.log('Маркерот за бродот', ship.id, 'не постои');
            return;
        }
        
        const currentShipIndex = ships.findIndex(s => s.id == ship.id);
        if (currentShipIndex === -1) {
            clearInterval(movementIntervals[ship.id]);
            console.log('Бродот', ship.id, 'не е пронајден во низата');
            return;
        }
        
        const currentShip = ships[currentShipIndex];
        
        // Осигури се дека progress е број
        if (typeof currentShip.progress !== 'number') {
            currentShip.progress = parseFloat(currentShip.progress) || 0;
        }
        
        // Ажурирај го напредокот - ПОБАВО
        currentShip.progress += 0.0001; // 1% секои 5 секунди (по бавно)
        
        console.log('Брод', currentShip.id, 'Напредок:', currentShip.progress.toFixed(2));
        
        // Пресметај нова позиција
        const lat = fromPort.lat + (toPort.lat - fromPort.lat) * currentShip.progress;
        const lng = fromPort.lng + (toPort.lng - fromPort.lng) * currentShip.progress;
        
        // Зачувај ја позицијата во базата на секој 5-ти чекор (секои 25 секунди)
        if (Math.round(currentShip.progress * 100) % 5 === 0) {
            saveShipPosition({
                ...currentShip,
                latitude: lat,
                longitude: lng
            });
        }
        
        if (currentShip.progress >= 0.95 && currentShip.status === 'moving') {
            currentShip.status = 'approaching';
            console.log('Бродот', currentShip.id, 'се приближува');
            // Зачувај ја промената на статусот
            saveShipPosition(currentShip);
            // Ажурирај го маркерот
            updateShipMarker(currentShip);
            // Ажурирај го статусот во табелата
            updateShipInTable(currentShip);
        }
        
        if (currentShip.progress >= 1) {
            currentShip.progress = 1;
            currentShip.status = 'anchored';
            clearInterval(movementIntervals[ship.id]);
            console.log('Бродот', currentShip.id, 'закотвен');
            // Зачувај ја финалната позиција
            saveShipPosition({
                ...currentShip,
                latitude: toPort.lat,
                longitude: toPort.lng
            });
            // Ажурирај го маркерот
            updateShipMarker(currentShip);
            // Ажурирај ги статистиките
            updateMapStats();
            // Ажурирај го статусот во табелата
            updateShipInTable(currentShip);
        }
        
        // Ажурирај ја позицијата на маркерот
        if (shipMarkers[ship.id]) {
            shipMarkers[ship.id].setLatLng([lat, lng]);
            
            // Ажурирај ја содржината на popup-от
            shipMarkers[ship.id].getPopup().setContent(createPopupContent(currentShip));
        }
        
        // Ажурирај ја рутата на мапата
        updateShipRoute(currentShip);
        
    }, 5000); // Се движи на секои 5 секунди (побавно)
    if (currentShip.progress >= 1) {
    currentShip.progress = 1;
    currentShip.status = 'anchored';
    clearInterval(movementIntervals[ship.id]);
    console.log('Бродот', currentShip.id, 'закотвен');
    
    // ЗГОЛЕМИ ЈА УСПЕШНОСТА
    increaseSuccessRate();
    
    // Зачувај ја финалната позиција
    saveShipPosition({
        ...currentShip,
        latitude: toPort.lat,
        longitude: toPort.lng
    });
    // Ажурирај го маркерот
    updateShipMarker(currentShip);
    // Ажурирај ги статистиките
    updateMapStats();
    // Ажурирај го статусот во табелата
    updateShipInTable(currentShip);
}
}

    // Ажурирај го маркерот на брод
    function updateShipMarker(ship) {
        if (!shipMarkers[ship.id]) return;
        
        let color, iconClass;
        
        if (isAdmin && ship.user_id && ship.user_id != currentUserId) {
            color = '#9b59b6';
            iconClass = 'other-user';
        } else if (ship.status === 'moving' || ship.status === 'approaching') {
            color = '#27ae60';
            iconClass = 'moving';
        } else {
            color = '#e74c3c';
            iconClass = 'anchored';
        }
        
        // Ажурирај го иконот
        const newIcon = L.divIcon({
            html: `<div class="ship-marker ${iconClass}" style="background:${color};">
                     <i class="fas fa-ship"></i>
                   </div>`,
            className: 'ship-marker-container',
            iconSize: [35, 35]
        });
        
        shipMarkers[ship.id].setIcon(newIcon);
    }

    // Ажурирај ја рутата на брод
    function updateShipRoute(ship) {
        if (!shipRoutes[ship.id]) return;
        
        const fromPort = portCoordinates[ship.from_port];
        const toPort = portCoordinates[ship.to_port];
        
        if (!fromPort || !toPort) return;
        
        // Ажурирај ја линијата
        shipRoutes[ship.id].setLatLngs([
            [fromPort.lat, fromPort.lng],
            [toPort.lat, toPort.lng]
        ]);
    }

    // Создај popup содржина
    function createPopupContent(ship) {
        // Осигури се дека progress е број
        const progressValue = typeof ship.progress === 'number' ? ship.progress : parseFloat(ship.progress) || 0;
        const progressPercent = Math.round(progressValue * 100);
        
        let popupContent = `
            <div class="ship-popup">
                <h4><i class="fas fa-ship"></i> ${ship.ship_name}</h4>
                <p><strong>ID:</strong> ${ship.id}</p>
                <p><strong>Од:</strong> ${ship.from_port}</p>
                <p><strong>До:</strong> ${ship.to_port}</p>
                <p><strong>Тежина:</strong> ${parseInt(ship.cargo_weight).toLocaleString()} kg</p>
                <p><strong>Тип:</strong> ${ship.cargo_type}</p>
                <p><strong>Статус:</strong> <span class="ship-status">${getStatusText(ship.status)}</span></p>
                <p><strong>Напредок:</strong> ${progressPercent}%</p>
        `;
        
        if (isAdmin && ship.owner_name) {
            popupContent += `<p><strong>Сопственик:</strong> ${ship.owner_name}</p>`;
        }
        
        if (portCoordinates[ship.from_port] && portCoordinates[ship.to_port]) {
            popupContent += `
                <div class="popup-actions">
                    <button onclick="focusOnShip(${ship.id})" class="btn-popup">
                        <i class="fas fa-crosshairs"></i> Фокусирај
                    </button>
                    <button onclick="viewShip(${ship.id})" class="btn-popup">
                        <i class="fas fa-info-circle"></i> Детали
                    </button>
                    <button onclick="toggleRoute(${ship.id})" class="btn-popup">
                        <i class="fas fa-route"></i> ${shipRoutes[ship.id] && map.hasLayer(shipRoutes[ship.id]) ? 'Сокриј' : 'Покажи'} трака
                    </button>
                </div>
            `;
        } else {
            popupContent += `
                <div class="popup-actions">
                    <button onclick="focusOnShip(${ship.id})" class="btn-popup">
                        <i class="fas fa-crosshairs"></i> Фокусирај
                    </button>
                    <button onclick="viewShip(${ship.id})" class="btn-popup">
                        <i class="fas fa-info-circle"></i> Детали
                    </button>
                </div>
            `;
        }
        
        popupContent += `</div>`;
        
        return popupContent;
    }

    // Ажурирај го бродот во табелата
    function updateShipInTable(ship) {
        const row = document.getElementById(`shipRow_${ship.id}`);
        if (!row) {
            console.log('Редот за брод', ship.id, 'не е пронајден');
            return;
        }
        
        // Ажурирај го статусот
        const statusCell = row.querySelector('.status');
        if (statusCell) {
            statusCell.textContent = getStatusText(ship.status);
            statusCell.className = 'status ' + (ship.status === 'moving' || ship.status === 'approaching' ? 'status-in-transit' : 'status-pending');
        }
        
        // Ажурирај го напредокот
        const progressFill = row.querySelector('.progress-fill');
        const progressText = row.querySelector('.progress-text');
        if (progressFill && progressText) {
            const progressValue = typeof ship.progress === 'number' ? ship.progress : parseFloat(ship.progress) || 0;
            const progressPercent = Math.round(progressValue * 100);
            progressFill.style.width = `${progressPercent}%`;
            progressText.textContent = `${progressPercent}%`;
        }
        
        console.log('Ажуриран брод во табелата:', ship.id, 'Статус:', ship.status, 'Напредок:', ship.progress);
    }

    // Прикажи ги сите бродови на мапата
    function fitMapToShips() {
        const allMarkers = [...Object.values(shipMarkers), ...portMarkers];
        
        if (allMarkers.length === 0) {
            map.setView([41.5, 16.5], 6);
            return;
        }
        
        const bounds = L.latLngBounds(
            allMarkers.map(marker => marker.getLatLng())
        );
        
        map.fitBounds(bounds, { 
            padding: [50, 50],
            maxZoom: 10 
        });
    }

    // Submit на формата
    document.getElementById('shipForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const shipName = document.getElementById('shipName').value.trim();
        const fromPort = document.getElementById('fromPort').value;
        const toPort = document.getElementById('toPort').value;
        const cargoWeight = document.getElementById('cargoWeight').value;
        const cargoType = document.getElementById('cargoType').value;
        const assignUser = document.getElementById('assignUser') ? document.getElementById('assignUser').value : currentUserId;
        
        // Валидација
        if (!shipName) {
            alert('Ве молиме внесете име на бродот');
            return;
        }
        
        if (!fromPort || !toPort) {
            alert('Ве молине изберете почетно и крајно пристаниште');
            return;
        }
        
        if (fromPort === toPort) {
            alert('Грешка: Почетното и крајното пристаниште не можат да бидат исти!');
            return;
        }

        if (!cargoWeight || cargoWeight <= 0 || cargoWeight > 1000000) {
            alert('Тежината треба да биде помеѓу 1 и 1,000,000 kg');
            return;
        }
        
        if (!cargoType) {
            alert('Ве молине изберете тип на карго');
            return;
        }

        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Зачувување...';
        submitBtn.disabled = true;

        // Креирај FormData објект
        const formData = new FormData();
        formData.append('ship_name', shipName);
        formData.append('from_port', fromPort);
        formData.append('to_port', toPort);
        formData.append('cargo_weight', cargoWeight);
        formData.append('cargo_type', cargoType);
        formData.append('assign_user', assignUser);
        
        // Додади ги координатите од почетното пристаниште
        if (portCoordinates[fromPort]) {
            formData.append('latitude', portCoordinates[fromPort].lat);
            formData.append('longitude', portCoordinates[fromPort].lng);
        }
        
        formData.append('action', 'add_ship');

        fetch('save_ship.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            console.log("Server response:", data);
            
            if (data.success) {
                alert('Бродот е успешно додаден! Бродот ќе се појави на почетното пристаниште и ќе започне да се движи.');
                // Освежи ја страницата за да се прикажат новите податоци
                location.reload();
            } else {
                alert('Грешка при зачувување на бродот: ' + (data.message || 'Непозната грешка'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Грешка при комуникација со серверот. Проверете го конзолата за повеќе детали.');
        })
        .finally(() => {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        });
    });

    // Event Listeners за мапа контроли
    document.getElementById('refreshMap').addEventListener('click', function() {
        console.log('Освежување на мапата...');
        loadShips();
        loadPorts();
        alert('Мапата е освежена!');
    });

    document.getElementById('fitBounds').addEventListener('click', fitMapToShips);

    // Fullscreen функционалност
    document.getElementById('fullscreenBtn').addEventListener('click', function() {
        const mapContainer = document.querySelector('.map-container');
        const isFullscreen = mapContainer.classList.contains('fullscreen-mode');
        
        if (!isFullscreen) {
            mapContainer.classList.add('fullscreen-mode');
            this.innerHTML = '<i class="fas fa-compress"></i> Излези';
            
            // Сокриј ги другите елементи
            document.querySelectorAll('.sidebar, .form-container, .table-container, .footer').forEach(el => {
                el.style.display = 'none';
            });
            
        } else {
            mapContainer.classList.remove('fullscreen-mode');
            this.innerHTML = '<i class="fas fa-expand-arrows-alt"></i> Цел екран';
            
            // Прикажи ги другите елементи
            document.querySelectorAll('.sidebar, .form-container, .table-container, .footer').forEach(el => {
                el.style.display = '';
            });
        }
        
        // Прилагоди ја големината на мапата
        setTimeout(() => {
            map.invalidateSize();
            if (!isFullscreen) {
                fitMapToShips();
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

    // Покажи/сокриј ги сите траки
    document.getElementById('showAllRoutes').addEventListener('click', function() {
        showAllRoutes = !showAllRoutes;
        
        Object.values(shipRoutes).forEach(route => {
            if (showAllRoutes) {
                if (!map.hasLayer(route)) {
                    route.addTo(map);
                }
            } else {
                if (map.hasLayer(route)) {
                    map.removeLayer(route);
                }
            }
        });
        
        this.innerHTML = showAllRoutes ? 
            '<i class="fas fa-route"></i> Сокриј траки' : 
            '<i class="fas fa-route"></i> Покажи траки';
    });

    // Табела контроли
    document.getElementById('refreshTable').addEventListener('click', function() {
        console.log('Освежување на табелата...');
        loadShips();
        alert('Табелата е освежена!');
    });

    // Пребарување во табела
    document.getElementById('searchShips').addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase().trim();
        const rows = document.querySelectorAll('#shipsTableBody tr');
        
        let visibleCount = 0;
        
        rows.forEach(row => {
            if (row.classList.contains('no-ships')) {
                return;
            }
            
            const text = row.textContent.toLowerCase();
            const isVisible = text.includes(searchTerm);
            row.style.display = isVisible ? '' : 'none';
            
            if (isVisible) visibleCount++;
        });
        
        // Ажурирај го бројачот
        document.querySelector('.table-count').textContent = '(' + visibleCount + ')';
    });

    // ESC копче за излез од fullscreen
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const mapContainer = document.querySelector('.map-container');
            if (mapContainer.classList.contains('fullscreen-mode')) {
                document.getElementById('fullscreenBtn').click();
            }
        }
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
        const ship = ships.find(s => s.id == shipId);
        if (ship && (isAdmin || ship.user_id == currentUserId)) {
            // Пополни ги полињата во формата
            document.getElementById('shipName').value = ship.ship_name;
            document.getElementById('fromPort').value = ship.from_port;
            document.getElementById('toPort').value = ship.to_port;
            document.getElementById('cargoWeight').value = ship.cargo_weight;
            document.getElementById('cargoType').value = ship.cargo_type;
            
            if (isAdmin && document.getElementById('assignUser')) {
                document.getElementById('assignUser').value = ship.user_id;
            }
            
            // Скролај до формата
            document.querySelector('.form-container').scrollIntoView({ 
                behavior: 'smooth',
                block: 'start'
            });
            
            // Фокусирај на името на бродот
            document.getElementById('shipName').focus();
            
            alert('Бродот "' + ship.ship_name + '" е подготвен за измена. Направете ги промените и кликнете "Зачувај Брод".');
        } else {
            alert('Немате дозвола да го менувате овој брод.');
        }
    }

    function deleteShip(shipId) {
        const ship = ships.find(s => s.id == shipId);
        if (!ship) {
            alert('Бродот не е пронајден');
            return;
        }
        
        if (!isAdmin && ship.user_id != currentUserId) {
            alert('Немате дозвола да го избришете овој брод.');
            return;
        }
        
        const shipName = ship.ship_name || 'непознат брод';
        
        if (confirm('Дали сте сигурни дека сакате да го избришете бродот "' + shipName + '"?\n\nОваа акција е неповратна!')) {
            // Креирај FormData објект
            const formData = new FormData();
            formData.append('action', 'delete_ship');
            formData.append('ship_id', shipId);
            
            fetch('save_ship.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert('Бродот "' + shipName + '" е успешно избришан.');
                    // Освежи ја страницата
                    location.reload();
                } else {
                    alert('Грешка при бришење: ' + (data.message || 'Непозната грешка'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Грешка при комуникација со серверот');
            });
        }
    }

    function focusOnShip(shipId) {
        const ship = ships.find(s => s.id == shipId);
        if (ship && shipMarkers[shipId]) {
            map.setView(shipMarkers[shipId].getLatLng(), 12);
            shipMarkers[shipId].openPopup();
        }
    }

    function updateMapStats() {
        const movingShips = ships.filter(s => s.status === 'moving' || s.status === 'approaching').length;
        const anchoredShips = ships.filter(s => s.status === 'anchored').length;
        
        document.getElementById('movingCount').textContent = movingShips;
        document.getElementById('anchoredCount').textContent = anchoredShips;
        
        console.log('Ажурирани статистики: Во движење:', movingShips, 'Закотвени:', anchoredShips);
    }

    function toggleRoute(shipId) {
        const route = shipRoutes[shipId];
        if (route) {
            if (map.hasLayer(route)) {
                map.removeLayer(route);
            } else {
                route.addTo(map);
            }
        }
    }

    // Update current time
    function updateCurrentTime() {
        const now = new Date();
        const timeString = now.toLocaleTimeString('mk-MK', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
        const dateString = now.toLocaleDateString('mk-MK', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
        document.getElementById('currentTime').textContent = `${dateString} ${timeString}`;
    }

    // Тест функција за движење на бродови
// Функција за зачувување на позицијата на бродот во базата
function saveShipPosition(ship) {
    const formData = new FormData();
    formData.append('action', 'update_ship_position');
    formData.append('ship_id', ship.id);
    formData.append('progress', ship.progress);
    formData.append('latitude', ship.latitude || portCoordinates[ship.from_port].lat);
    formData.append('longitude', ship.longitude || portCoordinates[ship.from_port].lng);
    formData.append('status', ship.status);
    
    fetch('save_ship.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Позицијата на бродот е зачувана:', ship.id);
        } else {
            console.error('Грешка при зачувување:', data.message);
        }
    })
    .catch(error => {
        console.error('Грешка:', error);
    });
}

    // Иницијализирај сè
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Страницата е вчитана. Иницијализација на мапата...');
        initializeMap();
        updateCurrentTime();
        setInterval(updateCurrentTime, 1000);
        
        // Додади event listener за ресетирање на формата
        document.querySelector('button[type="reset"]').addEventListener('click', function() {
            setTimeout(() => {
                document.getElementById('shipName').focus();
            }, 100);
        });
        
        // Фокусирај на првото поле при вчитување
        setTimeout(() => {
            if (document.getElementById('shipName')) {
                document.getElementById('shipName').focus();
            }
        }, 500);
        
        // Додади тест копче за движење (за тестирање)
        
        testBtn.style.marginLeft = '10px';
        testBtn.onclick = testShipMovement;
        
        document.querySelector('.map-controls').appendChild(testBtn);
        
        console.log('Иницијализацијата е завршена. Проверете го конзолатот за дебаг информации.');
    });
</script>