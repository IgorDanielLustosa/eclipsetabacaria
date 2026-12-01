import { cn } from "@/lib/utils";
import { ASSETS } from "@/lib/site";

export function Logo({ className, size = 48 }: { className?: string; size?: number }) {
  return (
    <img
      src={ASSETS.emblem}
      alt="ECLIPSE Tabacaria e Acessórios"
      width={size}
      height={size}
      decoding="async"
      className={cn("rounded-full shadow-glow", className)}
      style={{ width: size, height: size }}
    />
  );
}
