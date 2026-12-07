<?php

/*
 * Edit a license - the same form as New License (software_form.php), with
 * its devices and users already picked. ?tab=seats opens it on its Seats tab
 * (a license's Seats), ?tab=license or ?tab=notes on those.
 */

require_once '../../../includes/modal_header.php';

enforceUserPermission('module_support', 2);

$software_id = intval($_GET['id'] ?? 0);
$row = softwareRow($software_id);
if (!$row) {
    echo json_encode(['error' => 'That license no longer exists.']);
    exit;
}

$client_id = intval($row['software_client_id']);
enforceClientAccess();

$software_form_mode = 'edit';
$software_form_tab = (string) ($_GET['tab'] ?? '');
$software_name = escapeHtml($row['software_name']);
$software_version = escapeHtml($row['software_version']);
$software_type = escapeHtml($row['software_type']);
$software_description = escapeHtml($row['software_description']);
$software_license_type = escapeHtml($row['software_license_type']);
$software_seats = $row['software_seats'] !== null && intval($row['software_seats']) > 0 ? intval($row['software_seats']) : '';
$software_key = escapeHtml($row['software_key']);
$software_purchase_reference = escapeHtml($row['software_purchase_reference']);
$software_purchase = escapeHtml($row['software_purchase']);
$software_expire = escapeHtml($row['software_expire']);
$software_notes = escapeHtml($row['software_notes']);
$software_vendor_id = intval($row['software_vendor_id']);
$software_favorite = intval($row['software_favorite']);
$software_sync_source      = escapeHtml($row['software_sync_source'] ?? '');
$software_sync_external_id = escapeHtml($row['software_sync_external_id'] ?? '');
$software_sync_last_at     = escapeHtml($row['software_sync_last_at'] ?? '');
$software_billing_exempt   = intval($row['software_billing_exempt'] ?? 0);

$holders = softwareSeatHolders($software_id);
$software_asset_ids = array_map('intval', array_column($holders['assets'], 'asset_id'));
$software_contact_ids = array_map('intval', array_column($holders['contacts'], 'contact_id'));

ob_start();

?>
<div class="modal-header bg-dark">
    <h5 class="modal-title text-truncate"><i class="fas fa-fw fa-cube me-2"></i>Edit License <span class="fw-normal text-white-50 ms-1"><?= $software_name ?></span></h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<form action="post.php" method="post" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="hidden" name="software_id" value="<?= $software_id ?>">

    <div class="modal-body">
        <?php require 'software_form.php'; ?>

        <hr>
        <h6 class="fw-semibold mb-3"><i class="fas fa-sync-alt me-2"></i>Vendor Seat Sync</h6>
        <p class="text-muted small mb-3">When configured, the nightly cron will automatically update the <strong>Seats</strong> count from the external tool.</p>

        <div class="mb-3">
            <label class="form-label">Sync Source</label>
            <select class="form-select" name="sync_source">
                <option value="">— None —</option>
                <option value="Huntress MDR"  <?= in_array($software_sync_source, ['Huntress MDR', 'Huntress']) ? 'selected' : '' ?>>Huntress MDR (Endpoints)</option>
                <option value="Huntress SAT"  <?= $software_sync_source === 'Huntress SAT'  ? 'selected' : '' ?>>Huntress SAT (Learners)</option>
                <option value="Huntress ITDR" <?= $software_sync_source === 'Huntress ITDR' ? 'selected' : '' ?>>Huntress ITDR (Identities)</option>
                <option value="Level.io"      <?= $software_sync_source === 'Level.io'      ? 'selected' : '' ?>>Level.io (Devices)</option>
                <option value="Sherweb"       <?= $software_sync_source === 'Sherweb'       ? 'selected' : '' ?>>Sherweb (Subscription seats)</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">External ID</label>
            <input type="text" class="form-control" name="sync_external_id"
                placeholder="e.g. 12345 or customerId:subscriptionId" value="<?= $software_sync_external_id ?>">
            <div class="form-text">
                <strong>Huntress</strong>: Organization ID — same ID for MDR, SAT &amp; ITDR.<br>
                <strong>Level.io</strong>: Group ID (base64 string from the URL).<br>
                <strong>Sherweb</strong>: <code>customerId:subscriptionId</code>
            </div>
        </div>

        <div class="mb-3 form-check">
            <input type="checkbox" class="form-check-input" id="billingExempt<?= $software_id ?>" name="billing_exempt" value="1" <?= $software_billing_exempt ? 'checked' : '' ?>>
            <label class="form-check-label" for="billingExempt<?= $software_id ?>">Exclude these seats from vendor billing totals</label>
            <div class="form-text">Free/partner seats that don't count toward a consolidated vendor invoice. These seats still sync and bill the client normally.</div>
        </div>

        <?php if ($software_sync_last_at) { ?>
            <div class="alert alert-secondary py-2 small"><i class="fas fa-sync-alt me-2"></i>Last synced: <strong><?= $software_sync_last_at ?></strong></div>
        <?php } ?>
    </div>
    <div class="modal-footer">
        <button type="submit" name="edit_software" class="btn btn-primary fw-bold"><i class="fas fa-check me-2"></i>Save</button>
        <button type="button" class="btn btn-light" data-bs-dismiss="modal"><i class="fas fa-times me-2"></i>Cancel</button>
    </div>
</form>

<?php
require_once '../../../includes/modal_footer.php';
