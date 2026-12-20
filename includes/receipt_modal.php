<?php /** "Upload receipt" window. The button needs data-fill-payment_id and data-fill-label. */ ?>
<div class="modal fade" id="receiptModal" tabindex="-1" aria-labelledby="receiptTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post" action="receipt_save.php" enctype="multipart/form-data">
            <div class="modal-header">
                <h2 id="receiptTitle">Upload receipt</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="back" value="<?= e(current_page()) ?>">
                <input type="hidden" name="payment_id">
                <p><strong data-show="label"></strong></p>
                <label class="form-label" for="receiptFile">Receipt file</label>
                <input class="form-control" id="receiptFile" name="receipt" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
                <div class="form-text">JPG, PNG, or PDF, up to 5 MB. The tenant can view and download it.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Upload receipt</button>
            </div>
        </form>
    </div>
</div>
