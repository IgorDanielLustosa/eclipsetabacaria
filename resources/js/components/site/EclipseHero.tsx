import { lazy, Suspense, useEffect, useState } from "react";
import { EclipseCss } from "./EclipseCss";

const EclipseScene = lazy(() => import("./EclipseScene"));

function canUse3D() {
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return false;
  const nav = navigator as Navigator & { deviceMemory?: number };
  if ((nav.deviceMemory ?? 4) < 1) return false;
  try {
    const c = document.createElement("canvas");
    return !!(c.getContext("webgl2") || c.getContext("webgl"));
  } catch {
    return false;
  }
}

export function EclipseHero() {
  const [mode, setMode] = useState<"css" | "3d">("css");
  useEffect(() => {
    if (canUse3D()) setMode("3d");
  }, []);
  return (
    <div className="relative mx-auto aspect-square w-full max-w-[560px]">
      {mode === "3d" ? (
        <Suspense fallback={<EclipseCss />}>
          <EclipseScene />
        </Suspense>
      ) : (
        <EclipseCss />
      )}
    </div>
  );
}
