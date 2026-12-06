import { useEffect, useRef, useState } from 'react';
import { Battery, CircuitBoard, Database, Factory, FileCheck2, HardHat, Laptop, Recycle, ShieldCheck, type LucideIcon } from 'lucide-react';
import type * as Three from 'three';
import circuitBoardUrl from '../assets/models/circuit-board.glb?url';
import hardDriveUrl from '../assets/models/hard-drive.glb?url';
import smartphoneUrl from '../assets/models/smartphone.glb?url';
import realDroneUrl from '../assets/models/real-drone.glb?url';
import ceramicStarterUrl from '../assets/models/ceramic-starter.glb?url';
import neodymiumPhotoUrl from '../assets/images/neodymium.webp?url';
import dysprosiumPhotoUrl from '../assets/images/dysprosium.webp?url';
import praseodymiumPhotoUrl from '../assets/images/praseodymium.webp?url';
import lanthanumPhotoUrl from '../assets/images/lanthanum.webp?url';
import ceriumPhotoUrl from '../assets/images/cerium.webp?url';
import terbiumPhotoUrl from '../assets/images/terbium.webp?url';
import europiumPhotoUrl from '../assets/images/europium.webp?url';
import yttriumPhotoUrl from '../assets/images/yttrium.webp?url';
import { createStudioEnvironment } from './heroLighting';

type ThreeModule = typeof import('three');

const fallbackIcons: Record<string, LucideIcon> = {
  'e-waste-recycling': CircuitBoard,
  'data-destruction': ShieldCheck,
  'itad-asset-buyback': Laptop,
  'epr-documentation': FileCheck2,
  'battery-recycling': Battery,
  'industrial-demolition-dismantling': Factory,
  'industrial-dismantling': Factory,
  'port-crane-dismantling': HardHat,
  'rare-earth-minerals': Database,
};

