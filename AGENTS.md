# Regras do projeto ECLIPSE

- Stack: Laravel 13 + Inertia 3 + React 19/TypeScript + Tailwind 4. Hospedagem compartilhada Hostinger (sem Node em produção, `proc_open`/`exec`/`symlink` desativados no PHP).
- Os dados do negócio (endereço, telefone, horários, regiões de entrega, textos do Sobre) ficam em `site_settings`/`delivery_zones` e são editados em `/admin`. Nunca escreva esses dados fixos nos componentes. Campos vazios aparecem como "a ser informado".
- Um produto só é público quando `published` **e** `legal_status = 'approved'`. Mantenha as três camadas: CHECK no MySQL, `Product::saving` e `ProductRequest`.
- Autorização sempre no servidor: gates `staff` (admin|editor) e `admin`. Não existe cadastro público; contas são criadas por `php artisan eclipse:create-admin` ou na aba Usuários.
- Imagens de produto ficam em disco privado e são servidas por `ProductImageController`, que confere a visibilidade. Uploads são re-codificados em WebP (`ProductImageService`).
- A cena 3D (R3F) é carregada sob demanda e tem fallback em CSS para aparelhos fracos ou `prefers-reduced-motion`. Mantenha o fallback.
- O age gate usa somente `sessionStorage`; nenhum dado pessoal é coletado.
- Não guarde models Eloquent no cache: o Laravel 13 não desserializa objetos. Guarde arrays.
- Listeners de eventos de model não podem retornar `false`, porque isso interrompe os listeners seguintes (por exemplo, a auditoria).
- Antes de concluir uma alteração: `php artisan test`, `npm run typecheck` e `npm run build`. Deploy com `./deploy.sh` (veja `docs/DEPLOY.md`).
