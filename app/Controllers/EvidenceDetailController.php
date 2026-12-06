<?php
declare(strict_types=1);

final class EvidenceDetailController
{
    public function __construct(
        private EvidenceDetailRepository $repository,
        private string $applicationBasePath
    ) {
    }

    public function handle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            echo 'Método no permitido.';
            return;
        }

        $error = null;
        $recordType = null;
        $recordId = null;
        $record = null;
        $affirmations = [];
        $sourcesByAffirmation = [];
        $selectionKey = '';
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        try {
            $selectableRecords = $this->repository->selectableRecords();
            [$recordType, $recordId, $selectionKey, $selectionError] = $this->parseSelection();

            if ($selectionError !== null) {
                $error = $selectionError;
                http_response_code(400);
            } elseif ($recordType !== null && $recordId !== null) {
                $record = $this->repository->findRecord($recordType, $recordId);
                if ($record === null) {
                    http_response_code(404);
                    $error = 'No se encontró el registro solicitado. Selecciona un cargo o persona existente.';
                } else {
                    $affirmations = $this->repository->affirmations($recordType, $recordId);
                    $sources = $this->repository->complementarySources(array_column($affirmations, 'id'));
                    foreach ($sources as $source) {
                        $sourcesByAffirmation[$source['afirmacion_id']][] = $source;
                    }
                }
            }
        } catch (Throwable $exception) {
            error_log('PREVERIX P3: ' . $exception->getMessage());
            http_response_code(500);
            $selectableRecords = [];
            $error = 'No se pudo consultar el detalle desde MySQL. Verifica la conexión local.';
        }

        $basePath = rtrim($this->applicationBasePath, '/');
        $currentPage = 'p3';
        require dirname(__DIR__) . '/views/p3/detalle.php';
    }

    private function parseSelection(): array
    {
        $selection = $_GET['record'] ?? null;
        $typeParameter = $_GET['record_type'] ?? null;
        $idParameter = $_GET['record_id'] ?? null;

        if ($selection !== null) {
            if (!is_string($selection)
                || !preg_match('/^(cargo|persona):([1-9][0-9]*)$/D', $selection, $matches)) {
                return [null, null, '', 'Selección inválida. Elige un registro de la lista.'];
            }
            $typeParameter = $matches[1];
            $idParameter = $matches[2];
        } elseif ($typeParameter === null && $idParameter === null) {
            return [null, null, '', null];
        }

        if (!is_string($typeParameter)
            || !in_array($typeParameter, ['cargo', 'persona'], true)
            || !is_string($idParameter)) {
            return [null, null, '', 'Selección inválida. Elige un cargo o persona de la lista.'];
        }

        $recordId = filter_var($idParameter, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($recordId === false) {
            return [null, null, '', 'El identificador del registro no es válido.'];
        }

        $recordId = (int) $recordId;

        return [$typeParameter, $recordId, $typeParameter . ':' . $recordId, null];
    }
}