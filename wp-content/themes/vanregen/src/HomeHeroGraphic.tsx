import { useEffect, useRef, useState } from 'react';
import { CircuitBoard } from 'lucide-react';
import type * as Three from 'three';
import circuitBoardUrl from '../assets/models/circuit-board.glb?url';
import smartphoneUrl from '../assets/models/smartphone.glb?url';
import fernUrl from '../assets/models/fern.glb?url';
import hardDriveUrl from '../assets/models/hard-drive.glb?url';
import banyanUrl from '../assets/models/banyan.glb?url';
import foliageUrl from '../assets/models/anthurium.glb?url';
import barkUrl from '../assets/models/bark-brown-01.jpg?url';
import barkNormalUrl from '../assets/models/bark-brown-01-normal.jpg?url';
import { createStudioEnvironment } from './heroLighting';

type ThreeModule = typeof import('three');

function createBoardTexture(three: ThreeModule) {
  const canvas = document.createElement('canvas');
  canvas.width = canvas.height = 1024;
  const context = canvas.getContext('2d');
  if (!context) throw new Error('Unable to create the home hero circuit-board texture.');
  context.fillStyle = '#17232d';
  context.fillRect(0, 0, 1024, 1024);
  let seed = 1397;
  const random = () => {
    seed = (seed * 1664525 + 1013904223) >>> 0;
    return seed / 4294967296;
  };
  for (let i = 0; i < 6000; i++) {
    context.fillStyle = random() > 0.5 ? 'rgba(217,130,39,.12)' : 'rgba(9,159,173,.10)';
    context.fillRect(random() * 1024, random() * 1024, 1 + random() * 3, 1 + random() * 3);
  }
  for (let i = 0; i < 88; i++) {
    const x = 25 + random() * 975;
    const y = 20 + random() * 980;
    const length = 35 + random() * 160;
    const direction = random() > 0.5 ? 1 : -1;
    context.strokeStyle = i % 3 === 0 ? 'rgba(217,130,39,.58)' : 'rgba(9,159,173,.48)';
    context.lineWidth = i % 4 === 0 ? 2 : 1;
    context.beginPath();
    context.moveTo(x, y);
    context.lineTo(x + direction * length * 0.55, y);
    context.lineTo(x + direction * length * 0.75, y + length * 0.2);
    context.lineTo(x + direction * length, y + length * 0.2);
    context.stroke();
    context.beginPath();
    context.arc(x, y, 3, 0, Math.PI * 2);
    context.stroke();
  }
  context.fillStyle = 'rgba(224,243,235,.55)';
  context.font = '12px monospace';
  for (let i = 0; i < 24; i++) {
    context.fillText(`${['R', 'C', 'U', 'J'][i % 4]}${100 + i * 7}`, 40 + random() * 900, 35 + random() * 950);
  }
  const texture = new three.CanvasTexture(canvas);
  texture.colorSpace = three.SRGBColorSpace;
  texture.anisotropy = 4;
  return texture;
}

function createLeafTexture(three: ThreeModule) {
  const canvas = document.createElement('canvas');
  canvas.width = 256;
  canvas.height = 512;
  const context = canvas.getContext('2d');
  if (!context) throw new Error('Unable to create the home hero foliage texture.');
  const gradient = context.createLinearGradient(0, 0, 256, 0);
  gradient.addColorStop(0, '#17232d');
  gradient.addColorStop(0.48, '#099FAD');
  gradient.addColorStop(0.52, '#52DFDD');
  gradient.addColorStop(1, '#17232d');
  context.fillStyle = gradient;
  context.fillRect(0, 0, 256, 512);
  context.strokeStyle = 'rgba(225, 246, 204, .5)';
  context.lineWidth = 2;
  context.beginPath();
  context.moveTo(128, 512);
  context.quadraticCurveTo(133, 260, 128, 10);
  context.stroke();
  context.lineWidth = 0.8;
  for (let y = 55; y < 475; y += 22) {
    context.beginPath();
    context.moveTo(128, y + 42);
    context.quadraticCurveTo(80, y + 22, 8, y);
    context.moveTo(128, y + 42);
    context.quadraticCurveTo(176, y + 22, 248, y);
    context.stroke();
  }
  const texture = new three.CanvasTexture(canvas);
  texture.colorSpace = three.SRGBColorSpace;
  return texture;
}

