<?php
declare(strict_types=1);

final class ExtractorRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function sourceOptions(): array
    {
        return $this->pdo->query(
            'SELECT id, codigo_demo, url_o_documento, autor, tipo_fuente,
                    fecha_consulta, fecha_dato, texto_fuente
             FROM fuente
             ORDER BY CASE WHEN codigo_demo IS NULL THEN 1 ELSE 0 END, codigo_demo, id'
        )->fetchAll();
    }

    public function registerSource(string $reference, string $type, ?string $date, string $text): int
    {
        $demo = str_starts_with($reference, 'DEMO-');
        $statement = $this->pdo->prepare(
            'INSERT INTO fuente (organizacion_id, url_o_documento, oficial_cliente, tipo_fuente,
                                 codigo_demo, fecha_consulta, fecha_dato, texto_fuente)
             SELECT organizacion_id, :reference, :official, :type, :demo, CURRENT_DATE(), :date, :text
             FROM expediente WHERE id = 1'
        );
        $statement->execute([
            'reference' => $reference, 'official' => (!$demo && $type === 'oficial_cliente') ? 1 : 0,
            'type' => $type, 'demo' => $demo ? $reference : null, 'date' => $date, 'text' => $text,
        ]);
        if ($statement->rowCount() !== 1) {
            throw new DomainException('No existe un expediente asociado a la fuente.');
        }
        return (int) $this->pdo->lastInsertId();
    }

    public function findSource(int $sourceId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, organizacion_id, codigo_demo, url_o_documento, autor, seccion,
                    tipo_fuente, oficial_cliente, fecha_consulta, fecha_dato, texto_fuente
             FROM fuente
             WHERE id = :id'
        );
        $statement->execute(['id' => $sourceId]);
        $source = $statement->fetch();

        return $source === false ? null : $source;
    }

    public function createRun(int $sourceId, string $promptVersion): int
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO extraccion_ejecucion
                (fuente_id, prompt_version, estado)
             VALUES (:fuente_id, :prompt_version, 'procesando')"
        );
        $statement->execute([
            'fuente_id' => $sourceId,
            'prompt_version' => $promptVersion,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function saveSourceTextIfMissing(int $sourceId, string $sourceText): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE fuente SET texto_fuente = :texto
             WHERE id = :id AND (texto_fuente IS NULL OR TRIM(texto_fuente) = \'\')'
        );
        $statement->execute(['texto' => $sourceText, 'id' => $sourceId]);
    }

    public function isDuplicate(array $claim, array $source): bool
    {
        $subjectId = $this->findSubjectId($claim, $source);
        if ($subjectId === null) {
            return false;
        }

        $fingerprint = hash('sha256', implode("\x1f", [
            (string) $source['id'],
            $claim['sujeto_tipo'],
            (string) $subjectId,
            $claim['atributo'],
            $this->normalize($claim['valor']),
        ]));
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM afirmacion
             WHERE huella_extractor = :huella_extractor
                OR (huella_extractor IS NULL
                    AND fuente_id = :fuente_id
                    AND sujeto_tipo = :sujeto_tipo
                    AND sujeto_id = :sujeto_id
                    AND atributo = :atributo
                    AND BINARY valor = BINARY :valor)'
        );
        $statement->execute([
            'huella_extractor' => $fingerprint,
            'fuente_id' => (int) $source['id'],
            'sujeto_tipo' => $claim['sujeto_tipo'],
            'sujeto_id' => $subjectId,
            'atributo' => $claim['atributo'],
            'valor' => $claim['valor'],
        ]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function saveDiscard(int $runId, array $discard): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO afirmacion_descarte
                (ejecucion_id, fuente_id, regla, motivo, candidato_json)
             VALUES (:ejecucion_id, :fuente_id, :regla, :motivo, :candidato_json)'
        );
        $statement->execute([
            'ejecucion_id' => $runId,
            'fuente_id' => $discard['fuente_id'],
            'regla' => $discard['regla'],
            'motivo' => $discard['motivo'],
            'candidato_json' => $discard['candidato_json'],
        ]);
    }

    public function persistAccepted(
        array $claim,
        array $source,
        string $evidenceState,
        string $validity
    ): ?int {
        $subjectId = $this->ensureSubject($claim, $source);
        $organizationId = (int) $source['organizacion_id'];

        if ($claim['atributo'] === 'vinculo' && $evidenceState !== AffirmationVerifier::EVIDENCE_SUGGESTED) {
            $cargo = $this->ensureCargo($claim['valor'], $claim, $source, $organizationId);
            $link = $this->pdo->prepare(
                'SELECT id FROM vinculo
                 WHERE persona_id = :persona_id
                   AND organizacion_id = :organizacion_id
                   AND cargo_id = :cargo_id
                 LIMIT 1'
            );
            $link->execute([
                'persona_id' => $subjectId,
                'organizacion_id' => $organizationId,
                'cargo_id' => $cargo['id'],
            ]);
            if ($link->fetchColumn() === false) {
                $insertLink = $this->pdo->prepare(
                    'INSERT INTO vinculo (persona_id, organizacion_id, cargo_id)
                     VALUES (:persona_id, :organizacion_id, :cargo_id)'
                );
                $insertLink->execute([
                    'persona_id' => $subjectId,
                    'organizacion_id' => $organizationId,
                    'cargo_id' => $cargo['id'],
                ]);
            }
        } elseif ($claim['sujeto_tipo'] === 'cargo') {
            $cargoTitle = $claim['atributo'] === 'titulo' ? $claim['valor'] : $claim['sujeto'];
            $cargo = $this->ensureCargo($cargoTitle, $claim, $source, $organizationId);
            if ($evidenceState !== AffirmationVerifier::EVIDENCE_SUGGESTED) {
                $this->applyCargoAttribute($cargo, $claim, $source, $organizationId);
            }
        }

        if ($claim['sujeto_tipo'] === 'cargo' && $claim['es_vacante']) {
            $this->assertCargoHasNoTitular((int) $cargo['id']);
        }

        $fingerprint = hash('sha256', implode("\x1f", [
            (string) $source['id'],
            $claim['sujeto_tipo'],
            (string) $subjectId,
            $claim['atributo'],
            $this->normalize($claim['valor']),
        ]));
        $logicalKey = 'ia-' . bin2hex(random_bytes(16));
        $insert = $this->pdo->prepare(
            'INSERT INTO afirmacion
                (fuente_id, version_previa_id, clave_logica, sujeto_tipo, sujeto_id,
                 atributo, valor, texto_literal, estado_evidencia, vigencia,
                 version, es_historico, huella_extractor)
             VALUES
                (:fuente_id, NULL, :clave_logica, :sujeto_tipo, :sujeto_id,
                 :atributo, :valor, :texto_literal, :estado_evidencia, :vigencia,
                 1, 0, :huella_extractor)'
        );
        $insert->execute([
            'fuente_id' => (int) $source['id'],
            'clave_logica' => $logicalKey,
            'sujeto_tipo' => $claim['sujeto_tipo'],
            'sujeto_id' => $subjectId,
            'atributo' => $claim['atributo'],
            'valor' => $claim['valor'],
            'texto_literal' => $claim['texto_literal'],
            'estado_evidencia' => $evidenceState,
            'vigencia' => $validity,
            'huella_extractor' => $fingerprint,
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $meta = $this->pdo->prepare(
            'INSERT INTO afirmacion_extraccion_meta (afirmacion_id, idioma, traduccion_es, es_inferencia, es_vacante)
             VALUES (:id, :idioma, :traduccion, :inferencia, :vacante)'
        );
        $meta->execute(['id' => $id, 'idioma' => $claim['idioma'], 'traduccion' => $claim['traduccion_es'],
            'inferencia' => (int) $claim['es_inferencia'], 'vacante' => (int) $claim['es_vacante']]);
        return $id;
    }

    public function recordInvalidResponse(int $runId, int $sourceId, string $raw): array
    {
        $discard = [
            'fuente_id' => $sourceId,
            'regla' => 'VR-1',
            'motivo' => 'La respuesta incumplió el esquema JSON exacto (VR-1); no se persistieron sus candidatos.',
            'candidato_json' => $raw,
        ];
        $this->saveDiscard($runId, $discard);

        return $discard;
    }

    public function previousExtraction(int $sourceId, string $hash): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT id, proveedor, respuesta_json FROM extraccion_ejecucion
             WHERE fuente_id = :source AND entrada_hash = :hash AND estado = 'completada'
               AND respuesta_json IS NOT NULL AND repeticion_de IS NULL
             ORDER BY id DESC LIMIT 1"
        );
        $statement->execute(['source' => $sourceId, 'hash' => $hash]);
        $row = $statement->fetch();
        if ($row === false) { return null; }
        return ['response' => json_decode($row['respuesta_json'], true, 512, JSON_THROW_ON_ERROR),
            'provider' => $row['proveedor'], 'attempts' => 0, 'invalid_responses' => [], 'replay_of' => (int) $row['id']];
    }

    public function vacancyHasTitular(array $claim, array $source): bool
    {
        if ($claim['sujeto_tipo'] !== 'cargo' || !$claim['es_vacante']) { return false; }
        $id = $this->findSubjectId($claim, $source);
        if ($id === null) { return false; }
        $query = $this->pdo->prepare('SELECT COUNT(*) FROM vinculo WHERE cargo_id = :id
            AND (fecha_fin IS NULL OR fecha_fin >= CURRENT_DATE())
            AND (fecha_inicio IS NULL OR fecha_inicio <= CURRENT_DATE())');
        $query->execute(['id' => $id]);
        return (int) $query->fetchColumn() > 0;
    }

    public function completeRun(
        int $runId,
        string $provider,
        int $attempts,
        int $proposed,
        int $accepted,
        int $discarded,
        array $instructions,
        string $entryHash,
        array $response,
        ?int $replayOf
    ): void {
        $statement = $this->pdo->prepare(
            "UPDATE extraccion_ejecucion
             SET estado = 'completada', proveedor = :proveedor, intentos = :intentos,
                 afirmaciones_propuestas = :propuestas, afirmaciones_aceptadas = :aceptadas,
                 afirmaciones_descartadas = :descartadas, instrucciones_detectadas = :instrucciones,
                 entrada_hash = :hash, respuesta_json = :response, repeticion_de = :replay
             WHERE id = :id AND estado = 'procesando'"
        );
        $statement->execute([
            'proveedor' => $provider,
            'intentos' => $attempts,
            'propuestas' => $proposed,
            'aceptadas' => $accepted,
            'descartadas' => $discarded,
            'instrucciones' => json_encode($instructions, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'hash' => $entryHash, 'response' => json_encode($response, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'replay' => $replayOf,
            'id' => $runId,
        ]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('No se pudo cerrar el registro de extracción.');
        }
    }

    public function failRun(int $runId, string $message, int $attempts = 0, string $provider = 'ninguno'): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE extraccion_ejecucion
             SET estado = 'fallida', proveedor = :proveedor, intentos = :intentos,
                 error_resumen = :error
             WHERE id = :id AND estado = 'procesando'"
        );
        $statement->execute([
            'proveedor' => $provider,
            'intentos' => $attempts,
            'error' => $message,
            'id' => $runId,
        ]);
    }

    private function ensureSubject(array $claim, array $source): int
    {
        $existing = $this->findSubjectId($claim, $source);
        if ($existing !== null) {
            return $existing;
        }

        if ($claim['sujeto_tipo'] === 'organizacion') {
            throw new DomainException('No existe una organización asociada al expediente.');
        }

        if ($claim['sujeto_tipo'] === 'persona') {
            $simulated = $this->isDemoSource($source) || $source['tipo_fuente'] !== 'oficial_cliente';
            $identifier = $simulated
                ? 'DEMO-PER-' . strtoupper(substr(hash('sha256', $source['id'] . "\x1f" . $this->normalize($claim['sujeto'])), 0, 20))
                : 'PREVERIX-PER-' . strtoupper(substr(hash('sha256', $source['id'] . "\x1f" . $this->normalize($claim['sujeto'])), 0, 20));
            $statement = $this->pdo->prepare(
                'INSERT INTO persona (identificador, nombre, simulada, fuente_oficial_id)
                 VALUES (:identificador, :nombre, :simulada, :fuente_oficial_id)'
            );
            $statement->execute([
                'identificador' => $identifier,
                'nombre' => $claim['sujeto'],
                'simulada' => $simulated ? 1 : 0,
                'fuente_oficial_id' => $simulated ? null : (int) $source['id'],
            ]);

            return (int) $this->pdo->lastInsertId();
        }

        if ($claim['sujeto_tipo'] === 'cargo') {
            $title = $claim['atributo'] === 'titulo' ? $claim['valor'] : $claim['sujeto'];

            return (int) $this->ensureCargo($title, $claim, $source, (int) $source['organizacion_id'])['id'];
        }

        throw new DomainException('El tipo de sujeto no se puede persistir.');
    }

    private function findSubjectId(array $claim, array $source): ?int
    {
        if ($claim['sujeto_tipo'] === 'organizacion') {
            $statement = $this->pdo->prepare('SELECT id FROM organizacion WHERE id = :id');
            $statement->execute(['id' => $source['organizacion_id']]);
            $id = $statement->fetchColumn();

            return $id === false ? null : (int) $id;
        }

        if ($claim['sujeto_tipo'] === 'persona') {
            $statement = $this->pdo->prepare(
                'SELECT id FROM persona WHERE nombre = :nombre AND simulada = :simulada ORDER BY id LIMIT 1'
            );
            $statement->execute(['nombre' => $claim['sujeto'], 'simulada' => (int) ($this->isDemoSource($source) || $source['tipo_fuente'] !== 'oficial_cliente')]);
            $id = $statement->fetchColumn();

            return $id === false ? null : (int) $id;
        }

        if ($claim['sujeto_tipo'] === 'cargo') {
            $title = $claim['atributo'] === 'titulo' ? $claim['valor'] : $claim['sujeto'];
            $cargo = $this->findCargo($title, (int) $source['organizacion_id'], $this->isDemoSource($source));

            return $cargo === null ? null : (int) $cargo['id'];
        }

        return null;
    }

    private function ensureCargo(string $title, array $claim, array $source, int $organizationId): array
    {
        $cargo = $this->findCargo($title, $organizationId, $this->isDemoSource($source));
        if ($cargo !== null) {
            return $cargo;
        }

        $simulated = $this->isDemoSource($source);
        $code = $simulated
            ? 'DEMO-CARGO-' . strtoupper(substr(hash('sha256', $source['id'] . "\x1f" . $this->normalize($title)), 0, 16))
            : null;
        $storedTitle = $code === null ? $title : $code . ' | ' . $title;
        $statement = $this->pdo->prepare(
            'INSERT INTO cargo
                (organizacion_id, sede_id, titulo_original, idioma, traduccion, familia, nivel)
             VALUES
                (:organizacion_id, NULL, :titulo_original, :idioma, :traduccion, NULL, NULL)'
        );
        $statement->execute([
            'organizacion_id' => $organizationId,
            'titulo_original' => $storedTitle,
            'idioma' => $claim['idioma'],
            'traduccion' => $claim['traduccion_es'],
        ]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'titulo_original' => $storedTitle,
            'idioma' => $claim['idioma'],
            'traduccion' => $claim['traduccion_es'],
            'familia' => null,
            'nivel' => null,
            'sede_id' => null,
        ];
    }

    private function findCargo(string $title, int $organizationId, bool $simulated): ?array
    {
        $suffix = ' | ' . $title;
        $statement = $this->pdo->prepare(
            'SELECT id, titulo_original, idioma, traduccion, familia, nivel, sede_id
             FROM cargo
             WHERE organizacion_id = :organizacion_id
               AND (CASE WHEN titulo_original LIKE \'DEMO-%\' THEN 1 ELSE 0 END) = :simulated
               AND (titulo_original = :titulo_exact
                    OR RIGHT(titulo_original, CHAR_LENGTH(:titulo_suffix_length)) = :titulo_suffix)
             ORDER BY CASE WHEN titulo_original = :titulo_preferred THEN 0 ELSE 1 END, id
             LIMIT 1'
        );
        $statement->execute([
            'organizacion_id' => $organizationId,
            'simulated' => (int) $simulated,
            'titulo_exact' => $title,
            'titulo_suffix_length' => $suffix,
            'titulo_suffix' => $suffix,
            'titulo_preferred' => $title,
        ]);
        $cargo = $statement->fetch();

        return $cargo === false ? null : $cargo;
    }

    private function applyCargoAttribute(array $cargo, array $claim, array $source, int $organizationId): void
    {
        if ($claim['atributo'] === 'titulo') {
            if ($claim['traduccion_es'] !== null && ($cargo['traduccion'] ?? null) === null) {
                $statement = $this->pdo->prepare('UPDATE cargo SET traduccion = :traduccion WHERE id = :id');
                $statement->execute(['traduccion' => $claim['traduccion_es'], 'id' => $cargo['id']]);
            }
        } elseif ($claim['atributo'] === 'familia' || $claim['atributo'] === 'nivel') {
            $column = $claim['atributo'];
            $statement = $this->pdo->prepare("UPDATE cargo SET {$column} = :valor WHERE id = :id");
            $statement->execute(['valor' => $claim['valor'], 'id' => $cargo['id']]);
        } elseif ($claim['atributo'] === 'sede') {
            $site = $this->pdo->prepare(
                'SELECT id FROM sede WHERE organizacion_id = :organizacion_id AND nombre = :nombre LIMIT 1'
            );
            $site->execute(['organizacion_id' => $organizationId, 'nombre' => $claim['valor']]);
            $siteId = $site->fetchColumn();
            if ($siteId === false) {
                $insertSite = $this->pdo->prepare(
                    'INSERT INTO sede (organizacion_id, nombre) VALUES (:organizacion_id, :nombre)'
                );
                $insertSite->execute(['organizacion_id' => $organizationId, 'nombre' => $claim['valor']]);
                $siteId = $this->pdo->lastInsertId();
            }
            $updateCargo = $this->pdo->prepare('UPDATE cargo SET sede_id = :sede_id WHERE id = :id');
            $updateCargo->execute(['sede_id' => $siteId, 'id' => $cargo['id']]);
        }
    }

    private function assertCargoHasNoTitular(int $cargoId): void
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM vinculo WHERE cargo_id = :cargo_id
            AND (fecha_fin IS NULL OR fecha_fin >= CURRENT_DATE())
            AND (fecha_inicio IS NULL OR fecha_inicio <= CURRENT_DATE())');
        $statement->execute(['cargo_id' => $cargoId]);
        if ((int) $statement->fetchColumn() > 0) {
            throw new DomainException('Una vacante no puede asociarse a una persona titular.');
        }
    }

    private function isDemoSource(array $source): bool
    {
        return $this->demoCode($source) !== null;
    }

    private function demoCode(array $source): ?string
    {
        $code = $source['codigo_demo'] ?? $source['url_o_documento'] ?? '';

        return is_string($code) && str_starts_with($code, 'DEMO-') ? $code : null;
    }

    private function normalize(string $value): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

        return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    }
}
