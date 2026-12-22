<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>List Post - GET Request JSON</title>
    <link rel="stylesheet" type="text/css" href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" />
</head>
<body>
<div class="container mt-4">
    <h1>List Post</h1>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <table class="table table-striped">
        <thead class="thead-dark">
            <tr>
                <th>ID</th>
                <th>User ID</th>
                <th>Title</th>
                <th>Status</th>
                <th>Content</th>
                <th>Created At</th>
                <th>Updated At</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($results)): ?>
                <?php foreach ($results as $result): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) ($result['id'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($result['user_id'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($result['title'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($result['status'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($result['content'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($result['created_at'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars((string) ($result['updated_at'] ?? '')); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center">Data post belum tersedia.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
