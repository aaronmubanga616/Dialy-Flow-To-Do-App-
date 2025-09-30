<?php
// DailyFlowItems.php
require_once 'config.php';

class DailyFlowItems {
    private $pdo;
    
    public function __construct() {
        $this->pdo = DatabaseConfig::getConnection();
    }
    
    // Get user's list items
    public function getUserListItems($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT li.ListItemID, li.ListText, li.ListItemDone, li.ListItemPosition, li.ListItemColor, l.ListURL
                FROM list_items li 
                INNER JOIN lists l ON li.ListID = l.ListID 
                WHERE l.UserID = ? 
                ORDER BY li.ListItemPosition ASC
            ");
            $stmt->execute([$userId]);
            
            $items = [];
            while ($row = $stmt->fetch()) {
                $items[] = [
                    'id' => $row['ListItemID'],
                    'text' => $row['ListText'],
                    'done' => (bool)$row['ListItemDone'],
                    'position' => (int)$row['ListItemPosition'],
                    'color' => $this->getColorName($row['ListItemColor']),
                    'list_url' => $row['ListURL']
                ];
            }
            
            return ['success' => true, 'items' => $items];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Create a new list item
    public function createListItem($userId, $text, $color = 'blue') {
        try {
            // Get user's list ID
            $listId = $this->getUserListId($userId);
            if (!$listId) {
                return ['success' => false, 'message' => 'User list not found'];
            }
            
            // Get next position
            $stmt = $this->pdo->prepare("SELECT COALESCE(MAX(ListItemPosition), 0) + 1 as next_pos FROM list_items WHERE ListID = ?");
            $stmt->execute([$listId]);
            $nextPosition = $stmt->fetch()['next_pos'];
            
            $colorId = $this->getColorId($color);
            
            // Insert new item
            $stmt = $this->pdo->prepare("INSERT INTO list_items (ListID, ListText, ListItemDone, ListItemPosition, ListItemColor) VALUES (?, ?, 0, ?, ?)");
            $stmt->execute([$listId, $text, $nextPosition, $colorId]);
            
            $itemId = $this->pdo->lastInsertId();
            
            return [
                'success' => true, 
                'message' => 'Item created successfully',
                'item' => [
                    'id' => $itemId,
                    'text' => $text,
                    'done' => false,
                    'position' => $nextPosition,
                    'color' => $color
                ]
            ];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Update list item text
    public function updateListItem($userId, $itemId, $text) {
        try {
            // Verify user owns this item
            if (!$this->userOwnsItem($userId, $itemId)) {
                return ['success' => false, 'message' => 'Unauthorized'];
            }
            
            $stmt = $this->pdo->prepare("UPDATE list_items SET ListText = ? WHERE ListItemID = ?");
            $stmt->execute([$text, $itemId]);
            
            return ['success' => true, 'message' => 'Item updated successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Toggle item done status
    public function toggleItemDone($userId, $itemId) {
        try {
            if (!$this->userOwnsItem($userId, $itemId)) {
                return ['success' => false, 'message' => 'Unauthorized'];
            }
            
            $stmt = $this->pdo->prepare("UPDATE list_items SET ListItemDone = 1 - ListItemDone WHERE ListItemID = ?");
            $stmt->execute([$itemId]);
            
            // Get new status
            $stmt = $this->pdo->prepare("SELECT ListItemDone FROM list_items WHERE ListItemID = ?");
            $stmt->execute([$itemId]);
            $done = (bool)$stmt->fetch()['ListItemDone'];
            
            return ['success' => true, 'message' => 'Item status updated', 'done' => $done];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Delete list item
    public function deleteListItem($userId, $itemId) {
        try {
            if (!$this->userOwnsItem($userId, $itemId)) {
                return ['success' => false, 'message' => 'Unauthorized'];
            }
            
            // Get item position for reordering
            $stmt = $this->pdo->prepare("SELECT ListItemPosition, ListID FROM list_items WHERE ListItemID = ?");
            $stmt->execute([$itemId]);
            $item = $stmt->fetch();
            
            if (!$item) {
                return ['success' => false, 'message' => 'Item not found'];
            }
            
            // Delete the item
            $stmt = $this->pdo->prepare("DELETE FROM list_items WHERE ListItemID = ?");
            $stmt->execute([$itemId]);
            
            // Reorder remaining items
            $stmt = $this->pdo->prepare("UPDATE list_items SET ListItemPosition = ListItemPosition - 1 WHERE ListID = ? AND ListItemPosition > ?");
            $stmt->execute([$item['ListID'], $item['ListItemPosition']]);
            
            return ['success' => true, 'message' => 'Item deleted successfully'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Change item color
    public function changeItemColor($userId, $itemId, $color) {
        try {
            if (!$this->userOwnsItem($userId, $itemId)) {
                return ['success' => false, 'message' => 'Unauthorized'];
            }
            
            $colorId = $this->getColorId($color);
            
            $stmt = $this->pdo->prepare("UPDATE list_items SET ListItemColor = ? WHERE ListItemID = ?");
            $stmt->execute([$colorId, $itemId]);
            
            return ['success' => true, 'message' => 'Item color updated'];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Reorder items (drag and drop)
    public function reorderItems($userId, $itemId, $newPosition) {
        try {
            if (!$this->userOwnsItem($userId, $itemId)) {
                return ['success' => false, 'message' => 'Unauthorized'];
            }
            
            // Get current item info
            $stmt = $this->pdo->prepare("SELECT ListItemPosition, ListID FROM list_items WHERE ListItemID = ?");
            $stmt->execute([$itemId]);
            $item = $stmt->fetch();
            
            if (!$item) {
                return ['success' => false, 'message' => 'Item not found'];
            }
            
            $oldPosition = $item['ListItemPosition'];
            $listId = $item['ListID'];
            
            $this->pdo->beginTransaction();
            
            if ($newPosition > $oldPosition) {
                // Moving down: shift items up
                $stmt = $this->pdo->prepare("UPDATE list_items SET ListItemPosition = ListItemPosition - 1 WHERE ListID = ? AND ListItemPosition > ? AND ListItemPosition <= ?");
                $stmt->execute([$listId, $oldPosition, $newPosition]);
            } else {
                // Moving up: shift items down
                $stmt = $this->pdo->prepare("UPDATE list_items SET ListItemPosition = ListItemPosition + 1 WHERE ListID = ? AND ListItemPosition >= ? AND ListItemPosition < ?");
                $stmt->execute([$listId, $newPosition, $oldPosition]);
            }
            
            // Update the moved item
            $stmt = $this->pdo->prepare("UPDATE list_items SET ListItemPosition = ? WHERE ListItemID = ?");
            $stmt->execute([$newPosition, $itemId]);
            
            $this->pdo->commit();
            
            return ['success' => true, 'message' => 'Items reordered successfully'];
            
        } catch (PDOException $e) {
            $this->pdo->rollback();
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Get shared list items (public view)
    public function getSharedListItems($listUrl) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT li.ListText, li.ListItemDone, li.ListItemPosition, li.ListItemColor
                FROM list_items li 
                INNER JOIN lists l ON li.ListID = l.ListID 
                WHERE l.ListURL = ? 
                ORDER BY li.ListItemPosition ASC
            ");
            $stmt->execute([$listUrl]);
            
            $items = [];
            while ($row = $stmt->fetch()) {
                $items[] = [
                    'text' => $row['ListText'],
                    'done' => (bool)$row['ListItemDone'],
                    'position' => (int)$row['ListItemPosition'],
                    'color' => $this->getColorName($row['ListItemColor'])
                ];
            }
            
            return ['success' => true, 'items' => $items];
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Get user's list share URL
    public function getShareUrl($userId) {
        try {
            $stmt = $this->pdo->prepare("SELECT ListURL FROM lists WHERE UserID = ?");
            $stmt->execute([$userId]);
            
            $result = $stmt->fetch();
            if ($result) {
                return ['success' => true, 'url' => $result['ListURL']];
            } else {
                return ['success' => false, 'message' => 'List not found'];
            }
            
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
    
    // Helper methods
    private function getUserListId($userId) {
        $stmt = $this->pdo->prepare("SELECT ListID FROM lists WHERE UserID = ? LIMIT 1");
        $stmt->execute([$userId]);
        $result = $stmt->fetch();
        return $result ? $result['ListID'] : null;
    }
    
    private function userOwnsItem($userId, $itemId) {
        $stmt = $this->pdo->prepare("
            SELECT 1 FROM list_items li 
            INNER JOIN lists l ON li.ListID = l.ListID 
            WHERE li.ListItemID = ? AND l.UserID = ?
        ");
        $stmt->execute([$itemId, $userId]);
        return $stmt->rowCount() > 0;
    }
    
    private function getColorId($colorName) {
        $colors = [
            'red' => 1,
            'orange' => 2,
            'yellow' => 3,
            'green' => 4,
            'blue' => 5,
            'purple' => 6,
            'pink' => 7,
            'gray' => 8
        ];
        return $colors[$colorName] ?? 5; // Default to blue
    }
    
    private function getColorName($colorId) {
        $colors = [
            1 => 'red',
            2 => 'orange',
            3 => 'yellow',
            4 => 'green',
            5 => 'blue',
            6 => 'purple',
            7 => 'pink',
            8 => 'gray'
        ];
        return $colors[$colorId] ?? 'blue';
    }
}
?>