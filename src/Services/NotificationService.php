<?php

namespace App\Services;

use App\Repositories\NotificationRepository;

class NotificationService
{
    private NotificationRepository $notificationRepo;

    public function __construct()
    {
        $this->notificationRepo = new NotificationRepository();
    }

    public function getUnreadNotifications(int $utilisateurId): array
    {
        return $this->notificationRepo->getUnreadByUser($utilisateurId);
    }

    public function getNotifications(int $utilisateurId, int $page = 1, int $perPage = 20): array
    {
        $pdo = \App\Core\Database::getConnection();
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT * FROM notifications WHERE utilisateur_id = :user_id ORDER BY date_creation DESC LIMIT :offset, :perPage";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue('user_id', $utilisateurId, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
        $stmt->bindValue('perPage', $perPage, \PDO::PARAM_INT);
        $stmt->execute();
        $data = $stmt->fetchAll();

        $countSql = "SELECT COUNT(*) as total FROM notifications WHERE utilisateur_id = :user_id";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute(['user_id' => $utilisateurId]);
        $total = (int) $countStmt->fetch()['total'];

        return [
            'data' => $data,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'lastPage' => ceil($total / $perPage)
        ];
    }

    public function getLatestNotifications(int $utilisateurId, int $limit = 5): array
    {
        $pdo = \App\Core\Database::getConnection();
        $sql = "SELECT * FROM notifications WHERE utilisateur_id = :user_id ORDER BY est_lu ASC, date_creation DESC LIMIT :limit";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue('user_id', $utilisateurId, \PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getUnreadCount(int $utilisateurId): int
    {
        return $this->notificationRepo->countWhere("utilisateur_id = :user_id AND est_lu = 0", ['user_id' => $utilisateurId]);
    }

    public function markAsRead(int $notificationId, int $utilisateurId): bool
    {
        $sql = "SELECT id FROM notifications WHERE id = :id AND utilisateur_id = :user_id";
        $pdo = \App\Core\Database::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['id' => $notificationId, 'user_id' => $utilisateurId]);
        if (!$stmt->fetch()) {
            throw new \Exception("Notification introuvable ou non autorisée.");
        }
        return $this->notificationRepo->update($notificationId, ['est_lu' => 1]);
    }

    public function markAllAsRead(int $utilisateurId): bool
    {
        return $this->notificationRepo->markAllAsRead($utilisateurId);
    }

    public function createNotification(int $utilisateurId, string $type, string $message, ?string $lien = null): int
    {
        return $this->notificationRepo->createNotification($utilisateurId, $type, $message, $lien);
    }

    public function createNotificationsForGroup(int $groupeId, string $type, string $message, ?string $lien = null): void
    {
        $sql = "SELECT utilisateur_id FROM adhesions WHERE groupe_id = :groupe_id AND statut = 'ACTIF'";
        $pdo = \App\Core\Database::getConnection();
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['groupe_id' => $groupeId]);
        $membres = $stmt->fetchAll();
        foreach ($membres as $membre) {
            $this->createNotification((int) $membre['utilisateur_id'], $type, $message, $lien);
        }
    }
}
