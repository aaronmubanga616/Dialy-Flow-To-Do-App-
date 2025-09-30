<?php
// shared.php - Public shared list viewer
require_once 'config.php';
require_once 'DailyFlowItems.php';

$listUrl = $_GET['list'] ?? '';
$items = [];
$error = '';

if ($listUrl) {
    $itemsClass = new DailyFlowItems();
    $result = $itemsClass->getSharedListItems($listUrl);
    
    if ($result['success']) {
        $items = $result['items'];
    } else {
        $error = 'List not found or is private.';
    }
} else {
    $error = 'No list specified.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $error ? 'List Not Found' : 'Shared DailyFlow List'; ?></title>
    <link rel="stylesheet" href="MainStyles.css">
    <style>
        .shared-header {
            text-align: center;
            padding: 20px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .shared-notice {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 2px dashed #ddd;
            text-align: center;
            color: #666;
        }
        .list-item {
            pointer-events: none; /* Disable interactions */
        }
        .item-controls {
            display: none; /* Hide edit controls */
        }
        .error-message {
            text-align: center;
            padding: 40px;
            color: #e74c3c;
            font-size: 18px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="shared-header">
            <h1>🎨 Shared DailyFlow</h1>
            <p>This list is shared in read-only mode</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message">
                <h2>⚠️ <?php echo htmlspecialchars($error); ?></h2>
                <p>The list you're looking for might have been removed or made private.</p>
                <a href="index.html" class="btn btn-primary" style="margin-top: 20px;">Create Your Own List</a>
            </div>
        <?php else: ?>
            <div class="shared-notice">
                📋 This is a shared list view. <a href="index.html">Create your own DailyFlow account</a> to make and edit lists.
            </div>
            
            <div class="list-container">
                <div class="list-items">
                    <?php if (empty($items)): ?>
                        <div style="text-align: center; padding: 40px; color: #999;">
                            This list is empty.
                        </div>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                            <div class="list-item color-<?php echo htmlspecialchars($item['color']); ?> <?php echo $item['done'] ? 'done' : ''; ?>">
                                <div class="list-item-text"><?php echo htmlspecialchars($item['text']); ?></div>
                                <div class="item-controls">
                                    <!-- Hidden in shared view -->
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <div style="text-align: center; margin-top: 30px; padding: 20px; border-top: 1px solid #eee;">
                    <p style="color: #666; margin-bottom: 15px;">Want to create your own lists?</p>
                    <a href="index.html" class="btn btn-primary">Get Started with DailyFlow</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>