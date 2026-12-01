import { Canvas, useFrame } from "@react-three/fiber";
import { Sparkles } from "@react-three/drei";
import { useMemo, useRef } from "react";
import * as THREE from "three";

function coronaTexture() {
  const c = document.createElement("canvas");
  c.width = c.height = 256;
  const g = c.getContext("2d")!;
  const grd = g.createRadialGradient(128, 128, 40, 128, 128, 128);
  grd.addColorStop(0, "rgba(255,236,180,1)");
  grd.addColorStop(0.35, "rgba(240,180,70,0.85)");
  grd.addColorStop(0.6, "rgba(180,110,30,0.35)");
  grd.addColorStop(1, "rgba(0,0,0,0)");
  g.fillStyle = grd;
  g.fillRect(0, 0, 256, 256);
  const t = new THREE.CanvasTexture(c);
  t.colorSpace = THREE.SRGBColorSpace;
  return t;
}

function Eclipse({ pointer }: { pointer: React.MutableRefObject<{ x: number; y: number; active?: boolean }> }) {
  const group = useRef<THREE.Group>(null);
  const moon = useRef<THREE.Mesh>(null);
  const ring = useRef<THREE.Mesh>(null);
  const ring2 = useRef<THREE.Mesh>(null);
  const corona = useRef<THREE.Sprite>(null);
  const tex = useMemo(coronaTexture, []);
  useFrame((state, delta) => {
    const dt = Math.min(delta, 0.05);
    const t = state.clock.elapsedTime;
    if (group.current) {
      if (!pointer.current.active) {
        pointer.current.x = Math.sin(t * 0.3) * 0.5;
        pointer.current.y = Math.cos(t * 0.22) * 0.35;
      }
      group.current.rotation.y += (pointer.current.x * 0.35 - group.current.rotation.y) * 0.04;
      group.current.rotation.x += (-pointer.current.y * 0.25 - group.current.rotation.x) * 0.04;
    }
    if (moon.current) moon.current.position.x = 0.12 + Math.sin(t * 0.25) * 0.08;
    if (ring.current) ring.current.rotation.z += dt * 0.15;
    if (ring2.current) ring2.current.rotation.z -= dt * 0.08;
    if (corona.current) {
      const s = 4.4 + Math.sin(t * 0.8) * 0.12;
      corona.current.scale.set(s, s, 1);
    }
  });
  return (
    <group ref={group}>
      <sprite ref={corona} scale={[4.4, 4.4, 1]}>
        <spriteMaterial
          map={tex}
          blending={THREE.AdditiveBlending}
          depthWrite={false}
          transparent
        />
      </sprite>
      <mesh position={[0, 0, -0.2]}>
        <sphereGeometry args={[1.15, 48, 48]} />
        <meshBasicMaterial color="#f3c46a" />
      </mesh>
      <mesh ref={moon} position={[0.12, 0.06, 0.6]}>
        <sphereGeometry args={[1.18, 64, 64]} />
        <meshStandardMaterial color="#070605" roughness={0.9} metalness={0.2} />
      </mesh>
      <mesh ref={ring} rotation={[1.25, 0.1, 0]}>
        <torusGeometry args={[2.1, 0.012, 16, 160]} />
        <meshBasicMaterial color="#e8b860" transparent opacity={0.8} />
      </mesh>
      <mesh ref={ring2} rotation={[1.4, -0.35, 0]}>
        <torusGeometry args={[2.55, 0.006, 16, 160]} />
        <meshBasicMaterial color="#b0782e" transparent opacity={0.55} />
      </mesh>
      <Sparkles
        count={60}
        scale={[6, 6, 3]}
        size={2.2}
        speed={0.25}
        color="#f5cf7a"
        opacity={0.7}
      />
    </group>
  );
}

export default function EclipseScene() {
  const pointer = useRef<{ x: number; y: number; active?: boolean }>({ x: 0, y: 0 });
  return (
    <div
      className="h-full w-full touch-pan-y"
      onPointerLeave={() => (pointer.current.active = false)}
      onPointerMove={(e) => {
        const r = e.currentTarget.getBoundingClientRect();
        pointer.current = {
          x: ((e.clientX - r.left) / r.width) * 2 - 1,
          y: ((e.clientY - r.top) / r.height) * 2 - 1,
          active: e.pointerType === "mouse",
        };
      }}
    >
      <Canvas
        dpr={[1, 1.5]}
        camera={{ position: [0, 0, 6.2], fov: 45 }}
        gl={{ antialias: true, alpha: true, powerPreference: "default", failIfMajorPerformanceCaveat: false }}
        onCreated={({ gl }) =>
          gl.domElement.parentElement?.parentElement?.setAttribute("data-scene-ready", "true")
        }
      >
        <ambientLight intensity={0.15} />
        <pointLight position={[-3, 2, -2]} intensity={30} color="#f0b860" />
        <Eclipse pointer={pointer} />
      </Canvas>
    </div>
  );
}
