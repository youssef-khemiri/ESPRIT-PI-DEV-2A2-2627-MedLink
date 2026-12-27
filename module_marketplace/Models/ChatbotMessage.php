<?php
defined('MARKETPLACE_ENTRY') || exit('Accès direct interdit.');
/**
 * ChatbotMessage model.
 *
 * Persists chatbot conversation turns in `chatbot_messages` using PDO prepared
 * statements, scoped by the session conversation id.
 */

require_once __DIR__ . '/../config.php';

final class ChatbotMessage
{
    private const SESSION_CONV_KEY = 'chatbot_conversation_id';

    /**
     * Get or initialize the current session's conversation id.
     */
    public static function conversationId(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return 'default';
        }

        $id = $_SESSION[self::SESSION_CONV_KEY] ?? null;
        if (is_string($id) && preg_match('/^[a-f0-9]{16,64}$/', $id) === 1) {
            return $id;
        }

        try {
            $id = bin2hex(random_bytes(16));
        } catch (Throwable) {
            $id = uniqid('conv_', false);
        }

        $_SESSION[self::SESSION_CONV_KEY] = $id;

        return $id;
    }

    /**
     * List all messages of a conversation for a specific user in chronological order.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listByConversation(string $conversationId, ?int $idUser = null): array
    {
        if ($idUser === null || $idUser <= 0) {
            return [];
        }

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_message, id_user, id_conversation, role, contenu, created_at, edited_at
             FROM chatbot_messages
             WHERE id_user = :id_user AND id_conversation = :conv
             ORDER BY id_message ASC'
        );
        $stmt->execute([
            ':id_user' => $idUser,
            ':conv'    => $conversationId,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Find a single message inside a user's conversation.
     *
     * @return array<string, mixed>|null
     */
    public static function findInConversation(int $idMessage, string $conversationId, ?int $idUser = null): ?array
    {
        if ($idUser === null || $idUser <= 0) {
            return null;
        }

        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT id_message, id_user, id_conversation, role, contenu, created_at, edited_at
             FROM chatbot_messages
             WHERE id_message = :id_message AND id_user = :id_user AND id_conversation = :conv'
        );
        $stmt->execute([
            ':id_message' => $idMessage,
            ':id_user'    => $idUser,
            ':conv'       => $conversationId,
        ]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Return history formatted for Chatbot::reply() up to (but excluding) a message id.
     *
     * @return array<int, array{role: string, content: string}>
     */
    public static function historyBefore(int $idMessage, string $conversationId, int $limit = 10, ?int $idUser = null): array
    {
        if ($idUser === null || $idUser <= 0) {
            return [];
        }

        $limit = max(1, min(30, $limit));
        $stmt = MarketplaceConfig::getConnexion()->prepare(
            'SELECT role, contenu
             FROM chatbot_messages
             WHERE id_user = :id_user AND id_conversation = :conv AND id_message < :id_message
             ORDER BY id_message DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':id_user', $idUser, PDO::PARAM_INT);
        $stmt->bindValue(':conv', $conversationId, PDO::PARAM_STR);
        $stmt->bindValue(':id_message', $idMessage, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = array_reverse($stmt->fetchAll());
        $history = [];
        foreach ($rows as $row) {
            $history[] = [
                'role'    => ($row['role'] ?? '') === 'bot' ? 'assistant' : 'user',
                'content' => (string) ($row['contenu'] ?? ''),
            ];
        }

        return $history;
    }

    /**
     * Insert a message scoped to a user and return the stored row.
     *
     * @return array<string, mixed>
     */
    public static function insert(string $conversationId, string $role, string $contenu, ?int $idUser = null): array
    {
        $role = $role === 'user' ? 'user' : 'bot';
        $pdo = MarketplaceConfig::getConnexion();
        $stmt = $pdo->prepare(
            'INSERT INTO chatbot_messages (id_user, id_conversation, role, contenu)
             VALUES (:id_user, :conv, :role, :contenu)'
        );
        if ($idUser !== null && $idUser > 0) {
            $stmt->bindValue(':id_user', $idUser, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':id_user', null, PDO::PARAM_NULL);
        }
        $stmt->bindValue(':conv', $conversationId, PDO::PARAM_STR);
        $stmt->bindValue(':role', $role, PDO::PARAM_STR);
        $stmt->bindValue(':contenu', $contenu, PDO::PARAM_STR);
        $stmt->execute();

        $id = (int) $pdo->lastInsertId();
        $row = ($idUser !== null && $idUser > 0)
            ? self::findInConversation($id, $conversationId, $idUser)
            : null;

        return $row ?? [
            'id_message'      => $id,
            'id_user'         => $idUser,
            'id_conversation' => $conversationId,
            'role'            => $role,
            'contenu'         => $contenu,
            'created_at'      => date('Y-m-d H:i:s'),
            'edited_at'       => null,
        ];
    }

    /**
     * Update a user message and delete every subsequent message in that user's conversation.
     *
     * @return array<string, mixed>|null Updated message row, or null when missing/not owned/not user
     */
    public static function updateAndTruncateAfter(int $idMessage, string $conversationId, string $newContent, ?int $idUser = null): ?array
    {
        if ($idUser === null || $idUser <= 0) {
            return null;
        }

        $pdo = MarketplaceConfig::getConnexion();
        $pdo->beginTransaction();

        try {
            $existing = self::findInConversation($idMessage, $conversationId, $idUser);
            if ($existing === null || ($existing['role'] ?? '') !== 'user') {
                $pdo->rollBack();
                return null;
            }

            $update = $pdo->prepare(
                'UPDATE chatbot_messages
                 SET contenu = :contenu, edited_at = CURRENT_TIMESTAMP
                 WHERE id_message = :id_message AND id_user = :id_user AND id_conversation = :conv'
            );
            $update->execute([
                ':contenu'    => $newContent,
                ':id_message' => $idMessage,
                ':id_user'    => $idUser,
                ':conv'       => $conversationId,
            ]);

            $deleteAfter = $pdo->prepare(
                'DELETE FROM chatbot_messages
                 WHERE id_user = :id_user AND id_conversation = :conv AND id_message > :id_message'
            );
            $deleteAfter->execute([
                ':id_user'    => $idUser,
                ':conv'       => $conversationId,
                ':id_message' => $idMessage,
            ]);

            $pdo->commit();

            return self::findInConversation($idMessage, $conversationId, $idUser);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Delete a user message and the bot reply immediately following it (owned by user).
     *
     * @return array<int, int>|null Deleted message ids, or null when missing/not owned/not user
     */
    public static function deleteUserWithFollowingBot(int $idMessage, string $conversationId, ?int $idUser = null): ?array
    {
        if ($idUser === null || $idUser <= 0) {
            return null;
        }

        $pdo = MarketplaceConfig::getConnexion();
        $pdo->beginTransaction();

        try {
            $existing = self::findInConversation($idMessage, $conversationId, $idUser);
            if ($existing === null || ($existing['role'] ?? '') !== 'user') {
                $pdo->rollBack();
                return null;
            }

            $deletedIds = [$idMessage];

            $nextStmt = $pdo->prepare(
                'SELECT id_message, role
                 FROM chatbot_messages
                 WHERE id_user = :id_user AND id_conversation = :conv AND id_message > :id_message
                 ORDER BY id_message ASC
                 LIMIT 1'
            );
            $nextStmt->execute([
                ':id_user'    => $idUser,
                ':conv'       => $conversationId,
                ':id_message' => $idMessage,
            ]);
            $next = $nextStmt->fetch();

            if (is_array($next) && ($next['role'] ?? '') === 'bot') {
                $deletedIds[] = (int) $next['id_message'];
            }

            $placeholders = [];
            $params = [':id_user' => $idUser, ':conv' => $conversationId];
            foreach ($deletedIds as $idx => $mid) {
                $key = ':id' . $idx;
                $placeholders[] = $key;
                $params[$key] = $mid;
            }

            $delStmt = $pdo->prepare(
                'DELETE FROM chatbot_messages
                 WHERE id_user = :id_user AND id_conversation = :conv AND id_message IN (' . implode(', ', $placeholders) . ')'
            );
            $delStmt->execute($params);

            $pdo->commit();

            return $deletedIds;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
