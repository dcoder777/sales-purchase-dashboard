<?php

declare(strict_types=1);

require __DIR__ . '/db.php';

$flashMessage = null;
$flashError = null;

if ($dbConnectionError !== null) {
    $flashError = 'Database connection unavailable. Configure MySQL to enable data entry and analytics.';
}

if ($pdo !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $itemName = trim((string) ($_POST['item_name'] ?? ''));
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $amount = (float) ($_POST['amount'] ?? 0);
    $transactionDate = $_POST['transaction_date'] ?? '';

    $validType = in_array($type, ['sale', 'purchase'], true);
    $validDate = DateTime::createFromFormat('Y-m-d', $transactionDate) !== false;

    if (!$validType || $itemName === '' || $quantity <= 0 || $amount <= 0 || !$validDate) {
        $flashError = 'Please provide valid transaction details.';
    } else {
        $insertStatement = $pdo->prepare(
            'INSERT INTO transactions (type, item_name, quantity, amount, transaction_date)
             VALUES (:type, :item_name, :quantity, :amount, :transaction_date)'
        );

        $insertStatement->execute([
            ':type' => $type,
            ':item_name' => $itemName,
            ':quantity' => $quantity,
            ':amount' => $amount,
            ':transaction_date' => $transactionDate,
        ]);

        $flashMessage = 'Transaction saved successfully.';
    }
}

$kpis = [
    'total_sales' => 0,
    'total_purchases' => 0,
    'units_sold' => 0,
    'total_transactions' => 0,
];
$dailyTrends = [];
$monthlyTrends = [];
$bestSellingItems = [];

if ($pdo !== null) {
    $kpiQuery = $pdo->query(
        "SELECT
            COALESCE(SUM(CASE WHEN type = 'sale' THEN amount END), 0) AS total_sales,
            COALESCE(SUM(CASE WHEN type = 'purchase' THEN amount END), 0) AS total_purchases,
            COALESCE(SUM(CASE WHEN type = 'sale' THEN quantity END), 0) AS units_sold,
            COUNT(*) AS total_transactions
         FROM transactions"
    );
    $kpis = $kpiQuery->fetch();

    $dailyTrendsStatement = $pdo->query(
        "SELECT
            transaction_date,
            COALESCE(SUM(CASE WHEN type = 'sale' THEN amount END), 0) AS sales_total,
            COALESCE(SUM(CASE WHEN type = 'purchase' THEN amount END), 0) AS purchase_total
         FROM transactions
         GROUP BY transaction_date
         ORDER BY transaction_date ASC"
    );
    $dailyTrends = $dailyTrendsStatement->fetchAll();

    $monthlyTrendsStatement = $pdo->query(
        "SELECT
            DATE_FORMAT(transaction_date, '%Y-%m') AS month,
            COALESCE(SUM(CASE WHEN type = 'sale' THEN amount END), 0) AS sales_total,
            COALESCE(SUM(CASE WHEN type = 'purchase' THEN amount END), 0) AS purchase_total
         FROM transactions
         GROUP BY month
         ORDER BY month ASC"
    );
    $monthlyTrends = $monthlyTrendsStatement->fetchAll();

    $bestSellingStatement = $pdo->query(
        "SELECT
            item_name,
            SUM(quantity) AS quantity_sold,
            SUM(amount) AS revenue
         FROM transactions
         WHERE type = 'sale'
         GROUP BY item_name
         ORDER BY quantity_sold DESC
         LIMIT 5"
    );
    $bestSellingItems = $bestSellingStatement->fetchAll();
}

$grossMargin = (float) $kpis['total_sales'] - (float) $kpis['total_purchases'];

$dailyLabels = array_map(static fn(array $row): string => $row['transaction_date'], $dailyTrends);
$dailySales = array_map(static fn(array $row): float => (float) $row['sales_total'], $dailyTrends);
$dailyPurchases = array_map(static fn(array $row): float => (float) $row['purchase_total'], $dailyTrends);

$monthlyLabels = array_map(static fn(array $row): string => $row['month'], $monthlyTrends);
$monthlySales = array_map(static fn(array $row): float => (float) $row['sales_total'], $monthlyTrends);
$monthlyPurchases = array_map(static fn(array $row): float => (float) $row['purchase_total'], $monthlyTrends);

$topItemLabels = array_map(static fn(array $row): string => $row['item_name'], $bestSellingItems);
$topItemQuantities = array_map(static fn(array $row): int => (int) $row['quantity_sold'], $bestSellingItems);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sales vs Purchase Dashboard</title>
    <link rel="stylesheet" href="styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>
