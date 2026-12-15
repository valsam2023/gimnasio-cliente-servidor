<?php

namespace Tests\Integration;

use DomainException;
use Locker;
use Member;

class LockerTest extends DatabaseTestCase
{
    private Locker $lockers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lockers = new Locker();
    }

    private function locker(string $code, string $status = 'available'): int
    {
        return $this->lockers->create(['code' => $code, 'zone' => 'Vestuario A', 'status' => $status, 'notes' => '']);
    }

    private function member(string $email, string $status = 'active'): int
    {
        $id = (int) (new Member())->create(['name' => 'M ' . $email, 'email' => $email, 'registration_date' => '2025-01-01']);
        $this->db->prepare('UPDATE members SET status = :s WHERE id = :id')->execute(['s' => $status, 'id' => $id]);
        return $id;
    }

    public function testAssignAndReleaseKeepsHistory(): void
    {
        $l = $this->locker('T-1');
        $m = $this->member('a@t.test');
        $this->lockers->assign($l, $m);
        $this->assertSame('occupied', $this->lockers->getById($l)['status']);
        $this->lockers->release($l);
        $this->assertSame('available', $this->lockers->getById($l)['status']);
        $hist = $this->lockers->history($l);
        $this->assertCount(1, $hist);
        $this->assertNotNull($hist[0]['released_at']);
    }

    public function testCannotAssignOccupiedLocker(): void
    {
        $l = $this->locker('T-2');
        $this->lockers->assign($l, $this->member('b@t.test'));
        $this->expectException(DomainException::class);
        $this->lockers->assign($l, $this->member('c@t.test'));
    }

    public function testCannotAssignMaintenanceLocker(): void
    {
        $l = $this->locker('T-3', 'maintenance');
        $this->expectException(DomainException::class);
        $this->lockers->assign($l, $this->member('d@t.test'));
    }

    public function testMemberCanHaveOnlyOneActiveLocker(): void
    {
        $m = $this->member('e@t.test');
        $this->lockers->assign($this->locker('T-4'), $m);
        $this->expectException(DomainException::class);
        $this->lockers->assign($this->locker('T-5'), $m);
    }

    public function testInactiveMemberRejected(): void
    {
        $this->expectException(DomainException::class);
        $this->lockers->assign($this->locker('T-6'), $this->member('f@t.test', 'suspended'));
    }

    public function testCannotChangeStatusWhileOccupied(): void
    {
        $l = $this->locker('T-7');
        $this->lockers->assign($l, $this->member('g@t.test'));
        $this->expectException(DomainException::class);
        $this->lockers->update($l, ['code' => 'T-7', 'zone' => 'X', 'status' => 'maintenance', 'notes' => '']);
    }

    public function testDatabaseEnforcesSingleActiveAssignment(): void
    {
        $l = $this->locker('T-8');
        $m1 = $this->member('h@t.test');
        $m2 = $this->member('i@t.test');
        $ins = $this->db->prepare('INSERT INTO locker_assignments (locker_id, member_id) VALUES (:l, :m)');
        $ins->execute(['l' => $l, 'm' => $m1]);
        $this->db->exec('SAVEPOINT x');
        $this->expectException(\PDOException::class);
        $ins->execute(['l' => $l, 'm' => $m2]);
    }

    public function testCodeUniqueIgnoringCase(): void
    {
        $this->locker('ABC-1');
        $this->assertTrue($this->lockers->codeExists('abc-1'));
    }
}
