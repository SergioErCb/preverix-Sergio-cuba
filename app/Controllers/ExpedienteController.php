<?php
declare(strict_types=1);

final class ExpedienteController
{
    private const REQUIRED_FIELDS = [
        'pais' => 'País',
        'sector' => 'Sector',
        'oferta' => 'Oferta',
        'relacion_actual' => 'Relación actual',
        'areas_interes' => 'Áreas de interés',
        'ruta' => 'Ruta',
        'objetivo' => 'Objetivo',
        'idiomas' => 'Idiomas',
        'profundidad' => 'Profundidad',
        'modo' => 'Modo',
        'formato' => 'Formato',
    ];

    public function __construct(
        private ExpedienteRepository $repository,
        private string $applicationBasePath
    ) {
    }

    public function handle(): void
    {
        $errors = [];
        $old = [];
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->readPost();
            $csrfToken = $_POST['csrf_token'] ?? null;

            if (!is_string($csrfToken) || !Csrf::isValid($csrfToken)) {
                http_response_code(403);
                $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
            } else {
                $errors = $this->validate($old);

                if ($errors === []) {
                    try {
                        $this->repository->save((int) $old['organizacion_id'], $old);
                        $_SESSION['flash'] = 'Ficha de expediente guardada correctamente.';
                        header('Location: ' . $this->basePath() . '/', true, 303);
                        return;
                    } catch (DomainException $exception) {
                        $errors[] = $exception->getMessage();
                    } catch (Throwable $exception) {
                        error_log('PREVERIX P1: ' . $exception->getMessage());
                        http_response_code(500);
                        $errors[] = 'No se pudo guardar la ficha. Comprueba la conexión e inténtalo de nuevo.';
                    }
                } else {
                    http_response_code(422);
                }
            }
        }

        try {
            $organizations = $this->repository->organizations();
            $expediente = $this->repository->find();
        } catch (Throwable $exception) {
            error_log('PREVERIX P1 lectura: ' . $exception->getMessage());
            http_response_code(500);
            $organizations = [];
            $expediente = null;
            $errors[] = 'No se pudo leer la ficha desde MySQL. Verifica la configuración local de XAMPP.';
        }

        if ($old !== []) {
            $expediente = array_merge($expediente ?? [], $old);
        }

        $csrfToken = Csrf::token();
        $basePath = $this->basePath();
        require dirname(__DIR__) . '/views/p1/expediente.php';
    }

    private function readPost(): array
    {
        $fields = array_keys(self::REQUIRED_FIELDS);
        $fields[] = 'organizacion_id';
        $values = [];

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';
            $values[$field] = is_string($value) ? trim($value) : '';
        }

        return $values;
    }

    private function validate(array $data): array
    {
        $errors = [];
        $organizationId = filter_var($data['organizacion_id'], FILTER_VALIDATE_INT);

        if ($organizationId === false || $organizationId < 1) {
            $errors[] = 'Selecciona un cliente válido.';
        }

        if ($data['organizacion_id'] === '') {
            $errors[] = 'El cliente es obligatorio.';
        }

        foreach (self::REQUIRED_FIELDS as $field => $label) {
            if ($data[$field] === '') {
                $errors[] = $label . ' es obligatorio.';
            }
        }

        $limits = [
            'pais' => 100,
            'sector' => 255,
            'oferta' => 255,
            'relacion_actual' => 255,
            'ruta' => 64,
            'idiomas' => 128,
            'profundidad' => 64,
            'modo' => 64,
            'formato' => 64,
        ];

        foreach ($limits as $field => $limit) {
            if ($this->characterLength($data[$field]) > $limit) {
                $errors[] = self::REQUIRED_FIELDS[$field] . ' supera el máximo de ' . $limit . ' caracteres.';
            }
        }

        return array_values(array_unique($errors));
    }

    private function characterLength(string $value): int
    {
        preg_match_all('/./us', $value, $matches);

        return count($matches[0]);
    }

    private function basePath(): string
    {
        return rtrim($this->applicationBasePath, '/');
    }
}