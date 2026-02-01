-- Migration: Add credit card invoice table and link to despesas
-- Purpose: Support per-invoice periods and bulk payment of card expenses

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

CREATE INDEX IF NOT EXISTS idx_cartao_faturas_usuario ON cartao_faturas(usuario_id);
CREATE INDEX IF NOT EXISTS idx_cartao_faturas_cartao ON cartao_faturas(usuario_id, cartao_id);
CREATE INDEX IF NOT EXISTS idx_cartao_faturas_periodo ON cartao_faturas(usuario_id, cartao_id, periodo_inicio, periodo_fim);

-- Vincular despesas à fatura
ALTER TABLE despesas
ADD COLUMN IF NOT EXISTS fatura_id INTEGER REFERENCES cartao_faturas(id) ON DELETE SET NULL;

CREATE INDEX IF NOT EXISTS idx_despesas_fatura_id ON despesas(usuario_id, fatura_id);
