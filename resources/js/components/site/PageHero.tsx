import { motion, useReducedMotion } from "framer-motion";

export function PageHero({
  eyebrow,
  title,
  text,
}: {
  eyebrow: string;
  title: string;
  text?: string;
}) {
  const reduce = useReducedMotion();
  return (
    <section className="relative overflow-hidden px-5 pb-16 pt-36 sm:pt-44">
      <div
        aria-hidden
        className="absolute left-1/2 top-10 h-[420px] w-[420px] -translate-x-1/2 rounded-full border border-gold/20 sm:h-[560px] sm:w-[560px]"
      >
        <div className="absolute inset-8 rounded-full border border-gold/10" />
        <div className="absolute -right-2 top-1/4 h-24 w-24 rounded-full bg-amber/30 blur-3xl" />
      </div>
      <motion.div
        initial={reduce ? false : { opacity: 0, y: 24 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.9, ease: [0.22, 1, 0.36, 1] }}
        className="relative mx-auto max-w-3xl text-center"
      >
        <p className="eyebrow">{eyebrow}</p>
        <h1 className="mt-5 text-4xl font-semibold text-gold-gradient sm:text-5xl md:text-6xl">
          {title}
        </h1>
        {text && (
          <p className="mx-auto mt-6 max-w-xl text-base text-muted-foreground sm:text-lg">{text}</p>
        )}
        <div className="gold-rule mx-auto mt-10 w-40" />
      </motion.div>
    </section>
  );
}
