import { Head, usePage } from "@inertiajs/react";
import { motion } from "framer-motion";
import { useEffect, type ReactNode } from "react";
import { toast } from "sonner";
import { Header } from "@/components/site/Header";
import { Footer } from "@/components/site/Footer";
import { AgeGate } from "@/components/site/AgeGate";
import { Ambient } from "@/components/site/Ambient";
import { WhatsAppFab } from "@/components/site/WhatsAppFab";
import { Toaster } from "@/components/ui/sonner";
import { useCurrentPath } from "@/lib/site";
import type { SharedProps } from "@/types";

export function SiteLayout({ children }: { children: ReactNode }) {
  const { props } = usePage<SharedProps>();
  const path = useCurrentPath();

  // Mensagens de sucesso/erro vindas do servidor (session flash).
  useEffect(() => {
    if (props.flash?.success) toast.success(props.flash.success);
    if (props.flash?.error) toast.error(props.flash.error);
  }, [props.flash]);

  return (
    <>
      {props.meta && (
        <Head title={props.meta.title}>
          <meta head-key="description" name="description" content={props.meta.description} />
        </Head>
      )}
      <Ambient />
      <AgeGate />
      <div id="site-root" className="relative flex min-h-screen flex-col">
        <a
          href="#conteudo"
          className="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground"
        >
          Pular para o conteúdo
        </a>
        <Header />
        <motion.main
          id="conteudo"
          key={path}
          className="flex-1"
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          transition={{ duration: 0.5 }}
        >
          {children}
        </motion.main>
        <Footer />
        <WhatsAppFab />
      </div>
      <Toaster theme="dark" position="top-center" />
    </>
  );
}
