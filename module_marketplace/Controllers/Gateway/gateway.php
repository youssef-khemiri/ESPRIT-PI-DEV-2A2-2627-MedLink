<?php
declare(strict_types=1);

/**
 * Controllers/Gateway/gateway.php — MedLink API Gateway Registration Adapter.
 *
 * Allows the unified MedLink Integration application (or the User Module
 * bootstrap) to register the Marketplace module and its controller factory with
 * the existing User Module ApiGatewayController without including index.php.
 *
 * Usage in the Integration bootstrap:
 *   require_once __DIR__ . '/Module-Marketplace/Controllers/Gateway/gateway.php';
 *   marketplace_register_gateway($gateway);
 */

if (!defined('MARKETPLACE_ENTRY')) {
    define('MARKETPLACE_ENTRY', true);
}

require_once __DIR__ . '/MarketplaceGatewayController.php';

if (!function_exists('marketplace_gateway_actions')) {
    /**
     * Explicit allowlist of Marketplace actions exposed through the User Module
     * API Gateway. Matches ModuleRegistry::registerModule() action schema.
     *
     * @return array<string, array{controller:string,method:string,permission:?string,role:?string,http_methods:string[]}>
     */
    function marketplace_gateway_actions(): array
    {
        return [
            'list_products' => [
                'controller'   => 'MarketplaceGatewayController',
                'method'       => 'listProducts',
                'permission'   => null,
                'role'         => null,
                'http_methods' => ['GET'],
            ],
            'get_product' => [
                'controller'   => 'MarketplaceGatewayController',
                'method'       => 'getProduct',
                'permission'   => null,
                'role'         => null,
                'http_methods' => ['GET'],
            ],
            'list_categories' => [
                'controller'   => 'MarketplaceGatewayController',
                'method'       => 'listCategories',
                'permission'   => null,
                'role'         => null,
                'http_methods' => ['GET'],
            ],
            'list_orders' => [
                'controller'   => 'MarketplaceGatewayController',
                'method'       => 'listOrders',
                'permission'   => null,
                'role'         => null,
                'http_methods' => ['GET'],
            ],
            'get_order' => [
                'controller'   => 'MarketplaceGatewayController',
                'method'       => 'getOrder',
                'permission'   => null,
                'role'         => null,
                'http_methods' => ['GET'],
            ],
            'list_invoices' => [
                'controller'   => 'MarketplaceGatewayController',
                'method'       => 'listInvoices',
                'permission'   => null,
                'role'         => null,
                'http_methods' => ['GET'],
            ],
            'create_review' => [
                'controller'   => 'MarketplaceGatewayController',
                'method'       => 'createReview',
                'permission'   => null,
                'role'         => null,
                'http_methods' => ['POST'],
            ],
            'dashboard_stats' => [
                'controller'   => 'MarketplaceGatewayController',
                'method'       => 'dashboardStats',
                'permission'   => 'backoffice.access',
                'role'         => 'admin',
                'http_methods' => ['GET'],
            ],
            'admin_list_orders' => [
                'controller'   => 'MarketplaceGatewayController',
                'method'       => 'adminListOrders',
                'permission'   => 'backoffice.access',
                'role'         => 'admin',
                'http_methods' => ['GET'],
            ],
            'admin_update_order_status' => [
                'controller'   => 'MarketplaceGatewayController',
                'method'       => 'adminUpdateOrderStatus',
                'permission'   => 'backoffice.access',
                'role'         => 'admin',
                'http_methods' => ['POST'],
            ],
        ];
    }
}

if (!function_exists('marketplace_register_gateway')) {
    /**
     * Registers the Marketplace module and controller factory into the User
     * Module's ApiGatewayController.
     */
    function marketplace_register_gateway(ApiGatewayController $gateway): void
    {
        $gateway->getRegistry()->registerModule(
            'marketplace',
            'Marketplace',
            'Catalogue de matériel médical, commandes, factures et avis.',
            marketplace_gateway_actions()
        );

        $gateway->registerControllerFactory(
            'MarketplaceGatewayController',
            static fn (): MarketplaceGatewayController => new MarketplaceGatewayController()
        );
    }
}
