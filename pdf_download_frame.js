function submitPdfFormInHiddenFrame(form, frameId, completionType, errorMessage, timeoutMs) {
    if (!form) {
        console.error('[pdf_download_frame] PDF form was not found');
        showToast(errorMessage, { type: 'error' });
        return false;
    }

    if (document.getElementById(frameId)) {
        showToast(AppUI.text('pdfBusy'), { type: 'info' });
        return false;
    }

    var frame = document.createElement('iframe');
    frame.id = frameId;
    frame.name = frameId; // form.target matches the name; without it the form opens a new window
    frame.title = 'PDF download';
    frame.tabIndex = -1;
    frame.setAttribute('aria-hidden', 'true');
    frame.style.cssText = 'position:fixed;left:-1200px;top:0;width:820px;height:1123px;border:0;opacity:0;pointer-events:none;';

    var previousTarget = form.getAttribute('target');
    var timeout = window.setTimeout(function() {
        finish(false);
    }, timeoutMs || 90000);
    var completed = false;

    function finish(success) {
        if (completed) return;
        completed = true;
        window.clearTimeout(timeout);
        window.removeEventListener('message', handleMessage);
        if (previousTarget === null) {
            form.removeAttribute('target');
        } else {
            form.setAttribute('target', previousTarget);
        }
        frame.remove();
        window.PdfLoader && PdfLoader.hide();
        if (!success) showToast(errorMessage, { type: 'error' });
    }

    function handleMessage(event) {
        if (event.origin !== window.location.origin ||
            event.source !== frame.contentWindow ||
            !event.data ||
            event.data.type !== completionType) {
            return;
        }

        finish(event.data.success === true);
    }

    window.addEventListener('message', handleMessage);
    document.body.appendChild(frame);

    window.PdfLoader && PdfLoader.show();
    form.target = frameId;
    try {
        form.submit();
    } catch (error) {
        console.error('[pdf_download_frame] PDF form submission failed:', error);
        finish(false);
        return false;
    }

    return true;
}
