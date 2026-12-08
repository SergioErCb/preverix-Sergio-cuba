<?php
declare(strict_types=1);

final class EvidenceDetailRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function selectableRecords(): array
    {
        $cargoRecords = $this->pdo->query(
            "SELECT id, 'cargo' AS record_type, titulo_original AS display_name,
                    CASE WHEN BINARY titulo_original LIKE BINARY 'DEMO-%' THEN 1 ELSE 0 END AS simulated
             FROM cargo"
        )->fetchAll();
        $personRecords = $this->pdo->query(
            "SELECT id, 'persona' AS record_type,
                    CONCAT(nombre, ' · ', identificador) AS display_name,
                    CASE WHEN simulada = 1 OR BINARY identificador LIKE BINARY 'DEMO-%' THEN 1 ELSE 0 END AS simulated
             FROM persona"
        )->fetchAll();
        $records = array_merge($cargoRecords, $personRecords);

        foreach ($records as &$record) {
            $record['id'] = (int) $record['id'];
            $record['simulated'] = (bool) $record['simulated'];
        }
        unset($record);

        usort($records, static fn (array $left, array $right): int => strnatcasecmp($left['display_name'], $right['display_name']));

        return $records;
    }

    public function findRecord(string $recordType, int $recordId): ?array
    {
        if ($recordType === 'cargo') {
            $statement = $this->pdo->prepare(
                "SELECT 'cargo' AS record_type, c.id, c.titulo_original, c.idioma, c.traduccion,
                        c.familia, c.nivel,
                        CASE WHEN BINARY c.titulo_original LIKE BINARY 'DEMO-%' THEN 1 ELSE 0 END AS simulated,
                        GROUP_CONCAT(DISTINCT CONCAT(p.nombre, ' · ', p.identificador,
                            CASE WHEN p.simulada = 1 OR BINARY p.identificador LIKE BINARY 'DEMO-%'
                                 THEN ' · Simulado' ELSE '' END)
                            ORDER BY p.nombre SEPARATOR '|||') AS related_records
                 FROM cargo c
                 LEFT JOIN vinculo v
                   ON v.cargo_id = c.id
                  AND v.organizacion_id = c.organizacion_id
                 LEFT JOIN persona p ON p.id = v.persona_id
                 WHERE c.id = :id
                 GROUP BY c.id, c.titulo_original, c.idioma, c.traduccion, c.familia, c.nivel"
            );
        } elseif ($recordType === 'persona') {
            $statement = $this->pdo->prepare(
                "SELECT 'persona' AS record_type, p.id, p.nombre, p.identificador,
                                CASE WHEN p.simulada = 1 OR BINARY p.identificador LIKE BINARY 'DEMO-%'
                                    THEN 1 ELSE 0 END AS simulated,
                                p.fuente_oficial_id,
                            fs.url_o_documento AS person_source_url,
                            fs.autor AS person_source_author,
                            fs.seccion AS person_source_section,
                            fs.oficial_cliente AS person_source_official,
                            fs.fecha_consulta AS person_source_consulted_at,
                            fs.fecha_dato AS person_source_data_at,
                            GROUP_CONCAT(DISTINCT CONCAT(c.titulo_original,
                               CASE WHEN BINARY c.titulo_original LIKE BINARY 'DEMO-%'
                                   THEN ' · Simulado' ELSE '' END)
                               ORDER BY c.titulo_original SEPARATOR '|||') AS related_records
                 FROM persona p
                 LEFT JOIN vinculo v ON v.persona_id = p.id
                 LEFT JOIN cargo c
                   ON c.id = v.cargo_id
                  AND c.organizacion_id = v.organizacion_id
                      LEFT JOIN fuente fs ON fs.id = p.fuente_oficial_id
                 WHERE p.id = :id
                 GROUP BY p.id, p.nombre, p.identificador, p.simulada, p.fuente_oficial_id"
            );
        } else {
            throw new InvalidArgumentException('Tipo de registro no permitido.');
        }

        $statement->execute(['id' => $recordId]);
        $record = $statement->fetch();
        if ($record === false) {
            return null;
        }

        $record['id'] = (int) $record['id'];
        $record['simulated'] = (bool) $record['simulated'];
        if ($recordType === 'persona' && $record['person_source_official'] !== null) {
            $record['person_source_official'] = (bool) $record['person_source_official'];
        }
        $record['related_records'] = $this->splitValues($record['related_records'] ?? null);

        return $record;
    }

    public function affirmations(string $recordType, int $recordId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.id, a.fuente_id, a.version_previa_id, a.clave_logica,
                    a.sujeto_tipo, a.sujeto_id, a.atributo, a.valor, a.texto_literal,
                    a.estado_evidencia, a.vigencia, a.version, a.es_historico,
                    m.idioma AS idioma_extraido, m.traduccion_es, m.es_inferencia, m.es_vacante,
                    f.url_o_documento, f.autor, f.seccion, f.origen_independiente,
                    f.oficial_cliente, f.fecha_consulta, f.fecha_dato, f.texto_fuente
             FROM afirmacion a
             INNER JOIN fuente f ON f.id = a.fuente_id
             LEFT JOIN afirmacion_extraccion_meta m ON m.afirmacion_id = a.id
             WHERE a.sujeto_tipo = :sujeto_tipo
               AND a.sujeto_id = :sujeto_id
             ORDER BY a.clave_logica, a.version'
        );
        $statement->execute([
            'sujeto_tipo' => $recordType,
            'sujeto_id' => $recordId,
        ]);
        $affirmations = $statement->fetchAll();

        foreach ($affirmations as &$affirmation) {
            $affirmation['id'] = (int) $affirmation['id'];
            $affirmation['fuente_id'] = (int) $affirmation['fuente_id'];
            $affirmation['version_previa_id'] = $affirmation['version_previa_id'] === null
                ? null
                : (int) $affirmation['version_previa_id'];
            $affirmation['version'] = (int) $affirmation['version'];
            $affirmation['es_historico'] = (bool) $affirmation['es_historico'];
            $affirmation['oficial_cliente'] = (bool) $affirmation['oficial_cliente'];
        }
        unset($affirmation);

        return $affirmations;
    }

    public function complementarySources(array $affirmationIds): array
    {
        $affirmationIds = array_values(array_unique(array_filter(
            array_map('intval', $affirmationIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($affirmationIds === []) {
            return [];
        }

        $placeholders = [];
        $parameters = [];
        foreach ($affirmationIds as $index => $id) {
            $placeholder = 'affirmation_' . $index;
            $placeholders[] = ':' . $placeholder;
            $parameters[$placeholder] = $id;
        }

        $sql = 'SELECT af.afirmacion_id, f.id AS fuente_id, f.url_o_documento,
                       f.autor, f.seccion, f.origen_independiente, f.oficial_cliente,
                       f.fecha_consulta, f.fecha_dato, f.texto_fuente
                FROM afirmacion_fuente af
                INNER JOIN fuente f ON f.id = af.fuente_id
                WHERE af.afirmacion_id IN (' . implode(', ', $placeholders) . ')
                ORDER BY af.afirmacion_id, f.id';
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        $sources = $statement->fetchAll();

        foreach ($sources as &$source) {
            $source['afirmacion_id'] = (int) $source['afirmacion_id'];
            $source['fuente_id'] = (int) $source['fuente_id'];
            $source['oficial_cliente'] = (bool) $source['oficial_cliente'];
        }
        unset($source);

        return $sources;
    }

    private function splitValues(?string $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        return array_values(array_unique(array_filter(explode('|||', $value), static fn (string $item): bool => $item !== '')));
    }
}