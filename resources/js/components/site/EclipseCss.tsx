export function EclipseCss() {
  return (
    <div aria-hidden className="relative mx-auto aspect-square w-full max-w-[520px]">
      <div className="absolute inset-[12%] rounded-full bg-[radial-gradient(circle,var(--gold-bright)_0%,var(--amber)_35%,transparent_68%)] opacity-70 blur-2xl" />
      <div className="eclipse-css-ring absolute inset-[6%] rounded-full border border-gold/40 [border-top-color:var(--gold-bright)]" />
      <div className="absolute inset-[22%] rounded-full bg-ink shadow-[0_0_80px_10px_var(--gold),inset_-10px_-10px_40px_oklch(0_0_0)]" />
      <div className="absolute inset-[22%] translate-x-[6%] -translate-y-[4%] rounded-full bg-ink" />
    </div>
  );
}
