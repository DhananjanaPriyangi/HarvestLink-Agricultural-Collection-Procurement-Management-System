<?php
/**
 * includes/lang/en_payouts.php
 * Interface text for the Monthly Payout page (merged automatically by includes/lang/en.php).
 * %s marks a place where a value is filled in.
 */
return [
    'payouts.title'       => 'Monthly Payout',
    'payouts.intro'       => 'Each farmer\'s collections for the month are added up, their advances are taken off, and the accountant approves the list. A finalized month is locked. This page only records payments; it does not send any money.',

    'payouts.field_month' => 'Month',
    'payouts.btn_show'    => 'Show',

    'payouts.status_none'      => 'Not calculated',
    'payouts.status_draft'     => 'Draft',
    'payouts.status_approved'  => 'Approved',
    'payouts.status_finalized' => 'Finalized (locked)',
    'payouts.approved_by'      => 'Approved by %s',

    'payouts.sum_farmers' => 'Farmers',
    'payouts.sum_net'     => 'Net weight',
    'payouts.sum_gross'   => 'Gross value',
    'payouts.sum_taken'   => 'Advances taken off',
    'payouts.sum_pay'     => 'Total to pay',

    'payouts.btn_calculate'   => 'Calculate',
    'payouts.btn_recalculate' => 'Recalculate',
    'payouts.btn_approve'     => 'Approve this month',
    'payouts.btn_finalize'    => 'Finalize and lock',
    'payouts.btn_export'      => 'Download bank list (CSV)',

    'payouts.confirm_approve'  => 'Approve the payout for %s? The amounts are worked out once more and then frozen. They cannot be recalculated after this.',
    'payouts.confirm_finalize' => 'Finalize the payout for %s? The month will be locked and nothing in it can be changed again.',

    'payouts.note_none'     => 'Nothing has been calculated for this month yet. Press Calculate to add up each farmer\'s collections and advances.',
    'payouts.note_draft'    => 'This is a draft. You can recalculate it as often as you like. Approve it once the month is over and the list looks right.',
    'payouts.note_not_over' => 'This month is not over yet. It can be approved from %s.',
    'payouts.note_approved' => 'Approved. The amounts are frozen. Download the bank list, then finalize the month when the payments are done.',
    'payouts.note_finalized'=> 'This month is finalized and locked. Nothing in it can be changed.',
    'payouts.note_export'   => 'The bank list holds only farmers who are to be paid something.',
    'payouts.no_bank_count' => '%s farmer(s) to be paid have no bank details. Add them on the Farmers page before the bank transfer.',

    'payouts.list_title'  => 'Payout list for %s',
    'payouts.col_code'    => 'Farmer ID',
    'payouts.col_name'    => 'Name',
    'payouts.col_net'     => 'Net weight',
    'payouts.col_gross'   => 'Gross value',
    'payouts.col_taken'   => 'Advances taken off',
    'payouts.col_pay'     => 'Amount to pay',
    'payouts.col_actions' => 'Details',
    'payouts.act_details' => 'Batches',
    'payouts.no_bank'     => 'No bank details',
    'payouts.total'       => 'Total',

    'payouts.detail_title'=> 'Batches for %s, %s',
    'payouts.col_date'    => 'Date',
    'payouts.col_crop'    => 'Crop',
    'payouts.col_cond'    => 'Condition',
    'payouts.col_rate'    => 'Rate per kg',
    'payouts.col_value'   => 'Value',
    'payouts.cond_fresh'  => 'Fresh',
    'payouts.cond_dried'  => 'Dried',
    'payouts.detail_sum'  => 'Gross %s, advances taken off %s, amount to pay %s',
    'payouts.detail_close'=> 'Close',

    'payouts.calculated'  => 'Payout for %s calculated for %s farmer(s).',
    'payouts.approved'    => 'Payout for %s approved.',
    'payouts.finalized'   => 'Payout for %s finalized and locked.',
    'payouts.form_expired'=> 'The page expired. Please try again.',
    'payouts.err_month'   => 'That is not a month this page can use.',
    'payouts.err_locked'  => 'That month is already approved, so it cannot be recalculated.',
    'payouts.err_nothing' => 'There are no collections in that month yet.',
    'payouts.err_not_over'=> 'A month can only be approved after it is over.',
    'payouts.err_not_draft'    => 'Only a calculated draft can be approved.',
    'payouts.err_not_approved' => 'Only an approved month can be finalized.',
    'payouts.err_action'  => 'That action is not known.',
    'payouts.err_export'  => 'The bank list is only available once the month is approved.',
];
