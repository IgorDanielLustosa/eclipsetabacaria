import type { ReactNode } from "react";

export function LegalBody({ children }: { children: ReactNode }) {
  return (
    <section className="px-5">
      <article className="glass mx-auto max-w-3xl rounded-3xl border border-border p-6 text-sm leading-relaxed text-muted-foreground sm:p-10 sm:text-base [&_a]:text-gold-bright [&_a]:underline [&_h2]:mb-3 [&_h2]:mt-10 [&_h2]:text-xl [&_h2]:text-gold-gradient [&_h2:first-child]:mt-0 [&_li]:mt-2 [&_p]:mt-3 [&_strong]:text-foreground [&_ul]:list-disc [&_ul]:pl-5">
        {children}
        <p className="mt-10 text-xs">Última atualização: novembro de 2026.</p>
      </article>
    </section>
  );
}
