<?php
declare(strict_types=1);

final class ExtractAffirmationsController
{
    public function __construct(
        private PDO $pdo,
        private ExtractorRepository $repository,
        private AffirmationVerifier $verifier,
        private GeminiExtractor $extractor,
        private string $applicationBasePath
    ) {
    }

    public function handle(): void
    {
        if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
            http_response_code(405);
            header('Allow: GET, POST');
            echo 'Método no permitido.';
            return;
        }

        $basePath = rtrim($this->applicationBasePath, '/');
        $currentPage = 'extract';
        $sources = [];
        $selectedSourceId = '';
        $sourceText = '';
        $error = null;
        $errors = [];
        $result = null;

        try {
            $sources = $this->repository->sourceOptions();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $selectedSourceId = $this->readPositiveInt($_POST['fuente_id'] ?? null) ?? '';
                $sourceText = $this->readString($_POST['texto_fuente'] ?? null);
                $csrfToken = $_POST['csrf_token'] ?? null;

                if (!is_string($csrfToken) || !Csrf::isValid($csrfToken)) {
                    http_response_code(403);
                    $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
                 } elseif (($_POST['accion'] ?? '') === 'registrar_fuente') {
                    $reference = $this->readString($_POST['referencia'] ?? null);
                    $type = $this->readString($_POST['tipo_fuente'] ?? null);
                    $date = $this->readString($_POST['fecha_dato'] ?? null);
                    $parsed = $date === '' ? null : DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                    if ($reference === '' || $this->length($reference) > 2048 ||
                        (str_starts_with($reference, 'DEMO-') && $this->length($reference) > 32) ||
                        !in_array($type, ['oficial_cliente','declaracion_profesional','tercero','otra'], true) ||
                        ($date !== '' && (!$parsed || $parsed->format('Y-m-d') !== $date)) ||
                        $sourceText === '' || $this->length($sourceText) > 20000) {
                        http_response_code(422);
                        $errors[] = 'Revisa referencia, tipo, fecha y texto de la fuente.';
                    } else {
                        $id = $this->repository->registerSource($reference, $type, $date ?: null, $sourceText);
                        header('Location: ' . $basePath . '/?page=extract&fuente_id=' . $id, true, 303);
                        return;
                    }
                } elseif ($selectedSourceId === '') {
                    http_response_code(422);
                    $errors[] = 'Selecciona una fuente registrada.';
                } elseif ($sourceText === '') {
                    http_response_code(422);
                    $errors[] = 'Pega el texto de la fuente seleccionada.';
                } elseif ($this->length($sourceText) > 20000) {
                    http_response_code(422);
                    $errors[] = 'El texto fuente supera 20 000 caracteres.';
                } else {
                    $source = $this->repository->findSource((int) $selectedSourceId);
                    if ($source === null) {
                        http_response_code(422);
                        $errors[] = 'La fuente seleccionada ya no existe.';
                    } elseif (!$this->sourceTextMatches($source['texto_fuente'], $sourceText)) {
                        http_response_code(422);
                        $errors[] = 'El texto pegado no coincide con el texto guardado para esta fuente.';
                    } else {
                        [$prompt, $version] = $this->studentPrompt();
                        $runId = $this->repository->createRun((int) $selectedSourceId, $version);
                        try {
                            $this->repository->saveSourceTextIfMissing((int) $selectedSourceId, $sourceText);
                            $this->executeExtraction($runId, $source, $sourceText, $prompt, $result, $errors);
                        } catch (Throwable $exception) {
                            $this->repository->failRun($runId, 'La ejecución no pudo comenzar.');
                            throw $exception;
                        }
                    }
                }
            } elseif (isset($_GET['fuente_id'])) {
                $selectedSourceId = $this->readPositiveInt($_GET['fuente_id'] ?? null) ?? '';
            }

