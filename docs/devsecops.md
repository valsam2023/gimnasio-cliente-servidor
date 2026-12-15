# DevSecOps
| Workflow | Control | Falla el PR si… |
|---|---|---|
| ci-cd / quality | composer validate, php -l, PHPCS PSR-12, PHPStan nivel 5 | hay error |
| ci-cd / tests | PostgreSQL 16 limpio, migraciones (+idempotencia), PHPUnit, smoke HTTP | hay error |
| ci-cd / two-nodes | nginx (cliente) → PHP (servidor) → PostgreSQL interno; `bin/test-two-nodes.sh`; 5432 no accesible | falla algún paso |
| ci-cd / build | archivos obligatorios, sin `.env`, paquete válido | falta algo |
| security / dependencies | `composer audit` | hay advisory |
| security / secrets | Gitleaks (historial completo) | hay secreto |
| security / sast | Semgrep `p/php` + `p/security-audit` | hay hallazgo |
`security.yml` también corre a diario (cron 02:00 UTC); en un PR ese disparo no aplica, solo push/pull_request.
`deploy.yml` solo genera el artifact `deploy.tar.gz`; **no despliega** en servidores.
