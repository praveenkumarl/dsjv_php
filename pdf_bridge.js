/**
 * Universal PDF Bridge for DSJV App
 * - When running inside Flutter WebView (FlutterPdfBridge available):
 *   Intercepts the in-page download button click and shows the Flutter
 *   native Download/Share overlay instead of downloading directly in-browser.
 * - When running in a plain browser:
 *   Falls back to direct browser download via Blob URL.
 */

// One quality setting for every PDF drawn in the browser. About 200 dots per inch:
// sharp when zoomed, without making files too heavy for a phone to build or share.
var APP_PDF_SCALE = 2.1;
var APP_PDF_JPEG = 0.84;
var _renderingSheet = null;

// ─── Core PDF generation ─────────────────────────────────────────────────────

function _getFlutterPdfBridge() {
    if (window.FlutterPdfBridge) return window.FlutterPdfBridge;
    if (window.parent !== window && window.parent.FlutterPdfBridge) {
        return window.parent.FlutterPdfBridge;
    }
    return null;
}

// A long report drawn as one canvas is limited to about 30000px in height, which
// forces a low resolution. Its pages are A4 sheets already, so draw each one on
// its own canvas: about 290 dots per inch, and much less memory at a time.
async function _renderSheetsToPdf(sheets, opt) {
    var blank = document.createElement('div');
    blank.style.cssText = 'width:10px;height:10px';
    var pdf = await html2pdf().set({ margin: 0, jsPDF: opt.jsPDF }).from(blank).toPdf().get('pdf');
    var blankPages = pdf.internal.getNumberOfPages(); // removed at the end
    var width = pdf.internal.pageSize.getWidth();
    var height = pdf.internal.pageSize.getHeight();
    for (var i = 0; i < sheets.length; i++) {
        var sheet = sheets[i];
        _renderingSheet = sheet;
        // html2canvas copies the whole document for every canvas. Leave out all that
        // is not this sheet (other sheets stay as empty boxes), or each page takes
        // seconds and the app gives up waiting on a phone.
        var options = Object.assign({}, opt.html2canvas, {
            scale: APP_PDF_SCALE,
            backgroundColor: '#ffffff',
            ignoreElements: function(node) {
                return !(node === document.head || document.head.contains(node) ||
                    node.contains(sheet) || sheet.contains(node) || node.classList.contains('fp-page'));
            }
        });
        var canvas = await html2canvas(sheet, options);
        pdf.addPage();
        // the sheet keeps its own proportions, a hair short of A4
        pdf.addImage(canvas.toDataURL('image/jpeg', APP_PDF_JPEG), 'JPEG', 0, 0, width,
            Math.min(height, width * canvas.height / canvas.width));
        canvas.width = canvas.height = 0; // release it before the next sheet
    }
    _renderingSheet = null;
    while (blankPages--) pdf.deletePage(1);
    return pdf.output('datauristring');
}

// The matching report is laid out to one A4 sheet. Slicing it by pixel height can
// add a second page holding a sliver of background, so only the first is kept.
async function _renderFirstPageToPdf(element, opt) {
    var pdf = await html2pdf().set(opt).from(element).toPdf().get('pdf');
    while (pdf.internal.getNumberOfPages() > 1) pdf.deletePage(pdf.internal.getNumberOfPages());
    return pdf.output('datauristring');
}

// Several months of the monthly Panchang: draw one, add it to the same file, then the next.
async function _renderMonthsToPdf(element, opt, months) {
    var worker = html2pdf().set(opt).from(element).toPdf();
    await worker.then(function() {});
    for (var i = 1; i < months.length; i++) {
        await window.showMonthlyPanchangMonth(months[i]);
        worker = worker.get('pdf').then(function(pdf) { pdf.addPage(); })
            .from(element).toContainer().toCanvas().toPdf();
        await worker.then(function() {});
    }
    var pdf = await worker.get('pdf');
    return pdf.output('datauristring');
}

async function generateAppPdf(customFilename) {
    var loader = window.self === window.top ? window.PdfLoader : null;
    if (loader) loader.show();
    try {
        return await buildAppPdf(customFilename);
    } finally {
        if (loader) loader.hide();
    }
}

