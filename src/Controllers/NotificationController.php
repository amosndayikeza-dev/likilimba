<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\AuthMiddleware;
use App\Services\NotificationService;

class NotificationController extends BaseController
{
    private NotificationService $notificationService;

    public function __construct()
    {
        AuthMiddleware::verifier();
        $this->notificationService = new NotificationService();
    }

    public function index(): void
    {
        $this->render('notifications/index', [
            'pageTitle' => 'Mes notifications'
        ]);
    }

    public function listJson(): void
    {
        try {
            $page = (int) ($_GET['page'] ?? 1);
            $perPage = (int) ($_GET['perPage'] ?? 20);
            $userId = AuthMiddleware::getUserIdConnecte();
            $result = $this->notificationService->getNotifications($userId, $page, $perPage);
            $this->jsonResponse([
                'success' => true,
                'data' => $result['data'],
                'pagination' => $result
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function latestJson(): void
    {
        try {
            $userId = AuthMiddleware::getUserIdConnecte();
            $limit = (int) ($_GET['limit'] ?? 5);
            $notifications = $this->notificationService->getLatestNotifications($userId, $limit);
            $unreadCount = $this->notificationService->getUnreadCount($userId);
            $this->jsonResponse([
                'success' => true,
                'data' => $notifications,
                'unread_count' => $unreadCount
            ]);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function countJson(): void
    {
        try {
            $userId = AuthMiddleware::getUserIdConnecte();
            $count = $this->notificationService->getUnreadCount($userId);
            $this->jsonResponse(['success' => true, 'count' => $count]);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function markAsRead(int $id): void
    {
        try {
            $userId = AuthMiddleware::getUserIdConnecte();
            $this->notificationService->markAsRead($id, $userId);
            $this->jsonResponse(['success' => true, 'message' => 'Notification marquée comme lue.']);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function markAllAsRead(): void
    {
        try {
            $userId = AuthMiddleware::getUserIdConnecte();
            $this->notificationService->markAllAsRead($userId);
            $this->jsonResponse(['success' => true, 'message' => 'Toutes les notifications ont été marquées comme lues.']);
        } catch (\Exception $e) {
            $this->jsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }
}
