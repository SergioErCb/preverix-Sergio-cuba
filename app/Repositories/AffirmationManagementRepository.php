<?php
declare(strict_types=1);

final class AffirmationManagementRepository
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

    public function selectableRecords(): array
    {
        return (new EvidenceDetailRepository($this->pdo))->selectableRecords();
    }

    public function sourceOptions(): array
    {
        $sources = $this->pdo->query(
            'SELECT id, url_o_documento, autor, seccion, oficial_cliente, fecha_consulta, fecha_dato
             FROM fuente
             ORDER BY oficial_cliente DESC, id'
        )->fetchAll();

        foreach ($sources as &$source) {
            $source['id'] = (int) $source['id'];
            $source['oficial_cliente'] = (bool) $source['oficial_cliente'];
            $source['is_demo'] = str_starts_with($source['url_o_documento'], 'DEMO-');
        }
        unset($source);

        return $sources;
    }

    public function evidenceStates(): array
    {
        return self::EVIDENCE_STATES;
    }

    public function validityStates(): array
    {
        return self::VALIDITY_STATES;
    }

    public function findCurrent(int $assertionId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.id, a.fuente_id, a.clave_logica, a.sujeto_tipo, a.sujeto_id,
                    a.atributo, a.valor, a.texto_literal, a.estado_evidencia,
                    a.vigencia, a.version, a.es_historico
             FROM afirmacion a
             WHERE a.id = :id AND a.es_historico = 0'
        );
        $statement->execute(['id' => $assertionId]);
        $assertion = $statement->fetch();

        if ($assertion === false) {
            return null;
        }

        foreach (['id', 'fuente_id', 'sujeto_id', 'version'] as $field) {
            $assertion[$field] = (int) $assertion[$field];
        }
        $assertion['es_historico'] = (bool) $assertion['es_historico'];

        return $assertion;
    }

    public function registerNew(
        string $recordType,
        int $recordId,
        string $attribute,
        string $value,
        string $literal,
        int $sourceId,
        string $evidenceState,
        string $validity
    ): int {
        $this->pdo->beginTransaction();

        try {
            $subject = $this->lockSubject($recordType, $recordId);
            $source = $this->lockSource($sourceId);
            $this->assertSourceMatchesSubject($subject, $source);

            $logicalKey = 'p4-' . $recordType . '-' . $recordId . '-' . bin2hex(random_bytes(16));
            $statement = $this->pdo->prepare(
                'INSERT INTO afirmacion
                    (fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id,
                     atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico)
                 VALUES
                    (:fuente_id, NULL, :clave_logica, :sujeto_tipo, :sujeto_id,
                     :atributo, :valor, :texto_literal, :estado_evidencia, :vigencia, 1, 0)'
            );
            $statement->execute([
                'fuente_id' => $sourceId,
                'clave_logica' => $logicalKey,
                'sujeto_tipo' => $recordType,
                'sujeto_id' => $recordId,
                'atributo' => $attribute,
                'valor' => $value,
                'texto_literal' => $literal,
                'estado_evidencia' => $evidenceState,
                'vigencia' => $validity,
            ]);
            $newId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            return $newId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function correctCurrent(
        int $assertionId,
        int $expectedVersion,
        string $value,
        string $literal,
        int $sourceId,
        string $evidenceState,
        string $validity
    ): array {
        $this->pdo->beginTransaction();

        try {
            $currentStatement = $this->pdo->prepare(
                'SELECT id, fuente_id, clave_logica, sujeto_tipo, sujeto_id,
                        atributo, valor, version, es_historico
                 FROM afirmacion
                 WHERE id = :id AND es_historico = 0
                 FOR UPDATE'
            );
            $currentStatement->execute(['id' => $assertionId]);
            $current = $currentStatement->fetch();

            if ($current === false || (int) $current['version'] !== $expectedVersion) {
                throw new DomainException('La afirmación cambió desde que abriste el formulario. Recarga P3 antes de corregir.');
            }

            $subject = $this->lockSubject($current['sujeto_tipo'], (int) $current['sujeto_id']);
            $source = $this->lockSource($sourceId);
            $this->assertSourceMatchesSubject($subject, $source);

            $archive = $this->pdo->prepare(
                'UPDATE afirmacion
                 SET es_historico = 1
                 WHERE id = :id AND es_historico = 0 AND version = :version'
            );
            $archive->execute(['id' => $assertionId, 'version' => $expectedVersion]);
            if ($archive->rowCount() !== 1) {
                throw new DomainException('Otra corrección se guardó primero. Recarga P3 para continuar.');
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO afirmacion
                    (fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id,
                     atributo, valor, texto_literal, estado_evidencia, vigencia, version, es_historico)
                 VALUES
                    (:fuente_id, :version_previa_id, :clave_logica, :sujeto_tipo, :sujeto_id,
                     :atributo, :valor, :texto_literal, :estado_evidencia, :vigencia, :version, 0)'
            );
            $insert->execute([
                'fuente_id' => $sourceId,
                'version_previa_id' => $assertionId,
                'clave_logica' => $current['clave_logica'],
                'sujeto_tipo' => $current['sujeto_tipo'],
                'sujeto_id' => (int) $current['sujeto_id'],
                'atributo' => $current['atributo'],
                'valor' => $value,
                'texto_literal' => $literal,
                'estado_evidencia' => $evidenceState,
                'vigencia' => $validity,
                'version' => $expectedVersion + 1,
            ]);
            $newId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();

            return [
                'id' => $newId,
                'record_type' => $current['sujeto_tipo'],
                'record_id' => (int) $current['sujeto_id'],
                'previous_value' => $current['valor'],
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function lockSubject(string $recordType, int $recordId): array
    {
        if ($recordType === 'cargo') {
            $statement = $this->pdo->prepare(
                "SELECT id, CASE WHEN BINARY titulo_original LIKE BINARY 'DEMO-%' THEN 1 ELSE 0 END AS simulated
                 FROM cargo WHERE id = :id FOR UPDATE"
            );
        } elseif ($recordType === 'persona') {
            $statement = $this->pdo->prepare(
                "SELECT id, CASE WHEN simulada = 1 OR BINARY identificador LIKE BINARY 'DEMO-%' THEN 1 ELSE 0 END AS simulated
                 FROM persona WHERE id = :id FOR UPDATE"
            );
        } else {
            throw new DomainException('El tipo de registro seleccionado no está permitido.');
        }

        $statement->execute(['id' => $recordId]);
        $subject = $statement->fetch();
        if ($subject === false) {
            throw new DomainException('El cargo o persona seleccionado ya no existe.');
        }
        $subject['simulated'] = (bool) $subject['simulated'];

        return $subject;
    }

    private function lockSource(int $sourceId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, url_o_documento, oficial_cliente
             FROM fuente WHERE id = :id FOR UPDATE'
        );
        $statement->execute(['id' => $sourceId]);
        $source = $statement->fetch();
        if ($source === false) {
            throw new DomainException('Selecciona una fuente registrada.');
        }

        $source['oficial_cliente'] = (bool) $source['oficial_cliente'];
        $source['is_demo'] = str_starts_with($source['url_o_documento'], 'DEMO-');

        return $source;
    }

    private function assertSourceMatchesSubject(array $subject, array $source): void
    {
        if ($subject['simulated'] && ($source['oficial_cliente'] || !$source['is_demo'])) {
            throw new DomainException('Un registro Simulado debe usar una fuente DEMO, nunca una fuente oficial real.');
        }
        if (!$subject['simulated'] && (!$source['oficial_cliente'] || $source['is_demo'])) {
            throw new DomainException('Un registro real requiere una fuente oficial verificada.');
        }
    }
}