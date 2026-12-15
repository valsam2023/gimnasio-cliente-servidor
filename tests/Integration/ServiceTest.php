<?php

namespace Tests\Integration;

use Service;

class ServiceTest extends DatabaseTestCase
{
    private function sample(array $over = []): array
    {
        return $over + [
            'name' => 'Evaluación inicial', 'description' => 'Medidas', 'category' => 'Evaluación física',
            'price' => '25.50', 'duration_minutes' => '45', 'modality' => 'presencial', 'active' => '1',
        ];
    }

    public function testCreateReadUpdate(): void
    {
        $s = new Service();
        $id = $s->create($this->sample());
        $row = $s->getById($id);
        $this->assertSame('Evaluación inicial', $row['name']);
        $this->assertSame('25.50', $row['price']);
        $s->update($id, $this->sample(['price' => '30', 'name' => 'Evaluación inicial v2']));
        $this->assertSame('30.00', $s->getById($id)['price']);
    }

    public function testInactiveServicesAreNotAvailable(): void
    {
        $s = new Service();
        $id = $s->create($this->sample(['name' => 'Servicio oculto']));
        $this->assertContains($id, array_map('intval', array_column($s->listAvailable(), 'id')));
        $s->setActive($id, false);
        $this->assertNotContains($id, array_map('intval', array_column($s->listAvailable(), 'id')));
        $s->setActive($id, true);
        $this->assertContains($id, array_map('intval', array_column($s->listAvailable(), 'id')));
    }

    public function testFiltersAndUniqueName(): void
    {
        $s = new Service();
        $s->create($this->sample(['name' => 'Yoga restaurativo', 'category' => 'Bienestar']));
        $this->assertCount(1, $s->search(['q' => 'yoga restau']));
        $this->assertSame([], $s->search(['q' => 'yoga restau', 'category' => 'Asesoría']));
        $this->assertTrue($s->nameExists('YOGA RESTAURATIVO'));
        $this->assertFalse($s->nameExists('Otro nombre'));
    }

    public function testDatabaseRejectsNegativePrice(): void
    {
        $this->expectException(\PDOException::class);
        (new Service())->create($this->sample(['name' => 'Negativo', 'price' => '-1']));
    }
}
