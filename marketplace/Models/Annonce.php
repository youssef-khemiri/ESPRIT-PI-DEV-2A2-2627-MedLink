<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * Publications de vente proposées par les utilisateurs (table `annonce`).
 * Une publication n'apparaît au catalogue qu'après validation par un administrateur :
 * elle devient alors un produit (`annonce.id_prod`).
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/Produit.php';
require_once __DIR__ . '/ProduitMedia.php';

final class Annonce
{
    private static function db(): PDO
    {
        static $ready = false;
        $pdo = MarketplaceConfig::getConnexion();
        if (!$ready) {
            $pdo->exec("CREATE TABLE IF NOT EXISTS annonce (
    id_annonce INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    nom VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    prix DECIMAL(10,3) NOT NULL,
    stock INT NOT NULL DEFAULT 1,
    categorie VARCHAR(255) NOT NULL,
    image VARCHAR(255) NOT NULL,
    telephone VARCHAR(30) NOT NULL,
    statut ENUM('en_attente','publiee','refusee') NOT NULL DEFAULT 'en_attente',
    id_prod INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_annonce_statut (statut, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $ready = true;
        }

        return $pdo;
    }

    public static function create(int $userId, array $a): void
    {
        self::db()->prepare(
            'INSERT INTO annonce (user_id, nom, description, prix, stock, categorie, image, telephone)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$userId, $a['nom_prod'], $a['description'], $a['prix'], $a['stock'], $a['categorie'], $a['image'], $a['telephone']]);
    }

    public static function forUser(int $userId): array
    {
        $s = self::db()->prepare(
            'SELECT a.*, p.id_prod AS produit_en_ligne FROM annonce a
             LEFT JOIN produit p ON p.id_prod = a.id_prod
             WHERE a.user_id = ? ORDER BY a.id_annonce DESC'
        );
        $s->execute([$userId]);

        return $s->fetchAll();
    }

    /** Toutes les publications, celles à valider en premier. */
    public static function all(): array
    {
        return self::db()->query(
            "SELECT a.*, p.id_prod AS produit_en_ligne, CONCAT(u.first_name, ' ', u.last_name) AS vendeur
             FROM annonce a
             LEFT JOIN produit p ON p.id_prod = a.id_prod
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.statut = 'en_attente' DESC, a.id_annonce DESC"
        )->fetchAll();
    }

    private static function find(int $id): ?array
    {
        $s = self::db()->prepare('SELECT * FROM annonce WHERE id_annonce = ?');
        $s->execute([$id]);

        return $s->fetch() ?: null;
    }

    /** Confirme une publication en attente : le produit est ajouté au catalogue. */
    public static function publish(int $id): bool
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $s = $pdo->prepare("SELECT * FROM annonce WHERE id_annonce = ? AND statut = 'en_attente' FOR UPDATE");
            $s->execute([$id]);
            $a = $s->fetch();
            if (!$a) {
                $pdo->rollBack();

                return false;
            }
            $produit = new Produit(0, $a['nom'], $a['description'], (float) $a['prix'], (int) $a['stock'], $a['categorie'], $a['image']);
            if (!$produit->create()) {
                throw new RuntimeException('Création du produit impossible.');
            }
            ProduitMedia::insert($produit->getIdProd(), $a['image'], 'image', 1);
            $pdo->prepare("UPDATE annonce SET statut = 'publiee', id_prod = ? WHERE id_annonce = ?")
                ->execute([$produit->getIdProd(), $id]);
            $pdo->commit();

            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[marketplace] publication: ' . $e->getMessage());

            return false;
        }
    }

    public static function refuse(int $id): bool
    {
        $s = self::db()->prepare("UPDATE annonce SET statut = 'refusee' WHERE id_annonce = ? AND statut = 'en_attente'");
        $s->execute([$id]);

        return $s->rowCount() === 1;
    }

    /** Supprime la publication, et le produit du catalogue si elle était en ligne. */
    public static function remove(int $id): bool
    {
        $a = self::find($id);
        if ($a === null) {
            return false;
        }
        if ($a['id_prod'] && Produit::exists((int) $a['id_prod'])) {
            Produit::remove((int) $a['id_prod']);
        } elseif ($a['statut'] !== 'publiee') {
            ProduitMedia::deleteFile($a['image']);
        }
        self::db()->prepare('DELETE FROM annonce WHERE id_annonce = ?')->execute([$id]);

        return true;
    }

    /** @return array{0:string,1:string} libellé et couleur de l'état */
    public static function etat(array $a): array
    {
        if ($a['statut'] === 'en_attente') {
            return ['En attente de confirmation', '#8A5A00'];
        }
        if ($a['statut'] === 'refusee') {
            return ['Refusée', '#B3261E'];
        }

        return $a['produit_en_ligne'] ? ['Publiée', '#16805E'] : ['Retirée du catalogue', '#526163'];
    }
}
