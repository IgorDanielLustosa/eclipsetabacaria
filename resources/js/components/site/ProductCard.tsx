import { Link } from "@inertiajs/react";
import { ImageOff } from "lucide-react";
import { GlowCard } from "./GlowCard";
import type { ProductCardData } from "@/types";

export function ProductImage({
  src,
  alt,
  className,
}: {
  src?: string | null | undefined;
  alt: string;
  className?: string | undefined;
}) {
  return src ? (
    <img src={src} alt={alt} loading="lazy" decoding="async" className={className} />
  ) : (
    <div className={`grid place-items-center bg-muted ${className ?? ""}`}>
      <ImageOff className="h-8 w-8 text-muted-foreground" aria-hidden />
    </div>
  );
}

export function ProductCard({ p, category }: { p: ProductCardData; category?: string | undefined }) {
  return (
    <GlowCard className="group flex h-full flex-col overflow-hidden p-0">
      <Link href={`/produtos/${p.slug}`} className="flex h-full flex-col">
        <div className="aspect-[4/3] overflow-hidden">
          <ProductImage
            src={p.image}
            alt={p.name}
            className="h-full w-full object-cover transition-transform duration-700 group-hover:scale-105"
          />
        </div>
        <div className="flex flex-1 flex-col p-5">
          {category && <p className="eyebrow text-[0.62rem]">{category}</p>}
          <h3 className="mt-2 text-lg text-foreground">{p.name}</h3>
          {p.short_description && (
            <p className="mt-2 line-clamp-2 text-sm text-muted-foreground">{p.short_description}</p>
          )}
          <span className="mt-auto pt-4 text-xs uppercase tracking-[0.2em] text-gold">Ver detalhes →</span>
        </div>
      </Link>
    </GlowCard>
  );
}
