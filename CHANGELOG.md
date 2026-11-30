# Histórico de mudanças

Mudanças relevantes do Smart Attendance, da mais recente para a mais antiga. O formato segue o [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/). Como o projeto ainda não usa versões numeradas, as entradas são agrupadas por data e Pull Request.

## Não lançado

### Adicionado
- **Trilha de auditoria do Master completa:** cadastro de aluno, professor e matéria e aprovação/rejeição de pedidos de acesso passam a ir para o log (só ids), junto com edição e exclusão.
- **Índices nas chaves estrangeiras** (migration `2026_11_30_000001_add_indices_chaves_estrangeiras`), atendendo ao aviso de desempenho do Supabase. Em produção: `php artisan migrate --force`.
- **Aviso de baixa frequência por e-mail** (issue #10): quando uma matéria entra em *Atenção* por faltas ou frequência, o aluno recebe um e-mail com a mesma explicação do painel. Verificação diária pelo cron da Vercel (`/cron/avisos-frequencia`, 19h em Brasília) ou por `php artisan frequencia:avisar`; no máximo um aviso por matéria a cada 7 dias (tabela `avisos_frequencia`).
- **Justificativa de faltas:** o aluno escolhe a aula, explica o motivo e anexa atestado (PDF/JPG/PNG até 4 MB; em produção, guardado no próprio banco com `JUSTIFICATIVAS_DISK=banco`). O professor aprova (a falta é abonada) ou recusa, e o aluno recebe e-mail.
- **Correção de presença:** tela "Chamadas" do professor para marcar/desmarcar presença numa aula já feita, com motivo obrigatório e histórico (`presenca_ajustes`). Coluna `presencas.origem` (`qr`, `correcao`, `justificativa`).
- **Verificação em duas etapas (TOTP):** obrigatória para o Master (`TWO_FACTOR_MASTER_OBRIGATORIO`), opcional para professor e aluno; 8 códigos de recuperação; o Master pode remover o 2FA de um usuário.
- **Gráficos de presença** por matéria (professor) e por turma (Master), com Chart.js 4.4.1 vendorizado.
- **Editar e excluir** (soft delete) alunos, professores e matérias no painel do Master.
- **Exportar presenças em Excel (.xlsx)** no relatório do professor e na Central de Presenças do Master (sem CPF nem e-mail).
- **E-mail institucional:** exemplos de SMTP (Microsoft 365, Google Workspace, servidor próprio) no `.env.example` e botão "Enviar e-mail de teste" no Master.

### Corrigido (deste pacote)
- **Lista de faltas da tela "Justificar faltas" misturava as matérias:** cada matéria mostrava as faltas de todas as outras (a mesma coleção era compartilhada entre as matérias em `AulasDaMateria::faltasDoAlunoPorMateria`). O envio já era recusado pelo servidor ("Não há falta nesta aula para justificar."), mas a lista confundia o aluno. Agora cada matéria lista só as próprias faltas.
- **QR Code da chamada no tema claro:** a moldura do QR ficava preta e a câmera tinha dificuldade para ler o código. A moldura agora é sempre branca.
- **Tema claro:** o cartão da tela "Presença confirmada" e o de "Presença já registrada" ficavam com texto escuro sobre fundo escuro; no modo projeção, o nome da matéria e o botão de sair ficavam invisíveis. O modo projeção agora é sempre escuro, como convém a um projetor.
- **Modo projeção:** "1 presentes" virou "1 presente".
- **Tema claro, animação de entrada dos cartões:** os cartões começavam pretos e títulos, números e botões ficavam invisíveis por até 3 segundos (painéis do professor e do Master, Cadastrar e demonstrações). A animação agora parte de um cinza claro, com o texto sempre legível.
- **Tema claro:** o "Smart Attendance" do rodapé, o "↓ Como funciona" da página inicial, o cronômetro da sessão e os botões em tom pastel do Cadastrar (roxo, verde e âmbar) ficavam sem contraste. No tema escuro, o rodapé também ficou mais legível.
- **Cabeçalho das telas de presença:** com o aluno logado, mostrava "Entrar"; agora mostra "Sair".
- **`/up`:** a página de saúde padrão do Laravel carregava fonte e script externos bloqueados pela CSP; agora responde `OK` em texto simples.
- **Relatório de testes de segurança do Master** (`/dashboard/master/relatorio-seguranca`): o documento de agosto anunciava 5 vulnerabilidades críticas já tratadas; ganhou um quadro com a situação atual de cada uma, e a tabela não sai mais da tela no celular.
- **Dependências:** Symfony atualizado (http-kernel 7.4.25, mailer 7.4.24, routing 7.4.24 e outros) para as CVE-2026-133743, 133746, 133751, 133754 e 133755, publicadas em 25/11/2026. `composer audit` volta a ficar sem avisos.
- **Layout no celular:** a barra de baixo do professor e do Master sobrepunha os nomes dos itens; agora rola para o lado, com nomes curtos e o item atual em destaque. Tabelas largas (notas da turma, chamada, alunos, professores, matérias, Central de Presenças, relatórios, justificativas) viram cartões, então os botões Editar e Salvar não ficam mais fora da tela. A busca de alunos, professores e matérias do Master aparecia só no computador e agora aparece também no celular. Corrigidos ainda o selo "Ativo" por cima do nome da matéria, os botões de Relatórios espremidos no topo, o formulário de rejeitar solicitação saindo do card e o cronômetro da sessão cobrindo o conteúdo ao rolar.
- **Exportar planilha da Central de Presenças ignorava os filtros da tela:** os filtros rodam por JavaScript e o link era fixo, então a planilha vinha com todas as presenças. O link agora acompanha os filtros, e a busca da tela e a exportação usam a mesma regra (matéria pelo nome ou pela sala; aluno também pelo e-mail).
- **Erro 500 com muitos acessos simultâneos:** no pooler do Supabase em modo sessão, o 16º acesso ao mesmo tempo falhava (`EMAXCONNSESSION`; 25 de 40 requisições simultâneas deram 500 no teste de carga de 22/11/2026). Suporte ao modo transação (`DB_PORT=6543` com `DB_EMULATE_PREPARES=true`).
- Atestados das justificativas guardados no banco (tabela `justificativa_anexos`), para o anexo funcionar na Vercel; limite de 4 MB, abaixo do limite de 4,5 MB por requisição da Vercel.
- Duplo clique ao enviar justificativa não dá mais erro 500 nem deixa arquivo solto.
- Com 2FA ativo, a senha certa sozinha não apaga mais o token de primeiro acesso: ele só deixa de valer depois do código.
- Desmarcar uma presença abonada passa a justificativa para *Recusada*, com o motivo do professor.
- "X de Y presentes" e a porcentagem por aula contam só quem continua matriculado.
- Tela de justificativas do aluno com 2 consultas no total, em vez de 2 por matéria.
- `laravel/framework` atualizado para a 12.72.0: corrige o alerta CVE-2026-128083 (baixo) que fazia o `composer audit` do CI falhar.
- Índice único `presencas(aluno_id, materia_id, codigo_aula)`: duas requisições simultâneas não duplicam mais a presença. A migration remove só as cópias exatas (mesmo aluno, matéria e código); o mesmo código em matérias diferentes, comum nos dados de demonstração antigos, é mantido.
- Registros de presença e justificativas continuam legíveis depois que o aluno, o professor ou a matéria é excluído.
- **QR Code que muda a cada 30 segundos.** O link da chamada leva um token assinado (HMAC) que vale na janela atual e na anterior; uma foto ou print do QR Code deixa de registrar presença em até 1 minuto. A tela do professor renova o QR sozinha e mostra a contagem regressiva.
- **Content-Security-Policy com nonce por requisição** em todas as respostas, inclusive páginas de erro: scripts e estilos em bloco injetados deixam de executar. Novas diretivas `object-src`, `base-uri`, `form-action` e `frame-ancestors`.
- **Dependabot**, revisão de dependências em Pull Requests e varredura de segredos (gitleaks); `timeout-minutes` nos jobs do CI. O gitleaks fica fixado por SHA e não publica os segredos encontrados.
- `CspCoberturaTest`: confere o nonce em cerca de 30 telas dos quatro perfis.
- **`trustHosts`:** o cabeçalho `Host` só é aceito para os domínios do projeto (`HostsConfiaveis`); outros recebem 400. Domínio próprio exige a variável `TRUSTED_HOSTS`.
- Bibliotecas `qrcodejs`, `jsPDF` e `jsPDF-AutoTable` servidas de `public/js/vendor/` (hash igual ao da cdnjs, conferido por teste); a CSP não cita mais nenhuma CDN de scripts.
- Rota `/dashboard/master/ambiente/php` (só Master): mostra a versão do PHP em execução e se ela já tem a correção das CVE-2026-109618/109619 (`VersaoPhp`, `AmbienteController`).
- SEC-11 resolvida em produção: o site responde `PHP/8.5.12`. Passo a passo da troca da senha do Master (SEC-02) e roteiro de apresentação em `docs/apresentacao.md`.
- Registro da **SEC-11**: o PHP em produção (runtime `vercel-php@0.9.0`) pode estar sem a correção das CVE-2026-109618 e CVE-2026-109619; versão não confirmada. Correção do documento das Actions: o CI usa PHP 8.4, não 8.3.
- Arquivo `LICENSE` (MIT), já declarada no `composer.json`.
- Documentos [Falhas de segurança conhecidas](docs/falhas-de-seguranca.md), [Revisão das GitHub Actions](docs/revisao-github-actions.md) e [Revisão do projeto](docs/relatorios/revisao-do-projeto-2026-11.md).

### Alterado
- Vercel: deploy automático desligado nas branches de trabalho (`feat/`, `fix/`, `docs/`, `melhoria(s)/`, `chore/`, `claude/`), que subiam sem variáveis de ambiente e falhavam. A `main` continua publicando em produção.
- Teste de assinatura do QR rotativo deixou de ser instável (falhava em 1 de cada 16 execuções).
- Dependências npm atualizadas com `npm audit fix` (0 vulnerabilidades).
- Pacotes Symfony atualizados (`http-foundation`, `http-kernel`, `mime`, `routing`, `yaml`): corrige os 8 avisos do `composer audit`.
- Quem escaneia o QR Code precisa fazê-lo na hora; se o login demorar mais de 1 minuto, é preciso escanear de novo.
- Nas views, todo `<script>` e `<style>` em bloco agora usa `@nonce`.

### Documentação
- [Relatório das novas funcionalidades](docs/relatorios/relatorio-novas-funcionalidades-2026-11.md) (md e PDF), para apresentação: o que foi entregue, o que não rodou e o que falta. SEC-07 (2FA) marcada como resolvida.
- Repositório reorganizado: README reescrito, pasta `docs/` com manual do usuário, arquitetura, banco de dados, regras acadêmicas, segurança, instalação, deploy, testes e design.
- Guia de contribuição, este histórico e modelos de issue e de Pull Request.
- Relatório de bugs movido da raiz para `docs/relatorios/`.

### Corrigido
- **Limite de tentativas por IP travava turmas inteiras.** No Wi-Fi da instituição todos saem pelo mesmo IP: só 10 alunos conseguiam fazer login a cada 3 minutos, e só 5 pessoas por minuto faziam check-in num evento. Agora o limite é por usuário (ou e-mail) + IP, com um teto alto por IP.
- O botão de mostrar senha não funcionava na tela Criar senha (dois scripts alternavam o campo ao mesmo tempo), e nenhum botão de senha tinha nome para leitores de tela.
- O relatório interno de testes de segurança (`/pdf-teste-vulnerabilidade`) era visível para qualquer perfil logado, inclusive alunos. Agora fica em `/dashboard/master/relatorio-seguranca`, só para o Master.
- Relatórios do professor: o filtro de datas quebrava (biblioteca de calendário não carregada) e enviava a data no formato errado. Agora usa o campo de data nativo, e o servidor ignora datas inválidas.
- Acesso a conteúdo de outro professor mostrava a página "Forbidden" do Laravel; agora há uma página 403 do sistema.
- A página 404 ficava mais larga que a tela no celular; o site ganhou um ícone de aba.
- A Central de Presenças do Master calculava faltas sobre as aulas previstas (um aluno com 100% aparecia com "24 de 40") e coloria a média com corte 6. Agora usa a mesma regra do resto do sistema.
- A verificação de e-mail do pedido de acesso não funcionava: o JavaScript chamava a rota com o método errado.

## 2026-09-28 · Turmas, histórico e apresentação ([#24](https://github.com/AtilaAlvesRodrigues/smart-attendance/pull/24))

### Adicionado
- **Gerenciar turma** no Master: define professores e alunos de cada matéria. Antes, nada cadastrado pelo Master podia ser usado.
- **Histórico de aulas** do aluno, com a data de cada chamada e se esteve presente ou faltou.
- Tarefa diária da Vercel para o banco gratuito do Supabase não ser pausado.

### Corrigido
- Com o e-mail desligado, o cadastro dizia "e-mail enviado" e a pessoa nunca conseguia entrar. Agora o Master recebe o token de primeiro acesso na tela.
- A demonstração do professor mostrava "Justificativas", função que não existe.
- As aulas de exemplo do seed caíam todas no mesmo dia da semana; agora só em dias úteis.

## 2026-09-27 · Usabilidade e acessibilidade ([#23](https://github.com/AtilaAlvesRodrigues/smart-attendance/pull/23))

### Adicionado
- Painel do aluno com um cartão por matéria: situação, frequência, faltas usadas, média e notas.
- Modo **Projetar em tela cheia** na chamada e botão **Copiar link** para quem está sem câmera.
- Aviso de pedidos de acesso pendentes na visão geral do Master.
- `public/css/usability.css`: contraste acessível, textos maiores, foco visível, celular e redução de movimento.
- Classe `SituacaoAcademica`, regra única de frequência, faltas e situação.

### Corrigido
- A página inicial pública mostrava o QR Code da aula ativa, permitindo marcar presença de casa.
- A lista de presentes montava HTML a partir do nome do aluno (XSS armazenado).
- O professor via "reprovado por falta" para alunos com 100% de presença no meio do semestre, e "Aprovado" já na primeira nota digitada.
- No celular, a página inicial ficava mais larga que a tela e cortava o menu.

## 2026-09-27 · Horário noturno e e-mail ([#22](https://github.com/AtilaAlvesRodrigues/smart-attendance/pull/22))

### Corrigido
- O QR Code de presença não funcionava entre 21h e 0h: a data era calculada em UTC num ponto e no fuso de Brasília em outro.
- Uma falha de envio de e-mail quebrava a aprovação de pedidos e revelava, na recuperação de senha, quem tem conta.

## 2026-09-25 · Limpeza, testes e deploy ([#21](https://github.com/AtilaAlvesRodrigues/smart-attendance/pull/21))

### Adicionado
- Publicação na Vercel com PostgreSQL no Supabase.
- Rotas do fluxo de **Solicitação de Acesso**, que existia no código mas estava inacessível.

### Corrigido
- 24 testes falhavam (factory do Master vazia, testes de criptografia e CSRF).
- Seeders não podiam rodar duas vezes.
- A lista de presentes do professor expunha e-mail, CPF e *blind indexes* dos alunos.
- Pipeline de CI quebrado por dependência de artefato expirado e de *secrets*.
- Dependências com vulnerabilidades conhecidas (`league/commonmark`, `nanoid`).

### Removido
- Logs, scripts de depuração e PDFs de pipeline que estavam no repositório.

## Até agosto de 2026 · Construção do sistema

- Autenticação com três perfis independentes (aluno, professor, master), criptografia de dados pessoais e *blind index*.
- Chamada por QR Code, notas por turma, relatórios, eventos com check-in público e primeiro acesso por token.
- Cronômetro de sessão de 1 hora com sincronização entre abas.
- Pipeline de CI em 6 módulos e testes automatizados das camadas de segurança e de integração.
