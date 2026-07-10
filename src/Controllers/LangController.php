<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Core\AuthMiddleware;
use App\Services\TranslationService;

class LangController extends BaseController
{
    public function __construct()
    {
        AuthMiddleware::verifier();
    }

    public function switch(string $lang): void
    {
        $translation = TranslationService::getInstance();
        $availableLangs = $translation->getAvailableLangs();

        if (in_array($lang, $availableLangs)) {
            $translation->loadLanguage($lang);
        }

        // Rediriger vers la page précédente ou le dashboard
        $referer = $_SERVER['HTTP_REFERER'] ?? '/dashboard';
        header('Location: ' . $referer);
        exit;
    }
}
