{{-- Proof of Payment Preview Modal --}}
<div class="modal fade" id="proofPreviewModal" tabindex="-1" aria-labelledby="proofPreviewModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold" id="proofPreviewModalTitle">Payment Proof</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center bg-light">
                <img id="proofPreviewImage" src="" alt="Uploaded payment proof" class="img-fluid rounded shadow-sm" style="max-height: 70vh;">
            </div>
            <div class="modal-footer">
                <a id="proofPreviewOpenLink" href="#" target="_blank" rel="noopener" class="btn btn-outline-dark btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i> Open Full Size
                </a>
                <button type="button" class="btn btn-jq btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Reject Payment with Reason Modal --}}
<div class="modal fade" id="rejectPaymentModal" tabindex="-1" aria-labelledby="rejectPaymentModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" id="rejectPaymentForm" action="" data-once>
                @csrf @method('PATCH')
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold" id="rejectPaymentModalTitle">Reject Payment</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">Rejecting <strong id="rejectPaymentLabel">this payment</strong> will notify the customer so they can upload a new proof.</p>
                    <label class="form-label" for="rejection_reason">Rejection reason <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="rejection_reason" name="rejection_reason" rows="3" maxlength="500" required placeholder="e.g., Blurry receipt image, reference number does not match, or incorrect amount sent."></textarea>
                    <div class="form-text">This reason will be shown to the customer on their order page.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>
