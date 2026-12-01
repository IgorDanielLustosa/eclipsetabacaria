import { router } from "@inertiajs/react";
import type { ReactNode } from "react";
import { toast } from "sonner";

export function Panel({ title, children, action }: { title: string; children: ReactNode; action?: ReactNode }) {
  return (
    <div className="glass mt-4 rounded-2xl border border-border p-5 sm:p-7">
      <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h2 className="text-lg text-gold-gradient">{title}</h2>
        {action}
      </div>
      {children}
    </div>
  );
}

type Method = "post" | "put" | "patch" | "delete";

/**
 * Envia uma ação ao servidor e recarrega apenas as props informadas.
 * Erros de validação do Laravel são exibidos como toast.
 */
export function submit(
  method: Method,
  url: string,
  data: Record<string, unknown> | FormData = {},
  only: string[] = [],
  callbacks: { onSuccess?: () => void; onFinish?: () => void } = {},
) {
  router.visit(url, {
    method,
    data: data as Record<string, never>,
    preserveScroll: true,
    preserveState: true,
    only: [...only, "flash", "errors", "unread"],
    onError: (errors) => toast.error(Object.values(errors)[0] ?? "Erro inesperado."),
    onSuccess: () => callbacks.onSuccess?.(),
    onFinish: () => callbacks.onFinish?.(),
  });
}

export function destroy(url: string, confirmText: string, only: string[]) {
  if (!confirm(confirmText)) return;
  router.delete(url, {
    preserveScroll: true,
    preserveState: true,
    only: [...only, "flash", "errors", "unread"],
    onError: (errors) => toast.error(Object.values(errors)[0] ?? "Erro inesperado."),
  });
}
