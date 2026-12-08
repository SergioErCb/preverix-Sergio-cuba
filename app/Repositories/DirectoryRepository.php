<?php
declare(strict_types=1);

final class DirectoryRepository
{
    private const EVIDENCE_STATES = [
        'Confirmado por el cliente',
        'Declarado por el profesional',
        'Corroborado por fuentes independientes',
        'Reportado por tercero',
        'Sugerido por PREVERIX',
        'Pendiente o en conflicto',
        'Validado por el usuario',
    ];

    private const VALIDITY_STATES = [
        'vigente con evidencia',
        'vigencia pendiente',
        'histórico',
    ];

    public function __construct(private PDO $pdo)
    {
    }

    public function filterOptions(): array
    {
        $families = $this->pdo->query(
            "SELECT DISTINCT familia FROM cargo WHERE familia IS NOT NULL AND familia <> '' ORDER BY familia"
        )->fetchAll(PDO::FETCH_COLUMN);
        $levels = $this->pdo->query(
            "SELECT DISTINCT nivel FROM cargo WHERE nivel IS NOT NULL AND nivel <> '' ORDER BY nivel"
        )->fetchAll(PDO::FETCH_COLUMN);

        return [
            'families' => $families,
            'levels' => $levels,
            'evidence_states' => self::EVIDENCE_STATES,
            'validity_states' => self::VALIDITY_STATES,
        ];
    }

    public function counts(): array
    {
        return [
            'cargo' => (int) $this->pdo->query('SELECT COUNT(*) FROM cargo')->fetchColumn(),
            'persona' => (int) $this->pdo->query('SELECT COUNT(*) FROM persona')->fetchColumn(),
        ];
    }

    public function officialClientEvidence(): ?array
    {
        $statement = $this->pdo->query(
            "SELECT o.razon_social AS client_name, o.pais,
                    a.estado_evidencia, a.vigencia, a.valor,
                    CASE WHEN f.id IS NULL THEN 0 ELSE 1 END AS has_official_source
             FROM expediente e
             INNER JOIN organizacion o ON o.id = e.organizacion_id
             LEFT JOIN afirmacion a
               ON a.sujeto_tipo = 'organizacion'
              AND a.sujeto_id = o.id
              AND a.atributo = 'razon_social'
              AND a.es_historico = 0
             LEFT JOIN fuente f
               ON f.id = a.fuente_id
              AND f.oficial_cliente = 1
             WHERE e.id = 1
             ORDER BY a.id DESC
             LIMIT 1"
        );
        $record = $statement->fetch();

        return $record === false ? null : $record;
    }

    public function organizationAssertions(): array
    {
        return $this->pdo->query(
            "SELECT a.atributo, a.valor, a.texto_literal, a.estado_evidencia, a.vigencia,
                    f.codigo_demo, f.url_o_documento, f.fecha_dato
             FROM afirmacion a
             INNER JOIN expediente e ON e.organizacion_id = a.sujeto_id
             INNER JOIN fuente f ON f.id = a.fuente_id
             WHERE e.id = 1
               AND a.sujeto_tipo = 'organizacion'
               AND a.es_historico = 0
             ORDER BY a.id"
        )->fetchAll();
    }

    public function directory(array $filters): array
    {
        $records = array_merge(
            $this->cargoRecords($filters),
            $this->personRecords($filters)
        );

        usort($records, static function (array $left, array $right): int {
            $nameOrder = strnatcasecmp($left['name'], $right['name']);
            if ($nameOrder !== 0) {
                return $nameOrder;
            }

            return strcmp($left['record_type'], $right['record_type']);
        });

        return $records;
    }

