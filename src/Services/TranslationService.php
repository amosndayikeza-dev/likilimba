<?php

namespace App\Services;

class TranslationService
{
    private static ?TranslationService $instance = null;
    private array $translations = [];
    private string $currentLang = 'fr';
    private array $availableLangs = ['fr', 'rn', 'en'];

    private function __construct()
    {
        // Initialiser la langue depuis la session
        $this->loadLanguage($_SESSION['lang'] ?? 'fr');
    }

    public static function getInstance(): TranslationService
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function loadLanguage(string $lang): void
    {
        $this->currentLang = in_array($lang, $this->availableLangs) ? $lang : 'fr';
        $_SESSION['lang'] = $this->currentLang;

        $filePath = __DIR__ . '/../Lang/' . $this->currentLang . '.php';
        if (file_exists($filePath)) {
            $this->translations = require $filePath;
        } else {
            $this->translations = require __DIR__ . '/../Lang/fr.php';
        }
    }

    public function getCurrentLang(): string
    {
        return $this->currentLang;
    }

    public function getAvailableLangs(): array
    {
        return $this->availableLangs;
    }

    public function getLangLabel(string $lang): string
    {
        $labels = [
            'fr' => 'Français',
            'rn' => 'Kirundi',
            'en' => 'English'
        ];
        return $labels[$lang] ?? $lang;
    }

    public function translate(string $key, array $params = []): string
    {
        $text = $this->translations[$key] ?? $key;

        // Remplacer les paramètres {name}
        foreach ($params as $param => $value) {
            $text = str_replace('{' . $param . '}', $value, $text);
        }

        return $text;
    }

    public function t(string $key, array $params = []): string
    {
        return $this->translate($key, $params);
    }
}

// Fonction helper globale pour les vues
function __t(string $key, array $params = []): string
{
    return TranslationService::getInstance()->t($key, $params);
}
