import type { HTMLAttributes, MouseEvent } from "react";
import { cn } from "@/lib/utils";

export function GlowCard({ className, children, ...rest }: HTMLAttributes<HTMLDivElement>) {
  function onMove(e: MouseEvent<HTMLDivElement>) {
    const r = e.currentTarget.getBoundingClientRect();
    e.currentTarget.style.setProperty("--mx", `${e.clientX - r.left}px`);
    e.currentTarget.style.setProperty("--my", `${e.clientY - r.top}px`);
  }
  return (
    <div
      onMouseMove={onMove}
      className={cn(
        "hover-glow glass rounded-2xl border border-border p-6 shadow-card transition-all duration-500 hover:-translate-y-1 hover:border-gold/45",
        className,
      )}
      {...rest}
    >
      {children}
    </div>
  );
}
