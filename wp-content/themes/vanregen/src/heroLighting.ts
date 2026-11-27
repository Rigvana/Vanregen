import type * as Three from 'three';

export function createStudioEnvironment(three: typeof Three) {
  const faces = Array.from({ length: 6 }, (_, index) => {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 256;
    const context = canvas.getContext('2d');
    if (!context) throw new Error('Unable to create the hero lighting environment.');
    const background = context.createLinearGradient(0, 0, 256, 256);
    background.addColorStop(0, '#9cb2b6');
    background.addColorStop(0.35, '#263d46');
    background.addColorStop(0.75, '#071923');
    background.addColorStop(1, '#b17c63');
    context.fillStyle = background;
    context.fillRect(0, 0, 256, 256);
    if (index !== 3) {
      const light = context.createRadialGradient(65 + (index % 2) * 90, 75, 4, 105, 80, 115);
      light.addColorStop(0, 'rgba(255,255,245,.95)');
      light.addColorStop(0.25, 'rgba(202,239,244,.45)');
      light.addColorStop(1, 'rgba(202,239,244,0)');
      context.fillStyle = light;
      context.fillRect(0, 0, 256, 256);
    }
    return canvas;
  });
  const environment = new three.CubeTexture(faces);
  environment.colorSpace = three.SRGBColorSpace;
  environment.needsUpdate = true;
  return environment;
}