function createScene(three: ThreeModule) {
  const scene = new three.Scene();
  scene.environment = createStudioEnvironment(three);
  scene.environmentIntensity = 0.8;
  const artwork = new three.Group();
  scene.add(artwork);

  const blue = new three.MeshStandardMaterial({ map: createBoardTexture(three), metalness: 0.3, roughness: 0.48 });
  const dark = new three.MeshStandardMaterial({ color: 0x632b35, metalness: 0.55, roughness: 0.3 });
  const copper = new three.MeshStandardMaterial({ color: 0xd98227, metalness: 0.9, roughness: 0.23 });
  const metal = new three.MeshStandardMaterial({ color: 0x9fb3b8, metalness: 0.9, roughness: 0.24 });
  const glass = new three.MeshPhysicalMaterial({ color: 0x102d3a, metalness: 0.45, roughness: 0.1, clearcoat: 1, clearcoatRoughness: 0.08 });
  const leafMap = createLeafTexture(three);
  const leaf = new three.MeshStandardMaterial({ map: leafMap, color: 0x7dbfae, metalness: 0.08, roughness: 0.54, side: three.DoubleSide });
  const leafLight = new three.MeshStandardMaterial({ map: leafMap, color: 0xc3e6c6, metalness: 0.05, roughness: 0.54, side: three.DoubleSide });
  const glow = new three.MeshBasicMaterial({ color: 0xfdcca2 });
  const boxGeometry = new three.BoxGeometry(1, 1, 1);
  const sphereGeometry = new three.SphereGeometry(1, 12, 8);

  function box(group: Three.Group, size: [number, number, number], position: [number, number, number], material: Three.Material) {
    const mesh = new three.Mesh(boxGeometry, material);
    mesh.scale.set(...size);
    mesh.position.set(...position);
    group.add(mesh);
    return mesh;
  }

  function line(group: Three.Group, points: [number, number, number][], color: number, opacity = 1) {
    const geometry = new three.BufferGeometry().setFromPoints(points.map((point) => new three.Vector3(...point)));
    const material = new three.LineBasicMaterial({ color, transparent: opacity < 1, opacity });
    group.add(new three.Line(geometry, material));
  }

  function cable(group: Three.Group, points: [number, number, number][], radius: number, material: Three.Material) {
    const curve = new three.CatmullRomCurve3(points.map((point) => new three.Vector3(...point)));
    const mesh = new three.Mesh(new three.TubeGeometry(curve, 32, radius, 6, false), material);
    group.add(mesh);
  }

  function roundedBox(group: Three.Group, width: number, height: number, depth: number, radius: number, material: Three.Material) {
    const shape = new three.Shape();
    const x = -width / 2;
    const y = -height / 2;
    shape.moveTo(x + radius, y);
    shape.lineTo(x + width - radius, y);
    shape.quadraticCurveTo(x + width, y, x + width, y + radius);
    shape.lineTo(x + width, y + height - radius);
    shape.quadraticCurveTo(x + width, y + height, x + width - radius, y + height);
    shape.lineTo(x + radius, y + height);
    shape.quadraticCurveTo(x, y + height, x, y + height - radius);
    shape.lineTo(x, y + radius);
    shape.quadraticCurveTo(x, y, x + radius, y);
    const mesh = new three.Mesh(new three.ExtrudeGeometry(shape, { depth, bevelEnabled: true, bevelSize: 0.01, bevelThickness: 0.01, bevelSegments: 2, curveSegments: 8 }), material);
    mesh.position.z = -depth / 2;
    group.add(mesh);
    return mesh;
  }

  const board = new three.Group();
  board.position.set(-0.65, 0.15, 0.1);
  board.rotation.set(-0.28, -0.48, 0.27);
  artwork.add(board);
  box(board, [2.05, 2.45, 0.12], [0, 0, 0], blue);
  box(board, [0.72, 0.68, 0.15], [-0.12, 0.06, 0.13], dark);
  box(board, [0.59, 0.55, 0.055], [-0.12, 0.06, 0.22], metal);
  box(board, [0.49, 0.45, 0.025], [-0.12, 0.06, 0.26], dark);
  box(board, [0.34, 0.3, 0.012], [-0.12, 0.06, 0.28], metal);
  for (let i = 0; i < 6; i++) {
    const offset = (i - 2.5) * 0.1;
    box(board, [0.12, 0.035, 0.035], [-0.53, offset + 0.06, 0.12], copper);
    box(board, [0.12, 0.035, 0.035], [0.29, offset + 0.06, 0.12], copper);
    box(board, [0.035, 0.12, 0.035], [offset - 0.12, 0.45, 0.12], copper);
    box(board, [0.035, 0.12, 0.035], [offset - 0.12, -0.33, 0.12], copper);
  }
  for (let i = 0; i < 5; i++) {
    const y = -0.9 + i * 0.43;
    box(board, [0.32, 0.12, 0.1], [0.65, y, 0.1], dark);
    box(board, [0.09, 0.06, 0.035], [0.43, y, 0.1], copper);
    line(board, [[-0.9, y, 0.07], [-0.7, y, 0.07], [-0.59, y + 0.11, 0.07], [-0.48, y + 0.11, 0.07]], 0xfdcca2, 0.75);
  }
  for (const x of [-0.88, 0.88]) {
    for (const y of [-1.05, 1.05]) {
      const screw = new three.Mesh(sphereGeometry, copper);
      screw.scale.set(0.055, 0.055, 0.025);
      screw.position.set(x, y, 0.075);
      board.add(screw);
    }
  }
  const capacitorGeometry = new three.CylinderGeometry(0.085, 0.085, 0.25, 24);
  const capacitorTopGeometry = new three.CylinderGeometry(0.077, 0.077, 0.012, 24);
  for (let i = 0; i < 4; i++) {
    const x = -0.72 + i * 0.23;
    const capacitor = new three.Mesh(capacitorGeometry, dark);
    capacitor.rotation.x = Math.PI / 2;
    capacitor.position.set(x, 0.85, 0.17);
    board.add(capacitor);
    const top = new three.Mesh(capacitorTopGeometry, metal);
    top.rotation.x = Math.PI / 2;
    top.position.set(x, 0.85, 0.3);
    board.add(top);
    line(board, [[x - 0.035, 0.85, 0.31], [x + 0.035, 0.85, 0.31]], 0x263b43);
  }
  box(board, [0.46, 0.24, 0.26], [-0.63, -0.84, 0.15], metal);
  box(board, [0.33, 0.13, 0.04], [-0.63, -0.84, 0.3], dark);
  for (let i = 0; i < 9; i++) {
    box(board, [0.035, 0.48, 0.14], [0.53 + i * 0.045, 0.91, 0.14], metal);
  }
  for (let row = 0; row < 3; row++) {
    for (let column = 0; column < 4; column++) {
      const x = -0.88 + column * 0.14;
      const y = -0.48 + row * 0.18;
      box(board, [0.09, 0.065, 0.06], [x, y, 0.1], dark);
      box(board, [0.02, 0.07, 0.025], [x - 0.05, y, 0.085], copper);
      box(board, [0.02, 0.07, 0.025], [x + 0.05, y, 0.085], copper);
    }
  }
  for (let i = 0; i < 3; i++) {
    const coil = new three.Mesh(new three.TorusGeometry(0.105, 0.025, 10, 28), copper);
    coil.position.set(0.1 + i * 0.23, -0.78, 0.11);
    board.add(coil);
    const core = new three.Mesh(sphereGeometry, dark);
    core.scale.set(0.06, 0.06, 0.045);
    core.position.set(0.1 + i * 0.23, -0.78, 0.1);
    board.add(core);
  }

  const phone = new three.Group();
  phone.position.set(1.05, -0.65, 0.4);
  phone.rotation.set(0.12, -0.35, -0.3);
  artwork.add(phone);
  roundedBox(phone, 0.82, 1.48, 0.12, 0.1, metal);
  roundedBox(phone, 0.76, 1.41, 0.04, 0.09, dark).position.z = 0.055;
  const screen = roundedBox(phone, 0.7, 1.32, 0.02, 0.075, glass);
  screen.position.set(0, -0.01, 0.095);
  box(phone, [0.14, 0.025, 0.02], [0, 0.61, 0.12], copper);
  const cameraLens = new three.Mesh(sphereGeometry, metal);
  cameraLens.scale.set(0.025, 0.025, 0.015);
  cameraLens.position.set(0.14, 0.61, 0.125);
  phone.add(cameraLens);
  line(phone, [[-0.28, 0.46, 0.13], [0.24, 0.1, 0.13]], 0x9bd5de, 0.28);
  box(phone, [0.07, 0.17, 0.025], [0.42, 0.25, 0], dark);

  const memory = new three.Group();
  memory.position.set(-1.1, -1.6, -0.2);
  memory.rotation.set(0.2, 0.25, -0.35);
  artwork.add(memory);
  box(memory, [1.35, 0.42, 0.1], [0, 0, 0], blue);
  for (let i = 0; i < 4; i++) {
    box(memory, [0.22, 0.2, 0.05], [-0.47 + i * 0.31, 0.03, 0.07], dark);
    box(memory, [0.1, 0.04, 0.03], [-0.47 + i * 0.31, -0.17, 0.07], copper);
  }
  for (let i = 0; i < 16; i++) box(memory, [0.035, 0.065, 0.025], [-0.57 + i * 0.075, -0.2, 0.065], copper);

  const controller = new three.Group();
  controller.position.set(-1.7, 1.05, -0.65);
  controller.rotation.set(0.35, -0.55, 0.62);
  artwork.add(controller);
  box(controller, [0.84, 0.62, 0.08], [0, 0, 0], blue);
  box(controller, [0.36, 0.3, 0.09], [0, 0, 0.09], dark);
  for (let i = 0; i < 6; i++) {
    const offset = (i - 2.5) * 0.05;
    box(controller, [0.07, 0.018, 0.025], [-0.21, offset, 0.07], copper);
    box(controller, [0.07, 0.018, 0.025], [0.21, offset, 0.07], copper);
    box(controller, [0.018, 0.07, 0.025], [offset, -0.18, 0.07], copper);
    box(controller, [0.018, 0.07, 0.025], [offset, 0.18, 0.07], copper);
  }
  for (let i = 0; i < 3; i++) box(controller, [0.15, 0.07, 0.08], [-0.25 + i * 0.25, 0.25, 0.07], metal);

  const processor = new three.Group();
  processor.position.set(-1.58, -1.02, 0.2);
  processor.rotation.set(-0.2, 0.3, 0.22);
  artwork.add(processor);
  roundedBox(processor, 0.68, 0.68, 0.09, 0.04, blue);
  roundedBox(processor, 0.48, 0.48, 0.035, 0.025, metal).position.z = 0.075;
  roundedBox(processor, 0.36, 0.36, 0.012, 0.018, dark).position.z = 0.105;
  for (let i = 0; i < 8; i++) {
    const offset = (i - 3.5) * 0.07;
    box(processor, [0.025, 0.07, 0.018], [offset, -0.29, 0.06], copper);
    box(processor, [0.025, 0.07, 0.018], [offset, 0.29, 0.06], copper);
    box(processor, [0.07, 0.025, 0.018], [-0.29, offset, 0.06], copper);
    box(processor, [0.07, 0.025, 0.018], [0.29, offset, 0.06], copper);
  }

  const storage = new three.Group();
  storage.position.set(1.55, 1.48, -0.45);
  storage.rotation.set(-0.15, -0.35, -0.35);
  artwork.add(storage);
  roundedBox(storage, 1.05, 0.52, 0.07, 0.025, blue);
  for (let i = 0; i < 3; i++) {
    roundedBox(storage, 0.23, 0.28, 0.04, 0.012, dark).position.set(-0.28 + i * 0.28, 0, 0.065);
    box(storage, [0.16, 0.015, 0.005], [-0.28 + i * 0.28, 0.065, 0.09], metal);
  }
  for (let i = 0; i < 10; i++) {
    box(storage, [0.035, 0.065, 0.014], [-0.4 + i * 0.045, -0.235, 0.045], copper);
  }
  box(storage, [0.1, 0.12, 0.04], [0.43, 0.04, 0.06], metal);

  const batteries = new three.Group();
  batteries.position.set(-1.95, 0.35, -0.15);
  batteries.rotation.set(0.18, 0.18, 0.45);
  artwork.add(batteries);
  const batteryBody = new three.CylinderGeometry(0.12, 0.12, 0.72, 24);
  const batteryCap = new three.CylinderGeometry(0.115, 0.115, 0.035, 24);
  const batteryTerminal = new three.CylinderGeometry(0.045, 0.045, 0.025, 16);
  for (const x of [-0.15, 0.15]) {
    const cell = new three.Mesh(batteryBody, dark);
    cell.position.x = x;
    batteries.add(cell);
    for (const y of [-0.36, 0.36]) {
      const cap = new three.Mesh(batteryCap, metal);
      cap.position.set(x, y, 0);
      batteries.add(cap);
    }
    const terminal = new three.Mesh(batteryTerminal, copper);
    terminal.position.set(x, 0.39, 0);
    batteries.add(terminal);
    const band = new three.Mesh(new three.CylinderGeometry(0.122, 0.122, 0.06, 24), copper);
    band.position.set(x, 0.24, 0);
    batteries.add(band);
  }

  const drive = new three.Group();
  drive.position.set(0.28, 1.48, -0.55);
  drive.rotation.set(-0.32, 0.32, -0.25);
  artwork.add(drive);
  box(drive, [1.1, 0.72, 0.16], [0, 0, 0], metal);
  box(drive, [0.95, 0.58, 0.04], [0, 0, 0.1], dark);
  const platter = new three.Mesh(new three.CylinderGeometry(0.23, 0.23, 0.04, 32), metal);
  platter.rotation.x = Math.PI / 2;
  platter.position.set(-0.12, 0, 0.14);
  drive.add(platter);
  for (const radius of [0.1, 0.16, 0.21]) {
    const groove = new three.Mesh(new three.TorusGeometry(radius, 0.003, 5, 48), dark);
    groove.position.set(-0.12, 0, 0.165);
    drive.add(groove);
  }
  const hub = new three.Mesh(new three.CylinderGeometry(0.04, 0.04, 0.03, 20), copper);
  hub.rotation.x = Math.PI / 2;
  hub.position.set(-0.12, 0, 0.17);
  drive.add(hub);
  box(drive, [0.28, 0.045, 0.035], [0.18, -0.08, 0.16], copper).rotation.z = 0.5;
  for (const x of [-0.46, 0.46]) {
    for (const y of [-0.27, 0.27]) {
      const screw = new three.Mesh(sphereGeometry, copper);
      screw.scale.set(0.025, 0.025, 0.015);
      screw.position.set(x, y, 0.13);
      drive.add(screw);
    }
  }

  const cables = new three.Group();
  artwork.add(cables);
  cable(cables, [[-1.6, -0.65, -0.2], [-2.0, -1.1, -0.25], [-1.6, -1.85, 0], [-0.4, -1.85, 0.2], [0.6, -1.25, 0.25]], 0.035, dark);
  cable(cables, [[0.35, 1.3, -0.5], [0.95, 1.5, -0.7], [1.65, 1.05, -0.4], [1.55, 0.15, 0.1]], 0.025, metal);

  const leafShape = new three.Shape();
  leafShape.moveTo(0, 0);
  leafShape.bezierCurveTo(-0.27, 0.2, -0.23, 0.59, 0, 0.78);
  leafShape.bezierCurveTo(0.23, 0.59, 0.27, 0.2, 0, 0);
  const leafGeometry = new three.ExtrudeGeometry(leafShape, { depth: 0.012, bevelEnabled: true, bevelSize: 0.015, bevelThickness: 0.008, bevelSegments: 2, curveSegments: 8 });
  const leafUvs = leafGeometry.getAttribute('uv');
  for (let i = 0; i < leafUvs.count; i++) {
    leafUvs.setXY(i, (leafUvs.getX(i) + 0.27) / 0.54, leafUvs.getY(i) / 0.78);
  }
  const leafVeins = new three.BufferGeometry().setFromPoints([
    new three.Vector3(0, 0.08, 0.03),
    new three.Vector3(0, 0.69, 0.03),
  ]);
  const veinMaterial = new three.LineBasicMaterial({ color: 0xc6deab, transparent: true, opacity: 0.65 });
  const foliage = new three.Group();
  foliage.position.set(1.12, 0.35, -0.45);
  artwork.add(foliage);
  for (let branch = 0; branch < 5; branch++) {
    const stem = new three.Group();
    stem.rotation.set(0.1 * (branch % 2), 0.2 * (branch - 2), -0.55 + branch * 0.28);
    stem.position.set((branch - 2) * 0.2, -0.68, branch * 0.08);
    foliage.add(stem);
    cable(stem, [[0, 0, 0], [0.02, 0.65, 0], [-0.04, 1.3, 0], [0, 1.85, 0]], 0.018, copper);
    for (let i = 0; i < 6; i++) {
      const direction = i % 2 === 0 ? 1 : -1;
      const blade = new three.Mesh(leafGeometry, (i + branch) % 3 === 0 ? leafLight : leaf);
      blade.scale.setScalar(0.62 - i * 0.035);
      blade.position.set(0, 0.22 + i * 0.3, 0);
      blade.rotation.set(0.1 * direction, 0.2 * direction, direction * -0.85);
      blade.add(new three.Line(leafVeins, veinMaterial));
      stem.add(blade);
    }
  }

  const vineMaterial = new three.MeshStandardMaterial({ color: 0x52613b, roughness: 0.95 });
  const vines: { object: Three.Group; vine: Three.Group; fallback: Three.Group; height: number }[] = [];
  function addVine(object: Three.Group, width: number, height: number, depth: number) {
    const vine = new three.Group();
    vine.userData.heroVine = true;
    vine.position.set(-width * 0.23, -height * 0.48, depth);
    object.add(vine);
    cable(vine, [
      [0, 0, 0],
      [width * 0.08, height * 0.3, 0.025],
      [-width * 0.05, height * 0.65, 0.04],
      [width * 0.08, height * 1.1, 0.02],
    ], Math.max(0.004, height * 0.006), vineMaterial);
    const fallback = new three.Group();
    vine.add(fallback);
    for (let i = 0; i < 5; i++) {
      const direction = i % 2 ? -1 : 1;
      const blade = new three.Mesh(leafGeometry, i % 2 ? leaf : leafLight);
      blade.position.set(0, height * (0.18 + i * 0.2), 0.04);
      blade.rotation.z = direction * -0.9;
      blade.scale.setScalar(Math.min(0.32, height * 0.28));
      fallback.add(blade);
    }
    vines.push({ object, vine, fallback, height });
  }
  addVine(board, 2.05, 2.45, 0.4);
  addVine(phone, 0.82, 1.48, 0.18);
  addVine(drive, 1.1, 0.72, 0.28);
  addVine(memory, 1.35, 0.42, 0.14);
  addVine(controller, 0.84, 0.62, 0.16);
  addVine(processor, 0.68, 0.68, 0.16);
  addVine(storage, 1.05, 0.52, 0.15);
  addVine(batteries, 0.55, 0.72, 0.15);

  const banyan = new three.Group();
  banyan.position.set(0, -1.65, -1);
  artwork.add(banyan);
  const bark = new three.MeshStandardMaterial({ color: 0xb9a68c, roughness: 0.95 });
  const banyanRoots: Three.Mesh[] = [];
  for (let i = 0; i < 10; i++) {
    const angle = i * Math.PI * 2 / 10 + 0.16;
    const length = 0.95 + (i % 4) * 0.13;
    const direction = new three.Vector3(Math.cos(angle), 0, Math.sin(angle));
    const curve = new three.CatmullRomCurve3([
      new three.Vector3(0, 0.22, 0),
      direction.clone().multiplyScalar(0.3).add(new three.Vector3(0, 0.13, 0)),
      direction.clone().multiplyScalar(length * 0.65).add(new three.Vector3(0, 0.01, 0)),
      direction.clone().multiplyScalar(length).add(new three.Vector3(0, -0.05, 0)),
    ]);
    const geometry = new three.TubeGeometry(curve, 48, 1, 8, false);
    const positions = geometry.getAttribute('position');
    const center = new three.Vector3();
    const vertex = new three.Vector3();
    for (let segment = 0; segment <= 48; segment++) {
      curve.getPointAt(segment / 48, center);
      const progress = segment / 48;
      const radius = 0.012 + 0.18 * Math.pow(1 - progress, 1.7);
      for (let side = 0; side <= 8; side++) {
        const index = segment * 9 + side;
        vertex.fromBufferAttribute(positions, index).sub(center).multiplyScalar(radius).add(center);
        positions.setXYZ(index, vertex.x, vertex.y, vertex.z);
      }
    }
    geometry.computeVertexNormals();
    geometry.computeBoundingBox();
    geometry.computeBoundingSphere();
    geometry.setDrawRange(0, 0);
    const root = new three.Mesh(geometry, bark);
    banyan.add(root);
    banyanRoots.push(root);
  }
  const banyanGrowth = new three.Group();
  banyan.add(banyanGrowth);
  const banyanFallback = new three.Group();
  banyanGrowth.add(banyanFallback);
  const fallbackStem = new three.Group();
  const fallbackBranches = new three.Group();
  const fallbackAerial = new three.Group();
  const fallbackCanopy = new three.Group();
  fallbackBranches.position.y = 2.45;
  fallbackAerial.position.y = 2.5;
  fallbackCanopy.position.y = 2.1;
  banyanFallback.add(fallbackStem, fallbackBranches, fallbackAerial, fallbackCanopy);
  cable(fallbackStem, [[0, 0, 0], [-0.08, 0.8, 0], [0.05, 1.7, 0], [0, 2.45, 0]], 0.4, bark);
  for (let i = 0; i < 7; i++) {
    const x = (i - 3) * 0.48;
    cable(fallbackBranches, [[0, -1.05, 0], [x * 0.6, -0.35, 0], [x, 0.1, 0]], 0.08, bark);
    if (i !== 3) cable(fallbackAerial, [[x, 0, 0], [x * 0.95, -1.1, 0], [x, -2.4, 0]], 0.018, bark);
    for (let j = 0; j < 5; j++) {
      const blade = new three.Mesh(leafGeometry, (i + j) % 2 ? leaf : leafLight);
      blade.position.set(x + (j - 2) * 0.12, 0.25 + (j % 2) * 0.2, (j - 2) * 0.05);
      blade.rotation.set(0.5, j * 0.4, (j - 2) * 0.35);
      blade.scale.setScalar(0.38);
      fallbackCanopy.add(blade);
    }
  }

  const particles: Three.Mesh[] = [];
  for (let i = 0; i < 48; i++) {
    const particle = new three.Mesh(sphereGeometry, glow);
    const radius = 0.018 + (i % 3) * 0.008;
    particle.scale.setScalar(radius);
    particle.position.set(Math.sin(i * 2.4) * 2.4, Math.cos(i * 1.7) * 1.9, -0.5 + (i % 4) * 0.3);
    artwork.add(particle);
    particles.push(particle);
  }
  for (let i = 0; i < 4; i++) {
    const y = -1.5 + i * 0.35;
    line(artwork, [[-2.7, y, -0.8], [-2.25, y, -0.8], [-2.05, y + 0.2, -0.8], [-1.7, y + 0.2, -0.8]], 0x7bbec9, 0.38);
  }
  scene.add(new three.AmbientLight(0xd5f2ff, 0.8));
  const key = new three.DirectionalLight(0xe4f6ff, 2.7);
  key.position.set(-3, 5, 6);
  key.castShadow = true;
  key.shadow.mapSize.set(1024, 1024);
  key.shadow.camera.left = -4;
  key.shadow.camera.right = 4;
  key.shadow.camera.top = 4;
  key.shadow.camera.bottom = -4;
  key.shadow.bias = -0.0003;
  key.shadow.normalBias = 0.015;
  scene.add(key);
  const warm = new three.DirectionalLight(0xfdcca2, 2);
  warm.position.set(4, 1, 4);
  scene.add(warm);
  artwork.traverse((object) => {
    if (object instanceof three.Mesh) {
      object.castShadow = true;
      object.receiveShadow = true;
    }
  });
  return { scene, artwork, foliage, banyan, banyanRoots, banyanGrowth, banyanFallback, fallbackStem, fallbackBranches, fallbackAerial, fallbackCanopy, bark, particles, phone, drive, key, board, memory, controller, processor, storage, batteries, cables, vines };
}

