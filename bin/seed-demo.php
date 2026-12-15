<?php

/**
 * Datos DEMO sintéticos (personas ficticias, dominio demo.roble.test).
 * Idempotente: cada entidad se identifica por su clave natural y los datos dependientes
 * solo se generan cuando la entidad padre se crea en esta ejecución. No borra ni modifica datos existentes.
 * Solo corre con APP_ENV=demo.
 */

require dirname(__DIR__) . '/bootstrap.php';
Env::load();

if (Env::get('APP_ENV') !== 'demo') {
    fwrite(STDERR, "Rechazado: el seeder solo corre con APP_ENV=demo (no en producción ni desarrollo).\n");
    exit(1);
}

mt_srand(20260101);
$db = Database::getInstance()->getConnection();
$stats = [];
$count = function (string $k) use (&$stats): void {
    $stats[$k] = ($stats[$k] ?? 0) + 1;
};

/** Inserta si no existe por clave natural; devuelve [id, creado]. */
$upsert = function (string $table, string $keyCol, $keyVal, array $row) use ($db): array {
    $s = $db->prepare("SELECT id FROM {$table} WHERE {$keyCol} = :k");
    $s->execute(['k' => $keyVal]);
    $id = $s->fetchColumn();
    if ($id !== false) {
        return [(int) $id, false];
    }
    $cols = array_keys($row);
    $ph = array_map(fn ($c) => ':' . $c, $cols);
    $ins = $db->prepare("INSERT INTO {$table} (" . implode(',', $cols) . ') VALUES (' . implode(',', $ph) . ') RETURNING id');
    foreach ($row as $c => $v) {
        $ins->bindValue(':' . $c, $v, is_bool($v) ? PDO::PARAM_BOOL : (is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR));
    }
    $ins->execute();
    return [(int) $ins->fetchColumn(), true];
};

