import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const container = document.getElementById('gallery3d-viewport');
const loaderEl = document.getElementById('g3d-loader');
const infoCard = document.getElementById('g3d-info-card');
const counterEl = document.getElementById('g3d-counter');
const artworks = Array.isArray(window.GALLERY_ARTWORKS) ? window.GALLERY_ARTWORKS : [];

if (container && !artworks.length) {
  if (loaderEl) {
    loaderEl.innerHTML = '<div class="g3d-empty"><p>The gallery walls are waiting for their first artwork.</p><a class="btn-pill btn-pill-dark" href="profile.php">Submit an artwork <span aria-hidden="true">→</span></a></div>';
  }
}

if (container && artworks.length) {
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
  } catch (e) {
    if (loaderEl) {
      loaderEl.innerHTML = '<p style="color:#6e6a63;text-align:center;padding:24px;">WebGL is unavailable in this browser. <a href="artwork.php" style="text-decoration:underline;color:#141413;">Browse the 2D collection instead.</a></p>';
    }
  }

  if (renderer) {
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.04;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    container.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0xeeebe4);
    scene.fog = new THREE.Fog(0xeeebe4, 24, 52);

    const camera = new THREE.PerspectiveCamera(50, window.innerWidth / window.innerHeight, 0.1, 80);
    camera.position.set(0, 2.0, 9.2);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.maxPolarAngle = Math.PI * 0.52;
    controls.minPolarAngle = Math.PI * 0.2;
    controls.minDistance = 1.4;
    controls.maxDistance = 16;
    controls.target.set(0, 1.8, 0);

    // Room dimensions (minimalist airy museum hall)
    const roomW = 20;
    const roomD = 18;
    const roomH = 5.4;

    // Procedural subtle oak plank floor texture
    function makeOakFloorTexture() {
      const c = document.createElement('canvas');
      c.width = 512;
      c.height = 512;
      const ctx = c.getContext('2d');
      ctx.fillStyle = '#d6c7b0';
      ctx.fillRect(0, 0, 512, 512);

      const plankH = 64;
      for (let y = 0; y < 512; y += plankH) {
        const tone = 205 + Math.floor((Math.sin(y * 0.7) * 0.5 + 0.5) * 18);
        ctx.fillStyle = `rgb(${tone}, ${tone - 16}, ${tone - 38})`;
        ctx.fillRect(0, y, 512, plankH - 1);

        // Subtle grain lines
        ctx.strokeStyle = 'rgba(130, 105, 75, 0.12)';
        ctx.lineWidth = 1;
        for (let g = 0; g < 6; g++) {
          const gy = y + 8 + g * 9;
          ctx.beginPath();
          ctx.moveTo(0, gy);
          ctx.lineTo(512, gy + (Math.random() - 0.5) * 2);
          ctx.stroke();
        }
        // Plank joint
        const jx = ((y / plankH) * 173 + 90) % 512;
        ctx.fillStyle = 'rgba(110, 88, 62, 0.25)';
        ctx.fillRect(jx, y, 1.5, plankH);
      }
      const tex = new THREE.CanvasTexture(c);
      tex.wrapS = tex.wrapT = THREE.RepeatWrapping;
      tex.repeat.set(5, 4.5);
      tex.colorSpace = THREE.SRGBColorSpace;
      return tex;
    }

    // Minimalist wall plaque texture generator
    function makePlaqueTexture(title, artist, year) {
      const c = document.createElement('canvas');
      c.width = 512;
      c.height = 160;
      const ctx = c.getContext('2d');
      ctx.fillStyle = '#fbfaf7';
      ctx.fillRect(0, 0, 512, 160);
      ctx.strokeStyle = '#ded9cf';
      ctx.lineWidth = 3;
      ctx.strokeRect(2, 2, 508, 156);

      ctx.fillStyle = '#181715';
      ctx.font = '500 32px Georgia, serif';
      ctx.fillText(title.length > 26 ? title.slice(0, 25) + '…' : title, 28, 64);

      ctx.fillStyle = '#6e6a63';
      ctx.font = '400 22px Inter, Arial, sans-serif';
      ctx.fillText(`${artist}${year ? ' · ' + year : ''}`, 28, 110);

      const tex = new THREE.CanvasTexture(c);
      tex.colorSpace = THREE.SRGBColorSpace;
      return tex;
    }

    // Materials
    const wallMat = new THREE.MeshStandardMaterial({ color: 0xf7f5f0, roughness: 0.94, metalness: 0 });
    const ceilingMat = new THREE.MeshStandardMaterial({ color: 0xfbfaf7, roughness: 0.96, metalness: 0 });
    const baseboardMat = new THREE.MeshStandardMaterial({ color: 0xe2ddd4, roughness: 0.85, metalness: 0 });
    const floorMat = new THREE.MeshStandardMaterial({ map: makeOakFloorTexture(), roughness: 0.56, metalness: 0.04 });
    const frameMat = new THREE.MeshStandardMaterial({ color: 0x1a1917, roughness: 0.45, metalness: 0.12 });
    const matBoardMat = new THREE.MeshStandardMaterial({ color: 0xfaf8f3, roughness: 0.92, metalness: 0 });
    const woodBenchMat = new THREE.MeshStandardMaterial({ color: 0x8d6c49, roughness: 0.52, metalness: 0.06 });
    const legMat = new THREE.MeshStandardMaterial({ color: 0x1d1c1a, roughness: 0.4, metalness: 0.6 });

    // Floor & Ceiling
    const floor = new THREE.Mesh(new THREE.PlaneGeometry(roomW, roomD), floorMat);
    floor.rotation.x = -Math.PI / 2;
    floor.receiveShadow = true;
    scene.add(floor);

    const ceiling = new THREE.Mesh(new THREE.PlaneGeometry(roomW, roomD), ceilingMat);
    ceiling.rotation.x = Math.PI / 2;
    ceiling.position.y = roomH;
    scene.add(ceiling);

    // Skylight recessed glow panel
    const skylightMat = new THREE.MeshBasicMaterial({ color: 0xfffdf8 });
    const skylight = new THREE.Mesh(new THREE.PlaneGeometry(11.5, 8.5), skylightMat);
    skylight.rotation.x = Math.PI / 2;
    skylight.position.y = roomH - 0.03;
    scene.add(skylight);

    // Perimeter Walls
    const wallSpecs = [
      { w: roomW, pos: [0, roomH / 2, -roomD / 2], ry: 0 },           // North (back)
      { w: roomW, pos: [0, roomH / 2, roomD / 2], ry: Math.PI },      // South (front)
      { w: roomD, pos: [-roomW / 2, roomH / 2, 0], ry: Math.PI / 2 }, // West
      { w: roomD, pos: [roomW / 2, roomH / 2, 0], ry: -Math.PI / 2 }, // East
    ];

    wallSpecs.forEach((ws) => {
      const wall = new THREE.Mesh(new THREE.PlaneGeometry(ws.w, roomH), wallMat);
      wall.position.set(...ws.pos);
      wall.rotation.y = ws.ry;
      wall.receiveShadow = true;
      scene.add(wall);

      const baseboard = new THREE.Mesh(new THREE.BoxGeometry(ws.w, 0.16, 0.06), baseboardMat);
      baseboard.position.set(ws.pos[0], 0.08, ws.pos[2]);
      baseboard.rotation.y = ws.ry;
      scene.add(baseboard);
    });

    // Minimalist wooden museum bench in center
    const bench = new THREE.Group();
    const benchTop = new THREE.Mesh(new THREE.BoxGeometry(3.6, 0.14, 0.95), woodBenchMat);
    benchTop.position.y = 0.52;
    benchTop.castShadow = true;
    benchTop.receiveShadow = true;
    bench.add(benchTop);

    [-1.4, 1.4].forEach((lx) => {
      const leg = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.46, 0.72), legMat);
      leg.position.set(lx, 0.23, 0);
      leg.castShadow = true;
      bench.add(leg);
    });
    scene.add(bench);

    // Subtle brass sculptural centerpiece on a plinth inside the hall? Keep it super calm & spacious: just the bench + sleek lighting track!
    const trackGeo = new THREE.BoxGeometry(roomW - 5, 0.05, 0.08);
    [-roomD / 2 + 2.2, roomD / 2 - 2.2].forEach((tz) => {
      const track = new THREE.Mesh(trackGeo, legMat);
      track.position.set(0, roomH - 0.18, tz);
      scene.add(track);
    });

    // Lighting (Daylight default + Evening Warm mood toggle)
    const hemiLight = new THREE.HemisphereLight(0xfffef9, 0xd8d0c2, 1.15);
    scene.add(hemiLight);

    const sunLight = new THREE.DirectionalLight(0xfff8ec, 0.85);
    sunLight.position.set(4, 9, 5);
    sunLight.castShadow = true;
    sunLight.shadow.mapSize.set(1024, 1024);
    scene.add(sunLight);

    const wallSpots = [];

    // Compute balanced wall hanging slots around all 4 walls
    const wallSlots = [
      // North wall (5 slots)
      ...[-8, -4, 0, 4, 8].map((x) => ({ pos: [x, 2.15, -roomD / 2 + 0.08], ry: 0 })),
      // East wall (4 slots)
      ...[-6.3, -2.1, 2.1, 6.3].map((z) => ({ pos: [roomW / 2 - 0.08, 2.15, z], ry: -Math.PI / 2 })),
      // South wall (4 slots)
      ...[6.3, 2.1, -2.1, -6.3].map((x) => ({ pos: [x, 2.15, roomD / 2 - 0.08], ry: Math.PI })),
      // West wall (4 slots)
      ...[6.3, 2.1, -2.1, -6.3].map((z) => ({ pos: [-roomW / 2 + 0.08, 2.15, z], ry: Math.PI / 2 })),
    ];

    const texLoader = new THREE.TextureLoader();
    const artworkMeshes = [];
    const artworkStations = [];
    let loadedCount = 0;
    const totalToLoad = Math.min(artworks.length, wallSlots.length);

    function markLoaded() {
      loadedCount += 1;
      if (loadedCount >= totalToLoad && loaderEl) {
        setTimeout(() => loaderEl.classList.add('is-done'), 260);
      }
    }

    // Fallback timeout so loader never hangs
    setTimeout(() => { if (loaderEl) loaderEl.classList.add('is-done'); }, 4500);

    artworks.slice(0, wallSlots.length).forEach((art, idx) => {
      const slot = wallSlots[idx];
      const group = new THREE.Group();
      group.position.set(...slot.pos);
      group.rotation.y = slot.ry;

      const defaultW = 2.05;
      const defaultH = 2.25;

      const outerFrame = new THREE.Mesh(
        new THREE.BoxGeometry(defaultW + 0.16, defaultH + 0.16, 0.11),
        frameMat
      );
      outerFrame.castShadow = true;
      outerFrame.receiveShadow = true;
      group.add(outerFrame);

      const matBoard = new THREE.Mesh(
        new THREE.BoxGeometry(defaultW + 0.02, defaultH + 0.02, 0.018),
        matBoardMat
      );
      matBoard.position.z = 0.056;
      group.add(matBoard);

      const artMat = new THREE.MeshStandardMaterial({ color: 0xe6e1d7, roughness: 0.62, metalness: 0.02 });
      const canvasMesh = new THREE.Mesh(new THREE.PlaneGeometry(defaultW - 0.12, defaultH - 0.12), artMat);
      canvasMesh.position.z = 0.068;
      canvasMesh.userData.stationIndex = idx;
      group.add(canvasMesh);

      // Wall plaque beside/below artwork
      const plaque = new THREE.Mesh(
        new THREE.PlaneGeometry(0.68, 0.21),
        new THREE.MeshStandardMaterial({ map: makePlaqueTexture(art.title, art.artist, art.year), roughness: 0.9 })
      );
      plaque.position.set(0, -1.48, 0.012);
      group.add(plaque);

      // Subtle museum track spotlight for this painting
      const normal = new THREE.Vector3(0, 0, 1).applyAxisAngle(new THREE.Vector3(0, 1, 0), slot.ry);
      const spot = new THREE.SpotLight(0xfff4e0, 4.2, 10, Math.PI / 4.2, 0.75, 1.5);
      spot.position.set(
        slot.pos[0] + normal.x * 2.1,
        roomH - 0.35,
        slot.pos[2] + normal.z * 2.1
      );
      spot.target.position.set(...slot.pos);
      scene.add(spot);
      scene.add(spot.target);
      wallSpots.push(spot);

      scene.add(group);
      artworkMeshes.push(canvasMesh);
      artworkMeshes.push(outerFrame);
      outerFrame.userData.stationIndex = idx;

      const focusPos = new THREE.Vector3(
        slot.pos[0] + normal.x * 4.25,
        2.05,
        slot.pos[2] + normal.z * 4.25
      );
      const targetPos = new THREE.Vector3(slot.pos[0], 2.05, slot.pos[2]);

      artworkStations.push({ art, focusPos, targetPos, group });

      texLoader.load(
        art.image_url,
        (tex) => {
          tex.colorSpace = THREE.SRGBColorSpace;
          tex.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
          artMat.color.setHex(0xffffff);
          artMat.map = tex;
          artMat.needsUpdate = true;

          // Resize frame cleanly to preserve original image aspect ratio
          const img = tex.image;
          if (img && img.width && img.height) {
            const ratio = img.width / img.height;
            let fw = 2.0;
            let fh = fw / ratio;
            if (fh > 2.4) {
              fh = 2.4;
              fw = fh * ratio;
            }
            if (fw > 2.7) {
              fw = 2.7;
              fh = fw / ratio;
            }
            outerFrame.geometry.dispose();
            outerFrame.geometry = new THREE.BoxGeometry(fw + 0.16, fh + 0.16, 0.11);
            matBoard.geometry.dispose();
            matBoard.geometry = new THREE.BoxGeometry(fw + 0.02, fh + 0.02, 0.018);
            canvasMesh.geometry.dispose();
            canvasMesh.geometry = new THREE.PlaneGeometry(fw - 0.12, fh - 0.12);
            plaque.position.y = -(fh / 2) - 0.28;
          }
          markLoaded();
        },
        undefined,
        () => markLoaded()
      );
    });

    // Camera transition state
    let activeIndex = -1;
    let camGoal = null;
    let targetGoal = null;

    function updateInfoCard(idx) {
      if (!infoCard) return;
      if (idx < 0 || !artworkStations[idx]) {
        infoCard.classList.add('is-hidden');
        if (counterEl) counterEl.textContent = 'Overview';
        return;
      }
      const { art } = artworkStations[idx];
      document.getElementById('g3d-meta').textContent = `${art.category}${art.year ? ' · ' + art.year : ''}`;
      document.getElementById('g3d-title').textContent = art.title;
      document.getElementById('g3d-artist').textContent = `${art.artist} — $${Number(art.price).toLocaleString()}`;
      document.getElementById('g3d-desc').textContent = art.short_description || '';
      document.getElementById('g3d-detail-link').href = `view-artwork.php?id=${art.id}`;

      const likeBtn = document.getElementById('g3d-like-btn');
      const likeCount = document.getElementById('g3d-like-count');
      if (likeBtn && likeCount) {
        likeBtn.dataset.likeId = art.id;
        likeBtn.classList.toggle('is-liked', !!art.liked);
        likeBtn.setAttribute('aria-pressed', art.liked ? 'true' : 'false');
        likeBtn.setAttribute('aria-label', `${art.liked ? 'Remove' : 'Save'} ${art.title}`);
        likeBtn.title = art.liked ? 'Remove from saved works' : 'Save this artwork';
        likeCount.dataset.likeCount = art.id;
        likeCount.textContent = art.likes_count || 0;
      }

      if (counterEl) counterEl.textContent = `${idx + 1} / ${artworkStations.length}`;
      infoCard.classList.remove('is-hidden');
    }

    // Keep in-memory station like state synchronized when user toggles inside 3D view
    window.addEventListener('gallery:like-updated', (e) => {
      const { artId, liked, likes } = e.detail || {};
      const st = artworkStations.find((s) => s.art.id === artId);
      if (st) {
        st.art.liked = liked;
        st.art.likes_count = likes;
      }
    });

    function focusStation(idx) {
      if (idx < 0) {
        activeIndex = -1;
        camGoal = new THREE.Vector3(0, 2.3, 8.6);
        targetGoal = new THREE.Vector3(0, 1.85, -3.5);
        updateInfoCard(-1);
        return;
      }
      activeIndex = (idx + artworkStations.length) % artworkStations.length;
      const st = artworkStations[activeIndex];
      // Step back in portrait viewports so wide works still fit in frame.
      const aspect = window.innerWidth / Math.max(window.innerHeight, 1);
      const distanceScale = aspect < 0.72 ? 1.6 : aspect < 1.0 ? 1.25 : 1;
      camGoal = st.targetPos.clone().add(st.focusPos.clone().sub(st.targetPos).multiplyScalar(distanceScale));
      targetGoal = st.targetPos.clone();
      updateInfoCard(activeIndex);
    }

    // Raycast click to focus any framed artwork
    const raycaster = new THREE.Raycaster();
    const pointer = new THREE.Vector2();
    let downPos = { x: 0, y: 0 };

    renderer.domElement.addEventListener('pointerdown', (e) => {
      downPos = { x: e.clientX, y: e.clientY };
      camGoal = null;
      targetGoal = null;
    });

    renderer.domElement.addEventListener('pointerup', (e) => {
      const dist = Math.hypot(e.clientX - downPos.x, e.clientY - downPos.y);
      if (dist > 6) return; // user dragged to orbit
      pointer.x = (e.clientX / window.innerWidth) * 2 - 1;
      pointer.y = -(e.clientY / window.innerHeight) * 2 + 1;
      raycaster.setFromCamera(pointer, camera);
      const hits = raycaster.intersectObjects(artworkMeshes, false);
      if (hits.length > 0 && hits[0].object.userData.stationIndex !== undefined) {
        focusStation(hits[0].object.userData.stationIndex);
      }
    });

    renderer.domElement.addEventListener('pointermove', (e) => {
      pointer.x = (e.clientX / window.innerWidth) * 2 - 1;
      pointer.y = -(e.clientY / window.innerHeight) * 2 + 1;
      raycaster.setFromCamera(pointer, camera);
      const hits = raycaster.intersectObjects(artworkMeshes, false);
      renderer.domElement.style.cursor = hits.length > 0 ? 'pointer' : 'grab';
    });

    // Controls bar buttons
    document.getElementById('g3d-prev')?.addEventListener('click', () => {
      focusStation(activeIndex < 0 ? artworkStations.length - 1 : activeIndex - 1);
    });
    document.getElementById('g3d-next')?.addEventListener('click', () => {
      focusStation(activeIndex < 0 ? 0 : activeIndex + 1);
    });
    document.getElementById('g3d-overview')?.addEventListener('click', () => focusStation(-1));

    // Lighting mood toggle
    const dayBtn = document.getElementById('g3d-mood-day');
    const eveningBtn = document.getElementById('g3d-mood-evening');
    function setMood(mood) {
      const isEvening = mood === 'evening';
      dayBtn?.classList.toggle('is-active', !isEvening);
      eveningBtn?.classList.toggle('is-active', isEvening);
      dayBtn?.setAttribute('aria-pressed', isEvening ? 'false' : 'true');
      eveningBtn?.setAttribute('aria-pressed', isEvening ? 'true' : 'false');
      scene.background.setHex(isEvening ? 0x1e1b18 : 0xeeebe4);
      scene.fog.color.setHex(isEvening ? 0x1e1b18 : 0xeeebe4);
      hemiLight.intensity = isEvening ? 0.35 : 1.15;
      sunLight.intensity = isEvening ? 0.18 : 0.85;
      skylightMat.color.setHex(isEvening ? 0x2c2823 : 0xfffdf8);
      wallMat.color.setHex(isEvening ? 0x3b352f : 0xf7f5f0);
      wallSpots.forEach((s) => {
        s.intensity = isEvening ? 14 : 4.2;
        s.color.setHex(isEvening ? 0xffdfb0 : 0xfff4e0);
      });
      renderer.toneMappingExposure = isEvening ? 1.18 : 1.04;
    }
    dayBtn?.addEventListener('click', () => setMood('day'));
    eveningBtn?.addEventListener('click', () => setMood('evening'));

    // Keyboard navigation
    window.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight') focusStation(activeIndex < 0 ? 0 : activeIndex + 1);
      if (e.key === 'ArrowLeft') focusStation(activeIndex < 0 ? artworkStations.length - 1 : activeIndex - 1);
      if (e.key === 'Escape') focusStation(-1);
    });

    window.addEventListener('resize', () => {
      camera.aspect = window.innerWidth / window.innerHeight;
      camera.updateProjectionMatrix();
      renderer.setSize(window.innerWidth, window.innerHeight);
    });

    // Open on a deep-linked artwork when valid, otherwise on the first work.
    const requestedId = Number(window.GALLERY_FOCUS_ID) || 0;
    const requestedIndex = artworkStations.findIndex((station) => station.art.id === requestedId);
    focusStation(requestedIndex >= 0 ? requestedIndex : 0);

    function animate() {
      requestAnimationFrame(animate);
      if (camGoal && targetGoal) {
        camera.position.lerp(camGoal, 0.06);
        controls.target.lerp(targetGoal, 0.06);
        if (camera.position.distanceTo(camGoal) < 0.03 && controls.target.distanceTo(targetGoal) < 0.03) {
          camGoal = null;
          targetGoal = null;
        }
      }
      controls.update();
      renderer.render(scene, camera);
    }
    animate();
  }
}
