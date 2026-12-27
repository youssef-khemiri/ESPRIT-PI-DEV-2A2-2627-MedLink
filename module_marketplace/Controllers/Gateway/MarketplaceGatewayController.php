<?php
declare(strict_types=1);

if (!defined('MARKETPLACE_ENTRY')) {
    define('MARKETPLACE_ENTRY', true);
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../Views/Shared/functions.php';
require_once __DIR__ . '/../../Models/Produit.php';
require_once __DIR__ . '/../../Models/ProduitMedia.php';
require_once __DIR__ . '/../../Models/Commande.php';
require_once __DIR__ . '/../../Models/LigneCommande.php';
require_once __DIR__ . '/../../Models/Facture.php';
require_once __DIR__ . '/../../Models/Avis.php';

/**
 * MarketplaceGatewayController
 *
 * Internal PHP API Gateway adapter for the MedLink Marketplace module.
 * Invoked by the User Module's ApiGatewayController::dispatch() without
 * including index.php, emitting HTML, or redirecting.
 *
 * Every public action follows the Gateway handler signature:
 *   action(array $params = [], array $authContext = []): array
 *
 * Invalid parameters throw InvalidArgumentException (mapped to HTTP 400
 * INVALID_PARAMETERS by ApiGatewayController).
 */
class MarketplaceGatewayController
{
    /**
     * List or search catalogue products.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $authContext
     * @return array<string, mixed>
     */
    public function listProducts(array $params = [], array $authContext = []): array
    {
        $this->requireAuthenticated($authContext);

        $page = isset($params['page']) ? max(1, (int) $params['page']) : 1;
        $limit = isset($params['limit']) ? min(50, max(1, (int) $params['limit'])) : 12;

        $filters = [
            'q'         => isset($params['q']) && is_string($params['q']) ? trim($params['q']) : '',
            'categorie' => isset($params['categorie']) && is_string($params['categorie']) ? trim($params['categorie']) : '',
            'sort'      => isset($params['sort']) && is_string($params['sort']) ? trim($params['sort']) : 'recent',
            'limit'     => $limit,
            'offset'    => ($page - 1) * $limit,
        ];

        $items = Produit::search($filters);
        $total = Produit::countSearch($filters);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => max(1, (int) ceil($total / $limit)),
        ];
    }

    /**
     * Get a single product with its media gallery and reviews.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $authContext
     * @return array<string, mixed>
     */
    public function getProduct(array $params = [], array $authContext = []): array
    {
        $this->requireAuthenticated($authContext);

        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            throw new InvalidArgumentException('Identifiant produit invalide.');
        }

        $produit = Produit::find($id);
        if ($produit === null) {
            throw new InvalidArgumentException('Produit introuvable.');
        }

        return [
            'produit' => $produit,
            'medias'  => ProduitMedia::forProduit($id),
            'avis'    => Avis::forProduit($id),
        ];
    }

    /**
     * List available product categories with labels.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $authContext
     * @return array<string, mixed>
     */
    public function listCategories(array $params = [], array $authContext = []): array
    {
        $this->requireAuthenticated($authContext);

        return [
            'categories' => marketplace_produit_categories(),
            'active'     => Produit::categories(),
        ];
    }

    /**
     * List orders belonging to the authenticated user.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $authContext
     * @return array<string, mixed>
     */
    public function listOrders(array $params = [], array $authContext = []): array
    {
        $userId = $this->requireAuthenticated($authContext);

        $filters = [];
        if (isset($params['statut']) && is_string($params['statut']) && trim($params['statut']) !== '') {
            $filters['statut'] = trim($params['statut']);
        }

        $orders = Commande::forUser($userId, $filters);

        return [
            'orders' => $orders,
            'total'  => count($orders),
        ];
    }

    /**
     * Get order details, line items, and invoice for the authenticated user.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $authContext
     * @return array<string, mixed>
     */
    public function getOrder(array $params = [], array $authContext = []): array
    {
        $userId = $this->requireAuthenticated($authContext);

        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            throw new InvalidArgumentException('Identifiant de commande invalide.');
        }

        $order = Commande::findForUser($id, $userId);
        if ($order === null) {
            throw new InvalidArgumentException('Commande introuvable ou accès non autorisé.');
        }

        return [
            'order'   => $order,
            'lines'   => LigneCommande::forCommande($id),
            'facture' => Facture::findByCommande($id),
        ];
    }

    /**
     * List invoices belonging to the authenticated user's orders.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $authContext
     * @return array<string, mixed>
     */
    public function listInvoices(array $params = [], array $authContext = []): array
    {
        $userId = $this->requireAuthenticated($authContext);

        $orders = Commande::forUser($userId);
        $orderIds = array_map(static fn (array $row): int => (int) $row['id_cmd'], $orders);
        $factures = Facture::mapByCommandeIds($orderIds);

        return [
            'invoices' => array_values($factures),
            'total'    => count($factures),
        ];
    }

    /**
     * Create a product review for the authenticated user.
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $authContext
     * @return array<string, mixed>
     */
    public function createReview(array $params = [], array $authContext = []): array
    {
        $userId = $this->requireAuthenticated($authContext);

        $idProduit = isset($params['id_produit']) ? (int) $params['id_produit'] : 0;
        if ($idProduit <= 0 || !Produit::exists($idProduit)) {
            throw new InvalidArgumentException('Produit introuvable.');
        }

        $note = isset($params['note']) ? (int) $params['note'] : 0;
        $commentaire = isset($params['commentaire']) && is_string($params['commentaire'])
            ? trim($params['commentaire'])
            : '';

        $validationError = marketplace_validate_avis($note, $commentaire);
        if ($validationError !== null) {
            throw new InvalidArgumentException($validationError);
        }

        if (Avis::findByUserAndProduct($userId, $idProduit) !== null) {
            throw new InvalidArgumentException('Vous avez déjà publié un avis pour ce produit.');
        }

        $authorName = isset($authContext['username']) && is_string($authContext['username']) && trim($authContext['username']) !== ''
            ? trim($authContext['username'])
            : 'Utilisateur #' . $userId;

        $idAvis = Avis::create($idProduit, $userId, $authorName, $note, $commentaire);

        return [
            'id_avis'    => $idAvis,
            'id_produit' => $idProduit,
            'note'       => $note,
        ];
    }

    /**
     * Back Office: Marketplace KPIs and stock summary (admin only).
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $authContext
     * @return array<string, mixed>
     */
    public function dashboardStats(array $params = [], array $authContext = []): array
    {
        $this->requireAdmin($authContext);

        $from = isset($params['from']) && is_string($params['from']) && trim($params['from']) !== '' ? trim($params['from']) : null;
        $to = isset($params['to']) && is_string($params['to']) && trim($params['to']) !== '' ? trim($params['to']) : null;

        return [
            'kpis'             => Commande::statsKpis($from, $to),
            'orders_by_status' => Commande::countByStatus($from, $to),
            'stock_summary'    => Produit::stockSummary(),
            'low_stock'        => Produit::lowStock(),
            'invoices_count'   => Facture::countInPeriod($from, $to),
        ];
    }

    /**
     * Back Office: list all orders (admin only).
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $authContext
     * @return array<string, mixed>
     */
    public function adminListOrders(array $params = [], array $authContext = []): array
    {
        $this->requireAdmin($authContext);

        $status = isset($params['statut']) && is_string($params['statut']) && trim($params['statut']) !== ''
            ? trim($params['statut'])
            : null;

        $orders = Commande::all($status);

        return [
            'orders' => $orders,
            'total'  => count($orders),
        ];
    }

    /**
     * Back Office: update an order's status (admin only).
     *
     * @param array<string, mixed> $params
     * @param array<string, mixed> $authContext
     * @return array<string, mixed>
     */
    public function adminUpdateOrderStatus(array $params = [], array $authContext = []): array
    {
        $this->requireAdmin($authContext);

        $id = isset($params['id']) ? (int) $params['id'] : 0;
        $newStatus = isset($params['statut']) && is_string($params['statut']) ? trim($params['statut']) : '';

        if ($id <= 0 || $newStatus === '') {
            throw new InvalidArgumentException('Identifiant de commande et nouveau statut requis.');
        }

        $order = Commande::find($id);
        if ($order === null) {
            throw new InvalidArgumentException('Commande introuvable.');
        }

        $allowedNext = Commande::allowedNextStatuses((string) $order['statut']);
        if (!in_array($newStatus, $allowedNext, true)) {
            throw new InvalidArgumentException('Transition de statut non autorisée.');
        }

        $updated = Commande::updateStatus($id, $newStatus);

        return [
            'id_cmd'  => $id,
            'statut'  => $newStatus,
            'updated' => $updated,
        ];
    }

    /**
     * @param array<string, mixed> $authContext
     */
    private function requireAuthenticated(array $authContext): int
    {
        $userId = (int) ($authContext['user_id'] ?? 0);
        if (empty($authContext['authenticated']) || $userId <= 0) {
            throw new InvalidArgumentException('Contexte utilisateur authentifié requis.');
        }

        return $userId;
    }

    /**
     * @param array<string, mixed> $authContext
     */
    private function requireAdmin(array $authContext): void
    {
        $this->requireAuthenticated($authContext);

        $role = strtolower(trim((string) ($authContext['role'] ?? '')));
        $adminRole = defined('MARKETPLACE_ROLE_ADMIN') ? MARKETPLACE_ROLE_ADMIN : 'admin';
        if ($role !== $adminRole) {
            throw new InvalidArgumentException('Rôle administrateur requis.');
        }
    }
}
