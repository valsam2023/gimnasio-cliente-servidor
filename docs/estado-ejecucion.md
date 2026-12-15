# Estado de ejecución
| Spec | Rama | PR | Estado |
|---|---|---|---|
| 001 | feature/spec-001-foundation | #1 | integrada (squash 8696fa8), CI verde |
| 002 | feature/spec-002-services | #2 | integrada (squash 2245030), CI verde |
| 003 | feature/spec-003-lockers | #3 | integrada (squash e2d2f85), CI verde |
| 004 | feature/spec-004-routines | #4 | integrada (squash 040f9f8), CI verde |
| 005 | feature/spec-005-nutrition | #5 | integrada (squash 04620a4), CI verde |
| 006 | feature/spec-006-access | #6 | integrada (squash 104cc89), CI verde |
| 007 | feature/spec-007-products | #7 | CI verde (7 controles) en el PR; integración con squash |

Verificación local: `docker compose run --rm -e DB_HOST=db web sh -c "composer dump-autoload -q; vendor/bin/phpcs; vendor/bin/phpstan analyse; vendor/bin/phpunit"`.
`gh` debe usar `valsam2023/gimnasio-cliente-servidor` (`gh repo set-default`); por defecto apuntaba al repo del profesor.
Pendiente transversal: dos nodos (cliente/servidor), seeder demo, foto del hero, video (lo graba la estudiante).

Pendiente (estudiante): prueba con dos equipos físicos (IP reales), datos demo en el servidor, grabación del video de 5 min.