async function buildAppPdf(customFilename) {
    var flutterPdfBridge = _getFlutterPdfBridge();
    var monthlyLoadingOverlay = document.body &&
        document.body.classList.contains('astro-pdf-report--detailed-monthly-panchang')
        ? document.getElementById('monthlyPanchangLoadingOverlay')
        : null;
    try {
        var element = document.getElementById('onepage') ||
                      document.getElementById('onepage_matching') ||
                      document.querySelector('.panchang-pdf-view, [data-pdf-report]');

        if (!element) {
            console.error('[pdf_bridge] PDF report element not found');
            if (flutterPdfBridge) {
                flutterPdfBridge.postMessage(JSON.stringify({ error: 'pdf_report_element_not_found' }));
            }
            return false;
        }

        if (typeof html2pdf === 'undefined') {
            console.error('[pdf_bridge] html2pdf library not loaded');
            if (flutterPdfBridge) {
                flutterPdfBridge.postMessage(JSON.stringify({ error: 'html2pdf_not_found' }));
            }
            return false;
        }

        var isFullBirthChartReport = !!(
            element &&
            element.classList &&
            element.classList.contains('birth-chart-full-report')
        );
        var isBirthChartPage = !!(
            element &&
            element.classList &&
            (element.classList.contains('bc-page') || isFullBirthChartReport)
        );
        var isMatchingReport = !!(
            document.body &&
            document.body.classList.contains('astro-pdf-report--matching')
        );
        var isMonthlyPanchangReport = !!(
            document.body &&
            document.body.classList.contains('astro-pdf-report--monthly-panchang')
        );
        var isDetailedMonthlyPanchangReport = !!(
            document.body &&
            document.body.classList.contains('astro-pdf-report--detailed-monthly-panchang')
        );
        if (isDetailedMonthlyPanchangReport) {
            if (monthlyLoadingOverlay) {
                var loadingMessage = document.getElementById('monthlyPanchangLoadingMessage');
                if (loadingMessage && typeof L_MONTHLY_PDF_GENERATING !== 'undefined') {
                    loadingMessage.textContent = L_MONTHLY_PDF_GENERATING;
                }
                monthlyLoadingOverlay.hidden = false;
            }
        }
        var filename = customFilename || (typeof PDF_FILENAME !== 'undefined' ? PDF_FILENAME : 'document.pdf');
        if (!filename.toLowerCase().endsWith('.pdf')) {
            filename += '.pdf';
        }

        if ((isBirthChartPage || isDetailedMonthlyPanchangReport) && document.fonts && document.fonts.ready) {
            await document.fonts.ready;
        }

        var monthlyPrintMode = 'color';
        if (isDetailedMonthlyPanchangReport) {
            var printModeControl = document.getElementById('monthlyPanchangPrintMode');
            if (printModeControl && printModeControl.value === 'bw') monthlyPrintMode = 'bw';
        }

        // lowered only for a report too tall for one canvas at full resolution
        var renderScale = Math.min(APP_PDF_SCALE, 30000 / Math.max(element.scrollHeight, 1));
        var opt = {
            margin: isBirthChartPage || isMatchingReport ? 0 : (isDetailedMonthlyPanchangReport ? [6, 8, 6, 8] : [3, 2, 3, 2]),
            filename: filename,
            image: { type: 'jpeg', quality: APP_PDF_JPEG },
            html2canvas: {
                scale: renderScale,
                useCORS: true,
                logging: false,
                windowWidth: isDetailedMonthlyPanchangReport ? 1063 : (isMonthlyPanchangReport ? 1107 : 820),
                onclone: function(clonedDocument) {
                    // only the charts that are in the copy, so source and copy stay in step
                    var sourceCharts = Array.prototype.filter.call(element.querySelectorAll('.bc-chart-svg'), function(chart) {
                        return !_renderingSheet || _renderingSheet.contains(chart);
                    });
                    if (isBirthChartPage || sourceCharts.length > 0) {
                        var clonedContainer = element.id
                            ? clonedDocument.getElementById(element.id)
                            : null;
                        var clonedCharts = (clonedContainer || clonedDocument).querySelectorAll('.bc-chart-svg');
                        var svgProperties = [
                            'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width',
                            'stroke-dasharray', 'stroke-dashoffset', 'stroke-linecap',
                            'stroke-linejoin', 'stroke-opacity', 'opacity', 'font-family',
                            'font-size', 'font-weight', 'text-anchor', 'dominant-baseline',
                            'vector-effect'
                        ];

                        for (var chartIndex = 0; chartIndex < clonedCharts.length; chartIndex++) {
                            var sourceChart = sourceCharts[chartIndex];
                            if (!sourceChart) continue;

                            var sourceNodes = sourceChart.querySelectorAll('*');
                            var clonedNodes = clonedCharts[chartIndex].querySelectorAll('*');
                            var nodeCount = Math.min(sourceNodes.length, clonedNodes.length);
                            for (var nodeIndex = 0; nodeIndex < nodeCount; nodeIndex++) {
                                var computedStyle = window.getComputedStyle(sourceNodes[nodeIndex]);
                                for (var propertyIndex = 0; propertyIndex < svgProperties.length; propertyIndex++) {
                                    var property = svgProperties[propertyIndex];
                                    clonedNodes[nodeIndex].style.setProperty(
                                        property,
                                        computedStyle.getPropertyValue(property),
                                        'important'
                                    );
                                }
                            }
                        }
                    }

                    // Remove UI chrome that should not appear in PDF
                    var toHide = clonedDocument.querySelectorAll(
                        '.app-topbar, .app-nav-root, .app-page-panel, .app-panel-download, .fab-lang, ' +
                        '#loader, #buttons, .actionBtn, .actionBtnDefault, .actionBtnBoy, .actionBtnGirl, ' +
                        'input[type="button"], input[type="submit"], input[type="reset"], ' +
                        '#menu, #column-menu, #lang-toggle, .hide-in-pdf, ' +
                        '#panchangPdfProgress, #monthlyPanchangLoadingOverlay, .pdf-action-bar, .pdf-bridge-download-button'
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
                    if (ct && isDetailedMonthlyPanchangReport) {
                        ct.style.setProperty('width', '1063px', 'important');
                        ct.style.setProperty('min-width', '1063px', 'important');
                        ct.style.setProperty('max-width', '1063px', 'important');
                        ct.style.setProperty('min-height', '733px', 'important');
                        ct.style.setProperty('margin', '0 auto', 'important');
                        ct.style.setProperty('padding', '0', 'important');
                        ct.style.setProperty('background-color', '#fffaf0', 'important');
                        ct.style.setProperty('box-shadow', 'none', 'important');
                        if (monthlyPrintMode === 'bw') ct.classList.add('monthly-pdf-print-bw');
                    } else if (ct && isMonthlyPanchangReport) {
                        ct.style.setProperty('width', '1107px', 'important');
                        ct.style.setProperty('max-width', '1107px', 'important');
                        ct.style.setProperty('margin', '0 auto', 'important');
                        ct.style.setProperty('padding', '26px 26px 19px', 'important');
                        ct.style.backgroundColor = '#fffaf0';
                        ct.style.boxShadow = 'none';
                    } else if (ct && !ct.classList.contains('pk-page') && !ct.classList.contains('bc-page')) {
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
            jsPDF: {
                unit: 'mm',
                format: 'a4',
                orientation: isMonthlyPanchangReport || isDetailedMonthlyPanchangReport ? 'landscape' : 'portrait'
            }
        };
        if (isFullBirthChartReport) {
            opt.pagebreak = { mode: [] }; // paged by js/birth-chart-full-pdf.js
        } else if (isDetailedMonthlyPanchangReport) {
            opt.pagebreak = {
                mode: ['css'],
                before: '.monthly-pdf-page:not(.monthly-pdf-page--first)',
                avoid: '.monthly-pdf-page'
            };
        } else if (isMonthlyPanchangReport) {
            opt.pagebreak = {
                mode: ['css', 'legacy'],
                avoid: '.monthly-day-group, #panchangContainer .divTableRow'
            };
        }

        var sheets = isFullBirthChartReport ? element.querySelectorAll(':scope > .fp-page') : element.querySelectorAll('.monthly-sheet');
        // A one-page report is one sheet too: cutting it into pages by pixel height
        // can leave a blank second page holding a single row of pixels.
        if (!sheets.length && isBirthChartPage && element.offsetHeight <= element.offsetWidth * 297 / 210 + 2) {
            sheets = [element];
        }
        var severalMonths = isMonthlyPanchangReport && window.MONTHLY_MONTHS && window.MONTHLY_MONTHS.length > 1;
        // the simple report already holds every month as sheets; the detailed one is drawn month by month
        var months = severalMonths && !sheets.length ? window.MONTHLY_MONTHS : null;
        var dataUri = months
            ? await _renderMonthsToPdf(element, opt, months)
            : sheets.length && typeof html2canvas === 'function'
            ? await _renderSheetsToPdf(sheets, opt)
            : isMatchingReport
                ? await _renderFirstPageToPdf(element, opt)
                : await html2pdf().set(opt).from(element).outputPdf('datauristring');

        if (flutterPdfBridge) {
            // Send PDF back to Flutter for native Download/Share handling
            // several months were not asked for through the app, so this also opens its Download/Share bar
            flutterPdfBridge.postMessage(JSON.stringify(Object.assign(
                severalMonths ? { type: 'open_pdf_options' } : { status: 'success' },
                { filename: filename, base64: dataUri }
            )));
            return true;
        } else {
            // Browser fallback: direct download via Blob
            _triggerBrowserDownload(dataUri, filename);
            return true;
        }
    } catch (err) {
        console.error('[pdf_bridge] PDF Generation Error:', err);
        if (flutterPdfBridge) {
            flutterPdfBridge.postMessage(JSON.stringify({ error: err.toString() }));
        }
        return false;
    } finally {
        if (monthlyLoadingOverlay) {
            monthlyLoadingOverlay.hidden = true;
        }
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

function _hasPdfDownloadControl() {
    return !!document.querySelector(
        '.app-panel-download, #onePagePanchangDownload, ' +
        '[onclick*="generateAppPdf"], [onclick*="generatePDF"], ' +
        'a[href*="generatePDF"], button[value="Download"], button[value="download"]'
    );
}

function _addBrowserPdfDownloadButton() {
    if (window.FlutterPdfBridge || _hasPdfDownloadControl()) return;

    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'pdf-bridge-download-button hide-in-pdf';
    button.textContent = 'Download PDF';
    button.setAttribute('aria-label', 'Download PDF');
    button.title = 'Download PDF';
    button.style.position = 'fixed';
    button.style.right = '16px';
    button.style.bottom = '16px';
    button.style.zIndex = '10000';
    button.style.padding = '12px 18px';
    button.style.border = '0';
    button.style.borderRadius = '999px';
    button.style.backgroundColor = '#654638';
    button.style.color = '#fff';
    button.style.font = '600 14px system-ui, sans-serif';
    button.style.boxShadow = '0 4px 14px rgba(0, 0, 0, 0.22)';
    button.style.cursor = 'pointer';
    button.addEventListener('click', async function() {
        var originalLabel = button.textContent;
        button.disabled = true;
        button.textContent = 'Preparing PDF...';
        try {
            var generated = await generateAppPdf(typeof PDF_FILENAME !== 'undefined' ? PDF_FILENAME : 'document.pdf');
            if (!generated) {
                showToast(typeof PANCHANG_PDF_ERROR !== 'undefined'
                    ? PANCHANG_PDF_ERROR
                    : AppUI.text('pdfFailed'), { type: 'error' });
            }
        } finally {
            button.disabled = false;
            button.textContent = originalLabel;
        }
    });
    document.body.appendChild(button);
}

// ─── DOMContentLoaded setup ───────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', function() {
    var hasPdfPage = document.getElementById('onepage') ||
                     document.getElementById('onepage_matching') ||
                     document.querySelector('.panchang-pdf-view') ||
                     document.querySelector('.birth-chart-full-pdf-button') ||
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
                    '#onePagePanchangDownload, .birth-chart-full-pdf-button, [onclick*="downloadFullBirthChartPdf"], [onclick*="displayOnePagePanchang"], [onclick*="generateAppPdf"], [onclick*="generatePDF"], ' +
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
    } else if (!window.AUTO_DOWNLOAD) {
        _addBrowserPdfDownloadButton();
    }
});
