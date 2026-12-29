-- =========================================================
-- RadFlow - Script de criação do banco de dados (versão 3)
-- Modelagem normalizada em 3FN
--
-- Ajustes em relação à versão 2:
--  * exames.tipo_exame reflete os exames que a clínica envia
--    (panorâmica, telerradiografia, periapical, interproximal,
--    carpal); STL mantido; DICOM fica para uma versão futura
--  * o ajuste do tipo de exame entrou direto no CREATE TABLE
--    (antes era um ALTER TABLE no fim do script)
--  * removido o CREATE TABLE exames duplicado (modelo antigo)
--
-- Ajustes da versão 2 em relação à versão 1:
--  * nome/e-mail ficam só em USUARIOS (sem duplicar em dentistas)
--  * dentista pré-cadastrado já nasce com usuário (senha ainda vazia)
--  * convites registram a radiologia que convidou
--  * exame passa a ter status "laudo_pronto"
--  * arquivos e laudos saem de EXAMES e vão para ARQUIVOS_EXAME
--  * removidos índices redundantes (UNIQUE e FK já criam índice)
-- =========================================================

CREATE DATABASE IF NOT EXISTS radflow
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE radflow;

-- =========================================================
-- 1. USUARIOS
-- Dados de acesso e identificação, comuns a dentistas e radiologias.
-- senha_hash é NULL enquanto o dentista pré-cadastrado não ativa a conta.
-- =========================================================
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NULL,
    tipo_perfil ENUM('dentista', 'radiologia') NOT NULL,
    status_conta ENUM('pendente_convite', 'ativo') NOT NULL DEFAULT 'ativo',
    data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- =========================================================
-- 2. DENTISTAS
-- Dados específicos do dentista (nome e e-mail ficam em usuarios)
-- =========================================================
CREATE TABLE dentistas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    cro VARCHAR(20) NOT NULL UNIQUE,
    CONSTRAINT fk_dentistas_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE
);

-- =========================================================
-- 3. RADIOLOGIAS
-- Dados específicos da clínica (nome da clínica fica em usuarios.nome)
-- =========================================================
CREATE TABLE radiologias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL UNIQUE,
    cnpj VARCHAR(20) NOT NULL UNIQUE,
    telefone VARCHAR(20),
    responsavel_tecnico_nome VARCHAR(100) NOT NULL,
    responsavel_tecnico_cro VARCHAR(20) NOT NULL,
    CONSTRAINT fk_radiologias_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE
);

-- =========================================================
-- 4. CONEXOES
-- Relação dentista <-> radiologia; precisa de aprovação e
-- permanece ativa para vários exames
-- =========================================================
CREATE TABLE conexoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dentista_id INT NOT NULL,
    radiologia_id INT NOT NULL,
    status ENUM('pendente_email', 'pendente_app', 'ativo', 'recusado')
        NOT NULL DEFAULT 'pendente_app',
    criado_por ENUM('radiologia', 'dentista') NOT NULL,
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_conexoes_dentista
        FOREIGN KEY (dentista_id) REFERENCES dentistas(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_conexoes_radiologia
        FOREIGN KEY (radiologia_id) REFERENCES radiologias(id)
        ON DELETE CASCADE,
    CONSTRAINT uq_conexao_par UNIQUE (dentista_id, radiologia_id)
);

-- =========================================================
-- 5. CONVITES
-- Token de ativação enviado ao e-mail do dentista pré-cadastrado
-- (o e-mail está em usuarios) e a radiologia que enviou o convite
-- =========================================================
CREATE TABLE convites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dentista_id INT NOT NULL,
    radiologia_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    data_envio DATETIME DEFAULT CURRENT_TIMESTAMP,
    data_expiracao DATETIME NOT NULL,
    usado BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT fk_convites_dentista
        FOREIGN KEY (dentista_id) REFERENCES dentistas(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_convites_radiologia
        FOREIGN KEY (radiologia_id) REFERENCES radiologias(id)
        ON DELETE CASCADE
);

-- =========================================================
-- 6. PACIENTES
-- Registro simples, sem conta própria no sistema
-- =========================================================
CREATE TABLE pacientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL
);

-- =========================================================
-- 7. EXAMES
-- Exame só existe dentro de uma conexão (nunca solto).
-- Os arquivos (imagem e laudo) ficam em arquivos_exame.
-- =========================================================
CREATE TABLE exames (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conexao_id INT NOT NULL,
    paciente_id INT NOT NULL,
    tipo_exame ENUM('Panoramica', 'Telerradiografia', 'Periapical',
                    'Interproximal', 'Carpal', 'Escaneamento_STL')
        NOT NULL,
    data_realizacao DATE NOT NULL,
    data_envio DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pendente', 'visualizado', 'laudo_pronto')
        NOT NULL DEFAULT 'pendente',
    CONSTRAINT fk_exames_conexao
        FOREIGN KEY (conexao_id) REFERENCES conexoes(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_exames_paciente
        FOREIGN KEY (paciente_id) REFERENCES pacientes(id)
        ON DELETE RESTRICT
);

-- =========================================================
-- 8. ARQUIVOS_EXAME
-- Um exame pode ter vários arquivos: imagens e o laudo
-- =========================================================
CREATE TABLE arquivos_exame (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exame_id INT NOT NULL,
    tipo_arquivo ENUM('imagem', 'laudo') NOT NULL,
    arquivo_url VARCHAR(255) NOT NULL,
    data_upload DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_arquivos_exame
        FOREIGN KEY (exame_id) REFERENCES exames(id)
        ON DELETE CASCADE
);

-- =========================================================
-- 9. NOTIFICACOES
-- Dentista é avisado quando o laudo fica pronto
-- =========================================================
CREATE TABLE notificacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    exame_id INT NULL,
    mensagem VARCHAR(255) NOT NULL,
    lida BOOLEAN NOT NULL DEFAULT FALSE,
    data_criacao DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notificacoes_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_notificacoes_exame
        FOREIGN KEY (exame_id) REFERENCES exames(id)
        ON DELETE SET NULL
);

-- =========================================================
-- 10. RECUPERACAO_SENHA
-- Controle de código de redefinição de senha
-- =========================================================
CREATE TABLE recuperacao_senha (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    codigo VARCHAR(10) NOT NULL,
    data_expiracao DATETIME NOT NULL,
    usado BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT fk_recuperacao_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE
);

-- =========================================================
-- 11. LOGS_ACESSO
-- Auditoria de acesso (requisito de segurança, LGPD)
-- =========================================================
CREATE TABLE logs_acesso (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    acao VARCHAR(255) NOT NULL,
    data_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE
);

-- =========================================================
-- Índice extra (cro, cnpj e chaves estrangeiras já têm índice)
-- Útil para listar as notificações não lidas de um usuário
-- =========================================================
CREATE INDEX idx_notificacoes_usuario_lida ON notificacoes(usuario_id, lida);
