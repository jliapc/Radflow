# RadFlow

Plataforma que centraliza o envio de exames e laudos entre clínicas de radiologia odontológica e dentistas.

Projeto de TCC do curso de Análise e Desenvolvimento de Sistemas, em desenvolvimento.

## O problema

Trabalho em uma clínica de radiologia odontológica e vejo os exames saírem por vários canais ao mesmo tempo: WhatsApp, e-mail, links externos e mídias físicas. Com isso, fica difícil encontrar os arquivos e saber quando o laudo está pronto.

## Como funciona

1. A radiologia convida o dentista pelo CRO e pelo e-mail.
2. O dentista aceita ou recusa a parceria no painel dele.
3. A radiologia envia o exame (JPG, PNG, WEBP ou PDF, até 20 MB).
4. Quando o laudo fica pronto, a radiologia anexa ao exame.
5. O dentista recebe a notificação e abre o exame e o laudo pela conta dele.

## Funcionalidades

- Cadastro e login de dentistas (com CRO) e radiologias (com CNPJ e responsável técnico)
- Pré-cadastro: a radiologia convida um dentista que ainda não tem conta
- Painel do dentista, com exames recebidos, laudos e pedidos de parceria
- Painel da radiologia, com parceiros, exames enviados e busca de dentistas
- Envio de exames e laudos
- Busca de pacientes por nome, tipo de exame ou radiologia
- Edição de perfil

## Segurança

- Senhas salvas com `password_hash` e conferidas com `password_verify`
- Consultas com prepared statements (PDO), contra SQL injection
- Proteção CSRF em todos os formulários
- Textos escapados antes de aparecer na tela, contra XSS
- Arquivos de exame guardados fora da pasta pública, com nomes aleatórios
- Cada pessoa só abre os exames das suas próprias conexões
- Registro de
