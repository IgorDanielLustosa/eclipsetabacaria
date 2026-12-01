import { AnimatePresence, motion } from "framer-motion";
import { useEffect, useState } from "react";
import { ShieldAlert } from "lucide-react";
import { ASSETS } from "@/lib/site";
import { Logo } from "./Logo";

const KEY = "eclipse-age-ok";
type State = "loading" | "ask" | "denied" | "ok";

export function AgeGate() {
  const [state, setState] = useState<State>("loading");

  useEffect(() => {
    let ok = false;
    try {
      ok = sessionStorage.getItem(KEY) === "1";
    } catch {
      /* ignore */
    }
    const t = setTimeout(() => setState(ok ? "ok" : "ask"), ok ? 0 : 1300);
    return () => clearTimeout(t);
  }, []);

  useEffect(() => {
    const main = document.getElementById("site-root");
    const blocked = state !== "ok";
    document.documentElement.style.overflow = blocked ? "hidden" : "";
    if (main) {
      if (blocked) {
        main.setAttribute("inert", "");
        main.setAttribute("aria-hidden", "true");
      } else {
        main.removeAttribute("inert");
        main.removeAttribute("aria-hidden");
      }
    }
  }, [state]);

  function accept() {
    try {
      sessionStorage.setItem(KEY, "1");
    } catch {
      /* ignore */
    }
    setState("ok");
  }

  return (
    <AnimatePresence>
      {state !== "ok" && (
        <motion.div
          key="gate"
          role="dialog"
          aria-modal="true"
          aria-labelledby="age-title"
          className="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-ink px-5 py-10"
          exit={{ opacity: 0, transition: { duration: 0.7 } }}
        >
          <div
            aria-hidden
            className="absolute inset-0 bg-cover bg-center opacity-25"
            style={{ backgroundImage: `url(${ASSETS.logo})` }}
          />
          <div
            aria-hidden
            className="absolute inset-0 bg-[radial-gradient(circle_at_center,transparent_0%,var(--ink)_70%)]"
          />
          <AnimatePresence mode="wait">
            {state === "loading" && (
              <motion.div
                key="load"
                className="relative flex flex-col items-center gap-6"
                initial={{ opacity: 0, scale: 0.85 }}
                animate={{ opacity: 1, scale: 1 }}
                exit={{ opacity: 0, scale: 1.1 }}
                transition={{ duration: 0.8 }}
              >
                <Logo size={140} className="animate-pulse" />
                <div className="gold-rule w-32" />
              </motion.div>
            )}
            {state === "ask" && (
              <motion.div
                key="ask"
                initial={{ opacity: 0, y: 30, scale: 0.96, filter: "blur(8px)" }}
                animate={{ opacity: 1, y: 0, scale: 1, filter: "blur(0px)" }}
                exit={{ opacity: 0, y: -20 }}
                transition={{ duration: 0.9, ease: [0.22, 1, 0.36, 1] }}
                className="glass relative w-full max-w-lg rounded-3xl border border-gold/30 p-8 text-center shadow-glow sm:p-10"
              >
                <Logo size={110} className="mx-auto" />
                <h1
                  id="age-title"
                  className="mt-6 text-2xl font-semibold text-gold-gradient sm:text-3xl"
                >
                  SEJA BEM-VINDO À ECLIPSE
                </h1>
                <div className="gold-rule mx-auto my-5 w-24" />
                <p className="text-sm text-muted-foreground sm:text-base">
                  Este ambiente é destinado exclusivamente a maiores de 18 anos.
                </p>
                <p className="mt-5 font-display text-lg text-foreground">
                  Você tem 18 anos ou mais?
                </p>
                <div className="mt-7 flex flex-col gap-3">
                  <button
                    type="button"
                    onClick={accept}
                    autoFocus
                    className="min-h-12 rounded-full bg-gold-gradient px-6 py-3 text-xs font-semibold uppercase tracking-[0.14em] text-primary-foreground shadow-glow transition hover:brightness-110"
                  >
                    Sim, tenho 18 anos ou mais.
                  </button>
                  <button
                    type="button"
                    onClick={() => setState("denied")}
                    className="min-h-12 rounded-full border border-gold/40 px-6 py-3 text-xs uppercase tracking-[0.14em] text-gold-bright transition hover:bg-gold/10"
                  >
                    Não, sou menor de 18 anos.
                  </button>
                </div>
                <p className="mt-6 text-[0.7rem] leading-relaxed text-muted-foreground">
                  Nenhum documento ou dado pessoal é coletado. A confirmação vale apenas para esta
                  sessão do navegador e não substitui a verificação de idade no atendimento
                  presencial ou na entrega.
                </p>
              </motion.div>
            )}
            {state === "denied" && (
              <motion.div
                key="denied"
                initial={{ opacity: 0, y: 20 }}
                animate={{ opacity: 1, y: 0 }}
                className="glass relative w-full max-w-lg rounded-3xl border border-gold/30 p-10 text-center"
              >
                <ShieldAlert className="mx-auto h-12 w-12 text-gold" />
                <h1 className="mt-5 text-2xl text-gold-gradient">Acesso não permitido</h1>
                <p className="mt-4 text-muted-foreground">
                  Este ambiente é destinado exclusivamente a maiores de 18 anos. Agradecemos a sua
                  compreensão.
                </p>
              </motion.div>
            )}
          </AnimatePresence>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
