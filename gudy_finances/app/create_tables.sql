-- SQL script para criar esquema do Gerenciador Financeiro (PostgreSQL)

CREATE TABLE usuarios (
    id SERIAL PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    email VARCHAR(200) UNIQUE NOT NULL,
    senha VARCHAR(255) NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    criado_em TIMESTAMP DEFAULT NOW()
);

CREATE TABLE cartoes (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    nome VARCHAR(150) NOT NULL,
    bandeira VARCHAR(100),
    limite NUMERIC(12,2) DEFAULT 0,
    dia_fechamento INTEGER,
    dia_vencimento INTEGER
);

CREATE TABLE categorias (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    nome VARCHAR(150) NOT NULL,
    cor VARCHAR(20),
    descricao TEXT
);

CREATE TABLE despesas_recorrentes (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    descricao VARCHAR(255) NOT NULL,
    valor NUMERIC(12,2) NOT NULL,
    dia INTEGER NOT NULL,
    categoria_id INTEGER REFERENCES categorias(id) ON DELETE SET NULL,
    cartao_id INTEGER REFERENCES cartoes(id) ON DELETE SET NULL,
    observacao TEXT,
    meses INTEGER DEFAULT 12,
    criado_em TIMESTAMP DEFAULT NOW()
);

CREATE TABLE despesas (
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
    criado_em TIMESTAMP DEFAULT NOW()
);

CREATE TABLE orcamentos_categoria (
    id SERIAL PRIMARY KEY,
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE CASCADE,
    categoria_id INTEGER NOT NULL REFERENCES categorias(id) ON DELETE CASCADE,
    ano INTEGER NOT NULL,
    mes INTEGER NOT NULL,
    valor NUMERIC(12,2) NOT NULL,
    UNIQUE(usuario_id, categoria_id, ano, mes)
);

-- Índices úteis
CREATE INDEX idx_despesas_usuario_data ON despesas(usuario_id, data);
CREATE INDEX idx_recorrentes_usuario ON despesas_recorrentes(usuario_id);

-- Exemplos de seed (execute após criar um usuário):
-- INSERT INTO categorias (usuario_id, nome, cor) VALUES (1, 'Alimentação', '#f87171');
-- INSERT INTO cartoes (usuario_id, nome, bandeira, limite) VALUES (1, 'Visa Gold', 'VISA', 5000);

-- Note: crie usuário via rota /?route=setup ou insira manualmente:
-- INSERT INTO usuarios (nome,email,senha,is_admin) VALUES ('Admin','admin@example.com','<HASH_AQUI>', true);
-- Exemplos de seed:
-- Crie um usuário admin (substitua o hash gerado pelo PHP):
-- Em PHP: echo password_hash('admin123', PASSWORD_DEFAULT);
-- Depois use o hash abaixo no INSERT, por exemplo:
-- INSERT INTO usuarios (nome,email,senha,is_admin) VALUES ('Admin','admin@example.com','$2y$10$EXEMPLOHASH...', true);

-- Inserts de exemplo (execute após criar usuário real):
-- INSERT INTO categorias (usuario_id, nome, cor) VALUES (1, 'Alimentação', '#f87171');
-- INSERT INTO categorias (usuario_id, nome, cor) VALUES (1, 'Transporte', '#60a5fa');
-- INSERT INTO cartoes (usuario_id, nome, bandeira, limite) VALUES (1, 'Visa Gold', 'VISA', 5000);
-- INSERT INTO despesas (usuario_id, descricao, valor, data, categoria_id, cartao_id, observacao, pago) VALUES (1, 'Mercado', 150.50, '2026-01-05', 1, 1, 'Supermercado', true);
