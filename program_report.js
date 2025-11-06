// Modal popup functions - MOVED OUTSIDE DOMContentLoaded to be globally accessible
function openReportPopup(reportId) {
    const modal = document.getElementById('reportModal');
    if (!modal) return;
    
    // Use the same show pattern as delete modal
    document.body.style.overflow = 'hidden';
    modal.setAttribute('aria-hidden', 'false');
    requestAnimationFrame(() => modal.classList.add('show'));
    
    // disable editing by default
    const modalAct = document.getElementById('modal_activityList'); 
    if (modalAct) modalAct.contentEditable = 'false';
    const modalSum = document.getElementById('modal_summaryList'); 
    if (modalSum) modalSum.contentEditable = 'false';
    window.currentReportId = reportId;
    
    // Load the report data
    viewReport(reportId);
}

function closeReportPopup() {
    const modal = document.getElementById('reportModal');
    if (!modal) return;
    
    // Use the same hide pattern as delete modal
    modal.classList.remove('show');
    
    function done(e) {
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        modal.removeEventListener('transitionend', done);
    }
    
    modal.addEventListener('transitionend', done);
}

// Edit/save/cancel logic for inline editable report
document.addEventListener('DOMContentLoaded', function() {
    const editBtn = document.getElementById('editBtn');
    const saveBtn = document.getElementById('saveBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    const editableSpans = Array.from(document.querySelectorAll('.editable-value'));

    // Save original values for cancel
    function snapshot() {
        editableSpans.forEach(sp => sp.dataset.original = sp.textContent);
    }

    function enterEditMode() {
        snapshot();
        editableSpans.forEach(sp => {
            sp.contentEditable = 'true';
            sp.classList.add('editing');
        });
        editBtn.style.display = 'none';
        saveBtn.style.display = 'inline-block';
        cancelBtn.style.display = 'inline-block';
    }

    if (editBtn) {
        editBtn.addEventListener('click', function(e) {
            e.preventDefault();
            enterEditMode();
        });
    }

    function exitEditMode() {
        editableSpans.forEach(sp => {
            sp.contentEditable = 'false';
            sp.classList.remove('editing');
        });
        editBtn.style.display = 'inline-block';
        saveBtn.style.display = 'none';
        cancelBtn.style.display = 'none';
    }

    function revertChanges() {
        editableSpans.forEach(sp => {
            if (sp.dataset.original !== undefined) sp.textContent = sp.dataset.original;
        });
        exitEditMode();
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function(e) {
            e.preventDefault();
            revertChanges();
        });
    }

    // Temporary (draft) save for Page 1: persist to localStorage only
    async function tempSavePage1() {
        if (!validateBeforeSave()) return false;

        // Aggregate dynamic guru inputs into guru_additional
        const additionalInputs = Array.from(document.querySelectorAll('.dynamic-guru-input'));
        if (additionalInputs.length > 0) {
            const joined = additionalInputs.map(i => i.value.trim()).filter(Boolean).join('\n');
            const guruAdditionalSpan = document.querySelector('.editable-value[data-name="guru_additional"]');
            if (guruAdditionalSpan) guruAdditionalSpan.textContent = joined;
        }

        // collect editable-values and signature text fields
        const draft = { page: 1, data: {} };
        document.querySelectorAll('.editable-value').forEach(el => {
            const name = el.dataset.name;
            if (!name) return;
            draft.data[name] = el.textContent.trim();
        });
        document.querySelectorAll('.editable-signature').forEach(sp => {
            const name = sp.dataset.name;
            if (!name) return;
            draft.data[name] = sp.textContent.trim();
        });

        // save to localStorage
        try {
            localStorage.setItem('program_report_draft_page1', JSON.stringify(draft));
            // mark draft saved so Next can be used
            const nextBtn = document.getElementById('nextBtn');
            if (nextBtn) nextBtn.style.display = 'inline-block';
            alert('Save successful!');
            return true;
        } catch (err) {
            console.error('Temp save page1 error', err);
            alert('Unable to save draft locally.');
            return false;
        }
    }

    if (saveBtn) {
        saveBtn.addEventListener('click', function(e) {
            e.preventDefault();
            tempSavePage1().then(success => {
                if (success) exitEditMode();
            });
        });
    }

    // Commit draft(s) to DB when user clicks "Save to DB"
    async function commitDraftsToDb() {
        try {
            const draft1Raw = localStorage.getItem('program_report_draft_page1');
            const draft2Raw = localStorage.getItem('program_report_draft_page2');
            let reportId = document.body.dataset.reportId || window.currentReportId || null;

            // If we have draft page1, post it first (server will create or update and return report_id)
            if (draft1Raw) {
                const draft1 = JSON.parse(draft1Raw);
                const formData = new FormData();
                for (const k in draft1.data) {
                    formData.append(k, draft1.data[k]);
                }
                if (reportId) formData.append('report_id', reportId);
                formData.append('action', 'save_page1');

                const resp = await fetch('program_report_controller.php', { method: 'POST', body: formData });
                const data = await resp.json();
                if (!data.success) {
                    alert('Error saving to DB: ' + (data.message || 'Page 1 was not saved.'));
                    return false;
                }
                if (data.report_id) {
                    reportId = data.report_id;
                    savedReportId = reportId;
                    try { document.body.dataset.reportId = reportId; } catch (e) {}
                }
            }

            // If we have draft page2, post it next
            if (draft2Raw) {
                if (!reportId) {
                    alert('Report ID not found; please save page 1 to the DB first.');
                    return;
                }
                const draft2 = JSON.parse(draft2Raw);
                const formData2 = new FormData();
                formData2.append('report_id', reportId);
                // draft2 stores arrays for activity and summary
                if (draft2.data.activity_items) formData2.append('activity_items', JSON.stringify(draft2.data.activity_items));
                if (draft2.data.summary_items) formData2.append('summary_items', JSON.stringify(draft2.data.summary_items));
                formData2.append('action', 'save_page2');

                const resp2 = await fetch('program_report_controller.php', { method: 'POST', body: formData2 });
                const data2 = await resp2.json();
                if (!data2.success) {
                    alert('Error saving page 2 to DB: ' + (data2.message || 'Page 2 was not saved.'));
                    return false;
                }
            }

            alert('Drafts successfully saved to the database.');
            // clear drafts after successful commit
            localStorage.removeItem('program_report_draft_page1');
            localStorage.removeItem('program_report_draft_page2');
            // refresh list
            loadReportList();
            return true;
        } catch (err) {
            console.error('Commit drafts error', err);
            alert('Error saving drafts to DB. Please try again.');
            return false;
        }
    }

    const saveToDbBtn = document.getElementById('saveToDbBtn');
    if (saveToDbBtn) {
        saveToDbBtn.style.display = 'inline-block';
        saveToDbBtn.addEventListener('click', function(e) {
            e.preventDefault();
            commitDraftsToDb();
        });
    }

    // Simple validation: required fields must not be empty
    function validateBeforeSave() {
        const required = ['program','date','location','time','students','teachers','admin'];
        for (let name of required) {
            const el = document.querySelector('.editable-value[data-name="' + name + '"]');
            if (!el || !el.textContent.trim()) {
                alert('Please fill in the field: ' + name);
                el && el.focus();
                return false;
            }
        }
        return true;
    }

    // Collect values and send to controller
    // track saved report id so page2 can only be viewed after saving (MUST BE ACCESSIBLE)
    let savedReportId = null;

    async function saveChanges() {
        // validate required fields first
        if (!validateBeforeSave()) return false;

        // If there are any dynamic guru inputs, aggregate them into guru_additional span
        const additionalInputs = Array.from(document.querySelectorAll('.dynamic-guru-input'));
        if (additionalInputs.length > 0) {
            const joined = additionalInputs.map(i => i.value.trim()).filter(Boolean).join('\n');
            const guruAdditionalSpan = document.querySelector('.editable-value[data-name="guru_additional"]');
            if (guruAdditionalSpan) guruAdditionalSpan.textContent = joined;
        }

        const formData = new FormData();

        // Collect page1 editable values
        document.querySelectorAll('.editable-value').forEach(el => {
            const name = el.dataset.name;
            if (!name) return;
            formData.append(name, el.textContent.trim());
        });

        // Collect signature fields
        document.querySelectorAll('.editable-signature').forEach(sp => {
            const name = sp.dataset.name;
            if (!name) return;
            formData.append(name, sp.textContent.trim());
        });

        // include report id when editing existing report
        const rid = document.body.dataset.reportId || window.currentReportId || savedReportId;
        if (rid) formData.append('report_id', rid);

        formData.append('action', 'save_page1');

        try {
            const resp = await fetch('program_report_controller.php', { method: 'POST', body: formData });
            const data = await resp.json();
            if (data.success) {
                // controller should return the report id when creating
                if (data.report_id) {
                    savedReportId = data.report_id;
                    try { document.body.dataset.reportId = savedReportId; } catch(e) {}
                }
                alert(data.message || 'Page 1 saved successfully.');
                // SHOW NEXT BUTTON after successful save
                const nextBtn = document.getElementById('nextBtn');
                if (nextBtn) nextBtn.style.display = 'inline-block';
                return true;
            } else {
                alert('Error: ' + (data.message || 'Unable to save.'));
                return false;
            }
        } catch (err) {
            console.error('Save error', err);
            alert('Error while saving. Please try again.');
            return false;
        }
    }

    // Signature file validation & preview handlers
    function initSignatureInputs() {
        document.querySelectorAll('.signature-file-input').forEach(input => {
            input.addEventListener('change', function(e) {
                const file = input.files[0];
                const previewImg = input.parentElement.querySelector('.signature-preview-img');
                if (!file) return;
                // Validate type and size
                if (file.type !== 'image/png') {
                    alert('Please select a PNG file for the signature.');
                    input.value = '';
                    if (previewImg) { previewImg.src = ''; previewImg.style.display = 'none'; }
                    return;
                }
                const maxBytes = 2 * 1024 * 1024; // 2MB
                if (file.size > maxBytes) {
                    alert('File size must be 2MB or less.');
                    input.value = '';
                    if (previewImg) { previewImg.src = ''; previewImg.style.display = 'none'; }
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(ev) {
                    if (previewImg) { previewImg.src = ev.target.result; previewImg.style.display = 'block'; }
                };
                reader.readAsDataURL(file);
            });
        });
    }
    // Initialize signature inputs on load
    initSignatureInputs();

    // Next button on page 1 to page 2
    const nextBtn = document.getElementById('nextBtn');
    if (nextBtn) {
        nextBtn.addEventListener('click', async function(e) {
            e.preventDefault();

            // Allow navigation if we already have a saved report id OR a local draft exists.
            const draftExists = !!localStorage.getItem('program_report_draft_page1');

            if (!savedReportId && !draftExists) {
                // Attempt an automatic temporary draft save so user can proceed without losing data.
                const autoSaved = await tempSavePage1();
                if (!autoSaved) {
                    // tempSavePage1 already alerted the user to any validation/errors
                    return;
                }
            }

            const nextUrl = nextBtn.dataset.next;
            if (nextUrl && nextUrl.startsWith('#')) {
                const target = document.querySelector(nextUrl);
                if (target) {
                    document.querySelectorAll('.page').forEach(p => p.style.display = 'none');
                    target.style.display = '';
                    window.scrollTo(0,0);
                }
            }
        });
    }

    // Modal UI wiring (hamburger of handlers)
        const modalCloseBtn = document.getElementById('modalCloseBtn');
        const modalBackdrop = document.getElementById('modalBackdrop');
        const modalEditBtn = document.getElementById('modalEditBtn');
        const modalSaveBtn = document.getElementById('modalSaveBtn');
        const modalCancelBtn = document.getElementById('modalCancelBtn');

        if (modalCloseBtn) modalCloseBtn.addEventListener('click', closeReportPopup);
        if (modalBackdrop) modalBackdrop.addEventListener('click', closeReportPopup);

        if (modalEditBtn) modalEditBtn.addEventListener('click', function() {
            // enable inputs and lists for editing
            ['modal_program','modal_date','modal_location','modal_time','modal_students','modal_teachers','modal_admin','modal_hadir_name','modal_hadir_title','modal_guru_additional','modal_prepared_name','modal_prepared_title','modal_prepared_school'].forEach(id => {
                const el = document.getElementById(id); if (el) el.disabled = false;
            });
            const a = document.getElementById('modal_activityList'); if (a) a.contentEditable = 'true';
            const s = document.getElementById('modal_summaryList'); if (s) s.contentEditable = 'true';
            modalEditBtn.style.display = 'none';
            modalSaveBtn.style.display = 'inline-block';
            modalCancelBtn.style.display = 'inline-block';
        });

        if (modalCancelBtn) modalCancelBtn.addEventListener('click', function() { location.reload(); });

        if (modalSaveBtn) modalSaveBtn.addEventListener('click', async function() {
            const rid = window.currentReportId || document.body.dataset.reportId;
            if (!rid) { alert('Report ID not set'); return; }

            const formData = new FormData();
            formData.append('report_id', rid);
            ['modal_program','modal_date','modal_location','modal_time','modal_students','modal_teachers','modal_admin','modal_hadir_name','modal_hadir_title','modal_guru_additional','modal_prepared_name','modal_prepared_title','modal_prepared_school'].forEach(id => {
                const el = document.getElementById(id); if (el) formData.append(el.id.replace('modal_',''), el.value);
            });
            // collect activity/summary list items
            const actList = document.getElementById('modal_activityList');
            const sumList = document.getElementById('modal_summaryList');
            if (actList) {
                const items = Array.from(actList.querySelectorAll('li')).map(li => li.textContent.trim());
                formData.append('activity_items', JSON.stringify(items));
            }
            if (sumList) {
                const items = Array.from(sumList.querySelectorAll('li')).map(li => li.textContent.trim());
                formData.append('summary_items', JSON.stringify(items));
            }
            formData.append('action', 'save_page1');

            try {
                const resp = await fetch('program_report_controller.php', { method: 'POST', body: formData });
                const data = await resp.json();
                if (data.success) {
                    alert(data.message || 'Saved');
                    closeReportPopup();
                    loadReportList();
                } else {
                    alert('Error: ' + (data.message || 'Unable to save.'));
                }
            } catch (err) {
                console.error('Save error', err);
                alert('Error while saving. Please try again.');
            }
        });

    // Back button on page2
    const backBtn = document.getElementById('backBtn');
    if (backBtn) {
        backBtn.addEventListener('click', function(e) {
            e.preventDefault();
            // show page1
            const p1 = document.getElementById('page1');
            const p2 = document.getElementById('page2');
            if (p1 && p2) {
                p2.style.display = 'none';
                p1.style.display = '';
                window.scrollTo(0,0);
            }
        });
    }

    // Page 2 Edit/Save/Cancel functionality
    const editPage2Btn = document.getElementById('editPage2Btn');
    const savePage2Btn = document.getElementById('savePage2Btn');
    const cancelPage2Btn = document.getElementById('cancelPage2Btn');
    const nextBtn2 = document.getElementById('nextBtn2');
    const activityList = document.getElementById('activityList');
    const summaryList = document.getElementById('summaryList');
    
    let page2OriginalActivity = '';
    let page2OriginalSummary = '';
    let page2Saved = false;

    function enterPage2EditMode() {
        // Save original HTML content
        if (activityList) page2OriginalActivity = activityList.innerHTML;
        if (summaryList) page2OriginalSummary = summaryList.innerHTML;
        
        // Enable editing
        if (activityList) activityList.contentEditable = 'true';
        if (summaryList) summaryList.contentEditable = 'true';
        
        // Toggle buttons
        if (editPage2Btn) editPage2Btn.style.display = 'none';
        if (savePage2Btn) savePage2Btn.style.display = 'inline-block';
        if (cancelPage2Btn) cancelPage2Btn.style.display = 'inline-block';
    }

    function exitPage2EditMode() {
        // Disable editing
        if (activityList) activityList.contentEditable = 'true'; // Keep editable but show as not editing
        if (summaryList) summaryList.contentEditable = 'true';
        
        // Toggle buttons
        if (editPage2Btn) editPage2Btn.style.display = 'inline-block';
        if (savePage2Btn) savePage2Btn.style.display = 'none';
        if (cancelPage2Btn) cancelPage2Btn.style.display = 'none';
    }

    function revertPage2Changes() {
        if (activityList) activityList.innerHTML = page2OriginalActivity;
        if (summaryList) summaryList.innerHTML = page2OriginalSummary;
        exitPage2EditMode();
    }

    async function tempSavePage2() {
        // determine report id from multiple possible sources (persisted dataset, modal, or saved var)
        // Temp-save page 2 (activity & summary) into localStorage
        if (!activityList || !summaryList) {
            alert('Error: Element not found.');
            return;
        }

        const activityItems = Array.from(activityList.querySelectorAll('li')).map(li => li.textContent.trim()).filter(Boolean);
        const summaryItems = Array.from(summaryList.querySelectorAll('li')).map(li => li.textContent.trim()).filter(Boolean);

        if (activityItems.length === 0) {
            alert('Please enter at least one activity item.');
            return;
        }
        if (summaryItems.length === 0) {
            alert('Please enter at least one report summary item.');
            return;
        }

        const draft2 = { page: 2, data: { activity_items: activityItems, summary_items: summaryItems } };
        try {
            localStorage.setItem('program_report_draft_page2', JSON.stringify(draft2));
            page2Saved = true; // allow Next
            exitPage2EditMode();
            if (nextBtn2) nextBtn2.style.display = 'inline-block';
            alert('Page 2 draft saved locally. Click "Save to DB" to persist to the database.');
        } catch (err) {
            console.error('Temp save page2 error', err);
            alert('Unable to save page 2 draft locally.');
        }
    }

    if (editPage2Btn) {
        editPage2Btn.addEventListener('click', function(e) {
            e.preventDefault();
            enterPage2EditMode();
        });
    }

    if (savePage2Btn) {
        savePage2Btn.addEventListener('click', function(e) {
            e.preventDefault();
            tempSavePage2();
        });
    }

    if (cancelPage2Btn) {
        cancelPage2Btn.addEventListener('click', function(e) {
            e.preventDefault();
            revertPage2Changes();
        });
    }

    // Add activity point button
    const addActivityBtn = document.getElementById('addActivityBtn');
    if (addActivityBtn) {
        addActivityBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (activityList) {
                const newLi = document.createElement('li');
                newLi.textContent = '';
                activityList.appendChild(newLi);
                newLi.focus();
            }
        });
    }

    // Add summary point button
    const addSummaryBtn = document.getElementById('addSummaryBtn');
    if (addSummaryBtn) {
        addSummaryBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (summaryList) {
                const newLi = document.createElement('li');
                newLi.textContent = '';
                summaryList.appendChild(newLi);
                newLi.focus();
            }
        });
    }

    // Add teacher button - appends dynamic teacher input fields which will be saved into guru_additional
    const addTeacherBtn = document.getElementById('addTeacherBtn');
    const additionalTeachersContainer = document.getElementById('additionalTeachersContainer');
    if (addTeacherBtn && additionalTeachersContainer) {
        addTeacherBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const wrapper = document.createElement('div');
            wrapper.style.display = 'flex';
            wrapper.style.gap = '8px';

            const inp = document.createElement('input');
            inp.type = 'text';
            inp.className = 'dynamic-guru-input';
            inp.placeholder = 'Teacher Name / Position (e.g., Ahmad bin Ali - Senior Teacher)';
            inp.style.flex = '1';
            inp.style.padding = '6px 8px';
            inp.style.border = '1px solid #ddd';
            inp.style.borderRadius = '4px';

            const remove = document.createElement('button');
            remove.className = 'btn';
            remove.type = 'button';
            remove.textContent = 'Remove';
            remove.addEventListener('click', function(ev) {
                ev.preventDefault();
                wrapper.remove();
            });

            wrapper.appendChild(inp);
            wrapper.appendChild(remove);
            additionalTeachersContainer.appendChild(wrapper);
            inp.focus();
        });
    }

    // Next button on page2 to page3 (nextBtn2 already declared above)
    if (nextBtn2) {
        nextBtn2.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Check if page 2 is saved
            if (!page2Saved) {
                alert('Please save page 2 before proceeding to page 3.');
                return;
            }
            
            const nextUrl = nextBtn2.dataset.next;
            if (nextUrl && nextUrl.startsWith('#')) {
                const target = document.querySelector(nextUrl);
                if (target) {
                    document.querySelectorAll('.page').forEach(p => p.style.display = 'none');
                    target.style.display = '';
                    window.scrollTo(0,0);
                }
            }
        });
    }

    // Back button on page3
    const backBtn2 = document.getElementById('backBtn2');
    if (backBtn2) {
        backBtn2.addEventListener('click', function(e) {
            e.preventDefault();
            const p2 = document.getElementById('page2');
            const p3 = document.getElementById('page3');
            if (p2 && p3) {
                p3.style.display = 'none';
                p2.style.display = '';
                window.scrollTo(0,0);
            }
        });
    }

    // Page 3 Edit/Save/Cancel functionality
    const editPage3Btn = document.getElementById('editPage3Btn');
    const savePage3Btn = document.getElementById('savePage3Btn');
    const cancelPage3Btn = document.getElementById('cancelPage3Btn');
    const editableSignatureInputs = document.querySelectorAll('.editable-signature-input');
    // Ensure print button variable exists to avoid ReferenceError if the element is not present in the DOM
    const printBtn = document.getElementById('printBtn');
    
    let page3Saved = false;
    let page3OriginalValues = {};

    function snapshotPage3() {
        page3OriginalValues = {};
        editableSignatureInputs.forEach(input => {
            const name = input.dataset.name;
            if (name) {
                page3OriginalValues[name] = input.value;
            }
        });
    }

    function enterPage3EditMode() {
        snapshotPage3();
        editableSignatureInputs.forEach(input => {
            input.disabled = false;
            input.style.backgroundColor = '#fffacd';
        });
        // If date inputs are empty, default them to today's date (format YYYY-MM-DD)
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0');
        const dd = String(today.getDate()).padStart(2, '0');
        const iso = `${yyyy}-${mm}-${dd}`;
        editableSignatureInputs.forEach(input => {
            const name = input.dataset.name;
            if ((name === 'prepared_date' || name === 'verified_date') && (!input.value || input.value.trim() === '')) {
                try { input.value = iso; } catch (e) { /* ignore */ }
            }
        });
        if (editPage3Btn) editPage3Btn.style.display = 'none';
        if (savePage3Btn) savePage3Btn.style.display = 'inline-block';
        if (cancelPage3Btn) cancelPage3Btn.style.display = 'inline-block';
    }

    function exitPage3EditMode() {
        editableSignatureInputs.forEach(input => {
            input.disabled = false;
            input.style.backgroundColor = 'transparent';
        });
        if (editPage3Btn) editPage3Btn.style.display = 'inline-block';
        if (savePage3Btn) savePage3Btn.style.display = 'none';
        if (cancelPage3Btn) cancelPage3Btn.style.display = 'none';
    }

    function revertPage3Changes() {
        editableSignatureInputs.forEach(input => {
            const name = input.dataset.name;
            if (name && page3OriginalValues[name] !== undefined) {
                input.value = page3OriginalValues[name];
            }
        });
        exitPage3EditMode();
    }

    async function savePage3Changes() {
        // determine report id from multiple possible sources (persisted dataset, modal, or saved var)
        let rid = document.body.dataset.reportId || window.currentReportId || savedReportId;
        if (!rid) {
            // If user has a local draft for page1, try to commit it to the DB automatically
            const draft1Raw = localStorage.getItem('program_report_draft_page1');
            if (draft1Raw) {
                const committed = await commitDraftsToDb();
                if (!committed) {
                    // commitDraftsToDb will have alerted the user to the error
                    return;
                }
                // re-read report id after commit
                rid = document.body.dataset.reportId || window.currentReportId || savedReportId;
            }
        }

        if (!rid) {
            alert('Please save the first page before saving the third page. (Report ID not found)');
            console.error('savePage3Changes: report id missing. body.dataset.reportId=', document.body.dataset.reportId, 'window.currentReportId=', window.currentReportId, 'savedReportId=', savedReportId);
            return;
        }

        // Collect signature data from input fields
        const formData = new FormData();
        formData.append('report_id', rid);
        formData.append('action', 'save_page3');

        editableSignatureInputs.forEach(input => {
            const name = input.dataset.name;
            if (name) {
                formData.append(name, input.value.trim());
            }
        });

        // Attach signature files (if any)
        document.querySelectorAll('.signature-file-input').forEach(fileInput => {
            const fname = fileInput.dataset.name;
            if (fileInput.files && fileInput.files[0]) {
                formData.append(fname, fileInput.files[0]);
            }
        });

        // Collect photo data (base64)
        const photoBoxes = document.querySelectorAll('.photo-box');
        const photos = [];
        photoBoxes.forEach((box, index) => {
            const img = box.querySelector('.program-photo');
            if (img && img.src && img.src.startsWith('data:')) {
                photos.push({
                    index: index + 1,
                    data: img.src
                });
            }
        });
        formData.append('photos', JSON.stringify(photos));

        try {
            const resp = await fetch('program_report_controller.php', {
                method: 'POST',
                body: formData
            });
            const data = await resp.json();
            if (data.success) {
                alert('Page 3 saved successfully.');
                page3Saved = true;
                exitPage3EditMode();
                // Show print button after successful save
                if (printBtn) printBtn.style.display = 'inline-block';
            } else {
                alert('Error: ' + (data.message || 'Unable to save page 3.'));
            }
        } catch (err) {
            console.error(err);
            alert('Error saving page 3. Please try again.');
        }
    }

    if (editPage3Btn) {
        editPage3Btn.addEventListener('click', function(e) {
            e.preventDefault();
            enterPage3EditMode();
        });
    }

    if (savePage3Btn) {
        savePage3Btn.addEventListener('click', function(e) {
            e.preventDefault();
            savePage3Changes();
        });
    }

    if (cancelPage3Btn) {
        cancelPage3Btn.addEventListener('click', function(e) {
            e.preventDefault();
            revertPage3Changes();
        });
    }

    if (printBtn) {
        printBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.print();
        });
    }

    // Photo upload and remove handlers
    let photoCounter = 2; // Start from 2 since we have 2 initial boxes

    function updatePhotoBoxRemovability() {
        const photoBoxes = document.querySelectorAll('.photo-box');
        const totalBoxes = photoBoxes.length;
        
        photoBoxes.forEach(box => {
            if (totalBoxes > 2) {
                box.classList.add('can-remove');
            } else {
                box.classList.remove('can-remove');
            }
        });
    }

    function initPhotoBox(box) {
        const fileInput = box.querySelector('.photo-upload-input');
        const img = box.querySelector('.program-photo');
        const removeBtn = box.querySelector('.photo-remove-btn');

        // Click handling for opening the hidden file input is done via
        // a delegated listener on the photo grid to avoid duplicate
        // triggers for dynamic and existing boxes.

        // Handle file selection
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
                if (file && file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(event) {
                        if (img) {
                            img.src = event.target.result;
                            // Ensure the image is visible (CSS uses .has-photo but enforce here too)
                            try { img.style.display = 'block'; } catch (e) {}
                        }
                        box.classList.add('has-photo');
                    };
                    reader.readAsDataURL(file);
                }
        });

        // Handle remove button
        removeBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            const photoBoxes = document.querySelectorAll('.photo-box');
            
            // Only allow removal if more than 2 boxes exist
            if (photoBoxes.length > 2) {
                box.remove();
                updatePhotoBoxRemovability();
            } else {
                // If minimum boxes, just clear the photo
                img.src = '';
                fileInput.value = '';
                box.classList.remove('has-photo');
            }
        });
    }

    // Initialize existing photo boxes
    document.querySelectorAll('.photo-box').forEach(box => {
        initPhotoBox(box);
    });

    // Add more photos button
    const addPhotoBtn = document.getElementById('addPhotoBtn');
    if (addPhotoBtn) {
        addPhotoBtn.addEventListener('click', function() {
            photoCounter++;
            const photoGrid = document.getElementById('photoGrid');
            
            // Create new photo box
            const newBox = document.createElement('div');
            newBox.className = 'photo-box can-remove';
            newBox.dataset.photoIndex = photoCounter;
            newBox.innerHTML = `
                <input type="file" class="photo-upload-input" accept="image/*" style="display:none;">
                <button class="photo-remove-btn" style="display:none;">×</button>
                <div class="photo-upload-placeholder">
                    <svg class="upload-icon" viewBox="0 0 24 24" width="48" height="48">
                        <path fill="currentColor" d="M9,16V10H5L12,3L19,10H15V16H9M5,20V18H19V20H5Z"/>
                    </svg>
                    <div class="upload-text">Upload Photo</div>
                </div>
                <img src="" alt="Program Photo ${photoCounter}" class="program-photo" style="display:none;">
            `;
            
            // Insert before the add button
            photoGrid.insertBefore(newBox, addPhotoBtn);
            
            // Initialize the new box
            initPhotoBox(newBox);
            
            // Update removability of all boxes
            updatePhotoBoxRemovability();
        });
    }

    // Delegate click/change events on the photo grid to support dynamic boxes
    const photoGrid = document.getElementById('photoGrid');
    if (photoGrid) {
        // Clicking a photo-box (or its placeholder) should open its hidden file input
        photoGrid.addEventListener('click', function(e) {
            const box = e.target.closest('.photo-box');
            if (!box) return;
            // If clicked the remove button, ignore (remove handled in initPhotoBox)
            if (e.target.classList.contains('photo-remove-btn')) return;
            const input = box.querySelector('.photo-upload-input');
            if (input) input.click();
        });

        // Handle file selection via delegation (works for dynamic inputs too)
        photoGrid.addEventListener('change', function(e) {
            const input = e.target;
            if (!input.classList || !input.classList.contains('photo-upload-input')) return;
            const box = input.closest('.photo-box');
            if (!box) return;
            const file = input.files && input.files[0];
            const img = box.querySelector('.program-photo');
            if (!file) return;
            if (file && file.type && file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = function(ev) {
                    if (img) {
                        img.src = ev.target.result;
                        try { img.style.display = 'block'; } catch (er) {}
                    }
                    box.classList.add('has-photo');
                };
                reader.readAsDataURL(file);
            } else {
                alert('Please select an image file.');
                input.value = '';
            }
        });
    }

    // Initial update
    updatePhotoBoxRemovability();

    // small UX: allow pressing Enter in editing numeric fields to blur
    document.addEventListener('keydown', function(e){
        if (e.key === 'Escape') revertChanges();
    });

    // Load report list on page load
    loadReportList();

});

