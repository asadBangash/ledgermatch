<?php

return [
    'business_nav' => [
        ['route' => 'business.dashboard', 'view' => 'dashboard', 'icon' => '▦', 'label' => 'Dashboard', 'group' => 'Overview'],
        ['route' => 'business.retailers.index', 'view' => 'retailers', 'icon' => '♙', 'label' => 'Retailers', 'group' => 'Daily operations'],
        ['route' => 'business.invoices.index', 'view' => 'invoices', 'icon' => '▤', 'label' => 'Invoices', 'group' => null],
        ['route' => 'business.payments.index', 'view' => 'payments', 'icon' => '⇄', 'label' => 'Payments', 'group' => null],
        ['route' => 'business.bank.index', 'view' => 'bank', 'icon' => '⇧', 'label' => 'Bank statement upload', 'group' => null],
        ['route' => 'business.reconciliation.index', 'view' => 'reconciliation', 'icon' => '⟲', 'label' => 'Reconciliation', 'group' => null],
        ['route' => 'business.pending.index', 'view' => 'pending', 'icon' => '◷', 'label' => 'Pending confirmation', 'group' => 'Review & control'],
        ['route' => 'business.unallocated.index', 'view' => 'unallocated', 'icon' => '◌', 'label' => 'Unallocated cash', 'group' => null],
        ['route' => 'business.allocations.index', 'view' => 'allocations', 'icon' => '⌁', 'label' => 'Allocation audit', 'group' => null],
        ['route' => 'business.aliases.index', 'view' => 'aliases', 'icon' => '⌘', 'label' => 'Learned aliases', 'group' => null],
        ['route' => 'business.credit.index', 'view' => 'credit', 'icon' => '▣', 'label' => 'Credit limits', 'group' => 'Business intelligence'],
        ['route' => 'business.risk.index', 'view' => 'risk', 'icon' => '◈', 'label' => 'Retailer risk', 'group' => null],
        ['route' => 'business.aging.index', 'view' => 'aging', 'icon' => '▥', 'label' => 'Outstanding & aging', 'group' => null],
        ['route' => 'business.reminders.index', 'view' => 'reminders', 'icon' => '✉', 'label' => 'Reminders', 'group' => null],
        ['route' => 'business.ask.index', 'view' => 'ask', 'icon' => '✧', 'label' => 'Ask Your Ledger', 'group' => null],
        ['route' => 'business.reports.index', 'view' => 'reports', 'icon' => '▧', 'label' => 'Reports', 'group' => null],
        ['route' => 'business.subscription.index', 'view' => 'subscription', 'icon' => '💳', 'label' => 'Subscription & billing', 'group' => 'Workspace'],
        ['route' => 'business.settings.index', 'view' => 'settings', 'icon' => '⚙', 'label' => 'Business settings', 'group' => null],
        ['route' => 'business.profile.index', 'view' => 'profile', 'icon' => '◎', 'label' => 'Owner profile', 'group' => null],
        ['route' => 'business.confirmation.preview', 'view' => 'retailerportal', 'icon' => '↗', 'label' => 'Retailer confirmation preview', 'group' => null],
    ],

    'admin_nav' => [
        ['route' => 'superadmin.dashboard', 'view' => 'adminDashboard', 'icon' => '◈', 'label' => 'Admin Dashboard', 'group' => 'Platform Overview', 'title' => 'Super Admin Dashboard'],
        ['route' => 'superadmin.businesses.index', 'view' => 'adminBusinesses', 'icon' => '🏢', 'label' => 'Business Management', 'group' => 'Tenant & Access', 'title' => 'Business Management'],
        ['route' => 'superadmin.users.index', 'view' => 'adminUsers', 'icon' => '👥', 'label' => 'User Management', 'group' => null, 'title' => 'User Management'],
        ['route' => 'superadmin.plans.index', 'view' => 'adminPlans', 'icon' => '💳', 'label' => 'Plans & Subscriptions', 'group' => 'Commercial & System', 'title' => 'Plans & Subscriptions'],
        ['route' => 'superadmin.payments.index', 'view' => 'adminPayments', 'icon' => '💰', 'label' => 'Payments queue', 'group' => null, 'title' => 'Subscription payments'],
        ['route' => 'superadmin.settings.index', 'view' => 'adminSettings', 'icon' => '⚙', 'label' => 'Platform Settings', 'group' => null, 'title' => 'Platform Settings'],
        ['route' => 'superadmin.audit.index', 'view' => 'adminAudit', 'icon' => '📜', 'label' => 'Audit Logs', 'group' => null, 'title' => 'Audit Logs'],
    ],
];