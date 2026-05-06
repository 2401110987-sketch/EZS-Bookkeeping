<?php
// client/submit_request.php — EZS Bookkeeping Services

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';
requireClient();
$user = currentUser();

$pageTitle  = 'Submit Request';
$activePage = 'submit';
$msg = ''; $msgType = '';
$cid = (int)($user['client_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $msg = 'Invalid form submission.'; $msgType = 'danger';
    } else {
        $title    = sanitize(trim($_POST['title']        ?? ''));
        $svcType  = trim($_POST['service_type'] ?? '');
        $desc     = sanitize(trim($_POST['description']  ?? ''));
        $priority = trim($_POST['priority']      ?? 'normal');
        $dueDate  = trim($_POST['due_date']       ?? '');

        $servicesResult = db_query("SELECT id, system_key, name FROM services WHERE is_active=1");
        $allowedTypes = array_column($servicesResult, 'system_key');
        $allowedPri   = ['low','normal','high','urgent'];
        $errors = [];

        if (!$title || strlen($title) < 5)                         $errors[] = 'Title must be at least 5 characters.';
        if (!in_array($svcType, $allowedTypes, true))              $errors[] = 'Please select a valid service type.';
        if (!in_array($priority, $allowedPri, true))               $errors[] = 'Invalid priority.';
        if ($dueDate && !strtotime($dueDate))                      $errors[] = 'Invalid due date.';
        if ($dueDate && strtotime($dueDate) < strtotime('today'))  $errors[] = 'Due date must be today or in the future.';

        if ($errors) {
            $msg = implode(' ', $errors); $msgType = 'danger';
        } else {
            // Find service ID
            $svcId = null;
            foreach ($servicesResult as $svc) {
                if ($svc['system_key'] === $svcType) {
                    $svcId = $svc['id'];
                    break;
                }
            }

            $requestId = db_execute(
                "INSERT INTO service_requests
                    (client_id, title, service_id, description, priority, due_date)
                 VALUES (?, ?, ?, ?, ?, ?)",
                'isisss',
                [$cid, $title, $svcId, $desc, $priority, $dueDate ?: null],
                true
            );

            if ($requestId) {
                if ($svcType === 'business_registration') {
                    $businessName = trim($_POST['business_name'] ?? '');
                    $ownerName = trim($_POST['owner_name'] ?? '');
                    $tinNumber = trim($_POST['tin_number'] ?? '');
                    $orgType = trim($_POST['organization_type'] ?? '');
                    $lineOfBusiness = trim($_POST['line_of_business'] ?? '');
                    $businessAddress = trim($_POST['business_address'] ?? '');
                    $hasExisting = trim($_POST['has_existing'] ?? 'no');
                    $existingCount = (int)($_POST['existing_count'] ?? 0);
                    $existingLocs = trim($_POST['existing_locs'] ?? '');
                    
                    db_execute("INSERT INTO business_registration_details (request_id, business_name, owner_name, tin_number, organization_type, line_of_business, business_address, has_existing, existing_count, existing_locs) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 'isssssssss', [$requestId, $businessName, $ownerName, $tinNumber, $orgType, $lineOfBusiness, $businessAddress, $hasExisting, $existingCount, $existingLocs]);
                } elseif ($svcType === 'other') {
                    $customName = trim($_POST['custom_service_name'] ?? '');
                    if ($customName) {
                        db_execute("INSERT INTO other_service_details (request_id, custom_service_name) VALUES (?, ?)", 'is', [$requestId, $customName]);
                    }
                }
            }

            // File attachments
            if ($requestId) {
                // Single documents
                $singleDocs = [
                    'document' => 'client_document',
                    'updated_tax_return' => 'updated_tax_return',
                    'fsi_form' => 'fsi_form',
                    'birth_cert' => 'birth_certificate',
                    'marriage_cert' => 'marriage_certificate',
                    'valid_id' => 'valid_id',
                    'dti_cert' => 'dti_certificate',
                    'lease_contract' => 'lease_contract'
                ];
                foreach ($singleDocs as $inputName => $cat) {
                    if (isset($_FILES[$inputName]) && $_FILES[$inputName]['error'] !== UPLOAD_ERR_NO_FILE) {
                        handleUpload($_FILES[$inputName], (int)$user['id'], $requestId, $cat);
                    }
                }

                // Specific multiple file categories
                $specificCats = [
                    'sales_invoices' => 'sales_invoice', 
                    'purchase_receipts' => 'purchase_receipt', 
                    'expense_receipts' => 'expense_receipt',
                    'sales_journals' => 'sales_journal',
                    'purchase_journals' => 'purchase_journal',
                    'cash_receipts_journals' => 'cash_receipts_journal',
                    'cash_disbursement_journals' => 'cash_disbursement_journal',
                ];
                foreach ($specificCats as $inputName => $cat) {
                    if (isset($_FILES[$inputName]) && is_array($_FILES[$inputName]['name'])) {
                        for ($i=0; $i<count($_FILES[$inputName]['name']); $i++) {
                            if ($_FILES[$inputName]['error'][$i] !== UPLOAD_ERR_NO_FILE) {
                                $f = [
                                    'name' => $_FILES[$inputName]['name'][$i],
                                    'type' => $_FILES[$inputName]['type'][$i],
                                    'tmp_name' => $_FILES[$inputName]['tmp_name'][$i],
                                    'error' => $_FILES[$inputName]['error'][$i],
                                    'size' => $_FILES[$inputName]['size'][$i],
                                ];
                                handleUpload($f, (int)$user['id'], $requestId, $cat);
                            }
                        }
                    }
                }
            }

            if ($requestId) {
                // Notify all admins
                $admins = db_query("SELECT id FROM users WHERE role='admin' AND is_active=1");
                foreach ($admins as $admin) {
                    createNotification($admin['id'],
                        'New Service Request',
                        "Client {$user['name']} submitted a new request: \"$title\"",
                        'info',
                        APP_URL . '/admin/request_detail.php?id=' . $requestId
                    );
                }
                auditLog((int)$user['id'], 'request_submit', 'service_requests', $requestId);
                header("Location: my_requests.php?submitted=1");
                exit;
            }
            $msg = 'Failed to submit request. Please try again.'; $msgType = 'danger';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
  <h1 class="page-heading"><i class="bi bi-plus-circle me-2"></i>Submit Service Request</h1>
  <p class="page-sub">Fill in the details below and our team will get back to you promptly.</p>
</div>

<?php if ($msg): ?>
<div class="ezs-alert ezs-alert-<?= $msgType ?>">
  <i class="bi bi-<?= $msgType === 'danger' ? 'exclamation-triangle' : 'check-circle' ?>"></i>
  <?= $msg ?>
</div>
<?php endif; ?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="ezs-card">
      <form method="POST" enctype="multipart/form-data" data-validate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <!-- Title -->
        <div class="mb-3">
          <label class="ezs-label">Request Title <span class="text-danger">*</span></label>
          <input type="text" name="title" class="ezs-input"
                 placeholder="e.g. Monthly Bookkeeping for March 2026"
                 value="<?= sanitize($_POST['title'] ?? '') ?>"
                 required minlength="5" maxlength="200">
        </div>

        <!-- Service Type + Priority -->
        <div class="row g-3 mb-3">
          <div class="col-sm-7">
            <label class="ezs-label">Service Type <span class="text-danger">*</span></label>
            <select name="service_type" class="ezs-input" required>
              <option value="">— Select service —</option>
              <?php 
              if (!isset($servicesResult)) {
                  $servicesResult = db_query("SELECT id, system_key, name FROM services WHERE is_active=1");
              }
              foreach ($servicesResult as $svc): 
                  $selected = ($_POST['service_type']??'') === $svc['system_key'] ? 'selected' : '';
              ?>
              <option value="<?= $svc['system_key'] ?>" <?= $selected ?>><?= sanitize($svc['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-5">
            <label class="ezs-label">Priority</label>
            <select name="priority" class="ezs-input">
              <option value="low"    <?= ($_POST['priority']??'')==='low'    ? 'selected':'' ?>>Low</option>
              <option value="normal" <?= ($_POST['priority']??'normal')==='normal' ? 'selected':'' ?>>Normal</option>
              <option value="high"   <?= ($_POST['priority']??'')==='high'   ? 'selected':'' ?>>High</option>
              <option value="urgent" <?= ($_POST['priority']??'')==='urgent' ? 'selected':'' ?>>Urgent</option>
            </select>
          </div>
          <div class="col-sm-12" id="customServiceField" style="display:none;">
            <label class="ezs-label">Specify Service <span class="text-danger">*</span></label>
            <input type="text" name="custom_service_name" class="ezs-input" placeholder="e.g. Audit Assistance" maxlength="255">
          </div>
        </div>

        <!-- Due date -->
        <div class="mb-3">
          <label class="ezs-label">Preferred Due Date <span class="text-muted small">(optional)</span></label>
          <input type="date" name="due_date" class="ezs-input"
                 min="<?= date('Y-m-d') ?>"
                 value="<?= sanitize($_POST['due_date'] ?? '') ?>">
        </div>

        <!-- Description -->
        <div class="mb-3">
          <label class="ezs-label" id="descLabel">Description / Details</label>
          <textarea name="description" class="ezs-input" rows="5" maxlength="2000"
                    placeholder="Describe what you need in detail. Include any relevant dates, amounts, or special instructions."><?= sanitize($_POST['description'] ?? '') ?></textarea>
        </div>



        <!-- File attachment -->
        <div class="mb-4" id="generalUpload">
          <label class="ezs-label">Attach General Document <span class="text-muted small">(optional)</span></label>
          <input type="file" name="document" class="ezs-input" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
          <div class="x-small text-muted mt-1">Max 10 MB — PDF, Word, Excel, Image</div>
        </div>
        
        <!-- Dynamic Financial Statement Uploads -->
        <div id="financialUploads" style="display:none; background:#f0fdf4; padding:1.25rem; border-radius:12px; margin-bottom:1.5rem; border:1px solid #bbf7d0;">
          <h5 class="fw-bold mb-3" style="color:var(--ezs-green)">Financial Statement Requirements</h5>
          <div class="mb-3">
            <label class="ezs-label">Updated Tax Return <span class="text-danger">*</span></label>
            <input type="file" name="updated_tax_return" class="ezs-input req-fs" accept=".pdf,.jpg,.jpeg,.png">
          </div>
          <div class="mb-3">
            <label class="ezs-label">FSI Information Form <span class="text-danger">*</span></label>
            <!-- Step 1: Download the blank template -->
            <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:1rem 1.1rem;margin-bottom:.85rem;display:flex;align-items:flex-start;gap:.85rem;">
              <div style="font-size:1.6rem;color:#c9952a;margin-top:.1rem;"><i class="bi bi-file-earmark-word-fill"></i></div>
              <div style="flex:1;">
                <div style="font-size:.85rem;font-weight:700;color:#92400e;margin-bottom:.2rem;">Step 1 — Download &amp; Fill the Form</div>
                <div style="font-size:.8rem;color:#78350f;margin-bottom:.6rem;line-height:1.5;">Click the button below to download the official FSI Information Form. Open it in Microsoft Word or Google Docs, fill it up completely, then upload the completed file below.</div>
                <a href="<?= APP_URL ?>/assets/forms/FSITR1.docx" download="FSI_Information_Form.docx"
                   style="display:inline-flex;align-items:center;gap:.45rem;padding:.45rem 1.1rem;background:linear-gradient(135deg,#c9952a,#e6b84a);color:#fff;border-radius:7px;font-size:.8rem;font-weight:700;text-decoration:none;box-shadow:0 3px 10px rgba(201,149,42,0.35);">
                  <i class="bi bi-download"></i> Download FSI Form (FSITR1.docx)
                </a>
              </div>
            </div>
            <!-- Step 2: Upload completed form -->
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:.85rem 1.1rem;">
              <div style="font-size:.82rem;font-weight:700;color:#15803d;margin-bottom:.4rem;"><i class="bi bi-upload me-1"></i>Step 2 — Upload Your Completed Form</div>
              <input type="file" name="fsi_form" class="ezs-input req-fs" accept=".pdf,.doc,.docx,.xls,.xlsx" style="margin-bottom:0;">
              <div class="x-small text-muted mt-1">Upload your filled-in FSI form — PDF or Word (.docx) accepted.</div>
            </div>
          </div>
        </div>

        <!-- Dynamic Bookkeeping Uploads -->
        <div id="bookkeepingUploads" style="display:none; background:#f0f9ff; padding:1.25rem; border-radius:12px; margin-bottom:1.5rem; border:1px solid #bae6fd;">
          <h5 class="fw-bold mb-3" style="color:var(--ezs-blue)">Bookkeeping Documents</h5>
          <p class="small text-muted mb-3">Upload your invoices and receipts for journal entry preparation. You can select multiple files per category.</p>
          
          <div class="mb-3">
            <label class="ezs-label">Sales Invoices</label>
            <input type="file" name="sales_invoices[]" class="ezs-input" multiple accept=".pdf,.jpg,.jpeg,.png">
          </div>
          <div class="mb-3">
            <label class="ezs-label">Purchase Receipts</label>
            <input type="file" name="purchase_receipts[]" class="ezs-input" multiple accept=".pdf,.jpg,.jpeg,.png">
          </div>
          <div class="mb-3">
            <label class="ezs-label">Expense Receipts</label>
            <input type="file" name="expense_receipts[]" class="ezs-input" multiple accept=".pdf,.jpg,.jpeg,.png">
          </div>
        </div>

        <!-- Dynamic Tax Prep Uploads -->
        <div id="taxPrepUploads" style="display:none; background:#fff7ed; padding:1.25rem; border-radius:12px; margin-bottom:1.5rem; border:1px solid #fed7aa;">
          <h5 class="fw-bold mb-3" style="color:#ea580c">Tax Preparation Documents</h5>
          
          <div class="mb-3">
            <label class="ezs-label">Sales Journal <span class="text-danger">*</span></label>
            <input type="file" name="sales_journals[]" class="ezs-input req-tax" multiple accept=".pdf,.jpg,.jpeg,.png,.xls,.xlsx">
          </div>
          <div class="mb-3">
            <label class="ezs-label">Purchase Journal <span class="text-danger">*</span></label>
            <input type="file" name="purchase_journals[]" class="ezs-input req-tax" multiple accept=".pdf,.jpg,.jpeg,.png,.xls,.xlsx">
          </div>
          <div class="mb-3">
            <label class="ezs-label">Cash Receipts Journal <span class="text-danger">*</span></label>
            <input type="file" name="cash_receipts_journals[]" class="ezs-input req-tax" multiple accept=".pdf,.jpg,.jpeg,.png,.xls,.xlsx">
          </div>
          <div class="mb-3">
            <label class="ezs-label">Cash Disbursement Journal <span class="text-danger">*</span></label>
            <input type="file" name="cash_disbursement_journals[]" class="ezs-input req-tax" multiple accept=".pdf,.jpg,.jpeg,.png,.xls,.xlsx">
          </div>
        </div>

        <!-- Dynamic Business Registration Uploads -->
        <div id="busRegUploads" style="display:none; background:#f5f3ff; padding:1.25rem; border-radius:12px; margin-bottom:1.5rem; border:1px solid #ddd6fe;">
          <h5 class="fw-bold mb-3" style="color:#7c3aed">Business Registration Details</h5>
          
          <div class="row g-3 mb-3">
            <div class="col-sm-4">
              <label class="ezs-label">Business Name <span class="text-danger">*</span></label>
              <input type="text" name="business_name" class="ezs-input req-bus" placeholder="Preferred business name">
            </div>
            <div class="col-sm-4">
              <label class="ezs-label">Owner Name <span class="text-danger">*</span></label>
              <input type="text" name="owner_name" class="ezs-input req-bus" placeholder="Full name of owner">
            </div>
            <div class="col-sm-4">
              <label class="ezs-label">TIN Number <span class="text-muted small">(if any)</span></label>
              <input type="text" name="tin_number" class="ezs-input" placeholder="000-000-000-000">
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label class="ezs-label">Organization Type <span class="text-danger">*</span></label>
              <select name="organization_type" class="ezs-input req-bus">
                <option value="">— Select —</option>
                <option value="Sole Proprietorship">Sole Proprietorship</option>
                <option value="Partnership">Partnership</option>
                <option value="Corporation">Corporation</option>
                <option value="OPC">One Person Corporation (OPC)</option>
              </select>
            </div>
            <div class="col-sm-6">
              <label class="ezs-label">Line of Business <span class="text-danger">*</span></label>
              <input type="text" name="line_of_business" class="ezs-input req-bus" placeholder="e.g. photo studio">
            </div>
          </div>
          
          <div class="mb-3">
            <label class="ezs-label">Business Address <span class="text-danger">*</span></label>
            <textarea name="business_address" class="ezs-input req-bus" rows="2" placeholder="Complete business address"></textarea>
          </div>
          
          <div class="mb-3 border rounded p-3 bg-white">
            <label class="ezs-label mb-2">Any Existing Registered Business? <span class="text-danger">*</span></label>
            <div>
              <div class="form-check form-check-inline">
                <input class="form-check-input req-bus" type="radio" name="has_existing" id="hasExistingYes" value="yes">
                <label class="form-check-label" for="hasExistingYes">Yes</label>
              </div>
              <div class="form-check form-check-inline">
                <input class="form-check-input req-bus" type="radio" name="has_existing" id="hasExistingNo" value="no" checked>
                <label class="form-check-label" for="hasExistingNo">No</label>
              </div>
            </div>
            
            <div id="existingBusinessFields" style="display:none; margin-top:1rem; padding-top:1rem; border-top:1px dashed #ddd6fe;">
              <div class="row g-3">
                <div class="col-sm-4">
                  <label class="ezs-label">How many?</label>
                  <input type="number" name="existing_count" class="ezs-input" min="1">
                </div>
                <div class="col-sm-8">
                  <label class="ezs-label">Location(s)</label>
                  <input type="text" name="existing_locs" class="ezs-input" placeholder="e.g. Manila, Quezon City">
                </div>
              </div>
            </div>
          </div>

          <h5 class="fw-bold mb-3 mt-4" style="color:#7c3aed">Required Documents</h5>
          <div class="row g-3">
            <div class="col-md-6 mb-2">
              <label class="ezs-label">Birth Certificate <span class="text-danger">*</span></label>
              <input type="file" name="birth_cert" class="ezs-input req-bus" accept=".pdf,.jpg,.jpeg,.png">
            </div>
            <div class="col-md-6 mb-2">
              <label class="ezs-label">Scanned Valid ID (with 3 signatures) <span class="text-danger">*</span></label>
              <input type="file" name="valid_id" class="ezs-input req-bus" accept=".pdf,.jpg,.jpeg,.png">
            </div>
            <div class="col-md-6 mb-2">
              <label class="ezs-label">Lease Contract <span class="text-danger">*</span></label>
              <input type="file" name="lease_contract" class="ezs-input req-bus" accept=".pdf,.jpg,.jpeg,.png">
            </div>
            <div class="col-md-6 mb-2">
              <label class="ezs-label">Marriage Certificate <span class="text-muted small">(if applicable)</span></label>
              <input type="file" name="marriage_cert" class="ezs-input" accept=".pdf,.jpg,.jpeg,.png">
            </div>
            <div class="col-md-6 mb-2">
              <label class="ezs-label">DTI Certificate <span class="text-muted small">(if already registered)</span></label>
              <input type="file" name="dti_cert" class="ezs-input" accept=".pdf,.jpg,.jpeg,.png">
            </div>
          </div>
        </div>

        <div class="d-flex gap-2 justify-content-end">
          <a href="my_requests.php" class="btn-ezs btn-ezs-outline">Cancel</a>
          <button type="submit" class="btn-ezs btn-ezs-primary">
            <i class="bi bi-send"></i> Submit Request
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const svcSelect = document.querySelector('select[name="service_type"]');
    const bookkeepingUploads = document.getElementById('bookkeepingUploads');
    const taxPrepUploads = document.getElementById('taxPrepUploads');
    const financialUploads = document.getElementById('financialUploads');
    const busRegUploads = document.getElementById('busRegUploads');
    const descLabel = document.getElementById('descLabel');

    function toggleFields() {
        const val = svcSelect.value;
        
        // Reset required attributes
        document.querySelectorAll('.req-bus, .req-fs, .req-tax').forEach(el => el.removeAttribute('required'));

        // Financial Statement
        if (val === 'financial_statement') {
            financialUploads.style.display = 'block';
            document.querySelectorAll('.req-fs').forEach(el => el.setAttribute('required', 'required'));
            descLabel.textContent = 'Description / Purpose (allow free text, e.g., "for loan")';
        } else {
            financialUploads.style.display = 'none';
            descLabel.textContent = 'Description / Details';
        }        
        // Bookkeeping
        if (val === 'bookkeeping') {
            bookkeepingUploads.style.display = 'block';
        } else {
            bookkeepingUploads.style.display = 'none';
        }
        
        // Tax Prep
        if (val === 'tax_preparation') {
            taxPrepUploads.style.display = 'block';
            document.querySelectorAll('.req-tax').forEach(el => el.setAttribute('required', 'required'));
        } else {
            taxPrepUploads.style.display = 'none';
        }
        
        // Other Service
        const customServiceField = document.getElementById('customServiceField');
        const customServiceInput = document.querySelector('input[name="custom_service_name"]');
        if (val === 'other') {
            customServiceField.style.display = 'block';
            customServiceInput.setAttribute('required', 'required');
        } else {
            customServiceField.style.display = 'none';
            customServiceInput.removeAttribute('required');
        }
        
        // Business Registration
        if (val === 'business_registration') {
            busRegUploads.style.display = 'block';
            document.querySelectorAll('.req-bus').forEach(el => el.setAttribute('required', 'required'));
        } else {
            busRegUploads.style.display = 'none';
        }
    }

    svcSelect.addEventListener('change', toggleFields);
    toggleFields(); // Init on load
    
    // Conditional logic for Business Registration
    document.querySelectorAll('input[name="has_existing"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const extra = document.getElementById('existingBusinessFields');
            const inputs = extra.querySelectorAll('input');
            if (this.value === 'yes') {
                extra.style.display = 'block';
                inputs.forEach(el => el.setAttribute('required', 'required'));
            } else {
                extra.style.display = 'none';
                inputs.forEach(el => el.removeAttribute('required'));
            }
        });
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>