<?php

namespace Tests\Integration;

use DomainException;
use MealPlan;
use Member;

class MealPlanTest extends DatabaseTestCase
{
    private MealPlan $plans;

    protected function setUp(): void
    {
        parent::setUp();
        $this->plans = new MealPlan();
    }

    private function plan(string $name = 'Plan A', string $status = 'active'): int
    {
        return $this->plans->create(['name' => $name, 'description' => '', 'notes' => '', 'status' => $status]);
    }

    private function meal(int $day, string $name, string $time = ''): array
    {
        return [
            'day_of_week' => $day, 'meal_name' => $name, 'foods' => 'Avena y fruta',
            'portions' => '1 taza', 'meal_time' => $time, 'notes' => '',
        ];
    }

    private function member(string $email): int
    {
        return (int) (new Member())->create(['name' => 'N', 'email' => $email, 'registration_date' => '2025-01-01']);
    }

    public function testWeekGroupsAndOrdersByTime(): void
    {
        $p = $this->plan();
        $this->plans->addMeal($p, $this->meal(1, 'Cena', '20:00'));
        $this->plans->addMeal($p, $this->meal(1, 'Desayuno', '07:30'));
        $this->plans->addMeal($p, $this->meal(7, 'Almuerzo', '13:00'));
        $week = $this->plans->week($p);
        $this->assertSame(['Desayuno', 'Cena'], array_column($week[1], 'meal_name'));
        $this->assertCount(1, $week[7]);
        $this->assertSame([], $week[4]);
    }

    public function testArchivedPlanCannotBeEdited(): void
    {
        $this->expectException(DomainException::class);
        $this->plans->addMeal($this->plan('Vieja', 'archived'), $this->meal(1, 'X'));
    }

    public function testAssignClosesPreviousPlanKeepingHistory(): void
    {
        $a = $this->plan('Plan A');
        $b = $this->plan('Plan B');
        $this->plans->addMeal($a, $this->meal(1, 'Desayuno'));
        $this->plans->addMeal($b, $this->meal(2, 'Desayuno'));
        $m = $this->member('n1@t.test');
        $this->plans->assign($a, $m, '2025-03-01');
        $this->plans->assign($b, $m, '2025-04-01');
        $first = $this->plans->assignments($a)[0];
        $this->assertSame('finished', $first['status']);
        $this->assertSame('2025-04-01', $first['end_date']);
        $this->assertSame('active', $this->plans->assignments($b)[0]['status']);
    }

    public function testAssignRequiresMealsAndActiveMember(): void
    {
        $p = $this->plan('Vacio');
        $this->expectException(DomainException::class);
        $this->plans->assign($p, $this->member('n2@t.test'), '2025-03-01');
    }
}
