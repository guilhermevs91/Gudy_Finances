-- ============================================================================
-- Gerenciador Financeiro Pessoal - Schema PostgreSQL
-- ============================================================================
-- Criação completa de tabelas e relacionamentos
-- Executar este script no PostgreSQL para criar a base de dados

-- ============================================================================
-- TABELAS
-- ============================================================================

-- Tabela de Usuários
CREATE TABLE IF NOT EXISTS usuarios (
    id SERIAL PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(200) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Cartões
CREATE TABLE IF NOT EXISTS cartoes (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    nome VARCHAR(150) NOT NULL,
    bandeira VARCHAR(100),
    limite NUMERIC(12,2) DEFAULT 0,
    dia_fechamento INTEGER,
    dia_vencimento INTEGER,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Faturas de Cartão
CREATE TABLE IF NOT EXISTS cartao_faturas (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    cartao_id INTEGER NOT NULL REFERENCES cartoes(id) ON DELETE CASCADE,
    periodo_inicio DATE NOT NULL,
    periodo_fim DATE NOT NULL,
    data_vencimento DATE NOT NULL,
    descricao VARCHAR(255),
    pago BOOLEAN DEFAULT FALSE,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Categorias
CREATE TABLE IF NOT EXISTS categorias (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    nome VARCHAR(150) NOT NULL,
    cor VARCHAR(20),
    descricao TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Despesas Recorrentes
CREATE TABLE IF NOT EXISTS despesas_recorrentes (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    descricao VARCHAR(255) NOT NULL,
    valor NUMERIC(12,2) NOT NULL,
    dia INTEGER NOT NULL,
    categoria_id INTEGER REFERENCES categorias(id) ON DELETE SET NULL,
    cartao_id INTEGER REFERENCES cartoes(id) ON DELETE SET NULL,
    observacao TEXT,
    meses INTEGER DEFAULT 12,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Despesas
CREATE TABLE IF NOT EXISTS despesas (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    descricao VARCHAR(255) NOT NULL,
    valor NUMERIC(12,2) NOT NULL,
    data DATE NOT NULL,
    categoria_id INTEGER REFERENCES categorias(id) ON DELETE SET NULL,
    cartao_id INTEGER REFERENCES cartoes(id) ON DELETE SET NULL,
    observacao TEXT,
    pago BOOLEAN DEFAULT FALSE,
    recorrente_id INTEGER REFERENCES despesas_recorrentes(id) ON DELETE SET NULL,
    fatura_id INTEGER REFERENCES cartao_faturas(id) ON DELETE SET NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Categorias de Receitas
CREATE TABLE IF NOT EXISTS categorias_receitas (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    nome VARCHAR(150) NOT NULL,
    cor VARCHAR(20),
    descricao TEXT,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Receitas Recorrentes
CREATE TABLE IF NOT EXISTS receitas_recorrentes (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    descricao VARCHAR(255) NOT NULL,
    valor NUMERIC(12,2) NOT NULL,
    dia INTEGER NOT NULL,
    categoria_id INTEGER REFERENCES categorias_receitas(id) ON DELETE SET NULL,
    observacao TEXT,
    meses INTEGER DEFAULT 12,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Receitas
CREATE TABLE IF NOT EXISTS receitas (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    descricao VARCHAR(255) NOT NULL,
    valor NUMERIC(12,2) NOT NULL,
    data DATE NOT NULL,
    categoria_id INTEGER REFERENCES categorias_receitas(id) ON DELETE SET NULL,
    observacao TEXT,
    recebido BOOLEAN DEFAULT FALSE,
    recorrente_id INTEGER REFERENCES receitas_recorrentes(id) ON DELETE SET NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Orçamentos por Categoria de Despesa
CREATE TABLE IF NOT EXISTS orcamentos_categoria (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    categoria_id INTEGER NOT NULL REFERENCES categorias(id) ON DELETE CASCADE,
    ano INTEGER NOT NULL,
    mes INTEGER NOT NULL,
    valor NUMERIC(12,2) NOT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(usuario_id, categoria_id, ano, mes)
);

-- ============================================================================
-- ÍNDICES PARA PERFORMANCE
-- ============================================================================

CREATE INDEX IF NOT EXISTS idx_cartoes_usuario ON cartoes(usuario_id);
CREATE INDEX IF NOT EXISTS idx_categorias_usuario ON categorias(usuario_id);
CREATE INDEX IF NOT EXISTS idx_categorias_receitas_usuario ON categorias_receitas(usuario_id);
CREATE INDEX IF NOT EXISTS idx_despesas_usuario ON despesas(usuario_id);
CREATE INDEX IF NOT EXISTS idx_despesas_data ON despesas(usuario_id, data);
CREATE INDEX IF NOT EXISTS idx_despesas_categoria ON despesas(usuario_id, categoria_id);
CREATE INDEX IF NOT EXISTS idx_despesas_cartao ON despesas(usuario_id, cartao_id);
CREATE INDEX IF NOT EXISTS idx_despesas_recorrente ON despesas(recorrente_id);
CREATE INDEX IF NOT EXISTS idx_despesas_fatura_id ON despesas(usuario_id, fatura_id);
CREATE INDEX IF NOT EXISTS idx_recorrentes_usuario ON despesas_recorrentes(usuario_id);
CREATE INDEX IF NOT EXISTS idx_receitas_usuario ON receitas(usuario_id);
CREATE INDEX IF NOT EXISTS idx_receitas_data ON receitas(usuario_id, data);
CREATE INDEX IF NOT EXISTS idx_receitas_categoria ON receitas(usuario_id, categoria_id);
CREATE INDEX IF NOT EXISTS idx_receitas_recorrente ON receitas(recorrente_id);
CREATE INDEX IF NOT EXISTS idx_receitas_recorrentes_usuario ON receitas_recorrentes(usuario_id);
CREATE INDEX IF NOT EXISTS idx_orcamentos_usuario ON orcamentos_categoria(usuario_id);
CREATE INDEX IF NOT EXISTS idx_orcamentos_periodo ON orcamentos_categoria(usuario_id, ano, mes);
CREATE INDEX IF NOT EXISTS idx_cartao_faturas_usuario ON cartao_faturas(usuario_id);
CREATE INDEX IF NOT EXISTS idx_cartao_faturas_cartao ON cartao_faturas(usuario_id, cartao_id);
CREATE INDEX IF NOT EXISTS idx_cartao_faturas_periodo ON cartao_faturas(usuario_id, cartao_id, periodo_inicio, periodo_fim);

-- ============================================================================
-- DADOS DE EXEMPLO (SEED)
-- ============================================================================

-- Usuário de teste (senha: admin123)
-- Substitua o hash abaixo pelo gerado em PHP:
-- php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"
-- Para usar este seed, substitua o hash:
-- INSERT INTO usuarios (nome, email, senha, is_admin) 
-- VALUES ('Admin', 'admin@example.com', '<HASH_DO_PASSWORD_HASH>', true);

-- Categorias de exemplo (descomentar e executar manualmente com um usuário_id válido)
-- INSERT INTO categorias (usuario_id, nome, cor, descricao) 
-- VALUES 
--     (1, 'Alimentação', '#ef4444', 'Despesas com alimentação'),
--     (1, 'Transporte', '#3b82f6', 'Uber, combustível, passagem'),
--     (1, 'Saúde', '#10b981', 'Farmácia, consultas, exames'),
--     (1, 'Educação', '#8b5cf6', 'Cursos, livros, materiais'),
--     (1, 'Entretenimento', '#f59e0b', 'Cinema, games, assinaturas'),
--     (1, 'Utilidades', '#6b7280', 'Água, luz, internet, telefone');

-- ============================================================================
-- VIEWS ÚTEIS (Opcional)
-- ============================================================================

-- View de despesas com informações completas
CREATE OR REPLACE VIEW vw_despesas_completas AS
SELECT 
    d.id,
    d.usuario_id,
    d.descricao,
    d.valor,
    d.data,
    d.pago,
    d.observacao,
    c.nome as categoria_nome,
    c.cor as categoria_cor,
    ca.nome as cartao_nome,
    ca.bandeira as cartao_bandeira,
    d.criado_em,
    EXTRACT(YEAR FROM d.data) as ano,
    EXTRACT(MONTH FROM d.data) as mes
FROM despesas d
LEFT JOIN categorias c ON d.categoria_id = c.id
LEFT JOIN cartoes ca ON d.cartao_id = ca.id;

-- View de resumo mensal por categoria
CREATE OR REPLACE VIEW vw_resumo_mensal AS
SELECT 
    d.usuario_id,
    EXTRACT(YEAR FROM d.data) as ano,
    EXTRACT(MONTH FROM d.data) as mes,
    c.id as categoria_id,
    c.nome as categoria_nome,
    SUM(d.valor) as total_gasto,
    COUNT(*) as qtd_despesas
FROM despesas d
LEFT JOIN categorias c ON d.categoria_id = c.id
GROUP BY d.usuario_id, EXTRACT(YEAR FROM d.data), EXTRACT(MONTH FROM d.data), c.id, c.nome;

-- ============================================================================
-- TRIGGERS PARA AUDITORIA (Opcional - Descomentar se quiser)
-- ============================================================================

-- Atualizar timestamp automaticamente nas despesas
CREATE OR REPLACE FUNCTION atualizar_atualizado_em()
RETURNS TRIGGER AS $$
BEGIN
    NEW.atualizado_em = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER tr_despesas_atualizar
BEFORE UPDATE ON despesas
FOR EACH ROW
EXECUTE FUNCTION atualizar_atualizado_em();

CREATE TRIGGER tr_despesas_recorrentes_atualizar
BEFORE UPDATE ON despesas_recorrentes
FOR EACH ROW
EXECUTE FUNCTION atualizar_atualizado_em();

-- ============================================================================
-- NOTAS DE USO
-- ============================================================================
/*
1. Antes de executar este script, certifique-se de que:
   - PostgreSQL está instalado e rodando
   - Você tem permissão para criar banco de dados

2. Para criar o banco de dados via terminal:
   createdb financeiro_db
   
3. Para executar este script:
   psql -U postgres -d financeiro_db -f create_tables.sql

4. Para conectar ao banco:
   psql -U postgres -d financeiro_db

5. Variáveis de ambiente para conexão (configure no .env):
   DB_HOST=localhost
   DB_NAME=financeiro_db
   DB_USER=postgres
   DB_PASSWORD=seu_password
   DB_PORT=5432

6. Primeiro usuário deve ser criado via rota /?route=setup

7. Para resetar o banco (CUIDADO - deleta tudo):
   DROP DATABASE IF EXISTS financeiro_db;
   CREATE DATABASE financeiro_db;
   psql -U postgres -d financeiro_db -f create_tables.sql
*/
