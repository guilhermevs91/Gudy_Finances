-- Migration: Add parcelamento (installment) fields to despesas table
-- Purpose: Support credit card installment plans with parcela tracking

ALTER TABLE despesas 
ADD COLUMN IF NOT EXISTS num_parcelas INTEGER DEFAULT 1,
ADD COLUMN IF NOT EXISTS parcela_numero INTEGER DEFAULT 1,
ADD COLUMN IF NOT EXISTS parcela_id UUID;

-- Create index for efficient parcela grouping
CREATE INDEX IF NOT EXISTS idx_despesas_parcela_id ON despesas(usuario_id, parcela_id);
CREATE INDEX IF NOT EXISTS idx_despesas_num_parcelas ON despesas(num_parcelas);
