import { useEffect, useState } from "react";

type P = { left: number; size: number; dur: number; delay: number };

export function Ambient() {
  const [particles, setParticles] = useState<P[]>([]);
  useEffect(() => {
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const n = window.innerWidth < 768 ? 10 : 22;
    setParticles(
      Array.from({ length: n }, () => ({
        left: Math.random() * 100,
        size: 1 + Math.random() * 2.5,
        dur: 14 + Math.random() * 18,
        delay: -Math.random() * 30,
      })),
    );
  }, []);
  return (
    <div aria-hidden className="pointer-events-none fixed inset-0 -z-10 overflow-hidden grain">
      <div className="absolute inset-0 bg-[radial-gradient(ellipse_at_top,var(--accent),transparent_60%)] opacity-60" />
      <div className="smoke-layer">
        <span style={{ left: "5%", top: "55%", width: 520, height: 420 }} />
        <span style={{ left: "60%", top: "10%", width: 600, height: 480, animationDelay: "-9s" }} />
        <span
          style={{ left: "30%", top: "75%", width: 480, height: 380, animationDelay: "-16s" }}
        />
      </div>
      {particles.map((p, i) => (
        <i
          key={i}
          className="particle"
          style={{
            left: `${p.left}%`,
            bottom: "-10px",
            width: p.size,
            height: p.size,
            animationDuration: `${p.dur}s`,
            animationDelay: `${p.delay}s`,
          }}
        />
      ))}
    </div>
  );
}
