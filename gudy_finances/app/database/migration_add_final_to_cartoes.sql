-- Adiciona o campo 'final' na tabela de cartões
ALTER TABLE cartoes ADD COLUMN IF NOT EXISTS final VARCHAR(4);