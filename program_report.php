<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Program Report - Sekolah Rendah Seri Budiman</title>
    <?php $css_ver = file_exists('program_report.css') ? filemtime('program_report.css') : time(); ?>
    <link rel="stylesheet" href="program_report.css?v=<?php echo $css_ver; ?>">
	<!-- Add modal animations & delete modal styles -->
	<style>
	/* Modal base + animation */
	.modal {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		display: flex;
		align-items: center;
		justify-content: center;
		pointer-events: none;
		z-index: 2000;
		width: 100%;
		height: 100%;
	}
	.modal[aria-hidden="true"] { visibility: hidden; }
	.modal .modal-backdrop {
		position: absolute;
		inset: 0;
		background: rgba(0,0,0,0.55);
		opacity: 0;
		transition: opacity 220ms ease;
		backdrop-filter: blur(2px);
	}
	.modal .modal-content {
		position: relative;
		background: #fff;
		border-radius: 8px;
		padding: 18px;
		width: 420px;
		max-width: calc(100% - 32px);
		box-shadow: 0 12px 30px rgba(0,0,0,0.18);
		transform: translateY(10px) scale(.98);
		opacity: 0;
		transition: transform 260ms cubic-bezier(.2,.9,.2,1), opacity 220ms ease;
		z-index: 2;
		text-align: center;
		margin: auto;
	}
	/* Show state */
	.modal.show {
		pointer-events: auto;
		visibility: visible;
	}
	.modal.show .modal-backdrop { opacity: 1; }
	.modal.show .modal-content {
		transform: translateY(0) scale(1);
		opacity: 1;
	}

	/* Delete modal specifics */
	.delete-modal .modal-content { max-width: 520px; padding: 24px; }
	.delete-modal .danger-icon {
		width: 64px;
		height: 64px;
		margin: 0 auto 8px;
		border-radius: 50%;
		background: linear-gradient(180deg,#fff7f7,#ffecec);
		border: 2px solid #f6c0b8;
		color: #e04b3e;
		display:flex;
		align-items:center;
		justify-content:center;
		font-weight:700;
		font-size:28px;
	}
	.delete-modal h2 { margin: 10px 0; font-size:20px; }
	.delete-modal p { color:#666; margin:6px 0 16px; }

	/* Buttons */
	.btn { cursor:pointer; border: 0; padding: 8px 14px; border-radius:4px; background:#eee; color:#222; }
	.btn.btn-primary { background:#2b82d9; color:#fff; }
	.btn.btn-danger { background:#d94b3b; color:#fff; }

	/* Small responsive tweak */
	@media (max-width:480px){
		.modal .modal-content { width: 92%; padding: 14px; }
	}
	</style>
</head>
<body>
<?php
// Empty placeholders - data will be filled by user
$program = '';
$date = '';
$location = '';
$time = '';
$students = 0; $teachers = 0; $admin = 0;
$hadir_name = '';
$hadir_title = '';
$guru_additional = ''; // New field for additional guru text
// Map to controller fields (guru1..guru6)
$gurus = [
    1 => ['name' => '', 'title' => ''],
    2 => ['name' => '', 'title' => ''],
    3 => ['name' => '', 'title' => ''],
    4 => ['name' => '', 'title' => ''],
    5 => ['name' => '', 'title' => ''],
    6 => ['name' => '', 'title' => '']
];
?>

    <div id="page1" class="report-container page">
        <table class="report-header" role="presentation">
            <tr>
                <td class="logo-cell left" style="text-align:center; vertical-align:middle;">
                    <img src="images/logo1.png" alt="Malaysia Logo" class="logo" style="display:block; margin:0 auto;">
                </td>
                <td class="header-text-cell">
                    <div class="header-text-center">
                        <div class="school-name">SEKOLAH RENDAH SERI BUDIMAN</div>
                        <div class="address-line">ARAS BAWAH, BLOK B, KOMPLEKS</div>
                        <div class="address-line">AKADEMIK, KAMPUS SULTAN AZLAN</div>
                        <div class="address-line">SHAH, UNIVERSITI PENDIDIKAN SULTAN IDRIS,</div>
                        <div class="address-line">35900, TANJONG MALIM, PERAK.</div>
                    </div>
                </td>
                <td class="logo-cell right" style="text-align:center; vertical-align:middle;">
                    <img src="images/logo2.png" alt="School Logo" class="logo" style="display:block; margin:0 auto;">
                </td>
            </tr>
        </table>

    <div class="title-bar">PROGRAM REPORT</div>

        <table class="report-table" role="presentation">
            <tr>
                <td class="label">Program</td>
                <td class="value"><span class="editable-value" data-name="program" contenteditable="false"><?php echo htmlspecialchars($program); ?></span></td>
            </tr>
            <tr>
                <td class="label">Date / Day</td>
                <td class="value"><time class="editable-value" data-name="date" data-relative="true" datetime="<?php echo htmlspecialchars($date); ?>" contenteditable="false"><?php echo htmlspecialchars($date); ?></time></td>
            </tr>
            <tr>
                <td class="label">Place</td>
                <td class="value"><span class="editable-value" data-name="location" contenteditable="false"><?php echo htmlspecialchars($location); ?></span></td>
            </tr>
            <tr>
                <td class="label">Time</td>
                <td class="value"><time class="editable-value" data-name="time" data-relative="true" datetime="<?php echo htmlspecialchars($time); ?>" contenteditable="false"><?php echo htmlspecialchars($time); ?></time></td>
            </tr>
            <tr>
                <td class="label">Total Participants</td>
                <td class="value">
                    <div><span class="editable-value" data-name="students" contenteditable="false"><?php echo $students; ?></span> students</div>
                    <div><span class="editable-value" data-name="teachers" contenteditable="false"><?php echo $teachers; ?></span> teachers</div>
                    <div><span class="editable-value" data-name="admin" contenteditable="false"><?php echo $admin; ?></span> admin</div>
                </td>
            </tr>
            <tr>
                <td class="label">Participation</td>
                <td class="value">
                    <strong>Attended by:</strong><br>
                    <div><span class="editable-value" data-name="hadir_name" contenteditable="false"><?php echo htmlspecialchars($hadir_name); ?></span><br>
                    <em><span class="editable-value" data-name="hadir_title" contenteditable="false"><?php echo htmlspecialchars($hadir_title); ?></span></em></div>

                    <div class="guru-section">
                        <strong style="display:block;margin-top:12px;">Teachers</strong>
                        <?php foreach ($gurus as $index => $g): ?>
                            <div class="guru-entry">
                                <span class="editable-value" data-name="guru<?php echo $index; ?>" contenteditable="false"><?php echo htmlspecialchars($g['name']); ?></span>
                                <?php if (!empty($g['title'])): ?>
                                    <br><em><span class="editable-value" data-name="guru<?php echo $index; ?>_title" contenteditable="false"><?php echo htmlspecialchars($g['title']); ?></span></em>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Additional editable text fields below Guru -->
                        <div style="margin-top:6px;">
                            <div style="border-radius:4px; margin-bottom:8px; background:#fff;">
                                <span class="editable-value" data-name="guru_additional" contenteditable="false" style="display:block; min-height:20px;"><?php echo htmlspecialchars($guru_additional); ?></span>
                            </div>
                            <!-- Add More Teacher UI: dynamic inputs will be appended here and saved into guru_additional -->
                            <div id="additionalTeachersContainer" style="margin-top:8px; display:flex;flex-direction:column;gap:6px;"></div>
                            <div style="margin-top:8px;">

                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="label">Tindakan</td>
                <td class="value">
                    <div class="actions" style="display:flex;gap:8px;align-items:center;justify-content:space-between;">
                            <div style="display:flex;gap:8px;">
                            <button id="editBtn" class="btn btn-primary">Edit</button>
                            <button id="saveBtn" class="btn btn-primary" style="display:none;">Save</button>
                            <button id="cancelBtn" class="btn" style="display:none;">Cancel</button>
                        </div>
                        <button id="nextBtn" class="btn btn-primary" type="button" data-next="#page2" style="display:none;">Next</button>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Page 2: Activity Details & Report Summary -->
    <div id="page2" class="report-container page" style="display:none;">
        <table class="report-header" role="presentation">
            <tr>
                <td class="logo-cell left" style="text-align:center; vertical-align:middle;">
                    <img src="images/logo1.png" alt="Malaysia Logo" class="logo" style="display:block; margin:0 auto;">
                </td>
                <td class="header-text-cell">
                    <div class="header-text-center">
                        <div class="school-name">SEKOLAH RENDAH SERI BUDIMAN</div>
                        <div class="address-line">ARAS BAWAH, BLOK B, KOMPLEKS</div>
                        <div class="address-line">AKADEMIK, KAMPUS SULTAN AZLAN</div>
                        <div class="address-line">SHAH, UNIVERSITI PENDIDIKAN SULTAN IDRIS,</div>
                        <div class="address-line">35900, TANJONG MALIM, PERAK.</div>
                    </div>
                </td>
                <td class="logo-cell right" style="text-align:center; vertical-align:middle;">
                    <img src="images/logo2.png" alt="School Logo" class="logo" style="display:block; margin:0 auto;">
                </td>
            </tr>
        </table>

    <div class="title-bar">ACTIVITY DETAILS</div>

        <div class="page-content">
            <div class="content-box">
                <div class="box-title">Activity Details</div>
                <div style="display:flex;gap:8px;align-items:flex-start;">
                    <ul class="activity-list" id="activityList" contenteditable="true" style="flex:1;">
                        <li></li>
                        <li></li>
                        <li></li>
                    </ul>
                    <button id="addActivityBtn" class="btn-add-item" title="Add Activity Point" style="padding:8px 12px;background:#4CAF50;color:#fff;border:none;border-radius:4px;cursor:pointer;font-weight:700;min-width:40px;height:40px;display:flex;align-items:center;justify-content:center;">+</button>
                </div>
            </div>

            <div class="content-box">
                <div class="box-title">Report Summary</div>
                <div style="display:flex;gap:8px;align-items:flex-start;">
                    <ul class="summary-list" id="summaryList" contenteditable="true" style="flex:1;">
                        <li></li>
                        <li></li>
                        <li></li>
                    </ul>
                    <button id="addSummaryBtn" class="btn-add-item" title="Add Summary Point" style="padding:8px 12px;background:#4CAF50;color:#fff;border:none;border-radius:4px;cursor:pointer;font-weight:700;min-width:40px;height:40px;display:flex;align-items:center;justify-content:center;">+</button>
                </div>
            </div>

            <div class="page-actions" style="margin-top:16px;display:flex;gap:8px;justify-content:space-between;align-items:center;">
                <div style="display:flex;gap:8px;">
                    <button id="backBtn" class="btn">Back</button>
                    <button id="editPage2Btn" class="btn btn-primary">Edit</button>
                    <button id="savePage2Btn" class="btn btn-primary" style="display:none;">Save</button>
                    <button id="cancelPage2Btn" class="btn" style="display:none;">Cancel</button>
                </div>
                <button id="nextBtn2" class="btn btn-primary" data-next="#page3" style="display:none;">Next</button>
            </div>
        </div>
    </div>

    <!-- Page 3: Photo Gallery & Signatures -->
    <div id="page3" class="report-container page" style="display:none;">
        <table class="report-header" role="presentation">
            <tr>
                <td class="logo-cell left" style="text-align:center; vertical-align:middle;">
                    <img src="images/logo1.png" alt="Malaysia Logo" class="logo" style="display:block; margin:0 auto;">
                </td>
                <td class="header-text-cell">
                    <div class="header-text-center">
                        <div class="school-name">SEKOLAH RENDAH SERI BUDIMAN</div>
                        <div class="address-line">ARAS BAWAH, BLOK B, KOMPLEKS</div>
                        <div class="address-line">AKADEMIK, KAMPUS SULTAN AZLAN</div>
                        <div class="address-line">SHAH, UNIVERSITI PENDIDIKAN SULTAN IDRIS,</div>
                        <div class="address-line">35900, TANJONG MALIM, PERAK.</div>
                    </div>
                </td>
                <td class="logo-cell right" style="text-align:center; vertical-align:middle;">
                    <img src="images/logo2.png" alt="School Logo" class="logo" style="display:block; margin:0 auto;">
                </td>
            </tr>
        </table>

    <div class="title-bar">PHOTO REPORT</div>

        <div class="page-content">
                    <div class="section-title">Photo Report:</div>
            <div class="photo-grid" id="photoGrid">
                <div class="photo-box" data-photo-index="1">
                    <input type="file" class="photo-upload-input" accept="image/*" style="display:none;">
                    <button class="photo-remove-btn" style="display:none;">×</button>
                    <div class="photo-upload-placeholder">
                        <svg class="upload-icon" viewBox="0 0 24 24" width="48" height="48">
                            <path fill="currentColor" d="M9,16V10H5L12,3L19,10H15V16H9M5,20V18H19V20H5Z"/>
                        </svg>
                        <div class="upload-text">Upload Photo</div>
                    </div>
                    <img src="" alt="Program Photo 1" class="program-photo" style="display:none;">
                </div>
                <div class="photo-box" data-photo-index="2">
                    <input type="file" class="photo-upload-input" accept="image/*" style="display:none;">
                    <button class="photo-remove-btn" style="display:none;">×</button>
                    <div class="photo-upload-placeholder">
                        <svg class="upload-icon" viewBox="0 0 24 24" width="48" height="48">
                            <path fill="currentColor" d="M9,16V10H5L12,3L19,10H15V16H9M5,20V18H19V20H5Z"/>
                        </svg>
                        <div class="upload-text">Upload Photo</div>
                    </div>
                    <img src="" alt="Program Photo 2" class="program-photo" style="display:none;">
                </div>
                <button class="photo-add-btn" id="addPhotoBtn">
                    <svg class="add-icon" viewBox="0 0 24 24" width="48" height="48">
                        <path fill="currentColor" d="M19,13H13V19H11V13H5V11H11V5H13V11H19V13Z"/>
                    </svg>
                    <div class="add-text">Add More Photos</div>
                </button>
            </div>

            <hr class="section-sep">

            <div class="signature-section" style="display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:30px;">
                <div class="signature-box">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
                        <div class="signature-label" style="font-weight:700;">Report prepared by:</div>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <span style="font-weight:400;">Date:</span>
                            <input type="date" class="editable-signature-input" data-name="prepared_date" value="" style="width:200px;border:none;border-bottom:1px solid #000;padding:4px 0;outline:none;font-family:inherit;font-size:inherit;" />
                        </div>
                    </div>
                    
                    <!-- Signature image placeholder (green box) + upload -->
                    <div style="margin-bottom:12px;">
                        <div class="signature-image-placeholder" style="min-height:80px;border:3px solid #00b14f;padding:50px;background:#fff;display:flex;align-items:center;justify-content:center;">
                            <div style="text-align:center;width:100%;">
                                <div style="font-size:13px;color:#444;margin-bottom:6px;">Upload Signature (PNG only, max 2MB)</div>
                                <input type="file" accept="image/png" class="signature-file-input" data-name="prepared_signature" style="display:block;margin:0 auto;" />
                                <div class="signature-preview" style="margin-top:8px;">
                                    <img src="" alt="Prepared Signature" class="signature-preview-img" style="max-width:220px;display:none;border:1px solid #ddd;padding:4px;background:#fff;" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="margin-bottom:18px;">
                        <input type="text" class="editable-signature-input" data-name="prepared_name" value="Muhamad Luqman bin Zainal" style="width:100%;border:none;padding:8px 0;outline:none;font-family:inherit;font-size:inherit;" />
                    </div>
                    <div style="margin-bottom:12px;">
                        <input type="text" class="editable-signature-input" data-name="prepared_title" value="Academic Teacher" style="width:100%;border:none;padding:6px 0;outline:none;font-family:inherit;font-size:inherit;" />
                    </div>
                    <div style="margin-bottom:28px;">
                        <input type="text" class="editable-signature-input" data-name="prepared_school" value="Sekolah Rendah Seri Budiman" style="width:100%;border:none;padding:6px 0;outline:none;font-family:inherit;font-size:inherit;" />
                    </div>
                </div>

                <div class="signature-box">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
                        <div class="signature-label" style="font-weight:700;">Report reviewed and verified by:</div>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <span style="font-weight:400;">Date:</span>
                            <input type="date" class="editable-signature-input" data-name="verified_date" value="" style="width:200px;border:none;border-bottom:1px solid #000;padding:4px 0;outline:none;font-family:inherit;font-size:inherit;" />
                        </div>
                    </div>
                    
                    <!-- Signature image placeholder (green box) + upload -->
                    <div style="margin-bottom:12px;">
                        <div class="signature-image-placeholder" style="min-height:80px;border:3px solid #00b14f;padding:50px;background:#fff;display:flex;align-items:center;justify-content:center;">
                            <div style="text-align:center;width:100%;">
                                <div style="font-size:13px;color:#444;margin-bottom:6px;">Upload Signature (PNG only, max 2MB)</div>
                                <input type="file" accept="image/png" class="signature-file-input" data-name="verified_signature" style="display:block;margin:0 auto;" />
                                <div class="signature-preview" style="margin-top:8px;">
                                    <img src="" alt="Verified Signature" class="signature-preview-img" style="max-width:220px;display:none;border:1px solid #ddd;padding:4px;background:#fff;" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="margin-bottom:18px;">
                        <input type="text" class="editable-signature-input" data-name="verified_name" value="Dr. Kama Bin Shaffeei" style="width:100%;border:none;padding:8px 0;outline:none;font-family:inherit;font-size:inherit;" />
                    </div>
                    <div style="margin-bottom:12px;">
                        <input type="text" class="editable-signature-input" data-name="verified_title" value="Chief of Education" style="width:100%;border:none;padding:6px 0;outline:none;font-family:inherit;font-size:inherit;" />
                    </div>
                    <div style="margin-bottom:28px;">
                        <input type="text" class="editable-signature-input" data-name="verified_school" value="Sekolah Rendah Seri Budiman" style="width:100%;border:none;padding:6px 0;outline:none;font-family:inherit;font-size:inherit;" />
                    </div>
                </div>
            </div>

            <div class="page-actions" style="margin-top:16px;display:flex;gap:8px;justify-content:space-between;align-items:center;">
                <div style="display:flex;gap:8px;">
                    <button id="backBtn2" class="btn">Back</button>
                    <button id="editPage3Btn" class="btn btn-primary">Edit</button>
                    <button id="savePage3Btn" class="btn btn-primary" style="display:none;">Save</button>
                    <button id="cancelPage3Btn" class="btn" style="display:none;">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- List of Program Reports (visible on all pages) -->
    <div class="report-list-container">
        <div class="report-list-header">
            <h3>List Lesson Plan</h3>
            <div class="report-list-actions">
                <input type="text" id="searchReports" class="search-input" placeholder="Search">
                <div class="dropdown-wrapper">
                    <button class="btn-icon" id="columnFilterBtn" title="Column Filter">
                        <svg viewBox="0 0 24 24" width="20" height="20">
                            <path fill="currentColor" d="M3,2H21V2H21V4H20.92L14,10.92V22.91L10,18.91V10.91L3.09,4H3V2Z"/>
                        </svg>
                    </button>
                    <div class="dropdown-menu" id="columnFilterMenu" style="display:none;">
                        <div class="dropdown-header">Show/Hide Columns</div>
                        <label class="dropdown-item">
                            <input type="checkbox" class="column-toggle" data-column="0" checked>
                            <span>Program</span>
                        </label>
                        <label class="dropdown-item">
                            <input type="checkbox" class="column-toggle" data-column="1" checked>
                            <span>Date</span>
                        </label>
                        <label class="dropdown-item">
                            <input type="checkbox" class="column-toggle" data-column="2" checked>
                            <span>Location</span>
                        </label>
                        <label class="dropdown-item">
                            <input type="checkbox" class="column-toggle" data-column="3" checked>
                            <span>Time</span>
                        </label>
                        <label class="dropdown-item">
                            <input type="checkbox" class="column-toggle" data-column="4" checked>
                            <span>Students</span>
                        </label>
                        <label class="dropdown-item">
                            <input type="checkbox" class="column-toggle" data-column="5" checked>
                            <span>Teachers</span>
                        </label>
                        <label class="dropdown-item">
                            <input type="checkbox" class="column-toggle" data-column="6" checked>
                            <span>Admin</span>
                        </label>
                        <label class="dropdown-item">
                            <input type="checkbox" class="column-toggle" data-column="7" checked>
                            <span>Hadir Name</span>
                        </label>
                        <label class="dropdown-item">
                            <input type="checkbox" class="column-toggle" data-column="8" checked>
                            <span>Prepared By</span>
                        </label>
                        <label class="dropdown-item">
                            <input type="checkbox" class="column-toggle" data-column="9" checked>
                            <span>Verified By</span>
                        </label>
                    </div>
                </div>
                <div class="dropdown-wrapper">
                    <button class="btn-icon" id="exportBtn" title="Export">
                        <svg viewBox="0 0 24 24" width="20" height="20">
                            <path fill="currentColor" d="M14,2H6A2,2 0 0,0 4,4V20A2,2 0 0,0 6,22H18A2,2 0 0,0 20,20V8L14,2M18,20H6V4H13V9H18V20M12,19L8,15H10.5V12H13.5V15H16L12,19Z"/>
                        </svg>
                    </button>
                    <div class="dropdown-menu" id="exportMenu" style="display:none;">
                        <div class="dropdown-header">Export As</div>
                        <button class="dropdown-item export-option" data-format="json">
                            <span>JSON</span>
                        </button>
                        <button class="dropdown-item export-option" data-format="csv">
                            <span>CSV</span>
                        </button>
                        <button class="dropdown-item export-option" data-format="excel">
                            <span>MS-Excel</span>
                        </button>
                        <button class="dropdown-item export-option" data-format="xml">
                            <span>XML</span>
                        </button>
                        <button class="dropdown-item export-option" data-format="sql">
                            <span>SQL</span>
                        </button>
                        <button class="dropdown-item export-option" data-format="txt">
                            <span>TXT</span>
                        </button>
                    </div>
                </div>
                <button class="btn-icon" onclick="refreshReportList()" title="Refresh">
                    <svg viewBox="0 0 24 24" width="20" height="20">
                        <path fill="currentColor" d="M17.65,6.35C16.2,4.9 14.21,4 12,4A8,8 0 0,0 4,12A8,8 0 0,0 12,20C15.73,20 18.84,17.45 19.73,14H17.65C16.83,16.33 14.61,18 12,18A6,6 0 0,1 6,12A6,6 0 0,1 12,6C13.66,6 15.14,6.69 16.22,7.78L13,11H20V4L17.65,6.35Z"/>
                    </svg>
                </button>
            </div>
        </div>
        <div class="report-list-content">
            <table class="report-list-table" id="reportListTable">
                <thead>
                    <tr>
                        <th>Program</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Time</th>
                        <th>Students</th>
                        <th>Teachers</th>
                        <th>Admin</th>
                        <th>Hadir Name</th>
                        <th>Prepared By</th>
                        <th>Verified By</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="reportListBody">
                    <tr>
                        <td colspan="11" style="text-align:center;padding:20px;color:#999;">No reports found. Create your first report above.</td>
                    </tr>
                </tbody>
            </table>
            <div class="report-list-footer" id="reportListFooter">
                Showing 0 to 0 of 0 rows
            </div>
        </div>
    </div>

    <script src="program_report.js"></script>
    <!-- Modal popup for viewing/editing a report -->
    <div id="reportModal" class="modal" aria-hidden="true">
        <div class="modal-backdrop" id="modalBackdrop"></div>
        <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
            <div class="modal-header">
                <h2 id="modalTitle">View / Edit Report</h2>
                <button id="modalCloseBtn" class="btn">×</button>
            </div>
            <div class="modal-body">
                <div class="modal-section">
                    <label>Program</label>
                    <div><input type="text" id="modal_program" class="modal-input"></div>
                </div>
                <div class="modal-row">
                    <div class="modal-section">
                        <label>Date/Day</label>
                        <input type="text" id="modal_date" class="modal-input">
                    </div>
                    <div class="modal-section">
                        <label>Tempat</label>
                        <input type="text" id="modal_location" class="modal-input">
                    </div>
                    <div class="modal-section">
                        <label>Masa</label>
                        <input type="text" id="modal_time" class="modal-input">
                    </div>
                </div>
                <div class="modal-row">
                    <div class="modal-section">
                        <label>Jumlah Murid</label>
                        <input type="number" id="modal_students" class="modal-input">
                    </div>
                    <div class="modal-section">
                        <label>Teacher</label>
                        <input type="number" id="modal_teachers" class="modal-input">
                    </div>
                    <div class="modal-section">
                        <label>Admin</label>
                        <input type="number" id="modal_admin" class="modal-input">
                    </div>
                </div>
                <div class="modal-section">
                    <label>Hadir Bersama (Nama)</label>
                    <input type="text" id="modal_hadir_name" class="modal-input">
                </div>
                <div class="modal-section">
                    <label>Hadir (Jawatan)</label>
                    <input type="text" id="modal_hadir_title" class="modal-input">
                </div>
                <div class="modal-section">
                    <label>Additional Teachers</label>
                    <textarea id="modal_guru_additional" class="modal-textarea"></textarea>
                </div>

                <hr>
                <div class="modal-section">
                    <label>Activity Details</label>
                    <ul id="modal_activityList" class="modal-list" contenteditable="true"></ul>
                </div>
                <div class="modal-section">
                    <label>Report Summary</label>
                    <ul id="modal_summaryList" class="modal-list" contenteditable="true"></ul>
                </div>

                <hr>
                <div class="modal-section">
                    <label>Disediakan oleh (Nama)</label>
                    <input type="text" id="modal_prepared_name" class="modal-input">
                </div>
                <div class="modal-row">
                    <div class="modal-section">
                        <label>Jawatan</label>
                        <input type="text" id="modal_prepared_title" class="modal-input">
                    </div>
                    <div class="modal-section">
                        <label>Sekolah</label>
                        <input type="text" id="modal_prepared_school" class="modal-input">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button id="modalEditBtn" class="btn btn-primary">Edit</button>
                <button id="modalSaveBtn" class="btn btn-primary" style="display:none;">Save</button>
                <button id="modalCancelBtn" class="btn" style="display:none;">Cancel</button>
            </div>
        </div>
    </div>

        <!-- Delete confirmation modal -->
        <!-- changed: removed inline display:none; use aria-hidden and class control for animation -->
        <div id="deleteModal" class="modal delete-modal" aria-hidden="true">
            <div class="modal-backdrop" id="deleteModalBackdrop"></div>
            <div class="modal-content" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
                <div class="modal-header" style="display:flex;justify-content:flex-end;gap:6px;align-items:center;">
                    <div style="flex:1"></div>
                    <button id="deleteModalCloseBtn" class="btn" aria-label="Close">×</button>
                </div>
                <div class="modal-body" style="text-align:center;padding:6px 6px 22px;">
                    <div class="danger-icon" aria-hidden="true">!</div>
                    <h2 id="deleteModalTitle" style="margin:8px 0;font-weight:700;">Are you sure?</h2>
                    <p id="deleteModalMessage" style="color:#666;margin:6px 0 18px;">Delete Program Report</p>
                    <div style="display:flex;gap:12px;justify-content:center;margin-top:8px;">
                        <button id="deleteModalConfirmBtn" class="btn btn-primary">Yes, Delete it</button>
                        <button id="deleteModalCancelBtn" class="btn btn-danger">Cancel</button>
                    </div>
                </div>
            </div>
        </div>

    <!-- Modal control script: open/close with animation, and delete wiring -->
    <script>
    (function(){
        function showModal(modal){
            if(!modal) return;
            document.body.style.overflow = 'hidden';
            modal.setAttribute('aria-hidden','false');
            requestAnimationFrame(()=> modal.classList.add('show'));
        }
        function hideModal(modal){
            if(!modal) return;
            modal.classList.remove('show');
            function done(e){
                modal.setAttribute('aria-hidden','true');
                document.body.style.overflow = '';
                modal.removeEventListener('transitionend', done);
            }
            modal.addEventListener('transitionend', done);
        }

        // Report modal elements
        const reportModal = document.getElementById('reportModal');
        const reportBackdrop = document.getElementById('modalBackdrop');
        const reportClose = document.getElementById('modalCloseBtn');
        if(reportClose) reportClose.addEventListener('click', ()=> closeReportPopup());
        if(reportBackdrop) reportBackdrop.addEventListener('click', ()=> closeReportPopup());

        // Delete modal elements
        const deleteModal = document.getElementById('deleteModal');
        const deleteBackdrop = document.getElementById('deleteModalBackdrop');
        const deleteClose = document.getElementById('deleteModalCloseBtn');
        const deleteCancel = document.getElementById('deleteModalCancelBtn');
        const deleteConfirm = document.getElementById('deleteModalConfirmBtn');
        if(deleteClose) deleteClose.addEventListener('click', ()=> hideModal(deleteModal));
        if(deleteCancel) deleteCancel.addEventListener('click', ()=> hideModal(deleteModal));
        if(deleteBackdrop) deleteBackdrop.addEventListener('click', ()=> hideModal(deleteModal));

        // Expose showDeleteModal(options)
        window.showDeleteModal = function(options){
            options = options || {};
            const msg = options.message || 'Delete Program Report';
            const onConfirm = options.onConfirm;
            const msgEl = deleteModal.querySelector('#deleteModalMessage');
            if(msgEl) msgEl.textContent = msg;
            showModal(deleteModal);
            function confirmHandler(){
                try { if(typeof onConfirm === 'function') onConfirm(); }
                finally { hideModal(deleteModal); deleteConfirm.removeEventListener('click', confirmHandler); }
            }
            deleteConfirm.addEventListener('click', confirmHandler);
        };

        // Auto-wire any .btn-delete buttons (add class="btn-delete" and optional data-id/data-item)
        document.addEventListener('click', function(e){
            const btn = e.target.closest('.btn-delete');
            if(!btn) return;
            e.preventDefault();
            const item = btn.getAttribute('data-item') || 'this report';
            const id = btn.getAttribute('data-id');
            showDeleteModal({
                message: 'Delete ' + item + '?',
                onConfirm: function(){
                    if(id){
                        const row = document.querySelector('[data-report-id="'+id+'"]');
                        if(row) row.remove();
                    }
                    document.dispatchEvent(new CustomEvent('report:deleted', { detail: { id: id } }));
                }
            });
        });
    })();
    </script>
</body>
</html>