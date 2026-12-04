<?php
include "header.php";

// Application logic.
$messages = $conn->query("SELECT * FROM contact_messages ORDER BY id DESC");
?>

<style>
    .page-container {
        padding: 40px 30px;
        max-width: 1200px;
        margin: 0 auto;
    }

    .page-header {
        margin-bottom: 25px;
    }

    .page-header h1 {
        font-family: 'Cinzel', serif;
        color: var(--gold-primary);
        font-size: 1.8rem;
    }

    .table-card {
        background: var(--bg-card);
        border: 1px solid var(--border-gold);
        border-radius: 10px;
        padding: 20px;
        backdrop-filter: blur(10px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5);
    }

    .table-responsive {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        text-align: left;
    }

    th, td {
        padding: 12px 15px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        font-size: 0.9rem;
    }

    th {
        color: var(--gold-light);
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.8rem;
        letter-spacing: 0.5px;
    }

    td {
        color: #ddd;
    }

    .msg-box {
        max-width: 300px;
        white-space: pre-wrap;
        line-height: 1.4;
        color: #bbb;
    }
</style>

<div class="page-container">
    <div class="page-header">
        <h1>Contact Messages</h1>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Sender Name</th>
                        <th>Email Address</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Received Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($messages && $messages->num_rows > 0): ?>
                        <?php while ($row = $messages->fetch_assoc()): ?>
                            <tr>
                                <td>#<?= $row['id']; ?></td>
                                <td style="color: #fff; font-weight: 600;"><?= htmlspecialchars($row['name']); ?></td>
                                <td><?= htmlspecialchars($row['email']); ?></td>
                                <td style="color: var(--gold-primary);"><?= htmlspecialchars($row['subject']); ?></td>
                                <td>
                                    <div class="msg-box"><?= htmlspecialchars($row['message']); ?></div>
                                </td>
                                <td><?= date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #777; padding: 20px;">No messages received yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
