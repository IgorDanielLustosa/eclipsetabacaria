import { Reveal } from "./Reveal";

export function SectionTitle({
  eyebrow,
  title,
  text,
  center = true,
}: {
  eyebrow: string;
  title: string;
  text?: string;
  center?: boolean;
}) {
  return (
    <Reveal className={center ? "mx-auto max-w-2xl text-center" : "max-w-2xl"}>
      <p className="eyebrow">{eyebrow}</p>
      <h2 className="mt-4 text-3xl font-semibold text-gold-gradient sm:text-4xl md:text-5xl">
        {title}
      </h2>
      {text && (
        <p className="mt-5 text-base leading-relaxed text-muted-foreground sm:text-lg">{text}</p>
      )}
    </Reveal>
  );
}
