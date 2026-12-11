<?php

// Custos da obra: despesas realizadas e comparação cotado × realizado (RF-111, RF-112, RN-046)
return [
    'fields' => [
        'description' => 'descrição',
        'cost_type' => 'tipo de custo',
        'amount' => 'valor',
        'expense_date' => 'data',
        'document_number' => 'nota fiscal ou recibo',
        'supplier_id' => 'fornecedor',
        'budget_input_key' => 'insumo do orçamento',
        'receipt' => 'comprovante',
    ],
    'comparison_title' => 'Cotado × realizado',
    'comparison_help' => 'Cotado: propostas escolhidas nas cotações aprovadas ou encerradas. Realizado: despesas lançadas. Os dois valores ficam separados.',
    'quoted' => 'Cotado',
    'actual' => 'Realizado',
    'actual_minus_quoted' => 'Realizado − cotado',
    'items_subtotal' => 'Subtotal dos itens',
    'total_with_extras' => 'Total (com frete e desconto)',
    'totals_note' => 'O cotado total inclui frete e desconto das propostas.',
    'expenses' => 'Despesas realizadas',
    'no_expenses' => 'Nenhuma despesa lançada.',
    'new_expense' => 'Lançar despesa',
    'add_expense' => 'Lançar despesa',
    'receipt' => 'Ver comprovante',
    'receipt_help' => 'Opcional. JPG, PNG, WEBP ou PDF até 10 MB.',
    'confirm_delete_expense' => 'Excluir esta despesa?',
    'expense_saved' => 'Despesa lançada.',
    'expense_deleted' => 'Despesa excluída.',
];