function createArtwork(three: ThreeModule, slug: string) {
  const scene = new three.Scene();
  scene.environment = createStudioEnvironment(three);
  scene.environmentIntensity = 0.8;
  const motion = new three.Group();
  const artwork = new three.Group();
  const accents = new three.Group();
  scene.add(motion);
  motion.add(artwork, accents);
  let phoneSlot: Three.Group | undefined;
  const rareEarthStageLabels: Array<{ sprite: Three.Sprite; setText: (text: string) => void }> = [];
  const rareEarthStageMinerals: Three.Group[] = [];
  const rareEarthStageObjects: Three.Group[] = [];

  const blue = new three.MeshStandardMaterial({ color: 0x632b35, metalness: 0.42, roughness: 0.43 });
  const deep = new three.MeshStandardMaterial({ color: 0x632b35, metalness: 0.35, roughness: 0.48 });
  const copper = new three.MeshStandardMaterial({ color: 0xd98227, metalness: 0.8, roughness: 0.3 });
  const metal = new three.MeshStandardMaterial({ color: 0x99aeb5, metalness: 0.8, roughness: 0.32 });
  const light = new three.MeshStandardMaterial({ color: 0xe4e9e3, metalness: 0.08, roughness: 0.75 });
  const boxGeometry = new three.BoxGeometry(1, 1, 1);

  function box(group: Three.Group, size: [number, number, number], position: [number, number, number], material: Three.Material) {
    const mesh = new three.Mesh(boxGeometry, material);
    mesh.scale.set(...size);
    mesh.position.set(...position);
    group.add(mesh);
    return mesh;
  }

  function ring(group: Three.Group, radius: number, tube: number, material: Three.Material) {
    const mesh = new three.Mesh(new three.TorusGeometry(radius, tube, 10, 80), material);
    group.add(mesh);
    return mesh;
  }

  function disk(group: Three.Group, radius: number, depth: number, position: [number, number, number], material: Three.Material) {
    const mesh = new three.Mesh(new three.CylinderGeometry(radius, radius, depth, 48), material);
    mesh.rotation.x = Math.PI / 2;
    mesh.position.set(...position);
    group.add(mesh);
    return mesh;
  }

  function cylinder(group: Three.Group, radius: number, height: number, position: [number, number, number], material: Three.Material) {
    const mesh = new three.Mesh(new three.CylinderGeometry(radius, radius, height, 32), material);
    mesh.position.set(...position);
    group.add(mesh);
    return mesh;
  }

  if (slug === 'e-waste-recycling') {
    box(artwork, [2.45, 1.8, 0.14], [0, 0, 0], blue);
    box(artwork, [0.8, 0.7, 0.18], [-0.12, 0.03, 0.17], deep);
    box(artwork, [0.55, 0.45, 0.02], [-0.12, 0.03, 0.27], metal);
    box(artwork, [0.47, 0.37, 0.02], [-0.12, 0.03, 0.29], deep);
    for (let i = 0; i < 7; i++) {
      const offset = (i - 3) * 0.095;
      box(artwork, [0.13, 0.035, 0.035], [-0.57, offset + 0.03, 0.15], copper);
      box(artwork, [0.13, 0.035, 0.035], [0.33, offset + 0.03, 0.15], copper);
      box(artwork, [0.035, 0.13, 0.035], [offset - 0.12, 0.43, 0.15], copper);
      box(artwork, [0.035, 0.13, 0.035], [offset - 0.12, -0.37, 0.15], copper);
    }
    for (let i = 0; i < 4; i++) {
      const y = 0.62 - i * 0.34;
      box(artwork, [0.32, 0.12, 0.1], [0.72, y, 0.13], deep);
      box(artwork, [0.1, 0.07, 0.04], [0.48, y, 0.1], copper);
      box(artwork, [0.1, 0.07, 0.04], [0.96, y, 0.1], copper);
      box(artwork, [0.28, 0.035, 0.02], [-0.91, y, 0.09], copper);
    }
    box(artwork, [0.48, 0.3, 0.3], [-1.03, -0.65, 0.13], metal);
    box(artwork, [0.31, 0.17, 0.03], [-1.03, -0.65, 0.3], deep);
    for (const x of [-1.1, 1.1]) {
      for (const y of [-0.77, 0.77]) {
        ring(artwork, 0.055, 0.018, copper).position.set(x, y, 0.08);
      }
    }
    for (const x of [-0.9, -0.65]) {
      disk(artwork, 0.095, 0.22, [x, 0.48, 0.19], metal);
      disk(artwork, 0.065, 0.02, [x, 0.48, 0.31], deep);
    }
    const memory = new three.Group();
    memory.position.set(0.35, 1.25, -0.15);
    memory.rotation.z = -0.15;
    box(memory, [1.35, 0.38, 0.1], [0, 0, 0], blue);
    for (let i = 0; i < 4; i++) {
      box(memory, [0.2, 0.19, 0.08], [-0.46 + i * 0.3, 0.02, 0.08], deep);
      box(memory, [0.1, 0.04, 0.03], [-0.46 + i * 0.3, -0.17, 0.06], copper);
    }
    artwork.add(memory);
  } else if (slug === 'data-destruction') {
    box(artwork, [2.1, 2.5, 0.22], [0, 0, 0], metal);
    box(artwork, [1.9, 2.3, 0.08], [0, 0, 0.13], deep);
    disk(artwork, 0.78, 0.09, [-0.13, 0.3, 0.2], metal);
    for (const radius of [0.48, 0.62, 0.72]) {
      ring(artwork, radius, 0.008, light).position.set(-0.13, 0.3, 0.25);
    }
    disk(artwork, 0.17, 0.08, [-0.13, 0.3, 0.29], deep);
    disk(artwork, 0.08, 0.04, [-0.13, 0.3, 0.35], copper);
    disk(artwork, 0.14, 0.11, [0.62, -0.55, 0.23], metal);
    const arm = box(artwork, [0.75, 0.12, 0.08], [0.34, -0.25, 0.32], metal);
    arm.rotation.z = -0.8;
    for (const x of [-0.88, 0.88]) {
      for (const y of [-1.08, 1.08]) disk(artwork, 0.055, 0.025, [x, y, 0.2], copper);
    }
    const shield = new three.Shape();
    shield.moveTo(-0.4, 0.22);
    shield.lineTo(0, 0.42);
    shield.lineTo(0.4, 0.22);
    shield.lineTo(0.34, -0.23);
    shield.lineTo(0, -0.48);
    shield.lineTo(-0.34, -0.23);
    shield.closePath();
    const shieldMesh = new three.Mesh(new three.ExtrudeGeometry(shield, { depth: 0.08, bevelEnabled: false }), deep);
    shieldMesh.position.set(0.78, -0.78, 0.45);
    accents.add(shieldMesh);
    const check = box(accents, [0.3, 0.055, 0.04], [0.82, -0.8, 0.55], copper);
    check.rotation.z = Math.PI / 4;
    const checkShort = box(accents, [0.16, 0.055, 0.04], [0.66, -0.86, 0.55], copper);
    checkShort.rotation.z = -Math.PI / 4;
    const ssd = new three.Group();
    ssd.position.set(-1.25, -0.9, 0.55);
    ssd.rotation.z = -0.22;
    box(ssd, [0.75, 0.98, 0.2], [0, 0, 0], deep);
    box(ssd, [0.6, 0.48, 0.03], [0, 0.12, 0.12], metal);
    box(ssd, [0.42, 0.04, 0.02], [0, 0.16, 0.14], light);
    box(ssd, [0.35, 0.06, 0.03], [0, -0.36, 0.12], copper);
    artwork.add(ssd);
  } else if (slug === 'itad-asset-buyback') {
    box(artwork, [2.45, 1.65, 0.14], [0, 0.42, -0.12], metal);
    box(artwork, [2.25, 1.47, 0.04], [0, 0.42, -0.03], deep);
    const canvas = document.createElement('canvas');
    canvas.width = 1024;
    canvas.height = 630;
    const context = canvas.getContext('2d');
    if (!context) throw new Error('Unable to create the service laptop screen.');
    const screen = context.createLinearGradient(0, 0, 1024, 630);
    screen.addColorStop(0, '#028AA4');
    screen.addColorStop(1, '#028AA4');
    context.fillStyle = screen;
    context.fillRect(0, 0, 1024, 630);
    context.fillStyle = '#52DFDD';
    context.font = 'bold 38px sans-serif';
    context.fillText('ASSET REVIEW', 72, 105);
    context.fillStyle = '#21BABC';
    context.fillRect(72, 135, 250, 5);
    context.fillStyle = '#099FAD';
    context.font = '24px sans-serif';
    context.fillText('Equipment  /  Recovery', 72, 193);
    for (let i = 0; i < 3; i++) {
      const x = 72 + i * 290;
      context.fillStyle = '#099FAD';
      context.fillRect(x, 245, 250, 220);
      context.fillStyle = '#52DFDD';
      context.fillRect(x + 25, 280, 100, 8);
      context.fillStyle = '#21BABC';
      context.fillRect(x + 25, 335, 170, 6);
      context.fillStyle = '#21BABC';
      context.fillRect(x + 25, 365, 140, 6);
    }
    const screenTexture = new three.CanvasTexture(canvas);
    screenTexture.colorSpace = three.SRGBColorSpace;
    const screenMaterial = new three.MeshStandardMaterial({ map: screenTexture, roughness: 0.28, metalness: 0.05 });
    const screenMesh = new three.Mesh(new three.PlaneGeometry(2.05, 1.26), screenMaterial);
    screenMesh.position.set(0, 0.42, 0);
    artwork.add(screenMesh);
    disk(artwork, 0.025, 0.02, [0, 1.17, 0.01], deep);
    box(artwork, [2.6, 0.16, 1.15], [0, -0.48, 0.48], metal);
    box(artwork, [2.28, 0.025, 0.65], [0, -0.39, 0.35], deep);
    for (let row = 0; row < 3; row++) {
      for (let column = 0; column < 10; column++) {
        box(artwork, [0.17, 0.02, 0.13], [-0.94 + column * 0.21, -0.37, 0.13 + row * 0.19], blue);
      }
    }
    box(artwork, [0.58, 0.015, 0.22], [0, -0.38, 0.91], deep);
    const phone = new three.Group();
    phone.position.set(1.48, 0.35, 0.45);
    phone.rotation.z = -0.16;
    box(phone, [0.46, 0.9, 0.14], [0, 0, 0], metal);
    box(phone, [0.38, 0.76, 0.02], [0, 0, 0.08], deep);
    box(phone, [0.3, 0.56, 0.02], [0, 0, 0.1], blue);
    disk(phone, 0.025, 0.02, [0, 0.34, 0.1], copper);
    artwork.add(phone);
    phoneSlot = phone;
  } else if (slug === 'epr-documentation') {
    box(artwork, [1.9, 2.45, 0.1], [-0.16, 0.03, -0.18], deep).rotation.z = 0.08;
    box(artwork, [1.72, 2.25, 0.04], [-0.12, 0.08, -0.09], light).rotation.z = 0.06;
    box(artwork, [1.72, 2.25, 0.04], [0, 0, 0], light);
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 672;
    const context = canvas.getContext('2d');
    if (!context) throw new Error('Unable to create the service document artwork.');
    context.fillStyle = '#52DFDD';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.fillStyle = '#099FAD';
    context.font = 'bold 42px sans-serif';
    context.fillText('EPR', 52, 94);
    context.font = 'bold 19px sans-serif';
    context.fillText('MATERIAL RECORDS', 52, 132);
    context.fillStyle = '#21BABC';
    context.fillRect(52, 153, 408, 5);
    context.font = '18px sans-serif';
    for (let i = 0; i < 4; i++) {
      const y = 215 + i * 87;
      context.strokeStyle = '#52DFDD';
      context.strokeRect(54, y - 18, 25, 25);
      context.fillStyle = '#099FAD';
      context.fillText(['COLLECTION', 'PROCESSING', 'RECORDS', 'REPORTING'][i], 98, y + 2);
      context.fillStyle = '#3DDBD9';
      context.fillRect(98, y + 15, 300, 5);
    }
    const documentTexture = new three.CanvasTexture(canvas);
    documentTexture.colorSpace = three.SRGBColorSpace;
    const documentMaterial = new three.MeshStandardMaterial({ map: documentTexture, roughness: 0.8 });
    const documentPage = new three.Mesh(new three.PlaneGeometry(1.72, 2.25), documentMaterial);
    documentPage.position.z = 0.025;
    artwork.add(documentPage);
    box(artwork, [0.58, 0.13, 0.08], [-0.16, 1.16, 0], metal);
    disk(artwork, 0.25, 0.035, [0.52, -0.82, 0.08], copper);
    ring(artwork, 0.18, 0.012, light).position.set(0.52, -0.82, 0.11);
    const pen = new three.Group();
    pen.position.set(1.18, -0.05, 0.35);
    pen.rotation.z = -0.18;
    cylinder(pen, 0.065, 1.55, [0, 0, 0], deep);
    cylinder(pen, 0.068, 0.23, [0, 0.65, 0], copper);
    cylinder(pen, 0.045, 0.16, [0, -0.84, 0], metal);
    artwork.add(pen);
    const report = new three.Group();
    report.position.set(-1.1, 0.25, -0.42);
    report.rotation.z = 0.2;
    box(report, [0.75, 1.2, 0.12], [0, 0, 0], blue);
    for (let i = 0; i < 3; i++) {
      box(report, [0.4, 0.035, 0.02], [0, 0.25 - i * 0.2, 0.07], copper);
    }
    artwork.add(report);
  } else if (slug === 'rare-earth-minerals') {
    const createHeroLabel = (text: string, width = 2.05) => {
      const canvas = document.createElement('canvas');
      canvas.width = 512;
      canvas.height = 128;
      const context = canvas.getContext('2d');
      if (!context) throw new Error('Unable to create the Rare Earth application label.');
      const texture = new three.CanvasTexture(canvas);
      texture.colorSpace = three.SRGBColorSpace;
      const sprite = new three.Sprite(new three.SpriteMaterial({ map: texture, transparent: true, depthTest: false }));
      sprite.scale.set(width, 0.405, 1);
      const setText = (nextText: string) => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        context.fillStyle = 'rgba(2,138,164,.92)';
        context.beginPath();
        context.roundRect(8, 8, 496, 112, 20);
        context.fill();
        context.strokeStyle = '#52DFDD';
        context.lineWidth = 4;
        context.stroke();
        context.fillStyle = '#eaf7f4';
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.font = '700 30px sans-serif';
        context.fillText(nextText, 256, 64);
        texture.needsUpdate = true;
      };
      setText(text);
      return { sprite, setText };
    };

    const createMineralPhoto = (photoUrl: string) => {
      const group = new three.Group();
      const texture = new three.TextureLoader().load(photoUrl);
      texture.colorSpace = three.SRGBColorSpace;
      const photoMaterial = new three.MeshPhysicalMaterial({
        map: texture,
        roughness: 0.38,
        metalness: 0.08,
        clearcoat: 0.25,
        side: three.DoubleSide,
      });
      const photo = new three.Mesh(new three.PlaneGeometry(1.62, 1.32), photoMaterial);
      photo.position.z = 0.08;
      photo.castShadow = true;
      group.add(photo);
      const frameMaterial = new three.MeshPhysicalMaterial({ color: 0xfdcca2, metalness: 0.72, roughness: 0.22, clearcoat: 0.38 });
      box(group, [1.78, 0.08, 0.09], [0, 0.76, 0], frameMaterial);
      box(group, [1.78, 0.08, 0.09], [0, -0.76, 0], frameMaterial);
      box(group, [0.08, 1.58, 0.09], [-0.85, 0, 0], frameMaterial);
      box(group, [0.08, 1.58, 0.09], [0.85, 0, 0], frameMaterial);
      group.rotation.z = -0.04;
      return group;
    };

    const createMotor = (ev: boolean) => {
      const group = new three.Group();
      const motorMaterial = new three.MeshPhysicalMaterial({ color: ev ? 0x4a7f82 : 0x4f6870, metalness: 0.78, roughness: 0.22, clearcoat: 0.45 });
      const copperMaterial = new three.MeshStandardMaterial({ color: 0xb36d48, metalness: 0.72, roughness: 0.25 });
      const blackMaterial = new three.MeshPhysicalMaterial({ color: 0x10191c, metalness: 0.68, roughness: 0.28 });
      cylinder(group, 0.68, 1.35, [0, 0, 0], motorMaterial).rotation.z = Math.PI / 2;
      disk(group, 0.72, 0.12, [-0.72, 0, 0], motorMaterial);
      disk(group, 0.72, 0.12, [0.72, 0, 0], motorMaterial);
      cylinder(group, 0.14, 1.85, [0, 0, 0], copperMaterial).rotation.z = Math.PI / 2;
      for (let i = 0; i < (ev ? 8 : 5); i++) {
        ring(group, 0.78, 0.025, copperMaterial).position.set(-0.45 + i * 0.13, 0, 0);
      }
      for (let i = 0; i < 12; i++) {
        const fin = box(group, [0.08, 0.09, 1.38], [0, -0.62 + i * 0.112, 0], blackMaterial);
        fin.rotation.z = 0;
      }
      return group;
    };

    const createAlloyIngots = () => {
      const group = new three.Group();
      const alloy = new three.MeshPhysicalMaterial({ color: 0xd4b28a, metalness: 0.82, roughness: 0.2, clearcoat: 0.35 });
      for (let i = 0; i < 3; i++) {
        const ingot = box(group, [1.15, 0.42, 0.72], [0, -0.48 + i * 0.5, 0], alloy);
        ingot.rotation.z = (i - 1) * 0.08;
      }
      return group;
    };

    const createLens = () => {
      const group = new three.Group();
      const glass = new three.MeshPhysicalMaterial({ color: 0x83c6d2, metalness: 0.12, roughness: 0.08, transmission: 0.58, thickness: 0.4, clearcoat: 1 });
      const housing = new three.MeshStandardMaterial({ color: 0x27383d, metalness: 0.65, roughness: 0.25 });
      cylinder(group, 0.72, 0.18, [0, 0, 0], housing).rotation.x = Math.PI / 2;
      cylinder(group, 0.58, 0.16, [0, 0, 0.16], glass).rotation.x = Math.PI / 2;
      cylinder(group, 0.44, 0.12, [0, 0, 0.28], glass).rotation.x = Math.PI / 2;
      ring(group, 0.63, 0.035, housing).position.z = 0.25;
      ring(group, 0.48, 0.022, copper).position.z = 0.27;
      ring(group, 0.34, 0.018, housing).position.z = 0.36;
      return group;
    };

    const createPolishingPad = () => {
      const group = new three.Group();
      const housing = new three.MeshPhysicalMaterial({ color: 0x263e46, metalness: 0.62, roughness: 0.22, clearcoat: 0.4 });
      const pad = new three.MeshPhysicalMaterial({ color: 0xd5d6c8, roughness: 0.72, metalness: 0.05 });
      cylinder(group, 0.82, 0.16, [0, -0.08, 0], housing).rotation.x = Math.PI / 2;
      cylinder(group, 0.69, 0.12, [0, 0.04, 0.04], pad).rotation.x = Math.PI / 2;
      cylinder(group, 0.18, 0.9, [0, 0.56, 0], housing);
      return group;
    };

    const createDisplay = () => {
      const group = new three.Group();
      const frame = new three.MeshPhysicalMaterial({ color: 0x26383d, metalness: 0.72, roughness: 0.24 });
      box(group, [1.65, 1.05, 0.12], [0, 0, 0], frame);
      const screen = new three.MeshStandardMaterial({ color: 0x69a8bd, emissive: 0x1a5a70, emissiveIntensity: 0.75, roughness: 0.2 });
      box(group, [1.46, 0.86, 0.02], [0, 0, 0.08], screen);
      for (let i = 0; i < 5; i++) {
        box(group, [0.18, 0.035, 0.01], [0.48 - i * 0.24, -0.33, 0.1], copper);
      }
      cylinder(group, 0.08, 0.5, [0, -0.74, 0], frame);
      box(group, [0.72, 0.08, 0.42], [0, -1.02, 0], frame);
      return group;
    };

    const createLighting = () => {
      const group = new three.Group();
      const bulbGlass = new three.MeshPhysicalMaterial({ color: 0xe6f5ef, roughness: 0.08, transmission: 0.72, thickness: 0.2, clearcoat: 1 });
      const bulb = new three.Mesh(new three.SphereGeometry(0.64, 32, 20), bulbGlass);
      bulb.scale.y = 1.15;
      group.add(bulb);
      cylinder(group, 0.32, 0.32, [0, -0.74, 0], deep);
      ring(group, 0.38, 0.035, copper).position.y = -0.9;
      return group;
    };

    const createCeramics = () => {
      const group = new three.Group();
      const ceramic = new three.MeshPhysicalMaterial({ color: 0xe1c9a6, roughness: 0.48, metalness: 0.04, clearcoat: 0.25 });
      for (let i = 0; i < 4; i++) {
        const tile = box(group, [0.55, 0.55, 0.55], [-0.72 + (i % 2) * 1.44, -0.45 + Math.floor(i / 2) * 0.72, 0], ceramic);
        tile.rotation.set((i % 2) * 0.08, (i % 3) * 0.1, (i % 2) * 0.05);
      }
      return group;
    };

    const stages = [
      { mineral: 'Nd', name: 'NEODYMIUM', use: 'HARD DRIVES & MOTORS', photo: neodymiumPhotoUrl, object: createMotor(false) },
      { mineral: 'Dy', name: 'DYSPROSIUM', use: 'HEAT-RESISTANT EV MOTORS', photo: dysprosiumPhotoUrl, object: createMotor(true) },
      { mineral: 'Pr', name: 'PRASEODYMIUM', use: 'SPECIALIST ALLOYS', photo: praseodymiumPhotoUrl, object: createAlloyIngots() },
      { mineral: 'La', name: 'LANTHANUM', use: 'OPTICAL GLASS', photo: lanthanumPhotoUrl, object: createLens() },
      { mineral: 'Ce', name: 'CERIUM', use: 'GLASS & COMPONENT POLISHING', photo: ceriumPhotoUrl, object: createPolishingPad() },
      { mineral: 'Tb', name: 'TERBIUM', use: 'DISPLAY PHOSPHORS', photo: terbiumPhotoUrl, object: createDisplay() },
      { mineral: 'Eu', name: 'EUROPIUM', use: 'DISPLAY & LIGHTING PHOSPHORS', photo: europiumPhotoUrl, object: createLighting() },
      { mineral: 'Y', name: 'YTTRIUM', use: 'CERAMICS & LIGHTING', photo: yttriumPhotoUrl, object: createCeramics() },
    ];

    stages.forEach((stage, index) => {
      const mineralGroup = createMineralPhoto(stage.photo);
      mineralGroup.position.set(-0.95, 0.05, 0);
      mineralGroup.visible = index === 0;
      artwork.add(mineralGroup);
      rareEarthStageMinerals.push(mineralGroup);

      stage.object.position.set(1.05, 0, 0);
      stage.object.visible = index === 0;
      artwork.add(stage.object);
      rareEarthStageObjects.push(stage.object);

      const label = createHeroLabel(`${stage.mineral} · ${stage.name}`, 2.2);
      label.sprite.position.set(-0.95, 1.45, 0.5);
      label.sprite.visible = index === 0;
      artwork.add(label.sprite);
      rareEarthStageLabels.push(label);

      const useLabel = createHeroLabel(stage.use, 1.72);
      useLabel.sprite.position.set(1.05, 1.28, 0.5);
      useLabel.sprite.visible = index === 0;
      artwork.add(useLabel.sprite);
      rareEarthStageLabels.push(useLabel);
    });
  } else if (slug === 'battery-recycling') {
    box(artwork, [2.4, 0.22, 1.05], [0, -1.02, 0], deep);
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 512;
    const context = canvas.getContext('2d');
    if (!context) throw new Error('Unable to create the service battery artwork.');
    const wrap = context.createLinearGradient(0, 0, 512, 0);
    wrap.addColorStop(0, '#028AA4');
    wrap.addColorStop(0.5, '#099FAD');
    wrap.addColorStop(1, '#028AA4');
    context.fillStyle = wrap;
    context.fillRect(0, 0, 512, 512);
    context.fillStyle = '#21BABC';
    context.fillRect(0, 38, 512, 15);
    context.fillRect(0, 451, 512, 10);
    context.fillStyle = '#52DFDD';
    context.textAlign = 'center';
    context.font = 'bold 43px sans-serif';
    context.fillText('Li-ion', 256, 200);
    context.font = '22px sans-serif';
    context.fillText('RECHARGEABLE', 256, 244);
    context.fillText('3.7 V  |  RECYCLE', 256, 282);
    const batteryTexture = new three.CanvasTexture(canvas);
    batteryTexture.colorSpace = three.SRGBColorSpace;
    const batteryWrap = new three.MeshStandardMaterial({ map: batteryTexture, metalness: 0.25, roughness: 0.45 });
    for (let i = 0; i < 3; i++) {
      const x = (i - 1) * 0.72;
      cylinder(artwork, 0.31, 1.55, [x, -0.02, 0], batteryWrap).rotation.y = Math.PI;
      cylinder(artwork, 0.31, 0.08, [x, 0.77, 0], metal);
      cylinder(artwork, 0.25, 0.025, [x, 0.825, 0], deep);
      cylinder(artwork, 0.12, 0.07, [x, 0.86, 0], metal);
      cylinder(artwork, 0.31, 0.09, [x, -0.84, 0], metal);
    }
  } else if (slug === 'port-crane-dismantling' || slug === 'industrial-demolition-dismantling' || slug === 'industrial-dismantling') {
    const isCrane = slug === 'port-crane-dismantling';
    box(artwork, [2.75, 0.25, 0.38], [0, 1.18, 0], copper);
    for (const x of [-1.05, 1.05]) {
      box(artwork, [0.25, 2.35, 0.4], [x, -0.05, 0], metal);
      box(artwork, [0.65, 0.18, 0.8], [x, -1.25, 0], deep);
      const brace = box(artwork, [0.12, 1.3, 0.2], [x * 0.76, 0.52, 0], blue);
      brace.rotation.z = x < 0 ? -0.46 : 0.46;
      for (const y of [-0.9, -0.35, 0.2, 0.75]) {
        disk(artwork, 0.035, 0.035, [x, y, 0.22], copper);
      }
    }
    box(artwork, [2.45, 0.08, 0.18], [0, 0.91, 0.21], metal);
    for (let i = 0; i < 5; i++) {
      const brace = box(artwork, [0.07, 0.52, 0.12], [-0.96 + i * 0.48, 1.04, 0.22], metal);
      brace.rotation.z = i % 2 ? -0.95 : 0.95;
    }
    box(artwork, [0.6, 0.24, 0.52], [0.18, 0.95, 0.05], deep);
    box(artwork, [0.035, 1.05, 0.035], [0.18, 0.3, 0.05], metal);
    if (isCrane) {
      box(artwork, [1.05, 0.62, 0.68], [0.18, -0.54, 0.05], blue);
      for (let i = 0; i < 4; i++) box(artwork, [0.035, 0.5, 0.03], [-0.2 + i * 0.25, -0.54, 0.41], metal);
    } else {
      box(artwork, [1.1, 0.6, 0.68], [0.18, -0.56, 0.05], deep);
      for (let i = 0; i < 3; i++) {
        const beam = box(artwork, [0.13, 0.8, 0.15], [-0.12 + i * 0.3, -0.5, 0.08], metal);
        beam.rotation.z = 0.8;
      }
    }
  } else {
    const globe = new three.Mesh(new three.SphereGeometry(0.92, 40, 24), blue);
    artwork.add(globe);
    ring(artwork, 0.93, 0.012, metal).rotation.x = Math.PI / 2;
    ring(artwork, 0.93, 0.012, metal).rotation.y = Math.PI / 2;
    ring(artwork, 0.93, 0.012, copper);
  }

  scene.add(new three.AmbientLight(0xffffff, 1.0));
  const key = new three.DirectionalLight(0xe4f6ff, 2.3);
  key.position.set(-2, 4, 5);
  key.castShadow = true;
  scene.add(key);
  const warm = new three.DirectionalLight(0xfdcca2, 1.6);
  warm.position.set(4, -1, 3);
  warm.castShadow = true;
  scene.add(warm);
  motion.rotation.set(slug === 'itad-asset-buyback' ? 0.48 : -0.22, -0.5, 0.02);
  return { scene, artwork: motion, procedural: artwork, phoneSlot, rareEarthStageLabels, rareEarthStageMinerals, rareEarthStageObjects };
}

