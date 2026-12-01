import "../css/app.css";
import { createInertiaApp } from "@inertiajs/react";
import { createRoot } from "react-dom/client";
import type { ComponentType, ReactNode } from "react";
import { SiteLayout } from "@/layouts/SiteLayout";

type PageModule = { default: ComponentType & { layout?: (page: ReactNode) => ReactNode } };

const pages = import.meta.glob<PageModule>("./pages/**/*.tsx");

createInertiaApp({
  title: (title) => title || "ECLIPSE Tabacaria e Acessórios",
  resolve: async (name) => {
    const loader = pages[`./pages/${name}.tsx`];
    if (!loader) throw new Error(`Página não encontrada: ${name}`);
    const page = (await loader()).default;
    // Layout persistente: Header/Footer/AgeGate não remontam entre navegações.
    page.layout ??= (p: ReactNode) => <SiteLayout>{p}</SiteLayout>;
    return page;
  },
  setup({ el, App, props }) {
    createRoot(el!).render(<App {...props} />);
  },
  progress: { color: "#e8b860", showSpinner: false },
});
