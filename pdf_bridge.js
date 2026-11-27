/**
 * Universal PDF Bridge for DSJV App
 * - When running inside Flutter WebView (FlutterPdfBridge available):
 *   Intercepts the in-page download button click and shows the Flutter
 *   native Download/Share overlay instead of downloading directly in-browser.
 * - When running in a plain browser:
 *   Falls back to direct browser download via Blob URL.
 */

// ─── Core PDF generation ─────────────────────────────────────────────────────

async function generateAppPdf(customFilename) {
    try {
        var element = document.getElementById('onepage') ||
                      document.getElementById('onepage_matching') ||
                      document.querySelector('.panchang-pdf-view') ||
                      document.body;

        if (typeof html2pdf === 'undefined') {
            console.error('[pdf_bridge] html2pdf library not loaded');
            if (window.FlutterPdfBridge) {
                FlutterPdfBridge.postMessage(JSON.stringify({ error: 'html2pdf_not_found' }));
            }
            return false;
        }

        var filename = customFilename || (typeof PDF_FILENAME !== 'undefined' ? PDF_FILENAME : 'document.pdf');
        if (!filename.toLowerCase().endsWith('.pdf')) {
            filename += '.pdf';
        }

        var opt = {
            margin: [3, 2, 3, 2],
            filename: filename,
            image: { type: 'jpeg', quality: 0.95 },
            html2canvas: {
                scale: 1.5,
                useCORS: true,
                logging: false,
                windowWidth: 820,
                onclone: function(clonedDocument) {
                    // Remove UI chrome that should not appear in PDF
                    var toHide = clonedDocument.querySelectorAll(
                        '.app-topbar, .app-page-panel, .app-panel-download, .fab-lang, ' +
                        '#loader, #buttons, .actionBtn, .actionBtnDefault, .actionBtnBoy, .actionBtnGirl, ' +
                        'input[type="button"], input[type="submit"], input[type="reset"], ' +
                        '#menu, #column-menu, #lang-toggle, .hide-in-pdf, ' +
                        '#panchangPdfProgress, .pdf-action-bar'
                    );
                    for (var i = 0; i < toHide.length; i++) {
                        toHide[i].style.display = 'none';
                    }

                    // Hide expandable tables that add height if toggled open
                    var pdfHideTables = clonedDocument.querySelectorAll(
                        '#DasaMatable, #BukthiMatable, #starlordHeadMutable, #starlordBodyMutable, ' +
                        '#thithiYogamKaranamHeadMutable, #thithiYogamKaranamBodyMutable, ' +
                        '#buttons, #buttons_inner, #buttons_outer, #starlordHeadMutable_boy, ' +
                        '#starlordBodyMutable_boy, #DasaMatable_boy, #BukthiMatable_boy, .hidePdf1'
                    );
                    for (var i = 0; i < pdfHideTables.length; i++) {
                        pdfHideTables[i].style.display = 'none';
                    }

                    // Force desktop table display
                    var deskItems = clonedDocument.querySelectorAll('#desk-table');
                    for (var i = 0; i < deskItems.length; i++) {
                        deskItems[i].style.display = 'block';
                    }
                    var phoneItems = clonedDocument.querySelectorAll('#phone-table');
                    for (var i = 0; i < phoneItems.length; i++) {
                        phoneItems[i].style.display = 'none';
                    }

                    // Fix container width for clean print
                    var ct = clonedDocument.getElementById('onepage') ||
                             clonedDocument.getElementById('onepage_matching') ||
                             clonedDocument.querySelector('.panchang-pdf-view');
                    if (ct && !ct.classList.contains('pk-page')) {
                        ct.style.width = '820px';
                        ct.style.maxWidth = '820px';
                        ct.style.margin = '0 auto';
                        ct.style.padding = '0';
                        ct.style.backgroundColor = '#ffffff';
                        ct.style.boxShadow = 'none';
                        ct.style.border = 'none';
                    }
                }
            },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        };

        var dataUri = await html2pdf().set(opt).from(element).outputPdf('datauristring');

        if (window.FlutterPdfBridge) {
            // Send PDF back to Flutter for native Download/Share handling
            FlutterPdfBridge.postMessage(JSON.stringify({
                status: 'success',
                filename: filename,
                base64: dataUri
            }));
            return true;
        } else {
            // Browser fallback: direct download via Blob
            _triggerBrowserDownload(dataUri, filename);
            return true;
        }
    } catch (err) {
        console.error('[pdf_bridge] PDF Generation Error:', err);
        if (window.FlutterPdfBridge) {
            FlutterPdfBridge.postMessage(JSON.stringify({ error: err.toString() }));
        }
        return false;
    }
}

