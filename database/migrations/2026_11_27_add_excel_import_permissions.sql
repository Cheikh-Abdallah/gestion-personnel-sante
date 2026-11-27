INSERT INTO permissions (code, libelle, module)
VALUES
    ('imports.voir', 'Voir — imports', 'imports'),
    ('imports.executer', 'Exécuter — imports', 'imports')
ON DUPLICATE KEY UPDATE
    libelle = VALUES(libelle),
    module = VALUES(module);

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id
FROM roles r
INNER JOIN permissions p ON p.code IN ('imports.voir', 'imports.executer')
WHERE r.code IN ('administrateur', 'responsable_rh');
