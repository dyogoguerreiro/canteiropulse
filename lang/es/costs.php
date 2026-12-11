<?php

// Costos de la obra: gastos realizados y comparación cotizado × realizado (RF-111, RF-112, RN-046)
return [
    'fields' => [
        'description' => 'descripción',
        'cost_type' => 'tipo de costo',
        'amount' => 'valor',
        'expense_date' => 'fecha',
        'document_number' => 'factura o recibo',
        'supplier_id' => 'proveedor',
        'budget_input_key' => 'insumo del presupuesto',
        'receipt' => 'comprobante',
    ],
    'comparison_title' => 'Cotizado × realizado',
    'comparison_help' => 'Cotizado: propuestas elegidas en cotizaciones aprobadas o cerradas. Realizado: gastos registrados. Los dos valores se mantienen separados.',
    'quoted' => 'Cotizado',
    'actual' => 'Realizado',
    'actual_minus_quoted' => 'Realizado − cotizado',
    'items_subtotal' => 'Subtotal de los ítems',
    'total_with_extras' => 'Total (con flete y descuento)',
    'totals_note' => 'El total cotizado incluye flete y descuento de las propuestas.',
    'expenses' => 'Gastos realizados',
    'no_expenses' => 'Ningún gasto registrado.',
    'new_expense' => 'Registrar gasto',
    'add_expense' => 'Registrar gasto',
    'receipt' => 'Ver comprobante',
    'receipt_help' => 'Opcional. JPG, PNG, WEBP o PDF hasta 10 MB.',
    'confirm_delete_expense' => '¿Eliminar este gasto?',
    'expense_saved' => 'Gasto registrado.',
    'expense_deleted' => 'Gasto eliminado.',
];