</head>
<body>
    <main class="container">
        <header class="header">
            <h1>Sales vs Purchase Dashboard</h1>
            <p>Track performance with daily and monthly analytics.</p>
        </header>

        <?php if ($flashMessage !== null): ?>
            <div class="alert success"><?= htmlspecialchars($flashMessage) ?></div>
        <?php endif; ?>

        <?php if ($flashError !== null): ?>
            <div class="alert error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <section class="kpi-grid">
            <article class="kpi-card">
                <span>Total Sales</span>
                <h2>$<?= number_format((float) $kpis['total_sales'], 2) ?></h2>
            </article>
            <article class="kpi-card">
                <span>Total Purchases</span>
                <h2>$<?= number_format((float) $kpis['total_purchases'], 2) ?></h2>
            </article>
            <article class="kpi-card">
                <span>Gross Margin</span>
                <h2>$<?= number_format($grossMargin, 2) ?></h2>
            </article>
            <article class="kpi-card">
                <span>Units Sold</span>
                <h2><?= number_format((float) $kpis['units_sold']) ?></h2>
            </article>
        </section>

        <section class="panel">
            <h3>Add transaction</h3>
            <form method="post" class="form-grid">
                <fieldset class="form-fields" <?= $pdo === null ? "disabled" : ""; ?>>
                <label>
                    Type
                    <select name="type" required>
                        <option value="sale">Sale</option>
                        <option value="purchase">Purchase</option>
                    </select>
                </label>
                <label>
                    Item name
                    <input name="item_name" type="text" maxlength="120" required>
                </label>
                <label>
                    Quantity
                    <input name="quantity" type="number" min="1" step="1" required>
                </label>
                <label>
                    Amount
                    <input name="amount" type="number" min="0.01" step="0.01" required>
                </label>
                <label>
                    Date
                    <input name="transaction_date" type="date" required>
                </label>
                <button type="submit">Save</button>
                            </fieldset>
            </form>
        </section>

        <section class="chart-grid">
            <article class="panel">
                <h3>Daily Sales vs Purchases</h3>
                <canvas id="dailyChart"></canvas>
            </article>
            <article class="panel">
                <h3>Monthly Sales vs Purchases</h3>
                <canvas id="monthlyChart"></canvas>
            </article>
            <article class="panel full-width">
                <h3>Best-Selling Items</h3>
                <canvas id="topItemsChart"></canvas>
            </article>
        </section>
    </main>

    <script>
        const chartDefaults = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { labels: { color: '#334155' } }
            },
            scales: {
                x: { ticks: { color: '#64748b' }, grid: { color: 'rgba(148,163,184,0.2)' } },
                y: { ticks: { color: '#64748b' }, grid: { color: 'rgba(148,163,184,0.2)' } }
            }
        };

        new Chart(document.getElementById('dailyChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode($dailyLabels, JSON_THROW_ON_ERROR) ?>,
                datasets: [
                    {
                        label: 'Sales',
                        data: <?= json_encode($dailySales, JSON_THROW_ON_ERROR) ?>,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37,99,235,0.12)',
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: 'Purchases',
                        data: <?= json_encode($dailyPurchases, JSON_THROW_ON_ERROR) ?>,
                        borderColor: '#dc2626',
                        backgroundColor: 'rgba(220,38,38,0.12)',
                        tension: 0.3,
                        fill: true
                    }
                ]
            },
            options: chartDefaults
        });

        new Chart(document.getElementById('monthlyChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($monthlyLabels, JSON_THROW_ON_ERROR) ?>,
                datasets: [
                    {
                        label: 'Sales',
                        data: <?= json_encode($monthlySales, JSON_THROW_ON_ERROR) ?>,
                        backgroundColor: '#0ea5e9'
                    },
                    {
                        label: 'Purchases',
                        data: <?= json_encode($monthlyPurchases, JSON_THROW_ON_ERROR) ?>,
                        backgroundColor: '#f97316'
                    }
                ]
            },
            options: chartDefaults
        });

        new Chart(document.getElementById('topItemsChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($topItemLabels, JSON_THROW_ON_ERROR) ?>,
                datasets: [
                    {
                        label: 'Quantity Sold',
                        data: <?= json_encode($topItemQuantities, JSON_THROW_ON_ERROR) ?>,
                        backgroundColor: ['#22c55e', '#3b82f6', '#a855f7', '#eab308', '#ef4444']
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    </script>
</body>
</html>