function _triggerBrowserDownload(dataUri, filename) {
    var base64 = dataUri.substring(dataUri.indexOf(',') + 1);
    var binary = window.atob(base64);
    var bytes = new Uint8Array(binary.length);
    for (var i = 0; i < binary.length; i++) {
        bytes[i] = binary.charCodeAt(i);
    }
    var pdfBlob = new Blob([bytes], { type: 'application/pdf' });
    var downloadUrl = URL.createObjectURL(pdfBlob);
    var downloadLink = document.createElement('a');
    downloadLink.href = downloadUrl;
    downloadLink.download = filename;
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    downloadLink.remove();
    window.setTimeout(function() { URL.revokeObjectURL(downloadUrl); }, 3000);
}

// ─── Flutter in-app overlay trigger ──────────────────────────────────────────

/**
 * Instead of generating the PDF immediately when user clicks the in-page
 * download button, ask Flutter to show its native Download/Share overlay.
 * Flutter will then call generateAppPdf() via its own bridge trigger when
 * the user picks Download or Share.
 *
 * This replaces the previous "app-panel-download" button which was only
 * calling pdfTrigger.click() (which downloaded in-WebView without native sheet).
 */
function _notifyFlutterShowPdfOptions() {
    var filename = typeof PDF_FILENAME !== 'undefined' ? PDF_FILENAME : 'document.pdf';
    if (window.FlutterPdfBridge) {
        FlutterPdfBridge.postMessage(JSON.stringify({
            type: 'open_pdf_options',
            filename: filename
        }));
        return true; // handled by Flutter
    }
    return false; // browser: let caller fall through to direct generation
}

// ─── DOMContentLoaded setup ───────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', function() {
    var hasPdfPage = document.getElementById('onepage') ||
                     document.getElementById('onepage_matching') ||
                     document.querySelector('.panchang-pdf-view') ||
                     document.querySelector('meta[name="pdf-exportable"]');

    if (!hasPdfPage) return;

    // 1. Tell Flutter this page can export a PDF (makes the bridge aware)
    if (window.FlutterPdfBridge) {
        FlutterPdfBridge.postMessage(JSON.stringify({
            type: 'pdf_available',
            filename: typeof PDF_FILENAME !== 'undefined' ? PDF_FILENAME : 'document.pdf'
        }));
    }

    // 2. Intercept clicks on any download-triggering buttons in the page so
    //    that inside Flutter we show the overlay instead of silently downloading.
    if (window.FlutterPdfBridge) {
        document.addEventListener('click', function(e) {
            var target = e.target;
            if (!target) return;

            // Walk up to find a clickable element
            var el = target.closest
                ? target.closest(
                    '.app-panel-download, ' +
                    '#onePagePanchangDownload, [onclick*="displayOnePagePanchang"], [onclick*="generateAppPdf"], [onclick*="generatePDF"], ' +
                    'a[href*="generatePDF"], ' +
                    'button[value="Download"], button[value="download"]'
                  )
                : null;

            if (el) {
                e.preventDefault();
                e.stopPropagation();
                _notifyFlutterShowPdfOptions();
            }
        }, true);
    }
});
