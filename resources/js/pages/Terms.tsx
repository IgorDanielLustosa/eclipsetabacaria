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
        <h2>3. Natureza institucional</h2>
        <p>
          Este site tem caráter institucional. Não realiza vendas, pedidos, pagamentos ou entregas
          on-line de produtos fumígenos derivados do tabaco, nem divulga ou comercializa produtos
          cuja venda seja proibida, como cigarros eletrônicos. As informações sobre acessórios são
          meramente ilustrativas e sujeitas à disponibilidade.
        </p>
        <h2>4. Uso adequado</h2>
        <p>
          É proibido utilizar o site para fins ilícitos, enviar conteúdo ofensivo pelo formulário,
          tentar acessar áreas restritas sem autorização ou comprometer a segurança do sistema.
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
