<?php

namespace Tests\Integration;

use Access;
use DomainException;
use Member;

class AccessTest extends DatabaseTestCase
{
    private Access $access;

    protected function setUp(): void
    {
        parent::setUp();
        $this->access = new Access();
    }

    private function member(string $email, string $status = 'active'): int
    {
        $id = (int) (new Member())->create(['name' => 'Acc ' . $email, 'email' => $email, 'registration_date' => '2025-01-01']);
        $this->db->prepare('UPDATE members SET status = :s WHERE id = :id')->execute(['s' => $status, 'id' => $id]);
        return $id;
    }

    private function pay(int $memberId, string $daysAgo): void
    {
        $type = (int) $this->db->query("SELECT id FROM membership_types WHERE name = 'Mensual'")->fetchColumn();
        $this->db->prepare(
            "INSERT INTO payments (member_id, membership_type_id, amount, payment_date)
             VALUES (:m, :t, 50, CURRENT_DATE - CAST(:d AS INTEGER))"
        )->execute(['m' => $memberId, 't' => $type, 'd' => $daysAgo]);
    }

    public function testNoPaymentsDenied(): void
    {
        $r = $this->access->checkIn($this->member('a1@t.test'), null);
        $this->assertSame('denied', $r['result']);
        $this->assertStringContainsString('Sin pagos', $r['reason']);
    }

    public function testExpiredMembershipDenied(): void
    {
        $m = $this->member('a2@t.test');
        $this->pay($m, '60');
        $r = $this->access->checkIn($m, null);
        $this->assertSame('denied', $r['result']);
        $this->assertStringContainsString('vencida', $r['reason']);
    }

    public function testSuspendedMemberDeniedEvenWithValidPayment(): void
    {
        $m = $this->member('a3@t.test', 'suspended');
        $this->pay($m, '1');
        $this->assertSame('denied', $this->access->checkIn($m, null)['result']);
    }

    public function testEntryExitFlowAndDuplicateProtection(): void
    {
        $m = $this->member('a4@t.test');
        $this->pay($m, '5');
        $this->assertSame('allowed', $this->access->checkIn($m, null)['result']);
        $dup = $this->access->checkIn($m, null);
        $this->assertSame('denied', $dup['result']);
        $this->assertStringContainsString('abierto', $dup['reason']);
        $this->assertContains($m, array_map('intval', array_column($this->access->inside(), 'member_id')));
        $this->access->checkOut($m);
        $this->assertNotContains($m, array_map('intval', array_column($this->access->inside(), 'member_id')));
        $this->assertSame('allowed', $this->access->checkIn($m, null)['result']);
    }

    public function testExitWithoutOpenEntryRejected(): void
    {
        $m = $this->member('a5@t.test');
        $this->expectException(DomainException::class);
        $this->access->checkOut($m);
    }

    public function testUnknownMemberRejected(): void
    {
        $this->expectException(DomainException::class);
        $this->access->checkIn(99999999, null);
    }

    public function testHistoryFilterAndSearch(): void
    {
        $m = $this->member('hist@t.test');
        $this->access->checkIn($m, null);
        $denied = $this->access->history(['result' => 'denied', 'q' => 'hist@t.test']);
        $this->assertCount(1, $denied);
        $this->assertSame([], $this->access->history(['result' => 'allowed', 'q' => 'hist@t.test']));
        $this->assertNotEmpty($this->access->findMembers('hist@t'));
    }

    public function testDatabaseAllowsOnlyOneOpenEntry(): void
    {
        $m = $this->member('a6@t.test');
        $ins = $this->db->prepare("INSERT INTO access_logs (member_id, result) VALUES (:m, 'allowed')");
        $ins->execute(['m' => $m]);
        $this->expectException(\PDOException::class);
        $ins->execute(['m' => $m]);
    }
}
