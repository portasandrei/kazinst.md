<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Editor = 'editor';
    case Chat = 'chat';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Administrator'),
            self::Manager => __('Shop manager'),
            self::Editor => __('Content editor'),
            self::Chat => __('Chat operator'),
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Admin => __('Full access: users, settings, all modules.'),
            self::Manager => __('Products, stock, prices, orders, leads, messages, chat, slider.'),
            self::Editor => __('Pages, menus, slider, SEO, product texts, leads, messages.'),
            self::Chat => __('Only the chat conversations with visitors.'),
        };
    }

    /**
     * Permissions granted per role. Admin gets everything. "panel" is signing in to the admin at all;
     * every role has it. A role without "dashboard" starts on its first screen instead (see User::adminHome).
     */
    public function can(string $ability): bool
    {
        if ($this === self::Admin || $ability === 'panel') {
            return true;
        }

        $map = [
            self::Manager->value => ['dashboard', 'products', 'products.content', 'stock', 'categories', 'attributes', 'orders', 'leads', 'messages', 'chats', 'seo', 'slides'],
            self::Editor->value => ['dashboard', 'pages', 'menus', 'slides', 'seo', 'products.content', 'leads', 'messages'],
            self::Chat->value => ['chats'],
        ];

        return in_array($ability, $map[$this->value], true);
    }
}
