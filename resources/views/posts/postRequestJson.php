<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <title>List Post - POST Request JSON</title>
    <link rel="stylesheet" type="text/css" href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" />
</head>
<body>
<div class="container mt-4">
    <h1>List Post</h1>
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php elseif (!empty($result)): ?>
        <table class="table table-striped">
            <tbody>
                <tr>
                    <td>ID</td>
                    <td><?php echo htmlspecialchars((string) ($result['id'] ?? '')); ?></td>
                </tr>
                <tr>
                    <td>User ID</td>
                    <td><?php echo htmlspecialchars((string) ($result['user_id'] ?? '')); ?></td>
                </tr>
                <tr>
                    <td>Title</td>
                    <td><?php echo htmlspecialchars((string) ($result['title'] ?? '')); ?></td>
                </tr>
                <tr>
                    <td>Content</td>
                    <td><?php echo htmlspecialchars((string) ($result['content'] ?? '')); ?></td>
                </tr>
                <tr>
                    <td>Status</td>
                    <td><?php echo htmlspecialchars((string) ($result['status'] ?? '')); ?></td>
                </tr>
                <tr>
                    <td>Created At</td>
                    <td><?php echo htmlspecialchars((string) ($result['created_at'] ?? '')); ?></td>
                </tr>
                <tr>
                    <td>Updated At</td>
                    <td><?php echo htmlspecialchars((string) ($result['updated_at'] ?? '')); ?></td>
                </tr>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-warning">Tidak ada data respons dari Web Service.</div>
    <?php endif; ?>
</div>
</body>
</html>
