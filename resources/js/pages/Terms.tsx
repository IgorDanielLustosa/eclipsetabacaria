import { PageHero } from "@/components/site/PageHero";
import { LegalBody } from "@/components/site/LegalBody";

export default function Terms() {
  return (
    <>
      <PageHero eyebrow="Condições" title="Termos de Uso" />
      <LegalBody>
        <h2>1. Aceitação</h2>
        <p>
          Ao acessar este site, você declara ter lido e concordado com estes Termos de Uso e com a
          Política de Privacidade.
        </p>
        <h2>2. Restrição de idade</h2>
        <p>
          O acesso é destinado exclusivamente a maiores de 18 anos. A confirmação exibida na entrada
          do site é apenas uma barreira de acesso e não substitui a verificação de idade realizada
          no atendimento presencial ou na entrega, quando houver, mediante apresentação de documento
          oficial.
        </p>
        <h2>3. Cadastro, catálogo e pedidos</h2>
        <p>
          O catálogo, os preços e os pedidos (entrega ou retirada no local) são exclusivos para
          clientes cadastrados com 18 anos ou mais, com e-mail confirmado e login ativo. A data de
          nascimento informada é conferida automaticamente e a idade é verificada novamente no
          recebimento ou na retirada, mediante documento oficial com foto. Informações falsas
          implicam o cancelamento da conta e dos pedidos.
        </p>
        <p>
          Não comercializamos nem divulgamos produtos fumígenos derivados do tabaco nem produtos de
          venda proibida, como cigarros eletrônicos. Preços, estoque e taxas são confirmados pela
          loja no fechamento do pedido; o pagamento é feito na entrega ou na retirada. Pedidos podem
          ser cancelados pelo cliente enquanto aguardam confirmação.
        </p>
        <h2>4. Uso adequado</h2>
        <p>
          É proibido utilizar o site para fins ilícitos, enviar conteúdo ofensivo pelo formulário,
          tentar acessar áreas restritas sem autorização, compartilhar a conta com terceiros ou
          comprometer a segurança do sistema. Acessos e operações são registrados para fins de
          segurança.
        </p>
        <h2>5. Propriedade intelectual</h2>
        <p>
          A marca ECLIPSE, a logo, os textos e os elementos visuais são de titularidade do
          estabelecimento e não podem ser reproduzidos sem autorização.
        </p>
        <h2>6. Responsabilidade</h2>
        <p>
          Empenhamo-nos para manter as informações atualizadas, mas horários, áreas de atendimento e
          demais condições podem ser alterados sem aviso prévio. Confirme sempre pelo atendimento.
        </p>
        <h2>7. Foro</h2>
        <p>
          Estes termos são regidos pela legislação brasileira. Fica eleito o foro da comarca
          competente do Estado de Goiás.
        </p>
      </LegalBody>
    </>
  );
}