$db->beginTransaction();
try {
    // ---- Instructores
    $instructors = [];
    $iNames = ['Camila Ortega', 'Diego Salazar', 'Valeria Núñez', 'Mateo Quispe', 'Renata Cabrera', 'Andrés Paredes', 'Lucía Montalvo', 'Iván Rosero'];
    $specs = ['Fuerza', 'CrossFit', 'Yoga', 'Pilates', 'Cardio', 'Funcional', 'Movilidad', 'Boxeo'];
    foreach ($iNames as $i => $n) {
        [$id, $new] = $upsert('instructors', 'email', 'instructor' . ($i + 1) . '@demo.roble.test', [
            'name' => $n, 'email' => 'instructor' . ($i + 1) . '@demo.roble.test', 'phone' => '09870000' . sprintf('%02d', $i),
            'specialization' => $specs[$i], 'hire_date' => date('Y-m-d', strtotime('-' . (200 + $i * 90) . ' days')),
        ]);
        $instructors[] = $id;
        $new && $count('instructores');
    }

    // ---- Clases
    $classes = [
        ['Yoga matutino', 2, '07:00', 'Lunes, Miércoles, Viernes', 20], ['CrossFit', 1, '18:00', 'Martes, Jueves, Sábado', 15],
        ['Pilates', 3, '10:00', 'Lunes, Miércoles', 18], ['Spinning', 4, '19:00', 'Lunes, Miércoles, Viernes', 22],
        ['Funcional', 5, '17:00', 'Martes, Jueves', 16], ['Boxeo recreativo', 7, '20:00', 'Martes, Jueves', 14],
        ['Movilidad y estiramientos', 6, '08:30', 'Sábado', 25], ['HIIT', 0, '06:30', 'Lunes, Miércoles, Viernes', 18],
        ['Zumba', 4, '19:30', 'Martes, Jueves', 30], ['Fuerza para principiantes', 0, '09:00', 'Lunes, Miércoles, Viernes', 12],
    ];
    foreach ($classes as [$name, $ins, $time, $days, $cap]) {
        [, $new] = $upsert('classes', 'name', $name, [
            'name' => $name, 'instructor' => $iNames[$ins], 'schedule_time' => $time . ':00', 'schedule_days' => $days,
            'capacity' => $cap, 'description' => 'Clase demostrativa de ' . mb_strtolower($name) . '.',
        ]);
        $new && $count('clases');
    }

    // ---- Miembros, pagos y accesos
    $first = ['Sofía', 'Mateo', 'Valentina', 'Santiago', 'Isabella', 'Sebastián', 'Camila', 'Nicolás', 'Martina', 'Emiliano', 'Lucía', 'Benjamín',
        'Julieta', 'Thiago', 'Antonella', 'Joaquín', 'Renata', 'Lautaro', 'Amanda', 'Bruno', 'Daniela', 'Gael', 'Paula', 'Facundo', 'Elena',
        'Maximiliano', 'Carolina', 'Esteban', 'Fernanda', 'Gabriel', 'Mariana', 'Ignacio', 'Paola', 'Rodrigo', 'Natalia'];
    $last = ['Andrade', 'Bravo', 'Cedeño', 'Delgado', 'Escobar', 'Franco', 'Guerrero', 'Herrera', 'Ibarra', 'Jiménez', 'Loor', 'Mejía', 'Naranjo',
        'Obando', 'Pazmiño', 'Quiroga', 'Rivas', 'Sandoval', 'Toapanta', 'Urbina'];
    $types = $db->query('SELECT id, price, duration_days FROM membership_types ORDER BY duration_days')->fetchAll();
    $methods = ['cash', 'card', 'transfer'];
    $members = [];
    $ins = $db->prepare("INSERT INTO payments (member_id, membership_type_id, amount, payment_date, payment_method, notes)
                         VALUES (:m, :t, :a, :d, :pm, 'Pago demo')");
    $acc = $db->prepare('INSERT INTO access_logs (member_id, entry_at, exit_at, result, denial_reason) VALUES (:m, :e, :x, :r, :d)');
    foreach ($first as $i => $fn) {
        $ln = $last[($i * 7) % count($last)];
        $email = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $fn . '.' . $ln)) . ($i + 1) . '@demo.roble.test';
        $status = $i % 11 === 10 ? 'suspended' : ($i % 8 === 7 ? 'inactive' : 'active');
        [$id, $new] = $upsert('members', 'email', $email, [
            'name' => $fn . ' ' . $ln, 'email' => $email, 'phone' => '09' . sprintf('%08d', 10000000 + $i * 137),
            'registration_date' => date('Y-m-d', strtotime('-' . (30 + $i * 9) . ' days')), 'status' => $status,
        ]);
        $members[$id] = ['status' => $status, 'new' => $new, 'index' => $i];
        if (!$new) {
            continue;
        }
        $count('miembros');
        // Pagos: la mayoría vigentes; cada 9º miembro con membresía vencida; cada 13º sin pagos.
        if ($i % 13 === 12) {
            continue;
        }
        $expired = $i % 9 === 8;
        $payments = 1 + ($i % 3);
        for ($k = 0; $k < $payments; $k++) {
            $type = $types[($i + $k) % 3];
            $age = $expired ? 120 + $k * 35 : ($payments - 1 - $k) * 32 + ($i % 20);
            $ins->execute([
                'm' => $id, 't' => $type['id'], 'a' => $type['price'], 'd' => date('Y-m-d', strtotime("-{$age} days")),
                'pm' => $methods[($i + $k) % 3],
            ]);
            $count('pagos');
        }
    }
    // Accesos de los últimos 14 días para miembros activos recién creados (hora determinista).
    foreach ($members as $id => $m) {
        if (!$m['new'] || $m['status'] !== 'active') {
            continue;
        }
        for ($d = 14; $d >= 1; $d--) {
            if (($m['index'] + $d) % 3 === 0) {
                $entry = strtotime("-{$d} days 06:00") + (($m['index'] * 17 + $d * 11) % 14) * 3600 + (($m['index'] * 7) % 4) * 900;
                $acc->execute(['m' => $id, 'e' => date('Y-m-d H:i:s', $entry), 'x' => date('Y-m-d H:i:s', $entry + 4200 + ($d % 5) * 600),
                    'r' => 'allowed', 'd' => null]);
                $count('accesos');
            }
        }
        if ($m['index'] % 8 === 1) {
            $acc->execute(['m' => $id, 'e' => date('Y-m-d H:i:s', strtotime('-3 days 18:10')), 'x' => null, 'r' => 'denied',
                'd' => 'Membresía vencida (registro demo).']);
            $count('accesos');
        }
    }
    // Algunos ingresos de hoy, sin salida (personas dentro ahora), solo si el miembro no tiene ya uno abierto.
    $open = $db->prepare("SELECT COUNT(*) FROM access_logs WHERE member_id = :m AND result = 'allowed' AND exit_at IS NULL");
    $today = 0;
    foreach ($members as $id => $m) {
        if ($m['new'] && $m['status'] === 'active' && $m['index'] % 5 === 0 && $today < 4) {
            $open->execute(['m' => $id]);
            if ((int) $open->fetchColumn() === 0) {
                $acc->execute(['m' => $id, 'e' => date('Y-m-d H:i:s', strtotime('-40 minutes')), 'x' => null, 'r' => 'allowed', 'd' => null]);
                $today++;
                $count('accesos');
            }
        }
    }

    // ---- Servicios
    $services = [
        ['Entrenamiento personalizado 1:1', 'Entrenamiento personalizado', 25, 60, 'presencial'], ['Pack 10 sesiones personalizadas', 'Entrenamiento personalizado', 220, 60, 'presencial'],
        ['Evaluación física inicial', 'Evaluación física', 15, 45, 'presencial'], ['Evaluación de composición corporal', 'Evaluación física', 20, 30, 'presencial'],
        ['Asesoría de entrenamiento online', 'Asesoría', 30, null, 'virtual'], ['Plan de entrenamiento mensual', 'Asesoría', 35, null, 'mixta'],
        ['Clase especial de boxeo', 'Clases especiales', 12, 75, 'presencial'], ['Taller de movilidad', 'Clases especiales', 10, 90, 'presencial'],
        ['Sesión de relajación guiada', 'Bienestar', 14, 40, 'presencial'], ['Masaje deportivo', 'Bienestar', 28, 50, 'presencial'],
    ];
    foreach ($services as $i => [$name, $cat, $price, $dur, $mod]) {
        [, $new] = $upsert('services', 'name', $name, [
            'name' => $name, 'description' => 'Servicio demostrativo.', 'category' => $cat, 'price' => $price,
            'duration_minutes' => $dur, 'modality' => $mod, 'active' => $i !== 9,
        ]);
        $new && $count('servicios');
    }

    // ---- Casilleros (y asignaciones a miembros activos)
    $activeIds = array_keys(array_filter($members, fn ($m) => $m['status'] === 'active'));
    $slot = 0;
    foreach (['Vestuario A', 'Vestuario B'] as $zi => $zone) {
        for ($n = 1; $n <= 12; $n++) {
            $code = ($zi ? 'B' : 'A') . sprintf('%02d', $n);
            $status = $n === 11 ? 'maintenance' : ($n === 12 && $zi ? 'out_of_service' : 'available');
            [$lid, $new] = $upsert('lockers', 'code', $code, ['code' => $code, 'zone' => $zone, 'status' => $status]);
            if (!$new) {
                continue;
            }
            $count('casilleros');
            if ($status === 'available' && $n % 3 === 0 && isset($activeIds[$slot]) && $members[$activeIds[$slot]]['new']) {
                $mid = $activeIds[$slot++];
                $db->prepare('INSERT INTO locker_assignments (locker_id, member_id, assigned_at) VALUES (:l, :m, :t)')
                    ->execute(['l' => $lid, 'm' => $mid, 't' => date('Y-m-d H:i:s', strtotime('-' . (3 + $slot) . ' days'))]);
                $db->prepare("UPDATE lockers SET status = 'occupied' WHERE id = :l")->execute(['l' => $lid]);
                $count('asignaciones de casillero');
            }
        }
    }

    // ---- Ejercicios y rutinas
    $exs = [
        ['Press de banca', 'Pecho', 'intermediate'], ['Flexiones', 'Pecho', 'beginner'], ['Aperturas con mancuernas', 'Pecho', 'intermediate'],
        ['Dominadas', 'Espalda', 'advanced'], ['Remo con barra', 'Espalda', 'intermediate'], ['Jalón al pecho', 'Espalda', 'beginner'],
        ['Press militar', 'Hombros', 'intermediate'], ['Elevaciones laterales', 'Hombros', 'beginner'], ['Curl de bíceps', 'Brazos', 'beginner'],
        ['Fondos en banco', 'Brazos', 'beginner'], ['Extensión de tríceps', 'Brazos', 'beginner'], ['Sentadilla', 'Piernas', 'intermediate'],
        ['Peso muerto', 'Piernas', 'advanced'], ['Zancadas', 'Piernas', 'beginner'], ['Prensa de piernas', 'Piernas', 'beginner'],
        ['Puente de glúteo', 'Glúteos', 'beginner'], ['Hip thrust', 'Glúteos', 'intermediate'], ['Patada de glúteo', 'Glúteos', 'beginner'],
        ['Plancha', 'Core', 'beginner'], ['Crunch abdominal', 'Core', 'beginner'], ['Elevación de piernas', 'Core', 'intermediate'],
        ['Russian twist', 'Core', 'intermediate'], ['Trote en cinta', 'Cardio', 'beginner'], ['Bicicleta estática', 'Cardio', 'beginner'],
        ['Remo en máquina', 'Cardio', 'intermediate'], ['Burpees', 'Cuerpo completo', 'advanced'], ['Kettlebell swing', 'Cuerpo completo', 'intermediate'],
        ['Salto al cajón', 'Cuerpo completo', 'advanced'],
    ];
    $exIds = [];
    foreach ($exs as [$name, $group, $level]) {
        [$id, $new] = $upsert('exercises', 'name', $name, [
            'name' => $name, 'description' => 'Ejercicio de ' . mb_strtolower($group) . '.', 'muscle_group' => $group, 'level' => $level, 'active' => true,
        ]);
        $exIds[$group][] = $id;
        $new && $count('ejercicios');
    }
    $routines = [
        ['Fuerza total principiante', 'beginner', ['Pecho', 'Espalda', 'Piernas']], ['Hipertrofia tren superior', 'intermediate', ['Pecho', 'Espalda', 'Hombros', 'Brazos']],
        ['Pierna y glúteo', 'intermediate', ['Piernas', 'Glúteos']], ['Cardio y core', 'beginner', ['Cardio', 'Core']],
        ['Funcional full body', 'intermediate', ['Cuerpo completo', 'Core']], ['Fuerza avanzada', 'advanced', ['Piernas', 'Espalda', 'Pecho']],
        ['Definición 4 días', 'intermediate', ['Pecho', 'Piernas', 'Cardio', 'Core']], ['Movilidad y core suave', 'beginner', ['Core', 'Cardio']],
    ];
    $activeNew = array_values(array_filter(array_keys($members), fn ($id) => $members[$id]['new'] && $members[$id]['status'] === 'active'));
    foreach ($routines as $ri => [$name, $level, $groups]) {
        [$rid, $new] = $upsert('routines', 'name', $name, [
            'name' => $name, 'description' => 'Rutina demostrativa.', 'level' => $level, 'instructor_id' => $instructors[$ri % count($instructors)], 'status' => 'active',
        ]);
        if (!$new) {
            continue;
        }
        $count('rutinas');
        $dayMap = [1, 3, 5, 2, 4, 6];
        foreach ($groups as $gi => $g) {
            $day = $dayMap[$gi % 6];
            foreach (array_slice($exIds[$g], 0, 3) as $pos => $eid) {
                $db->prepare('INSERT INTO routine_exercises (routine_id, exercise_id, day_of_week, position, sets, reps, rest_seconds)
                              VALUES (:r, :e, :d, :p, :s, :rp, :rs)')
                    ->execute(['r' => $rid, 'e' => $eid, 'd' => $day, 'p' => $pos + 1, 's' => 3 + ($pos % 2), 'rp' => 8 + $pos * 2, 'rs' => 60 + $pos * 15]);
            }
        }
        foreach ([0, 1] as $k) {
            $mid = $activeNew[($ri * 2 + $k) % max(1, count($activeNew))] ?? null;
            if ($mid) {
                $dup = $db->prepare("SELECT COUNT(*) FROM member_routines WHERE member_id = :m AND routine_id = :r AND status = 'active'");
                $dup->execute(['m' => $mid, 'r' => $rid]);
                if ((int) $dup->fetchColumn() === 0) {
                    $db->prepare('INSERT INTO member_routines (routine_id, member_id, start_date) VALUES (:r, :m, :d)')
                        ->execute(['r' => $rid, 'm' => $mid, 'd' => date('Y-m-d', strtotime('-' . (5 + $k * 9) . ' days'))]);
                    $count('rutinas asignadas');
                }
            }
        }
    }

    // ---- Planes de alimentación
    $plans = [
        ['Plan equilibrado 2000 kcal', [['Desayuno', 'Avena con fruta y yogur', '1 taza', '07:30'], ['Almuerzo', 'Arroz integral, pollo a la plancha y ensalada', '1 plato', '13:00'], ['Cena', 'Sopa de verduras y tortilla', '1 plato', '19:30']]],
        ['Plan alto en proteína', [['Desayuno', 'Huevos revueltos y pan integral', '2 huevos', '07:00'], ['Almuerzo', 'Pescado, quinua y vegetales', '1 plato', '13:00'], ['Merienda', 'Yogur griego con frutos secos', '1 vaso', '16:30'], ['Cena', 'Pechuga con verduras salteadas', '1 plato', '19:30']]],
        ['Plan vegetariano', [['Desayuno', 'Batido de frutas con semillas', '1 vaso', '07:30'], ['Almuerzo', 'Lentejas con arroz y ensalada', '1 plato', '13:00'], ['Cena', 'Crema de verduras y tostadas', '1 plato', '19:30']]],
        ['Plan de definición', [['Desayuno', 'Claras con avena', '1 plato', '07:00'], ['Almuerzo', 'Ensalada con atún y legumbres', '1 plato', '13:00'], ['Cena', 'Verduras al vapor y pavo', '1 plato', '19:00']]],
    ];
    foreach ($plans as $pi => [$name, $meals]) {
        [$pid, $new] = $upsert('meal_plans', 'name', $name, [
            'name' => $name, 'description' => 'Plan demostrativo de apoyo.', 'notes' => 'Material de apoyo; no sustituye a un profesional de la nutrición.', 'status' => 'active',
        ]);
        if (!$new) {
            continue;
        }
        $count('planes de alimentación');
        for ($day = 1; $day <= 7; $day++) {
            foreach ($meals as [$mn, $foods, $portion, $time]) {
                $db->prepare('INSERT INTO meal_plan_items (plan_id, day_of_week, meal_name, foods, portions, meal_time) VALUES (:p, :d, :n, :f, :po, :t)')
                    ->execute(['p' => $pid, 'd' => $day, 'n' => $mn, 'f' => $foods, 'po' => $portion, 't' => $time]);
            }
        }
        foreach ([0, 1] as $k) {
            $mid = $activeNew[(10 + $pi * 3 + $k) % max(1, count($activeNew))] ?? null;
            if ($mid) {
                $has = $db->prepare("SELECT COUNT(*) FROM member_meal_plans WHERE member_id = :m AND status = 'active'");
                $has->execute(['m' => $mid]);
                if ((int) $has->fetchColumn() === 0) {
                    $db->prepare('INSERT INTO member_meal_plans (plan_id, member_id, start_date) VALUES (:p, :m, :d)')
                        ->execute(['p' => $pid, 'm' => $mid, 'd' => date('Y-m-d', strtotime('-' . (7 + $k * 6) . ' days'))]);
                    $count('planes asignados');
                }
            }
        }
    }

    // ---- Productos e inventario (movimientos reales vía el modelo)
    $products = [
        ['WHEY-1KG', 'Proteína whey 1 kg', 'Suplementos', 38.00, 14, 5], ['CREA-300', 'Creatina monohidratada 300 g', 'Suplementos', 24.00, 10, 4],
        ['BCAA-250', 'BCAA 250 g', 'Suplementos', 22.50, 3, 4], ['PRE-300', 'Pre-entreno 300 g', 'Suplementos', 29.90, 8, 3],
        ['BAR-PRO', 'Barra de proteína', 'Suplementos', 2.20, 60, 20], ['AGUA-600', 'Agua 600 ml', 'Bebidas', 0.80, 120, 40],
        ['ISO-500', 'Bebida isotónica 500 ml', 'Bebidas', 1.50, 48, 24], ['ENER-250', 'Bebida energética 250 ml', 'Bebidas', 1.90, 0, 12],
        ['SHAKER-700', 'Shaker 700 ml', 'Accesorios', 7.50, 25, 8], ['TOALLA-GYM', 'Toalla deportiva', 'Accesorios', 6.00, 18, 6],
        ['GUANT-M', 'Guantes de entrenamiento M', 'Accesorios', 12.00, 9, 4], ['GUANT-L', 'Guantes de entrenamiento L', 'Accesorios', 12.00, 4, 4],
        ['CINT-LUM', 'Cinturón lumbar', 'Accesorios', 21.00, 6, 3], ['BAND-SET', 'Set de bandas elásticas', 'Accesorios', 15.00, 12, 5],
        ['CUERDA-SALTO', 'Cuerda de saltar', 'Accesorios', 5.50, 20, 6], ['CAMI-M', 'Camiseta ROBLE M', 'Ropa', 14.00, 15, 5],
        ['CAMI-L', 'Camiseta ROBLE L', 'Ropa', 14.00, 15, 5], ['CAMI-S', 'Camiseta ROBLE S', 'Ropa', 14.00, 2, 5],
        ['GORRA-R', 'Gorra ROBLE', 'Ropa', 9.00, 10, 4], ['SHORT-M', 'Short deportivo M', 'Ropa', 16.00, 11, 4],
        ['MEDIAS-3', 'Pack medias x3', 'Ropa', 8.00, 22, 8], ['CANDADO', 'Candado para casillero', 'Otros', 4.50, 30, 10],
        ['BOLSA-GYM', 'Bolsa deportiva', 'Otros', 18.00, 7, 3], ['PASE-DIA', 'Pase de un día', 'Otros', 5.00, 40, 10],
    ];
    $productModel = new Product();
    $admin = $db->query("SELECT id FROM users ORDER BY id LIMIT 1")->fetchColumn();
    foreach ($products as $i => [$sku, $name, $cat, $price, $stock, $min]) {
        $s = $db->prepare('SELECT id FROM products WHERE UPPER(sku) = :s');
        $s->execute(['s' => $sku]);
        if ($s->fetchColumn() !== false) {
            continue;
        }
        $pid = $productModel->create([
            'sku' => $sku, 'name' => $name, 'description' => '', 'category' => $cat, 'price' => (string) $price,
            'stock' => (string) $stock, 'min_stock' => (string) $min, 'active' => '1',
        ], $admin ? (int) $admin : null);
        $count('productos');
        if ($stock > 6 && $i % 2 === 0) {
            $productModel->move($pid, 'out', 2 + $i % 3, 'Venta mostrador (demo)', $admin ? (int) $admin : null);
            $count('movimientos de inventario');
        }
    }

    $db->commit();
} catch (Throwable $e) {
    $db->rollBack();
    fwrite(STDERR, 'Seeder revertido: ' . $e->getMessage() . "\n");
    exit(1);
}

echo $stats ? "Datos demo creados:\n" : "Sin cambios: los datos demo ya existían.\n";
foreach ($stats as $k => $v) {
    echo "  - {$k}: {$v}\n";
}
