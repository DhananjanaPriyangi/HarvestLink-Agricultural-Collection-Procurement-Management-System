<?php
/**
 * includes/lang/en_advances.php
 * Interface text for the Advances page (merged automatically by includes/lang/en.php).
 * %s marks a place where a value is filled in.
 */
return [
    'advances.title'      => 'Advances',
    'advances.intro'      => 'Record cash or fertilizer given to a farmer in advance. The amount is taken off the farmer\'s pay at the monthly payout. Advances are never edited or deleted.',
    'advances.outstanding'=> 'Outstanding: %s',

    'advances.search'     => 'Search farmers',
    'advances.search_ph'  => 'Name or farmer ID',
    'advances.empty'      => 'No farmers match.',
    'advances.col_code'   => 'Farmer ID',
    'advances.col_name'   => 'Name',
    'advances.col_advanced' => 'Advanced',
    'advances.col_recovered'=> 'Taken off',
    'advances.col_balance'=> 'Balance owed',
    'advances.col_actions'=> 'Actions',
    'advances.act_history'=> 'History',

    'advances.form_title' => 'Record an advance',
    'advances.field_farmer' => 'Farmer',
    'advances.choose_farmer'=> 'Choose a farmer',
    'advances.field_type' => 'Type',
    'advances.type_cash'  => 'Cash',
    'advances.type_fertilizer' => 'Fertilizer',
    'advances.field_amount'=> 'Amount (Rs.)',
    'advances.field_date' => 'Date given',
    'advances.field_notes'=> 'Notes',
    'advances.hint_notes' => 'Optional. For example: Urea 4 bags.',
    'advances.balance_now'=> 'Current balance: %s. After this advance: %s.',
    'advances.btn_save'   => 'Save advance',

    'advances.history_title' => 'Advances for %s',
    'advances.history_close' => 'Close',
    'advances.history_empty' => 'No advances recorded for this farmer.',
    'advances.history_sum'=> 'Advanced %s, taken off %s, balance %s',
    'advances.col_date'   => 'Date',
    'advances.col_type'   => 'Type',
    'advances.col_amount' => 'Amount',
    'advances.col_notes'  => 'Notes',
    'advances.col_by'     => 'Recorded by',

    'advances.saved'      => 'Advance of %s recorded for %s. Balance owed is now %s.',
    'advances.form_expired'=> 'The form expired. Please try again.',
    'advances.err_farmer' => 'Choose an active farmer.',
    'advances.err_type'   => 'Choose cash or fertilizer.',
    'advances.err_amount' => 'Enter an amount above 0, up to Rs. %s, with up to 2 decimals.',
    'advances.err_date'   => 'Enter a real date that is not in the future and not more than %s days ago.',
    'advances.err_month_closed' => 'The payout for that month is already finalized, so no advance can be added to it.',
    'advances.err_notes'  => 'The notes are too long (255 characters at most).',
];