    private function cargoRecords(array $filters): array
    {
        [$where, $parameters] = $this->cargoFilter($filters);
        $sql = "SELECT 'cargo' AS record_type,
                       c.id,
                       c.titulo_original AS name,
                       c.familia AS families,
                       c.nivel AS levels,
                       CASE WHEN c.titulo_original LIKE 'DEMO-%' THEN 1 ELSE 0 END AS simulated,
                       GROUP_CONCAT(DISTINCT p.nombre ORDER BY p.nombre SEPARATOR '|||') AS related_records,
                       GROUP_CONCAT(DISTINCT a.estado_evidencia ORDER BY a.estado_evidencia SEPARATOR '|||') AS evidence_states,
                       GROUP_CONCAT(DISTINCT a.vigencia ORDER BY a.vigencia SEPARATOR '|||') AS validity_states,
                       GROUP_CONCAT(DISTINCT COALESCE(f.codigo_demo, f.url_o_documento)
                           ORDER BY COALESCE(f.codigo_demo, f.url_o_documento) SEPARATOR '|||') AS evidence_sources
                FROM cargo c
                LEFT JOIN vinculo v
                  ON v.cargo_id = c.id
                 AND v.organizacion_id = c.organizacion_id
                LEFT JOIN persona p ON p.id = v.persona_id
                LEFT JOIN afirmacion a
                  ON a.sujeto_tipo = 'cargo'
                 AND a.sujeto_id = c.id
                LEFT JOIN fuente f ON f.id = a.fuente_id
                $where
                GROUP BY c.id, c.titulo_original, c.familia, c.nivel";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return array_map(function (array $record): array {
            $record['simulated'] = (bool) $record['simulated'];
            $record['families'] = $this->splitValues($record['families'] ?? null);
            $record['levels'] = $this->splitValues($record['levels'] ?? null);
            $record['related_records'] = $this->splitValues($record['related_records'] ?? null);
            $record['evidence_states'] = $this->splitValues($record['evidence_states'] ?? null);
            $record['validity_states'] = $this->splitValues($record['validity_states'] ?? null);
            $record['evidence_sources'] = $this->splitValues($record['evidence_sources'] ?? null);

            return $record;
        }, $statement->fetchAll());
    }

    private function personRecords(array $filters): array
    {
        [$where, $parameters] = $this->personFilter($filters);
        $sql = "SELECT 'persona' AS record_type,
                       p.id,
                       p.nombre AS name,
                       p.identificador,
                       p.simulada AS simulated,
                       GROUP_CONCAT(DISTINCT c.familia ORDER BY c.familia SEPARATOR '|||') AS families,
                       GROUP_CONCAT(DISTINCT c.nivel ORDER BY c.nivel SEPARATOR '|||') AS levels,
                       GROUP_CONCAT(DISTINCT c.titulo_original ORDER BY c.titulo_original SEPARATOR '|||') AS related_records,
                       GROUP_CONCAT(DISTINCT a.estado_evidencia ORDER BY a.estado_evidencia SEPARATOR '|||') AS evidence_states,
                       GROUP_CONCAT(DISTINCT a.vigencia ORDER BY a.vigencia SEPARATOR '|||') AS validity_states,
                       GROUP_CONCAT(DISTINCT COALESCE(f.codigo_demo, f.url_o_documento)
                           ORDER BY COALESCE(f.codigo_demo, f.url_o_documento) SEPARATOR '|||') AS evidence_sources
                FROM persona p
                LEFT JOIN vinculo v ON v.persona_id = p.id
                LEFT JOIN cargo c
                  ON c.id = v.cargo_id
                 AND c.organizacion_id = v.organizacion_id
                LEFT JOIN afirmacion a
                  ON a.sujeto_tipo = 'persona'
                 AND a.sujeto_id = p.id
                LEFT JOIN fuente f ON f.id = a.fuente_id
                $where
                GROUP BY p.id, p.nombre, p.identificador, p.simulada";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);

        return array_map(function (array $record): array {
            $record['simulated'] = (bool) $record['simulated'];
            $record['families'] = $this->splitValues($record['families'] ?? null);
            $record['levels'] = $this->splitValues($record['levels'] ?? null);
            $record['related_records'] = $this->splitValues($record['related_records'] ?? null);
            $record['evidence_states'] = $this->splitValues($record['evidence_states'] ?? null);
            $record['validity_states'] = $this->splitValues($record['validity_states'] ?? null);
            $record['evidence_sources'] = $this->splitValues($record['evidence_sources'] ?? null);

            return $record;
        }, $statement->fetchAll());
    }

    private function cargoFilter(array $filters): array
    {
        $clauses = [];
        $parameters = [];

        if ($filters['family'] !== '') {
            $clauses[] = 'c.familia = :cargo_family';
            $parameters['cargo_family'] = $filters['family'];
        }
        if ($filters['level'] !== '') {
            $clauses[] = 'c.nivel = :cargo_level';
            $parameters['cargo_level'] = $filters['level'];
        }
        if ($filters['evidence'] !== '') {
            $clauses[] = "EXISTS (
                SELECT 1 FROM afirmacion filter_a
                WHERE filter_a.sujeto_tipo = 'cargo'
                  AND filter_a.sujeto_id = c.id
                  AND filter_a.estado_evidencia = :cargo_evidence
            )";
            $parameters['cargo_evidence'] = $filters['evidence'];
        }
        if ($filters['validity'] !== '') {
            $clauses[] = "EXISTS (
                SELECT 1 FROM afirmacion filter_v
                WHERE filter_v.sujeto_tipo = 'cargo'
                  AND filter_v.sujeto_id = c.id
                  AND filter_v.vigencia = :cargo_validity
            )";
            $parameters['cargo_validity'] = $filters['validity'];
        }
        if ($filters['search'] !== '') {
            $clauses[] = 'c.titulo_original LIKE :cargo_search';
            $parameters['cargo_search'] = '%' . $filters['search'] . '%';
        }

        return [$clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses), $parameters];
    }

    private function personFilter(array $filters): array
    {
        $clauses = [];
        $parameters = [];

        if ($filters['family'] !== '') {
            $clauses[] = "EXISTS (
                SELECT 1 FROM vinculo filter_v
                INNER JOIN cargo filter_c ON filter_c.id = filter_v.cargo_id
                WHERE filter_v.persona_id = p.id
                  AND filter_c.familia = :person_family
            )";
            $parameters['person_family'] = $filters['family'];
        }
        if ($filters['level'] !== '') {
            $clauses[] = "EXISTS (
                SELECT 1 FROM vinculo filter_v
                INNER JOIN cargo filter_c ON filter_c.id = filter_v.cargo_id
                WHERE filter_v.persona_id = p.id
                  AND filter_c.nivel = :person_level
            )";
            $parameters['person_level'] = $filters['level'];
        }
        if ($filters['evidence'] !== '') {
            $clauses[] = "EXISTS (
                SELECT 1 FROM afirmacion filter_a
                WHERE filter_a.sujeto_tipo = 'persona'
                  AND filter_a.sujeto_id = p.id
                  AND filter_a.estado_evidencia = :person_evidence
            )";
            $parameters['person_evidence'] = $filters['evidence'];
        }
        if ($filters['validity'] !== '') {
            $clauses[] = "EXISTS (
                SELECT 1 FROM afirmacion filter_v
                WHERE filter_v.sujeto_tipo = 'persona'
                  AND filter_v.sujeto_id = p.id
                  AND filter_v.vigencia = :person_validity
            )";
            $parameters['person_validity'] = $filters['validity'];
        }
        if ($filters['search'] !== '') {
            $clauses[] = '(p.nombre LIKE :person_name OR p.identificador LIKE :person_identifier OR EXISTS (
                SELECT 1 FROM vinculo search_v
                INNER JOIN cargo search_c ON search_c.id = search_v.cargo_id
                WHERE search_v.persona_id = p.id
                  AND search_c.titulo_original LIKE :person_title
            ))';
            $search = '%' . $filters['search'] . '%';
            $parameters['person_name'] = $search;
            $parameters['person_identifier'] = $search;
            $parameters['person_title'] = $search;
        }

        return [$clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses), $parameters];
    }

    private function splitValues(?string $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        return array_values(array_unique(array_filter(explode('|||', $value), static fn (string $item): bool => $item !== '')));
    }
}