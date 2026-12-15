<?php

namespace Tests\Integration;

use DomainException;
use Exercise;
use Member;
use Routine;

class RoutineTest extends DatabaseTestCase
{
    private Routine $routines;
    private Exercise $exercises;

    protected function setUp(): void
    {
        parent::setUp();
        $this->routines = new Routine();
        $this->exercises = new Exercise();
    }

    private function exercise(string $name, bool $active = true): int
    {
        return $this->exercises->create([
            'name' => 'Test ' . $name, 'description' => '', 'muscle_group' => 'Pecho',
            'level' => 'beginner', 'active' => $active ? '1' : '',
        ]);
    }

    private function routine(string $name = 'Fuerza A'): int
    {
        return $this->routines->create([
            'name' => 'Test ' . $name, 'description' => '', 'level' => 'beginner', 'instructor_id' => '', 'status' => 'active',
        ]);
    }

    private function row(int $exerciseId, int $day = 1): array
    {
        return [
            'exercise_id' => $exerciseId, 'day_of_week' => $day, 'sets' => 3, 'reps' => 10,
            'rest_seconds' => 60, 'duration_seconds' => '',
        ];
    }

    private function member(string $email): int
    {
        return (int) (new Member())->create(['name' => 'M', 'email' => $email, 'registration_date' => '2025-01-01']);
    }

    public function testPlanGroupsExercisesByDayInOrder(): void
    {
        $r = $this->routine();
        $a = $this->exercise('Press banca');
        $b = $this->exercise('Fondos');
        $this->routines->addExercise($r, $this->row($a, 1));
        $this->routines->addExercise($r, $this->row($b, 1));
        $this->routines->addExercise($r, $this->row($b, 3));
        $plan = $this->routines->plan($r);
        $this->assertCount(2, $plan[1]);
        $this->assertSame('Test Press banca', $plan[1][0]['name']);
        $this->assertCount(1, $plan[3]);
        $this->assertSame([], $plan[2]);
    }

    public function testInactiveExerciseRejected(): void
    {
        $this->expectException(DomainException::class);
        $this->routines->addExercise($this->routine(), $this->row($this->exercise('Oculto', false)));
    }

    public function testAssignRequiresExercisesAndActiveMember(): void
    {
        $r = $this->routine();
        $m = $this->member('r1@t.test');
        try {
            $this->routines->assign($r, $m, '2025-02-01');
            $this->fail('Debió rechazar rutina vacía');
        } catch (DomainException $e) {
            $this->assertStringContainsString('ejercicios', $e->getMessage());
        }
        $this->routines->addExercise($r, $this->row($this->exercise('Sentadilla')));
        $id = $this->routines->assign($r, $m, '2025-02-01');
        $this->assertGreaterThan(0, $id);
        $this->expectException(DomainException::class); // duplicada activa
        $this->routines->assign($r, $m, '2025-02-02');
    }

    public function testFinishAllowsReassign(): void
    {
        $r = $this->routine('Fuerza B');
        $m = $this->member('r2@t.test');
        $this->routines->addExercise($r, $this->row($this->exercise('Remo')));
        $id = $this->routines->assign($r, $m, '2025-02-01');
        $this->routines->finishAssignment($id);
        $this->assertGreaterThan(0, $this->routines->assign($r, $m, date('Y-m-d')));
    }

    public function testDatabaseRejectsInvalidDay(): void
    {
        $this->expectException(\PDOException::class);
        $this->db->prepare(
            'INSERT INTO routine_exercises (routine_id, exercise_id, day_of_week, sets, reps) VALUES (:r, :e, 9, 3, 10)'
        )->execute(['r' => $this->routine('X'), 'e' => $this->exercise('Y')]);
    }
}
