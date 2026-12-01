import { PageHero } from "@/components/site/PageHero";
import { LegalBody } from "@/components/site/LegalBody";

export default function Privacy() {
  return (
    <>
      <PageHero
        eyebrow="LGPD"
        title="Política de Privacidade"
        text="Transparência sobre como tratamos as suas informações."
      />
      <LegalBody>
        <h2>1. Quem somos</h2>
        <p>
          ECLIPSE Tabacaria e Acessórios, estabelecida em Cidade Ocidental – Goiás, Brasil, é a
          controladora dos dados pessoais tratados neste site, nos termos da Lei nº 13.709/2018
          (LGPD).
        </p>
        <h2>2. Dados que coletamos</h2>
        <ul>
          <li>
            <strong>Formulário de contato:</strong> nome, e-mail, telefone (opcional) e mensagem,
            informados voluntariamente por você.
          </li>
          <li>
            <strong>Confirmação de maioridade:</strong> não coletamos documentos, data de nascimento
            nem qualquer dado pessoal. A sua resposta fica salva apenas no seu navegador durante a
            sessão (sessionStorage) e é apagada ao fechá-lo.
          </li>
          <li>
            <strong>Cadastro de clientes:</strong> nome, e-mail, telefone, data de nascimento (para
            verificar a maioridade), senha (armazenada com criptografia irreversível), endereços de
            entrega e registros dos aceites de Termos e Política.
          </li>
          <li>
            <strong>Pedidos:</strong> itens, valores, modalidade (entrega ou retirada), endereço,
            forma de pagamento e histórico de status.
          </li>
          <li>
            <strong>Área administrativa:</strong> e-mail e senha de acesso dos administradores
            autorizados, além do registro das alterações realizadas.
          </li>
        </ul>
        <h2>3. Finalidade e base legal</h2>
        <p>
          Os dados do formulário são usados para responder ao seu contato (art. 7º, I e IX). Os dados
          de cadastro e de pedidos são usados para executar o contrato de compra (art. 7º, V),
          cumprir a obrigação legal de vender somente a maiores de 18 anos (art. 7º, II) e garantir a
          segurança da conta, inclusive com registro de acessos e operações (art. 7º, IX). A data de
          nascimento não é exibida publicamente e só é acessada para verificar a maioridade.
          Não vendemos nem compartilhamos seus dados para fins de publicidade.
        </p>
        <h2>4. Estatísticas de visitação</h2>
        <p>
          Este site não utiliza ferramentas de estatísticas, rastreamento ou publicidade de terceiros.
          O servidor mantém registros técnicos de acesso e de erros (como endereço IP e data/hora),
          utilizados exclusivamente para segurança e funcionamento do site, por até 30 dias.
        </p>
        <h2>5. Serviços de terceiros</h2>
        <ul>
          <li>
            <strong>Google Maps:</strong> a página de Atendimento exibe um mapa do Google. Ao
            carregá-lo, o Google pode receber seu endereço IP e utilizar cookies próprios, conforme
            a política de privacidade do Google.
          </li>
          <li>
            <strong>Google Fonts:</strong> as fontes do site são carregadas a partir dos servidores
            do Google, que recebem seu endereço IP para entregá-las.
          </li>
          <li>
            <strong>WhatsApp:</strong> ao clicar nos botões de WhatsApp, você é direcionado ao
            aplicativo da Meta, sujeito às políticas dessa empresa.
          </li>
          <li>
            <strong>Hospedagem e banco de dados:</strong> o site e as mensagens enviadas são armazenados
            em servidor de hospedagem contratado no Brasil, com acesso restrito aos administradores.
          </li>
        </ul>
        <h2>6. Cookies e armazenamento local</h2>
        <p>
          Nosso site não utiliza cookies de publicidade. Usamos o armazenamento de sessão do
          navegador apenas para lembrar sua confirmação de maioridade, e cookies estritamente
          necessários de login (sessão e proteção contra falsificação de requisições), que são seguros e
          não identificam o visitante para fins de publicidade.
        </p>
        <h2>7. Retenção e segurança</h2>
        <p>
          As mensagens são mantidas pelo tempo necessário ao atendimento. Dados de conta e pedidos são
          mantidos enquanto a conta estiver ativa e pelo prazo exigido pela legislação fiscal e de
          consumo; registros de segurança e auditoria são mantidos de forma protegida contra
          alteração. Adotamos controle de acesso por perfis, conexões criptografadas e
          registro de atividades administrativas.
        </p>
        <h2>8. Seus direitos</h2>
        <p>
          Você pode solicitar a confirmação do tratamento, acesso, correção, anonimização,
          portabilidade, eliminação dos seus dados e a revogação do consentimento (art. 18 da LGPD),
          além de peticionar à ANPD. Para exercer seus direitos, utilize a página de Contato.
        </p>
        <h2>9. Atualizações</h2>
        <p>
          Esta política pode ser atualizada a qualquer momento. Recomendamos a consulta periódica
          desta página.
        </p>
      </LegalBody>
    </>
  );
}
