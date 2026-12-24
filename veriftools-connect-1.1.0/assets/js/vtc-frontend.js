document.addEventListener('DOMContentLoaded', function() {
    if (typeof vtc_ajax === 'undefined') return;

    // --- ۱. مدیریت رویدادها ---
    document.addEventListener('change', function(e) {
        
        // 🔴 باز و بسته کردن منوی امضاها (آپلود / نمونه آماده)
        if(e.target.classList.contains('vtc-sig-type-radio')) {
            const varName = e.target.getAttribute('data-var');
            const container = e.target.closest('.vtc-sig-box');
            const uploadBox = container.querySelector('.vtc-sig-upload-box-' + varName);
            const samplesBox = container.querySelector('.vtc-sig-samples-box-' + varName);
            const fileInput = uploadBox.querySelector('input[type="file"]');
            
            if (e.target.value === 'upload') {
                if(uploadBox) uploadBox.style.display = 'block';
                if(samplesBox) samplesBox.style.display = 'none';
                if(fileInput) fileInput.setAttribute('required', 'required');
            } else {
                if(uploadBox) uploadBox.style.display = 'none';
                if(samplesBox) samplesBox.style.display = 'block';
                if(fileInput) fileInput.removeAttribute('required');
            }
        }

        // 🔴 باز و بسته کردن منوی عکس واقعی یا اسکن
        if(e.target.classList.contains('vtc-output-style-radio')) {
            const container = e.target.closest('.vtc-fields-container');
            const sceneSelector = container.querySelector('.vtc-scene-selector-container');
            if(sceneSelector) {
                sceneSelector.style.display = (e.target.value === 'photo') ? 'block' : 'none';
            }
        }
    });

    document.addEventListener('click', function(e) {

        const loginBtn = e.target.closest('.vtc-trigger-login');
        if(loginBtn) { e.preventDefault(); const m = document.getElementById('vtc-modal-auth'); if(m) m.style.display = 'flex'; }
        
        const topupBtn = e.target.closest('.vtc-trigger-topup');
        if(topupBtn) { e.preventDefault(); const m = document.getElementById('vtc-modal-topup'); if(m) m.style.display = 'flex'; }

        if(e.target.closest('.vtc-close-modal') || e.target.classList.contains('vtc-modal-overlay')) {
            document.querySelectorAll('.vtc-modal-overlay').forEach(m => m.style.display = 'none');
            const err = document.getElementById('vtc-auth-error-msg'); if(err) err.style.display = 'none';
        }
        
        const tabBtn = e.target.closest('.vtc-modal-tab-btn');
        if(tabBtn) {
            const card = tabBtn.closest('.vtc-modal-card'); if(!card) return;
            card.querySelectorAll('.vtc-modal-tab-btn').forEach(b => b.classList.remove('active'));
            tabBtn.classList.add('active');
            const target = tabBtn.getAttribute('data-target');
            document.getElementById('vtc-ajax-login-form').style.display = (target === 'vtc-ajax-login-form') ? 'block' : 'none';
            document.getElementById('vtc-ajax-register-form').style.display = (target === 'vtc-ajax-register-form') ? 'block' : 'none';
            const err = document.getElementById('vtc-auth-error-msg'); if(err) err.style.display = 'none';
        }

        const triggerDash = e.target.closest('.vtc-trigger-dashboard');
        if (triggerDash) {
            e.preventDefault();
            const container = triggerDash.closest('.vtc-widget-container');
            if (container) {
                container.querySelector('.vtc-generator-view').style.display = 'none';
                container.querySelector('.vtc-dashboard-view').style.display = 'block';
            }
        }

        const triggerGen = e.target.closest('.vtc-trigger-generator');
        if (triggerGen) {
            e.preventDefault();
            const container = triggerGen.closest('.vtc-widget-container');
            if (container) {
                container.querySelector('.vtc-dashboard-view').style.display = 'none';
                container.querySelector('.vtc-generator-view').style.display = 'block';
            }
        }

        const dashTab = e.target.closest('.vtc-dash-tab-btn');
        if(dashTab) {
            const container = dashTab.closest('.vtc-dashboard-view');
            if(!container) return;
            container.querySelectorAll('.vtc-dash-tab-btn').forEach(b => b.classList.remove('active'));
            dashTab.classList.add('active');
            container.querySelectorAll('.vtc-dash-pane').forEach(c => c.style.display = 'none');
            const targetClass = dashTab.getAttribute('data-target');
            const targetEl = container.querySelector('.' + targetClass);
            if(targetEl) targetEl.style.display = 'block';
        }
    });

    // --- ۲. هندل فرم‌های Ajax ---
    function handleAjaxForm(formId, actionName, btnLoadingText, btnNormalText, successCallback) {
        const form = document.getElementById(formId);
        if(!form) return;
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button'); 
            const errorMsg = document.getElementById('vtc-auth-error-msg');
            btn.disabled = true; btn.innerText = btnLoadingText;
            const fd = new FormData(this); fd.append('action', actionName); fd.append('vtc_nonce', vtc_ajax.nonce);
            
            try {
                const req = await fetch(vtc_ajax.url, { method: 'POST', body: fd });
                const res = await req.json();
                if(res.success) { successCallback(res); } 
                else { 
                    if(errorMsg) { errorMsg.innerText = res.data.message; errorMsg.style.display = 'block'; }
                    else { alert(res.data.message); }
                    btn.disabled = false; btn.innerText = btnNormalText; 
                }
            } catch(err) { alert("Network Error."); btn.disabled = false; btn.innerText = btnNormalText; }
        });
    }

    handleAjaxForm('vtc-ajax-login-form', 'vtc_ajax_login', 'Signing in...', 'Sign In', () => window.location.reload());
    handleAjaxForm('vtc-ajax-register-form', 'vtc_ajax_register', 'Creating account...', 'Create Account', () => window.location.reload());
    handleAjaxForm('vtc-ajax-topup-form', 'vtc_ajax_topup', 'Connecting...', 'Proceed to Secure Payment', (res) => window.location.href = res.data.redirect_url);

    document.querySelectorAll('.vtc-change-password-form').forEach(pwdForm => {
        pwdForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = this.querySelector('button'); const msg = this.querySelector('.vtc-pwd-msg');
            btn.disabled = true; btn.innerText = 'Updating...';
            const fd = new FormData(this); fd.append('action', 'vtc_ajax_change_password'); fd.append('vtc_nonce', vtc_ajax.nonce);
            try {
                const req = await fetch(vtc_ajax.url, { method: 'POST', body: fd });
                const res = await req.json();
                msg.style.display = 'block';
                if(res.success) { 
                    msg.className = 'vtc-alert vtc-alert-success';
                    msg.innerText = res.data.message; this.reset(); 
                } else { 
                    msg.className = 'vtc-alert vtc-alert-danger';
                    msg.innerText = res.data.message; 
                }
            } catch(e) { 
                msg.style.display = 'block'; msg.className = 'vtc-alert vtc-alert-danger'; msg.innerText = 'Network error.'; 
            }
            btn.disabled = false; btn.innerText = 'Update Password';
        });
    });

    // --- ۳. رندرینگ داینامیک فرم (امضاها و محیط‌ها) ---
    const widgets = document.querySelectorAll('.vtc-widget-container');
    widgets.forEach(widget => {
        const templateId = widget.getAttribute('data-id');
        const resellPrice = widget.getAttribute('data-price');
        const configRaw = widget.getAttribute('data-config');
        if(!configRaw) return;
        initWidget(widget, templateId, resellPrice, JSON.parse(configRaw));
    });

    function initWidget(widget, templateId, resellPrice, tData) {
        const fieldsContainer = widget.querySelector('.vtc-fields-container');
        if(!fieldsContainer) return; 
        
        const formEl = widget.querySelector('.vtc-dynamic-form');
        const submitBtn = widget.querySelector('button[type="submit"]');
        const loaderOverlay = widget.querySelector('.vtc-loader-overlay');
        const loaderText = widget.querySelector('.vtc-loader-text');
        const resultImg = widget.querySelector('.vtc-result-img');
        const emptyState = widget.querySelector('.vtc-empty-state');
        const actionBox = widget.querySelector('.vtc-action-buttons');
        const downloadBtn = widget.querySelector('.vtc-btn-download');
        const purchaseBtn = widget.querySelector('.vtc-btn-purchase');
        const balanceValNode = widget.querySelector('.vtc-balance-val');

        let html = '';

        if (tData.text_elements) {
            const uniqueTexts = new Set();
            tData.text_elements.forEach(f => {
                if (!f.is_ghost_data && !uniqueTexts.has(f.variable_name)) {
                    uniqueTexts.add(f.variable_name);
                    const label = f.field_label || f.variable_name.replace(/_/g, ' ');
                    const isReq = f.is_optional ? '' : 'required';
                    const optText = f.is_optional ? ' <span style="color:#94a3b8; font-weight:normal; font-size:12px;">(Optional)</span>' : '';
                    
                    const rawDefault = f.set_as_default && f.placeholder_text ? f.placeholder_text : '';
                    const rawPlaceholder = !f.set_as_default && f.placeholder_text ? f.placeholder_text : '';
                    
                    const safeDefaultVal = rawDefault.toString().replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                    const safePlaceholder = rawPlaceholder.toString().replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                    
                    html += `
                    <div class="vtc-form-group">
                        <label>${label}${optText}</label>
                        <input type="text" name="txt_${f.variable_name}" class="vtc-form-control" value="${safeDefaultVal}" placeholder="${safePlaceholder}" ${isReq}>
                    </div>`;
                }
            });
        }

        if (tData.portrait_elements) {
            const uniquePortraits = new Set();
            tData.portrait_elements.forEach(f => {
                if (!uniquePortraits.has(f.variable_name)) {
                    uniquePortraits.add(f.variable_name);
                    const label = f.variable_name.replace(/_/g, ' ');
                    const isReq = f.is_optional ? '' : 'required';
                    const optText = f.is_optional ? ' <span style="color:#94a3b8; font-weight:normal; font-size:12px;">(Optional)</span>' : '';
                    
                    html += `
                    <div class="vtc-form-group">
                        <label>📸 ${label} Photo ${optText}</label>
                        <div class="vtc-file-wrapper">
                            <input type="file" name="img_${f.variable_name}" accept="image/jpeg, image/png" ${isReq}>
                        </div>
                        <label style="font-weight:600; margin-top:12px; display:flex; align-items:center; gap:8px; font-size: 13px; cursor: pointer; color:#475569;">
                            <input type="checkbox" name="chk_rmbg_${f.variable_name}" value="true" style="width:18px; height:18px; accent-color:#3b82f6; cursor:pointer;"> 
                            🤖 Use AI Background Removal
                        </label>
                    </div>`;
                }
            });
        }

        // 🔴 رندر گالری امضاها با استفاده از دیتای Global
        if (tData.signature_elements) {
            const uniqueSigs = new Set();
            tData.signature_elements.forEach(f => {
                if (!uniqueSigs.has(f.variable_name)) {
                    uniqueSigs.add(f.variable_name);
                    const label = f.field_label || 'Signature';
                    
                    html += `
                    <div class="vtc-form-group vtc-sig-box" style="background: #f8fafc; padding: 25px; border-radius: 14px; border: 1px solid #e2e8f0;">
                        <label style="margin-bottom:15px; font-size:16px;">✍️ ${label}</label>
                        
                        <div style="display:flex; gap:20px; margin-bottom:15px;">
                            <label style="font-weight:600; cursor:pointer; color:#334155; display:flex; align-items:center;">
                                <input type="radio" class="vtc-sig-type-radio" name="sig_source_type_${f.variable_name}" value="upload" data-var="${f.variable_name}" checked style="margin-right:8px; accent-color:#3b82f6;"> 
                                Upload Custom
                            </label>`;
                            
                    if (tData.global_signatures && tData.global_signatures.length > 0) {
                        html += `
                            <label style="font-weight:600; cursor:pointer; color:#334155; display:flex; align-items:center;">
                                <input type="radio" class="vtc-sig-type-radio" name="sig_source_type_${f.variable_name}" value="sample" data-var="${f.variable_name}" style="margin-right:8px; accent-color:#3b82f6;"> 
                                Use Ready Template
                            </label>`;
                    }
                    html += `</div>`;

                    html += `
                        <div class="vtc-sig-upload-box-${f.variable_name}">
                            <div class="vtc-file-wrapper">
                                <input type="file" name="sig_upload_${f.variable_name}" accept="image/png, image/jpeg" required>
                            </div>
                        </div>`;

                    if (tData.global_signatures && tData.global_signatures.length > 0) {
                        html += `
                        <div class="vtc-sig-samples-box-${f.variable_name}" style="display:none; margin-top:15px;">
                            <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:10px; max-height:160px; overflow-y:auto; padding:5px; border:1px solid #cbd5e1; border-radius:10px; background:#fff;">`;
                            
                            tData.global_signatures.forEach((url, idx) => {
                                html += `
                                <label style="border:1px solid #e2e8f0; padding:10px; border-radius:8px; text-align:center; cursor:pointer; background:#f8fafc; display:flex; flex-direction:column; align-items:center; transition:0.2s;" class="vtc-sig-label">
                                    <input type="radio" name="selected_sig_url_${f.variable_name}" value="${url}" ${idx===0 ? 'checked' : ''} style="margin-bottom:8px; accent-color:#3b82f6;">
                                    <img src="${url}" style="max-height:45px; max-width:100%; object-fit:contain;">
                                </label>`;
                            });
                            
                        html += `</div></div>`;
                    }
                    
                    html += `<small style="color:#f59e0b; display:block; margin-top:15px; font-weight:600;">💡 Note: Please upload a signature image with a transparent background (PNG).</small>
                    </div>`;
                }
            });
        }

        // 🔴 رندر محیط میز و عکس‌های واقعی
        if (tData.enable_photo_mockup) {
            html += `
            <div class="vtc-form-group" style="border-top: 2px dashed #e2e8f0; padding-top: 25px; margin-top:20px;">
                <label style="font-size:16px;">Output Style</label>
                <div style="display:flex; gap:25px; margin-bottom:20px;">
                    <label style="font-weight:600; cursor:pointer; display:flex; align-items:center;">
                        <input type="radio" name="output_style" class="vtc-output-style-radio" value="scanned" checked style="margin-right:8px; accent-color:#3b82f6;"> 📄 Scanned
                    </label>
                    <label style="font-weight:600; cursor:pointer; display:flex; align-items:center;">
                        <input type="radio" name="output_style" class="vtc-output-style-radio" value="photo" style="margin-right:8px; accent-color:#3b82f6;"> 📸 Real Photo
                    </label>
                </div>
            `;
            
            html += `
                <div class="vtc-scene-selector-container" style="display:none; background:#eff6ff; padding:20px; border-radius:12px; border:1px solid #bfdbfe;">
                    <label style="color:#1e40af;">Environment Scene</label>
                    <select name="scene_bg_url" class="vtc-form-control">`;
                    if (tData.global_scenes && tData.global_scenes.length > 0) {
                        tData.global_scenes.forEach(scene => {
                            html += `<option value="${scene.url}">${scene.name}</option>`;
                        });
                    } else {
                        html += `<option value="">Default Scene</option>`;
                    }
            html += `</select></div></div>`;
        } else {
            html += `<input type="hidden" name="output_style" value="scanned">`;
        }

        fieldsContainer.innerHTML = html;

        function fileToBase64(file) { return new Promise((resolve, reject) => { const reader = new FileReader(); reader.readAsDataURL(file); reader.onload = () => resolve(reader.result.split(',')[1]); reader.onerror = error => reject(error); }); }

        let cachedPayloadData = null; 

        // --- ۴. عملیات ارسال به موتور هوش مصنوعی ---
        async function processForm(requestMode) {
            if (requestMode === 'final') {
                if (!vtc_ajax.is_logged_in) { const m = document.getElementById('vtc-modal-auth'); if(m) m.style.display = 'flex'; return; }
                if(!confirm(`This will deduct $${resellPrice} from your secure wallet. Proceed with purchase?`)) return;
            }

            submitBtn.disabled = true; if(purchaseBtn) purchaseBtn.disabled = true;
            loaderOverlay.style.display = 'flex'; loaderText.innerText = requestMode === 'final' ? 'Processing Secure Payment...' : 'Initializing Preview...';
            actionBox.style.display = 'none';

            if (requestMode === 'preview' || !cachedPayloadData) {
                const formData = new FormData(formEl); cachedPayloadData = {}; const promises = [];
                for (let [key, value] of formData.entries()) {
                    if (key.startsWith('txt_')) {
                        cachedPayloadData[key.replace('txt_', '')] = value;
                    } else if (key.startsWith('chk_rmbg_')) {
                        cachedPayloadData[key.replace('chk_', '')] = (value === 'true');
                    } else if (key.startsWith('img_') && value instanceof File && value.size > 0) {
                        promises.push(fileToBase64(value).then(b64 => { cachedPayloadData[key.replace('img_', '')] = b64; }));
                    } else if (key.startsWith('sig_source_type_')) {
                        const varName = key.replace('sig_source_type_', '');
                        cachedPayloadData[key] = value;
                        if (value === 'upload') {
                            const fileNode = formEl.querySelector(`input[name="sig_upload_${varName}"]`);
                            if (fileNode && fileNode.files[0]) {
                                promises.push(fileToBase64(fileNode.files[0]).then(b64 => { cachedPayloadData[`sig_data_${varName}`] = b64; }));
                            }
                        } else {
                            const urlNode = formEl.querySelector(`input[name="selected_sig_url_${varName}"]:checked`);
                            if (urlNode) cachedPayloadData[`sig_data_${varName}`] = urlNode.value;
                        }
                    }
                }
                await Promise.all(promises);
            }

            const proxyData = new URLSearchParams();
            proxyData.append('action', 'vtc_proxy_generate'); proxyData.append('vtc_nonce', vtc_ajax.nonce); proxyData.append('template_id', templateId);
            proxyData.append('request_mode', requestMode); proxyData.append('resell_price', resellPrice);
            
            // 🔴 تشخیص هوشمندانه استایل خروجی و پس‌زمینه
            const outputStyle = formEl.querySelector(`input[name="output_style"]:checked`)?.value || formEl.querySelector(`input[name="output_style"]`)?.value || 'scanned';
            proxyData.append('output_style', outputStyle);
            if (outputStyle === 'photo') {
                const sceneUrl = formEl.querySelector(`select[name="scene_bg_url"]`)?.value;
                if(sceneUrl) proxyData.append('scene_bg_url', sceneUrl);
            }
            
            proxyData.append('payload_data', JSON.stringify(cachedPayloadData));

            try {
                loaderText.innerText = 'Connecting to AI Engine...';
                const req = await fetch(vtc_ajax.url, { method: 'POST', body: proxyData });
                const res = await req.json();

                if (req.ok && res.task_id) {
                    startPolling(res.task_id, requestMode, tData.title);
                } else {
                    if (res.data && res.data.error === 'auth_required') { const m = document.getElementById('vtc-modal-auth'); if(m) m.style.display = 'flex'; }
                    else if (res.data && res.data.error === 'insufficient_funds') { const m = document.getElementById('vtc-modal-topup'); if(m) m.style.display = 'flex'; }
                    else alert("API Error: " + (res.data ? res.data.error : "Server rejected request."));
                    resetButtons(requestMode);
                }
            } catch (err) { alert("Network Error."); resetButtons(requestMode); }
        }

        formEl.addEventListener('submit', function(e) { e.preventDefault(); processForm('preview'); });
        if(purchaseBtn) purchaseBtn.addEventListener('click', function(e) { e.preventDefault(); processForm('final'); });

        function resetButtons(mode) {
            submitBtn.disabled = false; if(purchaseBtn) purchaseBtn.disabled = false; loaderOverlay.style.display = 'none';
            if(mode === 'final') actionBox.style.display = 'block'; else actionBox.style.display = 'block';
        }

        let isPolling = false;
        function startPolling(taskId, requestMode, docTitle) {
            isPolling = true;
            let attempts = 0;
            
            async function doPoll() {
                if (!isPolling) return;
                attempts++;
                loaderText.innerText = `AI is rendering image... (Step ${attempts})`;

                const pollData = new URLSearchParams();
                pollData.append('action', 'vtc_proxy_status'); 
                pollData.append('vtc_nonce', vtc_ajax.nonce);
                pollData.append('task_id', taskId); 
                pollData.append('template_id', templateId);
                pollData.append('template_title', docTitle || 'Document');

                try {
                    const req = await fetch(vtc_ajax.url, { method: 'POST', body: pollData });
                    const res = await req.json();

                    if (res.status === 'success') {
                        isPolling = false;
                        const finalImgStr = `data:${res.data.mime_type};base64,${res.data.image_base64}`;
                        
                        if(resultImg) { resultImg.src = finalImgStr; resultImg.style.display = 'block'; if(emptyState) emptyState.style.display = 'none'; }
                        actionBox.style.display = 'block';

                        if (requestMode === 'preview') {
                            if(purchaseBtn) purchaseBtn.style.display = 'flex';
                            downloadBtn.style.display = 'flex'; 
                            downloadBtn.href = finalImgStr; 
                            downloadBtn.download = `Preview_${templateId}.${res.data.file_ext || 'png'}`;
                        } else {
                            if(purchaseBtn) purchaseBtn.style.display = 'none';
                            downloadBtn.style.display = 'flex';
                            downloadBtn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg> Download Final High-Res Document';
                            downloadBtn.classList.remove('vtc-btn-outline'); 
                            downloadBtn.classList.add('vtc-btn-success');
                            downloadBtn.href = finalImgStr; 
                            downloadBtn.download = `Document_${templateId}.${res.data.file_ext || 'png'}`;
                            
                            if (balanceValNode) {
                                let currentBal = parseFloat(balanceValNode.innerText.replace(/,/g, ''));
                                let newBal = currentBal - parseFloat(resellPrice);
                                if (newBal < 0) newBal = 0;
                                balanceValNode.innerText = newBal.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                        }
                        resetButtons(requestMode);
                        return; // پایان موفقیت آمیز
                    } 
                    else if (res.status === 'failed') { 
                        isPolling = false; 
                        alert("AI Error: " + res.error); 
                        resetButtons(requestMode); 
                        return;
                    }
                    
                    // اگر هنوز در حال پردازش بود (محدودیت تلاش تا ۱۲۰ بار = ۶ دقیقه)
                    if (attempts > 120) {
                        isPolling = false; 
                        alert("Timeout: Rendering took too long. Please try again."); 
                        resetButtons(requestMode); 
                        return;
                    }
                    
                    // 🔴 جادوی جدید: صبر کن ۳ ثانیه، بعد دوباره بپرس
                    setTimeout(doPoll, 6000);

                } catch(e) {
                    // اگر خطای شبکه رخ داد (مثلاً به خاطر حجم بالای عکس)
                    // مرورگر کرش نمی‌کند! فقط ۳ ثانیه صبر می‌کند و دوباره تلاش می‌کند.
                    if (attempts > 120) {
                        isPolling = false; 
                        alert("Network Connection Lost or Timeout."); 
                        resetButtons(requestMode); 
                        return;
                    }
                    setTimeout(doPoll, 6000);
                }
            }
            
            // استارت اولین درخواست بعد از ۳ ثانیه
            setTimeout(doPoll, 6000);
        }
    }
});