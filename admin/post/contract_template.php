<?php

/*
 * ITFlow - GET/POST request handler for Contract Templates
 */

defined('FROM_POST_HANDLER') || die("Direct file access is not allowed");

if (isset($_POST['add_contract_template'])) {

    validateCSRFToken();

    [$fields, $error] = contractFromInput($_POST, 'template');
    if ($error !== '') {
        flashAlert(escapeHtml($error) . ' The template was not saved.', 'error');
        redirect();
    }

    $description = escapeSql($_POST['description'] ?? '');

    mysqli_query($mysqli, "INSERT INTO contract_templates SET " . contractTermsSetSql($fields, 'contract_template') . ", contract_template_description = '$description'");
    $contract_template_id = mysqli_insert_id($mysqli);

    logAudit("Contract Template", "Create", "$session_name created contract template " . escapeSql($fields['name']), 0, $contract_template_id);
    flashAlert("Contract Template <strong>" . escapeHtml($fields['name']) . "</strong> created");
    redirect();
}

if (isset($_POST['edit_contract_template'])) {

    validateCSRFToken();

    $contract_template_id = intval($_POST['contract_template_id']);

    [$fields, $error] = contractFromInput($_POST, 'template');
    if ($error !== '') {
        flashAlert(escapeHtml($error) . ' The template was not saved.', 'error');
        redirect();
    }

    $description = escapeSql($_POST['description'] ?? '');

    mysqli_query($mysqli, "UPDATE contract_templates SET " . contractTermsSetSql($fields, 'contract_template') . ", contract_template_description = '$description' WHERE contract_template_id = $contract_template_id");

    logAudit("Contract Template", "Update", "$session_name updated contract template " . escapeSql($fields['name']), 0, $contract_template_id);
    flashAlert("Contract Template <strong>" . escapeHtml($fields['name']) . "</strong> updated");
    redirect();
}

if (isset($_GET['copy_contract_template'])) {

    validateCSRFToken();

    $source_id = intval($_GET['copy_contract_template']);
    $source = contractTemplateRow($source_id);
    if (!$source) {
        flashAlert("That template is gone.", 'error');
        redirect();
    }

    $copy_name = escapeSql("Copy of " . $source['contract_template_name']);
    $hours_cols = contractHoursReady() ? ", contract_template_monthly_hours, contract_template_hours_alert" : "";

    mysqli_query($mysqli, "
        INSERT INTO contract_templates (
            contract_template_name, contract_template_description,
            contract_template_type, contract_template_term_months, contract_template_auto_renew, contract_template_notice_days,
            contract_template_rate_standard, contract_template_rate_after_hours, contract_template_net_terms,
            contract_template_support_hours, contract_template_details,
            contract_template_sla_low_id, contract_template_sla_medium_id, contract_template_sla_high_id, contract_template_sla_urgent_id
            $hours_cols
        )
        SELECT '$copy_name', contract_template_description,
            contract_template_type, contract_template_term_months, contract_template_auto_renew, contract_template_notice_days,
            contract_template_rate_standard, contract_template_rate_after_hours, contract_template_net_terms,
            contract_template_support_hours, contract_template_details,
            contract_template_sla_low_id, contract_template_sla_medium_id, contract_template_sla_high_id, contract_template_sla_urgent_id
            $hours_cols
        FROM contract_templates WHERE contract_template_id = $source_id LIMIT 1
    ");

    $new_id = mysqli_insert_id($mysqli);
    logAudit("Contract Template", "Copy", "$session_name copied contract template " . escapeSql($source['contract_template_name']), 0, $new_id);
    flashAlert("Contract Template <strong>" . escapeHtml("Copy of " . $source['contract_template_name']) . "</strong> created");
    redirect();
}

if (isset($_GET['archive_contract_template'])) {

    validateCSRFToken();

    $contract_template_id = intval($_GET['archive_contract_template']);

    $name = escapeSql(getFieldById('contract_templates', $contract_template_id, 'contract_template_name'));

    mysqli_query($mysqli, "
        UPDATE contract_templates SET contract_template_archived_at = NOW()
        WHERE contract_template_id = $contract_template_id
        LIMIT 1
    ");

    logAudit("Contract Template", "Archive", "$session_name archived contract template $name", 0, $contract_template_id);
    flashAlert("Contract Template <strong>$name</strong> archived", "danger");
    redirect();
}

if (isset($_GET['restore_contract_template'])) {

    validateCSRFToken();

    $contract_template_id = intval($_GET['restore_contract_template']);

    $name = escapeSql(getFieldById('contract_templates', $contract_template_id, 'contract_template_name'));

    mysqli_query($mysqli, "
        UPDATE contract_templates SET contract_template_archived_at = NULL
        WHERE contract_template_id = $contract_template_id
        LIMIT 1
    ");

    logAudit("Contract Template", "Restore", "$session_name restored contract template $name", 0, $contract_template_id);
    flashAlert("Contract Template <strong>$name</strong> restored");
    redirect();
}

if (isset($_GET['delete_contract_template'])) {

    validateCSRFToken();

    $contract_template_id = intval($_GET['delete_contract_template']);

    $name = escapeSql(getFieldById('contract_templates', $contract_template_id, 'contract_template_name'));

    mysqli_query($mysqli, "
        DELETE FROM contract_templates
        WHERE contract_template_id = $contract_template_id
        LIMIT 1
    ");

    logAudit("Contract Template", "Delete", "$session_name deleted contract template $name", 0, $contract_template_id);
    flashAlert("Contract Template <strong>$name</strong> deleted", "danger");
    redirect();
}
