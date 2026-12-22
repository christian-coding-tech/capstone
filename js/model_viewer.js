(function() {
    const canvas = document.getElementById('threeCanvas');
    if (!canvas) return;

    const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputEncoding = THREE.sRGBEncoding || 3001;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(45, 1, 0.1, 1000);
    scene.add(new THREE.HemisphereLight(0xdff4ff, 0x203a56, 1.15));

    const dirLight = new THREE.DirectionalLight(0xffffff, 2.2);
    dirLight.position.set(5, 10, 8);
    dirLight.castShadow = true;
    dirLight.shadow.mapSize.set(1024, 1024);
    dirLight.shadow.camera.near = 0.1;
    dirLight.shadow.camera.far = 40;
    scene.add(dirLight);

    const fillLight = new THREE.DirectionalLight(0x74c7ff, 0.75);
    fillLight.position.set(-7, 4, -6);
    scene.add(fillLight);

    const rimLight = new THREE.DirectionalLight(0x8ee8d0, 0.8);
    rimLight.position.set(3, 5, -8);
    scene.add(rimLight);

    const loader = new THREE.GLTFLoader();
    loader.crossOrigin = 'anonymous';

    const modelGroup = new THREE.Group();
    modelGroup.position.set(0, 0, 0);
    scene.add(modelGroup);
    const routeGroup = new THREE.Group();
    modelGroup.add(routeGroup);

    const modelLoading = document.getElementById('modelLoading');
    const modelLabel = document.getElementById('modelLabel');
    const navigationStatus = document.getElementById('modelNavigationStatus');
    const walkthroughHud = document.getElementById('modelWalkthroughHud');
    const walkthroughStatus = document.getElementById('modelWalkthroughStatus');
    const walkBackButton = document.getElementById('modelWalkBack');
    const walkForwardButton = document.getElementById('modelWalkForward');
    const walkthroughExit = document.getElementById('modelWalkthroughExit');
    const modelFrame = canvas.closest('.model-frame') || document.getElementById('modelFrame');
    const fixedCampusModel = '3D/ACLC_Tacloban(fixed).glb';
    const floorViews = {
        1: { focus: [31.5, 2.2, -7.5], distance: 25 },
        2: { focus: [31.5, 6.2, -7.5], distance: 25 },
        3: { focus: [31.5, 10.2, -7.5], distance: 25 },
        4: { focus: [31.5, 14.2, -7.5], distance: 25 },
        5: { focus: [31.5, 18.2, -7.5], distance: 25 }
    };
    const campusOverviewDistanceRatio = 0.22;
    const campusMaxZoomOutRatio = 1.25;
    // Room centers and corridor doors are mapped from the supplied floor plans.
    const groundFloorRooms = {
        101: { name: 'Audio Room Office', focus: [30.2, 2.2, -5.3], markers: [[30.2, 2.2, -5.3]], routeDoor: [31.63, 0, -7.31] },
        102: { name: 'College Faculty Room', focus: [41, 2.2, -13], markers: [[41, 2.2, -13]], routeDoor: [41.65, 0, -9.86] },
        103: { name: 'SHS Faculty Room', focus: [31, 2.2, -13], markers: [[31, 2.2, -13], [55, 2.2, -13]], routeDoor: [23.65, 0, -9.86] },
        104: { name: 'Admission Office', focus: [48, 2.2, -5.5], markers: [[48, 2.2, -5.5]], routeDoor: [51.83, 0, -7.31] },
        105: { name: 'Conference Room', focus: [25.5, 2.2, -5.3], markers: [[25.5, 2.2, -5.3]], routeDoor: [27.03, 0, -7.31] },
        106: { name: 'Finance Room', focus: [20.6, 2.2, -5.3], markers: [[20.6, 2.2, -5.3]], routeDoor: [22.22, 0, -7.31] },
        107: { name: 'School Director Room', focus: [15.7, 2.2, -5.3], markers: [[15.7, 2.2, -5.3]], routeDoor: [17.28, 0, -7.31] },
        108: { name: 'Managing Director Room', focus: [10.9, 2.2, -5.3], markers: [[10.9, 2.2, -5.3]], routeDoor: [12.43, 0, -7.31] },
        109: { name: 'Guidance Office', focus: [8, 2.2, -13], markers: [[8, 2.2, -13]], routeDoor: [4.85, 0, -9.86] }
    };
    const secondFloorRooms = {
        201: { name: 'Classroom', focus: [9, 6.2, -13], markers: [[9, 6.2, -13]], routeDoor: [9, 4.08, -9.86] },
        202: { name: 'Classroom', focus: [9, 6.2, -5.3], markers: [[9, 6.2, -5.3]], routeDoor: [9, 4.08, -7.31] },
        203: { name: 'Classroom', focus: [17.5, 6.2, -13], markers: [[17.5, 6.2, -13]], routeDoor: [17.5, 4.08, -9.86] },
        204: { name: 'Classroom', focus: [17.5, 6.2, -5.3], markers: [[17.5, 6.2, -5.3]], routeDoor: [17.5, 4.08, -7.31] },
        205: { name: 'Classroom', focus: [25.5, 6.2, -13], markers: [[25.5, 6.2, -13]], routeDoor: [25.5, 4.08, -9.86] },
        206: { name: 'Classroom', focus: [25.5, 6.2, -5.3], markers: [[25.5, 6.2, -5.3]], routeDoor: [25.5, 4.08, -7.31] },
        207: { name: 'Classroom', focus: [34.5, 6.2, -13], markers: [[34.5, 6.2, -13]], routeDoor: [34.5, 4.08, -9.86] },
        208: { name: 'Classroom', focus: [43.5, 6.2, -13], markers: [[43.5, 6.2, -13]], routeDoor: [43.5, 4.08, -9.86] },
        209: { name: 'Classroom', focus: [49, 6.2, -5.3], markers: [[49, 6.2, -5.3]], routeDoor: [49, 4.08, -7.31] },
        210: { name: 'Classroom', focus: [54.5, 6.2, -13], markers: [[54.5, 6.2, -13]], routeDoor: [54.5, 4.08, -9.86] },
        211: { name: 'Classroom', focus: [59.5, 6.2, -5.3], markers: [[59.5, 6.2, -5.3]], routeDoor: [59.5, 4.08, -7.31] }
    };
    const mappedRoomsByFloor = {
        1: groundFloorRooms,
        2: secondFloorRooms
    };
    const models = {
        campus: { src: fixedCampusModel, label: 'ACLC Tacloban Campus' },
        grounds: { src: fixedCampusModel, label: 'Campus Grounds', focus: [32, 0.9, 15.4], distance: 30, aliases: ['Campus Grounds', 'Campus Gate', 'Main Gate', 'Guard House'] },
        cafeteria: { src: fixedCampusModel, label: 'Cafeteria', focus: [58.5, 2, 15.8], distance: 15, aliases: ['Cafeteria', 'Cafeteria Building'] },
        basketballCourt: { src: fixedCampusModel, label: 'Basketball Court', focus: [32.3, 0.3, 19.6], distance: 14, aliases: ['Basketball Court', 'Court'] },
        computerLab1: { src: fixedCampusModel, label: 'Computer Lab 1', floor: 2, aliases: ['Computer Lab 1', 'Computer Laboratory 1'] },
        computerLab2: { src: fixedCampusModel, label: 'Computer Lab 2', floor: 2, aliases: ['Computer Lab 2', 'Computer Laboratory 2'] },
        computerLabs: { src: fixedCampusModel, label: 'Computer Labs', floor: 2, aliases: ['Computer Labs', 'Computer Lab', 'Computer Laboratory'] },
        library: { src: fixedCampusModel, label: 'Library', floor: 3, aliases: ['Library'] },
        adminLounge: { src: fixedCampusModel, label: 'Admin Lounge', floor: 4, aliases: ['Admin Lounge'] },
        floor1: { src: fixedCampusModel, label: 'Ground Floor', floor: 1, aliases: ['Floor 1', 'First Floor', 'Ground Floor'] },
        floor2: { src: fixedCampusModel, label: 'Floor 2', floor: 2, aliases: ['Floor 2', 'Second Floor'] },
        floor3: { src: fixedCampusModel, label: 'Floor 3', floor: 3, aliases: ['Floor 3', 'Third Floor'] },
        floor4: { src: fixedCampusModel, label: 'Floor 4', floor: 4, aliases: ['Floor 4', 'Fourth Floor'] },
        floor5: { src: fixedCampusModel, label: 'Floor 5', floor: 5, aliases: ['Floor 5', 'Fifth Floor'] },
        room101: { src: fixedCampusModel, label: 'Room 101 · Audio Room Office', floor: 1, focus: groundFloorRooms[101].focus, distance: 14, aliases: ['Audio Room Office', 'Audio Commission Room', 'Audio Commission', 'Audio Comission Room'] },
        room102: { src: fixedCampusModel, label: 'Room 102 · College Faculty Room', floor: 1, focus: groundFloorRooms[102].focus, distance: 14, aliases: ['College Faculty Room', 'Collage Faculty Room', 'Faculty Room'] },
        room103: { src: fixedCampusModel, label: 'Room 103 · SHS Faculty Room', floor: 1, focus: groundFloorRooms[103].focus, distance: 14, aliases: ['SHS Faculty Room', 'SHS Faculity Room', 'Senior High School Faculty Room'] },
        room104: { src: fixedCampusModel, label: 'Room 104 · Admission Office', floor: 1, focus: groundFloorRooms[104].focus, distance: 14, aliases: ['Admission Office', 'Admissions Office'] },
        room105: { src: fixedCampusModel, label: 'Room 105 · Conference Room', floor: 1, focus: groundFloorRooms[105].focus, distance: 14, aliases: ['Conference Room'] },
        room106: { src: fixedCampusModel, label: 'Room 106 · Finance Room', floor: 1, focus: groundFloorRooms[106].focus, distance: 14, aliases: ['Finance Room', 'Finance Office'] },
        room107: { src: fixedCampusModel, label: 'Room 107 · School Director Room', floor: 1, focus: groundFloorRooms[107].focus, distance: 14, aliases: ['School Director Room', 'School Director', 'Director Office', 'Director Room'] },
        room108: { src: fixedCampusModel, label: 'Room 108 · Managing Director Room', floor: 1, focus: groundFloorRooms[108].focus, distance: 14, aliases: ['Managing Director Room', 'Managing Room', 'Management Room'] },
        room109: { src: fixedCampusModel, label: 'Room 109 · Guidance Office', floor: 1, focus: groundFloorRooms[109].focus, distance: 14, aliases: ['Guidance Office', 'Guidance Room'] },
        room110: { src: fixedCampusModel, label: 'Room 110 · Classroom', floor: 1, aliases: ['Classroom 110'] },
        room201: { src: fixedCampusModel, label: 'Room 201 · Classroom', floor: 2, aliases: ['Classroom 201'] },
        room202: { src: fixedCampusModel, label: 'Room 202 · Classroom', floor: 2, aliases: ['Classroom 202'] },
        room203: { src: fixedCampusModel, label: 'Room 203 · Classroom', floor: 2, aliases: ['Classroom 203'] },
        room204: { src: fixedCampusModel, label: 'Room 204 · Classroom', floor: 2, aliases: ['Classroom 204'] },
        room205: { src: fixedCampusModel, label: 'Room 205 · Classroom', floor: 2, aliases: ['Classroom 205'] },
        room206: { src: fixedCampusModel, label: 'Room 206 · Classroom', floor: 2, aliases: ['Classroom 206'] },
        room207: { src: fixedCampusModel, label: 'Room 207 · Classroom', floor: 2, aliases: ['Classroom 207'] },
        room208: { src: fixedCampusModel, label: 'Room 208 · Classroom', floor: 2, aliases: ['Classroom 208'] },
        room209: { src: fixedCampusModel, label: 'Room 209 · Classroom', floor: 2, aliases: ['Classroom 209'] },
        room210: { src: fixedCampusModel, label: 'Room 210 · Classroom', floor: 2, aliases: ['Classroom 210'] },
        room211: { src: fixedCampusModel, label: 'Room 211 · Classroom', floor: 2, aliases: ['Classroom 211'] },
        room212: { src: fixedCampusModel, label: 'Room 212 · Classroom', floor: 2, aliases: ['Classroom 212'] },
        room303: { src: fixedCampusModel, label: 'Room 303 · Classroom', floor: 3, aliases: ['Classroom 303'] },
        room305: { src: fixedCampusModel, label: 'Room 305 · Computer Laboratory', floor: 3, aliases: ['Computer Laboratory Room 305', 'Computer Laboratory 305', 'Classroom 305'] },
        room306: { src: fixedCampusModel, label: 'Room 306 · Classroom', floor: 3, aliases: ['Classroom 306'] },
        room307: { src: fixedCampusModel, label: 'Room 307 · SSD-SSG Office', floor: 3, aliases: ['SSD SSG Office', 'SSD-SSG Office', 'Room 307'] },
        room308: { src: fixedCampusModel, label: 'Room 308 · Classroom', floor: 3, aliases: ['Classroom 308'] },
        room308Lab: { src: fixedCampusModel, label: 'Room 308 · Computer Laboratory', floor: 3, aliases: ['Computer Laboratory Room 308', 'Computer Laboratory 308', 'Computer Lab 308'] },
        room309: { src: fixedCampusModel, label: 'Room 309 · Classroom', floor: 3, aliases: ['Classroom 309'] },
        room310: { src: fixedCampusModel, label: 'Room 310 · Classroom', floor: 3, aliases: ['Classroom 310'] },
        room311: { src: fixedCampusModel, label: 'Room 311 · School Publication Office', floor: 3, aliases: ['School Publication Room', 'School Publication Office'] }
    };
    const routeOrigins = {
        Cafeteria: [58.5, 0.08, 15.8],
        'Basketball Court': [32.3, 0.08, 19.6],
        'Gate / Guardhouse': [32, 0.08, 15.4]
    };

    let model = null;
    let activeModel = 'campus';
    let requestId = 0;
    let loadedSource = null;
    let sourceCenter = new THREE.Vector3();
    let sourceScale = 1;
    let cameraDistance = 7.2;
    let targetCameraDistance = cameraDistance;
    let defaultCameraDistance = cameraDistance;
    let activeViewDistance = defaultCameraDistance;
    let minCameraDistance = 2.8;
    let maxCameraDistance = 14;
    let modelHalfExtents = new THREE.Vector3(25, 25, 25);
    let cameraAzimuth = 0;
    let defaultCameraAzimuth = 0;
    let cameraElevation = 0.1;
    let defaultCameraElevation = cameraElevation;
    let cameraTarget = modelGroup.position.clone();
    let zoomSlider = null;
    let renderFrame = null;
    let dragPointerId = null;
    let previousPointerX = 0;
    let previousPointerY = 0;
    let canvasWidth = 0;
    let canvasHeight = 0;
    let activeRouteCurve = null;
    let activeRouteLength = 0;
    let pendingRoute = null;
    let walkthroughMode = false;
    let walkDirection = 0;
    let walkSpeed = 0;
    let walkStepDirection = 0;
    let walkStepRemaining = 0;
    let walkProgress = 0;
    let walkLastUpdatedAt = 0;
    let walkthroughArrived = false;
    let walkthroughYaw = 0;
    let walkthroughYawTarget = 0;
    let walkthroughYawOffset = 0;
    let walkthroughPitch = 0;
    let activeWalkthroughLabel = '';
    const walkthroughPosition = new THREE.Vector3();
    const roomMarkerElements = [];
    const roomGuideButtons = new Map();
    const roomMarkerLayer = modelFrame ? document.createElement('div') : null;
    const roomGuide = document.createElement('section');
    const roomGuideList = document.createElement('div');
    const roomGuideNote = document.createElement('p');

    if (roomMarkerLayer) {
        roomMarkerLayer.className = 'model-room-marker-layer';
        roomMarkerLayer.hidden = true;
        modelFrame.appendChild(roomMarkerLayer);
    }

    roomGuide.className = 'model-room-guide';
    roomGuide.hidden = true;
    const roomGuideHeading = document.createElement('h3');
    roomGuideList.className = 'model-room-guide-list';
    roomGuideNote.className = 'model-room-guide-note';
    roomGuideNote.hidden = true;
    roomGuide.append(roomGuideHeading, roomGuideList, roomGuideNote);
    if (navigationStatus) navigationStatus.insertAdjacentElement('afterend', roomGuide);

    Object.entries(mappedRoomsByFloor).forEach(([floor, rooms]) => {
        Object.keys(rooms).forEach(number => {
            const room = rooms[number];
            const markerName = `${number} · ${room.name}`;
            const guideButton = document.createElement('button');
            guideButton.type = 'button';
            guideButton.className = 'model-room-guide-item';
            guideButton.textContent = `Room ${markerName}`;
            guideButton.setAttribute('aria-label', `Show Room ${markerName}`);
            guideButton.addEventListener('click', () => {
                exitWalkthrough(false);
                clearRoute();
                loadModel(`room${number}`);
            });

            roomGuideList.appendChild(guideButton);
            roomGuideButtons.set(number, guideButton);

            room.markers.forEach(position => {
                if (!roomMarkerLayer) return;
                const marker = document.createElement('button');
                marker.type = 'button';
                marker.className = 'model-room-marker';
                marker.textContent = number;
                marker.title = `Room ${markerName}`;
                marker.setAttribute('aria-label', `Show Room ${markerName}`);
                marker.addEventListener('click', event => {
                    event.stopPropagation();
                    exitWalkthrough(false);
                    clearRoute();
                    loadModel(`room${number}`);
                });
                roomMarkerLayer.appendChild(marker);
                roomMarkerElements.push({ element: marker, floor: Number(floor), number, position });
            });
        });
    });

    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

    function angleDifference(from, to) {
        return Math.atan2(Math.sin(to - from), Math.cos(to - from));
    }

    function updateCamera() {
        const horizontalDistance = cameraDistance * Math.cos(cameraElevation);
        camera.position.set(
            cameraTarget.x + horizontalDistance * Math.sin(cameraAzimuth),
            cameraTarget.y + cameraDistance * Math.sin(cameraElevation),
            cameraTarget.z + horizontalDistance * Math.cos(cameraAzimuth)
        );
        camera.lookAt(cameraTarget);
    }

    function syncZoomSlider() {
        if (!zoomSlider) return;
        const ratio = Math.log(maxCameraDistance / clamp(targetCameraDistance, minCameraDistance, maxCameraDistance))
            / Math.log(maxCameraDistance / minCameraDistance);
        zoomSlider.value = String(Math.round(ratio * 100));
    }

    function getFitDistance() {
        const verticalHalfFov = camera.fov * Math.PI / 360;
        const horizontalHalfFov = Math.atan(Math.tan(verticalHalfFov) * Math.max(camera.aspect, 0.01));
        const sinAzimuth = Math.sin(defaultCameraAzimuth);
        const cosAzimuth = Math.cos(defaultCameraAzimuth);
        const sinElevation = Math.sin(defaultCameraElevation);
        const cosElevation = Math.cos(defaultCameraElevation);
        const halfWidth = Math.abs(cosAzimuth) * modelHalfExtents.x
            + Math.abs(sinAzimuth) * modelHalfExtents.z;
        const halfHeight = Math.abs(sinElevation * sinAzimuth) * modelHalfExtents.x
            + Math.abs(cosElevation) * modelHalfExtents.y
            + Math.abs(sinElevation * cosAzimuth) * modelHalfExtents.z;
        const halfDepth = Math.abs(cosElevation * sinAzimuth) * modelHalfExtents.x
            + Math.abs(sinElevation) * modelHalfExtents.y
            + Math.abs(cosElevation * cosAzimuth) * modelHalfExtents.z;
        const widthDistance = halfWidth / Math.tan(horizontalHalfFov);
        const heightDistance = halfHeight / Math.tan(verticalHalfFov);
        return (halfDepth + Math.max(widthDistance, heightDistance)) * 1.12;
    }

    function updateCameraFit() {
        const nextDefaultDistance = getFitDistance();
        if (!Number.isFinite(nextDefaultDistance) || nextDefaultDistance <= 0) return;

        const distanceRatio = defaultCameraDistance > 0 ? nextDefaultDistance / defaultCameraDistance : 1;
        defaultCameraDistance = nextDefaultDistance;
        minCameraDistance = Math.max(0.5, nextDefaultDistance * 0.08);
        maxCameraDistance = Math.max(
            minCameraDistance * 2,
            nextDefaultDistance * (activeModel === 'campus' ? campusOverviewDistanceRatio * campusMaxZoomOutRatio : 3.5)
        );
        if (activeModel === 'campus') activeViewDistance = nextDefaultDistance * campusOverviewDistanceRatio;
        cameraDistance = clamp(cameraDistance * distanceRatio, minCameraDistance, maxCameraDistance);
        targetCameraDistance = clamp(targetCameraDistance * distanceRatio, minCameraDistance, maxCameraDistance);
        syncZoomSlider();
    }

    function setZoom(distance) {
        targetCameraDistance = clamp(distance, minCameraDistance, maxCameraDistance);
        syncZoomSlider();
        render();
    }

    function normalizeRoomName(value) {
        return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
    }

    function findRoomModel(room) {
        const query = normalizeRoomName(room);
        const modelKeys = Object.keys(models);
        const exactMatch = modelKeys.find(key => {
            const config = models[key];
            return config.aliases && config.aliases.some(alias => query === normalizeRoomName(alias));
        });
        if (exactMatch) return exactMatch;

        const roomMatch = query.match(/\b(?:room|classroom)\s*#?\s*(\d{3})\b/)
            || query.match(/\b(\d{3})\b/);
        if (roomMatch) {
            const roomNumber = Number(roomMatch[1]);
            const modelKey = `room${roomNumber}`;
            if (models[modelKey]) return modelKey;
            return models[`floor${roomMatch[1][0]}`] ? `floor${roomMatch[1][0]}` : null;
        }

        return modelKeys.find(key => {
            const config = models[key];
            return config.aliases && config.aliases.some(alias => query.includes(normalizeRoomName(alias)));
        }) || null;
    }

    function getMappedRoomData(room) {
        const modelKey = findRoomModel(room);
        const roomMatch = modelKey && modelKey.match(/^room(\d+)$/);
        if (!roomMatch) return null;

        const roomNumber = roomMatch[1];
        const floor = Number(roomNumber[0]);
        const data = mappedRoomsByFloor[floor] && mappedRoomsByFloor[floor][roomNumber];
        return data && data.routeDoor ? { number: roomNumber, floor, data } : null;
    }

    function getModelDisplayLabel(config) {
        const roomMatch = config.label.match(/^Room\s+(\d{3})\b/i);
        if (!roomMatch) return config.label;
        const floorNumber = Number(roomMatch[1][0]);
        const floorLabel = floorNumber === 1 ? 'Ground Floor' : `Floor ${floorNumber}`;
        return `${floorLabel} · ${config.label}`;
    }

    function toViewerPosition(position) {
        return new THREE.Vector3(position[0], position[1], position[2])
            .sub(sourceCenter)
            .multiplyScalar(sourceScale);
    }

    function clearRoute() {
        pendingRoute = null;
        activeRouteCurve = null;
        activeRouteLength = 0;
        walkDirection = 0;
        walkSpeed = 0;
        walkStepDirection = 0;
        walkStepRemaining = 0;
        walkProgress = 0;
        walkLastUpdatedAt = 0;
        walkthroughArrived = false;
        while (routeGroup.children.length) {
            const object = routeGroup.children[0];
            routeGroup.remove(object);
            if (object.geometry) object.geometry.dispose();
            const materials = Array.isArray(object.material) ? object.material : [object.material];
            materials.forEach(material => material && material.dispose());
        }
    }

    function setWalkthroughMode(enabled) {
        walkthroughMode = enabled;
        if (modelFrame) modelFrame.classList.toggle('is-walkthrough', enabled);
        if (walkthroughHud) walkthroughHud.hidden = !enabled;
        routeGroup.traverse(object => {
            if (!object.material) return;
            const materials = Array.isArray(object.material) ? object.material : [object.material];
            materials.forEach(material => {
                material.depthTest = enabled;
                material.needsUpdate = true;
            });
        });
    }

    function exitWalkthrough(restoreOverview = true) {
        if (!walkthroughMode) return;
        walkDirection = 0;
        walkSpeed = 0;
        walkStepDirection = 0;
        walkStepRemaining = 0;
        activeRouteCurve = null;
        setWalkthroughMode(false);
        if (restoreOverview && model && models[activeModel]) {
            const config = models[activeModel];
            activateModelView(activeModel, config, getModelDisplayLabel(config));
        }
    }

    function getSourceRoute(room, origin) {
        const mappedRoom = getMappedRoomData(room);
        if (!mappedRoom) return null;
        const roomFloor = mappedRoom.floor;
        const roomData = mappedRoom.data;

        const currentLocation = String(origin.currentLocation || '');
        const requestedFloor = String(origin.floor || '');
        const isGroundFloorRoute = roomFloor === 1 && currentLocation === 'Main Building' && requestedFloor === 'Ground Floor';
        const isSecondFloorRoute = roomFloor === 2 && currentLocation === 'Main Building' && requestedFloor === '2nd Floor';
        const floorY = roomFloor === 2 ? 4.08 : 0.08;
        const corridorZ = -8.6;
        let start;
        if (isGroundFloorRoute) {
            start = [31.5, floorY, corridorZ];
        } else if (isSecondFloorRoute) {
            start = [40.5, floorY, corridorZ];
        } else if (roomFloor === 1 && routeOrigins[currentLocation]) {
            start = routeOrigins[currentLocation];
        } else {
            return null;
        }

        const points = [start];
        if (currentLocation !== 'Main Building') {
            points.push(
                [34.7, floorY, -0.8],
                [34.7, floorY, -3.35],
                [34.7, floorY, -5.8],
                [34.7, floorY, corridorZ]
            );
        }

        const [doorX, , doorZ] = roomData.routeDoor;
        points.push(
            [doorX, floorY, corridorZ],
            [doorX, floorY, doorZ],
            [roomData.focus[0], floorY, roomData.focus[2]]
        );
        const distinctPoints = points.filter((point, index) => {
            if (index === 0) return true;
            const previous = points[index - 1];
            return Math.abs(point[0] - previous[0]) + Math.abs(point[2] - previous[2]) > 0.05;
        });
        return {
            points: distinctPoints,
            label: `Room ${mappedRoom.number} · ${roomData.name}`,
            originLabel: [currentLocation, requestedFloor].filter(Boolean).join(' · ')
        };
    }

    function addRouteEndpoint(position, color) {
        const marker = new THREE.Mesh(
            new THREE.SphereGeometry(0.2, 12, 8),
            new THREE.MeshBasicMaterial({ color, depthTest: false, toneMapped: false })
        );
        marker.position.copy(position);
        marker.position.y += 0.18;
        marker.renderOrder = 20;
        routeGroup.add(marker);
    }

    function updateWalkthroughStatus() {
        if (walkProgress >= 1 && !walkthroughArrived) {
            walkthroughArrived = true;
            const arrivalTangent = activeRouteCurve.getTangentAt(1).negate();
            walkthroughYawTarget = Math.atan2(arrivalTangent.x, -arrivalTangent.z);
            if (walkthroughStatus) {
                walkthroughStatus.textContent = `Arrived at ${activeWalkthroughLabel}. Drag the view to look around.`;
            }
            if (navigationStatus) {
                navigationStatus.textContent = `${activeWalkthroughLabel} · drag to look around inside`;
            }
        } else if (walkProgress < 1 && walkthroughArrived) {
            walkthroughArrived = false;
            if (walkthroughStatus) {
                walkthroughStatus.textContent = `Continue along the highlighted route to ${activeWalkthroughLabel}.`;
            }
            if (navigationStatus) {
                navigationStatus.textContent = `${activeWalkthroughLabel} · follow the highlighted route`;
            }
        }
    }

    function updateWalkthroughCamera(timestamp) {
        if (!activeRouteCurve) return;

        const elapsed = walkLastUpdatedAt ? Math.min((timestamp - walkLastUpdatedAt) / 1000, 0.05) : 0;
        walkLastUpdatedAt = timestamp;
        const desiredDirection = walkDirection || walkStepDirection;
        let desiredSpeed = desiredDirection * 2.4;
        if (walkStepRemaining > 0) {
            desiredSpeed = walkStepDirection * Math.min(2.4, Math.sqrt(2 * 8 * walkStepRemaining));
        }
        walkSpeed += clamp(desiredSpeed - walkSpeed, -8 * elapsed, 8 * elapsed);

        let travelDistance = walkSpeed * elapsed;
        if (walkStepRemaining > 0) {
            if (travelDistance * walkStepDirection < 0) travelDistance = 0;
            const stepDistance = Math.min(Math.abs(travelDistance), walkStepRemaining);
            travelDistance = walkStepDirection * stepDistance;
            walkStepRemaining -= stepDistance;
            if (walkStepRemaining <= 0.001) {
                walkStepRemaining = 0;
                walkStepDirection = 0;
                walkSpeed = 0;
            }
        }

        if ((walkDirection !== 0 || walkStepRemaining > 0 || Math.abs(walkSpeed) > 0.001)
            && activeRouteLength > 0) {
            walkProgress = clamp(walkProgress + travelDistance / activeRouteLength, 0, 1);
            const tangent = activeRouteCurve.getTangentAt(walkProgress);
            const travelDirection = Math.sign(travelDistance)
                || Math.sign(walkSpeed)
                || walkDirection
                || walkStepDirection;
            if (travelDirection < 0 || walkProgress === 1) tangent.negate();
            if (tangent.x * tangent.x + tangent.z * tangent.z > 0.0001) {
                walkthroughYawTarget = Math.atan2(tangent.x, -tangent.z);
            }
            if (walkProgress === 0 || walkProgress === 1) {
                walkDirection = 0;
                walkSpeed = 0;
                walkStepDirection = 0;
                walkStepRemaining = 0;
            }
            updateWalkthroughStatus();
        }

        walkthroughYaw += angleDifference(walkthroughYaw, walkthroughYawTarget) * (1 - Math.exp(-elapsed * 10));
        walkthroughPosition.copy(activeRouteCurve.getPointAt(walkProgress));
        walkthroughPosition.y += sourceScale * 1.65;

        const horizontalScale = Math.cos(walkthroughPitch);
        const lookDirection = new THREE.Vector3(
            Math.sin(walkthroughYaw + walkthroughYawOffset) * horizontalScale,
            Math.sin(walkthroughPitch),
            -Math.cos(walkthroughYaw + walkthroughYawOffset) * horizontalScale
        );
        camera.position.copy(walkthroughPosition);
        camera.lookAt(walkthroughPosition.clone().add(lookDirection));
    }

    function setWalkDirection(direction) {
        if (!walkthroughMode || !activeRouteCurve) return;
        walkDirection = direction;
        walkStepDirection = 0;
        walkStepRemaining = 0;
        walkLastUpdatedAt = performance.now();
        render();
    }

    function stepAlongRoute(direction, distance) {
        if (!walkthroughMode || !activeRouteCurve || !activeRouteLength) return;
        walkDirection = 0;
        walkStepDirection = direction;
        walkStepRemaining = distance;
        walkLastUpdatedAt = performance.now();
        const tangent = activeRouteCurve.getTangentAt(walkProgress);
        if (direction < 0 || walkProgress === 1) tangent.negate();
        walkthroughYawTarget = Math.atan2(tangent.x, -tangent.z);
        render();
    }

    function bindWalkButton(button, direction) {
        if (!button) return;
        let pointerId = null;
        let pressedAt = 0;

        button.addEventListener('pointerdown', event => {
            event.preventDefault();
            pointerId = event.pointerId;
            pressedAt = performance.now();
            if (button.setPointerCapture) button.setPointerCapture(pointerId);
            setWalkDirection(direction);
        });

        const stopWalking = event => {
            if (event.pointerId !== pointerId) return;
            const pressDuration = performance.now() - pressedAt;
            setWalkDirection(0);
            if (pressDuration < 180) stepAlongRoute(direction, 0.9);
            if (button.hasPointerCapture && button.hasPointerCapture(pointerId)) {
                button.releasePointerCapture(pointerId);
            }
            pointerId = null;
        };
        button.addEventListener('pointerup', stopWalking);
        button.addEventListener('pointercancel', stopWalking);
        button.addEventListener('click', event => {
            if (event.detail === 0) stepAlongRoute(direction, 0.9);
        });
    }

    function beginGuidedRoute(route) {
        clearRoute();
        const points = route.points.map(toViewerPosition);
        if (points.length < 2) return false;

        activeRouteCurve = new THREE.CatmullRomCurve3(points, false, 'centripetal');
        activeRouteLength = activeRouteCurve.getLength();
        const routeMesh = new THREE.Mesh(
            new THREE.TubeGeometry(activeRouteCurve, Math.max(64, points.length * 20), 0.055, 8, false),
            new THREE.MeshBasicMaterial({
                color: 0x16c6ef,
                transparent: true,
                opacity: 0.9,
                depthTest: false,
                toneMapped: false
            })
        );
        routeMesh.renderOrder = 15;
        routeGroup.add(routeMesh);
        addRouteEndpoint(points[0], 0x49d5a5);
        addRouteEndpoint(points[points.length - 1], 0xffc857);

        activeWalkthroughLabel = route.label;
        walkProgress = 0;
        walkDirection = 0;
        walkSpeed = 0;
        walkStepDirection = 0;
        walkStepRemaining = 0;
        walkLastUpdatedAt = 0;
        walkthroughArrived = false;
        walkthroughYawOffset = 0;
        walkthroughPitch = 0;
        const firstTangent = activeRouteCurve.getTangentAt(0);
        walkthroughYaw = Math.atan2(firstTangent.x, -firstTangent.z);
        walkthroughYawTarget = walkthroughYaw;
        if (walkthroughStatus) {
            walkthroughStatus.textContent = `Start: ${route.originLabel}. Hold W or ↑, or use Walk, to follow the highlighted line.`;
        }
        if (navigationStatus) {
            navigationStatus.textContent = `${activeWalkthroughLabel} · use W/↑ or Walk to follow the highlighted route`;
        }
        setWalkthroughMode(true);
        render();
        return true;
    }

    bindWalkButton(walkBackButton, -1);
    bindWalkButton(walkForwardButton, 1);

    function startGuidedRoute(room, origin) {
        exitWalkthrough(false);
        clearRoute();
        const route = getSourceRoute(room, origin || {});
        if (!route) return false;

        if (model && loadedSource === fixedCampusModel) {
            return beginGuidedRoute(route);
        }
        pendingRoute = route;
        return true;
    }

    function getActiveRoomFloor() {
        const config = models[activeModel];
        return config && mappedRoomsByFloor[config.floor] ? config.floor : null;
    }

    function updateRoomLabels() {
        const activeFloor = getActiveRoomFloor();
        const isVisible = Boolean(model && !walkthroughMode && activeFloor);
        roomGuide.hidden = !isVisible;
        if (roomMarkerLayer) roomMarkerLayer.hidden = !isVisible;
        roomMarkerElements.forEach(({ element, floor }) => {
            element.hidden = !isVisible || floor !== activeFloor;
        });
        if (!isVisible || !modelFrame || !roomMarkerLayer) return;

        const rooms = mappedRoomsByFloor[activeFloor];
        roomGuideHeading.textContent = activeFloor === 1 ? 'Ground-floor rooms' : 'Second-floor rooms';
        roomGuideNote.hidden = activeFloor !== 2;
        roomGuideNote.textContent = activeFloor === 2
            ? 'Room 212 is listed in the room guide, but its position is not shown on the supplied plan.'
            : '';
        const frameRect = modelFrame.getBoundingClientRect();
        const canvasRect = canvas.getBoundingClientRect();
        roomMarkerElements.forEach(({ element, floor, number, position }) => {
            if (floor !== activeFloor) return;
            const projected = toViewerPosition(position).project(camera);
            const onScreen = projected.z >= -1 && projected.z <= 1
                && projected.x >= -1 && projected.x <= 1
                && projected.y >= -1 && projected.y <= 1;
            element.hidden = !onScreen;
            if (!onScreen) return;

            element.style.left = `${canvasRect.left - frameRect.left + (projected.x * 0.5 + 0.5) * canvasRect.width}px`;
            element.style.top = `${canvasRect.top - frameRect.top + (-projected.y * 0.5 + 0.5) * canvasRect.height}px`;
            element.classList.toggle('is-active', activeModel === `room${number}`);
        });

        roomGuideButtons.forEach((button, number) => {
            button.hidden = !Object.prototype.hasOwnProperty.call(rooms, number);
            button.classList.toggle('is-active', activeModel === `room${number}`);
        });
    }

    function activateModelView(key, config, displayLabel) {
        activeModel = key;
        maxCameraDistance = Math.max(
            minCameraDistance * 2,
            defaultCameraDistance * (key === 'campus' ? campusOverviewDistanceRatio * campusMaxZoomOutRatio : 3.5)
        );
        defaultCameraAzimuth = key === 'campus' ? 0.18 : Math.PI / 5;
        cameraAzimuth = defaultCameraAzimuth;
        defaultCameraElevation = key === 'campus' ? 0.45 : 0.5;
        cameraElevation = defaultCameraElevation;

        const floorView = config.floor ? floorViews[config.floor] : null;
        const mappedRoom = getMappedRoomData(config.label);
        const focus = config.focus || (mappedRoom && mappedRoom.data.focus) || (floorView && floorView.focus);
        cameraTarget.copy(focus ? toViewerPosition(focus) : modelGroup.position);
        activeViewDistance = config.distance || (mappedRoom ? 14 : null) || (floorView && floorView.distance)
            || (key === 'campus' ? defaultCameraDistance * campusOverviewDistanceRatio : defaultCameraDistance);
        targetCameraDistance = clamp(activeViewDistance, minCameraDistance, maxCameraDistance);
        cameraDistance = targetCameraDistance;
        activeViewDistance = targetCameraDistance;
        syncZoomSlider();

        if (modelLabel) modelLabel.textContent = displayLabel;
        if (navigationStatus) {
            const instruction = key === 'floor1'
                ? 'select a room below or drag to rotate 360°'
                : 'drag to rotate 360°';
            navigationStatus.textContent = `${displayLabel} · ${instruction}`;
        }
        const roomMatch = key.match(/^room(\d+)$/);
        const isFacilityView = key !== 'campus' && !/^floor\d+$/.test(key);
        window.dispatchEvent(new CustomEvent('campus:facility-selected', {
            detail: {
                facilityName: isFacilityView ? (roomMatch ? `Room ${roomMatch[1]}` : displayLabel) : ''
            }
        }));
        updateRoomLabels();
        render();
    }

    function disposeModel(object) {
        object.traverse(node => {
            if (!node.isMesh) return;
            if (node.geometry) node.geometry.dispose();
            const materials = Array.isArray(node.material) ? node.material : [node.material];
            materials.forEach(material => {
                if (!material) return;
                Object.keys(material).forEach(key => {
                    const value = material[key];
                    if (value && value.isTexture) value.dispose();
                });
                material.dispose();
            });
        });
    }

    function loadModel(key) {
        const config = models[key];
        if (!config) return;
        const displayLabel = getModelDisplayLabel(config);

        if (model && loadedSource === config.src) {
            activateModelView(key, config, displayLabel);
            return;
        }

        const currentRequestId = ++requestId;
        if (navigationStatus) navigationStatus.textContent = `Loading ${displayLabel}…`;
        if (modelLoading) {
            modelLoading.innerHTML = '<span class="model-loading-spinner" aria-hidden="true"></span><span class="model-loading-copy"><strong>Preparing the campus</strong><small>Loading the interactive 3D guide</small></span>';
            modelLoading.classList.remove('is-hidden');
        }

        loader.load(config.src, gltf => {
            if (currentRequestId !== requestId) {
                disposeModel(gltf.scene);
                return;
            }

            const nextModel = gltf.scene;
            const box = new THREE.Box3().setFromObject(nextModel);
            const center = box.getCenter(new THREE.Vector3());
            const size = box.getSize(new THREE.Vector3());
            const maxDimension = Math.max(size.x, size.y, size.z);
            if (!Number.isFinite(maxDimension) || maxDimension <= 0) {
                if (navigationStatus) navigationStatus.textContent = `Could not display ${displayLabel}.`;
                if (modelLoading) modelLoading.classList.add('is-hidden');
                return;
            }

            const scale = 50 / maxDimension;
            const centeredModel = new THREE.Group();
            centeredModel.scale.setScalar(scale);
            centeredModel.position.copy(center).multiplyScalar(-scale);
            centeredModel.add(nextModel);
            sourceCenter.copy(center);
            sourceScale = scale;
            modelHalfExtents.set(size.x * scale / 2, size.y * scale / 2, size.z * scale / 2);
            centeredModel.traverse(node => {
                if (!node.isMesh) return;
                node.castShadow = true;
                node.receiveShadow = true;
            });

            if (model) {
                modelGroup.remove(model);
                disposeModel(model);
            }
            model = centeredModel;
            loadedSource = config.src;
            modelGroup.add(model);
            defaultCameraAzimuth = key === 'campus' ? 0.18 : Math.PI / 5;
            defaultCameraElevation = key === 'campus' ? 0.45 : 0.5;
            updateCameraFit();
            activateModelView(key, config, displayLabel);
            if (modelLoading) modelLoading.classList.add('is-hidden');
            if (pendingRoute) {
                const route = pendingRoute;
                pendingRoute = null;
                beginGuidedRoute(route);
            }
        }, undefined, error => {
            if (currentRequestId !== requestId) return;
            console.warn(`3D model load error (${config.src}):`, error);
            if (navigationStatus) navigationStatus.textContent = `Could not load ${displayLabel}. Please try again.`;
            if (modelLoading) modelLoading.classList.add('is-hidden');
        });
    }

    window.CampusModelViewer = {
        isRoomAvailable(room) {
            return findRoomModel(room) !== null;
        },
        hasMappedWalkthroughRoute(room) {
            return getMappedRoomData(room) !== null;
        },
        hasPreciseLocation(room) {
            const modelKey = findRoomModel(room);
            return Boolean(modelKey && (models[modelKey].focus || getMappedRoomData(room)));
        },
        showRoom(room) {
            const modelKey = findRoomModel(room);
            if (!modelKey) {
                if (navigationStatus) navigationStatus.textContent = `No 3D model is available for ${String(room || 'that room')} yet.`;
                return false;
            }
            exitWalkthrough(false);
            clearRoute();
            loadModel(modelKey);
            return true;
        },
        startGuidedRoute(room, origin) {
            return startGuidedRoute(room, origin);
        },
        showCampus() {
            exitWalkthrough(false);
            clearRoute();
            loadModel('campus');
        }
    };

    if (walkthroughExit) {
        walkthroughExit.addEventListener('click', () => exitWalkthrough(true));
    }

    if (modelFrame) {
        const controls = document.createElement('div');
        controls.className = 'model-zoom-controls';

        const zoomOut = document.createElement('button');
        zoomOut.className = 'zoom-btn zoom-out';
        zoomOut.type = 'button';
        zoomOut.title = 'Zoom out';
        zoomOut.setAttribute('aria-label', 'Zoom out');
        zoomOut.innerHTML = '<i class="fa-solid fa-minus"></i>';

        zoomSlider = document.createElement('input');
        zoomSlider.type = 'range';
        zoomSlider.min = '0';
        zoomSlider.max = '100';
        zoomSlider.value = '50';
        zoomSlider.className = 'zoom-slider';
        zoomSlider.setAttribute('aria-label', '3D view zoom');

        const zoomIn = document.createElement('button');
        zoomIn.className = 'zoom-btn zoom-in';
        zoomIn.type = 'button';
        zoomIn.title = 'Zoom in';
        zoomIn.setAttribute('aria-label', 'Zoom in');
        zoomIn.innerHTML = '<i class="fa-solid fa-plus"></i>';

        const reset = document.createElement('button');
        reset.className = 'model-reset-btn';
        reset.type = 'button';
        reset.title = 'Reset 3D view';
        reset.setAttribute('aria-label', 'Reset 3D view');
        reset.innerHTML = '<i class="fa-solid fa-crosshairs"></i>';

        controls.append(zoomOut, zoomSlider, zoomIn, reset);
        modelFrame.appendChild(controls);

        zoomSlider.addEventListener('input', () => {
            const t = Number(zoomSlider.value) / 100;
            setZoom(maxCameraDistance * Math.pow(minCameraDistance / maxCameraDistance, t));
        });
        zoomIn.addEventListener('click', () => setZoom(targetCameraDistance * 0.85));
        zoomOut.addEventListener('click', () => setZoom(targetCameraDistance / 0.85));
        reset.addEventListener('click', () => {
            cameraAzimuth = defaultCameraAzimuth;
            cameraElevation = defaultCameraElevation;
            setZoom(activeViewDistance);
        });
    }

    window.addEventListener('campus:model-open', () => {
        exitWalkthrough(false);
        clearRoute();
        if (!model || activeModel !== 'campus') {
            loadModel('campus');
            return;
        }
        cameraAzimuth = defaultCameraAzimuth;
        cameraElevation = defaultCameraElevation;
        setZoom(activeViewDistance);
    });
    window.addEventListener('campus:model-close', () => {
        exitWalkthrough(false);
        clearRoute();
    });

    canvas.addEventListener('pointerdown', event => {
        if (event.button !== 0 || dragPointerId !== null) return;
        dragPointerId = event.pointerId;
        previousPointerX = event.clientX;
        previousPointerY = event.clientY;
        canvas.classList.add('is-dragging');
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', event => {
        if (event.pointerId !== dragPointerId) return;
        const deltaX = event.clientX - previousPointerX;
        const deltaY = event.clientY - previousPointerY;
        if (walkthroughMode) {
            walkthroughYawOffset -= deltaX * 0.005;
            walkthroughPitch = clamp(walkthroughPitch + deltaY * 0.004, -0.9, 0.9);
        } else {
            cameraAzimuth -= deltaX * 0.008;
            cameraElevation = clamp(cameraElevation + deltaY * 0.006, -0.5, 1.25);
        }
        previousPointerX = event.clientX;
        previousPointerY = event.clientY;
        render();
    });
    function stopOrbit(event) {
        if (event.pointerId !== dragPointerId) return;
        dragPointerId = null;
        canvas.classList.remove('is-dragging');
        if (canvas.hasPointerCapture(event.pointerId)) canvas.releasePointerCapture(event.pointerId);
    }
    canvas.addEventListener('pointerup', stopOrbit);
    canvas.addEventListener('pointercancel', stopOrbit);
    document.addEventListener('keydown', event => {
        if (!walkthroughMode || !activeRouteCurve) return;
        const target = event.target;
        if (target instanceof Element && target.closest('input, textarea, select, [contenteditable="true"]')) return;
        const key = event.key.toLowerCase();
        if (key === 'w' || key === 'arrowup') {
            event.preventDefault();
            setWalkDirection(1);
        } else if (key === 's' || key === 'arrowdown') {
            event.preventDefault();
            setWalkDirection(-1);
        }
    });
    document.addEventListener('keyup', event => {
        if (!walkthroughMode) return;
        const key = event.key.toLowerCase();
        if (key === 'w' || key === 'arrowup' || key === 's' || key === 'arrowdown') {
            setWalkDirection(0);
        }
    });
    window.addEventListener('blur', () => setWalkDirection(0));
    canvas.addEventListener('wheel', event => {
        event.preventDefault();
        if (walkthroughMode) return;
        setZoom(targetCameraDistance * Math.exp(Math.sign(event.deltaY) * 0.12));
    }, { passive: false });

    function resize() {
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        if (!width || !height) return false;
        if (canvasWidth !== width || canvasHeight !== height) {
            const aspectChanged = camera.aspect !== width / height;
            canvasWidth = width;
            canvasHeight = height;
            renderer.setSize(width, height, false);
            camera.aspect = width / height;
            camera.updateProjectionMatrix();
            if (aspectChanged && model) updateCameraFit();
        }
        return true;
    }

    function render() {
        if (renderFrame !== null) return;
        renderFrame = requestAnimationFrame(() => {
            renderFrame = null;
            if (!resize()) return;

            if (walkthroughMode) {
                updateWalkthroughCamera(performance.now());
            } else {
                cameraDistance += (targetCameraDistance - cameraDistance) * 0.12;
                if (Math.abs(targetCameraDistance - cameraDistance) < 0.01) cameraDistance = targetCameraDistance;
                updateCamera();
            }
            renderer.render(scene, camera);
            updateRoomLabels();

            if ((walkthroughMode && (
                walkDirection !== 0
                || walkStepRemaining > 0
                || Math.abs(walkSpeed) > 0.001
                || Math.abs(angleDifference(walkthroughYaw, walkthroughYawTarget)) > 0.001
            ))
                || (!walkthroughMode && cameraDistance !== targetCameraDistance)) {
                render();
            }
        });
    }

    if (window.ResizeObserver) {
        new ResizeObserver(render).observe(canvas);
    } else {
        window.addEventListener('resize', render);
    }
    if (canvas.dataset.lazy !== 'true') loadModel('campus');
    render();
})();
