<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Editor = 'editor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Manager => 'Manager magazin',
            self::Editor => 'Editor conținut',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Acces complet: utilizatori, setări, toate modulele.',
            self::Manager => 'Produse, stocuri, prețuri, comenzi, lead-uri, mesaje, chat, slider.',
            self::Editor => 'Pagini, meniuri, slider, SEO, texte produse, lead-uri, mesaje.',
        };
    }

    /** Permissions granted per role. Admin gets everything. */
    public function can(string $ability): bool
    {
        if ($this === self::Admin) {
            return true;
        }

        $map = [
            self::Manager->value => ['dashboard', 'products', 'products.content', 'stock', 'categories', 'attributes', 'orders', 'leads', 'messages', 'chats', 'seo', 'slides'],
            self::Editor->value => ['dashboard', 'pages', 'menus', 'slides', 'seo', 'products.content', 'leads', 'messages'],
        ];

        return in_array($ability, $map[$this->value], true);
    }
}
