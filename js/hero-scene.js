import * as THREE from 'three';

const canvas = document.getElementById('hero-canvas');
if (canvas) {
  const artData = Array.isArray(window.HERO_ARTWORKS) ? window.HERO_ARTWORKS.slice(0, 3) : [];
  let renderer;

  try {
    renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
  } catch (err) {
    canvas.style.display = 'none';
  }

  if (renderer) {
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.08;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(34, 1, 0.1, 60);
    camera.position.set(0, 0.25, 7.2);

    // Calm gallery lighting
    const hemi = new THREE.HemisphereLight(0xfffdf9, 0xd9d2c5, 1.35);
    scene.add(hemi);

    const keyLight = new THREE.DirectionalLight(0xfff7ea, 1.65);
    keyLight.position.set(4.5, 6.5, 5.5);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.set(1024, 1024);
    keyLight.shadow.radius = 4;
    keyLight.shadow.bias = -0.0005;
    scene.add(keyLight);

    const rimLight = new THREE.DirectionalLight(0xe2e8f0, 0.65);
    rimLight.position.set(-5, 3, -4);
    scene.add(rimLight);

    const root = new THREE.Group();
    scene.add(root);

    // Minimalist architectural ring pedestal beneath the floating frames
    const ringGeo = new THREE.TorusGeometry(2.35, 0.018, 16, 96);
    const brassMat = new THREE.MeshStandardMaterial({
      color: 0xb28b5b,
      roughness: 0.32,
      metalness: 0.78,
    });
    const ring = new THREE.Mesh(ringGeo, brassMat);
    ring.rotation.x = Math.PI / 2;
    ring.position.y = -2.05;
    root.add(ring);

    const plinthGeo = new THREE.CylinderGeometry(2.35, 2.45, 0.06, 64);
    const plinthMat = new THREE.MeshStandardMaterial({
      color: 0xf1ede5,
      roughness: 0.88,
      metalness: 0.02,
    });
    const plinth = new THREE.Mesh(plinthGeo, plinthMat);
    plinth.position.y = -2.14;
    plinth.receiveShadow = true;
    root.add(plinth);

    // Helper to build a refined museum-framed canvas mesh
    const loader = new THREE.TextureLoader();
    const frameConfigs = [
      { pos: new THREE.Vector3(0, 0.15, 0.55), rotY: 0, width: 2.05, height: 2.65, phase: 0 },
      { pos: new THREE.Vector3(-2.15, -0.1, -0.95), rotY: 0.52, width: 1.55, height: 2.0, phase: 2.1 },
      { pos: new THREE.Vector3(2.15, 0.05, -0.95), rotY: -0.52, width: 1.55, height: 2.0, phase: 4.2 },
    ];

    const darkFrameMat = new THREE.MeshStandardMaterial({ color: 0x1d1c1a, roughness: 0.42, metalness: 0.12 });
    const oakFrameMat = new THREE.MeshStandardMaterial({ color: 0x9b7953, roughness: 0.58, metalness: 0.08 });
    const matBoardMat = new THREE.MeshStandardMaterial({ color: 0xfaf8f3, roughness: 0.92, metalness: 0 });
    const frames = [];

    frameConfigs.forEach((cfg, idx) => {
      const group = new THREE.Group();
      const art = artData[idx] || { image_url: 'images/a2.jpg', title: 'Featured Work' };

      const frameOuter = new THREE.Mesh(
        new THREE.BoxGeometry(cfg.width + 0.14, cfg.height + 0.14, 0.11),
        idx === 0 ? darkFrameMat : oakFrameMat
      );
      frameOuter.castShadow = true;
      frameOuter.receiveShadow = true;
      group.add(frameOuter);

      const matBoard = new THREE.Mesh(
        new THREE.BoxGeometry(cfg.width + 0.02, cfg.height + 0.02, 0.015),
        matBoardMat
      );
      matBoard.position.z = 0.056;
      group.add(matBoard);

      const artMat = new THREE.MeshStandardMaterial({ color: 0xded9cf, roughness: 0.65, metalness: 0.02 });
      const artMesh = new THREE.Mesh(new THREE.PlaneGeometry(cfg.width - 0.14, cfg.height - 0.14), artMat);
      artMesh.position.z = 0.066;
      group.add(artMesh);

      loader.load(art.image_url, (tex) => {
        tex.colorSpace = THREE.SRGBColorSpace;
        tex.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
        artMat.color.setHex(0xffffff);
        artMat.map = tex;
        artMat.needsUpdate = true;

        // Preserve image aspect ratio gracefully inside the frame
        const img = tex.image;
        if (img && img.width && img.height) {
          const imgRatio = img.width / img.height;
          const maxW = cfg.width - 0.14;
          const maxH = cfg.height - 0.14;
          let drawW = maxW;
          let drawH = drawW / imgRatio;
          if (drawH > maxH) {
            drawH = maxH;
            drawW = drawH * imgRatio;
          }
          artMesh.scale.set(drawW / maxW, drawH / maxH, 1);
        }
      });

      group.position.copy(cfg.pos);
      group.rotation.y = cfg.rotY;
      group.userData = { baseY: cfg.pos.y, baseRotY: cfg.rotY, phase: cfg.phase };
      root.add(group);
      frames.push(group);
    });

    // Subtle floating golden dust motes
    const moteCount = 90;
    const positions = new Float32Array(moteCount * 3);
    for (let i = 0; i < moteCount; i++) {
      positions[i * 3] = (Math.random() - 0.5) * 8.5;
      positions[i * 3 + 1] = (Math.random() - 0.5) * 5.2;
      positions[i * 3 + 2] = (Math.random() - 0.5) * 6.5;
    }
    const moteGeo = new THREE.BufferGeometry();
    moteGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const moteMat = new THREE.PointsMaterial({
      color: 0xb28b5b,
      size: 0.032,
      transparent: true,
      opacity: 0.48,
      depthWrite: false,
    });
    const motes = new THREE.Points(moteGeo, moteMat);
    scene.add(motes);

    // Smooth pointer parallax + drag rotation
    let pointerX = 0;
    let pointerY = 0;
    let dragRotY = 0;
    let targetDragRotY = 0;
    let isDragging = false;
    let lastX = 0;

    const stage = canvas.parentElement;
    stage.addEventListener('pointermove', (e) => {
      const rect = stage.getBoundingClientRect();
      pointerX = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
      pointerY = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
      if (isDragging) {
        const dx = e.clientX - lastX;
        targetDragRotY += dx * 0.008;
        lastX = e.clientX;
      }
    });
    stage.addEventListener('pointerdown', (e) => {
      isDragging = true;
      lastX = e.clientX;
      stage.setPointerCapture(e.pointerId);
    });
    const stopDrag = () => { isDragging = false; };
    stage.addEventListener('pointerup', stopDrag);
    stage.addEventListener('pointercancel', stopDrag);

    const resize = () => {
      const width = stage.clientWidth || 600;
      const height = stage.clientHeight || 480;
      renderer.setSize(width, height, false);
      camera.aspect = width / height;
      camera.position.z = width < 480 ? 8.8 : 7.0;
      camera.updateProjectionMatrix();
    };
    resize();
    window.addEventListener('resize', resize);

    const clock = new THREE.Clock();
    const animate = () => {
      requestAnimationFrame(animate);
      const t = clock.getElapsedTime();

      dragRotY += (targetDragRotY - dragRotY) * 0.08;
      root.rotation.y += ((pointerX * 0.22 + dragRotY) - root.rotation.y) * 0.05;
      root.rotation.x += ((pointerY * 0.06) - root.rotation.x) * 0.05;

      frames.forEach((f) => {
        f.position.y = f.userData.baseY + Math.sin(t * 0.8 + f.userData.phase) * 0.09;
      });

      motes.rotation.y = t * 0.025;
      ring.rotation.z = t * 0.08;

      renderer.render(scene, camera);
    };
    animate();
  }
}
