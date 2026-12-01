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
type Callbacks = { onSuccess?: () => void; onFinish?: () => void };

/** Pede a senha (diálogo global do painel) e reexecuta a operação crítica. */
export function requestReauth(retry: (password: string) => void) {
  window.dispatchEvent(new CustomEvent("eclipse:reauth", { detail: retry }));
}

function withPassword(data: Record<string, unknown> | FormData, password: string) {
  if (data instanceof FormData) {
    data.set("confirm_password", password);
    return data;
  }
  return { ...data, confirm_password: password };
}

/**
 * Envia uma ação ao servidor. Erros de validação viram toast; se o servidor exigir
 * reautenticação (confirm_password), o diálogo de senha é aberto e a ação é repetida.
 */
export function submit(method: Method, url: string, data: Record<string, unknown> | FormData = {}, callbacks: Callbacks = {}) {
  router.visit(url, {
    method,
    data: data as Record<string, never>,
    preserveScroll: true,
    preserveState: true,
    onError: (errors) => {
      if (errors.confirm_password) {
        if (errors.confirm_password !== "Confirme sua senha para continuar.") toast.error(errors.confirm_password);
        requestReauth((pwd) => submit(method, url, withPassword(data, pwd), callbacks));
        return;
      }
      toast.error(Object.values(errors)[0] ?? "Erro inesperado.");
    },
    onSuccess: () => callbacks.onSuccess?.(),
    onFinish: () => callbacks.onFinish?.(),
  });
}

export function destroy(url: string, confirmText: string) {
  if (!confirm(confirmText)) return;
  submit("delete", url);
}
