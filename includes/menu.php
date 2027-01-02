<?php
/**
 * includes/menu.php
 * The sidebar menu for each role (FR-03).
 *
 * Only items with 'ready' => true are shown, so the menu lists exactly the pages that exist.
 * WHEN YOU FINISH A PAGE: change its 'ready' to true (the 'href' is already set).
 * ('week' is the planned build week, see the team plan.)
 */
function menu_for(string $role): array
{
    $menus = [
        'farmer' => [
            ['key' => 'dashboard', 'label' => 'Overview',        'href' => '/pages/farmer/dashboard.php', 'ready' => false, 'week' => 1],
            ['key' => 'passbook',  'label' => 'My Passbook',     'href' => '/pages/farmer/passbook.php',  'ready' => false, 'week' => 2],
            ['key' => 'rates',     'label' => "Today's Rates",   'href' => '/pages/farmer/rates.php',     'ready' => true,  'week' => 2],
            ['key' => 'video',     'label' => 'Harvest Guide',   'href' => '/pages/video.php',            'ready' => false, 'week' => 4],
        ],
        'agent' => [
            ['key' => 'dashboard', 'label' => 'Overview',        'href' => '/pages/agent/dashboard.php',  'ready' => false, 'week' => 1],
            ['key' => 'intake',    'label' => 'New Intake',      'href' => '/pages/agent/intake.php',     'ready' => true , 'week' => 3],
            ['key' => 'batches',   'label' => "Today's Batches", 'href' => '/pages/agent/batches.php',    'ready' => true , 'week' => 3],
            ['key' => 'route',     'label' => 'My Route',        'href' => '/pages/agent/route.php',      'ready' => false, 'week' => 3],
            ['key' => 'video',     'label' => 'Harvest Guide',   'href' => '/pages/video.php',            'ready' => false, 'week' => 4],
        ],
        'accountant' => [
            ['key' => 'dashboard', 'label' => 'Overview',        'href' => '/pages/accountant/dashboard.php', 'ready' => false, 'week' => 1],
            ['key' => 'farmers',   'label' => 'Farmers',         'href' => '/pages/accountant/farmers.php',   'ready' => true , 'week' => 2],
            ['key' => 'products',  'label' => 'Products & Rates','href' => '/pages/accountant/products.php', 'ready' => true,  'week' => 2],
            ['key' => 'routes',    'label' => 'Routes & Map',    'href' => '/pages/accountant/routes.php',    'ready' => false, 'week' => 2],
            ['key' => 'advances',  'label' => 'Advances',        'href' => '/pages/accountant/advances.php',  'ready' => true , 'week' => 3],
            ['key' => 'payouts',   'label' => 'Monthly Payout',  'href' => '/pages/accountant/payouts.php',   'ready' => true ,  'week' => 4],
            ['key' => 'exports',   'label' => 'XML Exports',     'href' => '/pages/accountant/exports.php',   'ready' => false, 'week' => 4],
        ],
    ];
    // Keep only the pages that are built
    return array_values(array_filter($menus[$role] ?? [], fn($item) => $item['ready']));
}