            if ($selectedSourceId !== '' && $sourceText === '') {
                foreach ($sources as $source) {
                    if ((int) $source['id'] === (int) $selectedSourceId) {
                        $sourceText = (string) ($source['texto_fuente'] ?? '');
                        break;
                    }
                }
            }
        } catch (Throwable $exception) {
            error_log('PREVERIX extractor: ' . $exception->getMessage());
            if ($exception instanceof ExtractorConfigurationException) {
                http_response_code(422);
                $error = $exception->getMessage();
            } else {
                http_response_code(500);
                $error = 'No se pudo cargar el extractor. Comprueba la conexión y aplica la migración database/migrations/002_day4_ai_engine.sql.';
            }
        }

        $csrfToken = Csrf::token();
        require dirname(__DIR__) . '/views/extract/afirmaciones.php';
    }

    private function executeExtraction(
        int $runId,
        array $source,
        string $sourceText,
        string $studentPrompt,
        ?array &$result,
        array &$errors
    ): void {
        $entryHash = hash('sha256', $studentPrompt . "\x1f" . (preg_replace('/\s+/u', ' ', trim($sourceText)) ?? trim($sourceText)));
        try {
            $extraction = $this->repository->previousExtraction((int) $source['id'], $entryHash) ?? $this->extractor->extract(
                $sourceText,
                $studentPrompt,
                fn (array $response): mixed => $this->verifier->vr1ValidateSchema($response)
            );
        } catch (InvalidExtractionResponseException $exception) {
            $this->pdo->beginTransaction();
            try {
                $discarded = [];
                foreach ($exception->invalidResponses as $raw) {
                    $discarded[] = $this->repository->recordInvalidResponse($runId, (int) $source['id'], $raw);
                }
                $this->pdo->commit();
            } catch (Throwable $databaseException) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }
                $this->repository->failRun($runId, 'No se pudo registrar la respuesta JSON inválida.');
                throw $databaseException;
            }
            $this->repository->failRun($runId, $exception->getMessage(), $exception->attempts, $exception->provider);
            $result = [
                'proposed' => 'N/D',
                'accepted' => [],
                'discarded' => $discarded,
                'instructions_detected' => [],
                'attempts' => $exception->attempts,
                'provider' => $exception->provider,
            ];
            $errors[] = 'Gemini/Groq no devolvió el esquema esperado tras un reintento. Los registros VR-1 aparecen en descartes; puedes continuar manualmente en P4.';
        } catch (Throwable $exception) {
            $this->repository->failRun($runId, $this->safeErrorSummary($exception));
            $errors[] = $exception->getMessage() . ' Si persiste, registra la afirmación manualmente en P4.';
            return;
        }

        if ($result !== null) {
            return;
        }

        try {
            $response = $extraction['response'];
            $this->pdo->beginTransaction();
            $lock = $this->pdo->prepare('SELECT id FROM fuente WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $source['id']]);
            $verified = $this->verifier->verify(
                $response,
                $source,
                $sourceText,
                fn (array $claim): bool => $this->repository->isDuplicate($claim, $source)
            );

            $discarded = $verified['discarded'];
            foreach ($extraction['invalid_responses'] as $raw) {
                $this->repository->recordInvalidResponse($runId, (int) $source['id'], $raw);
            }
            foreach ($discarded as $discard) {
                $this->repository->saveDiscard($runId, $discard);
            }

            $accepted = [];
            foreach ($verified['accepted'] as $claim) {
                if ($this->repository->vacancyHasTitular($claim, $source)) {
                    $discard = $this->verifier->vr8Discard($claim, (int) $source['id'], 'VR-5', 'El cargo ya tiene un titular vigente. No se puede convertir en vacante sin evidencia adicional.');
                    $this->repository->saveDiscard($runId, $discard);
                    $discarded[] = $discard;
                    continue;
                }
                $id = $this->repository->persistAccepted(
                    $claim,
                    $source,
                    $claim['estado_evidencia'],
                    $claim['vigencia']
                );
                $accepted[] = $claim + ['id' => $id];
            }

            $this->repository->completeRun(
                $runId,
                $extraction['provider'],
                $extraction['attempts'],
                count($response['afirmaciones']),
                count($accepted),
                count($discarded),
                $verified['instructions_detected'], $entryHash, $response, $extraction['replay_of'] ?? null
            );
            $this->pdo->commit();
            $result = [
                'proposed' => count($response['afirmaciones']),
                'accepted' => $accepted,
                'discarded' => $discarded,
                'instructions_detected' => $verified['instructions_detected'],
                'attempts' => $extraction['attempts'],
                'provider' => $extraction['provider'],
                'replay_of' => $extraction['replay_of'] ?? null,
                'invalid_attempts' => count($extraction['invalid_responses']),
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->repository->failRun($runId, 'La transacción de persistencia del extractor falló.');
            error_log('PREVERIX extractor persistencia: ' . $exception->getMessage());
            $errors[] = 'No se pudo guardar la extracción. La transacción fue revertida; revisa el esquema y vuelve a intentarlo.';
        }
    }

    private function studentPrompt(): array
    {
        $version = getenv('EXTRACTOR_PROMPT_VERSION') ?: 'extractor_v1';
        if (!preg_match('/^extractor_v[1-9][0-9]*$/D', $version)) {
            throw new ExtractorConfigurationException('Versión de prompt no válida.');
        }
        $promptPath = dirname(__DIR__, 2) . '/prompts/' . $version . '.md';
        $prompt = is_file($promptPath) ? file_get_contents($promptPath) : false;
        if (!is_string($prompt)) {
            throw new ExtractorConfigurationException('No se pudo leer el archivo del prompt seleccionado.');
        }
        if (trim($prompt) === '' || str_contains($prompt, '[[REDACTAR_POR_EL_ESTUDIANTE]]')) {
            throw new ExtractorConfigurationException('El contenido del prompt seleccionado sigue pendiente de redacción por el estudiante.');
        }

        return [$prompt, $version];
    }

    private function sourceTextMatches(?string $storedText, string $submittedText): bool
    {
        if ($storedText === null || trim($storedText) === '') {
            return true;
        }

        $normalize = static fn (string $text): string => preg_replace('/\s+/u', ' ', trim($text)) ?? trim($text);

        return $normalize($storedText) === $normalize($submittedText);
    }

    private function safeErrorSummary(Throwable $exception): string
    {
        if ($exception instanceof ExtractorConfigurationException) {
            return $exception->getMessage();
        }
        if ($exception instanceof ExtractorProviderException) {
            return $exception->getMessage();
        }

        return 'No se pudo completar la solicitud de extracción.';
    }

    private function readString(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    private function readPositiveInt(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $parsed = filter_var((string) $value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $parsed === false ? null : (int) $parsed;
    }

    private function length(string $value): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($value, 'UTF-8');
        }
        preg_match_all('/./us', $value, $characters);

        return count($characters[0]);
    }
}