function disposeScene(scene: Three.Scene | Three.Group) {
  const geometries = new Set<Three.BufferGeometry>();
  const materials = new Set<Three.Material>();
  const textures = new Set<Three.Texture>();
  const bitmaps = new Set<ImageBitmap>();
  scene.traverse((object) => {
    if ('isMesh' in object && object.isMesh && 'geometry' in object && 'material' in object) {
      const mesh = object as Three.Mesh;
      geometries.add(mesh.geometry);
      (Array.isArray(mesh.material) ? mesh.material : [mesh.material]).forEach((material) => materials.add(material));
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

export default function ServiceHeroGraphic({ slug, reducedMotion }: { slug: string; reducedMotion: boolean }) {
  const containerRef = useRef<HTMLDivElement>(null);
  const [ready, setReady] = useState(false);
  const Icon = fallbackIcons[slug] ?? Recycle;

  useEffect(() => {
    const container = containerRef.current;
    if (!container) return;

    let cancelled = false;
    let cleanup = () => {};
    setReady(false);

    void import('three').then((three) => {
      if (cancelled) return;

      let renderer: Three.WebGLRenderer | undefined;
      let scene: Three.Scene | undefined;
      let cleanupReady = false;
      try {
        renderer = new three.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'low-power' });
        const activeRenderer = renderer;
        activeRenderer.shadowMap.enabled = true;
        activeRenderer.shadowMap.type = three.PCFShadowMap;
        const graphic = createArtwork(three, slug);
        scene = graphic.scene;
        const camera = new three.PerspectiveCamera(36, 1, 0.1, 30);
        camera.position.set(0, 0, 8);
        activeRenderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
        activeRenderer.setClearColor(0x000000, 0);
        activeRenderer.toneMapping = three.ACESFilmicToneMapping;
        activeRenderer.toneMappingExposure = 1.15;
        activeRenderer.domElement.className = 'service-detail-canvas';
        container.appendChild(activeRenderer.domElement);

        let frame = 0;
        let visible = true;
        let contextLost = false;
        const render = () => {
          if (!contextLost) activeRenderer.render(graphic.scene, camera);
        };
        const resize = () => {
          const width = container.clientWidth;
          const height = container.clientHeight;
          if (!width || !height || contextLost) return;
          const aspect = width / height;
          const extent = aspect < 1 ? 2.65 / aspect : 2.65;
          camera.aspect = aspect;
          camera.fov = three.MathUtils.radToDeg(2 * Math.atan(extent / camera.position.z));
          camera.updateProjectionMatrix();
          activeRenderer.setSize(width, height, false);
          render();
        };
        const tick = (time: number) => {
          frame = 0;
          if (!visible || document.hidden || contextLost || reducedMotion) return;
          graphic.artwork.rotation.y = -0.5 + Math.sin(time * 0.00045) * 0.13;
          graphic.artwork.position.y = Math.sin(time * 0.0008) * 0.06;
          if (slug === 'rare-earth-minerals') {
            const stage = Math.floor(time / 4200) % graphic.rareEarthStageMinerals.length;
            graphic.rareEarthStageMinerals.forEach((mineral, index) => {
              mineral.visible = index === stage;
              if (index === stage) mineral.rotation.y += 0.002;
            });
            graphic.rareEarthStageObjects.forEach((object, index) => {
              object.visible = index === stage;
              if (index === stage) object.rotation.y = Math.sin(time * 0.001) * 0.12;
            });
            graphic.rareEarthStageLabels.forEach((label, index) => {
              label.sprite.visible = index === stage * 2 || index === stage * 2 + 1;
            });
          }
          render();
          frame = requestAnimationFrame(tick);
        };
        const syncAnimation = () => {
          if (frame) cancelAnimationFrame(frame);
          frame = 0;
          if (visible && !document.hidden && !contextLost && !reducedMotion) frame = requestAnimationFrame(tick);
        };
        const onContextLost = (event: Event) => {
          event.preventDefault();
          contextLost = true;
          syncAnimation();
          setReady(false);
          console.error('Service hero WebGL context was lost; showing static artwork.');
        };
        const resizeObserver = new ResizeObserver(resize);
        const intersectionObserver = new IntersectionObserver(([entry]) => {
          visible = entry.isIntersecting;
          syncAnimation();
        });
        cleanup = () => {
          if (frame) cancelAnimationFrame(frame);
          resizeObserver.disconnect();
          intersectionObserver.disconnect();
          document.removeEventListener('visibilitychange', syncAnimation);
          activeRenderer.domElement.removeEventListener('webglcontextlost', onContextLost);
          disposeScene(graphic.scene);
          activeRenderer.dispose();
          activeRenderer.forceContextLoss();
          activeRenderer.domElement.remove();
        };
        cleanupReady = true;
        activeRenderer.domElement.addEventListener('webglcontextlost', onContextLost);
        document.addEventListener('visibilitychange', syncAnimation);
        resizeObserver.observe(container);
        intersectionObserver.observe(container);
        resize();
        syncAnimation();
        setReady(true);

        const modelUrl = slug === 'e-waste-recycling' ? circuitBoardUrl
          : slug === 'data-destruction' ? hardDriveUrl
            : slug === 'itad-asset-buyback' ? smartphoneUrl : undefined;
        if (slug === 'rare-earth-minerals') {
          void import('three/addons/loaders/GLTFLoader.js').then(({ GLTFLoader }) => {
            const loader = new GLTFLoader();
            const useAssets: Array<{ url: string; stageIndex: number; scale: number }> = [
              { url: hardDriveUrl, stageIndex: 0, scale: 1.25 },
              { url: realDroneUrl, stageIndex: 1, scale: 1.25 },
              { url: ceramicStarterUrl, stageIndex: 7, scale: 1.10 },
            ];


            useAssets.forEach(({ url, stageIndex, scale }) => {
              void loader.loadAsync(url).then((gltf) => {
                if (cancelled || contextLost) {
                  disposeScene(gltf.scene);
                  return;
                }
                const target = graphic.rareEarthStageObjects[stageIndex];
                if (!target) {
                  disposeScene(gltf.scene);
                  return;
                }
                target.children.forEach((child) => { child.visible = false; });
                const bounds = new three.Box3().setFromObject(gltf.scene);
                gltf.scene.position.sub(bounds.getCenter(new three.Vector3()));
                const size = new three.Box3().setFromObject(gltf.scene).getSize(new three.Vector3());
                const extent = Math.max(size.x, size.y, size.z);
                if (extent) gltf.scene.scale.setScalar(scale / extent);
                gltf.scene.traverse((object) => {
                  if (object instanceof three.Mesh) {
                    object.castShadow = true;
                    object.receiveShadow = true;
                  }
                });
                target.add(gltf.scene);
                render();
              }).catch((error: unknown) => {
                if (!cancelled) console.error(`Rare Earth use stage ${stageIndex} model could not load; showing procedural object.`, error);
              });
            });
          }).catch((error: unknown) => {
            if (!cancelled) console.error('Rare Earth real-object loader could not start.', error);
          });
        }
        if (modelUrl) {
          void import('three/addons/loaders/GLTFLoader.js').then(({ GLTFLoader }) => new GLTFLoader().loadAsync(modelUrl))
            .then((gltf) => {
              if (cancelled || contextLost) {
                disposeScene(gltf.scene);
                return;
              }
              try {
                const bounds = new three.Box3().setFromObject(gltf.scene);
                gltf.scene.position.sub(bounds.getCenter(new three.Vector3()));
                const model = new three.Group();
                if (slug !== 'itad-asset-buyback') model.rotation.x = Math.PI / 2;
                model.add(gltf.scene);
                const size = new three.Box3().setFromObject(model).getSize(new three.Vector3());
                const extent = slug === 'itad-asset-buyback' ? size.y : Math.max(size.x, size.y, size.z);
                if (!extent) throw new Error('The service model has no size.');
                model.scale.setScalar((slug === 'itad-asset-buyback' ? 0.9 : 2.5) / extent);
                if (slug === 'itad-asset-buyback') {
                  if (!graphic.phoneSlot) throw new Error('The service phone slot is missing.');
                  graphic.phoneSlot.children.forEach((child) => { child.visible = false; });
                  graphic.phoneSlot.add(model);
                } else {
                  graphic.procedural.visible = false;
                  graphic.artwork.add(model);
                }
                render();
              } catch (error) {
                if (!gltf.scene.parent?.parent) disposeScene(gltf.scene);
                throw error;
              }
            }).catch((error: unknown) => {
              if (!cancelled) console.error(`Service hero ${slug} model could not load; showing procedural artwork.`, error);
            });
        }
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
        console.error('Service hero graphics could not start; showing static artwork.', error);
      }
    }).catch((error: unknown) => {
      if (!cancelled) console.error('Service hero graphics could not load; showing static artwork.', error);
    });

    return () => {
      cancelled = true;
      cleanup();
    };
  }, [slug, reducedMotion]);

  return (
    <div ref={containerRef} className={`service-detail-art${ready ? ' is-ready' : ''}`} aria-hidden="true">
      <div className="service-detail-fallback"><Icon size={88} strokeWidth={1.15} /></div>
    </div>
  );
}
