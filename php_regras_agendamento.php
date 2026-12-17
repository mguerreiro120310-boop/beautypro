<?php if (!defined('BEAUTYPRO')) { http_response_code(403); exit('Acesso negado.'); }
// Regras de disponibilidade e criação de agendamentos

/** Profissionais ativos que realizam um serviço */
function pros_for_service(int $salonId, int $serviceId): array
{
    return all(
        'SELECT p.* FROM professionals p
         JOIN professional_services ps ON ps.professional_id = p.id
         WHERE p.salon_id=? AND ps.service_id=? AND p.active=1
         ORDER BY p.name',
        [$salonId, $serviceId]
    );
}

/** Horários livres (H:i) de um profissional em uma data */
function available_slots(array $salon, array $pro, int $duration, string $date, int $ignoreAppt = 0): array
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return [];
    $dow = (int)date('w', strtotime($date));
    $proDays = $pro['work_days'] !== '' ? days_list($pro['work_days']) : days_list($salon['open_days']);
    if (!in_array($dow, $proDays, true)) {
        return [];
    }
    $start = strtotime("$date " . ($pro['start_time'] ?: $salon['open_time']));
    $end   = strtotime("$date " . ($pro['end_time']   ?: $salon['close_time']));
    $step  = max(10, (int)$salon['slot_interval']) * 60;
    $len   = max(5, $duration) * 60;

    $busy = array_map(
        fn($r) => [strtotime($r['start_at']), strtotime($r['end_at'])],
        all(
            "SELECT start_at, end_at FROM appointments
             WHERE salon_id=? AND professional_id=? AND status <> 'cancelado'
               AND start_at < ? AND end_at > ? AND id <> ?",
            [$salon['id'], $pro['id'], "$date 23:59:59", "$date 00:00:00", $ignoreAppt]
        )
    );
    if (!empty($pro['break_start']) && !empty($pro['break_end']) && $pro['break_end'] > $pro['break_start']) {
        $busy[] = [strtotime("$date {$pro['break_start']}"), strtotime("$date {$pro['break_end']}")];
    }

    $now = time();
    $slots = [];
    for ($t = $start; $t + $len <= $end; $t += $step) {
        if ($t <= $now) continue;
        $te = $t + $len;
        foreach ($busy as [$bs, $be]) {
            if ($t < $be && $te > $bs) continue 2;
        }
        $slots[] = date('H:i', $t);
    }
    return $slots;
}

/** Verifica conflito de horário (usado no agendamento manual pelo admin) */
function has_conflict(int $salonId, int $proId, string $startAt, string $endAt, int $ignore = 0): bool
{
    return (bool)one(
        "SELECT id FROM appointments WHERE salon_id=? AND professional_id=? AND status <> 'cancelado'
         AND start_at < ? AND end_at > ? AND id <> ? LIMIT 1",
        [$salonId, $proId, $endAt, $startAt, $ignore]
    );
}

/**
 * Cria (ou remarca) um agendamento do cliente.
 * $data: service_id, professional_id (0 = sem preferência), date, time, reschedule_id
 * Retorna [ok(bool), mensagem, id]
 */
function book_appointment(array $salon, array $client, array $data): array
{
    $serviceId = (int)($data['service_id'] ?? 0);
    $proId     = (int)($data['professional_id'] ?? 0);
    $date      = (string)($data['date'] ?? '');
    $time      = (string)($data['time'] ?? '');
    $resId     = (int)($data['reschedule_id'] ?? 0);

    $service = one('SELECT * FROM services WHERE id=? AND salon_id=? AND active=1', [$serviceId, $salon['id']]);
    if (!$service) return [false, 'Serviço inválido.', 0];

    $existing = null;
    if ($resId) {
        $existing = one(
            "SELECT * FROM appointments WHERE id=? AND salon_id=? AND client_id=? AND status IN ('agendado','confirmado')",
            [$resId, $salon['id'], $client['id']]
        );
        if (!$existing) return [false, 'Agendamento para remarcar não encontrado.', 0];
    }

    $candidates = pros_for_service((int)$salon['id'], $serviceId);
    if ($proId) $candidates = array_values(array_filter($candidates, fn($p) => (int)$p['id'] === $proId));
    if (!$candidates) return [false, 'Profissional indisponível para este serviço.', 0];

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $chosen = null;
        foreach ($candidates as $p) {
            // Bloqueia linhas do profissional na data para evitar agendamento simultâneo no mesmo horário
            q(
                "SELECT id FROM appointments WHERE salon_id=? AND professional_id=? AND start_at BETWEEN ? AND ? FOR UPDATE",
                [$salon['id'], $p['id'], "$date 00:00:00", "$date 23:59:59"]
            );
            if (in_array($time, available_slots($salon, $p, (int)$service['duration_min'], $date, $resId), true)) {
                $chosen = $p;
                break;
            }
        }
        if (!$chosen) {
            $pdo->rollBack();
            return [false, 'Este horário acabou de ficar indisponível. Escolha outro.', 0];
        }

        $start = "$date $time:00";
        $end = date('Y-m-d H:i:s', strtotime($start) + (int)$service['duration_min'] * 60);

        if ($existing) {
            q(
                "UPDATE appointments SET service_id=?, professional_id=?, start_at=?, end_at=?, price=?, status='agendado'
                 WHERE id=?",
                [$serviceId, $chosen['id'], $start, $end, $service['price'], $existing['id']]
            );
            $pdo->commit();
            return [true, 'Horário remarcado com sucesso!', (int)$existing['id']];
        }

        q(
            'INSERT INTO appointments (salon_id, client_id, professional_id, service_id, start_at, end_at, price)
             VALUES (?,?,?,?,?,?,?)',
            [$salon['id'], $client['id'], $chosen['id'], $serviceId, $start, $end, $service['price']]
        );
        $newId = (int)$pdo->lastInsertId();
        $pdo->commit();
        return [true, 'Agendamento confirmado! Te esperamos.', $newId];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}
