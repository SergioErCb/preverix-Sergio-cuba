<?php
declare(strict_types=1);

final class DirectoryController
{
    public function __construct(
        private DirectoryRepository $repository,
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

        try {
            $options = $this->repository->filterOptions();
            $filters = $this->readFilters($options);
            $records = $this->repository->directory($filters);
            $counts = $this->repository->counts();
            $officialClient = $this->repository->officialClientEvidence();
            $organizationAssertions = $this->repository->organizationAssertions();
            $error = null;
        } catch (Throwable $exception) {
            error_log('PREVERIX P2: ' . $exception->getMessage());
            http_response_code(500);
            $options = [
                'families' => [],
                'levels' => [],
                'evidence_states' => [],
                'validity_states' => [],
            ];
            $filters = ['search' => '', 'family' => '', 'level' => '', 'evidence' => '', 'validity' => ''];
            $records = [];
            $counts = ['cargo' => 0, 'persona' => 0];
            $officialClient = null;
            $organizationAssertions = [];
            $error = 'No se pudo consultar el directorio desde MySQL. Verifica la conexión local.';
        }

        $resultCount = count($records);
        $filtersActive = count(array_filter($filters, static fn (string $value): bool => $value !== '')) > 0;
        $basePath = rtrim($this->applicationBasePath, '/');
        require dirname(__DIR__) . '/views/p2/directorio.php';
    }

    private function readFilters(array $options): array
    {
        $search = $_GET['search'] ?? '';
        $search = is_string($search) ? trim($search) : '';
        preg_match_all('/./us', $search, $characters);
        if (count($characters[0]) > 120) {
            $search = implode('', array_slice($characters[0], 0, 120));
        }

        return [
            'search' => $search,
            'family' => $this->allowedValue($_GET['family'] ?? null, $options['families']),
            'level' => $this->allowedValue($_GET['level'] ?? null, $options['levels']),
            'evidence' => $this->allowedValue($_GET['evidence'] ?? null, $options['evidence_states']),
            'validity' => $this->allowedValue($_GET['validity'] ?? null, $options['validity_states']),
        ];
    }

    private function allowedValue(mixed $value, array $allowed): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : '';
    }
}