function disposeScene(scene: Three.Scene | Three.Group) {
  const geometries = new Set<Three.BufferGeometry>();
  const materials = new Set<Three.Material>();
  const textures = new Set<Three.Texture>();
  const bitmaps = new Set<ImageBitmap>();
  scene.traverse((object) => {
    if (object instanceof Object && 'geometry' in object && 'material' in object) {
      const drawable = object as Three.Mesh | Three.Line;
      geometries.add(drawable.geometry);
      (Array.isArray(drawable.material) ? drawable.material : [drawable.material]).forEach((material) => materials.add(material));
    }
  });
  geometries.forEach((geometry) => geometry.dispose());
  materials.forEach((material) => {
    for (const value of Object.values(material)) {
      if (value && typeof value === 'object' && 'isTexture' in value && value.isTexture === true) {
        textures.add(value as Three.Texture);
      }
    }
    material.dispose();
  });
  if ('isScene' in scene && scene.environment) textures.add(scene.environment);
  textures.forEach((texture) => {
    texture.dispose();
    if (typeof ImageBitmap !== 'undefined' && texture.source.data instanceof ImageBitmap) bitmaps.add(texture.source.data);
  });
  bitmaps.forEach((bitmap) => bitmap.close());
}

export default function HomeHeroGraphic({ reducedMotion }: { reducedMotion: boolean }) {
  const containerRef = useRef<HTMLDivElement>(null);
  const syncRef = useRef<() => void>(() => {});
  const motionRef = useRef(reducedMotion);
  const [ready, setReady] = useState(false);
  const [selection, setSelection] = useState('');

  useEffect(() => {
    motionRef.current = reducedMotion;
    syncRef.current();
  }, [reducedMotion]);

  useEffect(() => {
    const container = containerRef.current;
    if (!container) return;
    let cancelled = false;
    let cleanup = () => {};

    void import('three').then((three) => {
      if (cancelled) return;
      let renderer: Three.WebGLRenderer | undefined;
      let scene: Three.Scene | undefined;
      let cleanupReady = false;
      try {
        renderer = new three.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'high-performance' });
        const activeRenderer = renderer;
        const graphic = createScene(three);
        scene = graphic.scene;
        const camera = new three.PerspectiveCamera(36, 1, 0.1, 30);
        camera.position.set(0, 0, 9);
        activeRenderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
        activeRenderer.setClearColor(0x000000, 0);
        activeRenderer.toneMapping = three.ACESFilmicToneMapping;
        activeRenderer.toneMappingExposure = 1.15;
        activeRenderer.shadowMap.enabled = true;
        activeRenderer.shadowMap.type = three.PCFShadowMap;
        activeRenderer.domElement.className = 'home-hero-canvas';
        container.appendChild(activeRenderer.domElement);
        let frame = 0;
        let visible = true;
        let contextLost = false;
        let previousTime = 0;
        let elapsed = 0;
        let storyTime = 0;
        const pointer = { x: 0, y: 0 };
        const hero = container.closest<HTMLElement>('.home-hero');
        const objects = [
          { object: graphic.board, label: 'Circuit board' },
          { object: graphic.phone, label: 'Phone' },
          { object: graphic.drive, label: 'Hard drive' },
          { object: graphic.memory, label: 'Memory module' },
          { object: graphic.controller, label: 'Circuit controller' },
          { object: graphic.processor, label: 'Processor' },
          { object: graphic.storage, label: 'Storage module' },
          { object: graphic.batteries, label: 'Batteries' },
          { object: graphic.foliage, label: 'Plant' },
          { object: graphic.cables, label: 'Cables' },
          { object: graphic.banyan, label: 'Banyan tree' },
        ];
        const mergeStart = 5600;
        const mergeDuration = 1200;
        const devices = [
          { object: graphic.board, target: [0.15, -0.55, -1] },
          { object: graphic.phone, target: [0.15, -0.8, -1] },
          { object: graphic.drive, target: [0.15, -0.45, -1] },
          { object: graphic.memory, target: [0.15, -1.25, -1] },
          { object: graphic.controller, target: [0.15, -0.3, -1] },
          { object: graphic.processor, target: [0.15, -1.3, -1] },
          { object: graphic.storage, target: [0.15, -0.25, -1] },
          { object: graphic.batteries, target: [0.15, -1.05, -1] },
        ].map(({ object, target }) => ({
          object, start: object.position.clone(), target: new three.Vector3(target[0], target[1], target[2]),
        }));
        const storyEnd = mergeStart + devices.length * mergeDuration;
        const loopTransition = storyEnd + 2000;
        const loopEnd = loopTransition + 1800;
        const foliageStart = graphic.foliage.position.clone();
        const foliageTarget = new three.Vector3(0.15, 0.9, 0);
        const baseScales = objects.map(() => 1);
        const growthStarts = graphic.vines.map((_, index) => index * 180);
        const interactionStarts = objects.map(() => -Infinity);
        graphic.vines.forEach(({ vine }) => { vine.scale.setScalar(motionRef.current ? 1 : 0.001); });
        const raycaster = new three.Raycaster();
        const pointerPosition = new three.Vector2();
        let hovered = -1;
        let selected = -1;
        let treeStages: { stem: Three.Group; branches: Three.Group; aerial: Three.Group; canopy: Three.Group } | undefined;
        let foliageStage: Three.Group | undefined;
        let treeTipHeight = 2.45;
        let modelFoliage: Three.Object3D[] | undefined;
        let pointerDown: { x: number; y: number; id: number } | undefined;
        const render = () => {
          if (!contextLost) activeRenderer.render(graphic.scene, camera);
        };
        const applyStory = (time: number, immediate = false) => {
          const merge = three.MathUtils.smoothstep(time, mergeStart, storyEnd);
          const roots = three.MathUtils.smoothstep(time, 1600, 3800);
          const stem = three.MathUtils.smoothstep(time, 3800, 7600);
          const branches = three.MathUtils.smoothstep(time, 5200, 11000);
          const canopy = three.MathUtils.smoothstep(time, 5700, 11000);
          const aerial = three.MathUtils.smoothstep(time, 9800, 14500);
          const restart = three.MathUtils.smoothstep(time, loopTransition, loopEnd);
          devices.forEach(({ object, start, target }, index) => {
            const startTime = mergeStart + index * mergeDuration;
            const deviceMerge = three.MathUtils.smoothstep(time, startTime, startTime + mergeDuration);
            object.position.copy(start).lerp(target, restart > 0 ? 0 : deviceMerge);
            baseScales[index] = restart > 0 ? restart : three.MathUtils.lerp(1, 0.001, deviceMerge);
            object.visible = deviceMerge < 1 || restart > 0;
          });
          graphic.foliage.position.copy(foliageStart).lerp(foliageTarget, merge);
          const foliageMerge = three.MathUtils.smoothstep(time, 3800, 6300);
          if (restart > 0) graphic.foliage.position.copy(foliageStart);
          baseScales[8] = Math.max(0.001, restart > 0 ? restart : 1 - foliageMerge);
          baseScales[9] = Math.max(0.001, restart > 0 ? restart : 1 - merge);
          graphic.foliage.visible = foliageMerge < 0.99 || restart > 0;
          graphic.cables.visible = merge < 1 || restart > 0;
          graphic.banyan.visible = roots * (1 - restart) > 0.001;
          graphic.banyanGrowth.visible = stem * (1 - restart) > 0.001;
          graphic.banyanGrowth.scale.setScalar(Math.max(0.001, 1 - restart));
          const growStem = (group: Three.Group) => {
            group.visible = stem > 0.001;
            group.scale.set(0.65 + 0.35 * stem, Math.max(0.001, stem), 0.65 + 0.35 * stem);
          };
          const growBranches = (group: Three.Group, tip: number) => {
            group.visible = branches > 0.001;
            group.position.y = tip * stem;
            group.scale.setScalar(Math.max(0.001, branches));
          };
          const growCanopy = (group: Three.Group, tip: number, finalHeight: number) => {
            group.visible = canopy > 0.001;
            group.position.y = tip * stem + (finalHeight - tip) * branches;
            group.scale.setScalar(Math.max(0.001, canopy));
          };
          const growAerial = (group: Three.Group) => {
            group.visible = aerial > 0.001;
            group.scale.set(1, Math.max(0.001, aerial), 1);
          };
          growStem(graphic.fallbackStem);
          growBranches(graphic.fallbackBranches, 2.45);
          growCanopy(graphic.fallbackCanopy, 2.45, 2.1);
          growAerial(graphic.fallbackAerial);
          if (treeStages) {
            growStem(treeStages.stem);
            growBranches(treeStages.branches, 10.5);
            growCanopy(treeStages.canopy, 10.5, 9);
            growAerial(treeStages.aerial);
          }
          if (foliageStage) growCanopy(foliageStage, treeTipHeight, 1.7);
          graphic.banyanRoots.forEach((root, index) => {
            const progress = three.MathUtils.clamp(roots * (1 - restart) * 1.25 - index * 0.025, 0, 1);
            root.geometry.setDrawRange(0, Math.floor(48 * progress) * 8 * 6);
          });
          graphic.vines.forEach(({ vine }, index) => {
            const growth = three.MathUtils.clamp((time - growthStarts[index]) / 2200, 0.001, 1);
            const startTime = mergeStart + index * mergeDuration;
            const vineMerge = three.MathUtils.smoothstep(time, startTime + mergeDuration * 0.5, startTime + mergeDuration);
            vine.scale.setScalar(Math.max(0.001, growth * (1 - vineMerge)));
            vine.visible = vineMerge < 0.99 && restart === 0;
          });
          if (immediate) {
            objects.forEach(({ object }, index) => object.scale.setScalar(baseScales[index] * (index === selected ? 1.1 : 1)));
          }
        };
        applyStory(motionRef.current ? storyEnd : 0, true);
        const isControl = (target: EventTarget | null) => target instanceof Element && Boolean(target.closest('a, button, input, select, textarea'));
        const hitTest = (x: number, y: number) => {
          const bounds = container.getBoundingClientRect();
          if (!bounds.width || !bounds.height || x < bounds.left || x > bounds.right || y < bounds.top || y > bounds.bottom) return -1;
          pointerPosition.set(((x - bounds.left) / bounds.width) * 2 - 1, -((y - bounds.top) / bounds.height) * 2 + 1);
          graphic.scene.updateMatrixWorld(true);
          raycaster.setFromCamera(pointerPosition, camera);
          for (const hit of raycaster.intersectObjects(objects.map(({ object }) => object), true)) {
            let current: Three.Object3D | null = hit.object;
            let index = -1;
            let isVisible = true;
            while (current) {
              if (!current.visible) isVisible = false;
              if (index < 0) index = objects.findIndex(({ object }) => object === current);
              current = current.parent;
            }
            if (isVisible && index >= 0) return index;
          }
          return -1;
        };
        const updateSelection = (index: number, activate = true) => {
          selected = index;
          setSelection(objects[index].label);
          interactionStarts[index] = elapsed;
          const vineIndex = graphic.vines.findIndex(({ object }) => object === objects[index].object);
          if (activate && vineIndex >= 0 && !motionRef.current && storyTime < mergeStart + vineIndex * mergeDuration) growthStarts[vineIndex] = storyTime;
          if (activate && objects[index].object === graphic.banyan && !motionRef.current) {
            storyTime = 0;
            previousTime = 0;
            graphic.vines.forEach((_, i) => { growthStarts[i] = i * 180; });
            applyStory(storyTime, true);
            render();
          }
          if (motionRef.current) {
            applyStory(storyEnd, true);
            render();
          }
        };
        const clearHiddenSelection = () => {
          if (selected >= 0 && !objects[selected].object.visible) {
            selected = -1;
            setSelection('');
          }
          if (hovered >= 0 && !objects[hovered].object.visible) {
            hovered = -1;
            if (hero) hero.style.cursor = '';
          }
        };
        const onPointerMove = (event: Event) => {
          if (!(event instanceof PointerEvent) || event.pointerType !== 'mouse' || !hero) return;
          const bounds = hero.getBoundingClientRect();
          if (!motionRef.current) {
            pointer.x = ((event.clientX - bounds.left) / bounds.width - 0.5) * 2;
            pointer.y = ((event.clientY - bounds.top) / bounds.height - 0.5) * 2;
          }
          hovered = isControl(event.target) ? -1 : hitTest(event.clientX, event.clientY);
          hero.style.cursor = hovered >= 0 ? 'pointer' : '';
        };
        const onPointerLeave = () => {
          pointer.x = 0;
          pointer.y = 0;
          hovered = -1;
          if (hero) hero.style.cursor = '';
        };
        const onPointerDown = (event: Event) => {
          if (!(event instanceof PointerEvent) || isControl(event.target)) return;
          pointerDown = { x: event.clientX, y: event.clientY, id: event.pointerId };
        };
        const onPointerUp = (event: Event) => {
          if (!(event instanceof PointerEvent) || !pointerDown || pointerDown.id !== event.pointerId) return;
          const distance = Math.hypot(event.clientX - pointerDown.x, event.clientY - pointerDown.y);
          pointerDown = undefined;
          if (distance > 10 || isControl(event.target)) return;
          const index = hitTest(event.clientX, event.clientY);
          if (index >= 0) updateSelection(index);
        };
        const onKeyDown = (event: KeyboardEvent) => {
          if (event.key === 'ArrowRight' || event.key === 'ArrowDown' || event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
            event.preventDefault();
            const step = event.key === 'ArrowRight' || event.key === 'ArrowDown' ? 1 : -1;
            let next = selected < 0 ? (step > 0 ? 0 : objects.length - 1) : (selected + step + objects.length) % objects.length;
            while (!objects[next].object.visible) next = (next + step + objects.length) % objects.length;
            updateSelection(next, false);
          } else if ((event.key === 'Enter' || event.key === ' ') && selected >= 0) {
            event.preventDefault();
            updateSelection(selected);
          }
        };
        const resize = () => {
          const width = container.clientWidth;
          const height = container.clientHeight;
          if (!width || !height || contextLost) return;
          const aspect = width / height;
          const extent = aspect < 1 ? 2.8 / aspect : 2.8;
          camera.aspect = aspect;
          camera.fov = three.MathUtils.radToDeg(2 * Math.atan(extent / camera.position.z));
          camera.updateProjectionMatrix();
          activeRenderer.setSize(width, height, false);
          render();
        };
        const tick = (time: number) => {
          frame = 0;
          if (!visible || document.hidden || contextLost || motionRef.current) return;
          const storyDelta = previousTime ? time - previousTime : 0;
          const delta = Math.min(storyDelta, 50);
          elapsed += delta;
          storyTime += storyDelta;
          if (storyTime >= loopEnd) {
            storyTime %= loopEnd;
            graphic.vines.forEach((_, i) => { growthStarts[i] = i * 180; });
          }
          previousTime = time;
          const easing = 1 - Math.exp(-3 * delta / 1000);
          graphic.artwork.rotation.x = three.MathUtils.lerp(graphic.artwork.rotation.x, -pointer.y * 0.08, easing);
          graphic.artwork.rotation.y = three.MathUtils.lerp(graphic.artwork.rotation.y, Math.sin(elapsed * 0.00035) * 0.1 + pointer.x * 0.15, easing);
          graphic.artwork.position.y = Math.sin(elapsed * 0.0007) * 0.07;
          graphic.foliage.rotation.z = Math.sin(elapsed * 0.0008) * 0.035;
          graphic.phone.rotation.y = -0.35 + Math.sin(elapsed * 0.0006) * 0.08;
          graphic.drive.rotation.z = -0.25 + Math.sin(elapsed * 0.00055) * 0.05;
          graphic.memory.rotation.z = -0.35 + Math.sin(elapsed * 0.0007 + 1) * 0.07;
          graphic.controller.rotation.y = -0.55 + Math.sin(elapsed * 0.0006 + 2) * 0.1;
          graphic.processor.rotation.y = 0.3 + Math.sin(elapsed * 0.00055 + 1) * 0.1;
          graphic.storage.rotation.z = -0.35 + Math.sin(elapsed * 0.0006 + 2) * 0.05;
          graphic.batteries.rotation.z = 0.45 + Math.sin(elapsed * 0.0007 + 3) * 0.06;
          applyStory(storyTime);
          clearHiddenSelection();
          objects.forEach(({ object }, index) => {
            const progress = (elapsed - interactionStarts[index]) / 900;
            const pulse = progress >= 0 && progress < 1 ? Math.sin(progress * Math.PI) * 0.1 : 0;
            const target = baseScales[index] * ((index === hovered || index === selected ? 1.1 : 1) + pulse);
            object.scale.setScalar(index < devices.length ? target : three.MathUtils.lerp(object.scale.x, target, easing));
          });
          graphic.particles.forEach((particle, i) => {
            particle.position.y = Math.cos(i * 1.7) * 1.9 + Math.sin(elapsed * 0.001 + i) * 0.09;
            particle.position.x = Math.sin(i * 2.4) * 2.4 + Math.cos(elapsed * 0.0007 + i) * 0.08;
            particle.scale.setScalar((0.018 + (i % 3) * 0.008) * (0.8 + 0.2 * Math.sin(elapsed * 0.002 + i)));
          });
          render();
          frame = requestAnimationFrame(tick);
        };
        const syncAnimation = () => {
          if (frame) cancelAnimationFrame(frame);
          frame = 0;
          previousTime = 0;
          if (motionRef.current) {
            storyTime = storyEnd;
            applyStory(storyTime, true);
            clearHiddenSelection();
            render();
          }
          if (visible && !document.hidden && !contextLost && !motionRef.current) frame = requestAnimationFrame(tick);
        };
        const onContextLost = (event: Event) => {
          event.preventDefault();
          contextLost = true;
          syncAnimation();
          setReady(false);
          console.error('Home hero WebGL context was lost; showing static artwork.');
        };
        const resizeObserver = new ResizeObserver(resize);
        const intersectionObserver = new IntersectionObserver(([entry]) => {
          visible = entry.isIntersecting;
          syncAnimation();
        });
        cleanup = () => {
          syncRef.current = () => {};
          if (frame) cancelAnimationFrame(frame);
          resizeObserver.disconnect();
          intersectionObserver.disconnect();
          document.removeEventListener('visibilitychange', syncAnimation);
          hero?.removeEventListener('pointermove', onPointerMove);
          hero?.removeEventListener('pointerleave', onPointerLeave);
          hero?.removeEventListener('pointerdown', onPointerDown);
          hero?.removeEventListener('pointerup', onPointerUp);
          container.removeEventListener('keydown', onKeyDown);
          if (hero) hero.style.cursor = '';
          activeRenderer.domElement.removeEventListener('webglcontextlost', onContextLost);
          disposeScene(graphic.scene);
          graphic.key.shadow.dispose();
          activeRenderer.dispose();
          activeRenderer.forceContextLoss();
          activeRenderer.domElement.remove();
        };
        cleanupReady = true;
        syncRef.current = syncAnimation;
        activeRenderer.domElement.addEventListener('webglcontextlost', onContextLost);
        document.addEventListener('visibilitychange', syncAnimation);
        hero?.addEventListener('pointermove', onPointerMove);
        hero?.addEventListener('pointerleave', onPointerLeave);
        hero?.addEventListener('pointerdown', onPointerDown);
        hero?.addEventListener('pointerup', onPointerUp);
        container.addEventListener('keydown', onKeyDown);
        resizeObserver.observe(container);
        intersectionObserver.observe(container);
        resize();
        syncAnimation();
        setReady(true);

        const loader = import('three/addons/loaders/GLTFLoader.js').then(({ GLTFLoader }) => new GLTFLoader());
        const loadModel = (url: string, name: string, install: (model: Three.Group) => void) => {
          void loader.then((gltfLoader) => gltfLoader.loadAsync(url)).then((gltf) => {
            if (cancelled || contextLost) {
              disposeScene(gltf.scene);
              return;
            }
            try {
              gltf.scene.traverse((object) => {
                if (object instanceof three.Mesh) {
                  object.castShadow = true;
                  object.receiveShadow = true;
                }
              });
              install(gltf.scene);
              render();
            } catch (error) {
              if (!gltf.scene.parent) disposeScene(gltf.scene);
              throw error;
            }
          }).catch((error: unknown) => {
            if (!cancelled) console.error(`Home hero ${name} model could not load; showing procedural artwork.`, error);
          });
        };
        loadModel(circuitBoardUrl, 'circuit-board', (scene) => {
          const center = new three.Box3().setFromObject(scene).getCenter(new three.Vector3());
          scene.position.sub(center);
          const oriented = new three.Group();
          oriented.rotation.x = Math.PI / 2;
          oriented.scale.setScalar(5.2);
          oriented.add(scene);
          graphic.board.children.forEach((child) => { if (!child.userData.heroVine) child.visible = false; });
          graphic.board.add(oriented);
        });
        loadModel(smartphoneUrl, 'smartphone', (scene) => {
          const bounds = new three.Box3().setFromObject(scene);
          const center = bounds.getCenter(new three.Vector3());
          const height = bounds.getSize(new three.Vector3()).y;
          if (!height) throw new Error('The smartphone model has no height.');
          scene.position.sub(center);
          const model = new three.Group();
          model.scale.setScalar(1.48 / height);
          model.add(scene);
          graphic.phone.children.forEach((child) => { if (!child.userData.heroVine) child.visible = false; });
          graphic.phone.add(model);
        });
        loadModel(hardDriveUrl, 'hard-drive', (scene) => {
          const bounds = new three.Box3().setFromObject(scene);
          const center = bounds.getCenter(new three.Vector3());
          const size = bounds.getSize(new three.Vector3());
          const extent = Math.max(size.x, size.y, size.z);
          if (!extent) throw new Error('The hard-drive model has no size.');
          scene.position.sub(center);
          const model = new three.Group();
          model.rotation.x = Math.PI / 2;
          model.scale.setScalar(1.15 / extent);
          model.add(scene);
          graphic.drive.children.forEach((child) => { if (!child.userData.heroVine) child.visible = false; });
          graphic.drive.add(model);
        });
        loadModel(banyanUrl, 'banyan', (scene) => {
          const bounds = new three.Box3().setFromObject(scene);
          const center = bounds.getCenter(new three.Vector3());
          const height = bounds.getSize(new three.Vector3()).y;
          if (!height) throw new Error('The banyan model has no height.');
          const trunk = scene.getObjectByName('Host_tree_remnant');
          const roots = scene.getObjectByName('Root_lattice_trunk_and_limbs');
          const hangingRoots = scene.getObjectByName('Aerial_prop_roots');
          const foliageMasses = scene.getObjectByName('Foliage_masses');
          const leafClusters = scene.getObjectByName('Leaf_clusters');
          if (!(trunk instanceof three.Mesh) || !(roots instanceof three.Mesh) || !(hangingRoots instanceof three.Mesh)
            || !(trunk.material instanceof three.MeshStandardMaterial)
            || !(roots.material instanceof three.MeshStandardMaterial)
            || !(hangingRoots.material instanceof three.MeshStandardMaterial)
            || !foliageMasses || !leafClusters
            || !trunk.parent || roots.parent !== trunk.parent
            || hangingRoots.parent !== trunk.parent || foliageMasses.parent !== trunk.parent
            || leafClusters.parent !== trunk.parent) {
            throw new Error('The banyan model is missing its tree parts.');
          }
          const trunkMap = trunk.material.map;
          trunk.material.map = roots.material.map;
          trunk.material.color.copy(roots.material.color);
          if (trunkMap && trunkMap !== roots.material.map) {
            trunkMap.dispose();
            if (typeof ImageBitmap !== 'undefined' && trunkMap.source.data instanceof ImageBitmap) trunkMap.source.data.close();
          }
          const originalGeometry = trunk.geometry;
          const barkGeometry = new three.CylinderGeometry(1, 1, 10.5, 96, 96, true);
          const positions = barkGeometry.getAttribute('position');
          for (let i = 0; i < positions.count; i++) {
            const y = positions.getY(i) + 5.25;
            const heightFraction = y / 10.5;
            const angle = Math.atan2(positions.getZ(i), positions.getX(i));
            const flute = 0.5 + 0.5 * Math.cos(angle * 6 + 0.25 * Math.sin(y * 0.45));
            const buttress = (1 - three.MathUtils.smoothstep(heightFraction, 0, 0.48)) * flute;
            const grain = 0.09 * Math.sin(angle * 17 + 0.4 * Math.sin(y * 0.8))
              + 0.045 * Math.sin(angle * 29 - y * 0.35);
            const radius = (2.05 * (1 - heightFraction * 0.34) + buttress * 1.1 + grain)
              * (1 - 0.8 * three.MathUtils.smoothstep(heightFraction, 0.78, 1));
            positions.setXYZ(i,
              Math.cos(angle) * radius + 0.18 * Math.sin(heightFraction * 3),
              y,
              Math.sin(angle) * radius + 0.13 * Math.sin(heightFraction * 4));
          }
          barkGeometry.computeVertexNormals();
          barkGeometry.computeBoundingBox();
          barkGeometry.computeBoundingSphere();
          trunk.geometry = barkGeometry;
          originalGeometry.dispose();
          // Thicken the inner limbs while keeping the outer branch tips finer.
          const branchPositions = roots.geometry.getAttribute('position');
          const branchNormals = roots.geometry.getAttribute('normal');
          for (let i = 0; i < branchPositions.count; i++) {
            const x = branchPositions.getX(i);
            const y = branchPositions.getY(i);
            const z = branchPositions.getZ(i);
            const thickness = 0.48 * three.MathUtils.smoothstep(y, 4, 8)
              * (1 - 0.7 * three.MathUtils.smoothstep(Math.hypot(x, z), 2, 12));
            branchPositions.setXYZ(i,
              x + branchNormals.getX(i) * thickness,
              y + branchNormals.getY(i) * thickness,
              z + branchNormals.getZ(i) * thickness);
          }
          branchPositions.needsUpdate = true;
          roots.geometry.computeVertexNormals();
          roots.geometry.computeBoundingBox();
          roots.geometry.computeBoundingSphere();
          const barkMaterials = [trunk.material, roots.material, hangingRoots.material, graphic.bark];
          new three.TextureLoader().load(barkUrl, (texture) => {
            if (cancelled || contextLost) {
              texture.dispose();
              return;
            }
            texture.colorSpace = three.SRGBColorSpace;
            texture.wrapS = texture.wrapT = three.RepeatWrapping;
            texture.repeat.set(1, 2.5);
            texture.anisotropy = 4;
            const previousMaps = new Set(barkMaterials.map((material) => material.map).filter((map): map is Three.Texture => map !== null));
            barkMaterials.forEach((material) => {
              material.map = texture;
              material.color.set(0xc5b6a1);
              material.roughness = 1;
              material.needsUpdate = true;
            });
            previousMaps.forEach((map) => {
              map.dispose();
              if (typeof ImageBitmap !== 'undefined' && map.source.data instanceof ImageBitmap) map.source.data.close();
            });
            render();
          }, undefined, (error) => {
            if (!cancelled) console.error('Home hero bark texture could not load; using the tree material.', error);
          });
          new three.TextureLoader().load(barkNormalUrl, (texture) => {
            if (cancelled || contextLost) {
              texture.dispose();
              return;
            }
            texture.wrapS = texture.wrapT = three.RepeatWrapping;
            texture.repeat.set(1, 2.5);
            texture.anisotropy = 4;
            barkMaterials.forEach((material) => {
              material.normalMap = texture;
              material.normalScale.set(0.55, 0.55);
              material.needsUpdate = true;
            });
            render();
          }, undefined, (error) => {
            if (!cancelled) console.error('Home hero bark normal map could not load; using smooth bark.', error);
          });
          const parent = trunk.parent;
          const stemStage = new three.Group();
          const branchStage = new three.Group();
          const aerialStage = new three.Group();
          const canopyStage = new three.Group();
          branchStage.position.y = 10.5;
          aerialStage.position.y = 13.5;
          canopyStage.position.y = 9;
          roots.position.y -= branchStage.position.y;
          hangingRoots.position.y -= aerialStage.position.y;
          foliageMasses.position.y -= canopyStage.position.y;
          leafClusters.position.y -= canopyStage.position.y;
          stemStage.add(trunk);
          branchStage.add(roots);
          aerialStage.add(hangingRoots);
          canopyStage.add(foliageMasses, leafClusters);
          modelFoliage = [foliageMasses, leafClusters];
          if (foliageStage) modelFoliage.forEach((object) => { object.visible = false; });
          parent.add(stemStage, branchStage, aerialStage, canopyStage);
          treeStages = { stem: stemStage, branches: branchStage, aerial: aerialStage, canopy: canopyStage };
          scene.position.set(-center.x, -bounds.min.y, -center.z);
          scene.traverse((object) => { if (object instanceof three.Mesh) object.castShadow = false; });
          const model = new three.Group();
          model.scale.setScalar(3.2 / height);
          treeTipHeight = (10.5 - bounds.min.y) * model.scale.y;
          model.add(scene);
          graphic.banyanGrowth.add(model);
          graphic.banyanFallback.visible = false;
          applyStory(storyTime);
        });
        loadModel(foliageUrl, 'banyan foliage', (scene) => {
          const variants = ['anthurium_botany_01_a', 'anthurium_botany_01_b', 'anthurium_botany_01_c']
            .map((name) => {
              const variant = scene.getObjectByName(name);
              if (!(variant instanceof three.Mesh)) throw new Error('The foliage model is missing its leaves.');
              return variant;
            });
          scene.updateMatrixWorld(true);
          const transform = new three.Object3D();
          const tint = new three.Color();
          const stage = new three.Group();
          stage.position.y = 1.7;
          variants.forEach((variant, variantIndex) => {
            const geometry = variant.geometry.clone().applyMatrix4(variant.matrixWorld);
            geometry.computeBoundingBox();
            if (!geometry.boundingBox) throw new Error('The foliage model has no bounds.');
            const center = geometry.boundingBox.getCenter(new three.Vector3());
            geometry.translate(-center.x, -center.y, -center.z);
            const clusters = new three.InstancedMesh(geometry, variant.material, 24);
            for (let i = 0; i < clusters.count; i++) {
              const index = variantIndex * clusters.count + i;
              const column = index % 12;
              const row = Math.floor(index / 12);
              const x = (column - 5.5) * 0.35 + Math.sin(index * 12.3) * 0.16;
              const crown = Math.max(0, 1 - (x * x) / 4.5);
              transform.position.set(x, 1.85 + row * 0.21 + crown * 0.23 + Math.cos(index * 7.1) * 0.12 - 1.7, 0.1 + (index % 4) * 0.22);
              transform.rotation.set(0.25 + Math.sin(index * 3.1) * 0.35, Math.sin(index * 7.3) * 1.1, Math.cos(index * 4.9) * 0.5);
              transform.scale.setScalar(0.72 + (index % 5) * 0.06);
              transform.updateMatrix();
              clusters.setMatrixAt(i, transform.matrix);
              tint.setRGB(0.78 + (index % 4) * 0.055, 0.84 + (index % 5) * 0.035, 0.76 + (index % 3) * 0.06);
              clusters.setColorAt(i, tint);
            }
            clusters.castShadow = false;
            stage.add(clusters);
          });
          scene.visible = false;
          graphic.banyanGrowth.add(scene, stage);
          foliageStage = stage;
          modelFoliage?.forEach((object) => { object.visible = false; });
          applyStory(storyTime);
        });
        loadModel(fernUrl, 'fern', (scene) => {
          const fern = scene.getObjectByName('fern_02_b');
          const smallFern = scene.getObjectByName('fern_02_a');
          const alternateFern = scene.getObjectByName('fern_02_d');
          if (!fern) throw new Error('The fern model is missing its foliage.');
          if (!smallFern || !alternateFern) throw new Error('The fern model is missing its smaller foliage.');
          const fernVariants = [smallFern, alternateFern].map((plant) => {
            const size = new three.Box3().setFromObject(plant).getSize(new three.Vector3());
            const extent = Math.max(size.x, size.z);
            if (!extent) throw new Error('The smaller fern model has no size.');
            return { plant, extent };
          });
          scene.children.forEach((child) => { child.visible = child === fern; });
          const bounds = new three.Box3().setFromObject(fern);
          const center = bounds.getCenter(new three.Vector3());
          const size = bounds.getSize(new three.Vector3());
          const extent = Math.max(size.x, size.z);
          if (!extent) throw new Error('The fern model has no size.');
          scene.position.sub(center);
          const model = new three.Group();
          model.rotation.x = 1.05;
          model.scale.setScalar(1.8 / extent);
          model.add(scene);
          graphic.foliage.children.forEach((child) => { child.visible = false; });
          graphic.foliage.add(model);
          graphic.vines.forEach(({ vine, fallback, height }, index) => {
            for (let i = 0; i < 2; i++) {
              const { plant, extent: frondExtent } = fernVariants[(index + i) % fernVariants.length];
              const frond = plant.clone();
              frond.visible = true;
              frond.position.set(0, height * (0.42 + i * 0.48), 0.05);
              frond.rotation.set(1.05, 0, (index % 2 ? -1 : 1) * (0.18 + i * 0.25));
              frond.scale.setScalar(Math.min(0.58, height * 0.7) / frondExtent);
              frond.traverse((object) => { if (object instanceof three.Mesh) object.castShadow = false; });
              vine.add(frond);
            }
            fallback.visible = false;
          });
        });
      } catch (error) {
        if (cleanupReady) {
          cleanup();
          cleanup = () => {};
        } else {
          if (scene) disposeScene(scene);
          renderer?.dispose();
          renderer?.forceContextLoss();
          renderer?.domElement.remove();
        }
        console.error('Home hero graphics could not start; showing static artwork.', error);
      }
    }).catch((error: unknown) => {
      if (!cancelled) console.error('Home hero graphics could not load; showing static artwork.', error);
    });

    return () => {
      cancelled = true;
      cleanup();
    };
  }, []);

  return (
    <div ref={containerRef} className={`home-hero-art${ready ? ' is-ready' : ''}`} role="group" tabIndex={ready ? 0 : -1}
      aria-label="Interactive hero artwork. Use arrow keys to select objects. Select the banyan tree and press Enter to replay its growth."
      aria-hidden={!ready}>
      <div className="home-hero-fallback" aria-hidden="true"><CircuitBoard size={110} strokeWidth={1} /></div>
      <span className="home-hero-accessible-status" aria-live="polite">{selection}</span>
    </div>
  );
}
