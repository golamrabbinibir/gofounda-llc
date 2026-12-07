<?php

namespace App\Support;

/** What a staff member can open in the admin panel. Admins and the owner can open everything. */
class Permissions
{
    /** key => [label, description, group] */
    public const ALL = [
        'orders' => ['Orders', 'See assigned orders, change status, deliver and message clients', 'Sales'],
        'clients' => ['Clients', 'See the client list and client profiles (view only)', 'Sales'],
        'coupons' => ['Coupons', 'Create and manage discount coupons', 'Sales'],
        'products' => ['Products & stock', 'Add and edit products, upload stock and files', 'Catalog'],
        'categories' => ['Categories', 'Add and edit categories', 'Catalog'],
        'deposits' => ['Deposits', 'Approve or reject client deposits', 'Finance'],
        'transactions' => ['Transactions', 'See wallet transactions and export them', 'Finance'],
        'payment_methods' => ['Payment methods', 'Edit payment accounts and rates', 'Finance'],
        'reports' => ['Reports', 'Deposit and sales reports', 'Finance'],
        'chat' => ['Live chat', 'Answer visitors and clients in live chat', 'Support'],
        'tickets' => ['Support tickets', 'Read and reply to support tickets', 'Support'],
        'emails' => ['Email Center', 'Edit email templates and send emails to clients', 'Content'],
        'content' => ['Pages & FAQ', 'Edit website pages and FAQs', 'Content'],
    ];

    /** Used for staff accounts created before permissions existed. */
    public const DEFAULT_STAFF = ['orders', 'chat'];

    /** Where a staff member lands first (in this order). */
    public const HOME = [
        'orders' => 'admin.orders.index', 'chat' => 'admin.chat.index', 'tickets' => 'admin.tickets.index', 'clients' => 'admin.clients.index',
        'products' => 'admin.products.index', 'categories' => 'admin.categories.index', 'coupons' => 'admin.coupons.index', 'deposits' => 'admin.deposits',
        'transactions' => 'admin.transactions', 'payment_methods' => 'admin.methods', 'reports' => 'admin.reports.deposits', 'emails' => 'admin.emails.index',
        'content' => 'admin.content',
    ];

    /** Pages that only admins may open, whatever permissions a staff member has. */
    private const ADMIN_ONLY = ['admin.dashboard', 'admin.orders.assign', 'admin.orders.refund', 'admin.clients.wallet', 'admin.clients.update'];

    /** Permission needed for a route name, or null when only admins may open it. */
    public static function forRoute(?string $name): ?string
    {
        if (! $name || in_array($name, self::ADMIN_ONLY, true) || str_starts_with($name, 'admin.staff.')) {
            return null;
        }
        $part = explode('.', substr($name, 6))[0] ?? '';

        return match ($part) {
            'orders', 'chat', 'tickets', 'clients', 'products', 'categories', 'coupons', 'deposits', 'transactions', 'reports', 'emails', 'content' => $part,
            'methods' => 'payment_methods',
            default => null,
        };
    }

    public static function grouped(): array
    {
        $out = [];
        foreach (self::ALL as $k => [$label, $desc, $group]) {
            $out[$group][$k] = ['label' => $label, 'desc' => $desc];
        }

        return $out;
    }
}
