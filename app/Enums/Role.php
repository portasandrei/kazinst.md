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
            self::Admin => __('Administrator'),
            self::Manager => __('Shop manager'),
            self::Editor => __('Content editor'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => __('Full access: users, settings, all modules.'),
            self::Manager => __('Products, stock, prices, orders, leads, messages, chat, slider.'),
            self::Editor => __('Pages, menus, slider, SEO, product texts, leads, messages.'),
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
