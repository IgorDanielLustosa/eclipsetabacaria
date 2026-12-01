/** Máscara 000.000.000-00 enquanto digita. */
export function formatCpf(value: string) {
  const d = value.replace(/\D/g, "").slice(0, 11);
  return d
    .replace(/^(\d{3})(\d)/, "$1.$2")
    .replace(/^(\d{3})\.(\d{3})(\d)/, "$1.$2.$3")
    .replace(/\.(\d{3})(\d)/, ".$1-$2");
}

/**
 * Dígitos verificadores (módulo 11). Apenas ajuda no formulário: a validação que vale é a do servidor
 * (App\Rules\Cpf). Não confirma a existência do CPF na Receita Federal.
 */
export function isValidCpf(value: string) {
  const cpf = value.replace(/\D/g, "");
  if (cpf.length !== 11 || /^(\d)\1{10}$/.test(cpf)) return false;
  for (let t = 9; t < 11; t++) {
    let sum = 0;
    for (let i = 0; i < t; i++) sum += Number(cpf[i]) * (t + 1 - i);
    if (Number(cpf[t]) !== ((10 * sum) % 11) % 10) return false;
  }
  return true;
}
