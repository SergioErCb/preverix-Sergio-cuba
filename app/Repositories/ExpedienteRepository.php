<?php
declare(strict_types=1);

final class ExpedienteRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function organizations(): array
    {
        $statement = $this->pdo->query(
            'SELECT id, razon_social, pais FROM organizacion ORDER BY razon_social'
        );

        return $statement->fetchAll();
    }

    public function find(): ?array
    {
        $statement = $this->pdo->query(
            'SELECT e.id, e.organizacion_id, o.razon_social AS cliente, o.pais,
                    e.sector, e.oferta, e.relacion_actual, e.areas_interes,
                    e.ruta, e.objetivo, e.idiomas, e.profundidad, e.modo,
                    e.formato, e.fecha_rfq, e.constancia_rfq, e.rfq_validada
             FROM expediente e
             INNER JOIN organizacion o ON o.id = e.organizacion_id
             ORDER BY e.id
             LIMIT 1'
        );
        $record = $statement->fetch();

        return $record === false ? null : $record;
    }

    public function save(int $organizationId, array $data): void
    {
        $this->pdo->beginTransaction();

        try {
            $organization = $this->pdo->prepare(
                'SELECT id FROM organizacion WHERE id = :id FOR UPDATE'
            );
            $organization->execute(['id' => $organizationId]);

            if ($organization->fetchColumn() === false) {
                throw new DomainException('El cliente seleccionado ya no existe.');
            }

            $country = $this->pdo->prepare(
                'UPDATE organizacion SET pais = :pais WHERE id = :id'
            );
            $country->execute([
                'pais' => $data['pais'],
                'id' => $organizationId,
            ]);

            $existing = $this->pdo->query(
                'SELECT id FROM expediente ORDER BY id LIMIT 1 FOR UPDATE'
            )->fetchColumn();

            if ($existing === false) {
                $statement = $this->pdo->prepare(
                    'INSERT INTO expediente
                        (id, organizacion_id, sector, oferta, relacion_actual,
                         areas_interes, ruta, objetivo, idiomas, profundidad, modo, formato)
                     VALUES
                        (1, :organizacion_id, :sector, :oferta, :relacion_actual,
                         :areas_interes, :ruta, :objetivo, :idiomas, :profundidad, :modo, :formato)'
                );
            } else {
                $statement = $this->pdo->prepare(
                    'UPDATE expediente
                     SET organizacion_id = :organizacion_id,
                         sector = :sector,
                         oferta = :oferta,
                         relacion_actual = :relacion_actual,
                         areas_interes = :areas_interes,
                         ruta = :ruta,
                         objetivo = :objetivo,
                         idiomas = :idiomas,
                         profundidad = :profundidad,
                         modo = :modo,
                         formato = :formato
                     WHERE id = :id'
                );
                $data['id'] = $existing;
            }

            $parameters = [
                'organizacion_id' => $organizationId,
                'sector' => $data['sector'],
                'oferta' => $data['oferta'],
                'relacion_actual' => $data['relacion_actual'],
                'areas_interes' => $data['areas_interes'],
                'ruta' => $data['ruta'],
                'objetivo' => $data['objetivo'],
                'idiomas' => $data['idiomas'],
                'profundidad' => $data['profundidad'],
                'modo' => $data['modo'],
                'formato' => $data['formato'],
            ];

            if ($existing !== false) {
                $parameters['id'] = $existing;
            }

            $statement->execute($parameters);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }
}