// Report List Functions
async function loadReportList() {
    try {
        const resp = await fetch('program_report_controller.php?action=list');
        const data = await resp.json();
        
        if (data.success && data.reports) {
            displayReportList(data.reports);
        }
    } catch (err) {
        console.error('Error loading report list:', err);
    }
}

function displayReportList(reports) {
    const tbody = document.getElementById('reportListBody');
    const footer = document.getElementById('reportListFooter');
    
    if (!tbody) return;
    
    if (reports.length === 0) {
        tbody.innerHTML = '<tr><td colspan="11" style="text-align:center;padding:20px;color:#999;">No reports found. Create your first report above.</td></tr>';
        if (footer) footer.textContent = 'Showing 0 to 0 of 0 rows';
        return;
    }
    
    tbody.innerHTML = reports.map(report => `
        <tr>
            <td>${escapeHtml(report.program || '-')}</td>
            <td>${escapeHtml(report.date || '-')}</td>
            <td>${escapeHtml(report.location || '-')}</td>
            <td>${escapeHtml(report.time || '-')}</td>
            <td>${report.students_count || 0}</td>
            <td>${report.teachers_count || 0}</td>
            <td>${report.admin_count || 0}</td>
            <td>${escapeHtml(report.hadir_name || '-')}</td>
            <td>${escapeHtml(report.prepared_by_name || '-')}</td>
            <td>${escapeHtml(report.verified_by_name || '-')}</td>
            <td>
                <div style="display:flex;gap:8px;">
                    <!-- explicit classes added so CSS gradient/size applies reliably -->
                    <button class="btn-view btn btn-xs btn-rounded btn-icon btn-gradient-primary" onclick="openReportPopup(${report.id})" title="View Report" aria-label="View">
                        <svg viewBox="0 0 24 24" width="20" height="20">
                            <path fill="currentColor" d="M12,9A3,3 0 0,0 9,12A3,3 0 0,0 12,15A3,3 0 0,0 15,12A3,3 0 0,0 12,9M12,17A5,5 0 0,1 7,12A5,5 0 0,1 12,7A5,5 0 0,1 17,12A5,5 0 0,1 12,17M12,4.5C7,4.5 2.73,7.61 1,12C2.73,16.39 7,19.5 12,19.5C17,19.5 21.27,16.39 23,12C21.27,7.61 17,4.5 12,4.5Z"/>
                        </svg>
                    </button>
                    <button class="btn-delete btn btn-xs btn-rounded btn-icon btn-gradient-danger" onclick="openDeleteModal(${report.id})" title="Delete Report" aria-label="Delete">
                        <svg viewBox="0 0 24 24" width="20" height="20">
                            <path fill="currentColor" d="M19,4H15.5L14.5,3H9.5L8.5,4H5V6H19M6,19A2,2 0 0,0 8,21H16A2,2 0 0,0 18,19V7H6V19Z"/>
                        </svg>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
    
    if (footer) {
        footer.textContent = `Showing 1 to ${reports.length} of ${reports.length} rows`;
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function refreshReportList() {
    loadReportList();
}

function viewReport(reportId) {
    // Fetch report details and populate the form for viewing/editing
    fetch(`program_report_controller.php?action=view&id=${reportId}`)
        .then(resp => resp.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Unable to load report.');
                return;
            }

            const report = data.report || {};
            const activities = data.activities || [];
            const summaries = data.summaries || [];

            // Populate modal fields (not page1 fields)
            const modalFields = ['modal_program','modal_date','modal_location','modal_time','modal_students','modal_teachers','modal_admin','modal_hadir_name','modal_hadir_title','modal_guru_additional','modal_prepared_name','modal_prepared_title','modal_prepared_school'];
            
            modalFields.forEach(id => {
                const el = document.getElementById(id);
                if (!el) return;
                const fieldName = id.replace('modal_', '');
                
                if (fieldName === 'students' || fieldName === 'teachers' || fieldName === 'admin') {
                    const key = fieldName + '_count';
                    el.value = report[key] !== undefined && report[key] !== null ? report[key] : '';
                } else if (report.hasOwnProperty(fieldName)) {
                    el.value = report[fieldName] !== null ? report[fieldName] : '';
                }
            });

            // Populate activity list and summary list in modal
            const activityList = document.getElementById('modal_activityList');
            const summaryList = document.getElementById('modal_summaryList');
            
            if (activityList) {
                if (activities.length === 0 && report.activity_details) {
                    activityList.innerHTML = report.activity_details ? report.activity_details : '';
                } else {
                    activityList.innerHTML = activities.map(a => `<li>${escapeHtml(a.activity_text)}</li>`).join('');
                }
                activityList.contentEditable = 'false';
            }
            
            if (summaryList) {
                if (summaries.length === 0 && report.summary_report) {
                    summaryList.innerHTML = report.summary_report ? report.summary_report : '';
                } else {
                    summaryList.innerHTML = summaries.map(s => `<li>${escapeHtml(s.summary_text)}</li>`).join('');
                }
                summaryList.contentEditable = 'false';
            }

            window.currentReportId = reportId;

        }).catch(err => {
            console.error('Error fetching report:', err);
            alert('Error loading report. Please try again.');
        });
}

async function deleteReport(reportId) {
    // Keep backward compatibility: if called directly, ask for confirm and proceed
    if (!confirm('Are you sure you want to delete this report? This action cannot be undone.')) {
        return;
    }
    await performDelete(reportId);
}

// Perform deletion without confirm (used by modal confirm)
async function performDelete(reportId) {
    try {
        const formData = new FormData();
        formData.append('report_id', reportId);
        formData.append('action', 'delete');

        const resp = await fetch('program_report_controller.php', {
            method: 'POST',
            body: formData
        });
        const data = await resp.json();

        if (data.success) {
            // If delete initiated from modal, close it
            try { closeDeleteModal(); } catch (e) {}
            alert(data.message || 'Laporan berjaya dipadam.');
            loadReportList(); // Refresh the list
        } else {
            alert('Error: ' + (data.message || 'Unable to delete report.'));
        }
    } catch (err) {
        console.error('Error deleting report:', err);
    alert('Error deleting report. Please try again.');
    }
}

// Modal-driven delete flow
function openDeleteModal(reportId) {
    window.pendingDeleteId = reportId;
    const modal = document.getElementById('deleteModal');
    if (!modal) {
        // fallback to immediate delete
        deleteReport(reportId);
        return;
    }
    const msg = document.getElementById('deleteModalMessage');
    if (msg) msg.textContent = 'Delete Program Report ID: ' + reportId;
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';

    // wire buttons (idempotent)
    const confirmBtn = document.getElementById('deleteModalConfirmBtn');
    const cancelBtn = document.getElementById('deleteModalCancelBtn');
    const closeBtn = document.getElementById('deleteModalCloseBtn');
    const backdrop = document.getElementById('deleteModalBackdrop');

    if (confirmBtn) {
        confirmBtn.onclick = async function() {
            const id = window.pendingDeleteId;
            if (id) await performDelete(id);
        };
    }
    if (cancelBtn) cancelBtn.onclick = closeDeleteModal;
    if (closeBtn) closeBtn.onclick = closeDeleteModal;
    if (backdrop) backdrop.onclick = closeDeleteModal;
}

function closeDeleteModal() {
    const modal = document.getElementById('deleteModal');
    if (!modal) return;
    modal.style.display = 'none';
    document.body.style.overflow = '';
    window.pendingDeleteId = null;
}

// Search functionality
const searchInput = document.getElementById('searchReports');
if (searchInput) {
    searchInput.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const rows = document.querySelectorAll('#reportListBody tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    });
}

// Column Filter Functionality
const columnFilterBtn = document.getElementById('columnFilterBtn');
const columnFilterMenu = document.getElementById('columnFilterMenu');
const columnToggles = document.querySelectorAll('.column-toggle');

// Toggle dropdown menu
if (columnFilterBtn) {
    columnFilterBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        columnFilterMenu.style.display = columnFilterMenu.style.display === 'none' ? 'block' : 'none';
        // Close export menu if open
        if (exportMenu) exportMenu.style.display = 'none';
    });
}

// Handle column visibility toggle
columnToggles.forEach(toggle => {
    toggle.addEventListener('change', function() {
        const columnIndex = parseInt(this.dataset.column);
        const table = document.getElementById('reportListTable');
        const headerCells = table.querySelectorAll('thead th');
        const rows = table.querySelectorAll('tbody tr');
        
        if (this.checked) {
            // Show column
            if (headerCells[columnIndex]) {
                headerCells[columnIndex].classList.remove('hidden-column');
            }
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells[columnIndex]) {
                    cells[columnIndex].classList.remove('hidden-column');
                }
            });
        } else {
            // Hide column
            if (headerCells[columnIndex]) {
                headerCells[columnIndex].classList.add('hidden-column');
            }
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells[columnIndex]) {
                    cells[columnIndex].classList.add('hidden-column');
                }
            });
        }
    });
});

// Export Functionality
const exportBtn = document.getElementById('exportBtn');
const exportMenu = document.getElementById('exportMenu');
const exportOptions = document.querySelectorAll('.export-option');

// Toggle export dropdown menu
if (exportBtn) {
    exportBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        exportMenu.style.display = exportMenu.style.display === 'none' ? 'block' : 'none';
        // Close column filter menu if open
        if (columnFilterMenu) columnFilterMenu.style.display = 'none';
    });
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(e) {
    if (columnFilterMenu && !columnFilterBtn.contains(e.target)) {
        columnFilterMenu.style.display = 'none';
    }
    if (exportMenu && !exportBtn.contains(e.target)) {
        exportMenu.style.display = 'none';
    }
});

// Export data in different formats
exportOptions.forEach(option => {
    option.addEventListener('click', function() {
        const format = this.dataset.format;
        exportData(format);
        exportMenu.style.display = 'none';
    });
});

// Get visible table data
function getVisibleTableData() {
    const table = document.getElementById('reportListTable');
    const headers = [];
    const data = [];
    
    // Get visible headers
    const headerCells = table.querySelectorAll('thead th');
    headerCells.forEach((th, index) => {
        if (!th.classList.contains('hidden-column') && index < headerCells.length - 1) { // Exclude Action column
            headers.push(th.textContent.trim());
        }
    });
    
    // Get visible data rows
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
        if (row.style.display !== 'none') {
            const rowData = [];
            const cells = row.querySelectorAll('td');
            cells.forEach((td, index) => {
                if (!td.classList.contains('hidden-column') && index < cells.length - 1) { // Exclude Action column
                    rowData.push(td.textContent.trim());
                }
            });
            if (rowData.length > 0) {
                data.push(rowData);
            }
        }
    });
    
    return { headers, data };
}

// Export data function
function exportData(format) {
    const { headers, data } = getVisibleTableData();
    
    if (data.length === 0) {
        alert('Tiada data untuk dieksport.');
        return;
    }
    
    let content = '';
    let filename = 'program_reports_' + new Date().toISOString().split('T')[0];
    let mimeType = 'text/plain';
    
    switch(format) {
        case 'json':
            const jsonData = data.map(row => {
                const obj = {};
                headers.forEach((header, i) => {
                    obj[header] = row[i] || '';
                });
                return obj;
            });
            content = JSON.stringify(jsonData, null, 2);
            filename += '.json';
            mimeType = 'application/json';
            break;
            
        case 'csv':
            content = headers.join(',') + '\n';
            content += data.map(row => 
                row.map(cell => '"' + (cell || '').replace(/"/g, '""') + '"').join(',')
            ).join('\n');
            filename += '.csv';
            mimeType = 'text/csv';
            break;
            
        case 'excel':
            // CSV format that Excel can open
            content = headers.join('\t') + '\n';
            content += data.map(row => row.join('\t')).join('\n');
            filename += '.xls';
            mimeType = 'application/vnd.ms-excel';
            break;
            
        case 'xml':
            content = '<?xml version="1.0" encoding="UTF-8"?>\n<reports>\n';
            data.forEach(row => {
                content += '  <report>\n';
                headers.forEach((header, i) => {
                    const tag = header.toLowerCase().replace(/\s+/g, '_');
                    content += `    <${tag}>${escapeXml(row[i] || '')}</${tag}>\n`;
                });
                content += '  </report>\n';
            });
            content += '</reports>';
            filename += '.xml';
            mimeType = 'application/xml';
            break;
            
        case 'sql':
            content = '-- Program Reports Export\n\n';
            data.forEach(row => {
                const values = row.map(cell => "'" + (cell || '').replace(/'/g, "''") + "'").join(', ');
                content += `INSERT INTO program_reports (${headers.join(', ')}) VALUES (${values});\n`;
            });
            filename += '.sql';
            mimeType = 'application/sql';
            break;
            
        case 'txt':
            content = headers.join('\t') + '\n';
            content += '-'.repeat(headers.join('\t').length) + '\n';
            content += data.map(row => row.join('\t')).join('\n');
            filename += '.txt';
            mimeType = 'text/plain';
            break;
    }
    
    // Create download link
    const blob = new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

// Helper function to escape XML
function escapeXml(text) {
    return text.replace(/&/g, '&amp;')
               .replace(/</g, '&lt;')
               .replace(/>/g, '&gt;')
               .replace(/"/g, '&quot;')
               .replace(/'/g, '&apos;');
}
