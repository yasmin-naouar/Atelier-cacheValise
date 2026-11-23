<?php

// Sidebar. Entries without a route are modules that are not built yet.
return [
    'Espace de travail' => [
        ['label' => 'Vue d’ensemble', 'icon' => 'speedometer2', 'route' => 'dashboard'],
    ],
    'Atelier & gestion' => [
        ['label' => 'Modèles', 'icon' => 'layers', 'route' => 'products.index', 'active' => 'products.*'],
        ['label' => 'Production', 'icon' => 'box-seam', 'route' => 'lots.index', 'active' => 'lots.*'],
        ['label' => 'Charges', 'icon' => 'clipboard2-data', 'route' => 'charges.index', 'active' => 'charges.*'],
        ['label' => 'Clients', 'icon' => 'briefcase', 'route' => 'clients.index', 'active' => 'clients.*'],
        ['label' => 'Fournisseurs', 'icon' => 'truck', 'route' => 'suppliers.index', 'active' => 'suppliers.*'],
        ['label' => 'Factures', 'icon' => 'file-earmark-text', 'route' => 'sales.index', 'active' => 'sales.*'],
        ['label' => 'Règlements', 'icon' => 'cash-coin', 'route' => 'settlements.index', 'active' => 'settlements.*'],
        ['label' => 'Caisse unique', 'icon' => 'wallet2', 'route' => 'cash.index', 'active' => 'cash.*'],
        ['label' => 'Rapports', 'icon' => 'activity', 'route' => 'reports.index', 'active' => 'reports.*'],
    ],
];
