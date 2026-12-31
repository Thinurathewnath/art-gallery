import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const viewerHost = document.getElementById('viewer-3d');
const flatView = document.getElementById('viewer-flat');
const optionsBar = document.getElementById('viewer-options');
const hintBar = document.getElementById('viewer-hint');
const tabButtons = document.querySelectorAll('[data-view-tab]');
const imageUrl = viewerHost?.dataset.image || '';

let initialized = false;
let scene, camera, renderer, controls, frameGroup, frameMat, wallMat, matBoardMesh;

function init3D() {
  if (initialized || !viewerHost || !imageUrl) return;
  initialized = true;

  try {
    renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: 'high-performance' });
  } catch (e) {
    viewerHost.innerHTML = '<p style="padding:32px;text-align:center;color:#6e6a63;">3D preview unavailable in this browser.</p>';
    return;
  }

  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.06;
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  viewerHost.appendChild(renderer.domElement);

  scene = new THREE.Scene();
  scene.background = new THREE.Color(0xf2efe9);

  camera = new THREE.PerspectiveCamera(36, 1, 0.1, 40);
  camera.position.set(0.45, 0.25, 5.2);

  controls = new OrbitControls(camera, renderer.domElement);
  controls.enableDamping = true;
  controls.dampingFactor = 0.06;
  controls.minDistance = 2.1;
  controls.maxDistance = 8.2;
  controls.minAzimuthAngle = -Math.PI * 0.36;
  controls.maxAzimuthAngle = Math.PI * 0.36;
  controls.minPolarAngle = Math.PI * 0.28;
  controls.maxPolarAngle = Math.PI * 0.68;

  // Lighting
  const hemi = new THREE.HemisphereLight(0xfffdf9, 0xd8d2c7, 1.15);
  scene.add(hemi);

  const spot = new THREE.SpotLight(0xfff5e4, 14, 18, Math.PI / 4, 0.65, 1.3);
  spot.position.set(1.6, 3.8, 3.6);
  spot.castShadow = true;
  spot.shadow.mapSize.set(1024, 1024);
  spot.shadow.radius = 4;
  scene.add(spot);

  const fill = new THREE.DirectionalLight(0xeef1f5, 0.5);
  fill.position.set(-3, 1, 2);
  scene.add(fill);

  // Gallery wall backdrop
  wallMat = new THREE.MeshStandardMaterial({ color: 0xf4f1eb, roughness: 0.94, metalness: 0 });
  const wall = new THREE.Mesh(new THREE.PlaneGeometry(18, 12), wallMat);
  wall.position.z = -0.09;
  wall.receiveShadow = true;
  scene.add(wall);

  // Framed artwork group
  frameGroup = new THREE.Group();
  scene.add(frameGroup);

  frameMat = new THREE.MeshStandardMaterial({ color: 0x1a1917, roughness: 0.42, metalness: 0.14 });
  const matBoardMat = new THREE.MeshStandardMaterial({ color: 0xfbfaf6, roughness: 0.92 });
  const artMat = new THREE.MeshStandardMaterial({ color: 0xe6e1d7, roughness: 0.58 });

  const outerMesh = new THREE.Mesh(new THREE.BoxGeometry(2.4, 2.8, 0.14), frameMat);
  outerMesh.castShadow = true;
  outerMesh.receiveShadow = true;
  frameGroup.add(outerMesh);

  matBoardMesh = new THREE.Mesh(new THREE.BoxGeometry(2.2, 2.6, 0.02), matBoardMat);
  matBoardMesh.position.z = 0.068;
  frameGroup.add(matBoardMesh);

  const artMesh = new THREE.Mesh(new THREE.PlaneGeometry(1.92, 2.32), artMat);
  artMesh.position.z = 0.08;
  frameGroup.add(artMesh);

  const loader = new THREE.TextureLoader();
  loader.load(imageUrl, (tex) => {
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
    artMat.color.setHex(0xffffff);
    artMat.map = tex;
    artMat.needsUpdate = true;

    const img = tex.image;
    if (img && img.width && img.height) {
      const ratio = img.width / img.height;
      let aw = 2.05;
      let ah = aw / ratio;
      if (ah > 2.35) {
        ah = 2.35;
        aw = ah * ratio;
      }
      outerMesh.geometry.dispose();
      outerMesh.geometry = new THREE.BoxGeometry(aw + 0.34, ah + 0.34, 0.14);
      matBoardMesh.geometry.dispose();
      matBoardMesh.geometry = new THREE.BoxGeometry(aw + 0.2, ah + 0.2, 0.02);
      artMesh.geometry.dispose();
      artMesh.geometry = new THREE.PlaneGeometry(aw, ah);
    }
  });

  function resize() {
    if (!viewerHost.clientWidth) return;
    const w = viewerHost.clientWidth;
    const h = viewerHost.clientHeight;
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.updateProjectionMatrix();
  }
  resize();
  window.addEventListener('resize', resize);

  // Frame color swatches
  document.querySelectorAll('[data-frame-color]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-frame-color]').forEach((b) => {
        b.classList.remove('is-active');
        b.setAttribute('aria-pressed', 'false');
      });
      btn.classList.add('is-active');
      btn.setAttribute('aria-pressed', 'true');
      const hex = btn.dataset.frameColor;
      const style = btn.dataset.frameStyle;
      frameMat.color.set(hex);
      frameMat.metalness = style === 'brass' ? 0.72 : 0.1;
      frameMat.roughness = style === 'brass' ? 0.3 : style === 'oak' ? 0.6 : 0.42;
      matBoardMesh.visible = style !== 'frameless';
      outerMesh.visible = style !== 'frameless';
    });
  });

  // Wall tone swatches
  document.querySelectorAll('[data-wall-color]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-wall-color]').forEach((b) => {
        b.classList.remove('is-active');
        b.setAttribute('aria-pressed', 'false');
      });
      btn.classList.add('is-active');
      btn.setAttribute('aria-pressed', 'true');
      wallMat.color.set(btn.dataset.wallColor);
      scene.background.set(btn.dataset.wallColor);
    });
  });

  function animate() {
    requestAnimationFrame(animate);
    controls.update();
    renderer.render(scene, camera);
  }
  animate();
}

// Switch between Flat & 3D Framed view
tabButtons.forEach((btn) => {
  btn.addEventListener('click', () => {
    const mode = btn.dataset.viewTab;
    tabButtons.forEach((b) => {
      b.classList.toggle('is-active', b === btn);
      b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
    });
    if (mode === '3d') {
      flatView?.classList.add('is-hidden');
      viewerHost?.classList.add('is-active');
      if (optionsBar) optionsBar.style.display = 'flex';
      if (hintBar) hintBar.style.display = 'block';
      init3D();
      setTimeout(() => window.dispatchEvent(new Event('resize')), 40);
    } else {
      flatView?.classList.remove('is-hidden');
      viewerHost?.classList.remove('is-active');
      if (optionsBar) optionsBar.style.display = 'none';
      if (hintBar) hintBar.style.display = 'none';
    }
  });
});

// Simple lightbox on flat view image
const flatImg = document.getElementById('flat-artwork-img');
const lightbox = document.getElementById('lightbox-modal');
if (flatImg && lightbox) {
  const openLightbox = () => {
    if (window.GalleryUI?.openModal) {
      window.GalleryUI.openModal(lightbox, flatImg);
    } else {
      lightbox.classList.add('is-open');
      lightbox.setAttribute('aria-hidden', 'false');
    }
  };
  flatImg.addEventListener('click', openLightbox);
  flatImg.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' || event.key === ' ') {
      event.preventDefault();
      openLightbox();
    }
  });
}
