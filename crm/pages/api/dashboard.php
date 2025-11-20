<?php
/**
 * Dashboard API - Returns dashboard data via AJAX
 */
require_once '../../includes/db.php';
requireLogin();

header('Content-Type: application/json');

if (!isAdmin()) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

try {
    // Get date ranges
    $current_month_start = date('Y-m-01');
    $current_month_end = date('Y-m-d');
    $current_year_start = date('Y-01-01');
    $current_year_end = date('Y-m-d');
    
    // Total Expenses (MTD)
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE expense_date >= ? AND expense_date <= ?");
    $stmt->execute([$current_month_start, $current_month_end]);
    $total_mtd = $stmt->fetchColumn();
    
    // Total Expenses (YTD)
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE expense_date >= ? AND expense_date <= ?");
    $stmt->execute([$current_year_start, $current_year_end]);
    $total_ytd = $stmt->fetchColumn();
    
    // Pending Expenses
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as count FROM expenses WHERE status = 'pending'");
    $stmt->execute();
    $pending_data = $stmt->fetch();
    
    // Approved Expenses
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total, COUNT(*) as count FROM expenses WHERE status = 'approved'");
    $stmt->execute();
    $approved_data = $stmt->fetch();
    
    // Monthly expenses (last 6 months)
    $monthly_expenses = [];
    for ($i = 5; $i >= 0; $i--) {
        $month_start = date('Y-m-01', strtotime("-$i months"));
        $month_end = date('Y-m-t', strtotime("-$i months"));
        $month_label = date('M Y', strtotime("-$i months"));
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE expense_date >= ? AND expense_date <= ?");
        $stmt->execute([$month_start, $month_end]);
        $monthly_expenses[] = [
            'month' => $month_label,
            'total' => floatval($stmt->fetchColumn())
        ];
    }
    
    // Category-wise spending
    $stmt = $pdo->prepare("SELECT ec.category_name, COALESCE(SUM(e.amount), 0) as total 
                           FROM expense_categories ec 
                           LEFT JOIN expenses e ON ec.id = e.category_id 
                           WHERE ec.status = 1 
                           GROUP BY ec.id, ec.category_name 
                           ORDER BY total DESC");
    $stmt->execute();
    $category_spending = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'total_mtd' => floatval($total_mtd),
            'total_ytd' => floatval($total_ytd),
            'pending' => [
                'amount' => floatval($pending_data['total']),
                'count' => intval($pending_data['count'])
            ],
            'approved' => [
                'amount' => floatval($approved_data['total']),
                'count' => intval($approved_data['count'])
            ],
            'monthly_expenses' => $monthly_expenses,
            'category_spending' => $category_spending
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}

