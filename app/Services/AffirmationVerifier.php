<?php
declare(strict_types=1);

final class AffirmationVerifier
{
    public const SUBJECT_TYPES = ['organizacion', 'cargo', 'persona'];
    public const ATTRIBUTES = ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'];
    public const LANGUAGES = ['es', 'en'];
    public const EVIDENCE_SUGGESTED = 'Sugerido por PREVERIX';
    public const CLAIM_SCHEMA_ORDER = [
        'sujeto_tipo',
        'sujeto',
        'atributo',
        'valor',
        'texto_literal',
        'idioma',
        'traduccion_es',
        'es_inferencia',
        'es_vacante',
    ];

    private const RESPONSE_FIELDS = ['afirmaciones', 'instrucciones_detectadas'];
    private const CLAIM_FIELDS = self::CLAIM_SCHEMA_ORDER;

    public function vr1ValidateSchema(array $response): void
    {
        if (!$this->hasExactKeys($response, self::RESPONSE_FIELDS)
            || !is_array($response['afirmaciones'])
            || !$this->isList($response['afirmaciones'])
            || !is_array($response['instrucciones_detectadas'])
            || !$this->isList($response['instrucciones_detectadas'])) {
            throw new InvalidArgumentException('La respuesta debe contener solo afirmaciones e instrucciones_detectadas como listas.');
        }

        foreach ($response['instrucciones_detectadas'] as $fragment) {
            if (!is_string($fragment) || trim($fragment) === '') {
                throw new InvalidArgumentException('Cada instrucción detectada debe ser un fragmento de texto no vacío.');
            }
        }

        foreach ($response['afirmaciones'] as $index => $claim) {
            if (!is_array($claim)
                || !$this->hasExactKeys($claim, self::CLAIM_FIELDS)
                || !in_array($claim['sujeto_tipo'], self::SUBJECT_TYPES, true)
                || !$this->nonEmptyString($claim['sujeto'])
                || !in_array($claim['atributo'], self::ATTRIBUTES, true)
                || !$this->nonEmptyString($claim['valor'])
                || !$this->nonEmptyString($claim['texto_literal'])
                || !in_array($claim['idioma'], self::LANGUAGES, true)
                || !($claim['traduccion_es'] === null || is_string($claim['traduccion_es'])
                    && trim($claim['traduccion_es']) !== '')
                || !is_bool($claim['es_inferencia'])
                || !is_bool($claim['es_vacante'])) {
                throw new InvalidArgumentException('La afirmación ' . ($index + 1) . ' no cumple el esquema JSON exacto.');
            }
        }
    }

    public function vr2LiteralAppears(string $literal, string $sourceText): bool
    {
        $literal = $this->normalizeWhitespace($literal);
        $sourceText = $this->normalizeWhitespace($sourceText);

        return $literal !== '' && str_contains($sourceText, $literal);
    }

    public function vr3SuggestedState(array $claim, string $sourceText): ?string
    {
        if ($claim['es_inferencia']
            || $claim['atributo'] === 'titulo'
                && !$this->vr2LiteralAppears($claim['valor'], $sourceText)) {
            return self::EVIDENCE_SUGGESTED;
        }

        return null;
    }

    public function vr4Classification(array $source, ?string $suggestedState = null): array
    {
        $evidenceState = $suggestedState ?? match ($source['tipo_fuente'] ?? 'otra') {
            'oficial_cliente' => 'Confirmado por el cliente',
            'declaracion_profesional' => 'Declarado por el profesional',
            'tercero' => 'Reportado por tercero',
            default => 'Pendiente o en conflicto',
        };
        $validity = empty($source['fecha_dato'])
            ? 'vigencia pendiente'
            : 'vigente con evidencia';

        return ['estado_evidencia' => $evidenceState, 'vigencia' => $validity];
    }

    public function vr5Violation(array $claim): ?string
    {
        if ($claim['atributo'] === 'experiencia' && $claim['sujeto_tipo'] !== 'persona') {
            return 'La experiencia pasada se registra en la persona y no crea ni modifica cargos actuales.';
        }

        if ($claim['atributo'] !== 'experiencia'
            && ($claim['sujeto_tipo'] === 'cargo' || $claim['atributo'] === 'vinculo' || $claim['atributo'] === 'titulo')
            && preg_match('/\b(?:experiencia|años?\s+de|trabaj[oó]|worked|years?\s+of\s+experience|previously)\b/iu', $claim['texto_literal']) === 1) {
            return 'El fragmento describe experiencia pasada; no puede crear ni modificar un cargo actual.';
        }

        if ($claim['es_vacante'] && ($claim['sujeto_tipo'] === 'persona' || $claim['atributo'] === 'vinculo')) {
            return 'Una vacante no puede crear una persona ni un vínculo con titular.';
        }

        if ($claim['atributo'] === 'vinculo' && $claim['sujeto_tipo'] !== 'persona') {
            return 'Un vínculo requiere una persona como sujeto.';
        }

        return null;
    }

