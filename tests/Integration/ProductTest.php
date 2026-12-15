<?php

namespace Tests\Integration;

use DomainException;
use Product;

class ProductTest extends DatabaseTestCase
{
    private Product $products;

    protected function setUp(): void
    {
        parent::setUp();
        $this->products = new Product();
    }

    private function product(string $sku, int $stock = 10, int $min = 3): int
    {
        return $this->products->create([
            'sku' => $sku, 'name' => 'Prod ' . $sku, 'description' => '', 'category' => 'Bebidas',
            'price' => '2.50', 'stock' => (string) $stock, 'min_stock' => (string) $min, 'active' => '1',
        ]);
    }

    public function testInitialStockCreatesMovement(): void
    {
        $id = $this->product('P-1', 10);
        $this->assertSame(10, (int) $this->products->getById($id)['stock']);
        $mv = $this->products->movements($id);
        $this->assertCount(1, $mv);
        $this->assertSame([0, 10], [(int) $mv[0]['stock_before'], (int) $mv[0]['stock_after']]);
    }

    public function testInAndOutKeepBeforeAfter(): void
    {
        $id = $this->product('P-2', 5);
        $this->products->move($id, 'in', 7, 'Compra', null);
        $this->products->move($id, 'out', 4, null, null);
        $this->assertSame(8, (int) $this->products->getById($id)['stock']);
        $last = $this->products->movements($id)[0];
        $this->assertSame([12, 8, -4], [(int) $last['stock_before'], (int) $last['stock_after'], (int) $last['delta']]);
    }

    public function testNegativeStockRejectedAndNothingChanges(): void
    {
        $id = $this->product('P-3', 2);
        try {
            $this->products->move($id, 'out', 5, null, null);
            $this->fail('Debió rechazar salida mayor a las existencias');
        } catch (DomainException $e) {
            $this->assertStringContainsString('insuficientes', $e->getMessage());
        }
        $this->assertSame(2, (int) $this->products->getById($id)['stock']);
        $this->assertCount(1, $this->products->movements($id));
    }

    public function testInvalidQuantitiesRejected(): void
    {
        $id = $this->product('P-4');
        foreach ([['in', 0], ['in', -3], ['out', -1]] as [$type, $qty]) {
            try {
                $this->products->move($id, $type, $qty, null, null);
                $this->fail("Debió rechazar {$type} {$qty}");
            } catch (DomainException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function testAdjustRequiresReasonAndAllowsNegative(): void
    {
        $id = $this->product('P-5', 10);
        try {
            $this->products->move($id, 'adjust', -2, '', null);
            $this->fail('Ajuste sin motivo');
        } catch (DomainException $e) {
            $this->assertStringContainsString('motivo', $e->getMessage());
        }
        $this->products->move($id, 'adjust', -2, 'Conteo físico', null);
        $this->assertSame(8, (int) $this->products->getById($id)['stock']);
    }

    public function testLowStockAndFilters(): void
    {
        $id = $this->product('LOW-1', 2, 5);
        $this->assertContains($id, array_map('intval', array_column($this->products->search(['low' => '1']), 'id')));
        $this->assertGreaterThanOrEqual(1, $this->products->lowStockCount());
        $this->assertCount(1, $this->products->search(['q' => 'low-1']));
    }

    public function testSkuUniqueIgnoringCase(): void
    {
        $this->product('SKU-X');
        $this->assertTrue($this->products->skuExists('sku-x'));
    }

    public function testMovementsAreImmutable(): void
    {
        $id = $this->product('P-6');
        $this->expectException(\PDOException::class);
        $this->db->prepare('DELETE FROM inventory_movements WHERE product_id = :p')->execute(['p' => $id]);
    }
}
