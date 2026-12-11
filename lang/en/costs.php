<?php

// Project costs: actual expenses and quoted × actual comparison (RF-111, RF-112, RN-046)
return [
    'fields' => [
        'description' => 'description',
        'cost_type' => 'cost type',
        'amount' => 'amount',
        'expense_date' => 'date',
        'document_number' => 'invoice or receipt',
        'supplier_id' => 'supplier',
        'budget_input_key' => 'budget input',
        'receipt' => 'receipt',
    ],
    'comparison_title' => 'Quoted × actual',
    'comparison_help' => 'Quoted: proposals selected in approved or closed quotations. Actual: recorded expenses. The two values are kept separate.',
    'quoted' => 'Quoted',
    'actual' => 'Actual',
    'actual_minus_quoted' => 'Actual − quoted',
    'items_subtotal' => 'Items subtotal',
    'total_with_extras' => 'Total (with freight and discount)',
    'totals_note' => 'The quoted total includes freight and discount from the proposals.',
    'expenses' => 'Actual expenses',
    'no_expenses' => 'No expenses recorded.',
    'new_expense' => 'Record expense',
    'add_expense' => 'Record expense',
    'receipt' => 'View receipt',
    'receipt_help' => 'Optional. JPG, PNG, WEBP or PDF up to 10 MB.',
    'confirm_delete_expense' => 'Delete this expense?',
    'expense_saved' => 'Expense recorded.',
    'expense_deleted' => 'Expense deleted.',
];
