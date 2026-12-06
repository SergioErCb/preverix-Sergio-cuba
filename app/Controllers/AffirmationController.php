<?php
declare(strict_types=1);

final class AffirmationController
{
    public function __construct(
        private AffirmationManagementRepository $repository,
        private EvidenceDetailRepository $detailRepository,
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

        $mode = $this->readString($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['mode'] ?? null) : ($_GET['mode'] ?? 'new'));
        if (!in_array($mode, ['new', 'correct'], true)) {
            http_response_code(400);
            $mode = 'new';
            $error = 'Modo de formulario no válido.';
        } else {
            $error = null;
        }

        $errors = [];
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $old = [];
        $current = null;
        $assertionId = null;

        try {
            $records = $this->repository->selectableRecords();
            $sources = $this->repository->sourceOptions();
            $evidenceStates = $this->repository->evidenceStates();
            $validityStates = $this->repository->validityStates();

            if ($mode === 'correct') {
                $assertionId = $this->readPositiveInt(
                    $_SERVER['REQUEST_METHOD'] === 'POST'
                        ? ($_POST['assertion_id'] ?? $_GET['assertion_id'] ?? null)
                        : ($_GET['assertion_id'] ?? null)
                );
                if ($assertionId === null || ($current = $this->repository->findCurrent($assertionId)) === null) {
                    http_response_code(404);
                    $error = 'La afirmación actual no existe o ya fue corregida. Abre P3 y selecciona su versión vigente.';
                }
            }

            if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === null) {
                $old = $this->readPost();
                $csrfToken = $_POST['csrf_token'] ?? null;
                if (!is_string($csrfToken) || !Csrf::isValid($csrfToken)) {
                    http_response_code(403);
                    $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
                } elseif ($this->readString($_POST['mode'] ?? null) !== $mode) {
                    http_response_code(400);
                    $errors[] = 'El modo del formulario no coincide con la página solicitada.';
                } else {
                    $errors = $this->validate($mode, $old, $records, $sources, $current);
                    if ($mode === 'correct'
                        && $this->readPositiveInt($old['expected_version'] ?? null) !== (int) ($current['version'] ?? 0)) {
                        $errors[] = 'La afirmación cambió desde que abriste el formulario. Recarga P3 antes de corregir.';
                        http_response_code(409);
                    }
                    if ($errors === []) {
                        try {
                            if ($mode === 'new') {
                                $recordType = $old['record_type'];
                                $recordId = (int) $old['record_id'];
                                $assertionId = $this->repository->registerNew(
                                    $recordType,
                                    $recordId,
                                    $old['atributo'],
                                    $old['valor'],
                                    $old['texto_literal'],
                                    (int) $old['fuente_id'],
                                    $old['estado_evidencia'],
                                    $old['vigencia']
                                );
                                $flashMessage = 'Afirmación registrada correctamente.';
                            } else {
                                $result = $this->repository->correctCurrent(
                                    (int) $assertionId,
                                    (int) $old['expected_version'],
                                    $old['valor'],
                                    $old['texto_literal'],
                                    (int) $old['fuente_id'],
                                    $old['estado_evidencia'],
                                    $old['vigencia']
                                );
                                $recordType = $result['record_type'];
                                $recordId = $result['record_id'];
                                $flashMessage = 'Corrección guardada como nueva versión. El valor anterior permanece en el historial.';
                            }

                            $_SESSION['flash'] = $flashMessage;
                            header(
                                'Location: ' . $this->basePath() . '/?page=p3&record_type=' . rawurlencode($recordType) . '&record_id=' . rawurlencode((string) $recordId),
                                true,
                                303
                            );
                            return;
                        } catch (DomainException $exception) {
                            $errors[] = $exception->getMessage();
                            $message = $exception->getMessage();
                            http_response_code(str_contains($message, 'corrigió') || str_contains($message, 'guardó primero') ? 409 : 422);
                        } catch (Throwable $exception) {
                            error_log('PREVERIX P4 guardar: ' . $exception->getMessage());
                            http_response_code(500);
                            $errors[] = 'No se pudo guardar la afirmación. No se modificó el historial.';
                        }
                    } else {
                        http_response_code(422);
                    }
                }
            }
        } catch (Throwable $exception) {
            error_log('PREVERIX P4 lectura: ' . $exception->getMessage());
            http_response_code(500);
            $records = [];
            $sources = [];
            $evidenceStates = [];
            $validityStates = [];
            $error = 'No se pudieron cargar registros o fuentes desde MySQL.';
        }

        if ($mode === 'correct' && $current !== null && $old === []) {
            $old = [
                'valor' => $current['valor'],
                'texto_literal' => $current['texto_literal'],
                'fuente_id' => (string) $current['fuente_id'],
                'estado_evidencia' => $current['estado_evidencia'],
                'vigencia' => $current['vigencia'],
            ];
        }

        $selectedRecordType = $mode === 'correct' && $current !== null
            ? $current['sujeto_tipo']
            : ($old['record_type'] ?? $this->readString($_GET['record_type'] ?? null));
        $selectedRecordId = $mode === 'correct' && $current !== null
            ? (int) $current['sujeto_id']
            : ($this->readPositiveInt($old['record_id'] ?? ($_GET['record_id'] ?? null)) ?? 0);
        $selectedRecord = null;
        if (in_array($selectedRecordType, ['cargo', 'persona'], true) && $selectedRecordId > 0) {
            $selectedRecord = $this->detailRepository->findRecord($selectedRecordType, $selectedRecordId);
        }

        $csrfToken = Csrf::token();
        $basePath = rtrim($this->applicationBasePath, '/');
        $currentPage = 'p4';
        require dirname(__DIR__) . '/views/p4/afirmacion.php';
    }

    private function readPost(): array
    {
        $fields = ['record_type', 'record_id', 'record_selection', 'expected_version', 'atributo', 'valor', 'texto_literal', 'fuente_id', 'estado_evidencia', 'vigencia'];
        $values = [];
        foreach ($fields as $field) {
            $values[$field] = $this->readString($_POST[$field] ?? null);
        }

        if ($values['record_selection'] !== '') {
            if (preg_match('/^(cargo|persona):([1-9][0-9]*)$/D', $values['record_selection'], $matches)) {
                $values['record_type'] = $matches[1];
                $values['record_id'] = $matches[2];
            } else {
                $values['record_type'] = '';
                $values['record_id'] = '';
            }
        }

        return $values;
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

    private function validate(string $mode, array $data, array $records, array $sources, ?array $current): array
    {
        $errors = [];

        if ($mode === 'new') {
            if (!in_array($data['record_type'], ['cargo', 'persona'], true)) {
                $errors[] = 'Selecciona un cargo o una persona.';
            }
            $recordId = $this->readPositiveInt($data['record_id']);
            if ($recordId === null || !$this->hasRecord($records, $data['record_type'], $recordId)) {
                $errors[] = 'El cargo o persona seleccionado no existe.';
            }
            if ($data['atributo'] === '') {
                $errors[] = 'El atributo es obligatorio.';
            } elseif ($this->length($data['atributo']) > 128) {
                $errors[] = 'El atributo supera 128 caracteres.';
            }
        } elseif ($current === null) {
            $errors[] = 'No hay una versión actual disponible para corregir.';
        }

        foreach (['valor' => 'El valor', 'texto_literal' => 'El texto literal'] as $field => $label) {
            if ($data[$field] === '') {
                $errors[] = $label . ' es obligatorio.';
            } elseif ($this->length($data[$field]) > 20000) {
                $errors[] = $label . ' supera 20 000 caracteres.';
            }
        }

        $sourceId = $this->readPositiveInt($data['fuente_id']);
        if ($sourceId === null) {
            $errors[] = 'La fuente es obligatoria.';
        } elseif (!$this->hasSource($sources, $sourceId)) {
            $errors[] = 'Selecciona una fuente registrada en MySQL.';
        }
        if (!in_array($data['estado_evidencia'], $this->repository->evidenceStates(), true)) {
            $errors[] = 'Selecciona uno de los siete estados de evidencia permitidos.';
        }
        if (!in_array($data['vigencia'], $this->repository->validityStates(), true)) {
            $errors[] = 'Selecciona uno de los tres estados de vigencia permitidos.';
        }

        return array_values(array_unique($errors));
    }

    private function hasRecord(array $records, string $type, int $id): bool
    {
        foreach ($records as $record) {
            if ($record['record_type'] === $type && (int) $record['id'] === $id) {
                return true;
            }
        }

        return false;
    }

    private function hasSource(array $sources, int $id): bool
    {
        foreach ($sources as $source) {
            if ((int) $source['id'] === $id) {
                return true;
            }
        }

        return false;
    }

    private function length(string $value): int
    {
        preg_match_all('/./us', $value, $characters);

        return count($characters[0]);
    }

    private function basePath(): string
    {
        return rtrim($this->applicationBasePath, '/');
    }
}