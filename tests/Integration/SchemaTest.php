<?php

namespace Tests\Integration;

use Member;
use User;

class SchemaTest extends DatabaseTestCase
{
    public function testExpectedTablesExist(): void
    {
        $tables = $this->db->query(
            "SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'"
        )->fetchAll(\PDO::FETCH_COLUMN);
        foreach (['members', 'classes', 'membership_types', 'payments', 'users', 'instructors'] as $t) {
            $this->assertContains($t, $tables, "Falta la tabla {$t}");
        }
    }

    public function testMemberCrud(): void
    {
        $m = new Member();
        $id = (int) $m->create([
            'name' => 'Test', 'email' => 'test@example.com', 'phone' => null, 'registration_date' => '2025-01-01',
        ]);
        $this->assertTrue($m->emailExists('test@example.com'));
        $this->assertFalse($m->emailExists('test@example.com', $id));
        $this->assertSame('Test', $m->getById($id)['name']);
    }

    public function testInstructorModelWorks(): void
    {
        $i = new \Instructor();
        $id = $i->create(['name' => 'Ana', 'email' => 'ana@example.com', 'hire_date' => '2025-01-01']);
        $this->assertSame('Ana', $i->getById((int) $id)['name']);
    }

    public function testUserPasswordIsHashed(): void
    {
        $u = new User();
        $u->create('tester', 'una-clave-larga-123', 'reception');
        $row = $u->findByUsername('tester');
        $this->assertNotSame('una-clave-larga-123', $row['password_hash']);
        $this->assertTrue(password_verify('una-clave-larga-123', $row['password_hash']));
    }
}
