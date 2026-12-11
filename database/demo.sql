-- =========================================================
-- Dados de DEMONSTRAÇÃO (fictícios) para testar o sistema
-- Rodar depois do schema:  mysql -u root < database/demo.sql
--
-- Conta de demonstração:
--   e-mail: demo@exemplo.com
--   senha:  demo1234
-- =========================================================

USE rastreador_candidaturas;

INSERT INTO usuarios (nome, email, senha_hash) VALUES
    ('Conta Demo', 'demo@exemplo.com', '$2y$12$FdRMMQGlxFxJqrRa5nnjFex8.0cymI3AC6DEAzwZSuJam2/q0YcCu');

SET @demo = LAST_INSERT_ID();

INSERT INTO candidaturas
    (usuario_id, empresa, vaga, link, status, data_candidatura, bolsa, observacoes, criado_em, atualizado_em)
VALUES
    (@demo, '4MTI', 'Estágio em Desenvolvimento de Software', 'https://jobs.quickin.io/4mti/jobs', 'entrevista',
        CURDATE() - INTERVAL 12 DAY, 1800.00, 'Entrevista técnica marcada. Revisar PHP, SQL e o projeto Radar de Vagas.',
        NOW() - INTERVAL 12 DAY, NOW() - INTERVAL 2 DAY),
    (@demo, 'Hotmart', 'Estágio em Engenharia de Software', NULL, 'teste',
        CURDATE() - INTERVAL 8 DAY, NULL, 'Teste online de lógica e inglês até sexta.',
        NOW() - INTERVAL 8 DAY, NOW() - INTERVAL 5 DAY),
    (@demo, 'Teknisa', 'Estágio em Desenvolvimento PHP', NULL, 'enviada',
        CURDATE() - INTERVAL 20 DAY, 1500.00, NULL,
        NOW() - INTERVAL 20 DAY, NOW() - INTERVAL 20 DAY),
    (@demo, 'Vivo', 'Programa de Estágio START', NULL, 'enviada',
        CURDATE() - INTERVAL 3 DAY, 2000.00, 'Inscrição pelo programa de estágio 2027.',
        NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 3 DAY),
    (@demo, 'Empresa Exemplo', 'Estágio Back-end', NULL, 'recusado',
        CURDATE() - INTERVAL 30 DAY, NULL, 'Recusado na triagem de currículo.',
        NOW() - INTERVAL 30 DAY, NOW() - INTERVAL 25 DAY);

-- Histórico coerente com os status acima
INSERT INTO historico_status (candidatura_id, status_anterior, status_novo, alterado_em)
SELECT id, NULL, 'enviada', criado_em FROM candidaturas WHERE usuario_id = @demo;

INSERT INTO historico_status (candidatura_id, status_anterior, status_novo, alterado_em)
SELECT id, 'enviada', status, atualizado_em FROM candidaturas
WHERE usuario_id = @demo AND status <> 'enviada';
