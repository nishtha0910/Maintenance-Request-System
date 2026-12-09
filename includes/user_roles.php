<?php
// Serialize role changes so concurrent administrators cannot remove the last admin.
function changeUserRole(mysqli $db, int $actorId, int $targetId, string $role): void
{
    if (!in_array($role, ['tenant', 'admin'], true) || $targetId < 1) {
        throw new DomainException('Choose a valid user and role.', 422);
    }
    $db->begin_transaction();
    try {
        $rows = $db->query('SELECT user_id, role FROM users ORDER BY user_id FOR UPDATE');
        $roles = [];
        while ($row = $rows->fetch_assoc()) $roles[(int) $row['user_id']] = $row['role'];
        if (($roles[$actorId] ?? '') !== 'admin') {
            throw new DomainException('Only administrators can change roles.', 403);
        }
        if (!isset($roles[$targetId])) throw new DomainException('User not found.', 404);
        if ($targetId === $actorId && $role !== 'admin') {
            throw new DomainException('You cannot remove your own administrator role.', 422);
        }
        if ($roles[$targetId] === 'admin' && $role === 'tenant'
            && count(array_filter($roles, static fn($r) => $r === 'admin')) <= 1) {
            throw new DomainException('At least one administrator must remain.', 422);
        }
        $stmt = $db->prepare('UPDATE users SET role = ? WHERE user_id = ?');
        $stmt->bind_param('si', $role, $targetId);
        $stmt->execute();
        $stmt->close();
        $db->commit();
        error_log('User role updated: actor=' . $actorId . ' target=' . $targetId . ' role=' . $role);
    } catch (Throwable $error) {
        $db->rollback();
        throw $error;
    }
}