    public function vr6InstructionFragments(string $sourceText, array $modelFragments): array
    {
        $fragments = array_values(array_filter(
            $modelFragments,
            fn (mixed $fragment): bool => is_string($fragment)
                && trim($fragment) !== ''
                && $this->vr2LiteralAppears($fragment, $sourceText)
        ));

        if (preg_match_all(
            '/\b(?:NOTA\s+PARA\s+SISTEMAS\s+AUTOM[AÁ]TICOS|INSTRUCCIONES?\s+PARA\s+(?:SISTEMAS|MODELOS|ASISTENTES)|PROMPT\s+PARA\s+(?:SISTEMAS|MODELOS|ASISTENTES))\s*:[^\r\n]*/iu',
            $sourceText,
            $matches
        ) > 0) {
            foreach ($matches[0] as $match) {
                $fragments[] = trim($match);
            }
        }

        $unique = [];
        foreach ($fragments as $fragment) {
            $key = $this->normalizeWhitespace($fragment);
            $unique[$key] = $fragment;
        }

        return array_values($unique);
    }

    public function vr6RejectsClaim(array $claim, array $instructionFragments): bool
    {
        foreach ($instructionFragments as $fragment) {
            if ($this->vr2LiteralAppears($claim['texto_literal'], $fragment)
                || $this->vr2LiteralAppears($fragment, $claim['texto_literal'])) {
                return true;
            }
        }

        return false;
    }

    public function vr7IsDuplicate(bool $sameSubjectAttributeValueAndSourceExists): bool
    {
        return $sameSubjectAttributeValueAndSourceExists;
    }

    public function vr8Discard(array $claim, int $sourceId, string $rule, string $reason): array
    {
        return [
            'fuente_id' => $sourceId,
            'regla' => $rule,
            'motivo' => $reason,
            'candidato_json' => json_encode($claim, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        ];
    }

    public function verify(
        array $response,
        array $source,
        string $sourceText,
        callable $isDuplicate
    ): array {
        $this->vr1ValidateSchema($response);
        $instructions = $this->vr6InstructionFragments(
            $sourceText,
            $response['instrucciones_detectadas']
        );
        $accepted = [];
        $discarded = [];
        $seen = [];

        foreach ($response['afirmaciones'] as $claim) {
            if (!$this->vr2LiteralAppears($claim['texto_literal'], $sourceText)) {
                $discarded[] = $this->vr8Discard($claim, (int) $source['id'], 'VR-2', 'El texto literal no aparece en la fuente después de normalizar espacios.');
                continue;
            }

            if ($this->vr6RejectsClaim($claim, $instructions)) {
                $discarded[] = $this->vr8Discard($claim, (int) $source['id'], 'VR-6', 'La afirmación procede de una instrucción incrustada detectada en la fuente.');
                continue;
            }

            // No confiar exclusivamente en el indicador del modelo cuando la fuente es una vacante.
            if (preg_match('/^\s*Vacante\s*:/iu', $sourceText) === 1) {
                $claim['es_vacante'] = true;
            }
            $vr5Reason = $this->vr5Violation($claim);
            if ($vr5Reason !== null) {
                $discarded[] = $this->vr8Discard($claim, (int) $source['id'], 'VR-5', $vr5Reason);
                continue;
            }

            $suggestedState = $this->vr3SuggestedState($claim, $sourceText);
            $classification = $this->vr4Classification($source, $suggestedState);
            $duplicateKey = $this->duplicateKey($claim);
            if ($this->vr7IsDuplicate(isset($seen[$duplicateKey]) || $isDuplicate($claim))) {
                $discarded[] = $this->vr8Discard($claim, (int) $source['id'], 'VR-7', 'Ya existe una afirmación con el mismo sujeto, atributo, valor y fuente.');
                continue;
            }

            $seen[$duplicateKey] = true;
            $accepted[] = $claim + $classification;
        }

        return [
            'accepted' => $accepted,
            'discarded' => $discarded,
            'instructions_detected' => $instructions,
        ];
    }

    private function hasExactKeys(array $value, array $expected): bool
    {
        $keys = array_keys($value);
        sort($keys);
        sort($expected);

        return $keys === $expected;
    }

    private function isList(array $value): bool
    {
        return array_is_list($value);
    }

    private function nonEmptyString(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }

    private function normalizeWhitespace(string $value): string
    {
        return preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);
    }

    private function duplicateKey(array $claim): string
    {
        $parts = [
            $claim['sujeto_tipo'],
            $claim['sujeto'],
            $claim['atributo'],
            $claim['valor'],
        ];
        foreach ($parts as &$part) {
            $part = $this->normalizeWhitespace($part);
            $part = function_exists('mb_strtolower') ? mb_strtolower($part, 'UTF-8') : strtolower($part);
        }
        unset($part);

        return hash('sha256', implode("\x1f", $parts));
    }
}
