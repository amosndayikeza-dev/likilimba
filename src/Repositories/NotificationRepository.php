<?php

namespace App\Repositories;

use App\Core\BaseRepository;

class NotificationRepository extends BaseRepository
{
    protected string $table = 'notifications';

    /**
     * Récupère les notifications non lues d'un utilisateur
     */
    public function getUnreadByUser(int $utilisateurId): array
    {
        $sql = "SELECT * FROM notifications WHERE utilisateur_id = :user_id AND est_lu = 0 ORDER BY date_creation DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $utilisateurId]);
        return $stmt->fetchAll();
    }

    /**
     * Marque une notification comme lue
     */
    public function markAsRead(int $notificationId): bool
    {
        return $this->update($notificationId, ['est_lu' => 1]);
    }

    /**
     * Marque toutes les notifications d'un utilisateur comme lues
     */
    public function markAllAsRead(int $utilisateurId): bool
    {
        $sql = "UPDATE notifications SET est_lu = 1 WHERE utilisateur_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['user_id' => $utilisateurId]);
    }

    /**
     * Crée une notification
     */
    public function createNotification(int $utilisateurId, string $type, string $message, ?string $lien = null): int
    {
        $data = [
            'utilisateur_id' => $utilisateurId,
            'type' => $type,
            'message' => $message,
            'lien' => $lien,
            'est_lu' => 0
        ];
        return $this->create($data);
    }

    /**
     * Récupère le nombre de notifications non lues pour un utilisateur
     */
    public function getUnreadCount(int $utilisateurId): int
    {
        $sql = "SELECT COUNT(*) as total FROM notifications WHERE utilisateur_id = :user_id AND est_lu = 0";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $utilisateurId]);
        return (int) $stmt->fetch()['total'];
    }

    /**
     * Récupère les dernières notifications d'un utilisateur (limité)
     */
    public function getLatestByUser(int $utilisateurId, int $limit = 5): array
    {
        $sql = "SELECT * FROM notifications 
                WHERE utilisateur_id = :user_id 
                ORDER BY date_creation DESC 
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('user_id', $utilisateurId, \PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
