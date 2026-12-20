<?php
/**
 * "Record payment" window, shared by several pages. Open it with a button that has:
 * data-bs-toggle="modal" data-bs-target="#paymentModal"
 * data-fill-bill_id, data-fill-amount (the balance), data-fill-label
 */
?>
<div class="modal fade" id="paymentModal" tabindex="-1" aria-labelledby="paymentTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="payment_save.php" enctype="multipart/form-data">
            <div class="modal-header">
                <h2 id="paymentTitle">Record payment</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="back" value="<?= e(current_page()) ?>">
                <input type="hidden" name="bill_id">
                <p class="mb-3"><strong data-show="label"></strong><br>
                    <span class="muted">Balance: ₱<span data-show="amount"></span></span></p>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label" for="payAmount">Amount paid (₱)</label>
                        <input class="form-control" id="payAmount" name="amount" type="number" step="0.01" min="0.01"
                               data-max="amount" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="payDate">Payment date</label>
                        <input class="form-control" id="payDate" name="payment_date" type="date"
                               value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="payMethod">Method</label>
                        <select class="form-select" id="payMethod" name="method">
                            <?php foreach (PAYMENT_METHODS as $method): ?><option><?= $method ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="payInvoice">Cash Invoice No.</label>
                        <input class="form-control" id="payInvoice" name="cash_invoice_no" inputmode="numeric" maxlength="7"
                               pattern="[0-9]{7}" title="Enter all 7 digits, including zeros in front" placeholder="0000123" autocomplete="off" required>
                        <div class="form-text">7 digits, from the paper invoice.</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="payNotes">Notes</label>
                        <input class="form-control" id="payNotes" name="notes" maxlength="255" placeholder="Optional">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="payReceipt">Receipt</label>
                        <input class="form-control" id="payReceipt" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf">
                        <div class="form-text">Optional. JPG, PNG, or PDF, up to 5 MB. You can also add it later.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save payment</button>
            </div>
        </form>
    </div>
</div>
